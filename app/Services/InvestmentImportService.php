<?php

namespace App\Services;

use App\Models\Investment;
use App\Models\InvestmentTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvestmentImportService
{
    /**
     * Detect format of CSV based on header row.
     */
    public function detectFormat(array $headers): ?string
    {
        $headersStr = implode(' ', $headers);

        // DEGIRO headers check (PT or EN - supports both 'Transações' trade history and 'Carteira' portfolio snapshot)
        if (
            (stripos($headersStr, 'ISIN') !== false && (stripos($headersStr, 'Produto') !== false || stripos($headersStr, 'Product') !== false)) ||
            (stripos($headersStr, 'Preço') !== false && stripos($headersStr, 'Quantidade') !== false && stripos($headersStr, 'Total') !== false && stripos($headersStr, 'ISIN') !== false) ||
            stripos($headersStr, 'Ticker / ISIN') !== false ||
            stripos($headersStr, 'Ticker/ISIN') !== false ||
            (stripos($headersStr, 'Valor em EUR') !== false && (stripos($headersStr, 'Produto') !== false || stripos($headersStr, 'Product') !== false))
        ) {
            return 'degiro';
        }

        // XTB headers check (PT or EN)
        if (
            stripos($headersStr, 'Instrument') !== false ||
            stripos($headersStr, 'Instrumento') !== false ||
            stripos($headersStr, 'Open Price') !== false ||
            stripos($headersStr, 'Preço de abertura') !== false ||
            stripos($headersStr, 'Preço de Abertura') !== false ||
            (stripos($headersStr, 'Symbol') !== false && stripos($headersStr, 'Volume') !== false) ||
            (stripos($headersStr, 'Símbolo') !== false && stripos($headersStr, 'Volume') !== false) ||
            (stripos($headersStr, 'Posição') !== false && (stripos($headersStr, 'Tipo') !== false || stripos($headersStr, 'Volume') !== false)) ||
            (stripos($headersStr, 'Position') !== false && (stripos($headersStr, 'Type') !== false || stripos($headersStr, 'Volume') !== false))
        ) {
            return 'xtb';
        }

        // Revolut headers check
        if (
            (stripos($headersStr, 'Started Date') !== false || stripos($headersStr, 'Completed Date') !== false) &&
            stripos($headersStr, 'Amount') !== false &&
            (stripos($headersStr, 'Product') !== false || stripos($headersStr, 'Balance') !== false)
        ) {
            return 'revolut';
        }

        return null;
    }

    /**
     * Normalize number formats.
     */
    protected function normalizeAmount(string $amountStr): float
    {
        $cleaned = trim($amountStr);
        if (empty($cleaned)) {
            return 0.0;
        }

        // Handle negative numbers in parenthesis (e.g. (10.50))
        $isNegative = false;
        if (str_starts_with($cleaned, '(') && str_ends_with($cleaned, ')')) {
            $isNegative = true;
            $cleaned = substr($cleaned, 1, -1);
        }

        // Detect if PT format is used (comma as decimal separator)
        if (strpos($cleaned, ',') !== false) {
            // Check if it's like 1.250,50 (multiple dots) or just 25,10
            if (strpos($cleaned, '.') !== false && strpos($cleaned, ',') > strpos($cleaned, '.')) {
                $cleaned = str_replace('.', '', $cleaned);
            }
            $cleaned = str_replace(',', '.', $cleaned);
        }

        $cleaned = str_replace([' ', '€', '$'], '', $cleaned);
        $value = (float) $cleaned;

        return $isNegative ? -$value : $value;
    }

    /**
     * Parse date format.
     */
    protected function parseDate(string $dateStr): Carbon
    {
        $cleaned = trim($dateStr);

        // Handle Excel numeric serial dates (days since 1899-12-30)
        if (is_numeric($cleaned) && (float) $cleaned > 25000 && (float) $cleaned < 70000) {
            return Carbon::create(1899, 12, 30)->addSeconds((int) round((float) $cleaned * 86400));
        }

        $cleaned = str_replace(['/', '.'], '-', $cleaned);

        try {
            return Carbon::parse($cleaned);
        } catch (\Exception $e) {
            // Fallback for custom formats like d-m-Y H:i:s
            try {
                return Carbon::createFromFormat('d-m-Y', explode(' ', $cleaned)[0]);
            } catch (\Exception $ex) {
                return Carbon::now();
            }
        }
    }

    /**
     * Resolve ticker from DEGIRO ISIN or Ticker column.
     */
    protected function resolveTickerFromDegiro(string $rawTicker, string $name): string
    {
        $raw = trim($rawTicker);

        // If format is like "NVDA / US67066G1040" or "NVDA | US67066G1040"
        if (str_contains($raw, '/') || str_contains($raw, '|')) {
            $parts = preg_split('[/|]', $raw);
            foreach ($parts as $p) {
                $p = trim($p);
                // If it's a short ticker like AAPL, NVDA, SXR8.DE
                if (strlen($p) >= 1 && strlen($p) <= 8 && !preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/i', $p)) {
                    return strtoupper($p);
                }
            }
        }

        // ISIN to Ticker map for popular assets held by European retail investors
        $isinMap = [
            'US67066G1040' => 'NVDA',     // NVIDIA
            'US0378331005' => 'AAPL',     // Apple
            'US5949181045' => 'MSFT',     // Microsoft
            'US0231351067' => 'AMZN',     // Amazon
            'US02079K3059' => 'GOOGL',    // Alphabet A
            'US02079K1079' => 'GOOG',     // Alphabet C
            'US88160R1014' => 'TSLA',     // Tesla
            'US30303M1027' => 'META',     // Meta
            'US0079031078' => 'AMD',      // AMD
            'US4581401001' => 'INTC',     // Intel
            'US64110L1061' => 'NFLX',     // Netflix
            'US2546871060' => 'DIS',      // Disney
            'US87612E1064' => 'PLTR',     // Palantir
            'US70450Y1038' => 'PYPL',     // PayPal
            'US01609W1027' => 'BABA',     // Alibaba
            'IE00B5BMR087' => 'SXR8.DE',  // iShares Core S&P 500
            'IE00B4L5Y983' => 'IWDA.AS',  // iShares Core MSCI World
            'IE00BK5BQT80' => 'VWCE.DE',  // Vanguard FTSE All-World Acc
            'IE00B3RBWM25' => 'VWRL.AS',  // Vanguard FTSE All-World Dist
            'LU1681043599' => 'CW8.PA',   // Amundi MSCI World
            'IE00B0M62Q58' => 'IQQH.DE',  // iShares Global Clean Energy
            'IE00BYX2JD69' => 'QDVE.DE',  // iShares S&P 500 Info Tech
            'NL0010273215' => 'ASML.AS',  // ASML
            'PTBCP0AM0015' => 'BCP.LS',   // BCP
            'PTERP0AM0008' => 'EDPR.LS',  // EDP Renováveis
            'PTEDP0AM0009' => 'EDP.LS',   // EDP
            'PTGAL0AM0014' => 'GALP.LS',  // Galp
            'PTJMT0AE0001' => 'JMT.LS',   // Jerónimo Martins
            'PTNOS0AM0000' => 'NOS.LS',   // NOS
            'PTRENAE00004' => 'RENE.LS',  // REN
            'PTSEM0AM0004' => 'SEM.LS',   // Semapa
            'PTNVG0AM0006' => 'NVG.LS',   // Navigator
        ];

        $upperRaw = strtoupper($raw);
        if (isset($isinMap[$upperRaw])) {
            return $isinMap[$upperRaw];
        }

        // If raw is already a normal ticker (1-8 chars, not standard 12-char ISIN)
        if (!empty($upperRaw) && strlen($upperRaw) <= 8 && !preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/i', $upperRaw)) {
            return $upperRaw;
        }

        // Fallback by product name if known
        $nameUpper = strtoupper($name);
        if (str_contains($nameUpper, 'NVIDIA')) return 'NVDA';
        if (str_contains($nameUpper, 'APPLE')) return 'AAPL';
        if (str_contains($nameUpper, 'MICROSOFT')) return 'MSFT';
        if (str_contains($nameUpper, 'AMAZON')) return 'AMZN';
        if (str_contains($nameUpper, 'TESLA')) return 'TSLA';
        if (str_contains($nameUpper, 'ALPHABET') || str_contains($nameUpper, 'GOOGLE')) return 'GOOGL';
        if (str_contains($nameUpper, 'VANGUARD FTSE ALL-WORLD') || str_contains($nameUpper, 'VWCE')) return 'VWCE.DE';
        if (str_contains($nameUpper, 'CORE S&P 500') || str_contains($nameUpper, 'SXR8')) return 'SXR8.DE';
        if (str_contains($nameUpper, 'CORE MSCI WORLD') || str_contains($nameUpper, 'IWDA')) return 'IWDA.AS';

        return !empty($upperRaw) ? $upperRaw : 'DEGIRO_ASSET';
    }

    /**
     * Import investment transactions from CSV.
     */
    public function import(string $filePath, int $userId, string $broker): array
    {
        if (!file_exists($filePath)) {
            throw new \Exception("O ficheiro de extrato não existe: {$filePath}");
        }

        $lines = [];

        // Check if file is Excel (.xlsx / .xls or ZIP PK magic bytes)
        $isXlsx = false;
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($extension === 'xlsx' || $extension === 'xls') {
            $isXlsx = true;
        } else {
            $handle = @fopen($filePath, 'r');
            if ($handle) {
                $magic = fread($handle, 4);
                fclose($handle);
                if ($magic === "PK\x03\x04") {
                    $isXlsx = true;
                }
            }
        }

        if ($isXlsx) {
            $lines = $this->parseXlsx($filePath);
        } else {
            // Read CSV/TXT
            $file = fopen($filePath, 'r');
            $sample = '';
            for ($i = 0; $i < 15 && !feof($file); $i++) {
                $sample .= fgets($file);
            }
            fclose($file);

            $semicolons = substr_count($sample, ';');
            $commas = substr_count($sample, ',');
            $tabs = substr_count($sample, "\t");
            
            $separator = ',';
            if ($semicolons >= $commas && $semicolons >= $tabs) {
                $separator = ';';
            } elseif ($tabs >= $commas && $tabs >= $semicolons) {
                $separator = "\t";
            }

            $file = fopen($filePath, 'r');
            while (($row = fgetcsv($file, 0, $separator)) !== false) {
                if (empty($lines) && isset($row[0])) {
                    // Strip UTF-8 BOM if present on the very first header
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
                }
                $lines[] = $row;
            }
            fclose($file);
        }

        if (empty($lines)) {
            throw new \Exception("O ficheiro está vazio ou não contém dados legíveis.");
        }

        // Find header row
        $headerIndex = -1;
        $detectedBroker = null;

        foreach ($lines as $idx => $line) {
            $cleanedLine = array_map('trim', $line);
            $detected = $this->detectFormat($cleanedLine);
            if ($detected) {
                $headerIndex = $idx;
                $detectedBroker = $detected;
                break;
            }
        }

        if ($headerIndex === -1) {
            // Fallback: try parsing assuming row 0 or 1 is the header
            $headerIndex = 0;
            if (isset($lines[1]) && count($lines[1]) > count($lines[0])) {
                $headerIndex = 1;
            }
            $detectedBroker = $broker;
        }

        $cleanHeaders = array_map('trim', $lines[$headerIndex]);
        while (!empty($cleanHeaders) && end($cleanHeaders) === '') {
            array_pop($cleanHeaders);
        }
        $headerCount = count($cleanHeaders);
        $dataRows = array_slice($lines, $headerIndex + 1);

        $totalCount = 0;
        $importedCount = 0;
        $skippedCount = 0;

        // Collect rows and map them
        $transactions = [];

        foreach ($dataRows as $row) {
            // Skip rows with no text content
            $hasContent = false;
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') {
                    $hasContent = true;
                    break;
                }
            }
            if (!$hasContent) {
                continue;
            }

            // Pad or slice row to match headers count
            if (count($row) < $headerCount) {
                $row = array_pad($row, $headerCount, '');
            } else {
                $row = array_slice($row, 0, $headerCount);
            }

            $mappedRow = array_combine($cleanHeaders, array_map('trim', $row));
            
            // Build normalized lowercase & accent-free lookup map
            $rowMap = [];
            foreach ($mappedRow as $k => $v) {
                $rawKey = mb_strtolower(trim((string) $k));
                $asciiKey = str_replace(
                    ['á', 'à', 'ã', 'â', 'é', 'ê', 'í', 'ó', 'ô', 'õ', 'ú', 'ç'],
                    ['a', 'a', 'a', 'a', 'e', 'e', 'i', 'o', 'o', 'o', 'u', 'c'],
                    $rawKey
                );
                $cleanKey = trim($asciiKey, " \t\n\r\0\x0B.:;");
                $noSpaces = str_replace(' ', '', $asciiKey);
                $val = trim((string) $v);
                $rowMap[$rawKey] = $val;
                $rowMap[$asciiKey] = $val;
                $rowMap[$cleanKey] = $val;
                $rowMap[$noSpaces] = $val;
            }

            $ticker = '';
            $name = '';
            $transactedAt = null;
            $type = 'buy'; // buy, sell, dividend
            $units = 0.0;
            $price = 0.0;
            $fees = 0.0;
            $notes = '';

            if ($detectedBroker === 'degiro') {
                // Degiro mapping (supports both 'Transações' trade history and 'Carteira' portfolio snapshot)
                $name = $rowMap['produto'] ?? $rowMap['product'] ?? 'DEGIRO Asset';

                // Skip DEGIRO Cash Fund lines (e.g. CASH & CASH FUND & FTX CASH, FLATEX Cash Account)
                if (stripos($name, 'CASH & CASH FUND') !== false || stripos($name, 'FLATEX') !== false || stripos($name, 'FTX CASH') !== false) {
                    continue;
                }

                $dateStr = $rowMap['data'] ?? $rowMap['date'] ?? null;
                if ($dateStr) {
                    $transactedAt = $this->parseDate($dateStr);
                } else {
                    // Carteira / Portfolio snapshot has no date column, use today
                    $transactedAt = Carbon::now();
                }

                $rawTicker = $rowMap['ticker / isin'] 
                    ?? $rowMap['ticker/isin']
                    ?? $rowMap['isin'] 
                    ?? $rowMap['ticker'] 
                    ?? $rowMap['simbolo'] 
                    ?? $rowMap['symbol'] 
                    ?? '';

                // Extract or map ticker
                $ticker = $this->resolveTickerFromDegiro($rawTicker, $name);

                $qtyStr = $rowMap['quant.']
                    ?? $rowMap['quant']
                    ?? $rowMap['quantidade'] 
                    ?? $rowMap['quantity'] 
                    ?? $rowMap['volume']
                    ?? '0';
                $rawQty = $this->normalizeAmount($qtyStr);
                
                $units = abs($rawQty);
                $type = $rawQty < 0 ? 'sell' : 'buy';

                // In DEGIRO 'Carteira', 'Valor em EUR' contains the total position converted to EUR
                $totalEurStr = $rowMap['valor em eur'] ?? $rowMap['value in eur'] ?? '';
                $totalEur = $this->normalizeAmount($totalEurStr);

                if ($units > 0 && $totalEur > 0) {
                    $price = round($totalEur / $units, 4);
                } else {
                    $priceStr = $rowMap['preco'] ?? $rowMap['price'] ?? '0';
                    $price = $this->normalizeAmount($priceStr);
                }

                $feeCol = $rowMap['taxas de transacao e/ou custos de terceiros'] 
                    ?? $rowMap['taxas de transação e/ou custos de terceiros'] 
                    ?? $rowMap['transaction costs and/or third party costs'] 
                    ?? $rowMap['comissao'] 
                    ?? $rowMap['comissão'] 
                    ?? $rowMap['taxa']
                    ?? '0';
                $fees = abs($this->normalizeAmount($feeCol));
                
                $desc = $rowMap['descricao'] ?? $rowMap['descrição'] ?? $rowMap['description'] ?? '';
                if (stripos($desc, 'dividend') !== false || stripos($desc, 'dividendo') !== false) {
                    $type = 'dividend';
                }

                $notes = $dateStr ? 'Importado de transações DEGIRO' : 'Importado de carteira DEGIRO';

            } elseif ($detectedBroker === 'xtb') {
                // XTB mapping (supports closed positions, open positions, cash operations)
                $dateStr = $rowMap['open time'] 
                    ?? $rowMap['time'] 
                    ?? $rowMap['hora de abertura'] 
                    ?? $rowMap['data de abertura'] 
                    ?? $rowMap['tempo de abertura']
                    ?? $rowMap['hora'] 
                    ?? $rowMap['date'] 
                    ?? $rowMap['data'] 
                    ?? $rowMap['data/hora']
                    ?? null;
                if (!$dateStr) continue;

                $transactedAt = $this->parseDate($dateStr);
                $ticker = $rowMap['symbol'] 
                    ?? $rowMap['simbolo'] 
                    ?? $rowMap['instrument'] 
                    ?? $rowMap['instrumento'] 
                    ?? $rowMap['ativo'] 
                    ?? $rowMap['ticker']
                    ?? 'XTB_ASSET';
                $name = $ticker;
                
                $typeStr = mb_strtolower($rowMap['type'] ?? $rowMap['tipo'] ?? $rowMap['operacao'] ?? $rowMap['sentido'] ?? 'buy');
                if (str_contains($typeStr, 'buy') || str_contains($typeStr, 'compra')) {
                    $type = 'buy';
                } elseif (str_contains($typeStr, 'sell') || str_contains($typeStr, 'venda')) {
                    $type = 'sell';
                } else {
                    continue; // Skip comments/other types
                }

                $qtyStr = $rowMap['volume'] ?? $rowMap['quantity'] ?? $rowMap['quantidade'] ?? $rowMap['lotes'] ?? $rowMap['lots'] ?? '0';
                $units = abs($this->normalizeAmount($qtyStr));
                
                $priceStr = $rowMap['open price'] 
                    ?? $rowMap['preco de abertura'] 
                    ?? $rowMap['preco de compra']
                    ?? $rowMap['price'] 
                    ?? $rowMap['preco'] 
                    ?? $rowMap['cotacao'] 
                    ?? '0';
                $price = $this->normalizeAmount($priceStr);

                $feeCol = $rowMap['commission'] ?? $rowMap['comissao'] ?? $rowMap['taxa'] ?? $rowMap['taxas'] ?? '0';
                $fees = abs($this->normalizeAmount($feeCol));

                $notes = 'Importado de extrato XTB';
            } elseif ($detectedBroker === 'revolut') {
                // Revolut mapping
                $dateStr = $rowMap['completed date'] ?? $rowMap['started date'] ?? $rowMap['date'] ?? $rowMap['data'] ?? null;
                if (!$dateStr) continue;

                $transactedAt = $this->parseDate($dateStr);
                $name = $rowMap['product'] ?? $rowMap['produto'] ?? 'Revolut Flexible Account';
                $currency = $rowMap['currency'] ?? $rowMap['moeda'] ?? 'EUR';
                $ticker = 'REV_FLEX_' . strtoupper($currency);
                
                $amountStr = $rowMap['amount'] ?? $rowMap['valor'] ?? '0';
                $amount = $this->normalizeAmount($amountStr);
                
                $typeStr = strtoupper($rowMap['type'] ?? $rowMap['tipo'] ?? '');
                $desc = strtolower($rowMap['description'] ?? $rowMap['descricao'] ?? '');
                
                if (stripos($typeStr, 'INTEREST') !== false || stripos($desc, 'interest') !== false || stripos($desc, 'juros') !== false || stripos($typeStr, 'DIVIDEND') !== false) {
                    $type = 'buy';
                    $units = abs($amount);
                    $price = 1.00;
                    $notes = 'Juros capitalizados Revolut';
                } elseif ($amount > 0) {
                    $type = 'buy';
                    $units = $amount;
                    $price = 1.00;
                    $notes = 'Depósito / Compra Revolut';
                } else {
                    $type = 'sell';
                    $units = abs($amount);
                    $price = 1.00;
                    $notes = 'Levantamento / Venda Revolut';
                }
                
                $feeCol = $rowMap['fee'] ?? $rowMap['fees'] ?? $rowMap['taxa'] ?? '0';
                $fees = abs($this->normalizeAmount($feeCol));
                if (empty($notes)) {
                    $notes = 'Importado de extrato Revolut';
                }
            }

            if ($units <= 0 || $price <= 0) {
                continue;
            }

            $transactions[] = [
                'ticker' => $ticker,
                'name' => $name,
                'transacted_at' => $transactedAt,
                'type' => $type,
                'units' => $units,
                'price' => $price,
                'fees' => $fees,
                'notes' => $notes,
            ];
        }

        // Sort transactions chronologically (ascending) to guarantee average cost calculation correctness
        usort($transactions, function ($a, $b) {
            return $a['transacted_at']->timestamp <=> $b['transacted_at']->timestamp;
        });

        DB::beginTransaction();
        try {
            foreach ($transactions as $tx) {
                $totalCount++;

                // 1. Find or create the Investment asset for this user
                $investment = Investment::where('user_id', $userId)
                    ->where(function ($query) use ($tx) {
                        $query->where('ticker', $tx['ticker'])
                              ->orWhere('name', $tx['name']);
                    })
                    ->first();

                if (!$investment) {
                    // Smart type deduction
                    $assetType = 'stock';
                    $tickerUpper = strtoupper($tx['ticker']);
                    $nameUpper = strtoupper($tx['name']);

                    if (str_starts_with($tickerUpper, 'REV_FLEX_')) {
                        $assetType = 'other'; // Revolut Flexible Account/Savings MMF
                    } elseif (
                        str_contains($nameUpper, 'ETF') || 
                        str_contains($nameUpper, 'UCITS') || 
                        str_contains($nameUpper, 'ISHARES') || 
                        str_contains($nameUpper, 'VANGUARD') ||
                        str_starts_with($tickerUpper, 'IE') || 
                        str_starts_with($tickerUpper, 'LU')
                    ) {
                        $assetType = 'etf';
                    } elseif (str_contains($nameUpper, 'BOND') || str_contains($nameUpper, 'OBRIGA')) {
                        $assetType = 'bond';
                    }

                    $investment = Investment::create([
                        'user_id' => $userId,
                        'name' => $tx['name'],
                        'ticker' => $tx['ticker'],
                        'type' => $assetType,
                        'units' => 0.000000,
                        'avg_buy_price' => 0.0000,
                        'current_price' => $tx['price'],
                        'price_updated_at' => now(),
                    ]);
                }

                // 2. Duplicate check (prevent importing identical transaction twice)
                $dup = InvestmentTransaction::where('investment_id', $investment->id)
                    ->where('type', $tx['type'])
                    ->where('units', $tx['units'])
                    ->where('price', $tx['price'])
                    ->where('transacted_at', $tx['transacted_at']->format('Y-m-d'))
                    ->first();

                if ($dup) {
                    $skippedCount++;
                    continue;
                }

                // 3. Insert Investment Transaction
                InvestmentTransaction::create([
                    'user_id' => $userId,
                    'investment_id' => $investment->id,
                    'type' => $tx['type'],
                    'units' => $tx['units'],
                    'price' => $tx['price'],
                    'fees' => $tx['fees'],
                    'transacted_at' => $tx['transacted_at'],
                    'notes' => $tx['notes'],
                ]);

                // 4. Update Investment totals
                $currentUnits = (float) $investment->units;
                $currentAvgPrice = (float) $investment->avg_buy_price;

                if ($tx['type'] === 'buy') {
                    $newUnits = $currentUnits + $tx['units'];
                    $currentCost = bcmul($currentUnits, $currentAvgPrice, 6);
                    $additionalCost = bcadd(bcmul($tx['units'], $tx['price'], 6), $tx['fees'], 6);
                    $newTotalCost = bcadd($currentCost, $additionalCost, 6);

                    $newAvgPrice = $newUnits > 0 ? bcdiv($newTotalCost, $newUnits, 4) : 0.0000;

                    $investment->update([
                        'units' => $newUnits,
                        'avg_buy_price' => $newAvgPrice,
                        'current_price' => $tx['price'],
                        'price_updated_at' => now(),
                    ]);
                } elseif ($tx['type'] === 'sell') {
                    $newUnits = max($currentUnits - $tx['units'], 0.000000);

                    $investment->update([
                        'units' => $newUnits,
                        'avg_buy_price' => $newUnits > 0 ? $currentAvgPrice : 0.0000,
                        'current_price' => $tx['price'],
                        'price_updated_at' => now(),
                    ]);
                }

                $importedCount++;
            }

            DB::commit();
            
            return [
                'total' => $totalCount,
                'imported' => $importedCount,
                'skipped' => $skippedCount,
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Investment CSV import failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Parse rows from an Excel (.xlsx) file using native ZipArchive and SimpleXML.
     */
    protected function parseXlsx(string $filePath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \Exception("Não foi possível abrir o ficheiro Excel.");
        }

        // 1. Shared Strings table
        $sharedStrings = [];
        $sharedXmlContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlContent !== false) {
            $sXml = simplexml_load_string($sharedXmlContent);
            if ($sXml && isset($sXml->si)) {
                foreach ($sXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $str = '';
                        foreach ($si->r as $r) {
                            $str .= (string) $r->t;
                        }
                        $sharedStrings[] = $str;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Locate worksheet XML
        $sheetXmlContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXmlContent === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $entryName)) {
                    $sheetXmlContent = $zip->getFromIndex($i);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXmlContent === false) {
            throw new \Exception("Nenhuma folha de dados válida encontrada no ficheiro Excel.");
        }

        $sheetXml = simplexml_load_string($sheetXmlContent);
        if (!$sheetXml || !isset($sheetXml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $rowNode) {
            $row = [];
            $colIndex = 0;

            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                if (preg_match('/^([A-Z]+)/', $ref, $m)) {
                    $colLetters = $m[1];
                    $targetCol = 0;
                    for ($k = 0; $k < strlen($colLetters); $k++) {
                        $targetCol = $targetCol * 26 + (ord($colLetters[$k]) - ord('A') + 1);
                    }
                    $targetCol -= 1; // 0-indexed
                } else {
                    $targetCol = $colIndex;
                }

                while ($colIndex < $targetCol) {
                    $row[] = '';
                    $colIndex++;
                }

                $type = (string) ($cell['t'] ?? '');
                $val = isset($cell->v) ? (string) $cell->v : '';

                if ($type === 's') {
                    $val = $sharedStrings[(int) $val] ?? '';
                } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                    $val = (string) $cell->is->t;
                }

                $row[] = trim($val);
                $colIndex++;
            }

            if (!empty(array_filter($row, fn($c) => $c !== ''))) {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}

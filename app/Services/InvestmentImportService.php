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

        // DEGIRO headers check (PT or EN)
        if (
            (stripos($headersStr, 'ISIN') !== false && (stripos($headersStr, 'Produto') !== false || stripos($headersStr, 'Product') !== false)) ||
            (stripos($headersStr, 'Preço') !== false && stripos($headersStr, 'Quantidade') !== false && stripos($headersStr, 'Total') !== false && stripos($headersStr, 'ISIN') !== false)
        ) {
            return 'degiro';
        }

        // XTB headers check
        if (
            stripos($headersStr, 'Instrument') !== false ||
            stripos($headersStr, 'Open Price') !== false ||
            (stripos($headersStr, 'Symbol') !== false && stripos($headersStr, 'Volume') !== false)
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
        $cleaned = str_replace('/', '-', $cleaned);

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
     * Import investment transactions from CSV.
     */
    public function import(string $filePath, int $userId, string $broker): array
    {
        if (!file_exists($filePath)) {
            throw new \Exception("CSV file does not exist: {$filePath}");
        }

        // Detect separator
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
        $lines = [];
        while (($row = fgetcsv($file, 4096, $separator)) !== false) {
            $lines[] = $row;
        }
        fclose($file);

        if (empty($lines)) {
            throw new \Exception("CSV file is empty.");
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

        $headers = array_map('trim', $lines[$headerIndex]);
        $dataRows = array_slice($lines, $headerIndex + 1);

        $totalCount = 0;
        $importedCount = 0;
        $skippedCount = 0;

        // Collect rows and map them
        $transactions = [];

        foreach ($dataRows as $row) {
            if (empty($row) || count($row) < count($headers) || trim($row[0] ?? '') === '') {
                continue;
            }

            // Pad row if shorter than headers
            if (count($row) < count($headers)) {
                $row = array_pad($row, count($headers), '');
            }

            $mappedRow = array_combine($headers, array_map('trim', array_slice($row, 0, count($headers))));
            
            $ticker = '';
            $name = '';
            $transactedAt = null;
            $type = 'buy'; // buy, sell, dividend
            $units = 0.0;
            $price = 0.0;
            $fees = 0.0;
            $notes = '';

            if ($detectedBroker === 'degiro') {
                // Degiro mapping
                $dateStr = $mappedRow['Data'] ?? $mappedRow['Date'] ?? null;
                if (!$dateStr) continue;

                $transactedAt = $this->parseDate($dateStr);
                $name = $mappedRow['Produto'] ?? $mappedRow['Product'] ?? 'DEGIRO Asset';
                $ticker = $mappedRow['ISIN'] ?? 'DEGIRO_ISIN';
                
                $qtyStr = $mappedRow['Quantidade'] ?? $mappedRow['Quantity'] ?? '0';
                $rawQty = $this->normalizeAmount($qtyStr);
                
                // In Degiro, quantity determines direction
                $units = abs($rawQty);
                $type = $rawQty < 0 ? 'sell' : 'buy';
                
                $priceStr = $mappedRow['Preço'] ?? $mappedRow['Price'] ?? '0';
                $price = $this->normalizeAmount($priceStr);

                $feeCol = $mappedRow['Taxas de transação e/ou custos de terceiros'] ?? $mappedRow['Transaction costs and/or third party costs'] ?? $mappedRow['Comissão'] ?? '0';
                $fees = abs($this->normalizeAmount($feeCol));
                
                // Dividends might be listed in account statements but transaction history is usually buy/sell. 
                // Let's support description checks if available
                $desc = $mappedRow['Descrição'] ?? $mappedRow['Description'] ?? '';
                if (stripos($desc, 'dividend') !== false || stripos($desc, 'dividendo') !== false) {
                    $type = 'dividend';
                }

                $notes = 'Importado de extrato DEGIRO';

            } elseif ($detectedBroker === 'xtb') {
                // XTB mapping
                $dateStr = $mappedRow['Open Time'] ?? $mappedRow['Open time'] ?? $mappedRow['Time'] ?? $mappedRow['Date'] ?? null;
                if (!$dateStr) continue;

                $transactedAt = $this->parseDate($dateStr);
                $ticker = $mappedRow['Instrument'] ?? $mappedRow['Symbol'] ?? 'XTB_ASSET';
                $name = $ticker; // XTB uses symbols directly
                
                $typeStr = strtolower($mappedRow['Type'] ?? $mappedRow['type'] ?? 'buy');
                if (strpos($typeStr, 'buy') !== false || strpos($typeStr, 'compra') !== false) {
                    $type = 'buy';
                } elseif (strpos($typeStr, 'sell') !== false || strpos($typeStr, 'venda') !== false) {
                    $type = 'sell';
                } else {
                    continue; // Skip comments/other types
                }

                $qtyStr = $mappedRow['Volume'] ?? $mappedRow['Quantity'] ?? '0';
                $units = abs($this->normalizeAmount($qtyStr));
                
                $priceStr = $mappedRow['Open Price'] ?? $mappedRow['Open price'] ?? $mappedRow['Price'] ?? '0';
                $price = $this->normalizeAmount($priceStr);

                $feeCol = $mappedRow['Commission'] ?? $mappedRow['Comissão'] ?? '0';
                $fees = abs($this->normalizeAmount($feeCol));

                $notes = 'Importado de extrato XTB';
            } elseif ($detectedBroker === 'revolut') {
                // Revolut mapping
                $dateStr = $mappedRow['Completed Date'] ?? $mappedRow['Started Date'] ?? $mappedRow['Date'] ?? null;
                if (!$dateStr) continue;

                $transactedAt = $this->parseDate($dateStr);
                $name = $mappedRow['Product'] ?? 'Revolut Flexible Account';
                $currency = $mappedRow['Currency'] ?? 'EUR';
                $ticker = 'REV_FLEX_' . strtoupper($currency);
                
                $amountStr = $mappedRow['Amount'] ?? '0';
                $amount = $this->normalizeAmount($amountStr);
                
                $typeStr = strtoupper($mappedRow['Type'] ?? '');
                $desc = strtolower($mappedRow['Description'] ?? '');
                
                if (stripos($typeStr, 'INTEREST') !== false || stripos($desc, 'interest') !== false || stripos($desc, 'juros') !== false || stripos($typeStr, 'DIVIDEND') !== false) {
                    $type = 'buy'; // Interest is reinvested, so it's a buy at 1.00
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
                
                $feeCol = $mappedRow['Fee'] ?? $mappedRow['Fees'] ?? '0';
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
                    if (str_starts_with($tx['ticker'], 'REV_FLEX_')) {
                        $assetType = 'other'; // Revolut Flexible Account/Savings MMF
                    } elseif (strlen($tx['ticker']) == 12 || str_starts_with($tx['ticker'], 'US') || str_starts_with($tx['ticker'], 'IE') || str_starts_with($tx['ticker'], 'LU')) {
                        $assetType = 'etf'; // ISIN format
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
}

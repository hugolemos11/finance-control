<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CsvImportService
{
    /**
     * Detect format of CSV based on header row.
     */
    public function detectFormat(array $headers): ?string
    {
        $headersStr = implode(' ', $headers);

        if (stripos($headersStr, 'Data Mov.') !== false && stripos($headersStr, 'Data Valor') !== false && stripos($headersStr, 'Débito') !== false) {
            return 'cgd';
        }

        if (stripos($headersStr, 'Saldo Contabilístico') !== false && stripos($headersStr, 'Descrição') !== false) {
            return 'bpi';
        }

        if (stripos($headersStr, 'Data de Movimento') !== false && stripos($headersStr, 'Descrição do Movimento') !== false) {
            return 'millennium';
        }

        return null;
    }

    /**
     * Normalize PT number formats (e.g. "1.250,50" or " -250,00 ") to standard float-string.
     */
    protected function normalizeAmount(string $amountStr): float
    {
        $cleaned = trim($amountStr);
        
        // If it contains a comma, it is in PT format (e.g. 1.250,50 or 25,10)
        if (strpos($cleaned, ',') !== false) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        }
        
        $cleaned = str_replace(' ', '', $cleaned);

        return (float) $cleaned;
    }

    /**
     * Normalize dates from Portuguese formats.
     */
    protected function parseDate(string $dateStr): Carbon
    {
        $cleaned = trim($dateStr);
        
        // Replaces slash with hyphen for standard parsing if needed
        $cleaned = str_replace('/', '-', $cleaned);

        try {
            return Carbon::parse($cleaned);
        } catch (\Exception $e) {
            // Fallback for custom formats
            return Carbon::createFromFormat('d-m-Y', $cleaned);
        }
    }

    /**
     * Import a CSV file into bank transactions.
     *
     * @param string $filePath
     * @param int $bankAccountId
     * @param int $userId
     * @return array Import summary [total, imported, skipped]
     */
    public function import(string $filePath, int $bankAccountId, int $userId): array
    {
        if (!file_exists($filePath)) {
            throw new \Exception("CSV file does not exist: {$filePath}");
        }

        // Detect separator by counting delimiters in a file sample
        $file = fopen($filePath, 'r');
        $sample = '';
        for ($i = 0; $i < 10 && !feof($file); $i++) {
            $sample .= fgets($file);
        }
        fclose($file);

        $semicolons = substr_count($sample, ';');
        $commas = substr_count($sample, ',');
        $separator = $semicolons >= $commas ? ';' : ',';

        $file = fopen($filePath, 'r');
        $lines = [];
        while (($row = fgetcsv($file, 4096, $separator)) !== false) {
            $lines[] = $row;
        }
        fclose($file);

        if (empty($lines)) {
            throw new \Exception("CSV file is empty.");
        }

        // Find the header row (skipping potential intro/metadata lines from bank exports)
        $headerIndex = -1;
        $format = null;

        foreach ($lines as $idx => $line) {
            $cleanedLine = array_map('trim', $line);
            $detected = $this->detectFormat($cleanedLine);
            if ($detected) {
                $headerIndex = $idx;
                $format = $detected;
                break;
            }
        }

        if ($headerIndex === -1 || !$format) {
            throw new \Exception("Unable to detect Portuguese bank format (CGD, BPI, Millennium BCP). Ensure headers match bank specs.");
        }

        $headers = array_map('trim', $lines[$headerIndex]);
        $dataRows = array_slice($lines, $headerIndex + 1);

        $totalCount = 0;
        $importedCount = 0;
        $skippedCount = 0;

        DB::beginTransaction();
        try {
            foreach ($dataRows as $row) {
                // Skip empty or malformed rows
                if (empty($row) || count($row) < count($headers) || trim($row[0] ?? '') === '') {
                    continue;
                }

                $totalCount++;
                $mappedRow = array_combine($headers, array_map('trim', array_slice($row, 0, count($headers))));

                // Standard variables to populate
                $bookedAt = null;
                $description = '';
                $amount = 0.00;

                if ($format === 'cgd') {
                    $bookedAt = $this->parseDate($mappedRow['Data Mov.']);
                    $description = $mappedRow['Descrição'];
                    
                    $debito = !empty($mappedRow['Débito']) ? $this->normalizeAmount($mappedRow['Débito']) : 0.0;
                    $credito = !empty($mappedRow['Crédito']) ? $this->normalizeAmount($mappedRow['Crédito']) : 0.0;

                    if ($debito > 0) {
                        $amount = -$debito;
                    } else {
                        $amount = $credito;
                    }
                } elseif ($format === 'bpi') {
                    $bookedAt = $this->parseDate($mappedRow['Data']);
                    $description = $mappedRow['Descrição'];
                    $amount = $this->normalizeAmount($mappedRow['Valor']);
                } elseif ($format === 'millennium') {
                    $bookedAt = $this->parseDate($mappedRow['Data de Movimento']);
                    $description = $mappedRow['Descrição do Movimento'];
                    $amount = $this->normalizeAmount($mappedRow['Valor']);
                }

                $type = $amount < 0 ? 'expense' : 'income';

                // Generate deterministic deduplication hash
                $rawHash = $bankAccountId . '_' . $bookedAt->format('Y-m-d') . '_' . sprintf('%.2f', $amount) . '_' . trim($description);
                $uniqueHash = 'csv_hash_' . hash('sha256', $rawHash);

                // Check if transaction already exists
                $exists = Transaction::where('nordigen_transaction_id', $uniqueHash)
                    ->orWhere(function ($query) use ($userId, $bankAccountId, $bookedAt, $amount, $description) {
                        $query->where('user_id', $userId)
                            ->where('bank_account_id', $bankAccountId)
                            ->where('booked_at', $bookedAt->format('Y-m-d'))
                            ->where('amount', $amount)
                            ->where('description', $description);
                    })->exists();

                if ($exists) {
                    $skippedCount++;
                    continue;
                }

                // Categorize transaction using rules
                $category_id = CategoryRuleEngine::classify([
                    'description' => $description,
                    'merchant_name' => $description
                ], $userId);

                Transaction::create([
                    'user_id' => $userId,
                    'bank_account_id' => $bankAccountId,
                    'category_id' => $category_id,
                    'nordigen_transaction_id' => $uniqueHash,
                    'amount' => $amount,
                    'currency' => 'EUR',
                    'description' => $description,
                    'merchant_name' => null,
                    'booked_at' => $bookedAt,
                    'type' => $type,
                    'is_reconciled' => false,
                    'notes' => 'Importado via CSV (' . strtoupper($format) . ')',
                ]);

                $importedCount++;
            }

            DB::commit();
            
            // Adjust balance after import (optional detail to align balance to latest transaction if appropriate)
            Log::info("CSV Import Complete: User {$userId}, Account {$bankAccountId}. Imported: {$importedCount}, Skipped: {$skippedCount}.");
            return [
                'total' => $totalCount,
                'imported' => $importedCount,
                'skipped' => $skippedCount,
                'format' => $format
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("CSV Import Failed: " . $e->getMessage());
            throw $e;
        }
    }
}

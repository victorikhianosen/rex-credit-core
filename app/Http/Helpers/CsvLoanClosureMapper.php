<?php

namespace App\Http\Helpers;

use App\Models\Loan;
use League\Csv\Reader;

class CsvLoanClosureMapper
{
    public static function map(string $filePath): array
    {
        $validRows = [];
        $errors = [];

        $csv = Reader::createFromPath($filePath, 'r');
        $csv->setHeaderOffset(0); // first row as header
        $headers = $csv->getHeader();
        $headerMap = self::buildHeaderMap($headers, $errors);
        if (!empty($errors)) {
            return [
                'valid' => [],
                'errors' => $errors,
            ];
        }

        $accountKey = self::pickHeader($headerMap, ['loanaccountnumber', 'accountno', 'accountnumber']);
        $principalKey = self::pickHeader($headerMap, ['loanprincipalliquidation', 'principal', 'loanprincipal']);
        $interestKey = self::pickHeader($headerMap, ['accruedinterestandpreliquidationfee', 'accruedinterest', 'interest']);

        if (!$accountKey) {
            $errors[] = "Missing required header: Loan Account Number or Account No.";
        }
        if (!$principalKey) {
            $errors[] = "Missing required header: Loan Principal Liquidation.";
        }
        if (!$interestKey) {
            $errors[] = "Missing required header: Accrued Interest and Pre-liquidation Fee.";
        }
        if (!empty($errors)) {
            return [
                'valid' => [],
                'errors' => $errors,
            ];
        }

        try {
            $records = $csv->getRecords();
        } catch (\League\Csv\SyntaxError $e) {
            return ['valid' => [], 'errors' => ['CSV header error: ' . $e->getMessage()]];
        }

        $rowNumber = 1;
        foreach ($records as $record) {
            $rowNumber++;

            $loan_account_number = trim((string) ($record[$accountKey] ?? ''));
            $principalRaw = $record[$principalKey] ?? '';
            $interestRaw = $record[$interestKey] ?? '';

            // Normalize numbers
            $principal = is_numeric(str_replace(',', '', $principalRaw)) ? floatval(str_replace(',', '', $principalRaw)) : null;
            $defaultInterest = is_numeric(str_replace(',', '', $interestRaw)) ? floatval(str_replace(',', '', $interestRaw)) : null;

            // dd($record, $loan_account_number);
            // Validate loan_account_number exists
            if (empty($loan_account_number)) {
                $errors[] = "Row $rowNumber: loan_account_number is missing.";
                continue;
            }

            // Validate borrower exists
            $loan = Loan::where('loan_account_number', $loan_account_number)->first();
            if (!$loan) {
                $errors[] = "Row $rowNumber: No Loan found with Loan# $loan_account_number.";
                continue;
            }

            // Validate principal
            if (is_null($principal) || $principal <= 0) {
                $errors[] = "Row $rowNumber: Invalid principal '$principalRaw'.";
                continue;
            }

            // Validate interest
            if (is_null($defaultInterest) || $defaultInterest < 0) {
                $errors[] = "Row $rowNumber: Invalid interest '$interestRaw'.";
                continue;
            }

            $validRows[] = [
                'loan_id' => $loan->id,
                'principal' => $principal,
                'default_interest' => $defaultInterest,
            ];
        }

        return [
            'valid' => $validRows,
            'errors' => $errors,
        ];
    }

    private static function buildHeaderMap(array $headers, array &$errors): array
    {
        $map = [];
        $duplicates = [];

        $blankCount = 0;
        foreach ($headers as $header) {
            $normalized = self::normalizeHeader($header);
            if ($normalized === '') {
                $blankCount++;
                continue;
            }
            if (isset($map[$normalized])) {
                $duplicates[$normalized][] = $header;
                continue;
            }
            $map[$normalized] = $header;
        }

        if ($blankCount > 0) {
            $errors[] = "The CSV header contains {$blankCount} blank/empty column(s). Please remove them and re-upload.";
        }

        if (!empty($duplicates)) {
            foreach ($duplicates as $normalized => $dupes) {
                $names = implode(', ', array_unique($dupes));
                $errors[] = "Duplicate header name detected for '{$normalized}': {$names}.";
            }
        }

        return $map;
    }

    private static function pickHeader(array $map, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (isset($map[$candidate])) {
                return $map[$candidate];
            }
        }

        return null;
    }

    private static function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        return preg_replace('/[^a-z0-9]+/', '', $header);
    }
}

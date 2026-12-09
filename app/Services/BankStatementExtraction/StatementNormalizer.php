<?php

namespace App\Services\BankStatementExtraction;

use App\Exceptions\StatementExtractionException;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StatementNormalizer
{
    private const COLUMN_SYNONYMS = [
        'date' => ['date', 'transaction date', 'value date', 'posting date', 'tran date'],
        'narration' => ['narration', 'description', 'details', 'remark', 'remarks', 'transaction details', 'particulars'],
        'credit' => ['credit', 'deposit', 'cr', 'credit amount', 'pay in', 'payment in', 'moneyin', 'money in'],
        'debit' => ['debit', 'withdrawal', 'dr', 'debit amount', 'pay out', 'payment out', 'moneyout', 'money out'],
        'balance' => ['balance', 'running balance', 'closing balance', 'available balance'],
    ];

    public function normalizeStructuredRows(array $rows, array $options = []): array
    {
        $hasHeader = array_key_exists('has_header', $options)
            ? filter_var($options['has_header'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true
            : true;
        $headerRow = isset($options['header_row']) ? (int) $options['header_row'] : null;
        $includeRawRow = (bool) ($options['include_raw_row'] ?? false);

        if ($rows === []) {
            throw new StatementExtractionException('The uploaded statement file does not contain any rows.');
        }

        [$headerIndex, $columnMap, $matchedColumns] = $this->resolveColumnMap($rows, $hasHeader, $headerRow);

        $dataStartIndex = $headerIndex !== null ? $headerIndex + 1 : 0;
        $transactions = [];
        $skipped = [];

        foreach ($rows as $index => $row) {
            if ($index < $dataStartIndex) {
                continue;
            }

            $normalizedRow = $this->normalizeRowCells($row);
            if ($this->isEmptyRow($normalizedRow)) {
                $skipped[] = $this->buildSkippedRow($index, 'empty_row', $normalizedRow);
                continue;
            }

            if ($this->isRepeatedHeaderRow($normalizedRow, $columnMap)) {
                $skipped[] = $this->buildSkippedRow($index, 'repeated_header', $normalizedRow);
                continue;
            }

            if ($this->isSummaryRow($normalizedRow)) {
                $skipped[] = $this->buildSkippedRow($index, 'summary_or_footer', $normalizedRow);
                continue;
            }

            $transaction = $this->normalizeTransactionRow($normalizedRow, $columnMap, $includeRawRow);
            if ($transaction === null) {
                $skipped[] = $this->buildSkippedRow($index, 'unusable_transaction_row', $normalizedRow);
                continue;
            }

            $transactions[] = $transaction;
        }

        if ($transactions === []) {
            throw new StatementExtractionException('No usable transactions were found in the uploaded statement.');
        }

        return [
            'transactions' => $transactions,
            'diagnostics' => [
                'detected_header_row_index' => $headerIndex !== null ? $headerIndex + 1 : null,
                'matched_columns' => $matchedColumns,
                'total_rows_scanned' => count($rows),
                'total_transactions_returned' => count($transactions),
                'skipped_row_count' => count($skipped),
                'skipped_row_reasons_sample' => array_slice($skipped, 0, 10),
            ],
        ];
    }

    public function normalizeDateValue(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_int($value) || is_float($value)) {
            return $this->normalizeExcelSerialDate((float) $value);
        }

        $stringValue = $this->normalizeCell($value);
        if ($stringValue === '') {
            return null;
        }

        if (preg_match('/^\d+(?:\.\d+)?$/', $stringValue) === 1) {
            return $this->normalizeExcelSerialDate((float) $stringValue);
        }

        $formats = [
            'Y-m-d',
            'Y-m-d H:i:s',
            'Y/m/d',
            'Y/m/d H:i:s',
            'd/m/Y',
            'd/m/Y H:i:s',
            'd-m-Y',
            'd-m-Y H:i:s',
            'd M Y',
            'd M, Y',
            'd-M-Y',
            'd/M/Y',
            'd/m/y',
            'd-m-y',
            'd/M/y',
            'd.m.y',
            'm/d/Y',
            'm-d-Y',
            'd.m.Y',
            'j/n/Y',
            'j-n-Y',
            'j/n/y',
            'j-n-y',
            'j/M/Y',
            'j/M/y',
        ];

        foreach ($formats as $format) {
            $date = \DateTimeImmutable::createFromFormat('!' . $format, $stringValue);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || (($errors['warning_count'] ?? 0) === 0 && ($errors['error_count'] ?? 0) === 0)) && $this->isPlausibleYear((int) $date->format('Y'))) {
                return $date->format('Y-m-d');
            }
        }

        if (preg_match('/[A-Za-z]/', $stringValue) === 1) {
            $timestamp = strtotime($stringValue);
            if ($timestamp !== false) {
                $year = (int) date('Y', $timestamp);
                if ($this->isPlausibleYear($year)) {
                    return date('Y-m-d', $timestamp);
                }
            }
        }

        return null;
    }

    public function normalizeAmountValue(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        $stringValue = $this->normalizeCell($value);
        if ($stringValue === '') {
            return null;
        }

        $negative = false;
        if (preg_match('/^\((.*)\)$/', $stringValue, $matches) === 1) {
            $negative = true;
            $stringValue = $matches[1];
        }

        $stringValue = preg_replace('/[^\d.\-]/', '', str_replace(',', '', $stringValue));
        if ($stringValue === '' || $stringValue === '-' || !is_numeric($stringValue)) {
            return null;
        }

        $amount = (float) $stringValue;
        if ($negative && $amount > 0) {
            $amount *= -1;
        }

        return round($amount, 2);
    }

    public function normalizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return trim(str_replace("\xEF\xBB\xBF", '', (string) $value));
    }

    public function detectHeaderRow(array $rows, int $scanLimit = 15): array
    {
        $bestScore = -1;
        $bestIndex = null;
        $bestMap = [];
        $bestMatched = [];

        foreach (array_slice($rows, 0, $scanLimit, true) as $index => $row) {
            $normalizedRow = $this->normalizeRowCells($row);
            if ($this->isEmptyRow($normalizedRow)) {
                continue;
            }

            [$score, $map, $matched] = $this->scoreHeaderRow($normalizedRow);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIndex = $index;
                $bestMap = $map;
                $bestMatched = $matched;
            }
        }

        if ($bestIndex === null || $bestScore < 3 || !isset($bestMap['date']) || !isset($bestMap['narration'])) {
            throw new StatementExtractionException('Unable to detect a valid statement header row.');
        }

        if (!isset($bestMap['debit']) && !isset($bestMap['credit'])) {
            throw new StatementExtractionException('The statement header is missing both debit and credit columns.');
        }

        return [$bestIndex, $bestMap, $bestMatched];
    }

    private function resolveColumnMap(array $rows, bool $hasHeader, ?int $headerRow): array
    {
        if ($hasHeader) {
            if ($headerRow !== null) {
                $headerIndex = $headerRow - 1;
                if (!array_key_exists($headerIndex, $rows)) {
                    throw new StatementExtractionException('The supplied header_row does not exist in the uploaded file.');
                }

                $normalizedRow = $this->normalizeRowCells($rows[$headerIndex]);
                [, $columnMap, $matchedColumns] = $this->scoreHeaderRow($normalizedRow);

                if (!isset($columnMap['date']) || !isset($columnMap['narration']) || (!isset($columnMap['debit']) && !isset($columnMap['credit']))) {
                    throw new StatementExtractionException('The supplied header_row does not contain the required statement columns.');
                }

                return [$headerIndex, $columnMap, $matchedColumns];
            }

            return $this->detectHeaderRow($rows);
        }

        $defaultMap = [
            'date' => 0,
            'narration' => 1,
            'debit' => 2,
            'credit' => 3,
            'balance' => 4,
        ];

        return [
            null,
            $defaultMap,
            [
                'date' => ['index' => 0, 'header' => null],
                'narration' => ['index' => 1, 'header' => null],
                'debit' => ['index' => 2, 'header' => null],
                'credit' => ['index' => 3, 'header' => null],
                'balance' => ['index' => 4, 'header' => null],
            ],
        ];
    }

    private function normalizeTransactionRow(array $row, array $columnMap, bool $includeRawRow): ?array
    {
        $date = $this->normalizeDateValue($row[$columnMap['date']] ?? null);
        $narration = $this->normalizeCell($row[$columnMap['narration']] ?? null);
        $debit = $this->normalizeAmountValue($row[$columnMap['debit']] ?? null) ?? 0.0;
        $credit = $this->normalizeAmountValue($row[$columnMap['credit']] ?? null) ?? 0.0;
        $balance = $this->normalizeAmountValue($row[$columnMap['balance']] ?? null);

        if ($date === null) {
            return null;
        }

        if ($narration === '') {
            return null;
        }

        if ($debit === 0.0 && $credit === 0.0) {
            return null;
        }

        $transaction = [
            'date' => $date,
            'narration' => $narration,
            'credit' => $credit,
            'debit' => $debit,
        ];

        if ($balance !== null) {
            $transaction['balance'] = $balance;
        }

        if ($includeRawRow) {
            $transaction['raw_row'] = $row;
        }

        return $transaction;
    }

    private function normalizeRowCells(array $row): array
    {
        return array_map(fn ($value) => $this->normalizeCell($value), array_values($row));
    }

    private function scoreHeaderRow(array $row): array
    {
        $score = 0;
        $columnMap = [];
        $matchedColumns = [];

        foreach ($row as $index => $cell) {
            $canonical = $this->matchCanonicalHeader($cell);
            if ($canonical === null || isset($columnMap[$canonical])) {
                continue;
            }

            $score++;
            $columnMap[$canonical] = $index;
            $matchedColumns[$canonical] = [
                'index' => $index,
                'header' => $cell,
            ];
        }

        return [$score, $columnMap, $matchedColumns];
    }

    private function matchCanonicalHeader(string $value): ?string
    {
        $needle = strtolower(preg_replace('/\s+/', ' ', trim($value)));
        if ($needle === '') {
            return null;
        }

        foreach (self::COLUMN_SYNONYMS as $canonical => $synonyms) {
            foreach ($synonyms as $synonym) {
                if ($needle === $synonym) {
                    return $canonical;
                }
            }
        }

        return null;
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if ($cell !== '') {
                return false;
            }
        }

        return true;
    }

    private function isRepeatedHeaderRow(array $row, array $columnMap): bool
    {
        $found = 0;
        foreach ($columnMap as $canonical => $index) {
            $cell = strtolower($row[$index] ?? '');
            if ($cell !== '' && $this->matchCanonicalHeader($cell) === $canonical) {
                $found++;
            }
        }

        return $found >= 3;
    }

    private function isSummaryRow(array $row): bool
    {
        $joined = strtolower(implode(' ', array_filter($row)));
        if ($joined === '') {
            return false;
        }

        foreach (['opening balance', 'closing balance', 'available balance', 'summary', 'totals', 'generated on', 'page '] as $marker) {
            if (str_contains($joined, $marker)) {
                return true;
            }
        }

        return false;
    }

    private function buildSkippedRow(int $index, string $reason, array $rawRow): array
    {
        return [
            'row' => $index + 1,
            'reason' => $reason,
            'raw_row' => $rawRow,
        ];
    }

    private function normalizeExcelSerialDate(float $value): ?string
    {
        if ($value < 20000 || $value > 60000) {
            return null;
        }

        try {
            $date = ExcelDate::excelToDateTimeObject($value);
        } catch (\Throwable) {
            return null;
        }

        $year = (int) $date->format('Y');
        if (!$this->isPlausibleYear($year)) {
            return null;
        }

        return $date->format('Y-m-d');
    }

    private function isPlausibleYear(int $year): bool
    {
        return $year >= 2000 && $year <= 2100;
    }
}

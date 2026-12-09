<?php

namespace App\Services\BankStatementExtraction\Pdf;

use App\Exceptions\StatementExtractionException;
use App\Services\BankStatementExtraction\StatementNormalizer;

abstract class AbstractPdfBankStatementParser implements PdfBankStatementParserInterface
{
    public function __construct(protected readonly StatementNormalizer $normalizer)
    {
    }

    protected function buildResponse(PdfDocumentContext $context, array $transactions, array $diagnostics): array
    {
        if ($transactions === []) {
            throw new StatementExtractionException('No usable transactions were found in the uploaded PDF statement.');
        }

        return [
            'transactions' => $transactions,
            'metadata' => $context->metadata(),
            'diagnostics' => $diagnostics,
        ];
    }

    protected function normalizeLine(mixed $line): string
    {
        $text = is_array($line) ? (string) ($line['text'] ?? '') : (string) $line;

        return preg_replace('/\s+/', ' ', trim($text));
    }

    protected function startsWithDate(string $line): bool
    {
        return preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}\b|^\d{1,2}-[A-Za-z]{3}-\d{2,4}\b|^\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}\b/', $line) === 1;
    }

    protected function extractAmounts(string $line): array
    {
        preg_match_all('/\(?-?[\d,]+\.\d{2}\)?/', $line, $matches);

        return array_values(array_filter(
            array_map(fn ($value) => $this->normalizer->normalizeAmountValue($value), $matches[0] ?? []),
            fn ($value) => $value !== null
        ));
    }

    protected function isIgnorablePdfLine(string $line): bool
    {
        $line = strtolower($line);
        foreach (['statement period', 'page ', 'generated on', 'opening balance', 'closing balance'] as $marker) {
            if (str_contains($line, $marker)) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Services;

use App\Exceptions\StatementExtractionException;
use App\Services\BankStatementExtraction\Parsers\CsvStatementParser;
use App\Services\BankStatementExtraction\Parsers\ExcelStatementParser;
use App\Services\BankStatementExtraction\Parsers\PdfStatementParser;
use App\Services\BankStatementExtraction\StatementNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class BankStatementExtractionService
{
    public function __construct(
        private readonly CsvStatementParser $csvParser,
        private readonly ExcelStatementParser $excelParser,
        private readonly PdfStatementParser $pdfParser,
        private readonly StatementNormalizer $normalizer,
    ) {
    }

    public function extract(UploadedFile $file, array $options = []): array
    {
        $fileType = $this->detectFileType($file);

        try {
            return match ($fileType) {
                'csv' => $this->extractStructuredFile($file, $options, $fileType, fn () => $this->csvParser->parse($file)),
                'xlsx' => $this->extractStructuredFile($file, $options, $fileType, fn () => $this->excelParser->parse($file, $options)),
                'pdf' => $this->extractPdfFile($file, $options, $fileType),
                default => throw new StatementExtractionException('Unsupported statement file type. Upload pdf, csv, or xlsx.'),
            };
        } catch (StatementExtractionException $e) {
            Log::warning('Bank statement extraction failed', [
                'file_type' => $fileType,
                'filename' => $file->getClientOriginalName(),
                'reason' => $e->getMessage(),
            ]);

            throw $e;
        } catch (\Throwable $e) {
            Log::error('Bank statement extraction crashed', [
                'file_type' => $fileType,
                'filename' => $file->getClientOriginalName(),
                'error' => $e->getMessage(),
            ]);

            throw new StatementExtractionException('Failed to extract transactions from the uploaded statement.', 500);
        }
    }

    private function extractStructuredFile(UploadedFile $file, array $options, string $fileType, callable $parser): array
    {
        $parsed = $parser();
        $normalized = $this->normalizer->normalizeStructuredRows($parsed['rows'], $options);

        return [
            'file_type' => $fileType,
            'metadata' => $parsed['metadata'],
            'transactions' => $normalized['transactions'],
            'diagnostics' => $normalized['diagnostics'],
        ];
    }

    private function extractPdfFile(UploadedFile $file, array $options, string $fileType): array
    {
        $parsed = $this->pdfParser->parse($file, $options);

        return [
            'file_type' => $fileType,
            'metadata' => $parsed['metadata'],
            'transactions' => $parsed['transactions'],
            'diagnostics' => $parsed['diagnostics'],
        ];
    }

    private function detectFileType(UploadedFile $file): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());

        if ($extension === 'csv' || str_contains($mime, 'csv') || str_contains($mime, 'plain')) {
            return 'csv';
        }

        if ($extension === 'xlsx' || str_contains($mime, 'spreadsheetml')) {
            return 'xlsx';
        }

        if ($extension === 'pdf' || str_contains($mime, 'pdf')) {
            return 'pdf';
        }

        throw new StatementExtractionException('Unsupported statement file type. Upload pdf, csv, or xlsx.');
    }
}

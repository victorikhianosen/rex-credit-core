<?php

namespace App\Services\BankStatementExtraction\Pdf;

use App\Exceptions\StatementExtractionException;
use Smalot\PdfParser\Parser;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class PdfLineExtractor
{
    public function __construct(private readonly Parser $parser)
    {
    }

    public function extract(UploadedFile $file, array $options = []): PdfDocumentContext
    {
        $password = $options['password'] ?? null;
        $path     = $file->getRealPath();

        try {
            $pdf   = $this->parser->parseFile($path);
            $pages = $pdf->getPages();
        } catch (\Throwable $e) {
            // Encrypted PDF — try pdftotext with the supplied password
            if ($password !== null && stripos($e->getMessage(), 'secured') !== false) {
                $lines = $this->extractWithPdftotext($path, $password);
                if ($lines !== []) {
                    return new PdfDocumentContext($file, $lines, 0);
                }
            }

            throw new StatementExtractionException('Unable to parse the uploaded PDF statement.');
        }

        if ($pages === []) {
            throw new StatementExtractionException('The uploaded PDF statement does not contain any readable pages.');
        }

        $pageCount = count($pages);
        $lines = [];

        foreach ($pages as $pageNumber => $page) {
            $pageLines = preg_split("/\r\n|\n|\r/", $page->getText()) ?: [];

            foreach ($pageLines as $line) {
                $cleanLine = preg_replace('/\s+/', ' ', trim($line));
                if ($cleanLine === '') {
                    continue;
                }

                $lines[] = [
                    'page' => $pageNumber + 1,
                    'text' => $cleanLine,
                ];
            }
        }

        // Smalot could not extract text — fall back to pdftotext (poppler-utils)
        if ($lines === []) {
            $lines = $this->extractWithPdftotext($path, $password);
        }

        return new PdfDocumentContext($file, $lines, $pageCount);
    }

    /**
     * Extract text using the system `pdftotext` binary (poppler-utils) with layout
     * preservation so that column positions are retained for parsers that need them.
     * Lines are stored with their original leading whitespace intact.
     */
    private function extractWithPdftotext(string $path, ?string $password = null): array
    {
        $binary = trim((string) shell_exec('which pdftotext 2>/dev/null'));
        if ($binary === '') {
            return [];
        }

        $pwFlag = $password !== null ? ' -upw ' . escapeshellarg($password) : '';
        $output = shell_exec($binary . $pwFlag . ' -layout ' . escapeshellarg($path) . ' - 2>/dev/null');
        if ($output === null || $output === '') {
            return [];
        }

        $lines = [];
        $pageNumber = 1;

        foreach (preg_split("/\r\n|\n|\r/", $output) ?: [] as $line) {
            // Form-feed character marks a page boundary in pdftotext output
            if (str_contains($line, "\f")) {
                $pageNumber++;
                $line = str_replace("\f", '', $line);
            }

            // Keep leading whitespace (important for column-position-aware parsers)
            // but skip blank lines
            if (trim($line) === '') {
                continue;
            }

            $lines[] = [
                'page' => $pageNumber,
                'text' => $line,
            ];
        }

        return $lines;
    }
}

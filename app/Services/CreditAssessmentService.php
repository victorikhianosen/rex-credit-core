<?php

namespace App\Services;

use App\Services\CreditAi\OpenRouterClient;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

/**
 * Document handling for the credit assessment: turning stored files into
 * summaries and model-readable payloads, and reading transactions out of a
 * bank statement. The assessment itself is App\Services\CreditAi\MemoPipeline.
 */
class CreditAssessmentService
{

    /**
     * Check if a stored memo is invalid (missing or empty raw_memo content)
     */
    public function isMemoInvalid(?array $memo): bool
    {
        return empty($memo['raw_memo']);
    }

    /**
     * Prepare document inputs for AI analysis
     */
    public function prepareDocumentInputs(array $filePaths, array $otherDocuments = []): array
    {
        $documents = [];
        $images = [];
        $labels = [
            'photo' => 'Passport Photo',
            'id_card' => 'ID Card',
            'payslip' => 'Payslip',
            'bank_statement' => 'Bank Statement',
            'passport_photo' => 'Passport Photo',
            'utility_bill' => 'Utility Bill',
            'cac_certificate' => 'CAC Certificate',
        ];

        foreach ($filePaths as $key => $path) {
            if (empty($path)) {
                continue;
            }

            $documents[] = $this->buildDocumentSummary(
                $labels[$key] ?? $key,
                $path
            );
            $this->appendImagePayload($images, $labels[$key] ?? $key, $path);
        }

        foreach ($otherDocuments as $doc) {
            if (empty($doc['path'])) {
                continue;
            }
            $documents[] = $this->buildDocumentSummary(
                $doc['name'] ?? 'Other Document',
                $doc['path']
            );
            $this->appendImagePayload($images, $doc['name'] ?? 'Other Document', $doc['path']);
        }

        return [$documents, $images];
    }

    /**
     * Build document summary with extracted text
     */
    private function buildDocumentSummary(string $label, string $relativePath): array
    {
        $files = app(FileUploadService::class);
        if (! $files->exists($relativePath)) {
            return [
                'label' => $label,
                'url' => null,
                'mime' => null,
                'size_kb' => null,
                'extracted_text' => null,
                'notes' => 'File not found in storage.',
            ];
        }

        $mime = $files->mimeType($relativePath);
        $sizeKb = round(($files->size($relativePath) ?? 0) / 1024, 1);
        // The text tools need a real file; the document lives in S3, so work on a copy.
        $extractedText = $files->withLocalCopy($relativePath, fn (string $fullPath) => $this->extractDocumentText($fullPath, $mime));

        return [
            'label' => $label,
            'url' => $files->displayUrl($relativePath),
            'mime' => $mime,
            'size_kb' => $sizeKb,
            'extracted_text' => $extractedText,
            'notes' => $extractedText ? null : 'No text extracted; use image or document content where available.',
        ];
    }

    /**
     * Extract text from document
     */
    private function extractDocumentText(string $fullPath, ?string $mime): ?string
    {
        if (!$mime) {
            return null;
        }

        if (str_contains($mime, 'pdf')) {
            return $this->extractPdfText($fullPath);
        }

        if (str_starts_with($mime, 'image/')) {
            return $this->extractImageText($fullPath);
        }

        return null;
    }

    /**
     * Extract text from PDF using pdftotext
     */
    private function extractPdfText(string $fullPath): ?string
    {
        if (!function_exists('shell_exec')) {
            return null;
        }

        $pdftotext = trim((string) shell_exec('command -v pdftotext'));
        if ($pdftotext === '') {
            return null;
        }

        $outputFile = tempnam(sys_get_temp_dir(), 'rex_pdf_');
        if (!$outputFile) {
            return null;
        }

        $command = escapeshellcmd($pdftotext) . ' ' . escapeshellarg($fullPath) . ' ' . escapeshellarg($outputFile);
        shell_exec($command);
        $text = @file_get_contents($outputFile);
        @unlink($outputFile);

        return $text ? trim($text) : null;
    }

    /**
     * Extract text from image using tesseract OCR
     */
    private function extractImageText(string $fullPath): ?string
    {
        if (!function_exists('shell_exec')) {
            return null;
        }

        $tesseract = trim((string) shell_exec('command -v tesseract'));
        if ($tesseract === '') {
            return null;
        }

        $outputBase = tempnam(sys_get_temp_dir(), 'rex_ocr_');
        if (!$outputBase) {
            return null;
        }

        $command = escapeshellcmd($tesseract) . ' ' . escapeshellarg($fullPath) . ' ' . escapeshellarg($outputBase) . ' -l eng';
        shell_exec($command);

        $textFile = $outputBase . '.txt';
        $text = @file_get_contents($textFile);
        @unlink($textFile);
        @unlink($outputBase);

        return $text ? trim($text) : null;
    }

    /**
     * Extract structured transactions from uploaded bank statement documents with
     * one focused model call (OpenRouter task "statement_extraction"). Returns rows in
     * the format BankStatementAnalyticsService expects. Only documents whose label
     * contains "bank statement" are read.
     */
    public function extractBankStatementTransactions(array $documentImages, array $context = []): array
    {
        $parts = [];
        foreach ($documentImages as $img) {
            $label = $img['label'] ?? '';
            if (stripos($label, 'bank statement') === false && stripos($label, 'bank_statement') === false) {
                continue;
            }
            if ($part = OpenRouterClient::document($img)) {
                $parts[] = $part;
            }
        }

        if (empty($parts)) {
            return [];
        }

        array_unshift($parts, OpenRouterClient::text(
            'Extract every transaction from this bank statement. Return a JSON object with a single key "transactions" whose value is an array. Each element must have: "Date" (YYYY-MM-DD string), "Narration" (full description string), "Debit" (number, 0 if no debit), "Credit" (number, 0 if no credit), "Balance" (running balance as a number). Include ALL transactions — do not skip any. Return ONLY valid JSON.'
        ));

        try {
            $result = app(OpenRouterClient::class)->complete('statement_extraction', [
                ['role' => 'system', 'content' => 'You are a bank statement parser. Extract transaction data exactly as it appears. Return only valid JSON.'],
                ['role' => 'user', 'content' => $parts],
            ], $context, null, json: true);

            $transactions = $result->json()['transactions'] ?? [];

            return is_array($transactions) ? $transactions : [];
        } catch (\Exception $e) {
            Log::error('Bank statement extraction exception', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Append image or PDF payload for AI vision analysis
     */
    private function appendImagePayload(array &$images, string $label, string $relativePath): void
    {
        $files = app(FileUploadService::class);
        if (! $files->exists($relativePath)) {
            return;
        }

        $mime = $files->mimeType($relativePath);
        if (! $mime) {
            return;
        }

        $isImage = str_starts_with($mime, 'image/');
        $isPdf   = str_contains($mime, 'pdf');

        if (! $isImage && ! $isPdf) {
            return;
        }

        $maxBytes = $isPdf ? 20 * 1024 * 1024 : 4 * 1024 * 1024;
        if (($files->size($relativePath) ?? 0) > $maxBytes) {
            return;
        }

        $content = $files->read($relativePath);
        if (! $content) {
            return;
        }

        $images[] = [
            'label'    => $label,
            'mime'     => $mime,
            'data_url' => 'data:' . $mime . ';base64,' . base64_encode($content),
        ];
    }
}

<?php

namespace App\Services\BankStatementExtraction\Pdf;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class PdfDocumentContext
{
    public function __construct(
        public readonly UploadedFile $file,
        public readonly array $lines,
        public readonly int $pageCount,
    ) {
    }

    public function metadata(): array
    {
        return [
            'original_filename' => $this->file->getClientOriginalName(),
            'mime_type' => $this->file->getMimeType(),
            'page_count' => $this->pageCount,
        ];
    }
}

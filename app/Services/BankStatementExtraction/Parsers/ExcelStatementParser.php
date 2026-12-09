<?php

namespace App\Services\BankStatementExtraction\Parsers;

use App\Exceptions\StatementExtractionException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ExcelStatementParser
{
    public function parse(UploadedFile $file, array $options = []): array
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (\Throwable $e) {
            throw new StatementExtractionException('Unable to read the uploaded Excel statement.');
        }

        $requestedSheet = isset($options['sheet_name']) ? trim((string) $options['sheet_name']) : '';
        $sheet = $requestedSheet !== ''
            ? $spreadsheet->getSheetByName($requestedSheet)
            : $spreadsheet->getSheet(0);

        if ($sheet === null) {
            throw new StatementExtractionException('The requested Excel sheet was not found.');
        }

        return [
            'rows' => $sheet->toArray(null, true, true, false),
            'metadata' => [
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'sheet_name' => $sheet->getTitle(),
            ],
        ];
    }
}

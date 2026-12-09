<?php

namespace App\Services\BankStatementExtraction\Parsers;

use App\Exceptions\StatementExtractionException;
use League\Csv\Reader;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class CsvStatementParser
{
    public function parse(UploadedFile $file): array
    {
        try {
            $reader = Reader::createFromPath($file->getRealPath(), 'r');
            $reader->setDelimiter($this->detectDelimiter($reader->toString()));
            $rows = iterator_to_array($reader->getRecords(), false);
        } catch (\Throwable $e) {
            throw new StatementExtractionException('Unable to read the uploaded CSV statement.');
        }

        return [
            'rows' => $rows,
            'metadata' => [
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
            ],
        ];
    }

    private function detectDelimiter(string $contents): string
    {
        $sample = implode("\n", array_slice(preg_split("/\r\n|\n|\r/", $contents) ?: [], 0, 5));
        $delimiters = [',' , ';', "\t", '|'];
        $bestDelimiter = ',';
        $bestScore = -1;

        foreach ($delimiters as $delimiter) {
            $score = substr_count($sample, $delimiter);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestDelimiter = $delimiter;
            }
        }

        return $bestDelimiter;
    }
}

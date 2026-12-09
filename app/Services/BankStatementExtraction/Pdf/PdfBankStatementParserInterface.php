<?php

namespace App\Services\BankStatementExtraction\Pdf;

interface PdfBankStatementParserInterface
{
    public function supports(PdfDocumentContext $context): bool;

    public function parse(PdfDocumentContext $context): array;
}

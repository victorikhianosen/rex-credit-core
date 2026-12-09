<?php

namespace App\Services\BankStatementExtraction\Parsers;

use App\Services\BankStatementExtraction\Pdf\AccessBankPdfParser;
use App\Services\BankStatementExtraction\Pdf\FidelityPdfParser;
use App\Services\BankStatementExtraction\Pdf\FirstBankPdfParser;
use App\Services\BankStatementExtraction\Pdf\GenericPdfParser;
use App\Services\BankStatementExtraction\Pdf\GtbankPdfParser;
use App\Services\BankStatementExtraction\Pdf\KudaPdfParser;
use App\Services\BankStatementExtraction\Pdf\OpayPdfParser;
use App\Services\BankStatementExtraction\Pdf\PdfLineExtractor;
use App\Services\BankStatementExtraction\Pdf\PolarisPdfParser;
use App\Services\BankStatementExtraction\Pdf\RexPdfParser;
use App\Services\BankStatementExtraction\Pdf\StanbicPdfParser;
use App\Services\BankStatementExtraction\Pdf\SterlingPdfParser;
use App\Services\BankStatementExtraction\Pdf\ZenithPdfParser;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class PdfStatementParser
{
    public function __construct(
        private readonly PdfLineExtractor $lineExtractor,
        private readonly AccessBankPdfParser $accessBankParser,
        private readonly FidelityPdfParser $fidelityParser,
        private readonly FirstBankPdfParser $firstBankParser,
        private readonly GtbankPdfParser $gtbankParser,
        private readonly KudaPdfParser $kudaParser,
        private readonly OpayPdfParser $opayParser,
        private readonly PolarisPdfParser $polarisParser,
        private readonly RexPdfParser $rexParser,
        private readonly StanbicPdfParser $stanbicParser,
        private readonly SterlingPdfParser $sterlingParser,
        private readonly ZenithPdfParser $zenithParser,
        private readonly GenericPdfParser $genericParser,
    ) {}

    public function parse(UploadedFile $file, array $options = []): array
    {
        $context = $this->lineExtractor->extract($file, $options);

        foreach ([$this->accessBankParser, $this->fidelityParser, $this->firstBankParser, $this->gtbankParser, $this->kudaParser, $this->opayParser, $this->polarisParser, $this->rexParser, $this->stanbicParser, $this->sterlingParser, $this->zenithParser] as $parser) {
            if ($parser->supports($context)) {
                return $parser->parse($context);
            }
        }

        return $this->genericParser->parse($context);
    }
}

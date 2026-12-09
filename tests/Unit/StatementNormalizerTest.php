<?php

namespace Tests\Unit;

use App\Services\BankStatementExtraction\Pdf\FidelityPdfParser;
use App\Services\BankStatementExtraction\Pdf\FirstBankPdfParser;
use App\Services\BankStatementExtraction\Pdf\GenericPdfParser;
use App\Services\BankStatementExtraction\Pdf\GtbankPdfParser;
use App\Services\BankStatementExtraction\Pdf\OpayPdfParser;
use App\Services\BankStatementExtraction\Pdf\RexPdfParser;
use App\Services\BankStatementExtraction\Pdf\SterlingPdfParser;
use App\Services\BankStatementExtraction\StatementNormalizer;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Tests\TestCase;

class StatementNormalizerTest extends TestCase
{
    public function test_header_synonyms_and_row_normalization(): void
    {
        $normalizer = app(StatementNormalizer::class);

        $result = $normalizer->normalizeStructuredRows([
            ['Transaction Date', 'Description', 'Withdrawal', 'Deposit', 'Running Balance'],
            ['01/02/2026', 'TRANSFER FROM ACME LTD', '', '150,000.00', '225,000.00'],
            ['02/02/2026', 'POS PURCHASE', '2,500.00', '', '222,500.00'],
        ]);

        $this->assertSame('2026-02-01', $result['transactions'][0]['date']);
        $this->assertSame(150000.0, $result['transactions'][0]['credit']);
        $this->assertSame(2500.0, $result['transactions'][1]['debit']);
        $this->assertSame(1, $result['diagnostics']['detected_header_row_index']);
    }

    public function test_fidelity_style_headers_are_mapped_correctly(): void
    {
        $normalizer = app(StatementNormalizer::class);

        $result = $normalizer->normalizeStructuredRows([
            ['Transaction Date', 'Value Date', 'Channel', 'Details', 'Pay in', 'Pay out', 'Balance'],
            ['28/05/2023', '28/05/2023', 'TRANSFER', 'TRANSFER FROM ACME LTD', '150,000.00', '', '225,000.00'],
            ['29/05/2023', '29/05/2023', 'POS', 'POS PURCHASE SUPERMARKET', '', '2,500.00', '222,500.00'],
        ]);

        $this->assertSame('2023-05-28', $result['transactions'][0]['date']);
        $this->assertSame('TRANSFER FROM ACME LTD', $result['transactions'][0]['narration']);
        $this->assertSame(150000.0, $result['transactions'][0]['credit']);
        $this->assertSame(2500.0, $result['transactions'][1]['debit']);
        $this->assertSame(1, $result['diagnostics']['detected_header_row_index']);
    }

    public function test_sterling_csv_headers_are_mapped_correctly(): void
    {
        $normalizer = app(StatementNormalizer::class);

        $result = $normalizer->normalizeStructuredRows([
            ["\u{FEFF}Date", 'Reference', 'Narration', 'MoneyIn', 'MoneyOut', 'Balance'],
            ['25-10-2024 00:00:00', '216594956', 'Capitalization of Interest Accruals', '4.22', '', '509.06'],
            ['25-10-2024 00:00:00', '216595087', 'WTH charge for interest Capitalization', '', '0.42', '508.64'],
        ]);

        $this->assertSame('2024-10-25', $result['transactions'][0]['date']);
        $this->assertSame(4.22, $result['transactions'][0]['credit']);
        $this->assertSame(0.42, $result['transactions'][1]['debit']);
        $this->assertSame(1, $result['diagnostics']['detected_header_row_index']);
    }

    public function test_amount_and_date_normalization_handles_common_formats(): void
    {
        $normalizer = app(StatementNormalizer::class);

        $this->assertSame(1234.5, $normalizer->normalizeAmountValue('₦1,234.50'));
        $this->assertSame(-500.0, $normalizer->normalizeAmountValue('(500.00)'));
        $this->assertSame('2026-02-01', $normalizer->normalizeDateValue('01/02/2026'));
        $this->assertSame('2026-02-01', $normalizer->normalizeDateValue('2026-02-01'));
        $this->assertSame('2023-05-28', $normalizer->normalizeDateValue((string) ExcelDate::dateTimeToExcel(new \DateTimeImmutable('2023-05-28'))));
        $this->assertNull($normalizer->normalizeDateValue('5023-05-28'));
        $this->assertNull($normalizer->normalizeDateValue('999999'));
    }

    public function test_repeated_headers_and_footers_are_skipped(): void
    {
        $normalizer = app(StatementNormalizer::class);

        $result = $normalizer->normalizeStructuredRows([
            ['Date', 'Narration', 'Debit', 'Credit', 'Balance'],
            ['01/02/2026', 'TRANSFER FROM ACME LTD', '', '150000', '225000'],
            ['Date', 'Narration', 'Debit', 'Credit', 'Balance'],
            ['Closing Balance', '', '', '', '225000'],
            ['02/02/2026', 'POS PURCHASE', '2500', '', '222500'],
        ]);

        $this->assertCount(2, $result['transactions']);
        $this->assertSame(2, $result['diagnostics']['skipped_row_count']);
    }

    public function test_pdf_continuation_lines_are_merged_deterministically(): void
    {
        $parser = app(GenericPdfParser::class);

        $transaction = $parser->parseMergedTransactionLine(
            '01/02/2026 TRANSFER TO VERY LONG BENEFICIARY NAME CONTINUED HERE 50,000.00 172,500.00'
        );

        $this->assertNotNull($transaction);
        $this->assertSame('2026-02-01', $transaction['date']);
        $this->assertSame('TRANSFER TO VERY LONG BENEFICIARY NAME CONTINUED HERE', $transaction['narration']);
        $this->assertSame(50000.0, $transaction['debit']);
        $this->assertSame(0.0, $transaction['credit']);
    }

    public function test_pdf_header_detector_accepts_fidelity_header_shape(): void
    {
        $parser = app(FidelityPdfParser::class);

        $this->assertTrue($parser->isFidelityHeaderLine(
            'Transaction Date Value Date Channel Details Pay in Pay out Balance'
        ));
    }

    public function test_fidelity_pdf_lines_are_grouped_into_transactions(): void
    {
        $parser = app(FidelityPdfParser::class);

        $result = $parser->parseFidelityLines([
            ['page' => 1, 'text' => 'Transactions'],
            ['page' => 1, 'text' => 'Transaction'],
            ['page' => 1, 'text' => 'Date'],
            ['page' => 1, 'text' => 'Value Date Channel Details Pay In Pay Out Balance'],
            ['page' => 1, 'text' => 'Opening Balance 3,300,021.91'],
            ['page' => 1, 'text' => '2-Jan-25 2-Jan-25 NIP'],
            ['page' => 1, 'text' => 'Transfer'],
            ['page' => 1, 'text' => 'Paystack/'],
            ['page' => 1, 'text' => 'PSST10DpCmpbwtRM06738083'],
            ['page' => 1, 'text' => '6,548.75 3,306,570.66'],
            ['page' => 1, 'text' => '3-Feb-25 1-Feb-25 NIP'],
            ['page' => 1, 'text' => 'Transfer'],
            ['page' => 1, 'text' => 'COB TRF TO AGHO GODST **1827'],
            ['page' => 1, 'text' => 'January UBA'],
            ['page' => 1, 'text' => '200,000.00 3,106,570.66'],
            ['page' => 1, 'text' => '18/01/2026'],
            ['page' => 1, 'text' => '1 of 17'],
            ['page' => 2, 'text' => 'Transaction'],
            ['page' => 2, 'text' => 'Date'],
            ['page' => 2, 'text' => 'Value Date Channel Details Pay In Pay Out Balance'],
            ['page' => 2, 'text' => '3-Feb-25 1-Feb-25 Others SMS ALERT CHARGES 01FEB 25 32.00 3,106,538.66'],
        ]);

        $this->assertCount(3, $result['transactions']);
        $this->assertSame('2025-01-02', $result['transactions'][0]['date']);
        $this->assertSame(6548.75, $result['transactions'][0]['credit']);
        $this->assertSame(0.0, $result['transactions'][0]['debit']);
        $this->assertSame('2025-02-03', $result['transactions'][1]['date']);
        $this->assertSame(0.0, $result['transactions'][1]['credit']);
        $this->assertSame(200000.0, $result['transactions'][1]['debit']);
        $this->assertSame('Transfer COB TRF TO AGHO GODST **1827 January UBA', $result['transactions'][1]['narration']);
        $this->assertSame(32.0, $result['transactions'][2]['debit']);
        $this->assertSame(3, $result['diagnostics']['total_transactions_returned']);
    }

    public function test_firstbank_header_detector_accepts_firstbank_shape(): void
    {
        $parser = app(FirstBankPdfParser::class);

        $this->assertTrue($parser->isFirstBankHeaderLine(
            'Trans Date Ref. NumberTransaction Details Value Date Withdrawal(DR)Deposit(CR) Balance'
        ));
    }

    public function test_firstbank_pdf_lines_are_grouped_into_transactions(): void
    {
        $parser = app(FirstBankPdfParser::class);

        $result = $parser->parseFirstBankLines([
            ['page' => 1, 'text' => 'Generated By abednegomercy5@gmail.com on 22-Mar-2026 11:26:51'],
            ['page' => 1, 'text' => 'Trans Date Ref. NumberTransaction Details Value Date Withdrawal(DR)Deposit(CR) Balance'],
            ['page' => 1, 'text' => 'Opening Balance 131.73'],
            ['page' => 1, 'text' => '22-Oct-2025 S19561701 POS TRAN-REX MICROFINANCE BANK'],
            ['page' => 1, 'text' => 'L/LA/NG/21102025 Ref000000822425'],
            ['page' => 1, 'text' => '22-Oct-2025 7.00 0.00 124.73'],
            ['page' => 1, 'text' => '03-Nov-2025 S98408745 23-Sep-2025 to 22-OCT-2025 SMS Alert Charge VAT'],
            ['page' => 1, 'text' => 'RefSMSAlert'],
            ['page' => 1, 'text' => '03-Nov-2025 20.70 0.00 1,081.03'],
            ['page' => 1, 'text' => '07-Nov-2025 S55913530 VAT On Mntce Fee: NMC :Q4-2025 RefCardVAT 07-Nov-2025 3.75 0.00 896.28'],
            ['page' => 1, 'text' => '17-Nov-2025 S77935723 FIP:/REX MICROFINANCE B/Transfer to ABEDNEGO'],
            ['page' => 1, 'text' => 'MERCY Ref011082834323'],
            ['page' => 1, 'text' => '17-Nov-2025 0.00 50.00 888.28'],
            ['page' => 1, 'text' => 'Page 1'],
        ]);

        $this->assertCount(4, $result['transactions']);
        $this->assertSame('2025-10-22', $result['transactions'][0]['date']);
        $this->assertSame(7.0, $result['transactions'][0]['debit']);
        $this->assertSame(0.0, $result['transactions'][0]['credit']);
        $this->assertStringContainsString('POS TRAN-REX MICROFINANCE BANK', $result['transactions'][0]['narration']);
        $this->assertSame('S19561701', $result['transactions'][0]['raw_row']['reference']);
        $this->assertSame('2025-11-03', $result['transactions'][1]['date']);
        $this->assertSame(20.7, $result['transactions'][1]['debit']);
        $this->assertStringContainsString('SMS Alert Charge VAT', $result['transactions'][1]['narration']);
        $this->assertSame(3.75, $result['transactions'][2]['debit']);
        $this->assertSame(50.0, $result['transactions'][3]['credit']);
        $this->assertStringContainsString('Transfer to ABEDNEGO MERCY', $result['transactions'][3]['narration']);
    }

    public function test_gtbank_header_detector_accepts_gtbank_shape(): void
    {
        $parser = app(GtbankPdfParser::class);

        $this->assertTrue($parser->isGtbankHeaderLine(
            'Trans. Date Value. Date Reference Debits Credits Balance Originating Branch Remarks'
        ));
    }

    public function test_gtbank_pdf_lines_are_grouped_into_transactions(): void
    {
        $parser = app(GtbankPdfParser::class);

        $result = $parser->parseGtbankLines([
            ['page' => 1, 'text' => 'Opening Balance 2,377.50'],
            ['page' => 1, 'text' => 'CUSTOMER STATEMENT'],
            ['page' => 1, 'text' => 'Trans. Date Value. Date Reference Debits Credits Balance Originating Branch Remarks'],
            ['page' => 1, 'text' => "08-Oct-2025 08-Oct-2025 '1500832510081324"],
            ['page' => 1, 'text' => '3204NIP'],
            ['page' => 1, 'text' => '50,000.00 52,377.50 635 AKIN ADESOLA TRANSFER BETWEEN CUSTOMERS'],
            ['page' => 1, 'text' => '150083251008132432048152007657-TECHCABAL-'],
            ['page' => 1, 'text' => '150083-OPEYEMI EMMANUEL .'],
            ['page' => 1, 'text' => "08-Oct-2025 08-Oct-2025 'GTW 41,900.00 10,477.50 635 AKIN ADESOLA NIBSS Instant Payment Outward"],
            ['page' => 1, 'text' => '000013251008132640000465565616 TECH CABAL'],
            ['page' => 1, 'text' => 'TO PAYSTACKTITAN - PAYSTACK CHECKOUT'],
            ['page' => 1, 'text' => "08-Oct-2025 08-Oct-2025 'GTW 25.00 10,452.50 635 AKIN ADESOLA Commission on NIP TransferCHARGES"],
        ]);

        $this->assertCount(3, $result['transactions']);
        $this->assertSame('2025-10-08', $result['transactions'][0]['date']);
        $this->assertSame(50000.0, $result['transactions'][0]['credit']);
        $this->assertSame(0.0, $result['transactions'][0]['debit']);
        $this->assertStringContainsString('TRANSFER BETWEEN CUSTOMERS', $result['transactions'][0]['narration']);
        $this->assertSame(0.0, $result['transactions'][1]['credit']);
        $this->assertSame(41900.0, $result['transactions'][1]['debit']);
        $this->assertStringContainsString('NIBSS Instant Payment Outward', $result['transactions'][1]['narration']);
        $this->assertSame(25.0, $result['transactions'][2]['debit']);
    }

    public function test_opay_header_detector_accepts_opay_shape(): void
    {
        $parser = app(OpayPdfParser::class);

        $this->assertTrue($parser->isOpayHeaderLine('Trans. Time Value Date Description Debit(₦) Credit(₦)'));
        $this->assertTrue($parser->isOpayHeaderLine('Balance After( ₦)'));
        $this->assertTrue($parser->isOpayHeaderLine('Channel Transaction Reference'));
    }

    public function test_opay_pdf_lines_are_grouped_into_transactions(): void
    {
        $parser = app(OpayPdfParser::class);

        $result = $parser->parseOpayLines([
            ['page' => 1, 'text' => 'Wallet Account'],
            ['page' => 1, 'text' => 'Account Statement'],
            ['page' => 1, 'text' => 'Trans. Time Value Date Description Debit(₦) Credit(₦)'],
            ['page' => 1, 'text' => 'Balance After( ₦)'],
            ['page' => 1, 'text' => 'Channel Transaction Reference'],
            ['page' => 1, 'text' => '17 Mar 2026 14:34:46 17 Mar 2026'],
            ['page' => 1, 'text' => 'Transfer from ANGELA EHI OBETO | OPay | 803****872 |'],
            ['page' => 1, 'text' => 'zonal account'],
            ['page' => 1, 'text' => '-- 50,000.00 64,349.01 Mobile 260317010100210183013181'],
            ['page' => 1, 'text' => '17 Mar 2026 15:44:48 17 Mar 2026'],
            ['page' => 1, 'text' => 'Transfer from IFAKO INTERNATIONAL SCHOOL |'],
            ['page' => 1, 'text' => 'Guaranty Trust Bank | 001****299 | Via GAPSLITE Napps'],
            ['page' => 1, 'text' => 'gen meeting hosting'],
            ['page' => 1, 'text' => 'REF217819184100001000002603171044 to OPEYEMI'],
            ['page' => 1, 'text' => 'FOLAJIMI EMMANUE'],
            ['page' => 1, 'text' => '-- 100,000.00 164,349.01 Mobile'],
            ['page' => 1, 'text' => '000013260317154448000'],
            ['page' => 1, 'text' => '050653035'],
            ['page' => 2, 'text' => 'Savings Account'],
            ['page' => 2, 'text' => 'No transaction records'],
        ]);

        $this->assertCount(2, $result['transactions']);
        $this->assertSame('2026-03-17', $result['transactions'][0]['date']);
        $this->assertSame(50000.0, $result['transactions'][0]['credit']);
        $this->assertSame(0.0, $result['transactions'][0]['debit']);
        $this->assertStringContainsString('Transfer from ANGELA EHI OBETO', $result['transactions'][0]['narration']);
        $this->assertSame('Mobile', $result['transactions'][0]['raw_row']['channel']);
        $this->assertSame('260317010100210183013181', $result['transactions'][0]['raw_row']['reference']);
        $this->assertSame(100000.0, $result['transactions'][1]['credit']);
        $this->assertSame('000013260317154448000 050653035', $result['transactions'][1]['raw_row']['reference']);
    }

    public function test_rex_header_detector_accepts_rex_shape(): void
    {
        $parser = app(RexPdfParser::class);

        $this->assertTrue($parser->isRexHeaderLine('Trans. Date Narration Debit Credit Balance (₦)'));
    }

    public function test_rex_pdf_lines_are_grouped_into_transactions(): void
    {
        $parser = app(RexPdfParser::class);

        $result = $parser->parseRexLines([
            ['page' => 1, 'text' => 'REX MICROFINANCE BANK'],
            ['page' => 1, 'text' => 'ACCOUNT STATEMENT'],
            ['page' => 1, 'text' => 'Opening Balance'],
            ['page' => 1, 'text' => '₦1,500,500.00'],
            ['page' => 1, 'text' => 'Trans. Date Narration Debit Credit Balance (₦)'],
            ['page' => 1, 'text' => 'Jun 4, 2025 Card Purchase|Ref|003843071867 200.00 1,500,700.00'],
            ['page' => 1, 'text' => 'Jun 4, 2025 testing|Ref|DIBFT1550437508752 -350.00 1,500,350.00'],
            ['page' => 1, 'text' => 'Jul 2, 2025 000013250702105306000260311616 NIP Transfer to opeyemi Emmanuel.'],
            ['page' => 1, 'text' => '000013250702105306000260311616 IFO opeyemi Emmanuel 0000453439'],
            ['page' => 1, 'text' => 'fromEMMANUEL FOLAJIMI OPEYEMI'],
            ['page' => 1, 'text' => '30.00 1,005,477.00'],
        ]);

        $this->assertCount(3, $result['transactions']);
        $this->assertSame('2025-06-04', $result['transactions'][0]['date']);
        $this->assertSame(200.0, $result['transactions'][0]['credit']);
        $this->assertSame(0.0, $result['transactions'][0]['debit']);
        $this->assertSame(0.0, $result['transactions'][1]['credit']);
        $this->assertSame(350.0, $result['transactions'][1]['debit']);
        $this->assertStringContainsString('NIP Transfer to opeyemi Emmanuel.', $result['transactions'][2]['narration']);
        $this->assertSame(30.0, $result['transactions'][2]['credit']);
    }

    public function test_sterling_header_detector_accepts_sterling_shape(): void
    {
        $parser = app(SterlingPdfParser::class);

        $this->assertTrue($parser->isSterlingHeaderLine('Trans Date Value Date'));
        $this->assertTrue($parser->isSterlingHeaderLine('Reference/Session'));
        $this->assertTrue($parser->isSterlingHeaderLine('ChannelNarration Money In'));
    }

    public function test_sterling_pdf_lines_are_grouped_into_transactions(): void
    {
        $parser = app(SterlingPdfParser::class);

        $result = $parser->parseSterlingLines([
            ['page' => 1, 'text' => 'www.sterling.ng'],
            ['page' => 1, 'text' => 'Opening balance: 504.84'],
            ['page' => 1, 'text' => 'Trans Date Value Date'],
            ['page' => 1, 'text' => 'Reference/Session'],
            ['page' => 1, 'text' => 'ID'],
            ['page' => 1, 'text' => 'ChannelNarration Money In'],
            ['page' => 1, 'text' => 'Money'],
            ['page' => 1, 'text' => 'Out'],
            ['page' => 1, 'text' => 'Balance'],
            ['page' => 1, 'text' => '25/Oct/202425/Oct/2024 216594956 - Capitalization of Interest Accruals for period 23rd'],
            ['page' => 1, 'text' => 'August to 29th September 2024'],
            ['page' => 1, 'text' => '4.22 - 509.06'],
            ['page' => 1, 'text' => '25/Oct/202425/Oct/2024 216595087 - WTH charge for interest Capitalization for period 23rd'],
            ['page' => 1, 'text' => 'August to 29th September 2024'],
            ['page' => 1, 'text' => '- 0.42 508.64'],
            ['page' => 1, 'text' => '01/Dec/202402/Dec/2024 384910307/00001424'],
            ['page' => 1, 'text' => '1201141049293912844'],
            ['page' => 1, 'text' => '221'],
            ['page' => 1, 'text' => 'BANKNIP From 000014 PAYREF:'],
            ['page' => 1, 'text' => '000014241201141033231892344028 SENDER: RITA'],
            ['page' => 1, 'text' => 'OGHENEHOTHUKE EMMANUEL'],
            ['page' => 1, 'text' => '200,000.00 -200,006.98'],
            ['page' => 1, 'text' => 'Page 1 of 2'],
        ]);

        $this->assertCount(3, $result['transactions']);
        $this->assertSame('2024-10-25', $result['transactions'][0]['date']);
        $this->assertSame(4.22, $result['transactions'][0]['credit']);
        $this->assertSame(0.0, $result['transactions'][0]['debit']);
        $this->assertStringContainsString('Capitalization of Interest Accruals', $result['transactions'][0]['narration']);
        $this->assertSame('2024-10-25', $result['transactions'][1]['date']);
        $this->assertSame(0.0, $result['transactions'][1]['credit']);
        $this->assertSame(0.42, $result['transactions'][1]['debit']);
        $this->assertSame('2024-12-01', $result['transactions'][2]['date']);
        $this->assertSame(200000.0, $result['transactions'][2]['credit']);
        $this->assertStringContainsString('BANKNIP From 000014 PAYREF:', $result['transactions'][2]['narration']);
        $this->assertSame('384910307/00001424 1201141049293912844 221', $result['transactions'][2]['raw_row']['reference']);
    }
}

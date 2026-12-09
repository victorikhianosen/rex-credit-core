<?php

namespace App\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Throwable;


class ExportParReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $userId;

    public function __construct($userId)
    {
        $this->userId = $userId;
    }

    public function handle()
    {
        $date = Carbon::now()->format('Y-m-d_His');
        $fileType = 'xlsx';
        $filename = "PAR_Report_{$date}.{$fileType}";
        $path = "exports/{$filename}";

        // Get data in chunks to reduce memory load
        $headings = [
            'S/N',
            'Account Number',
            'NUBAN',
            'Account Officer',
            'Customer Name',
            'Gender',
            'Branch',
            'Disbursement Date',
            'Maturation Date',
            'Economic Sector',
            'Loan Product',
            'Linked Account No.',
            'Customer Account Balance',
            'Loan Amount',
            'Principal Bal.',
            'Total Outst. Prin.',
            'Past Due Prin.',
            'Past Due Interest',
            'Total Outstanding Amount',
            'Loan Arrears',
            'Paid Principal',
            'Due Interest',
            'Paid Interest',
            'Days OverDue',
            'Status',
            'Past Due Date',
            'Last Repayment Date',
            'Last Payment Date',
            'Last Payment Amount',
            'Repayment mode',
            'Next repayment Date',
            'BVN',
            'Loan Interest Rate',
            'Unpaid Interest',
            'Effective Date',
            'Repayment Start Date'
        ];// (same as before)
        
        $tempFile = storage_path("app/{$path}");
        $rows = [];

        DB::table('loans as l')
            ->join('borrowers as b', 'l.borrower_id', '=', 'b.id')
            ->leftJoin('savings as s', 'b.id', '=', 's.borrower_id')
            ->leftJoin('branches as br', 'b.branch_id', '=', 'br.id')
            ->leftJoin('loan_products as lp', 'l.loan_product_id', '=', 'lp.id')
            ->leftJoin('savings_products as sp', 's.savings_product_id', '=', 'sp.id')
            ->orderBy('l.id')
            ->chunk(2000, function ($chunk) use (&$rows) {
                foreach ($chunk as $r) {
                    $rows[] = (array) $r;
                }
            });


        Excel::store(new class(collect($rows), $headings)
            implements \Maatwebsite\Excel\Concerns\FromCollection,
                       \Maatwebsite\Excel\Concerns\WithHeadings {
            private $rows; private $headings;
            public function __construct($rows, $headings) { $this->rows = $rows; $this->headings = $headings; }
            public function collection() { return $this->rows; }
            public function headings(): array { return $this->headings; }
        }, $path, 'local', ExcelFormat::XLSX);

        // Built on the scratch disk, then kept in S3 with the other permanent files.
        $contents = Storage::disk('local')->get($path);
        Storage::disk('local')->delete($path);
        $files = app(\App\Services\FileUploadService::class);
        $downloadUrl = $files->downloadUrl($files->putGenerated($path, $contents));

        // optionally, notify user by email or notification
        \Log::info("PAR export completed for user {$this->userId}: {$downloadUrl}");
    }

    public function failed(Throwable $exception)
    {
        \Log::error("PAR Export failed: " . $exception->getMessage());
    }
}

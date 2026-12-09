<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BorrowersExport implements FromQuery, WithHeadings, WithMapping, WithChunkReading
{
    public function __construct(private Builder $query)
    {
    }

    public function query()
    {
        return $this->query;
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    public function headings(): array
    {
        return [
            'Full Name',
            'Business Name',
            'Unique #',
            'Mobile',
            'Email',
            'Savings Account Numbers',
            'Open Loans Balance',
            'KYC Status',
            'Account Status',
        ];
    }

    public function map($borrower): array
    {
        return [
            trim($borrower->first_name . ' ' . $borrower->last_name),
            $borrower->business_name,
            $borrower->unique_number,
            $borrower->phone,
            $borrower->email,
            $borrower->savings_account_numbers,
            number_format((float) ($borrower->open_loans_sum_loan_amount ?? 0), 2, '.', ''),
            $borrower->kyc_status,
            $borrower->status,
        ];
    }
}

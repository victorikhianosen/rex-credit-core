<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Borrowers who transacted within a given window, with identity/profile
 * details for audit/compliance review. Built on an Eloquent Builder (not a
 * raw query) specifically so bvn/nin resolve through Borrower's SafeEncrypted
 * casts instead of coming back as ciphertext.
 */
class BorrowerTransactionActivityExport implements FromQuery, WithHeadings, WithMapping, WithChunkReading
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
            'Savings Account Numbers',
            'Phone',
            'Email',
            'Address',
            'State',
            'LGA',
            'BVN',
            'NIN',
            'QoreID Verification',
            'Latitude',
            'Longitude',
            'Transaction Count',
        ];
    }

    public function map($borrower): array
    {
        return [
            trim($borrower->first_name . ' ' . $borrower->last_name),
            $borrower->savings_account_numbers,
            $borrower->phone,
            $borrower->email,
            $borrower->address,
            $borrower->state,
            $borrower->city,
            $borrower->bvn,
            $borrower->nin,
            $borrower->qoreid_summary ?: '—',
            $borrower->geo_latitude,
            $borrower->geo_longitude,
            (int) ($borrower->transaction_count ?? 0),
        ];
    }
}

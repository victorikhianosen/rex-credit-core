<?php

namespace App\Exports;

use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TransactionMonitorExport implements FromQuery, WithHeadings, WithMapping, WithChunkReading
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
            'Date / Time',
            'Provider',
            'Customer',
            'Account',
            'Type',
            'Amount',
            'Category',
            'Status',
            'Description',
            'RRN',
            'Session ID',
        ];
    }

    public function map($tx): array
    {
        return [
            \Carbon\Carbon::parse($tx->txn_date)->format('d M Y H:i:s'),
            $tx->provider ?? '—',
            $tx->customer_name,
            $tx->account_ref,
            ucfirst(str_replace('_', ' ', $tx->transaction_type ?? $tx->direction)),
            number_format((float) $tx->amount, 2, '.', ''),
            $tx->category ? ucfirst(str_replace('_', ' ', $tx->category)) : '—',
            $tx->status ?? '—',
            $tx->description,
            // Same rule as the page: RRN for POS rows, session ID for everything else.
            $tx->rrn ?? '',
            empty($tx->rrn) ? ($tx->session_id ?? '') : '',
        ];
    }
}

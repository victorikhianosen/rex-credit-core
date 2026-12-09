<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class GenericReportExport implements FromCollection, WithHeadings
{
    protected $rows;
    protected $columns;
    protected $columnLabels;

    public function __construct(Collection $rows, array $columns, array $columnLabels)
    {
        $this->rows = $rows;
        $this->columns = $columns;
        $this->columnLabels = $columnLabels;
    }

    public function collection()
    {
        return $this->rows->map(function ($row) {
            $data = [];
            foreach ($this->columns as $col) {
                $data[] = $row[$col] ?? null;
            }
            return $data;
        });
    }

    public function headings(): array
    {
        $headers = [];
        foreach ($this->columns as $col) {
            $headers[] = $this->columnLabels[$col] ?? ucfirst(str_replace('_', ' ', $col));
        }
        return $headers;
    }
}

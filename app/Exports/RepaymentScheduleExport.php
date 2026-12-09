<?php

namespace App\Exports;

use App\Models\Loan;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromArray;

class RepaymentScheduleExport implements FromArray
{
    protected $schedules;

    public function __construct(array $schedules)
    {
        $this->schedules = $schedules;
    }

    public function array(): array
    {
        return $this->schedules;
    }
}

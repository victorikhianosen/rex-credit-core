<?php


namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LoanCollectionExport implements FromCollection, WithHeadings
{
    protected $loanRepayments;
    protected $columns;

    public function __construct($loanRepayments, $columns)
    {
        $this->loanRepayments = $loanRepayments;
        $this->columns = $columns;
    }

    public function collection()
    {
        // Transform data according to columns
        return $this->loanRepayments->map(function ($loan) {
            // dd($loan, $this->columns);
            $data = [];
            foreach ($this->columns as $column) {
           
                $data[$column] = $loan[$column]; // Adjust according to your data structure
                
            }
          
            return $data;
        });
    }

    public function headings(): array
    {
        return $this->columns;
    }
}

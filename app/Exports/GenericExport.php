<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Illuminate\Support\Collection;

class GenericExport implements FromCollection
{
    protected $data;
    protected $fields;

    public function __construct($data, $fields)
    {
        $this->data = collect($data)->map(fn($d) => (array) $d);
        $this->fields = $fields;
    }

    public function collection()
    {
        return collect([$this->fields])->merge($this->data);
    }
}

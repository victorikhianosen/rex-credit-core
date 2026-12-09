<?php

namespace App\Exports;

use App\Models\FixedAsset;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FixedAssetsExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    protected $assets;

    public function __construct($assets)
    {
        $this->assets = $assets;
    }

    public function collection()
    {
        return $this->assets;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Type',
            'Purchase/Opening',
            'Book Value',
            'Scrap Value',
            'Lifespan (Periods)',
            'Depreciation Frequency',
            'Monthly Depreciation',
            'Accumulated Depreciation',
            'Net Book Value',
            'Depreciation Rate (%)',
            'Purchase/Opening Date',
            'Status',
            'Sold',
            'Sold Date',
            'Sold Price',
        ];
    }

    public function map($asset): array
    {
        $bookValue = floatval($asset->book_value);
        $scrapValue = floatval($asset->scrap_value ?? 0);
        $lifespan = intval($asset->lifespan ?? 0);
        $frequency = strtolower($asset->depreciation_frequency ?? '');

        $monthlyDepreciation = 0;
        if ($lifespan > 0) {
            $periodDep = ($bookValue - $scrapValue) / $lifespan;
            $monthlyDepreciation = ($frequency === 'monthly') ? $periodDep : $periodDep / 12;
        } elseif (floatval($asset->depreciate_rate ?? 0) > 0) {
            // depreciate_rate is stored as a period % of book value; treat as annual when frequency isn't monthly
            $periodAmount = $bookValue * (floatval($asset->depreciate_rate) / 100);
            $monthlyDepreciation = ($frequency === 'monthly') ? $periodAmount : $periodAmount / 12;
        }

        return [
            $asset->id,
            $asset->name ?? '-',
            $asset->asset_type,
            $asset->is_purchased_or_opening_value == 0 ? 'Purchase' : 'Opening Value',
            number_format($bookValue, 2),
            number_format($scrapValue, 2),
            $lifespan ?: '-',
            $asset->depreciation_frequency ?? '-',
            number_format($monthlyDepreciation, 2),
            number_format(floatval($asset->accumulated_depreciation ?? 0), 2),
            number_format(floatval($asset->net_book_value ?? 0), 2),
            $asset->depreciate_rate ?? '-',
            $asset->date,
            $asset->status ?? 'Active',
            $asset->asset_sold ? 'Sold' : 'Not Sold',
            $asset->asset_sold ? $asset->sold_date : '-',
            $asset->asset_sold ? number_format(floatval($asset->sold_value), 2) : '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

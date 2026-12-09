<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GenericExport;
use PDF;
use Throwable;

class DataExporter
{
    /**
     * Export table data to CSV, Excel, or PDF
     *
     * @param string $table
     * @param array $fields
     * @param array $filters
     * @param string $type (csv|excel|pdf)
     * @return string download URL
     */
    public static function export(string $table, array $fields, array $filters = [], string $type = 'csv'): string
    {
        $fileName = "{$table}_" . Carbon::now()->format('Ymd_His') . "_" . Str::random(6);
        $filePath = "exports/{$fileName}.{$type}";
        $storagePath = tempnam(sys_get_temp_dir(), 'export_');

        try {
            // Build base query
            $query = DB::table($table)->select($fields);

            // Optional date range filters
            if (!empty($filters['start_date']) && !empty($filters['end_date']) && isset($filters['date_field'])) {
                $query->whereBetween($filters['date_field'], [
                    $filters['start_date'],
                    $filters['end_date']
                ]);
            }

            // Stream results to avoid memory exhaustion
            $data = $query->orderBy($fields[0] ?? 'id')->lazy();

            switch ($type) {
                case 'csv':
                    self::exportCSV($data, $fields, $storagePath);
                    break;

                case 'excel':
                    self::exportExcel($data, $fields, $storagePath);
                    break;

                case 'pdf':
                    self::exportPDF($data, $fields, $storagePath);
                    break;

                default:
                    throw new \InvalidArgumentException("Unsupported export type: {$type}");
            }

            // Kept with the other permanent files (S3); the scratch copy is removed.
            $files = app(\App\Services\FileUploadService::class);
            $reference = $files->putGenerated($filePath, file_get_contents($storagePath));
            @unlink($storagePath);

            return $files->downloadUrl($reference);
        } catch (Throwable $e) {
            Log::error("Export failed for table {$table}: " . $e->getMessage());
            throw $e;
        }
    }

    protected static function exportCSV($data, $fields, $path)
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, $fields);

        foreach ($data as $row) {
            fputcsv($handle, (array) $row);
        }

        fclose($handle);
    }

    protected static function exportExcel($data, $fields, $path)
    {
        $export = new GenericExport($data, $fields);
        Excel::store($export, str_replace(storage_path('app/'), '', $path), 'local');
    }

    protected static function exportPDF($data, $fields, $path)
    {
        $pdf = PDF::loadView('exports.generic', [
            'fields' => $fields,
            'records' => $data
        ])->setPaper('a4', 'landscape');

        $pdf->save($path);
    }
}

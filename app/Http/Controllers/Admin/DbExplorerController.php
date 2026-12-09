<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DbExplorerController extends Controller
{
    public function index()
    {
        $tables = collect($this->tableNames())
            ->map(function (string $table) {
                $columns = $this->columnsFor($table);
                $count = DB::selectOne('SELECT COUNT(*) AS total FROM ' . $this->quoteIdentifier($table));

                return [
                    'name' => $table,
                    'row_count' => (int) ($count->total ?? 0),
                    'column_count' => count($columns),
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('admin.db_explorer.index', [
            'tables' => $tables,
        ]);
    }

    public function show(Request $request, string $table)
    {
        $this->assertTableExists($table);

        $columns = $this->columnsFor($table);
        $columnNames = array_map(static fn ($column) => $column['name'], $columns);
        $requestedPerPage = (int) $request->query('per_page', 50);
        $perPage = $requestedPerPage > 0 ? min($requestedPerPage, 100) : 50;
        $searchColumn = trim((string) $request->query('search_col', ''));
        $searchValue = trim((string) $request->query('search_val', ''));

        if ($searchColumn !== '' && !in_array($searchColumn, $columnNames, true)) {
            abort(404, 'Column not found.');
        }

        $sortBy = trim((string) $request->query('sort_by', ''));
        $sortDir = strtolower((string) $request->query('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy !== '' && !in_array($sortBy, $columnNames, true)) {
            abort(404, 'Column not found.');
        }

        $rows = DB::table($table)
            ->when($searchColumn !== '' && $searchValue !== '', function ($query) use ($searchColumn, $searchValue) {
                $query->where($searchColumn, 'like', '%' . $searchValue . '%');
            })
            ->when($sortBy !== '', function ($query) use ($sortBy, $sortDir) {
                $query->orderBy($sortBy, $sortDir);
            })
            ->paginate($perPage)
            ->appends($request->query());

        return view('admin.db_explorer.show', [
            'table' => $table,
            'columns' => $columnNames,
            'rows' => $rows,
            'perPage' => $perPage,
            'searchColumn' => $searchColumn,
            'searchValue' => $searchValue,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
        ]);
    }

    private function assertTableExists(string $table): void
    {
        if (!in_array($table, $this->tableNames(), true)) {
            abort(404, 'Table not found.');
        }
    }

    private function tableNames(): array
    {
        $rows = DB::select('SHOW TABLES');
        $tables = array_map(static function ($row) {
            return (string) array_values((array) $row)[0];
        }, $rows);

        sort($tables, SORT_NATURAL | SORT_FLAG_CASE);

        return $tables;
    }

    private function columnsFor(string $table): array
    {
        $rows = DB::select('SHOW COLUMNS FROM ' . $this->quoteIdentifier($table));

        return array_map(static function ($row) {
            return [
                'name' => (string) $row->Field,
                'type' => (string) $row->Type,
            ];
        }, $rows);
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}

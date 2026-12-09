<?php

namespace App\Http\Controllers\API\V1;

use App\Exceptions\StatementExtractionException;
use App\Http\Controllers\Controller;
use App\Services\BankStatementExtractionService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BankStatementExtractionController extends Controller
{
    use ApiResponse;

    public function extract(Request $request, BankStatementExtractionService $service)
    {
        $maxUploadSizeKb = (int) config('statement_parser.max_upload_size_kb', 20480);

        $request->validate([
            'file' => 'required|file|mimes:pdf,csv,xlsx|max:' . $maxUploadSizeKb,
            'sheet_name' => 'nullable|string|max:150',
            'header_row' => 'nullable|integer|min:1|max:100',
            'has_header' => 'nullable|boolean',
        ]);

        try {
            $result = $service->extract($request->file('file'), [
                'sheet_name' => $request->input('sheet_name'),
                'header_row' => $request->input('header_row'),
                'has_header' => $request->input('has_header', true),
            ]);

            return $this->success($result, 'Statement extracted successfully');
        } catch (StatementExtractionException $e) {
            return $this->error($e->getMessage(), $e->statusCode());
        } catch (\Throwable $e) {
            Log::error('Statement extraction API failed', [
                'error' => $e->getMessage(),
            ]);

            return $this->error('Failed to extract statement.', 500);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\BulkScheduleMergeJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class BulkScheduleMergeController extends Controller
{
    public function showForm(Request $request)
    {
        $cacheKey  = $request->query('key');
        $jobResult = $cacheKey ? Cache::get($cacheKey) : null;

        return view('admin.bulk_schedule_merge', compact('jobResult', 'cacheKey'));
    }

    public function process(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $filePath = $request->file('csv_file')->store('bulk_merge_csv');
        $cacheKey = 'bulk_schedule_merge_' . auth()->id() . '_' . Str::uuid();

        BulkScheduleMergeJob::dispatch(
            $filePath,
            auth()->user()->company_id,
            $cacheKey,
        );

        return redirect()->route('admin.bulk-schedule-merge.show', ['key' => $cacheKey]);
    }
}

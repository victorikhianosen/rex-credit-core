<?php

namespace App\Http\Controllers;

use App\Services\ScheduleAnomalyService;
use Illuminate\Http\Request;

class ScheduleAnomalyController extends Controller
{
    public function preview()
    {
        $companyId = authCompany()->id;
        $results   = app(ScheduleAnomalyService::class)->detect($companyId);

        return view('loans.schedule_anomaly', [
            'results'   => $results,
            'totalLoans' => count($results),
            'totalSchedules' => array_sum(array_map(fn($r) => count($r['schedules_to_zero']), $results)),
        ]);
    }

    public function persist(Request $request)
    {
        $request->validate([
            'schedule_ids'   => ['required', 'array', 'min:1'],
            'schedule_ids.*' => ['integer', 'min:1'],
        ]);

        $updated = app(ScheduleAnomalyService::class)->persist($request->schedule_ids);

        return redirect()->route('schedule-anomaly.preview')
            ->with('success', "Done. {$updated} schedule(s) zeroed successfully.");
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CreditAi\ModelRouter;
use App\Services\CreditAi\ModelTrainer;
use App\Services\CreditAi\MonitoringReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Credit AI dashboard: how the risk model is performing, which models each
 * AI task is routed to and what they cost, and the credit knowledge base the
 * memo draws on.
 */
class CreditAiController extends Controller
{
    public function index(MonitoringReport $report, ModelRouter $router)
    {
        $companyId = auth()->user()->company_id;

        $models = DB::table('credit_models')
            ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))
            ->orderByDesc('id')->limit(20)->get()
            ->map(function ($m) {
                $m->metrics = json_decode((string) $m->metrics, true) ?: [];
                $m->warnings = json_decode((string) $m->warnings, true) ?: [];

                return $m;
            });

        $routing = [];
        foreach (array_keys((array) config('credit_ai.tasks')) as $task) {
            $routing[$task] = ['order' => $router->modelsFor($task), 'ranking' => $router->ranking($task)];
        }

        $spend = DB::table('credit_ai_calls')
            ->where('company_id', $companyId)
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('task, model_used, COUNT(*) AS calls, SUM(cost_usd) AS cost, AVG(latency_ms) AS ms, SUM(status = "error") AS errors')
            ->groupBy('task', 'model_used')->orderBy('task')->get();

        return view('admin.credit_ai.index', [
            'report' => $report->build($companyId),
            'models' => $models,
            'routing' => $routing,
            'spend' => $spend,
            'evalCases' => DB::table('credit_eval_cases')->where('company_id', $companyId)->where('active', true)->count(),
            'labels' => DB::table('credit_outcomes')->where('company_id', $companyId)->selectRaw('label_status, COUNT(*) AS n, SUM(bad = 1) AS bad')->groupBy('label_status')->get()->keyBy('label_status'),
        ]);
    }

    public function promote(int $id, ModelTrainer $trainer)
    {
        $model = DB::table('credit_models')->where('id', $id)->first();
        abort_unless($model && $model->kind === 'logistic', 404);
        abort_unless($model->company_id === null || (int) $model->company_id === (int) auth()->user()->company_id, 404);

        return $trainer->promoteIfBetter($id, $model->company_id)
            ? back()->with('message', "Model {$model->version} is now the champion.")
            : back()->with('error', 'Not promoted: it does not beat the current champion on out-of-time Gini by the required margin.');
    }

    public function knowledge(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $entries = DB::table('credit_knowledge')
            ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))
            ->orderByDesc('active')->orderBy('kind')->orderBy('title')->get();
        $editing = $request->filled('edit') ? $entries->firstWhere('id', (int) $request->input('edit')) : null;

        return view('admin.credit_ai.knowledge', compact('entries', 'editing'));
    }

    public function saveKnowledge(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|integer',
            'kind' => 'required|in:policy,sector,counterparty,lesson,committee',
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:10000',
            'sector' => 'nullable|string|max:120',
            'counterparty' => 'nullable|string|max:120',
            'tags' => 'nullable|string|max:500',
        ]);
        $companyId = auth()->user()->company_id;

        $values = [
            'kind' => $validated['kind'],
            'title' => $validated['title'],
            'body' => $validated['body'],
            'sector' => $validated['sector'] ?? null,
            'counterparty' => $validated['counterparty'] ?? null,
            'tags' => json_encode(array_values(array_filter(array_map('trim', explode(',', (string) ($validated['tags'] ?? '')))))),
            'updated_at' => now(),
        ];

        if (! empty($validated['id'])) {
            $updated = DB::table('credit_knowledge')->where('id', $validated['id'])->where('company_id', $companyId)->update($values);
            abort_unless($updated || DB::table('credit_knowledge')->where('id', $validated['id'])->where('company_id', $companyId)->exists(), 404);
        } else {
            DB::table('credit_knowledge')->insert($values + [
                'company_id' => $companyId, 'active' => true, 'created_by' => auth()->id(), 'created_at' => now(),
            ]);
        }

        return redirect()->route('credit-ai.knowledge')->with('message', 'Knowledge entry saved.');
    }

    public function toggleKnowledge(int $id)
    {
        $entry = DB::table('credit_knowledge')->where('id', $id)->where('company_id', auth()->user()->company_id)->first();
        abort_unless($entry, 404);
        DB::table('credit_knowledge')->where('id', $id)->update(['active' => ! $entry->active, 'updated_at' => now()]);

        return back()->with('message', $entry->active ? 'Entry retired.' : 'Entry re-activated.');
    }
}

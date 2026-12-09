<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SettlementFloat;
use App\Models\SettlementFloatMovement;
use App\Services\SettlementFloatService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Tracked balance of the prefunded CIP (CoralPay) float — see SettlementFloatService.
 */
class SettlementFloatController extends Controller
{
    public function __construct(private SettlementFloatService $service)
    {
    }

    public function index(Request $request)
    {
        $float = $this->service->forCompany($this->companyId());

        $movements = $float
            ? $this->filteredMovements($float, $request)->orderByDesc('id')->paginate(50)->withQueryString()
            : null;

        return view('admin.settlement_float.index', [
            'float'          => $float,
            'movements'      => $movements,
            'openCount'      => $float ? $float->movements()->where('is_open', true)->count() : 0,
            'hourlyBurn'     => $float ? $this->service->hourlyBurn($float) : 0,
            'hoursRemaining' => $float ? $this->service->hoursRemaining($float) : null,
            'canManage'      => (bool) optional(auth()->user()->staff)->hasPermission('settlement_float_manage'),
        ]);
    }

    public function setUp(Request $request)
    {
        $validated = $request->validate([
            'opening_balance' => 'required|numeric|min:0',
            'note'            => 'required|string|max:1000',
        ]);

        if ($this->service->forCompany($this->companyId())) {
            return back()->with('error', 'The CIP float is already set up — use Adjust to correct the balance.');
        }

        $float = $this->service->setUp($this->companyId(), (float) $validated['opening_balance'], $validated['note'], $this->staffName());
        $this->service->checkAlerts($float->fresh());

        return back()->with('message', 'CIP float set up. Transfers from now on will reduce the balance.');
    }

    public function fund(Request $request)
    {
        $validated = $request->validate([
            'amount'    => 'required|numeric|gt:0',
            'reference' => 'nullable|string|max:191',
            'note'      => 'nullable|string|max:1000',
        ]);

        $this->service->recordFunding($this->float(), (float) $validated['amount'], $validated['reference'] ?? null, $validated['note'] ?? null, $this->staffName());

        return back()->with('message', 'Funding of ₦' . number_format((float) $validated['amount'], 2) . ' recorded.');
    }

    public function adjust(Request $request)
    {
        $validated = $request->validate([
            'actual_balance' => 'required|numeric',
            'note'           => 'required|string|max:1000',
        ]);

        $this->service->adjustTo($this->float(), (float) $validated['actual_balance'], $validated['note'], $this->staffName());

        return back()->with('message', 'Balance adjusted to ₦' . number_format((float) $validated['actual_balance'], 2) . '.');
    }

    public function settings(Request $request)
    {
        $validated = $request->validate([
            'low_threshold'      => 'required|numeric|min:0',
            'critical_threshold' => 'required|numeric|min:0|lte:low_threshold',
            'fee_per_transfer'   => 'required|numeric|min:0',
            'alert_emails'       => 'nullable|string|max:2000',
        ]);

        $float = $this->float();
        $float->fill($validated);

        foreach ($float->alertEmailList() as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['alert_emails' => "'{$email}' is not a valid email address."]);
            }
        }

        $float->alert_emails = implode(', ', $float->alertEmailList());
        // New thresholds re-arm alerts so the next sync re-evaluates from scratch.
        $float->last_alert_level = null;
        $float->save();

        $this->service->checkAlerts($float->fresh());

        return back()->with('message', 'Float settings saved.');
    }

    public function sync()
    {
        $stats = $this->service->sync($this->float());

        return back()->with('message', "Synced: {$stats['counted']} new transfer(s), {$stats['returned']} returned, {$stats['closed']} settled.");
    }

    public function export(Request $request)
    {
        $query = $this->filteredMovements($this->float(), $request)->orderByDesc('id');
        $filename = 'cip_float_movements_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date/Time', 'Type', 'Amount', 'Fee', 'Balance After', 'Reference', 'Transaction ID', 'Pending', 'Note', 'By']);

            foreach ($query->cursor() as $m) {
                fputcsv($out, [
                    $m->created_at, $m->type, $m->amount, $m->fee, $m->balance_after,
                    $m->reference, $m->savings_transaction_id, $m->is_open ? 'yes' : 'no', $m->note, $m->created_by,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function filteredMovements(SettlementFloat $float, Request $request)
    {
        $query = $float->movements();

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->input('to_date'));
        }
        if (in_array($request->input('type'), [
            SettlementFloatMovement::TYPE_FUNDING, SettlementFloatMovement::TYPE_ADJUSTMENT,
            SettlementFloatMovement::TYPE_TRANSFER, SettlementFloatMovement::TYPE_TRANSFER_RETURN,
        ], true)) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('search')) {
            $query->where('reference', 'like', '%' . $request->input('search') . '%');
        }

        return $query;
    }

    private function float(): SettlementFloat
    {
        $float = $this->service->forCompany($this->companyId());
        abort_unless($float, 404, 'The CIP float has not been set up yet.');

        return $float;
    }

    private function companyId(): int
    {
        return (int) (auth()->user()->company_id ?? 0);
    }

    private function staffName(): string
    {
        $user = auth()->user();

        return trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: (string) $user->email;
    }
}

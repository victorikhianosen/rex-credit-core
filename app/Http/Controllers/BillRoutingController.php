<?php

namespace App\Http\Controllers;

use App\Models\AccountGlMapping;
use App\Models\BillProvider;
use App\Models\BillProviderRoute;
use App\Models\BillVend;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Which bills provider serves each bill type (airtime, data, electricity,
 * cable), replacing the single platform-wide provider. rexmobileapp's
 * BillProviderRouter reads bill_provider_routes (cached for up to a minute),
 * so a change here takes effect within 60 seconds.
 *
 * Also lists bill vends the provider left pending, and can bring their next
 * re-query forward — settling them stays with rexmobileapp's
 * `bills:requery-pending`, which owns the ledger postings.
 */
class BillRoutingController extends Controller
{
    public const BILL_TYPES = [
        'airtime'     => 'Airtime',
        'data'        => 'Data',
        'electricity' => 'Electricity',
        'cable'       => 'Cable TV',
    ];

    public function index()
    {
        $providers = BillProvider::orderBy('display_name')->get();
        $mappedProviderIds = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'bills_payment')
            ->whereNotNull('control_gl')
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $routes = BillProviderRoute::where('is_active', true)
            ->orderBy('priority')
            ->get()
            ->groupBy('bill_type');

        // Providers each bill type may be routed to: capable, with a GL mapping.
        $options = [];
        foreach (array_keys(self::BILL_TYPES) as $billType) {
            $options[$billType] = $providers->filter(fn (BillProvider $p) => $this->capable($p, $billType)
                && in_array($p->id, $mappedProviderIds, true))->values();
        }

        $pendingVends = BillVend::whereIn('status', BillVend::UNRESOLVED)
            ->orderBy('created_at')
            ->limit(200)
            ->get();

        return view('bills_provider.routing', [
            'billTypes'     => self::BILL_TYPES,
            'fallbackTypes' => (array) config('bills.fallback_types', []),
            'providers'     => $providers,
            'routes'        => $routes,
            'options'       => $options,
            'pendingVends'  => $pendingVends,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'routes'              => 'required|array',
            'routes.*.primary'    => 'required|integer|exists:bill_providers,id',
            'routes.*.fallback'   => 'nullable|integer|exists:bill_providers,id',
        ]);

        $chains = [];
        foreach (self::BILL_TYPES as $billType => $label) {
            $route = $data['routes'][$billType] ?? null;
            if (! $route) {
                throw ValidationException::withMessages(["routes.{$billType}.primary" => "Choose a provider for {$label}."]);
            }

            $chain = [(int) $route['primary']];
            if (in_array($billType, (array) config('bills.fallback_types', []), true) && ! empty($route['fallback'])) {
                if ((int) $route['fallback'] === (int) $route['primary']) {
                    throw ValidationException::withMessages(["routes.{$billType}.fallback" => "{$label}: the fallback must differ from the primary provider."]);
                }
                $chain[] = (int) $route['fallback'];
            }

            foreach ($chain as $providerId) {
                $this->assertRoutable($providerId, $billType, $label);
            }

            $chains[$billType] = $chain;
        }

        $before = $this->currentChains();

        DB::transaction(function () use ($chains) {
            foreach ($chains as $billType => $chain) {
                BillProviderRoute::where('bill_type', $billType)->delete();

                foreach ($chain as $index => $providerId) {
                    BillProviderRoute::create([
                        'bill_type'        => $billType,
                        'bill_provider_id' => $providerId,
                        'priority'         => $index + 1,
                        'is_active'        => true,
                        'updated_by'       => auth()->id(),
                    ]);
                }
            }
        });

        $after = $this->currentChains();

        if ($before !== $after) {
            app(AuditLogService::class)->log([
                'action'       => 'bill_routing_updated',
                'category'     => 'settings',
                'severity'     => 'critical',
                'subject_type' => 'bill_provider_routes',
                'message'      => 'Bills provider routing changed',
                'meta'         => ['before' => $before, 'after' => $after],
            ]);
        }

        return redirect()->route('bill_routing.index')
            ->with('success', 'Bill routing saved. It takes effect within a minute.');
    }

    /** Bring a pending vend's next re-query forward to now. */
    public function requery(int $id)
    {
        $vend = BillVend::whereIn('status', BillVend::UNRESOLVED)->findOrFail($id);
        $vend->forceFill(['next_requery_at' => now()])->save();

        app(AuditLogService::class)->log([
            'action'       => 'bill_vend_requery_requested',
            'category'     => 'money',
            'severity'     => 'medium',
            'subject_type' => 'bill_vend',
            'subject_id'   => $vend->id,
            'message'      => "Re-query requested for bill vend {$vend->reference}",
        ]);

        return redirect()->route('bill_routing.index')
            ->with('success', "Re-query for {$vend->reference} queued — it runs within a minute.");
    }

    private function capable(BillProvider $provider, string $billType): bool
    {
        return in_array($billType, (array) config('bills.capabilities.' . strtolower((string) $provider->name), []), true);
    }

    private function assertRoutable(int $providerId, string $billType, string $label): void
    {
        $provider = BillProvider::findOrFail($providerId);

        if (! $this->capable($provider, $billType)) {
            throw ValidationException::withMessages(["routes.{$billType}.primary" => "{$provider->display_name} cannot vend {$label}."]);
        }

        $mapped = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'bills_payment')
            ->where('product_id', $provider->id)
            ->whereNotNull('control_gl')
            ->exists();

        if (! $mapped) {
            throw ValidationException::withMessages(["routes.{$billType}.primary" => "{$provider->display_name} has no GL mapping — set one on the provider first."]);
        }
    }

    /** @return array<string, string[]> bill type => provider names, primary first */
    private function currentChains(): array
    {
        return BillProviderRoute::with('provider')
            ->where('is_active', true)
            ->orderBy('bill_type')
            ->orderBy('priority')
            ->get()
            ->groupBy('bill_type')
            ->map(fn ($rows) => $rows->map(fn ($r) => (string) $r->provider?->name)->values()->all())
            ->all();
    }
}

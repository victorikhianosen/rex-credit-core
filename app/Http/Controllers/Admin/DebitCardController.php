<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Models\CardInventory;
use App\Models\CardSupplyBatch;
use App\Models\DebitCard;
use App\Models\DebitCardRequest;
use App\Models\Savings;
use App\Services\DebitCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DebitCardController extends Controller
{
    public function __construct(private DebitCardService $cardService) {}

    // ──────────────────────────────────────────────────────────────
    // CARD REQUESTS
    // ──────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $status    = $request->input('status');
        $search    = $request->input('search');
        $companyId = auth()->user()->company_id;

        $query = DebitCardRequest::with(['borrower', 'savings.business', 'card'])
            ->where('company_id', $companyId)
            ->latest();

        if ($status) {
            $query->where('status', strtoupper($status));
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('borrower', function ($bq) use ($search) {
                    $bq->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                })->orWhereHas('savings', function ($sq) use ($search) {
                    $sq->where('account_number', 'like', "%{$search}%");
                });
            });
        }

        $requests = $query->paginate(20)->withQueryString();

        $counts = DebitCardRequest::where('company_id', $companyId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.cards.index', compact('requests', 'counts', 'status', 'search'));
    }

    public function show(int $id)
    {
        $companyId   = auth()->user()->company_id;
        $cardRequest = DebitCardRequest::with(['borrower', 'savings', 'card', 'replacedCard'])
            ->where('company_id', $companyId)
            ->findOrFail($id);

        $availableCards = CardInventory::forCompany($companyId)
            ->available()
            ->orderBy('masked_pan')
            ->get(['id', 'masked_pan', 'card_product_code', 'card_type', 'expiry_date']);

        return view('admin.cards.show', compact('cardRequest', 'availableCards'));
    }

    // Admin creates a card request on behalf of a customer
    public function storeRequest(Request $request)
    {
        $request->validate([
            'account_number' => 'required|string',
            'delivery_type'  => 'required|in:PICKUP,DELIVERY',
            'address'        => 'nullable|string|max:255',
        ]);

        $companyId = auth()->user()->company_id;
        $savings   = Savings::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('account_number', $request->account_number)
            ->first();

        if (! $savings) {
            return response()->json(['error' => 'Account not found.'], 404);
        }

        $borrower = Borrower::withoutGlobalScopes()->find($savings->borrower_id);
        if (! $borrower) {
            return response()->json(['error' => 'Customer not found.'], 404);
        }

        // Check existing pending/approved request
        $existing = DebitCardRequest::where('savings_id', $savings->id)
            ->whereIn('status', ['PENDING', 'APPROVED', 'SHIPPED'])
            ->first();

        if ($existing) {
            return response()->json(['error' => 'Customer already has an active card request (#' . $existing->id . ').'], 422);
        }

        try {
            $cardRequest = $this->cardService->createAdminRequest($borrower, $savings, [
                'card_type'    => 'PHYSICAL',
                'delivery_type' => $request->delivery_type,
                'address'      => $request->address,
            ]);

            return response()->json([
                'success'  => true,
                'message'  => 'Card request created.',
                'redirect' => route('admin.cards.show', $cardRequest->id),
            ]);
        } catch (\Throwable $e) {
            Log::error('Admin DebitCard: createRequest failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to create request. Please try again.'], 500);
        }
    }

    // AJAX: look up account number for the Create Request modal
    public function lookupAccount(Request $request)
    {
        $request->validate(['account_number' => 'required|string']);
        $companyId = auth()->user()->company_id;

        $savings = Savings::withoutGlobalScopes()
            ->with('borrower')
            ->where('company_id', $companyId)
            ->where('account_number', $request->account_number)
            ->first();

        if (! $savings || ! $savings->borrower) {
            return response()->json(['error' => 'Account not found.'], 404);
        }

        $borrower = $savings->borrower;

        return response()->json([
            'account_number' => $savings->account_number,
            'name'           => trim($borrower->first_name . ' ' . $borrower->last_name),
            'email'          => $borrower->email,
            'phone'          => $borrower->phone,
            'bvn'            => $borrower->bvn ? '****' . substr((string)$borrower->bvn, -4) : null,
            'tier'           => $borrower->tier ?? null,
            'kyc_status'     => $borrower->kyc_status ?? null,
        ]);
    }

    // Link a card from inventory to a pending request
    public function linkCard(Request $request, int $id)
    {
        $request->validate(['inventory_id' => 'required|integer']);

        $companyId   = auth()->user()->company_id;
        $cardRequest = DebitCardRequest::where('company_id', $companyId)
            ->where('status', 'PENDING')
            ->findOrFail($id);

        $inventory = CardInventory::forCompany($companyId)
            ->available()
            ->findOrFail($request->inventory_id);

        try {
            $this->cardService->linkFromInventory($cardRequest, $inventory, auth()->id());
        } catch (\RuntimeException $e) {
            Log::warning('Admin DebitCard: linkFromInventory rejected by card provider', [
                'card_request_id' => $id,
                'inventory_id'    => $request->inventory_id,
                'error'           => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Admin DebitCard: linkFromInventory failed', [
                'card_request_id' => $id,
                'inventory_id'    => $request->inventory_id,
                'error'           => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Card linking failed. Please try again.');
        }

        return redirect()->route('admin.cards.show', $id)
            ->with('success', 'Card linked successfully. Customer notified.');
    }

    public function dispatch(int $id)
    {
        $companyId   = auth()->user()->company_id;
        $cardRequest = DebitCardRequest::where('company_id', $companyId)
            ->where('status', 'APPROVED')
            ->findOrFail($id);

        $this->cardService->dispatch($cardRequest);

        return redirect()->route('admin.cards.show', $id)
            ->with('success', 'Card marked as shipped. Customer has been notified.');
    }

    public function markDelivered(int $id)
    {
        $companyId   = auth()->user()->company_id;
        $cardRequest = DebitCardRequest::where('company_id', $companyId)
            ->where('status', 'SHIPPED')
            ->findOrFail($id);

        $this->cardService->markDelivered($cardRequest);

        return redirect()->route('admin.cards.show', $id)
            ->with('success', 'Card marked as delivered. Customer has been notified.');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $companyId   = auth()->user()->company_id;
        $cardRequest = DebitCardRequest::where('company_id', $companyId)
            ->where('status', 'PENDING')
            ->findOrFail($id);

        try {
            $this->cardService->reject($cardRequest, $request->input('reason'));
        } catch (\Throwable $e) {
            Log::error('Admin DebitCard: reject failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Rejection failed. Please try again.');
        }

        return redirect()->route('admin.cards.index')
            ->with('success', 'Card request rejected. Issuance fee has been refunded.');
    }

    public function blockCard(Request $request, int $id)
    {
        $companyId   = auth()->user()->company_id;
        $cardRequest = DebitCardRequest::with(['borrower', 'card'])
            ->where('company_id', $companyId)
            ->findOrFail($id);

        if (! $cardRequest->card) {
            return redirect()->back()->with('error', 'No card linked to this request.');
        }

        if ($cardRequest->card->card_status === 'BLOCKED') {
            return redirect()->back()->with('error', 'Card is already blocked.');
        }

        try {
            $this->cardService->block($cardRequest->card, $cardRequest->borrower);
        } catch (\Throwable $e) {
            Log::error('Admin DebitCard: block failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Failed to block card: ' . $e->getMessage());
        }

        return redirect()->route('admin.cards.show', $id)
            ->with('success', 'Card has been blocked. Customer notified.');
    }

    // ──────────────────────────────────────────────────────────────
    // CARD INVENTORY
    // ──────────────────────────────────────────────────────────────

    public function inventory(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $status    = $request->input('status');
        $search    = $request->input('search');

        $query = CardInventory::forCompany($companyId)
            ->with(['batch', 'request.borrower'])
            ->latest();

        if ($status) {
            $query->where('status', strtoupper($status));
        }

        if ($search) {
            $query->where('masked_pan', 'like', "%{$search}%");
        }

        $cards = $query->paginate(25)->withQueryString();

        $counts = CardInventory::where('company_id', $companyId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.cards.inventory', compact('cards', 'counts', 'status', 'search'));
    }

    // ──────────────────────────────────────────────────────────────
    // PROVIDUS SUPPLY
    // ──────────────────────────────────────────────────────────────

    public function supplyIndex(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $batches   = CardSupplyBatch::where('company_id', $companyId)
            ->with('fetchedBy')
            ->latest()
            ->paginate(20);

        return view('admin.cards.providus-supply', compact('batches'));
    }

    public function supplyFetch(Request $request)
    {
        $request->validate([
            'card_product_code' => 'required|string',
            'quantity'          => 'required|integer|min:1|max:500',
        ]);

        $companyId = auth()->user()->company_id;

        try {
            $batch = $this->cardService->fetchSupplyBatch($companyId, auth()->id(), [
                'cardProductCode' => $request->card_product_code,
                'quantity'        => (int) $request->quantity,
                'cardType'        => 'PHYSICAL',
            ]);

            return redirect()->route('admin.cards.supply')
                ->with('success', "Batch {$batch->batch_ref} fetched — {$batch->total_cards} cards added to inventory.");
        } catch (\Throwable $e) {
            Log::error('Admin DebitCard: supply fetch failed', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Supply fetch failed: ' . $e->getMessage());
        }
    }

    public function supplySync(int $id)
    {
        $companyId = auth()->user()->company_id;
        $batch     = CardSupplyBatch::where('company_id', $companyId)->findOrFail($id);

        try {
            $this->cardService->syncSupplyBatch($batch);
            return redirect()->route('admin.cards.supply')->with('success', 'Batch synced successfully.');
        } catch (\Throwable $e) {
            Log::error('Admin DebitCard: supply sync failed', ['batch_id' => $id, 'error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Sync failed: ' . $e->getMessage());
        }
    }
}

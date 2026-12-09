<?php

namespace App\Http\Controllers;

use App\Models\OfferSubscription;
use Illuminate\Http\Request;

/**
 * Admin-side read (+ manual cancel) view onto the offer_subscriptions table,
 * which rexmobileapp owns end-to-end (NGX IPO/rights-offer subscriptions).
 * rexcore never writes 'pending'/'success'/'failed' here — those come from
 * rexmobileapp's own NGX integration. The only status this controller ever
 * sets is 'cancelled', a manual ops override with no automated meaning on
 * the rexmobileapp side, so it can never race or conflict with that pipeline.
 */
class OfferSubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $query = OfferSubscription::with('borrower')->whereHas('borrower');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', '%' . $search . '%')
                    ->orWhere('offer_name', 'like', '%' . $search . '%')
                    ->orWhere('status', 'like', '%' . $search . '%')
                    ->orWhereHas('borrower', function ($borrowerQuery) use ($search) {
                        $borrowerQuery->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%')
                            ->orWhere('phone', 'like', '%' . $search . '%');
                    });
            });
        }

        $subscriptions = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('ipo_subscriptions.index', compact('subscriptions', 'search'));
    }

    public function cancel(Request $request, OfferSubscription $offerSubscription)
    {
        if (! $offerSubscription->borrower) {
            abort(404);
        }

        if ($offerSubscription->status === 'cancelled') {
            return back()->with('error', 'This subscription is already cancelled.');
        }

        $offerSubscription->update(['status' => 'cancelled']);

        return back()->with('success', "Subscription {$offerSubscription->reference} marked as cancelled.");
    }
}

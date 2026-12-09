<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Plan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\PaystackGateway as Paystack;

class BillingController extends Controller
{
    public function showChangePlanForm()
    {
        $plans = Plan::all();
        return view('billing.change-plan', compact('plans'));
    }

    public function showPlanDetails()
    {
        // Assume `Billing` table tracks user's current plan and payment status
        $userId = Auth::id();
        $currentPlan = Billing::where('user_id', $userId)
        ->with('plan')
        ->latest('created_at') // or ->orderBy('id', 'desc')
        ->first();

        $canRenew = $this->canRenewPlan($userId);

        // Count of paid invoices for the user
        $paidInvoices = Billing::where('user_id', $userId)
            ->where('payment_status', 'Paid')
            ->get();

        // dd($currentPlan);
        return view('billing.plan-details', [
            'currentPlan' => $currentPlan,
            'paidInvoices' => $paidInvoices,
            'canRenew' => $canRenew,
        ]);
    }

    public function changePlan(Request $request)
    {
        $request->validate([
            'billing_plan_id' => 'required|exists:plans,id',
            'api_billing' => 'nullable|boolean',
            'backup_billing' => 'nullable|boolean',
        ]);

        // Fetch the selected plan details
        $plan = Plan::findOrFail($request->billing_plan_id);
        $totalAmount = $plan->plan_amount;

        // Add API billing if selected
        if ($request->has('api_billing')) {
            $totalAmount += 120; // API Add-on fee
        }

        // Add backup billing if selected
        if ($request->has('backup_billing')) {
            $totalAmount += 110; // Backup Add-on fee
        }

        // Store or update user's billing information
        //
        // Two pre-existing bugs here, found while fixing the NOT-NULL crash this
        // endpoint reported: (1) `paid_principal` is not a column on `billings`
        // at all — this call has always thrown "Column not found: paid_principal"
        // on every invocation, not just on create; removed rather than guessed at
        // a replacement column, since there's nowhere else in this flow that
        // records the computed plan price ($totalAmount) either. (2)
        // billings.amount_paid is NOT NULL with no default and nothing in this
        // flow (including the Paystack success callback below) ever sets it —
        // updateOrCreate()'s create path would otherwise throw "Column
        // 'amount_paid' cannot be null". Nothing is paid yet at this point
        // (payment happens after the redirect below), so 0 here.
        $billing = Billing::updateOrCreate(
            ['user_id' => Auth::id()],
            [
                'plan_id' => $plan->id,
                'expiry_date' => now()->addMonth(),
                'payment_status' => 'pending',
                'amount_paid' => 0,
            ]
        );

        // Paystack Payment Setup
        $paystack = Paystack::getAuthorizationUrl([
            "amount" => $totalAmount * 100, // Amount in Kobo (Paystack expects amount in the smallest currency unit)
            "email" => Auth::user()->email,
            "reference" => Paystack::genTranxRef(),
            "callback_url" => route('billing.callback')
        ])->redirectNow();

        return $paystack;
    }

    public function handleGatewayCallback()
    {
        $paymentDetails = Paystack::getPaymentData();

        if ($paymentDetails['data']['status'] === 'success') {
            // Find and update the billing record to "paid"
            $billing = Billing::where('user_id', Auth::id())
            ->with('plan')
            ->latest('created_at') // or ->orderBy('id', 'desc')
            ->first();

            $billing->update([
                'payment_status' => 'paid',
                'payment_method' => $paymentDetails['data']['channel'],
                'card_last4' => $paymentDetails['data']['authorization']['last4'],
                'card_expiry_month' => $paymentDetails['data']['authorization']['exp_month'],
                'card_expiry_year' => $paymentDetails['data']['authorization']['exp_year'],
                'authorization_code' => $paymentDetails['data']['authorization']['authorization_code'],
                'card_type' => $paymentDetails['data']['authorization']['card_type'],
            ]);

            return redirect()->route('billing.success')->with('success', 'Plan changed successfully!');
        }

        return redirect()->route('billing.failed')->with('error', 'Payment failed. Please try again.');
    }


    public function updateBillingTerm(Request $request)
    {

        $currentPlan = Billing::where('user_id', Auth::id())
        ->with('plan')
        ->latest('created_at') // or ->orderBy('id', 'desc')
        ->first();

        $newTerm = (int) $request->input('billing_term_months');

        // Check expiry date
        if (Carbon::parse($currentPlan->expiry_date)->isPast()) {
            return redirect()->back()->withErrors('Your current plan has expired. Please renew to proceed.');
        }

        // Calculate payment amount for the new term
        $paymentAmount = $this->calculateTermAmount($currentPlan->plan->plan_amount, $newTerm);

        
        $paymentUrl = $this->processPayment($paymentAmount);

        if ($paymentUrl) {
            // Create a new bill before launching Paystack.
            // paid_principal is not a billings column (same pre-existing bug as
            // changePlan() — see the comment there); amount_paid is NOT NULL
            // with no default and nothing here has confirmed payment yet.
            $billing = Billing::Create(
                [   'user_id' => Auth::id(),
                    'plan_id' => $currentPlan->plan_id,
                    'expiry_date' => Carbon::now()->addMonths($newTerm),
                    'payment_status' => 'pending',
                    'amount_paid' => 0,
                ]
            );

            return redirect($paymentUrl); // Redirects to Paystack for payment
        } else {
            return redirect()->back()->withErrors('Payment failed: Unable to process payment');
        }


        return redirect()->back()->withSuccess('Billing term updated successfully.');
    }

    public function updateCard(Request $request)
    {
    
        $currentPlan = Billing::where('user_id', Auth::id())
        ->with('plan')
        ->latest('created_at') // or ->orderBy('id', 'desc')
        ->first();


        // Charge a small amount to verify the card
        $verificationAmount = 50; // Small verification charge in currency unit
        $verificationResult = $this->processPayment($verificationAmount);

        if ($verificationResult) {
            return redirect($verificationResult);
        } else {
            return redirect()->back()->withErrors('Card Verification failed!');
        }

        return redirect()->back()->withSuccess('Card updated successfully.');
    }

    private function calculateTermAmount($basePrice, $termMonths)
    {
        // Example calculation logic for the new term
        return $basePrice * $termMonths;
    }

    private function processPayment($amount)
    {

        // Paystack Payment Setup
        $paystack = Paystack::getAuthorizationUrl([
            "amount" => $amount * 100, // Amount in Kobo (Paystack expects amount in the smallest currency unit)
            "email" => Auth::user()->email,
            "reference" => Paystack::genTranxRef(),
            "callback_url" => route('billing.callback')
        ])->url; 

        return $paystack;
    }


    private function canRenewPlan($userId)
    {
        $billing = Billing::where('user_id', $userId)->latest()->first();

        if (!$billing || !$billing->expiry_date) {

            //Put them on free trial, when there is no billing record at all
            $billing = Billing::Create(
                [
                    'user_id' => Auth::id(),
                    'plan_id' => 5, //free trial
                    'expiry_date' => now()->addMonth(),
                    'payment_status' => 'free',
                    'amount_paid' => 0,
                ]
            );

            return false;
        }

        $expiryDate = Carbon::parse($billing->expiry_date);
        $daysRemaining = (int) Carbon::now()->diffInDays($expiryDate, false);

        // Check if the plan is either expired or within 10 days of expiry
        return $daysRemaining <= 10;
    }

    public function renewPlan(Request $request)
    {
        $userId = Auth::id();

        // Check if the user is eligible for renewal
        if (!$this->canRenewPlan($userId)) {
            return redirect()->back()->withErrors('Plan renewal is only allowed within 10 days of expiry.');
        }

        // Process renewal logic here (e.g., process payment)
        $currentPlan = Billing::where('user_id', $userId)->with('plan')->latest()->first();
        // paid_principal is not a billings column (same pre-existing bug as
        // changePlan() — see the comment there); reading it here silently
        // returned null (Eloquent doesn't error on an unknown attribute), which
        // then charged Paystack ₦0 on every renewal. The plan's own price,
        // already eager-loaded above, is what "renew at the current plan" means.
        $paymentAmount = $currentPlan->plan->plan_amount ?? 0;
        $paymentUrl = $this->processPayment($paymentAmount);

        if ($paymentUrl) {

            $billing = Billing::Create(
                [
                    'user_id' => Auth::id(),
                    'plan_id' => $currentPlan->plan_id,
                    'expiry_date' => now()->addMonth(),
                    'payment_status' => 'pending',
                    'amount_paid' => 0,
                ]
            );

            return redirect($paymentUrl); // Redirects to Paystack for payment
        } else {
            return redirect()->back()->withErrors('Payment failed: Unable to process payment');
        }
    }
}

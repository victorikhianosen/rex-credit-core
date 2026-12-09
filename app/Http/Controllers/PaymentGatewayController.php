<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PaymentGateway;


class PaymentGatewayController extends Controller
{
    //

    public function index()
    {
        $gateways = PaymentGateway::all();
        return view('admin.gateway.view_gateway', compact('gateways'));
    }

    public function create()
    {
        return view('admin.gateway.add_gateway', [
            'edit' => null // No edit mode, so we pass null
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'slug' => 'required|string|unique:payment_gateways,slug',
            'public_key' => 'nullable|string',
            'secret_key' => 'nullable|string',
            'webhook_url' => 'nullable|url',
            'is_active' => 'nullable|boolean',
            'extra_config' => 'nullable|json'
        ]);

        $data['company_id'] = auth()->user()->company_id; // Assuming you have a method to get the authenticated company
        $data['branch_id'] = auth()->user()->branch_id; // Assuming you have a method to get the authenticated branch

        PaymentGateway::create($data);
        return redirect()->route('payment-gateways.index')->with('success', 'Payment gateway added.');
    }

    public function edit(PaymentGateway $payment_gateway)
    {
        return view('payment_gateways.edit', compact('payment_gateway'));
    }

    public function update(Request $request, PaymentGateway $payment_gateway)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'slug' => 'required|string|unique:payment_gateways,slug,' . $payment_gateway->id,
            'public_key' => 'nullable|string',
            'secret_key' => 'nullable|string',
            'webhook_url' => 'nullable|url',
            'is_active' => 'nullable|boolean',
            'extra_config' => 'nullable|json'
        ]);

        $payment_gateway->update($data);
        return redirect()->route('payment-gateways.index')->with('success', 'Payment gateway updated.');
    }


}

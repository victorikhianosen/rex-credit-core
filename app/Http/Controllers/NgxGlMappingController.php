<?php

namespace App\Http\Controllers;

use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;

class NgxGlMappingController extends Controller
{
    public function edit()
    {
        $mapping = AccountGlMapping::where('product_type', 'offer_subscription')
            ->where('product_id', 0)
            ->first();

        $chartOfAccounts = ChartOfAccount::where('company_id', auth()->user()->company_id)->get();

        return view('ngx.gl_mapping', compact('mapping', 'chartOfAccounts'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'control_gl'          => 'required|exists:chart_of_accounts,id',
            'rexpay_control_gl'   => 'nullable|exists:chart_of_accounts,id|different:control_gl',
            'paystack_control_gl' => 'nullable|exists:chart_of_accounts,id|different:control_gl',
        ]);

        $mapping = AccountGlMapping::where('product_type', 'offer_subscription')
            ->where('product_id', 0)
            ->first();

        if (!$mapping) {
            $mapping = new AccountGlMapping();
            $mapping->product_type = 'offer_subscription';
            $mapping->product_id = 0;
        }

        $mapping->control_gl = $request->control_gl;
        $mapping->rexpay_control_gl = $request->rexpay_control_gl;
        $mapping->paystack_control_gl = $request->paystack_control_gl;
        $mapping->branch_id = auth()->user()->branch_id;
        $mapping->company_id = auth()->user()->company_id;
        $mapping->save();

        return redirect()->route('ngx.gl_mapping.edit')->with('success', 'NGX GL mapping updated successfully.');
    }
}

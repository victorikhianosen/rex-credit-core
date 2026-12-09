<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActionGlMapping;
use App\Models\ChartOfAccount;


class ActionGlMappingController extends Controller
{

    public function index()
    {
        // Fetch all existing mappings and GL accounts
        $mappings = ActionGlMapping::all();
        $glAccounts = ChartOfAccount::all();
        $actions = [
            'Disburse Loan',
            'Loan Interest Accrual',
            'Loan Repayment',
            'Loan repayment after default',
            'Loan Fees processing',
            'Add Expense',
            'Add Income',
            'Savings Deposit',
            'Savings Interest Accrual',
            'Withdraw Savings Deposit',
            'Card Purchase',
            'Fixed Deposit Booking',
            'Fixed Deposit Interest Accrual',
            'Fixed Deposit Maturity',
            'Fixed Deposit Liquidation',
            'Treasury Bill booking',
            'Treasury Bill Interest Accrual',
            'Treasury Bill Maturity',
            'Treasury Bill Liquidation',
            'Treasury Bill booking',
            'Fixed Asset Purchase',
            'Fixed Asset Depreciation posting',
            'Fixed Asset Disposal',
        ];

        return view('action_gl_mapping.index', compact('mappings', 'glAccounts', 'actions'));
    }

    public function store(Request $request)
    {
        // Validate input
        $data = $request->validate([
            'mappings' => 'required|array',
            'mappings.*.action' => 'required|string',
            'mappings.*.debit_gl_id' => 'nullable|exists:chart_of_accounts,id',
            'mappings.*.credit_gl_id' => 'nullable|exists:chart_of_accounts,id',
        ]);

        // Update or insert all mappings at once
        foreach ($data['mappings'] as $mapping) {
            ActionGlMapping::updateOrCreate(
                ['action' => $mapping['action']],
                ['debit_gl_id' => $mapping['debit_gl_id'], 'credit_gl_id' => $mapping['credit_gl_id']]
            );
        }

        return redirect()->back()->with('success', 'Mappings updated successfully.');
    }
}
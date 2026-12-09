<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\SystemParam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SystemParamController extends Controller
{
    private const GROUP_LABELS = [
        'outward_transfer' => 'Outward Transfers',
        'inward_transfer'  => 'Inward Transfers',
        'card_purchase'    => 'Card Purchase',
    ];

    public function index()
    {
        $companyId = auth()->user()->company_id;

        $params = SystemParam::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->orderBy('group')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('group');

        $glAccounts = ChartOfAccount::where('company_id', $companyId)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $groupLabels = self::GROUP_LABELS;

        return view('system_params.index', compact('params', 'glAccounts', 'groupLabels'));
    }

    public function update(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $values    = $request->input('params', []);

        foreach ($values as $key => $value) {
            SystemParam::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('key', $key)
                ->update(['value' => $value !== '' ? $value : null]);
        }

        Log::info('SystemParamController: GL mappings updated', [
            'company_id' => $companyId,
            'updated_by' => auth()->user()->id,
            'keys'       => array_keys($values),
        ]);

        return redirect()->route('system-params.index')
            ->with('success', 'System GL mappings saved successfully.');
    }
}

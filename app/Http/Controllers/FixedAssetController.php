<?php

namespace App\Http\Controllers;

use App\Exports\FixedAssetsExport;
use App\Jobs\PostJournalEntriesJob;
use App\Jobs\ProcessFixedAssetsJob;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\FixedAsset;
use App\Models\AssetManagementType;
use App\Models\ChartOfAccount;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class FixedAssetController extends Controller
{
    //

    public function upload(Request $request)
    {
        if ($request->isMethod('POST')) {
            $request->validate([
                'file' => 'required|mimes:xlsx,csv,xls'
            ]);

            $companyId = auth()->user()->company_id;

            // Read file into rows using PhpSpreadsheet (supports xlsx, xls, csv)
            $file = $request->file('file');
            $path = $file->getRealPath();

            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $allRows = $sheet->toArray(null, true, true, false);

            // Remove the first row (header)
            if (!empty($allRows)) {
                array_shift($allRows);
            }

            // Clean rows: convert non-UTF-8 values and nulls
            $rows = array_map(function ($row) {
                return array_map(function ($cell) {
                    if ($cell === null) {
                        return '';
                    }
                    $cell = (string) $cell;
                    return mb_convert_encoding($cell, 'UTF-8', 'UTF-8');
                }, $row);
            }, $allRows);


            // Dispatch job
            try {
                ProcessFixedAssetsJob::dispatchSync($rows, $companyId, auth()->user()->id);
            } catch (\RuntimeException $e) {
                return back()->with('error', $e->getMessage());
            }

            return back()->with('success', 'Import started, you will be notified when it is completed.');
        }

        return view('assets.import_assets');
    }

    public function index(Request $request)
    {
        $query = FixedAsset::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $assets = $query->get();
        return view('assets.view_assets', compact('assets'));
    }

    public function export()
    {
        $assets = FixedAsset::all();
        $filename = 'fixed_assets_' . now()->format('Y_m_d_His') . '.xlsx';
        return Excel::download(new FixedAssetsExport($assets), $filename);
    }

    public function create()
    {
        $fixedAssetCoAs = ChartOfAccount::orderBy('name')->get();
        $assetTypes = AssetManagementType::where('company_id', auth()->user()->company_id)
            ->orderBy('name')
            ->get();

        return view('assets.add_assets', compact('fixedAssetCoAs', 'assetTypes'));
    }

    public function store(Request $request)
    {

        // Normalize numeric fields and format date
        $request->merge([
            'book_value' => str_replace(',', '', $request->book_value),
            'replacement_value' => $request->has('replacement_value') && $request->replacement_value != null ? str_replace(',', '', $request->replacement_value) : null,
            'scrap_value' => $request->has('scrap_value') && $request->scrap_value != '' ? str_replace(',', '', $request->scrap_value) : null,
            'date' => Carbon::createFromFormat('d/m/Y', $request->date)->format('Y-m-d')
        ]);

        if ($request->has('sold_value')) {
            $request->merge([
                'sold_value' => str_replace(',', '', $request->sold_value)
            ]);
        }

        // Validate request
        $request->validate([
            'asset_type' => 'required',
            'is_purchased_or_opening_value' => 'required',
            'date' => 'required|date',
            'book_value' => 'required',
            'asset_sold' => 'boolean',
            'sold_date' => 'nullable|date',
            'sold_value' => 'nullable',
            'replacement_value' => 'nullable',
            'depreciate_rate' => 'nullable',
            'lifespan' => 'nullable|integer|min:1',
            'scrap_value' => 'nullable|numeric|min:0',
            'depreciation_frequency' => 'nullable',
            'accumulated_depreciation' => 'nullable',
            'net_book_value' => 'nullable',
            'status' => 'nullable',
        ]);

        // Pull GL configuration from the asset type
        $assetType = AssetManagementType::where('name', $request->asset_type)
            ->where('company_id', auth()->user()->company_id)
            ->first();

        if (!$assetType || empty($assetType->gl_configuration)) {
            return redirect()->back()->withInput()->with('error', 'The selected asset type does not have GL configuration. Please configure GL accounts on the asset type first.');
        }

        $glConfiguration = $assetType->gl_configuration;

        // Prepare depreciation data if present (filter out empty rows)
        $depreciationData = [];
        if ($request->has('asset_management_current_date') && $request->has('asset_management_current_value')) {
            $dates = $request->input('asset_management_current_date');
            $values = $request->input('asset_management_current_value');

            foreach ($dates as $index => $date) {
                $cleanValue = str_replace(',', '', $values[$index] ?? '');
                if (!empty($date) && $cleanValue !== '') {
                    // Convert dd/mm/yyyy to Y-m-d for consistent storage
                    $parsedDate = Carbon::createFromFormat('d/m/Y', $date)->format('Y-m-d');
                    $depreciationData[] = [
                        'date' => $parsedDate,
                        'value' => $cleanValue,
                    ];
                }
            }

            if (!empty($depreciationData)) {
                $request->merge([
                    'depreciation_value_over_time' => $depreciationData,
                ]);
            }
        }

        // Auto-calculate depreciation rate from book value, scrap value and lifespan
        $bookValue = floatval($request->book_value);
        $scrapValue = floatval($request->scrap_value ?? 0);
        $lifespan = intval($request->lifespan ?? 0);

        if ($bookValue > 0 && $lifespan > 0) {
            $depreciableAmount = $bookValue - $scrapValue;
            $periodDepreciation = $depreciableAmount / $lifespan;
            $request->merge([
                'depreciate_rate' => round(($periodDepreciation / $depreciableAmount) * 100, 4),
            ]);
        }

        $lastDepreciationValue = !empty($depreciationData) ? floatval(end($depreciationData)['value']) : 0;

        $request->merge([
            'gl_configuration'        => $glConfiguration,
            'bank_account_id'         => $glConfiguration['bank_gl'] ?? null,
            'company_id'              => auth()->user()->company_id,
            'branch_id'               => auth()->user()->branch_id,
            'accumulated_depreciation'=> $lastDepreciationValue,
            'net_book_value'          => $bookValue - $lastDepreciationValue,
            'depreciation_frequency'  => $request->depreciation_frequency ?: ($assetType->depreciation_frequency ?? 'monthly'),
        ]);


        // Save the FixedAsset
        // dd($request->all());
        $d = FixedAsset::create($request->all());

        // Only post purchase journal entries if this is a purchase (not an opening value)
        if ($request->is_purchased_or_opening_value == 0) {
            $today = business_date(auth()->user()->company_id);
            $narration = "Fixed Asset Creation #{$d->id} - {$d->book_value}";
            $journalRows[] = [
                'debit_amount' => $d->book_value,
                'credit_amount' => 0,
                'coa_id' => $glConfiguration['asset_gl'],
                'narration' => $narration,
                'journal_date' => $today,
                'description' => $narration,
                'link_id' => $d->id,
                'link_type' => 'FixedAsset',
                'company_id' => $d->company_id,
                'branch_id' => $d->branch_id,
                'created_at' => $today,
                'updated_at' => $today,
                'status' => 'approved',
                'type' => 'debit',
            ];

            $journalRows[] = [
                'credit_amount' => $d->book_value,
                'debit_amount' => 0,
                'coa_id' => $glConfiguration['bank_gl'],
                'narration' => $narration,
                'journal_date' => $today,
                'description' => $narration,
                'link_id' => $d->id,
                'link_type' => 'FixedAsset',
                'company_id' => $d->company_id,
                'branch_id' => $d->branch_id,
                'created_at' => $today,
                'updated_at' => $today,
                'status' => 'approved',
                'type' => 'credit',
            ];

            if (!empty($journalRows)) {
                foreach (array_chunk($journalRows, 1000) as $jrChunk) {
                    PostJournalEntriesJob::dispatch($jrChunk)->onQueue(config('eod.queues.journals'));
                }
                \Log::info("Fixed Asset Creation: dispatched " . count($journalRows) . " journal rows (chunked)");
            }
        }

        return redirect('/fixed-assets')->with('success', 'Asset added successfully.');
    }


    public function show($asset)
    {

        $_asset = FixedAsset::findOrFail($asset);
        // Fetch bank accounts for disposal form
        $bankAccounts = ChartOfAccount::where('company_id', $_asset->company_id)->get();

        return view('assets.show_asset')->with(['asset' => $_asset, 'bankAccounts' => $bankAccounts]);
    }

    public function edit(FixedAsset $fixedAsset)
    {
        $fixedAssetCoAs = ChartOfAccount::orderBy('name')->get();
        $assetTypes = AssetManagementType::where('company_id', auth()->user()->company_id)
            ->orderBy('name')
            ->get();

        return view('assets.edit_assets', compact('fixedAssetCoAs', 'fixedAsset', 'assetTypes'));
    }

    public function update(Request $request, FixedAsset $fixedAsset)
    {
        // Clean numeric fields
        if ($request->has('book_value')) {
            $request->merge([
                'book_value' => str_replace(',', '', $request->book_value) ?? 0,
                'replacement_value' => str_replace(',', '', $request->replacement_value) ?? 0,
                'scrap_value' => $request->has('scrap_value') && $request->scrap_value != '' ? str_replace(',', '', $request->scrap_value) : null,
            ]);
        }

        if ($request->has('sold_value') && $request->sold_value) {
            $request->merge([
                'sold_value' => str_replace(',', '', $request->sold_value) ?? 0
            ]);
        }

        // Format dates
        if ($request->has('date') && $request->date) {
            $request->merge([
                'date' =>  Carbon::createFromFormat('d/m/Y', $request->date)->format('Y-m-d')
            ]);
        }

        if ($request->has('sold_date') && $request->sold_date) {
            $request->merge([
                'sold_date' => Carbon::createFromFormat('d/m/Y', $request->sold_date)->format('Y-m-d')
            ]);
        }

        // Validate
        $request->validate([
            'asset_type' => 'required',
            'is_purchased_or_opening_value' => 'required',
            'date' => 'required|date',
            'book_value' => 'required',
            'asset_sold' => 'boolean',
            'sold_date' => 'nullable|date',
            'sold_value' => 'nullable',
            'name' => 'required|string|max:255',
            'depreciate_rate' => 'nullable',
            'lifespan' => 'nullable|integer|min:1',
            'scrap_value' => 'nullable|numeric|min:0',
            'depreciation_frequency' => 'nullable',
            'accumulated_depreciation' => 'nullable',
            'net_book_value' => 'nullable',
            'status' => 'nullable',
        ]);

        // Prepare depreciation data if present (filter out empty rows)
        if ($request->has('asset_management_current_date') && $request->has('asset_management_current_value')) {
            $dates = $request->input('asset_management_current_date');
            $values = $request->input('asset_management_current_value');

            $depreciationData = [];
            foreach ($dates as $index => $date) {
                $cleanValue = str_replace(',', '', $values[$index] ?? '');
                if (!empty($date) && $cleanValue !== '') {
                    // Convert dd/mm/yyyy to Y-m-d for consistent storage
                    try {
                        $parsedDate = Carbon::createFromFormat('d/m/Y', $date)->format('Y-m-d');
                    } catch (\Exception $e) {
                        // Already in Y-m-d or other parseable format
                        $parsedDate = Carbon::parse($date)->format('Y-m-d');
                    }
                    $depreciationData[] = [
                        'date' => $parsedDate,
                        'value' => $cleanValue,
                    ];
                }
            }

            if (!empty($depreciationData)) {
                $request->merge([
                    'depreciation_value_over_time' => $depreciationData,
                ]);
            }
        }

        // Pull GL configuration from the asset type
        $assetType = AssetManagementType::where('name', $request->asset_type)
            ->where('company_id', auth()->user()->company_id)
            ->first();

        $glConfig = $assetType ? ($assetType->gl_configuration ?? []) : ($fixedAsset->gl_configuration ?? []);

        // Auto-calculate depreciation rate from book value, scrap value and lifespan
        $bookValue = floatval($request->book_value);
        $scrapValue = floatval($request->scrap_value ?? 0);
        $lifespan = intval($request->lifespan ?? 0);

        if ($bookValue > 0 && $lifespan > 0) {
            $depreciableAmount = $bookValue - $scrapValue;
            $periodDepreciation = $depreciableAmount / $lifespan;
            $request->merge([
                'depreciate_rate' => round(($periodDepreciation / $bookValue) * 100, 4),
            ]);
        }

        // Recalculate accumulated depreciation and net book value from depreciation entries
        $depreciationEntries = $request->input('depreciation_value_over_time', $fixedAsset->depreciation_value_over_time ?? []);
        $lastDepreciationValue = 0;
        if (!empty($depreciationEntries)) {
            $lastEntry = end($depreciationEntries);
            $lastDepreciationValue = floatval($lastEntry['value'] ?? 0);
        }

        $request->merge([
            'gl_configuration'        => $glConfig,
            'accumulated_depreciation'=> $lastDepreciationValue,
            'net_book_value'          => $bookValue - $lastDepreciationValue,
            'depreciation_frequency'  => $request->depreciation_frequency ?: ($assetType->depreciation_frequency ?? $fixedAsset->depreciation_frequency ?? 'monthly'),
        ]);

        // Update the asset
        $fixedAsset->update($request->only([
            'asset_type',
            'is_purchased_or_opening_value',
            'date',
            'book_value',
            'description_of_asset',
            'asset_sold',
            'sold_date',
            'sold_value',
            'name',
            'replacement_value',
            'serial_number',
            'bought_from',
            'depreciation_value_over_time',
            'gl_configuration',
            'bank_account_id',
            'depreciate_rate',
            'lifespan',
            'scrap_value',
            'depreciation_frequency',
            'accumulated_depreciation',
            'net_book_value',
        ]));

        return redirect()->route('fixed-assets.index')->with('success', 'Asset updated successfully.');
    }


    public function destroy(FixedAsset $fixedAsset)
    {
        $fixedAsset->delete();
        return redirect()->route('fixed-assets.index')->with('success', 'Asset deleted successfully.');
    }


    public function calculateDepreciation(FixedAsset $asset)
    {
        $years = now()->year - date('Y', strtotime($asset->date));
        $depreciationRate = $asset->depreciate_rate ? ($asset->depreciate_rate / 100) : 0.2;
        $depreciationValue = $asset->book_value * $depreciationRate * $years;

        return $depreciationValue;
    }

    public function viewAssetManagementTypes()
    {
        $types = AssetManagementType::where('company_id', auth()->user()->company_id)
            ->orderBy('name')
            ->get();

        return view('assets.view_assets_types', compact('types'));
    }

    public function addAssetManagementType(Request $request, $id = null)
    {
        $type = null;
        if ($id) {
            $type = AssetManagementType::findOrFail(decrypt($id));
        }

        if ($request->isMethod('POST')) {
            $request->validate([
                'name' => 'required|string|max:255',
                'category' => 'required|string|max:255',
                'depreciation_frequency' => 'required|in:daily,monthly,yearly',
                'gl_configuration' => 'nullable|array',
                'gl_configuration.asset_gl' => 'nullable|exists:chart_of_accounts,id',
                'gl_configuration.depreciation_expense_gl' => 'nullable|exists:chart_of_accounts,id',
                'gl_configuration.accumulated_depreciation_gl' => 'nullable|exists:chart_of_accounts,id',
                'gl_configuration.loss_on_fixed_asset_disposal_gl' => 'nullable|exists:chart_of_accounts,id',
                'gl_configuration.gain_on_fixed_asset_disposal_gl' => 'nullable|exists:chart_of_accounts,id',
                'gl_configuration.bank_gl' => 'nullable|exists:chart_of_accounts,id',
            ]);

            $data = [
                'name'                    => $request->name,
                'category'                => $request->category,
                'depreciation_frequency'  => $request->depreciation_frequency,
                'gl_configuration'        => $request->gl_configuration,
            ];

            if ($type) {
                $type->update($data);
                return redirect('/admin/view_asset_management_types')->with('success', 'Asset management type updated successfully.');
            }

            $data['company_id'] = auth()->user()->company_id;
            $data['branch_id'] = auth()->user()->branch_id;

            AssetManagementType::create($data);

            return redirect('/admin/view_asset_management_types')->with('success', 'Asset management type created successfully.');
        }

        $fixedAssetCoAs = ChartOfAccount::orderBy('name')->get();

        return view('assets.add_asset_type', compact('type', 'fixedAssetCoAs'));
    }

    public function deleteAssetManagementType($id)
    {
        $type = AssetManagementType::findOrFail(decrypt($id));
        $type->delete();

        return redirect('/admin/view_asset_management_types')->with('success', 'Asset management type deleted successfully.');
    }

    public function dispose(Request $request, $fixed_asset)
    {
        $asset = FixedAsset::findOrFail($fixed_asset);
        $request->validate([
            'sold_value' => 'required|numeric|min:0',
            'bank_account_id' => 'required|exists:chart_of_accounts,id',
        ]);

        // dd($request->all());
        if ($asset->asset_sold) {
            return redirect()->back()->with('error', 'Asset has already been disposed.');
        }

        DB::beginTransaction();

        try {
            $actualAccumulatedDepreciation = floatval($asset->accumulated_depreciation ?? 0);
            $netBookValue = $asset->net_book_value ?? ($asset->book_value - $actualAccumulatedDepreciation);
            $soldValue = floatval($request->sold_value);
            $bankAccountId = $request->bank_account_id;

            // Update asset
            $asset->sold_value = $soldValue;
            $asset->sold_date = now();
            $asset->asset_sold = 1;
            $asset->destination_sold_bank_account_id = $bankAccountId;
            $asset->net_book_value = 0;
            $asset->accumulated_depreciation = $asset->book_value;
            $asset->status = 'disposed';
            $asset->save();

            $glConfig = $asset->gl_configuration;

            $assetGL = $glConfig['asset_gl'] ?? null;
            $accumulatedDepGL = $glConfig['accumulated_depreciation_gl'] ?? null;
            $depreciationExpenseGL = $glConfig['depreciation_expense_gl'] ?? null;
            $lossGL = $glConfig['loss_on_fixed_asset_disposal_gl'] ?? null;
            $gainGL = $glConfig['gain_on_fixed_asset_disposal_gl'] ?? null;
            $bankGL = $glConfig['bank_gl'] ?? null;

            if (!$assetGL || !$accumulatedDepGL || !$bankGL) {
                throw new \Exception("Missing GL configuration for asset disposal.");
            }

            $journalRows = [];

            if ($soldValue == $netBookValue) {
                // Nill Accumulated Depreciation Disposal

                //first constant Leg
                //Debit Accumulated depreciation GL and Credit Asset GL
                $journalRows[] = [
                    'debit_amount' => $actualAccumulatedDepreciation,
                    'credit_amount' => 0,
                    'coa_id' => $accumulatedDepGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Nill Accum Dep)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'debit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $journalRows[] = [
                    'debit_amount' => 0,
                    'credit_amount' => $actualAccumulatedDepreciation,
                    'coa_id' => $assetGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Nill Accum Dep)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'credit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];


                //Second Leg
                //Credit Asset GL and Debit Bank GL

                $journalRows[] = [
                    'debit_amount' => $netBookValue,
                    'credit_amount' => 0,
                    'coa_id' => $bankGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Nill Accum Dep)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'debit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $journalRows[] = [
                    'debit_amount' => 0,
                    'credit_amount' => $netBookValue,
                    'coa_id' => $assetGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Nill Accum Dep)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'credit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            } elseif ($soldValue < $netBookValue) {
                // Loss on disposal

                //First constant leg
                //Debit Accumulated depreciation GL and Credit Asset GL
                $journalRows[] = [
                    'debit_amount' => $actualAccumulatedDepreciation,
                    'credit_amount' => 0,
                    'coa_id' => $accumulatedDepGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Nill Accum Dep)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'debit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $journalRows[] = [
                    'debit_amount' => 0,
                    'credit_amount' => $actualAccumulatedDepreciation,
                    'coa_id' => $assetGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Nill Accum Dep)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'credit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];


                //second leg
                //Debit Bank GL, Credit Asset GL, Debit Loss on disposal
                $lossAmount = $netBookValue - $soldValue;
                $journalRows[] = [
                    'debit_amount' => $soldValue,
                    'credit_amount' => 0,
                    'coa_id' => $bankGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Loss)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'debit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $journalRows[] = [
                    'debit_amount' => $lossAmount,
                    'credit_amount' => 0,
                    'coa_id' => $lossGL,
                    'narration' => "Loss on Disposal Asset #{$asset->id}",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'debit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $journalRows[] = [
                    'debit_amount' => 0,
                    'credit_amount' => $netBookValue,
                    'coa_id' => $assetGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Loss)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'credit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            } else {
                // Gain on disposal
                $gainAmount = $soldValue - $netBookValue;

                //First constant leg
                //Debit Accumulated depreciation GL and Credit Asset GL
                $journalRows[] = [
                    'debit_amount' => $actualAccumulatedDepreciation,
                    'credit_amount' => 0,
                    'coa_id' => $accumulatedDepGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Nill Accum Dep)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'debit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $journalRows[] = [
                    'debit_amount' => 0,
                    'credit_amount' => $actualAccumulatedDepreciation,
                    'coa_id' => $assetGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Nill Accum Dep)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'credit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];



                //Second Leg
                //Debit Bank GL, Credit Asset GL, Credit Gain on Disposal GL
                $journalRows[] = [
                    'debit_amount' => $soldValue,
                    'credit_amount' => 0,
                    'coa_id' => $bankGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Gain)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'debit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $journalRows[] = [
                    'debit_amount' => 0,
                    'credit_amount' => $netBookValue,
                    'coa_id' => $assetGL,
                    'narration' => "Disposal of Asset #{$asset->id} (Gain)",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'credit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $journalRows[] = [
                    'debit_amount' => 0,
                    'credit_amount' => $gainAmount,
                    'coa_id' => $gainGL,
                    'narration' => "Gain on Disposal Asset #{$asset->id}",
                    'journal_date' => now(),
                    'description' => "Asset disposal",
                    'link_id' => $asset->id,
                    'link_type' => 'FixedAsset',
                    'company_id' => $asset->company_id,
                    'branch_id' => $asset->branch_id,
                    'status' => 'approved',
                    'type' => 'credit',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Dispatch journals
            foreach (array_chunk($journalRows, 1000) as $chunk) {
                PostJournalEntriesJob::dispatch($chunk)->onQueue(config('eod.queues.journals'));
            }

            DB::commit();

            return redirect()->route('fixed-assets.show', $asset->id)->with('success', 'Asset disposed successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Failed to dispose asset #{$asset->id}: " . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to dispose asset. ' . $e->getMessage());
        }
    }
}

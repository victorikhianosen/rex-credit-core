<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CustomField;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AdminController extends Controller
{
    public function add_custom_field(Request $request){

        if ($request->isMethod('post')) {
            $validatedData = $request->validate([
                'custom_field_table' => 'required|string|max:255',
                'custom_field_name' => 'required|string|max:255',
                'custom_field_required' => 'required|boolean',
                'custom_field_unique' => 'required|integer',
                'custom_field_type' => 'required|string|max:255',
                'custom_field_dropdown' => 'nullable|string',
            ]);

            // Determine the default value and data options
            
            $data_options = $validatedData['custom_field_type'] === 'Dropdown Box'
                ? json_encode($validatedData['custom_field_dropdown'])
                : null;

            // Create or find the custom field
            $customField = isset($request->add_custom_field) && is_numeric($request->add_custom_field)
                ? CustomField::find($request->add_custom_field) ?? new CustomField()
                : new CustomField();

            // Populate fields
            $customField->table_name = $validatedData['custom_field_table'];
            $customField->field_name = $validatedData['custom_field_name'];
            $customField->data_type = $validatedData['custom_field_type'];
            $customField->required = $validatedData['custom_field_required'];
            $customField->branches = $validatedData['custom_field_unique'];
            $customField->default_value = $request->default_value;

            // Set dropdown options only for Dropdown Box type
            if ($customField->data_type === 'Dropdown Box') {
                $customField->data_options = $data_options;
            } else {
                $customField->data_options = null; // Clear if switching type
            }

            // Set company/branch info for new records
            if (!$customField->exists) {
                $customField->branch_id = auth()->user()->branch_id;
                $customField->company_id = auth()->user()->company_id;
            }

            // dd($customField, $request->all()); // Debugging line to check the custom field data
            // Save
            $customField->save();

            return redirect('/admin/view_custom_fields')->with('success', 'Custom field saved successfully.');
        }


        if ($request->edit_custom_field && is_numeric($request->custom_field_id)) {
            $edit = CustomField::find($request->custom_field_id);
            if($edit) {
                return view('admin.add_custom_field', compact('edit'));
            } else {
                return redirect('/admin/view_custom_fields')->with('error', 'Custom field not found.');
            }
        }


        //handle delete 
        if ($request->delete_custom_field && is_numeric($request->custom_field_id)) {
            $customField = CustomField::find($request->custom_field_id);
            if ($customField) {
                $customField->delete();
                return redirect('/admin/view_custom_fields')->with('success', 'Custom field deleted successfully.');
            } else {
                return redirect('/admin/view_custom_fields')->with('error', 'Custom field not found.');
            }
        }

        return view('admin.add_custom_field');
    }


    public function view_custom_fields(){
        $customFields = CustomField::all();

        // Group the custom fields by table_name
        $groupedFields = $customFields->groupBy('table_name');

        // Pass custom fields data to the view
        return view('admin.view_custom_fields', compact('groupedFields'));

    }


    public function reorder_custom_fields(Request $request)
    {
        $items = $request->input('item'); // array of IDs in new order

        if (is_array($items)) {
            foreach ($items as $position => $id) {
                CustomField::where('id', $id)->update(['ordering' => $position]);
            }

            return response()->json(['status' => 'success', 'message' => 'Ordering updated']);
        }

        return response()->json(['status' => 'error', 'message' => 'Invalid payload'], 400);
    }


    public function log_file()
    {
        if (config('app.env') === 'production') {
            $logs = DB::table('system_logs')
                ->orderByDesc('logged_at')
                ->limit(500)
                ->get(['id', 'level', 'message', 'context', 'channel', 'logged_at']);

            return view('admin.log_viewer', ['logs' => $logs, 'useDatabase' => true]);
        }

        $logFile = storage_path('logs/laravel.log');
        $raw     = File::exists($logFile) ? File::get($logFile) : 'Log file not found.';
        $lines   = explode("\n", $raw);
        $logs    = implode("\n", array_slice($lines, -500));

        return view('admin.log_viewer', ['logs' => $logs, 'useDatabase' => false]);
    }

    public function clear(Request $request)
    {
        if (config('app.env') === 'production') {
            DB::table('system_logs')->delete();
            return redirect()->back()->with('success', 'Logs have been cleared.');
        }

        $logFile = storage_path('logs/laravel.log');
        if (File::exists($logFile)) {
            File::put($logFile, '');
        }

        return redirect()->back()->with('success', 'Log file has been cleared.');
    }

}

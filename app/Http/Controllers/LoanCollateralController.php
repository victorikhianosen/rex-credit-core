<?php


namespace App\Http\Controllers;

use App\Models\LoanCollateral;
use App\Models\LoanCollateralLoan;
use Illuminate\Http\Request;

class LoanCollateralController extends Controller
{
    public function addCollateral(Request $request)
    {
      
        // Validate the request
        $this->validate($request, [
            'collateral_type_id' => 'required',
            'collateral_product_name' => 'required|string|max:255',
            'collateral_add_date' => 'required',
            'collateral_present_value' => 'required',
            'collateral_status' => 'required',
            'collateral_status_date' => 'nullable',
            'collateral_loan_id' => 'nullable|array',
            'linked_loans' => 'required|array',
            'collateral_serial_number' => 'nullable|string|max:255',
            'collateral_model_name' => 'nullable|string|max:255',
            'collateral_model_number' => 'nullable|string|max:255',
            'collateral_colour' => 'nullable|string|max:255',
            'collateral_date_of_man' => 'nullable',
            'collateral_condition' => 'nullable',
            'collateral_address' => 'nullable|string|max:255',
            'collateral_description' => 'nullable|string',
            'collateral_registration_number' => 'nullable|string|max:255',
            'collateral_mileage' => 'nullable|string|max:255',
            'collateral_engine_number' => 'nullable|string|max:255',
        ]);
        // Determine the correct collateral_status_date
        $collateralStatus = $request->input('collateral_status');
        $collateralStatusDate = null;
        try {
            $collateralStatusDate = $request->input('collateral_status_date_'.$collateralStatus);
        } catch (\Throwable $th) {
        }
        if($collateralStatusDate == null || $collateralStatusDate == "") {
            return redirect()->back()->with('error', 'Please select date for the Collateral status selected');
        }
        
        // Create a new LoanCollateral record
        $loanCollateral = new LoanCollateral();
        $loanCollateral->collateral_type_id = $request->input('collateral_type_id');
        $loanCollateral->collateral_product_name = $request->input('collateral_product_name');
        $loanCollateral->collateral_add_date = $request->input('collateral_add_date');
        $loanCollateral->collateral_present_value = floatval($request->input('collateral_present_value'));
        $loanCollateral->collateral_status = $collateralStatus;
        $loanCollateral->collateral_status_date = $collateralStatusDate;
        $loanCollateral->collateral_serial_number = $request->input('collateral_serial_number');
        $loanCollateral->collateral_model_name = $request->input('collateral_model_name');
        $loanCollateral->collateral_model_number = $request->input('collateral_model_number');
        $loanCollateral->collateral_colour = $request->input('collateral_colour');
        try {
            $loanCollateral->collateral_date_of_man = $request->input('collateral_date_of_man') ? \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('collateral_date_of_man'))->format('Y-m-d') : null;
        } catch (\Throwable $th) {
            $loanCollateral->collateral_date_of_man = $request->input('collateral_date_of_man') ? $request->input('collateral_date_of_man') : null;
        }
        $loanCollateral->collateral_condition = $request->input('collateral_condition');
        $loanCollateral->collateral_address = $request->input('collateral_address');
        $loanCollateral->collateral_description = $request->input('collateral_description');
        $loanCollateral->collateral_registration_number = $request->input('collateral_registration_number');
        $loanCollateral->collateral_mileage = $request->input('collateral_mileage');
        $loanCollateral->collateral_engine_number = $request->input('collateral_engine_number');
        $loanCollateral->collateral_loan_id = implode(',',$request->input('linked_loans'));

        $myuser = auth()->user();
        $loanCollateral->branch_id = auth()->user()->branch_id;
        $loanCollateral->company_id = auth()->user()->company_id;

        $loanCollateral->save();
        foreach ($request->input('linked_loans') as $key => $value) {
            LoanCollateralLoan::create([
                "loan_id" => $value,
                "collateral_id" => $loanCollateral->id,
            ]);
        }

        // Redirect back with a success message
        return redirect()->back()->with('success', 'Collateral added successfully');
    }

    public function processCollateral(Request $request)
    {
        // Check for the 'page_current' parameter
        if ($request->input('page_current') === 'view_collateral_branch') {

            // Query the LoanCollateral model to get the required collaterals
            $collaterals = LoanCollateral::all(); // You may add filters or pagination as required

            // Initialize the response structure
            $response = [
                "draw" => 1, // This can be dynamic if needed
                "recordsTotal" => $collaterals->count(),
                "recordsFiltered" => $collaterals->count(),
                "data" => []
            ];

            // Transform each collateral record into the required format
            foreach ($collaterals as $collateral) {
                $response['data'][] = [
                    "<a type=\"button\"  class=\"btn btn-default btn-xs\" href=\"/loans/view_loan_details?loan_id={$collateral->collateral_loan_id}&tab=tab_collateral\">\n      <span class=\"fa fa-pencil\" aria-hidden=\"true\"></span> \n    </a>",
                    $collateral->borrower_name,     // Assuming you have a field or relationship to get borrower name
                    $collateral->collateral_product_name, // Assuming this is the car model name
                    $collateral->collateral_model_name, // Assuming this is a combination of make and model or another identifier
                    $collateral->collateral_serial_number, // Serial number of the collateral item
                    $collateral->collateral_status == 1 ? 'Collateral with Borrower' : 'Other Status', // Adjust logic as needed
                    $collateral->collateral_condition  // Condition of the collateral
                ];
            }
           

            // Return the response as JSON
            return response()->json($response);
        }

        // Return an error response if the parameter does not match
        return response()->json(['error' => 'Invalid page_current parameter'], 400);
    }


}

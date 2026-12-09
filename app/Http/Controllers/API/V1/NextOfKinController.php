<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;

use App\Models\NextOfKin;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class NextOfKinController extends Controller
{
    use ApiResponse;

    // Add Next of Kin
    public function store(Request $request)
    {
        //get company_id and borrower_id from request attributes
        $companyId = (int) $request->attributes->get('company_id');
        $branchId = (int) $request->attributes->get('company_id');

        $borrowerId = auth()->guard('borrower')->user()->id;
        if (!$companyId || !$borrowerId) {
            return $this->error('Missing company or borrower ID', 400);
        }

        $validated = $request->validate([
            'first_name'   => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',
            'middle_name'  => 'nullable|string|max:255',
            'dob'          => 'required|date',
            'relationship' => 'required|string|max:100',
            'phone'        => 'required|regex:/^0\d{10}$/',
            'email'        => 'nullable|email|max:255',
            'address'      => 'nullable|string|max:500',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        try {
            $validated['dob'] = \Carbon\Carbon::parse($request->dob)->format('Y-m-d');
        } catch (\Exception $e) {
            return $this->error('Invalid date format. Use dd/mm/yyyy or yyyy-mm-dd', 422);
        }

        $validated['company_id'] = $companyId;
        $validated['branch_id'] = $branchId;
        $validated['borrower_id'] = $borrowerId;
        // dd($validated);

        $nok = NextOfKin::create($validated);

        return $this->success($nok, 'Next of kin added successfully.', 201);
    }

    // Get Next of Kin(s) for a Borrower within a Company
    public function index($companyId, $borrowerId)
    {
        $kin = NextOfKin::where('company_id', $companyId)
            ->where('borrower_id', $borrowerId)
            ->get();

        return response()->json($kin);
    }
}

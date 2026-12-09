<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Guarantor;
use App\Models\GuarantorFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class GuarantorController extends Controller
{
    //

    function view_guarantors_branch(Request $request)
    {
        $queryParams = $request->query->all();
        $queryString = http_build_query($queryParams);

        // Append the query string to the URL
        $params = !empty($queryString) ? '&' . $queryString : '';
        $page = '?page_current=view_guarantors_branch';
        $url = '/guarantors/process_guarantors_branch' . $page . $params;

        $query = Guarantor::with('files');
        
        if ($request->has('search_guarantors')) {
            if ($request->filled('guarantor_name')) {
                $query->where('first_name', 'like', '%' . $request->input('guarantor_name') . '%')
                    ->orWhere('last_name', 'like', '%' . $request->input('guarantor_name') . '%');
            }
            if ($request->filled('guarantor_unique_number')) {
                $query->where('unique_number', 'like', '%' . $request->input('guarantor_unique_number') . '%');
            }
            if ($request->filled('guarantor_email')) {
                $query->where('email', 'like', '%' . $request->input('guarantor_email') . '%');
            }
            if ($request->filled('guarantor_mobile')) {
                $query->where('phone', 'like', '%' . $request->input('guarantor_mobile') . '%');
            }
            if ($request->filled('guarantor_city')) {
                $query->where('city', 'like', '%' . $request->input('guarantor_city') . '%');
            }
            if ($request->filled('guarantor_province')) {
                $query->where('state', 'like', '%' . $request->input('guarantor_province') . '%');
            }
            if ($request->filled('collector_access_id')) {
                $query->whereIn('collector_access_id', $request->input('collector_access_id'));
            }
            if ($request->filled('working_status_name_search')) {
                $query->whereIn('working_status', $request->input('working_status_name_search'));
            }
        }

        $guarantors = $query->get();

        return view('guarantors.view_guarantors_branch', compact('url', 'guarantors'));
    }

    function add_guarantor(Request $request)
    {

        $guarantorId = $request->query('guarantor_id');

        // Check if editing an existing guarantor
        $guarantor = null;
        if ($guarantorId) {
            $guarantor = Guarantor::find($guarantorId);
            $url = "/guarantors/add_guarantor?guarantor_id=$guarantorId";
        } else {
            $url = '/guarantors/add_guarantor';
        }


        if ($request->isMethod('post')) {
            // dd($request->all());
            // Validate the request
            $validator = Validator::make(
                $request->all(),
                [
                    'guarantor_country' => 'required',
                    'guarantor_firstname' => 'required',
                    'guarantor_lastname' => 'required',
                    'guarantor_mobile' => 'required',
                    'guarantor_gender' => 'required',
                    'guarantor_title' => 'required',
                    'guarantor_dob' => 'required',
                    'guarantor_address' => 'required',
                    'guarantor_city' => 'required',
                    'guarantor_province' => 'required',
                    'guarantor_working_status' => 'required',
                    'guarantor_unique_number' => 'required',
                ]
            );
            // If validation fails, return to the previous page with errors
            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            // If editing, update the existing guarantor. Otherwise, create a new instance.
            if ($guarantor) {
                $post = $guarantor;
            } else {
                // Create a new Guarantor instance and save the data
                $post = new Guarantor();
            }

            $post->first_name = $request->guarantor_firstname;
            $post->last_name = $request->guarantor_lastname;
            $post->business_name = $request->guarantor_business_name;
            $post->unique_number = $request->guarantor_unique_number;
            $post->gender = $request->guarantor_gender;
            $post->title = $request->guarantor_title;
            $post->mobile = $request->guarantor_mobile;
            $post->email = $request->guarantor_email;
            $post->dob = convertDate($request->guarantor_dob);
            $post->address = $request->guarantor_address;
            $post->city = $request->guarantor_city;
            $post->state = $request->guarantor_province;
            $post->zipcode = $request->guarantor_zipcode;
            $post->working_status = $request->guarantor_working_status;
            $post->description = $request->guarantor_description;
            $post->country = $request->guarantor_country;
            $post->landline = $request->guarantor_landline ?? '';
            $post->photo = $request->guarantor_photo;
            $post->loan_office_access = 1;

            $myuser = auth()->user();
            $post->branch_id = auth()->user()->branch_id;
            $post->company_id = auth()->user()->company_id;

            $post->save();

            if ($guarantor) {
            if($request->guarantor_files) {
                $explodeFiles = explode(",", $request->guarantor_files);
                foreach ($explodeFiles as $file) {
                    GuarantorFile::create([
                        "guarantor_id" => $guarantor->id,
                        "file_name" => $file,
                        "url" => $file,
                    ]);
                }
            }
                return redirect('/guarantors/view_guarantors_branch')->with('success', __('Guarantor updated.'));
            } else {
                return redirect('/guarantors/view_guarantors_branch')->with('success', __('Guarantor created.'));
            }
        }



        return view('guarantors.add_guarantor', compact(['guarantor', 'url']));
    }

    public function deleteGuarantor(Request $request) {
        $id = $request->query("guarantor_id");
        $guarantor = Guarantor::where("id", $id)->firstOrFail();
        $guarantor->delete();
        return redirect()->back()->with("success", "Guarantor deleted successfully");
    }
    public function process_guarantors_branch(Request $request)
    {
        $query = DB::table('guarantors');
        
        if ($request->has('search_guarantors')) {
            if ($request->filled('guarantor_name')) {
                $query->where('first_name', 'like', '%' . $request->input('guarantor_name') . '%')
                    ->orWhere('last_name', 'like', '%' . $request->input('guarantor_name') . '%');
            }
            if ($request->filled('guarantor_unique_number')) {
                $query->where('unique_number', 'like', '%' . $request->input('guarantor_unique_number') . '%');
            }
            if ($request->filled('guarantor_email')) {
                $query->where('email', 'like', '%' . $request->input('guarantor_email') . '%');
            }
            if ($request->filled('guarantor_mobile')) {
                $query->where('phone', 'like', '%' . $request->input('guarantor_mobile') . '%');
            }
            if ($request->filled('guarantor_city')) {
                $query->where('city', 'like', '%' . $request->input('guarantor_city') . '%');
            }
            if ($request->filled('guarantor_province')) {
                $query->where('state', 'like', '%' . $request->input('guarantor_province') . '%');
            }
            if ($request->filled('collector_access_id')) {
                $query->whereIn('collector_access_id', $request->input('collector_access_id'));
            }
            if ($request->filled('working_status_name_search')) {
                $query->whereIn('working_status', $request->input('working_status_name_search'));
            }
        }

        //its array, just incase something went wrong
        try {
            $searchValue = $request->all()["search"]["value"];
            $query->where('first_name', 'like', '%' . $searchValue . '%')
                    ->orWhere('last_name', 'like', '%' . $searchValue . '%');
        } catch (\Throwable $th) {
        }
        $guarantors = $query->get();

        $data = [];

        foreach ($guarantors as $guarantor) {
            $html = "
        <div class=\"btn-group-horizontal\">
            <a type=\"button\" class=\"btn-xs bg-olive margin-right\" href=\"/loans/view_loans_guarantor?guarantor_id={$guarantor->id}\">
                Loans
            </a>
        </div>";

            $guarantorInfo = "
        <b>
            {$guarantor->title} {$guarantor->first_name} {$guarantor->last_name}
        </b>";

            $businessName = $guarantor->business_name ?? '';
            $uniqueNumber = $guarantor->unique_number ?? '';
            $phone = $guarantor->mobile ?? '';
            $email = "
        <a onClick=\"javascript:window.open('mailto:{$guarantor->email}', 'mail');event.preventDefault()\" href=\"mailto:{$guarantor->email}\">
            {$guarantor->email}
        </a>";

            $editButton = "
        <a type=\"button\" class=\"btn btn-default btn-xs\" href=\"/guarantors/add_guarantor?guarantor_id={$guarantor->id}\">
            <span class=\"fa fa-pencil\" aria-hidden=\"true\"></span>
        </a>";

            $deleteButton = "
        <a type=\"button\" actionconfirm=\"delete guarantor\" class=\"btn btn-default btn-xs confirm_action\" href=\"/guarantors/delete_guarantor?guarantor_id={$guarantor->id}\">
            <span class=\"fa fa-trash\" aria-hidden=\"true\"></span>
        </a>";
            if (! auth()->user()?->staff?->hasPermission('records_delete')) {
                $deleteButton = '';
            }

            $guarantorData = [
                $html,
                $guarantorInfo,
                $businessName,
                // $uniqueNumber,
                $phone,
                $email,
                // 0, // Total Paid
                "", // Assuming this is the status
                $editButton . $deleteButton
            ];

            $data[] = $guarantorData;
        }

        return response()->json([
            "draw" => 1,
            "recordsTotal" => count($data),
            "recordsFiltered" => count($data),
            "data" => $data
        ]);
    }
}

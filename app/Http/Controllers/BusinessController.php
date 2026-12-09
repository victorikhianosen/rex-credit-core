<?php

namespace App\Http\Controllers;

use App\Jobs\PushBusinessToPortal;
use Illuminate\Http\Request;
use App\Models\BusinessApplication;
use App\Models\Director;
use App\Models\LogTrail;
use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\Borrower;
use App\Models\KycDocument;
use App\Models\NextOfKin;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\SavingsSubAccount;
use App\Models\SavingsTransaction;
use App\Models\Terminal;
use App\Models\PasswordResetToken;
use App\Models\Company;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use App\Services\BusinessAccountService;
use App\Services\FileUploadService;
use App\Services\MerchantActivationService;
use App\Services\MerchantAuditService;
use App\Services\Notifications\KycNotificationService;
use App\Services\SavingsAccountService;

class BusinessController extends Controller
{
    // Show all businesses with pagination
    public function index(Request $request)
    {
        //check the query for business_action=delete and business_id is set
        if ($request->has('business_action') && $request->has('business_id')) {
            $business = BusinessApplication::find(base64_decode($request->business_id));
            if ($request->business_action == 'delete' && $business) {
                $guard = app(\App\Services\DeletionGuard::class);
                $blockers = $guard->forBusiness($business);
                if ($blockers) {
                    return redirect('/businesses')->with('error', $guard->message("business {$business->business_name}", $blockers));
                }
                $borrower = Borrower::where('id', $business->borrower_id)->first();
                // A borrower can own several businesses; only remove it with its last live one,
                // and never while loans, savings or terminals still hang off it
                $borrowerShared = $borrower && BusinessApplication::withoutGlobalScopes()
                    ->where('borrower_id', $borrower->id)
                    ->where('id', '!=', $business->id)
                    ->whereNull('deleted_at')
                    ->exists();
                $borrowerKept = $borrowerShared || ($borrower && $guard->forBorrower($borrower, $business->id));
                app(MerchantAuditService::class)->deleted($business, $borrower, $request, (bool) $borrowerKept);
                if ($borrower && !$borrowerKept) $borrower->delete();
                $business->delete(); // Soft delete the business
                return redirect('/businesses')->with('success', 'Business deleted successfully.');
            }
        }

        $search = trim($request->input('search', ''));

        $query = BusinessApplication::with('borrower')
            ->whereNull('deleted_at')
            ->orderBy('id', 'desc');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('business_name', 'like', '%' . $search . '%')
                    ->orWhere('business_type', 'like', '%' . $search . '%')
                    ->orWhere('status', 'like', '%' . $search . '%')
                    ->orWhereHas('borrower', function ($borrowerQuery) use ($search) {
                        $borrowerQuery->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    });
            });
        }

        $businesses = $query->paginate(20)->withQueryString();
        return view('businesses.index', compact('businesses', 'search'));
    }


    public function exportBusiness(Request $request)
    {
        $fileName = 'business_applications_' . date('Ymd_His') . '.csv';
        // dd($request->all());
        $query = BusinessApplication::with(['borrower.nextOfKin']); // eager load relationships

        // Filter by date range if provided
        if ($request->start_date) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->end_date) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $businesses = $query->get();


        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];


        // Columns include borrower and next-of-kin info
        $columns = [
            'Company / Business Name',
            'Business Type',
            'Status',
            'Created At',
            'Borrower Full Name',
            'Borrower Phone',
            'Borrower Email',
            'Borrower BVN',
            'Borrower NIN',
            'Borrower Address',
            'Next of Kin Full Name',
            'Next of Kin Relationship',
            'Next of Kin DOB',
            'Next of Kin Phone',
            'Next of Kin Email',
            'Next of Kin Address',
            'Business Address',
            'CAC Reg No',
            'Date of Incorporation',
            'Nature of Business',
            'Industry',
            'Tax ID',
        ];


        $callback = function () use ($businesses, $columns) {
            $file = fopen('php://output', 'w');

            // Write CSV header
            fputcsv($file, $columns);

            foreach ($businesses as $b) {

                $borrower = $b->borrower;
                $nok = $borrower->nextOfKin ?? null;

                $row = [
                    $b->business_name,
                    $b->business_type,
                    $b->status,
                    optional($b->created_at)->format('Y-m-d H:i:s'),

                    // Borrower
                    $borrower ? ($borrower->first_name . ' ' . $borrower->last_name) : '',
                    $borrower->phone ?? '',
                    $borrower->email ?? '',
                    $borrower->bvn ?? '',
                    $borrower->nin ?? '',
                    $borrower->residential_address ?? '',

                    // Next of Kin
                    $nok ? trim($nok->first_name . ' ' . $nok->middle_name . ' ' . $nok->last_name) : '',
                    $nok->relationship ?? '',
                    $nok && $nok->dob ? \Carbon\Carbon::parse($nok->dob)->format('Y-m-d') : '',
                    $nok->phone ?? '',
                    $nok->email ?? '',
                    $nok->address ?? '',

                    // Business
                    $b->business_address,
                    $b->cac_regno,
                    $b->date_of_incorporation,
                    $b->nature_of_business,
                    $b->industry,
                    $b->tax_id,
                ];
                fputcsv($file, $row);
            }

            fclose($file);
        };


        return Response::stream($callback, 200, $headers);
    }


    // Show a single business details page
    public function show($id)
    {

        $application = BusinessApplication::with('borrower')->find(base64_decode($id));
        $nextOfKin = NextOfKin::where('borrower_id', $application->borrower_id)->first();
        $kycDocuments = DB::table('kyc_documents')->where('business_id', $application->id)->get();
        $terminals = Terminal::where('business_id', $application->id)
            ->orderBy('serial_no')
            ->get();
        // dd($application);
        if (!$application) return redirect('/businesses')->with('error', 'Application not found!');
        $businessSavings = $this->businessAccount($application);
        $auditLogs = AuditLog::with('user')
            ->where(function ($q) use ($application) {
                $q->where(fn ($s) => $s->where('subject_type', BusinessApplication::class)->where('subject_id', $application->id))
                    ->orWhere(fn ($s) => $s->where('subject_type', Borrower::class)->where('subject_id', $application->borrower_id)
                        ->whereIn('action', ['merchant.approved', 'merchant.rejected', 'pnd_placed', 'pnd_removed', 'review_hold_placed', 'account_reactivated']));
            })
            ->latest('id')
            ->limit(50)
            ->get();
        return view('businesses.show', compact('application', 'nextOfKin', 'kycDocuments', 'terminals', 'businessSavings', 'auditLogs'));
    }

    // Approve or reject a single KYC document
    public function verifyDocument(Request $request, $docId)
    {
        $request->validate([
            'status' => 'required|in:verified,rejected',
            'remarks' => 'required_if:status,rejected|nullable|string|max:1000',
        ], [
            'remarks.required_if' => 'A reason is required to reject a document.',
        ]);

        $document = KycDocument::findOrFail($docId);

        if ($document->status !== 'pending') {
            return redirect()->back()->with('error', 'This document has already been ' . $document->status . '.');
        }

        $document->update([
            'status' => $request->input('status'),
            'remarks' => $request->input('remarks'),
            'verified_at' => now(),
        ]);

        $message = 'Document ' . $request->input('status') . ' successfully.'
            . app(KycNotificationService::class)->notifyDocumentDecision($document);

        return redirect()->back()->with('success', $message);
    }

    public function login()
    {
        $url = 'https://baascore-dev.globalaccelerex.com/baas/api/v1/usermanager/v2/login';
        $payload =  [
            "channelType" => "Mobile",
            "password" => "MN7oUMhgi7$9r",
            "username" => "08149807898",
            "entityCode" => "RMB",
            "refreshToken" => "",
            "language" => "en",
            "deviceId" => "123hywe"
        ];

        $response = $this->call_request($url, $payload);
        // dd($response);
    }

    public function call_request($url, $payload)
    {

        // $base_url = 'https://baascore-dev.globalaccelerex.com/baas/api/v1';
        // $url = $base_url.'/tier/register';

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'x-client-id' => $this->encrypt(config('services.rexapp.client_id')),
            'x-client-secret' => $this->encrypt(config('services.rexapp.client_secret')),
            'x-source-code' => 'APPBAWEB',
            'appversion' => '1.1.0'
        ])->post($url, [
            "data" => $this->encrypt(json_encode($payload))
        ]);

        $response = json_decode($response->body(), true);

        $data = json_decode($this->decrypt($response['data']), true);

        // dd($data);
        return $data;
    }

    // The savings row acting as the business's own account (its account number).
    private function businessAccount(BusinessApplication $application): ?Savings
    {
        return Savings::where('business_id', $application->id)
            ->where('account_type', 'business')
            ->whereNotNull('account_number')
            ->where('account_number', '!=', '')
            ->first();
    }

    public function approve_business(Request $request, $id, BusinessAccountService $businessAccountService)
    {

        if (!$id) {
            return redirect()->back()->with('error', 'Invalid business ID.');
        }

        $application = BusinessApplication::find(base64_decode($id));
        if (!$application) {
            return redirect()->back()->with('error', 'Business application not found.');
        }

        if (strtolower($application->status) === 'approved') {
            return redirect()->back()->with('error', 'This business account has already been approved.');
        }

        if (!$this->businessAccount($application)) {
            return redirect()->back()->with('error', 'This business has no account number yet. Create or link its business account on the Savings page before approving.');
        }

        // Override: skip the document / KYC completeness check only. The account-number check
        // above still applies. Needs its own permission and a written reason, audited as critical.
        $override = $request->boolean('override_checklist');
        if ($override) {
            if (!auth()->user()?->staff?->hasPermission('businesses_approve_override')) {
                return redirect()->back()->with('error', 'You do not have permission to override the document / KYC check.');
            }

            $request->validate([
                'override_reason' => 'required|string|min:5|max:500',
            ], [
                'override_reason.required' => 'A reason is required to approve without the document / KYC check.',
            ]);
        }

        $result = $businessAccountService->validateChecklist((int) $application->id);
        if (!$result['ok'] && !$override) {
            return redirect()->back()->with('error', $result['message']);
        }

        $application->update(['status' => 'approved']);
        app(MerchantAuditService::class)->approved($application, $request, $override ? [
            'reason' => trim((string) $request->input('override_reason')),
            'checklist_ok' => (bool) $result['ok'],
            'checklist_message' => (string) $result['message'],
        ] : null);

        KycDocument::where('business_id', $application->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'verified',
                'verified_at' => now(),
            ]);

        $message = 'Business account approved successfully.'
            . app(MerchantActivationService::class)->activate($application, $request);

        return redirect('/businesses')->with('success', $message);
    }

    public function reject_business(Request $request, $id)
    {
        if (!$id) {
            return redirect()->back()->with('error', 'Invalid business ID.');
        }

        $application = BusinessApplication::find(base64_decode($id));
        if (!$application) {
            return redirect()->back()->with('error', 'Business application not found.');
        }

        if (strtolower($application->status) === 'rejected') {
            return redirect()->back()->with('error', 'This business account has already been rejected.');
        }

        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $application->update([
            'status' => 'rejected',
            'rejection_reason' => $request->input('reason'),
            'rejected_at' => now(),
        ]);
        app(MerchantAuditService::class)->rejected($application, (string) $request->input('reason'), $request);

        app(MerchantActivationService::class)->reject($application, (string) $request->input('reason'), $request);

        return redirect('/businesses')->with('success', 'Business account rejected.');
    }

    function get_anp_token()
    {

        $url = 'https://ng-anl-sandbox-app.globalaccelerex.com/anp/api/v3/tpa/get-token';
        $header = array(
            'Content-Type: application/x-www-form-urlencoded',
            'x-source-code: baascore',
            'x-client-id: 57406d52-dbb4-4583-b197-fc11ed127dc4',
            'x-client-secret: 03b9170c-632e-4650-bc03-cbecc39d4b01',
        );
        $data = '';
        $response = $this->makeRequest($url, $data, $header);
        return $response;
    }

    // public function create_mifos($id)
    // {

    //     if (!$id) {
    //         return redirect()->back()->with('error', 'Invalid business ID.');
    //     }

    //     $application = BusinessApplication::find(base64_decode($id));
    //     if (!$application) {
    //         return redirect()->back()->with('error', 'Business application not found.');
    //     }

    //     // Map internal business_type to portal expected values
    //         $portalBusinessTypeMap = [
    //             'Limited Liability' => 'limited_liability_company',
    //             'Cooperative' => 'cooperative_license',
    //             'Business Name' => 'registered_business',
    //             'Not Registered' => 'not_registered',
    //         ];

    //         // Map the business type
    //         $portalBusinessType = $portalBusinessTypeMap[$application->business_type] ?? 'not_registered';

    //         // Prepare payload
    //         $payload = [
    //             'business_type' => $portalBusinessType,
    //             'business_name' => $application->bis_name['name'] ?? $application->business_name,
    //             'business_address' => $application->business_address,
    //             'business_category' => $application->nature_of_business,
    //             'business_sub_category' => $application->industry,
    //             'business_year' => $application->years_in_business ?? 1,
    //             'first_name' => $application->borrower->first_name,
    //             'last_name' => $application->borrower->last_name,
    //             'email' => $application->borrower->email,
    //             'phone' => $application->borrower->phone,
    //             'gender' => strtolower($application->borrower->gender),
    //             'dob' => $application->borrower->dob,
    //             'bvn' => $application->borrower->bvn,
    //             'address' => $application->borrower->address,
    //             'lga' => $application->borrower->city,
    //             'state' => $application->borrower->state,
    //             'next_of_kin_name' => $application->borrower->nextOfKin->first_name . " " . $application->borrower->nextOfKin->borrower->nextOfKin->last_name,
    //             'next_of_kin_phone_number' => $application->borrower->nextOfKin->phone,
    //             'next_of_kin_relationship' => $application->borrower->nextOfKin->relationship,
    //             'next_of_kin_address' => $application->borrower->nextOfKin->address,
    //             'nin_number' => $application->borrower->nin,
    //             'passport_photo' => url(Storage::url($application->borrower->passport_photo)), // to be filled
    //             'nin_slip' => url(Storage::url($application->borrower->nin_slip_image)), // to be filled
    //             'signature' => url(Storage::url($application->borrower->sign)), // to be filled
    //             'cac_number'=>$application->cac_regno ?? 'N/A',
    //             'date_of_incorporation'=> $application->date_of_incorporation ?? 'N/A',
    //         ];

    //         // Add file references
    //         // Assuming you saved the uploaded files as $application->kycDocuments
    //         $fieldMap = [
    //             'utility_bill' => 'utility_bill',
    //             'application_doc' => 'application_for_registration',
    //             'form_c02' => 'co2',
    //             'form_c07' => 'co7',
    //             'memart' => 'moa',
    //             'cac_certificate' => 'cac_certificate', // if it's the CAC photo
    //             'constitution' => 'constitution', // if it's the CAC photo
    //         ];


    //         //copy of constitution and board_Resolution
    //         // Pass **file paths**, not UploadedFile
    //         foreach ($application->kycDocuments as $doc) {
    //             if (isset($fieldMap[$doc->document_type])) {
    //                 $path = storage_path('app/public/' . $doc->file_path);
    //                 $browser_url = url(Storage::url($doc->file_path));
    //                 if (file_exists($path)) {
    //                     $payload[$fieldMap[$doc->document_type]] = $browser_url;
    //                 }
    //             }
    //         }

    //         // dd($payload);

    //         // Dispatch the job
    //     PushBusinessToPortal::dispatch($payload);

    //      return redirect('/businesses')->with('success', 'Mifos account created successfully!');










    //     /////////////


    //     ////////
    //     $check = $this->check_mifos($application->bvn);

    //     //if does not exist, create one
    //     if (!$check) {

    //         //create mifos account
    //         $base_url = 'https://baascore-dev.globalaccelerex.com/baas/api/v1';
    //         $url = $base_url . '/tier/register';
    //         $data = [
    //             "firstname" => $application->first_name,
    //             "lastname" => $application->last_name,
    //             "middleName" => "",
    //             "customerType" => "Business",
    //             "mobileNo" => $application->phone,
    //             "email" => $application->email,
    //             "dateOfBirth" => $application->dob,
    //             "bvn" => $application->bvn,
    //             "nin" => $application->nin,
    //             "residentialAddress" => $application->residential_address,
    //             "password" => "default",
    //             "meta" => [
    //                 "entityCode" => "string",
    //                 "actionCode" => "string",
    //                 "username" => $application->phone,
    //                 "os" => "string",
    //                 "ip" => "string",
    //                 "platform" => "string",
    //                 "deviceId" => "string",
    //                 "terminalId" => "string",
    //                 "geolocation" => "string",
    //                 "locationName" => "string"
    //             ]
    //         ];

    //         $validator = Validator::make($data, [
    //             'firstname'     => ['required', 'regex:/^[A-Za-z\s\-]+$/'],
    //             'lastname'      => ['required', 'regex:/^[A-Za-z\s\-]+$/'],
    //             'middleName'    => ['nullable', 'regex:/^[A-Za-z\s\-]*$/'],
    //             'customerType'  => ['required', 'in:Business,Individual'],
    //             'mobileNo'      => ['required', 'regex:/^\d{10,15}$/'],
    //             'email'         => ['required', 'email'],
    //             'dateOfBirth'   => ['required', 'date'],
    //             'bvn'           => ['required', 'digits:11'],
    //             'nin'           => ['required', 'digits:11'],
    //         ]);

    //         if ($validator->fails()) {
    //             return redirect('/businesses')->withErrors($validator)->withInput();
    //         }


    //         // Make the request
    //         $response = $this->call_request($url, $data);
    //         if (isset($response['responseCode']) && $response['responseCode'] == '000') {
    //             // dd($response);
    //             //success
    //             $application->update([
    //                 'mifos' => json_encode($response),
    //             ]);
    //             return redirect('/businesses')->with('success', 'Mifos account created successfully!');
    //         }

    //         if (isset($response['responseMessage']) && $response['responseMessage'] != '') {
    //             return redirect('/businesses')->with('error', $response['responseMessage']);
    //         }
    //         //error
    //         $application->update([
    //             'mifos' => json_encode($response),
    //         ]);
    //         return redirect('/businesses')->with('error', 'Error: An error occurred while creating Mifos account. Please try again later.');
    //     } else {
    //         $secondaryData = DB::connection('second_db')->table('gac_user_profiles')->get();
    //         // dd($secondaryData);

    //         if (isset($check['responseMessage']) && $check['responseMessage'] != '') {
    //             return redirect()->back()->with('error', $check['responseMessage']);
    //         }
    //         return redirect()->back()->with('error', 'Information already exist on Mifos!');
    //     }

    //     return view('businesses.create_mifos', compact('application', 'directors'));
    // }


    public function create_mifos($id)
    {
        if (!$id) {
            return redirect()->back()->with('error', 'Invalid business ID.');
        }

        $application = BusinessApplication::where('id', base64_decode($id))->with(['borrower.nextOfKin'])->first();
        if (!$application) {
            return redirect()->back()->with('error', 'Business application not found.');
        }


        // dd($application);
        /**
         * ------------------------------------------------
         * 1. MAP INTERNAL BUSINESS TYPE → INTERNAL KEY
         * ------------------------------------------------
         */
        $businessTypeKeyMap = [
            'Limited Liability' => 'limited',
            'Cooperative'       => 'cooperative',
            'Business Name'     => 'business_name',
            'Not Registered'    => 'not_registered',
            'Partnership'       => 'partnership',
        ];

        $typeKey = $businessTypeKeyMap[$application->business_type] ?? 'not_registered';

        /**
         * ------------------------------------------------
         * 2. BASE (CANONICAL) PAYLOAD
         * ------------------------------------------------
         */
        $payload = [
            // Personal details
            'first_name' => $application->borrower->first_name,
            'last_name'  => $application->borrower->last_name,
            'email'      => $application->borrower->email,
            'phone'      => $application->borrower->phone,
            'gender'     => strtolower($application->borrower->gender),
            'dob'        => $application->borrower->dob,
            'bvn'        => $application->borrower->bvn,
            'nin_number' => $application->borrower->nin,
            'address'    => $application->borrower->address,
            'lga'        => $application->borrower->city,
            'state'      => $application->borrower->state,

            // Next of kin (fixed bug)
            'next_of_kin_first_name'   => $application->borrower->nextOfKin->first_name ?? null,
            'next_of_kin_last_name'    => $application->borrower->nextOfKin->last_name ?? null,
            'next_of_kin_phone_number' => $application->borrower->nextOfKin->phone ?? null,
            'next_of_kin_relationship' => $application->borrower->nextOfKin->relationship ?? null,
            'next_of_kin_address'      => $application->borrower->nextOfKin->address ?? null,
            'next_of_kin_dob'          => $application->borrower->nextOfKin->dob ?? null,

            // Images
            'passport_photo' => $application->borrower->passport_photo ? app(FileUploadService::class)->signedUrl($application->borrower->passport_photo) : null,
            'nin_slip'       => $application->borrower->nin_slip_image ? app(FileUploadService::class)->signedUrl($application->borrower->nin_slip_image) : null,
            'signature'      => $application->borrower->sign ? app(FileUploadService::class)->signedUrl($application->borrower->sign) : null,
        ];

        /**
         * ------------------------------------------------
         * 3. BUSINESS TYPE CONFIGURATION
         * ------------------------------------------------
         */
        $businessConfig = [

            'not_registered' => [
                'business_type' => 'Not Registered',
                'documents' => [
                    'utility_bill' => 'Utility_Bill',
                ],
            ],

            'business_name' => [
                'business_type' => 'Business Name Registration',
                'documents' => [
                    'utility_bill'     => 'Utility_Bill',
                    'cac_certificate' => 'CAC_Certificate_Of_Registration',
                    'application_doc' => 'Application_For_Registration',
                ],
            ],

            'cooperative' => [
                'business_type' => 'COOPERATIVE_SOCIETY',
                'documents' => [
                    'utility_bill'     => 'Utility_Bill',
                    'cac_certificate' => 'CAC_Certificate_Of_Registration',
                    'constitution'    => 'Copy_Of_Constitution',
                    'board_resolution' => 'Resolution_For_Account_Opening',
                ],
            ],

            'limited' => [
                'business_type' => 'LIMITED_LIABILITY_COMPANY',
                'documents' => [
                    'utility_bill'     => 'Utility_Bill',
                    'cac_certificate' => 'CAC_Certificate_Of_Registration',
                    'memart'          => 'Memorandum_And_Article_Of_Association',
                    'form_c07'        => 'Form_Co7_Particulars_Of_Directors',
                    'form_c02'        => 'Form_Co2_Allotment_Of_Shares',
                    'status_report'   => 'Status_Report',
                    'board_resolution' => 'Board_Resolution',
                ],
            ],

            'partnership' => [
                'business_type' => 'PARTNERSHIP',
                'documents' => [
                    'utility_bill'     => 'Utility_Bill',
                    'cac_certificate' => 'CAC_Certificate_Of_Registration',
                    'application_doc' => 'Application_For_Registration',
                    'partnership_deed' => 'Partnership_Deed',
                    'board_resolution' => 'Resolution_For_Account_Opening',
                ],
            ],
        ];

        $config = $businessConfig[$typeKey];

        /**
         * ------------------------------------------------
         * 4. APPLY BUSINESS DETAILS
         * ------------------------------------------------
         */
        $payload['business_type'] = $config['business_type'];
        $payload['business_name'] = $application->bis_name['name'] ?? $application->business_name;
        $payload['business_address'] = $application->business_address;
        $payload['business_category'] = $application->nature_of_business;
        $payload['business_sub_category'] = $application->industry;
        $payload['business_year'] = (string)($application->years_in_business ?? 1);
        $payload['business_year_at_location'] = (string)($application->years_at_office_location ?? 1);
        $payload['business_website'] = $application->website ?? null;
        $payload['tax_id'] = $application->tax_id ?? null;
        $terminals = Terminal::where('business_id', $application->id)
            ->orderBy('serial_no')
            ->get();
        $payload['terminal_id'] = $terminals->pluck('terminal_id')->filter()->values()->all();
        $payload['terminal_serial_no'] = $terminals->pluck('serial_no')->filter()->values()->all();
        $payload['caution_fee'] = $application->caution_fee_paid;

        /** years_in_business, years_at_office_location
         * ------------------------------------------------
         * 5. MAP DOCUMENTS DYNAMICALLY
         * ------------------------------------------------
         */
        foreach ($application->kycDocuments as $doc) {
            if (isset($config['documents'][$doc->document_type])) {
                $payload[$config['documents'][$doc->document_type]] =
                    app(FileUploadService::class)->signedUrl($doc->file_path);
            }
        }

        // Mobile currently submits CO7/MEMART as a single combined upload (form_c07).
        // Only fall back to the CO7 file for MEMART when a dedicated memart document
        // wasn't separately provided.
        if ($typeKey === 'limited'
            && empty($payload['Memorandum_And_Article_Of_Association'])
            && !empty($payload['Form_Co7_Particulars_Of_Directors'])
        ) {
            $payload['Memorandum_And_Article_Of_Association'] = $payload['Form_Co7_Particulars_Of_Directors'];
        }

        /**
         * ------------------------------------------------
         * 6. DISPATCH JOB & HANDLE RESPONSE
         * ------------------------------------------------
         */
        try {
            // Call the job's handle method directly to get the return value
            $job = new PushBusinessToPortal($payload);
            $response = $job->handle();

            // Decode response if it's JSON
            $responseData = json_decode($response, true);

            // Check for error status in response (from portal API)
            if ($responseData && isset($responseData['status']) && $responseData['status'] === 'error') {
                $errorMessage = $responseData['message'] ?? 'Portal request failed';

                // If there are specific validation errors, append them
                if (isset($responseData['errors']) && is_array($responseData['errors']) && !empty($responseData['errors'])) {
                    $errorDetails = [];
                    foreach ($responseData['errors'] as $field => $messages) {
                        if (is_array($messages)) {
                            $errorDetails[] = ucfirst(str_replace('_', ' ', $field)) . ': ' . implode(', ', $messages);
                        } else {
                            $errorDetails[] = ucfirst(str_replace('_', ' ', $field)) . ': ' . $messages;
                        }
                    }
                    if (!empty($errorDetails)) {
                        $errorMessage .= ' → ' . implode(' | ', $errorDetails);
                    }
                }

                return redirect('/businesses')->with('error', $errorMessage);
            }

            // Check for success=false in response (from job error handling)
            if ($responseData && isset($responseData['success']) && $responseData['success'] === false) {
                return redirect('/businesses')->with('error', $responseData['message'] ?? 'Portal request failed');
            }

            // If we got a valid response, consider it successful
            if ($response) {
                return redirect('/businesses')->with('success', 'Business account created successfully!');
            }

            return redirect('/businesses')->with('error', 'Portal returned an empty response');
        } catch (\Exception $e) {
            return redirect('/businesses')->with('error', 'Error: ' . $e->getMessage());
        }
    }


    function check_mifos($bvn)
    {

        if ($bvn) {
            $base_url = 'https://baascore-dev.globalaccelerex.com/baas/api/v1';
            $url = $base_url . '/usermanager/validate-existence';
            $data = ["type" => "BVN", "value" => $bvn];
            $header = array(
                'x-client-id: X0sJL7tQpQ95fHD2yMz4EuNdxYwVbKChlBgWmRvskOAj6ITmUdS38PnczYaiFB1XRqGRN2ZTy',
                'x-client-secret: 5fHD2yMz4EuNdxYwVbKChlBgWmRvskOAj6ITmUdS38PnczYaiFB1XRqGRN2ZTyX0sJL7tQpQ9',
                'x-source-code: APPBAWEB',
                'lang: en',
                'appversion: 1.0',
                'Content-Type: application/json'
            );

            $response = $this->makeRequest($url, $data, $header);
            // dd($response);

            if (isset($response['responseCode']) && $response['responseCode'] == '000') {
                //does not exist
                return false;
            } else {
                return $response;
            }
        }
    }

    //non encrypted request
    public function makeRequest($url, $data, $header)
    {

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => $header,
        ));

        $response = json_decode(curl_exec($curl), true);

        curl_close($curl);
        return  $response;
    }


    // Add a remark to a business
    public function addRemark(Request $request, $id)
    {
        $request->validate([
            'remark' => 'required|string|max:500',
        ]);

        BusinessApplication::create([
            'business_id' => $id,
            'admin_id' => auth()->id(), // Assuming admin is logged in
            'remark' => $request->remark,
        ]);


        return redirect()->route('businesses.show', $id)->with('success', 'Remark added successfully.');
    }

    public function sendBorrowerPasswordResetLink(Request $request, $id)
    {
        $business = BusinessApplication::with('borrower.company')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $borrower = $business->borrower;
        if (!$borrower) {
            return back()->with('error', 'No borrower is linked to this business.');
        }

        if (empty($borrower->email)) {
            return back()->with('error', 'Borrower email is missing.');
        }

        $recentReset = PasswordResetToken::where('email', $borrower->email)
            ->where('created_at', '>=', now()->subMinute())
            ->exists();
        if ($recentReset) {
            return back()->with('error', 'Reset link was sent recently. Please wait at least 1 minute before sending again.');
        }

        $token = randomToken();
        PasswordResetToken::where('email', $borrower->email)->delete();
        PasswordResetToken::create([
            'email' => $borrower->email,
            'token' => $token,
        ]);

        $company = $borrower->company ?: Company::find($borrower->company_id);
        $websiteHost = ($company ? \App\Support\WebsiteHost::resolve($company->website) : null)
            ?: \App\Support\WebsiteHost::resolve((string) config('app.url'))
            ?: 'rexmfbank.com';
        $website = $company?->company_name ?: config('app.name');
        $fromEmail = $company && !empty($websiteHost)
            ? 'hello@' . $websiteHost
            : config('mail.from.address', 'hello@rexmfbank.com');

        $view = view('emails.forgotPassword', [
            'user' => trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? '')) ?: 'Customer',
            'token' => $token,
            'company' => $company ?: (object) [
                'company_name' => config('app.name'),
                'website' => $websiteHost,
            ],
        ]);


        tribearcSendMail(config('app.name') . ' - Forgot Password', $view, $borrower->email, $website, $fromEmail);

        return back()->with('success', 'Password reset link sent to borrower email successfully.');
    }

    public function generateKeys(Request $request)
    {
        $secretKey = generateApiKey('secret');
        $publicKey = generateApiKey('public');

        // Optionally store in DB
        $apiKey = ApiKey::create([
            'user_id' => auth()->id(),
            'public_key' => $publicKey,
            'secret_key' => $secretKey,
        ]);

        return response()->json([
            'public_key' => $publicKey,
            'secret_key' => $secretKey,
        ]);
    }

    public function encrypt($plaintext)
    {

        $method = "AES-128-CBC";
        $encryption_key = "n22raoNPcTX4IcPg";

        $iv = "BGo2fBlnwdRuFlso";
        $encrypted_data = base64_encode(openssl_encrypt($plaintext, $method, $encryption_key, OPENSSL_RAW_DATA, $iv)); // openssl_encrypt($data, $cipher, $encryption_key, 0, $iv);

        return $encrypted_data;
    }

    public function decrypt($encrypted_data)
    {
        $key = "SMg30grqgIIYSul3";
        $iv = "cHgowixgkGnXYmgj";

        $method = "AES-128-CBC";
        return openssl_decrypt(base64_decode($encrypted_data), $method, $key, OPENSSL_RAW_DATA, $iv);
    }

    public function savingsIndex($id)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $savings = Savings::with('savings_product')
            ->where('borrower_id', $business->borrower_id)
            ->orderBy('created_at', 'desc')
            ->get();

        $sequences = \App\Models\AccountNumberSequence::where('is_active', true)
            ->where('is_phone_based', false)
            ->orderBy('label')
            ->get();

        $subAccounts = SavingsSubAccount::where('business_id', $business->id)
            ->with('terminal')
            ->orderByDesc('created_at')
            ->get();

        // Derived per-terminal totals — savings_sub_accounts.total_received is no
        // longer maintained (single-ledger model). Keyed by account_number.
        $subAccountTotals = app(\App\Services\SavingsSubAccounts\TerminalLedgerReader::class)
            ->subAccountTotalsByNumber($subAccounts->pluck('account_number'));

        // The single savings row currently acting as this business's parent /
        // provisioning account (business_id + account_type = 'business').
        $businessSavings = Savings::where('business_id', $business->id)
            ->where('account_type', 'business')
            ->first();
        $businessSavingsId = $businessSavings?->id;

        return view('businesses.savings', compact(
            'business', 'savings', 'sequences', 'subAccounts', 'subAccountTotals', 'businessSavings', 'businessSavingsId'
        ));
    }

    public function subAccountsStore(Request $request, $id, \App\Services\SavingsSubAccounts\SavingsSubAccountAdminService $adminService)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $validated = $request->validate([
            'sub_account_name' => 'required|string|max:191',
            'sub_account_label' => 'nullable|string|max:191',
        ]);

        $parent = Savings::where('business_id', $business->id)->where('account_type', 'business')->first();
        if (!$parent) {
            return back()->withErrors(['sub_account_name' => 'Business does not have its own savings account provisioned yet.']);
        }

        $account = $adminService->createUnassignedSubAccount($parent, [
            'account_name' => $validated['sub_account_name'],
            'label' => $validated['sub_account_label'] ?? null,
        ]);

        return redirect()->back()->with('success', "Savings sub-account {$account->account_number} created. Assign it to a terminal on the Reassign Savings page.");
    }

    /**
     * Bind an existing savings row as this business's provisioning / parent
     * account (savings.business_id + savings.account_type = 'business'), so
     * sub-accounts can be created under it and mirrored to it. Imported /
     * migrated business accounts arrive linked to the borrower only.
     * See docs/business-savings-account-linking-plan.md.
     */
    public function linkBusinessSavings(Request $request, $id)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $validated = $request->validate([
            'savings_id'      => 'required|integer',
            'confirm_replace' => 'nullable|boolean',
        ]);

        $blockedTypes = ['placement', 'corporate', 'master', 'pool'];

        try {
            $result = DB::transaction(function () use ($business, $validated, $request, $blockedTypes) {
                $savings = Savings::where('id', $validated['savings_id'])->lockForUpdate()->first();

                if (!$savings) {
                    throw new \RuntimeException('Savings account not found.');
                }
                if ((int) $savings->borrower_id !== (int) $business->borrower_id) {
                    throw new \RuntimeException("Account {$savings->account_number} does not belong to this business's borrower.");
                }
                if ($business->company_id && (int) $savings->company_id !== (int) $business->company_id) {
                    throw new \RuntimeException('Account belongs to a different company.');
                }
                if ($savings->business_id && (int) $savings->business_id !== (int) $business->id) {
                    throw new \RuntimeException("Account {$savings->account_number} is already linked to another business (#{$savings->business_id}).");
                }
                if ($savings->account_type && in_array(strtolower($savings->account_type), $blockedTypes, true)) {
                    throw new \RuntimeException("Account is classified as '{$savings->account_type}' and cannot be used as a business account.");
                }

                $existing = Savings::where('business_id', $business->id)
                    ->where('account_type', 'business')
                    ->lockForUpdate()
                    ->first();

                if ($existing && (int) $existing->id === (int) $savings->id) {
                    return ['status' => 'noop', 'account' => $savings];
                }

                if ($existing) {
                    if (!$request->boolean('confirm_replace')) {
                        throw new \RuntimeException(
                            "Account {$existing->account_number} is already this business's account. "
                            . 'Re-submit with "replace" to switch it to ' . $savings->account_number . '.'
                        );
                    }
                    if (SavingsSubAccount::where('parent_savings_id', $existing->id)->exists()) {
                        throw new \RuntimeException(
                            "Cannot replace: account {$existing->account_number} still has sub-accounts. "
                            . 'Detach them on the Reassign Savings page first.'
                        );
                    }
                    $prevOld = ['account_type' => $existing->account_type, 'business_id' => $existing->business_id];
                    $existing->update(['account_type' => 'individual', 'business_id' => null]);
                    app(\App\Services\AuditLogService::class)->log([
                        'action'       => 'business_savings_unlinked',
                        'category'     => 'savings',
                        'severity'     => 'high',
                        'message'      => "Unlinked savings {$existing->account_number} from business #{$business->id} (replaced)",
                        'subject_type' => Savings::class,
                        'subject_id'   => $existing->id,
                        'meta'         => ['business_id' => $business->id, 'previous' => $prevOld, 'reason' => 'replaced'],
                    ], $request);
                }

                $prev = ['account_type' => $savings->account_type, 'business_id' => $savings->business_id];
                $savings->update(['business_id' => $business->id, 'account_type' => 'business']);

                app(\App\Services\AuditLogService::class)->log([
                    'action'       => 'business_savings_linked',
                    'category'     => 'savings',
                    'severity'     => 'high',
                    'message'      => "Linked savings {$savings->account_number} as the business account for business #{$business->id}",
                    'subject_type' => Savings::class,
                    'subject_id'   => $savings->id,
                    'meta'         => ['business_id' => $business->id, 'previous' => $prev],
                ], $request);

                return ['status' => 'linked', 'account' => $savings];
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['savings_id' => $e->getMessage()]);
        }

        if ($result['status'] === 'noop') {
            return back()->with('success', "Account {$result['account']->account_number} is already this business's account.");
        }

        return back()->with('success', "Account {$result['account']->account_number} is now this business's account. You can create sub-accounts under it.");
    }

    /**
     * Detach the business's provisioning account (back to a plain individual
     * savings row). Blocked while it still has sub-accounts.
     */
    public function unlinkBusinessSavings(Request $request, $id)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $validated = $request->validate(['savings_id' => 'required|integer']);

        $savings = Savings::where('id', $validated['savings_id'])
            ->where('business_id', $business->id)
            ->where('account_type', 'business')
            ->first();

        if (!$savings) {
            return back()->withErrors(['savings_id' => 'That account is not this business\'s linked account.']);
        }
        if (SavingsSubAccount::where('parent_savings_id', $savings->id)->exists()) {
            return back()->withErrors(['savings_id' => 'Detach this account\'s sub-accounts on the Reassign Savings page first.']);
        }

        $prev = ['account_type' => $savings->account_type, 'business_id' => $savings->business_id];
        $savings->update(['account_type' => 'individual', 'business_id' => null]);

        app(\App\Services\AuditLogService::class)->log([
            'action'       => 'business_savings_unlinked',
            'category'     => 'savings',
            'severity'     => 'high',
            'message'      => "Unlinked savings {$savings->account_number} from business #{$business->id}",
            'subject_type' => Savings::class,
            'subject_id'   => $savings->id,
            'meta'         => ['business_id' => $business->id, 'previous' => $prev],
        ], $request);

        return back()->with('success', "Account {$savings->account_number} is no longer this business's account.");
    }

    public function savingsStore(Request $request, $id, SavingsAccountService $savingsAccountService)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $validated = $request->validate([
            'account_name'  => 'required|string|max:50',
            'sequence_slug' => 'nullable|string|exists:account_number_sequences,slug',
        ]);

        $borrower = Borrower::find($business->borrower_id);
        if (!$borrower) {
            return back()->withErrors(['account_name' => 'Borrower not found.']);
        }

        $accountData = [
            'business_id' => $business->id,
            'account_type' => 'business',
            'borrower_id' => $borrower->id,
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'account_name' => $validated['account_name'],
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id ?? 1,
        ];

        $res = $savingsAccountService->createSavingsAccount($accountData, true, $validated['sequence_slug'] ?? null);
        if (!$res['ok']) {
            return back()->withErrors(['account_name' => $res['message'] ?? 'Savings account creation failed.']);
        }

        if (($res['data']['created'] ?? true) !== true) {
            return back()->withErrors(['account_name' => 'Savings account already exists.']);
        }

        return redirect()->back()->with('success', $res['message'] ?? 'Savings account created successfully.');
    }

    public function terminalsIndex($id)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $terminals = Terminal::where('business_id', $business->id)
            ->with('subAccount')
            ->orderBy('serial_no')
            ->get();

        return view('businesses.terminals', compact('business', 'terminals'));
    }

    public function detachSubAccountFromTerminal(Request $request, $id, \App\Services\SavingsSubAccounts\SavingsSubAccountAdminService $adminService)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $validated = $request->validate([
            'sub_account_id' => 'required|integer|exists:savings_sub_accounts,id',
        ]);

        $account = SavingsSubAccount::where('business_id', $business->id)->where('id', $validated['sub_account_id'])->first();
        if (!$account) {
            return back()->withErrors(['sub_account_id' => 'Savings sub-account does not belong to this business.']);
        }

        $adminService->detachFromTerminal($account);

        return redirect()->back()->with('success', "Savings sub-account {$account->account_number} unassigned from its terminal. It can now be assigned to a different terminal.");
    }

    public function reassignSavingsForm($id)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $savings = Savings::where('borrower_id', $business->borrower_id)
            ->orderBy('account_number')
            ->get();
        $terminals = Terminal::where('business_id', $business->id)
            ->orderBy('serial_no')
            ->get();

        $subAccounts = SavingsSubAccount::where('business_id', $business->id)
            ->with('terminal')
            ->orderByDesc('created_at')
            ->get();

        return view('businesses.reassign-savings', compact('business', 'savings', 'terminals', 'subAccounts'));
    }

    public function reassignSavingsStore(Request $request, $id)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $validated = $request->validate([
            'savings_id' => 'required|integer|exists:savings,id',
            'terminal_id' => 'required|integer|exists:terminals,id',
        ]);

        $savings = Savings::where('borrower_id', $business->borrower_id)
            ->where('id', $validated['savings_id'])
            ->first();
        if (!$savings) {
            return back()->withErrors(['savings_id' => 'Savings account does not belong to this business.']);
        }

        $terminal = Terminal::where('business_id', $business->id)
            ->where('id', $validated['terminal_id'])
            ->first();
        if (!$terminal) {
            return back()->withErrors(['terminal_id' => 'Terminal does not belong to this business.']);
        }

        $terminal->savings_id = $savings->id;
        $terminal->business_id = $business->id;
        $terminal->savings_account_number = $savings->account_number;
        $terminal->borrower_id = $business->borrower_id;
        $terminal->save();

        return redirect()->back()->with('success', 'Terminal savings account reassigned successfully.');
    }

    public function reassignSubAccountStore(Request $request, $id, \App\Services\SavingsSubAccounts\SavingsSubAccountAdminService $adminService)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $validated = $request->validate([
            'sub_account_id' => 'required|integer|exists:savings_sub_accounts,id',
            'sub_account_terminal_id' => 'required|integer|exists:terminals,id',
        ]);

        $account = SavingsSubAccount::where('business_id', $business->id)
            ->where('id', $validated['sub_account_id'])
            ->first();
        if (!$account) {
            return back()->withErrors(['sub_account_id' => 'Savings sub-account does not belong to this business.']);
        }

        $terminal = Terminal::where('business_id', $business->id)
            ->where('id', $validated['sub_account_terminal_id'])
            ->first();
        if (!$terminal) {
            return back()->withErrors(['sub_account_terminal_id' => 'Terminal does not belong to this business.']);
        }

        // Friendly pre-check before hitting the service's race-safe guard.
        $conflict = SavingsSubAccount::where('terminal_id', $terminal->id)
            ->where('id', '!=', $account->id)
            ->first();
        if ($conflict) {
            return back()->withErrors(['sub_account_terminal_id' => "This terminal already has savings sub-account {$conflict->account_number} assigned. Unassign it first on the Terminals page."]);
        }

        try {
            $adminService->assignToTerminal($account, $terminal);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['sub_account_terminal_id' => 'This terminal was just assigned a different sub-account. Refresh and try again.']);
        }

        return redirect()->back()->with('success', 'Savings sub-account assigned to terminal.');
    }

    public function transactionsIndex(Request $request, $id)
    {
        $business = BusinessApplication::with('borrower')->find(base64_decode($id));
        if (!$business) {
            return redirect('/businesses')->with('error', 'Business not found.');
        }

        $search = trim($request->input('search', ''));
        $selectedTerminalId = $request->input('terminal_id');
        $terminals = Terminal::where('business_id', $business->id)->orderBy('serial_no')->get();

        if ($selectedTerminalId) {
            $terminal = Terminal::where('business_id', $business->id)->find($selectedTerminalId);
            $savingsIds = $terminal && $terminal->savings_id ? collect([$terminal->savings_id]) : collect();
        } else {
            $savingsIds = Savings::where('borrower_id', $business->borrower_id)
                ->pluck('id')
                ->unique()
                ->filter()
                ->values();
        }

        $query = SavingsTransaction::with(['savings', 'borrower']);
        if ($savingsIds->isNotEmpty()) {
            $query->whereIn('savings_id', $savingsIds);
        } else {
            $query->whereRaw('1 = 0');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', '%' . $search . '%')
                    ->orWhere('transaction_description', 'like', '%' . $search . '%')
                    ->orWhere('transaction_type', 'like', '%' . $search . '%')
                    ->orWhereHas('savings', function ($savingsQuery) use ($search) {
                        $savingsQuery->where('account_number', 'like', '%' . $search . '%')
                            ->orWhere('account_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('borrower', function ($borrowerQuery) use ($search) {
                        $borrowerQuery->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    });
            });
        }

        $transactions = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('businesses.transactions', [
            'business' => $business,
            'transactions' => $transactions,
            'search' => $search,
            'terminals' => $terminals,
            'selectedTerminalId' => $selectedTerminalId,
        ]);
    }
}

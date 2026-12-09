<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Role;
use App\Models\Staff;
use App\Models\StaffBranch;
use App\Models\Permission;
use App\Models\StaffPermission;
use App\Models\User;
use App\Models\Loan;
use App\Models\AuditLog;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use App\Services\MerchantAuditService;

class StaffController extends Controller
{

    function view_staff_account()
    {

        $company = Company::find(auth()->user()->company_id);
        $allstaff = Staff::with(["role", "user"])->where("company_id", auth()->user()->company_id)->latest()->get();
        return view('staff.view_staff_account', ["company" => $company, "allstaff" => $allstaff]);
    }

    function add_staff_account()
    {
        $company = Company::find(auth()->user()->company_id);
        $allstaff = Staff::with(["role", "user"])->where("company_id", $company->id)->get();
        return view('staff.add_staff_account', ["company" => $company, "allstaff" => $allstaff]);
    }

    public function add_staff_account_post(Request $request)
    {



        $this->validate($request, [
            "staff_lastname" => "required",
            "staff_firstname" => "required",
            "staff_payroll_branch_id" => "required",
            'staff_email' => 'required|string|email|unique:users,email',
            'staff_role_id' => 'required|string|exists:roles,id',
            "staff_country" => "required",
            "staff_gender" => "required",
            "access_branches" => "required"
        ]);
        $validated = $request->all();

        // dd($request->all());

        $activeUser = Staff::where("user_id", auth()->id())->first();
        $user = new User();
        // Populate user fields
        $user->first_name = $request->staff_firstname;
        $user->last_name = $request->staff_lastname;
        $user->email = $request->staff_email;
        $password = \Illuminate\Support\Str::random(8);
        $user->password = Hash::make($password);
        $token = randomToken(10);
        $user->verification_token = $token;
        $user->user_id = auth()->id(); //the creator of this staff

        $myuser = auth()->user();
        $user->branch_id = $request->access_branches ?? auth()->user()->branch_id;
        $user->company_id = auth()->user()->company_id;

        $user->save();

        $staff = Staff::create([
            "role_id" => $request->staff_role_id,
            "payroll_branch_id" => $request->staff_payroll_branch_id,
            "first_name" => $request->staff_firstname,
            "last_name" => $request->staff_lastname,
            "email" => $request->staff_email,
            "gender" => $request->staff_gender,
            "country" => $request->staff_country,
            "mobile" => $request->staff_mobile,
            "dob" => $request->staff_dob,
            "address" => $request->staff_address,
            "picture" => $request->profile_image,
            "city" => $request->staff_city,
            "province" => $request->staff_province,
            "zipcode" => $request->staff_zipcode,
            "phone" => $request->staff_office_phone,
            "skype" => $request->staff_skype,
            "timezone" => $request->timezone,
            "branch_id" => $request->access_branches ?? auth()->user()->branch_id,
            "company_id" => auth()->user()->company_id,
            "user_id" => $user->id
        ]);
        if (isset($validated["access_branches"])) {
            $this->createStaffBranch($validated["access_branches"], $staff->id);
        }
        if (isset($validated["loan_view_all_loans_default_status_ids"])) {
            $this->createPermission($validated["loan_view_all_loans_default_status_ids"], $staff->id);
        }

        if (isset($validated["loan_view_all_repayments_default_status_ids"])) {
            $this->createPermission($validated["loan_view_all_repayments_default_status_ids"], $staff->id);
        }

        if (isset($validated["view_all_savings_accounts_default_status_ids"])) {
            $this->createPermission($validated["view_all_savings_accounts_default_status_ids"], $staff->id);
        }

        if (isset($validated["view_all_savings_transactions_default_status_ids"])) {
            $this->createPermission($validated["view_all_savings_transactions_default_status_ids"], $staff->id);
        }
        $this->resetStaffPassword($staff, $token, $password, "new");
        return redirect("/staff/view_staff_account")->with("success", "Staff created");
    }

    public function downloadImportTemplate()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="staff_import_template.csv"',
        ];

        $columns = ['first_name', 'last_name', 'email', 'role', 'gender', 'mobile', 'country'];

        $callback = function () use ($columns) {
            $fh = fopen('php://output', 'w');
            fputcsv($fh, $columns);
            // Example row
            fputcsv($fh, ['John', 'Doe', 'john.doe@example.com', 'Admin', 'Male', '08012345678', 'Nigeria']);
            fclose($fh);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importStaff(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $companyId = auth()->user()->company_id;
        $defaultBranchId = auth()->user()->branch_id;
        $defaultPassword = 'Welcome@123';

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        // Read and normalise header row
        $rawHeaders = fgetcsv($handle);
        $headers = array_map(fn($h) => strtolower(trim($h)), $rawHeaders ?? []);

        $created = 0;
        $skipped = [];
        $rowNum  = 1;

        // Pre-load roles for this company keyed by lowercase name
        $roles = Role::where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->get()
            ->keyBy(fn($r) => strtolower(trim($r->role_name)));

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;

            if (count($row) < count($headers)) {
                $skipped[] = "Row {$rowNum}: not enough columns.";
                continue;
            }

            $data = array_combine($headers, array_map('trim', $row));

            $firstName = $data['first_name'] ?? '';
            $lastName  = $data['last_name']  ?? '';
            $email     = strtolower($data['email'] ?? '');
            $roleName  = strtolower($data['role'] ?? '');

            if (!$firstName || !$lastName || !$email || !$roleName) {
                $skipped[] = "Row {$rowNum} ({$email}): first_name, last_name, email and role are required.";
                continue;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped[] = "Row {$rowNum} ({$email}): invalid email address.";
                continue;
            }

            if (User::where('email', $email)->exists()) {
                $skipped[] = "Row {$rowNum} ({$email}): email already exists.";
                continue;
            }

            if (!isset($roles[$roleName])) {
                $skipped[] = "Row {$rowNum} ({$email}): role \"{$data['role']}\" not found for this company.";
                continue;
            }

            $role   = $roles[$roleName];
            $gender  = $data['gender']  ?? 'Male';
            $mobile  = $data['mobile']  ?? null;
            $country = $data['country'] ?? 'Nigeria';

            $user = new User();
            $user->first_name         = $firstName;
            $user->last_name          = $lastName;
            $user->email              = $email;
            $user->password           = Hash::make($defaultPassword);
            $user->verification_token = randomToken(10);
            $user->user_id            = auth()->id();
            $user->branch_id          = $defaultBranchId;
            $user->company_id         = $companyId;
            $user->status             = 'active';
            $user->save();

            $staff = Staff::create([
                'role_id'          => $role->id,
                'payroll_branch_id'=> $defaultBranchId,
                'first_name'       => $firstName,
                'last_name'        => $lastName,
                'email'            => $email,
                'gender'           => $gender,
                'country'          => $country,
                'mobile'           => $mobile,
                'branch_id'        => $defaultBranchId,
                'company_id'       => $companyId,
                'user_id'          => $user->id,
            ]);

            StaffBranch::create([
                'staff_id'  => $staff->id,
                'branch_id' => $defaultBranchId,
            ]);

            $created++;
        }

        fclose($handle);

        $message = "{$created} staff imported successfully with default password: {$defaultPassword}";
        if (!empty($skipped)) {
            $message .= ' | Skipped: ' . implode('; ', $skipped);
        }

        return redirect('/staff/view_staff_account')->with('success', $message);
    }

    public function editStaff($id)
    {
        $company = Company::where("id", auth()->user()->company_id)->first();
        $allstaff = Staff::with(["role", "user"])->where("company_id", $company->id)->get();
        $staff = Staff::where("id", $id)->firstOrFail();
        return view('staff.add_staff_account', ["company" => $company, "allstaff" => $allstaff, "staff" => $staff]);
    }

    public function update(Request $request, $id)
    {
        $this->validate($request, [
            "staff_lastname" => "required",
            "staff_firstname" => "required",
            "staff_payroll_branch_id" => "required",
            // 'staff_email' => 'required|string|email|unique:users,email',
            'staff_role_id' => 'required|string|exists:roles,id',
            "staff_country" => "required",
            "staff_gender" => "required",
            "access_branches" => "required"
        ]);
        $validated = $request->all();

        $staff = Staff::where("id", $id)->firstOrFail();
        $user = User::where("id", $staff->user_id)->firstOrFail();

        // Populate user fields
        $user->first_name = $request->staff_firstname;
        $user->last_name = $request->staff_lastname;
        // $user->email = $request->staff_email;
        // $user->password = Hash::make($request->staff_firstname);
        // $token = randomToken(10);
        // $user->verification_token = $token;
        $user->save();
        // dd($validated["access_branches"]);
        $staff->update([
            "role_id" => $request->staff_role_id ? $request->staff_role_id : $staff->role_id,
            "payroll_branch_id" => $request->staff_payroll_branch_id ? $request->staff_payroll_branch_id : $staff->payroll_branch_id,
            "first_name" => $request->staff_firstname,
            "last_name" => $request->staff_lastname,
            "gender" => $request->staff_gender ? $request->staff_gender : $staff->gender,
            "country" => $request->staff_country ? $request->staff_country : $staff->country,
            "mobile" => $request->staff_mobile ? $request->staff_mobile : $staff->mobile,
            "dob" => $request->staff_dob ? $request->staff_dob : $staff->dob,
            "address" => $request->staff_address ? $request->staff_address : $staff->address,
            "picture" => $request->profile_image ? $request->profile_image : $staff->picture,
            "city" => $request->staff_city ? $request->staff_city : $staff->city,
            "province" => $request->staff_province ? $request->staff_province : $staff->province,
            "zipcode" => $request->staff_zipcode ? $request->staff_zipcode : $staff->zipcode,
            "phone" => $request->staff_office_phone ? $request->staff_office_phone : $staff->phone,
            "skype" => $request->staff_skype ? $request->staff_skype : $staff->skype,
            "timezone" => $request->timezone ? $request->timezone : $staff->timezone,
        ]);
        if (isset($validated["access_branches"])) {
            StaffBranch::where("staff_id", $staff->id)->delete();
            $this->createStaffBranch($validated["access_branches"], $staff->id);
        }
        if (isset($validated["loan_view_all_loans_default_status_ids"])) {
            $this->clearPermission($validated["loan_view_all_loans_default_status_ids"], $staff->id);
            $this->createPermission($validated["loan_view_all_loans_default_status_ids"], $staff->id);
        }

        if (isset($validated["loan_view_all_repayments_default_status_ids"])) {
            $this->clearPermission($validated["loan_view_all_repayments_default_status_ids"], $staff->id);
            $this->createPermission($validated["loan_view_all_repayments_default_status_ids"], $staff->id);
        }

        if (isset($validated["view_all_savings_accounts_default_status_ids"])) {
            $this->clearPermission($validated["view_all_savings_accounts_default_status_ids"], $staff->id);
            $this->createPermission($validated["view_all_savings_accounts_default_status_ids"], $staff->id);
        }

        if (isset($validated["view_all_savings_transactions_default_status_ids"])) {
            $this->clearPermission($validated["view_all_savings_transactions_default_status_ids"], $staff->id);
            $this->createPermission($validated["view_all_savings_transactions_default_status_ids"], $staff->id);
        }

        return redirect("/staff/view_staff_account")->with("success", "Staff update");
    }

    public function add_staff_role_account(Request $request, $edit = null, $role_id = null)
    {

        if ($request->isMethod('post')) {
            $request->validate([
                'staff_role_name' => 'required|string|max:255',
            ]);

            if (isset($request->role_id)) {
                $role = Role::where('id', $request->role_id)->first();
                $role->update([
                    'role_name' => $request->input('staff_role_name'),
                    'updated_at' => now(),
                ]);
                return redirect('/admin/view_staff_roles_account')->with('success', 'Role Updated!');
            }

            // Insert new role into roles table
            $role = new Role;
            $role->insert([
                'role_name' => $request->input('staff_role_name'),
                'permissions' => 'all',
                'branch_id' => auth()->user()->branch_id,
                'company_id' => auth()->user()->company_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Redirect to the roles listing page
            return redirect('/admin/view_staff_roles_account')->with('success', 'Role Added!');
        }

        if ($edit == 1 && $role_id != null) {
            $role = Role::where('id', $role_id)->first();
            return view('staff.add_staff_role_account', compact('role'));
        }

        return view('staff.add_staff_role_account');
    }

    public function reset_password($id)
    {
        $staff = Staff::where("id", $id)->firstOrFail();
        $user = User::where("id", $staff->user_id)->first();
        $password = \Illuminate\Support\Str::random(8);
        $user->password = Hash::make($password);
        $token = randomToken(10);
        $user->verification_token = $token;
        $user->save();
        $this->resetStaffPassword($staff, $token, $password, "reset");

        // Email delivery depends on a queue worker that isn't reliably running in
        // every environment, so show the password here too — the admin doing the
        // reset can hand it to the staff member even if the email never arrives.
        return back()->with("success", "Password reset. New password: " . $password)
            ->with("new_password", $password);
    }

    public function delete_staff($id)
    {
        $staff = Staff::where("id", $id)->first();
        User::where("id", $staff->id)->delete();
        $staff->delete();
        return back()->with("success", "Account deleted successfully");
    }

    public function resetStaffPassword($staff, $token, $password, $type = "new")
    {
        // $staff = Staff::find($id);

        // dd($staff);

        if ($type == "new") {
            $view = view("emails.staff_added_mail", [
                "token" => $token,
                "name" => $staff->first_name,
                "email" => $staff->email,
                "role" => Role::where("id", $staff->role_id)->first()->role_name,
                "company" => Company::where("id", $staff->company_id)->first()->company_name,
                "password" => $password
            ]);
            tribearcSendMail("Welcome to " . config('app.name'), $view, $staff->email);
        } else {
            $view = view("emails.staff_password_reset", [
                "name" => $staff->first_name,
                "role" => Role::where("id", $staff->role_id)->first()->role_name,
                "token" => $token,
                "company" => Company::where("id", $staff->company_id)->first()->company_name,
                "password" => $password
            ]);
            tribearcSendMail(config('app.name') . " Password Reset by Admin", $view, $staff->email);
        }

        return true;
    }


    public function clearPermission($permissions, $staff)
    {
        StaffPermission::whereIn("permission", $permissions)->where("staff_id", $staff)->delete();
    }

    public function createPermission($permissions, $staff)
    {
        foreach ($permissions as $key => $value) {
            StaffPermission::create([
                "staff_id" => $staff,
                "permission" => $value
            ]);
        }
    }

    public function createStaffBranch($branches, $staff)
    {
        // foreach ($branches as $key => $value) {
        StaffBranch::create([
            "staff_id" => $staff,
            "branch_id" => $branches
        ]);
        // }
    }

    function view_staff_roles_account()
    {
        $roles = Role::all();

        return view('staff.view_staff_roles_account', compact('roles'));
    }

    function staff_email_notifications()
    {

        return view('staff.staff_email_notifications');
    }

    function view_audit_management()
    {
        $companyId = auth()->user()->company_id;
        $staff = Staff::where('company_id', $companyId)->orderBy('first_name')->get();
        $branches = Branch::where('home_branch_id', $companyId)->orderBy('branch_name')->get();

        return view('staff.view_audit_management', compact('staff', 'branches'));
    }

    public function process_audit_management(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = AuditLog::query()
            ->with(['user', 'borrower', 'branch'])
            ->where('company_id', $companyId)
            ->where('created_at', '>=', now()->subMonths(3));

        $staffIds = $request->input('staff_id', []);
        if (is_array($staffIds) && !empty($staffIds) && !in_array('0', array_map('strval', $staffIds), true)) {
            $userIds = Staff::whereIn('id', $staffIds)->pluck('user_id')->filter()->all();
            $query->whereIn('user_id', $userIds);
        }

        $categories = $request->input('category', []);
        if (is_array($categories) && !empty($categories) && !in_array('0', array_map('strval', $categories), true)) {
            $query->whereIn('category', $categories);
        }

        $actions = $request->input('action_type', []);
        if (is_array($actions) && !empty($actions) && !in_array('0', array_map('strval', $actions), true)) {
            $query->whereIn('action', $actions);
        }

        // Severity filter — default to critical+high when not explicitly set
        $severities = $request->input('severity', []);
        $validSeverities = ['critical', 'high', 'medium', 'low'];
        $severities = array_values(array_intersect((array) $severities, $validSeverities));
        if (empty($severities)) {
            // Record-change rows are 'medium'; asking for a category means "show me everything in it".
            $severities = ! empty(array_filter((array) $categories, fn ($c) => (string) $c !== '0'))
                ? $validSeverities
                : ['critical', 'high'];
        }
        $query->whereIn('severity', $severities);

        $branches = $request->input('branches_select', []);
        if (is_array($branches) && !empty($branches)) {
            $query->whereIn('branch_id', $branches);
        }

        $fromDate = $request->input('trans_search_from_date');
        $fromTime = $request->input('trans_search_from_time');
        $toDate = $request->input('trans_search_to_date');
        $toTime = $request->input('trans_search_to_time');

        if ($fromDate) {
            $from = $this->parseAuditDateTime($fromDate, $fromTime ?: '12:00 AM');
            if ($from) {
                $query->where('created_at', '>=', $from);
            }
        }

        if ($toDate) {
            $to = $this->parseAuditDateTime($toDate, $toTime ?: '11:59 PM');
            if ($to) {
                $query->where('created_at', '<=', $to);
            }
        }

        if (!empty($request->search['value'])) {
            $searchValue = trim($request->search['value']);
            $query->where(function ($sub) use ($searchValue) {
                $sub->where('message', 'like', '%' . $searchValue . '%')
                    ->orWhere('category', 'like', '%' . $searchValue . '%')
                    ->orWhere('action', 'like', '%' . $searchValue . '%')
                    ->orWhere('ip_address', 'like', '%' . $searchValue . '%')
                    ->orWhere('url', 'like', '%' . $searchValue . '%');
            });
        }

        $start = (int) $request->get('start', 0);
        $length = (int) $request->get('length', 20);

        $logs = $query->orderBy('created_at', 'desc')
            ->paginate($length, ['*'], 'page', ($start / $length) + 1);

        $data = [];
        foreach ($logs as $log) {
            $branchName = $log->branch?->branch_name ?: 'N/A';
            $staffName = '';
            if ($log->user_type === 'borrower') {
                $staffName = trim(($log->borrower?->first_name ?? '') . ' ' . ($log->borrower?->last_name ?? ''));
                if ($staffName !== '') {
                    $staffName = 'Borrower: ' . $staffName;
                } else {
                    $staffName = 'Borrower';
                }
            } else {
                $staffName = trim(($log->user?->first_name ?? '') . ' ' . ($log->user?->last_name ?? ''));
            }
            if ($staffName === '') {
                $staffName = $log->meta['performed_by']['name'] ?? $log->user?->email ?? 'System';
            }

            $category = $log->category ? ucwords(str_replace('_', ' ', $log->category)) : 'System';
            $action = ucwords(str_replace('_', ' ', $log->action));
            $message = $log->message ?? '';
            $viewButton = '';

            if ($log->action === 'delete' || $log->category === MerchantAuditService::CATEGORY
                || ($log->meta && (array_key_exists('deleted_data', $log->meta) || array_key_exists('changes', $log->meta)))) {
                $viewButton = "<button type=\"button\" class=\"btn btn-xs btn-info\" data-target-id=\"{$log->id}\" data-toggle=\"modal\" data-target=\"#myModal\">View</button>";
            }

            $severityColour = match ($log->severity ?? 'medium') {
                'critical' => 'danger',
                'high'     => 'warning',
                'medium'   => 'info',
                default    => 'default',
            };
            $severityBadge = '<span class="label label-' . $severityColour . '">'
                . ucfirst($log->severity ?? 'medium') . '</span>';

            $data[] = [
                optional($log->created_at)->format('d/m/Y h:i A'),
                $branchName,
                $staffName,
                $category,
                $message,
                $action,
                $log->ip_address ?? '',
                $severityBadge,
                $viewButton,
            ];
        }

        return response()->json([
            'draw' => $request->draw ?? 1,
            'recordsTotal' => $logs->total(),
            'recordsFiltered' => $logs->total(),
            'data' => $data,
        ]);
    }

    public function get_deleted_record(Request $request)
    {
        $log = AuditLog::where('id', $request->get('id'))
            ->where('company_id', auth()->user()->company_id)
            ->first();

        $deletedData = null;
        if ($log && is_array($log->meta ?? null) && array_key_exists('deleted_data', $log->meta)) {
            $deletedData = $log->meta['deleted_data'];
        }

        if ($log && $deletedData === null && is_array($log->meta ?? null) && isset($log->meta['changes'])) {
            $deletedData = $log->meta['changes'];
        }

        if ($log && $deletedData === null && $log->meta) {
            $deletedData = $log->meta;
        }

        return response()->json([
            'deleted_data' => $deletedData ? '<pre>' . e(json_encode($deletedData, JSON_PRETTY_PRINT)) . '</pre>' : 'No deleted payload recorded.',
        ]);
    }

    private function parseAuditDateTime(string $date, string $time): ?Carbon
    {
        try {
            return Carbon::createFromFormat('d/m/Y h:i A', trim($date) . ' ' . trim($time));
        } catch (\Exception $ex) {
            return null;
        }
    }

    function edit_staff_role_permissions_account(Request $request, $role_id)
    {


        // if (!auth()->user()->staff->hasPermission('View Loans')) {
        //       return redirect('/')->with('error','Permission Denied!');
        // }

        if ($request->isMethod('post')) {
            $request->validate([
                'staff_role_permissions_menu' => 'array',
            ]);

            if ($request->edit_role_permissions == 1 && $role_id != null) {
                //    dd($request->staff_role_permissions_menu, $request->all());

                $role = Role::findOrFail($role_id);

                $permissionIds = array_map('intval', $request->input('staff_role_permissions_menu', []));

                // Replace existing permissions with submitted selections.
                $role->permissions()->sync($permissionIds);

                return redirect('/admin/view_staff_roles_account')->with('success', 'Role Permissions Updated!');
            }
        }


        $role = Role::find($role_id);

        // Reconcile the catalog against what's actually gated in routes/web.php
        // before listing it, so this page can never drift out of sync with the
        // real permission checks or with other environments — no seeder needed.
        app(\App\Services\PermissionCatalogService::class)->reconcile();

        // Fetch all permissions grouped by module/name
        $permissions = Permission::orderBy('name')->orderBy('description')->get();

        // Group permissions by module (name field)
        $groupedPermissions = $permissions->groupBy('name')->map(function ($group) {
            return $group->sortBy('description');
        })->sortKeys();

        // Fetch only permissions assigned to the role
        $assignedPermissionIds = $role->permissions()->pluck('permissions.id')->toArray();

        $roleName = $role->role_name ?? 'Role';

        // Starter templates (see App\Support\PermissionBlocks) resolved to permission
        // IDs, so the view can offer "Apply Starter Template" as a one-click block
        // select instead of ticking every permission by hand. Keyed by role name so
        // the current role's own archetype template is pre-selected in the dropdown.
        $slugToId = $permissions->pluck('id', 'value');
        $starterTemplates = collect(\App\Support\PermissionBlocks::all())
            ->map(function ($slugs) use ($slugToId) {
                return collect($slugs)->map(fn ($slug) => $slugToId->get($slug))->filter()->values();
            });

        return view('staff.edit_staff_role_permissions_account', compact(
            'role_id', 'roleName', 'groupedPermissions', 'assignedPermissionIds', 'starterTemplates'
        ));
    }
}

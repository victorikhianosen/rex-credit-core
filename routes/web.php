<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BorrowerController;
use App\Http\Controllers\BorrowerDuplicatePhoneController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CalenderController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FilesController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\RepaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\GuarantorController;
use App\Http\Controllers\LoanOfficerController;
use App\Http\Controllers\LoanCollateralController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\DownloadsController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BillingController;
use App\Models\Savings;
use App\Services\ChartOfAccountService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDFPDF;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\ActionGlMappingController;
use App\Http\Controllers\SystemParamController;
use App\Http\Controllers\API\V1\DirectDebitController;
use App\Http\Controllers\BillRoutingController;
use App\Http\Controllers\BillsController;
use App\Http\Controllers\NgxGlMappingController;
use App\Http\Controllers\OfferSubscriptionController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\PushNotificationController;
use App\Http\Controllers\FixedDepositController;
use App\Http\Controllers\PlacementController;
use App\Http\Controllers\WhatsAppAdminController;
use App\Http\Controllers\InAppBotAdminController;
use App\Http\Controllers\BotFaqAdminController;
use App\Http\Controllers\BotDebugController;
use App\Http\Controllers\AdminSecurityQuestionController;
use App\Http\Controllers\TreasuryBillController;
use App\Http\Controllers\AdminContentController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\Admin\DbExplorerController;
use App\Http\Controllers\Admin\ApiTesterController;
use App\Http\Controllers\FixedAssetController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CreditRuleController;
use App\Http\Controllers\PaymentGatewayController;
use App\Http\Controllers\StorageMigrationController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TargetSavingsController;
use App\Http\Controllers\TerminalController;
use App\Http\Controllers\ScheduleAnomalyController;
use App\Http\Controllers\PublicLoanController;
use App\Http\Controllers\RexcreditFormController;
use Illuminate\Support\Facades\Hash;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// NIP name-enquiry / inward-transfer endpoints (/nameenquiry, /ft/dc) removed —
// these are owned by the rexmobileapp backend. Do not re-add here.

Route::match(['get', 'post'], '/loan-applications-business', [UserController::class, 'apply_rexcredit']);

// Stand-in for /log-viewer while that route is blocked at the hosting level. Deliberately
// unauthenticated to match log-viewer's current config('log-viewer.require_auth_in_production').
Route::get('/my-logs', [\App\Http\Controllers\MyLogsController::class, 'show'])->name('my-logs');

// One-click fix for "no GL mapping anywhere for this company" on the BaaS inbound-credit path.
Route::get('/fix-gl-mapping', [\App\Http\Controllers\FixGlMappingController::class, 'run']);

// One-click fix for "This loan is not open for applications yet" (missing/inactive loan_form_schemas rows).
Route::get('/run-loanform', [\App\Http\Controllers\FixLoanFormController::class, 'run']);

// One-click fix for the same error when it's actually a missing LoanProduct for the company.
Route::get('/run-loanproduct', [\App\Http\Controllers\FixLoanProductController::class, 'run']);

// Look up a customer/business by account number, phone, email or name, unscoped, to find
// which company_id/branch_id they actually belong to when they're missing from a staff list.
Route::get('/find-customer', [\App\Http\Controllers\FindCustomerController::class, 'run']);

// Full unscoped listing of every borrower/business/staff user with their company_id/branch_id,
// optionally filtered by ?company_id= or ?branch_id=, to spot scope mismatches at a glance.
Route::get('/check-branches', [\App\Http\Controllers\CheckBranchesController::class, 'run']);

// Moves every borrower/savings/business/loan/staff row from one company_id to another, across
// every table that carries its own company_id column. Previews by default; add &apply=1 to commit.
Route::get('/fix-company-id', [\App\Http\Controllers\FixCompanyIdController::class, 'run']);

// ── Public loan application pages (no auth required) ──────────────────────
// Applicants prove they own their email first; the forms are then filed under it.
Route::get('/loans/verify',         [PublicLoanController::class, 'verifyForm'])->name('loans.verify');
Route::post('/loans/verify/send',   [PublicLoanController::class, 'sendOtp'])->middleware('throttle:5,1')->name('loans.verify.send');
Route::post('/loans/verify/confirm', [PublicLoanController::class, 'confirmOtp'])->middleware('throttle:10,1')->name('loans.verify.confirm');
Route::post('/loans/check-contact', [PublicLoanController::class, 'checkContact'])->middleware('throttle:quick-form-check')->name('loans.check-contact');
Route::get('/loans/track',          [PublicLoanController::class, 'track'])->name('loans.track');
Route::post('/loans/track',         [PublicLoanController::class, 'trackLookup'])->middleware('throttle:20,1');

Route::get('/loans/public-sector',  [PublicLoanController::class, 'publicSector'])->name('loans.public-sector');
Route::post('/loans/public-sector', [PublicLoanController::class, 'submitPublicSector'])->middleware('throttle:10,1');
Route::get('/loans/corporate',      [PublicLoanController::class, 'corporate'])->name('loans.corporate');
Route::post('/loans/corporate',     [PublicLoanController::class, 'submitCorporate'])->middleware('throttle:10,1');
Route::get('/loans/personal',       [PublicLoanController::class, 'personal'])->name('loans.personal');
Route::post('/loans/personal',      [PublicLoanController::class, 'submitPersonal'])->middleware('throttle:10,1');
Route::get('/loans/top-up',         [PublicLoanController::class, 'topUp'])->name('loans.top-up');
Route::post('/loans/top-up',        [PublicLoanController::class, 'submitTopUp'])->middleware('throttle:10,1');
Route::get('/loans/success',        [PublicLoanController::class, 'success'])->name('loans.success');

// ── Public website (no auth required) ─────────────────────────────────────
// The website is the front door; staff sign in at /login and work from /home.
Route::get('/', function () {
    if (\Illuminate\Support\Facades\Auth::guard('portal')->check()) {
        return redirect()->route('portal.dashboard');
    }
    // return 'Hello Rexcredit';
    return view('site.home');
})->name('site.home');
Route::view('/credit', 'site.credit')->name('site.credit');
Route::prefix('rexcredit')->group(function () {
    Route::view('/business', 'site.rexcredit.business');
    Route::view('/personal', 'site.rexcredit.personal');

    // Personal loan — split into server-side steps; step six submits by AJAX and reads JSON back.
    Route::get('/personal-loan', [RexcreditFormController::class, 'showPersonal'])->name('personal-loan.show');
    Route::get('/personal-loan/success', fn () => session('application') ? view('site.loans.personal.success', ['application' => session('application'), 'step' => 6]) : redirect()->route('personal-loan.show'))->name('personal-loan.success');
    Route::get('/personal-loan/{step}', [RexcreditFormController::class, 'showPersonalStep'])->where('step', 'step-(one|two|three|four|five|six)')->name('personal-loan.step');
    Route::post('/personal-loan/{step}', [RexcreditFormController::class, 'savePersonalStep'])->where('step', 'step-(one|two|three|four|five)')->name('personal-loan.step.save');
    Route::post('/personal-loan', [RexcreditFormController::class, 'storePersonal'])->middleware('throttle:website-loan-form')->name('personal-loan.store');
    Route::get('/public-loan', [RexcreditFormController::class, 'showPublic'])->name('public-loan.show');
    Route::get('/public-loan/success', fn () => session('application') ? view('site.loans.public.success', ['application' => session('application'), 'step' => 5]) : redirect()->route('public-loan.show'))->name('public-loan.success');
    Route::get('/public-loan/{step}', [RexcreditFormController::class, 'showPublicStep'])->where('step', 'step-(one|two|three|four|five)')->name('public-loan.step');
    Route::post('/public-loan/{step}', [RexcreditFormController::class, 'savePublicStep'])->where('step', 'step-(one|two|three|four)')->name('public-loan.step.save');
    Route::post('/public-loan', [RexcreditFormController::class, 'storePublic'])->middleware('throttle:website-loan-form')->name('public-loan.store');
    Route::get('/corporate-loan', [RexcreditFormController::class, 'showCorporate'])->name('corporate-loan.show');
    Route::post('/corporate-loan', [RexcreditFormController::class, 'storeCorporate'])->middleware('throttle:website-loan-form')->name('corporate-loan.store');
});


Route::match(['get', 'post'], '/business', [UserController::class, 'step1']);

Route::match(['get', 'post'], '/wizard/step1', [UserController::class, 'step1'])->name('wizard.step1');
Route::match(['get', 'post'], '/wizard/step1/{id}', [UserController::class, 'step1']);

Route::match(['get', 'post'], '/wizard/step2', [UserController::class, 'step2'])->name('wizard.step2');
Route::match(['get', 'post'], '/wizard/step2/{id}', [UserController::class, 'step2']);
Route::match(['get', 'post'], '/wizard/step3', [UserController::class, 'step3'])->name('wizard.step3');
Route::match(['get', 'post'], '/wizard/step3/{id}', [UserController::class, 'step3']);
Route::match(['get', 'post'], '/wizard/step4', [UserController::class, 'submitFinalApplication']);
Route::match(['get', 'post'], '/wizard/step4/{id}', [UserController::class, 'submitFinalApplication']);
Route::match(['get', 'post'], '/wizard/submit', [UserController::class, 'submitFinalApplication']);


Route::post('/webhooks/paystack', [RepaymentController::class, 'paystackWebhook']);
Route::match(['get', 'post'], '/webhooks/facebook', [RepaymentController::class, 'facebookWebhook']);
Route::post('/webhooks/nibss-inflow', [SystemController::class, 'nibssInflow']);
Route::get('/card/callback', [DirectDebitController::class, 'verifyCardMandate']);
Route::get('/direct-debit/callback', [DirectDebitController::class, 'callback']);


// Cron job routes

Route::get('/merchant', [CronController::class, 'merchant']);
Route::get('/pay', [CronController::class, 'pay_view']);
Route::post('/pay', [CronController::class, 'pay_merchant']);

Route::get('/splash', function () {
    return view('cash.splash');
});
Route::get('/dashboard', [CronController::class, 'dashboard']);
// /signin route removed — use /login


Route::match(['get', 'post'], '/signup', [CronController::class, 'signup']);

Route::get('/onboard', [CronController::class, 'onboard']);
Route::match(['get', 'post'], '/register-user', [CronController::class, 'liveness_check']);
Route::match(['get', 'post'], '/create-acount', [CronController::class, 'registerUser']);
Route::post('/verify-otp', [CronController::class, 'verifyOTP']);
Route::post('/send-otp', [CronController::class, 'sendOTP']);

/////////////////////////////////////////////////////////////////////////////

// run daily
Route::get('/cron/process-interest', [CronController::class, 'processInterest']);
// run at interval, monthly or annually
Route::get('/cron/post-interest', [CronController::class, 'postInterest']);

// Route::get('/migrate', function () {
//     $migrate = Artisan::call('migrate', array());
//     return response($migrate);
// })->name('login');

Route::get('/login', function () {
    return view('login');
})->name('login');

Route::post('/login', [UserController::class, 'login']);
// Route::get('/hash-password', function () {
//     return Hash::make('123456');
// });

Route::get('/register', [UserController::class, 'registerUser']);
Route::get('/verify', [UserController::class, 'verify']);


Route::get('/countries', [UserController::class, 'getCountries']);
Route::get('/states/{country_id}', [UserController::class, 'getStates']);
Route::get('/lgas/{state}', [BorrowerController::class, 'getLgas']);

Route::get('/forgot_password', [UserController::class, 'forgotPassword']);
Route::post('/reset-password', [UserController::class, 'resetPasswordToken']);
Route::get('/reset-password', [UserController::class, 'resetPassword']);

// Cron endpoint for daily DB backup (protect with BACKUP_CRON_TOKEN)
Route::get('/cron/daily-db-backup', [SystemController::class, 'runDailyDbBackup']);
Route::post('/forgot_password', [UserController::class, 'submitForgotPassword']);
Route::get('/read/{type}', [UserController::class, 'read']);


Route::post('/register', [UserController::class, 'registerUser']);
Route::get('/generate-capcha', [UserController::class, 'generateCapcha']);
Route::post('/upload-file', [FilesController::class, 'store']);
Route::post('/upload-files', [FilesController::class, 'upload']);
Route::get('/uploads/{file}', [FilesController::class, 'download'])->where('file', '[A-Za-z0-9._-]+')->middleware('auth')->name('uploads.show');
Route::post('/upload-file/delete', [FilesController::class, 'destroy'])
    ->middleware(['auth', 'permission:files_delete']);


Route::post('/run-eod', function (Request $request) {
    Artisan::call('loans:accrue-interest'); // Adjust the command name accordingly
    return response()->json(['message' => 'EOD process started successfully']);
})->middleware(['auth', 'permission:system_configuration_manage'])->name('run.eod');


Route::get('/logout', [UserController::class, 'logout']);

// Two-Factor Authentication (accessible while authenticated but before 2FA verified)
Route::middleware('auth')->group(function () {
    Route::get('/2fa/setup',  [TwoFactorController::class, 'showSetup'])->name('2fa.setup');
    Route::post('/2fa/setup', [TwoFactorController::class, 'confirmSetup'])->name('2fa.setup.confirm');
    Route::get('/2fa/verify', [TwoFactorController::class, 'showVerify'])->name('2fa.verify');
    Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])->name('2fa.verify.submit');
    Route::post('/staff/{staffUserId}/reset-2fa', [TwoFactorController::class, 'resetStaffTotp'])->name('staff.reset_2fa')
        ->middleware('permission:staff_reset_password');
});

Route::group(
    [
        'middleware' => [
            'auth'
        ],
    ],
    function () {
        Route::get('/first_time', [UserController::class, 'first_time']);
        Route::post('/first_time', [UserController::class, 'first_time']);
    }
);

Route::prefix("country")->group(function () {
    Route::get('{code}', [CountryController::class, 'getStates']);
});

Route::group(
    [
        'middleware' => [
            'auth',
            'profile',
            'set.channel:admin',
        ],
    ],
    function () {
        Route::get('/home', [HomeController::class, 'home_branch'])->name('staff.home');
        Route::post('/home', [HomeController::class, 'home_branch']);
        Route::post('/helpdesk_login', function () {
            return redirect()->back();
        });


        Route::prefix('admin')->group(function () {
            Route::resource('payment-gateways', PaymentGatewayController::class)
                ->middleware('permission:account_settings_edit_company_info');
        });

        //close business and open business
        Route::get('/admin/branch_status/{branch_id}/{status}', [UserController::class, 'branch_status'])
            ->middleware('permission:branches_edit');
        Route::match(['get', 'post'], '/admin/opening_balances', [UserController::class, 'opening_balances'])
            ->middleware('permission:account_settings_edit_company_info');


        Route::post('/loan-applications', [UserController::class, 'loan_applications']);
        Route::post('/loan-applications/{id}', [UserController::class, 'loan_applications']);
        Route::post('/credit-loan-applications', [UserController::class, 'credit_loan_applications']);
        Route::get('/loan-forms', [UserController::class, 'listLoanFormFiles']);
        Route::get('/loan-forms/view/{encodedPath}', [UserController::class, 'viewLoanFormFile']);
        Route::get('/loan-forms/download/{encodedPath}', [UserController::class, 'downloadLoanFormFile']);
        Route::get('/loan-applications', [UserController::class, 'apply']);
        Route::get('/loan-topup', [UserController::class, 'topup']);
        Route::get('/loan-topup/{id}', [UserController::class, 'topup']);
        Route::post('/loan-topup', [UserController::class, 'loan_topup']);
        Route::post('/loan-topup/{id}', [UserController::class, 'loan_topup']);


        Route::get('/home/home_branch', [HomeController::class, 'home_branch']);
        Route::get('"/', [HomeController::class, 'home_branch']);
        Route::get('/home/change_password', [HomeController::class, 'change_password']);
        Route::post('/home/change_password', [HomeController::class, 'change_password_post']);
        // Was completely ungated — any authenticated user could reach the admin
        // config/tools dashboard by URL regardless of role, independent of
        // whether the header link to it was shown. Dedicated slug rather than
        // the existing system_configuration_view/manage — those are already
        // broadly granted (Teller, Collector, ...) for EOD/billing routes
        // unrelated to this page's bulk-migration/GL/backup/factory-reset tools.
        Route::get('/admin/index', [HomeController::class, 'index'])
            ->middleware('permission:admin_dashboard_view');
        Route::get('/admin/pre-registration-otps', [\App\Http\Controllers\Admin\PreRegistrationOtpController::class, 'index'])->name('admin.pre_registration_otps.index')
            ->middleware('permission:borrowers_view_otp');
        Route::get('/admin/bulk-schedule-merge', [\App\Http\Controllers\Admin\BulkScheduleMergeController::class, 'showForm'])->name('admin.bulk-schedule-merge.show')
            ->middleware('permission:loans_manage_schedules');
        Route::post('/admin/bulk-schedule-merge', [\App\Http\Controllers\Admin\BulkScheduleMergeController::class, 'process'])->name('admin.bulk-schedule-merge.process')
            ->middleware('permission:loans_manage_schedules');
        Route::prefix('admin/db-explorer')
            ->middleware(['db.explorer'])
            ->group(function () {
                Route::get('/', [DbExplorerController::class, 'index'])->name('admin.db-explorer.index');
                Route::get('/{table}', [DbExplorerController::class, 'show'])->name('admin.db-explorer.show');
            });
        // Re-runs the (idempotent, updateOrCreate-based) loan form schema seeder — a one-click
        // way to bring a deployed environment's loan_form_schemas rows in sync with the schema
        // defined in code, without SSH/artisan access.
        Route::get('/admin/reseed-loan-schema', function () {
            \Illuminate\Support\Facades\Artisan::call('db:seed', [
                '--class' => \Database\Seeders\LoanFormSchemaSeeder::class,
                '--force' => true,
            ]);

            return back()->with('status', 'Loan form schemas re-seeded.');
        })->name('admin.reseed-loan-schema')->middleware('permission:system_configuration_manage');
        // One-click fix for "GL mapping not found for this ... product" — fills in any
        // missing GL mapping (loan, savings, target savings, fixed deposit) for every
        // company/product, without SSH/artisan access.
        Route::get('/admin/fix-loan-gl-mappings', function () {
            $summary = app(\App\Services\GlMappingRepairService::class)->repairAll();

            if (empty($summary['products_fixed']) && empty($summary['skipped'])) {
                return back()->with('status', 'Nothing to fix — every product already has a GL mapping.');
            }

            $msg = "Fixed {$summary['companies_fixed']} compan" . ($summary['companies_fixed'] === 1 ? 'y' : 'ies') . ': ' . implode(', ', $summary['products_fixed']);
            if (! empty($summary['skipped'])) {
                $msg .= ' | Skipped: ' . implode(', ', $summary['skipped']);
            }

            return back()->with('status', $msg);
        })->name('admin.fix-loan-gl-mappings')->middleware('permission:system_configuration_manage');
        Route::get('/admin/storage-migration', [StorageMigrationController::class, 'index'])->name('admin.storage.index')
            ->middleware('permission:system_configuration_manage');
        Route::post('/admin/storage-migration', [StorageMigrationController::class, 'migrate'])->name('admin.storage.migrate')
            ->middleware('permission:system_configuration_manage');
        Route::get('/admin/notifications', [AdminNotificationController::class, 'index'])
            ->middleware('permission:account_settings_view_logs');
        Route::post('/admin/notifications/send', [AdminNotificationController::class, 'send'])
            ->middleware('permission:account_settings_view_logs');
        Route::get('/admin/content', [AdminContentController::class, 'index'])
            ->middleware('permission:files_view_all');
        Route::post('/admin/content', [AdminContentController::class, 'create'])
            ->middleware('permission:files_upload');
        Route::get('/admin/content/{slug}/edit', [AdminContentController::class, 'edit'])
            ->middleware('permission:files_view_all');
        Route::get('/admin/content/{slug}/view', [AdminContentController::class, 'view'])
            ->middleware('permission:files_view_all');
        Route::post('/admin/content/{slug}', [AdminContentController::class, 'update'])
            ->middleware('permission:files_upload');
        Route::post('/admin/recompute_savings_balances', [HomeController::class, 'recomputeSavingsBalances'])->name('admin.recompute-savings-balances')
            ->middleware('permission:savings_recompute_balances');
        Route::match(['get', 'post'], '/admin/compare-posting', [HomeController::class, 'compare_posting_files'])->name('admin.compare-posting')
            ->middleware('permission:journals_view_all');
        Route::post('/admin/compare-posting/save', [HomeController::class, 'save_posting_comparison'])->name('admin.compare-posting.save')
            ->middleware('permission:journals_view_all');
        Route::get('/admin/compare-posting/saved', [HomeController::class, 'list_posting_comparisons'])->name('admin.compare-posting.list')
            ->middleware('permission:journals_view_all');
        Route::get('/admin/compare-posting/saved/{filename}', [HomeController::class, 'show_posting_comparison'])->name('admin.compare-posting.show')
            ->middleware('permission:journals_view_all');
        Route::post('/admin/compare-posting/saved/{filename}/delete', [HomeController::class, 'delete_posting_comparison'])->name('admin.compare-posting.delete')
            ->middleware('permission:journals_delete');
        Route::match(['get', 'post'], '/admin/tools/api-tester', [ApiTesterController::class, 'index'])->name('admin.tools.api-tester')
            ->middleware('permission:system_tools_manage');
        Route::get('/admin/change_branch', [BranchController::class, 'index'])
            ->middleware('permission:account_settings_edit_branches');
        Route::get('/change-branch', [BranchController::class, 'changeBranch'])
            ->middleware('permission:account_settings_edit_branches');
        Route::get('/admin/view_branches', [BranchController::class, 'view'])
            ->middleware('permission:branches_view_all');
        Route::get('/admin/add_branch', [BranchController::class, 'create'])
            ->middleware('permission:branches_create');
        Route::post('/admin/add_branch', [BranchController::class, 'store'])
            ->middleware('permission:branches_create');

        Route::get('/admin/add_branch/{id}', [BranchController::class, 'create'])
            ->middleware('permission:branches_edit');
        Route::post('/admin/add_branch/{id}', [BranchController::class, 'store'])
            ->middleware('permission:branches_edit');

        Route::match(['get', 'post'], '/admin/manage_company', [BranchController::class, 'manage_company'])
            ->middleware('permission:account_settings_edit_company_info');

        Route::get('/borrowers/delete_borrower', [SavingsController::class, 'deleteBorrower'])
            ->middleware('permission:borrowers_delete');

        Route::get('/borrowers/duplicate-phones', [BorrowerDuplicatePhoneController::class, 'index'])
            ->middleware('permission:borrowers_edit');
        Route::post('/borrowers/duplicate-phones/{phone}/resolve', [BorrowerDuplicatePhoneController::class, 'resolve'])
            ->middleware('permission:borrowers_edit');
        Route::post('/borrowers/duplicate-phones/{phone}/unresolve', [BorrowerDuplicatePhoneController::class, 'unresolve'])
            ->middleware('permission:borrowers_edit');
        //Guarantors Routes
        Route::get('/guarantors/view_guarantors_branch', [GuarantorController::class, 'view_guarantors_branch'])
            ->middleware('permission:borrowers_view_all');
        Route::match(['get', 'post'], '/guarantors/add_guarantor', [GuarantorController::class, 'add_guarantor'])
            ->middleware('permission:borrowers_create');
        Route::post('/guarantors/process_guarantors_branch', [GuarantorController::class, 'process_guarantors_branch'])
            ->middleware('permission:borrowers_view_all');
        Route::get('/guarantors/delete_guarantor', [GuarantorController::class, 'deleteGuarantor'])
            ->middleware('permission:borrowers_delete');


        Route::get('/borrowers/update_status', [BorrowerController::class, 'update_status'])
            ->middleware('permission:borrowers_approve|borrowers_reject');
        Route::get('/borrowers/view_applications', [BorrowerController::class, 'view_applications'])
            ->middleware('permission:borrowers_view_all');
        Route::post('/borrowers/process_applications', [BorrowerController::class, 'process_applications'])
            ->middleware('permission:borrowers_approve|borrowers_reject');
        Route::match(['get', 'post'], '/borrowers/loan_application', [BorrowerController::class, 'loan_application'])
            ->middleware('permission:borrowers_create');
        Route::get('/borrowers/loan_application/{loanApplicationId}/generate-memo', [BorrowerController::class, 'generateMemo'])
            ->middleware('permission:borrowers_view');
        Route::get('/borrowers/loan_application/{loanApplicationId}/regenerate-memo', [BorrowerController::class, 'regenerateMemo'])
            ->middleware('permission:borrowers_view');
        Route::post('/borrowers/loan_application/{loanApplicationId}/fetch-mbs-statement', [BorrowerController::class, 'fetchMbsStatement'])
            ->middleware('permission:borrowers_view');
        Route::post('/borrowers/loan_application/{loanApplicationId}/process-memo', [BorrowerController::class, 'processMemo'])
            ->middleware('permission:borrowers_view')
            ->name('memo.process');
        Route::post('/credit-assessment-memo/{loanApplicationId}/update-section', [BorrowerController::class, 'updateMemoSection'])
            ->middleware('permission:borrowers_view')
            ->name('memo.update-section');
        // Was registered with the public loan pages (no auth): anyone could read any
        // applicant's memo by changing the id. Same gate as the other memo routes.
        Route::get('/credit-assessment-memo/{loanApplicationId}', [UserController::class, 'viewCreditAssessmentMemo'])
            ->middleware('permission:borrowers_view');
        Route::post('/credit-assessment-memo/{loanApplicationId}/feedback', [BorrowerController::class, 'memoFeedback'])
            ->middleware('permission:borrowers_view')
            ->name('memo.feedback');
        Route::post('/credit-assessment-memo/{loanApplicationId}/facts', [BorrowerController::class, 'memoFacts'])
            ->middleware('permission:credit_memo_verify_facts')
            ->name('memo.facts');

        // Credit AI: model performance, routing, knowledge base.
        Route::prefix('admin/credit-ai')->middleware('permission:credit_ai_manage')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\CreditAiController::class, 'index'])->name('credit-ai.index');
            Route::post('/models/{id}/promote', [\App\Http\Controllers\Admin\CreditAiController::class, 'promote'])->name('credit-ai.promote');
            Route::get('/knowledge', [\App\Http\Controllers\Admin\CreditAiController::class, 'knowledge'])->name('credit-ai.knowledge');
            Route::post('/knowledge', [\App\Http\Controllers\Admin\CreditAiController::class, 'saveKnowledge'])->name('credit-ai.knowledge.save');
            Route::post('/knowledge/{id}/toggle', [\App\Http\Controllers\Admin\CreditAiController::class, 'toggleKnowledge'])->name('credit-ai.knowledge.toggle');
        });
        Route::post('/borrowers/loan_application/{id}/files', [BorrowerController::class, 'storeLoanFile'])
            ->middleware('permission:borrowers_create');
        Route::delete('/borrowers/loan_application/files/{fileId}', [BorrowerController::class, 'deleteLoanFile'])
            ->middleware('permission:loans_delete_files');
        Route::post('/borrowers/loan_application/verify-bvn', [BorrowerController::class, 'verify_bvn'])
            ->middleware('permission:borrowers_create');
        Route::post('/borrowers/loan_application/verify-nin', [BorrowerController::class, 'verify_nin'])
            ->middleware('permission:borrowers_create');
        Route::post('/borrowers/loan_application/crc-check', [BorrowerController::class, 'crcCheck'])
            ->middleware('permission:borrowers_view');
        Route::post('/borrowers/loan_application/crc-merge', [BorrowerController::class, 'crcMergeReport'])
            ->middleware('permission:borrowers_view');
        Route::post('/borrowers/loan_application/credit-registry-search', [BorrowerController::class, 'creditRegistrySearch'])
            ->middleware('permission:borrowers_view');
        Route::post('/borrowers/loan_application/credit-registry-report', [BorrowerController::class, 'creditRegistryReport'])
            ->middleware('permission:borrowers_view');
        Route::get('/borrowers/identity-verifications/{verificationId}', [BorrowerController::class, 'identity_verification'])
            ->middleware('permission:borrowers_view');
        Route::get('/borrowers/identity-verifications/{verificationId}/details', [BorrowerController::class, 'get_verification_details'])
            ->middleware('permission:borrowers_view');
        Route::get('/borrowers/kyc-review', [BorrowerController::class, 'kyc_review'])
            ->middleware('permission:borrowers_view');
        // Face-verification results delivered by Prembly/QoreID for one customer, summarised.
        Route::get('/borrowers/kyc-review/verification-logs', [BorrowerController::class, 'verification_logs'])
            ->middleware('permission:borrowers_view');
        Route::get('/borrowers/kyc-review/verification-logs/{logId}/photos', [BorrowerController::class, 'verification_log_photos'])
            ->whereNumber('logId')
            ->middleware('permission:borrowers_view');
        Route::get('/borrowers/kyc-review/location-history', [BorrowerController::class, 'location_history'])
            ->middleware('permission:borrowers_view');
        // KYC-review state changes must NOT be gated by the read permission
        // (borrowers_view). Each is a privileged write — see the pre-VAPT review.
        Route::post('/borrowers/kyc-review/reveal-identity', [BorrowerController::class, 'reveal_identity_number'])
            ->middleware('permission:borrowers_reveal_identity');
        Route::get('/borrowers/kyc-review/latest-otps', [BorrowerController::class, 'latest_otps'])
            ->middleware('permission:borrowers_view_otp');
        Route::post('/borrowers/kyc-review/update-status', [BorrowerController::class, 'update_kyc_status'])
            ->middleware('permission:borrowers_kyc_review_manage');
        Route::post('/borrowers/kyc-review/update-pnd-status', [BorrowerController::class, 'update_pnd_status'])
            ->middleware('permission:borrowers_pnd_manage');
        // Face-match + liveness outcome (pending | verified | failed). Only 'verified' lets the
        // customer send money; 'failed' is what puts an account on review_hold.
        Route::post('/borrowers/kyc-review/update-live-verification', [BorrowerController::class, 'update_live_verification'])
            ->middleware('permission:borrowers_kyc_review_manage');
        Route::post('/borrowers/kyc-review/update-watchlist-status', [BorrowerController::class, 'update_watchlist_status'])
            ->middleware('permission:watchlist_manage');
        Route::post('/borrowers/kyc-review/update-role', [BorrowerController::class, 'update_role'])
            ->middleware('permission:borrowers_kyc_review_manage');
        // Intentionally NOT gated by a dedicated permission: setting the tier is
        // ordinary day-to-day work for the staff who service these accounts, and
        // it is the only way to raise a business account's tier. This reverts the
        // borrowers_kyc_tier_override gate added in 1543466c (pre-VAPT hardening)
        // for this one route — the others in that cluster keep theirs. Still
        // behind the group's `auth` + `profile` + `set.channel:admin` stack.
        Route::post('/borrowers/kyc-review/update-tier', [BorrowerController::class, 'update_tier']);
        Route::post('/borrowers/kyc-review/tier-request/{id}', [BorrowerController::class, 'decide_tier_request'])
            ->middleware('permission:borrowers_kyc_review_manage')
            ->whereNumber('id');
        Route::post('/borrowers/kyc-review/send-password-reset-link', [BorrowerController::class, 'sendPasswordResetLink'])
            ->middleware('permission:borrowers_send_password_reset');
        Route::post('/borrowers/kyc-review/reset-device', [BorrowerController::class, 'resetDevice'])
            ->middleware('permission:borrowers_reset_device');


        //Borrowers Routes
        Route::get('/borrowers/view_borrowers_branch', [BorrowerController::class, 'view_borrowers_branch'])
            ->name('view_borrowers_branch')
            ->middleware('permission:borrowers_view_all');
        Route::get('/savings/view_savings_borrower', [BorrowerController::class, 'view_savings_borrower'])
            ->name('view_savings_borrower')
            ->middleware('permission:savings_accounts_active');
        Route::match(['get', 'post'], '/savings/show_update', [SavingsController::class, 'showBulkUpdateForm'])
            ->name('bulk_savings_update')
            ->middleware('permission:savings_accounts_active');
        Route::match(['get', 'post'], '/savings/bulk_update', [SavingsController::class, 'bulkUpdateSavings'])
            ->middleware('permission:savings_accounts_active');


        // Serves both create (no borrower_id) and edit (?borrower_id=...) — the
        // route accepts either permission, the controller enforces the specific
        // one for what the request is actually doing (see add_borrower()).
        Route::match(['get', 'post'], '/borrowers/add_borrower', [BorrowerController::class, 'add_borrower'])
            ->middleware('permission:borrowers_create|borrowers_edit');
        Route::post('/borrowers/add_borrower/verify-bvn', [BorrowerController::class, 'verify_bvn_for_borrower'])
            ->middleware('permission:borrowers_create|borrowers_edit');
        Route::post('/borrowers/add_borrower/pull-baas-profile', [BorrowerController::class, 'pull_baas_kyc_profile'])
            ->middleware('permission:borrowers_create|borrowers_edit');
        // "Business" tab on the borrower edit page — links the borrower to a
        // business and propagates business_id onto their terminals / savings
        // sub-accounts. Wider blast radius than borrowers_edit, so its own slug.
        Route::post('/borrowers/{id}/link-business', [BorrowerController::class, 'linkBusiness'])
            ->name('borrowers.link-business')
            ->middleware('permission:borrowers_link_business');
        Route::post('/borrowers/{id}/unlink-business', [BorrowerController::class, 'unlinkBusiness'])
            ->name('borrowers.unlink-business')
            ->middleware('permission:borrowers_link_business');
        Route::get('/borrowers/groups/view_borrowers_groups_branch', [BorrowerController::class, 'view_borrowers_groups_branch'])
            ->middleware('permission:borrower_groups_view_all');
        Route::match(['get', 'post'], '/borrowers/groups/add_borrowers_group', [BorrowerController::class, 'add_borrowers_group'])
            ->middleware('permission:borrower_groups_create');

        Route::post('/borrowers/process_borrowers_branch', [BorrowerController::class, 'process_borrowers_branch'])
            ->middleware('permission:borrowers_view_all');
        Route::get('/borrowers/export_borrowers_branch', [BorrowerController::class, 'exportBorrowersBranch'])
            ->name('export_borrowers_branch')
            ->middleware('permission:borrowers_view_all');
        Route::get('/borrowers/export_transaction_activity', [BorrowerController::class, 'exportTransactionActivity'])
            ->name('export_transaction_activity')
            ->middleware('permission:borrowers_view_all');
        Route::post('/borrowers/groups/process_borrowers_groups_branch', [BorrowerController::class, 'process_borrowers_groups_branch'])
            ->middleware('permission:borrower_groups_view_all');
        Route::get('/borrowers/groups/view_group_details', [BorrowerController::class, 'view_group_details'])
            ->middleware('permission:borrower_groups_view_all');
        Route::get('borrowers/delete_application', [BorrowerController::class, 'deleteApplication'])
            ->middleware('permission:borrowers_delete');



        // Route to generate presigned URL
        Route::post('/uploader/endpoint', [UploadController::class, 'signRequest'])
            ->middleware('permission:files_upload');

        // Route to handle successful upload
        Route::get('/uploader/upload_success', [UploadController::class, 'uploadSuccesss'])
            ->middleware('permission:files_upload');

        Route::post('/upload', [UploadController::class, 'handleUpload'])
            ->middleware('permission:files_upload');
        Route::get('/ajax_search_bar', [SearchController::class, 'ajaxSearchBar'])->name('ajax_search_bar');

        Route::get('/loans/view_loans_branch', [LoanController::class, 'view_loans_branch'])
            ->middleware('permission:loans_open_loans');
        Route::get('/loans/loan_calculator', [LoanController::class, 'loan_calculator'])
            ->middleware('permission:loans_processing_loans');
        Route::post('/loans/loan_calculator', [LoanController::class, 'loan_calculator_post'])
            ->middleware('permission:loans_processing_loans');
        Route::match(["get", "post"], '/loans/upload_files', [LoanController::class, 'upload_files'])
            ->middleware('permission:loans_processing_loans');
        Route::get('/loans/loan_files/delete/{id}', [LoanController::class, 'delete_file'])
            ->middleware('permission:loans_delete_files');

        Route::match(['get', 'post'], '/loans/add_loan', [LoanController::class, 'add_loan'])
            ->middleware('permission:loans_processing_loans');
        Route::match(['get', 'post'], '/loans/view_loan_details', [LoanController::class, 'view_loan_details'])
            ->name('view_loan_details')
            ->middleware('permission:loans_current_loans');
        Route::match(['get', 'post'], '/loans/statement', [LoanController::class, 'view_loan_statement'])
            ->name('view_loan_statement')
            ->middleware('permission:loans_current_loans');
        Route::get('/loans/view_loans_borrower', [LoanController::class, 'view_loans_borrower'])
            ->name('view_loan_borrowers')
            ->middleware('permission:loans_current_loans');
        Route::get('/loans/due_loans', [LoanController::class, 'due_loans'])
            ->middleware('permission:loans_due_today_loans');
        Route::get('/loans/arrears_loans', [LoanController::class, 'arrears_loans'])
            ->middleware('permission:loans_arrears_loans');
        Route::get('/loans/view_loans_past_maturity_date_branch', [LoanController::class, 'view_loans_past_maturity_date_branch'])
            ->middleware('permission:loans_past_maturity_loans');
        Route::get('/loans/delete_loan/{id}', [LoanController::class, 'destroy'])
            ->middleware('permission:loans_delete');

        Route::get('/loans/missed_repayments', [LoanController::class, 'missed_repayments'])
            ->middleware('permission:loans_missed_repayment_loans');
        Route::get('/loans/download', [LoanController::class, 'loan_report'])
            ->middleware('permission:loans_current_loans');


        Route::get('/loans/approve_loans_branch', [LoanController::class, 'approve_loans_branch'])
            ->middleware('permission:loans_processing_loans');
        Route::match(['get', 'post'], '/loans/add_bulk_loans_csv', [HomeController::class, 'add_bulk_loans_csv'])
            ->middleware('permission:loans_processing_loans');
        Route::match(['get', 'post'], '/loans/mark_loans_repayment_csv', [HomeController::class, 'mark_loans_repayment_csv'])
            ->middleware('permission:loans_processing_loans');
        Route::match(['get', 'post'], '/loans/add_bulk_loan_schedule_csv', [HomeController::class, 'add_bulk_loan_schedule_csv'])
            ->middleware('permission:loans_processing_loans');
        Route::match(['get', 'post'], '/loans/generate', [HomeController::class, 'generationSchedule'])
            ->middleware('permission:loans_processing_loans');

        Route::get('/loans/loan_comments/add_comments', [LoanController::class, 'add_comments'])
            ->middleware('permission:loans_processing_loans');
        Route::post('/loans/loan_comments/add_comments', [LoanController::class, 'add_comments'])
            ->middleware('permission:loans_processing_loans');
        Route::get('/loans/loan_comments/delete_comment/{id}', [LoanController::class, 'delete_comments'])
            ->middleware('permission:loans_delete_comments');
        Route::post('/loans/loan_comments/get_loan_comments', [LoanController::class, 'GetcommentsPost'])
            ->middleware('permission:loans_current_loans');
        Route::get('/collateral/add_collateral', [LoanController::class, 'add_collateral'])
            ->middleware('permission:collateral_create');
        Route::post('/collateral/add_collateral', [LoanCollateralController::class, 'addCollateral'])
            ->middleware('permission:collateral_create');
        Route::post('/collateral/process_collateral', [LoanCollateralController::class, 'processCollateral'])
            ->middleware('permission:collateral_register');

        Route::prefix("/loans/tabs")->middleware('permission:loans_current_loans')->group(function () {
            Route::get('/tab_schedule', [LoanController::class, 'get_schedules']);
            Route::get('/tab_repayments', [LoanController::class, 'tab_repayments']);
            Route::get('/tab_terms', [LoanController::class, 'tab_terms']);
            Route::get('/tab_comments', [LoanController::class, 'comments']);
            Route::get('/tab_files', [LoanController::class, 'files']);
            Route::get('/tab_pending_dues', [LoanController::class, 'pending_dues']);
            Route::get('/tab_collateral', [LoanController::class, 'loanCollateral']);
            Route::get('/tab_penalty_settings', [LoanController::class, 'penaltySettings']);
        });

        Route::get('/loans/download-pdf/{loan_id}', [LoanController::class, 'downloadPDF'])
            ->name('loans.download_pdf')
            ->middleware('permission:loans_current_loans');
        Route::get('/admin/view_loan_fees', [LoanController::class, 'view_loan_fees'])
            ->middleware('permission:loan_products_view_all');
        Route::post('/loans/download-pdf', [LoanController::class, 'downloadPdf'])
            ->name('loans.downloadPdf')
            ->middleware('permission:loans_current_loans');
        Route::post('/loans/download-repayment-schedule', [LoanController::class, 'downloadRepaymentSchedule'])
            ->name('loans.downloadRepaymentSchedule')
            ->middleware('permission:loans_current_loans');

        Route::match(['get', 'post'], '/view_loan_products', [LoanController::class, 'view_loan_products'])
            ->middleware('permission:loan_products_view_all');
        Route::match(['get', 'post'], '/add_loan_products', [LoanController::class, 'add_loan_products'])
            ->middleware('permission:loan_products_create');
        Route::match(['get', 'post'], '/admin/add_loan_fees', [LoanController::class, 'add_loan_fees'])
            ->middleware('permission:loan_products_configure');
        Route::match(['get', 'post'], '/admin/add_loan_fees/{id}', [LoanController::class, 'add_loan_fees'])
            ->middleware('permission:loan_products_configure');
        Route::match(['get', 'post'], '/admin/view_loan_products', [LoanController::class, 'view_loan_products'])
            ->middleware('permission:loan_products_view_all');
        Route::match(['get', 'post'], '/loans/process_loans', [LoanController::class, 'process_loans'])
            ->middleware('permission:loans_processing_loans');

        Route::match(['get', 'post'], '/loans/downloads/client_statement/generate_statement', [LoanController::class, 'download_statement'])
            ->middleware('permission:loans_current_loans');

        Route::prefix("downloads")->middleware('permission:loans_current_loans')->group(function () {
            Route::post("download_loan_statement", [DownloadsController::class, 'download_loan_statement']);
        });

        Route::get('/savings_transactions/view_savings_transaction_receipt', [SavingsController::class, 'viewReceipt'])
            ->middleware('permission:savings_transactions_active');
        Route::get('/savings_transactions/generate_savings_transaction_receipt', [SavingsController::class, 'generateReceiptPDF'])
            ->middleware('permission:savings_transactions_active');
        Route::get('/savings_transactions/journal_entries_modal', [SavingsController::class, 'viewSavingsTransactionJournalEntries'])
            ->middleware('permission:savings_transactions_active');



        Route::prefix("repayments")->middleware('permission:repayments_processing_loans')->group(function () {
            Route::get('add_repayment/{loan}', [RepaymentController::class, 'add_repayment']);
            Route::post('add_repayment/{loan}', [RepaymentController::class, 'add_repayment_post']);
        });


        Route::post('/repayments/{loan}/paystack-link', [\App\Http\Controllers\RepaymentController::class, 'generatePaystackLink'])
            ->name('repayments.paystack.link')
            ->middleware('permission:repayments_processing_loans');

        Route::get('/repayments/view_repayments_branch', [RepaymentController::class, 'view_repayments_branch'])
            ->middleware('permission:repayments_open_loans');
        Route::get('/repayments/approve_repayments_branch/', [RepaymentController::class, 'approve_repayments_branch'])
            ->middleware('permission:repayments_processing_loans');
        Route::get('/repayments/approve_repayments_branch/{id}', [RepaymentController::class, 'approve'])
            ->middleware('permission:repayments_processing_loans');
        Route::post('/repayments/approve_repayments_branch/bulk', [RepaymentController::class, 'approveBulk'])
            ->middleware('permission:repayments_processing_loans');
        Route::post('/repayments/delete_repayments_branch/bulk', [RepaymentController::class, 'deleteBulk'])
            ->middleware('permission:repayments_processing_loans');

        Route::get('/repayments/delete-repayment/{id}', [RepaymentController::class, 'deleteRepayment'])
            ->middleware('permission:repayments_processing_loans');

        Route::get('/repayments/process_repayments', [RepaymentController::class, 'process_repayments'])
            ->middleware('permission:repayments_processing_loans');

        Route::get('/repayments/add_bulk_repayments', [RepaymentController::class, 'add_bulk_repayments'])
            ->middleware('permission:repayments_processing_loans');
        Route::match(['get', 'post'], '/repayments/add_bulk_repayments_csv', [RepaymentController::class, 'add_bulk_repayments_csv'])
            ->middleware('permission:repayments_processing_loans');
        Route::match(['get', 'post'], '/repayments/add_loan_repayments_csv', [RepaymentController::class, 'add_loan_repayments_csv'])
            ->middleware('permission:repayments_processing_loans');
        // Route::post('/repayments/add_bulk_repayments_csv', [RepaymentController::class, 'add_bulk_repayments_csvPost']);

        Route::get('/repayments/add_bulk_repayments_csv/{filename}', [RepaymentController::class, 'add_bulk_repayments_csv2'])
            ->middleware('permission:repayments_processing_loans');
        Route::post('/repayments/add_bulk_repayments_csv/{filename}', [RepaymentController::class, 'add_bulk_repayments_csv2Post'])
            ->middleware('permission:repayments_processing_loans');

        Route::get('/repayments/repayments_charts', [RepaymentController::class, 'repayments_charts'])
            ->middleware('permission:repayments_current_loans');



        Route::get('/admin/view_collectors', [HomeController::class, 'view_collectors'])
            ->middleware('permission:collections_view_all');
        Route::get('/admin/add_collector', [HomeController::class, 'add_collector'])
            ->middleware('permission:collections_edit');

        Route::get('/admin/collateral_register', [HomeController::class, 'collateral_register'])
            ->middleware('permission:collateral_view_all');
        Route::match(['get', 'post'], '/admin/bulk_upload_csv', [HomeController::class, 'bulk_upload_csv'])
            ->middleware('permission:borrowers_create|loans_create|savings_accounts_active');
        Route::match(['get', 'post'], '/admin/bulk_upload_mifos_migration_csv', [HomeController::class, 'add_bulk_mifos_migration_csv'])
            ->middleware('permission:borrowers_create');
        Route::get('/admin/mifos_migration_report/{runId}', [HomeController::class, 'mifos_migration_report'])
            ->middleware('permission:borrowers_create');
        Route::match(['get', 'post'], '/admin/bulk_upload_mifos_kyc_backfill_csv', [HomeController::class, 'add_bulk_mifos_kyc_backfill_csv'])
            ->middleware('permission:borrowers_create');
        Route::match(['get', 'post'], '/admin/bulk_upload_mifos_document_migration_csv', [HomeController::class, 'add_bulk_mifos_document_migration_csv'])
            ->middleware('permission:borrowers_create');
        Route::match(['get', 'post'], '/admin/bulk_upload_business_application_migration_csv', [HomeController::class, 'add_bulk_business_application_migration_csv'])
            ->middleware('permission:borrowers_create');
        Route::match(['get', 'post'], '/admin/bulk_upload_business_directors_migration_csv', [HomeController::class, 'add_bulk_business_directors_migration_csv'])
            ->middleware('permission:borrowers_create');
        Route::match(['get', 'post'], '/admin/bulk_upload_terminal_sub_account_migration_csv', [HomeController::class, 'add_bulk_terminal_sub_account_migration_csv'])
            ->middleware('permission:borrowers_create');
        Route::match(['get', 'post'], '/admin/bulk_upload_target_savings_migration_csv', [HomeController::class, 'add_bulk_target_savings_migration_csv'])
            ->middleware('permission:borrowers_create');
        Route::match(['get', 'post'], '/admin/bulk_upload_mifos_transaction_migration_csv', [HomeController::class, 'add_bulk_mifos_transaction_migration_csv'])
            ->middleware('permission:savings_transactions_active');
        Route::match(['get', 'post'], '/admin/bulk_upload_mifos_fixed_deposit_migration_csv', [HomeController::class, 'add_bulk_mifos_fixed_deposit_migration_csv'])
            ->middleware('permission:fixed_deposits_create');
        Route::get('/bulk-upload/result/{filename}', [HomeController::class, 'showBulkUploadResult'])->name('bulk_upload.result')
            ->middleware('permission:borrowers_view_all|loans_view_all|savings_accounts_active');


        Route::get('/admin/credit-rules/edit', [CreditRuleController::class, 'edit'])->name('credit-rules.edit')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/admin/credit-rules/update', [CreditRuleController::class, 'update'])->name('credit-rules.update')
            ->middleware('permission:account_settings_edit_company_info');
        Route::get('/admin/credit-rules/{loanApplicationId}', [CreditRuleController::class, 'assessLoan'])->name('credit-rules.assessLoan')
            ->middleware('permission:loans_processing_loans');
        Route::get('/admin/apikeys', [UserController::class, 'apikeys'])
            ->middleware('permission:account_settings_view_logs');


        Route::get('/collection_sheets/manage_daily_collection_sheet?view_daily_collection=1', [HomeController::class, 'manage_daily_collection_sheet'])
            ->middleware('permission:collections_view_all');
        Route::get('/collection_sheets/manage_daily_collection_sheet?view_missed_repayments_sheet=1', [HomeController::class, 'manage_daily_collection_sheet'])
            ->middleware('permission:collections_view_all');
        Route::get('/collection_sheets/manage_daily_collection_sheet?view_past_maturity_date=1', [HomeController::class, 'manage_daily_collection_sheet'])
            ->middleware('permission:collections_view_all');


        //Reports
        Route::get('/reports/available-columns', [HomeController::class, 'getAvailableColumns'])
            ->middleware('permission:reports_view_all');
        Route::match(['get', 'post'], '/report/export', [HomeController::class, 'exportReport'])->name('reports.export')
            ->middleware('permission:reports_export_data');



        //BILLING Routes
        Route::post('/billing/billing', [BillingController::class, 'changePlan'])->name('billing.change')
            ->middleware('permission:system_configuration_manage');
        Route::get('/billing/callback', [BillingController::class, 'handleGatewayCallback'])->name('billing.callback');
        Route::get('/billing/success', function () {
            return redirect('/billing/plan-details')->with('success', 'Subscription successful!');
        })->name('billing.success');

        Route::get('/billing/failed', function () {
            return redirect('/billing/plan-details')->with('error', 'Subscription failed. Please try again.');
        })->name('billing.failed');
        Route::get('/billing/change-plan', [BillingController::class, 'showChangePlanForm'])->name('billing.change-form');

        Route::get('/billing/plan-details', [BillingController::class, 'showPlanDetails'])->name('billing.plan-details');

        Route::post('/billing/update-term',  [BillingController::class, 'updateBillingTerm'])->name('billing.updateTerm')
            ->middleware('permission:system_configuration_manage');
        Route::get('/billing/update-card', [BillingController::class, 'updateCard'])->name('billing.updateCard');
        Route::get('/billing/delete-card', [BillingController::class, 'deleteCard'])->name('billing.deleteCard');
        Route::get('/billing/renewPlan', [BillingController::class, 'renewPlan'])->name('billing.renewPlan');


        //ACCOUNTING Routes
        Route::get('/accounting/bank_accounts/view_bank_accounts', [AccountController::class, 'view_bank_accounts'])
            ->middleware('permission:chart_of_accounts_view_all');
        Route::get('/accounting/dea/add_bank_account/{id?}', [AccountController::class, 'add_bank_acount'])
            ->middleware('permission:chart_of_accounts_create');
        Route::get('/accounting/dea/inter_bank_transfers', [AccountController::class, 'inter_bank_transfers'])
            ->middleware('permission:inter_bank_transfers_view_all');
        Route::get('/accounting/dea/inter_bank_transfers_csv', [AccountController::class, 'inter_bank_transfers_csv'])
            ->middleware('permission:inter_bank_transfers_view_all');
        Route::get('/account/dea/add_inter_bank_transfers', [AccountController::class, 'inter_bank_transfers_add'])
            ->middleware('permission:inter_bank_transfers_create');

        Route::get('/accounting/dea/branch_equity', [AccountController::class, 'branch_equity'])
            ->middleware('permission:trial_balance_view_all');
        Route::get('/accounting/dea/add_branch_equity', [AccountController::class, 'add_branch_equity'])
            ->middleware('permission:trial_balance_generate_report');
        Route::post('/accounting/dea/add_branch_equity_post', [AccountController::class, 'add_branch_equity_post'])
            ->middleware('permission:trial_balance_generate_report');
        Route::get('/accounting/dea/filter_branch_equity', [AccountController::class, 'filter_branch_equity'])
            ->middleware('permission:trial_balance_view_all');

        Route::post('/accounting/dea/add_inter_bank_transfer/post', [AccountController::class, 'inter_bank_transfers_post'])
            ->middleware('permission:inter_bank_transfers_initiate');
        Route::get('/accounting/dea/inter_bank_transfers/filter', [AccountController::class, 'inter_bank_transfers_filter'])
            ->middleware('permission:inter_bank_transfers_view_status');
        Route::post('/accounting/dea/add_bank_account_post/bank_account', [AccountController::class, 'add_bank_acount_post'])
            ->middleware('permission:chart_of_accounts_create');

        Route::get('/accounting/dea/chart_of_account/add_chart_of_account', [AccountController::class, 'add_chart_of_account'])
            ->middleware('permission:chart_of_accounts_create');
        Route::post('/accounting/dea/chart_of_account/add_chart_of_account_post', [AccountController::class, 'add_chart_of_account_post'])
            ->middleware('permission:chart_of_accounts_create');
        Route::match(['get', 'post'], '/accounting/dea/chart_of_account/bulk_add_chart_of_account', [AccountController::class, 'bulk_add_chart_of_account'])
            ->middleware('permission:chart_of_accounts_create');
        Route::get('/accounting/dea/chart_of_account/view_chart_of_accounts', [AccountController::class, 'view_chart_of_accounts'])
            ->middleware('permission:chart_of_accounts_view_all');
        Route::match(['get', 'post'], '/accounting/dea/chart_of_account/edit_chart_of_accounts/{id}', [AccountController::class, 'edit_chart_of_accounts'])
            ->middleware('permission:chart_of_accounts_edit');
        Route::get('/accounting/dea/chart_of_account/delete_chart_of_accounts/{id}', [AccountController::class, 'delete_chart_of_accounts'])
            ->middleware('permission:chart_of_accounts_delete');
        Route::get('/accounting/dea/search_chart_of_account', [AccountController::class, 'searchChartOfAccount'])
            ->middleware('permission:chart_of_accounts_view_all');

        Route::get('/seedAccountTypes', [AccountController::class, 'insertAccountTypes'])
            ->middleware('permission:account_settings_edit_company_info');

        //route for postin opening balances
        Route::post('/admin/upload_opening_balances', [AccountController::class, 'upload_opening_balances'])
            ->middleware('permission:chart_of_accounts_create');
        Route::post('/factory-reset',  [SystemController::class, 'factoryReset'])
            ->middleware('permission:system_factory_reset');




        Route::get('/accounting/dea/chart_of_account/add_chart_of_account/add_tax', [AccountController::class, 'add_tax'])
            ->middleware('permission:chart_of_accounts_create');
        Route::post('/accounting/dea/chart_of_account/add_chart_of_account/add_tax_post', [AccountController::class, 'add_tax_post'])
            ->middleware('permission:chart_of_accounts_create');

        Route::get('/accounting/view_cash_flow_branch', [AccountController::class, 'view_cash_flow_branch'])
            ->middleware('permission:trial_balance_view_all');
        Route::get('/accounting/view_profit_loss_branch', [AccountController::class, 'view_profit_loss_branch'])
            ->middleware('permission:trial_balance_view_all');
        Route::get('/accounting/balance_sheet', [AccountController::class, 'balance_sheet'])
            ->middleware('permission:trial_balance_view_all');
        Route::get('/accounting/trial_balance', [AccountController::class, 'trial_balance'])
            ->middleware('permission:trial_balance_view_all');
        Route::get('/recompute/trial_balance', [AccountController::class, 'recomputeBalance'])
            ->middleware('permission:trial_balance_generate_report');

        Route::get('/accounting/dea/ledger/view_general_ledger_summary', [AccountController::class, 'view_general_ledger_summary'])
            ->middleware('permission:journals_view_all');
        Route::get('/accounting/dea/ledger/filter_view_general_ledger_summary', [AccountController::class, 'filter_view_general_ledger_summary'])
            ->middleware('permission:journals_view_all');
        // Route::get('/accounting/dea/ledger/export_ledger_summary', [AccountController::class, 'exportLedgerSummary'])->name('export.ledger.summary');

        Route::get('/accounting/dea/reconcile/reconcile_entries/{caller?}', [AccountController::class, 'reconcile_entries'])
            ->middleware('permission:chart_of_accounts_reconcile');
        Route::post('/accounting/dea/reconcile/reconcile_entries', [AccountController::class, 'reconcile_entries_post'])
            ->middleware('permission:chart_of_accounts_reconcile');
        Route::get('/accounting/dea/reconcile/reconcile_entries/entries_details/{blade}/{id}', [AccountController::class, 'reconcile_entries_details'])
            ->middleware('permission:chart_of_accounts_reconcile');
        // Route::get('/accounting/dea/reconcile/reconcile_entries?bank_account_coa_id=3&cat_name=loan_repayments', [AccountController::class, 'reconcile_entries_move']);



        Route::get('/accounting/dea/ledger/account_ledger/view_ledger_for_account', [AccountController::class, 'view_ledger_for_account'])
            ->middleware('permission:journals_view');
        Route::post('/accounting/generate_report', [AccountController::class, 'generateReport'])
            ->middleware('permission:trial_balance_generate_report');

        Route::get('/accounting/view_report/{reportId}', [AccountController::class, 'viewReport'])
            ->name('accounting.view_report')
            ->middleware('permission:trial_balance_view_all');
        Route::get('/ledger-report/{reportId}/download-csv', [AccountController::class, 'downloadReportCsv'])
            ->name('ledger.download.csv')
            ->middleware('permission:trial_balance_export');
        Route::get('/accounting/delete_report/{reportId}', [AccountController::class, 'deleteReport'])
            ->name('accounting.delete_report')
            ->middleware('permission:trial_balance_generate_report');

        Route::get('/accounting/accounting/search_journal_entries', [AccountController::class, 'searchJournalEntries'])
            ->middleware('permission:journals_view_all');
        Route::get('/accounting/dea/journal/manual_journal/view_manual_journal', [AccountController::class, 'view_manual_journal'])
            ->middleware('permission:journals_view_all');
        Route::get('/accounting/dea/journal/manual_journal/view_journal_entries', [AccountController::class, 'view_journal_entries'])
            ->middleware('permission:journals_view_all');
        Route::get('/accounting/accounting/search-journal', [AccountController::class, 'searchJournal'])
            ->middleware('permission:journals_view_all');
        Route::get('/posting/gl_posting', [AccountController::class, 'gl_to_gl_posting'])
            ->middleware('permission:journals_view_all');
        Route::get('/posting/gl_posting/{fund_transfer}', [AccountController::class, 'gl_to_gl_posting'])
            ->middleware('permission:journals_view_all');
        Route::get('posting/batch_customer_posting/{backdated}', [AccountController::class, 'batch_customer_posting'])
            ->middleware('permission:journals_view_all');
        Route::get('/posting/batch_customer_posting', [AccountController::class, 'batch_customer_posting'])
            ->middleware('permission:journals_view_all');
        Route::get('/accounting/dea/journal/manual_journal/add_manual_journal', [AccountController::class, 'add_manual_journal'])
            ->middleware('permission:journals_create');
        Route::get('/accounting/delete_journal_entry/{id}', [AccountController::class, 'deleteJournal'])
            ->middleware('permission:journals_delete');
        Route::post('/accounting/post-journal', [AccountController::class, 'addJournal'])
            ->middleware('permission:journals_post');
        Route::post('/accounting/batch_customer_posting', [AccountController::class, 'batch_customer_posting'])
            ->middleware('permission:journals_post');
        Route::get('/accounting/search-account', [AccountController::class, 'searchAccount'])
            ->middleware('permission:chart_of_accounts_view_all');

        // Show upload form
        Route::match(['get', 'post'], '/posting/batch_upload_posting', [AccountController::class, 'batch_upload_posting'])
            ->middleware('permission:journals_post');
        Route::post('/posting/{batchRef}/approve', [AccountController::class, 'approve'])
            ->name('batch.approve')
            ->middleware('permission:journals_post');
        Route::post('/posting/{batchRef}/reject', [AccountController::class, 'reject'])
            ->name('batch.reject')
            ->middleware('permission:journals_post');


        Route::get('/reports/customer-balances', [AccountController::class, 'downloadCustomerBalancesCsv'])
            ->middleware('permission:reports_export_data');


        Route::get('/accounting/view_cash_flow_branch?search=1&monthly=1&start_date=01/04/2024&end_date=30/04/2024&cash_flow_compare_periods=5&branches_select[]=58823', [AccountController::class, 'view_cash_flow_branch'])
            ->middleware('permission:trial_balance_view_all');  //Cash Flow monthly



        //SAVINGS Routes
        Route::post('/admin/get_account', [SavingsController::class, 'get_account'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/view_savings_branch', [SavingsController::class, 'view_savings_branch'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/search_savings', [SavingsController::class, 'search_savings'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings_transactions/bulk_delete_savings_transactions_branch', [SavingsController::class, 'bulk_delete_savings_txn'])
            ->middleware('permission:savings_transactions_bulk_delete');
        Route::post('/savings_transactions/bulk_delete_savings_transactions_branch_post', [SavingsController::class, 'bulk_delete_savings_txn_post'])
            ->middleware('permission:savings_transactions_bulk_delete');
        Route::get('/savings/add_savings_account_branch', [SavingsController::class, 'add_savings_account_branch'])
            ->middleware('permission:savings_accounts_active');
        Route::post('/savings/add_savings_account_branch/post', [SavingsController::class, 'add_savings_account_branch_post'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/savings_charts', [SavingsController::class, 'savings_charts'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/savings_chart/get_graph/{type}', [SavingsController::class, 'savings_charts_graph'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/savings_report', [SavingsController::class, 'savings_report'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/savings_report_filter', [SavingsController::class, 'savings_report_filter'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/savings_products_report', [SavingsController::class, 'savings_products_report'])
            ->middleware('permission:savings_products_view_all');
        Route::get('/savings/savings_products_report_filter', [SavingsController::class, 'savings_products_report_filter'])
            ->middleware('permission:savings_products_view_all');
        Route::get('/savings/savings_fee_report', [SavingsController::class, 'savings_fee_report'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/cash_source/view_cash_sources', [SavingsController::class, 'view_cash_sources'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/cash_source/add_teller', [SavingsController::class, 'view_cash_sources_teller'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/cash_source/cash_source_filter', [SavingsController::class, 'cash_source_filter'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/cash_source/add_cash_source', [SavingsController::class, 'add_cash_source'])
            ->middleware('permission:savings_accounts_active');
        Route::post('/savings/cash_source/add_cash_source_post', [SavingsController::class, 'add_cash_source_post'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/cash_source/transfer_cash', [SavingsController::class, 'transfer_cash'])
            ->middleware('permission:savings_accounts_active');
        Route::post('/savings/cash_source/transfer_cash_post', [SavingsController::class, 'transfer_cash_post'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/savings/view_savings_product', [SavingsController::class, 'view_savings_product'])
            ->middleware('permission:savings_products_view_all');
        Route::get('/admin/view_savings_products', [SavingsController::class, 'view_savings_product'])
            ->middleware('permission:savings_products_view_all');
        Route::get('/savings/add_savings_product', [SavingsController::class, 'add_savings_product'])
            ->middleware('permission:savings_products_create');
        Route::get('/savings/add_savings_product/{id}', [SavingsController::class, 'add_savings_product'])
            ->middleware('permission:savings_products_edit');
        Route::post('/savings/add_savings_product_post/{id}', [SavingsController::class, 'add_savings_product_post'])
            ->middleware('permission:savings_products_edit');
        Route::post('/savings/add_savings_product_post', [SavingsController::class, 'add_savings_product_post'])
            ->middleware('permission:savings_products_create');
        Route::get('/savings/delete_savings_product/{id}', [SavingsController::class, 'deleteSavingsProduct'])
            ->middleware('permission:savings_products_edit');

        // Transaction fees per savings product
        Route::get('/savings/product/{id}/fees', [SavingsController::class, 'product_fees'])
            ->middleware('permission:savings_products_edit');
        Route::post('/savings/product/{id}/fees', [SavingsController::class, 'store_product_fee'])
            ->middleware('permission:savings_products_edit');
        Route::put('/savings/product/fee/{feeId}/update', [SavingsController::class, 'update_product_fee'])
            ->middleware('permission:savings_products_edit');
        Route::post('/savings/product/fee/{feeId}/delete', [SavingsController::class, 'delete_product_fee'])
            ->middleware('permission:savings_products_edit');
        Route::post('/savings/product/fee/{feeId}/toggle', [SavingsController::class, 'toggle_product_fee'])
            ->middleware('permission:savings_products_edit');

        // Route::resource('savings', SavingsController::class);

        Route::get('/savings/close_savings', [SavingsController::class, 'closeSavingsAccount'])
            ->middleware('permission:savings_accounts_closed');
        Route::get('/savings/delete_savings', [SavingsController::class, 'deleteSavingsAccount'])
            ->middleware('permission:savings_accounts_closed');
        Route::get('/savings/generate_savings_statement', [SavingsController::class, 'generate_savings_statement'])
            ->middleware('permission:savings_accounts_active');
        Route::post('/savings/download_savings_statement', [SavingsController::class, 'generateSavingsStatement'])
            ->middleware('permission:savings_accounts_active');

        // MyBankStatement API routes
        Route::get('/bank-statement/request/{savings_id}', [\App\Http\Controllers\MyBankStatementController::class, 'showRequestForm'])
            ->name('bank-statement.request');
        Route::post('/bank-statement/request', [\App\Http\Controllers\MyBankStatementController::class, 'requestStatement'])
            ->name('bank-statement.submit');
        Route::get('/bank-statement/status/{requestId}', [\App\Http\Controllers\MyBankStatementController::class, 'checkStatus'])
            ->name('bank-statement.status');
        Route::get('/bank-statement/feedback/{requestId}', [\App\Http\Controllers\MyBankStatementController::class, 'getFeedback'])
            ->name('bank-statement.feedback');
        Route::post('/bank-statement/confirm', [\App\Http\Controllers\MyBankStatementController::class, 'confirmStatement'])
            ->name('bank-statement.confirm');
        Route::get('/bank-statement/download/{ticketNo}/{format}', [\App\Http\Controllers\MyBankStatementController::class, 'downloadStatement'])
            ->name('bank-statement.download');
        Route::get('/bank-statement/banks', [\App\Http\Controllers\MyBankStatementController::class, 'getActiveBanks'])
            ->name('bank-statement.banks');



        Route::get('/savings_transactions/view_savings_transactions_branch', [SavingsController::class, 'view_savings_transactions_branch'])
            ->middleware('permission:savings_transactions_active');
        Route::get('/savings_transactions/view_savings_transactions_filter', [SavingsController::class, 'view_savings_transactions_filter'])
            ->middleware('permission:savings_transactions_active');
        Route::post('/savings_transactions/add_bulk_transactions_post', [SavingsController::class, 'add_bulk_transactions_post'])
            ->middleware('permission:savings_transactions_active');
        Route::get('/savings_transactions/add_bulk_transactions', [SavingsController::class, 'add_bulk_transactions'])
            ->middleware('permission:savings_transactions_active');

        Route::get('/savings/savings_staff_report', [SavingsController::class, 'savings_staff_report'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/admin/lookup', [AccountController::class, 'lookup'])
            ->middleware('permission:chart_of_accounts_view_all');
        Route::post('/admin/compare', [AccountController::class, 'compareExcelFiles'])
            ->middleware('permission:chart_of_accounts_view_all');

        Route::match(['get', 'post'], '/savings/add_bulk_savings_csv', [SavingsController::class, 'add_bulk_savings_csv'])
            ->middleware('permission:savings_accounts_active');
        Route::match(['get', 'post'], '/savings/bulk_import_savings_transactions', [SavingsController::class, 'bulk_import_savings_transactions'])
            ->middleware('permission:savings_transactions_active');
        Route::match(['get', 'post'], '/savings_transactions/add_bulk_transactions_csv', [SavingsController::class, 'add_bulk_transactions_csv'])
            ->middleware('permission:savings_transactions_active');
        Route::get('/importTransactions', [AccountController::class, 'importTransactions'])
            ->middleware('permission:journals_create');

        Route::get('/savings/savings_staff_report_filter', [SavingsController::class, 'savings_staff_report_filter'])
            ->middleware('permission:savings_accounts_active');
        Route::match(['get', 'post'], '/savings_transactions/approve_savings_transactions_branch', [SavingsController::class, 'approve_savings_transactions_branch'])
            ->middleware('permission:savings_transactions_active');
        Route::match(['get', 'post'], '/savings/view_savings_account', [SavingsController::class, 'view_savings_account'])
            ->middleware('permission:savings_accounts_active');
        Route::post('/savings/{savings_id}/regenerate-account-number', [SavingsController::class, 'regenerateAccountNumber'])
            ->middleware('permission:savings_accounts_active');
        Route::match(['get', 'post'], '/savings_transactions/add_transaction', [SavingsController::class, 'add_transaction'])
            ->middleware('permission:savings_transactions_active');

        Route::post('/savings/process_savings_accounts', [SavingsController::class, 'process_savings_accounts'])
            ->name('process_savings_accounts')
            ->middleware('permission:savings_accounts_active');
        Route::post('/savings_transactions/process_savings_transactions', [SavingsController::class, 'process_savings_transactions'])
            ->name('process_savings_transactions')
            ->middleware('permission:savings_transactions_active');






        //PAYROLL Routes
        Route::get('/payroll/view_payroll_branch', [PayrollController::class, 'view_payroll_branch'])
            ->middleware('permission:payroll_view_all');
        Route::get('/payroll/view_staff_payroll?payroll_staff_id[]=staff_66320', [PayrollController::class, 'view_staff_payroll'])
            ->middleware('permission:payroll_view');
        Route::get('/payroll/select_staff', [PayrollController::class, 'select_staff'])
            ->middleware('permission:payroll_view_all');
        Route::get('/payroll/add_payroll?staff_id=66320&submit=submit', [PayrollController::class, 'add_payroll'])
            ->middleware('permission:payroll_create');
        Route::get('/payroll/payroll_report', [PayrollController::class, 'payroll_report'])
            ->middleware('permission:payroll_generate_report');



        //EXPENSE Routes
        Route::get(
            '/expenses/view_expenses_branch',
            [ExpenseController::class, 'view_expenses_branch']
        )->middleware('permission:expenses_view_all');
        Route::match(
            ['get', 'post'],
            '/expenses/add_expense',
            [ExpenseController::class, 'add_expense']
        )->middleware('permission:expenses_create');

        //Fixed Deposit Routes
        Route::match(['get', 'post'], '/fixed-deposits/bulk_upload_csv', [HomeController::class, 'add_bulk_fixed_deposit_csv'])
            ->middleware('permission:fixed_deposits_create');
        Route::get('/fixed-deposits/add', [FixedDepositController::class, 'create'])
            ->middleware('permission:fixed_deposits_create');
        Route::get('/fixed-deposits', [FixedDepositController::class, 'index'])
            ->name('fixed-deposits.index')
            ->middleware('permission:fixed_deposits_view_all');
        Route::get('/fixed-deposits/{id}', [FixedDepositController::class, 'show'])
            ->name('fixed-deposits.show')
            ->middleware('permission:fixed_deposits_view');
        Route::get('/liquidate-fixed-deposits/{id}', [FixedDepositController::class, 'liquidateFixedDeposit'])
            ->name('fixed-deposits.liquidate')
            ->middleware('permission:fixed_deposits_liquidate');
        Route::post('/fixed-deposits/add', [FixedDepositController::class, 'store'])
            ->name('fixed-deposits.store')
            ->middleware('permission:fixed_deposits_create');
        Route::resource('fixed_deposits', FixedDepositController::class)
            ->middleware('permission:fixed_deposits_view_all');



        //Placement Deposit Routes
        Route::get('/placement/add', [PlacementController::class, 'create'])
            ->name('placement.create')
            ->middleware('permission:fixed_deposits_create');
        Route::get('/placement', [PlacementController::class, 'index'])
            ->name('placement.index')
            ->middleware('permission:fixed_deposits_view_all');
        Route::get('/placement/{id}', [PlacementController::class, 'show'])
            ->name('placement.show')
            ->middleware('permission:fixed_deposits_view');
        Route::post('/placement/add', [PlacementController::class, 'store'])
            ->name('placement.store')
            ->middleware('permission:fixed_deposits_create');
        Route::post('/placement/{id}/liquidate', [PlacementController::class, 'liquidate'])
            ->name('placement.liquidate')
            ->middleware('permission:fixed_deposits_liquidate');
        Route::resource('placement', PlacementController::class)
            ->except(['create', 'index', 'show', 'store'])
            ->middleware('permission:fixed_deposits_view_all');

        //Target Savings Deposit Routes
        Route::post('/target-savings/add', [TargetSavingsController::class, 'store'])
            ->name('target-savings.store')
            ->middleware('permission:savings_accounts_active');
        Route::get('/target-savings/add', [TargetSavingsController::class, 'create'])
            ->middleware('permission:savings_accounts_active');
        Route::get('/target-savings/{id}', [TargetSavingsController::class, 'show'])
            ->name('target-savings.show')
            ->middleware('permission:savings_accounts_active');
        Route::post('/target-savings/topup/{id}', [TargetSavingsController::class, 'top_up_savings'])
            ->name('target-savings.topup')
            ->middleware('permission:savings_transactions_active');
        Route::post('/target-savings/liquidate/{id}', [TargetSavingsController::class, 'liquidate'])
            ->name('target-savings.liquidate')
            ->middleware('permission:savings_transactions_active');
        Route::get('/target-savings', [TargetSavingsController::class, 'index'])
            ->name('target-savings.index')
            ->middleware('permission:savings_accounts_active');
        Route::delete('/target-savings/delete/{id}', [TargetSavingsController::class, 'destroy'])
            ->name('target-savings.destroy')
            ->middleware('permission:delete_target_savings');
        Route::resource('target-savings', TargetSavingsController::class)
            ->except(['index', 'store', 'show', 'destroy'])
            ->middleware('permission:savings_accounts_active');

        Route::post('treasury_bills/{id}/redeem', [TreasuryBillController::class, 'redeem'])
            ->name('treasury_bills.redeem')
            ->middleware('permission:treasury_bills_mature');
        Route::post('treasury_bills/{id}/liquidate', [TreasuryBillController::class, 'liquidate'])
            ->name('treasury_bills.liquidate')
            ->middleware('permission:treasury_bills_liquidate');
        Route::resource('treasury_bills', TreasuryBillController::class)
            ->middleware('permission:treasury_bills_view_all');



        Route::get('/admin/add_expense_type', [ExpenseController::class, 'add_expense_type'])->name('admin.add_expense_type')
            ->middleware('permission:expense_types_create');
        Route::get('/admin/add_expense_type/{id}', [ExpenseController::class, 'add_expense_type'])->name('admin.edit_expense_type')
            ->middleware('permission:expense_types_edit');
        Route::get('/admin/delete_expense_type/{id}', [ExpenseController::class, 'delete_expense_type'])
            ->middleware('permission:expense_types_delete');
        Route::post('/admin/add_expense_type', [ExpenseController::class, 'add_expense_type'])->name('admin.add_expense_type.post')
            ->middleware('permission:expense_types_create');
        Route::post('/admin/add_expense_type/{id}', [ExpenseController::class, 'add_expense_type'])->name('admin.edit_expense_type.post')
            ->middleware('permission:expense_types_edit');

        Route::get(
            '/admin/view_expense_types',
            [ExpenseController::class, 'view_expense_types']
        )->middleware('permission:expense_types_view_all');


        //Fixed Assets
        Route::get('/fixed-assets', [FixedAssetController::class, 'index'])
            ->name('fixed-assets.index')
            ->middleware('permission:assets_view_all');

        Route::get('/fixed-assets/export', [FixedAssetController::class, 'export'])
            ->name('fixed-assets.export')
            ->middleware('permission:assets_view_all');

        Route::match(['get', 'post'], '/fixed-assets/import', [FixedAssetController::class, 'upload'])
            ->name('assets.import.upload')
            ->middleware('permission:assets_create');

        Route::get('/fixed-assets/create', [FixedAssetController::class, 'create'])
            ->name('fixed-assets.create')
            ->middleware('permission:assets_create');

        Route::post('/fixed-assets', [FixedAssetController::class, 'store'])
            ->name('fixed-assets.store')
            ->middleware('permission:assets_create');

        Route::get('/fixed-assets/{fixedAsset}', [FixedAssetController::class, 'show'])
            ->name('fixed-assets.show')
            ->middleware('permission:assets_view');

        Route::get('/fixed-assets/{fixedAsset}/edit', [FixedAssetController::class, 'edit'])
            ->name('fixed-assets.edit')
            ->middleware('permission:assets_edit');

        Route::put('/fixed-assets/{fixedAsset}', [FixedAssetController::class, 'update'])
            ->name('fixed-assets.update')
            ->middleware('permission:assets_edit');

        Route::post('/fixed-assets/{fixedAsset}', [FixedAssetController::class, 'update'])
            ->name('fixed-assets.update-post')
            ->middleware('permission:assets_edit');

        Route::delete('/fixed-assets/{fixedAsset}', [FixedAssetController::class, 'destroy'])
            ->name('fixed-assets.destroy')
            ->middleware('permission:assets_edit');

        Route::post('/fixed-assets/{fixedAsset}/dispose', [FixedAssetController::class, 'dispose'])
            ->name('fixed-assets.dispose')
            ->middleware('permission:assets_retire');

        // Asset Management Types
        Route::get('/admin/view_asset_management_types', [FixedAssetController::class, 'viewAssetManagementTypes'])
            ->name('asset-management-types.index');

        Route::match(['get', 'post'], '/admin/add_asset_management_type/{id?}', [FixedAssetController::class, 'addAssetManagementType'])
            ->name('asset-management-types.add')
            ->middleware('permission:assets_create');

        Route::get('/admin/delete_asset_management_type/{id}', [FixedAssetController::class, 'deleteAssetManagementType'])
            ->name('asset-management-types.delete');




        Route::get(
            '/admin/view_other_income_types',
            [ExpenseController::class, 'view_other_income_types']
        )->middleware('permission:expense_types_view_all');


        Route::get(
            '/expenses/add_bulk_expenses_csv',
            [ExpenseController::class, 'add_bulk_expenses_csv']
        )->middleware('permission:expenses_create');




        //REPORT Routes
        Route::get(
            '/reports/balance_due_report',
            [ReportController::class, 'balance_due_report']
        )->middleware('permission:reports_generate_loan_report');

        Route::get(
            '/reports/view_collections_report_branch',
            [ReportController::class, 'view_collections_report_branch']
        )->middleware('permission:reports_generate_loan_report');
        Route::get(
            '/reports/collector_report',
            [ReportController::class, 'collector_report']
        )->middleware('permission:reports_generate_loan_report');
        Route::get(
            '/reports/credit-team-performance',
            [ReportController::class, 'credit_team_performance']
        )->middleware('permission:reports_view_all');
        Route::get(
            '/reports/disbursement_report',
            [ReportController::class, 'disbursement_report']
        )->middleware('permission:reports_generate_loan_report');
        Route::get(
            '/reports/fees_report',
            [ReportController::class, 'fees_report']
        )->middleware('permission:reports_generate_loan_report');
        Route::get(
            '/reports/monthly_report',
            [ReportController::class, 'monthly_report']
        )->middleware('permission:reports_view_all');
        Route::get(
            '/reports/outstanding_report',
            [ReportController::class, 'outstanding_report']
        )->middleware('permission:reports_generate_loan_report');
        Route::get(
            '/reports/at_a_glance',
            [ReportController::class, 'at_a_glance']
        )->middleware('permission:reports_view_all');
        Route::get('/reports/portfolio_at_risk', [ReportController::class, 'portfolio_at_risk'])
            ->middleware('permission:reports_generate_loan_report');
        Route::get(
            '/reports/all_entries',
            [ReportController::class, 'all_entries']
        )->middleware('permission:reports_view_all');




        //STAFF Routes
        Route::get(
            '/staff/view_staff_account',
            [StaffController::class, 'view_staff_account']
        )->middleware('permission:staff_view_all');

        Route::get(
            '/staff/import_staff_template',
            [StaffController::class, 'downloadImportTemplate']
        )->middleware('permission:staff_create');

        Route::post(
            '/staff/import_staff',
            [StaffController::class, 'importStaff']
        )->middleware('permission:staff_create');
        Route::post(
            '/staff/add_staff_account',
            [StaffController::class, 'add_staff_account_post']
        )->middleware('permission:staff_create');

        Route::get(
            '/staff/add_staff_account',
            [StaffController::class, 'add_staff_account']
        )->middleware('permission:staff_create');

        Route::get(
            '/staff/reset_password/{id}',
            [StaffController::class, 'reset_password']
        )->middleware('permission:staff_reset_password');

        Route::match(
            ['get', 'post'],
            '/admin/add_staff_role_account',
            [StaffController::class, 'add_staff_role_account']
        )->middleware('permission:staff_roles_create');
        Route::match(
            ['get', 'post'],
            '/admin/add_staff_role_account/{edit}/{staff_id}',
            [StaffController::class, 'add_staff_role_account']
        )->middleware('permission:staff_roles_edit');

        Route::match(
            ['get', 'post'],
            '/admin/edit_staff_role_permissions_account/{id}',
            [StaffController::class, 'edit_staff_role_permissions_account']
        )->middleware('permission:staff_roles_assign_permissions');

        Route::get(
            '/staff/delete_staff/{id}',
            [StaffController::class, 'delete_staff']
        )->middleware('permission:staff_delete');


        Route::get(
            '/staff/edit_staff_account/{id}',
            [StaffController::class, 'editStaff']
        )->middleware('permission:staff_edit');
        Route::post(
            '/staff/add_staff_account/{id}',
            [StaffController::class, 'update']
        )->middleware('permission:staff_edit');
        Route::get(
            '/admin/view_staff_roles_account',
            [StaffController::class, 'view_staff_roles_account']
        )->middleware('permission:staff_roles_view_all');
        Route::get(
            '/admin/view_loan_officers',
            [StaffController::class, 'view_staff_account']
        )->middleware('permission:staff_view_all');

        Route::get(
            '/staff/staff_email_notifications',
            [StaffController::class, 'staff_email_notifications']
        )->middleware('permission:email_view_all');
        Route::get(
            '/admin/audit_management/view_audit_management',
            [StaffController::class, 'view_audit_management']
        )->middleware('permission:staff_view_audit_logs');
        Route::post(
            '/admin/audit_management/process_audit_management',
            [StaffController::class, 'process_audit_management']
        )->middleware('permission:staff_view_audit_logs');
        Route::get(
            '/admin/audit_management/get_deleted_record',
            [StaffController::class, 'get_deleted_record']
        )->middleware('permission:staff_view_audit_logs');


        //CALENDAR
        Route::get(
            '/calendar/view_calendar',
            [CalenderController::class, 'index']
        )->middleware('permission:calendar_view_all');
        Route::get(
            '/events',
            [CalenderController::class, 'events']
        )->middleware('permission:calendar_view_all');

        Route::get(
            '/admin/email/add_email_account',
            [CalenderController::class, 'add_email_account']
        )->middleware('permission:email_create_template');
        Route::match(['get', 'post'], '/calendar/add_event', [CalenderController::class, 'showForm'])->name('calendar.form')
            ->middleware('permission:calendar_create_event');

        Route::match(['get', 'post'], '/admin/add_custom_field', [AdminController::class, 'add_custom_field'])
            ->middleware('permission:custom_fields_create');
        Route::match(['get', 'post'], '/admin/view_custom_fields', [AdminController::class, 'view_custom_fields'])
            ->middleware('permission:custom_fields_view_all');
        Route::match(['get', 'post'], '/admin/reorder_custom_fields', [AdminController::class, 'reorder_custom_fields'])
            ->middleware('permission:custom_fields_configure');

        Route::post('/calendar/add_event', [CalenderController::class, 'submitForm'])->name('calendar.submit')
            ->middleware('permission:calendar_create_event');


        //Collections
        Route::get(
            '/collection_sheets/manage_daily_collection_sheet',
            [CollectionController::class, 'manage_daily_collection_sheet']
        )->middleware('permission:collections_view_all');

        Route::match(
            ['get', 'post'],
            '/collection_sheets/edit_collection_sheet/{loanId}',
            [CollectionController::class, 'edit_collection_sheet']
        )->middleware('permission:collections_edit');

        Route::post(
            '/collection_sheets/edit_collection_sheet/{loanId}/merge',
            [CollectionController::class, 'merge_collection_sheet_schedules']
        )->name('collection_sheets.merge')
            ->middleware('permission:collections_edit');

        Route::post(
            '/collection_sheets/edit_collection_sheet/{loanId}/restructure',
            [CollectionController::class, 'restructure_schedule']
        )->name('collection_sheets.restructure')
            ->middleware('permission:collections_edit');

        Route::post(
            '/collection_sheets/edit_collection_sheet/{loanId}/bulk-adjust',
            [CollectionController::class, 'bulkAdjustFromCsv']
        )->name('collection_sheets.bulk_adjust')
            ->middleware('permission:collections_edit');

        Route::get(
            '/collection_sheets/schedule-adjustment-template',
            [CollectionController::class, 'downloadAdjustmentTemplate']
        )->name('collection_sheets.adjustment_template');

        Route::post(
            '/view_collection_sheet_template',
            [CollectionController::class, 'viewCollectionSheetTemplate']
        )->name('view_collection_sheet_template')
            ->middleware('permission:collections_view_all');
        Route::get('loan-collection-sheet', [CollectionController::class, 'processCollectionSheet'])->name('process.collection.sheet')
            ->middleware('permission:collections_view_all');
        Route::get('loan-collection-sheet/download-csv', [CollectionController::class, 'downloadCSV'])->name('download.csv')
            ->middleware('permission:collections_export_collection_sheet');
        Route::get('loan-collection-sheet/download-excel', [CollectionController::class, 'downloadExcel'])->name('download.excel')
            ->middleware('permission:collections_export_collection_sheet');
        Route::get('loan-collection-sheet/print', [CollectionController::class, 'printSheet'])->name('print.sheet')
            ->middleware('permission:collections_print_collection_sheet');

        Route::get('/charts/getLoanData', [HomeController::class, 'getLoanReleasedData'])->name('charts.getLoanData');

        Route::get('/admin/gl-mapping', [ActionGlMappingController::class, 'index'])->name('gl.mapping.index')
            ->middleware('permission:gl_mappings_view_all');
        Route::post('/admin/gl-mapping', [ActionGlMappingController::class, 'store'])->name('gl.mapping.store')
            ->middleware('permission:gl_mappings_create');

        Route::get('/admin/system-params', [SystemParamController::class, 'index'])->name('system-params.index')
            ->middleware('permission:gl_mappings_view_all');
        Route::put('/admin/system-params', [SystemParamController::class, 'update'])->name('system-params.update')
            ->middleware('permission:gl_mappings_create');

        Route::get('/admin/ipo_subscriptions', [OfferSubscriptionController::class, 'index'])->name('ipo-subscriptions.index')
            ->middleware('permission:ipo_subscriptions_view_all');
        Route::post('/admin/ipo_subscriptions/{offerSubscription}/cancel', [OfferSubscriptionController::class, 'cancel'])->name('ipo-subscriptions.cancel')
            ->middleware('permission:ipo_subscriptions_cancel');




        Route::get('/businesses/create-mifos/{id}', [BusinessController::class, 'create_mifos'])
            ->middleware('permission:borrowers_edit');
        Route::post('/businesses/create-anp/{id}', [BusinessController::class, 'create_anp'])
            ->middleware('permission:borrowers_edit');
        Route::post('/businesses/approve_business/{id}', [BusinessController::class, 'approve_business'])
            ->middleware('permission:borrowers_approve');
        Route::post('/businesses/documents/{docId}/verify', [BusinessController::class, 'verifyDocument'])->name('businesses.documents.verify')
            ->middleware('permission:borrowers_approve');
        Route::post('/businesses/reject_business/{id}', [BusinessController::class, 'reject_business'])
            ->middleware('permission:borrowers_approve');
        Route::get('/businesses/getanptoken', [BusinessController::class, 'get_anp_token'])
            ->middleware('permission:borrowers_view_all');

        Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index')
            ->middleware('permission:borrowers_view_all');
        Route::get('/businesses/{id}', [BusinessController::class, 'show'])->name('businesses.show')
            ->middleware('permission:borrowers_view_profile');
        Route::match(['get', 'post'], '/businesses/edit/{id}', [BusinessController::class, 'edit'])->name('businesses.edit')
            ->middleware('permission:borrowers_edit');
        Route::get('/business/export', [BusinessController::class, 'exportBusiness'])->name('business.export')
            ->middleware('permission:borrowers_export_data');

        Route::post('/businesses/{id}/remarks', [BusinessController::class, 'addRemark'])->name('businesses.remarks')
            ->middleware('permission:borrowers_edit');
        Route::post('/businesses/{id}/send-password-reset-link', [BusinessController::class, 'sendBorrowerPasswordResetLink'])->name('businesses.send-password-reset-link')
            ->middleware('permission:borrowers_edit');
        Route::get('/businesses/{id}/savings', [BusinessController::class, 'savingsIndex'])->name('businesses.savings')
            ->middleware('permission:savings_accounts_active');
        Route::post('/businesses/{id}/savings', [BusinessController::class, 'savingsStore'])->name('businesses.savings.store')
            ->middleware('permission:savings_accounts_active');
        Route::post('/businesses/{id}/sub-accounts', [BusinessController::class, 'subAccountsStore'])->name('businesses.sub-accounts.store')
            ->middleware('permission:savings_accounts_active');
        Route::post('/businesses/{id}/savings/link', [BusinessController::class, 'linkBusinessSavings'])->name('businesses.savings.link')
            ->middleware('permission:savings_accounts_active');
        Route::post('/businesses/{id}/savings/unlink', [BusinessController::class, 'unlinkBusinessSavings'])->name('businesses.savings.unlink')
            ->middleware('permission:savings_accounts_active');
        Route::get('/businesses/{id}/terminals', [BusinessController::class, 'terminalsIndex'])->name('businesses.terminals')
            ->middleware('permission:borrowers_view_profile');
        Route::post('/businesses/{id}/detach-sub-account', [BusinessController::class, 'detachSubAccountFromTerminal'])->name('businesses.detach-sub-account.store')
            ->middleware('permission:savings_accounts_active');
        Route::get('/businesses/{id}/reassign-savings', [BusinessController::class, 'reassignSavingsForm'])->name('businesses.reassign-savings')
            ->middleware('permission:savings_accounts_active');
        Route::post('/businesses/{id}/reassign-savings', [BusinessController::class, 'reassignSavingsStore'])->name('businesses.reassign-savings.store')
            ->middleware('permission:savings_accounts_active');
        Route::post('/businesses/{id}/reassign-sub-account', [BusinessController::class, 'reassignSubAccountStore'])->name('businesses.reassign-sub-account.store')
            ->middleware('permission:savings_accounts_active');
        Route::get('/businesses/{id}/transactions', [BusinessController::class, 'transactionsIndex'])->name('businesses.transactions')
            ->middleware('permission:borrowers_view_profile');

        Route::get('/terminals/transactions', [TerminalController::class, 'transactions'])->name('terminals.transactions')
            ->middleware('permission:borrowers_view_all');
        Route::get('/terminals/{terminal}/transactions', [TerminalController::class, 'transactions'])->name('terminals.transactions.show')
            ->middleware('permission:borrowers_view_profile');
        Route::get('/terminals/assign', [TerminalController::class, 'assign'])->name('terminals.assign')
            ->middleware('permission:borrowers_edit');
        Route::post('/terminals/assign', [TerminalController::class, 'assignStore'])->name('terminals.assign.store')
            ->middleware('permission:borrowers_edit');

        // Terminal-centric savings sub-account lifecycle (mint+assign / attach existing / detach).
        Route::get('/terminals/{terminal}/sub-accounts', [TerminalController::class, 'subAccounts'])->name('terminals.sub-accounts')
            ->middleware('permission:savings_accounts_active');
        Route::post('/terminals/{terminal}/sub-accounts', [TerminalController::class, 'subAccountStore'])->name('terminals.sub-accounts.store')
            ->middleware('permission:savings_accounts_active');
        Route::post('/terminals/{terminal}/sub-accounts/attach', [TerminalController::class, 'subAccountAttach'])->name('terminals.sub-accounts.attach')
            ->middleware('permission:savings_accounts_active');
        Route::post('/terminals/{terminal}/sub-accounts/detach', [TerminalController::class, 'subAccountDetach'])->name('terminals.sub-accounts.detach')
            ->middleware('permission:savings_accounts_active');

        Route::resource('/terminals', TerminalController::class)
            ->middleware('permission:borrowers_view_all');



        //REPORTS

        // routes/web.php
        Route::get('/reports/individual_customers', [ReportController::class, 'individualCustomers'])->name('reports.individual_customers')
            ->middleware('permission:reports_view_all');
        Route::get('/reports/individual_customers/data', [ReportController::class, 'getIndividualCustomers'])->name('reports.individual_customers.data')
            ->middleware('permission:reports_view_all');
        Route::get('/reports/corporate_customers', [ReportController::class, 'corporateCustomers'])->name('corporate.customers.index')
            ->middleware('permission:reports_view_all');
        Route::get('/reports/corporate_customers/data', [ReportController::class, 'getCorporateCustomers'])->name('corporate.customers.data')
            ->middleware('permission:reports_view_all');
        // Accounts All Reports
        Route::get('/reports/accounts', [ReportController::class, 'accounts'])->name('reports.accounts')
            ->middleware('permission:reports_generate_savings_report');
        Route::get('/reports/accounts/data', [ReportController::class, 'getAccountsData'])->name('reports.accounts.data')
            ->middleware('permission:reports_generate_savings_report');

        // Fixed Deposit Reports
        Route::get('/reports/fixed-deposits', [ReportController::class, 'fixedDeposits'])->name('reports.fixed_deposits')
            ->middleware('permission:reports_generate_financial_report');
        Route::get('/reports/fixed-deposits/data', [ReportController::class, 'getFixedDepositsData'])->name('reports.fixed_deposits.data')
            ->middleware('permission:reports_generate_financial_report');

        Route::get('/reports/callover', [ReportController::class, 'callover'])->name('reports.callover')
            ->middleware('permission:reports_generate_loan_report');
        Route::get('/reports/callover/data', [ReportController::class, 'getCalloverData'])->name('reports.callover.data')
            ->middleware('permission:reports_generate_loan_report');

        // ICAD Report
        Route::get('/reports/icad', [ReportController::class, 'icad'])->name('reports.icad')
            ->middleware('permission:reports_generate_financial_report');
        Route::get('/reports/icad/data', [ReportController::class, 'getIcadData'])->name('reports.icad.data')
            ->middleware('permission:reports_generate_financial_report');

        Route::get('/reports/end_of_day_transactions', [ReportController::class, 'endOfDayTransactions'])->name('reports.end_of_day_transactions');
        Route::get('/reports/end_of_day_transactions/data', [ReportController::class, 'getEndOfDayTransactionsData'])->name('reports.end_of_day_transactions.data');
        Route::get('/reports/end_of_day_transactions/export-csv', [ReportController::class, 'exportEndOfDayTransactionsCsv'])->name('reports.end_of_day_transactions.csv');

        Route::get('/transactions/global', [AccountController::class, 'globalTransactions'])->name('transactions.global');
        Route::get('/transactions/view_transaction', [AccountController::class, 'viewTransaction'])->name('transactions.view');

        Route::get('/reports/disbursed_loans_report', [ReportController::class, 'disbursedLoans'])->name('reports.disbursed_loans')
            ->middleware('permission:reports_generate_loan_report');
        Route::get('/reports/disbursed_loans_report/data', [ReportController::class, 'disbursedLoansData'])->name('reports.disbursed_loans.data')
            ->middleware('permission:reports_generate_loan_report');

        // routes/web.php
        Route::get('/reports/par_report', [ReportController::class, 'parReport'])->name('reports.par_report')
            ->middleware('permission:reports_generate_loan_report');
        Route::match(['get', 'post'], '/reports/par_report/data', [ReportController::class, 'getParReportData'])->name('reports.par_report.data')
            ->middleware('permission:reports_generate_loan_report');

        Route::get('/reports/loan_provisioning_report', [ReportController::class, 'loanProvisioningReport'])->name('reports.loan_provisioning_report')
            ->middleware('permission:reports_generate_loan_report');
        Route::match(['get', 'post'], '/reports/loan_provisioning_report/data', [ReportController::class, 'getLoanProvisioningData'])->name('reports.loan_provisioning_report.data')
            ->middleware('permission:reports_generate_loan_report');
        Route::post('/reports/loan_provisioning_report/flush-cache', [ReportController::class, 'flushLoanProvisioningCache'])->name('reports.loan_provisioning_report.flush')
            ->middleware('permission:reports_generate_loan_report');
        Route::get('/reports/loan_provisioning_report/summary', [ReportController::class, 'getLoanProvisioningSummary'])->name('reports.loan_provisioning_report.summary')
            ->middleware('permission:reports_generate_loan_report');
        Route::get('/reports/loan_provisioning_report/rebuild-status', [ReportController::class, 'getLoanProvisioningRebuildStatus'])->name('reports.loan_provisioning_report.rebuild_status')
            ->middleware('permission:reports_generate_loan_report');

        Route::get('/admin/schedule-anomaly/preview', [ScheduleAnomalyController::class, 'preview'])->name('schedule-anomaly.preview');
        Route::post('/admin/schedule-anomaly/persist', [ScheduleAnomalyController::class, 'persist'])->name('schedule-anomaly.persist')
            ->middleware('permission:loans_manage_schedules');


        Route::get('/admin/log-viewer', [AdminController::class, 'log_file'])->middleware(['auth', 'permission:account_settings_view_logs']);
        Route::post('/admin/log-viewer/clear', [AdminController::class, 'clear'])->name('admin.clear-log')
            ->middleware('permission:account_settings_view_logs');


        Route::match(['get', 'post'], '/bill-providers/create/{id}', [BillsController::class, 'create'])
            ->middleware('permission:account_settings_edit_company_info');
        Route::match(['get', 'post'], '/bill-providers/create', [BillsController::class, 'create'])->name('bills_providers.create')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/bill-providers/destroy', [BillsController::class, 'destroy'])->name('bills_providers.destroy')
            ->middleware('permission:account_settings_edit_company_info');
        Route::match(['get', 'post'], '/bill-providers', [BillsController::class, 'index'])->name('bills_providers.index')
            ->middleware('permission:account_settings_view_logs');

        Route::post('/bills_providers/{id}/fund', [BillsController::class, 'fundProvider'])
            ->name('bills_providers.fund')
            ->middleware('permission:account_settings_edit_company_info');

        Route::get('/bill-routing', [BillRoutingController::class, 'index'])->name('bill_routing.index')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/bill-routing', [BillRoutingController::class, 'update'])->name('bill_routing.update')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/bill-routing/vends/{id}/requery', [BillRoutingController::class, 'requery'])->name('bill_routing.requery')
            ->whereNumber('id')
            ->middleware('permission:account_settings_edit_company_info');

        Route::get('/ngx/gl-mapping', [NgxGlMappingController::class, 'edit'])->name('ngx.gl_mapping.edit')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/ngx/gl-mapping', [NgxGlMappingController::class, 'update'])->name('ngx.gl_mapping.update')
            ->middleware('permission:account_settings_edit_company_info');

        Route::post('/admin/open-business', [SystemController::class, 'openBusinessDay'])->name('business.open')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/admin/close-business', [SystemController::class, 'closeBusinessDay'])->name('business.close')
            ->middleware('permission:account_settings_edit_company_info');
        Route::get('/admin/rollback-business', [SystemController::class, 'rollbackToPreviousBusinessDay'])->name('business.rollback')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/admin/rollback-business/backup', [SystemController::class, 'backupRollbackTables'])->name('business.rollback.backup')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/admin/rollback-business', [SystemController::class, 'runRollbackToBusinessDay'])->name('business.rollback.run')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/admin/rollback-business/delete', [SystemController::class, 'deleteRollbackBackup'])->name('business.rollback.delete')
            ->middleware('permission:account_settings_edit_company_info');
        Route::post('/admin/rollback-business/bulk-delete', [SystemController::class, 'bulkDeleteRollbackBackups'])->name('business.rollback.bulk-delete')
            ->middleware('permission:account_settings_edit_company_info');
        Route::get('/admin/rollback-business/download', [SystemController::class, 'downloadRollbackBackup'])->name('business.rollback.download');
        Route::get('/admin/rollback-business/backup-status', [SystemController::class, 'backupJobStatus'])->name('business.rollback.backup-status');
        Route::get('/admin/controller-catalog', [SystemController::class, 'controllerCatalog'])->name('admin.controller-catalog')
            ->middleware('permission:account_settings_view_logs');
        Route::post('/loans/{loan}/close', [LoanController::class, 'closeLoan'])
            ->name('loans.close')
            ->middleware('permission:loans_write_off_loans');
        Route::match(['get', 'post'], '/loans/close', [LoanController::class, 'closeBulkLoan'])
            ->middleware('permission:loans_write_off_loans');

        Route::get('/export/customers', [SystemController::class, 'export_customers'])->name('customers.export')
            ->middleware('permission:reports_export_data');
        Route::get('/export/par_report', [SystemController::class, 'export_par_report'])->name('par.report')
            ->middleware('permission:reports_export_data');
        Route::get('/export/loan_provisioning_report', [SystemController::class, 'export_loan_provisioning_report'])->name('loan_provisioning.export')
            ->middleware('permission:reports_export_data');
        Route::get('/export/export_fixed_deposit', [SystemController::class, 'export_fixed_deposit'])->name('fixed_deposits.export')
            ->middleware('permission:reports_export_data');

        // In-App Bot admin
        Route::get('/admin/bot', [InAppBotAdminController::class, 'index'])->name('admin.bot.index')
            ->middleware('permission:whatsapp_bot_manage');
        Route::get('/admin/bot/chat/{borrowerId}', [InAppBotAdminController::class, 'chat'])->name('admin.bot.chat')
            ->middleware('permission:whatsapp_bot_manage');
        Route::post('/admin/bot/clear-session', [InAppBotAdminController::class, 'clearSession'])->name('admin.bot.clear-session')
            ->middleware('permission:whatsapp_bot_manage');

        // Rex AI (MCP Server) test interface
        Route::get('/admin/bot/ai/{borrowerId}', [InAppBotAdminController::class, 'aiChat'])->name('admin.bot.ai')
            ->middleware('permission:whatsapp_bot_manage');
        Route::post('/admin/bot/ai-stream', [InAppBotAdminController::class, 'aiStream'])->name('admin.bot.ai-stream')
            ->middleware('permission:whatsapp_bot_manage');
        Route::post('/admin/bot/ai-clear', [InAppBotAdminController::class, 'aiClear'])->name('admin.bot.ai-clear')
            ->middleware('permission:whatsapp_bot_manage');

        // Bot simulator (debug/testing — no real messages sent)
        Route::get('/admin/bot/simulate', [BotDebugController::class, 'page'])->name('admin.bot.simulate.page')
            ->middleware('permission:whatsapp_bot_manage');
        Route::post('/admin/bot/simulate', [BotDebugController::class, 'simulate'])->name('admin.bot.simulate')
            ->middleware('permission:whatsapp_bot_manage');

        // Security Questions management
        Route::get('/admin/security-questions', [AdminSecurityQuestionController::class, 'index'])->name('admin.security-questions.index')
            ->middleware('permission:security_questions_manage');
        Route::post('/admin/security-questions', [AdminSecurityQuestionController::class, 'store'])->name('admin.security-questions.store')
            ->middleware('permission:security_questions_manage');
        Route::put('/admin/security-questions/{securityQuestion}', [AdminSecurityQuestionController::class, 'update'])->name('admin.security-questions.update')
            ->middleware('permission:security_questions_manage');
        Route::post('/admin/security-questions/{securityQuestion}/toggle', [AdminSecurityQuestionController::class, 'toggle'])->name('admin.security-questions.toggle')
            ->middleware('permission:security_questions_manage');
        Route::delete('/admin/security-questions/{securityQuestion}', [AdminSecurityQuestionController::class, 'destroy'])->name('admin.security-questions.destroy')
            ->middleware('permission:security_questions_manage');

        // WhatsApp admin
        Route::get('/admin/whatsapp', [WhatsAppAdminController::class, 'index'])->name('admin.whatsapp.index')
            ->middleware('permission:whatsapp_manage');
        Route::post('/admin/whatsapp/send', [WhatsAppAdminController::class, 'send'])->name('admin.whatsapp.send')
            ->middleware('permission:whatsapp_manage');
        Route::post('/admin/whatsapp/templates', [WhatsAppAdminController::class, 'createTemplate'])->name('admin.whatsapp.templates.create')
            ->middleware('permission:whatsapp_manage');
        Route::post('/admin/whatsapp/send-text', [WhatsAppAdminController::class, 'sendText'])->name('admin.whatsapp.send-text')
            ->middleware('permission:whatsapp_manage');
        Route::post('/admin/whatsapp/clear-session', [WhatsAppAdminController::class, 'clearSession'])->name('admin.whatsapp.clear-session')
            ->middleware('permission:whatsapp_manage');

        Route::post('/admin/bot-faqs/preview', [BotFaqAdminController::class, 'preview'])
            ->name('admin.bot-faqs.preview')
            ->middleware('permission:account_settings_edit_company_info');
        Route::resource('/admin/bot-faqs', BotFaqAdminController::class)
            ->except(['show'])
            ->names('admin.bot-faqs')
            ->middleware('permission:account_settings_edit_company_info');

        // Debit Card Management — specific routes BEFORE /{id} wildcard
        Route::prefix('admin/cards')->name('admin.cards.')->middleware('permission:debit_cards_manage')->group(function () {
            Route::get('/',                              [\App\Http\Controllers\Admin\DebitCardController::class, 'index'])->name('index');
            Route::post('/requests',                     [\App\Http\Controllers\Admin\DebitCardController::class, 'storeRequest'])->name('requests.store');
            Route::get('/lookup-account',                [\App\Http\Controllers\Admin\DebitCardController::class, 'lookupAccount'])->name('lookup-account');
            Route::get('/inventory',                     [\App\Http\Controllers\Admin\DebitCardController::class, 'inventory'])->name('inventory');
            Route::get('/providus-supply',               [\App\Http\Controllers\Admin\DebitCardController::class, 'supplyIndex'])->name('supply');
            Route::post('/providus-supply',              [\App\Http\Controllers\Admin\DebitCardController::class, 'supplyFetch'])->name('supply.fetch');
            Route::post('/providus-supply/{id}/sync',    [\App\Http\Controllers\Admin\DebitCardController::class, 'supplySync'])->name('supply.sync');
            // Wildcard /{id} must come last
            Route::get('/{id}',                          [\App\Http\Controllers\Admin\DebitCardController::class, 'show'])->name('show');
            Route::post('/{id}/link',                    [\App\Http\Controllers\Admin\DebitCardController::class, 'linkCard'])->name('link');
            Route::post('/{id}/dispatch',                [\App\Http\Controllers\Admin\DebitCardController::class, 'dispatch'])->name('dispatch');
            Route::post('/{id}/deliver',                 [\App\Http\Controllers\Admin\DebitCardController::class, 'markDelivered'])->name('deliver');
            Route::post('/{id}/reject',                  [\App\Http\Controllers\Admin\DebitCardController::class, 'reject'])->name('reject');
            Route::post('/{id}/block',                   [\App\Http\Controllers\Admin\DebitCardController::class, 'blockCard'])->name('block');
        });

        // Operations Review — RexSave/RexVault payout approval queue (maturity, withdrawal, termination)
        Route::prefix('exit-requests')->name('admin.operations.exit_requests.')
            ->middleware('permission:fixed_deposits_mature')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\OperationsReviewController::class, 'index'])->name('index');
                Route::get('/{id}', [\App\Http\Controllers\Admin\OperationsReviewController::class, 'show'])->name('show');
                Route::post('/{id}/approve', [\App\Http\Controllers\Admin\OperationsReviewController::class, 'approve'])->name('approve');
                Route::post('/{id}/reject', [\App\Http\Controllers\Admin\OperationsReviewController::class, 'reject'])->name('reject');
            });

        // Referral Management
        Route::prefix('admin/referrals')->name('admin.referrals.')->group(function () {
            // The legacy referral-commission list is retired; keep old links working.
            Route::redirect('/', '/admin/referrals/signups');
            // The rewards list became the signup-bonus list; keep old links working.
            Route::redirect('/rewards', '/admin/referrals/signups');
            Route::get('/settings', [\App\Http\Controllers\Admin\ReferralController::class, 'settings'])
                ->name('settings')
                ->middleware('permission:referrals_manage');
            Route::post('/settings', [\App\Http\Controllers\Admin\ReferralController::class, 'updateSettings'])
                ->name('settings.update')
                ->middleware('permission:referrals_manage');
            Route::get('/signups', [\App\Http\Controllers\Admin\ReferralController::class, 'signups'])
                ->name('signups')
                ->middleware('permission:referrals_view_all');
            Route::get('/referred', [\App\Http\Controllers\Admin\ReferralController::class, 'referred'])
                ->name('referred')
                ->middleware('permission:referrals_view_all');
        });

        // Watch List (watchlisted customers + flagged transactions)
        Route::prefix('admin/watchlist')->name('admin.watchlist.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\WatchlistController::class, 'customers'])
                ->name('index')
                ->middleware('permission:watchlist_view_all');
            Route::get('/transactions', [\App\Http\Controllers\Admin\WatchlistController::class, 'transactions'])
                ->name('transactions')
                ->middleware('permission:watchlist_view_all');
            Route::post('/review', [\App\Http\Controllers\Admin\WatchlistController::class, 'review'])
                ->name('review')
                ->middleware('permission:watchlist_manage');
        });

        // Fraud Review — docs/fraud-review-screen-plan.md (rexmobileapp). Distinct
        // from Watch List above: this is the review surface for RiskEngineService's
        // automated rule engine (risk_decisions / auto-freeze), not manually
        // watchlisted customers.
        Route::prefix('admin/fraud-review')->name('admin.fraud_review.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\FraudReviewController::class, 'activity'])
                ->name('activity')
                ->middleware('permission:fraud_review_view');
            Route::get('/held', [\App\Http\Controllers\Admin\FraudReviewController::class, 'held'])
                ->name('held')
                ->middleware('permission:fraud_review_view');
            Route::post('/release', [\App\Http\Controllers\Admin\FraudReviewController::class, 'release'])
                ->name('release')
                ->middleware('permission:fraud_review_manage');
            Route::post('/reverse', [\App\Http\Controllers\Admin\FraudReviewController::class, 'reverseTransaction'])
                ->name('reverse')
                ->middleware('permission:fraud_review_manage');
            Route::get('/exceptions', [\App\Http\Controllers\Admin\FraudReviewController::class, 'exceptions'])
                ->name('exceptions')
                ->middleware('permission:fraud_review_view');
            Route::post('/exceptions/revoke', [\App\Http\Controllers\Admin\FraudReviewController::class, 'revokeException'])
                ->name('exceptions.revoke')
                ->middleware('permission:fraud_review_manage');
        });

        // Inward Suspense — inward NIP credits to POS reserved accounts that
        // rexmobileapp held on the suspense GL (wrong amount / no live invoice).
        // Every resolution needs a second person: InwardSuspenseResolutionService.
        Route::prefix('admin/inward-suspense')->name('admin.inward_suspense.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\InwardSuspenseController::class, 'index'])
                ->name('index')
                ->middleware('permission:inward_suspense_view');
            Route::get('/{id}', [\App\Http\Controllers\Admin\InwardSuspenseController::class, 'show'])
                ->name('show')->whereNumber('id')
                ->middleware('permission:inward_suspense_view');
            Route::post('/{id}/request', [\App\Http\Controllers\Admin\InwardSuspenseController::class, 'requestResolution'])
                ->name('request')->whereNumber('id')
                ->middleware('permission:inward_suspense_resolve');
            Route::post('/{id}/approve', [\App\Http\Controllers\Admin\InwardSuspenseController::class, 'approve'])
                ->name('approve')->whereNumber('id')
                ->middleware('permission:inward_suspense_approve');
            Route::post('/{id}/reject', [\App\Http\Controllers\Admin\InwardSuspenseController::class, 'reject'])
                ->name('reject')->whereNumber('id')
                ->middleware('permission:inward_suspense_approve');
        });

        // Pricing Plans (fee assigned to a borrower or a savings product)
        Route::prefix('admin/pricing-plans')->name('admin.pricing_plans.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\PricingPlanController::class, 'index'])
                ->name('index')
                ->middleware('permission:pricing_plans_view');
            Route::get('/{id}/edit', [\App\Http\Controllers\Admin\PricingPlanController::class, 'edit'])
                ->name('edit')
                ->middleware('permission:pricing_plans_view');
            Route::get('/borrowers/search', [\App\Http\Controllers\Admin\PricingPlanController::class, 'searchBorrowers'])
                ->name('search_borrowers')
                ->middleware('permission:pricing_plans_view');
            Route::post('/', [\App\Http\Controllers\Admin\PricingPlanController::class, 'store'])
                ->name('store')
                ->middleware('permission:pricing_plans_manage');
            Route::post('/{id}', [\App\Http\Controllers\Admin\PricingPlanController::class, 'update'])
                ->name('update')
                ->middleware('permission:pricing_plans_manage');
            Route::post('/{id}/delete', [\App\Http\Controllers\Admin\PricingPlanController::class, 'destroy'])
                ->name('destroy')
                ->middleware('permission:pricing_plans_manage');
            Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\PricingPlanController::class, 'toggle'])
                ->name('toggle')
                ->middleware('permission:pricing_plans_manage');
        });

        Route::prefix('admin/account-number-sequences')->name('admin.account_number_sequences.')->middleware('permission:account_number_sequences_manage')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AccountNumberSequenceController::class, 'index'])
                ->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\AccountNumberSequenceController::class, 'store'])
                ->name('store');
            Route::put('/{sequence}', [\App\Http\Controllers\Admin\AccountNumberSequenceController::class, 'update'])
                ->name('update');
            Route::post('/{sequence}/reset-minted', [\App\Http\Controllers\Admin\AccountNumberSequenceController::class, 'resetMinted'])
                ->name('reset');
        });

        // CIP settlement float — tracked balance + low-balance alerts (SettlementFloatService)
        Route::prefix('admin/settlement-float')->name('admin.settlement_float.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\SettlementFloatController::class, 'index'])
                ->name('index')
                ->middleware('permission:settlement_float_view');
            Route::get('/export', [\App\Http\Controllers\Admin\SettlementFloatController::class, 'export'])
                ->name('export')
                ->middleware('permission:settlement_float_view');
            Route::post('/setup', [\App\Http\Controllers\Admin\SettlementFloatController::class, 'setUp'])
                ->name('setup')
                ->middleware('permission:settlement_float_manage');
            Route::post('/fund', [\App\Http\Controllers\Admin\SettlementFloatController::class, 'fund'])
                ->name('fund')
                ->middleware('permission:settlement_float_manage');
            Route::post('/adjust', [\App\Http\Controllers\Admin\SettlementFloatController::class, 'adjust'])
                ->name('adjust')
                ->middleware('permission:settlement_float_manage');
            Route::post('/settings', [\App\Http\Controllers\Admin\SettlementFloatController::class, 'settings'])
                ->name('settings')
                ->middleware('permission:settlement_float_manage');
            Route::post('/sync', [\App\Http\Controllers\Admin\SettlementFloatController::class, 'sync'])
                ->name('sync')
                ->middleware('permission:settlement_float_manage');
        });

        // System Configuration (arbitrary key/value config sets stored as JSON, for mobile app parameters)
        Route::prefix('system-configuration')->name('system_configuration.')->group(function () {
            Route::get('/index', [\App\Http\Controllers\Admin\SystemConfigurationController::class, 'index'])
                ->name('index')
                ->middleware('permission:system_configuration_view');
            Route::get('/{id}/edit', [\App\Http\Controllers\Admin\SystemConfigurationController::class, 'edit'])
                ->name('edit')
                ->middleware('permission:system_configuration_view');
            Route::post('/', [\App\Http\Controllers\Admin\SystemConfigurationController::class, 'store'])
                ->name('store')
                ->middleware('permission:system_configuration_manage');
            Route::post('/{id}', [\App\Http\Controllers\Admin\SystemConfigurationController::class, 'update'])
                ->name('update')
                ->middleware('permission:system_configuration_manage');
            Route::post('/{id}/delete', [\App\Http\Controllers\Admin\SystemConfigurationController::class, 'destroy'])
                ->name('destroy')
                ->middleware('permission:system_configuration_manage');
        });

        // Global Transaction Monitoring (live feed across savings, repayments & disbursements)
        Route::prefix('admin/transaction-monitor')->name('admin.transaction_monitor.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\TransactionMonitorController::class, 'index'])
                ->name('index')
                ->middleware('permission:transaction_monitor_view_all');
            Route::get('/poll', [\App\Http\Controllers\Admin\TransactionMonitorController::class, 'poll'])
                ->name('poll')
                ->middleware('permission:transaction_monitor_view_all');
            Route::get('/export', [\App\Http\Controllers\Admin\TransactionMonitorController::class, 'export'])
                ->name('export')
                ->middleware('permission:transaction_monitor_view_all');
            Route::post('/{id}/reverse', [\App\Http\Controllers\Admin\TransactionMonitorController::class, 'reverse'])
                ->whereNumber('id')
                ->name('reverse')
                ->middleware('permission:transaction_monitor_reverse');
        });

        // NIP Transaction Logs (inward/outward NIBSS transfers)
        Route::prefix('admin/nip')->name('admin.nip.')->group(function () {
            Route::get('/inward-transactions', [\App\Http\Controllers\Admin\NipTransactionController::class, 'inward'])
                ->name('inward')
                ->middleware('permission:nip_transactions_view_all');
            Route::get('/outward-transactions', [\App\Http\Controllers\Admin\NipTransactionController::class, 'outward'])
                ->name('outward')
                ->middleware('permission:nip_transactions_view_all');
        });

        // IPO / Public Offer Subscriptions (placed from the mobile app)
        // Accepts either slug: /admin/ipo_subscriptions (above) is a separate, still-live
        // route with its own cancel action, guarded by ipo_subscriptions_view_all — roles
        // granted only that slug would otherwise be silently locked out of this page.
        Route::get('/admin/ipo-subscriptions', [\App\Http\Controllers\Admin\OfferSubscriptionController::class, 'index'])
            ->name('admin.offer_subscriptions.index')
            ->middleware('permission:offer_subscriptions_view_all,ipo_subscriptions_view_all');
        Route::get('/admin/ipo-subscriptions/export', [\App\Http\Controllers\Admin\OfferSubscriptionController::class, 'export'])
            ->name('admin.offer_subscriptions.export')
            ->middleware('permission:offer_subscriptions_view_all,ipo_subscriptions_view_all');

        // Maker–Checker approval queue (docs/maker-checker-plan.md)
        Route::prefix('admin/approvals')->name('admin.approvals.')->group(function () {
            Route::get('/mine', [\App\Http\Controllers\Admin\ApprovalQueueController::class, 'mine'])
                ->name('mine'); // any authenticated staff sees their own submissions
            Route::get('/', [\App\Http\Controllers\Admin\ApprovalQueueController::class, 'index'])
                ->name('index')
                ->middleware('permission:maker_checker_view_all');
            Route::get('/{pendingAction}', [\App\Http\Controllers\Admin\ApprovalQueueController::class, 'show'])
                ->name('show')
                ->whereNumber('pendingAction')
                ->middleware('permission:maker_checker_view_all');
            Route::post('/{pendingAction}/approve', [\App\Http\Controllers\Admin\ApprovalQueueController::class, 'approve'])
                ->name('approve')
                ->whereNumber('pendingAction')
                ->middleware('permission:maker_checker_approve');
            Route::post('/{pendingAction}/reject', [\App\Http\Controllers\Admin\ApprovalQueueController::class, 'reject'])
                ->name('reject')
                ->whereNumber('pendingAction')
                ->middleware('permission:maker_checker_approve');
        });
    }
);

<?php

use App\Http\Controllers\Portal\ApplicationController;
use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\BusinessController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\TransferController;
use App\Http\Controllers\Portal\LoanController;
use App\Http\Controllers\Portal\PasswordController;
use App\Http\Controllers\Portal\PaymentController;
use App\Http\Controllers\Portal\ProfileController;
use App\Http\Controllers\Portal\TransactionPinController;
use App\Http\Controllers\Portal\TransactionsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer portal routes
|--------------------------------------------------------------------------
|
| Loaded by RouteServiceProvider under /portal with the names "portal.*", the "web" channel and the
| `portal` middleware (borrower session is the default guard). Staff routes live in web.php.
*/

Route::get('/', fn () => redirect()->route('portal.dashboard'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:portal-login')->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:portal-register')->name('register.store');
Route::get('/register/verify', [AuthController::class, 'showVerify'])->name('register.verify');
Route::post('/register/verify', [AuthController::class, 'verify'])->middleware('throttle:portal-code')->name('register.verify.store');
Route::post('/register/resend', [AuthController::class, 'resend'])->middleware('throttle:portal-resend')->name('register.resend');
Route::get('/register/details', [AuthController::class, 'showDetails'])->name('register.details');
Route::post('/register/details', [AuthController::class, 'saveDetails'])->middleware('throttle:portal-register')->name('register.details.store');
Route::get('/register/face', [AuthController::class, 'showFace'])->middleware('auth:portal')->name('register.face');
Route::post('/register/face', [AuthController::class, 'saveFace'])->middleware('auth:portal')->name('register.face.store');
Route::get('/register/pin', [AuthController::class, 'showPin'])->middleware('auth:portal')->name('register.pin');
Route::post('/register/pin', [AuthController::class, 'savePin'])->middleware('auth:portal')->name('register.pin.store');
Route::get('/register/success', [AuthController::class, 'showSuccess'])->middleware('auth:portal')->name('register.success');

Route::get('/passcode/forgot', [AuthController::class, 'showForgot'])->name('password.forgot');
Route::post('/passcode/forgot', [AuthController::class, 'sendReset'])->middleware('throttle:portal-reset-send')->name('password.send');
Route::get('/passcode/reset', [AuthController::class, 'showReset'])->name('password.reset');
Route::post('/passcode/reset', [AuthController::class, 'reset'])->middleware('throttle:portal-code')->name('password.update');

Route::middleware('portal.auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // The header's business switcher only changes which account/business the header badge and
    // highlighted row reflect — it must not navigate the borrower away from whatever page they're
    // on (dashboard, loans, applications...), so this just stores the choice in session and
    // bounces back to where they came from.
    Route::get('/switch-business/{id?}', function (?int $id = null) {
        if ($id) {
            $owned = \App\Models\BusinessApplication::where('borrower_id', auth()->id())->where('id', $id)->exists();
            abort_unless($owned, 404);
            session(['portal.viewing_business_id' => $id]);
        } else {
            session()->forget('portal.viewing_business_id');
        }

        return redirect(url()->previous() ?: route('portal.dashboard'));
    })->whereNumber('id')->name('switch-business');
    Route::get('/transactions', [TransactionsController::class, 'all'])->name('transactions.all');
    Route::get('/transactions/{account}', [TransactionsController::class, 'index'])->name('transactions');
    Route::get('/transfer', [TransferController::class, 'show'])->name('transfer');
    Route::get('/transfer/name-enquiry', [TransferController::class, 'nameEnquiry'])->name('transfer.name-enquiry');
    Route::get('/transfer/{account}', [TransferController::class, 'show'])->name('transfer.account');
    Route::post('/transfer', [TransferController::class, 'send'])->middleware('throttle:portal-sensitive')->name('transfer.send');

    // Business loan applications
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/quote', [ApplicationController::class, 'quote'])->name('applications.quote');
    Route::get('/applications/name-enquiry', [ApplicationController::class, 'nameEnquiry'])->name('applications.name-enquiry');
    Route::get('/applications/{type}/step-{step}', [ApplicationController::class, 'stepShow'])->where('step', 'one|two|three|four|five|six|seven|eight|nine|ten')->name('applications.section');
    Route::post('/applications/{type}/step-{step}', [ApplicationController::class, 'stepSave'])->where('step', 'one|two|three|four|five|six|seven|eight|nine|ten')->middleware('throttle:portal-upload')->name('applications.section.save');
    Route::get('/applications/summary/{id}', [ApplicationController::class, 'show'])->whereNumber('id')->name('applications.show');
    Route::post('/applications/{id}/submit', [ApplicationController::class, 'submit'])->whereNumber('id')->middleware('throttle:portal-sensitive')->name('applications.submit');
    Route::post('/applications/{id}/cancel', [ApplicationController::class, 'cancel'])->whereNumber('id')->name('applications.cancel');
    Route::delete('/applications/{id}', [ApplicationController::class, 'destroy'])->whereNumber('id')->name('applications.destroy');
    Route::get('/applications/{id}/files/{fieldKey}', [ApplicationController::class, 'file'])->whereNumber('id')->name('applications.file');
    Route::get('/applications/{id}/offer-letter', [ApplicationController::class, 'offerLetter'])->whereNumber('id')->name('applications.offer-letter');
    Route::get('/applications/{id}/letter-of-introduction', [ApplicationController::class, 'letterOfIntroduction'])->whereNumber('id')->name('applications.letter-of-introduction');
    Route::post('/applications/{id}/documents/{type}', [ApplicationController::class, 'uploadApprovalDocument'])->whereNumber('id')->where('type', 'offer_letter|letter_of_introduction')->middleware('throttle:portal-upload')->name('applications.documents.upload');
    Route::get('/applications/new', [ApplicationController::class, 'choose'])->name('applications.choose');
    Route::get('/applications/diagnose', [ApplicationController::class, 'diagnose'])->name('applications.diagnose');

    // Businesses
    Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
    Route::get('/businesses/new', [BusinessController::class, 'create'])->name('businesses.create');
    Route::get('/businesses/create/{slug}/step-one', [BusinessController::class, 'onboardingStepOne'])->whereIn('slug', ['not-registered', 'business-name', 'cooperative', 'limited-liability'])->name('businesses.onboarding.step-one');
    Route::post('/businesses/create/{slug}/step-one', [BusinessController::class, 'saveOnboardingStepOne'])->whereIn('slug', ['not-registered', 'business-name', 'cooperative', 'limited-liability'])->name('businesses.onboarding.step-one.save');
    Route::get('/businesses/create/{slug}/step-two', [BusinessController::class, 'onboardingStepTwo'])->whereIn('slug', ['not-registered', 'business-name', 'cooperative', 'limited-liability'])->name('businesses.onboarding.step-two');
    Route::post('/businesses/create/{slug}/step-two', [BusinessController::class, 'saveOnboardingRegistration'])->whereIn('slug', ['limited-liability'])->name('businesses.onboarding.registration.save');
    Route::get('/businesses/create/{slug}/step-three', [BusinessController::class, 'onboardingDirectors'])->whereIn('slug', ['limited-liability'])->name('businesses.onboarding.directors');
    Route::post('/businesses/create/{slug}/step-three', [BusinessController::class, 'proceedOnboardingDirectors'])->whereIn('slug', ['limited-liability'])->name('businesses.onboarding.directors.proceed');
    Route::post('/businesses/create/{slug}/step-three/directors', [BusinessController::class, 'saveOnboardingDirector'])->whereIn('slug', ['limited-liability'])->middleware('throttle:portal-upload')->name('businesses.onboarding.directors.save');
    Route::post('/businesses/create/{slug}/step-three/directors/{index}/remove', [BusinessController::class, 'removeOnboardingDirector'])->whereIn('slug', ['limited-liability'])->whereNumber('index')->name('businesses.onboarding.directors.remove');
    Route::get('/businesses/create/{slug}/step-four', [BusinessController::class, 'onboardingDocuments'])->whereIn('slug', ['limited-liability'])->name('businesses.onboarding.documents');
    Route::post('/businesses/create/{slug}/step-four', [BusinessController::class, 'finishOnboarding'])->whereIn('slug', ['limited-liability'])->middleware('throttle:portal-upload')->name('businesses.onboarding.finish');
    Route::post('/businesses/create/{slug}/skip', [BusinessController::class, 'skipDocuments'])->whereIn('slug', ['not-registered', 'business-name', 'cooperative', 'limited-liability'])->middleware('throttle:portal-upload')->name('businesses.onboarding.skip');
    Route::post('/businesses/create/{slug}/step-two/back', [BusinessController::class, 'saveStepTwoBack'])->whereIn('slug', ['not-registered', 'business-name', 'cooperative'])->name('businesses.onboarding.step-two.back');
    Route::get('/businesses/create/{slug}/continue', [BusinessController::class, 'continueSetup'])->whereIn('slug', ['not-registered', 'business-name', 'cooperative', 'limited-liability'])->name('businesses.onboarding.continue');
    Route::get('/businesses/create/{type}', [BusinessController::class, 'create'])->name('businesses.create.type');
    Route::post('/businesses', [BusinessController::class, 'store'])->middleware('throttle:portal-upload')->name('businesses.store');
    Route::get('/businesses/{id}', [BusinessController::class, 'show'])->whereNumber('id')->name('businesses.show');
    Route::get('/businesses/{id}/representative', [BusinessController::class, 'representative'])->whereNumber('id')->name('businesses.representative');
    Route::get('/businesses/{id}/document', [BusinessController::class, 'show'])->whereNumber('id')->name('businesses.document');
    Route::get('/businesses/{id}/director', [BusinessController::class, 'show'])->whereNumber('id')->name('businesses.director');
    Route::get('/businesses/{id}/account', [BusinessController::class, 'show'])->whereNumber('id')->name('businesses.account.show');
    Route::get('/businesses/{id}/edit', [BusinessController::class, 'edit'])->whereNumber('id')->name('businesses.edit');
    Route::post('/businesses/{id}', [BusinessController::class, 'update'])->whereNumber('id')->name('businesses.update');
    Route::post('/businesses/{id}/documents', [BusinessController::class, 'uploadDocument'])->whereNumber('id')->middleware('throttle:portal-upload')->name('businesses.documents');
    Route::post('/businesses/{id}/directors', [BusinessController::class, 'addDirector'])->whereNumber('id')->middleware('throttle:portal-upload')->name('businesses.directors');
    Route::post('/businesses/{id}/account', [BusinessController::class, 'openAccount'])->whereNumber('id')->middleware('throttle:portal-sensitive')->name('businesses.account');

    // Disbursed loans
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/loans/{id}', [LoanController::class, 'show'])->whereNumber('id')->name('loans.show');
    Route::post('/loans/{id}/pay', [LoanController::class, 'pay'])->whereNumber('id')->middleware('throttle:portal-sensitive')->name('loans.pay');

    // Paying into the wallet that repays a loan
    Route::post('/loans/{id}/card', [PaymentController::class, 'card'])->whereNumber('id')->middleware('throttle:portal-sensitive')->name('loans.card');
    Route::get('/payments/callback', [PaymentController::class, 'callback'])->name('payments.callback');
    Route::post('/loans/{id}/auto-debit', [PaymentController::class, 'setUpAutoDebit'])->whereNumber('id')->middleware('throttle:portal-sensitive')->name('loans.auto-debit');
    Route::post('/auto-debit/{mandate}/refresh', [PaymentController::class, 'refreshAutoDebit'])->whereNumber('mandate')->name('auto-debit.refresh');
    Route::post('/auto-debit/{mandate}/cancel', [PaymentController::class, 'cancelAutoDebit'])->whereNumber('mandate')->name('auto-debit.cancel');

    // Profile / Settings
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/profile/personal', [ProfileController::class, 'show'])->name('profile.personal');
    Route::get('/profile/next-kin', [ProfileController::class, 'show'])->name('profile.kin');
    Route::get('/profile/documents', [ProfileController::class, 'showDocuments'])->name('profile.documents-page');
    Route::get('/profile/tier3', [ProfileController::class, 'show'])->name('profile.tier3-page');
    Route::post('/profile/details', [ProfileController::class, 'updateDetails'])->name('profile.details');
    Route::post('/profile/next-of-kin', [ProfileController::class, 'updateNextOfKin'])->name('profile.next-of-kin');
    Route::post('/profile/documents', [ProfileController::class, 'uploadDocument'])->name('profile.documents');
    Route::post('/profile/tier3', [ProfileController::class, 'requestTier3'])->name('profile.tier3');
    Route::post('/profile/bvn', [ProfileController::class, 'verifyBvn'])->name('profile.bvn');

    // Changing the password (forced after a temporary one)
    Route::get('/change-passcode', [PasswordController::class, 'show'])->name('password.change');
    Route::post('/change-passcode', [PasswordController::class, 'update'])->middleware('throttle:portal-sensitive')->name('password.change.store');

    // Transaction PIN
    Route::get('/transaction-pin', [TransactionPinController::class, 'show'])->name('transaction-pin.show');
    Route::post('/transaction-pin/otp', [TransactionPinController::class, 'sendOtp'])->middleware('throttle:portal-sensitive')->name('transaction-pin.otp');
    Route::post('/transaction-pin/verify', [TransactionPinController::class, 'verifyOtp'])->middleware('throttle:portal-sensitive')->name('transaction-pin.verify');
    Route::post('/transaction-pin', [TransactionPinController::class, 'update'])->middleware('throttle:portal-sensitive')->name('transaction-pin.update');
});

<?php

namespace App\Services\PublicLoan;

use App\Exceptions\ApplicantRejected;
use App\Models\Borrower;
use App\Models\Branch;
use App\Models\LoanApplication;
use App\Scopes\CompanyScope;
use App\Services\FileUploadService;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Files a public loan application into loan_applications. Callers validate first; this only
 * maps the (already canonical) request fields onto the row and stores the uploads, so the
 * /loans/* pages and the /rexcredit/* website forms share one implementation.
 */
class LoanApplicationFiler
{
    private function buildPublicSector(Request $request): LoanApplication
    {
        $uploads = app(FileUploadService::class);

        $data = [
            'title'    => $request->input('title'),
            'grade_level' => $request->input('grade_level'),
        ];

        $app = new LoanApplication();
        $app->loan_type           = 'Public Sector';
        $app->status              = 'pending';
        $app->company_id          = config('rexcredit.company_id');
        $app->first_name          = $request->first_name;
        $app->middle_name         = $request->middle_name;
        $app->last_name           = $request->last_name;
        $app->dob                 = $request->dob;
        $app->address             = $request->address;
        $app->bvn                 = $request->bvn;
        $app->nin                 = $request->nin;
        $app->phone               = $request->phone;
        $app->email               = $request->email;
        $app->next_of_kin_name    = $request->next_of_kin_name;
        $app->next_of_kin_phone   = $request->next_of_kin_phone;
        $app->next_of_kin_address = $request->next_of_kin_address;
        $app->next_of_kin_email   = $request->next_of_kin_email;
        $app->employment_date     = $request->employment_date;
        $app->employment_type     = $request->employment_type;
        $app->employer            = $request->employer;
        $app->ippis               = $request->ippis;
        $app->net_pay             = $request->net_pay;
        $app->loan_amount         = $request->loan_amount;
        $app->tenor               = $request->tenor;
        $app->purpose             = $request->purpose;
        $app->customer_status     = $request->customer_status ?? 'No';
        $app->account_number      = $request->account_number;
        $app->bank_name           = $request->bank_name;
        $app->officer_email       = $request->officer_email;
        $app->data                = json_encode($data);

        if ($request->hasFile('photo'))         $app->photo         = $uploads->store($request->file('photo'), 'loan_applications/photos');
        if ($request->hasFile('id_card'))       $app->id_card       = $uploads->store($request->file('id_card'), 'loan_applications/id_cards');
        if ($request->hasFile('bank_statement'))$app->bank_statement= $uploads->store($request->file('bank_statement'), 'loan_applications/bank_statements');
        if ($request->hasFile('payslip'))       $app->payslip       = $uploads->store($request->file('payslip'), 'loan_applications/payslips');
        if ($request->hasFile('loan_form'))     $app->loan_form     = $uploads->store($request->file('loan_form'), 'loan_applications/loan_forms');
        if ($request->hasFile('other_files'))   $app->other_files   = $this->storeMultiple($request->file('other_files'), $uploads);

        $app->reference = LoanApplication::newReference();
        $app->save();
        return $app;
    }

    private function buildCorporate(Request $request): LoanApplication
    {
        $uploads = app(FileUploadService::class);

        $data = [
            'company_type'      => $request->input('company_type'),
            'rc_number'         => $request->input('rc_number'),
            'address_status'    => $request->input('address_status'),
            'years_at_location' => $request->input('years_at_location'),
            'industry'          => $request->input('industry'),
            'is_director'       => $request->input('is_director'),
            'rep_home_address'  => $request->input('rep_home_address'),
            'rep_state'         => $request->input('rep_state'),
            'rep_city'          => $request->input('rep_city'),
            'rep_lga'           => $request->input('rep_lga'),
            'board_resolution'  => $request->input('board_resolution'),
            'monthly_turnover'  => $request->input('monthly_turnover'),
            'monthly_expenses'  => $request->input('monthly_expenses'),
            'referral_source'   => $request->input('referral_source'),
            'directors'         => [
                [
                    'name'       => $request->input('dir1_name'),
                    'dob'        => $request->input('dir1_dob'),
                    'phone'      => $request->input('dir1_phone'),
                    'email'      => $request->input('dir1_email'),
                    'bvn'        => $request->input('dir1_bvn'),
                    'shares'     => $request->input('dir1_shares'),
                ],
                [
                    'name'       => $request->input('dir2_name'),
                    'dob'        => $request->input('dir2_dob'),
                    'phone'      => $request->input('dir2_phone'),
                    'email'      => $request->input('dir2_email'),
                    'bvn'        => $request->input('dir2_bvn'),
                    'shares'     => $request->input('dir2_shares'),
                ],
            ],
        ];

        $app = new LoanApplication();
        $app->loan_type       = 'Corporate';
        $app->status          = 'pending';
        $app->company_id      = config('rexcredit.company_id');
        $app->employer        = $request->company_name;
        $app->employment_type = 'Private';
        $app->first_name      = $request->first_name;
        $app->last_name       = $request->last_name;
        $app->bvn             = $request->bvn;
        $app->dob             = $request->dob;
        $app->gender          = $request->gender;
        $app->phone           = $request->phone;
        $app->other_phone     = $request->other_phone;
        $app->email           = $request->email;
        $app->address         = $request->address;
        $app->state           = $request->state;
        $app->city            = $request->city;
        $app->lga             = $request->lga;
        $app->net_pay         = $request->net_pay;
        $app->loan_amount     = $request->loan_amount;
        $app->tenor           = $request->tenor;
        $app->purpose         = $request->purpose;
        $app->customer_status = $request->customer_status ?? 'No';
        $app->bank_name       = $request->bank_name;
        $app->account_name    = $request->account_name;
        $app->account_number  = $request->account_number;
        $app->data            = json_encode($data);

        if ($request->hasFile('other_files')) $app->other_files = $this->storeMultiple($request->file('other_files'), $uploads);

        $app->reference = LoanApplication::newReference();
        $app->save();
        return $app;
    }

    private function buildPersonal(Request $request): LoanApplication
    {
        $uploads = app(FileUploadService::class);

        $data = [
            'title'               => $request->input('title'),
            'social_media'        => $request->input('social_media'),
            'landmark'            => $request->input('landmark'),
            'residential_status'  => $request->input('residential_status'),
            'when_moved_in'       => $request->input('when_moved_in'),
            'living_with'         => $request->input('living_with'),
            'means_of_id'         => $request->input('means_of_id'),
            'id_number'           => $request->input('id_number'),
            'marital_status'      => $request->input('marital_status'),
            'num_children'        => $request->input('num_children'),
            'num_dependants'      => $request->input('num_dependants'),
            'education'           => $request->input('education'),
            'industry'            => $request->input('industry'),
            'monthly_expenses'    => $request->input('monthly_expenses'),
            'salary_pay_dates'    => $request->input('salary_pay_dates'),
            'work_address'        => $request->input('work_address'),
            'official_work_email' => $request->input('official_work_email'),
            'company_phone'       => $request->input('company_phone'),
            'colleague_name'      => $request->input('colleague_name'),
            'colleague_phone'     => $request->input('colleague_phone'),
            'referral_source'     => $request->input('referral_source'),
        ];

        $app = new LoanApplication();
        $app->loan_type               = 'Personal';
        $app->status                  = 'pending';
        $app->company_id              = config('rexcredit.company_id');
        $app->first_name              = $request->first_name;
        $app->middle_name             = $request->middle_name;
        $app->last_name               = $request->last_name;
        $app->bvn                     = $request->bvn;
        $app->nin                     = $request->nin;
        $app->dob                     = $request->dob;
        $app->gender                  = $request->gender;
        $app->phone                   = $request->phone;
        $app->other_phone             = $request->other_phone;
        $app->email                   = $request->email;
        $app->address                 = $request->address;
        $app->state                   = $request->state;
        $app->city                    = $request->city;
        $app->lga                     = $request->lga;
        $app->next_of_kin_name        = $request->next_of_kin_name;
        $app->next_of_kin_address     = $request->next_of_kin_address;
        $app->next_of_kin_phone       = $request->next_of_kin_phone;
        $app->next_of_kin_relationship= $request->next_of_kin_relationship;
        $app->employment_type         = $request->employment_type;
        $app->employer                = $request->employer;
        $app->employment_date         = $request->employment_date;
        $app->net_pay                 = $request->net_pay;
        $app->bank_name               = $request->bank_name;
        $app->account_name            = $request->account_name;
        $app->account_number          = $request->account_number;
        $app->loan_amount             = $request->loan_amount;
        $app->tenor                   = $request->tenor;
        $app->purpose                 = $request->purpose;
        $app->data                    = json_encode($data);

        if ($request->hasFile('photo'))   $app->photo   = $uploads->store($request->file('photo'), 'loan_applications/photos');
        if ($request->hasFile('payslip')) $app->payslip = $uploads->store($request->file('payslip'), 'loan_applications/payslips');
        if ($request->hasFile('other_files')) $app->other_files = $this->storeMultiple($request->file('other_files'), $uploads);

        $app->reference = LoanApplication::newReference();
        $app->save();
        return $app;
    }

    public function filePublicSector(Request $request): LoanApplication
    {
        return $this->filed($request, 'Public Sector', fn () => $this->buildPublicSector($request));
    }

    public function fileCorporate(Request $request): LoanApplication
    {
        return $this->filed($request, 'Corporate', fn () => $this->buildCorporate($request));
    }

    public function filePersonal(Request $request): LoanApplication
    {
        return $this->filed($request, 'Personal', fn () => $this->buildPersonal($request));
    }

    /**
     * Files an application for whoever the verified email says the applicant is, or refuses it before anything is
     * saved. One filing per email at a time, so two submits cannot both create the customer. A new customer gets
     * their account and a temporary password, emailed with the application's reference.
     *
     * @throws ApplicantRejected when the phone, BVN or NIN belongs to another customer
     */
    private function filed(Request $request, string $loanType, \Closure $build): LoanApplication
    {
        $email = strtolower(trim((string) $request->input('email')));

        return Cache::lock('quick-form:' . sha1($email), 60)->block(15, function () use ($request, $loanType, $email, $build) {
            try {
                $who = app(ApplicantResolver::class)->resolve($email, $request->input('phone'), $request->input('bvn'), $request->input('nin'));
            } catch (ApplicantRejected $rejection) {
                app(QuickFormRejections::class)->record($rejection, $email, $request->only('phone', 'bvn', 'nin'), $loanType, $request);

                throw $rejection;
            }

            $app = $build();
            $temporaryPassword = $this->attach($app, $who);
            app(ApplicationReceipt::class)->send($app, $temporaryPassword);

            return $app;
        });
    }

    /** Links the application to its borrower, creating the customer when the email is new. Returns their temporary password if they are. */
    private function attach(LoanApplication $app, array $who): ?string
    {
        $borrower = $who['borrower'];
        $temporaryPassword = null;

        if (! $borrower) {
            $companyId = (int) config('rexcredit.company_id');
            $temporaryPassword = $this->temporaryPassword();

            $borrower = new Borrower();
            $borrower->forceFill([
                'company_id' => $companyId,
                'branch_id' => Branch::withoutGlobalScope(CompanyScope::class)->where('home_branch_id', $companyId)->value('id'),
                'customer_type' => $app->loan_type === 'Corporate' ? 'business' : 'individual',
                'first_name' => $app->first_name,
                'middle_name' => $app->middle_name,
                'last_name' => $app->last_name ?: $app->first_name,
                'business_name' => $app->loan_type === 'Corporate' ? $app->employer : null,
                'email' => strtolower(trim((string) $app->email)),
                'phone' => Phone::local((string) $app->phone) ?: null,
                'gender' => $app->gender,
                'dob' => $app->dob ?: null,
                'address' => $app->address,
                'state' => $app->state,
                'city' => $app->city,
                'bvn' => $app->bvn ?: null,
                'nin' => $app->nin ?: null,
                'unique_number' => $app->bvn ?: 'WEB' . strtoupper(Str::random(12)),
                'password' => Hash::make($temporaryPassword),
                'password_reset_required' => 1,
                'temp_password_expires_at' => now()->addDays((int) config('rexcredit.temp_password_days', 7)),
                'status' => 'pending',
                'kyc_status' => 'pending',
                'kyc_tier' => 1,
                'origin' => 'public_loan_form',
                'email_verified_at' => now(),
            ])->save();
        }

        $app->borrower_id = $borrower->id;
        $app->save();
        $app->setRelation('applicant', $borrower);

        return $temporaryPassword;
    }

    /** Ten letters and digits, with at least one of each. Mailed once; stored only hashed. */
    private function temporaryPassword(): string
    {
        $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $pick = fn (string $set, int $n) => collect(range(1, $n))->map(fn () => $set[random_int(0, strlen($set) - 1)])->all();

        $chars = array_merge($pick($letters, 6), $pick($digits, 3), $pick($letters . $digits, 1));
        shuffle($chars);

        return implode('', $chars);
    }

    public function storeMultiple(array $files, FileUploadService $uploads): string
    {
        $paths = [];
        foreach ($files as $file) {
            if ($file && $file->isValid()) {
                $paths[] = $uploads->store($file, 'loan_applications/other_files');
            }
        }

        return json_encode($paths);
    }
}

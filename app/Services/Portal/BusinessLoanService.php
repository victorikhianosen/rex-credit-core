<?php

namespace App\Services\Portal;

use App\Exceptions\PortalException;
use App\Models\Borrower;
use App\Models\LoanApplication;
use App\Models\LoanFile;
use App\Models\LoanFormSchema;
use App\Models\LoanProduct;
use App\Models\Savings;
use App\Scopes\CompanyScope;
use App\Services\BankStatementExtractionService;
use App\Services\FileUploadService;
use App\Services\MyBankStatementService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Business loan applications from the customer portal: working capital, invoice discounting and contract
 * financing (LPO). The questions come from loan_form_schemas (the same rows rexmobileapp serves), the
 * answers land in the same loan_applications / loan_files rows the mobile app writes, so staff review one
 * queue.
 *
 * Differences from the mobile endpoints, on purpose: every call proves the application belongs to the
 * customer asking, and a loan can only be submitted once every required answer and document is in.
 */
class BusinessLoanService
{
    public const TYPES = [
        'working_capital' => 'Working Capital',
        'invoice_discounting' => 'Invoice Discounting',
        'contract_financing' => 'Contract Financing',
    ];

    private const STARTED_FROM = 'loan_details';

    public function __construct(private FileUploadService $uploads) {}

    // ── the forms ────────────────────────────────────────────────────────────

    public function isType(?string $type): bool
    {
        return array_key_exists((string) $type, self::TYPES);
    }

    public function form(string $type): LoanFormSchema
    {
        if (! $this->isType($type)) {
            throw new PortalException('That loan type is not available.', 'loan_type');
        }

        $form = LoanFormSchema::where('loan_type', $type)->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))->first();
        if (! $form) {
            throw new PortalException('This loan is not open for applications yet.', 'loan_type');
        }

        return $form;
    }

    /**
     * The sections after the opening loan details, in order. A section is a flat list of fields, or (financial_info)
     * several alternative groups of fields.
     *
     * @return array<string, array{key:string,label:string,grouped:bool,groups:array<string,array>}>
     */
    public function sections(LoanFormSchema $form): array
    {
        $out = [];
        foreach ((array) $form->schema as $key => $fields) {
            if ($key === self::STARTED_FROM) {
                continue;
            }

            $first = is_array($fields) ? reset($fields) : null;
            $grouped = is_array($first) && ! isset($first['key']);

            $labelMap = [
                'guarantees_personal'  => 'Guarantees Personal / Corporate',
                'guarantee_corporate'  => 'Guarantees Personal / Corporate',
                'financial_info'       => 'Financial Info',
            ];
            $out[$key] = [
                'key' => $key,
                'label' => $labelMap[$key] ?? ucwords(str_replace('_', ' ', $key)),
                'grouped' => $grouped,
                'groups' => $grouped ? $fields : ['_' => $fields],
            ];
        }

        return $out;
    }

    /**
     * The loan_files.field_key for a document. It is the form's own key (staff screens and the credit memo read
     * `bank_statement` by that name) unless two sections use the same key, as the two guarantee letters do:
     * then it is qualified by its section so one cannot replace the other.
     */
    public function fileKey(LoanFormSchema $form, string $section, string $key): string
    {
        $uses = 0;
        foreach ($this->sections($form) as $meta) {
            foreach ($meta['groups'] as $fields) {
                $uses += collect($fields)->where('type', 'file')->where('key', $key)->count();
            }
        }

        return $uses > 1 ? "{$section}.{$key}" : $key;
    }

    /**
     * Find a stored file under its current fileKey(), falling back to the section-qualified and
     * bare forms of the key. Needed because fileKey()'s qualification depends on how many schema
     * fields currently share that key — e.g. contract_financing's guarantee sections were merged
     * from two separate ones that both had 'signed_gurantee_letter', so files uploaded while that
     * key was still duplicated (and thus qualified as "guarantees_personal.signed_gurantee_letter")
     * would otherwise look unset once the schema merge drops the key back to a single, bare use.
     */
    public function resolveExistingFileKey(Collection $existingFiles, string $section, string $key, string $currentKey): ?string
    {
        foreach (array_unique([$currentKey, "{$section}.{$key}", $key]) as $candidate) {
            if ($existingFiles->has($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /** @return array{label:string,options:array<int,string>,unit:string} */
    public function tenorChoices(LoanFormSchema $form): array
    {
        $field = collect($form->schema[self::STARTED_FROM] ?? [])->firstWhere('key', 'tenor');
        $default = array_map(fn ($n) => $n . ' ' . ($n === 1 ? 'Month' : 'Months'), range(1, 24));
        $options = $field['options'] ?? $default;

        return ['options' => $options, 'unit' => str_contains(strtolower($options[0] ?? ''), 'day') ? 'days' : 'months'];
    }

    /** "90 Days" -> 3 months; "6 Months" -> 6. The application stores whole months. */
    public function tenorMonths(string $label): int
    {
        $number = (int) preg_replace('/\D/', '', $label);
        if ($number < 1) {
            throw new PortalException('Choose how long you need the loan for.', 'tenor');
        }

        return str_contains(strtolower($label), 'day') ? max(1, (int) ceil($number / 30)) : $number;
    }

    // ── starting ─────────────────────────────────────────────────────────────

    /** The wallets a customer may borrow against: their own, personal or business. */
    public function wallets(Borrower $borrower): Collection
    {
        return Savings::withoutGlobalScope(CompanyScope::class)
            ->where('borrower_id', $borrower->id)
            ->whereNotNull('account_number')
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['closed', 'inactive', 'dormant']))
            ->orderBy('id')
            ->get();
    }

    public function product(Borrower $borrower, string $type): ?LoanProduct
    {
        // Admins type the product name freely (e.g. "Working Capital"), so match it against the
        // portal's slug ("working_capital") rather than requiring an exact string match.
        return LoanProduct::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $borrower->company_id)
            ->get()
            ->first(fn (LoanProduct $product) => Str::slug((string) $product->loan_product_name, '_') === $type);
    }

    /** Monthly repayment, total and interest for a flat-rate loan, as the mobile calculator shows them. */
    public function quote(Borrower $borrower, string $type, float $amount, int $months): array
    {
        $product = $this->product($borrower, $type);
        if (! $product) {
            throw new PortalException('This loan is not open for applications yet.', 'loan_type');
        }

        $rate = (float) $product->default_loan_interest > 0 ? (float) $product->default_loan_interest : 1.0;
        $interest = $amount * ($rate / 100) * $months;
        $total = $amount + $interest;

        return [
            'rate' => $rate,
            'interest' => round($interest, 2),
            'total' => round($total, 2),
            'monthly' => round($total / max(1, $months), 2),
        ];
    }

    /** @param array{loan_type:string,loan_amount:numeric,tenor:string,purpose:string,savings_id:int,application_id?:int|null} $input */
    public function start(Borrower $borrower, array $input): LoanApplication
    {
        $type = (string) $input['loan_type'];
        $form = $this->form($type);
        $months = $this->tenorMonths((string) $input['tenor']);
        if ($months > 24) {
            throw new PortalException('The longest loan is 24 months.', 'tenor');
        }

        $product = $this->product($borrower, $type);
        if (! $product) {
            throw new PortalException('This loan is not open for applications yet.', 'loan_type');
        }

        $wallet = $this->wallets($borrower)->firstWhere('id', (int) $input['savings_id']);
        if (! $wallet) {
            throw new PortalException('Choose one of your accounts to apply from.', 'savings_id');
        }

        $minimum = (float) config('loans.min_start_balance', 5000);
        if ((float) $wallet->available_balance < $minimum) {
            throw new PortalException(
                'Account ' . $wallet->account_number . ' must hold at least ₦' . number_format($minimum) . ' before you can apply. Fund the account and try again.',
                'savings_id',
            );
        }

        $next = $borrower->nextOfKin;

        // Going back to step 1 and submitting it again (e.g. via the "Previous" link from step 2)
        // must update the draft already in progress, not start a second one from scratch — the
        // borrower would otherwise end up with duplicate draft applications for the same type.
        // That in-progress draft is identified explicitly by application_id (tracked in the portal
        // session), not by "whatever is the latest draft row" — otherwise a borrower who clicks
        // "Apply Now" for a brand new application would silently resume an older unfinished one.
        $application = null;
        if (! empty($input['application_id'])) {
            $application = LoanApplication::where('id', $input['application_id'])
                ->where('borrower_id', $borrower->id)
                ->where('loan_type', $type)
                ->whereIn('status', ['draft', 'update_required'])
                ->first();
        }
        $application ??= new LoanApplication();

        $application->fill([
            'borrower_id' => $borrower->id,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'gender' => $borrower->gender,
            'dob' => $borrower->dob ? date('Y-m-d', strtotime((string) $borrower->dob)) : null,
            'bvn' => $borrower->bvn,
            'nin' => $borrower->nin,
            'address' => $borrower->address ?: ' ',
            'state' => $borrower->state,
            'city' => $borrower->city,
            'loan_type' => $type,
            'loan_product' => $product->id,
            'loan_amount' => $input['loan_amount'],
            'tenor' => $months,
            'purpose' => $input['purpose'],
            'status' => $application->exists ? $application->status : 'draft',
            'data' => array_merge((array) $application->data, [self::STARTED_FROM => [
                'loan_amount' => (string) $input['loan_amount'],
                'tenor' => (string) $input['tenor'],
                'purpose' => $input['purpose'],
            ]]),
            'next_of_kin_name' => $next ? trim($next->first_name . ' ' . $next->last_name) ?: null : null,
            'next_of_kin_phone' => $next?->phone,
            'next_of_kin_relationship' => $next?->relationship,
            'savings_id' => $wallet->id,
            'savings_account_no' => $wallet->account_number,
        ])->save();

        return $application;
    }

    // ── answering ────────────────────────────────────────────────────────────

    /** Only the customer's own applications, and only while they can still change them. */
    public function editable(Borrower $borrower, int $id): LoanApplication
    {
        $application = $this->mine($borrower, $id);
        if (! in_array($application->status, ['draft', 'update_required'], true)) {
            throw new PortalException('This application can no longer be changed.', 'application');
        }

        return $application;
    }

    public function mine(Borrower $borrower, int $id): LoanApplication
    {
        $application = LoanApplication::where('id', $id)->where('borrower_id', $borrower->id)->first();
        if (! $application || ! $this->isType($application->loan_type)) {
            throw new PortalException('We could not find that application.', 'application');
        }

        return $application;
    }

    /**
     * Saves one section. Answers are validated against the form's fields; documents go to loan_files and a
     * document already sent stays unless a new one is chosen.
     *
     * @param array<string,mixed> $input
     * @param array<string,UploadedFile> $files
     */
    public function saveSection(LoanApplication $application, string $section, array $input, array $files = []): LoanApplication
    {
        $form = $this->form($application->loan_type);
        $sections = $this->sections($form);
        if (! isset($sections[$section])) {
            throw new PortalException('That part of the form does not exist.', 'section');
        }

        $meta = $sections[$section];
        $group = '_';
        if ($meta['grouped']) {
            $group = (string) ($input['method'] ?? '');
            if (! isset($meta['groups'][$group])) {
                throw new PortalException('Choose how you want to provide this information.', 'method');
            }
        }

        // A "guarantee_type" toggle (personal vs corporate) sharing one section means only one
        // side's fields are actually being submitted — the schema's own 'required' flag can't
        // express that (each field was originally 'required' in its own, now-merged section), so
        // override it here based on which side was chosen. These are the exact same allow-lists
        // step-four.blade.php's $forceReq() uses — kept in sync deliberately, not inferred, since
        // e.g. valid_id_type/valid_id_value stay optional even in personal mode, and RCnumber
        // (the schema's actual key — note the casing) must match exactly, not a lookalike alias.
        // 'guarantee_type' is never a schema-defined field — it only ever arrives as the form's
        // hidden toggle input — so detect it from the submitted data, not the field list.
        $hasGuaranteeToggle = array_key_exists('guarantee_type', $input);
        $personalReqKeys = ['full_name', 'email', 'phone', 'role', 'valid_id', 'valid_id_value', 'guarantee_letter', 'signed_gurantee_letter'];
        $corporateReqKeys = ['company_name', 'RCnumber', 'rc_number', 'rcnumber', 'tax', 'tax_id', 'business_address', 'director_name', 'director_email', 'guarantee_letter', 'signed_gurantee_letter'];
        $guaranteeType = (string) ($input['guarantee_type'] ?? 'personal');

        $existingFiles = LoanFile::where('loan_id', $application->id)->pluck('file', 'field_key');
        $rules = [];
        foreach ($meta['groups'][$group] as $field) {
            if ($hasGuaranteeToggle && $field['key'] !== 'guarantee_type') {
                $field['required'] = in_array($field['key'], $guaranteeType === 'corporate' ? $corporateReqKeys : $personalReqKeys, true);
            }
            if ($field['type'] === 'file') {
                $filePresent = ($files[$field['key']] ?? null) instanceof UploadedFile
                    || ($input[$field['key']] ?? null) instanceof UploadedFile
                    || $this->resolveExistingFileKey($existingFiles, $section, $field['key'], $this->fileKey($form, $section, $field['key'])) !== null;
                $rule = $this->fileRules($field, $filePresent);
            } else {
                $rule = $this->valueRules($field);
            }
            $rules[$field['key']] = $rule;
        }

        $mergedData = $input + $files;
        foreach ($meta['groups'][$group] as $field) {
            if ($field['type'] === 'file' && ($input[$field['key']] ?? null) instanceof UploadedFile) {
                $mergedData[$field['key']] = $input[$field['key']];
            }
        }

        $validator = Validator::make($mergedData, $rules, [
            'invoice_upload.required' => 'The invoice file field is required.',
        ]);
        $validated = $validator->validate();

        $answers = $meta['grouped'] ? ['method' => $group] : [];
        $stored = [];
        foreach ($meta['groups'][$group] as $field) {
            $key = $field['key'];
            if ($field['type'] === 'file') {
                $fileKey = $this->fileKey($form, $section, $key);
                $uploadedFile = ($files[$key] ?? null) instanceof UploadedFile
                    ? $files[$key]
                    : (($input[$key] ?? null) instanceof UploadedFile ? $input[$key] : null);
                if ($uploadedFile !== null) {
                    $stored[$key] = $this->storeFile($application, $fileKey, $uploadedFile);
                } elseif ($existing = $this->resolveExistingFileKey($existingFiles, $section, $key, $fileKey)) {
                    $stored[$key] = $existingFiles[$existing];
                }
                $answers[$key] = $stored[$key] ?? null;
            } elseif (array_key_exists($key, $validated)) {
                // A secret (token, pin) is used to confirm the statement below and never kept.
                $answers[$key] = $field['type'] === 'password' ? null : $validated[$key];
            }
        }

        $this->confirmMyBankStatement($section, $group, $validated);

        DB::transaction(function () use ($application, $section, $answers) {
            $data = (array) ($application->data ?: []);
            $data[$section] = array_filter($answers, fn ($v) => $v !== null && $v !== '');
            $application->data = $data;

            if ($section === 'financial_info') {
                foreach (['bank_name', 'account_number', 'account_name'] as $column) {
                    if (! empty($answers[$column])) {
                        $application->{$column} = $answers[$column];
                    }
                }
            }

            $application->save();
        });

        return $application->refresh();
    }

    private function valueRules(array $field): array
    {
        $rules = [$field['required'] ?? false ? 'required' : 'nullable'];
        $rules[] = match ($field['type']) {
            'number' => 'numeric',
            'date' => 'date',
            'email' => 'email',
            default => 'string',
        };
        if (($field['type'] ?? '') === 'select' && is_array($field['options'] ?? null)) {
            // Rule::in(), not a hand-built "in:a,b,c" string: an option containing its own
            // comma (e.g. "Real Estate (C of O, Lagos Only)") breaks that string's own
            // comma-separated parsing, and still wouldn't match the unmodified submitted
            // value even after stripping commas from just the rule.
            $rules[] = Rule::in($field['options']);
        }
        if (in_array($field['key'] ?? '', ['full_name', 'buyer_name', 'director_name'], true)) {
            // Letters, spaces, apostrophes and hyphens only — no digits (e.g. "Jean-Paul O'Brien").
            $rules[] = "regex:/^[a-zA-Z' -]+$/";
        }
        if (in_array($field['key'] ?? '', ['RCnumber', 'rcnumber', 'rc_number'], true)) {
            // RC Number is letters, numbers and spaces, every loan type.
            $rules[] = 'regex:/^[a-zA-Z0-9 ]+$/';
        }
        $rules[] = 'max:' . match (true) {
            ($field['key'] ?? '') === 'valid_id_value' => '20', // Personal Guarantee's ID Number, every loan type
            in_array($field['key'] ?? '', ['RCnumber', 'rcnumber', 'rc_number'], true) => '10', // Corporate Guarantee's RC Number, every loan type
            in_array($field['key'] ?? '', ['tax', 'tax_id'], true) => '13', // Corporate Guarantee's Tax ID, every loan type
            ($field['type'] ?? '') === 'number' => '999999999999',
            default => '255',
        };

        return $rules;
    }

    private function fileRules(array $field, bool $present): array
    {
        // A required file is only actually required on the submission that doesn't already have
        // one on file — otherwise re-saving a section (e.g. editing a text field next to it)
        // without re-picking the file would fail validation on a file that was already uploaded.
        $rules = [($field['required'] ?? false) && ! $present ? 'required' : 'nullable'];

        return array_merge($rules, ['file', 'mimes:jpg,jpeg,png,pdf,csv,xlsx', 'max:10240']);
    }

    private function storeFile(LoanApplication $application, string $key, UploadedFile $file): string
    {
        $path = $this->uploads->store($file, "loan_docs/{$application->id}");

        LoanFile::updateOrCreate(
            ['loan_id' => $application->id, 'field_key' => $key],
            ['file' => $path, 'company_id' => $application->company_id, 'branch_id' => $application->branch_id],
        );

        if (str_contains(strtolower($key), 'bank_statement') && in_array(strtolower($file->getClientOriginalExtension()), ['pdf', 'csv', 'xlsx'], true)) {
            $this->parseStatement($application, $file);
        }

        return $path;
    }

    /** A bank statement is read for its transactions so the credit analysis has them. A bad file never blocks the upload. */
    private function parseStatement(LoanApplication $application, UploadedFile $file): void
    {
        try {
            $extracted = app(BankStatementExtractionService::class)->extract($file);
            $transactions = collect($extracted['transactions'] ?? [])->map(fn ($t) => [
                'Date' => $t['date'] ?? null,
                'Narration' => $t['narration'] ?? '',
                'Credit' => (float) ($t['credit'] ?? 0),
                'Debit' => (float) ($t['debit'] ?? 0),
                'Balance' => isset($t['balance']) ? (float) $t['balance'] : null,
            ])->values()->all();

            $application->bank_statement_summary = [
                'source' => 'upload',
                'file_type' => $extracted['file_type'] ?? strtolower($file->getClientOriginalExtension()),
                'metadata' => $extracted['metadata'] ?? [],
                'diagnostics' => $extracted['diagnostics'] ?? [],
            ];
            $application->data = [...(array) ($application->data ?: []), 'bank_statement_transactions' => $transactions];
            $application->save();
        } catch (\Throwable $e) {
            Log::warning('Portal: bank statement could not be read', ['application' => $application->id, 'error' => $e->getMessage()]);
        }
    }

    private function confirmMyBankStatement(string $section, string $group, array $validated): void
    {
        if ($section !== 'financial_info' || $group !== 'mbs' || empty($validated['mbs_token']) || empty($validated['mbs_pin'])) {
            return;
        }

        $confirm = app(MyBankStatementService::class)->confirmStatement($validated['mbs_token'], $validated['mbs_pin']);
        if (! ($confirm['ok'] ?? false)) {
            throw ValidationException::withMessages(['mbs_token' => $confirm['message'] ?? 'We could not confirm that statement. Check the token and PIN.']);
        }
    }

    // ── finishing ────────────────────────────────────────────────────────────

    /**
     * Where each section stands: complete, or what is missing.
     *
     * @return array<string, array{label:string,complete:bool,missing:array<int,string>}>
     */
    public function progress(LoanApplication $application): array
    {
        $form = $this->form($application->loan_type);
        $data = (array) ($application->data ?: []);
        $files = LoanFile::where('loan_id', $application->id)->pluck('file', 'field_key');
        $out = [];

        foreach ($this->sections($form) as $key => $meta) {
            $answers = (array) ($data[$key] ?? []);
            $group = $meta['grouped'] ? ($answers['method'] ?? null) : '_';
            $missing = [];

            if (! $group || ! isset($meta['groups'][$group])) {
                $missing[] = 'choose an option';
            } else {
                // Personal and corporate guarantee fields are merged into one field list (see
                // saveSection()'s comment on $hasGuaranteeToggle) with only one side actually
                // filled in, and 'guarantee_type' itself is never persisted to $answers — so
                // required-ness can't be read off the schema's static flag here. Instead, check
                // each side's own required subset and treat the section complete if either side
                // is fully answered (the one the borrower actually chose).
                $personalReqKeys = ['full_name', 'email', 'phone', 'role', 'valid_id', 'valid_id_value', 'guarantee_letter', 'signed_gurantee_letter'];
                $corporateReqKeys = ['company_name', 'RCnumber', 'rc_number', 'rcnumber', 'tax', 'tax_id', 'business_address', 'director_name', 'director_email', 'guarantee_letter', 'signed_gurantee_letter'];
                $fieldKeys = collect($meta['groups'][$group])->pluck('key')->all();
                $isGuaranteeMerged = array_intersect($personalReqKeys, $fieldKeys) !== [] && array_intersect($corporateReqKeys, $fieldKeys) !== [];

                $sides = $isGuaranteeMerged ? ['personal' => $personalReqKeys, 'corporate' => $corporateReqKeys] : ['_' => null];
                $bestMissing = null;
                foreach ($sides as $sideKeys) {
                    $sideMissing = [];
                    foreach ($meta['groups'][$group] as $field) {
                        $required = $sideKeys === null ? ($field['required'] ?? false) : in_array($field['key'], $sideKeys, true);
                        if (! $required) {
                            continue;
                        }
                        $have = $field['type'] === 'file'
                            ? $this->resolveExistingFileKey($files, $key, $field['key'], $this->fileKey($form, $key, $field['key'])) !== null
                            : (isset($answers[$field['key']]) && $answers[$field['key']] !== '');
                        // MBS secrets are not kept; a confirmed statement leaves the token and PIN blank.
                        if (! $have && ! ($field['type'] === 'password' && ! empty($answers['method']))) {
                            $sideMissing[] = $field['label'] ?? $field['key'];
                        }
                    }
                    if ($bestMissing === null || count($sideMissing) < count($bestMissing)) {
                        $bestMissing = $sideMissing;
                    }
                }
                $missing = $bestMissing ?? [];
            }

            $out[$key] = ['label' => $meta['label'], 'complete' => $missing === [], 'missing' => $missing];
        }

        return $out;
    }

    public function submit(LoanApplication $application): LoanApplication
    {
        $incomplete = collect($this->progress($application))->reject(fn ($s) => $s['complete']);
        if ($incomplete->isNotEmpty()) {
            throw new PortalException('Finish these sections first: ' . $incomplete->pluck('label')->implode(', ') . '.', 'application');
        }

        $application->forceFill([
            'status' => 'pending',
            'reference' => $application->reference ?: LoanApplication::newReference(),
        ])->save();

        app(\App\Services\PublicLoan\ApplicationReceipt::class)->send($application);

        return $application;
    }

    public function cancel(LoanApplication $application): LoanApplication
    {
        if (! empty($application->loan_id) || ! in_array($application->status, ['pending', 'in_progress', 'update_required'], true)) {
            throw new PortalException('This application can no longer be cancelled.', 'application');
        }

        $application->forceFill(['status' => 'cancelled'])->save();

        return $application;
    }

    public function discard(LoanApplication $application): void
    {
        if (! empty($application->loan_id) || ! in_array($application->status, ['draft', 'cancelled'], true)) {
            throw new PortalException('Only an application you have not sent, or one you cancelled, can be removed.', 'application');
        }

        $application->delete();
    }
}

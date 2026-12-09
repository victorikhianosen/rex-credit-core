<style>
    /* Make .modal-lg wider for BVN, NIN and CRC modals */
    #bvnModal .modal-lg,
    #ninModal .modal-lg,
    #crcModal .modal-lg {
        max-width: 90vw;
        width: 90vw;
    }
</style>
@extends('layouts.admin')

@section('page-title')
    {{ __('Project Dashboard') }}
@endsection

@push('page-script')
    <link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
    <script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
@endpush

<style>
    .form-group a {
        /* height: 22px; */
        display: inline-block;
        padding: 7px;
    }

    .button {
        padding: 7px 10px;
        background: #F9FAFB;
        border-radius: 5px;
    }

    span#typed {
        background: #dd4b39;
        border-radius: 6px;
        padding: 1px 10px;
        color: white;
    }

    .loan-app-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 18px;
    }

    .loan-app-col {
        flex: 1 1 380px;
        min-width: 280px;
    }

    .loan-app-card {
        background: #fff;
        border: 1px solid #e7ecf2;
        border-radius: 14px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        padding: 18px 18px 8px 18px;
        height: 100%;
    }

    .loan-app-card__title {
        font-size: 15px;
        font-weight: 700;
        color: #1f2a37;
        margin-bottom: 12px;
    }

    .loan-app-field {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px solid #eef2f7;
        font-size: 13px;
    }

    .loan-app-field:last-child {
        border-bottom: none;
    }

    .loan-app-field__label {
        color: #8b95a5;
        font-weight: 600;
    }

    .loan-app-field__value {
        color: #111827;
        text-align: right;
        word-break: break-word;
    }

    .loan-app-file {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #eef4ff;
        color: #1f3b77;
        padding: 8px 12px;
        border-radius: 10px;
        font-weight: 600;
    }

    .loan-app-file a {
        color: inherit;
        text-decoration: none;
    }

    .loan-app-verify-btn {
        border-left: 0;
    }

    .loan-app-verify-status {
        font-weight: 600;
        margin-bottom: 12px;
    }

    .loan-app-verify-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }

    .loan-app-verify-item {
        background: #f9fafb;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 12px;
    }

    .loan-app-verify-item__label {
        color: #6b7280;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .loan-app-verify-item__value {
        color: #111827;
        word-break: break-word;
    }

    .verification-raw {
        background: #0f172a;
        color: #e2e8f0;
        padding: 12px;
        border-radius: 8px;
        font-size: 12px;
        overflow-x: auto;
    }

    @media (max-width: 767px) {
        .loan-app-field {
            flex-direction: column;
            align-items: flex-start;
        }

        .loan-app-field__value {
            text-align: left;
        }
    }
</style>

@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">

        @include('partials.search_bar')


        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1 style="display:flex; justify-content:space-between; padding: 0 20px 0 0;">
                <span>Loan Application Details ({{ '#' . $borrower->id }}) </span> <span id="typed"
                    style="{{ isset($borrower->customer_status) && $borrower->customer_status == 'Yes' ? 'background:#dd4b39;' : 'background:#05b6c1;' }}">{{ isset($borrower->customer_status) && $borrower->customer_status == 'Yes' ? 'Top-Up' : 'New Loan' }}</span>
                <small class="dropdown">
                    <a class="button dropdown-toggle" data-toggle="dropdown" href="#" role="button"
                        aria-haspopup="true" aria-expanded="false">
                        Actions <span class="caret"></span>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="/loan-topup/{{ base64_encode($borrower->id) }}" target="_blank">Loan Renewal / Top
                                Up</a></li>
                        {{-- <li><a href="/generate-memo/{{ base64_encode($borrower->id) }}" target="_blank">Generate Memo</a> --}}
                        </li>
                        <li><a href="#" id="crc-check-dropdown-btn">CRC - Credit Checker</a></li>
                        {{-- <li><a href="#" id="credit-registry-dropdown-btn">Credit Registry</a></li> --}}
                        <li><a href="#" id="credit-score-dropdown-btn">Get Credit Score</a></li>
                        <li><a href="#" id="bvn-verify-dropdown-btn">Validate BVN</a></li>
                        <li><a href="#" id="nin-verify-dropdown-btn">Validate NIN</a></li>
                    </ul>
                </small>
                <!-- <small class=""><a class="button" href="/admin/credit-rules/{{ base64_encode($borrower->id) }}">Run Decision Engine </a></small> -->
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">

            @include('partials.flash')

            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            <div class="box box-info">
                <div class="box-body">
                    <form action="/credit-loan-applications" class="form-horizontal" method="post"
                        enctype="multipart/form-data" name="form" id="edit_form">
                        @csrf

                        @php
                            $readonly = true;
                            if ($borrower && $borrower->status == 'update_required') {
                                //$readonly = false;
                            } elseif (auth()->user()->staff->role_id == 3) {
                                $readonly = true;
                            } elseif (auth()->user()->staff->role_id == 7) {
                                $readonly = false;
                            }

                        @endphp

                        @php
                            $businessLoanTypes = [
                                'contact_financing',
                                'contract_financing',
                                'working_capital',
                                'invoice_discounting',
                            ];
                            $isBusinessLoan = in_array($borrower?->loan_type, $businessLoanTypes, true);

                            $businessData = array_diff_key((array) (optional($borrower)->data ?? []), [
                                'credit_assessment_memo' => true,
                                'bank_statement_transactions' => true,
                            ]);

                            $labelize = function ($value) {
                                return ucwords(str_replace(['_', '-'], ' ', (string) $value));
                            };
                            $formatValue = function ($value) {
                                if (is_bool($value)) {
                                    return $value ? 'Yes' : 'No';
                                }

                                if (is_array($value)) {
                                    $filtered = array_filter($value, fn($item) => $item !== null && $item !== '');
                                    return $filtered
                                        ? implode(
                                            ', ',
                                            array_map(
                                                fn($item) => is_scalar($item) ? (string) $item : json_encode($item),
                                                $filtered,
                                            ),
                                        )
                                        : '-';
                                }
                                if ($value === null || $value === '') {
                                    return '-';
                                }
                                return (string) $value;
                            };
                            $formatValueHtml = function ($value) use ($formatValue) {
                                $normalizePath = function ($path) {
                                    if (!is_string($path) || $path === '') {
                                        return $path;
                                    }

                                    if (preg_match('/^https?:\\/\\//i', $path)) {
                                        return $path;
                                    }
                                    // Only route through the file resolver for an actual stored upload
                                    // reference ("s3-uploads:…", "s3:…", or a disk path like
                                    // "loan_docs/12/x.pdf") — a plain answer (amount, name, email…)
                                    // must never be mistaken for a storage key.
                                    $looksLikeUpload = str_starts_with($path, 's3-uploads:')
                                        || str_starts_with($path, 's3:')
                                        || str_starts_with($path, 'data:')
                                        || ($path[0] === '/')
                                        || str_contains($path, '/')
                                        || preg_match('/\\.(pdf|docx?|xlsx?|csv|jpe?g|png)$/i', $path) === 1;
                                    if ($looksLikeUpload) {
                                        return app(\App\Services\FileUploadService::class)->displayUrl($path);
                                    }
                                    return $path;
                                };
                                $fileLabel = function ($url) {
                                    // basename() on a signed URL would include the "?X-Amz-…" query
                                    // string in the label, so strip it before taking the basename.
                                    $path = parse_url($url, PHP_URL_PATH) ?: $url;
                                    return basename($path);
                                };
                                $isImageFile = function ($name) {
                                    return (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', $name);
                                };
                                $fileLink = function ($href, $labelSource) use ($fileLabel, $isImageFile) {
                                    $label = $fileLabel($labelSource);
                                    if ($isImageFile($label)) {
                                        return '<a href="' . e($href) . '" target="_blank" class="loan-app-file-thumb">' .
                                            '<img src="' . e($href) . '" alt="' . e($label) . '" style="width:72px;height:72px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;">' .
                                            '</a>';
                                    }
                                    return '<span class="loan-app-file"><a href="' . e($href) . '" target="_blank">' . e($label) . '</a></span>';
                                };
                                $formatSingle = function ($item) use ($formatValue, $normalizePath, $fileLink) {
                                    if (is_array($item)) {
                                        $candidate = $item['url'] ?? ($item['path'] ?? ($item['file'] ?? null));
                                        if ($candidate) {
                                            $resolved = $normalizePath($candidate);
                                            return $fileLink($resolved, $candidate);
                                        }
                                        return e($formatValue($item));
                                    }
                                    if (is_string($item)) {
                                        $trimmed = trim($item);
                                        if ($trimmed === '') {
                                            return '-';
                                        }
                                        $original = $trimmed;
                                        $trimmed = $normalizePath($trimmed);
                                        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
                                            return $fileLink($trimmed, $original);
                                        }
                                        if (
                                            preg_match('/\.(pdf|doc|docx|jpg|jpeg|png)$/i', $trimmed) &&
                                            str_contains($trimmed, '/')
                                        ) {
                                            return $fileLink($trimmed, $trimmed);
                                        }
                                        return e($formatValue($item));
                                    }
                                    return e($formatValue($item));
                                };

                                if (is_array($value)) {
                                    $filtered = array_filter($value, fn($item) => $item !== null && $item !== '');
                                    if (empty($filtered)) {
                                        return '-';
                                    }
                                    $parts = array_map($formatSingle, $filtered);
                                    return implode(' ', $parts);
                                }

                                return $formatSingle($value);
                            };
                        @endphp

                        @if ($isBusinessLoan)
                            <div class="loan-app-grid">
                                <div class="loan-app-col">
                                    <div class="loan-app-card">
                                        <div class="loan-app-card__title">Applicant Overview</div>
                                        <div class="loan-app-field">
                                            <div class="loan-app-field__label">Loan Type</div>
                                            <div class="loan-app-field__value">
                                                {{ $labelize(optional($borrower)->loan_type ?: '-') }}</div>
                                        </div>
                                        <div class="loan-app-field">
                                            <div class="loan-app-field__label">Contact Name</div>
                                            <div class="loan-app-field__value">
                                                {{ trim((optional($borrower)->first_name ?? '') . ' ' . (optional($borrower)->last_name ?? '')) ?: '-' }}
                                            </div>
                                        </div>
                                        <div class="loan-app-field">
                                            <div class="loan-app-field__label">Contact Phone</div>
                                            <div class="loan-app-field__value">{{ optional($borrower)->phone ?: '-' }}
                                            </div>
                                        </div>
                                        <div class="loan-app-field">
                                            <div class="loan-app-field__label">Contact Email</div>
                                            <div class="loan-app-field__value">{{ optional($borrower)->email ?: '-' }}
                                            </div>
                                        </div>
                                        <div class="loan-app-field">
                                            <div class="loan-app-field__label">Disbursement Account</div>
                                            <div class="loan-app-field__value">
                                                {{ $disbursement_account?->account_number ?? 'No active account yet' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if (!empty($businessData))
                                    @foreach ($businessData as $section => $fields)
                                        <div class="loan-app-col">
                                            <div class="loan-app-card">
                                                <div class="loan-app-card__title">{{ $labelize($section) }}</div>
                                                @if (is_array($fields))
                                                    @foreach ($fields as $fieldKey => $fieldValue)
                                                        <div class="loan-app-field">
                                                            <div class="loan-app-field__label">{{ $labelize($fieldKey) }}
                                                            </div>
                                                            <div class="loan-app-field__value">{!! $formatValueHtml($fieldValue) !!}</div>
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <div class="loan-app-field">
                                                        <div class="loan-app-field__label">{{ $labelize($section) }}</div>
                                                        <div class="loan-app-field__value">{!! $formatValueHtml($fields) !!}</div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="loan-app-col">
                                        <div class="loan-app-card">
                                            <div class="loan-app-card__title">Business Details</div>
                                            <div class="loan-app-field">
                                                <div class="loan-app-field__label">Status</div>
                                                <div class="loan-app-field__value">No business details submitted yet.</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @else
                            <!-- First Name -->
                            <div class="form-group">
                                <label for="first_name" class="col-sm-3 control-label">First Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="first_name" id="first_name"
                                        value="{{ old('first_name', optional($borrower)->first_name) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="255">
                                    @error('first_name')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Last Name -->
                            <div class="form-group">
                                <label for="last_name" class="col-sm-3 control-label">Last Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="last_name" id="last_name"
                                        value="{{ old('last_name', optional($borrower)->last_name) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="255">
                                    @error('last_name')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Middle Name -->
                            <div class="form-group">
                                <label for="middle_name" class="col-sm-3 control-label">Middle Name</label>
                                <div class="col-sm-9">
                                    <input {{ $readonly ? 'readonly' : '' }} type="text" class="form-control"
                                        name="middle_name" id="middle_name"
                                        value="{{ old('middle_name', optional($borrower)->middle_name) }}"
                                        maxlength="255">
                                    @error('middle_name')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Date of Birth -->
                            <div class="form-group">
                                <label for="dob" class="col-sm-3 control-label">Date of Birth</label>
                                <div class="col-sm-9">
                                    <input type="date" class="form-control" name="dob" id="dob"
                                        value="{{ old('dob', optional($borrower)->dob) }}"
                                        {{ $readonly ? 'readonly' : '' }}>
                                    @error('dob')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Phone -->
                            <div class="form-group">
                                <label for="phone" class="col-sm-3 control-label">Phone</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="phone" id="phone"
                                        value="{{ old('phone', optional($borrower)->phone) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="15">
                                    @error('phone')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Other Phone -->
                            <div class="form-group">
                                <label for="other_phone" class="col-sm-3 control-label">Other Phone</label>
                                <div class="col-sm-9">
                                    <input type="text" {{ $readonly ? 'readonly' : '' }} class="form-control"
                                        name="other_phone" id="other_phone"
                                        value="{{ old('other_phone', optional($borrower)->other_phone) }}"
                                        maxlength="15">
                                    @error('other_phone')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- BVN -->
                            <div class="form-group">
                                <label for="bvn" class="col-sm-3 control-label">BVN</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="bvn" id="bvn"
                                        value="{{ old('bvn', optional($borrower)->bvn) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="11" inputmode="numeric">
                                    <input type="hidden" id="bvn-existing-verification-id"
                                        value="{{ optional($borrower)->bvn_verification_id }}">
                                    <input type="hidden" id="bvn-existing-verified"
                                        value="{{ optional($borrower->bvnVerification)->verified ? '1' : (optional($borrower->bvnVerification) ? '0' : '') }}">
                                    <input type="hidden" id="bvn-existing-message"
                                        value="{{ optional($borrower->bvnVerification)->message ?? '' }}">
                                    <input type="hidden" id="bvn-existing-status"
                                        value="{{ optional($borrower->bvnVerification)->status ?? '' }}">
                                    @error('bvn')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- NIN -->
                            <div class="form-group">
                                <label for="nin" class="col-sm-3 control-label">NIN</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="nin" id="nin"
                                        value="{{ old('nin', optional($borrower)->nin) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="11" inputmode="numeric">
                                    <input type="hidden" id="nin-existing-verification-id"
                                        value="{{ optional($borrower)->nin_verification_id }}">
                                    <input type="hidden" id="nin-existing-verified"
                                        value="{{ optional($borrower->ninVerification)->verified ? '1' : (optional($borrower->ninVerification) ? '0' : '') }}">
                                    <input type="hidden" id="nin-existing-message"
                                        value="{{ optional($borrower->ninVerification)->message ?? '' }}">
                                    <input type="hidden" id="nin-existing-status"
                                        value="{{ optional($borrower->ninVerification)->status ?? '' }}">
                                    @error('nin')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="form-group">
                                <label for="email" class="col-sm-3 control-label">Email</label>
                                <div class="col-sm-9">
                                    <input {{ $readonly ? 'readonly' : '' }} type="email" class="form-control"
                                        name="email" id="email"
                                        value="{{ old('email', optional($borrower)->email) }}" maxlength="255">
                                    @error('email')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="gender" class="col-sm-3 control-label">Gender</label>
                                <div class="col-sm-9">
                                    <input {{ $readonly ? 'readonly' : '' }} type="text" class="form-control"
                                        name="gender" id="gender"
                                        value="{{ old('gender', optional($borrower)->gender) }}" maxlength="255">
                                    @error('gender')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Address -->
                            <div class="form-group">
                                <label for="address" class="col-sm-3 control-label">Address</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="address" id="address"
                                        value="{{ old('address', optional($borrower)->address) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="500">
                                    @error('address')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- State -->
                            <div class="form-group">
                                <label for="state" class="col-sm-3 control-label">State</label>
                                <div class="col-sm-9">
                                    <input {{ $readonly ? 'readonly' : '' }} type="text" class="form-control"
                                        name="state" id="state"
                                        value="{{ old('state', optional($borrower)->state) }}" maxlength="255">
                                    @error('state')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Employment Type -->
                            <div class="form-group">
                                <label for="employment_type" class="col-sm-3 control-label">Employment Type</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="employment_type"
                                        id="employment_type"
                                        value="{{ old('employment_type', optional($borrower)->employment_type) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="255">
                                    @error('employment_type')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Employer -->
                            <div class="form-group">
                                <label for="employer" class="col-sm-3 control-label">Employer</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="employer" id="employer"
                                        value="{{ old('employer', optional($borrower)->employer) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="255">
                                    @error('employer')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="command" class="col-sm-3 control-label">Command</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="command" id="command"
                                        value="{{ old('command', optional($borrower)->command) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="255">
                                    @error('command')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- IPPIS -->
                            <div class="form-group">
                                <label for="ippis" class="col-sm-3 control-label">IPPIS</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="ippis" id="ippis"
                                        value="{{ old('ippis', optional($borrower)->ippis) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="50">
                                    @error('ippis')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Employment Date -->
                            <div class="form-group">
                                <label for="employment_date" class="col-sm-3 control-label">Employment Date</label>
                                <div class="col-sm-9">
                                    <input type="date" class="form-control" name="employment_date"
                                        id="employment_date"
                                        value="{{ old('employment_date', optional($borrower)->employment_date) }}"
                                        {{ $readonly ? 'readonly' : '' }}>
                                    @error('employment_date')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Grade Level -->
                            <div class="form-group">
                                <label for="grade_level" class="col-sm-3 control-label">Grade Level</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="grade_level" id="grade_level"
                                        value="{{ old('grade_level', optional($borrower)->grade_level) }}"
                                        {{ $readonly ? 'readonly' : '' }} maxlength="50">
                                    @error('grade_level')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Net Pay -->
                            <div class="form-group">
                                <label for="net_pay" class="col-sm-3 control-label">Net Pay</label>
                                <div class="col-sm-9">
                                    <input type="text" inputmode="numeric" class="form-control amount-field"
                                        name="net_pay" id="net_pay"
                                        value="{{ old('net_pay', optional($borrower)->net_pay) ? number_format((float) old('net_pay', optional($borrower)->net_pay)) : '' }}"
                                        {{ $readonly ? 'readonly' : '' }}>
                                    @error('net_pay')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Next of Kin</label>
                                <div class="col-sm-9">
                                    <div class="loan-app-card" style="box-shadow:none;border-color:#eef2f7;">
                                        <div class="loan-app-field">
                                            <span class="loan-app-field__label">Name</span>
                                            <span
                                                class="loan-app-field__value">{{ old('next_of_kin_name', optional($borrower)->next_of_kin_name ?? '-') }}</span>
                                        </div>
                                        <div class="loan-app-field">
                                            <span class="loan-app-field__label">Phone</span>
                                            <span
                                                class="loan-app-field__value">{{ old('next_of_kin_phone', optional($borrower)->next_of_kin_phone ?? '-') }}</span>
                                            @error('next_of_kin_phone')
                                                <span class="text-danger text-sm">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="loan-app-field">
                                            <span class="loan-app-field__label">Relationship</span>
                                            <span
                                                class="loan-app-field__value">{{ old('next_of_kin_relationship', optional($borrower)->next_of_kin_relationship ?? '-') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif


                        <br>
                        <br>

                        <!-- Purpose -->
                        <div class="form-group">
                            <label for="purpose" class="col-sm-3 control-label">Purpose</label>
                            <div class="col-sm-9">
                                <input {{ $readonly ? 'readonly' : '' }} type="text" class="form-control"
                                    name="purpose" id="purpose"
                                    value="{{ old('purpose', optional($borrower)->purpose) }}" maxlength="255">
                                @error('purpose')
                                    <span class="text-danger text-sm">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        @if (optional($borrower)->photo)
                            <div class="form-group">
                                <label for="photo" class="col-sm-3 control-label">Photo</label>
                                <div class="col-sm-9">
                                    <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->photo) }}" target="_blank">View Existing
                                        Photo</a>
                                </div>
                            </div>
                        @else
                            <div class="form-group">
                                <label for="photo" class="col-sm-3 control-label">Photo</label>
                                <div class="col-sm-9">
                                    <a href="#" target="_blank">No Passport Photograph</a>
                                </div>
                            </div>
                        @endif

                        <!-- ID Card -->
                        @if (optional($borrower)->id_card)
                            <div class="form-group">
                                <label for="id_card" class="col-sm-3 control-label">ID Card</label>
                                <div class="col-sm-9">
                                    <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->id_card) }}" target="_blank">View Existing
                                        ID Card</a>
                                </div>
                            </div>
                        @else
                            <div class="form-group">
                                <label for="id_card" class="col-sm-3 control-label">ID Card</label>
                                <div class="col-sm-9">
                                    <a href="#" target="_blank">No ID Card</a>
                                </div>
                            </div>
                        @endif

                        <!-- Payslip -->

                        @if ($readonly == false)
                            <div class="form-group">
                                <label for="purpose" class="col-sm-3 control-label">Payslip</label>
                                <div class="col-sm-9">
                                    <input type="file" class="form-control" name="payslip" id="payslip"
                                        value="{{ old('payslip', optional($borrower)->payslip) }}">
                                </div>
                            </div>
                        @endif

                        @if ($borrower->payslip)
                            <div class="form-group">
                                <label for="payslip"
                                    class="col-sm-3 control-label">{{ $readonly ? 'Payslip' : '' }}</label>
                                <div class="col-sm-9">
                                    <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->payslip) }}" target="_blank">View Existing
                                        Payslip</a>
                                </div>
                            </div>
                        @endif

                        <!-- Bank Statement -->
                        @if (optional($borrower)->bank_statement)
                            <div class="form-group">
                                <label for="bank_statement" class="col-sm-3 control-label">Bank Statement</label>
                                <div class="col-sm-9">
                                    <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->bank_statement) }}" target="_blank">View
                                        Existing Bank Statement</a>
                                </div>
                            </div>
                        @else
                            <div class="form-group">
                                <label for="bank_statement" class="col-sm-3 control-label">Bank Statement</label>
                                <div class="col-sm-9">
                                    <a href="#" target="_blank">No Bank Statement</a>
                                </div>
                            </div>
                        @endif


                        @if ($borrower->loan_form)
                            <div class="form-group">
                                <label for="payslip"
                                    class="col-sm-3 control-label">{{ $readonly ? 'Customer Loan Form' : '' }}</label>
                                <div class="col-sm-9">
                                    <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->loan_form) }}" target="_blank">View
                                        Customer Loan Form Payslip</a>
                                </div>
                            </div>
                        @endif



                        @if ($borrower && $borrower->other_files)
                            @php
                                $otherFiles = json_decode($borrower->other_files, true); // Decode JSON string to array
                            @endphp

                            @if (is_array($otherFiles) && count($otherFiles) > 0)
                                @foreach ($otherFiles as $file)
                                    <div class="form-group">
                                        <label for="payslip"
                                            class="col-sm-3 control-label">{{ $readonly ? 'Other Files' : '' }}</label>
                                        <div class="col-sm-9">
                                            <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($file) }}" target="_blank">View File
                                                {{ $loop->iteration }}</a>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="form-group">
                                    <label for="payslip"
                                        class="col-sm-3 control-label">{{ $readonly ? 'Other Files' : '' }}</label>
                                    <div class="col-sm-9">
                                        <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->other_files) }}" target="_blank">View
                                            Existing other_files</a>
                                    </div>
                                </div>
                            @endif
                        @endif


                        <div class="form-group">
                            <label for="tenor" class="col-sm-3 control-label">Tenor</label>
                            <div class="col-sm-9">
                                <input {{ $readonly ? 'readonly' : '' }} type="number" class="form-control"
                                    name="tenor" id="tenor"
                                    value="{{ old('tenor', optional($borrower)->tenor) }}" max="24">
                                @error('tenor')
                                    <span class="text-danger text-sm">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        @if (isset($borrower->customer_status) && $borrower->customer_status == 'Yes')
                            <!-- Loan Amount -->
                            <div class="form-group">
                                <label for="loan_amount" class="col-sm-3 control-label">New Loan Amount</label>
                                <div class="col-sm-9">
                                    <input {{ $readonly ? 'readonly' : '' }} type="text" inputmode="numeric"
                                        class="form-control" name="" id="loan_amount"
                                        value="{{ old('loan_amount', optional($borrower)->loan_amount) ? number_format((float) old('loan_amount', optional($borrower)->loan_amount)) : '' }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="loan_amount" class="col-sm-3 control-label">Pay Off</label>
                                <div class="col-sm-9">
                                    <input {{ $readonly ? 'readonly' : '' }} type="text" inputmode="numeric"
                                        class="form-control" name="" id="loan_amount"
                                        value="{{ old('pay_off', optional($borrower)->pay_off) ? number_format((float) old('pay_off', optional($borrower)->pay_off)) : '' }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="loan_amount" class="col-sm-3 control-label">Withdrawal</label>
                                <div class="col-sm-9">
                                    <input {{ $readonly ? 'readonly' : '' }} type="text" inputmode="numeric"
                                        class="form-control" name="" id="loan_amount"
                                        value="{{ old('withdrawal', optional($borrower)->withdrawal) ? number_format((float) old('withdrawal', optional($borrower)->withdrawal)) : '' }}">
                                </div>
                            </div>
                        @else
                            <!-- Loan Amount -->
                            <div class="form-group">
                                <label for="loan_amount" class="col-sm-3 control-label">Loan Amount</label>
                                <div class="col-sm-9">
                                    <input {{ $readonly ? 'readonly' : '' }} type="text" inputmode="numeric"
                                        class="form-control" name="" id="loan_amount"
                                        value="{{ old('loan_amount', optional($borrower)->loan_amount) ? number_format((float) old('loan_amount', optional($borrower)->loan_amount)) : '' }}">
                                </div>
                            </div>
                        @endif



                        @php

                            /*

                    <!-- Customer Status -->
                    <div class="form-group">
                        <label for="customer_status" class="col-sm-3 control-label">Customer Status</label>
                        <div class="col-sm-9">
                            <input
                                type="text"
                                class="form-control"
                                name="customer_status"
                                id="customer_status"
                                value="{{ old('customer_status', optional($borrower)->customer_status) }}"
                                {{ $readonly ? 'readonly' : '' }}
                                maxlength="3">
                        </div>
                    </div>
                    <!-- Photo -->
                    <div class="form-group">
                        <label for="photo" class="col-sm-3 control-label">Photo</label>
                        <div class="col-sm-9">
                            <input
                                type="file"
                                name="photo"
                                id="photo"
                                class="form-control"
                                accept="image/*">
                            <!-- Display existing photo link if available -->
                            @if (optional($borrower)->photo)
<a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->photo) }}" target="_blank">View Existing Photo</a>
@endif
                        </div>
                    </div>

                    <!-- ID Card -->
                    <div class="form-group">
                        <label for="id_card" class="col-sm-3 control-label">ID Card</label>
                        <div class="col-sm-9">
                            <input
                                type="file"
                                name="id_card"
                                id="id_card"
                                class="form-control"
                                accept="image/*">
                            <!-- Display existing ID card link if available -->
                            @if (optional($borrower)->id_card)
<a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->id_card) }}" target="_blank">View Existing ID Card</a>
@endif
                        </div>
                    </div>

                    <!-- Payslip -->
                    <div class="form-group">
                        <label for="payslip" class="col-sm-3 control-label">Payslip</label>
                        <div class="col-sm-9">
                            <input
                                type="file"
                                name="payslip"
                                id="payslip"
                                class="form-control"
                                accept="application/pdf, image/*">
                            <!-- Display existing payslip link if available -->
                            @if (optional($borrower)->payslip)
<a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->payslip) }}" target="_blank">View Existing Payslip</a>
@endif
                        </div>
                    </div>

                    <!-- Bank Statement -->
                    <div class="form-group">
                        <label for="bank_statement" class="col-sm-3 control-label">Bank Statement</label>
                        <div class="col-sm-9">
                            <input
                                type="file"
                                name="bank_statement"
                                id="bank_statement"
                                class="form-control"
                                accept="application/pdf, image/*">
                            <!-- Display existing bank statement link if available -->
                            @if (optional($borrower)->bank_statement)
<a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->bank_statement) }}" target="_blank">View Existing Bank Statement</a>
@endif
                        </div>
                    </div>

                    */
                        @endphp

                        <!-- Account Officer Code -->
                        <div class="form-group">
                            <label for="officer_name" class="col-sm-3 control-label">Loan Officer</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" name="account_officer_code"
                                    id="account_officer_code"
                                    value="{{ old('officer_name', optional($borrower)->officer_name) }}"
                                    {{ $readonly ? 'readonly' : '' }} maxlength="50">
                            </div>
                        </div>




                        <div class="form-group">
                            <label for="loan_amount" class="col-sm-3 control-label">Loan Application Date:</label>
                            <div class="col-sm-9">
                                <input {{ $readonly ? 'readonly' : '' }} type="text" class="form-control"
                                    name="" id="loan_amount"
                                    value="{{ date('d F, Y h:i a', strtotime($borrower->created_at)) }}">
                            </div>
                        </div>



                        @if (
                            (auth()->user() &&
                                auth()->user()->staff &&
                                auth()->user()->staff->role &&
                                auth()->user()->staff->role->role_name == 'Credit Manager') ||
                                (auth()->user() &&
                                    auth()->user()->staff &&
                                    auth()->user()->staff->role &&
                                    auth()->user()->staff->role->role_name == 'Credit Department'))
                            <div class="panel panel-default">
                                <div class="panel-body {{ $flag ? 'bg-red' : 'bg-gray' }} text-bold">Credit Officer
                                    Approval: {{ $flag ? 'This customer has several loans' : '' }}</div>

                                @if ($flag)
                                    <table class="table table-striped">
                                        <tr>
                                            <td>Customer Name</td>
                                            <td>Booked By</td>
                                            <td>Origination Date</td>
                                            <td>Loan Amount</td>
                                            <td>Status</td>
                                        </tr>
                                        @foreach ($exist as $p)
                                            <tr>
                                                <td>{{ $p->first_name . '  ' . $p->last_name }}</td>
                                                <td>{{ $p->officer_name }}</td>
                                                <td>{{ date('F d, Y h:i:s a', strtotime($p->created_at)) }}</td>
                                                <td>{{ number_format((float) $p->loan_amount) }}</td>
                                                <td>{{ $p->status }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                @endif
                            </div>
                            <!-- Tenor -->
                            <div class="form-group">
                                <label for="tenor" class="col-sm-3 control-label">Approved Tenor</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" name="approved_tenor" id="tenor"
                                        value="{{ old('tenor', optional($borrower)->approved_tenor) }}" max="24">
                                    @error('approved_tenor')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="first_repayment_date" class="col-sm-3 control-label">First Repayment Date
                                    (Moratorium)</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="first_repayment_date"
                                        id="inputBorrowerDob"
                                        value="{{ old('first_repayment_date', optional($borrower)->first_repayment_date) }}">
                                    @error('first_repayment_date')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Loan Amount -->
                            <div class="form-group">
                                <label for="loan_amount" class="col-sm-3 control-label">Approved Loan Amount</label>
                                <div class="col-sm-9">
                                    <input type="text" inputmode="numeric" class="form-control amount-field"
                                        name="approved_amount" id="loan_amount"
                                        value="{{ old('loan_amount', optional($borrower)->approved_amount) ? number_format((float) old('loan_amount', optional($borrower)->approved_amount)) : '' }}">
                                    @error('approved_amount')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="pay_off" class="col-sm-3 control-label">Approved Payoff Amount</label>
                                <div class="col-sm-9">
                                    <input type="text" inputmode="numeric" class="form-control amount-field"
                                        name="pay_off" id="pay_off"
                                        value="{{ old('pay_off', optional($borrower)->pay_off) ? number_format((float) old('pay_off', optional($borrower)->pay_off)) : '' }}">
                                    @error('pay_off')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="withdrawal" class="col-sm-3 control-label">Approved Withdrawal Amount</label>
                                <div class="col-sm-9">
                                    <input type="text" inputmode="numeric" class="form-control amount-field"
                                        name="withdrawal" id="withdrawal"
                                        value="{{ old('withdrawal', optional($borrower)->withdrawal) ? number_format((float) old('withdrawal', optional($borrower)->withdrawal)) : '' }}">
                                    @error('withdrawal')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="loan_amount" class="col-sm-3 control-label">Savings Product</label>
                                <div class="col-sm-9">
                                    <select required class="form-control" name="savings_product_id">
                                        <!-- <option>-- Select Customer Savings Product  --</option> -->
                                        @foreach ($savings_product as $p)
                                            <option {{ $p->id == $borrower->savings_product_id ? 'selected' : '' }}
                                                value="{{ $p->id }}">{{ $p->product_name }}</option>
                                        @endforeach
                                    </select>
                                    @error('savings_product_id')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        @elseif(
                            (auth()->user() &&
                                auth()->user()->staff &&
                                auth()->user()->staff->role &&
                                auth()->user()->staff->role->role_name == 'Operations Manager') ||
                                (auth()->user() &&
                                    auth()->user()->staff &&
                                    auth()->user()->staff->role &&
                                    auth()->user()->staff->role->role_name == 'Operations Department'))
                            <div class="form-group">
                                <label for="savings_account_no" class="col-sm-3 control-label">Linked Savings Account
                                    No</label>
                                <div class="col-sm-9">
                                    <input required type="number" class="form-control numeral" name="savings_account_no"
                                        id="savings_account_no"
                                        value="{{ old('savings_account_no', optional($borrower)->savings_account_no) }}">
                                    @error('savings_account_no')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        @else
                            <input type="hidden" class="form-control" name="approved_tenor" id="tenor"
                                value="{{ old('tenor', optional($borrower)->approved_tenor) }}">

                            <input type="hidden" class="form-control numeral" name="approved_amount" id="loan_amount"
                                value="{{ old('loan_amount', optional($borrower)->approved_amount) }}">

                        @endif

                        @if ($borrower->feedback != '')
                            <div class="form-group">
                                <label for="loan_amount" class="col-sm-3 control-label">Remark</label> <br>
                                <div class="col-sm-9" style="max-height: 220px; overflow-y: scroll;">
                                    {!! str_replace('_', ' ', $borrower->feedback) !!}

                                    @if ($borrower->rejection_reason != '')
                                        <br>
                                        <br>
                                        <br>
                                        <p>Rejection Reason:</p>
                                        {!! $borrower->rejection_reason !!}
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="loan_amount" class="col-sm-3 control-label">Your Remark</label>
                            <div class="col-sm-9">
                                <textarea required class="form-control" name="feedback" id="feedback">{{ old('feedback') }}</textarea>
                                @error('feedback')
                                    <span class="text-danger text-sm">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        @if ($staff)
                            <div class="form-group">
                                <label for="loan_amount" class="col-sm-3 control-label">Minute to Staff</label>
                                <div class="col-sm-9">
                                    <select class="form-control select2" name="email">
                                        <option value="">-- Select Department --</option>
                                        @foreach ($departments as $role)
                                            @if (isset($role) && $role->id != (auth()->user()->staff->role->id ?? null))
                                                <option data-type="department" value="{{ $role->role_name }}">
                                                    {{ $role->role_name }}</option>
                                            @endif
                                        @endforeach
                                        <option>-- Select Staff --</option>
                                        @foreach ($staff as $s)
                                            @if (isset($s) && $s->id != auth()->user()->staff->id ?? null)
                                                <option data-user="{{ auth()->user()->staff->id }}"
                                                    data-staffid="{{ $s->id }}" value="{{ $s->email }}">
                                                    {{ $s->first_name . ' ' . $s->last_name }}
                                                    {{ $s->role && $s->role->role_name ? '(' . $s->role->role_name . ')' : '' }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                    @error('email')
                                        <span class="text-danger text-sm">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <input type="hidden" name="borrower_id" value="{{ $borrower->id }}" />

                        @php
                            // Latest AI assessment for this application (Credit AI): shown next to the
                            // decision, and any disagreement is recorded with the approval.
                            $aiAssessment = \Illuminate\Support\Facades\DB::table('credit_assessments')
                                ->where('loan_application_id', $borrower->id)->orderByDesc('version')->first(['risk']);
                            $aiRisk = $aiAssessment ? (json_decode((string) $aiAssessment->risk, true) ?: []) : [];
                        @endphp
                        @if (!empty($aiRisk['recommendation']) && $borrower->manager_approval != 'approved')
                            <div class="form-group">
                                <label class="col-sm-3 control-label">AI recommendation</label>
                                <div class="col-sm-9">
                                    <p class="form-control-static">
                                        <strong class="{{ ['Approve' => 'text-success', 'Conditional Approval' => 'text-warning', 'Decline' => 'text-danger'][$aiRisk['recommendation']] ?? '' }}">{{ $aiRisk['recommendation'] }}</strong>
                                        — grade {{ $aiRisk['grade'] ?? '?' }}, probability of default {{ isset($aiRisk['pd']) ? number_format($aiRisk['pd'] * 100, 1).'%' : '?' }}
                                        <a href="/credit-assessment-memo/{{ $borrower->id }}" target="_blank" class="small">see memo</a>
                                    </p>
                                    <select name="ai_override_reason" class="form-control">
                                        <option value="">If your decision differs from the AI, why? (optional)</option>
                                        @foreach (config('credit_ai.override_reasons') as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="ai_override_note" class="form-control" maxlength="2000" style="margin-top:6px" placeholder="Note (optional)">
                                </div>
                            </div>
                        @endif

                        <!-- Submit Button -->
                        <!-- Approve and Reject Buttons -->
                        @if ($borrower->manager_approval != 'approved')
                            <div class="form-group">
                                <div class="col-sm-offset-3 col-sm-9">
                                    @if (auth()->user() &&
                                            auth()->user()->staff &&
                                            auth()->user()->staff->role &&
                                            auth()->user()->staff->role->role_name == 'Sales Department' &&
                                            $borrower->status != 'approved')
                                        <button type="submit" name="approval" value="approved"
                                            class="btn btn-success">Submit Application</button>
                                    @elseif(
                                        ((auth()->user() &&
                                            auth()->user()->staff &&
                                            auth()->user()->staff->role &&
                                            auth()->user()->staff->role->role_name == 'Operations Manager') ||
                                            (auth()->user() &&
                                                auth()->user()->staff &&
                                                auth()->user()->staff->role &&
                                                auth()->user()->staff->role->role_name == 'Operations Department')) &&
                                            $borrower->credit_approval == 'approved')
                                        <button type="submit" name="approval" value="approved"
                                            class="btn btn-success">Submit Application</button>
                                    @elseif(auth()->user() &&
                                            auth()->user()->staff &&
                                            auth()->user()->staff->role &&
                                            auth()->user()->staff->role->role_name == 'Sales Department Manager' &&
                                            $borrower->status != 'approved')
                                        <button type="submit" name="approval" value="approved"
                                            class="btn btn-success js-confirm-approval">Approve</button>
                                        <button type="submit" name="approval" value="update_required"
                                            class="btn btn-success">Request Update</button>
                                    @elseif(
                                        ((auth()->user() &&
                                            auth()->user()->staff &&
                                            auth()->user()->staff->role &&
                                            auth()->user()->staff->role->role_name == 'Credit Manager') ||
                                            (auth()->user() &&
                                                auth()->user()->staff &&
                                                auth()->user()->staff->role &&
                                                auth()->user()->staff->role->role_name == 'Credit Department')) &&
                                            $borrower->status != 'approved')
                                        <button type="submit" name="approval" value="approved"
                                            class="btn btn-success js-confirm-approval">Approve</button>
                                        <button type="submit" name="approval" value="update_required"
                                            class="btn btn-success">Request Update</button>
                                    @elseif(
                                        ((auth()->user() &&
                                            auth()->user()->staff &&
                                            auth()->user()->staff->role &&
                                            auth()->user()->staff->role->role_name == 'Branch Manager') ||
                                            (auth()->user() &&
                                                auth()->user()->staff &&
                                                auth()->user()->staff->role &&
                                                auth()->user()->staff->role->role_name == 'Audit Department')) &&
                                            $borrower->status != 'approved')
                                        <button type="submit" name="approval" value="approved"
                                            class="btn btn-success js-confirm-approval">Approve</button>
                                    @elseif($borrower->status == 'approved')
                                        <button type="button" id="" class="btn btn-success">Loan Application
                                            Approved and Disbursed!</button>
                                    @endif
                                    {{-- Reject is a remark + reject action, not gated to a specific
                                         maker-checker stage — any staff viewing this application can reject it. --}}
                                    @if ($borrower->status != 'approved')
                                        <button type="submit" name="approval" value="rejected" id=""
                                            class="btn btn-danger js-confirm-approval">Reject</button>
                                    @endif
                                    @php
                                        $hasMbsCredentials = !empty(
                                            optional($borrower)->data['financial_info']['mbs_token']
                                        );
                                        $hasBankStatement = !empty(optional($borrower)->bank_statement_summary);
                                        $hasMemo = !empty(optional($borrower)->data['credit_assessment_memo']);
                                    @endphp
                                    @if ($hasMbsCredentials)
                                        <button type="button"
                                            class="btn {{ $hasBankStatement ? 'btn-success' : 'btn-warning' }}"
                                            onclick="if(confirm('{{ $hasBankStatement ? 'Bank statement already fetched. Re-fetch and overwrite?' : 'Fetch bank statement from MBS?' }}')) { document.getElementById('mbs-fetch-form').submit(); }"
                                            title="{{ $hasBankStatement ? 'Statement fetched — click to re-fetch' : 'Bank statement not yet fetched' }}">
                                            <i class="fa fa-bank"></i>
                                            {{ $hasBankStatement ? 'Re-fetch Statement' : 'Fetch Bank Statement' }}
                                        </button>
                                    @endif
                                    @if ($hasMemo)
                                        <a href="/credit-assessment-memo/{{ $borrower->id }}" target="_blank"
                                            class="btn btn-info" title="View credit assessment memo">
                                            <i class="fa fa-file-text"></i> View Memo
                                        </a>
                                        <a href="/borrowers/loan_application/{{ $borrower->id }}/regenerate-memo"
                                            target="_blank" class="btn btn-warning"
                                            title="Regenerate credit assessment memo"
                                            onclick="return confirm('Regenerate the credit assessment memo? The existing one will be replaced.')">
                                            <i class="fa fa-refresh"></i> Regenerate Memo
                                        </a>
                                    @else
                                        <a href="/borrowers/loan_application/{{ $borrower->id }}/generate-memo"
                                            target="_blank" class="btn btn-info" title="Generate credit assessment memo">
                                            <i class="fa fa-file-text"></i> Generate Memo
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif

                    </form>

                    @if ($borrower)
                        <form id="mbs-fetch-form" method="POST"
                            action="/borrowers/loan_application/{{ $borrower->id }}/fetch-mbs-statement"
                            style="display:none;">
                            @csrf
                        </form>
                    @endif

                    {{-- Loan Files Section --}}
                    @if ($borrower)
                        <div class="box box-primary" style="margin-top:24px;">
                            <div class="box-header with-border">
                                <h3 class="box-title"><i class="fa fa-paperclip"></i> Loan Files</h3>
                            </div>
                            <div class="box-body">
                                @if (session('success'))
                                    <div class="alert alert-success alert-dismissible">
                                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                                        {{ session('success') }}
                                    </div>
                                @endif

                                @if ($borrower->documents->count() > 0)
                                    <table class="table table-bordered table-striped" style="margin-bottom:20px;">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Label</th>
                                                <th>File</th>
                                                <th>Uploaded</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($borrower->documents as $doc)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $doc->field_key }}</td>
                                                    <td>
                                                        <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($doc->file) }}" target="_blank">
                                                            <i class="fa fa-file"></i> View
                                                        </a>
                                                    </td>
                                                    <td>{{ $doc->created_at ? $doc->created_at->format('d M Y') : '-' }}
                                                    </td>
                                                    <td>
                                                        @canDelete <form method="POST"
                                                            action="/borrowers/loan_application/files/{{ $doc->id }}"
                                                            style="display:inline;">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-xs btn-danger"
                                                                onclick="return confirm('Delete this file?')">
                                                                <i class="fa fa-trash"></i> Delete
                                                            </button>
                                                        </form> @endcanDelete
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <p class="text-muted">No files uploaded yet.</p>
                                @endif

                                <hr>
                                <h4 style="margin-bottom:14px;">Upload New File</h4>
                                <form method="POST" action="/borrowers/loan_application/{{ $borrower->id }}/files"
                                    enctype="multipart/form-data" class="form-horizontal">
                                    @csrf
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Label / Description</label>
                                        <div class="col-sm-6">
                                            <select id="file-label-select" class="form-control"
                                                onchange="handleFileLabelChange(this)">
                                                <option value="">-- Select a label --</option>
                                                <option value="Photo">Photo</option>
                                                <option value="ID Card">ID Card</option>
                                                <option value="National ID">National ID</option>
                                                <option value="International Passport">International Passport</option>
                                                <option value="Driver's License">Driver's License</option>
                                                <option value="Voter's Card">Voter's Card</option>
                                                <option value="Payslip">Payslip</option>
                                                <option value="Bank Statement">Bank Statement</option>
                                                <option value="Customer Loan Form">Customer Loan Form</option>
                                                <option value="Offer Letter">Offer Letter</option>
                                                <option value="Employment Letter">Employment Letter</option>
                                                <option value="Utility Bill">Utility Bill</option>
                                                <option value="Business Registration Certificate">Business Registration
                                                    Certificate</option>
                                                <option value="CAC Document">CAC Document</option>
                                                <option value="Tax Clearance Certificate">Tax Clearance Certificate
                                                </option>
                                                <option value="Guarantor Form">Guarantor Form</option>
                                                <option value="Other">Other (Custom)...</option>
                                            </select>
                                            <input type="text" id="file-label-custom" name="label"
                                                class="form-control" placeholder="Enter custom label..." maxlength="255"
                                                style="margin-top:6px; display:none;">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">File <span
                                                class="text-danger">*</span></label>
                                        <div class="col-sm-6">
                                            <input type="file" name="file" class="form-control" required>
                                            <small class="text-muted">Allowed: PDF, JPG, PNG, DOC, DOCX &mdash; Max
                                                5MB</small>
                                        </div>
                                    </div>
                                    @php
                                        $mbsPinStored = optional($borrower)->data['financial_info']['mbs_pin'] ?? null;
                                    @endphp
                                    @if ($mbsPinStored)
                                        <input type="hidden" name="bank_statement_password"
                                            value="{{ $mbsPinStored }}">
                                    @else
                                        <div class="form-group" id="bank-statement-password-group" style="display:none;">
                                            <label class="col-sm-3 control-label">PDF Password <small
                                                    class="text-muted">(MBS PIN)</small></label>
                                            <div class="col-sm-6">
                                                <input type="password" name="bank_statement_password"
                                                    id="bank-statement-password" class="form-control"
                                                    placeholder="Enter MBS PIN — required for password-protected PDFs">
                                                <small class="text-muted">The MBS PIN is not on file. Enter it if this PDF
                                                    is password-protected.</small>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="form-group">
                                        <div class="col-sm-offset-3 col-sm-6">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-upload"></i> Upload File
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif

                    {{-- Supported Banks --}}
                    <div class="box box-default" style="border-top:3px solid #6f42c1; margin-top:20px;">
                        <div class="box-header with-border" style="background:#f3eefe;">
                            <h3 class="box-title" style="color:#6f42c1;">
                                <i class="fa fa-university"></i> Banks with Automatic PDF Statement Parsing
                            </h3>
                        </div>
                        <div class="box-body" style="background:#faf8ff;">
                            <ul style="columns:2; padding-left:18px; margin:0; color:#4a3670;">
                                <li>RexMfb</li>
                                <li>Access Bank</li>
                                <li>Fidelity Bank</li>
                                <li>First Bank</li>
                                <li>GTBank</li>
                                <li>Kuda</li>
                                <li>OPay</li>
                                <li>Polaris Bank</li>
                                <li>Stanbic IBTC</li>
                                <li>Sterling Bank</li>
                                <li>Zenith Bank</li>
                            </ul>
                            <p style="margin:10px 0 0; color:#888; font-size:12px;">Other banks will be processed using the
                                generic parser.</p>
                        </div>
                    </div>

                    <!-- BVN Verification Modal -->
                    <div id="bvnModal" class="modal" tabindex="-1" role="dialog">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">BVN Verification</h5>
                                    <button type="button" class="close" aria-label="Close" onclick="closeBvnModal()">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="loan-app-verify-status" id="bvn-status">Ready to validate BVN.</div>
                                    <div class="loan-app-verify-grid">
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">BVN</div>
                                            <div class="loan-app-verify-item__value" id="bvn-value">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Verified</div>
                                            <div class="loan-app-verify-item__value" id="bvn-verified">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Message</div>
                                            <div class="loan-app-verify-item__value" id="bvn-message">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Verification ID</div>
                                            <div class="loan-app-verify-item__value" id="bvn-verification-id">-</div>
                                        </div>
                                    </div>

                                    <div class="loan-app-verify-grid" id="bvn-match-grid"
                                        style="margin-top: 12px; display: none;">
                                        <div class="loan-app-verify-item" style="grid-column: 1 / -1;">
                                            <div class="loan-app-verify-item__label" style="font-weight: 600;">Field Match
                                                Summary</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">First Name</div>
                                            <div class="loan-app-verify-item__value" id="bvn-match-firstname">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Last Name</div>
                                            <div class="loan-app-verify-item__value" id="bvn-match-lastname">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Middle Name</div>
                                            <div class="loan-app-verify-item__value" id="bvn-match-middlename">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Date of Birth</div>
                                            <div class="loan-app-verify-item__value" id="bvn-match-dob">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Phone</div>
                                            <div class="loan-app-verify-item__value" id="bvn-match-phone">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Gender</div>
                                            <div class="loan-app-verify-item__value" id="bvn-match-gender">-</div>
                                        </div>
                                    </div>

                                    <div class="loan-app-verify-grid" id="bvn-detail-grid" style="margin-top: 12px;">
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Name</div>
                                            <div class="loan-app-verify-item__value" id="bvn-name">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Title</div>
                                            <div class="loan-app-verify-item__value" id="bvn-title">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">First Name</div>
                                            <div class="loan-app-verify-item__value" id="bvn-firstname">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Middle Name</div>
                                            <div class="loan-app-verify-item__value" id="bvn-middlename">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Last Name</div>
                                            <div class="loan-app-verify-item__value" id="bvn-lastname">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Date of Birth</div>
                                            <div class="loan-app-verify-item__value" id="bvn-dob">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Gender</div>
                                            <div class="loan-app-verify-item__value" id="bvn-gender">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Phone</div>
                                            <div class="loan-app-verify-item__value" id="bvn-phone">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Email</div>
                                            <div class="loan-app-verify-item__value" id="bvn-email">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Residential Address</div>
                                            <div class="loan-app-verify-item__value" id="bvn-address">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">LGA of Origin</div>
                                            <div class="loan-app-verify-item__value" id="bvn-lga">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">State of Origin</div>
                                            <div class="loan-app-verify-item__value" id="bvn-origin-state">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">State of Residence</div>
                                            <div class="loan-app-verify-item__value" id="bvn-residence-state">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Nationality</div>
                                            <div class="loan-app-verify-item__value" id="bvn-nationality">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Marital Status</div>
                                            <div class="loan-app-verify-item__value" id="bvn-marital-status">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Enrollment Bank</div>
                                            <div class="loan-app-verify-item__value" id="bvn-enrollment-bank">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Enrollment Branch</div>
                                            <div class="loan-app-verify-item__value" id="bvn-enrollment-branch">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Account Level</div>
                                            <div class="loan-app-verify-item__value" id="bvn-level">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Registration Date</div>
                                            <div class="loan-app-verify-item__value" id="bvn-registration-date">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Watch Listed</div>
                                            <div class="loan-app-verify-item__value" id="bvn-watch-listed">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Name on Card</div>
                                            <div class="loan-app-verify-item__value" id="bvn-name-on-card">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Photo</div>
                                            <div class="loan-app-verify-item__value">
                                                <img id="bvn-photo" alt="BVN Photo"
                                                    style="max-width: 140px; display: none;" />
                                            </div>
                                        </div>
                                    </div>

                                    {{-- <div id="bvn-detail-link" style="margin-bottom: 12px; display: none;">
                                        <a class="loan-app-file" target="_blank" href="#">
                                            <i class="fa fa-external-link"></i> View Full Verification Details
                                        </a>
                                    </div> --}}

                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        onclick="closeBvnModal()">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- NIN Verification Modal -->
                    <div id="ninModal" class="modal" tabindex="-1" role="dialog">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">NIN Verification</h5>
                                    <button type="button" class="close" aria-label="Close" onclick="closeNinModal()">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="loan-app-verify-status" id="nin-status">Ready to validate NIN.</div>
                                    <div class="loan-app-verify-grid">
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">NIN</div>
                                            <div class="loan-app-verify-item__value" id="nin-value">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Verified</div>
                                            <div class="loan-app-verify-item__value" id="nin-verified">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Message</div>
                                            <div class="loan-app-verify-item__value" id="nin-message">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Verification ID</div>
                                            <div class="loan-app-verify-item__value" id="nin-verification-id">-</div>
                                        </div>
                                    </div>

                                    <div class="loan-app-verify-grid" id="nin-match-grid"
                                        style="margin-top: 12px; display: none;">
                                        <div class="loan-app-verify-item" style="grid-column: 1 / -1;">
                                            <div class="loan-app-verify-item__label" style="font-weight: 600;">Field Match
                                                Summary</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">First Name</div>
                                            <div class="loan-app-verify-item__value" id="nin-match-firstname">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Last Name</div>
                                            <div class="loan-app-verify-item__value" id="nin-match-lastname">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Middle Name</div>
                                            <div class="loan-app-verify-item__value" id="nin-match-middlename">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Date of Birth</div>
                                            <div class="loan-app-verify-item__value" id="nin-match-dob">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Phone</div>
                                            <div class="loan-app-verify-item__value" id="nin-match-phone">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Gender</div>
                                            <div class="loan-app-verify-item__value" id="nin-match-gender">-</div>
                                        </div>
                                    </div>

                                    <div class="loan-app-verify-grid" id="nin-detail-grid" style="margin-top: 12px;">
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Name</div>
                                            <div class="loan-app-verify-item__value" id="nin-name">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">First Name</div>
                                            <div class="loan-app-verify-item__value" id="nin-firstname">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Middle Name</div>
                                            <div class="loan-app-verify-item__value" id="nin-middlename">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Last Name</div>
                                            <div class="loan-app-verify-item__value" id="nin-lastname">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Date of Birth</div>
                                            <div class="loan-app-verify-item__value" id="nin-dob">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Gender</div>
                                            <div class="loan-app-verify-item__value" id="nin-gender">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Phone</div>
                                            <div class="loan-app-verify-item__value" id="nin-phone">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Email</div>
                                            <div class="loan-app-verify-item__value" id="nin-email">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Address</div>
                                            <div class="loan-app-verify-item__value" id="nin-address">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">State</div>
                                            <div class="loan-app-verify-item__value" id="nin-state">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Nationality</div>
                                            <div class="loan-app-verify-item__value" id="nin-nationality">-</div>
                                        </div>
                                        <div class="loan-app-verify-item">
                                            <div class="loan-app-verify-item__label">Photo</div>
                                            <div class="loan-app-verify-item__value">
                                                <img id="nin-photo" alt="NIN Photo"
                                                    style="max-width: 140px; display: none;" />
                                            </div>
                                        </div>
                                    </div>

                                    {{-- <div id="nin-detail-link" style="margin-bottom: 12px; display: none;">
                                        <a class="loan-app-file" target="_blank" href="#">
                                            <i class="fa fa-external-link"></i> View Full Verification Details
                                        </a>
                                    </div> --}}

                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        onclick="closeNinModal()">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CRC Check Modal -->
                    <div id="crcModal" class="modal" tabindex="-1" role="dialog">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">CRC Credit Reference Check</h5>
                                    <button type="button" class="close" aria-label="Close"
                                        onclick="closeCrcModal()">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="loan-app-verify-status" id="crc-status">Ready to run CRC check.</div>

                                    <!-- Search Results Table -->
                                    <div id="crc-search-results" style="display: none; margin-top: 12px;">
                                        <h5 style="font-weight: 600; margin-bottom: 10px;">Search Results (<span
                                                id="crc-result-count">0</span> found)</h5>
                                        <div style="overflow-x: auto;">
                                            <table class="table table-bordered table-striped" id="crc-results-table">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 40px;"><input type="checkbox"
                                                                id="crc-select-all"></th>
                                                        <th>Primary</th>
                                                        <th>Name</th>
                                                        <th>Bureau ID</th>
                                                        <th>Date of Birth</th>
                                                        <th>Gender</th>
                                                        <th>Phone</th>
                                                        <th>Confidence</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="crc-results-body"></tbody>
                                            </table>
                                        </div>
                                        <button type="button" class="btn btn-primary" id="crc-merge-btn"
                                            style="margin-top: 10px;">
                                            <i class="fa fa-file-text"></i> Get Merged Credit Report
                                        </button>
                                    </div>

                                    <!-- Merge Report Results -->
                                    <div id="crc-merge-results" style="display: none; margin-top: 12px;">
                                        <div id="crc-report-data" style="max-height: 500px; overflow-y: auto;"></div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        onclick="closeCrcModal()">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Credit Registry Modal -->
                    <div id="creditRegistryModal" class="modal" tabindex="-1" role="dialog">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Credit Registry</h5>
                                    <button type="button" class="close" aria-label="Close"
                                        onclick="closeCreditRegistryModal()">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="loan-app-verify-status" id="cr-status">Ready to run Credit Registry
                                        check.
                                    </div>

                                    <!-- Search Results -->
                                    <div id="cr-search-results" style="display: none; margin-top: 12px;">
                                        <h5 style="font-weight: 600; margin-bottom: 10px;">Customer Matches (<span
                                                id="cr-result-count">0</span> found)</h5>
                                        <div style="overflow-x: auto;">
                                            <table class="table table-bordered table-striped" id="cr-results-table">
                                                <thead>
                                                    <tr>
                                                        <th>Select</th>
                                                        <th>Registry ID</th>
                                                        <th>Name</th>
                                                        <th>BVN</th>
                                                        <th>Date of Birth</th>
                                                        <th>Gender</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="cr-results-body"></tbody>
                                            </table>
                                        </div>
                                        <button type="button" class="btn btn-primary" id="cr-report-btn"
                                            style="margin-top: 10px;">
                                            <i class="fa fa-file-text"></i> Get Account Report
                                        </button>
                                    </div>

                                    <!-- Report Results -->
                                    <div id="cr-report-results" style="display: none; margin-top: 12px;">
                                        <div id="cr-report-data" style="max-height: 500px; overflow-y: auto;"></div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        onclick="closeCreditRegistryModal()">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Rejection Reason Modal -->
                    <div id="rejectionModal" class="modal" tabindex="-1" role="dialog">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <form id="rejectionForm" method="POST" action="/credit-loan-applications">
                                    @csrf

                                    <input type="hidden" name="borrower_id" value="{{ $borrower->id }}" />
                                    <div class="modal-header">
                                        <h5 class="modal-title">Reason for Rejection</h5>
                                        <button type="button" class="close" data-dismiss="modal"
                                            aria-label="Close" onclick="closeModal()">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <textarea name="rejection_reason" class="form-control" rows="4"
                                            placeholder="Enter reason for rejection..." required></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary"
                                            onclick="closeModal()">Cancel</button>
                                        <button name="approval" value="rejection" type="submit"
                                            class="btn btn-danger">Submit Rejection</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Styles for Modal (if not using Bootstrap) -->
                    <style>
                        .form-horizontal .form-group {
                            margin-right: -15px;
                            margin-left: -15px;
                            align-items: center;
                            display: flex;
                        }

                        .modal {
                            display: none;
                            position: fixed;
                            z-index: 1050;
                            left: 0;
                            top: 0;
                            width: 100%;
                            height: 100%;
                            overflow: auto;
                            background-color: rgba(0, 0, 0, 0.5);
                        }

                        .modal-dialog {
                            position: relative;
                            margin: 10% auto;
                            width: 500px;
                        }

                        .modal-content {
                            background-color: #fff;
                            padding: 20px;
                            border-radius: 5px;
                        }
                    </style>

                    <!-- JavaScript to Handle Modal -->
                    <script>
                        // Open the modal when Reject button is clicked
                        // document.getElementById('rejectButton').addEventListener('click', function() {
                        //     document.getElementById('rejectionModal').style.display = 'block';
                        // });

                        // Close the modal
                        // function closeModal() {
                        //     document.getElementById('rejectionModal').style.display = 'none';
                        // }

                        // Close modal when clicking outside the modal content
                        // window.onclick = function(event) {
                        //     const modal = document.getElementById('rejectionModal');
                        //     if (event.target === modal) {
                        //         closeModal();
                        //     }
                        // }
                    </script>




                </div>
            </div>
            <script>
                $("#pre_loader").hide();
            </script>

        </section>
    </div><!-- /.content-wrapper -->

@endsection

@push('script')
    <script src="/plugins/select2/select2.full.min.js"></script>
    <script src="/include/js/confirm_dialog1.js"></script>
    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const firstNameInput = document.getElementById('inputBorrowerFirstName').value.trim();
            const lastNameInput = document.getElementById('inputBorrowerLastName').value.trim();
            let isValid = true;

            if (firstNameInput === '') {
                document.getElementById('firstNameError').textContent = 'First Name is required.';
                isValid = false;
            }

            if (lastNameInput === '') {
                document.getElementById('lastNameError').textContent = 'Last Name is required.';
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    </script>
    <script>
        function handleFileLabelChange(select) {
            var customInput = document.getElementById('file-label-custom');
            var passwordGroup = document.getElementById('bank-statement-password-group');
            if (select.value === 'Other') {
                customInput.style.display = 'block';
                customInput.required = true;
                customInput.value = '';
            } else {
                customInput.style.display = 'none';
                customInput.required = false;
                customInput.value = select.value;
            }
            // Only rendered when MBS PIN is not already stored
            if (passwordGroup) {
                passwordGroup.style.display = (select.value === 'Bank Statement') ? 'block' : 'none';
            }
        }

        document.getElementById('file-label-select') && document.getElementById('file-label-select')
            .closest('form').addEventListener('submit', function() {
                var select = document.getElementById('file-label-select');
                var customInput = document.getElementById('file-label-custom');
                if (select.value !== 'Other' && select.value !== '') {
                    customInput.style.display = 'block';
                    customInput.value = select.value;
                }
            });
    </script>
    <style>
        /* Centre the Approve / Reject confirmation dialog on screen */
        .jconfirm.jconfirm-centered .jconfirm-scrollpane {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .jconfirm.jconfirm-centered .jc-bs3-container,
        .jconfirm.jconfirm-centered .jc-bs3-row {
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
            padding: 0;
        }

        .jconfirm.jconfirm-centered .jconfirm-box-container {
            width: 100%;
            float: none;
            margin: 0;
            padding: 0;
        }

        .jconfirm.jconfirm-centered .jconfirm-box {
            margin: 0 auto !important;
        }
    </style>
    <script>
        // Confirm before Approve / Reject. Re-clicking the button after confirmation
        // keeps its name/value (approval=approved|rejected) in the submitted form data.
        $(document).on('click', '.js-confirm-approval', function(e) {
            var $btn = $(this);
            if ($btn.data('confirmed')) {
                $btn.data('confirmed', false);
                return true;
            }
            e.preventDefault();
            var isReject = $btn.val() === 'rejected';
            $.confirm({
                title: 'Please Confirm',
                content: isReject ?
                    'Are you sure you want to <b>reject</b> this loan application?' :
                    'Are you sure you want to <b>approve</b> this loan application?',
                type: isReject ? 'red' : 'green',
                onOpenBefore: function() {
                    this.$el.addClass('jconfirm-centered');
                },
                buttons: {
                    confirm: {
                        text: isReject ? 'Yes, Reject' : 'Yes, Approve',
                        btnClass: isReject ? 'btn-red' : 'btn-green',
                        action: function() {
                            $btn.data('confirmed', true);
                            $btn[0].click();
                        }
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });

        $('.delete_file').unbind().click(function(e) {
            e.preventDefault();
            var id_val = $(this).attr('id');
            $.confirm({
                title: 'Please Confirm',
                content: 'Do you want to delete?',
                type: 'green',
                buttons: {
                    confirm: function() {
                        var split_id = id_val.split("_");
                        var file_id = split_id[1];
                        $('#list_' + file_id).html(
                            '<i class="fa fa-spinner fa-spin"></i> Please wait..');
                        var delete_file = 1;
                        $.ajax({
                            url: '/uploads/index.php',
                            type: 'POST',
                            data: {
                                'file_id': file_id,
                                'delete_file': delete_file
                            },
                            success: function(response) {
                                if (response == 1) {
                                    $('#list_' + file_id).css('font-weight', 'bold');
                                    $('#list_' + file_id).text('File Deleted');
                                    return true;
                                }
                            }
                        });
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });
        $('.delete_file_form_error').unbind().click(function(e) {
            e.preventDefault();
            var id_val = $(this).attr('id');
            $.confirm({
                title: 'Please Confirm',
                content: 'Do you want to delete?',
                type: 'green',
                buttons: {
                    confirm: function() {
                        $('#divdeletefileerror_' + id_val).html(
                            '<i class="fa fa-spinner fa-spin"></i> Please wait..');
                        $.ajax({
                            url: '/s3_uploader/delete_file_form_error.php',
                            type: 'POST',
                            data: {
                                'file_id': id_val
                            },
                            success: function(response) {
                                if (response == 1) {
                                    $('#divdeletefileerror_' + id_val).css('font-weight',
                                        'bold');
                                    $('#divdeletefileerror_' + id_val).text(
                                        'File Deleted!');
                                    return true;
                                }
                            }
                        });
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });

        function makeid(filename) {
            var unique_id_str = '3434asdf';
            // jQuery.ajax({
            //     url: '/s3_uploader/generate_unique_id.php',
            //     type: 'post',
            //     data: {
            //         filename: filename
            //     },
            //     success: function(data) {
            //         data = JSON.parse(data);
            //         if (data !== null) {
            //             unique_id_str = data.unique_filename;
            //         }
            //     },
            //     async: false
            // });
            return unique_id_str;
        }

        function storetemp(filename) {
            $.post('/uploader/save_temp_files', {
                    filename: filename
                })
                .done(function(data) {});
        }
    </script>
    <!-- <script src="/include/js/analytics_live.js"></script> -->
    <!-- REQUIRED JS SCRIPTS -->
    <script type="text/javascript">
        $(".numeric").numeric();
        $(".positive").numeric({
            negative: false
        });
        $(".positive-integer").numeric({
            decimal: false,
            negative: false
        });
        $(".negative-integer").numeric({
            decimal: false,
            negative: true
        });
        $(".decimal-2-places").numeric({
            decimalPlaces: 2
        });
        $(".decimal-4-places").numeric({
            decimalPlaces: 4
        });
        $("#remove").click(
            function(e) {
                e.preventDefault();
                $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
            }
        );
    </script>
    <script>
        $(function() {
            $('#add_form').on('submit', function(e) {

                var borrower_firstname = $.trim($('#inputBorrowerFirstName').val());
                var borrower_business_name = $.trim($('#inputBorrowerBusinessName').val());
                // Check if empty of not
                if (((borrower_firstname === '')) && (borrower_business_name === '')) {
                    $.alert({
                        title: "Error",
                        content: "You must type at least <b>First Name</b> <u>And/Or</u> <b>Business Name</b>.",
                        type: "red"
                    });
                    return false;
                }
                $('.submit-button').prop('disabled', true);
                $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                return true;
            });

            const today = new Date();
            const tenYearsFromToday = new Date();
            tenYearsFromToday.setFullYear(today.getFullYear() + 10);

            $('#inputBorrowerDob').datepick({
                defaultDate: today,
                minDate: today,
                maxDate: tenYearsFromToday,
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                dateFormat: 'yyyy-mm-dd'
            });

            $("body").on("change", "#inputCountry", function() {
                var selected = $(this).val();
                var stateSelect = $("#inputBorrowerProvince");
                if (selected != "") {
                    var option = document.createElement("option");
                    option.title = "Select";
                    option.value = "";
                    option.text = "Select"
                    stateSelect.html(option)
                    $.get("/country/" + selected).then((d) => {
                        for (let i = 0; i < d.length; i++) {
                            const state = d[i];
                            var option1 = document.createElement("option");
                            option1.title = state.name;
                            option1.value = state.name;
                            option1.text = state.name
                            stateSelect.append(option1)
                        }
                    })
                } else {
                    var option = document.createElement("option");
                    option.title = "Select";
                    option.value = "";
                    option.disabled = true;
                    option.text = "Select"
                    stateSelect.html(option)
                }
            })
        })
    </script>


    <script>
        $(document).ready(function() {
            // Fetch and populate countries on page load
            $.get('/countries', function(countries) {
                $.each(countries, function(index, country) {
                    var selected = country.name === 'Nigeria' ? 'selected' :
                        ''; // Default Nigeria as selected
                    $('#inputCountry').append('<option value="' + country.id + '" ' + selected +
                        '>' + country.name + '</option>');
                });

                // Automatically trigger change event to load the states for Nigeria
                $('#inputCountry').trigger('change');
            });

            // Populate states based on selected country
            $('#inputCountry').on('change', function() {
                var countryId = $(this).val();

                if (countryId) {
                    $.get('/states/' + countryId, function(states) {
                        $('#inputBorrowerProvince').empty().append(
                            '<option value="">Select State</option>'); // Clear previous options
                        $.each(states, function(index, state) {
                            $('#inputBorrowerProvince').append('<option value="' + state
                                .name + '">' + state.name + '</option>');
                        });
                    });
                } else {
                    $('#inputBorrowerProvince').empty().append(
                        '<option value="">Select State</option>'
                    ); // If no country is selected, reset the state dropdown
                }
            });


        });
    </script>

    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".select2").select2({
                placeholder: "Search by Name"

            });

        });
    </script>
    <script>
        function openBvnModal() {
            document.getElementById('bvnModal').style.display = 'block';
        }

        function closeBvnModal() {
            document.getElementById('bvnModal').style.display = 'none';
        }

        function openNinModal() {
            document.getElementById('ninModal').style.display = 'block';
        }

        function closeNinModal() {
            document.getElementById('ninModal').style.display = 'none';
        }

        function openCrcModal() {
            document.getElementById('crcModal').style.display = 'block';
        }

        function closeCrcModal() {
            document.getElementById('crcModal').style.display = 'none';
        }

        function openCreditRegistryModal() {
            document.getElementById('creditRegistryModal').style.display = 'block';
        }

        function closeCreditRegistryModal() {
            document.getElementById('creditRegistryModal').style.display = 'none';
        }

        function renderCreditRegistryReport(data) {
            var accountData = data.AccountData || {};
            var html = '';
            var sectionStyle = 'margin-bottom: 18px; border: 1px solid #dee2e6; border-radius: 6px; overflow: hidden;';
            var headerStyle = 'background: #2d3748; color: #fff; padding: 10px 15px; font-weight: 600; font-size: 14px;';
            var tableStyle = 'width: 100%; margin-bottom: 0; border-collapse: collapse;';
            var thStyle =
                'background: #f8f9fa; padding: 8px 12px; border: 1px solid #dee2e6; font-weight: 600; font-size: 13px; white-space: nowrap;';
            var tdStyle = 'padding: 8px 12px; border: 1px solid #dee2e6; font-size: 13px;';

            // Transaction Info
            if (data.TransactionID) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Transaction Info</div>';
                html += '<table style="' + tableStyle + '">';
                html += '<tr><th style="' + thStyle + '">Transaction ID</th><td style="' + tdStyle + '">' + (data
                    .TransactionID || '-') + '</td></tr>';
                if (data.InfoMessage) html += '<tr><th style="' + thStyle + '">Info</th><td style="' + tdStyle + '">' + data
                    .InfoMessage + '</td></tr>';
                html += '</table></div>';
            }

            function renderAccountSection(title, accounts) {
                if (!accounts || accounts.length === 0) return '';
                var h = '<div style="' + sectionStyle + '">';
                h += '<div style="' + headerStyle + '">' + title + ' (' + accounts.length + ')</div>';
                h += '<div style="overflow-x: auto;"><table style="' + tableStyle + '">';
                h += '<thead><tr>';
                h += '<th style="' + thStyle + '">Creditor</th>';
                h += '<th style="' + thStyle + '">Account No</th>';
                h += '<th style="' + thStyle + '">Account Type</th>';
                h += '<th style="' + thStyle + '">Date Opened</th>';
                h += '<th style="' + thStyle + '">Credit Limit</th>';
                h += '<th style="' + thStyle + '">Balance</th>';
                h += '<th style="' + thStyle + '">Currency</th>';
                h += '<th style="' + thStyle + '">Legal Status</th>';
                h += '<th style="' + thStyle + '">Payment Profile</th>';
                h += '</tr></thead><tbody>';
                for (var i = 0; i < accounts.length; i++) {
                    var a = accounts[i];
                    var dateOpened = a.Date_Opened ? new Date(a.Date_Opened).toLocaleDateString() : '-';
                    h += '<tr>';
                    h += '<td style="' + tdStyle + '">' + (a.CreditorName || a.Creditor_Registry_ID || '-') + '</td>';
                    h += '<td style="' + tdStyle + '">' + (a.Account_No || '-') + '</td>';
                    h += '<td style="' + tdStyle + '">' + (a.Account_Type || '-') + '</td>';
                    h += '<td style="' + tdStyle + '">' + dateOpened + '</td>';
                    h += '<td style="' + tdStyle + '">' + (a.Credit_Limit != null ? Number(a.Credit_Limit)
                        .toLocaleString() : '-') + '</td>';
                    h += '<td style="' + tdStyle + '">' + (a.Balance != null ? Number(a.Balance).toLocaleString() : '-') +
                        '</td>';
                    h += '<td style="' + tdStyle + '">' + (a.Currency || '-') + '</td>';
                    h += '<td style="' + tdStyle + '">' + (a.Legal_Status || '-') + '</td>';
                    h += '<td style="' + tdStyle + '">' + (a.PaymentProfile || '-') + '</td>';
                    h += '</tr>';
                }
                h += '</tbody></table></div></div>';
                return h;
            }

            html += renderAccountSection('Performing Accounts', accountData.PerformingAccounts);
            html += renderAccountSection('Delinquent Accounts', accountData.DelinquentAccounts);
            html += renderAccountSection('Closed Accounts', accountData.ClosedAccounts);
            html += renderAccountSection('Derogatory Accounts', accountData.DerogatoryAccounts);
            html += renderAccountSection('Written Off Accounts', accountData.WrittenOffAccounts);
            html += renderAccountSection('Unknown Status Accounts', accountData.UnknownStatusAccounts);

            // Inquiry History
            var inquiries = accountData.InquiryHistory || [];
            if (inquiries.length > 0) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Inquiry History (' + inquiries.length + ')</div>';
                html += '<div style="overflow-x: auto;"><table style="' + tableStyle + '">';
                html += '<thead><tr><th style="' + thStyle + '">Date</th><th style="' + thStyle +
                    '">Creditor</th><th style="' + thStyle + '">Reason</th></tr></thead><tbody>';
                for (var j = 0; j < inquiries.length; j++) {
                    var inq = inquiries[j];
                    html += '<tr>';
                    html += '<td style="' + tdStyle + '">' + (inq.Date ? new Date(inq.Date).toLocaleDateString() : (inq
                        .Inquiry_Date || '-')) + '</td>';
                    html += '<td style="' + tdStyle + '">' + (inq.CreditorName || inq.Creditor_Registry_ID || '-') +
                        '</td>';
                    html += '<td style="' + tdStyle + '">' + (inq.Reason || inq.Enquiry_Reason || '-') + '</td>';
                    html += '</tr>';
                }
                html += '</tbody></table></div></div>';
            }

            // Inquiry History Summary
            var summary = accountData.InquiryHistorySummary;
            if (summary) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Inquiry Summary</div>';
                html += '<table style="' + tableStyle + '">';
                var sKeys = Object.keys(summary);
                for (var k = 0; k < sKeys.length; k++) {
                    if (summary[sKeys[k]] !== null && summary[sKeys[k]] !== undefined) {
                        html += '<tr><th style="' + thStyle + '; width: 40%;">' + sKeys[k].replace(/_/g, ' ') +
                            '</th><td style="' + tdStyle + '">' + summary[sKeys[k]] + '</td></tr>';
                    }
                }
                html += '</table></div>';
            }

            // Creditors
            var creditors = accountData.Creditors || [];
            if (creditors.length > 0) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Creditors (' + creditors.length + ')</div>';
                html += '<div style="overflow-x: auto;"><table style="' + tableStyle + '">';
                html += '<thead><tr><th style="' + thStyle + '">Name</th><th style="' + thStyle +
                    '">Registry ID</th><th style="' + thStyle + '">Address</th></tr></thead><tbody>';
                for (var c = 0; c < creditors.length; c++) {
                    var cr = creditors[c];
                    html += '<tr>';
                    html += '<td style="' + tdStyle + '">' + (cr.CreditorName || cr.Name || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (cr.Creditor_Registry_ID || cr.RegistryID || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (cr.CreditorAddress || cr.Address || '-') + '</td>';
                    html += '</tr>';
                }
                html += '</tbody></table></div></div>';
            }

            if (html === '') {
                html = '<div class="alert alert-info">No account data found for this customer.</div>';
            }

            return html;
        }

        function renderCrcReport(data) {
            var hit = data.ConsumerHitResponse || data;
            var body = (hit.BODY) || {};
            var header = (hit.HEADER) || {};
            var html = '';

            var sectionStyle = 'margin-bottom: 18px; border: 1px solid #dee2e6; border-radius: 6px; overflow: hidden;';
            var headerStyle = 'background: #2d3748; color: #fff; padding: 10px 15px; font-weight: 600; font-size: 14px;';
            var tableStyle = 'width: 100%; margin-bottom: 0; border-collapse: collapse;';
            var thStyle =
                'background: #f8f9fa; padding: 8px 12px; border: 1px solid #dee2e6; font-weight: 600; font-size: 13px; white-space: nowrap; width: 35%;';
            var tdStyle = 'padding: 8px 12px; border: 1px solid #dee2e6; font-size: 13px;';

            // Report Header
            var rh = (header.REPORTHEADER) || {};
            if (rh.REPORTORDERNUMBER || rh.REPORTDATE) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Report Information</div>';
                html += '<table style="' + tableStyle + '">';
                html += '<tr><th style="' + thStyle + '">Report Order No</th><td style="' + tdStyle + '">' + (rh
                    .REPORTORDERNUMBER || '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Report Date</th><td style="' + tdStyle + '">' + (rh.REPORTDATE ||
                    '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Product</th><td style="' + tdStyle + '">' + (rh.PRODUCTNAME ||
                    '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Institution</th><td style="' + tdStyle + '">' + ((body
                    .ReportDetailBVN && body.ReportDetailBVN.ReportDetailBVN && body.ReportDetailBVN.ReportDetailBVN
                    .INSTITUTION_NAME) || '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Search Confidence</th><td style="' + tdStyle + '">' + ((body
                    .ReportDetailBVN && body.ReportDetailBVN.ReportDetailBVN && body.ReportDetailBVN.ReportDetailBVN
                    .SEARCH_CONFIDENCE_SCORE) || '-') + '</td></tr>';
                html += '</table></div>';
            }

            // Subject / Personal Information
            var subject = (body.ConsCommDetails && body.ConsCommDetails.ConsCommDetails_Subject) || {};
            if (subject.NAME || subject.GENDER) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Personal Information</div>';
                html += '<table style="' + tableStyle + '">';
                html += '<tr><th style="' + thStyle + '">Name</th><td style="' + tdStyle + '">' + (subject.NAME || '-') +
                    '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Gender</th><td style="' + tdStyle + '">' + (subject.GENDER ||
                    '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Date of Birth</th><td style="' + tdStyle + '">' + (subject
                    .DATE_OF_BIRTH || '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Nationality</th><td style="' + tdStyle + '">' + (subject
                    .NATIONALITY || '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Address</th><td style="' + tdStyle + '">' + (subject.ADDRESS ||
                    '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Phone 1</th><td style="' + tdStyle + '">' + (subject.PHONE_NO1 ||
                    '-') + '</td></tr>';
                html += '<tr><th style="' + thStyle + '">Phone 2</th><td style="' + tdStyle + '">' + (subject.PHONE_NO2 ||
                    '-') + '</td></tr>';
                html += '</table></div>';
            }

            // Identification
            var ids = (body.ConsCommDetails && body.ConsCommDetails.ConsCommDetails_ID) || [];
            if (ids.length > 0) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Identification</div>';
                html += '<table style="' + tableStyle + '">';
                html += '<tr><th style="' + thStyle + '">ID Type</th><th style="' + thStyle +
                    '; width: auto;">ID Number</th><th style="' + thStyle + '; width: auto;">Expiry Date</th></tr>';
                for (var i = 0; i < ids.length; i++) {
                    html += '<tr><td style="' + tdStyle + '">' + (ids[i].ID_TYPE || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (ids[i].IDENTIFIER_NUMBER || ids[i].IDENTIFIERNUMBER || '-') +
                        '</td>';
                    html += '<td style="' + tdStyle + '">' + (ids[i].EXPIRY_DATE || '-') + '</td></tr>';
                }
                html += '</table></div>';
            }

            // Credit Score
            var creditScore = body.CREDIT_SCORE_DETAILS;
            if (creditScore) {
                var scores = Array.isArray(creditScore) ? creditScore : [creditScore];
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Credit Score</div>';
                html += '<table style="' + tableStyle + '">';
                for (var s = 0; s < scores.length; s++) {
                    var sc = scores[s];
                    html += '<tr><th style="' + thStyle + '">Score</th><td style="' + tdStyle + '">' + (sc.SCORE || sc
                        .CREDIT_SCORE || '-') + '</td></tr>';
                    if (sc.SCORE_CARD) html += '<tr><th style="' + thStyle + '">Score Card</th><td style="' + tdStyle +
                        '">' + sc.SCORE_CARD + '</td></tr>';
                    if (sc.RATING) html += '<tr><th style="' + thStyle + '">Rating</th><td style="' + tdStyle + '">' + sc
                        .RATING + '</td></tr>';
                }
                html += '</table></div>';
            }

            // Credit Profile Overview
            var overview = body.CreditProfileOverview;
            if (overview) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Credit Profile Overview</div>';
                html += '<table style="' + tableStyle + '">';
                var ovKeys = Object.keys(overview);
                for (var k = 0; k < ovKeys.length; k++) {
                    if (overview[ovKeys[k]] !== null) {
                        var label = ovKeys[k].replace(/_/g, ' ');
                        html += '<tr><th style="' + thStyle + '">' + label + '</th><td style="' + tdStyle + '">' + overview[
                            ovKeys[k]] + '</td></tr>';
                    }
                }
                html += '</table></div>';
            }

            // Credit Profile Summary
            for (var c = 1; c <= 5; c++) {
                var summary = body['CreditProfileSummaryCURR' + c];
                if (summary) {
                    var items = Array.isArray(summary) ? summary : [summary];
                    html += '<div style="' + sectionStyle + '">';
                    html += '<div style="' + headerStyle + '">Credit Profile Summary (Currency ' + c + ')</div>';
                    html += '<table style="' + tableStyle + '">';
                    for (var si = 0; si < items.length; si++) {
                        var sKeys = Object.keys(items[si]);
                        for (var sk = 0; sk < sKeys.length; sk++) {
                            if (items[si][sKeys[sk]] !== null) {
                                html += '<tr><th style="' + thStyle + '">' + sKeys[sk].replace(/_/g, ' ') +
                                    '</th><td style="' + tdStyle + '">' + items[si][sKeys[sk]] + '</td></tr>';
                            }
                        }
                    }
                    html += '</table></div>';
                }
            }

            // Credit Facility History
            var facilities = body.CreditFacilityHistory24;
            if (facilities) {
                var facList = Array.isArray(facilities) ? facilities : [facilities];
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Credit Facility History</div>';
                html += '<div style="overflow-x: auto;">';
                html += '<table style="' + tableStyle + '">';
                html += '<thead><tr>';
                html += '<th style="' + thStyle + '; width: auto;">Institution</th>';
                html += '<th style="' + thStyle + '; width: auto;">Account No</th>';
                html += '<th style="' + thStyle + '; width: auto;">Type</th>';
                html += '<th style="' + thStyle + '; width: auto;">Date Opened</th>';
                html += '<th style="' + thStyle + '; width: auto;">Sanctioned Amount</th>';
                html += '<th style="' + thStyle + '; width: auto;">Current Balance</th>';
                html += '<th style="' + thStyle + '; width: auto;">Overdue Amount</th>';
                html += '<th style="' + thStyle + '; width: auto;">Status</th>';
                html += '</tr></thead><tbody>';
                for (var f = 0; f < facList.length; f++) {
                    var fac = facList[f];
                    html += '<tr>';
                    html += '<td style="' + tdStyle + '">' + (fac.INSTITUTION || fac.INSTITUTION_NAME || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (fac.ACCOUNT_NO || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (fac.TYPE || fac.FACILITY_TYPE || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (fac.DATE_OPENED || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (fac.SANCTIONED_AMOUNT || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (fac.CURRENT_BALANCE || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (fac.OVERDUE_AMOUNT || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (fac.STATUS || fac.ACCOUNT_STATUS || '-') + '</td>';
                    html += '</tr>';
                }
                html += '</tbody></table></div></div>';
            }

            // Summary of Performance
            var performance = body.SummaryOfPerformance;
            if (performance) {
                var perfList = Array.isArray(performance) ? performance : [performance];
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Summary of Performance</div>';
                html += '<table style="' + tableStyle + '">';
                for (var p = 0; p < perfList.length; p++) {
                    var pKeys = Object.keys(perfList[p]);
                    for (var pk = 0; pk < pKeys.length; pk++) {
                        if (perfList[p][pKeys[pk]] !== null) {
                            html += '<tr><th style="' + thStyle + '">' + pKeys[pk].replace(/_/g, ' ') + '</th><td style="' +
                                tdStyle + '">' + perfList[p][pKeys[pk]] + '</td></tr>';
                        }
                    }
                }
                html += '</table></div>';
            }

            // Inquiry Summary by Product
            var inquiryProd = body.Inquiry_Product;
            if (inquiryProd && inquiryProd.length > 0) {
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Inquiry Summary by Product</div>';
                html += '<div style="overflow-x: auto;">';
                html += '<table style="' + tableStyle + '">';
                html += '<thead><tr>';
                html += '<th style="' + thStyle + '; width: auto;">Product Type</th>';
                html += '<th style="' + thStyle + '; width: auto;">Bank</th>';
                html += '<th style="' + thStyle + '; width: auto;">Micro</th>';
                html += '<th style="' + thStyle + '; width: auto;">Mortgage</th>';
                html += '<th style="' + thStyle + '; width: auto;">NBFC</th>';
                html += '<th style="' + thStyle + '; width: auto;">Other</th>';
                html += '<th style="' + thStyle + '; width: auto;">Total</th>';
                html += '</tr></thead><tbody>';
                for (var ip = 0; ip < inquiryProd.length; ip++) {
                    var row = inquiryProd[ip];
                    var isTotal = (row.PRODUCT_TYPE === 'Total');
                    var rowTd = isTotal ? tdStyle + ' font-weight: 700;' : tdStyle;
                    html += '<tr>';
                    html += '<td style="' + rowTd + '">' + (row.PRODUCT_TYPE || '-') + '</td>';
                    html += '<td style="' + rowTd + '">' + (row.BANK || '0') + '</td>';
                    html += '<td style="' + rowTd + '">' + (row.MICRO || '0') + '</td>';
                    html += '<td style="' + rowTd + '">' + (row.MORTGAGE || '0') + '</td>';
                    html += '<td style="' + rowTd + '">' + (row.NBFC || '0') + '</td>';
                    html += '<td style="' + rowTd + '">' + (row.OTHER || '0') + '</td>';
                    html += '<td style="' + rowTd + '">' + (row.TOTAL || '0') + '</td>';
                    html += '</tr>';
                }
                html += '</tbody></table></div></div>';
            }

            // Recent Inquiry History (show last 10)
            var inquiries = body.InquiryHistoryDetails;
            if (inquiries && inquiries.length > 0) {
                var showCount = Math.min(inquiries.length, 10);
                html += '<div style="' + sectionStyle + '">';
                html += '<div style="' + headerStyle + '">Recent Inquiry History (showing ' + showCount + ' of ' + inquiries
                    .length + ')</div>';
                html += '<div style="overflow-x: auto;">';
                html += '<table style="' + tableStyle + '">';
                html += '<thead><tr>';
                html += '<th style="' + thStyle + '; width: auto;">#</th>';
                html += '<th style="' + thStyle + '; width: auto;">Date</th>';
                html += '<th style="' + thStyle + '; width: auto;">Institution</th>';
                html += '<th style="' + thStyle + '; width: auto;">Institution Type</th>';
                html += '<th style="' + thStyle + '; width: auto;">Facility Type</th>';
                html += '</tr></thead><tbody>';
                for (var q = 0; q < showCount; q++) {
                    var inq = inquiries[q];
                    html += '<tr>';
                    html += '<td style="' + tdStyle + '">' + (inq.SNO || (q + 1)) + '</td>';
                    html += '<td style="' + tdStyle + '">' + (inq.INQUIRY_DATE || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (inq.INSTITUTION_NAME || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (inq.INSTITUTION_TYPE || '-') + '</td>';
                    html += '<td style="' + tdStyle + '">' + (inq.FACILITY_TYPE || '-') + '</td>';
                    html += '</tr>';
                }
                html += '</tbody></table></div></div>';
            }

            // If nothing was rendered, show a message
            if (html === '') {
                html =
                    '<div style="padding: 20px; text-align: center; color: #666;">No credit report data available for this consumer.</div>';
            }

            return html;
        }

        function normalizeValue(value) {
            if (value === null || value === undefined || value === '') {
                return '-';
            }
            return value;
        }

        function setTextValue(id, value) {
            var element = document.getElementById(id);
            if (!element) {
                return;
            }
            element.textContent = normalizeValue(value);
        }

        function setImageValue(id, value) {
            var element = document.getElementById(id);
            if (!element) {
                return;
            }
            if (!value) {
                element.style.display = 'none';
                element.removeAttribute('src');
                return;
            }
            var src = value;
            if (typeof value === 'string' && value.indexOf('data:image') !== 0) {
                src = 'data:image/jpeg;base64,' + value;
            }
            element.src = src;
            element.style.display = 'block';
        }

        function buildName(parts) {
            var nameParts = [];
            if (parts.title) {
                nameParts.push(parts.title);
            }
            if (parts.firstname) {
                nameParts.push(parts.firstname);
            }
            if (parts.middlename) {
                nameParts.push(parts.middlename);
            }
            if (parts.lastname) {
                nameParts.push(parts.lastname);
            }
            return nameParts.join(' ').trim();
        }

        function clearBvnDetails() {
            setTextValue('bvn-name', '-');
            setTextValue('bvn-title', '-');
            setTextValue('bvn-firstname', '-');
            setTextValue('bvn-middlename', '-');
            setTextValue('bvn-lastname', '-');
            setTextValue('bvn-dob', '-');
            setTextValue('bvn-gender', '-');
            setTextValue('bvn-phone', '-');
            setTextValue('bvn-email', '-');
            setTextValue('bvn-address', '-');
            setTextValue('bvn-lga', '-');
            setTextValue('bvn-origin-state', '-');
            setTextValue('bvn-residence-state', '-');
            setTextValue('bvn-nationality', '-');
            setTextValue('bvn-marital-status', '-');
            setTextValue('bvn-enrollment-bank', '-');
            setTextValue('bvn-enrollment-branch', '-');
            setTextValue('bvn-level', '-');
            setTextValue('bvn-registration-date', '-');
            setTextValue('bvn-watch-listed', '-');
            setTextValue('bvn-name-on-card', '-');
            setImageValue('bvn-photo', '');
            $('#bvn-match-grid').hide();
        }

        function clearNinDetails() {
            setTextValue('nin-name', '-');
            setTextValue('nin-firstname', '-');
            setTextValue('nin-middlename', '-');
            setTextValue('nin-lastname', '-');
            setTextValue('nin-dob', '-');
            setTextValue('nin-gender', '-');
            setTextValue('nin-phone', '-');
            setTextValue('nin-email', '-');
            setTextValue('nin-address', '-');
            setTextValue('nin-state', '-');
            setTextValue('nin-nationality', '-');
            setImageValue('nin-photo', '');
            $('#nin-match-grid').hide();
        }

        function formatMatchValue(val) {
            if (val === true) return 'Match';
            if (val === false) return 'No Match';
            if (val === null || val === undefined) return '-';
            return String(val);
        }

        function fillMatchSummary(prefix, payload, checkKey) {
            var summary = (payload && payload.summary) ? payload.summary : {};
            var check = summary[checkKey] || {};
            var fieldMatches = check.fieldMatches || {};
            var hasAny = Object.keys(fieldMatches).length > 0;

            if (hasAny) {
                $('#' + prefix + '-match-grid').show();
                var matchElem = function(field) {
                    var val = fieldMatches[field];
                    if (val === undefined) val = fieldMatches[field.charAt(0).toUpperCase() + field.slice(1)];
                    var el = document.getElementById(prefix + '-match-' + field.toLowerCase().replace('name', 'name'));
                    if (!el) return;
                    el.textContent = formatMatchValue(val);
                    if (val === true) {
                        el.style.color = '#28a745';
                        el.style.fontWeight = '600';
                    } else if (val === false) {
                        el.style.color = '#dc3545';
                        el.style.fontWeight = '600';
                    } else {
                        el.style.color = '';
                        el.style.fontWeight = '';
                    }
                };

                var fn = fieldMatches.firstname !== undefined ? fieldMatches.firstname : fieldMatches.firstName;
                var ln = fieldMatches.lastname !== undefined ? fieldMatches.lastname : fieldMatches.lastName;
                var mn = fieldMatches.middlename !== undefined ? fieldMatches.middlename : fieldMatches.middleName;
                var dob = fieldMatches.dateOfBirth !== undefined ? fieldMatches.dateOfBirth : fieldMatches.dob;
                var phone = fieldMatches.phone !== undefined ? fieldMatches.phone : fieldMatches.phoneNumber;
                var gender = fieldMatches.gender;

                var setMatch = function(id, val) {
                    var el = document.getElementById(id);
                    if (!el) return;
                    el.textContent = formatMatchValue(val);
                    if (val === true) {
                        el.style.color = '#28a745';
                        el.style.fontWeight = '600';
                    } else if (val === false) {
                        el.style.color = '#dc3545';
                        el.style.fontWeight = '600';
                    } else {
                        el.style.color = '';
                        el.style.fontWeight = '';
                    }
                };

                setMatch(prefix + '-match-firstname', fn);
                setMatch(prefix + '-match-lastname', ln);
                setMatch(prefix + '-match-middlename', mn);
                setMatch(prefix + '-match-dob', dob);
                setMatch(prefix + '-match-phone', phone);
                setMatch(prefix + '-match-gender', gender);
            } else {
                $('#' + prefix + '-match-grid').hide();
            }
        }

        function fillBvnDetails(payload) {
            console.log('fillBvnDetails received payload:', payload);

            // Fill match summary from summary.bvn_check.fieldMatches
            fillMatchSummary('bvn', payload, 'bvn_check');

            var bvnPayload = {};
            if (payload && payload.bvn) {
                bvnPayload = payload.bvn;
            } else if (payload && payload.data && payload.data.bvn) {
                bvnPayload = payload.data.bvn;
            } else if (payload && payload.bvn_data) {
                bvnPayload = payload.bvn_data;
            } else if (payload && payload.applicant) {
                bvnPayload = payload.applicant;
            }
            console.log('Extracted bvnPayload:', bvnPayload);

            // Check if we have any BVN data
            if (!bvnPayload || Object.keys(bvnPayload).length === 0) {
                console.warn('No BVN details in response.');
                setTextValue('bvn-name', '(Identity details not available)');
                return;
            }

            var bvnData = {
                title: bvnPayload.title || '',
                firstname: bvnPayload.firstname || bvnPayload.firstName || '',
                middlename: bvnPayload.middlename || bvnPayload.middleName || '',
                lastname: bvnPayload.lastname || bvnPayload.lastName || '',
                dob: bvnPayload.birthdate || bvnPayload.dob || bvnPayload.date_of_birth || '',
                gender: bvnPayload.gender || '',
                phone: bvnPayload.phone || bvnPayload.phone_number || '',
                email: bvnPayload.email || '',
                address: bvnPayload.residential_address || bvnPayload.address || '',
                lga: bvnPayload.lga_of_origin || bvnPayload.lga || '',
                originState: bvnPayload.state_of_origin || bvnPayload.stateOfOrigin || '',
                residenceState: bvnPayload.state_of_residence || bvnPayload.stateOfResidence || '',
                nationality: bvnPayload.nationality || '',
                maritalStatus: bvnPayload.marital_status || bvnPayload.maritalStatus || '',
                enrollmentBank: bvnPayload.enrollment_bank || bvnPayload.enrollmentBank || '',
                enrollmentBranch: bvnPayload.enrollment_branch || bvnPayload.enrollmentBranch || '',
                level: bvnPayload.level_of_account || bvnPayload.levelOfAccount || '',
                registrationDate: bvnPayload.registration_date || bvnPayload.registrationDate || '',
                watchListed: bvnPayload.watch_listed || bvnPayload.watchListed || '',
                nameOnCard: bvnPayload.name_on_card || bvnPayload.nameOnCard || '',
                photo: bvnPayload.photo || bvnPayload.photo_base64 || bvnPayload.image || ''
            };

            var displayName = buildName(bvnData);
            if (!displayName && bvnData.nameOnCard) {
                displayName = bvnData.nameOnCard;
            }

            setTextValue('bvn-name', displayName || '-');
            setTextValue('bvn-title', bvnData.title);
            setTextValue('bvn-firstname', bvnData.firstname);
            setTextValue('bvn-middlename', bvnData.middlename);
            setTextValue('bvn-lastname', bvnData.lastname);
            setTextValue('bvn-dob', bvnData.dob);
            setTextValue('bvn-gender', bvnData.gender);
            setTextValue('bvn-phone', bvnData.phone);
            setTextValue('bvn-email', bvnData.email);
            setTextValue('bvn-address', bvnData.address);
            setTextValue('bvn-lga', bvnData.lga);
            setTextValue('bvn-origin-state', bvnData.originState);
            setTextValue('bvn-residence-state', bvnData.residenceState);
            setTextValue('bvn-nationality', bvnData.nationality);
            setTextValue('bvn-marital-status', bvnData.maritalStatus);
            setTextValue('bvn-enrollment-bank', bvnData.enrollmentBank);
            setTextValue('bvn-enrollment-branch', bvnData.enrollmentBranch);
            setTextValue('bvn-level', bvnData.level);
            setTextValue('bvn-registration-date', bvnData.registrationDate);
            setTextValue('bvn-watch-listed', bvnData.watchListed);
            setTextValue('bvn-name-on-card', bvnData.nameOnCard);
            setImageValue('bvn-photo', bvnData.photo);
        }

        function fillNinDetails(payload) {
            console.log('fillNinDetails received payload:', payload);

            // Fill match summary from summary.nin_check.fieldMatches
            fillMatchSummary('nin', payload, 'nin_check');

            var ninPayload = {};
            if (payload && payload.nin) {
                ninPayload = payload.nin;
            } else if (payload && payload.data && payload.data.nin) {
                ninPayload = payload.data.nin;
            } else if (payload && payload.nin_data) {
                ninPayload = payload.nin_data;
            } else if (payload && payload.applicant) {
                ninPayload = payload.applicant;
            }
            console.log('Extracted ninPayload:', ninPayload);

            // Check if we have any NIN data
            if (!ninPayload || Object.keys(ninPayload).length === 0) {
                console.warn('No NIN details in response.');
                setTextValue('nin-name', '(Identity details not available)');
                return;
            }

            var ninData = {
                firstname: ninPayload.firstname || ninPayload.firstName || '',
                middlename: ninPayload.middlename || ninPayload.middleName || '',
                lastname: ninPayload.lastname || ninPayload.lastName || '',
                dob: ninPayload.birthdate || ninPayload.dob || ninPayload.date_of_birth || '',
                gender: ninPayload.gender || '',
                phone: ninPayload.phone || ninPayload.phone_number || '',
                email: ninPayload.email || '',
                address: ninPayload.address || ninPayload.residential_address || '',
                state: ninPayload.state_of_residence || ninPayload.state || '',
                nationality: ninPayload.nationality || '',
                photo: ninPayload.photo || ninPayload.photo_base64 || ninPayload.image || ''
            };

            var displayName = buildName(ninData);

            setTextValue('nin-name', displayName || '-');
            setTextValue('nin-firstname', ninData.firstname);
            setTextValue('nin-middlename', ninData.middlename);
            setTextValue('nin-lastname', ninData.lastname);
            setTextValue('nin-dob', ninData.dob);
            setTextValue('nin-gender', ninData.gender);
            setTextValue('nin-phone', ninData.phone);
            setTextValue('nin-email', ninData.email);
            setTextValue('nin-address', ninData.address);
            setTextValue('nin-state', ninData.state);
            setTextValue('nin-nationality', ninData.nationality);
            setImageValue('nin-photo', ninData.photo);
        }

        $(function() {
            $('#bvn-verify-dropdown-btn').on('click', function(e) {
                e.preventDefault();
                var bvn = $.trim($('#bvn').val());
                var applicationId = $('input[name="borrower_id"]').val();
                var existingVerificationId = $('#bvn-existing-verification-id').val();

                if (existingVerificationId) {
                    var existingStatus = $('#bvn-existing-status').val();
                    var existingVerified = $('#bvn-existing-verified').val();
                    var existingMessage = $('#bvn-existing-message').val();
                    var verifiedText = '-';

                    if (existingVerified === 1 || existingVerified === '1' || existingVerified === true) {
                        verifiedText = 'Yes';
                    } else if (existingVerified === 0 || existingVerified === '0' || existingVerified ===
                        false) {
                        verifiedText = 'No';
                    }

                    $('#bvn-value').text(bvn || '-');
                    $('#bvn-verified').text(verifiedText);
                    $('#bvn-message').text(existingMessage || 'Open the saved verification details.');
                    $('#bvn-status').text(existingStatus ?
                        ('BVN verification already completed. Status: ' + existingStatus) :
                        'BVN verification already completed.');
                    $('#bvn-verification-id').text(existingVerificationId);
                    clearBvnDetails();
                    $('#bvn-detail-link')
                        .show()
                        .find('a')
                        .attr('href', '/borrowers/identity-verifications/' + existingVerificationId +
                            '?application_id=' + applicationId);
                    openBvnModal();

                    // Load saved verification details
                    $.ajax({
                        url: '/borrowers/identity-verifications/' + existingVerificationId +
                            '/details',
                        type: 'GET',
                        success: function(data) {
                            console.log('BVN Verification API Response:', data);
                            if (data.ok && data.response) {
                                console.log('BVN Response Payload:', data.response);
                                fillBvnDetails(data.response);
                            } else {
                                console.log('No response payload found');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Failed to load saved BVN verification:', error);
                            console.log('Response:', xhr.responseText);
                        }
                    });

                    return;
                }

                $('#bvn-status').text('Validating BVN...');
                $('#bvn-value').text(bvn || '-');
                $('#bvn-verified').text('-');
                $('#bvn-message').text('-');
                $('#bvn-verification-id').text('-');
                $('#bvn-detail-link').hide().find('a').attr('href', '#');
                clearBvnDetails();

                openBvnModal();

                if (!applicationId) {
                    $('#bvn-status').text('Missing application id.');
                    return;
                }

                if (!bvn) {
                    $('#bvn-status').text('BVN is required to run verification.');
                    return;
                }

                $.ajax({
                    url: '/borrowers/loan_application/verify-bvn',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        application_id: applicationId,
                        bvn: bvn
                    },
                    success: function(response) {
                        var ok = response.ok === true;
                        var message = response.message || response.error || '-';
                        $('#bvn-status').text(ok ? 'BVN verification completed.' :
                            'BVN verification failed.');
                        $('#bvn-verified').text(ok ? 'Yes' : 'No');
                        $('#bvn-message').text(message);

                        if (response.verification_id) {
                            $('#bvn-verification-id').text(response.verification_id);
                            $('#bvn-existing-verification-id').val(response.verification_id);
                            $('#bvn-detail-link')
                                .show()
                                .find('a')
                                .attr('href', '/borrowers/identity-verifications/' + response
                                    .verification_id +
                                    '?application_id=' + applicationId);
                        }

                        if (response.response) {
                            fillBvnDetails(response.response);
                        } else {
                            clearBvnDetails();
                        }
                    },
                    error: function(xhr) {
                        var message = 'BVN verification failed.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        $('#bvn-status').text(message);
                        clearBvnDetails();
                    }
                });
            });

            $('#nin-verify-dropdown-btn').on('click', function(e) {
                e.preventDefault();
                var nin = $.trim($('#nin').val());
                var applicationId = $('input[name="borrower_id"]').val();
                var existingVerificationId = $('#nin-existing-verification-id').val();

                if (existingVerificationId) {
                    var existingStatus = $('#nin-existing-status').val();
                    var existingVerified = $('#nin-existing-verified').val();
                    var existingMessage = $('#nin-existing-message').val();
                    var verifiedText = '-';

                    if (existingVerified === 1 || existingVerified === '1' || existingVerified === true) {
                        verifiedText = 'Yes';
                    } else if (existingVerified === 0 || existingVerified === '0' || existingVerified ===
                        false) {
                        verifiedText = 'No';
                    }

                    $('#nin-value').text(nin || '-');
                    $('#nin-verified').text(verifiedText);
                    $('#nin-message').text(existingMessage || 'Open the saved verification details.');
                    $('#nin-status').text(existingStatus ?
                        ('NIN verification already completed. Status: ' + existingStatus) :
                        'NIN verification already completed.');
                    $('#nin-verification-id').text(existingVerificationId);
                    clearNinDetails();
                    $('#nin-detail-link')
                        .show()
                        .find('a')
                        .attr('href', '/borrowers/identity-verifications/' + existingVerificationId +
                            '?application_id=' + applicationId);
                    openNinModal();

                    // Load saved verification details
                    $.ajax({
                        url: '/borrowers/identity-verifications/' + existingVerificationId +
                            '/details',
                        type: 'GET',
                        success: function(data) {
                            console.log('NIN Verification API Response:', data);
                            if (data.ok && data.response) {
                                console.log('NIN Response Payload:', data.response);
                                fillNinDetails(data.response);
                            } else {
                                console.log('No response payload found');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Failed to load saved NIN verification:', error);
                            console.log('Response:', xhr.responseText);
                        }
                    });

                    return;
                }

                $('#nin-status').text('Validating NIN...');
                $('#nin-value').text(nin || '-');
                $('#nin-verified').text('-');
                $('#nin-message').text('-');
                $('#nin-verification-id').text('-');
                $('#nin-detail-link').hide().find('a').attr('href', '#');
                clearNinDetails();

                openNinModal();

                if (!applicationId) {
                    $('#nin-status').text('Missing application id.');
                    return;
                }

                if (!nin) {
                    $('#nin-status').text('NIN is required to run verification.');
                    return;
                }

                $.ajax({
                    url: '/borrowers/loan_application/verify-nin',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        application_id: applicationId,
                        nin: nin
                    },
                    success: function(response) {
                        var ok = response.ok === true;
                        var message = response.message || response.error || '-';
                        $('#nin-status').text(ok ? 'NIN verification completed.' :
                            'NIN verification failed.');
                        $('#nin-verified').text(ok ? 'Yes' : 'No');
                        $('#nin-message').text(message);

                        if (response.verification_id) {
                            $('#nin-verification-id').text(response.verification_id);
                            $('#nin-existing-verification-id').val(response.verification_id);
                            $('#nin-detail-link')
                                .show()
                                .find('a')
                                .attr('href', '/borrowers/identity-verifications/' + response
                                    .verification_id +
                                    '?application_id=' + applicationId);
                        }

                        if (response.response) {
                            fillNinDetails(response.response);
                        } else {
                            clearNinDetails();
                        }
                    },
                    error: function(xhr) {
                        var message = 'NIN verification failed.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        $('#nin-status').text(message);
                        clearNinDetails();
                    }
                });
            });

            // CRC Check
            var crcReferenceNo = null;

            function crcFetchMergedReport(applicationId, referenceNo, primaryBureauId, bureauIds) {
                $('#crc-status').text('Fetching merged credit report...');
                $('#crc-merge-results').hide();

                $.ajax({
                    url: '/borrowers/loan_application/crc-merge',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        application_id: applicationId,
                        reference_no: referenceNo,
                        primary_bureau_id: primaryBureauId,
                        bureau_ids: bureauIds
                    },
                    success: function(response) {
                        if (!response.ok) {
                            $('#crc-status').text(response.message || 'Merge report failed.');
                            return;
                        }

                        $('#crc-status').text('Credit report retrieved successfully.');
                        $('#crc-report-data').html(renderCrcReport(response.data));
                        $('#crc-merge-results').show();
                    },
                    error: function(xhr) {
                        var message = 'Merge report request failed.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        $('#crc-status').text(message);
                    }
                });
            }

            $('#crc-check-dropdown-btn').on('click', function(e) {
                e.preventDefault();
                var bvn = $.trim($('#bvn').val());
                var applicationId = $('input[name="borrower_id"]').val();

                $('#crc-status').text('Running CRC check...');
                $('#crc-search-results').hide();
                $('#crc-merge-results').hide();
                $('#crc-results-body').empty();
                crcReferenceNo = null;

                openCrcModal();

                if (!applicationId) {
                    $('#crc-status').text('Missing application id.');
                    return;
                }

                $.ajax({
                    url: '/borrowers/loan_application/crc-check',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        application_id: applicationId,
                        bvn: bvn
                    },
                    success: function(response) {
                        if (!response.ok) {
                            $('#crc-status').text(response.message || 'CRC check failed.');
                            return;
                        }

                        crcReferenceNo = response.reference_no;
                        var results = response.results || [];
                        $('#crc-result-count').text(results.length);

                        if (results.length === 0) {
                            $('#crc-status').text('No results found for this BVN.');
                            return;
                        }

                        var tbody = $('#crc-results-body');
                        tbody.empty();

                        // Only merge exact BVN matches (score=100). Fall back to highest
                        // confidence group if no exact match, to avoid polluting the report
                        // with records from other individuals.
                        var maxScore = 0;
                        $.each(results, function(_, item) {
                            var s = parseInt(item.CONFIDENCESCORE || 0);
                            if (s > maxScore) maxScore = s;
                        });
                        var threshold = maxScore === 100 ? 100 : maxScore;
                        var matchedResults = $.grep(results, function(item) {
                            return parseInt(item.CONFIDENCESCORE || 0) >= threshold;
                        });

                        var primaryBureauId = matchedResults.length ? (matchedResults[0]
                            .BUREAUID || '') : '';
                        var bureauIds = [];
                        $.each(matchedResults, function(_, item) {
                            if (item.BUREAUID) bureauIds.push(item.BUREAUID);
                        });

                        $.each(results, function(index, item) {
                            var score = parseInt(item.CONFIDENCESCORE || 0);
                            var labelClass = score >= 90 ? 'label-success' : (score >=
                                70 ? 'label-warning' : 'label-danger');
                            var isMatched = score >= threshold;

                            tbody.append(
                                '<tr' + (isMatched ? '' : ' style="opacity:0.5;"') +
                                '>' +
                                '<td><input type="checkbox" class="crc-bureau-checkbox" value="' +
                                (item.BUREAUID || '') + '" ' + (isMatched ?
                                    'checked' : '') + '></td>' +
                                '<td><input type="radio" name="crc_primary_bureau" value="' +
                                (item.BUREAUID || '') + '" ' + (item.BUREAUID ===
                                    primaryBureauId ?
                                    'checked' : '') + '></td>' +
                                '<td>' + (item.NAME || 'N/A') + '</td>' +
                                '<td>' + (item.BUREAUID || 'N/A') + '</td>' +
                                '<td>' + (item.DATEOFBIRTH || 'N/A') + '</td>' +
                                '<td>' + (item.GENDER || 'N/A') + '</td>' +
                                '<td>' + (item.PHONENUMBER || 'N/A') + '</td>' +
                                '<td><span class="label ' + labelClass + '">' +
                                score + '%</span></td>' +
                                '</tr>'
                            );
                        });

                        $('#crc-search-results').show();

                        // Auto-fetch using only the primary bureau ID to avoid polluting
                        // the report with records from other individuals.
                        crcFetchMergedReport(applicationId, crcReferenceNo, primaryBureauId,
                            [primaryBureauId]);
                    },
                    error: function(xhr) {
                        var message = 'CRC check failed.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        $('#crc-status').text(message);
                    }
                });
            });

            $('#crc-select-all').on('change', function() {
                $('.crc-bureau-checkbox').prop('checked', this.checked);
            });

            $('#crc-merge-btn').on('click', function() {
                var applicationId = $('input[name="borrower_id"]').val();
                var primaryBureauId = $('input[name="crc_primary_bureau"]:checked').val();
                var bureauIds = [];
                $('.crc-bureau-checkbox:checked').each(function() {
                    bureauIds.push($(this).val());
                });

                if (!primaryBureauId || bureauIds.length === 0) {
                    $('#crc-status').text('Please select at least one record and a primary bureau ID.');
                    return;
                }

                crcFetchMergedReport(applicationId, crcReferenceNo, primaryBureauId, bureauIds);
            });

            // Credit Registry
            var crSessionCode = null;

            $('#credit-registry-dropdown-btn').on('click', function(e) {
                e.preventDefault();
                var bvn = $.trim($('#bvn').val());
                var applicationId = $('input[name="borrower_id"]').val();

                $('#cr-status').text('Searching Credit Registry...');
                $('#cr-search-results').hide();
                $('#cr-report-results').hide();
                $('#cr-results-body').empty();
                crSessionCode = null;

                openCreditRegistryModal();

                if (!applicationId) {
                    $('#cr-status').text('Missing application id.');
                    return;
                }

                if (!bvn) {
                    $('#cr-status').text('BVN is required to run Credit Registry search.');
                    return;
                }

                $.ajax({
                    url: '/borrowers/loan_application/credit-registry-search',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        application_id: applicationId,
                        bvn: bvn
                    },
                    success: function(response) {
                        if (!response.ok) {
                            $('#cr-status').text(response.message ||
                                'Credit Registry search failed.');
                            return;
                        }

                        crSessionCode = response.session_code;
                        var data = response.data || {};
                        var customers = data.CustomerList || data.Results || [];

                        // Handle various response structures
                        if (!Array.isArray(customers)) {
                            // Try to extract from nested structure
                            if (data.CustomerRegistryIDList) {
                                customers = data.CustomerRegistryIDList.map(function(id) {
                                    return {
                                        CustomerRegistryID: id
                                    };
                                });
                            } else {
                                customers = [data];
                            }
                        }

                        $('#cr-result-count').text(customers.length);

                        if (customers.length === 0) {
                            $('#cr-status').text('No results found for this BVN.');
                            return;
                        }

                        $('#cr-status').text(
                            'Search completed. Select a customer and click "Get Account Report".'
                        );
                        var tbody = $('#cr-results-body');
                        tbody.empty();

                        $.each(customers, function(index, item) {
                            var checked = index === 0 ? 'checked' : '';
                            var registryId = item.CustomerRegistryID || item
                                .RegistryID || item.Registry_ID || '-';
                            var name = item.Name || item.CustomerName || ((item
                                    .FirstName || '') + ' ' + (item.LastName || ''))
                                .trim() || '-';
                            var bvnVal = item.BVN || item.Bvn || '-';
                            var dob = item.DateOfBirth || item.DOB || '-';
                            var gender = item.Gender || '-';

                            tbody.append(
                                '<tr>' +
                                '<td><input type="radio" name="cr_customer" value="' +
                                registryId + '" ' + checked + '></td>' +
                                '<td>' + registryId + '</td>' +
                                '<td>' + name + '</td>' +
                                '<td>' + bvnVal + '</td>' +
                                '<td>' + dob + '</td>' +
                                '<td>' + gender + '</td>' +
                                '</tr>'
                            );
                        });

                        $('#cr-search-results').show();
                    },
                    error: function(xhr) {
                        var message = 'Credit Registry search failed.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        $('#cr-status').text(message);
                    }
                });
            });

            $('#cr-report-btn').on('click', function() {
                var applicationId = $('input[name="borrower_id"]').val();
                var customerRegistryId = $('input[name="cr_customer"]:checked').val();

                if (!customerRegistryId || customerRegistryId === '-') {
                    $('#cr-status').text('Please select a customer.');
                    return;
                }

                if (!crSessionCode) {
                    $('#cr-status').text('Session expired. Please run the search again.');
                    return;
                }

                $('#cr-status').text('Fetching account report...');
                $('#cr-report-results').hide();

                $.ajax({
                    url: '/borrowers/loan_application/credit-registry-report',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        application_id: applicationId,
                        session_code: crSessionCode,
                        customer_registry_id: customerRegistryId
                    },
                    success: function(response) {
                        if (!response.ok) {
                            $('#cr-status').text(response.message || 'Account report failed.');
                            return;
                        }

                        $('#cr-status').text('Account report retrieved successfully.');
                        $('#cr-report-data').html(renderCreditRegistryReport(response.data));
                        $('#cr-report-results').show();
                    },
                    error: function(xhr) {
                        var message = 'Account report request failed.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        $('#cr-status').text(message);
                    }
                });
            });

            window.onclick = function(event) {
                var modal = document.getElementById('bvnModal');
                var ninModal = document.getElementById('ninModal');
                var crcModal = document.getElementById('crcModal');
                var crModal = document.getElementById('creditRegistryModal');
                if (event.target === modal) {
                    closeBvnModal();
                }
                if (event.target === ninModal) {
                    closeNinModal();
                }
                if (event.target === crcModal) {
                    closeCrcModal();
                }
                if (event.target === crModal) {
                    closeCreditRegistryModal();
                }
            };
        });
    </script>

    <script>
        // Amount field formatting: display with commas, submit raw number
        function formatAmountInput(input) {
            var raw = input.value.replace(/,/g, '');
            if (raw === '' || isNaN(raw)) return;
            input.value = Number(raw).toLocaleString('en-US', {
                maximumFractionDigits: 2
            });
        }

        document.querySelectorAll('.amount-field').forEach(function(input) {
            input.addEventListener('input', function() {
                var pos = input.selectionStart;
                var beforeCommas = input.value.substring(0, pos).replace(/,/g, '').length;
                var raw = input.value.replace(/[^0-9.]/g, '');
                if (raw !== '') {
                    var parts = raw.split('.');
                    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    input.value = parts.length > 1 ? parts[0] + '.' + parts[1] : parts[0];
                    // Restore cursor position accounting for added commas
                    var newPos = 0,
                        count = 0;
                    for (var i = 0; i < input.value.length; i++) {
                        if (input.value[i] !== ',') count++;
                        if (count === beforeCommas) {
                            newPos = i + 1;
                            break;
                        }
                    }
                    input.setSelectionRange(newPos, newPos);
                }
            });
        });

        // Strip commas before form submission
        document.querySelectorAll('form').forEach(function(form) {
            form.addEventListener('submit', function() {
                form.querySelectorAll('.amount-field').forEach(function(input) {
                    input.value = input.value.replace(/,/g, '');
                });
            });
        });
    </script>
@endpush

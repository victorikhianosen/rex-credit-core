<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RExBank Merchant Onboarding | Become a Payment Agent Today</title>
    <meta name="description"
        content="Join RExBank as a merchant agent. Complete our quick onboarding form to start accepting payments, growing your business, and earning commissions.">

    <!-- Canonical URL -->
    <link rel="canonical" href="https://rexmfbank.com/index.html" />

    <!-- Open Graph / Social Media Meta Tags -->
    <meta property="og:title" content="RExBank Merchant Onboarding | Become a Payment Agent Today">
    <meta property="og:description"
        content="Join RExBank's merchant network. Complete our onboarding form to start accepting payments and growing your business.">
    <meta property="og:url" content="https://rexmfbank.com/index.html">
    <meta property="og:type" content="website">
    <meta property="og:image" content="https://rexmfbank.com/assets/images/logo.png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="REx Microfinance Bank">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="RExBank Merchant Onboarding | Become a Payment Agent Today">
    <meta name="twitter:description"
        content="Join RExBank as a merchant agent. Complete our quick onboarding form to start accepting payments and earning commissions.">
    <meta name="twitter:image" content="https://rexmfbank.com/assets/images/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <style>
        .container,
        .container-lg,
        .container-md,
        .container-sm,
        .container-xl,
        .container-xxl {
            max-width: 760px !important;
        }

        .mb-3 {
            margin-bottom: 1rem !important;
            text-align: left;
        }

        span.edit-tab a {
            color: white;
            float: right;
        }
    </style>
    <div class="container mt-5">
        <div class="">
            <div class="card-header">
                <h4 class="text-center">RexBank Merchant</h4>
            </div>
            <div class="">
                <div id="wizard">

                    <!-- Display Success or Error Messages -->
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <!-- Display Success or Error Messages -->
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif


                    <!-- Step 1 -->
                    <!-- Step 1: Personal Details -->

                    <link rel="stylesheet"
                        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                    <!-- Bootstrap Icons -->
                    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">


                    <h2 class="text-center text-primary fw-bold"> {{ $application->business_name }}</h2>

                    @if (isset($application))
                        <!-- Personal Details Section -->
                        <div class="card shadow-lg border-primary mb-4">
                            <div class="card-header bg-primary text-white fw-bold"><i class="fas fa-user"></i> Personal
                                Details <span class="edit-tab"><a
                                        href="/wizard/step1/{{ base64_encode($application->id) }}">Edit</a></span></div>
                            <div class="card-body">
                                <p><strong>Full Name:</strong> {{ optional($application->borrower)->first_name }}
                                    {{ optional($application->borrower)->last_name }}</p>
                                <p><strong>Phone:</strong> {{ optional($application->borrower)->phone }}</p>
                                <p><strong>Email:</strong> {{ optional($application->borrower)->email }}</p>
                                <p><strong>Gender:</strong> {{ ucfirst(optional($application->borrower)->gender) }}</p>
                                <p><strong>Date of Birth:</strong> {{ optional($application->borrower)->dob }}</p>
                                <p><strong>BVN:</strong> {{ optional($application->borrower)->bvn }}</p>
                                <p><strong>NIN:</strong> {{ optional($application->borrower)->nin }}</p>
                                <p><strong>Residential Address:</strong>
                                    {{ optional($application->borrower)->address }}</p>
                                <p><strong>State:</strong> {{ optional($application->borrower)->state }}</p>
                                <p><strong>LGA:</strong> {{ optional($application->borrower)->city }}</p>
                            </div>
                        </div>

                        <!-- Business Details Section -->
                        <div class="card shadow-lg border-success mb-4">
                            <div class="card-header bg-success text-white fw-bold"><i class="fas fa-briefcase"></i>
                                Business Details <span class="edit-tab"><a
                                        href="/wizard/step3/{{ base64_encode($application->id) }}">Edit</a></span>
                            </div>
                            <div class="card-body">
                                <p><strong>Business Name:</strong> {{ $application->business_name ?? 'N/A' }}</p>
                                <p><strong>Serial Number:</strong> {{ $application->serial_number ?? 'N/A' }}</p>
                                <p><strong>BDO Name:</strong> {{ $application->staff_name ?? 'N/A' }}</p>
                                <p><strong>Business Type:</strong> {{ $application->business_type ?? 'N/A' }}</p>
                                <p><strong>CAC Registration No:</strong> {{ $application->cac_regno ?? 'N/A' }}</p>
                                <p><strong>Date of Incorporation:</strong>
                                    {{ $application->date_of_incorporation ? $application->date_of_incorporation->format('Y-m-d') : 'N/A' }}
                                </p>
                                <p><strong>Nature of Business:</strong> {{ $application->nature_of_business ?? 'N/A' }}
                                </p>
                                <p><strong>Industry:</strong> {{ $application->industry ?? 'N/A' }}</p>
                                <p><strong>Business Address:</strong> {{ $application->business_address ?? 'N/A' }}</p>
                                <p><strong>State:</strong> {{ $application->state ?? 'N/A' }}</p>
                                <p><strong>LGA:</strong> {{ $application->lga ?? 'N/A' }}</p>
                                <p><strong>Website:</strong> {{ $application->website ?? 'N/A' }}</p>
                                <p><strong>Tax ID:</strong> {{ $application->tax_id ?? 'N/A' }}</p>
                                <p><strong>Years in Business:</strong> {{ $application->years_in_business ?? 'N/A' }}
                                </p>
                                <p><strong>Years at Office Location:</strong>
                                    {{ $application->years_at_office_location ?? 'N/A' }}</p>
                                <p><strong>Status:</strong>
                                    <span
                                        class="badge bg-{{ $application->status == 'Approved' ? 'success' : ($application->status == 'Rejected' ? 'danger' : ($application->status == 'Submitted' ? 'primary' : 'warning')) }}">
                                        {{ $application->status ?? 'N/A' }}
                                    </span>
                                </p>

                                <hr>
                                <h6 class="fw-bold">Banking Details</h6>
                                <p><strong>Bank Name:</strong> {{ $application->bank_name ?? 'N/A' }}</p>
                                <p><strong>Account Name:</strong> {{ $application->bank_account_name ?? 'N/A' }}</p>
                                <p><strong>Account Number:</strong> {{ $application->bank_account_no ?? 'N/A' }}</p>

                                <hr>
                                <h6 class="fw-bold">Terminal / Merchant Details</h6>
                                <p><strong>Terminal Type:</strong> {{ $application->terminal_type ?? 'N/A' }}</p>
                                <p><strong>Merchant ID:</strong> {{ $application->merchant_id ?? 'N/A' }}</p>
                                <p><strong>Terminal ID:</strong> {{ $application->terminal_id ?? 'N/A' }}</p>
                                <p><strong>Device ID:</strong> {{ $application->device_id ?? 'N/A' }}</p>

                                @if (optional($application->borrower)->passport_photo != null)
                                    <p>
                                        <strong>Passport Photo:</strong>
                                        <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->borrower->passport_photo) }}"
                                            target="_blank" class="text-primary">
                                            View <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </p>
                                @endif

                                @if (optional($application->borrower)->nin_slip_image != null)
                                    <p>
                                        <strong>NIN Slip:</strong>
                                        <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->borrower->nin_slip_image) }}"
                                            target="_blank" class="text-primary">
                                            View <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </p>
                                @endif

                                @if (optional($application->borrower)->sign != null)
                                    <p>
                                        <strong>Signature:</strong>
                                        <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->borrower->sign) }}"
                                            target="_blank" class="text-primary">
                                            View <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </p>
                                @endif

                                <p><strong>Caution Fee Paid:</strong> {{ $application->caution_fee_paid ?? 'N/A' }}</p>
                            </div>
                        </div>

                        <!-- Terminal Details Section -->
                        <div class="card shadow-lg border-dark mb-4">
                            <div class="card-header bg-dark text-white fw-bold"><i class="fas fa-th"></i>
                                Terminal Details <span class="edit-tab"><a
                                        href="/wizard/step3/{{ base64_encode($application->id) }}">Edit</a></span>
                            </div>
                            <div class="card-body">
                                @if ($terminals->isEmpty())
                                    <p class="text-muted">No terminals assigned to this business yet.</p>
                                @else
                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead class="">
                                                <tr>
                                                    <th>Serial No</th>
                                                    <th>Terminal ID</th>

                                                    <th>Status</th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($terminals as $terminal)
                                                    <tr>
                                                        <td>{{ $terminal->serial_no ?? 'N/A' }}</td>
                                                        <td>{{ $terminal->terminal_id ?? 'N/A' }}</td>


                                                        <td>{{ ucfirst($terminal->status ?? 'N/A') }}</td>

                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Next of Kin Section -->
                        @if ($nextOfKin)
                            <div class="card shadow-lg border-secondary mb-4">
                                <div class="card-header bg-secondary text-white fw-bold">
                                    <i class="fas fa-user-friends"></i> Next of Kin
                                </div>
                                <div class="card-body">
                                    <p><strong>Name:</strong> {{ optional($nextOfKin)->first_name }}
                                        {{ optional($nextOfKin)->middle_name ?? '' }}
                                        {{ optional($nextOfKin)->last_name }}</p>
                                    <p><strong>Relationship:</strong> {{ optional($nextOfKin)->relationship }}</p>
                                    <p><strong>Date of Birth:</strong>
                                        {{ optional($nextOfKin)->dob ? \Carbon\Carbon::parse(optional($nextOfKin)->dob)->format('Y-m-d') : 'N/A' }}
                                    </p>
                                    <p><strong>Phone:</strong> {{ optional($nextOfKin)->phone ?? 'N/A' }}</p>
                                    <p><strong>Email:</strong> {{ optional($nextOfKin)->email ?? 'N/A' }}</p>
                                    <p><strong>Address:</strong> {{ optional($nextOfKin)->address ?? 'N/A' }}</p>
                                </div>
                            </div>
                        @endif

                        <!-- Business Type Section -->
                        <div class="card shadow-lg border-warning mb-4">
                            <div class="card-header bg-warning text-dark fw-bold"><i class="fas fa-building"></i>
                                Business Type</div>
                            <div class="card-body">
                                <p><strong>Type of Business:</strong> {{ $application->business_type ?? 'N/A' }}</p>


                            </div>
                        </div>
                </div>
            </div>


            <!-- Uploaded Documents Section -->
            <div class="card shadow-lg border-info mb-4">
                <div class="card-header bg-info text-white fw-bold">
                    <i class="fas fa-file-alt"></i> Uploaded Documents <span class="edit-tab"><a
                            href="/wizard/step2/{{ base64_encode($application->id) }}">Edit</a></span>
                </div>
                <div class="card-body">
                    @forelse($kycDocuments as $doc)
                        <div class="d-flex justify-content-between align-items-center flex-wrap border-bottom py-2">
                            <div>
                                <strong>{{ $doc->description ?: ucfirst(str_replace('_', ' ', $doc->document_type)) }}:</strong>
                                <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($doc->file_path) }}" target="_blank" class="text-primary">
                                    View <i class="fas fa-external-link-alt"></i>
                                </a>
                                <span class="badge bg-{{ $doc->status == 'verified' ? 'success' : ($doc->status == 'rejected' ? 'danger' : 'warning') }} ms-2">
                                    {{ ucfirst($doc->status) }}
                                </span>
                                @if ($doc->remarks)
                                    <div class="text-muted small">Remarks: {{ $doc->remarks }}</div>
                                @endif
                            </div>
                            <div class="mt-2 mt-md-0">
                                @php
                                    $docLabel = addslashes($doc->description ?: ucfirst(str_replace('_', ' ', $doc->document_type)));
                                @endphp
                                <form method="POST" action="/businesses/documents/{{ $doc->id }}/verify" class="d-inline"
                                    onsubmit="return confirm('Approve the {{ $docLabel }} document? This action cannot be undone.');">
                                    @csrf
                                    <input type="hidden" name="status" value="verified">
                                    <button type="submit" class="btn btn-sm btn-success" {{ $doc->status == 'verified' ? 'disabled' : '' }}>
                                        <i class="fas fa-check"></i> Verify
                                    </button>
                                </form>
                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                    data-bs-target="#rejectDocModal{{ $doc->id }}" {{ in_array($doc->status, ['rejected', 'verified']) ? 'disabled' : '' }}>
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </div>
                        </div>

                        <div class="modal fade" id="rejectDocModal{{ $doc->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <form method="POST" action="/businesses/documents/{{ $doc->id }}/verify">
                                    @csrf
                                    <input type="hidden" name="status" value="rejected">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Reject Document: {{ $doc->description }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <label class="form-label">Reason <span class="text-danger">*</span></label>
                                            <textarea name="remarks" class="form-control" rows="3" required></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" class="btn btn-danger">Reject Document</button>
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted">No documents uploaded yet.</p>
                    @endforelse
                </div>
            </div>



            @endif

            <!-- Directors Section (For Limited Liability) -->
            @if (isset($application) && $application->business_type === 'Limited Liability' && $application->directors->count() > 0)
                <div class="card shadow-lg border-secondary mb-4">
                    <div class="card-header bg-secondary text-white fw-bold"><i class="fas fa-users"></i>
                        Directors</div>
                    <div class="card-body">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Full Name</th>
                                    <th>Date of Birth</th>
                                    <th>Address</th>
                                    <th>BVN</th>
                                    <th>Gender</th>
                                    <th>Nationality</th>
                                    <th>Phone</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($application->directors as $director)
                                    <tr>
                                        <td>{{ $director->first_name }} {{ $director->last_name }}</td>
                                        <td>{{ $director->dob }}</td>
                                        <td>{{ $director->address }}</td>
                                        <td>{{ $director->bvn }}</td>
                                        <td>{{ ucfirst($director->gender) }}</td>
                                        <td>{{ $director->nationality }}</td>
                                        <td>{{ $director->phone }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Action Buttons -->
            <div class="text-center mt-4">
                @if (strtolower($application->status) != 'approved' && !$businessSavings)
                    <div class="alert alert-warning text-start">
                        <i class="fas fa-exclamation-triangle"></i>
                        This business has no account number yet, so it cannot be approved.
                        <a href="{{ route('businesses.savings', base64_encode($application->id)) }}" class="alert-link">
                            Create or link its business account
                        </a> first.
                    </div>
                @elseif ($businessSavings)
                    <p class="text-muted">Business account number: <strong>{{ $businessSavings->account_number }}</strong></p>
                @endif
                @php
                    $mifos = json_decode($application->mifos, true);
                    $mifos = isset($mifos['responseCode']) && $mifos['responseCode'] == '000' ? true : false;
                    $anp = json_decode($application->anp, true);
                    $anp = isset($anp['responseCode']) && $anp['responseCode'] == '000' ? true : false;
                @endphp
                @if ($mifos)
                    <a href="#" class="btn btn-outline-secondary btn-lg px-4"><i class="fas fa-arrow-left"></i>
                        MIFOS Account Already Created</a>
                @else
                    <a href="/businesses/create-mifos/{{ base64_encode($application->id) }}"
                        class="btn btn-outline-secondary btn-lg px-4" id="btn-create-mifos"
                        onclick="this.classList.add('disabled'); this.setAttribute('aria-disabled','true'); this.style.pointerEvents='none';"><i
                            class="fas fa-arrow-left"></i> Create
                        Account on MIFOS</a>
                @endif

                @if (strtolower($application->status) != 'approved')
                    @if ($businessSavings)
                        @php $canOverride = optional(optional(auth()->user())->staff)->hasPermission('businesses_approve_override'); @endphp
                        <form method="POST" action="/businesses/approve_business/{{ base64_encode($application->id) }}"
                            class="d-inline" id="approve-business-form"
                            onsubmit="var o = document.getElementById('override-checklist'); return confirm(o && o.checked ? 'Approve this business WITHOUT checking documents / KYC? This is audited.' : 'Approve this business account?');">
                            @csrf
                            @if ($canOverride)
                                <div class="text-start d-inline-block align-middle me-3" style="max-width:340px;">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="override-checklist"
                                            name="override_checklist" value="1"
                                            onchange="var r = document.getElementById('override-reason-wrap'); r.style.display = this.checked ? 'block' : 'none'; document.getElementById('override-reason').required = this.checked;">
                                        <label class="form-check-label" for="override-checklist">
                                            Override: approve without checking documents / KYC
                                        </label>
                                    </div>
                                    <div id="override-reason-wrap" style="display:none;" class="mt-1">
                                        <textarea name="override_reason" id="override-reason" class="form-control form-control-sm"
                                            rows="2" minlength="5" maxlength="500" placeholder="Reason (required)"></textarea>
                                    </div>
                                </div>
                            @endif
                            <button type="submit" class="btn btn-primary btn-lg px-4">
                                <i class="fas fa-check-circle"></i> Approve Account
                            </button>
                        </form>
                    @else
                        <button type="button" class="btn btn-primary btn-lg px-4" disabled
                            title="An account number is required before approval">
                            <i class="fas fa-check-circle"></i> Approve Account
                        </button>
                    @endif
                    <button type="button" class="btn btn-danger btn-lg px-4" data-bs-toggle="modal"
                        data-bs-target="#rejectModal">
                        <i class="fas fa-times-circle"></i> Reject Account
                    </button>
                @endif

                @if (strtolower($application->status) == 'rejected' && $application->rejection_reason)
                    <div class="alert alert-danger text-start mt-3">
                        <strong>Rejection Reason:</strong> {{ $application->rejection_reason }}
                    </div>
                @endif

                <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog">
                        <form method="POST"
                            action="/businesses/reject_business/{{ base64_encode($application->id) }}">
                            @csrf
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="rejectModalLabel">Reject Business Account</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>

                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="reason" class="form-label">Reason for Rejection</label>
                                        <textarea name="reason" class="form-control" rows="4" required maxlength="1000"></textarea>
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-danger">Reject</button>
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>

            <!-- Audit Trail: who approved, rejected, edited or restricted this merchant -->
            <div class="card shadow-lg border-secondary mt-4 mb-4">
                <div class="card-header bg-secondary text-white fw-bold"><i class="fas fa-history"></i>
                    Audit Trail</div>
                <div class="card-body">
                    @if ($auditLogs->isEmpty())
                        <p class="text-muted mb-0">No recorded actions for this merchant yet.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Date</th>
                                        <th>Action</th>
                                        <th>Details</th>
                                        <th>Performed By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($auditLogs as $log)
                                        @php
                                            $performedBy = trim(($log->user?->first_name ?? '') . ' ' . ($log->user?->last_name ?? ''))
                                                ?: ($log->meta['performed_by']['name'] ?? $log->meta['approved_by_name'] ?? $log->meta['rejected_by_name'] ?? $log->user?->email ?? 'System');
                                        @endphp
                                        <tr>
                                            <td class="text-nowrap">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                                            <td>{{ ucwords(str_replace(['_', '.'], ' ', $log->action)) }}</td>
                                            <td>{{ $log->message }}</td>
                                            <td>{{ $performedBy }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <br>
            <br>
            <br>


        </div>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Prevent duplicate submissions from double/rapid-tapping action
        // buttons (Verify/Reject document, Approve/Reject Account).
        document.querySelectorAll('form').forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (event.defaultPrevented) {
                    return;
                }

                const clickedButton = event.submitter;
                if (!clickedButton) {
                    return;
                }

                if (clickedButton.disabled) {
                    event.preventDefault();
                    return;
                }

                clickedButton.disabled = true;
            });
        });

        // Guard against a stray modal backdrop being left on screen (with
        // body still locked from scrolling) if a modal is cancelled and
        // Bootstrap's own cleanup doesn't run for any reason.
        document.addEventListener('hidden.bs.modal', function(event) {
            if (!event.target.classList.contains('modal')) {
                return;
            }
            if (!document.querySelector('.modal.show')) {
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
                document.querySelectorAll('.modal-backdrop').forEach(function(el) {
                    el.remove();
                });
            }
        });
    </script>
</body>

</html>

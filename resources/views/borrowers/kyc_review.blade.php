@extends('layouts.admin')

@section('page-title')
    KYC Review — {{ $borrower->first_name }} {{ $borrower->last_name }}
@endsection

@push('page-script')
    <style>
        .kyc-section {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .kyc-section-title {
            font-size: 13px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 1px solid #f3f4f6;
        }

        .photo-box {
            text-align: center;
        }

        .photo-box img {
            width: 160px;
            height: 160px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #e5e7eb;
        }

        .photo-label {
            margin-top: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #374151;
        }

        .checklist-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 10px;
            border-radius: 6px;
            margin-bottom: 6px;
            font-size: 13px;
        }

        .checklist-item.ok {
            background: #f0fdf4;
            color: #166534;
        }

        .checklist-item.missing {
            background: #fef2f2;
            color: #991b1b;
        }

        .checklist-item .icon {
            font-size: 14px;
            min-width: 18px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }

        .info-item {
            padding: 10px 12px;
            background: #f9fafb;
            border-radius: 8px;
        }

        .info-item__label {
            font-size: 11px;
            font-weight: 600;
            color: #9ca3af;
            margin-bottom: 3px;
        }

        .info-item__value {
            font-size: 13px;
            color: #111827;
            word-break: break-word;
        }

        .badge-match {
            background: #dcfce7;
            color: #166534;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-nomatch {
            background: #fee2e2;
            color: #991b1b;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-pending {
            background: #fef9c3;
            color: #854d0e;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-verified {
            background: #dcfce7;
            color: #166534;
        }

        .status-pending {
            background: #fef9c3;
            color: #854d0e;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .score-bar-wrap {
            background: #e5e7eb;
            border-radius: 20px;
            height: 10px;
            margin-top: 6px;
        }

        .score-bar {
            height: 10px;
            border-radius: 20px;
            background: #22c55e;
        }

        .score-bar.low {
            background: #ef4444;
        }

        .score-bar.mid {
            background: #f59e0b;
        }
    </style>
@endpush

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1 style="display:flex; justify-content:space-between; align-items:center;">
                <span>KYC Review — {{ $borrower->first_name }} {{ $borrower->last_name }}</span>
                <a href="javascript:history.back()" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Back
                </a>
            </h1>
        </section>

        <section class="content">

            @if (!empty($tierRequest))
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title">Tier {{ $tierRequest->to_tier }} request</h3>
                        <span class="text-muted" style="margin-left:8px;">sent {{ $tierRequest->created_at->format('j M Y H:i') }} from the customer portal</span>
                    </div>
                    <div class="box-body">
                        <p style="font-size:13px;">
                            The customer is at Tier {{ $tierRequest->from_tier }} and has sent the documents for Tier {{ $tierRequest->to_tier }}.
                            Check them below (utility bill, and any income proof), then approve or reject.
                            Approving raises the customer and their personal wallet to Tier {{ $tierRequest->to_tier }}.
                        </p>
                        <form method="POST" action="/borrowers/kyc-review/tier-request/{{ $tierRequest->id }}" class="form-inline">
                            @csrf
                            <input type="text" name="note" class="form-control" style="min-width:320px;" maxlength="500"
                                placeholder="Note (required when rejecting; shown to the customer)">
                            <button type="submit" name="decision" value="approve" class="btn btn-success">Approve Tier {{ $tierRequest->to_tier }}</button>
                            <button type="submit" name="decision" value="reject" class="btn btn-danger">Reject</button>
                        </form>
                    </div>
                </div>
            @endif

            @if (session('message'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('message') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <ul style="margin:0; padding-left:18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ── Row 1: Status card + Action card ──────────────────────────────── --}}
            <div class="row">
                <div class="col-md-4">
                    <div class="kyc-section">
                        <div class="kyc-section-title">Customer</div>
                        <div style="display:flex; align-items:center; gap:14px;">
                            <img src="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->photo, '/images/face_image_placeholder.png') }}"
                                style="width:60px;height:60px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb;">
                            <div>
                                <div style="font-weight:700; font-size:15px;">{{ $borrower->first_name }}
                                    {{ $borrower->last_name }}</div>
                                <div style="color:#6b7280; font-size:12px;">{{ $borrower->unique_number }}</div>
                                <div style="color:#6b7280; font-size:12px;">{{ $borrower->phone }}</div>
                            </div>
                        </div>
                        <hr style="margin:14px 0;">
                        <div class="info-grid" style="grid-template-columns:1fr 1fr;">
                            <div class="info-item">
                                <div class="info-item__label">KYC Status</div>
                                <span class="status-pill status-{{ $borrower->kyc_status ?? 'pending' }}">
                                    {{ ucfirst($borrower->kyc_status ?? 'pending') }}
                                </span>
                            </div>
                            <div class="info-item">
                                <div class="info-item__label">KYC Tier</div>
                                <div class="info-item__value">Tier {{ $borrower->kyc_tier ?? 1 }}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-item__label">Account Status</div>
                                @if ($borrower->status === 'pnd')
                                    <span class="status-pill status-rejected">PND</span>
                                @else
                                    <span
                                        class="status-pill status-verified">{{ ucfirst($borrower->status ?? 'active') }}</span>
                                @endif
                            </div>
                            <div class="info-item">
                                <div class="info-item__label">Watch List</div>
                                @if ($borrower->is_watchlisted)
                                    <span class="status-pill status-rejected">On Watch List</span>
                                @else
                                    <span class="status-pill status-verified">Not Watchlisted</span>
                                @endif
                            </div>
                        </div>
                        <hr style="margin:14px 0;">
                        <div class="info-item__label">Last Known Location
                            <button type="button" id="btn-location-history" class="btn btn-xs btn-default"
                                title="View all recorded locations on a map" style="margin-left:6px; padding:0 6px;">
                                <i class="fa fa-map-marker"></i> History
                            </button>
                        </div>
                        @if ($borrower->last_known_lat && $borrower->last_known_lon)
                            <div class="info-item__value" style="margin-top:4px;">
                                <a href="https://www.google.com/maps?q={{ $borrower->last_known_lat }},{{ $borrower->last_known_lon }}"
                                    target="_blank" rel="noopener">
                                    {{ $borrower->last_known_lat }}, {{ $borrower->last_known_lon }}
                                </a>
                            </div>
                            <div style="font-size:11px; color:#9ca3af; margin-top:2px;">
                                Logged {{ $borrower->last_location_logged_at?->format('d M Y, h:i A') ?? 'N/A' }} — from
                                most recent login, not account creation
                            </div>
                        @else
                            <div style="font-size:13px; color:#6b7280; margin-top:4px;">No location data recorded yet.</div>
                        @endif
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="kyc-section">
                        <div class="kyc-section-title">Admin Action</div>
                        <div class="row">
                            <div class="col-sm-4" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-default btn-block"
                                    style="text-align:left; height:auto; padding:10px 12px;" data-toggle="modal"
                                    data-target="#modal-kyc-status">
                                    <div style="font-size:11px; font-weight:600; color:#9ca3af; text-transform:uppercase;">
                                        KYC Status</div>
                                    <div style="font-size:14px; font-weight:700; color:#111827;">
                                        {{ ucfirst($borrower->kyc_status ?? 'pending') }}</div>
                                </button>
                            </div>
                            <div class="col-sm-4" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-default btn-block"
                                    style="text-align:left; height:auto; padding:10px 12px;" data-toggle="modal"
                                    data-target="#modal-kyc-tier">
                                    <div style="font-size:11px; font-weight:600; color:#9ca3af; text-transform:uppercase;">
                                        KYC Tier</div>
                                    <div style="font-size:14px; font-weight:700; color:#111827;">Tier
                                        {{ $borrower->kyc_tier ?? 1 }}</div>
                                </button>
                            </div>
                            <div class="col-sm-4" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-default btn-block"
                                    style="text-align:left; height:auto; padding:10px 12px;" data-toggle="modal"
                                    data-target="#modal-account-status">
                                    <div style="font-size:11px; font-weight:600; color:#9ca3af; text-transform:uppercase;">
                                        Account Status</div>
                                    <div style="font-size:14px; font-weight:700; color:#111827;">
                                        {{ ($borrower->status ?? 'active') === 'pnd' ? 'PND' : ucwords(str_replace('_', ' ', $borrower->status ?? 'active')) }}
                                    </div>
                                </button>
                            </div>
                            <div class="col-sm-4" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-default btn-block"
                                    style="text-align:left; height:auto; padding:10px 12px;" data-toggle="modal"
                                    data-target="#modal-live-verification">
                                    <div style="font-size:11px; font-weight:600; color:#9ca3af; text-transform:uppercase;">
                                        Live Verification</div>
                                    <div style="font-size:14px; font-weight:700; color:#111827;">
                                        {{ ucfirst($borrower->live_verification ?? 'pending') }}</div>
                                </button>
                            </div>
                            <div class="col-sm-4" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-default btn-block"
                                    style="text-align:left; height:auto; padding:10px 12px;" data-toggle="modal"
                                    data-target="#modal-watchlist">
                                    <div style="font-size:11px; font-weight:600; color:#9ca3af; text-transform:uppercase;">
                                        Watch List</div>
                                    <div style="font-size:14px; font-weight:700; color:#111827;">
                                        {{ $borrower->is_watchlisted ? 'On Watch List' : 'Not Watchlisted' }}</div>
                                </button>
                            </div>
                            <div class="col-sm-4" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-default btn-block"
                                    style="text-align:left; height:auto; padding:10px 12px;" data-toggle="modal"
                                    data-target="#modal-role">
                                    <div style="font-size:11px; font-weight:600; color:#9ca3af; text-transform:uppercase;">
                                        Role</div>
                                    <div style="font-size:14px; font-weight:700; color:#111827;">
                                        {{ $borrower->role ? ucfirst($borrower->role) : 'None' }}</div>
                                </button>
                            </div>
                            <div class="col-sm-4" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-default btn-block"
                                    style="text-align:left; height:auto; padding:10px 12px;" data-toggle="modal"
                                    data-target="#modal-password-reset" {{ empty($borrower->email) ? 'disabled' : '' }}>
                                    <div style="font-size:11px; font-weight:600; color:#9ca3af; text-transform:uppercase;">
                                        Password Reset</div>
                                    <div style="font-size:14px; font-weight:700; color:#111827;"><i
                                            class="fa fa-envelope"></i> Send Email</div>
                                </button>
                            </div>
                        </div>

                        <div style="margin-top:4px;">
                            <button type="button" class="btn btn-default" id="btn-verification-logs"
                                data-borrower-id="{{ $borrower->id }}">
                                <i class="fa fa-id-card-o"></i> View Face Verification Logs
                            </button>
                        </div>

                        <hr style="margin:16px 0;">

                        <label style="font-size:12px; font-weight:600; color:#374151;">Bound Device</label>
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin:6px 0 16px;">
                            <div>
                                <div style="font-size:13px; font-weight:600; color:#111827;">
                                    {{ $borrower->device_id ?: 'No device bound' }}</div>
                                <div style="font-size:11px; color:#9ca3af;">
                                    {{ $borrower->device_platform ?: '—' }}
                                    @if ($borrower->device_registered_at)
                                        · registered {{ \Carbon\Carbon::parse($borrower->device_registered_at)->format('d M Y, h:i A') }}
                                    @endif
                                </div>
                            </div>
                            @if (optional(optional(auth()->user())->staff)->hasPermission('borrowers_reset_device'))
                                <form method="POST" action="/borrowers/kyc-review/reset-device"
                                    onsubmit="return confirm('Reset this borrower\'s device? They will have to verify a device OTP (sent to their email) on next login.');">
                                    @csrf
                                    <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                                    <button type="submit" class="btn btn-warning"
                                        {{ $borrower->device_id ? '' : 'disabled' }}>
                                        <i class="fa fa-mobile"></i> Reset Device
                                    </button>
                                </form>
                            @endif
                        </div>

                        @if (optional(optional(auth()->user())->staff)->hasPermission('borrowers_view_otp'))
                            <div id="latest-otps" style="margin-bottom:16px;">
                                <label style="font-size:12px; font-weight:600; color:#374151;">Latest OTPs Sent
                                    (onboarding / email / WhatsApp)</label>
                                <div>
                                    <button type="button" class="btn btn-default btn-sm" id="reveal-otps-btn"
                                        data-borrower-id="{{ $borrower->id }}">
                                        <i class="fa fa-key"></i> Reveal latest OTPs
                                    </button>
                                    <span style="font-size:11px; color:#9ca3af; margin-left:6px;">Each reveal is audit-logged.</span>
                                </div>
                                <div id="latest-otps-body" style="margin-top:8px;"></div>
                            </div>
                            <script>
                                (function() {
                                    var btn = document.getElementById('reveal-otps-btn');
                                    var body = document.getElementById('latest-otps-body');
                                    var pills = {active: 'status-pending', used: 'status-verified', expired: 'status-rejected'};

                                    function el(tag, text, cls) {
                                        var n = document.createElement(tag);
                                        if (text !== undefined) n.textContent = text;
                                        if (cls) n.className = cls;
                                        return n;
                                    }

                                    function render(otps) {
                                        body.innerHTML = '';
                                        if (!otps.length) {
                                            body.appendChild(el('div', 'No recoverable OTP found for this borrower. (Device-change OTPs are stored hashed.)'));
                                            return;
                                        }
                                        otps.forEach(function(o) {
                                            var row = el('div');
                                            row.style.cssText = 'display:flex; flex-wrap:wrap; gap:12px; align-items:center; padding:6px 0; border-bottom:1px solid #f3f4f6;';
                                            row.appendChild(el('strong', o.label + (o.channel ? ' (' + o.channel + ')' : '')));
                                            var code = el('span', o.code || 'unreadable');
                                            code.style.cssText = 'font-family:monospace; font-size:18px; letter-spacing:3px;';
                                            row.appendChild(code);
                                            row.appendChild(el('span', o.status.charAt(0).toUpperCase() + o.status.slice(1), 'status-pill ' + (pills[o.status] || '')));
                                            row.appendChild(el('span', 'Issued ' + (o.issued_at || '—') + ' · Expires ' + (o.expires_at || '—')));
                                            if (o.code) {
                                                var copy = el('button', 'Copy', 'btn btn-default btn-xs');
                                                copy.type = 'button';
                                                copy.addEventListener('click', function() {
                                                    if (navigator.clipboard) navigator.clipboard.writeText(o.code);
                                                });
                                                row.appendChild(copy);
                                            }
                                            body.appendChild(row);
                                        });
                                    }

                                    btn.addEventListener('click', function() {
                                        btn.disabled = true;
                                        fetch('/borrowers/kyc-review/latest-otps?borrower_id=' + encodeURIComponent(btn.dataset.borrowerId), {
                                                headers: {'Accept': 'application/json'}
                                            })
                                            .then(function(res) { return res.json(); })
                                            .then(function(data) { render(data.otps || []); btn.innerHTML = '<i class="fa fa-refresh"></i> Refresh'; })
                                            .catch(function() { alert('Unable to load OTPs. Please try again.'); })
                                            .then(function() { btn.disabled = false; });
                                    });
                                })();
                            </script>
                        @endif

                        <label style="font-size:12px; font-weight:600; color:#374151;">Last Device-Change OTP
                            Record</label>
                        @if ($lastDeviceOtp)
                            @php
                                $otpState = $lastDeviceOtp->isUsed()
                                    ? ['label' => 'Used', 'class' => 'status-verified']
                                    : ($lastDeviceOtp->isExpired()
                                        ? ['label' => 'Expired', 'class' => 'status-rejected']
                                        : ['label' => 'Active', 'class' => 'status-pending']);
                            @endphp
                            <div class="info-grid"
                                style="grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); margin-top:6px;">
                                <div class="info-item">
                                    <div class="info-item__label">Status</div>
                                    <span class="status-pill {{ $otpState['class'] }}">{{ $otpState['label'] }}</span>
                                </div>
                                <div class="info-item">
                                    <div class="info-item__label">Issued At</div>
                                    <div class="info-item__value">
                                        {{ $lastDeviceOtp->created_at?->format('d M Y, h:i A') }}</div>
                                </div>
                                <div class="info-item">
                                    <div class="info-item__label">Expires At</div>
                                    <div class="info-item__value">
                                        {{ $lastDeviceOtp->expires_at?->format('d M Y, h:i A') }}</div>
                                </div>
                                <div class="info-item">
                                    <div class="info-item__label">Used At</div>
                                    <div class="info-item__value">
                                        {{ $lastDeviceOtp->used_at?->format('d M Y, h:i A') ?? '—' }}</div>
                                </div>
                                <div class="info-item">
                                    <div class="info-item__label">Pending Device ID</div>
                                    <div class="info-item__value">{{ $lastDeviceOtp->pending_device_id ?? '—' }}
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-item__label">Pending Device Platform</div>
                                    <div class="info-item__value">
                                        {{ $lastDeviceOtp->pending_device_platform ?? '—' }}</div>
                                </div>
                            </div>
                            <p style="font-size:11px; color:#9ca3af; margin-top:6px;">The OTP code itself is stored
                                hashed and cannot be displayed.</p>
                        @else
                            <div style="font-size:13px; color:#6b7280; margin-top:6px;">No OTP has been issued to
                                this borrower yet.</div>
                        @endif
                    </div>
                </div>
            </div>


            {{-- ── Location history modal ─────────────────────────────────────────── --}}
            <div class="modal fade" id="modal-location-history" tabindex="-1">
                <div class="modal-dialog modal-lg" style="width:92%; max-width:1100px;">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title">Location History — {{ $borrower->first_name }} {{ $borrower->last_name }}</h4>
                        </div>
                        <div class="modal-body" style="padding:0;">
                            <div id="lh-empty" style="display:none; padding:30px; text-align:center; color:#6b7280;">
                                No locations have been recorded for this customer yet.
                            </div>
                            <div id="lh-content" style="display:flex; flex-wrap:wrap;">
                                <div id="lh-map" style="flex:2 1 520px; height:520px;"></div>
                                <div style="flex:1 1 300px; max-height:520px; overflow-y:auto; border-left:1px solid #e5e7eb;">
                                    <div id="lh-summary" style="padding:10px 12px; font-size:12px; color:#6b7280; border-bottom:1px solid #e5e7eb; position:sticky; top:0; background:#fff; z-index:2;"></div>
                                    <div id="lh-list"></div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer" style="text-align:left; font-size:11px; color:#6b7280;">
                            Numbers show the order of visits (1 = oldest). The dashed line joins them in time order;
                            <span style="color:#16a34a;font-weight:700;">green</span> = most recent,
                            <span style="color:#dc2626;font-weight:700;">red</span> = flagged. Points are only recorded
                            when the customer logs in, transfers or pays a bill, and logins are throttled to about one per hour.
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Admin Action modals ─────────────────────────────────────────────── --}}

            <div class="modal fade" id="modal-kyc-status" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="/borrowers/kyc-review/update-status" id="form-kyc-status">
                        @csrf
                        <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Set KYC Status</h4>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>KYC Status</label>
                                    <select name="kyc_status" class="form-control" id="kyc-status-select">
                                        @php
                                            $selectedKycStatus = old('kyc_status', $borrower->kyc_status ?? 'pending');
                                        @endphp
                                        <option value="pending"
                                            {{ $selectedKycStatus === 'pending' ? 'selected' : '' }}>
                                            Pending</option>
                                        <option value="verified"
                                            {{ $selectedKycStatus === 'verified' ? 'selected' : '' }}>Verified
                                        </option>
                                        <option value="rejected"
                                            {{ $selectedKycStatus === 'rejected' ? 'selected' : '' }}>Rejected
                                        </option>
                                    </select>
                                </div>
                                <div class="form-group" id="kyc-rejection-reason-group">
                                    <label>Rejection Reason <span id="kyc-reason-required"
                                            style="color:#dd4b39; display:none;">*</span></label>
                                    <input type="text" name="rejection_reasons" class="form-control"
                                        id="kyc-rejection-reason" maxlength="1000"
                                        placeholder="Required when rejecting"
                                        value="{{ old('rejection_reasons', $borrower->rejection_reasons) }}">
                                    <p class="help-block" style="font-size:11px; margin-bottom:0;">
                                        A reason is mandatory when the status is set to Rejected — it is shown to the
                                        customer as the explanation for the decision.
                                    </p>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal fade" id="modal-kyc-tier" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="/borrowers/kyc-review/update-tier">
                        @csrf
                        <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Set KYC Tier</h4>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>KYC Tier</label>
                                    {{-- Keep this as a block php directive: the inline (parenthesised) form
                                         breaks views that also contain block php directives. --}}
                                    @php
                                        $canGrantHighValueTier = (bool) optional(optional(auth()->user())->staff)->hasPermission('borrowers_kyc_tier_high_value_grant');
                                    @endphp
                                    <select name="kyc_tier" class="form-control">
                                        @for ($tier = 1; $tier <= 7; $tier++)
                                            <option value="{{ $tier }}"
                                                {{ ($borrower->kyc_tier ?? 1) == $tier ? 'selected' : '' }}
                                                {{ $tier >= 4 && $tier != ($borrower->kyc_tier ?? 1) && ! $canGrantHighValueTier ? 'disabled' : '' }}>Tier
                                                {{ $tier }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Reason <span style="font-weight:normal; color:#9ca3af;">(required for Tier 4–7)</span></label>
                                    <textarea name="reason" class="form-control" rows="2" maxlength="500"
                                        placeholder="e.g. HNWI onboarding approved by Head of Compliance, ref ..."></textarea>
                                </div>
                                <p style="font-size:11px; color:#9ca3af;">
                                    Tiers 4–7 are for high-net-worth customers only: they lift the overnight and
                                    balance-history fraud limits on transfers. Granting them needs the
                                    "Grant High-Value KYC Tier" permission and is audit-logged.
                                </p>
                                <p style="font-size:11px; color:#9ca3af;">
                                    Tier controls transaction/transfer limits and is normally advanced automatically
                                    once a customer completes the requirements for their current tier. Manually
                                    lowering the tier here may be overridden the next time that automatic check runs
                                    if the customer still satisfies the higher tier's requirements.
                                </p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal fade" id="modal-account-status" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="/borrowers/kyc-review/update-pnd-status"
                        onsubmit="return confirm('Change this account\'s status to ' + this.account_status.value.toUpperCase() + '?');">
                        @csrf
                        <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Account Status (Post No Debit)</h4>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>Account Status</label>
                                    <select name="account_status" class="form-control">
                                        <option value="active"
                                            {{ !in_array($borrower->status ?? 'active', ['pnd', 'review_hold'], true) ? 'selected' : '' }}>Active
                                        </option>
                                        <option value="review_hold"
                                            {{ ($borrower->status ?? '') === 'review_hold' ? 'selected' : '' }}>Review Hold
                                        </option>
                                        <option value="pnd"
                                            {{ ($borrower->status ?? '') === 'pnd' ? 'selected' : '' }}>Post No Debit (PND)
                                        </option>
                                    </select>
                                </div>
                                <p style="font-size:11px; color:#9ca3af;">
                                    Setting PND blocks all outgoing debits (withdrawals, transfers, card debits) on
                                    this account until reverted to Active.
                                </p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal fade" id="modal-verification-logs" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title">Face Verification Logs</h4>
                        </div>
                        <div class="modal-body" id="verification-logs-body">
                            <p style="color:#9ca3af;">Loading&hellip;</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="modal-live-verification" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="/borrowers/kyc-review/update-live-verification"
                        onsubmit="return confirm('Set live verification to ' + this.live_verification.value.toUpperCase() + '?');">
                        @csrf
                        <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Live Verification</h4>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>Face match + liveness</label>
                                    @php
                                        $selectedLive = old('live_verification', $borrower->live_verification ?? 'pending');
                                    @endphp
                                    <select name="live_verification" class="form-control">
                                        <option value="pending" {{ $selectedLive === 'pending' ? 'selected' : '' }}>
                                            Pending</option>
                                        <option value="verified" {{ $selectedLive === 'verified' ? 'selected' : '' }}>
                                            Verified</option>
                                        <option value="failed" {{ $selectedLive === 'failed' ? 'selected' : '' }}>
                                            Failed</option>
                                    </select>
                                </div>
                                <p style="font-size:11px; color:#9ca3af;">
                                    Only <strong>Verified</strong> customers can send money (internal and interbank).
                                    A failed face check puts the account on Review Hold automatically. Changing this
                                    value does not change the Account Status or KYC Status &mdash; to let a held
                                    customer retry, set this to Pending and restore the Account Status to Active.
                                    Every change is audit-logged.
                                </p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal fade" id="modal-watchlist" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="/borrowers/kyc-review/update-watchlist-status"
                        onsubmit="return confirm('{{ $borrower->is_watchlisted ? 'Remove this customer from the Watch List?' : 'Add this customer to the Watch List?' }}');">
                        @csrf
                        <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Watch List</h4>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>Watch List</label>
                                    <select name="watchlist_status" class="form-control">
                                        <option value="off" {{ !$borrower->is_watchlisted ? 'selected' : '' }}>Not
                                            Watchlisted</option>
                                        <option value="on" {{ $borrower->is_watchlisted ? 'selected' : '' }}>On Watch
                                            List</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Reason (if adding)</label>
                                    <input type="text" name="watchlist_reason" class="form-control"
                                        placeholder="Optional — reason for watchlisting"
                                        value="{{ $borrower->watchlist_reason }}">
                                </div>
                                <p style="font-size:11px; color:#9ca3af;">
                                    Watchlisted customers' savings, outward transfer, and repayment activity will
                                    appear on the <a href="{{ route('admin.watchlist.transactions') }}">Flagged
                                        Transactions</a> page for compliance review. This does not block transactions.
                                </p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal fade" id="modal-role" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="/borrowers/kyc-review/update-role">
                        @csrf
                        <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Role</h4>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>Role</label>
                                    <select name="role" class="form-control">
                                        <option value="" {{ empty($borrower->role) ? 'selected' : '' }}>— None —
                                        </option>
                                        <option value="brm" {{ $borrower->role === 'brm' ? 'selected' : '' }}>BRM
                                        </option>
                                        <option value="rm" {{ $borrower->role === 'rm' ? 'selected' : '' }}>RM
                                        </option>
                                        <option value="admin" {{ $borrower->role === 'admin' ? 'selected' : '' }}>Admin
                                        </option>
                                        <option value="bdo" {{ $borrower->role === 'bdo' ? 'selected' : '' }}>BDO
                                        </option>
                                    </select>
                                </div>
                                <p style="font-size:11px; color:#9ca3af;">
                                    Assigns this borrower a staff-style role used for commission and reporting
                                    purposes.
                                </p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal fade" id="modal-password-reset" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="/borrowers/kyc-review/send-password-reset-link"
                        onsubmit="return confirm('Send a password reset email to {{ $borrower->email }}?');">
                        @csrf
                        <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Resend Password Reset Email</h4>
                            </div>
                            <div class="modal-body">
                                <p>Send a password reset email to
                                    <strong>{{ $borrower->email ?: 'this borrower' }}</strong>?
                                </p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary"
                                    {{ empty($borrower->email) ? 'disabled' : '' }}>
                                    <i class="fa fa-envelope"></i> Send
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ── Row 2: Photo comparison ────────────────────────────────────────── --}}
            <div class="kyc-section">
                <div class="kyc-section-title">Photo Comparison — Selfie vs Government ID Photo</div>
                @php
                    $uploads = app(\App\Services\FileUploadService::class);

                    // Selfie from face_verifications
                    $selfieUrl = $faceVerification?->selfie_image_path
                        ? $uploads->displayUrl(
                            $faceVerification->selfie_image_path,
                            '/images/face_image_placeholder.png',
                        )
                        : '/images/face_image_placeholder.png';

                    // Government ID photo: prefer stored file; fallback to base64 from QoreID response;
                    // fallback to the customer's uploaded government ID document (KYC document)
$govtPhotoUrl = null;
$govtPhotoLabel = 'Government ID Photo';
$govtPhotoBase64 = null;

// Try stored file path first (faster, avoids inline base64)
$storedIdPath = $faceVerification?->id_image_path ?? ($faceVerification?->bvn_image_path ?? null);
if ($storedIdPath) {
    $govtPhotoUrl = $uploads->displayUrl($storedIdPath, null);
}

// Base64 from QoreID response as fallback label source
foreach ($identityVerifications->filter(fn($iv) => in_array($iv->type, ['bvn', 'nin'])) as $iv) {
    $p = $iv->response_payload ?? [];
    $b64 = $p['bvn']['photo'] ?? ($p['nin']['photo'] ?? ($p['photo'] ?? null));
    if ($b64) {
        $govtPhotoLabel = strtoupper($iv->type) . ' Photo (QoreID)';
        if (!$govtPhotoUrl) {
            $govtPhotoBase64 = $b64; // only use inline if no stored file
        }
        break;
    }
}

// Last resort: the ID document the customer uploaded themselves (national ID,
// passport, driver's license, voter's card, or generic "valid_id" bucket)
if (!$govtPhotoUrl && !$govtPhotoBase64) {
    $uploadedIdTypes = [
        'national_id',
        'international_passport',
        'drivers_license',
        'voters_card',
        'valid_id',
    ];
    $uploadedIdDoc = collect($uploadedIdTypes)
        ->map(fn($type) => $kycDocuments->get($type))
        ->first(fn($doc) => $doc !== null);
    if ($uploadedIdDoc) {
        $govtPhotoUrl = $uploads->displayUrl($uploadedIdDoc->file_path, null);
        $govtPhotoLabel =
            'Uploaded ' . str_replace('_', ' ', ucfirst($uploadedIdDoc->document_type));
                        }
                    }
                @endphp
                <div class="row">
                    {{-- Selfie --}}
                    <div class="col-sm-4">
                        <div class="photo-box">
                            <img src="{{ $selfieUrl }}" alt="Selfie" style="width:200px;height:200px;">
                            <div class="photo-label">Selfie (Captured during registration)</div>
                            @if (!$faceVerification?->selfie_image_path)
                                <div style="font-size:11px; color:#ef4444; margin-top:4px;">No selfie on record</div>
                            @endif
                        </div>
                    </div>

                    {{-- Government ID Photo --}}
                    <div class="col-sm-4">
                        <div class="photo-box">
                            @if ($govtPhotoUrl)
                                <img src="{{ $govtPhotoUrl }}" alt="Government ID Photo"
                                    style="width:200px;height:200px;">
                            @elseif($govtPhotoBase64)
                                <img src="data:image/jpeg;base64,{{ $govtPhotoBase64 }}" alt="Government ID Photo"
                                    style="width:200px;height:200px;">
                            @else
                                <img src="/images/face_image_placeholder.png" alt="No ID Photo"
                                    style="width:200px;height:200px;">
                            @endif
                            <div class="photo-label">{{ $govtPhotoLabel }}</div>
                            @if (!$govtPhotoUrl && !$govtPhotoBase64)
                                <div style="font-size:11px; color:#ef4444; margin-top:4px;">No government photo on record
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Face match score --}}
                    <div class="col-sm-4" style="display:flex; align-items:center;">
                        @if ($faceVerification)
                            @php
                                $score = round($faceVerification->similarity_score ?? 0, 1);
                                $isMatch = (bool) $faceVerification->is_match;
                                $barClass = $score >= 80 ? '' : ($score >= 50 ? 'mid' : 'low');
                            @endphp
                            <div style="width:100%; padding:10px;">
                                <div style="font-size:13px; font-weight:700; color:#374151; margin-bottom:12px;">Face Match
                                    Result</div>
                                <div style="margin-bottom:14px;">
                                    @if ($isMatch)
                                        <span class="badge-match" style="font-size:14px; padding:6px 16px;"><i
                                                class="fa fa-check"></i> MATCH</span>
                                    @else
                                        <span class="badge-nomatch" style="font-size:14px; padding:6px 16px;"><i
                                                class="fa fa-times"></i> NO MATCH</span>
                                    @endif
                                </div>
                                <div style="font-size:32px; font-weight:800; color:#111827; line-height:1;">
                                    {{ $score }}%</div>
                                <div style="font-size:11px; color:#9ca3af; margin-bottom:8px;">Similarity Score</div>
                                <div class="score-bar-wrap">
                                    <div class="score-bar {{ $barClass }}" style="width:{{ min($score, 100) }}%;">
                                    </div>
                                </div>
                                <div style="font-size:12px; color:#6b7280; margin-top:10px;">
                                    Status: <b>{{ ucfirst($faceVerification->status ?? 'pending') }}</b>
                                </div>
                                <div style="font-size:11px; color:#9ca3af; margin-top:4px;">
                                    Threshold: {{ config('services.rekognition.similarity_threshold', 85) }}%
                                </div>
                            </div>
                        @else
                            <div style="color:#9ca3af; font-size:13px; padding:20px;">
                                <i class="fa fa-exclamation-circle" style="margin-right:6px;"></i>
                                No face verification performed yet.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ── Row 3: Information provided / missing ──────────────────────────── --}}
            <div class="row">
                <div class="col-md-4">
                    <div class="kyc-section">
                        <div class="kyc-section-title">Personal Information</div>
                        @foreach ($personalChecklist as $field => $label)
                            @php $val = $borrower->$field ?? null; @endphp
                            <div class="checklist-item {{ $val ? 'ok' : 'missing' }}">
                                <span class="icon">{{ $val ? '✓' : '✗' }}</span>
                                <span style="flex:1;">{{ $label }}</span>
                                @if ($val)
                                    <span style="font-size:12px; opacity:.8;">
                                        {{ $field === 'dob' ? (\App\Support\SafeDate::format($val) ?? 'unreadable') : Str::limit($val, 28) }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="kyc-section">
                        <div class="kyc-section-title">Identity Numbers</div>
                        @foreach ($identityChecklist as $field => $label)
                            @php $val = $borrower->$field ?? null; @endphp
                            <div class="checklist-item {{ $val ? 'ok' : 'missing' }}">
                                <span class="icon">{{ $val ? '✓' : '✗' }}</span>
                                <span style="flex:1;">{{ $label }}</span>
                                @if ($val)
                                    <span style="font-size:12px; opacity:.8;">{{ substr($val, 0, 4) }}••••••</span>
                                @endif
                            </div>
                        @endforeach

                        <div style="margin-top:14px;" class="kyc-section-title">Photos</div>
                        @foreach ($photoChecklist as $field => $label)
                            @php $val = $borrower->$field ?? null; @endphp
                            <div class="checklist-item {{ $val ? 'ok' : 'missing' }}">
                                <span class="icon">{{ $val ? '✓' : '✗' }}</span>
                                <span>{{ $label }}</span>
                            </div>
                        @endforeach

                        <div style="margin-top:6px;" class="checklist-item {{ $faceVerification ? 'ok' : 'missing' }}">
                            <span class="icon">{{ $faceVerification ? '✓' : '✗' }}</span>
                            <span>Face Verification</span>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="kyc-section">
                        <div class="kyc-section-title">KYC Documents</div>
                        @php
                            $docTypes = [
                                'valid_id' => 'Valid ID',
                                'nin_slip' => 'NIN Slip',
                                'utility_bill' => 'Utility Bill',
                                'bank_statement' => 'Bank Statement',
                                'signature' => 'Signature',
                                'photo' => 'Photo',
                            ];
                        @endphp
                        @foreach ($docTypes as $type => $label)
                            @php $doc = $kycDocuments->get($type); @endphp
                            <div class="checklist-item {{ $doc ? 'ok' : 'missing' }}"
                                style="flex-wrap:wrap; row-gap:4px;">
                                <span class="icon">{{ $doc ? '✓' : '✗' }}</span>
                                <span style="flex:1;">{{ $label }}</span>
                                @if ($doc)
                                    <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($doc->file_path) }}"
                                        target="_blank" style="font-size:11px; margin-right:6px;">View</a>
                                    <span class="status-pill status-{{ $doc->status }}" style="font-size:11px;">
                                        {{ ucfirst($doc->status) }}
                                    </span>
                                    <form method="POST" action="/businesses/documents/{{ $doc->id }}/verify"
                                        class="d-inline" style="margin-left:6px;"
                                        onsubmit="return confirm('Approve the {{ addslashes($label) }} document? This action cannot be undone.');">
                                        @csrf
                                        <input type="hidden" name="status" value="verified">
                                        <button type="submit" class="btn btn-success"
                                            style="padding:1px 7px; font-size:11px;" title="Verify"
                                            {{ $doc->status == 'verified' ? 'disabled' : '' }}>&#10003;</button>
                                    </form>
                                    <button type="button" class="btn btn-danger"
                                        style="padding:1px 7px; font-size:11px; margin-left:2px;" data-toggle="modal"
                                        data-target="#rejectDocModal{{ $doc->id }}" title="Reject"
                                        {{ in_array($doc->status, ['rejected', 'verified']) ? 'disabled' : '' }}>&#10005;</button>

                                    <div class="modal fade" id="rejectDocModal{{ $doc->id }}" tabindex="-1"
                                        aria-hidden="true">
                                        <div class="modal-dialog">
                                            <form method="POST"
                                                action="/businesses/documents/{{ $doc->id }}/verify">
                                                @csrf
                                                <input type="hidden" name="status" value="rejected">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <button type="button" class="close"
                                                            data-dismiss="modal">&times;</button>
                                                        <h4 class="modal-title">Reject Document: {{ $label }}</h4>
                                                    </div>
                                                    <div class="modal-body">
                                                        <label class="form-label">Reason <span
                                                                style="color:red;">*</span></label>
                                                        <textarea name="remarks" class="form-control" rows="3" required></textarea>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-default"
                                                            data-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger">Reject
                                                            Document</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- ── Row 3a: Next of Kin ─────────────────────────────────────────────── --}}
            <div class="kyc-section">
                <div class="kyc-section-title">Next of Kin</div>
                @if ($borrower->nextOfKin)
                    @php $nok = $borrower->nextOfKin; @endphp
                    <div class="info-grid" style="grid-template-columns:1fr 1fr 1fr;">
                        <div class="info-item">
                            <div class="info-item__label">Full Name</div>
                            <div class="info-item__value">
                                {{ trim(collect([$nok->first_name, $nok->middle_name, $nok->last_name])->filter()->implode(' ')) ?:'N/A' }}
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item__label">Relationship</div>
                            <div class="info-item__value">{{ $nok->relationship ?: 'N/A' }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-item__label">Phone</div>
                            <div class="info-item__value">{{ $nok->phone ?: 'N/A' }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-item__label">Email</div>
                            <div class="info-item__value">{{ $nok->email ?: 'N/A' }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-item__label">Date of Birth</div>
                            <div class="info-item__value">
                                {{ \App\Support\SafeDate::format($nok->dob) ?? ($nok->dob ? 'unreadable' : 'N/A') }}
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item__label">Address</div>
                            <div class="info-item__value">{{ $nok->address ?: 'N/A' }}</div>
                        </div>
                        @if ($nok->spouse_first_name || $nok->spouse_surname)
                            <div class="info-item">
                                <div class="info-item__label">Spouse Name</div>
                                <div class="info-item__value">
                                    {{ trim(collect([$nok->spouse_first_name, $nok->spouse_middle_name, $nok->spouse_surname])->filter()->implode(' ')) }}
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div style="font-size:13px; color:#6b7280;">No next of kin information recorded.</div>
                @endif
            </div>

            {{-- ── Row 3b: QoreID vs Provided side-by-side comparison ───────────── --}}
            @if (!empty($qoreidFields))
                <div class="kyc-section">
                    <div class="kyc-section-title">Identity Comparison — QoreID vs Provided Details</div>
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="background:#f9fafb; border-bottom:2px solid #e5e7eb;">
                                    <th
                                        style="padding:10px 12px; text-align:left; font-weight:700; color:#374151; width:18%;">
                                        Field</th>
                                    <th
                                        style="padding:10px 12px; text-align:left; font-weight:700; color:#374151; width:36%;">
                                        QoreID (Government Record)</th>
                                    <th
                                        style="padding:10px 12px; text-align:left; font-weight:700; color:#374151; width:36%;">
                                        Provided by Customer</th>
                                    <th
                                        style="padding:10px 12px; text-align:center; font-weight:700; color:#374151; width:10%;">
                                        Match</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($qoreidFields as $fieldData)
                                    @php
                                        $hasQoreid = !is_null($fieldData['qoreid']) && $fieldData['qoreid'] !== '';
                                        $hasProvided =
                                            !is_null($fieldData['provided']) && $fieldData['provided'] !== '';
                                        $matchStatus = $fieldData['match'];
                                        $rowBg =
                                            $matchStatus === true
                                                ? '#f0fdf4'
                                                : ($matchStatus === false
                                                    ? '#fff7f7'
                                                    : '#fff');
                                    @endphp
                                    <tr style="border-bottom:1px solid #f3f4f6; background:{{ $rowBg }};">
                                        <td style="padding:10px 12px; font-weight:600; color:#6b7280;">
                                            {{ $fieldData['label'] }}</td>
                                        <td style="padding:10px 12px; color:#111827;">
                                            @if ($hasQoreid)
                                                {{ $fieldData['qoreid'] }}
                                            @else
                                                <span style="color:#d1d5db;">—</span>
                                            @endif
                                        </td>
                                        <td style="padding:10px 12px; color:#111827;">
                                            @if ($hasProvided)
                                                {{ $fieldData['provided'] }}
                                            @else
                                                <span style="color:#d1d5db;">—</span>
                                            @endif
                                        </td>
                                        <td style="padding:10px 12px; text-align:center;">
                                            @if ($matchStatus === true)
                                                <span class="badge-match" style="font-size:11px;"><i
                                                        class="fa fa-check"></i></span>
                                            @elseif($matchStatus === false)
                                                <span class="badge-nomatch" style="font-size:11px;"><i
                                                        class="fa fa-times"></i></span>
                                            @else
                                                <span class="badge-pending" style="font-size:11px;">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- ── Row 4: Full borrower info ──────────────────────────────────────── --}}
            <div class="kyc-section">
                <div class="kyc-section-title">Full Information Provided</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-item__label">First Name</div>
                        <div class="info-item__value">{{ $borrower->first_name ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Middle Name</div>
                        <div class="info-item__value">{{ $borrower->middle_name ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Last Name</div>
                        <div class="info-item__value">{{ $borrower->last_name ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Maiden Name</div>
                        <div class="info-item__value">{{ $borrower->maiden_name ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Date of Birth</div>
                        <div class="info-item__value">
                            {{ \App\Support\SafeDate::format($borrower->dob) ?? ($borrower->dob ? 'unreadable' : '—') }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Gender</div>
                        <div class="info-item__value">{{ ucfirst($borrower->gender ?: '—') }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Phone</div>
                        <div class="info-item__value">{{ $borrower->phone ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Email</div>
                        <div class="info-item__value">{{ $borrower->email ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Address</div>
                        <div class="info-item__value">{{ $borrower->address ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">City</div>
                        <div class="info-item__value">{{ $borrower->city ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">State</div>
                        <div class="info-item__value">{{ $borrower->state ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">BVN</div>
                        <div class="info-item__value">
                            @if ($borrower->bvn)
                                <span class="reveal-value"
                                    id="bvn-value">{{ substr($borrower->bvn, 0, 4) . '••••••' }}</span>
                                <a href="#" class="reveal-toggle" data-field="bvn"
                                    data-borrower-id="{{ $borrower->id }}" title="Reveal BVN">
                                    <i class="fa fa-eye"></i>
                                </a>
                            @else
                                —
                            @endif
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">NIN</div>
                        <div class="info-item__value">
                            @if ($borrower->nin)
                                <span class="reveal-value"
                                    id="nin-value">{{ substr($borrower->nin, 0, 4) . '••••••' }}</span>
                                <a href="#" class="reveal-toggle" data-field="nin"
                                    data-borrower-id="{{ $borrower->id }}" title="Reveal NIN">
                                    <i class="fa fa-eye"></i>
                                </a>
                            @else
                                —
                            @endif
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">ID Type</div>
                        <div class="info-item__value">{{ $borrower->id_type ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Working Status</div>
                        <div class="info-item__value">{{ $borrower->working_status ?: '—' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-item__label">Business Name</div>
                        <div class="info-item__value">{{ $borrower->business_name ?: '—' }}</div>
                    </div>
                </div>
            </div>

            {{-- ── Row 5: QoreID verification results ─────────────────────────────── --}}
            <div class="kyc-section">
                <div class="kyc-section-title">QoreID Verification Results</div>
                @if ($identityVerifications->isEmpty())
                    <p style="color:#9ca3af; font-size:13px;">No identity verifications recorded yet.</p>
                @else
                    @foreach ($identityVerifications as $iv)
                        @php
                            $payload = $iv->response_payload ?? [];
                            $idData = $payload['bvn'] ?? ($payload['nin'] ?? ($payload ?? []));
                            $ivType = strtoupper($iv->type ?? '');
                        @endphp
                        <div style="border:1px solid #e5e7eb; border-radius:8px; padding:14px; margin-bottom:14px;">
                            <div
                                style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                <div>
                                    <span style="font-weight:700; font-size:14px;">{{ $ivType }}</span>
                                    <span
                                        style="color:#6b7280; font-size:12px; margin-left:8px;">{{ $iv->id_number }}</span>
                                </div>
                                <div style="display:flex; gap:8px; align-items:center;">
                                    @if ($iv->verified)
                                        <span class="badge-match"><i class="fa fa-check"></i> Verified</span>
                                    @else
                                        <span class="badge-nomatch"><i class="fa fa-times"></i> Not Verified</span>
                                    @endif
                                    <span
                                        class="status-pill {{ $iv->status === 'EXACT_MATCH' || $iv->status === 'MATCH' ? 'status-verified' : 'status-pending' }}"
                                        style="font-size:11px;">
                                        {{ $iv->status ?? 'unknown' }}
                                    </span>
                                </div>
                            </div>

                            @if (!empty($idData))
                                <div class="info-grid">
                                    @foreach ([
            'firstname' => 'First Name',
            'middlename' => 'Middle Name',
            'lastname' => 'Last Name',
            'dateOfBirth' => 'Date of Birth',
            'gender' => 'Gender',
            'phone' => 'Phone',
            'email' => 'Email',
            'residentialAddress' => 'Address',
            'stateOfOrigin' => 'State of Origin',
            'stateOfResidence' => 'State of Residence',
            'nationality' => 'Nationality',
            'maritalStatus' => 'Marital Status',
            'enrollmentBank' => 'Enrollment Bank',
            'accountLevel' => 'Account Level',
        ] as $key => $lbl)
                                        @if (!empty($idData[$key]))
                                            <div class="info-item">
                                                <div class="info-item__label">{{ $lbl }}</div>
                                                <div class="info-item__value">{{ $idData[$key] }}</div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if ($iv->message)
                                <div style="margin-top:8px; font-size:12px; color:#6b7280;">Message: {{ $iv->message }}
                                </div>
                            @endif
                            <div style="margin-top:4px; font-size:11px; color:#9ca3af;">
                                Source: {{ $iv->source ?? 'qoreid' }} &nbsp;|&nbsp;
                                {{ $iv->created_at?->format('d M Y H:i') }}
                            </div>

                            <div style="margin-top:10px;">
                                <a href="/borrowers/identity-verifications/{{ $iv->id }}"
                                    class="btn btn-default btn-xs">
                                    <i class="fa fa-eye"></i> View Full Details
                                </a>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- ── Row 6: Face verification raw detail ────────────────────────────── --}}
            @if ($faceVerification && $faceVerification->rekognition_raw)
                <div class="kyc-section">
                    <div class="kyc-section-title">Face Match — Raw Result</div>
                    <details>
                        <summary style="cursor:pointer; font-size:13px; color:#4b5563;">Show Rekognition Response</summary>
                        <pre
                            style="background:#0f172a; color:#e2e8f0; padding:14px; border-radius:8px; font-size:11px; overflow-x:auto; margin-top:10px;">{{ json_encode(json_decode($faceVerification->rekognition_raw), JSON_PRETTY_PRINT) }}</pre>
                    </details>
                </div>
            @endif

        </section>
    </div>
@endsection

@push('script')
    <script>
        document.querySelectorAll('.reveal-toggle').forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();

                var field = this.dataset.field;
                var borrowerId = this.dataset.borrowerId;
                var valueEl = document.getElementById(field + '-value');
                var icon = this.querySelector('i');
                var revealed = icon.classList.contains('fa-eye-slash');

                if (revealed) {
                    valueEl.textContent = valueEl.dataset.masked;
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                    return;
                }

                if (valueEl.dataset.full) {
                    valueEl.textContent = valueEl.dataset.full;
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                    return;
                }

                valueEl.dataset.masked = valueEl.textContent;

                fetch('/borrowers/kyc-review/reveal-identity', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: JSON.stringify({
                            borrower_id: borrowerId,
                            field: field
                        })
                    })
                    .then(function(res) {
                        return res.json();
                    })
                    .then(function(data) {
                        if (data.value) {
                            valueEl.dataset.full = data.value;
                            valueEl.textContent = data.value;
                            icon.classList.remove('fa-eye');
                            icon.classList.add('fa-eye-slash');
                        }
                    })
                    .catch(function() {
                        alert('Unable to reveal value. Please try again.');
                    });
            });
        });

        (function() {
            var statusSelect = document.getElementById('kyc-status-select');
            var reasonInput = document.getElementById('kyc-rejection-reason');
            var reasonMarker = document.getElementById('kyc-reason-required');
            var statusForm = document.getElementById('form-kyc-status');

            if (!statusSelect || !reasonInput || !statusForm) {
                return;
            }

            function syncReasonRequirement() {
                var rejecting = statusSelect.value === 'rejected';
                reasonInput.required = rejecting;
                if (reasonMarker) {
                    reasonMarker.style.display = rejecting ? 'inline' : 'none';
                }
            }

            statusSelect.addEventListener('change', syncReasonRequirement);
            syncReasonRequirement();

            statusForm.addEventListener('submit', function(e) {
                if (statusSelect.value === 'rejected' && !reasonInput.value.trim()) {
                    e.preventDefault();
                    reasonInput.value = '';
                    reasonInput.focus();
                    alert('Please provide a rejection reason before rejecting this KYC verification.');
                }
            });

            @if ($errors->has('rejection_reasons') || $errors->has('kyc_status'))
                $('#modal-kyc-status').modal('show');
            @endif
        })();

        // Face verification logs: summarised results only (outcome, the three checks, BVN last 4).
        (function() {
            var btn = document.getElementById('btn-verification-logs');
            if (!btn) return;
            var body = document.getElementById('verification-logs-body');

            function el(tag, text, style) {
                var node = document.createElement(tag);
                if (text !== undefined && text !== null) node.textContent = text;
                if (style) node.setAttribute('style', style);
                return node;
            }

            function show(message) {
                body.innerHTML = '';
                body.appendChild(el('p', message, 'color:#6b7280;'));
            }

            function render(data) {
                body.innerHTML = '';
                var cur = data.current || {};
                body.appendChild(el('p',
                    'Live verification: ' + cur.live_verification + '  ·  Account status: ' +
                    String(cur.account_status).replace('_', ' ') + '  ·  KYC status: ' + cur.kyc_status,
                    'font-size:12px; color:#374151; margin-bottom:12px;'));

                if (!data.logs || !data.logs.length) {
                    body.appendChild(el('p', 'No face verification results have been received for this customer yet.', 'color:#6b7280;'));
                    return;
                }

                data.logs.forEach(function(log) {
                    var card = el('div', null, 'border:1px solid #e5e7eb; border-radius:6px; padding:12px; margin-bottom:10px;');
                    var head = el('div', null, 'margin-bottom:8px;');
                    var pill = el('span', log.result, 'font-weight:700; padding:2px 10px; border-radius:10px; color:#fff; background:' + (log.result === 'Passed' ? '#16a34a' : '#dc2626') + ';');
                    head.appendChild(pill);
                    head.appendChild(el('span', '  ' + log.provider + '  ·  ' + (log.received_at || ''), 'color:#6b7280; font-size:12px;'));
                    card.appendChild(head);

                    log.checks.forEach(function(check) {
                        var line = el('div', null, 'font-size:13px; margin:2px 0;');
                        var mark = check.ok === null ? '– ' : (check.ok ? '✓ ' : '✗ ');
                        var colour = check.ok === null ? '#9ca3af' : (check.ok ? '#16a34a' : '#dc2626');
                        line.appendChild(el('span', mark, 'font-weight:700; color:' + colour + ';'));
                        line.appendChild(el('span', check.label + (check.detail ? ' (' + check.detail + ')' : '')));
                        card.appendChild(line);
                    });

                    if (log.reasons && log.reasons.length) {
                        card.appendChild(el('div', 'Why it failed: ' + log.reasons.join('; ') + '.', 'font-size:12px; color:#b91c1c; margin-top:6px;'));
                    }
                    var meta = [];
                    if (log.name_on_bvn) meta.push('Name on BVN: ' + log.name_on_bvn);
                    if (log.bvn_last4) meta.push('BVN: ' + log.bvn_last4);
                    meta.push(log.processed_at ? 'Processed: ' + log.processed_at : 'Not yet processed');
                    card.appendChild(el('div', meta.join('  ·  '), 'font-size:12px; color:#6b7280; margin-top:6px;'));
                    card.appendChild(photosToggle(log));
                    body.appendChild(card);
                });
            }

            // Photos are large, so they load only when "Show photos" is clicked.
            function photoCell(label, src, missing) {
                var cell = el('div', null, 'text-align:center;');
                if (src) {
                    var a = document.createElement('a');
                    a.href = src; a.target = '_blank'; a.rel = 'noopener';
                    var img = document.createElement('img');
                    img.src = src; img.alt = label;
                    img.setAttribute('style', 'width:170px; height:170px; object-fit:cover; border-radius:8px; border:1px solid #e5e7eb;');
                    a.appendChild(img);
                    cell.appendChild(a);
                } else {
                    cell.appendChild(el('div', missing, 'width:170px; height:170px; border:1px dashed #d1d5db; border-radius:8px; display:flex; align-items:center; justify-content:center; color:#9ca3af; font-size:12px; padding:8px;'));
                }
                cell.appendChild(el('div', label, 'font-size:12px; color:#374151; margin-top:4px; font-weight:600;'));
                return cell;
            }

            function photosToggle(log) {
                var wrap = el('div', null, 'margin-top:8px;');
                var link = el('a', 'Show photos', 'font-size:12px; cursor:pointer;');
                var panel = el('div', null, 'display:none; margin-top:8px;');
                var loaded = false;
                link.addEventListener('click', function() {
                    var open = panel.style.display === 'none';
                    panel.style.display = open ? 'block' : 'none';
                    link.textContent = open ? 'Hide photos' : 'Show photos';
                    if (!open || loaded) return;
                    panel.textContent = 'Loading photos…';
                    fetch('/borrowers/kyc-review/verification-logs/' + encodeURIComponent(log.id) + '/photos?borrower_id=' + encodeURIComponent(btn.dataset.borrowerId), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin'
                        })
                        .then(function(r) { return r.json(); })
                        .then(function(d) {
                            panel.textContent = '';
                            if (!d.ok) { panel.textContent = d.message || 'Could not load photos.'; return; }
                            loaded = true;
                            var row = el('div', null, 'display:flex; gap:16px; align-items:center; flex-wrap:wrap;');
                            row.appendChild(photoCell('Captured by ' + log.provider, d.selfie, 'No selfie in this result'));
                            var face = log.checks.filter(function(c) { return /Face matches/.test(c.label); })[0];
                            row.appendChild(el('div', face && face.detail ? face.detail : 'vs', 'font-weight:700; color:' + (face && face.ok ? '#16a34a' : '#6b7280') + ';'));
                            row.appendChild(photoCell('BVN / ID photo', d.bvn_photo, 'No BVN photo on record'));
                            panel.appendChild(row);
                        })
                        .catch(function() { panel.textContent = 'Could not load photos. Please try again.'; });
                });
                wrap.appendChild(link);
                wrap.appendChild(panel);
                return wrap;
            }

            btn.addEventListener('click', function() {
                show('Loading…');
                $('#modal-verification-logs').modal('show');
                fetch('/borrowers/kyc-review/verification-logs?borrower_id=' + encodeURIComponent(btn.dataset.borrowerId), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) { data.ok ? render(data) : show(data.message || 'Could not load the logs.'); })
                    .catch(function() { show('Could not load the logs. Please try again.'); });
            });
        })();
    </script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
    <style>
        .lh-pin { width:26px; height:26px; border-radius:50%; background:#2563eb; color:#fff; font-size:11px; font-weight:700;
            display:flex; align-items:center; justify-content:center; border:2px solid #fff; box-shadow:0 1px 4px rgba(0,0,0,.4); }
        .lh-pin.latest { background:#16a34a; } .lh-pin.flagged { background:#dc2626; }
        .lh-row { padding:9px 12px; border-bottom:1px solid #f3f4f6; cursor:pointer; font-size:12px; display:flex; gap:10px; }
        .lh-row:hover { background:#f9fafb; }
        .lh-row .lh-n { flex:0 0 24px; height:24px; border-radius:50%; background:#2563eb; color:#fff; font-weight:700; text-align:center; line-height:24px; font-size:11px; }
        .lh-row.latest .lh-n { background:#16a34a; } .lh-row.flagged .lh-n { background:#dc2626; }
        .lh-day { padding:5px 12px; background:#f3f4f6; font-size:11px; font-weight:700; color:#374151; }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
    <script>
        (function() {
            var map = null, markers = [], loaded = false;
            var url = @json(url('/borrowers/kyc-review/location-history') . '?borrower_id=' . $borrower->id);

            function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }

            function render(points) {
                if (!points.length) { $('#lh-content').hide(); $('#lh-empty').show(); return; }
                $('#lh-empty').hide(); $('#lh-content').css('display', 'flex');

                map = L.map('lh-map');
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                var latlngs = [], last = points.length - 1;
                points.forEach(function(p, i) {
                    var cls = 'lh-pin' + (i === last ? ' latest' : '') + (p.flagged ? ' flagged' : '');
                    var m = L.marker([p.lat, p.lon], {
                        icon: L.divIcon({ className: '', html: '<div class="' + cls + '">' + (i + 1) + '</div>', iconSize: [26, 26], iconAnchor: [13, 13] }),
                        zIndexOffset: i === last ? 1000 : 0
                    }).addTo(map).bindPopup(
                        '<b>#' + (i + 1) + ' · ' + esc(p.source) + '</b><br>' + esc(p.at) +
                        (p.device_id ? '<br>Device: ' + esc(p.device_id) : '') +
                        (p.ip ? '<br>IP: ' + esc(p.ip) : '') +
                        (p.reference ? '<br>Ref: ' + esc(p.reference) : '') +
                        (p.flagged ? '<br><b style="color:#dc2626">Flagged</b>' : '') +
                        '<br><a target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + p.lat + ',' + p.lon + '">Open in Google Maps</a>'
                    );
                    markers.push(m);
                    latlngs.push([p.lat, p.lon]);
                });
                L.polyline(latlngs, { color: '#2563eb', weight: 2, opacity: .6, dashArray: '5,6' }).addTo(map);
                map.fitBounds(latlngs, { padding: [40, 40], maxZoom: 16 });

                var places = {};
                points.forEach(function(p) { places[p.lat.toFixed(3) + ',' + p.lon.toFixed(3)] = 1; });
                $('#lh-summary').text(points.length + ' recorded point' + (points.length > 1 ? 's' : '') +
                    ' in ~' + Object.keys(places).length + ' distinct place' + (Object.keys(places).length > 1 ? 's' : '') +
                    ' · ' + points[0].at + ' → ' + points[last].at + ' (newest first below)');

                // Newest first in the list, grouped by day.
                var html = '', day = null;
                for (var i = last; i >= 0; i--) {
                    var p = points[i], d = (p.at || '').split(',')[0];
                    if (d !== day) { day = d; html += '<div class="lh-day">' + esc(d) + '</div>'; }
                    html += '<div class="lh-row' + (i === last ? ' latest' : '') + (p.flagged ? ' flagged' : '') + '" data-i="' + i + '">' +
                        '<div class="lh-n">' + (i + 1) + '</div><div><b>' + esc(p.source) + '</b> · ' + esc((p.at || '').split(',')[1] || '') +
                        '<br><span style="color:#6b7280">' + p.lat.toFixed(5) + ', ' + p.lon.toFixed(5) + '</span>' +
                        (p.device_id ? '<br><span style="color:#9ca3af">Device ' + esc(p.device_id) + '</span>' : '') + '</div></div>';
                }
                $('#lh-list').html(html);
            }

            $('#lh-list').on('click', '.lh-row', function() {
                var m = markers[$(this).data('i')];
                map.setView(m.getLatLng(), Math.max(map.getZoom(), 15)); m.openPopup();
            });

            $('#btn-location-history').on('click', function() { $('#modal-location-history').modal('show'); });

            $('#modal-location-history').on('shown.bs.modal', function() {
                if (loaded) { map && map.invalidateSize(); return; }
                loaded = true;
                $('#lh-summary').text('Loading…');
                $.getJSON(url).done(function(r) { render(r.points || []); })
                    .fail(function() { loaded = false; $('#lh-content').hide(); $('#lh-empty').text('Could not load location history.').show(); });
            });
        })();
    </script>
@endpush

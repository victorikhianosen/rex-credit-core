@extends('portal.layouts.app')
@section('title', $label . ' — Application Summary')

@php
    $badge = match ($application->status) {
        'draft' => 'bg-gray-100 text-gray-700', 'pending', 'in_progress' => 'bg-yellow-100 text-yellow-800',
        'update_required' => 'bg-orange-100 text-orange-800', 'approved' => 'bg-green-100 text-green-700',
        'rejected', 'cancelled' => 'bg-red-100 text-red-700', default => 'bg-gray-100 text-gray-700',
    };
    $ready = collect($progress)->every(fn ($s) => $s['complete']);
    $business = \App\Models\BusinessApplication::where('borrower_id', auth()->id())->latest('id')->first();
    $appData = (array) ($application->data ?? []);
    $collateralType = $appData['collateral']['collateral_type'] ?? null;
    $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    // $application->feedback is an append-only, HTML-formatted internal log ("<b>Staff:
    // ...</b><br>Remark: ...<br>Status: ...<hr>") meant for the staff admin view — never
    // show it to the customer as-is. Pull just the most recent "Remark:" line out of it.
    $rejectionText = $application->rejection_reason ?: null;
    if (!$rejectionText && $application->feedback) {
        if (preg_match_all('/Remark:\s*(.*?)\s*(?:<br\s*\/?>|$)/i', $application->feedback, $matches)) {
            $rejectionText = trim(strip_tags(end($matches[1])));
        } else {
            $rejectionText = trim(strip_tags($application->feedback));
        }
    }
    $rejectionReasons = $rejectionText
        ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|;/', $rejectionText))))
        : [];
@endphp

@section('content')
<style>
:root{--navy:#062b70}
.summary-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px}
.summary-meta{background:#f0f4ff;padding:12px 16px;border-radius:8px;color:#8a94a8;font-size:12px;display:flex;gap:28px;flex-wrap:wrap;margin-bottom:24px}
.summary-meta b{color:#263653}
.summary-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px}
.summary-card{border:1px solid #d4dced;border-radius:9px;padding:20px}
.summary-card h3{font-size:14px;font-weight:750;margin:0 0 20px;padding-bottom:16px;border-bottom:1px solid #d4dced}
.summary-row{display:grid;grid-template-columns:1fr 1.2fr;gap:10px;margin:0 0 14px;font-size:14px}
.summary-row span:first-child{color:#999}
.doc-row{display:flex;align-items:center;gap:16px;margin:14px 0;color:#263653}
.doc-thumb{width:52px;height:52px;border-radius:50%;background:#f0f4ff;display:grid;place-items:center;font-size:20px;flex:none;overflow:hidden;border:2px solid #e2e8f5}
.doc-thumb img{width:100%;height:100%;object-fit:cover;border-radius:50%}
.section-checklist{border:1px solid #d4dced;border-radius:9px;padding:20px;margin-bottom:24px}
.section-checklist h3{font-size:14px;font-weight:750;margin:0 0 16px}
.section-row{display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-top:1px solid #f0f4ff}
.section-row:first-of-type{border-top:none}
.check-dot{width:20px;height:20px;border-radius:50%;border:2px solid #d1d9e6;flex:none;display:grid;place-items:center}
.check-dot.done{background:var(--navy);border-color:var(--navy)}
.modal-backdrop{position:fixed;inset:0;background:#17213d80;z-index:50;display:none;align-items:center;justify-content:center;padding:20px}
.modal-backdrop.show{display:flex}
.modal{width:min(100%,455px);background:white;border-radius:12px;padding:44px 24px 24px;text-align:center;position:relative;box-shadow:0 20px 50px #17213d35}
.modal h2{font-size:20px;color:var(--navy);font-weight:750;margin:0 0 14px}
.modal p{color:#6480b2;line-height:1.55;margin:0 0 24px;font-size:14px}
.modal-close{position:absolute;right:14px;top:12px;border:0;background:#edf2ff;color:#8293b5;border-radius:50%;width:30px;height:30px;font-size:20px;cursor:pointer}
.modal-actions{display:flex;gap:12px}
.modal-actions button,.modal-actions a{flex:1;border-radius:8px;padding:11px 20px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;text-align:center}
.btn-primary{background:var(--navy);color:white;border:0}
.btn-light{background:#b3d0ff;color:#092d6b;border:0}
@media(max-width:640px){.summary-grid{grid-template-columns:1fr}.summary-meta{gap:10px;flex-direction:column}.modal-actions{flex-direction:column}.doc-grid{grid-template-columns:1fr!important}}
</style>

{{-- Success Modal --}}
<div class="modal-backdrop {{ session('application_submitted') ? 'show' : '' }}" id="successModal">
    <div class="modal">
        <button class="modal-close" onclick="document.getElementById('successModal').classList.remove('show')">×</button>
        <h2>Your Application has been Submitted Successfully!</h2>
        <p>We've received your {{ strtolower($label) }} request. Our team is reviewing the details and will get back to you within 24–48 hours.</p>
        <div class="modal-actions">
            <a href="{{ route('portal.applications.index') }}" class="btn-light">Close</a>
            <a href="{{ route('portal.applications.show', $application->id) }}" class="btn-primary" onclick="document.getElementById('successModal').classList.remove('show')">View Application</a>
        </div>
    </div>
</div>

<div class="summary-head">
    <div>
        <a href="{{ route('portal.applications.index') }}" style="display:inline-flex;align-items:center;gap:6px;font-size:13px;color:#60799f;margin-bottom:12px;text-decoration:none">
            ‹ Back
        </a>
        <h1 style="font-size:21px;font-weight:750;color:#080808;margin:0 0 4px">Application Summary</h1>
        <p style="font-size:12px;color:#9a9a9a;margin:0">For regulatory compliance, please provide accurate information</p>
    </div>
    <div style="display:flex;gap:10px">
        @if ($application->status === 'rejected')
            <a href="mailto:hello@rexafrica.com" style="border:2px solid #d4dced;border-radius:7px;padding:9px 16px;display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#233b68;background:white;cursor:pointer;text-decoration:none">
                Contact Support
            </a>
        @endif
        <button onclick="window.print()" style="border:2px solid #d4dced;border-radius:7px;padding:9px 16px;display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#233b68;background:white;cursor:pointer">
            ⇩ &nbsp;Export PDF
        </button>
    </div>
</div>

<div class="summary-meta">
    <span>Application ID: <b>{{ $application->id }}</b></span>
    <span>Submitted on: <b>{{ $application->created_at?->format('F j, Y') }}</b></span>
    <span>Status: <b><span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">{{ ucfirst(str_replace('_', ' ', $application->status)) }}</span></b></span>
</div>

@if ($application->status === 'approved')
    @php
        $hasOfferLetter = isset($files['signed_offer_letter']);
        $hasIntroLetter = isset($files['signed_letter_of_introduction']);
    @endphp
    <div x-data="{ open: false, step2: {{ session('open_next_steps') ? 'true' : 'false' }}, step3: false }">
    <div style="margin-bottom:24px;border-radius:9px;background:#eefcf3;border:1px solid #bdf0d2;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:14px">
            <span style="font-size:28px">🎉</span>
            <div>
                <b style="color:#0a3d20;font-size:15px">Congratulations! Your application has been approved.</b>
                <p style="margin:2px 0 0;font-size:13px;color:#2f6b49">Our team is finalizing disbursement. You'll be notified once the funds are released.</p>
            </div>
        </div>
        <button @click="open = true" style="background:var(--navy);color:white;border:0;border-radius:8px;padding:11px 20px;font-size:13px;font-weight:700;cursor:pointer">View Next Step</button>
    </div>

    {{-- Modal 1: approval summary --}}
    <div class="modal-backdrop" :class="{ show: open }" @click.self="open = false">
        <div class="modal" style="text-align:left">
            <button class="modal-close" @click="open = false">×</button>
            <div style="width:56px;height:56px;border-radius:9999px;background:#22c55e;display:grid;place-items:center;margin:0 auto 16px">
                <span style="color:white;font-size:24px">✓</span>
            </div>
            <h2 style="text-align:center">Application Approved!</h2>
            <p style="text-align:center">Here is a summary of your offer</p>
            <div class="summary-row"><span>Application ID:</span><span>#{{ $application->id }}</span></div>
            <div class="summary-row"><span>Status:</span><span style="color:#16a34a;font-weight:600">Approved</span></div>
            <div class="summary-row"><span>Approved Amount:</span><span>₦{{ number_format((float) ($application->approved_amount ?: $application->loan_amount), 2) }}</span></div>
            <div class="summary-row"><span>Tenor:</span><span>{{ $application->approved_tenor ?: $application->tenor }} {{ \Illuminate\Support\Str::plural('month', $application->approved_tenor ?: $application->tenor) }}</span></div>
            <div class="summary-row"><span>Next Step:</span><span>Awaiting disbursement to your Rex wallet</span></div>
            <button class="btn-primary" style="width:100%;margin-top:16px" @click="open = false; step2 = true">See Next Steps</button>
        </div>
    </div>

    {{-- Modal 2: sign & upload offer letter + letter of introduction --}}
    <div class="modal-backdrop" :class="{ show: step2 }" @click.self="step2 = false">
        <div class="modal" style="text-align:left;max-width:520px;max-height:90vh;overflow-y:auto">
            <button class="modal-close" @click="step2 = false">×</button>
            <h2 style="margin-bottom:2px">You're Approved!</h2>
            <p style="margin-bottom:20px">Just One More Step Before Disbursement</p>

            <b style="font-size:13px;color:var(--navy)">Download &amp; Sign Your Offer Letter</b>
            <p style="font-size:12px;color:#6480b2;margin:4px 0 12px">This document outlines the terms of your approved facility, including repayment details, interest, and conditions.</p>

            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;background:#f5f8ff;border-radius:8px;padding:12px 14px;margin-bottom:8px">
                <div style="display:flex;align-items:center;gap:10px">
                    <span>📄</span>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:#263653">Offer Letter</div>
                        <div style="font-size:11px;color:#6480b2">Once signed, upload the completed offer letter below.</div>
                    </div>
                </div>
                <a href="{{ route('portal.applications.offer-letter', $application->id) }}" target="_blank"
                   style="background:var(--navy);color:white;border-radius:6px;padding:8px 14px;font-size:12px;font-weight:700;text-decoration:none;flex:none">Download</a>
            </div>

            <form method="POST" action="{{ route('portal.applications.documents.upload', [$application->id, 'offer_letter']) }}" enctype="multipart/form-data"
                  style="display:flex;align-items:center;justify-content:space-between;gap:12px;background:#f9fbff;border:1px dashed #c7d4ee;border-radius:8px;padding:12px 14px;margin-bottom:20px">
                @csrf
                <div style="display:flex;align-items:center;gap:10px">
                    <span>📝</span>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:#263653">Offer Letter</div>
                        <div style="font-size:11px;color:#6480b2">{{ $hasOfferLetter ? 'Uploaded ✓ — choose a file to replace it.' : 'Click the button to upload the completed offer letter' }}</div>
                    </div>
                </div>
                <label style="background:#b3d0ff;color:#092d6b;border-radius:6px;padding:8px 14px;font-size:12px;font-weight:700;cursor:pointer;flex:none">
                    {{ $hasOfferLetter ? 'Replace' : 'Upload' }}
                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" onchange="this.form.submit()" style="display:none">
                </label>
            </form>

            <b style="font-size:13px;color:var(--navy)">Download Your Letter of Introduction</b>
            <p style="font-size:12px;color:#6480b2;margin:4px 0 12px">This letter is to inform your buyer, project owner, or third party that Rex is financing this transaction.</p>

            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;background:#f5f8ff;border-radius:8px;padding:12px 14px;margin-bottom:8px">
                <div style="display:flex;align-items:center;gap:10px">
                    <span>📄</span>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:#263653">Letter of Introduction</div>
                        <div style="font-size:11px;color:#6480b2">Once signed, upload the signed version for verification below.</div>
                    </div>
                </div>
                <a href="{{ route('portal.applications.letter-of-introduction', $application->id) }}" target="_blank"
                   style="background:var(--navy);color:white;border-radius:6px;padding:8px 14px;font-size:12px;font-weight:700;text-decoration:none;flex:none">Download</a>
            </div>

            <form method="POST" action="{{ route('portal.applications.documents.upload', [$application->id, 'letter_of_introduction']) }}" enctype="multipart/form-data"
                  style="display:flex;align-items:center;justify-content:space-between;gap:12px;background:#f9fbff;border:1px dashed #c7d4ee;border-radius:8px;padding:12px 14px;margin-bottom:24px">
                @csrf
                <div style="display:flex;align-items:center;gap:10px">
                    <span>📝</span>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:#263653">Letter of Introduction</div>
                        <div style="font-size:11px;color:#6480b2">{{ $hasIntroLetter ? 'Uploaded ✓ — choose a file to replace it.' : 'Click the button to upload the signed version for verification below' }}</div>
                    </div>
                </div>
                <label style="background:#b3d0ff;color:#092d6b;border-radius:6px;padding:8px 14px;font-size:12px;font-weight:700;cursor:pointer;flex:none">
                    {{ $hasIntroLetter ? 'Replace' : 'Upload' }}
                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" onchange="this.form.submit()" style="display:none">
                </label>
            </form>

            <div class="modal-actions">
                <button class="btn-light" @click="step2 = false">Cancel</button>
                <button class="btn-primary" @if(!($hasOfferLetter && $hasIntroLetter)) disabled style="opacity:.5;cursor:not-allowed" @endif
                        @click="step2 = false; step3 = true">Submit</button>
            </div>
        </div>
    </div>

    {{-- Modal 3: submission confirmed --}}
    <div class="modal-backdrop" :class="{ show: step3 }" @click.self="step3 = false">
        <div class="modal">
            <button class="modal-close" @click="step3 = false">×</button>
            <h2>Documents Submitted Successfully!</h2>
            <p>We've received your signed Offer Letter and Letter of Introduction. Our team will review the documents shortly. You'll be notified once disbursement is initiated.</p>
            <div class="modal-actions">
                <button class="btn-light" @click="step3 = false">Close</button>
                <button class="btn-primary" @click="step3 = false">Ok</button>
            </div>
        </div>
    </div>
    </div>
@endif

@if ($application->status === 'rejected')
    <div x-data="{ reasons: false }" style="margin-bottom:24px;border-radius:9px;background:#fff4e9;border:1px solid #fcd9b0;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:14px">
            <span style="width:40px;height:40px;border-radius:9999px;background:#fdece0;display:grid;place-items:center;flex:none">
                <span style="color:#dc2626;font-weight:800">!</span>
            </span>
            <div>
                <b style="color:#7c2d12;font-size:15px">Oops! Your application was rejected</b>
                <p style="margin:2px 0 0;font-size:13px;color:#9a3412">We're sorry, your application for {{ strtolower($label) }} was not approved at this time.</p>
            </div>
        </div>
        <button @click="reasons = true" style="background:var(--navy);color:white;border:0;border-radius:8px;padding:11px 20px;font-size:13px;font-weight:700;cursor:pointer">View Reasons</button>

        <div class="modal-backdrop" :class="{ show: reasons }" @click.self="reasons = false">
            <div class="modal" style="text-align:center">
                <button class="modal-close" @click="reasons = false">×</button>
                <div style="width:56px;height:56px;border-radius:9999px;background:#fdece0;display:grid;place-items:center;margin:0 auto 16px">
                    <span style="color:#dc2626;font-size:26px;font-weight:800">!</span>
                </div>
                <h2>Reason for Rejection</h2>
                <p style="font-size:13px;color:#6480b2;margin:0 0 16px">Unfortunately, based on our assessment, your application was rejected due to</p>
                <div style="background:#fff4f4;border-radius:10px;padding:14px 16px;text-align:left;margin-bottom:20px">
                    @forelse ($rejectionReasons as $reason)
                        <div style="display:flex;align-items:flex-start;gap:10px;font-size:14px;color:#263653;padding:6px 0">
                            <span style="color:#dc2626;margin-top:4px">●</span>
                            <span>{{ $reason }}</span>
                        </div>
                    @empty
                        <div style="font-size:14px;color:#263653;padding:6px 0">No reason was provided.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endif

@if ($application->status === 'update_required')
    <div style="margin-bottom:20px;border-radius:9px;background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;font-size:13px;padding:14px 18px">
        We need something more from you{{ $rejectionText ? ': ' . $rejectionText : '.' }} Update the sections below and resubmit.
    </div>
@endif

<div class="summary-grid">
    {{-- Business Details --}}
    <div class="summary-card">
        <h3>Business Details</h3>
        @foreach ([
            'Business Name' => $business?->business_name ?? auth()->user()->first_name . ' ' . auth()->user()->last_name,
            'Business Reg. Number' => $business?->cac_regno ?? '-',
            'Business Type' => $business?->business_type ?? '-',
            'Business Address' => $business?->business_address ?? '-',
            'Tax Identification Number' => $business?->tax_id ?? '-',
        ] as $lbl => $val)
            <div class="summary-row"><span>{{ $lbl }}:</span><span>{{ $val ?: '-' }}</span></div>
        @endforeach
    </div>

    {{-- Loan Details --}}
    <div class="summary-card">
        <h3>Loan Details</h3>
        @foreach ([
            'Requested Amount' => '₦' . number_format((float) $application->loan_amount, 2),
            'Tenor' => $application->tenor . ' ' . \Illuminate\Support\Str::plural('month', $application->tenor),
            'Repayment Bank Account' => collect(array_filter([
                $application->bank_name,
                $application->account_number,
                $application->account_name,
            ]))->implode(' · ') ?: '-',
            'Collateral Type' => $collateralType ?? ucwords(str_replace('_', ' ', $application->loan_type)),
        ] as $lbl => $val)
            <div class="summary-row"><span>{{ $lbl }}:</span><span>{{ $val ?: '-' }}</span></div>
        @endforeach

        @if ($files->isNotEmpty())
            <hr style="border:0;border-top:1px solid #d4dced;margin:16px 0">
            @foreach ($files as $key => $file)
                @if (str_contains(strtolower($key), 'collateral') || str_contains(strtolower($key), 'proof'))
                    @php $fileUrl = route('portal.applications.file', [$application->id, $key]); @endphp
                    <div style="display:flex;align-items:center;gap:10px;font-size:13px;color:#263653">
                        <a href="{{ $fileUrl }}" target="_blank"
                           style="width:36px;height:36px;border-radius:50%;background:#f0f4ff;overflow:hidden;flex:none;display:block;border:2px solid #e2e8f5">
                            <img src="{{ $fileUrl }}" alt="" style="width:100%;height:100%;object-fit:cover" onerror="this.parentElement.innerHTML='📄'">
                        </a>
                        <span style="color:#263653;font-weight:600">{{ ucwords(str_replace('_', ' ', $key)) }}</span>
                    </div>
                @endif
            @endforeach
        @endif
    </div>
</div>


{{-- Uploaded Documents --}}
@if ($files->isNotEmpty())
    <div class="summary-card" style="margin-bottom:24px;max-width:50%">
        <h3>Uploaded Documents</h3>
        <div style="display:flex;flex-direction:column;gap:10px">
        @foreach ($files as $key => $file)
            @php
                $fileUrl = route('portal.applications.file', [$application->id, $key]);
                $ext = strtolower(pathinfo($file->file ?? '', PATHINFO_EXTENSION));
                $isImage = in_array($ext, $imageExts);
                $docLabelMap = [
                    'invoice_upload'              => 'Invoice Upload',
                    'domiciliation_letter_upload' => 'Domiciliation Letter',
                    'signed_gurantee_letter'      => 'Signed Guarantee Letter',
                    'bank_statement'              => 'Bank Statement',
                    'contract_agreement'          => 'Contract Agreement',
                    'board_resolution'            => 'Board Resolution',
                    'proof_of_ownership'          => 'Proof of Ownership',
                ];
                $cleanKey  = preg_replace('/^(pg_|cg_|collateral_|financial_info_)/', '', $key);
                $docLabel  = $docLabelMap[$cleanKey] ?? ucwords(str_replace(['_', '.'], ' ', $cleanKey));
            @endphp
            <a href="{{ $fileUrl }}" target="_blank" style="display:flex;align-items:center;gap:14px;background:#f0f4ff;border-radius:10px;padding:12px 16px;text-decoration:none">
                <div style="width:44px;height:44px;border-radius:50%;background:white;border:2px solid #e2e8f5;overflow:hidden;flex:none;display:grid;place-items:center;font-size:18px">
                    @if($isImage)
                        <img src="{{ $fileUrl }}" alt="{{ $docLabel }}" style="width:100%;height:100%;object-fit:cover;border-radius:50%" onerror="this.parentElement.innerHTML='📄'">
                    @else
                        📄
                    @endif
                </div>
                <span style="font-size:14px;font-weight:600;color:#263653">{{ $docLabel }}</span>
            </a>
        @endforeach
        </div>
    </div>
@endif

@if (!$editable && in_array($application->status, ['pending', 'in_progress'], true))
    <form method="POST" action="{{ route('portal.applications.cancel', $application->id) }}" onsubmit="return confirm('Cancel this application?')">
        @csrf
        <button style="border:1px solid #d4dced;border-radius:8px;padding:10px 20px;font-size:14px;font-weight:600;color:#596987;background:white;cursor:pointer">Cancel Application</button>
    </form>
@endif
@endsection

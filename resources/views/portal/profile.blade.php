@extends('portal.layouts.app')
@section('title', 'Profile & KYC')
@section('main_class', 'profile-page-shell flex-1 min-h-0 p-0')
@section('footer_class', 'hidden')

@php
    $section = $section ?? request('section', 'personal');
    $fieldDone = fn ($tier, $field) => collect($status[$tier]['items'] ?? [])->firstWhere('field', $field)['done'] ?? false;
    $states = ['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','FCT','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
    $docLabels = ['photo' => 'Passport photograph', 'utility_bill' => 'Utility bill', 'proof_of_income' => 'Proof of income', 'employment_letter' => 'Employment letter'];
    $settingsLinks = [
        ['route' => 'portal.profile',           'section' => 'personal',   'icon' => 'user-round',   'title' => 'Personal Details',  'desc' => 'View your personal information'],
        ['route' => 'portal.profile.kin',        'section' => 'kin',        'icon' => 'users',        'title' => 'Next of Kin',       'desc' => 'View your next of kin details'],
        ['route' => 'portal.profile.documents-page', 'section' => 'documents', 'icon' => 'shield-check', 'title' => 'Documents',     'desc' => 'View and upload your KYC documents'],
        ['route' => 'portal.profile.tier3-page', 'section' => 'tier3',     'icon' => 'shield',       'title' => 'Tier 3',            'desc' => 'Request your highest verification tier'],
        ['route' => 'portal.password.change',    'section' => null,         'icon' => 'key-round',    'title' => 'Change Passcode',   'desc' => 'Set a new 6-digit passcode'],
        ['route' => 'portal.transaction-pin.show','section' => null,        'icon' => 'lock-keyhole', 'title' => 'Transaction PIN',   'desc' => 'Set or change your transaction PIN'],
    ];
    if (! $savings) {
        array_unshift($settingsLinks, ['route' => 'portal.profile', 'section' => 'wallet', 'icon' => 'wallet', 'title' => 'Open Wallet', 'desc' => 'Verify your BVN to open a Rex wallet']);
    }
@endphp

@section('content')
<style>
    .profile-page-shell { overflow: hidden; }
    .profile-workspace { height: 100%; min-height: 0; }
    .profile-main-scroll, .profile-settings-scroll { min-height: 0; overflow-y: auto; scrollbar-width: thin; }
    .profile-main-scroll { padding: 34px 56px 56px; }
    .profile-settings-scroll { background: #f1f4ff; padding: 34px 32px; }
    .doc-upload-box{min-height:84px;border-radius:10px;background:#f0f4ff;display:flex;align-items:center;padding:16px 20px;gap:16px;margin-top:10px}
    .doc-upload-icon{width:44px;height:44px;border-radius:10px;background:#d8e5ff;color:#8baef3;display:flex;align-items:center;justify-content:center;font-size:22px;flex:none;cursor:pointer;text-decoration:none}
    .doc-upload-copy{flex:1;min-width:0;color:#64718f}
    .doc-upload-copy b{display:block;color:#3a4f72;font-size:14px;margin-bottom:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .doc-upload-copy small{font-size:12px;color:#8296bd;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block}
    .doc-upload-box .doc-upload-btn{background:white;color:#607195;border-radius:7px;padding:9px 20px;border:0;cursor:pointer;font:inherit;font-size:13px;white-space:nowrap;flex-shrink:0}
    .doc-file-name{font-size:11px;color:#16834a;margin-top:5px}
    @media (max-width: 1023px) {
        .profile-page-shell { overflow: auto; }
        .profile-workspace { height: auto; }
        .profile-main-scroll, .profile-settings-scroll { overflow: visible; }
        .profile-main-scroll { padding: 28px 24px; }
    }
</style>

<div class="profile-workspace grid lg:grid-cols-[minmax(0,1fr)_390px]">
    <section class="profile-main-scroll">

        @if ($section === 'wallet' && ! $savings)
            <div>
                <h1 class="text-[30px] font-bold">Open Your Wallet</h1>
                <p class="text-sm text-[#8b9cb7] mt-1 mb-8">Confirm your BVN against your name and we open a Rex Channels wallet at Tier 1.</p>
                <div class="card max-w-md">
                    <form method="POST" action="{{ route('portal.profile.bvn') }}" class="grid gap-4">
                        @csrf
                        <div>
                            <label class="form-label" for="bvn_input">BVN</label>
                            <input class="form-input" id="bvn_input" name="bvn" maxlength="11" inputmode="numeric" required>
                        </div>
                        <div><button class="btn-primary">Verify and open wallet</button></div>
                    </form>
                </div>
            </div>

        @elseif ($section === 'personal')
            <div>
                @php $detailsLocked = $borrower->dob && $borrower->address; @endphp
                <h1 class="text-[30px] font-bold">Personal Details</h1>
                <p class="text-sm text-[#8b9cb7] mt-1 mb-8">{{ $detailsLocked ? 'Your personal details are on file.' : 'Complete your personal information.' }}</p>

                @if ($detailsLocked)
                    <div class="card">
                        @php
                            $photoDoc = $documents['photo'] ?? null;
                            $photoUrl = $photoDoc ? app(\App\Services\FileUploadService::class)->displayUrl($photoDoc->file_path) : null;
                            $initials = strtoupper(substr($borrower->first_name ?? '', 0, 1) . substr($borrower->last_name ?? '', 0, 1));
                        @endphp
                        <div class="flex items-center gap-4 mb-6">
                            @if ($photoUrl)
                                <img src="{{ $photoUrl }}" alt="Profile photo" class="w-20 h-20 rounded-full object-cover border-2 border-[#dbe3f1] flex-shrink-0">
                            @else
                                <div class="w-20 h-20 rounded-full bg-[#e8edfa] flex items-center justify-center flex-shrink-0 border-2 border-[#dbe3f1]">
                                    <span class="text-2xl font-bold text-[#4a6fa5]">{{ $initials ?: '?' }}</span>
                                </div>
                            @endif
                            <div>
                                <p class="font-bold text-lg text-[#002766]">{{ trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? '')) ?: '—' }}</p>
                                <p class="text-sm text-[#8b9cb7]">{{ $borrower->email ?: '' }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-4 mb-4 bg-blue-50 border border-blue-100 rounded-xl text-sm text-blue-700">
                            <svg class="w-4 h-4 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1C8.676 1 6 3.676 6 7v1H4v15h16V8h-2V7c0-3.324-2.676-6-6-6zm0 2c2.276 0 4 1.724 4 4v1H8V7c0-2.276 1.724-4 4-4zm0 9a2 2 0 1 1 0 4 2 2 0 0 1 0-4z"/></svg>
                            Personal details are locked once saved and cannot be changed.
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <p class="form-label">First name</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $borrower->first_name ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">Last name</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $borrower->last_name ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">Email address</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $borrower->email ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">Phone number</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $borrower->phone ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">Date of birth</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $borrower->dob ? \Illuminate\Support\Carbon::parse($borrower->dob)->format('d/m/Y') : '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">Gender</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ ucfirst((string) $borrower->gender) ?: '—' }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="form-label">Home address</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $borrower->address ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">City</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $borrower->city ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">State</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $borrower->state ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">ID type</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ strtoupper((string) $borrower->id_type) ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="form-label">ID number</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ ($borrower->id_type !== 'bvn' ? $borrower->id_value : null) ?: '—' }}</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="card">
                        <form method="POST" action="{{ route('portal.profile.details') }}" class="grid sm:grid-cols-2 gap-4">
                            @csrf
                            <div>
                                <label class="form-label">Date of birth</label>
                                <input class="form-input" type="date" name="dob" max="{{ \Illuminate\Support\Carbon::now()->subYears(18)->format('Y-m-d') }}" value="{{ old('dob') }}" required>
                            </div>
                            <div>
                                <label class="form-label">Gender</label>
                                <select class="form-input" name="gender" required>
                                    <option value="">Select</option>
                                    @foreach (['male' => 'Male', 'female' => 'Female'] as $v => $l)
                                        <option value="{{ $v }}" @selected(old('gender') === $v)>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="form-label">Home address</label>
                                <input class="form-input" name="address" value="{{ old('address') }}" required>
                            </div>
                            <div>
                                <label class="form-label">City</label>
                                <input class="form-input" name="city" value="{{ old('city') }}" required>
                            </div>
                            <div>
                                <label class="form-label">State</label>
                                <select class="form-input" name="state" required>
                                    <option value="">Select</option>
                                    @foreach ($states as $state)
                                        <option @selected(old('state') === $state)>{{ $state }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">ID type</label>
                                <select class="form-input" name="id_type" required>
                                    <option value="">Select</option>
                                    @foreach (['nin' => 'NIN', 'bvn' => 'BVN', 'drivers_license' => "Driver's licence", 'international_passport' => 'International passport', 'voters_card' => "Voter's card", 'national_id' => 'National ID'] as $v => $l)
                                        <option value="{{ $v }}" @selected(old('id_type') === $v)>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">ID number</label>
                                <input class="form-input" name="id_value" value="{{ old('id_value') }}" required>
                            </div>
                            <div class="sm:col-span-2"><button class="btn-primary">Save details</button></div>
                        </form>
                    </div>
                @endif
            </div>

        @elseif ($section === 'kin')
            @php $kinLocked = $nextOfKin !== null; @endphp
            <div>
                <h1 class="text-[30px] font-bold">Next of Kin</h1>
                <p class="text-sm text-[#8b9cb7] mt-1 mb-8">{{ $kinLocked ? 'Your next of kin details are on file.' : 'Add your next of kin details.' }}</p>

                @if ($kinLocked)
                    {{-- Read-only view once saved --}}
                    <div class="card">
                        <div class="flex items-start gap-3 p-4 mb-4 bg-blue-50 border border-blue-100 rounded-xl text-sm text-blue-700">
                            <svg class="w-4 h-4 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1C8.676 1 6 3.676 6 7v1H4v15h16V8h-2V7c0-3.324-2.676-6-6-6zm0 2c2.276 0 4 1.724 4 4v1H8V7c0-2.276 1.724-4 4-4zm0 9a2 2 0 1 1 0 4 2 2 0 0 1 0-4z"/></svg>
                            Next of kin details are locked once saved and cannot be changed.
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <p class="form-label">First name</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $nextOfKin->first_name }}</p>
                            </div>
                            <div>
                                <p class="form-label">Last name</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $nextOfKin->last_name }}</p>
                            </div>
                            <div>
                                <p class="form-label">Relationship</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $nextOfKin->relationship }}</p>
                            </div>
                            <div>
                                <p class="form-label">Phone</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $nextOfKin->phone }}</p>
                            </div>
                            @if ($nextOfKin->address)
                            <div class="sm:col-span-2">
                                <p class="form-label">Address</p>
                                <p class="form-input bg-gray-50 text-gray-600 cursor-default">{{ $nextOfKin->address }}</p>
                            </div>
                            @endif
                        </div>
                    </div>
                @else
                    {{-- Editable form — only shown when no record exists yet --}}
                    <div class="card">
                        <form method="POST" action="{{ route('portal.profile.next-of-kin') }}" class="grid sm:grid-cols-2 gap-4">
                            @csrf
                            <div>
                                <label class="form-label">First name</label>
                                <input class="form-input" name="first_name" value="{{ old('first_name') }}" required>
                            </div>
                            <div>
                                <label class="form-label">Last name</label>
                                <input class="form-input" name="last_name" value="{{ old('last_name') }}" required>
                            </div>
                            <div>
                                <label class="form-label">Relationship</label>
                                <input class="form-input" name="relationship" value="{{ old('relationship') }}" required>
                            </div>
                            <div>
                                <label class="form-label">Phone</label>
                                <input class="form-input" id="kin_phone" name="phone" value="{{ old('phone') }}" maxlength="11" inputmode="numeric" pattern="\d{11}" title="Enter an 11-digit phone number" required>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="form-label">Address <span class="text-gray-400 font-normal">(optional)</span></label>
                                <input class="form-input" name="address" value="{{ old('address') }}">
                            </div>
                            <div class="sm:col-span-2"><button class="btn-primary">Save next of kin</button></div>
                        </form>
                    </div>
                @endif
            </div>

        @elseif ($section === 'documents')
            <div>
                <h1 class="text-[30px] font-bold">Documents</h1>
                <p class="text-sm text-[#8b9cb7] mt-1 mb-8">A photograph completes Tier 2. The utility bill is needed for Tier 3; income proof and an employment letter help but are optional.</p>
                <form
                    x-data="{
                        uploading: false,
                        error: null,
                        submit() {
                            const inputs = Array.from(this.$refs.form.querySelectorAll('input[type=file]')).filter(i => i.files.length);
                            if (! inputs.length) { this.error = 'Choose at least one document to upload.'; return; }
                            this.uploading = true; this.error = null;
                            const send = (i) => {
                                if (i >= inputs.length) { window.location.reload(); return; }
                                const data = new FormData();
                                data.append('document_type', inputs[i].dataset.type);
                                data.append('file', inputs[i].files[0]);
                                fetch(@js(route('portal.profile.documents')), {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                                    body: data,
                                }).then(async r => {
                                    const body = await r.json().catch(() => ({}));
                                    if (! r.ok) throw new Error(body.message || 'Upload failed.');
                                    send(i + 1);
                                }).catch(e => { this.error = e.message; this.uploading = false; });
                            };
                            send(0);
                        },
                    }"
                >
                    <div class="grid sm:grid-cols-2 gap-4 mb-4" x-ref="form">
                        @foreach ($docLabels as $type => $label)
                            @php
                                $doc = $documents[$type] ?? null;
                                $docUrl = $doc ? app(\App\Services\FileUploadService::class)->displayUrl($doc->file_path) : null;
                                $isImage = $doc && preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $doc->file_path);
                                $locked = $tier >= 3 || $doc?->status === 'verified';
                            @endphp
                            @php $fid = 'doc_' . $type; @endphp
                            <div class="border border-[#e1e6f0] rounded-2xl p-5 bg-white">
                                <div class="flex items-center justify-between mb-1">
                                    <div class="font-semibold text-sm text-[#002766]">{{ $label }}</div>
                                    @if ($doc)
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ ['verified' => 'bg-green-100 text-green-700', 'rejected' => 'bg-red-100 text-red-700'][$doc->status] ?? 'bg-yellow-100 text-yellow-700' }}">{{ ucfirst($doc->status) }}</span>
                                    @endif
                                </div>
                                @if ($doc?->status === 'rejected' && $doc->remarks)
                                    <p class="text-xs text-red-600 mb-1">{{ $doc->remarks }}</p>
                                @endif
                                @if ($locked)
                                    <div class="doc-upload-box" style="background:#f5f7fc;opacity:.7">
                                        @if ($doc)
                                            <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="doc-upload-icon" style="text-decoration:none" title="View document">📄</a>
                                        @else
                                            <div class="doc-upload-icon">📄</div>
                                        @endif
                                        <div class="doc-upload-copy">
                                            <b>{{ $label }}</b>
                                            <small>{{ $doc?->status === 'verified' ? 'Verified — can no longer be replaced.' : 'Locked — Tier 3 reached.' }}</small>
                                        </div>
                                    </div>
                                @else
                                    <div class="doc-upload-box" x-data="{ fileName: null, uploadOk: false }">
                                        @if ($doc)
                                            <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="doc-upload-icon" style="text-decoration:none" title="View document">📄</a>
                                        @else
                                            <div class="doc-upload-icon">📄</div>
                                        @endif
                                        <div class="doc-upload-copy">
                                            <b :class="fileName ? 'text-green-700' : ''" x-text="fileName || @js($label)"></b>
                                            @if ($doc)
                                                <small style="color:#16834a;white-space:nowrap">Document uploaded ✓</small>
                                            @else
                                                <small>JPG, PNG or PDF · max 5 MB</small>
                                            @endif
                                        </div>
                                        <label class="doc-upload-btn">
                                            {{ $doc ? 'Replace' : 'Upload' }}
                                            <input type="file" data-type="{{ $type }}" accept=".jpg,.jpeg,.png,.pdf" class="hidden"
                                                   @change="fileName = $event.target.files[0]?.name ?? null; uploadOk = !!fileName">
                                        </label>
                                    </div>
                                    <div x-show="uploadOk" x-cloak class="doc-file-name">File selected ✓</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <p x-show="error" x-cloak class="text-xs text-red-600 mb-2" x-text="error"></p>
                    @if ($tier < 3)
                        <button type="button" class="btn-primary" @click="submit()" :disabled="uploading" x-text="uploading ? 'Uploading…' : 'Upload documents'"></button>
                    @endif
                </form>
            </div>

        @elseif ($section === 'tier3')
            <div>
                <h1 class="text-[30px] font-bold">Reach Tier 3</h1>
                <p class="text-sm text-[#8b9cb7] mt-1 mb-8">Request your highest verification tier</p>
                <div class="card">
                    @if ($tier >= 3)
                        <p class="text-sm text-green-700">You are at Tier 3.</p>
                    @elseif ($pending)
                        <p class="text-sm text-gray-600">Your request was sent on {{ $pending->created_at->format('j M Y') }} and is with our team. Documents you replace now go back to review.</p>
                    @elseif ($tier < 2)
                        <p class="text-sm text-gray-500">Complete your Tier 2 details above first.</p>
                    @else
                        @if ($decision && $decision->status === 'rejected')
                            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
                                Your last request was not approved{{ $decision->decision_note ? ': ' . $decision->decision_note : '.' }} Fix the document and ask again.
                            </div>
                        @endif
                        <ul class="text-sm mb-5 space-y-2">
                            @foreach ($status[3]['items'] ?? [] as $item)
                                <li class="{{ $item['done'] ? 'text-green-700' : 'text-gray-600' }}">{{ $item['done'] ? '✓' : '○' }} {{ $item['label'] }}{{ $item['required'] ? '' : ' (optional)' }}</li>
                            @endforeach
                        </ul>
                        <form method="POST" action="{{ route('portal.profile.tier3') }}">
                            @csrf
                            <button class="btn-primary" @disabled(! ($status[3]['complete'] ?? false))>Request Tier 3</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

    </section>

    <aside class="profile-settings-scroll">
        <h2 class="text-xl font-bold">Profile Settings</h2>
        <p class="text-xs text-[#71809c] mt-1 mb-6">Manage your account information</p>
        <div class="space-y-3">
            @foreach ($settingsLinks as $link)
                <a href="{{ route($link['route']) }}" class="soft-card w-full p-4 flex items-center gap-3 text-left {{ ($link['section'] ?? null) === $section ? 'ring-2 ring-[#b9c7ff]' : '' }}">
                    <span class="bg-[#f0f3ff] p-3 rounded-lg text-[#062967]"><i data-lucide="{{ $link['icon'] }}" class="w-5 h-5"></i></span>
                    <span class="flex-1">
                        <b class="text-sm block">{{ $link['title'] }}</b>
                        <small class="block text-xs text-slate-400 mt-1">{{ $link['desc'] }}</small>
                    </span>
                    <i data-lucide="chevron-right" class="text-slate-400 w-4 h-4"></i>
                </a>
            @endforeach
        </div>
    </aside>
</div>

@push('scripts')
<script>
(function () {
    var kinPhone = document.getElementById('kin_phone');
    if (!kinPhone) return;
    function sanitize() { var c = kinPhone.value.replace(/\D/g, '').slice(0, 11); if (c !== kinPhone.value) kinPhone.value = c; }
    kinPhone.addEventListener('input', sanitize); sanitize();
    var polls = 0, poller = setInterval(function () { sanitize(); if (++polls > 10) clearInterval(poller); }, 300);
})();
</script>
@endpush
@endsection

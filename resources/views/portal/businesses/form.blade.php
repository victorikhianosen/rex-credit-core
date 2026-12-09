@extends('portal.layouts.base')
@section('title', $business->exists ? 'Edit business' : 'Add a business')

@php
    $states = ['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','FCT','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
    $industries = \App\Services\Portal\BusinessProfileService::INDUSTRIES;
    $v = fn ($f) => old($f, $business->{$f});
    $input = fn ($f, $label, $type = 'text', $extra = '') => compact('f', 'label', 'type', 'extra');
@endphp

@section('body')
@if (session('status') || $errors->any())
    <div class="fixed top-4 right-4 z-50 w-full max-w-sm space-y-3">
        @if (session('status'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show"
                 class="rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm px-4 py-3 shadow-lg flex items-start justify-between gap-3">
                <span>{{ session('status') }}</span>
                <button @click="show = false" class="text-green-700/60 hover:text-green-800">&times;</button>
            </div>
        @endif
        @if ($errors->any())
            <div x-data="{ show: true }" x-show="show"
                 class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 shadow-lg flex items-start justify-between gap-3">
                <div>@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
                <button @click="show = false" class="text-red-700/60 hover:text-red-800">&times;</button>
            </div>
        @endif
    </div>
@endif

<div
    x-data="{
        picking: {{ $business->exists || $v('business_type') ? 'false' : 'true' }},
        type: @js($v('business_type') ?: ''),
        requirements: @js($requirementsByType ?? []),
        step: 1,
        get hasDocsStep() { return ! {{ $business->exists ? 'true' : 'false' }} && ['Not Registered', 'Business Name', 'Cooperative', 'Limited Liability'].includes(this.type); },
        goToStep2() { if (this.$refs.formEl.reportValidity()) { this.step = 2; window.scrollTo(0, 0); } },
    }"
    class="grid lg:grid-cols-2 min-h-screen"
>
    {{-- Left: business banking intro + requirement checklist --}}
    <div class="bg-[#dbe6fb] px-8 py-10 lg:px-12 lg:py-14">
        <a href="{{ route('portal.dashboard') }}" class="inline-flex items-center gap-2 mb-10">
            <img src="{{ asset('site/images/logo-business.svg') }}" alt="Rex Business" style="height:48px;width:auto">
        </a>

        <div class="inline-flex items-center gap-2 text-sm font-semibold text-[#002766] mb-4">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 21V7l8-4 8 4v14M9 21v-6h6v6M4 21h16" /></svg>
            Business Banking
        </div>

        <h1 class="text-3xl font-bold text-[#002766] mb-3" x-text="(type || 'New') + ' Business'"></h1>
        <p class="text-sm text-[#002766]/70 mb-8">Please have the following documents ready before you proceed.</p>

        <div class="bg-white/80 rounded-xl p-5 space-y-5">
            <template x-for="(label, i) in (requirements[type] || [])" :key="i">
                <div class="flex items-start gap-3">
                    <span class="w-7 h-7 rounded-full bg-[#002766] text-white text-xs font-bold flex items-center justify-center shrink-0" x-text="i + 1"></span>
                    <div class="text-sm font-semibold text-[#002766]" x-text="label"></div>
                </div>
            </template>
            <template x-if="! (requirements[type] || []).length">
                <p class="text-sm text-gray-500">Pick a business type to see what's required.</p>
            </template>
        </div>
    </div>

    {{-- Right: form --}}
    <div class="bg-[#f1f5ff] px-6 py-10 lg:px-[12%] lg:py-14 overflow-y-auto two-step-form">
    <a href="{{ $business->exists ? route('portal.businesses.show', $business->id) : route('portal.businesses.index') }}" class="text-sm text-[#5b89e5] hover:underline">← Back</a>

    @if (! $business->exists)
    <div x-show="picking" class="max-w-xl mt-6">
        <h2 class="text-2xl font-bold text-[#002766] mb-1">Select Business Type</h2>
        <p class="text-sm text-gray-500 mb-6">Pick one to see what you'll need to provide.</p>
        <div class="grid gap-3">
            @foreach ($types as $type)
                <a href="{{ route('portal.businesses.create.type', ['type' => \Illuminate\Support\Str::slug($type)]) }}"
                   class="block text-left border rounded-xl p-4 hover:border-[#002766] hover:bg-[#eef2fb] transition">
                    <div class="font-semibold text-[#002766]">{{ $type }}</div>
                    <div class="text-sm text-gray-500 mt-1">
                        {{ implode(', ', ($requirementsByType[$type] ?? []) ?: ['No extra documents required']) }}
                    </div>
                </a>
            @endforeach
        </div>
    </div>
    @endif

    <div x-show="! picking" class="max-w-2xl mt-6">
        <h2 class="text-2xl font-bold text-[#002766] text-center" x-text="step === 2 ? (type + ' Requirements') : (! {{ $business->exists ? 'true' : 'false' }} ? 'Business Details' : {{ \Illuminate\Support\Js::from('Edit ' . $business->business_name) }})"></h2>
        <p class="text-sm text-gray-500 mt-1 text-center" x-text="step === 2 ? 'Provide the documents required for your business type.' : 'Tell us about your business to get started.'"></p>

        <template x-if="hasDocsStep">
            <div class="mt-5">
                <div class="text-sm text-gray-500">Step <span x-text="step"></span> of 2</div>
                <div class="h-1.5 bg-gray-200 rounded-full mt-2 overflow-hidden">
                    <div class="h-full bg-[#a9c9ff] rounded-full transition-all" :style="`width: ${step === 1 ? 50 : 100}%`"></div>
                </div>
                <div class="rounded-lg bg-[#fff3cd] text-sm text-[#7a5b00] px-4 py-3 mt-4">⚠ You cannot complete any transaction without uploading your documents.</div>
            </div>
        </template>
    </div>

    <form
        x-show="! picking"
        x-ref="formEl"
        method="POST"
        action="{{ $business->exists ? route('portal.businesses.update', $business->id) : route('portal.businesses.store') }}"
        enctype="multipart/form-data"
        class="max-w-2xl w-full grid gap-4 mt-6"
        x-data="{
            state: @js($v('state') ?: ''),
            lga: @js($v('lga') ?: ''),
            lgas: [],
            loadLgas() {
                this.lgas = [];
                if (! this.state) { this.lga = ''; return; }
                fetch('/lgas/' + encodeURIComponent(this.state))
                    .then(r => r.json())
                    .then(data => { this.lgas = data; if (! this.lgas.includes(this.lga)) this.lga = ''; });
            },
            directors: [],
            directorModal: false,
            directorEditingIndex: null,
            noticeMessage: '',
            directorForm: { first_name: '', last_name: '', email: '', phone: '', bvn: '', nin: '', shares_held: '', dob: '', gender: 'male', nationality: 'Nigerian', address: '', valid_id_type: '' },
            openDirectorModal(index = null) {
                this.directorEditingIndex = index;
                this.directorForm = index === null
                    ? { first_name: '', last_name: '', email: '', phone: '', bvn: '', nin: '', shares_held: '', dob: '', gender: 'male', nationality: 'Nigerian', address: '', valid_id_type: '' }
                    : { ...this.directors[index] };
                this.$nextTick(() => { this.$refs.directorIdFile.value = ''; });
                this.directorModal = true;
            },
            saveDirector() {
                if (! this.$refs.directorFormEl.reportValidity()) return;
                const file = this.$refs.directorIdFile.files[0];
                if (! file && this.directorEditingIndex === null) {
                    this.noticeMessage = 'Please upload an ID for this director.';
                    return;
                }
                const entry = { ...this.directorForm };
                if (file) {
                    entry._file = file;
                    entry._fileName = file.name;
                } else if (this.directorEditingIndex !== null) {
                    entry._file = this.directors[this.directorEditingIndex]._file;
                    entry._fileName = this.directors[this.directorEditingIndex]._fileName;
                }
                if (this.directorEditingIndex === null) {
                    this.directors.push(entry);
                } else {
                    this.directors[this.directorEditingIndex] = entry;
                }
                this.directorModal = false;
            },
            removeDirector(index) {
                this.directors.splice(index, 1);
            },
            beforeSubmit(e) {
                if (this.type === 'Limited Liability' && this.directors.length < 2) {
                    e.preventDefault();
                    this.noticeMessage = 'Please add at least two directors before submitting.';
                    return;
                }
                this.$refs.directorsContainer.innerHTML = '';
                this.directors.forEach((d, i) => {
                    ['first_name', 'last_name', 'email', 'phone', 'bvn', 'nin', 'shares_held', 'dob', 'gender', 'nationality', 'address', 'valid_id_type'].forEach((field) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `directors[${i}][${field}]`;
                        input.value = d[field] ?? '';
                        this.$refs.directorsContainer.appendChild(input);
                    });
                    if (d._file) {
                        const fileInput = document.createElement('input');
                        fileInput.type = 'file';
                        fileInput.name = `directors[${i}][valid_id_file]`;
                        fileInput.style.display = 'none';
                        const dt = new DataTransfer();
                        dt.items.add(d._file);
                        fileInput.files = dt.files;
                        this.$refs.directorsContainer.appendChild(fileInput);
                    }
                });
            },
        }"
        x-init="loadLgas()"
        @submit="beforeSubmit($event)"
    >
        @csrf
        <div x-ref="directorsContainer" class="hidden"></div>
        <template x-if="! picking && type">
            <div class="sm:col-span-2 rounded-lg bg-[#f5f8ff] border border-[#dbe6fb] p-3 text-sm text-[#002766]">
                <span class="font-semibold" x-text="type"></span> requires:
                <span x-text="(requirements[type] || []).join(', ') || 'No extra documents'"></span>.
                <button type="button" class="text-[#5b89e5] hover:underline ml-1" @click="picking = true">Change type</button>
            </div>
        </template>
        <div class="sm:col-span-2"><label class="form-label">Business Name <span class="text-red-500">*</span></label>
            <input class="form-input" name="business_name" value="{{ $v('business_name') }}" required></div>
        <input type="hidden" name="business_type" x-model="type">

        {{-- Not Registered: exactly the fields in the onboarding spec, in this order, nothing else. --}}
        <template x-if="type === 'Not Registered'">
            <div class="sm:col-span-2 grid gap-4">
                <div class="contents" x-show="step === 1 || ! hasDocsStep">
                <div class="sm:col-span-2"><label class="form-label">Nature Of Business <span class="text-red-500">*</span></label>
                    <input class="form-input" name="nature_of_business" value="{{ $v('nature_of_business') }}" required></div>
                <div class="sm:col-span-2"><label class="form-label">Industry <span class="text-red-500">*</span></label>
                    <select class="form-input" name="industry" required>
                        <option value="">Select</option>
                        @foreach ($industries as $industry)<option @selected($v('industry') === $industry)>{{ $industry }}</option>@endforeach
                    </select></div>
                <div class="sm:col-span-2"><label class="form-label">Business Address <span class="text-red-500">*</span></label>
                    <input class="form-input" name="business_address" value="{{ $v('business_address') }}" required></div>
                <div><label class="form-label">Website <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" name="website" value="{{ $v('website') }}" placeholder="https://"></div>
                <div><label class="form-label">Tax ID <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="text" maxlength="13" name="tax_id" value="{{ $v('tax_id') }}" @input="$el.value = $el.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 13)"></div>
                <div><label class="form-label">Years In Business <span class="text-red-500">*</span></label>
                    <input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_in_business" value="{{ $v('years_in_business') }}" required></div>
                <div><label class="form-label">Business Phone <span class="text-red-500">*</span></label>
                    <input class="form-input" name="business_phone" value="{{ $v('business_phone') }}" maxlength="11" inputmode="numeric" pattern="\d{11}" title="Enter an 11-digit phone number" @input="$el.value = $el.value.replace(/\D/g, '').slice(0, 11)" required></div>
                <div><label class="form-label">City <span class="text-red-500">*</span></label>
                    <input class="form-input" name="city" value="{{ $v('city') }}" required></div>
                <div><label class="form-label">State <span class="text-red-500">*</span></label>
                    <select class="form-input" name="state" x-model="state" @change="loadLgas()" required>
                        <option value="">Select</option>
                        @foreach ($states as $state)<option>{{ $state }}</option>@endforeach
                    </select></div>
                <div><label class="form-label">LGA <span class="text-red-500">*</span></label>
                    <select class="form-input" name="lga" x-model="lga" required>
                        <option value="">Select</option>
                        <template x-for="l in lgas" :key="l"><option x-text="l" :value="l"></option></template>
                    </select></div>
                <div><label class="form-label">Years At Office Location <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_at_office_location" value="{{ $v('years_at_office_location') }}"></div>
                </div>

                <template x-if="! {{ $business->exists ? 'true' : 'false' }}">
                    <div class="contents" x-show="step === 2">
                    <div class="sm:col-span-2 grid gap-4 border-t pt-4 mt-2">
                        <div class="sm:col-span-2 font-semibold text-[#002766]">Documents</div>
                        <div><label class="form-label">Utility Bill <span class="text-red-500">*</span> <span class="text-gray-400 font-normal">(not more than 3 months old)</span></label>
                            <input class="form-input" type="file" name="utility_bill" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Valid ID Of Business Owner <span class="text-red-500">*</span> <span class="text-gray-400 font-normal">(voter's card, passport, national ID or driver's license)</span></label>
                            <input class="form-input" type="file" name="valid_id" accept=".jpg,.jpeg,.png,.pdf"></div>
                    </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- Business Name: exactly the fields in its onboarding spec, in this order, nothing else. --}}
        <template x-if="type === 'Business Name'">
            <div class="sm:col-span-2 grid gap-4">
                <div class="contents" x-show="step === 1 || ! hasDocsStep">
                <div class="sm:col-span-2"><label class="form-label">Nature Of Business <span class="text-red-500">*</span></label>
                    <input class="form-input" name="nature_of_business" value="{{ $v('nature_of_business') }}" required></div>
                <div class="sm:col-span-2"><label class="form-label">Industry <span class="text-red-500">*</span></label>
                    <select class="form-input" name="industry" required>
                        <option value="">Select</option>
                        @foreach ($industries as $industry)<option @selected($v('industry') === $industry)>{{ $industry }}</option>@endforeach
                    </select></div>
                <div class="sm:col-span-2"><label class="form-label">Business Address <span class="text-red-500">*</span></label>
                    <input class="form-input" name="business_address" value="{{ $v('business_address') }}" required></div>
                <div><label class="form-label">Website <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" name="website" value="{{ $v('website') }}" placeholder="https://"></div>
                <div><label class="form-label">Tax ID <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="text" maxlength="13" name="tax_id" value="{{ $v('tax_id') }}" @input="$el.value = $el.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 13)"></div>
                <div><label class="form-label">Years In Business <span class="text-red-500">*</span></label>
                    <input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_in_business" value="{{ $v('years_in_business') }}" required></div>
                <div><label class="form-label">Business Phone <span class="text-red-500">*</span> <span class="text-gray-400 font-normal">(must start with 0)</span></label>
                    <input class="form-input" name="business_phone" value="{{ $v('business_phone') }}" maxlength="11" inputmode="numeric" pattern="0\d{10}" title="Must start with 0, e.g. 08012345678" @input="$el.value = $el.value.replace(/\D/g, '').slice(0, 11)" required></div>
                <div><label class="form-label">City <span class="text-red-500">*</span></label>
                    <input class="form-input" name="city" value="{{ $v('city') }}" required></div>
                <div><label class="form-label">State <span class="text-red-500">*</span></label>
                    <select class="form-input" name="state" x-model="state" @change="loadLgas()" required>
                        <option value="">Select</option>
                        @foreach ($states as $state)<option>{{ $state }}</option>@endforeach
                    </select></div>
                <div><label class="form-label">LGA <span class="text-red-500">*</span></label>
                    <select class="form-input" name="lga" x-model="lga" required>
                        <option value="">Select</option>
                        <template x-for="l in lgas" :key="l"><option x-text="l" :value="l"></option></template>
                    </select></div>
                <div><label class="form-label">Years At Office Location <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_at_office_location" value="{{ $v('years_at_office_location') }}"></div>

                <div class="sm:col-span-2 font-semibold text-[#002766] border-t pt-4 mt-2">Business Name Registration Details</div>
                <div><label class="form-label">CAC Registration Number <span class="text-red-500">*</span></label>
                    <input class="form-input" name="cac_regno" value="{{ $v('cac_regno') }}" inputmode="numeric" pattern="\d{8}" maxlength="8" title="Enter an 8-digit number" required></div>
                <div><label class="form-label">Date Of Incorporation <span class="text-red-500">*</span></label>
                    <input class="form-input" type="date" name="date_of_incorporation" value="{{ old('date_of_incorporation', $business->date_of_incorporation?->format('Y-m-d')) }}" required></div>
                </div>

                <template x-if="! {{ $business->exists ? 'true' : 'false' }}">
                    <div class="contents" x-show="step === 2">
                    <div class="sm:col-span-2 grid gap-4">
                        <div><label class="form-label">Upload CAC Certificate <span class="text-red-500">*</span></label>
                            <input class="form-input" type="file" name="cac_certificate" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Upload Business Name Application <span class="text-red-500">*</span></label>
                            <input class="form-input" type="file" name="business_name_application" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Upload Utility Bill <span class="text-red-500">*</span> <span class="text-gray-400 font-normal">(not more than 3 months old)</span></label>
                            <input class="form-input" type="file" name="utility_bill" accept=".jpg,.jpeg,.png,.pdf"></div>
                    </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- Cooperative: exactly the fields in its onboarding spec, in this order, nothing else. --}}
        <template x-if="type === 'Cooperative'">
            <div class="sm:col-span-2 grid gap-4">
                <div class="contents" x-show="step === 1 || ! hasDocsStep">
                <div class="sm:col-span-2"><label class="form-label">Nature Of Business <span class="text-red-500">*</span></label>
                    <input class="form-input" name="nature_of_business" value="{{ $v('nature_of_business') }}" required></div>
                <div class="sm:col-span-2"><label class="form-label">Industry <span class="text-red-500">*</span></label>
                    <select class="form-input" name="industry" required>
                        <option value="">Select</option>
                        @foreach ($industries as $industry)<option @selected($v('industry') === $industry)>{{ $industry }}</option>@endforeach
                    </select></div>
                <div class="sm:col-span-2"><label class="form-label">Business Address <span class="text-red-500">*</span></label>
                    <input class="form-input" name="business_address" value="{{ $v('business_address') }}" required></div>
                <div><label class="form-label">Website <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" name="website" value="{{ $v('website') }}" placeholder="https://"></div>
                <div><label class="form-label">Tax ID <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="text" maxlength="13" name="tax_id" value="{{ $v('tax_id') }}" @input="$el.value = $el.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 13)"></div>
                <div><label class="form-label">Years In Business <span class="text-red-500">*</span></label>
                    <input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_in_business" value="{{ $v('years_in_business') }}" required></div>
                <div><label class="form-label">Business Phone <span class="text-red-500">*</span> <span class="text-gray-400 font-normal">(must start with 0)</span></label>
                    <input class="form-input" name="business_phone" value="{{ $v('business_phone') }}" maxlength="11" inputmode="numeric" pattern="0\d{10}" title="Must start with 0, e.g. 08012345678" @input="$el.value = $el.value.replace(/\D/g, '').slice(0, 11)" required></div>
                <div><label class="form-label">City <span class="text-red-500">*</span></label>
                    <input class="form-input" name="city" value="{{ $v('city') }}" required></div>
                <div><label class="form-label">State <span class="text-red-500">*</span></label>
                    <select class="form-input" name="state" x-model="state" @change="loadLgas()" required>
                        <option value="">Select</option>
                        @foreach ($states as $state)<option>{{ $state }}</option>@endforeach
                    </select></div>
                <div><label class="form-label">LGA <span class="text-red-500">*</span></label>
                    <select class="form-input" name="lga" x-model="lga" required>
                        <option value="">Select</option>
                        <template x-for="l in lgas" :key="l"><option x-text="l" :value="l"></option></template>
                    </select></div>
                <div><label class="form-label">Years At Office Location <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_at_office_location" value="{{ $v('years_at_office_location') }}"></div>

                <div class="sm:col-span-2 font-semibold text-[#002766] border-t pt-4 mt-2">Cooperative Registration Details</div>
                <div><label class="form-label">CAC Registration Number <span class="text-red-500">*</span></label>
                    <input class="form-input" name="cac_regno" value="{{ $v('cac_regno') }}" inputmode="numeric" pattern="\d{8}" maxlength="8" title="Enter an 8-digit number" required></div>
                <div><label class="form-label">Date Of Incorporation <span class="text-red-500">*</span></label>
                    <input class="form-input" type="date" name="date_of_incorporation" value="{{ old('date_of_incorporation', $business->date_of_incorporation?->format('Y-m-d')) }}" required></div>
                </div>

                <template x-if="! {{ $business->exists ? 'true' : 'false' }}">
                    <div class="contents" x-show="step === 2">
                    <div class="sm:col-span-2 grid gap-4">
                        <div class="flex items-end justify-start">
                            <a href="{{ asset('assets/sample_board_resolution_letter.pdf') }}" target="_blank" rel="noopener" class="btn-primary inline-block text-center">Download Sample Board Resolution</a></div>
                        <div><label class="form-label">Upload CAC Certificate <span class="text-red-500">*</span></label>
                            <input class="form-input" type="file" name="cac_certificate" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Upload Utility Bill <span class="text-gray-400 font-normal">(optional, not more than 3 months old)</span></label>
                            <input class="form-input" type="file" name="utility_bill" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Upload Board Resolution <span class="text-red-500">*</span></label>
                            <input class="form-input" type="file" name="board_resolution" accept=".jpg,.jpeg,.png,.pdf"></div>
                    </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- Limited Liability: exactly the fields in its onboarding spec, in this order, nothing else. --}}
        <template x-if="type === 'Limited Liability'">
            <div class="sm:col-span-2 grid gap-4">
                <div class="contents" x-show="step === 1 || ! hasDocsStep">
                <div class="sm:col-span-2"><label class="form-label">Nature Of Business <span class="text-red-500">*</span></label>
                    <input class="form-input" name="nature_of_business" value="{{ $v('nature_of_business') }}" required></div>
                <div class="sm:col-span-2"><label class="form-label">Industry <span class="text-red-500">*</span></label>
                    <select class="form-input" name="industry" required>
                        <option value="">Select</option>
                        @foreach ($industries as $industry)<option @selected($v('industry') === $industry)>{{ $industry }}</option>@endforeach
                    </select></div>
                <div class="sm:col-span-2"><label class="form-label">Business Address <span class="text-red-500">*</span></label>
                    <input class="form-input" name="business_address" value="{{ $v('business_address') }}" required></div>
                <div><label class="form-label">Website <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" name="website" value="{{ $v('website') }}" placeholder="https://"></div>
                <div><label class="form-label">Tax ID <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="text" maxlength="13" name="tax_id" value="{{ $v('tax_id') }}" @input="$el.value = $el.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 13)"></div>
                <div><label class="form-label">Years In Business <span class="text-red-500">*</span></label>
                    <input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_in_business" value="{{ $v('years_in_business') }}" required></div>
                <div><label class="form-label">Business Phone <span class="text-red-500">*</span> <span class="text-gray-400 font-normal">(must start with 0)</span></label>
                    <input class="form-input" name="business_phone" value="{{ $v('business_phone') }}" maxlength="11" inputmode="numeric" pattern="0\d{10}" title="Must start with 0, e.g. 08012345678" @input="$el.value = $el.value.replace(/\D/g, '').slice(0, 11)" required></div>
                <div><label class="form-label">City <span class="text-red-500">*</span></label>
                    <input class="form-input" name="city" value="{{ $v('city') }}" required></div>
                <div><label class="form-label">State <span class="text-red-500">*</span></label>
                    <select class="form-input" name="state" x-model="state" @change="loadLgas()" required>
                        <option value="">Select</option>
                        @foreach ($states as $state)<option>{{ $state }}</option>@endforeach
                    </select></div>
                <div><label class="form-label">LGA <span class="text-red-500">*</span></label>
                    <select class="form-input" name="lga" x-model="lga" required>
                        <option value="">Select</option>
                        <template x-for="l in lgas" :key="l"><option x-text="l" :value="l"></option></template>
                    </select></div>
                <div><label class="form-label">Years At Office Location <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_at_office_location" value="{{ $v('years_at_office_location') }}"></div>

                <div class="sm:col-span-2 font-semibold text-[#002766] border-t pt-4 mt-2">Company Registration Details</div>
                <div><label class="form-label">CAC Registration Number <span class="text-red-500">*</span></label>
                    <input class="form-input" name="cac_regno" value="{{ $v('cac_regno') }}" inputmode="numeric" pattern="\d{8}" maxlength="8" title="Enter an 8-digit number" required></div>
                <div><label class="form-label">Date Of Incorporation <span class="text-red-500">*</span></label>
                    <input class="form-input" type="date" name="date_of_incorporation" value="{{ old('date_of_incorporation', $business->date_of_incorporation?->format('Y-m-d')) }}" required></div>

                <template x-if="! {{ $business->exists ? 'true' : 'false' }}">
                    <div class="sm:col-span-2">
                        <div class="flex items-center justify-between border-t pt-4 mt-2">
                            <h3 class="font-semibold text-[#002766]">Business Directors <span class="text-red-500">*</span> <span class="text-gray-400 font-normal text-sm">(minimum of two)</span></h3>
                            <button type="button" class="btn-primary text-sm" @click="openDirectorModal()" x-text="directors.length > 0 ? 'Add Another Director' : 'Add Business Director'"></button>
                        </div>
                        <template x-if="directors.length === 0">
                            <p class="text-sm text-gray-500 mt-2">No directors added yet. At least two are required.</p>
                        </template>
                        <template x-for="(d, i) in directors" :key="i">
                            <div class="flex items-center justify-between text-sm py-2 border-t gap-2">
                                <span class="font-bold" x-text="d.first_name + ' ' + d.last_name + ' · ' + d.email"></span>
                                <span class="flex items-center gap-3 shrink-0">
                                    <span class="text-gray-500" x-text="d.shares_held + '% shares'"></span>
                                    <button type="button" class="text-xs font-bold text-[#002766] underline" @click="openDirectorModal(i)">Edit</button>
                                    <button type="button" class="text-xs font-bold text-red-600 underline" @click="removeDirector(i)">Remove</button>
                                </span>
                            </div>
                        </template>
                    </div>
                </template>
                </div>

                <template x-if="! {{ $business->exists ? 'true' : 'false' }}">
                    <div class="contents" x-show="step === 2">
                    <div class="sm:col-span-2 grid gap-4 border-t pt-4 mt-2">
                        <div class="sm:col-span-2 font-semibold text-[#002766]">Company Document Uploads</div>
                        <div class="flex items-end justify-start">
                            <a href="{{ asset('assets/sample_board_resolution_letter.pdf') }}" target="_blank" rel="noopener" class="btn-primary inline-block text-center">Download Sample Board Resolution</a></div>
                        <div><label class="form-label">Upload CAC Certificate <span class="text-red-500">*</span></label>
                            <input class="form-input" type="file" name="cac_certificate" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Upload Form CO2 Or Status Report <span class="text-red-500">*</span></label>
                            <input class="form-input" type="file" name="form_c02" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Upload Form CO7 Or MEMART <span class="text-red-500">*</span></label>
                            <input class="form-input" type="file" name="form_c07" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Upload Utility Bill <span class="text-red-500">*</span> <span class="text-gray-400 font-normal">(not more than 3 months old)</span></label>
                            <input class="form-input" type="file" name="utility_bill" accept=".jpg,.jpeg,.png,.pdf"></div>
                        <div><label class="form-label">Upload Board Resolution <span class="text-red-500">*</span></label>
                            <input class="form-input" type="file" name="board_resolution" accept=".jpg,.jpeg,.png,.pdf"></div>
                    </div>
                    </div>
                </template>

                <template x-teleport="body">
                    <div x-show="directorModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="directorModal = false">
                        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                            <div class="flex items-start justify-between p-6 border-b">
                                <div>
                                    <h2 class="text-xl font-bold text-[#002766]" x-text="directorEditingIndex === null ? 'Add Business Director' : 'Edit Business Director'"></h2>
                                    <p class="text-sm text-gray-500 mt-1">For regulatory compliance, please provide accurate information about all current directors.</p>
                                </div>
                                <button type="button" class="text-gray-400 hover:text-gray-600 text-xl leading-none" @click="directorModal = false">&times;</button>
                            </div>

                            <form x-ref="directorFormEl" @submit.prevent="saveDirector()" class="grid sm:grid-cols-2 gap-4 p-6">
                                <div><label class="form-label">First Name <span class="text-red-500">*</span></label><input class="form-input" x-model="directorForm.first_name" placeholder="Enter First Name" required></div>
                                <div><label class="form-label">Last Name <span class="text-red-500">*</span></label><input class="form-input" x-model="directorForm.last_name" placeholder="Enter Last Name" required></div>
                                <div><label class="form-label">Email Address <span class="text-red-500">*</span></label><input class="form-input" type="email" x-model="directorForm.email" placeholder="Business@example.com" required></div>
                                <div><label class="form-label">Phone Number <span class="text-red-500">*</span></label><input class="form-input" x-model="directorForm.phone" @input="directorForm.phone = directorForm.phone.replace(/\D/g, '').slice(0, 11)" maxlength="11" inputmode="numeric" pattern="\d{11}" placeholder="Enter Phone Number" required></div>
                                <div><label class="form-label">Bank Verification Number <span class="text-red-500">*</span></label><input class="form-input" x-model="directorForm.bvn" @input="directorForm.bvn = directorForm.bvn.replace(/\D/g, '').slice(0, 11)" maxlength="11" inputmode="numeric" pattern="\d{11}" placeholder="Enter your BVN" required></div>
                                <div><label class="form-label">% Shares Owned <span class="text-red-500">*</span></label><input class="form-input" type="number" step="any" min="1" max="100" x-model="directorForm.shares_held" placeholder="1-100" required></div>
                                <div class="sm:col-span-2"><label class="form-label">NIN Number <span class="text-red-500">*</span></label><input class="form-input" x-model="directorForm.nin" @input="directorForm.nin = directorForm.nin.replace(/\D/g, '').slice(0, 11)" maxlength="11" inputmode="numeric" pattern="\d{11}" placeholder="Enter your NIN" required></div>
                                <div><label class="form-label">Date of Birth <span class="text-red-500">*</span></label><input class="form-input" type="date" x-model="directorForm.dob" max="{{ \Illuminate\Support\Carbon::now()->subYears(18)->format('Y-m-d') }}" required></div>
                                <div><label class="form-label">Gender <span class="text-red-500">*</span></label>
                                    <select class="form-input" x-model="directorForm.gender" required><option value="male">Male</option><option value="female">Female</option></select></div>
                                <div><label class="form-label">Nationality <span class="text-red-500">*</span></label><input class="form-input" x-model="directorForm.nationality" required></div>
                                <div><label class="form-label">Home Address <span class="text-red-500">*</span></label><input class="form-input" x-model="directorForm.address" maxlength="150" required></div>
                                <div><label class="form-label">ID Card Type <span class="text-gray-400 font-normal">(optional)</span></label>
                                    <select class="form-input" x-model="directorForm.valid_id_type">
                                        <option value="">Select</option>
                                        @foreach (['national_id' => 'National ID', 'international_passport' => 'International passport', 'drivers_license' => "Driver's licence", 'voters_card' => "Voter's card"] as $idTypeValue => $idTypeLabel)<option value="{{ $idTypeValue }}">{{ $idTypeLabel }}</option>@endforeach
                                    </select></div>
                                <div><label class="form-label">Upload ID <span class="text-red-500">*</span> <span class="text-gray-400 font-normal" x-show="directorEditingIndex !== null" x-cloak>(leave blank to keep the current file)</span></label>
                                    <input class="text-sm w-full" type="file" x-ref="directorIdFile" accept=".jpg,.jpeg,.png,.pdf"></div>

                                <div class="sm:col-span-2 flex items-center justify-end gap-3 border-t pt-4 mt-2">
                                    <button type="button" class="btn-ghost" @click="directorModal = false">Cancel</button>
                                    <button type="submit" class="btn-primary">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </template>

                <template x-teleport="body">
                    <div x-show="noticeMessage" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4">
                        <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-6 text-center">
                            <p class="text-sm text-gray-700" x-text="noticeMessage"></p>
                            <button type="button" class="btn-primary mt-4" @click="noticeMessage = ''">OK</button>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- Every other business type keeps the original generic field set. --}}
        <template x-if="type !== 'Not Registered' && type !== 'Business Name' && type !== 'Cooperative' && type !== 'Limited Liability'">
            <div class="sm:col-span-2 grid gap-4">
                <div><label class="form-label">Industry <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" name="industry" value="{{ $v('industry') }}"></div>
                <div class="sm:col-span-2"><label class="form-label">What the business does <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" name="nature_of_business" value="{{ $v('nature_of_business') }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Business address <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" name="business_address" value="{{ $v('business_address') }}"></div>
                <div><label class="form-label">City <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" name="city" value="{{ $v('city') }}"></div>
                <div><label class="form-label">State <span class="text-gray-400 font-normal">(optional)</span></label>
                    <select class="form-input" name="state" x-model="state" @change="loadLgas()">
                        <option value="">Select</option>
                        @foreach ($states as $state)<option>{{ $state }}</option>@endforeach
                    </select></div>
                <div><label class="form-label">LGA <span class="text-gray-400 font-normal">(optional)</span></label>
                    <select class="form-input" name="lga" x-model="lga">
                        <option value="">Select</option>
                        <template x-for="l in lgas" :key="l"><option x-text="l" :value="l"></option></template>
                    </select></div>
                <div><label class="form-label">Business phone <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" name="business_phone" value="{{ $v('business_phone') }}" maxlength="11" inputmode="numeric" pattern="\d{11}" title="Enter an 11-digit phone number" @input="$el.value = $el.value.replace(/\D/g, '').slice(0, 11)"></div>
                <div><label class="form-label">CAC registration number <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" name="cac_regno" value="{{ $v('cac_regno') }}" inputmode="numeric" pattern="\d{8}" maxlength="8" title="Enter an 8-digit number"></div>
                <div><label class="form-label">Date of incorporation <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input class="form-input" type="date" name="date_of_incorporation" value="{{ old('date_of_incorporation', $business->date_of_incorporation?->format('Y-m-d')) }}"></div>
                <div><label class="form-label">Years in business <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_in_business" value="{{ $v('years_in_business') }}"></div>
                <div><label class="form-label">Years at this address <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" type="number" min="0" max="100" step="1" inputmode="numeric" name="years_at_office_location" value="{{ $v('years_at_office_location') }}"></div>
                <div><label class="form-label">Tax ID <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" type="text" maxlength="13" name="tax_id" value="{{ $v('tax_id') }}" @input="$el.value = $el.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 13)"></div>
                <div><label class="form-label">Website <span class="text-gray-400 font-normal">(optional)</span></label><input class="form-input" name="website" value="{{ $v('website') }}" placeholder="https://"></div>
            </div>
        </template>

    <div class="sm:col-span-2" x-show="step === 1 && hasDocsStep">
        <button type="button" class="btn-primary w-full" @click="goToStep2()">Save &amp; Proceed</button>
    </div>
    <div class="sm:col-span-2" x-show="step === 2 || ! hasDocsStep">
        <button class="btn-primary w-full">{{ $business->exists ? 'Save changes' : 'Save & Proceed' }}</button>
    </div>
    </form>
    </div>
</div>

<style>
    .two-step-form .form-input { min-height: 49px; border-radius: 11px; border-color: #e1e5ed; padding: 12px; }
    .two-step-form .form-label { font-weight: 400; font-size: 15px; color: #102f58; }
    .two-step-form .btn-primary { padding: 16px; border-radius: 10px; }
</style>
@endsection

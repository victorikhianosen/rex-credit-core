@extends('portal.layouts.app')
@section('title', $section['label'])
@section('main_class', 'flex-1 min-h-0 overflow-hidden')

@php
    $stepNum = $currentStep ?? 2;
    $totalSteps = count($progress) + 1;
    $stepPct = round($stepNum * 100 / $totalSteps);
    $stepWords = ['one','two','three','four','five','six','seven','eight','nine','ten'];
    $stepWord = fn(int $n) => $stepWords[$n - 1] ?? (string)$n;
    $loanTypeSlug = $loanType ?? $application->loan_type;
    $old = fn (string $key, $default = null) => $errors->any() ? old($key, $default) : $default;
    $fields = $section['groups']['_'] ?? [];
    $collateralTypes = ['Vehicle (Minimum year model 2008)','Real Estate (C of O, Lagos Only)','Cash Deposit (Rex Bank / RexCredit Only)','Settlement Account'];
    $preUploadedIds = collect($fields)
        ->where('type', 'file')
        ->filter(fn ($f) => $files->has($fileKey($f['key'])))
        ->pluck('key')
        ->map(fn ($k) => $section['key'] . '_' . $k)
        ->values()->toArray();
    $requiredFileCount = collect($fields)->where('type', 'file')->where('required', true)->count();
@endphp

@section('content')
<style>
:root{--navy:#062b70;--blue:#a9c9ff;--pale:#eff4ff;--panel:#f1f5ff;--text:#17294c;--muted:#71809b;--border:#d5def1}
.workspace{display:grid;grid-template-columns:minmax(600px,1fr) 465px;height:100%;min-height:0;overflow:hidden}
.main-panel{padding:60px 40px 55px;display:flex;justify-content:center;background:white;height:100%;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-gutter:stable}
.form-wrap{width:min(100%,575px)}
.right-panel{background:#f1f5ff;padding:148px 32px 40px;height:100%;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-gutter:stable;position:relative}
.page-title{font-size:21px;line-height:1.25;font-weight:750;color:#080808;margin:0 0 7px}
.sub-title{font-size:12px;color:#9a9a9a;margin:0 0 20px}
.step-label{color:#5978ad;font-size:14px;margin-bottom:8px}
.cf-progress{height:6px;background:#eee;border-radius:10px;overflow:hidden;margin-bottom:28px}
.cf-progress>span{height:100%;display:block;background:#a9c9ff;border-radius:10px;transition:width .25s}
.section-title{font-size:18px;font-weight:750;margin:0 0 27px;color:#080808}
.field{margin-bottom:26px}
.field label{display:block;font-size:14px;color:#101010;margin-bottom:7px}
.req{color:#e11d48}
.control{height:45px;width:100%;border:1px solid transparent;border-radius:11px;background:#f0f4ff;padding:0 12px;color:#1d2b47;outline:none;font:inherit;font-size:14px}
.control:focus{border-color:#9ab9f8;box-shadow:0 0 0 3px #dce8ff}
select.control{appearance:auto}
textarea.control{height:90px;padding:12px;resize:vertical}
.hint{font-size:11px;color:#4c5b75;margin-top:6px}
.btn{border:0;border-radius:8px;padding:11px 24px;cursor:pointer;font-weight:600;transition:.15s;font:inherit;font-size:14px}
.btn-primary{background:var(--navy);color:white}
.btn-primary:hover{background:#0b3a8e}
.btn-light{background:#b3d0ff;color:#092d6b}
.btn-light:hover{background:#9fc2ff}
.cf-actions{display:flex;gap:16px;margin-top:32px}
.alert{border-radius:10px;padding:13px 16px;background:#fff3c9;color:#435574;font-size:12px;line-height:1.5;margin:0 0 26px;display:flex;gap:12px;align-items:center}
.alert .symbol{color:#ffb800;font-size:17px}
.upload-box{height:74px;border-radius:8px;background:#f0f4ff;display:flex;align-items:center;padding:12px 18px;gap:14px;margin-top:7px}
.upload-icon{width:34px;height:34px;border-radius:8px;background:#d8e5ff;color:#8baef3;display:flex;align-items:center;justify-content:center;font-size:18px;flex:none}
.upload-copy{flex:1;min-width:0;color:#64718f}
.upload-copy b{display:block;color:#66718e;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.upload-copy small{font-size:11px;color:#8296bd;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block}
.upload-box .upload-btn{background:white;color:#607195;border-radius:7px;padding:8px 17px;border:0;cursor:pointer;font:inherit;font-size:13px;white-space:nowrap}
.file-name{font-size:11px;color:#16834a;margin-top:5px}
.checklist-art{font-size:65px;line-height:1;margin-bottom:10px}
.checklist-title{font-size:20px;font-weight:750;margin:0 0 10px;color:#080808}
.checklist-desc{font-size:12px;color:#a0a0a0;margin-bottom:32px}
.checklist{list-style:none;padding:0;margin:0}
.checklist li{display:flex;align-items:center;gap:13px;min-height:45px;position:relative;font-size:14px;color:#151515}
.checklist li:not(:last-child):after{content:'';position:absolute;left:10px;top:31px;height:26px;width:3px;background:transparent}
.checklist li.done:not(:last-child):after,.checklist li.current:not(:last-child):after{background:#092e71}
.check{width:21px;height:21px;background:#d7e4ff;border-radius:5px;color:#092e71;display:grid;place-items:center;font-weight:800;font-size:13px;z-index:1;flex:none}
.check.done-check,.check.current-check{background:#092e71;color:white}
@media(max-width:1150px){.workspace{grid-template-columns:minmax(0,1fr) 340px}.right-panel{padding:100px 24px 35px}.main-panel{padding-left:28px;padding-right:28px}}
@media(max-width:850px){.workspace{height:auto;overflow:visible;display:flex;flex-direction:column}.main-panel,.right-panel{height:auto;overflow:visible}.main-panel{padding:35px 20px 40px;order:1}.right-panel{order:2;padding:35px 24px}}
</style>

<div class="workspace">
    <main class="main-panel">
        <div class="form-wrap">
            <h1 class="page-title">Apply for {{ ucwords(str_replace('_', ' ', $application->loan_type)) }}</h1>
            <p class="sub-title">For regulatory compliance, please provide accurate information</p>

            <div class="step-label">Step {{ $stepNum }}</div>
            <div class="cf-progress"><span style="width:{{ $stepPct }}%"></span></div>

            <h2 class="section-title" style="font-size:16px">{{ $section['label'] }}</h2>

            <div class="alert">
                <span class="symbol">●</span>
                <span>Upload documents of your proposed tangible collateral (e.g., vehicle, property, equipment). Receivables or LPOs are not accepted. All assets must be tangible and verifiable.</span>
            </div>

            <form method="POST" action="{{ route('portal.applications.section.save', [$loanTypeSlug, $stepWord($stepNum)]) }}"
                  enctype="multipart/form-data"
                  x-data="collateralForm(@js($requiredFileCount), @js($preUploadedIds))"
                  @cf-file-picked.window="onPick($event)">
                @csrf

                @foreach ($fields as $field)
                    @php
                        $name  = $field['key'];
                        $ftype = $field['type'];
                        $value = $old($name, $answers[$name] ?? null);
                        $isReq = $field['required'] ?? false;
                        $fid   = $section['key'] . '_' . $name;
                    @endphp

                    <div class="field">
                        <label for="{{ $fid }}">{{ $field['label'] }} @if($isReq)<span class="req">*</span>@endif</label>

                        @if ($ftype === 'file')
                            @php $uploaded = $files->has($fileKey($name)); @endphp
                            @if ($name === 'proof_of_collateral')
                                <div class="alert" style="background:#edfff5;color:#16a05b;margin-bottom:8px;margin-top:0">
                                    <span>Our internal valuation partner will assess the value of your collateral.</span>
                                </div>
                            @endif
                            <div class="upload-box" x-data="uploadBox(@js($fid))"
                                 @if($isReq) data-req-file data-file-id="{{ $fid }}" data-prefilled="{{ $uploaded ? '1' : '0' }}" @endif>
                                <div class="upload-icon">📄</div>
                                <div class="upload-copy">
                                    <b x-text="fileName || @js($field['label'])"></b>
                                    <small x-text="statusNote || '.pdf or .jpeg'"></small>
                                    @if ($uploaded)<small style="color:#16834a">Uploaded ✓</small>@endif
                                </div>
                                <label class="upload-btn">
                                    {{ $uploaded ? 'Replace' : 'Upload' }}
                                    <input type="file" id="{{ $fid }}" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf"
                                           class="hidden" @change="pick($event)">
                                </label>
                            </div>
                            <div x-show="uploadOk && !uploading" class="file-name">File selected ✓</div>

                        @elseif ($ftype === 'select')
                            <select id="{{ $fid }}" name="{{ $name }}" class="control"
                                    @if($isReq) data-req @endif @change="checkReady()">
                                <option value="">e.g., Property, Equipment</option>
                                @foreach ($collateralTypes as $ct)
                                    <option @selected($value === $ct)>{{ $ct }}</option>
                                @endforeach
                                @foreach ($field['options'] ?? [] as $opt)
                                    @if (!in_array($opt, $collateralTypes))
                                        <option @selected($value === $opt)>{{ $opt }}</option>
                                    @endif
                                @endforeach
                            </select>

                        @elseif ($ftype === 'textarea')
                            <textarea id="{{ $fid }}" name="{{ $name }}" class="control"
                                      @if($isReq) data-req @endif @input="checkReady()"
                                      placeholder="Describe the property, equipment...">{{ $value }}</textarea>

                        @else
                            <input id="{{ $fid }}" name="{{ $name }}"
                                   type="{{ match ($ftype) { 'number' => 'number', 'date' => 'date', 'email' => 'email', default => 'text' } }}"
                                   value="{{ $value }}" class="control"
                                   @if($isReq) data-req @endif @input="checkReady()">
                        @endif

                        @error($name)<p class="hint" style="color:#e11d48">{{ $message }}</p>@enderror
                    </div>
                @endforeach

                <div class="cf-actions pb-32">
                    <a href="{{ $stepNum > 2 ? route('portal.applications.section', [$loanTypeSlug, $stepWord($stepNum - 1)]) : route('portal.applications.section', [$loanTypeSlug, 'one'], ['resume' => $application->id]) }}" class="btn btn-light">Previous</a>
                    <button type="submit" class="btn btn-primary"
                            :disabled="!ready"
                            :style="ready ? '' : 'opacity:.45;cursor:not-allowed'">Proceed</button>
                </div>
            </form>
        </div>
    </main>

    <aside class="right-panel">
        <div class="checklist-art">📋</div>
        <h2 class="checklist-title">Application Checklist</h2>
        <p class="checklist-desc">For regulatory compliance, please provide accurate information</p>
        <ul class="checklist">
            <li class="done">
                <span class="check done-check">✓</span>
                <span style="font-weight:750">Basic Loan Details</span>
            </li>
            @foreach ($progress as $pKey => $pSection)
                @php
                    $pIndex = $loop->index + 2;
                    $isDone = $pIndex < $stepNum;
                    $isCurrent = $pIndex === $stepNum;
                @endphp
                <li class="{{ $isDone ? 'done' : ($isCurrent ? 'current' : '') }}">
                    <span class="check {{ $isDone || $isCurrent ? 'done-check' : '' }}">✓</span>
                    <span style="{{ $isDone || $isCurrent ? 'font-weight:750' : '' }}">{{ $pSection['label'] }}</span>
                </li>
            @endforeach
        </ul>
    </aside>
</div>

@push('scripts')
<script>
function uploadBox(id) {
    return {
        fileName: '', statusNote: '', uploadOk: false, uploading: false,
        pick(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.fileName = file.name;
            const ok = file.size <= 5 * 1024 * 1024;
            this.uploadOk = ok;
            this.statusNote = ok ? 'File selected' : 'File too large (max 5MB)';
            window.dispatchEvent(new CustomEvent('cf-file-picked', {detail: {id, ok}}));
        },
    };
}

function collateralForm(requiredFiles, preUploaded) {
    return {
        pickedIds: new Set(preUploaded || []),
        requiredFiles,
        ready: false,

        checkReady() {
            const form = this.$el;

            const textOk = [...form.querySelectorAll('[data-req]')].every(el => {
                return (el.value || '').trim() !== '';
            });

            const fileOk = [...form.querySelectorAll('[data-req-file]')].every(el => {
                return this.pickedIds.has(el.dataset.fileId) || el.dataset.prefilled === '1';
            });

            this.ready = textOk && fileOk;
        },

        onPick(e) {
            if (e.detail.ok) this.pickedIds.add(e.detail.id);
            else             this.pickedIds.delete(e.detail.id);
            this.pickedIds = new Set(this.pickedIds);
            this.checkReady();
        },

        init() {
            this.$nextTick(() => this.checkReady());
        },
    };
}
</script>
@endpush
@endsection

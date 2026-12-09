@extends('portal.layouts.app')
@section('title', 'Repayment Schedule')

@php
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('Y-m-d') : '—';
    $scheduleLabel = fn ($s) => match ($s) {
        'completed' => 'Successful',
        'missed' => 'Defaulted',
        'partial' => 'Partial',
        'pending' => 'Pending',
        default => ucfirst($s),
    };
    $scheduleBadge = fn ($s) => match ($s) {
        'completed' => 'bg-green-50 text-green-700',
        'missed' => 'bg-red-50 text-red-700',
        'partial' => 'bg-orange-50 text-orange-700',
        'pending' => 'bg-yellow-50 text-yellow-700',
        default => 'bg-gray-100 text-gray-600',
    };
    $scheduleDot = fn ($s) => match ($s) {
        'completed' => 'bg-green-500',
        'missed' => 'bg-red-500',
        'partial' => 'bg-orange-500',
        'pending' => 'bg-yellow-500',
        default => 'bg-gray-400',
    };
    $amountRepaid = (float) $loan->paid_repayments();
    $outstanding = max(0, (float) $loan->total_outstanding_amount - $amountRepaid);
    $nextDue = $schedules->where('status', 'pending')->sortBy('repayment_date')->first();
    $onTrack = $nextDue ? \Illuminate\Support\Carbon::parse($nextDue->repayment_date)->isFuture() : true;
@endphp

@section('content')
<style>
.modal-backdrop{position:fixed;inset:0;background:#17213d80;z-index:50;display:none;align-items:center;justify-content:center;padding:20px}
.modal-backdrop.show{display:flex}
.modal{width:min(100%,420px);background:white;border-radius:12px;padding:32px 24px 24px;position:relative;box-shadow:0 20px 50px #17213d35}
.modal h2{font-size:18px;color:#062967;font-weight:750;margin:0 0 16px}
.modal-close{position:absolute;right:14px;top:12px;border:0;background:#edf2ff;color:#8293b5;border-radius:50%;width:30px;height:30px;font-size:20px;cursor:pointer}
.breakdown-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-top:1px solid #f0f4ff;font-size:14px}
.breakdown-row:first-of-type{border-top:none}
.breakdown-row span:first-child{color:#6480b2}
.breakdown-row span:last-child{font-weight:600;color:#263653}
.modal-icon{width:72px;height:72px;border-radius:9999px;background:#22c55e;display:grid;place-items:center;margin:0 auto 16px}
.modal h2{text-align:center}
</style>

<div x-data="{
    breakdown: false,
    choosing: false,
    pay: {{ $errors->has('pin') || $errors->has('loan') ? 'true' : 'false' }},
    pin: '',
    amountChoice: 'full',
    partAmount: '',
    maxAmount: {{ $next ? $nextOutstanding : 0 }},
    get payAmount() { return this.amountChoice === 'full' ? this.maxAmount : parseFloat(this.partAmount || 0); },
    get partValid() { return this.amountChoice === 'full' || (parseFloat(this.partAmount) > 0 && parseFloat(this.partAmount) <= this.maxAmount); },
    openChoose() { this.amountChoice = 'full'; this.partAmount = ''; this.choosing = true; },
    continueToPin() { if (!this.partValid) return; this.choosing = false; this.pin = ''; this.pay = true; },
    formatMoney(v) {
        let [whole, dec] = String(v).split('.');
        whole = whole.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return dec !== undefined ? whole + '.' + dec.slice(0, 2) : whole;
    },
}">
<a href="{{ route('portal.loans.index') }}" class="text-sm text-[#5b89e5] hover:underline">← Back</a>
<div class="flex flex-wrap items-start justify-between gap-3 mt-2 mb-6">
    <div>
        <h1 class="text-[28px] font-bold">Repayment Schedule</h1>
        <p class="text-sm text-[#60708c] mt-1">Repayment status updates in real-time. Ensure your account is funded to avoid penalties.</p>
    </div>
    <button @click="breakdown = true" class="btn-primary flex items-center gap-2">
        <i data-lucide="eye" class="w-4 h-4"></i>View Breakdown
    </button>
</div>

<div class="modal-backdrop" :class="{ show: breakdown }" @click.self="breakdown = false">
    <div class="modal">
        <button class="modal-close" @click="breakdown = false">×</button>
        <div class="modal-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none"><path d="M5 12.5 10 17.5 19 6.5" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <h2>Repayment Breakdown</h2>
        <div class="breakdown-row"><span>Loan Amount:</span><span>₦{{ number_format((float) $loan->loan_amount, 2) }}</span></div>
        <div class="breakdown-row"><span>Repayment Type:</span><span>{{ ucfirst($loan->repayment_cycle ?: '—') }}</span></div>
        <div class="breakdown-row"><span>Disbursement Date:</span><span>{{ $date($loan->loan_release_date) }}</span></div>
        <div class="breakdown-row"><span>Due Date:</span><span>{{ $date($nextDue->repayment_date ?? $loan->maturity_date) }}</span></div>
        <div class="breakdown-row"><span>Amount Repaid:</span><span>₦{{ number_format($amountRepaid, 2) }}</span></div>
        <div class="breakdown-row"><span>Balance:</span><span>₦{{ number_format($outstanding, 2) }}</span></div>
        <div class="breakdown-row"><span>Repayment Status:</span><span>{{ $loan->loan_status_name ?: '—' }}</span></div>
        <div class="breakdown-row"><span>Late Fee (if applicable):</span><span>₦{{ number_format((float) $loan->penalty_amount, 2) }} ({{ $onTrack ? 'On track' : 'Overdue' }})</span></div>
        <button @click="breakdown = false" class="btn-primary w-full mt-4">View Next Repayment</button>
    </div>
</div>

{{-- Step 1: choose full or part payment --}}
@if ($next)
<div class="modal-backdrop" :class="{ show: choosing }" @click.self="choosing = false">
    <div class="modal" style="text-align:left">
        <button class="modal-close" type="button" @click="choosing = false">×</button>
        <h2 style="text-align:center">Pay Installment</h2>
        <div class="breakdown-row"><span>Due date:</span><span>{{ $date($next->repayment_date) }}</span></div>
        <div class="breakdown-row"><span>Amount owed:</span><span>₦{{ number_format($nextOutstanding, 2) }}</span></div>

        <div class="mt-4 space-y-2">
            <label class="flex items-center gap-3 border rounded-xl px-4 py-3 cursor-pointer" :class="amountChoice === 'full' ? 'border-[#3027b9] bg-[#f1f4ff]' : 'border-slate-200'">
                <input type="radio" name="amountChoice" value="full" x-model="amountChoice" class="accent-[#3027b9]">
                <span class="text-sm font-medium text-slate-800">Pay in full — ₦{{ number_format($nextOutstanding, 2) }}</span>
            </label>
            <label class="flex items-center gap-3 border rounded-xl px-4 py-3 cursor-pointer" :class="amountChoice === 'part' ? 'border-[#3027b9] bg-[#f1f4ff]' : 'border-slate-200'">
                <input type="radio" name="amountChoice" value="part" x-model="amountChoice" class="accent-[#3027b9]">
                <span class="text-sm font-medium text-slate-800">Make a part payment</span>
            </label>
        </div>

        <div x-show="amountChoice === 'part'" x-cloak class="mt-3">
            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Amount (₦)</label>
            <input type="text" inputmode="decimal" placeholder="Enter amount"
                   :value="formatMoney(partAmount)"
                   @input="partAmount = $event.target.value.replace(/,/g, '').replace(/[^0-9.]/g, ''); $event.target.value = formatMoney(partAmount)"
                   class="w-full rounded-xl border-0 bg-[#f1f4ff] px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-[#3027b9] outline-none">
            <p class="text-xs text-slate-400 mt-1">Up to ₦{{ number_format($nextOutstanding, 2) }}</p>
        </div>

        <button type="button" @click="continueToPin()" :disabled="!partValid"
                :class="partValid ? '' : 'opacity-50 cursor-not-allowed'"
                class="btn-primary w-full mt-5">Continue</button>
    </div>
</div>

{{-- Step 2: PIN confirmation (styled like the transfer PIN modal) --}}
<div class="modal-backdrop" :class="{ show: pay }" @click.self="pay = false">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-8 relative" @click.stop>
        <button type="button" @click="pay = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <div class="text-center mb-6">
            <div class="w-14 h-14 rounded-full bg-[#eef1ff] flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-[#5b6fe6]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <h2 class="text-xl font-bold text-slate-900">Enter Transfer PIN</h2>
            <p class="text-sm text-slate-500 mt-1">Confirm your identity to complete this payment</p>
        </div>

        <div class="bg-[#f1f4ff] rounded-xl px-4 py-3 mb-5 text-sm">
            <div class="flex justify-between mb-1">
                <span class="text-slate-500">Loan</span>
                <span class="font-semibold text-slate-800">{{ $loan->loan_account_number }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Amount</span>
                <span class="font-bold text-[#3027b9]">₦<span x-text="payAmount.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})"></span></span>
            </div>
        </div>

        <form method="POST" action="{{ route('portal.loans.pay', $loan->id) }}">
            @csrf
            <input type="hidden" name="amount" :value="payAmount">
            <input type="hidden" name="pin" :value="pin">
            <div class="flex justify-center gap-3">
                @for ($i = 1; $i <= 4; $i++)
                    <input type="password" inputmode="numeric" maxlength="1" autocomplete="one-time-code"
                           :value="pin[{{ $i - 1 }}] || ''"
                           @input="
                               let v = $event.target.value.replace(/\D/g, '').slice(-1);
                               let arr = pin.split(''); arr[{{ $i - 1 }}] = v; pin = arr.join('').slice(0, 4);
                               $event.target.value = v;
                               if (v && $event.target.nextElementSibling) $event.target.nextElementSibling.focus();
                           "
                           @keydown.backspace="
                               if (!$event.target.value && $event.target.previousElementSibling) { $event.target.previousElementSibling.focus(); }
                           "
                           class="w-14 h-14 text-center text-2xl font-bold border-2 rounded-xl outline-none transition focus:border-[#5b6fe6] bg-[#f8f9ff]"
                           :class="{{ $errors->has('pin') ? 'true' : 'false' }} ? 'border-red-400' : 'border-slate-200'"
                    />
                @endfor
            </div>
            @error('pin')<p class="text-center text-xs text-red-500 mt-2">{{ $message }}</p>@enderror
            @error('loan')<p class="text-center text-xs text-red-500 mt-2">{{ $message }}</p>@enderror
            <button type="submit" class="btn-primary w-full mt-5" :disabled="pin.length < 4" :class="pin.length < 4 ? 'opacity-50 cursor-not-allowed' : ''">Confirm &amp; Pay</button>
        </form>
    </div>
</div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <div class="bg-[#f2f5ff] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75]">Loan Amount</p>
        <b class="text-2xl mt-2 block">₦{{ number_format((float) $loan->loan_amount, 2) }}</b>
    </div>
    <div class="bg-[#eaf8ef] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75]">Repayment Amount</p>
        <b class="text-2xl mt-2 block">₦{{ number_format((float) $loan->total_outstanding_amount, 2) }}</b>
    </div>
    <div class="bg-[#fff0f0] rounded-xl p-5">
        <p class="text-xs text-[#4d5b75] underline">Amount Repaid</p>
        <b class="text-2xl mt-2 block">₦{{ number_format($amountRepaid, 2) }}</b>
    </div>
</div>

<div class="mb-6">
        <div class="soft-card" x-data="{ statusFilter: '', filterMenu: false }" @click.outside="filterMenu = false">
            <div class="p-5 flex justify-between items-center border-b border-slate-200 flex-wrap gap-3">
                <h2 class="text-lg font-bold">Repayments</h2>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <button type="button" @click="filterMenu = !filterMenu"
                                class="flex items-center gap-2 text-sm font-medium border border-slate-200 rounded-lg px-4 py-2 hover:bg-slate-50 transition">
                            <span x-text="statusFilter === '' ? 'Filter by' : 'Filter: ' + statusFilter"></span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                        </button>
                        <div x-show="filterMenu" x-cloak x-transition
                             class="absolute right-0 mt-2 w-40 bg-white rounded-xl shadow-lg border border-slate-100 py-1 z-30">
                            <button type="button" @click="statusFilter = ''; filterMenu = false"
                                    class="w-full text-left px-4 py-2 text-sm hover:bg-slate-50 transition"
                                    :class="statusFilter === '' ? 'font-semibold text-[#062967]' : ''">All</button>
                            @foreach (['Successful', 'Pending'] as $label)
                                <button type="button" @click="statusFilter = '{{ $label }}'; filterMenu = false"
                                        class="w-full text-left px-4 py-2 text-sm hover:bg-slate-50 transition"
                                        :class="statusFilter === '{{ $label }}' ? 'font-semibold text-[#062967]' : ''">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <button type="button" onclick="window.print()"
                            class="flex items-center gap-2 text-sm font-medium border border-slate-200 rounded-lg px-4 py-2 hover:bg-slate-50 transition">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        Export PDF
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-7 bg-[#f7f8fa] px-6 py-4 text-[11px] font-extrabold text-slate-600">
                <span>#</span><span>PAYMENT DATE</span><span>AMOUNT PAID</span><span>BALANCE DUE</span><span>PAYMENT METHOD</span><span>STATUS</span><span>ACTION</span>
            </div>
            @forelse ($schedules as $row)
                <div x-show="statusFilter === '' || statusFilter === '{{ $scheduleLabel($row->status) }}'"
                     class="grid grid-cols-7 px-6 py-4 text-sm border-t border-slate-100 items-center">
                    <span>{{ $row->installment ?: $loop->iteration }}</span>
                    <span>{{ $date($row->repayment_date) }}</span>
                    @php
                        // The real full-payment engine (ProcessLoanRepaymentJob) never writes
                        // schedules.amount_paid — only paid_principal/paid_interest — so that
                        // column is always 0 there; our own part-payment path is the only thing
                        // that sets amount_paid. Use whichever actually reflects what was paid.
                        $rowPaid = (float) $row->paid_principal + (float) $row->paid_interest;
                        if ($rowPaid <= 0) {
                            $rowPaid = (float) $row->amount_paid;
                        }
                        $rowBalance = max(0, (float) $row->due_amount - $rowPaid);
                    @endphp
                    <span class="font-medium">₦{{ number_format($rowPaid, 2) }}</span>
                    <span class="font-medium {{ $rowBalance > 0 ? 'text-red-600' : 'text-green-600' }}">₦{{ number_format($rowBalance, 2) }}</span>
                    <span>Rex Wallet</span>
                    <span>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full {{ $scheduleBadge($row->status) }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $scheduleDot($row->status) }}"></span>
                            {{ $scheduleLabel($row->status) }}
                        </span>
                    </span>
                    <span>
                        @if ($next && $row->id === $next->id && $nextOnHold)
                            <span class="text-xs text-orange-600">Awaiting funds</span>
                        @elseif ($next && $row->id === $next->id)
                            <span x-data="{ open: false, up: false }" class="relative" @click.outside="open = false">
                                <button @click="up = $el.getBoundingClientRect().bottom > window.innerHeight - 120; open = !open"
                                        class="p-1.5 rounded-lg hover:bg-slate-100 transition">
                                    <i data-lucide="more-vertical" class="w-4 h-4 text-slate-500"></i>
                                </button>
                                <div x-show="open" x-cloak x-transition
                                     :class="up ? 'bottom-full mb-1' : 'top-full mt-1'"
                                     class="absolute right-0 w-40 bg-white rounded-xl shadow-lg border border-slate-100 py-1 z-50">
                                    <button type="button" @click="open = false; openChoose()"
                                            class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition">Pay Now</button>
                                </div>
                            </span>
                        @endif
                    </span>
                </div>
            @empty
                <div class="px-6 py-8 text-sm text-gray-500">No schedule yet.</div>
            @endforelse
            @if ($schedules->isNotEmpty())
                <div x-show="statusFilter !== '' && ![@foreach ($schedules as $row){{ $loop->index ? ',' : '' }}'{{ $scheduleLabel($row->status) }}'@endforeach].includes(statusFilter)"
                     x-cloak class="px-6 py-8 text-sm text-gray-500">No repayments match this filter.</div>
            @endif
        </div>
</div>
</div>
@endsection

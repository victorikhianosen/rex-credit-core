@extends('portal.layouts.app')

@section('content')
@php
    $rexBank  = config('baas.rex_bank_name', 'Rex Microfinance Bank');
    $acctMap  = $accountsList->keyBy('id');
    $borrowerName = trim($borrower->first_name . ' ' . $borrower->last_name);
@endphp

<div x-data="txDrawer()">

{{-- Header --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#27324d]">All Transactions</h1>
        <p class="text-sm text-slate-400 mt-0.5">{{ $borrowerName }} &middot; All Accounts</p>
    </div>
    <a href="{{ route('portal.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-[#062967] hover:underline">
        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back to Dashboard
    </a>
</div>

{{-- Account quick-links --}}
@if ($accountsList->count() > 1)
<div class="flex flex-wrap gap-2 mb-5">
    @foreach ($accountsList as $acct)
        <a href="{{ route('portal.transactions', $acct->account_number) }}"
           class="inline-flex flex-col px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-[#f0f4ff] hover:border-[#5b6fe6] transition">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#062967]">
                <i data-lucide="wallet" class="w-3 h-3 shrink-0"></i>
                {{ $acct->account_name ?? $acct->account_number }}
                @if ($acct->business) · {{ $acct->business->business_name }} @endif
            </span>
            <span class="text-[10px] text-slate-400 mt-0.5 font-mono pl-4">{{ $acct->account_number }}</span>
        </a>
    @endforeach
</div>
@endif

{{-- Filter bar --}}
<form method="GET" action="{{ route('portal.transactions.all') }}"
      class="soft-card p-4 mb-5 flex flex-wrap gap-3 items-end">

    <div class="flex-1 min-w-[180px]">
        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Search</label>
        <div class="relative">
            <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none"></i>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Reference, description…"
                   class="w-full rounded-lg border border-slate-200 bg-white pl-8 pr-3 py-2 text-sm focus:border-[#5b6fe6] outline-none">
        </div>
    </div>

    <div class="min-w-[120px]">
        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Type</label>
        <select name="type" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#5b6fe6] outline-none">
            <option value="">All</option>
            <option value="credit" {{ request('type') === 'credit' ? 'selected' : '' }}>Credit</option>
            <option value="debit"  {{ request('type') === 'debit'  ? 'selected' : '' }}>Debit</option>
        </select>
    </div>

    <div class="min-w-[130px]">
        <label class="block text-[11px] font-semibold text-slate-500 mb-1">From</label>
        <input type="date" name="from" value="{{ request('from') }}"
               class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#5b6fe6] outline-none">
    </div>

    <div class="min-w-[130px]">
        <label class="block text-[11px] font-semibold text-slate-500 mb-1">To</label>
        <input type="date" name="to" value="{{ request('to') }}"
               class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#5b6fe6] outline-none">
    </div>

    <div class="flex gap-2">
        <button type="submit" class="px-4 py-2 bg-[#5b6fe6] text-white text-sm font-semibold rounded-lg hover:bg-[#3027b9] transition">
            Filter
        </button>
        @if (request()->anyFilled(['q','type','from','to']))
            <a href="{{ route('portal.transactions.all') }}"
               class="px-4 py-2 bg-slate-100 text-slate-600 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">
                Clear
            </a>
        @endif
    </div>
</form>

{{-- Table --}}
<div class="soft-card overflow-hidden mb-6">
    <div class="grid bg-[#f0f1f4] px-4 py-3 text-[11px] font-bold text-slate-500 uppercase tracking-wide"
         style="grid-template-columns:50px 90px 1fr 120px 80px 100px 100px 36px">
        <span>#</span>
        <span>Date</span>
        <span>Description</span>
        <span>Account</span>
        <span>Type</span>
        <span>Amount</span>
        <span>Balance</span>
        <span></span>
    </div>

    @forelse ($transactions as $txn)
        @php
            $isCredit   = (float) $txn->credit > 0;
            $amount     = $isCredit ? (float) $txn->credit : (float) $txn->debit;
            $when       = $txn->effective_at ?? $txn->posted_at ?? $txn->transaction_date;
            $desc       = $txn->transaction_description
                ?: ucfirst(str_replace('_', ' ', (string) $txn->category))
                ?: 'Transaction';
            $txAcct     = $acctMap->get($txn->savings_id);
            $txAcctName = $txAcct?->account_name ?? $txAcct?->account_number ?? '—';

            $txData = [];
            if (!empty($txn->data)) {
                $decoded = is_string($txn->data) ? json_decode($txn->data, true) : (array) $txn->data;
                if (is_array($decoded)) $txData = $decoded;
            }

            $txJson = json_encode([
                'id'               => $txn->id,
                'reference'        => $txn->reference,
                'description'      => $desc,
                'amount'           => number_format($amount, 2),
                'type'             => $isCredit ? 'Credit' : 'Debit',
                'isCredit'         => $isCredit,
                'date'             => is_string($when) ? \Carbon\Carbon::parse($when)->format('d M Y') : ($when?->format('d M Y') ?? '—'),
                'time'             => is_string($when) ? \Carbon\Carbon::parse($when)->format('g:i A') : ($when?->format('g:i A') ?? '—'),
                'balance'          => number_format((float) ($txn->balance_after ?? $txn->balance ?? 0), 2),
                'status'           => $txn->status_id ?? 'successful',
                'category'         => $txn->category ?? '',
                'channel'          => $txn->channel ?? '',
                'narration'        => $txn->comment ?? '',
                'account'          => $txAcctName,
                'account_number'   => $txAcct?->account_number ?? '',
                'sender_name'      => $txData['sender_name']     ?? ($isCredit ? '' : $borrowerName),
                'sender_account'   => $txData['sender_account']  ?? ($isCredit ? '' : ($txAcct?->account_number ?? '')),
                'sender_bank'      => $txData['sender_bank']     ?? $rexBank,
                'receiver_name'    => $txData['receiver_name']   ?? (!$isCredit ? '' : $borrowerName),
                'receiver_account' => $txData['receiver_account']?? (!$isCredit ? '' : ($txAcct?->account_number ?? '')),
                'receiver_bank'    => $txData['receiver_bank']   ?? $rexBank,
            ]);
        @endphp

        <div class="grid border-t border-slate-100 items-center px-4 py-3.5 text-xs hover:bg-[#f8f9ff] transition"
             style="grid-template-columns:50px 90px 1fr 120px 80px 100px 100px 36px">

            <span class="text-slate-400 font-mono">{{ $txn->id }}</span>

            <div>
                <div class="font-medium text-slate-700">
                    {{ is_string($when) ? \Carbon\Carbon::parse($when)->format('j M Y') : ($when?->format('j M Y') ?? '—') }}
                </div>
                <div class="text-[10px] text-slate-400">
                    {{ is_string($when) ? \Carbon\Carbon::parse($when)->format('g:ia') : ($when?->format('g:ia') ?? '') }}
                </div>
            </div>

            <div class="min-w-0 pr-2">
                <div class="font-medium text-slate-800 truncate">{{ $desc }}</div>
                @if ($txn->reference)
                    <div class="text-[10px] text-slate-400 truncate font-mono">{{ $txn->reference }}</div>
                @endif
            </div>

            <div class="min-w-0">
                @if ($txAcct)
                    <a href="{{ route('portal.transactions', $txAcct->account_number) }}"
                       class="text-[11px] font-medium text-[#5b6fe6] hover:underline truncate block">{{ $txAcctName }}</a>
                    <span class="text-[10px] text-slate-400">{{ $txAcct->account_number }}</span>
                @else
                    <span class="text-slate-400">—</span>
                @endif
            </div>

            <span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold
                    {{ $isCredit ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600' }}">
                    {{ $isCredit ? 'Credit' : 'Debit' }}
                </span>
            </span>

            <span class="font-bold {{ $isCredit ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ $isCredit ? '+' : '-' }}₦{{ number_format($amount, 2) }}
            </span>

            <span class="text-slate-500 font-medium">
                ₦{{ number_format((float) ($txn->balance_after ?? $txn->balance ?? 0), 2) }}
            </span>

            <button type="button"
                    @click="open({{ $txJson }})"
                    class="flex items-center justify-center w-7 h-7 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition">
                <i data-lucide="more-vertical" class="w-4 h-4"></i>
            </button>
        </div>
    @empty
        <div class="px-6 py-16 text-center">
            <i data-lucide="inbox" class="w-10 h-10 text-slate-200 mx-auto mb-3"></i>
            <p class="text-sm text-slate-400">No transactions found.</p>
        </div>
    @endforelse
</div>

{{-- Pagination --}}
@if ($transactions->hasPages())
    <div class="flex justify-center">{{ $transactions->links() }}</div>
@endif


{{-- ── Drawer ──────────────────────────────────────────────────────────── --}}
<div x-show="isOpen" x-cloak @click="close()"
     class="fixed inset-0 bg-black/40 z-40"
     x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
</div>

<div x-show="isOpen" x-cloak @click.stop @keydown.escape.window="close()"
     class="fixed inset-y-0 right-0 z-50 w-full md:w-1/2 bg-white shadow-2xl flex flex-col"
     x-transition:enter="transition ease-out duration-250" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
     x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">

    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
        <h2 class="font-bold text-[#27324d] text-base">Transaction Details</h2>
        <button @click="close()" class="text-slate-400 hover:text-slate-700 transition">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto px-6 py-6 space-y-6">

        <div class="text-center py-4">
            <div class="text-3xl font-extrabold" :class="tx.isCredit ? 'text-emerald-600' : 'text-rose-600'"
                 x-text="(tx.isCredit ? '+' : '-') + '₦' + tx.amount"></div>
            <span class="mt-2 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold"
                  :class="tx.isCredit ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600'"
                  x-text="tx.type"></span>
        </div>

        <div class="flex justify-center gap-2 flex-wrap">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-[#f0f4ff] text-[#3027b9]">
                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                <span x-text="tx.status ? tx.status.charAt(0).toUpperCase() + tx.status.slice(1) : 'Successful'"></span>
            </span>
            <template x-if="tx.account">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                    <i data-lucide="wallet" class="w-3.5 h-3.5"></i>
                    <span x-text="tx.account + ' (' + tx.account_number + ')'"></span>
                </span>
            </template>
        </div>

        <hr class="border-slate-100">

        <div class="space-y-4">
            <h3 class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Transfer Details</h3>
            <div class="bg-[#f8f9ff] rounded-xl p-4 space-y-3">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-[#e0e6ff] flex items-center justify-center shrink-0">
                        <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#5b6fe6]"></i>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-400">From</p>
                        <p class="text-sm font-semibold text-slate-800" x-text="tx.sender_name || '—'"></p>
                        <p class="text-xs text-slate-500" x-text="[tx.sender_account, tx.sender_bank].filter(Boolean).join(' · ')"></p>
                    </div>
                </div>
                <div class="border-t border-slate-200 pt-3 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-[#e0f7ef] flex items-center justify-center shrink-0">
                        <i data-lucide="arrow-down-left" class="w-4 h-4 text-emerald-600"></i>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-400">To</p>
                        <p class="text-sm font-semibold text-slate-800" x-text="tx.receiver_name || '—'"></p>
                        <p class="text-xs text-slate-500" x-text="[tx.receiver_account, tx.receiver_bank].filter(Boolean).join(' · ')"></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <h3 class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Transaction Info</h3>
            <dl class="space-y-3">
                <template x-for="row in metaRows()" :key="row.label">
                    <div class="flex justify-between items-start gap-4">
                        <dt class="text-xs text-slate-400 shrink-0" x-text="row.label"></dt>
                        <dd class="text-xs font-medium text-slate-700 text-right break-all" x-text="row.value"></dd>
                    </div>
                </template>
            </dl>
        </div>

        <template x-if="tx.narration">
            <div class="bg-[#f8f9ff] rounded-xl p-4">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wide mb-2">Narration</p>
                <p class="text-sm text-slate-600" x-text="tx.narration"></p>
            </div>
        </template>
    </div>

    <div class="px-6 py-4 border-t border-slate-100">
        <button @click="close()" class="w-full py-3 rounded-xl bg-[#f0f1f4] text-slate-700 font-semibold text-sm hover:bg-slate-200 transition">
            Close
        </button>
    </div>
</div>

</div>{{-- end x-data --}}

@push('scripts')
<script>
function txDrawer() {
    return {
        isOpen: false,
        tx: {},
        open(data) {
            this.tx = data;
            this.isOpen = true;
            document.body.style.overflow = 'hidden';
        },
        close() {
            this.isOpen = false;
            document.body.style.overflow = '';
        },
        metaRows() {
            return [
                { label: 'Date',           value: this.tx.date + ' ' + this.tx.time },
                { label: 'Reference',      value: this.tx.reference  || '—' },
                { label: 'Category',       value: this.tx.category ? this.tx.category.replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase()) : '—' },
                { label: 'Channel',        value: this.tx.channel    || '—' },
                { label: 'Balance After',  value: '₦' + this.tx.balance },
                { label: 'Transaction ID', value: '#' + this.tx.id },
            ].filter(r => r.value && r.value !== '—');
        },
    };
}
</script>
@endpush
@endsection

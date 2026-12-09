@extends('layouts.admin')

@section('page-title', 'Referral Settings')

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1>
                Signup &amp; Referral Reward Settings
                {{-- <a href="{{ route('admin.referrals.signups') }}" class="btn btn-default btn-sm pull-right">
                <i class="fa fa-gift"></i> Signup Bonuses
            </a> --}}
            </h1>
        </section>

        <section class="content">
            @php
                $total = (float) $program->budget_total;
                $committed = (float) $program->budget_committed;
                $usedPct = $total > 0 ? min(100, round(($committed / $total) * 100, 1)) : 0;
            @endphp

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin-bottom:0;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Budget usage --}}
            <div class="row">
                <div class="col-xs-6 col-sm-3">
                    @php($ended = $program->enabled && $program->ends_at && $program->ends_at->isPast())
                    <div class="small-box {{ $program->enabled && $program->status === 'open' && !$ended ? 'bg-green' : 'bg-red' }}"
                        style="padding:15px;">
                        <div class="inner">
                            <h3>{{ !$program->enabled ? 'Off' : ($ended ? 'Ended' : ucfirst($program->status)) }}</h3>
                            <p>
                                @if ($ended)
                                    Ended {{ $program->ends_at->format('d M Y H:i') }}
                                @elseif ($program->status === 'closed' && $program->closed_at)
                                    Closed {{ $program->closed_at->format('d M Y H:i') }}
                                @elseif ($program->opened_at)
                                    Open since {{ $program->opened_at->format('d M Y H:i') }}
                                @else
                                    Program status
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-xs-6 col-sm-3">
                    <div class="small-box bg-aqua" style="padding:15px;">
                        <div class="inner">
                            <h3>&#8358;{{ number_format($total, 0) }}</h3>
                            <p>Budget</p>
                        </div>
                    </div>
                </div>
                <div class="col-xs-6 col-sm-3">
                    <div class="small-box bg-yellow" style="padding:15px;">
                        <div class="inner">
                            <h3>&#8358;{{ number_format($committed, 0) }}</h3>
                            <p>Committed ({{ $usedPct }}%) &middot; paid
                                &#8358;{{ number_format((float) $program->budget_paid, 0) }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-xs-6 col-sm-3">
                    <div class="small-box bg-blue" style="padding:15px;">
                        <div class="inner">
                            <h3>&#8358;{{ number_format($program->remaining(), 0) }}</h3>
                            <p>Remaining</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box box-default">
                <div class="box-body">
                    <form method="POST" action="{{ route('admin.referrals.settings.update') }}" style="max-width:560px;">
                        @csrf

                        <div class="checkbox">
                            <label>
                                <input type="hidden" name="enabled" value="0">
                                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $program->enabled))>
                                <strong>Program enabled</strong>
                            </label>
                            <p class="help-block">Turning the program on (or reopening it after the budget ran out) only
                                rewards funding that happens from that moment.</p>
                        </div>

                        <div class="form-group">
                            <label>Launch date</label>
                            <input type="datetime-local" name="starts_at" class="form-control"
                                value="{{ old('starts_at', optional($program->starts_at)->format('Y-m-d\TH:i')) }}">
                            <p class="help-block">Only customers who register on or after this date can earn the signup
                                reward.</p>
                        </div>

                        <div class="form-group">
                            <label>Bonus period ends</label>
                            <input type="datetime-local" name="ends_at" class="form-control"
                                min="{{ ($program->ends_at && $program->ends_at->isPast() ? $program->ends_at : now())->format('Y-m-d\TH:i') }}"
                                value="{{ old('ends_at', optional($program->ends_at)->format('Y-m-d\TH:i')) }}">
                            <p class="help-block">Funding after this date doesn't qualify. An hour after it, every reward
                                still provisioned but unpaid is reversed. Leave empty for no end date.</p>
                        </div>

                        <div class="row">
                            <div class="col-sm-6 form-group">
                                <label>New user reward (&#8358;)</label>
                                <input type="number" step="0.01" min="1" name="signup_amount"
                                    class="form-control" value="{{ old('signup_amount', $program->signup_amount) }}"
                                    required>
                            </div>
                            <div class="col-sm-6 form-group">
                                <label>Referrer reward (&#8358;)</label>
                                <input type="number" step="0.01" min="1" name="referral_amount"
                                    class="form-control" value="{{ old('referral_amount', $program->referral_amount) }}"
                                    required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Minimum funding (&#8358;)</label>
                            <input type="number" step="0.01" min="1" name="min_funding_amount"
                                class="form-control" value="{{ old('min_funding_amount', $program->min_funding_amount) }}"
                                required>
                            <p class="help-block">Running total of successful inward transfers (bank transfers and
                                Rex-to-Rex) the new user must receive. Reversed or failed credits don't count.</p>
                        </div>

                        <div class="form-group">
                            <label>Total budget (&#8358;)</label>
                            <input type="number" step="0.01" min="0" name="budget_total" class="form-control"
                                value="{{ old('budget_total', $program->budget_total) }}" required>
                            <p class="help-block">When this is used up the program closes automatically. It can't be set
                                below what's already committed (&#8358;{{ number_format($committed, 2) }}).</p>
                        </div>

                        <h4 style="margin-top:24px;">Accounting</h4>
                        <p class="help-block">
                            At signup each reward is provisioned (Dr Expense / Cr Payable). Paying it debits the Payable;
                            anything unpaid when the bonus period ends — or the program closes — is reversed (Dr Payable /
                            Cr Expense),
                            so both Payable GLs finish the period at zero. Codes are matched in each customer's own company.
                        </p>

                        @foreach ($glFields as $field => $gl)
                            @php($selectedGl = (string) old($field, $program->{$field}))
                            <div class="form-group">
                                <label for="{{ $field }}">{{ $gl['label'] }}</label>
                                <select name="{{ $field }}" id="{{ $field }}"
                                    class="form-control js-gl-select" style="width:100%;">
                                    <option value="">Select a GL (finance suggests {{ $gl['suggested'] }})</option>
                                    @foreach ($gl['options'] as $option)
                                        <option value="{{ $option['code'] }}" @selected($selectedGl === (string) $option['code'])>
                                            {{ $option['code'] }} — {{ $option['name'] }} ({{ $option['companies'] }}
                                            {{ \Illuminate\Support\Str::plural('company', $option['companies']) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach

                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </form>
                </div>
            </div>
        </section>
    </div>

    <script>
        $(function() {
            $('.js-gl-select').select2({
                placeholder: 'Search by GL code or name',
                allowClear: true,
                width: '100%'
            });
        });
    </script>
@endsection

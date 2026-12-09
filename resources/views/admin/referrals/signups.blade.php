@extends('layouts.admin')

@section('page-title', 'Signup Bonuses')

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1>
                Signup Bonuses
                {{-- <a href="{{ route('admin.referrals.referred') }}" class="btn btn-default btn-sm pull-right">
                <i class="fa fa-users"></i> Referred Customers
            </a> --}}
            </h1>
        </section>

        <section class="content">
            @php
                $threshold = $program ? (float) $program->min_funding_amount : 0;
                $tabs = [
                    '' => ['label' => 'All', 'cls' => 'default'],
                    'pending' => ['label' => 'Pending', 'cls' => 'info'],
                    'successful' => ['label' => 'Paid', 'cls' => 'success'],
                    'failed' => ['label' => 'Failed', 'cls' => 'danger'],
                    'not_eligible' => ['label' => 'Not Eligible', 'cls' => 'warning'],
                ];
                $rewardCls = [
                    'successful' => 'success',
                    'failed' => 'danger',
                    'pending' => 'info',
                    'rejected' => 'default',
                ];
                $rewardLabel = ['successful' => 'paid'];
            @endphp

            @if ($program && $program->starts_at)
                <p class="text-muted">
                    Customers who signed up without a referral on or after {{ $program->starts_at->format('d M Y H:i') }}
                    are eligible for the
                    &#8358;{{ number_format((float) $program->signup_amount, 0) }} signup bonus once their successful inward
                    and
                    Rex-to-Rex transfers reach &#8358;{{ number_format($threshold, 0) }}, while the program is open and
                    within the bonus period.
                    Referred customers are under <a href="{{ route('admin.referrals.referred') }}">Referred Customers</a>.
                    &middot; Program <strong>{{ !$program->enabled ? 'off' : $program->status }}</strong>,
                    &#8358;{{ number_format((float) $program->budget_paid, 0) }} paid,
                    &#8358;{{ number_format($program->remaining(), 0) }} remaining.
                </p>
            @else
                <p class="text-muted">The program has no launch date yet, so no signups are eligible.</p>
            @endif

            <div class="box box-default">
                <div class="box-body">
                    <div style="margin-bottom:12px;">
                        @foreach ($tabs as $key => $tab)
                            <a href="{{ route('admin.referrals.signups', array_filter(['status' => $key, 'search' => $search])) }}"
                                class="btn btn-sm btn-{{ (string) $status === (string) $key ? $tab['cls'] : 'default' }}">
                                {{ $tab['label'] }}
                                @if ($key === '')
                                    <span class="badge">{{ $counts->sum() }}</span>
                                @elseif (isset($counts[$key]))
                                    <span class="badge">{{ $counts[$key] }}</span>
                                @endif
                            </a>
                        @endforeach

                        <form method="GET" class="form-inline pull-right">
                            <input type="hidden" name="status" value="{{ $status }}">
                            <input type="text" name="search" value="{{ $search }}" class="form-control input-sm"
                                placeholder="Name, phone, email, reference">
                            <button class="btn btn-sm btn-default"><i class="fa fa-search"></i></button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>Joined</th>
                                    <th>Customer</th>
                                    <th>Funded so far</th>
                                    <th>Signup bonus</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($signups as $row)
                                    @php
                                        $total = $row->funded;
                                        $s = $row->signup_status;
                                    @endphp
                                    <tr>
                                        <td>{{ \Illuminate\Support\Carbon::parse($row->created_at)->format('d M Y H:i') }}
                                        </td>
                                        <td>{{ $row->name ?: '#' . $row->id }}<br><small
                                                class="text-muted">{{ $row->phone }}</small></td>
                                        <td>
                                            &#8358;{{ number_format($total, 2) }}
                                            @if ($threshold > 0)
                                                <small class="text-muted">of
                                                    &#8358;{{ number_format($threshold, 0) }}</small>
                                            @endif
                                        </td>
                                        <td style="max-width:260px;">
                                            @if ($s)
                                                <span
                                                    class="label label-{{ $rewardCls[$s] ?? 'default' }}">{{ $rewardLabel[$s] ?? $s }}</span>
                                                &#8358;{{ number_format((float) $row->signup_amount, 2) }}
                                                @if ($row->signup_paid_at)
                                                    <br><small
                                                        class="text-muted">{{ \Illuminate\Support\Carbon::parse($row->signup_paid_at)->format('d M Y H:i') }}</small>
                                                @elseif ($s === 'failed')
                                                    <br><small>{{ $row->signup_attempts }} attempt(s)</small>
                                                    @if ($row->signup_error)
                                                        <br><small
                                                            class="text-danger">{{ \Illuminate\Support\Str::limit($row->signup_error, 140) }}</small>
                                                    @endif
                                                @endif
                                            @else
                                                <span class="label label-{{ $row->outcome['cls'] }}">{{ $row->outcome['label'] }}</span>
                                                @if ($row->outcome['reason'])
                                                    <br><small class="text-muted">{{ $row->outcome['reason'] }}</small>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No eligible signups yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $signups->links() }}
                </div>
            </div>
        </section>
    </div>
@endsection

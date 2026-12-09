@extends('layouts.admin')

@section('page-title', 'Referred Customers')

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1>
                Referred Customers
                {{-- <a href="{{ route('admin.referrals.signups') }}" class="btn btn-default btn-sm pull-right">
                <i class="fa fa-gift"></i> Signup Bonuses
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

            @if ($program)
                <p class="text-muted">
                    A referred customer qualifies once their successful inward and Rex-to-Rex transfers reach
                    &#8358;{{ number_format($threshold, 0) }}, while the program is open and within the bonus period.
                    Both rewards are then paid together.
                </p>
            @endif

            <div class="box box-default">
                <div class="box-body">
                    <div style="margin-bottom:12px;">
                        @foreach ($tabs as $key => $tab)
                            <a href="{{ route('admin.referrals.referred', array_filter(['status' => $key, 'search' => $search])) }}"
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
                                placeholder="Name, phone, email, code">
                            <button class="btn btn-sm btn-default"><i class="fa fa-search"></i></button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>Referred</th>
                                    <th>Customer</th>
                                    <th>Referred by</th>
                                    <th>Funded so far</th>
                                    <th>Customer reward</th>
                                    <th>Referrer reward</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($referred as $row)
                                    @php
                                        $total = $row->funded;
                                        $hasReward = $row->signup_status || $row->referral_status;
                                    @endphp
                                    <tr>
                                        <td>{{ \Illuminate\Support\Carbon::parse($row->referred_at ?? $row->created_at)->format('d M Y H:i') }}
                                        </td>
                                        <td>{{ $row->name ?: '#' . $row->id }}<br><small
                                                class="text-muted">{{ $row->phone }}</small></td>
                                        <td>{{ $row->referrer_name ?: '#' . $row->referrer_id }}<br>
                                            <small class="text-muted">{{ $row->referrer_phone }}@if ($row->referred_by_code)
                                                    · code {{ $row->referred_by_code }}
                                                @endif
                                            </small>
                                        </td>
                                        <td>
                                            &#8358;{{ number_format($total, 2) }}
                                            @if ($threshold > 0)
                                                <small class="text-muted">of
                                                    &#8358;{{ number_format($threshold, 0) }}</small>
                                            @endif
                                        </td>
                                        @if ($hasReward)
                                            @foreach (['signup', 'referral'] as $type)
                                                @php($s = $row->{$type . '_status'})
                                                <td>
                                                    @if ($s)
                                                        <span
                                                            class="label label-{{ $rewardCls[$s] ?? 'default' }}">{{ $rewardLabel[$s] ?? $s }}</span>
                                                        &#8358;{{ number_format((float) $row->{$type . '_amount'}, 2) }}
                                                        @if ($row->{$type . '_paid_at'})
                                                            <br><small
                                                                class="text-muted">{{ \Illuminate\Support\Carbon::parse($row->{$type . '_paid_at'})->format('d M Y H:i') }}</small>
                                                        @elseif ($s === 'failed' && $row->{$type . '_error'})
                                                            <br><small
                                                                class="text-danger">{{ \Illuminate\Support\Str::limit($row->{$type . '_error'}, 100) }}</small>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">&mdash;</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        @else
                                            <td>
                                                <span class="label label-{{ $row->outcome['cls'] }}">{{ $row->outcome['label'] }}</span>
                                                @if ($row->outcome['reason'])
                                                    <br><small class="text-muted">{{ $row->outcome['reason'] }}</small>
                                                @endif
                                            </td>
                                            <td><span class="text-muted">&mdash;</span></td>
                                        @endif
                                    </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No referred customers yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{ $referred->links() }}
                    </div>
                </div>
            </section>
        </div>
    @endsection

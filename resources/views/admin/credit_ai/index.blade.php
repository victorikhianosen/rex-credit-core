@extends('layouts.admin')

@section('page-title') Credit AI @endsection

@push('page-script')
<style>
    .ca-stat { font-size: 24px; font-weight: 700; line-height: 1.1; }
    .ca-label { font-size: 11px; color: #888; text-transform: uppercase; display: block; }
    .ca-badge { padding: 2px 8px; border-radius: 10px; color: #fff; font-size: 11px; white-space: nowrap; }
    .ca-champion { background: #27ae60; } .ca-candidate { background: #2980b9; } .ca-retired { background: #95a5a6; }
    .ca-warn { color: #c0392b; }
    .ca-muted { color: #888; font-size: 12px; }
</style>
@endpush

@php
    $pct = fn ($v) => $v === null ? '—' : number_format($v * 100, 1).'%';
@endphp

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Credit AI <small>how the underwriting model is learning</small></h1>
        <ol class="breadcrumb">
            <li><a href="/admin/index"><i class="fa fa-home"></i> Admin</a></li>
            <li class="active">Credit AI</li>
        </ol>
    </section>

    <section class="content">
        @if(session('message'))<div class="alert alert-success">{{ session('message') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        @unless(config('credit_ai.enabled'))
            <div class="alert alert-warning">Credit AI is switched off (CREDIT_AI_ENABLED=false). Memos cannot be generated.</div>
        @endunless

        <div class="row">
            <div class="col-sm-3"><div class="box box-solid"><div class="box-body">
                <span class="ca-label">Risk model in use</span>
                <div class="ca-stat">{{ $report['model']['version'] ?? 'Expert scorecard' }}</div>
                <span class="ca-muted">{{ $report['model']['kind'] }}</span>
            </div></div></div>
            <div class="col-sm-3"><div class="box box-solid"><div class="box-body">
                <span class="ca-label">Gini on matured loans</span>
                <div class="ca-stat">{{ $report['gini'] ?? '—' }}</div>
                <span class="ca-muted">{{ $report['matured_assessed'] }} assessed loans matured</span>
            </div></div></div>
            <div class="col-sm-3"><div class="box box-solid"><div class="box-body">
                <span class="ca-label">Officers agree with AI</span>
                <div class="ca-stat">{{ $pct($report['agreement_rate']) }}</div>
                <span class="ca-muted">{{ $report['decisions'] }} decisions, last 12 months</span>
            </div></div></div>
            <div class="col-sm-3"><div class="box box-solid"><div class="box-body">
                <span class="ca-label">Learning data</span>
                <div class="ca-stat">{{ (int) ($labels['mature']->n ?? 0) }} <small>mature</small></div>
                <span class="ca-muted">{{ (int) ($labels['mature']->bad ?? 0) }} bad · {{ (int) ($labels['immature']->n ?? 0) }} still maturing · {{ $evalCases }} verified eval cases</span>
            </div></div></div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="box">
                    <div class="box-header with-border"><h3 class="box-title">Bad rate by risk grade</h3></div>
                    <div class="box-body">
                        <table class="table table-condensed">
                            <thead><tr><th>Grade</th><th class="text-right">Assessed</th><th class="text-right">Matured</th><th class="text-right">Bad</th><th class="text-right">Bad rate</th></tr></thead>
                            <tbody>
                            @forelse($report['by_grade'] as $grade => $g)
                                <tr><td>{{ $grade }}</td><td class="text-right">{{ $g['assessed'] }}</td><td class="text-right">{{ $g['matured'] }}</td><td class="text-right">{{ $g['bad'] }}</td><td class="text-right">{{ $pct($g['bad_rate']) }}</td></tr>
                            @empty
                                <tr><td colspan="5" class="ca-muted">No AI assessments yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        @unless($report['grades_rank_risk'])
                            <p class="ca-warn"><i class="fa fa-warning"></i> Bad rates do not rise from A to E — the model is not ranking risk correctly.</p>
                        @endunless
                        <p class="ca-muted">Drift (PSI, last 3 months vs training): {{ $report['psi_recent_vs_training'] ?? 'n/a' }} — under 0.1 stable, over 0.25 the applicant mix has shifted.</p>
                    </div>
                </div>

                <div class="box">
                    <div class="box-header with-border"><h3 class="box-title">When officers overrode the AI</h3></div>
                    <div class="box-body">
                        <table class="table table-condensed">
                            <thead><tr><th></th><th class="text-right">Loans</th><th class="text-right">Matured</th><th class="text-right">Bad rate</th></tr></thead>
                            <tbody>
                                <tr><td>Approved although AI said Decline</td><td class="text-right">{{ $report['approved_against_ai']['loans'] }}</td><td class="text-right">{{ $report['approved_against_ai']['matured'] }}</td><td class="text-right">{{ $pct($report['approved_against_ai']['bad_rate']) }}</td></tr>
                                <tr><td>Approved in line with AI</td><td class="text-right">{{ $report['approved_with_ai']['loans'] }}</td><td class="text-right">{{ $report['approved_with_ai']['matured'] }}</td><td class="text-right">{{ $pct($report['approved_with_ai']['bad_rate']) }}</td></tr>
                            </tbody>
                        </table>
                        @if($report['override_reasons'])
                            <p class="ca-muted">Override reasons:
                                @foreach($report['override_reasons'] as $reason => $n){{ config("credit_ai.override_reasons.{$reason}", $reason) }} ({{ $n }})@if(!$loop->last), @endif @endforeach
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="box">
                    <div class="box-header with-border"><h3 class="box-title">Risk models</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-condensed">
                            <thead><tr><th>Version</th><th>Status</th><th class="text-right">Rows / bad</th><th class="text-right">OOT Gini</th><th class="text-right">Scorecard Gini</th><th></th></tr></thead>
                            <tbody>
                            @forelse($models as $m)
                                <tr>
                                    <td>{{ $m->version }}<br><span class="ca-muted">{{ \Carbon\Carbon::parse($m->created_at)->format('d M Y') }}</span></td>
                                    <td><span class="ca-badge ca-{{ $m->status }}">{{ $m->status }}</span></td>
                                    <td class="text-right">{{ $m->metrics['rows'] ?? '—' }} / {{ $m->metrics['bads'] ?? '—' }}</td>
                                    <td class="text-right">{{ $m->metrics['oot_gini'] ?? '—' }}</td>
                                    <td class="text-right">{{ $m->metrics['scorecard_oot_gini'] ?? '—' }}</td>
                                    <td>
                                        @if($m->status === 'candidate')
                                            <form method="POST" action="{{ route('credit-ai.promote', $m->id) }}" onsubmit="return confirm('Make this model the champion? New assessments will use it.')">@csrf<button class="btn btn-xs btn-success">Promote</button></form>
                                        @endif
                                    </td>
                                </tr>
                                @foreach($m->warnings as $w)<tr><td colspan="6" class="ca-warn" style="border-top:0"><i class="fa fa-warning"></i> {{ $w }}</td></tr>@endforeach
                            @empty
                                <tr><td colspan="6" class="ca-muted">No trained model yet — assessments use the expert scorecard. Train with <code>php artisan credit:train-model</code> once enough loans have matured.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="box">
                    <div class="box-header with-border"><h3 class="box-title">Model routing (OpenRouter)</h3></div>
                    <div class="box-body">
                        @foreach($routing as $task => $r)
                            <p><strong>{{ str_replace('_', ' ', $task) }}</strong>: {{ implode(' → ', $r['order']) ?: 'none configured' }}</p>
                            @if($r['ranking'])
                                <table class="table table-condensed ca-muted">
                                    <tr><th>Model</th><th class="text-right">Eval score</th><th class="text-right">Avg cost</th><th class="text-right">Value score</th></tr>
                                    @foreach($r['ranking'] as $model => $rank)
                                        <tr><td>{{ $model }}</td><td class="text-right">{{ $rank['score'] }}</td><td class="text-right">{{ $rank['avg_cost_usd'] === null ? '—' : '$'.number_format($rank['avg_cost_usd'], 4) }}</td><td class="text-right">{{ $rank['adjusted'] }}</td></tr>
                                    @endforeach
                                </table>
                            @endif
                        @endforeach
                        <p class="ca-muted">Compare models with <code>php artisan credit:evaluate memo --model=… --model=…</code>; routing then prefers the best result for the cost.</p>
                    </div>
                </div>

                <div class="box">
                    <div class="box-header with-border"><h3 class="box-title">AI spend, last 30 days</h3></div>
                    <div class="box-body">
                        <table class="table table-condensed">
                            <thead><tr><th>Task</th><th>Model</th><th class="text-right">Calls</th><th class="text-right">Cost</th><th class="text-right">Avg time</th><th class="text-right">Errors</th></tr></thead>
                            <tbody>
                            @forelse($spend as $s)
                                <tr><td>{{ $s->task }}</td><td>{{ $s->model_used ?? '—' }}</td><td class="text-right">{{ $s->calls }}</td><td class="text-right">${{ number_format((float) $s->cost, 2) }}</td><td class="text-right">{{ round($s->ms / 1000, 1) }}s</td><td class="text-right">{{ $s->errors }}</td></tr>
                            @empty
                                <tr><td colspan="6" class="ca-muted">No calls yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        <p class="ca-muted">Average cost per assessment: ${{ number_format($report['avg_cost_per_assessment_usd'], 4) }} · average section rating: {{ $report['avg_section_rating'] ?? 'n/a' }}/5</p>
                    </div>
                </div>

                <a href="{{ route('credit-ai.knowledge') }}" class="btn btn-default"><i class="fa fa-book"></i> Credit knowledge base</a>
            </div>
        </div>
    </section>
</div>
@endsection

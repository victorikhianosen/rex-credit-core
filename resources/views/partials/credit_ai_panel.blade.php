{{--
    Credit AI assessment panel on the memo page: what the system computed
    (grade, PD, recommendation, policy, figures), what it drew on (comparable
    cases, knowledge), the version history, officer ratings and fact checks.
    Expects: $assessment, $risk, $versions, $facts, $factSources, $comparables,
    $knowledge, $canVerifyFacts, $loan (see UserController::viewCreditAssessmentMemo).
--}}
@if (!empty($assessment))
@php
    $naira = fn ($v) => $v === null ? '—' : '₦'.number_format((float) $v, 2);
    $recClass = ['Approve' => 'ai-ok', 'Conditional Approval' => 'ai-warn', 'Decline' => 'ai-bad'][$risk['recommendation'] ?? ''] ?? '';
    $calc = $risk['calc'] ?? [];
    $figures = [
        'Loan amount' => $naira($calc['loan_amount'] ?? null),
        'LPO / invoice value' => $naira($calc['contract_total'] ?? null),
        'Loan to LPO / invoice' => isset($calc['loan_to_contract_pct']) ? $calc['loan_to_contract_pct'].'%' : '—',
        'New liability (P+I)' => $naira($calc['new_liability_pi'] ?? null),
        'Total RexCredit liability' => $naira($calc['total_rex_liability'] ?? null),
        'Income buffer' => isset($calc['income_buffer']) ? $naira($calc['income_buffer']).' ('.($calc['income_buffer_pct'] ?? '—').'%)' : '—',
        'Average monthly cash flow' => $naira($calc['avg_monthly_cash_flow'] ?? null),
        'Monthly cash-flow coverage' => isset($calc['cashflow_coverage_x']) ? $calc['cashflow_coverage_x'].'×' : '—',
        'Collateral coverage' => isset($calc['collateral_coverage_pct']) ? $calc['collateral_coverage_pct'].'%' : '—',
    ];
    $memoSections = ['Overall memo', 'Description of obligor', 'Investment plan', 'Projected cash flow', 'Bank statement analysis', 'Security / collateral', 'Risk assessment', 'Recommendation'];
@endphp

<style>
    .ai-panel { background: #fff; border: 1px solid #e3e8ef; border-radius: 10px; padding: 18px 20px; margin: 0 0 18px; }
    .ai-panel h3 { font-size: 15px; margin: 0 0 10px; text-transform: uppercase; letter-spacing: .04em; color: #4a5568; }
    .ai-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-bottom: 14px; }
    .ai-tile { background: #f7fafc; border-radius: 8px; padding: 10px 12px; }
    .ai-tile b { display: block; font-size: 22px; }
    .ai-tile span { font-size: 11px; color: #718096; text-transform: uppercase; }
    .ai-ok { color: #276749; } .ai-warn { color: #b7791f; } .ai-bad { color: #c53030; }
    .ai-table { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 12px; }
    .ai-table td, .ai-table th { border-bottom: 1px solid #edf2f7; padding: 5px 6px; text-align: left; vertical-align: top; }
    .ai-muted { color: #718096; font-size: 12px; }
    .ai-cols { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px; }
    .ai-pill { display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 11px; background: #edf2f7; margin-right: 4px; }
    .ai-stars button { border: 0; background: none; font-size: 18px; color: #cbd5e0; cursor: pointer; padding: 0 1px; }
    .ai-stars button.on { color: #d69e2e; }
    .ai-facts input, .ai-facts textarea { width: 100%; font-size: 12px; padding: 4px 6px; border: 1px solid #cbd5e0; border-radius: 4px; }
    details.ai-details summary { cursor: pointer; font-weight: 600; margin: 6px 0; }
    @media print { .ai-noprint { display: none !important; } }
</style>

<div class="ai-panel">
    <h3>AI assessment · version {{ $assessment->version }}{{ $assessment->kind === 'officer_edit' ? ' (officer edit'.($assessment->edited_section ? ': '.str_replace('_', ' ', $assessment->edited_section) : '').')' : '' }}</h3>

    <div class="ai-grid">
        <div class="ai-tile"><span>Recommendation</span><b class="{{ $recClass }}">{{ $risk['recommendation'] ?? '—' }}</b></div>
        <div class="ai-tile"><span>Risk grade</span><b>{{ $risk['grade'] ?? '—' }}</b></div>
        <div class="ai-tile"><span>Probability of default</span><b>{{ isset($risk['pd']) ? number_format($risk['pd'] * 100, 1).'%' : '—' }}</b></div>
        <div class="ai-tile"><span>Risk model</span><b style="font-size:15px">{{ ($risk['model']['kind'] ?? '') === 'logistic' ? 'Statistical '.$risk['model']['version'] : 'Expert scorecard' }}</b></div>
    </div>

    @if (!empty($risk['basis']))
        <p><strong>Why:</strong> {{ implode(' · ', $risk['basis']) }}</p>
    @endif
    @if (!empty($risk['reasons']))
        <p class="ai-muted">Main risk drivers: @foreach ($risk['reasons'] as $r)<span class="ai-pill">{{ str_replace('_', ' ', $r) }}</span>@endforeach</p>
    @endif
    <p class="ai-muted">The recommendation is computed from credit policy and the risk model, not written by the AI. The committee decides.</p>

    <div class="ai-cols">
        <div>
            <h3>Policy checks</h3>
            <table class="ai-table">
                @foreach ($risk['policy'] ?? [] as $rule)
                    <tr>
                        <td>{!! $rule['triggered'] ? ($rule['type'] === 'knockout' ? '<span class="ai-bad">✖</span>' : '<span class="ai-warn">!</span>') : ($rule['evaluated'] ? '<span class="ai-ok">✓</span>' : '<span class="ai-muted">–</span>') !!}</td>
                        <td>{{ $rule['text'] }}@if($rule['triggered']) <span class="ai-pill">{{ $rule['type'] }}</span>@endif</td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div>
            <h3>Computed figures</h3>
            <table class="ai-table">
                @foreach ($figures as $label => $value)<tr><td>{{ $label }}</td><td style="text-align:right">{{ $value }}</td></tr>@endforeach
            </table>
            @if (!empty($calc['missing']))<p class="ai-muted">Cannot be computed without: {{ implode(', ', $calc['missing']) }}</p>@endif
        </div>
    </div>

    <div class="ai-cols">
        <div>
            <h3>Comparable past applications</h3>
            @if (empty($comparables))
                <p class="ai-muted">None yet — this grows with every assessed application.</p>
            @else
                <table class="ai-table">
                    @foreach ($comparables as $c)
                        <tr>
                            <td>{{ $c['name'] ?: 'Applicant #'.$c['loan_application_id'] }}<br><span class="ai-muted">{{ $naira($c['amount']) }} · {{ $c['sector'] ?? 'sector n/a' }}</span></td>
                            <td>{{ $c['decided'] ?? '—' }}</td>
                            <td class="{{ ($c['bad'] ?? null) === true ? 'ai-bad' : (($c['bad'] ?? null) === false ? 'ai-ok' : 'ai-muted') }}">{{ $c['outcome'] }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
        <div>
            <h3>Knowledge used</h3>
            @forelse ($knowledge as $k)
                <div><span class="ai-pill">{{ $k->kind }}</span>{{ $k->title }}</div>
            @empty
                <p class="ai-muted">No knowledge-base entries matched this application.</p>
            @endforelse
        </div>
    </div>

    <div class="ai-noprint">
        <details class="ai-details">
            <summary>Rate this memo</summary>
            <p class="ai-muted">Ratings decide which prompt and model changes are kept.</p>
            <table class="ai-table" id="aiRatings">
                @foreach ($memoSections as $section)
                    <tr data-section="{{ \Illuminate\Support\Str::slug($section, '_') }}">
                        <td>{{ $section }}</td>
                        <td class="ai-stars">@for ($i = 1; $i <= 5; $i++)<button type="button" data-rating="{{ $i }}" title="{{ $i }} / 5">★</button>@endfor</td>
                        <td class="ai-muted ai-rated"></td>
                    </tr>
                @endforeach
            </table>
        </details>

        <details class="ai-details" @if(session('success')) open @endif>
            <summary>Facts the assessment used{{ $featureSet && $featureSet->facts_verified ? ' — verified' : ' — please verify' }}</summary>
            @if (session('success'))<p class="ai-ok">{{ session('success') }}</p>@endif
            <form method="POST" action="/credit-assessment-memo/{{ $loan->id }}/facts" class="ai-facts">
                @csrf
                <table class="ai-table">
                    @foreach (\App\Services\CreditAi\FactExtractor::FACTS as $key => [$type, $description])
                        @php
                            $value = $facts[$key] ?? null;
                            $display = is_array($value) ? implode("\n", array_map(fn ($v) => is_array($v) ? json_encode($v) : $v, $value)) : (is_bool($value) ? ($value ? 'yes' : 'no') : $value);
                            $source = $factSources[$key]['source'] ?? ($factSources['_all']['source'] ?? null);
                        @endphp
                        <tr>
                            <td style="width:38%">{{ $description }}<br><span class="ai-muted">{{ $source ? 'from '.$source : 'not found' }}</span></td>
                            <td>
                                @if (!$canVerifyFacts)
                                    {{ $display === null || $display === '' ? '—' : $display }}
                                @elseif ($type === 'list')
                                    <textarea name="facts[{{ $key }}]" rows="2" placeholder="one per line">{{ $display }}</textarea>
                                @else
                                    <input name="facts[{{ $key }}]" value="{{ $display }}" placeholder="{{ $type === 'boolean' ? 'yes / no' : '' }}">
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
                @if ($canVerifyFacts)
                    <button type="submit" class="btn-action">Confirm facts and recompute</button>
                    <span class="ai-muted">Recomputes figures, policy and risk without calling the AI, and adds this application to the evaluation set.</span>
                @endif
            </form>
        </details>

        <details class="ai-details">
            <summary>Version history ({{ $versions->count() }})</summary>
            <table class="ai-table">
                @foreach ($versions as $v)
                    <tr>
                        <td><a href="?version={{ $v->version }}">v{{ $v->version }}</a>@if ($v->version === $assessment->version) <span class="ai-pill">viewing</span>@endif</td>
                        <td>{{ $v->kind === 'ai' ? 'AI draft' : 'Officer edit'.($v->edited_section ? ' — '.str_replace('_', ' ', $v->edited_section) : '') }}</td>
                        <td class="ai-muted">{{ $v->model_used ?? '' }}{{ $v->cost_usd !== null ? ' · $'.number_format((float) $v->cost_usd, 4) : '' }}</td>
                        <td class="ai-muted">{{ \Carbon\Carbon::parse($v->created_at)->format('d M Y H:i') }}</td>
                    </tr>
                @endforeach
            </table>
        </details>
    </div>
</div>

<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    document.querySelectorAll('#aiRatings tr').forEach(function (row) {
        row.querySelectorAll('button[data-rating]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var rating = parseInt(btn.dataset.rating, 10);
                var comment = rating <= 2 ? (window.prompt('What was wrong with this section? (optional)') || '') : '';
                fetch('/credit-assessment-memo/{{ $loan->id }}/feedback', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    body: JSON.stringify({assessment_id: {{ $assessment->id }}, section: row.dataset.section, rating: rating, comment: comment})
                }).then(function (r) {
                    row.querySelectorAll('button[data-rating]').forEach(function (b) { b.classList.toggle('on', parseInt(b.dataset.rating, 10) <= rating); });
                    row.querySelector('.ai-rated').textContent = r.ok ? 'saved' : 'not saved';
                });
            });
        });
    });
})();
</script>
@endif

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Credit Assessment Memo - Loan #{{ $loan->id }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Merriweather:wght@300;400;700&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary: #1e40af;
            --primary-dark: #1e3a8a;
            --secondary: #64748b;
            --success: #059669;
            --warning: #d97706;
            --danger: #dc2626;
            --ink: #0f172a;
            --muted: #64748b;
            --paper: #ffffff;
            --bg-light: #f8fafc;
            --border: #e2e8f0;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            color: var(--ink);
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        header {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            color: #fff;
            padding: 32px 24px;
            box-shadow: var(--shadow-lg);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header-title {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            margin: 0 0 8px 0;
        }

        .header-subtitle {
            font-size: 1rem;
            opacity: 0.9;
            margin: 0;
            font-weight: 400;
        }

        .container-main {
            max-width: 1200px;
            margin: -20px auto 60px;
            padding: 0 20px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .meta-card {
            background: var(--paper);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            box-shadow: var(--shadow-md);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .meta-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .meta-label {
            color: var(--muted);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .meta-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 4px;
            line-height: 1.2;
        }

        .meta-info {
            color: var(--secondary);
            font-size: 0.875rem;
            margin-top: 8px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            margin-top: 8px;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .toolbar {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-bottom: 20px;
        }

        .btn-action {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            border: 2px solid var(--primary);
            background: var(--paper);
            color: var(--primary);
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: var(--shadow-sm);
        }

        .btn-action:hover {
            background: var(--primary);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .memo-paper {
            background: var(--paper);
            border-radius: 16px;
            padding: 48px;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--border);
        }

        .memo-content {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 1rem;
            line-height: 1.8;
            color: var(--ink);
        }

        .memo-content h1 {
            color: var(--primary-dark);
            font-size: 2.25rem;
            font-weight: 700;
            margin: 0 0 32px 0;
            padding-bottom: 16px;
            border-bottom: 4px solid var(--primary);
            letter-spacing: -0.025em;
        }

        .memo-content h2 {
            color: var(--primary);
            font-size: 1.75rem;
            font-weight: 700;
            margin: 48px 0 24px 0;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--border);
            letter-spacing: -0.025em;
        }

        .memo-content h3 {
            color: var(--ink);
            font-size: 1.375rem;
            font-weight: 600;
            margin: 32px 0 16px 0;
        }

        .memo-content h4 {
            color: var(--ink);
            font-size: 1.125rem;
            font-weight: 600;
            margin: 24px 0 12px 0;
        }

        .memo-content p {
            margin: 16px 0;
            text-align: justify;
            font-size: 1rem;
        }

        .memo-content p {
            margin: 16px 0;
            text-align: justify;
            font-size: 1rem;
        }

        .memo-content strong {
            color: var(--ink);
            font-weight: 700;
        }

        .memo-content em {
            font-style: italic;
            color: var(--secondary);
        }

        .memo-content ul,
        .memo-content ol {
            margin: 20px 0;
            padding-left: 32px;
        }

        .memo-content li {
            margin: 10px 0;
            line-height: 1.7;
        }

        .memo-content ul li {
            list-style-type: disc;
        }

        .memo-content table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin: 28px 0;
            background: var(--paper);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border);
            font-family: 'Inter', sans-serif;
        }

        .memo-content thead {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }

        .memo-content th {
            color: white;
            padding: 16px 20px;
            text-align: left;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .memo-content td {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            color: var(--ink);
            font-size: 0.938rem;
        }

        .memo-content tbody tr:last-child td {
            border-bottom: none;
        }

        .memo-content tbody tr {
            transition: background-color 0.2s;
        }

        .memo-content tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .memo-content tbody tr:hover {
            background: #f1f5f9;
        }

        .memo-content hr {
            border: none;
            border-top: 2px solid var(--border);
            margin: 40px 0;
        }

        .memo-content blockquote {
            border-left: 4px solid var(--primary);
            background: var(--bg-light);
            padding: 16px 20px;
            margin: 24px 0;
            border-radius: 0 8px 8px 0;
            font-style: italic;
            color: var(--secondary);
        }

        .memo-content code {
            background: var(--bg-light);
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.875em;
            color: var(--danger);
        }

        .memo-content pre {
            background: var(--ink);
            color: #fff;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            margin: 24px 0;
        }

        .memo-content pre code {
            background: none;
            color: inherit;
            padding: 0;
        }

        .memo-empty {
            text-align: center;
            padding: 80px 20px;
            color: var(--muted);
            font-style: italic;
            font-size: 1.125rem;
        }

        @media print {
            body {
                background: white;
            }

            header,
            .toolbar {
                display: none;
            }

            .container-main {
                margin: 0;
                padding: 0;
            }

            .meta-card {
                box-shadow: none;
                page-break-inside: avoid;
            }

            .memo-paper {
                box-shadow: none;
                border: none;
                padding: 20px;
            }

            .memo-content h2 {
                page-break-after: avoid;
            }

            .memo-content table {
                page-break-inside: avoid;
            }
        }

        .memo-edit-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-left: 10px;
            padding: 2px 10px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary);
            background: transparent;
            border: 1.5px solid var(--primary);
            border-radius: 6px;
            cursor: pointer;
            vertical-align: middle;
            transition: all 0.15s;
            font-family: 'Inter', sans-serif;
        }

        .memo-edit-btn:hover {
            background: var(--primary);
            color: #fff;
        }

        .memo-edit-btn-cell {
            display: block;
            margin-top: 6px;
        }

        .edit-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            z-index: 9000;
            align-items: center;
            justify-content: center;
        }

        .edit-overlay.active {
            display: flex;
        }

        .edit-modal {
            background: #fff;
            border-radius: 14px;
            box-shadow: var(--shadow-xl);
            width: 100%;
            max-width: 680px;
            padding: 32px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-height: 90vh;
        }

        .edit-modal__header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .edit-modal__title {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
        }

        .edit-modal__close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--muted);
            line-height: 1;
            padding: 0;
        }

        .edit-modal__hint {
            font-size: 0.8rem;
            color: var(--muted);
            margin: 0;
        }

        .edit-modal textarea {
            width: 100%;
            min-height: 220px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            padding: 12px;
            font-family: 'Courier New', monospace;
            font-size: 0.875rem;
            line-height: 1.6;
            color: var(--ink);
            resize: vertical;
            outline: none;
            flex: 1;
            overflow-y: auto;
        }

        .edit-modal textarea:focus {
            border-color: var(--primary);
        }

        .edit-modal__footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .btn-save {
            padding: 10px 24px;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-save:hover { background: var(--primary-dark); }
        .btn-save:disabled { opacity: 0.6; cursor: not-allowed; }

        .btn-cancel {
            padding: 10px 20px;
            background: #f1f5f9;
            color: var(--ink);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .edit-modal { padding: 20px 14px; max-height: 95vh; }
        }

        @media (max-width: 768px) {
            .header-title {
                font-size: 1.5rem;
            }

            .memo-paper {
                padding: 24px 16px;
            }

            .memo-content h1 {
                font-size: 1.75rem;
            }

            .memo-content h2 {
                font-size: 1.375rem;
            }

            .memo-content table {
                font-size: 0.875rem;
            }

            .memo-content th,
            .memo-content td {
                padding: 12px 10px;
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="header-content">
            <h1 class="header-title">Credit Assessment Memo</h1>
            <p class="header-subtitle">Comprehensive Credit Analysis & Recommendation Report</p>
        </div>
    </header>

    <div class="container-main">
        <div class="meta-grid">
            <div class="meta-card">
                <div class="meta-label">Business Information</div>
                <div class="meta-value">
                    {{ $businessApplication->business_name ?? $borrower->business_name ?? 'Not provided' }}
                </div>
                <div class="meta-info">
                    <strong>Type:</strong> {{ $businessApplication->business_type ?? 'N/A' }}<br>
                    <strong>RC No:</strong> {{ $businessApplication->cac_regno ?? 'N/A' }}<br>
                    <strong>Address:</strong> {{ $businessApplication->business_address ?? 'N/A' }}
                </div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Loan Request</div>
                <div class="meta-value">₦{{ number_format($loan->loan_amount ?? 0, 2) }}</div>
                <div class="meta-info">
                    <strong>Tenor:</strong> {{ $loan->tenor ?? 'N/A' }} months<br>
                    <strong>Purpose:</strong> {{ $loan->purpose ?? 'Not specified' }}
                </div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Application Details</div>
                <div class="meta-value">#{{ str_pad($loan->id, 6, '0', STR_PAD_LEFT) }}</div>
                <div class="meta-info">
                    <strong>Date:</strong> {{ $loan->created_at ? $loan->created_at->format('M d, Y') : 'N/A' }}
                </div>
                <span class="status-badge status-{{ strtolower($loan->status ?? 'pending') }}">
                    {{ ucfirst($loan->status ?? 'Pending') }}
                </span>
            </div>
        </div>

        <div class="toolbar">
            <button type="button" class="btn-action" onclick="window.print()">
                📄 Print / Save as PDF
            </button>
            <button type="button" class="btn-action" onclick="window.close()">
                ← Back
            </button>
        </div>

        @include('partials.credit_ai_panel')

        <div class="memo-paper">
            @php
                $memoData = is_array($memo) ? $memo : null;

                // Use Laravel's built-in markdown converter
$markdownToHtml = function ($text) {
    if (!$text) {
        return '';
    }

    // Use Laravel's Str::markdown() which uses league/commonmark. The memo is
    // model output that can be steered by uploaded documents, so raw HTML is
    // escaped and javascript:/data: links are refused.
                    return \Illuminate\Support\Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
                };

                $labelize = function ($value) {
                    return ucwords(str_replace(['_', '-'], ' ', (string) $value));
                };
                $formatValue = function ($value) {
                    if (is_bool($value)) {
                        return $value ? 'Yes' : 'No';
                    }
                    if (is_array($value)) {
                        return implode(
                            ', ',
                            array_map(function ($item) {
                                return is_scalar($item) ? (string) $item : json_encode($item);
                            }, $value),
                        );
                    }
                    if ($value === null || $value === '') {
                        return 'Not available';
                    }
                    return (string) $value;
                };
                $sections = [
                    'transaction_summary' => 'Transaction Summary',
                    'obligor_business_overview' => 'Obligor & Business Overview',
                    'transaction_cashflow_analysis' => 'Transaction & Cashflow Analysis',
                    'security_credit_enhancements' => 'Security & Credit Enhancements',
                    'credit_scorecard_outcome' => 'Credit Scorecard Outcome',
                    'recommendation' => 'Recommendation',
                    'approval_signoff' => 'Approval & Sign-Off',
                ];
            @endphp

            @if ($memoData)
                @if (!empty($memoData['raw_memo']))
                    <div class="memo-content">{!! $markdownToHtml($memoData['raw_memo']) !!}</div>
                @else
                    @foreach ($sections as $sectionKey => $sectionTitle)
                        @if (!empty($memoData[$sectionKey]) && is_array($memoData[$sectionKey]))
                            <div class="mb-4">
                                <h3 class="mb-3">{{ $sectionTitle }}</h3>
                                <div class="row">
                                    @foreach ($memoData[$sectionKey] as $field => $value)
                                        <div class="col-md-6 mb-3">
                                            <div class="meta-label">{{ $labelize($field) }}</div>
                                            <div class="meta-value">{{ $formatValue($value) }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach

                    @if (!empty($memoData['key_risks_mitigations']) && is_array($memoData['key_risks_mitigations']))
                        <div class="mb-4">
                            <h3 class="mb-3">Key Risks & Mitigations</h3>
                            <div class="row">
                                @foreach ($memoData['key_risks_mitigations'] as $riskItem)
                                    <div class="col-md-6 mb-3">
                                        <div class="meta-label">Risk</div>
                                        <div class="meta-value">{{ $formatValue($riskItem['risk'] ?? null) }}</div>
                                        <div class="meta-label mt-2">Mitigation</div>
                                        <div class="meta-value">{{ $formatValue($riskItem['mitigation'] ?? null) }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (!empty($memoData['notes']))
                        <div class="mb-4">
                            <h3 class="mb-3">Analyst Notes</h3>
                            <div class="memo-content">{{ $formatValue($memoData['notes']) }}</div>
                        </div>
                    @endif

                    @if (!empty($memoData['sources']) && is_array($memoData['sources']))
                        <div class="mb-4">
                            <h3 class="mb-3">Sources</h3>
                            <div class="row">
                                @foreach ($memoData['sources'] as $fieldPath => $source)
                                    <div class="col-md-6 mb-3">
                                        <div class="meta-label">{{ $labelize($fieldPath) }}</div>
                                        <div class="meta-value">{{ $formatValue($source['source'] ?? null) }}</div>
                                        @if (!empty($source['rationale']))
                                            <div class="text-muted">{{ $formatValue($source['rationale']) }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            @elseif($memo)
                <div class="memo-content">{!! is_string($memo) ? $markdownToHtml($memo) : nl2br(e($memo)) !!}</div>
            @else
                <div class="memo-empty">No credit assessment memo available for this application.</div>
            @endif
        </div>
    </div>

@php
    $memoDataForEdit  = is_array($memo) ? $memo : null;
    $rawMemoForEdit   = $memoDataForEdit['raw_memo'] ?? '';
    $editableSections = [];
    $riskRows         = [];

    if ($rawMemoForEdit) {
        // Description of Obligor — match any heading level, optional number prefix
        if (preg_match('/#{1,6}[^\n]*?description of obligor[^\n]*\n(.*?)(?=\n#{1,6}|\z)/si', $rawMemoForEdit, $m)) {
            $editableSections['description_of_obligor'] = trim($m[1]);
        }

        // All rows in the Risk Assessment & Mitigation table — any heading level
        if (preg_match('/#{1,6}[^\n]*?risk assessment[^\n]*\n(.*?)(?=\n#{1,6}|\z)/si', $rawMemoForEdit, $riskSection)) {
            preg_match_all('/\|\s*([^|\-\n][^|\n]*?)\s*\|\s*([^|\n]*?)\s*\|/i', $riskSection[1], $riskMatches, PREG_SET_ORDER);
            foreach ($riskMatches as $row) {
                $name  = trim($row[1]);
                $value = trim($row[2]);
                if ($name && strtolower($name) !== 'risk' && !preg_match('/^[-:]+$/', $name)) {
                    $riskRows[$name] = $value;
                }
            }
        }

        // Conditions Precedent — bold text or heading
        if (preg_match('/\*{0,2}Conditions Precedent[^\n]*\*{0,2}\s*\n(.*?)(?=\n#{1,6}|\z)/si', $rawMemoForEdit, $m)) {
            $editableSections['conditions_precedent'] = trim($m[1]);
        }
    }
@endphp

@if(auth()->check())
<div class="edit-overlay" id="editOverlay">
    <div class="edit-modal">
        <div class="edit-modal__header">
            <h2 class="edit-modal__title" id="editModalTitle">Edit Section</h2>
            <button class="edit-modal__close" id="editModalClose" title="Close">&#x2715;</button>
        </div>
        <p class="edit-modal__hint">Edit the content below. Use plain text or markdown.</p>
        <input type="hidden" id="editModalSection">
        <input type="hidden" id="editModalRiskName">
        <textarea id="editModalContent" placeholder="Section content..."></textarea>
        <div class="edit-modal__footer">
            <button class="btn-cancel" id="editModalCancel">Cancel</button>
            <button class="btn-save" id="editModalSave">Save Changes</button>
        </div>
    </div>
</div>

<script>
(function () {
    var sections      = @json($editableSections);
    var riskRows      = @json($riskRows);
    var loanId        = {{ $loan->id }};
    var csrf          = document.querySelector('meta[name="csrf-token"]').content;

    var overlay       = document.getElementById('editOverlay');
    var modalTitle    = document.getElementById('editModalTitle');
    var sectionInput  = document.getElementById('editModalSection');
    var riskNameInput = document.getElementById('editModalRiskName');
    var textarea      = document.getElementById('editModalContent');
    var saveBtn       = document.getElementById('editModalSave');

    function openModal(sectionKey, label, content, riskName) {
        modalTitle.textContent = 'Edit: ' + label;
        sectionInput.value     = sectionKey;
        riskNameInput.value    = riskName || '';
        textarea.value         = content || '';
        overlay.classList.add('active');
        textarea.focus();
    }

    function closeModal() {
        overlay.classList.remove('active');
    }

    function createBtn(sectionKey, label, content, riskName, cellMode) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'memo-edit-btn' + (cellMode ? ' memo-edit-btn-cell' : '');
        btn.innerHTML = '&#9998; Edit';
        btn.addEventListener('click', function () {
            openModal(sectionKey, label, content, riskName);
        });
        return btn;
    }

    // Read visible text from siblings up to the next heading
    function siblingText(startEl) {
        var parts = [], sib = startEl.nextElementSibling;
        while (sib && !/^H[1-6]$/.test(sib.tagName)) {
            var t = sib.textContent.trim();
            if (t) parts.push(t);
            sib = sib.nextElementSibling;
        }
        return parts.join('\n\n');
    }

    function init() {
        var memoContent = document.querySelector('.memo-content');
        if (!memoContent) return;

        // ── Description of Obligor ───────────────────────────────────────────
        memoContent.querySelectorAll('h1,h2,h3,h4,h5,h6').forEach(function (el) {
            if (el.textContent.toUpperCase().indexOf('DESCRIPTION OF OBLIGOR') !== -1) {
                var content = (sections.description_of_obligor != null)
                    ? sections.description_of_obligor
                    : siblingText(el);
                el.appendChild(createBtn('description_of_obligor', 'Description of Obligor', content));
            }
        });

        // ── Risk Assessment & Mitigation — one edit button per data row ───────
        var riskHeading = null;
        memoContent.querySelectorAll('h1,h2,h3,h4,h5,h6').forEach(function (el) {
            if (el.textContent.toUpperCase().indexOf('RISK ASSESSMENT') !== -1) riskHeading = el;
        });

        if (riskHeading) {
            var sib = riskHeading.nextElementSibling;
            while (sib) {
                if (/^H[1-6]$/.test(sib.tagName)) break;
                if (sib.tagName === 'TABLE') {
                    sib.querySelectorAll('tr').forEach(function (row) {
                        var cells = row.querySelectorAll('td');
                        if (cells.length < 2) return;
                        var riskName = cells[0].textContent.trim();
                        if (!riskName || riskName.toLowerCase() === 'risk') return;
                        var content = riskRows.hasOwnProperty(riskName)
                            ? riskRows[riskName]
                            : cells[1].textContent.trim();
                        cells[1].appendChild(createBtn(
                            'risk_row', riskName + ' — Mitigating Factors',
                            content, riskName, true
                        ));
                    });
                    break;
                }
                sib = sib.nextElementSibling;
            }
        }

        // ── Conditions Precedent ─────────────────────────────────────────────
        var cpFound = false;
        memoContent.querySelectorAll('strong,h1,h2,h3,h4,h5,h6').forEach(function (el) {
            if (!cpFound && el.textContent.toLowerCase().indexOf('conditions precedent') !== -1) {
                var content = (sections.conditions_precedent != null)
                    ? sections.conditions_precedent
                    : siblingText(el);
                el.insertAdjacentElement('afterend', createBtn(
                    'conditions_precedent', 'Conditions Precedent', content
                ));
                cpFound = true;
            }
        });
    }

    // Run after DOM is ready — works whether script fires before or after DOMContentLoaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }


    // Close handlers
    document.getElementById('editModalClose').addEventListener('click', closeModal);
    document.getElementById('editModalCancel').addEventListener('click', closeModal);
    overlay.addEventListener('click', function (e) { if (e.target === overlay) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

    // Save
    saveBtn.addEventListener('click', function () {
        var section  = sectionInput.value;
        var riskName = riskNameInput.value;
        var content  = textarea.value.trim();
        if (!content) { alert('Content cannot be empty.'); return; }

        saveBtn.disabled    = true;
        saveBtn.textContent = 'Saving…';

        var payload = { section: section, content: content };
        if (section === 'risk_row') payload.risk_name = riskName;

        fetch('/credit-assessment-memo/' + loanId + '/update-section', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN':  csrf,
                'Accept':        'application/json',
            },
            body: JSON.stringify(payload),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                window.location.reload();
            } else {
                alert(data.error || 'Failed to save. Please try again.');
                saveBtn.disabled    = false;
                saveBtn.textContent = 'Save Changes';
            }
        })
        .catch(function () {
            alert('Network error. Please try again.');
            saveBtn.disabled    = false;
            saveBtn.textContent = 'Save Changes';
        });
    });
}());
</script>
@endif

</body>

</html>

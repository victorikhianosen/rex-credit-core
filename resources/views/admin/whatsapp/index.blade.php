@extends('layouts.admin')

@section('page-title')
WhatsApp Bot
@endsection

@section('content')
<div class="content-wrapper">
    @php
        $defaultTemplateComponents = <<<'JSON'
[
  {
    "type": "BODY",
    "text": "Hello {{1}}, your OTP is {{2}}."
  }
]
JSON;
    @endphp

    <section class="content-header">
        <h2>WhatsApp Bot <small>Active conversations &amp; direct messaging</small></h2>
    </section>

    <section class="content">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('error') }}
            </div>
        @endif

        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-file-text-o"></i> Create WhatsApp Message Template</h3>
            </div>
            <div class="box-body">
                <form method="POST" action="{{ route('admin.whatsapp.templates.create') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group {{ $errors->has('name') ? 'has-error' : '' }}">
                                <label>Template Name</label>
                                <input type="text" name="name" class="form-control"
                                       placeholder="payment_reminder_v1"
                                       value="{{ old('name') }}">
                                @error('name')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group {{ $errors->has('category') ? 'has-error' : '' }}">
                                <label>Category</label>
                                <select name="category" class="form-control">
                                    <option value="UTILITY" {{ old('category') === 'UTILITY' ? 'selected' : '' }}>UTILITY</option>
                                    <option value="MARKETING" {{ old('category') === 'MARKETING' ? 'selected' : '' }}>MARKETING</option>
                                    <option value="AUTHENTICATION" {{ old('category') === 'AUTHENTICATION' ? 'selected' : '' }}>AUTHENTICATION</option>
                                </select>
                                @error('category')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group {{ $errors->has('language') ? 'has-error' : '' }}">
                                <label>Language</label>
                                <input type="text" name="language" class="form-control"
                                       placeholder="en_US"
                                       value="{{ old('language', 'en_US') }}">
                                @error('language')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group {{ $errors->has('parameter_format') ? 'has-error' : '' }}">
                                <label>Parameter Format</label>
                                <select name="parameter_format" class="form-control">
                                    <option value="POSITIONAL" {{ old('parameter_format', 'POSITIONAL') === 'POSITIONAL' ? 'selected' : '' }}>POSITIONAL</option>
                                    <option value="NAMED" {{ old('parameter_format') === 'NAMED' ? 'selected' : '' }}>NAMED</option>
                                </select>
                                @error('parameter_format')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group {{ $errors->has('components') ? 'has-error' : '' }}">
                        <label>Components JSON</label>
                        <textarea name="components" class="form-control" rows="10" spellcheck="false" placeholder='[
  {
    "type": "BODY",
    "text": "Hello {{1}}, your OTP is {{2}}."
  }
]'>{{ old('components', $defaultTemplateComponents) }}</textarea>
                        <p class="help-block">Submit a valid JSON array matching Meta template components.</p>
                        @error('components')
                            <span class="help-block">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-warning">
                        <i class="fa fa-upload"></i> Submit Template
                    </button>
                </form>
            </div>
        </div>

        {{-- ── Direct Message Panel ─────────────────────────────────────────── --}}
        @php
            $approvedTemplates = collect($templates ?? [])->filter(fn($t) => strtoupper($t['status'] ?? '') === 'APPROVED')->values();
        @endphp
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-paper-plane"></i> Send Direct WhatsApp Message</h3>
            </div>
            <div class="box-body">
                @if($approvedTemplates->isEmpty())
                    <div class="alert alert-warning">
                        <i class="fa fa-exclamation-triangle"></i>
                        No approved templates found. Create and get a template approved above before sending.
                    </div>
                @else
                <form method="POST" action="{{ route('admin.whatsapp.send') }}" id="sendTemplateForm">
                    @csrf
                    <input type="hidden" name="template_language" id="template_language_input" value="">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('phone') ? 'has-error' : '' }}">
                                <label>Phone Number <span class="text-muted">(e.g. 2348012345678)</span></label>
                                <input type="text" name="phone" id="sendPhone" class="form-control"
                                       placeholder="2348012345678" value="{{ old('phone') }}" required>
                                @error('phone')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group {{ $errors->has('template_name') ? 'has-error' : '' }}">
                                <label>Template</label>
                                <select name="template_name" id="templateSelect" class="form-control" required>
                                    <option value="">— Select a template —</option>
                                    @foreach($approvedTemplates as $tpl)
                                        <option value="{{ $tpl['name'] }}"
                                                data-language="{{ $tpl['language'] ?? 'en_US' }}"
                                                data-components="{{ json_encode($tpl['components'] ?? []) }}"
                                                {{ old('template_name') === $tpl['name'] ? 'selected' : '' }}>
                                            {{ $tpl['name'] }}
                                            <span class="text-muted">({{ $tpl['language'] ?? '' }})</span>
                                        </option>
                                    @endforeach
                                </select>
                                @error('template_name')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3" style="display:flex;align-items:flex-end;padding-bottom:14px;">
                            <button type="submit" class="btn btn-success btn-block">
                                <i class="fa fa-paper-plane"></i> Send
                            </button>
                        </div>
                    </div>

                    {{-- Preview & dynamic parameter inputs --}}
                    <div id="templatePreviewArea" style="display:none;">
                        <div class="form-group">
                            <label>Template Preview</label>
                            <div id="templatePreviewBox"
                                 style="background:#f5f5f5;border:1px solid #ddd;border-radius:4px;padding:12px 16px;white-space:pre-wrap;font-size:13px;min-height:50px;"></div>
                        </div>
                        <div id="templateParamsArea"></div>
                    </div>
                </form>
                @endif
            </div>
        </div>

        {{-- ── Active Conversations Table ───────────────────────────────────── --}}
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-comments"></i> Active Bot Conversations</h3>
                <div class="box-tools pull-right">
                    <span class="badge bg-blue">{{ $conversations->total() }} total</span>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover table-bordered">
                    <thead>
                        <tr>
                            <th>Phone</th>
                            <th>Customer</th>
                            <th>State</th>
                            <th>Pending Action</th>
                            <th>Last Activity</th>
                            <th style="width:160px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($conversations as $conv)
                        <tr>
                            <td>
                                <strong>{{ $conv->phone }}</strong>
                            </td>
                            <td>
                                @if($conv->borrower)
                                    <a href="/borrowers/{{ $conv->borrower->id }}" target="_blank">
                                        {{ $conv->borrower->first_name }} {{ $conv->borrower->last_name }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $stateColors = [
                                        'idle'               => 'default',
                                        'registering'        => 'warning',
                                        'opening_account'    => 'info',
                                        'sending_money'      => 'primary',
                                        'buying_airtime'     => 'success',
                                        'buying_data'        => 'success',
                                        'buying_electricity' => 'success',
                                        'buying_cable_tv'    => 'success',
                                        'awaiting_otp'       => 'danger',
                                    ];
                                    $color = $stateColors[$conv->state] ?? 'default';
                                @endphp
                                <span class="label label-{{ $color }}">{{ $conv->state ?? 'idle' }}</span>
                            </td>
                            <td>
                                {{ $conv->pending_action ?? '—' }}
                            </td>
                            <td>
                                {{ $conv->updated_at ? $conv->updated_at->diffForHumans() : '—' }}
                            </td>
                            <td>
                                {{-- Quick message to this number --}}
                                <button class="btn btn-xs btn-primary"
                                        onclick="openQuickReply('{{ $conv->phone }}')">
                                    <i class="fa fa-reply"></i> Message
                                </button>

                                {{-- Reset session --}}
                                <form method="POST" action="{{ route('admin.whatsapp.clear-session') }}"
                                      style="display:inline;"
                                      onsubmit="return confirm('Reset session for {{ $conv->phone }}?')">
                                    @csrf
                                    <input type="hidden" name="conversation_id" value="{{ $conv->id }}">
                                    <button type="submit" class="btn btn-xs btn-warning">
                                        <i class="fa fa-refresh"></i> Reset
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">No conversations yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($conversations->hasPages())
            <div class="box-footer">
                {{ $conversations->links() }}
            </div>
            @endif
        </div>

        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-inbox"></i> Customer Feedback</h3>
                <div class="box-tools pull-right">
                    <span class="badge bg-gray">{{ $feedbackItems->total() }} total</span>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover table-bordered">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Phone</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Feedback</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($feedbackItems as $item)
                        <tr>
                            <td>{{ $item->created_at ? $item->created_at->diffForHumans() : '—' }}</td>
                            <td><strong>{{ $item->phone }}</strong></td>
                            <td>
                                @if($item->borrower)
                                    {{ trim(($item->borrower->first_name ?? '') . ' ' . ($item->borrower->last_name ?? '')) ?: '—' }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td><span class="label label-default">{{ $item->status }}</span></td>
                            <td style="white-space: pre-wrap;">{{ $item->message }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">No feedback yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($feedbackItems->hasPages())
            <div class="box-footer">
                {{ $feedbackItems->links() }}
            </div>
            @endif
        </div>

    </section>
</div>

{{-- ── Quick Reply Modal ────────────────────────────────────────────────── --}}
<div class="modal fade" id="quickReplyModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-reply"></i> Send Message to <span id="quickReplyPhoneLabel"></span></h4>
            </div>
            <form method="POST" action="{{ route('admin.whatsapp.send-text') }}">
                @csrf
                <input type="hidden" name="phone" id="quickReplyPhone">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="message" id="quickReplyMessage" class="form-control" rows="4"
                                  placeholder="Type your message..." required></textarea>
                    </div>
                    <p class="text-muted" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Free-form messages can only be sent within an active 24-hour conversation window.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-paper-plane"></i> Send
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('page-script')
<script>
function openQuickReply(phone) {
    document.getElementById('quickReplyPhone').value = phone;
    document.getElementById('quickReplyPhoneLabel').textContent = phone;
    document.getElementById('quickReplyMessage').value = '';
    $('#quickReplyModal').modal('show');
}

(function () {
    var select   = document.getElementById('templateSelect');
    var langInput = document.getElementById('template_language_input');
    var previewArea  = document.getElementById('templatePreviewArea');
    var previewBox   = document.getElementById('templatePreviewBox');
    var paramsArea   = document.getElementById('templateParamsArea');

    if (!select) return;

    select.addEventListener('change', function () {
        var opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) {
            previewArea.style.display = 'none';
            previewBox.textContent = '';
            paramsArea.innerHTML = '';
            langInput.value = '';
            return;
        }

        langInput.value = opt.dataset.language || 'en_US';

        var components = [];
        try { components = JSON.parse(opt.dataset.components || '[]'); } catch(e) {}

        // Extract BODY text
        var bodyText = '';
        components.forEach(function(c) {
            if ((c.type || '').toUpperCase() === 'BODY') {
                bodyText = c.text || '';
            }
        });

        previewBox.textContent = bodyText || '(No body text found)';
        previewArea.style.display = 'block';

        // Detect parameters
        var matches = [...new Set((bodyText.match(/\{\{(\d+)\}\}/g) || []))];
        matches.sort(function(a, b) {
            return parseInt(a.replace(/\D/g,'')) - parseInt(b.replace(/\D/g,''));
        });

        paramsArea.innerHTML = '';
        if (matches.length > 0) {
            var heading = document.createElement('p');
            heading.className = 'text-muted';
            heading.style.marginBottom = '6px';
            heading.textContent = 'Fill in the template variables:';
            paramsArea.appendChild(heading);

            var row = document.createElement('div');
            row.className = 'row';

            matches.forEach(function(placeholder, idx) {
                var num = placeholder.replace(/\D/g, '');
                var col = document.createElement('div');
                col.className = 'col-md-4';
                col.innerHTML =
                    '<div class="form-group">' +
                    '  <label>' + placeholder + '</label>' +
                    '  <input type="text" name="template_params[' + idx + ']" class="form-control param-input" ' +
                    '         placeholder="Value for ' + placeholder + '" data-placeholder="' + placeholder + '">' +
                    '</div>';
                row.appendChild(col);
            });

            paramsArea.appendChild(row);

            // Live preview update
            paramsArea.addEventListener('input', function() {
                var filled = bodyText;
                paramsArea.querySelectorAll('.param-input').forEach(function(inp) {
                    var ph = inp.dataset.placeholder;
                    var val = inp.value || ph;
                    filled = filled.split(ph).join(val);
                });
                previewBox.textContent = filled;
            });
        }
    });

    // Restore selection on validation error
    var oldTemplate = "{{ old('template_name') }}";
    if (oldTemplate && select.value === oldTemplate) {
        select.dispatchEvent(new Event('change'));
    }
})();
</script>
@endpush

@extends('layouts.admin')

@section('page-title') Account Number Sequences @endsection

@push('page-script')
<style>
    .seq-progress { height: 10px; border-radius: 4px; background: #e0e0e0; margin-top: 4px; overflow: hidden; }
    .seq-progress-bar { height: 100%; border-radius: 4px; transition: width .3s; }
    .stat-label { font-size: 11px; color: #888; display: block; }
    .stat-val { font-size: 15px; font-weight: 600; }
    .readonly-field { background: #f5f5f5; border: 1px solid #ddd; padding: 6px 10px; border-radius: 4px; font-family: monospace; font-size: 13px; }
</style>
@endpush

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Account Number Sequences</h1>
        <ol class="breadcrumb">
            <li><a href="/admin/index"><i class="fa fa-home"></i> Admin</a></li>
            <li class="active">Account Number Sequences</li>
        </ol>
    </section>

    <section class="content">

        @if(session('message'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('message') }}
            </div>
        @endif

        <div class="row">

            {{-- LEFT: Sequence List --}}
            <div class="{{ ($editing || $creating) ? 'col-sm-8' : 'col-sm-12' }}">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-hashtag"></i> All Sequences</h3>
                        <div class="box-tools pull-right">
                            <span class="badge bg-blue">{{ $sequences->count() }} total</span>
                            &nbsp;
                            <span class="badge bg-green">{{ $sequences->where('is_active', true)->count() }} active</span>
                            &nbsp;
                            <a href="{{ route('admin.account_number_sequences.index') }}?create=1"
                               class="btn btn-xs btn-success" style="margin-top:-2px;">
                                <i class="fa fa-plus"></i> Create
                            </a>
                        </div>
                    </div>
                    <div class="box-body table-responsive" style="padding:0;">
                        <table class="table table-hover" style="margin:0;">
                            <thead>
                                <tr>
                                    <th>Slug</th>
                                    <th>Label</th>
                                    <th>Company</th>
                                    <th>Range</th>
                                    <th style="width:140px;">Used</th>
                                    <th style="width:110px;">Remaining</th>
                                    <th style="width:70px;">Status</th>
                                    <th style="width:110px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sequences as $seq)
                                @php
                                    $pct   = $seq->used_percent;
                                    $color = $pct >= 95 ? '#e74c3c' : ($pct >= 80 ? '#f39c12' : '#27ae60');
                                @endphp
                                <tr>
                                    <td>
                                        <code style="font-size:12px;">{{ $seq->slug }}</code>
                                        @if($seq->is_phone_based)
                                            <br><span class="label label-default" style="font-size:10px;">phone-based</span>
                                        @endif
                                    </td>
                                    <td>{{ $seq->label }}</td>
                                    <td>
                                        @if($seq->company)
                                            {{ $seq->company->company_name }}
                                        @else
                                            <span class="label label-default">Global</span>
                                        @endif
                                    </td>
                                    <td style="font-family:monospace; font-size:12px;">
                                        {{ $seq->range_start }}<br>
                                        <span style="color:#aaa;">→ {{ $seq->range_end }}</span>
                                    </td>
                                    <td>
                                        @if($seq->is_phone_based)
                                            <span class="text-muted">—</span>
                                        @else
                                            <span class="stat-val">{{ number_format($seq->used_count) }}</span>
                                            <span class="stat-label">of {{ number_format($seq->total_count) }} ({{ $pct }}%)</span>
                                            <div class="seq-progress">
                                                <div class="seq-progress-bar" style="width:{{ min($pct,100) }}%; background:{{ $color }};"></div>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($seq->is_phone_based)
                                            <span class="text-muted">—</span>
                                        @else
                                            <strong>{{ number_format($seq->remaining_count) }}</strong>
                                        @endif
                                    </td>
                                    <td>
                                        @if($seq->is_active)
                                            <span class="label label-success">Active</span>
                                        @else
                                            <span class="label label-default">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.account_number_sequences.index') }}?edit={{ $seq->id }}"
                                           class="btn btn-xs btn-info" title="Edit">
                                            <i class="fa fa-pencil"></i> Edit
                                        </a>
                                        @if(! $seq->is_phone_based)
                                        <form method="POST"
                                              action="{{ route('admin.account_number_sequences.reset', $seq) }}"
                                              style="display:inline; margin-top:3px;"
                                              onsubmit="return confirm('Reset last_minted to null for \'{{ $seq->slug }}\'? Next mint will restart from range_start.');">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-warning" title="Reset counter">
                                                <i class="fa fa-refresh"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="box-footer">
                        <small class="text-muted">
                            <i class="fa fa-info-circle"></i>
                            A per-company series overrides the global series with the same slug. Editing <code>range_start</code> / <code>range_end</code> does not affect already-minted numbers.
                        </small>
                    </div>
                </div>
            </div>

            {{-- RIGHT: Edit Form --}}
            @if($editing)
            <div class="col-sm-4">
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-pencil"></i> Edit — <code>{{ $editing->slug }}</code></h3>
                    </div>
                    <form method="POST" action="{{ route('admin.account_number_sequences.update', $editing) }}">
                        @csrf
                        @method('PUT')
                        <div class="box-body">

                            @if($errors->any())
                                <div class="alert alert-danger">
                                    <ul style="margin:0; padding-left:16px;">
                                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="form-group">
                                <label>Slug <small class="text-muted">(read-only)</small></label>
                                <div class="readonly-field">{{ $editing->slug }}</div>
                            </div>

                            <div class="form-group">
                                <label>Company</label>
                                <select name="company_id" class="form-control input-sm">
                                    <option value="">Global (all companies)</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}"
                                            {{ (string) old('company_id', $editing->company_id) === (string) $company->id ? 'selected' : '' }}>
                                            {{ $company->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Attach this series to a company, or leave as global.</small>
                            </div>

                            <div class="form-group">
                                <label>Label</label>
                                <input type="text" name="label" class="form-control input-sm"
                                       value="{{ old('label', $editing->label) }}" required>
                            </div>

                            <div class="form-group">
                                <label>Range Start</label>
                                <input type="number" name="range_start" class="form-control input-sm"
                                       value="{{ old('range_start', $editing->range_start) }}" required
                                       @if($editing->is_phone_based) disabled @endif>
                            </div>

                            <div class="form-group">
                                <label>Range End</label>
                                <input type="number" name="range_end" class="form-control input-sm"
                                       value="{{ old('range_end', $editing->range_end) }}" required
                                       @if($editing->is_phone_based) disabled @endif>
                            </div>

                            <div class="form-group">
                                <label>Pad To (digits)</label>
                                <input type="number" name="pad_to" class="form-control input-sm"
                                       value="{{ old('pad_to', $editing->pad_to) }}" min="1" max="20" required>
                            </div>

                            <div class="form-group">
                                <label>Last Minted <small class="text-muted">(read-only)</small></label>
                                <div class="readonly-field">{{ $editing->last_minted ?? 'None yet' }}</div>
                            </div>

                            @if(! $editing->is_phone_based)
                            <div class="form-group">
                                <label>Stats</label>
                                <div style="background:#f9f9f9; border:1px solid #eee; border-radius:4px; padding:8px 12px; font-size:13px;">
                                    <div><strong>{{ number_format($editing->used_count) }}</strong> used &nbsp;·&nbsp;
                                         <strong>{{ number_format($editing->remaining_count) }}</strong> remaining</div>
                                    <div class="seq-progress" style="margin-top:6px;">
                                        @php $ep = $editing->used_percent; @endphp
                                        <div class="seq-progress-bar"
                                             style="width:{{ min($ep,100) }}%; background:{{ $ep>=95?'#e74c3c':($ep>=80?'#f39c12':'#27ae60') }};"></div>
                                    </div>
                                    <small class="text-muted">{{ $ep }}% consumed</small>
                                </div>
                            </div>
                            @endif

                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control input-sm" rows="2">{{ old('description', $editing->description) }}</textarea>
                            </div>

                            <div class="form-group">
                                <label>
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1"
                                           {{ $editing->is_active ? 'checked' : '' }}>
                                    Active
                                </label>
                            </div>

                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-warning btn-sm">
                                <i class="fa fa-save"></i> Save Changes
                            </button>
                            <a href="{{ route('admin.account_number_sequences.index') }}"
                               class="btn btn-default btn-sm" style="margin-left:6px;">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
            @elseif($creating)
            <div class="col-sm-4">
                <div class="box box-success">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-plus"></i> Create Sequence</h3>
                    </div>
                    <form method="POST" action="{{ route('admin.account_number_sequences.store') }}">
                        @csrf
                        <div class="box-body">

                            @if($errors->any())
                                <div class="alert alert-danger">
                                    <ul style="margin:0; padding-left:16px;">
                                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="form-group">
                                <label>Slug</label>
                                <input type="text" name="slug" class="form-control input-sm"
                                       value="{{ old('slug') }}" required
                                       placeholder="e.g. individual" maxlength="64">
                                <small class="text-muted">Letters, numbers, dashes and underscores. Unique per company.</small>
                            </div>

                            <div class="form-group">
                                <label>Company</label>
                                <select name="company_id" class="form-control input-sm">
                                    <option value="">Global (all companies)</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}"
                                            {{ (string) old('company_id') === (string) $company->id ? 'selected' : '' }}>
                                            {{ $company->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Attach this series to a company, or leave as global.</small>
                            </div>

                            <div class="form-group">
                                <label>Label</label>
                                <input type="text" name="label" class="form-control input-sm"
                                       value="{{ old('label') }}" required>
                            </div>

                            <div class="form-group">
                                <label>Range Start</label>
                                <input type="number" name="range_start" class="form-control input-sm"
                                       value="{{ old('range_start') }}" required min="0">
                            </div>

                            <div class="form-group">
                                <label>Range End</label>
                                <input type="number" name="range_end" class="form-control input-sm"
                                       value="{{ old('range_end') }}" required>
                            </div>

                            <div class="form-group">
                                <label>Pad To (digits)</label>
                                <input type="number" name="pad_to" class="form-control input-sm"
                                       value="{{ old('pad_to', 10) }}" min="1" max="20" required>
                            </div>

                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control input-sm" rows="2">{{ old('description') }}</textarea>
                            </div>

                            <div class="form-group">
                                <label>
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1"
                                           {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                                    Active
                                </label>
                            </div>

                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fa fa-save"></i> Create Sequence
                            </button>
                            <a href="{{ route('admin.account_number_sequences.index') }}"
                               class="btn btn-default btn-sm" style="margin-left:6px;">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
            @endif

        </div>
    </section>
</div>
@endsection

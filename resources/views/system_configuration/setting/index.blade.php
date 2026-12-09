@extends('layouts.admin')

@section('page-title')
    System Configuration
@endsection

@push('page-script')
<style>
    .config-card { background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:16px; margin-bottom:10px; }
    .field-row { display:flex; gap:8px; margin-bottom:8px; align-items:center; }
    .field-row .form-control { flex:1; }
    .field-row .remove-field { flex:0 0 auto; }
</style>
@endpush

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>System Configuration</h1>
        <p style="color:#6b7280; font-size:13px;">
            Configure mobile application parameters instead of hardcoding values. Each configuration has a name and any number of key/value fields, stored as JSON.
        </p>
    </section>

    <section class="content">

        @if(session('message'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('message') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
            </div>
        @endif

        <div class="row">

            {{-- ── Left: existing configurations ── --}}
            <div class="col-md-7">
                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title">Configurations ({{ $configurations->count() }})</h3>
                    </div>
                    <div class="box-body">
                        @if($configurations->isEmpty())
                            <p style="color:#9ca3af; font-size:13px;">No system configurations created yet.</p>
                        @else
                            @foreach($configurations as $config)
                            <div class="config-card">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                                    <div>
                                        <strong>{{ $config->name }}</strong>
                                        <div style="font-size:11px; color:#9ca3af;">{{ count($config->data ?? []) }} field(s)</div>
                                    </div>
                                    <div style="white-space:nowrap;">
                                        <a href="{{ route('system_configuration.edit', $config->id) }}" class="btn btn-xs btn-default">Edit</a>
                                        @canDelete <form method="POST" action="{{ route('system_configuration.destroy', $config->id) }}" style="display:inline;"
                                            onsubmit="return confirm('Delete configuration \'{{ addslashes($config->name) }}\'? This cannot be undone.');">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-danger">Delete</button>
                                        </form> @endcanDelete
                                    </div>
                                </div>
                                @if(!empty($config->data))
                                <table class="table table-condensed" style="font-size:12px; margin-top:10px; margin-bottom:0;">
                                    <thead>
                                        <tr style="background:#f9fafb;">
                                            <th>Key</th>
                                            <th>Value</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($config->data as $key => $value)
                                        <tr>
                                            <td><code>{{ $key }}</code></td>
                                            <td>{{ $value }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @endif
                            </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>

            {{-- ── Right: create/edit form ── --}}
            <div class="col-md-5">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">{{ $editing ? 'Edit Configuration' : 'Add New Configuration' }}</h3>
                    </div>
                    <div class="box-body">
                        <form method="POST" action="{{ $editing ? route('system_configuration.update', $editing->id) : route('system_configuration.store') }}">
                            @csrf

                            <div class="form-group">
                                <label style="font-size:12px; font-weight:600;">Configuration Name <span style="color:red;">*</span></label>
                                <input type="text" name="name" class="form-control input-sm"
                                    placeholder="e.g. Mobile App Parameters"
                                    value="{{ old('name', $editing->name ?? '') }}" required>
                            </div>

                            <label style="font-size:12px; font-weight:600;">Fields <span style="color:red;">*</span></label>
                            <div id="fieldsContainer">
                                @php
                                    $existingData = old('field_keys') ? array_combine(old('field_keys'), old('field_values')) : ($editing->data ?? []);
                                    $existingData = empty($existingData) ? ['' => ''] : $existingData;
                                @endphp
                                @foreach($existingData as $key => $value)
                                <div class="field-row">
                                    <input type="text" name="field_keys[]" class="form-control input-sm" placeholder="Key" value="{{ $key }}">
                                    <input type="text" name="field_values[]" class="form-control input-sm" placeholder="Value" value="{{ $value }}">
                                    <button type="button" class="btn btn-xs btn-danger remove-field" onclick="removeField(this)">&times;</button>
                                </div>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-default btn-xs" onclick="addField()" style="margin-bottom:15px;">
                                <i class="fa fa-plus"></i> Add Field
                            </button>

                            <button type="submit" class="btn btn-primary btn-sm btn-block">
                                <i class="fa fa-{{ $editing ? 'save' : 'plus' }}"></i> {{ $editing ? 'Update Configuration' : 'Add Configuration' }}
                            </button>
                            @if($editing)
                                <a href="{{ route('system_configuration.index') }}" class="btn btn-default btn-sm btn-block">Cancel</a>
                            @endif
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<script>
function addField() {
    var container = document.getElementById('fieldsContainer');
    var row = document.createElement('div');
    row.className = 'field-row';
    row.innerHTML =
        '<input type="text" name="field_keys[]" class="form-control input-sm" placeholder="Key">' +
        '<input type="text" name="field_values[]" class="form-control input-sm" placeholder="Value">' +
        '<button type="button" class="btn btn-xs btn-danger remove-field" onclick="removeField(this)">&times;</button>';
    container.appendChild(row);
}

function removeField(btn) {
    var container = document.getElementById('fieldsContainer');
    if (container.querySelectorAll('.field-row').length > 1) {
        btn.closest('.field-row').remove();
    } else {
        btn.closest('.field-row').querySelectorAll('input').forEach(function (input) {
            input.value = '';
        });
    }
}
</script>
@endsection

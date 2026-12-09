@extends('layouts.admin')

@section('page-title')
Security Questions
@endsection

@section('content')
<div class="content-wrapper">

    <section class="content-header">
        <h1>
            <i class="fa fa-shield"></i> Security Questions
            <small>Manage the questions borrowers choose during registration</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ url('/admin') }}"><i class="fa fa-home"></i> Home</a></li>
            <li class="active">Security Questions</li>
        </ol>
    </section>

    <section class="content">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ $errors->first() }}
            </div>
        @endif

        <div class="row">

            {{-- Add new question --}}
            <div class="col-md-4">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-plus"></i> Add New Question</h3>
                    </div>
                    <form method="POST" action="{{ route('admin.security-questions.store') }}">
                        @csrf
                        <div class="box-body">
                            <div class="form-group {{ $errors->has('question') ? 'has-error' : '' }}">
                                <label>Question Text <span class="text-danger">*</span></label>
                                <textarea name="question" class="form-control" rows="3"
                                    placeholder="e.g. What is your mother's maiden name?"
                                    maxlength="191">{{ old('question') }}</textarea>
                                @if($errors->has('question'))
                                    <span class="help-block">{{ $errors->first('question') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fa fa-save"></i> Add Question
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Question list --}}
            <div class="col-md-8">
                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-list"></i> All Questions</h3>
                        <div class="box-tools pull-right">
                            <span class="badge bg-blue">{{ $questions->count() }} total</span>
                            &nbsp;
                            <span class="badge bg-green">{{ $questions->where('is_active', true)->count() }} active</span>
                        </div>
                    </div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table table-hover table-bordered" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th>Question</th>
                                    <th style="width:90px;">Status</th>
                                    <th style="width:150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($questions as $q)
                                    <tr id="row-{{ $q->id }}" class="{{ $q->is_active ? '' : 'text-muted' }}">
                                        <td>{{ $q->id }}</td>
                                        <td>
                                            {{-- View mode --}}
                                            <span id="text-{{ $q->id }}">{{ $q->question }}</span>

                                            {{-- Edit mode (hidden) --}}
                                            <form id="form-{{ $q->id }}" method="POST"
                                                action="{{ route('admin.security-questions.update', $q) }}"
                                                style="display:none;">
                                                @csrf
                                                @method('PUT')
                                                <div class="input-group">
                                                    <input type="text" name="question"
                                                        class="form-control input-sm"
                                                        value="{{ $q->question }}"
                                                        maxlength="191" required>
                                                    <span class="input-group-btn">
                                                        <button type="submit" class="btn btn-success btn-sm" title="Save">
                                                            <i class="fa fa-check"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-default btn-sm" title="Cancel"
                                                            onclick="cancelEdit({{ $q->id }})">
                                                            <i class="fa fa-times"></i>
                                                        </button>
                                                    </span>
                                                </div>
                                            </form>
                                        </td>
                                        <td>
                                            <span class="label label-{{ $q->is_active ? 'success' : 'default' }}">
                                                {{ $q->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            {{-- Edit button --}}
                                            <button type="button" class="btn btn-xs btn-primary" id="edit-btn-{{ $q->id }}"
                                                onclick="startEdit({{ $q->id }})" title="Edit">
                                                <i class="fa fa-pencil"></i>
                                            </button>

                                            {{-- Toggle active --}}
                                            <form method="POST"
                                                action="{{ route('admin.security-questions.toggle', $q) }}"
                                                style="display:inline;">
                                                @csrf
                                                <button type="submit"
                                                    class="btn btn-xs {{ $q->is_active ? 'btn-warning' : 'btn-success' }}"
                                                    title="{{ $q->is_active ? 'Disable' : 'Enable' }}">
                                                    <i class="fa fa-{{ $q->is_active ? 'toggle-off' : 'toggle-on' }}"></i>
                                                </button>
                                            </form>

                                            {{-- Delete --}}
                                            @canDelete <form method="POST"
                                                action="{{ route('admin.security-questions.destroy', $q) }}"
                                                style="display:inline;"
                                                onsubmit="return confirm('Delete this question? Borrowers who selected it will not be affected, but it will no longer appear for new registrations.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-danger" title="Delete">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form> @endcanDelete
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No security questions yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>
@endsection

@push('script')
<script>
function startEdit(id) {
    document.getElementById('text-' + id).style.display = 'none';
    document.getElementById('form-' + id).style.display = 'block';
    document.getElementById('edit-btn-' + id).style.display = 'none';
}
function cancelEdit(id) {
    document.getElementById('text-' + id).style.display = '';
    document.getElementById('form-' + id).style.display = 'none';
    document.getElementById('edit-btn-' + id).style.display = '';
}
</script>
@endpush

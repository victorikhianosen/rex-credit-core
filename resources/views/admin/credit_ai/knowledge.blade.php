@extends('layouts.admin')

@section('page-title') Credit Knowledge Base @endsection

@php
    $kinds = ['policy' => 'Credit policy', 'sector' => 'Sector note', 'counterparty' => 'Counterparty note', 'lesson' => 'Lesson from a default', 'committee' => 'Committee guidance'];
@endphp

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Credit knowledge base <small>what the memo should know that the data does not say</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('credit-ai.index') }}"><i class="fa fa-line-chart"></i> Credit AI</a></li>
            <li class="active">Knowledge base</li>
        </ol>
    </section>

    <section class="content">
        @if(session('message'))<div class="alert alert-success">{{ session('message') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        <div class="row">
            <div class="col-md-5">
                <div class="box box-primary">
                    <div class="box-header with-border"><h3 class="box-title">{{ $editing ? 'Edit entry' : 'Add an entry' }}</h3></div>
                    <form method="POST" action="{{ route('credit-ai.knowledge.save') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $editing->id ?? '' }}">
                        <div class="box-body">
                            <div class="form-group">
                                <label>Kind</label>
                                <select name="kind" class="form-control">
                                    @foreach($kinds as $value => $label)
                                        <option value="{{ $value }}" @selected(old('kind', $editing->kind ?? '') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Title</label>
                                <input name="title" class="form-control" maxlength="200" required value="{{ old('title', $editing->title ?? '') }}" placeholder="e.g. Lafarge pays LPOs in 60–90 days">
                            </div>
                            <div class="form-group">
                                <label>Note</label>
                                <textarea name="body" class="form-control" rows="7" required placeholder="What a credit analyst should take into account, and why.">{{ old('body', $editing->body ?? '') }}</textarea>
                            </div>
                            <div class="row">
                                <div class="col-sm-6 form-group">
                                    <label>Counterparty <small class="text-muted">(LPO issuer / debtor)</small></label>
                                    <input name="counterparty" class="form-control" value="{{ old('counterparty', $editing->counterparty ?? '') }}" placeholder="e.g. Lafarge">
                                </div>
                                <div class="col-sm-6 form-group">
                                    <label>Sector</label>
                                    <input name="sector" class="form-control" value="{{ old('sector', $editing->sector ?? '') }}" placeholder="e.g. construction">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Tags <small class="text-muted">(comma-separated words that should pull this note in)</small></label>
                                <input name="tags" class="form-control" value="{{ old('tags', $editing ? implode(', ', json_decode((string) $editing->tags, true) ?: []) : '') }}" placeholder="e.g. cement, invoice discounting">
                            </div>
                            <p class="text-muted small">Entries are matched to each application by counterparty, sector and tags, and given to the memo writer. Credit policy entries are always considered.</p>
                        </div>
                        <div class="box-footer">
                            <button class="btn btn-primary">Save</button>
                            @if($editing)<a href="{{ route('credit-ai.knowledge') }}" class="btn btn-default">Cancel</a>@endif
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-md-7">
                <div class="box">
                    <div class="box-header with-border"><h3 class="box-title">Entries</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-condensed">
                            <thead><tr><th>Kind</th><th>Title</th><th>Applies to</th><th></th></tr></thead>
                            <tbody>
                            @forelse($entries as $entry)
                                <tr @unless($entry->active) style="opacity:.5" @endunless>
                                    <td>{{ $kinds[$entry->kind] ?? $entry->kind }}</td>
                                    <td>{{ $entry->title }}<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($entry->body, 120) }}</small></td>
                                    <td><small>{{ implode(' · ', array_filter([$entry->counterparty, $entry->sector, implode(', ', json_decode((string) $entry->tags, true) ?: [])])) ?: 'all applications' }}</small></td>
                                    <td class="text-nowrap">
                                        @if($entry->company_id)
                                            <a href="{{ route('credit-ai.knowledge', ['edit' => $entry->id]) }}" class="btn btn-xs btn-default">Edit</a>
                                            <form method="POST" action="{{ route('credit-ai.knowledge.toggle', $entry->id) }}" style="display:inline">@csrf
                                                <button class="btn btn-xs {{ $entry->active ? 'btn-warning' : 'btn-success' }}">{{ $entry->active ? 'Retire' : 'Restore' }}</button>
                                            </form>
                                        @else
                                            <small class="text-muted">shared</small>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">No entries yet. Start with your credit policy, the counterparties you finance most, and what you learned from your last defaults.</td></tr>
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

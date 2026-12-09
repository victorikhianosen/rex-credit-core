@extends('layouts.admin')

@section('page-title')
DB Explorer - {{ $table }}
@endsection

@section('content')
<div class="content-wrapper">
  @include('partials.search_bar')

  <section class="content-header">
    <h1>DB Explorer <small>{{ $table }}</small></h1>
    <ol class="breadcrumb">
      <li><a href="{{ route('admin.db-explorer.index') }}">DB Explorer</a></li>
      <li class="active">{{ $table }}</li>
    </ol>
  </section>

  <section class="content">
    <div class="box box-info">
      <div class="box-header with-border">
        <div class="row">
          <div class="col-sm-3">
            <a href="{{ route('admin.db-explorer.index') }}" class="btn btn-default">&larr; Back to tables</a>
          </div>
          <div class="col-sm-9">
            <form method="GET" action="{{ route('admin.db-explorer.show', ['table' => $table]) }}" class="form-inline pull-right">
              <div class="form-group">
                <label for="search_col" class="sr-only">Column</label>
                <select name="search_col" id="search_col" class="form-control">
                  <option value="">Column</option>
                  @foreach($columns as $column)
                    <option value="{{ $column }}" @selected($searchColumn === $column)>{{ $column }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group">
                <label for="search_val" class="sr-only">Search value</label>
                <input type="text" name="search_val" id="search_val" value="{{ $searchValue }}" class="form-control" placeholder="Search value">
              </div>
              <div class="form-group">
                <label for="per_page" class="sr-only">Rows per page</label>
                <select name="per_page" id="per_page" class="form-control">
                  @foreach([25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} rows</option>
                  @endforeach
                </select>
              </div>
              <button type="submit" class="btn btn-primary">Search</button>
              <a href="{{ route('admin.db-explorer.show', ['table' => $table]) }}" class="btn btn-default">Clear</a>
            </form>
          </div>
        </div>
      </div>

      <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-striped table-hover table-condensed" id="db-explorer-table" style="cursor:pointer;">
          <thead>
            <tr>
              @foreach($columns as $column)
                @php
                  $nextDir = ($sortBy === $column && $sortDir === 'asc') ? 'desc' : 'asc';
                  $sortUrl = route('admin.db-explorer.show', array_merge(request()->query(), [
                      'table' => $table,
                      'sort_by' => $column,
                      'sort_dir' => $nextDir,
                      'page' => 1,
                  ]));
                @endphp
                <th>
                  <a href="{{ $sortUrl }}" style="color: inherit; text-decoration: none; white-space: nowrap;">
                    {{ $column }}
                    @if($sortBy === $column)
                      <span class="fa fa-sort-{{ $sortDir === 'asc' ? 'asc' : 'desc' }}"></span>
                    @else
                      <span class="fa fa-sort text-muted"></span>
                    @endif
                  </a>
                </th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @forelse($rows as $row)
              @php
                $rowData = [];
                foreach ($columns as $col) {
                    $val = $row->{$col} ?? null;
                    if ($val === null) {
                        $rowData[$col] = null;
                    } elseif (is_bool($val)) {
                        $rowData[$col] = $val ? '1' : '0';
                    } elseif (is_scalar($val)) {
                        $rowData[$col] = (string) $val;
                    } else {
                        $rowData[$col] = json_encode($val);
                    }
                }
              @endphp
              <tr class="db-explorer-row" data-row="{{ json_encode($rowData) }}">
                @foreach($columns as $column)
                  @php
                    $value = $row->{$column} ?? null;
                    $isNull = $value === null;
                    if ($isNull) {
                        $stringValue = '';
                    } elseif (is_bool($value)) {
                        $stringValue = $value ? '1' : '0';
                    } elseif (is_scalar($value)) {
                        $stringValue = (string) $value;
                    } else {
                        $stringValue = json_encode($value);
                    }
                    $isLong = \Illuminate\Support\Str::length($stringValue) > 80;
                    $displayValue = $isLong ? \Illuminate\Support\Str::limit($stringValue, 80) : $stringValue;
                  @endphp
                  <td>
                    @if($isNull)
                      <span class="text-muted">NULL</span>
                    @elseif($isLong)
                      <span class="text-muted text-truncated">{{ $displayValue }}</span>
                    @else
                      {{ $displayValue }}
                    @endif
                  </td>
                @endforeach
              </tr>
            @empty
              <tr>
                <td colspan="{{ max(count($columns), 1) }}" class="text-center text-muted">No rows found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="box-footer clearfix">
        <div class="pull-left text-muted" style="padding-top: 7px;">
          Showing {{ $rows->firstItem() ?: 0 }} to {{ $rows->lastItem() ?: 0 }} of {{ number_format($rows->total()) }} rows
        </div>
        <div class="pull-right" style="display: flex; align-items: center; gap: 15px;">
          @if($rows->lastPage() > 1)
            <form method="GET" action="{{ route('admin.db-explorer.show', ['table' => $table]) }}" class="form-inline">
              @foreach(request()->except(['page']) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
              @endforeach
              <label for="jump_page" class="sr-only">Jump to page</label>
              <div class="input-group input-group-sm" style="width: 160px;">
                <span class="input-group-addon">Page</span>
                <input type="number" name="page" id="jump_page" class="form-control" min="1" max="{{ $rows->lastPage() }}" value="{{ $rows->currentPage() }}">
                <span class="input-group-addon">of {{ $rows->lastPage() }}</span>
              </div>
              <button type="submit" class="btn btn-default btn-sm">Go</button>
            </form>
          @endif
          {{ $rows->links() }}
        </div>
      </div>
    </div>
  </section>
</div>

{{-- Row detail modal --}}
<div class="modal fade" id="rowDetailModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Row Detail &mdash; <small id="modal-table-name">{{ $table }}</small></h4>
      </div>
      <div class="modal-body" style="padding:0;">
        <table class="table table-bordered table-condensed" id="row-detail-table" style="margin:0;">
          <thead>
            <tr>
              <th style="width:220px;background:#f4f4f4;">Field</th>
              <th style="background:#f4f4f4;">Value</th>
            </tr>
          </thead>
          <tbody id="row-detail-body"></tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@push('script')
<script>
$(function () {
    $('#db-explorer-table').on('click', '.db-explorer-row', function () {
        var raw = $(this).data('row');
        var row = (typeof raw === 'string') ? JSON.parse(raw) : raw;
        var tbody = $('#row-detail-body').empty();

        $.each(row, function (field, value) {
            var isNull  = (value === null || value === undefined);
            var display = '';

            if (isNull) {
                display = '<span class="text-muted"><em>NULL</em></span>';
            } else {
                // Pretty-print JSON blobs
                var pretty = value;
                if (typeof value === 'string' && (value.charAt(0) === '{' || value.charAt(0) === '[')) {
                    try { pretty = JSON.stringify(JSON.parse(value), null, 2); } catch (e) {}
                }
                display = $('<pre>').css({
                    margin: 0,
                    whiteSpace: 'pre-wrap',
                    wordBreak: 'break-all',
                    fontSize: '12px',
                    background: 'transparent',
                    border: 'none',
                    padding: 0,
                }).text(pretty)[0].outerHTML;
            }

            tbody.append(
                '<tr>' +
                  '<td style="font-weight:600;vertical-align:top;white-space:nowrap;">' + $('<span>').text(field).html() + '</td>' +
                  '<td>' + display + '</td>' +
                '</tr>'
            );
        });

        $('#rowDetailModal').modal('show');
    });
});
</script>
@endpush
@endsection

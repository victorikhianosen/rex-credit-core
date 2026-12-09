@extends('layouts.admin')

@section('page-title')
DB Explorer
@endsection

@section('content')
<div class="content-wrapper">
  @include('partials.search_bar')

  <section class="content-header">
    <h1>DB Explorer</h1>
  </section>

  <section class="content">
    <div class="box box-info">
      <div class="box-header with-border">
        <div class="row">
          <div class="col-sm-6">
            <h3 class="box-title">Tables</h3>
          </div>
          <div class="col-sm-6">
            <input type="search" id="tableFilter" class="form-control" placeholder="Filter tables">
          </div>
        </div>
      </div>

      <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-striped table-hover">
          <thead>
            <tr>
              <th>Name</th>
              <th class="text-right">Row Count</th>
              <th class="text-right">Column Count</th>
              <th class="text-right">Action</th>
            </tr>
          </thead>
          <tbody id="dbExplorerTables">
            @forelse($tables as $table)
              <tr data-table-name="{{ strtolower($table['name']) }}">
                <td><code>{{ $table['name'] }}</code></td>
                <td class="text-right">{{ number_format($table['row_count']) }}</td>
                <td class="text-right">{{ number_format($table['column_count']) }}</td>
                <td class="text-right">
                  <a href="{{ route('admin.db-explorer.show', ['table' => $table['name']]) }}" class="btn btn-xs btn-primary">
                    Browse
                  </a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="text-center text-muted">No tables found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<script>
  (function () {
    var filter = document.getElementById('tableFilter');
    var rows = document.querySelectorAll('#dbExplorerTables tr[data-table-name]');

    if (!filter) {
      return;
    }

    filter.addEventListener('input', function () {
      var query = filter.value.trim().toLowerCase();

      rows.forEach(function (row) {
        row.style.display = row.getAttribute('data-table-name').indexOf(query) === -1 ? 'none' : '';
      });
    });
  })();
</script>
@endsection

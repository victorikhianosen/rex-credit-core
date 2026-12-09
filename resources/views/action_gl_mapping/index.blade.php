@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')

<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>

@endpush


@section('content')
@php
$activeBranch = activeBranch();
@endphp
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  @include("partials.admin_search")


  <div class="container-fluid searchBar">
    <div class="">
      <h1>Map GL Accounts to Actions</h1>
      <form action="{{ route('gl.mapping.store') }}" method="POST">
        @csrf
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>Action</th>
              <th>Debit GL</th>
              <th>Credit GL</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($actions as $action)
            <tr>
              <td>{{ $action }}</td>
              <td>
                <select name="mappings[{{ $loop->index }}][debit_gl_id]" class="form-control">
                  <option value="">Select Debit GL</option>
                  @foreach ($glAccounts as $gl)
                  <option value="{{ $gl->id }}"
                    {{ optional($mappings->where('action', $action)->first())->debit_gl_id == $gl->id ? 'selected' : '' }}>
                    {{ $gl->code }} - {{ $gl->name }}
                  </option>
                  @endforeach
                </select>
              </td>
              <td>
                <select name="mappings[{{ $loop->index }}][credit_gl_id]" class="form-control">
                  <option value="">Select Credit GL</option>
                  @foreach ($glAccounts as $gl)
                  <option value="{{ $gl->id }}"
                    {{ optional($mappings->where('action', $action)->first())->credit_gl_id == $gl->id ? 'selected' : '' }}>
                    {{ $gl->code }} - {{ $gl->name }}
                  </option>
                  @endforeach
                </select>
              </td>
              <input type="hidden" name="mappings[{{ $loop->index }}][action]" value="{{ $action }}">
            </tr>
            @endforeach
          </tbody>
        </table>
        <button type="submit" class="btn btn-primary">Save Mappings</button>
      </form>
    </div>
  </div>


  @endsection
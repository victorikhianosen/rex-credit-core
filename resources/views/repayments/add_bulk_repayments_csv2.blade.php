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

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
   @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Upload Repayments from CSV file</h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title"><b>Step 2: Select the headings for each column</b></h3>
      </div>
      <form class="form-horizontal" method="post" enctype="multipart/form-data" id="bulk_upload_form">
        @csrf
        <input type="hidden" name="bulk_upload_step" value="3">
        <input type="hidden" name="show_collection_by_column" value="1">
        <input type="hidden" name="show_method_column" value="1">
        <input type="hidden" name="show_loan_number_column" value="1">
        <input type="hidden" name="bulk_upload_branch" value="">
        <input type="hidden" name="bu_id" value="260369">
        <input type="hidden" name="csv_processed" value="1">
        <div class="box-body">
          <div class="well well-sm pre-scrollable">
            <table class="table table-condensed">
              <thead>
                <tr class="bg-gray">
                  <th width="10"><b>Row</b></th>
                  <th>
                    <select class="form-control" name="columns[1]" id="inputColumnHeadings_1" required="">
                      <option value="Ignore">Loan Unique Number</option>
                    </select>
                  </th>
                  <th>
                    <select class="form-control" name="columns[2]" id="inputColumnHeadings_2" required="">
                      <option value="Amount">Amount</option>
                    </select>
                  </th>
                  <th>
                    <select class="form-control" name="columns[3]" id="inputColumnHeadings_3" required="">
                      <option value="Collection Method">Collection Method</option>
                    </select>
                  </th>
                  <th>
                    <select class="form-control" name="columns[4]" id="inputColumnHeadings_4" required="">
                      <option value="Collection Date">Collection Date</option>
                    </select>
                  </th>
                  <th>
                    <select class="form-control" name="columns[5]" id="inputColumnHeadings_5" required="">
                      <option value="Collected By">Collected By</option>
                    </select>
                  </th>
                  <th>
                    <select class="form-control" name="columns[6]" id="inputColumnHeadings_6" required="">
                      <option value="Description">Description</option>
                    </select>
                  </th>
                </tr>
              </thead>
              <tbody>
                @foreach($csv as $key => $data)
                <tr>
                  <td>{{ $key + 1 }}</td>
                  <td>
                    <input type="text" name="row_upload_csv[{{$key+1}}][1]" class="form-control" id="inputRow_1_1" value="{{$data[0]}}">
                  </td>
                  <td>
                    <input type="text" name="row_upload_csv[{{$key+1}}][2]" class="form-control" id="inputRow_1_2" value="{{$data[1]}}">
                  </td>
                  <td>
                    <select class="form-control" name="row_upload_csv[{{$key+1}}][3]" id="inputRow_1_5">
                      <option></option>
                      @foreach(repaymentMethods() as $method)
                      <option @if($data[2] == $method->name) Selected @endif value="{{$method->id}}">{{$method->name}}</option>
                      @endforeach
                    </select>
                  </td>
                  <td>
                    <input type="date" name="row_upload_csv[{{$key+1}}][4]" class="form-control" id="inputRow_1_4" value="{{convertDateCSV($data[3])}}">
                  </td>
                  <td>
                    <!-- <input type="text" name="row_upload_csv[{{$key+1}}][5]" class="form-control" id="inputRow_1_5" value="Jake Copland"> -->
                    <select class="form-control" name="row_upload_csv[{{$key+1}}][5]" id="inputRow_1_5">
                        @foreach($allstaff as $staff)
                        @php 
                        $sname = $staff->first_name . ' '. $staff->last_name;
                        @endphp
                          <option @if($data[4] == $sname) Selected @endif value="{{$staff->id}}">{{$staff->first_name}} {{$staff->last_name}}</option>
                        @endforeach
                    </select>
                  </td>
                  <td>
                    <input type="text" name="row_upload_csv[{{$key+1}}][6]" class="form-control" id="inputRow_1_6" value="{{$data[5]}}">
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="box-footer">
            <button type="button" class="btn btn-default" onclick="parent.location='/repayments/add_bulk_repayments_csv'">Back to Step 1</button>
            <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Checking for errors. Please wait...">Submit</button>
            <script type="text/javascript">
              $('#bulk_upload_form').on('submit', function(e) {
                // Deferred: layouts/admin.blade.php also listens for 'submit' on every
                // form (bound at DOMContentLoaded, so it runs *after* this handler) and
                // reads event.submitter.disabled to detect a duplicate resubmission. If we
                // disable the button synchronously here, that check sees it as already-
                // disabled and cancels the first click via preventDefault() before any
                // request is sent. Deferring lets the global handler's check run first.
                setTimeout(() => {
                    $(this).find('button[type=submit]').prop('disabled', true);
                    $('.btn').prop('disabled', true);
                    $('.btn').button('loading');
                }, 0);
                return true;
              });
            </script>
          </div><!-- /.box-footer -->
        </div>
      </form>
    </div>

  </section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')

<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<!-- REQUIRED JS SCRIPTS -->
<script type="text/javascript">
  $(".numeric").numeric();
  $(".positive").numeric({
    negative: false
  });
  $(".positive-integer").numeric({
    decimal: false,
    negative: false
  });
  $(".negative-integer").numeric({
    decimal: false,
    negative: true
  });
  $(".decimal-2-places").numeric({
    decimalPlaces: 2
  });
  $(".decimal-4-places").numeric({
    decimalPlaces: 4
  });
  $("#remove").click(
    function(e) {
      e.preventDefault();
      $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
    }
  );
</script>
@endpush
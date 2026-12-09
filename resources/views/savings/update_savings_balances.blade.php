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
    <h1>Update Savings Balances - CSV file</h1>
  </section>

  <!-- Main content -->
  <section class="content"><small><a href=" /admin/index">Back to Admin</a></small>
    <script type="text/javascript">
      $(document).ready(function() {
        if (window.FormData) {
          $('#data_files').bind({
            change: function() {
              var input = document.getElementById('data_files');
              var files = input.files;

              if (files.length > 40) {
                alert('You can only upload max of 40 files');
                $('#data_files').val("");
                return false;
              } else {
                var regExp = new RegExp('(application/pdf|application/acrobat|applications/vnd.pdf|text/pdf|text/x-pdf|application/msword|application/x-msword|application/vnd.openxmlformats-officedocument.wordprocessingml.document|application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|text/csv|text/plain|application/csv|application/x-csv|text/comma-separated-values|application/zip|application/excel|application/ms-excel|application/vnd.ms-excel|application/vnd.msexcel|text/anytext|application/octet-stream|application/txt|image/png|image/jpeg|image/gif|application/zip|application/x-zip|application/octet-stream|application/x-zip-compressed|text/x-fortran)', 'i');
                for (var i = 0; i < files.length; i++) {
                  var file = files[i];
                  var filesize = file.size;
                  if (file.type != '') {
                    var matcher = regExp.test(file.type);
                    if (!matcher) {
                      $.alert({
                        title: "Error",
                        content: "You can only upload text, word, pdf, image, zip, csv, or excel files.",
                        type: "red"
                      });
                      $('#data_files').val("");
                      return false;
                    }
                  }
                  if (filesize > 30000000) {
                    $.alert({
                      title: "Error",
                      content: "File must not be more than 30mb.",
                      type: "red"
                    });

                    $('#data_files').val("");
                    return false;
                  }
                }
              }
            }
          });
          $('#photo_file').bind({
            change: function() {
              var input = document.getElementById('photo_file');
              var files = input.files;

              if (files.length > 1) {
                $.alert({
                  title: "Error",
                  content: "You can only upload max of 1 file.",
                  type: "red"
                });
                $('#photo_file').val("");
                return false;
              } else {
                var regExp = new RegExp('(image/png|image/jpeg|image/gif)', 'i');
                for (var i = 0; i < files.length; i++) {
                  var file = files[i];
                  var filesize = file.size;
                  if (file.type != '') {
                    var matcher = regExp.test(file.type);
                    if (!matcher) {
                      $.alert({
                        title: "Error",
                        content: "You can only upload png, jpeg, or gif files.",
                        type: "red"
                      });
                      $('#photo_file').val("");
                      return false;
                    }
                  }
                  if (filesize > 30000000) {
                    $.alert({
                      title: "Error",
                      content: "File must not be more than 30mb.",
                      type: "red"
                    });
                    $('#photo_file').val("");
                    return false;
                  }
                }
              }
            }
          });
          $('#csv_file').bind({
            change: function() {
              var input = document.getElementById('csv_file');
              var files = input.files;

              if (files.length > 1) {
                $.alert({
                  title: "Error",
                  content: "You can only upload max of 1 file.",
                  type: "red"
                });
                $('#csv_file').val("");
                return false;
              } else {
                var regExp = new RegExp('(text/csv|text/plain|application/csv|application/x-csv|text/comma-separated-values|application/excel|application/ms-excel|application/vnd.ms-excel|application/vnd.msexcel|text/anytext|application/octet-stream|application/txt|text/x-fortran|text/x-c|text/x-Algol68)', 'i');
                for (var i = 0; i < files.length; i++) {
                  var file = files[i];
                  var filesize = file.size;
                  var matcher = regExp.test(file.type);
                  if (file.type != '') {
                    if (!matcher) {
                      $.alert({
                        title: "Error",
                        content: "You can only upload csv file.",
                        type: "red"
                      });
                      $('#csv_file').val("");
                      return false;
                    }
                  }
                  if (filesize > 30000000) {
                    $.alert({
                      title: "Error",
                      content: "File must not be more than 30mb.",
                      type: "red"
                    });
                    $('#csv_file').val("");
                    return false;
                  }
                }
              }
            }
          });
        }
      });
    </script>

    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">Bulk Update Customer Savings</h3>
      </div>
      <div class="box-body">

        <div class="container">

          @if(session('success'))
          <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if(session('error'))
          <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

          {{-- CSV upload form --}}
          @if(empty($previewData))
          <form action="/savings/show_update" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
              <label for="csv_file" class="form-label">Upload CSV File</label>
              <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv,.txt" required>
            </div>
            <button type="submit" class="btn btn-primary">Preview</button>
          </form>
          @endif

          {{-- Preview table with hidden form to confirm --}}
          @if(isset($previewData) && !empty($previewData))
          <form action="/savings/bulk_update" method="POST">
            @csrf
            <h4>Preview</h4>
            <div style="overflow-x:auto;">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>#</th>
                  <th style="width:30%">Account Name</th>
                  <th style="width:20%">Account No.</th>
                  <th>Overdrawn Amount</th>
                  <th>Fees Outstanding</th>
                </tr>
              </thead>
              <tbody>
                @foreach($previewData as $k=>$row)
                <tr>
                  <td style="width:5%">{{ $k+1 }}</td>
                  <td style="width:30%">{{ $row['Account Name'] ?? '' }}</td>
                  <td style="width:20%">{{ $row['Account No.'] ?? '' }}</td>
                  <td>{{ number_format((float) ($row['Overdrawn Amount'] ?? 0), 2) }}</td>
                  <td>{{ number_format((float) ($row['Fee Outstanding'] ?? 0), 2) }}</td>
                </tr>
                @endforeach
              </tbody>
            </table>
            </div>

             <textarea name="balancesDataJson" hidden>{{ json_encode($previewData) }}</textarea>

            <button type="submit" class="btn btn-success">Confirm & Update Balances</button>
          </form>
          @endif
        </div>
      </div>
    </div>
    <script>
      $("#pre_loader").hide();
    </script>

  </section>
</div><!-- /.content-wrapper -->
</div><!-- ./wrapper -->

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

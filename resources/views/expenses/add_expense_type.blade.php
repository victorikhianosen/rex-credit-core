@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
<script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')


<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Add Expense Type
      <!-- <small><a href="/support/solutions/articles/17000016003-add-expense" target="_blank">Help</a></small> -->
    </h1>
  </section>

  <section class="content">
    <div class="box box-info">
      <form action="{{ isset($expense) ? route('admin.edit_expense_type', ['id' => Crypt::encrypt($expense->id)]) : route('admin.add_expense_type') }}"
        class="form-horizontal"
        method="post"
        enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="back_url" value="{{ url()->previous() }}">
        <div class="box-body">
          <div class="form-group">
            <label for="inputName" class="col-sm-4 control-label">Name</label>
            <div class="col-sm-8">
              <input type="text" name="name"
                class="form-control"
                id="inputName"
                placeholder="Expense Type Name"
                value="{{ old('expense_type_name', $expense->name ?? '') }}"
                required>
            </div>
          </div>
          <div class="form-group">
            <label for="inputExpenseTypeOperating" class="col-sm-4 control-label">
              Is this Expense Type a Non-Operating or Operating Expense?
            </label>
            <div class="col-sm-8">
              <div class="radio">
                <label>
                  <input type="radio"
                    name="expense_type_operating"
                    value="Non-Operating"
                    {{ old('expense_type_operating', $expense->expense_type_operating ?? 'Non-Operating') == 'Non-Operating' ? 'checked' : '' }}>
                  Non-Operating
                </label>
              </div>
              <div class="radio">
                <label>
                  <input type="radio"
                    name="expense_type_operating"
                    value="Operating"
                    {{ old('expense_type_operating', $expense->expense_type_operating ?? 'Operating') == 'Operating' ? 'checked' : '' }}>
                  Operating
                </label>
              </div><br>
              This will allow the system to make the proper journal entry when you add an expense for this Expense Type.
            </div><br>
          </div>

         

        </div>
        <div class="box-footer">
          <button type="button" class="btn btn-default" onClick="parent.location='{{ url()->previous() }}'">Back</button>
          <button type="submit" class="btn btn-info pull-right">{{ isset($expense) ? 'Update' : 'Submit' }}</button>
        </div>
      </form>


    </div>
    @endsection

    @push('script')
    <script src="/plugins/select2/select2.full.min.js"></script>
    <script src="/include/js/confirm_dialog1.js"></script>
    <script>
      $('.delete_file').unbind().click(function(e) {
        e.preventDefault();
        var id_val = $(this).attr('id');
        $.confirm({
          title: 'Please Confirm',
          content: 'Do you want to delete?',
          type: 'green',
          buttons: {
            confirm: function() {
              var split_id = id_val.split("_");
              var file_id = split_id[1];
              $('#list_' + file_id).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
              var delete_file = 1;
              $.ajax({
                url: '/uploads/index.php',
                type: 'POST',
                data: {
                  'file_id': file_id,
                  'delete_file': delete_file
                },
                success: function(response) {
                  if (response == 1) {
                    $('#list_' + file_id).css('font-weight', 'bold');
                    $('#list_' + file_id).text('File Deleted');
                    return true;
                  }
                }
              });
            },
            cancel: function() {
              return true;
            }
          }
        });
      });
      $('.delete_file_form_error').unbind().click(function(e) {
        e.preventDefault();
        var id_val = $(this).attr('id');
        $.confirm({
          title: 'Please Confirm',
          content: 'Do you want to delete?',
          type: 'green',
          buttons: {
            confirm: function() {
              $('#divdeletefileerror_' + id_val).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
              $.ajax({
                url: '/s3_uploader/delete_file_form_error.php',
                type: 'POST',
                data: {
                  'file_id': id_val
                },
                success: function(response) {
                  if (response == 1) {
                    $('#divdeletefileerror_' + id_val).css('font-weight', 'bold');
                    $('#divdeletefileerror_' + id_val).text('File Deleted!');
                    return true;
                  }
                }
              });
            },
            cancel: function() {
              return true;
            }
          }
        });
      });

      function makeid(filename) {
        var unique_id_str = '';
        jQuery.ajax({
          url: '/s3_uploader/generate_unique_id.php',
          type: 'post',
          data: {
            filename: filename
          },
          success: function(data) {
            data = JSON.parse(data);
            if (data !== null) {
              unique_id_str = data.unique_filename;
            }
          },
          async: false
        });
        return unique_id_str;
      }

      function storetemp(filename) {
        $.post('/s3_uploader/save_temp_files.php', {
            filename: filename
          })
          .done(function(data) {});
      }
    </script>
    <!-- <script src="/include/js/analytics_live.js"></script> -->
    <script>
      $('.numeral').toArray().forEach(function(field) {
        new Cleave(field, {
          numeral: true,
          numeralDecimalMark: '.',
          delimiter: ','
        })
      });
    </script>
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
    <script>
      $(function() {
        //Initialize Select2 Elements
        $(".select2").select2({
          placeholder: "Choose Loan or Search by Borrower Name"


        });

      });
    </script>
    <script>
      $(function() {
        $('.date_select').datepick({

          defaultDate: new Date(),
          showTrigger: '#calImg',
          yearRange: 'c-20:c+20',
          showTrigger: '#calImg',

          dateFormat: 'dd/mm/yyyy',
          minDate: '01/01/1980'
        });
      });
    </script>
    <script type="text/javascript">
      $('#form').on('submit', function(e) {

        $('.submit-button').prop('disabled', true);
        $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
        return true;
      });
    </script>
    @endpush
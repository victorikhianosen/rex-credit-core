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
    <h1>Add Transaction</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <!-- Main content -->
    <div class="box box-success">
      <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-condensed  table-hover">
          <tr style="background-color: #FFF8F2">
            <th><b>Account #</b></th>
            <th><b>Product</b></th>
            <th><b>Min Balance Required for Interest(&#8358;)</b></th>
            <th><b>Min Balance Required for Withdrawals(&#8358;)</b></th>
            <th><b>Interest Rate Per Annum%</b></th>
            <th><b>Interest Posting Frequency</b></th>
            <th style="text-align:right"><b>Available Balance(&#8358;)</b></th>
            <th style="text-align:right"><b>Ledger Balance(&#8358;)</b></th>
            <th><b>Status</b></th>

          </tr>
          <tr class="bg-gray">
            <td>
              <b><a href="/savings/view_savings_account?savings_id={{$s->id}}" target="_blank">{{$s->account_number}}</a></b>
            </td>
            <td>
              <b>{{$s->savings_product->product_name}}</b>
            </td>
            <td>
              {{$s->minimum_balance_for_interest}}
            </td>
            <td>
              {{$s->minimum_balance_for_withdrawal}}
            </td>
            <td>
              {{$s->interest_rate_per_annum}}%
            </td>
            <td>
              Every {{$s->interest_posting_frequency}} Months
            </td>
            <td style="text-align:right">
              <b> {{number_format($s->available_balance,2,'.')}}</b>
            </td>
            <td style="text-align:right">
              <b> {{number_format($s->ledger_balance,2,'.')}}</b>
            </td>
            <td>
              <b><span class="label label-primary">Active</span></b>
            </td>
          </tr>
        </table>
      </div>
    </div>
    <div class="box box-info">
      <form action="/savings_transactions/add_transaction" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
        @csrf()
        <input type="hidden" name="back_url" value="">
        <input type="hidden" name="savings_id" value="{{$s->id}}">
        <input type="hidden" name="borrower_id" value="{{$s->borrower_id}}">
        <input type="hidden" name="add_transaction" value="1">
        <div class="box-body">
          <div class="form-group">
            <label for="inputTransactionDate" class="col-sm-3 control-label">Date</label>
            <div class="col-sm-5">
              <input type="text" name="transaction_date_i" class="form-control date_select" id="inputTransactionDate" placeholder="dd/mm/yyyy" value="" required>
            </div>
          </div>

          <div class="form-group">
            <label for="inputTransactionTime" class="col-sm-3 control-label">Time</label>
            <div class="col-sm-5">
              <div class="bootstrap-timepicker">
                <input type="text" name="transaction_time_i" class="form-control timepicker" value="">

              </div>
            </div>
          </div>
          <div class="form-group">

            <label for="inputTransactionTypes" class="col-sm-3 control-label">Type</label>
            <div class="col-sm-5">
              <select class="form-control transaction_type_select" name="transaction_type_id_i" id="inputTransactionTypes">
                @foreach ($types as $category => $transactionTypes)
                <optgroup label="{{ ucfirst($category) }}">
                  @foreach ($transactionTypes as $type)
                  <option value="{{ $type->id }}">{{ ucwords($type->name) }}</option>
                  @endforeach
                </optgroup>
                @endforeach
              </select>
            </div>
            <div class="col-sm-4">
              <div class="pull-left" style="margin-top:5px">
                <a href="/admin/savings_transaction_types/view_savings_transaction_types" target="_blank">Add/Edit Types</a>
              </div>
            </div>
          </div>

          <div class="form-group">

            <label for="inputTransactionAmount" class="col-sm-3 control-label">Amount</label>
            <div class="col-sm-5">
              <input type="text" name="transaction_amount_i" class="form-control numeral" id="inputTransactionAmount" placeholder="Number or decimal only" value="" required>
            </div>

          </div>

          <div class="form-group">

            <label for="inputTransDescription" class="col-sm-3 control-label">Description (optional)</label>
            <div class="col-sm-9">
              <textarea name="transaction_description_i" class="form-control" id="inputTransDescription" rows="3"></textarea>
            </div>

          </div>
          <!-- <div class="form-group">
            <div class="col-sm-offset-3 col-sm-9">
              <button type="submit" class="btn btn-default btn-xs submit-button">Quick Submit</button>
            </div>
          </div> -->
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Accounting:</div>
          </div>
          <p class="text-blue margin text-bold">Select your financial account for journal entry:</p>
          <div class="form-group">
            <label for="inputDeaCashBankAccount" class="col-sm-3 control-label">Bank GL</label>
            <div class="col-sm-5">
              @if($accounts)
              <select class="form-control" name="dea_cash_bank_account_i" id="inputDeaCashBankAccount">
                @foreach($accounts as $account)
                <option value="{{$account->id}}">{{$account->name}}</option>
                @endforeach
              </select>
              @endif

              <!-- <small>To bulk reconcile past entries with bank accounts, please visit Accounting(left menu) &#8594; <a href="/accounting/dea/reconcile/reconcile_entries">Reconcile Entries</a></small> -->
            </div>
            <div class="col-sm-4">
              <div class="pull-left" style="margin-top:5px">
                <a href="/accounting/dea/add_bank_account" target="_blank">Add/Edit Bank Accounts</a>
              </div>
            </div>
          </div>
          <!-- <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields" target="_blank">Click here to add custom fields on this page</a></small></p> -->
          <div class="box-footer">
            <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
            <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
          </div><!-- /.box-footer -->
        </div>
      </form>
    </div>
    <script>
      $("#pre_loader").hide();
    </script>

  </section>
</div><!-- /.content-wrapper -->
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
            url: '/uploads/index',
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
            url: '/s3_uploader/delete_file_form_error',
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
      url: '/s3_uploader/generate_unique_id',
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
    $.post('/s3_uploader/save_temp_files', {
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
<script type="text/javascript">
  $('#form').on('submit', function(e) {

    $('.submit-button').prop('disabled', true);
    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
    return true;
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
<script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
<script>
  $(function() {
    $('.timepicker').timepicker({
      showInputs: false
    })
  })
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".transaction_type_select").select2({
      placeholder: "Select a value"


    });

  });
</script>
@endpush
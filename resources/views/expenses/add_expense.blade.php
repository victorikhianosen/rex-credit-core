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
    <h1>Add Expense
      <!-- <small><a href="/support/solutions/articles/17000016003-add-expense" target="_blank">Help</a></small> -->
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-info">
      <div class="box-body">
        <form action="/expenses/add_expense" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
          @csrf()
          <input type="hidden" name="back_url" value="/expenses/view_expenses_branch">
          <input type="hidden" name="add_expense" value="1">
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Required Fields:</div>
          </div>
          <div class="form-group">

            <label for="inputExpenseTypeId" class="col-sm-3 control-label">Expense Type</label>
            <div class="col-sm-5">
              <select class="form-control" name="expense_type_id" id="inputExpenseTypeId">
                @foreach ($expenseTypes as $expenseType)
                <option value="{{ $expenseType->id }}">
                  {{ $expenseType->name }}
                </option>
                @endforeach
              </select>
            </div>
            <div class="col-sm-4">
              <div class="pull-left" style="margin-top:5px">
                <a href="/admin/view_expense_types" class="o_exp">Add/Edit</a>
              </div>
            </div>
          </div>

          <div class="form-group">

            <label for="inputExpenseAmount" class="col-sm-3 control-label">Expense Amount</label>
            <div class="col-sm-9">
              <input type="text" name="expense_amount" class="form-control numeral" id="inputExpenseAmount" placeholder="Number or decimal only" value="" required>
            </div>

          </div>
          <div class="form-group">

            <label for="inputExpenseDate" class="col-sm-3 control-label">Expense Date</label>
            <div class="col-sm-9">
              <input type="text" name="expense_date" class="form-control date_select" id="inputExpenseDate" placeholder="dd/mm/yyyy" value="" required>
            </div>

          </div>

          <div class="form-group">

            <label for="inputExpenseDescription" class="col-sm-3 control-label">Description</label>
            <div class="col-sm-9">
              <textarea name="expense_description" class="form-control" id="inputExpenseDescription" required rows="3"></textarea>
            </div>

          </div>


          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Optional Fields:</div>
          </div>
          <div class="form-group">
            <label for="inputRecurring" class="col-sm-3 control-label">Is Expense Recurring?</label>
            <div class="col-sm-9">
              <script>
                function enableDisableRecurringPeriod() {
                  var inputRecurringPeriod = document.getElementById("inputRecurringPeriod");
                  if (document.getElementById("inputExpenseRecurringYes").checked) {
                    inputRecurringPeriod.disabled = false;
                  } else if (document.getElementById("inputExpenseRecurringNo").checked) {
                    inputRecurringPeriod.disabled = true;
                    document.getElementById("inputRecurringPeriod").selectedIndex = 0;
                  }
                }
              </script>
              <div class="radio">
                <label>
                  <input type="radio" name="expense_recurring" id="inputExpenseRecurringNo" value="0" onclick="enableDisableRecurringPeriod()" checked> No

                </label>
                &nbsp;&nbsp;&nbsp;&nbsp;
                <label>
                  <input type="radio" name="expense_recurring" id="inputExpenseRecurringYes" value="1" onclick="enableDisableRecurringPeriod()"> Yes
                </label>
              </div>
              If you select Yes, then the Expense will be automatically added by system every month.
            </div>
          </div>
          <div class="form-group">

            <label for="inputRecurringPeriod" class="col-sm-3 control-label">Add Recurring Expense</label>
            <div class="col-sm-5">
              <select class="form-control" name="expense_recurring_period" id="inputRecurringPeriod" disabled>
                <option value=""></option>
                <optgroup label="Weekly">
                  <option value="1-weekly">
                    Monday of every week
                  </option>
                  <option value="2-weekly">
                    Tuesday of every week
                  </option>
                  <option value="3-weekly">
                    Wednesday of every week
                  </option>
                  <option value="4-weekly">
                    Thursday of every week
                  </option>
                  <option value="5-weekly">
                    Friday of every week
                  </option>
                  <option value="6-weekly">
                    Saturday of every week
                  </option>
                  <option value="7-weekly">
                    Sunday of every week
                  </option>
                </optgroup>
                <optgroup label="Every First and Third Week of Month">
                  <option value="1-biweekly">
                    Monday of every first and third week in a month
                  </option>
                  <option value="2-biweekly">
                    Tuesday of every first and third week in a month
                  </option>
                  <option value="3-biweekly">
                    Wednesday of every first and third week in a month
                  </option>
                  <option value="4-biweekly">
                    Thursday of every first and third week in a month
                  </option>
                  <option value="5-biweekly">
                    Friday of every first and third week in a month
                  </option>
                  <option value="6-biweekly">
                    Saturday of every first and third week in a month
                  </option>
                  <option value="7-biweekly">
                    Sunday of every first and third week in a month
                  </option>
                </optgroup>
                <optgroup label="Every Second and Fourth Week of Month">
                  <option value="8-biweekly">
                    Monday of every second and fourth week in a month
                  </option>
                  <option value="9-biweekly">
                    Tuesday of every second and fourth week in a month
                  </option>
                  <option value="10-biweekly">
                    Wednesday of every second and fourth week in a month
                  </option>
                  <option value="11-biweekly">
                    Thursday of every second and fourth week in a month
                  </option>
                  <option value="12-biweekly">
                    Friday of every second and fourth week in a month
                  </option>
                  <option value="13-biweekly">
                    Saturday of every second and fourth week in a month
                  </option>
                  <option value="14-biweekly">
                    Sunday of every second and fourth week in a month
                  </option>
                </optgroup>
                <optgroup label="Monthly">
                  <option value="1-monthly">
                    1st of every month
                  </option>
                  <option value="2-monthly">
                    2nd of every month
                  </option>
                  <option value="3-monthly">
                    3rd of every month
                  </option>
                  <option value="4-monthly">
                    4th of every month
                  </option>
                  <option value="5-monthly">
                    5th of every month
                  </option>
                  <option value="6-monthly">
                    6th of every month
                  </option>
                  <option value="7-monthly">
                    7th of every month
                  </option>
                  <option value="8-monthly">
                    8th of every month
                  </option>
                  <option value="9-monthly">
                    9th of every month
                  </option>
                  <option value="10-monthly">
                    10th of every month
                  </option>
                  <option value="11-monthly">
                    11th of every month
                  </option>
                  <option value="12-monthly">
                    12th of every month
                  </option>
                  <option value="13-monthly">
                    13th of every month
                  </option>
                  <option value="14-monthly">
                    14th of every month
                  </option>
                  <option value="15-monthly">
                    15th of every month
                  </option>
                  <option value="16-monthly">
                    16th of every month
                  </option>
                  <option value="17-monthly">
                    17th of every month
                  </option>
                  <option value="18-monthly">
                    18th of every month
                  </option>
                  <option value="19-monthly">
                    19th of every month
                  </option>
                  <option value="20-monthly">
                    20th of every month
                  </option>
                  <option value="21-monthly">
                    21st of every month
                  </option>
                  <option value="22-monthly">
                    22nd of every month
                  </option>
                  <option value="23-monthly">
                    23rd of every month
                  </option>
                  <option value="24-monthly">
                    24th of every month
                  </option>
                  <option value="25-monthly">
                    25th of every month
                  </option>
                  <option value="26-monthly">
                    26th of every month
                  </option>
                  <option value="27-monthly">
                    27nd of every month
                  </option>
                  <option value="28-monthly">
                    28th of every month
                  </option>
                  <option value="29-monthly">
                    29th of every month
                  </option>
                  <option value="30-monthly">
                    30th of every month
                  </option>
                  <option value="31-monthly">
                    31th of every month
                  </option>
                  <option value="32-monthly">
                    End of every month
                  </option>
                </optgroup>
                <optgroup label="Custom">
                  <option value="1530-custom">
                    15th and 30th of every month
                  </option>
                </optgroup>
              </select>
            </div>
          </div>
          <hr>

          <div class="form-group">

            <label for="expense_files" class="col-sm-3 control-label">Invoice/Receipt</label>
            <div class="col-sm-9">
              <script>
                var endpointexpenses = 'https://loandisk-expenses.s3-accelerate.amazonaws.com';
                var accessKey = '{{ env('EXPENSES_S3_ACCESS_KEY_ID') }}';
                var actionsEndpoint = '/s3_uploader/endpoint?type=expenses';
              </script>
              <style>
                .qq-gallery .qq-total-progress-bar {
                  border-radius: 0px;
                }
              </style>

              <div id="uploaderexpenses"></div>
              <div id="hiddenFilesexpenses"></div>
              <script type="text/template" id="qq-template-expenses">
                <div class="qq-uploader-selector qq-uploader qq-gallery" qq-drop-area-text="Drop files here">
                <div class="qq-upload-button-selector qq-upload-button">
                    <button class="btn btn-primary" type="button">Select files to upload</button>
                </div>
                <div class="progress qq-total-progress-bar-container-selector" style="margin-top:5px;">
                    <div role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" 
                    class="progress-bar progress-bar-striped progress-bar-animated bg-success qq-total-progress-bar-selector qq-total-progress-bar"></div>
                </div>
                <div class="qq-upload-drop-area-selector qq-upload-drop-area" qq-hide-dropzone>
                    <span class="qq-upload-drop-area-text-selector"></span>
                </div>
                
                <span class="qq-drop-processing-selector qq-drop-processing"><span>Processing dropped files...</span> <span class="qq-drop-processing-spinner-selector qq-drop-processing-spinner"></span>
                </span>
                <ul class="qq-upload-list-selector qq-upload-list" role="region" aria-live="polite" aria-relevant="additions removals">
                    <li>
                        <span role="status" class="qq-upload-status-text-selector qq-upload-status-text"></span>
                        <div class="progress qq-progress-bar-container-selector qq-progress-bar-container">
                            <div role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" 
                            class="qq-progress-bar-selector progress-bar progress-bar-striped progress-bar-animated bg-info"></div>
                        </div>
                        <span class="qq-upload-spinner-selector qq-upload-spinner"></span>
                        <div class="qq-thumbnail-wrapper"><img class="qq-thumbnail-selector" qq-max-size="120" qq-server-scale></div>
                        <button type="button" class="qq-upload-cancel-selector qq-upload-cancel">X</button>
                        <button type="button" class="qq-upload-retry-selector qq-upload-retry"><span class="qq-btn qq-retry-icon" aria-label="Retry"></span>Retry</button>
                        <div class="qq-file-info">
                            <div class="qq-file-name">
                                <span class="qq-upload-file-selector qq-upload-file"></span>
                                <span class="qq-edit-filename-icon-selector qq-btn qq-edit-filename-icon" aria-label="Edit filename"></span>
                            </div>
                            <input class="qq-edit-filename-selector qq-edit-filename" tabindex="0" type="text">
                            <span class="qq-upload-size-selector qq-upload-size"></span>
                            <button type="button" class="qq-btn qq-upload-delete-selector qq-upload-delete">
                                <span class="qq-btn qq-delete-icon" aria-label="Delete"></span>
                            </button>
                            <button type="button" class="qq-btn qq-upload-pause-selector qq-upload-pause">
                                <span class="qq-btn qq-pause-icon" aria-label="Pause"></span>
                            </button>
                            <button type="button" class="qq-btn qq-upload-continue-selector qq-upload-continue">
                                <span class="qq-btn qq-continue-icon" aria-label="Continue"></span>
                            </button>
                        </div>
                    </li>
                </ul>
            
                    <dialog class="qq-alert-dialog-selector">
                        <div class="qq-dialog-message-selector"></div>
                        <div class="qq-dialog-buttons">
                            <button type="button" class="qq-cancel-button-selector">Close</button>
                        </div>
                    </dialog>
                    <dialog class="qq-confirm-dialog-selector">
                        <div class="qq-dialog-message-selector"></div>
                        <div class="qq-dialog-buttons">
                            <button type="button" class="qq-cancel-button-selector">No</button>
                            <button type="button" class="qq-ok-button-selector">Yes</button>
                        </div>
                    </dialog>
                    <dialog class="qq-prompt-dialog-selector">
                        <div class="qq-dialog-message-selector"></div>
                        <input type="text">
                        <div class="qq-dialog-buttons">
                            <button type="button" class="qq-cancel-button-selector">Cancel</button>
                            <button type="button" class="qq-ok-button-selector">Ok</button>
                        </div>
                    </dialog>
                </div>
            </script>
              <script>
                var server_time_unix = 1714436422026.2;
                var uploaderexpenses = qq.s3.FineUploader;
                var uploaderexpenses = new uploaderexpenses({
                  multiple: true,
                  template: 'qq-template-expenses',
                  request: {
                    endpoint: endpointexpenses,
                    accessKey: accessKey,
                    params: {
                      'Cache-Control': 'max-age=86400'
                    },
                    clockDrift: server_time_unix - Date.now()
                  },
                  element: document.getElementById("uploaderexpenses"),
                  debug: true,
                  signature: {
                    endpoint: actionsEndpoint
                  },
                  uploadSuccess: {
                    endpoint: actionsEndpoint + "&success"
                  },
                  iframeSupport: {
                    localBlankPagePath: "success.html"
                  },
                  autoUpload: true,
                  resume: {
                    enabled: false
                  },
                  retry: {
                    enableAuto: true,
                    showButton: true
                  },
                  deleteFile: {
                    enabled: true,
                    endpoint: actionsEndpoint
                  },

                  callbacks: {
                    onComplete: function(id, currentFile, obj) {
                      var url = obj.tempLink;
                      var nfn = obj.keyy;
                      $('#qq-template-expenses.qq-file-id-' + id + ' .qq-upload-file-selector').html(currentFile);
                      $("#hiddenFilesexpenses").append('<input type="hidden" name="fls[expenses][]" id="fld_' + id + '" value="' + nfn + '">');
                      storetemp(nfn);
                    },
                    onAllComplete: function(successful, failed) {
                      $('.submit-button').prop('disabled', false);
                      $('.submit-button').html('Submit');
                    },
                    onCancel: function(id, name) {
                      $('.submit-button').prop('disabled', false);
                      $('.submit-button').html('Submit');
                    },
                    onTotalProgress: function(loaded, total) {

                    }
                  },
                  objectProperties: {
                    key: function(fileId) {
                      $('.submit-button').prop('disabled', true);
                      $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Uploading Files..');
                      var filename = uploaderexpenses.getName(fileId);
                      var uuid = uploaderexpenses.getUuid(fileId);
                      var unique_filename = makeid(filename);
                      return unique_filename;
                    }
                  },
                  validation: {

                    itemLimit: 40,
                    sizeLimit: 30000000,
                  }

                })
              </script>
            </div>

          </div>
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Accounting:</div>
          </div>
          <p class="text-blue margin text-bold">Select your financial account for journal entry:</p>
          <div class="form-group">
            <label for="inputDeaCashBankAccount" class="col-sm-3 control-label">Cash/Bank</label>
            <div class="col-sm-5">
              <select class="form-control" name="dea_cash_bank_account" id="inputDeaCashBankAccount">
                @if($accounts->isNotEmpty())
                @foreach ($accounts as $a)
                <option value="{{$a->id}}">{{$a->name}}</option>
                @endforeach
                @endif
              </select>
              <small>To bulk reconcile past entries with bank accounts, please visit Accounting(left menu) &#8594; <a href="/accounting/dea/reconcile/reconcile_entries">Reconcile Entries</a></small>
            </div>
            <div class="col-sm-4">
              <div class="pull-left" style="margin-top:5px">
                <a href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">Add/Edit Bank Accounts</a>
              </div>
            </div>
          </div>
          <!-- <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields" target="_blank">Click here to add custom fields on this page</a></small></p> -->

          <div class="box-footer">
            <button type="button" class="btn btn-default" onClick="parent.location='/expenses/view_expenses_branch'">Back</button>
            <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
          </div><!-- /.box-footer -->
        </form>
      </div>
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
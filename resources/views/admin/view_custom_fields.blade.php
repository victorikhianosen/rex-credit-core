@extends('layouts.admin')

@section('page-title')
{{__('Project Dashboard')}}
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

<style type="text/css">
  #progress {
    width: 500px;
    border: 1px solid #aaa;
    height: 20px;
  }

  #progress .bar {
    background-color: #ccc;
    height: 20px;
  }
</style>
<style type="text/css">
  .sortable {
    list-style-type: none;
    margin: 0;
    padding: 0;
    width: 100%;
  }

  .item-sort {
    border: 1px solid #BABABA;
    background: #EDEDED
  }

  .sortable li {
    margin: 0 3px 10px 3px;
    padding: 4px 0 0 10px;
    height: 32px;
  }

  .sortable li:hover {
    cursor: pointer;
  }

  .sortable li.ui-sortable-helper {
    cursor: move;
  }

  .row-padded {
    padding: 15px;
    background-color: #FFF;
    margin: 4px;
    border: 1px solid #ccc;
  }
</style>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script src="https://x.loandisk.com/include/js/jquery.ui.touch-punch.min.js"></script>
<script>
  $(function() {
    $("#sortable_borrowers,#sortable_loans,#sortable_loan_repayments,#sortable_collateral_register,#sortable_expenses,#sortable_other_income,#sortable_savings,#sortable_savings_transactions,#sortable_asset_management,#sortable_guarantors,#sortable_loans_comments,#sortable_branches,#sortable_borrowers_groups,#sortable_loan_officers,#sortable_collectors,#sortable_investors,#sortable_investor_accounts,#sortable_investor_loans,#sortable_investor_transactions,#sortable_staff,#sortable_payroll,#sortable_inter_bank_transfer,#sortable_dea_manual_journal").sortable({
      axis: 'y',
      cursor: 'move',
      update: function() {
        var serial = $(this).sortable('serialize');
        $.ajax({
          type: 'POST',
          url: '/admin/reorder_custom_fields',
          data: serial,
          headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
          }
        });
      }
    });
    $("#sortable_borrowers,#sortable_loans,#sortable_loan_repayments,#sortable_collateral_register,#sortable_expenses,#sortable_other_income,#sortable_savings,#sortable_savings_transactions,#sortable_asset_management,#sortable_guarantors,#sortable_loans_comments,#sortable_branches,#sortable_borrowers_groups,#sortable_loan_officers,#sortable_collectors,#sortable_investors,#sortable_investor_accounts,#sortable_investor_loans,#sortable_investor_transactions,#sortable_staff,#sortable_payroll,#sortable_inter_bank_transfer,#sortable_dea_manual_journal").disableSelection();
  });
</script>

@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Add Custom Field</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <small><a href="/admin/index">Back to Admin</a></small>
    <div class="callout callout-info">
      <p>You can add custom fields on this page which can then be used in various tables.</p>
    </div>
    <div class="btn-group-horizontal">
      <a type="button" class="btn bg-olive margin-bottom" href="/admin/add_custom_field">Add Custom Field</a>
    </div>
    <div class="well well-sm">
      <b>Tip:</b> You can reorder custom fields by dragging the below boxes. Click and hold your mouse over any of the below boxes and then drag to the desired position.
    </div>

    <div class="row row-padded">
      @foreach($groupedFields as $tableName => $fields)
      <div class="panel panel-default">
        <div class="panel-body bg-gray text-bold">Add {{ ucfirst($tableName) }}:</div>
      </div>
      <ul class="sortable" id="sortable_{{ $tableName }}">
        @foreach($fields as $field)
        <li class="item-sort" id="item-{{ $field->id }}">
          <span class="fa fa-arrows-v"></span> {{ $field->field_name }}
          <a type="button" class="btn bg-white btn-xs text-bold"
            href="/admin/add_custom_field?edit_custom_field=1&custom_field_id={{ $field->id }}">
            Edit
          </a>
          <a type="button" class="btn bg-white btn-xs text-bold confirm_action"
            href="?custom_field_action=delete&custom_field_id={{ $field->id }}"
            actionconfirm="Delete" target="_blank">
            Delete
          </a>
        </li>
        @endforeach
      </ul>
      @endforeach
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
<script type="text/javascript">
  $('#form').on('submit', function(e) {

    $('.submit-button').prop('disabled', true);
    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
    return true;
  });
</script>
<script>
  function change_default_value() {
    var default_custom_field_type = "";
    var custom_field_type_val = $('input[name=custom_field_type]:checked', '#form').val();
    var label_text = '<hr><label for="inputDefaultValue" class="col-sm-2 control-label">Default Value (optional)</label>';
    var div_text = '<div class="col-sm-10">';
    var text = "<b>Leave this empty if you do not want to show a default value</b>. Otherwise, this is a default value that will show on this custom field every time you visit the category page. This will save you time from entering a value for this field.";
    var closediv_text = '</div>';
    if (custom_field_type_val == "Text Area") {
      $("#default_value").html(label_text + div_text + '<textarea name="custom_field_default_value" class="form-control" id="inputDefaultValue" placeholder="Default Value (optional)"  row="3"></textarea>' + text + closediv_text);
    } else if ((custom_field_type_val != "Files Upload") && (custom_field_type_val != "Heading")) {
      $("#default_value").html(label_text + div_text + '<input type="text" name="custom_field_default_value" class="form-control" id="inputDefaultValue" placeholder="Default Value (optional)">' + text + closediv_text);
    } else {
      $("#default_value").html("");
    }
    if ((custom_field_type_val != "Files Upload") && (custom_field_type_val != "Heading") && (default_custom_field_type == custom_field_type_val)) {
      var id = "";
      $.get("get_custom_field_default_value", {
        "cfid": id
      }, function(data) {
        data = JSON.parse(data);
        if (data !== null) {
          if (custom_field_type_val == "Text Area")
            $("#inputDefaultValue").html(data.val);
          else
            $("#inputDefaultValue").val(data.val);
        } else {}
      });
    }
  }
  $('input[type=radio][name=custom_field_type]').on('change', function() {
    change_default_value();
  });
  change_default_value();
</script>


@endpush
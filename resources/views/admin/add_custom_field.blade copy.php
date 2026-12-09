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
    <div class="box box-info">
      <form action="/admin/add_custom_field" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
        @csrf()
        <input type="hidden" name="back_url" value="">
        <input type="hidden" name="add_custom_field" value="{{$edit->id ?? ''}}">
        <div class="box-body">
          <div class="form-group">
            <label for="inputCategory" class="col-sm-2 control-label">Category</label>
            <div class="col-sm-10">
              <select class="form-control" name="custom_field_table" required>
                <option value="">Select Page</option>
                @foreach([
                'borrowers' => 'Add Borrower',
                'loans' => 'Add Loan',
                'loan_repayments' => 'Add Repayment',
                'collateral_register' => 'Add Collateral',
                'expenses' => 'Add Expenses',
                'other_income' => 'Add Other Income',
                'savings' => 'Add Savings Account',
                'savings_transactions' => 'Add Savings Transaction',
                'asset_management' => 'Add Asset Management',
                'guarantors' => 'Add Guarantor',
                'loans_comments' => 'Add Loan Comments',
                'branches' => 'Add Branch',
                'borrowers_groups' => 'Add Borrowers Group',
                'loan_officers' => 'Add Loan Officer',
                'collectors' => 'Add Collector',
                'investors' => 'Add Investor',
                'investor_accounts' => 'Add Investor Account',
                'investor_loans' => 'Add Loan Investment',
                'investor_transactions' => 'Add Investor Transaction',
                'staff' => 'Add Staff',
                'payroll' => 'Add Payroll',
                'inter_bank_transfer' => 'Add Inter Bank Transfer'
                ] as $key => $label)
                <option value="{{ $key }}" {{ (isset($edit) && $edit->table_name == $key) ? 'selected' : '' }}>
                  {{ $label }}
                </option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label">Field Name</label>
            <div class="col-sm-10">
              <input type="text" name="custom_field_name" class="form-control" value="{{ $edit->field_name ?? '' }}" required>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label">Required Field?</label>
            <div class="col-sm-10">
              @foreach([0 => 'No', 1 => 'Yes'] as $value => $label)
              <label>
                <input type="radio" name="custom_field_required" value="{{ $value }}" {{ (isset($edit) && $edit->required == $value) || (!isset($edit) && $value == 0) ? 'checked' : '' }}>
                {{ $label }}
              </label>&nbsp;&nbsp;&nbsp;
              @endforeach
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-2 control-label">Unique Field?</label>
            <div class="col-sm-10">
              @foreach([
              0 => 'No',
              1 => ' Across <b>ALL</b> Branches<br> If you select this option, then this field must contain a unique value across <b>ALL</b> branches otherwise you will receive an error. For example, you can use this option to make sure a borrower can not register in multiple branches. You might also want to select <b>Required Field</b> as Yes above.',
              2 => 'Across the Branch only<br> If you select this option, then this field must contain a unique value across the branch otherwise you will receive an error. The field can have duplicate values across different branches. This option is not applicable for the branch, loan officers, or collectors categories.'
              ] as $value => $desc)
              <div class="radio">
                <label>
                  <input type="radio" name="custom_field_unique" value="{{ $value }}" {{ (isset($edit) && $edit->branches == $value) || (!isset($edit) && $value == 0) ? 'checked' : '' }}>
                  {!! $desc !!}
                </label>
              </div>
              @endforeach
            </div>
          </div>


          <div class="form-group">
            <label for="inputName" class="col-sm-2 control-label">Field Type</label>
            <div class="col-sm-10">
              <table class="table table-bordered">
                <tr>
                  <th width="150">&nbsp;</th>
                  <th>Description</th>
                  <th>Allowed Values</th>
                </tr>
                @php
                $fieldTypes = [
                'Text Field', 'Date Field', 'Number Field',
                'Decimal Field', 'Link Field', 'Text Area',
                'Dropdown Box', 'Files Upload', 'Heading'
                ];
                $fielddescription = [
                'Text Field' => 'If you need to type text into a field',
                'Date Field' => 'This will allow you to select a date from the calendar',
                'Number Field' => 'If you want to restrict numbers only in a field',
                'Decimal Field' => 'If you want to restrict decimals only in a field',
                'Link Field' => 'If you want to link to another website. For example if you enter www.google.com, it show as <a href="http://www.google.com" target="_blank">www.google.com</a>. This is useful for linking to documents stored on other websites.',
                'Text Area' => 'Useful for typing a large amount of text such as description or comments',
                'Dropdown Box' => 'This will allow you to select options from a dropdown box',
                'Files Upload' => 'This will allow you to upload files.',
                'Heading' => 'The Field Name that you typed above will be shown as a heading. It is not editable. Useful for organizing custom fields.'
                ];

                @endphp
                @foreach($fieldTypes as $type)
                <tr>
                  <td>
                    <label>
                      <input type="radio" name="custom_field_type" value="{{ $type }}" onclick='disabletext(this.value);' required {{ (isset($edit) && $edit->data_type === $type) ? 'checked' : '' }}>
                      <b>{{ $type }}</b>
                    </label>
                    @if($type === 'Dropdown Box')
                    <textarea name="custom_field_dropdown" id="custom_field_dropdown" class="form-control" rows="6" placeholder="Put each option on a separate line" {{ (isset($edit) && $edit->data_type === 'Dropdown Box') ? '' : 'disabled' }}>{{ isset($edit) && $edit->data_options ? implode("\n", json_decode($edit->data_options, true)) : '' }}</textarea>
                    @endif
                  </td>
                  <td>
                    {{ $fielddescription[$type] ?? 'No description available' }}
                  </td>
                  <td>
                    {{ match($type) {
                                    'Text Field' => 'Type text',
                                    'Date Field' => 'Pick a date',
                                    'Number Field' => 'Only integers',
                                    'Decimal Field' => 'Numbers or decimals',
                                    'Link Field' => 'Enter a URL',
                                    'Text Area' => 'Long text',
                                    'Dropdown Box' => 'Select from options',
                                    'Files Upload' => 'Upload a file',
                                    'Heading' => 'Section header',
                                } }}
                  </td>
                </tr>
                @endforeach


              </table>
            </div>
          </div>
          <div class="form-group" id="default_value">
          </div>
        </div>
        <div class="box-footer">
          <a href="/admin/view_custom_fields" class="btn btn-default">Back</a>
          <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
        </div>
      </form>
    </div>

    <script>
      function disabletext(val) {
        const dropdown = document.getElementById('custom_field_dropdown');
        if (dropdown) {
          dropdown.disabled = (val !== 'Dropdown Box');
        }
      }
    </script>
    <script>
      $("#pre_loader").hide();
    </script>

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
@extends('layouts.admin')

@section('page-title')
{{__('Payment Gateway Configuration')}}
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
    <h1>Payment Gateway Configurations</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-info">
      <form action="/admin/payment-gateways" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
        @csrf()
        <input type="hidden" name="back_url" value="">
        <input type="hidden" name="add_gateway" value="{{$edit->id ?? ''}}">
        <div class="box-body">

          <div class="form-group">
            <label>Name</label>
            <input name="name" class="form-control" value="{{ old('name', $payment_gateway->name ?? '') }}" required>
          </div>
          <div class="form-group">
            <label>Slug</label>
            <input name="slug" class="form-control" value="{{ old('slug', $payment_gateway->slug ?? '') }}" required>
          </div>
          <div class="form-group">
            <label>Public Key</label>
            <input name="public_key" class="form-control" value="{{ old('public_key', $payment_gateway->public_key ?? '') }}">
          </div>
          <div class="form-group">
            <label>Secret Key</label>
            <input name="secret_key" class="form-control" value="{{ old('secret_key', $payment_gateway->secret_key ?? '') }}">
          </div>
          <div class="form-group">
            <label>Webhook URL</label>
            <input name="webhook_url" class="form-control" value="{{ old('webhook_url', $payment_gateway->webhook_url ?? '') }}">
          </div>
          <div class="form-group">
            <label>Is Active</label>
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $payment_gateway->is_active ?? false) ? 'checked' : '' }}>
          </div>
          <div class="form-group">
            <label>Extra Config (JSON)</label>
            <textarea name="extra_config" class="form-control">{{ old('extra_config', json_encode($payment_gateway->extra_config ?? [])) }}</textarea>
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
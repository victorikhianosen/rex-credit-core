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
    <h1>Log Viewer</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-info">


     
          <div class=" mt-4">

            @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('admin.clear-log') }}" onsubmit="return confirm('Are you sure you want to clear the logs?');">
              @csrf
              <button type="submit" class="btn btn-danger mb-3" style="margin:10px 0px;">🧹 Clear Log</button>
            </form>

            @if($useDatabase)
              {{-- DB log rows (production) --}}
              <div class="card">
                <div class="card-body" style="padding:0;">
                  <div style="background:#000;color:#0f0;padding:10px;height:600px;overflow-y:scroll;font-family:monospace;font-size:13px;">
                    @forelse($logs as $row)
                      @php
                        $colour = match($row->level) {
                            'error','critical','alert','emergency' => '#ff4d4d',
                            'warning'  => '#ffcc00',
                            'info'     => '#4db8ff',
                            'debug'    => '#aaaaaa',
                            default    => '#0f0',
                        };
                        $ctx = $row->context && $row->context !== 'null'
                            ? json_decode($row->context, true)
                            : null;
                      @endphp
                      <div style="border-bottom:1px solid #1a1a1a;padding:4px 0;">
                        <span style="color:#666;">{{ $row->logged_at }}</span>
                        <span style="color:{{ $colour }};font-weight:bold;text-transform:uppercase;margin:0 6px;">[{{ $row->level }}]</span>
                        <span>{{ $row->message }}</span>
                        @if($ctx)
                          <span style="color:#888;margin-left:8px;">{{ json_encode($ctx) }}</span>
                        @endif
                      </div>
                    @empty
                      <div style="color:#666;">No logs yet.</div>
                    @endforelse
                  </div>
                </div>
              </div>
            @else
              {{-- Raw file logs (local/staging) --}}
              <div class="card">
                <div class="card-body">
                  <pre style="background:#000;color:#0f0;padding:20px;height:600px;overflow-y:scroll;font-size:14px;">{{ $logs }}</pre>
                </div>
              </div>
            @endif
          </div>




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
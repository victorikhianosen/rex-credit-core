@extends('layouts.admin')

@section('page-title')
{{__('View Calendar')}}
@endsection


@push('page-script')

<link rel="stylesheet" href="/css/style_new5.css">
<link rel="stylesheet" href="/plugins/fullcalendar/fullcalendar.min.css">
<link rel="stylesheet" href="/plugins/fullcalendar/fullcalendar.print.css" media="print">
<script src="/plugins/jQuery/jQuery-2.1.4.min.js"></script>
<script src="/dist/js/jquery-confirm.min.js"></script>
<link rel="stylesheet" type="text/css" href="/dist/css/jquery-confirm.min.css">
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
<link rel="stylesheet" type="text/css" href="/css/perfect-scrollbar.css">
<link rel="stylesheet" type="text/css" href="/css/search_new.css">


@endpush



@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">

  @include('partials.search_bar')

  <!-- Main content -->
  <section class="content-header">
    <h1>Calendar</h1>
  </section>

  <!-- Main content -->

  <section class="content">
    <div class="box box-info">
      <form action="/admin/email/verify_email" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
        <input type="hidden" name="back_url" value="/admin/email/view_staff_email_accounts">
        <input type="hidden" name="verification_code_submit" value="1">
        <input type="hidden" name="email_account_id" value="2677">
        <div class="box-body">
          <div class="callout callout-info">
            <p>Enter the verification code that was sent to opeyemi@itskillscenter.com</p>
          </div>
          <div class="form-group">
            <label for="inputVerificationCode" class="col-sm-3 control-label">Verification Code</label>
            <div class="col-sm-9">
              <input type="text" name="verification_code_custom" class="form-control" id="inputVerificationCode" placeholder="" value="">
            </div>
          </div>
          <div class="box-footer">
            <button type="button" class="btn btn-default" onClick="parent.location='/admin/email/view_staff_email_accounts.php'">Back</button>
            <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait">Submit</button>

            <script type="text/javascript">
              $('#form').on('submit', function(e) {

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
    <script>
      $("#pre_loader").hide();
    </script>

  </section>
</div><!-- /.content-wrapper -->
</div><!-- ./wrapper -->

</div><!-- /.content-wrapper -->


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
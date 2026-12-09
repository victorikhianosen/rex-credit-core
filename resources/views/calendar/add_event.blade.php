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

  <form action="{{ route('calendar.submit') }}" class="form-horizontal" method="post" enctype="multipart/form-data" id="form">
    @csrf
    <input type="hidden" name="back_url" value="/calendar/view_calendar">
    <input type="hidden" name="add_event" value="1">

    <div class="box box-info">
      <div class="box-body">
        <div class="panel panel-default">
          <div class="panel-body bg-gray text-bold">Required Fields:</div>
        </div>

        <!-- Email Account -->
        <div class="form-group">
          <label for="inputEmailAccount" class="col-sm-2 control-label">From:</label>
          <div class="col-sm-5">
            <select class="form-control" name="email_account_id" id="inputEmailAccount" required>
              <option value="2677" selected>Ope&lt;opeyemi@itskillscenter.com&gt;</option>
            </select>
          </div>
          <div class="col-sm-5">
            <div class="pull-left" style="margin-top:5px">
              <a href="/admin/email/view_staff_email_accounts" target="_blank">Add/Edit Email Accounts</a>
            </div>
          </div>
        </div>

        <!-- Event Title -->
        <div class="form-group">
          <label for="inputEventTitle" class="col-sm-2 control-label">Title</label>
          <div class="col-sm-10">
            <input type="text" name="event_title" class="form-control" id="inputEventTitle" placeholder="Event Title" value="{{ old('event_title') }}" required>
          </div>
        </div>

        <!-- Event Date and Time -->
        <div class="form-group">
          <label for="inputEventDate" class="col-sm-2 control-label">When?</label>
          <div class="col-sm-2">
            <input type="text" name="event_from_date" class="form-control datepicker" id="inputEventFromDate" placeholder="dd/mm/yyyy" value="{{ old('event_from_date', '02/09/2024') }}" required>
            From Date
          </div>
          <div class="col-sm-2">
            <div class="bootstrap-timepicker">
              <input type="text" name="event_from_time" class="form-control timepicker" value="{{ old('event_from_time', '10:47 PM') }}">
              From Time
            </div>
          </div>
          <div class="col-sm-2">
            <div class="text-center text-bold margin"><i>till</i></div>
          </div>
          <div class="col-sm-2">
            <input type="text" name="event_to_date" class="form-control datepicker" id="inputEventToDate" placeholder="dd/mm/yyyy" value="{{ old('event_to_date') }}">
            To Date
          </div>
          <div class="col-sm-2">
            <div class="bootstrap-timepicker">
              <input type="text" name="event_to_time" class="form-control timepicker" value="{{ old('event_to_time') }}">
              To Time
            </div>
          </div>
        </div>

        <!-- Timezone -->
        <div class="form-group">
          <label for="inputEventTimezone" class="col-sm-2 control-label">Timezone</label>
          <div class="col-sm-5">
            <select class="form-control" name="event_timezone" id="inputEventTimezone" required>
              <option value=""></option>
              <option value="Africa/Abidjan">Africa/Abidjan</option>
              <option value="Africa/Accra">Africa/Accra</option>
              <option value="Africa/Addis_Ababa">Africa/Addis_Ababa</option>
              <option value="Africa/Algiers">Africa/Algiers</option>
              <option value="Africa/Asmara">Africa/Asmara</option>
            </select>
          </div>
        </div>

        <!-- Optional Fields -->
        <div class="panel panel-default">
          <div class="panel-body bg-gray text-bold">Optional Fields:</div>
        </div>

        <!-- Location -->
        <div class="form-group">
          <label for="inputEventLocation" class="col-sm-2 control-label">Location</label>
          <div class="col-sm-10">
            <input type="text" name="event_location" class="form-control" id="inputEventLocation" placeholder="Event Location" value="{{ old('event_location') }}">
          </div>
        </div>

        <!-- Invite Staff -->
        <div class="form-group">
          <label for="inputEventStaff" class="col-sm-2 control-label">Invite Staff</label>
          <div class="col-sm-10">
            @foreach($staff as $staffMember)
            <div class="checkbox">
              <label>
                <input type="checkbox" name="event_invite_staff[]" value="{{ $staffMember->id }}"> {{ $staffMember->name }}
              </label>
            </div>
            @endforeach
          </div>
        </div>

        <!-- Invite Guests -->
        <div class="form-group">
          <label for="inputEventInviteGuests" class="col-sm-2 control-label">Invite Guests</label>
          <div class="col-sm-10">
            <input type="text" name="event_invite_guests" class="form-control" id="inputEventInviteGuests" placeholder="Type emails separated by comma such as example@gmail.com,example@yahoo.com" value="{{ old('event_invite_guests') }}">
            Email will be sent to the guests with the event details
          </div>
        </div>

        <!-- Notification -->
        <div class="form-group">
          <label for="inputEventNotification" class="col-sm-2 control-label">Notification</label>
          <div class="col-sm-10">
            <select class="form-control" name="event_notification" id="inputEventNotification">
              <!-- Add notification options here -->
            </select>
            Notification email will be sent to the invitees
          </div>
        </div>

        <!-- Description -->
        <div class="form-group">
          <label for="inputEventDescription" class="col-sm-2 control-label">Description</label>
          <div class="col-sm-10">
            <textarea name="event_description" class="ckeditor_l form-control" id="inputEventDescription" placeholder="Event details" style="width: 100%; height: 200px; font-size: 14px; line-height: 18px; border: 1px solid #dddddd; padding: 10px;">{{ old('event_description') }}</textarea>
          </div>
        </div>
      </div>

      <div class="box-footer">
        <button type="button" class="btn btn-default" onClick="window.location='{{ url('/calendar/view_calendar.php') }}'">Back</button>
        <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait">Submit</button>
      </div>
    </div>
  </form>


</div><!-- /.content-wrapper -->
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<script src="/include/js/ckeditor/ckeditor.js"></script>
<script>
  $(document).ready(function() {
    CKEDITOR.replaceClass = 'ckeditor_l';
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
    $('.datepicker').datepick({

      defaultDate: '02/09/2024',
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


@endpush
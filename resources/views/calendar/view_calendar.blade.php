@extends('layouts.admin')

@section('page-title')
{{__('View Calendar')}}
@endsection


@push('page-script')

<link rel="stylesheet" href="/css/style_new5.css">
<link rel="stylesheet" href="/plugins/fullcalendar/fullcalendar.min.css">
<link rel="stylesheet" href="/plugins/fullcalendar/fullcalendar.print.css" media="print">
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
    <div class="btn-group-horizontal">
      <a type="button" class="btn bg-gray  margin-bottom" href="/calendar/add_event">Add Event</a>
    </div>
    <div class="margin-bottom">
      <span class="label" style="background:#28a745;">Disbursals</span>
      <span class="label" style="background:#17a2b8;">Due Amounts</span>
      <span class="label" style="background:#dc3545;">Maturity</span>
      <span class="label" style="background:#007bff;">Payments Schedule</span>
      <span class="label" style="background:#6c757d;">Payments Completed</span>
      <span class="label" style="background:#ffc107; color:#000;">Payments Partial</span>
    </div>
    <div id="events_pre_loader" style="display: none; margin:0; text-align:center"><i class='fa fa-spinner fa-spin '></i> Loading Schedule. Please Wait..<br><br>
    </div>
    <div class="row">
      <div class="col-md-12">
        <div class="box box-primary">
          <div class="box-body no-padding">
            <!-- THE CALENDAR -->
            <p class="margin">Below you can see disbursals, due amounts, maturity, and payments schedule for your loans. To make this page fullscreen, <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">click here.</a></p>
            <div id="calendar"></div>

          </div><!-- /.box-body -->
        </div><!-- /. box -->
      </div><!-- /.col -->
    </div><!-- /.row -->
    <div class="loader2">
      <center>
        <img class="loading-image" src="/images/loader.gif" alt="loading..">
      </center>
    </div>

    <div id="fullCalModal" class="modal fade">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span> <span class="sr-only">close</span></button>
            <h4 id="modalTitle" class="modal-title"></h4>
          </div>
          <div id="modalBody" class="modal-body"></div>
          <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            <button class="btn btn-primary"><a id="eventUrl" target="_blank">Event Page</a></button>
          </div>
        </div>
      </div>
    </div>

  </section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')
<script>
  $("#pre_loader").hide();
</script>


<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.10.2/moment.min.js"></script>
<script src="/plugins/fullcalendar/fullcalendar.min.js"></script>
<!-- Page specific script -->
<script>
  $(function() {

    /* initialize the external events
     -----------------------------------------------------------------*/
    function ini_events(ele) {
      ele.each(function() {

        // create an Event Object
        // it doesn't need to have a start or end
        var eventObject = {
          title: $.trim($(this).text()) // use the element's text as the event title
        };

        // store the Event Object in the DOM element so we can get to it later
        $(this).data('eventObject', eventObject);

        // make the event draggable using jQuery UI
        $(this).draggable({
          zIndex: 1070,
          revert: true, // will cause the event to go back to its
          revertDuration: 0 //  original position after the drag
        });

      });
    }
    ini_events($('#external-events div.external-event'));

    /* initialize the calendar
     -----------------------------------------------------------------*/
    //Date for the calendar events (dummy data)
    var date = new Date();
    var d = date.getDate(),
      m = date.getMonth(),
      y = date.getFullYear();
    $('#calendar').fullCalendar({
      header: {
        left: 'prev,next today',
        center: 'title',
        right: 'agendaDay,agendaWeek,month'
      },
      defaultView: 'agendaWeek',
      buttonText: {
        today: 'today',
        month: 'month',
        week: 'week',
        day: 'day'
      },
      loading: function(isLoading, view) {
        if (isLoading) { // isLoading gives boolean value
          $('.loader2').show();
        } else {
          $('.loader2').hide();
        }
      },
      //Random default events
      events: '/events',
      firstDay: 1,
      editable: false,
      droppable: false,
      height: "auto",
      eventClick: function(event) {
        if (event.url) {
          window.open(event.url);
          return false;
        }
      }

    });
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
@endpush

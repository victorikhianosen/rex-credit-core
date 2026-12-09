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

@endpush

@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">

    @include('partials.search_bar')

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Add Customer Group</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        @include('partials.flash')

        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        <div class="box box-info">
            <form action="{{$url}}" class="form-horizontal" method="post" enctype="multipart/form-data" id="form">
                @csrf
                <input type="hidden" name="back_url" value="/borrowers/groups/add_borrowers_group">
                <input type="hidden" name="add_group" value="1">
                <div class="box-body">
                    <p>If you give group loans, you can use this page to create group of borrowers.</p>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Required Fields:</div>
                    </div>
                    <div class="form-group">
                        <label for="inputGroupName" class="col-sm-2 control-label">Group Name</label>
                        <div class="col-sm-10">
                            <input type="text" name="group_name" class="form-control" id="inputGroupName" placeholder="Group Name" value="{{ old('group_name',  optional($group)->group_name ?? '') }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputBorrowerIds" class="col-sm-2 control-label">Borrowers</label>
                        <div class="col-sm-10">
                            <select class="form-control borrowers_select" name="group_borrower_ids[]" id="inputBorrowerIds" multiple>
                                @foreach($borrowers as $borrower)
                                <option value="{{ $borrower->id }}" @if(in_array($borrower->id, old('group_borrower_ids', $groupBorrowerIds ?? [])))
                                    selected
                                    @endif>
                                    {{ $borrower->first_name }} {{ $borrower->last_name }} - {{ $borrower->business_name }} - {{ $borrower->unique_number }}
                                </option>
                                @endforeach
                            </select>
                            Max 200 borrowers allowed in group
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                    </div>

                    <div class="form-group">
                        <label for="inputGroupLeader" class="col-sm-2 control-label">Group Leader</label>
                        <div class="col-sm-3">
                            <select class="form-control" name="group_leader_borrower_id" id="inputGroupLeader">
                                <option value=""></option>
                                @foreach($borrowers as $borrower)
                                <option value="{{ $borrower->id }}" @if(old('group_leader_borrower_id', $group->group_leader ?? '') == $borrower->id)
                                    selected
                                    @endif>
                                    {{ $borrower->first_name }} {{ $borrower->last_name }}
                                </option>
                                @endforeach
                            </select>
                            <i>Select Borrowers above to update this field</i>
                        </div>
                    </div>


                    <div class="form-group">
                        <label for="inputGroupLoanOfficer" class="col-sm-2 control-label">Loan Officer</label>
                        <div class="col-sm-3">
                            <select class="form-control" name="group_loan_officer_id" id="inputGroupLoanOfficer">
                                <option value=""></option>
                                @foreach($loanOfficers as $officer) <!-- Assuming $loanOfficers is provided in the controller -->
                                <option value="{{ $officer->id }}" @if(old('group_loan_officer_id', $group->group_loan_officer_id ?? '') == $officer->id)
                                    selected
                                    @endif>
                                    {{ $officer->first_name}} {{$officer->last_name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>


                    <div class="form-group">
                        <label for="inputCollectorName" class="col-sm-2 control-label">Collector Name</label>
                        <div class="col-sm-10">
                            <input type="text" name="group_collector_name" class="form-control" id="inputCollectorName" placeholder="Collector Name" value="{{ old('group_collector_name', $group->collector_name ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputMeetingSchedule" class="col-sm-2 control-label">Meeting Schedule</label>
                        <div class="col-sm-10">
                            <input type="text" name="group_meeting_schedule" class="form-control" id="inputMeetingSchedule" placeholder="Meeting Schedule" value="{{ old('group_meeting_schedule', $group->meeting_schedule ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputGroupDescription" class="col-sm-2 control-label">Description</label>
                        <div class="col-sm-10">
                            <textarea name="group_description" class="form-control" id="inputGroupDescription" rows="3">{{ old('group_description', trim( optional($group)->description) ?? '') }}</textarea>
                        </div>
                    </div>
                    <!-- <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields" target="_blank">Click here to add custom fields on this page</a></small></p> -->

                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onClick="parent.location='/borrowers/groups/add_borrowers_group'">Back</button>
                        <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait">Submit</button>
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
        $('#inputBorrowerIds').on('change', function() {
            var selected_val = $("#inputGroupLeader").val();
            var selected_text = $("#inputGroupLeader").text();
            $('#inputGroupLeader option[value!=selected_val]').remove();
            $("#inputBorrowerIds option:selected").each(function() {

                var $this = $(this);
                if ($this.length) {
                    var optionExists = ($('#inputGroupLeader option[value=' + $(this).val() + ']').length > 0);
                    if (!optionExists) {
                        $('#inputGroupLeader').append("<option value='" + $(this).val() + "'>" + $(this).text() + "</option>");
                        var exists = 0 != $('#inputGroupLeader option[value=' + selected_val + ']').length;

                        if (exists)
                            $("#inputGroupLeader").val(selected_val);
                        else
                            $("#inputGroupLeader").val($("#inputGroupLeader option:first").val());
                    }
                }
            });
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".borrowers_select").select2({
            placeholder: "Choose Borrowers or Search by Name"


        });

    });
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
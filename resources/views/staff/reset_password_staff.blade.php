@extends('layouts.admin')

@section('page-title')
{{__('Project Dashboard')}}
@endsection

@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<!-- <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script> -->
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
        <h1>{{isset($staff) ? "Edit Staff" : "Add Staff"}} <small><a href="/staff/view_staff_account" >back</a></small></h1>
    </section>

    <!-- Main content -->
    <section class="content">

        @include('partials.flash')

        <div class="box box-info" data-select2-id="7">
            <form class="form-horizontal" method="post" enctype="multipart/form-data" id="form" action="/staff/updated_password/{{isset($staff)}}" >
                @csrf
                <div class="box-body" data-select2-id="6">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Update {{$staff->first_name}} {{$staff->last_name}} Password</div>
                    </div>
                   
                    <div class="form-group">

                        <label for="inputStaffFirstName" class="col-sm-3 control-label">New Password</label>
                        <div class="col-sm-9">
                            <input type="password" name="password" class="form-control" id="password" placeholder="Password123" value="" required="">
                        </div>

                    </div>
                    <div class="form-group">

                        <label for="inputStaffLastName" class="col-sm-3 control-label">Confirm Password</label>
                        <div class="col-sm-9">
                        <input type="password" name="password_confirmation" class="form-control" id="password_confirmation" placeholder="Password123" value="" required="">
                        </div>

                    </div>
                   
                       

                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                </div><!-- /.box-footer -->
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
        var unique_id_str = '3434asdf';
        // jQuery.ajax({
        //     url: '/s3_uploader/generate_unique_id.php',
        //     type: 'post',
        //     data: {
        //         filename: filename
        //     },
        //     success: function(data) {
        //         data = JSON.parse(data);
        //         if (data !== null) {
        //             unique_id_str = data.unique_filename;
        //         }
        //     },
        //     async: false
        // });
        return unique_id_str;
    }

    function storetemp(filename) {
        $.post('/uploader/save_temp_files', {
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
        $(".show_hide_advance_settings").on("click", function(e) {
            e.preventDefault()
            if ($(this).text() == "Hide") {
                $(this).text("Show")
            } else $(this).text("Hide")
            $(".slidingDivAdvanceSettings").toggle(100)
        })

        $(".viewAll").on("click", function(e) {
            $(`input:checkbox.${$(this).attr("data-class")}`).prop('checked', true);
        })

        $('#add_form').on('submit', function(e) {

            var borrower_firstname = $.trim($('#inputBorrowerFirstName').val());
            var borrower_business_name = $.trim($('#inputBorrowerBusinessName').val());
            // Check if empty of not
            if (((borrower_firstname === '')) && (borrower_business_name === '')) {
                $.alert({
                    title: "Error",
                    content: "You must type at least <b>First Name</b> <u>And/Or</u> <b>Business Name</b>.",
                    type: "red"
                });
                return false;
            }
            $('.submit-button').prop('disabled', true);
            $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
            return true;
        });
        $('#inputBorrowerDob').datepick({
            maxDate: '2004-04-22',
            defaultDate: '22/04/2004',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1920'
        });

        $("#datepicker").datepicker({
            autoclose: true,
            todayHighlight: true,
        });

    })
</script>
<script>
    $(function() {
        $('#inputStaffDob').datepick({
            maxDate: '2004-07-22',
            defaultDate: '22/07/2004',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1920'
        });


    });
</script>

@endpush
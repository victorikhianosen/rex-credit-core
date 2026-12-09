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
        <h1>Loan Officers
            <!-- <small><a href="/support/solutions/articles/17000013971-add-borrower" target="_blank">Help</a></small> -->
        </h1>
    </section>
    @include('partials.flash')

    <!-- Main content -->
    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>
        <div class="well">
        Here you can add loan officers who can be assigned to borrowers. These loan officers can be existing staff members who are registered at <b>Admin</b> →
         <b>Manage Staff</b> → <a href="/staff/view_staff_account" target="_blank">Staff</a>
          or they can be unregistered staff who do not have access to the system. If they do not have access to the system, <u>you are not charged for these users</u>. You can use these loan officers in <b>Borrowers</b> → <a href="/borrowers/add_borrower" target="_blank">Add Borrower</a> → <b>Loan Officer Access</b> and then download collection sheets for them in <b>Collection Sheets</b>.<br><br>
        
        You can also restrict loan officers so when they login into TribeArc, they can only view their own borrowers and loans.<br><br>
         </div>
        <div class="box box-info">
            <div class="box-body table-responsive">
            <div class="btn-group-horizontal">
                <a type="button" class="btn bg-olive margin-bottom" href="/admin/add_loan_officer">Add Loan Officer</a>
            </div>
                <div id="view_loan_officers_wrapper" class="dataTables_wrapper form-inline dt-bootstrap no-footer"><div class="row"><div class="col-sm-6"></div><div class="col-sm-6"><div id="view_loan_officers_filter" class="dataTables_filter"><label>Search:<input type="search" class="form-control input-sm" placeholder="" aria-controls="view_loan_officers"></label></div></div></div><div class="row"><div class="col-sm-12"><div class="table-responsive"><table id="view_loan_officers" class="table table-bordered dataTable no-footer" role="grid">
                <thead>
                    <tr class="bg-gray" role="row"><th class="sorting_disabled" rowspan="1" colspan="1" style="width: 216.091px;">Name</th><th class="sorting_disabled" rowspan="1" colspan="1" style="width: 136.091px;">Branch</th><th class="sorting_disabled" rowspan="1" colspan="1" style="width: 216.091px;">Staff</th><th class="sorting_disabled" rowspan="1" colspan="1" style="width: 230.091px;">Restrict Access?</th><th class="sorting_disabled" rowspan="1" colspan="1" style="width: 103.091px;">Action</th></tr>
                </thead>
                <tbody>
                    <tr role="row" class="odd">
                        <td>Opeyemi Toheeb</td>
                        <td>Branch #1<br>
                        </td>
                        <td>Opeyemi Toheeb
                        </td>
                        <td>No</td> 
                        <td>
            <div class="btn-group-vertical">
                
                    <a type="button" class="btn btn-xs btn-default btn-block " href="/admin/add_loan_officer?edit_loan_officer=1&amp;loan_officer_id=82176">Edit</a>
                    @canDelete <a type="button" class="btn btn-xs btn-default btn-block  confirm_action" href="?loan_officer_action=delete&amp;loan_officer_id=82176" actionconfirm="Delete">Delete</a> @endcanDelete
            </div>
                        </td>       
                    </tr></tbody>
                </table></div></div></div><div class="row"><div class="col-sm-5"></div><div class="col-sm-7"></div></div></div>
            </div><!-- /.box-body -->
        </div><!-- /.box -->
      <script type="text/javascript" language="javascript">
        $(document).ready(function() {
          var dataTable = $('#view_loan_officers').DataTable( {
          "paging": false,
           "fixedHeader": {
            "header": false,
            "footer": false
           },
          "lengthChange": true,
          "searching": true,
          "ordering": false,
          "info": false,
          "autoWidth": true,
          "iDisplayLength": 100,
          
          "order": [[0, "desc" ]],
          "drawCallback": function( settings ) {
            $("#view_loan_officers").wrap( "<div class='table-responsive'></div>" );
            }
        });
      });
    </script>
    <script>
    $( "#pre_loader" ).hide();
    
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
    })
</script>
@endpush
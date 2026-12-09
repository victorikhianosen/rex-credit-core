@extends('layouts.admin')

@section('page-title')
{{__('View Borrowers Groups')}}
@endsection

@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
@endpush


@section('content')
<div class="content-wrapper">
     @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Sahal Group - View Group Details</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-lg-3 col-xs-6 row-5">
                <div class="box box-danger bg-gray" style="min-height:140px;">
                    <div class="box-body">
                        <h4>Sahal Group</h4>
                        <div class="btn-group-horizontal">
                            <a type="button" class="no-margin" href="/borrowers/groups/add_borrowers_group?edit_group=1&group_id=40219">Edit</a>{{-- <a type="button" class="margin confirm_action" href="/borrowers/groups/view_borrowers_groups_branch?delete_group=delete&group_id=40219" actionconfirm="Delete">Delete</a> --}}
                        </div><button type="button" class="btn btn-xs btn-info" onClick="parent.location='/borrowers/groups/view_borrowers_groups_branch'">Back to All Groups</button><br><br>
                    </div>
                </div>
            </div>
            <!-- ./col -->
            <div class="col-lg-3 col-xs-6 row-5">
                <div class="box box-success bg-gray" style="min-height:140px;">
                    <div class="box-body">
                        <h4>James Watson</h4>
                        <p><b>Group Leader</b></p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-xs-6 row-5">
                <div class="box box-warning bg-gray" style="min-height:140px;">
                    <div class="box-body">
                        <h4>Abejoye Titi</h4>
                        <p><b>Collector Name</b></p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-xs-6 row-5">
                <div class="box box-info bg-gray" style="min-height:140px;">
                    <div class="box-body">
                        <h4>Mondays, Tuesdays, Wednesdays</h4>
                        <p><b>Meeting Schedule</b></p>
                    </div>
                </div>
            </div>
        </div>
        <!-- /.row -->
        <div class="btn-group-horizontal">
            <a type="button" class="btn bg-blue margin-right" href="/repayments/add_bulk_repayments_for_group?group_id=40219">Add Bulk Repayments for Sahal Group</a><a type="button" class="btn bg-blue margin-right" href="/borrowers/bulk_update_borrower_group_with_loan_officers?group_id=40219" target="_blank">Bulk Update Members with Loan Officers</a><a type="button" class="btn bg-red margin-right" href="/send_messages/send_email_to_all_borrowers?group_message=1&email_borrower_group_ids[]=40219">Send Email to Group</a><a type="button" class="btn bg-red margin-right" href="/send_messages/send_sms_to_all_borrowers?group_message=1&mobile_borrower_group_ids[]=40219">Send SMS to Group</a>
        </div>
        <h4 class="text-bold">Members</h4>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-borrowers-group" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">
                                    View
                                </th>
                                <th>
                                    Full Name
                                </th>
                                <th>
                                    Business
                                </th>
                                <th>
                                    Unique#
                                </th>
                                <th>
                                    Mobile
                                </th>
                                <th>
                                    Email
                                </th>
                                <th class="text-right">
                                    Total Paid
                                </th>
                                <th class="text-right">
                                    Open Loans Balance
                                </th>
                                <th>
                                    Status
                                </th>
                                <th class="not-export-col">
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tfoot class="bg-gray">
                            <tr>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <script type="text/javascript" language="javascript">
            $(document).ready(function() {

                var dataTable = $('#view-borrowers-group').DataTable({
                    "dom": '<"pull-left"f>r<"pull-right"l>tip',
                    "fixedHeader": {
                        "header": true
                    },
                    "autoWidth": true,
                    "lengthMenu": [
                        [20, 50, 100, 250, 500, 2500],
                        [20, 50, 100, 250, 500, "2500 (Slow)"]
                    ],
                    "iDisplayLength": 50,
                    "processing": true,
                    "serverSide": true,
                    "language": {
                        "processing": "<img src='/images/ajax-loader.gif'> Processing..",
                        "searchPlaceholder": "Search records",
                        "emptyTable": "No data found",
                        search: ""
                    },
                    "columnDefs": [{
                            "targets": [0, 6, 7, 8, 9], // column or columns numbers
                            "orderable": false
                        },

                        {
                            className: "text-right",
                            "targets": [6, 7]
                        }
                    ],
                    "ajax": {
                        url: "/borrowers/process_borrowers_branch?page_current=view_group_details&group_id=40219", // json datasource
                        type: "post", // method  , by default get
                        error: function() { // error handling
                            $(".view-borrowers-group-error").html("");
                            $("#view-borrowers-group").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                            $("#view-borrowers-group-processing").css("display", "none");

                        }
                    },
                    stateSave: false
                });

                var buttons = new $.fn.dataTable.Buttons(dataTable, {
                    buttons: [{
                        extend: 'collection',
                        text: 'Export Data',
                        buttons: [{
                                text: 'Print',
                                extend: 'print',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'Copy',
                                extend: 'copyHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'Excel',
                                extend: 'excelHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            },
                            {
                                text: 'CSV',
                                extend: 'csvHtml5',
                                exportOptions: {
                                    columns: ':visible:not(.not-export-col)'
                                },
                                footer: true
                            }
                        ]
                    }]
                }).container().appendTo($('#export_button'));
            });
        </script>

        <div class="box no-border">
            <div class="loan_tabs">
                <div data-pws-tab="tab_open_loans" data-pws-tab-name="Open Loans"></div>
                <div data-pws-tab="tab_repayments" data-pws-tab-name="Group Repayments"></div>
                <div data-pws-tab="tab_schedule" data-pws-tab-name="Group Schedule"></div>
                <div data-pws-tab="tab_pending_dues" data-pws-tab-name="Pending Dues"></div>
                <div data-pws-tab="tab_comments" data-pws-tab-name="Group Comments"></div>
                <div data-pws-tab="tab_savings" data-pws-tab-name="Savings"></div>
            </div>
        </div>
        <script>
            $("#pre_loader").hide();
        </script>

    </section>
</div><!-- /.content-wrapper -->
</div><!-- ./wrapper -->

<!-- Modal -->
<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Last 10 Comments</h4>
            </div>

            <div class="modal-body">

            </div>

            <div class="add_comment_modal margin">
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title">Add Comment</h3>
                    </div>
                    <form class="form-horizontal" method="post" enctype="multipart/form-data" name="add_comments_form" id="add_comments_form">
                        <input type="hidden" name="add_comments" value="1">
                        <input type="hidden" name="loan_id" value="">
                        <div class="form-group">

                            <label for="inputcommentsStaff" class="col-sm-3 control-label">By</label>
                            <div class="col-sm-9">
                                <div style="margin:7px 0 0 0;">Tommy Henry</div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputcommentsDescription" class="col-sm-3 control-label">Comments</label>
                            <div class="col-sm-9">
                                <textarea name="comments_description" class="form-control" id="inputcommentsDescription" rows="4" required></textarea>
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-info pull-right">Submit</button>
                        </div><!-- /.box-footer -->
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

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
<script>
    function get_loan_comments(id) {
        $('input[name=loan_id]').val(id);
        $.get("/loans/loan_comments/get_loan_comments", {
            "id": id
        }, function(data) {
            data = JSON.parse(data);
            if (data !== null) {
                $(".modal-body").html(data.comments);
            }
        });
    }
    $(document).ready(function() {
        $("#myModal").on("show.bs.modal", function(e) {
            $(".modal-body").html('<i>Loading. Please Wait... <i class="fa fa-spinner fa-spin"></i></i>');
            var id = $(e.relatedTarget).data('target-id');
            get_loan_comments(id);
        });
        $("#add_comments_form").submit(function(e) {
            $(".add_comment_modal").hide();
            $(".modal-body").html('<i>Adding Comment. Please Wait... <i class="fa fa-spinner fa-spin"></i></i>');
            var url = "/loans/loan_comments/add_comments_modal";
            var loan_id = $('input[name=loan_id]').val();
            $.ajax({
                type: "POST",
                url: url,
                data: $(this).serialize(), // serializes 
                success: function(data) {
                    get_loan_comments(loan_id);
                    $(".add_comment_modal").show();
                },
                error: function() {
                    $(".add_comment_modal").show();
                }
            });

            e.preventDefault(); // avoid to execute the actual submit of the form.
        });
    });
</script>


<script>
    $(document).ready(function() {
        var spinner = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> <b>Loading. Please wait...</b>';
        var menuClass = '.loan_tabs';

        var loadTab = function(tabName) {

            if (tabName) {
                var d = document.querySelector('div[data-pws-tab="' + tabName + '"]');
                if (d) {
                    if (d.innerHTML === "") {
                        d.innerHTML = spinner;
                    }
                    if (d.innerHTML === spinner) {
                        // here are remote page request
                        var url = "tabs/" + tabName + "?group_id=40219";
                        $('div[data-pws-tab="' + tabName + '"]').load(url);
                    }
                }
            }
        };

        $(menuClass)
            .pwstabs({
                effect: 'none',
                responsive: true,
                mobile_text: 'click here',
                theme: 'pws_theme_grey',
                defaultTab: 1,

                onBeforeChange: function(tabName) {
                    loadTab(tabName);
                },

                onAfterInit: function() {
                    loadTab($(this.defaultTab).attr('data-pws-tab'));
                }
            });
    });
</script>
@endpush
@extends('layouts.admin')

@section('page-title')
{{__('View Loan Branch')}}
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

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>{{ucwords($type)}} Loan Report between {{$date[0] . ' to ' . $date[1]}}
            <!-- <small><a href="/support/solutions/articles/17000013916-view-all-loans-branch" target="_blank">Help</a></small> -->
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
       

        <div class="row">
            <div class="col-xs-6">
                <div class="pull-left">
                    <div id="export_button">
                    </div>
                </div>
            </div>
            <div class="col-xs-6">

            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-loans" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                 <th class="">
                                    S/N
                                </th>
                                <th>
                                    Account Officer
                                </th>
                                <th>
                                    Customer Name
                                </th>
                                <th>
                                    Product
                                </th>
                                <th class="text-right">
                                    Linked Saving Account No
                                </th>
                                <th class="text-right">
                                    Date Approved
                                </th>
                                <th class="text-right">
                                    Loan Amount
                                </th>
                                <th class="text-right">
                                    Tenure (Months)
                                </th>
                                <th class="text-right">
                                    Employer
                                </th>
                                <th>
                                    Command
                                </th>
                                <th>
                                    IPPIS Number
                                </th>
                                <th>
                                    Date of Birth
                                </th>
                                <th>
                                    Gender
                                </th>
                                <th>
                                    Phone
                                </th>
                            </tr>
                        </thead>
                        <tbody class="">
                        @if($loans)
                            @foreach($loans as $k=>$l)
                            <tr>
                                <th style="text-align:right">{{$k+1}}</th>
                                <th style="text-align:right">{{$l->officer_name}}</th>
                                <th style="text-align:right">{{$l->first_name . ' ' .$l->last_name}}</th>
                                <th style="text-align:right">{{$l->loanProduct->loan_product_name}}</th>
                                <th style="text-align:right">{{$l->savings_account_no}}</th>
                                <th style="text-align:right">{{$l->date_approved==Null || $l->date_approved=='' ? 'N/A' : date('F d, Y, h:i a', strtotime($l->date_approved))}}</th>
                                <th style="text-align:right">N{{number_format($l->approved_amount,2,'.',',')}}</th>
                                <th style="text-align:right">{{$l->approved_tenor}}</th>
                                <th style="text-align:right">{{$l->employer}}</th>
                                <th style="text-align:right">{{$l->command}}</th>
                                <th style="text-align:right">{{$l->ippis}}</th>
                                <th style="text-align:right">{{$l->dob}}</th>
                                <th style="text-align:right">{{$l->gender}}</th>
                                <th style="text-align:right">{{$l->phone}}</th>
                            </tr>
                            @endforeach
                        @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <script type="text/javascript" language="javascript">
            $(document).ready(function() {

             

                var dataTable = $('#view-loans').DataTable({
                    "dom": '<"pull-left"f>r<"pull-right"l>tip',
                    "order": [0, 'asc'],
                    "fixedHeader": {
                        "header": true
                    },
                    "autoWidth": true,
                    "processing": false,
                    "serverSide": false,
                    "language": {
                        "processing": "<img src='/images/ajax-loader.gif'> Processing..",
                        "searchPlaceholder": "Search loans",
                        "emptyTable": "No data found. To add a loan, visit <b>Loans</b>(left menu) --- <a href='/loans/add_loan'><b>Add Loan</b></a>",
                        search: ""
                    },
                    "columnDefs": [{
                        "targets": [0, 9, 10],
                        "orderable": false
                    }, {
                        className: "text-right",
                        "targets": [4, 5, 6, 7, 8]
                    }],
                    
                    "lengthMenu": [10, 25, 50, 100, 500, 1000]
                });


                var buttons = new $.fn.dataTable.Buttons(dataTable, {
                    buttons: [{
                        extend: 'collection',
                        text: 'Export Data for this page',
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
     
    </section>
</div><!-- /.content-wrapper -->

@endsection

@push('script')

<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<!-- REQUIRED JS SCRIPTS -->
<script>
    $(document).ready(function() {
        initialise_confirm_action();
    });
</script>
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
        //Initialize Select2 Elements
        $(".loan_status_id_select").select2({
            placeholder: "All Loans Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".loan_scheme_id_select").select2({
            placeholder: "All Repayment Methods"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".loan_product_id_select").select2({
            placeholder: "All Loan Products"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loan Officers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".loan_disbursed_by_id_select").select2({
            placeholder: "All Disbursed By"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collateral_status_id_select").select2({
            placeholder: "All Collateral Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".bank_account_select").select2({
            placeholder: "All Bank Accounts"

                ,
            allowClear: true
        });

    });
</script>
<script>
    function get_loan_comments(id) {
        $('input[name=loan_id]').val(id);
        $.post("/loans/loan_comments/get_loan_comments", {
            "id": id
        }, function(data) {
            if (data !== null) {
                let comments = data.comments;
                let allComments = "";
                for (let index = 0; index < comments.length; index++) {
                    const comment = comments[index];
                    let c = `
                      <div class="box-comment">
                            <!-- User image -->
                            <img src="/images/face_image_placeholder.png" class="img-circle" alt="User Image">
                            <div class="comment-text">
                                <span class="username">
                                    ${comment.staff.first_name} ${comment.staff.last_name}
                                    <span class="text-muted pull-right">
                                        ${comment.created_at}
                                    </span>
                                </span>
                                ${comment.comments}<br>`
                    if (comment.files != "") {
                        c = c + `<div class="content_files"><a target="_blank" href="/${comment.file}" target="_blank">view file</a></div>`

                    }
                    c = c + `<span class="text-muted pull-right"><div class="btn-group-horizontal"><a type="button" class="btn bg-white btn-xs text-bold" href="/loans/loan_comments/add_comments?edit_comments=1&comments_id=${comment.id}&tab=tab_comments">Edit</a>@canDelete <a type="button" class="btn bg-white btn-xs text-bold confirm_action" href="/loans/loan_comments/delete_comment/${comment.id}" actionconfirm="Delete">Delete</a> @endcanDelete</div></span>
                            </div>
                        </div>`;

                    allComments += c;
                }
                $(".modal-body").html(allComments);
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
<!-- Modal -->
<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Last 10 Comments</h4>
            </div>
            <div class="modal-body1">

            </div>
            <div class="modal-body box-footer box-comments">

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
                                <div style="margin:7px 0 0 0;">{{auth()->user()->first_name}} {{auth()->user()->last_name}}</div>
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

@endpush
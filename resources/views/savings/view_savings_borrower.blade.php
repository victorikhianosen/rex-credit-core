@extends('layouts.admin')

@section('page-title')
{{ __('Home Branch') }}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css"
    href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript"
    src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
</script>
@endpush

@section('content')
<div class="content-wrapper">
     @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>{{ $borrower->displayName() }} - View Savings Accounts</h1>
    </section>

    <!-- Content Wrapper. Contains page content -->
    <section class="content">
        <div class="box box-widget">
            <div class="box-header with-border">
                <div class="row">
                @if(session('message'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('message') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
                    <div class="col-sm-4">
                        <div class="user-block">
                        <img class="img-circle" src="{{ app(\App\Services\FileUploadService::class)->displayUrl($borrower->photo, '/images/face_image_placeholder.png') }}">
                            <span class="username">
                                {{ $borrower->displayName() }}
                            </span>
                            <span class="description" style="font-size:13px; color:#000000">{{$borrower->unique_number }}1<br>
                            </span>
                        </div><!-- /.user-block -->
                    </div><!-- /.col -->
                    <div class="col-sm-4">
                        <div class="btn-group-horizontal">
                            <a type="button" class="btn bg-navy margin-right" href="/loans/view_loans_borrower?borrower_id={{$borrower->id}}">View All Loans</a>
                            <a type="button" class="btn bg-purple margin-right" href="/borrowers/kyc-review?borrower_id={{$borrower->id}}">
                                <i class="fa fa-id-card"></i> KYC Review
                            </a>
                        </div>
                        </ul>
                    </div>
                    <div class="col-sm-4">
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown">Borrower Loans Statement
                                <span class="fa fa-caret-down"></span>
                            </button>
                            <ul class="dropdown-menu" role="menu">

                                <li><a href="/loans/statement?borrower_id={{$borrower->id}}&type=download" target="_blank">Download Statement</a></li>

                                <li><a href="/loans/downloads/client_statement/generate_statement?borrower_id={{$borrower->id}}&send_borrower_statement=1&type=email" target="_blank">Email Statement to Borrower</a></li>

                                <!-- <li><a href="/admin/format_borrower_reports" target="_blank">Format Report</a></li>

                                <li><a href="/admin/rename_borrower_reports" target="_blank">Rename Report Headings</a></li>

                                <li><a href="/admin/download_borrower_statements" target="_blank">Download Multiple Borrower Statements</a></li> -->
                            </ul>
                        </div>
                    </div>
                </div><!-- /.row -->
            </div>
            <div id="borrower_box_module">
                <div class="collapse" id="collapseExample" aria-expanded="false">
                    <div class="box-header">
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="user-block">
                                    <span class="description" style="font-size:13px; color:#000000">
                                        <a class="btn btn-sm badge" href="/borrowers/add_borrower?edit_record=1&borrower_id={{$borrower->id}}">Edit</a>{{-- | <a class="btn btn-sm badge delete-borrower-link" href="/borrowers/delete_borrower?borrower_id={{$borrower->id}}">Delete</a> --}}<br>
                                        <a href="/borrowers/move_borrower_to_another_branch?borrower_id={{$borrower->id}}">Move Borrower to Another Branch</a>
                                        <br>Create Date: {{$borrower->created_at}}
                                        {{$borrower->credit_score ? ' <br> Credit Score:' . $borrower->credit_score : ''}}
                                        <!-- {{$borrower->business_name!='' ? ' <br>' . $borrower->business_name . ', ' . $borrower->working_status : ' '}} -->
                                        <br> Loan Officer: {{ $borrower->Officer ? $borrower->Officer->first_name . ' ' . $borrower->Officer->last_name : 'N/A' }}
                                    </span>
                                </div><!-- /.user-block -->
                            </div><!-- /.col -->
                            <div class="col-sm-4">
                                <ul class="list-unstyled">
                                    <li><b>Address:</b> {{$borrower->address}}</li>
                                    <li><b>City:</b> {{$borrower->city}}</li>
                                    <li><b>Province:</b> {{$borrower->state}}</li>
                                    <li><b>Zipcode:</b> {{$borrower->zipcode}}</li>
                                    <li><b>Amount Requested:</b> </li>
                                </ul>
                            </div>
                            <div class="col-sm-4">
                                <ul class="list-unstyled">
                                    <li><b>Landline:</b> {{$borrower->phone}}</li>
                                    <li><b>Email:</b> <a onClick="javascript:window.open('mailto:{{$borrower->email}}', 'mail');event.preventDefault()" href="mailto:{{$borrower->email}}">{{$borrower->email}}</a>
                                        <div class="btn-group-horizontal">
                                            <a type="button" class="btn-xs bg-red" href="/send_messages/send_email_to_borrower?borrower_id={{$borrower->id}}&show_savings_selection=1">Send Email</a>
                                            <!-- <a type="button" class="btn-xs bg-blue margin" href="/send_messages/send_esignature_email_to_borrower?borrower_id={{$borrower->id}}">Send PDF Files for E-Signature</a> -->
                                        </div>
                                    </li>
                                    <li><b>Mobile:</b> {{$borrower->phone}}
                                        <div class="btn-group-horizontal">
                                            <a type="button" class="btn-xs bg-red" href="/send_messages/send_sms_to_borrower?borrower_id={{$borrower->id}}&show_savings_selection=1">Send SMS</a>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div><!-- /.row -->
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-2 col-md-offset-5" id="show_hide_borrower_box">
                        <a role="button" id="borrower_box_show_hide_button" type="button" class="collapsed  btn bg-gray btn-xs text-bold" data-toggle="collapse" href="#collapseExample" aria-expanded="false" aria-controls="collapseExample"></a>
                    </div>
                </div>
            </div>
        </div>
        <div class="box box-widget">
            <div class="box-header with-border">
                <div class="row">
                    <!-- <div class="col-xs-6">
                        <a href="/borrowers/restrict_borrower?borrower_id={{$borrower->id}}">Add/Edit Restriction on Borrower</a>
                    </div> -->
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xs-6">
                <div class="pull-left">
                    <div id="export_button">
                    </div>
                </div>
            </div>
            <div class="col-xs-6">
                <div class="pull-right">

                    <!-- <div class="btn-group-horizontal">
                        <a type="button" class="btn btn-default" href="/home/filter_table_columns.php?filter_type=view_savings_borrower">Show/Hide Columns</a>
                    </div> -->
                </div>
            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-savings-borrower-{{$borrower->id}}" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">

                                </th>
                                <th>
                                    Name
                                </th>
                                <th>
                                    Account#
                                </th>
                                <th>
                                    Product
                                </th>
                                <th>
                                    Ledger Balance
                                </th>
                                <th>
                                    LastTransaction
                                </th>
                                <th>
                                    Status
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
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <script type="text/javascript" language="javascript">
            $(document).ready(function() {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });

                var dataTable = $('#view-savings-borrower-{{$borrower->id}}').DataTable({
                    "searching": false,
                    "paging": false,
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
                        "emptyTable": "No data found. <b><a href=\"/savings/add_savings_account_branch?borrower_id={{$borrower->id}}\">Click here to Add Savings Account.</a></b>",
                        search: ""
                    },
                    "columnDefs": [{
                            "targets": [0, 5, 6], // column or columns numbers
                            "orderable": false
                        },

                        {
                            className: "text-right",
                            "targets": [4]
                        }
                    ],
                    "ajax": {
                        url: "<?php echo $url ?>", // json datasource
                        type: "post", // method  , by default get
                        error: function() { // error handling
                            $(".view-savings-borrower-{{$borrower->id}}-error").html("");
                            $("#view-savings-borrower-{{$borrower->id}}").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                            $("#view-savings-borrower-{{$borrower->id}}-processing").css("display", "none");

                        }
                    },
                    stateSave: false,
                    "footerCallback": function(row, data, start, end, display) {
                        var api = this.api(),
                            data;
                        var sumVal = function(nStr, inD, outD, sep) {
                            nStr += '';
                            var dpos = nStr.indexOf(inD);
                            var nStrEnd = '';
                            if (dpos != -1) {
                                nStrEnd = outD + nStr.substring(dpos + 1, nStr.length);
                                nStr = nStr.substring(0, dpos);
                            }
                            var rgx = /(\d+)(\d{3})/;
                            while (rgx.test(nStr)) {
                                nStr = nStr.replace(rgx, '$1' + sep + '$2');
                            }
                            return nStr + nStrEnd;
                        };
                        // Remove the formatting to get integer data for summation
                        var intVal = function(i) {
                            if (typeof i === 'string') {
                                i = i.replace(/[\$,]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '');
                                i = i.replace(/[\$.]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '.');
                                i = i * 1;

                                return i;
                            } else if (typeof i === 'number') {

                                return i;
                            } else {
                                return 0;
                            }
                        };
                        // Total over this page
                        pageTotal4 = api
                            .column(4, {
                                page: 'current'
                            })
                            .data()
                            .reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);

                        // Update footer
                        var ss = '' + pageTotal4.toFixed(2).toString() + '';
                        ss = sumVal(ss, ".", ".", ",");
                        $(api.column(4).footer()).html(ss + '');
                    }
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
<script>
    document.querySelectorAll('.delete-borrower-link').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();

            if (!confirm('Are you sure, this action cannot be reversed?')) {
                return;
            }

            const url = this.getAttribute('href');

            fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                },
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert(data.success); 
                    location.reload();  
                } else {
                    alert(data.error); 
                }
            })
            .catch(error => {
                console.error('There was a problem with the fetch operation:', error);
                alert('An error occurred: ' + error.message);
            });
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

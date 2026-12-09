@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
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
        <h1>Individual Customer Report</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="">
            <div class="mb-3">
                <label for="start_date">Start Date:</label>
                <input type="date" id="start_date">
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date">
                <button id="filter" class="btn btn-primary btn-sm">Filter</button>
                <button id="reset" class="btn btn-secondary btn-sm">Reset</button>

                <button id="export" class="btn btn-success btn-sm">Export Customers</button>
                
            </div>

            <table id="customers-table" class="table table-bordered">
                <thead>
                    <tr>
                        <th>CustomerID</th>
                        <th>Full Name</th>
                        <th>Address</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>LGA</th>
                        <th>State</th>
                        <th>DOB</th>
                        <th>Country</th>
                        <th>Means of ID</th>
                        <th>ID Number</th>
                        <th>Next of Kin</th>
                        <th>Next of Kin Phone</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tfoot>
                    <tr>
                        <th colspan="14"></th>
                    </tr>
                </tfoot>
            </table>

        </div>


    </section>
</div>

@endsection

@push('script')
<script>
    document.getElementById('export').addEventListener('click', function() {
        const btn = this;
        btn.disabled = true;
        btn.innerText = 'Exporting...';

        fetch("{{ route('customers.export') }}")
            .then(response => response.json())
            .then(data => {
                btn.disabled = false;
                btn.innerText = 'Export Customers';
                if (data.download_url) {
                    window.open(data.download_url, '_blank');
                } else {
                    alert('Export failed!');
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerText = 'Export Customers';
                alert('Error exporting file.');
            });
    });
</script>


<script type="text/javascript">
    // $(document).ready(function() {

    //     $.ajaxSetup({
    //         headers: {
    //             'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    //         }
    //     });


    //     $(function() {
    //         var table = $('#customers-table').DataTable({
    //             processing: true,
    //             serverSide: true,
    //             ajax: {
    //                 url: '/reports/individual_customers/data',
    //                 data: function(d) {
    //                     d.start_date = $('#start_date').val();
    //                     d.end_date = $('#end_date').val();
    //                 }
    //             },
    //             dom: 'Bfrtip',
    //             buttons: [
    //                 'copy', 'csv', 'excel', 'pdf', 'print'
    //             ],
    //             columns: [{
    //                     data: 'CustomerID',
    //                     name: 'CustomerID'
    //                 },
    //                 {
    //                     data: 'FullName',
    //                     name: 'FullName'
    //                 },
    //                 {
    //                     data: 'Address',
    //                     name: 'Address'
    //                 },
    //                 {
    //                     data: 'Email',
    //                     name: 'Email'
    //                 },
    //                 {
    //                     data: 'Phone',
    //                     name: 'Phone'
    //                 },
    //                 {
    //                     data: 'LGA',
    //                     name: 'LGA'
    //                 },
    //                 {
    //                     data: 'State',
    //                     name: 'State'
    //                 },
    //                 {
    //                     data: 'DOB',
    //                     name: 'DOB'
    //                 },
    //                 {
    //                     data: 'Country',
    //                     name: 'Country'
    //                 },
    //                 {
    //                     data: 'MeansOfID',
    //                     name: 'MeansOfID'
    //                 },
    //                 {
    //                     data: 'IDNumber',
    //                     name: 'IDNumber'
    //                 },
    //                 {
    //                     data: 'NextOfKin',
    //                     name: 'NextOfKin'
    //                 },
    //                 {
    //                     data: 'NextOfKinPhone',
    //                     name: 'NextOfKinPhone'
    //                 },
    //                 {
    //                     data: 'created_at',
    //                     name: 'created_at'
    //                 }
    //             ]
    //         });

    //         $('#filter').click(function() {
    //             table.ajax.reload();
    //         });

    //         $('#reset').click(function() {
    //             $('#start_date').val('');
    //             $('#end_date').val('');
    //             table.ajax.reload();
    //         });
    //     });
    // });

    $(document).ready(function() {

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        var dataTable = $('#customers-table').DataTable({
            "dom": '<"pull-left"f>r<"pull-right"l>tip',
            "order": [0, 'desc'],
            "fixedHeader": {
                "header": true
            },
            "autoWidth": true,
            scrollX: true, // 👈 horizontal scroll
            "lengthMenu": [
                [20, 50, 100, 250, 500, 2500],
                [20, 50, 100, 250, 500, "2500 (Slow)"]
            ],
            "iDisplayLength": 20,
            "processing": true,
            "serverSide": true,
            "language": {
                "searchPlaceholder": "Search borrowers",
                search: ""
            },
            columns: [{
                    data: "CustomerID",
                    name: "CustomerID"
                },
                {
                    data: "FullName",
                    name: "FullName"
                },
                {
                    data: "Address",
                    name: "Address"
                },
                {
                    data: "Email",
                    name: "Email"
                },
                {
                    data: "Phone",
                    name: "Phone"
                },
                {
                    data: "LGA",
                    name: "LGA"
                },
                {
                    data: "State",
                    name: "State"
                },
                {
                    data: "DOB",
                    name: "DOB"
                },
                {
                    data: "Country",
                    name: "Country"
                },
                {
                    data: "MeansOfID",
                    name: "MeansOfID"
                },
                {
                    data: "IDNumber",
                    name: "IDNumber"
                },
                {
                    data: "NextOfKin",
                    name: "NextOfKin"
                },
                {
                    data: "NextOfKinPhone",
                    name: "NextOfKinPhone"
                },
                {
                    data: "created_at",
                    name: "created_at"
                }
            ],
            columnDefs: [{
                    targets: [0, 6, 7, 8, 9],
                    orderable: false
                },
                {
                    className: "text-right",
                    targets: [6, 7]
                }
            ],
            "ajax": {
                url: "/reports/individual_customers/data", // json datasource
                type: "get", // method  , by default get

            },
            stateSave: false,
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
        });



        // Redraw table when filter changes
        $('#min-date, #max-date').on('change', function() {
            dataTable.draw();
        });
    });
</script>
@endpush
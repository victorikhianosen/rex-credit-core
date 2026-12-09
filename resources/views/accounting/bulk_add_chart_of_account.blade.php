@extends('layouts.admin')

@section('page-title')
{{ __('Home Branch') }}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css"
    href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript"
    src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
</script>
@endpush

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

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Add Chart of Account</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <form action="/accounting/dea/chart_of_account/bulk_add_chart_of_account"
                    class="form-horizontal" method="post" enctype="multipart/form-data" name="form"
                    id="form">
                    @csrf
                    <input type="hidden" name="back_url" value="">
                    <input type="hidden" name="bank_account" value="">
                    <input type="hidden" name="add_coa" value="1">

                    <div class=" mt-5">
                        <h1 class="text-center mb-4">Upload Chart of Accounts</h1>

                        @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                        @endif

                        @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif


                        <div class="mb-3">
                            <label for="csv_file" class="form-label">Select CSV File:</label>
                            <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv" required>
                        </div>
                        <button type="submit" class="mt-3 btn btn-primary">Upload CSV</button>


                    </div>

                    <br>
                    <br>
                    <div class="well">
                        <h3 style="margin-top: 0"><b>Please read this before using this page to upload chart of account</b></h3>
                        <h4><u><b>Sample CSV</b></u></h4>
                        <p>Please download the sample CSV sheet and populate it with your GLs. In the sample CSV, you will find headers like Code, Name, Group, Type, CashFlowType and Action.

                        </p>
                        <a class="btn btn-primary mb-3" href="/sample_bulk_add_chart_of_account.csv">
                            <div class="text-bold">Click to Download Sample CSV Sheet
                            </div>
                        </a>
                        <h4><u><b>Code:</b></u></h4>
                        <p></p>
                        <h4><u><b>Name:</b></u></h4>
                        <p></p>
                        <h4><u><b>Group:</b></u></h4>
                        <p></p>
                        <h4><u><b>Type:</b></u></h4>
                        <p></p>
                        <h4><u><b>Cash Flow Type:</b></u></h4>
                        <p></p>
                        <h4><u><b>Action:</b></u></h4>
                        <p></p>
                    </div>
                </form>
            </div>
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
        //Initialize Select2 Elements
        $(".coa_default_categories_select").select2({
            placeholder: "Select a value"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".branches_select").select2({
            placeholder: "Select a value"

                ,
            allowClear: true
        });

    });
</script>
<script type="text/javascript">
    $('#form').on('submit', function(e) {

        $('.submit-button').prop('disabled', true);
        $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
        return true;
    });
</script>

@endpush
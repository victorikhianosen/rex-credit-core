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

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
     @include('partials.search_bar')


    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            <div class="box-body table-responsive no-padding">
                <table class="table table-bordered table-condensed table-hover">
                    <thead>
                        <tr style="background-color: #F9FAFB">
                            <th>Loan#</th>
                            <th>Released</th>
                            <th>Maturity</th>
                            <th class="text-right">Principal</th>
                            <th class="text-right">Interest Rate</th>
                            <th class="text-right">Interest</th>
                            <th class="text-right">Fees
                            </th>
                            <th class="text-right">Penalty</th>
                            <th class="text-right">Due</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">Balance</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><a href="/loans/view_loan_details?loan_id=6709641" target="_blank">LID1744</a></td>
                            <td>24/06/2024</td>
                            <td>24/06/2025
                            </td>
                            <td class="text-right">1,500,000.00</td>
                            <td class="text-right">
                                3.5%/Month
                                <br>
                                <a href="/admin/repricing/view_loan_repricing?loan_id=6709641">Adjust in middle</a>
                            </td>
                            <td class="text-right">630,000.00</td>
                            <td class="text-right">0</td>
                            <td class="text-right">0</td>
                            <td class="text-right">2,130,000.00
                            </td>
                            <td class="text-right">181,500.00</td>
                            <td class="text-right">1,948,500.00
                            </td>
                            <td><span class="label label-primary">Current</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="box box-warning">
            <div class="box-body">
                <form class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
                    @csrf
                    <div class="form-group">

                        <label for="comments_files" class="col-sm-2 control-label">Files</label>
                        <div class="col-sm-9">
                            <div class="multi_file_uploader">
                                <input type="text" hidden id="uploaded_files" name="loan_files" value="">
                                <div id="my-dropzone" class="dropzone">
                                    <div class="dz-message clickable">
                                        <button class="btn btn-primary" type="button">Select files to upload</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onclick="parent.location='/loans/view_loan_details?loan_id={{$loan->id}}&tab=tab_comments'">Back</button>
                        <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                    </div><!-- /.box-footer -->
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

<script>

</script>
<!-- Modal -->
@endpush
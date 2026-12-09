@extends('layouts.admin')

@section('page-title')
{{__('Payment Gateway Configuration')}}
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
        <h2>API Keys</h2>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">

            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Public Key</th>
                        <th>Secret Key</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($apiKeys as $b=>$k)
                    <tr>
                        <td>{{ $k->public_key }}</td>
                        <td>{{ $k->secret_key }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

        </div>

        <script>
            function disabletext(val) {
                const dropdown = document.getElementById('custom_field_dropdown');
                if (dropdown) {
                    dropdown.disabled = (val !== 'Dropdown Box');
                }
            }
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


@endpush
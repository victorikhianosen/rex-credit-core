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

    <div class="container-fluid searchBar">
        <form id="searchForm">
            <div class="input-group" style="width: 100%;">
                <div class="input-group-btn">
                    <button type="button" class="btn btn-default dropdown-toggle" name="category" id="category"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" value="Borrowers">
                        Borrowers <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a href="#" class="category">Borrowers</a></li>
                        <li><a href="#" class="category">Loans</a></li>
                        <li><a href="#" class="category">Savings</a></li>
                        <li><a href="#" class="category">Investors</a></li>
                    </ul>
                </div>
                <div class="input-group-btn">
                    <button type="button" class="btn btn-default dropdown-toggle" name="search_options"
                        id="search_options" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                        value="Branch #1">
                        Branch #1 <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a href="#" class="search_options">Branch #1</a></li>
                        <li><a href="#" class="search_options">All Branches</a></li>
                    </ul>
                </div>
                <input type="text" class="form-control" name="search" id="search" placeholder="Search">
                <div class="input-group-btn">
                    <button type="submit" class="btn btn-default" id="searchSubmit"><i class="fa fa-search"
                            aria-hidden="true"></i></button>
                </div>
            </div>
        </form>
        <div class="searchBarResults py-0" id="searchBarResults">
            <div class="list-group" id="searchResults"></div>
        </div>
    </div>
    <script type="text/template" data-template="searchResultLineHeaderTemplate">
        <a href="#" class="list-group-item">Found ${count} results</a>
            </script>

    <script type="text/template" data-template="searchResultLineTemplate">
        <a href="${url}" class="list-group-item searchBarElement" onClick="searchOpenURL(event, '${url}'); return false;">
                    <i class="searchBarNewWindow fa fa-external-link" aria-hidden="true"></i>
                    <h4 class="list-group-item-heading">${title}</h4>
                    <p class="list-group-item-text">${description}</p>
                </a>
            </script>
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Add Teller</h1>
    </section>

    <!-- Main content -->
    <section class="content">

        <div class="box box-info">
            <div class="box-body">
                <form action="/savings/cash_source/add_teller" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="add_form">
                    @csrf
                    <div class="form-group">
                        <div class="col-sm-12">Below you can add tellers who collect and disburse savings.</div>
                    </div>
                    <div class="form-group">
                        <label form="" class="col-sm-3 control-label">Choose Staff</label>
                        <div class="col-sm-9">
                            <select class="form-control" name="teller_staff_id" id="inputTellerStaffId" required>
                                @foreach($staff as $user)
                                <option value="{{$user->id}}">{{$user->first_name}} {{$user->last_name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group"><label form="inputDescription" class="col-sm-3 control-label">Description (optional)</label>
                        <div class="col-sm-9"><textarea class="form-control" name="teller_description" id="inputDescription" rows="5"></textarea></div>
                    </div>
                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onclick="parent.location='/savings/cash_source/view_cash_sources'">Back</button>
                        <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                    </div><!-- /.box-footer -->
                </form>
            </div>
        </div>
    </section>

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
    $(function() {
        $('#startPicker,#endPicker').datepick({
            onSelect: customRange,
            showTrigger: '#calImg',
            dateFormat: 'dd/mm/yyyy'
        });

        function customRange(dates) {
            if (this.id == 'startPicker') {
                $('#endPicker').datepick('option', 'minDate', dates[0] || null);
            } else {
                $('#startPicker').datepick('option', 'maxDate', dates[0] || null);
            }
        }
    });
</script>
<script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
<script>
    $(function() {
        $('.timepicker').timepicker({
            showInputs: false
        })
    })
</script>
@endpush
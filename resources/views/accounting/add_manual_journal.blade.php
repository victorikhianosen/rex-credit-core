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
<div class="preload"></div>
<div class="wrapper">

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <div class="container-fluid searchBar">
            <form id="searchForm">
                <div class="input-group" style="width: 100%;">
                    <div class="input-group-btn">
                        <button type="button" class="btn btn-default dropdown-toggle" name="category"
                            id="category" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            value="Borrowers">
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
            <h1>Add Manual Journal</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <style>
                .header {
                    background: #f8f8f8;
                    height: 55px;
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    justify-content: space-between;
                    padding: 14px;
                }

                .header button {
                    width: 45px;
                    height: 36px;
                    color: #eff2f3;
                }

                .header button {
                    color: #506a73;
                }

                .main-body {
                    background: #e8f1ff;
                    height: auto;
                }

                .sub-body {
                    background: #e8f1ff;
                    padding: 10px;
                }

                .sub-body.section1 {
                    justify-content: space-between;
                    display: flex;
                }

                .sub-body.section3 {
                    display: flex;
                    float: right;
                }

                .sub-body.section3 select {
                    width: 150px;
                    height: 25px;
                    margin-left: 10px;
                }

                .sub-body.section4 {
                    width: 100%;
                    float: left;
                }

                .sub-body.section5 {
                    background: #d7e7ff;
                    justify-content: space-between;
                    display: flex;
                }

                .desc_date {
                    display: flex;
                }

                .desc {
                    margin-right: 30px;
                }

                .reverse {
                    text-align: end;
                }

                .totalsum {
                    justify-content: space-between;
                    display: flex;
                }

                td select {
                    width: 100%;
                    height: 30px;
                    margin: 0;
                    padding: 2px 8px;
                }

                th:last-child {
                    text-align: right;
                }

                td:last-child {
                    text-align: right;
                }

                td:last-child .button {
                    width: 30px;
                    height: 30px;
                    text-align: center;
                    padding: 0px;
                    margin-bottom: 0px;
                    margin-right: 5px;
                    background-color: #FFF;
                }

                .table>tbody {
                    background: #fff;
                }

                .table>tbody>tr>td {
                    max-width: 80px;
                    padding: 8px;
                    line-height: 1.42857143;
                    vertical-align: inherit;
                    border: 1px solid #ddd;
                }

                td:last-child .button .fa {
                    line-height: 30px;
                    width: 30px;
                }

                .table-editable {
                    position: relative;
                }

                .table-editable.glyphicon {
                    font-size: 20px;
                }

                .table-remove {
                    color: #700;
                    cursor: pointer;
                }

                .table-remove:hover {
                    color: #f00;
                }

                .table-up,
                .table-down {
                    color: #007;
                    cursor: pointer;
                }

                .table-up:hover,
                .table-down:hover {
                    color: #00f;
                }

                .table-add {
                    color: #070;
                    cursor: pointer;
                    position: absolute;
                    top: 8px;
                    right: 0;
                }

                .table-add:hover {
                    color: #0b0;
                }

                .totalsum table>tbody>tr>td {
                    width: 200rem;
                    padding: 8px;
                    border-bottom: 1px solid;
                    text-align: right;
                }

                .totalsum table {
                    width: 100%;

                }

                .account select>option:disabled {
                    font-size: 18px;
                }

                .border-none {
                    color: #f50d0d;
                    display: none;
                }

                .border-none td {
                    border-bottom: none !important;
                }

                .debitamount,
                .creditamount {
                    text-align: right;
                }

                select option:disabled {
                    color: #000;
                    font-weight: bold;
                    background-color: #fff;
                }
            </style>
            <div class="box box-info">
                <div class="box-body">
                    <div class="main-body">
                        <form id="form1" name="form1" action="/accounting/post-journal" method="POST">
                            @csrf
                            <input type="hidden" name="back_url"
                                value="/accounting/dea/journal/manual_journal/view_manual_journal">
                            <input type="hidden" name="add_journal" value="1">
                            <div class="sub-body section1">
                                <div class="desc_date">
                                    <div class="desc">
                                        <label for="message_area">Narration</label>
                                        <p>
                                            <textarea id="message_area" maxlength="100" rows="2" cols="40" name="journal_narration" required></textarea><br>
                                            <input type="checkbox" id="vehicle1" name="journal_default_narration">
                                            <label for="vehicle1"> Default narration to journal line
                                                description?</label><br>
                                        </p>
                                    </div>
                                </div>
                                <div class="reverse">
                                    <label>Journal Date</label>
                                    <p>
                                        <input class="date_select" style="text-align: right;" type="text"
                                            name="journal_date" value="" required readonly>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="sub-body section4">
                                <div id="table" class="table-editable">
                                    <input id="tabledata" name="tabledata" value="" hidden>
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th></th>
                                                <th>Description</th>
                                                <th>Account</th>
                                                <th>Tax rate</th>
                                                <th style="text-align: right;">Debit Amount</th>
                                                <th style="text-align: right;">Credit Amount</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td style="width: 60px; text-align: center;">
                                                    <span class="table-up fa fa-arrow-up"></span>
                                                    <span class="table-down fa fa-arrow-down"></span>
                                                </td>
                                                <td contenteditable="true" class="description"></td>
                                                <td class="account">
                                                    <select name="account[]" id="select_coa">
                                                        <option value="" disabled selected></option>

                                                        @foreach ($groups as $group)
                                                        <option disabled value>{{ $group->name }}</option>
                                                        @foreach ($group->coas as $acc)
                                                        <option value="{{ $acc->id }}">
                                                            {{ $acc->code . ' - ' . $acc->name }}
                                                        </option>
                                                        @endforeach
                                                        @endforeach

                                                    </select>
                                                </td>
                                                <td contenteditable="true"></td>
                                                <td contenteditable="true" class="debitamount"></td>
                                                <td contenteditable="true" class="creditamount"></td>
                                                <td style="width: 40px; text-align: center;">
                                                    <span class="table-remove fa fa-remove"></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width: 60px; text-align: center;">
                                                    <span class="table-up fa fa-arrow-up"></span>
                                                    <span class="table-down fa fa-arrow-down"></span>
                                                </td>
                                                <td contenteditable="true" class="description"></td>
                                                <td class="account">
                                                    <select name="account[]" id="select_coa">
                                                        <option value="" disabled selected></option>

                                                        @foreach ($groups as $group)
                                                        <option disabled value>{{ $group->name }}</option>
                                                        @foreach ($group->coas as $acc)
                                                        <option value="{{ $acc->id }}">
                                                            {{ $acc->code . ' - ' . $acc->name }}
                                                        </option>
                                                        @endforeach
                                                        @endforeach

                                                    </select>
                                                </td>
                                                <td contenteditable="true"></td>
                                                <td contenteditable="true" class="debitamount"></td>
                                                <td contenteditable="true" class="creditamount"></td>
                                                <td style="width: 40px; text-align: center;">
                                                    <span class="table-remove fa fa-remove"></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width: 60px; text-align: center;">
                                                    <span class="table-up fa fa-arrow-up"></span>
                                                    <span class="table-down fa fa-arrow-down"></span>
                                                </td>
                                                <td contenteditable="true" class="description"></td>
                                                <td class="account">
                                                    <select name="account[]" id="select_coa">
                                                        <option value="" disabled selected></option>

                                                        @foreach ($groups as $group)
                                                        <option disabled value>{{ $group->name }}</option>
                                                        @foreach ($group->coas as $acc)
                                                        <option value="{{ $acc->id }}">
                                                            {{ $acc->code . ' - ' . $acc->name }}
                                                        </option>
                                                        @endforeach
                                                        @endforeach

                                                    </select>
                                                </td>
                                                <td contenteditable="true"></td>
                                                <td contenteditable="true" class="debitamount"></td>
                                                <td contenteditable="true" class="creditamount"></td>
                                                <td style="width: 40px; text-align: center;">
                                                    <span class="table-remove fa fa-remove"></span>
                                                </td>
                                            </tr>


                                            <!-- This is our clonable table line -->
                                            <tr class="hide">
                                                <td style="width: 60px; text-align: center;">
                                                    <span class="table-up fa fa-arrow-up"></span>
                                                    <span class="table-down fa fa-arrow-down"></span>
                                                </td>
                                                <td contenteditable="true" class="description"></td>
                                                <td class="account">
                                                    <select name="account[]" id="select_coa">
                                                        <option value="" disabled selected></option>

                                                        @foreach ($groups as $group)
                                                        <option disabled value>{{ $group->name }}</option>
                                                        @foreach ($group->coas as $acc)
                                                        <option value="{{ $acc->id }}">
                                                            {{ $acc->code . ' - ' . $acc->name }}
                                                        </option>
                                                        @endforeach
                                                        @endforeach

                                                    </select>
                                                </td>

                                                <td contenteditable="true"></td>
                                                <td contenteditable="true" class="debitamount"></td>
                                                <td contenteditable="true" class="creditamount"></td>
                                                <td style="width: 40px; text-align: center;">
                                                    <span class="table-remove fa fa-remove"></span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="totalsum">
                                    <div style="width: 30%;">
                                        <button type="button" id="table-add" class="btn btn-default">Add a
                                            new line</button>
                                    </div>
                                    <div style="width: 74%; margin-right: 40px;">
                                        <table>
                                            <tr>
                                                <td>Subtotal</td>
                                                <td id="debitsubtotal">0.00</td>
                                                <td id="creditsubtotal">0.00</td>
                                            </tr>
                                            <tr style="border-bottom: 2px solid;">
                                                <td>TOTAL</td>
                                                <td id="debittotal">0.00</td>
                                                <td id="credittotal">0.00</td>
                                            </tr>
                                            <tr class="border-none">
                                                <td></td>
                                                <td>Total is out by:</td>
                                                <td id="outby">0.00</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="sub-body section5">
                                <div style="width: 50%;">
                                    <input type="checkbox" id="vehicle4" value="1"
                                        name="journal_save_as_draft">
                                    <label for="vehicle4"> Save as draft?</label><br>
                                </div>
                                <div>
                                    <button type="submit" form="form1" name="submit" value="Submit"
                                        class="btn btn-success">Post</button>
                                    <button type="button" id="cancel" class="btn btn-info"
                                        onClick="parent.location='/accounting/dea/journal/manual_journal/view_manual_journal'">Cancel</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <script>
                $("#pre_loader").hide();
            </script>

        </section>
    </div><!-- /.content-wrapper -->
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
<script type="text/javascript" src="/include/js/manual_journal.js"></script>
<script type="text/javascript">
    $('#form').on('submit', function(e) {

        $('.submit-button').prop('disabled', true);
        $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
        return true;
    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".account_select").select2({
            placeholder: "Select a value"


        });

    });
</script>
<script>
    $(function() {
        $('.date_select').datepick({

            defaultDate: '11/07/2025',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1980'
        });

    });
</script>
@endpush
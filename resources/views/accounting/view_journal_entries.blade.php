@extends('layouts.admin')

@section('page-title')
{{ __('Home Branch') }}
@endsection


@push('page-script')
<link type="text/css" rel="stylesheet" href="/css/jquery.pwstabs.css">
<script src="/include/js/jquery.pwstabs.js"></script>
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
            <h1>View Journal Entries</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-success">

                <form class="form-horizontal" action="/accounting/accounting/search_journal_entries" method="get" enctype="multipart/form-data"
                    action="/accounting/accounting/search-journal">
                    <input type="hidden" name="search_journals" value="1">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12">
                                <input type="text" name="journal_narration" class="form-control"
                                    id="inputJournalNarration" placeholder="Journal Narration" value="{{ request('journal_narration') }}">
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <script>
                                    $(function() {
                                        $('#inputSearchFromDate,#inputSearchToDate').datepick({
                                            onSelect: customRange,
                                            showTrigger: '#calImg',
                                            dateFormat: 'dd/mm/yyyy'
                                        });

                                        function customRange(dates) {
                                            if (this.id == 'inputSearchFromDate') {
                                                $('#inputSearchToDate').datepick('option', 'minDate', dates[0] || null);
                                            } else {
                                                $('#inputSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                                            }
                                        }
                                    });
                                </script>
                                <input type="text" name="search_box_from_date" class="form-control"
                                    id="inputSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="{{ request('search_box_from_date') }}"
                                    onclick="setSens('inputSearchToDate', 'max');">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="search_box_to_date" class="form-control"
                                    id="inputSearchToDate" placeholder="To Date: dd/mm/yyyy" value="{{ request('search_box_to_date') }}"
                                    onclick="setSens('inputSearchFromDate', 'min');">
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="number" name="search_box_from_amount"
                                    class="form-control decimal-2-places" id="inputSearchFromAmount"
                                    placeholder="From Amount" value="{{ request('search_box_from_amount') }}">
                            </div>
                            <div class="col-xs-6">
                                <input type="number" name="search_box_to_amount"
                                    class="form-control decimal-2-places" id="inputSearchToAmount"
                                    placeholder="To Amount" value="{{ request('search_box_to_amount') }}">
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-2">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                </span>
                                @if ($filterMode)
                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple  btn-flat"
                                        onClick="parent.location='/accounting/dea/journal/manual_journal/view_manual_journal'">Reset!</button>
                                </span>
                                @endif
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                </form>
            </div><!-- /.box -->
            <div class="row">
                <div class="col-xs-12">

                    <div class="btn-group-horizontal">
                        <a type="button" class="btn bg-olive margin-bottom"
                            href="/accounting/dea/journal/manual_journal/add_manual_journal">Add
                            Journal</a>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-white">

                <table class="table table-bordered table-responsive table-hover">
                    <thead class="bg-light">
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Debit GL</th>
                            <th>Debit Amount</th>
                            <th>Credit GL</th>
                            <th>Credit Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $batch => $lines)
                        @php
                        $debitEntry = $lines->firstWhere('type', 'debit');
                        $creditEntry = $lines->firstWhere('type', 'credit');
                        @endphp

                        <tr>
                            <td>{{ $debitEntry->journal_date ?? $creditEntry->journal_date }}</td>
                            <td>{{ $debitEntry->narration ?? $creditEntry->narration }}</td>
                            <td>
                                {{ $debitEntry->gl_name ?? '-' }}
                                @if($debitEntry?->gl_code) ({{ $debitEntry->gl_code }}) @endif
                            </td>
                            <td style="text-align: right;">
                                {{ number_format($debitEntry->debit_amount ?? 0, 2) }}
                            </td>
                            <td>
                                {{ $creditEntry->gl_name ?? '-' }}
                                @if($creditEntry?->gl_code) ({{ $creditEntry->gl_code }}) @endif
                            </td>
                            <td style="text-align: right;">
                                {{ number_format($creditEntry->credit_amount ?? 0, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-muted text-center">No journal entries found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                @if(isset($batchRefs))
                    <div class="mt-2">
                        {{ $batchRefs->links() }}
                    </div>
                @endif


                @if (count($entries) < 1)
                    <div class="bg-gray"
                    style="height: 100px; align-items: center; justify-content: center; display: flex">
                    <p class="text-center">No entries found</p>
            </div>
            @endif
    </div>

    </section>
</div><!-- /.content-wrapper -->
</div><!-- ./wrapper -->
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
    function activateTab(id) {

        $(".nav-link").removeClass("active")
        $(`#${id}_nav`).addClass("active")
        // $(".group_table").addClass("d-none")
        // $(`#${id}_table`).removeClass("d-none")
        return
    }
</script>


<div style="display:none">view_manual_journal</div>
@endsection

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

    <section class="content-header">
        <h1>Batch Customer / GL Posting</h1>
    </section>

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
                    padding: 6px;
                    line-height: 1.42857143;
                    vertical-align: middle;
                    border: 1px solid #ddd;
                    white-space: nowrap;
                }

                #batchTable th,
                #batchTable td {
                    min-width: 110px;
                }

                #batchTable th:first-child,
                #batchTable td:first-child { min-width: 140px; }
                #batchTable th:nth-child(3),
                #batchTable td:nth-child(3) { min-width: 180px; }

                #batchTable .form-control {
                    min-width: 90px;
                }

                @media (max-width: 767px) {
                    .container { padding-left: 10px; padding-right: 10px; }
                    .row.mb-3 > div { margin-bottom: 10px; }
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
                        <h3>Batch Posting</h3>

                            <form id="batchForm" action="/accounting/batch_customer_posting" method="POST">
                                @csrf

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label for="journal_narration">Narration</label>
                                        <textarea id="journal_narration" name="journal_narration" class="form-control" required></textarea>
                                        <br>
                                    </div>
                                    <div class="col-md-4">
                                        @php
                                            $postingBusinessDate = old('journal_date', $defaultBusinessDate ?? business_date() ?? now()->toDateString());
                                        @endphp
                                        <input type="hidden" name="journal_date" id="journal_date_hidden" value="{{ $postingBusinessDate }}" required>

                                        @if(!empty($canBackdatePosting))
                                        <label>&nbsp;</label>
                                        <button type="button" id="toggleBackdatedPosting" class="btn btn-warning btn-sm btn-block">
                                            Backdated posting
                                        </button>
                                        <div id="backdatedPostingPanel" style="display:none; margin-top:8px;">
                                            <label for="journal_date_visible">Posting Date</label>
                                            <input type="date" id="journal_date_visible" class="form-control" value="{{ $postingBusinessDate }}">
                                            <small class="text-muted">Default is business date. Change only for authorized backdated posting.</small>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="table-responsive">
                                <table class="table table-bordered" id="batchTable">
                                    <thead>
                                        <tr>
                                            <th>Description</th>
                                            <th>Account Type</th>
                                            <th>Account Search</th>
                                            <th>Available Balance</th>
                                            <th>Posting Code</th>
                                            <th>Debit</th>
                                            <th>Credit</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><input type="text" name="entries[0][description]" class="form-control"></td>
                                            <td>
                                                <select name="entries[0][account_type]" class="form-control account_type">
                                                    <option value="customer">Customer</option>
                                                    <option value="gl">GL</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control account_search" placeholder="Search account...">
                                                <input type="hidden" name="entries[0][account_ref]" class="account_ref">
                                                <div class="search_results"></div>
                                            </td>
                                            <td><input type="text" name="entries[0][instrument_no]" class="form-control"></td>
                                            <td><input type="text" name="entries[0][posting_code]" class="form-control"></td>
                                            <td><input type="number" step="0.01" name="entries[0][debit]" class="form-control debitamount"></td>
                                            <td><input type="number" step="0.01" name="entries[0][credit]" class="form-control creditamount"></td>
                                            <td><button type="button" class="btn btn-danger btn-sm removeRow">X</button></td>
                                        </tr>
                                    </tbody>
                                </table>
                                </div>

                                <button type="button" class="btn btn-secondary" id="addRow">+ Add Row</button>

                                <div class="row mt-4">
                                    <div class="col-xs-12 col-md-6">
                                        <h5>Totals</h5>
                                        <table class="table">
                                            <tr>
                                                <td>Total Debit</td>
                                                <td id="debittotal">0.00</td>
                                            </tr>
                                            <tr>
                                                <td>Total Credit</td>
                                                <td id="credittotal">0.00</td>
                                            </tr>
                                            <tr>
                                                <td>Out By</td>
                                                <td id="outby">0.00</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>

                                <button type="submit" id="postBatchBtn" class="btn btn-success">Post Batch</button>
                            </form>
                    </div>{{-- /.main-body --}}
                </div>
            </div>
            <script>$("#pre_loader").hide();</script>
        </section>
</div>{{-- /.content-wrapper --}}
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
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


<script>
    let rowIndex = 1;

    const toggleBackdatedPostingBtn = document.getElementById('toggleBackdatedPosting');
    const backdatedPostingPanel = document.getElementById('backdatedPostingPanel');
    const journalDateHidden = document.getElementById('journal_date_hidden');
    const journalDateVisible = document.getElementById('journal_date_visible');

    if (toggleBackdatedPostingBtn && backdatedPostingPanel && journalDateVisible && journalDateHidden) {
        toggleBackdatedPostingBtn.addEventListener('click', function() {
            const isHidden = backdatedPostingPanel.style.display === 'none' || backdatedPostingPanel.style.display === '';
            backdatedPostingPanel.style.display = isHidden ? 'block' : 'none';
        });

        journalDateVisible.addEventListener('change', function() {
            journalDateHidden.value = journalDateVisible.value || journalDateHidden.value;
        });
    }

    // Add new row
    document.getElementById('addRow').addEventListener('click', function() {

        let tbody = document.querySelector('#batchTable tbody');
        let row = `
                                <tr>
                                    <td><input type="text" name="entries[${rowIndex}][description]" class="form-control"></td>
                                    <td>
                                        <select name="entries[${rowIndex}][account_type]" class="form-control account_type">
                                            <option value="customer">Customer</option>
                                            <option value="gl">GL</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control account_search" placeholder="Search account...">
                                        <input type="hidden" name="entries[${rowIndex}][account_ref]" class="account_ref">
                                        <div class="search_results"></div>
                                    </td>
                                    <td><input type="text" name="entries[${rowIndex}][instrument_no]" class="form-control"></td>
                                    <td><input type="text" name="entries[${rowIndex}][posting_code]" class="form-control"></td>
                                    <td><input type="number" step="0.01" name="entries[${rowIndex}][debit]" class="form-control debitamount"></td>
                                    <td><input type="number" step="0.01" name="entries[${rowIndex}][credit]" class="form-control creditamount"></td>
                                    <td><button type="button" class="btn btn-danger btn-sm removeRow">X</button></td>
                                </tr>`;
        tbody.insertAdjacentHTML('beforeend', row);
        rowIndex++;
    });

    // Remove row
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('removeRow')) {
            e.target.closest('tr').remove();
            updateTotals();
        }
    });

    // Live totals calculation
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('debitamount') || e.target.classList.contains('creditamount')) {
            updateTotals();
        }
    });

    function updateTotals() {
        let debitTotal = 0,
            creditTotal = 0;
        document.querySelectorAll('.debitamount').forEach(el => debitTotal += parseFloat(el.value) || 0);
        document.querySelectorAll('.creditamount').forEach(el => creditTotal += parseFloat(el.value) || 0);

        document.getElementById('debittotal').innerText = debitTotal.toFixed(2);
        document.getElementById('credittotal').innerText = creditTotal.toFixed(2);
        document.getElementById('outby').innerText = (debitTotal - creditTotal).toFixed(2);
    }

    // Prevent submit if not balanced
    document.getElementById('batchForm').addEventListener('submit', function(e) {
        if (journalDateHidden && journalDateVisible && backdatedPostingPanel && backdatedPostingPanel.style.display === 'block') {
            journalDateHidden.value = journalDateVisible.value || journalDateHidden.value;
        }

        e.preventDefault(); // stop the form from submitting immediately

        const debitTotal = parseFloat(document.getElementById('debittotal').innerText) || 0;
        const creditTotal = parseFloat(document.getElementById('credittotal').innerText) || 0;
        const loader = document.getElementById('loader');
        const postBatchBtn = document.getElementById('postBatchBtn');

        if (debitTotal !== creditTotal) {
            // Hide loader and enable button FIRST
            if (loader) loader.style.display = 'none';
            if (postBatchBtn) postBatchBtn.disabled = false;

            // Then show alert slightly after browser repaints
            setTimeout(() => {
                // alert("Batch is not balanced. Cannot post.");
            }, 100);

            return false;
        }

        // If balanced, continue normally (show loader, disable button)
        if (loader) loader.style.display = 'block';
        if (postBatchBtn) postBatchBtn.disabled = true;

        // Optionally, submit manually or via AJAX
        this.submit();
    });

    // AJAX search
    // AJAX search on focusout
    document.addEventListener('focusout', function(e) {
        if (e.target.classList.contains('account_search')) {
            // runAccountSearch(e.target);
        }
    });

    // AJAX search as the user types (debounced)
    let accountSearchTimer;
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('account_search')) {
            clearTimeout(accountSearchTimer);
            accountSearchTimer = setTimeout(() => runAccountSearch(e.target), 300);
        }
    });

    // AJAX search on Enter key
    document.addEventListener('keydown', function(e) {
        if (
            e.target.classList.contains('account_search') &&
            (e.key === 'Enter' || e.keyCode === 13)
        ) {
            e.preventDefault();
            runAccountSearch(e.target);
        }
    });

    // Search function
    function runAccountSearch(input) {
        let query = input.value;
        let accountType = input.closest('tr').querySelector('.account_type').value;
        let resultsDiv = input.closest('td').querySelector('.search_results');

        if (query.length < 2) {
            resultsDiv.innerHTML = "";
            return;
        }

        fetch(`/accounting/search-account?type=${accountType}&q=${encodeURIComponent(query)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => {
                if (!res.ok) throw new Error(res.status === 403 ? 'Permission denied.' : 'Search failed.');
                return res.json();
            })
            .then(data => {
                if (!data.length) {
                    resultsDiv.innerHTML = '<ul class="list-group"><li class="list-group-item text-muted">No matching account</li></ul>';
                    return;
                }
                let html = '<ul class="list-group">';
                data.forEach(item => {
                    const bal = item.available_balance !== undefined ? ` data-available-balance="${item.available_balance}"` : '';
                    html += `<li class="list-group-item search-item" data-ref="${item.ref}" data-name="${item.name}"${bal}>${item.display}</li>`;
                });
                html += '</ul>';
                resultsDiv.innerHTML = html;
            })
            .catch(err => {
                resultsDiv.innerHTML = `<ul class="list-group"><li class="list-group-item text-danger">${err.message}</li></ul>`;
            });
    }

    // Select search result
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('search-item')) {
            let parent = e.target.closest('td');
            let row = e.target.closest('tr');
            parent.querySelector('.account_search').value = e.target.dataset.name;
            parent.querySelector('.account_ref').value = e.target.dataset.ref;
            parent.querySelector('.search_results').innerHTML = "";

            let instrumentInput = row.querySelector('.form-control[name*="[instrument_no]"]');
            let accountType = row.querySelector('.account_type').value;
            if (accountType === 'customer' && e.target.dataset.availableBalance !== undefined) {
                instrumentInput.value = parseFloat(e.target.dataset.availableBalance).toFixed(2);
                instrumentInput.readOnly = true;
                instrumentInput.style.backgroundColor = '#f5f5f5';
            } else {
                instrumentInput.readOnly = false;
                instrumentInput.style.backgroundColor = '';
            }
        }
    });

    // Reset instrument_no when account type changes
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('account_type')) {
            let row = e.target.closest('tr');
            let instrumentInput = row.querySelector('.form-control[name*="[instrument_no]"]');
            instrumentInput.value = '';
            instrumentInput.readOnly = false;
            instrumentInput.style.backgroundColor = '';
            // Clear search field and ref too
            row.querySelector('.account_search').value = '';
            row.querySelector('.account_ref').value = '';
        }
    });
</script>

@endpush

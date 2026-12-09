@extends('layouts.admin')

@section('page-title')
{{__('View Applications')}}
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
        <h2>Edit Credit Scoring Rules</h2>
    </section>

    <!-- Main content -->
    <section class="content">


        @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('credit-rules.update') }}">
            @csrf
            @method('POST')

            <h4>Rules</h4>
            <div id="rules">
                @foreach ($rules['rules'] as $i => $rule)
                <div class="card p-3 mb-2 rule-item">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3">
                            <input name="rules[{{ $i }}][key]" class="form-control" value="{{ $rule['key'] }}" placeholder="Key" required>
                        </div>
                        <div class="col-md-3">
                            <input name="rules[{{ $i }}][condition]" class="form-control" value="{{ $rule['condition'] }}" placeholder="Condition" required>
                        </div>
                        <div class="col-md-3">
                            <input name="rules[{{ $i }}][score]" type="number" class="form-control" value="{{ $rule['score'] }}" placeholder="Score" required>
                        </div>
                        <div class="col-md-3 text-end">
                            <button type="button" class="btn btn-danger btn-sm remove-rule-btn">Remove</button>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <button type="button" class="btn btn-secondary mb-3" id="add-rule-btn">+ Add Rule</button>

            <h4>Score Thresholds</h4>
            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <label>Low</label>
                    <input name="score_thresholds[low]" class="form-control" value="{{ $rules['score_thresholds']['low'] }}" required>
                </div>
                <div class="col-md-4">
                    <label>Medium</label>
                    <input name="score_thresholds[medium]" class="form-control" value="{{ $rules['score_thresholds']['medium'] }}" required>
                </div>
                <div class="col-md-4">
                    <label>High</label>
                    <input name="score_thresholds[high]" class="form-control" value="{{ $rules['score_thresholds']['high'] }}" required>
                </div>
            </div>

            <button class="btn btn-primary">💾 Save Rules</button>
        </form>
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
        $(".borrower_type_select").select2({
            placeholder: "All Borrowers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loans Officers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".working_status_name_select").select2({
            placeholder: "All Working Status"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".borrower_type_select").select2({
            placeholder: "All Borrowers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loans Officers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".working_status_name_select").select2({
            placeholder: "All Working Status"

                ,
            allowClear: true
        });

    });
</script>

<script>
    let ruleIndex = @json(count($rules['rules']));

    // Add new rule row
    document.getElementById('add-rule-btn').addEventListener('click', function() {
        const ruleContainer = document.createElement('div');
        ruleContainer.className = 'card p-3 mb-2 rule-item';

        ruleContainer.innerHTML = `
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3">
                            <input name="rules[${ruleIndex}][key]" class="form-control" placeholder="Key" required>
                        </div>
                        <div class="col-md-3">
                            <input name="rules[${ruleIndex}][condition]" class="form-control" placeholder="Condition" required>
                        </div>
                        <div class="col-md-3">
                            <input name="rules[${ruleIndex}][score]" type="number" class="form-control" placeholder="Score" required>
                        </div>
                        <div class="col-md-3 text-end">
                            <button type="button" class="btn btn-danger btn-sm remove-rule-btn">Remove</button>
                        </div>
                    </div>
                `;

        document.getElementById('rules').appendChild(ruleContainer);
        ruleIndex++;
    });

    // Remove rule row
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-rule-btn')) {
            e.target.closest('.rule-item').remove();
        }
    });
</script>


@endpush
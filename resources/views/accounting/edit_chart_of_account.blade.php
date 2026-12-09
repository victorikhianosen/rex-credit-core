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
        <h1>Edit Chart of Account</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <form action="/accounting/dea/chart_of_account/edit_chart_of_accounts/{{ Crypt::encryptString($chartOfAccount->id) }}"
                    class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
                    @csrf
                    <input type="hidden" name="back_url" value="{{ old('back_url', $chartOfAccount->back_url) }}">
                    <input type="hidden" name="bank_account" value="{{ old('bank_account', $chartOfAccount->bank_account) }}">
                    <input type="hidden" name="edit_coa" value="1">

                    <div class="form-group">
                        <label for="inputCode" class="col-sm-3 control-label">Code</label>
                        <div class="col-sm-9">
                            <input type="number" min="0" name="code" class="form-control positive-integer" id="inputCode"
                                value="{{ old('coa_code', $chartOfAccount->code) }}" minlength="4" maxlength="4" required>
                            Code can be any number between 0001 and 9999
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputName" class="col-sm-3 control-label">Name</label>
                        <div class="col-sm-9">
                            <input type="text" name="name" class="form-control" id="inputName"
                                value="{{ old('coa_name', $chartOfAccount->name) }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputAccountGroupId" class="col-sm-3 control-label">Account Type</label>
                        <div class="col-sm-9">
                            <select class="form-control account_type_select" name="type" id="inputAccountGroupId" required>
                                <option value=""></option>
                                @foreach ($groups as $group)
                                <optgroup label="{{ $group->name }}">
                                    @foreach ($group->account_types as $type)
                                    <option value="{{ $type->id }}" {{ $type->id == $chartOfAccount->type ? 'selected' : '' }}>
                                        {{ $type->name }}
                                    </option>
                                    @endforeach
                                </optgroup>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputCashFlowType" class="col-sm-3 control-label">Cash Flow Type</label>
                        <div class="col-sm-9">
                            <select class="form-control" name="cash_flow_type" id="inputCashFlowType" required>
                                <option value=""></option>
                                @foreach ($cash_flow_types as $cf)
                                <option value="{{ $cf->id }}" {{ $cf->id == $chartOfAccount->cash_flow_type ? 'selected' : '' }}>
                                    {{ $cf->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3 form-group">
                        <label for="tags" class="form-label col-sm-3 control-label">Tags (comma separated)</label>
                        <div class="col-sm-9">
                        <input
                            type="text"
                            name="tags"
                            id="tags"
                            class="form-control"
                            value="{{ isset($chart) && is_array($chart->tags) ? implode(',', $chart->tags) : '' }}"
                            placeholder="e.g. asset,bank,cash">
                        <small class="text-muted">Enter multiple tags separated by commas</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputBranch" class="col-sm-3 control-label">Bring Forward</label>
                        <div class="col-sm-9">
                            <select data-placeholder="Select Branches" class="form-control" name="bring_forward" required>
                                @foreach (['Yes', 'No'] as $answer)
                                <option value="{{ $answer }}" {{ $answer == old('bring_forward', $chartOfAccount->bring_forward) ? 'selected' : '' }}>{{ $answer }}</option>
                                @endforeach
                            </select><br>
                            Click in the box above to select multiple branches. To remove all branches with a single click, click on the <b>x</b> button on top right of the above box.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputBranch" class="col-sm-3 control-label">Access to Branches</label>
                        <div class="col-sm-9">
                            <select data-placeholder="Select Branches" class="form-control branches_select" id="HomeBranchSelect" name="access_branches[]" multiple required>
                                @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ in_array($branch->id, old('access_branches', explode(',',$chartOfAccount->branch_ids) ?? [])) ? 'selected' : '' }}>
                                    {{ $branch->branch_name }}
                                </option>
                                @endforeach
                            </select><br>
                            Click in the box above to select multiple branches. To remove all branches with a single click, click on the <b>x</b> button on top right of the above box.
                        </div>
                    </div>

                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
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
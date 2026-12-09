@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
    <script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
    <script src="/include/js/cleave.min.js"></script>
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
                            value="Sandbox">
                            Sandbox <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="#" class="search_options">Sandbox</a></li>
                            <li><a href="#" class="search_options">All Branches where you have access</a></li>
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
            <h1>Add Asset Management - Non-Current Assets</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="well well sm">Please note that we have a separate feature for bank accounts at <a
                    href="/admin/index" target="_blank">Admin</a>(top menu) &#8594; <b>Accounting</b> &#8594; <a
                    href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank"> Bank Accounts</a></b>.</div>
            <div class="box box-info">
                <div class="box-body">
                    <form action="/fixed-assets" class="form-horizontal" method="post" enctype="multipart/form-data"
                        name="form" id="form">
                        @csrf
                        <input type="hidden" name="back_url" value="/fixed-assets">
                        <input type="hidden" name="add_asset_management" value="1">
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Required Fields:</div>
                        </div>
                        <div class="form-group">

                            <label for="inputAMTypeId" class="col-sm-3 control-label">Type</label>
                            <div class="col-sm-5">
                                <select class="form-control" name="asset_type" id="inputAMTypeId">
                                    <option value="">-- Select Type --</option>
                                    @foreach ($assetTypes as $assetType)
                                        <option value="{{ $assetType->name }}">
                                            {{ $assetType->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <div class="pull-left" style="margin-top:5px">
                                    <a href="/admin/view_asset_management_types" target="_blank">Add/Edit</a>
                                </div>
                            </div>
                        </div>
                        <h5 class="text-red text-bold">Purchase or Opening Date and Value:</h5>
                        <div class="well">
                            This is the value at which you acquired the asset either by purchasing it or from owner's
                            equity. If you purchased the asset and it was too long ago, you can enter the opening date and
                            value here as of start of current financial year.
                        </div>
                        <div class="form-group">
                            <label for="inputAssetManagementPurchaseOpening" class="col-sm-3 control-label">Are you
                                entering the Purchase value or the Opening value?</label>
                            <div class="col-sm-9">
                                <script>
                                    function enableDisableBankSelect() {
                                        // select elements by class
                                        const purchasedBankSelect = document.querySelector('.purchased-dea-cash-bank-account');
                                        const purchaseRadio = document.querySelector('.asset-management-purchase');
                                        const openingRadio = document.querySelector('.asset-management-opening');
                                        const showHideContainer = document.querySelectorAll('.show_hide_dea_cash_bank_account');

                                        if (!purchaseRadio || !openingRadio || !showHideContainer) {
                                            return; // safety check
                                        }

                                        if (!purchaseRadio || !openingRadio || showHideContainer.length === 0) {
                                            return; // safety check
                                        }

                                        showHideContainer.forEach(container => {
                                            if (purchaseRadio.checked) {
                                                container.style.display = 'block';
                                            } else if (openingRadio.checked) {
                                                container.style.display = 'none';
                                            }
                                        });
                                    }
                                </script>
                                <div class="radio">
                                    <label>
                                        <input type="radio" class="asset-management-purchase"
                                            name="is_purchased_or_opening_value" id="inputAssetManagementPurchase"
                                            value="0" onclick="enableDisableBankSelect()" checked> <b>Purchase Date
                                            and Value:</b><br>
                                        The asset was purchased at the below Date and Value

                                    </label>
                                    &nbsp;&nbsp;&nbsp;&nbsp;
                                    <label>
                                        <input type="radio" name="is_purchased_or_opening_value"
                                            id="inputAssetManagementOpening" class="asset-management-opening"
                                            value="1" onclick="enableDisableBankSelect()"> <b>Opening Date and
                                            Value:</b><br>
                                        If you select this option, this asset will not be shown in Accounting and no journal
                                        entry will be made
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputAssetManagementOpeningDate" class="col-sm-3 control-label">Purchase/Opening
                                Date</label>
                            <div class="col-sm-9">
                                <input type="text" name="date" class="form-control date_select"
                                    id="inputAssetManagementOpeningDate" placeholder="dd/mm/yyyy" value="">
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputAssetManagementOpeningPrice" class="col-sm-3 control-label">Purchase/Opening
                                Value</label>
                            <div class="col-sm-9">
                                <input type="text" name="book_value" class="form-control numeral"
                                    id="inputAssetManagementOpeningPrice" placeholder="Number or decimal only"
                                    value="">
                            </div>
                        </div>


                        <div class="form-group">
                            <label for="inputLifespan" class="col-sm-3 control-label">Useful Life Span (Months)</label>
                            <div class="col-sm-9">
                                <input type="number" name="lifespan" class="form-control" id="inputLifespan"
                                    placeholder="Number of months" min="1" value="">
                                <small>Depreciation will stop after this period has elapsed.</small>
                            </div>
                        </div>

                        <div class="form-group">

                            <label for="inputDepreciateRate" class="col-sm-3 control-label">Depreciation Rate
                                (%)</label>
                            <div class="col-sm-9">
                                <input type="text" name="depreciate_rate" class="form-control"
                                    id="inputDepreciateRate"
                                    placeholder="Auto-calculated from Book Value, Scrap Value & Lifespan" value=""
                                    readonly>
                                <small>Automatically calculated: ((Book Value - Scrap Value) / Lifespan) / Book Value ×
                                    100</small>
                            </div>
                        </div>



                        <div class="form-group">
                            <label for="inputScrapValue" class="col-sm-3 control-label">Scrap/Salvage Value</label>
                            <div class="col-sm-9">
                                <input type="text" name="scrap_value" class="form-control numeral"
                                    id="inputScrapValue" placeholder="Number or decimal only" value="">
                                <small>The estimated residual value at the end of the asset's useful life. Depreciation will
                                    not reduce the book value below this amount.</small>
                            </div>
                        </div>

                        <h5 class="text-red text-bold">Depreciation:</h5>
                        <div class="well">For physical assets like equipment and vehicles, you can use the below rows to
                            record accumulated depreciation over time. Enter the <b>total accumulated depreciation</b> as of each date
                            (not the book value). For example, if depreciation is 10,000 per month, enter 10,000 for month 1, 20,000 for month 2, etc.
                        </div>
                        <div class="form-group">
                            <label for="inputAssetManagementOpeningValue" class="col-sm-3 control-label">Value</label>
                            <div class="col-sm-9">
                                <table width="100%" id="current_valuation" class="table table-bordered">
                                    <tr>
                                        <td style="width:5px" class="bg-gray padding"><b>#</b></td>
                                        <td class="bg-gray padding"><b>Depreciation Date</b></td>
                                        <td class="bg-gray padding"><b>Accumulated Depreciation</b></td>
                                    </tr>
                                    <tr>
                                        <td>
                                            1
                                        </td>
                                        <td>
                                            <input type="text" name="asset_management_current_date[]"
                                                class="date_picker form-control" id="inputAssetManagementDateCurrent"
                                                placeholder="dd/mm/yyyy" value="">
                                        </td>
                                        <td>
                                            <input type="text" name="asset_management_current_value[]"
                                                class="form-control numeral" id="inputAssetManagementCurrentValue"
                                                placeholder="Number or decimal only" value="">
                                        </td>
                                    </tr>
                                </table> <!--Hours and Earnings-->
                                <button type="button" class="btn btn-info margin" onClick="addRow()" />Add Row</button>
                                <button type="button" class="btn btn-info margin" onClick="deleteRow()" />Delete
                                Row</button>
                            </div>

                        </div>
                        <h5 class="text-red text-bold">Sold Date and Value:</h5>
                        <div class="well">If you have disposed off the asset, please enter the sold date and value. The
                            difference between the below sold value and the above most recent book value will be shown in
                            the Profit/Loss report.</div>

                        <div class="form-group">
                            <label form="inputAssetIsSold" class="col-sm-3 control-label">Has the Asset been Sold?</label>
                            <div class="col-sm-9">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="asset_sold" value="0" id="inputAssetIsSoldNo"
                                            checked>No
                                    </label>
                                    &nbsp;&nbsp;&nbsp;&nbsp;
                                    <label>
                                        <input type="radio" name="asset_sold" value="1"
                                            id="inputAssetIsSoldYes">Yes
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputAssetManagementSoldDate" class="col-sm-3 control-label">Sold Date</label>
                            <div class="col-sm-9">
                                <input type="text" name="sold_date" class="form-control date_select"
                                    id="inputAssetManagementSoldDate" placeholder="dd/mm/yyyy" value="">
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputAssetManagementSoldPrice" class="col-sm-3 control-label">Sold Value</label>
                            <div class="col-sm-9">
                                <input type="text" name="sold_value" class="form-control numeral"
                                    id="inputAssetManagementSoldPrice" placeholder="Number or decimal only"
                                    value="">
                                Enter the amount not including any tax. The tax amount can be added as a manual journal
                                entry at <b>Accounting</b>(left menu) &#8594; <a
                                    href="/accounting/dea/journal/manual_journal/view_manual_journal"
                                    target="_blank">Manual Journal</a>.
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputSoldDeaCashBankAccount" class="col-sm-3 control-label">Select the Destination
                                of Fund: Cash/Bank</label>
                            <div class="col-sm-5">
                                <select class="form-control select-2" name="destination_sold_bank_account_id"
                                    id="inputSoldDeaCashBankAccount">
                                    <option value="">-- Select Chart of Account --</option>
                                    @foreach ($fixedAssetCoAs as $coa)
                                        <option value="{{ $coa->id }}">
                                            {{ $coa->code }} - {{ $coa->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small>To bulk reconcile past entries with bank accounts, please visit Accounting(left menu)
                                    &#8594; <a href="/accounting/dea/reconcile/reconcile_entries">Reconcile
                                        Entries</a></small>
                            </div>
                            <div class="col-sm-4">
                                <div class="pull-left" style="margin-top:5px">
                                    <a href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">Add/Edit
                                        Bank Accounts</a>
                                </div>
                            </div>
                        </div>
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                        </div>
                        <div class="callout callout-warning no-margin">
                            <p>Only valid for tangible (physical) assets like equipment, furniture, computers, and vehicles.
                                <u>The below values have no affect on the accounting reports. Please use them for your
                                    record keeping purpose only.</u>
                            </p>
                        </div>
                        <br>
                        <div class="form-group">
                            <label for="inputAssetManagementReplacementValue" class="col-sm-3 control-label">Asset
                                Name</label>
                            <div class="col-sm-9">
                                <input type="text" name="name" class="form-control" id=""
                                    placeholder="Name of Asset" value="">
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputAssetManagementReplacementValue" class="col-sm-3 control-label">Replacement
                                Value</label>
                            <div class="col-sm-9">
                                <input type="text" name="replacement_value" class="form-control numeral"
                                    id="inputAssetManagementReplacementValue" placeholder="Number or decimal only"
                                    value="">
                            </div>

                        </div>
                        <div class="form-group">
                            <label for="inputAssetManagementSerialNumber" class="col-sm-3 control-label">Serial
                                Number</label>
                            <div class="col-sm-9">
                                <input type="text" name="serial_number" class="form-control"
                                    id="inputAssetManagementSerialNumber" placeholder="Enter the serial number"
                                    value="">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputAssetManagementBoughtFrom" class="col-sm-3 control-label">Bought
                                From<br>(Only valid for tangible assets)</label>
                            <div class="col-sm-9">
                                <input type="text" name="bought_from" class="form-control"
                                    id="inputAssetManagementBoughtFrom"
                                    placeholder="Enter the place that sold you the product" value="">
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputAMDescription" class="col-sm-3 control-label">Description of the
                                asset</label>
                            <div class="col-sm-9">
                                <textarea name="description_of_asset" class="form-control" id="inputAMDescription" rows="3"></textarea>
                            </div>

                        </div>
                        <div class="form-group">

                            <label for="asset_management_files"
                                class="col-sm-3 control-label">Invoice/Receipt/Photo</label>
                            <div class="col-sm-9">
                                <script>
                                    var endpointasset_management = 'https://loandisk-asset-management.s3-accelerate.amazonaws.com';
                                    var accessKey = '{{ env('EXPENSES_S3_ACCESS_KEY_ID') }}';
                                    var actionsEndpoint = '/s3_uploader/endpoint?type=asset_management';
                                </script>
                                <style>
                                    .qq-gallery .qq-total-progress-bar {
                                        border-radius: 0px;
                                    }
                                </style>

                                <div id="uploaderasset_management"></div>
                                <div id="hiddenFilesasset_management"></div>
                                <script type="text/template" id="qq-template-asset_management">
                                <div class="qq-uploader-selector qq-uploader qq-gallery" qq-drop-area-text="Drop files here">
                <div class="qq-upload-button-selector qq-upload-button">
                    <button class="btn btn-primary" type="button">Select files to upload</button>
                </div>
                <div class="progress qq-total-progress-bar-container-selector" style="margin-top:5px;">
                    <div role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                    class="progress-bar progress-bar-striped progress-bar-animated bg-success qq-total-progress-bar-selector qq-total-progress-bar"></div>
                </div>
                <div class="qq-upload-drop-area-selector qq-upload-drop-area" qq-hide-dropzone>
                    <span class="qq-upload-drop-area-text-selector"></span>
                </div>

                <span class="qq-drop-processing-selector qq-drop-processing"><span>Processing dropped files...</span> <span class="qq-drop-processing-spinner-selector qq-drop-processing-spinner"></span>
                </span>
                <ul class="qq-upload-list-selector qq-upload-list" role="region" aria-live="polite" aria-relevant="additions removals">
                    <li>
                        <span role="status" class="qq-upload-status-text-selector qq-upload-status-text"></span>
                        <div class="progress qq-progress-bar-container-selector qq-progress-bar-container">
                            <div role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                            class="qq-progress-bar-selector progress-bar progress-bar-striped progress-bar-animated bg-info"></div>
                        </div>
                        <span class="qq-upload-spinner-selector qq-upload-spinner"></span>
                        <div class="qq-thumbnail-wrapper"><img class="qq-thumbnail-selector" qq-max-size="120" qq-server-scale></div>
                        <button type="button" class="qq-upload-cancel-selector qq-upload-cancel">X</button>
                        <button type="button" class="qq-upload-retry-selector qq-upload-retry"><span class="qq-btn qq-retry-icon" aria-label="Retry"></span>Retry</button>
                        <div class="qq-file-info">
                            <div class="qq-file-name">
                                <span class="qq-upload-file-selector qq-upload-file"></span>
                                <span class="qq-edit-filename-icon-selector qq-btn qq-edit-filename-icon" aria-label="Edit filename"></span>
                            </div>
                            <input class="qq-edit-filename-selector qq-edit-filename" tabindex="0" type="text">
                            <span class="qq-upload-size-selector qq-upload-size"></span>
                            <button type="button" class="qq-btn qq-upload-delete-selector qq-upload-delete">
                                <span class="qq-btn qq-delete-icon" aria-label="Delete"></span>
                            </button>
                            <button type="button" class="qq-btn qq-upload-pause-selector qq-upload-pause">
                                <span class="qq-btn qq-pause-icon" aria-label="Pause"></span>
                            </button>
                            <button type="button" class="qq-btn qq-upload-continue-selector qq-upload-continue">
                                <span class="qq-btn qq-continue-icon" aria-label="Continue"></span>
                            </button>
                        </div>
                    </li>
                </ul>

                    <dialog class="qq-alert-dialog-selector">
                        <div class="qq-dialog-message-selector"></div>
                        <div class="qq-dialog-buttons">
                            <button type="button" class="qq-cancel-button-selector">Close</button>
                        </div>
                    </dialog>
                    <dialog class="qq-confirm-dialog-selector">
                        <div class="qq-dialog-message-selector"></div>
                        <div class="qq-dialog-buttons">
                            <button type="button" class="qq-cancel-button-selector">No</button>
                            <button type="button" class="qq-ok-button-selector">Yes</button>
                        </div>
                    </dialog>
                    <dialog class="qq-prompt-dialog-selector">
                        <div class="qq-dialog-message-selector"></div>
                        <input type="text">
                        <div class="qq-dialog-buttons">
                            <button type="button" class="qq-cancel-button-selector">Cancel</button>
                            <button type="button" class="qq-ok-button-selector">Ok</button>
                        </div>
                    </dialog>
                </div>
            </script>
                                <script>
                                    var server_time_unix = 1739922906620.3;
                                    var uploaderasset_management = qq.s3.FineUploader;
                                    var uploaderasset_management = new uploaderasset_management({
                                        multiple: true,
                                        template: 'qq-template-asset_management',
                                        request: {
                                            endpoint: endpointasset_management,
                                            accessKey: accessKey,
                                            params: {
                                                'Cache-Control': 'max-age=86400'
                                            },
                                            clockDrift: server_time_unix - Date.now()
                                        },
                                        element: document.getElementById("uploaderasset_management"),
                                        debug: true,
                                        signature: {
                                            endpoint: actionsEndpoint
                                        },
                                        uploadSuccess: {
                                            endpoint: actionsEndpoint + "&success"
                                        },
                                        iframeSupport: {
                                            localBlankPagePath: "success.html"
                                        },
                                        autoUpload: true,
                                        resume: {
                                            enabled: false
                                        },
                                        retry: {
                                            enableAuto: true,
                                            showButton: true
                                        },
                                        deleteFile: {
                                            enabled: true,
                                            endpoint: actionsEndpoint
                                        },

                                        callbacks: {
                                            onComplete: function(id, currentFile, obj) {
                                                var url = obj.tempLink;
                                                var nfn = obj.keyy;
                                                $('#qq-template-asset_management.qq-file-id-' + id + ' .qq-upload-file-selector').html(
                                                    currentFile);
                                                $("#hiddenFilesasset_management").append(
                                                    '<input type="hidden" name="fls[asset_management][]" id="fld_' + id + '" value="' +
                                                    nfn + '">');
                                                storetemp(nfn);
                                            },
                                            onAllComplete: function(successful, failed) {
                                                $('.submit-button').prop('disabled', false);
                                                $('.submit-button').html('Submit');
                                            },
                                            onCancel: function(id, name) {
                                                $('.submit-button').prop('disabled', false);
                                                $('.submit-button').html('Submit');
                                            },
                                            onTotalProgress: function(loaded, total) {

                                            }
                                        },
                                        objectProperties: {
                                            key: function(fileId) {
                                                $('.submit-button').prop('disabled', true);
                                                $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Uploading Files..');
                                                var filename = uploaderasset_management.getName(fileId);
                                                var uuid = uploaderasset_management.getUuid(fileId);
                                                var unique_filename = makeid(filename);
                                                return unique_filename;
                                            }
                                        },
                                        validation: {

                                            itemLimit: 40,
                                            sizeLimit: 30000000,
                                        }

                                    })
                                </script>
                            </div>
                        </div>
                        <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields"
                                    target="_blank">Click here to add custom fields on this page</a></small></p>

                        <div class="box-footer">
                            <button type="button" class="btn btn-default"
                                onClick="parent.location='/asset_management/view_asset_management_branch'">Back</button>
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
    <script>
        $('.delete_file').unbind().click(function(e) {
            e.preventDefault();
            var id_val = $(this).attr('id');
            $.confirm({
                title: 'Please Confirm',
                content: 'Do you want to delete?',
                type: 'green',
                buttons: {
                    confirm: function() {
                        var split_id = id_val.split("_");
                        var file_id = split_id[1];
                        $('#list_' + file_id).html(
                            '<i class="fa fa-spinner fa-spin"></i> Please wait..');
                        var delete_file = 1;
                        $.ajax({
                            url: '/uploads/index',
                            type: 'POST',
                            data: {
                                'file_id': file_id,
                                'delete_file': delete_file
                            },
                            success: function(response) {
                                if (response == 1) {
                                    $('#list_' + file_id).css('font-weight', 'bold');
                                    $('#list_' + file_id).text('File Deleted');
                                    return true;
                                }
                            }
                        });
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });
        $('.delete_file_form_error').unbind().click(function(e) {
            e.preventDefault();
            var id_val = $(this).attr('id');
            $.confirm({
                title: 'Please Confirm',
                content: 'Do you want to delete?',
                type: 'green',
                buttons: {
                    confirm: function() {
                        $('#divdeletefileerror_' + id_val).html(
                            '<i class="fa fa-spinner fa-spin"></i> Please wait..');
                        $.ajax({
                            url: '/s3_uploader/delete_file_form_error',
                            type: 'POST',
                            data: {
                                'file_id': id_val
                            },
                            success: function(response) {
                                if (response == 1) {
                                    $('#divdeletefileerror_' + id_val).css('font-weight',
                                        'bold');
                                    $('#divdeletefileerror_' + id_val).text(
                                        'File Deleted!');
                                    return true;
                                }
                            }
                        });
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });

        function makeid(filename) {
            var unique_id_str = '';
            jQuery.ajax({
                url: '/s3_uploader/generate_unique_id',
                type: 'post',
                data: {
                    filename: filename
                },
                success: function(data) {
                    data = JSON.parse(data);
                    if (data !== null) {
                        unique_id_str = data.unique_filename;
                    }
                },
                async: false
            });
            return unique_id_str;
        }

        function storetemp(filename) {
            $.post('/s3_uploader/save_temp_files', {
                    filename: filename
                })
                .done(function(data) {});
        }
    </script>
    <!-- <script src="/include/js/analytics_live.js"></script> -->
    <script>
        $('.numeral').toArray().forEach(function(field) {
            new Cleave(field, {
                numeral: true,
                numeralDecimalMark: '.',
                delimiter: ','
            })
        });
    </script>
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
        $('input[type=radio][name=asset_sold]').on('change', function() {
            enableDisableSoldFields();
        });

        function enableDisableSoldFields() {
            if ($('#inputAssetIsSoldYes').prop('checked')) {
                $('#inputAssetManagementSoldDate').prop('readonly', false);
                $('#inputAssetManagementSoldPrice').prop('disabled', false);
                $('#inputSoldDeaCashBankAccount').prop('disabled', false);
            } else if ($('#inputAssetIsSoldNo').prop('checked')) {
                $('#inputAssetManagementSoldDate').prop('readonly', true);
                $('#inputAssetManagementSoldPrice').prop('disabled', true);
                $('#inputSoldDeaCashBankAccount').prop('disabled', true);
            }
        }
        enableDisableSoldFields();
    </script>
    <script>
        $(function() {
            $('.date_select').datepick({

                defaultDate: new Date(),
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                showTrigger: '#calImg',

                dateFormat: 'dd/mm/yyyy',
                minDate: '01/01/1980'
            });
        });
    </script>
    <script>
        function addRow() {
            var fixed_count = 0;
            var table = document.getElementById("current_valuation");
            var rowCount = table.rows.length;
            if (rowCount < 100) { // limit the user from creating fields more than your limits
                var row = table.insertRow(rowCount);
                var colCount = table.rows[fixed_count].cells.length;
                if (colCount == 0) {
                    colCount = hiddenTable.rows[fixed_count].cells.length;
                }
                for (var i = 0; i < colCount; i++) {
                    var newcell = row.insertCell(i);
                    if (i == 0) {
                        newcell.innerHTML = rowCount;
                    } else if (i == 1) {
                        newcell.innerHTML = "<input id=\"inputAssetManagementDateCurrent" + rowCount +
                            "\" type=\"text\" placeholder=\"dd/mm/yyyy\" name=\"asset_management_current_date[]\" class=\"date_picker form-control\" value=\"\">";
                    } else if (i == 2)
                        newcell.innerHTML = "<input id=\"inputAssetManagementCurrentValue" + rowCount +
                        "\" type=\"text\"  placeholder=\"Number or decimal only\" name=\"asset_management_current_value[]\" class=\"form-control\" value=\"\">";
                }
                bindDeactivate();
            } else {
                alert("Maximum Rows you can add is 100");

            }
        }

        function deleteRow() {
            var fixed_count = 2;
            var table = document.getElementById("current_valuation");
            var rowCount = table.rows.length;
            for (var i = rowCount - 1; i < rowCount; i++) {
                var row = table.rows[i];
                if (rowCount <= fixed_count) { // limit the user from removing all the fields
                    break;
                }
                table.deleteRow(i);
                rowCount--;
                i--;
            }
        }

        function bindDeactivate() {
            $('.date_picker').datepick({
                defaultDate: '19/02/2025',
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                showTrigger: '#calImg',
                dateFormat: 'dd/mm/yyyy',
            });
        };
        $(document).ready(function() {
            // Bind the deactivate button click to the function
            bindDeactivate();
        });
    </script>
    <script type="text/javascript">
        $('#form').on('submit', function(e) {

            $('.submit-button').prop('disabled', true);
            $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
            return true;
        });
    </script>
    <script>
        function calculateDepreciationRate() {
            var bookValueRaw = $('input[name="book_value"]').val().replace(/,/g, '');
            var scrapValueRaw = $('input[name="scrap_value"]').val().replace(/,/g, '');
            var lifespan = parseInt($('input[name="lifespan"]').val());

            var bookValue = parseFloat(bookValueRaw) || 0;
            var scrapValue = parseFloat(scrapValueRaw) || 0;

            if (bookValue > 0 && lifespan > 0) {
                var depreciableAmount = bookValue - scrapValue;
                var periodDepreciation = depreciableAmount / lifespan;
                var rate = (periodDepreciation / bookValue) * 100;
                $('#inputDepreciateRate').val(rate.toFixed(4));
            } else {
                $('#inputDepreciateRate').val('');
            }
        }

        $('input[name="book_value"], input[name="scrap_value"], input[name="lifespan"]').on('input change keyup',
            function() {
                calculateDepreciationRate();
            });
    </script>
@endpush

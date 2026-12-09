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
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        @include('partials.search_bar')
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>Edit Staff Roles Permissions</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-info">
                <form action="/admin/edit_staff_role_permissions_account/{{ $role_id }}" class="form-horizontal"
                    method="post" enctype="multipart/form-data" id="form">
                    @csrf()
                    <input type="hidden" name="edit_role_permissions" value="1">
                    <input type="hidden" name="role_id" value="{{ $role_id }}">
                    <input type="hidden" name="back_url" value="">
                    <div class="box-header with-border">
                        <h3 class="box-title"><b>Staff Role Permissions: {{ $roleName }}</b></h3>
                    </div>
                    <div class="box-body">
                        <div class="alert alert-danger">
                            <i class="icon fa fa-warning"></i>
                            To give permission, please check the boxes. If you uncheck any box, the staff will not be able
                            to access that page or function.
                        </div>

                        <div class="alert alert-info" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                            <b>Quick select:</b>
                            <select id="starter-template-select" class="form-control" style="width:auto; display:inline-block;">
                                <option value="">Choose a starter template…</option>
                                @foreach ($starterTemplates as $templateRoleName => $templateIds)
                                    <option value="{{ $templateRoleName }}" {{ $templateRoleName === $roleName ? 'selected' : '' }}>
                                        {{ $templateRoleName }} ({{ $templateIds->count() }} permissions)
                                    </option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-sm btn-primary" onclick="applyStarterTemplate(false)">Apply (add to current)</button>
                            <button type="button" class="btn btn-sm btn-default" onclick="applyStarterTemplate(true)">Reset &amp; Apply</button>
                            <span style="margin-left:auto;">
                                <button type="button" class="btn btn-sm btn-default" onclick="setAllCheckboxes(true)">Select All</button>
                                <button type="button" class="btn btn-sm btn-default" onclick="setAllCheckboxes(false)">Clear All</button>
                            </span>
                        </div>
                    </div>

                    <style>
                        .permission-module {
                            margin-bottom: 20px;
                            padding: 15px;
                            background-color: #f9f9f9;
                            border: 1px solid #ddd;
                            border-radius: 4px;
                        }

                        .module-header {
                            background-color: #3c8dbc;
                            color: white;
                            padding: 10px 15px;
                            margin: -15px -15px 15px -15px;
                            border-radius: 3px 3px 0 0;
                            font-weight: bold;
                            font-size: 16px;
                            cursor: pointer;
                            user-select: none;
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                        }

                        .module-header:hover {
                            background-color: #357ca5;
                        }

                        .module-header .toggle-icon {
                            font-size: 14px;
                        }

                        .permission-list {
                            display: grid;
                            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                            gap: 10px;
                        }

                        .permission-item {
                            display: flex;
                            align-items: center;
                            padding: 8px;
                            background-color: white;
                            border: 1px solid #e0e0e0;
                            border-radius: 3px;
                        }

                        .permission-item input[type="checkbox"] {
                            margin-right: 10px;
                        }

                        .permission-item label {
                            margin: 0;
                            cursor: pointer;
                            flex: 1;
                        }

                        /* Raw permission slug, shown so the page can be searched
                           (Ctrl+F) by the exact value used in route middleware. */
                        .permission-item .permission-slug {
                            display: block;
                            font-family: monospace;
                            font-size: 11px;
                            color: #7f8c8d;
                            font-weight: normal;
                        }

                        .select-all-module {
                            margin-bottom: 10px;
                            font-weight: bold;
                            padding: 8px;
                            background-color: #ecf0f1;
                            border-radius: 3px;
                            display: inline-block;
                        }
                    </style>

                    @foreach ($groupedPermissions as $moduleName => $modulePermissions)
                        <div class="permission-module">
                            <div class="module-header" onclick="toggleModule(this)">
                                <span>{{ ucfirst($moduleName) }} ({{ $modulePermissions->count() }} permissions)</span>
                                <span class="toggle-icon">▼</span>
                            </div>
                            <div class="module-content">
                                <div class="select-all-module">
                                    <input type="checkbox" class="select-all-checkbox" onclick="selectAllInModule(this)">
                                    <label for="select-all-{{ $loop->index }}"
                                        style="display: inline; margin-left: 5px;">Select All</label>
                                </div>
                                <div class="permission-list">
                                    @foreach ($modulePermissions as $permission)
                                        <div class="permission-item">
                                            <input type="checkbox" name="staff_role_permissions_menu[]"
                                                value="{{ $permission->id }}" class="module-checkbox"
                                                {{ in_array($permission->id, $assignedPermissionIds ?? []) ? 'checked' : '' }}>
                                            <label>
                                                {{ $permission->description ?: \Illuminate\Support\Str::title(str_replace('_', ' ', $permission->value ?: $permission->name)) }}
                                                @if ($permission->value)
                                                    <span class="permission-slug">{{ $permission->value }}</span>
                                                @endif
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <script>
                        // role_name => [permission ids...] for each starter template, resolved
                        // server-side against the live catalog (App\Support\PermissionBlocks).
                        const starterTemplates = @json($starterTemplates);

                        function refreshSelectAllStates() {
                            document.querySelectorAll('.permission-module').forEach(module => {
                                const checkboxes = module.querySelectorAll('.module-checkbox');
                                const selectAllCheckbox = module.querySelector('.select-all-checkbox');
                                const allChecked = Array.from(checkboxes).every(cb => cb.checked);
                                const someChecked = Array.from(checkboxes).some(cb => cb.checked);
                                selectAllCheckbox.checked = allChecked;
                                selectAllCheckbox.indeterminate = someChecked && !allChecked;
                            });
                        }

                        // Apply a named starter template (block of permissions) to the form.
                        // reset=false: adds the template's boxes to whatever is already checked.
                        // reset=true: unchecks everything first, so the result is exactly the template.
                        function applyStarterTemplate(reset) {
                            const roleName = document.getElementById('starter-template-select').value;
                            if (!roleName) {
                                alert('Choose a starter template first.');
                                return;
                            }
                            const ids = (starterTemplates[roleName] || []).map(String);
                            if (reset) {
                                setAllCheckboxes(false, false);
                            }
                            document.querySelectorAll('.module-checkbox').forEach(cb => {
                                if (ids.includes(cb.value)) {
                                    cb.checked = true;
                                }
                            });
                            refreshSelectAllStates();
                        }

                        function setAllCheckboxes(checked, refresh = true) {
                            document.querySelectorAll('.module-checkbox').forEach(cb => cb.checked = checked);
                            if (refresh) {
                                refreshSelectAllStates();
                            }
                        }

                        // Toggle module visibility
                        function toggleModule(headerElement) {
                            const content = headerElement.nextElementSibling;
                            const icon = headerElement.querySelector('.toggle-icon');
                            content.style.display = content.style.display === 'none' ? 'block' : 'none';
                            icon.style.transform = content.style.display === 'none' ? 'rotate(0deg)' : 'rotate(-180deg)';
                            icon.style.transition = 'transform 0.3s ease';
                        }

                        // Select all permissions in a module
                        function selectAllInModule(checkbox) {
                            const module = checkbox.closest('.permission-module');
                            const checkboxes = module.querySelectorAll('.module-checkbox');
                            checkboxes.forEach(cb => cb.checked = checkbox.checked);
                        }

                        // Update "Select All" checkbox state when individual items are checked
                        document.addEventListener('DOMContentLoaded', function() {
                            refreshSelectAllStates();
                            document.querySelectorAll('.permission-module').forEach(module => {
                                const checkboxes = module.querySelectorAll('.module-checkbox');
                                const selectAllCheckbox = module.querySelector('.select-all-checkbox');

                                checkboxes.forEach(checkbox => {
                                    checkbox.addEventListener('change', function() {
                                        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
                                        const someChecked = Array.from(checkboxes).some(cb => cb.checked);
                                        selectAllCheckbox.checked = allChecked;
                                        selectAllCheckbox.indeterminate = someChecked && !allChecked;
                                    });
                                });
                            });
                        });
                    </script>
                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                        <button type="submit" class="btn btn-info pull-right"
                            data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please wait..">Submit</button>

                        <script type="text/javascript">
                            $('#form').on('submit', function(e) {
                                // Deferred: layouts/admin.blade.php also listens for 'submit' on
                                // every form (bound at DOMContentLoaded, so it runs *after* this
                                // handler) and reads event.submitter.disabled to detect a duplicate
                                // resubmission. If we disable the button synchronously here, that
                                // check sees it as already-disabled and cancels the very first
                                // click via preventDefault() before any request is sent. Deferring
                                // to the next tick lets the global handler's check run first.
                                setTimeout(() => {
                                    $(this).find('button[type=submit]').prop('disabled', true);
                                    $('.btn').prop('disabled', true);
                                    $('.btn').button('loading');
                                }, 0);
                                return true;
                            });
                        </script>
                    </div><!-- /.box-footer -->
                </form>
            </div><!-- /.box -->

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
@endpush

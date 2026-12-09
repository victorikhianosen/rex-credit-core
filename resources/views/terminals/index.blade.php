@extends('layouts.admin')

@section('page-title')
{{ __('Terminals') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Terminals</h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-sm-6">
                <form method="get" action="/terminals" class="form-inline">
                    <div class="input-group">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search terminals">
                        <span class="input-group-btn">
                            <button class="btn btn-default" type="submit">Search</button>
                        </span>
                    </div>
                </form>
            </div>
            <div class="col-sm-6 text-right">
                <a href="/terminals/transactions" class="btn btn-default">View Terminal Transactions</a>
                <a href="/terminals/assign" class="btn btn-default">Assign Terminal</a>
                <a href="/terminals/create" class="btn btn-primary">Add Terminal</a>
            </div>
        </div>

        <div class="box box-info" style="margin-top: 15px;">
            <div class="box-header with-border">
                <h3 class="box-title">All Terminals</h3>
                <div class="box-tools pull-right">
                    @if ($terminals->total() > 0)
                    <small class="text-muted">Showing {{ $terminals->firstItem() }}–{{ $terminals->lastItem() }} of {{ number_format($terminals->total()) }}</small>
                    @else
                    <small class="text-muted">No results</small>
                    @endif
                </div>
            </div>
            <div class="box-body table-responsive terminals-table-wrap">
                <table class="table table-hover terminals-table">
                    <thead>
                        <tr>
                            <th>Serial No</th>
                            <th>Terminal ID</th>
                            <th>Merchant ID</th>
                            <th>Business</th>
                            <th>Savings Account</th>
                            <th>Account Name</th>
                            <th>Sub-Account</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($terminals as $terminal)
                        <tr>
                            <td>{{ $terminal->serial_no }}</td>
                            <td>{{ $terminal->terminal_id ?? '—' }}</td>
                            <td>{{ $terminal->merchant_id ?? '—' }}</td>
                            <td>{{ optional($terminal->business)->business_name ?? '—' }}</td>
                            <td>{{ $terminal->savings_account_number ?? optional($terminal->savings)->account_number ?? '—' }}</td>
                            <td>{{ optional($terminal->savings)->account_name ?? '—' }}</td>
                            <td>{{ optional($terminal->subAccount)->account_number ?? '—' }}</td>
                            <td>{{ $terminal->status ?? '—' }}</td>
                            <td class="text-right">
                                <button type="button" class="btn btn-xs btn-default actions-toggle" data-target="#actions-menu-{{ $terminal->id }}">
                                    Actions <span class="caret"></span>
                                </button>
                                <ul class="dropdown-menu actions-menu" id="actions-menu-{{ $terminal->id }}">
                                    @if($terminal->savings_id)
                                    <li><a href="/savings/view_savings_account?savings_id={{ $terminal->savings_id }}">Main Account Transactions</a></li>
                                    @endif
                                    <li><a href="/terminals/{{ $terminal->id }}/transactions">Sub-Account Transactions</a></li>
                                    <li><a href="/terminals/{{ $terminal->id }}">View</a></li>
                                    <li><a href="/terminals/{{ $terminal->id }}/edit">Edit</a></li>
                                    @canDelete <li role="separator" class="divider"></li>
                                    <li>
                                        <form method="POST" action="/terminals/{{ $terminal->id }}" style="margin: 0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link text-danger confirm_action" actionconfirm="Delete">Delete</button>
                                        </form>
                                    </li> @endcanDelete
                                </ul>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9">No terminals found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer clearfix">
                {{ $terminals->links() }}
            </div>
        </div>
    </section>
</div>
@endsection

@push('script')
<style>
    .actions-menu {
        display: none;
        position: fixed;
        min-width: 160px;
        z-index: 99999;
    }
    .actions-menu.open {
        display: block;
    }
</style>
<script>
    $(function () {
        function closeAllMenus() {
            $('.actions-menu').removeClass('open');
        }

        $(document).on('click', '.actions-toggle', function (e) {
            e.stopPropagation();
            var $btn = $(this);
            var $menu = $($btn.data('target'));
            var wasOpen = $menu.hasClass('open');

            closeAllMenus();

            if (wasOpen) {
                return;
            }

            var rect = $btn[0].getBoundingClientRect();
            $menu.css({
                top: rect.bottom + 2,
                left: 'auto',
                right: (window.innerWidth - rect.right)
            }).addClass('open');
        });

        $(document).on('click', function () {
            closeAllMenus();
        });

        $(window).on('scroll resize', function () {
            closeAllMenus();
        });

        $('.actions-menu').on('click', function (e) {
            e.stopPropagation();
        });
    });
</script>
@endpush

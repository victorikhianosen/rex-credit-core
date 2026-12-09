<ul class="nav nav-tabs" style="margin-bottom:16px;">
    <li class="{{ $active === 'customers' ? 'active' : '' }}">
        <a href="{{ route('admin.watchlist.index') }}">Watchlisted Customers</a>
    </li>
    <li class="{{ $active === 'transactions' ? 'active' : '' }}">
        <a href="{{ route('admin.watchlist.transactions') }}">Flagged Transactions</a>
    </li>
</ul>

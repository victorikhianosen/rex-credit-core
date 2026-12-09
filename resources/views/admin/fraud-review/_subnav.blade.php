<ul class="nav nav-tabs" style="margin-bottom:16px;">
    <li class="{{ $active === 'activity' ? 'active' : '' }}">
        <a href="{{ route('admin.fraud_review.activity') }}">Activity Log</a>
    </li>
    <li class="{{ $active === 'held' ? 'active' : '' }}">
        <a href="{{ route('admin.fraud_review.held') }}">Held Accounts</a>
    </li>
    <li class="{{ $active === 'exceptions' ? 'active' : '' }}">
        <a href="{{ route('admin.fraud_review.exceptions') }}">Active Exceptions</a>
    </li>
</ul>

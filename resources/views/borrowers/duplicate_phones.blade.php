@extends('layouts.admin')

@section('page-title')
    Duplicate Borrower Phones
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Duplicate Borrower Phones
            <small>{{ $summary['reviewed_groups'] }} / {{ $summary['total_groups'] }} groups reviewed</small>
        </h1>
    </section>

    <section class="content">

        @if(session('message'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('message') }}
            </div>
        @endif

        <div class="alert alert-info" style="font-size:13px;">
            These borrowers share a phone number that another borrower also uses. A DB-level unique constraint on
            <code>borrowers.phone</code> can't be added until every group here is resolved (either fix the phone number
            on the wrong record via <strong>Edit</strong>, or mark the group as reviewed if the shared number is intentional/confirmed).
        </div>

        <div class="box box-default" style="margin-bottom:15px;">
            <div class="box-body" style="padding:10px 15px;">
                <div class="btn-group">
                    <a href="?show=unreviewed" class="btn btn-sm {{ $show === 'unreviewed' ? 'btn-primary' : 'btn-default' }}">Unreviewed</a>
                    <a href="?show=reviewed" class="btn btn-sm {{ $show === 'reviewed' ? 'btn-primary' : 'btn-default' }}">Reviewed</a>
                    <a href="?show=all" class="btn btn-sm {{ $show === 'all' ? 'btn-primary' : 'btn-default' }}">All</a>
                </div>
                <span style="margin-left:15px; color:#6b7280; font-size:12px;">{{ $totalGroups }} group(s) in this view</span>
            </div>
        </div>

        @forelse($groups as $group)
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        Phone: <strong>{{ $group['phone'] }}</strong>
                        <span class="label {{ $group['hint_class'] }}" style="margin-left:10px;">{{ $group['hint'] }}</span>
                        @if($group['review'])
                            <span class="label label-success" style="margin-left:5px;">
                                Reviewed by {{ $group['review']->reviewed_by_name }} — {{ $group['review']->reviewed_at?->format('d M Y, h:ia') }}
                            </span>
                        @endif
                    </h3>
                </div>
                <div class="box-body">
                    <table class="table table-condensed table-hover" style="font-size:13px;">
                        <thead>
                            <tr style="background:#f9fafb;">
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Unique #</th>
                                <th>Company</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group['borrowers'] as $b)
                            <tr>
                                <td>{{ $b->id }}</td>
                                <td>{{ trim($b->first_name . ' ' . $b->middle_name . ' ' . $b->last_name) }}
                                    @if($b->business_name)<br><small class="text-muted">{{ $b->business_name }}</small>@endif
                                </td>
                                <td>{{ $b->email }}</td>
                                <td>{{ $b->unique_number }}</td>
                                <td>{{ $b->company_id }} / {{ $b->branch_id }}</td>
                                <td>{{ $b->status }}</td>
                                <td>{{ $b->created_at }}</td>
                                <td>
                                    <a href="/borrowers/add_borrower?borrower_id={{ $b->id }}" target="_blank" class="btn btn-xs btn-default">Edit</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if($group['review'])
                        <form method="POST" action="/borrowers/duplicate-phones/{{ $group['phone'] }}/unresolve" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn btn-xs btn-default">Unmark reviewed</button>
                        </form>
                    @else
                        <form method="POST" action="/borrowers/duplicate-phones/{{ $group['phone'] }}/resolve" style="display:inline-block; margin-top:5px;">
                            @csrf
                            <input type="text" name="note" class="form-control input-sm" style="display:inline-block; width:300px;" placeholder="Optional note (e.g. 'confirmed shared family phone')">
                            <button type="submit" class="btn btn-xs btn-success">Mark reviewed</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="alert alert-success">No groups in this view — {{ $show === 'unreviewed' ? 'everything has been reviewed.' : 'nothing to show.' }}</div>
        @endforelse

        @if($totalPages > 1)
            <ul class="pagination">
                @for($p = 1; $p <= $totalPages; $p++)
                    <li class="{{ $p === $page ? 'active' : '' }}">
                        <a href="?show={{ $show }}&page={{ $p }}">{{ $p }}</a>
                    </li>
                @endfor
            </ul>
        @endif

    </section>
</div>
@endsection

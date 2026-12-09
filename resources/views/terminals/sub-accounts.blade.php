@extends('layouts.admin')

@section('page-title')
{{ __('Terminal Savings Sub-Account') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Terminal Savings Sub-Account
            <small>{{ $terminal->serial_no }}{{ $terminal->terminal_id ? ' / ' . $terminal->terminal_id : '' }}</small>
        </h1>
    </section>

    <section class="content">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul style="margin:0; padding-left: 18px;">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Terminal</h3>
            </div>
            <div class="box-body">
                <p>
                    <strong>Business:</strong>
                    {{ $terminal->business->business_name ?? '— not linked to a business —' }}<br>
                    <strong>Parent savings:</strong>
                    @if($parent)
                        {{ $parent->account_number }} — {{ $parent->account_name }}
                    @else
                        <span class="text-red">none provisioned</span>
                    @endif
                    <br>
                    <strong>Current sub-account:</strong>
                    @if($terminal->subAccount)
                        {{ $terminal->subAccount->account_number }} — {{ $terminal->subAccount->account_name }}
                        (received to date: {{ number_format((float) ($subAccountReceived ?? 0), 2) }})
                    @else
                        <em>none</em>
                    @endif
                </p>

                @if($terminal->subAccount)
                    <form method="POST" action="{{ route('terminals.sub-accounts.detach', $terminal) }}"
                          onsubmit="return confirm('Detach this sub-account from the terminal? It keeps its parent and history.');">
                        @csrf
                        <button type="submit" class="btn btn-warning">Detach sub-account</button>
                    </form>
                @endif
            </div>
        </div>

        @unless($terminal->subAccount)
            @if(! $terminal->business_id)
                <div class="alert alert-warning">
                    Assign this terminal to a merchant / business first — a sub-account is a child of the business's savings account.
                </div>
            @elseif(! $parent)
                <div class="alert alert-warning">
                    This terminal's business has no savings account yet. Provision it from the Business &gt; Savings page.
                </div>
            @else
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">Create a new sub-account</h3>
                    </div>
                    <div class="box-body">
                        <form method="POST" action="{{ route('terminals.sub-accounts.store', $terminal) }}">
                            @csrf
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="account_name">Account name</label>
                                        <input type="text" class="form-control" id="account_name" name="account_name"
                                               value="{{ old('account_name', ($terminal->business->business_name ?? 'Merchant') . ' — ' . $terminal->serial_no) }}" required>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="label">Label (optional)</label>
                                        <input type="text" class="form-control" id="label" name="label" value="{{ old('label', $terminal->terminal_tag) }}">
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Create &amp; assign</button>
                        </form>
                    </div>
                </div>

                @if($available->isNotEmpty())
                    <div class="box box-default">
                        <div class="box-header with-border">
                            <h3 class="box-title">…or attach an existing unassigned sub-account</h3>
                        </div>
                        <div class="box-body">
                            <form method="POST" action="{{ route('terminals.sub-accounts.attach', $terminal) }}">
                                @csrf
                                <div class="form-group">
                                    <select class="form-control" name="sub_account_id" required>
                                        <option value="">Select a sub-account</option>
                                        @foreach($available as $sa)
                                            <option value="{{ $sa->id }}">{{ $sa->account_number }} — {{ $sa->account_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-default">Attach to this terminal</button>
                            </form>
                        </div>
                    </div>
                @endif
            @endif
        @endunless
    </section>
</div>
@endsection

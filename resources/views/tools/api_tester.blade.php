@extends('layouts.admin')

@section('page-title')
{{ __('API Payload Tester') }}
@endsection

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>API Payload Tester</h1>
    </section>

    <section class="content">
        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title">Send a test request</h3>
            </div>
            <div class="box-body">
                <div class="alert alert-warning">
                    This sends a real HTTP request from this server to whatever URL you enter, with whatever bearer
                    token you paste in. Only point it at endpoints/environments you're authorized to test against —
                    a request against a <strong>live</strong> URL has real effects (e.g. a real POS invoice
                    reservation, a real transfer).
                </div>

                @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Validation errors:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @php
                    $inUrl = old('url', $formInput['url'] ?? '');
                    $inMethod = old('method', $formInput['method'] ?? 'POST');
                    $inToken = old('bearer_token', $formInput['bearer_token'] ?? '');
                    $inPayload = old('payload', $formInput['payload'] ?? "{\n    \"InvoiceID\": \"TEST-INV-0001\",\n    \"TerminalSerialNo\": \"P332600097974\",\n    \"Amount\": 1.00\n}");
                    $inEncrypt = old('encrypt', $formInput['encrypt'] ?? true);
                @endphp

                <form method="post" action="{{ route('admin.tools.api-tester') }}">
                    @csrf
                    <div class="row">
                        <div class="col-sm-9 form-group">
                            <label>URL</label>
                            <input type="text" name="url" class="form-control" required
                                   placeholder="https://your-rexmobileapp-host/api/pos/invoice/push"
                                   value="{{ $inUrl }}">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label>Method</label>
                            <select name="method" class="form-control">
                                @foreach (['POST', 'GET', 'PUT', 'PATCH', 'DELETE'] as $m)
                                <option value="{{ $m }}" @selected($inMethod === $m)>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Bearer token</label>
                        <input type="text" name="bearer_token" class="form-control"
                               placeholder="Borrower/staff JWT — sent as Authorization: Bearer ..."
                               value="{{ $inToken }}">
                    </div>

                    <div class="form-group">
                        <label>Payload (plain JSON — encrypted below before sending, if checked)</label>
                        <textarea name="payload" rows="8" class="form-control" style="font-family: monospace;">{{ $inPayload }}</textarea>
                    </div>

                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="encrypt" value="1" @checked($inEncrypt)>
                            Encrypt payload (AES-256-GCM envelope, matching rexmobileapp's
                            DecryptRequestPayload/EncryptResponsePayload middleware). Leave unchecked for endpoints
                            that are excepted from encryption (e.g. <code>baas/api/v1/*</code>, webhook endpoints).
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary">Send request</button>
                </form>
            </div>
        </div>

        @if ($result)
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">
                    Result
                    @if (isset($result['status']))
                    &mdash; HTTP {{ $result['status'] }}
                    @endif
                </h3>
            </div>
            <div class="box-body">
                @if (!empty($result['error']))
                <div class="alert alert-danger">{{ $result['error'] }}</div>
                @endif

                @if (!empty($result['sent_body']))
                <label>Body actually sent over the wire</label>
                <pre>{{ $result['sent_body'] }}</pre>
                @endif

                @if (isset($result['raw_body']))
                <label>Raw response body</label>
                <pre>{{ $result['raw_body'] }}</pre>
                @endif

                @if (!empty($result['decrypted_body']))
                <label>Decrypted response body</label>
                <pre>{{ $result['decrypted_body'] }}</pre>
                @endif
            </div>
        </div>
        @endif
    </section>
</div>
@endsection

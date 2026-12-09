@extends('layouts.admin')

@section('page-title')
{{ __('Assign Terminal') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Assign Terminal</h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <form method="POST" action="/terminals/assign">
                @csrf
                <div class="box-body">
                    @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul style="margin-bottom: 0;">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                    <div class="form-group">
                        <label for="terminal_id">Terminal</label>
                        <select name="terminal_id" id="terminal_id" class="form-control select-2" style="width: 100%;" required>
                            <option value="">-- Select Terminal --</option>
                            @foreach($terminals as $terminal)
                            <option value="{{ $terminal->id }}" {{ (string) old('terminal_id') === (string) $terminal->id ? 'selected' : '' }}>
                                {{ $terminal->serial_no }}{{ $terminal->terminal_id ? ' - ' . $terminal->terminal_id : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="business_id">Business</label>
                        <select name="business_id" id="business_id" class="form-control select-2" style="width: 100%;" required>
                            <option value="">-- Select Business --</option>
                            @foreach($businesses as $business)
                            <option value="{{ $business->id }}" {{ (string) old('business_id') === (string) $business->id ? 'selected' : '' }}>
                                {{ $business->business_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="{{ \App\Services\CautionFeeGate::CONFIRM_FIELD }}" value="1" {{ old(\App\Services\CautionFeeGate::CONFIRM_FIELD) ? 'checked' : '' }}>
                            Confirm caution fee
                        </label>
                        <p class="help-block">If this merchant's caution fee is still outstanding and funded, it is debited from their account (or, for a lock-mode fee, locked in it) when the terminal is assigned.</p>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-primary">Assign</button>
                    <a href="/terminals" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@push('script')
@endpush
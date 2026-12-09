@extends('layouts.admin')

@section('page-title')
{{ __('NGX GL Configuration') }}
@endsection

@section('content')
<div class="content-wrapper">

    <section class="content-header">
        <h1>NGX Offer Subscription - GL Configuration</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
            <div class="alert alert-danger">
                <ul style="margin-bottom:0;">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form action="{{ route('ngx.gl_mapping.update') }}" class="form-horizontal" method="post">
                @csrf

                <div class="box-body">
                    <div class="form-group">
                        <label for="control_gl" class="col-sm-3 control-label">Control GL</label>
                        <div class="col-sm-8">
                            <select name="control_gl" id="control_gl" class="form-control select2-gl" required>
                                <option value="">Select GL Account</option>
                                @foreach($chartOfAccounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ old('control_gl', $mapping->control_gl ?? '') == $account->id ? 'selected' : '' }}>
                                    {{ $account->code }} ({{ $account->name }})
                                </option>
                                @endforeach
                            </select>
                            <p class="help-block">NGX control GL — credited on every NGX offer subscription. Wallet payments debit the customer's savings account against it.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="rexpay_control_gl" class="col-sm-3 control-label">RexPay Control GL</label>
                        <div class="col-sm-8">
                            <select name="rexpay_control_gl" id="rexpay_control_gl" class="form-control select2-gl">
                                <option value="">Select GL Account</option>
                                @foreach($chartOfAccounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ old('rexpay_control_gl', $mapping->rexpay_control_gl ?? '') == $account->id ? 'selected' : '' }}>
                                    {{ $account->code }} ({{ $account->name }})
                                </option>
                                @endforeach
                            </select>
                            <p class="help-block">Debited when a borrower pays for an NGX offer subscription by card (RexPay), against the NGX control GL above.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="paystack_control_gl" class="col-sm-3 control-label">Paystack Control GL</label>
                        <div class="col-sm-8">
                            <select name="paystack_control_gl" id="paystack_control_gl" class="form-control select2-gl">
                                <option value="">Select GL Account</option>
                                @foreach($chartOfAccounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ old('paystack_control_gl', $mapping->paystack_control_gl ?? '') == $account->id ? 'selected' : '' }}>
                                    {{ $account->code }} ({{ $account->name }})
                                </option>
                                @endforeach
                            </select>
                            <p class="help-block">Debited when a borrower pays for an NGX offer subscription by card (Paystack), against the NGX control GL above.</p>
                        </div>
                    </div>
                </div>

                <div class="box-footer">
                    <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                    <button type="submit" class="btn btn-info pull-right">Submit</button>
                </div><!-- /.box-footer -->
            </form>
        </div>
        <script>
            $("#pre_loader").hide();
        </script>
    </section>
</div>
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2-gl').select2({
            placeholder: 'Select GL Account',
            allowClear: true,
            width: '100%',
            minimumResultsForSearch: 0,
            matcher: function(params, data) {
                if ($.trim(params.term) === '') {
                    return data;
                }
                if (data.text.toLowerCase().includes(params.term.toLowerCase())) {
                    return data;
                }
                return null;
            }
        });
    });
</script>
@endpush

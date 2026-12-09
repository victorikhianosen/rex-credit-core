@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection

@section('content')

<div class="content-wrapper">
  @include('partials.search_bar')
  <section class="content-header">
    <h1>{{ $type ? 'Edit' : 'Add' }} Asset Management Type</h1>
  </section>

  <section class="content"><small><a href="/admin/view_asset_management_types">Back to Asset Management Types</a></small>
    <div class="box box-info">
      <div class="box-body">
        <form action="/admin/add_asset_management_type/{{ $type ? Crypt::encrypt($type->id) : '' }}" class="form-horizontal" method="post">
          @csrf
          <div class="form-group">
            <label for="inputName" class="col-sm-3 control-label">Name</label>
            <div class="col-sm-9">
              <input type="text" name="name" class="form-control" id="inputName" placeholder="Enter asset type name" value="{{ $type->name ?? old('name') }}" required>
            </div>
          </div>
          <div class="form-group">
            <label for="inputCategory" class="col-sm-3 control-label">Category</label>
            <div class="col-sm-9">
              <select class="form-control" name="category" id="inputCategory" required>
                <option value="">-- Select Category --</option>
                <option value="Tangible" {{ ($type->category ?? old('category')) == 'Tangible' ? 'selected' : '' }}>Tangible</option>
                <option value="Intangible" {{ ($type->category ?? old('category')) == 'Intangible' ? 'selected' : '' }}>Intangible</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label for="inputDepreciationFrequency" class="col-sm-3 control-label">Depreciation Frequency</label>
            <div class="col-sm-9">
              @php $freq = old('depreciation_frequency', $type->depreciation_frequency ?? 'monthly'); @endphp
              <select class="form-control" name="depreciation_frequency" id="inputDepreciationFrequency">
                <option value="monthly"  {{ $freq === 'monthly'  ? 'selected' : '' }}>Monthly</option>
                <option value="daily"    {{ $freq === 'daily'    ? 'selected' : '' }}>Daily</option>
                <option value="yearly"   {{ $freq === 'yearly'   ? 'selected' : '' }}>Yearly</option>
              </select>
            </div>
          </div>

          @php
            $glConfig = old('gl_configuration', ($type && $type->gl_configuration) ? $type->gl_configuration : []);
          @endphp

          @foreach([
            'asset_gl' => 'Select Asset GL',
            'depreciation_expense_gl' => 'Select Depreciation Expense GL',
            'accumulated_depreciation_gl' => 'Select Accumulated Depreciation GL',
            'loss_on_fixed_asset_disposal_gl' => 'Select Loss on Fixed Asset Disposal GL',
            'gain_on_fixed_asset_disposal_gl' => 'Select Gain on Fixed Asset Disposal GL',
            'bank_gl' => 'Select the Source of Funds: Cash/Bank',
          ] as $field => $label)
          <div class="form-group">
            <label class="col-sm-3 control-label">{{ $label }}</label>
            <div class="col-sm-5">
              <select class="form-control select-2" name="gl_configuration[{{ $field }}]">
                <option value="">-- Select Chart of Account --</option>
                @foreach($fixedAssetCoAs as $coa)
                  <option value="{{ $coa->id }}" {{ (isset($glConfig[$field]) && $glConfig[$field] == $coa->id) ? 'selected' : '' }}>
                    {{ $coa->code }} - {{ $coa->name }}
                  </option>
                @endforeach
              </select>
            </div>
          </div>
          @endforeach

          <div class="box-footer">
            <a href="/admin/view_asset_management_types" class="btn btn-default">Back</a>
            <button type="submit" class="btn btn-info pull-right">{{ $type ? 'Update' : 'Submit' }}</button>
          </div>
        </form>
      </div>
    </div>
    <script>
      $("#pre_loader").hide();
    </script>
  </section>
</div>

@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
@endpush

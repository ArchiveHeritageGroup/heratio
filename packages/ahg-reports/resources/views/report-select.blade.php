@extends('theme::layouts.1col')
@section('title', 'Select Report Type')
@section('body-class', 'admin reports')

@section('content')
<div class="row">
  <div class="col-md-3">@include('ahg-reports::_menu')</div>
  <div class="col-md-9">
    <h1><i class="fas fa-clipboard-list me-2"></i>{{ __('Select Report Type') }}</h1>

    <div class="card mb-3">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">{{ __('Report Type') }}</div>
      <div class="card-body">
        <form method="get" action="{{ route('reports.select') }}">
          <div class="mb-3">
            <label class="form-label" for="rep-objectType">{{ __('Type') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select id="rep-objectType" name="objectType" class="form-select">
              @include('ahg-core::components.dropdown-options', ['options' => $typeOptions ?? [], 'selected' => is_string(request('objectType')) ? request('objectType') : null])
            </select>
          </div>
          <button type="submit" class="btn atom-btn-outline-success"><i class="fas fa-check me-1"></i>{{ __('Select') }}</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
@extends('theme::layouts.1col')
@section('title', __('Create report'))
@section('body-class', 'admin reports')

@section('content')
<div class="row">
  <div class="col-md-3">@include('ahg-reports::_menu')</div>
  <div class="col-md-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1><i class="fas fa-plus me-2"></i>{{ __('Create report') }}</h1>
      <a href="{{ route('reports.builder.index') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}</a>
    </div>
    <p class="text-muted">{{ __('Choose what to list, the columns to show, any filters and the order. Save the report, then view it or download it as CSV, Excel or PDF.') }}</p>

    <form method="post" action="{{ route('reports.builder.store') }}">
      @csrf
      @include('ahg-reports::report-builder._form')
      <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn atom-btn-white"><i class="fas fa-save me-1"></i>{{ __('Save report') }}</button>
        <a href="{{ route('reports.builder.index') }}" class="btn atom-btn-white">{{ __('Cancel') }}</a>
      </div>
    </form>
  </div>
</div>
@endsection

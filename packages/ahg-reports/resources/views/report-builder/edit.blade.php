@extends('theme::layouts.1col')
@section('title', __('Edit report'))
@section('body-class', 'admin reports')

@section('content')
<div class="row">
  <div class="col-md-3">@include('ahg-reports::_menu')</div>
  <div class="col-md-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1><i class="fas fa-pencil-alt me-2"></i>{{ __('Edit report') }}</h1>
      <a href="{{ route('reports.builder.view', $report->id) }}" class="btn btn-sm atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to report') }}</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="post" action="{{ route('reports.builder.update', $report->id) }}">
      @csrf
      @method('PUT')
      @include('ahg-reports::report-builder._form')
      <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn atom-btn-white"><i class="fas fa-save me-1"></i>{{ __('Save report') }}</button>
        <a href="{{ route('reports.builder.view', $report->id) }}" class="btn atom-btn-white">{{ __('Cancel') }}</a>
      </div>
    </form>
  </div>
</div>
@endsection

@extends('theme::layouts.1col')

@section('title', __('Export Rights Data'))
@section('body-class', 'extended-rights export')

@section('title-block')
  <h1 class="mb-0"><i class="fas fa-download me-2"></i>{{ __('Export Rights Data') }}</h1>
@endsection

@section('content')
<div class="row">
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
        <h5 class="mb-0">{{ __('Export Single Object') }}</h5>
      </div>
      <div class="card-body">
        <form method="get" action="{{ route('extended-rights.export') }}">
          <div class="mb-3">
            <label for="single_id" class="form-label">{{ __('Search and select object') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select name="id" id="single_id" class="form-select" required>
              <option value="">{{ __('-- Select an object --') }}</option>
              @foreach($topLevelRecords ?? [] as $record)
                <option value="{{ $record->id }}">{{ $record->title ?? __('Untitled') }}@if(!empty($record->identifier)) [{{ $record->identifier }}]@endif</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">{{ __('Format') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="format" id="format_csv" value="csv" checked>
              <label class="form-check-label" for="format_csv">CSV <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="format" id="format_jsonld" value="json-ld">
              <label class="form-check-label" for="format_jsonld">JSON-LD <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            </div>
          </div>
          <button type="submit" class="btn atom-btn-white"><i class="fas fa-download me-1"></i>{{ __('Export') }}</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
        <h5 class="mb-0">{{ __('Bulk Export') }}</h5>
      </div>
      <div class="card-body">
        <form method="get" action="{{ route('extended-rights.export') }}">
          <input type="hidden" name="format" value="csv">
          <div class="mb-3">
            <label for="bulk_select" class="form-label">{{ __('Search and select multiple objects') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select name="ids[]" id="bulk_select" multiple class="form-select">
              @foreach($topLevelRecords ?? [] as $record)
                <option value="{{ $record->id }}">{{ $record->title ?? __('Untitled') }}@if(!empty($record->identifier)) [{{ $record->identifier }}]@endif</option>
              @endforeach
            </select>
            <small class="text-muted">{{ __('Leave empty to export all objects with rights.') }}</small>
          </div>
          <button type="submit" class="btn atom-btn-white"><i class="fas fa-download me-1"></i>{{ __('Export as CSV') }}</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
    <h5 class="mb-0">{{ __('Export Statistics') }}</h5>
  </div>
  <div class="card-body">
    <p>{{ __('Total objects with extended rights:') }} <strong>{{ number_format($stats['objects_with_rights']) }}</strong></p>
    <p class="mb-0">{{ __('Active Embargoes') }}: <strong>{{ number_format($stats['active_embargoes']) }}</strong></p>
  </div>
</div>

<div class="mt-3">
  <a href="{{ route('extended-rights.dashboard') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to Dashboard') }}</a>
</div>
@endsection

@push('css')
<link href="/vendor/tom-select/2.2.2/tom-select.bootstrap5.min.css" rel="stylesheet">
@endpush
@push('js')
<script src="/vendor/tom-select/2.2.2/tom-select.complete.min.js"></script>
<script>['#single_id', '#bulk_select'].forEach(function (id) { new TomSelect(id, {maxOptions: 200, plugins: document.querySelector(id).multiple ? ['remove_button'] : []}); });</script>
@endpush

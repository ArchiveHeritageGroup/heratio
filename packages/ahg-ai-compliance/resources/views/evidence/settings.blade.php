@extends('theme::layouts.1col')

@section('title', __('AI evidence settings'))
@section('body-class', 'admin ai-compliance ai-evidence')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1>{{ __('AI evidence settings') }}</h1>
    <p class="text-muted mb-0">{{ __('What visitors see of the record AI history and evidence bundles. Staff always see both.') }}</p>
  </div>
  <a href="{{ route('ai-evidence.about') }}" class="btn atom-btn-white">{{ __('Public explainer page') }}</a>
</div>

@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
  <div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

<form method="POST" action="{{ route('ai-evidence.settings.save') }}" class="card">
  @csrf
  <div class="card-body">
    @foreach([
      'ai_evidence_panel_public' => __('Show the AI history panel to visitors on published records'),
      'ai_evidence_bundle_public' => __('Let visitors download the evidence bundle of a published record'),
      'ai_evidence_public_reviewer_names' => __('Show reviewer names to visitors (panel and visitor bundles)'),
    ] as $key => $label)
      <div class="form-check mb-2">
        <input type="hidden" name="{{ $key }}" value="0">
        <input class="form-check-input" type="checkbox" name="{{ $key }}" id="{{ $key }}" value="1" @checked($values[$key] ?? false)>
        <label class="form-check-label" for="{{ $key }}">{{ $label }}</label>
      </div>
    @endforeach
    <p class="form-text mb-0">{{ __('All are off on a new install. Records that are not published, or are withheld, never show either to visitors.') }}</p>
  </div>
  <div class="card-footer">
    <button type="submit" class="btn atom-btn-white">{{ __('Save') }}</button>
  </div>
</form>
@endsection

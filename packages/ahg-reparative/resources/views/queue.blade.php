{{-- Reparative review queue (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Reparative review queue'))

@section('content')
@php
  $blur = \AhgCore\Services\AhgSettingsService::getBool('reparative_blur_severe', true);
  $blurSeverities = \AhgReparative\Services\ReviewService::blurSeverities();
@endphp
@include('reparative::_blur')
<h1>{{ __('Review queue') }}</h1>
@include('reparative::_nav', ['here' => __('Review queue')])

<form method="get" class="row g-2 align-items-end mb-3">
  <div class="col-md-2"><label class="form-label" for="f-status">{{ __('Status') }}</label>
    <select class="form-select form-select-sm" id="f-status" name="status">@foreach($statuses as $c => $l)<option value="{{ $c }}" @selected($filters['status'] === $c)>{{ __($l) }}</option>@endforeach</select></div>
  <div class="col-md-2"><label class="form-label" for="f-sev">{{ __('Severity') }}</label>
    <select class="form-select form-select-sm" id="f-sev" name="severity"><option value="">{{ __('Any') }}</option>@foreach($severities as $c => $l)<option value="{{ $c }}" @selected(($filters['severity'] ?? '') === $c)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-3"><label class="form-label" for="f-cat">{{ __('Category') }}</label>
    <select class="form-select form-select-sm" id="f-cat" name="category"><option value="">{{ __('Any') }}</option>@foreach($categories as $c => $l)<option value="{{ $c }}" @selected(($filters['category'] ?? '') === $c)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-2"><label class="form-label" for="f-type">{{ __('Kind of record') }}</label>
    <select class="form-select form-select-sm" id="f-type" name="entity_type"><option value="">{{ __('Any') }}</option>@foreach($types as $c => $l)<option value="{{ $c }}" @selected(($filters['entity_type'] ?? '') === $c)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-1"><label class="form-label" for="f-coll">{{ __('Collection id') }}</label>
    <input class="form-control form-control-sm" id="f-coll" name="collection_id" value="{{ $filters['collection_id'] ?? '' }}" inputmode="numeric"></div>
  <div class="col-md-2"><button class="btn atom-btn-white btn-sm w-100" type="submit">{{ __('Filter') }}</button></div>
</form>

<p class="small text-muted">{{ $matches->total() }} {{ __('matches') }}</p>
<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Record') }}</th><th scope="col">{{ __('Field') }}</th><th scope="col">{{ __('Words found') }}</th><th scope="col">{{ __('Category') }}</th><th scope="col">{{ __('Severity') }}</th><th scope="col"></th></tr></thead>
  <tbody>
    @forelse($matches as $m)
      <tr>
        <td><span class="small text-muted">{{ $types[$m->entity_type] ?? $m->entity_type }}</span><br>{{ $m->record['title'] }}</td>
        <td>{{ \AhgReparative\Services\FieldCatalogue::fieldLabel($m->entity_type, $m->field_name) }}@if($m->culture) <span class="badge bg-light text-dark">{{ $m->culture }}</span>@endif</td>
        <td>@include('reparative::_term', ['text' => $m->matched_text, 'severity' => $m->severity])</td>
        <td>{{ $categories[$m->category] ?? $m->category }}</td>
        <td>{{ $severities[$m->severity] ?? $m->severity }}</td>
        <td><a class="btn btn-sm atom-btn-white" href="{{ route('reparative.match', $m->id) }}">{{ __('Review') }}</a></td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-muted">{{ __('Nothing to review here.') }}</td></tr>
    @endforelse
  </tbody>
</table>
{{ $matches->links() }}
@endsection

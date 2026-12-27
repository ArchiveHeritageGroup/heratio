{{-- Reparative review reports (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Reparative review reports'))

@section('content')
@php
  $statusLabels = \AhgReparative\Controllers\ReviewController::STATUSES;
  $grid = [];
  foreach ($rows as $r) { $grid[$r->category][$r->severity] = ($grid[$r->category][$r->severity] ?? 0) + $r->n; }
  $open = [];
  foreach ($rows->where('status', 'open') as $r) { $open[$r->category] = ($open[$r->category] ?? 0) + $r->n; }
@endphp
<h1>{{ __('Reports') }}</h1>
@include('reparative::_nav', ['here' => __('Reports')])

<h2 class="h5">{{ __('Matches by category and severity') }}</h2>
<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Category') }}</th>@foreach($severities as $l)<th scope="col">{{ $l }}</th>@endforeach<th scope="col">{{ __('Still open') }}</th></tr></thead>
  <tbody>
    @forelse($grid as $cat => $bySev)
      <tr><td>{{ $categories[$cat] ?? $cat }}</td>@foreach($severities as $code => $l)<td>{{ $bySev[$code] ?? 0 }}</td>@endforeach<td>{{ $open[$cat] ?? 0 }}</td></tr>
    @empty
      <tr><td colspan="{{ count($severities) + 2 }}" class="text-muted">{{ __('No matches yet. Run a scan first.') }}</td></tr>
    @endforelse
  </tbody>
</table>

<h2 class="h5">{{ __('Progress by collection') }}</h2>
<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Collection') }}</th><th scope="col">{{ __('Matches') }}</th><th scope="col">{{ __('Decided') }}</th><th scope="col">{{ __('Deferred') }}</th><th scope="col">{{ __('Open') }}</th><th scope="col">{{ __('Done') }}</th></tr></thead>
  <tbody>
    @forelse($progress as $p)
      <tr><td>@if($p->collection_id)<a href="{{ route('reparative.queue', ['collection_id' => $p->collection_id]) }}">{{ $p->title ?: '#'.$p->collection_id }}</a>@else{{ __('Authority records and terms') }}@endif</td>
        <td>{{ $p->total }}</td><td>{{ (int) $p->decided_count }}</td><td>{{ (int) $p->deferred_count }}</td><td>{{ (int) $p->open_count }}</td>
        <td>{{ $p->total ? round(100 * $p->decided_count / $p->total) : 0 }}%</td></tr>
    @empty
      <tr><td colspan="6" class="text-muted">{{ __('No matches yet.') }}</td></tr>
    @endforelse
  </tbody>
</table>

<h2 class="h5">{{ __('Decisions by outcome') }}</h2>
<table class="table table-sm table-bordered align-middle w-auto">
  <thead><tr><th scope="col">{{ __('Outcome') }}</th><th scope="col">{{ __('Decisions') }}</th></tr></thead>
  <tbody>
    @forelse($outcomes as $o)<tr><td>{{ $outcomeLabels[$o->outcome] ?? $o->outcome }}</td><td>{{ $o->n }}</td></tr>
    @empty<tr><td colspan="2" class="text-muted">{{ __('No decisions yet.') }}</td></tr>@endforelse
  </tbody>
</table>

<h2 class="h5">{{ __('Audit report for the collections committee') }}</h2>
<form method="get" class="row g-2 align-items-end mb-2">
  <div class="col-auto"><label class="form-label" for="from">{{ __('From') }}</label><input type="date" class="form-control form-control-sm" id="from" name="from" value="{{ $range['from'] ?? '' }}"></div>
  <div class="col-auto"><label class="form-label" for="to">{{ __('To') }}</label><input type="date" class="form-control form-control-sm" id="to" name="to" value="{{ $range['to'] ?? '' }}"></div>
  <div class="col-auto"><button class="btn btn-sm atom-btn-white" type="submit">{{ __('Show') }}</button></div>
  <div class="col-auto"><a class="btn btn-sm atom-btn-white" href="{{ route('reparative.reports.audit', array_filter($range)) }}">{{ __('Download CSV') }}</a></div>
</form>
<table class="table table-sm table-bordered align-middle small">
  <thead><tr><th scope="col">{{ __('Decided') }}</th><th scope="col">{{ __('Record') }}</th><th scope="col">{{ __('Field') }}</th><th scope="col">{{ __('Words') }}</th><th scope="col">{{ __('Outcome') }}</th><th scope="col">{{ __('Reason') }}</th><th scope="col">{{ __('Guideline') }}</th><th scope="col">{{ __('Reviewer') }}</th></tr></thead>
  <tbody>
    @forelse($audit as $d)
      <tr><td>{{ substr((string) $d->decided_at, 0, 16) }}</td>
        <td><a href="{{ route('reparative.history', [$d->entity_type, $d->entity_id]) }}">{{ \AhgReparative\Services\FieldCatalogue::describe($d->entity_type, (int) $d->entity_id)['title'] }}</a></td>
        <td>{{ \AhgReparative\Services\FieldCatalogue::fieldLabel($d->entity_type, $d->field_name) }}</td><td>{{ $d->matched_text }}</td>
        <td>{{ $outcomeLabels[$d->outcome] ?? $d->outcome }}</td><td>{{ $d->reason }}</td><td>{{ $d->pack_code }} {{ $d->pack_version }} / {{ $d->rule_key }}</td><td>{{ $d->reviewer }}</td></tr>
    @empty
      <tr><td colspan="8" class="text-muted">{{ __('No decisions in this period.') }}</td></tr>
    @endforelse
  </tbody>
</table>
@endsection

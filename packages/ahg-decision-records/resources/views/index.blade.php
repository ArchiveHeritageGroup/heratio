{{--
  Decision records (heratio#1851): the records of decisions other systems
  make. Reports over captured decisions, overdue requests, decisions with no
  human step, and the requests list with review bundles.
--}}
@extends('theme::layouts.1col')
@section('title', __('Decision records'))

@section('content')
<h1>{{ __('Decision records') }}</h1>
@include('decision-records::_nav')

<p>{{ __('Records of decisions made by other systems, captured at the moment each request was received and each decision was made, classified, hash-chained and signed.') }}</p>

<form method="get" class="row g-2 align-items-end mb-4">
  <div class="col-md-3">
    <label class="form-label" for="f-system">{{ __('Decision system') }}</label>
    <select class="form-select" id="f-system" name="system_id">
      <option value="">{{ __('All systems') }}</option>
      @foreach ($systems as $s)<option value="{{ $s->id }}" @selected(($filters['system_id'] ?? null) == $s->id)>{{ $s->name }}</option>@endforeach
    </select>
  </div>
  <div class="col-md-2"><label class="form-label" for="f-from">{{ __('From') }}</label><input class="form-control" type="date" id="f-from" name="from" value="{{ $filters['from'] ?? '' }}"></div>
  <div class="col-md-2"><label class="form-label" for="f-to">{{ __('To') }}</label><input class="form-control" type="date" id="f-to" name="to" value="{{ $filters['to'] ?? '' }}"></div>
  <div class="col-md-2">
    <label class="form-label" for="f-outcome">{{ __('Outcome class') }}</label>
    <select class="form-select" id="f-outcome" name="outcome">
      <option value="">{{ __('Any') }}</option>
      @foreach ($classes as $code => $c)<option value="{{ $code }}" @selected(($filters['outcome'] ?? null) === $code)>{{ $c['label'] }}</option>@endforeach
    </select>
  </div>
  <div class="col-md-2"><label class="form-label" for="f-subject">{{ __('Person (subject reference)') }}</label><input class="form-control" id="f-subject" name="subject_ref" value="{{ $filters['subject_ref'] ?? '' }}"></div>
  <div class="col-md-1"><button class="btn btn-primary w-100" type="submit">{{ __('Filter') }}</button></div>
</form>

<div class="row g-3 mb-4">
  <div class="col-md-2"><div class="card"><div class="card-body"><div class="h4 mb-0">{{ $totals['requests'] }}</div><div class="small text-muted">{{ __('Requests') }}</div></div></div></div>
  <div class="col-md-2"><div class="card"><div class="card-body"><div class="h4 mb-0">{{ $totals['by_kind']['merits'] }}</div><div class="small text-muted">{{ __('Decided on the merits') }}</div></div></div></div>
  <div class="col-md-2"><div class="card"><div class="card-body"><div class="h4 mb-0">{{ $totals['by_kind']['failure'] }}</div><div class="small text-muted">{{ __('System failures') }}</div></div></div></div>
  <div class="col-md-2"><div class="card"><div class="card-body"><div class="h4 mb-0">{{ $totals['by_kind']['no_decision'] }}</div><div class="small text-muted">{{ __('Not decided') }}</div></div></div></div>
  <div class="col-md-2"><div class="card"><div class="card-body"><div class="h4 mb-0">{{ $totals['overdue'] }}</div><div class="small text-muted">{{ __('Overdue, no decision') }}</div></div></div></div>
  <div class="col-md-2"><div class="card"><div class="card-body"><div class="h4 mb-0">{{ $totals['no_human'] }}</div><div class="small text-muted">{{ __('No human step') }}</div></div></div></div>
</div>

<h2 class="h5">{{ __('Decisions by outcome class over time') }}</h2>
@if ($overTime === [])
  <p class="text-muted">{{ __('No decisions recorded yet.') }}</p>
@else
  <table class="table table-sm table-bordered">
    <thead><tr><th scope="col">{{ __('Month') }}</th>@foreach ($classes as $c)<th scope="col">{{ $c['label'] }}</th>@endforeach<th scope="col">{{ __('Failure rate') }}</th></tr></thead>
    <tbody>
      @foreach ($overTime as $month => $counts)
        <tr><td>{{ $month }}</td>@foreach ($classes as $code => $c)<td>{{ $counts[$code] ?? 0 }}</td>@endforeach<td>{{ $failureRates[$month]['rate'] ?? 0 }}%</td></tr>
      @endforeach
    </tbody>
  </table>
@endif

<div class="row">
  <div class="col-md-6">
    <h2 class="h5">{{ __('Requests not decided within the period allowed') }}</h2>
    @forelse ($overdue as $o)
      @if ($loop->first)<ul class="list-unstyled">@endif
      <li><a href="{{ route('decision-records.show', $o->id) }}">{{ $o->request_ref }}</a> - {{ $o->system_name }}, {{ __('due') }} {{ $o->due_at }} UTC</li>
      @if ($loop->last)</ul>@endif
    @empty
      <p class="text-muted">{{ __('None.') }}</p>
    @endforelse
  </div>
  <div class="col-md-6">
    <h2 class="h5">{{ __('Decisions with no human step') }}</h2>
    @forelse ($noHuman as $n)
      @if ($loop->first)<ul class="list-unstyled">@endif
      <li><a href="{{ route('decision-records.show', $n->request_id) }}">{{ $n->request_ref }}</a> - {{ $classes[$n->outcome_class]['label'] ?? $n->outcome_class }}, {{ $n->decided_at }} UTC</li>
      @if ($loop->last)</ul>@endif
    @empty
      <p class="text-muted">{{ __('None.') }}</p>
    @endforelse
  </div>
</div>

<h2 class="h5 mt-4">{{ __('Requests') }}</h2>
<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Request') }}</th><th scope="col">{{ __('Decision system') }}</th><th scope="col">{{ __('Person (subject reference)') }}</th><th scope="col">{{ __('Received') }}</th><th scope="col">{{ __('Outcome class') }}</th><th scope="col">{{ __('Human step') }}</th></tr></thead>
  <tbody>
    @forelse ($requests as $r)
      <tr>
        <td><a href="{{ route('decision-records.show', $r->id) }}">{{ $r->request_ref }}</a></td>
        <td>{{ $r->system_name }}</td>
        <td>{{ $r->subject_ref }}</td>
        <td>{{ $r->received_at }}</td>
        <td>{{ $r->outcome_class ? ($classes[$r->outcome_class]['label'] ?? $r->outcome_class) : __('No decision recorded') }}@if ($r->disposed_at) <span class="badge bg-secondary">{{ __('Disposed') }}</span>@endif</td>
        <td>{{ $r->outcome_class ? ($r->human_involved ? __('Yes') : __('No')) : '' }}</td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-muted">{{ __('No requests recorded yet.') }}</td></tr>
    @endforelse
  </tbody>
</table>
{{ $requests->links() }}

<h2 class="h5 mt-4">{{ __('Review bundle for one person') }}</h2>
<form method="get" action="{{ route('decision-records.bundle.subject') }}" class="row g-2 align-items-end">
  <div class="col-md-4"><label class="form-label" for="b-subject">{{ __('Person (subject reference)') }}</label><input class="form-control" id="b-subject" name="subject_ref" required maxlength="191"></div>
  <div class="col-md-3">
    <label class="form-label" for="b-system">{{ __('Decision system') }}</label>
    <select class="form-select" id="b-system" name="system_id"><option value="">{{ __('All systems') }}</option>@foreach ($systems as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
  </div>
  <div class="col-md-3"><button class="btn btn-outline-primary" type="submit">{{ __('Download review bundle') }}</button></div>
</form>
@endsection

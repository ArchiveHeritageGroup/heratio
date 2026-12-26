{{-- One request and its decision record (heratio#1851). --}}
@extends('theme::layouts.1col')
@section('title', __('Decision record').' '.$req->request_ref)

@section('content')
<h1>{{ __('Request') }} {{ $req->request_ref }}</h1>
@include('decision-records::_nav', ['here' => $req->request_ref])

<dl class="row">
  <dt class="col-sm-3">{{ __('Decision system') }}</dt><dd class="col-sm-9">{{ $system->name }} ({{ $system->code }}), {{ $system->operator_name }}</dd>
  <dt class="col-sm-3">{{ __('Person (subject reference)') }}</dt><dd class="col-sm-9">{{ $req->subject_ref }}</dd>
  <dt class="col-sm-3">{{ __('Request type') }}</dt><dd class="col-sm-9">{{ $req->request_type }}</dd>
  <dt class="col-sm-3">{{ __('Received') }}</dt><dd class="col-sm-9">{{ $req->received_at }} UTC</dd>
  <dt class="col-sm-3">{{ __('Decision due by') }}</dt><dd class="col-sm-9">{{ $req->due_at }} UTC</dd>
  @if ($req->accession_id)<dt class="col-sm-3">{{ __('Handed over') }}</dt><dd class="col-sm-9">{{ __('Accession') }} {{ $req->accession_id }}, {{ $req->handed_over_at }}</dd>@endif
  <dt class="col-sm-3">{{ __('Legal hold') }}</dt><dd class="col-sm-9">{{ $hold ?? __('None') }}</dd>
</dl>

<p>
  <a class="btn btn-primary" href="{{ route('decision-records.bundle', $req->id) }}">{{ __('Download review bundle') }}</a>
  @if ($record)<a class="btn btn-outline-secondary" href="{{ route('decision-records.linked-data', $record->id) }}">{{ __('RiC-O / PROV-O (JSON-LD)') }}</a>@endif
</p>

<h2 class="h5">{{ __('Decision') }}</h2>
@if (! $record)
  <p>{{ __('No decision is recorded for this request.') }}</p>
@elseif (! $content)
  <p>{{ __('This decision record was disposed of on :date. Its identity, its content hash and the signed disposal event are kept.', ['date' => $record->disposed_at]) }}</p>
  <p class="small">{{ __('Reason') }}: {{ $record->disposal_reason }}</p>
@else
  <dl class="row">
    <dt class="col-sm-3">{{ __('Outcome class') }}</dt><dd class="col-sm-9">{{ $classes->label($record->outcome_class) }} ({{ $content['outcome']['kind'] ?? '' }})@if (! empty($content['outcome']['summary'])) - {{ $content['outcome']['summary'] }}@endif</dd>
    <dt class="col-sm-3">{{ __('Decided') }}</dt><dd class="col-sm-9">{{ $content['decided_at'] ?? '' }}</dd>
    <dt class="col-sm-3">{{ __('Rule-set version') }}</dt><dd class="col-sm-9">{{ $content['versions']['ruleset'] ?? '' }}</dd>
    <dt class="col-sm-3">{{ __('Model version') }}</dt><dd class="col-sm-9">{{ $content['versions']['model'] ?? __('None') }}</dd>
    <dt class="col-sm-3">{{ __('Configuration version') }}</dt><dd class="col-sm-9">{{ $content['versions']['configuration'] ?? __('None') }}</dd>
    <dt class="col-sm-3">{{ __('Authority') }}</dt><dd class="col-sm-9">{{ $content['authority'] ?? '' }}</dd>
    <dt class="col-sm-3">{{ __('Human step') }}</dt>
    <dd class="col-sm-9">@if (! empty($content['human_step']['involved'])){{ $content['human_step']['role'] ?? '' }} - {{ $content['human_step']['action'] ?? '' }}@else{{ __('None') }}: {{ $content['human_step']['statement'] ?? '' }}@endif</dd>
    <dt class="col-sm-3">{{ __('Reasons sent') }}</dt><dd class="col-sm-9">{{ ! empty($content['reasons']['sent']) ? ($content['reasons']['text'] ?? '') : __('No reasons were sent.') }}</dd>
    <dt class="col-sm-3">{{ __('Retention until') }}</dt><dd class="col-sm-9">{{ $record->retention_until ?? __('Not set: the system has no disposal class') }}</dd>
  </dl>
  <details class="mb-3"><summary>{{ __('Inputs and processing trace') }}</summary>
    <pre class="small bg-light p-2">{{ json_encode(['inputs' => $content['inputs'] ?? [], 'trace' => $content['trace'] ?? []], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
  </details>
  <form method="post" action="{{ route('decision-records.dispose', $record->id) }}" class="row g-2 align-items-end mb-3">
    @csrf
    <div class="col-md-6"><label class="form-label" for="dispose-reason">{{ __('Disposal reason') }}</label><input class="form-control" id="dispose-reason" name="reason" required maxlength="5000"></div>
    <div class="col-md-3"><button class="btn btn-outline-danger" type="submit">{{ __('Dispose of this record') }}</button></div>
  </form>
@endif

<h2 class="h5">{{ __('Integrity receipts') }}</h2>
<table class="table table-sm table-bordered">
  <thead><tr><th scope="col">{{ __('Event') }}</th><th scope="col">{{ __('Chain position') }}</th><th scope="col">{{ __('Signed') }}</th><th scope="col">{{ __('Entry hash') }}</th><th scope="col">{{ __('Check') }}</th></tr></thead>
  <tbody>
    @foreach ($receipts as $r)
      <tr><td>{{ $r['row']->event }}</td><td>{{ $r['row']->seq }}</td><td>{{ $r['row']->ts }}</td><td><code class="small">{{ $r['row']->entry_hash }}</code></td><td>{{ $r['ok'] ? __('Verified') : __('FAILED') }}</td></tr>
    @endforeach
  </tbody>
</table>

<h2 class="h5">{{ __('Place a legal hold') }}</h2>
<form method="post" action="{{ route('decision-records.holds.place') }}" class="row g-2 align-items-end">
  @csrf
  <input type="hidden" name="request_id" value="{{ $req->id }}">
  <input type="hidden" name="subject_ref" value="{{ $req->subject_ref }}">
  <div class="col-md-3">
    <label class="form-label" for="hold-scope">{{ __('Hold') }}</label>
    <select class="form-select" id="hold-scope" name="scope"><option value="request">{{ __('This request') }}</option><option value="subject">{{ __('Every request of this person') }}</option></select>
  </div>
  <div class="col-md-6"><label class="form-label" for="hold-reason">{{ __('Reason') }}</label><input class="form-control" id="hold-reason" name="reason" required maxlength="5000"></div>
  <div class="col-md-3"><button class="btn btn-outline-warning" type="submit">{{ __('Place legal hold') }}</button></div>
</form>
@endsection

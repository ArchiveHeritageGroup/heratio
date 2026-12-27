{{-- Reparative description review: overview and scans (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Reparative description review'))

@section('content')
<h1>{{ __('Reparative description review') }}</h1>
@include('reparative::_nav', ['here' => __('Overview and scans')])

<p>{{ __('Find harmful or outdated wording in descriptions, authority records, terms and file captions, review each match, and keep the original text as evidence. The scan compares text with the active guideline packs; it uses no AI.') }}</p>

<div class="row g-3 mb-4">
  @foreach(\AhgReparative\Controllers\ReviewController::STATUSES as $code => $label)
    <div class="col-6 col-md-2">
      <a class="card text-decoration-none h-100" href="{{ route('reparative.queue', ['status' => $code]) }}">
        <div class="card-body"><div class="fs-3">{{ (int) ($counts[$code] ?? 0) }}</div><div class="small text-muted">{{ __($label) }}</div></div>
      </a>
    </div>
  @endforeach
</div>

<h2 class="h4">{{ __('Run a scan') }}</h2>
<form method="post" action="{{ route('reparative.scan') }}" class="row g-2 align-items-end mb-4">
  @csrf
  <div class="col-md-3">
    <label class="form-label" for="scope">{{ __('Scope') }}</label>
    <select class="form-select" id="scope" name="scope">
      <option value="collection" @selected(old('scope') === 'collection')>{{ __('One collection and everything under it') }}</option>
      <option value="record" @selected(old('scope') === 'record')>{{ __('One record') }}</option>
      <option value="changed" @selected(old('scope') === 'changed')>{{ __('Records changed since the last full scan') }}</option>
      <option value="all" @selected(old('scope') === 'all')>{{ __('Everything') }}</option>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label" for="entity_type">{{ __('Kind of record (one record only)') }}</label>
    <select class="form-select" id="entity_type" name="entity_type">
      @foreach($types as $code => $label)<option value="{{ $code }}" @selected(old('entity_type') === $code)>{{ $label }}</option>@endforeach
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label" for="target">{{ __('Slug or id (collection or record)') }}</label>
    <input class="form-control" id="target" name="target" value="{{ old('target') }}" maxlength="255">
  </div>
  <div class="col-md-2"><button type="submit" class="btn atom-btn-white w-100">{{ __('Scan') }}</button></div>
</form>
<p class="small text-muted">{{ __('A weekly scheduled job (ahg:reparative-scan --changed) scans records changed since the last full scan. Active packs:') }}
  @forelse($packs as $p){{ $p->name }} {{ $p->version }}@if(! $loop->last); @endif @empty {{ __('none') }} @endforelse.
  {{ $aiEnabled ? __('AI suggestions are switched on.') : __('AI suggestions are switched off.') }}</p>

<h2 class="h4">{{ __('Recent scans') }}</h2>
<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Started') }}</th><th scope="col">{{ __('Scope') }}</th><th scope="col">{{ __('Started by') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Records') }}</th><th scope="col">{{ __('Fields') }}</th><th scope="col">{{ __('Matches') }}</th></tr></thead>
  <tbody>
    @forelse($scans as $s)
      <tr><td>{{ $s->started_at }}</td><td>{{ $s->scope }}@if($s->scope_object_id) ({{ $s->scope_object_id }})@endif</td><td>{{ $s->triggered_by }}</td>
        <td>{{ $s->status }}@if($s->error)<div class="small text-danger">{{ $s->error }}</div>@endif</td><td>{{ $s->records_scanned }}</td><td>{{ $s->fields_scanned }}</td><td>{{ $s->matches_found }}</td></tr>
    @empty
      <tr><td colspan="7" class="text-muted">{{ __('No scans yet.') }}</td></tr>
    @endforelse
  </tbody>
</table>
@endsection

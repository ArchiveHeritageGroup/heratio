{{--
  Condition sync (ConAss) - dashboard: sources, counts, errors, profile links,
  the match queue, synced checks and final reports. Staff only.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@extends('theme::layouts.1col')

@section('title', __('Condition sync'))
@section('body-class', 'admin condition')

@section('content')
<div class="container-fluid py-4">
  <h1 class="h2 mb-1"><i class="fas fa-sync me-2"></i>{{ __('Condition sync') }}</h1>
  <p class="text-muted">{{ __('Condition assessments, photos, site surveys and final reports sent by ConAss. Staff only; none of this is shown on public pages.') }}</p>

  @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  <div class="row g-3 mb-4">
    @foreach (['check' => __('Assessments'), 'photo' => __('Photos'), 'item' => __('Linked items')] as $kind => $label)
      <div class="col-sm-4 col-lg-2"><div class="card"><div class="card-body">
        <div class="text-muted small">{{ $label }}</div><div class="h3 mb-0">{{ (int) ($counts[$kind] ?? 0) }}</div>
      </div></div></div>
    @endforeach
    <div class="col-sm-4 col-lg-2"><div class="card"><div class="card-body">
      <div class="text-muted small">{{ __('In the match queue') }}</div><div class="h3 mb-0">{{ $queue->count() }}</div>
    </div></div></div>
  </div>

  <h2 class="h4">{{ __('Sources') }}</h2>
  <table class="table table-sm table-bordered mb-4">
    <thead><tr><th>{{ __('API key') }}</th><th>{{ __('Last sync') }}</th><th>{{ __('Calls') }}</th><th>{{ __('Refused or failed') }}</th></tr></thead>
    <tbody>
      @forelse ($sources as $s)
        <tr><td>{{ $s->name ?? __('Key :id', ['id' => $s->api_key_id]) }}</td><td>{{ $s->last_at }}</td><td>{{ $s->calls }}</td><td>{{ $s->failures }}</td></tr>
      @empty
        <tr><td colspan="4" class="text-muted">{{ __('Nothing has been sent yet. Issue an API key with the condition-sync permission to the sending service.') }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2 class="h4">{{ __('Site profiles') }}</h2>
  <p class="small text-muted">{{ __('Link each ConAss site profile to its repository once. Until then its assessments wait in the match queue.') }}</p>
  <table class="table table-sm table-bordered mb-4">
    <thead><tr><th>{{ __('Profile') }}</th><th>{{ __('Location') }}</th><th>{{ __('ConAss id') }}</th><th>{{ __('Repository') }}</th></tr></thead>
    <tbody>
      @forelse ($profiles as $p)
        <tr>
          <td>{{ $p->name }}</td><td>{{ $p->location }}</td><td><code>{{ $p->external_id }}</code></td>
          <td>
            <form method="post" action="{{ route('condition.sync.profile', $p->id) }}" class="d-flex gap-2">
              @csrf
              <select name="repository_id" class="form-select form-select-sm" aria-label="{{ __('Repository') }}">
                <option value="">{{ __('Not linked') }}</option>
                @foreach ($repositories as $rid => $rname)
                  <option value="{{ $rid }}" @selected((int) $p->repository_id === (int) $rid)>{{ $rname }}</option>
                @endforeach
              </select>
              <button class="btn btn-sm btn-outline-primary">{{ __('Save') }}</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="text-muted">{{ __('No profiles yet.') }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <div class="d-flex justify-content-between align-items-center">
    <h2 class="h4">{{ __('Match queue') }}</h2>
    @if ($queue->isNotEmpty())
      <form method="post" action="{{ route('condition.sync.retry') }}">@csrf<button class="btn btn-sm btn-outline-secondary">{{ __('Try matching all again') }}</button></form>
    @endif
  </div>
  <p class="small text-muted">{{ __('Assessments Heratio could not match to a single record. Enter the record\'s slug, identifier or id; the link is remembered for later syncs, and the museum reference is saved on the record.') }}</p>
  <table class="table table-sm table-bordered mb-4">
    <thead><tr><th>{{ __('Title') }}</th><th>{{ __('Author') }}</th><th>{{ __('Museum reference') }}</th><th>{{ __('ISBN') }}</th><th>{{ __('Why') }}</th><th>{{ __('Link to record') }}</th></tr></thead>
    <tbody>
      @forelse ($queue as $q)
        @php($d = json_decode($q->payload, true) ?: [])
        <tr>
          <td>{{ $d['title'] ?? '' }}</td><td>{{ $d['author'] ?? '' }}</td><td>{{ $d['book_id'] ?? '' }}</td><td>{{ $d['isbn'] ?? '' }}</td><td>{{ $q->reason }}</td>
          <td>
            <form method="post" action="{{ route('condition.sync.resolve', $q->id) }}" class="d-flex gap-2">
              @csrf
              <input name="record" class="form-control form-control-sm" placeholder="{{ __('slug, identifier or id') }}" aria-label="{{ __('Record') }}" required>
              <button class="btn btn-sm btn-primary">{{ __('Link') }}</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-muted">{{ __('The queue is empty.') }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2 class="h4">{{ __('Synced assessments') }}</h2>
  <table class="table table-sm table-bordered mb-4">
    <thead><tr><th>{{ __('Record') }}</th><th>{{ __('Assessed') }}</th><th>{{ __('Condition') }}</th><th>{{ __('Assessor') }}</th><th></th></tr></thead>
    <tbody>
      @forelse ($checks as $c)
        <tr><td>{{ $c->title }}</td><td>{{ $c->check_date }}</td><td>{{ $c->overall_condition ?? '-' }}</td><td>{{ $c->checked_by }}</td>
          <td><a href="{{ route('condition.sync.check', $c->id) }}">{{ __('Open') }}</a></td></tr>
      @empty
        <tr><td colspan="5" class="text-muted">{{ __('None yet.') }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2 class="h4">{{ __('Final reports') }}</h2>
  <table class="table table-sm table-bordered mb-4">
    <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Title') }}</th><th>{{ __('Profile') }}</th><th>{{ __('Produced') }}</th><th>{{ __('Current') }}</th></tr></thead>
    <tbody>
      @forelse ($reports as $r)
        <tr><td>{{ $r->report_type }}</td><td><a href="{{ route('condition.sync.report', $r->id) }}">{{ $r->title ?: $r->original_filename }}</a></td>
          <td><code>{{ $r->profile_external_id }}</code></td><td>{{ $r->generated_at }}</td><td>{{ $r->is_current ? __('Yes') : __('Earlier') }}</td></tr>
      @empty
        <tr><td colspan="5" class="text-muted">{{ __('None yet.') }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2 class="h4">{{ __('Field dictionary versions') }}</h2>
  <table class="table table-sm table-bordered mb-4">
    <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Version') }}</th><th>{{ __('App version') }}</th><th>{{ __('Received') }}</th></tr></thead>
    <tbody>
      @forelse ($templates as $t)
        <tr><td>{{ $t->code }}</td><td>{{ $t->version }}</td><td>{{ $t->app_version }}</td><td>{{ $t->created_at }}</td></tr>
      @empty
        <tr><td colspan="4" class="text-muted">{{ __('ConAss has not published its fields yet.') }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2 class="h4">{{ __('Recent refusals and errors') }}</h2>
  <table class="table table-sm table-bordered">
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Endpoint') }}</th><th>{{ __('ConAss id') }}</th><th>{{ __('Result') }}</th><th>{{ __('Message') }}</th></tr></thead>
    <tbody>
      @forelse ($failures as $e)
        <tr><td>{{ $e->created_at }}</td><td>{{ $e->endpoint }}</td><td><code>{{ $e->external_id }}</code></td><td>{{ $e->result }}</td><td>{{ $e->message }}</td></tr>
      @empty
        <tr><td colspan="5" class="text-muted">{{ __('None.') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection

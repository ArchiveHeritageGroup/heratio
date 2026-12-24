@extends('theme::layouts.1col')
@section('title', __('Shared drives'))

@section('content')
<h1>{{ __('Shared drives') }}</h1>
@include('ahg-scan::admin.drive._nav')

<p class="text-muted">{{ __('Crawl a mounted shared drive into an inventory, report on it, decide what to keep and where it goes, then ingest the accepted files. A crawl reads the drive only; nothing is ingested until you accept files and start the ingest.') }}</p>

<div class="row">
  <div class="col-lg-6 mb-4">
    <div class="card h-100">
      <div class="card-header"><h2 class="h5 mb-0">{{ __('Start a crawl') }}</h2></div>
      <div class="card-body">
        @if(! $roots)
          <div class="alert alert-warning">{{ __('No allowed roots are set yet. Add at least one below before crawling.') }}</div>
        @endif
        <form method="post" action="{{ route('scan.drive.store') }}">
          @csrf
          <div class="mb-3">
            <label for="drive-path" class="form-label">{{ __('Folder to crawl') }}</label>
            <input id="drive-path" type="text" name="path" class="form-control" value="{{ old('path', $roots[0] ?? '') }}" required maxlength="1024">
            <div class="form-text">{{ __('The folder must be an allowed root or inside one. Symbolic links are never followed.') }}</div>
          </div>
          <div class="mb-3">
            <label for="drive-name" class="form-label">{{ __('Name') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input id="drive-name" type="text" name="name" class="form-control" value="{{ old('name') }}" maxlength="255">
          </div>
          <button class="btn btn-primary" @disabled(! $roots)><i class="fas fa-search me-1"></i>{{ __('Start crawl') }}</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-6 mb-4">
    <div class="card h-100">
      <div class="card-header"><h2 class="h5 mb-0">{{ __('Settings') }}</h2></div>
      <div class="card-body">
        <form method="post" action="{{ route('scan.drive.settings') }}">
          @csrf
          <div class="mb-3">
            <label for="drive-roots" class="form-label">{{ __('Allowed roots') }}</label>
            <textarea id="drive-roots" name="allowed_roots" class="form-control font-monospace" rows="3" maxlength="4000">{{ old('allowed_roots', $rootsSetting) }}</textarea>
            <div class="form-text">{{ __('One absolute folder per line, for example the mount point of a network share. Only these folders and their sub-folders can be crawled.') }}</div>
          </div>
          <div class="mb-3">
            <label for="drive-years" class="form-label">{{ __('Report files older than (years)') }}</label>
            <input id="drive-years" type="number" name="old_years" min="1" max="100" class="form-control" value="{{ old('old_years', $oldYears) }}" required>
          </div>
          <div class="form-check mb-3">
            <input type="hidden" name="virus_scan" value="0">
            <input id="drive-virus" type="checkbox" name="virus_scan" value="1" class="form-check-input" @checked($virusScan)>
            <label for="drive-virus" class="form-check-label">{{ __('Virus scan each file before ingest') }}</label>
          </div>
          <button class="btn btn-outline-primary">{{ __('Save settings') }}</button>
        </form>
      </div>
    </div>
  </div>
</div>

<h2 class="h4">{{ __('Crawls') }}</h2>
<div class="table-responsive">
<table class="table table-sm table-striped align-middle">
  <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Folder') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Files') }}</th><th>{{ __('Started') }}</th><th><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
  <tbody>
  @forelse($crawls as $c)
    <tr>
      <td><a href="{{ route('scan.drive.show', $c->id) }}">{{ $c->name }}</a></td>
      <td class="font-monospace small">{{ $c->root_path }}</td>
      <td>{{ $statusLabels[$c->status] ?? $c->status }}</td>
      <td class="text-end">{{ number_format($c->files_seen) }}</td>
      <td>{{ $c->started_at }}</td>
      <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('scan.drive.review', $c->id) }}">{{ __('Review') }}</a></td>
    </tr>
  @empty
    <tr><td colspan="6" class="text-muted">{{ __('No crawls yet.') }}</td></tr>
  @endforelse
  </tbody>
</table>
</div>
@endsection

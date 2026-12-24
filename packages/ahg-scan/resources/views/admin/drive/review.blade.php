@extends('theme::layouts.1col')
@section('title', __('Review: :name', ['name' => $crawl->name]))

@section('content')
<h1>{{ __('Review: :name', ['name' => $crawl->name]) }}</h1>
@include('ahg-scan::admin.drive._nav')

<p class="text-muted">{{ __('Accept or reject files and set where accepted files go, for a whole folder or by rule. Every decision is recorded with who made it. Files already ingested are not changed. Automated proposals are not switched on yet; destinations are set here by hand.') }}</p>

<div class="card mb-4">
  <div class="card-header"><h2 class="h5 mb-0">{{ __('Apply a decision') }}</h2></div>
  <div class="card-body">
    <form method="post" action="{{ route('scan.drive.decide', $crawl->id) }}" class="row g-3">
      @csrf
      <div class="col-md-3">
        <label for="rv-scope" class="form-label">{{ __('Applies to') }}</label>
        <select id="rv-scope" name="scope" class="form-select" required>
          @foreach(['folder' => __('A folder and its sub-folders'), 'prefix' => __('Paths starting with'), 'extension' => __('A file extension'), 'older_than' => __('Files older than (years)'), 'all' => __('All files')] as $k => $v)
            <option value="{{ $k }}" @selected(old('scope') === $k)>{{ $v }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-5">
        <label for="rv-value" class="form-label">{{ __('Folder, prefix, extension or years') }}</label>
        <input id="rv-value" type="text" name="scope_value" class="form-control" value="{{ old('scope_value') }}" maxlength="1024">
        <div class="form-text">{{ __('Paths are relative to the crawled folder. Leave empty for the top-level folder.') }}</div>
      </div>
      <div class="col-md-4">
        <label for="rv-decision" class="form-label">{{ __('Decision') }}</label>
        <select id="rv-decision" name="decision" class="form-select">
          <option value="">{{ __('Leave unchanged') }}</option>
          @foreach($decisions as $k => $v)<option value="{{ $k }}" @selected(old('decision') === $k)>{{ $v }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label for="rv-parent" class="form-label">{{ __('Parent record (slug)') }}</label>
        <input id="rv-parent" type="text" name="parent_slug" class="form-control" value="{{ old('parent_slug') }}" maxlength="255">
      </div>
      <div class="col-md-4">
        <label for="rv-repo" class="form-label">{{ __('Repository') }}</label>
        <select id="rv-repo" name="repository_id" class="form-select">
          <option value="">{{ __('Leave unchanged') }}</option>
          @foreach($repositories as $k => $v)<option value="{{ $k }}" @selected((string) old('repository_id') === (string) $k)>{{ $v }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label for="rv-level" class="form-label">{{ __('Level of description') }}</label>
        <select id="rv-level" name="level_id" class="form-select">
          <option value="">{{ __('Leave unchanged') }}</option>
          @foreach($levels as $k => $v)<option value="{{ $k }}" @selected((string) old('level_id') === (string) $k)>{{ $v }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label for="rv-sector" class="form-label">{{ __('Sector') }}</label>
        <select id="rv-sector" name="sector" class="form-select">
          <option value="">{{ __('Leave unchanged') }}</option>
          @foreach($sectors as $k => $v)<option value="{{ $k }}" @selected(old('sector') === $k)>{{ $v }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label for="rv-access" class="form-label">{{ __('Access') }}</label>
        <select id="rv-access" name="access" class="form-select">
          <option value="">{{ __('Leave unchanged') }}</option>
          @foreach($access as $k => $v)<option value="{{ $k }}" @selected(old('access') === $k)>{{ $v }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label for="rv-reason" class="form-label">{{ __('Reason') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input id="rv-reason" type="text" name="reason" class="form-control" value="{{ old('reason') }}" maxlength="255">
      </div>
      <div class="col-12"><button class="btn btn-primary">{{ __('Apply') }}</button>
        <a class="btn btn-outline-secondary ms-2" href="{{ route('scan.drive.show', $crawl->id) }}">{{ __('Back to report') }}</a></div>
    </form>
  </div>
</div>

<h2 class="h5">{{ __('Folders') }}</h2>
<div class="table-responsive">
<table class="table table-sm table-striped">
  <thead><tr><th>{{ __('Folder') }}</th><th class="text-end">{{ __('Files') }}</th><th class="text-end">{{ __('Accepted') }}</th><th class="text-end">{{ __('Rejected') }}</th><th class="text-end">{{ __('Ingested') }}</th></tr></thead>
  <tbody>
  @forelse($folders as $f)
    <tr><td class="font-monospace small">{{ $f->folder === '' ? '/' : $f->folder }}</td><td class="text-end">{{ number_format($f->files) }}</td>
      <td class="text-end">{{ number_format($f->accepted) }}</td><td class="text-end">{{ number_format($f->rejected) }}</td><td class="text-end">{{ number_format($f->ingested) }}</td></tr>
  @empty
    <tr><td colspan="5" class="text-muted">{{ __('The inventory is empty.') }}</td></tr>
  @endforelse
  </tbody>
</table>
</div>

<h2 class="h5">{{ __('Decision log') }}</h2>
<table class="table table-sm">
  <thead><tr><th>{{ __('When') }}</th><th>{{ __('Who') }}</th><th>{{ __('Applies to') }}</th><th>{{ __('Decision') }}</th><th class="text-end">{{ __('Files') }}</th></tr></thead>
  <tbody>
  @forelse($log as $l)
    <tr><td>{{ $l->created_at }}</td><td>{{ $l->username ?? '-' }}</td><td>{{ $l->scope }} <span class="font-monospace small">{{ $l->scope_value }}</span></td>
      <td>{{ $decisions[$l->decision] ?? __('Destination only') }}</td><td class="text-end">{{ number_format($l->items_affected) }}</td></tr>
  @empty
    <tr><td colspan="5" class="text-muted">{{ __('No decisions yet.') }}</td></tr>
  @endforelse
  </tbody>
</table>
@endsection

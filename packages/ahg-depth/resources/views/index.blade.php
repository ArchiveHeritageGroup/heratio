{{-- Depth pop-out: depth maps, review and batches (heratio#1857). --}}
@extends('theme::layouts.1col')
@section('title', __('Depth pop-out'))

@section('content')
<h1>{{ __('Depth pop-out') }}</h1>
@include('ahg-depth::_nav', ['here' => __('Depth maps')])

<div class="row g-3 mb-3">
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6">{{ __('Status') }}</h2>
      <ul class="small mb-0">
        <li>{{ __('Depth view on record pages') }}: <strong>{{ $enabled ? __('on') : __('off') }}</strong></li>
        <li>{{ __('Depth maps through AI') }}: <strong>{{ $aiEnabled ? __('on') : __('off') }}</strong></li>
        <li>{{ __('GPU hours (06:00-18:00 SAST)') }}: <strong>{{ $gpuHours ? __('now') : __('not now - queued work waits for the day') }}</strong></li>
        <li>{{ __('Gateway depth route') }}: <code>{{ $gatewayUrl ?: __('not configured') }}</code></li>
      </ul>
      <p class="small text-muted mt-2 mb-0">{{ __('Staff can always upload a depth map by hand on an image\'s page, so the Depth view works without AI.') }}</p>
      @foreach($lookups['status'] as $code => $label)
        <span class="badge bg-light text-dark border me-1 mt-2">{{ __($label) }}: {{ $counts[$code] ?? 0 }}</span>
      @endforeach
    </div></div>
  </div>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6">{{ __('Queue a batch') }}</h2>
      <form method="post" action="{{ route('depth.admin.batch') }}">
        @csrf
        <div class="mb-2">
          <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="mode" id="mode-collection" value="collection" @checked(old('mode', 'collection') === 'collection')><label class="form-check-label" for="mode-collection">{{ __('A collection and everything below it') }}</label></div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="mode" id="mode-records" value="records" @checked(old('mode') === 'records')><label class="form-check-label" for="mode-records">{{ __('A selection of records') }}</label></div>
        </div>
        <label class="form-label small" for="target">{{ __('Record ids or slugs (one collection, or several records separated by commas or new lines)') }}</label>
        <textarea class="form-control form-control-sm mb-2 @error('target') is-invalid @enderror" id="target" name="target" rows="2" required maxlength="20000">{{ old('target') }}</textarea>
        @error('target')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <button type="submit" class="btn btn-sm atom-btn-white" @disabled(! $aiEnabled)><i class="fas fa-layer-group me-1" aria-hidden="true"></i>{{ __('Queue for depth maps') }}</button>
        <div class="form-text">{{ __('Records that opted out of AI, restricted or redacted images, documents and text-heavy images are skipped and the reason is shown.') }}</div>
      </form>
    </div></div>
  </div>
</div>

<form method="get" class="row g-2 align-items-end mb-2">
  <div class="col-auto"><label class="form-label small" for="f-status">{{ __('Status') }}</label>
    <select class="form-select form-select-sm" id="f-status" name="status"><option value="">{{ __('All') }}</option>
      @foreach($lookups['status'] as $code => $label)<option value="{{ $code }}" @selected(($filters['status'] ?? '') === $code)>{{ __($label) }}</option>@endforeach
    </select></div>
  <div class="col-auto"><label class="form-label small" for="f-review">{{ __('Review') }}</label>
    <select class="form-select form-select-sm" id="f-review" name="review_status"><option value="">{{ __('All') }}</option>
      @foreach($lookups['review'] as $code => $label)<option value="{{ $code }}" @selected(($filters['review_status'] ?? '') === $code)>{{ __($label) }}</option>@endforeach
    </select></div>
  <div class="col-auto"><label class="form-label small" for="f-source">{{ __('Source') }}</label>
    <select class="form-select form-select-sm" id="f-source" name="source"><option value="">{{ __('All') }}</option>
      @foreach($lookups['source'] as $code => $label)<option value="{{ $code }}" @selected(($filters['source'] ?? '') === $code)>{{ __($label) }}</option>@endforeach
    </select></div>
  <div class="col-auto"><label class="form-label small" for="f-batch">{{ __('Batch') }}</label>
    <input class="form-control form-control-sm" id="f-batch" name="batch_ref" value="{{ $filters['batch_ref'] ?? '' }}" maxlength="64"></div>
  <div class="col-auto"><button type="submit" class="btn btn-sm atom-btn-white">{{ __('Filter') }}</button></div>
</form>

<div class="table-responsive">
<table class="table table-sm table-bordered align-middle">
  <caption class="visually-hidden">{{ __('Depth maps') }}</caption>
  <thead><tr>
    <th scope="col">{{ __('Record') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Review') }}</th>
    <th scope="col">{{ __('Source') }}</th><th scope="col">{{ __('Model, version, licence') }}</th><th scope="col">{{ __('Note') }}</th><th scope="col">{{ __('Updated') }}</th>
  </tr></thead>
  <tbody>
  @forelse($rows as $r)
    <tr>
      <td><a href="{{ route('depth.admin.show', ['id' => $r->digital_object_id]) }}">{{ $r->title ?: '#'.$r->object_id }}</a></td>
      <td>{{ __($lookups['status'][$r->status] ?? $r->status) }}</td>
      <td>{{ __($lookups['review'][$r->review_status] ?? $r->review_status) }}</td>
      <td>{{ $r->source ? __($lookups['source'][$r->source] ?? $r->source) : '' }}</td>
      <td class="small">{{ $r->model }} {{ $r->model_version }} {{ $r->model_licence ? '('.$r->model_licence.')' : '' }}</td>
      <td class="small">{{ $r->error }}</td>
      <td class="small text-nowrap">{{ $r->updated_at }}</td>
    </tr>
  @empty
    <tr><td colspan="7" class="text-muted">{{ __('No depth maps yet.') }}</td></tr>
  @endforelse
  </tbody>
</table>
</div>
{{ $rows->links() }}
@endsection

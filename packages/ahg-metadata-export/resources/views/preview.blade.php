@extends('theme::layouts.1col')

@section('title', __('Export Preview'))

@section('content')
@php
  $kindLabels = ['record' => __('archival description'), 'actor' => __('authority record'), 'repository' => __('archival institution'), 'function' => __('function')];
@endphp
<h1>
  {{ __('Export Preview') }}
  @if($format !== '')<small class="text-muted">- {{ $formatName }}</small>@endif
</h1>

<nav aria-label="{{ __('breadcrumb') }}">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('ahgmetadataexport.index') }}">{{ __('Metadata Export') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Preview') }}</li>
  </ol>
</nav>

@if(! $supported)
  <div class="alert alert-warning">
    @if($format === '')
      {{ __('Choose a format to preview.') }}
    @else
      {{ __('A single-record preview is not available for :format. Use Bulk Export for this format.', ['format' => $formatName]) }}
    @endif
  </div>
@endif

@if($supported && ! $resource)
  <div class="card mb-3">
    <div class="card-header"><h3 class="card-title mb-0">{{ __('Choose the record to export') }}</h3></div>
    <div class="card-body">
      @if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
      <form action="{{ route('ahgmetadataexport.preview') }}" method="get" class="row g-2 align-items-end">
        <input type="hidden" name="format" value="{{ $format }}">
        <input type="hidden" name="include_children" value="1">
        <div class="col-md-8">
          <label for="slug" class="form-label">{{ __('Slug of the :kind', ['kind' => $kindLabels[$kind] ?? $kind]) }}</label>
          <input type="text" name="slug" id="slug" class="form-control" value="{{ $slug }}" required>
        </div>
        <div class="col-md-4">
          <button type="submit" class="btn btn-primary w-100"><i class="fa fa-eye"></i> {{ __('Preview') }}</button>
        </div>
      </form>
    </div>
  </div>
@endif

@if($resource)
<div class="row">
  <div class="col-md-3">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title mb-0">{{ __('Record Information') }}</h3>
      </div>
      <div class="card-body">
        <dl>
          <dt>{{ __('Title') }}</dt>
          <dd>{{ $resource->title ?: $resource->slug }}</dd>

          <dt>{{ __('Identifier') }}</dt>
          <dd>{{ $resource->identifier ?: '-' }}</dd>

          @if($kind === 'record')
            <dt>{{ __('Level') }}</dt>
            <dd>{{ $resource->level ?: '-' }}</dd>
          @endif
        </dl>

        <dl class="border-top pt-3">
          <dt>{{ __('Export Format') }}</dt>
          <dd><strong>{{ $formatName }}</strong></dd>

          <dt>{{ __('Output Type') }}</dt>
          <dd><span class="badge bg-secondary">{{ $mimeType }}</span></dd>
        </dl>

        @if($preview !== null)
          <a href="{{ route('ahgmetadataexport.preview', ['format' => $format, 'slug' => $resource->slug, 'include_children' => $includeChildren ? 1 : 0, 'download' => 1]) }}"
             class="btn btn-primary w-100">
            <i class="fa fa-download"></i> {{ __('Download') }}
          </a>
        @endif
      </div>
    </div>
  </div>

  <div class="col-md-9">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">{{ __('Export Preview') }}</h3>
        <span class="badge bg-info">{{ $mimeType }}</span>
      </div>
      <div class="card-body">
        @if($error)
          <div class="alert alert-danger">
            <i class="fa fa-exclamation-triangle"></i>
            {{ __('Export Error:') }} {{ $error }}
          </div>
        @elseif($preview)
          <pre class="bg-light p-3" style="max-height: 600px; overflow: auto;"><code>{{ $preview }}</code></pre>
        @else
          <div class="alert alert-warning">{{ __('No preview available.') }}</div>
        @endif
      </div>
    </div>
  </div>
</div>
@endif
@endsection

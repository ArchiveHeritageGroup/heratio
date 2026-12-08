@extends('theme::layouts.1col')

@section('title', __('Rights Information'))
@section('body-class', 'extended-rights view')

@section('title-block')
  <div class="multiline-header d-flex flex-column mb-3">
    <h1 class="mb-0">{{ $resource->title ?? $resource->slug }}</h1>
    <span class="small">{{ __('Rights Information') }}</span>
  </div>
@endsection

@section('content')
<div class="mb-3 d-flex flex-wrap gap-2">
  <a href="{{ url('/' . $resource->slug) }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to record') }}</a>
  @if($canEdit)
    <a href="{{ route('extended-rights.edit', $resource->slug) }}" class="btn btn-primary">
      <i class="fas fa-{{ $primary ? 'edit' : 'plus' }} me-1"></i>{{ $primary ? __('Edit') : __('Add Rights Information') }}
    </a>
    <a href="{{ route('ext-rights.index', $resource->slug) }}" class="btn btn-outline-secondary"><i class="fas fa-list me-1"></i>{{ __('All rights records') }}</a>
    @if($primary)
      <a href="{{ route('extended-rights.clear', $resource->slug) }}" class="btn btn-outline-danger"><i class="fas fa-eraser me-1"></i>{{ __('Clear rights') }}</a>
    @endif
  @endif
</div>

@include('ahg-rights-holder-manage::extendedRights._summary')
@endsection

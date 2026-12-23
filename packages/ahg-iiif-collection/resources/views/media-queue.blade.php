@extends('theme::layouts.1col')
@section('title', __('Media processing queue'))
@section('body-class', 'admin iiif')
@section('title-block')<h1>{{ __('Media processing queue') }}</h1>@endsection
@section('content')
  @foreach(['notice' => 'success', 'error' => 'danger'] as $key => $tone)
    @if(session($key))<div class="alert alert-{{ $tone }}" role="status">{{ session($key) }}</div>@endif
  @endforeach
  <p class="text-muted">{{ __('Jobs that make thumbnails, reference images and other derivatives from uploaded files. A job waits until a queue worker picks it up.') }}</p>
  <p>{{ trans_choice(':count derivative file made in the last 7 days|:count derivative files made in the last 7 days', $finished) }}</p>
  @include('ahg-core::components.queue-tables', ['counts' => $counts, 'waiting' => $waiting, 'failed' => $failed])
  <p class="mt-3">
    @if(Route::has('iiif.media-settings.test'))<a href="{{ route('iiif.media-settings.test') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-vial me-1"></i>{{ __('Test media for one record') }}</a>@endif
    @if(Route::has('job.queue-browse'))<a href="{{ route('job.queue-browse') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-stream me-1"></i>{{ __('All queue jobs') }}</a>@endif
  </p>
@endsection

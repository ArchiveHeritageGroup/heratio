@extends('theme::layouts.1col')
@section('title', __('Job queue'))
@section('body-class', 'browse jobs')
@section('title-block')<h1>{{ __('Job queue') }}</h1>@endsection
@section('content')
  @include('ahg-jobs-manage::_flash')
  <p class="text-muted">{{ __('Background jobs on the queue: waiting for a worker, running now, or failed. Retry puts a failed job back on its queue; Remove deletes it without running it.') }}</p>
  @include('ahg-core::components.queue-tables', ['counts' => $counts, 'waiting' => $waiting, 'failed' => $failed])
@endsection

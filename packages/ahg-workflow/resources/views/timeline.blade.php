@extends('theme::layouts.1col')
@section('title', 'Workflow Timeline')
@section('body-class', 'workflow timeline')
@section('content')
  <div class="multiline-header d-flex align-items-center mb-3"><i class="fas fa-3x fa-stream me-3" aria-hidden="true"></i><div class="d-flex flex-column"><h1 class="mb-0">{{ __('Workflow Timeline') }}</h1><span class="small text-muted">{{ $record->title ?: '#'.$record->id }}</span></div></div>
  <form method="get" class="row g-2 align-items-end mb-3">
    <div class="col-auto"><label class="form-label small mb-0" for="tl-from">{{ __('From Date') }}</label><input type="date" id="tl-from" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm"></div>
    <div class="col-auto"><label class="form-label small mb-0" for="tl-to">{{ __('To Date') }}</label><input type="date" id="tl-to" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm"></div>
    <div class="col-auto">
      <button type="submit" class="btn btn-sm atom-btn-white"><i class="fas fa-filter me-1" aria-hidden="true"></i>{{ __('Filter') }}</button>
      <a href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}" class="btn btn-sm atom-btn-white">{{ __('Export CSV') }}</a>
      <a href="{{ request()->fullUrlWithQuery(['format' => 'json']) }}" class="btn btn-sm atom-btn-white">{{ __('Export JSON') }}</a>
    </div>
  </form>
  <div class="timeline">
    @forelse($events as $event)
    <div class="timeline-item d-flex mb-3">
      <div class="timeline-marker me-3"><div class="rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;background:var(--ahg-primary);color:#fff"><i class="fas fa-{{ $event->icon ?? 'circle' }}"></i></div></div>
      <div class="timeline-content flex-grow-1"><div class="card"><div class="card-body py-2">
        <div class="d-flex justify-content-between"><strong>{{ $event->title ?? '' }}</strong><small class="text-muted">{{ $event->date ?? '' }}</small></div>
        <div class="small text-muted">{{ $event->performer }}@if($event->workflow) - {{ $event->workflow }}@endif @if($event->from_status || $event->to_status)({{ $event->from_status ?? '-' }} &rarr; {{ $event->to_status ?? '-' }})@endif</div>
        @if($event->description)<p class="small mb-0">{{ $event->description }}</p>@endif
      </div></div></div>
    </div>
    @empty<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No timeline events.') }}</div>@endforelse
  </div>
  <div class="mt-3"><a href="{{ $record->slug ? url('/'.$record->slug) : route('workflow.dashboard') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ $record->slug ? __('Back to record') : __('Dashboard') }}</a></div>
@endsection

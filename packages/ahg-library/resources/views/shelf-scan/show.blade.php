@extends('theme::layouts.1col')
@section('title', __('Shelf Scan').' #'.$job->id)
@if(in_array($job->status, ['queued', 'running'], true))
  @push('css')<meta http-equiv="refresh" content="10">@endpush
@endif
@section('content')
<div class="container py-4">
  <div class="d-flex align-items-center mb-3">
    <a href="{{ route('library.shelf-scan.index') }}" class="btn btn-outline-secondary btn-sm me-3" title="{{ __('Back to Shelf Scan') }}"><i class="fas fa-arrow-left"></i></a>
    <h1 class="mb-0"><i class="fas fa-camera me-2"></i>{{ $job->name }}</h1>
  </div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($job->status === 'failed')<div class="alert alert-danger">{{ $job->message }}</div>@endif

  <div class="card mb-4">
    <div class="card-body">
      <dl class="row mb-0">
        <dt class="col-sm-3">{{ __('Status') }}</dt>
        <dd class="col-sm-9"><span class="badge bg-secondary">{{ $jobStatus[$job->status] ?? $job->status }}</span>
          @if($job->status === 'running' && $job->message) <span class="ms-2">{{ $job->message }}</span>@endif</dd>
        @if($job->progress_total > 0 && in_array($job->status, ['queued', 'running'], true))
        <dt class="col-sm-3">{{ __('Progress') }}</dt>
        <dd class="col-sm-9">
          @php $pct = (int) round(100 * $job->progress_done / max(1, $job->progress_total)); @endphp
          <div class="progress" role="progressbar" aria-label="{{ __('Progress') }}" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: {{ $pct }}%">{{ $pct }}%</div></div>
        </dd>
        @endif
        <dt class="col-sm-3">{{ __('Photos') }}</dt>
        <dd class="col-sm-9">{{ implode(', ', array_column($photos, 'name')) }}</dd>
        <dt class="col-sm-3">{{ __('Shelf positions') }}</dt><dd class="col-sm-9">{{ $job->positions_count }}</dd>
        <dt class="col-sm-3">{{ __('Identified') }}</dt><dd class="col-sm-9">{{ $job->identified_count }}</dd>
        <dt class="col-sm-3">{{ __('Matched to Open Library') }}</dt><dd class="col-sm-9">{{ $job->matched_count }}</dd>
        <dt class="col-sm-3">{{ __('Unpublished drafts') }}</dt><dd class="col-sm-9">{{ $job->draft_count }}</dd>
        <dt class="col-sm-3">{{ __('Review') }}</dt>
        <dd class="col-sm-9">
          @foreach($reviewStatus as $code => $label)
            {{ $label }}: {{ (int) ($reviewCounts[$code]->n ?? 0) }}@if(! $loop->last) · @endif
          @endforeach
          · {{ __('To check') }}: {{ (int) $reviewCounts->sum('to_check') }}
        </dd>
        @if($job->finished_at)<dt class="col-sm-3">{{ __('Finished') }}</dt><dd class="col-sm-9">{{ $job->finished_at }}</dd>@endif
      </dl>
    </div>
    <div class="card-footer d-flex gap-2 justify-content-end">
      <a href="{{ route('library.shelf-scan.review', $job->id) }}" class="btn btn-primary"><i class="fas fa-list-check me-1"></i>{{ __('Review queue') }}</a>
      <a href="{{ route('library.shelf-scan.export', $job->id) }}" class="btn btn-outline-secondary"><i class="fas fa-file-excel me-1"></i>{{ __('Export spreadsheet') }}</a>
      @if(! in_array($job->status, ['queued', 'running'], true))
      <form method="POST" action="{{ route('library.shelf-scan.rerun', $job->id) }}" onsubmit="return confirm('{{ __('Run this scan again? Rows and drafts not yet reviewed are updated.') }}')">
        @csrf
        <button class="btn btn-outline-secondary"><i class="fas fa-rotate me-1"></i>{{ __('Run again') }}</button>
      </form>
      @endif
    </div>
  </div>
</div>
@endsection

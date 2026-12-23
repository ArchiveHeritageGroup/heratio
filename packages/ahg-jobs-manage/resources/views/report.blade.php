@extends('theme::layouts.1col')
@section('title', __('Jobs report'))
@section('body-class', 'browse jobs')
@section('title-block')<h1>{{ __('Jobs report') }}</h1>@endsection
@php
  $dur = function ($s) {
      if ($s === null) { return '-'; }
      $s = (int) round($s);
      return $s >= 3600 ? sprintf('%dh %02dm', intdiv($s, 3600), intdiv($s % 3600, 60)) : ($s >= 60 ? sprintf('%dm %02ds', intdiv($s, 60), $s % 60) : $s.'s');
  };
@endphp
@section('content')
  @include('ahg-jobs-manage::_flash')
  <form method="get" action="{{ route('job.report') }}" class="row g-2 align-items-end mb-4">
    <div class="col-auto"><label class="form-label" for="report-from">{{ __('Started from') }}</label><input type="date" class="form-control @error('from') is-invalid @enderror" id="report-from" name="from" value="{{ $from }}"></div>
    <div class="col-auto"><label class="form-label" for="report-to">{{ __('Started to') }}</label><input type="date" class="form-control @error('to') is-invalid @enderror" id="report-to" name="to" value="{{ $to }}">@error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-auto"><button type="submit" class="btn atom-btn-white">{{ __('Show') }}</button></div>
  </form>

  <div class="row g-3 mb-4">
    @foreach([['total', __('Total'), 'secondary'], ['completed', __('Completed'), 'success'], ['failed', __('Failed'), 'danger'], ['running', __('Active'), 'primary']] as [$k, $label, $tone])
      <div class="col-6 col-md-2"><div class="card text-center h-100 border-{{ $tone }}"><div class="card-body py-3"><div class="fs-3 fw-bold text-{{ $tone }}">{{ (int) ($totals->$k ?? 0) }}</div><div class="text-muted small">{{ $label }}</div></div></div></div>
    @endforeach
    <div class="col-6 col-md-2"><div class="card text-center h-100"><div class="card-body py-3"><div class="fs-3 fw-bold">{{ $dur($totals->avg_seconds ?? null) }}</div><div class="text-muted small">{{ __('Average run time') }}</div></div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center h-100"><div class="card-body py-3"><div class="fs-3 fw-bold">{{ $dur($totals->max_seconds ?? null) }}</div><div class="text-muted small">{{ __('Longest run') }}</div></div></div></div>
  </div>

  <h2 class="h5">{{ __('By job') }}</h2>
  @if($byName->isEmpty())
    <p class="text-muted">{{ __('No jobs in this period.') }}</p>
  @else
    <div class="table-responsive">
      <table class="table table-bordered table-sm align-middle">
        <thead><tr><th>{{ __('Job') }}</th><th>{{ __('Total') }}</th><th>{{ __('Completed') }}</th><th>{{ __('Failed') }}</th><th>{{ __('Active') }}</th><th>{{ __('Average run time') }}</th><th>{{ __('Longest run') }}</th></tr></thead>
        <tbody>
          @foreach($byName as $r)
            <tr><td>{{ $r->name ?: __('Unnamed') }}</td><td>{{ (int) $r->total }}</td><td>{{ (int) $r->completed }}</td><td>{{ (int) $r->failed }}</td><td>{{ (int) $r->running }}</td><td>{{ $dur($r->avg_seconds) }}</td><td>{{ $dur($r->max_seconds) }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
  <p class="text-muted small">{{ __('Run time is from when a job was started to when it completed; jobs still running or failed are not counted in it.') }}</p>
@endsection

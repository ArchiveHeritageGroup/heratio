@extends('theme::layouts.1col')
@section('title', 'Integrity - Runs')
@section('body-class', 'admin integrity runs')
@section('title-block')
  <div class="multiline-header d-flex align-items-center mb-3">
    <i class="fas fa-3x fa-shield-alt me-3" aria-hidden="true"></i>
    <div class="d-flex flex-column"><h1 class="mb-0">{{ __('Runs') }}</h1><span class="small text-muted">{{ __('Digital object integrity management') }}</span></div>
  </div>
@endsection
@section('content')
<div class="card">
  <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><h5 class="mb-0">{{ __('Runs') }}</h5></div>
  <div class="card-body p-0">
    @if(isset($items) && count($items) > 0)
    <table class="table table-striped table-hover mb-0"><thead><tr style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><th>{{ __('ID') }}</th><th>{{ __('Started') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Scanned') }}</th><th class="text-end">{{ __('Failed') }}</th><th></th></tr></thead>
    <tbody>@foreach($items as $item)<tr><td>{{ $item->id }}</td><td>{{ $item->started_at ?? $item->created_at }}</td><td>{{ ucfirst($item->status ?? '') }}</td><td class="text-end">{{ number_format($item->objects_scanned ?? 0) }}</td><td class="text-end">{{ number_format(($item->objects_failed ?? 0) + ($item->objects_missing ?? 0) + ($item->objects_error ?? 0)) }}</td><td class="text-end"><a href="{{ route('integrity.run-detail', $item->id) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-eye me-1"></i>{{ __('View') }}</a></td></tr>@endforeach</tbody></table>
    @else<div class="text-center py-4 text-muted">{{ __('No records found.') }}</div>@endif
  </div>
</div>
<div class="mt-3"><a href="{{ route('integrity.index') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to Dashboard') }}</a></div>
@endsection

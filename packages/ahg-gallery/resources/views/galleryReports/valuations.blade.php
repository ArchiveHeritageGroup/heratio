{{--
  Valuations Report - cloned from AtoM galleryReports/valuationsSuccess.php
  @copyright  Johan Pieterse / Plain Sailing
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')
@section('title', 'Valuations Report')
@section('body-class', 'gallery-reports valuations')

@section('sidebar')
<div class="sidebar-content">
  <a href="{{ route('gallery-reports.index') }}" class="btn btn-outline-primary btn-sm w-100 mb-3"><i class="fas fa-arrow-left me-2"></i>{{ __('Back to Dashboard') }}</a>
</div>
@endsection

@section('title-block')
<h1><i class="fas fa-coins me-2"></i>{{ __('Valuations Report') }}</h1>
@endsection

@section('content')
<div class="alert alert-info">
  <strong>{{ count($items) }}</strong> {{ __('valuations found') }}.
  {{ __('Total of current valuations') }}:
  @forelse($summary['valueByCurrency'] ?? [] as $cur => $amount)<strong data-total-value="{{ $cur }}">{{ $cur }} {{ number_format((float) $amount, 2) }}</strong>@if(!$loop->last); @endif @empty <strong>0.00</strong>@endforelse.
  {{ __('Last valuation') }}: <strong>{{ $summary['lastValuationDate'] ?? __('none') }}</strong>.
  {{ __(':never artworks never valued, :stale valued more than :n years ago.', ['never' => $summary['neverValued'] ?? 0, 'stale' => $summary['staleValuations'] ?? 0, 'n' => $summary['revaluationYears'] ?? 5]) }}
</div>

<div class="table-responsive">
  <table class="table table-striped table-hover">
    <thead class="table-dark">
      <tr>
        <th>{{ __('Object') }}</th>
        <th>{{ __('Type') }}</th>
        <th>{{ __('Value') }}</th>
        <th>{{ __('Date') }}</th>
        <th>{{ __('Valid Until') }}</th>
        <th>{{ __('Appraiser') }}</th>
        <th>{{ __('Current') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $v)
      <tr>
        <td><strong>@if($v->artwork_slug)<a href="{{ url('/gallery/' . $v->artwork_slug) }}">{{ $v->artwork_title ?: __('[Untitled]') }}</a>@else{{ $v->artwork_title ?: '-' }}@endif</strong>@if($v->artwork_identifier)<br><small class="text-muted">{{ $v->artwork_identifier }}</small>@endif</td>
        <td>{{ __($typeLabels[$v->valuation_type] ?? ucfirst(str_replace('_', ' ', (string) $v->valuation_type))) }}</td>
        <td class="text-end text-nowrap">{{ $v->currency }} {{ number_format((float) $v->value_amount, 2) }}</td>
        <td class="text-nowrap">{{ !empty($v->valuation_date) ? date('d M Y', strtotime($v->valuation_date)) : '-' }}</td>
        <td class="text-nowrap">{{ !empty($v->valid_until) ? date('d M Y', strtotime($v->valid_until)) : '-' }}</td>
        <td>{{ $v->appraiser_name ?: '-' }}</td>
        <td class="text-center">
          @if($v->is_current)
            <span class="badge bg-success">{{ __('Yes') }}</span>
          @else
            <span class="badge bg-secondary">{{ __('No') }}</span>
          @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No valuations found.') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection

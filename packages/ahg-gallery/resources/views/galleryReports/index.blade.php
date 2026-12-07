{{--
  Gallery Reports Dashboard - stats overview with sidebar navigation
  Cloned from AtoM ahgGalleryPlugin galleryReports/indexSuccess.php

  @copyright  Johan Pieterse / Plain Sailing
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')
@section('title', 'Gallery Reports Dashboard')
@section('body-class', 'gallery-reports index')

@section('sidebar')
<div class="sidebar-content">
  <h4>{{ __('Gallery Reports') }}</h4>
  <ul class="list-unstyled">
    <li><a href="{{ route('gallery-reports.exhibitions') }}"><i class="fas fa-images me-2"></i>{{ __('Exhibitions') }}</a></li>
    <li><a href="{{ route('gallery-reports.loans') }}"><i class="fas fa-exchange-alt me-2"></i>{{ __('Loans') }}</a></li>
    @if(isset($stats['valuations']))<li><a href="{{ route('gallery-reports.valuations') }}"><i class="fas fa-coins me-2"></i>{{ __('Valuations') }}</a></li>@endif
    <li><a href="{{ route('gallery-reports.facility-reports') }}"><i class="fas fa-building me-2"></i>{{ __('Facility Reports') }}</a></li>
    <li><a href="{{ route('gallery-reports.spaces') }}"><i class="fas fa-th-large me-2"></i>{{ __('Spaces') }}</a></li>
  </ul>
</div>
@endsection

@section('title-block')
<h1><i class="fas fa-paint-brush me-2"></i>{{ __('Gallery Reports Dashboard') }}</h1>
@endsection

@section('content')
<div class="gallery-reports-dashboard">
  {{-- Exhibitions Row --}}
  <div class="row mb-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0"><i class="fas fa-images me-2"></i>{{ __('Exhibitions') }}</h5>
        </div>
        <div class="card-body">
          <div class="row text-center">
            <div class="col-md-3">
              <h2 class="text-primary">{{ number_format($stats['exhibitions']['total'] ?? 0) }}</h2>
              <p class="text-muted">{{ __('Total') }}</p>
            </div>
            <div class="col-md-3">
              <h2 class="text-success">{{ number_format($stats['exhibitions']['open'] ?? 0) }}</h2>
              <p class="text-muted">{{ __('Currently Open') }}</p>
            </div>
            <div class="col-md-3">
              <h2 class="text-warning">{{ number_format($stats['exhibitions']['planning'] ?? 0) }}</h2>
              <p class="text-muted">{{ __('In Planning') }}</p>
            </div>
            <div class="col-md-3">
              <h2 class="text-info">{{ number_format($stats['exhibitions']['upcoming'] ?? 0) }}</h2>
              <p class="text-muted">{{ __('Upcoming') }}</p>
            </div>
          </div>
          <div class="text-end mt-2">
            <a href="{{ route('gallery-reports.exhibitions') }}" class="btn btn-sm btn-outline-primary">{{ __('View Report') }}</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Artists & Loans Row --}}
  <div class="row mb-4">
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-header bg-success text-white">
          <h5 class="mb-0"><i class="fas fa-palette me-2"></i>{{ __('Artists') }}</h5>
        </div>
        <div class="card-body">
          <div class="row text-center">
            <div class="col-4">
              <h3>{{ number_format($stats['artists']['total'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Total') }}</small>
            </div>
            <div class="col-4">
              <h3>{{ number_format($stats['artists']['represented'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Represented') }}</small>
            </div>
            <div class="col-4">
              <h3>{{ number_format($stats['artists']['active'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Active') }}</small>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-header bg-info text-white">
          <h5 class="mb-0"><i class="fas fa-exchange-alt me-2"></i>{{ __('Loans') }}</h5>
        </div>
        <div class="card-body">
          <div class="row text-center">
            <div class="col-3">
              <h3>{{ number_format($stats['loans']['total'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Total') }}</small>
            </div>
            <div class="col-3">
              <h3>{{ number_format($stats['loans']['active'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Active') }}</small>
            </div>
            <div class="col-3">
              <h3>{{ number_format($stats['loans']['incoming'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Incoming') }}</small>
            </div>
            <div class="col-3">
              <h3>{{ number_format($stats['loans']['outgoing'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Outgoing') }}</small>
            </div>
          </div>
          @if(($stats['loans']['pending'] ?? 0) > 0)
          <div class="alert alert-warning mt-3 mb-0 py-2">
            <i class="fas fa-clock me-2"></i>{{ __(':value1 pending requests', ['value1' => $stats['loans']['pending']]) }}
          </div>
          @endif
          <div class="text-end mt-3">
            <a href="{{ route('loan.index', ['sector' => 'gallery']) }}" class="btn btn-sm btn-outline-secondary">{{ __('Open loans') }}</a>
            <a href="{{ route('gallery-reports.loans') }}" class="btn btn-sm btn-outline-info">{{ __('View Report') }}</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Valuations Row: staff only (the controller leaves the figures out for others) --}}
  @if(isset($stats['valuations']))
  <div class="row mb-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-warning text-dark">
          <h5 class="mb-0"><i class="fas fa-coins me-2"></i>{{ __('Valuations') }}</h5>
        </div>
        <div class="card-body">
          <div class="row text-center">
            <div class="col-md-3">
              <h3>{{ number_format($stats['valuations']['total'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Total Records') }}</small>
            </div>
            <div class="col-md-3">
              <h3>{{ number_format($stats['valuations']['current'] ?? 0) }}</h3>
              <small class="text-muted">{{ __('Current') }}</small>
            </div>
            <div class="col-md-3">
              @forelse($stats['valuations']['valueByCurrency'] ?? [] as $cur => $amount)
                <h3 data-total-value="{{ $cur }}">{{ $cur }} {{ number_format((float) $amount, 2) }}</h3>
              @empty
                <h3>0.00</h3>
              @endforelse
              <small class="text-muted">{{ __('Total Value') }} ({{ __('current valuations') }})</small>
              @if(!empty($stats['valuations']['lastValuationDate']))<br><small class="text-muted">{{ __('Last valuation') }}: {{ $stats['valuations']['lastValuationDate'] }}</small>@endif
            </div>
            <div class="col-md-3">
              @if(($stats['valuations']['expiringSoon'] ?? 0) > 0)
              <h3 class="text-danger">{{ number_format($stats['valuations']['expiringSoon'] ?? 0) }}</h3>
              <small class="text-danger">{{ __('Expiring Soon') }}</small>
              @else
              <h3 class="text-success">0</h3>
              <small class="text-muted">{{ __('Expiring Soon') }}</small>
              @endif
            </div>
          </div>
          <div class="text-end mt-2">
            <a href="{{ route('gallery-reports.valuations') }}" class="btn btn-sm btn-outline-warning">{{ __('View Report') }}</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endif
</div>
@endsection

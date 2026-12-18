{{--
  Marketplace - Seller analytics

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.

  Ported from PSIS ahgMarketplacePlugin/marketplace/sellerAnalyticsSuccess.php.
  Revenue counts paid sales; top selling items count completed sales.
--}}
@extends('theme::layouts.1col')
@section('title', __('Seller Analytics') . ' - ' . __('Marketplace'))
@section('body-class', 'marketplace seller-analytics')

@section('content')
@php
  $cur = $seller->payout_currency ?? 'ZAR';
  $totalSales = (int) ($revenueStats['total_sales'] ?? 0);
  $totalRevenue = (float) ($revenueStats['total_revenue'] ?? 0);
  $thisMonthKey = now()->format('Y-m');
  $thisMonth = 0.0;
  $maxRevenue = 0.0;
  foreach ($monthlyRevenue as $row) {
    $maxRevenue = max($maxRevenue, (float) $row->revenue);
    if ($row->month === $thisMonthKey) {
      $thisMonth = (float) $row->revenue;
    }
  }
  $cards = [
    __('Total Revenue') => $totalRevenue,
    __('This Month') => $thisMonth,
    __('Average Sale') => $totalSales > 0 ? $totalRevenue / $totalSales : 0,
    __('Total Commission Paid') => (float) ($revenueStats['total_commission'] ?? 0),
  ];
@endphp
<nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.browse') }}">{{ __('Marketplace') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Analytics') }}</li>
  </ol>
</nav>

<h1 class="h3 mb-4">{{ __('Seller Analytics') }}</h1>

<div class="row g-3 mb-4">
  @foreach($cards as $cardLabel => $amount)
    <div class="col-6 col-lg-3">
      <div class="card h-100">
        <div class="card-body text-center">
          <div class="text-muted small mb-1">{{ $cardLabel }}</div>
          <div class="h4 mb-0">{{ $cur }} {{ number_format($amount, 2) }}</div>
        </div>
      </div>
    </div>
  @endforeach
</div>

<div class="card mb-4">
  <div class="card-header fw-semibold">{{ __('Monthly Revenue') }}</div>
  @if(!empty($monthlyRevenue))
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>{{ __('Month') }}</th>
            <th class="text-end">{{ __('Revenue') }}</th>
            <th class="text-end">{{ __('Commission') }}</th>
            <th class="text-end">{{ __('Sales Count') }}</th>
            <th style="width:35%;"><span class="visually-hidden">{{ __('Share of best month') }}</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach($monthlyRevenue as $row)
            @php $pct = $maxRevenue > 0 ? round(((float) $row->revenue / $maxRevenue) * 100) : 0; @endphp
            <tr>
              <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $row->month)->format('M Y') }}</td>
              <td class="text-end fw-semibold">{{ $cur }} {{ number_format((float) $row->revenue, 2) }}</td>
              <td class="text-end small text-muted">{{ $cur }} {{ number_format((float) $row->commission, 2) }}</td>
              <td class="text-end">{{ (int) $row->sales }}</td>
              <td>
                <div class="progress" style="height:20px;">
                  <div class="progress-bar bg-primary" style="width:{{ $pct }}%;"></div>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="card-body text-center py-4">
      <p class="text-muted mb-0">{{ __('No revenue data available yet.') }}</p>
    </div>
  @endif
</div>

<div class="card mb-4">
  <div class="card-header fw-semibold">{{ __('Top Selling Items') }}</div>
  @if(count($topSelling) > 0)
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width:50px;">#</th>
            <th>{{ __('Item') }}</th>
            <th class="text-end">{{ __('Your Earnings') }}</th>
            <th class="text-end">{{ __('Sales') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($topSelling as $idx => $item)
            <tr>
              <td class="text-muted">{{ $idx + 1 }}</td>
              <td>
                <div class="d-flex align-items-center">
                  @if(!empty($item->featured_image_path))
                    <img src="{{ $item->featured_image_path }}" alt="" class="rounded me-2" style="width:36px;height:36px;object-fit:cover;">
                  @endif
                  <a href="{{ route('ahgmarketplace.listing', ['slug' => $item->slug]) }}" class="text-decoration-none">{{ $item->title ?? '-' }}</a>
                </div>
              </td>
              <td class="text-end fw-semibold">{{ $item->currency ?? $cur }} {{ number_format((float) $item->total_earned, 2) }}</td>
              <td class="text-end">{{ (int) $item->sales_count }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="card-body text-center py-4">
      <p class="text-muted mb-0">{{ __('No sales data available yet.') }}</p>
    </div>
  @endif
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header fw-semibold">{{ __('Most Viewed Listings') }}</div>
      @if(count($topListings) > 0)
        <ul class="list-group list-group-flush">
          @foreach($topListings as $listing)
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <a href="{{ route('ahgmarketplace.listing', ['slug' => $listing->slug]) }}" class="text-decoration-none">{{ $listing->title }}</a>
              <span class="badge bg-secondary">{{ number_format((int) $listing->view_count) }} {{ __('views') }}</span>
            </li>
          @endforeach
        </ul>
      @else
        <div class="card-body text-center py-4">
          <p class="text-muted mb-0">{{ __('No listings yet.') }}</p>
        </div>
      @endif
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header fw-semibold">{{ __('Sales by Sector') }}</div>
      @if(count($sectorBreakdown) > 0)
        <ul class="list-group list-group-flush">
          @foreach($sectorBreakdown as $row)
            <li class="list-group-item d-flex justify-content-between">
              <span>{{ ucfirst(str_replace('_', ' ', (string) $row->sector)) }}</span>
              <span class="fw-semibold">{{ (int) $row->total }}</span>
            </li>
          @endforeach
        </ul>
      @else
        <div class="card-body text-center py-4">
          <p class="text-muted mb-0">{{ __('No sales data available yet.') }}</p>
        </div>
      @endif
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header fw-semibold">{{ __('Listing Views') }}</div>
  <div class="card-body">
    <div class="row text-center">
      <div class="col-md-6">
        <div class="h4 mb-0">{{ number_format((int) ($listingTotals->total_views ?? 0)) }}</div>
        <small class="text-muted">{{ __('Total Views') }}</small>
      </div>
      <div class="col-md-6">
        <div class="h4 mb-0">{{ number_format((int) ($listingTotals->total_favourites ?? 0)) }}</div>
        <small class="text-muted">{{ __('Total Favourites') }}</small>
      </div>
    </div>
  </div>
</div>
@endsection

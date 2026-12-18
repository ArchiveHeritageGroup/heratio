{{--
  Marketplace - Seller incoming offers

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.

  Ported from PSIS ahgMarketplacePlugin/marketplace/sellerOffersSuccess.php.
--}}
@extends('theme::layouts.1col')
@section('title', __('Incoming Offers') . ' - ' . __('Marketplace'))
@section('body-class', 'marketplace seller-offers')

@section('content')
@php
  $statusLabels = $labels['offer_status'] ?? [];
  $statusTabs = ['' => __('All')] + array_intersect_key($statusLabels, ['pending' => 1, 'countered' => 1]);
  $limit = 20;
  $totalPages = (int) ceil(($total ?? 0) / $limit);
@endphp
<nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.browse') }}">{{ __('Marketplace') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Incoming Offers') }}</li>
  </ol>
</nav>

@if(session('success') || session('notice'))
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') ?? session('notice') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif
@if(session('error'))
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif

<h1 class="h3 mb-4">{{ __('Incoming Offers') }}</h1>

<ul class="nav nav-tabs mb-4">
  @foreach($statusTabs as $val => $label)
    <li class="nav-item">
      <a class="nav-link{{ ($statusFilter ?? '') === (string) $val ? ' active' : '' }}" href="{{ route('ahgmarketplace.seller-offers', $val === '' ? [] : ['status' => $val]) }}">{{ $label }}</a>
    </li>
  @endforeach
</ul>

@if(empty($offers))
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="fas fa-hand-holding-usd fa-3x text-muted mb-3 d-block"></i>
      <h5>{{ __('No offers found') }}</h5>
      <p class="text-muted">{{ __('Offers from buyers will appear here.') }}</p>
    </div>
  </div>
@else
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>{{ __('Date') }}</th>
            <th>{{ __('Listing') }}</th>
            <th>{{ __('Buyer') }}</th>
            <th class="text-end">{{ __('Offer Amount') }}</th>
            <th>{{ __('Status') }}</th>
            <th class="text-end">{{ __('Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($offers as $offer)
            @php
              $statusClass = match($offer->status ?? '') {
                'pending' => 'warning',
                'accepted' => 'success',
                'rejected' => 'danger',
                'countered' => 'info',
                'expired' => 'dark',
                default => 'secondary',
              };
            @endphp
            <tr>
              <td class="small text-muted">{{ !empty($offer->created_at) ? date('d M Y', strtotime($offer->created_at)) : '-' }}</td>
              <td>
                <a href="{{ route('ahgmarketplace.listing', ['slug' => $offer->slug ?? '']) }}" class="text-decoration-none">{{ $offer->title ?? '-' }}</a>
              </td>
              <td class="small">{{ $offer->buyer_name ?? $offer->buyer_email ?? '-' }}</td>
              <td class="text-end fw-semibold">{{ $offer->currency }} {{ number_format((float) $offer->offer_amount, 2) }}</td>
              <td><span class="badge bg-{{ $statusClass }}">{{ \AhgMarketplace\Services\MarketplaceLabels::label($statusLabels, $offer->status) }}</span></td>
              <td class="text-end">
                @if(in_array($offer->status, ['pending', 'countered'], true))
                  <a href="{{ route('ahgmarketplace.seller-offer-respond', ['id' => $offer->id]) }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-reply me-1"></i>{{ __('Respond') }}
                  </a>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  @if($totalPages > 1)
    <nav class="mt-4" aria-label="{{ __('Pagination') }}">
      <ul class="pagination justify-content-center">
        <li class="page-item{{ $page <= 1 ? ' disabled' : '' }}">
          <a class="page-link" href="{{ route('ahgmarketplace.seller-offers', ['status' => $statusFilter, 'page' => $page - 1]) }}">&laquo;</a>
        </li>
        @for($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++)
          <li class="page-item{{ $i === $page ? ' active' : '' }}">
            <a class="page-link" href="{{ route('ahgmarketplace.seller-offers', ['status' => $statusFilter, 'page' => $i]) }}">{{ $i }}</a>
          </li>
        @endfor
        <li class="page-item{{ $page >= $totalPages ? ' disabled' : '' }}">
          <a class="page-link" href="{{ route('ahgmarketplace.seller-offers', ['status' => $statusFilter, 'page' => $page + 1]) }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  @endif
@endif
@endsection

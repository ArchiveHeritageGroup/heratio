{{--
  Marketplace - Seller sales (transactions)

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.

  Ported from PSIS ahgMarketplacePlugin/marketplace/sellerTransactionsSuccess.php.
--}}
@extends('theme::layouts.1col')
@section('title', __('My Sales') . ' - ' . __('Marketplace'))
@section('body-class', 'marketplace seller-transactions')

@section('content')
@php
  $limit = 20;
  $totalPages = (int) ceil(($total ?? 0) / $limit);
  $Labels = \AhgMarketplace\Services\MarketplaceLabels::class;
@endphp
<nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.browse') }}">{{ __('Marketplace') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('My Sales') }}</li>
  </ol>
</nav>

@if(session('success') || session('notice'))
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') ?? session('notice') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif

<h1 class="h3 mb-4">{{ __('My Sales') }}</h1>

@if(empty($transactions))
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="fas fa-receipt fa-3x text-muted mb-3 d-block"></i>
      <h5>{{ __('No sales yet') }}</h5>
      <p class="text-muted">{{ __('Your completed sales will appear here.') }}</p>
    </div>
  </div>
@else
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>{{ __('Date') }}</th>
            <th>{{ __('Transaction #') }}</th>
            <th>{{ __('Item') }}</th>
            <th>{{ __('Buyer') }}</th>
            <th class="text-end">{{ __('Sale Price') }}</th>
            <th class="text-end">{{ __('Commission') }}</th>
            <th class="text-end">{{ __('Your Amount') }}</th>
            <th>{{ __('Payment') }}</th>
            <th>{{ __('Shipping') }}</th>
            <th class="text-end">{{ __('Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($transactions as $txn)
            @php
              $payClass = match($txn->payment_status ?? '') {
                'pending' => 'warning',
                'paid' => 'success',
                'failed', 'disputed' => 'danger',
                default => 'secondary',
              };
              $shipClass = match($txn->shipping_status ?? '') {
                'preparing' => 'info',
                'shipped', 'in_transit' => 'primary',
                'delivered' => 'success',
                'returned' => 'danger',
                default => 'secondary',
              };
            @endphp
            <tr>
              <td class="small text-muted">{{ !empty($txn->created_at) ? date('d M Y', strtotime($txn->created_at)) : '-' }}</td>
              <td class="small">{{ $txn->transaction_number }}</td>
              <td>
                <a href="{{ route('ahgmarketplace.listing', ['slug' => $txn->slug ?? '']) }}" class="text-decoration-none">{{ $txn->title ?? '-' }}</a>
              </td>
              <td class="small">{{ $txn->buyer_name ?? '-' }}</td>
              <td class="text-end">{{ $txn->currency }} {{ number_format((float) $txn->sale_price, 2) }}</td>
              <td class="text-end small text-muted">
                {{ $txn->currency }} {{ number_format((float) $txn->platform_commission_amount, 2) }}
                <br><span class="text-muted">({{ number_format((float) $txn->platform_commission_rate, 1) }}%)</span>
              </td>
              <td class="text-end fw-semibold">{{ $txn->currency }} {{ number_format((float) $txn->seller_amount, 2) }}</td>
              <td><span class="badge bg-{{ $payClass }}">{{ $Labels::label($labels['payment_status'] ?? [], $txn->payment_status) }}</span></td>
              <td><span class="badge bg-{{ $shipClass }}">{{ $Labels::label($labels['shipping_status'] ?? [], $txn->shipping_status) }}</span></td>
              <td class="text-end">
                <a href="{{ route('ahgmarketplace.seller-transaction-detail', ['id' => $txn->id]) }}" class="btn btn-sm btn-outline-primary" title="{{ __('View') }}" aria-label="{{ __('View') }}">
                  <i class="fas fa-eye"></i>
                </a>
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
          <a class="page-link" href="{{ route('ahgmarketplace.seller-transactions', ['page' => $page - 1]) }}">&laquo;</a>
        </li>
        @for($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++)
          <li class="page-item{{ $i === $page ? ' active' : '' }}">
            <a class="page-link" href="{{ route('ahgmarketplace.seller-transactions', ['page' => $i]) }}">{{ $i }}</a>
          </li>
        @endfor
        <li class="page-item{{ $page >= $totalPages ? ' disabled' : '' }}">
          <a class="page-link" href="{{ route('ahgmarketplace.seller-transactions', ['page' => $page + 1]) }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  @endif
@endif
@endsection

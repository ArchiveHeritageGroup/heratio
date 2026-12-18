{{--
  Marketplace - Seller payouts

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.

  Ported from PSIS ahgMarketplacePlugin/marketplace/sellerPayoutsSuccess.php.
--}}
@extends('theme::layouts.1col')
@section('title', __('Payouts') . ' - ' . __('Marketplace'))
@section('body-class', 'marketplace seller-payouts')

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
    <li class="breadcrumb-item active">{{ __('Payouts') }}</li>
  </ol>
</nav>

@if(session('success') || session('notice'))
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') ?? session('notice') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif

<h1 class="h3 mb-4">{{ __('Payouts') }}</h1>

<div class="card bg-primary text-white mb-4">
  <div class="card-body d-flex justify-content-between align-items-center py-4">
    <div>
      <p class="mb-1 opacity-75">{{ __('Pending Payout Balance') }}</p>
      <div class="h2 mb-0">{{ $seller->payout_currency ?? 'ZAR' }} {{ number_format((float) ($pendingAmount ?? 0), 2) }}</div>
    </div>
    <i class="fas fa-wallet fa-3x opacity-50"></i>
  </div>
</div>

@if(count($payouts) === 0)
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="fas fa-money-check-alt fa-3x text-muted mb-3 d-block"></i>
      <h5>{{ __('No payouts yet') }}</h5>
      <p class="text-muted">{{ __('Completed payouts will appear here.') }}</p>
    </div>
  </div>
@else
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>{{ __('Date') }}</th>
            <th>{{ __('Payout #') }}</th>
            <th class="text-end">{{ __('Amount') }}</th>
            <th>{{ __('Method') }}</th>
            <th>{{ __('Status') }}</th>
            <th>{{ __('Reference') }}</th>
            <th>{{ __('Processed') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($payouts as $payout)
            @php
              $statusClass = match($payout->status ?? '') {
                'pending' => 'warning',
                'processing' => 'info',
                'completed' => 'success',
                'failed' => 'danger',
                default => 'secondary',
              };
            @endphp
            <tr>
              <td class="small text-muted">{{ !empty($payout->created_at) ? date('d M Y', strtotime($payout->created_at)) : '-' }}</td>
              <td class="small">{{ $payout->payout_number }}</td>
              <td class="text-end fw-semibold">{{ $payout->currency }} {{ number_format((float) $payout->amount, 2) }}</td>
              <td class="small">{{ $Labels::label($labels['payout_method'] ?? [], $payout->method) }}</td>
              <td><span class="badge bg-{{ $statusClass }}">{{ $Labels::label($labels['payout_status'] ?? [], $payout->status) }}</span></td>
              <td class="small">{{ $payout->reference ?? '-' }}</td>
              <td class="small text-muted">{{ !empty($payout->processed_at) ? date('d M Y', strtotime($payout->processed_at)) : '-' }}</td>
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
          <a class="page-link" href="{{ route('ahgmarketplace.seller-payouts', ['page' => $page - 1]) }}">&laquo;</a>
        </li>
        @for($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++)
          <li class="page-item{{ $i === $page ? ' active' : '' }}">
            <a class="page-link" href="{{ route('ahgmarketplace.seller-payouts', ['page' => $i]) }}">{{ $i }}</a>
          </li>
        @endfor
        <li class="page-item{{ $page >= $totalPages ? ' disabled' : '' }}">
          <a class="page-link" href="{{ route('ahgmarketplace.seller-payouts', ['page' => $page + 1]) }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  @endif
@endif
@endsection

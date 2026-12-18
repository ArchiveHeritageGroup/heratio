{{--
  Marketplace - Seller reviews

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.

  Ported from PSIS ahgMarketplacePlugin/marketplace/sellerReviewsSuccess.php.
  The rating figures come from the visible buyer reviews themselves, so the
  average, count and distribution always agree with the list below.
--}}
@extends('theme::layouts.1col')
@section('title', __('My Reviews') . ' - ' . __('Marketplace'))
@section('body-class', 'marketplace seller-reviews')

@section('content')
@php
  $average = (float) ($ratingStats['average'] ?? 0);
  $ratingCount = (int) ($ratingStats['count'] ?? 0);
  $distribution = $ratingStats['distribution'] ?? [];
  $limit = 20;
  $totalPages = (int) ceil(($reviewTotal ?? 0) / $limit);
@endphp
<nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.browse') }}">{{ __('Marketplace') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Reviews') }}</li>
  </ol>
</nav>

<h1 class="h3 mb-4">{{ __('My Reviews') }}</h1>

<div class="card mb-4">
  <div class="card-body">
    <div class="row">
      <div class="col-md-4 text-center mb-3 mb-md-0">
        <div class="h1 mb-1">{{ number_format($average, 1) }}</div>
        <div class="mb-1" aria-label="{{ __(':rating out of 5', ['rating' => number_format($average, 1)]) }}">
          @for($s = 1; $s <= 5; $s++)
            <i class="fa{{ $s <= round($average) ? 's' : 'r' }} fa-star text-warning"></i>
          @endfor
        </div>
        <small class="text-muted">{{ trans_choice(':count review|:count reviews', $ratingCount, ['count' => $ratingCount]) }}</small>
      </div>
      <div class="col-md-8">
        @for($star = 5; $star >= 1; $star--)
          @php
            $count = (int) ($distribution[$star] ?? 0);
            $pct = $ratingCount > 0 ? round(($count / $ratingCount) * 100) : 0;
          @endphp
          <div class="d-flex align-items-center mb-1">
            <span class="small text-nowrap me-2" style="width:50px;">{{ $star }} <i class="fas fa-star text-warning small"></i></span>
            <div class="progress flex-grow-1" style="height:10px;">
              <div class="progress-bar bg-warning" style="width:{{ $pct }}%;"></div>
            </div>
            <span class="small text-muted ms-2" style="width:40px;">{{ $count }}</span>
          </div>
        @endfor
      </div>
    </div>
  </div>
</div>

@if(count($reviews) > 0)
  <div class="card">
    <div class="list-group list-group-flush">
      @foreach($reviews as $review)
        <div class="list-group-item py-3">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              @for($s = 1; $s <= 5; $s++)
                <i class="fa{{ $s <= (int) $review->rating ? 's' : 'r' }} fa-star text-warning"></i>
              @endfor
              @if(!empty($review->title))
                <strong class="ms-2">{{ $review->title }}</strong>
              @endif
            </div>
            <small class="text-muted">{{ !empty($review->created_at) ? date('d M Y', strtotime($review->created_at)) : '' }}</small>
          </div>
          @if(!empty($review->comment))
            <p class="mt-2 mb-1">{!! nl2br(e($review->comment)) !!}</p>
          @endif
          @if(!empty($review->transaction_id))
            <a href="{{ route('ahgmarketplace.seller-transaction-detail', ['id' => $review->transaction_id]) }}" class="small text-muted">
              <i class="fas fa-link me-1"></i>{{ __('View Transaction') }}
            </a>
          @endif
        </div>
      @endforeach
    </div>
  </div>

  @if($totalPages > 1)
    <nav class="mt-4" aria-label="{{ __('Pagination') }}">
      <ul class="pagination justify-content-center">
        <li class="page-item{{ $page <= 1 ? ' disabled' : '' }}">
          <a class="page-link" href="{{ route('ahgmarketplace.seller-reviews', ['page' => $page - 1]) }}">&laquo;</a>
        </li>
        @for($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++)
          <li class="page-item{{ $i === $page ? ' active' : '' }}">
            <a class="page-link" href="{{ route('ahgmarketplace.seller-reviews', ['page' => $i]) }}">{{ $i }}</a>
          </li>
        @endfor
        <li class="page-item{{ $page >= $totalPages ? ' disabled' : '' }}">
          <a class="page-link" href="{{ route('ahgmarketplace.seller-reviews', ['page' => $page + 1]) }}">&raquo;</a>
        </li>
      </ul>
    </nav>
  @endif
@else
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="fas fa-star fa-3x text-muted mb-3 d-block"></i>
      <h5>{{ __('No reviews yet') }}</h5>
      <p class="text-muted">{{ __('Reviews from buyers will appear here after completed transactions.') }}</p>
    </div>
  </div>
@endif
@endsection

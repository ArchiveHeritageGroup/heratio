{{--
  Marketplace - Collection

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.

  Ported from PSIS ahgMarketplacePlugin/marketplace/collectionSuccess.php.
--}}
@extends('theme::layouts.1col')
@section('title', ($collection->title ?? __('Collection')) . ' - ' . __('Marketplace'))
@section('body-class', 'marketplace collection')

@section('content')
<nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.browse') }}">{{ __('Marketplace') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ahgmarketplace.featured') }}">{{ __('Featured') }}</a></li>
    <li class="breadcrumb-item active">{{ $collection->title }}</li>
  </ol>
</nav>

@if(!empty($collection->cover_image_path))
  <div class="rounded overflow-hidden mb-4" style="max-height:300px;">
    <img src="{{ $collection->cover_image_path }}" alt="{{ $collection->title }}" class="w-100" style="object-fit:cover;max-height:300px;">
  </div>
@endif

<div class="mb-4">
  <h1 class="h3 mb-2">{{ $collection->title }}</h1>

  @if(!empty($collection->collection_type) && $collection->collection_type !== 'curated')
    <span class="badge bg-secondary mb-2">{{ \AhgMarketplace\Services\MarketplaceLabels::label($labels['collection_type'] ?? [], $collection->collection_type) }}</span>
  @endif

  @if(!empty($collection->description))
    <p class="lead mb-3">{!! nl2br(e($collection->description)) !!}</p>
  @endif

  <p class="text-muted small">{{ __(':count items in this collection', ['count' => count($items)]) }}</p>
</div>

@if(!empty($items))
  <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
    @foreach($items as $item)
      <div class="col">
        <div class="card h-100 shadow-sm">
          <a href="{{ route('ahgmarketplace.listing', ['slug' => $item->slug]) }}" class="text-decoration-none text-dark">
            @if(!empty($item->featured_image_path))
              <img src="{{ $item->featured_image_path }}" alt="{{ $item->title }}" class="card-img-top" style="height:200px;object-fit:cover;">
            @else
              <div class="bg-light d-flex align-items-center justify-content-center" style="height:200px;">
                <i class="fas fa-image fa-2x text-muted"></i>
              </div>
            @endif
            <div class="card-body">
              <h6 class="card-title mb-1">{{ $item->title }}</h6>
              @if(!empty($item->artist_name))
                <p class="small text-muted mb-1">{{ $item->artist_name }}</p>
              @endif
              @if($item->price !== null)
                <p class="fw-semibold mb-0">{{ $item->currency }} {{ number_format((float) $item->price, 2) }}</p>
              @else
                <p class="small text-muted mb-0">{{ __('Price on request') }}</p>
              @endif
            </div>
          </a>
          @if(!empty($item->seller_name))
            <div class="card-footer bg-transparent small">
              <a href="{{ route('ahgmarketplace.seller', ['slug' => $item->seller_slug]) }}" class="text-muted text-decoration-none">{{ $item->seller_name }}</a>
            </div>
          @endif
        </div>

        @if(!empty($item->curator_note))
          <div class="mt-1 px-2">
            <p class="small fst-italic text-muted mb-0">
              <i class="fas fa-quote-left me-1 small"></i>{{ $item->curator_note }}
            </p>
          </div>
        @endif
      </div>
    @endforeach
  </div>
@else
  <div class="text-center py-5">
    <i class="fas fa-layer-group fa-3x text-muted mb-3"></i>
    <h5>{{ __('This collection is empty') }}</h5>
    <p class="text-muted">{{ __('Items will appear here once they are added.') }}</p>
  </div>
@endif

<div class="text-center mt-4">
  <a href="{{ route('ahgmarketplace.featured') }}" class="btn btn-outline-primary">
    <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Featured') }}
  </a>
  <a href="{{ route('ahgmarketplace.browse') }}" class="btn btn-outline-secondary ms-2">{{ __('Browse Marketplace') }}</a>
</div>
@endsection

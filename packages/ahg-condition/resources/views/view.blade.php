{{--
  One condition check: what was recorded, its photos and the actions on it.
  Linked from the condition dashboard, the risk page and the reports dashboard.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@extends('theme::layouts.1col')

@php
  $reference = $conditionCheck->condition_check_reference ?: ($conditionCheck->condition_reference ?? ('#'.$conditionCheck->id));
  $rating = $conditionCheck->overall_condition ?: ($conditionCheck->condition_rating ?? null);
  $ratingColors = ['excellent' => 'success', 'good' => 'primary', 'fair' => 'info', 'poor' => 'warning', 'critical' => 'danger', 'unacceptable' => 'danger', 'unfit' => 'danger', 'pending' => 'secondary'];
  $isConass = ($conditionCheck->material_type ?? null) === 'conass';
@endphp

@section('title', __('Condition check :ref', ['ref' => $reference]))
@section('body-class', 'condition view')

@section('content')
<div class="container-fluid py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ url('/admin/condition') }}">{{ __('Condition') }}</a></li>
      @if($conditionCheck->object_slug)
        <li class="breadcrumb-item"><a href="{{ url('/'.$conditionCheck->object_slug) }}">{{ $conditionCheck->object_title ?: __('Record') }}</a></li>
      @endif
      <li class="breadcrumb-item active" aria-current="page">{{ $reference }}</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <h1 class="h3 mb-1"><i class="fas fa-clipboard-check me-2"></i>{{ __('Condition check :ref', ['ref' => $reference]) }}</h1>
      <div class="text-muted">{{ $conditionCheck->object_title ?: __('Untitled record') }}</div>
      <span class="badge bg-{{ $ratingColors[strtolower((string) $rating)] ?? 'secondary' }} mt-1">{{ \AhgCondition\Services\ConditionService::ratingLabel($rating) }}</span>
      @if($isConass)<span class="badge bg-info text-dark mt-1">{{ __('From ConAss') }}</span>@endif
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="{{ route('condition.export', $conditionCheck->id) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-1"></i>{{ __('Printable report') }}</a>
      @if(!$isConass)
        <a href="{{ route('condition.photos', $conditionCheck->id) }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-images me-1"></i>{{ __('Manage photos') }}</a>
      @endif
      @if($conditionCheck->object_slug)
        <a href="{{ route('condition.check', $conditionCheck->object_slug) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-history me-1"></i>{{ __('All checks for this record') }}</a>
      @endif
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-header"><h2 class="h5 mb-0">{{ __('Check details') }}</h2></div>
        <div class="card-body">
          @include('ahg-condition::partials._check-details', ['conditionCheck' => $conditionCheck])
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="h5 mb-0">{{ __('Photos') }}</h2>
          <span class="badge bg-secondary">{{ $photos->count() }}</span>
        </div>
        <div class="card-body">
          @if($photos->isEmpty())
            <p class="text-muted mb-0">{{ __('No photos on this check yet.') }}</p>
          @else
            <div class="row g-3">
              @foreach($photos as $photo)
                @php $marks = $photo->annotations ? count(json_decode($photo->annotations, true) ?: []) : 0; @endphp
                <div class="col-sm-6 col-md-4">
                  <div class="card h-100">
                    <a href="{{ route('condition.annotate', $photo->id) }}">
                      <img src="{{ \AhgCondition\Services\ConditionService::photoUrl($photo) }}" class="card-img-top" alt="{{ $photo->caption ?: ($photo->original_filename ?? __('Condition photo')) }}" style="height:160px;object-fit:cover">
                    </a>
                    <div class="card-body p-2 small">
                      <div>{{ $photo->caption ?: ($photo->original_filename ?? '') }}</div>
                      <div class="text-muted">{{ ucfirst((string) ($photo->photo_type ?? '')) }}@if($marks) - {{ trans_choice('{1} one mark|[2,*] :count marks', $marks, ['count' => $marks]) }}@endif</div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-header"><h2 class="h5 mb-0">{{ __('Summary') }}</h2></div>
        <ul class="list-group list-group-flush">
          <li class="list-group-item d-flex justify-content-between"><span>{{ __('Photos') }}</span><strong>{{ $stats['total_photos'] ?? 0 }}</strong></li>
          <li class="list-group-item d-flex justify-content-between"><span>{{ __('Marks on photos') }}</span><strong>{{ $stats['total_annotations'] ?? 0 }}</strong></li>
          <li class="list-group-item d-flex justify-content-between"><span>{{ __('Recorded') }}</span><span>{{ $conditionCheck->created_at ? substr((string) $conditionCheck->created_at, 0, 16) : '-' }}</span></li>
          @if($conditionCheck->updated_at)
            <li class="list-group-item d-flex justify-content-between"><span>{{ __('Last changed') }}</span><span>{{ substr((string) $conditionCheck->updated_at, 0, 16) }}</span></li>
          @endif
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection

{{--
  Printable condition report for one check. Print from the browser (or save
  as PDF from the print dialogue).

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@extends('theme::layouts.1col')

@php
  $reference = $conditionCheck->condition_check_reference ?: ($conditionCheck->condition_reference ?? ('#'.$conditionCheck->id));
@endphp

@section('title', __('Condition report :ref', ['ref' => $reference]))
@section('body-class', 'condition export-report')

@section('content')
<style>
  @media print {
    header, footer, nav, .no-print, #sidebar { display: none !important; }
    .report-photo { break-inside: avoid; }
  }
</style>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="{{ route('condition.view', $conditionCheck->id) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to the check') }}</a>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="fas fa-print me-1"></i>{{ __('Print') }}</button>
  </div>

  <h1 class="h3">{{ __('Condition report') }}</h1>
  <p class="lead mb-1">{{ $conditionCheck->object_title ?: __('Untitled record') }}</p>
  <p class="text-muted">{{ __('Reference') }}: {{ $reference }} - {{ __('Printed') }} {{ now()->format('Y-m-d H:i') }}</p>

  <section class="mb-4">
    <h2 class="h5 border-bottom pb-1">{{ __('Assessment') }}</h2>
    @include('ahg-condition::partials._check-details', ['conditionCheck' => $conditionCheck])
  </section>

  <section>
    <h2 class="h5 border-bottom pb-1">{{ __('Photographs') }} ({{ $stats['total_photos'] ?? $photos->count() }})</h2>
    @if($photos->isEmpty())
      <p class="text-muted">{{ __('No photographs were taken for this check.') }}</p>
    @else
      <div class="row g-3">
        @foreach($photos as $i => $photo)
          <figure class="col-6 report-photo mb-0">
            <img src="{{ \AhgCondition\Services\ConditionService::photoUrl($photo) }}" class="img-fluid border" alt="{{ $photo->caption ?: __('Condition photo :n', ['n' => $i + 1]) }}">
            <figcaption class="small mt-1">
              {{ __('Photo :n', ['n' => $i + 1]) }}: {{ $photo->caption ?: ucfirst((string) ($photo->photo_type ?? '')) }}
              @if($photo->annotations)
                @php $marks = json_decode($photo->annotations, true) ?: []; @endphp
                @if($marks)<span class="text-muted">- {{ trans_choice('{1} one marked area|[2,*] :count marked areas', count($marks), ['count' => count($marks)]) }}</span>@endif
              @endif
            </figcaption>
          </figure>
        @endforeach
      </div>
    @endif
  </section>
</div>
@endsection

{{--
  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems
  Email: johan@plainsailingisystems.co.za

  This file is part of Heratio.

  Heratio is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published by
  the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.
--}}
@extends('theme::layouts.1col')

@section('title', __('Annotate Condition Photo'))

@section('content')
@php
  // Sourced from the condition_photo_type taxonomy in ahg_dropdown (#1355)
  $photoTypes = $photoTypes ?? [];
  $photo = $photo ?? (object)[];
  $conditionCheck = $conditionCheck ?? (object)[];
  $annotations = $annotations ?? [];
  $canEdit = $canEdit ?? false;
  $imageUrl = $imageUrl ?? '';
  $photoId = $photo->id ?? 0;
@endphp

<div class="condition-check-header">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-2">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ url('/') }}">{{ __('Home') }}</a></li>
      @if(!empty($conditionCheck->object_slug))
        <li class="breadcrumb-item"><a href="{{ url('/'.$conditionCheck->object_slug) }}">{{ $conditionCheck->object_title ?: __('Record') }}</a></li>
      @endif
      @if(!empty($photo->condition_check_id))
        <li class="breadcrumb-item"><a href="{{ route('condition.photos', $photo->condition_check_id) }}">{{ __('Condition Photos') }}</a></li>
      @endif
      <li class="breadcrumb-item active">{{ __('Annotate') }}</li>
    </ol>
  </nav>

  <h1><i class="fas fa-draw-polygon me-2"></i>{{ __('Annotate Condition Photo') }}</h1>

  <div class="object-info">
    <strong>{{ $conditionCheck->identifier ?? '' }}</strong>
    @if(!empty($conditionCheck->object_title))
      - {{ $conditionCheck->object_title }}
    @endif
  </div>

  <div class="check-meta">
    <div class="meta-item">
      <span class="meta-label">{{ __('Photo Type') }}</span>
      <span class="meta-value"><span class="photo-type {{ $photo->photo_type ?? '' }}">{{ $photoTypes[$photo->photo_type ?? ''] ?? ($photo->photo_type ?? '') }}</span></span>
    </div>
    <div class="meta-item">
      <span class="meta-label">{{ __('Caption') }}</span>
      <span class="meta-value">{{ ($photo->caption ?? '') ?: __('No caption') }}</span>
    </div>
    @if(!empty($photo->created_at))
    <div class="meta-item">
      <span class="meta-label">{{ __('Uploaded') }}</span>
      <span class="meta-value">{{ \Carbon\Carbon::parse($photo->created_at)->format('j M Y H:i') }}</span>
    </div>
    @endif
    <div class="meta-item">
      <span class="meta-label">{{ __('Annotations') }}</span>
      <span class="meta-value" id="annotation-total">{{ count($annotations) }}</span>
    </div>
  </div>
</div>

<div class="row mb-3">
  <div class="col">
    @if(!empty($photo->condition_check_id))
      <a href="{{ route('condition.photos', $photo->condition_check_id) }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Photos') }}
      </a>
    @elseif(($photo->source_type ?? null) === 'report')
      <a href="{{ route('io.condition.show', $photo->source_id) }}#photos" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> {{ __('Back to the condition report') }}
      </a>
    @endif
    @if($canEdit)
      <button type="button" class="btn btn-primary" id="save-annotations"><i class="fas fa-save me-1"></i>{{ __('Save Annotations') }}</button>
    @endif
  </div>
</div>

<div class="row">
  <div class="col-lg-9">
    <div id="annotator-container" style="min-height: 500px;">
      @if($imageUrl)
        <img src="{{ $imageUrl }}" alt="{{ $photo->caption ?? '' }}" class="img-fluid">
      @endif
    </div>
  </div>

  <div class="col-lg-3">
    <div class="card">
      <div class="card-header">
        <i class="fas fa-info-circle me-1"></i> {{ __('Photo Details') }}
      </div>
      <div class="card-body">
        <p><strong>{{ __('Filename:') }}</strong><br>{{ ($photo->original_name ?? '') ?: (($photo->original_filename ?? '') ?: $photo->filename) }}</p>
        @if(!empty($photo->file_size))
          <p><strong>{{ __('Size:') }}</strong><br>{{ number_format($photo->file_size / 1024, 1) }} KB</p>
        @endif
        @if(!empty($photo->mime_type))
          <p><strong>{{ __('Type:') }}</strong><br>{{ $photo->mime_type }}</p>
        @endif
      </div>
    </div>
  </div>
</div>

<link rel="stylesheet" href="{{ asset('vendor/ahg-theme-b5/css/condition-annotator.css') }}?v={{ @filemtime(public_path('vendor/ahg-theme-b5/css/condition-annotator.css')) }}">
<script src="{{ asset('js/vendor/fabric.min.js') }}"></script>
<script src="{{ asset('vendor/ahg-theme-b5/js/condition-annotator.js') }}?v={{ @filemtime(public_path('vendor/ahg-theme-b5/js/condition-annotator.js')) }}"></script>
@if($imageUrl)
<script>
document.addEventListener('DOMContentLoaded', function () {
  var annotator = new ConditionAnnotator('annotator-container', {
    photoId: {{ (int) $photoId }},
    imageUrl: @json($imageUrl),
    readonly: {{ $canEdit ? 'false' : 'true' }},
    getUrl: @json(route('condition.annotation.get', [], false)),
    saveUrl: @json(route('condition.annotation.save', [], false))
  });
  var save = document.getElementById('save-annotations');
  if (save) {
    save.addEventListener('click', function () {
      annotator.save().then(function () {
        document.getElementById('annotation-total').textContent = annotator.toJSON().length;
      }, function () { /* the status line under the photo says what went wrong */ });
    });
  }
  window.addEventListener('beforeunload', function (e) { if (annotator.isDirty) e.preventDefault(); });
});
</script>
@endif
@endsection

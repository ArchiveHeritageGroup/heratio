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

@section('title', $site->name)

@section('content')
@php
  $siteNumber = $site->site_number ?: 'SITE-'.$site->id;
  $statusColors = ['protected' => 'success', 'proposed' => 'info', 'at_risk' => 'warning', 'destroyed' => 'danger'];
@endphp
<div class="container-fluid">
  <div class="row mb-4">
    <div class="col">
      <nav aria-label="{{ __('breadcrumb') }}">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="{{ route('nmmz.index') }}">NMMZ</a></li>
          <li class="breadcrumb-item"><a href="{{ route('nmmz.sites') }}">{{ __('Archaeological Sites') }}</a></li>
          <li class="breadcrumb-item active">{{ $siteNumber }}</li>
        </ol>
      </nav>
      <h1><i class="fas fa-map-marker-alt me-2"></i>{{ $site->name }}</h1>
    </div>
    <div class="col-auto">
      <a href="{{ route('nmmz.sites') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Sites') }}
      </a>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Site Details') }}</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Site Number') }}</dt>
            <dd class="col-sm-8">{{ $siteNumber }}</dd>

            <dt class="col-sm-4">{{ __('Name') }}</dt>
            <dd class="col-sm-8">{{ $site->name }}</dd>

            <dt class="col-sm-4">{{ __('Site Type') }}</dt>
            <dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', $site->site_type ?? '-')) }}</dd>

            <dt class="col-sm-4">{{ __('Period') }}</dt>
            <dd class="col-sm-8">{{ $site->period ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('Description') }}</dt>
            <dd class="col-sm-8">{!! nl2br(e($site->description ?? '-')) !!}</dd>

            <dt class="col-sm-4">{{ __('Research Potential') }}</dt>
            <dd class="col-sm-8">{{ ucfirst($site->research_potential ?? '-') }}</dd>
          </dl>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Location') }}</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Province') }}</dt>
            <dd class="col-sm-8">{{ $site->province ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('District') }}</dt>
            <dd class="col-sm-8">{{ $site->district ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('Location Description') }}</dt>
            <dd class="col-sm-8">{!! nl2br(e($site->location_description ?? '-')) !!}</dd>

            @if($site->gps_latitude && $site->gps_longitude)
              <dt class="col-sm-4">{{ __('GPS Coordinates') }}</dt>
              <dd class="col-sm-8">
                <code>{{ $site->gps_latitude }}, {{ $site->gps_longitude }}</code>
                <a href="https://www.google.com/maps?q={{ $site->gps_latitude }},{{ $site->gps_longitude }}" target="_blank" rel="noopener" class="ms-2">
                  <i class="fas fa-external-link-alt"></i> {{ __('View on Map') }}
                </a>
              </dd>
            @endif
          </dl>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Discovery Information') }}</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Discovery Date') }}</dt>
            <dd class="col-sm-8">{{ $site->discovery_date ? \Carbon\Carbon::parse($site->discovery_date)->format('j F Y') : '-' }}</dd>

            <dt class="col-sm-4">{{ __('Discovered By') }}</dt>
            <dd class="col-sm-8">{{ $site->discovered_by ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('Registered') }}</dt>
            <dd class="col-sm-8">{{ $site->created_at ? \Carbon\Carbon::parse($site->created_at)->format('j F Y') : '-' }}</dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Protection Status') }}</h5></div>
        <div class="card-body text-center">
          <span class="badge bg-{{ $statusColors[$site->protection_status] ?? 'secondary' }} fs-5 px-4 py-2">{{ ucfirst(str_replace('_', ' ', $site->protection_status ?? __('Unknown'))) }}</span>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('Record Info') }}</h5></div>
        <div class="card-body">
          <small class="text-muted">
            <p class="mb-1"><strong>{{ __('Created:') }}</strong> {{ $site->created_at ? \Carbon\Carbon::parse($site->created_at)->format('j M Y H:i') : '-' }}</p>
            <p class="mb-0"><strong>{{ __('Updated:') }}</strong> {{ $site->updated_at ? \Carbon\Carbon::parse($site->updated_at)->format('j M Y H:i') : '-' }}</p>
          </small>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

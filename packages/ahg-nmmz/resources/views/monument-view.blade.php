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

@section('title', $monument->name)

@section('content')
@php
  $monumentNumber = $monument->monument_number ?: 'MON-'.$monument->id;
  $conditionColors = ['excellent' => 'success', 'good' => 'info', 'fair' => 'warning', 'poor' => 'danger', 'critical' => 'dark'];
  $legalColors = ['gazetted' => 'success', 'provisional' => 'info', 'proposed' => 'warning', 'delisted' => 'danger'];
  $statusColors = ['active' => 'success', 'at_risk' => 'warning', 'destroyed' => 'danger'];
@endphp
<div class="container-fluid">
  <div class="row mb-4">
    <div class="col">
      <nav aria-label="{{ __('breadcrumb') }}">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="{{ route('nmmz.index') }}">NMMZ</a></li>
          <li class="breadcrumb-item"><a href="{{ route('nmmz.monuments') }}">{{ __('National Monuments') }}</a></li>
          <li class="breadcrumb-item active">{{ $monumentNumber }}</li>
        </ol>
      </nav>
      <h1><i class="fas fa-monument me-2"></i>{{ $monument->name }}</h1>
    </div>
    <div class="col-auto">
      <a href="{{ route('nmmz.monuments') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Monuments') }}
      </a>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Monument Details') }}</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Monument Number') }}</dt>
            <dd class="col-sm-8">{{ $monumentNumber }}</dd>

            <dt class="col-sm-4">{{ __('Name') }}</dt>
            <dd class="col-sm-8">{{ $monument->name }}</dd>

            <dt class="col-sm-4">{{ __('Category') }}</dt>
            <dd class="col-sm-8">{{ $monument->category_name ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('Description') }}</dt>
            <dd class="col-sm-8">{!! nl2br(e($monument->description ?? '-')) !!}</dd>

            <dt class="col-sm-4">{{ __('Historical Significance') }}</dt>
            <dd class="col-sm-8">{!! nl2br(e($monument->historical_significance ?? '-')) !!}</dd>
          </dl>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Location') }}</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Province') }}</dt>
            <dd class="col-sm-8">{{ $monument->province ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('District') }}</dt>
            <dd class="col-sm-8">{{ $monument->district ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('Location Description') }}</dt>
            <dd class="col-sm-8">{!! nl2br(e($monument->location_description ?? '-')) !!}</dd>

            @if($monument->gps_latitude && $monument->gps_longitude)
              <dt class="col-sm-4">{{ __('GPS Coordinates') }}</dt>
              <dd class="col-sm-8">
                <code>{{ $monument->gps_latitude }}, {{ $monument->gps_longitude }}</code>
                <a href="https://www.google.com/maps?q={{ $monument->gps_latitude }},{{ $monument->gps_longitude }}" target="_blank" rel="noopener" class="ms-2">
                  <i class="fas fa-external-link-alt"></i> {{ __('View on Map') }}
                </a>
              </dd>
            @endif
          </dl>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Inspection History') }}</h5></div>
        <div class="card-body p-0">
          @if($inspections->isEmpty())
            <div class="p-4 text-center text-muted">
              <p class="mb-0">{{ __('No inspection records available.') }}</p>
            </div>
          @else
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th>{{ __('Date') }}</th>
                  <th>{{ __('Inspector') }}</th>
                  <th>{{ __('Condition') }}</th>
                  <th>{{ __('Notes') }}</th>
                </tr>
              </thead>
              <tbody>
                @foreach($inspections as $insp)
                  <tr>
                    <td>{{ \Carbon\Carbon::parse($insp->inspection_date)->format('j M Y') }}</td>
                    <td>{{ $insp->inspector_name ?? '-' }}</td>
                    <td>
                      <span class="badge bg-{{ $conditionColors[$insp->condition_rating] ?? 'secondary' }}">{{ ucfirst($insp->condition_rating) }}</span>
                    </td>
                    <td>{{ \Illuminate\Support\Str::limit($insp->notes ?? '', 50, '') }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Legal Status') }}</h5></div>
        <div class="card-body text-center">
          <span class="badge bg-{{ $legalColors[$monument->legal_status] ?? 'secondary' }} fs-5 px-4 py-2">{{ ucfirst($monument->legal_status ?? __('Unknown')) }}</span>
          @if($monument->gazette_date)
            <p class="mt-2 mb-0 small text-muted">{{ __('Gazetted:') }} {{ \Carbon\Carbon::parse($monument->gazette_date)->format('j F Y') }}</p>
          @endif
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Condition & Protection') }}</h5></div>
        <div class="card-body">
          <div class="d-flex justify-content-between mb-2">
            <span>{{ __('Condition:') }}</span>
            <span class="badge bg-{{ $conditionColors[$monument->condition_rating] ?? 'secondary' }}">{{ ucfirst($monument->condition_rating ?? __('Unknown')) }}</span>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>{{ __('Status:') }}</span>
            <span class="badge bg-{{ $statusColors[$monument->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $monument->status ?? __('Unknown'))) }}</span>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>{{ __('Protection Level:') }}</span>
            <span>{{ ucfirst($monument->protection_level ?? '-') }}</span>
          </div>
          <div class="d-flex justify-content-between">
            <span>{{ __('Ownership:') }}</span>
            <span>{{ ucfirst($monument->ownership_type ?? '-') }}</span>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('Record Info') }}</h5></div>
        <div class="card-body">
          <small class="text-muted">
            <p class="mb-1"><strong>{{ __('Registered:') }}</strong> {{ $monument->created_at ? \Carbon\Carbon::parse($monument->created_at)->format('j M Y H:i') : '-' }}</p>
            <p class="mb-0"><strong>{{ __('Updated:') }}</strong> {{ $monument->updated_at ? \Carbon\Carbon::parse($monument->updated_at)->format('j M Y H:i') : '-' }}</p>
          </small>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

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

@section('title', __('NMMZ Reports'))

@section('content')
@php
  $reportCards = [
    ['icon' => 'fa-monument text-primary', 'title' => __('National Monuments Report'), 'text' => __('Summary of all registered national monuments, their status and condition.'), 'route' => 'nmmz.monuments'],
    ['icon' => 'fa-vase text-info', 'title' => __('Antiquities Inventory'), 'text' => __('Complete inventory of registered antiquities with provenance information.'), 'route' => 'nmmz.antiquities'],
    ['icon' => 'fa-file-export text-warning', 'title' => __('Export Permits Summary'), 'text' => __('Summary of export permit applications and their statuses.'), 'route' => 'nmmz.permits'],
    ['icon' => 'fa-map-marker-alt text-success', 'title' => __('Archaeological Sites Report'), 'text' => __('Overview of archaeological sites and their protection status.'), 'route' => 'nmmz.sites'],
    ['icon' => 'fa-clipboard-check text-danger', 'title' => __('HIA Summary Report'), 'text' => __('Heritage Impact Assessments summary and outcomes.'), 'route' => 'nmmz.hia'],
    ['icon' => 'fa-chart-bar text-secondary', 'title' => __('Compliance Overview'), 'text' => __('Overall compliance status and pending actions summary.'), 'route' => 'nmmz.index'],
  ];
@endphp
<div class="container-fluid">
  <div class="row mb-4">
    <div class="col">
      <nav aria-label="{{ __('breadcrumb') }}">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="{{ route('nmmz.index') }}">NMMZ</a></li>
          <li class="breadcrumb-item active">{{ __('Reports') }}</li>
        </ol>
      </nav>
      <h1><i class="fas fa-file-alt me-2"></i>{{ __('NMMZ Reports') }}</h1>
      <p class="text-muted">{{ __('Compliance and status reports') }}</p>
    </div>
  </div>

  <div class="row">
    @foreach($reportCards as $card)
      <div class="col-md-4 mb-4">
        <div class="card h-100">
          <div class="card-body text-center">
            <i class="fas {{ $card['icon'] }} fa-3x mb-3"></i>
            <h5>{{ $card['title'] }}</h5>
            <p class="text-muted small">{{ $card['text'] }}</p>
            <a class="btn btn-outline-primary" href="{{ route($card['route']) }}">
              <i class="fas fa-list me-1"></i> {{ __('Open') }}
            </a>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>
@endsection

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

@section('title', $antiquity->name)

@section('content')
@php
  $registrationNumber = $antiquity->registration_number ?: 'ANT-'.$antiquity->id;
  $statusColors = ['in_collection' => 'success', 'on_loan' => 'info', 'missing' => 'danger', 'exported' => 'warning'];
  $conditionColors = ['excellent' => 'success', 'good' => 'info', 'fair' => 'warning', 'poor' => 'danger', 'fragmentary' => 'dark'];
@endphp
<div class="container-fluid">
  <div class="row mb-4">
    <div class="col">
      <nav aria-label="{{ __('breadcrumb') }}">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="{{ route('nmmz.index') }}">NMMZ</a></li>
          <li class="breadcrumb-item"><a href="{{ route('nmmz.antiquities') }}">{{ __('Antiquities') }}</a></li>
          <li class="breadcrumb-item active">{{ $registrationNumber }}</li>
        </ol>
      </nav>
      <h1><i class="fas fa-vase me-2"></i>{{ $antiquity->name }}</h1>
    </div>
    <div class="col-auto">
      <a href="{{ route('nmmz.antiquities') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Antiquities') }}
      </a>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Object Details') }}</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Registration Number') }}</dt>
            <dd class="col-sm-8">{{ $registrationNumber }}</dd>

            <dt class="col-sm-4">{{ __('Name') }}</dt>
            <dd class="col-sm-8">{{ $antiquity->name }}</dd>

            <dt class="col-sm-4">{{ __('Object Type') }}</dt>
            <dd class="col-sm-8">{{ ucfirst($antiquity->object_type ?? '-') }}</dd>

            <dt class="col-sm-4">{{ __('Material') }}</dt>
            <dd class="col-sm-8">{{ $antiquity->material ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('Description') }}</dt>
            <dd class="col-sm-8">{!! nl2br(e($antiquity->description ?? '-')) !!}</dd>

            <dt class="col-sm-4">{{ __('Dimensions') }}</dt>
            <dd class="col-sm-8">{{ $antiquity->dimensions ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('Estimated Age') }}</dt>
            <dd class="col-sm-8">{{ $antiquity->estimated_age_years ? __(':count years', ['count' => $antiquity->estimated_age_years]) : '-' }}</dd>
          </dl>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Provenance') }}</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Provenance/History') }}</dt>
            <dd class="col-sm-8">{!! nl2br(e($antiquity->provenance ?? '-')) !!}</dd>

            <dt class="col-sm-4">{{ __('Find Location') }}</dt>
            <dd class="col-sm-8">{{ $antiquity->find_location ?? '-' }}</dd>
          </dl>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Current Status') }}</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Current Location') }}</dt>
            <dd class="col-sm-8">{{ $antiquity->current_location ?? '-' }}</dd>

            <dt class="col-sm-4">{{ __('Estimated Value') }}</dt>
            <dd class="col-sm-8">{{ $antiquity->estimated_value ? '$'.number_format($antiquity->estimated_value, 2) : '-' }}</dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Status') }}</h5></div>
        <div class="card-body text-center">
          <div class="mb-3">
            <span class="badge bg-{{ $statusColors[$antiquity->status] ?? 'secondary' }} fs-5 px-4 py-2">{{ ucfirst(str_replace('_', ' ', $antiquity->status ?? __('Unknown'))) }}</span>
          </div>
          <div>
            <small class="text-muted">{{ __('Condition:') }}</small><br>
            <span class="badge bg-{{ $conditionColors[$antiquity->condition_rating] ?? 'secondary' }}">{{ ucfirst($antiquity->condition_rating ?? __('Unknown')) }}</span>
          </div>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Export Control') }}</h5></div>
        <div class="card-body">
          <p class="small text-muted mb-3">{{ __('Antiquities require an export permit before they may leave the country.') }}</p>
          <a href="{{ route('nmmz.permit.create', ['antiquity_id' => $antiquity->id]) }}" class="btn btn-outline-primary btn-sm w-100">
            <i class="fas fa-file-export me-1"></i> {{ __('Apply for Export Permit') }}
          </a>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('Record Info') }}</h5></div>
        <div class="card-body">
          <small class="text-muted">
            <p class="mb-1"><strong>{{ __('Created:') }}</strong> {{ $antiquity->created_at ? \Carbon\Carbon::parse($antiquity->created_at)->format('j M Y H:i') : '-' }}</p>
            <p class="mb-0"><strong>{{ __('Updated:') }}</strong> {{ $antiquity->updated_at ? \Carbon\Carbon::parse($antiquity->updated_at)->format('j M Y H:i') : '-' }}</p>
          </small>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

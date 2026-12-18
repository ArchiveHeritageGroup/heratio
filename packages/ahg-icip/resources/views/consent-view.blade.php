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

@section('title', __('Consent Record'))

@section('content')
@php
    $d = fn ($v, $f = 'j M Y') => $v ? \Illuminate\Support\Carbon::parse($v)->format($f) : '-';
    $words = fn ($v) => ucwords(str_replace('_', ' ', (string) $v));
    $statusClasses = ['full_consent' => 'bg-success', 'conditional_consent' => 'bg-info', 'restricted_consent' => 'bg-info', 'pending_consultation' => 'bg-warning text-dark', 'consultation_in_progress' => 'bg-warning text-dark', 'denied' => 'bg-danger', 'not_required' => 'bg-light text-dark'];
    $scopeArray = $consent->consent_scope ? (json_decode($consent->consent_scope, true) ?: []) : [];
    $expired = $consent->consent_expiry_date && \Illuminate\Support\Carbon::parse($consent->consent_expiry_date)->endOfDay()->isPast();
    $doc = (string) $consent->consent_document_path;
    $docUrl = preg_match('#^https?://#i', $doc) || str_starts_with($doc, '/') ? $doc : null;
@endphp
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.dashboard') }}">ICIP</a></li>
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.consent-list') }}">{{ __('Consent Records') }}</a></li>
            <li class="breadcrumb-item active">{{ __('View Consent') }}</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h1><i class="fas fa-file-signature me-2"></i>{{ __('Consent Record') }}</h1>
            <p class="text-muted mb-0">{{ $consent->object_title ?? __('Untitled') }}</p>
        </div>
        <a href="{{ route('ahgicip.consent-edit', ['id' => $consent->id]) }}" class="btn atom-btn-outline-success"><i class="fas fa-pencil-alt me-1"></i>{{ __('Edit') }}</a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">{{ __('Consent Status') }}</h5>
                        <span class="badge {{ $statusClasses[$consent->consent_status] ?? 'bg-secondary' }} fs-6">{{ __($statusOptions[$consent->consent_status] ?? $words($consent->consent_status)) }}</span>
                    </div>
                    <div class="text-end">
                        @if($consent->consent_date)<small class="text-muted">{{ __('Granted:') }}</small> <strong>{{ $d($consent->consent_date) }}</strong>@endif
                        @if($consent->consent_expiry_date)
                            <br><small class="text-muted">{{ __('Expires:') }}</small>
                            <strong class="{{ $expired ? 'text-danger' : '' }}">{{ $d($consent->consent_expiry_date) }}@if($expired) <span class="badge bg-danger">{{ __('Expired') }}</span>@endif</strong>
                        @endif
                    </div>
                </div>
            </div>

            @if($scopeArray)
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Consent Scope') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        @foreach($scopeOptions as $value => $label)
                            <div class="col-md-6 mb-1">
                                @if(in_array($value, $scopeArray, true))<i class="fas fa-check-circle text-success me-2"></i>@else<i class="far fa-times-circle text-muted me-2"></i>@endif{{ __($label) }}
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            @foreach(['conditions' => 'Conditions', 'restrictions' => 'Restrictions', 'notes' => 'Notes'] as $field => $heading)
                @if($consent->{$field})
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0">{{ __($heading) }}</h5></div>
                    <div class="card-body">{!! nl2br(e($consent->{$field})) !!}</div>
                </div>
                @endif
            @endforeach
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Details') }}</h5></div>
                <div class="card-body">
                    <dl class="mb-0">
                        <dt>{{ __('Information Object') }}</dt>
                        <dd>@if($consent->slug)<a href="{{ route('ahgicip.object-icip', ['slug' => $consent->slug]) }}">{{ $consent->object_title ?? __('Untitled') }}</a>@else {{ __('ID:') }} {{ $consent->information_object_id }} @endif</dd>
                        <dt>{{ __('Community') }}</dt>
                        <dd>@if($consent->community_id)<a href="{{ route('ahgicip.community-view', ['id' => $consent->community_id]) }}">{{ $consent->community_name }}</a>@else<span class="text-muted">{{ __('Not specified') }}</span>@endif</dd>
                        @if($consent->consent_granted_by)<dt>{{ __('Granted By') }}</dt><dd>{{ $consent->consent_granted_by }}</dd>@endif
                        @if($doc !== '')
                            <dt>{{ __('Document') }}</dt>
                            <dd>@if($docUrl)<a href="{{ $docUrl }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf me-1"></i>{{ __('View Document') }}</a>@else{{ $doc }}@endif</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Actions') }}</h5></div>
                <div class="card-body">
                    @if($consent->slug)<a href="{{ route('ahgicip.object-icip', ['slug' => $consent->slug]) }}" class="btn atom-btn-white w-100 mb-2"><i class="fas fa-archive me-1"></i>{{ __('View ICIP Summary') }}</a>@endif
                    <a href="{{ route('ahgicip.consultation-edit', ['object_id' => $consent->information_object_id]) }}" class="btn atom-btn-white w-100"><i class="fas fa-comments me-1"></i>{{ __('Log Consultation') }}</a>
                </div>
            </div>
            <div class="card mt-4">
                <div class="card-body small text-muted">
                    <p class="mb-1"><strong>{{ __('Created:') }}</strong> {{ $d($consent->created_at, 'j M Y H:i') }}</p>
                    <p class="mb-0"><strong>{{ __('Last Updated:') }}</strong> {{ $d($consent->updated_at, 'j M Y H:i') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

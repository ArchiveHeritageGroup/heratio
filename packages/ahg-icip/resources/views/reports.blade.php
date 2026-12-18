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

@section('title', __('ICIP Reports'))

@section('content')
@php
    $statusClasses = ['not_required' => 'bg-secondary', 'pending_consultation' => 'bg-warning', 'consultation_in_progress' => 'bg-info', 'conditional_consent' => 'bg-primary', 'full_consent' => 'bg-success', 'restricted_consent' => 'bg-info', 'denied' => 'bg-danger', 'unknown' => 'bg-secondary'];
    $total = collect($consentByStatus)->sum('count');
    $statusOptions = $statusOptions ?? [];
@endphp
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.dashboard') }}">ICIP</a></li>
            <li class="breadcrumb-item active">{{ __('Reports') }}</li>
        </ol>
    </nav>
    <h1 class="mb-4"><i class="fas fa-chart-line me-2"></i>{{ __('ICIP Reports') }}</h1>

    @unless($tablesExist)
        <div class="alert alert-warning">{{ __('The ICIP tables are not installed, so there is nothing to report yet.') }}</div>
    @endunless

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Overview Statistics') }}</h5></div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3 mb-3"><div class="display-5 text-primary">{{ number_format($stats['total_icip_objects'] ?? 0) }}</div><div class="text-muted">{{ __('Records with ICIP') }}</div></div>
                        <div class="col-md-3 mb-3"><div class="display-5 text-success">{{ number_format($stats['total_communities'] ?? 0) }}</div><div class="text-muted">{{ __('Communities') }}</div></div>
                        <div class="col-md-3 mb-3"><div class="display-5 text-info">{{ number_format($stats['tk_labels_applied'] ?? 0) }}</div><div class="text-muted">{{ __('TK Labels') }}</div></div>
                        <div class="col-md-3 mb-3"><div class="display-5 text-warning">{{ number_format($stats['active_restrictions'] ?? 0) }}</div><div class="text-muted">{{ __('Active Restrictions') }}</div></div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Consent Status Distribution') }}</h5></div>
                <div class="card-body">
                    @if(count($consentByStatus) === 0)
                        <p class="text-muted mb-0">{{ __('No consent records yet') }}</p>
                    @else
                        @foreach($consentByStatus as $status)
                            @php $percent = $total > 0 ? round(($status->count / $total) * 100) : 0; @endphp
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>{{ __($statusOptions[$status->consent_status] ?? ucwords(str_replace('_', ' ', (string) $status->consent_status))) }}</span>
                                    <span>{{ $status->count }} ({{ $percent }}%)</span>
                                </div>
                                <div class="progress" style="height: 10px;"><div class="progress-bar {{ $statusClasses[$status->consent_status] ?? 'bg-secondary' }}" role="progressbar" style="width: {{ $percent }}%"></div></div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Records by Community') }}</h5></div>
                <div class="card-body p-0">
                    @if(count($recordsByCommunity) === 0)
                        <div class="p-4 text-center text-muted">{{ __('No community records yet') }}</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light"><tr><th>{{ __('Community') }}</th><th>{{ __('State') }}</th><th>{{ __('Records') }}</th><th></th></tr></thead>
                                <tbody>
                                    @foreach($recordsByCommunity as $community)
                                        <tr>
                                            <td><a href="{{ route('ahgicip.community-view', ['id' => $community->id]) }}">{{ $community->name }}</a></td>
                                            <td>@if($community->state_territory)<span class="badge bg-secondary">{{ $community->state_territory }}</span>@endif</td>
                                            <td><strong>{{ $community->record_count }}</strong></td>
                                            <td><a href="{{ route('ahgicip.report-community', ['id' => $community->id]) }}" class="btn btn-sm atom-btn-white">{{ __('View Report') }}</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Available Reports') }}</h5></div>
                <div class="list-group list-group-flush">
                    <a href="{{ route('ahgicip.report-pending') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-history text-warning me-2"></i>{{ __('Pending Consultation') }}</span>
                        <span class="badge bg-warning text-dark">{{ $stats['pending_consultations'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('ahgicip.report-expiry') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-calendar-times text-danger me-2"></i>{{ __('Expiring Consents') }}</span>
                        <span class="badge bg-danger">{{ $stats['expiring_consents'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('ahgicip.consultations', ['status' => 'follow_up_required']) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-bell text-info me-2"></i>{{ __('Follow-ups Due') }}</span>
                        <span class="badge bg-info">{{ $stats['follow_ups_due'] ?? 0 }}</span>
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Quick Metrics') }}</h5></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="d-flex justify-content-between py-2 border-bottom"><span>{{ __('Pending Consultations') }}</span><strong class="text-warning">{{ $stats['pending_consultations'] ?? 0 }}</strong></li>
                        <li class="d-flex justify-content-between py-2 border-bottom"><span>{{ __('Expiring Consents (90 days)') }}</span><strong class="text-danger">{{ $stats['expiring_consents'] ?? 0 }}</strong></li>
                        <li class="d-flex justify-content-between py-2 border-bottom"><span>{{ __('TK Labels Applied') }}</span><strong class="text-info">{{ $stats['tk_labels_applied'] ?? 0 }}</strong></li>
                        <li class="d-flex justify-content-between py-2"><span>{{ __('Active Restrictions') }}</span><strong class="text-secondary">{{ $stats['active_restrictions'] ?? 0 }}</strong></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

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

@section('title', __('Community Report') . ': ' . $community->name)

@section('content')
@php
    $d = fn ($v, $f = 'j M Y') => $v ? \Illuminate\Support\Carbon::parse($v)->format($f) : '-';
    $words = fn ($v) => ucwords(str_replace('_', ' ', (string) $v));
    $consentClasses = ['full_consent' => 'bg-success', 'conditional_consent' => 'bg-info', 'restricted_consent' => 'bg-info', 'pending_consultation' => 'bg-warning text-dark', 'consultation_in_progress' => 'bg-warning text-dark', 'denied' => 'bg-danger'];
    $consultClasses = ['completed' => 'bg-success', 'scheduled' => 'bg-info', 'follow_up_required' => 'bg-warning text-dark'];
@endphp
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.dashboard') }}">ICIP</a></li>
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.reports') }}">{{ __('Reports') }}</a></li>
            <li class="breadcrumb-item active">{{ $community->name }}</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h1><i class="fas fa-users me-2"></i>{{ $community->name }}</h1>
            <p class="text-muted mb-0">{{ $states[$community->state_territory] ?? $community->state_territory }}@if($community->language_group) - {{ $community->language_group }}@endif</p>
        </div>
        <a href="{{ route('ahgicip.community-view', ['id' => $community->id]) }}" class="btn atom-btn-white"><i class="fas fa-eye me-1"></i>{{ __('View Community') }}</a>
    </div>

    <div class="row mb-4 text-center">
        <div class="col-md-3"><div class="card"><div class="card-body"><div class="display-6 text-primary">{{ count($consents) }}</div><div class="text-muted">{{ __('Consent Records') }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><div class="display-6 text-success">{{ count($consultations) }}</div><div class="text-muted">{{ __('Consultations') }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><div class="display-6 text-warning">{{ count($notices) }}</div><div class="text-muted">{{ __('Cultural Notices') }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><div class="display-6 text-info">{{ count($labels) }}</div><div class="text-muted">{{ __('TK Labels') }}</div></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Consent Records') }}</h5></div>
        <div class="card-body p-0">
            @if(count($consents) === 0)
                <div class="p-4 text-center text-muted">{{ __('No consent records linked to this community') }}</div>
            @else
                <div class="table-responsive"><table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>{{ __('Record') }}</th><th>{{ __('Status') }}</th><th>{{ __('Consent Date') }}</th><th>{{ __('Expiry') }}</th></tr></thead>
                    <tbody>
                        @foreach($consents as $consent)
                            <tr>
                                <td>@if($consent->slug)<a href="{{ route('ahgicip.object-icip', ['slug' => $consent->slug]) }}">{{ $consent->object_title ?? __('Untitled') }}</a>@else{{ $consent->object_title ?? __('Untitled') }}@endif</td>
                                <td><span class="badge {{ $consentClasses[$consent->consent_status] ?? 'bg-secondary' }}">{{ __($statusOptions[$consent->consent_status] ?? $words($consent->consent_status)) }}</span></td>
                                <td>{{ $d($consent->consent_date) }}</td>
                                <td>{{ $d($consent->consent_expiry_date) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Consultation History') }}</h5></div>
        <div class="card-body p-0">
            @if(count($consultations) === 0)
                <div class="p-4 text-center text-muted">{{ __('No consultations recorded') }}</div>
            @else
                <div class="table-responsive"><table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Method') }}</th><th>{{ __('Summary') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>
                        @foreach($consultations as $consultation)
                            <tr>
                                <td><a href="{{ route('ahgicip.consultation-view', ['id' => $consultation->id]) }}">{{ $d($consultation->consultation_date) }}</a></td>
                                <td>{{ __($words($consultation->consultation_type)) }}</td>
                                <td>{{ __($words($consultation->consultation_method)) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit((string) $consultation->summary, 80) }}</td>
                                <td><span class="badge {{ $consultClasses[$consultation->status] ?? 'bg-secondary' }}">{{ __($words($consultation->status)) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">{{ __('Cultural Notices') }}</h5></div>
                @if(count($notices) === 0)
                    <div class="card-body text-center text-muted">{{ __('No cultural notices') }}</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach($notices as $notice)
                            <li class="list-group-item"><strong>{{ $notice->notice_name }}</strong><br><small class="text-muted">{{ $notice->object_title ?? __('Untitled') }}</small></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">{{ __('TK Labels') }}</h5></div>
                @if(count($labels) === 0)
                    <div class="card-body text-center text-muted">{{ __('No TK labels') }}</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach($labels as $label)
                            <li class="list-group-item"><span class="badge bg-secondary me-2">{{ strtoupper((string) $label->code) }}</span>{{ $label->label_name }}<br><small class="text-muted">{{ $label->object_title ?? __('Untitled') }}</small></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

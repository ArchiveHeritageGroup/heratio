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

@section('title', $community->name)

@section('content')
@php
    $d = fn ($v, $f = 'j M Y') => $v ? \Illuminate\Support\Carbon::parse($v)->format($f) : '-';
    $words = fn ($v) => ucwords(str_replace('_', ' ', (string) $v));
    $consentClasses = ['full_consent' => 'bg-success', 'conditional_consent' => 'bg-info', 'restricted_consent' => 'bg-info', 'pending_consultation' => 'bg-warning text-dark', 'consultation_in_progress' => 'bg-warning text-dark', 'denied' => 'bg-danger'];
    $consultClasses = ['completed' => 'bg-success', 'scheduled' => 'bg-info', 'follow_up_required' => 'bg-warning text-dark'];
    $altNames = $community->alternate_names ? (json_decode($community->alternate_names, true) ?: []) : [];
@endphp
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.dashboard') }}">ICIP</a></li>
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.communities') }}">{{ __('Communities') }}</a></li>
            <li class="breadcrumb-item active">{{ $community->name }}</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h1><i class="fas fa-users me-2"></i>{{ $community->name }}</h1>
            @if($community->self_identified_term)<p class="text-muted mb-1">{{ $community->self_identified_term }}</p>@endif
            @unless($community->is_active)<span class="badge bg-secondary">{{ __('Inactive') }}</span>@endunless
        </div>
        <div>
            <a href="{{ route('ahgicip.community-edit', ['id' => $id]) }}" class="btn atom-btn-outline-success"><i class="fas fa-pencil-alt me-1"></i>{{ __('Edit') }}</a>
            <a href="{{ route('ahgicip.community-edit', ['id' => $id]) }}#stewards" class="btn atom-btn-white">{{ __('Stewards') }}</a>
            <a href="{{ route('ahgicip.report-community', ['id' => $id]) }}" class="btn atom-btn-white"><i class="fas fa-chart-line me-1"></i>{{ __('Full Report') }}</a>
            @if(\AhgCore\Services\AclService::hasPermission(auth()->id(), 'delete'))
                <form method="POST" action="{{ route('ahgicip.community-delete') }}" class="d-inline" onsubmit="return confirm(@js(__('Are you sure you want to delete :name?', ['name' => $community->name])));">
                    @csrf
                    <input type="hidden" name="id" value="{{ $id }}">
                    <button type="submit" class="btn atom-btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('Delete') }}</button>
                </form>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Community Information') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <dl>
                                <dt>{{ __('Language Group') }}</dt><dd>{{ $community->language_group ?: '-' }}</dd>
                                <dt>{{ __('Region') }}</dt><dd>{{ $community->region ?: '-' }}</dd>
                                <dt>{{ __('State/Territory') }}</dt>
                                <dd>@if($community->state_territory)<span class="badge bg-secondary">{{ $community->state_territory }}</span> {{ $states[$community->state_territory] ?? '' }}@else - @endif</dd>
                            </dl>
                        </div>
                        <div class="col-md-6">
                            @if($altNames)<dl><dt>{{ __('Alternate Names') }}</dt><dd>{{ implode(', ', $altNames) }}</dd></dl>@endif
                            @if($community->native_title_reference)<dl><dt>{{ __('Native Title Reference') }}</dt><dd>{{ $community->native_title_reference }}</dd></dl>@endif
                        </div>
                    </div>
                    @if($community->care_statement)
                        <h6 class="mt-2">{{ __('CARE Statement') }}</h6>
                        <p>{!! nl2br(e($community->care_statement)) !!}</p>
                    @endif
                    @if($community->notes)
                        <h6 class="mt-2">{{ __('Notes') }}</h6>
                        <p class="mb-0">{!! nl2br(e($community->notes)) !!}</p>
                    @endif
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Recent Consent Records') }}</h5><span class="badge bg-primary">{{ count($consents) }}</span>
                </div>
                <div class="card-body p-0">
                    @if(count($consents) === 0)
                        <div class="p-4 text-center text-muted">{{ __('No consent records linked to this community') }}</div>
                    @else
                        <div class="table-responsive"><table class="table table-hover mb-0">
                            <thead class="table-light"><tr><th>{{ __('Record') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th></tr></thead>
                            <tbody>
                                @foreach($consents as $consent)
                                    <tr>
                                        <td><a href="{{ route('ahgicip.consent-view', ['id' => $consent->id]) }}">{{ $consent->object_title ?? __('Untitled') }}</a></td>
                                        <td><span class="badge {{ $consentClasses[$consent->consent_status] ?? 'bg-secondary' }}">{{ __($words($consent->consent_status)) }}</span></td>
                                        <td>{{ $d($consent->consent_date) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Recent Consultations') }}</h5><span class="badge bg-primary">{{ count($consultations) }}</span>
                </div>
                <div class="card-body p-0">
                    @if(count($consultations) === 0)
                        <div class="p-4 text-center text-muted">{{ __('No consultations recorded') }}</div>
                    @else
                        <div class="table-responsive"><table class="table table-hover mb-0">
                            <thead class="table-light"><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Summary') }}</th><th>{{ __('Status') }}</th></tr></thead>
                            <tbody>
                                @foreach($consultations as $consultation)
                                    <tr>
                                        <td><a href="{{ route('ahgicip.consultation-view', ['id' => $consultation->id]) }}">{{ $d($consultation->consultation_date) }}</a></td>
                                        <td>{{ __($words($consultation->consultation_type)) }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit((string) $consultation->summary, 50) }}</td>
                                        <td><span class="badge {{ $consultClasses[$consultation->status] ?? 'bg-secondary' }}">{{ __($words($consultation->status)) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Contact Information') }}</h5></div>
                <div class="card-body">
                    @if($community->contact_name)<p class="mb-2"><i class="fas fa-user me-2 text-muted"></i><strong>{{ $community->contact_name }}</strong></p>@endif
                    @if($community->contact_email)<p class="mb-2"><i class="fas fa-envelope me-2 text-muted"></i><a href="mailto:{{ $community->contact_email }}">{{ $community->contact_email }}</a></p>@endif
                    @if($community->contact_phone)<p class="mb-2"><i class="fas fa-phone me-2 text-muted"></i><a href="tel:{{ $community->contact_phone }}">{{ $community->contact_phone }}</a></p>@endif
                    @if($community->contact_address)<p class="mb-0"><i class="fas fa-map-marker-alt me-2 text-muted"></i>{!! nl2br(e($community->contact_address)) !!}</p>@endif
                    @if(! $community->contact_name && ! $community->contact_email && ! $community->contact_phone && ! $community->contact_address)
                        <p class="text-muted mb-0">{{ __('No contact information recorded') }}</p>
                    @endif
                </div>
            </div>

            @if($community->prescribed_body_corporate)
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Prescribed Body Corporate') }}</h5></div>
                <div class="card-body">
                    <p class="mb-2"><strong>{{ $community->prescribed_body_corporate }}</strong></p>
                    @if($community->pbc_contact_email)<p class="mb-0"><i class="fas fa-envelope me-2 text-muted"></i><a href="mailto:{{ $community->pbc_contact_email }}">{{ $community->pbc_contact_email }}</a></p>@endif
                </div>
            </div>
            @endif

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Actions') }}</h5></div>
                <div class="card-body">
                    <a href="{{ route('ahgicip.consent-edit') }}" class="btn atom-btn-white w-100 mb-2"><i class="fas fa-file-signature me-1"></i>{{ __('Add Consent Record') }}</a>
                    <a href="{{ route('ahgicip.consultation-edit') }}" class="btn atom-btn-white w-100 mb-2"><i class="fas fa-comments me-1"></i>{{ __('Log Consultation') }}</a>
                    <a href="{{ route('ahgicip.report-community', ['id' => $id]) }}" class="btn atom-btn-white w-100"><i class="fas fa-chart-line me-1"></i>{{ __('View Full Report') }}</a>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-body small text-muted">
                    <p class="mb-1"><strong>{{ __('Created:') }}</strong> {{ $d($community->created_at, 'j M Y H:i') }}</p>
                    <p class="mb-0"><strong>{{ __('Last Updated:') }}</strong> {{ $d($community->updated_at, 'j M Y H:i') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

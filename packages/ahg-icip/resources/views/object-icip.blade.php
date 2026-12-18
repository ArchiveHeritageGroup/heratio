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

@section('title', __('Indigenous cultural & IP'))

@section('content')
@php
    $words = fn ($v) => ucwords(str_replace('_', ' ', (string) $v));
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('j M Y') : '-';
    $consentClasses = ['full_consent' => 'bg-success', 'conditional_consent' => 'bg-info', 'restricted_consent' => 'bg-info', 'pending_consultation' => 'bg-warning text-dark', 'consultation_in_progress' => 'bg-warning text-dark', 'denied' => 'bg-danger', 'not_required' => 'bg-light text-dark'];
    $noticeStyles = ['critical' => ['alert-danger', 'fa-exclamation-triangle text-danger'], 'warning' => ['alert-warning', 'fa-exclamation-circle text-warning']];
    $consents = collect($consents);
    $latest = $consents->first();
    $latestExpired = $latest && $latest->consent_expiry_date && \Illuminate\Support\Carbon::parse($latest->consent_expiry_date)->endOfDay()->isPast();
    $tabs = [
        ['ahgicip.object-consent', 'Consent', count($consents)],
        ['ahgicip.object-notices', 'Notices', count($notices)],
        ['ahgicip.object-labels', 'TK Labels', count($labels)],
        ['ahgicip.object-restrictions', 'Restrictions', count($restrictions)],
        ['ahgicip.object-consultations', 'Consultations', count($consultations)],
    ];
@endphp
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ url('/'.$object->slug) }}">{{ $object->title ?? $object->identifier ?? __('Record') }}</a></li>
            <li class="breadcrumb-item active">{{ __('Indigenous cultural & IP') }}</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h1><i class="fas fa-hands me-2"></i>{{ __('Indigenous cultural & IP') }}</h1>
            <p class="text-muted mb-0">{{ $object->title ?? __('Untitled') }}</p>
        </div>
        <a href="{{ url('/'.$object->slug) }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to record') }}</a>
    </div>

    @if(session('notice') || session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('notice') ?? session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button></div>
    @endif

    @if($summary && $summary->has_icip_content)
        <div class="alert alert-warning">
            <div class="mb-2"><i class="fas fa-exclamation-triangle me-2"></i><strong>{{ __('This record has ICIP content') }}</strong></div>
            <div class="row text-center">
                <div class="col-3"><div class="fs-4">{{ $summary->consent_status ? __($statusOptions[$summary->consent_status] ?? $words($summary->consent_status)) : __('Unknown') }}</div><div class="text-muted small">{{ __('Consent Status') }}</div></div>
                <div class="col-3"><div class="fs-4">{{ $summary->cultural_notice_count ?? 0 }}</div><div class="text-muted small">{{ __('Cultural Notices') }}</div></div>
                <div class="col-3"><div class="fs-4">{{ $summary->tk_label_count ?? 0 }}</div><div class="text-muted small">{{ __('TK Labels') }}</div></div>
                <div class="col-3"><div class="fs-4">{{ $summary->restriction_count ?? 0 }}</div><div class="text-muted small">{{ __('Restrictions') }}</div></div>
            </div>
            @if($summary->requires_acknowledgement)<div class="mt-2"><i class="fas fa-exclamation-circle me-2"></i>{{ __('This record requires user acknowledgement before viewing.') }}</div>@endif
            @if($summary->blocks_access)<div class="mt-2"><i class="fas fa-lock me-2"></i>{{ __('Access to this record is blocked by cultural notices.') }}</div>@endif
        </div>
    @else
        <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No ICIP content has been recorded for this item yet.') }}</div>
    @endif

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item"><a class="nav-link active" href="{{ route('ahgicip.object-icip', ['slug' => $object->slug]) }}">{{ __('Overview') }}</a></li>
        @foreach($tabs as [$routeName, $label, $count])
            <li class="nav-item"><a class="nav-link" href="{{ route($routeName, ['slug' => $object->slug]) }}">{{ __($label) }} <span class="badge bg-secondary">{{ $count }}</span></a></li>
        @endforeach
    </ul>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Consent Status') }}</h5>
                    <a href="{{ route('ahgicip.object-consent', ['slug' => $object->slug]) }}" class="btn btn-sm atom-btn-outline-success"><i class="fas fa-plus-circle me-1"></i>{{ __('Add Consent') }}</a>
                </div>
                <div class="card-body">
                    @if(! $latest)
                        <p class="text-muted mb-0">{{ __('No consent records.') }} <a href="{{ route('ahgicip.object-consent', ['slug' => $object->slug]) }}">{{ __('Add consent record') }}</a></p>
                    @else
                        <div class="mb-2">
                            <span class="badge {{ $consentClasses[$latest->consent_status] ?? 'bg-secondary' }} fs-6 me-3">{{ __($statusOptions[$latest->consent_status] ?? $words($latest->consent_status)) }}</span>
                            @if($latest->community_name)<span class="text-muted">{{ __('Community:') }} {{ $latest->community_name }}</span>@endif
                        </div>
                        @if($latest->consent_date)<p class="mb-1"><strong>{{ __('Consent Date:') }}</strong> {{ $d($latest->consent_date) }}</p>@endif
                        @if($latest->consent_expiry_date)
                            <p class="mb-0"><strong>{{ __('Expiry:') }}</strong> <span class="{{ $latestExpired ? 'text-danger' : '' }}">{{ $d($latest->consent_expiry_date) }}@if($latestExpired) <span class="badge bg-danger">{{ __('Expired') }}</span>@endif</span></p>
                        @endif
                    @endif
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Cultural Notices') }}</h5>
                    <a href="{{ route('ahgicip.object-notices', ['slug' => $object->slug]) }}" class="btn btn-sm atom-btn-outline-success"><i class="fas fa-plus-circle me-1"></i>{{ __('Add Notice') }}</a>
                </div>
                <div class="card-body">
                    @forelse($notices as $notice)
                        @php [$alertClass, $icon] = $noticeStyles[$notice->severity] ?? ['alert-info', 'fa-info-circle text-info']; @endphp
                        <div class="alert {{ $alertClass }} d-flex mb-3">
                            <i class="fas {{ $icon }} fs-4 me-3"></i>
                            <div>
                                <strong>{{ $notice->notice_name }}</strong>
                                @if($notice->requires_acknowledgement)<span class="badge bg-warning text-dark ms-2">{{ __('Requires Acknowledgement') }}</span>@endif
                                <p class="mb-0 mt-1">{{ $notice->custom_text ?? $notice->default_text ?? '' }}</p>
                                @if(! empty($notice->community_name))<small class="text-muted">{{ __('Requested by:') }} {{ $notice->community_name }}</small>@endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('No cultural notices applied.') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('TK Labels') }}</h5>
                    <a href="{{ route('ahgicip.object-labels', ['slug' => $object->slug]) }}" class="btn btn-sm atom-btn-outline-success"><i class="fas fa-plus-circle me-1"></i>{{ __('Add Label') }}</a>
                </div>
                <div class="card-body">
                    @if(count($labels) === 0)
                        <p class="text-muted mb-0">{{ __('No TK labels applied.') }}</p>
                    @else
                        <div class="row">
                            @foreach($labels as $label)
                                <div class="col-md-6 mb-2 d-flex align-items-start">
                                    <span class="badge me-2" style="background-color: {{ $label->category === 'TK' ? '#8B4513' : '#228B22' }}; color: #fff;">{{ strtoupper((string) $label->label_code) }}</span>
                                    <div><strong>{{ $label->label_name }}</strong><br><small class="text-muted">{{ __('Applied by:') }} {{ ucfirst((string) $label->applied_by) }}</small></div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Restrictions') }}</h5>
                    <a href="{{ route('ahgicip.object-restrictions', ['slug' => $object->slug]) }}" class="btn btn-sm atom-btn-white" title="{{ __('Edit') }}"><i class="fas fa-pencil-alt"></i></a>
                </div>
                <div class="card-body">
                    @if(count($restrictions) === 0)
                        <p class="text-muted mb-0">{{ __('No access restrictions.') }}</p>
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach($restrictions as $restriction)
                                <li class="mb-2"><i class="fas fa-lock text-danger me-2"></i>{{ __($restrictionTypes[$restriction->restriction_type] ?? $words($restriction->restriction_type)) }}
                                    @if($restriction->override_security_clearance)<span class="badge bg-danger ms-1" title="{{ __('Overrides security clearance') }}">{{ __('Override') }}</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Consultations') }}</h5>
                    <a href="{{ route('ahgicip.object-consultations', ['slug' => $object->slug]) }}" class="btn btn-sm atom-btn-white">{{ __('View All') }}</a>
                </div>
                <div class="card-body">
                    @if(count($consultations) === 0)
                        <p class="text-muted mb-0">{{ __('No consultations recorded.') }}</p>
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach(collect($consultations)->take(3) as $consultation)
                                <li class="mb-2 pb-2 border-bottom">
                                    <div class="d-flex justify-content-between"><strong>{{ $consultation->community_name }}</strong><small class="text-muted">{{ $d($consultation->consultation_date) }}</small></div>
                                    <small>{{ __($words($consultation->consultation_type)) }}</small>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            @if((new \AhgIcip\Services\OcapService)->isEnabled() && \AhgCore\Services\AclService::canAdmin(auth()->id()) && \AhgCore\Services\AclService::hasPermission(auth()->id(), 'update'))
                @php
                    $possessionOptions = \AhgCore\Support\DropdownOptions::known('icip_ocap_possession', ['community' => 'Community', 'repository' => 'Repository', 'shared' => 'Shared']);
                    $currentPossession = $summary->possession_assertion ?? null;
                @endphp
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0">{{ __('OCAP®') }}: {{ __('Possession') }}</h5></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('ahgicip.ocap-set-possession') }}" class="d-flex gap-2">
                            @csrf
                            <input type="hidden" name="information_object_id" value="{{ $object->id }}">
                            <select name="possession" class="form-select form-select-sm" aria-label="{{ __('Possession') }}">
                                <option value="">{{ __('Not set') }}</option>
                                @foreach($possessionOptions as $code => $label)
                                    <option value="{{ $code }}" @selected($currentPossession === $code)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm atom-btn-outline-success">{{ __('Save') }}</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Quick Actions') }}</h5></div>
                <div class="card-body">
                    <a href="{{ route('ahgicip.consultation-edit', ['object_id' => $object->id]) }}" class="btn atom-btn-white w-100 mb-2"><i class="fas fa-comment-dots me-1"></i>{{ __('Log Consultation') }}</a>
                    <a href="{{ route('ahgicip.consent-edit', ['object_id' => $object->id]) }}" class="btn atom-btn-white w-100"><i class="fas fa-file-signature me-1"></i>{{ __('Add Consent Record') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

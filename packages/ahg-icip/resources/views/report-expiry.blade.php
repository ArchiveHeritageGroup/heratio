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

@section('title', __('Expiring Consents'))

@section('content')
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.dashboard') }}">ICIP</a></li>
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.reports') }}">{{ __('Reports') }}</a></li>
            <li class="breadcrumb-item active">{{ __('Consent Expiry') }}</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-calendar-times text-danger me-2"></i>{{ __('Expiring Consents') }}</h1>
        <div>
            @foreach([30, 60, 90, 180] as $window)
                <a href="{{ route('ahgicip.report-expiry', ['days' => $window]) }}" class="btn btn-sm {{ $days == $window ? 'btn-primary' : 'btn-outline-primary' }}">{{ __(':n days', ['n' => $window]) }}</a>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-header"><strong>{{ count($records) }}</strong> {{ __('consents expiring within :n days', ['n' => $days]) }}</div>
        <div class="card-body p-0">
            @if(count($records) === 0)
                <div class="p-4 text-center text-muted"><i class="fas fa-check-circle fa-2x text-success"></i><p class="mb-0 mt-2">{{ __('No consents expiring within :n days', ['n' => $days]) }}</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>{{ __('Record') }}</th><th>{{ __('Community') }}</th><th>{{ __('Expiry Date') }}</th><th>{{ __('Days Remaining') }}</th><th>{{ __('Actions') }}</th></tr></thead>
                        <tbody>
                            @foreach($records as $record)
                                @php
                                    $daysLeft = (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($record->consent_expiry_date)->startOfDay(), true);
                                    $urgency = $daysLeft <= 30 ? 'bg-danger' : ($daysLeft <= 60 ? 'bg-warning text-dark' : 'bg-success');
                                @endphp
                                <tr>
                                    <td>
                                        @if($record->slug)
                                            <a href="{{ route('ahgicip.object-icip', ['slug' => $record->slug]) }}">{{ $record->object_title ?? __('Untitled') }}</a>
                                        @else
                                            {{ $record->object_title ?? __('Untitled') }}
                                        @endif
                                    </td>
                                    <td>{{ $record->community_name ?? __('Not specified') }}</td>
                                    <td><strong>{{ \Illuminate\Support\Carbon::parse($record->consent_expiry_date)->format('j M Y') }}</strong></td>
                                    <td><span class="badge {{ $urgency }}">{{ __(':n days', ['n' => $daysLeft]) }}</span></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('ahgicip.consent-edit', ['id' => $record->id]) }}" class="btn atom-btn-white" title="{{ __('Edit/Renew Consent') }}"><i class="fas fa-pencil-alt"></i></a>
                                            <a href="{{ route('ahgicip.consultation-edit', ['object_id' => $record->information_object_id]) }}" class="btn atom-btn-white" title="{{ __('Log Consultation') }}"><i class="fas fa-comments"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="alert alert-info mt-4">
        <i class="fas fa-info-circle me-2"></i><strong>{{ __('Renewal Process:') }}</strong> {{ __('Contact the relevant community to discuss consent renewal before expiry. Log the consultation and update the consent record with new dates.') }}
    </div>
</div>
@endsection

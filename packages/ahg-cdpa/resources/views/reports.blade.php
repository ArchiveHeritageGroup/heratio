{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', __('CDPA Compliance Reports'))

@section('content')
@php
    $breakdown = function (string $title, $rows, string $key) {
        return ['title' => $title, 'rows' => $rows, 'key' => $key];
    };
    $tables = [
        $breakdown(__('Processing activities by category'), $processingByCategory, 'category'),
        $breakdown(__('Processing activities by legal basis'), $processingByLegalBasis, 'legal_basis'),
        $breakdown(__('Data subject requests by type (in period)'), $requestsByType, 'request_type'),
        $breakdown(__('Data subject requests by status'), $requestsByStatus, 'status'),
        $breakdown(__('Breaches by type (in period)'), $breachesByType, 'breach_type'),
        $breakdown(__('Breaches by severity'), $breachesBySeverity, 'severity'),
        $breakdown(__('DPIAs by status'), $dpiaByStatus, 'status'),
        $breakdown(__('DPIAs by risk level'), $dpiaByRisk, 'risk_level'),
    ];
    $flagLabels = ['cross_border' => __('Cross-border transfer'), 'automated_decision' => __('Automated decisions'), 'children_data' => __('Children\'s data'), 'biometric_data' => __('Biometric data'), 'health_data' => __('Health data')];
@endphp
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.index') }}">CDPA</a></li>
                    <li class="breadcrumb-item active">{{ __('Reports') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-file-alt me-2"></i>{{ __('CDPA Compliance Reports') }}</h1>
            <p class="text-muted">{{ __('Compliance figures across processing, consent, requests, breaches and DPIAs') }}</p>
        </div>
    </div>

    <form method="get" class="row g-2 align-items-end mb-4">
        <div class="col-auto"><label class="form-label small mb-0" for="date_from">{{ __('From') }}</label><input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm"></div>
        <div class="col-auto"><label class="form-label small mb-0" for="date_to">{{ __('To') }}</label><input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm"></div>
        <div class="col-auto"><button class="btn btn-sm atom-btn-white">{{ __('Apply') }}</button></div>
        <div class="col-auto small text-muted">{{ __('The period applies to requests and breaches.') }}</div>
    </form>

    <div class="row mb-4">
        @foreach([__('Consent records') => $consentStats['total'], __('Active consents') => $consentStats['active'], __('Withdrawn consents') => $consentStats['withdrawn'], __('Average request response (days)') => $avgResponseDays !== null ? round($avgResponseDays, 1) : '-'] as $label => $value)
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100"><div class="card-body"><h3>{{ $value }}</h3><small class="text-muted">{{ $label }}</small></div></div>
        </div>
        @endforeach
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Active processing with special data') }}</h5></div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0">
                <tbody>
                    @foreach($specialDataFlags as $flag => $count)
                        <tr><td>{{ $flagLabels[$flag] ?? $flag }}</td><td class="text-end" style="width:120px">{{ number_format($count) }}</td></tr>
                    @endforeach
                    <tr><td>{{ __('Consents involving children') }}</td><td class="text-end">{{ number_format($consentStats['children']) }}</td></tr>
                    <tr><td>{{ __('Consents involving biometric data') }}</td><td class="text-end">{{ number_format($consentStats['biometric']) }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        @foreach($tables as $t)
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">{{ $t['title'] }}</h5></div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0">
                        <tbody>
                            @forelse($t['rows'] as $row)
                                <tr><td>{{ ucfirst(str_replace('_', ' ', (string) ($row->{$t['key']} ?? __('Not set')))) }}</td><td class="text-end" style="width:120px">{{ number_format($row->total) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-muted text-center">{{ __('None recorded.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection

{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', 'NAZ Compliance Reports')

@section('content')
@php
    $reports = [
        'closures'  => [__('Closure Period Report'), __('Closure periods and expiration dates.'), 'fa-lock', 'primary'],
        'permits'   => [__('Research Permits Report'), __('Permits, fees and researcher statistics.'), 'fa-id-card', 'success'],
        'transfers' => [__('Transfers Report'), __('Records transfers and accession statistics.'), 'fa-truck', 'info'],
        'schedules' => [__('Records Schedules Report'), __('Retention/disposal schedules by agency.'), 'fa-calendar-alt', 'warning'],
        'protected' => [__('Protected Records Report'), __('Protected records and protection status.'), 'fa-shield-alt', 'danger'],
        'audit'     => [__('Audit Log Report'), __('Recent compliance actions across NAZ.'), 'fa-history', 'secondary'],
    ];
    $totalLabels = [
        'closures_active' => __('Active closures'),
        'protected_active' => __('Active protected records'),
        'schedules_active' => __('Active schedules'),
        'permits_active' => __('Approved permits'),
        'researchers_active' => __('Active researchers'),
        'transfers_total' => __('Transfers'),
        'visits_total' => __('Research visits'),
        'audit_entries' => __('Audit entries'),
    ];
    $isSummary = ! isset($reports[$reportType]);
    $usesDates = in_array($reportType, ['closures', 'permits', 'audit'], true);
    $show = fn ($v) => ($v === null || $v === '') ? '-' : ucfirst(str_replace('_', ' ', (string) $v));
@endphp

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.index') }}">NAZ</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.reports') }}">{{ __('Reports') }}</a></li>
                    <li class="breadcrumb-item active">{{ $isSummary ? __('Overview') : $reports[$reportType][0] }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-file-alt me-2"></i>{{ __('NAZ Compliance Reports') }}</h1>
        </div>
    </div>

    @if ($isSummary)
        <div class="row mb-2">
            @foreach ($reportData['totals'] ?? [] as $key => $value)
                <div class="col-6 col-md-3 mb-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <h3 class="mb-0">{{ $value }}</h3>
                            <small class="text-muted">{{ $totalLabels[$key] ?? $key }}</small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            @foreach ($reports as $key => $r)
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas {{ $r[2] }} fa-3x text-{{ $r[3] }} mb-3"></i>
                            <h5>{{ $r[0] }}</h5>
                            <p class="text-muted small">{{ $r[1] }}</p>
                            <a class="btn btn-outline-primary" href="{{ route('ahgnaz.reports', ['type' => $key]) }}">
                                <i class="fas fa-table me-1"></i> {{ __('Generate') }}
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">{{ $reports[$reportType][0] }}</h4>
            <a href="{{ route('ahgnaz.reports') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> {{ __('All reports') }}
            </a>
        </div>

        @if ($usesDates)
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('ahgnaz.reports') }}" class="row g-2 align-items-end">
                        <input type="hidden" name="type" value="{{ $reportType }}">
                        <div class="col-md-4">
                            <label class="form-label" for="naz-rep-from">{{ __('From') }}</label>
                            <input id="naz-rep-from" type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="naz-rep-to">{{ __('To') }}</label>
                            <input id="naz-rep-to" type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-primary w-100">{{ __('Filter') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @php
            // Each section: [heading, rows, [column => header]]
            $sections = match ($reportType) {
                'closures' => [
                    [__('Closures by status'), $reportData['closures_by_status'] ?? collect(), ['status' => __('Status'), 'total' => __('Total')]],
                    [__('Active closures ending within six months'), $reportData['closures_expiring'] ?? collect(), ['information_object_id' => __('Record'), 'closure_type' => __('Type'), 'start_date' => __('Start Date'), 'end_date' => __('End Date'), 'authority_reference' => __('Authority Reference')]],
                ],
                'protected' => [
                    [__('Protected records by type and status'), $reportData['protected_by_type'] ?? collect(), ['protection_type' => __('Protection Type'), 'status' => __('Status'), 'total' => __('Total')]],
                    [__('Reviews due within three months'), $reportData['protected_reviews_due'] ?? collect(), ['information_object_id' => __('Record'), 'protection_type' => __('Protection Type'), 'authority_reference' => __('Authority Reference'), 'review_date' => __('Review Date')]],
                ],
                'schedules' => [
                    [__('Schedules by status'), $reportData['schedules_by_status'] ?? collect(), ['status' => __('Status'), 'total' => __('Total')]],
                    [__('Schedules by disposal action'), $reportData['schedules_by_action'] ?? collect(), ['disposal_action' => __('Disposal Action'), 'total' => __('Total')]],
                    [__('Reviews due within three months'), $reportData['schedules_reviews_due'] ?? collect(), ['schedule_number' => __('Schedule #'), 'agency_name' => __('Agency'), 'record_series' => __('Record Series'), 'review_date' => __('Review Date')]],
                ],
                'permits' => [
                    [__('Permits by status'), $reportData['permits_by_status'] ?? collect(), ['status' => __('Status'), 'total' => __('Total')]],
                    [__('Permits by type'), $reportData['permits_by_type'] ?? collect(), ['permit_type' => __('Permit Type'), 'total' => __('Total')]],
                    [__('Research visits by month'), $reportData['visits_by_month'] ?? collect(), ['month' => __('Month'), 'total' => __('Visits')]],
                ],
                'transfers' => [
                    [__('Transfers by status'), $reportData['transfers_by_status'] ?? collect(), ['status' => __('Status'), 'total' => __('Total')]],
                    [__('Transfers by type'), $reportData['transfers_by_type'] ?? collect(), ['transfer_type' => __('Transfer Type'), 'total' => __('Total')]],
                ],
                'audit' => [
                    [__('Actions by type and entity'), $reportData['audit_summary'] ?? collect(), ['action_type' => __('Action'), 'entity_type' => __('Entity'), 'total' => __('Total')]],
                    [__('Entries per day (last 30 days with activity)'), $reportData['audit_by_day'] ?? collect(), ['log_date' => __('Date'), 'total' => __('Entries')]],
                ],
            };
        @endphp

        @if ($reportType === 'transfers' && ! empty($reportData['transfers_volume']))
            @php $vol = $reportData['transfers_volume']; @endphp
            <div class="row mb-4 text-center">
                <div class="col-md-3"><div class="card"><div class="card-body"><h4>{{ (int) $vol->total_transfers }}</h4><small class="text-muted">{{ __('Transfers') }}</small></div></div></div>
                <div class="col-md-3"><div class="card"><div class="card-body"><h4>{{ $vol->total_metres ?? 0 }}</h4><small class="text-muted">{{ __('Linear Metres') }}</small></div></div></div>
                <div class="col-md-3"><div class="card"><div class="card-body"><h4>{{ $vol->total_boxes ?? 0 }}</h4><small class="text-muted">{{ __('Boxes') }}</small></div></div></div>
                <div class="col-md-3"><div class="card"><div class="card-body"><h4>{{ $vol->total_items ?? 0 }}</h4><small class="text-muted">{{ __('Items') }}</small></div></div></div>
            </div>
        @endif

        @foreach ($sections as [$heading, $rows, $cols])
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ $heading }}</h5>
                    <span class="badge bg-secondary">{{ count($rows) }}</span>
                </div>
                <div class="card-body p-0">
                    @if (count($rows) === 0)
                        <div class="alert alert-info m-3">{{ __('No records found for this report.') }}</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle mb-0">
                                <thead>
                                    <tr>@foreach ($cols as $header)<th>{{ $header }}</th>@endforeach</tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr>
                                            @foreach ($cols as $col => $header)
                                                <td>{{ in_array($col, ['total', 'month', 'log_date', 'schedule_number', 'agency_name', 'record_series', 'authority_reference'], true) || str_ends_with($col, '_date') || str_ends_with($col, '_id') ? ($row->{$col} ?? '-') : $show($row->{$col} ?? null) }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection

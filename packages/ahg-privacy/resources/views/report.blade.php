{{--
    Privacy Compliance Reports - Heratio

    Copyright (C) 2026 Johan Pieterse
    Plain Sailing Information Systems
    Email: johan@plainsailingisystems.co.za

    This file is part of Heratio.

    Heratio is free software: you can redistribute it and/or modify
    it under the terms of the GNU Affero General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.

    Heratio is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU Affero General Public License for more details.

    You should have received a copy of the GNU Affero General Public License
    along with Heratio. If not, see <https://www.gnu.org/licenses/>.
--}}
@extends('theme::layouts.1col')

@section('title', __('Privacy Compliance Reports'))

@section('content')
@php $severityColors = ['critical' => 'danger', 'high' => 'warning', 'medium' => 'info', 'low' => 'secondary']; @endphp
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0"><i class="fas fa-chart-bar me-2"></i>{{ __('Privacy Compliance Reports') }}</h1>
        <a href="{{ route('ahgprivacy.dashboard') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}</a>
    </div>

    <div class="row mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body text-center"><h3 class="text-primary">{{ number_format($stats['total_dsars']) }}</h3><small class="text-muted">{{ __('Total DSARs') }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body text-center"><h3 class="text-warning">{{ number_format($stats['pending_dsars']) }}</h3><small class="text-muted">{{ __('Pending DSARs') }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body text-center"><h3 class="text-danger">{{ number_format($stats['total_breaches']) }}</h3><small class="text-muted">{{ __('Total Breaches') }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body text-center"><h3 class="text-success">{{ number_format($stats['resolved_breaches']) }}</h3><small class="text-muted">{{ __('Resolved Breaches') }}</small></div></div></div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>{{ __('DSARs by Request Type') }}</h5></div>
                <div class="card-body">
                    @if(count($dsarsByType))
                    <table class="table table-sm table-hover">
                        <thead><tr><th>{{ __('Type') }}</th><th class="text-end">{{ __('Count') }}</th></tr></thead>
                        <tbody>@foreach($dsarsByType as $row)<tr><td><span class="badge bg-primary me-1">{{ $row->label ?? '' }}</span></td><td class="text-end">{{ number_format($row->count) }}</td></tr>@endforeach</tbody>
                    </table>
                    @else<p class="text-muted">{{ __('No DSAR requests recorded.') }}</p>@endif
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>{{ __('Breaches by Severity') }}</h5></div>
                <div class="card-body">
                    @if(count($breachesBySeverity))
                    <table class="table table-sm table-hover">
                        <thead><tr><th>{{ __('Severity') }}</th><th class="text-end">{{ __('Count') }}</th></tr></thead>
                        <tbody>@foreach($breachesBySeverity as $row)<tr><td><span class="badge bg-{{ $severityColors[$row->label] ?? 'secondary' }}">{{ ucfirst((string) $row->label) }}</span></td><td class="text-end">{{ number_format($row->count) }}</td></tr>@endforeach</tbody>
                    </table>
                    @else<p class="text-muted">{{ __('No breaches recorded.') }}</p>@endif
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-globe me-2"></i>{{ __('DSARs by Jurisdiction') }}</h5></div>
        <div class="card-body">
            @if(count($dsarsByJurisdiction))
            <div class="row">
                @foreach($dsarsByJurisdiction as $row)
                <div class="col-md-3 mb-3"><div class="card bg-light"><div class="card-body text-center"><h4>{{ number_format($row->count) }}</h4><small class="text-muted">{{ strtoupper($row->label ?? __('Unknown')) }}</small></div></div></div>
                @endforeach
            </div>
            @else<p class="text-muted">{{ __('No DSAR requests recorded.') }}</p>@endif
        </div>
    </div>
</div>
@endsection

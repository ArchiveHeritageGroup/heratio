{{--
    Privacy Jurisdictions by Region - Heratio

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

@section('title', __('Privacy Jurisdictions'))

@section('content')
@php
    $activeCount = $jurisdictions->where('is_active', 1)->count();
    $regionIcons = ['Africa' => 'fas fa-globe-africa', 'Europe' => 'fas fa-globe-europe', 'North America' => 'fas fa-globe-americas', 'South America' => 'fas fa-globe-americas', 'Asia' => 'fas fa-globe-asia'];
@endphp
<div class="container-fluid py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h2 mb-0"><i class="fas fa-globe me-2"></i>{{ __('Privacy Jurisdictions') }}</h1>
            <p class="text-muted mb-0">{{ __('Manage privacy compliance frameworks by region') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('ahgprivacy.dashboard') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to Dashboard') }}</a>
            <a href="{{ route('ahgprivacy.jurisdiction-list') }}" class="btn atom-btn-white"><i class="fas fa-cog me-1"></i>{{ __('Manage Jurisdictions') }}</a>
        </div>
    </div>

    @if($activeCount === 0)
    <div class="alert alert-warning mb-4">
        <i class="fas fa-exclamation-triangle me-2"></i>{{ __('No active jurisdiction configured. Edit a jurisdiction and mark it active to enable compliance tracking.') }}
    </div>
    @endif

    <div class="row mb-4">
        <div class="col-md-4"><div class="card text-center bg-light"><div class="card-body"><h3 class="mb-0">{{ $jurisdictions->count() }}</h3><small class="text-muted">{{ __('Configured') }}</small></div></div></div>
        <div class="col-md-4"><div class="card text-center"><div class="card-body"><h3 class="mb-0 text-success">{{ $activeCount }}</h3><small class="text-muted">{{ __('Active') }}</small></div></div></div>
        <div class="col-md-4"><div class="card text-center"><div class="card-body"><h3 class="mb-0 text-primary">{{ $byRegion->count() }}</h3><small class="text-muted">{{ __('Regions') }}</small></div></div></div>
    </div>

    @foreach($byRegion as $region => $regionJurisdictions)
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="{{ $regionIcons[$region] ?? 'fas fa-globe' }} me-2"></i>{{ $region }} <span class="badge bg-secondary ms-2">{{ count($regionJurisdictions) }}</span></h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px"></th><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th>{{ __('Country') }}</th>
                            <th class="text-center">{{ __('DSAR Days') }}</th><th class="text-center">{{ __('Breach Hours') }}</th>
                            <th class="text-center">{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($regionJurisdictions as $j)
                        <tr class="{{ $j->is_active ? '' : 'table-secondary' }}">
                            <td class="text-center">@if($j->icon)<span class="fi fi-{{ $j->icon }}" style="font-size:1.5rem"></span>@endif</td>
                            <td><code>{{ $j->code }}</code></td>
                            <td><strong>{{ $j->name }}</strong><br><small class="text-muted">{{ $j->full_name }}</small></td>
                            <td>{{ $j->country }}</td>
                            <td class="text-center"><span class="badge bg-primary">{{ $j->dsar_days }}</span></td>
                            <td class="text-center"><span class="badge bg-danger">{{ $j->breach_hours ?: '-' }}</span></td>
                            <td class="text-center">@if($j->is_active)<span class="badge bg-success">{{ __('Active') }}</span>@else<span class="badge bg-secondary">{{ __('Disabled') }}</span>@endif</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('ahgprivacy.jurisdiction-info', ['code' => $j->code]) }}" class="btn btn-sm atom-btn-white" title="{{ __('Details') }}"><i class="fas fa-info-circle"></i></a>
                                <a href="{{ route('ahgprivacy.jurisdiction-edit', ['id' => $j->id]) }}" class="btn btn-sm atom-btn-white" title="{{ __('Edit') }}"><i class="fas fa-edit"></i></a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endforeach

    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>{{ __('About Regional Jurisdictions') }}</h5></div>
        <div class="card-body">
            <p class="small text-muted mb-0">{{ __('Each jurisdiction carries its own lawful bases, special categories, request types and compliance rules; open Details to see them. Active jurisdictions are the ones offered on DSAR, breach, consent and processing forms. Use Edit to change deadlines, the regulator or the active flag.') }}</p>
        </div>
    </div>
</div>
@endsection

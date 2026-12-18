{{--
    Privacy Jurisdictions - Heratio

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
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('ahgprivacy.dashboard') }}" class="btn atom-btn-white btn-sm me-2" title="{{ __('Dashboard') }}"><i class="fas fa-arrow-left"></i></a>
            <span class="h2"><i class="fas fa-globe me-2"></i>{{ __('Privacy Jurisdictions') }}</span>
        </div>
        <a href="{{ route('ahgprivacy.jurisdiction-add') }}" class="btn atom-btn-outline-success"><i class="fas fa-plus me-1"></i>{{ __('Add Jurisdiction') }}</a>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">{{ __('Order') }}</th><th style="width:110px">{{ __('Code') }}</th><th>{{ __('Name') }}</th>
                        <th>{{ __('Country') }}</th><th>{{ __('Region') }}</th><th style="width:90px">{{ __('DSAR') }}</th>
                        <th style="width:90px">{{ __('Breach') }}</th><th style="width:80px">{{ __('Status') }}</th><th style="width:110px"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jurisdictions as $j)
                    <tr class="{{ $j->is_active ? '' : 'table-secondary' }}">
                        <td>{{ $j->sort_order }}</td>
                        <td>@if($j->icon)<span class="fi fi-{{ $j->icon }} me-1"></span>@endif<code>{{ strtoupper($j->code) }}</code></td>
                        <td><strong>{{ $j->name }}</strong><br><small class="text-muted">{{ $j->full_name }}</small></td>
                        <td>{{ $j->country }}</td>
                        <td><span class="badge bg-info">{{ $j->region }}</span></td>
                        <td>{{ $j->dsar_days }} {{ __('days') }}</td>
                        <td>@if($j->breach_hours){{ $j->breach_hours }} {{ __('hrs') }}@else - @endif</td>
                        <td class="text-center">@if($j->is_active)<span class="badge bg-success">{{ __('Active') }}</span>@else<span class="badge bg-danger">{{ __('Disabled') }}</span>@endif</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('ahgprivacy.jurisdiction-info', ['code' => $j->code]) }}" class="btn btn-sm atom-btn-white" title="{{ __('Details') }}"><i class="fas fa-info-circle"></i></a>
                            <a href="{{ route('ahgprivacy.jurisdiction-edit', ['id' => $j->id]) }}" class="btn btn-sm atom-btn-white" title="{{ __('Edit') }}"><i class="fas fa-edit"></i></a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">{{ __('No jurisdictions configured.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('About Jurisdictions') }}</h5></div>
        <div class="card-body">
            <p class="mb-0">{{ __('Each jurisdiction defines the data protection law applicable to your organization. Configure DSAR response times, breach notification requirements, and regulatory contacts for each jurisdiction you operate in.') }}</p>
        </div>
    </div>
</div>
@endsection

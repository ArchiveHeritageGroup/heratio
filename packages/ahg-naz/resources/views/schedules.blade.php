{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', 'Records Schedules')

@section('content')
@php
    $statusColors = ['draft' => 'secondary', 'pending' => 'warning', 'approved' => 'success', 'superseded' => 'info', 'archived' => 'dark'];
    $disposalColors = ['destroy' => 'danger', 'transfer' => 'success', 'review' => 'warning', 'permanent' => 'info'];
    $statusLabels = $labels['schedule_status'] ?? [];
    $disposalLabels = $labels['disposal_action'] ?? [];
@endphp

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.index') }}">NAZ</a></li>
                    <li class="breadcrumb-item active">{{ __('Records Schedules') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-calendar-alt me-2"></i>{{ __('Records Schedules') }}</h1>
            <p class="text-muted">{{ __('Retention schedules for government agencies') }}</p>
        </div>
        <div class="col-auto">
            <a href="{{ route('ahgnaz.schedule-create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> {{ __('New Schedule') }}
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('ahgnaz.schedules') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="naz-sch-status">{{ __('Status') }}</label>
                    <select id="naz-sch-status" name="status" class="form-select form-select-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($statusLabels as $code => $label)
                            <option value="{{ $code }}" @selected(request('status') === (string) $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="naz-sch-disposal">{{ __('Disposal') }}</label>
                    <select id="naz-sch-disposal" name="disposal_action" class="form-select form-select-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($disposalLabels as $code => $label)
                            <option value="{{ $code }}" @selected(request('disposal_action') === (string) $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="naz-sch-query">{{ __('Search') }}</label>
                    <input id="naz-sch-query" type="text" name="query" class="form-control form-control-sm" value="{{ request('query') }}" placeholder="{{ __('Schedule number, agency, series or description') }}">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-primary w-100">{{ __('Filter') }}</button>
                </div>
            </form>
        </div>
    </div>

    <p class="text-muted">{{ __(':count schedules found.', ['count' => $total]) }}</p>

    <div class="card">
        <div class="card-body p-0">
            @if ($rows->isEmpty())
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-calendar-alt fa-3x mb-3"></i>
                    <p>{{ __('No records schedules found.') }}</p>
                    <a href="{{ route('ahgnaz.schedule-create') }}" class="btn btn-primary">{{ __('Create Schedule') }}</a>
                </div>
            @else
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Schedule #') }}</th>
                            <th>{{ __('Agency') }}</th>
                            <th>{{ __('Record Series') }}</th>
                            <th>{{ __('Retention') }}</th>
                            <th>{{ __('Disposal') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $s)
                            <tr>
                                <td><a href="{{ route('ahgnaz.schedule-view', $s->id) }}">{{ $s->schedule_number }}</a></td>
                                <td title="{{ $s->agency_name }}">{{ \Illuminate\Support\Str::limit($s->agency_name, 30) }}</td>
                                <td title="{{ $s->record_series }}">{{ \Illuminate\Support\Str::limit($s->record_series, 35) }}</td>
                                <td>{{ __(':active+:semi yrs', ['active' => (int) $s->retention_period_active, 'semi' => (int) $s->retention_period_semi]) }}</td>
                                <td>
                                    <span class="badge bg-{{ $disposalColors[$s->disposal_action] ?? 'secondary' }}">
                                        {{ isset($disposalLabels[$s->disposal_action]) ? $disposalLabels[$s->disposal_action] : ucfirst($s->disposal_action) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $statusColors[$s->status] ?? 'secondary' }}">
                                        {{ isset($statusLabels[$s->status]) ? $statusLabels[$s->status] : ucfirst($s->status ?? '') }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('ahgnaz.schedule-view', $s->id) }}" class="btn btn-sm atom-btn-outline-primary" title="{{ __('View') }}">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    @if ($total > $limit)
        <nav class="mt-3" aria-label="{{ __('Pagination') }}">
            <ul class="pagination pagination-sm">
                @for ($p = 1; $p <= ceil($total / $limit); $p++)
                    <li class="page-item {{ $p == $page ? 'active' : '' }}">
                        <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $p]) }}">{{ $p }}</a>
                    </li>
                @endfor
            </ul>
        </nav>
    @endif
</div>
@endsection

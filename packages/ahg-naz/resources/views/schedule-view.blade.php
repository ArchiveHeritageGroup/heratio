{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', 'Records Schedule')

@section('content')
@php
    $statusColors = ['draft' => 'secondary', 'pending' => 'warning', 'approved' => 'success', 'superseded' => 'info', 'archived' => 'dark'];
    $disposalColors = ['destroy' => 'danger', 'transfer' => 'success', 'review' => 'warning', 'permanent' => 'info'];
    $transferColors = ['proposed' => 'secondary', 'scheduled' => 'info', 'in_transit' => 'warning', 'received' => 'primary', 'accessioned' => 'success', 'rejected' => 'danger', 'cancelled' => 'dark'];
    $label = fn (string $group, ?string $code) => $code === null || $code === '' ? '-' : ($labels[$group][$code] ?? ucfirst(str_replace('_', ' ', $code)));
    $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('j M Y') : '-';
@endphp

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.index') }}">NAZ</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.schedules') }}">{{ __('Schedules') }}</a></li>
                    <li class="breadcrumb-item active">{{ $schedule->schedule_number }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-calendar-alt me-2"></i>{{ $schedule->schedule_number }}</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('ahgnaz.schedules') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Schedule Details') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Agency Name') }}</dt>
                        <dd class="col-sm-8">{{ $schedule->agency_name }}</dd>

                        <dt class="col-sm-4">{{ __('Agency Code') }}</dt>
                        <dd class="col-sm-8">{{ $schedule->agency_code ?: '-' }}</dd>

                        <dt class="col-sm-4">{{ __('Record Series') }}</dt>
                        <dd class="col-sm-8">{{ $schedule->record_series }}</dd>

                        <dt class="col-sm-4">{{ __('Description') }}</dt>
                        <dd class="col-sm-8">{!! nl2br(e($schedule->description ?: '-')) !!}</dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Retention & Disposal') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Active Retention') }}</dt>
                        <dd class="col-sm-8">{{ __(':count years', ['count' => (int) $schedule->retention_period_active]) }}</dd>

                        <dt class="col-sm-4">{{ __('Semi-active Retention') }}</dt>
                        <dd class="col-sm-8">{{ __(':count years', ['count' => (int) $schedule->retention_period_semi]) }}</dd>

                        <dt class="col-sm-4">{{ __('Total Retention') }}</dt>
                        <dd class="col-sm-8"><strong>{{ __(':count years', ['count' => (int) $schedule->retention_period_active + (int) $schedule->retention_period_semi]) }}</strong></dd>

                        <dt class="col-sm-4">{{ __('Disposal Action') }}</dt>
                        <dd class="col-sm-8">
                            <span class="badge bg-{{ $disposalColors[$schedule->disposal_action] ?? 'secondary' }} fs-6">
                                {{ $label('disposal_action', $schedule->disposal_action) }}
                            </span>
                        </dd>

                        <dt class="col-sm-4">{{ __('Legal Authority') }}</dt>
                        <dd class="col-sm-8">{!! nl2br(e($schedule->legal_authority ?: '-')) !!}</dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Transfers under this schedule') }}</h5></div>
                <div class="card-body p-0">
                    @if ($transfers->isEmpty())
                        <p class="p-3 mb-0 text-muted">{{ __('No transfers recorded against this schedule.') }}</p>
                    @else
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Transfer #') }}</th>
                                    <th>{{ __('Transferring Agency') }}</th>
                                    <th>{{ __('Proposed') }}</th>
                                    <th>{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transfers as $t)
                                    <tr>
                                        <td><a href="{{ route('ahgnaz.transfer-view', $t->id) }}">{{ $t->transfer_number }}</a></td>
                                        <td>{{ $t->transferring_agency }}</td>
                                        <td>{{ $date($t->proposed_date) }}</td>
                                        <td><span class="badge bg-{{ $transferColors[$t->status] ?? 'secondary' }}">{{ $label('transfer_status', $t->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Status') }}</h5></div>
                <div class="card-body text-center">
                    <span class="badge bg-{{ $statusColors[$schedule->status] ?? 'secondary' }} fs-5 px-4 py-2">
                        {{ $label('schedule_status', $schedule->status) }}
                    </span>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Classification') }}</h5></div>
                <div class="card-body">
                    <p><strong>{{ __('Classification:') }}</strong> {{ $label('record_classification', $schedule->classification) }}</p>
                    <p class="mb-0"><strong>{{ __('Access:') }}</strong> {{ $schedule->access_restriction ? $label('access_restriction', $schedule->access_restriction) : __('Open') }}</p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Approval') }}</h5></div>
                <div class="card-body">
                    <p><strong>{{ __('Approved By:') }}</strong> {{ $schedule->approved_by ?: '-' }}</p>
                    <p><strong>{{ __('Approval Date:') }}</strong> {{ $date($schedule->approval_date) }}</p>
                    <p><strong>{{ __('Effective Date:') }}</strong> {{ $date($schedule->effective_date) }}</p>
                    <p class="mb-0"><strong>{{ __('Review Date:') }}</strong> {{ $date($schedule->review_date) }}</p>
                    @if ($schedule->status !== 'approved')
                        <form method="post" action="{{ route('ahgnaz.schedule-approve', $schedule->id) }}" class="border-top mt-3 pt-3">
                            @csrf
                            @if ($errors->any())
                                <div class="alert alert-danger py-2">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
                            @endif
                            <div class="mb-2">
                                <label for="approved_by" class="form-label">{{ __('Approved By') }} *</label>
                                <input type="text" name="approved_by" id="approved_by" class="form-control" value="{{ old('approved_by') }}" required maxlength="255">
                            </div>
                            <div class="mb-3">
                                <label for="effective_date" class="form-label">{{ __('Effective Date') }}</label>
                                <input type="date" name="effective_date" id="effective_date" class="form-control" value="{{ old('effective_date') }}">
                                <div class="form-text">{{ __('Leave empty to take effect today.') }}</div>
                            </div>
                            <button type="submit" class="btn btn-success w-100" onclick="return confirm({{ json_encode(__('Approve this retention schedule?')) }})">
                                <i class="fas fa-check me-1"></i>{{ __('Approve') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($schedule->notes)
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">{{ __('Notes') }}</h5></div>
                    <div class="card-body">{!! nl2br(e($schedule->notes)) !!}</div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

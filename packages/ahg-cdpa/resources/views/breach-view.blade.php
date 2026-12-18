{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', __('Data Breach Report'))

@section('content')
@php
    $fmt = fn ($d, $f = 'j F Y H:i') => $d ? \Illuminate\Support\Carbon::parse($d)->format($f) : '-';
    $severityColors = ['low' => 'success', 'medium' => 'warning', 'high' => 'danger', 'critical' => 'dark'];
    $statusColors = ['investigating' => 'warning', 'contained' => 'info', 'resolved' => 'success', 'ongoing' => 'danger', 'detected' => 'danger', 'closed' => 'secondary'];
    $hoursLeft = $breach->discovery_date ? $notificationHours - now()->diffInHours(\Illuminate\Support\Carbon::parse($breach->discovery_date), true) : null;
    $overdue = ! $breach->potraz_notified && $hoursLeft !== null && $hoursLeft < 0;
@endphp
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.index') }}">CDPA</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.breaches') }}">{{ __('Breaches') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Breach') }} #{{ $breach->id }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-exclamation-triangle me-2"></i>{{ __('Data Breach Report') }}</h1>
        </div>
        <div class="col-auto"><a href="{{ route('ahgcdpa.breaches') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}</a></div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>@endif

    @if($overdue)
    <div class="alert alert-danger">
        <h5><i class="fas fa-clock me-2"></i>{{ __('POTRAZ Notification Overdue!') }}</h5>
        <p class="mb-0">{{ __('This breach must be reported to POTRAZ immediately. The :hours-hour deadline has passed.', ['hours' => $notificationHours]) }}</p>
    </div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Incident Details') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Reference') }}</dt><dd class="col-sm-8">{{ $breach->reference_number ?: 'BRE-'.$breach->id }}</dd>
                        <dt class="col-sm-4">{{ __('Breach Type') }}</dt><dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', (string) $breach->breach_type)) }}</dd>
                        <dt class="col-sm-4">{{ __('Incident Date') }}</dt><dd class="col-sm-8">{{ $fmt($breach->incident_date) }}</dd>
                        <dt class="col-sm-4">{{ __('Discovery Date') }}</dt><dd class="col-sm-8">{{ $fmt($breach->discovery_date) }}</dd>
                        <dt class="col-sm-4">{{ __('Description') }}</dt><dd class="col-sm-8">{!! nl2br(e($breach->description ?? '-')) !!}</dd>
                        <dt class="col-sm-4">{{ __('Root Cause') }}</dt><dd class="col-sm-8">{!! nl2br(e($breach->root_cause ?: '-')) !!}</dd>
                    </dl>
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Impact') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Data Types Affected') }}</dt><dd class="col-sm-8">{{ $breach->data_affected ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('Records Affected') }}</dt><dd class="col-sm-8">{{ $breach->records_affected ? number_format($breach->records_affected) : '-' }}</dd>
                        <dt class="col-sm-4">{{ __('Data Subjects Affected') }}</dt><dd class="col-sm-8">{{ $breach->data_subjects_affected ? number_format($breach->data_subjects_affected) : '-' }}</dd>
                    </dl>
                </div>
            </div>
            @if($breach->potraz_notified)
            <div class="card mb-4">
                <div class="card-header bg-success text-white"><h5 class="mb-0">{{ __('POTRAZ Notification') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Notified On') }}</dt><dd class="col-sm-8">{{ $fmt($breach->potraz_notified_date) }}</dd>
                        <dt class="col-sm-4">{{ __('Reference') }}</dt><dd class="col-sm-8">{{ $breach->potraz_reference ?: '-' }}</dd>
                    </dl>
                </div>
            </div>
            @endif

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Update breach') }}</h5></div>
                <div class="card-body">
                    <form method="post" action="{{ route('ahgcdpa.breach-view', ['id' => $breach->id]) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="status">{{ __('Status') }}</label>
                                <select name="status" id="status" class="form-select">@include('ahg-core::components.dropdown-options', ['options' => $statusOptions, 'selected' => old('status', $breach->status)])</select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="closed_date">{{ __('Closed date') }}</label>
                                <input type="date" name="closed_date" id="closed_date" class="form-control" value="{{ old('closed_date', $breach->closed_date ? substr($breach->closed_date, 0, 10) : '') }}">
                            </div>
                            <div class="col-md-4 form-check ms-2">
                                <input type="checkbox" name="potraz_notified" value="1" id="potraz_notified" class="form-check-input" @checked(old('potraz_notified', $breach->potraz_notified))>
                                <label class="form-check-label" for="potraz_notified">{{ __('POTRAZ notified') }}</label>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="potraz_notified_date">{{ __('Notified on') }}</label>
                                <input type="date" name="potraz_notified_date" id="potraz_notified_date" class="form-control" value="{{ old('potraz_notified_date', $breach->potraz_notified_date ? substr($breach->potraz_notified_date, 0, 10) : '') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="potraz_reference">{{ __('POTRAZ reference') }}</label>
                                <input type="text" name="potraz_reference" id="potraz_reference" maxlength="100" class="form-control" value="{{ old('potraz_reference', $breach->potraz_reference) }}">
                            </div>
                            <div class="col-md-4 form-check ms-2">
                                <input type="checkbox" name="subjects_notified" value="1" id="subjects_notified" class="form-check-input" @checked(old('subjects_notified', $breach->subjects_notified))>
                                <label class="form-check-label" for="subjects_notified">{{ __('Data subjects notified') }}</label>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="subjects_notified_date">{{ __('Subjects notified on') }}</label>
                                <input type="date" name="subjects_notified_date" id="subjects_notified_date" class="form-control" value="{{ old('subjects_notified_date', $breach->subjects_notified_date ? substr($breach->subjects_notified_date, 0, 10) : '') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="notification_method">{{ __('Notification method') }}</label>
                                <input type="text" name="notification_method" id="notification_method" class="form-control" value="{{ old('notification_method', $breach->notification_method) }}">
                            </div>
                            <div class="col-12"><label class="form-label" for="root_cause">{{ __('Root cause') }}</label><textarea name="root_cause" id="root_cause" rows="2" class="form-control">{{ old('root_cause', $breach->root_cause) }}</textarea></div>
                            <div class="col-12"><label class="form-label" for="remediation">{{ __('Remediation') }}</label><textarea name="remediation" id="remediation" rows="2" class="form-control">{{ old('remediation', $breach->remediation) }}</textarea></div>
                            <div class="col-12"><label class="form-label" for="prevention_measures">{{ __('Prevention measures') }}</label><textarea name="prevention_measures" id="prevention_measures" rows="2" class="form-control">{{ old('prevention_measures', $breach->prevention_measures) }}</textarea></div>
                        </div>
                        <button type="submit" class="btn atom-btn-white mt-3"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
                    </form>
                </div>
            </div>
            @include('cdpa::_audit-trail')
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Severity') }}</h5></div>
                <div class="card-body text-center"><span class="badge bg-{{ $severityColors[$breach->severity] ?? 'secondary' }} fs-4 px-4 py-3">{{ ucfirst((string) $breach->severity) }}</span></div>
            </div>
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Status') }}</h5></div>
                <div class="card-body text-center"><span class="badge bg-{{ $statusColors[$breach->status] ?? 'secondary' }} fs-5 px-4 py-2">{{ $statusOptions[$breach->status] ?? ucfirst($breach->status ?? __('Open')) }}</span></div>
            </div>
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Timeline') }}</h5></div>
                <div class="card-body small">
                    <p class="mb-1"><strong>{{ __('Reported') }}:</strong> {{ $fmt($breach->created_at, 'j M Y H:i') }}</p>
                    @if(! $breach->potraz_notified && $hoursLeft !== null)
                        <p class="mb-0 {{ $hoursLeft < 0 ? 'text-danger fw-bold' : ($hoursLeft < 24 ? 'text-warning' : '') }}">
                            <strong>{{ __('POTRAZ Deadline') }}:</strong>
                            @if($hoursLeft < 0) {{ __('OVERDUE by :n hours', ['n' => abs(round($hoursLeft))]) }} @else {{ __(':n hours remaining', ['n' => round($hoursLeft)]) }} @endif
                        </p>
                    @endif
                    @if($breach->closed_date)<p class="mb-0"><strong>{{ __('Closed') }}:</strong> {{ $fmt($breach->closed_date, 'j M Y') }}</p>@endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

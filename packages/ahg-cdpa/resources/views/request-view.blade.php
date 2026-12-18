{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', __('Data Subject Request'))

@section('content')
@php
    $fmt = fn ($d, $f = 'j F Y') => $d ? \Illuminate\Support\Carbon::parse($d)->format($f) : '-';
    $statusColors = ['pending' => 'warning', 'in_progress' => 'info', 'completed' => 'success', 'rejected' => 'danger', 'extended' => 'secondary'];
    $isOverdue = $dsr->due_date && \Illuminate\Support\Carbon::parse($dsr->due_date)->endOfDay()->isPast() && ! in_array($dsr->status, ['completed', 'rejected', 'withdrawn'], true);
@endphp
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.index') }}">CDPA</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.requests') }}">{{ __('Requests') }}</a></li>
                    <li class="breadcrumb-item active">{{ $dsr->reference_number ?: 'DSR-'.$dsr->id }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-user-clock me-2"></i>{{ __('Data Subject Request') }}</h1>
        </div>
        <div class="col-auto"><a href="{{ route('ahgcdpa.requests') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}</a></div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>@endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Request Details') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Request Type') }}</dt><dd class="col-sm-8"><span class="badge bg-primary fs-6">{{ ucfirst(str_replace('_', ' ', (string) $dsr->request_type)) }}</span></dd>
                        <dt class="col-sm-4">{{ __('Reference Number') }}</dt><dd class="col-sm-8">{{ $dsr->reference_number ?: 'DSR-'.$dsr->id }}</dd>
                        <dt class="col-sm-4">{{ __('Received') }}</dt><dd class="col-sm-8">{{ $fmt($dsr->request_date) }}</dd>
                        <dt class="col-sm-4">{{ __('Due Date') }}</dt><dd class="col-sm-8"><span class="{{ $isOverdue ? 'text-danger fw-bold' : '' }}">{{ $fmt($dsr->due_date) }}@if($isOverdue) ({{ __('OVERDUE') }})@endif</span></dd>
                        <dt class="col-sm-4">{{ __('Description') }}</dt><dd class="col-sm-8">{!! nl2br(e($dsr->description ?: '-')) !!}</dd>
                        <dt class="col-sm-4">{{ __('Verification Method') }}</dt><dd class="col-sm-8">{{ $dsr->verification_method ? ucfirst(str_replace('_', ' ', $dsr->verification_method)) : '-' }}</dd>
                        @if($dsr->completed_date)<dt class="col-sm-4">{{ __('Completed') }}</dt><dd class="col-sm-8">{{ $fmt($dsr->completed_date) }}</dd>@endif
                    </dl>
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Data Subject Information') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Name') }}</dt><dd class="col-sm-8">{{ $dsr->data_subject_name }}</dd>
                        <dt class="col-sm-4">{{ __('Email') }}</dt><dd class="col-sm-8">@if($dsr->data_subject_email)<a href="mailto:{{ $dsr->data_subject_email }}">{{ $dsr->data_subject_email }}</a>@else - @endif</dd>
                        <dt class="col-sm-4">{{ __('Phone') }}</dt><dd class="col-sm-8">{{ $dsr->data_subject_phone ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('ID Number') }}</dt><dd class="col-sm-8">{{ $dsr->data_subject_id_number ?: '-' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Update request') }}</h5></div>
                <div class="card-body">
                    <form method="post" action="{{ route('ahgcdpa.request-view', ['id' => $dsr->id]) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="status">{{ __('Status') }} <span class="text-danger">*</span></label><select name="status" id="status" class="form-select" required>@include('ahg-core::components.dropdown-options', ['options' => $statusOptions, 'selected' => old('status', $dsr->status)])</select></div>
                            <div class="col-md-6"><label class="form-label" for="completed_date">{{ __('Completed date') }}</label><input type="date" name="completed_date" id="completed_date" class="form-control" value="{{ old('completed_date', $dsr->completed_date ? substr($dsr->completed_date, 0, 10) : '') }}"></div>
                            <div class="col-12"><label class="form-label" for="response_notes">{{ __('Response notes') }}</label><textarea name="response_notes" id="response_notes" rows="3" class="form-control">{{ old('response_notes', $dsr->response_notes) }}</textarea></div>
                            <div class="col-md-6"><label class="form-label" for="rejection_reason">{{ __('Rejection reason') }}</label><textarea name="rejection_reason" id="rejection_reason" rows="2" class="form-control">{{ old('rejection_reason', $dsr->rejection_reason) }}</textarea></div>
                            <div class="col-md-6"><label class="form-label" for="extension_reason">{{ __('Extension reason') }}</label><textarea name="extension_reason" id="extension_reason" rows="2" class="form-control">{{ old('extension_reason', $dsr->extension_reason) }}</textarea></div>
                        </div>
                        <button type="submit" class="btn atom-btn-white mt-3"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
                    </form>
                </div>
            </div>
            @include('cdpa::_audit-trail')
        </div>

        <div class="col-lg-4">
            <div class="card mb-4"><div class="card-header"><h5 class="mb-0">{{ __('Status') }}</h5></div><div class="card-body text-center"><span class="badge bg-{{ $statusColors[$dsr->status] ?? 'secondary' }} fs-5 px-4 py-2">{{ $statusOptions[$dsr->status] ?? ucfirst(str_replace('_', ' ', (string) $dsr->status)) }}</span></div></div>
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Request Types') }}</h5></div>
                <div class="card-body small">
                    <ul class="mb-0">
                        <li><strong>{{ __('Access') }}:</strong> {{ __('Right to obtain copy of data') }}</li>
                        <li><strong>{{ __('Rectification') }}:</strong> {{ __('Right to correct data') }}</li>
                        <li><strong>{{ __('Erasure') }}:</strong> {{ __('Right to delete data') }}</li>
                        <li><strong>{{ __('Portability') }}:</strong> {{ __('Right to data transfer') }}</li>
                        <li><strong>{{ __('Objection') }}:</strong> {{ __('Right to object to processing') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

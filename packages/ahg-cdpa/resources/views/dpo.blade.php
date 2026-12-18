{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', __('Data Protection Officer'))

@section('content')
@php
    $dpo = $dpos->firstWhere('is_active', 1) ?? $dpos->first();
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('j F Y') : '-';
@endphp
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.index') }}">CDPA</a></li>
                    <li class="breadcrumb-item active">{{ __('Data Protection Officer') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-user-shield me-2"></i>{{ __('Data Protection Officer') }}</h1>
            <p class="text-muted">{{ __('DPO appointment under CDPA [Chapter 12:07]') }}</p>
        </div>
        <div class="col-auto">
            <a href="{{ $dpo ? route('ahgcdpa.dpo-edit', ['id' => $dpo->id]) : route('ahgcdpa.dpo-edit') }}" class="btn atom-btn-white"><i class="fas fa-edit me-1"></i> {{ $dpo ? __('Edit DPO') : __('Appoint DPO') }}</a>
        </div>
    </div>

    @if($dpo)
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('DPO Details') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Name') }}</dt><dd class="col-sm-8"><strong>{{ $dpo->name }}</strong></dd>
                        <dt class="col-sm-4">{{ __('Email') }}</dt><dd class="col-sm-8">@if($dpo->email)<a href="mailto:{{ $dpo->email }}">{{ $dpo->email }}</a>@else - @endif</dd>
                        <dt class="col-sm-4">{{ __('Phone') }}</dt><dd class="col-sm-8">{{ $dpo->phone ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('Qualifications') }}</dt><dd class="col-sm-8">{!! nl2br(e($dpo->qualifications ?: '-')) !!}</dd>
                        <dt class="col-sm-4">{{ __('HIT Certificate Number') }}</dt><dd class="col-sm-8">{{ $dpo->hit_cert_number ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('Appointment Date') }}</dt><dd class="col-sm-8">{{ $fmt($dpo->appointment_date) }}</dd>
                        <dt class="col-sm-4">{{ __('Term End Date') }}</dt><dd class="col-sm-8">{{ $fmt($dpo->term_end_date) }}</dd>
                    </dl>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Form DP2 (Notification of DPO)') }}</h5></div>
                <div class="card-body">
                    @if($dpo->form_dp2_submitted)
                        <div class="alert alert-success mb-0">
                            <i class="fas fa-check-circle me-2"></i><strong>{{ __('Form DP2 Submitted') }}</strong><br>
                            @if($dpo->form_dp2_date)<small>{{ __('Date') }}: {{ $fmt($dpo->form_dp2_date) }}</small><br>@endif
                            @if($dpo->form_dp2_ref)<small>{{ __('Reference') }}: {{ $dpo->form_dp2_ref }}</small>@endif
                        </div>
                    @else
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i><strong>{{ __('Form DP2 Not Submitted') }}</strong><br>
                            <small>{{ __('Data controllers must notify POTRAZ of DPO appointment using Form DP2') }}</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Status') }}</h5></div>
                <div class="card-body text-center">
                    @if($dpo->is_active)
                        <span class="badge bg-success fs-5 px-4 py-2">{{ __('Active') }}</span>
                    @else
                        <span class="badge bg-secondary fs-5 px-4 py-2">{{ __('Inactive') }}</span>
                    @endif
                    @if($dpo->appointment_date)<p class="mt-2 mb-0 small text-muted">{{ __('Since') }} {{ \Illuminate\Support\Carbon::parse($dpo->appointment_date)->format('j M Y') }}</p>@endif
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('DPO Requirements') }}</h5></div>
                <div class="card-body small">
                    <ul class="mb-0">
                        <li>{{ __('Expert knowledge of data protection') }}</li>
                        <li>{{ __('Knowledge of organization operations') }}</li>
                        <li>{{ __('Independent position') }}</li>
                        <li>{{ __('Direct reporting to management') }}</li>
                        <li>{{ __('HIT certification recommended') }}</li>
                    </ul>
                </div>
            </div>
            @if($dpos->count() > 1)
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Previous appointments') }}</h5></div>
                <ul class="list-group list-group-flush">
                    @foreach($dpos->where('id', '!=', $dpo->id) as $other)
                        <li class="list-group-item"><a href="{{ route('ahgcdpa.dpo-edit', ['id' => $other->id]) }}">{{ $other->name }}</a> <small class="text-muted">{{ $fmt($other->appointment_date) }} - {{ $fmt($other->term_end_date) }}</small></li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
    </div>
    @else
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-user-shield fa-4x text-muted mb-3"></i>
            <h4>{{ __('No Data Protection Officer Appointed') }}</h4>
            <p class="text-muted mb-4">{{ __('Data controllers processing personal data must appoint a DPO under the CDPA.') }}</p>
            <a href="{{ route('ahgcdpa.dpo-edit') }}" class="btn atom-btn-white btn-lg"><i class="fas fa-plus me-2"></i>{{ __('Appoint DPO') }}</a>
        </div>
    </div>
    @endif
</div>
@endsection

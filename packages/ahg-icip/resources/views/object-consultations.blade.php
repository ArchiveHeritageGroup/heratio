{{--
  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems
  Email: johan@plainsailingisystems.co.za

  This file is part of Heratio.

  Heratio is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published by
  the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.
--}}
@extends('theme::layouts.1col')

@section('title', __('Consultation History'))

@section('content')
@php
    $words = fn ($v) => ucwords(str_replace('_', ' ', (string) $v));
    $statusClasses = ['completed' => 'bg-success', 'scheduled' => 'bg-info', 'follow_up_required' => 'bg-warning text-dark'];
    $methodIcons = ['in_person' => 'fa-user', 'phone' => 'fa-phone', 'video' => 'fa-video', 'email' => 'fa-envelope', 'letter' => 'fa-envelope-open-text'];
    $addUrl = route('ahgicip.consultation-edit', ['object_id' => $object->id]);
@endphp
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ url('/'.$object->slug) }}">{{ $object->title ?? __('Record') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.object-icip', ['slug' => $object->slug]) }}">ICIP</a></li>
            <li class="breadcrumb-item active">{{ __('Consultations') }}</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-comments me-2"></i>{{ __('Consultation History') }}</h1>
        <a href="{{ $addUrl }}" class="btn atom-btn-outline-success"><i class="fas fa-plus-circle me-1"></i>{{ __('Log Consultation') }}</a>
    </div>

    <div class="card mb-3"><div class="card-body py-2"><strong>{{ count($consultations) }}</strong> {{ __('consultations recorded') }}</div></div>

    @if(count($consultations) === 0)
        <div class="card"><div class="card-body text-center text-muted py-5">
            <i class="fas fa-comments fa-2x"></i>
            <p class="mb-0 mt-2">{{ __('No consultations recorded for this record.') }}</p>
            <a href="{{ $addUrl }}" class="btn atom-btn-outline-success mt-3"><i class="fas fa-plus-circle me-1"></i>{{ __('Log First Consultation') }}</a>
        </div></div>
    @else
        @foreach($consultations as $consultation)
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-start">
                    <div>
                        <h5 class="mb-1">{{ $consultation->community_name }}</h5>
                        <p class="text-muted mb-0">
                            <i class="fas fa-calendar me-1"></i>{{ $consultation->consultation_date ? \Illuminate\Support\Carbon::parse($consultation->consultation_date)->format('j F Y') : '-' }}
                            - {{ __($consultationTypes[$consultation->consultation_type] ?? $words($consultation->consultation_type)) }}
                            - <i class="fas {{ $methodIcons[$consultation->consultation_method] ?? 'fa-comment' }}"></i> {{ __($consultationMethods[$consultation->consultation_method] ?? $words($consultation->consultation_method)) }}
                        </p>
                    </div>
                    <span class="badge {{ $statusClasses[$consultation->status] ?? 'bg-secondary' }}">{{ __($words($consultation->status)) }}</span>
                </div>
                <div class="card-body">
                    <h6>{{ __('Summary') }}</h6>
                    <p>{!! nl2br(e($consultation->summary)) !!}</p>
                    @if($consultation->outcomes)<h6>{{ __('Outcomes') }}</h6><p class="mb-0">{!! nl2br(e($consultation->outcomes)) !!}</p>@endif
                    @if($consultation->follow_up_date)
                        <small class="text-muted"><i class="fas fa-level-up-alt fa-rotate-90 me-1"></i>{{ __('Follow-up:') }} {{ \Illuminate\Support\Carbon::parse($consultation->follow_up_date)->format('j M Y') }}</small>
                    @endif
                </div>
                <div class="card-footer">
                    <a href="{{ route('ahgicip.consultation-view', ['id' => $consultation->id]) }}" class="btn btn-sm atom-btn-white">{{ __('View Details') }}</a>
                    <a href="{{ route('ahgicip.consultation-edit', ['id' => $consultation->id]) }}" class="btn btn-sm atom-btn-white">{{ __('Edit') }}</a>
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection

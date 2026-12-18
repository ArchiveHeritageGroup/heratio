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

@section('title', __('Consultation'))

@section('content')
@php
    $d = fn ($v, $f = 'j M Y') => $v ? \Illuminate\Support\Carbon::parse($v)->format($f) : '-';
    $words = fn ($v) => ucwords(str_replace('_', ' ', (string) $v));
    $statusClasses = ['completed' => 'bg-success', 'scheduled' => 'bg-info', 'cancelled' => 'bg-secondary', 'follow_up_required' => 'bg-warning text-dark'];
    $methodIcons = ['in_person' => 'fa-user', 'phone' => 'fa-phone', 'video' => 'fa-video', 'email' => 'fa-envelope', 'letter' => 'fa-envelope-open-text'];
    $c = $consultation;
    $followOverdue = $c->follow_up_date && \Illuminate\Support\Carbon::parse($c->follow_up_date)->endOfDay()->isPast() && $c->status === 'follow_up_required';
@endphp
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.dashboard') }}">ICIP</a></li>
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.consultations') }}">{{ __('Consultations') }}</a></li>
            <li class="breadcrumb-item active">{{ __('View Consultation') }}</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h1><i class="fas fa-comments me-2"></i>{{ __('Consultation with :name', ['name' => $c->community_name]) }}</h1>
            <p class="text-muted mb-0">{{ $d($c->consultation_date, 'j F Y') }} - {{ __($consultationTypes[$c->consultation_type] ?? $words($c->consultation_type)) }}</p>
        </div>
        <a href="{{ route('ahgicip.consultation-edit', ['id' => $c->id]) }}" class="btn atom-btn-outline-success"><i class="fas fa-pencil-alt me-1"></i>{{ __('Edit') }}</a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Summary') }}</h5></div>
                <div class="card-body">{!! nl2br(e($c->summary)) !!}</div>
            </div>
            @if($c->outcomes)
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Outcomes') }}</h5></div>
                <div class="card-body">{!! nl2br(e($c->outcomes)) !!}</div>
            </div>
            @endif
            @if($c->action_items)
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Action Items') }}</h5></div>
                <div class="card-body">{!! nl2br(e($c->action_items)) !!}</div>
            </div>
            @endif

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Attendees') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        @if($c->community_representatives)<div class="col-md-6 mb-3"><h6>{{ __('Community Representatives') }}</h6><p class="mb-0">{!! nl2br(e($c->community_representatives)) !!}</p></div>@endif
                        @if($c->institution_representatives)<div class="col-md-6 mb-3"><h6>{{ __('Institution Representatives') }}</h6><p class="mb-0">{!! nl2br(e($c->institution_representatives)) !!}</p></div>@endif
                        @if($c->attendees)<div class="col-12"><h6>{{ __('Other Attendees') }}</h6><p class="mb-0">{!! nl2br(e($c->attendees)) !!}</p></div>@endif
                    </div>
                    @if(! $c->community_representatives && ! $c->institution_representatives && ! $c->attendees)
                        <p class="text-muted mb-0">{{ __('No attendee information recorded') }}</p>
                    @endif
                </div>
            </div>

            @if($c->follow_up_date || $c->follow_up_notes)
            <div class="card mb-4 {{ $followOverdue ? 'border-danger' : '' }}">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>{{ __('Follow-up') }}</h5></div>
                <div class="card-body">
                    @if($c->follow_up_date)
                        <p class="mb-2"><strong>{{ __('Follow-up Date:') }}</strong>
                            <span class="{{ $followOverdue ? 'text-danger fw-bold' : '' }}">{{ $d($c->follow_up_date, 'j F Y') }}@if($followOverdue) <span class="badge bg-danger ms-2">{{ __('Overdue') }}</span>@endif</span>
                        </p>
                    @endif
                    @if($c->follow_up_notes)<h6>{{ __('Notes') }}</h6>{!! nl2br(e($c->follow_up_notes)) !!}@endif
                </div>
            </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Details') }}</h5></div>
                <div class="card-body">
                    <dl class="mb-0">
                        <dt>{{ __('Community') }}</dt><dd><a href="{{ route('ahgicip.community-view', ['id' => $c->community_id]) }}">{{ $c->community_name }}</a></dd>
                        <dt>{{ __('Type') }}</dt><dd>{{ __($consultationTypes[$c->consultation_type] ?? $words($c->consultation_type)) }}</dd>
                        <dt>{{ __('Method') }}</dt><dd><i class="fas {{ $methodIcons[$c->consultation_method] ?? 'fa-comment' }} me-1"></i>{{ __($consultationMethods[$c->consultation_method] ?? $words($c->consultation_method)) }}</dd>
                        @if($c->location)<dt>{{ __('Location') }}</dt><dd>{{ $c->location }}</dd>@endif
                        <dt>{{ __('Status') }}</dt><dd><span class="badge {{ $statusClasses[$c->status] ?? 'bg-secondary' }}">{{ __($consultationStatuses[$c->status] ?? $words($c->status)) }}</span></dd>
                        @if($c->is_confidential)<dt>{{ __('Confidentiality') }}</dt><dd><span class="badge bg-danger">{{ __('Confidential') }}</span></dd>@endif
                    </dl>
                </div>
            </div>

            @if($c->object_title)
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Linked Record') }}</h5></div>
                <div class="card-body">
                    @if($c->slug)<a href="{{ route('ahgicip.object-icip', ['slug' => $c->slug]) }}"><i class="fas fa-archive me-2"></i>{{ $c->object_title }}</a>@else{{ $c->object_title }}@endif
                </div>
            </div>
            @endif

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Actions') }}</h5></div>
                <div class="card-body">
                    <a href="{{ route('ahgicip.consultation-edit', array_filter(['object_id' => $c->information_object_id])) }}" class="btn atom-btn-white w-100 mb-2"><i class="fas fa-plus-circle me-1"></i>{{ __('Log Follow-up') }}</a>
                    <a href="{{ route('ahgicip.community-view', ['id' => $c->community_id]) }}" class="btn atom-btn-white w-100"><i class="fas fa-users me-1"></i>{{ __('View Community') }}</a>
                </div>
            </div>
            <div class="card mt-4">
                <div class="card-body small text-muted">
                    <p class="mb-1"><strong>{{ __('Created:') }}</strong> {{ $d($c->created_at, 'j M Y H:i') }}</p>
                    <p class="mb-0"><strong>{{ __('Last Updated:') }}</strong> {{ $d($c->updated_at, 'j M Y H:i') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

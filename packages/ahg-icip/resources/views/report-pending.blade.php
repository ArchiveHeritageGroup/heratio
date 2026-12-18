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

@section('title', __('Records Pending Consultation'))

@section('content')
@php $statusClasses = ['pending_consultation' => 'bg-warning text-dark', 'consultation_in_progress' => 'bg-info']; @endphp
<div class="container-xxl">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.dashboard') }}">ICIP</a></li>
            <li class="breadcrumb-item"><a href="{{ route('ahgicip.reports') }}">{{ __('Reports') }}</a></li>
            <li class="breadcrumb-item active">{{ __('Pending Consultation') }}</li>
        </ol>
    </nav>
    <h1 class="mb-4"><i class="fas fa-history text-warning me-2"></i>{{ __('Records Pending Consultation') }}</h1>

    <div class="card">
        <div class="card-header"><strong>{{ count($records) }}</strong> {{ __('records require consultation') }}</div>
        <div class="card-body p-0">
            @if(count($records) === 0)
                <div class="p-4 text-center text-muted"><i class="fas fa-check-circle fa-2x text-success"></i><p class="mb-0 mt-2">{{ __('No records pending consultation') }}</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>{{ __('Record') }}</th><th>{{ __('Identifier') }}</th><th>{{ __('Community') }}</th><th>{{ __('Status') }}</th><th>{{ __('Created') }}</th><th>{{ __('Actions') }}</th></tr></thead>
                        <tbody>
                            @foreach($records as $record)
                                <tr>
                                    <td>
                                        @if($record->slug)
                                            <a href="{{ route('ahgicip.object-icip', ['slug' => $record->slug]) }}">{{ $record->object_title ?? __('Untitled') }}</a>
                                        @else
                                            {{ $record->object_title ?? __('Untitled') }}
                                        @endif
                                    </td>
                                    <td>{{ $record->identifier ?? '-' }}</td>
                                    <td>{{ $record->community_name ?? __('Not specified') }}</td>
                                    <td><span class="badge {{ $statusClasses[$record->consent_status] ?? 'bg-secondary' }}">{{ __($statusOptions[$record->consent_status] ?? ucwords(str_replace('_', ' ', (string) $record->consent_status))) }}</span></td>
                                    <td>{{ $record->created_at ? \Illuminate\Support\Carbon::parse($record->created_at)->format('j M Y') : '-' }}</td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('ahgicip.consent-edit', ['id' => $record->id]) }}" class="btn atom-btn-white" title="{{ __('Edit Consent') }}"><i class="fas fa-pencil-alt"></i></a>
                                            <a href="{{ route('ahgicip.consultation-edit', ['object_id' => $record->information_object_id]) }}" class="btn atom-btn-white" title="{{ __('Log Consultation') }}"><i class="fas fa-comments"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

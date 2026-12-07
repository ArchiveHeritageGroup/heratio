{{--
  Ingestion Manager - Heratio
  Migrated from AtoM ahgIngestPlugin ingest/indexSuccess.php

  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems

  This file is part of Heratio.
  Heratio is free software under the GNU AGPL v3.
--}}
@extends('theme::layouts.1col')
@section('title', 'Ingestion Manager')

@section('content')
<h1>{{ __('Ingestion Manager') }}</h1>

<nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ url('/admin') }}">{{ __('Admin') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Ingestion Manager') }}</li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">{{ __('Manage batch imports of records and digital objects') }}</p>
    <div>
        <div class="btn-group me-2">
            <a href="{{ route('ingest.template', 'archive') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-download me-1"></i>{{ __('CSV Template') }}
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                {{ __('Gallery / museum') }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('ingest.template', ['sector' => 'gallery', 'format' => 'xlsx']) }}">{{ __('Gallery template (Excel)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('ingest.template', 'gallery') }}">{{ __('Gallery template (CSV)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('ingest.template', ['sector' => 'museum', 'format' => 'xlsx']) }}">{{ __('Museum template (Excel)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('ingest.template', 'museum') }}">{{ __('Museum template (CSV)') }}</a></li>
            </ul>
        </div>
        <a href="{{ route('ingest.grid') }}" class="btn btn btn-outline-secondary me-2" title="{{ __('Type or paste descriptions under one parent') }}">
            <i class="fas fa-table me-1" aria-hidden="true"></i>{{ __('Grid entry') }}
        </a>
        <a href="{{ route('ingest.configure') }}" class="btn btn btn-outline-secondary">
            <i class="fas fa-plus me-1"></i>{{ __('New Ingest') }}
        </a>
    </div>
</div>

@if(empty($sessions) || count($sessions) === 0)
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">{{ __('No ingest sessions yet') }}</h5>
            <p class="text-muted">{{ __('Start a new ingest to batch-import records and digital objects') }}</p>
            <a href="{{ route('ingest.configure') }}" class="btn btn btn-outline-secondary">
                <i class="fas fa-plus me-1"></i>{{ __('New Ingest') }}
            </a>
        </div>
    </div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>{{ __('ID') }}</th>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Sector') }}</th>
                    <th>{{ __('Status') }}</th>
                    @if($isAdmin ?? false)
                        <th>{{ __('User') }}</th>
                    @endif
                    <th>{{ __('Updated') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sessions as $s)
                @php
                    $s = (object) $s;
                    $statusLabel = $s->status ?? 'unknown';
                    $statusClass = match($statusLabel) {
                        'completed' => 'success',
                        'failed' => 'danger',
                        'cancelled' => 'warning',
                        'commit' => 'info',
                        default => 'primary',
                    };
                @endphp
                <tr>
                    <td>{{ $s->id }}</td>
                    <td><strong>{{ e($s->title ?: 'Untitled session') }}</strong></td>
                    <td><span class="badge bg-secondary">{{ ucfirst($s->sector ?? '') }}</span></td>
                    <td><span class="badge bg-{{ $statusClass }}">{{ ucfirst($statusLabel) }}</span></td>
                    @if($isAdmin ?? false)
                        <td>{{ e($s->user_name ?? '') }}</td>
                    @endif
                    <td>{{ isset($s->updated_at) ? date('Y-m-d H:i', strtotime($s->updated_at)) : '' }}</td>
                    <td>
                        @if(in_array($statusLabel, ['configure', 'upload', 'map', 'validate', 'preview']) && Route::has('ingest.' . $statusLabel))
                            <a href="{{ route('ingest.' . $statusLabel, $s->id) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Resume') }}">
                                <i class="fas fa-play"></i>
                            </a>
                            <a href="{{ route('ingest.configure', $s->id) }}?cancel=1" class="btn btn-sm btn-outline-danger" title="{{ __('Cancel') }}" onclick="return confirm('Cancel this ingest session?')">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                        @if($statusLabel === 'completed')
                            <a href="{{ route('ingest.commit', $s->id) }}" class="btn btn-sm btn-outline-success" title="{{ __('View Report') }}">
                                <i class="fas fa-chart-bar"></i>
                            </a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection

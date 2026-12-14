{{--
  Ingestion Manager - Heratio
  Migrated from AtoM ahgIngestPlugin ingest/indexSuccess.php

  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems

  This file is part of Heratio.
  Heratio is free software under the GNU AGPL v3.
--}}
@extends('theme::layouts.1col')
@section('title', __('Ingestion Manager'))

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
                {{ __('More templates') }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('ingest.template', ['sector' => 'gallery', 'format' => 'xlsx']) }}">{{ __('Gallery template (Excel)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('ingest.template', 'gallery') }}">{{ __('Gallery template (CSV)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('ingest.template', ['sector' => 'museum', 'format' => 'xlsx']) }}">{{ __('Museum template (Excel)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('ingest.template', 'museum') }}">{{ __('Museum template (CSV)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('ingest.template', 'accession') }}">{{ __('Accession template (CSV)') }}</a></li>
            </ul>
        </div>
        <a href="{{ route('ingest.grid') }}" class="btn btn-outline-secondary me-2" title="{{ __('Type or paste descriptions under one parent') }}">
            <i class="fas fa-table me-1" aria-hidden="true"></i>{{ __('Grid entry') }}
        </a>
        <a href="{{ route('ingest.configure') }}" class="btn btn-outline-secondary">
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
            <a href="{{ route('ingest.configure') }}" class="btn btn-outline-secondary">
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
                    $statusNames = ['configure' => __('Configure'), 'upload' => __('Upload'), 'map' => __('Map'), 'validate' => __('Validate'), 'preview' => __('Preview'),
                        'commit' => __('Ready to commit'), 'completed' => __('Completed'), 'failed' => __('Failed'), 'cancelled' => __('Cancelled')];
                    $sessionName = $s->title ?: __('Untitled session');
                @endphp
                <tr>
                    <td>{{ $s->id }}</td>
                    <td><strong>{{ $sessionName }}</strong></td>
                    <td><span class="badge bg-secondary">{{ ($s->entity_type ?? '') === 'accession' ? __('Accessions') : (\AhgIngest\Services\IngestVocabulary::sectors()[$s->sector ?? ''] ?? ucfirst($s->sector ?? '')) }}</span></td>
                    <td><span class="badge bg-{{ $statusClass }}">{{ $statusNames[$statusLabel] ?? ucfirst($statusLabel) }}</span></td>
                    @if($isAdmin ?? false)
                        <td>{{ $s->user_name ?? '' }}</td>
                    @endif
                    <td>{{ isset($s->updated_at) ? date('Y-m-d H:i', strtotime($s->updated_at)) : '' }}</td>
                    <td>
                        @if(in_array($statusLabel, ['configure', 'upload', 'map', 'validate', 'preview', 'commit']) && Route::has('ingest.' . $statusLabel))
                            <a href="{{ route('ingest.' . $statusLabel, $s->id) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Resume') }}" aria-label="{{ __('Resume :name', ['name' => $sessionName]) }}">
                                <i class="fas fa-play" aria-hidden="true"></i>
                            </a>
                            <form method="post" action="{{ route('ingest.cancel', $s->id) }}" class="d-inline" onsubmit="return confirm(@js(__('Cancel this ingest session?')))">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Cancel') }}" aria-label="{{ __('Cancel :name', ['name' => $sessionName]) }}">
                                    <i class="fas fa-times" aria-hidden="true"></i>
                                </button>
                            </form>
                        @endif
                        @if($statusLabel === 'completed')
                            <a href="{{ route('ingest.commit', $s->id) }}" class="btn btn-sm btn-outline-success" title="{{ __('View Report') }}" aria-label="{{ __('View Report: :name', ['name' => $sessionName]) }}">
                                <i class="fas fa-chart-bar" aria-hidden="true"></i>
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

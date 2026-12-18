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

@section('title', __('Semantic Search - Sync Logs'))

@section('content')
@php
    // Term-import runs are recorded with source "atom"; show them under a neutral name.
    $sourceLabel = fn ($s) => $s === 'atom' ? __('Taxonomy terms') : \Illuminate\Support\Str::headline((string) ($s ?: '-'));
    $sourceColor = fn ($s) => $s === 'wordnet' ? 'info' : ($s === 'wikidata' ? 'dark' : 'secondary');
@endphp
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">
            <a href="{{ route('semantic-search.index') }}" class="text-decoration-none text-muted">
                <i class="fas fa-brain me-2"></i>{{ __('Semantic Search') }}
            </a>
            <i class="fas fa-chevron-right mx-2 small text-muted"></i>
            {{ __('Sync Logs') }}
        </h1>
        <a href="{{ route('semantic-search.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>{{ __('Back to Dashboard') }}
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <i class="fas fa-sync me-1"></i>{{ __('Synchronization History') }}
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Started') }}</th>
                            <th>{{ __('Source') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Terms Processed') }}</th>
                            <th>{{ __('Terms Added') }}</th>
                            <th>{{ __('Terms Updated') }}</th>
                            <th>{{ __('Synonyms Added') }}</th>
                            <th>{{ __('Duration') }}</th>
                            <th>{{ __('Message') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                        @php
                            $duration = ($log->started_at && $log->completed_at)
                                ? max(0, strtotime($log->completed_at) - strtotime($log->started_at)) : null;
                        @endphp
                        <tr>
                            <td><span class="text-muted small">{{ $log->started_at ? date('Y-m-d H:i:s', strtotime($log->started_at)) : '-' }}</span></td>
                            <td><span class="badge bg-{{ $sourceColor($log->source) }}">{{ $sourceLabel($log->source) }}</span></td>
                            <td>{{ $typeLabels[$log->sync_type] ?? \Illuminate\Support\Str::headline((string) ($log->sync_type ?: __('unknown'))) }}</td>
                            <td>
                                @if(in_array($log->status, ['completed', 'success'], true))
                                    <span class="badge bg-success"><i class="fas fa-check me-1"></i>{{ __('Completed') }}</span>
                                @elseif($log->status === 'running')
                                    <span class="badge bg-warning text-dark"><i class="fas fa-spinner fa-spin me-1"></i>{{ __('Running') }}</span>
                                @elseif($log->status === 'failed')
                                    <span class="badge bg-danger"><i class="fas fa-times me-1"></i>{{ __('Failed') }}</span>
                                @else
                                    <span class="badge bg-secondary">{{ $log->status ? \Illuminate\Support\Str::headline($log->status) : '-' }}</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format((int) $log->terms_processed) }}</td>
                            <td class="text-end">{{ number_format((int) $log->terms_added) }}</td>
                            <td class="text-end">{{ number_format((int) $log->terms_updated) }}</td>
                            <td class="text-end">{{ number_format((int) $log->synonyms_added) }}</td>
                            <td>
                                @if($duration === null)
                                    <span class="text-muted">-</span>
                                @elseif($duration < 60)
                                    {{ $duration }}s
                                @elseif($duration < 3600)
                                    {{ intdiv($duration, 60) }}m {{ $duration % 60 }}s
                                @else
                                    {{ intdiv($duration, 3600) }}h {{ intdiv($duration % 3600, 60) }}m
                                @endif
                            </td>
                            <td>
                                <span class="text-muted small" title="{{ $log->errors }}">{{ \Illuminate\Support\Str::limit((string) ($log->errors ?: '-'), 50) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                <i class="fas fa-info-circle me-1"></i>{{ __('No sync logs found') }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

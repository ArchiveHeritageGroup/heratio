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

@section('title', __('Semantic Search - Search Logs'))

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">
            <a href="{{ route('semantic-search.index') }}" class="text-decoration-none text-muted">
                <i class="fas fa-brain me-2"></i>{{ __('Semantic Search') }}
            </a>
            <i class="fas fa-chevron-right mx-2 small text-muted"></i>
            {{ __('Search Logs') }}
        </h1>
        <a href="{{ route('semantic-search.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>{{ __('Back to Dashboard') }}
        </a>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-chart-bar me-1"></i>{{ __('Popular Searches') }}
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($popularSearches as $search)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span class="text-truncate" style="max-width: 200px;" title="{{ $search->original_query }}">{{ $search->original_query }}</span>
                            <span class="badge bg-primary rounded-pill">{{ number_format((int) $search->count) }}</span>
                        </li>
                        @empty
                        <li class="list-group-item text-center text-muted">{{ __('No searches yet') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history me-1"></i>{{ __('Recent Searches') }}
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Time') }}</th>
                                    <th>{{ __('Original Query') }}</th>
                                    <th>{{ __('Expanded Query') }}</th>
                                    <th>{{ __('Results') }}</th>
                                    <th>{{ __('Time (ms)') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                <tr>
                                    <td><span class="text-muted small">{{ $log->created_at ? \Illuminate\Support\Carbon::parse($log->created_at)->format('M j, H:i') : '-' }}</span></td>
                                    <td><strong title="{{ $log->original_query }}">{{ \Illuminate\Support\Str::limit((string) $log->original_query, 30) }}</strong></td>
                                    <td>
                                        <span class="text-muted small" title="{{ $log->expanded_query }}">{{ \Illuminate\Support\Str::limit((string) ($log->expanded_query ?: '-'), 40) }}</span>
                                    </td>
                                    <td class="text-end">
                                        @if($log->result_count !== null)
                                            <span class="badge bg-{{ $log->result_count > 0 ? 'success' : 'secondary' }}">{{ number_format((int) $log->result_count) }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($log->search_time_ms !== null)
                                            <span class="text-muted small">{{ number_format((int) $log->search_time_ms) }}ms</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-info-circle me-1"></i>{{ __('No search logs found') }}
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

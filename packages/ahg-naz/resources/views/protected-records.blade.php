{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', 'Protected Records')

@section('content')
@php
    $typeColors = ['cabinet' => 'danger', 'security' => 'dark', 'personal' => 'info', 'legal' => 'warning', 'commercial' => 'primary'];
    $typeLabels = $labels['protection_type'] ?? [];
@endphp

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.index') }}">NAZ</a></li>
                    <li class="breadcrumb-item active">{{ __('Protected Records') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-shield-alt me-2"></i>{{ __('Protected Records') }}</h1>
            <p class="text-muted">{{ __('Records exempt from access under Section 12') }}</p>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('ahgnaz.protected-records') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="naz-pr-type">{{ __('Protection Type') }}</label>
                    <select id="naz-pr-type" name="protection_type" class="form-select form-select-sm">
                        <option value="">{{ __('All Types') }}</option>
                        @foreach ($typeLabels as $code => $label)
                            <option value="{{ $code }}" @selected(request('protection_type') === (string) $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="naz-pr-query">{{ __('Search') }}</label>
                    <input id="naz-pr-query" type="text" name="query" class="form-control form-control-sm" value="{{ request('query') }}" placeholder="{{ __('Title, reason or authority reference') }}">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-primary w-100">{{ __('Filter') }}</button>
                </div>
            </form>
        </div>
    </div>

    <p class="text-muted">{{ __(':count records found.', ['count' => $total]) }}</p>

    <div class="card">
        <div class="card-body p-0">
            @if ($rows->isEmpty())
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-shield-alt fa-3x mb-3"></i>
                    <p>{{ __('No protected records registered.') }}</p>
                </div>
            @else
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Record') }}</th>
                            <th>{{ __('Protection Type') }}</th>
                            <th>{{ __('Reason') }}</th>
                            <th>{{ __('Authority Reference') }}</th>
                            <th>{{ __('Start') }}</th>
                            <th>{{ __('End') }}</th>
                            <th>{{ __('Review Date') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td>{{ $r->io_title ?: __('Record #:id', ['id' => $r->information_object_id]) }}</td>
                                <td>
                                    <span class="badge bg-{{ $typeColors[$r->protection_type] ?? 'secondary' }}">
                                        {{ isset($typeLabels[$r->protection_type]) ? $typeLabels[$r->protection_type] : ucfirst($r->protection_type) }}
                                    </span>
                                </td>
                                <td title="{{ $r->protection_reason }}">{{ \Illuminate\Support\Str::limit($r->protection_reason, 40) }}</td>
                                <td>{{ $r->authority_reference ?: '-' }}</td>
                                <td>{{ \Carbon\Carbon::parse($r->protection_start)->format('j M Y') }}</td>
                                <td>{{ $r->protection_end ? \Carbon\Carbon::parse($r->protection_end)->format('j M Y') : __('Indefinite') }}</td>
                                <td>{{ $r->review_date ? \Carbon\Carbon::parse($r->review_date)->format('j M Y') : '-' }}</td>
                                <td>
                                    <span class="badge bg-{{ $r->status === 'active' ? 'success' : 'secondary' }}">
                                        {{ ucfirst($r->status ?? '') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    @if ($total > $limit)
        <nav class="mt-3" aria-label="{{ __('Pagination') }}">
            <ul class="pagination pagination-sm">
                @for ($p = 1; $p <= ceil($total / $limit); $p++)
                    <li class="page-item {{ $p == $page ? 'active' : '' }}">
                        <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $p]) }}">{{ $p }}</a>
                    </li>
                @endfor
            </ul>
        </nav>
    @endif
</div>
@endsection

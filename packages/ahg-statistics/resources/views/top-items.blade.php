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

@section('title', 'Top Items')

@section('content')
<div class="container-fluid px-4 py-3">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('statistics.dashboard') }}">{{ __('Statistics') }}</a></li>
            <li class="breadcrumb-item active">{{ __('Top :value1s', ['value1' => ucfirst($eventType)]) }}</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-trophy me-2"></i>{{ __('Top :value1 Items', ['value1' => $eventType === 'view' ? 'Viewed' : 'Downloaded']) }}
        </h1>
        <a href="{{ route('statistics.export', ['type' => 'top_items', 'event' => $eventType, 'limit' => $limit, 'start' => $startDate, 'end' => $endDate]) }}" class="btn btn-outline-secondary">
            <i class="fas fa-download me-1"></i>{{ __('Export CSV') }}
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body py-2">
            <form method="get" class="row g-3 align-items-center">
                <input type="hidden" name="type" value="{{ $eventType }}">
                <div class="col-auto">
                    <label class="form-label mb-0">{{ __('Period:') }}</label>
                </div>
                <div class="col-auto">
                    <input type="date" name="start" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-auto">to</div>
                <div class="col-auto">
                    <input type="date" name="end" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-auto">
                    <select name="limit" class="form-select form-select-sm">
                        <option value="25" {{ $limit == 25 ? 'selected' : '' }}>{{ __('Top 25') }}</option>
                        <option value="50" {{ $limit == 50 ? 'selected' : '' }}>{{ __('Top 50') }}</option>
                        <option value="100" {{ $limit == 100 ? 'selected' : '' }}>{{ __('Top 100') }}</option>
                        <option value="500" {{ $limit == 500 ? 'selected' : '' }}>{{ __('Top 500') }}</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('Apply') }}</button>
                </div>
            </form>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $eventType === 'view' ? 'active' : '' }}" href="{{ route('statistics.topItems', ['type' => 'view', 'start' => $startDate, 'end' => $endDate, 'limit' => $limit]) }}">
                <i class="fas fa-eye me-1"></i>{{ __('Views') }}
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $eventType === 'download' ? 'active' : '' }}" href="{{ route('statistics.topItems', ['type' => 'download', 'start' => $startDate, 'end' => $endDate, 'limit' => $limit]) }}">
                <i class="fas fa-download me-1"></i>{{ __('Downloads') }}
            </a>
        </li>
    </ul>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">{{ __('Rank') }}</th>
                            <th>{{ __('Title') }}</th>
                            <th class="text-end" style="width: 120px">{{ __('Total') }}</th>
                            <th class="text-end" style="width: 120px">{{ __('Unique') }}</th>
                            <th style="width: 100px">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items ?? [] as $idx => $item)
                            <tr>
                                <td><span class="badge bg-secondary">{{ $idx + 1 }}</span></td>
                                <td>
                                    @if(!empty($item->slug))
                                        <a href="{{ url('/'.$item->slug) }}" target="_blank">
                                            {{ $item->title ?? ('Object #'.$item->object_id) }}
                                        </a>
                                    @else
                                        {{ $item->title ?? ('Object #'.$item->object_id) }}
                                    @endif
                                </td>
                                <td class="text-end"><strong>{{ number_format($item->total) }}</strong></td>
                                <td class="text-end">{{ number_format($item->unique_visitors) }}</td>
                                <td>
                                    <a href="{{ route('statistics.item', ['object_id' => $item->object_id, 'start' => $startDate, 'end' => $endDate]) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-chart-line"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        @if(! count($items ?? []))
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('No data for this period') }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

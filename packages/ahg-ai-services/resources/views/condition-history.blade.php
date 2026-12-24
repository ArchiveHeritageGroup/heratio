{{--
  AI condition assessment history (heratio#1809).
  SPDX-License-Identifier: AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')

@section('title', __('AI condition assessment history'))
@section('body-class', 'ai ai-condition history')

@section('sidebar')
<div class="sidebar-content">
    @include('ahg-ai-services::_condition-report-nav')
</div>
@endsection

@section('title-block')
<h1 class="h3 mb-0"><i class="fas fa-history me-2" aria-hidden="true"></i>{{ __('AI condition assessment history') }}</h1>
<p class="text-muted small mb-3">{{ __('Every AI condition assessment you may see, with who ran it and what was decided.') }}</p>
@endsection

@section('content')
<form method="get" action="{{ route('admin.ai.condition.history') }}" class="row g-2 align-items-end mb-3">
    <div class="col-sm-6 col-md-2">
        <label for="f-from" class="form-label small mb-0">{{ __('From') }}</label>
        <input type="date" id="f-from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm">
    </div>
    <div class="col-sm-6 col-md-2">
        <label for="f-to" class="form-label small mb-0">{{ __('To') }}</label>
        <input type="date" id="f-to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm">
    </div>
    <div class="col-sm-6 col-md-2">
        <label for="f-grade" class="form-label small mb-0">{{ __('Grade') }}</label>
        <select id="f-grade" name="grade" class="form-select form-select-sm">
            <option value="">{{ __('All') }}</option>
            @foreach($choices['grades'] as $code => $label)
            <option value="{{ $code }}" @selected(($filters['grade'] ?? '') === (string) $code)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6 col-md-2">
        <label for="f-status" class="form-label small mb-0">{{ __('Review status') }}</label>
        <select id="f-status" name="status" class="form-select form-select-sm">
            <option value="">{{ __('All') }}</option>
            @foreach($choices['statuses'] as $st)
            <option value="{{ $st }}" @selected(($filters['status'] ?? '') === (string) $st)>{{ __(ucfirst($st)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6 col-md-2">
        <label for="f-source" class="form-label small mb-0">{{ __('Source') }}</label>
        <select id="f-source" name="source" class="form-select form-select-sm">
            <option value="">{{ __('All') }}</option>
            @foreach($choices['sources'] as $src)
            <option value="{{ $src }}" @selected(($filters['source'] ?? '') === (string) $src)>{{ __(ucfirst($src)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6 col-md-2">
        <label for="f-client" class="form-label small mb-0">{{ __('Client') }}</label>
        <select id="f-client" name="client" class="form-select form-select-sm">
            <option value="">{{ __('All') }}</option>
            <option value="none" @selected(($filters['client'] ?? '') === 'none')>{{ __('In the app (no client)') }}</option>
            @foreach($choices['clients'] as $id => $name)
            <option value="{{ $id }}" @selected(($filters['client'] ?? '') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6 col-md-2">
        <label for="f-user" class="form-label small mb-0">{{ __('Run by') }}</label>
        <select id="f-user" name="user" class="form-select form-select-sm">
            <option value="">{{ __('Anyone') }}</option>
            @foreach($choices['users'] as $id => $name)
            <option value="{{ $id }}" @selected(($filters['user'] ?? '') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-sm atom-btn-white">{{ __('Filter') }}</button>
        <a href="{{ route('admin.ai.condition.history') }}" class="btn btn-sm btn-link">{{ __('Clear') }}</a>
        <a href="{{ route('admin.ai.condition.history', array_merge(array_filter($filters, 'strlen'), ['format' => 'csv'])) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>{{ __('Export CSV') }}</a>
    </div>
</form>

<p class="small text-muted">{{ trans_choice(':count assessment|:count assessments', $total, ['count' => $total]) }}</p>

@if($rows->isEmpty())
<div class="alert alert-info">{{ __('No assessments match these filters.') }}</div>
@else
<div class="table-responsive">
    <table class="table table-hover table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th scope="col">{{ __('Date') }}</th>
                <th scope="col">{{ __('Record') }}</th>
                <th scope="col" class="text-center">{{ __('Score') }}</th>
                <th scope="col" class="text-center">{{ __('Grade') }}</th>
                <th scope="col" class="text-center">{{ __('Damages') }}</th>
                <th scope="col">{{ __('Model') }}</th>
                <th scope="col">{{ __('Status') }}</th>
                <th scope="col">{{ __('Run by') }}</th>
                <th scope="col">{{ __('Confirmed by') }}</th>
                <th scope="col">{{ __('Client') }}</th>
                <th scope="col" class="text-end">{{ __('Links') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $a)
            @php $st = \AhgAiServices\Services\ConditionAiHistoryService::status($a); @endphp
            <tr>
                <td class="small text-nowrap">{{ $a->created_at ? date('Y-m-d H:i', strtotime($a->created_at)) : '' }}</td>
                <td>
                    @if(!empty($a->object_slug))
                    <a href="{{ url('/'.$a->object_slug) }}">{{ \Illuminate\Support\Str::limit($a->object_title ?: $a->object_slug, 50) }}</a>
                    @else
                    <span class="text-muted">{{ __('Standalone') }}</span>
                    @endif
                </td>
                <td class="text-center">{{ $a->overall_score !== null ? number_format((float) $a->overall_score, 1) : '-' }}</td>
                <td class="text-center">{{ $a->condition_grade ? __($choices['grades'][$a->condition_grade] ?? ucfirst($a->condition_grade)) : '-' }}</td>
                <td class="text-center">{{ (int) $a->damage_count }}</td>
                <td class="small">{{ $a->model_version ?: '-' }}</td>
                <td><span class="badge {{ $st === 'confirmed' ? 'bg-success' : ($st === 'dismissed' ? 'bg-secondary' : 'bg-warning text-dark') }}">{{ __(ucfirst($st)) }}</span></td>
                <td class="small">{{ $a->run_by ?? '-' }}</td>
                <td class="small">{{ $a->confirmed_by_name ?? '-' }}@if($a->confirmed_at)<br><span class="text-muted">{{ date('Y-m-d', strtotime($a->confirmed_at)) }}</span>@endif</td>
                <td class="small">{{ $a->client_name ?? ($a->api_client_id ? '#'.$a->api_client_id : __('In the app')) }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.ai.condition.view', ['id' => $a->id]) }}" class="btn btn-sm btn-outline-primary" title="{{ __('View assessment') }}" aria-label="{{ __('View assessment') }}"><i class="fas fa-eye" aria-hidden="true"></i></a>
                    @if($a->condition_report_id && !empty($a->object_slug))
                    <a href="{{ route('io.condition', $a->object_slug) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Condition report') }}" aria-label="{{ __('Condition report') }}"><i class="fas fa-clipboard-check" aria-hidden="true"></i></a>
                    @endif
                    @if(!empty($a->overlay_path) && str_starts_with((string) $a->overlay_path, '/uploads/'))
                    <a href="{{ url($a->overlay_path) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Damage overlay') }}" aria-label="{{ __('Damage overlay') }}"><i class="fas fa-image" aria-hidden="true"></i></a>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if($pages > 1)
<nav aria-label="{{ __('Pages') }}">
    <ul class="pagination pagination-sm justify-content-center">
        @for($p = 1; $p <= $pages; $p++)
        <li class="page-item {{ $p === $page ? 'active' : '' }}">
            <a class="page-link" href="{{ route('admin.ai.condition.history', array_merge(array_filter($filters, 'strlen'), ['page' => $p])) }}">{{ $p }}</a>
        </li>
        @endfor
    </ul>
</nav>
@endif
@endif
@endsection

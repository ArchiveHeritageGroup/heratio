{{--
  API clients that use AI condition assessment (heratio#1808).
  SPDX-License-Identifier: AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')

@section('title', __('AI condition assessment clients'))
@section('body-class', 'ai ai-condition clients')

@section('sidebar')
<div class="sidebar-content">
    @include('ahg-ai-services::_condition-report-nav')
</div>
@endsection

@section('title-block')
<h1 class="h3 mb-0"><i class="fas fa-plug me-2" aria-hidden="true"></i>{{ __('AI condition assessment clients') }}</h1>
<p class="text-muted small mb-3">{{ __('Who asks for AI condition assessments: API clients, and people working in the app. Counts include only assessments you may see.') }}</p>
@endsection

@section('content')
@if($clients->isEmpty())
<div class="alert alert-info">{{ __('No AI condition assessments yet.') }}</div>
@else
<div class="table-responsive">
    <table class="table table-hover table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th scope="col">{{ __('Client') }}</th>
                <th scope="col">{{ __('Organisation') }}</th>
                <th scope="col" class="text-end">{{ __('Assessments') }}</th>
                <th scope="col" class="text-end">{{ __('Confirmed') }}</th>
                <th scope="col">{{ __('First') }}</th>
                <th scope="col">{{ __('Last') }}</th>
                <th scope="col" class="text-end">{{ __('History') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($clients as $c)
            <tr>
                <td>
                    @if($c->client_id === null)
                    <em>{{ __('In the app (no client)') }}</em>
                    @elseif(! $c->known)
                    {{ __('Removed client #:id', ['id' => $c->client_id]) }}
                    @else
                    {{ $c->name }}
                    @if($c->is_active === false) <span class="badge bg-secondary">{{ __('Inactive') }}</span> @endif
                    @endif
                </td>
                <td class="small">{{ $c->organization ?? '-' }}</td>
                <td class="text-end">{{ $c->calls }}</td>
                <td class="text-end">{{ $c->confirmed }} <span class="text-muted small">({{ $c->confirmed_share }}%)</span></td>
                <td class="small text-nowrap">{{ $c->first_call ? date('Y-m-d', strtotime($c->first_call)) : '-' }}</td>
                <td class="small text-nowrap">{{ $c->last_call ? date('Y-m-d', strtotime($c->last_call)) : '-' }}</td>
                <td class="text-end"><a href="{{ route('admin.ai.condition.history', ['client' => $c->client_id ?? 'none']) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a></td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection

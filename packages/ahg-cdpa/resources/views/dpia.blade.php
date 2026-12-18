{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', __('Data Protection Impact Assessments'))

@section('content')
@php
    $riskColors = ['low' => 'success', 'medium' => 'warning', 'high' => 'danger', 'critical' => 'dark'];
    $statusColors = ['draft' => 'secondary', 'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
@endphp
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.index') }}">CDPA</a></li>
                    <li class="breadcrumb-item active">{{ __('Data Protection Impact Assessments') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-clipboard-check me-2"></i>{{ __('Data Protection Impact Assessments') }}</h1>
            <p class="text-muted">{{ __('DPIAs required for high-risk processing under CDPA') }}</p>
        </div>
        <div class="col-auto">
            <a href="{{ route('ahgcdpa.dpia-create') }}" class="btn atom-btn-white"><i class="fas fa-plus me-1"></i> {{ __('New DPIA') }}</a>
        </div>
    </div>

    @if($statuses->isNotEmpty())
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link {{ request('status') ? '' : 'active' }}" href="{{ route('ahgcdpa.dpia') }}">{{ __('All') }}</a></li>
        @foreach($statuses as $s)
            <li class="nav-item"><a class="nav-link {{ request('status') === $s ? 'active' : '' }}" href="{{ route('ahgcdpa.dpia', ['status' => $s]) }}">{{ ucfirst($s) }}</a></li>
        @endforeach
    </ul>
    @endif

    <div class="card">
        <div class="card-body p-0">
            @if($dpias->isEmpty())
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-clipboard-check fa-3x mb-3"></i>
                    <p>{{ __('No DPIAs on record.') }}</p>
                    <a href="{{ route('ahgcdpa.dpia-create') }}" class="btn atom-btn-white">{{ __('Create DPIA') }}</a>
                </div>
            @else
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>{{ __('Name') }}</th><th>{{ __('Processing Activity') }}</th><th>{{ __('Risk Level') }}</th><th>{{ __('Status') }}</th><th>{{ __('Assessor') }}</th><th>{{ __('Assessed') }}</th><th>{{ __('Actions') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach($dpias as $dpia)
                            <tr>
                                <td><a href="{{ route('ahgcdpa.dpia-view', ['id' => $dpia->id]) }}"><strong>{{ $dpia->name }}</strong></a></td>
                                <td>{{ $dpia->activity_name ?? '-' }}</td>
                                <td><span class="badge bg-{{ $riskColors[$dpia->risk_level] ?? 'secondary' }}">{{ ucfirst($dpia->risk_level ?? __('Unknown')) }}</span></td>
                                <td><span class="badge bg-{{ $statusColors[$dpia->status] ?? 'secondary' }}">{{ ucfirst($dpia->status ?? __('Draft')) }}</span></td>
                                <td>{{ $dpia->assessor_name ?? '-' }}</td>
                                <td>{{ $dpia->assessment_date ? \Illuminate\Support\Carbon::parse($dpia->assessment_date)->format('j M Y') : '-' }}</td>
                                <td><a href="{{ route('ahgcdpa.dpia-view', ['id' => $dpia->id]) }}" class="btn btn-sm atom-btn-white" title="{{ __('View') }}" aria-label="{{ __('View') }}"><i class="fas fa-eye"></i></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    <div class="mt-3">{{ $dpias->links() }}</div>
</div>
@endsection

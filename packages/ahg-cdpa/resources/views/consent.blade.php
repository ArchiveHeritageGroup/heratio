{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', __('Consent Register'))

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.index') }}">CDPA</a></li>
                    <li class="breadcrumb-item active">{{ __('Consent') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-check-circle me-2"></i>{{ __('Consent Register') }}</h1>
            <p class="text-muted">{{ __('Consent given by data subjects, and its withdrawal') }}</p>
        </div>
    </div>

    <form method="get" class="row g-2 mb-3">
        <div class="col-md-4"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="{{ __('Name, email or purpose') }}" aria-label="{{ __('Search') }}"></div>
        <div class="col-auto">
            <select name="is_active" class="form-select form-select-sm" aria-label="{{ __('Status') }}">
                <option value="">{{ __('All') }}</option>
                <option value="1" @selected(request('is_active') === '1')>{{ __('Active') }}</option>
                <option value="0" @selected(request('is_active') === '0')>{{ __('Inactive') }}</option>
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-sm atom-btn-white">{{ __('Filter') }}</button></div>
    </form>

    <div class="card">
        <div class="card-body p-0">
            @if($consents->isEmpty())
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-check-circle fa-3x mb-3"></i>
                    <p>{{ __('No consent records found.') }}</p>
                </div>
            @else
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>{{ __('Data Subject') }}</th><th>{{ __('Purpose') }}</th><th>{{ __('Processing Activity') }}</th><th>{{ __('Consent Date') }}</th><th>{{ __('Status') }}</th><th>{{ __('Method') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach($consents as $c)
                            @php $withdrawn = !empty($c->withdrawal_date); @endphp
                            <tr class="{{ ($withdrawn || ! $c->is_active) ? 'table-secondary' : '' }}">
                                <td>{{ $c->data_subject_name ?: $c->data_subject_email }}
                                    @if($c->is_children)<span class="badge bg-warning text-dark ms-1" title="{{ __('Children\'s data') }}">CD</span>@endif
                                    @if($c->is_biometric)<span class="badge bg-danger ms-1" title="{{ __('Biometric data') }}">BD</span>@endif
                                </td>
                                <td>{{ $c->purpose ?? '-' }}</td>
                                <td>{{ $c->activity_name ?? '-' }}</td>
                                <td>{{ $c->consent_date ? \Illuminate\Support\Carbon::parse($c->consent_date)->format('j M Y') : '-' }}</td>
                                <td>
                                    @if($withdrawn)
                                        <span class="badge bg-danger" title="{{ $c->withdrawal_reason }}">{{ __('Withdrawn') }} {{ \Illuminate\Support\Carbon::parse($c->withdrawal_date)->format('j M Y') }}</span>
                                    @elseif(! $c->is_active)
                                        <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                                    @else
                                        <span class="badge bg-success">{{ __('Active') }}</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-secondary">{{ ucfirst($c->consent_method ?? '-') }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    <div class="mt-3">{{ $consents->links() }}</div>
</div>
@endsection

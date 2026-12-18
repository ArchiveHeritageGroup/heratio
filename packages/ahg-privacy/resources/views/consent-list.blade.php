{{--
    Consent Records - Heratio

    Copyright (C) 2026 Johan Pieterse
    Plain Sailing Information Systems
    Email: johan@plainsailingisystems.co.za

    This file is part of Heratio.

    Heratio is free software: you can redistribute it and/or modify
    it under the terms of the GNU Affero General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.

    Heratio is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU Affero General Public License for more details.

    You should have received a copy of the GNU Affero General Public License
    along with Heratio. If not, see <https://www.gnu.org/licenses/>.
--}}
@extends('theme::layouts.1col')

@section('title', __('Consent Records'))

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-check-circle me-2"></i>{{ __('Consent Records') }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('ahgprivacy.dashboard') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Dashboard') }}</a>
            <a href="{{ route('ahgprivacy.consent-add') }}" class="btn atom-btn-outline-success"><i class="fas fa-plus me-1"></i>{{ __('Record Consent') }}</a>
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>{{ __('Consent Records') }}</span>
            <span class="badge bg-secondary">{{ method_exists($consents, 'total') ? $consents->total() : count($consents) }} {{ __('records') }}</span>
        </div>
        <div class="card-body p-0">
            @if(count($consents) === 0)
                <div class="text-center text-muted py-5">
                    <i class="fas fa-inbox fa-3x d-block mb-3"></i>
                    <p class="mb-0">{{ __('No consent records found') }}</p>
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Data Subject') }}</th><th>{{ __('Name') }}</th><th>{{ __('Purpose') }}</th>
                            <th>{{ __('Consent') }}</th><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($consents as $record)
                        @php $status = $record->withdrawal_date || $record->withdrawn_date ? 'withdrawn' : ($record->status ?: 'active'); @endphp
                        <tr>
                            <td>{{ $record->data_subject_id ?? '' }}</td>
                            <td>{{ $record->subject_name ?: '-' }}</td>
                            <td>{{ $record->purpose ?? '' }}</td>
                            <td>@if($record->consent_given)<span class="badge bg-success">{{ __('Yes') }}</span>@else<span class="badge bg-danger">{{ __('No') }}</span>@endif</td>
                            <td>{{ $record->consent_date ? \Illuminate\Support\Carbon::parse($record->consent_date)->format('Y-m-d') : '-' }}</td>
                            <td><span class="badge bg-{{ $status === 'active' ? 'success' : ($status === 'withdrawn' ? 'warning' : 'secondary') }}">{{ ucfirst($status) }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('ahgprivacy.consent-view', ['id' => $record->id]) }}" class="btn btn-sm atom-btn-white" title="{{ __('View') }}"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('ahgprivacy.consent-edit', ['id' => $record->id]) }}" class="btn btn-sm atom-btn-white" title="{{ __('Edit') }}"><i class="fas fa-pencil-alt"></i></a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
    @if(method_exists($consents, 'links'))<div class="mt-3">{{ $consents->links() }}</div>@endif
</div>
@endsection

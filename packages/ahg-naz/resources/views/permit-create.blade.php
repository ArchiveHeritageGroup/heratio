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

@section('title', 'Issue Research Permit')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.index') }}">NAZ</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.permits') }}">{{ __('Permits') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('New Permit') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-id-card me-2"></i>{{ __('Issue Research Permit') }}</h1>
        </div>
    </div>

    <form method="post" action="{{ route('ahgnaz.permit-store') }}" class="row g-4">
        @csrf
        @if($errors->any())
            <div class="col-12"><div class="alert alert-danger mb-0"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Researcher') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Select Researcher') }} <span class="text-danger">*</span></label>
                            <select name="researcher_id" class="form-select" required>
                                <option value="">{{ __('Select...') }}</option>
                                @foreach(($researchers ?? []) as $r)
                                    <option value="{{ $r->id }}" @selected((string) old('researcher_id') === (string) $r->id)>{{ $r->first_name }} {{ $r->last_name }} ({{ ucfirst((string) $r->researcher_type) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Research Details') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Research Topic') }} <span class="text-danger">*</span></label>
                            <input type="text" name="research_topic" value="{{ old('research_topic') }}" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Research Purpose') }}</label>
                            <textarea name="research_purpose" class="form-control" rows="3">{{ old('research_purpose') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Permit Type') }}</label>
                            <select name="permit_type" class="form-select">
                                @include('ahg-core::components.dropdown-options', ['options' => $permitTypeOptions, 'selected' => old('permit_type', 'general')])
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Validity Period') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Start Date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" class="form-control" required value="{{ old('start_date', \Carbon\Carbon::now()->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('End Date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" class="form-control" required value="{{ old('end_date', \Carbon\Carbon::now()->addMonths(12)->format('Y-m-d')) }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Fees') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Fee Amount') }}</label>
                            <input type="number" name="fee_amount" class="form-control" step="0.01" min="0" value="{{ old('fee_amount', '0') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Currency') }}</label>
                            <select name="fee_currency" class="form-select">
                                <option value="USD" @selected(old('fee_currency') === 'USD')>{{ __('USD') }}</option>
                                <option value="ZWL" @selected(old('fee_currency') === 'ZWL')>{{ __('ZWL') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="fee_paid" id="fee_paid" value="1" @checked(old('fee_paid'))>
                                <label class="form-check-label" for="fee_paid">{{ __('Fee Paid') }}</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="alert alert-info">
                <h6><i class="fas fa-info-circle"></i> {{ __('Permit Fees') }}</h6>
                <ul class="small mb-0">
                    <li>{{ __('Foreign researchers: :fee', ['fee' => 'US$200']) }}</li>
                    <li>{{ __('Local researchers: Free') }}</li>
                    <li>{{ __('Validity: 12 months') }}</li>
                </ul>
            </div>
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save me-2"></i>{{ __('Issue Permit') }}</button>
                    <a href="{{ route('ahgnaz.permits') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

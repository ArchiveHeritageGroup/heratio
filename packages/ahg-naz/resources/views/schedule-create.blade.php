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

@section('title', 'Create Records Schedule')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.index') }}">NAZ</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.schedules') }}">{{ __('Schedules') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('New Schedule') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-calendar-alt me-2"></i>{{ __('Create Records Schedule') }}</h1>
        </div>
    </div>

    <form method="post" action="{{ route('ahgnaz.schedule-store') }}" class="row g-4">
        @csrf
        @if($errors->any())
            <div class="col-12"><div class="alert alert-danger mb-0"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Agency Information') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">{{ __('Agency Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="agency_name" value="{{ old('agency_name') }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Agency Code') }}</label>
                            <input type="text" name="agency_code" value="{{ old('agency_code') }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Record Series') }} <span class="text-danger">*</span></label>
                            <input type="text" name="record_series" value="{{ old('record_series') }}" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Description') }}</label>
                            <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Retention & Disposal') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Active Retention (years)') }} <span class="text-danger">*</span></label>
                            <input type="number" name="retention_period_active" value="{{ old('retention_period_active') }}" class="form-control" required min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Semi-active (years)') }}</label>
                            <input type="number" name="retention_period_semi" class="form-control" min="0" value="{{ old('retention_period_semi', '0') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Disposal Action') }} <span class="text-danger">*</span></label>
                            <select name="disposal_action" class="form-select" required>
                                @include('ahg-core::components.dropdown-options', ['options' => $disposalActionOptions, 'selected' => old('disposal_action')])
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Legal Authority') }}</label>
                            <textarea name="legal_authority" class="form-control" rows="2" placeholder="{{ __('Legal basis for retention period') }}">{{ old('legal_authority') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Classification & Access') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Classification') }}</label>
                            <select name="classification" class="form-select">
                                @include('ahg-core::components.dropdown-options', ['options' => $classificationOptions, 'selected' => old('classification', 'useful')])
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Access Restriction') }}</label>
                            <select name="access_restriction" class="form-select">
                                @include('ahg-core::components.dropdown-options', ['options' => $accessRestrictionOptions, 'selected' => old('access_restriction', 'open')])
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>{{ __('Create Schedule') }}
                    </button>
                    <a href="{{ route('ahgnaz.schedules') }}" class="btn btn-outline-secondary">
                        {{ __('Cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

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

@section('title', 'Create Records Transfer')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.index') }}">NAZ</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.transfers') }}">{{ __('Transfers') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('New Transfer') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-truck me-2"></i>{{ __('Create Records Transfer') }}</h1>
        </div>
    </div>

    <form method="post" action="{{ route('ahgnaz.transfer-store') }}" class="row g-4">
        @csrf
        @if($errors->any())
            <div class="col-12"><div class="alert alert-danger mb-0"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Transferring Agency') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Agency Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="transferring_agency" value="{{ old('transferring_agency') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Contact Person') }}</label>
                            <input type="text" name="agency_contact" value="{{ old('agency_contact') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Email') }}</label>
                            <input type="email" name="agency_email" value="{{ old('agency_email') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Phone') }}</label>
                            <input type="tel" name="agency_phone" value="{{ old('agency_phone') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Transfer Type') }}</label>
                            <select name="transfer_type" class="form-select">
                                @include('ahg-core::components.dropdown-options', ['options' => $transferTypeOptions, 'selected' => old('transfer_type', 'scheduled')])
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Records Details') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control" rows="4" required placeholder="{{ __('Describe the records being transferred') }}">{{ old('description') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Date Range Start') }}</label>
                            <input type="date" name="date_range_start" value="{{ old('date_range_start') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Date Range End') }}</label>
                            <input type="date" name="date_range_end" value="{{ old('date_range_end') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Linear Metres') }}</label>
                            <input type="number" name="quantity_linear_metres" value="{{ old('quantity_linear_metres') }}" class="form-control" step="0.01" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Number of Boxes') }}</label>
                            <input type="number" name="quantity_boxes" value="{{ old('quantity_boxes') }}" class="form-control" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Number of Items') }}</label>
                            <input type="number" name="quantity_items" value="{{ old('quantity_items') }}" class="form-control" min="0">
                        </div>
                    </div>
                </div>
            </div>

            @if(!empty($schedules) && (is_countable($schedules) && count($schedules) > 0))
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Retention Schedule') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Linked Schedule') }}</label>
                            <select name="schedule_id" class="form-select">
                                <option value="">{{ __('None') }}</option>
                                @foreach($schedules as $s)
                                    <option value="{{ $s->id }}" @selected((string) old('schedule_id') === (string) $s->id)>{{ $s->agency_name ?? '' }} - {{ $s->record_series ?? '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Restrictions') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="contains_restricted" id="contains_restricted" value="1" @checked(old('contains_restricted'))>
                                <label class="form-check-label" for="contains_restricted">
                                    {{ __('Contains restricted records') }}
                                </label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Restriction Details') }}</label>
                            <textarea name="restriction_details" class="form-control" rows="2">{{ old('restriction_details') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Proposed Transfer Date') }}</label>
                            <input type="date" name="proposed_date" value="{{ old('proposed_date') }}" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>{{ __('Create Transfer') }}
                    </button>
                    <a href="{{ route('ahgnaz.transfers') }}" class="btn btn-outline-secondary">
                        {{ __('Cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

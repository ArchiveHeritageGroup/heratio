{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', 'Records Transfer')

@section('content')
@php
    $statusColors = ['proposed' => 'secondary', 'scheduled' => 'info', 'in_transit' => 'warning', 'received' => 'primary', 'accessioned' => 'success', 'rejected' => 'danger', 'cancelled' => 'dark'];
    $label = fn (string $group, ?string $code) => $code === null || $code === '' ? '-' : ($labels[$group][$code] ?? ucfirst(str_replace('_', ' ', $code)));
    $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('j M Y') : '-';
@endphp

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.index') }}">NAZ</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgnaz.transfers') }}">{{ __('Transfers') }}</a></li>
                    <li class="breadcrumb-item active">{{ $transfer->transfer_number }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-truck me-2"></i>{{ __('Transfer :number', ['number' => $transfer->transfer_number]) }}</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('ahgnaz.transfers') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Transfer Details') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Transfer Number') }}</dt>
                        <dd class="col-sm-8"><strong>{{ $transfer->transfer_number }}</strong></dd>

                        <dt class="col-sm-4">{{ __('Transferring Agency') }}</dt>
                        <dd class="col-sm-8">{{ $transfer->transferring_agency }}</dd>

                        <dt class="col-sm-4">{{ __('Contact') }}</dt>
                        <dd class="col-sm-8">{{ $transfer->agency_contact ?: '-' }}</dd>

                        <dt class="col-sm-4">{{ __('Email') }}</dt>
                        <dd class="col-sm-8">{{ $transfer->agency_email ?: '-' }}</dd>

                        <dt class="col-sm-4">{{ __('Phone') }}</dt>
                        <dd class="col-sm-8">{{ $transfer->agency_phone ?: '-' }}</dd>

                        <dt class="col-sm-4">{{ __('Transfer Type') }}</dt>
                        <dd class="col-sm-8">{{ $label('transfer_type', $transfer->transfer_type ?: 'scheduled') }}</dd>

                        <dt class="col-sm-4">{{ __('Records Schedule') }}</dt>
                        <dd class="col-sm-8">
                            @if ($schedule)
                                <a href="{{ route('ahgnaz.schedule-view', $schedule->id) }}">{{ $schedule->schedule_number }}</a>
                                - {{ $schedule->record_series }}
                            @else
                                -
                            @endif
                        </dd>

                        <dt class="col-sm-4">{{ __('Description') }}</dt>
                        <dd class="col-sm-8">{!! nl2br(e($transfer->description ?: '-')) !!}</dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Quantity') }}</h5></div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4">
                            <h4>{{ $transfer->quantity_linear_metres ?? '-' }}</h4>
                            <small class="text-muted">{{ __('Linear Metres') }}</small>
                        </div>
                        <div class="col-md-4">
                            <h4>{{ $transfer->quantity_boxes ?? '-' }}</h4>
                            <small class="text-muted">{{ __('Boxes') }}</small>
                        </div>
                        <div class="col-md-4">
                            <h4>{{ $transfer->quantity_items ?? '-' }}</h4>
                            <small class="text-muted">{{ __('Items') }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Series Items') }}</h5></div>
                <div class="card-body p-0">
                    @if ($items->isEmpty())
                        <p class="p-3 mb-0 text-muted">{{ __('No series items listed for this transfer.') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Series Title') }}</th>
                                        <th>{{ __('Description') }}</th>
                                        <th>{{ __('Date Range') }}</th>
                                        <th>{{ __('Quantity') }}</th>
                                        <th>{{ __('Format') }}</th>
                                        <th>{{ __('Condition') }}</th>
                                        <th>{{ __('Access') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $item)
                                        <tr>
                                            <td>{{ $item->series_title }}</td>
                                            <td>{{ $item->description ?: '-' }}</td>
                                            <td>{{ $item->date_range ?: '-' }}</td>
                                            <td>{{ $item->quantity ?? '-' }}</td>
                                            <td>{{ $item->format ?: '-' }}</td>
                                            <td>{{ $item->condition_notes ?: '-' }}</td>
                                            <td>
                                                {{ $item->access_restriction ? $label('access_restriction', $item->access_restriction) : __('Open') }}
                                                @if ($item->restriction_end_date)
                                                    <br><small class="text-muted">{{ __('until :date', ['date' => $date($item->restriction_end_date)]) }}</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            @if ($transfer->contains_restricted)
                <div class="card mb-4 border-warning">
                    <div class="card-header"><h5 class="mb-0">{{ __('Restricted Material') }}</h5></div>
                    <div class="card-body">{!! nl2br(e($transfer->restriction_details ?: __('This transfer contains restricted records.'))) !!}</div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Status') }}</h5></div>
                <div class="card-body text-center">
                    <span class="badge bg-{{ $statusColors[$transfer->status] ?? 'secondary' }} fs-5 px-4 py-2">
                        {{ $label('transfer_status', $transfer->status) }}
                    </span>
                    @if ($transfer->status === 'rejected' && $transfer->rejection_reason)
                        <p class="mt-3 mb-0 text-start"><strong>{{ __('Reason:') }}</strong> {{ $transfer->rejection_reason }}</p>
                    @endif

                    <form method="post" action="{{ route('ahgnaz.transfer-status', $transfer->id) }}" class="border-top mt-3 pt-3 text-start" id="transfer-status-form">
                        @csrf
                        @if ($errors->any())
                            <div class="alert alert-danger py-2">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
                        @endif
                        <div class="mb-2">
                            <label for="status" class="form-label">{{ __('Change status') }}</label>
                            <select name="status" id="status" class="form-select" required>
                                @foreach ($statusOptions as $code => $text)
                                    <option value="{{ $code }}" @selected(old('status', $transfer->status) === (string) $code)>{{ $text }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div data-show-for="accessioned">
                            <div class="mb-2">
                                <label for="accession_number" class="form-label">{{ __('Accession Number') }} *</label>
                                <input type="text" name="accession_number" id="accession_number" class="form-control" maxlength="100" value="{{ old('accession_number', $transfer->accession_number) }}">
                            </div>
                            <div class="mb-2">
                                <label for="location_assigned" class="form-label">{{ __('Location') }}</label>
                                <input type="text" name="location_assigned" id="location_assigned" class="form-control" maxlength="255" value="{{ old('location_assigned', $transfer->location_assigned) }}">
                            </div>
                        </div>
                        <div class="mb-2" data-show-for="rejected">
                            <label for="rejection_reason" class="form-label">{{ __('Reason') }}</label>
                            <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="2">{{ old('rejection_reason', $transfer->rejection_reason) }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-1"></i>{{ __('Update Status') }}</button>
                        <div class="form-text">{{ __('Received and Accessioned record today as the date received and you as the receiver, unless already set.') }}</div>
                    </form>
                    <script nonce="{{ $cspNonce ?? '' }}">
                        (function () {
                            var form = document.getElementById('transfer-status-form');
                            var select = form.querySelector('select[name=status]');
                            function sync() {
                                form.querySelectorAll('[data-show-for]').forEach(function (el) {
                                    el.hidden = el.getAttribute('data-show-for') !== select.value;
                                });
                            }
                            select.addEventListener('change', sync);
                            sync();
                        })();
                    </script>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Dates') }}</h5></div>
                <div class="card-body">
                    <p><strong>{{ __('Date Range:') }}</strong> {{ $transfer->date_range_start ?? '?' }} {{ __('to') }} {{ $transfer->date_range_end ?? '?' }}</p>
                    <p><strong>{{ __('Proposed:') }}</strong> {{ $date($transfer->proposed_date) }}</p>
                    <p class="mb-0"><strong>{{ __('Received:') }}</strong> {{ $date($transfer->actual_date) }}</p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Accession') }}</h5></div>
                <div class="card-body">
                    <p><strong>{{ __('Accession Number:') }}</strong> {{ $transfer->accession_number ?: '-' }}</p>
                    <p class="mb-0"><strong>{{ __('Location Assigned:') }}</strong> {{ $transfer->location_assigned ?: '-' }}</p>
                </div>
            </div>

            @if ($transfer->notes)
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">{{ __('Notes') }}</h5></div>
                    <div class="card-body">{!! nl2br(e($transfer->notes)) !!}</div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

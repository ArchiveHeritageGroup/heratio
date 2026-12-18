{{--
    Privacy Notifications - Heratio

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

@section('title', __('Notifications'))

@section('content')
@php $typeIcons = ['submitted' => 'paper-plane text-primary', 'approved' => 'check-circle text-success', 'rejected' => 'times-circle text-danger', 'comment' => 'comment text-info', 'reminder' => 'clock text-warning']; @endphp
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center">
            <a href="{{ route('ahgprivacy.dashboard') }}" class="btn atom-btn-white btn-sm me-3" title="{{ __('Dashboard') }}"><i class="fas fa-arrow-left"></i></a>
            <h1 class="h2 mb-0"><i class="fas fa-bell me-2"></i>{{ __('Notifications') }}
                @if(count($notifications) > 0)<span class="badge bg-danger">{{ count($notifications) }}</span>@endif
            </h1>
        </div>
        @if(count($notifications) > 0)
        <form method="post" action="{{ route('ahgprivacy.notifications-read-all') }}">
            @csrf
            <button type="submit" class="btn atom-btn-white"><i class="fas fa-check-double me-1"></i>{{ __('Mark All Read') }}</button>
        </form>
        @endif
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    @if(count($notifications) === 0)
    <div class="card"><div class="card-body text-center py-5">
        <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
        <h5 class="text-muted">{{ __('No unread notifications') }}</h5>
        <p class="text-muted">{{ __('You are all caught up!') }}</p>
    </div></div>
    @else
    <div class="card">
        <ul class="list-group list-group-flush">
            @foreach($notifications as $notification)
            <li class="list-group-item list-group-item-action">
                <form method="post" action="{{ route('ahgprivacy.notification-read', ['id' => $notification->id]) }}">
                    @csrf
                    <button type="submit" class="btn btn-link text-decoration-none text-dark d-block w-100 text-start p-0">
                        <div class="d-flex">
                            <div class="me-3"><i class="fas fa-{{ $typeIcons[$notification->notification_type] ?? 'bell text-secondary' }} fa-lg"></i></div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <strong>{{ $notification->subject }}</strong>
                                    <small class="text-muted">{{ $notification->created_at }}</small>
                                </div>
                                @if($notification->message)<p class="mb-0 text-muted small">{{ $notification->message }}</p>@endif
                            </div>
                        </div>
                    </button>
                </form>
            </li>
            @endforeach
        </ul>
    </div>
    @endif
</div>
@endsection

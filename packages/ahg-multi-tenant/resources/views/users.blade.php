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

@section('title', __('Tenant Users'))

@section('content')
@php
  $label = fn ($u) => ($u->name ?? '') ?: (($u->username ?? '') ?: '#'.($u->user_id ?? $u->id));
@endphp
<div class="container-fluid py-4">
  <nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('tenant.index') }}">{{ __('Tenant Administration') }}</a></li>
      <li class="breadcrumb-item"><a href="{{ route('tenant.edit', $tenant->id) }}">{{ $tenant->name }}</a></li>
      <li class="breadcrumb-item active">{{ __('Users') }}</li>
    </ol>
  </nav>

  <h1 class="mb-4"><i class="fas fa-users me-2"></i>{{ __('Users: :name', ['name' => $tenant->name]) }}</h1>

  <div class="row">
    @foreach([true, false] as $isSuper)
      @php $group = $users->filter(fn ($u) => (bool) ($u->is_super_user ?? 0) === $isSuper); @endphp
      <div class="col-md-4 mb-4">
        <div class="card h-100">
          <div class="card-header {{ $isSuper ? 'bg-warning text-dark' : 'bg-info text-white' }}">
            <h5 class="mb-0"><i class="fas {{ $isSuper ? 'fa-star' : 'fa-user' }} me-2"></i>{{ $isSuper ? __('Super Users') : __('Assigned Users') }}</h5>
          </div>
          <div class="card-body p-0">
            @if($group->isNotEmpty())
              <ul class="list-group list-group-flush">
                @foreach($group as $user)
                  <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                      <strong>{{ $label($user) }}</strong><br>
                      <small class="text-muted">{{ $user->email ?? '' }}</small>
                    </div>
                    <form action="{{ route('tenant.users.remove', $tenant->id) }}" method="post" class="d-inline"
                          onsubmit="return confirm(@js(__('Remove this user from the tenant?')));">
                      @csrf
                      <input type="hidden" name="user_id" value="{{ $user->user_id }}">
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Remove') }}" aria-label="{{ __('Remove :name', ['name' => $label($user)]) }}">
                        <i class="fas fa-times" aria-hidden="true"></i>
                      </button>
                    </form>
                  </li>
                @endforeach
              </ul>
            @else
              <p class="text-center text-muted py-4 mb-0">{{ $isSuper ? __('No super users assigned.') : __('No users assigned') }}</p>
            @endif
          </div>
        </div>
      </div>
    @endforeach

    <div class="col-md-4 mb-4">
      <div class="card h-100">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>{{ __('Add User') }}</h5>
        </div>
        <div class="card-body">
          @if($availableUsers->isNotEmpty())
            <form action="{{ route('tenant.users.assign', $tenant->id) }}" method="post">
              @csrf
              <div class="mb-3">
                <label class="form-label" for="tenant-user-id">{{ __('Select User') }}</label>
                <select name="user_id" id="tenant-user-id" class="form-select" required>
                  <option value="">{{ __('-- Select User --') }}</option>
                  @foreach($availableUsers as $user)
                    <option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>{{ $label($user) }} ({{ $user->email }})</option>
                  @endforeach
                </select>
              </div>
              <div class="form-check mb-3">
                <input type="checkbox" name="is_super_user" id="tenant-is-super" value="1" class="form-check-input" @checked(old('is_super_user'))>
                <label class="form-check-label" for="tenant-is-super">{{ __('Super user for this tenant') }}</label>
              </div>
              <button type="submit" class="btn btn-primary w-100"><i class="fas fa-plus me-1"></i> {{ __('Add User') }}</button>
            </form>
          @else
            <p class="text-center text-muted py-3 mb-0">{{ __('All available users are already assigned.') }}</p>
          @endif
        </div>
      </div>
    </div>
  </div>

  <a href="{{ route('tenant.index') }}" class="btn btn-secondary">
    <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Tenant Administration') }}
  </a>
</div>
@endsection

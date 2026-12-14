{{-- User Clearance Detail - Migrated from AtoM: ahgSecurityClearancePlugin/modules/securityClearance/templates/userClearanceSuccess.php --}}
@extends('theme::layouts.1col')

@section('title', 'User Clearance: ' . e($targetUser->username ?? ''))

@section('content')

<h1><i class="fas fa-user-shield"></i> {{ __('User Clearance: :user', ['user' => $targetUser->username ?? '']) }}</h1>

<div class="mb-3">
  <a href="{{ route('acl.security-index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="fas fa-arrow-left"></i> {{ __('Back to Clearances') }}
  </a>
</div>

<div class="row">
  <div class="col-md-8">
    {{-- Current Clearance --}}
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="mb-0">{{ __('Current Clearance') }}</h5>
      </div>
      <div class="card-body">
        @if($clearance ?? null)
        <div class="row">
          <div class="col-md-6">
            <p>
              <strong>{{ __('Level:') }}</strong><br>
              <span class="badge fs-5" style="background-color: {{ $clearance->color ?? '#666' }}">
                {{ $clearance->name ?? '' }}
              </span>
            </p>
            <p>
              <strong>{{ __('Granted:') }}</strong><br>
              {{ $clearance->granted_date ?? '' }}
            </p>
            <p>
              <strong>{{ __('Expires:') }}</strong><br>
              @if($clearance->expiry_date ?? null)
                @php
                $daysLeft = (strtotime($clearance->expiry_date) - time()) / 86400;
                $class = $daysLeft <= 7 ? 'text-danger' : ($daysLeft <= 30 ? 'text-warning' : 'text-success');
                @endphp
                <span class="{{ $class }}">{{ $clearance->expiry_date }}</span>
                {{ __('(:count days)', ['count' => round($daysLeft)]) }}
              @else
                <span class="text-muted">{{ __('No expiry') }}</span>
              @endif
            </p>
          </div>
          <div class="col-md-6">
            <p>
              <strong>{{ __('Vetting Reference:') }}</strong><br>
              {{ $clearance->vetting_reference ?? '-' }}
            </p>
            <p>
              <strong>{{ __('Vetting Authority:') }}</strong><br>
              {{ $clearance->vetting_authority ?? '-' }}
            </p>
            <p>
              {{-- #1478: user_security_clearance records no two_factor_verified
                   and no two_factor_verified_at, so the affirmative branch could
                   never run and every clearance showed a "No" badge - asserting
                   that two-factor was NOT verified, when the truth is that it is
                   not tracked at all. Absent and negative are different states.
                   The badge now says so; restore the yes/no the moment the
                   columns exist. --}}
              <strong>{{ __('2FA Verified:') }}</strong><br>
              <span class="badge bg-secondary" title="{{ __('This installation does not record two-factor verification against a clearance.') }}">
                {{ __('Not recorded') }}
              </span>
            </p>
          </div>
        </div>

        @if(($clearance->renewal_status ?? '') === 'pending')
        <div class="alert alert-warning">
          <strong>{{ __('Renewal Requested') }}</strong>
          <form action="{{ route('acl.set-clearance') }}" method="post" class="mt-2">
            @csrf
            <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
            <input type="hidden" name="action_type" value="approve_renewal">
            <div class="row">
              <div class="col-md-4">
                <input type="date" name="expiry_date" class="form-control"
                       value="{{ date('Y-m-d', strtotime('+1 year')) }}">
              </div>
              <div class="col-md-4">
                <button type="submit" class="btn btn-success">{{ __('Approve Renewal') }}</button>
              </div>
            </div>
          </form>
        </div>
        @endif

        @else
        <p class="text-muted">{{ __('No active clearance.') }}</p>
        @endif
      </div>
    </div>

    {{-- Grant/Update Clearance --}}
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="mb-0">{{ ($clearance ?? null) ? 'Update Clearance' : 'Grant Clearance' }}</h5>
      </div>
      <div class="card-body">
        <form action="{{ route('acl.set-clearance') }}" method="post">
          @csrf
          <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
          <input type="hidden" name="action_type" value="grant">

          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">{{ __('Clearance Level *') }}</label>
                <select name="classification_id" class="form-select" required>
                  @foreach($classifications ?? [] as $level)
                  <option value="{{ $level->id }}"
                          {{ ($clearance && ($clearance->classification_id ?? null) == $level->id) ? 'selected' : '' }}>
                    {{ $level->name }}
                  </option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">{{ __('Expiry Date') }}</label>
                <input type="date" name="expiry_date" class="form-control"
                       {{-- #1478: the column is expires_at, not expiry_date - the
                            form POSTS expiry_date and the controller maps it - so a
                            saved expiry never came back and the field looked blank
                            on every revisit. Trimmed to Y-m-d because it is stored
                            as a datetime and <input type="date"> rejects the time. --}}
                       value="{{ !empty($clearance->expires_at) ? substr((string) $clearance->expires_at, 0, 10) : '' }}">
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">{{ __('Vetting Reference') }}</label>
                <input type="text" name="vetting_reference" class="form-control"
                       value="{{ $clearance->vetting_reference ?? '' }}">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">{{ __('Vetting Date') }}</label>
                <input type="date" name="vetting_date" class="form-control"
                       value="{{ $clearance->vetting_date ?? '' }}">
              </div>
            </div>
            <div class="col-md-4">
              <div class="mb-3">
                <label class="form-label">{{ __('Vetting Authority') }}</label>
                <input type="text" name="vetting_authority" class="form-control"
                       value="{{ $clearance->vetting_authority ?? '' }}">
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">{{ __('Notes') }}</label>
            <textarea name="notes" class="form-control" rows="2">{{ $clearance->notes ?? '' }}</textarea>
          </div>

          <button type="submit" class="btn btn-primary">{{ __('Save Clearance') }}</button>

          @if($clearance ?? null)
          <button type="submit" form="clearance-revoke-form" class="btn btn-danger">
              {{ __('Revoke Clearance') }}
            </button>
          @endif
        </form>
{{-- Kept outside the form above: nested, its fields went out with Save. --}}
@if($clearance ?? null)
<form id="clearance-revoke-form" class="d-none" action="{{ route('acl.set-clearance') }}" method="post"
                onsubmit="return confirm('Are you sure you want to revoke this clearance?');">
            @csrf
            <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
            <input type="hidden" name="action_type" value="revoke"></form>
@endif

      </div>
    </div>

    {{-- Compartment Access --}}
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="mb-0">{{ __('Compartment Access') }}</h5>
      </div>
      <div class="card-body">
        @if(empty($compartments))
        <p class="text-muted">{{ __('No compartment access granted.') }}</p>
        @else
        <table class="table table-sm">
          <thead>
            <tr>
              <th>{{ __('Compartment') }}</th>
              <th>{{ __('Granted') }}</th>
              <th>{{ __('Expires') }}</th>
              <th>{{ __('Actions') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($compartments as $comp)
            <tr>
              <td>
                <strong>{{ $comp->code ?? '' }}</strong> -
                {{ $comp->name ?? '' }}
              </td>
              <td>{{ $comp->granted_date ?? '' }}</td>
              <td>{{ $comp->expiry_date ?? '-' }}</td>
              <td>
                <form action="{{ route('acl.set-clearance') }}" method="post" style="display:inline;"
                      onsubmit="return confirm('Revoke compartment access?');">
                  @csrf
                  <input type="hidden" name="action_type" value="revoke_compartment">
                  <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
                  <input type="hidden" name="compartment_id" value="{{ $comp->compartment_id ?? $comp->id ?? '' }}">
                  <button type="submit" class="btn btn-sm btn-outline-danger">
                    {{ __('Revoke') }}
                  </button>
                </form>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
        @endif

        <hr>
        <h6>{{ __('Grant Compartment Access') }}</h6>
        <form action="{{ route('acl.set-clearance') }}" method="post" class="row">
          @csrf
          <input type="hidden" name="action_type" value="grant_compartment">
          <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
          <div class="col-md-6">
            <select name="compartment_id" class="form-select">
              @foreach($allCompartments ?? [] as $comp)
              <option value="{{ $comp->id }}">{{ $comp->code . ' - ' . $comp->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <input type="date" name="expiry_date" class="form-control" placeholder="{{ __('Expiry (optional)') }}">
          </div>
          <div class="col-md-3">
            <button type="submit" class="btn btn-primary">{{ __('Grant') }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    {{-- User Info --}}
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="mb-0">{{ __('User Information') }}</h5>
      </div>
      <div class="card-body">
        <p><strong>{{ __('Username:') }}</strong><br>{{ $targetUser->username ?? '' }}</p>
        <p><strong>{{ __('Email:') }}</strong><br>{{ $targetUser->email ?? '' }}</p>
        <a href="{{ route('acl.user-security', ['id' => $targetUser->id]) }}" class="btn btn-sm btn-outline-info">
          <i class="fas fa-history"></i> {{ __('View Audit Log') }}
        </a>
      </div>
    </div>

    {{-- Clearance History --}}
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">{{ __('Clearance History') }}</h5>
      </div>
      <div class="card-body" style="max-height: 400px; overflow-y: auto;">
        @if(empty($history))
        <p class="text-muted">{{ __('No history.') }}</p>
        @else
        <ul class="list-unstyled">
          @foreach($history as $h)
          <li class="mb-2 pb-2 border-bottom">
            <strong>{{ ucfirst($h->action ?? '') }}</strong>
            <br>
            <small class="text-muted">{{ date('Y-m-d H:i', strtotime($h->created_at ?? '')) }}</small>
            <br>
            @if($h->previous_name ?? null)
              {{ $h->previous_name }} &rarr;
            @endif
            {{ $h->new_name ?? __('None') }}
            <br>
            <small>by {{ $h->changed_by_name ?? '' }}</small>
            @if($h->reason ?? null)
            <br><small class="text-muted">{{ $h->reason }}</small>
            @endif
          </li>
          @endforeach
        </ul>
        @endif
      </div>
    </div>
  </div>
</div>

@endsection

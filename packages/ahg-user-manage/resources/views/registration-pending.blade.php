@extends('theme::layouts.1col')
@section('title', 'Pending Registrations')
@section('body-class', 'browse')
@section('content')
  <div class="multiline-header d-flex align-items-center mb-3"><i class="fas fa-3x fa-clock me-3" aria-hidden="true"></i><div class="d-flex flex-column"><h1 class="mb-0">{{ __('Pending Registrations') }}</h1></div></div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <p class="text-muted">{{ __('People who used the self-registration form. Their accounts stay inactive until you approve them here. Self-registration is switched on or off under Settings > Security.') }}</p>

  <form method="GET" class="row g-2 mb-3">
    <div class="col-auto">
      <label for="statusFilter" class="visually-hidden">{{ __('Status') }}</label>
      <select name="status" id="statusFilter" class="form-select form-select-sm">
        @foreach($statuses as $code => $label)
          <option value="{{ $code }}" @selected($statusFilter === $code)>{{ __($label) }}</option>
        @endforeach
        <option value="all" @selected($statusFilter === 'all')>{{ __('All') }}</option>
      </select>
    </div>
    <div class="col-auto"><button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Filter') }}</button></div>
  </form>

  @if(count($rows))
    <div class="table-responsive"><table class="table table-bordered table-hover mb-0">
      <thead><tr><th>{{ __('Username') }}</th><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Registered') }}</th><th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th></tr></thead>
      <tbody>
      @foreach($rows as $row)
        <tr>
          <td>{{ $row->username ?? __('(account removed)') }}</td>
          <td>{{ $row->name }}</td>
          <td>{{ $row->email }}</td>
          <td>{{ $row->created_at }}</td>
          <td>
            {{ __($statuses[$row->status] ?? ucfirst((string) $row->status)) }}
            @if($row->reviewed_at)<div class="small text-muted">{{ $row->reviewed_at }}</div>@endif
            @if($row->admin_notes)<div class="small text-muted">{{ $row->admin_notes }}</div>@endif
          </td>
          <td>
            @if($row->status === 'pending' && $row->username)
              <form method="POST" action="{{ route('user.registration.approve') }}" class="mb-2">
                @csrf
                <input type="hidden" name="request_id" value="{{ $row->id }}">
                <label class="form-label small mb-1" for="group{{ $row->id }}">{{ __('Add to group (optional)') }}</label>
                <select name="group_id" id="group{{ $row->id }}" class="form-select form-select-sm mb-1">
                  <option value="">{{ __('No extra group') }}</option>
                  @foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
                </select>
                <input type="text" name="admin_notes" class="form-control form-control-sm mb-1" maxlength="5000" placeholder="{{ __('Note (optional)') }}" aria-label="{{ __('Note') }}">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check me-1"></i>{{ __('Approve') }}</button>
              </form>
              <form method="POST" action="{{ route('user.registration.reject') }}">
                @csrf
                <input type="hidden" name="request_id" value="{{ $row->id }}">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-times me-1"></i>{{ __('Reject') }}</button>
              </form>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  @else<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No registrations match this filter.') }}</div>@endif
@endsection

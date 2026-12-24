{{-- Artwork placement requests - approver settings (#1459, admin only) --}}
@extends('theme::layouts.1col')

@section('title', 'Artwork request approvers')

@section('content')
<div class="container-fluid py-4">

  @include('ahg-artwork-request::_flash')

  <h1 class="h3 mb-3"><i class="fas fa-user-check me-2"></i>{{ __('Artwork request approvers') }}</h1>
  <p class="text-muted">{{ __('Who is notified when a request comes in, and who may decide it. Leave the department blank for the general queue - those people see every request.') }}</p>

  @if(!empty($formErrors))
    <div class="alert alert-danger"><ul class="mb-0">@foreach($formErrors as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif

  <div class="card mb-4">
    <div class="card-header">{{ __('Add an approver') }}</div>
    <div class="card-body">
      <form method="post" action="{{ route('artwork-request.approvers') }}" class="row g-3 align-items-end">
        @csrf
        <input type="hidden" name="form_action" value="add">
        <div class="col-md-4"><label class="form-label" for="user_ref">{{ __('User') }}</label>
          <input type="text" class="form-control" id="user_ref" name="user_ref" list="userList" placeholder="{{ __('username or email') }}" required>
          <datalist id="userList">
            @foreach($candidates as $u)<option value="{{ $u->username }}">{{ $u->email }}</option>@endforeach
          </datalist></div>
        <div class="col-md-4"><label class="form-label" for="department">{{ __('Department (optional)') }}</label>
          <input type="text" class="form-control" id="department" name="department" list="deptList" placeholder="{{ __('general queue if blank') }}">
          <datalist id="deptList">@foreach($departments as $d)<option value="{{ $d }}">@endforeach</datalist></div>
        <div class="col-md-2 form-check mb-2 ms-2">
          <input type="checkbox" class="form-check-input" id="email_notifications" name="email_notifications" value="1" checked>
          <label class="form-check-label" for="email_notifications">{{ __('Email them') }}</label></div>
        <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary">{{ __('Add') }}</button></div>
      </form>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead class="table-light"><tr><th>{{ __('User') }}</th><th>{{ __('Department') }}</th><th>{{ __('Email') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
      <tbody>
        @forelse($approvers as $a)
          <tr class="{{ $a->active ? '' : 'text-muted' }}">
            <td>{{ $a->username }}<span class="small text-muted d-block">{{ $a->email }}</span></td>
            <td>{{ $a->department ?: 'General queue' }}</td>
            <td>
              <form method="post" action="{{ route('artwork-request.approvers') }}" class="d-inline">
                @csrf
                <input type="hidden" name="form_action" value="notifications">
                <input type="hidden" name="approver_id" value="{{ $a->id }}">
                <input type="hidden" name="on" value="{{ $a->email_notifications ? 0 : 1 }}">
                <button type="submit" class="btn btn-sm btn-{{ $a->email_notifications ? 'success' : 'outline-secondary' }}">
                  {{ $a->email_notifications ? 'On' : 'Off' }}</button>
              </form>
            </td>
            <td><span class="badge bg-{{ $a->active ? 'success' : 'secondary' }}">{{ $a->active ? 'active' : 'disabled' }}</span></td>
            <td class="text-end">
              <form method="post" action="{{ route('artwork-request.approvers') }}" class="d-inline">
                @csrf
                <input type="hidden" name="form_action" value="{{ $a->active ? 'deactivate' : 'activate' }}">
                <input type="hidden" name="approver_id" value="{{ $a->id }}">
                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $a->active ? 'Disable' : 'Enable' }}</button>
              </form>
              <form method="post" action="{{ route('artwork-request.approvers') }}" class="d-inline"
                    onsubmit="return confirm('Remove this approver entirely?');">
                @csrf
                <input type="hidden" name="form_action" value="remove">
                <input type="hidden" name="approver_id" value="{{ $a->id }}">
                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Remove') }}</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-muted">{{ __('No approvers yet. Add one above, or the general queue is empty and nobody is notified.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @php
    $exConds = \AhgArtworkRequest\Services\ArtworkRequestService::conditionOptions();
    $exRequired = \AhgArtworkRequest\Services\ExhibitRequestService::requiredConditions();
    $exAlways = \AhgArtworkRequest\Services\ExhibitRequestService::ALWAYS_REQUIRED;
    $S = \AhgCore\Services\AhgSettingsService::class;
  @endphp
  <div class="card mt-4">
    <div class="card-header">{{ __('Request to Exhibit and handover settings') }}</div>
    <div class="card-body">
      <form method="post" action="{{ route('artwork-request.exhibit-settings') }}">
        @csrf
        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="ex-enabled" name="enabled" value="1" @checked($S::getBool('artwork_exhibit_enabled'))>
          <label class="form-check-label" for="ex-enabled">{{ __('Show the Request to Exhibit button on published museum and gallery records') }}</label></div>
        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="ex-agreement" name="require_loan_agreement" value="1" @checked($S::getBool('artwork_exhibit_require_loan_agreement'))>
          <label class="form-check-label" for="ex-agreement">{{ __('A formal loan needs its signed loan agreement uploaded before the handover can be signed') }}</label></div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="ex-internal" name="handover_required_internal" value="1" @checked($S::getBool('artwork_handover_required_internal'))>
          <label class="form-check-label" for="ex-internal">{{ __('Internal placements also need a signed handover document (items leaving the institution always do)') }}</label></div>
        <fieldset class="mb-3"><legend class="h6">{{ __('Conditions the requester must answer') }}</legend>
          @foreach($exConds as $code => $label)
            <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" id="ex-cond-{{ $code }}" name="required_conditions[]" value="{{ $code }}" @checked(in_array($code, $exRequired, true)) @disabled(in_array($code, $exAlways, true))>
              <label class="form-check-label" for="ex-cond-{{ $code }}">{{ __($label) }}@if(in_array($code, $exAlways, true)) ({{ __('always') }})@endif</label></div>
          @endforeach
        </fieldset>
        <div class="mb-3"><label class="form-label" for="ex-privacy">{{ __('Privacy notice on the form (blank = standard wording)') }}</label>
          <textarea class="form-control" id="ex-privacy" name="privacy_notice" rows="2">{{ $S::get('artwork_exhibit_privacy_notice') }}</textarea></div>
        <div class="mb-3"><label class="form-label" for="ex-wording">{{ __('Wording above the signatures on the handover document (blank = standard wording)') }}</label>
          <textarea class="form-control" id="ex-wording" name="handover_wording" rows="2">{{ $S::get('artwork_handover_wording') }}</textarea>
          <div class="form-text">{{ __('For another language, add a setting with the language code after the key, for example artwork_handover_wording_af.') }}</div></div>
        <button type="submit" class="btn btn-primary">{{ __('Save settings') }}</button>
      </form>
    </div>
  </div>
</div>
@endsection

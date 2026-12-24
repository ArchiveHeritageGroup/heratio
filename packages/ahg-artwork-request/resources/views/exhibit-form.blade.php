{{-- heratio#1800: Request to Exhibit - public form, no account needed. Shows the item's title and identifier only. --}}
@extends('theme::layouts.1col')

@section('title', __('Request to Exhibit').' - '.$item['title'])

@section('content')
<div class="container py-4" style="max-width:860px">
  @include('ahg-artwork-request::_flash')

  <h1 class="h3 mb-1"><i class="fas fa-landmark me-2" aria-hidden="true"></i>{{ __('Request to Exhibit') }}</h1>
  <p class="text-muted">{{ __('Ask to show this item at your place. Staff review every request and reply by e-mail.') }}</p>

  @if($errors->any())
    <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif

  <form method="POST" action="{{ route('artwork-exhibit.submit', $item['slug']) }}" novalidate>
    @csrf
    <div class="card mb-3">
      <div class="card-header">{{ __('Item') }}</div>
      <div class="card-body">
        <strong>{{ $item['title'] }}</strong>@if($item['identifier'])<span class="text-muted ms-2">{{ $item['identifier'] }}</span>@endif
      </div>
    </div>

    {{-- Honeypot: hidden from people, filled in by bots. --}}
    <div style="position:absolute;left:-10000px" aria-hidden="true">
      <label for="website">{{ __('Website') }}</label>
      <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
    </div>

    <fieldset class="card mb-3">
      <legend class="card-header h6 mb-0 w-100">{{ __('You') }}</legend>
      <div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label" for="requester_name">{{ __('Name') }} <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="requester_name" name="requester_name" value="{{ old('requester_name') }}" required autocomplete="name"></div>
        <div class="col-md-6"><label class="form-label" for="organisation">{{ __('Organisation') }}</label>
          <input type="text" class="form-control" id="organisation" name="organisation" value="{{ old('organisation') }}" autocomplete="organization"></div>
        <div class="col-md-6"><label class="form-label" for="requester_email">{{ __('E-mail') }} <span class="text-danger">*</span></label>
          <input type="email" class="form-control" id="requester_email" name="requester_email" value="{{ old('requester_email') }}" required autocomplete="email"></div>
        <div class="col-md-6"><label class="form-label" for="requester_phone">{{ __('Telephone') }}</label>
          <input type="tel" class="form-control" id="requester_phone" name="requester_phone" value="{{ old('requester_phone') }}" autocomplete="tel"></div>
      </div>
    </fieldset>

    <fieldset class="card mb-3">
      <legend class="card-header h6 mb-0 w-100">{{ __('The place') }}</legend>
      <div class="card-body row g-3">
        <div class="col-12"><label class="form-label" for="placement_address">{{ __('Address') }} <span class="text-danger">*</span></label>
          <textarea class="form-control" id="placement_address" name="placement_address" rows="2" required>{{ old('placement_address') }}</textarea></div>
        <div class="col-md-4"><label class="form-label" for="placement_building">{{ __('Building') }}</label>
          <input type="text" class="form-control" id="placement_building" name="placement_building" value="{{ old('placement_building') }}"></div>
        <div class="col-md-4"><label class="form-label" for="placement_floor">{{ __('Floor') }}</label>
          <input type="text" class="form-control" id="placement_floor" name="placement_floor" value="{{ old('placement_floor') }}"></div>
        <div class="col-md-4"><label class="form-label" for="placement_room">{{ __('Room') }}</label>
          <input type="text" class="form-control" id="placement_room" name="placement_room" value="{{ old('placement_room') }}"></div>
        <div class="col-12"><label class="form-label" for="placement_responsible">{{ __('Person responsible for the item there') }} <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="placement_responsible" name="placement_responsible" value="{{ old('placement_responsible') }}" required></div>
      </div>
    </fieldset>

    <fieldset class="card mb-3">
      <legend class="card-header h6 mb-0 w-100">{{ __('When and why') }}</legend>
      <div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label" for="requested_from">{{ __('From') }} <span class="text-danger">*</span></label>
          <input type="date" class="form-control" id="requested_from" name="requested_from" value="{{ old('requested_from') }}" required></div>
        <div class="col-md-4"><label class="form-label" for="requested_to">{{ __('To') }} <span class="text-danger">*</span></label>
          <input type="date" class="form-control" id="requested_to" name="requested_to" value="{{ old('requested_to') }}" required></div>
        <div class="col-md-4"><label class="form-label" for="purpose">{{ __('Purpose') }} <span class="text-danger">*</span></label>
          <select class="form-select" id="purpose" name="purpose" required>
            <option value="">{{ __('Choose...') }}</option>
            @foreach($purposes as $code => $label)<option value="{{ $code }}" @selected(old('purpose') === (string) $code)>{{ __($label) }}</option>@endforeach
          </select></div>
        <div class="col-12"><label class="form-label" for="reason">{{ __('Reason') }} <span class="text-danger">*</span></label>
          <textarea class="form-control" id="reason" name="reason" rows="3" required>{{ old('reason') }}</textarea></div>
      </div>
    </fieldset>

    <fieldset class="card mb-3">
      <legend class="card-header h6 mb-0 w-100">{{ __('Conditions at the place') }}</legend>
      <div class="card-body row g-3">
        @foreach($conditions as $code => $label)
          @php $isRequired = in_array($code, $required, true); @endphp
          <div class="col-md-6"><label class="form-label" for="cond-{{ $code }}">{{ __($label) }} @if($isRequired)<span class="text-danger">*</span>@endif</label>
            <textarea class="form-control" id="cond-{{ $code }}" name="conditions[{{ $code }}]" rows="2" @if($isRequired) required @endif>{{ old('conditions.'.$code) }}</textarea></div>
        @endforeach
      </div>
    </fieldset>

    <div class="card mb-3">
      <div class="card-header">{{ __('Privacy') }}</div>
      <div class="card-body">
        <p class="small">{{ $privacyNotice }}</p>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="consent" name="consent" value="1" @checked(old('consent')) required>
          <label class="form-check-label" for="consent">{{ __('I agree that my details are used to handle this request.') }} <span class="text-danger">*</span></label>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1" aria-hidden="true"></i>{{ __('Send request') }}</button>
  </form>
</div>
@endsection

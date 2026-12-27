{{-- heratio#1858 - kiosk calibration and attract-loop fields (create and edit). --}}
@php $__k = $kiosk; $__o = fn ($f) => old($f, $__k->{$f} ?? ''); @endphp
<div class="row g-3">
  <div class="col-md-6">
    <label class="form-label" for="k-name">{{ __('Name') }} <span class="text-danger" aria-hidden="true">*</span></label>
    <input type="text" class="form-control @error('name') is-invalid @enderror" id="k-name" name="name" maxlength="191" value="{{ $__o('name') }}" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6">
    <label class="form-label" for="k-slug">{{ __('Web address name') }}</label>
    <input type="text" class="form-control @error('slug') is-invalid @enderror" id="k-slug" name="slug" maxlength="191" pattern="[a-z0-9][a-z0-9-]*" value="{{ $__o('slug') }}" aria-describedby="k-slug-help">
    <div id="k-slug-help" class="form-text">{{ __('Lower-case letters, numbers and hyphens. Left empty, it is made from the name.') }}</div>
    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3">
    <label class="form-label" for="k-w">{{ __('Screen width (cm)') }}</label>
    <input type="number" class="form-control @error('screen_width_cm') is-invalid @enderror" id="k-w" name="screen_width_cm" min="10" max="1000" step="0.1" value="{{ $__o('screen_width_cm') }}" required>
    @error('screen_width_cm')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3">
    <label class="form-label" for="k-h">{{ __('Screen height (cm)') }}</label>
    <input type="number" class="form-control @error('screen_height_cm') is-invalid @enderror" id="k-h" name="screen_height_cm" min="10" max="1000" step="0.1" value="{{ $__o('screen_height_cm') }}" required>
    @error('screen_height_cm')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3">
    <label class="form-label" for="k-d">{{ __('Viewing distance (cm)') }}</label>
    <input type="number" class="form-control @error('viewing_distance_cm') is-invalid @enderror" id="k-d" name="viewing_distance_cm" min="20" max="500" step="1" value="{{ $__o('viewing_distance_cm') }}" required>
    @error('viewing_distance_cm')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3">
    <label class="form-label" for="k-fov">{{ __('Webcam field of view (degrees)') }}</label>
    <input type="number" class="form-control @error('camera_fov_deg') is-invalid @enderror" id="k-fov" name="camera_fov_deg" min="30" max="120" step="1" value="{{ $__o('camera_fov_deg') }}" required>
    @error('camera_fov_deg')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4">
    <label class="form-label" for="k-attract">{{ __('When nobody is in front of it') }}</label>
    <select class="form-select @error('attract_mode') is-invalid @enderror" id="k-attract" name="attract_mode" required>
      @foreach($attractModes as $__c => $__l)<option value="{{ $__c }}" @selected($__o('attract_mode') === $__c)>{{ $__l }}</option>@endforeach
    </select>
    @error('attract_mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4">
    <label class="form-label" for="k-sec">{{ __('Seconds per object in the attract loop') }}</label>
    <input type="number" class="form-control @error('item_seconds') is-invalid @enderror" id="k-sec" name="item_seconds" min="5" max="600" step="1" value="{{ $__o('item_seconds') }}" required>
    @error('item_seconds')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4">
    <label class="form-label" for="k-pt">{{ __('Stop tracking after nobody is seen for (seconds)') }}</label>
    <input type="number" class="form-control @error('presence_timeout_s') is-invalid @enderror" id="k-pt" name="presence_timeout_s" min="3" max="120" step="1" value="{{ $__o('presence_timeout_s') }}" required>
    @error('presence_timeout_s')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-12">
    <div class="form-check">
      <input type="hidden" name="is_active" value="0">
      <input class="form-check-input" type="checkbox" id="k-active" name="is_active" value="1" @checked((string) $__o('is_active') === '1')>
      <label class="form-check-label" for="k-active">{{ __('Active (the kiosk page can be opened)') }}</label>
    </div>
  </div>
</div>

{{--
  heratio#1856 / #1858 / #1860 - presentation settings on the 3D settings page.
  Three small forms, one per feature, each posting to
  admin.3d-models.presentation-settings with its group. Values are stored in
  viewer_3d_settings; choices come from the Dropdown Manager.
--}}
@php
  $__ps = app(\Ahg3dModel\Services\PresentationSettings::class);
  $__v = $__ps->all();
  $__val = fn ($k) => old($k, $__v[$k] ?? '');
  $__modes = $__ps->options('model_3d_presentation_mode');
  $__scrolls = $__ps->options('model_3d_scroll_behaviour');
@endphp
<h2 class="h4 mt-5 mb-3"><i class="fas fa-magic me-2" aria-hidden="true"></i>{{ __('3D presentation') }}</h2>

@if($errors->any())
  <div class="alert alert-danger" role="alert">
    <ul class="mb-0">@foreach($errors->all() as $__e)<li>{{ $__e }}</li>@endforeach</ul>
  </div>
@endif

<div class="row">
  <div class="col-lg-4">
    <form method="POST" action="{{ route('admin.3d-models.presentation-settings') }}" class="card mb-4" id="presentation-float">
      @csrf
      <input type="hidden" name="group" value="float">
      <div class="card-header fw-semibold" style="background:var(--ahg-primary);color:#fff;">{{ __('Floating and scroll-in') }}</div>
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label" for="presentation_default_mode">{{ __('Default presentation') }}</label>
          <select class="form-select" id="presentation_default_mode" name="presentation_default_mode" required>
            @foreach($__modes as $__c => $__l)<option value="{{ $__c }}" @selected($__val('presentation_default_mode') === $__c)>{{ $__l }}</option>@endforeach
          </select>
          <div class="form-text">{{ __('Each model can override this on its edit page.') }}</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="float_height_px">{{ __('Float height (pixels)') }}</label>
          <input type="number" class="form-control" id="float_height_px" name="float_height_px" min="0" max="120" step="1" value="{{ $__val('float_height_px') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="float_period_s">{{ __('Seconds for one rise and fall') }}</label>
          <input type="number" class="form-control" id="float_period_s" name="float_period_s" min="2" max="30" step="0.5" value="{{ $__val('float_period_s') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="float_rotation_dps">{{ __('Turning speed (degrees per second, 0 for none)') }}</label>
          <input type="number" class="form-control" id="float_rotation_dps" name="float_rotation_dps" min="0" max="90" step="1" value="{{ $__val('float_rotation_dps') }}" required>
        </div>
        <div class="form-check mb-2">
          <input type="hidden" name="float_shadow" value="0">
          <input class="form-check-input" type="checkbox" id="float_shadow" name="float_shadow" value="1" @checked($__val('float_shadow') === '1')>
          <label class="form-check-label" for="float_shadow">{{ __('Show a contact shadow on the floor') }}</label>
        </div>
        <div class="mb-3">
          <label class="form-label" for="float_shadow_strength">{{ __('Shadow strength (0 to 1)') }}</label>
          <input type="number" class="form-control" id="float_shadow_strength" name="float_shadow_strength" min="0" max="1" step="0.05" value="{{ $__val('float_shadow_strength') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="scroll_behaviour">{{ __('Scroll-in movement') }}</label>
          <select class="form-select" id="scroll_behaviour" name="scroll_behaviour" required>
            @foreach($__scrolls as $__c => $__l)<option value="{{ $__c }}" @selected($__val('scroll_behaviour') === $__c)>{{ $__l }}</option>@endforeach
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="scroll_start_scale">{{ __('Scroll-in starting size (0.2 to 1)') }}</label>
          <input type="number" class="form-control" id="scroll_start_scale" name="scroll_start_scale" min="0.2" max="1" step="0.05" value="{{ $__val('scroll_start_scale') }}" required>
        </div>
        <div class="form-check">
          <input type="hidden" name="ar_qr_enabled" value="0">
          <input class="form-check-input" type="checkbox" id="ar_qr_enabled" name="ar_qr_enabled" value="1" @checked($__val('ar_qr_enabled') === '1')>
          <label class="form-check-label" for="ar_qr_enabled">{{ __('Offer "View in your room" on desktop with a QR code') }}</label>
        </div>
        <p class="form-text mb-0">{{ __('Visitors who ask their device for reduced motion always see a still model.') }}</p>
      </div>
      <div class="card-footer text-end"><button type="submit" class="btn atom-btn-white"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ __('Save') }}</button></div>
    </form>
  </div>

  <div class="col-lg-4">
    <form method="POST" action="{{ route('admin.3d-models.presentation-settings') }}" class="card mb-4" id="presentation-kiosk">
      @csrf
      <input type="hidden" name="group" value="kiosk">
      <div class="card-header fw-semibold" style="background:var(--ahg-primary);color:#fff;">{{ __('Window mode (head tracking)') }}</div>
      <div class="card-body">
        <div class="form-check mb-3">
          <input type="hidden" name="kiosk_window_enabled" value="0">
          <input class="form-check-input" type="checkbox" id="kiosk_window_enabled" name="kiosk_window_enabled" value="1" @checked($__val('kiosk_window_enabled') === '1')>
          <label class="form-check-label" for="kiosk_window_enabled">{{ __('Offer Window mode on record pages') }}</label>
        </div>
        <p class="small text-muted">{{ __('Default calibration for Window mode. Each kiosk has its own.') }}</p>
        <div class="mb-3">
          <label class="form-label" for="kiosk_screen_width_cm">{{ __('Screen width (cm)') }}</label>
          <input type="number" class="form-control" id="kiosk_screen_width_cm" name="kiosk_screen_width_cm" min="10" max="1000" step="0.5" value="{{ $__val('kiosk_screen_width_cm') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="kiosk_screen_height_cm">{{ __('Screen height (cm)') }}</label>
          <input type="number" class="form-control" id="kiosk_screen_height_cm" name="kiosk_screen_height_cm" min="10" max="1000" step="0.5" value="{{ $__val('kiosk_screen_height_cm') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="kiosk_distance_cm">{{ __('Viewing distance (cm)') }}</label>
          <input type="number" class="form-control" id="kiosk_distance_cm" name="kiosk_distance_cm" min="20" max="500" step="1" value="{{ $__val('kiosk_distance_cm') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="kiosk_camera_fov_deg">{{ __('Webcam field of view (degrees)') }}</label>
          <input type="number" class="form-control" id="kiosk_camera_fov_deg" name="kiosk_camera_fov_deg" min="30" max="120" step="1" value="{{ $__val('kiosk_camera_fov_deg') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="kiosk_presence_timeout_s">{{ __('Stop tracking after nobody is seen for (seconds)') }}</label>
          <input type="number" class="form-control" id="kiosk_presence_timeout_s" name="kiosk_presence_timeout_s" min="3" max="120" step="1" value="{{ $__val('kiosk_presence_timeout_s') }}" required>
        </div>
        <a href="{{ route('admin.3d-models.kiosks') }}" class="small"><i class="fas fa-desktop me-1" aria-hidden="true"></i>{{ __('Set up kiosks and playlists') }}</a>
      </div>
      <div class="card-footer text-end"><button type="submit" class="btn atom-btn-white"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ __('Save') }}</button></div>
    </form>
  </div>

  <div class="col-lg-4">
    <form method="POST" action="{{ route('admin.3d-models.presentation-settings') }}" class="card mb-4" id="presentation-xr">
      @csrf
      <input type="hidden" name="group" value="xr">
      <div class="card-header fw-semibold" style="background:var(--ahg-primary);color:#fff;">{{ __('Headset view (WebXR)') }}</div>
      <div class="card-body">
        <div class="form-check mb-3">
          <input type="hidden" name="xr_enabled" value="0">
          <input class="form-check-input" type="checkbox" id="xr_enabled" name="xr_enabled" value="1" @checked($__val('xr_enabled') === '1')>
          <label class="form-check-label" for="xr_enabled">{{ __('Offer "View in headset" to browsers that support it') }}</label>
        </div>
        <div class="mb-3">
          <label class="form-label" for="xr_enlarge_factor">{{ __('Enlarge factor') }}</label>
          <input type="number" class="form-control" id="xr_enlarge_factor" name="xr_enlarge_factor" min="1.5" max="20" step="0.5" value="{{ $__val('xr_enlarge_factor') }}" required>
          <div class="form-text">{{ __('How much bigger than life-size the Enlarge toggle makes an object.') }}</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="xr_lod_vertex_threshold">{{ __('Use a lighter copy above this many vertices') }}</label>
          <input type="number" class="form-control" id="xr_lod_vertex_threshold" name="xr_lod_vertex_threshold" min="10000" max="50000000" step="1000" value="{{ $__val('xr_lod_vertex_threshold') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="xr_lod_ratio">{{ __('Lighter copy keeps this share of the detail (0.02 to 0.9)') }}</label>
          <input type="number" class="form-control" id="xr_lod_ratio" name="xr_lod_ratio" min="0.02" max="0.9" step="0.01" value="{{ $__val('xr_lod_ratio') }}" required>
          <div class="form-text">{{ __('Lighter copies are made with: php artisan ahg:3d-xr-lod --all') }}</div>
        </div>
      </div>
      <div class="card-footer text-end"><button type="submit" class="btn atom-btn-white"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ __('Save') }}</button></div>
    </form>
  </div>
</div>

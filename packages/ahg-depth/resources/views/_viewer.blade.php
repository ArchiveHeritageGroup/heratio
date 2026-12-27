{{-- Depth view: 2.5D parallax from an image and its depth map (heratio#1857).
     $image, $depth, $title, $strength. The original image stays as the fallback. --}}
@php $vid = 'depth-view-'.substr(md5($depth), 0, 8); @endphp
<figure class="ahg-depth-view mb-2" id="{{ $vid }}" data-image="{{ $image }}" data-depth="{{ $depth }}" data-strength="{{ (int) $strength }}">
  <div class="ahg-depth-stage position-relative bg-light border rounded overflow-hidden">
    <img class="ahg-depth-fallback img-fluid d-block mx-auto" src="{{ $image }}" alt="{{ $title }}">
  </div>
  <figcaption class="small text-muted mt-1">
    <span class="badge bg-secondary me-1">{{ __('Computed effect') }}</span>{{ __('A visual effect computed from the image and a depth map. It is not part of the original.') }}
  </figcaption>
  <div class="ahg-depth-controls d-flex flex-wrap gap-2 mt-2" hidden>
    <button type="button" class="btn btn-sm atom-btn-white" data-depth-action="tilt" hidden><i class="fas fa-mobile-alt me-1" aria-hidden="true"></i>{{ __('Move with tilt') }}</button>
    <button type="button" class="btn btn-sm atom-btn-white" data-depth-action="motion" aria-pressed="false"><i class="fas fa-play me-1" aria-hidden="true"></i><span>{{ __('Allow motion') }}</span></button>
    <button type="button" class="btn btn-sm atom-btn-white" data-depth-action="reset"><i class="fas fa-crosshairs me-1" aria-hidden="true"></i>{{ __('Centre') }}</button>
  </div>
  <p class="ahg-depth-status small text-muted mt-1 mb-0" role="status" aria-live="polite"
     data-msg-reduced="{{ __('Motion is off because your device asks for reduced motion. Use Allow motion to move the picture.') }}"
     data-msg-nowebgl="{{ __('This browser cannot draw the Depth view, so the original image is shown.') }}"
     data-msg-keys="{{ __('Move the mouse over the picture, tilt your phone, or focus it and use the arrow keys.') }}"
     data-msg-tiltdenied="{{ __('Tilt was not allowed. Use the mouse, touch or the arrow keys.') }}"
     data-label="{{ __('Depth view of :title. Computed visual effect; arrow keys move the view.', ['title' => $title ?: __('this image')]) }}"
     data-msg-stop="{{ __('Stop motion') }}" data-msg-allow="{{ __('Allow motion') }}"></p>
</figure>
<script src="{{ asset('vendor/ahg-depth/depth-parallax.js') }}" nonce="{{ csp_nonce() }}" defer></script>

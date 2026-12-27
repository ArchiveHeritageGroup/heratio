{{--
  heratio#1856 / #1858 / #1860 - 3D presentation controls for the record page.

  Rendered once per page from ahg-3d-model::_metadata-panel (which every record
  show page already includes), so the locked digital-object viewer is not edited:
  the script finds the viewer on the page and enhances it in place.
    - floating or scroll-in presentation (#1856), with a Pause motion button
    - View in your room on desktop: QR code to the phone AR page (#1856)
    - Window mode, the head-tracked kiosk view (#1858)
    - View in headset, shown only when the browser reports WebXR (#1860)
  Include with ['objectId' => <information object id>].
--}}
@php
  $__pIo = (int) ($objectId ?? 0);
  $__pT = null;
  if ($__pIo) {
      try {
          $__pRes = app(\Ahg3dModel\Services\ViewerTargetResolver::class);
          $__pDo = $__pRes->masterForObject($__pIo);
          $__pT = $__pDo ? $__pRes->forDigitalObject((int) $__pDo->id) : null;
      } catch (\Throwable $e) {
          $__pT = null;
      }
  }
@endphp
@if($__pT)
  @php
    $__pS = app(\Ahg3dModel\Services\PresentationSettings::class);
    $__pMode = $__pT['kind'] === 'mesh' ? $__pS->modeFor($__pT['model']) : 'standard';
    $__pQr = $__pT['kind'] === 'mesh' && $__pT['arEnabled'] && $__pS->bool('ar_qr_enabled')
        ? \AhgCore\Services\QrCodeService::dataUri(route('ahg.3d.ar', $__pT['id']), 220) : null;
    $__pXr = $__pS->bool('xr_enabled');
    $__pWin = $__pS->bool('kiosk_window_enabled');
    $__pCfg = $__pS->motion($__pMode) + ['alt' => $__pT['alt']];
  @endphp
  <link rel="stylesheet" href="{{ asset('vendor/ahg-3d-model/css/heratio-3d-presentation.css') }}">
  <div class="ahg-3d-presentation-bar" data-ahg-3d-presentation data-stage="record" hidden
       data-mode="{{ $__pMode }}" data-config="{{ json_encode($__pCfg) }}"
       role="group" aria-label="{{ __('3D presentation') }}">
    @if($__pMode === 'float')
      <button type="button" class="btn btn-sm atom-btn-white" data-ahg-3d-pause aria-pressed="false" hidden
              data-pause="{{ __('Pause motion') }}" data-play="{{ __('Play motion') }}">
        <i class="fas fa-pause me-1" aria-hidden="true"></i><span data-label>{{ __('Pause motion') }}</span>
      </button>
    @endif
    @if($__pQr)
      <button type="button" class="btn btn-sm atom-btn-white" data-ahg-3d-qr hidden aria-haspopup="dialog">
        <i class="fas fa-qrcode me-1" aria-hidden="true"></i>{{ __('View in your room') }}
      </button>
      <dialog class="ahg-3d-qr-dialog" aria-labelledby="ahg-3d-qr-title-{{ $__pT['id'] }}">
        <h2 class="h5" id="ahg-3d-qr-title-{{ $__pT['id'] }}">{{ __('View in your room') }}</h2>
        <p class="small mb-0">{{ __('Scan this code with your phone camera. The model opens on your phone, ready to place in your room with augmented reality.') }}</p>
        <img src="{{ $__pQr }}" alt="{{ __('QR code that opens this 3D model in augmented reality on a phone') }}" width="220" height="220">
        <p class="small text-muted text-break">{{ route('ahg.3d.ar', $__pT['id']) }}</p>
        <button type="button" class="btn btn-sm atom-btn-white" data-close>{{ __('Close') }}</button>
      </dialog>
    @endif
    @if($__pWin)
      <a class="btn btn-sm atom-btn-white" href="{{ route('ahg.3d.window', $__pT['id']) }}" data-ahg-3d-window>
        <i class="fas fa-desktop me-1" aria-hidden="true"></i>{{ __('Window mode') }}
      </a>
    @endif
    @if($__pXr)
      <a class="btn btn-sm atom-btn-white" href="{{ route('ahg.3d.xr', $__pT['id']) }}" data-ahg-3d-xr hidden>
        <i class="fas fa-vr-cardboard me-1" aria-hidden="true"></i>{{ __('View in headset') }}
      </a>
    @endif
    @auth
      @if($__pT['kind'] === 'mesh')
        <details class="w-100 small text-center">
          <summary>{{ __('Embed this model in a story or article') }}</summary>
          <label class="form-label mt-2" for="ahg-3d-embed-{{ $__pT['id'] }}">{{ __('Copy this code into the page (scroll-in presentation):') }}</label>
          <textarea id="ahg-3d-embed-{{ $__pT['id'] }}" class="form-control form-control-sm" rows="2" readonly>&lt;iframe src="{{ route('ahg.3d.embed', $__pT['id']) }}?mode=scroll_in" title="{{ $__pT['title'] }}" style="width:100%;height:480px;border:0" loading="lazy" allow="xr-spatial-tracking"&gt;&lt;/iframe&gt;</textarea>
        </details>
      @endif
    @endauth
  </div>
  <script src="{{ asset('vendor/ahg-3d-model/js/heratio-3d-presentation.js') }}" defer></script>
@endif

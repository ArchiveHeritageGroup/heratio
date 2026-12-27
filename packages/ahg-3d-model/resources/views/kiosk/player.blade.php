{{--
  heratio#1858 - 3D kiosk window mode. Full-screen page for a gallery screen, or
  Window mode for one record. The view follows the visitor's head so the object
  appears to sit in front of the glass. Head tracking runs only after the visitor
  turns it on, only in this browser (on-device face detection), and stops when
  they leave. No camera picture is shown, kept or sent - the page's own
  Content-Security-Policy below also stops any script from sending data anywhere
  but this site.
--}}
<!DOCTYPE html>
<html lang="{{ ahg_html_lang() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="Content-Security-Policy" content="connect-src 'self' blob: data:">
  <title>{{ $title }} - {{ __('Window mode') }}</title>
  <style>
    html, body { margin: 0; height: 100%; overflow: hidden; background: #05070a; color: #f2ede6; font: 16px/1.4 system-ui, Arial, sans-serif; }
    #k-stage { position: absolute; inset: 0; }
    #k-stage canvas { display: block; width: 100%; height: 100%; touch-action: none; }
    .k-bar { position: absolute; left: 0; right: 0; display: flex; gap: .5rem; align-items: center; padding: .6rem .9rem; z-index: 5; }
    .k-top { top: 0; background: linear-gradient(rgba(0,0,0,.65), rgba(0,0,0,0)); }
    .k-bottom { bottom: 0; justify-content: center; background: linear-gradient(rgba(0,0,0,0), rgba(0,0,0,.65)); flex-wrap: wrap; }
    .k-title { font-weight: 600; margin-right: auto; }
    .k-btn { background: rgba(16,55,62,.9); color: #f2ede6; border: 1px solid #e1b34f; border-radius: .4rem; padding: .45rem .9rem; font: inherit; cursor: pointer; text-decoration: none; }
    .k-btn:focus-visible { outline: 3px solid #e1b34f; outline-offset: 2px; }
    #k-consent { position: absolute; inset: auto 0 15% 0; margin: 0 auto; max-width: 34rem; z-index: 6; background: rgba(16,55,62,.95);
      border: 1px solid #e1b34f; border-radius: .6rem; padding: 1.1rem 1.3rem; text-align: center; }
    #k-consent h1 { font-size: 1.25rem; margin: 0 0 .5rem; color: #e1b34f; }
    #k-consent p { margin: .4rem 0 .9rem; }
    #k-privacy { position: absolute; top: 3.2rem; left: 50%; transform: translateX(-50%); z-index: 6; background: rgba(101,51,50,.95);
      border-radius: .4rem; padding: .45rem .8rem; display: flex; gap: .7rem; align-items: center; max-width: 92%; }
    #k-status { position: absolute; bottom: 4rem; left: 0; right: 0; text-align: center; z-index: 5; min-height: 1.4em; }
    [hidden] { display: none !important; }
  </style>
</head>
<body>
  <main id="kiosk" data-config="{{ json_encode([
      'calibration' => $calibration,
      'items' => $items,
      'mediapipe' => [
          'bundle' => asset('vendor/mediapipe-tasks-vision/0.10.21/vision_bundle.js'),
          'loader' => asset('vendor/mediapipe-tasks-vision/0.10.21/wasm/vision_wasm_internal.js'),
          'binary' => asset('vendor/mediapipe-tasks-vision/0.10.21/wasm/vision_wasm_internal.wasm'),
          'model' => asset('vendor/mediapipe-tasks-vision/0.10.21/models/blaze_face_short_range.tflite.bin'),
      ],
      'draco' => asset('vendor/three/0.169.0/draco').'/',
      'strings' => [
          'noCamera' => __('No camera is available here. Move the mouse or drag with a finger to look around the object.'),
          'refused' => __('The camera was not allowed. Move the mouse or drag with a finger to look around the object.'),
          'trackerFailed' => __('Head tracking could not start in this browser. Move the mouse or drag with a finger instead.'),
          'left' => __('Head tracking stopped because nobody was in front of the screen.'),
          'loadFailed' => __('This object could not be loaded.'),
          'empty' => __('There are no objects to show on this kiosk.'),
      ],
  ], JSON_UNESCAPED_SLASHES) }}">
    <div id="k-stage" role="img" aria-label="{{ __('3D object in window mode') }}"></div>

    <div class="k-bar k-top">
      <span class="k-title" id="k-title">{{ $title }}</span>
      @if($backUrl)<a class="k-btn" href="{{ $backUrl }}">{{ __('Back to the record') }}</a>@endif
      <button type="button" class="k-btn" id="k-full">{{ __('Full screen') }}</button>
    </div>

    <section id="k-consent" aria-labelledby="k-consent-title">
      <h1 id="k-consent-title">{{ __('See the object come out of the screen') }}</h1>
      <p>{{ __('Turn on head tracking and the view follows your head, as if the screen were a window. The camera picture is used only on this screen to find your eyes: nothing is recorded, stored or sent.') }}</p>
      <button type="button" class="k-btn" id="k-start">{{ __('Turn on head tracking') }}</button>
      <button type="button" class="k-btn" id="k-manual">{{ __('Use touch or mouse instead') }}</button>
    </section>

    <div id="k-privacy" role="status" hidden>
      <span>{{ __('Head tracking is on. The camera picture stays on this screen: nothing is recorded, stored or sent.') }}</span>
      <button type="button" class="k-btn" id="k-stop">{{ __('Stop') }}</button>
    </div>

    <div id="k-status" role="status" aria-live="polite"></div>

    <div class="k-bar k-bottom">
      <button type="button" class="k-btn" id="k-prev" @if(count($items) < 2) hidden @endif>{{ __('Previous object') }}</button>
      <span id="k-item-title" aria-live="polite"></span>
      <button type="button" class="k-btn" id="k-next" @if(count($items) < 2) hidden @endif>{{ __('Next object') }}</button>
    </div>
  </main>

  {{-- Never shown: the camera picture only feeds the face detector in this page. --}}
  <video id="k-video" playsinline muted hidden></video>

  <script type="importmap">
  {
    "imports": {
      "three": "{{ asset('vendor/three/0.169.0/three.module.min.js') }}",
      "three/addons/": "{{ asset('vendor/three/0.169.0/addons').'/' }}",
      "@mkkellogg/gaussian-splats-3d": "{{ asset('vendor/gaussian-splats-3d/0.4.7/gaussian-splats-3d.module.js') }}"
    }
  }
  </script>
  <script type="module" src="{{ asset('vendor/ahg-3d-model/js/heratio-3d-kiosk.js') }}"></script>
</body>
</html>

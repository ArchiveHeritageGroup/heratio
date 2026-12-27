{{--
  heratio#1860 - immersive headset mode (WebXR). Shows a 3D model or Gaussian
  splat life-size in front of a visitor wearing a headset (immersive-vr, and
  immersive-ar where the browser offers it). The enter buttons appear only when
  the browser reports WebXR support; anywhere else the page is a normal preview.
--}}
@php
  $__d = $t['dimensions'];
  $__fmt = fn ($m) => $m === null ? '?' : rtrim(rtrim(number_format($m * 100, 1, '.', ''), '0'), '.');
@endphp
<!DOCTYPE html>
<html lang="{{ ahg_html_lang() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $t['title'] }} - {{ __('View in headset') }}</title>
  <style>
    html, body { margin: 0; height: 100%; overflow: hidden; background: #10373E; color: #f2ede6; font: 16px/1.4 system-ui, Arial, sans-serif; }
    #xr-stage { position: absolute; inset: 0; }
    #xr-stage canvas { display: block; width: 100%; height: 100%; touch-action: none; }
    #xr-panel { position: absolute; top: 0; left: 0; right: 0; z-index: 5; padding: .8rem 1rem; background: linear-gradient(rgba(0,0,0,.6), rgba(0,0,0,0)); }
    #xr-panel h1 { font-size: 1.2rem; margin: 0 0 .25rem; color: #e1b34f; }
    #xr-panel p { margin: .2rem 0; }
    .xr-controls { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-top: .5rem; }
    .xr-btn { background: #10373E; color: #f2ede6; border: 1px solid #e1b34f; border-radius: .4rem; padding: .5rem 1rem; font: inherit; cursor: pointer; text-decoration: none; }
    .xr-btn:focus-visible, .xr-controls input:focus-visible { outline: 3px solid #e1b34f; outline-offset: 2px; }
    #xr-help { position: absolute; bottom: 0; left: 0; right: 0; padding: .6rem 1rem; font-size: .9rem; background: linear-gradient(rgba(0,0,0,0), rgba(0,0,0,.6)); }
    [hidden] { display: none !important; }
  </style>
</head>
<body>
  <div id="xr-stage" role="img" aria-label="{{ $t['alt'] }}"></div>
  <section id="xr-panel" data-config="{{ json_encode($config) }}">
    <h1>{{ $t['title'] }}</h1>
    @if($__d)
      <p>{{ __('Shown life-size from its recorded dimensions: :w x :h x :d cm (width x height x depth).', ['w' => $__fmt($__d['w']), 'h' => $__fmt($__d['h']), 'd' => $__fmt($__d['d'])]) }}
        <span class="small">({{ $__d['source'] === 'model' ? __('from the 3D model record') : __('from the object\'s measurements') }})</span></p>
    @else
      <p>{{ __('No real-world dimensions are recorded for this object, so it is shown at the scale stored in the model file.') }}</p>
    @endif
    @if($config['lod'])
      <p class="small">{{ __('A lighter copy of this model is used in the headset so it stays smooth.') }}</p>
    @endif
    <div class="xr-controls">
      <button type="button" class="xr-btn" id="xr-enter-vr" hidden>{{ __('Enter headset view') }}</button>
      <button type="button" class="xr-btn" id="xr-enter-ar" hidden>{{ __('Enter mixed reality') }}</button>
      <label><input type="checkbox" id="xr-enlarge"> {{ __('Enlarge (:times times life-size)', ['times' => rtrim(rtrim(number_format($config['enlarge'], 1, '.', ''), '0'), '.')]) }}</label>
      @if(count($t['hotspots']))<label><input type="checkbox" id="xr-labels" checked> {{ __('Show annotations') }}</label>@endif
      @if($t['slug'])<a class="xr-btn" href="{{ url('/'.$t['slug']) }}">{{ __('Back to the record') }}</a>@endif
    </div>
    <p id="xr-unsupported" hidden>{{ __('This browser cannot open a headset view. Open this page in the browser of a WebXR headset, such as Meta Quest or Apple Vision Pro.') }}</p>
    <p id="xr-status" role="status" aria-live="polite"></p>
  </section>
  <p id="xr-help">{{ __('In the headset: walk around the object. Hold the trigger (or pinch) to grab and turn it; grab with both hands to resize; press the grip button to switch between life-size and enlarged; push the thumbstick to spin it; press A or X to show or hide annotations.') }}</p>

  <script type="importmap">
  {
    "imports": {
      "three": "{{ asset('vendor/three/0.169.0/three.module.min.js') }}",
      "three/addons/": "{{ asset('vendor/three/0.169.0/addons').'/' }}",
      "@mkkellogg/gaussian-splats-3d": "{{ asset('vendor/gaussian-splats-3d/0.4.7/gaussian-splats-3d.module.js') }}"
    }
  }
  </script>
  <script type="module" src="{{ asset('vendor/ahg-3d-model/js/heratio-3d-xr.js') }}"></script>
</body>
</html>

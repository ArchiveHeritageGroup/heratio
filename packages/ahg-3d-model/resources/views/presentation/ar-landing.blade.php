{{-- heratio#1856 - the page the desktop "View in your room" QR code opens on a phone.
     It tries to open augmented reality at once; browsers that insist on a tap get
     one large button. Scene Viewer (Android), Quick Look (iPhone/iPad, only when a
     USDZ exists) or WebXR - whichever the phone has, chosen by model-viewer. --}}
<!DOCTYPE html>
<html lang="{{ ahg_html_lang() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $t['title'] }} - {{ __('View in your room') }}</title>
  <script type="module" src="{{ asset('vendor/model-viewer/3.3.0/model-viewer.min.js') }}"></script>
  <style>
    html, body { margin: 0; height: 100%; font: 16px/1.4 system-ui, Arial, sans-serif; background: #f4f4f4; color: #222; }
    header { padding: .75rem 1rem; }
    header h1 { font-size: 1.1rem; margin: 0; }
    model-viewer { width: 100%; height: 65vh; background: #fff; }
    .ar-open { display: block; width: calc(100% - 2rem); margin: 1rem; padding: 1rem; font-size: 1.1rem; font-weight: 600;
      border: 0; border-radius: .5rem; background: var(--ahg-primary, #10373E); color: #fff; cursor: pointer; }
    .ar-open:focus-visible { outline: 3px solid #E1B34F; outline-offset: 2px; }
    #ar-note { margin: 0 1rem 1rem; }
  </style>
</head>
<body>
  <header><h1>{{ $t['title'] }}</h1></header>
  <model-viewer id="ar-model" src="{{ $t['url'] }}" alt="{{ $t['alt'] }}" camera-controls touch-action="pan-y"
    ar ar-modes="{{ $t['arModes'] }}" ar-scale="{{ $t['arScale'] }}" ar-placement="{{ $t['arPlacement'] }}"
    @if($t['usdz']) ios-src="{{ $t['usdz'] }}" @endif shadow-intensity="1">
    <button slot="ar-button" class="ar-open" type="button">{{ __('Open in your room') }}</button>
  </model-viewer>
  <p id="ar-note" hidden>{{ __('This phone or browser cannot open augmented reality for this model. You can still turn it with your finger.') }}</p>
  @if($t['slug'])
    <p style="margin:0 1rem"><a href="{{ url('/'.$t['slug']) }}">{{ __('Back to the record') }}</a></p>
  @endif
  <script>
    (function () {
      var mv = document.getElementById('ar-model');
      var tried = false;
      mv.addEventListener('load', function () {
        if (!mv.canActivateAR) { document.getElementById('ar-note').hidden = false; return; }
        if (tried) { return; }
        tried = true;
        // Straight into AR. Some browsers only allow this after a tap, in which
        // case the large "Open in your room" button is already on screen.
        try { mv.activateAR(); } catch (e) {}
      });
    })();
  </script>
</body>
</html>

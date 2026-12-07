@extends('theme::layouts.1col')

@section('title', __('Scan'))

@php
  $result = $result ?? null;
  $item = $item ?? null;
  $subject = $subject ?? null;
  $status = $result['status'] ?? null;
  $thingTitle = $item && $item['kind'] !== 'location' ? $item['title'] : ($subject['title'] ?? '');
  $alert = match ($status) {
      'confirmed' => 'success', 'moved' => 'primary', 'mismatch', 'not_placed', 'several_boxes' => 'warning', 'denied' => 'danger', default => null,
  };
@endphp

@section('content')
<h1><i class="fas fa-barcode me-2"></i>{{ __('Scan') }}</h1>
<p class="text-muted">{{ __('Scan an artwork, object or box label to see where it is. Then scan a location label: if it is there, the location is confirmed; if not, it is moved there. Or scan a location first and then each item on it.') }}</p>

<div class="row">
  <div class="col-lg-7">
    <form method="post" action="{{ route('ahglabel.scan.post') }}" id="scanForm" class="card mb-3" autocomplete="off">
      @csrf
      <div class="card-body">
        <label for="scanCode" class="form-label fw-semibold">{{ __('Scan or type a code') }}</label>
        <div class="input-group input-group-lg mb-2">
          <input type="text" name="code" id="scanCode" class="form-control" autofocus required maxlength="1000"
                 placeholder="{{ __('Barcode, identifier or QR link') }}" aria-describedby="scanHelp">
          <button class="btn btn-primary" type="submit"><i class="fas fa-search me-1"></i>{{ __('Go') }}</button>
        </div>
        <div id="scanHelp" class="form-text mb-2">{{ __('A USB or Bluetooth scanner types the code and presses Enter for you.') }}</div>
        <input type="hidden" name="subject" value="{{ $subject['key'] ?? '' }}">
        <input type="hidden" name="camera" id="scanCameraOn" value="{{ $camera ? 1 : 0 }}">

        <div class="d-flex flex-wrap gap-3 align-items-center">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="mode" id="modeMove" value="move" @checked($mode === 'move')>
            <label class="form-check-label" for="modeMove">{{ __('Confirm or move') }}</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="mode" id="modeCheck" value="check" @checked($mode === 'check')>
            <label class="form-check-label" for="modeCheck">{{ __('Check only (never move)') }}</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="open" id="scanOpen" value="1" @checked($open)>
            <label class="form-check-label" for="scanOpen">{{ __('Open the record page after scanning it') }}</label>
          </div>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="scanCamera" hidden><i class="fas fa-camera me-1"></i>{{ __('Use camera') }}</button>
        </div>
        <video id="scanVideo" class="w-100 mt-2 rounded border" playsinline muted hidden></video>
        <div id="scanCameraMsg" class="small text-muted mt-1" role="status"></div>
      </div>
    </form>

    @if ($status)
      <div class="alert alert-{{ $alert }}" role="alert" id="scanResult">
        @switch($status)
          @case('confirmed')
            <strong>{{ __('Location confirmed') }}</strong> - {{ __(':thing is at :to. The check is recorded in its movement history.', ['thing' => $thingTitle, 'to' => $result['to']]) }}
            @break
          @case('moved')
            <strong>{{ __('Moved') }}</strong> - {{ $result['from'] ? __(':thing moved from :from to :to.', ['thing' => $thingTitle, 'from' => $result['from'], 'to' => $result['to']]) : __(':thing placed in :to.', ['thing' => $thingTitle, 'to' => $result['to']]) }}
            @break
          @case('mismatch')
            <strong>{{ __('Not recorded here') }}</strong> - {{ __(':thing is recorded at :from, not :to. Nothing was changed.', ['thing' => $thingTitle, 'from' => $result['from'], 'to' => $result['to']]) }}
            @break
          @case('not_placed')
            <strong>{{ __('No location on record') }}</strong> - {{ __(':thing is not recorded in any location. Nothing was changed.', ['thing' => $thingTitle]) }}
            @break
          @case('several_boxes')
            {{ __(':thing is held in :count boxes. Scan the label of the box you are holding instead.', ['thing' => $thingTitle, 'count' => $result['count']]) }}
            @break
          @case('denied')
            {{ __('You can look items up, but your account may not record checks or moves.') }}
            @break
        @endswitch
      </div>
    @endif

    @if (!empty($notFound))
      <div class="alert alert-warning" role="alert">{{ __('No artwork, object, box or location has the code :code.', ['code' => $code]) }}</div>
    @endif

    @if (!empty($matches))
      <div class="alert alert-info">
        {{ __('Several records have the identifier :code. Open the right one:', ['code' => $code]) }}
        <ul class="mb-0">
          @foreach ($matches as $m)
            <li>@if($m['url'])<a href="{{ $m['url'] }}">{{ $m['title'] }}</a>@else{{ $m['title'] }}@endif</li>
          @endforeach
        </ul>
      </div>
    @endif
  </div>

  <div class="col-lg-5">
    @if ($item)
      <div class="card mb-3" id="scanItem">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>
            @if($item['kind'] === 'record')<i class="fas fa-image me-1"></i>{{ __('Artwork or record') }}
            @elseif($item['kind'] === 'box')<i class="fas fa-box me-1"></i>{{ __('Box') }}
            @else<i class="fas fa-map-marker-alt me-1"></i>{{ __('Location') }}@endif
          </span>
          <code>{{ $item['code'] }}</code>
        </div>
        <div class="card-body">
          <h2 class="h5">{{ $item['title'] }}</h2>
          @if ($item['kind'] === 'record')
            @if ($item['identifier'])<div class="text-muted mb-2">{{ __('Identifier') }}: {{ $item['identifier'] }}</div>@endif
            <div class="fw-semibold">{{ __('Current location') }}</div>
            @forelse ($item['boxes'] as $box)
              <div>{{ $box['location'] ?? __('Not in a storage location') }} <span class="text-muted small">({{ $box['title'] }})</span></div>
            @empty
              <div class="text-muted">{{ __('Not in a storage location yet') }}</div>
            @endforelse
          @elseif ($item['kind'] === 'box')
            <div class="fw-semibold">{{ __('Current location') }}</div>
            <div>{{ $item['location'] ?? __('Not in a storage location') }}</div>
          @else
            <div>{{ $item['path'] }}</div>
            <div class="text-muted small">{{ trans_choice(':n item held here|:n items held here', $item['held'], ['n' => $item['held']]) }}</div>
          @endif
          @if ($item['url'])
            <a class="btn btn-outline-primary btn-sm mt-3" href="{{ $item['url'] }}">{{ $item['kind'] === 'location' ? __('Open location') : __('Open record') }}</a>
          @endif
        </div>
      </div>
    @endif

    @if ($subject)
      <div class="alert alert-secondary small" id="scanNext">
        @if ($subject['kind'] === 'location')
          {{ __('Next: scan each artwork or box at :place.', ['place' => $subject['title']]) }}
        @else
          {{ __('Next: scan the location label where :thing is.', ['thing' => $subject['title']]) }}
        @endif
        <a href="{{ route('ahglabel.scan') }}" class="ms-1">{{ __('Start again') }}</a>
      </div>
    @endif
  </div>
</div>

<script>
(function () {
  var input = document.getElementById('scanCode');
  var form = document.getElementById('scanForm');
  // A scanner "types" into whatever has focus: keep it on the code box.
  document.addEventListener('keydown', function (e) {
    var a = document.activeElement;
    if (a && (a.tagName === 'INPUT' || a.tagName === 'TEXTAREA' || a.tagName === 'SELECT')) { return; }
    if (e.key && e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) { input.focus(); }
  });

  // Phone camera, only where the browser has a built-in barcode reader.
  if (!('BarcodeDetector' in window) || !navigator.mediaDevices) { return; }
  var btn = document.getElementById('scanCamera');
  var video = document.getElementById('scanVideo');
  var msg = document.getElementById('scanCameraMsg');
  var on = document.getElementById('scanCameraOn');
  btn.hidden = false;

  async function start() {
    var formats = ['code_128', 'qr_code'];
    try {
      var supported = await BarcodeDetector.getSupportedFormats();
      formats = formats.filter(function (f) { return supported.indexOf(f) !== -1; });
    } catch (e) {}
    if (!formats.length) { msg.textContent = @json(__('This browser cannot read these barcodes. Type the code instead.')); return; }
    var stream;
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
    } catch (e) {
      msg.textContent = @json(__('The camera is not available here (it needs a secure https address and your permission). Type the code instead.'));
      on.value = 0;
      return;
    }
    var detector = new BarcodeDetector({ formats: formats });
    video.srcObject = stream; video.hidden = false; on.value = 1;
    await video.play();
    msg.textContent = @json(__('Point the camera at a label.'));
    async function tick() {
      try {
        var found = await detector.detect(video);
        if (found.length) {
          stream.getTracks().forEach(function (t) { t.stop(); });
          input.value = found[0].rawValue;
          form.submit();
          return;
        }
      } catch (e) {}
      requestAnimationFrame(tick);
    }
    tick();
  }
  btn.addEventListener('click', start);
  if (on.value === '1') { start(); }
})();
</script>
@endsection

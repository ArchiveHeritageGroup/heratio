{{--
  Gaussian Splat Viewer Partial
  Usage: @include('ahg-3d-model::_splat-viewer', ['splatUrl' => '/uploads/...', 'height' => '500px', 'title' => 'My Splat'])
--}}
@props(['splatUrl' => '', 'height' => '500px', 'title' => __('Gaussian Splat')])

@php $viewerId = 'splat-viewer-' . uniqid(); @endphp

<div class="splat-viewer-container" id="{{ $viewerId }}-container">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <span class="badge bg-info">
      <i class="fas fa-cloud me-1"></i>{{ $title }} ({{ __('Gaussian Splat') }})
    </span>
    <div class="btn-group btn-group-sm">
      <button type="button" class="btn atom-btn-white" id="{{ $viewerId }}-fullscreen" title="{{ __('Fullscreen') }}">
        <i class="fas fa-expand"></i>
      </button>
    </div>
  </div>

  {{-- The photoreal splat viewer (heratio#1193) in its own document, so its
       import map for three.js and the splat library cannot clash with the
       page's own scripts. It used to load a UMD build that was never shipped. --}}
  @php
    $splatFormat = strtolower(pathinfo(parse_url($splatUrl, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
    $splatPage = view('ahg-core::splat-viewer', [
        'splat' => (object) ['title' => $title, 'format' => $splatFormat === 'splats' ? 'splat' : $splatFormat],
        'fileUrl' => $splatUrl,
        'bounds' => null,
    ])->render();
  @endphp
  <iframe id="{{ $viewerId }}" srcdoc="{{ $splatPage }}" title="{{ $title }}" allow="fullscreen"
          style="width:100%; height:{{ $height }}; border:0; border-radius:8px; background:#1a1a2e;"></iframe>

  <small class="text-muted mt-2 d-block">
    <i class="fas fa-mouse me-1"></i>{{ __('Drag to rotate') }} |
    <i class="fas fa-search-plus me-1"></i>{{ __('Scroll to zoom') }}
  </small>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    var fullscreenBtn = document.getElementById('{{ $viewerId }}-fullscreen');

    // Fullscreen toggle
    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', function() {
            var containerEl = document.getElementById('{{ $viewerId }}-container');
            if (document.fullscreenElement) {
                document.exitFullscreen();
            } else {
                containerEl.requestFullscreen();
            }
        });
    }
})();
</script>

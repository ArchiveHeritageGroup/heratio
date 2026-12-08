@extends('ahg-theme-b5::layout')

@section('title', 'Print Labels: ' . e($title ?: $slug))

@section('content')
<style>
@@media print {
    .no-print, #sidebar, #context-menu, nav, header, footer, .navbar, .breadcrumb { display: none !important; }
    body { background: white !important; }
    .label-preview { width: fit-content; min-width: 200px; box-shadow: none !important; border: 1px solid #ccc !important; }
}
.label-preview {
    width: fit-content;
    min-width: 200px;
    background: white;
    border: 2px solid #333;
    padding: 15px;
    margin: 20px auto;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.barcode-img { max-height: 60px; width: auto; max-width: 100%; }
.qr-img { max-width: 120px; max-height: 120px; }
</style>

<h1 class="no-print">{{ __('Print Labels: :value1', ['value1' => $title ?: $slug]) }}</h1>

<div class="row">
    {{-- Configuration panel --}}
    <div class="col-md-8 no-print">
        <div class="card mb-3">
            <div class="card-header">
                <i class="fas fa-cog me-2"></i>{{ __('Label Configuration') }}
                <span class="badge bg-secondary ms-2">{{ $sectorLabel }}</span>
            </div>
            <div class="card-body">
                <div class="row">
                    {{-- Barcode Source Dropdown --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-barcode me-1"></i>{{ __('Barcode Source') }}
                        </label>
                        <select class="form-select" id="barcodeSource" onchange="updateBarcodeSource()">
                            @foreach ($barcodeSources as $key => $source)
                                <option value="{{ $key }}" data-value="{{ $source['value'] }}" data-img="{{ $source['img'] ?? '' }}" @selected($key === $defaultSource)>
                                    {{ __($source['label']) }}: {{ $source['value'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Label Size --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">{{ __('Label Size') }}</label>
                        <select class="form-select" id="labelSize" onchange="updateLabelSize()">
                            <option value="200">{{ __('Small (50mm)') }}</option>
                            <option value="300" selected>{{ __('Medium (75mm)') }}</option>
                            <option value="400">{{ __('Large (100mm)') }}</option>
                        </select>
                    </div>

                    {{-- Show Options --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('Show') }}</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="showBarcode" @checked($show['barcode']) onchange="toggleBarcode()">
                            <label class="form-check-label" for="showBarcode">{{ __('Linear Barcode') }}</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="showQR" @checked($show['qr']) onchange="toggleQR()">
                            <label class="form-check-label" for="showQR">{{ __('QR Code') }}</label>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('Include') }}</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="showTitle" @checked($show['title']) onchange="toggleTitle()">
                            <label class="form-check-label" for="showTitle">{{ __('Title') }}</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="showIdentifier" @checked($show['identifier']) onchange="toggleIdentifier()">
                            <label class="form-check-label" for="showIdentifier">{{ __('Identifier') }}</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="showRepo" @checked($show['repo']) onchange="toggleRepo()">
                            <label class="form-check-label" for="showRepo">{{ __('Repository') }}</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Action Buttons --}}
        <div class="mb-3">
            <a class="btn btn-outline-secondary" href="/{{ e($slug) }}">
                <i class="fas fa-arrow-left me-1"></i>{{ __('Back to record') }}
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print me-1"></i>{{ __('Print Label') }}
            </button>
            <button type="button" class="btn btn-secondary" onclick="downloadLabel()">
                <i class="fas fa-download me-1"></i>{{ __('Download PNG') }}
            </button>
            @if ($assignUrl)
                <a class="btn btn-outline-primary" href="{{ $assignUrl }}" id="assignBarcode">
                    <i class="fas fa-barcode me-1"></i>{{ __('Assign a barcode') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Preview panel --}}
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">{{ __('Preview') }}</div>
            <div class="card-body text-center">
                <div class="label-preview" id="labelContent" style="max-width: 300px;">
                    <div id="labelTitle" class="fw-bold mb-2" style="font-size: 11pt;" @if(!$show['title']) hidden @endif>
                        {{ $title ?: $slug }}
                    </div>

                    <div id="labelIdentifier" class="small mb-1" @if(!$show['identifier'] || $identifier === '') hidden @endif>{{ $identifier }}</div>

                    <div id="labelRepo" class="small text-muted mb-2" @if(!$show['repo']) hidden @endif>{{ $repositoryName }}</div>

                    <div id="barcodeSection" class="mb-2" @if(!$show['barcode']) hidden @endif>
                        @if ($defaultSource && !empty($barcodeSources[$defaultSource]['img']))
                            <img id="barcodeImg" class="barcode-img" src="{{ $barcodeSources[$defaultSource]['img'] }}" alt="{{ __('Barcode') }}">
                            <div class="small mt-1" id="barcodeText">{{ $defaultBarcodeData }}</div>
                        @else
                            <img id="barcodeImg" class="barcode-img" alt="{{ __('Barcode') }}" hidden>
                            <div class="text-muted small" id="barcodeText">{{ __('No barcode data available') }}</div>
                        @endif
                    </div>

                    <div id="qrSection" @if(!$show['qr']) hidden @endif>
                        <img id="qrImg" class="qr-img"
                             src="{{ \AhgCore\Services\QrCodeService::dataUri($qrUrl, 120) }}"
                             alt="{{ __('QR Code') }}">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateBarcodeSource() {
    // Every option carries its own server-drawn image; nothing is fetched.
    var opt = document.getElementById('barcodeSource').selectedOptions[0];
    var img = document.getElementById('barcodeImg');
    if (img && opt.dataset.img) { img.src = opt.dataset.img; img.hidden = false; }
    else if (img) { img.hidden = true; }
    document.getElementById('barcodeText').textContent = opt.dataset.value;
}

function setShown(id, on) { document.getElementById(id).hidden = !on; }

function updateLabelSize() {
    document.getElementById('labelContent').style.maxWidth = document.getElementById('labelSize').value + 'px';
}

function toggleBarcode() { setShown('barcodeSection', document.getElementById('showBarcode').checked); }

function toggleQR() { setShown('qrSection', document.getElementById('showQR').checked); }

function toggleTitle() { setShown('labelTitle', document.getElementById('showTitle').checked); }

function toggleIdentifier() { setShown('labelIdentifier', document.getElementById('showIdentifier').checked); }

function toggleRepo() { setShown('labelRepo', document.getElementById('showRepo').checked); }

// Draws the label onto a canvas from the on-screen layout (text word by word,
// barcode/QR images at their rendered place), so the PNG matches the preview.
// html2canvas produced an empty or scrambled image here.
async function downloadLabel() {
    var el = document.getElementById('labelContent');
    var box = el.getBoundingClientRect(), s = 3;
    var c = document.createElement('canvas');
    c.width = Math.ceil(box.width * s); c.height = Math.ceil(box.height * s);
    var g = c.getContext('2d'); g.scale(s, s);
    g.fillStyle = '#ffffff'; g.fillRect(0, 0, box.width, box.height);
    g.strokeStyle = '#cccccc'; g.strokeRect(0.5, 0.5, box.width - 1, box.height - 1);
    for (const img of el.querySelectorAll('img')) {
        var r = img.getBoundingClientRect();
        if (!r.width || !r.height) continue;
        try { await img.decode(); } catch (e) {}
        g.drawImage(img, r.left - box.left, r.top - box.top, r.width, r.height);
    }
    var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), node;
    g.textBaseline = 'top';
    while ((node = walker.nextNode())) {
        var cs = getComputedStyle(node.parentElement);
        if (cs.visibility === 'hidden') continue;
        g.font = cs.fontStyle + ' ' + cs.fontWeight + ' ' + cs.fontSize + ' ' + cs.fontFamily;
        g.fillStyle = cs.color;
        var re = /\S+/g, m, range = document.createRange();
        while ((m = re.exec(node.textContent))) {
            range.setStart(node, m.index); range.setEnd(node, m.index + m[0].length);
            var wr = range.getBoundingClientRect();
            if (!wr.width) continue;
            g.fillText(m[0], wr.left - box.left, wr.top - box.top + (wr.height - parseFloat(cs.fontSize)) / 2);
        }
    }
    c.toBlob(function (blob) {
        var link = document.createElement('a');
        link.download = 'label-{{ e($slug) }}.png';
        link.href = URL.createObjectURL(blob);
        link.click();
        setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
    }, 'image/png');
}
</script>
@endsection

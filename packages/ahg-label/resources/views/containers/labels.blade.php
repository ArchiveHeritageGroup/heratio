<!doctype html>
<html><head>
<meta charset="utf-8">
<title>{{ __('Storage labels') }}</title>
<style>
  body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; margin: 10mm; }
  .sheet { display: flex; flex-wrap: wrap; gap: 6mm; }
  .lbl { width: 80mm; min-height: 38mm; border: 1px solid #999; border-radius: 2mm;
         padding: 3mm; display: flex; gap: 3mm; align-items: center; page-break-inside: avoid; }
  .lbl .meta { flex: 1; min-width: 0; }
  .lbl .name { font-weight: 700; font-size: 11pt; line-height: 1.2; word-break: break-word; }
  .lbl .sub  { font-size: 8pt; color: #444; margin-top: 1mm; }
  .lbl .bc img { max-width: 100%; height: 10mm; margin-top: 2mm; display: block; }
  .lbl .code { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 9pt; }
  .lbl .qr   { width: 24mm; height: 24mm; }
  .noprint { margin-bottom: 6mm; }
  @media print { .noprint { display: none; } body { margin: 0; } }
</style>
</head><body>
<div class="noprint">
  <button onclick="window.print()">{{ __('Print') }}</button>
  <span style="margin-left:1rem;color:#555">{{ $labels->count() }} {{ __('label(s)') }}</span>
</div>
<div class="sheet">
@foreach($labels as $l)
  <div class="lbl">
    <div class="meta">
      <div class="name">{{ $l['name'] }}</div>
      <div class="sub">
        @foreach($l['lines'] as $line){{ $line }}<br>@endforeach
      </div>
      {{-- Drawn on the server. A store room is exactly the place with no
           reliable network, and a label that needs one to print is no label. --}}
      <div class="bc">
        @if($l['barcode'])<img src="{{ $l['barcode'] }}" alt="{{ __('Barcode') }}">@endif
        <span class="code">{{ $l['code'] }}</span>
      </div>
    </div>
    @if($l['qr'])<img class="qr" src="{{ $l['qr'] }}" alt="{{ __('QR') }}">@endif
  </div>
@endforeach
</div>
</body></html>

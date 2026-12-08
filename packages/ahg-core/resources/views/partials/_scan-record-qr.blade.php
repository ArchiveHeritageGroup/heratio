{{-- Scan to this record (the inline QR card on record pages).
     Shared by the archival description page and the gallery, museum, library
     and DAM pages. Shown to everyone: the point of a QR on a record page is that
     someone with a phone - in a reading room, at an exhibition case, holding a
     printed finding aid - can reach the record, and most of those people are not
     signed in. Rendered locally by QrCodeService, so which record is being
     viewed never leaves the instance.
     Required: $slug --}}
@php $ahgQr = \AhgCore\Services\QrCodeService::dataUri(url('/'.$slug), 160); @endphp
@if($ahgQr)
<div class="card mb-3">
  <div class="card-header fw-bold" style="background:var(--ahg-primary);color:#fff">
    <i class="fas fa-qrcode me-1"></i> {{ __('Scan this record') }}
  </div>
  <div class="card-body p-2 text-center">
    <img src="{{ $ahgQr }}" alt="{{ __('QR code linking to this record') }}"
         style="max-width:160px;width:100%;height:auto">
    <div class="small text-muted mt-1 text-break">{{ url('/'.$slug) }}</div>
  </div>
</div>
@endif

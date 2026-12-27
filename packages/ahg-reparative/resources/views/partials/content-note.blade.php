{{--
  heratio#1862 - public historical-context and content notes on a record page.
  Included from the cultural-notices partial that every show page carries, with
  ['ioId' => ...]. Renders nothing when the record has no public note.
--}}
@php
  $__repNotes = rescue(fn () => app(\AhgReparative\Services\ContentNoteService::class)->publicNotes('information_object', (int) $ioId), collect(), false);
  $__repTypes = $__repNotes->isNotEmpty() ? \AhgReparative\Services\ContentNoteService::types() : [];
@endphp
@foreach($__repNotes as $__n)
  <div class="alert alert-secondary d-flex align-items-start mb-2 reparative-content-note" role="note" lang="{{ $__n->culture }}">
    <i class="bi bi-info-circle me-2 fs-5" aria-hidden="true"></i>
    <div><strong>{{ $__repTypes[$__n->note_type] ?? __('Content note') }}</strong><div class="small mt-1" style="white-space:pre-wrap">{{ $__n->note }}</div></div>
  </div>
@endforeach

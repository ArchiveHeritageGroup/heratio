{{--
  heratio#1852: "Read in [language]" and reviewed translations on a description page.
  Visitors get a language picker that opens the record's machine translation (labelled,
  source language shown) or its reviewed translation where one exists, and a list of
  reviewed translations with reviewer and date. Staff who may translate can send a
  machine translation for review.
  Expects: $objectId (int), $slug (string).
--}}
@php
  $clId = (int) ($objectId ?? 0);
  $clSlug = (string) ($slug ?? '');
  $clReviews = $clId > 0 ? app(\AhgTranslation\Services\CrossLanguage\TranslationReviewService::class) : null;
  $clSource = $clReviews ? \AhgTranslation\Services\CrossLanguage\LanguageLabel::base($clReviews->sourceCulture($clId)) : '';
  $clLangs = ($clId > 0 && $clSlug !== '' && class_exists(\AhgCore\Services\MultilingualRecordService::class))
      ? array_values(array_filter(app(\AhgCore\Services\MultilingualRecordService::class)->languages($clSource), fn ($l) => $l['code'] !== $clSource))
      : [];
  $clReviewed = $clReviews ? $clReviews->reviewed($clId) : [];
  $clCanTranslate = $clId > 0 && auth()->check() && \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'translate', $clId);
@endphp
@if($clLangs)
  <section class="cross-language-panel small border rounded p-2 mb-2" aria-label="{{ __('Read in another language') }}">
    <form method="GET" action="{{ route('read-in-language.show', $clSlug) }}" class="d-flex flex-wrap align-items-center gap-2">
      <label for="cl-read-{{ $clId }}" class="fw-semibold mb-0"><i class="fas fa-language me-1" aria-hidden="true"></i>{{ __('Read in') }}</label>
      <select id="cl-read-{{ $clId }}" name="lang" class="form-select form-select-sm w-auto">
        @foreach($clLangs as $l)
          <option value="{{ $l['code'] }}">{{ $l['label'] }}</option>
        @endforeach
      </select>
      <button type="submit" class="btn btn-sm atom-btn-white">{{ __('Read') }}</button>
      <span class="text-muted">{{ __('Written in :lang. Other languages are machine-translated on request and labelled, unless a reviewed translation exists.', ['lang' => \AhgTranslation\Services\CrossLanguage\LanguageLabel::of($clSource)]) }}</span>
    </form>

    @if($clReviewed)
      <div class="mt-2">
        <span class="fw-semibold">{{ __('Reviewed translations:') }}</span>
        @foreach($clReviewed as $t)
          <a href="{{ route('read-in-language.show', ['idOrSlug' => $clSlug, 'lang' => $t['culture']]) }}" class="badge bg-light text-dark border text-decoration-none me-1" lang="{{ $t['culture'] }}">
            {{ $t['language'] }}
          </a><span class="text-muted me-2">{{ __('reviewed by :who on :date', ['who' => $t['reviewer'] !== '' ? $t['reviewer'] : __('a reviewer'), 'date' => $t['reviewed_at']]) }}</span>
        @endforeach
      </div>
    @endif

    @if($clCanTranslate)
      <form method="POST" action="{{ route('ahgtranslation.reviews.request', $clId) }}" class="d-flex flex-wrap align-items-center gap-2 mt-2">
        @csrf
        <label for="cl-req-{{ $clId }}" class="mb-0">{{ __('Send a machine translation for review into') }}</label>
        <select id="cl-req-{{ $clId }}" name="lang" class="form-select form-select-sm w-auto">
          @foreach($clLangs as $l)
            <option value="{{ $l['code'] }}">{{ $l['label'] }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-sm atom-btn-white">{{ __('Send for review') }}</button>
        <a href="{{ route('ahgtranslation.reviews.index') }}">{{ __('Review queue') }}</a>
      </form>
    @endif
  </section>
@endif

{{--
  heratio#1852: on the GLAM browse results, say what cross-language search did - the
  translations of the query that were searched, any language pair that could not be
  translated (stated plainly, never replaced by English), and which results on this page
  were found only through translation (also badged next to each result).
  Expects: $objects (the page's results).
--}}
@php
  $clSearch = app(\AhgTranslation\Services\CrossLanguage\CrossLanguageSearchService::class);
  $clState = $clSearch->state();
  $clIds = [];
  $clSlugs = [];
  if ($clState) {
      foreach (($objects ?? []) as $o) {
          if (isset($o->id)) { $clIds[(int) $o->id] = (string) ($o->slug ?? ''); }
      }
      foreach ($clSearch->viaTranslation(array_keys($clIds)) as $id) {
          if ($clIds[$id] !== '') { $clSlugs[] = '/' . $clIds[$id]; }
      }
  }
  $L = \AhgTranslation\Services\CrossLanguage\LanguageLabel::class;
@endphp
@if($clState)
  <div class="alert alert-info mb-2 cross-language-notice" role="status">
    <i class="fas fa-language me-1" aria-hidden="true"></i>
    @if($clState['translations'])
      {{ __('Searched in :lang and in translation:', ['lang' => $L::of($clState['lang'])]) }}
      @foreach($clState['translations'] as $code => $text)
        <strong lang="{{ $code }}">"{{ $text }}"</strong> <span class="text-muted">({{ $L::of($code) }})</span>@if(!$loop->last), @endif
      @endforeach
      <span class="d-block small mt-1">{{ __('Machine-translated through the AHG AI gateway. Results found only through a translation are marked "Found through translation".') }}
        @if($clState['names'])
          {{ __('Kept as written: :names.', ['names' => implode(', ', $clState['names'])]) }}
        @endif
        @if($clSlugs)
          {{ trans_choice('{1} :n result on this page was found through translation.|[2,*] :n results on this page were found through translation.', count($clSlugs), ['n' => count($clSlugs)]) }}
        @endif
      </span>
    @elseif(! $clState['problems'])
      {{ __('Your search was not translated: the descriptions are all in :lang, or the translation matched your words.', ['lang' => $L::of($clState['lang'])]) }}
    @endif
    @foreach($clState['problems'] as $problem)
      <span class="d-block small text-danger mt-1">{{ $problem }} {{ __('Only your own words were searched for this language.') }}</span>
    @endforeach
  </div>
  @if($clSlugs)
    <script nonce="{{ $cspNonce ?? '' }}">
    (function () {
      function mark() {
      var hrefs = @json($clSlugs), label = @json(__('Found through translation'));
      hrefs.forEach(function (h) {
        document.querySelectorAll('a[href="' + h + '"]:not([aria-hidden]):not(.btn)').forEach(function (a) {
          if (a.parentNode.querySelector('.cl-via-translation')) { return; }
          var b = document.createElement('span');
          b.className = 'badge bg-info text-dark ms-1 cl-via-translation';
          b.textContent = label;
          a.insertAdjacentElement('afterend', b);
        });
      });
      }
      if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', mark); } else { mark(); }
    })();
    </script>
  @endif
@endif

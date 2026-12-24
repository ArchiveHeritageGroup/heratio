{{--
  heratio#1832: the language a NER run assumed, how it was known, and a
  correction form. $run is a row from NerLanguageService::latestForObjects(),
  or null when the record has no recorded run.
--}}
@php
  $sourceLabels = [
    'given' => __('given'), 'digital_object' => __('from the file'), 'record' => __('from the record'),
    'detected' => __('detected'), 'unknown' => __('could not tell'), 'corrected' => __('corrected'),
  ];
@endphp
@if($run === null)
  <span class="text-muted small">{{ __('No run recorded') }}</span>
@else
  <div class="small mb-1">
    @if($run->language)
      <code>{{ $run->language }}</code>
    @else
      <span class="text-muted">{{ __('unknown') }}</span>
    @endif
    <span class="text-muted">- {{ $sourceLabels[$run->language_source] ?? ($run->language_source ?: __('not recorded')) }}@if($run->language_source === 'detected' && $run->language_confidence !== null), {{ number_format((float) $run->language_confidence * 100) }}%@endif</span>
    @if($run->language_source === 'corrected' && $run->language_original)
      <span class="text-muted">({{ __('was :code', ['code' => $run->language_original]) }})</span>
    @endif
  </div>
  <form method="post" action="{{ route('admin.ai.ner.language.correct', $run->id) }}" class="d-flex gap-1">
    @csrf
    <label class="visually-hidden" for="ner-lang-{{ $run->id }}">{{ __('Correct the language of this NER run') }}</label>
    <input type="text" id="ner-lang-{{ $run->id }}" name="language" class="form-control form-control-sm" style="max-width:6rem"
           value="{{ $run->language }}" placeholder="zu" maxlength="12" pattern="[A-Za-z]{2,3}([_\-][A-Za-z]{2,4})?" required>
    <button type="submit" class="btn btn-sm atom-btn-white">{{ __('Set') }}</button>
  </form>
@endif

{{--
  heratio#1852: the opt-in for cross-language search, inside the GLAM browse search form.
  Ticked, the query is translated through the AHG AI gateway into the languages the
  descriptions are written in, and both forms are searched.
--}}
@php
  $clOn = request()->boolean('crossLanguage');
  $clQueryLang = (string) (request('queryLang') ?: app()->getLocale());
  $clLangs = class_exists(\AhgCore\Services\MultilingualRecordService::class)
      ? app(\AhgCore\Services\MultilingualRecordService::class)->languages() : [];
@endphp
<div class="d-flex flex-wrap align-items-center gap-2 mt-1 small">
  <div class="form-check mb-0">
    <input class="form-check-input" type="checkbox" name="crossLanguage" value="1" id="clCrossLanguage" @checked($clOn)>
    <label class="form-check-label" for="clCrossLanguage">{{ __('Also find descriptions in other languages') }}</label>
  </div>
  @if($clLangs)
    <label for="clQueryLang" class="mb-0 text-muted">{{ __('My search is in') }}</label>
    <select id="clQueryLang" name="queryLang" class="form-select form-select-sm w-auto">
      @foreach($clLangs as $l)
        <option value="{{ $l['code'] }}" @selected(\AhgTranslation\Services\CrossLanguage\LanguageLabel::base($clQueryLang) === $l['code'])>{{ $l['label'] }}</option>
      @endforeach
    </select>
  @endif
</div>

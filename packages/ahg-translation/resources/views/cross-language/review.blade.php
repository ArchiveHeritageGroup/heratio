@extends('theme::layouts.1col')

@section('title', __('Review translation'))

@section('content')
  @php $L = \AhgTranslation\Services\CrossLanguage\LanguageLabel::class; @endphp
  <div class="container-fluid py-3">
    <p class="mb-1"><a href="{{ route('ahgtranslation.reviews.index') }}">{{ __('Translations of descriptions') }}</a></p>
    <h1 class="h3 mb-1">{{ __('Review the :lang translation', ['lang' => $language]) }}</h1>
    <p class="mb-3">
      @if($record->slug)<a href="{{ url('/'.$record->slug) }}">{{ $record->title ?: __('[Untitled]') }}</a>@else{{ $record->title ?: __('[Untitled]') }}@endif
      <span class="text-muted small">- {{ __('written in :lang', ['lang' => $L::of((string) $record->source_culture)]) }}</span>
    </p>

    @foreach(['success' => 'success', 'error' => 'danger', 'notice' => 'info'] as $flash => $cls)
      @if(session($flash))
        <div class="alert alert-{{ $cls }}">{{ session($flash) }}</div>
      @endif
    @endforeach

    @if($rows->isEmpty())
      <div class="alert alert-info">{{ __('There is no translation waiting for review in :lang.', ['lang' => $language]) }}</div>
    @else
      <div class="alert alert-warning">
        <span class="badge bg-warning text-dark me-1">{{ __('Machine translation') }}</span>
        {{ __('Check every field and correct it before approving. Once approved, the text becomes the record\'s :lang translation, is shown without the machine label and records you as the reviewer.', ['lang' => $language]) }}
      </div>

      <form method="POST" action="{{ route('ahgtranslation.reviews.approve', [$record->id, $culture]) }}">
        @csrf
        @foreach($rows as $r)
          @php $label = __($fieldLabels[$r->field_name] ?? $r->field_name); $current = trim((string) ($existing->{$r->field_name} ?? '')); @endphp
          <fieldset class="border rounded p-3 mb-3">
            <legend class="h6 w-auto px-2">{{ $label }}</legend>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="small text-muted mb-1">{{ __('Original (:lang)', ['lang' => $L::of($r->source_culture)]) }}</div>
                <div class="bg-light border rounded p-2" lang="{{ $r->source_culture }}">{!! nl2br(e($r->source_text)) !!}</div>
              </div>
              <div class="col-md-6">
                <label class="small text-muted mb-1" for="tr-{{ $r->id }}">{{ __(':field in :lang', ['field' => $label, 'lang' => $language]) }}</label>
                <textarea class="form-control" id="tr-{{ $r->id }}" name="text[{{ $r->field_name }}]" rows="{{ $r->field_name === 'title' ? 2 : 6 }}" lang="{{ $culture }}">{{ old('text.'.$r->field_name, $r->machine_text) }}</textarea>
                <div class="form-text">
                  @if((int) $r->names_protected > 0)
                    {{ __(':n names or quoted titles were kept as written.', ['n' => (int) $r->names_protected]) }}
                  @endif
                  @if((int) $r->names_lost > 0)
                    <span class="text-danger">{{ __('The translator dropped :n of them: put them back before approving.', ['n' => (int) $r->names_lost]) }}</span>
                  @endif
                </div>
                @if($current !== '')
                  <div class="small mt-1"><span class="fw-semibold">{{ __('Current :lang text:', ['lang' => $language]) }}</span> {{ \Illuminate\Support\Str::limit($current, 300) }}</div>
                @endif
              </div>
            </div>
          </fieldset>
        @endforeach
        @if($existing)
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="overwrite" value="1" id="tr-overwrite">
            <label class="form-check-label" for="tr-overwrite">{{ __('Replace existing text') }}</label>
          </div>
        @endif
        <button type="submit" class="btn atom-btn-secondary">{{ __('Approve as the record\'s translation') }}</button>
      </form>

      <form method="POST" action="{{ route('ahgtranslation.reviews.reject', [$record->id, $culture]) }}" class="mt-3">
        @csrf
        <label class="form-label small" for="tr-note">{{ __('Reason for rejecting (optional)') }}</label>
        <div class="input-group">
          <input type="text" class="form-control" id="tr-note" name="note" maxlength="2000">
          <button type="submit" class="btn btn-outline-danger">{{ __('Reject') }}</button>
        </div>
      </form>
    @endif
  </div>
@endsection

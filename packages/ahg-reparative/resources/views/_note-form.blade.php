{{-- Content note fields (heratio#1862). $n is the note being edited, or null. --}}
<div class="row g-2">
  <div class="col-md-4"><label class="form-label" for="nt-{{ $key }}">{{ __('Note type') }}</label>
    <select class="form-select form-select-sm" id="nt-{{ $key }}" name="note_type">@foreach($noteTypes as $c => $l)<option value="{{ $c }}" @selected(($n->note_type ?? '') === $c)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-2"><label class="form-label" for="nc-{{ $key }}">{{ __('Language') }}</label>
    <input class="form-control form-control-sm" id="nc-{{ $key }}" name="culture" value="{{ $n->culture ?? app()->getLocale() }}" maxlength="16" required></div>
  <div class="col-md-6 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="np-{{ $key }}" name="is_public" value="1" @checked($n->is_public ?? true)><label class="form-check-label" for="np-{{ $key }}">{{ __('Show on the public record page, in the API and in exports') }}</label></div></div>
  <div class="col-12"><label class="form-label" for="nn-{{ $key }}">{{ __('Note') }}</label>
    <textarea class="form-control form-control-sm" id="nn-{{ $key }}" name="note" rows="3" maxlength="5000" required>{{ $n->note ?? '' }}</textarea></div>
</div>

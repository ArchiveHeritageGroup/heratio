{{--
  Shown when a save was refused because the chosen Object Template has empty
  required fields. "Save anyway" resubmits the form and saves it as it is.
  Expects: $formId.
--}}
@if($errors->template->any())
  <div class="alert alert-danger" role="alert" id="cco-template-errors">
    <h5><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> {{ __('Required fields are missing') }}</h5>
    <ul class="mb-2">
      @foreach($errors->template->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
    <p class="mb-2">{{ __('Fill in these fields, choose a template that suits the object better, or save the record as it is.') }}</p>
    <button type="submit" name="saveAnyway" value="1" form="{{ $formId }}" class="btn btn-sm atom-btn-outline-warning">{{ __('Save anyway') }}</button>
  </div>
@endif
@if(!empty(session('template_warnings')))
  <div class="alert alert-warning" role="status">
    <h5><i class="fas fa-exclamation-circle" aria-hidden="true"></i> {{ __('Recommended fields are empty') }}</h5>
    <ul class="mb-0">
      @foreach(session('template_warnings') as $warning)
        <li>{{ $warning }}</li>
      @endforeach
    </ul>
  </div>
@endif

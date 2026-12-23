{{-- Step fields shared by the add form and each step's edit form (heratio#1818). $s = the step or null; $p = id prefix. --}}
@php $s = $s ?? null; $v = fn ($f, $d = null) => old('_form') === $p ? old($f, $d) : ($s->$f ?? $d); $on = fn ($f, $d) => old('_form') === $p ? (bool) old($f) : (bool) ($s->$f ?? $d); @endphp
<input type="hidden" name="_form" value="{{ $p }}">
            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="{{ $p }}-name" class="form-label">{{ __('Step Name') }} <span class="text-danger">*</span> <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <input type="text" class="form-control" id="{{ $p }}-name" name="name" required maxlength="255" value="{{ $v('name') }}">
              </div>
              <div class="col-md-4 mb-3">
                <label for="{{ $p }}-type" class="form-label">{{ __('Step Type') }} <span class="text-danger">*</span> <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <select class="form-select" id="{{ $p }}-type" name="step_type">
                  @include('ahg-core::components.dropdown-options', ['options' => $stepTypeOptions, 'selected' => $v('step_type', 'review')])
                </select>
              </div>
              <div class="col-md-4 mb-3">
                <label for="{{ $p }}-action" class="form-label">{{ __('Action Required') }} <span class="text-danger">*</span> <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <select class="form-select" id="{{ $p }}-action" name="action_required">
                  @include('ahg-core::components.dropdown-options', ['options' => $actionRequiredOptions, 'selected' => $v('action_required', 'approve_reject')])
                </select>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="{{ $p }}-description" class="form-label">{{ __('Description') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <textarea class="form-control" id="{{ $p }}-description" name="description" rows="2">{{ $v('description') }}</textarea>
              </div>
              <div class="col-md-3 mb-3">
                <label for="{{ $p }}-escalation" class="form-label">{{ __('Escalation Days') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="number" class="form-control" id="{{ $p }}-escalation" name="escalation_days" min="0" value="{{ $v('escalation_days') }}">
              </div>
              <div class="col-md-3 mb-3">
                <label for="{{ $p }}-order" class="form-label">{{ __('Step Order') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="number" class="form-control" id="{{ $p }}-order" name="step_order" min="1" value="{{ $v('step_order') }}" placeholder="{{ __('Auto') }}">
              </div>
            </div>
            <div class="row">
              <div class="col-md-12 mb-3">
                <label for="{{ $p }}-instructions" class="form-label">{{ __('Instructions') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <textarea class="form-control" id="{{ $p }}-instructions" name="instructions" rows="2">{{ $v('instructions') }}</textarea>
              </div>
            </div>
            <div class="row">
              <div class="col-md-3">
                <div class="form-check mb-3">
                  <input class="form-check-input" type="checkbox" id="{{ $p }}-pool" name="pool_enabled" @checked($on('pool_enabled', true))>
                  <label class="form-check-label" for="{{ $p }}-pool">{{ __('Pool Enabled') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-check mb-3">
                  <input class="form-check-input" type="checkbox" id="{{ $p }}-optional" name="is_optional" @checked($on('is_optional', false))>
                  <label class="form-check-label" for="{{ $p }}-optional">{{ __('Optional') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-check mb-3">
                  <input class="form-check-input" type="checkbox" id="{{ $p }}-active" name="is_active" @checked($on('is_active', true))>
                  <label class="form-check-label" for="{{ $p }}-active">{{ __('Active') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                </div>
              </div>
            </div>

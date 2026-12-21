{{-- Shared foot of the procedure forms: the workflow tick box and the button. --}}
<div class="col-12">
    <div class="form-check mb-2">
        <input type="hidden" name="complete_steps" value="0">
        <input type="checkbox" name="complete_steps" value="1" id="complete_steps" class="form-check-input" @checked(old('complete_steps', '1') === '1')>
        <label class="form-check-label" for="complete_steps">{{ __('Also complete the workflow steps this carries out') }}</label>
    </div>
    <button type="submit" class="btn btn-success"><i class="fas {{ $icon }} me-1"></i>{{ $label }}</button>
</div>

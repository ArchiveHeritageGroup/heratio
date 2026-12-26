{{-- heratio#1849: outcome, reason, decision-maker, criteria and retention. Shared by the create and decide forms. --}}
@php $sel = fn ($k, $d = null) => old($k, $current->{$k} ?? $d); @endphp
<div class="row">
  <div class="col-md-4 mb-3">
    <label class="form-label" for="d-outcome">{{ __('Outcome') }}</label>
    <select id="d-outcome" name="outcome" class="form-select">
      <option value="">{{ $required ?? false ? __('Choose...') : __('Not yet decided') }}</option>
      @foreach($outcomes as $code => $label)<option value="{{ $code }}" @selected($sel('outcome') === $code)>{{ $label }}</option>@endforeach
    </select>
  </div>
  <div class="col-md-4 mb-3">
    <label class="form-label" for="d-reason">{{ __('Reason') }} <span class="badge bg-secondary ms-1">{{ __('Required to decline, refer or accept in part') }}</span></label>
    <select id="d-reason" name="reason" class="form-select">
      <option value="">-</option>
      @foreach($reasons as $code => $label)<option value="{{ $code }}" @selected($sel('reason') === $code)>{{ $label }}</option>@endforeach
    </select>
  </div>
  <div class="col-md-4 mb-3">
    <label class="form-label" for="d-by">{{ __('Decided by') }}</label>
    <select id="d-by" name="decided_by" class="form-select">
      @foreach($users as $uid => $uname)<option value="{{ $uid }}" @selected((int) $sel('decided_by', auth()->id()) === (int) $uid)>{{ $uname }}</option>@endforeach
    </select>
  </div>
</div>
<div class="mb-3"><label class="form-label" for="d-note">{{ __('Reason in your own words') }}</label><textarea id="d-note" name="reason_note" class="form-control" rows="2">{{ $sel('reason_note') }}</textarea></div>
<div class="mb-3"><label class="form-label" for="d-ref">{{ __('Referred to (repository)') }}</label><input id="d-ref" name="referred_to" class="form-control" value="{{ $sel('referred_to') }}"></div>
<div class="mb-3">
  <label class="form-label" for="d-dc">{{ __('Disposal class for this record') }}</label>
  <select id="d-dc" name="disposal_class_id" class="form-select">
    <option value="">-</option>
    @foreach($disposalClasses as $cid => $clabel)<option value="{{ $cid }}" @selected((int) $sel('disposal_class_id', $defaultDisposalClassId) === (int) $cid)>{{ $clabel }}</option>@endforeach
  </select>
  <div class="form-text">{{ __('Sets how long this decision record is kept, under the disposal authority.') }}</div>
</div>
@if(!empty($templates))
  <details class="mb-3">
    <summary>{{ __('Appraisal criteria used (optional)') }}</summary>
    @foreach($templates as $t)
      <h3 class="h6 mt-3">{{ $t->name }}</h3>
      <table class="table table-bordered table-sm">
        <thead><tr><th>{{ __('Criterion') }}</th><th style="width:8rem">{{ __('Score (1-5)') }}</th><th>{{ __('Notes') }}</th></tr></thead>
        <tbody>
        @foreach($t->criteria as $i => $c)
          @php $key = $t->id.'_'.$i; @endphp
          <tr>
            <td>{{ $c['criterion_name'] ?? '' }}<input type="hidden" name="criteria[{{ $key }}][criterion_name]" value="{{ $c['criterion_name'] ?? '' }}"><input type="hidden" name="criteria[{{ $key }}][weight]" value="{{ $c['weight'] ?? '' }}"></td>
            <td><input type="number" min="1" max="5" name="criteria[{{ $key }}][score]" class="form-control form-control-sm" aria-label="{{ __('Score for :c', ['c' => $c['criterion_name'] ?? '']) }}"></td>
            <td><input name="criteria[{{ $key }}][notes]" class="form-control form-control-sm" aria-label="{{ __('Notes for :c', ['c' => $c['criterion_name'] ?? '']) }}"></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endforeach
  </details>
@endif

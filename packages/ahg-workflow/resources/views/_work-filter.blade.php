{{-- Partial: team (optional), queue, status and priority filter for my-work and team-work. --}}
<form method="get" class="row g-2 align-items-end mb-3">
  @isset($groups)
    <div class="col-auto">
      <label class="form-label small mb-0" for="wf-group">{{ __('Team') }}</label>
      <select id="wf-group" name="group_id" class="form-select form-select-sm">
        <option value="">{{ __('Select team...') }}</option>
        @foreach($groups as $id => $name)<option value="{{ $id }}" @selected($groupId === $id)>{{ $name }}</option>@endforeach
      </select>
    </div>
  @endisset
  <div class="col-auto">
    <label class="form-label small mb-0" for="wf-queue">{{ __('Queue') }}</label>
    <select id="wf-queue" name="queue_id" class="form-select form-select-sm">
      <option value="">{{ __('All Queues') }}</option>
      @foreach($queues as $q)<option value="{{ $q->id }}" @selected((int) request('queue_id') === (int) $q->id)>{{ $q->name }}</option>@endforeach
    </select>
  </div>
  <div class="col-auto">
    <label class="form-label small mb-0" for="wf-status">{{ __('Status') }}</label>
    <select id="wf-status" name="status" class="form-select form-select-sm">
      <option value="">{{ __('All') }}</option>
      @foreach(['pending' => 'Pending', 'claimed' => 'Claimed', 'in_progress' => 'In Progress'] as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ __($l) }}</option>@endforeach
    </select>
  </div>
  <div class="col-auto">
    <label class="form-label small mb-0" for="wf-priority">{{ __('Priority') }}</label>
    <select id="wf-priority" name="priority" class="form-select form-select-sm">
      <option value="">{{ __('All') }}</option>
      @foreach(['urgent' => 'Urgent', 'high' => 'High', 'normal' => 'Normal', 'low' => 'Low'] as $v => $l)<option value="{{ $v }}" @selected(request('priority') === $v)>{{ __($l) }}</option>@endforeach
    </select>
  </div>
  <div class="col-auto"><button type="submit" class="btn btn-sm atom-btn-white"><i class="fas fa-filter me-1" aria-hidden="true"></i>{{ __('Filter') }}</button></div>
</form>

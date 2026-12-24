{{--
  heratio#1803: "No AI processing" on a record or repository page, for staff
  who may edit it. Shows whether AI is switched off and where the flag was set
  (this record, a collection above it, or the repository), and lets them set or
  clear the flag on this page. Visitors see nothing.
  Expects: $objectId (a record or repository id).
--}}
@php
  $aiOptId = (int) ($objectId ?? 0);
  $aiOptCan = $aiOptId > 0 && auth()->check()
      && \AhgCore\Services\AiOptOutService::available()
      && \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', $aiOptId);
@endphp
@if($aiOptCan)
  @php
    $aiOptOwn = \AhgCore\Services\AiOptOutService::ownFlag($aiOptId);
    $aiOptOff = \AhgCore\Services\AiOptOutService::isExcluded($aiOptId);
    $aiOptReason = trim((string) \AhgCore\Services\AiOptOutService::reason($aiOptId));
  @endphp
  <div class="ai-optout-panel small mb-2" data-ai-optout="{{ $aiOptOff ? 'off' : 'on' }}">
    @if($aiOptOff)
      <div class="alert alert-secondary py-2 px-3 mb-0 d-flex flex-wrap align-items-center gap-2">
        <span class="badge bg-dark">{{ __('No AI processing') }}</span>
        <span>{{ \AhgCore\Services\AiOptOutService::where($aiOptId) }}</span>
        @if($aiOptReason !== '')
          <span class="text-body-secondary">{{ __('Reason: :reason', ['reason' => $aiOptReason]) }}</span>
        @endif
        @if($aiOptOwn)
          <form method="POST" action="{{ route('ai-optout.destroy', $aiOptId) }}" class="ms-auto">
            @csrf
            <input type="hidden" name="return" value="back">
            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Allow AI processing again') }}</button>
          </form>
        @endif
      </div>
    @else
      <details>
        <summary class="text-body-secondary">{{ __('AI processing: allowed') }}</summary>
        <form method="POST" action="{{ route('ai-optout.store') }}" class="mt-2 d-flex flex-wrap gap-2 align-items-end">
          @csrf
          <input type="hidden" name="target" value="{{ $aiOptId }}">
          <input type="hidden" name="return" value="back">
          <div class="flex-grow-1">
            <label for="ai-optout-reason-{{ $aiOptId }}" class="form-label mb-1">{{ __('Reason (optional, shown to staff and in refusals)') }}</label>
            <input type="text" id="ai-optout-reason-{{ $aiOptId }}" name="reason" maxlength="1000" class="form-control form-control-sm">
          </div>
          <button type="submit" class="btn btn-sm btn-outline-dark">{{ __('Switch off AI processing') }}</button>
        </form>
        <div class="form-text">{{ __('Applies to this record and everything below it; on a repository, to everything it holds.') }}</div>
      </details>
    @endif
  </div>
@endif

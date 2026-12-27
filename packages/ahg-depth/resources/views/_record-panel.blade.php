{{-- Depth pop-out on the record page (heratio#1857). Shows a Depth mode only
     when the effect is switched on, the map is accepted and the image may be
     seen; staff also get the status and a link to review it. --}}
@php
  $__depth = (isset($ioId) && class_exists(\AhgDepth\Services\DepthMapService::class) && \Illuminate\Support\Facades\Schema::hasTable('ahg_depth_map'))
      ? app(\AhgDepth\Services\DepthMapService::class)->panel((int) $ioId)
      : null;
@endphp
@if($__depth)
<section class="ahg-depth-panel card mb-3" aria-label="{{ __('Depth view') }}">
  <div class="card-body py-2">
    @if($__depth['viewable'])
      <div class="d-flex flex-wrap align-items-center gap-2" role="group" aria-label="{{ __('Image view mode') }}">
        <button type="button" class="btn btn-sm atom-btn-white" data-depth-mode="original" aria-pressed="true"><i class="fas fa-image me-1" aria-hidden="true"></i>{{ __('Original image') }}</button>
        <button type="button" class="btn btn-sm atom-btn-white" data-depth-mode="depth" aria-pressed="false" aria-controls="ahg-depth-body-{{ (int) $ioId }}"><i class="fas fa-layer-group me-1" aria-hidden="true"></i>{{ __('Depth') }}</button>
        <small class="text-muted">{{ __('Depth is a computed visual effect, not part of the original. Downloads and IIIF always serve the original.') }}</small>
      </div>
      <div class="ahg-depth-body mt-2" id="ahg-depth-body-{{ (int) $ioId }}" hidden>
        @include('ahg-depth::_viewer', ['image' => $__depth['image'], 'depth' => $__depth['depth'], 'title' => $__depth['title'], 'strength' => $__depth['strength']])
      </div>
    @endif
    @if($__depth['staff'])
      <p class="small text-muted mb-0 @if($__depth['viewable']) mt-2 @endif">
        <i class="fas fa-layer-group me-1" aria-hidden="true"></i>{{ __('Depth map') }}:
        @if($__depth['row'])
          {{ __(\AhgCore\Support\DropdownOptions::known('depth_map_status', \AhgDepth\Controllers\DepthAdminController::STATUSES)[$__depth['row']->status] ?? $__depth['row']->status) }},
          {{ __(\AhgCore\Support\DropdownOptions::known('depth_review_status', \AhgDepth\Controllers\DepthAdminController::REVIEWS)[$__depth['row']->review_status] ?? $__depth['row']->review_status) }}
        @else
          {{ __('none yet') }}
        @endif
        - <a href="{{ $__depth['admin_url'] }}">{{ __('Review depth map') }}</a>
      </p>
    @endif
  </div>
</section>
@endif

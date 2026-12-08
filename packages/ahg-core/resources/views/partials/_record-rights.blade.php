{{--
  Rights card for a record page: extended rights, embargo and rights export links (staff only).
  Usage: @include('ahg-core::partials._record-rights', ['objectId' => $id, 'slug' => $slug, 'asSection' => true|false])
  asSection = true renders it as a main-column section (gallery: under Provenance), else as a sidebar card.
--}}
@php
  $__objId = $objectId ?? null;
  $__slug = $slug ?? null;
@endphp
@auth

@if(\Illuminate\Support\Facades\Route::has('io.rights.extended') && $__slug)
@php
  $__hasExtRights = \Illuminate\Support\Facades\Schema::hasTable('rights_record')
      && \Illuminate\Support\Facades\DB::table('rights_record')->where('object_id', $__objId)->exists();
  $__activeEmbargo = $currentEmbargo ?? \AhgCore\Services\RecordPageDataService::currentEmbargo((int) $__objId);
@endphp
  @if(!empty($asSection))
  <section class="border-bottom" id="rightsArea">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Rights') }}</div></h2>
    <div class="px-3 pt-2">
  @else
  <div class="card mb-3">
    <div class="card-header fw-bold" style="background:var(--ahg-primary);color:#fff;">
      <i class="fas fa-copyright me-1"></i> {{ __('Rights') }}
    </div>
    <div class="card-body py-2">
  @endif
      @if($__hasExtRights)<span class="badge bg-success me-1"><i class="fas fa-check-circle me-1"></i>{{ __('Extended rights') }}</span>@endif
      @if($__activeEmbargo)<span class="badge bg-danger me-1"><i class="fas fa-ban me-1"></i>{{ __('Embargo') }}</span>@endif
      @if(!$__hasExtRights && !$__activeEmbargo)<span class="badge bg-secondary">{{ __('No rights/embargo') }}</span>@endif
    </div>
    <div class="list-group list-group-flush">
      @if($__hasExtRights && \Illuminate\Support\Facades\Route::has('extended-rights.view'))
        <a href="{{ route('extended-rights.view', $__slug) }}" class="list-group-item list-group-item-action small">
          <i class="fas fa-eye me-1"></i> {{ __('View rights') }}
        </a>
      @endif
      {{-- The full editor (basis, holder, dates, acts, TK labels); the short form stays at io.rights.extended. --}}
      <a href="{{ \Illuminate\Support\Facades\Route::has('ext-rights.index') ? route('ext-rights.index', $__slug) : route('io.rights.extended', $__slug) }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-copyright me-1"></i> {{ __(':value1 extended rights', ['value1' => $__hasExtRights ? 'Edit' : 'Add']) }}
      </a>
      @if($__activeEmbargo)
        <a href="{{ route('io.rights.embargo', $__slug) }}" class="list-group-item list-group-item-action small">
          <i class="fas fa-edit me-1"></i> {{ __('Edit embargo') }}
        </a>
      @else
        <a href="{{ route('io.rights.embargo', $__slug) }}" class="list-group-item list-group-item-action small">
          <i class="fas fa-lock me-1"></i> {{ __('Add embargo') }}
        </a>
      @endif
      <a href="{{ route('io.rights.export', $__slug) }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-download me-1"></i> {{ __('Export rights (JSON-LD)') }}
      </a>
    </div>
  @if(!empty($asSection))
  </section>
  @else
  </div>
  @endif
@endif
@endauth

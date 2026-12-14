{{--
  Rights for a record page (staff only).
  Usage: @include('ahg-core::partials._record-rights', ['objectId' => $id, 'slug' => $slug, 'asSection' => true|false])
  asSection = true: a main-column section that shows the rights, TK labels and embargo
  themselves, with Edit rights / Edit embargo / Export buttons (gallery: under Provenance).
  Otherwise: the sidebar card with status badges and links.
--}}
@php
  $__objId = $objectId ?? null;
  $__slug = $slug ?? null;
  $__mayEdit = \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', (int) $__objId);
@endphp
@auth
@if(\Illuminate\Support\Facades\Route::has('io.rights.extended') && $__slug)
@if(!empty($asSection))
  @php
    $__rs = app(\AhgExtendedRights\Services\ExtendedRightsService::class);
    $__sum = [
      'primary' => $__rs->getExtendedRights((int) $__objId)->first(),
      'tkLabels' => $__rs->getTkLabelsForObject((int) $__objId),
      'embargo' => $__rs->getEmbargo((int) $__objId),
      'formOptions' => $__rs->getFormOptions(),
    ];
  @endphp
  <section class="border-bottom" id="rightsArea">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Rights') }}</div></h2>
    <div class="p-3">
      @include('ahg-rights-holder-manage::extendedRights._summary', $__sum)
      <div class="d-flex flex-wrap gap-2">
        @if($__mayEdit)
        @if(\Illuminate\Support\Facades\Route::has('extended-rights.edit'))
          <a href="{{ route('extended-rights.edit', $__slug) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-{{ $__sum['primary'] ? 'edit' : 'plus' }} me-1"></i>{{ $__sum['primary'] ? __('Edit rights') : __('Add rights') }}</a>
        @endif
        <a href="{{ route('io.rights.embargo', $__slug) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-{{ $__sum['embargo'] ? 'edit' : 'lock' }} me-1"></i>{{ $__sum['embargo'] ? __('Edit embargo') : __('Add embargo') }}</a>
        @endif
        <a href="{{ route('io.rights.export', $__slug) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download me-1"></i>{{ __('Export rights (JSON-LD)') }}</a>
      </div>
    </div>
  </section>
@else
  @php
    $__hasExtRights = \Illuminate\Support\Facades\Schema::hasTable('rights_record')
        && \Illuminate\Support\Facades\DB::table('rights_record')->where('object_id', $__objId)->exists();
    $__activeEmbargo = $currentEmbargo ?? \AhgCore\Services\RecordPageDataService::currentEmbargo((int) $__objId);
  @endphp
  <div class="card mb-3">
    <div class="card-header fw-bold" style="background:var(--ahg-primary);color:#fff;">
      <i class="fas fa-copyright me-1"></i> {{ __('Rights') }}
    </div>
    <div class="card-body py-2">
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
      @if($__mayEdit)
      {{-- The full editor (basis, holder, dates, acts, TK labels); the short form stays at io.rights.extended. --}}
      <a href="{{ \Illuminate\Support\Facades\Route::has('ext-rights.index') ? route('ext-rights.index', $__slug) : route('io.rights.extended', $__slug) }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-copyright me-1"></i> {{ $__hasExtRights ? __('Edit extended rights') : __('Add extended rights') }}
      </a>
      <a href="{{ route('io.rights.embargo', $__slug) }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-{{ $__activeEmbargo ? 'edit' : 'lock' }} me-1"></i> {{ $__activeEmbargo ? __('Edit embargo') : __('Add embargo') }}
      </a>
      @endif
      <a href="{{ route('io.rights.export', $__slug) }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-download me-1"></i> {{ __('Export rights (JSON-LD)') }}
      </a>
    </div>
  </div>
@endif
@endif
@endauth

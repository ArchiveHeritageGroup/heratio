{{--
  Shared sidebar extras for all GLAM/DAM record show pages.
  Usage: @include('ahg-core::partials._record-sidebar-extras', ['objectId' => $io->id, 'slug' => $io->slug, 'title' => $io->title])
--}}
@php
  $__objId = $objectId ?? null;
  $__slug = $slug ?? null;
  $__title = $title ?? '';
@endphp

@if(!$__objId) @php return; @endphp @endif

{{-- #1178 3D technical metadata panel (dedicated partial; composer fills it). --}}
@includeIf('ahg-3d-model::_metadata-panel', ['objectId' => $__objId])

{{-- Active Loans --}}
@if(\Illuminate\Support\Facades\Schema::hasTable('ahg_loan') && \Illuminate\Support\Facades\Schema::hasTable('ahg_loan_object'))
@php
  $__activeLoans = \Illuminate\Support\Facades\DB::table('ahg_loan')
      ->join('ahg_loan_object', 'ahg_loan.id', '=', 'ahg_loan_object.loan_id')
      ->where('ahg_loan_object.information_object_id', $__objId)
      ->whereNotIn('ahg_loan.status', ['returned', 'closed', 'cancelled'])
      ->select('ahg_loan.id', 'ahg_loan.loan_number', 'ahg_loan.loan_type', 'ahg_loan.status', 'ahg_loan.partner_institution', 'ahg_loan.end_date')
      ->get();
@endphp
@if($__activeLoans->isNotEmpty())
  <div class="card mb-3 border-warning">
    <div class="card-header bg-warning text-dark fw-bold">
      <i class="fas fa-exchange-alt me-1"></i> {{ __('Active Loans (:value1)', ['value1' => $__activeLoans->count()]) }}
    </div>
    <div class="list-group list-group-flush">
      @foreach($__activeLoans as $__al)
        @php $__isOverdue = $__al->end_date && $__al->end_date < now()->toDateString(); @endphp
        <a href="{{ route('loan.show', $__al->id) }}" class="list-group-item list-group-item-action {{ $__isOverdue ? 'list-group-item-danger' : '' }}">
          <div class="d-flex justify-content-between">
            <strong>{{ $__al->loan_number }}</strong>
            <span class="badge bg-{{ $__al->loan_type === 'out' ? 'info' : 'warning' }}">{{ $__al->loan_type === 'out' ? 'Out' : 'In' }}</span>
          </div>
          <small>{{ $__al->partner_institution }}</small>
          @if($__isOverdue)<span class="badge bg-danger ms-1"><i class="fas fa-exclamation-triangle"></i> {{ __('Overdue') }}</span>@endif
        </a>
      @endforeach
    </div>
  </div>
@endif
@endif

{{-- Provenance - suppressed when the parent show page already renders a
     Provenance entry in the left sidebar (e.g. DAM Collections Management
     card). Pass `hideProvenance => true` from those views. --}}
@if(empty($hideProvenance) && \Illuminate\Support\Facades\Route::has('io.provenance') && $__slug)
@php
  $__provOverview = \Illuminate\Support\Facades\Schema::hasTable('provenance_overview')
    ? \Illuminate\Support\Facades\DB::table('provenance_overview')->where('information_object_id', $__objId)->first()
    : null;
@endphp
@if($__provOverview || auth()->check())
  <div class="card mb-3">
    <div class="card-header bg-secondary text-white fw-bold">
      <i class="fas fa-history me-1"></i> {{ __('Provenance') }}
    </div>
    <div class="card-body py-2">
      @if($__provOverview && $__provOverview->current_status)
        <span class="badge bg-info">{{ ucfirst($__provOverview->current_status) }}</span>
      @endif
      <a href="{{ route('io.provenance', $__slug) }}" class="btn btn-sm btn-outline-secondary ms-1">{{ __('View') }}</a>
    </div>
  </div>
@endif
@endif

{{-- Rights - suppressed when the parent show page renders its own Rights
     card in the left sidebar. Pass `hideRights => true` from those views. --}}
@auth
@if(empty($hideRights) && \Illuminate\Support\Facades\Route::has('io.rights.extended') && $__slug)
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
  </div>
@endif
@endauth

{{-- NER - suppressed when the parent show page renders its own AI Tools
     card in the left sidebar (museum, IO, library). Pass `hideNer => true`
     when including this partial from those views. --}}
@auth
@if(empty($hideNer) && \Illuminate\Support\Facades\Route::has('io.ai.review') && $__slug)
  <div class="card mb-3">
    <div class="card-header fw-bold" style="background:var(--ahg-primary);color:#fff;">
      <i class="fas fa-brain me-1"></i> NER
    </div>
    <div class="list-group list-group-flush">
      <a href="#" class="list-group-item list-group-item-action small" data-bs-toggle="modal" data-bs-target="#nerModal">
        <i class="fas fa-brain me-2"></i> {{ __('Extract Entities') }}
      </a>
      <a href="{{ route('io.ai.review') }}?object_id={{ $__objId }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-list-check me-2"></i> {{ __('Review Dashboard') }}
      </a>
    </div>
  </div>
@endif
@endauth

{{-- Export - suppressed when the parent show page already renders an Export
     card via _right-blocks. Pass `hideExport => true` from those views. --}}
@if(empty($hideExport) && $__slug)
  <div class="card mb-3">
    <div class="card-header fw-bold" style="background:var(--ahg-primary);color:#fff;">
      <i class="fas fa-file-export me-1"></i> {{ __('Export') }}
    </div>
    <div class="list-group list-group-flush">
      @if(\Illuminate\Support\Facades\Route::has('informationobject.export.dc'))
        <a href="{{ route('informationobject.export.dc', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-code me-1"></i> {{ __('Dublin Core XML') }}</a>
      @endif
      @if(\Illuminate\Support\Facades\Route::has('informationobject.export.ead'))
        <a href="{{ route('informationobject.export.ead', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-code me-1"></i> {{ __('EAD 2002 XML') }}</a>
      @endif
      @if(\Illuminate\Support\Facades\Route::has('informationobject.export.ead3'))
        <a href="{{ route('informationobject.export.ead3', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-code me-1"></i> {{ __('EAD3 XML') }}</a>
      @endif
      @if(\Illuminate\Support\Facades\Route::has('informationobject.export.mods'))
        <a href="{{ route('informationobject.export.mods', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-code me-1"></i> {{ __('MODS XML') }}</a>
      @endif
      @if(\Illuminate\Support\Facades\Route::has('informationobject.export.marcxml'))
        <a href="{{ route('informationobject.export.marcxml', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-code me-1"></i> {{ __('MARC21 (MARCXML)') }}</a>
      @endif
      @if(\Illuminate\Support\Facades\Route::has('informationobject.export.marc'))
        <a href="{{ route('informationobject.export.marc', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-file-export me-1"></i> {{ __('MARC21 (binary .mrc)') }}</a>
      @endif
      @if($__objId && \Illuminate\Support\Facades\Route::has('informationobject.export.ocr.txt') && \Illuminate\Support\Facades\DB::table('iiif_ocr_text')->where('object_id', $__objId)->exists())
        <h6 class="list-group-item small text-uppercase text-muted mb-0 mt-2 bg-light">{{ __('OCR Text') }}</h6>
        <a href="{{ route('informationobject.export.ocr.txt', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-file-alt me-1"></i> {{ __('Plain text (.txt)') }}</a>
        <a href="{{ route('informationobject.export.ocr.alto', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-file-code me-1"></i> {{ __('ALTO XML') }}</a>
        <a href="{{ route('informationobject.export.ocr.hocr', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-file-code me-1"></i> {{ __('hOCR (HTML)') }}</a>
        <a href="{{ route('informationobject.export.ocr.page', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-file-code me-1"></i> {{ __('PAGE-XML') }}</a>
      @endif
      @if(\Illuminate\Support\Facades\Route::has('informationobject.export.rico'))
        <a href="{{ route('informationobject.export.rico', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-code me-1"></i> {{ __('RiC-O JSON-LD') }}</a>
      @endif
      @auth
        @if(\Illuminate\Support\Facades\Route::has('informationobject.export.csv'))
          <a href="{{ route('informationobject.export.csv', $__slug) }}" class="list-group-item list-group-item-action small"><i class="fas fa-file-csv me-1"></i> CSV</a>
        @endif
      @endauth
    </div>
  </div>
@endif

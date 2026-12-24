@extends('theme::layouts.3col')

@section('title', ($artwork->title ?? 'Gallery artwork'))
@section('body-class', 'view gallery')

{{-- ============================================================ --}}
{{-- LEFT SIDEBAR                                                  --}}
{{-- ============================================================ --}}
@section('sidebar')

  {{-- Gallery navigation --}}
  <div class="card mb-3">
    <div class="card-header fw-bold">
      <i class="fas fa-palette me-1"></i> {{ __('Gallery') }}
    </div>
    <div class="list-group list-group-flush">
      <a href="{{ route('gallery.browse') }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-th me-1"></i> {{ __('Browse artworks') }}
      </a>
      <a href="{{ route('gallery.artists') }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-users me-1"></i> {{ __('Browse artists') }}
      </a>
      {{-- Provenance (sector-neutral; works for any catalogue record) --}}
      @if(class_exists(\AhgInformationObjectManage\Controllers\ProvenanceController::class) && !empty($artwork->slug))
      <a href="{{ route('io.provenance', $artwork->slug) }}" class="list-group-item list-group-item-action small">
        <i class="fas fa-project-diagram me-1"></i> {{ __('Provenance') }}
      </a>
      @endif
    </div>
  </div>

  {{-- Artist information (if linked) --}}
  @if($galleryArtist)
    <div class="card mb-3">
      <div class="card-header fw-bold">
        <i class="fas fa-user me-1"></i> {{ __('Artist') }}
      </div>
      <div class="card-body p-2">
        <h6 class="mb-1">
          <a href="{{ route('gallery.artists.show', $galleryArtist->id) }}">{{ $galleryArtist->display_name }}</a>
        </h6>
        @if($galleryArtist->nationality)
          <p class="small text-muted mb-1">{{ $galleryArtist->nationality }}</p>
        @endif
        @if($galleryArtist->birth_date || $galleryArtist->death_date)
          <p class="small text-muted mb-1">
            {{ $galleryArtist->birth_date ?? '?' }} - {{ $galleryArtist->death_date ?? 'present' }}
          </p>
        @endif
        @if($galleryArtist->medium_specialty)
          <p class="small text-muted mb-0">{{ $galleryArtist->medium_specialty }}</p>
        @endif
      </div>
    </div>
  @endif

  @auth
    @php
      $canUpdate = \AhgCore\Services\AclService::check($artwork, 'update');
      $canDelete = \AhgCore\Services\AclService::check($artwork, 'delete');
    @endphp
    @if($canUpdate || $canDelete)
    {{-- Management --}}
    <div class="card mb-3">
      <div class="card-header fw-bold">
        <i class="fas fa-cog me-1"></i> {{ __('Actions') }}
      </div>
      <div class="list-group list-group-flush">
        @if($canUpdate)
        <a href="{{ route('gallery.edit', $artwork->slug) }}" class="list-group-item list-group-item-action small">
          <i class="fas fa-pencil-alt me-1"></i> {{ __('Edit') }}
        </a>
        @if(\Illuminate\Support\Facades\Route::has('io.condition'))
          @include('ahg-condition::partials._condition-link', ['slug' => $artwork->slug, 'objectId' => $artwork->id])
        @endif
        @endif
        @if($canDelete)
        <form action="{{ route('gallery.destroy', $artwork->slug) }}" method="POST"
              onsubmit="return confirm('Are you sure you want to delete this artwork?');">
          @csrf
          <button type="submit" class="list-group-item list-group-item-action small text-danger border-0 w-100 text-start">
            <i class="fas fa-trash me-1"></i> {{ __('Delete') }}
          </button>
        </form>
        @endif
        @if($canUpdate)
        @if(!empty($digitalObjects['reference']) || !empty($digitalObjects['thumbnail']))
          {{-- The edit page is per digital object (/digitalobject/{id}/edit); the old
               /{slug}/digitalobject/edit link was a 404. --}}
          @php $__doId = $digitalObjects['master']->id ?? ($digitalObjects['reference']->parent_id ?? null); @endphp
          <a href="{{ $__doId ? route('io.digitalobject.show', $__doId) : '#' }}" class="list-group-item list-group-item-action small">
            <i class="fas fa-edit me-1"></i> {{ __('Edit digital object') }}
          </a>
          @if($canDelete)
          {{-- Delete is a DELETE request (a plain link was a 404): a small form with a confirm. --}}
          @if($__doId)
            <form method="POST" action="{{ route('io.digitalobject.delete', $__doId) }}" class="m-0" onsubmit="return confirm(@js(__('Delete this digital object and its derivatives?')));">
              @csrf @method('DELETE')
              <button type="submit" class="list-group-item list-group-item-action small text-danger border-0 w-100 text-start bg-transparent">
                <i class="fas fa-times-circle me-1"></i> {{ __('Delete digital object') }}
              </button>
            </form>
          @endif
          @endif
        @else
          <a href="{{ route('io.digitalobject.add', $artwork->slug) }}" class="list-group-item list-group-item-action small">
            <i class="fas fa-link me-1"></i> {{ __('Link digital object') }}
          </a>
        @endif
        {{-- Same unified rights editor as the archival record page (/{slug}/right/edit was a 404). --}}
        @if(\AhgCore\Services\AclService::check($artwork, 'update') && \Illuminate\Support\Facades\Route::has('io.rights.manage'))
        <a href="{{ route('io.rights.manage', $artwork->slug) }}" class="list-group-item list-group-item-action small">
          <i class="fas fa-gavel me-1"></i> {{ __('Edit rights') }}
        </a>
        @endif
        @if(\Illuminate\Support\Facades\Route::has('ahgtranslation.translate')
            && \AhgCore\Services\AclService::check($artwork, 'translate'))
          <a class="list-group-item list-group-item-action small" href="#" data-bs-toggle="modal" data-bs-target="#ahgTranslateSbsModal-{{ $artwork->id }}">
            <i class="fas fa-columns me-1"></i>{{ __('Translate (side-by-side)') }}
          </a>
          @if(\Illuminate\Support\Facades\Schema::hasTable('museum_metadata') && \Illuminate\Support\Facades\DB::table('museum_metadata')->where('object_id', $artwork->id)->exists())
            <a class="list-group-item list-group-item-action small text-warning" href="#" data-bs-toggle="modal" data-bs-target="#ahgTranslateCcoValuesModal-{{ $artwork->id }}">
              <i class="fas fa-landmark me-1"></i>{{ __('Translate field data values (CCO)') }}
            </a>
          @endif
        @endif
        @endif
      </div>
    </div>
    @endif {{-- end $canUpdate || $canDelete management card --}}

    {{-- Translate modal - side-by-side per-field translator + CCO values --}}
    @if(view()->exists('ahg-translation::_translate-sbs') && \AhgCore\Services\AclService::check($artwork, 'translate'))
      @include('ahg-translation::_translate-sbs', ['objectId' => $artwork->id])
      @if(\Illuminate\Support\Facades\Schema::hasTable('museum_metadata') && \Illuminate\Support\Facades\DB::table('museum_metadata')->where('object_id', $artwork->id)->exists())
        @include('ahg-translation::_translate-cco-values', ['objectId' => $artwork->id])
      @endif
    @endif

    {{-- Marketplace (admin) --}}
    <div class="card mb-3">
      <div class="card-header fw-bold">
        <i class="fas fa-store me-1"></i> {{ __('Marketplace') }}
      </div>
      @if($marketplaceListing ?? null)
        <div class="card-body p-2 small">
          @if($marketplaceListing->price_on_request)
            <div><span class="text-muted">{{ __('Price:') }}</span> <strong>{{ __('On request') }}</strong></div>
          @elseif($marketplaceListing->price !== null)
            <div><span class="text-muted">{{ __('Price:') }}</span>
              <strong>{{ $marketplaceListing->currency ?: 'ZAR' }} {{ number_format((float) $marketplaceListing->price, 2) }}</strong>
            </div>
          @else
            <div class="text-muted fst-italic">{{ __('Price not set') }}</div>
          @endif
          <div><span class="text-muted">{{ __('Type:') }}</span> {{ str_replace('_', ' ', $marketplaceListing->listing_type) }}</div>
          <div><span class="text-muted">{{ __('Status:') }}</span> <span class="badge bg-secondary">{{ $marketplaceListing->status }}</span></div>
        </div>
        <div class="list-group list-group-flush">
          <a href="{{ route('ahgmarketplace.seller-listing-edit', ['id' => $marketplaceListing->id]) }}" class="list-group-item list-group-item-action small">
            <i class="fas fa-edit me-1"></i> {{ __('Edit listing & price') }}
          </a>
          <a href="{{ route('ahgmarketplace.seller-listing-images', ['id' => $marketplaceListing->id]) }}" class="list-group-item list-group-item-action small">
            <i class="fas fa-images me-1"></i> {{ __('Manage images') }}
          </a>
          @if($marketplaceListing->status === 'published')
            <a href="{{ route('ahgmarketplace.listing', ['slug' => $marketplaceListing->slug]) }}" class="list-group-item list-group-item-action small" target="_blank">
              <i class="fas fa-external-link-alt me-1"></i> {{ __('View public listing') }}
            </a>
          @endif
        </div>
      @else
        <div class="list-group list-group-flush">
          <a href="{{ route('ahgmarketplace.seller-listing-create', ['io' => $artwork->id]) }}" class="list-group-item list-group-item-action small">
            <i class="fas fa-tag me-1"></i> {{ __('Add to marketplace & set price') }}
          </a>
        </div>
      @endif
    </div>
  @endauth

@endsection

{{-- ============================================================ --}}
{{-- TITLE BLOCK                                                  --}}
{{-- ============================================================ --}}
@section('title-block')

  <h1 class="mb-2">
    @if($artwork->work_type)<span class="badge bg-secondary me-1">{{ $artwork->work_type }}</span>@endif
    {{ $artwork->title ?: '[Untitled]' }}
    {{-- ICIP cultural-sensitivity badge (issue #36 Phase 2b). --}}
    @include('ahg-translation::components.icip-sensitivity-badge', ['uri' => $artwork->icip_sensitivity ?? null])
  </h1>
  {{-- #1731 cultural notices, TK/BC labels, staff restriction note --}}
  @include('icip::partials.record-notices', ['ioId' => (int) $artwork->id])
  @includeIf('ahg-records::partials._disposed-notice', ['ioId' => (int) $artwork->id])

  @if(!empty($breadcrumbs))
    <nav aria-label="{{ __('Hierarchy') }}">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('gallery.browse') }}">{{ __('Gallery') }}</a></li>
        @foreach($breadcrumbs as $crumb)
          <li class="breadcrumb-item">
            <a href="{{ route('gallery.show', $crumb->slug) }}">{{ $crumb->title ?: '[Untitled]' }}</a>
          </li>
        @endforeach
        <li class="breadcrumb-item active" aria-current="page">{{ $artwork->title ?: '[Untitled]' }}</li>
      </ol>
    </nav>
  @endif

  @auth
    @if($publicationStatus)
      <span class="badge {{ (isset($publicationStatusId) && $publicationStatusId == 159) ? 'bg-warning text-dark' : 'bg-info' }} mb-2">{{ $publicationStatus }}</span>
    @endif
  @endauth

@endsection

{{-- ============================================================ --}}
{{-- MAIN CONTENT                                                 --}}
{{-- ============================================================ --}}
{{-- Digital object display: the shared viewer (deep zoom, media, PDF) above the
     record, as on museum pages. The old block sat in the side column and prefixed
     "/uploads/" to paths that already start with it, so the image never loaded. --}}
@section('before-content')
  @if(!empty($digitalObjects['master']) || !empty($digitalObjects['reference']) || !empty($digitalObjects['thumbnail']))
    @include('ahg-information-object-manage::partials._digital-object-viewer', ['io' => $artwork, 'childThumbnails' => collect(), 'childThumbnailTotal' => 0])
  @endif
  {{-- #1447 Phase 3 - additional digital objects attached directly to this artwork:
       full width above the record, as on archival descriptions and museum objects
       (it was squeezed into the side column). --}}
  @include('ahg-information-object-manage::partials._attached-objects', ['io' => $artwork])
@endsection

@section('content')

  @include('ahg-ric::_view-switch', ['standard' => 'CDWA', 'entityType' => 'gallery', 'objectId' => $artwork->id])
  @if(\AhgRic\Services\RicViewModeService::isRic('gallery', $artwork->id))
    @include('ahg-ric::_ric-view-gallery', ['artwork' => $artwork])
  @else

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  @php
    // CCO fields the form saves, per section (Creator (display), Dimensions (display), Support, ...).
    $ccoRows = [];
    foreach (['object', 'creator', 'creation', 'measurements', 'materials', 'subject', 'inscriptions', 'edition', 'condition', 'location', 'related', 'rights'] as $ccoGroup) {
        $ccoRows[$ccoGroup] = \AhgMuseum\Services\CcoShowFields::rows($artwork, $ccoGroup, 'gallery');
    }
  @endphp

  {{-- Object/Work section --}}
  @if($artwork->work_type || $artwork->classification || $artwork->identifier || ($artwork->title_type_label ?? null) || $ccoRows['object'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Object/Work') }}</div></h2>
      <div class="field-list">
        @if($artwork->work_type)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Work type') }}</h3>
            <div class="col-9 p-2">{{ $artwork->work_type }}</div>
          </div>
        @endif
        @if($artwork->classification)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Classification') }}</h3>
            <div class="col-9 p-2">{{ $artwork->classification }}</div>
          </div>
        @endif
        @if($artwork->identifier)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Identifier') }}</h3>
            <div class="col-9 p-2">{{ $artwork->identifier }}</div>
          </div>
        @endif
        @if($artwork->title_type_label ?? null)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Title type') }}</h3>
            <div class="col-9 p-2">{{ $artwork->title_type_label }}</div>
          </div>
        @endif
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['object']])
      </div>
    </section>
  @endif

  {{-- Creator section --}}
  @if($artwork->creator_identity || $artwork->creator_role || $creators->isNotEmpty() || $ccoRows['creator'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Creator') }}</div></h2>
      <div class="field-list">
        @if($artwork->creator_identity)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Creator') }}</h3>
            <div class="col-9 p-2">{{ $artwork->creator_identity }}</div>
          </div>
        @endif
        @if($artwork->creator_role)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Role') }}</h3>
            <div class="col-9 p-2">{{ $artwork->creator_role }}</div>
          </div>
        @endif
        @foreach($creators as $creator)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Authority record') }}</h3>
            <div class="col-9 p-2">
              <a href="/actor/{{ $creator->slug }}">{{ $creator->name }}</a>
            </div>
          </div>
        @endforeach
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['creator']])
      </div>
    </section>
  @endif

  {{-- Creation section --}}
  @if($artwork->creation_date_display || $artwork->creation_date_earliest || $artwork->creation_date_latest || $artwork->creation_place || $artwork->style || $artwork->period || $artwork->movement || $artwork->school || $ccoRows['creation'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Creation') }}</div></h2>
      <div class="field-list">
        @if($artwork->creation_date_display)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Date') }}</h3>
            <div class="col-9 p-2">{{ $artwork->creation_date_display }}</div>
          </div>
        @endif
        @if($artwork->creation_date_earliest)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Earliest date') }}</h3>
            <div class="col-9 p-2">{{ $artwork->creation_date_earliest }}</div>
          </div>
        @endif
        @if($artwork->creation_date_latest)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Latest date') }}</h3>
            <div class="col-9 p-2">{{ $artwork->creation_date_latest }}</div>
          </div>
        @endif
        @if($artwork->creation_place)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Place') }}</h3>
            <div class="col-9 p-2">{{ $artwork->creation_place }}</div>
          </div>
        @endif
        @if($artwork->style)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Style') }}</h3>
            <div class="col-9 p-2">{{ $artwork->style }}</div>
          </div>
        @endif
        @if($artwork->period)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Period') }}</h3>
            <div class="col-9 p-2">{{ $artwork->period }}</div>
          </div>
        @endif
        @if($artwork->movement)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Movement') }}</h3>
            <div class="col-9 p-2">{{ $artwork->movement }}</div>
          </div>
        @endif
        @if($artwork->school)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('School') }}</h3>
            <div class="col-9 p-2">{{ $artwork->school }}</div>
          </div>
        @endif
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['creation']])
      </div>
    </section>
  @endif

  {{-- Measurements section --}}
  @if($artwork->measurements || $artwork->dimensions || $ccoRows['measurements'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Measurements') }}</div></h2>
      <div class="field-list">
        @if($artwork->measurements)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Measurements') }}</h3>
            <div class="col-9 p-2">{{ $artwork->measurements }}</div>
          </div>
        @endif
        @if($artwork->dimensions)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Dimensions') }}</h3>
            <div class="col-9 p-2">{{ $artwork->dimensions }}</div>
          </div>
        @endif
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['measurements']])
      </div>
    </section>
  @endif

  {{-- Materials / Techniques section --}}
  @if($artwork->materials || $artwork->techniques || $ccoRows['materials'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Materials / Techniques') }}</div></h2>
      <div class="field-list">
        @if($artwork->materials)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Materials') }}</h3>
            <div class="col-9 p-2">{{ $artwork->materials }}</div>
          </div>
        @endif
        @if($artwork->techniques)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Techniques') }}</h3>
            <div class="col-9 p-2">{{ $artwork->techniques }}</div>
          </div>
        @endif
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['materials']])
      </div>
    </section>
  @endif

  {{-- Subject / Description section --}}
  @if($artwork->scope_and_content || $ccoRows['subject'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Subject') }}</div></h2>
      <div class="field-list">
        @if($artwork->scope_and_content)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Description') }}</h3>
            <div class="col-9 p-2">{!! nl2br(e($artwork->scope_and_content)) !!}@include('ahg-provenance-ai::_ai-assisted', ['objectId' => $artwork->id, 'field' => 'scope_and_content', 'value' => $artwork->scope_and_content])</div>
          </div>
        @endif
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['subject']])
      </div>
    </section>
  @endif

  {{-- Inscriptions section --}}
  @if($artwork->inscription || $artwork->mark_description || ($artwork->marks ?? null) || $ccoRows['inscriptions'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Inscriptions') }}</div></h2>
      <div class="field-list">
        @if($artwork->inscription)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Inscription') }}</h3>
            <div class="col-9 p-2">{!! nl2br(e($artwork->inscription)) !!}</div>
          </div>
        @endif
        @if($artwork->mark_description)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Marks') }}</h3>
            <div class="col-9 p-2">{!! nl2br(e($artwork->mark_description)) !!}</div>
          </div>
        @endif
        @if($artwork->marks ?? null)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Marks and labels') }}</h3>
            <div class="col-9 p-2">{!! nl2br(e($artwork->marks)) !!}</div>
          </div>
        @endif
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['inscriptions']])
      </div>
    </section>
  @endif

  {{-- State / Edition and Related works (CCO fields the form saves) --}}
  @if($ccoRows['edition'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('State / Edition') }}</div></h2>
      <div class="field-list">
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['edition']])
      </div>
    </section>
  @endif

  @if($ccoRows['related'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Related works') }}</div></h2>
      <div class="field-list">
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['related']])
      </div>
    </section>
  @endif

  {{-- Condition section --}}
  @if($artwork->condition_term || $artwork->condition_description || $ccoRows['condition'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Condition') }}</div></h2>
      <div class="field-list">
        @if($artwork->condition_term)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Condition') }}</h3>
            <div class="col-9 p-2">{{ $artwork->condition_term }}</div>
          </div>
        @endif
        @if($artwork->condition_description)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Condition notes') }}</h3>
            <div class="col-9 p-2">{!! nl2br(e($artwork->condition_description)) !!}</div>
          </div>
        @endif
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['condition']])
      </div>
    </section>
  @endif

  {{-- Provenance chain entered at /{slug}/provenance (was not shown on artworks) --}}
  @include('ahg-core::components.provenance-chain', ['entries' => $provenanceEntries ?? collect(), 'slug' => $artwork->slug])

  {{-- Provenance section --}}
  @if($artwork->provenance || $artwork->current_location || $artwork->rights_type || $artwork->rights_holder || ($artwork->credit_line ?? null) || ($artwork->exhibition_history ?? null) || $ccoRows['location'] || $ccoRows['rights'])
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Provenance') }}</div></h2>
      <div class="field-list">
        @if($artwork->provenance)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Provenance') }}</h3>
            <div class="col-9 p-2">{!! nl2br(e($artwork->provenance)) !!}</div>
          </div>
        @endif
        @if($artwork->current_location)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Current location') }}</h3>
            <div class="col-9 p-2">{{ $artwork->current_location }}</div>
          </div>
        @endif
        @if($artwork->rights_type)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Rights type') }}</h3>
            <div class="col-9 p-2">{{ $artwork->rights_type }}</div>
          </div>
        @endif
        @if($artwork->rights_holder)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Rights holder') }}</h3>
            <div class="col-9 p-2">{{ $artwork->rights_holder }}</div>
          </div>
        @endif
        @if($artwork->credit_line ?? null)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Credit line') }}</h3>
            <div class="col-9 p-2">{{ $artwork->credit_line }}</div>
          </div>
        @endif
        @if($artwork->exhibition_history ?? null)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Exhibition history') }}</h3>
            <div class="col-9 p-2">{!! nl2br(e($artwork->exhibition_history)) !!}</div>
          </div>
        @endif
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['location']])
        @include('ahg-gallery::gallery._cco-rows', ['rows' => $ccoRows['rights']])
      </div>
    </section>
  @endif

  {{-- Rights links sit under Provenance on artworks (moved from the sidebar) --}}
  @include('ahg-core::partials._record-rights', ['objectId' => $artwork->id, 'slug' => $artwork->slug, 'asSection' => true])

  {{-- Custom fields an administrator defined for this record type --}}
  @include('ahg-custom-fields::partials._view-fields', ['entityType' => \AhgCustomFields\Services\CustomFieldService::GALLERY, 'objectId' => $artwork->id])

  {{-- Exhibited in, loans and valuations (ahg-exhibition) --}}
  @includeIf('ahg-exhibition::partials._object-history', ['objectId' => (int) $artwork->id])

  {{-- Access points --}}
  @if($subjects->isNotEmpty() || $places->isNotEmpty() || $genres->isNotEmpty())
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Access points') }}</div></h2>
      <div class="field-list">
        @if($subjects->isNotEmpty())
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Subject access points') }}</h3>
            <div class="col-9 p-2">
              @foreach($subjects as $subj)
                <span class="badge bg-light text-dark border me-1 mb-1">{{ $subj->name }}</span>
              @endforeach
            </div>
          </div>
        @endif
        @if($places->isNotEmpty())
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Place access points') }}</h3>
            <div class="col-9 p-2">
              @foreach($places as $place)
                <span class="badge bg-light text-dark border me-1 mb-1">{{ $place->name }}</span>
              @endforeach
            </div>
          </div>
        @endif
        @if($genres->isNotEmpty())
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Genre access points') }}</h3>
            <div class="col-9 p-2">
              @foreach($genres as $genre)
                <span class="badge bg-light text-dark border me-1 mb-1">{{ $genre->name }}</span>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </section>
  @endif

  {{-- Cataloging section --}}
  @if($artwork->cataloger_name || $artwork->cataloging_date || $repository)
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Cataloging') }}</div></h2>
      <div class="field-list">
        @if($artwork->cataloger_name)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Cataloger') }}</h3>
            <div class="col-9 p-2">{{ $artwork->cataloger_name }}</div>
          </div>
        @endif
        @if($artwork->cataloging_date)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Cataloging date') }}</h3>
            <div class="col-9 p-2">{{ $artwork->cataloging_date }}</div>
          </div>
        @endif
        @if($repository)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Repository') }}</h3>
            <div class="col-9 p-2">
              <a href="/repository/{{ $repository->slug }}">{{ $repository->name }}</a>
            </div>
          </div>
        @endif
      </div>
    </section>
  @endif

  {{-- Notes --}}
  @if($notes->isNotEmpty())
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Notes') }}</div></h2>
      @foreach($notes as $note)
        <div class="mb-2">
          @if(!empty($noteTypeNames[$note->type_id]))
            <strong>{{ $noteTypeNames[$note->type_id] }}</strong>
          @endif
          <p>{!! nl2br(e($note->content)) !!}</p>
        </div>
      @endforeach
    </section>
  @endif

  {{-- Physical storage --}}
  @if($physicalObjects->isNotEmpty())
    <section class="border-bottom">
      <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ config('app.ui_label_physicalobject', 'Physical storage') }}</div></h2>
      @foreach($physicalObjects as $po)
        <div class="mb-1">
          @if($po->name)<strong>{{ $po->name }}</strong>@endif
          @if($po->location) - {{ $po->location }}@endif
        </div>
      @endforeach
    </section>
  @endif

  @auth
    @include('ahg-gallery::gallery._item-location', ['iloc' => $itemLocation ?? [], 'dropdowns' => $itemLocationLabels ?? []])
  @endauth

  {{-- Administration --}}
  <section class="border-bottom">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Administration') }}</div></h2>
    <div class="field-list">
      @if($artwork->created_at)
        <div class="field text-break row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Created') }}</h3>
          <div class="col-9 p-2">{{ \Carbon\Carbon::parse($artwork->created_at)->format('Y-m-d H:i') }}</div>
        </div>
      @endif
      @if($artwork->updated_at)
        <div class="field text-break row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Updated') }}</h3>
          <div class="col-9 p-2">{{ \Carbon\Carbon::parse($artwork->updated_at)->format('Y-m-d H:i') }}</div>
        </div>
      @endif
    </div>
  </section>

  @endif {{-- end ric_view_mode toggle --}}

  {{-- RiC Context / OpenRiC / Validate - only in RiC view mode, mirroring the
       IO show page. Previously this sat inside the @else (standard/CDWA) branch,
       so it wrongly showed on the standard view and was hidden in RiC view. --}}
  @if(\AhgRic\Services\RicViewModeService::isRic('gallery', $artwork->id) && class_exists(\AhgRic\Controllers\RicEntityController::class))
    @include('ahg-ric::_ric-entities-panel', ['record' => $artwork, 'recordType' => 'record'])
  @endif
@endsection

{{-- ============================================================ --}}
{{-- RIGHT SIDEBAR: Digital object / image                         --}}
{{-- ============================================================ --}}
@section('right')

  {{-- Child image carousel (imageflow): descendant thumbnails, so a gallery
       collection shows a scrollable strip of its child artworks. Hidden for a
       single leaf artwork. Matches the archival / DAM / museum show. --}}
  @php
    $__attTiles = (isset($artwork) && $artwork && \AhgCore\Services\AttachedDigitalObjectService::available())
        ? app(\AhgCore\Services\AttachedDigitalObjectService::class)->listFor((int) $artwork->id)
        : collect();
  @endphp
  @if((isset($childThumbnails) && $childThumbnails->isNotEmpty()) || $__attTiles->isNotEmpty())
    <div class="imageflow-strip border rounded mb-3 py-2 px-1" style="background:#f8f8f8;">
      <div class="d-flex overflow-auto gap-2 px-2" style="scrollbar-width:thin;">
        @if(isset($childThumbnails) && $childThumbnails->isNotEmpty())
          @foreach($childThumbnails as $ct)
            @php $thumbUrl = \AhgCore\Services\DigitalObjectService::getUrl($ct); @endphp
            <a href="{{ route('informationobject.show', $ct->slug) }}" class="flex-shrink-0 text-center text-decoration-none" style="width:100px;" title="{{ $ct->title ?: '[Untitled]' }}">
              <img src="{{ $thumbUrl }}" alt="{{ $ct->title ?: '' }}" class="img-thumbnail" style="width:90px;height:68px;object-fit:cover;">
              <small class="d-block text-truncate text-muted mt-1" style="font-size:.7rem;">{{ Str::limit($ct->title ?: '[Untitled]', 18) }}</small>
            </a>
          @endforeach
        @endif
        @include('ahg-information-object-manage::partials._attached-carousel-tiles', ['tiles' => $__attTiles])
      </div>
      @if(isset($childThumbnailTotal) && $childThumbnailTotal > $childThumbnails->count())
        <div class="text-center mt-1">
          <small class="text-muted">{{ __('Showing') }} {{ $childThumbnails->count() }} {{ __('of') }} {{ $childThumbnailTotal }}</small>
        </div>
      @endif
    </div>
  @endif



  {{-- Events / Dates --}}
  @if($events->isNotEmpty())
    <div class="card mb-3">
      <div class="card-header fw-bold">
        <i class="fas fa-calendar me-1"></i> {{ __('Dates') }}
      </div>
      <div class="list-group list-group-flush">
        @foreach($events as $event)
          <div class="list-group-item small">
            @if($event->date_display)
              {{ $event->date_display }}
            @elseif($event->start_date)
              {{ $event->start_date }}
              @if($event->end_date) - {{ $event->end_date }}@endif
            @endif
          </div>
        @endforeach
      </div>
    </div>
  @endif

  <div class="d-flex gap-1 mb-3">
    <button class="btn btn-sm atom-btn-white" onclick="window.print()" title="{{ __('Print') }}">
      <i class="fas fa-print"></i>
    </button>
    @includeIf('ahg-artwork-request::_exhibit-button', ['objectId' => $artwork->id, 'slug' => $artwork->slug])
  </div>

  {{-- Inline QR card, as on the archival description page (Print label stays in the actions). --}}
  @include('ahg-core::partials._scan-record-qr', ['slug' => $artwork->slug])

  @include('ahg-io-manage::partials._right-blocks', [
    'record'           => $artwork,
    'slug'             => $artwork->slug,
    'type'             => 'informationObject',
    'skipExport'       => true,
    'skipActiveLoans'  => true,
  ])

  @include('ahg-core::partials._record-sidebar-extras', ['objectId' => $artwork->id, 'slug' => $artwork->slug, 'title' => $artwork->title, 'hideRights' => true, 'hideProvenance' => true])

@endsection

@section('after-content')
  {{-- Horizontal Actions toolbar - parity with the IO / museum sector show
       pages (which render `<ul class="actions">` in after-content). The gallery
       previously had only the sidebar context card here, so the standard
       sector Actions bar was missing. Same inline ACL gating as the sidebar. --}}
  @auth
    @php
      $canUpdate = \AhgCore\Services\AclService::check($artwork, 'update');
      $canDelete = \AhgCore\Services\AclService::check($artwork, 'delete');
    @endphp
    @if($canUpdate || $canDelete)
    {{-- Edit, Delete, Rename, Add new, then the other record tools under More (as on museum records). --}}
    <ul class="actions mb-3 nav gap-2">
      @if($canUpdate)
        <li><a href="{{ route('gallery.edit', $artwork->slug) }}" class="btn atom-btn-outline-light"><i class="fas fa-edit me-1"></i>{{ __('Edit') }}</a></li>
      @endif
      @if($canDelete)
        <li>
          <form action="{{ route('gallery.destroy', $artwork->slug) }}" method="POST"
                onsubmit="return confirm('{{ __('Are you sure you want to delete this artwork?') }}');">
            @csrf
            <button type="submit" class="btn atom-btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('Delete') }}</button>
          </form>
        </li>
      @endif
      @if($canUpdate)
        @if(\Illuminate\Support\Facades\Route::has('informationobject.rename'))
          <li><a href="{{ route('informationobject.rename', $artwork->slug) }}" class="btn atom-btn-outline-light"><i class="fas fa-i-cursor me-1"></i>{{ __('Rename') }}</a></li>
        @endif
        <li><a href="{{ route('gallery.create', ['parent' => $artwork->slug]) }}" class="btn atom-btn-outline-light"><i class="fas fa-plus me-1"></i>{{ __('Add new') }}</a></li>
        <li>
          <div class="dropup">
            <button type="button" class="btn atom-btn-outline-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">{{ __('More') }}</button>
            <ul class="dropdown-menu mb-2">
              @if(\Illuminate\Support\Facades\Route::has('io.showUpdateStatus'))
                <li><a class="dropdown-item" href="{{ route('io.showUpdateStatus', $artwork->slug) }}"><i class="fas fa-eye me-2"></i>{{ __('Publication status') }}</a></li>
              @endif
              @if(\Illuminate\Support\Facades\Route::has('physicalobject.link-to'))
                <li><a class="dropdown-item" href="{{ route('physicalobject.link-to', $artwork->slug) }}"><i class="fas fa-box me-2"></i>{{ __('Link physical storage') }}</a></li>
              @endif
              @if(\Illuminate\Support\Facades\Route::has('ahglabel.index'))
                <li><a class="dropdown-item" href="{{ route('ahglabel.index', $artwork->slug) }}" target="_blank"><i class="fas fa-barcode me-2"></i>{{ __('Print label') }}</a></li>
              @endif
              @if(\Illuminate\Support\Facades\Route::has('io.multiFileUpload'))
                <li><a class="dropdown-item" href="{{ route('io.multiFileUpload', $artwork->slug) }}"><i class="fas fa-file-import me-2"></i>{{ __('Import digital objects') }}</a></li>
              @endif
              @if(\Illuminate\Support\Facades\Route::has('io.condition'))
                <li><a class="dropdown-item" href="{{ route('io.condition', $artwork->slug) }}"><i class="fas fa-clipboard-check me-2"></i>{{ __('Condition reports') }}</a></li>
              @endif
              @if(\Illuminate\Support\Facades\Route::has('artwork-request.new'))
                <li><a class="dropdown-item" href="{{ route('artwork-request.new', ['object_id' => $artwork->id]) }}"><i class="fas fa-hand-holding me-2"></i>{{ __('Request this artwork') }}</a></li>
              @endif
            </ul>
          </div>
        </li>
      @endif
    </ul>
    @elseif(\Illuminate\Support\Facades\Route::has('artwork-request.new'))
    {{-- Staff without edit rights can still ask for the artwork for their office or space. --}}
    <ul class="actions mb-3 nav gap-2">
      <li><a href="{{ route('artwork-request.new', ['object_id' => $artwork->id]) }}" class="btn atom-btn-outline-light"><i class="fas fa-hand-holding me-1"></i>{{ __('Request this artwork') }}</a></li>
    </ul>
    @endif
  @endauth
  @include('ahg-core::partials._ner-modal', ['objectId' => $artwork->id, 'objectTitle' => $artwork->title])
@endsection

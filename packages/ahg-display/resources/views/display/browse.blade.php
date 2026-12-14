{{--
  GLAM Browser - browse.blade.php
  Migrated from AtoM browseSuccess.php (Display plugin)
--}}
@extends('theme::layouts.master')

@section('title', __('GLAM Browser'))
@section('body-class', 'display browse')

@php
  // Type configuration map
  $typeConfig = [
      'archive' => ['icon' => 'fa-archive',  'color' => 'success', 'label' => __('Archive')],
      'museum'  => ['icon' => 'fa-landmark', 'color' => 'warning', 'label' => __('Museum')],
      'gallery' => ['icon' => 'fa-palette',  'color' => 'info',    'label' => __('Gallery')],
      'library' => ['icon' => 'fa-book',     'color' => 'primary', 'label' => __('Library')],
      'dam'     => ['icon' => 'fa-images',   'color' => 'danger',  'label' => __('Photo/DAM')],
  ];

  // Sort labels
  $sortLabels = [
      'lastUpdated' => __('Date created'),
      'alphabetic'  => __('Title'),
      'identifier'  => __('Identifier'),
      'refcode'     => __('Reference code'),
      'startdate'   => __('Start date'),
      'enddate'     => __('End date'),
  ];

  // Helper: build GLAM browse URL with filter params
  if (! function_exists('glamBrowseUrl')) {
    function glamBrowseUrl($fp, $add = [], $remove = []) {
        // Strip page from base params so callers can override via $add
        unset($fp['page']);
        $params = array_merge(array_filter($fp, function($v) { return $v !== null && $v !== ''; }), $add);
        foreach ($remove as $key) { unset($params[$key]); }
        return route('glam.browse', $params);
    }
  }

  // Current filter params (for URL building)
  $fp = $filterParams ?? [];

  // Pagination helpers
  $from = ($page - 1) * $limit + 1;
  $to   = min($page * $limit, $total);
@endphp

@section('layout-content')

{{-- Inline styles --}}
<style>
  .glam-filter-header { background-color: var(--ahg-primary, #1d6a52); color: var(--ahg-header-text, #fff); }
  .cursor-pointer { cursor: pointer; }
  .facet-link { max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-block; }
  .browse-table { width: 100%; table-layout: auto; }
  .browse-table th, .browse-table td { vertical-align: middle; }
  .col-thumb { width: 60px; min-width: 60px; }
  .col-identifier { width: 140px; }
  .col-level { width: 130px; }
  .col-actions { width: 100px; }
  .browse-thumb-lg { width: 56px; height: 56px; object-fit: cover; border-radius: 4px; }
  .browse-placeholder-lg { width: 56px; height: 56px; display: flex; align-items: center; justify-content: center; background: #e9ecef; border-radius: 4px; color: #adb5bd; font-size: 1.3rem; }
  .grid-img-wrapper { width: 100%; height: 160px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #f8f9fa; }
  .grid-img { max-width: 100%; max-height: 160px; object-fit: contain; }
  .full-img-bg { width: 280px; min-width: 280px; height: 220px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #f8f9fa; border-radius: 6px; }
  .full-img { max-width: 100%; max-height: 220px; object-fit: contain; }
  .card-img-browse { max-height: 150px; object-fit: contain; }
  .browse-hidden { display: none; }

  /* Table resizable columns */
  .browse-table th { position: relative; }
  .browse-table th .resize-handle {
    position: absolute; right: 0; top: 0; bottom: 0; width: 5px;
    cursor: col-resize; background: transparent;
  }
  .browse-table th .resize-handle:hover { background: rgba(0,0,0,0.1); }
</style>

@if(($viewMode ?? 'card') !== 'full' && ($showFacets ?? true))
  {{-- 2-column layout: sidebar + main --}}
  <div class="row">

    {{-- ========== SIDEBAR (LEFT COLUMN) ========== --}}
    <div id="sidebar" class="col-md-3" role="complementary" aria-label="{{ __('Filters and navigation') }}">

      {{-- Sidebar header --}}
      <div class="card mb-3 glam-filter-header">
        <div class="card-body py-2 text-white text-center">
          <i class="fas fa-filter"></i> {{ __('Narrow your results by:') }}
        </div>
      </div>

      <nav aria-label="{{ __('Filter results') }}">

      {{-- GLAM Type facet (open by default) --}}
      <div class="card mb-2">
        <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="true" aria-controls="facetType" data-bs-toggle="collapse" data-bs-target="#facetType" style="background:var(--ahg-primary);color:#fff">
          <strong>{{ __('GLAM Type') }}</strong> <i class="fas fa-chevron-down float-end"></i>
        </div>
        <div id="facetType" class="collapse show">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($typeFilter) ? 'active' : '' }}">
              <a href="{{ glamBrowseUrl($fp, [], ['type']) }}" class="text-decoration-none small {{ empty($typeFilter) ? 'text-white' : '' }}">
                {{ __('All') }}
              </a>
            </li>
            @if(!empty($types))
              @foreach($types as $type)
                @php
                  $typeKey = $type->object_type ?? $type->name ?? '';
                  $tc = $typeConfig[$typeKey] ?? ['icon' => 'fa-question', 'color' => 'secondary', 'label' => ucfirst($typeKey)];
                @endphp
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($typeFilter ?? '') === $typeKey ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, ['type' => $typeKey]) }}"
                     class="text-decoration-none small {{ ($typeFilter ?? '') === $typeKey ? 'text-white' : '' }}">
                    <span class="facet-link text-truncate" title="{{ $tc['label'] }}">
                      <i class="fas {{ $tc['icon'] }} me-1 text-{{ $tc['color'] }}"></i> {{ $tc['label'] }}
                    </span>
                    <span class="badge bg-secondary rounded-pill">{{ number_format($type->count) }}</span>
                  </a>
                </li>
              @endforeach
            @endif
          </ul>
        </div>
      </div>

      {{-- Creator facet (closed by default) --}}
      <div class="card mb-2">
        <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="false" aria-controls="facetCreator" data-bs-toggle="collapse" data-bs-target="#facetCreator" style="background:var(--ahg-primary);color:#fff">
          <strong>{{ __('Creator') }}</strong> <i class="fas fa-chevron-down float-end"></i>
        </div>
        <div id="facetCreator" class="collapse">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($creatorFilter) ? 'active' : '' }}">
              <a href="{{ glamBrowseUrl($fp, [], ['creator']) }}" class="text-decoration-none small {{ empty($creatorFilter) ? 'text-white' : '' }}">
                {{ __('All') }}
              </a>
            </li>
            @if(!empty($creators))
              @foreach($creators as $creator)
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($creatorFilter ?? '') == $creator->id ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, ['creator' => $creator->id]) }}"
                     class="text-decoration-none small text-truncate facet-link {{ ($creatorFilter ?? '') == $creator->id ? 'text-white' : '' }}">
                    <span class="facet-link text-truncate" title="{{ $creator->name }}">{{ $creator->name }}</span>
                    <span class="badge bg-secondary rounded-pill">{{ number_format($creator->count) }}</span>
                  </a>
                </li>
              @endforeach
            @endif
          </ul>
        </div>
      </div>

      {{-- Place facet (closed by default) --}}
      <div class="card mb-2">
        <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="false" aria-controls="facetPlace" data-bs-toggle="collapse" data-bs-target="#facetPlace" style="background:var(--ahg-primary);color:#fff">
          <strong>{{ __('Place') }}</strong> <i class="fas fa-chevron-down float-end"></i>
        </div>
        <div id="facetPlace" class="collapse">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($placeFilter) ? 'active' : '' }}">
              <a href="{{ glamBrowseUrl($fp, [], ['place']) }}" class="text-decoration-none small {{ empty($placeFilter) ? 'text-white' : '' }}">
                {{ __('All') }}
              </a>
            </li>
            @if(!empty($places))
              @foreach($places as $place)
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($placeFilter ?? '') == $place->id ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, ['place' => $place->id]) }}"
                     class="text-decoration-none small text-truncate facet-link {{ ($placeFilter ?? '') == $place->id ? 'text-white' : '' }}">
                    <span class="facet-link text-truncate" title="{{ $place->name }}">{{ $place->name }}</span>
                    <span class="badge bg-secondary rounded-pill">{{ number_format($place->count) }}</span>
                  </a>
                </li>
              @endforeach
            @endif
          </ul>
        </div>
      </div>

      {{-- Subject facet (closed by default) --}}
      <div class="card mb-2">
        <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="false" aria-controls="facetSubject" data-bs-toggle="collapse" data-bs-target="#facetSubject" style="background:var(--ahg-primary);color:#fff">
          <strong>{{ __('Subject') }}</strong> <i class="fas fa-chevron-down float-end"></i>
        </div>
        <div id="facetSubject" class="collapse">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($subjectFilter) ? 'active' : '' }}">
              <a href="{{ glamBrowseUrl($fp, [], ['subject']) }}" class="text-decoration-none small {{ empty($subjectFilter) ? 'text-white' : '' }}">
                {{ __('All') }}
              </a>
            </li>
            @if(!empty($subjects))
              @foreach($subjects as $subject)
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($subjectFilter ?? '') == $subject->id ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, ['subject' => $subject->id]) }}"
                     class="text-decoration-none small text-truncate facet-link {{ ($subjectFilter ?? '') == $subject->id ? 'text-white' : '' }}">
                    <span class="facet-link text-truncate" title="{{ $subject->name }}">{{ $subject->name }}</span>
                    <span class="badge bg-secondary rounded-pill">{{ number_format($subject->count) }}</span>
                  </a>
                </li>
              @endforeach
            @endif
          </ul>
        </div>
      </div>

      {{-- Genre facet (closed by default) --}}
      <div class="card mb-2">
        <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="false" aria-controls="facetGenre" data-bs-toggle="collapse" data-bs-target="#facetGenre" style="background:var(--ahg-primary);color:#fff">
          <strong>{{ __('Genre') }}</strong> <i class="fas fa-chevron-down float-end"></i>
        </div>
        <div id="facetGenre" class="collapse">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($genreFilter) ? 'active' : '' }}">
              <a href="{{ glamBrowseUrl($fp, [], ['genre']) }}" class="text-decoration-none small {{ empty($genreFilter) ? 'text-white' : '' }}">
                {{ __('All') }}
              </a>
            </li>
            @if(!empty($genres))
              @foreach($genres as $genre)
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($genreFilter ?? '') == $genre->id ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, ['genre' => $genre->id]) }}"
                     class="text-decoration-none small text-truncate facet-link {{ ($genreFilter ?? '') == $genre->id ? 'text-white' : '' }}">
                    <span class="facet-link text-truncate" title="{{ $genre->name }}">{{ $genre->name }}</span>
                    <span class="badge bg-secondary rounded-pill">{{ number_format($genre->count) }}</span>
                  </a>
                </li>
              @endforeach
            @endif
          </ul>
        </div>
      </div>

      {{-- Level of description facet (closed by default) --}}
      <div class="card mb-2">
        <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="false" aria-controls="facetLevel" data-bs-toggle="collapse" data-bs-target="#facetLevel" style="background:var(--ahg-primary);color:#fff">
          <strong>{{ __('Level of description') }}</strong> <i class="fas fa-chevron-down float-end"></i>
        </div>
        <div id="facetLevel" class="collapse">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($levelFilter) ? 'active' : '' }}">
              <a href="{{ glamBrowseUrl($fp, [], ['level']) }}" class="text-decoration-none small {{ empty($levelFilter) ? 'text-white' : '' }}">
                {{ __('All') }}
              </a>
            </li>
            @if(!empty($levels))
              @foreach($levels as $level)
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($levelFilter ?? '') == $level->id ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, ['level' => $level->id]) }}"
                     class="text-decoration-none small {{ ($levelFilter ?? '') == $level->id ? 'text-white' : '' }}">
                    <span class="facet-link text-truncate" title="{{ $level->name }}">{{ $level->name }}</span>
                    @if($level->count)
                      <span class="badge bg-secondary rounded-pill">{{ number_format($level->count) }}</span>
                    @endif
                  </a>
                </li>
              @endforeach
            @endif
          </ul>
        </div>
      </div>

      {{-- Media type facet (closed by default) --}}
      @php
        $mediaIcons = ['image' => 'fa-image', 'application' => 'fa-file-alt', 'video' => 'fa-video', 'audio' => 'fa-music', 'model' => 'fa-file', 'text' => 'fa-file'];
      @endphp
      <div class="card mb-2">
        <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="false" aria-controls="facetMedia" data-bs-toggle="collapse" data-bs-target="#facetMedia" style="background:var(--ahg-primary);color:#fff">
          <strong>{{ __('Media type') }}</strong> <i class="fas fa-chevron-down float-end"></i>
        </div>
        <div id="facetMedia" class="collapse">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($mediaFilter) ? 'active' : '' }}">
              <a href="{{ glamBrowseUrl($fp, [], ['media']) }}" class="text-decoration-none small {{ empty($mediaFilter) ? 'text-white' : '' }}">
                {{ __('All') }}
              </a>
            </li>
            @if(!empty($mediaTypes))
              @foreach($mediaTypes as $mt)
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($mediaFilter ?? '') == $mt->media_type ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, ['media' => $mt->media_type]) }}"
                     class="text-decoration-none small {{ ($mediaFilter ?? '') == $mt->media_type ? 'text-white' : '' }}">
                    <span class="facet-link text-truncate" title="{{ ucfirst($mt->media_type) }}">
                      <i class="fas {{ $mediaIcons[$mt->media_type] ?? 'fa-file' }}"></i> {{ ucfirst($mt->media_type) }}
                    </span>
                    @if($mt->count)
                      <span class="badge bg-secondary rounded-pill">{{ number_format($mt->count) }}</span>
                    @endif
                  </a>
                </li>
              @endforeach
            @endif
          </ul>
        </div>
      </div>

      {{-- Library facets (Material / Condition / Acquisition / Circulation).
           Each block renders only when the live facet query returns rows, so on
           archive-only browses they stay hidden. --}}
      @php
        $libraryFacets = [
          ['var' => $materialTypes ?? [],      'label' => __('Material type'),       'param' => 'materialType',      'selected' => $materialTypeFilter ?? null,      'id' => 'facetMaterial'],
          ['var' => $conditionGrades ?? [],    'label' => __('Condition'),           'param' => 'conditionGrade',    'selected' => $conditionGradeFilter ?? null,    'id' => 'facetCondition'],
          ['var' => $acquisitionMethods ?? [], 'label' => __('Acquisition method'),  'param' => 'acquisitionMethod', 'selected' => $acquisitionMethodFilter ?? null, 'id' => 'facetAcquisition'],
          ['var' => $circulationStatuses ?? [],'label' => __('Circulation status'),  'param' => 'circulationStatus', 'selected' => $circulationStatusFilter ?? null, 'id' => 'facetCirculation'],
        ];
      @endphp
      @foreach($libraryFacets as $lf)
        @if(!empty($lf['var']))
          <div class="card mb-2">
            <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="false" aria-controls="{{ $lf['id'] }}" data-bs-toggle="collapse" data-bs-target="#{{ $lf['id'] }}" style="background:var(--ahg-primary);color:#fff">
              <strong>{{ $lf['label'] }}</strong> <i class="fas fa-chevron-down float-end"></i>
            </div>
            <div id="{{ $lf['id'] }}" class="collapse">
              <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($lf['selected']) ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, [], [$lf['param']]) }}" class="text-decoration-none small {{ empty($lf['selected']) ? 'text-white' : '' }}">
                    {{ __('All') }}
                  </a>
                </li>
                @foreach($lf['var'] as $row)
                  <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($lf['selected'] ?? '') == $row->id ? 'active' : '' }}">
                    <a href="{{ glamBrowseUrl($fp, [$lf['param'] => $row->id]) }}"
                       class="text-decoration-none small {{ ($lf['selected'] ?? '') == $row->id ? 'text-white' : '' }}">
                      <span class="facet-link text-truncate" title="{{ ucfirst(str_replace('_', ' ', $row->name)) }}">
                        {{ ucfirst(str_replace('_', ' ', $row->name)) }}
                      </span>
                      @if($row->count)
                        <span class="badge bg-secondary rounded-pill">{{ number_format($row->count) }}</span>
                      @endif
                    </a>
                  </li>
                @endforeach
              </ul>
            </div>
          </div>
        @endif
      @endforeach

      {{-- Repository facet (closed by default) --}}
      <div class="card mb-2">
        <div class="card-header py-2 cursor-pointer" role="button" tabindex="0" aria-expanded="false" aria-controls="facetRepo" data-bs-toggle="collapse" data-bs-target="#facetRepo" style="background:var(--ahg-primary);color:#fff">
          <strong>{{ __('Repository') }}</strong> <i class="fas fa-chevron-down float-end"></i>
        </div>
        <div id="facetRepo" class="collapse">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ empty($repoFilter) ? 'active' : '' }}">
              <a href="{{ glamBrowseUrl($fp, [], ['repo']) }}" class="text-decoration-none small {{ empty($repoFilter) ? 'text-white' : '' }}">
                {{ __('All') }}
              </a>
            </li>
            @if(!empty($repositories))
              @foreach($repositories as $repo)
                <li class="list-group-item d-flex justify-content-between align-items-center py-1 {{ ($repoFilter ?? '') == $repo->id ? 'active' : '' }}">
                  <a href="{{ glamBrowseUrl($fp, ['repo' => $repo->id]) }}"
                     class="text-decoration-none small text-truncate facet-link {{ ($repoFilter ?? '') == $repo->id ? 'text-white' : '' }}">
                    <span class="facet-link text-truncate" title="{{ $repo->name }}">{{ $repo->name }}</span>
                    @if($repo->count)
                      <span class="badge bg-secondary rounded-pill">{{ number_format($repo->count) }}</span>
                    @endif
                  </a>
                </li>
              @endforeach
            @endif
          </ul>
        </div>
      </div>

      </nav>

    </div>{{-- /sidebar --}}

    {{-- ========== MAIN CONTENT (RIGHT COLUMN) ========== --}}
    <div id="main-column" class="col-md-9" role="main">
      @include('ahg-display::display._broken-items')
      @include('ahg-display::display._advanced-search')
      @include('ahg-display::display._browse_content')
    </div>

  </div>{{-- /row --}}

@else
  {{-- Full width (1-column) layout --}}
  <div class="row">
    <div class="col-12" id="main-column" role="main">
      @include('ahg-display::display._broken-items')
      @include('ahg-display::display._advanced-search')
      @include('ahg-display::display._browse_content')
    </div>
  </div>
@endif

{{-- ========== SEMANTIC SEARCH MODAL ========== --}}
<div class="modal fade" id="semanticSearchModal" tabindex="-1" aria-labelledby="semanticSearchModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header glam-filter-header">
        <h5 class="modal-title text-white" id="semanticSearchModalLabel">
          <i class="fas fa-brain me-2"></i> {{ __('Semantic Search') }}
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
      </div>
      <form method="GET" action="{{ route('glam.browse') }}">
        {{-- Preserve existing filter params --}}
        @foreach($fp as $key => $val)
          @continue(in_array($key, ['query', 'semantic', 'noCorrect', 'page'], true) || $val === null || $val === '')
          @foreach((array) $val as $v)
            <input type="hidden" name="{{ $key }}{{ is_array($val) ? '[]' : '' }}" value="{{ $v }}">
          @endforeach
        @endforeach
        <div class="modal-body">
          <div class="mb-3">
            <label for="semantic-query" class="form-label fw-bold">{{ __('Search query') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control form-control-lg" id="semantic-query" name="query"
                   value="{{ $queryFilter ?? '' }}" placeholder="{{ __('Enter your search terms...') }}"
                   autofocus>
          </div>
          <div class="mb-3">
            <div class="form-check form-switch">
              {{-- On by default: this is the semantic search popup. The header search box's
                   separate "expand with synonyms" switch was moved here (27 Nov 2026). --}}
              <input class="form-check-input" type="checkbox" role="switch" id="semantic-toggle" name="semantic" value="1" checked>
              <label class="form-check-label" for="semantic-toggle">
                <i class="fas fa-brain me-1"></i> {{ __('Expand search with synonyms') }}
               <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            </div>
            <small class="text-muted d-block mt-1">
              {{ __('Semantic search uses AI to understand meaning, expanding your query with synonyms, related terms, and named entities.') }}
            </small>
          </div>
          <div id="semantic-expansion-preview" class="browse-hidden">
            <label class="form-label fw-bold">{{ __('Expansion preview') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <div class="border rounded p-3 bg-light">
              <div id="semantic-preview-content">
                <span class="text-muted">{{ __('Enter a query and enable semantic search to see expansion preview...') }}</span>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn atom-btn-white" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="submit" class="btn atom-btn-outline-success">
            <i class="fas fa-search me-1"></i> {{ __('Search') }}
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- ========== TABLE COLUMN RESIZE SCRIPT ========== --}}
@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
  // The header search box's "Semantic search" item sends other pages here with
  // ?openSemantic=1, because the semantic search popup only exists on this page.
  if (new URLSearchParams(window.location.search).get('openSemantic') === '1') {
    var semBtn = document.getElementById('openSemanticSearchBtn');
    if (semBtn) { semBtn.click(); }
  }

  // Semantic modal: query expansion preview
  var semQueryInput = document.getElementById('semantic-query');
  var semToggle = document.getElementById('semantic-toggle');
  var semPreview = document.getElementById('semantic-expansion-preview');
  var semPreviewContent = document.getElementById('semantic-preview-content');
  var semDebounce = null;

  function updateExpansionPreview() {
    if (!semQueryInput || !semToggle || !semPreview || !semPreviewContent) return;
    var query = semQueryInput.value.trim();
    var enabled = semToggle.checked;

    if (!query || !enabled) {
      semPreview.classList.add('browse-hidden');
      return;
    }

    semPreview.classList.remove('browse-hidden');
    semPreviewContent.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Loading expansions...';

    fetch('{{ route("semantic-search.testExpand") }}?query=' + encodeURIComponent(query))
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success && data.expansions && Object.keys(data.expansions).length > 0) {
          var html = '';
          for (var term in data.expansions) {
            html += '<div class="mb-2"><strong>' + escapeHtml(term) + '</strong> <i class="fas fa-arrow-right text-muted mx-1"></i> ';
            html += data.expansions[term].map(function(s) {
              return '<span class="badge bg-secondary me-1">' + escapeHtml(s) + '</span>';
            }).join('');
            html += '</div>';
          }
          semPreviewContent.innerHTML = html;
        } else {
          semPreviewContent.innerHTML = '<span class="text-muted">No expansions found for this query.</span>';
        }
      })
      .catch(function() {
        semPreviewContent.innerHTML = '<span class="text-danger">Error loading expansions.</span>';
      });
  }

  function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  if (semQueryInput) {
    semQueryInput.addEventListener('input', function() {
      clearTimeout(semDebounce);
      semDebounce = setTimeout(updateExpansionPreview, 500);
    });
  }
  if (semToggle) {
    semToggle.addEventListener('change', updateExpansionPreview);
  }

  // Table column resize
  document.querySelectorAll('.browse-table th .resize-handle').forEach(function(handle) {
    var startX, startWidth, th;
    handle.addEventListener('mousedown', function(e) {
      th = handle.parentElement;
      startX = e.pageX;
      startWidth = th.offsetWidth;
      document.addEventListener('mousemove', onMouseMove);
      document.addEventListener('mouseup', onMouseUp);
      e.preventDefault();
    });
    function onMouseMove(e) {
      if (th) {
        th.style.width = (startWidth + e.pageX - startX) + 'px';
      }
    }
    function onMouseUp() {
      document.removeEventListener('mousemove', onMouseMove);
      document.removeEventListener('mouseup', onMouseUp);
      th = null;
    }
  });
});
</script>
@endpush

@endsection

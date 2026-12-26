@extends('theme::layouts.1col')

@section('title', $term->name ?? 'Term')
@section('body-class', 'view term')

@section('content')
  @include('ahg-ric::_view-switch', ['standard' => 'SKOS', 'entityType' => 'term', 'objectId' => $term->id])

  @if(\AhgRic\Services\RicViewModeService::isRic('term', $term->id))
    @include('ahg-ric::_ric-view-term', ['term' => $term])

    {{-- Action buttons for RiC view --}}
    @auth
    @php
      $canUpdate = \AhgCore\Services\AclService::check($term, 'update');
      $canDelete = \AhgCore\Services\AclService::check($term, 'delete');
      $canCreate = \AhgCore\Services\AclService::check($term, 'create');
      $isAdmin   = $canUpdate;
    @endphp
    @if($canUpdate || $canDelete || $canCreate)
    <section class="actions mt-3">
      <ul class="nav gap-2">
        @if($canUpdate)<li><a href="{{ route('term.edit', $term->slug) }}" class="btn atom-btn-outline-light">{{ __('Edit') }}</a></li>@endif
        @if($canDelete)<li><a href="{{ route('term.confirmDelete', $term->slug) }}" class="btn atom-btn-outline-danger">{{ __('Delete') }}</a></li>@endif
        @if($canCreate)<li><a href="{{ route('term.create', ['taxonomy' => $term->taxonomy_id, 'parent' => $term->slug]) }}" class="btn atom-btn-outline-light">{{ __('Add new') }}</a></li>@endif
      </ul>
    </section>
    @endif
    @endauth
  @else

  <div class="row">
    {{-- LEFT SIDEBAR --}}
    <div class="col-md-3">

      {{-- Browse taxonomy: collapsible heading with 3 tabs --}}
      <h2 class="d-grid">
        <button class="btn btn-lg atom-btn-white text-wrap" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-treeview" aria-expanded="true">
          {{ __('Browse :taxonomy:', ['taxonomy' => $taxonomyName]) }}
        </button>
      </h2>

      <div class="collapse show" id="collapse-treeview">
        {{-- Tab navigation --}}
        <ul class="nav nav-tabs border-0" id="treeview-menu" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active" id="treeview-tab" data-bs-toggle="tab" data-bs-target="#treeview-pane" type="button" role="tab">{{ __('Treeview') }}</button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="list-tab" data-bs-toggle="tab" data-bs-target="#list-pane" type="button" role="tab">{{ __('List') }}</button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="search-tab" data-bs-toggle="tab" data-bs-target="#search-pane" type="button" role="tab">{{ __('Search') }}</button>
          </li>
        </ul>

        <div class="tab-content mb-3" id="treeview-content">

          {{-- TAB 1: Treeview - full ancestor chain + siblings + current + children --}}
          <div class="tab-pane fade show active" id="treeview-pane" role="tabpanel">
            <ul class="list-group rounded-0" style="max-height:500px;overflow-y:auto;">
              {{-- Ancestor chain (excluding root) --}}
              @foreach($breadcrumb as $i => $ancestor)
                <a href="{{ route('term.show', $ancestor->slug) }}" class="list-group-item list-group-item-action py-2" style="white-space:normal;padding-left:{{ ($i * 16) + 8 }}px;">
                  <i class="fas fa-caret-down text-muted me-1"></i>{{ $ancestor->name }}
                </a>
              @endforeach

              @php $depth = $breadcrumb->count(); @endphp

              {{-- Siblings (other children of the same parent). Capped in the
                   controller at $treeMax - some taxonomies are extremely wide
                   (one real root has 558,715 direct children) and drawing them
                   all exhausted the memory limit. --}}
              @foreach($siblings as $sib)
                <a href="{{ route('term.show', $sib->slug) }}" class="list-group-item list-group-item-action py-2" style="white-space:normal;padding-left:{{ ($depth * 16) + 8 }}px;">
                  @if($sib->child_count > 0)
                    <i class="fas fa-caret-right text-muted me-1"></i>
                  @else
                    <i class="fas fa-circle text-muted me-1" style="font-size:.4em;vertical-align:middle;"></i>
                  @endif
                  {{ $sib->name }}
                </a>
              @endforeach
              @if($siblingsTotal > $siblings->count())
                @php
                  // When the level is too wide to draw at all, the tree shows the
                  // size of the level rather than an arbitrary alphabetical slice.
                  $siblingsShown = $siblings->count();
                  $siblingsMore  = number_format($siblingsTotal - $siblingsShown);
                @endphp
                <span class="list-group-item text-muted small" style="padding-left:{{ ($depth * 16) + 8 }}px;">
                  @if($siblingsShown === 0)
                    {{ __('This level has :count terms - too many to list here. Use the List tab.', ['count' => $siblingsMore]) }}
                  @else
                    {{ __('... and :count more at this level', ['count' => $siblingsMore]) }}
                  @endif
                </span>
              @endif

              {{-- Current term (active) --}}
              <div class="list-group-item active py-2" style="padding-left:{{ ($depth * 16) + 8 }}px;">
                @if($narrowerTotal > 0)
                  <i class="fas fa-caret-down me-1"></i>
                @else
                  <i class="fas fa-circle me-1" style="font-size:.4em;vertical-align:middle;"></i>
                @endif
                <strong>{{ $term->name }}</strong>
              </div>

              {{-- Children of current --}}
              @foreach($narrowerTerms as $nt)
                <a href="{{ route('term.show', $nt->slug) }}" class="list-group-item list-group-item-action py-2" style="white-space:normal;padding-left:{{ (($depth + 1) * 16) + 8 }}px;">
                  @if($nt->child_count > 0)
                    <i class="fas fa-caret-right text-muted me-1"></i>
                  @else
                    <i class="fas fa-circle text-muted me-1" style="font-size:.4em;vertical-align:middle;"></i>
                  @endif
                  {{ $nt->name }}
                </a>
              @endforeach
              @if($narrowerTotal > $narrowerTerms->count())
                @php $narrowerMore = number_format($narrowerTotal - $narrowerTerms->count()); @endphp
                <a href="#" class="list-group-item list-group-item-action text-muted small" style="padding-left:{{ (($depth + 1) * 16) + 8 }}px;" onclick="event.preventDefault();document.getElementById('list-tab').click();">{{ __('... and :count more in List tab', ['count' => $narrowerMore]) }}</a>
              @endif
            </ul>
          </div>

          {{-- TAB 2: List (alphabetical, paginated) --}}
          <div class="tab-pane fade" id="list-pane" role="tabpanel">
            <div class="list-group list-group-flush rounded-0 border" style="max-height:400px;overflow-y:auto;">
              @foreach($listTerms as $lt)
                <a href="{{ route('term.show', $lt->slug) }}" class="list-group-item list-group-item-action py-2 {{ $lt->id == $term->id ? 'active' : '' }}" style="white-space:normal;word-wrap:break-word;">
                  {{ $lt->name }}
                </a>
              @endforeach
            </div>
            @if($listLastPage > 1)
              <nav class="p-2 bg-white border border-top-0">
                <p class="text-center mb-1 small text-muted">{{ __('Page :page of :last (:count terms)', ['page' => $listPage, 'last' => $listLastPage, 'count' => number_format($listTotal)]) }}</p>
                <ul class="pagination pagination-sm justify-content-center mb-0">
                  <li class="page-item {{ $listPage <= 1 ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ request()->fullUrlWithQuery(['listPage' => $listPage - 1]) }}">{{ __('Previous') }}</a>
                  </li>
                  <li class="page-item {{ $listPage >= $listLastPage ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ request()->fullUrlWithQuery(['listPage' => $listPage + 1]) }}">{{ __('Next') }}</a>
                  </li>
                </ul>
              </nav>
            @endif
          </div>

          {{-- TAB 3: Search --}}
          <div class="tab-pane fade" id="search-pane" role="tabpanel">
            <form method="get" role="search" class="p-2 bg-white border" action="{{ route('term.browse', ['taxonomy' => $term->taxonomy_id]) }}">
              <div class="input-group">
                <button class="btn atom-btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                  <i class="fas fa-cog"></i>
                </button>
                <div class="dropdown-menu mt-2">
                  <div class="px-3 py-2">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="queryField" id="qf-all" value="allLabels" checked>
                      <label class="form-check-label" for="qf-all">{{ __('All labels') }}</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="queryField" id="qf-preferred" value="preferredLabel">
                      <label class="form-check-label" for="qf-preferred">{{ __('Preferred label') }}</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="queryField" id="qf-usefor" value="useForLabels">
                      <label class="form-check-label" for="qf-usefor">{{ __('Use for labels') }}</label>
                    </div>
                  </div>
                </div>
                <input type="text" name="subquery" class="form-control" placeholder="Search {{ strtolower($taxonomyName) }}..." required>
                <input type="hidden" name="taxonomy" value="{{ $term->taxonomy_id }}">
                <button class="btn atom-btn-white" type="submit"><i class="fas fa-search"></i></button>
              </div>
            </form>
          </div>

        </div>
      </div>

    </div>

    {{-- MAIN CONTENT --}}
    <div class="col-md-6">

      {{-- Title --}}
      <h1>{{ $term->name }}</h1>

      {{-- #1388 P1.5 - community-protocol provenance badge (TK/BC label + access condition + region). --}}
      @if($termProtocol ?? null)
        @php
          $tp = $termProtocol;
          $famLabel = ['tk' => 'TK', 'bc' => 'BC'][$tp->label_family ?? ''] ?? strtoupper($tp->label_family ?? '');
          $condLabels = [
            'open' => 'Open', 'attribution' => 'Attribution', 'non_commercial' => 'Non-commercial',
            'community_voice' => 'Community voice', 'seasonal' => 'Seasonal', 'gendered' => 'Gendered',
            'restricted' => 'Restricted', 'sacred_secret' => 'Sacred / secret',
          ];
          $cond = $tp->access_condition ?? 'open';
          $restricted = in_array($cond, ['sacred_secret', 'restricted', 'gendered', 'seasonal', 'community_voice'], true);
          // #1388 P1.5 - prefer the canonical Local Contexts label name over the raw
          // code when ahg-icip resolves it; fall back to "TK Label - <code>".
          $meta = $termProtocolLabel ?? null;
          $labelName = $meta->name ?? ($famLabel ? trim($famLabel.' Label'.($tp->label_code ? ' - '.$tp->label_code : '')) : '');
          $condText = $condLabels[$cond] ?? ucfirst(str_replace('_', ' ', $cond));
          $badgeText = $labelName ? $labelName.' · '.$condText : $condText;
          $tooltip = $meta->description ?? ('Community access protocol (#1388) - Traditional Knowledge / Biocultural labelling');
          $lcUrl = $meta->local_contexts_url ?? null;
        @endphp
        <div class="mb-3">
          <span class="badge {{ $restricted ? 'bg-danger' : 'bg-info text-dark' }}" title="{{ $tooltip }}">
            <i class="fas fa-hands-helping me-1"></i>{{ $badgeText }}
          </span>
          @if($lcUrl)
            <a href="{{ $lcUrl }}" target="_blank" rel="noopener" class="small ms-1" title="{{ __('Local Contexts label definition') }}"><i class="fas fa-external-link-alt"></i></a>
          @endif
          @if($tp->region_module)
            <span class="badge bg-secondary">{{ ucwords(str_replace('_', ' ', $tp->region_module)) }}</span>
          @endif
          @if($termProtocolOwner ?? null)
            <span class="badge bg-light text-dark border" title="{{ __('Owning community') }}"><i class="fas fa-users me-1"></i>{{ $termProtocolOwner }}</span>
          @endif
        </div>
      @endif

      {{-- #3 Navigate Related tabs --}}
      <nav>
        <ul class="nav nav-pills mb-3 d-flex gap-2">
          <li class="nav-item">
            <a class="btn atom-btn-white active-primary text-wrap active" href="{{ route('term.show', $term->slug) }}">
              {{ __('Related :label (:count)', ['label' => config('app.ui_label_informationobject', __('Archival description')), 'count' => number_format($relatedDescriptionsCount)]) }}
            </a>
          </li>
          <li class="nav-item">
            <a class="btn atom-btn-white active-primary text-wrap" href="{{ route('term.show', ['slug' => $term->slug, 'view' => 'actors']) }}">
              {{ __('Related :label (:count)', ['label' => config('app.ui_label_actor', __('Authority record')), 'count' => number_format($relatedActorCount)]) }}
            </a>
          </li>
        </ul>
      </nav>

      {{-- Breadcrumb --}}
      @if($breadcrumb->isNotEmpty())
        <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('term.browse', ['taxonomy' => $term->taxonomy_id]) }}">{{ $taxonomyName }}</a></li>
            @foreach($breadcrumb as $ancestor)
              <li class="breadcrumb-item"><a href="{{ route('term.show', $ancestor->slug) }}">{{ $ancestor->name }}</a></li>
            @endforeach
            <li class="breadcrumb-item active">{{ $term->name }}</li>
          </ol>
        </nav>
      @endif

      {{-- ===== {{ __('Elements area') }} ===== --}}
      <section class="border-bottom mb-3">
        <h2 class="h5 mb-0 atom-section-header">
          <div class="d-flex p-3 border-bottom text-primary">
            {{ __('Elements area') }}
            @auth
              @if(\AhgCore\Services\AclService::check($term, 'update'))
              <a href="{{ route('term.edit', $term->slug) }}" class="ms-auto text-primary opacity-75" style="font-size:.75rem;" title="{{ __('Edit') }}"><i class="fas fa-pencil-alt"></i></a>
              @endif
            @endauth
          </div>
        </h2>
        <div>
          <div class="field row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Taxonomy') }}</h3>
            <div class="col-9 p-2"><a href="{{ route('term.browse', ['taxonomy' => $term->taxonomy_id]) }}">{{ $taxonomyName }}</a></div>
          </div>
          {{-- heratio#1847: a place has names over time, a dated hierarchy, coordinates and an authority link. --}}
          @if((int) $term->taxonomy_id === \AhgTermTaxonomy\Services\PlaceService::PLACE_TAXONOMY)
            <div class="field row g-0">
              <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Place') }}</h3>
              <div class="col-9 p-2"><a href="{{ route('term.place', $term->slug) }}">{{ __('Names over time, hierarchy, coordinates and authority link') }}</a></div>
            </div>
          @endif
          @if($term->code ?? null)
            <div class="field row g-0">
              <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Code') }}</h3>
              <div class="col-9 p-2">
                <code>{{ $term->code }}</code>
              </div>
            </div>
          @endif
          @if($scopeNote && $scopeNote->content)
            <div class="field row g-0">
              <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Scope note(s)') }}</h3>
              <div class="col-9 p-2">{!! nl2br(e($scopeNote->content)) !!}</div>
            </div>
          @endif
          @if(!empty($sourceNotes))
            <div class="field row g-0">
              <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Source note(s)') }}</h3>
              <div class="col-9 p-2">@foreach($sourceNotes as $note)<p class="mb-1">{{ $note }}</p>@endforeach</div>
            </div>
          @endif
          @if(!empty($displayNotes))
            <div class="field row g-0">
              <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Display note(s)') }}</h3>
              <div class="col-9 p-2">@foreach($displayNotes as $note)<p class="mb-1">{{ $note }}</p>@endforeach</div>
            </div>
          @endif
          <div class="field row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Hierarchical terms') }}</h3>
            <div class="col-9 p-2">
              @if($broaderTerm)
                <div class="mb-1">{{ $term->name }}: <strong>{{ __('BT') }}</strong> <a href="{{ route('term.show', $broaderTerm->slug) }}">{{ $broaderTerm->name }}</a></div>
              @endif
              @foreach($narrowerTerms as $nt)
                <div class="mb-1">{{ $term->name }}: <strong>{{ __('NT') }}</strong> <a href="{{ route('term.show', $nt->slug) }}">{{ $nt->name }}</a></div>
              @endforeach
              @if($narrowerTotal > $narrowerTerms->count())
                @php $ntMore = number_format($narrowerTotal - $narrowerTerms->count()); @endphp
                <div class="mb-1 text-muted small">{{ __('... and :count more narrower terms', ['count' => $ntMore]) }}</div>
              @endif
            </div>
          </div>
          @if(!empty($useFor))
            <div class="field row g-0">
              <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Equivalent terms') }}</h3>
              <div class="col-9 p-2">@foreach($useFor as $uf)<div class="mb-1">{{ $term->name }}: <strong>{{ __('UF') }}</strong> {{ $uf }}</div>@endforeach</div>
            </div>
          @endif
          @include('ahg-term-taxonomy::partials.community-term')
          @if($converseTerm)
            <div class="field row g-0">
              <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Converse term') }}</h3>
              <div class="col-9 p-2"><a href="{{ route('term.show', $converseTerm->slug) }}">{{ $converseTerm->name }}</a></div>
            </div>
          @endif
          @if($associatedTerms->isNotEmpty())
            <div class="field row g-0">
              <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Associated terms') }}</h3>
              <div class="col-9 p-2">@foreach($associatedTerms as $rt)<div class="mb-1">{{ $term->name }}: <strong>{{ __('RT') }}</strong> <a href="{{ route('term.show', $rt->slug) }}">{{ $rt->name }}</a></div>@endforeach</div>
            </div>
          @endif
        </div>
      </section>

      {{-- Admin area --}}
      @auth
        @if(auth()->user()->is_admin && $term->source_culture)
          <section class="border-bottom mb-3" id="adminArea">
            <h2 class="h5 mb-0 atom-section-header">
              <div class="d-flex p-3 border-bottom text-primary">
                {{ __('Administration area') }}
              </div>
            </h2>
            <div>
              <div class="field row g-0">
                <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Source language') }}</h3>
                <div class="col-9 p-2">
                  @php
                    $displayLang = function_exists('locale_get_display_language')
                      ? locale_get_display_language($term->source_culture, app()->getLocale())
                      : $term->source_culture;
                  @endphp
                  {{ $displayLang }}
                </div>
              </div>
            </div>
          </section>
        @endif
      @endauth

      {{-- Action buttons - between term details and related results --}}
      @auth
      @php $isAdmin = \AhgCore\Services\AclService::check($term, 'update'); @endphp
      @if($isAdmin)
      <section class="actions mt-3 mb-3">
        <ul class="nav gap-2">
          <li><a href="{{ route('term.edit', $term->slug) }}" class="btn atom-btn-outline-light">{{ __('Edit') }}</a></li>
          <li><a href="{{ route('term.confirmDelete', $term->slug) }}" class="btn atom-btn-outline-danger">{{ __('Delete') }}</a></li>
          <li><a href="{{ route('term.create', ['taxonomy' => $term->taxonomy_id, 'parent' => $term->slug]) }}" class="btn atom-btn-outline-light">{{ __('Add new') }}</a></li>
        </ul>
      </section>
      @endif
      @endauth

      {{-- ===== Related archival descriptions ===== --}}
      <h1>{{ __(':count :label results for :term', ['count' => number_format($totalRelated), 'label' => config('app.ui_label_informationobject', __('Archival description')), 'term' => $term->name]) }}</h1>

      {{-- #22 Only direct filter --}}
      @if($onlyDirect)
        <div class="d-flex flex-wrap gap-2 mb-2">
          @php $removeParams = request()->except(['onlyDirect', 'page']); @endphp
          <a href="{{ route('term.show', array_merge(['slug' => $term->slug], $removeParams)) }}" class="btn btn-sm atom-btn-white filter-tag d-flex align-items-center">
            <span class="visually-hidden">{{ __('Remove filter:') }}</span>
            <span class="text-truncate">{{ __('Only results directly related') }}</span>
            <i class="fas fa-times ms-2"></i>
          </a>
        </div>
      @elseif($directCount < $totalRelated && $directCount > 0)
        <div class="d-grid d-sm-flex gap-2 align-items-center p-3 border-bottom mb-2">
          {{ __(':count results directly related', ['count' => number_format($directCount)]) }}
          <a class="btn btn-sm atom-btn-white ms-auto text-wrap" href="{{ request()->fullUrlWithQuery(['onlyDirect' => 1, 'page' => 1]) }}">
            <i class="fas fa-search me-1"></i>{{ __('Exclude narrower terms') }}
          </a>
        </div>
      @endif

      {{-- Sort options --}}
      <div class="d-flex flex-wrap gap-2 ms-auto mb-3">
        @foreach(['lastUpdated' => 'Date modified', 'alphabetic' => 'Title', 'referenceCode' => 'Reference code', 'date' => 'Start date'] as $sortKey => $sortLabel)
          <a href="{{ request()->fullUrlWithQuery(['sort' => $sortKey, 'page' => 1]) }}" class="btn btn-sm {{ $sort === $sortKey ? 'atom-btn-white' : 'atom-btn-white' }}">{{ $sortLabel }}</a>
        @endforeach
      </div>

      {{-- Results table --}}
      @if($relatedDescriptions->isNotEmpty())
        @foreach($relatedDescriptions as $desc)
          <article class="search-result row g-0 p-3 border-bottom">
            <div class="col-12 col-lg-2 pb-2 pb-lg-0 pe-lg-3">
              <a href="{{ url('/' . $desc->slug) }}">
                @if($desc->thumbnail)
                  <img src="{{ $desc->thumbnail }}" alt="{{ $desc->title ?: '' }}" class="img-thumbnail" style="max-height:80px;">
                @else
                  <img src="/generic-icons/blank.png" alt="" class="img-thumbnail" style="max-height:80px;">
                @endif
              </a>
            </div>
            <div class="col-12 col-lg-10 d-flex flex-column gap-1">
              <a href="{{ url('/' . $desc->slug) }}" class="h5 mb-0 text-truncate">{{ $desc->title ?: '[Untitled]' }}</a>
              <div class="d-flex flex-wrap">
                @if($desc->identifier)
                  <span class="text-primary">{{ $desc->identifier }}</span>
                @endif
                @if($desc->levelName ?? null)
                  @if($desc->identifier) <span class="text-muted mx-2">&middot;</span> @endif
                  <span class="text-muted">{{ $desc->levelName }}</span>
                @endif
                @if($desc->dateDisplay ?? null)
                  <span class="text-muted mx-2">&middot;</span>
                  <span class="text-muted">{{ $desc->dateDisplay }}</span>
                @endif
              </div>
              @if($desc->scope_and_content ?? null)
                <span class="text-muted small">{{ Str::limit(strip_tags($desc->scope_and_content), 150) }}</span>
              @endif
              @if($desc->creatorName ?? null)
                <span class="text-muted small"><i class="fas fa-user me-1"></i>{{ $desc->creatorName }}</span>
              @endif
            </div>
          </article>
        @endforeach
        @if($lastPage > 1)
          <nav><ul class="pagination pagination-sm justify-content-center">
            <li class="page-item {{ $page <= 1 ? 'disabled' : '' }}"><a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">{{ __('Previous') }}</a></li>
            @for($i = max(1, $page - 2); $i <= min($lastPage, $page + 2); $i++)
              <li class="page-item {{ $i == $page ? 'active' : '' }}"><a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $i]) }}">{{ $i }}</a></li>
            @endfor
            <li class="page-item {{ $page >= $lastPage ? 'disabled' : '' }}"><a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">{{ __('Next') }}</a></li>
          </ul></nav>
        @endif
      @else
        <p class="text-muted">{{ __('No related archival descriptions.') }}</p>
      @endif

    </div>

    {{-- RIGHT SIDEBAR --}}
    <div class="col-md-3">
      {{-- #34-35 SKOS Import/Export --}}
      @auth
        <h4 class="h5 mb-2">{{ __('Import') }}</h4>
        <ul class="list-unstyled">
          <li><a href="{{ route('term.import.skos', ['taxonomy' => $term->taxonomy_id]) }}"><i class="fas fa-download me-1"></i>SKOS</a></li>
        </ul>
      @endauth
      <h4 class="h5 mb-2">{{ __('Export') }}</h4>
      <ul class="list-unstyled">
        <li><a href="{{ route('term.export.skos', ['taxonomy' => $term->taxonomy_id]) }}"><i class="fas fa-upload me-1"></i>SKOS</a></li>
        @if(Route::has('term.export.skos.rdfxml'))
          <li><a href="{{ route('term.export.skos.rdfxml', ['taxonomy' => $term->taxonomy_id]) }}"><i class="fas fa-file-code me-1"></i>RDF/XML</a></li>
        @endif
        @if(Route::has('term.export.skos.turtle'))
          <li><a href="{{ route('term.export.skos.turtle', ['taxonomy' => $term->taxonomy_id]) }}"><i class="fas fa-file-alt me-1"></i>{{ __('Turtle (.ttl)') }}</a></li>
        @endif
        @if(Route::has('term.export.skos.ntriples'))
          <li><a href="{{ route('term.export.skos.ntriples', ['taxonomy' => $term->taxonomy_id]) }}"><i class="fas fa-file-alt me-1"></i>{{ __('N-Triples (.nt)') }}</a></li>
        @endif
        @if(Route::has('term.export.skos.jsonld'))
          <li><a href="{{ route('term.export.skos.jsonld', ['taxonomy' => $term->taxonomy_id]) }}"><i class="fas fa-code me-1"></i>JSON-LD</a></li>
        @endif
      </ul>

      <h4 class="h5 mb-2">{{ __('Results') }}</h4>
      <ul class="list-unstyled"><li>{{ number_format($relatedDescriptionsCount) }}</li></ul>

      @if($broaderTerm)
        <h4 class="h5 mb-2">{{ __('Broader term') }}</h4>
        <ul class="list-unstyled"><li><a href="{{ route('term.show', $broaderTerm->slug) }}">{{ $broaderTerm->name }}</a></li></ul>
      @endif

      <h4 class="h5 mb-2">{{ __('No. narrower terms') }}</h4>
      <ul class="list-unstyled"><li>{{ $narrowerCount }}</li></ul>

      @if($associatedTerms->isNotEmpty())
        <h4 class="h5 mb-2">{{ __('Related terms') }}</h4>
        <ul class="list-unstyled">
          @foreach($associatedTerms as $rt)
            <li><a href="{{ route('term.show', $rt->slug) }}">{{ $rt->name }}</a></li>
          @endforeach
        </ul>
      @endif

      {{-- Facet panels: co-occurring terms per taxonomy, cached in TermService::relatedFacets() --}}
      @foreach(\AhgTermTaxonomy\Services\TermService::FACET_TAXONOMIES as $facetTaxonomyId => $facetLabel)
        @if(!empty($facetPanels[$facetTaxonomyId] ?? []))
          <h4 class="h5 mb-2">{{ __($facetLabel) }}</h4>
          <ul class="list-unstyled">
            @foreach($facetPanels[$facetTaxonomyId] as $ft)
              <li><a href="{{ route('term.show', $ft->slug) }}">{{ $ft->name }}</a> <span class="text-muted">({{ $ft->cnt }})</span></li>
            @endforeach
          </ul>
        @endif
      @endforeach
    </div>
  </div>

  @if(class_exists(\AhgRic\Controllers\RicEntityController::class))
    @include('ahg-ric::_ric-entities-panel', ['record' => $term, 'recordType' => 'term'])
  @endif
  @endif {{-- end heratio/ric view mode --}}

  {{-- RiC Context Sidebar --}}
  @include('ahg-ric::_context-sidebar', ['resourceId' => $term->id])

  {{-- RiC Explorer Panel --}}
  @include('ahg-ric::_ric-panel', ['resourceId' => $term->id])
@endsection

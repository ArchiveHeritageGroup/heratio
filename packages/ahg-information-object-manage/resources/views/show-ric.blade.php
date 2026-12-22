{{--
  ============================================================================
  Heratio archival-record show template - RiC-O (Records in Contexts, ICA).
  #1425. Selected per-record when information_object.display_standard_id -> the
  taxonomy-70 term code 'ric' (SettingHelper::resolveObjectTemplateView).

  Receives the standard show() view data plus $ricEnt - the RiC-O JSON-LD from
  AhgRic\Services\RicSerializationService::serializeRecord(), or null when the
  engine is absent (in which case the JSON-LD panel is simply omitted).
  ============================================================================
--}}
@extends('theme::layouts.3col')

@section('title', ($io->title ?? config('app.ui_label_informationobject', 'Archival description')))
@section('body-class', 'view informationobject template-ric')

@section('sidebar')
  @include('ahg-menu-manage::_static-pages-menu')
  @include('ahg-information-object-manage::partials._treeview', ['io' => $io])
@endsection

@section('title-block')
  <div class="d-flex flex-column">
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="badge bg-secondary">{{ __('RiC-O') }}</span>
      <span class="text-muted small">{{ __('Described per Records in Contexts (RiC-O 1.0, International Council on Archives)') }}</span>
    </div>
    <h1 class="h3 mb-0">{{ $io->title ?? __('Untitled record') }}</h1>
    @if($levelName)<small class="text-muted">{{ $levelName }} <span class="text-muted">· {{ $ricEnt['rico:type'] ?? __('Record') }}</span></small>@endif
  </div>
@endsection

@section('before-content')
  @include('ahg-information-object-manage::partials._redaction-overlay')
  @include('ahg-information-object-manage::partials._digital-object-viewer')
@endsection

@section('content')

  @include('ahg-ric::_view-switch', ['standard' => 'RiC', 'entityType' => 'information_object', 'objectId' => $io->id])

  @php
    $ricRow = function ($label, $ric, $value) {
        if (!$value) { return; }
        echo '<div class="field text-break row g-0">';
        echo '<h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">'.e(__($label)).' <span class="d-block small text-muted">'.e($ric).'</span></h3>';
        echo '<div class="col-9 p-2">'.nl2br(e($value)).'</div>';
        echo '</div>';
    };
  @endphp

  {{-- ===== Record identity ===== --}}
  <section class="border-bottom">
    <h2 class="h6 mb-0 py-2 px-3" style="background-color:var(--ahg-card-header-bg,#005837);color:var(--ahg-card-header-text,#fff);">{{ __('Record identity') }}</h2>
    @php
      $ricRow('Identifier', 'rico:identifier', $io->identifier ?? null);
      $ricRow('Title', 'rico:title', $io->title ?? null);
    @endphp
    @if($levelName)
      <div class="field text-break row g-0">
        <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('RecordSet type') }} <span class="d-block small text-muted">{{ __('rico:hasRecordSetType') }}</span></h3>
        <div class="col-9 p-2">{{ $levelName }}</div>
      </div>
    @endif
    @if($repository)
      <div class="field text-break row g-0">
        <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Holder') }} <span class="d-block small text-muted">{{ __('rico:hasOrHadHolder') }}</span></h3>
        <div class="col-9 p-2"><a href="{{ route('repository.show', $repository->slug ?? '') }}">{{ $repository->authorized_form_of_name ?? $repository->name ?? '' }}</a></div>
      </div>
    @endif
    @if(isset($events) && $events->isNotEmpty())
      <div class="field text-break row g-0">
        <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Dates') }} <span class="d-block small text-muted">{{ __('openricx:hasDateRangeSet') }}</span></h3>
        <div class="col-9 p-2"><ul class="m-0 ms-1 ps-3">
          @foreach($events as $event)
            <li>{{ $event->date_display ?? '' }}@if(!$event->date_display && ($event->start_date || $event->end_date)) ({{ $event->start_date ?? '?' }} - {{ $event->end_date ?? '?' }})@endif</li>
          @endforeach
        </ul></div>
      </div>
    @endif
    @if(isset($creators) && $creators->isNotEmpty())
      <div class="field text-break row g-0">
        <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Creator(s)') }} <span class="d-block small text-muted">{{ __('rico:hasCreator') }}</span></h3>
        <div class="col-9 p-2"><ul class="m-0 ms-1 ps-3">
          @foreach($creators as $creator)
            <li><a href="{{ route('actor.show', $creator->slug ?? '') }}">{{ $creator->authorized_form_of_name ?? '' }}</a></li>
          @endforeach
        </ul></div>
      </div>
    @endif
  </section>

  {{-- ===== Content and structure ===== --}}
  @if($io->scope_and_content || $io->arrangement || $io->extent_and_medium || $io->archival_history || $io->acquisition || ($io->appraisal ?? null) || ($io->accruals ?? null))
    <section class="border-bottom">
      <h2 class="h6 mb-0 py-2 px-3" style="background-color:var(--ahg-card-header-bg,#005837);color:var(--ahg-card-header-text,#fff);">{{ __('Content and structure') }}</h2>
      @php
        $ricRow('Scope and content', 'rico:scopeAndContent', $io->scope_and_content ?? null);
        $ricRow('Extent and medium', 'rico:hasExtent', $io->extent_and_medium ?? null);
        $ricRow('Arrangement', 'rico:structure', $io->arrangement ?? null);
        $ricRow('Archival / custodial history', 'rico:history', $io->archival_history ?? null);
        $ricRow('Immediate source of acquisition', 'rico:isOrWasAffectedBy', $io->acquisition ?? null);
        $ricRow('Appraisal, destruction and scheduling', 'openricx:hasAppraisalInformation', $io->appraisal ?? null);
        $ricRow('Accruals', 'rico:accruals', $io->accruals ?? null);
      @endphp
    </section>
  @endif

  {{-- ===== Conditions of access and use ===== --}}
  @if($io->access_conditions || $io->reproduction_conditions || $io->physical_characteristics || $io->finding_aids)
    <section class="border-bottom">
      <h2 class="h6 mb-0 py-2 px-3" style="background-color:var(--ahg-card-header-bg,#005837);color:var(--ahg-card-header-text,#fff);">{{ __('Conditions of access and use') }}</h2>
      @php
        $ricRow('Conditions governing access', 'rico:conditionsOfAccess', $io->access_conditions ?? null);
        $ricRow('Conditions governing reproduction', 'rico:conditionsOfUse', $io->reproduction_conditions ?? null);
        $ricRow('Physical characteristics', 'rico:physicalCharacteristicsNote', $io->physical_characteristics ?? null);
        $ricRow('Finding aids', 'rico:isOrWasDescribedBy', $io->finding_aids ?? null);
      @endphp
    </section>
  @endif

  {{-- ===== Related materials ===== --}}
  @if($io->location_of_originals || $io->location_of_copies || $io->related_units_of_description)
    <section class="border-bottom">
      <h2 class="h6 mb-0 py-2 px-3" style="background-color:var(--ahg-card-header-bg,#005837);color:var(--ahg-card-header-text,#fff);">{{ __('Related materials') }}</h2>
      @php
        $ricRow('Existence and location of originals', 'rico:hasOrHadLocation', $io->location_of_originals ?? null);
        $ricRow('Existence and location of copies', 'rico:hasCopy', $io->location_of_copies ?? null);
        $ricRow('Related units of description', 'rico:isRelatedTo', $io->related_units_of_description ?? null);
      @endphp
    </section>
  @endif

  {{-- ===== Access points ===== --}}
  @if((isset($subjects) && $subjects->isNotEmpty()) || (isset($places) && $places->isNotEmpty()) || (isset($genres) && $genres->isNotEmpty()) || (isset($nameAccessPoints) && $nameAccessPoints->isNotEmpty()))
    <section class="border-bottom">
      <h2 class="h6 mb-0 py-2 px-3" style="background-color:var(--ahg-card-header-bg,#005837);color:var(--ahg-card-header-text,#fff);">{{ __('Access points') }} <span class="small">{{ __('rico:isOrWasSubjectOf / rico:isAssociatedWithPlace') }}</span></h2>
      <div class="p-2">
        @foreach([['Subjects', $subjects ?? collect()], ['Places', $places ?? collect()], ['Genres', $genres ?? collect()]] as [$lbl, $coll])
          @if($coll->isNotEmpty())
            <div class="mb-1"><strong class="small text-muted">{{ __($lbl) }}:</strong> @foreach($coll as $t)<span class="badge bg-secondary">{{ $t->name }}</span> @endforeach</div>
          @endif
        @endforeach
        @if(isset($nameAccessPoints) && $nameAccessPoints->isNotEmpty())
          <div class="mb-1"><strong class="small text-muted">{{ __('Names') }}:</strong> @foreach($nameAccessPoints as $n)<span class="badge bg-info text-dark">{{ $n->authorized_form_of_name ?? $n->name ?? '' }}</span> @endforeach</div>
        @endif
      </div>
    </section>
  @endif

  {{-- heratio#1530: admin-defined custom fields --}}
  @include('ahg-custom-fields::partials._view-fields', ['objectId' => $io->id])

  {{-- ===== Description control ===== --}}
  @if(($io->description_identifier ?? null) || ($io->rules ?? null) || ($io->sources ?? null))
    <section class="border-bottom">
      <h2 class="h6 mb-0 py-2 px-3" style="background-color:var(--ahg-card-header-bg,#005837);color:var(--ahg-card-header-text,#fff);">{{ __('Description control') }}</h2>
      @php
        $ricRow('Description identifier', 'rico:identifier', $io->description_identifier ?? null);
        $ricRow('Rules or conventions', 'rico:isOrWasRegulatedBy', $io->rules ?? null);
        $ricRow('Sources', 'dcterms:source', $io->sources ?? null);
      @endphp
    </section>
  @endif

  {{-- ===== RiC-O linked-data (engine) ===== --}}
  @if($ricEnt)
    <section class="mt-3">
      {{-- #1425: the RiC Explorer graph (2D/3D) for this record - the RiC-O page
           IS the RiC view, so force it on. Plus the tabular entity viewer. --}}
      @includeWhen(view()->exists('ahg-ric::_ric-panel'), 'ahg-ric::_ric-panel', ['resourceId' => $io->id, 'alwaysShow' => true])
      @includeWhen(view()->exists('ahg-ric::_ric-entities-panel'), 'ahg-ric::_ric-entities-panel', ['record' => $io, 'alwaysShow' => true])
      {{-- #1425: RiC-O linked-data download (was an inline JSON-LD text dump).
           Streams from the same serializer via the metadata-export ric route. --}}
      <div class="card mt-3">
        <div class="card-header d-flex align-items-center justify-content-between" style="background:var(--ahg-primary,#10373E);color:#fff;">
          <span><i class="fas fa-project-diagram me-2"></i>{{ __('RiC-O linked data') }}</span>
          <span class="badge bg-light text-dark">{{ $ricEnt['rico:type'] ?? __('Record') }}</span>
        </div>
        <div class="card-body">
          <p class="text-muted small mb-2">{{ __('Download this record as RiC-O (Records in Contexts) linked data.') }}</p>
          <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('ahgmetadataexport.ric.ext', ['ext' => 'jsonld', 'io' => $io->id]) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-download me-1"></i>{{ __('JSON-LD') }}</a>
            <a href="{{ route('ahgmetadataexport.ric.ext', ['ext' => 'ttl', 'io' => $io->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download me-1"></i>{{ __('Turtle') }}</a>
            <a href="{{ route('ahgmetadataexport.ric.ext', ['ext' => 'rdf', 'io' => $io->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download me-1"></i>{{ __('RDF/XML') }}</a>
          </div>
        </div>
      </div>
    </section>
  @endif

  {{-- #1425: same action bar as the ISAD show page (Edit, Add new + per-standard
       child split-button, Duplicate, Move, More, Print), at the bottom. Edit
       routes RiC records back to the RiC-O editor via the standard-edit
       redirect. --}}
  <div class="mt-4">
    @include('ahg-information-object-manage::_actions-bar')
  </div>

@endsection

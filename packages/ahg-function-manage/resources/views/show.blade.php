@extends('theme::layouts.1col')

@section('title', $function->authorized_form_of_name ?? 'Function')
@section('body-class', 'view function')

@section('title-block')
  <h1 id="resource-name">{{ $function->authorized_form_of_name ?: '[Untitled]' }}</h1>

  {{-- Breadcrumb --}}
  <nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('function.browse') }}">{{ __('Functions') }}</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ $function->authorized_form_of_name ?: '[Untitled]' }}</li>
    </ol>
  </nav>
@endsection

@section('content')

  @include('ahg-ric::_view-switch', ['standard' => 'ISDF', 'entityType' => 'function', 'objectId' => $function->id])

  @if(\AhgRic\Services\RicViewModeService::isRic('function', $function->id))
    @include('ahg-ric::_ric-view-function', ['function' => $function])
  @else

  @if(!empty($translations))
    @include('ahg-core::_translation-links')
  @endif

  @php
    $canUpdate = \AhgCore\Services\AclService::check($function, 'update');
    $canDelete = \AhgCore\Services\AclService::check($function, 'delete');
    $canCreate = \AhgCore\Services\AclService::check($function, 'create');
  @endphp

  {{-- ===== Identity area (ISDF 5.1) ===== --}}
  <section class="section border-bottom" id="identityArea">
    <h2 class="h5 mb-0 atom-section-header">
      <div class="d-flex p-3 border-bottom text-primary">
        @if($canUpdate)
          <a href="{{ route('function.edit', $function->slug) }}#identity-collapse" class="text-primary text-decoration-none">{{ __('Identity area') }}</a>
          <a href="{{ route('function.edit', $function->slug) }}#identity-collapse" class="ms-auto text-primary opacity-75" style="font-size:.75rem;" title="{{ __('Edit') }}"><i class="fas fa-pencil-alt"></i></a>
        @else
          {{ __('Identity area') }}
        @endif
      </div>
    </h2>
    <div id="identity-collapse">

      @if($typeName)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Type') }}</h3>
          <div class="col-9 p-2">{{ $typeName }}</div>
        </div>
      @endif

      @if($function->authorized_form_of_name)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Authorized form of name') }}</h3>
          <div class="col-9 p-2">{{ $function->authorized_form_of_name }}</div>
        </div>
      @endif

      @if(isset($parallelNames) && count($parallelNames) > 0)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Parallel form(s) of name') }}</h3>
          <div class="col-9 p-2">
            <ul class="m-0 ms-1 ps-3">
              @foreach($parallelNames as $pn)
                <li>{{ $pn }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif

      @if(isset($otherNames) && count($otherNames) > 0)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Other form(s) of name') }}</h3>
          <div class="col-9 p-2">
            <ul class="m-0 ms-1 ps-3">
              @foreach($otherNames as $on)
                <li>{{ $on }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif

      @if($function->classification)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Classification') }}</h3>
          <div class="col-9 p-2">{{ $function->classification }}</div>
        </div>
      @endif

    </div>
  </section>

  {{-- ===== Context area (ISDF 5.2) ===== --}}
  <section class="section border-bottom" id="contextArea">
    <h2 class="h5 mb-0 atom-section-header">
      <div class="d-flex p-3 border-bottom text-primary">
        @if($canUpdate)
          <a href="{{ route('function.edit', $function->slug) }}#context-collapse" class="text-primary text-decoration-none">{{ __('Context area') }}</a>
          <a href="{{ route('function.edit', $function->slug) }}#context-collapse" class="ms-auto text-primary opacity-75" style="font-size:.75rem;" title="{{ __('Edit') }}"><i class="fas fa-pencil-alt"></i></a>
        @else
          {{ __('Context area') }}
        @endif
      </div>
    </h2>
    <div id="context-collapse">

      @if($function->dates)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Dates') }}</h3>
          <div class="col-9 p-2">{{ $function->dates }}</div>
        </div>
      @endif

      @if($function->description)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Description') }}</h3>
          <div class="col-9 p-2">{!! nl2br(e($function->description)) !!}</div>
        </div>
      @endif

      @if($function->history)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('History') }}</h3>
          <div class="col-9 p-2">{!! nl2br(e($function->history)) !!}</div>
        </div>
      @endif

      @if($function->legislation)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Legislation') }}</h3>
          <div class="col-9 p-2">{!! nl2br(e($function->legislation)) !!}</div>
        </div>
      @endif
      @include('ahg-ric::mandates._linked', ['mandateEntityType' => 'function', 'mandateSlug' => $function->slug])

    </div>
  </section>

  @isset($hub)@include('ahg-function-manage::partials._function-hub')@endisset


  {{-- ===== Relationships area (ISDF 5.3) ===== --}}
  <section class="section border-bottom" id="relationshipsArea">
    <h2 class="h5 mb-0 atom-section-header">
      <div class="d-flex p-3 border-bottom text-primary">
        @if($canUpdate)
          <a href="{{ route('function.edit', $function->slug) }}#relationships-collapse" class="text-primary text-decoration-none">{{ __('Relationships area') }}</a>
          <a href="{{ route('function.edit', $function->slug) }}#relationships-collapse" class="ms-auto text-primary opacity-75" style="font-size:.75rem;" title="{{ __('Edit') }}"><i class="fas fa-pencil-alt"></i></a>
        @else
          {{ __('Relationships area') }}
        @endif
      </div>
    </h2>
    <div id="relationships-collapse">

      {{-- Related functions --}}
      @if(isset($relatedFunctions) && $relatedFunctions->isNotEmpty())
        @foreach($relatedFunctions as $related)
          <div class="field row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Related function') }}</h3>
            <div class="col-9 p-2">
              <div class="ms-2">
                <div class="field row g-0">
                  <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Authorized form of name') }}</h3>
                  <div class="col-8 p-1"><a href="{{ route('function.show', $related->slug) }}">{{ $related->authorized_form_of_name ?: '[Untitled]' }}</a></div>
                </div>
                @if($related->description_identifier ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Identifier') }}</h3>
                    <div class="col-8 p-1">{{ $related->description_identifier }}</div>
                  </div>
                @endif
                @if($related->type_name ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Type') }}</h3>
                    <div class="col-8 p-1">{{ $related->type_name }}</div>
                  </div>
                @endif
                @if($related->relation_type ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Category of relationship') }}</h3>
                    <div class="col-8 p-1">{{ $related->relation_type }}</div>
                  </div>
                @endif
                @if($related->relation_description ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Description of relationship') }}</h3>
                    <div class="col-8 p-1">{!! nl2br(e($related->relation_description)) !!}</div>
                  </div>
                @endif
                @if($related->relation_dates ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Dates of relationship') }}</h3>
                    <div class="col-8 p-1">{{ $related->relation_dates }}</div>
                  </div>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      @endif

      {{-- Related authority records --}}
      @if(isset($relatedActors) && count($relatedActors) > 0)
        @foreach($relatedActors as $actor)
          <div class="field row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Related authority record') }}</h3>
            <div class="col-9 p-2">
              <div class="ms-2">
                <div class="field row g-0">
                  <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Authorized form of name') }}</h3>
                  <div class="col-8 p-1"><a href="{{ route('actor.show', $actor->slug) }}">{{ $actor->authorized_form_of_name ?: '[Untitled]' }}</a></div>
                </div>
                @if($actor->description_identifier ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Identifier') }}</h3>
                    <div class="col-8 p-1">{{ $actor->description_identifier }}</div>
                  </div>
                @endif
                @if($actor->relation_description ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Nature of relationship') }}</h3>
                    <div class="col-8 p-1">{!! nl2br(e($actor->relation_description)) !!}</div>
                  </div>
                @endif
                @if($actor->relation_dates ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Dates of the relationship') }}</h3>
                    <div class="col-8 p-1">{{ $actor->relation_dates }}</div>
                  </div>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      @endif

      {{-- Related resources --}}
      @if(isset($relatedResources) && $relatedResources->isNotEmpty())
        @foreach($relatedResources as $resource)
          <div class="field row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Related resource') }}</h3>
            <div class="col-9 p-2">
              <div class="ms-2">
                <div class="field row g-0">
                  <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Title') }}</h3>
                  <div class="col-8 p-1"><a href="{{ route('informationobject.show', $resource->slug) }}">{{ $resource->title ?: '[Untitled]' }}</a></div>
                </div>
                @if($resource->identifier ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Identifier') }}</h3>
                    <div class="col-8 p-1">{{ $resource->identifier }}</div>
                  </div>
                @endif
                @if($resource->relation_description ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Nature of relationship') }}</h3>
                    <div class="col-8 p-1">{!! nl2br(e($resource->relation_description)) !!}</div>
                  </div>
                @endif
                @if($resource->relation_dates ?? null)
                  <div class="field row g-0">
                    <h3 class="h6 lh-base m-0 text-muted col-4 border-end text-end p-1 small">{{ __('Dates of the relationship') }}</h3>
                    <div class="col-8 p-1">{{ $resource->relation_dates }}</div>
                  </div>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      @endif

    </div>
  </section>

  {{-- ===== Control area (ISDF 5.4) ===== --}}
  <section class="section border-bottom" id="controlArea">
    <h2 class="h5 mb-0 atom-section-header">
      <div class="d-flex p-3 border-bottom text-primary">
        @if($canUpdate)
          <a href="{{ route('function.edit', $function->slug) }}#control-collapse" class="text-primary text-decoration-none">{{ __('Control area') }}</a>
          <a href="{{ route('function.edit', $function->slug) }}#control-collapse" class="ms-auto text-primary opacity-75" style="font-size:.75rem;" title="{{ __('Edit') }}"><i class="fas fa-pencil-alt"></i></a>
        @else
          {{ __('Control area') }}
        @endif
      </div>
    </h2>
    <div id="control-collapse">

      @if($function->description_identifier)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Description identifier') }}</h3>
          <div class="col-9 p-2">{{ $function->description_identifier }}</div>
        </div>
      @endif

      @if($function->institution_identifier)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Institution identifier') }}</h3>
          <div class="col-9 p-2">{{ $function->institution_identifier }}</div>
        </div>
      @endif

      @if($function->rules)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Rules and/or conventions used') }}</h3>
          <div class="col-9 p-2">{!! nl2br(e($function->rules)) !!}</div>
        </div>
      @endif

      @if(isset($descriptionStatus) && $descriptionStatus)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Status') }}</h3>
          <div class="col-9 p-2">{{ $descriptionStatus }}</div>
        </div>
      @endif

      @if(isset($descriptionDetail) && $descriptionDetail)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Level of detail') }}</h3>
          <div class="col-9 p-2">{{ $descriptionDetail }}</div>
        </div>
      @endif

      @if($function->revision_history)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Dates of creation, revision or deletion') }}</h3>
          <div class="col-9 p-2">{!! nl2br(e($function->revision_history)) !!}</div>
        </div>
      @endif

      @if(isset($languages) && count($languages) > 0)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Language(s)') }}</h3>
          <div class="col-9 p-2">
            <ul class="m-0 ms-1 ps-3">
              @foreach($languages as $lang)
                <li>{{ $lang }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif

      @if(isset($scripts) && count($scripts) > 0)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Script(s)') }}</h3>
          <div class="col-9 p-2">
            <ul class="m-0 ms-1 ps-3">
              @foreach($scripts as $script)
                <li>{{ $script }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif

      @if($function->sources)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Sources') }}</h3>
          <div class="col-9 p-2">{!! nl2br(e($function->sources)) !!}</div>
        </div>
      @endif

      @if(isset($maintenanceNote) && $maintenanceNote)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Maintenance notes') }}</h3>
          <div class="col-9 p-2">{!! nl2br(e($maintenanceNote)) !!}</div>
        </div>
      @endif

      @if($function->source_standard)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Source standard') }}</h3>
          <div class="col-9 p-2">{{ $function->source_standard }}</div>
        </div>
      @endif

      @if($function->source_culture)
        <div class="field row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Source language') }}</h3>
          <div class="col-9 p-2">
            @php
              $displayLang = function_exists('locale_get_display_language')
                ? locale_get_display_language($function->source_culture, app()->getLocale())
                : $function->source_culture;
            @endphp
            {{ $displayLang }}
          </div>
        </div>
      @endif

    </div>
  </section>

  @if(class_exists(\AhgRic\Controllers\RicEntityController::class))
    @include('ahg-ric::_ric-entities-panel', ['record' => $function, 'recordType' => 'function'])
  @endif
  @endif {{-- end heratio/ric view mode --}}

  {{-- RiC Context Sidebar --}}
  @include('ahg-ric::_context-sidebar', ['resourceId' => $function->id])

  {{-- RiC Explorer Panel --}}
  @include('ahg-ric::_ric-panel', ['resourceId' => $function->id])

@endsection

@section('after-content')
  @if($canUpdate || $canDelete || $canCreate)
    <ul class="actions mb-3 nav gap-2">
      @if($canUpdate)
        <li><a href="{{ route('function.edit', $function->slug) }}" class="btn atom-btn-outline-light">{{ __('Edit') }}</a></li>
      @endif
      @if($canDelete)
        <li><a href="{{ route('function.confirmDelete', $function->slug) }}" class="btn atom-btn-outline-danger">{{ __('Delete') }}</a></li>
      @endif
      @if($canCreate)
        <li><a href="{{ route('function.create') }}" class="btn atom-btn-outline-light">{{ __('Add new') }}</a></li>
      @endif
    </ul>
  @endif
@endsection

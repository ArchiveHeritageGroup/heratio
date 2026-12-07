@extends('theme::layouts.2col')

@section('title', __('CCO Cataloguing'))
@section('body-class', ($isNew ? 'create' : 'edit') . ' museum')

@section('sidebar')
<div class="sidebar-content">

  <!-- Template Selector -->
  @include('ahg-core::components.cco-template.selector', ['heading' => __('Object Template')])

  <!-- Completeness Meter -->
  <section id="completeness-meter" class="sidebar-section">
    <h4>{{ __('Record Completeness') }}</h4>
    <div class="progress-container">
      <div class="progress">
        @php $__pct = (int) ($ccoCompleteness ?? 0); @endphp
        <div class="progress-bar {{ $__pct >= 80 ? 'bg-success' : ($__pct >= 50 ? 'bg-warning' : 'bg-danger') }}" id="completeness-bar" style="width: {{ $__pct }}%"
             role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $__pct }}" aria-label="{{ __('Record Completeness') }}"></div>
      </div>
      <span class="completeness-value" id="completeness-value">{{ $__pct }}%</span>
    </div>
    <p class="help-text">{{ __('Required fields must be filled before you can save. Recommended fields are optional, but completing them makes the object easier to find and the record fuller for researchers. Each field has a short guide with examples.') }}</p>
  </section>

  <!-- CCO Reference -->
  <section id="cco-reference" class="sidebar-section">
    <h4>{{ __('CCO Reference') }}</h4>
    <p class="small">{{ __('This form follows the Cataloguing Cultural Objects (CCO) standard.') }}</p>
    <a href="http://cco.vrafoundation.org/" target="_blank" class="btn btn-sm btn-cco-guide">
      <i class="fas fa-external-link-alt"></i> {{ __('CCO Guide') }}
    </a>
  </section>

  <!-- Field Legend -->
  <section id="field-legend" class="sidebar-section">
    <h4>{{ __('Field Legend') }}</h4>
    <ul class="legend-list">
      <li><span class="badge badge-required">{{ __('Required') }}</span> {{ __('Must be completed') }}</li>
      <li><span class="badge badge-recommended">{{ __('Recommended') }}</span> {{ __('Should be completed') }}</li>
      <li><span class="badge badge-optional">{{ __('Optional') }}</span> {{ __('Complete if applicable') }}</li>
    </ul>
  </section>

</div>
@endsection

@section('content')

  <h1 class="multiline">
    {{ __('CCO Cataloguing') }}
    <span class="sub">{{ __('Museum Object') }} - <span id="cco-template-name">{{ $ccoTemplates[$ccoTemplateId]['label'] ?? '' }}</span> {{ __('template') }}</span>
  </h1>

  @if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger" role="alert">
      <h5><i class="fas fa-exclamation-triangle"></i> {{ __('Validation Errors') }}</h5>
      <ul class="mb-0">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @include('ahg-core::components.cco-template.errors', ['formId' => 'editForm'])

  {{-- Buffered so a refused save can open the sections holding the missing fields (FormSections). --}}
  @php ob_start(); @endphp
  <form method="POST" id="editForm" class="cco-cataloguing-form" autocomplete="off"
        action="{{ $isNew ? route('museum.store') : route('museum.update', $museum->slug) }}">
    @csrf
    @if(!$isNew)
      @method('PUT')
    @endif

    {{-- The Object Template in use. Saved on the record (ccoTemplate
         property); its required fields are checked on save. --}}
    <input type="hidden" name="template" value="{{ $ccoTemplateId }}">

    <div class="accordion" id="museumAccordion">

      {{-- ===== 1. Object/Work (CCO Ch 2) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingIdentification">
          <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseIdentification" aria-expanded="true" aria-controls="collapseIdentification">
            {{ __('Object/Work') }}
            <span class="cco-chapter">{{ __('CCO Chapter 2') }}</span>
          </button>
        </h2>
        <div id="collapseIdentification" class="accordion-collapse collapse show" aria-labelledby="headingIdentification" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Information that identifies the work, including type, components, and count.') }}</p>

            {{-- work_type: required, CCO 2.1, vocab AAT_OBJECT_TYPES --}}
            <div class="cco-field level-required" data-field="work_type">
              <div class="field-header">
                <label for="work_type">
                  {{ __('Work type') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">2.1</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_OBJECT_TYPES') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="work_type" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="work_type" name="work_type" value="{{ old('work_type', $museum->work_type ?? '') }}" placeholder="{{ __('e.g. oil painting, ceremonial mask') }}" autocomplete="off">
              </div>
              <div class="field-help" id="help-work_type" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('What the object is, as a specific noun. Prefer a term from the Getty AAT or your own controlled list so searches group like objects together. Be as specific as you can: \'ceremonial mask\' rather than \'mask\', \'tea bowl\' rather than \'bowl\'. Other examples: \'oil painting\', \'beadwork apron\', \'pocket watch\', \'photographic print\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- work_type_qualifier: optional, CCO 2.1.1 --}}
            <div class="cco-field level-optional" data-field="work_type_qualifier">
              <div class="field-header">
                <label for="work_type_qualifier">
                  {{ __('Work type qualifier') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">2.1.1</span>
                </span>
                <button type="button" class="btn-help" data-field="work_type_qualifier" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <select class="form-select" id="work_type_qualifier" name="work_type_qualifier">
                  <option value="">{{ __('-- Select --') }}</option>
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['work_type_qualifier'] ?? [], 'selected' => old('work_type_qualifier', $museum->work_type_qualifier ?? '')])
                </select>
              </div>
              <div class="field-help" id="help-work_type_qualifier" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Use this only when you are not sure the work type is right. Choose \'possibly\' or \'probably\' for a cautious identification, or \'formerly classified as\' when the object used to be described as something else.') }}</p>
                </div>
              </div>
            </div>

            {{-- components_count: optional, CCO 2.2 --}}
            <div class="cco-field level-optional" data-field="components_count">
              <div class="field-header">
                <label for="components_count">
                  {{ __('Components/Parts') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">2.2</span>
                </span>
                <button type="button" class="btn-help" data-field="components_count" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="components_count" name="components_count"
                       value="{{ old('components_count', $museum->components_count ?? '') }}">
              </div>
              <div class="field-help" id="help-components_count" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('How many separate parts make up the object, with a short note on what they are. Examples: \'1\', \'3 (teapot, lid, stand)\', \'52 cards in original box\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- object_number: required, CCO 2.3 --}}
            <div class="cco-field level-required" data-field="object_number">
              <div class="field-header">
                <label for="object_number">
                  {{ __('Object number') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">2.3</span>
                </span>
                <button type="button" class="btn-help" data-field="object_number" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <div class="input-group">
                  <input type="text" class="form-control" id="object_number" name="object_number"
                         value="{{ old('object_number', $museum->object_number ?? '') }}">
                  <button class="btn atom-btn-white" type="button" id="btn-generate-identifier">
                    <i class="fas fa-sync-alt"></i> {{ __('Generate identifier') }}
                  </button>
                </div>
              </div>
              <div class="field-help" id="help-object_number" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The accession or object number your institution gave this object, exactly as it is marked on the object or its label. It must be unique. Examples: \'1998.45.2\' (year, lot, item), \'MUS-FURN-0002\', \'E/2014/117\'.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 2. Titles/Names (CCO Ch 3) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingTitle">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTitle" aria-expanded="false" aria-controls="collapseTitle">
            {{ __('Titles/Names') }}
            <span class="cco-chapter">{{ __('CCO Chapter 3') }}</span>
          </button>
        </h2>
        <div id="collapseTitle" class="accordion-collapse collapse" aria-labelledby="headingTitle" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Titles, names, or other identifying phrases for the work.') }}</p>

            {{-- title: required, CCO 3.1 --}}
            <div class="cco-field level-required" data-field="title">
              <div class="field-header">
                <label for="title">
                  {{ __('Title') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">3.1</span>
                </span>
                <button type="button" class="btn-help" data-field="title" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
                       value="{{ old('title', $museum->title ?? '') }}" required>
                @error('title')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>
              <div class="field-help" id="help-title" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The name the object is best known by. For artworks use the artist\'s or published title, for example \'The Harvesters\'. For objects without one, give a short descriptive title: \'Zulu beer pot with incised decoration\', \'Brass sextant in fitted case\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- title_type: required, CCO 3.1.1, vocab CCO_TITLE_TYPES --}}
            <div class="cco-field level-required" data-field="title_type">
              <div class="field-header">
                <label for="title_type">
                  {{ __('Title type') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">3.1.1</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('CCO_TITLE_TYPES') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="title_type" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <select class="form-select" id="title_type" name="title_type">
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['title_type'] ?? [], 'selected' => old('title_type', $museum->title_type ?? 'repository')])
                </select>
              </div>
              <div class="field-help" id="help-title_type" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Where the title comes from, so readers know whether it is the original. Examples: \'artist\'s title\', \'inscribed title\', \'exhibition title\', \'descriptive title given by cataloguer\', \'former title\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- title_language: optional, CCO 3.1.2, ISO639_2 --}}
            <div class="cco-field level-optional" data-field="title_language">
              <div class="field-header">
                <label for="title_language">
                  {{ __('Title language') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">3.1.2</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('ISO639_2') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="title_language" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="title_language" name="title_language" value="{{ old('title_language', $museum->title_language ?? 'eng') }}">
              </div>
              <div class="field-help" id="help-title_language" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The language the title is written in, especially when it is not the language of this catalogue. Examples: \'English\', \'Afrikaans\', \'isiZulu\', \'French\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- alternate_titles: optional, CCO 3.2 --}}
            <div class="cco-field level-optional" data-field="alternate_titles">
              <div class="field-header">
                <label for="alternate_title">
                  {{ __('Alternate titles') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">3.2</span>
                </span>
                <button type="button" class="btn-help" data-field="alternate_titles" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="alternate_title" name="alternate_title" rows="2">{{ old('alternate_title', $museum->alternate_title ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-alternate_titles" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Other titles the object is or was known by: earlier titles, translations, or titles used by the maker or in publications. Put each one on its own line.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 3. Creation (CCO Ch 4) - merged Creator + Creation ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingCreation">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCreation" aria-expanded="false" aria-controls="collapseCreation">
            {{ __('Creation') }}
            <span class="cco-chapter">{{ __('CCO Chapter 4') }}</span>
          </button>
        </h2>
        <div id="collapseCreation" class="accordion-collapse collapse" aria-labelledby="headingCreation" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Information about who created the work, when, and where.') }}</p>

            {{-- creator_display: required, CCO 4.1 --}}
            <div class="cco-field level-required" data-field="creator_display">
              <div class="field-header">
                <label for="creator_display">
                  {{ __('Creator (Display)') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.1</span>
                </span>
                <button type="button" class="btn-help" data-field="creator_display" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="creator_display" name="creator_display"
                       value="{{ old('creator_display', $museum->creator_display ?? '') }}">
              </div>
              <div class="field-help" id="help-creator_display" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The maker\'s name as visitors should read it, including any qualifier. Examples: \'Gerard Sekoto\', \'Workshop of Peter Paul Rubens\', \'Unknown Ndebele artist\', \'Possibly made by Wedgwood\'. Link the person or organisation in the next field.') }}</p>
                </div>
              </div>
            </div>

            {{-- creator: required, CCO 4.1, vocab ULAN --}}
            <div class="cco-field level-required" data-field="creator">
              <div class="field-header">
                <label for="creator">
                  {{ __('Creator (Authority)') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.1</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> ULAN</span>
                </span>
                <button type="button" class="btn-help" data-field="creator" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                @include('ahg-core::components.autocomplete', [
                    'name' => 'creator',
                    'label' => '',
                    'route' => 'actor.autocomplete',
                    'value' => old('creator', $museum->creator ?? ''),
                    'displayValue' => $ccoCreatorName ?? '',
                    'placeholder' => 'Type to search authority records...',
                ])
              </div>
              <div class="field-help" id="help-creator" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Pick the creator\'s authority record so all their works are linked, even if the display name differs. Search your authority records first; the Getty ULAN is a good source for the preferred form of an artist\'s name. Leave empty if the maker is unknown.') }}</p>
                </div>
              </div>
            </div>

            {{-- creator_role: required, CCO 4.1.1, vocab AAT_CREATOR_ROLES --}}
            <div class="cco-field level-required" data-field="creator_role">
              <div class="field-header">
                <label for="creator_role">
                  {{ __('Creator role') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.1.1</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_CREATOR_ROLES') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="creator_role" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="creator_role" name="creator_role"
                       value="{{ old('creator_role', $museum->creator_role ?? '') }}">
              </div>
              <div class="field-help" id="help-creator_role" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('What this person or organisation did. Examples: \'painter\', \'sculptor\', \'potter\', \'manufacturer\', \'designer\', \'photographer\', \'printmaker\'. When several people worked on the object, give each their own role.') }}</p>
                </div>
              </div>
            </div>

            {{-- attribution_qualifier: optional, CCO 4.1.2, vocab CCO_ATTRIBUTION --}}
            <div class="cco-field level-recommended" data-field="attribution_qualifier">
              <div class="field-header">
                <label for="attribution_qualifier">{{ __('Attribution qualifier') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.1.2</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('CCO_ATTRIBUTION') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="attribution_qualifier" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <select class="form-select" id="attribution_qualifier" name="attribution_qualifier">
                  <option value="" @selected(old('attribution_qualifier', $museum->attribution_qualifier ?? '') === '')>{{ __('(No qualifier - certain attribution)') }}</option>
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['attribution_qualifier'] ?? [], 'selected' => old('attribution_qualifier', $museum->attribution_qualifier ?? '')])
                </select>
              </div>
              <div class="field-help" id="help-attribution_qualifier" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('How sure the attribution is. Leave empty when the maker is certain. Otherwise use terms such as \'attributed to\', \'workshop of\', \'circle of\', \'follower of\', \'manner of\' or \'after\' (a copy of a known work).') }}</p>
                </div>
              </div>
            </div>

            {{-- creation_date_display: required, CCO 4.2 --}}
            <div class="cco-field level-required" data-field="creation_date_display">
              <div class="field-header">
                <label for="creation_date_display">
                  {{ __('Creation date (display)') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.2</span>
                </span>
                <button type="button" class="btn-help" data-field="creation_date_display" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="creation_date_display" name="creation_date_display"
                       value="{{ old('creation_date_display', $museum->creation_date_display ?? '') }}">
              </div>
              <div class="field-help" id="help-creation_date_display" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The date as visitors should read it, with any uncertainty spelled out. Examples: \'1937\', \'circa 1880\', \'early 20th century\', \'1652-1660\', \'before 1795\'. Give the searchable range in the two fields below.') }}</p>
                </div>
              </div>
            </div>

            {{-- creation_date_earliest + creation_date_latest: optional, CCO 4.2.1 / 4.2.2 --}}
            <div class="row">
              <div class="col-md-6">
                <div class="cco-field level-recommended" data-field="creation_date_earliest">
                  <div class="field-header">
                    <label for="creation_date_earliest">{{ __('Creation date (earliest)') }}</label>
                    <span class="field-badges">
                      <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                      <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.2.1</span>
                    </span>
                    <button type="button" class="btn-help" data-field="creation_date_earliest" title="{{ __('Help') }}">
                      <i class="fa fa-question-circle"></i>
                    </button>
                  </div>
                  <div class="field-input">
                    <input type="date" class="form-control" id="creation_date_earliest" name="creation_date_earliest"
                           value="{{ old('creation_date_earliest', $museum->creation_date_earliest ?? '') }}">
                  </div>
                  <div class="field-help" id="help-creation_date_earliest" style="display: none;">
                    <div class="help-content">
                      <p class="help-text">{{ __('The earliest year the object could have been made, as a number, so date searches find it. For \'circa 1880\' you might enter 1875; for \'early 20th century\', 1900. Use a minus sign for BCE dates, for example -500.') }}</p>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="cco-field level-recommended" data-field="creation_date_latest">
                  <div class="field-header">
                    <label for="creation_date_latest">{{ __('Creation date (latest)') }}</label>
                    <span class="field-badges">
                      <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                      <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.2.2</span>
                    </span>
                    <button type="button" class="btn-help" data-field="creation_date_latest" title="{{ __('Help') }}">
                      <i class="fa fa-question-circle"></i>
                    </button>
                  </div>
                  <div class="field-input">
                    <input type="date" class="form-control" id="creation_date_latest" name="creation_date_latest"
                           value="{{ old('creation_date_latest', $museum->creation_date_latest ?? '') }}">
                  </div>
                  <div class="field-help" id="help-creation_date_latest" style="display: none;">
                    <div class="help-content">
                      <p class="help-text">{{ __('The latest year the object could have been made. For \'circa 1880\' you might enter 1885; for \'early 20th century\', 1933. For an exact year, enter the same year in both fields.') }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            {{-- creation_place: optional, CCO 4.3, vocab TGN --}}
            <div class="cco-field level-recommended" data-field="creation_place">
              <div class="field-header">
                <label for="creation_place">{{ __('Place of creation') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.3</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> TGN</span>
                </span>
                <button type="button" class="btn-help" data-field="creation_place" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="creation_place" name="creation_place"
                       value="{{ old('creation_place', $museum->creation_place ?? '') }}" placeholder="{{ __('e.g. city, region, country') }}" autocomplete="off">
              </div>
              <div class="field-help" id="help-creation_place" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Where the object was made, as precisely as known. Examples: \'Kyoto, Japan\', \'KwaZulu-Natal, South Africa\', \'Staffordshire, England\', \'West Africa\'. This is the place of making, not where it was found or collected.') }}</p>
                </div>
              </div>
            </div>

            {{-- culture: optional, CCO 4.4, vocab AAT_CULTURES --}}
            <div class="cco-field level-optional" data-field="culture">
              <div class="field-header">
                <label for="culture">{{ __('Culture/People') }}</label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">4.4</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_CULTURES') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="culture" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="culture" name="culture"
                       value="{{ old('culture', $museum->culture ?? '') }}" placeholder="{{ __('e.g. Flemish, Yoruba') }}" autocomplete="off">
              </div>
              <div class="field-help" id="help-culture" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The cultural group the object comes from or was made for, using the name the community itself prefers where known. Examples: \'Zulu\', \'Navajo\', \'Edo (Benin Kingdom)\', \'Dutch\', \'Maori\'.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 4. Styles/Periods (CCO Ch 5) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingStyles">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseStyles" aria-expanded="false" aria-controls="collapseStyles">
            {{ __('Styles/Periods') }}
            <span class="cco-chapter">{{ __('CCO Chapter 5') }}</span>
          </button>
        </h2>
        <div id="collapseStyles" class="accordion-collapse collapse" aria-labelledby="headingStyles" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Style, period, group, school, or movement.') }}</p>

            {{-- style: optional, CCO 5.1, vocab AAT_STYLES --}}
            <div class="cco-field level-recommended" data-field="style">
              <div class="field-header">
                <label for="style">{{ __('Style') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">5.1</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_STYLES') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="style" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="style" name="style"
                       value="{{ old('style', $museum->style ?? '') }}">
              </div>
              <div class="field-help" id="help-style" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The visual style or art movement, when one applies. Examples: \'Art Deco\', \'Impressionism\', \'Baroque\', \'Arts and Crafts\', \'Bauhaus\'. Leave empty for everyday objects with no recognised style.') }}</p>
                </div>
              </div>
            </div>

            {{-- period: optional, CCO 5.2, vocab AAT_PERIODS --}}
            <div class="cco-field level-optional" data-field="period">
              <div class="field-header">
                <label for="period">{{ __('Period') }}</label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">5.2</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_PERIODS') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="period" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="period" name="period"
                       value="{{ old('period', $museum->period ?? '') }}">
              </div>
              <div class="field-help" id="help-period" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The broad historical era or dynasty. Examples: \'Victorian\', \'Ming dynasty\', \'Iron Age\', \'Edo period\', \'Colonial period\'. Use the period names your institution and region already use.') }}</p>
                </div>
              </div>
            </div>

            {{-- school_group: optional, CCO 5.3 --}}
            <div class="cco-field level-optional" data-field="school_group">
              <div class="field-header">
                <label for="school_group">
                  {{ __('School/Group') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">5.3</span>
                </span>
                <button type="button" class="btn-help" data-field="school_group" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="school_group" name="school_group" value="{{ old('school_group', $museum->school_group ?? '') }}" placeholder="{{ __('e.g. a workshop, school or artists\' group') }}" autocomplete="off">
              </div>
              <div class="field-help" id="help-school_group" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('A school, group or workshop the maker belonged to, when that helps place the work. Examples: \'Bauhaus\', \'New Group (South Africa)\', \'Rorke\'s Drift Art and Craft Centre\'.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 5. Measurements (CCO Ch 6) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingMeasurements">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMeasurements" aria-expanded="false" aria-controls="collapseMeasurements">
            {{ __('Measurements') }}
            <span class="cco-chapter">{{ __('CCO Chapter 6') }}</span>
          </button>
        </h2>
        <div id="collapseMeasurements" class="accordion-collapse collapse" aria-labelledby="headingMeasurements" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Physical dimensions and other measurements.') }}</p>

            {{-- dimensions_display: required, CCO 6.1 --}}
            <div class="cco-field level-required" data-field="dimensions_display">
              <div class="field-header">
                <label for="dimensions_display">
                  {{ __('Dimensions (Display)') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">6.1</span>
                </span>
                <button type="button" class="btn-help" data-field="dimensions_display" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="dimensions_display" name="dimensions_display"
                       value="{{ old('dimensions_display', $museum->dimensions_display ?? '') }}">
              </div>
              <div class="field-help" id="help-dimensions_display" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The size as visitors should read it: height, then width, then depth, with the unit and what was measured. Examples: \'45 × 30 × 12 cm\', \'120 × 90 cm (frame)\', \'diameter 18 cm\'. Enter the numbers in centimetres in the fields below for searching.') }}</p>
                </div>
              </div>
            </div>

            {{-- height_value, width_value, depth_value: optional, CCO 6.2 --}}
            <div class="row">
              <div class="col-md-4">
                <div class="cco-field level-recommended" data-field="height_value">
                  <div class="field-header">
                    <label for="height_value">{{ __('Height') }}</label>
                    <span class="field-badges">
                      <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                      <span class="badge badge-cco" title="{{ __('CCO Reference') }}">6.2</span>
                    </span>
                    <button type="button" class="btn-help" data-field="height_value" title="{{ __('Help') }}">
                      <i class="fa fa-question-circle"></i>
                    </button>
                  </div>
                  <div class="field-input">
                    <input type="number" step="0.01" class="form-control" id="height_value" name="height_value"
                           value="{{ old('height_value', $museum->height_value ?? '') }}">
                  </div>
                  <div class="field-help" id="help-height_value" style="display: none;">
                    <div class="help-content">
                      <p class="help-text">{{ __('Height in centimetres, as a number only, for example 45 or 12.5. Measure at the highest point, with the object in its normal display position.') }}</p>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="cco-field level-recommended" data-field="width_value">
                  <div class="field-header">
                    <label for="width_value">{{ __('Width') }}</label>
                    <span class="field-badges">
                      <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                      <span class="badge badge-cco" title="{{ __('CCO Reference') }}">6.2</span>
                    </span>
                    <button type="button" class="btn-help" data-field="width_value" title="{{ __('Help') }}">
                      <i class="fa fa-question-circle"></i>
                    </button>
                  </div>
                  <div class="field-input">
                    <input type="number" step="0.01" class="form-control" id="width_value" name="width_value"
                           value="{{ old('width_value', $museum->width_value ?? '') }}">
                  </div>
                  <div class="field-help" id="help-width_value" style="display: none;">
                    <div class="help-content">
                      <p class="help-text">{{ __('Width in centimetres, as a number only, for example 30. Measure across the widest point, side to side.') }}</p>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="cco-field level-optional" data-field="depth_value">
                  <div class="field-header">
                    <label for="depth_value">{{ __('Depth') }}</label>
                    <span class="field-badges">
                      <span class="badge badge-optional">{{ __('Optional') }}</span>
                      <span class="badge badge-cco" title="{{ __('CCO Reference') }}">6.2</span>
                    </span>
                    <button type="button" class="btn-help" data-field="depth_value" title="{{ __('Help') }}">
                      <i class="fa fa-question-circle"></i>
                    </button>
                  </div>
                  <div class="field-input">
                    <input type="number" step="0.01" class="form-control" id="depth_value" name="depth_value"
                           value="{{ old('depth_value', $museum->depth_value ?? '') }}">
                  </div>
                  <div class="field-help" id="help-depth_value" style="display: none;">
                    <div class="help-content">
                      <p class="help-text">{{ __('Depth in centimetres, as a number only, for example 12. Measure front to back. Leave empty for flat works such as prints and drawings.') }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            {{-- weight_value: optional, CCO 6.3 --}}
            <div class="cco-field level-optional" data-field="weight_value">
              <div class="field-header">
                <label for="weight_value">
                  {{ __('Weight') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">6.3</span>
                </span>
                <button type="button" class="btn-help" data-field="weight_value" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="weight_value" name="weight_value" value="{{ old('weight_value', $museum->weight_value ?? '') }}">
              </div>
              <div class="field-help" id="help-weight_value" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The weight of the object, with the unit. Examples: \'3.2 kg\', \'18.5 g\'. Coins, medals and heavy sculptures are usually weighed; flat works usually are not.') }}</p>
                </div>
              </div>
            </div>

            {{-- dimension_notes: optional, CCO 6.4 --}}
            <div class="cco-field level-optional" data-field="dimension_notes">
              <div class="field-header">
                <label for="dimension_notes">
                  {{ __('Dimension notes') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">6.4</span>
                </span>
                <button type="button" class="btn-help" data-field="dimension_notes" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="dimension_notes" name="dimension_notes" rows="2">{{ old('dimension_notes', $museum->dimension_notes ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-dimension_notes" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Anything about the measurements that the numbers do not say: how and where they were taken, or which part was measured. Example: \'Measured at the widest point, excluding the base.\'') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 6. Materials/Techniques (CCO Ch 7) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingMaterials">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMaterials" aria-expanded="false" aria-controls="collapseMaterials">
            {{ __('Materials/Techniques') }}
            <span class="cco-chapter">{{ __('CCO Chapter 7') }}</span>
          </button>
        </h2>
        <div id="collapseMaterials" class="accordion-collapse collapse" aria-labelledby="headingMaterials" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Physical materials and techniques used to create the work.') }}</p>

            {{-- materials_display: required, CCO 7.1 --}}
            <div class="cco-field level-required" data-field="materials_display">
              <div class="field-header">
                <label for="materials_display">
                  {{ __('Medium (Display)') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">7.1</span>
                </span>
                <button type="button" class="btn-help" data-field="materials_display" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="materials_display" name="materials_display"
                       value="{{ old('materials_display', $museum->materials_display ?? '') }}">
              </div>
              <div class="field-help" id="help-materials_display" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The materials and medium as visitors should read them, the main one first. Examples: \'oil on canvas\', \'carved wood with glass beads and brass wire\', \'earthenware with incised decoration\', \'silver gelatin print\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- materials: optional, CCO 7.1.1, vocab AAT_MATERIALS --}}
            <div class="cco-field level-recommended" data-field="materials">
              <div class="field-header">
                <label for="materials">{{ __('Materials (Indexed)') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">7.1.1</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_MATERIALS') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="materials" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="materials" name="materials" value="{{ old('materials', $museum->materials ?? '') }}">
              </div>
              <div class="field-help" id="help-materials" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Each material on its own, so the object can be found by material. Examples: \'wood\', \'glass beads\', \'brass\', \'cotton\', \'ivory\'. One material per entry, from your controlled list or the AAT.') }}</p>
                </div>
              </div>
            </div>

            {{-- techniques: optional, CCO 7.2, vocab AAT_TECHNIQUES --}}
            <div class="cco-field level-recommended" data-field="techniques">
              <div class="field-header">
                <label for="techniques">{{ __('Techniques') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">7.2</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_TECHNIQUES') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="techniques" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="techniques" name="techniques" value="{{ old('techniques', $museum->techniques ?? '') }}">
              </div>
              <div class="field-help" id="help-techniques" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('How the object was made. Examples: \'carving\', \'coiling\', \'weaving\', \'casting\', \'engraving\', \'hand-stitching\'. List each technique that matters for understanding or caring for the object.') }}</p>
                </div>
              </div>
            </div>

            {{-- support: optional, CCO 7.3, vocab AAT_SUPPORTS --}}
            <div class="cco-field level-required" data-field="support">
              <div class="field-header">
                <label for="support">
                  {{ __('Support') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">7.3</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_SUPPORTS') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="support" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="support" name="support"
                       value="{{ old('support', $museum->support ?? '') }}">
              </div>
              <div class="field-help" id="help-support" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The surface the work is painted, drawn or printed on, for flat works. Examples: \'canvas\', \'paper\', \'wood panel\', \'vellum\', \'copper plate\'. Leave empty for objects such as sculpture or furniture.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 7. Subject Matter (CCO Ch 8) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingSubject">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSubject" aria-expanded="false" aria-controls="collapseSubject">
            {{ __('Subject Matter') }}
            <span class="cco-chapter">{{ __('CCO Chapter 8') }}</span>
          </button>
        </h2>
        <div id="collapseSubject" class="accordion-collapse collapse" aria-labelledby="headingSubject" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('What the work represents or depicts.') }}</p>

            {{-- subject_display: optional, CCO 8.1 --}}
            <div class="cco-field level-recommended" data-field="subject_display">
              <div class="field-header">
                <label for="subject_display">{{ __('Subject (Display)') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">8.1</span>
                </span>
                <button type="button" class="btn-help" data-field="subject_display" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="subject_display" name="subject_display" rows="3">{{ old('subject_display', $museum->subject_display ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-subject_display" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('A short account of what the object shows, in plain words. Example: \'A woman carrying a water pot on her head, walking past a row of houses at dusk.\' For objects without a scene, describe the decoration, such as \'geometric triangles in red and black\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- subjects_depicted: optional, CCO 8.2, vocab AAT_SUBJECTS --}}
            <div class="cco-field level-recommended" data-field="subjects_depicted">
              <div class="field-header">
                <label for="subjects_depicted">{{ __('Subjects depicted') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">8.2</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('AAT_SUBJECTS') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="subjects_depicted" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="subjects_depicted" name="subjects_depicted"
                       value="{{ old('subjects_depicted', $museum->subjects_depicted ?? '') }}" placeholder="{{ __('e.g. landscape, portrait, harvest') }}" autocomplete="off">
              </div>
              <div class="field-help" id="help-subjects_depicted" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Key people, places, events or themes shown, as separate searchable terms. Examples: \'women\', \'harvest\', \'Table Mountain\', \'Battle of Isandlwana\', \'religious ceremony\'. Use your subject list so searches group them.') }}</p>
                </div>
              </div>
            </div>

            {{-- iconography: optional, CCO 8.3, ICONCLASS --}}
            <div class="cco-field level-optional" data-field="iconography">
              <div class="field-header">
                <label for="iconography">
                  {{ __('Iconography') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">8.3</span>
                  <span class="badge badge-vocab" title="{{ __('Controlled Vocabulary') }}"><i class="fa fa-book"></i> {{ __('ICONCLASS') }}</span>
                </span>
                <button type="button" class="btn-help" data-field="iconography" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="iconography" name="iconography" value="{{ old('iconography', $museum->iconography ?? '') }}">
              </div>
              <div class="field-help" id="help-iconography" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The named themes, stories or symbols the object shows, as a specialist would name them. Examples: \'Annunciation\', \'vanitas\', \'Ndebele house-painting motifs\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- named_subjects: optional, CCO 8.4 --}}
            <div class="cco-field level-optional" data-field="named_subjects">
              <div class="field-header">
                <label for="named_subjects">
                  {{ __('Named subjects') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">8.4</span>
                </span>
                <button type="button" class="btn-help" data-field="named_subjects" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="named_subjects" name="named_subjects" value="{{ old('named_subjects', $museum->named_subjects ?? '') }}">
              </div>
              <div class="field-help" id="help-named_subjects" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Specific people, places, events or things the object shows or is about, by name. Examples: \'Table Mountain\', \'Nelson Mandela\', \'Battle of Isandlwana\'.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 8. Inscriptions (CCO Ch 9) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingInscriptions">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseInscriptions" aria-expanded="false" aria-controls="collapseInscriptions">
            {{ __('Inscriptions') }}
            <span class="cco-chapter">{{ __('CCO Chapter 9') }}</span>
          </button>
        </h2>
        <div id="collapseInscriptions" class="accordion-collapse collapse" aria-labelledby="headingInscriptions" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Marks, inscriptions, and signatures on the work.') }}</p>

            {{-- inscriptions: optional, CCO 9.1 --}}
            <div class="cco-field level-optional" data-field="inscriptions">
              <div class="field-header">
                <label for="inscriptions">{{ __('Inscriptions') }}</label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">9.1</span>
                </span>
                <button type="button" class="btn-help" data-field="inscriptions" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="inscriptions" name="inscriptions" rows="3">{{ old('inscriptions', $museum->inscriptions ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-inscriptions" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Copy any writing, maker\'s marks, stamps or labels exactly as they appear, and say where they are. Examples: \'Stamped on base: WEDGWOOD / ENGLAND\'; \'Label on reverse: Exhibited Johannesburg 1936\'. Write [illegible] for parts you cannot read.') }}</p>
                </div>
              </div>
            </div>

            {{-- signature: optional, CCO 9.2 --}}
            <div class="cco-field level-recommended" data-field="signature">
              <div class="field-header">
                <label for="signature">{{ __('Signature') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">9.2</span>
                </span>
                <button type="button" class="btn-help" data-field="signature" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="signature" name="signature" value="{{ old('signature', $museum->signature ?? '') }}">
              </div>
              <div class="field-help" id="help-signature" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Whether and how the work is signed, with the exact wording and where it is. Examples: \'Signed and dated lower right: G. Sekoto 1947\', \'Monogram on reverse\', \'Unsigned\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- marks: optional, CCO 9.3 --}}
            <div class="cco-field level-optional" data-field="marks">
              <div class="field-header">
                <label for="marks">
                  {{ __('Marks/Labels') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">9.3</span>
                </span>
                <button type="button" class="btn-help" data-field="marks" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="marks" name="marks" rows="2">{{ old('marks', $museum->marks ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-marks" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Marks and labels on the object that are not the maker\'s signature: collector\'s or dealer\'s stamps, exhibition labels, maker\'s or assay marks, inventory numbers from earlier owners. Say what each says and where it is. Examples: \'Hallmarks for London 1897 under the base\', \'Exhibition label, South African National Gallery 1952, on the back of the frame\'.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 8a. State/Edition (CCO Ch 10) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingStateEdition">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseStateEdition" aria-expanded="false" aria-controls="collapseStateEdition">
            {{ __('State/Edition') }}
            <span class="cco-chapter">{{ __('CCO Chapter 10') }}</span>
          </button>
        </h2>
        <div id="collapseStateEdition" class="accordion-collapse collapse" aria-labelledby="headingStateEdition" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('For prints, photographs, and multiples.') }}</p>

            {{-- edition_number: optional, CCO 10.1 --}}
            <div class="cco-field level-optional" data-field="edition_number">
              <div class="field-header">
                <label for="edition_number">
                  {{ __('Edition number') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">10.1</span>
                </span>
                <button type="button" class="btn-help" data-field="edition_number" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="edition_number" name="edition_number"
                       value="{{ old('edition_number', $museum->edition_number ?? '') }}">
              </div>
              <div class="field-help" id="help-edition_number" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('For prints, casts and photographs made in editions: the number of this impression. Examples: \'12/50\', \'AP 2/5\' (artist\'s proof).') }}</p>
                </div>
              </div>
            </div>

            {{-- edition_size: optional, CCO 10.2 --}}
            <div class="cco-field level-optional" data-field="edition_size">
              <div class="field-header">
                <label for="edition_size">
                  {{ __('Edition size') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">10.2</span>
                </span>
                <button type="button" class="btn-help" data-field="edition_size" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="edition_size" name="edition_size"
                       value="{{ old('edition_size', $museum->edition_size ?? '') }}">
              </div>
              <div class="field-help" id="help-edition_size" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('How many impressions or casts were made in the whole edition. Examples: \'50\', \'8 plus 4 artist\'s proofs\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- state: optional, CCO 10.3 --}}
            <div class="cco-field level-optional" data-field="state">
              <div class="field-header">
                <label for="state">
                  {{ __('State') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">10.3</span>
                </span>
                <button type="button" class="btn-help" data-field="state" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="state" name="state"
                       value="{{ old('state', $museum->state ?? '') }}">
              </div>
              <div class="field-help" id="help-state" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('For prints: which state of the plate or block this impression comes from, when the artist changed it between printings. Example: \'second state of three\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- impression_quality: optional, CCO 10.4 --}}
            <div class="cco-field level-optional" data-field="impression_quality">
              <div class="field-header">
                <label for="impression_quality">
                  {{ __('Impression quality') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">10.4</span>
                </span>
                <button type="button" class="btn-help" data-field="impression_quality" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <select class="form-select" id="impression_quality" name="impression_quality">
                  <option value="">{{ __('-- Select --') }}</option>
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['impression_quality'] ?? [], 'selected' => old('impression_quality', $museum->impression_quality ?? '')])
                </select>
              </div>
              <div class="field-help" id="help-impression_quality" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('How good this impression is compared with others from the same plate or block: crisp and full, or worn and faint.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 9. Description (CCO Ch 11) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingDescription">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDescription" aria-expanded="false" aria-controls="collapseDescription">
            {{ __('Description') }}
            <span class="cco-chapter">{{ __('CCO Chapter 11') }}</span>
          </button>
        </h2>
        <div id="collapseDescription" class="accordion-collapse collapse" aria-labelledby="headingDescription" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Descriptive text about the work.') }}</p>

            {{-- description: optional, CCO 11.1 --}}
            <div class="cco-field level-recommended" data-field="description">
              <div class="field-header">
                <label for="description">{{ __('Description') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">11.1</span>
                </span>
                <button type="button" class="btn-help" data-field="description" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $museum->description ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-description" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('A fuller description for researchers and the public: what the object is, how it was made and used, notable features, and why it matters. A few clear paragraphs work better than a list. Mention anything that tells this object apart from similar ones.') }}</p>
                </div>
              </div>
            </div>

            {{-- physical_description: optional, CCO 11.2 --}}
            <div class="cco-field level-optional" data-field="physical_description">
              <div class="field-header">
                <label for="physical_description">
                  {{ __('Physical description') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">11.2</span>
                </span>
                <button type="button" class="btn-help" data-field="physical_description" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="physical_description" name="physical_description" rows="4">{{ old('physical_description', $museum->physical_description ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-physical_description" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('A description of what the object looks like and how it is made, in plain words: shape, colour, decoration, construction and any parts.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 10. Condition (CCO Ch 12) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingCondition">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCondition" aria-expanded="false" aria-controls="collapseCondition">
            {{ __('Condition') }}
            <span class="cco-chapter">{{ __('CCO Chapter 12') }}</span>
          </button>
        </h2>
        <div id="collapseCondition" class="accordion-collapse collapse" aria-labelledby="headingCondition" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Current physical condition.') }}</p>

            {{-- condition_summary: optional, CCO 12.1 --}}
            <div class="cco-field level-recommended" data-field="condition_summary">
              <div class="field-header">
                <label for="condition_summary">{{ __('Condition summary') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">12.1</span>
                </span>
                <button type="button" class="btn-help" data-field="condition_summary" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <select class="form-select" id="condition_summary" name="condition_summary">
                  <option value="">{{ __('-- Select --') }}</option>
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['condition_summary'] ?? [], 'selected' => old('condition_summary', $museum->condition_summary ?? '')])
                </select>
              </div>
              <div class="field-help" id="help-condition_summary" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('A short summary of the object\'s physical state, for example \'Good: minor surface dirt, small chip to rim\' or \'Fair: canvas tear lower left, previously repaired\'. Record full condition checks in a condition report, not here.') }}</p>
                </div>
              </div>
            </div>

            {{-- condition_notes: optional, CCO 12.2 --}}
            <div class="cco-field level-optional" data-field="condition_notes">
              <div class="field-header">
                <label for="condition_notes">
                  {{ __('Condition notes') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">12.2</span>
                </span>
                <button type="button" class="btn-help" data-field="condition_notes" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="condition_notes" name="condition_notes" rows="3">{{ old('condition_notes', $museum->condition_notes ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-condition_notes" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Details of the object\'s condition: damage, losses, repairs, stains or anything a handler should know. Example: \'Small chip to the rim at 3 o\'clock; old glue repair to the handle.\'') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 11. Current Location (CCO Ch 13) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingProvenance">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseProvenance" aria-expanded="false" aria-controls="collapseProvenance">
            {{ __('Current Location') }}
            <span class="cco-chapter">{{ __('CCO Chapter 13') }}</span>
          </button>
        </h2>
        <div id="collapseProvenance" class="accordion-collapse collapse" aria-labelledby="headingProvenance" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Where the work is currently held.') }}</p>

            {{-- repository: required, CCO 13.1 --}}
            <div class="cco-field level-required" data-field="repository">
              <div class="field-header">
                <label for="repository">
                  {{ __('Repository') }}
                  <span class="required">*</span>
                </label>
                <span class="field-badges">
                  <span class="badge badge-required">{{ __('Required') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">13.1</span>
                </span>
                <button type="button" class="btn-help" data-field="repository" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <select class="form-select" id="repository" name="repository">
                  <option value="">{{ __('-- Select --') }}</option>
                  @foreach($repositories ?? [] as $repo)
                    <option value="{{ $repo->id }}" @selected(old('repository', $museum->repository_id ?? $museum->repository ?? '') == $repo->id)>{{ $repo->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field-help" id="help-repository" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The museum, gallery or other institution that holds the object. Choose it from the list so the record links to the right institution and its contact details.') }}</p>
                </div>
              </div>
            </div>

            {{-- location_within_repository: optional, CCO 13.2 --}}
            <div class="cco-field level-recommended" data-field="location_within_repository">
              <div class="field-header">
                <label for="location_within_repository">{{ __('Location') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">13.2</span>
                </span>
                <button type="button" class="btn-help" data-field="location_within_repository" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="location_within_repository" name="location_within_repository"
                       value="{{ old('location_within_repository', $museum->location_within_repository ?? '') }}">
              </div>
              <div class="field-help" id="help-location_within_repository" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Where the object is kept, so staff can find it. Examples: \'Gallery 3, case 12\', \'Store B, bay 4, shelf 2\', \'On loan to another museum until 2027\'. Update it when the object moves.') }}</p>
                </div>
              </div>
            </div>

            {{-- credit_line: optional, CCO 13.3 --}}
            <div class="cco-field level-recommended" data-field="credit_line">
              <div class="field-header">
                <label for="credit_line">{{ __('Credit line') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">13.3</span>
                </span>
                <button type="button" class="btn-help" data-field="credit_line" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="credit_line" name="credit_line"
                       value="{{ old('credit_line', $museum->credit_line ?? '') }}">
              </div>
              <div class="field-help" id="help-credit_line" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The acknowledgement to print on labels and in publications, usually how the object was acquired. Examples: \'Gift of the Smith family, 1998\', \'Purchased with funds from the Friends of the Museum\', \'On long-term loan from a private collection\'.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      {{-- ===== 12. Related Works (CCO Ch 14) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingRelated">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRelated" aria-expanded="false" aria-controls="collapseRelated">
            {{ __('Related Works') }}
            <span class="cco-chapter">{{ __('CCO Chapter 14') }}</span>
          </button>
        </h2>
        <div id="collapseRelated" class="accordion-collapse collapse" aria-labelledby="headingRelated" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Relationships to other works.') }}</p>

            {{-- related_works: optional, CCO 14.1 --}}
            <div class="cco-field level-optional" data-field="related_works">
              <div class="field-header">
                <label for="related_works">
                  {{ __('Related works') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">14.1</span>
                </span>
                <button type="button" class="btn-help" data-field="related_works" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="related_works" name="related_works" rows="3">{{ old('related_works', $museum->related_works ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-related_works" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Other objects this one is connected to, by title and number: parts of a set, studies for it, copies after it, or a pendant. Put each one on its own line.') }}</p>
                </div>
              </div>
            </div>

            {{-- relationship_type: optional, CCO 14.2 --}}
            <div class="cco-field level-optional" data-field="relationship_type">
              <div class="field-header">
                <label for="relationship_type">
                  {{ __('Relationship type') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">14.2</span>
                </span>
                <button type="button" class="btn-help" data-field="relationship_type" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <select class="form-select" id="relationship_type" name="relationship_type">
                  <option value="">{{ __('-- Select --') }}</option>
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['relationship_type'] ?? [], 'selected' => old('relationship_type', $museum->relationship_type ?? '')])
                </select>
              </div>
              <div class="field-help" id="help-relationship_type" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('How the related work is connected to this object, for example part of the same set, a study for it, or a copy after it.') }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- ===== 13. Rights (CCO Ch 15) ===== --}}
      <div class="accordion-item">
        <h2 class="accordion-header" id="headingCataloging">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCataloging" aria-expanded="false" aria-controls="collapseCataloging">
            {{ __('Rights') }}
            <span class="cco-chapter">{{ __('CCO Chapter 15') }}</span>
          </button>
        </h2>
        <div id="collapseCataloging" class="accordion-collapse collapse" aria-labelledby="headingCataloging" data-bs-parent="#museumAccordion">
          <div class="accordion-body">
            <p class="category-description">{{ __('Rights and reproduction information.') }}</p>

            {{-- rights_statement: optional, CCO 15.1 --}}
            <div class="cco-field level-recommended" data-field="rights_statement">
              <div class="field-header">
                <label for="rights_statement">{{ __('Rights statement') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">15.1</span>
                </span>
                <button type="button" class="btn-help" data-field="rights_statement" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="rights_statement" name="rights_statement" value="{{ old('rights_statement', $museum->rights_statement ?? '') }}">
              </div>
              <div class="field-help" id="help-rights_statement" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Who holds copyright and what others may do with images of the object. Examples: \'Public domain\', \'Copyright the artist\'s estate; reproduction by permission only\', \'CC BY 4.0\'. When unsure, write \'Copyright status not yet determined\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- copyright_holder: optional, CCO 15.2 --}}
            <div class="cco-field level-optional" data-field="copyright_holder">
              <div class="field-header">
                <label for="copyright_holder">
                  {{ __('Copyright holder') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">15.2</span>
                </span>
                <button type="button" class="btn-help" data-field="copyright_holder" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <input type="text" class="form-control" id="copyright_holder" name="copyright_holder" value="{{ old('copyright_holder', $museum->copyright_holder ?? '') }}">
              </div>
              <div class="field-help" id="help-copyright_holder" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('The person or organisation that owns the copyright in the object. Examples: \'The artist\', \'Estate of the artist\', \'Public domain\'.') }}</p>
                </div>
              </div>
            </div>

            {{-- reproduction_conditions: optional, CCO 15.3 --}}
            <div class="cco-field level-optional" data-field="reproduction_conditions">
              <div class="field-header">
                <label for="reproduction_conditions">
                  {{ __('Reproduction conditions') }}
                </label>
                <span class="field-badges">
                  <span class="badge badge-optional">{{ __('Optional') }}</span>
                  <span class="badge badge-cco" title="{{ __('CCO Reference') }}">15.3</span>
                </span>
                <button type="button" class="btn-help" data-field="reproduction_conditions" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                <textarea class="form-control" id="reproduction_conditions" name="reproduction_conditions" rows="2">{{ old('reproduction_conditions', $museum->reproduction_conditions ?? '') }}</textarea>
              </div>
              <div class="field-help" id="help-reproduction_conditions" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('What anyone must do before reproducing images of the object, and any limits on use. Example: \'Reproduction only with written permission from the copyright holder.\'') }}</p>
                </div>
              </div>
            </div>

            {{-- ICIP cultural-sensitivity classification (issue #36 Phase 2b).
                 Resolved at render time via VocabularyResolverService against
                 the icip SKOS vocabulary in Fuseki. --}}
            <div class="cco-field level-recommended" data-field="icip_sensitivity">
              <div class="field-header">
                <label for="icip_sensitivity">{{ __('ICIP cultural-sensitivity classification') }}</label>
                <span class="field-badges">
                  <span class="badge badge-recommended">{{ __('Recommended') }}</span>
                  <span class="badge bg-info text-dark" title="{{ __('Indigenous Cultural and Intellectual Property') }}">ICIP</span>
                </span>
                <button type="button" class="btn-help" data-field="icip_sensitivity" title="{{ __('Help') }}">
                  <i class="fa fa-question-circle"></i>
                </button>
              </div>
              <div class="field-input">
                @include('ahg-translation::components.icip-sensitivity-select', [
                    'name' => 'icip_sensitivity',
                    'value' => old('icip_sensitivity', $museum->icip_sensitivity ?? null),
                ])
              </div>
              <div class="field-help" id="help-icip_sensitivity" style="display: none;">
                <div class="help-content">
                  <p class="help-text">{{ __('Cultural-sensitivity classification per ICIP (Indigenous Cultural and Intellectual Property) protocols. Determines who may view, reproduce, or transmit this item. Values resolved from the icip SKOS vocabulary; labels render in the user\'s active language.') }}</p>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

    </div>{{-- end accordion --}}

    {{-- Custom fields an administrator defined for this record type (Admin > Custom fields). --}}
    @include('ahg-custom-fields::partials._edit-fields', ['entityType' => \AhgCustomFields\Services\CustomFieldService::MUSEUM, 'objectId' => $museum->id ?? null])

    {{-- ===== Item Physical Location ===== --}}
    <div class="accordion mb-3">
      <div class="accordion-item">
        <h2 class="accordion-header" id="heading-physical-location">
          <button class="accordion-button collapsed" type="button"
                  data-bs-toggle="collapse" data-bs-target="#collapse-physical-location"
                  aria-expanded="false" aria-controls="collapse-physical-location"
                  style="background-color: var(--ahg-primary, #005837) !important; color: #fff !important;">
            {{ __('Item Physical Location') }}
            <span class="cco-chapter">{{ __('Storage & Access') }}</span>
          </button>
        </h2>
        <div id="collapse-physical-location" class="accordion-collapse collapse" aria-labelledby="heading-physical-location">
          <div class="accordion-body">

            <div class="row mb-3">
              <div class="col-md-6">
                <label class="form-label">{{ __('Storage container') }}</label>
                <select name="item_physical_object_id" class="form-select">
                  <option value="">{{ __('-- Select container --') }}</option>
                  @foreach($physicalObjects ?? [] as $poId => $poName)
                    <option value="{{ $poId }}" @selected(old('item_physical_object_id', $itemLocation['physical_object_id'] ?? '') == $poId)>{{ $poName }}</option>
                  @endforeach
                </select>
                <small class="form-text text-muted">{{ __('Link to a physical storage container') }}</small>
              </div>
              <div class="col-md-6">
                <label class="form-label">{{ __('Item barcode') }}</label>
                <input type="text" name="item_barcode" class="form-control" value="{{ old('item_barcode', $itemLocation['barcode'] ?? '') }}">
              </div>
            </div>

            <h6 class="text-white py-2 px-3 mb-3" style="background-color: var(--ahg-primary, #005837);"><i class="fas fa-box me-2"></i>{{ __('Location within container') }}</h6>
            <div class="row mb-3">
              <div class="col-md-2">
                <label class="form-label">{{ __('Box') }}</label>
                <input type="text" name="item_box_number" class="form-control" value="{{ old('item_box_number', $itemLocation['box_number'] ?? '') }}">
              </div>
              <div class="col-md-2">
                <label class="form-label">{{ __('Folder') }}</label>
                <input type="text" name="item_folder_number" class="form-control" value="{{ old('item_folder_number', $itemLocation['folder_number'] ?? '') }}">
              </div>
              <div class="col-md-2">
                <label class="form-label">{{ __('Shelf') }}</label>
                <input type="text" name="item_shelf" class="form-control" value="{{ old('item_shelf', $itemLocation['shelf'] ?? '') }}">
              </div>
              <div class="col-md-2">
                <label class="form-label">{{ __('Row') }}</label>
                <input type="text" name="item_row" class="form-control" value="{{ old('item_row', $itemLocation['row'] ?? '') }}">
              </div>
              <div class="col-md-2">
                <label class="form-label">{{ __('Position') }}</label>
                <input type="text" name="item_position" class="form-control" value="{{ old('item_position', $itemLocation['position'] ?? '') }}">
              </div>
              <div class="col-md-2">
                <label class="form-label">{{ __('Item #') }}</label>
                <input type="text" name="item_item_number" class="form-control" value="{{ old('item_item_number', $itemLocation['item_number'] ?? '') }}">
              </div>
            </div>

            <div class="row mb-3">
              <div class="col-md-3">
                <label class="form-label">{{ __('Extent value') }}</label>
                <input type="number" step="0.01" name="item_extent_value" class="form-control" value="{{ old('item_extent_value', $itemLocation['extent_value'] ?? '') }}">
              </div>
              <div class="col-md-3">
                <label class="form-label">{{ __('Extent unit') }}</label>
                <select name="item_extent_unit" class="form-select">
                  <option value="">{{ __('-- Select --') }}</option>
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['extent_unit'] ?? [], 'selected' => old('item_extent_unit', $itemLocation['extent_unit'] ?? '')])
                </select>
              </div>
            </div>

            <h6 class="text-white py-2 px-3 mb-3" style="background-color: var(--ahg-primary, #005837);"><i class="fas fa-clipboard-check me-2"></i>{{ __('Condition & Status') }}</h6>
            <div class="row mb-3">
              <div class="col-md-3">
                <label class="form-label">{{ __('Condition') }}</label>
                <select name="item_condition_status" class="form-select">
                  <option value="">{{ __('-- Select --') }}</option>
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['condition_status'] ?? [], 'selected' => old('item_condition_status', $itemLocation['condition_status'] ?? '')])
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">{{ __('Access status') }}</label>
                <select name="item_access_status" class="form-select">
                  @include('ahg-core::components.dropdown-options', ['options' => $dropdowns['access_status'] ?? [], 'selected' => old('item_access_status', $itemLocation['access_status'] ?? 'available')])
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">{{ __('Condition notes') }}</label>
                <input type="text" name="item_condition_notes" class="form-control" value="{{ old('item_condition_notes', $itemLocation['condition_notes'] ?? '') }}">
              </div>
            </div>

            <div class="row mb-3">
              <div class="col-md-12">
                <label class="form-label">{{ __('Location notes') }}</label>
                <textarea name="item_location_notes" class="form-control" rows="2">{{ old('item_location_notes', $itemLocation['notes'] ?? '') }}</textarea>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>

    {{-- ===== Watermark Settings ===== --}}
    <div class="accordion mb-3">
      <div class="accordion-item">
        <h2 class="accordion-header" id="heading-watermark">
          <button class="accordion-button collapsed" type="button"
                  data-bs-toggle="collapse" data-bs-target="#collapse-watermark"
                  aria-expanded="false" aria-controls="collapse-watermark"
                  style="background-color: var(--ahg-primary, #005837) !important; color: #fff !important;">
            {{ __('Watermark Settings') }}
            <span class="cco-chapter">{{ __('Digital Protection') }}</span>
          </button>
        </h2>
        <div id="collapse-watermark" class="accordion-collapse collapse" aria-labelledby="heading-watermark">
          <div class="accordion-body">

            <div class="cco-field">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch"
                       id="watermark_enabled" name="watermark_enabled" value="1"
                       {{ old('watermark_enabled', $watermarkSetting->watermark_enabled ?? 0) ? 'checked' : '' }}
                       style="width: 3em; height: 1.5em;">
                <label class="form-check-label" for="watermark_enabled" style="margin-left: 10px;">
                  <strong>{{ __('Enable watermark for this object') }}</strong>
                </label>
              </div>
            </div>

            <div id="watermark-options" style="{{ old('watermark_enabled', $watermarkSetting->watermark_enabled ?? 0) ? '' : 'display:none;' }}">

              <div class="cco-field">
                <div class="field-header">
                  <label for="watermark_type_id">{{ __('System Watermark') }}</label>
                  <span class="field-badges"><span class="badge badge-optional">{{ __('Optional') }}</span></span>
                </div>
                <div class="field-input">
                  <select name="watermark_type_id" id="watermark_type_id" class="form-select">
                    <option value="">{{ __('Use default') }}</option>
                    @foreach($watermarkTypes ?? [] as $type)
                      <option value="{{ $type->id }}" @selected(old('watermark_type_id', $watermarkSetting->watermark_type_id ?? '') == $type->id)>{{ __($type->name) }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              @if(($customWatermarks ?? collect())->count() > 0)
              <div class="cco-field">
                <div class="field-header">
                  <label for="custom_watermark_id">{{ __('Or use Custom Watermark') }}</label>
                  <span class="field-badges"><span class="badge badge-optional">{{ __('Optional') }}</span></span>
                </div>
                <div class="field-input">
                  <select name="custom_watermark_id" id="custom_watermark_id" class="form-select">
                    <option value="">{{ __('None') }}</option>
                    @foreach($customWatermarks as $custom)
                      <option value="{{ $custom->id }}" @selected(old('custom_watermark_id', $watermarkSetting->custom_watermark_id ?? '') == $custom->id)>
                        {{ $custom->name }}{{ $custom->object_id ? '' : ' (' . __('Global') . ')' }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>
              @endif

              <div class="cco-field" style="background: #fff3cd; border-left-color: #ffc107;">
                <div class="field-header">
                  <label>{{ __('Upload NEW Custom Watermark') }}</label>
                  <span class="field-badges"><span class="badge badge-optional">{{ __('Optional') }}</span></span>
                </div>
                <p class="text-muted small">{{ __('Leave empty to keep existing selection above') }}</p>

                <div class="row g-3">
                  <div class="col-md-6">
                    <label for="new_watermark_name" class="form-label">{{ __('Watermark Name') }}</label>
                    <input type="text" class="form-control" id="new_watermark_name"
                           name="new_watermark_name" placeholder="{{ __('e.g., Company Logo') }}">
                  </div>
                  <div class="col-md-6">
                    <label for="new_watermark_file" class="form-label">{{ __('Watermark Image') }}</label>
                    <input type="file" class="form-control" id="new_watermark_file"
                           name="new_watermark_file" accept="image/png,image/gif">
                    <div class="form-text">{{ __('PNG or GIF with transparency recommended') }}</div>
                  </div>
                </div>

                <div class="row g-3 mt-2">
                  <div class="col-md-6">
                    <label for="new_watermark_position" class="form-label">{{ __('Position') }}</label>
                    @php $wmPosition = old('new_watermark_position', $watermarkSetting->position ?? 'center'); @endphp
                    <select name="new_watermark_position" id="new_watermark_position" class="form-select">
                      @foreach(['center' => 'Center', 'top left' => 'Top Left', 'top center' => 'Top Center', 'top right' => 'Top Right', 'left center' => 'Left Center', 'right center' => 'Right Center', 'bottom left' => 'Bottom Left', 'bottom center' => 'Bottom Center', 'bottom right' => 'Bottom Right', 'repeat' => 'Repeat/Tile'] as $val => $label)
                        <option value="{{ $val }}" @selected($wmPosition == $val)>{{ __($label) }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-md-6">
                    @php $wmOpacity = old('new_watermark_opacity', round(($watermarkSetting->opacity ?? 0.4) * 100)); @endphp
                    <label for="new_watermark_opacity" class="form-label">
                      {{ __('Opacity:') }} <span id="opacity-value">{{ $wmOpacity }}%</span></label>
                    <input type="range" class="form-range" id="new_watermark_opacity"
                           name="new_watermark_opacity" min="10" max="100" step="5"
                           value="{{ $wmOpacity }}">
                  </div>
                </div>

                <div class="form-check mt-3">
                  <input class="form-check-input" type="checkbox" id="new_watermark_global"
                         name="new_watermark_global" value="1">
                  <label class="form-check-label" for="new_watermark_global">
                    {{ __('Make available globally (for all records)') }}
                  </label>
                </div>
              </div>

              <div class="cco-field">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="regenerate_watermark"
                         name="regenerate_watermark" value="1">
                  <label class="form-check-label" for="regenerate_watermark">
                    <strong>{{ __('Regenerate derivatives with new watermark') }}</strong>
                  </label>
                  <div class="form-text">{{ __('Check this to apply the new watermark to existing images. This may take a moment.') }}</div>
                </div>
              </div>

            </div>

          </div>
        </div>
      </div>
    </div>

    {{-- ===== Administration Area ===== --}}
    <div class="accordion mb-3">
      <div class="accordion-item">
        <h2 class="accordion-header" id="admin-heading">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                  data-bs-target="#admin-collapse" aria-expanded="false" aria-controls="admin-collapse"
                  style="background-color: var(--ahg-primary, #005837) !important; color: #fff !important;">
            {{ __('Administration area') }}
          </button>
        </h2>
        <div id="admin-collapse" class="accordion-collapse collapse" aria-labelledby="admin-heading">
          <div class="accordion-body">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label class="form-label fw-bold">{{ __('Source language') }}</label>
                  <div>{{ $sourceCulture ?? 'English' }}</div>
                </div>

                @if(!$isNew && isset($museum->updated_at) && $museum->updated_at)
                <div class="mb-3">
                  <label class="form-label fw-bold">{{ __('Last updated') }}</label>
                  <div>{{ \Carbon\Carbon::parse($museum->updated_at)->format('F j, Y, g:i a') }}</div>
                </div>
                @endif
              </div>

              <div class="col-md-6">
                <div class="mb-3">
                  <label for="displayStandard" class="form-label fw-bold">{{ __('Display standard') }}</label>
                  <select name="displayStandard" id="displayStandard" class="form-select">
                    @foreach($displayStandards ?? [] as $dsId => $dsName)
                      <option value="{{ $dsId }}" @selected(old('displayStandard', $currentDisplayStandard ?? '') == $dsId)>{{ $dsName }}</option>
                    @endforeach
                  </select>
                  <small class="form-text text-muted">{{ __('Select the display standard for this record') }}</small>
                </div>

                <div class="mb-3">
                  <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="displayStandardUpdateDescendants"
                           name="displayStandardUpdateDescendants" value="1">
                    <label class="form-check-label" for="displayStandardUpdateDescendants">
                      {{ __('Make this selection the new default for existing children') }}
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <section class="actions">
      <ul>
        @if(!$isNew)
          <li><a href="{{ route('museum.show', $museum->slug) }}" class="btn atom-btn-outline-light">{{ __('Cancel') }}</a></li>
        @else
          <li><a href="{{ route('museum.browse') }}" class="btn atom-btn-outline-light">{{ __('Cancel') }}</a></li>
        @endif
        <li><input type="submit" class="btn atom-btn-outline-success" value="Save"></li>
      </ul>
    </section>

  </form>
  {!! \AhgCustomFields\Services\FormSections::openFor(ob_get_clean(), $errors->template->keys()) !!}

@push('js')
@include('ahg-core::components.cco-template.script', ['formId' => 'editForm'])
<script>
(function() {
  'use strict';
  document.addEventListener('DOMContentLoaded', function() {
    // Help button toggle
    document.querySelectorAll('.btn-help').forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        var fieldName = this.getAttribute('data-field');
        var helpDiv = document.getElementById('help-' + fieldName);
        if (helpDiv) {
          if (helpDiv.style.display === 'none' || helpDiv.style.display === '') {
            helpDiv.style.display = 'block';
            this.classList.add('active');
          } else {
            helpDiv.style.display = 'none';
            this.classList.remove('active');
          }
        }
      });
    });

    // Generate identifier button
    var genBtn = document.getElementById('btn-generate-identifier');
    if (genBtn) {
      genBtn.addEventListener('click', function(e) {
        e.preventDefault();
        var field = document.getElementById('object_number');
        if (field) {
          var ts = Date.now().toString(36).toUpperCase();
          field.value = 'MUS-' + ts;
        }
      });
    }
  });
  // Watermark toggle
  var enableToggle = document.getElementById('watermark_enabled');
  var optionsDiv = document.getElementById('watermark-options');
  if (enableToggle && optionsDiv) {
    enableToggle.addEventListener('change', function() {
      optionsDiv.style.display = this.checked ? 'block' : 'none';
    });
  }
  // Watermark opacity slider
  var opacitySlider = document.getElementById('new_watermark_opacity');
  var opacityValue = document.getElementById('opacity-value');
  if (opacitySlider && opacityValue) {
    opacitySlider.addEventListener('input', function() {
      opacityValue.textContent = this.value + '%';
    });
  }
  // Clear system watermark when custom selected and vice versa
  var systemSelect = document.getElementById('watermark_type_id');
  var customSelect = document.getElementById('custom_watermark_id');
  if (systemSelect && customSelect) {
    customSelect.addEventListener('change', function() { if (this.value) systemSelect.value = ''; });
    systemSelect.addEventListener('change', function() { if (this.value) customSelect.value = ''; });
  }
})();
</script>
@endpush

@push('css')
<style>
/* CCO Form Styling - Collections Management Dashboard Theme (cloned from AtoM) */
.sidebar-section {
  background: #fff;
  border-radius: 8px;
  padding: 15px;
  margin-bottom: 15px;
  border: 1px solid #ddd;
}
.sidebar-section h4 {
  color: var(--ahg-primary, #005837);
  font-size: 14px;
  font-weight: 700;
  margin-bottom: 12px;
  padding-bottom: 8px;
  border-bottom: 2px solid #e9ecef;
}
.template-list {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.template-option {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 15px;
  font-size: 12px;
  text-decoration: none;
  color: #333;
  background: #f8f9fa;
  border: 1px solid #e0e0e0;
  transition: all 0.2s;
}
.template-option:hover {
  background: #e9ecef;
  text-decoration: none;
  color: var(--ahg-primary, #005837);
}
.template-option.active {
  background: var(--ahg-primary, #005837);
  color: #fff;
  border-color: var(--ahg-primary, #005837);
}
.template-option i { margin-right: 5px; font-size: 11px; }
.progress-container {
  display: flex;
  align-items: center;
  gap: 10px;
}
.progress {
  flex: 1;
  height: 20px;
  background: #e9ecef;
  border-radius: 10px;
  overflow: hidden;
}
.progress-bar {
  height: 100%;
  border-radius: 10px;
  transition: width 0.3s;
}
.completeness-value { font-weight: 700; min-width: 40px; }
.btn-cco-guide {
  background: var(--ahg-primary, #005837);
  color: #fff;
  border: none;
}
.btn-cco-guide:hover { background: #145043; color: #fff; }
.legend-list { list-style: none; padding: 0; margin: 0; }
.legend-list li { margin-bottom: 6px; font-size: 12px; }
.badge-required { background: #e74c3c; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 10px; }
.badge-recommended { background: #f39c12; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 10px; }
.badge-optional { background: #95a5a6; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 10px; }

/* Accordion Sections */
.cco-cataloguing-form .accordion-item {
  border: none;
  margin-bottom: 10px;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #ddd;
}
.cco-cataloguing-form .accordion-button {
  background: var(--ahg-primary, #005837) !important;
  color: #fff !important;
}
.cco-cataloguing-form .accordion-button:not(.collapsed) {
  background: var(--ahg-primary, #005837) !important;
  color: #fff !important;
}
.cco-cataloguing-form .accordion-button.collapsed {
  background-color: var(--ahg-primary, #005837);
  color: #fff;
}
.cco-cataloguing-form .accordion-button::after {
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23ffffff'%3e%3cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'//%3e%3c/svg%3e");
}
.cco-cataloguing-form .accordion-button:focus { box-shadow: none; }
.cco-cataloguing-form .accordion-body { padding: 20px; background: #fff; }
.cco-chapter {
  margin-left: 15px;
  float: right;
  font-size: 11px;
  opacity: 1;
  font-weight: normal;
}

h1.multiline .sub {
  display: block;
  font-size: 0.6em;
  color: #666;
  font-weight: normal;
}

.help-text { font-size: 13px; color: #666; margin: 0; }

/* Category Description */
.category-description {
  font-size: 13px;
  color: #666;
  margin-bottom: 16px;
  padding: 8px 12px;
  background: #f0f4f8;
  border-radius: 4px;
  border-left: 3px solid var(--ahg-primary, #005837);
}

/* CCO Field Wrapper */
.cco-field {
  margin-bottom: 16px;
  padding: 12px 15px;
  border-left: 3px solid #dee2e6;
  background: #fafbfc;
  border-radius: 0 4px 4px 0;
}
.cco-field.level-required {
  border-left-color: #e74c3c;
  background: #fef9f9;
}
.cco-field.level-recommended {
  border-left-color: #f39c12;
  background: #fefcf5;
}
.cco-field.level-optional {
  border-left-color: #dee2e6;
  background: #fafbfc;
}

/* Field Header */
.cco-field .field-header {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 8px;
}
.cco-field .field-header label {
  font-weight: 600;
  font-size: 14px;
  color: #333;
  margin-bottom: 0;
}
.cco-field .field-header label .required {
  color: #e74c3c;
  font-weight: 700;
  margin-left: 2px;
}

/* Field Badges */
.field-badges {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-left: auto;
}
.badge-cco {
  background: #3498db;
  color: #fff;
  padding: 2px 8px;
  border-radius: 3px;
  font-size: 10px;
  font-weight: 600;
}
.badge-vocab {
  background: #8e44ad;
  color: #fff;
  padding: 2px 8px;
  border-radius: 3px;
  font-size: 10px;
  font-weight: 600;
}
.badge-vocab i {
  margin-right: 3px;
}

/* Help Button */
.btn-help {
  background: none;
  border: 1px solid #ccc;
  border-radius: 50%;
  width: 24px;
  height: 24px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #999;
  padding: 0;
  font-size: 13px;
  transition: all 0.2s;
  flex-shrink: 0;
}
.btn-help:hover,
.btn-help.active {
  color: #3498db;
  border-color: #3498db;
  background: #ebf5fb;
}

/* Field Input */
.cco-field .field-input {
  margin-bottom: 0;
}

/* Field Help */
.cco-field .field-help {
  margin-top: 8px;
  padding: 10px 12px;
  background: #ebf5fb;
  border-radius: 4px;
  border: 1px solid #bee5eb;
}
.cco-field .field-help .help-content .help-text {
  font-size: 12px;
  color: #555;
  margin: 0;
}
</style>
@endpush
@endsection

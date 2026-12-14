{{--
  New Ingest / Edit Ingest Configuration - Heratio
  Migrated from AtoM ahgIngestPlugin ingest/configureSuccess.php

  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems

  This file is part of Heratio.
  Heratio is free software under the GNU AGPL v3.
--}}
@extends('theme::layouts.1col')
@section('title', $isNew ? __('New Ingest') : __('Edit Ingest Configuration'))

@section('content')
<h1>{{ $isNew ? __('New Ingest') : __('Edit Ingest Configuration') }}</h1>

<nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ url('/admin') }}">{{ __('Admin') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('ingest.index') }}">{{ __('Ingestion Manager') }}</a></li>
        <li class="breadcrumb-item active">{{ $isNew ? __('New Ingest') : __('Edit Configuration') }}</li>
    </ol>
</nav>

{{-- Wizard Progress --}}
<div class="mb-4">
    <div class="d-flex justify-content-between text-center">
        <div class="flex-fill"><span class="badge bg-primary rounded-pill">1</span><br><small class="fw-bold">{{ __('Configure') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">2</span><br><small class="text-muted">{{ __('Upload') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">3</span><br><small class="text-muted">{{ __('Map') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">4</span><br><small class="text-muted">{{ __('Validate') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">5</span><br><small class="text-muted">{{ __('Preview') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">6</span><br><small class="text-muted">{{ __('Commit') }}</small></div>
    </div>
    <div class="progress mt-2" style="height:4px;">
        <div class="progress-bar" style="width:8%"></div>
    </div>
</div>

@php
    $sectorVal = old('sector', $session->sector ?? 'archive');
    $standardVal = old('standard', $session->standard ?? 'isadg');
    $placementVal = old('parent_placement', $session->parent_placement ?? 'top_level');
    $entityTypeVal = old('entity_type', $session->entity_type ?? 'description');
@endphp

<form method="POST" action="{{ route('ingest.configure', $session->id ?? null) }}">
    @csrf

    <div class="row">
        {{-- Left Column: Core Settings --}}
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-cog me-2"></i>{{ __('Ingest Settings') }}</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="title" class="form-label">{{ __('Session Title') }}</label>
                        <input type="text" class="form-control" id="title" name="title"
                               value="{{ old('title', $session->title ?? '') }}" maxlength="500" placeholder="{{ __('e.g. Annual Report Collection 2024') }}">
                    </div>

                    <div class="mb-3">
                        <span class="form-label d-block" id="entity-type-label">{{ __('Record Type') }} <span class="text-danger">*</span></span>
                        <div class="btn-group w-100" role="group" aria-labelledby="entity-type-label">
                            <input type="radio" class="btn-check" name="entity_type" id="entity_type_description"
                                   value="description" @checked($entityTypeVal === 'description')>
                            <label class="btn btn-outline-primary" for="entity_type_description">
                                <i class="fas fa-archive me-1" aria-hidden="true"></i>{{ __('Descriptions and objects') }}
                            </label>
                            <input type="radio" class="btn-check" name="entity_type" id="entity_type_accession"
                                   value="accession" @checked($entityTypeVal === 'accession')>
                            <label class="btn btn-outline-primary" for="entity_type_accession">
                                <i class="fas fa-clipboard-list me-1"></i>{{ __('Accessions') }}
                            </label>
                        </div>
                        <small class="text-muted">{{ __('Choose whether to import descriptions (archive, library, museum, gallery) or accession records') }}</small>
                    </div>

                    <div class="row" id="sector-standard-row">
                        <div class="col-md-6 mb-3">
                            <label for="sector" class="form-label">{{ __('Sector') }} <span class="text-danger">*</span></label>
                            <select class="form-select" id="sector" name="sector">
                                @foreach($vocab['sectors'] as $val => $label)
                                    <option value="{{ $val }}" @selected($sectorVal === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="standard" class="form-label">{{ __('Descriptive Standard') }} <span class="text-danger">*</span></label>
                            <select class="form-select" id="standard" name="standard">
                                @foreach($vocab['standards'] as $val => $label)
                                    <option value="{{ $val }}" data-sectors="{{ \AhgIngest\Services\IngestVocabulary::STANDARD_SECTORS[$val] ?? '' }}" @selected($standardVal === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3" data-descriptions-only>
                        <label for="repository_id" class="form-label">{{ __('Repository') }}</label>
                        <select class="form-select" id="repository_id" name="repository_id">
                            <option value="">{{ __('- Select repository -') }}</option>
                            @foreach($repositories as $repo)
                                <option value="{{ $repo->id }}" @selected(old('repository_id', $session->repository_id ?? '') == $repo->id)>{{ $repo->name !== null && trim($repo->name) !== '' ? $repo->name : __('Untitled repository (#:id)', ['id' => $repo->id]) }}</option>
                            @endforeach
                        </select>
                    </div>

                    @php
                        $pubVal = json_decode((string) ($session->config ?? ''), true)['publication_status'] ?? 'draft';
                        $mayPublish = \AhgCore\Services\AclService::hasPermission(auth()->id(), 'publish');
                    @endphp
                    <div class="mb-3" data-descriptions-only>
                        <label for="publication_status" class="form-label">{{ __('Publication status of the imported records') }}</label>
                        <select class="form-select" id="publication_status" name="publication_status">
                            @foreach($vocab['publication'] as $val => $label)
                                @if($val === 'draft' || $mayPublish)
                                    <option value="{{ $val }}" @selected($val === 'published' ? $pubVal === 'published' : $pubVal !== 'published')>{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                        <small class="text-muted">{{ __('Gallery and museum imports create gallery artworks or museum objects with their artist, medium, dimensions and dates, as the editor does.') }}</small>
                    </div>
                </div>
            </div>

            {{-- Hierarchy Placement --}}
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-sitemap me-2"></i>{{ __('Hierarchy Placement') }}</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <p class="form-label">{{ __('Where should imported records be placed?') }}</p>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="parent_placement" id="placement_top" value="top_level" @checked($placementVal === 'top_level')>
                            <label class="form-check-label" for="placement_top">{{ __('Top-level (directly under root)') }}</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="parent_placement" id="placement_existing" value="existing" @checked($placementVal === 'existing')>
                            <label class="form-check-label" for="placement_existing">{{ __('Under an existing record') }}</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="parent_placement" id="placement_new" value="new" @checked($placementVal === 'new')>
                            <label class="form-check-label" for="placement_new">{{ __('Create a new parent record') }}</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="parent_placement" id="placement_csv" value="csv_hierarchy" @checked($placementVal === 'csv_hierarchy')>
                            <label class="form-check-label" for="placement_csv">{{ __('Use hierarchy from the file (legacyId / parentId, or the nesting of an EAD file)') }}</label>
                        </div>
                    </div>

                    <div id="existing-parent-panel" class="mb-3" style="display:none;">
                        <label for="parent_search" class="form-label">{{ __('Search for parent record') }} <span class="text-danger" id="parent-required">*</span></label>
                        <input type="text" class="form-control" id="parent_search" value="{{ old('parent_search', $parentTitle ?? '') }}" name="parent_search" placeholder="{{ __('Type to search...') }}" autocomplete="off">
                        <div class="form-text" id="parent-help"></div>
                        @error('parent_id')<div class="text-danger small">{{ $message }}</div>@enderror
                        <input type="hidden" name="parent_id" id="parent_id" value="{{ old('parent_id', $session->parent_id ?? '') }}">
                        <div id="parent_results" class="list-group mt-1"></div>
                    </div>

                    <div id="new-parent-panel" style="display:none;">
                        <div class="mb-3">
                            <label for="new_parent_title" class="form-label">{{ __('New parent title') }}</label>
                            <input type="text" class="form-control" id="new_parent_title" name="new_parent_title" maxlength="500" value="{{ old('new_parent_title', $session->new_parent_title ?? '') }}">
                        </div>
                        <div class="mb-3">
                            <label for="new_parent_level" class="form-label">{{ __('Level of description') }}</label>
                            <select class="form-select" id="new_parent_level" name="new_parent_level">
                                @include('ahg-core::components.dropdown-options', ['options' => $vocab['levels'], 'selected' => old('new_parent_level', $session->new_parent_level ?? \AhgIngest\Services\IngestVocabulary::defaultParentLevel())])
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Output Options --}}
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-cogs me-2"></i>{{ __('Output Options') }}</h5></div>
                <div class="card-body">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="output_create_records" name="output_create_records" value="1" @checked($session->output_create_records ?? true)>
                        <label class="form-check-label" for="output_create_records">{{ __('Create records') }}</label>
                        <small class="text-muted d-block">{{ __('Off: the file is checked and reported on, and nothing is created.') }}</small>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="output_generate_sip" name="output_generate_sip" value="1" @checked($session->output_generate_sip ?? false)>
                        <label class="form-check-label" for="output_generate_sip">{{ __('Generate SIP package') }}</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="output_generate_aip" name="output_generate_aip" value="1" @checked($session->output_generate_aip ?? false)>
                        <label class="form-check-label" for="output_generate_aip">{{ __('Generate AIP package') }}</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="output_generate_dip" name="output_generate_dip" value="1" @checked($session->output_generate_dip ?? false)>
                        <label class="form-check-label" for="output_generate_dip">{{ __('Generate DIP package') }}</label>
                    </div>
                    <hr>
                    <h6>{{ __('Derivatives') }}</h6>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="derivative_thumbnails" name="derivative_thumbnails" value="1" @checked($session->derivative_thumbnails ?? true)>
                        <label class="form-check-label" for="derivative_thumbnails">{{ __('Generate thumbnails') }}</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="derivative_reference" name="derivative_reference" value="1" @checked($session->derivative_reference ?? true)>
                        <label class="form-check-label" for="derivative_reference">{{ __('Generate reference images') }}</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Full-width: Processing Options --}}
    <div class="card mb-4">
        <div class="card-header bg-info text-white"><h5 class="mb-0"><i class="fas fa-brain me-2"></i>{{ __('Processing Options') }}</h5></div>
        <div class="card-body">
            <p class="text-muted mb-3">{{ __('Select AI and processing actions to run on ingested records after commit. Only services enabled in Admin › Settings › Ingest are shown.') }}</p>
            @php $anyProcessing = collect($processingAvailable ?? [])->contains(true); @endphp
            @unless($anyProcessing)
                <div class="alert alert-light border mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('No processing services are currently enabled. An administrator can enable them in Settings › Ingest.') }}</div>
            @else
            <div class="row">
                @if($processingAvailable['virus_scan'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_virus_scan" name="process_virus_scan" value="1" @checked($session->process_virus_scan ?? true)>
                        <label class="form-check-label" for="process_virus_scan"><i class="fas fa-shield-virus text-danger me-1"></i>{{ __('Virus Scan') }}</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('ClamAV malware scan') }}</small>
                </div>
                @endif
                @if($processingAvailable['ocr'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_ocr" name="process_ocr" value="1" @checked($session->process_ocr ?? false)>
                        <label class="form-check-label" for="process_ocr"><i class="fas fa-file-alt text-primary me-1"></i>OCR</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('Tesseract text extraction') }}</small>
                </div>
                @endif
                @if($processingAvailable['ner'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_ner" name="process_ner" value="1" @checked($session->process_ner ?? false)>
                        <label class="form-check-label" for="process_ner"><i class="fas fa-tags text-success me-1"></i>NER</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('Named entity extraction') }}</small>
                </div>
                @endif
                @if($processingAvailable['summarize'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_summarize" name="process_summarize" value="1" @checked($session->process_summarize ?? false)>
                        <label class="form-check-label" for="process_summarize"><i class="fas fa-compress-alt text-warning me-1"></i>{{ __('Summarize') }}</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('Auto-generate summaries') }}</small>
                </div>
                @endif
                @if($processingAvailable['spellcheck'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_spellcheck" name="process_spellcheck" value="1" @checked($session->process_spellcheck ?? false)>
                        <label class="form-check-label" for="process_spellcheck"><i class="fas fa-spell-check text-info me-1"></i>{{ __('Spell Check') }}</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('aspell grammar check') }}</small>
                </div>
                @endif
                @if($processingAvailable['format_id'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_format_id" name="process_format_id" value="1" @checked($session->process_format_id ?? false)>
                        <label class="form-check-label" for="process_format_id"><i class="fas fa-fingerprint text-secondary me-1"></i>{{ __('Format ID') }}</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('Siegfried PRONOM identification') }}</small>
                </div>
                @endif
                @if($processingAvailable['face_detect'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_face_detect" name="process_face_detect" value="1" @checked($session->process_face_detect ?? false)>
                        <label class="form-check-label" for="process_face_detect"><i class="fas fa-user-circle text-dark me-1"></i>{{ __('Face Detection') }}</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('Detect & match faces') }}</small>
                </div>
                @endif
                @if($processingAvailable['normalize'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_normalize" name="process_normalize" value="1" @checked($session->process_normalize ?? false)>
                        <label class="form-check-label" for="process_normalize"><i class="fas fa-shield-alt text-success me-1"></i>{{ __('Normalize (preservation master)') }}</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('Create an open-format preservation copy (TIFF/PDF-A/WAV...)') }}</small>
                </div>
                @endif
                @if($processingAvailable['translate'] ?? false)
                <div class="col-md-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="process_translate" name="process_translate" value="1" @checked($session->process_translate ?? false)>
                        <label class="form-check-label" for="process_translate"><i class="fas fa-language text-primary me-1"></i>{{ __('Translate') }}</label>
                    </div>
                    <small class="text-muted d-block ms-4">{{ __('Argos offline translation') }}</small>
                </div>
                @endif
            </div>
            @endunless
        </div>
    </div>

    <div class="d-flex justify-content-between">
        <a href="{{ route('ingest.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>{{ __('Back to Dashboard') }}
        </a>
        <button type="submit" class="btn atom-btn-white">
            {{ __('Next: Upload Files') }} <i class="fas fa-arrow-right ms-1"></i>
        </button>
    </div>
</form>

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var radios = document.querySelectorAll('input[name="parent_placement"]');
    var existingPanel = document.getElementById('existing-parent-panel');
    var newPanel = document.getElementById('new-parent-panel');

    function togglePanels() {
        var val = document.querySelector('input[name="parent_placement"]:checked').value;
        // With the hierarchy from the file, the record chosen here is the one
        // rows without a parent of their own go under.
        existingPanel.style.display = (val === 'existing' || val === 'csv_hierarchy') ? '' : 'none';
        document.getElementById('parent-required').style.display = val === 'existing' ? '' : 'none';
        document.getElementById('parent-help').textContent = val === 'csv_hierarchy' ? @js(__('Optional. Rows without a parent of their own go under this record.')) : '';
        newPanel.style.display = val === 'new' ? '' : 'none';
    }
    radios.forEach(function(r) { r.addEventListener('change', togglePanels); });
    togglePanels();

    // Entity type toggle
    var entityRadios = document.querySelectorAll('input[name="entity_type"]');
    var sectorStandardRow = document.getElementById('sector-standard-row');
    var hierarchyCard = document.querySelector('input[name="parent_placement"]').closest('.card');
    var sectorSel = document.getElementById('sector');

    function toggleEntityType() {
        var val = document.querySelector('input[name="entity_type"]:checked').value;
        sectorStandardRow.style.display = val === 'accession' ? 'none' : '';
        hierarchyCard.style.display = val === 'accession' ? 'none' : '';
        document.querySelectorAll('[data-descriptions-only]').forEach(function(el) { el.style.display = val === 'accession' ? 'none' : ''; });
        if (val === 'accession') { sectorSel.value = 'archive'; sectorSel.dispatchEvent(new Event('change')); }
    }
    entityRadios.forEach(function(r) { r.addEventListener('change', toggleEntityType); });

    // Filter standards by sector
    var standardSel = document.getElementById('standard');
    function filterStandards() {
        var sector = sectorSel.value;
        var currentVal = standardSel.value;
        var firstVisible = null, currentVisible = false;
        for (var i = 0; i < standardSel.options.length; i++) {
            var opt = standardSel.options[i];
            var sectors = (opt.getAttribute('data-sectors') || '').split(',');
            var show = sectors.indexOf(sector) !== -1;
            opt.style.display = show ? '' : 'none';
            opt.disabled = !show;
            if (show && !firstVisible) firstVisible = opt.value;
            if (show && opt.value === currentVal) currentVisible = true;
        }
        if (!currentVisible && firstVisible) standardSel.value = firstVisible;
    }
    sectorSel.addEventListener('change', filterStandards);
    filterStandards();
    toggleEntityType();

    // Parent search autocomplete
    var searchInput = document.getElementById('parent_search');
    var parentIdInput = document.getElementById('parent_id');
    var resultsDiv = document.getElementById('parent_results');
    var debounce;
    searchInput.addEventListener('input', function() {
        clearTimeout(debounce);
        parentIdInput.value = ''; // only a record picked from the list counts
        var q = this.value.trim();
        if (q.length < 2) { resultsDiv.innerHTML = ''; return; }
        debounce = setTimeout(function() {
            fetch('{{ route("informationobject.autocomplete") }}?query=' + encodeURIComponent(q), {
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var items = Array.isArray(data) ? data : (data.data || []);
                resultsDiv.innerHTML = '';
                items.forEach(function(item) {
                    var a = document.createElement('a');
                    a.className = 'list-group-item list-group-item-action';
                    a.href = '#';
                    a.textContent = (item.identifier ? '[' + item.identifier + '] ' : '') + (item.name || item.title || '');
                    a.addEventListener('click', function(e) {
                        e.preventDefault();
                        parentIdInput.value = item.id;
                        searchInput.value = item.name || item.title || '';
                        resultsDiv.innerHTML = '';
                    });
                    resultsDiv.appendChild(a);
                });
            });
        }, 300);
    });
});
</script>
@endpush
@endsection

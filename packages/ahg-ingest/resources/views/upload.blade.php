{{--
  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems
  Email: johan@plainsailingisystems.co.za

  This file is part of Heratio.

  Heratio is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published by
  the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.
--}}
@extends('theme::layouts.1col')

@section('title', __('Upload Files'))

@section('content')
@php
    $session = $session ?? null;
    $files = $files ?? [];
    $spEnabled = class_exists(\AhgSharePoint\Services\SharePointBrowserService::class);
    $spTenants = $spTenants ?? [];
    $isAccessions = ($session->entity_type ?? '') === 'accession';
@endphp

<h1>{{ __('Upload Files') }}</h1>

<nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('ingest.index') }}">{{ __('Ingestion Manager') }}</a></li>
        <li class="breadcrumb-item">{{ ($session->title ?? '') ?: __('Session #:id', ['id' => $session->id ?? '']) }}</li>
        <li class="breadcrumb-item active" aria-current="page">{{ __('Upload') }}</li>
    </ol>
</nav>

<div class="mb-4">
    <div class="d-flex justify-content-between text-center">
        <div class="flex-fill"><span class="badge bg-success rounded-pill">1</span><br><small class="text-muted">{{ __('Configure') }}</small></div>
        <div class="flex-fill"><span class="badge bg-primary rounded-pill">2</span><br><small class="fw-bold">{{ __('Upload') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">3</span><br><small class="text-muted">{{ __('Map') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">4</span><br><small class="text-muted">{{ __('Validate') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">5</span><br><small class="text-muted">{{ __('Preview') }}</small></div>
        <div class="flex-fill"><span class="badge bg-secondary rounded-pill">6</span><br><small class="text-muted">{{ __('Commit') }}</small></div>
    </div>
    <div class="progress mt-2" style="height: 4px;">
        <div class="progress-bar" style="width: 25%"></div>
    </div>
</div>

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row">
    <div class="col-md-8">

        <ul class="nav nav-tabs mb-3" id="ingestSourceTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-fileupload-tab" data-bs-toggle="tab" data-bs-target="#tab-fileupload" type="button" role="tab">
                    <i class="fas fa-cloud-upload-alt me-1"></i>{{ __('File / Directory') }}
                </button>
            </li>
            @if($spEnabled)
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-sharepoint-tab" data-bs-toggle="tab" data-bs-target="#tab-sharepoint" type="button" role="tab">
                    <i class="fab fa-microsoft me-1"></i>{{ __('From SharePoint') }}
                </button>
            </li>
            @endif
        </ul>

        <div class="tab-content" id="ingestSourceTabsContent">

            <div class="tab-pane fade show active" id="tab-fileupload" role="tabpanel">
                <form method="post" enctype="multipart/form-data" action="{{ route('ingest.upload', ['id' => $session->id ?? 0]) }}">
                    @csrf

                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-cloud-upload-alt me-2"></i>{{ __('Upload File') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="ingest_file" class="form-label">{{ __('Select CSV, Excel, ZIP, or EAD file') }}</label>
                                <div id="drop-zone" class="border border-2 border-dashed rounded p-5 text-center mb-3">
                                    <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                    <p class="mb-1">{{ __('Drag and drop file here, or click to browse') }}</p>
                                    <small class="text-muted">{{ __('Supported: CSV, Excel (XLSX/XLS, first sheet), ZIP (with CSV + digital objects), EAD XML') }}</small>
                                    <input type="file" class="form-control mt-3" id="ingest_file" name="ingest_file"
                                           accept=".csv,.xlsx,.xls,.zip,.xml,.ead">
                                </div>
                                <div id="file-info" class="alert alert-info" style="display:none;"></div>
                            </div>

                            @if($mayUseServerFolder ?? false)
                            <hr>

                            <div class="mb-3">
                                <label for="directory_path" class="form-label">{{ __('Or enter a server directory path') }}</label>
                                <input type="text" class="form-control" id="directory_path" name="directory_path" value="{{ old('directory_path') }}"
                                       placeholder="{{ __('/path/to/files/on/server') }}">
                                <small class="text-muted">{{ __('For large batches, point to a directory on the server instead of uploading. The files are copied; the originals stay where they are.') }}</small>
                            </div>
                            @endif
                        </div>
                    </div>

                    <div class="card mb-4 border-success">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-folder-open me-2"></i>{{ __('Select a local folder') }}</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small mb-2" id="folder-help">{{ __('Upload every file in a folder from your computer. One record is created per file (the filename becomes the title); add shared metadata on the next step.') }}</p>
                            <input type="file" class="form-control" id="folder_files" aria-label="{{ __('Select a local folder') }}" aria-describedby="folder-help" name="folder_files[]" webkitdirectory directory multiple>
                            <div id="folder-info" class="alert alert-success mt-2" style="display:none;"></div>

                            <div class="mt-3">
                                <label for="folder_provenance" class="form-label small mb-1">{{ __('Source / donor / acquisition (optional)') }}</label>
                                <textarea class="form-control" id="folder_provenance" name="folder_provenance" rows="2"
                                          placeholder="{{ __('e.g. Donated by the Smith family, 2026; transferred from the regional office.') }}">{{ old('folder_provenance') }}</textarea>
                                <div class="form-text">{{ __('Recorded as a custodial provenance entry on every record in this batch (chain-of-custody / where these files came from).') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('ingest.configure', ['id' => $session->id ?? 0]) }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}
                        </a>
                        @if(collect($files)->where('status', 'parsed')->isNotEmpty())
                        <a href="{{ route('ingest.map', ['id' => $session->id ?? 0]) }}" class="btn btn-outline-primary">{{ __('Continue with the files already uploaded') }}</a>
                        @endif
                        <button type="submit" class="btn btn-primary" id="btn-upload">
                            {{ __('Upload & Continue') }} <i class="fas fa-arrow-right ms-1"></i>
                        </button>
                    </div>
                </form>

                @if(Route::has('scan.folders.create'))
                <div class="card mb-4 border-info">
                    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="mb-1"><i class="fas fa-eye me-2 text-info"></i>{{ __('Prefer a hands-off, automated transfer?') }}</h6>
                            <p class="text-muted small mb-0">{{ __('Set up a watched folder: drop files into it and they ingest automatically (Archivematica-style), no manual upload needed.') }}</p>
                        </div>
                        <a href="{{ route('scan.folders.create') }}" class="btn btn-outline-info">
                            <i class="fas fa-folder-plus me-1"></i>{{ __('Set up watched folder') }}
                        </a>
                    </div>
                </div>
                @endif

                @unless($isAccessions)
                {{-- #1328 Resumable / chunked upload for large (>1GB) single files
                     (TIFF/JP2/video/3D). Sends the file in small chunks so it is not
                     bounded by post_max_size, resumes after an interruption, and on
                     completion becomes a new record. --}}
                <div class="card mb-4 border-primary">
                    <div class="card-header d-flex align-items-center">
                        <h5 class="mb-0"><i class="fas fa-server me-2"></i>{{ __('Large file (resumable upload)') }}</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">{{ __('For a single large digital object that exceeds the normal upload limit. The file is sent in chunks and can resume after a dropped connection; when finished it becomes a new record, named after the file.') }}</p>
                        <div id="rz-drop" class="border border-2 border-dashed rounded p-4 text-center mb-3">
                            <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                            <p class="mb-1">{{ __('Choose a large file') }}</p>
                            <input type="file" class="form-control mt-2" id="rz-file" aria-label="{{ __('Choose a large file') }}">
                        </div>
                        <div id="rz-progress-wrap" class="mb-2" style="display:none;">
                            <div class="d-flex justify-content-between small">
                                <span id="rz-status">{{ __('Uploading...') }}</span><span id="rz-pct">0%</span>
                            </div>
                            <div class="progress" style="height:1.25rem;">
                                <div id="rz-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width:0%"></div>
                            </div>
                        </div>
                        <div id="rz-result"></div>
                        <button type="button" class="btn btn-primary" id="rz-start" disabled>
                            <i class="fas fa-upload me-1"></i>{{ __('Start resumable upload') }}
                        </button>
                    </div>
                </div>
                @endunless
            </div>

            @if($spEnabled)
            <div class="tab-pane fade" id="tab-sharepoint" role="tabpanel">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fab fa-microsoft me-2"></i>{{ __('Import from SharePoint') }}</h5>
                    </div>
                    <div class="card-body">

                        @if(empty($spTenants))
                            <div class="alert alert-warning mb-0">
                                {{ __('No SharePoint tenants are configured.') }}
                            </div>
                        @else

                        <form method="post" id="sp-import-form" action="{{ route('ingest.sharepoint.import', ['id' => $session->id ?? 0]) }}">
                            @csrf

                            <div class="mb-3">
                                <label for="sp_tenant" class="form-label">{{ __('SharePoint tenant') }}</label>
                                <select class="form-select" id="sp_tenant" name="sp_tenant_id">
                                    @foreach($spTenants as $t)
                                        <option value="{{ (int) $t->id }}">{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="sp_site" class="form-label">{{ __('Site') }}</label>
                                <select class="form-select" id="sp_site"><option value="">{{ __('- Loading sites... -') }}</option></select>
                            </div>
                            <div class="mb-3">
                                <label for="sp_drive" class="form-label">{{ __('Drive (document library)') }}</label>
                                <select class="form-select" id="sp_drive" disabled><option value="">{{ __('- Select a site first -') }}</option></select>
                                <input type="hidden" name="sp_drive_id" id="sp_drive_id_hidden">
                                <input type="hidden" name="sp_drive_name" id="sp_drive_name_hidden">
                                <input type="hidden" name="sp_site_id" id="sp_site_id_hidden">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Items') }}</label>
                                <div id="sp-tree" class="border rounded p-3" style="max-height: 360px; overflow-y: auto;">
                                    <small class="text-muted">{{ __('Select a drive to browse files') }}</small>
                                </div>
                            </div>

                            <div id="sp-selected-count" class="mb-3"></div>

                            <div class="d-flex justify-content-between">
                                <a href="{{ route('ingest.configure', ['id' => $session->id ?? 0]) }}" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}
                                </a>
                                <button type="submit" class="btn btn-primary" id="sp-import-btn" disabled>
                                    {{ __('Import selected & continue') }} <i class="fas fa-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </form>

                        @endif
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('Session Info') }}</h5>
            </div>
            <div class="card-body">
                @php
                    $sectorName = \AhgIngest\Services\IngestVocabulary::sectors()[$session->sector ?? ''] ?? ucfirst($session->sector ?? '');
                @endphp
                <ul class="list-unstyled mb-0">
                    @if($isAccessions)
                    <li><strong>{{ __('Record Type') }}:</strong> {{ __('Accessions') }}</li>
                    @else
                    <li><strong>{{ __('Sector:') }}</strong> {{ $sectorName }}</li>
                    <li><strong>{{ __('Standard:') }}</strong> {{ \AhgIngest\Services\IngestVocabulary::standards()[$session->standard ?? ''] ?? '' }}</li>
                    <li><strong>{{ __('Placement:') }}</strong> {{ ['top_level' => __('Top-level (directly under root)'), 'existing' => __('Under an existing record'), 'new' => __('Create a new parent record'), 'csv_hierarchy' => __('Hierarchy from the file')][$session->parent_placement ?? 'top_level'] ?? '' }}</li>
                    @endif
                </ul>
            </div>
        </div>

        @if(count($files ?? []) > 0)
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-file me-2"></i>{{ __('Uploaded Files') }}</h5>
            </div>
            <div class="card-body">
                @foreach($files as $f)
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <i class="fas fa-file-{{ ($f->file_type ?? '') === 'csv' ? 'csv' : (($f->file_type ?? '') === 'zip' ? 'archive' : (($f->file_type ?? '') === 'sharepoint' ? 'cloud' : 'code')) }} me-1"></i>
                            <small>{{ $f->original_name ?? '' }}</small>
                        </div>
                        @if(($f->status ?? '') === 'error')<small class="text-danger">{{ $f->error_message ?: __('The file could not be read.') }}</small>@endif
                        <small class="text-muted">{{ ($f->row_count ?? 0) ? __(':n rows', ['n' => $f->row_count]) : '' }}</small>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-download me-2"></i>{{ __('Templates') }}</h5>
            </div>
            <div class="card-body">
                <a href="{{ route('ingest.template', ['sector' => $isAccessions ? 'accession' : ($session->sector ?: 'archive')]) }}"
                   class="btn btn-outline-secondary btn-sm w-100">
                    <i class="fas fa-download me-1"></i>{{ __('Download CSV template for :sector', ['sector' => $isAccessions ? __('Accessions') : $sectorName]) }}
                </a>
                @if(! $isAccessions && in_array($session->sector ?? '', ['gallery', 'museum'], true))
                    <a href="{{ route('ingest.template', ['sector' => $session->sector, 'format' => 'xlsx']) }}"
                       class="btn btn-outline-secondary btn-sm w-100 mt-2">
                        <i class="fas fa-file-excel me-1"></i>{{ __('Download Excel template for :sector', ['sector' => $sectorName]) }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var dropZone = document.getElementById('drop-zone');
    var fileInput = document.getElementById('ingest_file');
    var fileInfo = document.getElementById('file-info');

    if (dropZone) {
        ['dragenter', 'dragover'].forEach(function(ev) {
            dropZone.addEventListener(ev, function(e) { e.preventDefault(); dropZone.classList.add('border-primary', 'bg-light'); });
        });
        ['dragleave', 'drop'].forEach(function(ev) {
            dropZone.addEventListener(ev, function(e) { e.preventDefault(); dropZone.classList.remove('border-primary', 'bg-light'); });
        });
        dropZone.addEventListener('drop', function(e) {
            if (e.dataTransfer.files.length > 0) { fileInput.files = e.dataTransfer.files; showFileInfo(e.dataTransfer.files[0]); }
        });
        dropZone.addEventListener('click', function(e) { if (e.target !== fileInput) fileInput.click(); });
        fileInput.addEventListener('change', function() { if (this.files.length > 0) showFileInfo(this.files[0]); });
    }

    function showFileInfo(file) {
        var size = (file.size / 1024 / 1024).toFixed(2);
        fileInfo.style.display = '';
        fileInfo.textContent = file.name + ' (' + size + ' MB)';
    }

    var folderInput = document.getElementById('folder_files');
    var folderInfo = document.getElementById('folder-info');
    if (folderInput) {
        folderInput.addEventListener('change', function () {
            var n = this.files ? this.files.length : 0;
            if (n > 0) {
                var total = 0;
                for (var i = 0; i < this.files.length; i++) { total += this.files[i].size; }
                folderInfo.style.display = '';
                folderInfo.textContent = @js(__(':n files selected (:mb MB). One record will be created per file.')).replace(':n', n).replace(':mb', (total / 1024 / 1024).toFixed(2));
            } else {
                folderInfo.style.display = 'none';
            }
        });
    }

    var browseUrl = '{{ route("ingest.sharepoint.browse", ["id" => $session->id ?? 0]) }}';
    var spTenant = document.getElementById('sp_tenant');
    var spSite = document.getElementById('sp_site');
    var spDrive = document.getElementById('sp_drive');
    var spDriveIdHidden = document.getElementById('sp_drive_id_hidden');
    var spDriveNameHidden = document.getElementById('sp_drive_name_hidden');
    var spSiteIdHidden = document.getElementById('sp_site_id_hidden');
    var spTree = document.getElementById('sp-tree');
    var spImportBtn = document.getElementById('sp-import-btn');
    var spSelectedCount = document.getElementById('sp-selected-count');
    if (!spTenant) return;

    var spFailed = @js(__('SharePoint did not answer. Check the connection in Settings.'));
    function fetchSP(params) {
        var qs = Object.keys(params).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
        return fetch(browseUrl + (browseUrl.indexOf('?') === -1 ? '?' : '&') + qs, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        }).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); });
    }

    function loadSites() {
        spSite.innerHTML = '<option value="">' + escapeHtml(@js(__('- Loading sites... -'))) + '</option>';
        fetchSP({ op: 'sites', tenant_id: spTenant.value }).then(function (json) {
            spSite.innerHTML = '<option value="">' + escapeHtml(@js(__('- Select site -'))) + '</option>';
            (json.sites || []).forEach(function (s) {
                var o = document.createElement('option');
                o.value = s.id;
                o.dataset.name = s.displayName;
                o.textContent = s.displayName;
                spSite.appendChild(o);
            });
        }).catch(function () { spSite.innerHTML = '<option value="">' + escapeHtml(spFailed) + '</option>'; });
    }

    function loadDrives() {
        if (!spSite.value) { spDrive.disabled = true; return; }
        spDrive.disabled = true;
        spDrive.innerHTML = '<option value="">' + escapeHtml(@js(__('- Loading drives... -'))) + '</option>';
        fetchSP({ op: 'drives', tenant_id: spTenant.value, site_id: spSite.value }).then(function (json) {
            spDrive.innerHTML = '<option value="">' + escapeHtml(@js(__('- Select drive -'))) + '</option>';
            (json.drives || []).forEach(function (d) {
                var o = document.createElement('option');
                o.value = d.id;
                o.dataset.name = d.name;
                o.textContent = d.name + ' (' + (d.driveType || 'documentLibrary') + ')';
                spDrive.appendChild(o);
            });
            spDrive.disabled = false;
        }).catch(function () { spDrive.innerHTML = '<option value="">' + escapeHtml(spFailed) + '</option>'; });
    }

    var spItemNo = 0;
    function renderChildren(parentEl, items) {
        parentEl.innerHTML = '';
        if (!items.length) { parentEl.innerHTML = '<small class="text-muted">' + escapeHtml(@js(__('- empty -'))) + '</small>'; return; }
        var ul = document.createElement('ul');
        ul.style.listStyle = 'none'; ul.style.paddingLeft = '1rem';
        items.forEach(function (it) {
            var li = document.createElement('li'); li.style.marginBottom = '4px';
            if (it.isFolder) {
                var caret = document.createElement('button'); caret.type = 'button'; caret.className = 'btn btn-link btn-sm p-0'; caret.textContent = '▶';
                caret.setAttribute('aria-label', it.name); caret.setAttribute('aria-expanded', 'false');
                caret.style.cursor = 'pointer'; caret.style.marginRight = '6px';
                var label = document.createElement('span');
                label.innerHTML = '<i class="fas fa-folder text-warning me-1"></i><strong>' + escapeHtml(it.name) + '</strong>';
                var childWrap = document.createElement('div'); childWrap.style.display = 'none'; childWrap.style.paddingLeft = '12px';
                caret.addEventListener('click', function () {
                    if (childWrap.style.display === 'none') {
                        if (!childWrap.dataset.loaded) {
                            childWrap.innerHTML = '<small class="text-muted">' + escapeHtml(@js(__('Loading...'))) + '</small>';
                            fetchSP({ op: 'children', tenant_id: spTenant.value, drive_id: spDrive.value, item_id: it.id }).then(function (json) {
                                renderChildren(childWrap, json.items || []);
                                childWrap.dataset.loaded = '1';
                            }).catch(function () { childWrap.textContent = spFailed; });
                        }
                        childWrap.style.display = ''; caret.textContent = '▼'; caret.setAttribute('aria-expanded', 'true');
                    } else { childWrap.style.display = 'none'; caret.textContent = '▶'; caret.setAttribute('aria-expanded', 'false'); }
                });
                li.appendChild(caret); li.appendChild(label); li.appendChild(childWrap);
            } else {
                var cb = document.createElement('input');
                cb.type = 'checkbox'; cb.name = 'sp_item_ids[]'; cb.value = it.id; cb.className = 'sp-item-cb me-2';
                cb.dataset.name = it.name; cb.dataset.size = it.size; cb.dataset.etag = it.etag || '';
                cb.id = 'sp-item-' + (++spItemNo);
                var lbl = document.createElement('label'); lbl.htmlFor = cb.id;
                lbl.innerHTML = '<i class="fas fa-file text-secondary me-1"></i>' + escapeHtml(it.name) +
                    ' <small class="text-muted">(' + formatBytes(it.size) + ')</small>';
                li.appendChild(cb); li.appendChild(lbl);
            }
            ul.appendChild(li);
        });
        parentEl.appendChild(ul);
    }
    function escapeHtml(s) { return String(s).replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
    function formatBytes(n) { if (!n) return '0 B'; var u = ['B','KB','MB','GB']; var i = Math.floor(Math.log(n)/Math.log(1024)); return (n/Math.pow(1024,i)).toFixed(1) + ' ' + u[i]; }

    spTenant.addEventListener('change', loadSites);
    spSite.addEventListener('change', function () { spSiteIdHidden.value = spSite.value; loadDrives(); });
    spDrive.addEventListener('change', function () {
        if (!spDrive.value) return;
        spDriveIdHidden.value = spDrive.value;
        spDriveNameHidden.value = spDrive.options[spDrive.selectedIndex].dataset.name || '';
        spTree.innerHTML = '<small class="text-muted">' + escapeHtml(@js(__('Loading...'))) + '</small>';
        fetchSP({ op: 'children', tenant_id: spTenant.value, drive_id: spDrive.value, item_id: 'root' }).then(function (json) {
            renderChildren(spTree, json.items || []);
        }).catch(function () { spTree.textContent = spFailed; });
    });
    spTree.addEventListener('change', function () {
        var n = spTree.querySelectorAll('input.sp-item-cb:checked').length;
        spSelectedCount.textContent = @js(__(':n files selected')).replace(':n', n);
        spImportBtn.disabled = (n === 0);
    });

    loadSites();
});
</script>

<script>
// #1328 - resumable chunked uploader (custom protocol, no external dependency).
(function () {
    var fileEl   = document.getElementById('rz-file');
    var startBtn = document.getElementById('rz-start');
    if (!fileEl || !startBtn) { return; }
    var wrap     = document.getElementById('rz-progress-wrap');
    var bar      = document.getElementById('rz-bar');
    var pctEl    = document.getElementById('rz-pct');
    var statusEl = document.getElementById('rz-status');
    var resultEl = document.getElementById('rz-result');

    var sessionId = {{ (int) ($session->id ?? 0) }};
    var meta      = document.querySelector('meta[name="csrf-token"]');
    var token     = meta ? meta.getAttribute('content') : '';
    var base      = '{{ url('ingest') }}/' + sessionId + '/chunk';
    var CHUNK     = 8 * 1024 * 1024; // 8 MB parts

    fileEl.addEventListener('change', function () {
        startBtn.disabled = !fileEl.files.length;
        resultEl.innerHTML = '';
    });

    function uploadId(file) {
        var key = 'rz_' + sessionId + '_' + file.name + '_' + file.size;
        var id = localStorage.getItem(key);
        if (!id) {
            id = 'u' + Date.now().toString(36) + Math.floor(Math.random() * 1e9).toString(36);
            localStorage.setItem(key, id);
        }
        return { id: id, key: key };
    }

    function post(url, fd) {
        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: fd });
    }

    async function postRetry(makeFd, tries) {
        for (var t = 0; t < tries; t++) {
            try { var r = await post(base, makeFd()); if (r.ok) { return; } } catch (e) {}
            await new Promise(function (res) { setTimeout(res, 800 * (t + 1)); });
        }
        throw new Error(@js(__('A part of the file could not be sent. Start again to resume.')));
    }

    function showResult(kind, text, url) {
        var d = document.createElement('div');
        d.className = 'alert alert-' + kind + ' mt-2';
        d.setAttribute('role', 'status');
        d.textContent = text + ' ';
        if (url) { var a = document.createElement('a'); a.href = url; a.textContent = @js(__('Open the record')); d.appendChild(a); }
        resultEl.replaceChildren(d);
    }

    function setPct(p) { var v = Math.round(p * 100); bar.style.width = v + '%'; pctEl.textContent = v + '%'; }

    startBtn.addEventListener('click', async function () {
        var file = fileEl.files[0];
        if (!file) { return; }
        startBtn.disabled = true; fileEl.disabled = true; wrap.style.display = ''; resultEl.innerHTML = '';
        bar.className = 'progress-bar progress-bar-striped progress-bar-animated';

        var u = uploadId(file);
        var total = Math.max(1, Math.ceil(file.size / CHUNK));
        var done = [];
        try {
            var s = await fetch(base + '/status?upload_id=' + encodeURIComponent(u.id), { headers: { 'Accept': 'application/json' } });
            if (s.ok) { var sj = await s.json(); done = sj.received || []; }
        } catch (e) {}

        try {
            for (var i = 0; i < total; i++) {
                if (done.indexOf(i) !== -1) { setPct((i + 1) / total); continue; }
                statusEl.textContent = @js(__('Sending part :n of :total...')).replace(':n', i + 1).replace(':total', total);
                var blob = file.slice(i * CHUNK, Math.min((i + 1) * CHUNK, file.size));
                var idx = i;
                await postRetry(function () {
                    var fd = new FormData();
                    fd.append('upload_id', u.id);
                    fd.append('chunk_index', idx);
                    fd.append('total_chunks', total);
                    fd.append('chunk', blob, file.name + '.part' + idx);
                    return fd;
                }, 3);
                setPct((i + 1) / total);
            }
            statusEl.textContent = @js(__('Putting the file together...'));
            var fd = new FormData();
            fd.append('upload_id', u.id);
            fd.append('file_name', file.name);
            fd.append('total_chunks', total);
            var cr = await post(base + '/complete', fd);
            var cj = await cr.json();
            if (cr.ok && cj.ok) {
                localStorage.removeItem(u.key);
                bar.className = 'progress-bar bg-success';
                statusEl.textContent = @js(__('Done'));
                showResult('success', @js(__('File uploaded.')), cj.url);
            } else {
                throw new Error((cj && cj.error) ? cj.error : @js(__('The upload could not be completed.')));
            }
        } catch (e) {
            bar.className = 'progress-bar bg-danger';
            statusEl.textContent = @js(__('Failed'));
            showResult('danger', (e.message || '') + ' ' + @js(__('Select the same file and start again to resume.')), null);
            fileEl.disabled = false; startBtn.disabled = false;
        }
    });
})();
</script>
@endsection

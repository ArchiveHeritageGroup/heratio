{{--
  Edit Digital Object - Heratio
  Migrated from AtoM ahgThemeB5Plugin digitalobject/editSuccess.php

  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems

  This file is part of Heratio.
  Heratio is free software under the GNU AGPL v3.
--}}
@extends('theme::layouts.1col')

@section('title', __('Edit :type - :title', ['type' => mb_strtolower(config('app.ui_label_digitalobject', 'digital object')), 'title' => $ioTitle ?: __('Untitled')]))

@section('content')
<div class="multiline-header d-flex align-items-center mb-3">
    <i class="fas fa-3x {{ $mediaIcon }} me-3" aria-hidden="true"></i>
    <div class="d-flex flex-column">
        <h1 class="mb-0">{{ __('Edit :type', ['type' => mb_strtolower(config('app.ui_label_digitalobject', 'digital object'))]) }}</h1>
        @if($ioTitle)
            <span class="small text-muted">{{ $ioTitle }}</span>
        @endif
    </div>
</div>

<form method="POST" action="{{ route('io.digitalobject.update', $do->id) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row">
        <div class="col-lg-8">

            {{-- Preview --}}
            @php
                $previewUrl = $refUrl ?: $thumbUrl;
                $isImage = $do->media_type_id == 136;
                $isVideo = $do->media_type_id == 138;
                $isAudio = $do->media_type_id == 135;
            @endphp
            @if($previewUrl || $isVideo || $isAudio)
            <div class="card mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-eye me-2"></i>{{ __('Preview') }}</h5>
                </div>
                <div class="card-body text-center bg-light" style="min-height:200px;">
                    @if($isImage && $previewUrl)
                        <img src="{{ $previewUrl }}" class="img-fluid rounded shadow" style="max-height:400px;" alt="">
                    @elseif($isVideo && $masterUrl)
                        {{-- #106 Phase 2+4: shared Heratio video player component on the edit page preview. --}}
                        @include('theme::components.media-player', [
                            'type'           => 'video',
                            'playerId'       => 'ahg-video-edit-' . ($do->id ?? uniqid()),
                            'src'            => $masterUrl,
                            'mime'           => $do->mime_type,
                            'name'           => $do->name ?? '',
                            'masterUrl'      => $masterUrl,
                            'masterMime'     => $do->mime_type,
                            'byteSize'       => $do->byte_size ?? null,
                            'needsStreaming' => false,
                            'showDownload'   => true,
                            'poster'         => null,
                        ])
                    @elseif($isAudio && $masterUrl)
                        {{-- #106 Phase 1+4: shared Heratio audio player component on the edit page preview. --}}
                        @include('theme::components.media-player', [
                            'type' => 'audio',
                            'playerId' => 'ahg-audio-edit-' . ($do->id ?? uniqid()),
                            'src' => $masterUrl,
                            'mime' => $do->mime_type,
                            'name' => $do->name ?? '',
                            'masterUrl' => $masterUrl,
                            'masterMime' => $do->mime_type,
                            'byteSize' => $do->byte_size ?? null,
                            'needsStreaming' => false,
                            'showDownload' => true,
                        ])
                    @elseif($previewUrl)
                        <img src="{{ $previewUrl }}" class="img-fluid rounded" style="max-height:200px;" alt="">
                    @else
                        <div class="py-5 text-muted">
                            <i class="fas {{ $mediaIcon }} fa-4x mb-3"></i>
                            <p>{{ __('No preview available') }}</p>
                        </div>
                    @endif
                </div>
                @if($masterUrl)
                <div class="card-footer text-center">
                    <a href="{{ $masterUrl }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-external-link-alt me-1"></i>{{ __('View Original') }}
                    </a>
                    <a href="{{ $masterUrl }}" download class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-download me-1"></i>{{ __('Download') }}
                    </a>
                </div>
                @endif
            </div>
            @endif

            {{-- Master --}}
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-file me-2"></i>{{ __('Master') }}</h5></div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-0">{{ __('Filename') }}</label>
                            <p class="fw-bold mb-0">{{ \AhgCore\Support\GlobalSettings::displayFilename($do->name) ?? '' }}</p>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small mb-0">{{ __('Filesize') }}</label>
                            <p class="mb-0">{{ \AhgCore\Services\DigitalObjectService::formatFileSize($do->byte_size) }}</p>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small mb-0">{{ __('MIME') }}</label>
                            <p class="mb-0"><code>{{ $do->mime_type }}</code></p>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="media_type_id" class="form-label">{{ __('Media type') }}</label>
                        <select class="form-select" id="media_type_id" name="media_type_id">
                            @foreach($mediaTypes as $mtId => $mtName)
                                <option value="{{ $mtId }}" @selected($do->media_type_id == $mtId)>{{ $mtName }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if($hasChildren)
                    <div class="mb-3">
                        <label for="display_as_compound" class="form-label">{{ __('View children as compound?') }}</label>
                        <select class="form-select" id="display_as_compound" name="display_as_compound">
                            {{-- #1481: was $do->display_as_compound, a column digital_object
                                 does not have, so this always rendered "No". The stored
                                 value now comes from the controller. --}}
                            <option value="1" @selected($displayAsCompound ?? true)>{{ __('Yes') }}</option>
                            <option value="0" @selected(!($displayAsCompound ?? true))>{{ __('No') }}</option>
                        </select>
                    </div>
                    @endif

                    {{-- heratio#1757 / #1758: check out for editing in an outside tool, check back in. --}}
                    @if($checkoutAvailable ?? false)
                        @php
                            $coMine = $checkout && (int) $checkout->user_id === (int) auth()->id();
                            $coLocked = $checkout && ! $coMine;
                        @endphp
                        <hr>
                        <h6><i class="fas fa-file-export me-1" aria-hidden="true"></i>{{ __('Check out for editing') }}</h6>
                        @if(\Illuminate\Support\Facades\Route::has('media.document'))
                            <p class="small mb-2"><a href="{{ route('media.document', $do->id) }}"><i class="fas fa-file-alt me-1" aria-hidden="true"></i>{{ __('Document view: versions, compare, state and copies') }}</a></p>
                        @endif
                        @if(! $checkout)
                            <p class="form-text mt-0">{{ __('Check the master out to edit it in another program. Nobody else can replace it until you check the edited file back in or cancel.') }}</p>
                            <div class="input-group input-group-sm">
                                <input type="text" name="checkout_note" form="checkout-form" class="form-control" maxlength="1000" placeholder="{{ __('Why (optional)') }}" aria-label="{{ __('Check-out note') }}">
                                <button type="submit" form="checkout-form" class="btn atom-btn-white"><i class="fas fa-lock me-1" aria-hidden="true"></i>{{ __('Check out') }}</button>
                            </div>
                        @else
                            <div class="alert {{ $coMine ? 'alert-info' : 'alert-warning' }} py-2 small mb-2">
                                <i class="fas fa-lock me-1" aria-hidden="true"></i>
                                {{ $coMine
                                    ? __('You checked this file out on :when (version :v).', ['when' => $checkout->checked_out_at, 'v' => $checkout->version_at_checkout])
                                    : __('Checked out to :user on :when (version :v). It cannot be replaced until it is checked in.', ['user' => $checkout->username ?? '#'.$checkout->user_id, 'when' => $checkout->checked_out_at, 'v' => $checkout->version_at_checkout]) }}
                                @if($checkout->note)<br>{{ __('Note') }}: {{ $checkout->note }}@endif
                            </div>
                            @if($coMine || ($isAdmin ?? false))
                                <div class="mb-2">
                                    <a href="{{ route('io.digitalobject.checkout.download', $do->id) }}" class="btn btn-sm atom-btn-white"><i class="fas fa-download me-1" aria-hidden="true"></i>{{ __('Download master') }}</a>
                                    <a href="{{ route('io.digitalobject.checkout.download', [$do->id, 'format' => 'xmp']) }}" class="btn btn-sm atom-btn-white">{{ __('Sidecar (XMP)') }}</a>
                                    <a href="{{ route('io.digitalobject.checkout.download', [$do->id, 'format' => 'json']) }}" class="btn btn-sm atom-btn-white">{{ __('Sidecar (JSON)') }}</a>
                                </div>
                                <label class="form-label small mb-1" for="checkin_file">{{ __('Check in the edited file') }}</label>
                                <input type="file" id="checkin_file" name="checkin_file" form="checkin-form" class="form-control form-control-sm">
                                <div class="row g-2 mt-1">
                                    <div class="col-md-4">
                                        <select name="version_type" form="checkin-form" class="form-select form-select-sm" aria-label="{{ __('Kind of change') }}">
                                            <option value="minor">{{ __('Minor change (1.0 to 1.1)') }}</option>
                                            <option value="major">{{ __('Major change (1.x to 2.0)') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8"><input type="text" name="checkin_note" form="checkin-form" class="form-control form-control-sm" maxlength="1000" placeholder="{{ __('What changed (optional)') }}" aria-label="{{ __('Check-in note') }}"></div>
                                </div>
                                <div class="mt-2">
                                    <button type="submit" form="checkin-form" class="btn btn-sm atom-btn-outline-success"><i class="fas fa-file-import me-1" aria-hidden="true"></i>{{ __('Check in') }}</button>
                                    <button type="submit" form="checkout-cancel-form" class="btn btn-sm atom-btn-outline-danger">{{ __('Cancel check-out') }}</button>
                                </div>
                            @endif
                        @endif
                    @endif

                    <hr>
                    <label class="form-label">{{ __('Replace master file') }}</label>
                    @if($coLocked ?? false)
                        <div class="form-text mt-0">{{ __('Not available while the file is checked out to someone else.') }}</div>
                    @else
                    <input type="file" class="form-control" name="replace_file">
                    <div class="form-text">{{ __('Select a new file to replace the existing master. The current file is kept as a version.') }}</div>
                    {{-- heratio#1759: major or minor version. --}}
                    <div class="row g-2 mt-1">
                        <div class="col-md-4">
                            <select name="version_type" class="form-select form-select-sm" aria-label="{{ __('Kind of change') }}">
                                <option value="minor">{{ __('Minor change (1.0 to 1.1)') }}</option>
                                <option value="major">{{ __('Major change (1.x to 2.0)') }}</option>
                            </select>
                        </div>
                        <div class="col-md-8"><input type="text" name="version_note" class="form-control form-control-sm" maxlength="1000" placeholder="{{ __('What changed (optional)') }}" aria-label="{{ __('What changed') }}"></div>
                    </div>
                    @endif
                    @if(($fileVersions ?? collect())->isNotEmpty())
                        <h6 class="mt-3">{{ __('Versions') }}</h6>
                        <table class="table table-sm mb-0">
                            <thead><tr><th>{{ __('Version') }}</th><th>{{ __('File') }}</th><th>{{ __('Size') }}</th><th>{{ __('When') }}</th><th>{{ __('By') }}</th><th>{{ __('Note') }}</th><th></th></tr></thead>
                            <tbody>
                                @foreach($fileVersions as $v)
                                    <tr>
                                        <td>{{ $v->version_major }}.{{ $v->version_minor }} @if($v->is_current)<span class="badge bg-success">{{ __('Current') }}</span>@endif</td>
                                        <td class="small">{{ $v->name }}</td>
                                        <td class="small">{{ number_format(($v->byte_size ?? 0) / 1024) }} KB</td>
                                        <td class="small text-nowrap">{{ $v->created_at }}</td>
                                        <td class="small">{{ $v->username ?? '' }}</td>
                                        <td class="small">{{ $v->note }}</td>
                                        <td class="text-nowrap">
                                            <a href="{{ route('io.digitalobject.version.download', [$digitalObject->id ?? $v->digital_object_id, $v->id]) }}" class="btn btn-sm atom-btn-white" title="{{ __('Download') }}"><i class="fas fa-download" aria-hidden="true"></i><span class="visually-hidden">{{ __('Download') }}</span></a>
                                            @unless($v->is_current)
                                                <button type="submit" form="restore-version-{{ $v->id }}" class="btn btn-sm atom-btn-white">{{ __('Restore') }}</button>
                                            @endunless
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

            {{-- Reference representation --}}
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-image me-2"></i>{{ __('Reference representation') }}</h5></div>
                <div class="card-body">
                    @if($referenceImage)
                        <div class="row align-items-center">
                            @if($refUrl)
                            <div class="col-md-3 text-center mb-3 mb-md-0">
                                <img src="{{ $refUrl }}" class="img-thumbnail" style="max-height:120px;" alt="">
                            </div>
                            @endif
                            <div class="col">
                                <p class="mb-1"><strong>{{ __('Filename:') }}</strong> {{ $referenceImage->name }}</p>
                                <p class="mb-2"><strong>{{ __('Filesize:') }}</strong> {{ \AhgCore\Services\DigitalObjectService::formatFileSize($referenceImage->byte_size) }}</p>
                                <a href="{{ $refUrl }}" target="_blank" class="btn btn-sm btn-outline-primary me-2"><i class="fas fa-external-link-alt me-1"></i>{{ __('View') }}</a>
                                {{-- PSIS-parity per-representation delete. Button is
                                     wired via HTML5 form="..." to a <form> outside the
                                     outer edit form (nested forms are invalid HTML).
                                     The form is rendered at the bottom of this view. --}}
                                <button type="submit" form="rep-delete-ref-{{ $referenceImage->id }}" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('{{ __('Delete this reference representation? The master file will remain intact.') }}');">
                                    <i class="fas fa-times me-1"></i>{{ __('Delete') }}
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label">{{ __('Upload reference image') }}</label>
                            <input type="file" class="form-control" name="repFile_reference" accept="image/*">
                        </div>
                    @endif
                </div>
            </div>

            {{-- Thumbnail representation --}}
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-th-large me-2"></i>{{ __('Thumbnail representation') }}</h5></div>
                <div class="card-body">
                    @if($thumbnailImage)
                        <div class="row align-items-center">
                            @if($thumbUrl)
                            <div class="col-md-2 text-center mb-3 mb-md-0">
                                <img src="{{ $thumbUrl }}" class="img-thumbnail" style="max-height:80px;" alt="">
                            </div>
                            @endif
                            <div class="col">
                                <p class="mb-1"><strong>{{ __('Filename:') }}</strong> {{ $thumbnailImage->name }}</p>
                                <p class="mb-2"><strong>{{ __('Filesize:') }}</strong> {{ \AhgCore\Services\DigitalObjectService::formatFileSize($thumbnailImage->byte_size) }}</p>
                                <a href="{{ $thumbUrl }}" target="_blank" class="btn btn-sm btn-outline-primary me-2"><i class="fas fa-external-link-alt me-1"></i>{{ __('View') }}</a>
                                <button type="submit" form="rep-delete-thumb-{{ $thumbnailImage->id }}" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('{{ __('Delete this thumbnail representation? The master file will remain intact.') }}');">
                                    <i class="fas fa-times me-1"></i>{{ __('Delete') }}
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label">{{ __('Upload thumbnail image') }}</label>
                            <input type="file" class="form-control" name="repFile_thumbnail" accept="image/*">
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- Sidebar --}}
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header bg-info text-white"><h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('Info') }}</h6></div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted">ID</td><td><strong>{{ $do->id }}</strong></td></tr>
                        <tr><td class="text-muted">{{ __('Size') }}</td><td>{{ \AhgCore\Services\DigitalObjectService::formatFileSize($do->byte_size) }}</td></tr>
                        @if($do->checksum)
                        <tr><td class="text-muted">{{ __('Checksum') }}</td><td><code class="small">{{ substr($do->checksum, 0, 12) }}...</code></td></tr>
                        @endif
                        @if($do->mime_type)
                        <tr><td class="text-muted">MIME</td><td><code class="small">{{ $do->mime_type }}</code></td></tr>
                        @endif
                    </table>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h6 class="mb-0"><i class="fas fa-layer-group me-2"></i>{{ __('Derivatives') }}</h6></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between">{{ __('Reference') }} <span class="badge bg-{{ $referenceImage ? 'success' : 'secondary' }}"><i class="fas fa-{{ $referenceImage ? 'check' : 'minus' }}"></i></span></li>
                    <li class="list-group-item d-flex justify-content-between">{{ __('Thumbnail') }} <span class="badge bg-{{ $thumbnailImage ? 'success' : 'secondary' }}"><i class="fas fa-{{ $thumbnailImage ? 'check' : 'minus' }}"></i></span></li>
                </ul>
            </div>

            @if($ioSlug)
            <div class="card">
                <div class="card-body text-center">
                    <a href="{{ url('/' . $ioSlug) }}" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>{{ __('Back to record') }}
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>

    <ul class="actions mb-3 nav gap-2">
        <li>
            {{-- Its form is below the edit form. Nested here, its DELETE went out with Save. --}}
            <button type="submit" form="digital-object-delete-form" class="btn atom-btn-outline-danger">{{ __('Delete') }}</button>
        </li>
        @if($ioSlug)
            <li><a href="{{ url('/' . $ioSlug) }}" class="btn atom-btn-outline-light">{{ __('Cancel') }}</a></li>
        @endif
        <li><input class="btn atom-btn-outline-success" type="submit" value="{{ __('Save') }}"></li>
    </ul>

</form>

<form id="digital-object-delete-form" method="POST" action="{{ route('io.digitalobject.delete', $do->id) }}" class="d-none" onsubmit="return confirm(@js(__('Delete this digital object?')))">
    @csrf
    @method('DELETE')
</form>

{{-- Sibling forms for the per-representation Delete buttons. Live OUTSIDE the
     outer edit form because nested <form> elements are invalid HTML; the
     buttons inside the cards above target these via the HTML5 form="..." attr. --}}
@if($referenceImage ?? null)
  <form id="rep-delete-ref-{{ $referenceImage->id }}" method="POST"
        action="{{ route('io.digitalobject.representation.delete', $referenceImage->id) }}" style="display:none;">
    @csrf
    @method('DELETE')
  </form>
@endif
@if($thumbnailImage ?? null)
  <form id="rep-delete-thumb-{{ $thumbnailImage->id }}" method="POST"
        action="{{ route('io.digitalobject.representation.delete', $thumbnailImage->id) }}" style="display:none;">
    @csrf
    @method('DELETE')
  </form>
@endif

@if($checkoutAvailable ?? false)
  <form id="checkout-form" method="post" action="{{ route('io.digitalobject.checkout', $do->id) }}" class="d-none">@csrf</form>
  <form id="checkin-form" method="post" action="{{ route('io.digitalobject.checkin', $do->id) }}" enctype="multipart/form-data" class="d-none">@csrf</form>
  <form id="checkout-cancel-form" method="post" action="{{ route('io.digitalobject.checkout.cancel', $do->id) }}" class="d-none" onsubmit="return confirm(@js(__('Cancel this check-out? Nothing is stored and the file is released.')))">@csrf</form>
@endif

@foreach(($fileVersions ?? collect())->where('is_current', 0) as $v)
  <form id="restore-version-{{ $v->id }}" method="post" action="{{ route('io.digitalobject.version.restore', [$v->digital_object_id, $v->id]) }}" class="d-none">@csrf</form>
@endforeach
@endsection

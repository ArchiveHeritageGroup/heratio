{{--
  heratio#1834: issued copies of a master file (redacted, watermarked).
  Included by the document view with $master and $currentVersion.
--}}
@php
  $copySvc = \AhgMediaProcessing\Services\DocumentCopyService::class;
  $copies = $copySvc::copiesFor((int) $master->id);
  $copyKinds = $copySvc::kinds();
  $copyIo = $copySvc::recordIdFor($master);
  $copySlug = $copyIo ? \Illuminate\Support\Facades\DB::table('slug')->where('object_id', $copyIo)->value('slug') : null;
  $copyCanIssue = auth()->check() && \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', $copyIo ?? (int) $master->id);
  $copyHasRegions = $copySvc::hasRegions($master);
@endphp
<section class="card mb-4" id="document-copies" aria-labelledby="document-copies-heading">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h2 class="h5 mb-0" id="document-copies-heading">{{ __('Issued copies') }}</h2>
    <span class="small text-muted">{{ __('Current version: :v', ['v' => $currentVersion]) }}</span>
  </div>
  <div class="card-body">
    @if($copies->isEmpty())
      <p class="text-muted mb-3">{{ __('No copies have been issued from this file yet.') }}</p>
    @else
      <div class="table-responsive mb-3">
        <table class="table table-sm table-bordered align-middle mb-0">
          <caption class="visually-hidden">{{ __('Copies issued from this file') }}</caption>
          <thead>
            <tr>
              <th scope="col">{{ __('Kind') }}</th>
              <th scope="col">{{ __('From version') }}</th>
              <th scope="col">{{ __('Issued to') }}</th>
              <th scope="col">{{ __('Reason or watermark') }}</th>
              <th scope="col">{{ __('Issued by') }}</th>
              <th scope="col">{{ __('Date') }}</th>
              <th scope="col"><span class="visually-hidden">{{ __('Actions') }}</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($copies as $c)
              <tr>
                <td>{{ $copyKinds[$c->kind] ?? $c->kind }}</td>
                <td>
                  {{ $c->source_version }}
                  @if($c->out_of_date)
                    <span class="badge bg-warning text-dark ms-1">{{ __('Out of date') }}</span>
                  @endif
                </td>
                <td>{{ $c->recipient ?: '-' }}</td>
                <td class="small">{{ $c->reason ?: ($c->watermark_text ?: '-') }}</td>
                <td>{{ $c->username ?? '-' }}</td>
                <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($c->created_at)->format('Y-m-d H:i') }}</td>
                <td>
                  @if($copyCanIssue)
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('io.digitalobject.copies.download', ['id' => $master->id, 'copy' => $c->id]) }}">{{ __('Download') }}</a>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="small text-muted">{{ __('A copy marked out of date was made from an earlier version of the file. Issue a new copy to release the current version.') }}</p>
    @endif

    @if($copyCanIssue)
      <div class="row g-4">
        <div class="col-lg-6">
          <h3 class="h6">{{ __('Issue a redacted copy') }}</h3>
          @if($copyHasRegions)
            <p class="small">{{ __('The marked areas are burned in: in a PDF the text under them is removed, not only covered. The master file stays restricted.') }}</p>
          @else
            <p class="small text-muted">{{ __('No areas are marked for redaction on this file yet.') }}</p>
          @endif
          @if($copySlug && \Illuminate\Support\Facades\Route::has('io.privacy.redaction'))
            <p class="small"><a href="{{ route('io.privacy.redaction', ['slug' => $copySlug]) }}">{{ __('Mark areas to redact, or add suggestions for personal information') }}</a></p>
          @endif
          <form method="post" action="{{ route('io.digitalobject.copies.redacted', $master->id) }}">
            @csrf
            <div class="mb-2">
              <label class="form-label" for="copy-redact-reason">{{ __('Reason for the redaction') }} <span class="text-danger">*</span></label>
              <textarea class="form-control" id="copy-redact-reason" name="reason" rows="2" maxlength="2000" required>{{ old('reason') }}</textarea>
            </div>
            <div class="mb-2">
              <label class="form-label" for="copy-redact-recipient">{{ __('Issued to') }}</label>
              <input class="form-control" id="copy-redact-recipient" name="recipient" maxlength="255" value="{{ old('recipient') }}">
            </div>
            <div class="mb-2">
              <label class="form-label" for="copy-redact-purpose">{{ __('Purpose') }}</label>
              <input class="form-control" id="copy-redact-purpose" name="purpose" maxlength="2000" value="{{ old('purpose') }}">
            </div>
            <button type="submit" class="btn btn-primary btn-sm" @disabled(! $copyHasRegions)>{{ __('Issue redacted copy') }}</button>
          </form>
        </div>
        <div class="col-lg-6">
          <h3 class="h6">{{ __('Issue a watermarked copy') }}</h3>
          <p class="small">
            {{ __('You can use {recipient}, {user} and {date} in the text.') }}
            @if($copyHasRegions)
              {{ __('This file has redactions, so the watermark is put on the redacted copy.') }}
            @endif
          </p>
          <form method="post" action="{{ route('io.digitalobject.copies.watermarked', $master->id) }}">
            @csrf
            <div class="mb-2">
              <label class="form-label" for="copy-wm-text">{{ __('Watermark text') }} <span class="text-danger">*</span></label>
              <input class="form-control" id="copy-wm-text" name="watermark_text" maxlength="255" required value="{{ old('watermark_text', __('Issued to {recipient} by {user} on {date}')) }}">
            </div>
            <div class="mb-2">
              <label class="form-label" for="copy-wm-recipient">{{ __('Issued to') }}</label>
              <input class="form-control" id="copy-wm-recipient" name="recipient" maxlength="255" value="{{ old('recipient') }}">
            </div>
            <div class="mb-2">
              <label class="form-label" for="copy-wm-purpose">{{ __('Purpose') }}</label>
              <input class="form-control" id="copy-wm-purpose" name="purpose" maxlength="2000" value="{{ old('purpose') }}">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">{{ __('Issue watermarked copy') }}</button>
          </form>
        </div>
      </div>
    @endif
  </div>
</section>

{{-- heratio#1800: Request to Exhibit button for museum and gallery records. Shown when the site has it on and the record is published. --}}
@if(\Illuminate\Support\Facades\Route::has('artwork-exhibit.form')
    && \AhgArtworkRequest\Services\ExhibitRequestService::enabled()
    && \AhgCore\Services\DisclosureGate::isPublished((int) $objectId))
  <a href="{{ route('artwork-exhibit.form', $slug) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Request to Exhibit') }}" data-bs-toggle="tooltip">
    <i class="fas fa-landmark" aria-hidden="true"></i><span class="visually-hidden">{{ __('Request to Exhibit') }}</span>
  </a>
@endif

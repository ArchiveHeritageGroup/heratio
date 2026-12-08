{{-- Provenance & chain of custody from the provenance module (provenance_entry),
     shared by gallery and museum records; the same layout as archival
     descriptions. Expects $entries (collection, oldest first) and $slug. --}}
@php $entries = $entries ?? collect(); @endphp
{{-- Staff see the section even when empty, so the chain can be started from the record. --}}
@if($entries->isNotEmpty() || auth()->check())
  <section class="border-bottom" id="provenanceChainArea">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Provenance & Chain of Custody') }}</div></h2>
    <div class="provenance-chain px-3 py-2">
      @foreach($entries as $i => $entry)
        <div class="d-flex mb-2 align-items-start">
          <div class="me-3"><span class="badge rounded-pill bg-{{ $i === 0 ? 'primary' : 'secondary' }}">{{ $i + 1 }}</span></div>
          <div class="flex-grow-1">
            <div class="d-flex justify-content-between">
              <div>
                <strong>{{ $entry->owner_name }}</strong>
                @if(($entry->owner_type ?? null) && $entry->owner_type !== 'unknown')
                  <span class="badge bg-info ms-1">{{ ucfirst(str_replace('_', ' ', $entry->owner_type)) }}</span>
                @endif
                @if(($entry->transfer_type ?? null) && $entry->transfer_type !== 'unknown')
                  <span class="badge bg-secondary ms-1">{{ ucfirst(str_replace('_', ' ', $entry->transfer_type)) }}</span>
                @endif
              </div>
              <small class="text-muted">
                @if($entry->start_date && $entry->end_date)
                  {{ $entry->start_date }} - {{ $entry->end_date }}
                @elseif($entry->start_date)
                  {{ __(':date - present', ['date' => $entry->start_date]) }}
                @elseif($entry->end_date)
                  {{ __('until :date', ['date' => $entry->end_date]) }}
                @endif
              </small>
            </div>
            @if($entry->owner_location ?? null)
              <small class="text-muted"><i class="fas fa-map-marker-alt me-1"></i>{{ $entry->owner_location }}</small>
            @endif
            @if($entry->notes ?? null)
              <p class="small text-muted mb-0 mt-1">{{ $entry->notes }}</p>
            @endif
          </div>
        </div>
      @endforeach
      @if($entries->isEmpty())
        <p class="small text-muted mb-1">{{ __('No provenance recorded yet.') }}</p>
      @endif
      @auth
        @if(\Illuminate\Support\Facades\Route::has('io.provenance') && !empty($slug))
          <div class="mt-2">
            <a href="{{ route('io.provenance', $slug) }}" class="btn btn-sm atom-btn-white"><i class="fas fa-{{ $entries->isEmpty() ? 'plus' : 'edit' }} me-1"></i>{{ $entries->isEmpty() ? __('Add provenance') : __('Edit provenance chain') }}</a>
          </div>
        @endif
      @endauth
    </div>
  </section>
@endif

  {{-- ===== 11. Accession area ===== --}}
  <section id="accessionArea" class="border-bottom">
    <h2 class="h6 mb-0 py-2 px-3" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <a class="text-decoration-none text-white" href="#accession-collapse">
        {{ __('Accession area') }}
      </a>
      @auth
        <a href="{{ route('informationobject.edit', $io->slug) }}#accession-collapse" class="float-end text-white opacity-75" style="font-size:.75rem;" title="{{ __('Edit Accession area') }}">
          <i class="fas fa-pencil-alt"></i>
        </a>
      @endauth
    </h2>
    <div id="accession-collapse">
      @if(isset($accessions) && (is_countable($accessions) ? count($accessions) > 0 : !empty($accessions)))
        @foreach($accessions as $accession)
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Accession') }}</h3>
            <div class="col-9 p-2">
              @if(isset($accession->slug))
                <a href="{{ route('accession.show', $accession->slug) }}">{{ $accession->identifier ?? $accession->name ?? '[Untitled]' }}</a>
              @else
                {{ $accession->identifier ?? $accession->name ?? '[Untitled]' }}
              @endif
            </div>
          </div>
        @endforeach
        {{-- heratio#1846: provenance proposed from the accessions, staff only. --}}
        @if(!empty($provenanceProposals) && ($provenanceProposals['pending'] > 0 || $provenanceProposals['stale'] > 0))
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Provenance') }}</h3>
            <div class="col-9 p-2">
              @if($provenanceProposals['pending'] > 0)
                <span class="badge bg-warning text-dark">{{ trans_choice(':count proposal waiting for review|:count proposals waiting for review', $provenanceProposals['pending'], ['count' => $provenanceProposals['pending']]) }}</span>
              @endif
              @if($provenanceProposals['stale'] > 0)
                <span class="badge bg-danger">{{ __('An accession changed after its provenance was confirmed') }}</span>
              @endif
              <a href="{{ route('provenance-proposals.index', $io->slug) }}" class="ms-2">{{ __('Review provenance') }}</a>
            </div>
          </div>
        @elseif(!empty($provenanceProposals))
          <div class="field text-break row g-0">
            <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Provenance') }}</h3>
            <div class="col-9 p-2"><a href="{{ route('provenance-proposals.index', $io->slug) }}">{{ __('Provenance decisions') }}</a></div>
          </div>
        @endif
      @endif
    </div>
  </section>


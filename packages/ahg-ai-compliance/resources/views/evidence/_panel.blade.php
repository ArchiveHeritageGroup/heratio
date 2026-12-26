{{--
  heratio#1850: record AI history panel. Every AI contribution to this record,
  with its review status always stated, and the evidence bundle download.
  Include on a description page:

    @include('ahg-ai-compliance::evidence._panel', ['objectId' => $io->id, 'slug' => $io->slug])

  Data comes from a view composer (EvidenceServiceProvider), so no query runs
  here. Staff always see it; visitors only when the institution allows it.
--}}
@if(!empty($aiEvidenceVisible))
<section class="card mb-3 ai-evidence-panel" id="ai-history" data-ai-evidence-count="{{ count($aiEvidenceItems) }}">
  <div class="card-header d-flex flex-wrap align-items-center gap-2">
    <h2 class="h6 mb-0"><i class="fas fa-robot me-1" aria-hidden="true"></i>{{ __('AI history') }}</h2>
    <span class="badge bg-light text-dark border">{{ trans_choice(':n contribution|:n contributions', count($aiEvidenceItems), ['n' => count($aiEvidenceItems)]) }}</span>
    <span class="ms-auto d-flex gap-2">
      @if($aiEvidenceCanDownload && !empty($slug))
        <a href="{{ route('ai-evidence.bundle', $slug) }}" class="btn btn-sm atom-btn-white" rel="nofollow">
          <i class="fas fa-file-signature me-1" aria-hidden="true"></i>{{ __('Download evidence bundle') }}
        </a>
      @endif
      <a href="{{ route('ai-evidence.about') }}" class="btn btn-sm atom-btn-white">{{ __('How to verify') }}</a>
    </span>
  </div>
  <div class="card-body p-0">
    @if(empty($aiEvidenceItems))
      <p class="p-3 mb-0 small text-body-secondary">{{ __('No AI contribution is recorded for this record.') }}</p>
    @else
      <div class="table-responsive">
        <table class="table table-sm mb-0 small align-top">
          <thead>
            <tr>
              <th scope="col">{{ __('Date') }}</th>
              <th scope="col">{{ __('Service and model') }}</th>
              <th scope="col">{{ __('Field') }}</th>
              <th scope="col">{{ __('Proposed') }}</th>
              <th scope="col">{{ __('What a person did') }}</th>
              <th scope="col">{{ __('Receipt') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($aiEvidenceItems as $c)
              @php $rv = $c['review']; @endphp
              <tr data-review-status="{{ $rv['status'] }}">
                <td class="text-nowrap">{{ substr((string) $c['occurred_at'], 0, 16) }}</td>
                <td>{{ $c['service'] }}<br><span class="text-body-secondary">{{ $c['model'] ?: __('model not recorded') }}@if($c['model_version'] && $c['model_version'] !== 'unknown') {{ $c['model_version'] }}@endif</span></td>
                <td>{{ $c['field'] }}</td>
                <td><span class="d-inline-block text-truncate" style="max-width:18rem" title="{{ $c['proposed'] }}">{{ \Illuminate\Support\Str::limit($c['proposed'], 120) }}</span></td>
                <td>
                  <span class="badge bg-light text-dark border">{{ $rv['label'] }}</span>
                  <div class="text-body-secondary">{{ $rv['explanation'] }}</div>
                  @if($rv['reviewer_id'])
                    <div>{{ __('Reviewer') }}: {{ $aiEvidenceShowNames ? ($aiEvidenceNames[$rv['reviewer_id']] ?? __('user :id', ['id' => $rv['reviewer_id']])) : __('name withheld') }}@if($rv['reviewed_at']), {{ substr((string) $rv['reviewed_at'], 0, 16) }}@endif</div>
                  @endif
                </td>
                <td class="text-nowrap">
                  @if($c['receipt_seq'] !== null)
                    #{{ $c['receipt_seq'] }}
                  @else
                    <span class="text-body-secondary">{{ __('none found') }}</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</section>
@endif

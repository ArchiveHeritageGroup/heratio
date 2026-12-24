{{--
  heratio#1805: marks a field whose current value came from an accepted AI
  suggestion. Include next to a field value:

    @include('ahg-provenance-ai::_ai-assisted', ['objectId' => $io->id, 'field' => 'scope_and_content', 'value' => $io->scope_and_content])

  $aiMarker is set by a view composer (AhgProvenanceAiServiceProvider), so no
  query runs in this template. Renders nothing when the field carries no
  accepted AI text, or when the public marker is switched off and the viewer
  is not staff.
--}}
@if(!empty($aiMarker))
<span class="badge text-bg-light border border-secondary-subtle text-dark fw-normal ms-1 align-middle ai-assisted-marker"
      data-ai-assisted="{{ $aiMarker['state'] }}" title="{{ $aiMarker['detail'] }}" data-bs-toggle="tooltip" tabindex="0"
      style="font-size:.7rem;cursor:help;"><i class="fas fa-robot me-1" aria-hidden="true"></i>{{ $aiMarker['label'] }}<span class="visually-hidden"> - {{ $aiMarker['detail'] }}</span></span>
@endif

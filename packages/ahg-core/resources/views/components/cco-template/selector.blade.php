{{--
  Object Template list for the CCO edit forms (museum, gallery).
  Expects: $ccoTemplates (CcoTemplateService::forView), $ccoTemplateId, $heading.
  The script partial (cco-template.script) makes the choice take effect in place.
--}}
<section id="template-selector" class="sidebar-section">
  <h4 id="cco-template-heading">{{ $heading }}</h4>
  <div class="template-list" role="group" aria-labelledby="cco-template-heading">
    @foreach($ccoTemplates as $tplId => $tpl)
      <a href="#" role="button" data-template="{{ $tplId }}"
         class="template-option {{ $tplId === $ccoTemplateId ? 'active' : '' }}"
         aria-pressed="{{ $tplId === $ccoTemplateId ? 'true' : 'false' }}"
         title="{{ $tpl['description'] }}">
        <i class="fas {{ $tpl['icon'] }}" aria-hidden="true"></i> <span>{{ $tpl['label'] }}</span>
      </a>
    @endforeach
  </div>
  <p class="small text-muted mt-2 mb-0" id="cco-template-description" aria-live="polite">{{ $ccoTemplates[$ccoTemplateId]['description'] ?? '' }}</p>
</section>
{{-- The theme's link colour (!important) made the chosen template's text as dark as its background. --}}
<style>
.template-option.active, .template-option.active:hover, .template-option.active i { color: #fff !important; }
</style>

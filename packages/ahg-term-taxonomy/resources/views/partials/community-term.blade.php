{{-- heratio#1854: community scheme, labels, notes and mappings of a term (already filtered for the viewer by ICIP conditions). --}}
@if(!empty($community))
  @if($community['scheme'])
    <div class="field row g-0">
      <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Community vocabulary') }}</h3>
      <div class="col-9 p-2"><a href="{{ route('taxonomy.community.show', $community['scheme']->id) }}">{{ $community['scheme']->community_name }}</a></div>
    </div>
  @endif
  @if(!empty($community['labels']))
    <div class="field row g-0">
      <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Community labels') }}</h3>
      <div class="col-9 p-2">@foreach($community['labels'] as $l)<div class="mb-1">{{ $l->label }}@if($l->language) <span class="badge bg-secondary">{{ $l->language }}</span>@endif</div>@endforeach</div>
    </div>
  @endif
  @if(!empty($community['notes']))
    <div class="field row g-0">
      <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Community notes') }}</h3>
      <div class="col-9 p-2">@foreach($community['notes'] as $n)<p class="mb-1">{!! nl2br(e($n->content)) !!}@if($n->language) <span class="badge bg-secondary">{{ $n->language }}</span>@endif</p>@endforeach</div>
    </div>
  @endif
  @if(!empty($community['mappings']))
    <div class="field row g-0">
      <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Mapped terms') }}</h3>
      <div class="col-9 p-2">@foreach($community['mappings'] as $m)<div class="mb-1"><strong>{{ $m->relation }}</strong> @if($m->term->slug)<a href="{{ route('term.show', $m->term->slug) }}">{{ $m->term->name }}</a>@else{{ $m->term->name }}@endif <span class="text-muted small">({{ $m->term->taxonomy }})</span></div>@endforeach</div>
    </div>
  @endif
@endif

{{-- heratio#1848: mandates linked as entities, with dates. --}}
@if(!empty($mandateLinks) || auth()->check())
  <div class="field text-break row g-0">
    <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Linked mandates') }}</h3>
    <div class="col-9 p-2">
      @if(!empty($mandateLinks))
        <ul class="list-unstyled mb-1">
          @foreach($mandateLinks as $m)
            <li>@if($m->slug)<a href="{{ route('ric.entities.show', ['rules', $m->slug]) }}">{{ $m->title }}</a>@else{{ $m->title }}@endif
              @if($m->citation)<span class="text-muted">({{ $m->citation }})</span>@endif
              @if($m->start_date || $m->end_date)<span class="small text-muted">{{ $m->start_date ?: '...' }} - {{ $m->end_date ?: '...' }}</span>@endif</li>
          @endforeach
        </ul>
      @endif
      @auth<a href="{{ route('mandates.index', [$mandateEntityType, $mandateSlug]) }}" class="small">{{ __('Manage mandates') }}</a>@endauth
    </div>
  </div>
@endif

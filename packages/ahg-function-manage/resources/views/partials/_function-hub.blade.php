{{-- heratio#1845: one function - its file plan position, retention, records and agents. --}}
<section id="functionHub" class="border-bottom">
  <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('File plan, retention, records and agents') }}</div></h2>
  <div class="field row g-0">
    <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('File plan position') }}</h3>
    <div class="col-9 p-2">
      @forelse($hub['nodes'] as $n)
        <div>@auth<a href="{{ route('records.fileplan.show', $n->id) }}"><code>{{ $n->code }}</code> {{ $n->title }}</a>@else<code>{{ $n->code }}</code> {{ $n->title }}@endauth</div>
      @empty
        -
      @endforelse
    </div>
  </div>
  <div class="field row g-0">
    <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Retention rule') }}</h3>
    <div class="col-9 p-2">
      @php $rules = array_filter($hub['nodes'], fn ($n) => $n->disposal_class_id || $n->retention_period); @endphp
      @forelse($rules as $n)
        <div>
          @if($n->disposal_class_id){{ $n->class_ref }} {{ $n->disposal_class_title }}@if($n->retention_period_years !== null) - {{ trans_choice(':count year|:count years', (int) $n->retention_period_years, ['count' => (int) $n->retention_period_years]) }}@endif @if($n->class_disposal_action), {{ $n->class_disposal_action }}@endif
          @else{{ $n->retention_period }}@if($n->disposal_action), {{ $n->disposal_action }}@endif @endif
          @if($n->schedule_ref)<span class="text-muted small">({{ $n->schedule_ref }} {{ $n->disposal_authority_number }})</span>@endif
        </div>
      @empty
        -
      @endforelse
    </div>
  </div>
  <div class="field row g-0">
    <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Agents') }}</h3>
    <div class="col-9 p-2">
      @forelse($hub['agents'] as $a)
        <div>@if($a->slug)<a href="{{ route('actor.show', $a->slug) }}">{{ $a->name }}</a>@else{{ $a->name }}@endif
          @if($a->role)<span class="badge bg-light text-dark">{{ $a->role }}</span>@endif
          @if($a->date_from || $a->date_to)<span class="small text-muted">{{ $a->date_from ?: '...' }} - {{ $a->date_to ?: '...' }}</span>@endif</div>
      @empty
        -
      @endforelse
    </div>
  </div>
  <div class="field row g-0">
    <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ __('Records') }}</h3>
    <div class="col-9 p-2">
      @forelse($hub['records'] as $r)
        <div>@if($r->slug)<a href="{{ url('/'.$r->slug) }}">{{ $r->identifier }} {{ $r->title }}</a>@else{{ $r->identifier }} {{ $r->title }}@endif <span class="small text-muted">{{ $r->class_code }}</span></div>
      @empty
        -
      @endforelse
    </div>
  </div>
</section>

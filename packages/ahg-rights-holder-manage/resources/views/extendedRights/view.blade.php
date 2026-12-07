@extends('theme::layouts.1col')

@section('title', __('Rights Information'))
@section('body-class', 'extended-rights view')

@section('title-block')
  <div class="multiline-header d-flex flex-column mb-3">
    <h1 class="mb-0">{{ $resource->title ?? $resource->slug }}</h1>
    <span class="small">{{ __('Rights Information') }}</span>
  </div>
@endsection

@section('content')
<div class="mb-3 d-flex flex-wrap gap-2">
  <a href="{{ url('/' . $resource->slug) }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to record') }}</a>
  @if($canEdit)
    <a href="{{ route('extended-rights.edit', $resource->slug) }}" class="btn btn-primary">
      <i class="fas fa-{{ $primary ? 'edit' : 'plus' }} me-1"></i>{{ $primary ? __('Edit') : __('Add Rights Information') }}
    </a>
    <a href="{{ route('ext-rights.index', $resource->slug) }}" class="btn btn-outline-secondary"><i class="fas fa-list me-1"></i>{{ __('All rights records') }}</a>
    @if($primary)
      <a href="{{ route('extended-rights.clear', $resource->slug) }}" class="btn btn-outline-danger"><i class="fas fa-eraser me-1"></i>{{ __('Clear rights') }}</a>
    @endif
  @endif
</div>

<section id="extended-rights-area" class="card mb-3">
  <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
    <h4 class="mb-0">{{ __('Rights Information') }}</h4>
  </div>
  <div class="card-body">
    @if($primary)
      <dl class="row mb-0">
        <dt class="col-sm-3">{{ __('Basis') }}</dt>
        <dd class="col-sm-9">{{ $formOptions['basis_options'][$primary->basis] ?? $primary->basis }}</dd>

        @if($primary->rights_statement_name)
          <dt class="col-sm-3">{{ __('Rights Statement') }}</dt>
          <dd class="col-sm-9">
            <strong>{{ $primary->rights_statement_name }}</strong>
            @if($primary->rights_statement_definition)<br><span class="text-muted small">{{ $primary->rights_statement_definition }}</span>@endif
            @if($primary->rights_statement_uri)<br><a href="{{ $primary->rights_statement_uri }}" target="_blank" rel="noopener" class="small">{{ __('Learn more') }} <i class="fas fa-external-link-alt"></i></a>@endif
          </dd>
        @endif

        @if($primary->cc_license_code)
          <dt class="col-sm-3">{{ __('License') }}</dt>
          <dd class="col-sm-9">
            CC {{ strtoupper($primary->cc_license_code) }}
            @if($primary->cc_license_uri)<a href="{{ $primary->cc_license_uri }}" target="_blank" rel="noopener" class="small ms-1">{{ __('View license') }} <i class="fas fa-external-link-alt"></i></a>@endif
          </dd>
        @endif

        @if($primary->copyright_status)
          <dt class="col-sm-3">{{ __('Copyright status') }}</dt>
          <dd class="col-sm-9">{{ $formOptions['copyright_status_options'][$primary->copyright_status] ?? $primary->copyright_status }}</dd>
        @endif

        @if($primary->rights_holder)
          <dt class="col-sm-3">{{ __('Rights Holder') }}</dt>
          <dd class="col-sm-9">
            @if($primary->rights_holder_uri)
              <a href="{{ $primary->rights_holder_uri }}" target="_blank" rel="noopener">{{ $primary->rights_holder }}</a>
            @else
              {{ $primary->rights_holder }}
            @endif
          </dd>
        @endif

        @if($primary->start_date || $primary->end_date)
          <dt class="col-sm-3">{{ __('Dates') }}</dt>
          <dd class="col-sm-9">{{ $primary->start_date ?: '...' }} - {{ $primary->end_date ?: __('open') }}</dd>
        @endif

        @if($primary->copyright_notice)
          <dt class="col-sm-3">{{ __('Copyright Notice') }}</dt>
          <dd class="col-sm-9">{{ $primary->copyright_notice }}</dd>
        @endif

        @if($primary->usage_conditions)
          <dt class="col-sm-3">{{ __('Usage conditions') }}</dt>
          <dd class="col-sm-9">{!! nl2br(e($primary->usage_conditions)) !!}</dd>
        @endif

        @if($primary->rights_note)
          <dt class="col-sm-3">{{ __('Rights note') }}</dt>
          <dd class="col-sm-9">{!! nl2br(e($primary->rights_note)) !!}</dd>
        @endif
      </dl>
    @else
      <p class="text-muted mb-0">{{ __('No extended rights information has been added.') }}</p>
    @endif
  </div>
</section>

@if($tkLabels->isNotEmpty())
<section class="card mb-3">
  <div class="card-header"><h5 class="mb-0">{{ __('Traditional Knowledge Labels') }}</h5></div>
  <div class="card-body">
    @foreach($tkLabels as $label)
      <div class="mb-2">
        <strong>{{ $label->name }}</strong> <span class="badge bg-secondary">{{ $label->code }}</span>
        @if($label->description)<p class="small text-muted mb-0">{{ html_entity_decode($label->description, ENT_QUOTES) }}</p>@endif
      </div>
    @endforeach
  </div>
</section>
@endif

@if($embargo)
<section class="card mb-3 border-danger">
  <div class="card-header bg-danger text-white"><h5 class="mb-0"><i class="fas fa-lock me-1"></i>{{ __('Embargo') }}</h5></div>
  <div class="card-body">
    <dl class="row mb-0">
      <dt class="col-sm-3">{{ __('Type') }}</dt>
      <dd class="col-sm-9">{{ $formOptions['embargo_type_options'][$embargo->embargo_type] ?? $embargo->embargo_type }}</dd>
      <dt class="col-sm-3">{{ __('Reason') }}</dt>
      <dd class="col-sm-9">{{ $formOptions['embargo_reason_options'][$embargo->reason] ?? ($embargo->reason ?: '-') }}</dd>
      <dt class="col-sm-3">{{ __('Dates') }}</dt>
      <dd class="col-sm-9">{{ $embargo->start_date }} - {{ $embargo->end_date ?: __('indefinite') }}</dd>
    </dl>
  </div>
</section>
@endif
@endsection

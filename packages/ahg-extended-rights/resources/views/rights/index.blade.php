@extends('theme::layouts.1col')

@section('title', __('Rights').' - '.($resource->title ?? $resource->slug))
@section('body-class', 'rights index')

@section('title-block')
  <div class="multiline-header d-flex flex-column mb-3">
    <h1 class="mb-0">{{ $resource->title ?? $resource->slug }}</h1>
    <span class="small">{{ __('Rights') }}</span>
  </div>
@endsection

@section('content')
  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  <div class="mb-3 d-flex flex-wrap gap-2">
    <a href="{{ url('/' . $resource->slug) }}" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-1"></i>{{ __('Back to record') }}
    </a>
    @if($canEdit)
    <a href="{{ route('ext-rights.add', $resource->slug) }}" class="btn btn-primary">
      <i class="fas fa-plus me-1"></i>{{ __('Add rights') }}
    </a>
    <a href="{{ route('ext-rights.edit-embargo', $resource->slug) }}" class="btn btn-outline-warning">
      <i class="fas fa-clock me-1"></i>{{ $embargo ? __('Edit embargo') : __('Add embargo') }}
    </a>
    <a href="{{ route('ext-rights.tk-labels', $resource->slug) }}" class="btn btn-outline-secondary">
      <i class="fas fa-tags me-1"></i>{{ __('TK labels') }}
    </a>
    @endif
  </div>

  {{-- Access Status Summary --}}
  <div class="card mb-4 border-{{ ($accessCheck['accessible'] ?? true) ? 'success' : 'warning' }}">
    <div class="card-header bg-{{ ($accessCheck['accessible'] ?? true) ? 'success' : 'warning' }} text-{{ ($accessCheck['accessible'] ?? true) ? 'white' : 'dark' }}">
      <h5 class="mb-0">
        <i class="fas fa-{{ ($accessCheck['accessible'] ?? true) ? 'check-circle' : 'exclamation-triangle' }} me-2"></i>
        {{ __('Access Status') }}
      </h5>
    </div>
    <div class="card-body">
      @if($accessCheck['accessible'] ?? true)
        <p class="text-success mb-0"><strong>{{ __('This item is accessible.') }}</strong></p>
      @else
        <p class="text-warning mb-2"><strong>{{ __('Access to this item may be restricted.') }}</strong></p>
        @if(!empty($accessCheck['restrictions']))
          <ul class="mb-0">
            @foreach($accessCheck['restrictions'] as $restriction)
            <li>
              {{ ucfirst(str_replace('_', ' ', $restriction['type'] ?? '')) }}
              @if(isset($restriction['reason'])) - {{ $formOptions['embargo_reason_options'][$restriction['reason']] ?? ucfirst(str_replace('_', ' ', $restriction['reason'])) }} @endif
              @if(isset($restriction['until'])) {{ __('(until :date)', ['date' => $restriction['until']]) }} @endif
            </li>
            @endforeach
          </ul>
        @endif
      @endif

      @if($accessCheck['rights_statement'] ?? null)
      <div class="mt-3">
        <strong>{{ __('Rights Statement:') }}</strong>
        <a href="{{ $accessCheck['rights_statement']['uri'] }}" target="_blank" class="ms-2">
          {{ $accessCheck['rights_statement']['name'] }}
          <i class="fas fa-external-link-alt ms-1"></i>
        </a>
      </div>
      @endif

      @if($accessCheck['cc_license'] ?? null)
      <div class="mt-2">
        <strong>{{ __('License:') }}</strong>
        <a href="{{ $accessCheck['cc_license']['uri'] }}" target="_blank" class="ms-2">
          @if($accessCheck['cc_license']['badge_url'] ?? null)
          <img src="{{ $accessCheck['cc_license']['badge_url'] }}" alt="{{ $accessCheck['cc_license']['name'] }}" height="31">
          @else
          {{ $accessCheck['cc_license']['name'] }}
          @endif
        </a>
      </div>
      @endif
    </div>
  </div>

  {{-- Active Embargo --}}
  @if($embargo)
  <div class="card mb-4 border-danger">
    <div class="card-header bg-danger text-white">
      <h5 class="mb-0"><i class="fas fa-lock me-2"></i>{{ __('Embargo') }}@if($embargo->start_date > date('Y-m-d')) <span class="badge bg-light text-dark">{{ $formOptions['embargo_status_options']['pending'] ?? __('Pending') }}</span>@endif</h5>
    </div>
    <div class="card-body">
      <dl class="row mb-0">
        <dt class="col-sm-3">{{ __('Type') }}</dt>
        <dd class="col-sm-9">{{ $formOptions['embargo_type_options'][$embargo->embargo_type] ?? ucfirst(str_replace('_', ' ', $embargo->embargo_type ?? '')) }}</dd>

        <dt class="col-sm-3">{{ __('Reason') }}</dt>
        <dd class="col-sm-9">{{ $formOptions['embargo_reason_options'][$embargo->reason] ?? ($embargo->reason ?: '-') }}</dd>

        <dt class="col-sm-3">{{ __('Start Date') }}</dt>
        <dd class="col-sm-9">{{ $embargo->start_date ? \Carbon\Carbon::parse($embargo->start_date)->format('j F Y') : '-' }}</dd>

        <dt class="col-sm-3">{{ __('End Date') }}</dt>
        <dd class="col-sm-9">
          @if($embargo->end_date)
            {{ \Carbon\Carbon::parse($embargo->end_date)->format('j F Y') }}
            @php $daysLeft = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($embargo->end_date), false); @endphp
            @if($daysLeft > 0)
              <span class="badge bg-warning text-dark ms-2">{{ __(':count days remaining', ['count' => $daysLeft]) }}</span>
            @endif
          @else
            <span class="text-danger">{{ __('Indefinite') }}</span>
          @endif
        </dd>

        @if($embargo->reason_note ?? null)
        <dt class="col-sm-3">{{ __('Note') }}</dt>
        <dd class="col-sm-9">{!! nl2br(e($embargo->reason_note)) !!}</dd>
        @endif
      </dl>
    </div>
  </div>
  @endif

  {{-- TK Labels --}}
  @if(isset($tkLabels) && count($tkLabels) > 0)
  <div class="card mb-4">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h5 class="mb-0"><i class="fas fa-tags me-2"></i>{{ __('Traditional Knowledge Labels') }}</h5>
    </div>
    <div class="card-body">
      <div class="row">
        @foreach($tkLabels as $label)
        <div class="col-md-6 mb-3">
          <div class="d-flex align-items-start">
            <span class="badge me-3" style="background-color: {{ $label->color ?? '#6c757d' }}; width: 60px; padding: 10px;">
              {{ $label->code ?? '' }}
            </span>
            <div>
              <strong>{{ $label->name ?? '' }}</strong>
              @if($label->verified ?? false)
                <i class="fas fa-check-circle text-success ms-1" title="{{ __('Verified') }}"></i>
              @endif
              <br>
              <small class="text-muted">{{ $label->description ?? '' }}</small>
              @if($label->community_name ?? null)
                <br><small>{{ __('Community: :community', ['community' => $label->community_name]) }}</small>
              @endif
            </div>
          </div>
        </div>
        @endforeach
      </div>
      <p class="mt-2 mb-0">
        <small>
          <i class="fas fa-info-circle me-1"></i>
          {{ __('Learn more about Traditional Knowledge Labels at') }}
          <a href="https://localcontexts.org" target="_blank">{{ __('Local Contexts') }}</a>
        </small>
      </p>
    </div>
  </div>
  @endif

  {{-- Rights Records --}}
  <div class="card mb-4">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h5 class="mb-0"><i class="fas fa-file-contract me-2"></i>{{ __('Rights Records') }}</h5>
    </div>
    <div class="card-body">
      @if(isset($rights) && count($rights) > 0)
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>{{ __('Basis') }}</th>
              <th>{{ __('Rights Statement / License') }}</th>
              <th>{{ __('Status') }}</th>
              <th>{{ __('Dates') }}</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @foreach($rights as $right)
            <tr>
              <td>
                @php
                  $basisColor = match($right->basis ?? '') {
                    'copyright' => 'primary', 'license' => 'success', 'statute' => 'warning', 'donor' => 'info', 'policy' => 'secondary', default => 'light'
                  };
                @endphp
                <span class="badge bg-{{ $basisColor }}">{{ $formOptions['basis_options'][$right->basis] ?? ucfirst($right->basis ?? '') }}</span>
                @if($right->is_primary ?? false)<br><small class="text-muted">{{ __('Primary') }}</small>@endif
              </td>
              <td>
                @if($right->rights_statement_name ?? null)
                  <a href="{{ $right->rights_statement_uri }}" target="_blank">
                    {{ $right->rights_statement_name }}
                  </a>
                @elseif($right->cc_license_name ?? null)
                  <a href="{{ $right->cc_license_uri }}" target="_blank">
                    @if($right->cc_badge_url ?? null)
                    <img src="{{ $right->cc_badge_url }}" alt="{{ $right->cc_license_name }}" height="20">
                    @else
                    {{ $right->cc_license_name }}
                    @endif
                  </a>
                @else
                  -
                @endif
              </td>
              <td>
                @if($right->copyright_status ?? null)
                  {{ $formOptions['copyright_status_options'][$right->copyright_status] ?? ucfirst(str_replace('_', ' ', $right->copyright_status)) }}
                @endif
                @if($right->copyright_holder ?? null)
                  <br><small>{{ __('Holder: :holder', ['holder' => $right->copyright_holder]) }}</small>
                  @if($right->rights_holder_uri ?? null)<a href="{{ $right->rights_holder_uri }}" target="_blank" rel="noopener" class="small ms-1"><i class="fas fa-external-link-alt"></i></a>@endif
                @endif
                @if($right->rights_note ?? null)
                  <br><small class="text-muted">{{ $right->rights_note }}</small>
                @endif
                @if($right->restriction_note ?? null)
                  <br><small class="text-muted">{{ __('Usage: :text', ['text' => $right->restriction_note]) }}</small>
                @endif
              </td>
              <td>
                @if(($right->start_date ?? null) || ($right->end_date ?? null))
                  {{ $right->start_date ?: '...' }} - {{ $right->end_date ?: '...' }}
                @else
                  -
                @endif
              </td>
              <td>
                <div class="btn-group btn-group-sm">
                  @if($canEdit)
                  <a href="{{ route('ext-rights.edit', [$resource->slug, $right->id]) }}" class="btn btn-outline-secondary" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">
                    <i class="fas fa-edit"></i>
                  </a>
                  @endif
                  @if($canDelete)
                  <form action="{{ route('ext-rights.delete', [$resource->slug, $right->id]) }}" method="post"
                        onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this rights record?')) }})" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
                      <i class="fas fa-trash"></i>
                    </button>
                  </form>
                  @endif
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @else
      <p class="text-muted mb-0">{{ __('No rights records have been added yet.') }}</p>
      @endif
    </div>
  </div>

  {{-- Orphan Work --}}
  @if($orphanWork)
  <div class="card mb-4">
    <div class="card-header bg-info text-white">
      <h5 class="mb-0"><i class="fas fa-search me-2"></i>{{ __('Orphan Work Due Diligence') }}</h5>
    </div>
    <div class="card-body">
      <dl class="row mb-0">
        <dt class="col-sm-3">{{ __('Status') }}</dt>
        <dd class="col-sm-9">
          @php
            $owColor = match($orphanWork->status ?? '') {
              'in_progress' => 'warning', 'completed' => 'success', 'rights_holder_found' => 'info', 'abandoned' => 'secondary', default => 'light'
            };
          @endphp
          <span class="badge bg-{{ $owColor }}">{{ $formOptions['orphan_work_status_options'][$orphanWork->status] ?? ucfirst(str_replace('_', ' ', (string) $orphanWork->status)) }}</span>
        </dd>
        <dt class="col-sm-3">{{ __('Work Type') }}</dt>
        <dd class="col-sm-9">{{ $formOptions['work_type_options'][$orphanWork->work_type] ?? ucfirst(str_replace('_', ' ', (string) $orphanWork->work_type)) }}</dd>
        <dt class="col-sm-3">{{ __('Search Started') }}</dt>
        <dd class="col-sm-9">{{ $orphanWork->search_started_date ?? '-' }}</dd>
        @if($orphanWork->search_completed_date ?? null)
        <dt class="col-sm-3">{{ __('Search Completed') }}</dt>
        <dd class="col-sm-9">{{ $orphanWork->search_completed_date }}</dd>
        @endif
      </dl>
      @if(\AhgCore\Services\AclService::isAdministrator(auth()->user()))
      <a href="{{ route('ext-rights-admin.orphan-work-edit', $orphanWork->id) }}" class="btn btn-sm btn-outline-info mt-2">{{ __('View Search Details') }}</a>
      @else
      <a href="{{ route('ext-rights.orphan-work', $resource->slug) }}" class="btn btn-sm btn-outline-info mt-2">{{ __('View Search Details') }}</a>
      @endif
    </div>
  </div>
  @endif
@endsection

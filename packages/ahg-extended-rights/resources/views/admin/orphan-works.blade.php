@extends('theme::layouts.2col')

@section('title', __('Orphan Works Due Diligence'))
@section('body-class', 'admin rights-admin orphan-works')

@section('sidebar')
  @include('ahg-extended-rights::admin._sidebar')
@endsection

@section('title-block')
  <div class="d-flex justify-content-between align-items-center">
    <h1 class="mb-0"><i class="fas fa-search me-2"></i>{{ __('Orphan Works Due Diligence') }}</h1>
    <a href="{{ route('ext-rights-admin.orphan-work-new') }}" class="btn btn-sm btn-primary">
      <i class="fas fa-plus me-1"></i> {{ __('New Search') }}
    </a>
  </div>
@endsection

@section('content')
  {{-- Status Filter --}}
  <div class="card mb-4">
    <div class="card-body py-2">
      <div class="btn-group" role="group">
        <a href="{{ route('ext-rights-admin.orphan-works', ['status' => 'all']) }}"
           class="btn btn-{{ ($status ?? 'all') === 'all' ? 'dark' : 'outline-dark' }}">{{ __('All') }}</a>
        @foreach($formOptions['orphan_work_status_options'] as $value => $label)
        <a href="{{ route('ext-rights-admin.orphan-works', ['status' => $value]) }}"
           class="btn btn-{{ $status === $value ? 'primary' : 'outline-primary' }}">{{ $label }}</a>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Orphan Works Table --}}
  <div class="card">
    <div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th>{{ __('Object') }}</th>
            <th>{{ __('Work Type') }}</th>
            <th>{{ __('Search Started') }}</th>
            <th>{{ __('Status') }}</th>
            <th>{{ __('Search Steps') }}</th>
            <th>{{ __('Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse($orphanWorks as $work)
          <tr>
            <td>
              @if($work->slug)<a href="{{ url($work->slug) }}">{{ $work->object_title ?: 'ID: ' . $work->object_id }}</a>@else{{ $work->object_title ?: 'ID: ' . $work->object_id }}@endif
            </td>
            <td>{{ $formOptions['work_type_options'][$work->work_type] ?? ucfirst(str_replace('_', ' ', (string) $work->work_type)) }}</td>
            <td>{{ $work->search_started_date ? \Carbon\Carbon::parse($work->search_started_date)->format('d M Y') : '-' }}</td>
            <td>
              @php
                $statusColor = match($work->status ?? '') {
                  'in_progress' => 'warning', 'completed' => 'success', 'rights_holder_found' => 'info', 'abandoned' => 'secondary', default => 'light'
                };
              @endphp
              <span class="badge bg-{{ $statusColor }}">{{ $formOptions['orphan_work_status_options'][$work->status] ?? ucfirst(str_replace('_', ' ', (string) $work->status)) }}</span>
            </td>
            <td>
              <span class="badge bg-secondary">{{ $work->step_count }}</span>
            </td>
            <td>
              <div class="btn-group btn-group-sm">
                <a href="{{ route('ext-rights-admin.orphan-work-edit', $work->id) }}" class="btn btn-outline-secondary" title="{{ __('View/Edit') }}">
                  <i class="fas fa-edit"></i>
                </a>
                @if(($work->status ?? '') === 'in_progress')
                <form method="POST" action="{{ route('ext-rights-admin.complete-orphan-search', $work->id) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Mark this search as complete?')) }})">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('Mark Complete') }}" aria-label="{{ __('Mark Complete') }}"><i class="fas fa-check"></i></button>
                </form>
                @endif
              </div>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="6" class="text-center text-muted py-4">{{ __('No orphan work searches found.') }}</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $orphanWorks->links() }}</div>

  {{-- Info Panel --}}
  <div class="card mt-4">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h5 class="mb-0">{{ __('About Orphan Works') }}</h5>
    </div>
    <div class="card-body">
      <p>{{ __('Orphan works are copyrighted works whose rights holders cannot be identified or located after a diligent search. Before using an orphan work, institutions should conduct and document a thorough due diligence search.') }}</p>

      <h6>{{ __('Recommended Search Sources:') }}</h6>
      <ul>
        <li>{{ __('Copyright registries and databases') }}</li>
        <li>{{ __('Author/artist societies and collecting organizations') }}</li>
        <li>{{ __('Publisher records and catalogs') }}</li>
        <li>{{ __('Library and archive catalogs') }}</li>
        <li>{{ __('Internet searches') }}</li>
        <li>{{ __('Newspaper and publication archives') }}</li>
      </ul>

      <p class="text-muted mb-0">
        <i class="fas fa-info-circle me-1"></i>
        {{ __('Document each search step thoroughly, including negative results. This documentation may be required to demonstrate due diligence.') }}
      </p>
    </div>
  </div>
@endsection

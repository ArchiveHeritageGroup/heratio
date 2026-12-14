@extends('ahg-theme-b5::layout')

@section('title', __('Browse Rights'))

@section('content')
<div class="container-fluid mt-3">
  @include('ahg-extended-rights::admin._sidebar')

  <h1><i class="fas fa-search"></i> {{ __('Browse Rights') }}</h1>

  {{-- Filters --}}
  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" class="row g-2">
        <div class="col-md-2">
          <label class="form-label" for="er_type">{{ __('Type') }}</label>
          <select name="type" id="er_type" class="form-select form-select-sm">
            <option value="">{{ __('All') }}</option>
            @foreach($kinds as $value => $label)
            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label" for="er_q">{{ __('Search') }}</label>
          <input type="text" name="q" id="er_q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="{{ __('Object title or ID') }}">
        </div>
        <div class="col-md-2">
          <label class="form-label" for="er_repository">{{ __('Repository') }}</label>
          <select name="repository" id="er_repository" class="form-select form-select-sm">
            <option value="">{{ __('All') }}</option>
            @foreach($repositories ?? [] as $repo)
              <option value="{{ $repo->id }}" {{ request('repository') == $repo->id ? 'selected' : '' }}>{{ $repo->name ?? '' }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2 d-flex align-items-end gap-1">
          <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter') }}</button>
          <a href="{{ route('ext-rights-admin.browse') }}" class="btn btn-sm btn-secondary">{{ __('Clear') }}</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-body table-responsive">
      <table class="table table-striped table-hover">
        <thead>
          <tr><th>{{ __('Object') }}</th><th>{{ __('Rights Type') }}</th><th>{{ __('Value') }}</th><th>{{ __('Date') }}</th><th>{{ __('Actions') }}</th></tr>
        </thead>
        <tbody>
          @forelse($rights ?? [] as $right)
          <tr>
            <td>
              @if(!empty($right->slug))<a href="{{ url('/'.$right->slug) }}">{{ $right->title ?: 'ID: '.$right->object_id }}</a>@else{{ $right->title ?: 'ID: '.$right->object_id }}@endif
            </td>
            <td>{{ $right->rights_type }}</td>
            <td>{{ $right->rights_value ?? '' }}</td>
            <td>{{ implode(' - ', array_filter([$right->start_date, $right->end_date])) ?: '-' }}</td>
            <td>
              @if(!empty($right->slug))
                <a href="{{ route('ext-rights.index', ['slug' => $right->slug]) }}" class="btn btn-sm btn-outline-primary" title="{{ __('View rights') }}" aria-label="{{ __('View rights') }}"><i class="fas fa-eye"></i></a>
              @endif
            </td>
          </tr>
          @empty
          <tr><td colspan="5" class="text-muted">{{ __('No rights records found.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $rights->links() }}</div>
</div>
@endsection

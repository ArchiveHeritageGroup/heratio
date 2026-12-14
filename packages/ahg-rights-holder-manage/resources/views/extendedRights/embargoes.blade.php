@extends('theme::layouts.1col')

@section('title', __('Embargo Management'))
@section('body-class', 'extended-rights embargoes')

@section('title-block')
  <h1 class="mb-0">{{ __('Embargo Management') }}</h1>
@endsection

@section('content')
<div class="card">
  <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
    <h5 class="mb-0">{{ __('Active Embargoes') }}</h5>
  </div>
  <div class="card-body">
    @if(!empty($embargoes) && count($embargoes) > 0)
      <table class="table table-striped table-hover">
        <thead>
          <tr style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
            <th>{{ __('Title') }}</th><th>{{ __('Type') }}</th><th>{{ __('Start Date') }}</th><th>{{ __('End Date') }}</th><th>{{ __('Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($embargoes as $embargo)
            <tr>
              <td>
                @if($embargo->slug)<a href="{{ url('/'.$embargo->slug) }}">{{ $embargo->object_title ?: '#'.$embargo->object_id }}</a>@else{{ $embargo->object_title ?: '#'.$embargo->object_id }}@endif
              </td>
              <td>
                <span class="badge bg-{{ ($embargo->embargo_type ?? 'full') === 'full' ? 'danger' : 'warning' }}">
                  {{ $formOptions['embargo_type_options'][$embargo->embargo_type] ?? ucfirst(str_replace('_', ' ', (string) $embargo->embargo_type)) }}
                </span>
              </td>
              <td>{{ $embargo->start_date ?? '-' }}</td>
              <td>
                @if(!empty($embargo->end_date))
                  {{ $embargo->end_date }}
                @else
                  <span class="text-muted">{{ __('Indefinite') }}</span>
                @endif
              </td>
              <td>
                <form method="POST" action="{{ route('extended-rights.lift-embargo', $embargo->id) }}" class="d-inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Are you sure you want to lift this embargo?')) }})">
                  @csrf
                  <button type="submit" class="btn btn-sm atom-btn-white">
                    <i class="fas fa-unlock"></i> {{ __('Lift') }}
                  </button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
      {{ $embargoes->links() }}
    @else
      <div class="alert alert-info"><i class="fas fa-info-circle"></i> {{ __('No active embargoes found.') }}</div>
    @endif
  </div>
</div>

<div class="mt-3">
  <a href="{{ route('extended-rights.index') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left"></i> {{ __('Back to Extended Rights') }}</a>
</div>
@endsection

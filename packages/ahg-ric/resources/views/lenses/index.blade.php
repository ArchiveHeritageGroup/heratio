{{-- heratio#1798 - contextual lenses: the user's own lenses and the presets to start from. --}}
@extends('theme::layouts.1col')
@section('title', __('Contextual lenses'))

@section('content')
<div class="container-fluid py-3">
  <h1 class="h4">{{ __('Contextual lenses') }}</h1>
  <p class="text-muted">{{ __('A lens says where to start, which relations to follow and how far. It runs under your own read rights, and each result is kept so it can be opened again as a graph or a table.') }}</p>
  @include('ahg-ric::lenses._alerts')

  <h2 class="h5 mt-3">{{ __('Start a lens') }}</h2>
  <div class="d-flex flex-wrap gap-2 mb-4">
    @foreach ($presets as $code => $label)
      <a class="btn btn-outline-primary" href="{{ route('ric.lenses.create', ['preset' => $code]) }}">{{ __($label) }}</a>
    @endforeach
    <a class="btn btn-outline-secondary" href="{{ route('ric.lenses.create') }}">{{ __('From nothing or a definition') }}</a>
  </div>

  <h2 class="h5">{{ __('Your lenses') }}</h2>
  @if ($lenses->isEmpty())
    <p>{{ __('You have no lenses yet.') }}</p>
  @else
    <table class="table table-sm table-striped">
      <caption class="visually-hidden">{{ __('Your lenses') }}</caption>
      <thead><tr><th scope="col">{{ __('Title') }}</th><th scope="col">{{ __('Revision') }}</th><th scope="col">{{ __('Changed') }}</th></tr></thead>
      <tbody>
      @foreach ($lenses as $lens)
        <tr>
          <td><a href="{{ route('ric.lenses.show', $lens->id) }}">{{ $lens->title }}</a></td>
          <td>{{ $lens->current_revision }}</td>
          <td>{{ $lens->updated_at }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
    {{ $lenses->links() }}
  @endif
</div>
@endsection

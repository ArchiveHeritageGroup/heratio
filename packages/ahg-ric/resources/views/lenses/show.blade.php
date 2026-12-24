{{-- heratio#1798 - one lens: its current revision, earlier revisions, and the results of its runs. --}}
@extends('theme::layouts.1col')
@section('title', $lens->title)

@section('content')
<div class="container-fluid py-3" style="max-width:1100px">
  <h1 class="h4">{{ $lens->title }}</h1>
  @if ($lens->purpose)<p>{{ $lens->purpose }}</p>@endif
  @include('ahg-ric::lenses._alerts')

  <div class="d-flex flex-wrap gap-2 mb-3">
    <form method="post" action="{{ route('ric.lenses.run', $lens->id) }}">@csrf
      <button type="submit" class="btn btn-primary">{{ __('Run lens') }}</button>
    </form>
    <a class="btn btn-outline-secondary" href="{{ route('ric.lenses.edit', $lens->id) }}">{{ __('Revise') }}</a>
    <a class="btn btn-outline-secondary" href="{{ route('ric.lenses.definition', $lens->id) }}">{{ __('Definition (JSON)') }}</a>
    <a class="btn btn-link" href="{{ route('ric.lenses.index') }}">{{ __('All lenses') }}</a>
  </div>

  <h2 class="h5">{{ __('Revision :n', ['n' => $revision->number]) }}</h2>
  <dl class="row">
    <dt class="col-sm-3">{{ __('Starting points') }}</dt><dd class="col-sm-9">{{ count($definition['seeds']) }}</dd>
    <dt class="col-sm-3">{{ __('Relation types') }}</dt><dd class="col-sm-9">{{ implode(', ', array_map([\AhgRic\Lens\LensDefinition::class, 'prefixed'], $definition['predicates'])) }}</dd>
    <dt class="col-sm-3">{{ __('Direction') }}</dt><dd class="col-sm-9">{{ $definition['direction'] }}</dd>
    <dt class="col-sm-3">{{ __('Depth') }}</dt><dd class="col-sm-9">{{ $definition['depth'] }}</dd>
    <dt class="col-sm-3">{{ __('Entity types') }}</dt><dd class="col-sm-9">{{ $definition['entityTypes'] ? implode(', ', array_map([\AhgRic\Lens\LensDefinition::class, 'prefixed'], $definition['entityTypes'])) : __('All') }}</dd>
    <dt class="col-sm-3">{{ __('Assertion kinds') }}</dt><dd class="col-sm-9">{{ implode(', ', $definition['assertionKinds']) }}</dd>
    <dt class="col-sm-3">{{ __('Review statuses') }}</dt><dd class="col-sm-9">{{ implode(', ', $definition['reviewStatuses']) }}</dd>
  </dl>

  <h2 class="h5">{{ __('Results') }}</h2>
  @if ($runs->isEmpty())
    <p>{{ __('This lens has not been run yet.') }}</p>
  @else
    <table class="table table-sm">
      <caption class="visually-hidden">{{ __('Results of this lens') }}</caption>
      <thead><tr><th scope="col">{{ __('Result') }}</th><th scope="col">{{ __('Revision') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Finished') }}</th></tr></thead>
      <tbody>
      @foreach ($runs as $r)
        <tr>
          <td><a href="{{ route('ric.lenses.result', $r->uuid) }}">{{ $r->uuid }}</a></td>
          <td>{{ $r->revision_number }}</td>
          <td>{{ __($statuses[$r->status] ?? $r->status) }}@if ($r->stopped) ({{ __('limit reached: :limit', ['limit' => $r->stopped]) }})@endif</td>
          <td>{{ $r->finished_at }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  @endif

  <h2 class="h5">{{ __('Revisions') }}</h2>
  <ul>@foreach ($revisions as $rev)<li>{{ __('Revision :n', ['n' => $rev->number]) }} - {{ $rev->created_at }}</li>@endforeach</ul>
</div>
@endsection

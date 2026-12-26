@extends('theme::layouts.1col')
@section('title', __('Place details: :name', ['name' => $place->name]))
@section('content')
{{-- heratio#1847: one place, with its names over time, where it sat, and where it is. --}}
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('term.show', $place->slug) }}">{{ $place->name }}</a></li>
    <li class="breadcrumb-item active">{{ __('Place details') }}</li>
  </ol></nav>
  <h1 class="h3">{{ $place->name }} <small class="text-muted">{{ __('Place details') }}</small></h1>
  <p class="text-muted">{{ __('The preferred name is the term name; edit it on the term. Here you record the other names the place has had, the places it belonged to over time, its coordinates and its authority link.') }}</p>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <h2 class="h5 mt-4">{{ __('Names') }}</h2>
  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Language') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th>@auth<th></th>@endauth</tr></thead>
    <tbody>
      <tr><td><strong>{{ $place->name }}</strong></td><td colspan="4">{{ __('Preferred name (the term)') }}</td>@auth<td></td>@endauth</tr>
      @foreach($names as $n)
        <tr>
          <td>{{ $n->name }}@if($n->is_preferred) <span class="badge bg-success">{{ __('preferred for its period') }}</span>@endif @if($n->note)<div class="small text-muted">{{ $n->note }}</div>@endif</td>
          <td>{{ $nameTypes[$n->name_type] ?? $n->name_type }}</td><td>{{ $n->language }}</td><td>{{ $n->start_date }}</td><td>{{ $n->end_date }}</td>
          @auth<td><form method="post" action="{{ route('term.place.names.remove', [$place->slug, $n->id]) }}">@csrf @method('DELETE')<button class="btn btn-sm atom-btn-outline-danger">{{ __('Remove') }}</button></form></td>@endauth
        </tr>
      @endforeach
    </tbody>
  </table>
  @auth
  <form method="post" action="{{ route('term.place.names.add', $place->slug) }}" class="row g-2 mb-4">
    @csrf
    <div class="col-md-3"><label class="form-label" for="pn-name">{{ __('Name') }}</label><input id="pn-name" name="name" class="form-control" required></div>
    <div class="col-md-2"><label class="form-label" for="pn-type">{{ __('Type') }}</label><select id="pn-type" name="name_type" class="form-select"><option value="">-</option>@foreach($nameTypes as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="form-label" for="pn-lang">{{ __('Language') }}</label><input id="pn-lang" name="language" class="form-control" placeholder="en"></div>
    <div class="col-md-2"><label class="form-label" for="pn-from">{{ __('From') }}</label><input id="pn-from" type="date" name="start_date" class="form-control"></div>
    <div class="col-md-2"><label class="form-label" for="pn-to">{{ __('To') }}</label><input id="pn-to" type="date" name="end_date" class="form-control"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn atom-btn-white w-100">{{ __('Add name') }}</button></div>
    <div class="col-md-10"><label class="form-label" for="pn-note">{{ __('Note') }}</label><input id="pn-note" name="note" class="form-control"></div>
    <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_preferred" value="1" id="pn-pref"><label class="form-check-label" for="pn-pref">{{ __('Preferred for its period') }}</label></div></div>
  </form>
  @endauth

  <h2 class="h5 mt-4">{{ __('Part of') }}</h2>
  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Place') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th>@auth<th></th>@endauth</tr></thead>
    <tbody>
    @forelse($hierarchy as $h)
      <tr><td>@if($h->parent_slug)<a href="{{ route('term.place', $h->parent_slug) }}">{{ $h->parent_name }}</a>@else{{ $h->parent_name }}@endif</td><td>{{ $h->start_date }}</td><td>{{ $h->end_date }}</td>
        @auth<td><form method="post" action="{{ route('term.place.parents.remove', [$place->slug, $h->id]) }}">@csrf @method('DELETE')<button class="btn btn-sm atom-btn-outline-danger">{{ __('Remove') }}</button></form></td>@endauth</tr>
    @empty
      <tr><td colspan="4" class="text-muted">{{ __('No dated hierarchy recorded.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
  @auth
  <form method="post" action="{{ route('term.place.parents.add', $place->slug) }}" class="row g-2 mb-4">
    @csrf
    <div class="col-md-5"><label class="form-label" for="ph-parent">{{ __('Belonged to') }}</label><select id="ph-parent" name="parent_term_id" class="form-select" required><option value="">-</option>@foreach($placeOptions as $pid => $pname)<option value="{{ $pid }}">{{ $pname }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label" for="ph-from">{{ __('From') }}</label><input id="ph-from" type="date" name="start_date" class="form-control"></div>
    <div class="col-md-2"><label class="form-label" for="ph-to">{{ __('To') }}</label><input id="ph-to" type="date" name="end_date" class="form-control"></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn atom-btn-white w-100">{{ __('Add') }}</button></div>
  </form>
  @endauth

  <h2 class="h5 mt-4">{{ __('Location and authority') }}</h2>
  <table class="table table-bordered table-sm">
    <tr><th style="width:12rem">{{ __('Coordinates') }}</th><td>@if($ric && $ric->latitude !== null){{ $ric->latitude }}, {{ $ric->longitude }}@else - @endif</td></tr>
    <tr><th>{{ __('Authority link') }}</th><td>@if($ric && $ric->authority_uri)<a href="{{ $ric->authority_uri }}" rel="noopener" target="_blank">{{ $ric->authority_uri }}</a>@else - @endif</td></tr>
    @foreach($matches as $m)
      <tr><th>{{ __('Accepted match') }}</th><td>{{ $m->source }}: {{ $m->matched_name }} ({{ $m->accepted_at }})</td></tr>
    @endforeach
  </table>
  @auth
  <form method="post" action="{{ route('term.place.coordinates', $place->slug) }}" class="row g-2 mb-3">
    @csrf
    <div class="col-md-3"><label class="form-label" for="pc-lat">{{ __('Latitude') }}</label><input id="pc-lat" name="latitude" class="form-control" value="{{ $ric->latitude ?? '' }}"></div>
    <div class="col-md-3"><label class="form-label" for="pc-lng">{{ __('Longitude') }}</label><input id="pc-lng" name="longitude" class="form-control" value="{{ $ric->longitude ?? '' }}"></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn atom-btn-white">{{ __('Save coordinates') }}</button></div>
    <div class="col-12 form-text">{{ __('Optional: a place that no longer exists may have none.') }}</div>
  </form>

  <form method="get" action="{{ route('term.place', $place->slug) }}" class="row g-2 mb-3">
    <div class="col-md-6"><label class="form-label" for="pl-q">{{ __('Find in GeoNames and Wikidata') }}</label><input id="pl-q" name="q" class="form-control" value="{{ $query ?: $place->name }}"></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn atom-btn-white">{{ __('Search') }}</button></div>
  </form>
  @if($query !== '')
    <table class="table table-bordered table-sm">
      <thead><tr><th>{{ __('Source') }}</th><th>{{ __('Name') }}</th><th>{{ __('Where') }}</th><th>{{ __('Coordinates') }}</th><th></th></tr></thead>
      <tbody>
      @forelse($candidates as $c)
        <tr>
          <td>{{ $c['source'] }}</td><td><a href="{{ $c['external_uri'] }}" rel="noopener" target="_blank">{{ $c['authorized_name'] }}</a></td>
          <td>{{ $c['detail'] }}</td><td>{{ $c['latitude'] }} {{ $c['longitude'] }}</td>
          <td><form method="post" action="{{ route('term.place.match', $place->slug) }}">@csrf
            @foreach(['source', 'external_id', 'external_uri', 'authorized_name', 'latitude', 'longitude'] as $k)<input type="hidden" name="{{ $k }}" value="{{ $c[$k] }}">@endforeach
            <button class="btn btn-sm atom-btn-white">{{ __('Accept') }}</button></form></td>
        </tr>
      @empty
        <tr><td colspan="5" class="text-muted">{{ __('No candidates found.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
  @endif
  @endauth
</div>
@endsection

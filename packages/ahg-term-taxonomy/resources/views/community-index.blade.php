@extends('theme::layouts.1col')
@section('title', __('Community vocabularies'))
@section('content')
{{-- heratio#1854: vocabularies owned by named communities, alongside the standard subject headings. --}}
<div class="container py-4">
  <h1 class="h3">{{ __('Community vocabularies') }}</h1>
  <p class="text-muted">{{ __('Vocabularies that belong to a community, in its own languages and under its own rules. Their terms are mapped to standard subject headings, so a search with either finds the same records.') }}</p>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Vocabulary') }}</th><th>{{ __('Community') }}</th><th>{{ __('Languages') }}</th><th>{{ __('Terms') }}</th></tr></thead>
    <tbody>
    @forelse($schemes as $s)
      <tr><td><a href="{{ route('taxonomy.community.show', $s->id) }}">{{ $s->title ?: $s->community_name }}</a></td><td>{{ $s->community_name }}</td><td>{{ $s->languages }}</td><td>{{ number_format($s->term_count) }}</td></tr>
    @empty
      <tr><td colspan="4" class="text-muted">{{ __('No community vocabularies yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>

  @if(auth()->check() && \AhgCore\Services\AclService::hasPermission(auth()->id(), 'createTerm'))
  <h2 class="h5 mt-4">{{ __('Add a community vocabulary') }}</h2>
  <form method="post" action="{{ route('taxonomy.community.store') }}" class="row g-2">
    @csrf
    <div class="col-md-6"><label class="form-label" for="cv-title">{{ __('Vocabulary name') }}</label><input id="cv-title" name="title" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label" for="cv-community">{{ __('Community') }}</label><input id="cv-community" name="community_name" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label" for="cv-icip">{{ __('ICIP community record') }}</label><select id="cv-icip" name="icip_community_id" class="form-select"><option value="">-</option>@foreach($communities as $cid => $cname)<option value="{{ $cid }}">{{ $cname }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label" for="cv-cust">{{ __('Custodian (user name)') }}</label><input id="cv-cust" name="custodian_username" class="form-control"></div>
    <div class="col-md-4"><label class="form-label" for="cv-lang">{{ __('Languages (codes, comma separated)') }}</label><input id="cv-lang" name="languages" class="form-control" placeholder="zu, nso"></div>
    <div class="col-md-6"><label class="form-label" for="cv-cname">{{ __('Contact name') }}</label><input id="cv-cname" name="contact_name" class="form-control"></div>
    <div class="col-md-6"><label class="form-label" for="cv-cemail">{{ __('Contact email') }}</label><input id="cv-cemail" type="email" name="contact_email" class="form-control"></div>
    <div class="col-12"><label class="form-label" for="cv-desc">{{ __('Description and rules of use') }}</label><textarea id="cv-desc" name="description" class="form-control" rows="3"></textarea></div>
    <div class="col-12"><button class="btn atom-btn-white">{{ __('Create') }}</button></div>
  </form>
  @endif
</div>
@endsection

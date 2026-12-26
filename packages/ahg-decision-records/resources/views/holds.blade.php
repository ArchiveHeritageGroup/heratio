{{-- Legal holds on decision records (heratio#1851). --}}
@extends('theme::layouts.1col')
@section('title', __('Decision records legal holds'))

@section('content')
<h1>{{ __('Legal holds') }}</h1>
@include('decision-records::_nav', ['here' => __('Legal holds')])

<p>{{ __('An active hold blocks disposal of every decision record it covers: one request, every request of one person, or a whole system. A records management legal hold on a system\'s archival series holds its records too.') }}</p>
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Covers') }}</th><th scope="col">{{ __('Reason') }}</th><th scope="col">{{ __('Placed') }}</th><th scope="col">{{ __('Release') }}</th></tr></thead>
  <tbody>
    @forelse ($holds as $h)
      <tr>
        <td>@if ($h->request_id){{ __('Request') }} <a href="{{ route('decision-records.show', $h->request_id) }}">{{ $h->request_ref }}</a>@elseif ($h->subject_ref){{ __('Person') }} {{ $h->subject_ref }}@else{{ __('System') }} {{ $h->system_name }}@endif</td>
        <td>{{ $h->reason }}</td><td>{{ $h->placed_at }}</td>
        <td><form method="post" action="{{ route('decision-records.holds.release', $h->id) }}" class="d-flex gap-2">@csrf
          <label class="visually-hidden" for="rel-{{ $h->id }}">{{ __('Release reason') }}</label>
          <input class="form-control form-control-sm" id="rel-{{ $h->id }}" name="release_reason" required maxlength="5000" placeholder="{{ __('Release reason') }}">
          <button class="btn btn-sm btn-outline-secondary" type="submit">{{ __('Release') }}</button></form></td>
      </tr>
    @empty
      <tr><td colspan="4" class="text-muted">{{ __('No active holds.') }}</td></tr>
    @endforelse
  </tbody>
</table>

<h2 class="h5">{{ __('Hold one person\'s records, or a whole system') }}</h2>
<form method="post" action="{{ route('decision-records.holds.place') }}" class="row g-2 align-items-end">
  @csrf
  <div class="col-md-2"><label class="form-label" for="h-scope">{{ __('Hold') }}</label>
    <select class="form-select" id="h-scope" name="scope"><option value="subject">{{ __('One person') }}</option><option value="system">{{ __('Whole system') }}</option></select></div>
  <div class="col-md-3"><label class="form-label" for="h-subject">{{ __('Person (subject reference)') }}</label><input class="form-control" id="h-subject" name="subject_ref" maxlength="191"></div>
  <div class="col-md-3"><label class="form-label" for="h-system">{{ __('Decision system') }}</label>
    <select class="form-select" id="h-system" name="system_id"><option value="">-</option>@foreach ($systems as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-3"><label class="form-label" for="h-reason">{{ __('Reason') }}</label><input class="form-control" id="h-reason" name="reason" required maxlength="5000"></div>
  <div class="col-md-1"><button class="btn btn-warning" type="submit">{{ __('Place') }}</button></div>
</form>
@endsection

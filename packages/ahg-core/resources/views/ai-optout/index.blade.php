{{-- Records and repositories whose AI processing is switched off (heratio#1803). Staff only. --}}
@extends('theme::layouts.1col')
@section('title', __('No AI processing'))

@section('content')
<h1 class="h3"><i class="fas fa-ban me-2"></i>{{ __('No AI processing') }}</h1>
<p class="text-muted">{{ __('Records and repositories listed here are never sent to an AI model: no text recognition, entity extraction, summaries, translation, description suggestions, face detection, image indexing or chatbot answers. A record covers everything below it; a repository covers everything it holds. Use it where a community or depositor has asked that their material not be used with AI.') }}</p>
@if(session('notice'))<div class="alert alert-success">{{ session('notice') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

@if(! $available)
  <div class="alert alert-warning">{{ __('The table for this list is not installed yet. Run the database migrations.') }}</div>
@else
<form method="POST" action="{{ route('ai-optout.store') }}" class="card card-body mb-4">
  @csrf
  <div class="row g-2">
    <div class="col-md-5">
      <label class="form-label" for="aio-target">{{ __('Record or repository') }}</label>
      <input id="aio-target" name="target" class="form-control" required maxlength="255" value="{{ old('target') }}" placeholder="{{ __('Address, slug or id') }}">
    </div>
    <div class="col-md-5">
      <label class="form-label" for="aio-reason">{{ __('Reason') }}</label>
      <input id="aio-reason" name="reason" class="form-control" maxlength="1000" value="{{ old('reason') }}" placeholder="{{ __('For example: community request, depositor agreement') }}">
    </div>
    <div class="col-md-2 d-flex align-items-end">
      <button type="submit" class="btn btn-primary w-100">{{ __('Switch AI off') }}</button>
    </div>
  </div>
</form>

@if($rows->isEmpty())
  <p class="text-muted">{{ __('No record or repository has AI processing switched off.') }}</p>
@else
<table class="table table-sm align-middle">
  <thead><tr><th>{{ __('Record or repository') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Set by') }}</th><th>{{ __('Date') }}</th><th></th></tr></thead>
  <tbody>
  @foreach($rows as $r)
    @php($isRepo = $r->class_name === 'QubitRepository')
    <tr>
      <td>
        @if($r->slug)
          <a href="{{ $isRepo ? url('/repository/'.$r->slug) : url('/'.$r->slug) }}">{{ ($isRepo ? $r->repo_name : $r->title) ?: $r->slug }}</a>
        @else
          {{ __('Record :id', ['id' => $r->object_id]) }}
        @endif
        @if($isRepo)<span class="badge bg-secondary ms-1">{{ __('Repository') }}</span>@endif
      </td>
      <td>{{ $r->reason }}</td>
      <td>{{ $r->username }}</td>
      <td>{{ \Illuminate\Support\Str::limit((string) $r->updated_at, 10, '') }}</td>
      <td class="text-end">
        <form method="POST" action="{{ route('ai-optout.destroy', $r->object_id) }}">
          @csrf
          <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Allow AI again') }}</button>
        </form>
      </td>
    </tr>
  @endforeach
  </tbody>
</table>
@endif
@endif
@endsection

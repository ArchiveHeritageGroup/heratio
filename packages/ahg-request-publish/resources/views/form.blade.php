@extends('theme::layouts.1col')

@section('title', __('Request to Publish'))
@section('body-class', 'publish-request form')

@section('content')
  <h1 class="h3">{{ __('Request to Publish') }}</h1>
  <p><a href="{{ url('/'.$slug) }}">{{ $title }}</a></p>

  @if($errors->any())
    <div class="alert alert-danger" role="alert">
      <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <form method="post" action="{{ route('publish-request.submit') }}">
    @csrf
    <input type="hidden" name="information_object_id" value="{{ $id }}">
    <div class="mb-3">
      <label class="form-label" for="submitter_name">{{ __('Name') }}</label>
      <input class="form-control" id="submitter_name" name="submitter_name" maxlength="190" autocomplete="name" value="{{ old('submitter_name') }}">
    </div>
    <div class="mb-3">
      <label class="form-label" for="submitter_email">{{ __('Email') }} <span class="text-danger">*</span></label>
      <input type="email" class="form-control" id="submitter_email" name="submitter_email" maxlength="190" required autocomplete="email" value="{{ old('submitter_email') }}">
    </div>
    <div class="mb-3">
      <label class="form-label" for="message_text">{{ __('Message') }}</label>
      <textarea class="form-control" id="message_text" name="message_text" rows="5" maxlength="10000">{{ old('message_text') }}</textarea>
    </div>
    <button type="submit" class="btn atom-btn-outline-success">{{ __('Submit') }}</button>
    <a href="{{ url('/'.$slug) }}" class="btn atom-btn-white">{{ __('Cancel') }}</a>
  </form>
@endsection

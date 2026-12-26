@extends('theme::layouts.1col')
@section('title', __('File plan classes and functions'))
@section('content')
{{-- heratio#1845: a file plan class, an ISDF function and a RiC Activity type are one thing. --}}
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('records.fileplan.index') }}">{{ __('File plan') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Classes and functions') }}</li>
  </ol></nav>
  <h1 class="h3">{{ __('File plan classes and functions') }}</h1>
  <p class="text-muted">{{ __('Link each class to the business function it represents: an existing function record, or a new one made from the class. Records filed under a class then sit under its function, and the function page shows its file plan position, retention rule, records and agents. Nothing is deleted. Use "Preview" first to see what would change.') }}</p>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  @if(is_array($plan))
    <div class="alert alert-info">
      <strong>{{ __('Preview - nothing has been changed yet.') }}</strong>
      @if(empty($plan))
        <p class="mb-0">{{ __('These choices change nothing.') }}</p>
      @else
        <ul class="mb-0">@foreach($plan as $step)<li>{{ $step['node']->code }} {{ $step['node']->title }}: {{ $step['label'] }}@if($step['function_id']) - {{ $functionOptions[$step['function_id']] ?? '' }}@endif</li>@endforeach</ul>
      @endif
    </div>
  @endif

  <form method="post" action="{{ route('records.fileplan.functions.apply') }}">
    @csrf
    <table class="table table-bordered table-sm">
      <thead><tr><th>{{ __('Class') }}</th><th>{{ __('Linked function now') }}</th><th style="width:40%">{{ __('Choose') }}</th></tr></thead>
      <tbody>
      @forelse($nodes as $n)
        @php $chosen = $map[$n->id] ?? 'keep'; @endphp
        <tr>
          <td style="padding-left: {{ 0.5 + ((int) $n->depth) * 1.2 }}rem"><code>{{ $n->code }}</code> {{ $n->title }}</td>
          <td>{{ $n->function_name ?: '-' }}</td>
          <td>
            <label class="visually-hidden" for="map-{{ $n->id }}">{{ __('Choice for :c', ['c' => $n->code]) }}</label>
            <select id="map-{{ $n->id }}" name="map[{{ $n->id }}]" class="form-select form-select-sm">
              <option value="keep" @selected($chosen === 'keep')>{{ __('Leave as it is') }}</option>
              <option value="create" @selected($chosen === 'create')>{{ __('Make a new function from this class') }}</option>
              @if($n->function_object_id)<option value="clear" @selected($chosen === 'clear')>{{ __('Unlink (keep the function)') }}</option>@endif
              <optgroup label="{{ __('Link to an existing function') }}">
                @foreach($functionOptions as $fid => $fname)<option value="f:{{ $fid }}" @selected($chosen === 'f:'.$fid)>{{ $fname }}</option>@endforeach
              </optgroup>
            </select>
          </td>
        </tr>
      @empty
        <tr><td colspan="3" class="text-muted">{{ __('The file plan has no classes yet.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
    <button type="submit" name="dry_run" value="1" class="btn atom-btn-outline-light">{{ __('Preview') }}</button>
    <button type="submit" class="btn atom-btn-white">{{ __('Apply') }}</button>
  </form>
</div>
@endsection

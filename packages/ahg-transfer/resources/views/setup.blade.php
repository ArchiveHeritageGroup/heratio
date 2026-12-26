@extends('theme::layouts.1col')
@section('title', __('Transfer set-up'))
@section('content')
{{-- heratio#1855: transferring bodies, destinations and records officers. --}}
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('transfer.index') }}">{{ __('Transfer offers') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Set-up') }}</li>
  </ol></nav>
  <h1 class="h3">{{ __('Transfer set-up') }}</h1>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  <h2 class="h5 mt-4">{{ __('Transferring bodies') }}</h2>
  <p class="text-muted small">{{ __('Departments and other bodies that offer records. Records officers act for the bodies they are linked to; an API key bound to a body can submit its offers.') }}</p>
  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th>{{ __('Jurisdiction') }}</th><th>{{ __('API key') }}</th><th>{{ __('Active') }}</th><th>{{ __('Records officers') }}</th></tr></thead>
    <tbody>
    @forelse($bodies as $b)
      <tr>
        <td><code>{{ $b->code }}</code></td><td>{{ $b->name }}</td><td>{{ $b->jurisdiction ?: '-' }}</td><td>{{ $b->api_key_id ?: '-' }}</td>
        <td>{{ $b->is_active ? __('Yes') : __('No') }}</td>
        <td>
          @foreach($b->officers as $o)
            <form method="post" action="{{ route('transfer.setup.officers.remove', [$b->id, $o->user_id]) }}" class="d-inline">
              @csrf @method('DELETE')
              <span class="badge bg-light text-dark">{{ $o->username }}</span>
              <button class="btn btn-link btn-sm p-0" aria-label="{{ __('Remove :u', ['u' => $o->username]) }}">{{ __('remove') }}</button>
            </form>
          @endforeach
          <form method="post" action="{{ route('transfer.setup.officers.add', $b->id) }}" class="d-flex gap-1 mt-1">
            @csrf
            <label class="visually-hidden" for="officer-{{ $b->id }}">{{ __('Username') }}</label>
            <input id="officer-{{ $b->id }}" name="username" class="form-control form-control-sm" placeholder="{{ __('Username') }}" required>
            <button class="btn atom-btn-white btn-sm">{{ __('Add') }}</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-muted">{{ __('No transferring bodies yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
  <form method="post" action="{{ route('transfer.setup.bodies.store') }}" class="row g-2 align-items-end mb-4">
    @csrf
    <div class="col-md-2"><label class="form-label" for="b-code">{{ __('Code') }}</label><input id="b-code" name="code" class="form-control" maxlength="50" required></div>
    <div class="col-md-4"><label class="form-label" for="b-name">{{ __('Name') }}</label><input id="b-name" name="name" class="form-control" maxlength="255" required></div>
    <div class="col-md-2"><label class="form-label" for="b-jur">{{ __('Jurisdiction') }}</label><input id="b-jur" name="jurisdiction" class="form-control" maxlength="20"></div>
    <div class="col-md-2"><label class="form-label" for="b-key">{{ __('API key id') }}</label><input id="b-key" name="api_key_id" type="number" class="form-control"></div>
    <div class="col-md-1 form-check ms-2"><input type="hidden" name="is_active" value="0"><input id="b-act" name="is_active" type="checkbox" value="1" class="form-check-input" checked><label class="form-check-label" for="b-act">{{ __('Active') }}</label></div>
    <div class="col-md-1"><button class="btn atom-btn-white w-100">{{ __('Add body') }}</button></div>
  </form>

  <h2 class="h5 mt-4">{{ __('Destinations') }}</h2>
  <p class="text-muted small">{{ __('The archives that receive transfers. The packager decides the package format; jurisdiction modules add their own.') }}</p>
  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th>{{ __('Level') }}</th><th>{{ __('Jurisdiction') }}</th><th>{{ __('Packager') }}</th><th>{{ __('Active') }}</th></tr></thead>
    <tbody>
    @forelse($destinations as $d)
      <tr><td><code>{{ $d->code }}</code></td><td>{{ $d->name }}</td><td>{{ $levels[$d->level] ?? $d->level }}</td><td>{{ $d->jurisdiction ?: '-' }}</td><td>{{ $d->packager }}</td><td>{{ $d->is_active ? __('Yes') : __('No') }}</td></tr>
    @empty
      <tr><td colspan="6" class="text-muted">{{ __('No destinations yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
  <form method="post" action="{{ route('transfer.setup.destinations.store') }}" class="row g-2 align-items-end">
    @csrf
    <div class="col-md-2"><label class="form-label" for="d-code">{{ __('Code') }}</label><input id="d-code" name="code" class="form-control" maxlength="50" required></div>
    <div class="col-md-3"><label class="form-label" for="d-name">{{ __('Name') }}</label><input id="d-name" name="name" class="form-control" maxlength="255" required></div>
    <div class="col-md-2"><label class="form-label" for="d-level">{{ __('Level') }}</label><select id="d-level" name="level" class="form-select">@foreach($levels as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="form-label" for="d-jur">{{ __('Jurisdiction') }}</label><input id="d-jur" name="jurisdiction" class="form-control" maxlength="20"></div>
    <div class="col-md-2"><label class="form-label" for="d-pack">{{ __('Packager') }}</label><select id="d-pack" name="packager" class="form-select">@foreach($packagers as $p)<option value="{{ $p }}">{{ $p }}</option>@endforeach</select></div>
    <div class="col-md-1 form-check ms-2"><input type="hidden" name="is_active" value="0"><input id="d-act" name="is_active" type="checkbox" value="1" class="form-check-input" checked><label class="form-check-label" for="d-act">{{ __('Active') }}</label></div>
    <div class="col-md-1"><button class="btn atom-btn-white w-100">{{ __('Add destination') }}</button></div>
  </form>
</div>
@endsection

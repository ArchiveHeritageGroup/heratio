@extends('theme::layouts.1col')

@section('title', __('Records due for disposal'))

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">{{ __('Records due for disposal') }}</h1>
        <a href="{{ route('records.manifests.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Disposal Manifests') }}</a>
    </div>
    @foreach (['success' => 'success', 'error' => 'danger'] as $k => $c)
        @if (session($k)) <div class="alert alert-{{ $c }}">{{ session($k) }}</div> @endif
    @endforeach
    @if ($errors->any()) <div class="alert alert-danger">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div> @endif
    <ul class="nav nav-tabs mb-3">
        @foreach ($actionTypes as $code => $label)
            <li class="nav-item"><a class="nav-link @if ($code === $action) active @endif" href="{{ route('records.manifests.due', ['action' => $code]) }}">{{ __($label) }}</a></li>
        @endforeach
    </ul>
    <p>{{ __('Records whose disposal class date has passed and that are not already put forward.') }} {{ __(':shown of :total shown.', ['shown' => count($records), 'total' => $total]) }}</p>
    <form method="POST" action="{{ route('records.manifests.store') }}">
        @csrf
        <input type="hidden" name="action_type" value="{{ $action }}">
        <div class="table-responsive"><table class="table table-bordered">
            <thead><tr><th><input type="checkbox" aria-label="{{ __('Select all') }}" onclick="document.querySelectorAll('.due-pick:not(:disabled)').forEach(c => c.checked = this.checked)"></th><th>{{ __('Reference') }}</th><th>{{ __('Title') }}</th><th>{{ __('Schedule') }}</th><th>{{ __('Disposal Class') }}</th><th>{{ __('Due date') }}</th></tr></thead>
            <tbody>
                @forelse ($records as $r)
                    <tr>
                        <td><input type="checkbox" class="due-pick" name="records[]" value="{{ $r->id }}" aria-label="{{ $r->title }}" @disabled($r->held) @checked(in_array($r->id, old('records', [])))></td>
                        <td>{{ $r->identifier }}</td>
                        <td>{{ $r->title }}
                            @unless ($r->held) <a class="small ms-1" href="{{ route('records.disposal.initiate', $r->id) }}">{{ __('Initiate Disposal') }}</a> @endunless
                            @if ($r->held) <span class="badge bg-warning text-dark">{{ __('Legal hold') }}</span> @endif
                            @if ($r->last_refusal) <div class="small text-danger">{{ __('Refused on :number: :reason', ['number' => $r->last_refusal->manifest_number, 'reason' => $r->last_refusal->decision_reason]) }}</div> @endif
                        </td>
                        <td>{{ $r->schedule_ref }}</td><td>{{ $r->class_ref }} - {{ $r->class_title }}</td><td>{{ $r->due_date }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">{{ __('No records are due.') }}</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if ($records)
            <div class="row g-2 align-items-end">
                <div class="col-md-5"><label class="form-label" for="title">{{ __('Manifest title') }}</label><input class="form-control" id="title" name="title" required maxlength="255" value="{{ old('title') }}"></div>
                @if ($action !== 'destroy')
                    <div class="col-md-4"><label class="form-label" for="dest">{{ __('Transfer Destination') }}</label><input class="form-control" id="dest" name="transfer_destination" maxlength="255" value="{{ old('transfer_destination') }}"></div>
                @endif
                <div class="col-md-3"><button class="btn btn-primary">{{ __('Create manifest') }}</button></div>
            </div>
        @endif
    </form>
</div>
@endsection

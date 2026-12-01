@extends('theme::layouts.1col')

@section('title', __('Disposal Manifests'))

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">{{ __('Disposal Manifests') }}</h1>
        <a href="{{ route('records.manifests.due') }}" class="btn btn-primary btn-sm">{{ __('Records due for disposal') }}</a>
    </div>
    @foreach (['success' => 'success', 'error' => 'danger'] as $k => $c)
        @if (session($k)) <div class="alert alert-{{ $c }}">{{ session($k) }}</div> @endif
    @endforeach
    @if ($errors->any()) <div class="alert alert-danger">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div> @endif
    <form method="GET" class="row g-2 mb-3">
        <div class="col-auto"><label class="visually-hidden" for="st">{{ __('Status') }}</label>
            <select name="status" id="st" class="form-select form-select-sm">
                <option value="">{{ __('All') }}</option>
                @foreach ($statuses as $code => $label) <option value="{{ $code }}" @selected($status === $code)>{{ __($label) }}</option> @endforeach
            </select></div>
        <div class="col-auto"><button class="btn btn-secondary btn-sm">{{ __('Filter') }}</button></div>
    </form>
    <div class="table-responsive"><table class="table table-bordered">
        <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Title') }}</th><th>{{ __('Action') }}</th><th>{{ __('Records') }}</th><th>{{ __('Status') }}</th><th>{{ __('Authority') }}</th><th>{{ __('Sent') }}</th></tr></thead>
        <tbody>
            @forelse ($manifests as $m)
                <tr><td><a href="{{ route('records.manifests.show', $m->id) }}">{{ $m->manifest_number }}</a></td><td>{{ $m->title }}</td><td>{{ $actionTypes[$m->action_type] ?? $m->action_type }}</td><td>{{ $m->records }}</td><td>{{ __($statuses[$m->status] ?? $m->status) }}</td><td>{{ $m->authority_name }}</td><td>{{ $m->submitted_at ? substr($m->submitted_at, 0, 10) : '' }}</td></tr>
            @empty
                <tr><td colspan="7">{{ __('No manifests yet.') }}</td></tr>
            @endforelse
        </tbody>
    </table></div>
    {{ $manifests->links() }}
</div>
@endsection

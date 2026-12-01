@extends('theme::layouts.1col')

@section('title', $m->manifest_number)

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">{{ $m->manifest_number }}: {{ $m->title }}</h1>
        <div>
            <a href="{{ route('records.manifests.pdf', $m->id) }}" class="btn btn-outline-secondary btn-sm">PDF</a>
            <a href="{{ route('records.manifests.csv', $m->id) }}" class="btn btn-outline-secondary btn-sm">CSV</a>
            <a href="{{ route('records.manifests.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Disposal Manifests') }}</a>
        </div>
    </div>
    @foreach (['success' => 'success', 'error' => 'danger'] as $k => $c)
        @if (session($k)) <div class="alert alert-{{ $c }}">{{ session($k) }}</div> @endif
    @endforeach
    @if ($errors->any()) <div class="alert alert-danger">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div> @endif
    @unless ($intact) <div class="alert alert-danger">{{ __('This list no longer matches the checksum taken when it was sent.') }}</div> @endunless

    <div class="card mb-3"><div class="card-body">
        <p class="mb-1"><strong>{{ __('Status') }}:</strong> {{ __($statuses[$m->status] ?? $m->status) }}</p>
        <p class="mb-1"><strong>{{ __('Action') }}:</strong> {{ $actionTypes[$m->action_type] ?? $m->action_type }}</p>
        @if ($m->authority_name) <p class="mb-1"><strong>{{ __('Authority') }}:</strong> {{ $m->authority_name }}, {{ __('sent') }} {{ substr((string) $m->submitted_at, 0, 10) }}</p> @endif
        @if ($m->authority_number) <p class="mb-1"><strong>{{ __('Disposal authority number:') }}</strong> {{ $m->authority_number }} @if ($m->decision_date) ({{ $m->decision_date }}) @endif</p> @endif
        @if ($m->content_hash) <p class="mb-1 small text-muted">SHA-256: {{ $m->content_hash }}</p> @endif
        @foreach ($letters as $n => $l) <p class="mb-1"><a href="{{ route('records.manifests.letter', [$m->id, $n]) }}">{{ $l['name'] }}</a> <span class="text-muted small">{{ $l['at'] }}</span></p> @endforeach
    </div></div>

    @php $deciding = in_array($m->status, ['submitted', 'decided']) && $undecided > 0; @endphp
    @if ($deciding)
        <form method="POST" action="{{ route('records.manifests.decide', $m->id) }}" enctype="multipart/form-data" id="decide">@csrf</form>
        <div class="card mb-3"><div class="card-header"><strong>{{ __('Record the authority\'s decision') }}</strong></div><div class="card-body row g-2">
            <div class="col-md-4"><label class="form-label" for="an">{{ __('Disposal authority number') }}</label><input form="decide" class="form-control" id="an" name="authority_number" maxlength="100" value="{{ old('authority_number', $m->authority_number) }}"></div>
            <div class="col-md-3"><label class="form-label" for="dd">{{ __('Date of the letter') }}</label><input form="decide" type="date" class="form-control" id="dd" name="decision_date" max="{{ date('Y-m-d') }}" value="{{ old('decision_date', $m->decision_date) }}"></div>
            <div class="col-md-5"><label class="form-label" for="lt">{{ __('Letter (PDF, image or Word, up to 20 MB)') }}</label><input form="decide" type="file" class="form-control" id="lt" name="letter"></div>
            <div class="col-12"><button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.querySelectorAll('.dm-decision').forEach(s => s.value = 'approved')">{{ __('Mark all approved') }}</button></div>
        </div></div>
    @endif

    <div class="table-responsive"><table class="table table-bordered">
        <thead><tr><th>#</th><th>{{ __('Reference') }}</th><th>{{ __('Title') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Schedule') }}</th><th>{{ __('Disposal Class') }}</th><th>{{ __('Due date') }}</th><th>{{ __('Files') }}</th><th>{{ __('Decision') }}</th></tr></thead>
        <tbody>
        @foreach ($items as $k => $i)
            <tr>
                <td>{{ $k + 1 }}</td><td>{{ $i->reference }}</td><td>{{ $i->title }}</td><td>{{ $i->record_dates }}</td><td>{{ $i->schedule_ref }}</td><td>{{ $i->class_ref }}</td><td>{{ $i->due_date }}</td><td>{{ $i->file_count }}</td>
                <td>
                    @if ($deciding && in_array($i->decision, ['pending', 'held']))
                        <select form="decide" class="form-select form-select-sm dm-decision" name="items[{{ $i->id }}][decision]" aria-label="{{ __('Decision') }} {{ $k + 1 }}">
                            @foreach ($decisions as $code => $label) <option value="{{ $code }}" @selected(old("items.$i->id.decision", $i->decision) === $code)>{{ __($label) }}</option> @endforeach
                        </select>
                        <input form="decide" class="form-control form-control-sm mt-1" name="items[{{ $i->id }}][reason]" maxlength="2000" placeholder="{{ __('Reason (required when refused)') }}" aria-label="{{ __('Reason') }} {{ $k + 1 }}" value="{{ old("items.$i->id.reason", $i->decision_reason) }}">
                        <input form="decide" class="form-control form-control-sm mt-1" name="items[{{ $i->id }}][authority_number]" maxlength="100" placeholder="{{ __('Authority number, if different') }}" aria-label="{{ __('Authority number, if different') }} {{ $k + 1 }}" value="{{ old("items.$i->id.authority_number") }}">
                    @else
                        {{ __($decisions[$i->decision] ?? $i->decision) }}
                        @if ($i->authority_number) <div class="small">{{ $i->authority_number }}</div> @endif
                        @if ($i->decision_reason) <div class="small text-muted">{{ $i->decision_reason }}</div> @endif
                        @if ($i->disposal_action_id) <div class="small"><a href="{{ route('records.disposal.show', $i->disposal_action_id) }}">{{ __('Action #:id', ['id' => $i->disposal_action_id]) }}</a>: {{ ucfirst((string) $i->action_status) }} {{ $i->certificate_number }}</div> @endif
                        @if ($m->status === 'draft')
                            <form method="POST" action="{{ route('records.manifests.remove', [$m->id, $i->id]) }}">@csrf <button class="btn btn-link btn-sm p-0">{{ __('Remove') }}</button></form>
                        @endif
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>

    @if ($deciding) <button form="decide" class="btn btn-primary mb-3">{{ __('Record decision') }}</button> @endif

    @if ($m->status === 'draft')
        <form method="POST" action="{{ route('records.manifests.submit', $m->id) }}" class="row g-2 align-items-end mb-3">@csrf
            <div class="col-md-5"><label class="form-label" for="au">{{ __('Approving authority') }}</label><input class="form-control" id="au" name="authority_name" required maxlength="255" value="{{ old('authority_name', $lastAuthority) }}"></div>
            <div class="col-md-4"><button class="btn btn-primary">{{ __('Mark as sent') }}</button></div>
        </form>
    @endif
    @if ($toClear)
        <form method="POST" action="{{ route('records.manifests.clear', $m->id) }}" class="mb-3">@csrf <button class="btn btn-success">{{ __('Clear legal for :n approved record(s)', ['n' => $toClear]) }}</button></form>
    @endif
    @if ($toExecute)
        <form method="POST" action="{{ route('records.manifests.execute', $m->id) }}" class="mb-3" onsubmit="return confirm(@js(__('This cannot be undone. Continue?')))">@csrf <button class="btn btn-danger">{{ __('Execute :n cleared record(s)', ['n' => $toExecute]) }}</button></form>
    @endif
    @if (in_array($m->status, ['draft', 'submitted']))
        <form method="POST" action="{{ route('records.manifests.cancel', $m->id) }}" class="row g-2 align-items-end">@csrf
            <div class="col-md-5"><label class="form-label" for="cr">{{ __('Reason for Cancellation') }}</label><input class="form-control" id="cr" name="reason" required maxlength="2000"></div>
            <div class="col-md-4"><button class="btn btn-outline-danger">{{ __('Cancel manifest') }}</button></div>
        </form>
    @endif
</div>
@endsection

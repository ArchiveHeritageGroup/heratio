{{-- Carry the procedure out here instead of opening the record edit form (heratio#1817). --}}
@php
    $canAct = \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', (int) $resource->id);
    // An account limited to its own repository cannot open the storage, accession and rights screens.
    $scoped = \AhgCore\Services\AclService::isRepositoryScoped((int) auth()->id());
    $svc = app(\AhgSpectrum\Services\ProcedureActionService::class);
    $S = \AhgSpectrum\Services\ProcedureActionService::class;
    $oid = (int) $resource->id;
    $today = now()->toDateString();
    $me = auth()->user()->username ?? '';
@endphp

@if ($canAct && $S::handles($procedureType))
<div class="card mb-4" id="procedure-action">
    <div class="card-header"><h5 class="mb-0"><i class="fas fa-play-circle me-2"></i>{{ __('Carry out this procedure') }}</h5></div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger py-2">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
        @endif

        @if ($procedureType === 'location_movement')
            @php
                $containers = $svc->containers($oid);
                $choices = $svc->containerChoices();
                $movements = $svc->movements($oid);
                $reasons = $S::movementReasons();
            @endphp
            <p><strong>{{ __('Current location') }}:</strong> {{ $svc->whereabouts($oid) ?? __('Not recorded') }}
                @foreach ($containers as $c)
                    @if ($c->slug && ! $scoped && Route::has('physicalobject.move'))
                        <a class="ms-2 small" href="{{ route('physicalobject.move', $c->slug) }}">{{ __('Move the whole container: :name', ['name' => $c->name ?: '#'.$c->id]) }}</a>
                    @endif
                @endforeach
            </p>
            @if (! $choices)
                <div class="alert alert-warning mb-0">{{ __('There are no storage containers yet. Add one before recording a move.') }}
                    @unless ($scoped)<a href="{{ route('physicalobject.create') }}">{{ __('Add physical storage') }}</a>@endunless</div>
            @else
            <form method="post" action="{{ route('ahgspectrum.action.move', $resource->slug) }}" class="row g-3">
                @csrf
                @if (count($containers) > 1)
                <div class="col-md-6">
                    <label class="form-label" for="from_container_id">{{ __('Move from') }} *</label>
                    <select name="from_container_id" id="from_container_id" class="form-select" required>
                        <option value="">{{ __('Choose a location') }}</option>
                        @foreach ($containers as $c)<option value="{{ $c->id }}" @selected((string) old('from_container_id') === (string) $c->id)>{{ $c->name ?: '#'.$c->id }}</option>@endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-6">
                    <label class="form-label" for="to_container_id">{{ __('Move to') }} *</label>
                    <select name="to_container_id" id="to_container_id" class="form-select" required>
                        <option value="">{{ __('Choose a location') }}</option>
                        @foreach ($choices as $id => $text)<option value="{{ $id }}" @selected((string) old('to_container_id') === (string) $id)>{{ $text }}</option>@endforeach
                    </select>
                </div>
                @foreach (['shelf' => __('Shelf'), 'row' => __('Row'), 'position' => __('Position')] as $f => $text)
                <div class="col-md-2">
                    <label class="form-label" for="move_{{ $f }}">{{ $text }}</label>
                    <input type="text" name="{{ $f }}" id="move_{{ $f }}" class="form-control" maxlength="50" value="{{ old($f) }}">
                </div>
                @endforeach
                <div class="col-md-3">
                    <label class="form-label" for="movement_date">{{ __('Date') }} *</label>
                    <input type="date" name="movement_date" id="movement_date" class="form-control" value="{{ old('movement_date', $today) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="movement_reason">{{ __('Reason') }} *</label>
                    <select name="movement_reason" id="movement_reason" class="form-select" required>
                        <option value="">{{ __('- Select -') }}</option>
                        @foreach ($reasons as $code => $text)<option value="{{ $code }}" @selected(old('movement_reason') === (string) $code)>{{ __($text) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="handler_name">{{ __('Moved by') }} *</label>
                    <input type="text" name="handler_name" id="handler_name" class="form-control" maxlength="255" value="{{ old('handler_name', $me) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="removal_authorization">{{ __('Authorised by') }}</label>
                    <input type="text" name="removal_authorization" id="removal_authorization" class="form-control" maxlength="255" value="{{ old('removal_authorization') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="planned_return_date">{{ __('Planned return date') }}</label>
                    <input type="date" name="planned_return_date" id="planned_return_date" class="form-control" value="{{ old('planned_return_date') }}">
                </div>
                <div class="col-md-9">
                    <label class="form-label" for="movement_note">{{ __('Note') }}</label>
                    <input type="text" name="movement_note" id="movement_note" class="form-control" maxlength="5000" value="{{ old('movement_note') }}">
                </div>
                @include('spectrum::_procedure-action-submit', ['label' => __('Record move'), 'icon' => 'fa-dolly'])
            </form>
            @endif
            @if ($movements)
            <h6 class="mt-4">{{ __('Movement history') }}</h6>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Date') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Moved by') }}</th></tr></thead>
                <tbody>@foreach ($movements as $m)<tr><td>{{ $m->movement_reference }}</td><td>{{ substr((string) $m->movement_date, 0, 10) }}</td><td>{{ $m->from_name ?? '-' }}</td><td>{{ $m->to_name ?? '-' }}</td><td>{{ __($reasons[$m->movement_reason] ?? ($S::exitReasons()[$m->movement_reason] ?? $m->movement_reason)) }}</td><td>{{ $m->handler_name ?? '-' }}</td></tr>@endforeach</tbody>
            </table></div>
            @endif

        @elseif ($procedureType === 'object_entry')
            @php $entries = $svc->entries($oid); $methods = $S::entryMethods(); @endphp
            <form method="post" action="{{ route('ahgspectrum.action.entry', $resource->slug) }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="entry_date">{{ __('Entry Date') }} *</label>
                    <input type="date" name="entry_date" id="entry_date" class="form-control" value="{{ old('entry_date', $today) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="entry_method">{{ __('Entry method') }} *</label>
                    <select name="entry_method" id="entry_method" class="form-select" required>
                        <option value="">{{ __('- Select -') }}</option>
                        @foreach ($methods as $code => $text)<option value="{{ $code }}" @selected(old('entry_method') === (string) $code)>{{ __($text) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="depositor_name">{{ __('Depositor') }} *</label>
                    <input type="text" name="depositor_name" id="depositor_name" class="form-control" maxlength="255" value="{{ old('depositor_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="depositor_contact">{{ __('Depositor contact details') }}</label>
                    <input type="text" name="depositor_contact" id="depositor_contact" class="form-control" maxlength="2000" value="{{ old('depositor_contact') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="depositor_address">{{ __('Depositor address') }}</label>
                    <input type="text" name="depositor_address" id="depositor_address" class="form-control" maxlength="2000" value="{{ old('depositor_address') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="current_owner">{{ __('Owner, if not the depositor') }}</label>
                    <input type="text" name="current_owner" id="current_owner" class="form-control" maxlength="255" value="{{ old('current_owner') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="return_date">{{ __('Return by') }}</label>
                    <input type="date" name="return_date" id="return_date" class="form-control" value="{{ old('return_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="received_by">{{ __('Received by') }} *</label>
                    <input type="text" name="received_by" id="received_by" class="form-control" maxlength="255" value="{{ old('received_by', $me) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="entry_reason">{{ __('Reason for entry') }} *</label>
                    <textarea name="entry_reason" id="entry_reason" class="form-control" rows="2" required>{{ old('entry_reason') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="entry_note">{{ __('Terms and notes for the receipt') }}</label>
                    <textarea name="entry_note" id="entry_note" class="form-control" rows="2">{{ old('entry_note') }}</textarea>
                </div>
                @include('spectrum::_procedure-action-submit', ['label' => __('Record entry'), 'icon' => 'fa-sign-in-alt'])
            </form>
            @if ($entries)
            <h6 class="mt-4">{{ __('Entry records') }}</h6>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>{{ __('Entry Number') }}</th><th>{{ __('Entry Date') }}</th><th>{{ __('Depositor') }}</th><th>{{ __('Reason') }}</th><th></th></tr></thead>
                <tbody>@foreach ($entries as $e)<tr><td>{{ $e->entry_number }}</td><td>{{ $e->entry_date }}</td><td>{{ $e->depositor_name ?? '-' }}</td><td>{{ $e->entry_reason ?? '-' }}</td><td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('ahgspectrum.action.receipt', [$resource->slug, $e->id]) }}" target="_blank" rel="noopener"><i class="fas fa-print me-1"></i>{{ __('Receipt') }}</a></td></tr>@endforeach</tbody>
            </table></div>
            @endif

        @elseif ($procedureType === 'object_exit')
            @php $exits = $svc->exits($oid); $open = $svc->openExit($oid); $reasons = $S::exitReasons(); @endphp
            @if ($open)
            <p>{{ __('Exit :number to :destination is recorded. When the object leaves, dispatch it: its storage link ends and its location becomes the destination.', ['number' => $open->exit_number, 'destination' => $open->exit_destination]) }}</p>
            <form method="post" action="{{ route('ahgspectrum.action.dispatch', $resource->slug) }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="exit_date">{{ __('Date dispatched') }} *</label>
                    <input type="date" name="exit_date" id="exit_date" class="form-control" value="{{ old('exit_date', $today) }}" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="courier_name">{{ __('Courier or person taking the object') }} *</label>
                    <input type="text" name="courier_name" id="courier_name" class="form-control" maxlength="255" value="{{ old('courier_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="packing_note">{{ __('Packing note') }}</label>
                    <textarea name="packing_note" id="packing_note" class="form-control" rows="2">{{ old('packing_note') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="dispatch_note">{{ __('Dispatch note') }}</label>
                    <textarea name="dispatch_note" id="dispatch_note" class="form-control" rows="2">{{ old('dispatch_note') }}</textarea>
                </div>
                @include('spectrum::_procedure-action-submit', ['label' => __('Dispatch object'), 'icon' => 'fa-truck'])
            </form>
            @else
            <form method="post" action="{{ route('ahgspectrum.action.exit', $resource->slug) }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="exit_date">{{ __('Exit date') }} *</label>
                    <input type="date" name="exit_date" id="exit_date" class="form-control" value="{{ old('exit_date', $today) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="exit_reason">{{ __('Reason') }} *</label>
                    <select name="exit_reason" id="exit_reason" class="form-select" required>
                        <option value="">{{ __('- Select -') }}</option>
                        @foreach ($reasons as $code => $text)<option value="{{ $code }}" @selected(old('exit_reason') === (string) $code)>{{ __($text) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="exit_destination">{{ __('Destination') }} *</label>
                    <input type="text" name="exit_destination" id="exit_destination" class="form-control" maxlength="200" value="{{ old('exit_destination') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="recipient_name">{{ __('Recipient') }} *</label>
                    <input type="text" name="recipient_name" id="recipient_name" class="form-control" maxlength="255" value="{{ old('recipient_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="recipient_contact">{{ __('Recipient contact details') }}</label>
                    <input type="text" name="recipient_contact" id="recipient_contact" class="form-control" maxlength="2000" value="{{ old('recipient_contact') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="recipient_address">{{ __('Recipient address') }}</label>
                    <input type="text" name="recipient_address" id="recipient_address" class="form-control" maxlength="2000" value="{{ old('recipient_address') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="authorization_name">{{ __('Authorised by') }} *</label>
                    <input type="text" name="authorization_name" id="authorization_name" class="form-control" maxlength="255" value="{{ old('authorization_name') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="authorization_date">{{ __('Date authorised') }}</label>
                    <input type="date" name="authorization_date" id="authorization_date" class="form-control" value="{{ old('authorization_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="expected_return_date">{{ __('Expected return date') }}</label>
                    <input type="date" name="expected_return_date" id="expected_return_date" class="form-control" value="{{ old('expected_return_date') }}">
                </div>
                <div class="col-md-9">
                    <label class="form-label" for="exit_note">{{ __('Note') }}</label>
                    <input type="text" name="exit_note" id="exit_note" class="form-control" maxlength="5000" value="{{ old('exit_note') }}">
                </div>
                @include('spectrum::_procedure-action-submit', ['label' => __('Record exit'), 'icon' => 'fa-sign-out-alt'])
            </form>
            @endif
            @if ($exits)
            <h6 class="mt-4">{{ __('Exit records') }}</h6>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>{{ __('Exit number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Destination') }}</th><th>{{ __('Expected return date') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>@foreach ($exits as $x)<tr><td>{{ $x->exit_number }}</td><td>{{ $x->exit_date }}</td><td>{{ __($reasons[$x->exit_reason] ?? (string) $x->exit_reason) }}</td><td>{{ $x->exit_destination ?? '-' }}</td><td>{{ $x->expected_return_date ?? '-' }}</td><td>{{ $x->workflow_state === 'dispatched' ? __('Dispatched') : __('Recorded') }}</td></tr>@endforeach</tbody>
            </table></div>
            @endif

        @elseif ($procedureType === 'inventory_control')
            @php $checks = $svc->inventoryChecks($oid); $results = $S::inventoryResults(); $expected = $svc->whereabouts($oid); @endphp
            @if ($checks && $checks[0]->status_to !== $S::FOUND)
            <div class="alert alert-{{ $checks[0]->status_to === $S::NOT_FOUND ? 'danger' : 'warning' }}">
                <i class="fas fa-exclamation-triangle me-1"></i>
                @if ($checks[0]->status_to === $S::NOT_FOUND)
                    {{ __('This object was not found at its last inventory check.') }}
                @else
                    {{ __('This object was last found somewhere else: :place.', ['place' => $checks[0]->location]) }}
                    <a href="{{ route('ahgspectrum.workflow', ['slug' => $resource->slug, 'procedure_type' => 'location_movement']) }}#procedure-action">{{ __('Record a move to correct its location') }}</a>
                @endif
            </div>
            @endif
            <p><strong>{{ __('Expected location') }}:</strong> {{ $expected ?? __('Not recorded') }}</p>
            <form method="post" action="{{ route('ahgspectrum.action.check', $resource->slug) }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="check_date">{{ __('Date checked') }} *</label>
                    <input type="date" name="check_date" id="check_date" class="form-control" value="{{ old('check_date', $today) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="result">{{ __('Result') }} *</label>
                    <select name="result" id="result" class="form-select" required>
                        <option value="">{{ __('- Select -') }}</option>
                        @foreach ($results as $code => $text)<option value="{{ $code }}" @selected(old('result') === (string) $code)>{{ __($text) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="found_location">{{ __('Where it was found, if somewhere else') }}</label>
                    <input type="text" name="found_location" id="found_location" class="form-control" maxlength="255" value="{{ old('found_location') }}">
                </div>
                <div class="col-12">
                    <label class="form-label" for="check_note">{{ __('Note') }}</label>
                    <input type="text" name="note" id="check_note" class="form-control" maxlength="5000" value="{{ old('note') }}">
                </div>
                @include('spectrum::_procedure-action-submit', ['label' => __('Record check'), 'icon' => 'fa-clipboard-check'])
            </form>
            @if ($checks)
            <h6 class="mt-4">{{ __('Inventory checks') }}</h6>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Result') }}</th><th>{{ __('Expected location') }}</th><th>{{ __('Found at') }}</th><th>{{ __('Checked by') }}</th><th>{{ __('Note') }}</th></tr></thead>
                <tbody>@foreach ($checks as $c)<tr><td>{{ $c->completed_date }}</td><td>{{ __($results[$c->status_to] ?? $c->status_to) }}</td><td>{{ $c->expected_location ?? '-' }}</td><td>{{ $c->location ?? '-' }}</td><td>{{ $c->username ?? '-' }}</td><td>{{ $c->notes ?? '-' }}</td></tr>@endforeach</tbody>
            </table></div>
            @endif
        @elseif ($procedureType === 'insurance')
            @php
                $I = \AhgSpectrum\Services\SpectrumInsuranceService::class;
                $covers = $I::listForObject($oid);
                $kinds = $I::coverKinds();
                $types = $I::policyTypes();
                $currencies = $I::currencies();
                $defaultCurrency = $I::defaultCurrency();
                $loans = $I::loansOutForObject($oid);
                $valuation = $I::currentValuation($oid);
                $editing = (string) old('_form');
            @endphp
            <p class="mb-2"><strong>{{ __('Current valuation') }}:</strong>
                @if ($valuation)
                    {{ $valuation->currency }} {{ number_format((float) $valuation->amount, 2) }}
                    <span class="text-muted small">({{ $valuation->date ?? __('no date') }}{{ $valuation->source === 'gallery' ? ', '.__('gallery valuation') : '' }})</span>
                @else
                    {{ __('None recorded.') }}
                    <a class="small" href="{{ route('ahgspectrum.workflow', ['slug' => $resource->slug, 'procedure_type' => 'valuation']) }}">{{ __('Record a valuation') }}</a>
                @endif
            </p>
            @if ($valuation && $covers->firstWhere('is_current', true) && ! $covers->first(fn ($c) => $c->is_current && (float) $c->coverage_amount >= (float) $valuation->amount))
                <div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('No cover in force reaches the current valuation.') }}</div>
            @endif
            @include('spectrum::_insurance-form', ['cover' => null, 'key' => 'new'])
            @if ($covers->isNotEmpty())
            <h6 class="mt-4">{{ __('Insurance and indemnity') }}</h6>
            <div class="table-responsive"><table class="table table-sm mb-0" id="insurance-covers">
                <thead><tr><th>{{ __('Kind') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Insurer or indemnifier') }}</th><th>{{ __('Insured value') }}</th><th>{{ __('Cover period') }}</th><th>{{ __('Renewal') }}</th><th>{{ __('Loan') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($covers as $c)
                    <tr>
                        <td>{{ __($kinds[$c->cover_kind] ?? $c->cover_kind) }}</td>
                        <td>{{ $c->policy_number }}</td>
                        <td>{{ $c->insurer }}</td>
                        <td>{{ $c->coverage_amount !== null ? $c->currency.' '.number_format((float) $c->coverage_amount, 2) : '-' }}</td>
                        <td>{{ $c->start_date }} - {{ $c->end_date }}</td>
                        <td>{{ $c->renewal_date ?? '-' }}@if ($c->renewal_due) <span class="badge bg-warning text-dark">{{ __('due') }}</span>@endif</td>
                        <td>{{ $c->loan_number ?? ($c->loan_id ? '#'.$c->loan_id : '-') }}</td>
                        <td>@if (! $c->is_active)<span class="badge bg-secondary">{{ __('No longer in force') }}</span>@elseif ($c->is_current)<span class="badge bg-success">{{ __('In force') }}</span>@else<span class="badge bg-light text-dark">{{ __('Not in force on this date') }}</span>@endif</td>
                        <td class="text-nowrap">
                            <a class="small me-2" data-bs-toggle="collapse" href="#cover-{{ $c->id }}" role="button" aria-expanded="{{ $editing === 'cover-'.$c->id ? 'true' : 'false' }}" aria-controls="cover-{{ $c->id }}">{{ __('Edit') }}</a>
                            @if ($c->is_active)
                            <form method="post" action="{{ route('ahgspectrum.action.insurance.expire', [$resource->slug, $c->id]) }}" class="d-inline" onsubmit="return confirm(@js(__('Mark this cover as no longer in force?')))">@csrf<button type="submit" class="btn btn-outline-danger btn-sm py-0">{{ __('End cover') }}</button></form>
                            @endif
                        </td>
                    </tr>
                    <tr class="collapse {{ $editing === 'cover-'.$c->id ? 'show' : '' }}" id="cover-{{ $c->id }}"><td colspan="9" class="bg-light">
                        @include('spectrum::_insurance-form', ['cover' => $c, 'key' => 'cover-'.$c->id])
                    </td></tr>
                @endforeach
                </tbody>
            </table></div>
            @endif
        @elseif ($procedureType === 'conservation')
            @php
                $T = \AhgSpectrum\Services\ConservationTreatmentService::class;
                $treatments = $T::listForObject($oid);
                $statuses = $T::statuses();
                $types = $T::types();
                $checks = $T::conditionChecks($oid);
                $currencies = \AhgSpectrum\Services\SpectrumInsuranceService::currencies();
                $defaultCurrency = \AhgSpectrum\Services\SpectrumInsuranceService::defaultCurrency();
                $fromCheck = (int) request('from_check');
                $prefill = $fromCheck ? $T::prefillFromCheck($oid, $fromCheck) : [];
                $waiting = $checks->filter(fn ($c) => $c->recommendation !== '' && ! $c->has_treatment);
                $editing = (string) old('_form');
                $statusClass = [$T::PROPOSED => 'bg-warning text-dark', $T::IN_PROGRESS => 'bg-info text-dark', $T::COMPLETED => 'bg-success'];
            @endphp
            @if ($waiting->isNotEmpty() && ! $prefill)
            <div class="alert alert-info py-2">
                <strong>{{ __('Condition checks recommending treatment') }}</strong>
                <ul class="mb-0 mt-1">
                @foreach ($waiting as $c)
                    <li>{{ $c->label }}: {{ \Illuminate\Support\Str::limit($c->recommendation, 140) }}@if ($c->treatment_priority) <span class="badge bg-light text-dark border">{{ $c->treatment_priority }}</span>@endif
                        <a class="ms-1" href="{{ route('ahgspectrum.workflow', ['slug' => $resource->slug, 'procedure_type' => 'conservation', 'from_check' => $c->id]) }}#procedure-action">{{ __('Start a treatment from this check') }}</a></li>
                @endforeach
                </ul>
            </div>
            @endif
            @if ($prefill)
                <div class="alert alert-secondary py-2">{{ __('This treatment starts from the condition check and its recommendation. Check the proposal before saving.') }}</div>
            @endif
            @include('spectrum::_treatment-form', ['treatment' => null, 'key' => 'new'])
            @if ($treatments->isNotEmpty())
            <h6 class="mt-4">{{ __('Conservation treatments') }}</h6>
            <div class="table-responsive"><table class="table table-sm mb-0" id="conservation-treatments">
                <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Status') }}</th><th>{{ __('Type') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Conservator') }}</th><th>{{ __('Condition check') }}</th><th>{{ __('Treatment') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($treatments as $t)
                    <tr>
                        <td class="text-nowrap">{{ $t->conservation_reference }}</td>
                        <td><span class="badge {{ $statusClass[$t->workflow_state] ?? 'bg-secondary' }}">{{ __($statuses[$t->workflow_state] ?? $t->workflow_state) }}</span></td>
                        <td>{{ __($types[$t->treatment_type] ?? ($t->treatment_type ?? '-')) }}</td>
                        <td class="text-nowrap">{{ $t->treatment_date }}@if ($t->treatment_end_date) - {{ $t->treatment_end_date }}@endif</td>
                        <td>{{ $t->conservator_name }}@if ($t->conservator_organization)<div class="small text-muted">{{ $t->conservator_organization }}</div>@endif</td>
                        <td>{{ $t->check_reference ?? ($t->condition_check_id ? '#'.$t->condition_check_id : '-') }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($t->treatment_performed ?: $t->treatment_proposal, 120) }}</td>
                        <td><a class="small" data-bs-toggle="collapse" href="#treatment-{{ $t->id }}" role="button" aria-expanded="{{ $editing === 'treatment-'.$t->id ? 'true' : 'false' }}" aria-controls="treatment-{{ $t->id }}">{{ $t->workflow_state === $T::COMPLETED ? __('Edit') : __('Update') }}</a></td>
                    </tr>
                    <tr class="collapse {{ $editing === 'treatment-'.$t->id ? 'show' : '' }}" id="treatment-{{ $t->id }}"><td colspan="8" class="bg-light">
                        @include('spectrum::_treatment-form', ['treatment' => $t, 'key' => 'treatment-'.$t->id, 'prefill' => []])
                    </td></tr>
                @endforeach
                </tbody>
            </table></div>
            @endif
        @elseif ($procedureType === 'emergency_planning')
            @include('spectrum::_panel-emergency')
        @elseif ($procedureType === 'loss_damage')
            @include('spectrum::_panel-loss-damage')
        @elseif ($procedureType === 'documentation_planning')
            @include('spectrum::_panel-backlog')
        @elseif ($procedureType === 'collections_review')
            @include('spectrum::_panel-review')
        @endif
    </div>
</div>
@elseif ($canAct && ! $scoped)
@php
    // The other procedures hand over to the screen that holds their record.
    $handover = [];
    if (in_array($procedureType, ['acquisition', 'deaccession'], true)) {
        $accessions = \Illuminate\Support\Facades\DB::table('relation')
            ->join('accession', 'accession.id', '=', 'relation.object_id')->leftJoin('slug', 'slug.object_id', '=', 'accession.id')
            ->where('relation.subject_id', $oid)->where('relation.type_id', \AhgCore\Constants\TermId::RELATION_ACCESSION)
            ->get(['accession.id', 'accession.identifier', 'slug.slug']);
        foreach ($accessions as $a) {
            $handover[] = $procedureType === 'acquisition'
                ? [url('/accession/'.$a->slug), __('Open accession :number', ['number' => $a->identifier])]
                : [route('accession.deaccession-create', $a->id), __('Record deaccession for accession :number', ['number' => $a->identifier])];
        }
        if ($procedureType === 'acquisition') {
            $handover[] = [route('accession.create'), __('Add accession')];
        }
    } elseif ($procedureType === 'rights_management') {
        $handover[] = [route('io.rights.manage', $resource->slug), __('Manage rights')];
        $handover[] = [route('io.rights.extended', $resource->slug), __('Extended rights')];
        $handover[] = [route('io.rights.embargo', $resource->slug), __('Embargo')];
    } elseif ($procedureType === 'reproduction') {
        $handover[] = [route('publish-request.form', $resource->slug), __('Request a reproduction')];
        $handover[] = [route('request-publish.browse'), __('Reproduction requests')];
    }
@endphp
@if ($handover || $procedureType === 'deaccession')
<div class="card mb-4" id="procedure-action">
    <div class="card-header"><h5 class="mb-0"><i class="fas fa-play-circle me-2"></i>{{ __('Carry out this procedure') }}</h5></div>
    <div class="card-body d-flex flex-wrap gap-2">
        @forelse ($handover as [$href, $text])
            <a href="{{ $href }}" class="btn btn-outline-primary">{{ $text }}</a>
        @empty
            <span class="text-muted">{{ __('This object is not linked to an accession, so there is nothing to deaccession yet. Link it from the accession record first.') }}</span>
        @endforelse
    </div>
</div>
@endif
@endif

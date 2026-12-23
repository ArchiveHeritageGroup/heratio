{{-- Emergency planning (heratio#1824): salvage priority of the object and its containers, the plan and its contacts. --}}
@php
    $E = \AhgSpectrum\Services\EmergencyPlanService::class;
    $priorities = $E::priorities();
    $own = $E::forObject($oid);
    $boxes = $E::containersOf($oid);
    $plan = $E::plan();
    $contacts = $E::contacts();
    $institution = ! \AhgCore\Services\AclService::isRepositoryScoped((int) auth()->id());
@endphp
<form method="post" action="{{ route('ahgspectrum.action.salvage', $resource->slug) }}" class="row g-3">
    @csrf
    <div class="col-md-4">
        <label class="form-label" for="salvage_priority">{{ __('Salvage priority of this object') }}</label>
        <select name="priority" id="salvage_priority" class="form-select">
            <option value="">{{ __('No priority') }}</option>
            @foreach ($priorities as $code => $text)<option value="{{ $code }}" @selected((string) old('priority', $own->priority ?? '') === (string) $code)>{{ __($text) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-8">
        <label class="form-label" for="salvage_note">{{ __('Handling note for the salvage team') }}</label>
        <input type="text" name="handling_note" id="salvage_note" class="form-control" maxlength="5000" value="{{ old('handling_note', $own->handling_note ?? '') }}" placeholder="{{ __('e.g. two people, carry flat, fragile frame') }}">
    </div>
    @foreach ($boxes as $box)
        <div class="col-md-4">
            <label class="form-label" for="box_{{ $box->id }}_priority">{{ __('Priority of location :name', ['name' => $box->name ?: '#'.$box->id]) }}</label>
            <select name="containers[{{ $box->id }}][priority]" id="box_{{ $box->id }}_priority" class="form-select">
                <option value="">{{ __('No priority') }}</option>
                @foreach ($priorities as $code => $text)<option value="{{ $code }}" @selected((string) old('containers.'.$box->id.'.priority', $box->salvage->priority ?? '') === (string) $code)>{{ __($text) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="box_{{ $box->id }}_note">{{ __('Note for this location') }}</label>
            <input type="text" name="containers[{{ $box->id }}][handling_note]" id="box_{{ $box->id }}_note" class="form-control" maxlength="5000" value="{{ old('containers.'.$box->id.'.handling_note', $box->salvage->handling_note ?? '') }}">
        </div>
    @endforeach
    @if (! $boxes)
        <div class="col-12 form-text mt-0">{{ __('This object is not in a storage location, so only its own priority can be set.') }}</div>
    @endif
    <div class="col-12 form-text mt-0">{{ __('A location priority covers every object in it; an object\'s own priority comes first.') }}</div>
    @include('spectrum::_procedure-action-submit', ['label' => __('Save priorities'), 'icon' => 'fa-fire-extinguisher'])
</form>

@if ($institution)

<div class="d-flex justify-content-between align-items-center mb-2 mt-4 pt-3 border-top">
    <h6 class="mb-0">{{ __('Emergency plan') }}</h6>
    <a href="{{ route('ahgspectrum.salvage-list') }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener"><i class="fas fa-print me-1"></i>{{ __('Printable salvage list') }}</a>
</div>
<p class="small text-muted">{{ __('The plan and its contacts are the same for the whole institution.') }}</p>
<form method="post" action="{{ route('ahgspectrum.action.emergency-plan', $resource->slug) }}" class="row g-3">
    @csrf
    <div class="col-md-4">
        <label class="form-label" for="plan_title">{{ __('Plan title') }}</label>
        <input type="text" name="plan_title" id="plan_title" class="form-control" maxlength="255" value="{{ old('plan_title', $plan->plan_title ?? '') }}">
    </div>
    <div class="col-md-5">
        <label class="form-label" for="plan_url">{{ __('Link to the plan document') }}</label>
        <input type="url" name="plan_url" id="plan_url" class="form-control" maxlength="1000" value="{{ old('plan_url', $plan->plan_url ?? '') }}" placeholder="https://">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="next_review_date">{{ __('Next review') }}</label>
        <input type="date" name="next_review_date" id="next_review_date" class="form-control" value="{{ old('next_review_date', $plan->next_review_date ?? '') }}">
    </div>
    <div class="col-12">
        <label class="form-label" for="plan_note">{{ __('Note') }}</label>
        <input type="text" name="plan_note" id="plan_note" class="form-control" maxlength="5000" value="{{ old('plan_note', $plan->plan_note ?? '') }}">
    </div>
    <div class="col-12"><button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save me-1"></i>{{ __('Save plan') }}</button></div>
</form>

<h6 class="mt-4">{{ __('Emergency contacts') }}</h6>
@if ($contacts->isNotEmpty())
<div class="table-responsive"><table class="table table-sm" id="emergency-contacts">
    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Email') }}</th><th></th></tr></thead>
    <tbody>@foreach ($contacts as $c)
        <tr><td>{{ $c->name }}</td><td>{{ $c->role ?? '-' }}</td><td>{{ $c->phone ?? '-' }}</td><td>{{ $c->email ?? '-' }}</td>
            <td><form method="post" action="{{ route('ahgspectrum.action.emergency-contact.remove', [$resource->slug, $c->id]) }}" onsubmit="return confirm(@js(__('Remove this contact?')))">@csrf<button type="submit" class="btn btn-outline-danger btn-sm py-0">{{ __('Remove') }}</button></form></td></tr>
    @endforeach</tbody>
</table></div>
@endif
<form method="post" action="{{ route('ahgspectrum.action.emergency-contact', $resource->slug) }}" class="row g-2 align-items-end">
    @csrf
    <input type="hidden" name="complete_steps" value="1">
    <div class="col-md-3"><label class="form-label" for="contact_name">{{ __('Contact name') }} *</label><input type="text" name="name" id="contact_name" class="form-control" maxlength="255" required></div>
    <div class="col-md-3"><label class="form-label" for="contact_role">{{ __('Role') }}</label><input type="text" name="role" id="contact_role" class="form-control" maxlength="255" placeholder="{{ __('e.g. salvage team lead') }}"></div>
    <div class="col-md-2"><label class="form-label" for="contact_phone">{{ __('Phone') }}</label><input type="text" name="phone" id="contact_phone" class="form-control" maxlength="100"></div>
    <div class="col-md-3"><label class="form-label" for="contact_email">{{ __('Email') }}</label><input type="email" name="email" id="contact_email" class="form-control" maxlength="255"></div>
    <div class="col-md-1"><button type="submit" class="btn btn-success w-100">{{ __('Add') }}</button></div>
</form>
@endif

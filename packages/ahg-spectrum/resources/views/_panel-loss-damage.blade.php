{{-- Loss and damage (heratio#1825): reports opened here, and those of other objects that name this one. --}}
@php
    $L = \AhgSpectrum\Services\LossDamageService::class;
    $reports = $L::forObject($oid);
    $kinds = $L::kinds();
    $statuses = $L::statuses();
    $checks = $L::conditionChecks($oid);
    $covers = $L::covers($oid);
    $editing = (string) old('_form');
@endphp
@include('spectrum::_loss-damage-form', ['report' => null, 'key' => 'new'])
@if ($reports->isNotEmpty())
<h6 class="mt-4">{{ __('Loss and damage reports') }}</h6>
<div class="table-responsive"><table class="table table-sm mb-0" id="loss-damage-reports">
    <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('What happened') }}</th><th>{{ __('Discovered') }}</th><th>{{ __('Objects') }}</th><th>{{ __('Police') }}</th><th>{{ __('Insurance') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @foreach ($reports as $r)
        <tr>
            <td class="text-nowrap">{{ $r->report_reference }}</td>
            <td>{{ __($kinds[$r->incident_kind] ?? $r->incident_kind) }}<div class="small text-muted">{{ \Illuminate\Support\Str::limit($r->description, 100) }}</div></td>
            <td class="text-nowrap">{{ $r->discovered_date }}</td>
            <td>
                @if ((int) $r->object_id !== $oid && $r->owner)<a href="{{ route('ahgspectrum.workflow', ['slug' => $r->owner->slug, 'procedure_type' => 'loss_damage']) }}#procedure-action">{{ $r->owner->identifier ?: $r->owner->title }}</a>@if ($r->others->isNotEmpty()), @endif @endif
                {{ $r->others->map(fn ($o) => $o->identifier ?: $o->title)->implode(', ') }}
                @if ((int) $r->object_id === $oid && $r->others->isEmpty())<span class="text-muted">{{ __('This object only') }}</span>@endif
            </td>
            <td>{{ $r->police_reference ?? '-' }}</td>
            <td>{{ $r->policy_number ?? '-' }}@if ($r->insurance_claim_reference)<div class="small text-muted">{{ __('Claim :ref', ['ref' => $r->insurance_claim_reference]) }}</div>@endif</td>
            <td><span class="badge {{ $r->status === $L::CLOSED ? 'bg-secondary' : 'bg-warning text-dark' }}">{{ __($statuses[$r->status] ?? $r->status) }}</span>@if ($r->closed_date)<div class="small text-muted">{{ $r->closed_date }}</div>@endif</td>
            <td>@if ((int) $r->object_id === $oid)<a class="small" data-bs-toggle="collapse" href="#report-{{ $r->id }}" role="button" aria-expanded="{{ $editing === 'report-'.$r->id ? 'true' : 'false' }}" aria-controls="report-{{ $r->id }}">{{ $r->status === $L::CLOSED ? __('Edit') : __('Update') }}</a>@else<span class="small text-muted">{{ __('Opened on another object') }}</span>@endif</td>
        </tr>
        @if ((int) $r->object_id === $oid)
        <tr class="collapse {{ $editing === 'report-'.$r->id ? 'show' : '' }}" id="report-{{ $r->id }}"><td colspan="8" class="bg-light">
            @include('spectrum::_loss-damage-form', ['report' => $r, 'key' => 'report-'.$r->id])
        </td></tr>
        @endif
    @endforeach
    </tbody>
</table></div>
@endif

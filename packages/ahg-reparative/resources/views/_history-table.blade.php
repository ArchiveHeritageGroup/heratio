{{-- Decisions on one record (heratio#1862). --}}
<table class="table table-sm table-bordered align-middle small">
  <thead><tr><th scope="col">{{ __('Date') }}</th><th scope="col">{{ __('Field') }}</th><th scope="col">{{ __('Decision') }}</th><th scope="col">{{ __('Reviewer') }}</th><th scope="col">{{ __('Guideline') }}</th></tr></thead>
  <tbody>
    @forelse($history as $d)
      <tr>
        <td>{{ substr((string) $d->decided_at, 0, 16) }}</td>
        <td>{{ \AhgReparative\Services\FieldCatalogue::fieldLabel($type, $d->field_name) }}</td>
        <td>{{ \AhgCore\Support\DropdownOptions::resolve('reparative_decision_outcome', [])[$d->outcome] ?? $d->outcome }}
          @if($d->reason)<div class="text-muted">{{ $d->reason }}</div>@endif
          @if($d->version_number)<div class="text-muted">{{ __('Version :v (earlier: :p)', ['v' => $d->version_number, 'p' => $d->previous_version_number]) }}</div>@endif
          @if($d->ai_assisted)<span class="badge bg-info text-dark">{{ __('AI assisted') }}</span>@endif</td>
        <td>{{ $d->reviewer }}</td>
        <td>{{ $d->pack_code }} {{ $d->pack_version }} / <code>{{ $d->rule_key }}</code></td>
      </tr>
    @empty
      <tr><td colspan="5" class="text-muted">{{ __('No decisions yet.') }}</td></tr>
    @endforelse
  </tbody>
</table>

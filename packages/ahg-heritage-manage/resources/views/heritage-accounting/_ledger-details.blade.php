{{-- Second line of a ledger row: what was entered but has no column of its own. --}}
@php $details = array_filter($details ?? [], fn ($v) => $v !== null && $v !== ''); @endphp
@if($details)
  <tr class="table-light">
    <td colspan="{{ $cols }}" class="small text-muted">
      @foreach($details as $label => $value)
        <span class="me-3"><strong>{{ $label }}:</strong> {{ $value }}</span>
      @endforeach
    </td>
  </tr>
@endif

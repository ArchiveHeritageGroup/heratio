{{-- heratio#1854: ICIP conditions on one term, label or note, for reviewers. --}}
@foreach(($conds[$key] ?? []) as $cond)
  <span class="badge bg-warning text-dark">{{ $opts['condition'][$cond->access_condition] ?? $cond->access_condition }}@if($cond->end_date) {{ __('until :d', ['d' => $cond->end_date]) }}@endif</span>
  <form method="post" action="{{ route('taxonomy.community.conditions.remove', [$scheme->id, $cond->id]) }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-link p-0" aria-label="{{ __('Remove condition') }}">x</button></form>
@endforeach

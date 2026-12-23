{{-- Documentation planning (heratio#1826): the backlog for this record and the records below it. --}}
@php
    $B = \AhgSpectrum\Services\DocumentationBacklogService::class;
    $items = $B::forRecord($oid);
    $progress = $B::progress($items);
    $statuses = $B::statuses();
    $gaps = $B::gapTypes();
    $assignees = $B::assignees();
    $editing = (string) old('_form');
    $field = function (?object $item, string $key, string $f, $default = null) {
        return old('_form') === $key ? old($f, $default) : ($item->{$f} ?? $default);
    };
@endphp
@if ($items->isNotEmpty())
<div class="mb-3" id="backlog-progress">
    <div class="d-flex justify-content-between small mb-1">
        <span>{{ __(':done of :items backlog items done', ['done' => $progress['done_items'], 'items' => $progress['items']]) }}@if ($progress['estimated']) - {{ __(':documented of :estimated items documented', ['documented' => $progress['documented'], 'estimated' => $progress['estimated']]) }}@endif</span>
        <strong>{{ $progress['percent'] }}%</strong>
    </div>
    <div class="progress" role="progressbar" aria-label="{{ __('Documentation progress') }}" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: {{ $progress['percent'] }}%"></div></div>
    <div class="small text-muted mt-1">{{ __('Counts this record and every record below it.') }} <a href="{{ route('ahgspectrum.documentation-backlog') }}">{{ __('All collections') }}</a></div>
</div>
@endif
@php $item = null; $key = 'new'; $p = 'new_'; @endphp
<form method="post" action="{{ route('ahgspectrum.action.backlog', $resource->slug) }}" class="row g-3">
    @csrf
    <input type="hidden" name="_form" value="new">
    @include('spectrum::_backlog-fields')
    @include('spectrum::_procedure-action-submit', ['label' => __('Add to backlog'), 'icon' => 'fa-list-check'])
</form>
@if ($items->isNotEmpty())
<h6 class="mt-4">{{ __('Documentation backlog') }}</h6>
<div class="table-responsive"><table class="table table-sm mb-0" id="documentation-backlog">
    <thead><tr><th>{{ __('What needs documenting') }}</th><th>{{ __('Gap') }}</th><th>{{ __('Record') }}</th><th>{{ __('Progress') }}</th><th>{{ __('Target') }}</th><th>{{ __('Assigned to') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @foreach ($items as $item)
        @php $key = 'backlog-'.$item->id; $p = $key.'_'; $own = (int) $item->object_id === $oid; @endphp
        <tr>
            <td>{{ $item->title }}@if ($item->location_note)<div class="small text-muted">{{ $item->location_note }}</div>@endif</td>
            <td>{{ $item->gap_type ? __($gaps[$item->gap_type] ?? $item->gap_type) : '-' }}</td>
            <td>@if ($own){{ __('This record') }}@else<a href="{{ route('ahgspectrum.workflow', ['slug' => $item->slug, 'procedure_type' => 'documentation_planning']) }}#procedure-action">{{ $item->record_title }}</a>@endif</td>
            <td class="text-nowrap">{{ $item->items_total ? $item->items_done.' / '.$item->items_total : '-' }}</td>
            <td class="text-nowrap">{{ $item->target_date ?? '-' }}@if ($item->status !== $B::DONE && $item->target_date && $item->target_date < $today) <span class="badge bg-danger">{{ __('overdue') }}</span>@endif</td>
            <td>{{ $item->assignee ?? '-' }}</td>
            <td><span class="badge {{ $item->status === $B::DONE ? 'bg-success' : ($item->status === $B::IN_PROGRESS ? 'bg-info text-dark' : 'bg-warning text-dark') }}">{{ __($statuses[$item->status] ?? $item->status) }}</span></td>
            <td>@if ($own)<a class="small" data-bs-toggle="collapse" href="#{{ $key }}" role="button" aria-expanded="{{ $editing === $key ? 'true' : 'false' }}" aria-controls="{{ $key }}">{{ __('Update') }}</a>@endif</td>
        </tr>
        @if ($own)
        <tr class="collapse {{ $editing === $key ? 'show' : '' }}" id="{{ $key }}"><td colspan="8" class="bg-light">
            <form method="post" action="{{ route('ahgspectrum.action.backlog.update', [$resource->slug, $item->id]) }}" class="row g-3">
                @csrf
                <input type="hidden" name="_form" value="{{ $key }}">
                @include('spectrum::_backlog-fields')
                <div class="col-12"><button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save me-1"></i>{{ __('Save changes') }}</button></div>
            </form>
        </td></tr>
        @endif
    @endforeach
    </tbody>
</table></div>
@endif

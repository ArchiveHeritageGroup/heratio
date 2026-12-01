<!doctype html><html><head><meta charset="utf-8"><title>{{ $m->manifest_number }}</title><style>
body{font-family:"DejaVu Sans",sans-serif;font-size:9pt;color:#262626}h1{font-size:15pt;color:#10373E}
table{width:100%;border-collapse:collapse}th,td{border:1px solid #262626;padding:3pt;text-align:left;vertical-align:top}
th{background:#10373E;color:#fff}tr{page-break-inside:avoid}thead{display:table-header-group}.sign td{height:26pt}
</style></head><body>
<h1>{{ __('Disposal manifest') }} {{ $m->manifest_number }}</h1>
<p>{{ $m->title }}<br>{{ __('Action') }}: {{ $actionTypes[$m->action_type] ?? $m->action_type }}<br>{{ __('Authority') }}: {{ $m->authority_name ?: '-' }}<br>{{ __('Status') }}: {{ __($statuses[$m->status] ?? $m->status) }} @if ($m->submitted_at) ({{ substr($m->submitted_at, 0, 10) }}) @endif<br>{{ __('Records') }}: {{ count($items) }} @if ($m->content_hash)<br>SHA-256: {{ $m->content_hash }} @endif</p>
<table><thead><tr><th>#</th><th>{{ __('Reference') }}</th><th>{{ __('Title') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Schedule') }}</th><th>{{ __('Disposal Class') }}</th><th>{{ __('Due date') }}</th><th>{{ __('Files') }}</th><th>{{ __('Decision') }}</th><th>{{ __('Authority number') }}</th></tr></thead><tbody>
@foreach ($items as $k => $i)
<tr><td>{{ $k + 1 }}</td><td>{{ $i->reference }}</td><td>{{ $i->title }}</td><td>{{ $i->record_dates }}</td><td>{{ $i->schedule_ref }}</td><td>{{ $i->class_ref }}</td><td>{{ $i->due_date }}</td><td>{{ $i->file_count }}</td><td>{{ $i->decision === 'pending' ? '' : __($decisions[$i->decision] ?? $i->decision) }}</td><td>{{ $i->authority_number }}</td></tr>
@endforeach
</tbody></table>
<p></p>
<table class="sign"><tr><td>{{ __('Disposal authority number') }}</td><td></td><td>{{ __('Signature') }}</td><td></td><td>{{ __('Date') }}</td><td></td></tr></table>
</body></html>

{{-- Printable object entry receipt (heratio#1817). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ __('Object entry receipt') }} {{ $entry->entry_number }}</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;font-size:12pt;max-width:180mm;margin:15mm auto;color:#262626}
table{width:100%;border-collapse:collapse;margin:8mm 0}
th,td{border:1px solid #262626;padding:2mm 3mm;text-align:left;vertical-align:top}
th{width:35%;background:#F2EDE6}
.sign{display:flex;gap:15mm;margin-top:20mm}.sign div{flex:1;border-top:1px solid #262626;padding-top:2mm}
@media print{.no-print{display:none}body{margin:0 auto}}
</style>
</head>
<body>
<p class="no-print"><button type="button" onclick="window.print()">{{ __('Print') }}</button> <a href="{{ route('ahgspectrum.workflow', ['slug' => $slug, 'procedure_type' => 'object_entry']) }}">{{ __('Back') }}</a></p>
<h1>{{ __('Object entry receipt') }}</h1>
<table>
<tr><th>{{ __('Entry Number') }}</th><td>{{ $entry->entry_number }}</td></tr>
<tr><th>{{ __('Object') }}</th><td>{{ $object->title }}@if ($object->identifier) ({{ $object->identifier }})@endif</td></tr>
<tr><th>{{ __('Entry Date') }}</th><td>{{ $entry->entry_date }}</td></tr>
<tr><th>{{ __('Entry method') }}</th><td>{{ __($methods[$entry->entry_method] ?? (string) $entry->entry_method) }}</td></tr>
<tr><th>{{ __('Reason for entry') }}</th><td>{{ $entry->entry_reason }}</td></tr>
<tr><th>{{ __('Depositor') }}</th><td>{{ $entry->depositor_name }}@if ($entry->depositor_contact)<br>{{ $entry->depositor_contact }}@endif @if ($entry->depositor_address)<br>{{ $entry->depositor_address }}@endif</td></tr>
@if ($entry->current_owner)<tr><th>{{ __('Owner') }}</th><td>{{ $entry->current_owner }}</td></tr>@endif
@if ($entry->return_date)<tr><th>{{ __('Return by') }}</th><td>{{ $entry->return_date }}</td></tr>@endif
@if ($entry->entry_note)<tr><th>{{ __('Terms and notes') }}</th><td>{!! nl2br(e($entry->entry_note)) !!}</td></tr>@endif
<tr><th>{{ __('Received by') }}</th><td>{{ $entry->received_by }}</td></tr>
</table>
<div class="sign"><div>{{ __('Depositor signature and date') }}</div><div>{{ __('Receiver signature and date') }}</div></div>
</body>
</html>

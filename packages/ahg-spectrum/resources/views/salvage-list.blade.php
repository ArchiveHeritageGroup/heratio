{{-- Printable salvage list for the emergency team (heratio#1824): by location, most urgent first. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ __('Salvage priority list') }}</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;font-size:11pt;max-width:190mm;margin:12mm auto;color:#262626}
h1{font-size:18pt;margin:0 0 2mm}h2{font-size:13pt;margin:7mm 0 2mm;padding:1.5mm 3mm;background:#10373E;color:#fff}
table{width:100%;border-collapse:collapse;margin:2mm 0}
th,td{border:1px solid #262626;padding:1.5mm 2.5mm;text-align:left;vertical-align:top}
th{background:#F2EDE6}
.p1{font-weight:bold}.muted{color:#555;font-size:9.5pt}
section{page-break-inside:avoid}
@media print{.no-print{display:none}body{margin:0 auto}}
</style>
</head>
<body>
<p class="no-print"><button type="button" onclick="window.print()">{{ __('Print') }}</button></p>
<h1>{{ __('Salvage priority list') }}</h1>
<p class="muted">{{ __('Printed :date', ['date' => now()->format('Y-m-d H:i')]) }}@if ($plan && $plan->plan_title) - {{ $plan->plan_title }}@endif @if ($plan && $plan->plan_url) - {{ $plan->plan_url }}@endif</p>

@if ($contacts->isNotEmpty())
<table>
<thead><tr><th>{{ __('Emergency contact') }}</th><th>{{ __('Role') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Email') }}</th></tr></thead>
<tbody>@foreach ($contacts as $c)<tr><td>{{ $c->name }}</td><td>{{ $c->role }}</td><td>{{ $c->phone }}</td><td>{{ $c->email }}</td></tr>@endforeach</tbody>
</table>
@endif

@forelse ($groups as $g)
<section class="location">
<h2>{{ $g['location'] }}@if ($g['container_priority']) - {{ __('location priority: :p', ['p' => __($priorities[$g['container_priority']] ?? $g['container_priority'])]) }}@endif</h2>
<table>
<thead><tr><th style="width:18%">{{ __('Priority') }}</th><th style="width:16%">{{ __('Identifier') }}</th><th>{{ __('Object') }}</th><th style="width:22%">{{ __('Place') }}</th><th style="width:24%">{{ __('Handling') }}</th></tr></thead>
<tbody>@foreach ($g['objects'] as $o)
<tr class="{{ $o->rank === 0 ? 'p1' : '' }}"><td>{{ __($o->priority_label) }}</td><td>{{ $o->identifier }}</td><td>{{ $o->title }}</td><td>{{ $o->place }}</td><td>{{ $o->handling_note }}</td></tr>
@endforeach</tbody>
</table>
</section>
@empty
<p>{{ __('No salvage priorities have been set yet.') }}</p>
@endforelse
</body>
</html>

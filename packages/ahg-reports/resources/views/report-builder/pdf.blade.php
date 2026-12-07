<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
  @page { margin: 14mm 10mm 14mm 10mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 8pt; color: #262626; }
  h1 { font-size: 13pt; color: #10373E; margin: 0 0 2mm 0; }
  .meta { font-size: 7.5pt; color: #555; margin-bottom: 4mm; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #10373E; color: #fff; font-weight: bold; text-align: left; padding: 3px 4px; border: 1px solid #10373E; }
  td { padding: 2px 4px; border: 1px solid #c3cdce; vertical-align: top; word-wrap: break-word; }
  td.num { text-align: right; white-space: nowrap; }
  tr:nth-child(even) td { background: #f5f7f7; }
  thead { display: table-header-group; }
  .note { margin-top: 3mm; font-size: 7.5pt; color: #653332; }
</style>
</head>
<body>
  <h1>{{ $title }}</h1>
  <div class="meta">{{ __('Generated') }} {{ now(ahg_display_timezone())->format('Y-m-d H:i T') }} &middot; {{ __(':count rows', ['count' => number_format($total)]) }}</div>
  <table>
    <thead><tr>@foreach($labels as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
    <tbody>
      @forelse($rows as $row)
        <tr>
          @foreach($labels as $key => $label)
            @php $v = $row[$key] ?? null; $t = $types[$key] ?? 'text'; @endphp
            <td class="{{ in_array($t, ['number', 'money'], true) ? 'num' : '' }}">{{ $v === null ? '' : ($t === 'money' && is_numeric($v) ? number_format((float) $v, 2) : $v) }}</td>
          @endforeach
        </tr>
      @empty
        <tr><td colspan="{{ count($labels) }}">{{ __('No records match this report.') }}</td></tr>
      @endforelse
    </tbody>
  </table>
  @if($truncated)
    <p class="note">{{ __('This PDF shows the first :shown of :total rows. The CSV and Excel downloads contain every row.', ['shown' => number_format(count($rows)), 'total' => number_format($total)]) }}</p>
  @endif
</body>
</html>

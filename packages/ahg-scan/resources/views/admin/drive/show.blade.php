@extends('theme::layouts.1col')
@section('title', $crawl->name)

@php
  $fmt = fn ($b) => $b >= 1073741824 ? number_format($b / 1073741824, 1).' GB' : ($b >= 1048576 ? number_format($b / 1048576, 1).' MB' : number_format($b / 1024, 1).' KB');
  $t = $report['totals'];
@endphp

@section('content')
<h1>{{ $crawl->name }}</h1>
@include('ahg-scan::admin.drive._nav')

<p class="font-monospace small mb-1">{{ $crawl->root_path }}</p>
<p class="text-muted" id="drive-progress" data-url="{{ route('scan.drive.progress', $crawl->id) }}" aria-live="polite">
  {{ __('Crawl status: :s.', ['s' => $labels['crawl'][$crawl->status] ?? $crawl->status]) }}
  @if($remaining) {{ trans_choice(':count file waiting to be ingested.|:count files waiting to be ingested.', $remaining) }} @endif
</p>
@if($crawl->error)<div class="alert alert-danger">{{ $crawl->error }}</div>@endif

<div class="d-flex flex-wrap gap-2 mb-4">
  <a class="btn btn-primary" href="{{ route('scan.drive.review', $crawl->id) }}"><i class="fas fa-tasks me-1"></i>{{ __('Review and decide') }}</a>
  <a class="btn btn-outline-primary" href="{{ route('scan.drive.proposals', $crawl->id) }}"><i class="fas fa-robot me-1"></i>{{ __('Classifier proposals') }}</a>
  <form method="post" action="{{ route('scan.drive.ingest', $crawl->id) }}">@csrf<button class="btn btn-success"><i class="fas fa-file-import me-1"></i>{{ __('Ingest accepted files') }}</button></form>
  <a class="btn btn-outline-secondary" href="{{ route('scan.drive.csv', $crawl->id) }}"><i class="fas fa-file-csv me-1"></i>{{ __('Inventory as CSV') }}</a>
  <form method="post" action="{{ route('scan.drive.pii', $crawl->id) }}">@csrf<button class="btn btn-outline-secondary"><i class="fas fa-user-shield me-1"></i>{{ __('Scan for personal information') }}</button></form>
  <form method="post" action="{{ route('scan.drive.resume', $crawl->id) }}">@csrf<button class="btn btn-outline-secondary"><i class="fas fa-redo me-1"></i>{{ __('Crawl again (resume)') }}</button></form>
</div>

<div class="row g-3 mb-4">
  @foreach([
    __('Files') => number_format($t->files), __('Size') => $fmt((int) $t->bytes),
    __('Duplicate files') => number_format($report['duplicates']->extra_files ?? 0), __('Empty files') => number_format($report['empty']),
    __('Older than :n years', ['n' => $report['old_years']]) => number_format($report['old']),
    __('Files with personal information') => ($report['pii']->scanned ?? 0) ? number_format($report['pii']->with_hits).' / '.number_format($report['pii']->scanned) : __('Not scanned'),
  ] as $label => $value)
    <div class="col-6 col-md-4 col-xl-2"><div class="card h-100"><div class="card-body"><div class="small text-muted">{{ $label }}</div><div class="h5 mb-0">{{ $value }}</div></div></div></div>
  @endforeach
</div>
<p class="text-muted small">{{ __('Oldest file :o, newest :n.', ['o' => $t->oldest ?? '-', 'n' => $t->newest ?? '-']) }}
  @if(($report['duplicates']->extra_files ?? 0) > 0) {{ __('Duplicates take :s that ingest would skip.', ['s' => $fmt((int) $report['duplicates']->extra_bytes)]) }} @endif</p>

<div class="row">
  <div class="col-lg-6">
    <h2 class="h5">{{ __('By format') }}</h2>
    <table class="table table-sm"><thead><tr><th>{{ __('Format') }}</th><th class="text-end">{{ __('Files') }}</th><th class="text-end">{{ __('Size') }}</th></tr></thead><tbody>
      @foreach($report['formats'] as $f)<tr><td class="font-monospace small">{{ $f->mime }}</td><td class="text-end">{{ number_format($f->files) }}</td><td class="text-end">{{ $fmt((int) $f->bytes) }}</td></tr>@endforeach
    </tbody></table>
  </div>
  <div class="col-lg-6">
    <h2 class="h5">{{ __('By top folder') }}</h2>
    <table class="table table-sm"><thead><tr><th>{{ __('Folder') }}</th><th class="text-end">{{ __('Files') }}</th><th class="text-end">{{ __('Size') }}</th></tr></thead><tbody>
      @foreach($report['folders'] as $f)<tr><td>{{ $f->top_folder === '' ? __('(top level)') : $f->top_folder }}</td><td class="text-end">{{ number_format($f->files) }}</td><td class="text-end">{{ $fmt((int) $f->bytes) }}</td></tr>@endforeach
    </tbody></table>
  </div>
</div>

@if(count($report['duplicate_sets']))
<h2 class="h5">{{ __('Largest duplicate sets') }}</h2>
<table class="table table-sm"><thead><tr><th>{{ __('Copies') }}</th><th>{{ __('Size each') }}</th><th>{{ __('Paths (first five)') }}</th></tr></thead><tbody>
  @foreach($report['duplicate_sets'] as $d)<tr><td>{{ $d->n }}</td><td>{{ $fmt($d->size) }}</td><td class="font-monospace small">{!! collect($d->paths)->map(fn ($p) => e($p))->implode('<br>') !!}</td></tr>@endforeach
</tbody></table>
@endif

<h2 class="h5">{{ __('Decisions and ingest') }}</h2>
<table class="table table-sm w-auto"><thead><tr><th>{{ __('Decision') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Files') }}</th></tr></thead><tbody>
  @foreach($report['decisions'] as $d)<tr><td>{{ $labels['decision'][$d->decision] ?? $d->decision }}</td><td>{{ $labels['status'][$d->status] ?? $d->status }}</td><td class="text-end">{{ number_format($d->n) }}</td></tr>@endforeach
</tbody></table>
@endsection

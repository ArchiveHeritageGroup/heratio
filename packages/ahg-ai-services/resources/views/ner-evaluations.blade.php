{{--
  NER quality per language (heratio#1832): results of ahg:ner-evaluate.

  @copyright  Johan Pieterse / Plain Sailing Information Systems
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.1col')

@section('title', __('NER quality per language'))

@section('content')
  <h1 class="h3 mb-3">{{ __('NER quality per language') }}</h1>
  <p class="text-muted">
    {{ __('Each row is the latest measurement of the named entity service against annotated sentences in that language, made with the ahg:ner-evaluate command. A language with no row has not been measured, whatever the service returns for it.') }}
  </p>

  @if(! $ready)
    <div class="alert alert-warning">{{ __('The evaluation table has not been created yet. Run the database migrations.') }}</div>
  @else
    <div class="card mb-4">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">
        <h2 class="h5 mb-0">{{ __('Latest measurement per language') }}</h2>
      </div>
      <div class="card-body p-0">
        <table class="table table-bordered mb-0">
          <thead>
            <tr>
              <th scope="col">{{ __('Language') }}</th>
              <th scope="col">{{ __('Model') }}</th>
              <th scope="col" class="text-end">{{ __('Sentences') }}</th>
              <th scope="col" class="text-end">{{ __('Entities') }}</th>
              <th scope="col" class="text-end">{{ __('Precision') }}</th>
              <th scope="col" class="text-end">{{ __('Recall') }}</th>
              <th scope="col" class="text-end">{{ __('F1') }}</th>
              <th scope="col">{{ __('Measured') }}</th>
            </tr>
          </thead>
          <tbody>
            @forelse($latest as $r)
              <tr>
                <td><code>{{ $r->language }}</code></td>
                <td>{{ $r->model_name }}@if($r->model_version) <span class="text-muted">{{ $r->model_version }}</span>@endif</td>
                <td class="text-end">{{ number_format($r->sample_size) }}</td>
                <td class="text-end">{{ number_format($r->gold_entities) }}</td>
                <td class="text-end">{{ $r->micro_precision === null ? '-' : number_format((float) $r->micro_precision, 3) }}</td>
                <td class="text-end">{{ $r->micro_recall === null ? '-' : number_format((float) $r->micro_recall, 3) }}</td>
                <td class="text-end">{{ $r->micro_f1 === null ? '-' : number_format((float) $r->micro_f1, 3) }}</td>
                <td>{{ \Illuminate\Support\Str::of((string) $r->created_at)->substr(0, 16) }}@if($r->username) - {{ $r->username }}@endif</td>
              </tr>
            @empty
              <tr><td colspan="8" class="text-muted">{{ __('No language has been measured yet.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    @php $measured = $latest->pluck('language')->all(); @endphp
    @if(array_diff($saLanguages, $measured))
      <p class="small text-muted">
        {{ __('Not measured yet:') }}
        @foreach(array_diff($saLanguages, $measured) as $code)<code class="me-1">{{ $code }}</code>@endforeach
      </p>
    @endif

    @if($history->count() > $latest->count())
      <details class="mt-3">
        <summary>{{ __('All measurements') }}</summary>
        <table class="table table-sm table-bordered mt-2">
          <thead>
            <tr>
              <th scope="col">{{ __('Run') }}</th>
              <th scope="col">{{ __('Language') }}</th>
              <th scope="col">{{ __('File') }}</th>
              <th scope="col" class="text-end">{{ __('F1') }}</th>
              <th scope="col">{{ __('Measured') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($history as $h)
              <tr>
                <td>#{{ $h->id }}</td>
                <td><code>{{ $h->language }}</code></td>
                <td>{{ $h->file_name }}</td>
                <td class="text-end">{{ $h->micro_f1 === null ? '-' : number_format((float) $h->micro_f1, 3) }}</td>
                <td>{{ \Illuminate\Support\Str::of((string) $h->created_at)->substr(0, 16) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </details>
    @endif
  @endif
@endsection

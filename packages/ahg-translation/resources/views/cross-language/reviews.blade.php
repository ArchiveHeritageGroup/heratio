@extends('theme::layouts.1col')

@section('title', __('Translations of descriptions'))

@section('content')
  <div class="container-fluid py-3">
    <h1 class="h3 mb-3"><i class="fas fa-language me-2" aria-hidden="true"></i>{{ __('Translations of descriptions') }}</h1>

    @foreach(['success' => 'success', 'error' => 'danger', 'notice' => 'info'] as $flash => $cls)
      @if(session($flash))
        <div class="alert alert-{{ $cls }}">{{ session($flash) }}</div>
      @endif
    @endforeach

    <h2 class="h5">{{ __('Coverage by language') }}</h2>
    <p class="text-muted small">{{ __('How many descriptions can be read in each language, how many of those translations a person has reviewed, and how many machine translations wait for review.') }}</p>
    <div class="table-responsive mb-4">
      <table class="table table-bordered table-sm align-middle">
        <caption class="visually-hidden">{{ __('Coverage by language') }}</caption>
        <thead>
          <tr>
            <th scope="col">{{ __('Language') }}</th>
            <th scope="col" class="text-end">{{ __('Descriptions') }}</th>
            <th scope="col" class="text-end">{{ __('Reviewed translations') }}</th>
            <th scope="col" class="text-end">{{ __('Waiting for review') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse($coverage as $c)
            <tr>
              <td>{{ $c['language'] }} <span class="text-muted small">({{ $c['culture'] }})</span></td>
              <td class="text-end">{{ number_format($c['descriptions']) }}</td>
              <td class="text-end">{{ number_format($c['reviewed']) }}</td>
              <td class="text-end">{{ number_format($c['pending']) }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-muted">{{ __('No descriptions yet.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <h2 class="h5">{{ __('Waiting for review') }}</h2>
    @if($queue->isEmpty())
      <p class="text-muted">{{ __('No machine translations are waiting for review. Send one from a description page: "Send a machine translation for review".') }}</p>
    @else
      <div class="table-responsive">
        <table class="table table-bordered table-sm align-middle">
          <caption class="visually-hidden">{{ __('Waiting for review') }}</caption>
          <thead>
            <tr>
              <th scope="col">{{ __('Description') }}</th>
              <th scope="col">{{ __('From') }}</th>
              <th scope="col">{{ __('Into') }}</th>
              <th scope="col" class="text-end">{{ __('Fields') }}</th>
              <th scope="col">{{ __('Requested') }}</th>
              <th scope="col"><span class="visually-hidden">{{ __('Actions') }}</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($queue as $q)
              <tr>
                <td>{{ $q->title ?: __('[Untitled]') }}
                  @if((int) $q->names_lost > 0)
                    <span class="badge bg-warning text-dark ms-1">{{ __('Names to check') }}</span>
                  @endif
                </td>
                <td>{{ \AhgTranslation\Services\CrossLanguage\LanguageLabel::of($q->source_culture) }}</td>
                <td>{{ \AhgTranslation\Services\CrossLanguage\LanguageLabel::of($q->target_culture) }}</td>
                <td class="text-end">{{ (int) $q->fields }}</td>
                <td>{{ substr((string) $q->created_at, 0, 16) }}</td>
                <td><a class="btn btn-sm atom-btn-white" href="{{ route('ahgtranslation.reviews.show', [$q->object_id, $q->target_culture]) }}">{{ __('Review') }}</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection

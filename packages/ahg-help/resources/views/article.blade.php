@extends('theme::layouts.1col')

@section('title', $article['title'] . ' - Help Center')
@section('body-class', 'help article')

@section('content')
<div class="row">
  {{-- TOC Sidebar --}}
  <div class="col-lg-3 col-md-4 mb-4">
    <div class="sticky-top" style="top: 1rem;">
      <div class="mb-3">
        <form action="{{ route('help.search') }}" method="get" class="input-group input-group-sm">
          <input type="text" name="q" class="form-control" placeholder="{{ __('Search help...') }}" autocomplete="off">
          <button type="submit" class="btn atom-btn-white" aria-label="{{ __('Search') }}"><i class="fas fa-search" aria-hidden="true"></i></button>
        </form>
      </div>

      <a href="{{ route('help.category', \AhgHelp\Services\HelpArticleService::categorySlug($article['category'])) }}" class="d-block mb-3 small">
        <i class="fas fa-arrow-left me-1"></i>{{ __('Back to :value1', ['value1' => $article['category']]) }}
      </a>

      @if(!empty($toc))
        <h6 class="text-uppercase text-muted mb-2">{{ __('Contents') }}</h6>
        <nav>
          <ul class="nav flex-column">
            @foreach($toc as $entry)
              <li class="nav-item">
                <a class="nav-link py-1 {{ ($entry['level'] ?? 2) === 3 ? 'ms-3 small' : '' }}"
                  href="#{{ $entry['anchor'] ?? $entry['id'] ?? '' }}">
                  {{ $entry['text'] ?? '' }}
                </a>
              </li>
            @endforeach
          </ul>
        </nav>
      @endif

      <div class="mt-3 pt-3 border-top small text-muted">
        <div class="mb-1">
          <i class="fas fa-tag me-1"></i>
          <a href="{{ route('help.category', \AhgHelp\Services\HelpArticleService::categorySlug($article['category'])) }}">{{ $article['category'] }}</a>
          @if(!empty($article['subcategory']))
            / {{ $article['subcategory'] }}
          @endif
        </div>
        <div class="mb-1"><i class="fas fa-align-left me-1"></i>{{ __(':value1 words', ['value1' => number_format($article['word_count'])]) }}</div>
        <div><i class="fas fa-clock me-1"></i>{{ \Carbon\Carbon::parse($article['updated_at'])->format('M j, Y') }}</div>
      </div>
    </div>
  </div>

  {{-- Main Content --}}
  <div class="col-lg-9 col-md-8">
    <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('help.index') }}">{{ __('Help Center') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('help.category', \AhgHelp\Services\HelpArticleService::categorySlug($article['category'])) }}">{{ $article['category'] }}</a></li>
        <li class="breadcrumb-item active">{{ $article['title'] }}</li>
      </ol>
    </nav>

    {{-- Permalink (copyable) + admin link-manager - wraps on mobile so nothing is hidden --}}
    <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
      <div class="input-group input-group-sm" style="flex: 1 1 260px; max-width: 480px;">
        <span class="input-group-text"><i class="fas fa-link"></i></span>
        <input type="text" class="form-control" id="article-permalink" readonly
               value="{{ route('help.article', $article['slug']) }}"
               onclick="this.select();">
        <button class="btn atom-btn-white" type="button"
                onclick="navigator.clipboard.writeText(document.getElementById('article-permalink').value); this.textContent='{{ __('Copied') }}'; setTimeout(()=>this.textContent='{{ __('Copy link') }}',1500);">
          {{ __('Copy link') }}
        </button>
      </div>
      @if(\AhgHelp\Services\HelpArticleService::isAdmin())
        <a class="btn btn-sm atom-btn-white" href="{{ route('help.article.links', $article['slug']) }}">
          <i class="fas fa-link me-1"></i>{{ __('Manage links') }}
        </a>
      @endif
    </div>

    <article class="help-article-content">
      {!! $article['body_html'] !!}
    </article>

    @if(!empty($related))
      <section class="mt-5 pt-4 border-top">
        <h5 class="mb-3"><i class="fas fa-link me-2"></i>{{ __('Related articles') }}</h5>
        <ul class="list-unstyled mb-0">
          @foreach($related as $rel)
            <li class="mb-2">
              <a href="{{ route('help.article', $rel['slug']) }}">{{ $rel['title'] }}</a>
              <span class="text-muted small ms-2">{{ $rel['category'] }}</span>
            </li>
          @endforeach
        </ul>
      </section>
    @endif

    <nav class="d-flex justify-content-between mt-5 pt-4 border-top">
      @if($prevArticle)
        <a href="{{ route('help.article', $prevArticle['slug']) }}" class="btn atom-btn-white">
          <i class="fas fa-chevron-left me-1"></i>{{ $prevArticle['title'] }}
        </a>
      @else
        <span></span>
      @endif

      @if($nextArticle)
        <a href="{{ route('help.article', $nextArticle['slug']) }}" class="btn atom-btn-white">
          {{ $nextArticle['title'] }}<i class="fas fa-chevron-right ms-1"></i>
        </a>
      @else
        <span></span>
      @endif
    </nav>
  </div>
</div>
@endsection

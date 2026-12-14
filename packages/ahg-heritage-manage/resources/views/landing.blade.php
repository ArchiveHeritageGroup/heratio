@extends('theme::layouts.1col')

@push('css')
<link rel="stylesheet" href="/css/heritage-landing.css">
<style>
/* Heritage page colours flow from /admin/ahgSettings/themes via the dynamic CSS:
   --heritage-primary aliases --ahg-primary; gradient end uses --ahg-secondary. */
:root {
    --heritage-primary: var(--ahg-primary);
    --heritage-secondary: var(--ahg-secondary);
}
</style>
@endpush

@section('content')
<div class="heritage-landing" style="margin: 0; width: 100%; max-width: none;">

    <!-- ================================================================
         Section 1: Hero (Full Viewport)
         ================================================================ -->
    <section class="heritage-hero" id="heritage-hero" style="height: calc(100vh - 280px); min-height: 450px;">

        <!-- Marketplace CTA (top-right corner) - only when the marketplace is on; Sell only for those who may sell -->
        @if(\AhgCore\Services\MenuTreeReader::marketplaceEnabled())
        <div class="position-absolute d-flex flex-wrap gap-2"
             style="top: 1rem; right: 1rem; z-index: 5;">
            <a href="{{ url('/marketplace/browse') }}"
               class="btn btn-warning btn-sm fw-semibold shadow-sm">
                <i class="fas fa-shopping-bag me-1"></i> {{ __('Browse & Buy') }}
            </a>
            @if(\AhgCore\Services\MenuTreeReader::marketplaceSellingAllowed())
            <a href="{{ url('/marketplace/register') }}"
               class="btn btn-light btn-sm fw-semibold shadow-sm">
                <i class="fas fa-tag me-1"></i> {{ __('Sell') }}
            </a>
            @endif
        </div>
        @endif

        <!-- Background Images -->
        <div class="heritage-hero-backgrounds">
            @if(!empty($heroImages))
                @foreach($heroImages as $index => $image)
                @php
                    $effect = $config->hero_effect ?? 'kenburns';
                    $color = preg_match('/^#[0-9a-f]{6}$/i', (string) ($image['overlay_color'] ?? '')) ? $image['overlay_color'] : '#000000';
                    $opacity = max(0, min(1, (float) ($image['overlay_opacity'] ?? 0.5)));
                @endphp
                <div class="heritage-hero-bg {{ $index === 0 ? 'active' : '' }} {{ $effect === 'kenburns' && ($image['ken_burns'] ?? 1) ? 'kenburns' : '' }} {{ $effect === 'none' ? 'no-effect' : '' }}"
                     data-index="{{ $index }}"
                     data-duration="{{ ($image['display_duration'] ?? null) ?: ($config->hero_rotation_seconds ?? 8) }}"
                     @if(!empty($image['image_alt'])) role="img" aria-label="{{ $image['image_alt'] }}" @endif
                     style="background-image: url('{{ $image['image_path'] ?? '' }}');">
                    @if(($image['overlay_type'] ?? 'gradient') === 'solid')
                    <div class="heritage-hero-tint" style="background: {{ $color }}; opacity: {{ $opacity }};"></div>
                    @elseif(($image['overlay_type'] ?? 'gradient') === 'gradient')
                    <div class="heritage-hero-tint" style="background: linear-gradient(to bottom, {{ $color }}99 0%, {{ $color }} 100%); opacity: {{ $opacity }};"></div>
                    @endif
                </div>
                @endforeach
            @else
                <div class="heritage-hero-bg active" style="background: linear-gradient(135deg, var(--heritage-primary) 0%, var(--heritage-secondary) 100%);"></div>
            @endif
        </div>

        @foreach($heroImages as $index => $image)
        @php
            $lines = array_filter([$image['subtitle'] ?? null, $image['description'] ?? null]);
            $credit = implode(' - ', array_filter([$image['source_collection'] ?? null, $image['photographer_credit'] ?? null]));
            $cta = ! empty($image['cta_text']) && preg_match('~^(/|#|https?://)~i', (string) ($image['cta_url'] ?? ''));
        @endphp
        @if(!empty($image['title']) || $lines || $credit || $cta)
        <div class="heritage-hero-caption pos-{{ $image['text_position'] ?? 'left' }} {{ $index === 0 ? 'active' : '' }}" data-caption="{{ $index }}">
            @if(!empty($image['title']))<div class="fw-bold">{{ $image['title'] }}</div>@endif
            @foreach($lines as $line)<div class="small">{{ $line }}</div>@endforeach
            @if($cta)<a href="{{ $image['cta_url'] }}" class="btn btn-sm mt-2 {{ ['secondary' => 'btn-secondary', 'light' => 'btn-light', 'outline' => 'btn-outline-light'][$image['cta_style'] ?? ''] ?? 'btn-primary' }}">{{ $image['cta_text'] }}</a>@endif
            @if($credit)<div class="small opacity-75 mt-1">{{ $credit }}</div>@endif
        </div>
        @endif
        @endforeach

        <!-- Content -->
        <div class="heritage-hero-content">
            <h1 class="heritage-hero-tagline">{{ $tagline }}</h1>

            @if($subtext)
            <p class="heritage-hero-subtext">{{ $subtext }}</p>
            @endif

            <!-- Search Box -->
            <form action="{{ url('/heritage/search') }}" method="get" class="heritage-search-box">
                <input type="text"
                       name="q"
                       aria-label="{{ __('Search') }}"
                       placeholder="{{ $searchPlaceholder }}"
                       autocomplete="off"
                       id="heritage-search-input">
                <button type="submit" aria-label="{{ __('Search') }}">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <!-- Suggested Searches -->
            @if(!empty($suggestedSearches))
            <div class="heritage-suggested-searches">
                <span>{{ __('Try:') }}</span>
                @foreach($suggestedSearches as $search)
                <a href="{{ url('/heritage/search') }}?q={{ urlencode($search) }}">
                    {{ $search }}
                </a>
                @endforeach
            </div>
            @endif
            @if($stats)
            <div class="heritage-hero-stats d-flex justify-content-center gap-4 mt-4 text-white" style="text-shadow:1px 1px 4px rgba(0,0,0,.7)">
                @foreach(['total_items' => __('Records'), 'total_digital_objects' => __('Digital objects'), 'total_creators' => __('Creators')] as $key => $label)
                <div><div class="fs-4 fw-bold">{{ number_format($stats[$key]) }}</div><div class="small">{{ $label }}</div></div>
                @endforeach
            </div>
            @endif
        </div>

        <!-- Scroll Indicator -->
        @if($config->show_filters ?? 1)
        <a href="#heritage-explore" class="heritage-scroll-indicator">
            <span>{{ __('Explore') }}</span>
            <i class="fas fa-chevron-down"></i>
        </a>
        @endif
    </section>

    <!-- ================================================================
         Section 2: Explore By (Category Buttons)
         ================================================================ -->
    @if($config->show_filters ?? 1)
    <section class="heritage-explore-by" id="heritage-explore">
        <div class="heritage-section-label">{{ __('Explore By') }}</div>
        <div class="heritage-explore-buttons">
            @if(isset($exploreCategories) && $exploreCategories->count() > 0)
                @foreach($exploreCategories as $cat)
                @php
                    // A category may name its own target directly (source_type = 'url',
                    // source_reference = a path or absolute URL). This lets an operator
                    // point a topic at any real browse filter, e.g.
                    // /glam/browse?topLevel=0&hasDigital=1, instead of being limited to
                    // the fixed code map below. Falls back to the code map when unset.
                    $catUrl = (($cat->source_type ?? null) === 'url' && !empty($cat->source_reference))
                        ? (\Illuminate\Support\Str::startsWith($cat->source_reference, ['http://', 'https://'])
                            ? $cat->source_reference
                            : url($cat->source_reference))
                        : match($cat->code) {
                            'time'     => url('/heritage/timeline'),
                            'place'    => url('/heritage/explore') . '?category=place',
                            'people'   => url('/heritage/creators'),
                            'theme'    => url('/heritage/explore') . '?category=theme',
                            'format'   => url('/heritage/explore') . '?category=format',
                            'trending' => url('/heritage/trending'),
                            'graph'    => url('/heritage/graph'),
                            default    => url('/heritage/explore') . '?category=' . $cat->code,
                        };
                    // Icon: a Font Awesome class ('fa...') is used verbatim; the older
                    // Bootstrap Icon names (bi-*) are mapped to their FA equivalents.
                    $catIcon = \Illuminate\Support\Str::startsWith($cat->icon ?? '', 'fa')
                        ? $cat->icon
                        : match($cat->icon) {
                            'bi-clock-history' => 'fas fa-clock',
                            'bi-geo-alt'       => 'fas fa-map-marker-alt',
                            'bi-people'        => 'fas fa-users',
                            'bi-tag'           => 'fas fa-tag',
                            'bi-collection'    => 'fas fa-layer-group',
                            'bi-graph-up'      => 'fas fa-chart-line',
                            'bi-diagram-3'     => 'fas fa-project-diagram',
                            'bi-grid'          => 'fas fa-th',
                            default            => 'fas fa-folder',
                        };
                @endphp
                <a href="{{ $catUrl }}" class="heritage-explore-btn">
                    <i class="{{ $catIcon }}"></i> {{ $cat->name }}
                </a>
                @endforeach
            @else
                {{-- Fallback if no categories in DB --}}
                <a href="{{ url('/heritage/timeline') }}" class="heritage-explore-btn">
                    <i class="fas fa-clock"></i> {{ __('Time') }}
                </a>
                <a href="{{ url('/heritage/explore') }}?category=place" class="heritage-explore-btn">
                    <i class="fas fa-map-marker-alt"></i> {{ __('Place') }}
                </a>
                <a href="{{ url('/heritage/creators') }}" class="heritage-explore-btn">
                    <i class="fas fa-users"></i> {{ __('People') }}
                </a>
                <a href="{{ url('/heritage/explore') }}?category=theme" class="heritage-explore-btn">
                    <i class="fas fa-tag"></i> {{ __('Theme') }}
                </a>
                <a href="{{ url('/heritage/explore') }}?category=format" class="heritage-explore-btn">
                    <i class="fas fa-layer-group"></i> {{ __('Format') }}
                </a>
                <a href="{{ url('/heritage/trending') }}" class="heritage-explore-btn">
                    <i class="fas fa-chart-line"></i> {{ __('Trending') }}
                </a>
            @endif
        </div>
    </section>
    @endif

    <!-- ================================================================
         Section 3: Curated Collections (IIIF + Archival Collections)
         ================================================================ -->
    @php
    $placeholderGradients = [
        'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
        'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
        'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
        'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
        'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
        'linear-gradient(135deg, #a8edea 0%, #fed6e3 100%)',
    ];
    @endphp
    @if(!empty($curatedCollections) && ($config->show_curated_stories ?? 1))
    <section class="heritage-collections">
        <div class="heritage-section-header">
            <h2 class="heritage-section-title">{{ __('Curated Collections') }}</h2>
            <a href="{{ route('informationobject.browse') }}" class="heritage-view-all">
                {{ __('View All') }} <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="heritage-carousel heritage-carousel-autorotate" data-autorotate="5000">
            <button class="heritage-carousel-arrow left" aria-label="{{ __('Previous') }}" data-carousel="collections-track" data-scroll="-320">
                <i class="fas fa-chevron-left"></i>
            </button>

            <div class="heritage-carousel-track" id="collections-track">
                @foreach($curatedCollections as $index => $collection)
                @php
                if (($collection['type'] ?? 'iiif') === 'archival') {
                    $collectionUrl = url('/informationobject/browse') . '?collection=' . $collection['id'];
                } else {
                    $collectionUrl = route('iiif-collection.view', ['id' => $collection['id']]);
                }
                $collectionIcon = ($collection['type'] ?? 'iiif') === 'archival' ? 'fa-archive' : 'fa-layer-group';
                @endphp
                <a href="{{ $collectionUrl }}" class="heritage-collection-card">
                    <div class="heritage-card-images single-image">
                        @if(!empty($collection['thumbnail']))
                        <img class="main-image"
                             src="{{ $collection['thumbnail'] }}"
                             alt="{{ $collection['name'] }}"
                             loading="lazy"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="main-image fallback-gradient" style="background: {{ $placeholderGradients[$index % 6] }}; height: 280px; display: none; align-items: center; justify-content: center;">
                            <i class="fas {{ $collectionIcon }}" style="font-size: 3rem; color: rgba(255,255,255,0.5);"></i>
                        </div>
                        @else
                        <div class="main-image" style="background: {{ $placeholderGradients[$index % 6] }}; height: 280px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas {{ $collectionIcon }}" style="font-size: 3rem; color: rgba(255,255,255,0.5);"></i>
                        </div>
                        @endif
                    </div>
                    <div class="heritage-card-body">
                        <h3 class="heritage-card-title">{{ $collection['name'] ?? 'Untitled Collection' }}</h3>
                        <p class="heritage-card-subtitle">{{ substr($collection['description'] ?? '', 0, 60) }}{{ strlen($collection['description'] ?? '') > 60 ? '...' : '' }}</p>
                        <span class="heritage-card-count">
                            <i class="fas {{ $collectionIcon }} me-1" style="font-size: 0.75em;"></i>
                            {{ __(':count items', ['count' => number_format($collection['item_count'] ?? 0)]) }}
                        </span>
                    </div>
                </a>
                @endforeach
            </div>

            <button class="heritage-carousel-arrow right" aria-label="{{ __('Next') }}" data-carousel="collections-track" data-scroll="320">
                <i class="fas fa-chevron-right"></i>
            </button>

            <!-- Carousel indicators -->
            <div class="heritage-carousel-indicators" id="collections-indicators"></div>
        </div>
    </section>
    @endif

    <!-- ================================================================
         Section 4: Browse by Creator
         ================================================================ -->
    <section class="heritage-creators">
        <div class="heritage-section-header">
            <h2 class="heritage-section-title">{{ __('Browse by Creator') }}</h2>
            <a href="{{ url('/heritage/creators') }}" class="heritage-view-all">
                {{ __('View All') }} <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="heritage-creators-track" id="creators-track">
            @if($creators->count() > 0)
                @foreach($creators as $creator)
                @php
                    $initial = strtoupper(substr($creator->name, 0, 1));
                    $avatarSvg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect fill='%23667eea' width='100' height='100' rx='50'/%3E%3Ctext x='50' y='62' font-size='40' text-anchor='middle' fill='white' font-family='system-ui'%3E{$initial}%3C/text%3E%3C/svg%3E";
                @endphp
                <a href="{{ route('actor.show', ['slug' => $creator->slug]) }}" class="heritage-creator-card">
                    <img class="heritage-creator-avatar"
                         src="{{ $avatarSvg }}"
                         alt="{{ $creator->name }}">
                    <div class="heritage-creator-name">{{ $creator->name }}</div>
                    <div class="heritage-creator-count">{{ __(':count items', ['count' => number_format($creator->item_count)]) }}</div>
                </a>
                @endforeach
            @else
                <p class="text-muted text-center w-100 py-4">{{ __('No creators found') }}</p>
            @endif
        </div>
    </section>

    <!-- ================================================================
         Section 5: Interactive Timeline
         ================================================================ -->
    <section class="heritage-timeline">
        <div class="heritage-section-header">
            <h2 class="heritage-section-title">{{ __('Explore by Time') }}</h2>
            <a href="{{ url('/heritage/timeline') }}" class="heritage-view-all">
                {{ __('Full Timeline') }} <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        @if($timelinePeriods->count() > 0)
        @php $periodCount = $timelinePeriods->count(); @endphp
        <div class="heritage-timeline-bar">
            @foreach($timelinePeriods as $index => $period)
            @php
                $position = $periodCount > 1 ? ($index / ($periodCount - 1)) * 100 : 50;
            @endphp
            <a href="{{ url('/heritage/timeline') }}?period_id={{ $period->id }}"
               class="heritage-timeline-marker"
               style="left: {{ $position }}%;"
               title="{{ $period->name }}">
                <div class="heritage-timeline-label">
                    <span class="heritage-period-name">{{ $period->short_name ?? $period->name }}</span>
                    <span class="heritage-period-years">{{ $period->year_label ?? '' }}</span>
                </div>
            </a>
            @endforeach
        </div>
        @endif
    </section>

    <!-- ================================================================
         Section 6: Recently Added (Masonry Grid)
         ================================================================ -->
    @if(($config->show_recent_additions ?? 1))
    <section class="heritage-recent">
        <div class="heritage-section-header">
            <h2 class="heritage-section-title">{{ __('Recently Added') }}</h2>
            <a href="{{ url('/heritage/search') }}?sort=recent" class="heritage-view-all">
                {{ __('View All') }} <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="heritage-masonry">
            @if($recentItems->count() > 0)
                @foreach($recentItems as $item)
                @php
                    $thumbPath = null;
                    if (!empty($item->thumb_child_path) && !empty($item->thumb_child_name)) {
                        $thumbPath = rtrim($item->thumb_child_path, '/') . '/' . $item->thumb_child_name;
                    } elseif (!empty($item->image_path) && !empty($item->image_name)) {
                        $mime = $item->mime_type ?? '';
                        if (str_starts_with($mime, 'image/') || str_starts_with($mime, 'application/pdf')) {
                            $basePath = $item->image_path;
                            $basename = pathinfo($item->image_name, PATHINFO_FILENAME);
                            $candidate = $basePath . $basename . '_142.jpg';
                            $rootDir = config('heratio.uploads_path', '/usr/share/nginx/archive');
                            if (file_exists($rootDir . $candidate)) {
                                $thumbPath = $candidate;
                            }
                        }
                    }
                @endphp
                @if($thumbPath)
                <a href="{{ route('informationobject.show', ['slug' => $item->slug]) }}" class="heritage-masonry-item">
                    {{-- Tall images (book spines) are kept to a sensible height in the masonry. --}}
                    <img src="{{ $thumbPath }}" style="max-height:260px;object-fit:cover;"
                         alt="{{ $item->title ?? 'Item' }}"
                         onerror="this.parentElement.style.display='none';">
                    <div class="heritage-masonry-overlay">
                        <h4 class="heritage-masonry-title">{{ $item->title ?? 'Untitled' }}</h4>
                    </div>
                </a>
                @endif
                @endforeach
            @else
                <p class="text-muted text-center w-100 py-4" style="column-span: all;">{{ __('No recent items with images found') }}</p>
            @endif
        </div>
    </section>
    @endif

    <!-- ================================================================
         Section 7: Help Us Improve (Contributions CTA)
         ================================================================ -->
    @if($config->show_community_activity ?? 1)
    <section class="heritage-contribute">
        <div class="heritage-contribute-inner">
            <h2 class="heritage-contribute-title">{{ __('Help Us Preserve History') }}</h2>
            <p class="heritage-contribute-subtitle">
                {{ __('Join our community of contributors helping to document and preserve our shared heritage.') }}
            </p>

            <div class="heritage-cta-cards">
                <div class="heritage-cta-card">
                    <div class="heritage-cta-icon"><i class="fas fa-file-alt"></i></div>
                    <h3 class="heritage-cta-title">{{ __('Transcribe') }}</h3>
                    <p class="heritage-cta-description">{{ __('Help make handwritten documents searchable by transcribing them.') }}</p>
                    <a href="{{ route('heritage.contribute') }}" class="heritage-cta-button">{{ __('Start Transcribing') }}</a>
                </div>

                <div class="heritage-cta-card">
                    <div class="heritage-cta-icon"><i class="fas fa-id-badge"></i></div>
                    <h3 class="heritage-cta-title">{{ __('Identify') }}</h3>
                    <p class="heritage-cta-description">{{ __('Help identify people, places, and objects in historical photographs.') }}</p>
                    <a href="{{ route('heritage.contribute') }}" class="heritage-cta-button">{{ __('Help Identify') }}</a>
                </div>

                <div class="heritage-cta-card">
                    <div class="heritage-cta-icon"><i class="fas fa-book"></i></div>
                    <h3 class="heritage-cta-title">{{ __('Add Context') }}</h3>
                    <p class="heritage-cta-description">{{ __('Share your knowledge about local history and personal memories.') }}</p>
                    <a href="{{ route('heritage.contribute') }}" class="heritage-cta-button">{{ __('Share Stories') }}</a>
                </div>
            </div>

            <!-- Leaderboard -->
            <div class="heritage-leaderboard">
                <h4 class="heritage-leaderboard-title">{{ __('Top Contributors') }}</h4>
                <div class="heritage-leaderboard-row">
                    @if($topContributors->count() > 0)
                        @foreach($topContributors as $contributor)
                        <div class="heritage-leaderboard-item">
                            <img class="heritage-leaderboard-avatar"
                                 src="{{ $contributor->avatar_url ?? '' }}"
                                 alt=""
                                 onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 40 40%22><rect fill=%22%23fff3%22 width=%2240%22 height=%2240%22 rx=%2220%22/></svg>';">
                            <div>
                                <div class="heritage-leaderboard-name">{{ $contributor->display_name }}</div>
                                <div class="heritage-leaderboard-points">{{ __(':count points', ['count' => number_format($contributor->points)]) }}</div>
                            </div>
                        </div>
                        @endforeach
                    @else
                        <p style="opacity: 0.8; font-size: 0.875rem;">{{ __('Be the first to contribute!') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- ================================================================
         Section 8: Footer
         ================================================================ -->
    <footer class="heritage-footer">
        <div class="heritage-footer-inner">
            <div class="heritage-footer-links">
                <a href="{{ url('/about') }}">{{ __('About') }}</a>
                <a href="{{ url('/contact') }}">{{ __('Contact') }}</a>
                <a href="{{ url('/privacy') }}">{{ __('Privacy') }}</a>
                <a href="{{ url('/terms') }}">{{ __('Terms') }}</a>
            </div>
            <div class="heritage-footer-copyright">
                {{ __('© :year :site. All rights reserved.', ['year' => date('Y'), 'site' => $themeData['siteTitle'] ?? config('app.name', 'Heratio')]) }}
            </div>
        </div>
    </footer>

</div>
@endsection

@section('after-content')
<script>
// Add body class for CSS targeting
document.body.classList.add('heritage-landing-page');

// Carousel scroll function
function scrollCarousel(trackId, amount) {
    const track = document.getElementById(trackId);
    if (track) {
        track.scrollBy({ left: amount, behavior: 'smooth' });
    }
}

// Attach carousel button event listeners
document.querySelectorAll('.heritage-carousel-arrow').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var trackId = this.getAttribute('data-carousel');
        var amount = parseInt(this.getAttribute('data-scroll'), 10);
        scrollCarousel(trackId, amount);
    });
});

// Hero image rotation
(function() {
    const backgrounds = document.querySelectorAll('.heritage-hero-bg');
    if (backgrounds.length <= 1) return;

    let currentIndex = 0;

    function rotateHero() {
        const current = backgrounds[currentIndex];
        const duration = (parseInt(current.dataset.duration) || 8) * 1000;

        setTimeout(function() {
            current.classList.remove('active');
            currentIndex = (currentIndex + 1) % backgrounds.length;
            backgrounds[currentIndex].classList.add('active');
            document.querySelectorAll('.heritage-hero-caption').forEach(function(c) {
                c.classList.toggle('active', c.dataset.caption === String(currentIndex));
            });
            rotateHero();
        }, duration);
    }

    rotateHero();
})();

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth' });
        }
    });
});

// Auto-rotating carousel for collections
(function() {
    const carousels = document.querySelectorAll('.heritage-carousel-autorotate');

    carousels.forEach(function(carousel) {
        const track = carousel.querySelector('.heritage-carousel-track');
        const indicatorsContainer = carousel.querySelector('.heritage-carousel-indicators');
        if (!track) return;

        const cards = track.querySelectorAll('.heritage-collection-card');
        if (cards.length === 0) return;

        const autorotateDelay = parseInt(carousel.dataset.autorotate) || 5000;
        // the real step between cards: it is narrower on a phone
        const cardWidth = cards.length > 1 ? cards[1].offsetLeft - cards[0].offsetLeft : 320;
        let currentPosition = 0;
        let autorotateInterval = null;
        let isPaused = false;

        const trackWidth = track.offsetWidth;
        const visibleCards = Math.max(1, Math.floor((trackWidth + 24) / cardWidth)); // 24: no gap after the last card
        const totalPositions = Math.max(1, cards.length - visibleCards + 1);

        if (indicatorsContainer && totalPositions > 1) {
            for (let i = 0; i < totalPositions; i++) {
                const dot = document.createElement('button');
                dot.className = 'heritage-carousel-dot' + (i === 0 ? ' active' : '');
                dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
                dot.addEventListener('click', function() {
                    goToPosition(i);
                    resetAutorotate();
                });
                indicatorsContainer.appendChild(dot);
            }
        }

        function updateIndicators() {
            if (!indicatorsContainer) return;
            const dots = indicatorsContainer.querySelectorAll('.heritage-carousel-dot');
            dots.forEach(function(dot, index) {
                dot.classList.toggle('active', index === currentPosition);
            });
        }

        function goToPosition(position) {
            currentPosition = position;
            const scrollAmount = position * cardWidth;
            track.scrollTo({ left: scrollAmount, behavior: 'smooth' });
            updateIndicators();
        }

        function nextPosition() {
            if (isPaused) return;
            currentPosition = (currentPosition + 1) % totalPositions;
            goToPosition(currentPosition);
        }

        function startAutorotate() {
            if (totalPositions <= 1) return;
            autorotateInterval = setInterval(nextPosition, autorotateDelay);
        }

        function resetAutorotate() {
            clearInterval(autorotateInterval);
            startAutorotate();
        }

        carousel.addEventListener('mouseenter', function() {
            isPaused = true;
        });

        carousel.addEventListener('mouseleave', function() {
            isPaused = false;
        });

        carousel.addEventListener('focusin', function() {
            isPaused = true;
        });

        carousel.addEventListener('focusout', function() {
            isPaused = false;
        });

        track.addEventListener('scroll', function() {
            const newPosition = Math.round(track.scrollLeft / cardWidth);
            if (newPosition !== currentPosition && newPosition >= 0 && newPosition < totalPositions) {
                currentPosition = newPosition;
                updateIndicators();
            }
        });

        startAutorotate();
    });
})();
</script>
@endsection

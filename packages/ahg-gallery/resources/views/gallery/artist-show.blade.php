@extends('theme::layouts.1col')

@section('title', $artist->display_name ?? 'Artist')
@section('body-class', 'view gallery-artist')

@section('content')

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  <div class="multiline-header d-flex align-items-center mb-3">
    <i class="fas fa-3x fa-user me-3" aria-hidden="true"></i>
    <div class="d-flex flex-column">
      <h1 class="mb-0">{{ $artist->display_name }}</h1>
      @if($artist->nationality || $artist->artist_type)
        <span class="small text-muted">
          @if($artist->artist_type){{ __($artist->artist_type_label) }}@endif
          @if($artist->artist_type && $artist->nationality) - @endif
          @if($artist->nationality){{ $artist->nationality }}@endif
        </span>
      @endif
    </div>
  </div>

  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('gallery.browse') }}">{{ __('Gallery') }}</a></li>
      <li class="breadcrumb-item"><a href="{{ route('gallery.artists') }}">{{ __('Artists') }}</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ $artist->display_name }}</li>
    </ol>
  </nav>

  <div class="row">
    <div class="col-md-8">

      {{-- Biographical Information --}}
      <section class="mb-4">
        <h2 class="fs-5 border-bottom pb-2">{{ __('Biographical information') }}</h2>
        <div class="field-list">
          @if($artist->display_name)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Display name') }}</div>
              <div class="col-sm-8">{{ $artist->display_name }}</div>
            </div>
          @endif
          @if($artist->actor ?? null)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Authority record') }}</div>
              <div class="col-sm-8"><a href="{{ url('/actor/'.$artist->actor->slug) }}" id="artist-authority-link">{{ $artist->actor->name ?: $artist->actor->slug }}</a></div>
            </div>
          @endif
          @if($artist->sort_name && $artist->sort_name !== $artist->display_name)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Sort name') }}</div>
              <div class="col-sm-8">{{ $artist->sort_name }}</div>
            </div>
          @endif
          @if($artist->birth_date)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Birth date') }}</div>
              <div class="col-sm-8">{{ $artist->birth_date }}</div>
            </div>
          @endif
          @if($artist->birth_place)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Birth place') }}</div>
              <div class="col-sm-8">{{ $artist->birth_place }}</div>
            </div>
          @endif
          @if($artist->death_date)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Death date') }}</div>
              <div class="col-sm-8">{{ $artist->death_date }}</div>
            </div>
          @endif
          @if($artist->death_place)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Death place') }}</div>
              <div class="col-sm-8">{{ $artist->death_place }}</div>
            </div>
          @endif
          @if($artist->nationality)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Nationality') }}</div>
              <div class="col-sm-8">{{ $artist->nationality }}</div>
            </div>
          @endif
          @if($artist->active_period)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Active period') }}</div>
              <div class="col-sm-8">{{ $artist->active_period }}</div>
            </div>
          @endif
        </div>
      </section>

      {{-- Artistic Practice --}}
      @if($artist->artist_type || $artist->medium_specialty || $artist->movement_style)
        <section class="mb-4">
          <h2 class="fs-5 border-bottom pb-2">{{ __('Artistic practice') }}</h2>
          <div class="field-list">
            @if($artist->artist_type)
              <div class="row mb-1">
                <div class="col-sm-4 fw-bold">{{ __('Artist type') }}</div>
                <div class="col-sm-8">{{ __($artist->artist_type_label) }}</div>
              </div>
            @endif
            @if($artist->medium_specialty)
              <div class="row mb-1">
                <div class="col-sm-4 fw-bold">{{ __('Medium / Specialty') }}</div>
                <div class="col-sm-8">{{ $artist->medium_specialty }}</div>
              </div>
            @endif
            @if($artist->movement_style)
              <div class="row mb-1">
                <div class="col-sm-4 fw-bold">{{ __('Movement / Style') }}</div>
                <div class="col-sm-8">{{ $artist->movement_style }}</div>
              </div>
            @endif
          </div>
        </section>
      @endif

      {{-- Representation --}}
      @if($artist->represented)
        <section class="mb-4">
          <h2 class="fs-5 border-bottom pb-2">{{ __('Representation') }}</h2>
          <div class="field-list">
            {{-- represented is a yes/no flag (tinyint); it printed as "1". --}}
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Represented by the gallery') }}</div>
              <div class="col-sm-8">{{ __('Yes') }}</div>
            </div>
            @if($artist->representation_start ?? null)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Representation start') }}</div>
              <div class="col-sm-8">{{ $artist->representation_start }}</div>
            </div>
            @endif
            @if($artist->representation_end ?? null)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Representation end') }}</div>
              <div class="col-sm-8">{{ $artist->representation_end }}</div>
            </div>
            @endif
            @if($artist->representation_terms ?? null)
            <div class="row mb-1">
              <div class="col-sm-4 fw-bold">{{ __('Representation terms') }}</div>
              <div class="col-sm-8">{!! nl2br(e($artist->representation_terms)) !!}</div>
            </div>
            @endif
          </div>
        </section>
      @endif

      {{-- Biography --}}
      @if($artist->biography)
        <section class="mb-4">
          <h2 class="fs-5 border-bottom pb-2">{{ __('Biography') }}</h2>
          <div>{!! nl2br(e($artist->biography)) !!}</div>
        </section>
      @endif

      {{-- Artist Statement --}}
      @if($artist->artist_statement)
        <section class="mb-4">
          <h2 class="fs-5 border-bottom pb-2">{{ __('Artist statement') }}</h2>
          <div>{!! nl2br(e($artist->artist_statement)) !!}</div>
        </section>
      @endif

      {{-- CV --}}
      @if($artist->cv)
        <section class="mb-4">
          <h2 class="fs-5 border-bottom pb-2">{{ __('Curriculum Vitae') }}</h2>
          <div>{!! nl2br(e($artist->cv)) !!}</div>
        </section>
      @endif

      {{-- Artworks by this artist --}}
      @if(isset($artist->artworks) && $artist->artworks->isNotEmpty())
        <section class="mb-4">
          <h2 class="fs-5 border-bottom pb-2">{{ __('Artworks (:value1)', ['value1' => $artist->artworks->count()]) }}</h2>
          <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">
            @foreach($artist->artworks as $aw)
              <div class="col">
                <div class="card h-100">
                  <div class="card-body p-2">
                    <h6 class="card-title mb-1">
                      <a href="{{ route('gallery.show', $aw->slug) }}">{{ $aw->title ?: '[Untitled]' }}</a>
                    </h6>
                    @if($aw->work_type)
                      <span class="badge bg-secondary">{{ $aw->work_type }}</span>
                    @endif
                    @if($aw->creation_date_display)
                      <small class="text-muted d-block">{{ $aw->creation_date_display }}</small>
                    @endif
                    @if($aw->materials)
                      <small class="text-muted d-block">{{ $aw->materials }}</small>
                    @endif
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </section>
      @endif

      {{-- Notes: internal, staff only (the form says they are not displayed publicly). --}}
      @if($artist->notes && auth()->check())
        <section class="mb-4">
          <h2 class="fs-5 border-bottom pb-2">{{ __('Notes') }}</h2>
          <div>{!! nl2br(e($artist->notes)) !!}</div>
        </section>
      @endif

    </div>

    <div class="col-md-4">
      {{-- Contact information --}}
      @if($artist->email || $artist->phone || $artist->website || $artist->studio_address)
        <div class="card mb-3">
          <div class="card-header fw-bold">
            <i class="fas fa-address-card me-1"></i> {{ __('Contact') }}
          </div>
          <div class="list-group list-group-flush">
            @if($artist->email)
              <div class="list-group-item small">
                <i class="fas fa-envelope me-1"></i>
                <a href="mailto:{{ $artist->email }}">{{ $artist->email }}</a>
              </div>
            @endif
            @if($artist->phone)
              <div class="list-group-item small">
                <i class="fas fa-phone me-1"></i> {{ $artist->phone }}
              </div>
            @endif
            @if($artist->website)
              <div class="list-group-item small">
                <i class="fas fa-globe me-1"></i>
                <a href="{{ preg_match('#^https?://#i', $artist->website) ? $artist->website : 'https://'.$artist->website }}" target="_blank" rel="noopener">{{ $artist->website }}</a>
              </div>
            @endif
            @if($artist->studio_address)
              <div class="list-group-item small">
                <i class="fas fa-map-marker-alt me-1"></i> {{ $artist->studio_address }}
              </div>
            @endif
          </div>
        </div>
      @endif

      {{-- Social media --}}
      @if($artist->instagram || $artist->twitter || $artist->facebook)
        <div class="card mb-3">
          <div class="card-header fw-bold">
            <i class="fas fa-share-alt me-1"></i> {{ __('Social media') }}
          </div>
          <div class="list-group list-group-flush">
            @if($artist->instagram)
              <div class="list-group-item small">
                <i class="fab fa-instagram me-1"></i>
                <a href="https://instagram.com/{{ ltrim($artist->instagram, '@') }}" target="_blank" rel="noopener">{{ $artist->instagram }}</a>
              </div>
            @endif
            @if($artist->twitter)
              <div class="list-group-item small">
                <i class="fab fa-twitter me-1"></i>
                <a href="https://twitter.com/{{ ltrim($artist->twitter, '@') }}" target="_blank" rel="noopener">{{ $artist->twitter }}</a>
              </div>
            @endif
            @if($artist->facebook)
              <div class="list-group-item small">
                <i class="fab fa-facebook me-1"></i>
                <a href="{{ preg_match('#^https?://#i', $artist->facebook) ? $artist->facebook : 'https://'.$artist->facebook }}" target="_blank" rel="noopener">{{ $artist->facebook }}</a>
              </div>
            @endif
          </div>
        </div>
      @endif

      {{-- Status --}}
      <div class="card mb-3">
        <div class="card-header fw-bold">
          <i class="fas fa-info-circle me-1"></i> {{ __('Status') }}
        </div>
        <div class="card-body p-2">
          <span class="badge {{ $artist->is_active ? 'bg-success' : 'bg-secondary' }}">
            {{ $artist->is_active ? __('Active') : __('Inactive') }}
          </span>
          @if($artist->created_at)
            <small class="text-muted d-block mt-1">{{ __('Created: :value1', ['value1' => \Carbon\Carbon::parse($artist->created_at)->format('Y-m-d')]) }}</small>
          @endif
          @if($artist->updated_at)
            <small class="text-muted d-block">{{ __('Updated: :value1', ['value1' => \Carbon\Carbon::parse($artist->updated_at)->format('Y-m-d')]) }}</small>
          @endif
        </div>
      </div>
    </div>
  </div>

  @if(\AhgCore\Services\AclService::check(null, 'update'))
    <section class="actions mb-3">
      <ul class="actions mb-1 nav gap-2">
        <li><a href="{{ route('gallery.artists.edit', $artist->id) }}" class="btn atom-btn-outline-light">{{ __('Edit') }}</a></li>
      </ul>
    </section>
  @endif
@endsection

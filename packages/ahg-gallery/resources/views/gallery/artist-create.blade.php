@extends('theme::layouts.1col')

@section('title', 'Add gallery artist')
@section('body-class', 'create gallery-artist')

@section('content')
  <h1>{{ __('Add gallery artist') }}</h1>

  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('gallery.browse') }}">{{ __('Gallery') }}</a></li>
      <li class="breadcrumb-item"><a href="{{ route('gallery.artists') }}">{{ __('Artists') }}</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ __('Add new') }}</li>
    </ol>
  </nav>

  @if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('gallery.artists.store') }}" autocomplete="off">
    @csrf

    {{-- ===== Identity ===== --}}
    <fieldset class="mb-4">
      <legend class="fs-5 border-bottom pb-2">{{ __('Identity') }}</legend>

      <div class="mb-3">
        <label for="display_name" class="form-label">{{ __('Display name') }} <span class="text-danger">*</span> <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
        <input type="text" class="form-control @error('display_name') is-invalid @enderror" id="display_name" name="display_name" autocomplete="off"
               value="{{ old('display_name') }}" required>
        @error('display_name')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text text-muted small">{{ __('The name of the artist as it should appear in displays and labels (e.g. "Claude Monet" or "Banksy").') }}</div>
      </div>

      <div class="mb-3">
        <label for="sort_name" class="form-label">{{ __('Sort name') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" class="form-control" id="sort_name" name="sort_name"
               value="{{ old('sort_name') }}">
        <div class="form-text text-muted small">{{ __('The name used for alphabetical sorting, typically in inverted form (e.g. "Monet, Claude"). If left blank, the display name will be used.') }}</div>
      </div>

      <div class="mb-3">
        <label for="actor_id" class="form-label">{{ __('Linked authority record (ID)') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="number" class="form-control" id="actor_id" name="actor_id"
               value="{{ old('actor_id') }}">
        <div class="form-text text-muted small">{{ __('Optional numeric ID of an existing authority record to link this artist to the broader archival authority system.') }}</div>
      </div>
    </fieldset>

    {{-- ===== Biographical ===== --}}
    <fieldset class="mb-4">
      <legend class="fs-5 border-bottom pb-2">{{ __('Biographical information') }}</legend>

      <div class="row">
        <div class="col-md-6">
          <div class="mb-3">
            <label for="birth_date" class="form-label">{{ __('Birth date') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control" id="birth_date" name="birth_date"
                   value="{{ old('birth_date') }}">
            <div class="form-text text-muted small">{{ __('The artist\'s date of birth. Use ISO format (YYYY-MM-DD) or free text (e.g. "1840", "ca. 1900").') }}</div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="mb-3">
            <label for="birth_place" class="form-label">{{ __('Birth place') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control" id="birth_place" name="birth_place"
                   value="{{ old('birth_place') }}">
            <div class="form-text text-muted small">{{ __('The place where the artist was born (e.g. "Paris, France").') }}</div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-6">
          <div class="mb-3">
            <label for="death_date" class="form-label">{{ __('Death date') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control" id="death_date" name="death_date"
                   value="{{ old('death_date') }}">
            <div class="form-text text-muted small">{{ __('The artist\'s date of death. Leave blank if the artist is still living.') }}</div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="mb-3">
            <label for="death_place" class="form-label">{{ __('Death place') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control" id="death_place" name="death_place"
                   value="{{ old('death_place') }}">
            <div class="form-text text-muted small">{{ __('The place where the artist died.') }}</div>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label for="nationality" class="form-label">{{ __('Nationality') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" class="form-control" id="nationality" name="nationality"
               value="{{ old('nationality') }}">
        <div class="form-text text-muted small">{{ __('The nationality or cultural affiliation of the artist (e.g. "French", "South African", "Japanese-American").') }}</div>
      </div>

      <div class="mb-3">
        <label for="active_period" class="form-label">{{ __('Active period') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" class="form-control" id="active_period" name="active_period"
               value="{{ old('active_period') }}">
        <div class="form-text text-muted small">{{ __('The period during which the artist was professionally active (e.g. "1960-1995", "1980s-present").') }}</div>
      </div>
    </fieldset>

    {{-- ===== Artistic Practice ===== --}}
    <fieldset class="mb-4">
      <legend class="fs-5 border-bottom pb-2">{{ __('Artistic practice') }}</legend>

      <div class="mb-3">
        <label for="artist_type" class="form-label">{{ __('Artist type') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <select class="form-select" id="artist_type" name="artist_type">
          <option value="">{{ __('-- Select --') }}</option>
          @foreach($artistTypes as $at)
            <option value="{{ $at }}" @selected(old('artist_type') == $at)>{{ $at }}</option>
          @endforeach
        </select>
        <div class="form-text text-muted small">{{ __('The primary classification of this artist based on their practice.') }}</div>
      </div>

      <div class="mb-3">
        <label for="medium_specialty" class="form-label">{{ __('Medium / Specialty') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" class="form-control" id="medium_specialty" name="medium_specialty"
               value="{{ old('medium_specialty') }}">
        <div class="form-text text-muted small">{{ __('The primary medium or artistic specialty (e.g. "Oil painting", "Bronze sculpture", "Digital photography").') }}</div>
      </div>

      <div class="mb-3">
        <label for="movement_style" class="form-label">{{ __('Movement / Style') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" class="form-control" id="movement_style" name="movement_style"
               value="{{ old('movement_style') }}">
        <div class="form-text text-muted small">{{ __('The art movement or style associated with the artist (e.g. "Impressionism", "Abstract Expressionism", "Contemporary").') }}</div>
      </div>

      <div class="mb-3">
        <label for="represented" class="form-label">{{ __('Represented by the gallery') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        {{-- The column is a yes/no flag; free text here could not be saved. --}}
        <select class="form-select" id="represented" name="represented">
          <option value="0" @selected(old('represented') !== '1')>{{ __('No') }}</option>
          <option value="1" @selected(old('represented') === '1')>{{ __('Yes') }}</option>
        </select>
        <div class="form-text text-muted small">{{ __('Whether this gallery represents the artist commercially.') }}</div>
      </div>
    </fieldset>

    {{-- ===== Biography / Statement / CV ===== --}}
    <fieldset class="mb-4">
      <legend class="fs-5 border-bottom pb-2">{{ __('Biography / Statement / CV') }}</legend>

      <div class="mb-3">
        <label for="biography" class="form-label">{{ __('Biography') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <textarea class="form-control" id="biography" name="biography" rows="5">{{ old('biography') }}</textarea>
        <div class="form-text text-muted small">{{ __('A narrative biography of the artist including education, career highlights, awards, and significant exhibitions.') }}</div>
      </div>

      <div class="mb-3">
        <label for="artist_statement" class="form-label">{{ __('Artist statement') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <textarea class="form-control" id="artist_statement" name="artist_statement" rows="4">{{ old('artist_statement') }}</textarea>
        <div class="form-text text-muted small">{{ __('The artist\'s own statement about their work, practice, or creative philosophy.') }}</div>
      </div>

      <div class="mb-3">
        <label for="cv" class="form-label">{{ __('Curriculum Vitae') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <textarea class="form-control" id="cv" name="cv" rows="5">{{ old('cv') }}</textarea>
        <div class="form-text text-muted small">{{ __('The artist\'s CV including education, exhibitions (solo and group), collections, publications, awards, and residencies.') }}</div>
      </div>
    </fieldset>

    {{-- ===== Contact Information ===== --}}
    <fieldset class="mb-4">
      <legend class="fs-5 border-bottom pb-2">{{ __('Contact information') }}</legend>

      <div class="row">
        <div class="col-md-6">
          <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                   value="{{ old('email') }}">
            @error('email')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text text-muted small">{{ __('The artist\'s contact email address.') }}</div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="mb-3">
            <label for="phone" class="form-label">{{ __('Phone') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control" id="phone" name="phone"
                   value="{{ old('phone') }}">
            <div class="form-text text-muted small">{{ __('The artist\'s contact phone number.') }}</div>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label for="website" class="form-label">{{ __('Website') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" class="form-control" id="website" name="website"
               value="{{ old('website') }}">
        <div class="form-text text-muted small">{{ __('The artist\'s personal website URL (e.g. "https://www.artistname.com").') }}</div>
      </div>

      <div class="mb-3">
        <label for="studio_address" class="form-label">{{ __('Studio address') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" class="form-control" id="studio_address" name="studio_address"
               value="{{ old('studio_address') }}">
        <div class="form-text text-muted small">{{ __('The physical address of the artist\'s studio or workspace.') }}</div>
      </div>
    </fieldset>

    {{-- ===== Social Media ===== --}}
    <fieldset class="mb-4">
      <legend class="fs-5 border-bottom pb-2">{{ __('Social media') }}</legend>

      <div class="row">
        <div class="col-md-4">
          <div class="mb-3">
            <label for="instagram" class="form-label">{{ __('Instagram') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control" id="instagram" name="instagram"
                   value="{{ old('instagram') }}" placeholder="{{ __('@handle') }}">
            <div class="form-text text-muted small">{{ __('The artist\'s Instagram handle (e.g. "') }}@artistname").</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="mb-3">
            <label for="twitter" class="form-label">{{ __('Twitter / X') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control" id="twitter" name="twitter"
                   value="{{ old('twitter') }}" placeholder="{{ __('@handle') }}">
            <div class="form-text text-muted small">{{ __('The artist\'s Twitter/X handle.') }}</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="mb-3">
            <label for="facebook" class="form-label">{{ __('Facebook') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="text" class="form-control" id="facebook" name="facebook"
                   value="{{ old('facebook') }}">
            <div class="form-text text-muted small">{{ __('The artist\'s Facebook page URL.') }}</div>
          </div>
        </div>
      </div>
    </fieldset>

    {{-- ===== Notes / Status ===== --}}
    <fieldset class="mb-4">
      <legend class="fs-5 border-bottom pb-2">{{ __('Notes / Status') }}</legend>

      <div class="mb-3">
        <label for="notes" class="form-label">{{ __('Notes') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
        <div class="form-text text-muted small">{{ __('Internal notes about the artist for staff use. These notes are not displayed publicly.') }}</div>
      </div>

      <div class="mb-3 form-check">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1"
               @checked(old('is_active', 1))>
        <label class="form-check-label" for="is_active">{{ __('Active') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <div class="form-text text-muted small">{{ __('Uncheck to mark this artist as inactive. Inactive artists will not appear in public browse listings.') }}</div>
      </div>
    </fieldset>

    {{-- ===== Form actions ===== --}}
    <section class="actions mb-3">
      <ul class="actions mb-1 nav gap-2">
        <li><a href="{{ route('gallery.artists') }}" class="btn atom-btn-outline-light" role="button">{{ __('Cancel') }}</a></li>
        <li><input class="btn atom-btn-outline-success" type="submit" value="{{ __('Create') }}"></li>
      </ul>
    </section>
  </form>
@endsection

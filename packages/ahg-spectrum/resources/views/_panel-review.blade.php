{{-- Collections review (heratio#1827): reviews held on this record, and this object's outcome in reviews held elsewhere. --}}
@php
    $R = \AhgSpectrum\Services\CollectionReviewService::class;
    $reviews = $R::forRecord($oid);
    $outcomes = $R::outcomesFor($oid)->where('review_id', '!=', null)->reject(fn ($o) => $reviews->pluck('id')->contains($o->review_id));
    $statuses = $R::statuses();
    $actions = $R::actions();
    $editing = (string) old('_form');
@endphp
@if ($outcomes->isNotEmpty())
<div class="alert alert-secondary py-2">
    <strong>{{ __('This object in other reviews') }}</strong>
    <ul class="mb-0 mt-1">@foreach ($outcomes as $o)
        <li>{{ $o->review_reference }} ({{ $o->review_date }}, <a href="{{ route('ahgspectrum.workflow', ['slug' => $o->review_slug, 'procedure_type' => 'collections_review']) }}#procedure-action">{{ $o->held_on }}</a>):
            {{ $o->score ? __('score :s of :max', ['s' => $o->score, 'max' => $R::MAX_SCORE]) : __('not scored yet') }}@if ($o->recommended_action) - {{ __($actions[$o->recommended_action] ?? $o->recommended_action) }}@endif</li>
    @endforeach</ul>
</div>
@endif

<form method="post" action="{{ route('ahgspectrum.action.review', $resource->slug) }}" class="row g-3">
    @csrf
    <input type="hidden" name="_form" value="new">
    <div class="col-md-6">
        <label class="form-label" for="review_title">{{ __('Review title') }} *</label>
        <input type="text" name="title" id="review_title" class="form-control" maxlength="255" required value="{{ old('_form') === 'new' ? old('title') : '' }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="review_reviewer">{{ __('Reviewer') }} *</label>
        <input type="text" name="reviewer" id="review_reviewer" class="form-control" maxlength="255" required value="{{ old('_form') === 'new' ? old('reviewer') : '' }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="review_date">{{ __('Review date') }} *</label>
        <input type="date" name="review_date" id="review_date" class="form-control" required value="{{ old('_form') === 'new' ? old('review_date', $today) : $today }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="review_criteria">{{ __('Criteria') }} *</label>
        <textarea name="criteria" id="review_criteria" class="form-control" rows="3" maxlength="20000" required placeholder="{{ __('e.g. relevance to the collecting policy, condition, documentation, duplication') }}">{{ old('_form') === 'new' ? old('criteria') : '' }}</textarea>
        <div class="form-text">{{ __('Each object is scored 1 (low) to :max (high) against these criteria.', ['max' => $R::MAX_SCORE]) }}</div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="review_objects">{{ __('Objects to review') }}</label>
        <textarea name="objects" id="review_objects" class="form-control" rows="3" maxlength="20000" placeholder="{{ __('Identifiers, separated by commas or one per line') }}">{{ old('_form') === 'new' ? old('objects') : '' }}</textarea>
        <div class="form-check mt-1">
            <input type="checkbox" name="include_this" value="1" id="review_include_this" class="form-check-input" @checked(old('_form') !== 'new' || old('include_this'))>
            <label class="form-check-label" for="review_include_this">{{ __('Include this record') }}</label>
        </div>
    </div>
    @include('spectrum::_procedure-action-submit', ['label' => __('Start review'), 'icon' => 'fa-clipboard-list'])
</form>

@foreach ($reviews as $rv)
@php $key = 'review-'.$rv->id; $mine = $editing === $key; $v = fn ($f, $d = null) => $mine ? old($f, $d) : ($rv->{$f} ?? $d); @endphp
<div class="card mt-4" id="{{ $key }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><strong>{{ $rv->review_reference }}</strong> - {{ $rv->title }}</span>
        <span class="badge {{ $rv->status === $R::CLOSED ? 'bg-secondary' : 'bg-info text-dark' }}">{{ __($statuses[$rv->status] ?? $rv->status) }}</span>
    </div>
    <div class="card-body">
        <form method="post" action="{{ route('ahgspectrum.action.review.findings', [$resource->slug, $rv->id]) }}" class="row g-3">
            @csrf
            <input type="hidden" name="_form" value="{{ $key }}">
            <div class="col-md-5"><label class="form-label" for="{{ $key }}_title">{{ __('Review title') }} *</label><input type="text" name="title" id="{{ $key }}_title" class="form-control" maxlength="255" required value="{{ $v('title') }}"></div>
            <div class="col-md-3"><label class="form-label" for="{{ $key }}_reviewer">{{ __('Reviewer') }} *</label><input type="text" name="reviewer" id="{{ $key }}_reviewer" class="form-control" maxlength="255" required value="{{ $v('reviewer') }}"></div>
            <div class="col-md-2"><label class="form-label" for="{{ $key }}_date">{{ __('Review date') }} *</label><input type="date" name="review_date" id="{{ $key }}_date" class="form-control" required value="{{ $v('review_date') }}"></div>
            <div class="col-md-2"><label class="form-label" for="{{ $key }}_status">{{ __('Status') }} *</label>
                <select name="status" id="{{ $key }}_status" class="form-select" required>@foreach ($statuses as $code => $text)<option value="{{ $code }}" @selected((string) $v('status') === (string) $code)>{{ __($text) }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="{{ $key }}_criteria">{{ __('Criteria') }} *</label><textarea name="criteria" id="{{ $key }}_criteria" class="form-control" rows="2" maxlength="20000" required>{{ $v('criteria') }}</textarea></div>
            <div class="col-md-6"><label class="form-label" for="{{ $key }}_summary">{{ __('Findings summary') }}</label><textarea name="summary" id="{{ $key }}_summary" class="form-control" rows="2" maxlength="20000">{{ $v('summary') }}</textarea></div>
            <div class="col-12">
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>{{ __('Object') }}</th><th style="width:7rem">{{ __('Score') }}</th><th style="width:12rem">{{ __('Recommended action') }}</th><th>{{ __('Note') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($rv->items as $it)
                        <tr>
                            <td>@if ($it->slug)<a href="{{ route('ahgspectrum.workflow', ['slug' => $it->slug, 'procedure_type' => 'collections_review']) }}">{{ $it->identifier ?: $it->title }}</a>@else{{ $it->identifier }}@endif<div class="small text-muted">{{ \Illuminate\Support\Str::limit((string) $it->title, 60) }}</div></td>
                            <td><select name="items[{{ $it->id }}][score]" class="form-select form-select-sm" aria-label="{{ __('Score') }}"><option value="">-</option>@for ($s = 1; $s <= $R::MAX_SCORE; $s++)<option value="{{ $s }}" @selected((string) ($mine ? old('items.'.$it->id.'.score') : $it->score) === (string) $s)>{{ $s }}</option>@endfor</select></td>
                            <td><select name="items[{{ $it->id }}][recommended_action]" class="form-select form-select-sm" aria-label="{{ __('Recommended action') }}"><option value="">-</option>@foreach ($actions as $code => $text)<option value="{{ $code }}" @selected((string) ($mine ? old('items.'.$it->id.'.recommended_action') : $it->recommended_action) === (string) $code)>{{ __($text) }}</option>@endforeach</select></td>
                            <td><input type="text" name="items[{{ $it->id }}][note]" class="form-control form-control-sm" maxlength="5000" aria-label="{{ __('Note') }}" value="{{ $mine ? old('items.'.$it->id.'.note') : $it->note }}"></td>
                            <td class="text-nowrap">
                                @if ($it->recommended_action === $R::DEACCESSION)
                                    @if ($it->deaccession_started_at)
                                        <a class="small" href="{{ route('ahgspectrum.workflow', ['slug' => $it->slug, 'procedure_type' => 'deaccession']) }}#procedure-action">{{ __('Deaccession started') }}</a>
                                    @else
                                        <button type="submit" form="deaccession-{{ $it->id }}" class="btn btn-outline-danger btn-sm py-0">{{ __('Start deaccession') }}</button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">{{ __('No objects in this review yet. Add them below.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
            <div class="col-md-8"><label class="form-label" for="{{ $key }}_add">{{ __('Add objects') }}</label><input type="text" name="add_objects" id="{{ $key }}_add" class="form-control" maxlength="20000" placeholder="{{ __('Identifiers, separated by commas') }}" value="{{ $mine ? old('add_objects') : '' }}"></div>
            <div class="col-12">
                <div class="form-check mb-2">
                    <input type="hidden" name="complete_steps" value="0">
                    <input type="checkbox" name="complete_steps" value="1" id="{{ $key }}_complete_steps" class="form-check-input" @checked(! $mine || old('complete_steps', '1') === '1')>
                    <label class="form-check-label" for="{{ $key }}_complete_steps">{{ __('Also complete the workflow steps this carries out') }}</label>
                </div>
                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save me-1"></i>{{ __('Save review') }}</button>
            </div>
        </form>
        {{-- The deaccession buttons sit in the table above but submit these forms, so a form is never inside another. --}}
        @foreach ($rv->items as $it)
            @if ($it->recommended_action === $R::DEACCESSION && ! $it->deaccession_started_at)
                <form method="post" id="deaccession-{{ $it->id }}" action="{{ route('ahgspectrum.action.review.deaccession', [$resource->slug, $rv->id, $it->id]) }}" class="d-none" onsubmit="return confirm(@js(__('Start the deaccession of this object?')))">@csrf</form>
            @endif
        @endforeach
    </div>
</div>
@endforeach

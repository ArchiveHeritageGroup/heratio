{{-- Fields of one documentation backlog item (heratio#1826); $item null for a new one, $key and $p name the form. --}}
<div class="col-md-6">
    <label class="form-label" for="{{ $p }}title">{{ __('What needs documenting') }} *</label>
    <input type="text" name="title" id="{{ $p }}title" class="form-control" maxlength="255" required value="{{ $field($item, $key, 'title') }}" placeholder="{{ __('e.g. Photograph the textile store') }}">
</div>
<div class="col-md-3">
    <label class="form-label" for="{{ $p }}gap_type">{{ __('Gap') }}</label>
    <select name="gap_type" id="{{ $p }}gap_type" class="form-select">
        <option value="">{{ __('- Select -') }}</option>
        @foreach ($gaps as $code => $text)<option value="{{ $code }}" @selected((string) $field($item, $key, 'gap_type') === (string) $code)>{{ __($text) }}</option>@endforeach
    </select>
</div>
<div class="col-md-3">
    <label class="form-label" for="{{ $p }}status">{{ __('Status') }} *</label>
    <select name="status" id="{{ $p }}status" class="form-select" required>
        @foreach ($statuses as $code => $text)<option value="{{ $code }}" @selected((string) $field($item, $key, 'status', 'open') === (string) $code)>{{ __($text) }}</option>@endforeach
    </select>
</div>
<div class="col-md-4">
    <label class="form-label" for="{{ $p }}location_note">{{ __('Where') }}</label>
    <input type="text" name="location_note" id="{{ $p }}location_note" class="form-control" maxlength="255" value="{{ $field($item, $key, 'location_note') }}" placeholder="{{ __('Store, room or shelf') }}">
</div>
<div class="col-md-2">
    <label class="form-label" for="{{ $p }}items_total">{{ __('Items to document') }}</label>
    <input type="number" name="items_total" id="{{ $p }}items_total" class="form-control" min="0" value="{{ $field($item, $key, 'items_total') }}">
</div>
<div class="col-md-2">
    <label class="form-label" for="{{ $p }}items_done">{{ __('Items documented') }}</label>
    <input type="number" name="items_done" id="{{ $p }}items_done" class="form-control" min="0" value="{{ $field($item, $key, 'items_done', 0) }}">
</div>
<div class="col-md-2">
    <label class="form-label" for="{{ $p }}target_date">{{ __('Target date') }}</label>
    <input type="date" name="target_date" id="{{ $p }}target_date" class="form-control" value="{{ $field($item, $key, 'target_date') }}">
</div>
<div class="col-md-2">
    <label class="form-label" for="{{ $p }}assigned_to">{{ __('Assigned to') }}</label>
    <select name="assigned_to" id="{{ $p }}assigned_to" class="form-select">
        <option value="">{{ __('Nobody yet') }}</option>
        @foreach ($assignees as $uid => $name)<option value="{{ $uid }}" @selected((string) $field($item, $key, 'assigned_to') === (string) $uid)>{{ $name }}</option>@endforeach
    </select>
</div>
<div class="col-12">
    <label class="form-label" for="{{ $p }}note">{{ __('Note') }}</label>
    <input type="text" name="note" id="{{ $p }}note" class="form-control" maxlength="5000" value="{{ $field($item, $key, 'note') }}">
</div>

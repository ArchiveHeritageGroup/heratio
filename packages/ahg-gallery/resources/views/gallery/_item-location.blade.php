{{--
  Item physical location of an artwork (information_object_physical_location),
  saved from the "Item Physical Location" section of the edit form. Staff only:
  where a work is kept is not public information.
  Variables: $iloc (GalleryItemLocation::load), $dropdowns (form choices).
--}}
@php
  $iloc = $iloc ?? [];
  $label = fn (string $group, ?string $code) => $code === null || $code === '' ? null : (string) (($dropdowns[$group] ?? [])[$code] ?? $code);
  $rows = array_filter([
    __('Storage container') => trim(($iloc['physical_object_name'] ?? '').(! empty($iloc['physical_object_location']) ? ' ('.$iloc['physical_object_location'].')' : '')),
    __('Item barcode') => $iloc['barcode'] ?? null,
    __('Box') => $iloc['box_number'] ?? null,
    __('Folder') => $iloc['folder_number'] ?? null,
    __('Shelf') => $iloc['shelf'] ?? null,
    __('Row') => $iloc['row'] ?? null,
    __('Position') => $iloc['position'] ?? null,
    __('Item #') => $iloc['item_number'] ?? null,
    __('Extent') => trim(($iloc['extent_value'] ?? '').' '.($label('extent_unit', $iloc['extent_unit'] ?? null) ?? '')),
    __('Condition') => $label('condition_status', $iloc['condition_status'] ?? null),
    __('Access status') => $label('access_status', $iloc['access_status'] ?? null),
    __('Condition notes') => $iloc['condition_notes'] ?? null,
    __('Location notes') => $iloc['notes'] ?? null,
  ], fn ($v) => $v !== null && $v !== '');
@endphp
@if($rows)
  <section class="border-bottom" id="item-physical-location">
    <h2 class="h5 mb-0 atom-section-header"><div class="d-flex p-3 border-bottom text-primary">{{ __('Item physical location') }}</div></h2>
    <div class="field-list">
      @foreach($rows as $name => $value)
        <div class="field text-break row g-0">
          <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ $name }}</h3>
          <div class="col-9 p-2">{!! nl2br(e($value)) !!}</div>
        </div>
      @endforeach
    </div>
  </section>
@endif

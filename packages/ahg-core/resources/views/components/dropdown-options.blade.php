{{--
  Renders <option> rows for a Dropdown Manager taxonomy. The controller loads
  the values (AhgCore\Support\DropdownOptions::resolve() or ::grouped()) and
  passes them in; this partial never queries the database.

  @include('ahg-core::components.dropdown-options', [
      'options'  => $typeOptions,   // [code => label] or [group => [code => label]]
      'selected' => $record->type,  // string, or array for a multi-select
  ])

  A stored value that is no longer in the taxonomy (renamed or disabled in the
  Dropdown Manager) is still offered and selected, so saving the form does not
  silently drop it.
--}}
@php
  $__sel = array_map('strval', array_filter((array) ($selected ?? []), fn ($v) => $v !== null && $v !== ''));
  $__opts = $options ?? [];
  $__isGrouped = $__opts !== [] && is_array(reset($__opts));
  $__groups = $__isGrouped ? $__opts : ['' => $__opts];
  $__known = [];
  foreach ($__groups as $__g) { foreach ($__g as $__c => $__l) { $__known[(string) $__c] = true; } }
@endphp
@foreach ($__sel as $__s)
  @if (! isset($__known[$__s]))
    <option value="{{ $__s }}" selected>{{ $__s }}</option>
  @endif
@endforeach
@foreach ($__groups as $__group => $__items)
  @if ($__group !== '')<optgroup label="{{ __($__group) }}">@endif
  @foreach ($__items as $__code => $__label)
    <option value="{{ $__code }}" @selected(in_array((string) $__code, $__sel, true))>{{ __($__label) }}</option>
  @endforeach
  @if ($__group !== '')</optgroup>@endif
@endforeach

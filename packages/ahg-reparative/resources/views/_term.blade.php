{{-- One matched term; blurred when it is severe and blurring is on. --}}
@if($blur && in_array($severity, $blurSeverities, true))
  <mark class="rep-blur" tabindex="0" role="button" aria-label="{{ __('Severe term hidden. Select to show it.') }}">{{ $text }}</mark>
@else
  <mark>{{ $text }}</mark>
@endif

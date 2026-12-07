{{--
  Flash messages. Many pages still print their own flash alert inside their
  content, so a message the page has already shown is skipped here and each
  message appears once. The child view's sections are rendered before this
  layout partial, so they can be checked.
  ponytail: text match on the rendered sections; a page that shows the same
  text elsewhere hides the layout copy. Upgrade path: drop the per-page alerts.
--}}
@php
  $__pageHtml = implode('', array_map('strval', $__env->getSections()));
  $__flashShown = fn ($m) => is_string($m) && $m !== '' && (str_contains($__pageHtml, e($m)) || str_contains($__pageHtml, $m));
  $__flashes = [
    'success' => session('success'),
    'danger' => session('error'),
    'warning' => session('warning'),
    'info' => session('info') ?? session('notice'),
  ];
@endphp
@foreach($__flashes as $__type => $__msg)
  @if($__msg && ! $__flashShown($__msg))
  <div class="alert alert-{{ $__type }} alert-dismissible fade show" role="alert">
    {{ $__msg }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
  </div>
  @endif
@endforeach

@if(isset($errors) && $errors->any())
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <ul class="mb-0">
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
  </div>
@endif

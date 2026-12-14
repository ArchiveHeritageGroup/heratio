@if($lastPage > 1)
{{-- Emptied fields stay in the address: an empty date means "no limit", a missing one means the default dates. --}}
@php $pageUrl = fn (int $n) => request()->url().'?'.http_build_query(['page' => $n] + array_map(fn ($v) => $v ?? '', request()->query())); @endphp
<nav>
  <ul class="pagination pagination-sm justify-content-center">
    <li class="page-item {{ $page <= 1 ? 'disabled' : '' }}">
      <a class="page-link" href="{{ $pageUrl($page - 1) }}">{{ __('Previous') }}</a>
    </li>
    @for($i = max(1, $page - 2); $i <= min($lastPage, $page + 2); $i++)
      <li class="page-item {{ $i == $page ? 'active' : '' }}">
        <a class="page-link" href="{{ $pageUrl($i) }}">{{ $i }}</a>
      </li>
    @endfor
    <li class="page-item {{ $page >= $lastPage ? 'disabled' : '' }}">
      <a class="page-link" href="{{ $pageUrl($page + 1) }}">{{ __('Next') }}</a>
    </li>
  </ul>
</nav>
@endif

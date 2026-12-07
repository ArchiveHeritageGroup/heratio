{{-- Artwork placements - out on campus (#1459) --}}
@extends('theme::layouts.1col')

@section('title', 'Artworks out on campus')

@section('content')
<div class="container-fluid py-4">

  @include('ahg-artwork-request::_flash')

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0"><i class="fas fa-map-marker-alt me-2"></i>{{ __('Artworks out on campus') }}</h1>
    <div class="btn-group">
      <a href="{{ route('artwork-request.placements') }}" class="btn btn-outline-secondary {{ $overdueOnly ? '' : 'active' }}">{{ __('All') }}</a>
      <a href="{{ route('artwork-request.placements', ['overdue' => 1]) }}" class="btn btn-outline-danger {{ $overdueOnly ? 'active' : '' }}">{{ __('Overdue only') }}</a>
    </div>
  </div>

  @if(empty($placements))
    <div class="alert alert-info">{{ $overdueOnly ? 'Nothing is overdue.' : 'Nothing is currently out.' }}</div>
  @else
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr><th>{{ __('Work') }}</th><th>{{ __('Request') }}</th><th>{{ __('With') }}</th><th>{{ __('Placement') }}</th><th>{{ __('Due back') }}</th><th>{{ __('Status') }}</th></tr>
        </thead>
        <tbody>
          @foreach($placements as $p)
            @php $overdue = $p->requested_to && $p->requested_to < $today; @endphp
            <tr class="{{ $overdue ? 'table-danger' : '' }}">
              <td>{{ $p->object_title ?: '-' }}
                @if($p->object_identifier)<span class="small text-muted d-block">{{ $p->object_identifier }}</span>@endif</td>
              <td><a href="{{ route('artwork-request.view', ['id' => $p->request_id]) }}">{{ $p->request_number }}</a></td>
              <td class="small">{{ $p->placement_occupant ?: $p->requester_name }}
                @if($p->department)<span class="text-muted d-block">{{ $p->department }}</span>@endif</td>
              <td class="small">{{ trim(($p->placement_building ?? '').' '.($p->placement_room ?? '')) ?: '-' }}</td>
              <td>{{ $p->requested_to ?: '-' }}
                @if($overdue)<span class="badge bg-danger ms-1">{{ __('overdue') }}</span>@endif</td>
              <td class="text-nowrap">
                <span class="badge bg-{{ $p->status === 'issued' ? 'primary' : 'secondary' }}">{{ $p->status === 'issued' ? __('handed over') : __('approved, not yet handed over') }}</span>
                @if($p->issued_at)<span class="small text-muted d-block">{{ substr($p->issued_at, 0, 10) }}</span>@endif
                <div class="mt-1">
                  @if($p->status === 'approved')
                    <form method="post" action="{{ route('artwork-request.issue', ['id' => $p->request_id]) }}" class="d-inline">
                      @csrf<input type="hidden" name="works[]" value="{{ $p->id }}">
                      <button type="submit" class="btn btn-outline-primary btn-sm">{{ __('Mark handed over') }}</button>
                    </form>
                  @endif
                  <form method="post" action="{{ route('artwork-request.return', ['id' => $p->request_id]) }}" class="d-inline"
                        onsubmit="return confirm('Record that this work is back with the gallery?');">
                    @csrf<input type="hidden" name="works[]" value="{{ $p->id }}">
                    <button type="submit" class="btn btn-outline-success btn-sm">{{ __('Mark returned') }}</button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection

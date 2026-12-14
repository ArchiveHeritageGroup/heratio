@extends('theme::layouts.1col')
@section('title', 'Team Work')
@section('body-class', 'browse')
@section('content')
  <div class="multiline-header d-flex align-items-center mb-3"><i class="fas fa-3x fa-users me-3" aria-hidden="true"></i><div class="d-flex flex-column"><h1 class="mb-0">{{ __('Team Work') }}</h1></div></div>
  @include('ahg-workflow::_work-filter')
  @if(! $groupId)
    <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('Select a team to see its work.') }}</div>
  @else
    @if(count($members))
      <div class="table-responsive"><table class="table table-bordered table-hover mb-4">
        <thead><tr><th>{{ __('Member') }}</th><th>{{ __('Open Tasks') }}</th><th>{{ __('Completed') }}</th><th>{{ __('Overdue') }}</th><th>{{ __('Avg Duration (days)') }}</th></tr></thead>
        <tbody>
          @foreach($members as $m)
            <tr><td>{{ $m->member }}</td><td>{{ (int) $m->open_tasks }}</td><td>{{ (int) $m->completed }}</td><td class="{{ $m->overdue > 0 ? 'text-danger fw-bold' : '' }}">{{ (int) $m->overdue }}</td><td>{{ $m->avg_days === null ? '-' : number_format((float) $m->avg_days, 1) }}</td></tr>
          @endforeach
        </tbody>
      </table></div>
    @endif
    @if(count($rows))
      @include('ahg-workflow::_work-table', ['showAssignee' => true])
    @else
      <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No open tasks for this team and these filters.') }}</div>
    @endif
  @endif
  <div class="mt-3"><a href="{{ route('workflow.dashboard') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ __('Dashboard') }}</a></div>
@endsection

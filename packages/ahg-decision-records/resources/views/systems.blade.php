{{-- Registered decision systems (heratio#1851). --}}
@extends('theme::layouts.1col')
@section('title', __('Decision systems'))

@section('content')
<h1>{{ __('Decision systems') }}</h1>
@include('decision-records::_nav', ['here' => __('Decision systems')])

<p>{{ __('Each system that posts records is registered here, with the body that runs it, the authority it acts under, the period allowed for a decision and the disposal class that sets how long its records are kept.') }}</p>
<p><a class="btn btn-primary" href="{{ route('decision-records.systems.create') }}">{{ __('Register a decision system') }}</a></p>

<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Code') }}</th><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Operated by') }}</th><th scope="col">{{ __('Days allowed') }}</th><th scope="col">{{ __('Disposal class') }}</th><th scope="col">{{ __('Active') }}</th><th scope="col"></th></tr></thead>
  <tbody>
    @forelse ($systems as $s)
      <tr>
        <td><code>{{ $s->code }}</code></td><td>{{ $s->name }}</td><td>{{ $s->operator_name }}</td><td>{{ $s->decision_period_days }}</td>
        <td>{{ $s->class_ref ? $s->class_ref.' - '.$s->class_title : __('None') }}</td>
        <td>{{ $s->is_active ? __('Yes') : __('No') }}</td>
        <td><a href="{{ route('decision-records.systems.edit', $s->id) }}">{{ __('Edit') }}</a></td>
      </tr>
    @empty
      <tr><td colspan="7" class="text-muted">{{ __('No decision systems registered yet.') }}</td></tr>
    @endforelse
  </tbody>
</table>
@endsection

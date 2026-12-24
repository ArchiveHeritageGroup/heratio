{{-- Links between the AI condition screens (heratio#1808, heratio#1809). --}}
<div class="card mb-3">
    <div class="card-header bg-success text-white py-2">
        <h6 class="mb-0"><i class="fas fa-robot me-1" aria-hidden="true"></i>{{ __('AI Condition') }}</h6>
    </div>
    <div class="list-group list-group-flush small">
        <a href="{{ route('admin.ai.condition.dashboard') }}" class="list-group-item list-group-item-action">{{ __('Dashboard') }}</a>
        <a href="{{ route('admin.ai.condition.browse') }}" class="list-group-item list-group-item-action">{{ __('Review assessments') }}</a>
        <a href="{{ route('admin.ai.condition.history') }}" class="list-group-item list-group-item-action @if(request()->routeIs('admin.ai.condition.history')) active @endif">{{ __('Assessment history') }}</a>
        <a href="{{ route('admin.ai.condition.clients') }}" class="list-group-item list-group-item-action @if(request()->routeIs('admin.ai.condition.clients')) active @endif">{{ __('API clients') }}</a>
    </div>
</div>

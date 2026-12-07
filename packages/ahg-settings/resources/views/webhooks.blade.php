{{--
  Webhooks - event-based webhook management
  Cloned from AtoM ahgSettingsPlugin webhooksSuccess.php

  @copyright  Johan Pieterse / Plain Sailing
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')
@section('title', 'Webhooks')
@section('body-class', 'admin settings')

@section('sidebar')
  @include('ahg-settings::_menu', ['menu' => $menu ?? []])
@endsection

@section('title-block')
  <h1><i class="fas fa-broadcast-tower me-2"></i>{{ __('Webhooks') }}</h1>
@endsection

@section('content')
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-broadcast-tower me-2"></i>{{ __('Webhook Management') }}</h5>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createWebhookModal">
          <i class="fas fa-plus me-1"></i>{{ __('Create Webhook') }}
        </button>
      </div>
      <div class="card-body">
        <p class="text-muted mb-3">{{ __('Webhooks notify external applications when records are created, updated, or deleted. Each webhook receives an HMAC signature for verification.') }}</p>
        <p class="text-muted small mb-3">{{ __('The administrator who creates or last saves a webhook becomes its owner. A webhook only delivers events about records its owner may read, and only for the record types ticked on it.') }}</p>

        @if (session('webhook_secret'))
          <div class="alert alert-info">
            <strong>{{ __('Signing secret - copy it now, it is not shown again:') }}</strong>
            <code class="d-block mt-1 user-select-all">{{ session('webhook_secret') }}</code>
          </div>
        @endif
        @if ($errors->any())
          <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
        @endif

        <div class="table-responsive">
          <table class="table table-striped table-hover">
            <thead class="table-light">
              <tr>
                <th>{{ __('Name') }}</th>
                <th>URL</th>
                <th>{{ __('User') }}</th>
                <th>{{ __('Events') }}</th>
                <th>{{ __('Status') }}</th>
                <th>{{ __('Deliveries') }}</th>
                <th>{{ __('Actions') }}</th>
              </tr>
            </thead>
            <tbody>
              @forelse($webhooks ?? [] as $webhook)
                <tr>
                  <td><strong>{{ $webhook->name }}</strong></td>
                  <td><code class="small">{{ Str::limit($webhook->url, 40) }}</code></td>
                  <td class="small">
                    @if ($webhook->no_owner)
                      <span class="badge bg-warning text-dark">{{ __('No owner - will not deliver, edit to assign') }}</span>
                    @else
                      {{ $webhook->user_name }}
                      @if (! $webhook->owner_active)
                        <span class="badge bg-warning text-dark">{{ __('Owner inactive - will not deliver') }}</span>
                      @endif
                    @endif
                  </td>
                  <td>
                    @foreach($webhook->events ?? [] as $event)
                      <span class="badge bg-{{ match($event) { 'item.created' => 'success', 'item.updated' => 'primary', 'item.deleted' => 'danger', default => 'secondary' } }}">{{ $event }}</span>
                    @endforeach
                    <div class="small text-muted mt-1">
                      @if ($webhook->no_entity_types)
                        <span class="badge bg-warning text-dark">{{ __('No record types - will not deliver, edit to choose') }}</span>
                      @else
                        {{ implode(', ', $webhook->entity_types) }}
                      @endif
                    </div>
                  </td>
                  <td>
                    @if($webhook->is_active ?? false)
                      <span class="badge bg-success">{{ __('Active') }}</span>
                    @else
                      <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                    @endif
                  </td>
                  <td>{{ $webhook->delivery_count ?? 0 }}</td>
                  <td class="text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editWebhookModal{{ $webhook->id }}" aria-label="{{ __('Edit') }}"><i class="fas fa-edit"></i></button>
                    <form method="post" action="{{ route('settings.webhooks') }}" class="d-inline" onsubmit="return confirm('{{ __('Delete this webhook?') }}')">
                      @csrf
                      <input type="hidden" name="op" value="delete">
                      <input type="hidden" name="webhook_id" value="{{ $webhook->id }}">
                      <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="{{ __('Delete') }}"><i class="fas fa-trash"></i></button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-broadcast-tower fa-2x d-block mb-2"></i>{{ __('No webhooks configured.') }}</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-1"></i>{{ __('Back to Settings') }}
    </a>

{{-- Create / edit webhook modals (one form shape for both) --}}
@foreach (array_merge([null], ($webhooks ?? collect())->all()) as $w)
@php $mid = $w ? 'editWebhookModal'.$w->id : 'createWebhookModal'; @endphp
<div class="modal fade" id="{{ $mid }}" tabindex="-1" aria-labelledby="{{ $mid }}Label">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="{{ route('settings.webhooks') }}">
        @csrf
        @if ($w)<input type="hidden" name="webhook_id" value="{{ $w->id }}">@endif
        <div class="modal-header">
          <h5 class="modal-title" id="{{ $mid }}Label">{{ $w ? __('Edit Webhook') : __('Create Webhook') }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label" for="{{ $mid }}-name">{{ __('Name') }}</label>
            <input type="text" name="name" id="{{ $mid }}-name" class="form-control" required maxlength="100" value="{{ $w->name ?? '' }}">
          </div>
          <div class="mb-3">
            <label class="form-label" for="{{ $mid }}-url">URL</label>
            <input type="url" name="url" id="{{ $mid }}-url" class="form-control" required maxlength="500" value="{{ $w->url ?? '' }}" placeholder="{{ __('https://example.com/webhook') }}">
          </div>
          <fieldset class="mb-3">
            <legend class="form-label fs-6">{{ __('Events') }}</legend>
            @foreach($validEvents ?? [] as $ev)
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="events[]" value="{{ $ev }}" id="{{ $mid }}-ev-{{ $ev }}" @checked(in_array($ev, $w->events ?? [], true))>
                <label class="form-check-label" for="{{ $mid }}-ev-{{ $ev }}">{{ $ev }}</label>
              </div>
            @endforeach
          </fieldset>
          <fieldset class="mb-3">
            <legend class="form-label fs-6">{{ __('Record types') }}</legend>
            @foreach($validEntityTypes ?? [] as $et)
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="entity_types[]" value="{{ $et }}" id="{{ $mid }}-et-{{ $et }}" @checked(in_array($et, $w->entity_types ?? [], true))>
                <label class="form-check-label" for="{{ $mid }}-et-{{ $et }}">{{ $et }}</label>
              </div>
            @endforeach
          </fieldset>
          @if ($w)
            <div class="form-check mb-2">
              <input type="hidden" name="is_active" value="0">
              <input class="form-check-input" type="checkbox" name="is_active" value="1" id="{{ $mid }}-active" @checked($w->is_active)>
              <label class="form-check-label" for="{{ $mid }}-active">{{ __('Active') }}</label>
            </div>
          @endif
          <p class="small text-muted mb-0">{{ __('Saving makes you the owner of this webhook.') }}</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="submit" class="btn btn-primary">{{ $w ? __('Save') : __('Create') }}</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endforeach
@endsection

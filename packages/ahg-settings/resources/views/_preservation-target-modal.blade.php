{{-- Add or edit one replication target. $target is null when adding. --}}
@php
  $modalId = $target ? 'editTargetModal'.$target->id : 'addTargetModal';
  $action = $target ? 'update_target' : 'add_target';
  // After a failed save only the form that was sent gets its typed values back.
  $sent = $errors->any() && old('action_type') === $action && (string) old('target_id') === (string) ($target->id ?? '');
  $val = fn ($field, $stored = null) => $sent ? old($field) : $stored;
  $type = $val('target_type', $target->target_type ?? array_key_first($types));
  $fields = [
    ['path', __('Path'), 'text', 'local sftp rsync', '/var/backups/heratio'],
    ['host', __('Host'), 'text', 'sftp rsync', 'backup.example.org'],
    ['port', __('Port'), 'number', 'sftp rsync', '22'],
    ['user', __('User'), 'text', 'sftp rsync', 'backup'],
    ['bucket', __('Bucket or container'), 'text', 's3 azure gcs', 'my-archive-bucket'],
    ['region', __('Region'), 'text', 's3 azure gcs', ''],
  ];
@endphp
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Label" aria-hidden="true" @if($sent) data-reopen @endif>
  <div class="modal-dialog">
    <form method="post" action="{{ route('settings.preservation') }}" class="modal-content">
      @csrf
      <input type="hidden" name="action_type" value="{{ $action }}">
      @if($target)<input type="hidden" name="target_id" value="{{ $target->id }}">@endif
      <div class="modal-header">
        <h5 class="modal-title" id="{{ $modalId }}Label">{{ $target ? __('Edit target: :name', ['name' => $target->name]) : __('Add Replication Target') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label" for="{{ $modalId }}-name">{{ __('Name') }} *</label>
          <input type="text" name="name" id="{{ $modalId }}-name" class="form-control" maxlength="255" value="{{ $val('name', $target->name ?? '') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="{{ $modalId }}-type">{{ __('Type') }} *</label>
          <select name="target_type" id="{{ $modalId }}-type" class="form-select" data-target-type required>
            @foreach($types as $code => $label)
              <option value="{{ $code }}" @selected($type === $code)>{{ __($label) }}</option>
            @endforeach
          </select>
        </div>
        @foreach($fields as [$field, $label, $inputType, $for, $placeholder])
          <div class="mb-3" data-types="{{ $for }}">
            <label class="form-label" for="{{ $modalId }}-{{ $field }}">{{ $label }}</label>
            <input type="{{ $inputType }}" name="{{ $field }}" id="{{ $modalId }}-{{ $field }}" class="form-control" value="{{ $val($field, $target->config[$field] ?? '') }}" placeholder="{{ $placeholder }}">
          </div>
        @endforeach
        <div class="mb-3">
          <label class="form-label" for="{{ $modalId }}-description">{{ __('Description') }}</label>
          <textarea name="description" id="{{ $modalId }}-description" class="form-control" rows="2" maxlength="2000">{{ $val('description', $target->description ?? '') }}</textarea>
        </div>
        <p class="form-text mb-0">{{ __('Passwords and keys are not entered or shown here. Any already stored for a target are kept while its type stays the same.') }}</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn atom-btn-white" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
        <button type="submit" class="btn atom-btn-outline-success">{{ $target ? __('Save changes') : __('Add Target') }}</button>
      </div>
    </form>
  </div>
</div>

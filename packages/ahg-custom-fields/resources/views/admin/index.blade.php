@extends('theme::layout')

@section('title', 'Custom Fields')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="bi bi-input-cursor-text"></i> {{ __('Custom Fields') }}</h2>
        <div>
            <a href="{{ route('customFields.export') }}" class="atom-btn-white me-2"><i class="bi bi-download me-1"></i>{{ __('Export') }}</a>
            <form method="POST" action="{{ route('customFields.import') }}" enctype="multipart/form-data" class="d-inline-flex align-items-center me-2">
                @csrf
                <label for="cf-import-file" class="visually-hidden">{{ __('CSV file to import') }}</label>
                <input type="file" name="file" id="cf-import-file" accept=".csv,text/csv" class="form-control form-control-sm me-1" required style="max-width:15rem">
                <button type="submit" class="atom-btn-white"><i class="bi bi-upload me-1"></i>{{ __('Import CSV') }}</button>
            </form>
            <a href="{{ route('customFields.add') }}" class="atom-btn-white"><i class="bi bi-plus me-1"></i>{{ __('Add Field') }}</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            @if($definitions->isEmpty())
                <div class="p-4 text-center text-muted">
                    <p>{{ __('No custom fields defined.') }}</p>
                    <a href="{{ route('customFields.add') }}" class="atom-btn-white">{{ __('Create your first custom field') }}</a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:90px;">{{ __('Order') }}</th>
                                <th>{{ __('Label') }}</th>
                                <th>{{ __('Field key') }}</th>
                                <th>{{ __('Entity Type') }}</th>
                                <th>{{ __('Field Type') }}</th>
                                <th>{{ __('Field Group') }}</th>
                                <th>{{ __('Required') }}</th>
                                <th>{{ __('Searchable') }}</th>
                                <th>{{ __('Public') }}</th>
                                <th>{{ __('Repeatable') }}</th>
                                <th>{{ __('Active') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($definitions as $def)
                                <tr>
                                    <td class="text-nowrap">
                                        {{ $def->sort_order ?? 0 }}
                                        @foreach(['up' => 'bi-arrow-up', 'down' => 'bi-arrow-down'] as $dir => $icon)
                                            <form method="post" action="{{ route('customFields.reorder') }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $def->id }}">
                                                <input type="hidden" name="direction" value="{{ $dir }}">
                                                <button type="submit" class="btn btn-link btn-sm p-0 ms-1" title="{{ $dir === 'up' ? __('Move up') : __('Move down') }}" aria-label="{{ $dir === 'up' ? __('Move up') : __('Move down') }}"><i class="bi {{ $icon }}"></i></button>
                                            </form>
                                        @endforeach
                                    </td>
                                    <td><strong>{{ $def->field_label }}</strong></td>
                                    <td><code>{{ $def->field_key }}</code></td>
                                    <td>{{ __($entityTypes[\AhgCustomFields\Services\CustomFieldService::normaliseEntity((string) $def->entity_type)] ?? $def->entity_type) }}</td>
                                    <td>{{ $def->field_type ?? '' }}</td>
                                    <td>{{ $def->field_group ?? '' }}</td>
                                    @foreach(['is_required', 'is_searchable', 'is_visible_public', 'is_repeatable'] as $flagCol)
                                    <td data-flag="{{ $flagCol }}">
                                        @if($def->{$flagCol} ?? false)
                                            <span class="badge bg-warning text-dark">{{ __('Yes') }}</span>
                                        @else
                                            <span class="text-muted">{{ __('No') }}</span>
                                        @endif
                                    </td>
                                    @endforeach
                                    <td>
                                        @if($def->is_active ?? true)
                                            <span class="badge bg-success">{{ __('Active') }}</span>
                                        @else
                                            <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('customFields.edit', $def->id) }}" class="atom-btn-white btn-sm me-1">{{ __('Edit') }}</a>
                                        <form method="post" action="{{ route('customFields.delete', $def->id) }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this field?')"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

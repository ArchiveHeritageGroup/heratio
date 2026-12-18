{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
{{-- The CDPA audit entries for one record: $auditTrail from the controller. --}}
<div class="card mt-4">
    <div class="card-header"><h5 class="mb-0">{{ __('Audit trail') }}</h5></div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead><tr><th>{{ __('When') }}</th><th>{{ __('Action') }}</th><th>{{ __('User') }}</th></tr></thead>
            <tbody>
                @forelse($auditTrail as $entry)
                    <tr><td>{{ $entry->created_at }}</td><td>{{ ucfirst(str_replace('_', ' ', $entry->action_type)) }}</td><td>{{ $entry->user_id ?? '-' }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-muted text-center">{{ __('No changes recorded.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

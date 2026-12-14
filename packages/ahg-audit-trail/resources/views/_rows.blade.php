{{-- Partial: audit rows with a link to each entry. Expects a paginator in $rows. --}}
@if(count($rows))
  <div class="table-responsive"><table class="table table-bordered table-hover mb-3">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Entity') }}</th><th>{{ __('Title') }}</th><th>{{ __('IP') }}</th><th>{{ __('Actions') }}</th></tr></thead>
    <tbody>
      @foreach($rows as $row)
        <tr>
          <td><small>{{ $row->created_at }}</small></td>
          <td>{{ $row->username ?: __('Anonymous') }}</td>
          <td><span class="badge bg-{{ in_array($row->action, ['login_failed', 'failed_login', 'locked', 'delete'], true) ? 'danger' : 'secondary' }}">{{ $row->action }}</span></td>
          <td>{{ $row->entity_type ?? $row->table_name ?? '-' }} {{ $row->entity_id ?? $row->record_id ?? '' }}</td>
          <td>{{ \Illuminate\Support\Str::limit($row->entity_title ?? '-', 60) }}</td>
          <td><small>{{ $row->ip_address ?? '-' }}</small></td>
          <td><a href="{{ route('audit.show', $row->id) }}" class="btn btn-sm atom-btn-white" title="{{ __('View Details') }}"><i class="fas fa-eye" aria-hidden="true"></i><span class="visually-hidden">{{ __('View Details') }}</span></a></td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
  {{ $rows->links('pagination::bootstrap-5') }}
@else
  <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No records found.') }}</div>
@endif

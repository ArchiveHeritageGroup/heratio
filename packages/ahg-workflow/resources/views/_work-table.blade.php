{{-- Partial: open tasks. Expects $rows; $showAssignee adds the member column. --}}
<div class="table-responsive"><table class="table table-bordered table-hover mb-0">
  <thead><tr><th>{{ __('Task') }}</th>@if($showAssignee ?? false)<th>{{ __('Assigned To') }}</th>@endif<th>{{ __('Workflow') }}</th><th>{{ __('Step') }}</th><th>{{ __('Queue') }}</th><th>{{ __('Status') }}</th><th>{{ __('Due Date') }}</th><th>{{ __('Priority') }}</th><th>{{ __('Actions') }}</th></tr></thead>
  <tbody>
    @foreach($rows as $task)
      @php $late = $task->due_date && $task->due_date < now()->toDateString(); @endphp
      <tr>
        <td><a href="{{ route('workflow.task', $task->id) }}">{{ $task->object_title ?: ucfirst(str_replace(['ahg_', '_'], ['', ' '], $task->object_type)).' #'.$task->object_id }}</a></td>
        @if($showAssignee ?? false)<td>{{ $task->assignee_name ?? '-' }}</td>@endif
        <td>{{ $task->workflow_name ?? '-' }}</td>
        <td>{{ $task->step_name ?? '-' }}</td>
        <td>{{ $task->queue_name ?? '-' }}</td>
        <td><span class="badge bg-secondary">{{ __(ucwords(str_replace('_', ' ', $task->status))) }}</span></td>
        <td class="{{ $late ? 'text-danger fw-bold' : '' }}">{{ $task->due_date ?? '-' }}@if($late) ({{ __('Overdue') }})@endif</td>
        <td><span class="badge bg-{{ ['urgent' => 'danger', 'high' => 'warning text-dark', 'low' => 'info'][$task->priority] ?? 'secondary' }}">{{ __(ucfirst($task->priority)) }}</span></td>
        <td><a href="{{ route('workflow.task', $task->id) }}" class="btn btn-sm atom-btn-white" title="{{ __('View') }}"><i class="fas fa-eye" aria-hidden="true"></i><span class="visually-hidden">{{ __('View') }}</span></a></td>
      </tr>
    @endforeach
  </tbody>
</table></div>

{{-- Notification bars - pending items requiring attention --}}
{{-- Shown to admins (all notifications) and any authenticated user with Spectrum tasks --}}
@php
  $isAdmin = $themeData['isAdmin'] ?? false;
  $isAuth  = $themeData['isAuthenticated'] ?? false;
  // Counts come from PendingCountsService (cached, read once per request); no queries here.
  $pending = $themeData['pending'] ?? \AhgThemeB5\Services\PendingCountsService::empty();

  $notifications = [];

  // Spectrum workflow tasks - for ANY authenticated user (matching AtoM)
  $spectrumTaskCount = $isAuth ? $pending['spectrumTasks'] : 0;
  // An account limited to one repository cannot open the task list.
  if ($spectrumTaskCount > 0 && \AhgCore\Services\AclService::isRepositoryScoped(auth()->id())) {
      $spectrumTaskCount = 0;
  }

  // Only continue if admin, or user has spectrum tasks
  $showBar = $isAdmin || $spectrumTaskCount > 0;
@endphp

@if($showBar)
  @php
    // Admin-only notifications
    if ($isAdmin) {
        // Pending access requests
        $pendingAccess = $pending['accessRequests'];
        if ($pendingAccess > 0) {
            $notifications[] = [
                'type' => 'warning',
                'icon' => 'fa-key',
                'message' => $pendingAccess . ' pending access request' . ($pendingAccess > 1 ? 's' : ''),
                // The list of access_request rows (researcher registrations included) - the
                // count above reads that table. /admin/accessRequests went to the security
                // clearance list, which never showed these, so "Review" led to "0 pending".
                'url' => \Illuminate\Support\Facades\Route::has('accessRequest.pending') ? route('accessRequest.pending') : url('/access-request/pending'),
                'action' => 'Review',
            ];
        }

        // Background jobs with errors
        $errorJobs = $pending['errorJobs'];
        if ($errorJobs > 0) {
            $notifications[] = [
                'type' => 'danger',
                'icon' => 'fa-exclamation-triangle',
                'message' => $errorJobs . ' job' . ($errorJobs > 1 ? 's' : '') . ' with errors',
                'url' => url('/jobs/browse'),
                'action' => 'Review',
            ];
        }

        // Unread error log entries (only Heratio errors, this host). error_banner_users
        // limits this bar to those logins; empty = every administrator.
        $unreadErrors = $pending['unreadErrors'];
        if ($pending['seesErrorBanner'] && $unreadErrors > 0) {
            $errorMsg = $unreadErrors . ' unread error' . ($unreadErrors > 1 ? 's' : '');
            if ($pending['latestError'] !== null) {
                $errorMsg .= ' - latest: ' . \Illuminate\Support\Str::limit($pending['latestError'], 80);
            }
            $notifications[] = [
                'type' => 'danger',
                'icon' => 'fa-bug',
                'message' => $errorMsg,
                'url' => route('settings.error-log'),
                'action' => 'View Errors',
            ];
        }
    }

    // Spectrum task notification - for ANY authenticated user
    if ($spectrumTaskCount > 0) {
        $notifications[] = [
            'type' => 'primary',
            'icon' => 'fa-clipboard-list',
            'message' => 'You have ' . $spectrumTaskCount . ' task' . ($spectrumTaskCount > 1 ? 's' : '') . ' assigned to you',
            'url' => route('ahgspectrum.my-tasks'),
            'action' => 'View Tasks',
        ];
    }
  @endphp

  @foreach($notifications as $notif)
    <div class="alert alert-{{ $notif['type'] }} alert-dismissible fade show d-flex align-items-center justify-content-center py-2 mb-0 rounded-0 border-0" role="alert">
      <div class="container-xxl d-flex align-items-center">
        <i class="fas {{ $notif['icon'] }} me-2"></i>
        <span class="flex-grow-1">{{ $notif['message'] }}</span>
        <a href="{{ $notif['url'] }}" class="btn btn-sm btn-light ms-2">{{ $notif['action'] }}</a>
        <button type="button" class="btn-close ms-2" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
      </div>
    </div>
  @endforeach
@endif

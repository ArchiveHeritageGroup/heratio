{{-- Share Project --}}
@extends('theme::layouts.2col')

@section('sidebar')
    @include('research::research._sidebar', ['sidebarActive' => 'projects'])
@endsection

@section('title', 'Share Project')

@section('content')
<nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('research.dashboard') }}">{{ __('Research') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('research.viewProject', $project->id ?? 0) }}">{{ e($project->title ?? '') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Share') }}</li>
    </ol>
</nav>


<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2"><i class="fas fa-share-alt text-primary me-2"></i>{{ __('Share Project') }}</h1>
    <a href="{{ route('research.viewProject', $project->id ?? 0) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}</a>
</div>

<div class="card">
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($shareEnabled ?? false)
            <div class="mb-3">
                <label class="form-label fw-bold" for="shareUrl">{{ __('Share URL') }}</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="shareUrl" value="{{ route('research.sharedProject', $project->share_token) }}" readonly>
                    <button type="button" class="btn btn-outline-secondary" id="copyShareUrl" data-copied="{{ __('Copied') }}">
                        <i class="fas fa-copy"></i> <span>{{ __('Copy') }}</span>
                    </button>
                </div>
                <small class="text-muted">{{ __('Anyone with this link can see the project title, description and its published records. Notes, collaborators and unpublished or restricted records are not shown.') }}</small>
            </div>
            @if($canManage ?? false)
                <form method="POST" action="{{ route('research.shareProject', $project->id) }}">
                    @csrf
                    <input type="hidden" name="form_action" value="revoke_token">
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-unlink me-1"></i>{{ __('Revoke Share Link') }}</button>
                </form>
            @endif
        @else
            <p class="text-muted mb-3">{{ __('This project is not shared. A share link gives anyone who has it a read-only view of the project and its published records.') }}</p>
            @if($canManage ?? false)
                <form method="POST" action="{{ route('research.shareProject', $project->id) }}">
                    @csrf
                    <input type="hidden" name="form_action" value="generate_token">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-link me-1"></i>{{ __('Generate Share Link') }}</button>
                </form>
            @else
                <p class="text-muted small mb-0">{{ __('Only the project owner can create a share link. To work together, ask the owner to invite you as a collaborator.') }}</p>
            @endif
        @endif
    </div>
</div>
@endsection

@push('js')
<script>
// Copy the share link; the label swaps to "Copied" for two seconds. (Was an inline onclick whose
// quoting broke once the labels were translated.)
(function () {
  var b = document.getElementById('copyShareUrl');
  if (!b) return;
  b.addEventListener('click', function () {
    navigator.clipboard.writeText(document.getElementById('shareUrl').value);
    var label = b.querySelector('span'), icon = b.querySelector('i'), was = label.textContent;
    label.textContent = b.dataset.copied; icon.className = 'fas fa-check';
    setTimeout(function () { label.textContent = was; icon.className = 'fas fa-copy'; }, 2000);
  });
})();
</script>
@endpush

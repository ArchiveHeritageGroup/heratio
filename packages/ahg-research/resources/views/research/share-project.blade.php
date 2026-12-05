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
        {{-- There is no public page for share tokens yet, so no share link is offered. --}}
        <p class="text-muted mb-3">{{ __('Public share links are not available yet. To give someone access, invite them as a collaborator on the project.') }}</p>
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

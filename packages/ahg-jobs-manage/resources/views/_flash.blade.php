@foreach(['notice' => 'success', 'error' => 'danger'] as $key => $tone)
  @if(session($key))
    <div class="alert alert-{{ $tone }}" role="{{ $tone === 'danger' ? 'alert' : 'status' }}">{{ session($key) }}</div>
  @endif
@endforeach
<p><a href="{{ route('job.browse') }}"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to jobs') }}</a></p>

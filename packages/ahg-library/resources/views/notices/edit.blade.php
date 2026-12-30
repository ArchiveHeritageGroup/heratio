@extends('theme::layouts.1col')
@section('title', __('Edit Notice Template'))
@section('content')
<div class="container py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('library.notice-templates.index') }}"
           class="btn btn-outline-secondary btn-sm me-3"><i class="fas fa-arrow-left"></i></a>
        <div>
            <h2 class="mb-0">{{ __('Edit Notice Template') }}</h2>
            <span class="badge bg-primary mt-1"><code>{{ $template->notice_type }}</code> / {{ $template->channel }}</span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul></div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('library.notice-templates.update', $template->id) }}" id="notice-form" autocomplete="off">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="subject" class="form-label">{{ __('Subject') }}</label>
                    <input type="text" name="subject" id="subject" class="form-control"
                           autocomplete="off"
                           maxlength="255" required value="{{ old('subject', $template->subject) }}">
                </div>

                <div class="mb-3">
                    <label for="body" class="form-label">{{ __('Body') }}</label>
                    <textarea name="body" id="body" class="form-control" rows="14" required>{{ old('body', $template->body) }}</textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="trigger_days_overdue" class="form-label">{{ __('Trigger (days overdue)') }}</label>
                        <input type="number" name="trigger_days_overdue" id="trigger_days_overdue"
                               class="form-control" min="0" max="3650"
                               value="{{ old('trigger_days_overdue', $template->trigger_days_overdue) }}">
                        <div class="form-text">{{ __('Minimum days past due before this tier fires (0 for hold-ready).') }}</div>
                    </div>
                    <div class="col-md-6 mb-3 d-flex align-items-end">
                        <div class="form-check">
                            <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1"
                                   @checked(old('is_active', $template->is_active))>
                            <label for="is_active" class="form-check-label">{{ __('Active') }}</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
                    <button type="button" class="btn btn-outline-secondary" id="preview-btn">
                        <i class="fas fa-eye me-1"></i>{{ __('Preview') }}
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3" id="test-card">
                <div class="card-header">{{ __('Send a test') }}</div>
                <div class="card-body">
                    <p class="small text-muted">{{ __('Sends the saved template, filled with sample values, down this template\'s channel. Save your changes first. Tests are kept apart from the notices sent to patrons.') }}</p>
                    @if($template->channel === 'sms' && !$smsReady)
                        <div class="alert alert-warning small py-2">{{ __('No SMS gateway is configured. A test will be recorded as failed and nothing will be sent.') }}</div>
                    @endif
                    <form method="POST" action="{{ route('library.notice-templates.test', $template->id) }}" autocomplete="off">
                        @csrf
                        @if($template->channel === 'print')
                            <p class="small mb-2">{{ __('Print: downloads a one-page PDF in the print-run layout.') }}</p>
                        @else
                            <label for="recipient" class="form-label">{{ $template->channel === 'sms' ? __('Phone number') : __('Email address') }}</label>
                            <input type="{{ $template->channel === 'sms' ? 'tel' : 'email' }}" name="recipient" id="recipient"
                                   class="form-control form-control-sm mb-2" maxlength="255" required value="{{ $testTo }}">
                        @endif
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-paper-plane me-1"></i>{{ $template->channel === 'print' ? __('Download test PDF') : __('Send test') }}
                        </button>
                    </form>
                    @if($tests->isNotEmpty())
                        <table class="table table-sm small mt-3 mb-0" id="notice-tests">
                            <thead><tr><th>{{ __('When') }}</th><th>{{ __('To') }}</th><th>{{ __('Result') }}</th></tr></thead>
                            <tbody>
                            @foreach($tests as $t)
                                <tr>
                                    <td>{{ substr((string) $t->created_at, 0, 16) }}</td>
                                    <td>{{ $t->recipient ?? __('PDF') }}@if($t->username)<br><span class="text-muted">{{ __('by :user', ['user' => $t->username]) }}</span>@endif</td>
                                    <td>{{ $t->status === 'sent' ? __('Sent') : __('Failed') }}@if($t->error)<br><span class="text-muted">{{ $t->error }}</span>@endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header">{{ __('Placeholder Tokens') }}</div>
                <div class="card-body small">
                    @foreach($tokens as $tok)
                        <div><code>&#123;&#123;{{ $tok }}&#125;&#125;</code></div>
                    @endforeach
                </div>
            </div>
            <div class="card" id="preview-card" style="display:none;">
                <div class="card-header">{{ __('Preview') }}</div>
                <div class="card-body">
                    <strong id="preview-subject"></strong>
                    <hr>
                    <pre id="preview-body" class="mb-0" style="white-space:pre-wrap;"></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('preview-btn').addEventListener('click', function () {
    var data = new FormData();
    data.append('subject', document.getElementById('subject').value);
    data.append('body', document.getElementById('body').value);
    data.append('_token', document.querySelector('input[name=_token]').value);

    fetch('{{ route('library.notice-templates.preview', $template->id) }}', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: data
    })
    .then(function (r) { return r.json(); })
    .then(function (j) {
        if (!j.success) { return; }
        document.getElementById('preview-subject').textContent = j.rendered.subject;
        document.getElementById('preview-body').textContent = j.rendered.body;
        document.getElementById('preview-card').style.display = 'block';
    })
    .catch(function () {});
});
</script>
@endsection

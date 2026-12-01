{{-- "Disposed" notice for a record page: the record was destroyed or transferred and this description is what remains.
     Use: @includeIf('ahg-records::partials._disposed-notice', ['ioId' => $io->id]) --}}
@php $disposal = \AhgRecordsManage\Services\DisposalWorkflowService::disposedNotice((int) ($ioId ?? 0)); @endphp
@if ($disposal)
  <div class="alert alert-secondary" role="note">
    <strong>{{ $disposal->action_type === 'destroy' ? __('This record has been destroyed.') : __('This record has been transferred.') }}</strong>
    {{ __('This description is kept as evidence.') }}
    {{ __('Date:') }} {{ \Carbon\Carbon::parse($disposal->executed_at)->format('Y-m-d') }}@if ($disposal->certificate_number). {{ __('Certificate:') }} {{ $disposal->certificate_number }}@endif @if (! empty($disposal->authority_number)). {{ __('Disposal authority number:') }} {{ $disposal->authority_number }}@endif
  </div>
@endif

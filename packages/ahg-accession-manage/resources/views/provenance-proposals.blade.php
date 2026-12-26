@extends('theme::layouts.1col')
@section('title', __('Provenance from accessions'))
@section('content')
{{-- heratio#1846: accept, edit or decline the provenance proposed from linked accessions. --}}
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ url('/'.$io->slug) }}">{{ $io->title ?: $io->slug }}</a></li>
      <li class="breadcrumb-item active">{{ __('Provenance from accessions') }}</li>
    </ol>
  </nav>
  <h1 class="h3">{{ __('Provenance from accessions') }}</h1>
  <p class="text-muted">{{ __('Heratio proposes the archival history (ISAD(G) 3.2.3) and the immediate source of acquisition (3.2.4) from each linked accession. Nothing is written to the description until you accept or edit a proposal. Sources marked confidential on the accession are left out.') }}</p>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  @if(empty($proposals))
    <div class="alert alert-info">{{ __('No linked accession has a custodial history or a source of material to propose.') }}</div>
  @endif

  @foreach($proposals as $p)
    @php $label = $p->field === 'archival_history' ? __('Archival history (3.2.3)') : __('Immediate source of acquisition (3.2.4)'); @endphp
    <div class="card mb-3" id="proposal-{{ $p->id }}">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><strong>{{ $label }}</strong> - {{ __('from accession') }}
          <a href="{{ $p->accession_slug ? route('accession.show', $p->accession_slug) : '#' }}">{{ $p->accession_identifier }}</a></span>
        <span>
          <span class="badge {{ $p->status === 'pending' ? 'bg-warning text-dark' : ($p->status === 'declined' ? 'bg-secondary' : 'bg-success') }}">{{ $statusLabels[$p->status] ?? $p->status }}</span>
          @if($p->stale)<span class="badge bg-danger ms-1">{{ __('Accession changed since this decision') }}</span>@endif
        </span>
      </div>
      <div class="card-body">
        @if($p->status === 'pending')
          <p class="mb-2"><span class="badge bg-info text-dark">{{ __('Proposed') }}</span></p>
          <blockquote class="border-start ps-3">{!! nl2br(e($p->proposed_text)) !!}</blockquote>
          <form method="post" action="{{ route('provenance-proposals.decide', $io->slug) }}" class="mt-3">
            @csrf
            <input type="hidden" name="proposal_id" value="{{ $p->id }}">
            <label class="form-label" for="text-{{ $p->id }}">{{ __('Your wording (used only with "Accept with edits")') }}</label>
            <textarea name="text" id="text-{{ $p->id }}" class="form-control mb-2" rows="3">{{ old('text', $p->proposed_text) }}</textarea>
            <button type="submit" name="action" value="accepted" class="btn atom-btn-white">{{ __('Accept') }}</button>
            <button type="submit" name="action" value="edited" class="btn atom-btn-white">{{ __('Accept with edits') }}</button>
            <button type="submit" name="action" value="declined" class="btn atom-btn-outline-danger">{{ __('Decline') }}</button>
          </form>
        @else
          @if($p->final_text)<blockquote class="border-start ps-3">{!! nl2br(e($p->final_text)) !!}</blockquote>@endif
          <p class="text-muted small mb-0">{{ __('Decided by :user on :date', ['user' => $userNames[$p->decided_by] ?? '-', 'date' => $p->decided_at]) }}</p>
          @if($p->stale)
            <div class="alert alert-warning mt-3 mb-0">
              <p class="mb-1">{{ __('The accession now gives:') }}</p>
              <blockquote class="border-start ps-3 mb-2">{!! nl2br(e($p->current_text ?: __('(nothing)'))) !!}</blockquote>
              <p class="small mb-2">{{ __('The description was not changed. Edit it by hand if needed, then mark the change as seen.') }}</p>
              <form method="post" action="{{ route('provenance-proposals.decide', $io->slug) }}">
                @csrf
                <input type="hidden" name="proposal_id" value="{{ $p->id }}">
                <button type="submit" name="action" value="acknowledge" class="btn btn-sm atom-btn-white">{{ __('Mark as seen') }}</button>
              </form>
            </div>
          @endif
        @endif
      </div>
    </div>
  @endforeach

  <a href="{{ route('informationobject.edit', $io->slug) }}" class="btn atom-btn-outline-light">{{ __('Edit the description') }}</a>
</div>
@endsection

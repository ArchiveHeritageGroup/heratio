@extends('theme::layouts.1col')

@section('title', __('How AI use is recorded and how to verify it'))
@section('body-class', 'ai-evidence about')

@section('content')
<div class="mb-4">
  <h1>{{ __('How AI use is recorded, and how to check it yourself') }}</h1>
  <p class="lead">{{ __('Every AI contribution to a record, and every decision a person made about it, can be checked by anyone - an auditor, a court, a researcher - without trusting or running this system.') }}</p>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <h2 class="h4">{{ __('What is recorded') }}</h2>
    <ul>
      <li>{{ __('Each call to an AI model writes a receipt: the service, the model and its version, the time, and SHA-256 fingerprints of what went in and what came out.') }}</li>
      <li>{{ __('Receipts are written in a fixed canonical form (RFC 8785), hashed, and signed with an Ed25519 key. Each receipt carries the hash of the one before it, so the log is a chain: removing or changing one breaks every link after it.') }}</li>
      <li>{{ __('When a person replaces, accepts or rejects AI output, that is recorded with the reviewer and the time.') }}</li>
      <li>{{ __('Each AI service has a review policy. Every version of it is kept, so the policy in force on any date can be shown.') }}</li>
      <li>{{ __('Every AI contribution states its review status: accepted, edited, rejected, accepted without review under a named policy, not reviewed, or awaiting review. Silence is never an answer.') }}</li>
    </ul>

    <h2 class="h4 mt-4">{{ __('What is not recorded') }}</h2>
    <ul>
      <li>{{ __('Receipts hold fingerprints, not the full text sent to or returned by a model. The record keeps a short excerpt of what was proposed.') }}</li>
      <li>{{ __('Edits made by hand to a field that AI never touched are not part of this history.') }}</li>
      <li>{{ __('After the retention period the receipt contents may be removed; the hash and signature stay, so the chain still checks.') }}</li>
      <li>{{ __('This is evidence, not certification. It does not claim compliance with any law.') }}</li>
    </ul>
  </div>

  <div class="col-lg-6">
    <h2 class="h4">{{ __('How to verify a record') }}</h2>
    <ol>
      <li>{{ __('On the record page, open the AI history panel and choose Download evidence bundle. The file holds the receipts, the chain links, the overrides and decisions, the policy versions, the signing keys and a plain-language read-me.') }}</li>
      <li>{{ __('Fetch the published signing keys from :url and keep a copy.', ['url' => url('/.well-known/ai-inference-pubkey')]) }}</li>
      <li>{{ __('Check the bundle with the stand-alone verifier. It needs no network and no part of this system:') }}
        <ul>
          <li><a href="{{ route('ai-evidence.verifier') }}">{{ __('Open the verifier in your browser') }}</a> - {{ __('save the page to use it offline.') }}</li>
          <li>{{ __('Command line') }}: <code>php verify.php bundle.json --keys published-keys.json</code></li>
        </ul>
      </li>
      <li>{{ __('The verifier fails loudly, and names the item, on a broken chain, an unknown key, a missing link or any changed byte.') }}</li>
    </ol>
    <p class="small text-body-secondary">{{ __('The verifier is open source, in the tools/evidence-verifier folder of the Heratio source code.') }}</p>

    <h2 class="h4 mt-4">{{ __('Who can see it here') }}</h2>
    <ul class="small">
      <li>{{ __('Staff always see the AI history panel and can download bundles.') }}</li>
      <li>{{ $panelPublic ? __('Visitors can see the AI history panel on published records.') : __('Visitors do not see the AI history panel at this institution.') }}</li>
      <li>{{ $bundlePublic ? __('Visitors can download evidence bundles of published records.') : __('Visitors cannot download evidence bundles at this institution; ask the institution for one.') }}</li>
    </ul>
  </div>
</div>
@endsection

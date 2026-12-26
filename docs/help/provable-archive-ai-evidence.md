> Heratio Help Center article. Category: AI & Automation / Provenance.

# Provable archive - record AI history, evidence bundles and the verifier

Heratio lets an outsider - an auditor, a court, a researcher - check every AI contribution to a record, and every human decision on it, without trusting or running Heratio. Three pieces do this: the **AI history panel** on a description page, the **evidence bundle** you download from it, and the **stand-alone verifier** that checks the bundle offline.

It builds on what Heratio already records. Every AI call writes a signed, hash-chained inference receipt (see the Article 12 guide); human corrections and review decisions are kept with the reviewer and the time; each AI service has a review policy (see the Article 14 guide).

## The AI history panel

On a description page the panel lists every AI contribution that touched the record, newest first:

| Column | What it shows |
| --- | --- |
| Date | When the AI produced the output. |
| Service and model | The AI service (summary, translation, entity extraction and so on), the model and its version. |
| Field | The field the output was for. |
| Proposed | A short excerpt of what the AI proposed. |
| What a person did | The review status, a sentence explaining it, and the reviewer and date where names may be shown. |
| Receipt | The number of the signed inference receipt, or "none found". |

: The columns of the record AI history panel

The review status is always stated. Silence is never an answer:

| Status | Meaning |
| --- | --- |
| Accepted by a person | A reviewer confirmed the AI output. |
| Edited by a person | A reviewer replaced the AI output with their own text. |
| Rejected by a person | A reviewer turned the output down. |
| Accepted without review under policy | The output was applied and the service's policy in force on that date did not require review. The policy and its version are named. |
| Not reviewed | The output was applied, the policy required review, and none is recorded. |
| Awaiting review | A proposal in a review queue; nothing was written to the record yet. |

: Review statuses (labels can be changed in the Dropdown Manager, taxonomy `ai_review_status`)

**Who sees it.** Staff who may edit the record, and administrators and editors, always see the panel. Visitors see it on published records only when the institution switches it on (below). Withheld records never show it to visitors.

**Receipt matching.** A contribution is matched to its receipt by the SHA-256 fingerprint of the AI output, choosing the receipt nearest in time. "None found" means no receipt carries that output, for example work done before receipts were kept.

## Downloading an evidence bundle

Choose **Download evidence bundle** in the panel. You get one JSON file for the record holding:

- the signed inference receipts, in their original format, and the chain links from the first to the last of them, so you can see nothing was removed in between;
- each AI contribution with its stated review status, the human overrides, the review decisions (with the exact text their own receipt fingerprinted) and the review policy version in force at each date;
- every signing key with its history - active, retired or compromised;
- a plain-language read-me at the top of the file;
- a manifest of SHA-256 hashes of all of the above, signed with the institution's Ed25519 signing key.

Staff can also download one bundle for a selection of up to 100 records at `/evidence/bundle?ids=12,34,56`.

Visitors can download a bundle only when the institution allows it. A visitor bundle withholds reviewer names unless names are switched on, and leaves out the review-decision texts that name a reviewer.

## Verifying a bundle

1. Fetch the institution's published keys from `/.well-known/ai-inference-pubkey` and keep a copy.
2. Check the bundle with the stand-alone verifier, on any machine, with no network:
   - in a browser: open `/evidence/verifier` (or `tools/evidence-verifier/index.html` from the Heratio source), save it if you want to use it offline, choose the bundle and paste the keys;
   - on the command line: `php verify.php bundle.json --keys published-keys.json`.
3. The verifier says **VERIFIED** or **NOT VERIFIED**, and names every failing item: a changed receipt, override, decision or policy, a missing or extra item, a broken chain, a missing link, or an unknown key. Notes (for example a key marked compromised) do not fail the check but should be read.

The public page `/evidence/about` explains to visitors what is recorded, what is not, and how to verify it.

## What it proves, and what it does not

- A receipt that verifies was signed by the named key and has not changed since.
- Overrides, decisions and policies have not changed since the bundle was made. A review decision also carries the text its own receipt fingerprinted, so it is tied to the chain.
- Receipts hold fingerprints, not full model input and output. After the retention period receipt contents may be removed; the hash and signature stay and the chain still checks.
- It is evidence, not certification. It makes no claim of legal compliance.

## Settings (administrators)

The **AI evidence settings** page (`/admin/ai-compliance/evidence`) has three switches, all off on a new install:

| Setting | Effect |
| --- | --- |
| Show the AI history panel to visitors | Visitors see the panel on published records. |
| Let visitors download the evidence bundle | Visitors can download bundles of published records. |
| Show reviewer names to visitors | Names appear in the panel and in visitor bundles. |

: Evidence settings for visitors (staff always see the panel, names and bundles)

## Policy versions

The review policy of each AI service is versioned. Every save on the Human oversight page records a new version with its hash and the time it came into force, so a bundle can name the policy that applied on the date of each contribution. Versions are kept for good. For contributions older than the first recorded version the earliest version is shown and the explanation says it is dated after the contribution.

## For operators

- The migration `2026_12_26_210000_ai_evidence_bundle_1850` creates `ai_oversight_policy_version`, records the current policies as their first versions, seeds the `ai_review_status` dropdown and the three settings.
- Bundles are signed with the same install key as the inference receipts. If that key cannot be read, the download answers 503 and nothing unsigned is served.
- Chain links are included for spans of up to 20,000 receipts; past that a bundle includes each receipt's own link only and says so.
- To show the panel on another page, include `ahg-ai-compliance::evidence._panel` with `objectId` and `slug`.

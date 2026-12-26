> Heratio Help Center article. Category: Records Management.

# Decision Records

Public bodies and regulated institutions now let software screen applications, approve licences, refuse claims and grant benefits. When one of those decisions is challenged, the decision-maker has to produce the record of what happened: what the system was given, which rules and model it ran, under what authority, whether a person looked at it, and what the applicant was told. In South Africa that duty falls under Uniform Rule 53(1)(b), with 15 days to comply. Other jurisdictions have their own versions of the same rule.

Most decision systems keep these records badly. Refusals are kept worse than approvals, and a system failure that quietly came out as "declined" is often indistinguishable from a real refusal. The Decision records module keeps those records for the systems that make the decisions. It does not make or audit decisions, and it is not legal advice.

Open it at **Admin > Decision records** (`/admin/decision-records`). The pages are for administrators.

## How records arrive

Each decision system posts to the capture API as things happen:

- when a request is received (the intake), and
- when a decision is made.

Recording the intake separately matters. A request that never gets a decision would otherwise leave no trace at all; with an intake on file, it shows up in the overdue report once the period allowed for a decision has passed.

Every intake, decision and later disposal is canonicalised (RFC 8785 JSON), added to a SHA-256 hash chain and signed with the install's Ed25519 key the moment it arrives. The receipt goes back to the system in the API response. Receipts carry hashes rather than content, so a record whose content is later disposed of still leaves an intact, verifiable chain.

## Outcome classes

Every decision must say what kind of outcome it is. Posting a decision whose `outcome.class` is missing, or is not one of the classes in the Dropdown Manager (taxonomy **Decision Outcome Class**), is refused with an "Unclassified outcome" error and nothing is stored.

The classes shipped with the module are Approved, Approved in part, Refused on the merits, Referred for a human decision, System failure (fell back to a default outcome), Not decided (lapsed, timed out or abandoned) and Withdrawn by the requester. Each one has a kind in its metadata (`merits`, `failure` or `no_decision`). The kind drives the reports and is how a refusal on the merits is told apart from a failure. You can add classes in the Dropdown Manager; give each new one a kind.

## Registering a decision system

Go to **Decision systems > Register a decision system** and fill in:

- **Code** - the short identifier the system sends with every post.
- **Name** and **Operated by** - the system and the body that runs it.
- **Authority** - the power under which the system acts. A decision that states its own authority overrides this.
- **Days allowed for a decision** - sets the due date for each request.
- **Disposal class** - chosen from the classes records managers maintain under Records management. It sets the retention period of every decision record from this system.
- **Archival series** (optional) - the record id of the series the decision records are filed under. A records management legal hold on that series, or on a file or fonds above it, also holds the decision records.
- **Only this API key may post** (optional) - binds the system to one key, so another key cannot post in its name.

## The API key

Create a key under your API keys and give it the **decision-capture** scope. Only administrators and editors can hold this scope, and a key never carries more than its creator holds today: if the creator loses the role or is disabled, the key stops working.

## The capture API

All calls are JSON with the key in the `X-API-Key` header (or `Authorization: Bearer`).

`POST /api/v2/decision-records/requests` records an intake:

```json
{ "system": "grants", "request_ref": "APP-2027-0001", "subject_ref": "APPLICANT-88412",
  "request_type": "grant application", "received_at": "2027-01-05T09:12:00Z" }
```

Posting the same request again returns the existing record instead of a duplicate.

`POST /api/v2/decision-records/decisions` records a decision:

```json
{
  "system": "grants",
  "request_ref": "APP-2027-0001",
  "decided_at": "2027-01-05T09:14:30Z",
  "outcome": { "class": "refused", "code": "R7", "summary": "Income above threshold" },
  "inputs": [
    { "name": "declared income", "value": 182000 },
    { "name": "bank statement", "sha256": "<64 hex characters>", "pointer": "docstore://statements/0001.pdf" }
  ],
  "versions": { "ruleset": "grant-rules 4.2", "model": "risk-score 2026.11", "configuration": "cfg-77" },
  "authority": "Section 5(2) of the Grants Act",
  "trace": [ { "step": "eligibility", "result": "pass" }, { "step": "income test", "result": "fail" } ],
  "human_step": { "involved": false, "statement": "No person reviewed this decision before it was sent." },
  "reasons": { "sent": true, "text": "Your declared income is above the threshold in rule 7.", "sent_at": "2027-01-05T09:15:00Z", "channel": "email" }
}
```

A few rules the API enforces:

- Each input carries its value, or its `sha256` and a `pointer` to where the original is held. Large documents should be sent as hash and pointer; bodies over 2 MB are refused.
- The rule-set version is required. Model and configuration versions are optional, because a purely rule-based system has neither.
- `human_step.involved` is always required. With no human step, `human_step.statement` must say so in words; with one, give the `role` and the `action` (and the `actor` and time if you have them).
- `reasons.sent` is required; when reasons were sent, give their text.
- If no intake was posted, include `subject_ref` and the intake is recorded together with the decision.
- A second decision for the same request is refused with 409. Records are never overwritten.

`GET /api/v2/decision-records/requests/{system}/{request_ref}` returns what is stored for a request, with its receipts.

## Reports

The **Reports and requests** page shows, for one system or all, over any date range:

- decisions by outcome class per month, with the failure rate;
- requests with no decision after the period allowed;
- decisions with no human step;
- headline counts by kind of outcome.

Below the reports is the list of requests. Open one to see the full record, its receipts (each re-checked when the page opens) and any hold.

## Review bundle

On a request's page, **Download review bundle** produces one ZIP for that request. To gather everything about one person, use **Review bundle for one person** at the foot of the reports page and enter their subject reference.

The bundle holds, for each request: the decision record (inputs or their hashes and pointers, rule-set, model and configuration versions in force, authority, processing trace, outcome and class, human step, reasons sent); a plain-language summary; the intake; the signed receipts; and the record as RiC-O with PROV-O. It also contains a manifest of file hashes, the public key, a README and `verify.php`.

Anyone with PHP 8.1 or later can unpack the bundle and run `php verify.php`. It needs no network and no database. It checks every file against the manifest, recomputes each receipt from its canonical form, verifies the signatures, and checks that each decision record matches the hash its signed receipt carries, then prints `RESULT: VERIFIED`. A changed record fails the check.

On the server, `php artisan decision-records:verify-chain` checks the continuity of the whole chain.

## Retention, legal holds and disposal

Retention comes from the system's disposal class and is worked out from the decision date when the record is captured. Records managers own the period, through the disposal class.

Legal holds block disposal, as they do for any record. Place one from a request's page (this request, or every request of this person) or under **Legal holds** (one person, or a whole system). A records management legal hold on the system's archival series counts as well. Releasing a hold needs a reason.

**Dispose of this record** on a request's page is refused while any of those holds is active and while the retention period has not ended. Disposal removes the record's content. Its identity, its content hash, a signed disposal event in the chain and an entry in the audit trail all stay, so the disposal is itself on record.

## Handover to archival custody

When records leave the operational store for the archive, use **Handover**. Choose the system and the period (by date received) and state the rights and preservation requirements. Heratio creates an accession with the operator as source, a custodial history that cites the chain positions, the rights and preservation requirements, and (where the CAAIS profile is installed) the extent and the physical and legal transfer events. Each request handed over points at the accession, and requests already handed over are not included again.

## Linked data

Each record can be exported as RiC-O with PROV-O (JSON-LD) from its request page. The record is a `rico:Record` generated by a `rico:Activity` / `prov:Activity`. The system is a `rico:Mechanism` / `prov:SoftwareAgent` acting for the operating body, and the rule-set and the authority are `rico:Rule`. The output is validated with SHACL against the RiC-O conformance shapes and the module's own decision record shapes. It will be aligned with the OpenRiC decision-record work once that is published.

> Heratio Help Center article. Category: User Guide.

# Reparative Description Review

Catalogues written decades ago carry the language of their time. Colonial framing, outdated names for peoples, racial classifications, ableist and gendered terms, sentences that describe people as objects acted upon - they sit in scope notes, authority histories, subject terms and image captions. Heratio already controls who may see culturally sensitive material. Reparative description review deals with the wording itself: it finds the terms, puts each one in front of a person, keeps the original text as evidence, and records why every change was made or not made.

Nothing is rewritten automatically. A scan only flags; a reviewer decides.

Open it from **Admin > Data Quality > Reparative description review** (`/admin/reparative`). Staff who may edit records can scan, review and write content notes. Guideline packs and settings sit behind the administrator gate.

## How it fits together

1. **Guideline packs** hold the terms to look for, each with a category, a severity, an explanation, suggested alternatives and a source.
2. A **scan** compares text with the active packs and stores every hit by record, field and position.
3. The **review queue** lists open matches. A reviewer accepts a revision, edits it, keeps the wording with a reason, or defers.
4. An accepted revision becomes a **new version** of the record. The earlier text stays in the history, and the decision records who decided, why, and under which rule.
5. Where harmful wording stays - a quoted historical title, an inscription - a **content note** explains it on the public page.
6. **Reports** show progress, and **exports** carry the current text, the earlier text and the notes.

## Guideline packs

A pack is a list of terms. Each term has a pattern (a word, a phrase or a regular expression), a category from the Dropdown Manager (`reparative_category`), a severity of high, medium or low, an explanation, suggested alternatives, a citation, and exemptions. By default a term is not flagged when it appears inside quotation marks, after "formerly known as", "historically referred to as" or "originally titled", when it is followed by [sic], or when it matches one of the rule's own exempt contexts.

Heratio ships one **neutral starter pack** of 31 terms, taken from the MicroPasts Cultural Sensitivity Auditor list (MIT licence, credited in the pack and in its NOTICE file). Treat it as a starting point, not an authority.

**Market and language packs are written with communities, not by the vendor.** A pack for South Africa (apartheid-era racial classifications, Afrikaans terms), for Zimbabwe, or for any other market or language has to be written and reviewed with the source communities and subject experts it concerns. Heratio does not ship one it invented. Each pack carries its own authors, version, licence and source, and the pack form asks for the authors and reviewers before it will save.

Under **Guideline packs** an administrator can create a pack, add and edit its rules, switch a pack or a rule off, and import or export packs:

- **Import** accepts the MicroPasts JSON and CSV guideline formats, so lists move between Heratio and that tool. A file exported from Heratio imports back unchanged. Category codes the Dropdown Manager does not hold yet are added to it.
- **Export** gives JSON or CSV in the same format.
- A pack can also ship in its own package and register its file; **Install registered packs** (or `php artisan ahg:reparative-packs --sync`) installs any that are not installed yet. A new version installs beside the old one, so earlier decisions keep pointing at the version they used.

## Scans

The scan reads every ISAD(G) text field of a description, its notes, authority record text, term names, the captions of attached files and the text alternatives written for images. It is deterministic and uses no AI.

On the overview page choose a scope: one collection and everything under it, one record, records changed since the last full scan, or everything. A scheduled job, **Reparative Description Scan** (`ahg:reparative-scan --changed`), runs weekly on Sunday morning and picks up changed records; it can be switched off or retimed under the cron jobs settings. From the command line:

```
php artisan ahg:reparative-scan --collection=1234
php artisan ahg:reparative-scan --record=5678 --entity=actor
php artisan ahg:reparative-scan --changed
```

A rescan replaces a record's open matches. A match kept as is or deferred is not raised again while the same rule finds the same words in the same field.

## Reviewing a match

The queue can be filtered by status, severity, category, kind of record and collection. Open a match to see the words in context, the explanation, the alternatives and the source. High-severity terms are blurred until you click them, so long sessions are easier on staff; this can be switched off under **Settings**, and which severities blur is set in the Dropdown Manager (`reparative_severity`, metadata `blur`).

The revised text box starts with the first suggested alternative swapped in. Then choose:

- **Revision accepted** - save the proposed text.
- **Revision edited and accepted** - save the text as you changed it.
- **Kept as is** - leave the wording. A reason is required, for example that the words are a quoted historical title. Without one the decision is refused.
- **Deferred** - set the match aside; it stays visible under the Deferred filter.

A revision is refused if the field has changed since it was scanned; scan the record again first. After a revision the record is rescanned, because the positions of its other matches have moved.

## The original is never lost

Descriptions and authority records are versioned by Heratio's version control. When a revision is accepted, Heratio captures a baseline version first if the record has none, writes the change, and captures a new version. The earlier text stays in **Version history** on the record and can be compared or restored there. For terms, notes and captions, which are not versioned, the full earlier text is kept with the decision.

Every decision records the outcome, the reviewer, the reason, the original and revised text, and the guideline used: pack code, pack version and rule. It is also written to the audit trail. **Reparative history** on a record shows all of this side by side.

## Content notes

A historical-context note or content note explains wording a record keeps. Add one while deciding (the **Add a content note** section on the review page), from a record's reparative history, or under **Content notes**. Note types come from the Dropdown Manager (`reparative_note_type`). A public note shows on the record page beside the cultural notices, in the REST API (`content_notes` in the description response) and in the exports. A note that is not public is for staff only.

## Optional AI suggestion

Switched off by default. With it off, nothing is sent to any AI service.

An administrator can switch it on under **Settings**. A reviewer can then ask for a suggested revision or a suggested note. The request goes through the AHG AI gateway using the site's language model configuration, never a key held in the browser, and the inference is logged with a receipt. The suggestion is shown, labelled as AI-generated, and is never applied by itself: a person decides, and when the suggestion is used the decision is recorded under the AI oversight policy. Records or collections excluded from AI processing are never sent, and a halted language-model policy stops the request.

## Reports

**Reports** shows matches by category and severity, progress by collection (matches, decided, deferred, open), decisions by outcome, and an audit report of every decision for a collections committee, with a date range and a CSV download.

## Exports

- **IIIF**: the presentation manifest of a description lists its public content notes and the earlier text of reviewed fields as metadata.
- **Linked Art** and **RiC-O with PROV-O**: from a record's reparative history. Each revision is a PROV entity that `prov:wasRevisionOf` the earlier text, generated by a review activity that used the guideline. The RiC-O record export carries the same, and content notes as `rico:descriptiveNote`.
- **REST API**: `GET /api/v2/descriptions/{slug}` includes `content_notes` and `revisions`.

## What it does not do

It does not rewrite text without review, and it never deletes original text.

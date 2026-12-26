> Heratio Help Center article. Category: Collections Management / Accessions.

# Accession Management

> **Who can open accession pages:** staff only - administrators, editors and contributors. Other signed-in accounts, such as researchers, are refused.

## A Guide for Archivists and Registrars

---

## What is accession management?

An accession is the record of a body of material arriving at your institution. Accession management gives you the full intake workflow: creating the accession record, linking the donor or transferring body, appraising and valuing the material, recording its physical containers and rights, working a checklist, and finally promoting it into a catalogued archival description.

```
Material arrives -> Accession created -> Appraised / valued -> Checklist worked
        -> Finalised (accepted) -> Archival description created
```

Browse accessions at `/accession/browse`. Staff tools live under `/accession/...`.

---

## Key features

- Create, edit, and browse accession records with auto-generated accession numbers.
- Link one or more donors to an accession.
- Appraisal (significance and recommendation) and monetary or insurance valuation.
- Physical container and storage tracking.
- Rights records that can be inherited by the resulting archival description.
- An intake checklist, file attachments, and a chain-of-custody timeline.
- A status workflow with configurable finalisation gates.
- Dashboard, intake queue, valuation report, and CSV export.

---

## Creating and editing an accession

1. Go to **Add accession** (`/accession/add`).
2. Complete the core fields:

| Field | Notes |
|-------|-------|
| Accession number (identifier) | Required and unique. Can auto-generate the next number in the sequence, or be entered by hand. |
| Acquisition date | Required. The date of receipt. |
| Source of acquisition | Required. Immediate source, date, and method. |
| Location information | Required. Where the material is physically held. |

3. Add administrative detail as needed: acquisition type, resource type, title, creators, related dates, and events.
4. Save. To edit later, open `/accession/{slug}/edit`.

Alternative identifiers, related dates, and events are entered as repeatable rows. The acquisition type, resource type, event type, and identifier-type lists are all drawn from the Dropdown Manager rather than hard-coded.

---

## Linking a donor

From the accession edit form, search for an existing donor and link them. An accession can carry more than one donor. Links can be added or removed at any time using the link and unlink actions on the record.

On the edit form, under **Related donors**:

- **Add new** opens the donor dialog. Pick an existing donor from the list as you type, or type a new name to create a donor.
- **Edit row** opens the donor's contact details. If you type another name here, that other (or new) donor is linked instead; correct a spelling on the donor's own page.
- **Delete row** takes the donor off this accession when you save. The donor record and its contact details stay.

Nothing changes until you save the accession.

---

## The intake workflow

Each accession has a status that moves through the workflow:

```
draft -> submitted -> under_review -> accepted
                                   -> rejected
                                   -> returned
```

**Finalising** an accession promotes it to *accepted*. Before that is allowed, any configured gates must be satisfied - for example a signed donor agreement or a completed appraisal, if those gates are switched on in settings. The system checks the gates server-side and blocks finalisation until they are clear.

Staff workflow tools:

| Tool | URL | Purpose |
|------|-----|---------|
| Dashboard | `/accession/dashboard` | Totals by status and priority, recent activity |
| Intake queue | `/accession/intake-queue` | Accessions not yet marked complete |
| Valuation report | `/accession/valuation-report` | Accessions with valuation and appraisal data |
| Appraisal templates | `/accession/appraisal-templates` | The templates appraisals can be scored against |
| Intake settings | `/accession/intake-config` | Default processing status and priority for new accessions |
| Numbering | `/accession/numbering` | The mask new accession numbers are made from |
| CSV export | `/accession/export-csv` | Download the accessions list |

---

## Appraisal, valuation, containers, rights

For any accession you can open dedicated screens. Checklist, Appraisal, Valuation, Attachments and Timeline are under **More > Intake** at the foot of the accession page; Rights is under **More > Create new rights**. The dashboard's buttons open the appraisal templates, intake settings and numbering.

- **Appraisal** (`/accession/{id}/appraisal`) - record significance (low to exceptional) and a recommendation (accept, reject, partial, defer), optionally scored against an appraisal template.
- **Valuation** (`/accession/{id}/valuation`) - record monetary, insurance, or replacement value.
- **Containers** (`/accession/{id}/containers`) - boxes, folders, and other holdings with barcodes, dimensions, and condition.
  When container barcodes are switched on, type or scan a barcode and choose Lookup to show only that container; clear the box and look up again to see them all.
- **Rights** (`/accession/{id}/rights`) - rights basis, holder, restriction type, and grant acts. Rights flagged to inherit are pushed to the archival description created from the accession.
- **Attachments** (`/accession/{id}/attachments`) - deeds of gift, photographs, correspondence, inventories.
  Office documents, PDFs, images, text and email files up to 50 MB are accepted. Select a file name to download it.
- **Checklist** (`/accession/{id}/checklist`) - intake steps; each item records who completed it and when.
- **Timeline** (`/accession/{id}/timeline`) - the chain-of-custody event log.

---

- **Deaccession** (`/accession/{id}/deaccession`) - the date, scope, reason, extent and description of each deaccession are shown on the accession record.

The **?** icons next to the fields on the accession and description forms open a short explanation of the field.

Deleting an accession also deletes what was recorded on it: appraisals, valuations, containers, rights, checklist, timeline, deaccessions and attached files. The archival descriptions made from it are kept.

## Creating an archival description from an accession

Once an accession is finalised, use **Create information object** (`/accession/{slug}/create-io`) to materialise a new archival description from the accession's metadata. The description is linked back to the accession, and (if rights inheritance is enabled) the accession's rights are copied across.

---

## Configuration

Intake behaviour is configured under `/accession/intake-config` and `/accession/numbering`:

- **Numbering mask** - the pattern used for new accession numbers (for example a year plus a zero-padded sequence).
- **Auto-assign** - optionally assign a new accession to the user creating it.
- **Finalisation gates** - require a donor agreement and/or an appraisal before an accession can be accepted.
- **Default priority**, **default checklist template**, and **default appraisal template**.
- **Rights inheritance** - whether accession rights flow to created descriptions (on by default).

Enumerated values (acquisition types, resource types, processing statuses and priorities, event types) are managed in the Dropdown Manager.

---

## References

- Source: `packages/ahg-accession-manage/`
- Issue: [GH #540](https://github.com/ArchiveHeritageGroup/heratio/issues/540)

## Creating the archival description

**Create archival description**, on the accession page and in its **More** menu, makes a description with the accession's title, number and scope and content, links it to the accession and opens it for editing.

## Provenance from the accession

When a description is made from an accession, or linked to one on the accession's edit form, Heratio proposes two fields for it:

| Description field | Taken from the accession |
| --- | --- |
| Archival history (ISAD(G) 3.2.3) | Custodial history (CAAIS 2.2) |
| Immediate source of acquisition (3.2.4) | Sources of material (CAAIS 2.1), the acquisition method (CAAIS 1.5) and the accession date |

Nothing is written to the description until you decide. After **Create archival description**, Heratio opens **Provenance from accessions** (`/informationobject/{slug}/provenance-proposals`) whenever there is something to propose. For each proposal choose **Accept**, **Accept with edits** (your wording is used) or **Decline** (the field stays as it is). The decision, who made it and when are kept on the page.

Where several accessions feed one description, each one is offered separately. Accepted text is added after any text already in the field, so nothing typed by hand is lost. Sources marked confidential on the accession are never proposed, because a description can be public.

If an accession changes after a decision, the description is not touched. Its Accession area shows **An accession changed after its provenance was confirmed**, and the proposals page shows the new wording next to the old. Edit the description by hand if needed, then press **Mark as seen**. Staff see waiting proposals in the same place.

The RiC-O export of a description now carries its archival history, its immediate source of acquisition, and each accession as an event with its non-confidential source agents.

## Offers and material not kept

Record every offer made to the archive, including the ones you turn down, under **Accessions > Offers** (`/accession/offers`). An offer exists before any accession: who offered it (a donor record, or a name typed in), what was offered, its extent, the dates of the material and the date of the offer. Each offer gets a reference such as `OFF-2026-0001`.

Every offer ends with one outcome. The outcomes and reasons are lists in the Dropdown Manager (**Offer Outcome** and **Offer Decision Reason**):

| Outcome | What happens |
| --- | --- |
| Accepted | An accession is made from the offer, with the donor linked, and the offer keeps a link to it |
| Accepted in part | As accepted; a reason is required, to explain what was not taken |
| Declined | A reason and the decision-maker are required; Heratio refuses to save the decision without them |
| Referred to another repository | A reason, the decision-maker and the repository's name are required |
| Withdrawn by the donor | Recorded as it stands |

You can score the offer against an appraisal template (**Appraisal criteria used**), and the scores are kept with the decision. Choose a disposal class for the decision record itself. Heratio works out when it falls due under the disposal authority. Set a default class with the setting `accession_offer_disposal_class_id`.

**Material not kept.** When part of an accepted accession is appraised out, open the accession and use **Record material not kept**. It records the same fields with a reference such as `APO-2026-0001`, linked to the accession. A reason is required. The accession page lists the offer it came from and any material appraised out of it.

**Search and report.** The Offers page filters by donor or name, date range, outcome and kind. **Outcome report** counts offers by outcome and reason over a period, with a CSV download. Each offer page links to its RiC-O form, which records the appraisal as an activity with its outcome, reason and decision-maker, even when nothing was acquired.

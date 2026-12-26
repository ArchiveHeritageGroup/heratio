> Heratio Help Center article. Category: Collections Management / Accessions.

# Transfer offers and selection

A government department, or any other transferring body, usually offers an archive more than the archive wants. This module lets the department send its list first, lets the archive tick the items it will take on, and moves only those items. What arrives is checked against what was chosen, and the items received become one accession with a preservation package (AIP). Items the archive does not take on go back to the department's disposal process, so no record is left without a decision.

It works for any national, provincial or state archive. The workflow itself carries no country's rules. A destination is set up per archive, and a jurisdiction module can supply its own packaging: the NARSSA module packages transfers in its own format (manifest.csv, EAD per item, METS), and other destinations use the general Heratio package.

## The steps

1. **The department offers a manifest.** No files are sent. Each line carries the reference, title, dates, extent, format, disposal authority or schedule code, access restrictions and condition.
2. **The archive decides line by line.** Each line is marked *Take on*, *Do not take on* or *Query*. *Do not take on* needs a reason from the list (the same reasons used for declined offers) and can carry a note. A query needs the question written down. Heratio keeps who decided each line and when.
3. **The archive sends the selection.** Every line must have a decision first. The department then sees the outcome of each line. The selection is also recorded as the outcome of the offer under **Accessions > Offers**, so the appraisal is on record even for what was not taken.
4. **Lines not taken on go back to the department.** A line that names one of the department's records in Heratio gets a disposal action of type *Review* in the records management disposal queue, where the department retains or destroys it under its disposal authority. A line from an outside system is returned in the decision document instead. A record under legal hold cannot be put forward; the line shows why.
5. **The selected items are packaged and sent.** Only lines marked *Take on* go into the package, each with a SHA-256 checksum. Lines still under query wait for a later transfer. The department, or the archive on its behalf, then marks the transfer as sent.
6. **The archive checks the receipt.** Heratio compares what arrived with what was selected and lists three kinds of problem: selected but not received, received but not selected, and checksum failed. The receipt cannot be closed while any problem has no recorded resolution.
7. **Ingest.** The items received become one accession, linked to the offer. Its CAAIS profile is filled from the manifest: the department as source of material, the custodial history, the rights and access restrictions as a rights record, and the physical and legal transfer events with the disposal authority. Heratio creates a description for the transfer with one child description per item, all linked to the accession, so the custodial history and source are proposed for them (see *Provenance proposals*). Finally it builds an AIP from that description.

## Who does what

- **Departmental records officers** sign in to the archive's Heratio. An administrator adds the user to the *departmental records officer* group and names them as an officer of their transferring body. They can submit offers, see the decisions, answer queries, and package and send the selected items, for their own body only.
- **Archive staff** (administrators and editors) decide lines, send the selection, check receipts, record resolutions and ingest.

## Where to find it

- **Transfer offers:** `/transfer/offers` - the list, filtered by status.
- **Submit an offer:** `/transfer/offers/add` - fill in the offer details and either upload a manifest (CSV or JSON) or type up to ten lines.
- **One offer:** the manifest with each line's decision, the buttons for the next step, and any receipt discrepancies.
- **Decision document:** a link on each offer downloads the decision as JSON.
- **Reports:** `/transfer/offers/report` - offers by department and status, take-on rate, reasons for not taking on, transfers overdue after selection, and receipts with discrepancies.

## Manifest file

A CSV manifest has a header row with these columns, one line per row: `reference`, `title`, `dates`, `extent`, `format`, `disposal_authority`, `schedule_code`, `access_restrictions`, `condition`, `record_id`. Reference and title are required. `record_id` is the id of the department's own record in this Heratio, when there is one.

A JSON manifest uses the format `heratio-transfer-manifest/1`:

```json
{
  "format": "heratio-transfer-manifest/1",
  "body": "DEPT-WORKS",
  "destination": "NAT-ARCHIVE",
  "reference": "DW/2026/7",
  "title": "Works files 1990-1995",
  "custodial_history": "Created and kept by the departmental registry.",
  "rights_statement": "Government copyright.",
  "disposal_authority": "DA-12",
  "lines": [
    {"reference": "DW/1", "title": "Roads planning", "dates": "1990-1992", "extent": "2 boxes"}
  ]
}
```

## API

A department running its own Heratio, or another records system, can exchange offers and decisions over the API with an API key:

- `POST /api/v2/transfer/offers` submits a JSON manifest (needs the `write` scope).
- `GET /api/v2/transfer/offers` lists the offers the caller may see.
- `GET /api/v2/transfer/offers/{reference}` returns the decision (`heratio-transfer-decision/1`): each line's decision, reason, who decided and when, and what happened to lines not taken on. Decisions appear only once the archive has sent the selection.
- `POST /api/v2/transfer/offers/{reference}/lines/{line number}/answer` answers a query, with `answer` in the body.

The caller must act for the transferring body: a key the archive has bound to that body, a records officer of the body, or archive staff. A key carries no more than its owner's rights, so the account that owns a department's key needs API read and write access on the archive's system.

## Setting up

Administrators set this up on **Transfer offers > Set-up** (`/transfer/setup`, also under **Records and vocabularies** in the admin menu):

- **Transferring bodies:** code, name, jurisdiction, and optionally the id of the API key bound to the body, so a department's own system can submit offers with it.
- **Destinations:** code, name, level (national, provincial or other), jurisdiction, and the packager: `manifest` for the general Heratio package, `narssa` for the NARSSA format. Jurisdiction modules can add their own packagers.
- **Records officers:** on each body's row, type a username and press **Add**. The user is linked to the body and put in the *departmental records officer* group, so they can submit offers and see decisions for that body only. **Remove** takes them off the body; they leave the group when they are an officer of no other body.

Statuses, line decisions, receipt problem types and destination levels are in the Dropdown Manager (`transfer_offer_status`, `transfer_line_decision`, `transfer_receipt_issue_kind`, `transfer_destination_level`). Reasons for not taking a line on are the offer reasons (`accession_offer_reason`). The number of days a department has to send the selected items after selection is the setting `transfer_due_days` (default 90).

Packages are written under the uploads path in `transfer/` unless `heratio.transfer_path` is set; AIPs go to the preservation bag store unless `heratio.transfer_aip_root` is set.

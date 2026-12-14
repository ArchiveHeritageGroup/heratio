# Reports

> Heratio Help Center article. Category: Reports and Dashboards.

Run ready-made reports across descriptions, authorities, accessions, donors, repositories, storage, activity, and taxonomy; view high-level dashboards on collection health, growth, data quality, rights, preservation, and AI usage; and build, save and download your own reports with the Report Builder.

---

## Overview

The Reports area is the platform's central reporting hub. It groups three kinds of reporting:

- **Standard reports** answer common operational questions (what was accessioned, what has been described, who the donors are, where things are stored, who changed what).
- **Dashboards** give management-level overviews (how the collection is growing, how complete its descriptions are, how rights and preservation are covered, how much AI has assisted cataloguing).
- **The Report Builder** lets you build your own report: pick what to list (gallery artworks, museum objects, archival descriptions, accessions, loans, valuations or exhibitions), the columns, filters and sort order, save it, and download it as CSV, Excel or PDF.

The reports dashboard is at `/reports`. Most standard reports and dashboards are administrator-gated; the main dashboard itself is available to any signed-in user.

---

## Key features

### Standard reports

Reached under **Admin > Reports** (`/admin/reports/...`). Each report can be filtered (for example by date range, publication status, level of description, or culture). The **CSV** button downloads every row that matches the filters, not just the page on screen, with each value under its own heading. On the browse reports the file holds all the fields, whichever columns you have hidden on screen.

The date boxes show the period in use. A report that opens with a period already filled in shows only that period: empty both boxes and search again to see everything. An end date includes the whole of that day.

- **Accessions** - accession records with identifier, title, scope, and dates.
- **Descriptions** - archival descriptions with their core ISAD(G) fields, filterable by publication status and level.
- **Authorities** - authority (actor) records with name, entity type, and dates.
- **Donors** - donor records with contact details.
- **Repositories** - repositories with identifier, name, and holdings.
- **Physical storage** - storage containers and locations.
- **User activity** - who did what and when, with the affected record.
- **Recent updates** - recently changed records across all record types, with name, identifier and a link to each record.
- **Taxonomy** - terms and how heavily each taxonomy is used.
- **Spatial analysis** - records with coordinates, exportable as GeoJSON for mapping.
- **Checksums integrity** - the status of file-integrity and merge jobs. The download button only appears while the merged file still exists.
- **Access report** - records under a restriction, with the reason: embargo, security classification, community protocol, cultural restriction or rights policy. The publication status is shown beside it; a record that is only in draft is not listed here, use **Publish** on the Browse Reports page for drafts.
- **Audit reports** - changes to descriptions (museum, gallery, library and digital asset records included), authorities, repositories, donors, storage, taxonomies and permissions, with the user, the date and the record. Changes that were not logged when they were made do not appear afterwards.

### Dashboards

- **Collections health** - cross-collection key figures: total records, published share, digital-surrogate share, actor and repository counts.
- **Catalogue growth** - headline totals plus a records-created-per-month trend and composition by level, repository, and digital presence.
- **Data quality** - ISAD(G) descriptive completeness across published records: for each core element, how many records are missing it, plus an overall completeness gauge.
- **Rights and access** - breakdown by publication status, rights-statement coverage, copyright status, and policy governance.
- **Preservation health** - fixity pass/fail and never-checked counts, missing-file flags, format-identification coverage, virus-scan posture, and a recent failures list.
- **AI usage** - how much AI has assisted the catalogue: total inferences, distinct records touched, breakdown by type and model, and the human-reviewed share.
- **North Star cockpit** and **Trust and transparency console** - single overview pages that link out to the platform's capability and trust surfaces (they link to each feature rather than re-implementing it).

### Report Builder

Build your own report without writing a query. Full guide: **Report Builder** in the Help Center.

- **Data sources** - gallery artworks, museum objects, archival descriptions, accessions, loans, valuations and exhibitions.
- **Columns** - tick the columns you want and number them to set their order. Each source offers its own columns, for example artist, medium, current value and currency for gallery artworks. The internal record number only appears if you choose the **Internal ID** column.
- **Filters and sort** - up to six filters (contains, is, is not, starts with, greater or less than, is empty, is not empty) and up to three sort levels.
- **Save, edit, copy, delete** - a saved report keeps its definition; open it any time to see the current data.
- **Download** - CSV, Excel (.xlsx) and PDF, each with every matching row.
- **Visibility** - private (you and administrators), or shared/public (everyone who can use the builder). Only the author or an administrator can change or delete a report.

---

## How to use

### Run a standard report

1. Go to **Reports** (`/reports`), or go directly to **Admin > Reports**.
2. Choose a report (for example **Descriptions** or **Accessions**).
3. Apply any filters offered (date range, publication status, level, culture).
4. Review the results on screen.
5. Where an export is offered, use the CSV export to download the data. Spatial analysis can also be exported as GeoJSON.

### View a dashboard

1. From the reports area, open the dashboard you need (for example **Collections health**, **Data quality**, or **Preservation health**).
2. Read the headline figures and charts. Dashboards are read-only and safe to open on a fresh, empty catalogue.

### Build a custom report

1. Go to **Admin > Reports > Report Builder** (`/admin/reports/builder`) and click **Create New Report**.
2. Give the report a name, and optionally a description, category and visibility.
3. Under **Data source**, choose what to list, for example **Gallery artworks**.
4. Tick the columns to show. Change the numbers beside them to change their order.
5. Add filters if you want only some rows, for example *Currency is ZAR* or *Current value greater than 100000*.
6. Choose a sort order, then click **Save report**.
7. The report opens with its results. Use **CSV**, **Excel** or **PDF** to download it, **Edit** to change it, **Copy** to start a new report from it, or **Delete** to remove it.

---

## Configuration

- **Access.** The main reports dashboard is open to any signed-in user. Standard reports, dashboards and the Report Builder need an administrator or editor account.
- **Public-user mode.** A platform setting can restrict reporting for non-privileged use: some reports are blocked entirely in this mode, and the descriptions report is forced to published records only. This protects unpublished and sensitive data.
- **Report visibility.** Each custom report is private, shared or public, and records who created it.
- **Restricted records.** Report Builder results leave out records under an active embargo, an ICIP protocol restriction, a security classification above public or an ODRL prohibition, records your access rules do not let you read, and another tenant's records.
- **PDF size.** A PDF holds at most 2,000 rows and says so when the report has more; CSV and Excel always hold every row.
- **Not yet available.** Scheduled delivery, share links, run history and dashboard widgets are not offered by the builder yet.

---

## References

- Source: packages/ahg-reports/
- GH Issue: https://github.com/ArchiveHeritageGroup/heratio/issues/615

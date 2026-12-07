> Heratio Help Center article. Category: Admin & Settings.

# Report Builder

## User Guide

Build your own list of artworks, objects, records, loans, valuations or exhibitions, save it, and download it as CSV, Excel or PDF.

## Overview

The Report Builder answers questions such as "which artworks are valued above R100 000?", "which loans end this month?" or "which accessions are still unprocessed?" without anyone writing a database query. You choose what to list, which columns to show, which rows to keep and in what order. The report is saved, so the next time you open it you see the current data.

Every report is built from one **data source**:

| Data source | What it lists |
| --- | --- |
| Gallery artworks | Artworks in the gallery collection, with artist, date, medium, dimensions, credit line, location, condition and the current valuation |
| Museum objects | Objects in the museum collection, with object name, maker, materials, techniques, culture, period, provenance and location |
| Archival descriptions | Fonds, series, files and items, with level of description, repository, dates of creation, extent and scope |
| Accessions | Accession records, with acquisition type, processing status, source and received extent |
| Loans | Incoming and outgoing loans, with partner, status, dates, insurance value and the objects on loan |
| Valuations | Every valuation, with the object, type, value, currency, date, valuer and whether it is the current one |
| Exhibitions | Exhibitions, with type, status, dates, venue, number of objects, visitors and budget |

: Report Builder data sources

## How to Access

1. Go to **Admin > Reports** and choose **Report Builder**, or open `/admin/reports/builder`.
2. You need an administrator or editor account.

The builder page lists the reports you can see, grouped by category.

## Creating a Report

1. Click **Create New Report**.
2. Under **Report details**, enter a **Report name**. A description, a category and the visibility are optional.
3. Under **Data source**, choose what the report should list, for example **Gallery artworks**. The column, filter and sort sections below change to match.
4. Under **Columns**, tick the columns to show. The number beside each ticked column sets its place in the report: 1 is the first column. A sensible set is ticked for you to start with.
5. Under **Filters**, add the conditions a row must meet (see below). Leave them empty to list everything.
6. Under **Sort**, choose the column to sort by and the direction. You can add a second and third sort level.
7. Click **Save report**. The report opens with its results.

The internal record number is never shown unless you tick the **Internal ID** column.

### Filters

Each filter is a column, a condition and a value. A row is listed only if it meets every filter.

| Condition | Example |
| --- | --- |
| contains | Medium contains *oil* |
| is / is not | Currency is *ZAR* |
| starts with | Identifier starts with *GAL-2026* |
| greater than, at least, less than, at most | Current value greater than *100000* |
| is empty / is not empty | Valuation date is empty (artworks never valued) |

: Filter conditions

- Type dates as YYYY-MM-DD, for example *2026-12-31*.
- For a column that shows a list value, such as loan status or valuation type, you can type the label you see (for example *Insurance*).
- For a yes/no column such as **Current**, type *yes* or *no*.

## Viewing a Report

Open a report from the builder list with **View**. The page shows:

- the data source, the number of rows, and the filters and sort in words;
- the results, 50 rows per page, with page links below;
- buttons to download, copy, edit or delete the report.

## Downloading a Report

| Button | File | Notes |
| --- | --- | --- |
| CSV | `.csv` | Every matching row. Opens in Excel, LibreOffice or any spreadsheet. |
| Excel | `.xlsx` | Every matching row. Headings are frozen and filterable; values and costs are real numbers you can add up. |
| PDF | `.pdf` | Ready to print or send. Holds up to 2,000 rows; a larger report says so at the bottom and the CSV or Excel file holds the rest. The Generated time at the top is local time (the server's timezone, or `HERATIO_DISPLAY_TIMEZONE` when it is set), with the zone shown, for example SAST. |

: Download formats

The headings in each file are the column names you chose, in your order, and each value sits under its own heading.

## Changing, Copying and Deleting

- **Edit** opens the same form with the report's current choices. Change anything, including the data source, and click **Save report**.
- **Copy** makes a new private report with the same choices, ready to change.
- **Delete** removes the report after you confirm. It never touches the records themselves.

## Who Can See a Report

| Visibility | Who can open it |
| --- | --- |
| Private | You and administrators |
| Shared | Everyone who can use the Report Builder |
| Public | Everyone who can use the Report Builder |

: Report visibility

Only the person who made a report, or an administrator, can edit or delete it.

## What Reports Leave Out

Report results follow the same access rules as the rest of Heratio. A report does not list:

- records under an active embargo;
- records restricted by an ICIP or traditional knowledge protocol;
- records with a security classification above public;
- records covered by an ODRL policy that prohibits use;
- records your access rules do not let you read;
- another tenant's records, when multi-tenancy is switched on.

For valuations, a valuation of a left-out record is left out too.

## Not Yet Available

Scheduled email delivery, share links, run history and dashboard widgets are not offered by the Report Builder yet. To share results, download the report and send the file.

## Common Uses

| Question | Data source | Columns | Filters |
| --- | --- | --- | --- |
| What is the collection worth? | Gallery artworks | Identifier, Title, Artist, Current value, Currency | Current value is not empty |
| Which artworks were never valued? | Gallery artworks | Identifier, Title, Artist | Current value is empty |
| Which valuations are due for renewal? | Valuations | Object title, Value, Valid until | Current is yes; Valid until at most 2027-06-30 |
| Which loans are out now? | Loans | Loan number, Partner institution, Status, End date | Direction is out |
| What did we exhibit this year? | Exhibitions | Title, Opening date, Closing date, Objects | Opening date at least 2026-01-01 |

: Common reports

## References

- Source: `packages/ahg-reports/` (ReportBuilderController, ReportSourceRegistry, ReportRunner, ReportExporter)
- Related: **Reports** in the Help Center for the standard reports and dashboards.

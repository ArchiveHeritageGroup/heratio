> Heratio Help Center article. Category: Import/Export.

# Data Ingestion Manager

## User Guide

OAIS-aligned multi-stage ingestion pipeline for batch import of archival records and digital objects. A 6-step wizard that sits between a basic CSV import and a full OAIS pipeline: Configure, Upload, Map & Enrich, Validate, Preview, Commit.

**Scanner / watched-folder capture** uses this same engine through a different entry point. For continuous capture from scanning stations - where files arrive one at a time instead of in one big batch - see the [Scanner / Capture user guide](scanner-capture-user-guide.md). The scanner reuses the ingest session, derivatives, virus scan, OCR, and SIP/AIP/DIP packaging you configure here - you do not need to re-learn anything.

## Commit runner (delivered 2026-04-24)

The wizard's **Commit** step now runs a real commit: `IngestCommitRunner` walks every valid `ingest_row`, creates the information object (via `InformationObjectService::create()`), attaches any mapped digital object file (via `IngestService::ingestFile()`), and if the session has SIP/AIP/DIP flags set it invokes `OaisPackagerService` per IO. Progress is tracked in `ingest_job` and rendered on the commit page.

Invocation paths:

- **Web UI**: the "Start Commit" button on the commit page posts to `/ingest/{id}/commit` which triggers the runner synchronously.
- **CLI**: `php artisan ahg:ingest-commit <session_id>` - useful for long batches or scripted workflows.

For very large batches, the web commit path **automatically dispatches to the Laravel queue worker** when the session's valid-row count is at or above `heratio.ingest.queue_threshold` (default 500, configurable via `HERATIO_INGEST_QUEUE_THRESHOLD`). The commit view polls the seeded `ingest_job` row for progress - the UI behaves identically whether the run is sync or queued. If your deployment doesn't run a queue worker, set the threshold very high (or to 0 - which disables the queue path entirely) to force sync, and use `php artisan ahg:ingest-commit <session_id>` on the CLI for long-running batches.

## The six steps

Each step, every field and the Excel templates are described in [Data Ingest Wizard](ingest-user-guide.md). In short:

1. **Configure** - what is being imported (descriptions or accessions), where the records go, and what is made from the files.
2. **Upload** - a CSV, Excel, ZIP or EAD file, a folder from your computer, a folder on the server, one large file, or files from SharePoint.
3. **Map** - which column is which field. For a folder of files this step is a form with the details all records share.
4. **Validate** - problems per row, with Fix, Exclude and Include again.
5. **Preview** - the rows, the hierarchy and the packages that will be made.
6. **Commit** - creates the records and shows the report, with a link to each record.

## What an import does not do

- **There is no undo.** Records created by an import stay until they are deleted one by one. Import as draft, or turn "Create records" off for a trial run, when you are not sure.
- **It does not look for duplicates**, with one exception: when a row with a file has the same identifier as a record already under the same parent, the file is added to that record and the report says so.

## Session statuses

| Status | Meaning |
|--------|---------|
| Configure, Upload, Map, Validate, Preview | The step the session is at; Resume opens it |
| Ready to commit | Approved, not committed yet |
| Completed | Committed; View Report opens the report |
| Cancelled | Stopped by a user; nothing already created is removed |
| Failed | The commit stopped; commit again to go on with the rows that are left |

## Digital object formats

| Category | Formats |
|----------|---------|
| Images | TIFF, JPEG, PNG, GIF, BMP, SVG |
| Documents | PDF, DOCX, DOC, ODT, TXT |
| Audio | WAV, MP3, FLAC, OGG, AIFF |
| Video | MP4, MOV, AVI, MKV, WEBM |
| 3D | OBJ, GLB, GLTF, STL |

## Troubleshooting

**The upload fails or times out.** The file is larger than the server accepts. Use "Large file (resumable upload)" for one big file, or a server folder for a large batch.

**"Nothing was imported".** The message gives the reason: the file is empty, is not valid XML, or is a ZIP without a CSV in it.

**"That folder does not exist, or is not one an import may read".** Administrators can use folders inside the uploads and storage folders. Other users can use the folders named by the administrator in `HERATIO_INGEST_SOURCE_DIRS`. Folders that hold the files of existing records, backups and packages are never read.

**A file was not attached.** The Validate step warns about it and the report lists it. Check the file name in the row (capital letters count) and the matching choice on the Map step.

**"The parents of this row lead back to the row itself".** The `parentId` values form a loop. Correct one of them with Fix. The order of the rows does not matter.

**A big commit is slow.** Files take the most time. From 500 rows the commit runs in the background, so the page can be closed.

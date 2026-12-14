> Heratio Help Center article. Category: User Guide / Data Ingest.

# Data Ingest Wizard

The Data Ingest Wizard is Heratio's batch-import tool for bringing records and digital objects into the catalogue in bulk. It walks you through six steps - Configure, Upload, Map, Validate, Preview, and Commit - that turn a spreadsheet, an XML/EAD export, a ZIP bundle, or files pulled from a connected document library into archival descriptions (and, where files are supplied, attached digital objects). Each ingest is saved as a session so you can leave the wizard and resume it later, and an optional set of processing actions (virus scan, OCR, named-entity extraction, summarisation, spell check, format identification, face detection, and translation) can be run automatically against the new records once they are committed.

## Overview

The wizard lives under the `/ingest` route prefix and is reached from the admin area at **Admin -> Ingestion Manager**. Every step requires an authenticated user (the routes are wrapped in the `auth` middleware). Work is persisted in a row of the `ingest_session` table, and the session moves through a fixed sequence of statuses as you advance: `configure` -> `upload` -> `map` -> `validate` -> `preview` -> `commit` -> `completed`. You can stop at any point and pick the session back up from the Ingestion Manager dashboard, which routes you straight to the step the session is currently sitting on.

When you commit, the wizard creates information objects (or accession records, depending on the record type you chose), optionally attaches digital objects, optionally builds OAIS packages (SIP / AIP / DIP), and optionally fires the configured AI and processing steps against each new record. A commit job is tracked in the `ingest_job` table, so the Commit page can show live progress and a final report.

## Key features

- **Six-step guided wizard** with a visible progress bar on every page.
- **Multiple source formats:** CSV, Excel (XLSX or XLS, first sheet), ZIP (a CSV plus the digital-object files it references), XML, and EAD finding aids. A server directory path can be supplied instead of an upload for very large batches.
- **Optional document-library import:** when the SharePoint connector package is installed and a tenant is configured, an extra "From SharePoint" tab lets you browse sites, drives, and folders and pick files to import directly into the session.
- **Sector and standard aware:** choose a sector (Archive, Museum, Library, Gallery, DAM) and a descriptive standard (ISAD(G), Dublin Core, RAD, DACS, MODS, collections procedures, CCO). The standard you pick drives which target fields are offered in the Map step.
- **Column mapping** with per-column ignore, default value, and value transforms (trim, uppercase, lowercase, title case, ISO date coercion, strip HTML).
- **Hierarchy placement:** put records at the top level, under an existing record, under a brand-new parent you create on the fly, or build the tree from `legacyId`/`parentId` columns in your CSV.
- **Validation report** with per-row issues, an inline fix, and the option to exclude problem rows before committing.
- **Preview before commit** so nothing is written until you approve.
- **Queued or synchronous commit:** large batches are dispatched to a queue worker so the web request does not time out; small batches run inline.
- **OAIS packaging:** optionally generate SIP, AIP, and DIP packages for each new record.
- **Post-commit processing actions:** virus scan, OCR, NER, summarisation, spell check, format identification, face detection, and translation, each individually toggled and run through the AI service. These steps fail soft - a problem in one of them never rolls back the records you have already created.
- **Downloadable CSV templates** tailored to the selected sector.

## How to use

### Open the Ingestion Manager

Go to **Admin -> Ingestion Manager** (route `ingest.index`, URL `/ingest`). The dashboard lists your ingest sessions; administrators and editors see every user's sessions, while other users see only their own and cannot open anyone else's. From here you can download a CSV template, start a **New Ingest**, resume an in-progress session, cancel one, or view the report for a completed one.

### Step 1 - Configure

Route `ingest.configure` (URL `/ingest/configure`, or `/ingest/configure/{id}` to edit an existing session). Here you set:

- **Session Title** - a label for the batch.
- **Record Type** - Descriptions and objects, or Accessions. With Accessions each row becomes an accession record, with its donor, container and file; the sector, standard, repository, publication and hierarchy controls are hidden because they do not apply. Use the Accession template for the columns.
- **Sector** - Archive, Museum, Library, Gallery, or DAM.
- **Descriptive Standard** - the list is filtered to the standards valid for the chosen sector (for example MODS for Library, collections procedures for Museum).
- **Repository** - the destination repository.
- **Publication status of the imported records** - Draft (staff only) or Published. Published is offered only to users who may publish; anyone else's import is saved as draft.
- **Hierarchy Placement** - top level, under an existing record (with a type-ahead search), create a new parent record, or use the hierarchy from the file: the `legacyId`/`parentId` columns, in any row order, or the nesting of an EAD finding aid. For an existing record you must pick one from the search results. With the hierarchy from the file you may pick a record too; rows without a parent of their own go under it.
- **Output Options** - create records (turn it off to check a file and create nothing), generate SIP / AIP / DIP packages, and generate thumbnail and reference-image derivatives.
- **Processing Options** - the eight post-commit actions (Virus Scan, OCR, NER, Summarize, Spell Check, Format ID, Face Detection, Translate).

New sessions are pre-filled from the operator's configured defaults (see Configuration). Saving advances the session to the Upload step.

### Step 2 - Upload

Route `ingest.upload` (URL `/ingest/{id}/upload`). Drag and drop a file or browse to select it. Supported file types are **CSV, Excel (XLSX or XLS), ZIP (a CSV plus its digital-object files), and EAD XML**; plain XML is also parsed. From an Excel workbook the first sheet is read, with its first row as the column headings; dates typed as Excel dates come through as YYYY-MM-DD. A CSV saved by Excel (with a byte-order mark, Windows characters or semicolons) is read as well. Rows with nothing in them are skipped but keep their number, so row N in the reports is the Nth row under the headings. For large batches you can instead enter a server directory path rather than uploading. A side panel shows the session's sector, standard, and placement, lists any files already attached, and offers a sector-specific CSV template download.

If the SharePoint connector is installed and a tenant is configured, a **From SharePoint** tab appears. Select a tenant, then a site, then a drive (document library), browse the folder tree, tick the files you want, and import them. Imported files are downloaded into the session, parsed, and the session advances to the Map step.

The other ways to bring in files:

- **Select a local folder** - every file in it becomes one record. Text in "Source / donor / acquisition" is recorded as a provenance entry on each record.
- **Server directory path** - for large batches. The files are copied; the originals stay where they are. Administrators can use folders inside the uploads and storage folders. Others see the box only when the administrator has named folders for them (`HERATIO_INGEST_SOURCE_DIRS`).
- **Large file (resumable upload)** - one big file, sent in parts; after a dropped connection choose the same file again to go on. It becomes a new record, named after the file.

If nothing can be read from a file you stay on this step and the reason is shown.

### Step 3 - Map

Route `ingest.map` (URL `/ingest/{id}/map`). The wizard parses every uploaded file into rows and lists each source column it found. For each column you choose a **target field** (the fields offered depend on the descriptive standard you selected), or mark it **ignored**. You can also set a **default value** and apply a **transform**. A few sample rows are shown to help you map correctly. Columns whose heading matches a field are mapped for you; for gallery and museum imports that includes common spreadsheet headings such as Accession number, Artist, Medium, Size or Insurance value (see "Gallery and museum spreadsheets" below). In an archival import the template's `eventDates`, `eventStartDates` and `eventEndDates` columns map to the creation dates. Saving applies your mapping to every row (projecting source data into enriched data) and advances to Validate.

**Load saved profile** maps the columns from a mapping saved in Data Migration.

**Digital Object Matching** decides which file in a ZIP belongs to which row when the row does not name one: by file name, legacy ID or title.

For a folder upload this step is a form instead: the details you fill in go on every record. A title is put in front of the name of each file, and **Enable counter** numbers the records, for example TF-007, TF-008.

### Step 4 - Validate

Route `ingest.validate` (URL `/ingest/{id}/validate`). A summary shows total, valid, warning, and error counts, followed by a table of any issues found. For each issue you can open an inline **Fix** dialog to correct a value, or **Exclude** the problem row from the import; excluded rows are listed below and can be included again. A warning, such as a file that cannot be found or a repository name that is not known, does not stop the row. When you are satisfied, choose **Preview** to continue. Rows that are invalid or excluded are not committed.

### Step 5 - Preview

Route `ingest.preview` (URL `/ingest/{id}/preview`). A final confirmation of what will be created: a table of the rows (the first 200) with their main values, each marked **Ready** or **Not imported** with the problems found at validation. Approving advances the session to the Commit step.

The **Hierarchy Preview** shows how the records will nest; click a record to see everything its row holds. **Cancel** stops the session.

### Step 6 - Commit

Route `ingest.commit` (URL `/ingest/{id}/commit`). Click **Start Commit** to begin. Each valid, non-excluded row creates an information object; if the row carries a digital-object path that points to a real file, the file is attached as a digital object as well. When any of the SIP / AIP / DIP output options were enabled, the OAIS packager builds those packages for each new record. When any processing actions were enabled, they run against each new record (file-based actions only run where a file is present; text-based actions such as NER, summarisation, spell check, and translation always run).

Large batches (at or above the queue threshold) are dispatched to a background queue worker, and the page auto-refreshes as progress lands; smaller batches run inline. When the job finishes you get a report with records created, digital objects created, error count, and elapsed time, plus a link to browse the new records and notices for any packages generated. Administrators can also run a commit from the command line with `php artisan ahg:ingest-commit <session_id>`.

## Gallery and museum spreadsheets

A gallery or museum that keeps its collection in Excel can bring it in with the wizard, and each row becomes a real gallery artwork or museum object - the same record the gallery or museum editor creates, not a plain archival description.

1. On the Ingestion Manager use **More templates** to download the template (Excel or CSV), or use your own spreadsheet: the headings do not have to match the template.
2. **New Ingest**, choose **Sector** Gallery (standard CCO) or Museum, pick the repository, where to place the records and the publication status.
3. Upload the .xlsx or .csv file. On the Map step the columns are matched to the gallery or museum fields by their headings; check them and set any that were not recognised.
4. **Validate**. Each row must have a **Title** and an **Object number** that is not used on another row or by an existing record. Earliest and latest dates must be YYYY, YYYY-MM or YYYY-MM-DD, the latest not before the earliest; a value must be a number and its currency one of the valuation currencies in the Dropdown Manager. Problems are listed per row, and rows with problems are not imported.
5. **Preview** shows each row with its object number, title, artist, date, medium and dimensions, then **Commit**.

What a row stores:

| Column | Stored as |
| --- | --- |
| Object number | the record's identifier |
| Title, Description | title and description |
| Artist / creator | the creator shown on the record, and the link to the authority record of that name (matched without regard to case); when there is none a new authority record is created |
| Date, Earliest date, Latest date | the date as shown (e.g. "c. 1965") and the date range; a year becomes 1 January to 31 December. They also become the record's creation event |
| Medium, Support, Dimensions, Techniques | medium (also the indexed materials), support, dimensions (display and searchable) and techniques |
| Work type | the work type; when it names an object template (painting, sculpture, photograph, print, ...) that template is kept for the record |
| Credit line, Location, Provenance, Inscriptions, Signature, Style, Period, Culture, Condition, Rights | the matching gallery or museum fields |
| Value, Value currency, Valuation date (gallery) | the artwork's current valuation (type: the first valuation type in the Dropdown Manager; currency: the column, else the first currency; date: the column, else the import date) |
| Object name, Number of objects (museum) | object name and number of parts |
| Image file | a file in the uploaded ZIP, or one on the server in a folder the import may read (see Step 2), attached to the record |

Records are saved as draft or published as chosen on the Configure step. The command-line importers `sector:gallery-csv-import` and `sector:museum-csv-import` remain for scripted loads.

## Configuration

There is no dedicated `config/ingest.php` file; behaviour is driven by application settings plus a small number of `heratio.*` config keys.

**Operator default settings** (read through the settings service and used to pre-fill the Configure form for new sessions). These are the `ingest_*` setting keys:

| Setting key | Purpose | Default |
|---|---|---|
| `ingest_default_sector` | Default sector | `archive` |
| `ingest_default_standard` | Default descriptive standard | `isadg` |
| `ingest_create_records` | Create records on commit | on |
| `ingest_generate_sip` / `ingest_generate_aip` / `ingest_generate_dip` | Generate OAIS packages | on |
| `ingest_sip_path` / `ingest_aip_path` / `ingest_dip_path` | Export paths for the packages | empty |
| `ingest_thumbnails` / `ingest_reference` | Generate derivatives | on |
| `ingest_virus_scan` | Virus scan files | on |
| `ingest_ocr` | OCR text extraction | off |
| `ingest_ner` | Named-entity extraction | off |
| `ingest_summarize` | Auto-summarise | off |
| `ingest_spellcheck` | Spell check | off |
| `ingest_spellcheck_lang` | Spell-check language (global only) | `en_ZA` |
| `ingest_translate` | Translate | off |
| `ingest_translate_from` / `ingest_translate_to` | Translation language pair | `en` / `af` |
| `ingest_format_id` | File-format identification | off |
| `ingest_face_detect` | Face detection | off |

**Config keys:**

| Config key | Purpose | Default |
|---|---|---|
| `heratio.ingest.queue_threshold` | Row count at or above which a commit is dispatched to the queue instead of run inline | `500` |
| `heratio.ingest.source_dirs` | Server folders anyone who may import can read from (`HERATIO_INGEST_SOURCE_DIRS`, comma-separated) | empty |
| `ahg-ingest.upload_dir` | Where uploaded / imported files are staged | `storage/app/ingest` |
| `heratio.uploads_path` | Base path where attached digital objects are stored on commit | (see central storage config) |

The text-based processing steps (summarise, spell check, translate) also respect operator-global master switches in the AI services settings; both the per-session toggle and the global switch must be on for a step to run. All processing actions are performed by the AI service and fail soft, so a problem there cannot break the ingest itself.

### Database tables

The package installs these tables (see `database/install.sql`): `ingest_session` (wizard state), `ingest_file` (uploaded/imported files), `ingest_mapping` (column-to-field mapping), `ingest_row` (parsed and enriched rows), `ingest_validation` (validation issues), and `ingest_job` (commit job tracking and progress).

### Programmatic entry point

For streaming, per-file ingestion (used by the scanner / watched-folder pipeline), `IngestService::ingestFile()` resolves or creates an information object and attaches a digital object against a long-lived session. Repository storage quotas are enforced up front, so an over-quota repository rejects the file before anything is written.

## References

- Source package: `packages/ahg-ingest/`
  - Routes: `packages/ahg-ingest/routes/web.php`
  - Controller: `packages/ahg-ingest/src/Controllers/IngestController.php`
  - Services: `packages/ahg-ingest/src/Services/IngestService.php`, `IngestCommitRunner.php`, `OaisPackagerService.php`
  - Console command: `packages/ahg-ingest/src/Console/IngestCommitCommand.php` (`php artisan ahg:ingest-commit`)
  - Views: `packages/ahg-ingest/resources/views/` (configure, upload, map, validate, preview, commit, index)
  - Schema: `packages/ahg-ingest/database/install.sql`
- GitHub issue: https://github.com/ArchiveHeritageGroup/heratio/issues/585

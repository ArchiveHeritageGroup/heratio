# Shared drive ingest

Many organisations keep years of records on a shared network drive. Shared drive ingest lets an administrator take stock of such a drive, decide what should come into Heratio and where it belongs, and then bring the accepted files in through the normal ingest pipeline. It works in stages: crawl, report, classify (optional), review and ingest. Nothing is ingested until a person has accepted the files.

Open it from **Admin > Scan > Shared drives** (`/admin/scan/drive`). Only administrators can use it.

## Before you start: allowed roots

A crawl can only read folders an administrator has allowed. Under **Settings** on the Shared drives page, list the allowed roots, one absolute folder per line - usually the mount point of a network share on the Heratio server, for example `/mnt/shares/finance`. Any folder below an allowed root can be crawled; nothing outside them can.

The drive has to be mounted on the server (SMB or NFS). Cloud drives such as OneDrive and Google Drive are not supported yet.

The same settings card sets how old a file must be to count as "old" in the report (seven years by default), and whether each file is virus scanned with ClamAV before it is ingested (on by default).

## Stage 1: crawl

Enter the folder to crawl and, if you like, a name, then choose **Start crawl**. The crawl runs in the background and records every file it finds: its path below the crawled folder, size, modified and changed dates, owner, a SHA-256 checksum and its file type. The files themselves are only read, never changed or moved.

Symbolic links are never followed, so a link that points outside the crawled folder cannot pull other files in; the report counts how many links were skipped. Files the server cannot read are counted too.

A crawl can be run again with **Crawl again (resume)**. Files already in the inventory are skipped, so a crawl that stopped part-way carries on, and files added to the drive since the first crawl are picked up.

From the command line the same crawl is:

```
php artisan ahg:drive-crawl /mnt/shares/finance --name="Finance share"
php artisan ahg:drive-crawl /mnt/shares/finance --resume
```

As a guide, a drive of 10,000 small files takes about 16 seconds to crawl on the development server.

## Stage 2: report

The crawl page shows what was found:

- totals, the oldest and newest file;
- files by type and by top-level folder;
- duplicates, found by checksum, with the largest duplicate sets and the space they take;
- empty files and files older than the set number of years;
- files containing personal information, once you have run **Scan for personal information**.

The personal information scan looks for email addresses, phone numbers, identity numbers, card and bank numbers and similar patterns in text files and PDFs. It is a pattern scan, not an AI model, and runs only when you ask, 200 files at a time; choose the button again to scan the next batch.

**Inventory as CSV** downloads the whole inventory for a spreadsheet.

## Stage 3: review

Choose **Review and decide**. A decision applies to a group of files at once:

- **A folder and its sub-folders**, for example `Finance/2019`;
- **Paths starting with** a given text;
- **A file extension**, for example `tmp`;
- **Files older than** a number of years;
- **All files**.

For the group you can accept or reject the files, and set where accepted files go: the parent record (by its slug), the repository, the level of description, the sector, and whether the new records are published or kept as drafts. You can set a decision and destination together, or set only the destination. A later decision overrides an earlier one for the files it covers. Files already ingested are never changed.

Every decision is shown in the **Decision log** with who made it, when, what it applied to and how many files it changed.

The classifier (below) can fill in proposals for you; a decision you make here replaces its proposal for the files it covers.

## Optional: classifier proposals

Choose **Classifier proposals** on the crawl page. The classifier proposes, for each file nobody has decided on yet, a document type, a file plan entry, a retention class and an access level, each with a reason and a confidence. It only proposes: nothing is accepted or ingested until a person does it.

It works in two steps, folder by folder:

1. **Classification rules first.** The records management classification rules (**Records > Classification rules**) are tried on each file: folder path patterns (a regular expression tested against the file's folder, for example `^/Board/Minutes`), MIME type patterns, and metadata rules that match one of the file's `name`, `extension` or `path` exactly (for example `extension=pdf`). A rule decides at confidence 1, at no cost and without any AI.
2. **The language model for the rest.** Each file no rule decides is sent, one question per file, to the language model through the AHG AI gateway, with its path, name, format, dates and the first 1,500 characters of its text (plain text files and the first two pages of PDFs only). The model chooses from your lists only: a file plan code or retention class that is not on your lists is dropped. Each call is recorded like any other AI call, so it appears in AI cost, energy and transparency reporting.

What it proposes depends on what you have set up:

- **Document types** come from the same list the page classifier uses (`page_document_type` in the Dropdown Manager).
- **File plan entries and retention classes** come from records management. If no file plan is set up, only the document type and access level are proposed, and the screen says so.
- A file whose proposed destination (parent record or repository) has **No AI processing** switched on is not sent to the model; it is marked as skipped, with the reason.

**When it runs.** A person starts it with **Run the classifier**; it never runs on a schedule. Each run classifies up to the number of files set under **Classifier settings** (default 200) and then stops; run it again for the next lot. It runs only in the hours set there (default 06:00-18:00, Africa/Johannesburg time), when the AI servers are on. Outside those hours the button is disabled and a run that was queued does nothing.

**Reviewing proposals.** The proposals list shows each file with its proposal, reason, confidence and how it was decided. Filter by confidence or by how it was decided. **Accept at or above** accepts every pending proposal at or above a confidence, optionally for one document type only, and records the decision in the decision log. Accepted files still need a destination before they can be ingested.

**Limits.** The model rates its own confidence and that rating is not calibrated. In testing on 24 December 2026 it gave 0.9 to wrong answers as well as right ones (a loan letter filed under finance, a staff record called a medical record). The bulk accept therefore starts at 1, which accepts rule decisions only. Check a sample of the model's proposals before accepting them in bulk, and add classification rules for patterns you see often: rules are free and certain.

## Stage 4: ingest

Back on the crawl page, choose **Ingest accepted files**. Every accepted file needs a destination - a parent record or a repository - or the ingest refuses to start and says how many files lack one.

The files are ingested in the background in batches:

- each file is copied from the share into Heratio storage, never moved;
- its checksum is checked against the crawl, and a file that changed since the crawl is not ingested (crawl again first);
- a file whose checksum Heratio already holds, or which was already ingested from this crawl, is skipped as a duplicate;
- the file is virus scanned if that setting is on, its format is identified, and it becomes a new record with the file attached;
- the original path, owner and dates are kept on the record, and an ingestion preservation event records them as well.

The crawl page shows how many files are still waiting. If an ingest is interrupted, choose **Ingest accepted files** again: files already ingested are not repeated, and failed files are tried again.

## Changing the defaults

These were chosen as starting points and can be changed:

- mounted network shares first; cloud drives later;
- accepted files are copied into Heratio, not referenced where they lie;
- the classifier only proposes, and is started by a person, within set hours, a set number of files at a time;
- bulk acceptance of classifier proposals starts at confidence 1 (rule decisions only).

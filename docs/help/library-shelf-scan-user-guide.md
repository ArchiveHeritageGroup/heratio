> Heratio Help Center article. Category: Library.

# Catalogue a Bookcase from Shelf Photos

## What it does

Shelf scan turns photographs of a bookcase into draft library records. Heratio finds the shelves in each photo, reads every spine, identifies the book and checks it against Open Library. Each book becomes an **unpublished library item draft** with the photo of its spine attached, and a review list shows what still needs the book in hand. Nothing is published by a shelf scan.

Open it from **Library Management > Shelf Scan**, or go to `/library-manage/shelf-scan`.

## Taking the photos

- Photograph the bookcase square on, in good even light, top shelves first.
- A shelf may appear in more than one photo: Heratio recognises the repeated shelf and keeps it once, in its first place.
- Sharp photos read better. Worn or faded spines are enlarged automatically, but a spine that cannot be read in the photo usually cannot be read by Heratio either.
- Up to 50 photos per upload (JPEG, PNG, TIFF or WebP, up to 40 MB each).

## Running a scan

1. Enter a **Bookcase name**. Uploading more photos under the same name later adds them to that scan and runs it again.
2. Optionally give a **Collection** (identifier or slug). New drafts are placed in it, and records already catalogued there for a shelf position are matched rather than duplicated.
3. Optionally give an **Identifier prefix**. Records are numbered PREFIX-S1-01 for shelf 1, position 1; it defaults to the collection identifier.
4. Choose the photos and click **Upload and scan**. The scan runs in the background as a chain of short jobs; the scan page shows the progress.

The spines are read by vision models through the AHG AI gateway. A scan therefore needs the AI service to be running. If it was unavailable during a scan, use **Run again** on the scan page once it is back: rows and drafts not yet reviewed are updated in place.

## What each row holds

The scan keeps two things apart:

- **As read from the spine**: the title, author, imprint and other marks printed on the spine, with a legibility grade (clear, probable, partial or illegible; the grades are in the Dropdown Manager).
- **Identified**: the work the spine belongs to - full title, author and dates, first publication year and publisher, and language.

A spine describes the work, not the copy in hand, so the identification is a proposal. Open Library is matched only when the title is a close match and the author's surname agrees; its first publication year is shown for comparison only, because it is often a reprint date.

Rows that need the book in hand are flagged **To check**: hard to read spines, guesses from neighbouring books, and spines read but not identified (these get a second reading from the photo and stay flagged).

## Reviewing

Open **Review** on the scan. Filter by Pending, Confirmed, Rejected or To check. For each row, compare the reading with the title page of the book, correct the identification if needed, and choose **Save**, **Confirm** or **Reject**. Confirming does not publish the draft: publish it in the usual way once the record is complete.

Running a scan again (or uploading more photos under the same name) updates existing rows and drafts and never duplicates them; rows already confirmed or rejected are left as reviewed, and published records are never unpublished.

## Spreadsheet

**Export spreadsheet** on the scan page downloads an Excel file with three sheets: About (the scan and how to read it), Books (one row per shelf position) and Authors (grouped).

## From the command line

Administrators can run a scan for an existing job with `php artisan ahg:library-shelf-scan <job id>`, or try photos without writing anything with `php artisan ahg:library-shelf-scan --dry-run --photo=/path/shelf1.jpg --photo=/path/shelf2.jpg --out=/path/readings.json`. `--replay=/path/readings.json` with `--dry-run` identifies and matches saved readings again without reading the photos.

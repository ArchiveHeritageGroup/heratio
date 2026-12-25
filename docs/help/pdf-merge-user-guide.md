> Heratio Help Center article. Category: Viewers & Media.

# PDF Merge Tool

## User Guide

Combine several scanned pages or images (TIFF, JPEG, PNG or PDF) into one PDF or one multi-page TIFF, and optionally attach the result to an archival record.

The merge tool is for administrators.

## When to Use

Use the merge tool when you need to:

- combine scanned pages into a single document
- make one PDF from several photographs
- merge TIFF preservation scans into one multi-page TIFF
- attach a multi-page document to an archival record

## How to Access

- **From the menu:** go to **Admin > Preservation** and choose **TIFF/PDF Merge** in the side menu.
- **From the settings:** go to **Settings > DAM tools** and click **New Merge**.
- **From a record:** open the record's **Link digital object** page and click **Merge images to PDF**. The finished file can then be attached to that record.

## Step-by-Step Guide

### Step 1: Choose the output

- **Output Format:** PDF, or Multi-page TIFF.
- **Output Filename:** optional. Leave it empty to get `merged-output`. The right extension is added for you.

### Step 2: Choose the source files

Click **Source Files** and select the files to merge. Hold Ctrl (Cmd on a Mac) to select more than one.

- **Accepted formats:** TIFF, TIF, JPEG, JPG, PNG and PDF. Multi-page TIFF and PDF files contribute all their pages.
- **Page order:** the files are merged in the order your browser sends them, which is usually by file name. Name the files so they sort in page order (for example 001, 002, 003).
- **Limits:** the line under the file box shows the maximum number of files and the maximum size of each file, out of the box 100 files of 200 MB each.

### Step 3: Attach to the record (from a record only)

When you opened the tool from a record, **Attach the merged file to the archival record as a digital object** is ticked. Untick it to make the file without attaching it.

### Step 4: Start the merge

Click **Start Merge**. The merge runs straight away; large sets of files take a while, so keep the page open until it finishes. You then land on the job page, which shows:

- the status (Completed or Failed, with the error if it failed)
- the source files, in page order
- the output file, with **Download Output**
- the record it was attached to, if any, with **View Record**

**Browse Jobs** on the merge screen lists all earlier merge jobs.

## Merge Settings (administrators)

The merge uses the defaults set in **Settings > DAM tools**, under **TIFF/PDF merge defaults**. The merge screen shows the values in force.

| Setting | Allowed values | Out of the box |
|---------|----------------|----------------|
| **PDF standard** | Standard PDF, PDF/A-1b, PDF/A-2b, PDF/A-3b | Standard PDF |
| **Resolution (DPI)** | 72-600 | 200 |
| **Image quality (%)** | 10-100 | 90 |
| **Maximum files per job** | 1-500 | 100 |
| **Maximum file size (MB)** | 1-2000 | 200 |

> PDF/A is the format for long-term preservation; PDF/A-2b suits most archives. It needs Ghostscript on the server, and the settings page warns when it is missing. Each job records the standard, resolution and quality it used. The server's own upload limit still applies on top of the maximum file size.

The PDF standard applies to PDF output. A multi-page TIFF is always saved with lossless compression.

## Tips

- Scan text documents at 300 DPI or more.
- TIFF sources keep the best quality.
- Give the output a descriptive name with dates or reference numbers.

## Troubleshooting

| Problem | Solution |
|---------|----------|
| The files are refused | Check the file count, size and format against the line under the file box |
| The job failed | Open the job page and read the error; a PDF/A job fails if Ghostscript is not installed |
| The pages are in the wrong order | Rename the files so they sort in page order (001, 002, 003) and start a new merge |
| The PDF looks blurry | Ask an administrator to raise the resolution or image quality in Settings > DAM tools |
| Attaching to the record failed | The merge itself worked: download the output from the job page and add it to the record by hand |

## Need Help?

Contact your system administrator if you experience issues.

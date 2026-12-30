> Heratio Help Center article. Category: User Guides.

# Document Management

## What it does

The document view treats a record's master file as a working document. In one place you see the current version and every earlier one, check the file out while you edit it and check it back in as a new version, compare the text of two versions, restore an older one, set the document's state, and see which version each thumbnail, reference copy and issued copy was made from.

Open it from a digital object's edit page (**Document view: versions, compare, state and copies**, under *Check out for editing*), from **Admin > Checked-out files** (the **Document** button), or go to `/digitalobject/{id}/document`, where `{id}` is the master digital object's number.

You need to be signed in and able to see the record. Checking out, checking in, restoring and changing the state need editing rights on the record.

## Check out and check in

1. Under **Check-out**, add a note if you like and click **Check out**. Nobody else can now replace the file.
2. Click **Download master**, edit the file in whatever program you use.
3. Choose the edited file under **Check in the edited file**, pick **Minor change** or **Major change**, say what changed, and click **Check in**. The file becomes the next version (for example 1.1, or 2.0 for a major change), and your note is kept with it.
4. **Cancel check-out** releases the file without a new version.

Only the person who checked the file out, or an administrator, can check it in or cancel.

### Breaking someone else's check-out

If the person who checked a file out is away, an administrator can open the document view and use **Break check-out**. A reason is required. The check-out is closed with the reason, and the break is written to the audit log (and as a preservation event when the preservation module is installed). No new version is made: anything the other person changed on their own copy is not brought in.

## Versions

The **Versions** table lists every version, newest first, with who made it, when and the note. A master that has never been replaced shows a single version 1.0.

- **Restore** makes an older version current again. It does this by adding a new version with the old file, so nothing is lost: restoring 1.0 when 1.1 is current gives version 1.2. A file that is checked out to someone else cannot be restored until it is checked in.
- **Compare** shows what changed in the text between two versions. Pick two versions and click **Compare**. Added lines are shown in green and removed lines in red. This works for PDF files with a text layer and for plain text files (txt, csv, xml, json, html, md). For other files, a scanned PDF without text, or a file that holds binary data whatever its name, the page says there is no text to compare.

## Document state

Each document has a state: **Draft**, **In review**, **Approved** or **Released**. A new document is a draft. Choose the new state under **Document state**, add a note if you like, and click **Save state**. Every change is listed under the state with who made it, when and the note, and is written to the audit log.

The list of states comes from the Dropdown Manager (**Admin > Dropdowns**, taxonomy *Document State*), so an administrator can rename them or add more.

## Derivatives and where they came from

The **Derivatives** list shows the master's thumbnail and reference copy, and the version each was made from. When a new version is checked in or restored, copies made from an older version are marked **Out of date**. **Regenerate from the current version** makes them again from the current file.

Copies made before this feature was added show **version not recorded** until they are regenerated.

Redacted and watermarked copies issued from the document view are listed in the **Issued copies** panel, each with the version it was made from; see that panel's own help.

## Good to know

- Every check-out, check-in, cancel, break, restore and state change is in the audit log.
- Old versions are kept; nothing is pruned.

## Issuing redacted and watermarked copies

The **Issued copies** panel at the bottom of the document view makes copies of the master for release, and lists every copy issued so far: what kind it is, the version it was made from, who it was issued to, the reason or watermark text, who issued it and when. A copy made from an earlier version than the current one is marked **Out of date**; issue a new copy to release the current version. You need editing rights on the record to issue or download a copy.

### A redacted copy

1. Mark the areas to hide first. Follow **Mark areas to redact, or add suggestions for personal information** to the redaction editor, draw the areas on the pages, or use the editor's personal-information suggestions, and save.
2. Back in the document view, under **Issue a redacted copy**, give the reason for the redaction (required), and optionally who the copy is for and its purpose.
3. Click **Issue redacted copy**.

The marked areas are burned into the copy. In a PDF the text under each area is removed from the file, not only covered with a black box, so it cannot be copied or searched out of the copy. Images are blacked out in the same way. The master file is not changed and stays restricted: visitors still see only the redacted version. The button is greyed out while no areas are marked.

### A watermarked copy

1. Under **Issue a watermarked copy**, type the watermark text. You can use `{recipient}`, `{user}` and `{date}`, which are filled in with the **Issued to** name, your user name and today's date. The suggested text is "Issued to {recipient} by {user} on {date}".
2. Optionally fill in **Issued to** and **Purpose**.
3. Click **Issue watermarked copy**.

The text is stamped across the middle of every page or image, pale and at an angle, and again small along the bottom edge, so a cropped page still carries it. Watermarked copies can be made of PDFs and images; for an office document the PDF display copy is used.

If the file has redaction areas, the watermark is put on the redacted copy, so a watermarked copy never shows what the redaction hides.

### Where copies are kept

Copies are stored in a private folder on the server, not at a public address. **Download** in the list serves them to people with editing rights on the record. Every copy issued and every download is written to the audit log with the copy, its version and who did it, and issuing a copy is also recorded as a preservation event when the preservation module is installed.

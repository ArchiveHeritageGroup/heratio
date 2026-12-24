> Heratio Help Center article. Category: Collection Mgmt / Condition.

# Condition Reports

## Overview

Heratio's Condition Reports module allows you to create detailed condition assessments for archival materials, museum objects, and library items. Reports include photographs with annotations, AI-powered condition scanning, and integration with the museum condition-check procedures.

---

## Creating a Condition Report

To create a new condition report:

1. Navigate to the archival description or object record
2. Click **More > Condition Report** or go to `/condition/{slug}/create`
3. Complete the condition report form

### Report Fields

| Field | What to enter |
|-------|---------------|
| Assessment Date | When the assessment was done. Today is filled in. Required |
| Context | Why it was done, such as routine, loan or exhibition. Starts on Routine |
| Next Check Date | When the object should be looked at again |
| Overall Rating | From the list "Condition rating". Required |
| Treatment Priority | How soon treatment is needed. Starts on Normal |
| Damage | One row for each kind of damage: type, location, severity and description. **Add Damage** adds a row, the cross removes it. A row without a damage type is not saved |
| Summary / Description | The condition in your own words |
| Treatment Recommendations | What should be done |
| Environmental, Handling, Display and Storage Notes | Anything staff should know in each case |

The report is saved in your name. If something is missing, the form comes back
with everything you typed, including the damage rows. Photos are added on the
saved report's page.

### Ratings and damage types come from the Dropdown Manager

The overall rating and the damage types on the report form are the lists
"Condition rating" and "Damage Type" in **Admin → Dropdown Manager**, the same
lists the condition checks and the risk dashboard use. Add or rename a value
there and the form follows. Context, priority and severity are lists there too
("Condition report context", "Priority" and "Damage severity"). The form saves the short code (for example
`critical`), not the label.

Reports saved before this change keep their values. A report that holds an older
value, such as the rating "Unacceptable" or the damage type "Insect Damage",
still shows it by name.

---

## Condition Checks pages

Condition checks (the museum condition-check records, including those synced
from ConAss) have their own pages. They are linked from **Admin → Condition**,
the risk page and the reports dashboard.

| Page | Address | What it shows |
|------|---------|---------------|
| Check | `/condition/{id}/view` | Everything recorded on the check: reference, date, reason, who checked it, overall condition, notes, recommendations, template answers and its photos |
| Printable report | `/condition/export/{id}` | The same check laid out for printing, with its photos. Use **Print** (or save as PDF from the print dialogue) |
| All checks | `/condition/list` | Every check, newest first, with a filter on overall condition. Administrators only |
| Checks for a record | `/condition/check/{record}` | Every check on one record, with the latest one at the top |
| Templates | `/condition/templates` | The assessment templates, with how many sections and fields each has |
| One template | `/condition/template/{id}` | A template's sections and the fields an assessor fills in, with their choices |

Checks that came from ConAss are shown to administrators and editors only.

---

## Condition Photos

Photos are added on the page of a saved report or check, not on the form.

### Uploading Photos

1. Open the report or check and go to **Photos**
2. Choose the photo type, type a caption if you want one, and choose one image (up to 10 MB)
3. Click **Upload**. The photo appears below the form

On a check's **Manage photos** page you can also drag a photo onto the marked area.

**Delete** asks first, then removes the photo and its file. If another report
shows the same file, the file is kept for that one.

**Photos on a condition check.** The photo form on a condition check's page
(`/condition/check/{id}/photos`) files the photo against that check. (Before
December 2026 it could attach the photo to an unrelated condition report that
happened to have the same number.) Checks that came from ConAss take no uploads
here: their photos are added in ConAss and synced.

**Who can see condition photos.** Condition photos can show damage, hazards and where objects are kept, so they are never public. A photo opens only for a signed-in user who may read the record its report or check is about. Staff see the photos of draft records; other users see only those of published, unrestricted records. A photo that is not linked to any record opens for staff only. Anyone else, including a visitor who has the photo's address, is refused.

### Photo Annotations

After uploading a photo, you can annotate it to highlight areas of damage or concern:

1. Click the photo, or its **Annotate** button
2. Choose a category and a colour, then a tool: rectangle, circle, arrow, freehand line, text or numbered marker
3. Draw on the photo and type a note when asked
4. Click **Save Annotations**

Marks can be moved, resized and deleted, and they come back as you left them.
If the photo or its earlier marks cannot be loaded, nothing is saved, so the
earlier marks are never lost. The printed report gives the number of marks on
each photo.

People who may read the record but not change it can open a photo and see its
marks, without the drawing tools.

--- draw a box around an area of interest
   - **Circle** --- highlight a specific point
   - **Arrow** --- point to a feature
   - **Freehand** --- draw a custom outline
3. Add a text label describing the annotation (e.g., "Water staining", "Tear 3cm")
4. Annotations are saved with the photo and appear on printed reports

---

## AI Condition Scan

An AI service can look at a condition photo and suggest an assessment.

### How It Works

1. Click **AI Scan** (the robot) on a photo
2. The photo is sent to the AI service chosen in **Admin > Settings > Voice and AI**
3. A new condition report is filed on the same record, with the context "AI assessment". It holds the suggested rating, damage types, description and recommendations
4. **View Full Report** opens it

Check every AI report yourself before you rely on it. If the service does not
answer, nothing is filed.

### Important Notes

- AI scanning is an assistive tool, not a replacement for professional assessment
- The report is saved straight away, so read it and compare it with the object
- The AI works best with well-lit, high-resolution photographs
- A scan can take up to a minute

---

## Condition History

Every condition report is retained as part of the item's condition history. The history view shows all previous assessments in chronological order, allowing you to:

- Track condition changes over time
- Compare photos from different assessment dates
- Identify deterioration trends
- Verify the effectiveness of conservation treatments

Access condition history from the object record under **More > Condition History** or at `/condition/{slug}/history`.

### Deleting a report

A report entered by mistake can be removed from its page with **Delete report**.
After you confirm, the report goes together with its damage records and its photos,
and you return to the record's condition list. An AI assessment made from the
report is kept; it just no longer points at a report. The deletion is written to
the audit trail with a copy of the report's fields. Loan condition reports are kept
by the loans module and are not affected.

---

## Museum Condition Checks

Heratio's condition reports align with the museum procedures Condition Checking procedure. The museum-procedure integration ensures that:

- **Pre-loan checks** are documented before items leave the institution
- **Post-loan checks** are recorded when items return
- **Acquisition condition checks** capture the state of items upon arrival
- **Routine survey checks** are scheduled and tracked
- **Exhibition checks** are performed before and after display periods

Each museum condition check type generates a condition report with the appropriate context fields pre-filled.

### Museum Procedure Workflow Integration

1. **Object Entry** --- condition checked on arrival
2. **Loans Out** --- condition checked before dispatch and on return
3. **Loans In** --- condition checked on receipt and before return
4. **Object Audit** --- condition checked during routine surveys
5. **Conservation** --- condition documented before and after treatment

---

## Printing and Export

Condition reports can be:

- **Printed** as formatted PDF documents with photos and annotations
- **Exported** as CSV for bulk analysis
- **Attached** to loan agreements and insurance documentation

---

## Permissions

Condition reports, checks and photos follow the record they are about.

| Action | Who may do it |
|--------|---------------|
| See condition reports, checks and photos | Signed-in people who may read the record. If the record is not published or is restricted, staff only |
| Add a report or a photo, run the AI scan | People who may add to that record |
| Mark a photo | People who may change that record |
| Delete a photo | People who may delete on that record |
| Delete a report | People who may delete on that record |
| See checks synced from ConAss | Administrators and editors |

Anyone else gets "page not found". Reports of a deleted record stay readable for staff.

---

*Part of the Heratio AHG Framework*

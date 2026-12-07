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

| Field | Type | Description |
|-------|------|-------------|
| Date of Assessment | Date picker | When the assessment was performed |
| Assessed By | Dropdown | Staff member performing the assessment |
| Overall Condition | Dropdown | From the Dropdown Manager list "Condition rating" (by default Excellent, Good, Fair, Poor, Critical) |
| Completeness | Dropdown | Complete, Substantially Complete, Fragmentary |
| Conservation Priority | Dropdown | Urgent, High, Medium, Low, None |
| Description of Condition | Textarea | Detailed free-text description of current condition |
| Damage Types | Dropdown per damage row | From the Dropdown Manager list "Damage Type" (abrasion, crack, tear, stain, foxing, fading, flaking and others) |
| Structural Integrity | Dropdown | Stable, Vulnerable, Fragile, Actively Deteriorating |
| Storage Requirements | Textarea | Special storage or handling requirements |
| Treatment Recommendations | Textarea | Recommended conservation treatments |
| Handling Instructions | Textarea | Instructions for safe handling |
| Exhibition Suitability | Dropdown | Suitable, Suitable with Conditions, Not Suitable |
| Insurance Value | Decimal | Current insurance valuation |
| Currency | Dropdown | ZAR, USD, GBP, EUR, etc. |
| Notes | Textarea | Additional observations |

### Ratings and damage types come from the Dropdown Manager

The overall rating and the damage types on the report form are the lists
"Condition rating" and "Damage Type" in **Admin → Dropdown Manager**, the same
lists the condition checks and the risk dashboard use. Add or rename a value
there and the form follows. The form saves the short code (for example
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

Photos are a critical part of condition documentation. Upload photos directly in the condition report form.

### Uploading Photos

1. Click **Add Photo** in the Photos section
2. Select one or more image files (JPEG, PNG, TIFF supported)
3. Photos are stored in `uploads/condition_photos/` under the Heratio storage path
4. Each photo is associated with the specific condition report

**Photos on a condition check.** The photo form on a condition check's page
(`/condition/check/{id}/photos`) files the photo against that check. (Before
December 2026 it could attach the photo to an unrelated condition report that
happened to have the same number.) Checks that came from ConAss take no uploads
here: their photos are added in ConAss and synced.

**Who can see condition photos.** Condition photos can show damage, hazards and where objects are kept, so they are never public. A photo opens only for a signed-in user who may read the record its report or check is about. Staff see the photos of draft records; other users see only those of published, unrestricted records. A photo that is not linked to any record opens for staff only. Anyone else, including a visitor who has the photo's address, is refused.

### Photo Annotations

After uploading a photo, you can annotate it to highlight areas of damage or concern:

1. Click the **Annotate** button on an uploaded photo
2. Use the annotation tools:
   - **Rectangle** --- draw a box around an area of interest
   - **Circle** --- highlight a specific point
   - **Arrow** --- point to a feature
   - **Freehand** --- draw a custom outline
3. Add a text label describing the annotation (e.g., "Water staining", "Tear 3cm")
4. Annotations are saved with the photo and appear on printed reports

---

## AI Condition Scan

Heratio integrates with Ollama running the LLaVA vision model to provide AI-assisted condition assessment.

### How It Works

1. Upload a clear photograph of the object
2. Click **AI Condition Scan**
3. The image is sent to the local Ollama LLaVA model for analysis
4. The AI returns:
   - **Detected damage types** (e.g., tears, staining, foxing)
   - **Suggested overall condition rating**
   - **Recommended conservation actions**
   - **Confidence score** for each detection
5. Review the AI suggestions and accept, modify, or reject each one
6. Accepted suggestions are applied to the condition report fields

### Requirements

- Ollama must be installed and running on the server (or a configured remote host)
- The LLaVA model must be pulled: `ollama pull llava`
- Configure the Ollama endpoint in `.env`: `OLLAMA_HOST=http://localhost:11434`

### Important Notes

- AI scanning is an assistive tool, not a replacement for professional assessment
- Always review and verify AI suggestions before saving
- The AI works best with well-lit, high-resolution photographs
- Processing time depends on image size and server hardware

---

## Condition History

Every condition report is retained as part of the item's condition history. The history view shows all previous assessments in chronological order, allowing you to:

- Track condition changes over time
- Compare photos from different assessment dates
- Identify deterioration trends
- Verify the effectiveness of conservation treatments

Access condition history from the object record under **More > Condition History** or at `/condition/{slug}/history`.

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

| Action | Required Role |
|--------|---------------|
| View condition reports | Authenticated user |
| Create condition reports | Editor or above |
| Edit condition reports | Editor or above (own reports), Administrator (all) |
| Delete condition reports | Administrator |
| Run AI Condition Scan | Editor or above |

---

*Part of the Heratio AHG Framework*

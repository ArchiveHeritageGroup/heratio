---
title: "NWU gallery demo: walkthrough test script"
subtitle: "Step-by-step test of the demo on heratio.org, with expected results and pass/fail boxes"
---

| Field | Value |
|---|---|
| Author | Heratio development (for Dr Johan Pieterse) |
| Version | 1.1 |
| Status | For testing |
| Date | 8 December 2026 (for the demo on Wednesday 9 December, 08:30) |
| Platform | https://heratio.org, Heratio 1.172.24 |
| Sign in as | louise@theahg.co.za (demo administrator, password shown on the login page) |
| Classification | Internal |

: Document control

# How to use this script

Work through the steps in order; each builds on the one before. For every check, tick Pass or Fail and note anything odd. Anything you create during the test, name with "TEST" so it is easy to find and remove. Do not change or delete the NWU demo data listed below: the demo uses it.

**Demo data already in place** (fictional people):

| Item | Where |
|---|---|
| Artwork "Fragments of a Silent City" (GALLERY-DEMO-01): valued ZAR 185,000, in the exhibition, provenance entry, rights and an active embargo (so visitors who are not signed in see "page not found" for it) | Gallery > Browse |
| Five artworks with valuations, total ZAR 801,000 | Gallery dashboard |
| Outgoing loan to "Provincial Art Museum (demo)", on loan; incoming loan from "Private collection (demo)", approved | Loans |
| Exhibition "Campus Collection Highlights", open, 5 artworks in 2 rooms | Exhibitions |
| Approved request (Dean's reception); pending request (Faculty of Law boardroom) | Artwork requests |
| Storage: Gallery Store (LOC-1) with Shelf 1, Main Hall (LOC-3), box "NWU demo box" holding two artworks | Storage |

: Demo data

# Step 1. Collection and images (requirement 1)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 1.1 | Sign in as louise@ | Home page with "louise" top right; no red error banner | [ ] | [ ] |
| 1.2 | Browse > Gallery (or /gallery/browse) | List of gallery artworks with thumbnails and a results count | [ ] | [ ] |
| 1.3 | Open "Fragments of a Silent City" | Record page: work type, identifier GALLERY-DEMO-01, creator, image; buttons at the bottom read Edit, Delete, Rename, Add new, More | [ ] | [ ] |
| 1.3a | Click More | Menu lists Publication status, Link physical storage, Print label, Import digital objects, Condition reports | [ ] | [ ] |
| 1.4 | Click the image and zoom in | Deep-zoom viewer opens; zooming stays sharp | [ ] | [ ] |

: Step 1

# Step 2. Cataloguing with templates (requirement 2)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 2.1 | Gallery dashboard > Add new gallery item | Form "Gallery Cataloguing" with an Artwork Template list of 14 templates on the left | [ ] | [ ] |
| 2.2 | Click Painting | Heading shows "Painting template"; Support marked Required; the selected button is readable | [ ] | [ ] |
| 2.3 | Click Sculpture | Support hidden; Depth marked Required; completeness bar changes | [ ] | [ ] |
| 2.4 | Click Painting again; fill only Title "TEST painting"; Save | Save refused; list of missing required fields; the sections holding them open by themselves | [ ] | [ ] |
| 2.5 | Fill Work type, Object number (or Generate identifier), Creator (display), Creator (authority: pick from the search list), Role, Date, Dimensions, Medium, Support, Repository; Save | Artwork saved; record page opens | [ ] | [ ] |
| 2.6 | On the record page check each value entered | Every value shows, including creator, dimensions, medium and support | [ ] | [ ] |
| 2.7 | Edit; check every field | All values come back, including Support; template still Painting | [ ] | [ ] |
| 2.8 | Change only the Title to "TEST painting edited"; Save | Title changes; every other value unchanged | [ ] | [ ] |
| 2.9 | Edit; clear Credit line (if filled); Save | Credit line now empty; nothing else changed | [ ] | [ ] |

: Step 2

# Step 3. The artwork record: exhibitions, loans, valuations (requirements 6, 10, extra b)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 3.1 | Open "Fragments of a Silent City" | "Exhibited in" shows Campus Collection Highlights with dates, venue, status | [ ] | [ ] |
| 3.2 | Same page: Valuations | Current value ZAR 185,000 on 2026-08-07, A. Appraiser (demo), Insurance; "Add valuation" button is normal size | [ ] | [ ] |
| 3.3 | Open "Beyond the Horizon" (GALLERY-DEMO-06, in the outgoing loan; "Silent Dialogue (II)" is too) and scroll to Loans | Loans panel shows the loan number, Loan out, Provincial Art Museum (demo), dates, On loan | [ ] | [ ] |
| 3.4 | On "Fragments of a Silent City", Loans panel: click Loan out (do not save) | New loan form opens as an outgoing gallery loan with this artwork already added | [ ] | [ ] |
| 3.5 | Same page: Provenance & Chain of Custody | The provenance entry (owner, type, dates, place) with an Edit provenance chain button | [ ] | [ ] |
| 3.6 | Same page: Rights (under Provenance) | Rights information, TK labels and the embargo shown on the page, with Edit rights, Edit embargo and Export rights (JSON-LD) buttons; no Rights or Provenance card in the sidebar | [ ] | [ ] |

: Step 3

# Step 4. Valuations and the dashboard (requirement 10)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 4.1 | Gallery dashboard | Total items, with media, active loans, Total current valuation ZAR 801,000.00, last valuation date, valuation check | [ ] | [ ] |
| 4.2 | On "TEST painting edited" click Add valuation | Form opens with the artwork already chosen | [ ] | [ ] |
| 4.3 | Type Insurance, value 10000, currency ZAR, date today, valuer "TEST valuer"; tick Current; Save | "Valuation saved." shown once; valuation listed on the artwork | [ ] | [ ] |
| 4.4 | Gallery dashboard | Total rises by exactly 10,000 | [ ] | [ ] |
| 4.5 | Gallery > Valuations: edit the TEST valuation to 12000 | List shows 12,000; dashboard total follows | [ ] | [ ] |
| 4.6 | Delete the TEST valuation | Gone from the list and the artwork; dashboard back to ZAR 801,000 | [ ] | [ ] |

: Step 4

# Step 5. Loans in and out (requirement 6)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 5.1 | Gallery dashboard > Loans | Loans list filtered to gallery; the outgoing and incoming demo loans, marked Outgoing / Incoming | [ ] | [ ] |
| 5.2 | New loan (or Loan out from the artwork page): type Outgoing (lending), partner "TEST museum", dates; Save | Loan created with a GAL-LO-... number, status draft | [ ] | [ ] |
| 5.3 | Add "TEST painting edited" to the loan | Artwork listed on the loan | [ ] | [ ] |
| 5.4 | Move the status step by step to On loan | Each step accepted; history shows every change | [ ] | [ ] |
| 5.5 | Open the artwork | Loans panel shows the TEST loan, Out, On loan | [ ] | [ ] |
| 5.6 | Back on the loan: Record return | "Status is now: returned"; artwork panel shows returned | [ ] | [ ] |
| 5.7 | New loan type Incoming (borrowing), partner "TEST lender" | GAL-LI-... number; shown as Incoming | [ ] | [ ] |
| 5.8 | Loan dashboard | Counts match the loans you see | [ ] | [ ] |

: Step 5

# Step 6. Staff artwork requests (extra c)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 6.1 | Artwork requests > Review | Pending Faculty of Law boardroom request; one work shows a clash warning (it is in the exhibition) | [ ] | [ ] |
| 6.2 | Approve both works; save | "Request ... " message shown once; request approved | [ ] | [ ] |
| 6.3 | Placements | Approved works listed as "approved, not yet handed over" | [ ] | [ ] |
| 6.4 | Mark handed over, then Mark returned on one work | Returned work leaves the placements list | [ ] | [ ] |
| 6.5 | New request: search for an artwork by title in the picker; fill department, purpose (from the list), room; submit | Request number AR-...; availability check runs; clash warning does not name other staff | [ ] | [ ] |

: Step 6

# Step 7. Exhibitions (requirement 5)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 7.1 | Exhibitions dashboard | "Currently Open" shows only Campus Collection Highlights (count 1, 5 objects); no cancelled exhibitions | [ ] | [ ] |
| 7.2 | Open Campus Collection Highlights | Rooms, artworks, checklist, Installation images card | [ ] | [ ] |
| 7.3 | New exhibition "TEST exhibition", type and status from the lists, dates; add a section, an event, a storyline | Each saves; values reload on edit | [ ] | [ ] |
| 7.4 | Add "TEST painting edited" to the TEST exhibition | Listed; artwork page shows "Exhibited in: TEST exhibition" | [ ] | [ ] |
| 7.5 | Upload an installation image with caption and credit | Image shows on the exhibition page | [ ] | [ ] |
| 7.6 | Remove the artwork from the TEST exhibition | Gone from the exhibition list; artwork page still shows it, marked removed on today's date | [ ] | [ ] |

: Step 7

# Step 8. Condition (requirement 4)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 8.1 | On "TEST painting edited": More > Condition reports > new report; rating and damage type from the lists; notes | Report saved; rating and notes shown | [ ] | [ ] |
| 8.2 | Upload a photo to the report | Photo shows on this report (not another) | [ ] | [ ] |
| 8.3 | Condition list; filter by rating | The report appears; filter works | [ ] | [ ] |
| 8.4 | Open the printable report | Report with rating, damage and photo | [ ] | [ ] |

: Step 8

# Step 9. Location, labels and scanning (requirement 3)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 9.1 | On "Fragments of a Silent City": More > Print label | Label with title, identifier and a barcode drawn by the system (no outside image) | [ ] | [ ] |
| 9.1a | On the label page: Download PNG | An image file of the label opens (title, identifier, barcode), not an empty file | [ ] | [ ] |
| 9.1b | On "TEST painting edited": More > Link physical storage; pick a container; save | Artwork page shows it under Physical storage | [ ] | [ ] |
| 9.2 | Assign a barcode: enter "TEST-BC-001"; save | Barcode listed; label now prints TEST-BC-001 | [ ] | [ ] |
| 9.3 | Storage > Scan; type GALLERY-DEMO-01, Enter | Artwork shown with its current location (Gallery Store, NWU demo box) | [ ] | [ ] |
| 9.4 | Then type LOC-1, Enter | "Location confirmed" | [ ] | [ ] |
| 9.5 | Type GALLERY-DEMO-01, then LOC-3 | Moved to Main Hall; record shows the new location | [ ] | [ ] |
| 9.6 | Type GALLERY-DEMO-01, then LOC-1 | Back in Gallery Store (leave it here for the demo) | [ ] | [ ] |
| 9.7 | Optional, on a phone on heratio.org: Scan > camera button | Camera reads the label (not yet tried: note the result) | [ ] | [ ] |
| 9.8 | Storage location page: Print label | Location label with LOC-1 barcode | [ ] | [ ] |

: Step 9

# Step 10. Acquisitions, rights and search (requirements 7, 8, 9)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 10.1 | Accessions > Add: identifier "TEST-ACC-1", title, date, source, donor; Save | Accession saved; values reload on edit | [ ] | [ ] |
| 10.2 | Advanced search: title words of an artwork | Artwork found | [ ] | [ ] |
| 10.3 | Turn on the semantic switch; search "a quiet landscape" | Related artworks listed | [ ] | [ ] |

: Step 10

# Step 11. Value of the collection (requirement 10)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 11.1 | Heritage accounting dashboard | Asset counts, carrying value by class | [ ] | [ ] |
| 11.2 | Open an asset; revalue it | Carrying amount and last valuation date change; history row added | [ ] | [ ] |

: Step 11

# Step 12. Reports to Excel and PDF (requirement 10)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 12.1 | Reports > Report builder > New | Data source list includes Gallery artworks | [ ] | [ ] |
| 12.2 | Source Gallery artworks; tick identifier, title, artist, medium, current value, valuation date; sort by value high to low; name "TEST report"; Save | "Report saved." shown once; report shows rows | [ ] | [ ] |
| 12.3 | Download Excel | Opens in Excel: green header, values as numbers, all rows | [ ] | [ ] |
| 12.4 | Download PDF | A4 PDF with the rows; "Generated" time in SAST | [ ] | [ ] |
| 12.5 | Download CSV | Opens; headings match the values | [ ] | [ ] |
| 12.6 | Edit the report (add a filter); then delete it | Filter applies; after delete the report is gone | [ ] | [ ] |

: Step 12

# Step 13. Bulk import from a spreadsheet (extra a)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 13.1 | Import > new import, sector Gallery; download the gallery template | Excel template with gallery columns | [ ] | [ ] |
| 13.2 | Fill two rows (object numbers TEST-IMP-1 and TEST-IMP-2, title, artist, date, medium, dimensions, value) and one row with no title; upload | Columns map themselves from the headings; "&" shows correctly on the page | [ ] | [ ] |
| 13.3 | Validate | Two rows valid; the row without a title reported as an error | [ ] | [ ] |
| 13.4 | Preview | Mapped values shown per row | [ ] | [ ] |
| 13.5 | Commit | Two artworks created; each shows artist (linked), date, medium, dimensions and its valuation | [ ] | [ ] |

: Step 13

# Step 14. Rights in detail (requirement 8)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 14.1 | On "TEST painting edited": Rights section (under Provenance) > Add rights | Full rights editor | [ ] | [ ] |
| 14.2 | Basis, rights statement, holder (pick from list), start and end dates, acts, a TK label; Save | Saved; every value shows in the Rights section on the artwork page | [ ] | [ ] |
| 14.3 | Edit; change only the note; Save | Dates, holder and basis unchanged | [ ] | [ ] |
| 14.4 | Rights section > Add embargo, with reason and notes | Embargo shown in the Rights section; reason and notes kept separately; signed out, the artwork now shows "page not found" | [ ] | [ ] |
| 14.5 | Release the embargo; delete the rights record | Embargo and rights gone from the Rights section | [ ] | [ ] |

: Step 14

# Step 15. Their own fields (requirement 2)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 15.1 | Admin > Custom fields > Add: entity type Gallery artwork, label "TEST purchase fund", type text; Save | Field listed as Gallery artwork | [ ] | [ ] |
| 15.2 | Edit "TEST painting edited" | "Additional fields" section with TEST purchase fund | [ ] | [ ] |
| 15.3 | Enter "TEST fund"; Save | Shows on the record page under Additional fields | [ ] | [ ] |
| 15.4 | Delete the custom field definition | Field gone from the form and the record page | [ ] | [ ] |

: Step 15

# Step 16. Publishing (what visitors see)

| # | Action | Expected result | Pass | Fail |
|---|---|---|---|---|
| 16.1 | On "TEST painting edited": More > Publication status | Page shows its current status (Draft for a new artwork); if it has no level of description, a Level of description list with Item chosen | [ ] | [ ] |
| 16.2 | Choose Published; Update | Back on the artwork; signed out (or in a private window) the artwork opens for visitors | [ ] | [ ] |
| 16.3 | Set it back to Draft | Signed out, the artwork shows "page not found" again | [ ] | [ ] |

: Step 16

# Clean-up after testing

| # | Action | Done |
|---|---|---|
| C.1 | Delete artworks named TEST (and TEST-IMP-1, TEST-IMP-2); their valuations go with them | [ ] |
| C.2 | Delete TEST loans; set TEST exhibition to Canceled | [ ] |
| C.3 | Delete the TEST accession and the TEST report (if left) | [ ] |
| C.4 | Check GALLERY-DEMO-01 is back in Gallery Store and the dashboard shows ZAR 801,000 | [ ] |
| C.5 | Tell the Heratio team which checks failed, with the step number | [ ] |

: Clean-up

Anything that cannot be removed from the screens (TEST artwork requests, a cancelled TEST exhibition) can be cleared by the Heratio team.

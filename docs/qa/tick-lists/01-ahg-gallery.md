# 01 - ahg-gallery: CRUD tick list

Scope: Gallery: artworks, artists, valuations, venues, gallery loans and gallery reports.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: NWU demo artwork `mineral-current` (id 912541), gallery valuation 3, NWU demo loans 8 and 9, QA seed artist 3 (Naledi Moremi, linked to authority record `naledi-moremi`), QA seed venue 3 (Main Hall) and QA seed facility report 1 (loan 8). QA seed data (script `/home/johanpiet/dev-qa-seed.php`, everything tagged "QA seed") was added to heratio_dev on 8 December 2026 and these screens were opened again. Gallery loans redirect to the loan module (`/loan?sector=gallery`), so their full field list is in 03-ahg-loan.md.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `gallery-reports` | `/gallery-reports` | 200 | Gallery Reports Dashboard |
| S2 | `gallery-reports/exhibitions` | `/gallery-reports/exhibitions` | 200 | Exhibitions Report |
| S3 | `gallery-reports/facility-reports` | `/gallery-reports/facility-reports` | 200 | Facility Reports |
| S4 | `gallery-reports/loans` | `/gallery-reports/loans` | 200 | Loans Report |
| S5 | `gallery-reports/spaces` | `/gallery-reports/spaces` | 200 | Spaces Report |
| S6 | `gallery-reports/valuations` | `/gallery-reports/valuations` | 200 | Valuations Report |
| S7 | `gallery/add` | `/gallery/add` | 200 | Gallery Cataloguing Artwork - Generic Object template |
| S8 | `gallery/artists` | `/gallery/artists` | 200 | Showing 8 results |
| S9 | `gallery/artists/create` | `/gallery/artists/create` | 200 | Add gallery artist |
| S10 | `gallery/artists/{id}` | `/gallery/artists/3` | 200 | Naledi Moremi |
| S11 | `gallery/browse` | `/gallery/browse` | 200 | Showing 55 results |
| S12 | `gallery/dashboard` | `/gallery/dashboard` | 200 | Gallery Management |
| S13 | `gallery/facility-report/{id}` | `/gallery/facility-report/1` | 200 | Facility Report |
| S14 | `gallery/index` | `/gallery/index` | 200 | Gallery |
| S15 | `gallery/loans` | `/gallery/loans` | 200 -> /loan?sector=gallery | Loan Management |
| S16 | `gallery/loans/create` | `/gallery/loans/create` | 200 -> /loan/create?sector=gallery | Create Loan |
| S17 | `gallery/loans/{id}` | `/gallery/loans/8` | 200 -> /loan/8 | MUS-LO-2026-0006 On Loan Outgoing |
| S18 | `gallery/valuations` | `/gallery/valuations` | 200 | Valuations |
| S19 | `gallery/valuations/create` | `/gallery/valuations/create` | 200 | Create Valuation |
| S20 | `gallery/valuations/{id}` | `/gallery/valuations/3` | 200 | Valuations |
| S21 | `gallery/valuations/{id}/edit` | `/gallery/valuations/3/edit` | 200 | Edit Valuation |
| S22 | `gallery/venues` | `/gallery/venues` | 200 | Venues |
| S23 | `gallery/venues/create` | `/gallery/venues/create` | 200 | Create Venue |
| S24 | `gallery/venues/{id}` | `/gallery/venues/3` | 200 | QA seed Main Hall |
| S25 | `gallery/{slug}` | `/gallery/mineral-current` | 200 | Painting (digital reproduction) Mineral Current |
| S26 | `gallery/{slug}/edit` | `/gallery/mineral-current/edit` | 200 | Gallery Cataloguing Artwork - Generic Object template |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [ ] `GET` gallery/valuations/search-artworks - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen

## S1. Gallery Reports Dashboard

Route: `GET gallery-reports` (`GalleryController@reportsIndex`)
Checked at: `/gallery-reports`

Views: `packages/ahg-gallery/resources/views/galleryReports/index.blade.php`

### Buttons and links

- [ ] Exhibitions (`/gallery-reports/exhibitions`) : does what it says; result checked (opens the right page/record)
- [ ] Loans (`/gallery-reports/loans`) : does what it says; result checked (opens the right page/record)
- [ ] Valuations (`/gallery-reports/valuations`) : does what it says; result checked (opens the right page/record)
- [ ] Facility Reports (`/gallery-reports/facility-reports`) : does what it says; result checked (opens the right page/record)
- [ ] Spaces (`/gallery-reports/spaces`) : does what it says; result checked (opens the right page/record)
- [ ] View Report (`/gallery-reports/exhibitions`) : does what it says; result checked (opens the right page/record)
- [ ] Open loans (`/loan?sector=gallery`) : does what it says; result checked (opens the right page/record)
- [ ] View Report (`/gallery-reports/loans`) : does what it says; result checked (opens the right page/record)
- [ ] View Report (`/gallery-reports/valuations`) : does what it says; result checked (opens the right page/record)

## S2. Exhibitions Report

Route: `GET gallery-reports/exhibitions` (`GalleryController@reportsExhibitions`)
Checked at: `/gallery-reports/exhibitions`

Views: `packages/ahg-gallery/resources/views/galleryReports/exhibitions.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `GET /gallery-reports/exhibitions` -> `GalleryController@reportsExhibitions` (filter)

### Fields

**Filter Options**

- [ ] Status (`status`, select, options: Dropdown Manager (`exhibition_status`); 10 on screen) : applies | clears | combined

### Buttons and links

- [ ] Apply Filters (`GET /gallery-reports/exhibitions`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Clear (`/gallery-reports/exhibitions`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving)
- [ ] Row links x7 (`exhibition/{id}`, e.g. `/exhibition/1`) : each opens the right record; result checked (opens the right page/record)

## S3. Facility Reports

Route: `GET gallery-reports/facility-reports` (`GalleryController@reportsFacilityReports`)
Checked at: `/gallery-reports/facility-reports`

Views: `packages/ahg-gallery/resources/views/galleryReports/facility-reports.blade.php`

### Buttons and links

- [ ] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving)

## S4. Loans Report

Route: `GET gallery-reports/loans` (`GalleryController@reportsLoans`)
Checked at: `/gallery-reports/loans`

Views: `packages/ahg-gallery/resources/views/galleryReports/loans.blade.php`

### Buttons and links

- [ ] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving)
- [ ] Open gallery loans (`/loan?sector=gallery`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x2 (`loan/{id}`, e.g. `/loan/8`) : each opens the right record; result checked (opens the right page/record)

## S5. Spaces Report

Route: `GET gallery-reports/spaces` (`GalleryController@reportsSpaces`)
Checked at: `/gallery-reports/spaces`

Views: `packages/ahg-gallery/resources/views/galleryReports/spaces.blade.php`

### Buttons and links

- [ ] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving)

## S6. Valuations Report

Route: `GET gallery-reports/valuations` (`GalleryController@reportsValuations`)
Checked at: `/gallery-reports/valuations`

Views: `packages/ahg-gallery/resources/views/galleryReports/valuations.blade.php`

### Buttons and links

- [ ] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving)
- [ ] Row links x5 (`gallery/{slug}`, e.g. `/gallery/beyond-the-horizon`) : each opens the right record; result checked (opens the right page/record)

## S7. Gallery Cataloguing Artwork - Generic Object template

Route: `GET gallery/add` (`GalleryController@create`)
Checked at: `/gallery/add`

Views: `packages/ahg-gallery/resources/views/gallery/edit.blade.php`, `packages/ahg-core/resources/views/components/cco-template/selector.blade.php`, `packages/ahg-core/resources/views/components/cco-template/errors.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`, `packages/ahg-core/resources/views/components/autocomplete.blade.php`, `packages/ahg-translation/resources/views/components/icip-sensitivity-select.blade.php`

Forms:

- form 0 #editForm: `POST /gallery/store` -> `GalleryController@store` (create)

### Fields

**Field Legend**

- [ ] (no label) (`template`, hidden, value=generic) : carried through on save with the right value

**Object/Work CCO Chapter 2**

- [ ] Work type (`work_type`, text, required) [template field `work_type`: required in 14/14] : C saved on create | R shown on record page
- [ ] Work type qualifier (`work_type_qualifier`, select, options: Dropdown Manager (`work_type_qualifier`); 4 on screen) [template field `work_type_qualifier`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Components/Parts (`components_count`, text) [template field `components_count`: recommended in 1/14 (Book/Manuscript); optional in 13/14] : C saved on create | R shown on record page
- [ ] Object number (`object_number`, text, required) [template field `object_number`: required in 14/14] : C saved on create | R shown on record page

**Titles/Names CCO Chapter 3**

- [ ] Title (`title`, text, required) [collapsed section] [template field `title`: required in 14/14] : C saved on create | R shown on record page
- [ ] Title type (`title_type`, select, required, options: Dropdown Manager (`title_type`); 8 on screen) [collapsed section] [template field `title_type`: required in 14/14] : C saved on create | R shown on record page
- [ ] Title language (`title_language`, text) [collapsed section] [template field `title_language`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Alternate titles (`alternate_title`, textarea) [collapsed section] [template field `alternate_titles`: optional in 14/14] : C saved on create | R shown on record page

**Creation CCO Chapter 4**

- [ ] Creator (Display) (`creator_display`, text, required) [collapsed section] [template field `creator_display`: required in 13/14; hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page
- [ ] (no label) (`creator`, hidden, value="") [template field `creator`: required in 11/14; recommended in 1/14 (Textile); optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : carried through on save with the right value
- [ ] Creator (Authority) (fills hidden `creator`, autocomplete, required) [collapsed section] : C saved on create | R shown on record page
- [ ] Creator role (`creator_role`, text, required) [collapsed section] [template field `creator_role`: required in 12/14; optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page
- [ ] Attribution qualifier (`attribution_qualifier`, select, options: Dropdown Manager (`attribution_qualifier`); 10 on screen) [collapsed section] [template field `attribution_qualifier`: recommended in 13/14; hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page
- [ ] Date (display) (`creation_date_display`, text, required) [collapsed section] [template field `creation_date_display`: required in 14/14] : C saved on create | R shown on record page
- [ ] Earliest date (`creation_date_earliest`, date) [collapsed section] [template field `creation_date_earliest`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Latest date (`creation_date_latest`, date) [collapsed section] [template field `creation_date_latest`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Place of creation (`creation_place`, text) [collapsed section] [template field `creation_place`: required in 1/14 (Natural Specimen); recommended in 13/14] : C saved on create | R shown on record page
- [ ] Culture/People (`culture`, text) [collapsed section] [template field `culture`: required in 1/14 (Textile); recommended in 1/14 (Ceramic); optional in 12/14] : C saved on create | R shown on record page

**Styles/Periods CCO Chapter 5**

- [ ] Style (`style`, text) [collapsed section] [template field `style`: recommended in 12/14; hidden in 2/14 (Archival Object, Natural Specimen)] : C saved on create | R shown on record page
- [ ] Period (`period`, text) [collapsed section] [template field `period`: optional in 14/14] : C saved on create | R shown on record page
- [ ] School/Group (`school_group`, text) [collapsed section] [template field `school_group`: optional in 14/14] : C saved on create | R shown on record page

**Measurements CCO Chapter 6**

- [ ] Dimensions (Display) (`dimensions_display`, textarea, required) [collapsed section] [template field `dimensions_display`: required in 14/14] : C saved on create | R shown on record page
- [ ] Height (`height_value`, text) [collapsed section] [template field `height_value`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Width (`width_value`, text) [collapsed section] [template field `width_value`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Depth (`depth_value`, text) [collapsed section] [template field `depth_value`: required in 3/14 (Sculpture, Ceramic, Furniture); recommended in 1/14 (Decorative Art); optional in 9/14; hidden in 1/14 (Numismatic)] : C saved on create | R shown on record page
- [ ] Weight (`weight_value`, text) [collapsed section] [template field `weight_value`: required in 1/14 (Numismatic); recommended in 1/14 (Sculpture); optional in 12/14] : C saved on create | R shown on record page
- [ ] Dimension notes (`dimension_notes`, textarea) [collapsed section] [template field `dimension_notes`: optional in 14/14] : C saved on create | R shown on record page

**Materials/Techniques CCO Chapter 7**

- [ ] Medium (Display) (`materials_display`, textarea, required) [collapsed section] [template field `materials_display`: required in 14/14] : C saved on create | R shown on record page
- [ ] Materials (Indexed) (`materials`, text) [collapsed section] [template field `materials`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Techniques (`techniques`, text) [collapsed section] [template field `techniques`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Support (`support`, text, required) [collapsed section] [template field `support`: required in 8/14; recommended in 1/14 (Photograph); hidden in 5/14] : C saved on create | R shown on record page

**Subject Matter CCO Chapter 8**

- [ ] Subject (Display) (`subject_display`, textarea) [collapsed section] [template field `subject_display`: required in 1/14 (Archival Object); recommended in 13/14] : C saved on create | R shown on record page
- [ ] Subjects depicted (`subjects_depicted`, text) [collapsed section] [template field `subjects_depicted`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Iconography (`iconography`, text) [collapsed section] [template field `iconography`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Named subjects (`named_subjects`, text) [collapsed section] [template field `named_subjects`: optional in 14/14] : C saved on create | R shown on record page

**Inscriptions CCO Chapter 9**

- [ ] Inscriptions (`inscriptions`, textarea) [collapsed section] [template field `inscriptions`: required in 1/14 (Numismatic); optional in 13/14] : C saved on create | R shown on record page
- [ ] Signature (`signature`, text) [collapsed section] [template field `signature`: recommended in 12/14; optional in 1/14 (Furniture); hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page
- [ ] Marks/Labels (`marks`, textarea) [collapsed section] [template field `marks`: recommended in 2/14 (Furniture, Decorative Art); optional in 12/14] : C saved on create | R shown on record page

**State/Edition CCO Chapter 10**

- [ ] Edition number (`edition_number`, text) [collapsed section] [template field `edition_number`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : C saved on create | R shown on record page
- [ ] Edition size (`edition_size`, text) [collapsed section] [template field `edition_size`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : C saved on create | R shown on record page
- [ ] State (`state`, text) [collapsed section] [template field `state`: recommended in 1/14 (Print); hidden in 13/14] : C saved on create | R shown on record page
- [ ] Impression quality (`impression_quality`, select, options: Dropdown Manager (`impression_quality`); 6 on screen) [collapsed section] [template field `impression_quality`: recommended in 1/14 (Print); hidden in 13/14] : C saved on create | R shown on record page

**Description CCO Chapter 11**

- [ ] Description (`description`, textarea) [collapsed section] [template field `description`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Physical description (`physical_description`, textarea) [collapsed section] [template field `physical_description`: optional in 14/14] : C saved on create | R shown on record page

**Condition CCO Chapter 12**

- [ ] Condition summary (`condition_summary`, textarea) [collapsed section] [template field `condition_summary`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Condition notes (`condition_notes`, textarea) [collapsed section] [template field `condition_notes`: optional in 14/14] : C saved on create | R shown on record page

**Current Location CCO Chapter 13**

- [ ] Repository (`repository`, select, required, options: `$repositories` = $repositories; 2 on screen) [collapsed section] [template field `repository`: required in 14/14] : C saved on create | R shown on record page
- [ ] Location (`location_within_repository`, text) [collapsed section] [template field `location_within_repository`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Credit line (`credit_line`, text) [collapsed section] [template field `credit_line`: recommended in 14/14] : C saved on create | R shown on record page

**Related Works CCO Chapter 14**

- [ ] Related works (`related_works`, textarea) [collapsed section] [template field `related_works`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Relationship type (`relationship_type`, select, options: Dropdown Manager (`relationship_type`); 9 on screen) [collapsed section] [template field `relationship_type`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Exhibition history (`exhibition_history`, textarea) [collapsed section] [template field `exhibition_history`: optional in 14/14] : C saved on create | R shown on record page

**Rights CCO Chapter 15**

- [ ] Rights statement (`rights_statement`, textarea) [collapsed section] [template field `rights_statement`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Copyright holder (`copyright_holder`, text) [collapsed section] [template field `copyright_holder`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Reproduction conditions (`reproduction_conditions`, textarea) [collapsed section] [template field `reproduction_conditions`: optional in 14/14] : C saved on create | R shown on record page
- [ ] ICIP cultural-sensitivity classification (`icip_sensitivity`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] [template field `icip_sensitivity`: not set in 14/14] : C saved on create | R shown on record page
- [ ] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `GalleryController@store`) : carried through on save with the right value

**Additional fields**

- [ ] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page
- [ ] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page
- [ ] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page
- [ ] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page
- [ ] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page
- [ ] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 4 on screen) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page
- [ ] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 3 on screen) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page
- [ ] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page

**Item Physical Location Storage & Access**

- [ ] Storage container (`item_physical_object_id`, select, options: `$physicalObjects` = $physicalObjects; 6 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Item barcode (`item_barcode`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Box (`item_box_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Folder (`item_folder_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Shelf (`item_shelf`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Row (`item_row`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Position (`item_position`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Item # (`item_item_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Extent value (`item_extent_value`, number) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Extent unit (`item_extent_unit`, select, options: Dropdown Manager (`extent_unit`); 8 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Condition (`item_condition_status`, select, options: Dropdown Manager (`condition_status`); 6 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Access status (`item_access_status`, select, options: Dropdown Manager (`access_status`); 5 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Condition notes (`item_condition_notes`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page
- [ ] Location notes (`item_location_notes`, textarea) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page

**Administration area**

- [ ] Display standard (`displayStandard`, select, options: `$displayStandards ?? []`; 10 on screen) : C saved on create | R shown on record page
- [ ] Make this selection the new default for existing children (`displayStandardUpdateDescendants`, checkbox) : C saved on create | R shown on record page

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `parent` (input, `edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `id` (input, `edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Item links x13 (e.g. "Painting", "Sculpture") (`href=# listener:click/keydown; script refs [data-template] data-template=painting .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts)
- [ ] Generic Object (`href=# listener:click/keydown; script refs [data-template] data-template=generic .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts)
- [ ] CCO Guide (`/`) : does what it says; result checked (opens the right page/record)
- [ ] CDWA (`/research/publications/electronic_publications/cdwa/`) : does what it says; result checked (opens the right page/record)
- [ ] Object/Work CCO Chapter 2 (`data-bs-toggle=collapse data-bs-target=#collapseObjectWork`) : does what it says; result checked (section expands and collapses)
- [ ] Additional fields (`data-bs-toggle=collapse data-bs-target=#custom-fields-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Item Physical Location Storage & Access (`data-bs-toggle=collapse data-bs-target=#collapse-physical-location`) : does what it says; result checked (section expands and collapses)
- [ ] Administration area (`data-bs-toggle=collapse data-bs-target=#admin-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Item controls x54 (e.g. "Help", "Help") (`listener:click; script refs [data-field] data-field=work_type`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Dictate into this field x3 (`listener:click; script refs .voice-field-mic`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Generate identifier (`#btn-generate-identifier listener:click; script refs #btn-generate-identifier`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x13 (e.g. "Titles/Names CCO Chapter 3", "Creation CCO Chapter 4") (`data-bs-toggle=collapse data-bs-target=#collapseTitle`) : does what it says; result checked (section expands and collapses)
- [ ] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save (`POST /gallery/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/gallery/browse`) : does what it says; result checked (returns without saving)

## S8. Showing 8 results

Route: `GET gallery/artists` (`GalleryController@artists`)
Checked at: `/gallery/artists`

Views: `packages/ahg-gallery/resources/views/gallery/artists.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/sort-pickers.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- form 0 #inline-search: `GET /gallery/artists` -> `GalleryController@artists` (filter)

### Fields

**(no section heading)**

- [ ] Search artists (`subquery`, search) : applies | clears | combined

### Buttons and links

- [ ] Search (`GET /gallery/artists`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Sort by: Name (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works)
- [ ] Name (`/gallery/artists?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Date modified (`/gallery/artists?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Nationality (`/gallery/artists?sort=nationality`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Add new (`/gallery/artists/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] AI-generated (`/gallery/browse?subquery=AI-generated`) : does what it says; result checked (opens the right page/record)
- [ ] Demo Painter (example.test) (`/gallery/browse?subquery=Demo%20Painter%20%28example.test%29`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x5 (`gallery/artists/{id}`, e.g. `/gallery/artists/3`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links (`/actor/pieterse-fonds`) : does what it says; result checked (opens the right page/record)

## S9. Add gallery artist

Route: `GET gallery/artists/create` (`GalleryController@createArtist`)
Checked at: `/gallery/artists/create`

Views: `packages/ahg-gallery/resources/views/gallery/artist-create.blade.php`

Forms:

- form 0: `POST /gallery/artists/store` -> `GalleryController@storeArtist` (create)

### Fields

**Identity**

- [ ] Display name (`display_name`, text, required) : C saved on create | R shown on record page
- [ ] Sort name (`sort_name`, text) : C saved on create | R shown on record page
- [ ] Linked authority record (ID) (`actor_id`, number) : C saved on create | R shown on record page

**Biographical information**

- [ ] Birth date (`birth_date`, text) : C saved on create | R shown on record page
- [ ] Birth place (`birth_place`, text) : C saved on create | R shown on record page
- [ ] Death date (`death_date`, text) : C saved on create | R shown on record page
- [ ] Death place (`death_place`, text) : C saved on create | R shown on record page
- [ ] Nationality (`nationality`, text) : C saved on create | R shown on record page
- [ ] Active period (`active_period`, text) : C saved on create | R shown on record page

**Artistic practice**

- [ ] Artist type (`artist_type`, select, options: `$artistTypes` = $choices['artistTypes']; 13 on screen) : C saved on create | R shown on record page
- [ ] Medium / Specialty (`medium_specialty`, text) : C saved on create | R shown on record page
- [ ] Movement / Style (`movement_style`, text) : C saved on create | R shown on record page
- [ ] Represented by (`represented`, text) : C saved on create | R shown on record page

**Biography / Statement / CV**

- [ ] Biography (`biography`, textarea) : C saved on create | R shown on record page
- [ ] Artist statement (`artist_statement`, textarea) : C saved on create | R shown on record page
- [ ] Curriculum Vitae (`cv`, textarea) : C saved on create | R shown on record page

**Contact information**

- [ ] Email (`email`, email) : C saved on create | R shown on record page
- [ ] Phone (`phone`, text) : C saved on create | R shown on record page
- [ ] Website (`website`, text) : C saved on create | R shown on record page
- [ ] Studio address (`studio_address`, text) : C saved on create | R shown on record page

**Social media**

- [ ] Instagram (`instagram`, text) : C saved on create | R shown on record page
- [ ] Twitter / X (`twitter`, text) : C saved on create | R shown on record page
- [ ] Facebook (`facebook`, text) : C saved on create | R shown on record page

**Notes / Status**

- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page
- [ ] Active (`is_active`, hidden, value=0) : carried through on save with the right value
- [ ] Active (`is_active`, checkbox) : C saved on create | R shown on record page

### Buttons and links

- [ ] Cancel (`/gallery/artists`) : does what it says; result checked (returns without saving)
- [ ] Create (`POST /gallery/artists/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S10. Naledi Moremi

Route: `GET gallery/artists/{id}` (`GalleryController@showArtist`)
Checked at: `/gallery/artists/3`

Views: `packages/ahg-gallery/resources/views/gallery/artist-show.blade.php`

### Buttons and links

- [ ] naledi-moremi@example.test (`naledi-moremi@example.test`) : does what it says; result checked (opens the right page/record)
- [ ] https://naledi-moremi.example.test (`/`) : does what it says; result checked (opens the right page/record)
- [ ] @naledimoremi (`/naledimoremi`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S11. Showing 55 results

Route: `GET gallery/browse` (`GalleryController@browse`)
Checked at: `/gallery/browse`

Views: `packages/ahg-gallery/resources/views/gallery/browse.blade.php`, `packages/ahg-display/resources/views/partials/_active-type-bar.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/sort-pickers.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- form 0 #inline-search: `GET /gallery/browse` -> `GalleryController@browse` (filter)

### Fields

**(no section heading)**

- [ ] Search gallery artworks (`subquery`, search) : applies | clears | combined

### Buttons and links

- [ ] Gallery (`/glam/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Clear all (`/glam/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET /gallery/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Repository (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] All repositories (`/gallery/browse`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Title (`/gallery/browse?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] (no text: dropdown-item ) (`/gallery/browse?repository=6`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Date modified (`/gallery/browse?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Identifier (`/gallery/browse?sort=identifier`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Artist (`/gallery/browse?sort=artist`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Sort by: Title (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works)
- [ ] Add new (`/gallery/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Pagination / breadcrumb links x6 : move between pages and keep filters

## S12. Gallery Management

Route: `GET gallery/dashboard` (`GalleryController@dashboard`)
Checked at: `/gallery/dashboard`

Views: `packages/ahg-gallery/resources/views/gallery/dashboard.blade.php`

### Buttons and links

- [ ] View valuations (`/gallery/valuations`) : does what it says; result checked (opens the right page/record)
- [ ] Add new gallery item (`/gallery/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Browse all items (`/gallery/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Advanced search (`/glam/search?displayStandard=gallery`) : does what it says; result checked (opens the right page/record)
- [ ] Gallery Reports (`/gallery-reports`) : does what it says; result checked (opens the right page/record)
- [ ] Artists (`/gallery/artists`) : does what it says; result checked (opens the right page/record)
- [ ] Loans (loan module, gallery) (`/gallery/loans`) : does what it says; result checked (opens the right page/record)
- [ ] Valuations (`/gallery/valuations`) : does what it says; result checked (opens the right page/record)
- [ ] Venues (`/gallery/venues`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x10 (`gallery/{slug}`, e.g. `/gallery/charles-pickrell-e69xn-0p-3e-unsplash`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x10 (`gallery/{slug}/edit`, e.g. `/gallery/charles-pickrell-e69xn-0p-3e-unsplash/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)

## S13. Facility Report

Route: `GET gallery/facility-report/{id}` (`GalleryController@facilityReport`)
Checked at: `/gallery/facility-report/1`

Views: `packages/ahg-gallery/resources/views/gallery/facility-report.blade.php`

## S14. Gallery

Route: `GET gallery/index` (`GalleryController@galleryIndex`)
Checked at: `/gallery/index`

Views: `packages/ahg-gallery/resources/views/gallery/index.blade.php`

### Buttons and links

- [ ] Browse Artworks (`/gallery/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Artists (`/gallery/artists`) : does what it says; result checked (opens the right page/record)
- [ ] Dashboard (`/gallery/dashboard`) : does what it says; result checked (opens the right page/record)

## S15. Loan Management

Route: `GET gallery/loans` (`GalleryController@loans`)
Checked at: `/gallery/loans`

Forms:

- form 0: `GET /loan` -> `LoanController@index` (filter)

### Fields

**All Types Loans Out Loans In All Statuses Pending Approved Active Returned Overd**

- [ ] (no label) (`sector`, hidden, value=gallery) : carried through on save with the right value
- [ ] Search loans... (placeholder only, no label) (`search`, text) : applies | clears | combined
- [ ] (no label) (`type`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined
- [ ] (no label) (`status`, select, options: not traced: built in a shared partial, component or script; 5 on screen) : applies | clears | combined
- [ ] Overdue (`overdue`, checkbox) : applies | clears | combined

### Buttons and links

- [ ] Filter (`GET /loan`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Clear (`/loan?sector=gallery`) : does what it says; result checked (opens the right page/record)
- [ ] New Loan Out x2 (`/loan/create?type=out&sector=gallery`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] New Loan In x2 (`/loan/create?type=in&sector=gallery`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] View Exhibitions (`/exhibition`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x2 (`loan/{id}`, e.g. `/loan/8`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x2 (`loan/{id}/edit`, e.g. `/loan/8/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S16. Create Loan

Route: `GET gallery/loans/create` (`GalleryController@createLoan`)
Checked at: `/gallery/loans/create`

Forms:

- form 0 #loanForm: `POST /loan/create` -> `LoanController@store` (create)

### Fields

**(no section heading)**

- [ ] (no label) (`object_id`, hidden, value="") : carried through on save with the right value

**General Information**

- [ ] Loan Type (`loan_type`, select, required, options: not traced: built in a shared partial, component or script; 2 on screen) : C saved on create | R shown on record page
- [ ] Sector (`sector`, select, required, options: not traced: built in a shared partial, component or script; 5 on screen) : C saved on create | R shown on record page
- [ ] Purpose (`purpose`, select, options: not traced: built in a shared partial, component or script; 13 on screen) : C saved on create | R shown on record page
- [ ] Title (`title`, text) : C saved on create | R shown on record page
- [ ] Description (`description`, textarea) : C saved on create | R shown on record page
- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page

**Partner Information**

- [ ] Partner Institution (`partner_institution`, text, required) : C saved on create | R shown on record page
- [ ] Contact Name (`partner_contact_name`, text) : C saved on create | R shown on record page
- [ ] Contact Email (`partner_contact_email`, email) : C saved on create | R shown on record page
- [ ] Contact Phone (`partner_contact_phone`, text) : C saved on create | R shown on record page
- [ ] Address (`partner_address`, textarea) : C saved on create | R shown on record page

**Dates**

- [ ] Request Date (`request_date`, date) : C saved on create | R shown on record page
- [ ] Start Date (`start_date`, date) : C saved on create | R shown on record page
- [ ] End Date (`end_date`, date) : C saved on create | R shown on record page

**Insurance & Fees**

- [ ] Insurance Type (`insurance_type`, select, options: not traced: built in a shared partial, component or script; 5 on screen) : C saved on create | R shown on record page
- [ ] Insurance Value (`insurance_currency`, select, options: not traced: built in a shared partial, component or script; 4 on screen) : C saved on create | R shown on record page
- [ ] Insurance Value (`insurance_value`, number) : C saved on create | R shown on record page
- [ ] Insurance Provider (`insurance_provider`, text) : C saved on create | R shown on record page
- [ ] Policy Number (`insurance_policy_number`, text) : C saved on create | R shown on record page
- [ ] Loan Fee (`loan_fee_currency`, select, options: not traced: built in a shared partial, component or script; 4 on screen) : C saved on create | R shown on record page
- [ ] Loan Fee (`loan_fee`, number) : C saved on create | R shown on record page
- [ ] Repository ID (`repository_id`, number) : C saved on create | R shown on record page

### Buttons and links

- [ ] General Information (`data-bs-toggle=collapse data-bs-target=#general-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Partner Information (`data-bs-toggle=collapse data-bs-target=#partner-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Dates (`data-bs-toggle=collapse data-bs-target=#dates-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Insurance & Fees (`data-bs-toggle=collapse data-bs-target=#insurance-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Cancel (`/loan`) : does what it says; result checked (returns without saving)
- [ ] Create Loan (`POST /loan/create`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S17. MUS-LO-2026-0006 On Loan Outgoing

Route: `GET gallery/loans/{id}` (`GalleryController@showLoan`)
Checked at: `/gallery/loans/8`

Forms:

- forms x2 (one per row, first is form 0): `POST /ric-api/view-mode` -> `RicController@setViewMode` (action)
- form 2: `POST /loan/8/delete` -> `LoanController@delete` (delete)
- form 3: `POST /loan/8/add-object` -> `LoanController@addObject` (action)
- forms x2 (one per row, first is form 4): `POST /loan/{id}/remove-object/{objectId}` -> `LoanController@removeObject` (delete)
- form 6: `POST /loan/8/upload-document` -> `LoanController@uploadDocument` (action)
- form 7: `POST /loan/8/transition` -> `LoanController@transition` (action) [hidden: modal#transitionModal]
- form 8: `POST /loan/8/extend` -> `LoanController@extend` (action) [hidden: modal#extendModal]
- form 9: `POST /loan/8/return` -> `LoanController@returnLoan` (action) [hidden: modal#returnModal]

### Fields

**(no section heading)**

- [ ] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`entity_type`, hidden, value=loan, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`object_id`, hidden, value=8, x2, one per row/form) : carried through on save with the right value

**Loan Objects (2)**

- [ ] Search objects by title or identifier... (placeholder only, no label) (fills hidden `object_id`, autocomplete) : C saved by this form | R shown after save
- [ ] (no label) (`object_id`, hidden, required, value="") : carried through on save with the right value
- [ ] Insurance value (placeholder only, no label) (`insurance_value`, number) : C saved by this form | R shown after save
- [ ] Special requirements (placeholder only, no label) (`special_requirements`, text) : C saved by this form | R shown after save

**Documents (0)**

- [ ] (no label) (`document`, file, required) : C uploaded and shown on the record
- [ ] (no label) (`document_type`, select, required, options: not traced: built in a shared partial, component or script; 13 on screen) : C saved by this form | R shown after save

**Status History**

- [ ] (no label) (`new_status`, hidden, value="") : carried through on save with the right value

**Change Loan Status**

- [ ] Comment (optional) (`comment`, textarea) [in dialog] : C saved by this form | R shown after save

**Extend Loan**

- [ ] New End Date (`new_end_date`, date, required) [in dialog] : C saved by this form | R shown after save
- [ ] Reason (`reason`, textarea, required) [in dialog] : C saved by this form | R shown after save

**Record Loan Return**

- [ ] Return Date (`return_date`, date, required) [in dialog] : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Change Status (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Return Requested (`onclick=document.getElementById('transition-new-status').value='return_request data-bs-toggle=modal data-bs-target=#transitionModal onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content)
- [ ] Cancelled (`onclick=document.getElementById('transition-new-status').value='cancelled'; data-bs-toggle=modal data-bs-target=#transitionModal onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content)
- [ ] Extend (`data-bs-toggle=modal data-bs-target=#extendModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Record Return (`data-bs-toggle=modal data-bs-target=#returnModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Delete (`POST /loan/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] registrar@example.test (`registrar@example.test`) : does what it says; result checked (opens the right page/record)
- [ ] Add Object (`POST /loan/{id}/add-object`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Remove x2 (`POST /loan/{id}/remove-object/{objectId}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Upload (`POST /loan/{id}/upload-document`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] (no text: btn-close) x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Confirm Transition (`POST /loan/{id}/transition`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Extend Loan (`POST /loan/{id}/extend`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Record Return (`POST /loan/{id}/return`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Edit (`/loan/8/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Row links x2 (`{fallbackPlaceholder}`, e.g. `/913553`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S18. Valuations

Route: `GET gallery/valuations` (`GalleryController@valuations`)
Checked at: `/gallery/valuations`

Views: `packages/ahg-gallery/resources/views/gallery/valuations.blade.php`

Forms:

- forms x5 (one per row, first is form 0): `POST /gallery/valuations/{id}/delete` -> `GalleryController@destroyValuation` (delete)

### Buttons and links

- [ ] Create Valuation (`/gallery/valuations/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Delete x5 (`POST /gallery/valuations/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Row links x5 (`gallery/{slug}`, e.g. `/gallery/beyond-the-horizon`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x5 (`gallery/valuations/{id}/edit`, e.g. `/gallery/valuations/3/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)

## S19. Create Valuation

Route: `GET gallery/valuations/create` (`GalleryController@createValuation`)
Checked at: `/gallery/valuations/create`

Forms:

- form 0: `POST /gallery/valuations/store` -> `GalleryController@storeValuation` (create)

### Fields

**(no section heading)**

- [ ] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value

**Artwork**

- [ ] (no label) (`object_id`, hidden, value="") : carried through on save with the right value
- [ ] Find the artwork by title or identifier (fills hidden `object_id`, autocomplete) : C saved on create | R shown on record page

**Valuation Details**

- [ ] Valuation Type (`valuation_type`, select, required, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved on create | R shown on record page
- [ ] Value (`value_amount`, number, required) : C saved on create | R shown on record page
- [ ] Currency (`currency`, select, required, options: not traced: built in a shared partial, component or script; 4 on screen) : C saved on create | R shown on record page
- [ ] Valuation Date (`valuation_date`, date, required) : C saved on create | R shown on record page
- [ ] Valid Until (`valid_until`, date) : C saved on create | R shown on record page
- [ ] Appraiser (`appraiser_name`, text) : C saved on create | R shown on record page
- [ ] Appraiser organisation (`appraiser_organization`, text) : C saved on create | R shown on record page
- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page
- [ ] This is the current valuation of the artwork (`is_current`, checkbox) : C saved on create | R shown on record page

### Buttons and links

- [ ] Change (`#artwork-change listener:click; script refs #artwork-change`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Cancel (`/gallery/valuations`) : does what it says; result checked (returns without saving)
- [ ] Save (`POST /gallery/valuations/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S20. Valuations

Route: `GET gallery/valuations/{id}` (`GalleryController@showValuation`)
Checked at: `/gallery/valuations/3`

Views: `packages/ahg-gallery/resources/views/gallery/valuations.blade.php`

Forms:

- form 0: `POST /gallery/valuations/3/delete` -> `GalleryController@destroyValuation` (delete)

### Buttons and links

- [ ] Create Valuation (`/gallery/valuations/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Delete (`POST /gallery/valuations/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Row links (`/gallery/mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] Row links (`/gallery/valuations/3/edit`) : does what it says; result checked (edit form opens for this record with stored values)

## S21. Edit Valuation

Route: `GET gallery/valuations/{id}/edit` (`GalleryController@editValuation`)
Checked at: `/gallery/valuations/3/edit`

Forms:

- form 0: `POST /gallery/valuations/3/update` -> `GalleryController@updateValuation` (edit)

### Fields

**(no section heading)**

- [ ] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value

**Artwork**

- [ ] (no label) (`object_id`, hidden, value=912541) : carried through on save with the right value
- [ ] Find the artwork by title or identifier (fills hidden `object_id`, autocomplete) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Valuation Details**

- [ ] Valuation Type (`valuation_type`, select, required, options: not traced: built in a shared partial, component or script; 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Value (`value_amount`, number, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Currency (`currency`, select, required, options: not traced: built in a shared partial, component or script; 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Valuation Date (`valuation_date`, date, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Valid Until (`valid_until`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Appraiser (`appraiser_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Appraiser organisation (`appraiser_organization`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] This is the current valuation of the artwork (`is_current`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off

### Buttons and links

- [ ] Change (`#artwork-change listener:click; script refs #artwork-change`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Cancel (`/gallery/valuations?object_id=912541`) : does what it says; result checked (returns without saving)
- [ ] Save (`POST /gallery/valuations/{id}/update`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S22. Venues

Route: `GET gallery/venues` (`GalleryController@venues`)
Checked at: `/gallery/venues`

Views: `packages/ahg-gallery/resources/views/gallery/venues.blade.php`

### Buttons and links

- [ ] Create Venue (`/gallery/venues/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Row links x3 (`gallery/venues/{id}`, e.g. `/gallery/venues/3`) : each opens the right record; result checked (opens the right page/record)

## S23. Create Venue

Route: `GET gallery/venues/create` (`GalleryController@createVenue`)
Checked at: `/gallery/venues/create`

Views: `packages/ahg-gallery/resources/views/gallery/create-venue.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /gallery/venues/store` -> `GalleryController@storeVenue` (create)

### Fields

**(no section heading)**

- [ ] (no label) (`climate_controlled`, hidden, value=0) : carried through on save with the right value
- [ ] (no label) (`is_active`, hidden, value=0) : carried through on save with the right value

**Venue Details**

- [ ] Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Type (`venue_type`, select, options: Dropdown Manager (`gallery_venue_type`); 6 on screen) : C saved on create | R shown on record page
- [ ] Description (`description`, textarea) : C saved on create | R shown on record page
- [ ] Address (`address`, textarea) : C saved on create | R shown on record page
- [ ] Total area (square metres) (`total_area_sqm`, number) : C saved on create | R shown on record page
- [ ] Maximum visitors at one time (`max_capacity`, number) : C saved on create | R shown on record page
- [ ] Security level (`security_level`, select, options: Dropdown Manager (`gallery_venue_security_level`); 5 on screen) : C saved on create | R shown on record page
- [ ] Contact person (`contact_name`, text) : C saved on create | R shown on record page
- [ ] Contact email (`contact_email`, email) : C saved on create | R shown on record page
- [ ] Contact phone (`contact_phone`, text) : C saved on create | R shown on record page
- [ ] Climate controlled (`climate_controlled`, checkbox) : C saved on create | R shown on record page
- [ ] Active (in use) (`is_active`, checkbox) : C saved on create | R shown on record page

### Buttons and links

- [ ] Cancel (`/gallery/venues`) : does what it says; result checked (returns without saving)
- [ ] Save (`POST /gallery/venues/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S24. QA seed Main Hall

Route: `GET gallery/venues/{id}` (`GalleryController@showVenue`)
Checked at: `/gallery/venues/3`

Views: `packages/ahg-gallery/resources/views/gallery/view-venue.blade.php`

### Buttons and links

- [ ] venues@example.test (`venues@example.test`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Venues (`/gallery/venues`) : does what it says; result checked (returns without saving)

## S25. Painting (digital reproduction) Mineral Current

Route: `GET gallery/{slug}` (`GalleryController@show`)
Checked at: `/gallery/mineral-current`

Views: `packages/ahg-gallery/resources/views/gallery/show.blade.php`, `packages/ahg-condition/resources/views/partials/_condition-link.blade.php`, `packages/ahg-translation/resources/views/_translate-sbs.blade.php`, `packages/ahg-translation/resources/views/_translate-cco-values.blade.php`, `packages/ahg-translation/resources/views/components/icip-sensitivity-badge.blade.php`, `packages/ahg-icip/resources/views/partials/record-notices.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /gallery/{slug}/delete` -> `GalleryController@destroy` (delete)
- forms x2 (one per row, first is form 1): `POST /ric-api/view-mode` -> `RicController@setViewMode` (action)
- form 4: `POST /informationobject/mineral-current/attachments` -> `DigitalObjectController@attachStore` (action)
- form 5: `POST /informationobject/mineral-current/calculate-dates` -> `InformationObjectController@calculateDates` (action)

### Fields

**Translate this record (side-by-side)**

- [ ] Source language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 1 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Target language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 19 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Request second review (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] 215 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] Only show empty target fields (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] 19 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Object / Work**

- [ ] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 8 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Creator**

- [ ] 6 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 5 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Dates (display only)**

- [ ] 3 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 2 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Materials & technique**

- [ ] 8 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 7 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Measurements**

- [ ] 5 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 4 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Style / Period / Context**

- [ ] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 8 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Subject**

- [ ] 7 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 6 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Condition & treatment**

- [ ] 10 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 7 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Inscriptions & marks**

- [ ] 11 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 10 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Edition / State**

- [ ] 6 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 5 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Location / Geography**

- [ ] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 8 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Related works**

- [ ] 4 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 3 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Provenance & rights**

- [ ] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 8 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Cataloguing**

- [ ] 4 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 3 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Translate field data values (CCO / Museum metadata)**

- [ ] Source language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 1 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Target language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 19 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Request second review (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Show fields with no en value (full schema) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Only show empty target fields (untranslated) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`entity_type`, hidden, value=gallery, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`object_id`, hidden, value=912541, x2, one per row/form) : carried through on save with the right value

**Manage attached images / files**

- [ ] Attach more images / files (`attachments[]`, file, required) : C uploaded and shown on the record
- [ ] Role (optional) (`role`, text) : C saved by this form | R shown after save
- [ ] Caption (optional) (`caption`, text) : C saved by this form | R shown after save

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `decision` (input, `media-clearance.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `order` (input, `_attached-objects.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Browse artworks (`/gallery/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Browse artists (`/gallery/artists`) : does what it says; result checked (opens the right page/record)
- [ ] Delete x2 (`POST /gallery/{slug}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Translate (side-by-side) (`data-bs-toggle=modal data-bs-target=#ahgTranslateSbsModal-912541 href=#`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Extract Entities (`data-bs-toggle=modal data-bs-target=#nerModal href=#`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Translate field data values (CCO) (`data-bs-toggle=modal data-bs-target=#ahgTranslateCcoValuesModal-912541 href=#`) : does what it says; result checked (dialog opens with the expected content)
- [ ] (no text: btn-close btn-close-white) x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] AI suggest x315 (`listener:click; script refs .sbs-lbl-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save label x315 (`listener:click; script refs .sbs-lbl-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Open the full UI string editor → (`/admin/translation/strings`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] AI suggest from source x19 (`listener:click; script refs .sbs-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save row x19 (`listener:click; script refs .sbs-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Translation workflow - record drafts queue x2 (`/admin/translation/drafts`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] UI-string review queue (`/admin/translation/strings/pending`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] AI suggest from source x84 (`listener:click; script refs .cco-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save row x84 (`listener:click; script refs .cco-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edit listing & price (`/marketplace/seller/listing-edit?id=4`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Manage images (`/marketplace/seller/listing-images?id=4`) : does what it says; result checked (opens the right page/record)
- [ ] CDWA (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] read more (`href=# listener:click; jquery:click; script refs .more-link`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] read less (`href=# listener:click; jquery:click; script refs .less-link`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add valuation (`/gallery/valuations/create?object_id=912541`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add new (`/gallery/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Extract Entities (`#nerExtractBtn listener:click; script refs #nerExtractBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Review (`/ai/ner/review?object_id=912541`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Attach (`POST /informationobject/{slug}/attachments`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] (no text: ) (`/uploads//uploads/r/912541//master_Gallery_Item_4.png`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add to clipboard (`script refs data-clipboard-type=informationObject [data-title] data-title=Add data-alt-title=Remove; jquery-delegated:cl`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Browse as list (`/informationobject/browse?collection=912541&topLod=0`) : does what it says; result checked (opens the right page/record)
- [ ] Browse digital objects (`/informationobject/browse?collection=912541&topLod=0&view=card&onlyMedia=1`) : does what it says; result checked (opens the right page/record)
- [ ] Add to marketplace (`/marketplace/seller/listing-create?io=912541`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Calculate dates (`POST /informationobject/{slug}/calculate-dates`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Graph Explorer (`/admin/ric/explorer?id=912541`) : does what it says; result checked (opens the right page/record)
- [ ] Timeline (`/admin/ric/explorer?id=912541&view=timeline`) : does what it says; result checked (opens the right page/record)
- [ ] JSON-LD Export (`/admin/ric/export/jsonld?id=912541`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Review Dashboard (`/ai/ner/review?object_id=912541`) : does what it says; result checked (opens the right page/record)
- [ ] Provenance (`/mineral-current/provenance`) : does what it says; result checked (opens the right page/record)
- [ ] Edit (`/gallery/mineral-current/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Condition assessment (`/condition/mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] Edit digital object (`/mineral-current/digitalobject/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Delete digital object (`/mineral-current/digitalobject/delete`) : does what it says; result checked (confirmation screen opens for this record)
- [ ] Edit rights (`/mineral-current/right/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Row links (`/exhibition/8`) : does what it says; result checked (opens the right page/record)
- [ ] Print label (`/label/mineral-current`) : does what it says; result checked (print view opens with the right records)
- [ ] Condition reports (`/condition/mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] Reports (`/informationobject/mineral-current/reports`) : does what it says; result checked (opens the right page/record)
- [ ] XML (`/informationobject/import/xml/mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] CSV (`/informationobject/import/csv/mineral-current`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Generate (`/informationobject/mineral-current/findingaid/generate`) : does what it says; result checked (opens the right page/record)
- [ ] Upload (`/informationobject/mineral-current/findingaid/upload`) : does what it says; result checked (opens the right page/record)
- [ ] Explore this collection (`/explore/format-test-gallery`) : does what it says; result checked (opens the right page/record)
- [ ] View (`/mineral-current/provenance`) : does what it says; result checked (opens the right page/record)
- [ ] Add extended rights (`/mineral-current/ext-rights`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add embargo (`/rights/embargo/mineral-current`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Export rights (JSON-LD) (`/rights/export/mineral-current`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Dublin Core XML (`/informationobject/mineral-current/export/dc`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] EAD 2002 XML (`/informationobject/mineral-current/export/ead`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] EAD3 XML (`/informationobject/mineral-current/export/ead3`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] MODS XML (`/informationobject/mineral-current/export/mods`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] MARC21 (MARCXML) (`/informationobject/mineral-current/export/marcxml`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] MARC21 (binary .mrc) (`/informationobject/mineral-current/export/marc`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] RiC-O JSON-LD (`/informationobject/mineral-current/export/rico`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] CSV (`/informationobject/mineral-current/export/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S26. Gallery Cataloguing Artwork - Generic Object template

Route: `GET gallery/{slug}/edit` (`GalleryController@edit`)
Checked at: `/gallery/mineral-current/edit`

Views: `packages/ahg-gallery/resources/views/gallery/edit.blade.php`, `packages/ahg-core/resources/views/components/cco-template/selector.blade.php`, `packages/ahg-core/resources/views/components/cco-template/errors.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`, `packages/ahg-core/resources/views/components/autocomplete.blade.php`, `packages/ahg-translation/resources/views/components/icip-sensitivity-select.blade.php`

Forms:

- form 0 #ref: <Node>: `PUT /gallery/mineral-current` -> `GalleryController@update` (edit)

### Fields

**Field Legend**

- [ ] (no label) (`template`, hidden, value=generic) : carried through on save with the right value
- [ ] (no label) (`id`, hidden, value=912541) : carried through on save with the right value

**Object/Work CCO Chapter 2**

- [ ] Work type (`work_type`, text, required) [template field `work_type`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Work type qualifier (`work_type_qualifier`, select, options: Dropdown Manager (`work_type_qualifier`); 4 on screen) [template field `work_type_qualifier`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Components/Parts (`components_count`, text) [template field `components_count`: recommended in 1/14 (Book/Manuscript); optional in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Object number (`object_number`, text, required) [template field `object_number`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it

**Titles/Names CCO Chapter 3**

- [ ] Title (`title`, text, required) [collapsed section] [template field `title`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Title type (`title_type`, select, required, options: Dropdown Manager (`title_type`); 8 on screen) [collapsed section] [template field `title_type`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Title language (`title_language`, text) [collapsed section] [template field `title_language`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Alternate titles (`alternate_title`, textarea) [collapsed section] [template field `alternate_titles`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Creation CCO Chapter 4**

- [ ] Creator (Display) (`creator_display`, text, required) [collapsed section] [template field `creator_display`: required in 13/14; hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] (no label) (`creator`, hidden, value="") [template field `creator`: required in 11/14; recommended in 1/14 (Textile); optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : carried through on save with the right value
- [ ] Creator (Authority) (fills hidden `creator`, autocomplete, required) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Creator role (`creator_role`, text, required) [collapsed section] [template field `creator_role`: required in 12/14; optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Attribution qualifier (`attribution_qualifier`, select, options: Dropdown Manager (`attribution_qualifier`); 10 on screen) [collapsed section] [template field `attribution_qualifier`: recommended in 13/14; hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Date (display) (`creation_date_display`, text, required) [collapsed section] [template field `creation_date_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Earliest date (`creation_date_earliest`, date) [collapsed section] [template field `creation_date_earliest`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Latest date (`creation_date_latest`, date) [collapsed section] [template field `creation_date_latest`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Place of creation (`creation_place`, text) [collapsed section] [template field `creation_place`: required in 1/14 (Natural Specimen); recommended in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Culture/People (`culture`, text) [collapsed section] [template field `culture`: required in 1/14 (Textile); recommended in 1/14 (Ceramic); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Styles/Periods CCO Chapter 5**

- [ ] Style (`style`, text) [collapsed section] [template field `style`: recommended in 12/14; hidden in 2/14 (Archival Object, Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Period (`period`, text) [collapsed section] [template field `period`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] School/Group (`school_group`, text) [collapsed section] [template field `school_group`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Measurements CCO Chapter 6**

- [ ] Dimensions (Display) (`dimensions_display`, textarea, required) [collapsed section] [template field `dimensions_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Height (`height_value`, text) [collapsed section] [template field `height_value`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Width (`width_value`, text) [collapsed section] [template field `width_value`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Depth (`depth_value`, text) [collapsed section] [template field `depth_value`: required in 3/14 (Sculpture, Ceramic, Furniture); recommended in 1/14 (Decorative Art); optional in 9/14; hidden in 1/14 (Numismatic)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Weight (`weight_value`, text) [collapsed section] [template field `weight_value`: required in 1/14 (Numismatic); recommended in 1/14 (Sculpture); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Dimension notes (`dimension_notes`, textarea) [collapsed section] [template field `dimension_notes`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Materials/Techniques CCO Chapter 7**

- [ ] Medium (Display) (`materials_display`, textarea, required) [collapsed section] [template field `materials_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Materials (Indexed) (`materials`, text) [collapsed section] [template field `materials`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Techniques (`techniques`, text) [collapsed section] [template field `techniques`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Support (`support`, text, required) [collapsed section] [template field `support`: required in 8/14; recommended in 1/14 (Photograph); hidden in 5/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it

**Subject Matter CCO Chapter 8**

- [ ] Subject (Display) (`subject_display`, textarea) [collapsed section] [template field `subject_display`: required in 1/14 (Archival Object); recommended in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Subjects depicted (`subjects_depicted`, text) [collapsed section] [template field `subjects_depicted`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Iconography (`iconography`, text) [collapsed section] [template field `iconography`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Named subjects (`named_subjects`, text) [collapsed section] [template field `named_subjects`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Inscriptions CCO Chapter 9**

- [ ] Inscriptions (`inscriptions`, textarea) [collapsed section] [template field `inscriptions`: required in 1/14 (Numismatic); optional in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Signature (`signature`, text) [collapsed section] [template field `signature`: recommended in 12/14; optional in 1/14 (Furniture); hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Marks/Labels (`marks`, textarea) [collapsed section] [template field `marks`: recommended in 2/14 (Furniture, Decorative Art); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**State/Edition CCO Chapter 10**

- [ ] Edition number (`edition_number`, text) [collapsed section] [template field `edition_number`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Edition size (`edition_size`, text) [collapsed section] [template field `edition_size`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] State (`state`, text) [collapsed section] [template field `state`: recommended in 1/14 (Print); hidden in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Impression quality (`impression_quality`, select, options: Dropdown Manager (`impression_quality`); 6 on screen) [collapsed section] [template field `impression_quality`: recommended in 1/14 (Print); hidden in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Description CCO Chapter 11**

- [ ] Description (`description`, textarea) [collapsed section] [template field `description`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Physical description (`physical_description`, textarea) [collapsed section] [template field `physical_description`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Condition CCO Chapter 12**

- [ ] Condition summary (`condition_summary`, textarea) [collapsed section] [template field `condition_summary`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Condition notes (`condition_notes`, textarea) [collapsed section] [template field `condition_notes`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Current Location CCO Chapter 13**

- [ ] Repository (`repository`, select, required, options: `$repositories` = $repositories; 2 on screen) [collapsed section] [template field `repository`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Location (`location_within_repository`, text) [collapsed section] [template field `location_within_repository`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Credit line (`credit_line`, text) [collapsed section] [template field `credit_line`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Related Works CCO Chapter 14**

- [ ] Related works (`related_works`, textarea) [collapsed section] [template field `related_works`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Relationship type (`relationship_type`, select, options: Dropdown Manager (`relationship_type`); 9 on screen) [collapsed section] [template field `relationship_type`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Exhibition history (`exhibition_history`, textarea) [collapsed section] [template field `exhibition_history`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Rights CCO Chapter 15**

- [ ] Rights statement (`rights_statement`, textarea) [collapsed section] [template field `rights_statement`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Copyright holder (`copyright_holder`, text) [collapsed section] [template field `copyright_holder`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Reproduction conditions (`reproduction_conditions`, textarea) [collapsed section] [template field `reproduction_conditions`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] ICIP cultural-sensitivity classification (`icip_sensitivity`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] [template field `icip_sensitivity`: not set in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `GalleryController@update`) : carried through on save with the right value

**Additional fields**

- [ ] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 4 on screen) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 3 on screen) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Item Physical Location Storage & Access**

- [ ] Storage container (`item_physical_object_id`, select, options: `$physicalObjects` = $physicalObjects; 6 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Item barcode (`item_barcode`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Box (`item_box_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Folder (`item_folder_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Shelf (`item_shelf`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Row (`item_row`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Position (`item_position`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Item # (`item_item_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Extent value (`item_extent_value`, number) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Extent unit (`item_extent_unit`, select, options: Dropdown Manager (`extent_unit`); 8 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Condition (`item_condition_status`, select, options: Dropdown Manager (`condition_status`); 6 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Access status (`item_access_status`, select, options: Dropdown Manager (`access_status`); 5 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Condition notes (`item_condition_notes`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Location notes (`item_location_notes`, textarea) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Administration area**

- [ ] Display standard (`displayStandard`, select, options: `$displayStandards ?? []`; 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Make this selection the new default for existing children (`displayStandardUpdateDescendants`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `parent` (input, `edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Item links x13 (e.g. "Painting", "Sculpture") (`href=# listener:click/keydown; script refs [data-template] data-template=painting .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts)
- [ ] Generic Object (`href=# listener:click/keydown; script refs [data-template] data-template=generic .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts)
- [ ] CCO Guide (`/`) : does what it says; result checked (opens the right page/record)
- [ ] CDWA (`/research/publications/electronic_publications/cdwa/`) : does what it says; result checked (opens the right page/record)
- [ ] Object/Work CCO Chapter 2 (`data-bs-toggle=collapse data-bs-target=#collapseObjectWork`) : does what it says; result checked (section expands and collapses)
- [ ] Additional fields (`data-bs-toggle=collapse data-bs-target=#custom-fields-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Item Physical Location Storage & Access (`data-bs-toggle=collapse data-bs-target=#collapse-physical-location`) : does what it says; result checked (section expands and collapses)
- [ ] Administration area (`data-bs-toggle=collapse data-bs-target=#admin-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Item controls x54 (e.g. "Help", "Help") (`listener:click; script refs [data-field] data-field=work_type`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Dictate into this field x3 (`listener:click; script refs .voice-field-mic`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Generate identifier (`#btn-generate-identifier listener:click; script refs #btn-generate-identifier`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x13 (e.g. "Titles/Names CCO Chapter 3", "Creation CCO Chapter 4") (`data-bs-toggle=collapse data-bs-target=#collapseTitle`) : does what it says; result checked (section expands and collapses)
- [ ] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save (`PUT /gallery/{slug}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/gallery/mineral-current`) : does what it says; result checked (returns without saving)

## Flags

- [ ] Generate identifier on the gallery CCO form: the first crawl found no script for `#btn-generate-identifier`; on the re-crawl after seeding (8 Dec 2026) it is bound by a script at `gallery/edit.blade.php:1888`, an uncommitted change from another session on dev. Confirm it once that change is released.
- [ ] Artist page does not show the artist's works: `GalleryService::getArtist` finds artworks by matching `museum_metadata.creator_identity` against the display name, not through the linked authority record. QA seed artist 3 (authority `naledi-moremi`) is the creator (Creation event) of `fragments-of-a-silent-city` and `erosion-of-light`, yet `/gallery/artists/3` lists no artworks. The "Represented by" line also shows the raw value `1`.

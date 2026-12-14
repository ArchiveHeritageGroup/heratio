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

- [x] `GET` gallery/valuations/search-artworks - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: alleryValuationLoanTest::test_artwork_picker_finds_gallery_artworks - live check 2026-12-14 (dev check user, saves intercepted), :8090, the valuation form lists Mineral Current

## S1. Gallery Reports Dashboard

Route: `GET gallery-reports` (`GalleryController@reportsIndex`)
Checked at: `/gallery-reports`

Views: `packages/ahg-gallery/resources/views/galleryReports/index.blade.php`

### Buttons and links

- [x] Exhibitions (`/gallery-reports/exhibitions`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Loans (`/gallery-reports/loans`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Valuations (`/gallery-reports/valuations`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Facility Reports (`/gallery-reports/facility-reports`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Spaces (`/gallery-reports/spaces`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] View Report (`/gallery-reports/exhibitions`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Open loans (`/loan?sector=gallery`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] View Report (`/gallery-reports/loans`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] View Report (`/gallery-reports/valuations`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S2. Exhibitions Report

Route: `GET gallery-reports/exhibitions` (`GalleryController@reportsExhibitions`)
Checked at: `/gallery-reports/exhibitions`

Views: `packages/ahg-gallery/resources/views/galleryReports/exhibitions.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `GET /gallery-reports/exhibitions` -> `GalleryController@reportsExhibitions` (filter)

### Fields

**Filter Options**

- [x] Status (`status`, select, options: Dropdown Manager (`exhibition_status`); 10 on screen) : applies | clears | combined - test: GalleryScreensTickTest::test_exhibitions_report_status_filter; GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

### Buttons and links

- [x] Apply Filters (`GET /gallery-reports/exhibitions`) : does what it says; result checked (list or results update to match the inputs) - test: GalleryScreensTickTest::test_exhibitions_report_status_filter; GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Clear (`/gallery-reports/exhibitions`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_exhibitions_report_status_filter; GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Row links x7 (`exhibition/{id}`, e.g. `/exhibition/1`) : each opens the right record; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S3. Facility Reports

Route: `GET gallery-reports/facility-reports` (`GalleryController@reportsFacilityReports`)
Checked at: `/gallery-reports/facility-reports`

Views: `packages/ahg-gallery/resources/views/galleryReports/facility-reports.blade.php`

### Buttons and links

- [x] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S4. Loans Report

Route: `GET gallery-reports/loans` (`GalleryController@reportsLoans`)
Checked at: `/gallery-reports/loans`

Views: `packages/ahg-gallery/resources/views/galleryReports/loans.blade.php`

### Buttons and links

- [x] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Open gallery loans (`/loan?sector=gallery`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Row links x2 (`loan/{id}`, e.g. `/loan/8`) : each opens the right record; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S5. Spaces Report

Route: `GET gallery-reports/spaces` (`GalleryController@reportsSpaces`)
Checked at: `/gallery-reports/spaces`

Views: `packages/ahg-gallery/resources/views/galleryReports/spaces.blade.php`

### Buttons and links

- [x] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S6. Valuations Report

Route: `GET gallery-reports/valuations` (`GalleryController@reportsValuations`)
Checked at: `/gallery-reports/valuations`

Views: `packages/ahg-gallery/resources/views/galleryReports/valuations.blade.php`

### Buttons and links

- [x] Back to Dashboard (`/gallery-reports`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Row links x5 (`gallery/{slug}`, e.g. `/gallery/beyond-the-horizon`) : each opens the right record; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S7. Gallery Cataloguing Artwork - Generic Object template

Route: `GET gallery/add` (`GalleryController@create`)
Checked at: `/gallery/add`

Views: `packages/ahg-gallery/resources/views/gallery/edit.blade.php`, `packages/ahg-core/resources/views/components/cco-template/selector.blade.php`, `packages/ahg-core/resources/views/components/cco-template/errors.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`, `packages/ahg-core/resources/views/components/autocomplete.blade.php`, `packages/ahg-translation/resources/views/components/icip-sensitivity-select.blade.php`

Forms:

- form 0 #editForm: `POST /gallery/store` -> `GalleryController@store` (create)

### Fields

**Field Legend**

- [x] (no label) (`template`, hidden, value=generic) : carried through on save with the right value - test: GalleryArtworkFormFieldsTest::test_creator_authority_and_template_are_saved_reloaded_and_kept

**Object/Work CCO Chapter 2**

- [x] Work type (`work_type`, text, required) [template field `work_type`: required in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Work type qualifier (`work_type_qualifier`, select, options: Dropdown Manager (`work_type_qualifier`); 4 on screen) [template field `work_type_qualifier`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Components/Parts (`components_count`, text) [template field `components_count`: recommended in 1/14 (Book/Manuscript); optional in 13/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Object number (`object_number`, text, required) [template field `object_number`: required in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Titles/Names CCO Chapter 3**

- [x] Title (`title`, text, required) [collapsed section] [template field `title`: required in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Title type (`title_type`, select, required, options: Dropdown Manager (`title_type`); 8 on screen) [collapsed section] [template field `title_type`: required in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Title language (`title_language`, text) [collapsed section] [template field `title_language`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Alternate titles (`alternate_title`, textarea) [collapsed section] [template field `alternate_titles`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Creation CCO Chapter 4**

- [x] Creator (Display) (`creator_display`, text, required) [collapsed section] [template field `creator_display`: required in 13/14; hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] (no label) (`creator`, hidden, value="") [template field `creator`: required in 11/14; recommended in 1/14 (Textile); optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : carried through on save with the right value - test: GalleryArtworkFormFieldsTest::test_creator_authority_and_template_are_saved_reloaded_and_kept
- [x] Creator (Authority) (fills hidden `creator`, autocomplete, required) [collapsed section] : C saved on create | R shown on record page - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children - live check 2026-12-14 (dev check user, saves intercepted), :8090, typing lists authority records and picking one fills the field
- [x] Creator role (`creator_role`, text, required) [collapsed section] [template field `creator_role`: required in 12/14; optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Attribution qualifier (`attribution_qualifier`, select, options: Dropdown Manager (`attribution_qualifier`); 10 on screen) [collapsed section] [template field `attribution_qualifier`: recommended in 13/14; hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Date (display) (`creation_date_display`, text, required) [collapsed section] [template field `creation_date_display`: required in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Earliest date (`creation_date_earliest`, date) [collapsed section] [template field `creation_date_earliest`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Latest date (`creation_date_latest`, date) [collapsed section] [template field `creation_date_latest`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Place of creation (`creation_place`, text) [collapsed section] [template field `creation_place`: required in 1/14 (Natural Specimen); recommended in 13/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Culture/People (`culture`, text) [collapsed section] [template field `culture`: required in 1/14 (Textile); recommended in 1/14 (Ceramic); optional in 12/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Styles/Periods CCO Chapter 5**

- [x] Style (`style`, text) [collapsed section] [template field `style`: recommended in 12/14; hidden in 2/14 (Archival Object, Natural Specimen)] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Period (`period`, text) [collapsed section] [template field `period`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] School/Group (`school_group`, text) [collapsed section] [template field `school_group`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Measurements CCO Chapter 6**

- [x] Dimensions (Display) (`dimensions_display`, textarea, required) [collapsed section] [template field `dimensions_display`: required in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Height (`height_value`, text) [collapsed section] [template field `height_value`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Width (`width_value`, text) [collapsed section] [template field `width_value`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Depth (`depth_value`, text) [collapsed section] [template field `depth_value`: required in 3/14 (Sculpture, Ceramic, Furniture); recommended in 1/14 (Decorative Art); optional in 9/14; hidden in 1/14 (Numismatic)] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Weight (`weight_value`, text) [collapsed section] [template field `weight_value`: required in 1/14 (Numismatic); recommended in 1/14 (Sculpture); optional in 12/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Dimension notes (`dimension_notes`, textarea) [collapsed section] [template field `dimension_notes`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Materials/Techniques CCO Chapter 7**

- [x] Medium (Display) (`materials_display`, textarea, required) [collapsed section] [template field `materials_display`: required in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Materials (Indexed) (`materials`, text) [collapsed section] [template field `materials`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Techniques (`techniques`, text) [collapsed section] [template field `techniques`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Support (`support`, text, required) [collapsed section] [template field `support`: required in 8/14; recommended in 1/14 (Photograph); hidden in 5/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Subject Matter CCO Chapter 8**

- [x] Subject (Display) (`subject_display`, textarea) [collapsed section] [template field `subject_display`: required in 1/14 (Archival Object); recommended in 13/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Subjects depicted (`subjects_depicted`, text) [collapsed section] [template field `subjects_depicted`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Iconography (`iconography`, text) [collapsed section] [template field `iconography`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Named subjects (`named_subjects`, text) [collapsed section] [template field `named_subjects`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Inscriptions CCO Chapter 9**

- [x] Inscriptions (`inscriptions`, textarea) [collapsed section] [template field `inscriptions`: required in 1/14 (Numismatic); optional in 13/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Signature (`signature`, text) [collapsed section] [template field `signature`: recommended in 12/14; optional in 1/14 (Furniture); hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Marks/Labels (`marks`, textarea) [collapsed section] [template field `marks`: recommended in 2/14 (Furniture, Decorative Art); optional in 12/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**State/Edition CCO Chapter 10**

- [x] Edition number (`edition_number`, text) [collapsed section] [template field `edition_number`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Edition size (`edition_size`, text) [collapsed section] [template field `edition_size`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] State (`state`, text) [collapsed section] [template field `state`: recommended in 1/14 (Print); hidden in 13/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Impression quality (`impression_quality`, select, options: Dropdown Manager (`impression_quality`); 6 on screen) [collapsed section] [template field `impression_quality`: recommended in 1/14 (Print); hidden in 13/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Description CCO Chapter 11**

- [x] Description (`description`, textarea) [collapsed section] [template field `description`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Physical description (`physical_description`, textarea) [collapsed section] [template field `physical_description`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Condition CCO Chapter 12**

- [x] Condition summary (`condition_summary`, textarea) [collapsed section] [template field `condition_summary`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Condition notes (`condition_notes`, textarea) [collapsed section] [template field `condition_notes`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Current Location CCO Chapter 13**

- [x] Repository (`repository`, select, required, options: `$repositories` = $repositories; 2 on screen) [collapsed section] [template field `repository`: required in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Location (`location_within_repository`, text) [collapsed section] [template field `location_within_repository`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Credit line (`credit_line`, text) [collapsed section] [template field `credit_line`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Related Works CCO Chapter 14**

- [x] Related works (`related_works`, textarea) [collapsed section] [template field `related_works`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Relationship type (`relationship_type`, select, options: Dropdown Manager (`relationship_type`); 9 on screen) [collapsed section] [template field `relationship_type`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Exhibition history (`exhibition_history`, textarea) [collapsed section] [template field `exhibition_history`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Rights CCO Chapter 15**

- [x] Rights statement (`rights_statement`, textarea) [collapsed section] [template field `rights_statement`: recommended in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Copyright holder (`copyright_holder`, text) [collapsed section] [template field `copyright_holder`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Reproduction conditions (`reproduction_conditions`, textarea) [collapsed section] [template field `reproduction_conditions`: optional in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] ICIP cultural-sensitivity classification (`icip_sensitivity`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] [template field `icip_sensitivity`: not set in 14/14] : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `GalleryController@store`) : carried through on save with the right value - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page

**Additional fields**

- [x] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page
- [x] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page
- [x] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page
- [x] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page
- [x] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page
- [x] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 4 on screen) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page
- [x] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 3 on screen) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page
- [x] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page

**Item Physical Location Storage & Access**

- [x] Storage container (`item_physical_object_id`, select, options: `$physicalObjects` = $physicalObjects; 6 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Item barcode (`item_barcode`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Box (`item_box_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Folder (`item_folder_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Shelf (`item_shelf`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Row (`item_row`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Position (`item_position`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Item # (`item_item_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Extent value (`item_extent_value`, number) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Extent unit (`item_extent_unit`, select, options: Dropdown Manager (`extent_unit`); 8 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Condition (`item_condition_status`, select, options: Dropdown Manager (`condition_status`); 6 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Access status (`item_access_status`, select, options: Dropdown Manager (`access_status`); 5 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Condition notes (`item_condition_notes`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Location notes (`item_location_notes`, textarea) (CHECK: saved only through a generic request->all()/except() in `GalleryController@store`) : C saved on create | R shown on record page - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Administration area**

- [x] Display standard (`displayStandard`, select, options: `$displayStandards ?? []`; 10 on screen) : C saved on create | R shown on record page - test: GalleryDisplayStandardTest::test_store_saves_the_chosen_standard_and_defaults_to_gallery; GalleryDisplayStandardTest::test_update_saves_the_chosen_standard
- [x] Make this selection the new default for existing children (`displayStandardUpdateDescendants`, checkbox) : C saved on create | R shown on record page - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children (an action on save, not a stored value: ticked copies to the children, unticked leaves them)

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `parent` (input, `edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children (fixed: "Add new" on a record now puts the new artwork under it; before, the parent was ignored)
- [x] `id` (input, `edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children

### Buttons and links

- [x] Item links x13 (e.g. "Painting", "Sculpture") (`href=# listener:click/keydown; script refs [data-template] data-template=painting .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts) - live check 2026-12-14 (dev check user), :8090, record mineral-current (edit form: all 14 templates change the fields shown)
- [x] Generic Object (`href=# listener:click/keydown; script refs [data-template] data-template=generic .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts) - live check 2026-12-14 (dev check user), :8090, record mineral-current (edit form: all 14 templates change the fields shown)
- [x] CCO Guide (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens cco.vrafoundation.org in a new tab, which answers 200
- [x] CDWA (`/research/publications/electronic_publications/cdwa/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the Getty CDWA page in a new tab, which answers 200
- [x] Object/Work CCO Chapter 2 (`data-bs-toggle=collapse data-bs-target=#collapseObjectWork`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Additional fields (`data-bs-toggle=collapse data-bs-target=#custom-fields-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Item Physical Location Storage & Access (`data-bs-toggle=collapse data-bs-target=#collapse-physical-location`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Administration area (`data-bs-toggle=collapse data-bs-target=#admin-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Item controls x54 (e.g. "Help", "Help") (`listener:click; script refs [data-field] data-field=work_type`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record mineral-current (54 of 54 help texts open and close)
- [x] Dictate into this field x3 (`listener:click; script refs .voice-field-mic`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, each of the 3 starts listening and the spoken text lands in its own field (simulated speech)
- [x] Generate identifier (`#btn-generate-identifier listener:click; script refs #btn-generate-identifier`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record mineral-current (a new identifier is filled in)
- [x] Item controls x13 (e.g. "Titles/Names CCO Chapter 3", "Creation CCO Chapter 4") (`data-bs-toggle=collapse data-bs-target=#collapseTitle`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record mineral-current; test: CustomFieldAdminScreensTest::test_settings_take_effect_on_the_gallery_form_and_page
- [x] Save (`POST /gallery/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Cancel (`/gallery/browse`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns without posting

## S8. Showing 8 results

Route: `GET gallery/artists` (`GalleryController@artists`)
Checked at: `/gallery/artists`

Views: `packages/ahg-gallery/resources/views/gallery/artists.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/sort-pickers.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- form 0 #inline-search: `GET /gallery/artists` -> `GalleryController@artists` (filter)

### Fields

**(no section heading)**

- [x] Search artists (`subquery`, search) : applies | clears | combined - test: GalleryScreensTickTest::test_artist_list_search_and_sorts

### Buttons and links

- [x] Search (`GET /gallery/artists`) : does what it says; result checked (list or results update to match the inputs) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts
- [x] Sort by: Name (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the menu opens and every item opens 200
- [x] Name (`/gallery/artists?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts
- [x] Date modified (`/gallery/artists?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts
- [x] Nationality (`/gallery/artists?sort=nationality`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts
- [x] Add new (`/gallery/artists/create`) : does what it says; result checked (empty create form opens (with any preset context)) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts
- [x] AI-generated (`/gallery/browse?subquery=AI-generated`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts
- [x] Demo Painter (example.test) (`/gallery/browse?subquery=Demo%20Painter%20%28example.test%29`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts
- [x] Row links x5 (`gallery/artists/{id}`, e.g. `/gallery/artists/3`) : each opens the right record; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts
- [x] Row links (`/actor/pieterse-fonds`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_list_search_and_sorts

## S9. Add gallery artist

Route: `GET gallery/artists/create` (`GalleryController@createArtist`)
Checked at: `/gallery/artists/create`

Views: `packages/ahg-gallery/resources/views/gallery/artist-create.blade.php`

Forms:

- form 0: `POST /gallery/artists/store` -> `GalleryController@storeArtist` (create)

### Fields

**Identity**

- [x] Display name (`display_name`, text, required) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Sort name (`sort_name`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Linked authority record (ID) (`actor_id`, number) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

**Biographical information**

- [x] Birth date (`birth_date`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Birth place (`birth_place`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Death date (`death_date`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Death place (`death_place`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Nationality (`nationality`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Active period (`active_period`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

**Artistic practice**

- [x] Artist type (`artist_type`, select, options: `$artistTypes` = $choices['artistTypes']; 13 on screen) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Medium / Specialty (`medium_specialty`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Movement / Style (`movement_style`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Represented by (`represented`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

**Biography / Statement / CV**

- [x] Biography (`biography`, textarea) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Artist statement (`artist_statement`, textarea) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Curriculum Vitae (`cv`, textarea) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

**Contact information**

- [x] Email (`email`, email) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Phone (`phone`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Website (`website`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Studio address (`studio_address`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

**Social media**

- [x] Instagram (`instagram`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Twitter / X (`twitter`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Facebook (`facebook`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

**Notes / Status**

- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Active (`is_active`, hidden, value=0) : carried through on save with the right value - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Active (`is_active`, checkbox) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

### Buttons and links

- [x] Cancel (`/gallery/artists`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Create (`POST /gallery/artists/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

## S10. Naledi Moremi

Route: `GET gallery/artists/{id}` (`GalleryController@showArtist`)
Checked at: `/gallery/artists/3`

Views: `packages/ahg-gallery/resources/views/gallery/artist-show.blade.php`

### Buttons and links

- [x] naledi-moremi@example.test (`naledi-moremi@example.test`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] https://naledi-moremi.example.test (`/`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them
- [x] @naledimoremi (`/naledimoremi`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens instagram.com for that artist in a new tab
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - test: GalleryScreensTickTest::test_artist_create_saves_every_field_and_the_page_shows_them

## S11. Showing 55 results

Route: `GET gallery/browse` (`GalleryController@browse`)
Checked at: `/gallery/browse`

Views: `packages/ahg-gallery/resources/views/gallery/browse.blade.php`, `packages/ahg-display/resources/views/partials/_active-type-bar.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/sort-pickers.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- form 0 #inline-search: `GET /gallery/browse` -> `GalleryController@browse` (filter)

### Fields

**(no section heading)**

- [x] Search gallery artworks (`subquery`, search) : applies | clears | combined - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts

### Buttons and links

- [x] Gallery (`/glam/browse`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Clear all (`/glam/browse`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Search (`GET /gallery/browse`) : does what it says; result checked (list or results update to match the inputs) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Repository (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the menu opens and every item opens 200
- [x] All repositories (`/gallery/browse`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Title (`/gallery/browse?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] (no text: dropdown-item ) (`/gallery/browse?repository=6`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Date modified (`/gallery/browse?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Identifier (`/gallery/browse?sort=identifier`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Artist (`/gallery/browse?sort=artist`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Sort by: Title (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the menu opens and every item opens 200
- [x] Add new (`/gallery/add`) : does what it says; result checked (empty create form opens (with any preset context)) - test: GalleryScreensTickTest::test_artwork_browse_search_repository_and_sorts
- [x] Pagination / breadcrumb links x6 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, page links lead to the next pages; filters are kept in the address

## S12. Gallery Management

Route: `GET gallery/dashboard` (`GalleryController@dashboard`)
Checked at: `/gallery/dashboard`

Views: `packages/ahg-gallery/resources/views/gallery/dashboard.blade.php`

### Buttons and links

- [x] View valuations (`/gallery/valuations`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Add new gallery item (`/gallery/add`) : does what it says; result checked (empty create form opens (with any preset context)) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Browse all items (`/gallery/browse`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Advanced search (`/glam/search?displayStandard=gallery`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Gallery Reports (`/gallery-reports`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Artists (`/gallery/artists`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Loans (loan module, gallery) (`/gallery/loans`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Valuations (`/gallery/valuations`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Venues (`/gallery/venues`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Row links x10 (`gallery/{slug}`, e.g. `/gallery/charles-pickrell-e69xn-0p-3e-unsplash`) : each opens the right record; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Row links x10 (`gallery/{slug}/edit`, e.g. `/gallery/charles-pickrell-e69xn-0p-3e-unsplash/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S13. Facility Report

Route: `GET gallery/facility-report/{id}` (`GalleryController@facilityReport`)
Checked at: `/gallery/facility-report/1`

Views: `packages/ahg-gallery/resources/views/gallery/facility-report.blade.php`

## S14. Gallery

Route: `GET gallery/index` (`GalleryController@galleryIndex`)
Checked at: `/gallery/index`

Views: `packages/ahg-gallery/resources/views/gallery/index.blade.php`

### Buttons and links

- [x] Browse Artworks (`/gallery/browse`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Artists (`/gallery/artists`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Dashboard (`/gallery/dashboard`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S15. Loan Management

Route: `GET gallery/loans` (`GalleryController@loans`)
Checked at: `/gallery/loans`

Forms:

- form 0: `GET /loan` -> `LoanController@index` (filter)

### Fields

**All Types Loans Out Loans In All Statuses Pending Approved Active Returned Overd**

- [x] (no label) (`sector`, hidden, value=gallery) : carried through on save with the right value - test: LoanTickListTest::test_list_object_and_sector_filters_and_their_hidden_fields
- [x] Search loans... (placeholder only, no label) (`search`, text) : applies | clears | combined - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine
- [x] (no label) (`type`, select, options: not traced: built in a shared partial, component or script; 3 on screen) : applies | clears | combined - test: LoanTickListTest::test_list_filters_apply_clear_and_combine
- [x] (no label) (`status`, select, options: not traced: built in a shared partial, component or script; 5 on screen) : applies | clears | combined - test: LoanTickListTest::test_list_filters_apply_clear_and_combine
- [x] Overdue (`overdue`, checkbox) : applies | clears | combined - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine

### Buttons and links

- [x] Filter (`GET /loan`) : does what it says; result checked (list or results update to match the inputs) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine
- [x] Clear (`/loan?sector=gallery`) : does what it says; result checked (opens the right page/record) - test: LoanTickListTest::test_list_object_and_sector_filters_and_their_hidden_fields
- [x] New Loan Out x2 (`/loan/create?type=out&sector=gallery`) : does what it says; result checked (empty create form opens (with any preset context)) - test: GalleryValuationLoanTest::test_gallery_loan_addresses_lead_to_the_loan_module; LoanTickListTest::test_list_buttons_rows_and_pagination
- [x] New Loan In x2 (`/loan/create?type=in&sector=gallery`) : does what it says; result checked (empty create form opens (with any preset context)) - test: GalleryValuationLoanTest::test_gallery_loan_addresses_lead_to_the_loan_module; LoanTickListTest::test_list_buttons_rows_and_pagination
- [x] View Exhibitions (`/exhibition`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination
- [x] Row links x2 (`loan/{id}`, e.g. `/loan/8`) : each opens the right record; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination
- [x] Row links x2 (`loan/{id}/edit`, e.g. `/loan/8/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination

## S16. Create Loan

Route: `GET gallery/loans/create` (`GalleryController@createLoan`)
Checked at: `/gallery/loans/create`

Forms:

- form 0 #loanForm: `POST /loan/create` -> `LoanController@store` (create)

### Fields

**(no section heading)**

- [x] (no label) (`object_id`, hidden, value="") : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_from_a_record_links_it_and_returns_to_the_record

**General Information**

- [x] Loan Type (`loan_type`, select, required, options: not traced: built in a shared partial, component or script; 2 on screen) : C saved on create | R shown on record page - test: LoanTickListTest::test_create_saves_every_field_and_the_record_shows_it
- [x] Sector (`sector`, select, required, options: not traced: built in a shared partial, component or script; 5 on screen) : C saved on create | R shown on record page - test: LoanTickListTest::test_create_saves_every_field_and_the_record_shows_it
- [x] Purpose (`purpose`, select, options: not traced: built in a shared partial, component or script; 13 on screen) : C saved on create | R shown on record page - test: LoanTickListTest::test_create_saves_every_field_and_the_record_shows_it
- [x] Title (`title`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Description (`description`, textarea) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

**Partner Information**

- [x] Partner Institution (`partner_institution`, text, required) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Contact Name (`partner_contact_name`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Contact Email (`partner_contact_email`, email) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Contact Phone (`partner_contact_phone`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Address (`partner_address`, textarea) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

**Dates**

- [x] Request Date (`request_date`, date) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Start Date (`start_date`, date) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] End Date (`end_date`, date) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

**Insurance & Fees**

- [x] Insurance Type (`insurance_type`, select, options: not traced: built in a shared partial, component or script; 5 on screen) : C saved on create | R shown on record page - test: LoanTickListTest::test_create_saves_every_field_and_the_record_shows_it
- [x] Insurance Value (`insurance_currency`, select, options: not traced: built in a shared partial, component or script; 4 on screen) : C saved on create | R shown on record page - test: LoanTickListTest::test_create_saves_every_field_and_the_record_shows_it
- [x] Insurance Value (`insurance_value`, number) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Insurance Provider (`insurance_provider`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Policy Number (`insurance_policy_number`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Loan Fee (`loan_fee_currency`, select, options: not traced: built in a shared partial, component or script; 4 on screen) : C saved on create | R shown on record page - test: LoanTickListTest::test_create_saves_every_field_and_the_record_shows_it
- [x] Loan Fee (`loan_fee`, number) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Repository ID (`repository_id`, number) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change

### Buttons and links

- [x] General Information (`data-bs-toggle=collapse data-bs-target=#general-collapse`) : does what it says; result checked (section expands and collapses) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/create, section closes and reopens
- [x] Partner Information (`data-bs-toggle=collapse data-bs-target=#partner-collapse`) : does what it says; result checked (section expands and collapses) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/create, section closes and reopens
- [x] Dates (`data-bs-toggle=collapse data-bs-target=#dates-collapse`) : does what it says; result checked (section expands and collapses) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/create, section closes and reopens
- [x] Insurance & Fees (`data-bs-toggle=collapse data-bs-target=#insurance-collapse`) : does what it says; result checked (section expands and collapses) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/create, section closes and reopens
- [x] Cancel (`/loan`) : does what it says; result checked (returns without saving) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel
- [x] Create Loan (`POST /loan/create`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_shows_the_success_message_once; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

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

- [x] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] (no label) (`entity_type`, hidden, value=loan, x2, one per row/form) : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] (no label) (`object_id`, hidden, value=8, x2, one per row/form) : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch

**Loan Objects (2)**

- [x] Search objects by title or identifier... (placeholder only, no label) (fills hidden `object_id`, autocomplete) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, picker lists the work and fills object_id
- [x] (no label) (`object_id`, hidden, required, value="") : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8
- [x] Insurance value (placeholder only, no label) (`insurance_value`, number) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove
- [x] Special requirements (placeholder only, no label) (`special_requirements`, text) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove

**Documents (0)**

- [x] (no label) (`document`, file, required) : C uploaded and shown on the record - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_document_upload_and_download
- [x] (no label) (`document_type`, select, required, options: not traced: built in a shared partial, component or script; 13 on screen) : C saved by this form | R shown after save - test: LoanTickListTest::test_record_document_upload_and_download

**Status History**

- [x] (no label) (`new_status`, hidden, value="") : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu

**Change Loan Status**

- [x] Comment (optional) (`comment`, textarea) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu

**Extend Loan**

- [x] New End Date (`new_end_date`, date, required) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return
- [x] Reason (`reason`, textarea, required) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return

**Record Loan Return**

- [x] Return Date (`return_date`, date, required) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return
- [x] Notes (`notes`, textarea) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

### Buttons and links

- [x] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] Change Status (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, menu lists Return Requested and Cancelled
- [x] Return Requested (`onclick=document.getElementById('transition-new-status').value='return_request data-bs-toggle=modal data-bs-target=#transitionModal onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, dialog opens with return_requested set
- [x] Cancelled (`onclick=document.getElementById('transition-new-status').value='cancelled'; data-bs-toggle=modal data-bs-target=#transitionModal onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu
- [x] Extend (`data-bs-toggle=modal data-bs-target=#extendModal`) : does what it says; result checked (dialog opens with the expected content) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, dialog opens and Cancel closes it
- [x] Record Return (`data-bs-toggle=modal data-bs-target=#returnModal`) : does what it says; result checked (dialog opens with the expected content) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, dialog opens and Cancel closes it
- [x] Delete (`POST /loan/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] registrar@example.test (`registrar@example.test`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] Add Object (`POST /loan/{id}/add-object`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove
- [x] Remove x2 (`POST /loan/{id}/remove-object/{objectId}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove
- [x] Upload (`POST /loan/{id}/upload-document`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_document_upload_and_download
- [x] (no text: btn-close) x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, close button shuts the dialog, nothing saved
- [x] Cancel x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, Cancel closes extend and return dialogs
- [x] Confirm Transition (`POST /loan/{id}/transition`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu
- [x] Extend Loan (`POST /loan/{id}/extend`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return
- [x] Record Return (`POST /loan/{id}/return`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return
- [x] Edit (`/loan/8/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] Row links x2 (`{fallbackPlaceholder}`, e.g. `/913553`) : each opens the right record; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8 object links go to the record slug (were /913553, a 404)
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination

## S18. Valuations

Route: `GET gallery/valuations` (`GalleryController@valuations`)
Checked at: `/gallery/valuations`

Views: `packages/ahg-gallery/resources/views/gallery/valuations.blade.php`

Forms:

- forms x5 (one per row, first is form 0): `POST /gallery/valuations/{id}/delete` -> `GalleryController@destroyValuation` (delete)

### Buttons and links

- [x] Create Valuation (`/gallery/valuations/create`) : does what it says; result checked (empty create form opens (with any preset context)) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Delete x5 (`POST /gallery/valuations/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: GalleryValuationLoanTest::test_valuation_create_edit_delete_round_trip_tied_to_an_artwork
- [x] Row links x5 (`gallery/{slug}`, e.g. `/gallery/beyond-the-horizon`) : each opens the right record; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Row links x5 (`gallery/valuations/{id}/edit`, e.g. `/gallery/valuations/3/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears

## S19. Create Valuation

Route: `GET gallery/valuations/create` (`GalleryController@createValuation`)
Checked at: `/gallery/valuations/create`

Forms:

- form 0: `POST /gallery/valuations/store` -> `GalleryController@storeValuation` (create)

### Fields

**(no section heading)**

- [x] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears

**Artwork**

- [x] (no label) (`object_id`, hidden, value="") : carried through on save with the right value - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Find the artwork by title or identifier (fills hidden `object_id`, autocomplete) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_artwork_picker_finds_gallery_artworks; GalleryValuationLoanTest::test_valuation_create_edit_delete_round_trip_tied_to_an_artwork

**Valuation Details**

- [x] Valuation Type (`valuation_type`, select, required, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Value (`value_amount`, number, required) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Currency (`currency`, select, required, options: not traced: built in a shared partial, component or script; 4 on screen) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Valuation Date (`valuation_date`, date, required) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Valid Until (`valid_until`, date) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Appraiser (`appraiser_name`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Appraiser organisation (`appraiser_organization`, text) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] This is the current valuation of the artwork (`is_current`, checkbox) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_valuation_create_edit_delete_round_trip_tied_to_an_artwork; GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears

### Buttons and links

- [x] Change (`#artwork-change listener:click; script refs #artwork-change`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, clears the chosen artwork and shows the search box again
- [x] Cancel (`/gallery/valuations`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Save (`POST /gallery/valuations/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears

## S20. Valuations

Route: `GET gallery/valuations/{id}` (`GalleryController@showValuation`)
Checked at: `/gallery/valuations/3`

Views: `packages/ahg-gallery/resources/views/gallery/valuations.blade.php`

Forms:

- form 0: `POST /gallery/valuations/3/delete` -> `GalleryController@destroyValuation` (delete)

### Buttons and links

- [x] Create Valuation (`/gallery/valuations/create`) : does what it says; result checked (empty create form opens (with any preset context)) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Delete (`POST /gallery/valuations/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: GalleryValuationLoanTest::test_valuation_create_edit_delete_round_trip_tied_to_an_artwork
- [x] Row links (`/gallery/mineral-current`) : does what it says; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Row links (`/gallery/valuations/3/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears

## S21. Edit Valuation

Route: `GET gallery/valuations/{id}/edit` (`GalleryController@editValuation`)
Checked at: `/gallery/valuations/3/edit`

Forms:

- form 0: `POST /gallery/valuations/3/update` -> `GalleryController@updateValuation` (edit)

### Fields

**(no section heading)**

- [x] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears

**Artwork**

- [x] (no label) (`object_id`, hidden, value=912541) : carried through on save with the right value - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Find the artwork by title or identifier (fills hidden `object_id`, autocomplete) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryValuationLoanTest::test_artwork_picker_finds_gallery_artworks; GalleryValuationLoanTest::test_valuation_create_edit_delete_round_trip_tied_to_an_artwork

**Valuation Details**

- [x] Valuation Type (`valuation_type`, select, required, options: not traced: built in a shared partial, component or script; 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Value (`value_amount`, number, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Currency (`currency`, select, required, options: not traced: built in a shared partial, component or script; 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Valuation Date (`valuation_date`, date, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Valid Until (`valid_until`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Appraiser (`appraiser_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Appraiser organisation (`appraiser_organization`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] This is the current valuation of the artwork (`is_current`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: GalleryValuationLoanTest::test_valuation_create_edit_delete_round_trip_tied_to_an_artwork; GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears

### Buttons and links

- [x] Change (`#artwork-change listener:click; script refs #artwork-change`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, clears the chosen artwork and shows the search box again
- [x] Cancel (`/gallery/valuations?object_id=912541`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears
- [x] Save (`POST /gallery/valuations/{id}/update`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryScreensTickTest::test_valuation_edit_reloads_each_value_changes_alone_and_clears

## S22. Venues

Route: `GET gallery/venues` (`GalleryController@venues`)
Checked at: `/gallery/venues`

Views: `packages/ahg-gallery/resources/views/gallery/venues.blade.php`

### Buttons and links

- [x] Create Venue (`/gallery/venues/create`) : does what it says; result checked (empty create form opens (with any preset context)) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Row links x3 (`gallery/venues/{id}`, e.g. `/gallery/venues/3`) : each opens the right record; result checked (opens the right page/record) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

## S23. Create Venue

Route: `GET gallery/venues/create` (`GalleryController@createVenue`)
Checked at: `/gallery/venues/create`

Views: `packages/ahg-gallery/resources/views/gallery/create-venue.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /gallery/venues/store` -> `GalleryController@storeVenue` (create)

### Fields

**(no section heading)**

- [x] (no label) (`climate_controlled`, hidden, value=0) : carried through on save with the right value - test: GalleryRecordTickTest::test_venue_boxes_left_unticked_are_saved_as_no
- [x] (no label) (`is_active`, hidden, value=0) : carried through on save with the right value - test: GalleryRecordTickTest::test_venue_boxes_left_unticked_are_saved_as_no

**Venue Details**

- [x] Name (`name`, text, required) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Type (`venue_type`, select, options: Dropdown Manager (`gallery_venue_type`); 6 on screen) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Description (`description`, textarea) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Address (`address`, textarea) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Total area (square metres) (`total_area_sqm`, number) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Maximum visitors at one time (`max_capacity`, number) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Security level (`security_level`, select, options: Dropdown Manager (`gallery_venue_security_level`); 5 on screen) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Contact person (`contact_name`, text) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Contact email (`contact_email`, email) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Contact phone (`contact_phone`, text) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Climate controlled (`climate_controlled`, checkbox) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip
- [x] Active (in use) (`is_active`, checkbox) : C saved on create | R shown on record page - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip

### Buttons and links

- [x] Cancel (`/gallery/venues`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open
- [x] Save (`POST /gallery/venues/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryValuationLoanTest::test_venue_create_and_view_round_trip

## S24. QA seed Main Hall

Route: `GET gallery/venues/{id}` (`GalleryController@showVenue`)
Checked at: `/gallery/venues/3`

Views: `packages/ahg-gallery/resources/views/gallery/view-venue.blade.php`

### Buttons and links

- [x] venues@example.test (`venues@example.test`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, a mail link to the contact address
- [x] Back to Venues (`/gallery/venues`) : does what it says; result checked (returns without saving) - test: GalleryScreensTickTest::test_dashboard_report_and_venue_links_open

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

- [x] Source language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 1 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_ai_suggestion_is_asked_for_in_the_chosen_source_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, feeds the suggestion (fixed: the suggestion always assumed English)
- [x] Target language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 19 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, the column headings follow
- [x] Request second review (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, the save carries the review mark
- [x] 215 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] Only show empty target fields (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, rows are filtered
- [x] 19 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Object / Work**

- [x] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 8 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Creator**

- [x] 6 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 5 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Dates (display only)**

- [x] 3 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 2 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Materials & technique**

- [x] 8 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 7 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Measurements**

- [x] 5 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 4 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Style / Period / Context**

- [x] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 8 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Subject**

- [x] 7 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 6 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Condition & treatment**

- [x] 10 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 7 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Inscriptions & marks**

- [x] 11 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 10 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Edition / State**

- [x] 6 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 5 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Location / Geography**

- [x] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 8 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Related works**

- [x] 4 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 3 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Provenance & rights**

- [x] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 8 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Cataloguing**

- [x] 4 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] 3 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Translate field data values (CCO / Museum metadata)**

- [x] Source language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 1 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_ai_suggestion_is_asked_for_in_the_chosen_source_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, feeds the suggestion (fixed: the suggestion always assumed English)
- [x] Target language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 19 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, the column headings follow
- [x] Request second review (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, the save carries the review mark
- [x] Show fields with no en value (full schema) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, rows are filtered
- [x] Only show empty target fields (untranslated) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, rows are filtered
- [x] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value - test: GalleryRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest
- [x] (no label) (`entity_type`, hidden, value=gallery, x2, one per row/form) : carried through on save with the right value - test: GalleryRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest
- [x] (no label) (`object_id`, hidden, value=912541, x2, one per row/form) : carried through on save with the right value - test: GalleryRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest

**Manage attached images / files**

- [x] Attach more images / files (`attachments[]`, file, required) : C uploaded and shown on the record - test: GalleryRecordTickTest::test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed
- [x] Role (optional) (`role`, text) : C saved by this form | R shown after save - test: GalleryRecordTickTest::test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed
- [x] Caption (optional) (`caption`, text) : C saved by this form | R shown after save - test: GalleryRecordTickTest::test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `decision` (input, `media-clearance.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ediaProtectionTest::test_uncleared_media_is_hidden_from_the_public
- [x] `order` (input, `_attached-objects.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: GalleryRecordTickTest::test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed

### Buttons and links

- [x] Browse artworks (`/gallery/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Browse artists (`/gallery/artists`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Delete x2 (`POST /gallery/{slug}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: GalleryFormRoundTripTest::test_gallery_delete_keeps_condition_reports_readable
- [x] Translate (side-by-side) (`data-bs-toggle=modal data-bs-target=#ahgTranslateSbsModal-912541 href=#`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, record mineral-current (dialog opens and closes)
- [x] Extract Entities (`data-bs-toggle=modal data-bs-target=#nerModal href=#`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, record mineral-current (dialog opens and closes)
- [x] Translate field data values (CCO) (`data-bs-toggle=modal data-bs-target=#ahgTranslateCcoValuesModal-912541 href=#`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, record mineral-current (dialog opens and closes)
- [x] (no text: btn-close btn-close-white) x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, record mineral-current (dialog opens and closes)
- [x] AI suggest x315 (`listener:click; script refs .sbs-lbl-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: GalleryRecordTickTest::test_ai_suggestion_is_asked_for_in_the_chosen_source_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, the suggestion fills the field (the AI answer itself was simulated)
- [x] Save label x315 (`listener:click; script refs .sbs-lbl-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: GalleryRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts and shows "approved"
- [x] Open the full UI string editor → (`/admin/translation/strings`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] AI suggest from source x19 (`listener:click; script refs .sbs-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: GalleryRecordTickTest::test_ai_suggestion_is_asked_for_in_the_chosen_source_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, the suggestion fills the field (the AI answer itself was simulated)
- [x] Save row x19 (`listener:click; script refs .sbs-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts and shows "approved"
- [x] Translation workflow - record drafts queue x2 (`/admin/translation/drafts`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] UI-string review queue (`/admin/translation/strings/pending`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] AI suggest from source x84 (`listener:click; script refs .cco-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: GalleryRecordTickTest::test_ai_suggestion_is_asked_for_in_the_chosen_source_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, the suggestion fills the field (the AI answer itself was simulated)
- [x] Save row x84 (`listener:click; script refs .cco-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: GalleryRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts and shows "approved"
- [x] Edit listing & price (`/marketplace/seller/listing-edit?id=4`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Manage images (`/marketplace/seller/listing-images?id=4`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] CDWA (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest
- [x] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest
- [x] read more (`href=# listener:click; jquery:click; script refs .more-link`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the text opens and closes
- [x] read less (`href=# listener:click; jquery:click; script refs .less-link`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the text opens and closes
- [x] Add valuation (`/gallery/valuations/create?object_id=912541`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Add new (`/gallery/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Extract Entities (`#nerExtractBtn listener:click; script refs #nerExtractBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks the service for this record and shows the answer (simulated; the AI itself was not called)
- [x] Review (`/ai/ner/review?object_id=912541`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Attach (`POST /informationobject/{slug}/attachments`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryRecordTickTest::test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed
- [x] (no text: ) (`/uploads//uploads/r/912541//master_Gallery_Item_4.png`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the image opens, 200 image/png; the address no longer has the doubled folder
- [x] Print (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the print dialog is called
- [x] Add to clipboard (`script refs data-clipboard-type=informationObject [data-title] data-title=Add data-alt-title=Remove; jquery-delegated:cl`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds the record, a second click removes it
- [x] Browse as list (`/informationobject/browse?collection=912541&topLod=0`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Browse digital objects (`/informationobject/browse?collection=912541&topLod=0&view=card&onlyMedia=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Add to marketplace (`/marketplace/seller/listing-create?io=912541`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Calculate dates (`POST /informationobject/{slug}/calculate-dates`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children (fixed: it said success but saved nothing when the record had no creation date)
- [x] Graph Explorer (`/admin/ric/explorer?id=912541`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Timeline (`/admin/ric/explorer?id=912541&view=timeline`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] JSON-LD Export (`/admin/ric/export/jsonld?id=912541`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Review Dashboard (`/ai/ner/review?object_id=912541`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Provenance (`/mineral-current/provenance`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Edit (`/gallery/mineral-current/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Condition assessment (`/condition/mineral-current`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Edit digital object (`/mineral-current/digitalobject/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 (now /digitalobject/912542) (fixed: Save on that page deleted the object; test: DigitalObjectSaveKeepsFileTest)
- [x] Delete digital object (`/mineral-current/digitalobject/delete`) : does what it says; result checked (confirmation screen opens for this record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, a confirmation question, then a delete request (held back); delete itself: RecordsLifecycleTest
- [x] Edit rights (`/mineral-current/right/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 (now /rights/manage/mineral-current)
- [x] Row links (`/exhibition/8`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Print label (`/label/mineral-current`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Condition reports (`/condition/mineral-current`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Reports (`/informationobject/mineral-current/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] XML (`/informationobject/import/xml/mineral-current`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] CSV (`/informationobject/import/csv/mineral-current`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Generate (`/informationobject/mineral-current/findingaid/generate`) : does what it says; result checked (opens the right page/record) - test: GalleryRecordTickTest::test_finding_aid_is_a_post_for_people_who_may_edit (fixed: it was a plain link that removed the old file; now a button for people who may edit)
- [x] Upload (`/informationobject/mineral-current/findingaid/upload`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Explore this collection (`/explore/format-test-gallery`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] View (`/mineral-current/provenance`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Add extended rights (`/mineral-current/ext-rights`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 (now /extended-rights/mineral-current/edit)
- [x] Add embargo (`/rights/embargo/mineral-current`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Export rights (JSON-LD) (`/rights/export/mineral-current`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Dublin Core XML (`/informationobject/mineral-current/export/dc`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] EAD 2002 XML (`/informationobject/mineral-current/export/ead`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] EAD3 XML (`/informationobject/mineral-current/export/ead3`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] MODS XML (`/informationobject/mineral-current/export/mods`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] MARC21 (MARCXML) (`/informationobject/mineral-current/export/marcxml`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] MARC21 (binary .mrc) (`/informationobject/mineral-current/export/marc`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] RiC-O JSON-LD (`/informationobject/mineral-current/export/rico`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] CSV (`/informationobject/mineral-current/export/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record mineral-current
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, the links open 200

## S26. Gallery Cataloguing Artwork - Generic Object template

Route: `GET gallery/{slug}/edit` (`GalleryController@edit`)
Checked at: `/gallery/mineral-current/edit`

Views: `packages/ahg-gallery/resources/views/gallery/edit.blade.php`, `packages/ahg-core/resources/views/components/cco-template/selector.blade.php`, `packages/ahg-core/resources/views/components/cco-template/errors.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`, `packages/ahg-core/resources/views/components/autocomplete.blade.php`, `packages/ahg-translation/resources/views/components/icip-sensitivity-select.blade.php`

Forms:

- form 0 #ref: <Node>: `PUT /gallery/mineral-current` -> `GalleryController@update` (edit)

### Fields

**Field Legend**

- [x] (no label) (`template`, hidden, value=generic) : carried through on save with the right value - test: GalleryArtworkFormFieldsTest::test_creator_authority_and_template_are_saved_reloaded_and_kept
- [x] (no label) (`id`, hidden, value=912541) : carried through on save with the right value - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children

**Object/Work CCO Chapter 2**

- [x] Work type (`work_type`, text, required) [template field `work_type`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Work type qualifier (`work_type_qualifier`, select, options: Dropdown Manager (`work_type_qualifier`); 4 on screen) [template field `work_type_qualifier`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Components/Parts (`components_count`, text) [template field `components_count`: recommended in 1/14 (Book/Manuscript); optional in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Object number (`object_number`, text, required) [template field `object_number`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Titles/Names CCO Chapter 3**

- [x] Title (`title`, text, required) [collapsed section] [template field `title`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Title type (`title_type`, select, required, options: Dropdown Manager (`title_type`); 8 on screen) [collapsed section] [template field `title_type`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Title language (`title_language`, text) [collapsed section] [template field `title_language`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Alternate titles (`alternate_title`, textarea) [collapsed section] [template field `alternate_titles`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Creation CCO Chapter 4**

- [x] Creator (Display) (`creator_display`, text, required) [collapsed section] [template field `creator_display`: required in 13/14; hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] (no label) (`creator`, hidden, value="") [template field `creator`: required in 11/14; recommended in 1/14 (Textile); optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : carried through on save with the right value - test: GalleryArtworkFormFieldsTest::test_creator_authority_and_template_are_saved_reloaded_and_kept
- [x] Creator (Authority) (fills hidden `creator`, autocomplete, required) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children - live check 2026-12-14 (dev check user, saves intercepted), :8090, typing lists authority records and picking one fills the field
- [x] Creator role (`creator_role`, text, required) [collapsed section] [template field `creator_role`: required in 12/14; optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Attribution qualifier (`attribution_qualifier`, select, options: Dropdown Manager (`attribution_qualifier`); 10 on screen) [collapsed section] [template field `attribution_qualifier`: recommended in 13/14; hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Date (display) (`creation_date_display`, text, required) [collapsed section] [template field `creation_date_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Earliest date (`creation_date_earliest`, date) [collapsed section] [template field `creation_date_earliest`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Latest date (`creation_date_latest`, date) [collapsed section] [template field `creation_date_latest`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Place of creation (`creation_place`, text) [collapsed section] [template field `creation_place`: required in 1/14 (Natural Specimen); recommended in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Culture/People (`culture`, text) [collapsed section] [template field `culture`: required in 1/14 (Textile); recommended in 1/14 (Ceramic); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Styles/Periods CCO Chapter 5**

- [x] Style (`style`, text) [collapsed section] [template field `style`: recommended in 12/14; hidden in 2/14 (Archival Object, Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Period (`period`, text) [collapsed section] [template field `period`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] School/Group (`school_group`, text) [collapsed section] [template field `school_group`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Measurements CCO Chapter 6**

- [x] Dimensions (Display) (`dimensions_display`, textarea, required) [collapsed section] [template field `dimensions_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Height (`height_value`, text) [collapsed section] [template field `height_value`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Width (`width_value`, text) [collapsed section] [template field `width_value`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Depth (`depth_value`, text) [collapsed section] [template field `depth_value`: required in 3/14 (Sculpture, Ceramic, Furniture); recommended in 1/14 (Decorative Art); optional in 9/14; hidden in 1/14 (Numismatic)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Weight (`weight_value`, text) [collapsed section] [template field `weight_value`: required in 1/14 (Numismatic); recommended in 1/14 (Sculpture); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Dimension notes (`dimension_notes`, textarea) [collapsed section] [template field `dimension_notes`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Materials/Techniques CCO Chapter 7**

- [x] Medium (Display) (`materials_display`, textarea, required) [collapsed section] [template field `materials_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Materials (Indexed) (`materials`, text) [collapsed section] [template field `materials`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Techniques (`techniques`, text) [collapsed section] [template field `techniques`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Support (`support`, text, required) [collapsed section] [template field `support`: required in 8/14; recommended in 1/14 (Photograph); hidden in 5/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Subject Matter CCO Chapter 8**

- [x] Subject (Display) (`subject_display`, textarea) [collapsed section] [template field `subject_display`: required in 1/14 (Archival Object); recommended in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Subjects depicted (`subjects_depicted`, text) [collapsed section] [template field `subjects_depicted`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Iconography (`iconography`, text) [collapsed section] [template field `iconography`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Named subjects (`named_subjects`, text) [collapsed section] [template field `named_subjects`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Inscriptions CCO Chapter 9**

- [x] Inscriptions (`inscriptions`, textarea) [collapsed section] [template field `inscriptions`: required in 1/14 (Numismatic); optional in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Signature (`signature`, text) [collapsed section] [template field `signature`: recommended in 12/14; optional in 1/14 (Furniture); hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Marks/Labels (`marks`, textarea) [collapsed section] [template field `marks`: recommended in 2/14 (Furniture, Decorative Art); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**State/Edition CCO Chapter 10**

- [x] Edition number (`edition_number`, text) [collapsed section] [template field `edition_number`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Edition size (`edition_size`, text) [collapsed section] [template field `edition_size`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] State (`state`, text) [collapsed section] [template field `state`: recommended in 1/14 (Print); hidden in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Impression quality (`impression_quality`, select, options: Dropdown Manager (`impression_quality`); 6 on screen) [collapsed section] [template field `impression_quality`: recommended in 1/14 (Print); hidden in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Description CCO Chapter 11**

- [x] Description (`description`, textarea) [collapsed section] [template field `description`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Physical description (`physical_description`, textarea) [collapsed section] [template field `physical_description`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Condition CCO Chapter 12**

- [x] Condition summary (`condition_summary`, textarea) [collapsed section] [template field `condition_summary`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Condition notes (`condition_notes`, textarea) [collapsed section] [template field `condition_notes`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Current Location CCO Chapter 13**

- [x] Repository (`repository`, select, required, options: `$repositories` = $repositories; 2 on screen) [collapsed section] [template field `repository`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Location (`location_within_repository`, text) [collapsed section] [template field `location_within_repository`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Credit line (`credit_line`, text) [collapsed section] [template field `credit_line`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Related Works CCO Chapter 14**

- [x] Related works (`related_works`, textarea) [collapsed section] [template field `related_works`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Relationship type (`relationship_type`, select, options: Dropdown Manager (`relationship_type`); 9 on screen) [collapsed section] [template field `relationship_type`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Exhibition history (`exhibition_history`, textarea) [collapsed section] [template field `exhibition_history`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Rights CCO Chapter 15**

- [x] Rights statement (`rights_statement`, textarea) [collapsed section] [template field `rights_statement`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Copyright holder (`copyright_holder`, text) [collapsed section] [template field `copyright_holder`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Reproduction conditions (`reproduction_conditions`, textarea) [collapsed section] [template field `reproduction_conditions`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] ICIP cultural-sensitivity classification (`icip_sensitivity`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] [template field `icip_sensitivity`: not set in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `GalleryController@update`) : carried through on save with the right value - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values

**Additional fields**

- [x] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values
- [x] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values
- [x] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values
- [x] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values
- [x] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values
- [x] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 4 on screen) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values
- [x] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 3 on screen) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values
- [x] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryMuseumCustomFieldsTest::test_gallery_round_trip_edit_form_and_show_page; GalleryMuseumCustomFieldsTest::test_editing_other_fields_keeps_the_custom_values

**Item Physical Location Storage & Access**

- [x] Storage container (`item_physical_object_id`, select, options: `$physicalObjects` = $physicalObjects; 6 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Item barcode (`item_barcode`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Box (`item_box_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Folder (`item_folder_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Shelf (`item_shelf`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Row (`item_row`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Position (`item_position`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Item # (`item_item_number`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Extent value (`item_extent_value`, number) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Extent unit (`item_extent_unit`, select, options: Dropdown Manager (`extent_unit`); 8 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Condition (`item_condition_status`, select, options: Dropdown Manager (`condition_status`); 6 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Access status (`item_access_status`, select, options: Dropdown Manager (`access_status`); 5 on screen) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Condition notes (`item_condition_notes`, text) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads
- [x] Location notes (`item_location_notes`, textarea) (CHECK: saved only through a generic request->all()/except() in `GalleryController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone; GalleryArtworkFormFieldsTest::test_clearing_each_optional_field_saves_empty; GalleryArtworkFormFieldsTest::test_every_field_saves_on_create_shows_on_the_page_and_reloads

**Administration area**

- [x] Display standard (`displayStandard`, select, options: `$displayStandards ?? []`; 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: GalleryDisplayStandardTest::test_store_saves_the_chosen_standard_and_defaults_to_gallery; GalleryDisplayStandardTest::test_update_saves_the_chosen_standard
- [x] Make this selection the new default for existing children (`displayStandardUpdateDescendants`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children (an action on save, not a stored value: ticked copies to the children, unticked leaves them)

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `parent` (input, `edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: GalleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children (shown on the add form only; an edit keeps the record where it is)

### Buttons and links

- [x] Item links x13 (e.g. "Painting", "Sculpture") (`href=# listener:click/keydown; script refs [data-template] data-template=painting .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts) - live check 2026-12-14 (dev check user), :8090, record mineral-current (edit form: all 14 templates change the fields shown)
- [x] Generic Object (`href=# listener:click/keydown; script refs [data-template] data-template=generic .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts) - live check 2026-12-14 (dev check user), :8090, record mineral-current (edit form: all 14 templates change the fields shown)
- [x] CCO Guide (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens cco.vrafoundation.org in a new tab, which answers 200
- [x] CDWA (`/research/publications/electronic_publications/cdwa/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the Getty CDWA page in a new tab, which answers 200
- [x] Object/Work CCO Chapter 2 (`data-bs-toggle=collapse data-bs-target=#collapseObjectWork`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Additional fields (`data-bs-toggle=collapse data-bs-target=#custom-fields-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Item Physical Location Storage & Access (`data-bs-toggle=collapse data-bs-target=#collapse-physical-location`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Administration area (`data-bs-toggle=collapse data-bs-target=#admin-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Item controls x54 (e.g. "Help", "Help") (`listener:click; script refs [data-field] data-field=work_type`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record mineral-current (54 of 54 help texts open and close)
- [x] Dictate into this field x3 (`listener:click; script refs .voice-field-mic`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, each of the 3 starts listening and the spoken text lands in its own field (simulated speech)
- [x] Generate identifier (`#btn-generate-identifier listener:click; script refs #btn-generate-identifier`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record mineral-current (a new identifier is filled in)
- [x] Item controls x13 (e.g. "Titles/Names CCO Chapter 3", "Creation CCO Chapter 4") (`data-bs-toggle=collapse data-bs-target=#collapseTitle`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record mineral-current (17 of 17 sections open and close)
- [x] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record mineral-current; test: CustomFieldAdminScreensTest::test_settings_take_effect_on_the_gallery_form_and_page
- [x] Save (`PUT /gallery/{slug}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: GalleryArtworkFormFieldsTest::test_each_field_change_saves_alone
- [x] Cancel (`/gallery/mineral-current`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns without posting

## Flags

- [x] Generate identifier on the gallery CCO form: the first crawl found no script for `#btn-generate-identifier`; on the re-crawl after seeding (8 Dec 2026) it is bound by a script at `gallery/edit.blade.php:1888`, an uncommitted change from another session on dev. Confirm it once that change is released. - live check 2026-12-14 (dev check user, saves intercepted), :8090, fills the identifier on add and edit
- [x] Artist page does not show the artist's works: `GalleryService::getArtist` finds artworks by matching `museum_metadata.creator_identity` against the display name, not through the linked authority record. QA seed artist 3 (authority `naledi-moremi`) is the creator (Creation event) of `fragments-of-a-silent-city` and `erosion-of-light`, yet `/gallery/artists/3` lists no artworks. The "Represented by" line also shows the raw value `1`. - test: GalleryScreensTickTest::test_artist_page_lists_works_linked_through_the_authority_record

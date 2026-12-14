# 12 - ahg-ingest: CRUD tick list

Scope: Data ingest wizard: configure, upload, map, validate, preview, commit, grid entry, templates.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: ingest sessions 51 (configure stage) and 52 (completed, gallery spreadsheet).

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `ingest` | `/ingest` | 200 | Ingestion Manager |
| S2 | `ingest/configure/{id?}` | `/ingest/configure/52` | 200 | Edit Ingest Configuration |
| S3 | `ingest/grid` | `/ingest/grid` | 200 | Grid entry |
| S4 | `ingest/{id}/commit` | `/ingest/52/commit` | 200 | Commit & Report |
| S5 | `ingest/{id}/map` | `/ingest/52/map` | 200 | Map & Enrich |
| S6 | `ingest/{id}/preview` | `/ingest/52/preview` | 200 | Preview & Approve |
| S7 | `ingest/{id}/upload` | `/ingest/51/upload` | 200 | Upload Files |
| S8 | `ingest/{id}/validate` | `/ingest/52/validate` | 200 | Validation Report |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET` ingest/template/{sector?} - export or download : returns the right data for the calling screen - test: IngestTickTest::test_templates_list_only_columns_the_import_reads - live check 2026-12-14 (dev check user, saves intercepted), :8090, every template downloads
- [x] `GET` ingest/{id}/chunk/status - AJAX/JSON lookup : returns the right data for the calling screen - test: IngestTickTest::test_resumable_upload
- [x] `GET` ingest/{id}/sharepoint/browse - AJAX/JSON lookup (crawl: HTTP 400, application/json) : returns the right data for the calling screen - test: IngestTickTest::test_sharepoint_files_reach_the_records_and_the_settings_stay

## S1. Ingestion Manager

Route: `GET ingest` (`IngestController@index`)
Checked at: `/ingest`

Views: `packages/ahg-ingest/resources/views/index.blade.php`

### Buttons and links

- [x] Gallery / museum (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the menu (now "More templates") opens with five templates; each downloads
- [x] Grid entry (`/ingest/grid`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] CSV Template (`/ingest/template/archive`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: IngestTickTest::test_templates_list_only_columns_the_import_reads - live check 2026-12-14 (dev check user, saves intercepted), :8090, the file downloads
- [x] Gallery template (Excel) (`/ingest/template/gallery`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: IngestTickTest::test_templates_list_only_columns_the_import_reads - live check 2026-12-14 (dev check user, saves intercepted), :8090, the file downloads
- [x] Gallery template (CSV) (`/ingest/template/gallery`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: IngestTickTest::test_templates_list_only_columns_the_import_reads - live check 2026-12-14 (dev check user, saves intercepted), :8090, the file downloads
- [x] Museum template (Excel) (`/ingest/template/museum`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: IngestTickTest::test_templates_list_only_columns_the_import_reads - live check 2026-12-14 (dev check user, saves intercepted), :8090, the file downloads
- [x] Museum template (CSV) (`/ingest/template/museum`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: IngestTickTest::test_templates_list_only_columns_the_import_reads - live check 2026-12-14 (dev check user, saves intercepted), :8090, the file downloads
- [x] New Ingest (`/ingest/configure`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Row links x3 (`ingest/{id}/commit`, e.g. `/ingest/4/commit`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Row links x19 (`ingest/configure/{id?}`, e.g. `/ingest/configure/32`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Row links x4 (`ingest/{id}/upload`, e.g. `/ingest/41/upload`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Row links (`/ingest/47/preview`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Row links x2 (`ingest/{id}/validate`, e.g. `/ingest/8/validate`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Row links (`/ingest/7/map`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, breadcrumb links open 200

## S2. Edit Ingest Configuration

Route: `GET ingest/configure/{id?}` (`IngestController@configure`)
Checked at: `/ingest/configure/52`

Views: `packages/ahg-ingest/resources/views/configure.blade.php`

Forms:

- form 0: `POST /ingest/configure/52` -> `IngestController@configure` (action)

### Fields

**Ingest Settings**

- [x] Session Title (`title`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again
- [x] Archival Descriptions (`entity_type`, radio, choices: Archival Descriptions, Accessions) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_accessions_become_accessions - live check 2026-12-14 (dev check user, saves intercepted), :8090, choosing Accessions hides what does not apply
- [x] Sector (`sector`, select, options: hardcoded list in Blade (@foreach over literal array); 5 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again
- [x] Descriptive Standard (`standard`, select, options: hardcoded list in Blade (@foreach over literal array); 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again
- [x] Repository (`repository_id`, select, options: `$repositories` = $this->service->getRepositories(); 2 on screen) (CHECK: option with blank text) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_csv_columns_all_reach_the_record
- [x] Publication status of the imported records (`publication_status`, select, options: hardcoded list (draft, published); 2 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication

**Hierarchy Placement**

- [x] Top-level (directly under root) (`parent_placement`, radio, choices: Top-level (directly under root, Under an existing record, Create a new parent record, Use hierarchy from CSV (legacy) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_existing_parent_must_be_picked_and_holds_the_records, IngestTickTest::test_hierarchy_from_the_file_works_in_any_row_order_and_a_loop_is_refused - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice shows its own fields
- [x] Search for parent record (fills hidden `parent_id`, autocomplete) [hidden until shown by script] : C saved by this form | R shown after save - test: IngestTickTest::test_existing_parent_must_be_picked_and_holds_the_records - live check 2026-12-14 (dev check user, saves intercepted), :8090, the search lists records
- [x] Search for parent record (`parent_id`, hidden, value="") : carried through on save with the right value - test: IngestTickTest::test_existing_parent_must_be_picked_and_holds_the_records - live check 2026-12-14 (dev check user, saves intercepted), :8090, the search lists records
- [x] New parent title (`new_parent_title`, text) [hidden until shown by script] : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_spreadsheet_and_sector_rows_still_become_objects
- [x] Level of description (`new_parent_level`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) [hidden until shown by script] : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_spreadsheet_and_sector_rows_still_become_objects

**Output Options**

- [x] Create records (`output_create_records`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_create_records_off_only_checks
- [x] Generate SIP package (`output_generate_sip`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication
- [x] Generate AIP package (`output_generate_aip`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication
- [x] Generate DIP package (`output_generate_dip`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication
- [x] Generate thumbnails (`derivative_thumbnails`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication, IngestTickTest::test_derivative_boxes_off_make_none
- [x] Generate reference images (`derivative_reference`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication, IngestTickTest::test_derivative_boxes_off_make_none

**Processing Options**

- [x] Virus Scan (`process_virus_scan`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `process_ocr` (input, `configure.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved
- [x] `process_ner` (input, `configure.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved
- [x] `process_summarize` (input, `configure.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved
- [x] `process_spellcheck` (input, `configure.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved
- [x] `process_format_id` (input, `configure.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved
- [x] `process_face_detect` (input, `configure.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved
- [x] `process_normalize` (input, `configure.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again, IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved (fixed: it no longer depends on Translate)
- [x] `process_translate` (input, `configure.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_every_processing_option_is_offered_when_enabled_and_saved

### Buttons and links

- [x] Back to Dashboard (`/ingest`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Next: Upload Files (`POST /ingest/configure/{id?}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, breadcrumb links open 200

## S3. Grid entry

Route: `GET ingest/grid` (`GridEntryController@index`)
Checked at: `/ingest/grid`

Views: `packages/ahg-ingest/resources/views/grid.blade.php`

### Fields

**Parent description**

- [x] Find a parent description (`(no name)`, search) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: DescriptionGridTest - live check 2026-12-14 (dev check user, saves intercepted), :8090, typing lists matching descriptions (a search helper; the record picked is what is saved)

### Buttons and links

- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, breadcrumb links open 200

## S4. Commit & Report

Route: `GET ingest/{id}/commit` (`IngestController@commit`)
Checked at: `/ingest/52/commit`

Views: `packages/ahg-ingest/resources/views/commit.blade.php`

### Buttons and links

- [x] Browse Records (`/glam/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Back to Dashboard (`/ingest`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, breadcrumb links open 200

## S5. Map & Enrich

Route: `GET ingest/{id}/map` (`IngestController@map`)
Checked at: `/ingest/52/map`

Views: `packages/ahg-ingest/resources/views/map.blade.php`

Forms:

- form 0: `POST /ingest/52/map` -> `IngestController@map` (action)

### Fields

**(no section heading)**

- [x] (no label) (`form_action`, hidden, value=save) : carried through on save with the right value - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted

**Column Mapping 14 columns**

- [x] (no label) (`target_field[3]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[3]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[3]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[3]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[5]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[5]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[5]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[5]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[13]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[13]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[13]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[13]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[6]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[6]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[6]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[6]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[15]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[15]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[15]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[15]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[11]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[11]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[11]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[11]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[7]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[7]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[7]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[7]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[16]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[16]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[16]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[16]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[8]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[8]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[8]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[8]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[14]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[14]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[14]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[14]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[9]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[9]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[9]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[9]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[12]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[12]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[12]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[12]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[10]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[10]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[10]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[10]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`target_field[4]`, select, options: not traced: built in a shared partial, component or script; 39 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] default (placeholder only, no label) (`default_value[4]`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] (no label) (`transform[4]`, select, options: not traced: built in a shared partial, component or script; 7 on screen) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted
- [x] Select - unmapped - Object number Title Artist / creator Creator role Date Earliest date Latest date Place made Work typ (`is_ignored[4]`, checkbox) : C saved by this form | R shown after save - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, every box of every column has its own label and is posted

**Digital Object Matching**

- [x] (no label) (`do_match_strategy`, select, options: hardcoded list (filename, legacyId, title); 3 on screen) (CHECK: not saved? `do_match_strategy` not found in `IngestController@map` or its services) : C saved by this form | R shown after save - test: IngestFileMatchTest::test_the_chosen_matching_attaches_the_file_to_the_right_row

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `metadata[_enable_counter]` (input, `map.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_folder_upload_with_shared_details_counter_and_source - live check 2026-12-14 (dev check user, saves intercepted), :8090, the counter opens and shows sample numbers
- [x] `metadata[_counter_prefix]` (input, `map.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_folder_upload_with_shared_details_counter_and_source - live check 2026-12-14 (dev check user, saves intercepted), :8090, the counter opens and shows sample numbers
- [x] `metadata[_counter_start]` (input, `map.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_folder_upload_with_shared_details_counter_and_source - live check 2026-12-14 (dev check user, saves intercepted), :8090, the counter opens and shows sample numbers
- [x] `metadata[_counter_padding]` (input, `map.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_folder_upload_with_shared_details_counter_and_source - live check 2026-12-14 (dev check user, saves intercepted), :8090, the counter opens and shows sample numbers
- [x] `mapping_profile_id` (select, `map.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_saved_mapping_profile_is_loaded
- [x] `save_as_template` (input, `map.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_sharepoint_files_reach_the_records_and_the_settings_stay

### Buttons and links

- [x] Save Mappings & Validate (`POST /ingest/{id}/map`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: IngestTickTest::test_map_step_saves_target_default_transform_and_ignore - live check 2026-12-14 (dev check user, saves intercepted), :8090, the form posts
- [x] Back (`/ingest/52/upload`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, breadcrumb links open 200

## S6. Preview & Approve

Route: `GET ingest/{id}/preview` (`IngestController@preview`)
Checked at: `/ingest/52/preview`

Views: `packages/ahg-ingest/resources/views/preview.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /ingest/{id}/preview` -> `IngestController@preview` (action)

### Fields

**Package Estimates**

- [x] (no label) (`form_action`, hidden, value=back, x2, one per row/form) : carried through on save with the right value - test: IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts form_action=approve

### Buttons and links

- [x] Expand All (`#btn-expand-all listener:click; script refs #btn-expand-all`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (saves intercepted), :8090, collapse hides the children and Expand All shows them again (no dev session nests, so the page was served with its second row put under its first); nested tree itself - test: IngestTickTest::test_hierarchy_from_the_file_works_in_any_row_order_and_a_loop_is_refused
- [x] Back to Validation (`POST /ingest/{id}/preview`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts form_action=back
- [x] Cancel (`/ingest`) : does what it says; result checked (returns without saving) - test: IngestTickTest::test_cancel_and_resume_from_the_list - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then posts (fixed: it now really cancels the session)
- [x] Approve & Commit (3 records) (`POST /ingest/{id}/preview`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts form_action=approve
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, breadcrumb links open 200

## S7. Upload Files

Route: `GET ingest/{id}/upload` (`IngestController@upload`)
Checked at: `/ingest/51/upload`

Views: `packages/ahg-ingest/resources/views/upload.blade.php`

Forms:

- form 0: `POST /ingest/51/upload` -> `IngestController@upload` (action)

### Fields

**Upload File**

- [x] Select CSV, Excel, ZIP, or EAD file (`ingest_file`, file) : C uploaded and shown on the record - test: IngestTickTest::test_csv_columns_all_reach_the_record, IngestTickTest::test_zip_with_files_makes_records_with_images_packages_and_publication, IngestTickTest::test_ead_in_an_xml_file_keeps_its_levels_and_nesting, IngestTickTest::test_a_file_that_cannot_be_read_is_said_on_the_upload_step
- [x] Or enter a server directory path (`directory_path`, text) : C saved by this form | R shown after save - test: IngestTickTest::test_server_folder_rules, IngestTickTest::test_derivative_boxes_off_make_none

**Select a local folder**

- [x] (no label) (`folder_files[]`, file) : C uploaded and shown on the record - test: IngestTickTest::test_folder_upload_with_shared_details_counter_and_source
- [x] Source / donor / acquisition (optional) (`folder_provenance`, textarea) : C saved by this form | R shown after save - test: IngestTickTest::test_folder_upload_with_shared_details_counter_and_source

**Large file (resumable upload)**

- [x] 1 unlabelled, unnamed file input(s) (no name, file) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : C uploaded and shown on the record - test: IngestTickTest::test_resumable_upload - live check 2026-12-14 (dev check user, saves intercepted), :8090, the file is sent in parts and the result shown

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `sp_tenant_id` (select, `upload.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_sharepoint_files_reach_the_records_and_the_settings_stay
- [x] `sp_drive_id` (input, `upload.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_sharepoint_files_reach_the_records_and_the_settings_stay
- [x] `sp_drive_name` (input, `upload.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_sharepoint_files_reach_the_records_and_the_settings_stay
- [x] `sp_site_id` (input, `upload.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: IngestTickTest::test_sharepoint_files_reach_the_records_and_the_settings_stay

### Buttons and links

- [x] File / Directory (`data-bs-toggle=tab data-bs-target=#tab-fileupload #tab-fileupload-tab listener:keydown`) : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the tab opens
- [x] From SharePoint (`data-bs-toggle=tab data-bs-target=#tab-sharepoint #tab-sharepoint-tab`) : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the tab opens
- [x] Upload & Continue (`POST /ingest/{id}/upload`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: IngestTickTest::test_csv_columns_all_reach_the_record - live check 2026-12-14 (dev check user, saves intercepted), :8090, the form posts
- [x] Set up watched folder (`/admin/scan/folders/create`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Start resumable upload (`#rz-start listener:click; script refs #rz-start`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: IngestTickTest::test_resumable_upload - live check 2026-12-14 (dev check user, saves intercepted), :8090, the file is sent in parts and the result shown
- [x] Back (`/ingest/configure/51`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Download CSV template for Archive (`/ingest/template/archive`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: IngestTickTest::test_templates_list_only_columns_the_import_reads - live check 2026-12-14 (dev check user, saves intercepted), :8090, the file downloads
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, breadcrumb links open 200

## S8. Validation Report

Route: `GET ingest/{id}/validate` (`IngestController@validate`)
Checked at: `/ingest/52/validate`

Views: `packages/ahg-ingest/resources/views/validate.blade.php`

Forms:

- forms x4 (one per row, first is form 0): `POST /ingest/{id}/validate` -> `IngestController@validate` (action)

### Fields

**0**

- [x] (no label) (`form_action`, hidden, value=fix) : carried through on save with the right value - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit
- [x] (no label) (`row_number`, hidden, value="") : carried through on save with the right value - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit
- [x] (no label) (`field_name`, hidden, value="") (CHECK: not saved? `field_name` not found in `IngestController@validate` or its services) : carried through on save with the right value - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit

**Fix Field Value**

- [x] New value (`field_value`, text, required) [in dialog] (CHECK: not saved? `field_value` not found in `IngestController@validate` or its services) : C saved by this form | R shown after save - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit
- [x] (no label) (`form_action`, hidden, value=validate, x3, one per row/form) : carried through on save with the right value - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit

### Buttons and links

- [x] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog closes, nothing is posted
- [x] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog closes, nothing is posted
- [x] Apply Fix (`POST /ingest/{id}/validate`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts
- [x] Preview (3 valid rows) (`POST /ingest/{id}/validate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts
- [x] Re-validate (`POST /ingest/{id}/validate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts
- [x] Commit (3 rows) (`POST /ingest/{id}/validate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit - live check 2026-12-14 (dev check user, saves intercepted), :8090, posts
- [x] Back to Mapping (`/ingest/52/map`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200 with the right heading
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, breadcrumb links open 200

## Flags

- [x] S2 `ingest/configure/{id?}`: hardcoded option list for `sector` (hardcoded list in Blade (@foreach over literal array)) - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again (the list comes through IngestVocabulary / the Dropdown Manager lookup)
- [x] S2 `ingest/configure/{id?}`: hardcoded option list for `standard` (hardcoded list in Blade (@foreach over literal array)) - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again (the list comes through IngestVocabulary / the Dropdown Manager lookup)
- [x] S2 `ingest/configure/{id?}`: `repository_id` has 1 option(s) with no visible text (values 6) - test: IngestTickTest::test_repository_list_has_one_named_entry_each (fixed: the unnamed root repository is left out)
- [x] S2 `ingest/configure/{id?}`: hardcoded option list for `publication_status` (hardcoded list (draft, published)) - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again (the list comes through IngestVocabulary / the Dropdown Manager lookup)
- [x] S2 `ingest/configure/{id?}`: hardcoded option list for `new_parent_level` (hardcoded list in Blade (@foreach over literal array)) - test: IngestTickTest::test_every_configure_field_is_saved_and_shown_again (the list comes through IngestVocabulary / the Dropdown Manager lookup)
- [x] S5 `ingest/{id}/map`: hardcoded option list for `do_match_strategy` (hardcoded list (filename, legacyId, title)) - test: IngestFileMatchTest::test_the_chosen_matching_attaches_the_file_to_the_right_row (the list comes through IngestVocabulary)
- [x] S5 `ingest/{id}/map`: field `do_match_strategy` ((no label)) is not read by `IngestController@map` or its services (not saved / ignored?) - test: IngestFileMatchTest::test_the_chosen_matching_attaches_the_file_to_the_right_row (fixed: it is saved and used)
- [x] S8 `ingest/{id}/validate`: field `field_name` ((no label)) is not read by `IngestController@validate` or its services (not saved / ignored?) - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit (read by IngestRowEditor)
- [x] S8 `ingest/{id}/validate`: field `field_value` (New value) is not read by `IngestController@validate` or its services (not saved / ignored?) - test: IngestTickTest::test_validate_fix_exclude_include_and_second_commit (read by IngestRowEditor)

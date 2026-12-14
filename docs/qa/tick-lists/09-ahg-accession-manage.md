# 09 - ahg-accession-manage: CRUD tick list

Scope: Accessions: register, intake queue, appraisal, valuation, containers, rights, deaccession, CAAIS export.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: QA seed accession 1275611 `mabaso-family-correspondence-1948-1994` (12 QA seed accessions with events, donors, linked descriptions and containers exist), QA seed donor `thandeka-mabaso-family-trust`. QA seed data (script `/home/johanpiet/dev-qa-seed.php`, everything tagged "QA seed") was added to heratio_dev on 8 December 2026 and these screens were opened again.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `accession/add` | `/accession/add` | 200 | Add new accession record |
| S2 | `accession/appraisal-templates` | `/accession/appraisal-templates` | 200 | Appraisal Templates |
| S3 | `accession/browse` | `/accession/browse` | 200 | Browse accessions |
| S4 | `accession/dashboard` | `/accession/dashboard` | 200 | Accession dashboard |
| S5 | `accession/intake-config` | `/accession/intake-config` | 200 | Intake Configuration |
| S6 | `accession/intake-queue` | `/accession/intake-queue` | 200 | Accession intake queue |
| S7 | `accession/numbering` | `/accession/numbering` | 200 | Accession Numbering |
| S8 | `accession/queue` | `/accession/queue` | 200 | Intake Queue |
| S9 | `accession/valuation-report` | `/accession/valuation-report` | 200 | Accession valuation report |
| S10 | `accession/{id}/appraisal` | `/accession/1275611/appraisal` | 200 | Appraisal |
| S11 | `accession/{id}/attachments` | `/accession/1275611/attachments` | 200 | Attachments ACC-2026-0001 |
| S12 | `accession/{id}/checklist` | `/accession/1275611/checklist` | 200 | Intake Checklist ACC-2026-0001 |
| S13 | `accession/{id}/containers` | `/accession/1275611/containers` | 200 | Containers |
| S14 | `accession/{id}/deaccession` | `/accession/1275611/deaccession` | 200 | Record deaccession |
| S15 | `accession/{id}/queue-detail` | `/accession/1275611/queue-detail` | 200 | ACC-2026-0001 Queue Detail |
| S16 | `accession/{id}/rights` | `/accession/1275611/rights` | 200 | Accession rights |
| S17 | `accession/{id}/timeline` | `/accession/1275611/timeline` | 200 | Timeline ACC-2026-0001 |
| S18 | `accession/{id}/valuation` | `/accession/1275611/valuation` | 200 | Valuation History |
| S19 | `accession/{slug}` | `/accession/mabaso-family-correspondence-1948-1994` | 200 | View accession record |
| S20 | `accession/{slug}/delete` | `/accession/mabaso-family-correspondence-1948-1994/delete` | 200 | Are you sure you want to delete Mabaso family correspondence, 1948-1994? |
| S21 | `accession/{slug}/edit` | `/accession/mabaso-family-correspondence-1948-1994/edit` | 200 | Edit accession record |
| S22 | `deaccession/add` | `/deaccession/add` | 200 -> /accession/browse | Browse accessions |
| S23 | `right/add` | `/right/add` | 200 -> /accession/browse | Browse accessions |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET` accession/caais-export - export or download : returns the right data for the calling screen - test: CaaisProfileTest::test_export_routes_are_admin_only_and_return_caais_json, AccessionRecordTickTest::test_caais_fields_round_trip_and_bulk_export - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, CAAIS JSON
- [x] `GET` accession/donor/search - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: AccessionRecordTickTest::test_donor_lookups_return_the_donor
- [x] `GET` accession/export-csv - export or download : returns the right data for the calling screen - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, text/csv
- [x] `GET` accession/related-donor/{slug} - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: AccessionRecordTickTest::test_donor_lookups_return_the_donor
- [x] `GET` accession/{id}/caais-export - export or download : returns the right data for the calling screen - test: CaaisProfileTest::test_export_routes_are_admin_only_and_return_caais_json, AccessionRecordTickTest::test_caais_fields_round_trip_and_bulk_export - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, CAAIS JSON

## S1. Add new accession record

Route: `GET accession/add` (`AccessionController@create`)
Checked at: `/accession/add`

Views: `packages/ahg-accession-manage/resources/views/edit.blade.php`, `packages/ahg-accession-manage/resources/views/partials/_caais-edit.blade.php`, `packages/ahg-custom-fields/resources/views/partials/_edit-fields.blade.php`

Forms:

- form 0 #editForm: `POST /accession/add` -> `AccessionController@store` (create)

### Fields

**Basic info**

- [x] Accession number (`identifier`, text, read-only) : R shows the stored value (read-only on this form) - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, read-only and filled
- [x] Type (`alternativeIdentifiers[0][identifierType]`, select, options: `$formChoices` = $this->service->getFormChoices(); 3 on screen) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Identifier (`alternativeIdentifiers[0][identifier]`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Notes (`alternativeIdentifiers[0][note]`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Acquisition date (`date`, date) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Immediate source of acquisition (`source_of_acquisition`, textarea) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Location information (`location_information`, textarea) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them

**Donor/Transferring body area**

- [x] Name (`donor_name`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Name (`donor_id`, hidden, value="") : carried through on save with the right value - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, filled when a donor is picked from the list or its row is edited, and sent with the save
- [x] Name (`donor_slug`, hidden, value="") : carried through on save with the right value - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, filled when a donor is picked from the list or its row is edited, and sent with the save

**Tab: Main**

- [x] Contact person (`donor_contact_person`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Telephone (`donor_telephone`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Fax (`donor_fax`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Email (`donor_email`, email) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] URL (`donor_url`, url) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared

**Tab: Physical location**

- [x] Street address (`donor_street_address`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Region/province (`donor_region`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Country (`donor_country`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Postal code (`donor_postal_code`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] City (`donor_city`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Latitude (`donor_latitude`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Longitude (`donor_longitude`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared

**Tab: Other details**

- [x] Contact type (`donor_contact_type`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Note (`donor_note`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared

**Administrative area**

- [x] Acquisition type (`acquisition_type_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 6 on screen) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Resource type (`resource_type_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 3 on screen) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Title (`title`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Creators (`creators`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Type (`editEvents[0][type]`, select, options: `$formChoices` = $this->service->getFormChoices(); 13 on screen) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Date (`editEvents[0][date]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Start (`editEvents[0][startDate]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] End (`editEvents[0][endDate]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Type (`events[0][eventType]`, select, options: not traced: built in a shared partial, component or script; 13 on screen) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Date (`events[0][date]`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Agent (`events[0][agent]`, text) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Notes (`events[0][note]`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Archival/Custodial history (`archival_history`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Scope and content (`scope_and_content`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Appraisal, destruction and scheduling (`appraisal`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Physical condition (`physical_characteristics`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Received extent units (`received_extent_units`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Processing status (`processing_status_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 4 on screen) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Processing priority (`processing_priority_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 4 on screen) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Processing notes (`processing_notes`, textarea) [collapsed section] : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them

**Repository**

- [x] Repository (`caais[repository_id]`, select, options: `$caaisRepositories` = $this->caais->installed() ? $this->caais->repositoryOptions() : []; 2 on screen) [collapsed section] : C saved on create | R shown on record page - test: AccessionRecordTickTest::test_caais_fields_round_trip_and_bulk_export, CaaisProfileTest::test_save_replaces_rows_skips_blank_rows_and_keeps_them_when_the_profile_is_off

**Archival description area**

- [x] Archival description (`information_objects[]`, multi-select, options: `$linkedInformationObjects`; 0 on screen) (CHECK: empty option list) [collapsed section] (CHECK: not saved? `information_objects` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Archival description (`(no name)`, select-multiple) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them, AccessionFormCrudTest::test_update_changes_each_field, AccessionFormCrudTest::test_clearing_saves_empty - live check 2026-12-14 (dev check user, saves intercepted), :8090, typing finds descriptions; the picked one is sent as information_objects[] (the nameless box is only the search helper)
- [x] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `AccessionController@store`) : carried through on save with the right value - test: AccessionFormCrudTest::test_custom_fields_round_trip

**Additional fields**

- [x] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 5 on screen) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page - test: AccessionRecordTickTest::test_dropdown_and_multi_select_custom_fields_change_keep_and_clear
- [x] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 4 on screen) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page - test: AccessionRecordTickTest::test_dropdown_and_multi_select_custom_fields_change_keep_and_clear (fixed: a multi-select could never be emptied again, on any record type)
- [x] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page - test: AccessionFormCrudTest::test_custom_fields_round_trip

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `caais[_profile]` (input, `_caais-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: CaaisProfileTest::test_edit_form_save_writes_profile_and_revision_and_show_renders_it (shown when the CAAIS profile is on)
- [x] `caais[rules_or_conventions]` (input, `_caais-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: CaaisProfileTest::test_edit_form_save_writes_profile_and_revision_and_show_renders_it (shown when the CAAIS profile is on)

### Buttons and links

- [x] Basic info (`data-bs-toggle=collapse data-bs-target=#basic-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Additional fields (`data-bs-toggle=collapse data-bs-target=#custom-fields-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] [icon fas fa-question-circle] x17 (`data-bs-toggle=popover`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (17 of 17 help texts open)
- [x] Add alternative identifier(s) (`data-bs-toggle=collapse data-bs-target=#alternative-identifiers-table`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Delete row (`script refs .remove-altid-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the row is removed)
- [x] Add new (`#add-altid-row listener:click; script refs #add-altid-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (a row is added)
- [x] Add new (`#add-isaddate-row listener:click; script refs #add-isaddate-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (a row is added)
- [x] Add new (`#add-event-row listener:click; script refs #add-event-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (a row is added)
- [x] Donor/Transferring body area (`data-bs-toggle=collapse data-bs-target=#donor-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Administrative area (`data-bs-toggle=collapse data-bs-target=#admin-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Repository (`data-bs-toggle=collapse data-bs-target=#caais-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Archival description area (`data-bs-toggle=collapse data-bs-target=#io-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Add new (`data-bs-toggle=modal data-bs-target=#donor-modal listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, add and edit forms (donor dialog opens)
- [x] Main (`data-bs-toggle=pill data-bs-target=#pills-main #pills-main-tab listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the tab opens)
- [x] Physical location (`data-bs-toggle=pill data-bs-target=#pills-phys #pills-phys-tab`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the tab opens)
- [x] Other details (`data-bs-toggle=pill data-bs-target=#pills-other #pills-other-tab`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the tab opens)
- [x] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, add and edit forms (donor dialog closes)
- [x] Submit (`listener:click; script refs .modal-submit`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog closes, the row appears or changes and its details are sent with the save
- [x] Delete row (`script refs .remove-isaddate-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the row is removed)
- [x] Delete row (`script refs .remove-event-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the row is removed)
- [x] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds a second box
- [x] Cancel (`/accession/browse`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, /accession/add (goes to browse)
- [x] Create (`POST /accession/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them

## S2. Appraisal Templates

Route: `GET accession/appraisal-templates` (`AccessionController@appraisalTemplates`)
Checked at: `/accession/appraisal-templates`

Views: `packages/ahg-accession-manage/resources/views/appraisal-templates.blade.php`

### Buttons and links

- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S3. Browse accessions

Route: `GET accession/browse` (`AccessionController@browse`)
Checked at: `/accession/browse`

Views: `packages/ahg-accession-manage/resources/views/browse.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/sort-pickers.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- form 0 #inline-search: `GET /accession/browse` -> `AccessionController@browse` (filter)

### Fields

**(no section heading)**

- [x] Search accessions (`subquery`, search) : applies | clears | combined - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv

### Buttons and links

- [x] Search (`GET /accession/browse`) : does what it says; result checked (list or results update to match the inputs) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Sort by: Date modified (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user), :8090, /accession/browse (menu opens and closes)
- [x] Title (`/accession/browse?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Accession number (`/accession/browse?sort=identifier`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Acquisition date (`/accession/browse?sort=date`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Date modified (`/accession/browse?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: AccessionRecordTickTest::test_date_modified_sorts_newest_first_and_can_be_turned_round - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Add new (`/accession/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, /accession/browse
- [x] Export CSV (`/accession/export-csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Row links x10 (`accession/{slug}`, e.g. `/accession/annelie-vermaak-papers`) : each opens the right record; result checked (opens the right page/record) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, /accession/browse

## S4. Accession dashboard

Route: `GET accession/dashboard` (`AccessionController@dashboard`)
Checked at: `/accession/dashboard`

Views: `packages/ahg-accession-manage/resources/views/dashboard.blade.php`

### Buttons and links

- [x] Browse accessions (`/accession/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Add new (`/accession/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] View intake queue (`/accession/intake-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S5. Intake Configuration

Route: `GET accession/intake-config` (`AccessionController@intakeConfig`)
Checked at: `/accession/intake-config`

Views: `packages/ahg-accession-manage/resources/views/intake-config.blade.php`

Forms:

- form 0: `POST /accession/intake-config` -> `AccessionController@intakeConfigStore` (action)

### Fields

**(no section heading)**

- [x] Default Processing Status (`default_status_id`, select, options: `$statuses??[]`; 0 on screen) (CHECK: empty option list) : C saved by this form | R shown after save - test: AccessionScreensTest::test_intake_configuration_saves_shows_prefills_and_clears
- [x] Default Priority (`default_priority_id`, select, options: `$priorities??[]`; 0 on screen) (CHECK: empty option list) : C saved by this form | R shown after save - test: AccessionScreensTest::test_intake_configuration_saves_shows_prefills_and_clears

### Buttons and links

- [x] Save (`POST /accession/intake-config`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionScreensTest::test_intake_configuration_saves_shows_prefills_and_clears
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S6. Accession intake queue

Route: `GET accession/intake-queue` (`AccessionController@intakeQueue`)
Checked at: `/accession/intake-queue`

Views: `packages/ahg-accession-manage/resources/views/intake-queue.blade.php`

### Buttons and links

- [x] Back to browse (`/accession/browse`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Add new (`/accession/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Row links x12 (`accession/{slug}`, e.g. `/accession/annelie-vermaak-papers`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S7. Accession Numbering

Route: `GET accession/numbering` (`AccessionController@numbering`)
Checked at: `/accession/numbering`

Views: `packages/ahg-accession-manage/resources/views/numbering.blade.php`

Forms:

- form 0: `POST /accession/numbering` -> `AccessionController@numberingStore` (action)

### Fields

**(no section heading)**

- [x] Format (`format`, select, options: hardcoded list (yyyy-nnn, nnn, prefix-nnn); 3 on screen) : C saved by this form | R shown after save - test: AccessionScreensTest::test_numbering_mask_saves_and_drives_the_next_number (now one Numbering mask field)
- [x] Prefix (`prefix`, text) : C saved by this form | R shown after save - test: AccessionScreensTest::test_numbering_mask_saves_and_drives_the_next_number (now one Numbering mask field)
- [x] Next Number (`next_number`, number) : C saved by this form | R shown after save - test: AccessionScreensTest::test_numbering_mask_saves_and_drives_the_next_number (now one Numbering mask field)

### Buttons and links

- [x] Save (`POST /accession/numbering`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionScreensTest::test_numbering_mask_saves_and_drives_the_next_number
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S8. Intake Queue

Route: `GET accession/queue` (`AccessionController@queue`)
Checked at: `/accession/queue`

Views: `packages/ahg-accession-manage/resources/views/queue.blade.php`

### Buttons and links

- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S9. Accession valuation report

Route: `GET accession/valuation-report` (`AccessionController@valuationReport`)
Checked at: `/accession/valuation-report`

Views: `packages/ahg-accession-manage/resources/views/valuation-report.blade.php`

### Buttons and links

- [x] Back to browse (`/accession/browse`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Row links x12 (`accession/{slug}`, e.g. `/accession/annelie-vermaak-papers`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S10. accession/{id}/appraisal

Route: `GET accession/{id}/appraisal` (`AccessionController@appraisal`)
Checked at: `/accession/1275611/appraisal`

Views: `packages/ahg-accession-manage/resources/views/appraisal.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /accession/1275611/appraisal` -> `AccessionController@appraisalStore` (action)

### Fields

**New Appraisal**

- [x] Type (`appraisal_type`, select, options: Dropdown Manager (`accession_appraisal_type`); 5 on screen) : C saved by this form | R shown after save - test: AccessionScreensTest::test_appraisal_saves_every_field_and_shows_it
- [x] Significance (`significance`, select, options: Dropdown Manager (`accession_significance`); 4 on screen) (CHECK: not saved? `significance` not found in `AccessionController@appraisalStore` or its services) : C saved by this form | R shown after save - test: AccessionScreensTest::test_appraisal_saves_every_field_and_shows_it
- [x] Recommendation (`recommendation`, select, options: Dropdown Manager (`accession_appraisal_recommendation`); 5 on screen) : C saved by this form | R shown after save - test: AccessionScreensTest::test_appraisal_saves_every_field_and_shows_it
- [x] Notes (`notes`, textarea) : C saved by this form | R shown after save - test: AccessionScreensTest::test_appraisal_saves_every_field_and_shows_it

### Buttons and links

- [x] Save (`POST /accession/{id}/appraisal`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionScreensTest::test_appraisal_saves_every_field_and_shows_it
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S11. Attachments ACC-2026-0001

Route: `GET accession/{id}/attachments` (`AccessionController@attachments`)
Checked at: `/accession/1275611/attachments`

Views: `packages/ahg-accession-manage/resources/views/attachments.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /accession/1275611/attachments` -> `AccessionController@attachmentsStore` (action)

### Fields

**Upload attachment**

- [x] File (`file`, file, required) (CHECK: not saved? `file` not found in `AccessionController@attachmentsStore` or its services) : C uploaded and shown on the record - test: AccessionScreensTest::test_attachment_uploads_shows_downloads_and_refuses_unsafe_files
- [x] Category (`category`, select, options: Dropdown Manager (`accession_attachment_category`); 6 on screen) : C saved by this form | R shown after save - test: AccessionScreensTest::test_attachment_uploads_shows_downloads_and_refuses_unsafe_files
- [x] Description (`description`, text) : C saved by this form | R shown after save - test: AccessionScreensTest::test_attachment_uploads_shows_downloads_and_refuses_unsafe_files

### Buttons and links

- [x] Upload (`POST /accession/{id}/attachments`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionScreensTest::test_attachment_uploads_shows_downloads_and_refuses_unsafe_files
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S12. Intake Checklist ACC-2026-0001

Route: `GET accession/{id}/checklist` (`AccessionController@checklist`)
Checked at: `/accession/1275611/checklist`

Views: `packages/ahg-accession-manage/resources/views/checklist.blade.php`

Forms:

- form 0: `POST /accession/1275611/checklist` -> `AccessionController@checklistStore` (action)

### Buttons and links

- [x] Save (`POST /accession/{id}/checklist`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionScreensTest::test_checklist_ticks_save_reload_and_clear
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S13. accession/{id}/containers

Route: `GET accession/{id}/containers` (`AccessionController@containers`)
Checked at: `/accession/1275611/containers`

Views: `packages/ahg-accession-manage/resources/views/containers.blade.php`

### Buttons and links

- [x] Containers (`/accession/1275611/containers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Rights (`/accession/1275611/rights`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S14. Record deaccession

Route: `GET accession/{id}/deaccession` (`AccessionController@deaccessionCreate`)
Checked at: `/accession/1275611/deaccession`

Views: `packages/ahg-accession-manage/resources/views/deaccession-add.blade.php`

Forms:

- form 0: `POST /accession/1275611/deaccession` -> `AccessionController@deaccessionStore` (action)

### Fields

**Deaccession**

- [x] Identifier (`identifier`, text, read-only) : R shows the stored value (read-only on this form) - test: AccessionScreensTest::test_deaccession_saves_every_field_and_the_record_shows_it
- [x] Date (`date`, date) : C saved by this form | R shown after save - test: AccessionScreensTest::test_deaccession_saves_every_field_and_the_record_shows_it
- [x] Scope (`scope_id`, select, options: `$scopes`; 3 on screen) : C saved by this form | R shown after save - test: AccessionScreensTest::test_deaccession_saves_every_field_and_the_record_shows_it
- [x] Reason (`reason`, textarea) : C saved by this form | R shown after save - test: AccessionScreensTest::test_deaccession_saves_every_field_and_the_record_shows_it
- [x] Extent (`extent`, textarea) : C saved by this form | R shown after save - test: AccessionScreensTest::test_deaccession_saves_every_field_and_the_record_shows_it
- [x] Description (`description`, textarea) : C saved by this form | R shown after save - test: AccessionScreensTest::test_deaccession_saves_every_field_and_the_record_shows_it

### Buttons and links

- [x] Record deaccession (`POST /accession/{id}/deaccession`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionScreensTest::test_deaccession_saves_every_field_and_the_record_shows_it
- [x] Cancel (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S15. ACC-2026-0001 Queue Detail

Route: `GET accession/{id}/queue-detail` (`AccessionController@queueDetail`)
Checked at: `/accession/1275611/queue-detail`

Views: `packages/ahg-accession-manage/resources/views/queue-detail.blade.php`

### Buttons and links

- [x] Checklist (`/accession/1275611/checklist`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Attachments (`/accession/1275611/attachments`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Timeline (`/accession/1275611/timeline`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] View Record (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S16. accession/{id}/rights

Route: `GET accession/{id}/rights` (`AccessionController@rights`)
Checked at: `/accession/1275611/rights`

Views: `packages/ahg-accession-manage/resources/views/rights.blade.php`

Forms:

- form 0: `POST /accession/1275611/rights` -> `AccessionController@rightsStore` (action)

### Fields

**Add rights record**

- [x] Basis (`rights_basis`, select, required, options: hardcoded class constant (`self::RIGHTS_BASES`); 6 on screen) : C saved by this form | R shown after save - test: AccessionScreensTest::test_rights_save_show_and_remove
- [x] Restriction (`restriction_type`, select, required, options: hardcoded class constant (`self::RIGHTS_RESTRICTIONS`); 4 on screen) : C saved by this form | R shown after save - test: AccessionScreensTest::test_rights_save_show_and_remove
- [x] Rights holder (`rights_holder`, text) : C saved by this form | R shown after save - test: AccessionScreensTest::test_rights_save_show_and_remove
- [x] Start date (`start_date`, date) : C saved by this form | R shown after save - test: AccessionScreensTest::test_rights_save_show_and_remove
- [x] End date (`end_date`, date) : C saved by this form | R shown after save - test: AccessionScreensTest::test_rights_save_show_and_remove
- [x] Apply to descriptions created from this accession (`inherit_to_children`, checkbox) : C saved by this form | R shown after save - test: AccessionScreensTest::test_rights_save_show_and_remove
- [x] Conditions (`conditions`, textarea) : C saved by this form | R shown after save - test: AccessionScreensTest::test_rights_save_show_and_remove
- [x] Notes (`notes`, textarea) : C saved by this form | R shown after save - test: AccessionScreensTest::test_rights_save_show_and_remove

### Buttons and links

- [x] Add rights record (`POST /accession/{id}/rights`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionScreensTest::test_rights_save_show_and_remove
- [x] Containers (`/accession/1275611/containers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Rights (`/accession/1275611/rights`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Back to accession (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S17. Timeline ACC-2026-0001

Route: `GET accession/{id}/timeline` (`AccessionController@timeline`)
Checked at: `/accession/1275611/timeline`

Views: `packages/ahg-accession-manage/resources/views/timeline.blade.php`

### Buttons and links

- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S18. accession/{id}/valuation

Route: `GET accession/{id}/valuation` (`AccessionController@valuation`)
Checked at: `/accession/1275611/valuation`

Views: `packages/ahg-accession-manage/resources/views/valuation.blade.php`

### Buttons and links

- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S19. View accession record

Route: `GET accession/{slug}` (`AccessionController@show`)
Checked at: `/accession/mabaso-family-correspondence-1948-1994`

Views: `packages/ahg-accession-manage/resources/views/show.blade.php`, `packages/ahg-accession-manage/resources/views/partials/_physical-storage-context-menu.blade.php`, `packages/ahg-core/resources/views/clipboard/_button.blade.php`, `packages/ahg-ric/resources/views/_view-switch.blade.php`, `packages/ahg-ric/resources/views/_ric-view-accession.blade.php`, `packages/ahg-ric/resources/views/components/type-pill.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /ric-api/view-mode` -> `RicController@setViewMode` (action)
- form 2: `POST /accession/mabaso-family-correspondence-1948-1994/finalise` -> `AccessionController@finalise` (action)
- form 3: `POST /accession/mabaso-family-correspondence-1948-1994/create-io` -> `AccessionController@createInformationObject` (action)

### Fields

**(no section heading)**

- [x] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value - test: AccessionRecordTickTest::test_view_switch_stores_the_choice_for_this_accession
- [x] (no label) (`entity_type`, hidden, value=accession, x2, one per row/form) : carried through on save with the right value - test: AccessionRecordTickTest::test_view_switch_stores_the_choice_for_this_accession
- [x] (no label) (`object_id`, hidden, value=1275611, x2, one per row/form) : carried through on save with the right value - test: AccessionRecordTickTest::test_view_switch_stores_the_choice_for_this_accession

### Buttons and links

- [x] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionRecordTickTest::test_view_switch_stores_the_choice_for_this_accession
- [x] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionRecordTickTest::test_view_switch_stores_the_choice_for_this_accession
- [x] Finalise (`POST /accession/{slug}/finalise`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionRecordTickTest::test_finalise_says_what_is_missing_then_accepts_once
- [x] Create archival description (`POST /accession/{slug}/create-io`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionScreensTest::test_finalise_and_create_description
- [x] https://records.example.test/transfer/100 (`/transfer/100`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the custom field link points at the stored address (a made-up test address, so it was not opened)
- [x] (no text: btn-close btn-close-white) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, closes the dialog, nothing sent
- [x] Extract Entities (`#nerExtractBtn listener:click; script refs #nerExtractBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks the service for this record and lists the names found (simulated; the AI itself was not called)
- [x] Review (`/ai/ner/review?object_id=1275611`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Add accrual (`/accession/add?accession=mabaso-family-correspondence-1948-1994`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] More (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the menu opens with 3 items; each works
- [x] Create archival description (`/informationobject/add?accession=1275611`) [in collapsed/hidden section] : does what it says; result checked (empty create form opens (with any preset context)) - test: AccessionRecordTickTest::test_create_description_in_the_menu_links_the_new_record - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then posts (fixed: it opened an empty form and the new record was not linked to the accession)
- [x] Print (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the print dialog is called
- [x] Add to clipboard (`listener:mouseover/mouseout/focusin/focusout; script refs data-clipboard-type=accession [data-tooltip] data-tooltip=true`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds the accession, a second click removes it
- [x] Edit (`/accession/mabaso-family-correspondence-1948-1994/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Thandeka Mabaso Family Trust (`/donor/thandeka-mabaso-family-trust`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Rietfontein Shelter - 2026 Excavation (`/rietfontein-shelter-2026-excavation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Delete (`/accession/mabaso-family-correspondence-1948-1994/delete`) : does what it says; result checked (confirmation screen opens for this record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Deaccession (`/accession/1275611/deaccession`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Create new rights (`/accession/1275611/rights`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] Link physical storage (`/physicalobject/link-to/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611
- [x] QA seed box 001 - Mabaso correspondence (`/physicalobject/qa-seed-box-001-mabaso-correspondence`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, accession 1275611

## S20. accession/{slug}/delete

Route: `GET accession/{slug}/delete` (`AccessionController@confirmDelete`)
Checked at: `/accession/mabaso-family-correspondence-1948-1994/delete`

Views: `packages/ahg-accession-manage/resources/views/delete.blade.php`

Forms:

- form 0: `DELETE /accession/mabaso-family-correspondence-1948-1994/delete` -> `AccessionController@destroy` (delete)

### Buttons and links

- [x] Delete (`DELETE /accession/{slug}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: AccessionScreensTest::test_delete_removes_the_accession_and_everything_recorded_on_it
- [x] Cancel (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (returns without saving) - test: AccessionScreensTest::test_delete_removes_the_accession_and_everything_recorded_on_it

## S21. Edit accession record

Route: `GET accession/{slug}/edit` (`AccessionController@edit`)
Checked at: `/accession/mabaso-family-correspondence-1948-1994/edit`

Views: `packages/ahg-accession-manage/resources/views/edit.blade.php`, `packages/ahg-accession-manage/resources/views/partials/_caais-edit.blade.php`, `packages/ahg-custom-fields/resources/views/partials/_edit-fields.blade.php`

Forms:

- form 0 #editForm: `POST /accession/mabaso-family-correspondence-1948-1994/edit` -> `AccessionController@update` (edit)

### Fields

**Basic info**

- [x] Accession number (`identifier`, text, read-only) : R shows the stored value (read-only on this form) - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, read-only and filled
- [x] Type (`alternativeIdentifiers[0][identifierType]`, select, options: `$formChoices` = $this->service->getFormChoices(); 3 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Identifier (`alternativeIdentifiers[0][identifier]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Notes (`alternativeIdentifiers[0][note]`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Acquisition date (`date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Immediate source of acquisition (`source_of_acquisition`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Location information (`location_information`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them

**Donor/Transferring body area**

- [x] (no label) (`donors[0][id]`, hidden, value=1275603) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][slug]`, hidden, value=thandeka-mabaso-family-trust) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][name]`, hidden, value=Thandeka Mabaso Family Trust) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][contact_person]`, hidden, value=Rose Mabaso) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][telephone]`, hidden, value=+27 11 555 0142) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][fax]`, hidden, value="") : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][email]`, hidden, value=rose.mabaso@example.test) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][url]`, hidden, value="") : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][street_address]`, hidden, value=14 Kiepersol Lane) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][region]`, hidden, value=Gauteng) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][country]`, hidden, value=ZA) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][postal_code]`, hidden, value=2190) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][city]`, hidden, value=Kleinrivier) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][latitude]`, hidden, value="") : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][longitude]`, hidden, value="") : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][contact_type]`, hidden, value=Donor) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] (no label) (`donors[0][note]`, hidden, value=QA seed) : carried through on save with the right value - test: AccessionFormCrudTest::test_donor_fields_are_saved_shown_and_cleared
- [x] Name (`donor_name`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears (a donor must have a name, so an empty name keeps the old one; to take a donor off, delete the row; typing another name in the dialog links another donor)
- [x] Name (`donor_id`, hidden, value=1275603) : carried through on save with the right value - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, filled when a donor is picked from the list or its row is edited, and sent with the save
- [x] Name (`donor_slug`, hidden, value=thandeka-mabaso-family-trust) : carried through on save with the right value - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, filled when a donor is picked from the list or its row is edited, and sent with the save

**Tab: Main**

- [x] Contact person (`donor_contact_person`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Telephone (`donor_telephone`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Fax (`donor_fax`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Email (`donor_email`, email) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] URL (`donor_url`, url) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value

**Tab: Physical location**

- [x] Street address (`donor_street_address`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Region/province (`donor_region`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Country (`donor_country`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Postal code (`donor_postal_code`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] City (`donor_city`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Latitude (`donor_latitude`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Longitude (`donor_longitude`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value

**Tab: Other details**

- [x] Contact type (`donor_contact_type`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value
- [x] Note (`donor_note`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_each_donor_field_changes_keeps_the_others_and_clears - live check 2026-12-14 (dev check user, saves intercepted), :8090, Edit row shows the stored value

**Administrative area**

- [x] Acquisition type (`acquisition_type_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 6 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Resource type (`resource_type_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 3 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Title (`title`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Creators (`creators`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Type (`editEvents[0][type]`, select, options: `$formChoices` = $this->service->getFormChoices(); 13 on screen) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Date (`editEvents[0][date]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Start (`editEvents[0][startDate]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] End (`editEvents[0][endDate]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] (no label) (`events[0][id]`, hidden, value=1275612) : carried through on save with the right value - test: AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionEventsAndContactsTest::test_resubmitting_updates_in_place_and_omitted_events_are_deleted_with_their_note
- [x] Type (`events[0][eventType]`, select, options: not traced: built in a shared partial, component or script; 13 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionEventsAndContactsTest::test_resubmitting_updates_in_place_and_omitted_events_are_deleted_with_their_note
- [x] Date (`events[0][date]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionEventsAndContactsTest::test_resubmitting_updates_in_place_and_omitted_events_are_deleted_with_their_note
- [x] Agent (`events[0][agent]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionEventsAndContactsTest::test_resubmitting_updates_in_place_and_omitted_events_are_deleted_with_their_note
- [x] Notes (`events[0][note]`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionEventsAndContactsTest::test_resubmitting_updates_in_place_and_omitted_events_are_deleted_with_their_note
- [x] (no label) (`events[1][id]`, hidden, value=1275613) : carried through on save with the right value - test: AccessionRecordTickTest::test_second_event_changes_keeps_and_clears (same row kept)
- [x] Type (`events[1][eventType]`, select, options: not traced: built in a shared partial, component or script; 13 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_second_event_changes_keeps_and_clears (an event needs a type and a date: clearing one removes the event)
- [x] Date (`events[1][date]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_second_event_changes_keeps_and_clears (an event needs a type and a date: clearing one removes the event)
- [x] Agent (`events[1][agent]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_second_event_changes_keeps_and_clears
- [x] Notes (`events[1][note]`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_second_event_changes_keeps_and_clears
- [x] Archival/Custodial history (`archival_history`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Scope and content (`scope_and_content`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Appraisal, destruction and scheduling (`appraisal`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Physical condition (`physical_characteristics`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Received extent units (`received_extent_units`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Processing status (`processing_status_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 4 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Processing priority (`processing_priority_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 4 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Processing notes (`processing_notes`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them

**Repository**

- [x] Repository (`caais[repository_id]`, select, options: `$caaisRepositories` = $this->caais->installed() ? $this->caais->repositoryOptions() : []; 2 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_caais_fields_round_trip_and_bulk_export, CaaisProfileTest::test_save_replaces_rows_skips_blank_rows_and_keeps_them_when_the_profile_is_off

**Archival description area**

- [x] Archival description (`information_objects[]`, multi-select, options: `$linkedInformationObjects`; 0 on screen) (CHECK: empty option list) [collapsed section] (CHECK: not saved? `information_objects` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_update_changes_each_field; AccessionFormCrudTest::test_saving_unchanged_keeps_accession_events_and_other_rows; AccessionFormCrudTest::test_clearing_saves_empty; AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them
- [x] Archival description (`(no name)`, select-multiple) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them, AccessionFormCrudTest::test_update_changes_each_field, AccessionFormCrudTest::test_clearing_saves_empty - live check 2026-12-14 (dev check user, saves intercepted), :8090, typing finds descriptions; the picked one is sent as information_objects[] (the nameless box is only the search helper)
- [x] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `AccessionController@update`) : carried through on save with the right value - test: AccessionFormCrudTest::test_custom_fields_round_trip

**Additional fields**

- [x] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: AccessionFormCrudTest::test_custom_fields_round_trip
- [x] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 5 on screen) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_dropdown_and_multi_select_custom_fields_change_keep_and_clear
- [x] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 4 on screen) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionRecordTickTest::test_dropdown_and_multi_select_custom_fields_change_keep_and_clear (fixed: a multi-select could never be emptied again, on any record type)
- [x] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: AccessionFormCrudTest::test_custom_fields_round_trip

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `caais[_profile]` (input, `_caais-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: CaaisProfileTest::test_edit_form_save_writes_profile_and_revision_and_show_renders_it (shown when the CAAIS profile is on)
- [x] `caais[rules_or_conventions]` (input, `_caais-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: CaaisProfileTest::test_edit_form_save_writes_profile_and_revision_and_show_renders_it (shown when the CAAIS profile is on)

### Buttons and links

- [x] Basic info (`data-bs-toggle=collapse data-bs-target=#basic-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Additional fields (`data-bs-toggle=collapse data-bs-target=#custom-fields-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] [icon fas fa-question-circle] x17 (`data-bs-toggle=popover`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (17 of 17 help texts open)
- [x] Add alternative identifier(s) (`data-bs-toggle=collapse data-bs-target=#alternative-identifiers-table`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Delete row (`script refs .remove-altid-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the row is removed)
- [x] Add new (`#add-altid-row listener:click; script refs #add-altid-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (a row is added)
- [x] Add new (`#add-isaddate-row listener:click; script refs #add-isaddate-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (a row is added)
- [x] Add new (`#add-event-row listener:click; script refs #add-event-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (a row is added)
- [x] Donor/Transferring body area (`data-bs-toggle=collapse data-bs-target=#donor-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Administrative area (`data-bs-toggle=collapse data-bs-target=#admin-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Repository (`data-bs-toggle=collapse data-bs-target=#caais-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Archival description area (`data-bs-toggle=collapse data-bs-target=#io-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, add and edit forms (8 of 8 sections open and close)
- [x] Edit row (`data-bs-toggle=modal data-bs-target=#donor-modal`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the dialog with the stored donor and contact
- [x] Delete row (`script refs .delete-donor-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: AccessionRecordTickTest::test_deleting_the_only_donor_row_unlinks_it_and_leaves_its_contact_alone - live check 2026-12-14 (dev check user, saves intercepted), :8090, the row and its details go (fixed: the only donor came back on save, and their stored email and city were overwritten with encrypted text)
- [x] Add new (`data-bs-toggle=modal data-bs-target=#donor-modal listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, add and edit forms (donor dialog opens)
- [x] Main (`data-bs-toggle=pill data-bs-target=#pills-main #pills-main-tab listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the tab opens)
- [x] Physical location (`data-bs-toggle=pill data-bs-target=#pills-phys #pills-phys-tab`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the tab opens)
- [x] Other details (`data-bs-toggle=pill data-bs-target=#pills-other #pills-other-tab`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the tab opens)
- [x] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, add and edit forms (donor dialog closes)
- [x] Submit (`listener:click; script refs .modal-submit`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog closes, the row appears or changes and its details are sent with the save
- [x] Delete row (`script refs .remove-isaddate-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the row is removed)
- [x] Delete row x2 (`script refs .remove-event-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, add and edit forms (the row is removed)
- [x] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, accession 1275611 (a second input appears)
- [x] Save (`POST /accession/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: AccessionFormCrudTest::test_update_changes_each_field
- [x] Cancel (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns to the record, nothing sent

## S22. Browse accessions

Route: `GET deaccession/add` (`AccessionController@legacyDeaccessionAdd`)
Checked at: `/deaccession/add`

Forms:

- form 0 #inline-search: `GET /accession/browse` -> `AccessionController@browse` (filter)

### Fields

**(no section heading)**

- [x] Search accessions (`subquery`, search) : applies | clears | combined - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv

### Buttons and links

- [x] Search (`GET /accession/browse`) : does what it says; result checked (list or results update to match the inputs) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Sort by: Date modified (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user), :8090, /accession/browse (menu opens and closes)
- [x] Title (`/accession/browse?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Accession number (`/accession/browse?sort=identifier`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Acquisition date (`/accession/browse?sort=date`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv
- [x] Date modified (`/accession/browse?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: AccessionRecordTickTest::test_date_modified_sorts_newest_first_and_can_be_turned_round - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Add new (`/accession/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, /accession/browse
- [x] Export CSV (`/accession/export-csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: AccessionScreensTest::test_browse_search_sorts_row_links_and_csv

## S23. Browse accessions

Route: `GET right/add` (`AccessionController@legacyRightAdd`)
Checked at: `/right/add`

Same screen as S22 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/right/add` opens the same screen as S22 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user), :8090, /right/add (shows browse)

## Flags

- [x] S1 `accession/add`: field `editEvents[0][type]` (Type) is not read by `AccessionController@store` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S1 `accession/add`: field `editEvents[0][date]` (Date) is not read by `AccessionController@store` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S1 `accession/add`: field `editEvents[0][startDate]` (Start) is not read by `AccessionController@store` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S1 `accession/add`: field `editEvents[0][endDate]` (End) is not read by `AccessionController@store` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S1 `accession/add`: empty option list for `information_objects[]` (Archival description) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S1 `accession/add`: field `information_objects[]` (Archival description) is not read by `AccessionController@store` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S5 `accession/intake-config`: empty option list for `default_status_id` (Default Processing Status) - test: AccessionScreensTest::test_intake_configuration_saves_shows_prefills_and_clears
- [x] S5 `accession/intake-config`: empty option list for `default_priority_id` (Default Priority) - test: AccessionScreensTest::test_intake_configuration_saves_shows_prefills_and_clears
- [x] S7 `accession/numbering`: hardcoded option list for `format` (hardcoded list (yyyy-nnn, nnn, prefix-nnn)) - test: AccessionScreensTest::test_numbering_mask_saves_and_drives_the_next_number (the fixed list is gone)
- [x] S10 `accession/{id}/appraisal`: field `significance` (Significance) is not read by `AccessionController@appraisalStore` or its services (not saved / ignored?) - test: AccessionScreensTest::test_appraisal_saves_every_field_and_shows_it
- [x] S11 `accession/{id}/attachments`: field `file` (File) is not read by `AccessionController@attachmentsStore` or its services (not saved / ignored?) - test: AccessionScreensTest::test_attachment_uploads_shows_downloads_and_refuses_unsafe_files
- [x] S16 `accession/{id}/rights`: hardcoded option list for `rights_basis` (hardcoded class constant (`self::RIGHTS_BASES`)) - the lists come from the Dropdown Manager (`accession_rights_basis`, `accession_rights_restriction`); the constants are only the fallback when those lists are empty
- [x] S16 `accession/{id}/rights`: hardcoded option list for `restriction_type` (hardcoded class constant (`self::RIGHTS_RESTRICTIONS`)) - the lists come from the Dropdown Manager (`accession_rights_basis`, `accession_rights_restriction`); the constants are only the fallback when those lists are empty
- [x] S21 `accession/{slug}/edit`: field `editEvents[0][type]` (Type) is not read by `AccessionController@update` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S21 `accession/{slug}/edit`: field `editEvents[0][date]` (Date) is not read by `AccessionController@update` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S21 `accession/{slug}/edit`: field `editEvents[0][startDate]` (Start) is not read by `AccessionController@update` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S21 `accession/{slug}/edit`: field `editEvents[0][endDate]` (End) is not read by `AccessionController@update` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S21 `accession/{slug}/edit`: empty option list for `information_objects[]` (Archival description) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] S21 `accession/{slug}/edit`: field `information_objects[]` (Archival description) is not read by `AccessionController@update` or its services (not saved / ignored?) - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] Accession add: the ISAD events table (`editEvents[n][type/date/startDate/endDate]`) and the linked archival descriptions (`information_objects[]`) are not read by `AccessionController@store` or its services. - test: AccessionFormCrudTest::test_create_saves_every_field_and_the_record_shows_them; AccessionFormCrudTest::test_update_changes_each_field
- [x] Several accession sub-screens are stubs that ignore stored data: `AccessionController@containers`, `@timeline`, `@valuation`, `@checklist` and `@attachments` pass an empty `collect()`, so QA seed accession 1275611 shows "No containers" and no timeline although it has two linked containers and two accession events (both shown on the record page). `@intakeConfig` passes empty `$statuses` and `$priorities`, so Default Processing Status and Default Priority have nothing to choose although taxonomies 64 and 65 hold terms; `@appraisalStore`, `@checklistStore`, `@attachmentsStore`, `@intakeConfigStore` and `@numberingStore` save nothing. - test: AccessionScreensTest::test_intake_configuration_saves_shows_prefills_and_clears; AccessionScreensTest::test_numbering_mask_saves_and_drives_the_next_number; AccessionScreensTest::test_appraisal_saves_every_field_and_shows_it; AccessionScreensTest::test_attachment_uploads_shows_downloads_and_refuses_unsafe_files; AccessionScreensTest::test_checklist_ticks_save_reload_and_clear; AccessionScreensTest::test_containers_list_and_barcode_lookup; AccessionScreensTest::test_timeline_and_valuation_show_stored_rows

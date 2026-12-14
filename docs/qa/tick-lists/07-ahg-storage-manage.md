# 07 - ahg-storage-manage: CRUD tick list

Scope: Physical storage: physical objects (containers), storage locations, strongrooms.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: physical object `nwu-demo-box` (1275540), storage location `gallery-store`, QA seed strongroom `qa-seed-strongroom-a-paper-records`. QA seed data (script `/home/johanpiet/dev-qa-seed.php`, everything tagged "QA seed") was added to heratio_dev on 8 December 2026 and these screens were opened again.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `physicalobject/add` | `/physicalobject/add` | 200 | Create physical storage |
| S2 | `physicalobject/box-list` | `/physicalobject/box-list` | 200 | Physical storage |
| S3 | `physicalobject/browse` | `/physicalobject/browse` | 200 | Browse Physical storage |
| S4 | `physicalobject/link-to/{slug}` | `/physicalobject/link-to/mineral-current` | 200 | Mineral Current |
| S5 | `physicalobject/{slug}` | `/physicalobject/nwu-demo-box` | 200 | NWU demo box |
| S6 | `physicalobject/{slug}/delete` | `/physicalobject/nwu-demo-box/delete` | 200 | Are you sure you want to delete NWU demo box? |
| S7 | `physicalobject/{slug}/edit` | `/physicalobject/nwu-demo-box/edit` | 200 | Edit physical storage |
| S8 | `physicalobject/{slug}/move` | `/physicalobject/nwu-demo-box/move` | 200 | Move: NWU demo box |
| S9 | `storagelocation/add` | `/storagelocation/add` | 200 | Add storage location |
| S10 | `storagelocation/browse` | `/storagelocation/browse` | 200 | Storage locations |
| S11 | `storagelocation/{slug}` | `/storagelocation/gallery-store` | 200 | Gallery Store |
| S12 | `storagelocation/{slug}/delete` | `/storagelocation/gallery-store/delete` | 200 | Delete storage location |
| S13 | `storagelocation/{slug}/edit` | `/storagelocation/gallery-store/edit` | 200 | Edit storage location |
| S14 | `strongroom/add` | `/strongroom/add` | 200 | Add strongroom |
| S15 | `strongroom/browse` | `/strongroom/browse` | 200 | Strongrooms |
| S16 | `strongroom/{slug}` | `/strongroom/qa-seed-strongroom-a-paper-records` | 200 | QA seed Strongroom A - Paper records |
| S17 | `strongroom/{slug}/delete` | `/strongroom/qa-seed-strongroom-a-paper-records/delete` | 200 | Delete strongroom |
| S18 | `strongroom/{slug}/edit` | `/strongroom/qa-seed-strongroom-a-paper-records/edit` | 200 | Edit QA seed Strongroom A - Paper records |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET` physicalobject/autocomplete - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] `GET` physicalobject/holdingsReportExport - export or download : returns the right data for the calling screen - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links
- [x] `GET` storagelocation/api/locations - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: StorageLocationCrudTickTest::test_json_endpoints
- [x] `GET` storagelocation/api/search - AJAX/JSON lookup (crawl: HTTP 422, application/json) : returns the right data for the calling screen - test: StorageLocationCrudTickTest::test_json_endpoints
- [x] `GET` storagelocation/api/tree - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: StorageLocationCrudTickTest::test_json_endpoints

## S1. Create physical storage

Route: `GET physicalobject/add` (`StorageController@create`)
Checked at: `/physicalobject/add`

Views: `packages/ahg-storage-manage/resources/views/edit.blade.php`, `packages/ahg-storage-manage/resources/views/_location-pickers.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /physicalobject/add` -> `StorageController@store` (create)

### Fields

**Basic Information**

- [x] Name (`name`, text, required) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Type (`type_id`, select, options: `$typeChoices` = $this->service->getFormChoices(); 11 on screen) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them; PhysicalObjectCrudTickTest::test_selects_take_their_options_from_the_right_source
- [x] Location (legacy) (`location`, text) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them

**Location Details**

- [x] Building (`building`, text, datalist 0 options) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Floor (`floor`, text, datalist 0 options) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Room (`room`, text, datalist 2 options) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Aisle (`aisle`, text, datalist 0 options) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Bay (`bay`, text, datalist 0 options) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Rack (`rack`, text, datalist 0 options) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Shelf (`shelf`, text, datalist 0 options) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Position (`position`, text) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Barcode (`barcode`, text) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Reference Code (`reference_code`, text) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them

**Dimensions (cm)**

- [x] Width (`width`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Height (`height`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Depth (`depth`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them

**Capacity Tracking**

- [x] Total Capacity (`total_capacity`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Used Capacity (`used_capacity`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Capacity Unit (`capacity_unit`, select, options: Dropdown Manager (`storage_capacity_unit`); 7 on screen) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them; PhysicalObjectCrudTickTest::test_selects_take_their_options_from_the_right_source
- [x] Total Linear Metres (`total_linear_metres`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Used Linear Metres (`used_linear_metres`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them

**Status**

- [x] Status (`status`, select, options: Dropdown Manager (`storage_status`); 4 on screen) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them; PhysicalObjectCrudTickTest::test_selects_take_their_options_from_the_right_source

**Environmental**

- [x] Climate Controlled (`climate_controlled`, hidden, value=0) : carried through on save with the right value - test: PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off (hidden 0 saves off when unticked)
- [x] Climate Controlled (`climate_controlled`, checkbox) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Temp Min (°C) (`temperature_min`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Temp Max (°C) (`temperature_max`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Humidity Min (%) (`humidity_min`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them
- [x] Humidity Max (%) (`humidity_max`, number) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them

**Security**

- [x] Security Level (`security_level`, select, options: Dropdown Manager (`storage_security_level`); 6 on screen) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them; PhysicalObjectCrudTickTest::test_selects_take_their_options_from_the_right_source
- [x] Access Restrictions (`access_restrictions`, textarea) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them

**Notes**

- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them

### Buttons and links

- [x] Cancel (`/physicalobject/browse`) : does what it says; result checked (returns without saving) - test: PhysicalObjectCrudTickTest::test_selects_take_their_options_from_the_right_source (href and form action; a link, so nothing is saved)
- [x] Create (`POST /physicalobject/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them; PhysicalObjectCrudTickTest::test_used_capacity_above_total_is_refused_with_a_message
- [x] Browse physical objects (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_selects_take_their_options_from_the_right_source (href and form action; a link, so nothing is saved)

## S2. Physical storage

Route: `GET physicalobject/box-list` (`StorageController@boxList`)
Checked at: `/physicalobject/box-list`

Views: `packages/ahg-storage-manage/resources/views/box-list.blade.php`

### Buttons and links

- [x] Close (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list

## S3. Browse Physical storage

Route: `GET physicalobject/browse` (`StorageController@browse`)
Checked at: `/physicalobject/browse`

Views: `packages/ahg-storage-manage/resources/views/browse.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- form 0 #inline-search: `GET /physicalobject/browse` -> `StorageController@browse` (filter)

### Fields

**(no section heading)**

- [x] Search physical storage (`subquery`, search) : applies | clears | combined - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links

### Buttons and links

- [x] Search (`GET /physicalobject/browse`) : does what it says; result checked (list or results update to match the inputs) - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links
- [x] Name (`/physicalobject/browse?sort=alphabetic&sortDir=desc`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links
- [x] Location (`/physicalobject/browse?sort=location&sortDir=asc`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links
- [x] Add new (`/physicalobject/add`) : does what it says; result checked (empty create form opens (with any preset context)) - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links
- [x] Export storage report (`/physicalobject/holdingsReportExport`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links
- [x] Storage locations (`/storagelocation/browse`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links
- [x] Row links x5 (`physicalobject/{slug}`, e.g. `/physicalobject/nwu-demo-box`) : each opens the right record; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_browse_search_sort_export_and_links
- [x] Row links (`/storagelocation/gallery-store`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_move_records_a_move_and_remove_from_storage (browse row links to the box's storage location)

## S4. Mineral Current

Route: `GET physicalobject/link-to/{slug}` (`StorageController@linkTo`)
Checked at: `/physicalobject/link-to/mineral-current`

Views: `packages/ahg-storage-manage/resources/views/link-to.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /physicalobject/unlink/1275541` -> `StorageController@unlink` (action)
- forms x2 (one per row, first is form 1): `POST /physicalobject/link-to/{slug}` -> `StorageController@linkToStore` (action)

### Fields

**Link existing container**

- [x] (no label) (`action`, hidden, value=link_existing) : carried through on save with the right value - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Container (fills hidden `action`, autocomplete) : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink; live check 2026-12-08 dev (typing "NWU" lists "NWU demo box"; choosing it fills the hidden id 1275540)
- [x] Container (`physical_object_id`, hidden, value="") : carried through on save with the right value - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink; live check 2026-12-08 dev (filled by the autocomplete)

**Or, create a new container**

- [x] (no label) (`action`, hidden, value=create_new) : carried through on save with the right value - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Container name (`name`, text, required) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Type (`type_id`, select, options: term taxonomy 18 (`$containerTypes`); 11 on screen) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Barcode (`barcode`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Building (`building`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Floor (`floor`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Room (`room`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Aisle (`aisle`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Bay (`bay`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Rack (`rack`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Shelf (`shelf`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Position (`position`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Location (text) (`location`, text) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Security level (`security_level`, select, options: Dropdown Manager (`storage_security_level`); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Total capacity (`total_capacity`, number) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Unit (`capacity_unit`, select, options: Dropdown Manager (`storage_capacity_unit`); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Climate controlled (`climate_controlled`, checkbox) [collapsed section] : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink

### Buttons and links

- [x] Unlink (`POST /physicalobject/unlink/{relationId}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Link existing container (`data-bs-toggle=collapse data-bs-target=#linkExisting`) : does what it says; result checked (section expands and collapses) - live check 2026-12-08 dev (click shows the search, hides the create form)
- [x] Link (`POST /physicalobject/link-to/{slug}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Or, create a new container (`data-bs-toggle=collapse data-bs-target=#createNew`) : does what it says; result checked (section expands and collapses) - live check 2026-12-08 dev (click shows the create form)
- [x] Create & Link (`POST /physicalobject/link-to/{slug}`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Row links (`/physicalobject/nwu-demo-box`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Row links (`/physicalobject/nwu-demo-box/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink
- [x] Back to record (`/mineral-current`) : does what it says; result checked (returns without saving) - test: PhysicalObjectCrudTickTest::test_link_to_create_new_link_existing_and_unlink

## S5. NWU demo box

Route: `GET physicalobject/{slug}` (`StorageController@show`)
Checked at: `/physicalobject/nwu-demo-box`

Views: `packages/ahg-storage-manage/resources/views/show.blade.php`, `packages/ahg-ric/resources/views/_view-switch.blade.php`, `packages/ahg-ric/resources/views/_ric-view-storage.blade.php`, `packages/ahg-ric/resources/views/components/type-pill.blade.php`, `packages/ahg-ric/resources/views/_graph-explorer-link.blade.php`, `packages/ahg-core/resources/views/_translation-links.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /ric-api/view-mode` -> `RicController@setViewMode` (action)

### Fields

**(no section heading)**

- [x] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value - test: PhysicalObjectCrudTickTest::test_ric_view_switch_posts_store_the_view_mode
- [x] (no label) (`entity_type`, hidden, value=storage, x2, one per row/form) : carried through on save with the right value - test: PhysicalObjectCrudTickTest::test_ric_view_switch_posts_store_the_view_mode
- [x] (no label) (`object_id`, hidden, value=1275540, x2, one per row/form) : carried through on save with the right value - test: PhysicalObjectCrudTickTest::test_ric_view_switch_posts_store_the_view_mode

### Buttons and links

- [x] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: PhysicalObjectCrudTickTest::test_ric_view_switch_posts_store_the_view_mode
- [x] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: PhysicalObjectCrudTickTest::test_ric_view_switch_posts_store_the_view_mode
- [x] Print (`/physicalobject/box-list?slug=nwu-demo-box`) : does what it says; result checked (print view opens with the right records) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Print label (`/admin/storage/containers/labels?ids%5B0%5D=1275540`) : does what it says; result checked (print view opens with the right records) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Scan (`/admin/storage/scan`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Browse storage locations (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Related resources 2 (`data-bs-toggle=collapse data-bs-target=#relatedResourcesCollapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-08 dev (Related resources collapse opens and closes)
- [x] Browse (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Physical storage (`/physicalobject/nwu-demo-box/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Gallery Store (`/storagelocation/gallery-store`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_move_records_a_move_and_remove_from_storage
- [x] Edit (`/physicalobject/nwu-demo-box/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Move (`/physicalobject/nwu-demo-box/move`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Delete (`/physicalobject/nwu-demo-box/delete`) : does what it says; result checked (confirmation screen opens for this record) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Mineral Current (`/mineral-current`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list
- [x] Silent Dialogue (`/silent-dialogue`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_record_page_buttons_and_box_list

## S6. physicalobject/{slug}/delete

Route: `GET physicalobject/{slug}/delete` (`StorageController@confirmDelete`)
Checked at: `/physicalobject/nwu-demo-box/delete`

Views: `packages/ahg-storage-manage/resources/views/delete.blade.php`

Forms:

- form 0: `DELETE /physicalobject/nwu-demo-box/delete` -> `StorageController@destroy` (delete)

### Buttons and links

- [x] Delete (`DELETE /physicalobject/{slug}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: PhysicalObjectCrudTickTest::test_delete_confirm_and_delete_remove_the_box_and_its_links
- [x] Mineral Current (`/mineral-current`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_delete_confirm_and_delete_remove_the_box_and_its_links
- [x] Silent Dialogue (`/silent-dialogue`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_delete_confirm_and_delete_remove_the_box_and_its_links
- [x] Cancel (`/physicalobject/nwu-demo-box`) : does what it says; result checked (returns without saving) - test: PhysicalObjectCrudTickTest::test_delete_confirm_and_delete_remove_the_box_and_its_links

## S7. Edit physical storage

Route: `GET physicalobject/{slug}/edit` (`StorageController@edit`)
Checked at: `/physicalobject/nwu-demo-box/edit`

Views: `packages/ahg-storage-manage/resources/views/edit.blade.php`, `packages/ahg-storage-manage/resources/views/_location-pickers.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /physicalobject/nwu-demo-box/edit` -> `StorageController@update` (edit)

### Fields

**Basic Information**

- [x] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Type (`type_id`, select, options: `$typeChoices` = $this->service->getFormChoices(); 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Location (legacy) (`location`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off

**Location Details**

- [x] Building (`building`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off (D: the field is cleared; by design (heratio#1545) the box keeps its place in the location tree and the form shows that place again, so taking a box out is Move > Remove from storage)
- [x] Floor (`floor`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off (D: the field is cleared; by design (heratio#1545) the box keeps its place in the location tree and the form shows that place again, so taking a box out is Move > Remove from storage)
- [x] Room (`room`, text, datalist 2 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off (D: the field is cleared; by design (heratio#1545) the box keeps its place in the location tree and the form shows that place again, so taking a box out is Move > Remove from storage)
- [x] Aisle (`aisle`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off (D: the field is cleared; by design (heratio#1545) the box keeps its place in the location tree and the form shows that place again, so taking a box out is Move > Remove from storage)
- [x] Bay (`bay`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off (D: the field is cleared; by design (heratio#1545) the box keeps its place in the location tree and the form shows that place again, so taking a box out is Move > Remove from storage)
- [x] Rack (`rack`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off (D: the field is cleared; by design (heratio#1545) the box keeps its place in the location tree and the form shows that place again, so taking a box out is Move > Remove from storage)
- [x] Shelf (`shelf`, text, datalist 1 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off (D: the field is cleared; by design (heratio#1545) the box keeps its place in the location tree and the form shows that place again, so taking a box out is Move > Remove from storage)
- [x] Position (`position`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Barcode (`barcode`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Reference Code (`reference_code`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off

**Dimensions (cm)**

- [x] Width (`width`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Height (`height`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Depth (`depth`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off

**Capacity Tracking**

- [x] Total Capacity (`total_capacity`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Used Capacity (`used_capacity`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Capacity Unit (`capacity_unit`, select, options: Dropdown Manager (`storage_capacity_unit`); 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Total Linear Metres (`total_linear_metres`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Used Linear Metres (`used_linear_metres`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off

**Status**

- [x] Status (`status`, select, options: Dropdown Manager (`storage_status`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off

**Environmental**

- [x] Climate Controlled (`climate_controlled`, hidden, value=0) : carried through on save with the right value - test: PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Climate Controlled (`climate_controlled`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Temp Min (°C) (`temperature_min`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Temp Max (°C) (`temperature_max`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Humidity Min (%) (`humidity_min`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Humidity Max (%) (`humidity_max`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off

**Security**

- [x] Security Level (`security_level`, select, options: Dropdown Manager (`storage_security_level`); 6 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off
- [x] Access Restrictions (`access_restrictions`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off

**Notes**

- [x] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: PhysicalObjectCrudTickTest::test_create_saves_every_field_and_the_record_page_shows_them, PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves, PhysicalObjectCrudTickTest::test_editing_one_field_keeps_every_other_field, PhysicalObjectCrudTickTest::test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off

### Buttons and links

- [x] Save (`POST /physicalobject/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves
- [x] Browse physical objects (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves
- [x] Cancel (`/physicalobject/nwu-demo-box`) : does what it says; result checked (returns without saving) - test: PhysicalObjectCrudTickTest::test_edit_form_reloads_every_value_and_a_changed_value_saves

## S8. Move: NWU demo box

Route: `GET physicalobject/{slug}/move` (`StorageController@move`)
Checked at: `/physicalobject/nwu-demo-box/move`

Views: `packages/ahg-storage-manage/resources/views/move.blade.php`

Forms:

- form 0: `POST /physicalobject/nwu-demo-box/move` -> `StorageController@moveStore` (action)

### Fields

**(no section heading)**

- [x] Move to (`to_location_id`, select, options: `$locations` = new StorageLocationService; 4 on screen) : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_move_records_a_move_and_remove_from_storage
- [x] Remove from storage - the object leaves storage entirely rather than moving to another location (`remove_from_storage`, checkbox) : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_move_records_a_move_and_remove_from_storage
- [x] Note (`note`, textarea) : C saved by this form | R shown after save - test: PhysicalObjectCrudTickTest::test_move_records_a_move_and_remove_from_storage

### Buttons and links

- [x] Record move (`POST /physicalobject/{slug}/move`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: PhysicalObjectCrudTickTest::test_move_records_a_move_and_remove_from_storage
- [x] Gallery Store (`/storagelocation/gallery-store`) : does what it says; result checked (opens the right page/record) - test: PhysicalObjectCrudTickTest::test_move_records_a_move_and_remove_from_storage
- [x] Cancel (`/physicalobject/nwu-demo-box`) : does what it says; result checked (returns without saving) - test: PhysicalObjectCrudTickTest::test_move_records_a_move_and_remove_from_storage

## S9. Add storage location

Route: `GET storagelocation/add` (`StorageLocationController@create`)
Checked at: `/storagelocation/add`

Views: `packages/ahg-storage-manage/resources/views/storage-location/edit.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_path.blade.php`

Forms:

- form 0: `POST /storagelocation/add` -> `StorageLocationController@store` (create)

### Fields

**(no section heading)**

- [x] Name (`name`, text, required) : C saved on create | R shown on record page - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them
- [x] Location type (`location_type`, select, required, options: `$types` = $this->service->types(); 10 on screen) : C saved on create | R shown on record page - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them
- [x] Parent location (`parent_id`, select, options: `$parents` = $this->service->getLocations(); 4 on screen) : C saved on create | R shown on record page - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them
- [x] Description (`description`, textarea) : C saved on create | R shown on record page - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them
- [x] Capacity (`capacity_value`, number) : C saved on create | R shown on record page - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them
- [x] Capacity unit (`capacity_unit`, select, options: term taxonomy (`$units`); 7 on screen) : C saved on create | R shown on record page - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them
- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them

### Buttons and links

- [x] Add location (`POST /storagelocation/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them
- [x] Cancel (`/storagelocation/browse`) : does what it says; result checked (returns without saving) - test: StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them

## S10. Storage locations

Route: `GET storagelocation/browse` (`StorageLocationController@browse`)
Checked at: `/storagelocation/browse`

Views: `packages/ahg-storage-manage/resources/views/storage-location/browse.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_tree.blade.php`

Forms:

- form 0: `GET /storagelocation/browse` -> `StorageLocationController@browse` (filter)

### Fields

**Search**

- [x] Search locations (`search`, search) : applies | clears | combined - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Location type (`type`, select, options: `$types` = $this->service->types(); 10 on screen) : applies | clears | combined - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links

### Buttons and links

- [x] Add location (`/storagelocation/add`) : does what it says; result checked (empty create form opens (with any preset context)) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Scan (`/admin/storage/scan`) : does what it says; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Search (`GET /storagelocation/browse`) : does what it says; result checked (list or results update to match the inputs) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Gallery Store (`/storagelocation/gallery-store`) : does what it says; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Shelf 1 (`/storagelocation/shelf-1`) : does what it says; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Main Hall (`/storagelocation/main-hall`) : does what it says; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Row links x3 (`storagelocation/{slug}`, e.g. `/storagelocation/gallery-store`) : each opens the right record; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Row links x3 (`storagelocation/{slug}/edit`, e.g. `/storagelocation/gallery-store/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links
- [x] Row links x3 (`storagelocation/{slug}/delete`, e.g. `/storagelocation/gallery-store/delete`) : each opens the right record; result checked (confirmation screen opens for this record) - test: StorageLocationCrudTickTest::test_browse_search_type_filter_and_row_links

## S11. Gallery Store

Route: `GET storagelocation/{slug}` (`StorageLocationController@show`)
Checked at: `/storagelocation/gallery-store`

Views: `packages/ahg-storage-manage/resources/views/storage-location/show.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_path.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_tree.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_list.blade.php`

Forms:

- form 0: `POST /storagelocation/gallery-store/move-objects` -> `StorageLocationController@moveObjects` (action)

### Fields

**Objects here 1**

- [x] Select all (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - live check 2026-12-08 dev (ticking Select all ticks every row, unticking clears them; it has no name on purpose, it is a script helper)
- [x] NWU demo box (`object_ids[]`, checkbox, choices: NWU demo box) : C saved by this form | R shown after save - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Move selected to (`to_location_id`, select, options: `$locations` = $this->service->getLocations(); 3 on screen) : C saved by this form | R shown after save - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Note (`note`, text) : C saved by this form | R shown after save - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Remove from storage (`remove_from_storage`, checkbox) : C saved by this form | R shown after save - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `q` (input, `show.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected

### Buttons and links

- [x] Print label (`/admin/storage/location-labels?ids%5B0%5D=1`) : does what it says; result checked (print view opens with the right records) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Labels for this and the places in it (`/admin/storage/location-labels?ids%5B0%5D=1&children=1`) : does what it says; result checked (print view opens with the right records) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Scan (`/admin/storage/scan`) : does what it says; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] « Back to storage locations (`/storagelocation/browse`) : does what it says; result checked (returns without saving) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Move selected (`POST /storagelocation/{slug}/move-objects`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Add child location (`/storagelocation/add?parent_id=1`) : does what it says; result checked (empty create form opens (with any preset context)) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected; StorageLocationCrudTickTest::test_add_saves_every_field_and_the_page_shows_them (parent preset)
- [x] Edit (`/storagelocation/gallery-store/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Delete (`/storagelocation/gallery-store/delete`) : does what it says; result checked (confirmation screen opens for this record) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Shelf 1 (`/storagelocation/shelf-1`) : does what it says; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Row links (`/storagelocation/shelf-1`) : does what it says; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected
- [x] Row links (`/storagelocation/shelf-1/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: StorageLocationCrudTickTest::test_show_page_buttons_and_move_selected

## S12. Delete storage location

Route: `GET storagelocation/{slug}/delete` (`StorageLocationController@confirmDelete`)
Checked at: `/storagelocation/gallery-store/delete`

Views: `packages/ahg-storage-manage/resources/views/storage-location/delete.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_path.blade.php`

### Buttons and links

- [x] Shelf 1 (`/storagelocation/shelf-1`) : does what it says; result checked (opens the right page/record) - test: StorageLocationCrudTickTest::test_delete_is_refused_with_children_and_works_for_a_leaf
- [x] Back (`/storagelocation/gallery-store`) : does what it says; result checked (returns without saving) - test: StorageLocationCrudTickTest::test_delete_is_refused_with_children_and_works_for_a_leaf

## S13. Edit storage location

Route: `GET storagelocation/{slug}/edit` (`StorageLocationController@edit`)
Checked at: `/storagelocation/gallery-store/edit`

Views: `packages/ahg-storage-manage/resources/views/storage-location/edit.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_path.blade.php`

Forms:

- form 0: `POST /storagelocation/gallery-store/edit` -> `StorageLocationController@update` (edit)

### Fields

**(no section heading)**

- [x] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Location type (`location_type`, select, required, options: `$types` = $this->service->types(); 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Parent location (`parent_id`, select, options: `$parents` = array_values(array_filter(; 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears, StorageLocationCrudTickTest::test_edit_parent_picker_leaves_out_its_own_subtree
- [x] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Capacity (`capacity_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Capacity unit (`capacity_unit`, select, options: term taxonomy (`$units`); 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears

### Buttons and links

- [x] Save changes (`POST /storagelocation/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Cancel (`/storagelocation/gallery-store`) : does what it says; result checked (returns without saving) - test: StorageLocationCrudTickTest::test_edit_reloads_changes_keeps_and_clears

## S14. Add strongroom

Route: `GET strongroom/add` (`StrongroomController@create`)
Checked at: `/strongroom/add`

Views: `packages/ahg-storage-manage/resources/views/strongroom/edit.blade.php`

Forms:

- form 0: `POST /strongroom/add` -> `StrongroomController@store` (create)

### Fields

**(no section heading)**

- [x] Name (`name`, text, required) : C saved on create | R shown on record page - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them
- [x] Location (`location_description`, textarea) : C saved on create | R shown on record page - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them
- [x] Capacity (`capacity_value`, number) : C saved on create | R shown on record page - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them
- [x] Unit (`capacity_unit`, select, options: hardcoded class constant (`StrongroomService::CAPACITY_UNITS`); 4 on screen) : C saved on create | R shown on record page - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them, StrongroomCrudTickTest::test_capacity_units_come_from_the_dropdown_manager (options now from Dropdown Manager `strongroom_capacity_unit`)
- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them

### Buttons and links

- [x] Create strongroom (`POST /strongroom/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them
- [x] Cancel (`/strongroom/browse`) : does what it says; result checked (returns without saving) - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them

## S15. Strongrooms

Route: `GET strongroom/browse` (`StrongroomController@browse`)
Checked at: `/strongroom/browse`

Views: `packages/ahg-storage-manage/resources/views/strongroom/browse.blade.php`

Forms:

- form 0: `GET /strongroom/browse` -> `StrongroomController@browse` (filter)

### Fields

**(no section heading)**

- [x] Search strongrooms (placeholder only, no label) (`q`, search) : applies | clears | combined - test: StrongroomCrudTickTest::test_browse_search_and_row_links

### Buttons and links

- [x] Add strongroom (`/strongroom/add`) : does what it says; result checked (empty create form opens (with any preset context)) - test: StrongroomCrudTickTest::test_browse_search_and_row_links
- [x] Search (`GET /strongroom/browse`) : does what it says; result checked (list or results update to match the inputs) - test: StrongroomCrudTickTest::test_browse_search_and_row_links
- [x] Row links x2 (`strongroom/{slug}`, e.g. `/strongroom/qa-seed-strongroom-a-paper-records`) : each opens the right record; result checked (opens the right page/record) - test: StrongroomCrudTickTest::test_browse_search_and_row_links

## S16. QA seed Strongroom A - Paper records

Route: `GET strongroom/{slug}` (`StrongroomController@show`)
Checked at: `/strongroom/qa-seed-strongroom-a-paper-records`

Views: `packages/ahg-storage-manage/resources/views/strongroom/show.blade.php`

### Buttons and links

- [x] « Back to strongrooms (`/strongroom/browse`) : does what it says; result checked (returns without saving) - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them
- [x] Edit (`/strongroom/qa-seed-strongroom-a-paper-records/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them
- [x] Delete (`/strongroom/qa-seed-strongroom-a-paper-records/delete`) : does what it says; result checked (confirmation screen opens for this record) - test: StrongroomCrudTickTest::test_create_saves_every_field_and_the_page_shows_them
- [x] Row links x3 (`physicalobject/{slug}`, e.g. `/physicalobject/qa-seed-box-001-mabaso-correspondence`) : each opens the right record; result checked (opens the right page/record) - test: StrongroomCrudTickTest::test_occupant_links_and_delete_blocked_then_allowed

## S17. Delete strongroom

Route: `GET strongroom/{slug}/delete` (`StrongroomController@confirmDelete`)
Checked at: `/strongroom/qa-seed-strongroom-a-paper-records/delete`

Views: `packages/ahg-storage-manage/resources/views/strongroom/delete.blade.php`

### Buttons and links

- [x] Back to strongroom (`/strongroom/qa-seed-strongroom-a-paper-records`) : does what it says; result checked (returns without saving) - test: StrongroomCrudTickTest::test_occupant_links_and_delete_blocked_then_allowed

## S18. Edit QA seed Strongroom A - Paper records

Route: `GET strongroom/{slug}/edit` (`StrongroomController@edit`)
Checked at: `/strongroom/qa-seed-strongroom-a-paper-records/edit`

Views: `packages/ahg-storage-manage/resources/views/strongroom/edit.blade.php`

Forms:

- form 0: `POST /strongroom/qa-seed-strongroom-a-paper-records/edit` -> `StrongroomController@update` (edit)

### Fields

**(no section heading)**

- [x] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: StrongroomCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Location (`location_description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StrongroomCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Capacity (`capacity_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StrongroomCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Unit (`capacity_unit`, select, options: hardcoded class constant (`StrongroomService::CAPACITY_UNITS`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StrongroomCrudTickTest::test_edit_reloads_changes_keeps_and_clears, StrongroomCrudTickTest::test_capacity_units_come_from_the_dropdown_manager (D: the select has no empty choice, a strongroom always has a unit; options from Dropdown Manager `strongroom_capacity_unit`)
- [x] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: StrongroomCrudTickTest::test_edit_reloads_changes_keeps_and_clears

### Buttons and links

- [x] Save changes (`POST /strongroom/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: StrongroomCrudTickTest::test_edit_reloads_changes_keeps_and_clears
- [x] Cancel (`/strongroom/qa-seed-strongroom-a-paper-records`) : does what it says; result checked (returns without saving) - test: StrongroomCrudTickTest::test_edit_reloads_changes_keeps_and_clears

## Flags

- [x] S14 `strongroom/add`: hardcoded option list for `capacity_unit` (hardcoded class constant (`StrongroomService::CAPACITY_UNITS`)) - FIXED: units now come from the Dropdown Manager taxonomy `strongroom_capacity_unit` (seeded with the four old codes; the constant is only the fallback) - test: StrongroomCrudTickTest::test_capacity_units_come_from_the_dropdown_manager
- [x] S18 `strongroom/{slug}/edit`: hardcoded option list for `capacity_unit` (hardcoded class constant (`StrongroomService::CAPACITY_UNITS`)) - FIXED: units now come from the Dropdown Manager taxonomy `strongroom_capacity_unit` (seeded with the four old codes; the constant is only the fallback) - test: StrongroomCrudTickTest::test_capacity_units_come_from_the_dropdown_manager

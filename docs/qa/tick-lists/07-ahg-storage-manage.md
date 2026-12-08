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

- [ ] `GET` physicalobject/autocomplete - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` physicalobject/holdingsReportExport - export or download : returns the right data for the calling screen
- [ ] `GET` storagelocation/api/locations - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` storagelocation/api/search - AJAX/JSON lookup (crawl: HTTP 422, application/json) : returns the right data for the calling screen
- [ ] `GET` storagelocation/api/tree - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen

## S1. Create physical storage

Route: `GET physicalobject/add` (`StorageController@create`)
Checked at: `/physicalobject/add`

Views: `packages/ahg-storage-manage/resources/views/edit.blade.php`, `packages/ahg-storage-manage/resources/views/_location-pickers.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /physicalobject/add` -> `StorageController@store` (create)

### Fields

**Basic Information**

- [ ] Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Type (`type_id`, select, options: `$typeChoices` = $this->service->getFormChoices(); 11 on screen) : C saved on create | R shown on record page
- [ ] Location (legacy) (`location`, text) : C saved on create | R shown on record page

**Location Details**

- [ ] Building (`building`, text, datalist 0 options) : C saved on create | R shown on record page
- [ ] Floor (`floor`, text, datalist 0 options) : C saved on create | R shown on record page
- [ ] Room (`room`, text, datalist 2 options) : C saved on create | R shown on record page
- [ ] Aisle (`aisle`, text, datalist 0 options) : C saved on create | R shown on record page
- [ ] Bay (`bay`, text, datalist 0 options) : C saved on create | R shown on record page
- [ ] Rack (`rack`, text, datalist 0 options) : C saved on create | R shown on record page
- [ ] Shelf (`shelf`, text, datalist 0 options) : C saved on create | R shown on record page
- [ ] Position (`position`, text) : C saved on create | R shown on record page
- [ ] Barcode (`barcode`, text) : C saved on create | R shown on record page
- [ ] Reference Code (`reference_code`, text) : C saved on create | R shown on record page

**Dimensions (cm)**

- [ ] Width (`width`, number) : C saved on create | R shown on record page
- [ ] Height (`height`, number) : C saved on create | R shown on record page
- [ ] Depth (`depth`, number) : C saved on create | R shown on record page

**Capacity Tracking**

- [ ] Total Capacity (`total_capacity`, number) : C saved on create | R shown on record page
- [ ] Used Capacity (`used_capacity`, number) : C saved on create | R shown on record page
- [ ] Capacity Unit (`capacity_unit`, select, options: Dropdown Manager (`storage_capacity_unit`); 7 on screen) : C saved on create | R shown on record page
- [ ] Total Linear Metres (`total_linear_metres`, number) : C saved on create | R shown on record page
- [ ] Used Linear Metres (`used_linear_metres`, number) : C saved on create | R shown on record page

**Status**

- [ ] Status (`status`, select, options: Dropdown Manager (`storage_status`); 4 on screen) : C saved on create | R shown on record page

**Environmental**

- [ ] Climate Controlled (`climate_controlled`, hidden, value=0) : carried through on save with the right value
- [ ] Climate Controlled (`climate_controlled`, checkbox) : C saved on create | R shown on record page
- [ ] Temp Min (°C) (`temperature_min`, number) : C saved on create | R shown on record page
- [ ] Temp Max (°C) (`temperature_max`, number) : C saved on create | R shown on record page
- [ ] Humidity Min (%) (`humidity_min`, number) : C saved on create | R shown on record page
- [ ] Humidity Max (%) (`humidity_max`, number) : C saved on create | R shown on record page

**Security**

- [ ] Security Level (`security_level`, select, options: Dropdown Manager (`storage_security_level`); 6 on screen) : C saved on create | R shown on record page
- [ ] Access Restrictions (`access_restrictions`, textarea) : C saved on create | R shown on record page

**Notes**

- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page

### Buttons and links

- [ ] Cancel (`/physicalobject/browse`) : does what it says; result checked (returns without saving)
- [ ] Create (`POST /physicalobject/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Browse physical objects (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record)

## S2. Physical storage

Route: `GET physicalobject/box-list` (`StorageController@boxList`)
Checked at: `/physicalobject/box-list`

Views: `packages/ahg-storage-manage/resources/views/box-list.blade.php`

### Buttons and links

- [ ] Close (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record)

## S3. Browse Physical storage

Route: `GET physicalobject/browse` (`StorageController@browse`)
Checked at: `/physicalobject/browse`

Views: `packages/ahg-storage-manage/resources/views/browse.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- form 0 #inline-search: `GET /physicalobject/browse` -> `StorageController@browse` (filter)

### Fields

**(no section heading)**

- [ ] Search physical storage (`subquery`, search) : applies | clears | combined

### Buttons and links

- [ ] Search (`GET /physicalobject/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Name (`/physicalobject/browse?sort=alphabetic&sortDir=desc`) : does what it says; result checked (opens the right page/record)
- [ ] Location (`/physicalobject/browse?sort=location&sortDir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Add new (`/physicalobject/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Export storage report (`/physicalobject/holdingsReportExport`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Storage locations (`/storagelocation/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x5 (`physicalobject/{slug}`, e.g. `/physicalobject/nwu-demo-box`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links (`/storagelocation/gallery-store`) : does what it says; result checked (opens the right page/record)

## S4. Mineral Current

Route: `GET physicalobject/link-to/{slug}` (`StorageController@linkTo`)
Checked at: `/physicalobject/link-to/mineral-current`

Views: `packages/ahg-storage-manage/resources/views/link-to.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /physicalobject/unlink/1275541` -> `StorageController@unlink` (action)
- forms x2 (one per row, first is form 1): `POST /physicalobject/link-to/{slug}` -> `StorageController@linkToStore` (action)

### Fields

**Link existing container**

- [ ] (no label) (`action`, hidden, value=link_existing) : carried through on save with the right value
- [ ] Container (fills hidden `action`, autocomplete) : C saved by this form | R shown after save
- [ ] Container (`physical_object_id`, hidden, value="") : carried through on save with the right value

**Or, create a new container**

- [ ] (no label) (`action`, hidden, value=create_new) : carried through on save with the right value
- [ ] Container name (`name`, text, required) [collapsed section] : C saved by this form | R shown after save
- [ ] Type (`type_id`, select, options: term taxonomy 18 (`$containerTypes`); 11 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Barcode (`barcode`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Building (`building`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Floor (`floor`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Room (`room`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Aisle (`aisle`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Bay (`bay`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Rack (`rack`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Shelf (`shelf`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Position (`position`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Location (text) (`location`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Security level (`security_level`, select, options: Dropdown Manager (`storage_security_level`); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Total capacity (`total_capacity`, number) [collapsed section] : C saved by this form | R shown after save
- [ ] Unit (`capacity_unit`, select, options: Dropdown Manager (`storage_capacity_unit`); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Climate controlled (`climate_controlled`, checkbox) [collapsed section] : C saved by this form | R shown after save

### Buttons and links

- [ ] Unlink (`POST /physicalobject/unlink/{relationId}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Link existing container (`data-bs-toggle=collapse data-bs-target=#linkExisting`) : does what it says; result checked (section expands and collapses)
- [ ] Link (`POST /physicalobject/link-to/{slug}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Or, create a new container (`data-bs-toggle=collapse data-bs-target=#createNew`) : does what it says; result checked (section expands and collapses)
- [ ] Create & Link (`POST /physicalobject/link-to/{slug}`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Row links (`/physicalobject/nwu-demo-box`) : does what it says; result checked (opens the right page/record)
- [ ] Row links (`/physicalobject/nwu-demo-box/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Back to record (`/mineral-current`) : does what it says; result checked (returns without saving)

## S5. NWU demo box

Route: `GET physicalobject/{slug}` (`StorageController@show`)
Checked at: `/physicalobject/nwu-demo-box`

Views: `packages/ahg-storage-manage/resources/views/show.blade.php`, `packages/ahg-ric/resources/views/_view-switch.blade.php`, `packages/ahg-ric/resources/views/_ric-view-storage.blade.php`, `packages/ahg-ric/resources/views/components/type-pill.blade.php`, `packages/ahg-ric/resources/views/_graph-explorer-link.blade.php`, `packages/ahg-core/resources/views/_translation-links.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /ric-api/view-mode` -> `RicController@setViewMode` (action)

### Fields

**(no section heading)**

- [ ] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`entity_type`, hidden, value=storage, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`object_id`, hidden, value=1275540, x2, one per row/form) : carried through on save with the right value

### Buttons and links

- [ ] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Print (`/physicalobject/box-list?slug=nwu-demo-box`) : does what it says; result checked (print view opens with the right records)
- [ ] Print label (`/admin/storage/containers/labels?ids%5B0%5D=1275540`) : does what it says; result checked (print view opens with the right records)
- [ ] Scan (`/admin/storage/scan`) : does what it says; result checked (opens the right page/record)
- [ ] Browse storage locations (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Related resources 2 (`data-bs-toggle=collapse data-bs-target=#relatedResourcesCollapse`) : does what it says; result checked (section expands and collapses)
- [ ] Browse (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Physical storage (`/physicalobject/nwu-demo-box/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Gallery Store (`/storagelocation/gallery-store`) : does what it says; result checked (opens the right page/record)
- [ ] Edit (`/physicalobject/nwu-demo-box/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Move (`/physicalobject/nwu-demo-box/move`) : does what it says; result checked (opens the right page/record)
- [ ] Delete (`/physicalobject/nwu-demo-box/delete`) : does what it says; result checked (confirmation screen opens for this record)
- [ ] Mineral Current (`/mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] Silent Dialogue (`/silent-dialogue`) : does what it says; result checked (opens the right page/record)

## S6. physicalobject/{slug}/delete

Route: `GET physicalobject/{slug}/delete` (`StorageController@confirmDelete`)
Checked at: `/physicalobject/nwu-demo-box/delete`

Views: `packages/ahg-storage-manage/resources/views/delete.blade.php`

Forms:

- form 0: `DELETE /physicalobject/nwu-demo-box/delete` -> `StorageController@destroy` (delete)

### Buttons and links

- [ ] Delete (`DELETE /physicalobject/{slug}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Mineral Current (`/mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] Silent Dialogue (`/silent-dialogue`) : does what it says; result checked (opens the right page/record)
- [ ] Cancel (`/physicalobject/nwu-demo-box`) : does what it says; result checked (returns without saving)

## S7. Edit physical storage

Route: `GET physicalobject/{slug}/edit` (`StorageController@edit`)
Checked at: `/physicalobject/nwu-demo-box/edit`

Views: `packages/ahg-storage-manage/resources/views/edit.blade.php`, `packages/ahg-storage-manage/resources/views/_location-pickers.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /physicalobject/nwu-demo-box/edit` -> `StorageController@update` (edit)

### Fields

**Basic Information**

- [ ] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Type (`type_id`, select, options: `$typeChoices` = $this->service->getFormChoices(); 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Location (legacy) (`location`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Location Details**

- [ ] Building (`building`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Floor (`floor`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Room (`room`, text, datalist 2 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Aisle (`aisle`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Bay (`bay`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Rack (`rack`, text, datalist 0 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Shelf (`shelf`, text, datalist 1 options) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Position (`position`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Barcode (`barcode`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Reference Code (`reference_code`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Dimensions (cm)**

- [ ] Width (`width`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Height (`height`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Depth (`depth`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Capacity Tracking**

- [ ] Total Capacity (`total_capacity`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Used Capacity (`used_capacity`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Capacity Unit (`capacity_unit`, select, options: Dropdown Manager (`storage_capacity_unit`); 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Total Linear Metres (`total_linear_metres`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Used Linear Metres (`used_linear_metres`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Status**

- [ ] Status (`status`, select, options: Dropdown Manager (`storage_status`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Environmental**

- [ ] Climate Controlled (`climate_controlled`, hidden, value=0) : carried through on save with the right value
- [ ] Climate Controlled (`climate_controlled`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Temp Min (°C) (`temperature_min`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Temp Max (°C) (`temperature_max`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Humidity Min (%) (`humidity_min`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Humidity Max (%) (`humidity_max`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Security**

- [ ] Security Level (`security_level`, select, options: Dropdown Manager (`storage_security_level`); 6 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Access Restrictions (`access_restrictions`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Notes**

- [ ] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

### Buttons and links

- [ ] Save (`POST /physicalobject/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Browse physical objects (`/physicalobject/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Cancel (`/physicalobject/nwu-demo-box`) : does what it says; result checked (returns without saving)

## S8. Move: NWU demo box

Route: `GET physicalobject/{slug}/move` (`StorageController@move`)
Checked at: `/physicalobject/nwu-demo-box/move`

Views: `packages/ahg-storage-manage/resources/views/move.blade.php`

Forms:

- form 0: `POST /physicalobject/nwu-demo-box/move` -> `StorageController@moveStore` (action)

### Fields

**(no section heading)**

- [ ] Move to (`to_location_id`, select, options: `$locations` = new StorageLocationService; 4 on screen) : C saved by this form | R shown after save
- [ ] Remove from storage - the object leaves storage entirely rather than moving to another location (`remove_from_storage`, checkbox) : C saved by this form | R shown after save
- [ ] Note (`note`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Record move (`POST /physicalobject/{slug}/move`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Gallery Store (`/storagelocation/gallery-store`) : does what it says; result checked (opens the right page/record)
- [ ] Cancel (`/physicalobject/nwu-demo-box`) : does what it says; result checked (returns without saving)

## S9. Add storage location

Route: `GET storagelocation/add` (`StorageLocationController@create`)
Checked at: `/storagelocation/add`

Views: `packages/ahg-storage-manage/resources/views/storage-location/edit.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_path.blade.php`

Forms:

- form 0: `POST /storagelocation/add` -> `StorageLocationController@store` (create)

### Fields

**(no section heading)**

- [ ] Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Location type (`location_type`, select, required, options: `$types` = $this->service->types(); 10 on screen) : C saved on create | R shown on record page
- [ ] Parent location (`parent_id`, select, options: `$parents` = $this->service->getLocations(); 4 on screen) : C saved on create | R shown on record page
- [ ] Description (`description`, textarea) : C saved on create | R shown on record page
- [ ] Capacity (`capacity_value`, number) : C saved on create | R shown on record page
- [ ] Capacity unit (`capacity_unit`, select, options: term taxonomy (`$units`); 7 on screen) : C saved on create | R shown on record page
- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page

### Buttons and links

- [ ] Add location (`POST /storagelocation/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/storagelocation/browse`) : does what it says; result checked (returns without saving)

## S10. Storage locations

Route: `GET storagelocation/browse` (`StorageLocationController@browse`)
Checked at: `/storagelocation/browse`

Views: `packages/ahg-storage-manage/resources/views/storage-location/browse.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_tree.blade.php`

Forms:

- form 0: `GET /storagelocation/browse` -> `StorageLocationController@browse` (filter)

### Fields

**Search**

- [ ] Search locations (`search`, search) : applies | clears | combined
- [ ] Location type (`type`, select, options: `$types` = $this->service->types(); 10 on screen) : applies | clears | combined

### Buttons and links

- [ ] Add location (`/storagelocation/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Scan (`/admin/storage/scan`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET /storagelocation/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Gallery Store (`/storagelocation/gallery-store`) : does what it says; result checked (opens the right page/record)
- [ ] Shelf 1 (`/storagelocation/shelf-1`) : does what it says; result checked (opens the right page/record)
- [ ] Main Hall (`/storagelocation/main-hall`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x3 (`storagelocation/{slug}`, e.g. `/storagelocation/gallery-store`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x3 (`storagelocation/{slug}/edit`, e.g. `/storagelocation/gallery-store/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)
- [ ] Row links x3 (`storagelocation/{slug}/delete`, e.g. `/storagelocation/gallery-store/delete`) : each opens the right record; result checked (confirmation screen opens for this record)

## S11. Gallery Store

Route: `GET storagelocation/{slug}` (`StorageLocationController@show`)
Checked at: `/storagelocation/gallery-store`

Views: `packages/ahg-storage-manage/resources/views/storage-location/show.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_path.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_tree.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_list.blade.php`

Forms:

- form 0: `POST /storagelocation/gallery-store/move-objects` -> `StorageLocationController@moveObjects` (action)

### Fields

**Objects here 1**

- [ ] Select all (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save
- [ ] NWU demo box (`object_ids[]`, checkbox, choices: NWU demo box) : C saved by this form | R shown after save
- [ ] Move selected to (`to_location_id`, select, options: `$locations` = $this->service->getLocations(); 3 on screen) : C saved by this form | R shown after save
- [ ] Note (`note`, text) : C saved by this form | R shown after save
- [ ] Remove from storage (`remove_from_storage`, checkbox) : C saved by this form | R shown after save

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `q` (input, `show.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Print label (`/admin/storage/location-labels?ids%5B0%5D=1`) : does what it says; result checked (print view opens with the right records)
- [ ] Labels for this and the places in it (`/admin/storage/location-labels?ids%5B0%5D=1&children=1`) : does what it says; result checked (print view opens with the right records)
- [ ] Scan (`/admin/storage/scan`) : does what it says; result checked (opens the right page/record)
- [ ] « Back to storage locations (`/storagelocation/browse`) : does what it says; result checked (returns without saving)
- [ ] Move selected (`POST /storagelocation/{slug}/move-objects`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Add child location (`/storagelocation/add?parent_id=1`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Edit (`/storagelocation/gallery-store/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Delete (`/storagelocation/gallery-store/delete`) : does what it says; result checked (confirmation screen opens for this record)
- [ ] Shelf 1 (`/storagelocation/shelf-1`) : does what it says; result checked (opens the right page/record)
- [ ] Row links (`/storagelocation/shelf-1`) : does what it says; result checked (opens the right page/record)
- [ ] Row links (`/storagelocation/shelf-1/edit`) : does what it says; result checked (edit form opens for this record with stored values)

## S12. Delete storage location

Route: `GET storagelocation/{slug}/delete` (`StorageLocationController@confirmDelete`)
Checked at: `/storagelocation/gallery-store/delete`

Views: `packages/ahg-storage-manage/resources/views/storage-location/delete.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_path.blade.php`

### Buttons and links

- [ ] Shelf 1 (`/storagelocation/shelf-1`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/storagelocation/gallery-store`) : does what it says; result checked (returns without saving)

## S13. Edit storage location

Route: `GET storagelocation/{slug}/edit` (`StorageLocationController@edit`)
Checked at: `/storagelocation/gallery-store/edit`

Views: `packages/ahg-storage-manage/resources/views/storage-location/edit.blade.php`, `packages/ahg-storage-manage/resources/views/storage-location/_path.blade.php`

Forms:

- form 0: `POST /storagelocation/gallery-store/edit` -> `StorageLocationController@update` (edit)

### Fields

**(no section heading)**

- [ ] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Location type (`location_type`, select, required, options: `$types` = $this->service->types(); 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Parent location (`parent_id`, select, options: `$parents` = array_values(array_filter(; 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Capacity (`capacity_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Capacity unit (`capacity_unit`, select, options: term taxonomy (`$units`); 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

### Buttons and links

- [ ] Save changes (`POST /storagelocation/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/storagelocation/gallery-store`) : does what it says; result checked (returns without saving)

## S14. Add strongroom

Route: `GET strongroom/add` (`StrongroomController@create`)
Checked at: `/strongroom/add`

Views: `packages/ahg-storage-manage/resources/views/strongroom/edit.blade.php`

Forms:

- form 0: `POST /strongroom/add` -> `StrongroomController@store` (create)

### Fields

**(no section heading)**

- [ ] Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Location (`location_description`, textarea) : C saved on create | R shown on record page
- [ ] Capacity (`capacity_value`, number) : C saved on create | R shown on record page
- [ ] Unit (`capacity_unit`, select, options: hardcoded class constant (`StrongroomService::CAPACITY_UNITS`); 4 on screen) : C saved on create | R shown on record page
- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page

### Buttons and links

- [ ] Create strongroom (`POST /strongroom/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/strongroom/browse`) : does what it says; result checked (returns without saving)

## S15. Strongrooms

Route: `GET strongroom/browse` (`StrongroomController@browse`)
Checked at: `/strongroom/browse`

Views: `packages/ahg-storage-manage/resources/views/strongroom/browse.blade.php`

Forms:

- form 0: `GET /strongroom/browse` -> `StrongroomController@browse` (filter)

### Fields

**(no section heading)**

- [ ] Search strongrooms (placeholder only, no label) (`q`, search) : applies | clears | combined

### Buttons and links

- [ ] Add strongroom (`/strongroom/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Search (`GET /strongroom/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Row links x2 (`strongroom/{slug}`, e.g. `/strongroom/qa-seed-strongroom-a-paper-records`) : each opens the right record; result checked (opens the right page/record)

## S16. QA seed Strongroom A - Paper records

Route: `GET strongroom/{slug}` (`StrongroomController@show`)
Checked at: `/strongroom/qa-seed-strongroom-a-paper-records`

Views: `packages/ahg-storage-manage/resources/views/strongroom/show.blade.php`

### Buttons and links

- [ ] « Back to strongrooms (`/strongroom/browse`) : does what it says; result checked (returns without saving)
- [ ] Edit (`/strongroom/qa-seed-strongroom-a-paper-records/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Delete (`/strongroom/qa-seed-strongroom-a-paper-records/delete`) : does what it says; result checked (confirmation screen opens for this record)
- [ ] Row links x3 (`physicalobject/{slug}`, e.g. `/physicalobject/qa-seed-box-001-mabaso-correspondence`) : each opens the right record; result checked (opens the right page/record)

## S17. Delete strongroom

Route: `GET strongroom/{slug}/delete` (`StrongroomController@confirmDelete`)
Checked at: `/strongroom/qa-seed-strongroom-a-paper-records/delete`

Views: `packages/ahg-storage-manage/resources/views/strongroom/delete.blade.php`

### Buttons and links

- [ ] Back to strongroom (`/strongroom/qa-seed-strongroom-a-paper-records`) : does what it says; result checked (returns without saving)

## S18. Edit QA seed Strongroom A - Paper records

Route: `GET strongroom/{slug}/edit` (`StrongroomController@edit`)
Checked at: `/strongroom/qa-seed-strongroom-a-paper-records/edit`

Views: `packages/ahg-storage-manage/resources/views/strongroom/edit.blade.php`

Forms:

- form 0: `POST /strongroom/qa-seed-strongroom-a-paper-records/edit` -> `StrongroomController@update` (edit)

### Fields

**(no section heading)**

- [ ] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Location (`location_description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Capacity (`capacity_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Unit (`capacity_unit`, select, options: hardcoded class constant (`StrongroomService::CAPACITY_UNITS`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

### Buttons and links

- [ ] Save changes (`POST /strongroom/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/strongroom/qa-seed-strongroom-a-paper-records`) : does what it says; result checked (returns without saving)

## Flags

- [ ] S14 `strongroom/add`: hardcoded option list for `capacity_unit` (hardcoded class constant (`StrongroomService::CAPACITY_UNITS`))
- [ ] S18 `strongroom/{slug}/edit`: hardcoded option list for `capacity_unit` (hardcoded class constant (`StrongroomService::CAPACITY_UNITS`))

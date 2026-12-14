# 08 - ahg-label: CRUD tick list

Scope: Labels and barcodes: label templates, containers, location labels, scan page. Includes the barcode assign and barcode scan screens in ahg-spectrum.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: label template 1, container 1275540, artwork `mineral-current` for the barcode assign screen (`?slug=mineral-current`).

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `admin/label/templates` | `/admin/label/templates` | 200 | Label Templates |
| S2 | `admin/label/templates/new` | `/admin/label/templates/new` | 200 | New Label Template |
| S3 | `admin/label/templates/{id}/edit` | `/admin/label/templates/1/edit` | 200 | Edit Label Template |
| S4 | `admin/spectrum/barcode/assign` | `/admin/spectrum/barcode/assign?slug=mineral-current` | 200 | Assign a barcode |
| S5 | `admin/spectrum/barcode/scan` | `/admin/spectrum/barcode/scan` | 200 -> /admin/storage/scan | Scan |
| S6 | `admin/storage/container/{id}` | `/admin/storage/container/1275540` | 200 | NWU demo box |
| S7 | `admin/storage/containers` | `/admin/storage/containers` | 200 | Storage containers |
| S8 | `admin/storage/scan` | `/admin/storage/scan` | 200 | Scan |
| S9 | `label/{slug}` | `/label/mineral-current` | 200 | Print Labels: Mineral Current |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET|POST` admin/storage/containers/labels - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_containers_list_show_and_labels
- [x] `GET` admin/storage/location-labels - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_containers_list_show_and_labels

## S1. admin/label/templates

Route: `GET admin/label/templates` (`LabelTemplateController@index`)
Checked at: `/admin/label/templates`

Views: `packages/ahg-label/resources/views/templates/index.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

Forms:

- form 0: `DELETE /admin/label/templates/1` -> `LabelTemplateController@destroy` (delete)

### Buttons and links

- [x] New template (`/admin/label/templates/new`) : does what it says; result checked (empty create form opens (with any preset context)) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Delete (`DELETE /admin/label/templates/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_update_default_and_delete
- [x] Row links (`/admin/label/templates/1/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it

## S2. admin/label/templates/new

Route: `GET admin/label/templates/new` (`LabelTemplateController@create`)
Checked at: `/admin/label/templates/new`

Views: `packages/ahg-label/resources/views/templates/edit.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

Forms:

- form 0: `POST /admin/label/templates` -> `LabelTemplateController@store` (create)

### Fields

**New label template**

- [x] Name (`name`, text, required) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Page size (`page_size`, select, options: hardcoded class constant (`LabelTemplate::PAGE_SIZES`); 2 on screen) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it; packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_update_default_and_delete; packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_option_labels_come_from_the_dropdown_manager
- [x] Columns (`columns`, number) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Rows (`rows`, number) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Label width (mm) (`label_width_mm`, number) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Label height (mm) (`label_height_mm`, number) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Page margin (mm) (`margin_mm`, number) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Gutter (mm) (`gutter_mm`, number) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Font size (pt) (`font_size_pt`, number) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Title (`show_title`, hidden, value=0) : carried through on save with the right value - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Title (`show_title`, checkbox) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Identifier (`show_identifier`, hidden, value=0) : carried through on save with the right value - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Identifier (`show_identifier`, checkbox) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Repository (`show_repository`, hidden, value=0) : carried through on save with the right value - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Repository (`show_repository`, checkbox) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Show barcode (`show_barcode`, hidden, value=0) : carried through on save with the right value - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Show barcode (`show_barcode`, checkbox) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Barcode source (`barcode_source`, select, options: hardcoded class constant (`LabelTemplate::BARCODE_SOURCES`); 4 on screen) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it; packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_update_default_and_delete; packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_option_labels_come_from_the_dropdown_manager
- [x] Show QR (`show_qr`, hidden, value=0) : carried through on save with the right value - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Show QR (`show_qr`, checkbox) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] QR (`qr_target`, select, options: hardcoded class constant (`LabelTemplate::QR_TARGETS`); 2 on screen) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it; packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_option_labels_come_from_the_dropdown_manager
- [x] Default template (used by batch printing when none is chosen) (`is_default`, hidden, value=0) : carried through on save with the right value - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it; packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_update_default_and_delete
- [x] Default template (used by batch printing when none is chosen) (`is_default`, checkbox) : C saved on create | R shown on record page - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it; packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_update_default_and_delete

### Buttons and links

- [x] Save (`POST /admin/label/templates`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Cancel (`/admin/label/templates`) : does what it says; result checked (returns without saving) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it

## S3. admin/label/templates/{id}/edit

Route: `GET admin/label/templates/{id}/edit` (`LabelTemplateController@edit`)
Checked at: `/admin/label/templates/1/edit`

Views: `packages/ahg-label/resources/views/templates/edit.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

Same screen as S2 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/admin/label/templates/1/edit` opens the same screen as S2 : does what it says; result checked (same heading, data and controls) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_create_saves_every_field_and_the_list_and_form_show_it

## S4. Assign a barcode

Route: `GET admin/spectrum/barcode/assign` (`BarcodeAssignController@form`)
Checked at: `/admin/spectrum/barcode/assign?slug=mineral-current`

Views: `packages/ahg-spectrum/resources/views/barcode-assign.blade.php`

Forms:

- form 0: `POST /admin/spectrum/barcode/assign` -> `BarcodeAssignController@store` (action)

### Fields

**(no section heading)**

- [x] (no label) (`object_id`, hidden, value=912541) : carried through on save with the right value - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_barcode_assign_saves_code_and_note; packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_a_barcode_can_be_assigned_from_a_form_reached_from_the_label_page
- [x] Barcode (`barcode`, text, required) : C saved by this form | R shown after save - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_barcode_assign_saves_code_and_note; packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_a_barcode_can_be_assigned_from_a_form_reached_from_the_label_page
- [x] Note (`label`, text) : C saved by this form | R shown after save - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_barcode_assign_saves_code_and_note; packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_a_barcode_can_be_assigned_from_a_form_reached_from_the_label_page

### Buttons and links

- [x] Assign (`POST /admin/spectrum/barcode/assign`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_barcode_assign_saves_code_and_note; packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_a_barcode_can_be_assigned_from_a_form_reached_from_the_label_page
- [x] Back to the label (`/label/mineral-current`) : does what it says; result checked (returns without saving) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_barcode_assign_saves_code_and_note; packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_a_barcode_can_be_assigned_from_a_form_reached_from_the_label_page

## S5. Scan

Route: `GET admin/spectrum/barcode/scan` (`SpectrumController@barcodeScan`)
Checked at: `/admin/spectrum/barcode/scan`

Forms:

- form 0 #scanForm: `POST /admin/storage/scan` -> `ScanController@scan` (action)

### Fields

**(no section heading)**

- [x] Scan or type a code (`code`, text, required) : C saved by this form | R shown after save - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_scan_screens_fields_and_go
- [x] Scan or type a code (`subject`, hidden, value="") : carried through on save with the right value - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_scan_screens_fields_and_go; packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_scanning_an_artwork_then_another_location_moves_it
- [x] Scan or type a code (`camera`, hidden, value=0) : carried through on save with the right value - live check 2026-12-14 on localhost:8090 (a secure page) with a simulated camera: the button shows, the camera opens, the code it reads is filled in and sent with camera=1 (the barcode reading itself was simulated; not tried with a real phone) (fixed: our own security header had switched the camera off on every page)
- [x] Confirm or move (`mode`, radio, choices: Confirm or move, Check only (never move)) : C saved by this form | R shown after save - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_scan_screens_fields_and_go; packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_scanning_an_artwork_then_another_location_moves_it; packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_scanning_the_location_it_is_at_records_a_location_confirmed_check
- [x] Open the record page after scanning it (`open`, checkbox) : C saved by this form | R shown after save - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_scan_screens_fields_and_go

### Buttons and links

- [x] Go (`POST /admin/storage/scan`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_scan_screens_fields_and_go
- [x] Use camera (`#scanCamera script refs #scanCamera`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 on localhost:8090 (a secure page) with a simulated camera: the button shows, the camera opens, the code it reads is filled in and sent with camera=1 (the barcode reading itself was simulated; not tried with a real phone) (fixed: our own security header had switched the camera off on every page)

## S6. NWU demo box

Route: `GET admin/storage/container/{id}` (`ContainerController@show`)
Checked at: `/admin/storage/container/1275540`

Views: `packages/ahg-label/resources/views/containers/show.blade.php`

### Buttons and links

- [x] All containers (`/admin/storage/containers`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_containers_list_show_and_labels
- [x] Row links x2 (`{fallbackPlaceholder}`, e.g. `/mineral-current`) : each opens the right record; result checked (opens the right page/record) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_containers_list_show_and_labels

## S7. Storage containers

Route: `GET admin/storage/containers` (`ContainerController@index`)
Checked at: `/admin/storage/containers`

Views: `packages/ahg-label/resources/views/containers/index.blade.php`

Forms:

- form 0: `POST /admin/storage/containers/labels` -> `ContainerController@print` (action)

### Fields

**(no section heading)**

- [x] Select NWU demo box (`ids[]`, checkbox, choices: Select NWU demo box, Select QA seed box 001 - Mabas, Select QA seed box 002 - Verma, Select QA seed box 003 - Socie, Select QA seed folder 004 - Kh) : C saved by this form | R shown after save - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_containers_list_show_and_labels

### Buttons and links

- [x] Scan (`/admin/storage/scan`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_containers_list_show_and_labels
- [x] Print labels (barcode and QR) for selected (`POST /admin/storage/containers/labels`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_containers_list_show_and_labels
- [x] Row links x5 (`admin/storage/container/{id}`, e.g. `/admin/storage/container/1275540`) : each opens the right record; result checked (opens the right page/record) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_containers_list_show_and_labels

## S8. Scan

Route: `GET admin/storage/scan` (`ScanController@index`)
Checked at: `/admin/storage/scan`

Views: `packages/ahg-label/resources/views/scan.blade.php`

Same screen as S5 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/admin/storage/scan` opens the same screen as S5 : does what it says; result checked (same heading, data and controls) - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_scan_screens_fields_and_go

## S9. Print Labels: Mineral Current

Route: `GET label/{slug}` (`LabelController@index`)
Checked at: `/label/mineral-current`

Views: `packages/ahg-label/resources/views/index.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

### Fields

**Label Configuration Gallery Artwork**

- [x] Barcode Source (`(no name)`, select, options: not traced: built in a shared partial, component or script; 2 on screen) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current
- [x] Label Size (`(no name)`, select, options: not traced: built in a shared partial, component or script; 3 on screen) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current
- [x] Linear Barcode (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current
- [x] QR Code (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current
- [x] Title (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current
- [x] Identifier (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current
- [x] Repository (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current

### Buttons and links

- [x] Print Label (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current
- [x] Download PNG (`onclick=downloadLabel() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current
- [x] Assign a barcode (`/admin/spectrum/barcode/assign?slug=mineral-current`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-label/tests/Feature/BarcodeLabelScanTest.php::test_a_barcode_can_be_assigned_from_a_form_reached_from_the_label_page - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current
- [x] Back to record (`/mineral-current`) : does what it says; result checked (returns without saving) - live check 2026-12-08 dev (agent C, Playwright), :8090, /label/mineral-current: each control changes the preview (source text, size, show/hide), Print calls print, Download PNG saves label-mineral-current.png, Back goes to /mineral-current

## Flags

- [x] S2 `admin/label/templates/new`: hardcoded option list for `page_size` (hardcoded class constant (`LabelTemplate::PAGE_SIZES`)) - fixed: Dropdown Manager label_page_size / label_barcode_source / label_qr_target, codes kept to those LabelTemplate acts on - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_option_labels_come_from_the_dropdown_manager
- [x] S2 `admin/label/templates/new`: hardcoded option list for `barcode_source` (hardcoded class constant (`LabelTemplate::BARCODE_SOURCES`)) - fixed: Dropdown Manager label_page_size / label_barcode_source / label_qr_target, codes kept to those LabelTemplate acts on - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_option_labels_come_from_the_dropdown_manager
- [x] S2 `admin/label/templates/new`: hardcoded option list for `qr_target` (hardcoded class constant (`LabelTemplate::QR_TARGETS`)) - fixed: Dropdown Manager label_page_size / label_barcode_source / label_qr_target, codes kept to those LabelTemplate acts on - test: packages/ahg-label/tests/Feature/LabelTickListTest.php::test_template_option_labels_come_from_the_dropdown_manager

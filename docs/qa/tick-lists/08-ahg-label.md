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

- [ ] `GET|POST` admin/storage/containers/labels - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` admin/storage/location-labels - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen

## S1. admin/label/templates

Route: `GET admin/label/templates` (`LabelTemplateController@index`)
Checked at: `/admin/label/templates`

Views: `packages/ahg-label/resources/views/templates/index.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

Forms:

- form 0: `DELETE /admin/label/templates/1` -> `LabelTemplateController@destroy` (delete)

### Buttons and links

- [ ] New template (`/admin/label/templates/new`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Delete (`DELETE /admin/label/templates/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Row links (`/admin/label/templates/1/edit`) : does what it says; result checked (edit form opens for this record with stored values)

## S2. admin/label/templates/new

Route: `GET admin/label/templates/new` (`LabelTemplateController@create`)
Checked at: `/admin/label/templates/new`

Views: `packages/ahg-label/resources/views/templates/edit.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

Forms:

- form 0: `POST /admin/label/templates` -> `LabelTemplateController@store` (create)

### Fields

**New label template**

- [ ] Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Page size (`page_size`, select, options: hardcoded class constant (`LabelTemplate::PAGE_SIZES`); 2 on screen) : C saved on create | R shown on record page
- [ ] Columns (`columns`, number) : C saved on create | R shown on record page
- [ ] Rows (`rows`, number) : C saved on create | R shown on record page
- [ ] Label width (mm) (`label_width_mm`, number) : C saved on create | R shown on record page
- [ ] Label height (mm) (`label_height_mm`, number) : C saved on create | R shown on record page
- [ ] Page margin (mm) (`margin_mm`, number) : C saved on create | R shown on record page
- [ ] Gutter (mm) (`gutter_mm`, number) : C saved on create | R shown on record page
- [ ] Font size (pt) (`font_size_pt`, number) : C saved on create | R shown on record page
- [ ] Title (`show_title`, hidden, value=0) : carried through on save with the right value
- [ ] Title (`show_title`, checkbox) : C saved on create | R shown on record page
- [ ] Identifier (`show_identifier`, hidden, value=0) : carried through on save with the right value
- [ ] Identifier (`show_identifier`, checkbox) : C saved on create | R shown on record page
- [ ] Repository (`show_repository`, hidden, value=0) : carried through on save with the right value
- [ ] Repository (`show_repository`, checkbox) : C saved on create | R shown on record page
- [ ] Show barcode (`show_barcode`, hidden, value=0) : carried through on save with the right value
- [ ] Show barcode (`show_barcode`, checkbox) : C saved on create | R shown on record page
- [ ] Barcode source (`barcode_source`, select, options: hardcoded class constant (`LabelTemplate::BARCODE_SOURCES`); 4 on screen) : C saved on create | R shown on record page
- [ ] Show QR (`show_qr`, hidden, value=0) : carried through on save with the right value
- [ ] Show QR (`show_qr`, checkbox) : C saved on create | R shown on record page
- [ ] QR (`qr_target`, select, options: hardcoded class constant (`LabelTemplate::QR_TARGETS`); 2 on screen) : C saved on create | R shown on record page
- [ ] Default template (used by batch printing when none is chosen) (`is_default`, hidden, value=0) : carried through on save with the right value
- [ ] Default template (used by batch printing when none is chosen) (`is_default`, checkbox) : C saved on create | R shown on record page

### Buttons and links

- [ ] Save (`POST /admin/label/templates`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/admin/label/templates`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S3. admin/label/templates/{id}/edit

Route: `GET admin/label/templates/{id}/edit` (`LabelTemplateController@edit`)
Checked at: `/admin/label/templates/1/edit`

Views: `packages/ahg-label/resources/views/templates/edit.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

Same screen as S2 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/label/templates/1/edit` opens the same screen as S2 : does what it says; result checked (same heading, data and controls)

## S4. Assign a barcode

Route: `GET admin/spectrum/barcode/assign` (`BarcodeAssignController@form`)
Checked at: `/admin/spectrum/barcode/assign?slug=mineral-current`

Views: `packages/ahg-spectrum/resources/views/barcode-assign.blade.php`

Forms:

- form 0: `POST /admin/spectrum/barcode/assign` -> `BarcodeAssignController@store` (action)

### Fields

**(no section heading)**

- [ ] (no label) (`object_id`, hidden, value=912541) : carried through on save with the right value
- [ ] Barcode (`barcode`, text, required) : C saved by this form | R shown after save
- [ ] Note (`label`, text) : C saved by this form | R shown after save

### Buttons and links

- [ ] Assign (`POST /admin/spectrum/barcode/assign`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Back to the label (`/label/mineral-current`) : does what it says; result checked (returns without saving)

## S5. Scan

Route: `GET admin/spectrum/barcode/scan` (`SpectrumController@barcodeScan`)
Checked at: `/admin/spectrum/barcode/scan`

Forms:

- form 0 #scanForm: `POST /admin/storage/scan` -> `ScanController@scan` (action)

### Fields

**(no section heading)**

- [ ] Scan or type a code (`code`, text, required) : C saved by this form | R shown after save
- [ ] Scan or type a code (`subject`, hidden, value="") : carried through on save with the right value
- [ ] Scan or type a code (`camera`, hidden, value=0) : carried through on save with the right value
- [ ] Confirm or move (`mode`, radio, choices: Confirm or move, Check only (never move)) : C saved by this form | R shown after save
- [ ] Open the record page after scanning it (`open`, checkbox) : C saved by this form | R shown after save

### Buttons and links

- [ ] Go (`POST /admin/storage/scan`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Use camera (`#scanCamera script refs #scanCamera`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)

## S6. NWU demo box

Route: `GET admin/storage/container/{id}` (`ContainerController@show`)
Checked at: `/admin/storage/container/1275540`

Views: `packages/ahg-label/resources/views/containers/show.blade.php`

### Buttons and links

- [ ] All containers (`/admin/storage/containers`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x2 (`{fallbackPlaceholder}`, e.g. `/mineral-current`) : each opens the right record; result checked (opens the right page/record)

## S7. Storage containers

Route: `GET admin/storage/containers` (`ContainerController@index`)
Checked at: `/admin/storage/containers`

Views: `packages/ahg-label/resources/views/containers/index.blade.php`

Forms:

- form 0: `POST /admin/storage/containers/labels` -> `ContainerController@print` (action)

### Fields

**(no section heading)**

- [ ] Select NWU demo box (`ids[]`, checkbox, choices: Select NWU demo box, Select QA seed box 001 - Mabas, Select QA seed box 002 - Verma, Select QA seed box 003 - Socie, Select QA seed folder 004 - Kh) : C saved by this form | R shown after save

### Buttons and links

- [ ] Scan (`/admin/storage/scan`) : does what it says; result checked (opens the right page/record)
- [ ] Print labels (barcode and QR) for selected (`POST /admin/storage/containers/labels`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Row links x5 (`admin/storage/container/{id}`, e.g. `/admin/storage/container/1275540`) : each opens the right record; result checked (opens the right page/record)

## S8. Scan

Route: `GET admin/storage/scan` (`ScanController@index`)
Checked at: `/admin/storage/scan`

Views: `packages/ahg-label/resources/views/scan.blade.php`

Same screen as S5 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/admin/storage/scan` opens the same screen as S5 : does what it says; result checked (same heading, data and controls)

## S9. Print Labels: Mineral Current

Route: `GET label/{slug}` (`LabelController@index`)
Checked at: `/label/mineral-current`

Views: `packages/ahg-label/resources/views/index.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

### Fields

**Label Configuration Gallery Artwork**

- [ ] Barcode Source (`(no name)`, select, options: not traced: built in a shared partial, component or script; 2 on screen) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Label Size (`(no name)`, select, options: not traced: built in a shared partial, component or script; 3 on screen) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Linear Barcode (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] QR Code (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Title (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Identifier (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Repository (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Print Label (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Download PNG (`onclick=downloadLabel() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Assign a barcode (`/admin/spectrum/barcode/assign?slug=mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] Back to record (`/mineral-current`) : does what it says; result checked (returns without saving)

## Flags

- [ ] S2 `admin/label/templates/new`: hardcoded option list for `page_size` (hardcoded class constant (`LabelTemplate::PAGE_SIZES`))
- [ ] S2 `admin/label/templates/new`: hardcoded option list for `barcode_source` (hardcoded class constant (`LabelTemplate::BARCODE_SOURCES`))
- [ ] S2 `admin/label/templates/new`: hardcoded option list for `qr_target` (hardcoded class constant (`LabelTemplate::QR_TARGETS`))

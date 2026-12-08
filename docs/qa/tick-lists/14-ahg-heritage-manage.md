# 14 - ahg-heritage-manage: CRUD tick list

Scope: Heritage accounting (asset register, valuations, impairments, movements, journals, GRAP module), heritage discovery portal, contributors, custodian and admin screens.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: heritage asset 7, contributor 1, timeline period 1, explore category `people`, entity cache row 1 (person, Nelson Mandela), artwork 912541 for custodian and access screens. QA seed valuer 1, featured collection 3 and review 1 were used for the screens that need an id. QA seed data (script `/home/johanpiet/dev-qa-seed.php`, everything tagged "QA seed") was added to heratio_dev on 8 December 2026 and these screens were opened again.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `admin/heritage/oci` | `/admin/heritage/oci` | 200 | OCI / Revaluation Reserve Movements |
| S2 | `admin/heritage/oci/create` | `/admin/heritage/oci/create` | 200 | Record OCI / Revaluation Movement |
| S3 | `admin/heritage/valuers` | `/admin/heritage/valuers` | 200 | Valuer Registry |
| S4 | `admin/heritage/valuers/create` | `/admin/heritage/valuers/create` | 200 | Add Valuer |
| S5 | `admin/heritage/valuers/{id}/edit` | `/admin/heritage/valuers/1/edit` | 200 | Edit Valuer: Lerato Mokoena |
| S6 | `grap/national-treasury-report` | `/grap/national-treasury-report` | 200 | National Treasury Report |
| S7 | `heritage` | `/heritage` | 200 | Discover Our Heritage |
| S8 | `heritage/access/request/{slug}` | `/heritage/access/request/mineral-current` | 200 | Request Access |
| S9 | `heritage/accounting` | `/heritage/accounting` | 200 | Heritage Asset Accounting |
| S10 | `heritage/accounting/add` | `/heritage/accounting/add` | 200 | Add Heritage Asset |
| S11 | `heritage/accounting/add-impairment/{id?}` | `/heritage/accounting/add-impairment/7` | 200 | Add Impairment |
| S12 | `heritage/accounting/add-journal/{id?}` | `/heritage/accounting/add-journal/7` | 200 | Add Journal Entry |
| S13 | `heritage/accounting/add-movement/{id?}` | `/heritage/accounting/add-movement/7` | 200 | Add Movement |
| S14 | `heritage/accounting/add-valuation/{id?}` | `/heritage/accounting/add-valuation/7` | 200 | Add Valuation |
| S15 | `heritage/accounting/browse` | `/heritage/accounting/browse` | 200 | Browse Assets |
| S16 | `heritage/accounting/by-object/{id}` | `/heritage/accounting/by-object/912541` | 200 -> /heritage/accounting/browse | Browse Assets |
| S17 | `heritage/accounting/settings` | `/heritage/accounting/settings` | 200 | Heritage Accounting Settings |
| S18 | `heritage/accounting/{id}` | `/heritage/accounting/7` | 200 | Heritage Asset - Accounting Record |
| S19 | `heritage/accounting/{id}/edit` | `/heritage/accounting/7/edit` | 200 | Edit Heritage Asset |
| S20 | `heritage/admin` | `/heritage/admin` | 200 | Heritage Admin Dashboard |
| S21 | `heritage/admin/access-requests` | `/heritage/admin/access-requests` | 200 | Access Requests |
| S22 | `heritage/admin/config` | `/heritage/admin/config` | 200 | Heritage Landing Configuration |
| S23 | `heritage/admin/embargoes` | `/heritage/admin/embargoes` | 200 | Embargo Management |
| S24 | `heritage/admin/featured-collections` | `/heritage/admin/featured-collections` | 200 | Featured Collections |
| S25 | `heritage/admin/features` | `/heritage/admin/features` | 200 | Feature Toggles |
| S26 | `heritage/admin/hero-slides` | `/heritage/admin/hero-slides` | 200 | Hero Slides Management |
| S27 | `heritage/admin/popia` | `/heritage/admin/popia` | 200 | POPIA/Privacy Flags |
| S28 | `heritage/admin/users` | `/heritage/admin/users` | 200 | User Management |
| S29 | `heritage/analytics` | `/heritage/analytics` | 200 | Analytics Dashboard |
| S30 | `heritage/analytics/alerts` | `/heritage/analytics/alerts` | 200 | Alerts & Notifications |
| S31 | `heritage/analytics/content` | `/heritage/analytics/content` | 200 | Content Insights |
| S32 | `heritage/analytics/search` | `/heritage/analytics/search` | 200 | Search Insights |
| S33 | `heritage/collection/{id}` | `/heritage/collection/3` | 500 | InvalidArgumentException |
| S34 | `heritage/collections` | `/heritage/collections` | 200 | Featured Collections |
| S35 | `heritage/contribute` | `/heritage/contribute` | 200 | Contribute |
| S36 | `heritage/contribute/{slug}` | `/heritage/contribute/mineral-current` | 200 | Contribute |
| S37 | `heritage/contributor/login` | `/heritage/contributor/login` | 200 -> / | Heritage doesn't fit into a single system - until now. |
| S38 | `heritage/contributor/profile` | `/heritage/contributor/profile` | 200 | Contributor Profile |
| S39 | `heritage/contributor/verify` | `/heritage/contributor/verify` | 200 | Email Verification |
| S40 | `heritage/contributor/{id}` | `/heritage/contributor/1` | 200 | Contributor Profile |
| S41 | `heritage/creators` | `/heritage/creators` | 200 -> /actor/browse | Showing 341 results |
| S42 | `heritage/custodian` | `/heritage/custodian` | 200 | Custodian Dashboard |
| S43 | `heritage/custodian/batch` | `/heritage/custodian/batch` | 200 | Batch Operations |
| S44 | `heritage/custodian/history` | `/heritage/custodian/history` | 200 | Audit Trail |
| S45 | `heritage/custodian/item/{id}` | `/heritage/custodian/item/912541` | 200 | Edit Item |
| S46 | `heritage/custodian/{slug}` | `/heritage/custodian/mineral-current` | 200 | Edit Item |
| S47 | `heritage/entity/{id}` | `/heritage/entity/1` | 200 | Entity |
| S48 | `heritage/entity/{type}/{value}` | `/heritage/entity/person/Nelson%20Mandela` | 500 | ErrorException |
| S49 | `heritage/error` | `/heritage/error` | 200 | Heritage Portal |
| S50 | `heritage/explore` | `/heritage/explore` | 200 -> /glam/browse | Showing 9,311 results |
| S51 | `heritage/explore/{category}` | `/heritage/explore/people` | 500 | Error |
| S52 | `heritage/grap` | `/heritage/grap` | 200 | GRAP 103 Compliance Dashboard |
| S53 | `heritage/grap/batch-check` | `/heritage/grap/batch-check` | 200 | Batch Compliance Check |
| S54 | `heritage/grap/check/{id?}` | `/heritage/grap/check/7` | 200 | Compliance Check |
| S55 | `heritage/grap/national-treasury-report` | `/heritage/grap/national-treasury-report` | 200 | National Treasury Report |
| S56 | `heritage/graph` | `/heritage/graph` | 200 | Entity Relationship Graph |
| S57 | `heritage/hadmin` | `/heritage/hadmin` | 200 | Heritage Accounting Administration |
| S58 | `heritage/hadmin/region/{region}` | `/heritage/hadmin/region/africa_ipsas` | 200 | Africa (IPSAS) |
| S59 | `heritage/hadmin/regions` | `/heritage/hadmin/regions` | 200 | Heritage Accounting Regions |
| S60 | `heritage/hadmin/rule/add` | `/heritage/hadmin/rule/add` | 200 | Add Compliance Rule |
| S61 | `heritage/hadmin/rule/{id}/edit` | `/heritage/hadmin/rule/1/edit` | 200 | Edit Compliance Rule |
| S62 | `heritage/hadmin/rules` | `/heritage/hadmin/rules` | 200 | Compliance Rules |
| S63 | `heritage/hadmin/standard/add` | `/heritage/hadmin/standard/add` | 200 | Add Accounting Standard |
| S64 | `heritage/hadmin/standard/{id}/edit` | `/heritage/hadmin/standard/1/edit` | 200 | Edit Accounting Standard |
| S65 | `heritage/hadmin/standards` | `/heritage/hadmin/standards` | 200 | Accounting Standards |
| S66 | `heritage/index` | `/heritage/index` | 200 | Discover Our Heritage |
| S67 | `heritage/leaderboard` | `/heritage/leaderboard` | 200 | Contributor Leaderboard |
| S68 | `heritage/login` | `/heritage/login` | 200 -> / | Heritage doesn't fit into a single system - until now. |
| S69 | `heritage/my/access-requests` | `/heritage/my/access-requests` | 200 | My Access Requests |
| S70 | `heritage/my/contributions` | `/heritage/my/contributions` | 200 | My Contributions |
| S71 | `heritage/register` | `/heritage/register` | 200 | Create Contributor Account |
| S72 | `heritage/reports` | `/heritage/reports` | 200 | Heritage Asset Reports |
| S73 | `heritage/reports/asset-register` | `/heritage/reports/asset-register` | 200 | Asset Register Report |
| S74 | `heritage/reports/movement` | `/heritage/reports/movement` | 200 | Movement Report |
| S75 | `heritage/reports/roll-forward` | `/heritage/reports/roll-forward` | 200 | Carrying Amount Roll-forward |
| S76 | `heritage/reports/valuation` | `/heritage/reports/valuation` | 200 | Valuation Report |
| S77 | `heritage/request-access/{id?}` | `/heritage/request-access/912541` | 200 | Request Access |
| S78 | `heritage/review` | `/heritage/review` | 200 | Review Queue |
| S79 | `heritage/review-queue` | `/heritage/review-queue` | 200 | Review Queue |
| S80 | `heritage/review/{id}` | `/heritage/review/1` | 200 | Review Contribution |
| S81 | `heritage/search` | `/heritage/search` | 200 | Browse Collections |
| S82 | `heritage/search-error` | `/heritage/search-error` | 200 | Search Error |
| S83 | `heritage/timeline` | `/heritage/timeline` | 200 | Journey Through Time |
| S84 | `heritage/timeline/{period_id}` | `/heritage/timeline/1` | 200 | Ancient World |
| S85 | `heritage/trending` | `/heritage/trending` | 200 -> /glam/browse?sort=popular | Showing 9,311 results |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [ ] `GET` heritage/api/analytics - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/autocomplete - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/contribution/{id} - AJAX/JSON lookup : returns the right data for the calling screen
- [ ] `GET` heritage/api/discover - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/entity/search - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/entity/{id}/related - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/entity/{type}/{value} - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/explore-categories - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/explore/{category}/items - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/featured-collections - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/graph/stats - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/hero-slides - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/landing - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/suggest-tags - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/timeline-periods - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/api/timeline/{period_id}/items - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/creators/autocomplete - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/graph/data - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` heritage/logout - not opened by the crawl (logs the session out) : returns the right data for the calling screen
- [ ] `GET` heritage/verify/{token} - not opened by the crawl (GET verifies a contributor token (writes)) : returns the right data for the calling screen

## S1. OCI / Revaluation Reserve Movements

Route: `GET admin/heritage/oci` (`OciMovementController@index`)
Checked at: `/admin/heritage/oci`

Views: `packages/ahg-heritage-manage/resources/views/oci/index.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] From (placeholder only, no label) (`from`, date) : applies | clears | combined
- [ ] To (placeholder only, no label) (`to`, date) : applies | clears | combined
- [ ] (no label) (`movement_type`, select, options: Dropdown Manager (`heritage_oci_movement_type`); 6 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Record Movement (`/admin/heritage/oci/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S2. Record OCI / Revaluation Movement

Route: `GET admin/heritage/oci/create` (`OciMovementController@create`)
Checked at: `/admin/heritage/oci/create`

Views: `packages/ahg-heritage-manage/resources/views/oci/add.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /admin/heritage/oci` -> `OciMovementController@store` (create)

### Fields

**Movement Details**

- [ ] Movement Type (`movement_type`, select, required, options: hardcoded list (revaluation, impairment, reversal, disposal); 4 on screen) : C saved on create | R shown on record page
- [ ] Heritage Asset ID (`heritage_asset_id`, number, required) : C saved on create | R shown on record page
- [ ] Information Object ID (`information_object_id`, number) : C saved on create | R shown on record page
- [ ] Valuation Date (`valuation_date`, date, required) : C saved on create | R shown on record page
- [ ] Currency (`currency`, text) : C saved on create | R shown on record page
- [ ] Previous Value (revaluation) (`previous_value`, number) : C saved on create | R shown on record page
- [ ] New Value (revaluation) (`new_value`, number) : C saved on create | R shown on record page
- [ ] Amount (impairment / reversal) (`amount`, number) : C saved on create | R shown on record page
- [ ] Disposal Proceeds (`disposal_proceeds`, number) : C saved on create | R shown on record page
- [ ] Carrying at Disposal (`carrying_at_disposal`, number) : C saved on create | R shown on record page
- [ ] Valuer (`valuer_id`, select, options: `$valuers` = DB::table('ahg_valuer')->where('active', 1)->orderBy('name')->get(); 3 on screen) : C saved on create | R shown on record page
- [ ] Valuation Method (`valuation_method`, text) : C saved on create | R shown on record page
- [ ] Reason / Notes (`reason`, textarea) : C saved on create | R shown on record page

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Record (`POST /admin/heritage/oci`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/admin/heritage/oci`) : does what it says; result checked (returns without saving)

## S3. Valuer Registry

Route: `GET admin/heritage/valuers` (`ValuerController@index`)
Checked at: `/admin/heritage/valuers`

Views: `packages/ahg-heritage-manage/resources/views/valuers/index.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)
- forms x2 (one per row, first is form 1): `DELETE /admin/heritage/valuers/{id}` -> `ValuerController@destroy` (delete)

### Fields

**(no section heading)**

- [ ] Search name, credential, body, accreditation (placeholder only, no label) (`q`, search) : applies | clears | combined
- [ ] (no label) (`active`, select, options: hardcoded list (1, 0); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Add Valuer (`/admin/heritage/valuers/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] [icon bi bi-x-lg] x2 (`DELETE /admin/heritage/valuers/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Row links x2 (`admin/heritage/valuers/{id}/edit`, e.g. `/admin/heritage/valuers/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)

## S4. Add Valuer

Route: `GET admin/heritage/valuers/create` (`ValuerController@create`)
Checked at: `/admin/heritage/valuers/create`

Views: `packages/ahg-heritage-manage/resources/views/valuers/add.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/valuers/_form.blade.php`

Forms:

- form 0: `POST /admin/heritage/valuers` -> `ValuerController@store` (create)

### Fields

**Valuer Details**

- [ ] Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Credential (`credential`, text) : C saved on create | R shown on record page
- [ ] Professional Body (`professional_body`, text) : C saved on create | R shown on record page
- [ ] Accreditation Number (`accreditation_number`, text) : C saved on create | R shown on record page
- [ ] Email (`email`, email) : C saved on create | R shown on record page
- [ ] Phone (`phone`, text) : C saved on create | R shown on record page
- [ ] Specialisations comma-separated, e.g. fine_art, manuscripts, natural_history (`specialisations`, text) : C saved on create | R shown on record page
- [ ] Status (`active`, select, options: hardcoded list (1, 0); 2 on screen) : C saved on create | R shown on record page
- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Save (`POST /admin/heritage/valuers`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/admin/heritage/valuers`) : does what it says; result checked (returns without saving)

## S5. Edit Valuer: Lerato Mokoena

Route: `GET admin/heritage/valuers/{id}/edit` (`ValuerController@edit`)
Checked at: `/admin/heritage/valuers/1/edit`

Views: `packages/ahg-heritage-manage/resources/views/valuers/edit.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/valuers/_form.blade.php`

Forms:

- form 0: `PUT /admin/heritage/valuers/1` -> `ValuerController@update` (edit)

### Fields

**Valuer Details**

- [ ] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Credential (`credential`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Professional Body (`professional_body`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Accreditation Number (`accreditation_number`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Email (`email`, email) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Phone (`phone`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Specialisations comma-separated, e.g. fine_art, manuscripts, natural_history (`specialisations`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Status (`active`, select, options: hardcoded list (1, 0); 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Save (`PUT /admin/heritage/valuers/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/admin/heritage/valuers`) : does what it says; result checked (returns without saving)

## S6. National Treasury Report

Route: `GET grap/national-treasury-report` (`GrapComplianceController@nationalTreasuryReport`)
Checked at: `/grap/national-treasury-report`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/national-treasury-report.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] Financial year (`fy`, number) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Go (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Export CSV (`/heritage/grap/national-treasury-report?fy=2026&export=csv`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back to GRAP Dashboard (`/heritage/grap`) : does what it says; result checked (returns without saving)
- [ ] Row links x2 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/7`) : each opens the right record; result checked (opens the right page/record)

## S7. Discover Our Heritage

Route: `GET heritage` (`HeritageController@landing`)
Checked at: `/heritage`

Views: `packages/ahg-heritage-manage/resources/views/landing.blade.php`

Forms:

- form 0: `GET /heritage/search` -> `HeritageController@search` (filter)

### Fields

**(no section heading)**

- [ ] Try: Egyptian artifacts, Victorian letters, landscape photographs... (placeholder only, no label) (`q`, text) : applies | clears | combined

### Buttons and links

- [ ] Browse & Buy (`/marketplace/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Sell (`/marketplace/register`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET /heritage/search`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Item links x8 (e.g. "Egyptian artifacts", "Victorian photographs") (`/heritage/search?q=Egyptian+artifacts`) : does what it says; result checked (opens the right page/record)
- [ ] Explore (`href=#heritage-explore listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Time (`/heritage/timeline`) : does what it says; result checked (opens the right page/record)
- [ ] Place (`/heritage/explore?category=place`) : does what it says; result checked (opens the right page/record)
- [ ] Theme (`/heritage/explore?category=theme`) : does what it says; result checked (opens the right page/record)
- [ ] Format (`/heritage/explore?category=format`) : does what it says; result checked (opens the right page/record)
- [ ] People (`/heritage/creators`) : does what it says; result checked (opens the right page/record)
- [ ] Trending (`/heritage/trending`) : does what it says; result checked (opens the right page/record)
- [ ] View All (`/informationobject/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Previous (`listener:click; script refs [data-carousel] [data-scroll] .heritage-carousel-arrow .left`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Engelbrecht Family Fonds 7 items (`/informationobject/browse?collection=829`) : does what it says; result checked (opens the right page/record)
- [ ] Hunstmen Image dimensions: 1280 × 960 pixels. 6 items (`/informationobject/browse?collection=983`) : does what it says; result checked (opens the right page/record)
- [ ] OBJ Object 2 items (`/informationobject/browse?collection=1463`) : does what it says; result checked (opens the right page/record)
- [ ] Main Library Scope and content 3 items (`/informationobject/browse?collection=902707`) : does what it says; result checked (opens the right page/record)
- [ ] Next (`listener:click; script refs [data-carousel] [data-scroll] .heritage-carousel-arrow .right`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Go to slide 1 (`listener:click; script refs .heritage-carousel-dot`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Go to slide 2 (`listener:click; script refs .heritage-carousel-dot`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Go to slide 3 (`listener:click; script refs .heritage-carousel-dot`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] View All (`/heritage/creators`) : does what it says; result checked (opens the right page/record)
- [ ] Full Timeline (`/heritage/timeline`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x6 (e.g. "Ancient 5000 BCE - 499 CE", "Medieval 500 - 1499") (`/heritage/timeline?period_id=1`) : does what it says; result checked (opens the right page/record)
- [ ] View All (`/heritage/search?sort=recent`) : does what it says; result checked (opens the right page/record)
- [ ] Start Transcribing (`/heritage/login`) : does what it says; result checked (opens the right page/record)
- [ ] Help Identify (`/heritage/login`) : does what it says; result checked (opens the right page/record)
- [ ] Share Stories (`/heritage/login`) : does what it says; result checked (opens the right page/record)
- [ ] About (`/about`) : does what it says; result checked (opens the right page/record)
- [ ] Contact (`/contact`) : does what it says; result checked (opens the right page/record)
- [ ] Privacy (`/privacy`) : does what it says; result checked (opens the right page/record)
- [ ] Terms (`/terms`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collection 1 0 items (`/manifest-collection/1/view`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Featured Collection 2 10 items (`/manifest-collection/2/view`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] AHG Donor 12 items (`/actor/ahg-donor`) : does what it says; result checked (opens the right page/record)
- [ ] Binneman Family 5 items (`/actor/binneman-family`) : does what it says; result checked (opens the right page/record)
- [ ] Scandinavian Shipping 3 items (`/actor/scandinavian-shipping`) : does what it says; result checked (opens the right page/record)
- [ ] the Battle of Öland 3 items (`/actor/the-battle-of-oland`) : does what it says; result checked (opens the right page/record)
- [ ] HMS Victory 3 items (`/actor/hms-victory`) : does what it says; result checked (opens the right page/record)
- [ ] Liberation Movement Documentation Centre 3 items (`/actor/liberation-movement-documentation-centre`) : does what it says; result checked (opens the right page/record)
- [ ] Following Hybertsson 3 items (`/actor/following-hybertsson`) : does what it says; result checked (opens the right page/record)
- [ ] Prof. Willem Botha 3 items (`/actor/prof-willem-botha`) : does what it says; result checked (opens the right page/record)
- [ ] Hein Jacobsson 3 items (`/actor/hein-jacobsson`) : does what it says; result checked (opens the right page/record)
- [ ] Pieterse AI 3 items (`/actor/pieterse-ai`) : does what it says; result checked (opens the right page/record)
- [ ] SampleArchive2 (`/samplearchive2`) : does what it says; result checked (opens the right page/record)
- [ ] SampleArchive (`/samplearchive`) : does what it says; result checked (opens the right page/record)
- [ ] Find 1002.3 - Potsherds (`/find-10023-potsherds`) : does what it says; result checked (opens the right page/record)
- [ ] Find 1002.2 - Glass bead assemblage (`/find-10022-glass-bead-assemblage`) : does what it says; result checked (opens the right page/record)
- [ ] Find 1002.1 - Ostrich eggshell beads (`/find-10021-ostrich-eggshell-beads`) : does what it says; result checked (opens the right page/record)
- [ ] Context 1004 - Sterile sand (`/context-1004-sterile-sand`) : does what it says; result checked (opens the right page/record)
- [ ] Context 1001 - Topsoil (`/context-1001-topsoil`) : does what it says; result checked (opens the right page/record)
- [ ] Context 1002 - Ashy occupation deposit (`/context-1002-ashy-occupation-deposit`) : does what it says; result checked (opens the right page/record)
- [ ] Context 1003 - Hearth feature 1003 (`/context-1003-hearth-feature-1003`) : does what it says; result checked (opens the right page/record)
- [ ] Glass bead assemblage, small find (`/glass-bead-assemblage-small-find`) : does what it says; result checked (opens the right page/record)
- [ ] Potsherds, small find 215 - AI -Generated (`/potsherds-small-find-215-ai-generated`) : does what it says; result checked (opens the right page/record)
- [ ] Ostrich eggshell beads, small find 238 - AI -Generated (`/ostrich-eggshell-beads-small-find-238-ai-generated`) : does what it says; result checked (opens the right page/record)

## S8. Request Access

Route: `GET heritage/access/request/{slug}` (`HeritageContributionController@requestAccessBySlug`)
Checked at: `/heritage/access/request/mineral-current`

Views: `packages/ahg-heritage-manage/resources/views/request-access.blade.php`

Forms:

- form 0: `POST (none: posts to self)` (action)

### Fields

**Access Request Details**

- [ ] Purpose of Access (`purpose_id`, select, required, options: `$purposes` = DB::table('heritage_access_purpose') ->where('is_active', 1) ->orderBy('display_order') ->; 1 on screen) (CHECK: empty option list) : C saved by this form | R shown after save
- [ ] Institution/Organization (`institution_affiliation`, text) : C saved by this form | R shown after save
- [ ] Research Project/Description (`research_description`, textarea) : C saved by this form | R shown after save
- [ ] Justification (`justification`, textarea, required) : C saved by this form | R shown after save

**Terms & Conditions**

- [ ] I agree to use this material only for the stated purpose and will comply with any usage restrictions. (`(no name)`, checkbox, required) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save
- [ ] I agree to provide proper attribution when using or citing this material. (`(no name)`, checkbox, required) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save

### Buttons and links

- [ ] Cancel (`/index.php/ahgVoice/getSettings`) : does what it says; result checked (returns without saving)
- [ ] Submit Request (`POST (none: posts to self)`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] View Item (`/mineral-current`) : does what it says; result checked (opens the right page/record)

## S9. Heritage Asset Accounting

Route: `GET heritage/accounting` (`HeritageAccountingController@dashboard`)
Checked at: `/heritage/accounting`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/dashboard.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] Accounting standard (`standard_id`, select, options: `$standards` = $this->accounting->getAccountingStandards(); 11 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets x2 (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset x3 (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Apply (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Reports (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] View All (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x6 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x3 (`{fallbackPlaceholder}`, e.g. `/3-dimensional-object`) : each opens the right record; result checked (opens the right page/record)

## S10. Add Heritage Asset

Route: `GET heritage/accounting/add` (`HeritageAccountingController@add`)
Checked at: `/heritage/accounting/add`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_form.blade.php`

Forms:

- form 0: `POST /heritage/accounting/store` -> `HeritageAccountingController@store` (create)

### Fields

**Identification & classification**

- [ ] Link to archival record (fills hidden `information_object_id`, autocomplete) : C saved on create | R shown on record page
- [ ] Link to archival record (`information_object_id`, hidden, value="") : carried through on save with the right value
- [ ] Accounting standard (`accounting_standard_id`, select, options: `$standards` = $this->accounting->getAccountingStandards(); 11 on screen) : C saved on create | R shown on record page
- [ ] Asset class (`asset_class_id`, select, options: `$classes` = $this->accounting->getAssetClasses(); 18 on screen) : C saved on create | R shown on record page
- [ ] Sub-class (`asset_sub_class`, text) : C saved on create | R shown on record page

**Recognition**

- [ ] Recognition status (`recognition_status`, select, options: `$recognitionOpts`; 4 on screen) : C saved on create | R shown on record page
- [ ] Recognition date (`recognition_date`, date) : C saved on create | R shown on record page
- [ ] Measurement basis (`measurement_basis`, select, options: `$basisOpts`; 7 on screen) : C saved on create | R shown on record page
- [ ] Recognition status reason (`recognition_status_reason`, textarea) : C saved on create | R shown on record page

**Acquisition & initial measurement**

- [ ] Acquisition method (`acquisition_method`, select, options: `$acqOpts`; 11 on screen) : C saved on create | R shown on record page
- [ ] Acquisition date (`acquisition_date`, date) : C saved on create | R shown on record page
- [ ] Acquisition cost (`acquisition_cost`, number) : C saved on create | R shown on record page
- [ ] Fair value at acquisition (`fair_value_at_acquisition`, number) : C saved on create | R shown on record page
- [ ] Nominal value (`nominal_value`, number) : C saved on create | R shown on record page
- [ ] Donor name (`donor_name`, text) : C saved on create | R shown on record page
- [ ] Initial carrying amount (`initial_carrying_amount`, number) : C saved on create | R shown on record page
- [ ] Donor restrictions (`donor_restrictions`, textarea) : C saved on create | R shown on record page

**Carrying amount & valuation**

- [ ] Current carrying amount (`current_carrying_amount`, number) : C saved on create | R shown on record page
- [ ] Last valuation date (`last_valuation_date`, date) : C saved on create | R shown on record page
- [ ] Last valuation amount (`last_valuation_amount`, number) : C saved on create | R shown on record page
- [ ] Valuation method (`valuation_method`, text) : C saved on create | R shown on record page
- [ ] Valuer (`valuer_name`, text) : C saved on create | R shown on record page
- [ ] Valuer credentials (`valuer_credentials`, text) : C saved on create | R shown on record page
- [ ] Valuation report reference (`valuation_report_reference`, text) : C saved on create | R shown on record page
- [ ] Revaluation frequency (`revaluation_frequency`, text) : C saved on create | R shown on record page
- [ ] Revaluation surplus (`revaluation_surplus`, number) : C saved on create | R shown on record page

**Depreciation**

- [ ] Useful life (years) (`useful_life_years`, number) : C saved on create | R shown on record page
- [ ] Residual value (`residual_value`, number) : C saved on create | R shown on record page
- [ ] Annual depreciation (`annual_depreciation`, number) : C saved on create | R shown on record page
- [ ] Accumulated depreciation (`accumulated_depreciation`, number) : C saved on create | R shown on record page
- [ ] Depreciation policy (`depreciation_policy`, textarea) : C saved on create | R shown on record page

**Impairment**

- [ ] Last impairment assessment (`last_impairment_date`, date) : C saved on create | R shown on record page
- [ ] Impairment loss (`impairment_loss`, number) : C saved on create | R shown on record page
- [ ] Recoverable amount (`recoverable_amount`, number) : C saved on create | R shown on record page
- [ ] Impairment indicators (`impairment_indicators`, text) : C saved on create | R shown on record page
- [ ] Indicator details (`impairment_indicators_details`, textarea) : C saved on create | R shown on record page

**Derecognition**

- [ ] Derecognition date (`derecognition_date`, date) : C saved on create | R shown on record page
- [ ] Proceeds (`derecognition_proceeds`, number) : C saved on create | R shown on record page
- [ ] Gain / loss on derecognition (`gain_loss_on_derecognition`, number) : C saved on create | R shown on record page
- [ ] Reason (`derecognition_reason`, textarea) : C saved on create | R shown on record page

**Restrictions & conservation**

- [ ] Restrictions on use (`restrictions_on_use`, textarea) : C saved on create | R shown on record page
- [ ] Restrictions on disposal (`restrictions_on_disposal`, textarea) : C saved on create | R shown on record page
- [ ] Conservation requirements (`conservation_requirements`, textarea) : C saved on create | R shown on record page

**Heritage information**

- [ ] Significance (`heritage_significance`, select, options: `$sigOpts`; 5 on screen) : C saved on create | R shown on record page
- [ ] Significance statement (`significance_statement`, textarea) : C saved on create | R shown on record page

**Location & condition**

- [ ] Current location (`current_location`, text) : C saved on create | R shown on record page
- [ ] Condition (`condition_rating`, select, options: `$condOpts`; 6 on screen) : C saved on create | R shown on record page
- [ ] Last condition assessment (`last_condition_assessment`, date) : C saved on create | R shown on record page
- [ ] Storage conditions (`storage_conditions`, textarea) : C saved on create | R shown on record page

**Insurance**

- [ ] Insurance required (`insurance_required`, hidden, value=0) : carried through on save with the right value
- [ ] Insurance required (`insurance_required`, checkbox) : C saved on create | R shown on record page
- [ ] Insured value (`insurance_value`, number) : C saved on create | R shown on record page
- [ ] Policy number (`insurance_policy_number`, text) : C saved on create | R shown on record page
- [ ] Provider (`insurance_provider`, text) : C saved on create | R shown on record page
- [ ] Policy expiry (`insurance_expiry_date`, date) : C saved on create | R shown on record page

**Notes**

- [ ] (no label) (`notes`, textarea) : C saved on create | R shown on record page

### Buttons and links

- [ ] All assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Save asset (`POST /heritage/accounting/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/heritage/accounting/browse`) : does what it says; result checked (returns without saving)

## S11. Add Impairment

Route: `GET heritage/accounting/add-impairment/{id?}` (`HeritageAccountingController@addImpairment`)
Checked at: `/heritage/accounting/add-impairment/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add-impairment.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_asset-header.blade.php`

Forms:

- form 0: `POST /heritage/accounting/7/impairment` -> `HeritageAccountingController@storeImpairment` (action)

### Fields

**Impairment Details**

- [ ] Assessment Date (`assessment_date`, date, required) : C saved by this form | R shown after save
- [ ] Assessed By (`assessor_name`, text) : C saved by this form | R shown after save
- [ ] Physical damage (`physical_damage`, checkbox) : C saved by this form | R shown after save
- [ ] Physical damage: Details (`physical_damage_details`, text) : C saved by this form | R shown after save
- [ ] Obsolescence (`obsolescence`, checkbox) : C saved by this form | R shown after save
- [ ] Obsolescence: Details (`obsolescence_details`, text) : C saved by this form | R shown after save
- [ ] Change in use (`change_in_use`, checkbox) : C saved by this form | R shown after save
- [ ] Change in use: Details (`change_in_use_details`, text) : C saved by this form | R shown after save
- [ ] External factors (`external_factors`, checkbox) : C saved by this form | R shown after save
- [ ] External factors: Details (`external_factors_details`, text) : C saved by this form | R shown after save
- [ ] Impairment identified (`impairment_identified`, checkbox) : C saved by this form | R shown after save
- [ ] Recoverable service amount (`recoverable_amount`, number) : C saved by this form | R shown after save
- [ ] Impairment loss (`impairment_loss`, number) : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Save Impairment (`POST /heritage/accounting/{id}/impairment`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] 3d Object Number (`/heritage/accounting/7`) : does what it says; result checked (opens the right page/record)
- [ ] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving)

## S12. Add Journal Entry

Route: `GET heritage/accounting/add-journal/{id?}` (`HeritageAccountingController@addJournal`)
Checked at: `/heritage/accounting/add-journal/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add-journal.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_asset-header.blade.php`

Forms:

- form 0: `POST /heritage/accounting/7/journal` -> `HeritageAccountingController@storeJournal` (action)

### Fields

**Journal Entry Details**

- [ ] Journal Date (`journal_date`, date, required) : C saved by this form | R shown after save
- [ ] Journal Type (`journal_type`, select, required, options: Dropdown Manager (`journal_type`); 9 on screen) : C saved by this form | R shown after save
- [ ] Journal Number (`journal_number`, text) : C saved by this form | R shown after save
- [ ] Debit Account (`debit_account`, text, required) : C saved by this form | R shown after save
- [ ] Credit Account (`credit_account`, text, required) : C saved by this form | R shown after save
- [ ] Debit Amount (`debit_amount`, number, required) : C saved by this form | R shown after save
- [ ] Credit Amount (`credit_amount`, number, required) : C saved by this form | R shown after save
- [ ] Fiscal Year (`fiscal_year`, number) : C saved by this form | R shown after save
- [ ] Fiscal Period (`fiscal_period`, number) : C saved by this form | R shown after save
- [ ] Reference Document (`reference_document`, text) : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Save Journal Entry (`POST /heritage/accounting/{id}/journal`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] 3d Object Number (`/heritage/accounting/7`) : does what it says; result checked (opens the right page/record)
- [ ] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving)

## S13. Add Movement

Route: `GET heritage/accounting/add-movement/{id?}` (`HeritageAccountingController@addMovement`)
Checked at: `/heritage/accounting/add-movement/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add-movement.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_asset-header.blade.php`

Forms:

- form 0: `POST /heritage/accounting/7/movement` -> `HeritageAccountingController@storeMovement` (action)

### Fields

**Movement Details**

- [ ] Movement Date (`movement_date`, date, required) : C saved by this form | R shown after save
- [ ] Movement Type (`movement_type`, select, required, options: Dropdown Manager (`movement_type`); 8 on screen) : C saved by this form | R shown after save
- [ ] Expected Return Date (`expected_return_date`, date) : C saved by this form | R shown after save
- [ ] From Location (`from_location`, text) : C saved by this form | R shown after save
- [ ] To Location (`to_location`, text) : C saved by this form | R shown after save
- [ ] Authorized By (`authorized_by`, text) : C saved by this form | R shown after save
- [ ] Authorization Date (`authorization_date`, date) : C saved by this form | R shown after save
- [ ] Condition on Departure (`condition_on_departure`, select, options: Dropdown Manager (`condition_on_departure`); 5 on screen) : C saved by this form | R shown after save
- [ ] Insurance Value (`insurance_value`, number) : C saved by this form | R shown after save
- [ ] Insurance confirmed (`insurance_confirmed`, checkbox) : C saved by this form | R shown after save
- [ ] Reason (`reason`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Save Movement (`POST /heritage/accounting/{id}/movement`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] 3d Object Number (`/heritage/accounting/7`) : does what it says; result checked (opens the right page/record)
- [ ] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving)

## S14. Add Valuation

Route: `GET heritage/accounting/add-valuation/{id?}` (`HeritageAccountingController@addValuation`)
Checked at: `/heritage/accounting/add-valuation/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add-valuation.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /heritage/accounting/7/valuation` -> `HeritageAccountingController@storeValuation` (action)

### Fields

**Valuation**

- [ ] Valuation date (`valuation_date`, date, required) : C saved by this form | R shown after save
- [ ] Valuation amount (`new_value`, number, required) : C saved by this form | R shown after save
- [ ] Valuation method (`valuation_method`, select, options: hardcoded class constant (`HeritageValuationService::METHODS`); 9 on screen) : C saved by this form | R shown after save

**Valuer**

- [ ] Valuer name (`valuer_name`, text) : C saved by this form | R shown after save
- [ ] Organisation (`valuer_organization`, text) : C saved by this form | R shown after save
- [ ] Credentials (`valuer_credentials`, text) : C saved by this form | R shown after save
- [ ] Report reference (`valuation_report_reference`, text) : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Record valuation (`POST /heritage/accounting/{id}/valuation`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] 3 Dimensional Object (`/3-dimensional-object`) : does what it says; result checked (opens the right page/record)
- [ ] Back to asset (`/heritage/accounting/7`) : does what it says; result checked (returns without saving)
- [ ] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving)

## S15. Browse Assets

Route: `GET heritage/accounting/browse` (`HeritageAccountingController@browse`)
Checked at: `/heritage/accounting/browse`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/browse.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] Search (`sq`, text) : applies | clears | combined
- [ ] Standard (`standard_id`, select, options: `$standards` = $this->accounting->getAccountingStandards(); 11 on screen) : applies | clears | combined
- [ ] Class (`class_id`, select, options: `$classes` = $this->accounting->getAssetClasses(); 18 on screen) : applies | clears | combined
- [ ] Status (`status`, select, options: Dropdown Manager (`recognition_status`); 5 on screen) : applies | clears | combined

**Browse Assets**

- [ ] Recognition status (`(no name)`, select, options: not traced: built in a shared partial, component or script; 4 on screen, x6, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `io_id` (input, `browse.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset x2 (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Clear (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x3 (`{fallbackPlaceholder}`, e.g. `/3-dimensional-object`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x6 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record)

## S16. Browse Assets

Route: `GET heritage/accounting/by-object/{id}` (`HeritageAccountingController@viewByObject`)
Checked at: `/heritage/accounting/by-object/912541`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] Search (`sq`, text) : applies | clears | combined
- [ ] Standard (`standard_id`, select, options: not traced: built in a shared partial, component or script; 11 on screen) : applies | clears | combined
- [ ] Class (`class_id`, select, options: not traced: built in a shared partial, component or script; 18 on screen) : applies | clears | combined
- [ ] Status (`status`, select, options: not traced: built in a shared partial, component or script; 5 on screen) : applies | clears | combined

**Browse Assets**

- [ ] Recognition status (`(no name)`, select, options: not traced: built in a shared partial, component or script; 4 on screen, x6, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset x2 (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Add asset for this record (`/heritage/accounting/add?io_id=912541`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Clear (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x3 (`{fallbackPlaceholder}`, e.g. `/3-dimensional-object`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x6 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record)

## S17. Heritage Accounting Settings

Route: `GET heritage/accounting/settings` (`HeritageAccountingController@settings`)
Checked at: `/heritage/accounting/settings`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/settings.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /heritage/accounting/settings` -> `HeritageAccountingController@saveSettings` (action)

### Fields

**Accounting Standards**

- [ ] GRAP103 (`enabled[]`, checkbox, choices: GRAP103, FRS102, GASB34, FASB958, PSAS3150, IPSAS45, IPSAS17, AASB116, IAS16, CUSTOM) : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Save Settings (`POST /heritage/accounting/settings`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Back to Dashboard (`/heritage/accounting`) : does what it says; result checked (returns without saving)

## S18. Heritage Asset - Accounting Record

Route: `GET heritage/accounting/{id}` (`HeritageAccountingController@view`)
Checked at: `/heritage/accounting/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/view.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] All assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Valuations 1 (`data-bs-toggle=tab data-bs-target=#ledger-valuations listener:keydown`) : does what it says; result checked (tab switches and shows its content)
- [ ] Impairments 1 (`data-bs-toggle=tab data-bs-target=#ledger-impairments`) : does what it says; result checked (tab switches and shows its content)
- [ ] Movements 1 (`data-bs-toggle=tab data-bs-target=#ledger-movements`) : does what it says; result checked (tab switches and shows its content)
- [ ] Journal Entries 0 (`data-bs-toggle=tab data-bs-target=#ledger-journals`) : does what it says; result checked (tab switches and shows its content)
- [ ] 3 Dimensional Object (`/3-dimensional-object`) : does what it says; result checked (opens the right page/record)
- [ ] Add valuation (`/heritage/accounting/add-valuation/7`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add impairment (`/heritage/accounting/add-impairment/7`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add movement (`/heritage/accounting/add-movement/7`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add journal (`/heritage/accounting/add-journal/7`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Compliance check (`/heritage/grap/check/7`) : does what it says; result checked (opens the right page/record)
- [ ] Edit (`/heritage/accounting/7/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Add Valuation (`/heritage/accounting/add-valuation/7`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add Assessment (`/heritage/accounting/add-impairment/7`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add Movement (`/heritage/accounting/add-movement/7`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add Journal (`/heritage/accounting/add-journal/7`) : does what it says; result checked (empty create form opens (with any preset context))

## S19. Edit Heritage Asset

Route: `GET heritage/accounting/{id}/edit` (`HeritageAccountingController@edit`)
Checked at: `/heritage/accounting/7/edit`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/edit.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_form.blade.php`

Forms:

- form 0: `PUT /heritage/accounting/7` -> `HeritageAccountingController@update` (edit)

### Fields

**Identification & classification**

- [ ] Linked record (`information_object_id`, hidden, value=1338) : carried through on save with the right value
- [ ] Accounting standard (`accounting_standard_id`, select, options: `$standards` = $standards; 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Asset class (`asset_class_id`, select, options: `$classes` = $classes; 18 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sub-class (`asset_sub_class`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Recognition**

- [ ] Recognition status (`recognition_status`, select, options: `$recognitionOpts`; 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Recognition date (`recognition_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Measurement basis (`measurement_basis`, select, options: `$basisOpts`; 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Recognition status reason (`recognition_status_reason`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Acquisition & initial measurement**

- [ ] Acquisition method (`acquisition_method`, select, options: `$acqOpts`; 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Acquisition date (`acquisition_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Acquisition cost (`acquisition_cost`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Fair value at acquisition (`fair_value_at_acquisition`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Nominal value (`nominal_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Donor name (`donor_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Initial carrying amount (`initial_carrying_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Donor restrictions (`donor_restrictions`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Carrying amount & valuation**

- [ ] Current carrying amount (`current_carrying_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Last valuation date (`last_valuation_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Last valuation amount (`last_valuation_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Valuation method (`valuation_method`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Valuer (`valuer_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Valuer credentials (`valuer_credentials`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Valuation report reference (`valuation_report_reference`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Revaluation frequency (`revaluation_frequency`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Revaluation surplus (`revaluation_surplus`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Depreciation**

- [ ] Useful life (years) (`useful_life_years`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Residual value (`residual_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Annual depreciation (`annual_depreciation`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Accumulated depreciation (`accumulated_depreciation`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Depreciation policy (`depreciation_policy`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Impairment**

- [ ] Last impairment assessment (`last_impairment_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Impairment loss (`impairment_loss`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Recoverable amount (`recoverable_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Impairment indicators (`impairment_indicators`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Indicator details (`impairment_indicators_details`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Derecognition**

- [ ] Derecognition date (`derecognition_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Proceeds (`derecognition_proceeds`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Gain / loss on derecognition (`gain_loss_on_derecognition`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Reason (`derecognition_reason`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Restrictions & conservation**

- [ ] Restrictions on use (`restrictions_on_use`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Restrictions on disposal (`restrictions_on_disposal`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Conservation requirements (`conservation_requirements`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Heritage information**

- [ ] Significance (`heritage_significance`, select, options: `$sigOpts`; 5 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Significance statement (`significance_statement`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Location & condition**

- [ ] Current location (`current_location`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Condition (`condition_rating`, select, options: `$condOpts`; 6 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Last condition assessment (`last_condition_assessment`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Storage conditions (`storage_conditions`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Insurance**

- [ ] Insurance required (`insurance_required`, hidden, value=0) : carried through on save with the right value
- [ ] Insurance required (`insurance_required`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Insured value (`insurance_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Policy number (`insurance_policy_number`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Provider (`insurance_provider`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Policy expiry (`insurance_expiry_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Notes**

- [ ] (no label) (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

### Buttons and links

- [ ] All assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Save changes (`PUT /heritage/accounting/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] View (`/heritage/accounting/7`) : does what it says; result checked (opens the right page/record)
- [ ] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving)

## S20. Heritage Admin Dashboard

Route: `GET heritage/admin` (`HeritageDashboardController@adminDashboard`)
Checked at: `/heritage/admin`

Views: `packages/ahg-heritage-manage/resources/views/admin-dashboard.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] Review Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Create Batch Operation (`/heritage/custodian/batch`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] View System Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] Preview Landing Page (`/heritage`) : does what it says; result checked (opens the right page/record)

## S21. Access Requests

Route: `GET heritage/admin/access-requests` (`HeritageDashboardController@adminAccessRequests`)
Checked at: `/heritage/admin/access-requests`

Views: `packages/ahg-heritage-manage/resources/views/admin-access-requests.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST (none: posts to self)` (action)

### Fields

**Approve Request**

- [ ] (no label) (`request_id`, hidden, value="") : carried through on save with the right value
- [ ] (no label) (`decision`, hidden, value=approve) : carried through on save with the right value
- [ ] Access Valid Until (`valid_until`, date) [in dialog] : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) [in dialog] : C saved by this form | R shown after save

**Deny Request**

- [ ] (no label) (`request_id`, hidden, value="") : carried through on save with the right value
- [ ] (no label) (`decision`, hidden, value=deny) : carried through on save with the right value
- [ ] Reason for Denial (`notes`, textarea, required) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] (no text: btn-close btn-close-white) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Approve Access (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Deny Request (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S22. Heritage Landing Configuration

Route: `GET heritage/admin/config` (`HeritageDashboardController@adminConfig`)
Checked at: `/heritage/admin/config`

Views: `packages/ahg-heritage-manage/resources/views/admin-config.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `GET /heritage/admin/config` -> `HeritageDashboardController@adminConfig` (filter)
- form 1: `POST /heritage/admin/config` -> `HeritageDashboardController@adminConfig` (action)

### Fields

**(no section heading)**

- [ ] Language of the hero text (`lang`, select, options: `$languages` = $this->landingLanguages(); 21 on screen) : applies | clears | combined
- [ ] (no label) (`lang`, hidden, value="") : carried through on save with the right value

**Hero Section**

- [ ] Tagline (`hero_tagline`, text) : C saved by this form | R shown after save
- [ ] Subtext (`hero_subtext`, textarea) : C saved by this form | R shown after save
- [ ] Search Placeholder (`hero_search_placeholder`, text) : C saved by this form | R shown after save
- [ ] Suggested Searches (`suggested_searches`, textarea) : C saved by this form | R shown after save
- [ ] Background Effect (`hero_effect`, select, options: hardcoded list (kenburns, fade, none); 3 on screen) : C saved by this form | R shown after save
- [ ] Image Rotation (seconds) (`hero_rotation_seconds`, number) : C saved by this form | R shown after save

**Sections**

- [ ] Explore By - Filter categories with top values (`show_filters`, checkbox) : C saved by this form | R shown after save
- [ ] Featured Stories - Curated collections and narratives (`show_curated_stories`, checkbox) : C saved by this form | R shown after save
- [ ] Community Activity - Recent contributions (`show_community_activity`, checkbox) : C saved by this form | R shown after save
- [ ] Recently Added - Latest items carousel (`show_recent_additions`, checkbox) : C saved by this form | R shown after save
- [ ] Statistics - Collection counts (`show_stats`, checkbox) : C saved by this form | R shown after save

**Styling**

- [ ] Primary Color (`(no name)`, color) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save
- [ ] Primary Color (`primary_color`, text) : C saved by this form | R shown after save
- [ ] Secondary Color (`(no name)`, color) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save
- [ ] Secondary Color (`secondary_color`, text) : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x6 (e.g. "Hero Section", "Sections") (`href=#section-hero in-page anchor #section-hero`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Preview Landing Page (`/heritage`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Cancel (`/heritage`) : does what it says; result checked (returns without saving)
- [ ] Save Configuration (`POST /heritage/admin/config`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S23. Embargo Management

Route: `GET heritage/admin/embargoes` (`HeritageDashboardController@adminEmbargoes`)
Checked at: `/heritage/admin/embargoes`

Views: `packages/ahg-heritage-manage/resources/views/admin-embargoes.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `form_action` (input, `admin-embargoes.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `embargo_id` (input, `admin-embargoes.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)

## S24. Featured Collections

Route: `GET heritage/admin/featured-collections` (`HeritageDashboardController@adminFeaturedCollections`)
Checked at: `/heritage/admin/featured-collections`

Views: `packages/ahg-heritage-manage/resources/views/admin-featured-collections.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `POST /heritage/admin/featured-collections` (action)

### Fields

**Add Collection to Featured**

- [ ] (no label) (`featured_action`, hidden, value=add) : carried through on save with the right value
- [ ] Collection Type (`source_type`, select, required, options: hardcoded list (archival, iiif); 3 on screen) : C saved by this form | R shown after save
- [ ] Select Archival Collection (`source_id_archival`, select, options: `$archivalCollections`; 1 on screen) (CHECK: empty option list) [hidden until shown by script] : C saved by this form | R shown after save
- [ ] Select IIIF Collection (`source_id_iiif`, select, options: `$iiifCollections`; 1 on screen) (CHECK: empty option list) [hidden until shown by script] : C saved by this form | R shown after save
- [ ] Display Order (`display_order`, number) : C saved by this form | R shown after save
- [ ] Override Title (`title`, text) : C saved by this form | R shown after save
- [ ] Override Description (`description`, text) : C saved by this form | R shown after save

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `featured_id` (input, `admin-featured-collections.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] Add to Featured (`POST /heritage/admin/featured-collections`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S25. Feature Toggles

Route: `GET heritage/admin/features` (`HeritageDashboardController@adminFeatures`)
Checked at: `/heritage/admin/features`

Views: `packages/ahg-heritage-manage/resources/views/admin-features.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `feature_code` (input, `admin-features.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `toggle_action` (input, `admin-features.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)

## S26. Hero Slides Management

Route: `GET heritage/admin/hero-slides` (`HeritageDashboardController@adminHeroSlides`)
Checked at: `/heritage/admin/hero-slides`

Views: `packages/ahg-heritage-manage/resources/views/admin-hero-slides.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `POST /heritage/admin/hero-slides` (action)

### Fields

**Add New Hero Slide**

- [ ] (no label) (`slide_action`, hidden, value=create) : carried through on save with the right value
- [ ] Hero Image (`hero_image`, file) : C uploaded and shown on the record
- [ ] Or enter image URL: (`image_url`, url) : C saved by this form | R shown after save
- [ ] Title (`title`, text) : C saved by this form | R shown after save
- [ ] Subtitle (`subtitle`, text) : C saved by this form | R shown after save
- [ ] Image Alt Text (`image_alt`, text) : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) : C saved by this form | R shown after save
- [ ] Overlay Type (`overlay_type`, select, options: hardcoded list (gradient, solid, none); 3 on screen) : C saved by this form | R shown after save
- [ ] Overlay Color (`overlay_color`, color) : C saved by this form | R shown after save
- [ ] Overlay Opacity (`overlay_opacity`, range) : C saved by this form | R shown after save
- [ ] Text Position (`text_position`, select, options: hardcoded list in Blade (@foreach over literal array); 5 on screen) : C saved by this form | R shown after save
- [ ] Display Duration (seconds) (`display_duration`, number) : C saved by this form | R shown after save
- [ ] Display Order (`display_order`, number) : C saved by this form | R shown after save
- [ ] Button Text (`cta_text`, text) : C saved by this form | R shown after save
- [ ] Button URL (`cta_url`, text) : C saved by this form | R shown after save
- [ ] Button Style (`cta_style`, select, options: hardcoded list (primary, secondary, light, outline); 4 on screen) : C saved by this form | R shown after save
- [ ] Source Collection (`source_collection`, text) : C saved by this form | R shown after save
- [ ] Photographer/Credit (`photographer_credit`, text) : C saved by this form | R shown after save
- [ ] Ken Burns Effect (`ken_burns`, checkbox) : C saved by this form | R shown after save
- [ ] Enabled (`is_enabled`, checkbox) : C saved by this form | R shown after save
- [ ] Start Date (`start_date`, date) : C saved by this form | R shown after save
- [ ] End Date (`end_date`, date) : C saved by this form | R shown after save

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `slide_id` (input, `admin-hero-slides.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] Add Slide (`POST /heritage/admin/hero-slides`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S27. POPIA/Privacy Flags

Route: `GET heritage/admin/popia` (`HeritageDashboardController@adminPopia`)
Checked at: `/heritage/admin/popia`

Views: `packages/ahg-heritage-manage/resources/views/admin-popia.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)
- form 1: `POST /heritage/admin/popia` (action) [hidden: modal#resolveModal]

### Fields

**(no section heading)**

- [ ] (no label) (`severity`, select, options: hardcoded list in Blade (@foreach over literal array); 5 on screen) : applies | clears | combined
- [ ] (no label) (`flag_type`, select, options: hardcoded list (personal_info, sensitive, children, health); 5 on screen) : applies | clears | combined

**Resolve Privacy Flag**

- [ ] (no label) (`form_action`, hidden, value=resolve) : carried through on save with the right value
- [ ] (no label) (`flag_id`, hidden, value="") : carried through on save with the right value
- [ ] Resolution Notes (`resolution_notes`, textarea) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] (no text: btn-close btn-close-white) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Mark as Resolved (`POST /heritage/admin/popia`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S28. User Management

Route: `GET heritage/admin/users` (`HeritageDashboardController@adminUsers`)
Checked at: `/heritage/admin/users`

Views: `packages/ahg-heritage-manage/resources/views/admin-users.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)
- form 1: `POST /heritage/admin/users` (action) [hidden: modal#trustModal]

### Fields

**(no section heading)**

- [ ] Search by username or email... (placeholder only, no label) (`search`, text) : applies | clears | combined
- [ ] (no label) (`trust_level`, select, options: `$trustLevels ?? []`; 1 on screen) (CHECK: empty option list) : applies | clears | combined

**Assign Trust Level**

- [ ] (no label) (`user_id`, hidden, value="") : carried through on save with the right value
- [ ] Trust Level (`trust_level_id`, select, required, options: `$trustLevels ?? []`; 0 on screen) (CHECK: empty option list) [in dialog] : C saved by this form | R shown after save
- [ ] Expires At (`expires_at`, date) [in dialog] : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Assign Trust Level (`POST /heritage/admin/users`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S29. Analytics Dashboard

Route: `GET heritage/analytics` (`HeritageDashboardController@analyticsDashboard`)
Checked at: `/heritage/analytics`

Views: `packages/ahg-heritage-manage/resources/views/analytics-dashboard.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags x2 (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] 7 Days (`/heritage/analytics?days=7`) : does what it says; result checked (opens the right page/record)
- [ ] 90 Days (`/heritage/analytics?days=90`) : does what it says; result checked (opens the right page/record)
- [ ] 30 Days (`/heritage/analytics?days=30`) : does what it says; result checked (opens the right page/record)
- [ ] View Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)

## S30. Alerts & Notifications

Route: `GET heritage/analytics/alerts` (`HeritageDashboardController@analyticsAlerts`)
Checked at: `/heritage/analytics/alerts`

Views: `packages/ahg-heritage-manage/resources/views/analytics-alerts.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] All Alerts (`/`) : does what it says; result checked (opens the right page/record)
- [ ] Critical 0 (`/?severity=critical`) : does what it says; result checked (opens the right page/record)
- [ ] Warning 0 (`/?severity=warning`) : does what it says; result checked (opens the right page/record)
- [ ] Info 0 (`/?severity=info`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x5 (e.g. "Content Quality", "Access Requests") (`/?type=content_quality`) : does what it says; result checked (opens the right page/record)
- [ ] Dismiss All Read (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)

## S31. Content Insights

Route: `GET heritage/analytics/content` (`HeritageDashboardController@analyticsContent`)
Checked at: `/heritage/analytics/content`

Views: `packages/ahg-heritage-manage/resources/views/analytics-content.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] [icon fas fa-pencil-alt] x75 (`href=#`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label)

## S32. Search Insights

Route: `GET heritage/analytics/search` (`HeritageDashboardController@analyticsSearch`)
Checked at: `/heritage/analytics/search`

Views: `packages/ahg-heritage-manage/resources/views/analytics-search.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`, `packages/ahg-heritage-manage/resources/views/analytics-search.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`, `packages/ahg-heritage-manage/resources/views/analytics-search.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)

## S33. InvalidArgumentException

Route: `GET heritage/collection/{id}` (`HeritageController@collectionDetail`)
Checked at: `/heritage/collection/3`

Server error on load (see Flags); nothing else to list until it renders.

## S34. Featured Collections

Route: `GET heritage/collections` (`HeritageController@collections`)
Checked at: `/heritage/collections`

Views: `packages/ahg-heritage-manage/resources/views/collections.blade.php`

## S35. Contribute

Route: `GET heritage/contribute` (`HeritageContributionController@contribute`)
Checked at: `/heritage/contribute`

Views: `packages/ahg-heritage-manage/resources/views/contribute.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `item_id` (input, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `type_code` (input, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[text]` (textarea, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[name]` (input, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[relationship]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[position]` (input, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[confidence]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[context_type]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[field]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[suggestion]` (textarea, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[reason]` (textarea, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `content[target_language]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Sign In (`/heritage/contributor/login`) : does what it says; result checked (opens the right page/record)
- [ ] Create Account (`/heritage/register`) : does what it says; result checked (empty create form opens (with any preset context))

## S36. Contribute

Route: `GET heritage/contribute/{slug}` (`HeritageContributionController@contributeToItem`)
Checked at: `/heritage/contribute/mineral-current`

Views: `packages/ahg-heritage-manage/resources/views/contribute.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Same screen as S35 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/heritage/contribute/mineral-current` opens the same screen as S35 : does what it says; result checked (same heading, data and controls)

## S37. Heritage doesn't fit into a single system - until now.

Route: `GET heritage/contributor/login` (`HeritageContributionController@contributorLogin`)
Checked at: `/heritage/contributor/login`

### Buttons and links

- [ ] Archival descriptions (`/glam/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Authority records (`/actor/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Archival institutions (`/repository/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Functions (`/function/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Subjects (`/taxonomy/index?id=35`) : does what it says; result checked (opens the right page/record)
- [ ] Places (`/taxonomy/index?id=42`) : does what it says; result checked (opens the right page/record)
- [ ] Digital objects (`/display/browse?hasDigital=1&topLevel=0&view=grid`) : does what it says; result checked (opens the right page/record)
- [ ] Try the demo (`/glam/browse`) : does what it says; result checked (opens the right page/record)
- [ ] View on GitHub (`/ArchiveHeritageGroup/heratio`) : does what it says; result checked (opens the right page/record)
- [ ] Talk to us (`/contact`) : does what it says; result checked (opens the right page/record)
- [ ] Browse & Buy (`/marketplace/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Sell or join (`/marketplace/register`) : does what it says; result checked (opens the right page/record)
- [ ] See featured listings » (`/marketplace/featured`) : does what it says; result checked (opens the right page/record)
- [ ] Wild Mushroom in Natural Habitat - Macro Study (`data-bs-target=#featured-collection-2 delegated listener:keydown/mouseover/mouseout on div#featured-collection-2.carousel`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x9 (e.g. "Dawn Glider", "Engelbrecht Family Bible") (`data-bs-target=#featured-collection-2 delegated listener:keydown/mouseover/mouseout on div#featured-collection-2.carousel`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Previous (`data-bs-target=#featured-collection-2`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Next (`data-bs-target=#featured-collection-2`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edit (`/pages/home/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] View All (`/manifest-collection/2/view`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] (icon links) x10 (`{fallbackPlaceholder}`, e.g. `/cat-in-arms`) : each opens the right record; result checked (opens the right page/record)

## S38. Contributor Profile

Route: `GET heritage/contributor/profile` (`HeritageContributionController@contributorProfile`)
Checked at: `/heritage/contributor/profile`

Views: `packages/ahg-heritage-manage/resources/views/contributor-profile.blade.php`

### Buttons and links

- [ ] View Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)

## S39. heritage/contributor/verify

Route: `GET heritage/contributor/verify` (`HeritageContributionController@contributorVerify`)
Checked at: `/heritage/contributor/verify`

Views: `packages/ahg-heritage-manage/resources/views/contributor-verify.blade.php`

### Buttons and links

- [ ] Register Again (`/heritage/register`) : does what it says; result checked (opens the right page/record)

## S40. Contributor Profile

Route: `GET heritage/contributor/{id}` (`HeritageContributionController@contributorProfileById`)
Checked at: `/heritage/contributor/1`

Views: `packages/ahg-heritage-manage/resources/views/contributor-profile.blade.php`

Same screen as S38 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/heritage/contributor/1` opens the same screen as S38 : does what it says; result checked (same heading, data and controls)

## S41. Showing 341 results

Route: `GET heritage/creators` (`HeritageController@creators`)
Checked at: `/heritage/creators`

Forms:

- forms x2 (one per row, first is form 0): `GET /actor/browse` -> `ActorController@browse` (filter)

### Fields

**Media type**

- [ ] Search authority record (`subquery`, search) : applies | clears | combined

**Advanced search options**

- [ ] Boolean (`so0`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined
- [ ] Search (`sq0`, text) [collapsed section] : applies | clears | combined
- [ ] (no label) (`sf0`, select, options: not traced: built in a shared partial, component or script; 12 on screen) [collapsed section] : applies | clears | combined
- [ ] Repository (`repository`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined
- [ ] Digital object available (`hasDigitalObject`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined
- [ ] Entity type (`entityType`, select, options: not traced: built in a shared partial, component or script; 4 on screen) [collapsed section] : applies | clears | combined
- [ ] Empty field (`emptyField`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] : applies | clears | combined
- [ ] Relationship (`relatedType`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined
- [ ] Related Authority record (`relatedAuthority`, text) [collapsed section] : applies | clears | combined

### Buttons and links

- [ ] Narrow your results by: (`data-bs-toggle=collapse data-bs-target=#collapse-aggregations`) : does what it says; result checked (section expands and collapses)
- [ ] Language (`data-bs-toggle=collapse data-bs-target=#collapse-languages`) : does what it says; result checked (section expands and collapses)
- [ ] Entity type (`data-bs-toggle=collapse data-bs-target=#collapse-entityType`) : does what it says; result checked (section expands and collapses)
- [ ] Media type (`data-bs-toggle=collapse data-bs-target=#collapse-mediaType`) : does what it says; result checked (section expands and collapses)
- [ ] All x3 (`/actor/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x5 (e.g. "English , 344 results 344", "Corporate body , 124 results 124") (`/actor/browse?languages=en`) : does what it says; result checked (opens the right page/record)
- [ ] Search x2 (`GET /actor/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Advanced search options (`data-bs-toggle=collapse data-bs-target=#collapse-adv-search`) : does what it says; result checked (section expands and collapses)
- [ ] Delete criterion (`href=# listener:click; script refs .delete-criterion`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add new criteria (`data-bs-toggle=dropdown href=# #add-criterion-dropdown-menu`) [in collapsed/hidden section] : does what it says; result checked (menu opens; each item works)
- [ ] And (`href=# listener:click; script refs [data-bool] data-bool=and .add-criterion`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Or (`href=# listener:click; script refs [data-bool] .add-criterion`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Not (`href=# listener:click; script refs [data-bool] .add-criterion`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Reset (`listener:click; script refs .reset`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] List (`/actor/browse?displayMode=list`) : does what it says; result checked (opens the right page/record)
- [ ] Grid (`/actor/browse?displayMode=grid`) : does what it says; result checked (opens the right page/record)
- [ ] Tree (`/actor/browse?displayMode=tree`) : does what it says; result checked (opens the right page/record)
- [ ] Sort by: Name (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works)
- [ ] Direction: Ascending (`data-bs-toggle=dropdown #sortDir-button`) : does what it says; result checked (menu opens; each item works)
- [ ] Date modified (`/actor/browse?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Identifier (`/actor/browse?sort=identifier`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Descending (`/actor/browse?sortDir=desc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Name (`/actor/browse?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Ascending (`/actor/browse?sortDir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Add to clipboard x10 (`listener:mouseover/mouseout/focusin/focusout; script refs data-clipboard-type=actor [data-tooltip] data-tooltip=true [da`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Aisha Rahman (`/actor/aisha-rahman`) : does what it says; result checked (opens the right page/record)
- [ ] Bank of Chna (`/actor/bank-of-chna`) : does what it says; result checked (opens the right page/record)
- [ ] Bank of Chna Dates (`/actor/bank-of-chna-dates`) : does what it says; result checked (opens the right page/record)
- [ ] Bank of Korea (`/actor/bank-of-korea`) : does what it says; result checked (opens the right page/record)
- [ ] Barcelonna Organisations (`/actor/barcelonna-organisations`) : does what it says; result checked (opens the right page/record)
- [ ] Baron Gottfried (`/actor/baron-gottfried`) : does what it says; result checked (opens the right page/record)
- [ ] Berlin City Council (`/actor/berlin-city-council`) : does what it says; result checked (opens the right page/record)
- [ ] Bert Bates (`/actor/bert-bates`) : does what it says; result checked (opens the right page/record)
- [ ] Biblioteca Nacional (`/actor/biblioteca-nacional`) : does what it says; result checked (opens the right page/record)
- [ ] Biblioteca Nazionale (`/actor/biblioteca-nazionale`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x8 : move between pages and keep filters

## S42. Custodian Dashboard

Route: `GET heritage/custodian` (`HeritageDashboardController@custodianDashboard`)
Checked at: `/heritage/custodian`

Views: `packages/ahg-heritage-manage/resources/views/custodian-dashboard.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] Launch (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] View (`/admin/audit`) : does what it says; result checked (opens the right page/record)
- [ ] Review (`/admin/acl/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] View All (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)

## S43. Batch Operations

Route: `GET heritage/custodian/batch` (`HeritageDashboardController@custodianBatch`)
Checked at: `/heritage/custodian/batch`

Views: `packages/ahg-heritage-manage/resources/views/custodian-batch.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] All Jobs (`/`) : does what it says; result checked (opens the right page/record)
- [ ] Processing (`/?status=processing`) : does what it says; result checked (opens the right page/record)
- [ ] Completed (`/?status=completed`) : does what it says; result checked (opens the right page/record)
- [ ] Failed (`/?status=failed`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/heritage/custodian`) : does what it says; result checked (returns without saving)

## S44. Audit Trail

Route: `GET heritage/custodian/history` (`HeritageDashboardController@custodianHistory`)
Checked at: `/heritage/custodian/history`

Views: `packages/ahg-heritage-manage/resources/views/custodian-history.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] Search (`search`, text) : applies | clears | combined
- [ ] From Date (`date_from`, date) : applies | clears | combined
- [ ] To Date (`date_to`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] All Actions (`/`) : does what it says; result checked (opens the right page/record)
- [ ] Creates (`/?action_type=create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Updates (`/?action_type=update`) : does what it says; result checked (opens the right page/record)
- [ ] Deletes (`/?action_type=delete`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)

## S45. Edit Item

Route: `GET heritage/custodian/item/{id}` (`HeritageDashboardController@custodianItem`)
Checked at: `/heritage/custodian/item/912541`

Views: `packages/ahg-heritage-manage/resources/views/custodian-item.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)

## S46. Edit Item

Route: `GET heritage/custodian/{slug}` (`HeritageDashboardController@custodianItemBySlug`)
Checked at: `/heritage/custodian/mineral-current`

Views: `packages/ahg-heritage-manage/resources/views/custodian-item.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Same screen as S45 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/heritage/custodian/mineral-current` opens the same screen as S45 : does what it says; result checked (same heading, data and controls)

## S47. Entity

Route: `GET heritage/entity/{id}` (`HeritageController@entity`)
Checked at: `/heritage/entity/1`

Views: `packages/ahg-heritage-manage/resources/views/entity.blade.php`

### Buttons and links

- [ ] View All (`/heritage/search?ner_person=`) : does what it says; result checked (opens the right page/record)
- [ ] Search All Records (`/heritage/search?ner_=`) : does what it says; result checked (opens the right page/record)
- [ ] View in Graph (`/heritage/graph?focus=`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S48. ErrorException

Route: `GET heritage/entity/{type}/{value}` (`HeritageController@entityByTypeValue`)
Checked at: `/heritage/entity/person/Nelson%20Mandela`

Views: `packages/ahg-heritage-manage/resources/views/entity.blade.php`

Server error on load (see Flags); nothing else to list until it renders.

## S49. heritage/error

Route: `GET heritage/error` (`HeritageController@landingError`)
Checked at: `/heritage/error`

Views: `packages/ahg-heritage-manage/resources/views/landing-error.blade.php`

### Buttons and links

- [ ] Return to Homepage (`/homepage`) : does what it says; result checked (opens the right page/record)

## S50. Showing 9,311 results

Route: `GET heritage/explore` (`HeritageController@explore`)
Checked at: `/heritage/explore`

Forms:

- forms x3 (one per row, first is form 0): `GET /glam/browse` -> `DisplayController@browse` (filter)
- form 2: `POST /glam/cite` -> `CiteController@browse` (action)

### Fields

**Tab: Basic**

- [ ] Any field (`query`, text) [collapsed section] : applies | clears | combined
- [ ] Title (`title`, text) [collapsed section] : applies | clears | combined
- [ ] Identifier (`identifier`, text) [collapsed section] : applies | clears | combined
- [ ] Reference code (`referenceCode`, text) [collapsed section] : applies | clears | combined

**Tab: Content**

- [ ] Scope and content (`scopeAndContent`, text) [collapsed section] : applies | clears | combined
- [ ] Extent and medium (`extentAndMedium`, text) [collapsed section] : applies | clears | combined
- [ ] Archival history (`archivalHistory`, text) [collapsed section] : applies | clears | combined
- [ ] Acquisition (`acquisition`, text) [collapsed section] : applies | clears | combined

**Tab: Access Points**

- [ ] Creator (`creatorSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Subject (`subjectSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Place (`placeSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Genre (`genreSearch`, text) [collapsed section] : applies | clears | combined

**Tab: Dates**

- [ ] Date from (`startDate`, date) [collapsed section] : applies | clears | combined
- [ ] Date to (`endDate`, date) [collapsed section] : applies | clears | combined
- [ ] Date matching (`rangeType`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined

**Tab: Filters**

- [ ] Operator (`so[]`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined
- [ ] Search specific field (`sq[]`, text) [collapsed section] : applies | clears | combined
- [ ] Field (`sf[]`, select, options: not traced: built in a shared partial, component or script; 12 on screen) [collapsed section] : applies | clears | combined
- [ ] Sector (`type`, select, options: not traced: built in a shared partial, component or script; 6 on screen) [collapsed section] : applies | clears | combined
- [ ] Level of description (`level`, select, options: not traced: built in a shared partial, component or script; 28 on screen) [collapsed section] : applies | clears | combined
- [ ] Repository (`repo`, select (searchable), options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined
- [ ] Repository (`(no name)`, select-one) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : applies | clears | combined
- [ ] Digital objects (`hasDigital`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined
- [ ] All descriptions (`topLevel`, radio, choices: All descriptions, Top-level only) [collapsed section] : applies | clears | combined

**Advanced search options**

- [ ] (no label) (`showAdvanced`, hidden, value=1) : carried through on save with the right value

**Save This Search**

- [ ] Name (fills hidden `showAdvanced`, autocomplete, required) [in dialog] : used by the page script (not in a form); effect visible
- [ ] Make public (shareable link) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Global (visible to all users) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Notify me of new results (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] (no label) (`type`, hidden, value=archive) : carried through on save with the right value
- [ ] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value
- [ ] (no label) (`view`, hidden, value=table) : carried through on save with the right value
- [ ] (no label) (`limit`, hidden, value=10) : carried through on save with the right value
- [ ] (no label) (`sort`, hidden, value=lastUpdated) : carried through on save with the right value
- [ ] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value
- [ ] Search (`query`, text) : applies | clears | combined

**Semantic Search**

- [ ] (no label) (`type`, hidden, value=archive) : carried through on save with the right value
- [ ] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value
- [ ] (no label) (`view`, hidden, value=table) : carried through on save with the right value
- [ ] (no label) (`limit`, hidden, value=10) : carried through on save with the right value
- [ ] (no label) (`sort`, hidden, value=lastUpdated) : carried through on save with the right value
- [ ] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value
- [ ] Search query (`query`, text) [in dialog] : applies | clears | combined
- [ ] Expand search with synonyms (`semantic`, checkbox) [in dialog] : applies | clears | combined

### Buttons and links

- [ ] Item links x10 (e.g. "GLAM Type", "Creator") (`data-bs-toggle=collapse data-bs-target=#facetType`) : does what it says; result checked (section expands and collapses)
- [ ] Item links x25 (e.g. "All", "Photo/DAM 59") (`/glam/browse?topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Archive 9,311 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] All x9 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Item links x31 (e.g. "Engelbrecht Family 1", "AHG Donor 1") (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&creator=830`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Advanced search options (`data-bs-toggle=collapse data-bs-target=#glamAdvancedSearchPanel`) : does what it says; result checked (section expands and collapses)
- [ ] Item links x5 (e.g. "All", "Library") (`/glam/browse?showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Archive (`/glam/browse?type=archive&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Gallery (`/glam/browse?type=gallery&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Basic (`data-bs-toggle=tab data-bs-target=#adv-basic listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Content (`data-bs-toggle=tab data-bs-target=#adv-content`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Access Points (`data-bs-toggle=tab data-bs-target=#adv-access`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Dates (`data-bs-toggle=tab data-bs-target=#adv-dates`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Filters (`data-bs-toggle=tab data-bs-target=#adv-filters`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Add criterion (`#add-field-search-btn listener:click; script refs #add-field-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Search x3 (`GET /glam/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Save (`#glam-save-search-btn listener:click; script refs #glam-save-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Semantic Search (`data-bs-toggle=modal data-bs-target=#semanticSearchModal #openSemanticSearchBtn`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Archive (`/glam/browse?type=all&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Clear all (`/glam/browse?type=all`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`/glam/print`) : does what it says; result checked (print view opens with the right records)
- [ ] CSV (`/glam/exportCsv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Cite (`POST /glam/cite`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Card view (`/glam/browse?type=archive&topLevel=0&view=card&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Grid view (`/glam/browse?type=archive&topLevel=0&view=grid&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Full width (`/glam/browse?type=archive&topLevel=0&view=full&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Marketplace-style tiles (`/glam/browse?type=archive&topLevel=0&view=tile&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Table view (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Visual graph (`/glam/browse?view=graph`) : does what it says; result checked (opens the right page/record)
- [ ] With digital objects (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&hasDigital=1`) : does what it says; result checked (opens the right page/record)
- [ ] Top-level descriptions only (`/glam/browse?type=archive&topLevel=1&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Edit as grid (`/informationobject/grid?ids=768%2C829%2C837%2C845%2C857%2C861%2C873%2C878%2C886%2C941`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] 10/page (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Sort: Date created (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Ascending (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] 10 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Date created (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Ascending (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&sortDir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Item links x9 (e.g. "30", "50") (`/glam/browse?type=archive&topLevel=0&view=table&limit=30&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Add to clipboard x10 (`script refs data-clipboard-type=informationObject [data-title] .clipboard; jquery-delegated:click button.clipboard`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Search tips (`/help/article/search-syntax-and-close-matches`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x10 (`{fallbackPlaceholder}`, e.g. `/atom-training-manual-v3-0`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x6 : move between pages and keep filters

## S51. Error

Route: `GET heritage/explore/{category}` (`HeritageController@exploreCategory`)
Checked at: `/heritage/explore/people`

Views: `packages/ahg-heritage-manage/resources/views/explore.blade.php`

Server error on load (see Flags); nothing else to list until it renders.

## S52. GRAP 103 Compliance Dashboard

Route: `GET heritage/grap` (`GrapComplianceController@dashboard`)
Checked at: `/heritage/grap`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/dashboard.blade.php`

### Buttons and links

- [ ] Run Batch Compliance Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] National Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Browse GRAP Assets (`/heritage/accounting/browse?standard_id=1`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Heritage Accounting (`/heritage/accounting`) : does what it says; result checked (returns without saving)
- [ ] Row links x2 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/7`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x2 (`heritage/grap/check/{id?}`, e.g. `/heritage/grap/check/7`) : each opens the right record; result checked (opens the right page/record)

## S53. Batch Compliance Check

Route: `GET heritage/grap/batch-check` (`GrapComplianceController@batchCheck`)
Checked at: `/heritage/grap/batch-check`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/batch-check.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back to GRAP Dashboard (`/heritage/grap`) : does what it says; result checked (returns without saving)
- [ ] Row links x2 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/7`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x2 (`heritage/grap/check/{id?}`, e.g. `/heritage/grap/check/7`) : each opens the right record; result checked (opens the right page/record)

## S54. Compliance Check

Route: `GET heritage/grap/check/{id?}` (`GrapComplianceController@check`)
Checked at: `/heritage/grap/check/7`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/check.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Back to GRAP Dashboard (`/heritage/grap`) : does what it says; result checked (returns without saving)
- [ ] Back to Asset (`/heritage/accounting/7`) : does what it says; result checked (returns without saving)
- [ ] Edit Asset to Fix Issues (`/heritage/accounting/7/edit`) : does what it says; result checked (edit form opens for this record with stored values)

## S55. National Treasury Report

Route: `GET heritage/grap/national-treasury-report` (`GrapComplianceController@nationalTreasuryReport`)
Checked at: `/heritage/grap/national-treasury-report`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/national-treasury-report.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

Same screen as S6 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/heritage/grap/national-treasury-report` opens the same screen as S6 : does what it says; result checked (same heading, data and controls)

## S56. Entity Relationship Graph

Route: `GET heritage/graph` (`HeritageController@graph`)
Checked at: `/heritage/graph`

Views: `packages/ahg-heritage-manage/resources/views/graph.blade.php`

### Fields

**(no section heading)**

- [ ] 1 unlabelled, unnamed select input(s) (no name, select) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] Search entities... (placeholder only, no label) (`(no name)`, text) : used by the page script (not in a form); effect visible
- [ ] 1 unlabelled, unnamed number input(s) (no name, number) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Search (`/heritage/search`) : does what it says; result checked (opens the right page/record)
- [ ] Explore (`/heritage/explore`) : does what it says; result checked (opens the right page/record)
- [ ] Refresh (`#refresh-graph listener:click; script refs #refresh-graph`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] (no text: close-entity-panel) (`#close-entity-panel listener:click; script refs #close-entity-panel`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S57. Heritage Accounting Administration

Route: `GET heritage/hadmin` (`HeritageAdminController@index`)
Checked at: `/heritage/hadmin`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/index.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Change (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] View Reports (`/heritage/reports`) : does what it says; result checked (opens the right page/record)

## S58. Africa (IPSAS)

Route: `GET heritage/hadmin/region/{region}` (`HeritageAdminController@regionInfo`)
Checked at: `/heritage/hadmin/region/africa_ipsas`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/region-info.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_post-action.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /heritage/hadmin/region/{region}/activate` -> `HeritageAdminController@regionSetActive` (action)
- form 2: `POST /heritage/hadmin/region/africa_ipsas/uninstall` -> `HeritageAdminController@regionUninstall` (action)

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Regions (`/heritage/hadmin/regions`) : does what it says; result checked (returns without saving)
- [ ] Set as active (`POST /heritage/hadmin/region/{region}/activate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Manage Rules (`/heritage/hadmin/rules?standard_id=6`) : does what it says; result checked (opens the right page/record)
- [ ] Disclosure 5 (`data-bs-toggle=collapse data-bs-target=#collapse-disclosure`) : does what it says; result checked (section expands and collapses)
- [ ] Measurement 5 (`data-bs-toggle=collapse data-bs-target=#collapse-measurement`) : does what it says; result checked (section expands and collapses)
- [ ] Recognition 4 (`data-bs-toggle=collapse data-bs-target=#collapse-recognition`) : does what it says; result checked (section expands and collapses)
- [ ] Set as Active Region (`POST /heritage/hadmin/region/{region}/activate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Uninstall Region (`POST /heritage/hadmin/region/{region}/uninstall`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S59. Heritage Accounting Regions

Route: `GET heritage/hadmin/regions` (`HeritageAdminController@regions`)
Checked at: `/heritage/hadmin/regions`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/regions.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_post-action.blade.php`

Forms:

- forms x7 (one per row, first is form 0): `POST /heritage/hadmin/region/{region}/activate` -> `HeritageAdminController@regionSetActive` (action)
- forms x7 (one per row, first is form 1): `POST /heritage/hadmin/region/{region}/uninstall` -> `HeritageAdminController@regionUninstall` (action)

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Heritage Admin (`/heritage/hadmin`) : does what it says; result checked (returns without saving)
- [ ] Activate x7 (`POST /heritage/hadmin/region/{region}/activate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Uninstall x7 (`POST /heritage/hadmin/region/{region}/uninstall`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Details x8 (`heritage/hadmin/region/{region}`, e.g. `/heritage/hadmin/region/africa_ipsas`) : each opens the right record; result checked (opens the right page/record)

## S60. Add Compliance Rule

Route: `GET heritage/hadmin/rule/add` (`HeritageAdminController@ruleAdd`)
Checked at: `/heritage/hadmin/rule/add`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/rule-add.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_rule-form.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /heritage/hadmin/rule/add` -> `HeritageAdminController@ruleStore` (create)

### Fields

**(no section heading)**

- [ ] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value

**Rule Details**

- [ ] Accounting Standard (`standard_id`, select, required, options: `$standards` = $this->admin->standards(true); 11 on screen) : C saved on create | R shown on record page
- [ ] Category (`category`, select, required, options: Dropdown Manager (`compliance_category`); 3 on screen) : C saved on create | R shown on record page
- [ ] Rule Code (`code`, text, required) : C saved on create | R shown on record page
- [ ] Rule Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Description (`description`, textarea) : C saved on create | R shown on record page
- [ ] Error Message (`error_message`, text, required) : C saved on create | R shown on record page
- [ ] Standard Reference (`reference`, text) : C saved on create | R shown on record page
- [ ] Sort Order (`sort_order`, number) : C saved on create | R shown on record page

**Validation Logic**

- [ ] Check Type (`check_type`, select, required, options: Dropdown Manager (`compliance_check_type`); 4 on screen) : C saved on create | R shown on record page
- [ ] Field Name (`field_name`, text) : C saved on create | R shown on record page
- [ ] Condition (`condition`, text) : C saved on create | R shown on record page

**Settings**

- [ ] Error - Must fix (`severity`, radio, choices: Error - Must fix, Warning - Should fix, Info - Best practice) : C saved on create | R shown on record page
- [ ] Active (`is_active`, checkbox) : C saved on create | R shown on record page

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/heritage/hadmin/rules`) : does what it says; result checked (returns without saving)
- [ ] Add Rule (`POST /heritage/hadmin/rule/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/heritage/hadmin/rules`) : does what it says; result checked (returns without saving)

## S61. Edit Compliance Rule

Route: `GET heritage/hadmin/rule/{id}/edit` (`HeritageAdminController@ruleEdit`)
Checked at: `/heritage/hadmin/rule/1/edit`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/rule-edit.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_rule-form.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `PUT /heritage/hadmin/rule/1` -> `HeritageAdminController@ruleUpdate` (edit)

### Fields

**(no section heading)**

- [ ] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value

**Rule Details**

- [ ] Accounting Standard (`standard_id`, select, required, options: `$standards` = $this->admin->standards(true); 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Category (`category`, select, required, options: Dropdown Manager (`compliance_category`); 3 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Rule Code (`code`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Rule Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Error Message (`error_message`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Standard Reference (`reference`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Sort Order (`sort_order`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Validation Logic**

- [ ] Check Type (`check_type`, select, required, options: Dropdown Manager (`compliance_check_type`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Field Name (`field_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Condition (`condition`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Settings**

- [ ] Error - Must fix (`severity`, radio, choices: Error - Must fix, Warning - Should fix, Info - Best practice) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Active (`is_active`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/heritage/hadmin/rules?standard_id=1`) : does what it says; result checked (returns without saving)
- [ ] Update Rule (`PUT /heritage/hadmin/rule/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/heritage/hadmin/rules?standard_id=1`) : does what it says; result checked (returns without saving)

## S62. Compliance Rules

Route: `GET heritage/hadmin/rules` (`HeritageAdminController@ruleList`)
Checked at: `/heritage/hadmin/rules`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/rule-list.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_post-action.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)
- forms x95 (one per row, first is form 1): `POST /heritage/hadmin/rule/{id}/toggle` -> `HeritageAdminController@ruleToggle` (action)
- forms x95 (one per row, first is form 2): `DELETE /heritage/hadmin/rule/{id}` -> `HeritageAdminController@ruleDelete` (delete)

### Fields

**(no section heading)**

- [ ] Filter by Standard: (`standard_id`, select, options: `$standards` = $this->admin->standards(true); 11 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Back to standards (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving)
- [ ] Add Rule (`/heritage/hadmin/rule/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Apply (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Deactivate x95 (`POST /heritage/hadmin/rule/{id}/toggle`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Delete x95 (`DELETE /heritage/hadmin/rule/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Row links x95 (`heritage/hadmin/rule/{id}/edit`, e.g. `/heritage/hadmin/rule/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)

## S63. Add Accounting Standard

Route: `GET heritage/hadmin/standard/add` (`HeritageAdminController@standardAdd`)
Checked at: `/heritage/hadmin/standard/add`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/standard-add.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_standard-form.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /heritage/hadmin/standard/add` -> `HeritageAdminController@standardStore` (create)

### Fields

**(no section heading)**

- [ ] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value

**Standard Details**

- [ ] Code (`code`, text, required) : C saved on create | R shown on record page
- [ ] Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Country / Region (`country`, text, required) : C saved on create | R shown on record page
- [ ] Sort Order (`sort_order`, number) : C saved on create | R shown on record page
- [ ] Description (`description`, textarea) : C saved on create | R shown on record page

**Requirements**

- [ ] Historical Cost (`valuation_methods[]`, checkbox, choices: Historical Cost, Fair Value, Deemed Cost, Revaluation Model, Valuation, Nominal Value, Insurance Value, Replacement Cost) : C saved on create | R shown on record page
- [ ] Disclosure Requirements (`disclosure_requirements`, textarea) : C saved on create | R shown on record page

**Settings**

- [ ] Active Available for selection (`is_active`, checkbox) : C saved on create | R shown on record page
- [ ] Capitalisation Required Monetary value must be recorded (`capitalisation_required`, checkbox) : C saved on create | R shown on record page

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving)
- [ ] Add Standard (`POST /heritage/hadmin/standard/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving)

## S64. Edit Accounting Standard

Route: `GET heritage/hadmin/standard/{id}/edit` (`HeritageAdminController@standardEdit`)
Checked at: `/heritage/hadmin/standard/1/edit`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/standard-edit.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_standard-form.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `PUT /heritage/hadmin/standard/1` -> `HeritageAdminController@standardUpdate` (edit)

### Fields

**(no section heading)**

- [ ] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value

**Standard Details**

- [ ] Code (`code`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Country / Region (`country`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Sort Order (`sort_order`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Requirements**

- [ ] Historical Cost (`valuation_methods[]`, checkbox, choices: Historical Cost, Fair Value, Deemed Cost, Revaluation Model, Valuation, Nominal Value, Insurance Value, Replacement Cost) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Disclosure Requirements (`disclosure_requirements`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Settings**

- [ ] Active Available for selection (`is_active`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Capitalisation Required Monetary value must be recorded (`capitalisation_required`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Back (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving)
- [ ] Update Standard (`PUT /heritage/hadmin/standard/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving)

## S65. Accounting Standards

Route: `GET heritage/hadmin/standards` (`HeritageAdminController@standardList`)
Checked at: `/heritage/hadmin/standards`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/standard-list.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_post-action.blade.php`

Forms:

- forms x10 (one per row, first is form 0): `POST /heritage/hadmin/standard/{id}/toggle` -> `HeritageAdminController@standardToggle` (action)
- forms x10 (one per row, first is form 1): `DELETE /heritage/hadmin/standard/{id}` -> `HeritageAdminController@standardDelete` (delete)

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Add Standard (`/heritage/hadmin/standard/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Item links x10 (e.g. "Rules", "Rules") (`/heritage/hadmin/rules?standard_id=1`) : does what it says; result checked (opens the right page/record)
- [ ] Disable x10 (`POST /heritage/hadmin/standard/{id}/toggle`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Delete x10 (`DELETE /heritage/hadmin/standard/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Back to Settings (`/heritage/accounting/settings`) : does what it says; result checked (returns without saving)
- [ ] Row links x10 (`heritage/hadmin/standard/{id}/edit`, e.g. `/heritage/hadmin/standard/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)

## S66. Discover Our Heritage

Route: `GET heritage/index` (`HeritageController@landing`)
Checked at: `/heritage/index`

Views: `packages/ahg-heritage-manage/resources/views/landing.blade.php`

Same screen as S7 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/heritage/index` opens the same screen as S7 : does what it says; result checked (same heading, data and controls)

## S67. Contributor Leaderboard

Route: `GET heritage/leaderboard` (`HeritageController@leaderboard`)
Checked at: `/heritage/leaderboard`

Views: `packages/ahg-heritage-manage/resources/views/leaderboard.blade.php`

### Buttons and links

- [ ] All Time (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] This Month (`/heritage/leaderboard?period=month`) : does what it says; result checked (opens the right page/record)
- [ ] This Week (`/heritage/leaderboard?period=week`) : does what it says; result checked (opens the right page/record)
- [ ] Join Now (`/heritage/register`) : does what it says; result checked (opens the right page/record)
- [ ] Find Items to Contribute (`/heritage/search`) : does what it says; result checked (opens the right page/record)

## S68. Heritage doesn't fit into a single system - until now.

Route: `GET heritage/login` (`HeritageController@login`)
Checked at: `/heritage/login`

Same screen as S37 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/heritage/login` opens the same screen as S37 : does what it says; result checked (same heading, data and controls)

## S69. My Access Requests

Route: `GET heritage/my/access-requests` (`HeritageContributionController@myAccessRequests`)
Checked at: `/heritage/my/access-requests`

Views: `packages/ahg-heritage-manage/resources/views/my-access-requests.blade.php`

### Buttons and links

- [ ] All Requests (`/?status=`) : does what it says; result checked (opens the right page/record)
- [ ] Pending (`/?status=pending`) : does what it says; result checked (opens the right page/record)
- [ ] Approved (`/?status=approved`) : does what it says; result checked (opens the right page/record)
- [ ] Denied (`/?status=denied`) : does what it says; result checked (opens the right page/record)

## S70. My Contributions

Route: `GET heritage/my/contributions` (`HeritageContributionController@myContributions`)
Checked at: `/heritage/my/contributions`

Views: `packages/ahg-heritage-manage/resources/views/my-contributions.blade.php`

### Buttons and links

- [ ] All (`/heritage/my/contributions`) : does what it says; result checked (opens the right page/record)
- [ ] Pending (`/heritage/my/contributions?status=pending`) : does what it says; result checked (opens the right page/record)
- [ ] Approved (`/heritage/my/contributions?status=approved`) : does what it says; result checked (opens the right page/record)
- [ ] Rejected (`/heritage/my/contributions?status=rejected`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Collection (`/heritage/search`) : does what it says; result checked (opens the right page/record)

## S71. heritage/register

Route: `GET heritage/register` (`HeritageContributionController@contributorRegister`)
Checked at: `/heritage/register`

Views: `packages/ahg-heritage-manage/resources/views/contributor-register.blade.php`, `packages/ahg-heritage-manage/resources/views/contributor-register.blade.php`

Forms:

- form 0: `POST /heritage/register` -> `HeritageContributionController@contributorRegister` (create)

### Fields

**Join Our Community**

- [ ] Display Name (`display_name`, text, required) : C saved on create | R shown on record page
- [ ] Email Address (`email`, email, required) : C saved on create | R shown on record page
- [ ] Password (`password`, password, required) : C saved on create | R shown on record page
- [ ] Confirm Password (`confirm_password`, password, required) : C saved on create | R shown on record page
- [ ] I agree to the Terms and Conditions and understand that my contributions will be reviewed before publication (`agree_terms`, checkbox, required) : C saved on create | R shown on record page

### Buttons and links

- [ ] Terms and Conditions (`data-bs-toggle=modal data-bs-target=#termsModal href=#`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Create Account (`POST /heritage/register`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Sign In (`/heritage/contributor/login`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Heritage Portal (`/heritage`) : does what it says; result checked (returns without saving)
- [ ] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)

## S72. Heritage Asset Reports

Route: `GET heritage/reports` (`HeritageReportController@index`)
Checked at: `/heritage/reports`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/index.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] View Report (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] View Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] View Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x10 (e.g. "View", "View") (`/heritage/reports/asset-register?standard_id=1`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Dashboard (`/heritage/accounting`) : does what it says; result checked (returns without saving)

## S73. Asset Register Report

Route: `GET heritage/reports/asset-register` (`HeritageReportController@assetRegister`)
Checked at: `/heritage/reports/asset-register`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/asset-register.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] Standard (`standard_id`, select, options: `$standards` = $this->accounting->getAccountingStandards(); 11 on screen) : applies | clears | combined
- [ ] Class (`class_id`, select, options: `$classes` = $this->accounting->getAssetClasses(); 18 on screen) : applies | clears | combined
- [ ] Status (`status`, select, options: Dropdown Manager (`recognition_status`); 5 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Back to Reports (`/heritage/reports`) : does what it says; result checked (returns without saving)
- [ ] Row links x6 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record)

## S74. Movement Report

Route: `GET heritage/reports/movement` (`HeritageReportController@movement`)
Checked at: `/heritage/reports/movement`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/movement.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] From (`from`, date) : applies | clears | combined
- [ ] To (`to`, date) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Back to Reports (`/heritage/reports`) : does what it says; result checked (returns without saving)

## S75. Carrying Amount Roll-forward

Route: `GET heritage/reports/roll-forward` (`HeritageRollForwardController@index`)
Checked at: `/heritage/reports/roll-forward`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/roll-forward.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] From (`from`, date, required) : applies | clears | combined
- [ ] To (`to`, date, required) : applies | clears | combined
- [ ] Standard (`standard_id`, select, options: `$standards` = $accounting->getAccountingStandards(); 11 on screen) : applies | clears | combined
- [ ] Class (`class_id`, select, options: `$classes` = $accounting->getAssetClasses(); 18 on screen) : applies | clears | combined

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Run (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Row links (`/heritage/accounting/8`) : does what it says; result checked (opens the right page/record)

## S76. Valuation Report

Route: `GET heritage/reports/valuation` (`HeritageReportController@valuation`)
Checked at: `/heritage/reports/valuation`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/valuation.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record)
- [ ] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record)
- [ ] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record)
- [ ] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record)
- [ ] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record)
- [ ] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record)
- [ ] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record)
- [ ] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record)
- [ ] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record)
- [ ] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record)
- [ ] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record)
- [ ] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back to Reports (`/heritage/reports`) : does what it says; result checked (returns without saving)
- [ ] Row links x2 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record)

## S77. Request Access

Route: `GET heritage/request-access/{id?}` (`HeritageContributionController@requestAccess`)
Checked at: `/heritage/request-access/912541`

Views: `packages/ahg-heritage-manage/resources/views/request-access.blade.php`

Forms:

- form 0: `POST (none: posts to self)` (action)

### Fields

**Access Request Details**

- [ ] Purpose of Access (`purpose_id`, select, required, options: `$purposes` = DB::table('heritage_access_purpose') ->where('is_active', 1) ->orderBy('display_order') ->; 1 on screen) (CHECK: empty option list) : C saved by this form | R shown after save
- [ ] Institution/Organization (`institution_affiliation`, text) : C saved by this form | R shown after save
- [ ] Research Project/Description (`research_description`, textarea) : C saved by this form | R shown after save
- [ ] Justification (`justification`, textarea, required) : C saved by this form | R shown after save

**Terms & Conditions**

- [ ] I agree to use this material only for the stated purpose and will comply with any usage restrictions. (`(no name)`, checkbox, required) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save
- [ ] I agree to provide proper attribution when using or citing this material. (`(no name)`, checkbox, required) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save

### Buttons and links

- [ ] Cancel (`/index.php/ahgVoice/getSettings`) : does what it says; result checked (returns without saving)
- [ ] Submit Request (`POST (none: posts to self)`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S78. Review Queue

Route: `GET heritage/review` (`HeritageContributionController@reviewQueue`)
Checked at: `/heritage/review`

Views: `packages/ahg-heritage-manage/resources/views/review-queue.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [ ] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record)
- [ ] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record)
- [ ] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record)
- [ ] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record)
- [ ] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record)
- [ ] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)
- [ ] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record)
- [ ] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record)
- [ ] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record)
- [ ] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record)
- [ ] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record)
- [ ] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record)
- [ ] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record)
- [ ] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record)
- [ ] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record)
- [ ] All Types 0 (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record)

## S79. Review Queue

Route: `GET heritage/review-queue` (`HeritageContributionController@reviewQueue`)
Checked at: `/heritage/review-queue`

Views: `packages/ahg-heritage-manage/resources/views/review-queue.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Same screen as S78 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/heritage/review-queue` opens the same screen as S78 : does what it says; result checked (same heading, data and controls)

## S80. Review Contribution

Route: `GET heritage/review/{id}` (`HeritageContributionController@reviewContribution`)
Checked at: `/heritage/review/1`

Views: `packages/ahg-heritage-manage/resources/views/review-contribution.blade.php`

Forms:

- form 0: `POST /heritage/review/0` (action)

### Fields

**Decision**

- [ ] Review Notes (`notes`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Approve (`POST /heritage/review/0`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Reject (`POST /heritage/review/0`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Back to Queue (`/heritage/review-queue`) : does what it says; result checked (returns without saving)

## S81. Browse Collections

Route: `GET heritage/search` (`HeritageController@search`)
Checked at: `/heritage/search`

Views: `packages/ahg-heritage-manage/resources/views/search.blade.php`

Forms:

- form 0: `GET /heritage/search` -> `HeritageController@search` (filter)

### Fields

**(no section heading)**

- [ ] Search... (placeholder only, no label) (`q`, text) : applies | clears | combined

### Buttons and links

- [ ] [icon fas fa-search] (`GET /heritage/search`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Item links x18 (e.g. "France 9", "London 8") (`/heritage/search?q=&place%5B0%5D=901207`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Home (`/heritage`) : does what it says; result checked (returns without saving)
- [ ] (icon links) x2 (`{fallbackPlaceholder}`, e.g. `/debora-first-grandchild`) : each opens the right record; result checked (opens the right page/record)
- [ ] Debora - first grandchild (`/debora-first-grandchild`) : does what it says; result checked (opens the right page/record)
- [ ] Gilded Dining Suite (AI-generated 3D model) (`/side-chair-and-occasional-table-set`) : does what it says; result checked (opens the right page/record)
- [ ] [icon fas fa-archive fs-1 text-secondary] x8 (`{fallbackPlaceholder}`, e.g. `/context-1004-fill`) : each opens the right record; result checked (opens the right page/record)
- [ ] Context 2002 - Deposit (`/context-2002-deposit`) : does what it says; result checked (opens the right page/record)
- [ ] Context 1012 - Deposit (`/context-1012-deposit`) : does what it says; result checked (opens the right page/record)
- [ ] Context 2001 - Deposit (`/context-2001-deposit`) : does what it says; result checked (opens the right page/record)
- [ ] Context 2010 - Deposit (`/context-2010-deposit`) : does what it says; result checked (opens the right page/record)
- [ ] Context 1006 - Fill (`/context-1006-fill`) : does what it says; result checked (opens the right page/record)
- [ ] Context 1004 - Fill (`/context-1004-fill`) : does what it says; result checked (opens the right page/record)
- [ ] SF215 (`/sf215`) : does what it says; result checked (opens the right page/record)
- [ ] SF230 (`/sf230`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x6 : move between pages and keep filters

## S82. heritage/search-error

Route: `GET heritage/search-error` (`HeritageController@searchError`)
Checked at: `/heritage/search-error`

Views: `packages/ahg-heritage-manage/resources/views/search-error.blade.php`

### Buttons and links

- [ ] Try Again (`/heritage/search`) : does what it says; result checked (opens the right page/record)
- [ ] Heritage Home (`/heritage`) : does what it says; result checked (opens the right page/record)

## S83. Journey Through Time

Route: `GET heritage/timeline` (`HeritageController@timeline`)
Checked at: `/heritage/timeline`

Views: `packages/ahg-heritage-manage/resources/views/timeline.blade.php`

### Buttons and links

- [ ] Item links x6 (e.g. "Ancient World 5000 BCE - 499 CE Ancient ", "Medieval Period 500 - 1499 The Middle Ag") (`/heritage/timeline?period_id=1`) : does what it says; result checked (opens the right page/record)

## S84. Ancient World

Route: `GET heritage/timeline/{period_id}` (`HeritageController@timelinePeriod`)
Checked at: `/heritage/timeline/1`

Views: `packages/ahg-heritage-manage/resources/views/timeline.blade.php`

### Buttons and links

- [ ] Ancient (`/heritage/timeline?period_id=1`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x5 (e.g. "Medieval", "1500-1799") (`/heritage/timeline?period_id=2`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S85. Showing 9,311 results

Route: `GET heritage/trending` (`HeritageController@trending`)
Checked at: `/heritage/trending`

Forms:

- forms x3 (one per row, first is form 0): `GET /glam/browse` -> `DisplayController@browse` (filter)
- form 2: `POST /glam/cite` -> `CiteController@browse` (action)

### Fields

**Tab: Basic**

- [ ] Any field (`query`, text) [collapsed section] : applies | clears | combined
- [ ] Title (`title`, text) [collapsed section] : applies | clears | combined
- [ ] Identifier (`identifier`, text) [collapsed section] : applies | clears | combined
- [ ] Reference code (`referenceCode`, text) [collapsed section] : applies | clears | combined

**Tab: Content**

- [ ] Scope and content (`scopeAndContent`, text) [collapsed section] : applies | clears | combined
- [ ] Extent and medium (`extentAndMedium`, text) [collapsed section] : applies | clears | combined
- [ ] Archival history (`archivalHistory`, text) [collapsed section] : applies | clears | combined
- [ ] Acquisition (`acquisition`, text) [collapsed section] : applies | clears | combined

**Tab: Access Points**

- [ ] Creator (`creatorSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Subject (`subjectSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Place (`placeSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Genre (`genreSearch`, text) [collapsed section] : applies | clears | combined

**Tab: Dates**

- [ ] Date from (`startDate`, date) [collapsed section] : applies | clears | combined
- [ ] Date to (`endDate`, date) [collapsed section] : applies | clears | combined
- [ ] Date matching (`rangeType`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined

**Tab: Filters**

- [ ] Operator (`so[]`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined
- [ ] Search specific field (`sq[]`, text) [collapsed section] : applies | clears | combined
- [ ] Field (`sf[]`, select, options: not traced: built in a shared partial, component or script; 12 on screen) [collapsed section] : applies | clears | combined
- [ ] Sector (`type`, select, options: not traced: built in a shared partial, component or script; 6 on screen) [collapsed section] : applies | clears | combined
- [ ] Level of description (`level`, select, options: not traced: built in a shared partial, component or script; 28 on screen) [collapsed section] : applies | clears | combined
- [ ] Repository (`repo`, select (searchable), options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined
- [ ] Repository (`(no name)`, select-one) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : applies | clears | combined
- [ ] Digital objects (`hasDigital`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined
- [ ] All descriptions (`topLevel`, radio, choices: All descriptions, Top-level only) [collapsed section] : applies | clears | combined

**Advanced search options**

- [ ] (no label) (`showAdvanced`, hidden, value=1) : carried through on save with the right value

**Save This Search**

- [ ] Name (fills hidden `showAdvanced`, autocomplete, required) [in dialog] : used by the page script (not in a form); effect visible
- [ ] Make public (shareable link) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Global (visible to all users) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Notify me of new results (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] (no label) (`type`, hidden, value=archive) : carried through on save with the right value
- [ ] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value
- [ ] (no label) (`view`, hidden, value=table) : carried through on save with the right value
- [ ] (no label) (`limit`, hidden, value=10) : carried through on save with the right value
- [ ] (no label) (`sort`, hidden, value=popular) : carried through on save with the right value
- [ ] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value
- [ ] Search (`query`, text) : applies | clears | combined
- [ ] (no label) (`params[sort]`, hidden, value=popular) : carried through on save with the right value

**Semantic Search**

- [ ] (no label) (`type`, hidden, value=archive) : carried through on save with the right value
- [ ] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value
- [ ] (no label) (`view`, hidden, value=table) : carried through on save with the right value
- [ ] (no label) (`limit`, hidden, value=10) : carried through on save with the right value
- [ ] (no label) (`sort`, hidden, value=popular) : carried through on save with the right value
- [ ] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value
- [ ] Search query (`query`, text) [in dialog] : applies | clears | combined
- [ ] Expand search with synonyms (`semantic`, checkbox) [in dialog] : applies | clears | combined

### Buttons and links

- [ ] Item links x10 (e.g. "GLAM Type", "Creator") (`data-bs-toggle=collapse data-bs-target=#facetType`) : does what it says; result checked (section expands and collapses)
- [ ] Item links x25 (e.g. "All", "Photo/DAM 59") (`/glam/browse?topLevel=0&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Archive 9,311 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] All x9 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Item links x31 (e.g. "Engelbrecht Family 1", "AHG Donor 1") (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc&creator=830`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Advanced search options (`data-bs-toggle=collapse data-bs-target=#glamAdvancedSearchPanel`) : does what it says; result checked (section expands and collapses)
- [ ] Item links x5 (e.g. "All", "Library") (`/glam/browse?showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Archive (`/glam/browse?type=archive&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Gallery (`/glam/browse?type=gallery&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Basic (`data-bs-toggle=tab data-bs-target=#adv-basic listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Content (`data-bs-toggle=tab data-bs-target=#adv-content`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Access Points (`data-bs-toggle=tab data-bs-target=#adv-access`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Dates (`data-bs-toggle=tab data-bs-target=#adv-dates`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Filters (`data-bs-toggle=tab data-bs-target=#adv-filters`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Add criterion (`#add-field-search-btn listener:click; script refs #add-field-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Search x3 (`GET /glam/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Save Search (`data-bs-toggle=modal data-bs-target=#saveGlamSearchModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Save (`#glam-save-search-btn listener:click; script refs #glam-save-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Semantic Search (`data-bs-toggle=modal data-bs-target=#semanticSearchModal #openSemanticSearchBtn`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Archive (`/glam/browse?type=all&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Clear all (`/glam/browse?type=all`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`/glam/print?sort=popular`) : does what it says; result checked (print view opens with the right records)
- [ ] CSV (`/glam/exportCsv?sort=popular`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Cite (`POST /glam/cite`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Card view (`/glam/browse?type=archive&topLevel=0&view=card&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Grid view (`/glam/browse?type=archive&topLevel=0&view=grid&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Full width (`/glam/browse?type=archive&topLevel=0&view=full&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Marketplace-style tiles (`/glam/browse?type=archive&topLevel=0&view=tile&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Table view (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Visual graph (`/glam/browse?sort=popular&view=graph`) : does what it says; result checked (opens the right page/record)
- [ ] With digital objects (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc&hasDigital=1`) : does what it says; result checked (opens the right page/record)
- [ ] Top-level descriptions only (`/glam/browse?type=archive&topLevel=1&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Edit as grid (`/informationobject/grid?ids=1108%2C900685%2C903722%2C1343%2C903620%2C1349%2C913637%2C903714%2C1254758%2C903716`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] 10/page (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Sort: Date created (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Ascending (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] 10 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Ascending (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc&sortDir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Item links x10 (e.g. "30", "50") (`/glam/browse?type=archive&topLevel=0&view=table&limit=30&sort=popular&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Add to clipboard x10 (`script refs data-clipboard-type=informationObject [data-title] .clipboard; jquery-delegated:click button.clipboard`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Search tips (`/help/article/search-syntax-and-close-matches`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x10 (`{fallbackPlaceholder}`, e.g. `/3d-more-glb`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x6 : move between pages and keep filters

## Flags

- [ ] GET route changes data: `heritage/verify/{token}` - GET verifies a contributor token (writes)
- [ ] S2 `admin/heritage/oci/create`: hardcoded option list for `movement_type` (hardcoded list (revaluation, impairment, reversal, disposal))
- [ ] S3 `admin/heritage/valuers`: hardcoded option list for `active` (hardcoded list (1, 0)) - low: UI control values (page size, sort, yes/no)
- [ ] S4 `admin/heritage/valuers/create`: hardcoded option list for `active` (hardcoded list (1, 0)) - low: UI control values (page size, sort, yes/no)
- [ ] S5 `admin/heritage/valuers/{id}/edit`: hardcoded option list for `active` (hardcoded list (1, 0)) - low: UI control values (page size, sort, yes/no)
- [ ] S8 `heritage/access/request/{slug}`: empty option list for `purpose_id` (Purpose of Access)
- [ ] S14 `heritage/accounting/add-valuation/{id?}`: hardcoded option list for `valuation_method` (hardcoded class constant (`HeritageValuationService::METHODS`))
- [ ] S22 `heritage/admin/config`: hardcoded option list for `hero_effect` (hardcoded list (kenburns, fade, none))
- [ ] S24 `heritage/admin/featured-collections`: form 0 posts to `POST /heritage/admin/featured-collections`, which matches no route
- [ ] S24 `heritage/admin/featured-collections`: hardcoded option list for `source_type` (hardcoded list (archival, iiif))
- [ ] S24 `heritage/admin/featured-collections`: empty option list for `source_id_archival` (Select Archival Collection)
- [ ] S24 `heritage/admin/featured-collections`: empty option list for `source_id_iiif` (Select IIIF Collection)
- [ ] S26 `heritage/admin/hero-slides`: form 0 posts to `POST /heritage/admin/hero-slides`, which matches no route
- [ ] S26 `heritage/admin/hero-slides`: hardcoded option list for `overlay_type` (hardcoded list (gradient, solid, none))
- [ ] S26 `heritage/admin/hero-slides`: hardcoded option list for `text_position` (hardcoded list in Blade (@foreach over literal array))
- [ ] S26 `heritage/admin/hero-slides`: hardcoded option list for `cta_style` (hardcoded list (primary, secondary, light, outline))
- [ ] S27 `heritage/admin/popia`: form 1 posts to `POST /heritage/admin/popia`, which matches no route
- [ ] S27 `heritage/admin/popia`: hardcoded option list for `severity` (hardcoded list in Blade (@foreach over literal array))
- [ ] S27 `heritage/admin/popia`: hardcoded option list for `flag_type` (hardcoded list (personal_info, sensitive, children, health))
- [ ] S28 `heritage/admin/users`: form 1 posts to `POST /heritage/admin/users`, which matches no route
- [ ] S28 `heritage/admin/users`: empty option list for `trust_level` ((no label))
- [ ] S28 `heritage/admin/users`: empty option list for `trust_level_id` (Trust Level)
- [ ] S31 `heritage/analytics/content`: control "[icon fas fa-pencil-alt]" (a) has no handler found
- [ ] S33 `heritage/collection/{id}`: HTTP 500 on `/heritage/collection/3`: Internal Server Error InvalidArgumentException vendor/laravel/framework/src/Illuminate/View/FileViewFinder.php:138 View [collection-detail] not found.
- [ ] S45 `heritage/custodian/item/{id}`: alert on load: "Item not found."
- [ ] S48 `heritage/entity/{type}/{value}`: HTTP 500 on `/heritage/entity/person/Nelson%20Mandela`: Internal Server Error ErrorException packages/ahg-heritage-manage/resources/views/entity.blade.php:56 Undefined array key "entity_type"
- [ ] S51 `heritage/explore/{category}`: HTTP 500 on `/heritage/explore/people`: Internal Server Error Error packages/ahg-heritage-manage/resources/views/explore.blade.php:2 Cannot use object of type stdClass as array
- [ ] S77 `heritage/request-access/{id?}`: empty option list for `purpose_id` (Purpose of Access)
- [ ] S80 `heritage/review/{id}`: form 0 posts to `POST /heritage/review/0`, which matches no route
- [ ] S82 `heritage/search-error`: alert on load: "Search Error An error occurred during your search. Please try again. Try Again Heritage Home"
- [ ] Featured collection page errors: `/heritage/collection/{id}` returns HTTP 500 for every enabled featured collection (ids 1-6), `InvalidArgumentException: View [collection-detail] not found` at `HeritageController.php:723`; there is no `collection-detail.blade.php` in ahg-heritage-manage.
- [ ] Purpose of Access cannot be filled: `HeritageContributionController` (heritage/access/request) reads `heritage_access_purpose`, which has no `name` or `requires_approval` column; the purposes live in `heritage_purpose` (8 rows). Seeding `heritage_access_purpose` would render blank options, so it was left empty.
- [ ] Stub screens that pass no data: `adminUsers` (Trust Level select empty although `heritage_trust_level` has 6 rows), `adminFeaturedCollections` (archival and IIIF source selects empty although collections exist), `requestAccess` (heritage/request-access) and `reviewContribution` (heritage/review/{id} renders for any id with nothing in it).

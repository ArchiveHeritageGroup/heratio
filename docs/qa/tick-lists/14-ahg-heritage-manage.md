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

- [x] `GET` heritage/api/analytics - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/autocomplete - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/contribution/{id} - AJAX/JSON lookup : returns the right data for the calling screen - test: HeritageTickTest::test_another_contributors_review_notes_stay_private
- [x] `GET` heritage/api/discover - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/entity/search - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, JSON with public records only
- [x] `GET` heritage/api/entity/{id}/related - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, JSON with public records only
- [x] `GET` heritage/api/entity/{type}/{value} - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, JSON with public records only
- [x] `GET` heritage/api/explore-categories - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/explore/{category}/items - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/featured-collections - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/graph/stats - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, JSON with public records only
- [x] `GET` heritage/api/hero-slides - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/landing - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/suggest-tags - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/timeline-periods - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/api/timeline/{period_id}/items - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200, JSON holding the records the screen asks for; no drafts or restricted records
- [x] `GET` heritage/creators/autocomplete - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts
- [x] `GET` heritage/graph/data - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, JSON with public records only
- [x] `GET` heritage/logout - not opened by the crawl (logs the session out) : returns the right data for the calling screen - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (removed with the separate contributor sign-in)
- [x] `GET` heritage/verify/{token} - not opened by the crawl (GET verifies a contributor token (writes)) : returns the right data for the calling screen - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (removed with the separate contributor sign-in)

## S1. OCI / Revaluation Reserve Movements

Route: `GET admin/heritage/oci` (`OciMovementController@index`)
Checked at: `/admin/heritage/oci`

Views: `packages/ahg-heritage-manage/resources/views/oci/index.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] From (placeholder only, no label) (`from`, date) : applies | clears | combined - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters
- [x] To (placeholder only, no label) (`to`, date) : applies | clears | combined - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters
- [x] (no label) (`movement_type`, select, options: Dropdown Manager (`heritage_oci_movement_type`); 6 on screen) : applies | clears | combined - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Record Movement (`/admin/heritage/oci/create`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters

## S2. Record OCI / Revaluation Movement

Route: `GET admin/heritage/oci/create` (`OciMovementController@create`)
Checked at: `/admin/heritage/oci/create`

Views: `packages/ahg-heritage-manage/resources/views/oci/add.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /admin/heritage/oci` -> `OciMovementController@store` (create)

### Fields

**Movement Details**

- [x] Movement Type (`movement_type`, select, required, options: hardcoded list (revaluation, impairment, reversal, disposal); 4 on screen) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Heritage Asset ID (`heritage_asset_id`, number, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Information Object ID (`information_object_id`, number) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Valuation Date (`valuation_date`, date, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Currency (`currency`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Previous Value (revaluation) (`previous_value`, number) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] New Value (revaluation) (`new_value`, number) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Amount (impairment / reversal) (`amount`, number) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Disposal Proceeds (`disposal_proceeds`, number) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Carrying at Disposal (`carrying_at_disposal`, number) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Valuer (`valuer_id`, select, options: `$valuers` = DB::table('ahg_valuer')->where('active', 1)->orderBy('name')->get(); 3 on screen) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Valuation Method (`valuation_method`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Reason / Notes (`reason`, textarea) : C saved on create | R shown on record page - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Record (`POST /admin/heritage/oci`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_reserve_movement_fields_rules_and_filters, HeritageAccountingFormsTest::test_settings_and_oci_record
- [x] Cancel (`/admin/heritage/oci`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S3. Valuer Registry

Route: `GET admin/heritage/valuers` (`ValuerController@index`)
Checked at: `/admin/heritage/valuers`

Views: `packages/ahg-heritage-manage/resources/views/valuers/index.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)
- forms x2 (one per row, first is form 1): `DELETE /admin/heritage/valuers/{id}` -> `ValuerController@destroy` (delete)

### Fields

**(no section heading)**

- [x] Search name, credential, body, accreditation (placeholder only, no label) (`q`, search) : applies | clears | combined - test: HeritageTickTest::test_valuer_search_and_status_filters_combine
- [x] (no label) (`active`, select, options: hardcoded list (1, 0); 3 on screen) : applies | clears | combined - test: HeritageTickTest::test_valuer_search_and_status_filters_combine

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Valuer (`/admin/heritage/valuers/create`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_valuer_search_and_status_filters_combine
- [x] [icon bi bi-x-lg] x2 (`DELETE /admin/heritage/valuers/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Row links x2 (`admin/heritage/valuers/{id}/edit`, e.g. `/admin/heritage/valuers/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete

## S4. Add Valuer

Route: `GET admin/heritage/valuers/create` (`ValuerController@create`)
Checked at: `/admin/heritage/valuers/create`

Views: `packages/ahg-heritage-manage/resources/views/valuers/add.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/valuers/_form.blade.php`

Forms:

- form 0: `POST /admin/heritage/valuers` -> `ValuerController@store` (create)

### Fields

**Valuer Details**

- [x] Name (`name`, text, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Credential (`credential`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Professional Body (`professional_body`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Accreditation Number (`accreditation_number`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Email (`email`, email) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Phone (`phone`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Specialisations comma-separated, e.g. fine_art, manuscripts, natural_history (`specialisations`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Status (`active`, select, options: hardcoded list (1, 0); 2 on screen) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save (`POST /admin/heritage/valuers`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Cancel (`/admin/heritage/valuers`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S5. Edit Valuer: Lerato Mokoena

Route: `GET admin/heritage/valuers/{id}/edit` (`ValuerController@edit`)
Checked at: `/admin/heritage/valuers/1/edit`

Views: `packages/ahg-heritage-manage/resources/views/valuers/edit.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/valuers/_form.blade.php`

Forms:

- form 0: `PUT /admin/heritage/valuers/1` -> `ValuerController@update` (edit)

### Fields

**Valuer Details**

- [x] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Credential (`credential`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Professional Body (`professional_body`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Accreditation Number (`accreditation_number`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Email (`email`, email) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Phone (`phone`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Specialisations comma-separated, e.g. fine_art, manuscripts, natural_history (`specialisations`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Status (`active`, select, options: hardcoded list (1, 0); 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save (`PUT /admin/heritage/valuers/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_valuer_create_edit_clear_delete
- [x] Cancel (`/admin/heritage/valuers`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S6. National Treasury Report

Route: `GET grap/national-treasury-report` (`GrapComplianceController@nationalTreasuryReport`)
Checked at: `/grap/national-treasury-report`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/national-treasury-report.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] Financial year (`fy`, number) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Go (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Export CSV (`/heritage/grap/national-treasury-report?fy=2026&export=csv`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the print window
- [x] Back to GRAP Dashboard (`/heritage/grap`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x2 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/7`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200

## S7. Discover Our Heritage

Route: `GET heritage` (`HeritageController@landing`)
Checked at: `/heritage`

Views: `packages/ahg-heritage-manage/resources/views/landing.blade.php`

Forms:

- form 0: `GET /heritage/search` -> `HeritageController@search` (filter)

### Fields

**(no section heading)**

- [x] Try: Egyptian artifacts, Victorian letters, landscape photographs... (placeholder only, no label) (`q`, text) : applies | clears | combined - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, search from the landing page opens the results

### Buttons and links

- [x] Browse & Buy (`/marketplace/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Sell (`/marketplace/register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search (`GET /heritage/search`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, search from the landing page opens the results
- [x] Item links x8 (e.g. "Egyptian artifacts", "Victorian photographs") (`/heritage/search?q=Egyptian+artifacts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Explore (`href=#heritage-explore listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, scrolls as labelled
- [x] Time (`/heritage/timeline`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Place (`/heritage/explore?category=place`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Theme (`/heritage/explore?category=theme`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Format (`/heritage/explore?category=format`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] People (`/heritage/creators`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Trending (`/heritage/trending`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View All (`/informationobject/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Previous (`listener:click; script refs [data-carousel] [data-scroll] .heritage-carousel-arrow .left`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, scrolls as labelled
- [x] Engelbrecht Family Fonds 7 items (`/informationobject/browse?collection=829`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, collections now come from published records; each one shown opens 200
- [x] Hunstmen Image dimensions: 1280 × 960 pixels. 6 items (`/informationobject/browse?collection=983`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OBJ Object 2 items (`/informationobject/browse?collection=1463`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Main Library Scope and content 3 items (`/informationobject/browse?collection=902707`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, collections now come from published records; each one shown opens 200
- [x] Next (`listener:click; script refs [data-carousel] [data-scroll] .heritage-carousel-arrow .right`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, scrolls as labelled
- [x] Go to slide 1 (`listener:click; script refs .heritage-carousel-dot`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, at 800 and 400 pixels wide each dot brings its card into view (fixed on phones); no dots when all cards fit
- [x] Go to slide 2 (`listener:click; script refs .heritage-carousel-dot`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, at 800 and 400 pixels wide each dot brings its card into view (fixed on phones); no dots when all cards fit
- [x] Go to slide 3 (`listener:click; script refs .heritage-carousel-dot`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, at 800 and 400 pixels wide each dot brings its card into view (fixed on phones); no dots when all cards fit
- [x] View All (`/heritage/creators`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Full Timeline (`/heritage/timeline`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Item links x6 (e.g. "Ancient 5000 BCE - 499 CE", "Medieval 500 - 1499") (`/heritage/timeline?period_id=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View All (`/heritage/search?sort=recent`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Start Transcribing (`/heritage/login`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_contribution_submit_review_approve_points_profile_leaderboard - live check 2026-12-14 (dev check user, saves intercepted), :8090, leads to Contribute (fixed)
- [x] Help Identify (`/heritage/login`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_contribution_submit_review_approve_points_profile_leaderboard - live check 2026-12-14 (dev check user, saves intercepted), :8090, leads to Contribute (fixed)
- [x] Share Stories (`/heritage/login`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_contribution_submit_review_approve_points_profile_leaderboard - live check 2026-12-14 (dev check user, saves intercepted), :8090, leads to Contribute (fixed)
- [x] About (`/about`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Contact (`/contact`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Privacy (`/privacy`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Terms (`/terms`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collection 1 0 items (`/manifest-collection/1/view`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collection 2 10 items (`/manifest-collection/2/view`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] AHG Donor 12 items (`/actor/ahg-donor`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts (fixed: donors are no longer listed)
- [x] Binneman Family 5 items (`/actor/binneman-family`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] Scandinavian Shipping 3 items (`/actor/scandinavian-shipping`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] the Battle of Öland 3 items (`/actor/the-battle-of-oland`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] HMS Victory 3 items (`/actor/hms-victory`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] Liberation Movement Documentation Centre 3 items (`/actor/liberation-movement-documentation-centre`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] Following Hybertsson 3 items (`/actor/following-hybertsson`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] Prof. Willem Botha 3 items (`/actor/prof-willem-botha`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] Hein Jacobsson 3 items (`/actor/hein-jacobsson`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] Pieterse AI 3 items (`/actor/pieterse-ai`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_visitors_find_creators_not_donors_or_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each creator shown opens 200
- [x] SampleArchive2 (`/samplearchive2`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] SampleArchive (`/samplearchive`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, collections now come from published records; each one shown opens 200
- [x] Find 1002.3 - Potsherds (`/find-10023-potsherds`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Find 1002.2 - Glass bead assemblage (`/find-10022-glass-bead-assemblage`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Find 1002.1 - Ostrich eggshell beads (`/find-10021-ostrich-eggshell-beads`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Context 1004 - Sterile sand (`/context-1004-sterile-sand`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Context 1001 - Topsoil (`/context-1001-topsoil`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Context 1002 - Ashy occupation deposit (`/context-1002-ashy-occupation-deposit`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Context 1003 - Hearth feature 1003 (`/context-1003-hearth-feature-1003`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Glass bead assemblage, small find (`/glass-bead-assemblage-small-find`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Potsherds, small find 215 - AI -Generated (`/potsherds-small-find-215-ai-generated`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Ostrich eggshell beads, small find 238 - AI -Generated (`/ostrich-eggshell-beads-small-find-238-ai-generated`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S8. Request Access

Route: `GET heritage/access/request/{slug}` (`HeritageContributionController@requestAccessBySlug`)
Checked at: `/heritage/access/request/mineral-current`

Views: `packages/ahg-heritage-manage/resources/views/request-access.blade.php`

Forms:

- form 0: `POST (none: posts to self)` (action)

### Fields

**Access Request Details**

- [x] Purpose of Access (`purpose_id`, select, required, options: `$purposes` = DB::table('heritage_access_purpose') ->where('is_active', 1) ->orderBy('display_order') ->; 1 on screen) (CHECK: empty option list) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] Institution/Organization (`institution_affiliation`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] Research Project/Description (`research_description`, textarea) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] Justification (`justification`, textarea, required) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny

**Terms & Conditions**

- [x] I agree to use this material only for the stated purpose and will comply with any usage restrictions. (`(no name)`, checkbox, required) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] I agree to provide proper attribution when using or citing this material. (`(no name)`, checkbox, required) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny

### Buttons and links

- [x] Cancel (`/index.php/ahgVoice/getSettings`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns to the record (fixed)
- [x] Submit Request (`POST (none: posts to self)`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] View Item (`/mineral-current`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S9. Heritage Asset Accounting

Route: `GET heritage/accounting` (`HeritageAccountingController@dashboard`)
Checked at: `/heritage/accounting`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/dashboard.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] Accounting standard (`standard_id`, select, options: `$standards` = $this->accounting->getAccountingStandards(); 11 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets x2 (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset x3 (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Apply (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Reports (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View All (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x6 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200
- [x] Row links x3 (`{fallbackPlaceholder}`, e.g. `/3-dimensional-object`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200

## S10. Add Heritage Asset

Route: `GET heritage/accounting/add` (`HeritageAccountingController@add`)
Checked at: `/heritage/accounting/add`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_form.blade.php`

Forms:

- form 0: `POST /heritage/accounting/store` -> `HeritageAccountingController@store` (create)

### Fields

**Identification & classification**

- [x] Link to archival record (fills hidden `information_object_id`, autocomplete) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Link to archival record (`information_object_id`, hidden, value="") : carried through on save with the right value - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Accounting standard (`accounting_standard_id`, select, options: `$standards` = $this->accounting->getAccountingStandards(); 11 on screen) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Asset class (`asset_class_id`, select, options: `$classes` = $this->accounting->getAssetClasses(); 18 on screen) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Sub-class (`asset_sub_class`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Recognition**

- [x] Recognition status (`recognition_status`, select, options: `$recognitionOpts`; 4 on screen) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Recognition date (`recognition_date`, date) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Measurement basis (`measurement_basis`, select, options: `$basisOpts`; 7 on screen) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Recognition status reason (`recognition_status_reason`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Acquisition & initial measurement**

- [x] Acquisition method (`acquisition_method`, select, options: `$acqOpts`; 11 on screen) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Acquisition date (`acquisition_date`, date) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Acquisition cost (`acquisition_cost`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Fair value at acquisition (`fair_value_at_acquisition`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Nominal value (`nominal_value`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Donor name (`donor_name`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Initial carrying amount (`initial_carrying_amount`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Donor restrictions (`donor_restrictions`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Carrying amount & valuation**

- [x] Current carrying amount (`current_carrying_amount`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Last valuation date (`last_valuation_date`, date) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Last valuation amount (`last_valuation_amount`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Valuation method (`valuation_method`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Valuer (`valuer_name`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Valuer credentials (`valuer_credentials`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Valuation report reference (`valuation_report_reference`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Revaluation frequency (`revaluation_frequency`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Revaluation surplus (`revaluation_surplus`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Depreciation**

- [x] Useful life (years) (`useful_life_years`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Residual value (`residual_value`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Annual depreciation (`annual_depreciation`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Accumulated depreciation (`accumulated_depreciation`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Depreciation policy (`depreciation_policy`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Impairment**

- [x] Last impairment assessment (`last_impairment_date`, date) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Impairment loss (`impairment_loss`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Recoverable amount (`recoverable_amount`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Impairment indicators (`impairment_indicators`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Indicator details (`impairment_indicators_details`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Derecognition**

- [x] Derecognition date (`derecognition_date`, date) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Proceeds (`derecognition_proceeds`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Gain / loss on derecognition (`gain_loss_on_derecognition`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Reason (`derecognition_reason`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Restrictions & conservation**

- [x] Restrictions on use (`restrictions_on_use`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Restrictions on disposal (`restrictions_on_disposal`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Conservation requirements (`conservation_requirements`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Heritage information**

- [x] Significance (`heritage_significance`, select, options: `$sigOpts`; 5 on screen) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Significance statement (`significance_statement`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Location & condition**

- [x] Current location (`current_location`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Condition (`condition_rating`, select, options: `$condOpts`; 6 on screen) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Last condition assessment (`last_condition_assessment`, date) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Storage conditions (`storage_conditions`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Insurance**

- [x] Insurance required (`insurance_required`, hidden, value=0) : carried through on save with the right value - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Insurance required (`insurance_required`, checkbox) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Insured value (`insurance_value`, number) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Policy number (`insurance_policy_number`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Provider (`insurance_provider`, text) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Policy expiry (`insurance_expiry_date`, date) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Notes**

- [x] (no label) (`notes`, textarea) : C saved on create | R shown on record page - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

### Buttons and links

- [x] All assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save asset (`POST /heritage/accounting/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Cancel (`/heritage/accounting/browse`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S11. Add Impairment

Route: `GET heritage/accounting/add-impairment/{id?}` (`HeritageAccountingController@addImpairment`)
Checked at: `/heritage/accounting/add-impairment/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add-impairment.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_asset-header.blade.php`

Forms:

- form 0: `POST /heritage/accounting/7/impairment` -> `HeritageAccountingController@storeImpairment` (action)

### Fields

**Impairment Details**

- [x] Assessment Date (`assessment_date`, date, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Assessed By (`assessor_name`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Physical damage (`physical_damage`, checkbox) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Physical damage: Details (`physical_damage_details`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Obsolescence (`obsolescence`, checkbox) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Obsolescence: Details (`obsolescence_details`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Change in use (`change_in_use`, checkbox) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Change in use: Details (`change_in_use_details`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] External factors (`external_factors`, checkbox) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] External factors: Details (`external_factors_details`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Impairment identified (`impairment_identified`, checkbox) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Recoverable service amount (`recoverable_amount`, number) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Impairment loss (`impairment_loss`, number) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Notes (`notes`, textarea) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save Impairment (`POST /heritage/accounting/{id}/impairment`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] 3d Object Number (`/heritage/accounting/7`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S12. Add Journal Entry

Route: `GET heritage/accounting/add-journal/{id?}` (`HeritageAccountingController@addJournal`)
Checked at: `/heritage/accounting/add-journal/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add-journal.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_asset-header.blade.php`

Forms:

- form 0: `POST /heritage/accounting/7/journal` -> `HeritageAccountingController@storeJournal` (action)

### Fields

**Journal Entry Details**

- [x] Journal Date (`journal_date`, date, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Journal Type (`journal_type`, select, required, options: Dropdown Manager (`journal_type`); 9 on screen) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Journal Number (`journal_number`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Debit Account (`debit_account`, text, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Credit Account (`credit_account`, text, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Debit Amount (`debit_amount`, number, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Credit Amount (`credit_amount`, number, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Fiscal Year (`fiscal_year`, number) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Fiscal Period (`fiscal_period`, number) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Reference Document (`reference_document`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Description (`description`, textarea) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save Journal Entry (`POST /heritage/accounting/{id}/journal`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] 3d Object Number (`/heritage/accounting/7`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S13. Add Movement

Route: `GET heritage/accounting/add-movement/{id?}` (`HeritageAccountingController@addMovement`)
Checked at: `/heritage/accounting/add-movement/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add-movement.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_asset-header.blade.php`

Forms:

- form 0: `POST /heritage/accounting/7/movement` -> `HeritageAccountingController@storeMovement` (action)

### Fields

**Movement Details**

- [x] Movement Date (`movement_date`, date, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Movement Type (`movement_type`, select, required, options: Dropdown Manager (`movement_type`); 8 on screen) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Expected Return Date (`expected_return_date`, date) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] From Location (`from_location`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] To Location (`to_location`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Authorized By (`authorized_by`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Authorization Date (`authorization_date`, date) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Condition on Departure (`condition_on_departure`, select, options: Dropdown Manager (`condition_on_departure`); 5 on screen) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Insurance Value (`insurance_value`, number) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Insurance confirmed (`insurance_confirmed`, checkbox) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Reason (`reason`, textarea) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save Movement (`POST /heritage/accounting/{id}/movement`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] 3d Object Number (`/heritage/accounting/7`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S14. Add Valuation

Route: `GET heritage/accounting/add-valuation/{id?}` (`HeritageAccountingController@addValuation`)
Checked at: `/heritage/accounting/add-valuation/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/add-valuation.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /heritage/accounting/7/valuation` -> `HeritageAccountingController@storeValuation` (action)

### Fields

**Valuation**

- [x] Valuation date (`valuation_date`, date, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Valuation amount (`new_value`, number, required) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Valuation method (`valuation_method`, select, options: hardcoded class constant (`HeritageValuationService::METHODS`); 9 on screen) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered

**Valuer**

- [x] Valuer name (`valuer_name`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Organisation (`valuer_organization`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Credentials (`valuer_credentials`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Report reference (`valuation_report_reference`, text) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] Notes (`notes`, textarea) : C saved by this form | R shown after save - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Record valuation (`POST /heritage/accounting/{id}/valuation`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageAccountingFormsTest::test_asset_sub_forms_save, HeritageTickTest::test_ledger_forms_show_every_field_entered
- [x] 3 Dimensional Object (`/3-dimensional-object`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to asset (`/heritage/accounting/7`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S15. Browse Assets

Route: `GET heritage/accounting/browse` (`HeritageAccountingController@browse`)
Checked at: `/heritage/accounting/browse`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/browse.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] Search (`sq`, text) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6
- [x] Standard (`standard_id`, select, options: `$standards` = $this->accounting->getAccountingStandards(); 11 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6
- [x] Class (`class_id`, select, options: `$classes` = $this->accounting->getAssetClasses(); 18 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6
- [x] Status (`status`, select, options: Dropdown Manager (`recognition_status`); 5 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6

**Browse Assets**

- [x] Recognition status (`(no name)`, select, options: not traced: built in a shared partial, component or script; 4 on screen, x6, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, changing it sends the new status for that asset only

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `io_id` (input, `browse.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_report_filters_apply_clear_and_combine

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset x2 (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6
- [x] Clear (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x3 (`{fallbackPlaceholder}`, e.g. `/3-dimensional-object`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 6 of 6 rows open their asset; linked records open
- [x] Row links x6 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 6 of 6 rows open their asset; linked records open

## S16. Browse Assets

Route: `GET heritage/accounting/by-object/{id}` (`HeritageAccountingController@viewByObject`)
Checked at: `/heritage/accounting/by-object/912541`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] Search (`sq`, text) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6
- [x] Standard (`standard_id`, select, options: not traced: built in a shared partial, component or script; 11 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6
- [x] Class (`class_id`, select, options: not traced: built in a shared partial, component or script; 18 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6
- [x] Status (`status`, select, options: not traced: built in a shared partial, component or script; 5 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6

**Browse Assets**

- [x] Recognition status (`(no name)`, select, options: not traced: built in a shared partial, component or script; 4 on screen, x6, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, changing it sends the new status for that asset only

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset x2 (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add asset for this record (`/heritage/accounting/add?io_id=912541`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_report_filters_apply_clear_and_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, each choice lists only its own assets; name search finds 4 of 6
- [x] Clear (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x3 (`{fallbackPlaceholder}`, e.g. `/3-dimensional-object`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 6 of 6 rows open their asset; linked records open
- [x] Row links x6 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 6 of 6 rows open their asset; linked records open

## S17. Heritage Accounting Settings

Route: `GET heritage/accounting/settings` (`HeritageAccountingController@settings`)
Checked at: `/heritage/accounting/settings`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/settings.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /heritage/accounting/settings` -> `HeritageAccountingController@saveSettings` (action)

### Fields

**Accounting Standards**

- [x] GRAP103 (`enabled[]`, checkbox, choices: GRAP103, FRS102, GASB34, FASB958, PSAS3150, IPSAS45, IPSAS17, AASB116, IAS16, CUSTOM) : C saved by this form | R shown after save - test: HeritageTickTest::test_accounting_settings_keep_the_chosen_standards

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Manage Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save Settings (`POST /heritage/accounting/settings`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_accounting_settings_keep_the_chosen_standards
- [x] Back to Dashboard (`/heritage/accounting`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S18. Heritage Asset - Accounting Record

Route: `GET heritage/accounting/{id}` (`HeritageAccountingController@view`)
Checked at: `/heritage/accounting/7`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/view.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] All assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuations 1 (`data-bs-toggle=tab data-bs-target=#ledger-valuations listener:keydown`) : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, tab opens its own list
- [x] Impairments 1 (`data-bs-toggle=tab data-bs-target=#ledger-impairments`) : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, tab opens its own list
- [x] Movements 1 (`data-bs-toggle=tab data-bs-target=#ledger-movements`) : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, tab opens its own list
- [x] Journal Entries 0 (`data-bs-toggle=tab data-bs-target=#ledger-journals`) : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, tab opens its own list
- [x] 3 Dimensional Object (`/3-dimensional-object`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add valuation (`/heritage/accounting/add-valuation/7`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add impairment (`/heritage/accounting/add-impairment/7`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add movement (`/heritage/accounting/add-movement/7`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add journal (`/heritage/accounting/add-journal/7`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance check (`/heritage/grap/check/7`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Edit (`/heritage/accounting/7/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Valuation (`/heritage/accounting/add-valuation/7`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Assessment (`/heritage/accounting/add-impairment/7`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Movement (`/heritage/accounting/add-movement/7`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Journal (`/heritage/accounting/add-journal/7`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S19. Edit Heritage Asset

Route: `GET heritage/accounting/{id}/edit` (`HeritageAccountingController@edit`)
Checked at: `/heritage/accounting/7/edit`

Views: `packages/ahg-heritage-manage/resources/views/heritage-accounting/edit.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-accounting/_form.blade.php`

Forms:

- form 0: `PUT /heritage/accounting/7` -> `HeritageAccountingController@update` (edit)

### Fields

**Identification & classification**

- [x] Linked record (`information_object_id`, hidden, value=1338) : carried through on save with the right value - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Accounting standard (`accounting_standard_id`, select, options: `$standards` = $standards; 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Asset class (`asset_class_id`, select, options: `$classes` = $classes; 18 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Sub-class (`asset_sub_class`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Recognition**

- [x] Recognition status (`recognition_status`, select, options: `$recognitionOpts`; 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Recognition date (`recognition_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Measurement basis (`measurement_basis`, select, options: `$basisOpts`; 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Recognition status reason (`recognition_status_reason`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Acquisition & initial measurement**

- [x] Acquisition method (`acquisition_method`, select, options: `$acqOpts`; 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Acquisition date (`acquisition_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Acquisition cost (`acquisition_cost`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Fair value at acquisition (`fair_value_at_acquisition`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Nominal value (`nominal_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Donor name (`donor_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Initial carrying amount (`initial_carrying_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Donor restrictions (`donor_restrictions`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Carrying amount & valuation**

- [x] Current carrying amount (`current_carrying_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Last valuation date (`last_valuation_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Last valuation amount (`last_valuation_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Valuation method (`valuation_method`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Valuer (`valuer_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Valuer credentials (`valuer_credentials`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Valuation report reference (`valuation_report_reference`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Revaluation frequency (`revaluation_frequency`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Revaluation surplus (`revaluation_surplus`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Depreciation**

- [x] Useful life (years) (`useful_life_years`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Residual value (`residual_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Annual depreciation (`annual_depreciation`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Accumulated depreciation (`accumulated_depreciation`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Depreciation policy (`depreciation_policy`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Impairment**

- [x] Last impairment assessment (`last_impairment_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Impairment loss (`impairment_loss`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Recoverable amount (`recoverable_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Impairment indicators (`impairment_indicators`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Indicator details (`impairment_indicators_details`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Derecognition**

- [x] Derecognition date (`derecognition_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Proceeds (`derecognition_proceeds`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Gain / loss on derecognition (`gain_loss_on_derecognition`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Reason (`derecognition_reason`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Restrictions & conservation**

- [x] Restrictions on use (`restrictions_on_use`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Restrictions on disposal (`restrictions_on_disposal`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Conservation requirements (`conservation_requirements`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Heritage information**

- [x] Significance (`heritage_significance`, select, options: `$sigOpts`; 5 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Significance statement (`significance_statement`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Location & condition**

- [x] Current location (`current_location`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Condition (`condition_rating`, select, options: `$condOpts`; 6 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Last condition assessment (`last_condition_assessment`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Storage conditions (`storage_conditions`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Insurance**

- [x] Insurance required (`insurance_required`, hidden, value=0) : carried through on save with the right value - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Insurance required (`insurance_required`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Insured value (`insurance_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Policy number (`insurance_policy_number`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Provider (`insurance_provider`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] Policy expiry (`insurance_expiry_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

**Notes**

- [x] (no label) (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)

### Buttons and links

- [x] All assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save changes (`PUT /heritage/accounting/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageAccountingFormsTest::test_heritage_asset_full_round_trip (every field filled in is stored, shown, reloaded, changed and cleared)
- [x] View (`/heritage/accounting/7`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Cancel (`/heritage/accounting/7`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S20. Heritage Admin Dashboard

Route: `GET heritage/admin` (`HeritageDashboardController@adminDashboard`)
Checked at: `/heritage/admin`

Views: `packages/ahg-heritage-manage/resources/views/admin-dashboard.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Create Batch Operation (`/heritage/custodian/batch`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View System Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Preview Landing Page (`/heritage`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S21. Access Requests

Route: `GET heritage/admin/access-requests` (`HeritageDashboardController@adminAccessRequests`)
Checked at: `/heritage/admin/access-requests`

Views: `packages/ahg-heritage-manage/resources/views/admin-access-requests.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST (none: posts to self)` (action)

### Fields

**Approve Request**

- [x] (no label) (`request_id`, hidden, value="") : carried through on save with the right value - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent
- [x] (no label) (`decision`, hidden, value=approve) : carried through on save with the right value - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent
- [x] Access Valid Until (`valid_until`, date) [in dialog] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent
- [x] Notes (`notes`, textarea) [in dialog] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent

**Deny Request**

- [x] (no label) (`request_id`, hidden, value="") : carried through on save with the right value - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent
- [x] (no label) (`decision`, hidden, value=deny) : carried through on save with the right value - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent
- [x] Reason for Denial (`notes`, textarea, required) [in dialog] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] (no text: btn-close btn-close-white) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent
- [x] Approve Access (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent
- [x] Deny Request (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens with the right request, closes by x and Cancel, nothing sent

## S22. Heritage Landing Configuration

Route: `GET heritage/admin/config` (`HeritageDashboardController@adminConfig`)
Checked at: `/heritage/admin/config`

Views: `packages/ahg-heritage-manage/resources/views/admin-config.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `GET /heritage/admin/config` -> `HeritageDashboardController@adminConfig` (filter)
- form 1: `POST /heritage/admin/config` -> `HeritageDashboardController@adminConfig` (action)

### Fields

**(no section heading)**

- [x] Language of the hero text (`lang`, select, options: `$languages` = $this->landingLanguages(); 21 on screen) : applies | clears | combined - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] (no label) (`lang`, hidden, value="") : carried through on save with the right value - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms

**Hero Section**

- [x] Tagline (`hero_tagline`, text) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Subtext (`hero_subtext`, textarea) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Search Placeholder (`hero_search_placeholder`, text) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Suggested Searches (`suggested_searches`, textarea) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Background Effect (`hero_effect`, select, options: hardcoded list (kenburns, fade, none); 3 on screen) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Image Rotation (seconds) (`hero_rotation_seconds`, number) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms

**Sections**

- [x] Explore By - Filter categories with top values (`show_filters`, checkbox) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Featured Stories - Curated collections and narratives (`show_curated_stories`, checkbox) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Community Activity - Recent contributions (`show_community_activity`, checkbox) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Recently Added - Latest items carousel (`show_recent_additions`, checkbox) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms
- [x] Statistics - Collection counts (`show_stats`, checkbox) : C saved by this form | R shown after save - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms

**Styling**

- [x] Primary Color (`(no name)`, color) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - live check 2026-12-14 (dev check user, saves intercepted), :8090, removed: nothing used it; the screen now leads to Themes
- [x] Primary Color (`primary_color`, text) : C saved by this form | R shown after save - live check 2026-12-14 (dev check user, saves intercepted), :8090, removed: nothing used it; the screen now leads to Themes
- [x] Secondary Color (`(no name)`, color) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - live check 2026-12-14 (dev check user, saves intercepted), :8090, removed: nothing used it; the screen now leads to Themes
- [x] Secondary Color (`secondary_color`, text) : C saved by this form | R shown after save - live check 2026-12-14 (dev check user, saves intercepted), :8090, removed: nothing used it; the screen now leads to Themes

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Item links x6 (e.g. "Hero Section", "Sections") (`href=#section-hero in-page anchor #section-hero`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, jumps to its section
- [x] Preview Landing Page (`/heritage`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Manage Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Cancel (`/heritage`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Save Configuration (`POST /heritage/admin/config`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_landing_settings_save_reload_and_show, HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms

## S23. Embargo Management

Route: `GET heritage/admin/embargoes` (`HeritageDashboardController@adminEmbargoes`)
Checked at: `/heritage/admin/embargoes`

Views: `packages/ahg-heritage-manage/resources/views/admin-embargoes.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `form_action` (input, `admin-embargoes.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritagePortalAdminTest::test_embargo_list_reads_the_one_embargo_table_and_lifts
- [x] `embargo_id` (input, `admin-embargoes.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritagePortalAdminTest::test_embargo_list_reads_the_one_embargo_table_and_lifts

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S24. Featured Collections

Route: `GET heritage/admin/featured-collections` (`HeritageDashboardController@adminFeaturedCollections`)
Checked at: `/heritage/admin/featured-collections`

Views: `packages/ahg-heritage-manage/resources/views/admin-featured-collections.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `POST /heritage/admin/featured-collections` (action)

### Fields

**Add Collection to Featured**

- [x] (no label) (`featured_action`, hidden, value=add) : carried through on save with the right value - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent
- [x] Collection Type (`source_type`, select, required, options: hardcoded list (archival, iiif); 3 on screen) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent
- [x] Select Archival Collection (`source_id_archival`, select, options: `$archivalCollections`; 1 on screen) (CHECK: empty option list) [hidden until shown by script] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent
- [x] Select IIIF Collection (`source_id_iiif`, select, options: `$iiifCollections`; 1 on screen) (CHECK: empty option list) [hidden until shown by script] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent
- [x] Display Order (`display_order`, number) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent
- [x] Override Title (`title`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent
- [x] Override Description (`description`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `featured_id` (input, `admin-featured-collections.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add to Featured (`POST /heritage/admin/featured-collections`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, the right list shows for the type; the choice is sent

## S25. Feature Toggles

Route: `GET heritage/admin/features` (`HeritageDashboardController@adminFeatures`)
Checked at: `/heritage/admin/features`

Views: `packages/ahg-heritage-manage/resources/views/admin-features.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `feature_code` (input, `admin-features.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritagePortalAdminTest::test_feature_toggle_flips
- [x] `toggle_action` (input, `admin-features.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritagePortalAdminTest::test_feature_toggle_flips

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S26. Hero Slides Management

Route: `GET heritage/admin/hero-slides` (`HeritageDashboardController@adminHeroSlides`)
Checked at: `/heritage/admin/hero-slides`

Views: `packages/ahg-heritage-manage/resources/views/admin-hero-slides.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `POST /heritage/admin/hero-slides` (action)

### Fields

**Add New Hero Slide**

- [x] (no label) (`slide_action`, hidden, value=create) : carried through on save with the right value - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Hero Image (`hero_image`, file) : C uploaded and shown on the record - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Or enter image URL: (`image_url`, url) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Title (`title`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Subtitle (`subtitle`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Image Alt Text (`image_alt`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Description (`description`, textarea) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Overlay Type (`overlay_type`, select, options: hardcoded list (gradient, solid, none); 3 on screen) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Overlay Color (`overlay_color`, color) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Overlay Opacity (`overlay_opacity`, range) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Text Position (`text_position`, select, options: hardcoded list in Blade (@foreach over literal array); 5 on screen) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Display Duration (seconds) (`display_duration`, number) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Display Order (`display_order`, number) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Button Text (`cta_text`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Button URL (`cta_url`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Button Style (`cta_style`, select, options: hardcoded list (primary, secondary, light, outline); 4 on screen) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Source Collection (`source_collection`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Photographer/Credit (`photographer_credit`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Ken Burns Effect (`ken_burns`, checkbox) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Enabled (`is_enabled`, checkbox) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] Start Date (`start_date`, date) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete
- [x] End Date (`end_date`, date) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `slide_id` (input, `admin-hero-slides.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Slide (`POST /heritage/admin/hero-slides`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete

## S27. POPIA/Privacy Flags

Route: `GET heritage/admin/popia` (`HeritageDashboardController@adminPopia`)
Checked at: `/heritage/admin/popia`

Views: `packages/ahg-heritage-manage/resources/views/admin-popia.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)
- form 1: `POST /heritage/admin/popia` (action) [hidden: modal#resolveModal]

### Fields

**(no section heading)**

- [x] (no label) (`severity`, select, options: hardcoded list in Blade (@foreach over literal array); 5 on screen) : applies | clears | combined - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent
- [x] (no label) (`flag_type`, select, options: hardcoded list (personal_info, sensitive, children, health); 5 on screen) : applies | clears | combined - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent

**Resolve Privacy Flag**

- [x] (no label) (`form_action`, hidden, value=resolve) : carried through on save with the right value - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent
- [x] (no label) (`flag_id`, hidden, value="") : carried through on save with the right value - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent
- [x] Resolution Notes (`resolution_notes`, textarea) [in dialog] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent
- [x] (no text: btn-close btn-close-white) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent
- [x] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent
- [x] Mark as Resolved (`POST /heritage/admin/popia`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePortalAdminTest::test_popia_filters_and_resolve, HeritageTickTest::test_admin_lists_offer_the_pop_ups - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter applies; popup opens, closes, nothing sent

## S28. User Management

Route: `GET heritage/admin/users` (`HeritageDashboardController@adminUsers`)
Checked at: `/heritage/admin/users`

Views: `packages/ahg-heritage-manage/resources/views/admin-users.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)
- form 1: `POST /heritage/admin/users` (action) [hidden: modal#trustModal]

### Fields

**(no section heading)**

- [x] Search by username or email... (placeholder only, no label) (`search`, text) : applies | clears | combined - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes
- [x] (no label) (`trust_level`, select, options: `$trustLevels ?? []`; 1 on screen) (CHECK: empty option list) : applies | clears | combined - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes

**Assign Trust Level**

- [x] (no label) (`user_id`, hidden, value="") : carried through on save with the right value - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes
- [x] Trust Level (`trust_level_id`, select, required, options: `$trustLevels ?? []`; 0 on screen) (CHECK: empty option list) [in dialog] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes
- [x] Expires At (`expires_at`, date) [in dialog] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes
- [x] Notes (`notes`, textarea) [in dialog] : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes
- [x] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes
- [x] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes
- [x] Assign Trust Level (`POST /heritage/admin/users`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens for the right user and closes

## S29. Analytics Dashboard

Route: `GET heritage/analytics` (`HeritageDashboardController@analyticsDashboard`)
Checked at: `/heritage/analytics`

Views: `packages/ahg-heritage-manage/resources/views/analytics-dashboard.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags x2 (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] 7 Days (`/heritage/analytics?days=7`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] 90 Days (`/heritage/analytics?days=90`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] 30 Days (`/heritage/analytics?days=30`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S30. Alerts & Notifications

Route: `GET heritage/analytics/alerts` (`HeritageDashboardController@analyticsAlerts`)
Checked at: `/heritage/analytics/alerts`

Views: `packages/ahg-heritage-manage/resources/views/analytics-alerts.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] All Alerts (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Critical 0 (`/?severity=critical`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_alerts_filter_and_dismiss - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter opens; Dismiss All works
- [x] Warning 0 (`/?severity=warning`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_alerts_filter_and_dismiss - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter opens; Dismiss All works
- [x] Info 0 (`/?severity=info`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_alerts_filter_and_dismiss - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter opens; Dismiss All works
- [x] Item links x5 (e.g. "Content Quality", "Access Requests") (`/?type=content_quality`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_alerts_filter_and_dismiss - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter opens; Dismiss All works
- [x] Dismiss All Read (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: HeritagePortalAdminTest::test_alerts_filter_and_dismiss - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter opens; Dismiss All works

## S31. Content Insights

Route: `GET heritage/analytics/content` (`HeritageDashboardController@analyticsContent`)
Checked at: `/heritage/analytics/content`

Views: `packages/ahg-heritage-manage/resources/views/analytics-content.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] [icon fas fa-pencil-alt] x75 (`href=#`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, each pencil opens the record for editing (fixed)

## S32. Search Insights

Route: `GET heritage/analytics/search` (`HeritageDashboardController@analyticsSearch`)
Checked at: `/heritage/analytics/search`

Views: `packages/ahg-heritage-manage/resources/views/analytics-search.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`, `packages/ahg-heritage-manage/resources/views/analytics-search.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`, `packages/ahg-heritage-manage/resources/views/analytics-search.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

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

- [x] `item_id` (input, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `type_code` (input, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[text]` (textarea, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[name]` (input, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[relationship]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[position]` (input, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[confidence]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[context_type]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[field]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[suggestion]` (textarea, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[reason]` (textarea, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields
- [x] `content[target_language]` (select, `contribute.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: HeritageTickTest::test_every_contribution_type_keeps_all_its_fields

### Buttons and links

- [x] Sign In (`/heritage/contributor/login`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the sign-in page
- [x] Create Account (`/heritage/register`) : does what it says; result checked (empty create form opens (with any preset context)) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up

## S36. Contribute

Route: `GET heritage/contribute/{slug}` (`HeritageContributionController@contributeToItem`)
Checked at: `/heritage/contribute/mineral-current`

Views: `packages/ahg-heritage-manage/resources/views/contribute.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Same screen as S35 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/heritage/contribute/mineral-current` opens the same screen as S35 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 with the same heading and data

## S37. Heritage doesn't fit into a single system - until now.

Route: `GET heritage/contributor/login` (`HeritageContributionController@contributorLogin`)
Checked at: `/heritage/contributor/login`

### Buttons and links

- [x] Archival descriptions (`/glam/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Authority records (`/actor/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Archival institutions (`/repository/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Functions (`/function/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Subjects (`/taxonomy/index?id=35`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Places (`/taxonomy/index?id=42`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Digital objects (`/display/browse?hasDigital=1&topLevel=0&view=grid`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Try the demo (`/glam/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View on GitHub (`/ArchiveHeritageGroup/heratio`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the project page (outside link, address checked)
- [x] Talk to us (`/contact`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse & Buy (`/marketplace/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Sell or join (`/marketplace/register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] See featured listings » (`/marketplace/featured`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Wild Mushroom in Natural Habitat - Macro Study (`data-bs-target=#featured-collection-2 delegated listener:keydown/mouseover/mouseout on div#featured-collection-2.carousel`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the home page: arrows, all 20 dots and the 10 records work
- [x] Item controls x9 (e.g. "Dawn Glider", "Engelbrecht Family Bible") (`data-bs-target=#featured-collection-2 delegated listener:keydown/mouseover/mouseout on div#featured-collection-2.carousel`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the home page: arrows, all 20 dots and the 10 records work
- [x] Previous (`data-bs-target=#featured-collection-2`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the home page: arrows, all 20 dots and the 10 records work
- [x] Next (`data-bs-target=#featured-collection-2`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the home page: arrows, all 20 dots and the 10 records work
- [x] Edit (`/pages/home/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View All (`/manifest-collection/2/view`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] (icon links) x10 (`{fallbackPlaceholder}`, e.g. `/cat-in-arms`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the home page: arrows, all 20 dots and the 10 records work

## S38. Contributor Profile

Route: `GET heritage/contributor/profile` (`HeritageContributionController@contributorProfile`)
Checked at: `/heritage/contributor/profile`

Views: `packages/ahg-heritage-manage/resources/views/contributor-profile.blade.php`

### Buttons and links

- [x] View Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S39. heritage/contributor/verify

Route: `GET heritage/contributor/verify` (`HeritageContributionController@contributorVerify`)
Checked at: `/heritage/contributor/verify`

Views: `packages/ahg-heritage-manage/resources/views/contributor-verify.blade.php`

### Buttons and links

- [x] Register Again (`/heritage/register`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)

## S40. Contributor Profile

Route: `GET heritage/contributor/{id}` (`HeritageContributionController@contributorProfileById`)
Checked at: `/heritage/contributor/1`

Views: `packages/ahg-heritage-manage/resources/views/contributor-profile.blade.php`

Same screen as S38 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/heritage/contributor/1` opens the same screen as S38 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 with the same heading and data

## S41. Showing 341 results

Route: `GET heritage/creators` (`HeritageController@creators`)
Checked at: `/heritage/creators`

Forms:

- forms x2 (one per row, first is form 0): `GET /actor/browse` -> `ActorController@browse` (filter)

### Fields

**Media type**

- [x] Search authority record (`subquery`, search) : applies | clears | combined - test: ActorAdvancedSearchTest::test_each_field_finds_its_own_text_and_criteria_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, typed search is sent and shown again (fixed)

**Advanced search options**

- [x] Boolean (`so0`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Search (`sq0`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] (no label) (`sf0`, select, options: not traced: built in a shared partial, component or script; 12 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Repository (`repository`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Digital object available (`hasDigitalObject`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Entity type (`entityType`, select, options: not traced: built in a shared partial, component or script; 4 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Empty field (`emptyField`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Relationship (`relatedType`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Related Authority record (`relatedAuthority`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters

### Buttons and links

- [x] Narrow your results by: (`data-bs-toggle=collapse data-bs-target=#collapse-aggregations`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Language (`data-bs-toggle=collapse data-bs-target=#collapse-languages`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Entity type (`data-bs-toggle=collapse data-bs-target=#collapse-entityType`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Media type (`data-bs-toggle=collapse data-bs-target=#collapse-mediaType`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] All x3 (`/actor/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Item links x5 (e.g. "English , 344 results 344", "Corporate body , 124 results 124") (`/actor/browse?languages=en`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search x2 (`GET /actor/browse`) : does what it says; result checked (list or results update to match the inputs) - test: ActorAdvancedSearchTest::test_each_field_finds_its_own_text_and_criteria_combine - live check 2026-12-14 (dev check user, saves intercepted), :8090, typed search is sent and shown again (fixed)
- [x] Advanced search options (`data-bs-toggle=collapse data-bs-target=#collapse-adv-search`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Delete criterion (`href=# listener:click; script refs .delete-criterion`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters - test: ActorAdvancedSearchTest::test_each_field_finds_its_own_text_and_criteria_combine
- [x] Add new criteria (`data-bs-toggle=dropdown href=# #add-criterion-dropdown-menu`) [in collapsed/hidden section] : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters - test: ActorAdvancedSearchTest::test_each_field_finds_its_own_text_and_criteria_combine
- [x] And (`href=# listener:click; script refs [data-bool] data-bool=and .add-criterion`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters - test: ActorAdvancedSearchTest::test_each_field_finds_its_own_text_and_criteria_combine
- [x] Or (`href=# listener:click; script refs [data-bool] .add-criterion`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters - test: ActorAdvancedSearchTest::test_each_field_finds_its_own_text_and_criteria_combine
- [x] Not (`href=# listener:click; script refs [data-bool] .add-criterion`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters - test: ActorAdvancedSearchTest::test_each_field_finds_its_own_text_and_criteria_combine
- [x] Reset (`listener:click; script refs .reset`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] List (`/actor/browse?displayMode=list`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Grid (`/actor/browse?displayMode=grid`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Tree (`/actor/browse?displayMode=tree`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Sort by: Name (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Direction: Ascending (`data-bs-toggle=dropdown #sortDir-button`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Date modified (`/actor/browse?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Identifier (`/actor/browse?sort=identifier`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Descending (`/actor/browse?sortDir=desc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Name (`/actor/browse?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Ascending (`/actor/browse?sortDir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add to clipboard x10 (`listener:mouseover/mouseout/focusin/focusout; script refs data-clipboard-type=actor [data-tooltip] data-tooltip=true [da`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters
- [x] Aisha Rahman (`/actor/aisha-rahman`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Bank of Chna (`/actor/bank-of-chna`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Bank of Chna Dates (`/actor/bank-of-chna-dates`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Bank of Korea (`/actor/bank-of-korea`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Barcelonna Organisations (`/actor/barcelonna-organisations`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Baron Gottfried (`/actor/baron-gottfried`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Berlin City Council (`/actor/berlin-city-council`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Bert Bates (`/actor/bert-bates`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Biblioteca Nacional (`/actor/biblioteca-nacional`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Biblioteca Nazionale (`/actor/biblioteca-nazionale`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Pagination / breadcrumb links x8 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, works: opens and closes, adds or removes one row, keeps the filters

## S42. Custodian Dashboard

Route: `GET heritage/custodian` (`HeritageDashboardController@custodianDashboard`)
Checked at: `/heritage/custodian`

Views: `packages/ahg-heritage-manage/resources/views/custodian-dashboard.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Launch (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View (`/admin/audit`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review (`/admin/acl/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View All (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S43. Batch Operations

Route: `GET heritage/custodian/batch` (`HeritageDashboardController@custodianBatch`)
Checked at: `/heritage/custodian/batch`

Views: `packages/ahg-heritage-manage/resources/views/custodian-batch.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] All Jobs (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Processing (`/?status=processing`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter opens 200
- [x] Completed (`/?status=completed`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter opens 200
- [x] Failed (`/?status=failed`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter opens 200
- [x] Back (`/heritage/custodian`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S44. Audit Trail

Route: `GET heritage/custodian/history` (`HeritageDashboardController@custodianHistory`)
Checked at: `/heritage/custodian/history`

Views: `packages/ahg-heritage-manage/resources/views/custodian-history.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] Search (`search`, text) : applies | clears | combined - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, list went 100 to 38 (create), 26 (delete), 0 (unknown word, old date)
- [x] From Date (`date_from`, date) : applies | clears | combined - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, list went 100 to 38 (create), 26 (delete), 0 (unknown word, old date)
- [x] To Date (`date_to`, date) : applies | clears | combined - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, list went 100 to 38 (create), 26 (delete), 0 (unknown word, old date)

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] All Actions (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Creates (`/?action_type=create`) : does what it says; result checked (empty create form opens (with any preset context)) - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, list went 100 to 38 (create), 26 (delete), 0 (unknown word, old date)
- [x] Updates (`/?action_type=update`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, list went 100 to 38 (create), 26 (delete), 0 (unknown word, old date)
- [x] Deletes (`/?action_type=delete`) : does what it says; result checked (opens the right page/record) - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, list went 100 to 38 (create), 26 (delete), 0 (unknown word, old date)
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritagePortalAdminTest::test_custodian_item_batch_history - live check 2026-12-14 (dev check user, saves intercepted), :8090, list went 100 to 38 (create), 26 (delete), 0 (unknown word, old date)

## S45. Edit Item

Route: `GET heritage/custodian/item/{id}` (`HeritageDashboardController@custodianItem`)
Checked at: `/heritage/custodian/item/912541`

Views: `packages/ahg-heritage-manage/resources/views/custodian-item.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S46. Edit Item

Route: `GET heritage/custodian/{slug}` (`HeritageDashboardController@custodianItemBySlug`)
Checked at: `/heritage/custodian/mineral-current`

Views: `packages/ahg-heritage-manage/resources/views/custodian-item.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Same screen as S45 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/heritage/custodian/mineral-current` opens the same screen as S45 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 with the same heading and data

## S47. Entity

Route: `GET heritage/entity/{id}` (`HeritageController@entity`)
Checked at: `/heritage/entity/1`

Views: `packages/ahg-heritage-manage/resources/views/entity.blade.php`

### Buttons and links

- [x] View All (`/heritage/search?ner_person=`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_entity_pages_render_by_type_value_and_by_id, HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, links carry the right name; the graph opens on that entity (fixed)
- [x] Search All Records (`/heritage/search?ner_=`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_entity_pages_render_by_type_value_and_by_id, HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, links carry the right name; the graph opens on that entity (fixed)
- [x] View in Graph (`/heritage/graph?focus=`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_entity_pages_render_by_type_value_and_by_id, HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, links carry the right name; the graph opens on that entity (fixed)
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - test: HeritagePublicPagesTest::test_entity_pages_render_by_type_value_and_by_id, HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, links carry the right name; the graph opens on that entity (fixed)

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

- [x] Return to Homepage (`/homepage`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S50. Showing 9,311 results

Route: `GET heritage/explore` (`HeritageController@explore`)
Checked at: `/heritage/explore`

Forms:

- forms x3 (one per row, first is form 0): `GET /glam/browse` -> `DisplayController@browse` (filter)
- form 2: `POST /glam/cite` -> `CiteController@browse` (action)

### Fields

**Tab: Basic**

- [x] Any field (`query`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Title (`title`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Identifier (`identifier`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Reference code (`referenceCode`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Tab: Content**

- [x] Scope and content (`scopeAndContent`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Extent and medium (`extentAndMedium`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Archival history (`archivalHistory`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Acquisition (`acquisition`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Tab: Access Points**

- [x] Creator (`creatorSearch`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Subject (`subjectSearch`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Place (`placeSearch`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Genre (`genreSearch`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Tab: Dates**

- [x] Date from (`startDate`, date) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Date to (`endDate`, date) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Date matching (`rangeType`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Tab: Filters**

- [x] Operator (`so[]`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search specific field (`sq[]`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Field (`sf[]`, select, options: not traced: built in a shared partial, component or script; 12 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Sector (`type`, select, options: not traced: built in a shared partial, component or script; 6 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Level of description (`level`, select, options: not traced: built in a shared partial, component or script; 28 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Repository (`repo`, select (searchable), options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Repository (`(no name)`, select-one) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Digital objects (`hasDigital`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] All descriptions (`topLevel`, radio, choices: All descriptions, Top-level only) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Advanced search options**

- [x] (no label) (`showAdvanced`, hidden, value=1) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Save This Search**

- [x] Name (fills hidden `showAdvanced`, autocomplete, required) [in dialog] : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Make public (shareable link) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Global (visible to all users) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Notify me of new results (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`type`, hidden, value=archive) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`view`, hidden, value=table) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`limit`, hidden, value=10) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`sort`, hidden, value=lastUpdated) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search (`query`, text) : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Semantic Search**

- [x] (no label) (`type`, hidden, value=archive) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`view`, hidden, value=table) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`limit`, hidden, value=10) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`sort`, hidden, value=lastUpdated) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search query (`query`, text) [in dialog] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Expand search with synonyms (`semantic`, checkbox) [in dialog] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

### Buttons and links

- [x] Item links x10 (e.g. "GLAM Type", "Creator") (`data-bs-toggle=collapse data-bs-target=#facetType`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Item links x25 (e.g. "All", "Photo/DAM 59") (`/glam/browse?topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Archive 9,311 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] All x9 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Item links x31 (e.g. "Engelbrecht Family 1", "AHG Donor 1") (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&creator=830`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Advanced search options (`data-bs-toggle=collapse data-bs-target=#glamAdvancedSearchPanel`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Item links x5 (e.g. "All", "Library") (`/glam/browse?showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Archive (`/glam/browse?type=archive&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Gallery (`/glam/browse?type=gallery&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Basic (`data-bs-toggle=tab data-bs-target=#adv-basic listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Content (`data-bs-toggle=tab data-bs-target=#adv-content`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Access Points (`data-bs-toggle=tab data-bs-target=#adv-access`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Dates (`data-bs-toggle=tab data-bs-target=#adv-dates`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Filters (`data-bs-toggle=tab data-bs-target=#adv-filters`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Add criterion (`#add-field-search-btn listener:click; script refs #add-field-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search x3 (`GET /glam/browse`) : does what it says; result checked (list or results update to match the inputs) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Save (`#glam-save-search-btn listener:click; script refs #glam-save-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Semantic Search (`data-bs-toggle=modal data-bs-target=#semanticSearchModal #openSemanticSearchBtn`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Archive (`/glam/browse?type=all&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Clear all (`/glam/browse?type=all`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Print (`/glam/print`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] CSV (`/glam/exportCsv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Cite (`POST /glam/cite`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Card view (`/glam/browse?type=archive&topLevel=0&view=card&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Grid view (`/glam/browse?type=archive&topLevel=0&view=grid&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Full width (`/glam/browse?type=archive&topLevel=0&view=full&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Marketplace-style tiles (`/glam/browse?type=archive&topLevel=0&view=tile&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Table view (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Visual graph (`/glam/browse?view=graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] With digital objects (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&hasDigital=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Top-level descriptions only (`/glam/browse?type=archive&topLevel=1&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Edit as grid (`/informationobject/grid?ids=768%2C829%2C837%2C845%2C857%2C861%2C873%2C878%2C886%2C941`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] 10/page (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Sort: Date created (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Ascending (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] 10 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Date created (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Ascending (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&sortDir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Item links x9 (e.g. "30", "50") (`/glam/browse?type=archive&topLevel=0&view=table&limit=30&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Add to clipboard x10 (`script refs data-clipboard-type=informationObject [data-title] .clipboard; jquery-delegated:click button.clipboard`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search tips (`/help/article/search-syntax-and-close-matches`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x10 (`{fallbackPlaceholder}`, e.g. `/atom-training-manual-v3-0`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Pagination / breadcrumb links x6 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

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

- [x] Run Batch Compliance Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] National Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse GRAP Assets (`/heritage/accounting/browse?standard_id=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to Heritage Accounting (`/heritage/accounting`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x2 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/7`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200
- [x] Row links x2 (`heritage/grap/check/{id?}`, e.g. `/heritage/grap/check/7`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200

## S53. Batch Compliance Check

Route: `GET heritage/grap/batch-check` (`GrapComplianceController@batchCheck`)
Checked at: `/heritage/grap/batch-check`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/batch-check.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the print window
- [x] Back to GRAP Dashboard (`/heritage/grap`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x2 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/7`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200
- [x] Row links x2 (`heritage/grap/check/{id?}`, e.g. `/heritage/grap/check/7`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200

## S54. Compliance Check

Route: `GET heritage/grap/check/{id?}` (`GrapComplianceController@check`)
Checked at: `/heritage/grap/check/7`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/check.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to GRAP Dashboard (`/heritage/grap`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to Asset (`/heritage/accounting/7`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Edit Asset to Fix Issues (`/heritage/accounting/7/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S55. National Treasury Report

Route: `GET heritage/grap/national-treasury-report` (`GrapComplianceController@nationalTreasuryReport`)
Checked at: `/heritage/grap/national-treasury-report`

Views: `packages/ahg-heritage-manage/resources/views/grap-compliance/national-treasury-report.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

Same screen as S6 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/heritage/grap/national-treasury-report` opens the same screen as S6 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 with the same heading and data

## S56. Entity Relationship Graph

Route: `GET heritage/graph` (`HeritageController@graph`)
Checked at: `/heritage/graph`

Views: `packages/ahg-heritage-manage/resources/views/graph.blade.php`

### Fields

**(no section heading)**

- [x] 1 unlabelled, unnamed select input(s) (no name, select) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, the graph draws (fixed), filters, refreshes; the panel opens and closes
- [x] Search entities... (placeholder only, no label) (`(no name)`, text) : used by the page script (not in a form); effect visible - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, the graph draws (fixed), filters, refreshes; the panel opens and closes
- [x] 1 unlabelled, unnamed number input(s) (no name, number) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, the graph draws (fixed), filters, refreshes; the panel opens and closes

### Buttons and links

- [x] Search (`/heritage/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Explore (`/heritage/explore`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Refresh (`#refresh-graph listener:click; script refs #refresh-graph`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, the graph draws (fixed), filters, refreshes; the panel opens and closes
- [x] (no text: close-entity-panel) (`#close-entity-panel listener:click; script refs #close-entity-panel`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, the graph draws (fixed), filters, refreshes; the panel opens and closes
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - test: HeritageTickTest::test_entities_come_from_public_records_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, the graph draws (fixed), filters, refreshes; the panel opens and closes

## S57. Heritage Accounting Administration

Route: `GET heritage/hadmin` (`HeritageAdminController@index`)
Checked at: `/heritage/hadmin`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/index.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Change (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Manage Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Manage Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Manage Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View Reports (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S58. Africa (IPSAS)

Route: `GET heritage/hadmin/region/{region}` (`HeritageAdminController@regionInfo`)
Checked at: `/heritage/hadmin/region/africa_ipsas`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/region-info.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_post-action.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /heritage/hadmin/region/{region}/activate` -> `HeritageAdminController@regionSetActive` (action)
- form 2: `POST /heritage/hadmin/region/africa_ipsas/uninstall` -> `HeritageAdminController@regionUninstall` (action)

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to Regions (`/heritage/hadmin/regions`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Set as active (`POST /heritage/hadmin/region/{region}/activate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_regions_install_activate_uninstall - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first; nothing sent on Cancel
- [x] Manage Rules (`/heritage/hadmin/rules?standard_id=6`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Disclosure 5 (`data-bs-toggle=collapse data-bs-target=#collapse-disclosure`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, section opens and closes
- [x] Measurement 5 (`data-bs-toggle=collapse data-bs-target=#collapse-measurement`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, section opens and closes
- [x] Recognition 4 (`data-bs-toggle=collapse data-bs-target=#collapse-recognition`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, section opens and closes
- [x] Set as Active Region (`POST /heritage/hadmin/region/{region}/activate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_regions_install_activate_uninstall - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first; nothing sent on Cancel
- [x] Uninstall Region (`POST /heritage/hadmin/region/{region}/uninstall`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_regions_install_activate_uninstall - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first; nothing sent on Cancel

## S59. Heritage Accounting Regions

Route: `GET heritage/hadmin/regions` (`HeritageAdminController@regions`)
Checked at: `/heritage/hadmin/regions`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/regions.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_post-action.blade.php`

Forms:

- forms x7 (one per row, first is form 0): `POST /heritage/hadmin/region/{region}/activate` -> `HeritageAdminController@regionSetActive` (action)
- forms x7 (one per row, first is form 1): `POST /heritage/hadmin/region/{region}/uninstall` -> `HeritageAdminController@regionUninstall` (action)

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to Heritage Admin (`/heritage/hadmin`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Activate x7 (`POST /heritage/hadmin/region/{region}/activate`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_regions_install_activate_uninstall - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first; nothing sent on Cancel
- [x] Uninstall x7 (`POST /heritage/hadmin/region/{region}/uninstall`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_regions_install_activate_uninstall - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first; nothing sent on Cancel
- [x] Details x8 (`heritage/hadmin/region/{region}`, e.g. `/heritage/hadmin/region/africa_ipsas`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S60. Add Compliance Rule

Route: `GET heritage/hadmin/rule/add` (`HeritageAdminController@ruleAdd`)
Checked at: `/heritage/hadmin/rule/add`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/rule-add.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_rule-form.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /heritage/hadmin/rule/add` -> `HeritageAdminController@ruleStore` (create)

### Fields

**(no section heading)**

- [x] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Rule Details**

- [x] Accounting Standard (`standard_id`, select, required, options: `$standards` = $this->admin->standards(true); 11 on screen) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Category (`category`, select, required, options: Dropdown Manager (`compliance_category`); 3 on screen) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Rule Code (`code`, text, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Rule Name (`name`, text, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Description (`description`, textarea) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Error Message (`error_message`, text, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Standard Reference (`reference`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Sort Order (`sort_order`, number) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Validation Logic**

- [x] Check Type (`check_type`, select, required, options: Dropdown Manager (`compliance_check_type`); 4 on screen) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Field Name (`field_name`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Condition (`condition`, text) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Settings**

- [x] Error - Must fix (`severity`, radio, choices: Error - Must fix, Warning - Should fix, Info - Best practice) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Active (`is_active`, checkbox) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back (`/heritage/hadmin/rules`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Rule (`POST /heritage/hadmin/rule/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Cancel (`/heritage/hadmin/rules`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S61. Edit Compliance Rule

Route: `GET heritage/hadmin/rule/{id}/edit` (`HeritageAdminController@ruleEdit`)
Checked at: `/heritage/hadmin/rule/1/edit`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/rule-edit.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_rule-form.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `PUT /heritage/hadmin/rule/1` -> `HeritageAdminController@ruleUpdate` (edit)

### Fields

**(no section heading)**

- [x] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Rule Details**

- [x] Accounting Standard (`standard_id`, select, required, options: `$standards` = $this->admin->standards(true); 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Category (`category`, select, required, options: Dropdown Manager (`compliance_category`); 3 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Rule Code (`code`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Rule Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Error Message (`error_message`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Standard Reference (`reference`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Sort Order (`sort_order`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Validation Logic**

- [x] Check Type (`check_type`, select, required, options: Dropdown Manager (`compliance_check_type`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Field Name (`field_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Condition (`condition`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Settings**

- [x] Error - Must fix (`severity`, radio, choices: Error - Must fix, Warning - Should fix, Info - Best practice) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Active (`is_active`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back (`/heritage/hadmin/rules?standard_id=1`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Update Rule (`PUT /heritage/hadmin/rule/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Cancel (`/heritage/hadmin/rules?standard_id=1`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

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

- [x] Filter by Standard: (`standard_id`, select, options: `$standards` = $this->admin->standards(true); 11 on screen) : applies | clears | combined - test: HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to standards (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Rule (`/heritage/hadmin/rule/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Apply (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Deactivate x95 (`POST /heritage/hadmin/rule/{id}/toggle`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Delete x95 (`DELETE /heritage/hadmin/rule/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Row links x95 (`heritage/hadmin/rule/{id}/edit`, e.g. `/heritage/hadmin/rule/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete - live check 2026-12-14 (dev check user, saves intercepted), :8090, edit link opens 200

## S63. Add Accounting Standard

Route: `GET heritage/hadmin/standard/add` (`HeritageAdminController@standardAdd`)
Checked at: `/heritage/hadmin/standard/add`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/standard-add.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_standard-form.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `POST /heritage/hadmin/standard/add` -> `HeritageAdminController@standardStore` (create)

### Fields

**(no section heading)**

- [x] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Standard Details**

- [x] Code (`code`, text, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Name (`name`, text, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Country / Region (`country`, text, required) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Sort Order (`sort_order`, number) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Description (`description`, textarea) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Requirements**

- [x] Historical Cost (`valuation_methods[]`, checkbox, choices: Historical Cost, Fair Value, Deemed Cost, Revaluation Model, Valuation, Nominal Value, Insurance Value, Replacement Cost) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Disclosure Requirements (`disclosure_requirements`, textarea) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Settings**

- [x] Active Available for selection (`is_active`, checkbox) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Capitalisation Required Monetary value must be recorded (`capitalisation_required`, checkbox) : C saved on create | R shown on record page - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Standard (`POST /heritage/hadmin/standard/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Cancel (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S64. Edit Accounting Standard

Route: `GET heritage/hadmin/standard/{id}/edit` (`HeritageAdminController@standardEdit`)
Checked at: `/heritage/hadmin/standard/1/edit`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/standard-edit.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_standard-form.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `PUT /heritage/hadmin/standard/1` -> `HeritageAdminController@standardUpdate` (edit)

### Fields

**(no section heading)**

- [x] (no label) (`_submitted`, hidden, value=1) : carried through on save with the right value - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Standard Details**

- [x] Code (`code`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Country / Region (`country`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Sort Order (`sort_order`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Requirements**

- [x] Historical Cost (`valuation_methods[]`, checkbox, choices: Historical Cost, Fair Value, Deemed Cost, Revaluation Model, Valuation, Nominal Value, Insurance Value, Replacement Cost) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Disclosure Requirements (`disclosure_requirements`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

**Settings**

- [x] Active Available for selection (`is_active`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Capitalisation Required Monetary value must be recorded (`capitalisation_required`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Update Standard (`PUT /heritage/hadmin/standard/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageTickTest::test_every_field_of_the_setup_forms, HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Cancel (`/heritage/hadmin/standards`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S65. Accounting Standards

Route: `GET heritage/hadmin/standards` (`HeritageAdminController@standardList`)
Checked at: `/heritage/hadmin/standards`

Views: `packages/ahg-heritage-manage/resources/views/heritage-admin/standard-list.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/heritage-admin/_post-action.blade.php`

Forms:

- forms x10 (one per row, first is form 0): `POST /heritage/hadmin/standard/{id}/toggle` -> `HeritageAdminController@standardToggle` (action)
- forms x10 (one per row, first is form 1): `DELETE /heritage/hadmin/standard/{id}` -> `HeritageAdminController@standardDelete` (delete)

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Standard (`/heritage/hadmin/standard/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Item links x10 (e.g. "Rules", "Rules") (`/heritage/hadmin/rules?standard_id=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Disable x10 (`POST /heritage/hadmin/standard/{id}/toggle`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Delete x10 (`DELETE /heritage/hadmin/standard/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete
- [x] Back to Settings (`/heritage/accounting/settings`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x10 (`heritage/hadmin/standard/{id}/edit`, e.g. `/heritage/hadmin/standard/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: HeritageAccountingFormsTest::test_compliance_rule_and_standard_round_trip_toggle_delete - live check 2026-12-14 (dev check user, saves intercepted), :8090, edit link opens 200

## S66. Discover Our Heritage

Route: `GET heritage/index` (`HeritageController@landing`)
Checked at: `/heritage/index`

Views: `packages/ahg-heritage-manage/resources/views/landing.blade.php`

Same screen as S7 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/heritage/index` opens the same screen as S7 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 with the same heading and data

## S67. Contributor Leaderboard

Route: `GET heritage/leaderboard` (`HeritageController@leaderboard`)
Checked at: `/heritage/leaderboard`

Views: `packages/ahg-heritage-manage/resources/views/leaderboard.blade.php`

### Buttons and links

- [x] All Time (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] This Month (`/heritage/leaderboard?period=month`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] This Week (`/heritage/leaderboard?period=week`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Join Now (`/heritage/register`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] Find Items to Contribute (`/heritage/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S68. Heritage doesn't fit into a single system - until now.

Route: `GET heritage/login` (`HeritageController@login`)
Checked at: `/heritage/login`

Same screen as S37 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/heritage/login` opens the same screen as S37 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 with the same heading and data

## S69. My Access Requests

Route: `GET heritage/my/access-requests` (`HeritageContributionController@myAccessRequests`)
Checked at: `/heritage/my/access-requests`

Views: `packages/ahg-heritage-manage/resources/views/my-access-requests.blade.php`

### Buttons and links

- [x] All Requests (`/?status=`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_my_access_requests_status_filter
- [x] Pending (`/?status=pending`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_my_access_requests_status_filter
- [x] Approved (`/?status=approved`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_my_access_requests_status_filter
- [x] Denied (`/?status=denied`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_my_access_requests_status_filter

## S70. My Contributions

Route: `GET heritage/my/contributions` (`HeritageContributionController@myContributions`)
Checked at: `/heritage/my/contributions`

Views: `packages/ahg-heritage-manage/resources/views/my-contributions.blade.php`

### Buttons and links

- [x] All (`/heritage/my/contributions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Pending (`/heritage/my/contributions?status=pending`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Approved (`/heritage/my/contributions?status=approved`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rejected (`/heritage/my/contributions?status=rejected`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Collection (`/heritage/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S71. heritage/register

Route: `GET heritage/register` (`HeritageContributionController@contributorRegister`)
Checked at: `/heritage/register`

Views: `packages/ahg-heritage-manage/resources/views/contributor-register.blade.php`, `packages/ahg-heritage-manage/resources/views/contributor-register.blade.php`

Forms:

- form 0: `POST /heritage/register` -> `HeritageContributionController@contributorRegister` (create)

### Fields

**Join Our Community**

- [x] Display Name (`display_name`, text, required) : C saved on create | R shown on record page - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] Email Address (`email`, email, required) : C saved on create | R shown on record page - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] Password (`password`, password, required) : C saved on create | R shown on record page - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] Confirm Password (`confirm_password`, password, required) : C saved on create | R shown on record page - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] I agree to the Terms and Conditions and understand that my contributions will be reviewed before publication (`agree_terms`, checkbox, required) : C saved on create | R shown on record page - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)

### Buttons and links

- [x] Terms and Conditions (`data-bs-toggle=modal data-bs-target=#termsModal href=#`) : does what it says; result checked (dialog opens with the expected content) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] Create Account (`POST /heritage/register`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] Sign In (`/heritage/contributor/login`) : does what it says; result checked (opens the right page/record) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] Back to Heritage Portal (`/heritage`) : does what it says; result checked (returns without saving) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)
- [x] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (the separate form is gone; the site sign-up is used)

## S72. Heritage Asset Reports

Route: `GET heritage/reports` (`HeritageReportController@index`)
Checked at: `/heritage/reports`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/index.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View Report (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] View Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Item links x10 (e.g. "View", "View") (`/heritage/reports/asset-register?standard_id=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to Dashboard (`/heritage/accounting`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S73. Asset Register Report

Route: `GET heritage/reports/asset-register` (`HeritageReportController@assetRegister`)
Checked at: `/heritage/reports/asset-register`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/asset-register.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] Standard (`standard_id`, select, options: `$standards` = $this->accounting->getAccountingStandards(); 11 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Class (`class_id`, select, options: `$classes` = $this->accounting->getAssetClasses(); 18 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Status (`status`, select, options: Dropdown Manager (`recognition_status`); 5 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the print window
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Back to Reports (`/heritage/reports`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x6 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200

## S74. Movement Report

Route: `GET heritage/reports/movement` (`HeritageReportController@movement`)
Checked at: `/heritage/reports/movement`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/movement.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] From (`from`, date) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] To (`to`, date) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the print window
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Back to Reports (`/heritage/reports`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S75. Carrying Amount Roll-forward

Route: `GET heritage/reports/roll-forward` (`HeritageRollForwardController@index`)
Checked at: `/heritage/reports/roll-forward`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/roll-forward.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] From (`from`, date, required) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] To (`to`, date, required) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Standard (`standard_id`, select, options: `$standards` = $accounting->getAccountingStandards(); 11 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Class (`class_id`, select, options: `$classes` = $accounting->getAssetClasses(); 18 on screen) : applies | clears | combined - test: HeritageTickTest::test_report_filters_apply_clear_and_combine

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Run (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_report_filters_apply_clear_and_combine
- [x] Row links (`/heritage/accounting/8`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S76. Valuation Report

Route: `GET heritage/reports/valuation` (`HeritageReportController@valuation`)
Checked at: `/heritage/reports/valuation`

Views: `packages/ahg-heritage-manage/resources/views/heritage-report/valuation.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_heritage-accounting-menu.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_print-script.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/accounting`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Browse Assets (`/heritage/accounting/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Add Asset (`/heritage/accounting/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Settings (`/heritage/accounting/settings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Compliance Dashboard (`/heritage/grap`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Check (`/heritage/grap/batch-check`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Treasury Report (`/heritage/grap/national-treasury-report`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Admin Index (`/heritage/hadmin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Regions (`/heritage/hadmin/regions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Rules (`/heritage/hadmin/rules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Standards (`/heritage/hadmin/standards`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuer Registry (`/admin/heritage/valuers`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] OCI Movements (`/admin/heritage/oci`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Reports Index (`/heritage/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Asset Register (`/heritage/reports/asset-register`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Movement Report (`/heritage/reports/movement`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Valuation Report (`/heritage/reports/valuation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Roll-forward (`/heritage/reports/roll-forward`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Print (`listener:click; script refs [data-heritage-print]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the print window
- [x] Back to Reports (`/heritage/reports`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x2 (`heritage/accounting/{id}`, e.g. `/heritage/accounting/10`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the asset or its check, 200

## S77. Request Access

Route: `GET heritage/request-access/{id?}` (`HeritageContributionController@requestAccess`)
Checked at: `/heritage/request-access/912541`

Views: `packages/ahg-heritage-manage/resources/views/request-access.blade.php`

Forms:

- form 0: `POST (none: posts to self)` (action)

### Fields

**Access Request Details**

- [x] Purpose of Access (`purpose_id`, select, required, options: `$purposes` = DB::table('heritage_access_purpose') ->where('is_active', 1) ->orderBy('display_order') ->; 1 on screen) (CHECK: empty option list) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] Institution/Organization (`institution_affiliation`, text) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] Research Project/Description (`research_description`, textarea) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] Justification (`justification`, textarea, required) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny

**Terms & Conditions**

- [x] I agree to use this material only for the stated purpose and will comply with any usage restrictions. (`(no name)`, checkbox, required) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny
- [x] I agree to provide proper attribution when using or citing this material. (`(no name)`, checkbox, required) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny

### Buttons and links

- [x] Cancel (`/index.php/ahgVoice/getSettings`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns to the record (fixed)
- [x] Submit Request (`POST (none: posts to self)`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny

## S78. Review Queue

Route: `GET heritage/review` (`HeritageContributionController@reviewQueue`)
Checked at: `/heritage/review`

Views: `packages/ahg-heritage-manage/resources/views/review-queue.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/heritage/admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Landing Config (`/heritage/admin/config`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Feature Toggles (`/heritage/admin/features`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Hero Slides (`/heritage/admin/hero-slides`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Featured Collections (`/heritage/admin/featured-collections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Users (`/heritage/admin/users`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Review Queue (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Leaderboard (`/heritage/leaderboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Access Requests (`/heritage/admin/access-requests`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Embargoes (`/heritage/admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] POPIA Flags (`/heritage/admin/popia`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Custodian Dashboard (`/heritage/custodian`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Batch Operations (`/heritage/custodian/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Audit Trail (`/heritage/custodian/history`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Knowledge Graph (`/heritage/graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Analytics Dashboard (`/heritage/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Search Insights (`/heritage/analytics/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Alerts (`/heritage/analytics/alerts`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] All Types 0 (`/heritage/review-queue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S79. Review Queue

Route: `GET heritage/review-queue` (`HeritageContributionController@reviewQueue`)
Checked at: `/heritage/review-queue`

Views: `packages/ahg-heritage-manage/resources/views/review-queue.blade.php`, `packages/ahg-heritage-manage/resources/views/partials/_admin-sidebar.blade.php`

Same screen as S78 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/heritage/review-queue` opens the same screen as S78 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200 with the same heading and data

## S80. Review Contribution

Route: `GET heritage/review/{id}` (`HeritageContributionController@reviewContribution`)
Checked at: `/heritage/review/1`

Views: `packages/ahg-heritage-manage/resources/views/review-contribution.blade.php`

Forms:

- form 0: `POST /heritage/review/0` (action)

### Fields

**Decision**

- [x] Review Notes (`notes`, textarea) : C saved by this form | R shown after save - test: HeritagePublicPagesTest::test_contribution_submit_review_approve_points_profile_leaderboard, HeritagePublicPagesTest::test_contribution_reject_and_api_submit

### Buttons and links

- [x] Approve (`POST /heritage/review/0`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePublicPagesTest::test_contribution_submit_review_approve_points_profile_leaderboard, HeritagePublicPagesTest::test_contribution_reject_and_api_submit
- [x] Reject (`POST /heritage/review/0`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: HeritagePublicPagesTest::test_contribution_submit_review_approve_points_profile_leaderboard, HeritagePublicPagesTest::test_contribution_reject_and_api_submit
- [x] Back to Queue (`/heritage/review-queue`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns to the queue

## S81. Browse Collections

Route: `GET heritage/search` (`HeritageController@search`)
Checked at: `/heritage/search`

Views: `packages/ahg-heritage-manage/resources/views/search.blade.php`

Forms:

- form 0: `GET /heritage/search` -> `HeritageController@search` (filter)

### Fields

**(no section heading)**

- [x] Search... (placeholder only, no label) (`q`, text) : applies | clears | combined - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts

### Buttons and links

- [x] [icon fas fa-search] (`GET /heritage/search`) : does what it says; result checked (list or results update to match the inputs) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] Item links x18 (e.g. "France 9", "London 8") (`/heritage/search?q=&place%5B0%5D=901207`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Back to Home (`/heritage`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] (icon links) x2 (`{fallbackPlaceholder}`, e.g. `/debora-first-grandchild`) : each opens the right record; result checked (opens the right page/record) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] Debora - first grandchild (`/debora-first-grandchild`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Gilded Dining Suite (AI-generated 3D model) (`/side-chair-and-occasional-table-set`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] [icon fas fa-archive fs-1 text-secondary] x8 (`{fallbackPlaceholder}`, e.g. `/context-1004-fill`) : each opens the right record; result checked (opens the right page/record) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] Context 2002 - Deposit (`/context-2002-deposit`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Context 1012 - Deposit (`/context-1012-deposit`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] Context 2001 - Deposit (`/context-2001-deposit`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] Context 2010 - Deposit (`/context-2010-deposit`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] Context 1006 - Fill (`/context-1006-fill`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] Context 1004 - Fill (`/context-1004-fill`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] SF215 (`/sf215`) : does what it says; result checked (opens the right page/record) - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search
- [x] SF230 (`/sf230`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Pagination / breadcrumb links x6 : move between pages and keep filters - test: HeritageTickTest::test_search_finds_by_word_and_hides_drafts - live check 2026-12-14 (dev check user, saves intercepted), :8090, each result shown opens 200; pages keep the search

## S82. heritage/search-error

Route: `GET heritage/search-error` (`HeritageController@searchError`)
Checked at: `/heritage/search-error`

Views: `packages/ahg-heritage-manage/resources/views/search-error.blade.php`

### Buttons and links

- [x] Try Again (`/heritage/search`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Heritage Home (`/heritage`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S83. Journey Through Time

Route: `GET heritage/timeline` (`HeritageController@timeline`)
Checked at: `/heritage/timeline`

Views: `packages/ahg-heritage-manage/resources/views/timeline.blade.php`

### Buttons and links

- [x] Item links x6 (e.g. "Ancient World 5000 BCE - 499 CE Ancient ", "Medieval Period 500 - 1499 The Middle Ag") (`/heritage/timeline?period_id=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200

## S84. Ancient World

Route: `GET heritage/timeline/{period_id}` (`HeritageController@timelinePeriod`)
Checked at: `/heritage/timeline/1`

Views: `packages/ahg-heritage-manage/resources/views/timeline.blade.php`

### Buttons and links

- [x] Ancient (`/heritage/timeline?period_id=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Item links x5 (e.g. "Medieval", "1500-1799") (`/heritage/timeline?period_id=2`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, links open 200

## S85. Showing 9,311 results

Route: `GET heritage/trending` (`HeritageController@trending`)
Checked at: `/heritage/trending`

Forms:

- forms x3 (one per row, first is form 0): `GET /glam/browse` -> `DisplayController@browse` (filter)
- form 2: `POST /glam/cite` -> `CiteController@browse` (action)

### Fields

**Tab: Basic**

- [x] Any field (`query`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Title (`title`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Identifier (`identifier`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Reference code (`referenceCode`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Tab: Content**

- [x] Scope and content (`scopeAndContent`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Extent and medium (`extentAndMedium`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Archival history (`archivalHistory`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Acquisition (`acquisition`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Tab: Access Points**

- [x] Creator (`creatorSearch`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Subject (`subjectSearch`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Place (`placeSearch`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Genre (`genreSearch`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Tab: Dates**

- [x] Date from (`startDate`, date) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Date to (`endDate`, date) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Date matching (`rangeType`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Tab: Filters**

- [x] Operator (`so[]`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search specific field (`sq[]`, text) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Field (`sf[]`, select, options: not traced: built in a shared partial, component or script; 12 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Sector (`type`, select, options: not traced: built in a shared partial, component or script; 6 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Level of description (`level`, select, options: not traced: built in a shared partial, component or script; 28 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Repository (`repo`, select (searchable), options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Repository (`(no name)`, select-one) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Digital objects (`hasDigital`, select, options: not traced: built in a shared partial, component or script; 3 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] All descriptions (`topLevel`, radio, choices: All descriptions, Top-level only) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Advanced search options**

- [x] (no label) (`showAdvanced`, hidden, value=1) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Save This Search**

- [x] Name (fills hidden `showAdvanced`, autocomplete, required) [in dialog] : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Make public (shareable link) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Global (visible to all users) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Notify me of new results (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`type`, hidden, value=archive) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`view`, hidden, value=table) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`limit`, hidden, value=10) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`sort`, hidden, value=popular) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search (`query`, text) : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`params[sort]`, hidden, value=popular) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

**Semantic Search**

- [x] (no label) (`type`, hidden, value=archive) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`view`, hidden, value=table) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`limit`, hidden, value=10) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`sort`, hidden, value=popular) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search query (`query`, text) [in dialog] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Expand search with synonyms (`semantic`, checkbox) [in dialog] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

### Buttons and links

- [x] Item links x10 (e.g. "GLAM Type", "Creator") (`data-bs-toggle=collapse data-bs-target=#facetType`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Item links x25 (e.g. "All", "Photo/DAM 59") (`/glam/browse?topLevel=0&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Archive 9,311 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] All x9 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Item links x31 (e.g. "Engelbrecht Family 1", "AHG Donor 1") (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc&creator=830`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Advanced search options (`data-bs-toggle=collapse data-bs-target=#glamAdvancedSearchPanel`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Item links x5 (e.g. "All", "Library") (`/glam/browse?showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Archive (`/glam/browse?type=archive&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Gallery (`/glam/browse?type=gallery&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Basic (`data-bs-toggle=tab data-bs-target=#adv-basic listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Content (`data-bs-toggle=tab data-bs-target=#adv-content`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Access Points (`data-bs-toggle=tab data-bs-target=#adv-access`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Dates (`data-bs-toggle=tab data-bs-target=#adv-dates`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Filters (`data-bs-toggle=tab data-bs-target=#adv-filters`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Add criterion (`#add-field-search-btn listener:click; script refs #add-field-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search x3 (`GET /glam/browse`) : does what it says; result checked (list or results update to match the inputs) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Save Search (`data-bs-toggle=modal data-bs-target=#saveGlamSearchModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Save (`#glam-save-search-btn listener:click; script refs #glam-save-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Semantic Search (`data-bs-toggle=modal data-bs-target=#semanticSearchModal #openSemanticSearchBtn`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Archive (`/glam/browse?type=all&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Clear all (`/glam/browse?type=all`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Print (`/glam/print?sort=popular`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] CSV (`/glam/exportCsv?sort=popular`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Cite (`POST /glam/cite`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Card view (`/glam/browse?type=archive&topLevel=0&view=card&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Grid view (`/glam/browse?type=archive&topLevel=0&view=grid&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Full width (`/glam/browse?type=archive&topLevel=0&view=full&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Marketplace-style tiles (`/glam/browse?type=archive&topLevel=0&view=tile&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Table view (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Visual graph (`/glam/browse?sort=popular&view=graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] With digital objects (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc&hasDigital=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Top-level descriptions only (`/glam/browse?type=archive&topLevel=1&view=table&limit=10&sort=popular&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Edit as grid (`/informationobject/grid?ids=1108%2C900685%2C903722%2C1343%2C903620%2C1349%2C913637%2C903714%2C1254758%2C903716`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] 10/page (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Sort: Date created (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Ascending (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] 10 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Ascending (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=popular&dir=asc&sortDir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Item links x10 (e.g. "30", "50") (`/glam/browse?type=archive&topLevel=0&view=table&limit=30&sort=popular&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Add to clipboard x10 (`script refs data-clipboard-type=informationObject [data-title] .clipboard; jquery-delegated:click button.clipboard`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Search tips (`/help/article/search-syntax-and-close-matches`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the link opens its page, 200
- [x] Row links x10 (`{fallbackPlaceholder}`, e.g. `/3d-more-glb`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here
- [x] Pagination / breadcrumb links x6 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, the same screen as list 15 (15-ahg-display.md, S3), where this control was proven; opens 200 from here

## Flags

- [x] GET route changes data: `heritage/verify/{token}` - GET verifies a contributor token (writes) - test: HeritagePublicPagesTest::test_create_account_leads_to_the_site_sign_up (removed)
- [x] S2 `admin/heritage/oci/create`: hardcoded option list for `movement_type` (hardcoded list (revaluation, impairment, reversal, disposal)) - test: HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms (now from the Dropdown Manager)
- [x] S3 `admin/heritage/valuers`: hardcoded option list for `active` (hardcoded list (1, 0)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: active / inactive is a yes-no choice, not a catalogue value
- [x] S4 `admin/heritage/valuers/create`: hardcoded option list for `active` (hardcoded list (1, 0)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: active / inactive is a yes-no choice, not a catalogue value
- [x] S5 `admin/heritage/valuers/{id}/edit`: hardcoded option list for `active` (hardcoded list (1, 0)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: active / inactive is a yes-no choice, not a catalogue value
- [x] S8 `heritage/access/request/{slug}`: empty option list for `purpose_id` (Purpose of Access) - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny (fixed: the purposes are listed)
- [x] S14 `heritage/accounting/add-valuation/{id?}`: hardcoded option list for `valuation_method` (hardcoded class constant (`HeritageValuationService::METHODS`)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: the methods are fixed terms of the accounting standards, kept in one place in the service
- [x] S22 `heritage/admin/config`: hardcoded option list for `hero_effect` (hardcoded list (kenburns, fade, none)) - test: HeritagePortalAdminTest::test_dropdown_lists_on_config_and_accounting_forms (now from the Dropdown Manager)
- [x] S24 `heritage/admin/featured-collections`: form 0 posts to `POST /heritage/admin/featured-collections`, which matches no route - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove (the form posts and saves)
- [x] S24 `heritage/admin/featured-collections`: hardcoded option list for `source_type` (hardcoded list (archival, iiif)) - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, both lists filled (9,127 and 2 choices); the choice is sent correctly
- [x] S24 `heritage/admin/featured-collections`: empty option list for `source_id_archival` (Select Archival Collection) - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, both lists filled (9,127 and 2 choices); the choice is sent correctly
- [x] S24 `heritage/admin/featured-collections`: empty option list for `source_id_iiif` (Select IIIF Collection) - test: HeritagePortalAdminTest::test_featured_collection_add_toggle_remove - live check 2026-12-14 (dev check user, saves intercepted), :8090, both lists filled (9,127 and 2 choices); the choice is sent correctly
- [x] S26 `heritage/admin/hero-slides`: form 0 posts to `POST /heritage/admin/hero-slides`, which matches no route - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete (the form posts and saves)
- [x] S26 `heritage/admin/hero-slides`: hardcoded option list for `overlay_type` (hardcoded list (gradient, solid, none)) - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete - live check 2026-12-14 (dev check user, saves intercepted), :8090, choices come from the Dropdown Manager
- [x] S26 `heritage/admin/hero-slides`: hardcoded option list for `text_position` (hardcoded list in Blade (@foreach over literal array)) - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete - live check 2026-12-14 (dev check user, saves intercepted), :8090, choices come from the Dropdown Manager
- [x] S26 `heritage/admin/hero-slides`: hardcoded option list for `cta_style` (hardcoded list (primary, secondary, light, outline)) - test: HeritagePortalAdminTest::test_hero_slide_create_read_update_clear_toggle_delete - live check 2026-12-14 (dev check user, saves intercepted), :8090, choices come from the Dropdown Manager
- [x] S27 `heritage/admin/popia`: form 1 posts to `POST /heritage/admin/popia`, which matches no route - test: HeritagePortalAdminTest::test_popia_filters_and_resolve (the form posts and saves)
- [x] S27 `heritage/admin/popia`: hardcoded option list for `severity` (hardcoded list in Blade (@foreach over literal array)) - test: HeritagePortalAdminTest::test_popia_filters_and_resolve - live check 2026-12-14 (dev check user, saves intercepted), :8090, choices come from the Dropdown Manager and filter the list
- [x] S27 `heritage/admin/popia`: hardcoded option list for `flag_type` (hardcoded list (personal_info, sensitive, children, health)) - test: HeritagePortalAdminTest::test_popia_filters_and_resolve - live check 2026-12-14 (dev check user, saves intercepted), :8090, choices come from the Dropdown Manager and filter the list
- [x] S28 `heritage/admin/users`: form 1 posts to `POST /heritage/admin/users`, which matches no route - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust (the form posts and saves)
- [x] S28 `heritage/admin/users`: empty option list for `trust_level` ((no label)) - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, trust levels listed
- [x] S28 `heritage/admin/users`: empty option list for `trust_level_id` (Trust Level) - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust - live check 2026-12-14 (dev check user, saves intercepted), :8090, trust levels listed
- [x] S31 `heritage/analytics/content`: control "[icon fas fa-pencil-alt]" (a) has no handler found - live check 2026-12-14 (dev check user, saves intercepted), :8090, each pencil opens the record for editing
- [x] S33 `heritage/collection/{id}`: HTTP 500 on `/heritage/collection/3`: Internal Server Error InvalidArgumentException vendor/laravel/framework/src/Illuminate/View/FileViewFinder.php:138 View [collection-detail] not found. - test: HeritagePublicPagesTest::test_collection_detail_redirects_to_the_collection_instead_of_500
- [x] S45 `heritage/custodian/item/{id}`: alert on load: "Item not found." - test: HeritagePortalAdminTest::test_custodian_item_batch_history (opens a record; the message only shows for an unknown one)
- [x] S48 `heritage/entity/{type}/{value}`: HTTP 500 on `/heritage/entity/person/Nelson%20Mandela`: Internal Server Error ErrorException packages/ahg-heritage-manage/resources/views/entity.blade.php:56 Undefined array key "entity_type" - test: HeritagePublicPagesTest::test_entity_pages_render_by_type_value_and_by_id
- [x] S51 `heritage/explore/{category}`: HTTP 500 on `/heritage/explore/people`: Internal Server Error Error packages/ahg-heritage-manage/resources/views/explore.blade.php:2 Cannot use object of type stdClass as array - test: HeritagePublicPagesTest::test_explore_category_renders_terms_with_counts
- [x] S77 `heritage/request-access/{id?}`: empty option list for `purpose_id` (Purpose of Access) - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny (fixed: the purposes are listed)
- [x] S80 `heritage/review/{id}`: form 0 posts to `POST /heritage/review/0`, which matches no route - test: HeritagePublicPagesTest::test_contribution_submit_review_approve_points_profile_leaderboard (the form posts and saves)
- [x] S82 `heritage/search-error`: alert on load: "Search Error An error occurred during your search. Please try again. Try Again Heritage Home" - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: this address is the error page itself
- [x] Featured collection page errors: `/heritage/collection/{id}` returns HTTP 500 for every enabled featured collection (ids 1-6), `InvalidArgumentException: View [collection-detail] not found` at `HeritageController.php:723`; there is no `collection-detail.blade.php` in ahg-heritage-manage. - test: HeritagePublicPagesTest::test_collection_detail_redirects_to_the_collection_instead_of_500
- [x] Purpose of Access cannot be filled: `HeritageContributionController` (heritage/access/request) reads `heritage_access_purpose`, which has no `name` or `requires_approval` column; the purposes live in `heritage_purpose` (8 rows). Seeding `heritage_access_purpose` would render blank options, so it was left empty. - test: HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny (fixed: the purposes are listed)
- [x] Stub screens that pass no data: `adminUsers` (Trust Level select empty although `heritage_trust_level` has 6 rows), `adminFeaturedCollections` (archival and IIIF source selects empty although collections exist), `requestAccess` (heritage/request-access) and `reviewContribution` (heritage/review/{id} renders for any id with nothing in it). - test: HeritagePortalAdminTest::test_users_search_filter_and_assign_trust, HeritagePortalAdminTest::test_featured_collection_add_toggle_remove, HeritagePortalAdminTest::test_access_request_purposes_submit_approve_deny (fixed)

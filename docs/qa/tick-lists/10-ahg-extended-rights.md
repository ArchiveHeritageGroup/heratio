# 10 - ahg-extended-rights: CRUD tick list

Scope: Extended rights, embargoes, orphan works, TK labels, rights statements and exports. Includes the extended-rights and embargo screens of ahg-rights-holder-manage.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: embargo 2 (record 902402), artwork `mineral-current` for the per-record rights screens, rights record 3 on `understream-figure` for the record edit screen, QA seed orphan work 1. QA seed data (script `/home/johanpiet/dev-qa-seed.php`, everything tagged "QA seed") was added to heratio_dev on 8 December 2026 and these screens were opened again.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `admin/rights` | `/admin/rights` | 200 | Extended Rights Dashboard |
| S2 | `admin/rights/batch` | `/admin/rights/batch` | 200 | Batch Rights Operations |
| S3 | `admin/rights/browse` | `/admin/rights/browse` | 200 | Browse Rights |
| S4 | `admin/rights/creative-commons` | `/admin/rights/creative-commons` | 200 | Rights Statements & Licenses |
| S5 | `admin/rights/embargo` | `/admin/rights/embargo` | 200 | Embargo Management |
| S6 | `admin/rights/expiring` | `/admin/rights/expiring` | 200 | Expiring Embargoes |
| S7 | `admin/rights/statements` | `/admin/rights/statements` | 200 | Rights Statements & Licenses |
| S8 | `admin/rights/tk-labels` | `/admin/rights/tk-labels` | 200 | Traditional Knowledge Labels |
| S9 | `embargo` | `/embargo` | 200 | Embargo Management |
| S10 | `embargo/{id}` | `/embargo/2` | 200 | Embargo Details |
| S11 | `embargo/{id}/lift` | `/embargo/2/lift` | 200 | Lift Embargo |
| S12 | `embargo/{objectId}/add` | `/embargo/912541/add` | 200 | Add Embargo |
| S13 | `ext-rights-admin` | `/ext-rights-admin` | 200 | Extended Rights Dashboard |
| S14 | `ext-rights-admin/batch` | `/ext-rights-admin/batch` | 200 | Batch Rights Operations |
| S15 | `ext-rights-admin/browse` | `/ext-rights-admin/browse` | 200 | Browse Rights |
| S16 | `ext-rights-admin/embargoes` | `/ext-rights-admin/embargoes` | 200 | Embargo Management |
| S17 | `ext-rights-admin/embargoes/new` | `/ext-rights-admin/embargoes/new` | 200 | New Embargo |
| S18 | `ext-rights-admin/embargoes/{id}/edit` | `/ext-rights-admin/embargoes/2/edit` | 200 | Edit Embargo |
| S19 | `ext-rights-admin/expiring` | `/ext-rights-admin/expiring` | 200 | Expiring Embargoes |
| S20 | `ext-rights-admin/orphan-works` | `/ext-rights-admin/orphan-works` | 200 | Orphan Works Due Diligence |
| S21 | `ext-rights-admin/orphan-works/new` | `/ext-rights-admin/orphan-works/new` | 200 | New Orphan Work Search |
| S22 | `ext-rights-admin/orphan-works/{id}/edit` | `/ext-rights-admin/orphan-works/1/edit` | 200 | Orphan Work Due Diligence |
| S23 | `ext-rights-admin/report` | `/ext-rights-admin/report` | 200 | Rights Summary Report |
| S24 | `ext-rights-admin/statements` | `/ext-rights-admin/statements` | 200 | Rights Statements & Licenses |
| S25 | `ext-rights-admin/tk-labels` | `/ext-rights-admin/tk-labels` | 200 | Traditional Knowledge Labels |
| S26 | `extended-rights` | `/extended-rights` | 200 | Extended Rights Management |
| S27 | `extended-rights/batch` | `/extended-rights/batch` | 200 | Batch Rights Assignment |
| S28 | `extended-rights/dashboard` | `/extended-rights/dashboard` | 200 | Extended Rights Dashboard |
| S29 | `extended-rights/embargo-blocked` | `/extended-rights/embargo-blocked` | 200 | Access Restricted |
| S30 | `extended-rights/embargo-status` | `/extended-rights/embargo-status` | 200 | Embargo Status |
| S31 | `extended-rights/embargoes` | `/extended-rights/embargoes` | 200 | Embargo Management |
| S32 | `extended-rights/expiring-embargoes` | `/extended-rights/expiring-embargoes` | 200 | Expiring Embargoes |
| S33 | `extended-rights/{slug}/clear` | `/extended-rights/mineral-current/clear` | 200 | Clear Extended Rights |
| S34 | `extended-rights/{slug}/edit` | `/extended-rights/mineral-current/edit` | 200 -> /mineral-current/ext-rights/add | Mineral Current |
| S35 | `extended-rights/{slug}/view` | `/extended-rights/mineral-current/view` | 200 | Mineral Current |
| S36 | `rights-admin/embargoes` | `/rights-admin/embargoes` | 200 | Embargoes |
| S37 | `rights-admin/embargoes/{id}/edit` | `/rights-admin/embargoes/2/edit` | 200 | Edit Embargo |
| S38 | `{slug}/ext-rights` | `/mineral-current/ext-rights` | 200 | Mineral Current |
| S39 | `{slug}/ext-rights/add` | `/mineral-current/ext-rights/add` | 200 | Mineral Current |
| S40 | `{slug}/ext-rights/embargo` | `/mineral-current/ext-rights/embargo` | 200 | Mineral Current |
| S41 | `{slug}/ext-rights/orphan-work` | `/mineral-current/ext-rights/orphan-work` | 200 | Mineral Current |
| S42 | `{slug}/ext-rights/tk-labels` | `/mineral-current/ext-rights/tk-labels` | 200 | Mineral Current |
| S43 | `{slug}/ext-rights/{id}/edit` | `/understream-figure/ext-rights/3/edit` | 200 | Understream Figure |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET` admin/rights/export - export or download : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200; CSV and JSON-LD download
- [x] `GET` admin/rights/export/csv - export or download : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200; CSV and JSON-LD download
- [x] `GET` admin/rights/export/jsonld - export or download : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200; CSV and JSON-LD download
- [x] `GET` api/ext-rights/{id}/check - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_rights_follow_their_record - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200 JSON
- [x] `GET` api/ext-rights/{id}/embargo - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_rights_follow_their_record - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200 JSON
- [x] `GET` ext-rights-admin/embargoes/process-expired - not opened by the crawl (GET runs processExpiredEmbargoes (state change on GET)) : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only (now a button, POST)
- [x] `GET` ext-rights-admin/export - export or download : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200; CSV and JSON-LD download
- [x] `GET` ext-rights-admin/export/csv - export or download : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200; CSV and JSON-LD download
- [x] `GET` ext-rights-admin/export/jsonld - export or download : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200; CSV and JSON-LD download
- [x] `GET` ext-rights-admin/orphan-works/{id}/complete - not opened by the crawl (GET marks orphan search complete (state change on GET)) : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion (now a button, POST)
- [x] `GET` extended-rights/export - export or download : returns the right data for the calling screen - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, 200; CSV and JSON-LD download

## S1. Extended Rights Dashboard

Route: `GET admin/rights` (`RightsAdminController@index`)
Checked at: `/admin/rights`

Views: `packages/ahg-extended-rights/resources/views/admin/index.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Batch Assign Rights (`/admin/rights/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Manage Embargoes (`/admin/rights/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Rights (`/admin/rights/export`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Back to Settings (`/admin/settings`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S2. Batch Rights Operations

Route: `GET admin/rights/batch` (`RightsAdminController@batch`)
Checked at: `/admin/rights/batch`

Views: `packages/ahg-extended-rights/resources/views/admin/batch.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- form 0 #batch-rights-form: `POST /ext-rights-admin/batch` -> `RightsAdminController@batchStore` (action)

### Fields

**1. Select Action**

- [x] Assign Rights Apply rights to selected objects (`batch_action`, radio, choices: Assign Rights Apply rights to , Apply Embargo Restrict access , Clear Rights Remove rights fro) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear - live check 2026-12-14 (dev check user, saves intercepted), :8090, shows the fields of the chosen action

**2. Select Objects**

- [x] Object IDs (one per line or comma-separated) (`object_ids`, textarea, required) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Overwrite existing rights (`overwrite`, checkbox) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_batch_overwrite_decides_between_adding_and_replacing

**3. Rights Details**

- [x] Rights Statement (`rights_statement_id`, select, options: `$statements` = $rightsStatements; 13 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Creative Commons License (`creative_commons_id`, select, options: `$ccLicenses` = $this->service->getCcLicenses(); 9 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Rights holder (`rights_holder_id`, select, options: `$donors` = $this->service->getRightsHolderOptions(); 13 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Copyright Notice (`copyright_notice`, text) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] TK Attribution (`tk_label_ids[]`, checkbox, choices: TK Attribution, BC Research Use, BC Consent Before, BC Provenance, BC Multiple Communities, BC Clan, BC Outreach, TK Non-Commercial, TK Community Voice, TK Culturally Sensitive) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear

**Embargo Details**

- [x] Embargo Type (`embargo_type`, select, options: `$formOptions` = $this->service->getFormOptions(); 7 on screen) [hidden until shown by script] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Reason (`embargo_reason`, select, options: `$formOptions` = $this->service->getFormOptions(); 10 on screen) [hidden until shown by script] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] End Date (optional) (`embargo_end_date`, date) [hidden until shown by script] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Cancel (`/ext-rights-admin`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Execute Batch Operation (`POST /ext-rights-admin/batch`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear - live check 2026-12-14 (dev check user, saves intercepted), :8090, shows the fields of the chosen action

## S3. Browse Rights

Route: `GET admin/rights/browse` (`RightsAdminController@browse`)
Checked at: `/admin/rights/browse`

Views: `packages/ahg-extended-rights/resources/views/admin/browse.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] Type (`type`, select, options: hardcoded list (rights_statement, cc_license, tk_label, embargo); 5 on screen) : applies | clears | combined - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, filters narrow the list
- [x] Search (`q`, text) : applies | clears | combined - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, filters narrow the list
- [x] Repository (`repository`, select, options: `$repositories` = DB::table('repository as r') ->leftJoin('actor_i18n as ai', function ($j) { $j->on('r.id',; 2 on screen) (CHECK: option with blank text) : applies | clears | combined - test: ExtendedRightsTickTest::test_browse_filters_by_repository_and_staff_lists_filter_and_lift

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind - live check 2026-12-14 (dev check user, saves intercepted), :8090, filters narrow the list
- [x] Clear (`/ext-rights-admin/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, shows the whole list again
- [x] Row links x6 (`{fallbackPlaceholder}`, e.g. `/egyptian-boat`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Row links x6 (`{slug}/ext-rights`, e.g. `/egyptian-boat/ext-rights`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S4. Rights Statements & Licenses

Route: `GET admin/rights/creative-commons` (`RightsAdminController@statements`)
Checked at: `/admin/rights/creative-commons`

Views: `packages/ahg-extended-rights/resources/views/admin/statements.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] rightsstatements.org (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] creativecommons.org (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View Statement (`/vocab/CNE/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View Statement (`/vocab/UND/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View Statement (`/vocab/NKC/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View License (`/publicdomain/zero/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View License (`/licenses/by/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View License (`/licenses/by-sa/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View License (`/licenses/by-nc/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View License (`/licenses/by-nc-sa/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View License (`/licenses/by-nd/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View License (`/licenses/by-nc-nd/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] View License (`/publicdomain/mark/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200

## S5. Embargo Management

Route: `GET admin/rights/embargo` (`RightsAdminController@embargoes`)
Checked at: `/admin/rights/embargo`

Views: `packages/ahg-extended-rights/resources/views/admin/embargoes.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /ext-rights-admin/embargoes/{id}/lift` -> `RightsAdminController@embargoLift` (action)
- forms x2 (one per row, first is form 1): `POST /ext-rights-admin/embargoes/{id}/extend` -> `RightsAdminController@embargoExtend` (action)

### Fields

**Lift Embargo**

- [x] Reason for lifting (`lift_reason`, textarea, x2, one per row/form) [in dialog] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog opens and sends

**Extend Embargo**

- [x] New End Date (`new_end_date`, date, required, x2, one per row/form) [in dialog] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog opens and sends
- [x] Reason for extension (`extend_reason`, textarea, x2, one per row/form) [in dialog] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog opens and sends

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] New Embargo (`/ext-rights-admin/embargoes/new`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Active (`/ext-rights-admin/embargoes?status=active`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Lifted (`/ext-rights-admin/embargoes?status=lifted`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Expired (`/ext-rights-admin/embargoes?status=expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] All (`/ext-rights-admin/embargoes?status=all`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] (no text: btn-close) x4 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, closes; nothing sent
- [x] Cancel x4 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, closes; nothing sent
- [x] Lift Embargo x2 (`POST /ext-rights-admin/embargoes/{id}/lift`) [in collapsed/hidden section] : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog opens and sends
- [x] Extend Embargo x2 (`POST /ext-rights-admin/embargoes/{id}/extend`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_embargo_lists_filter_and_lift_and_extend_work - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog opens and sends
- [x] Lift (`data-bs-toggle=modal data-bs-target=#liftModal9`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, dialog opens
- [x] Extend (`data-bs-toggle=modal data-bs-target=#extendModal9`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, dialog opens
- [x] Row links x2 (`{fallbackPlaceholder}`, e.g. `/openric-demo-leroux-journals`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Row links x2 (`ext-rights-admin/embargoes/{id}/edit`, e.g. `/ext-rights-admin/embargoes/4/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S6. Expiring Embargoes

Route: `GET admin/rights/expiring` (`RightsAdminController@expiringEmbargoes`)
Checked at: `/admin/rights/expiring`

Views: `packages/ahg-extended-rights/resources/views/admin/expiring-embargoes.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] (no label) (`days`, select, options: hardcoded list (7, 30, 60, 90); 4 on screen) : applies | clears | combined - test: ExtendedRightsTickTest::test_expiring_page_lists_lifts_and_extends

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `extend_days` (input, `expiring-embargoes.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_expiring_page_lists_lifts_and_extends

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends

## S7. Rights Statements & Licenses

Route: `GET admin/rights/statements` (`RightsAdminController@statements`)
Checked at: `/admin/rights/statements`

Views: `packages/ahg-extended-rights/resources/views/admin/statements.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Same screen as S4 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/admin/rights/statements` opens the same screen as S4 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S8. Traditional Knowledge Labels

Route: `GET admin/rights/tk-labels` (`RightsAdminController@tkLabels`)
Checked at: `/admin/rights/tk-labels`

Views: `packages/ahg-extended-rights/resources/views/admin/tk-labels.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- forms x15 (one per row, first is form 0): `POST /ext-rights-admin/tk-labels/remove` -> `RightsAdminController@removeTkLabel` (delete)

### Fields

**Label Assignments**

- [x] (no label) (`object_id`, hidden, value=1264537, x15, one per row/form) : carried through on save with the right value - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] (no label) (`label_id`, hidden, value=1, x15, one per row/form) : carried through on save with the right value - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `tk_label_id` (select, `tk-labels.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] `community_name` (input, `tk-labels.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] `community_contact` (textarea, `tk-labels.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] `custom_text` (textarea, `tk-labels.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Assign Label (`data-bs-toggle=modal data-bs-target=#assignModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, dialog opens (fixed: it did nothing)
- [x] Local Contexts (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] [icon fas fa-times] x15 (`POST /ext-rights-admin/tk-labels/remove`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] ID: 902402 x3 (`href=#`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, replaced by plain text or a link to the record (fixed)
- [x] Row links x5 (`{fallbackPlaceholder}`, e.g. `/egyptian-boat`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S9. Embargo Management

Route: `GET embargo` (`EmbargoController@index`)
Checked at: `/embargo`

Views: `packages/ahg-rights-holder-manage/resources/views/embargo/index.blade.php`

### Buttons and links

- [x] Object #1264537 (`/embargo/9`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Row links x2 (`embargo/{id}`, e.g. `/embargo/4`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S10. Embargo Details

Route: `GET embargo/{id}` (`EmbargoController@show`)
Checked at: `/embargo/2`

Views: `packages/ahg-rights-holder-manage/resources/views/embargo/view.blade.php`

### Buttons and links

- [x] Back to Embargoes (`/embargo`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S11. Lift Embargo

Route: `GET embargo/{id}/lift` (`EmbargoController@liftForm`)
Checked at: `/embargo/2/lift`

Views: `packages/ahg-rights-holder-manage/resources/views/embargo/lift.blade.php`

Forms:

- form 0: `POST /embargo/2/lift` -> `EmbargoController@lift` (action)

### Fields

**Confirm Lift Embargo**

- [x] Reason for lifting (optional) (`lift_reason`, textarea) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children - live check 2026-12-14 (dev check user, saves intercepted), :8090, sends the reason

### Buttons and links

- [x] Cancel (`/index.php/ahgVoice/getSettings`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, leads to the embargo
- [x] Lift Embargo (`POST /embargo/{id}/lift`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children - live check 2026-12-14 (dev check user, saves intercepted), :8090, sends the reason

## S12. Add Embargo

Route: `GET embargo/{objectId}/add` (`EmbargoController@create`)
Checked at: `/embargo/912541/add`

Views: `packages/ahg-rights-holder-manage/resources/views/embargo/add.blade.php`

Forms:

- form 0: `POST /embargo/912541/add` -> `EmbargoController@store` (create)

### Fields

**Embargo Details**

- [x] Embargo Type (`embargo_type`, select, required, options: Dropdown Manager (`embargo_type`); 7 on screen) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children
- [x] Start Date (`start_date`, date, required) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children
- [x] End Date (`end_date`, date) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children
- [x] Perpetual (no end date) (`is_perpetual`, checkbox) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children - live check 2026-12-14 (dev check user, saves intercepted), :8090, ticking it switches the end date off
- [x] Reason (`reason`, text) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children
- [x] Public Message (`public_message`, textarea) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children
- [x] Internal Notes (`notes`, textarea) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children

**Notifications**

- [x] Send notification before expiry (`notify_on_expiry`, checkbox) (CHECK: not saved? `notify_on_expiry` not found in `EmbargoController@store` or its services) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children
- [x] Notify days before expiry (`notify_days_before`, number) (CHECK: not saved? `notify_days_before` not found in `EmbargoController@store` or its services) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `apply_to_children` (input, `add.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children

### Buttons and links

- [x] Cancel (`/index.php/ahgVoice/getSettings`) : does what it says; result checked (returns without saving) - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Create Embargo (`POST /embargo/{objectId}/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children

## S13. Extended Rights Dashboard

Route: `GET ext-rights-admin` (`RightsAdminController@index`)
Checked at: `/ext-rights-admin`

Views: `packages/ahg-extended-rights/resources/views/admin/index.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Same screen as S1 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/ext-rights-admin` opens the same screen as S1 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S14. Batch Rights Operations

Route: `GET ext-rights-admin/batch` (`RightsAdminController@batch`)
Checked at: `/ext-rights-admin/batch`

Views: `packages/ahg-extended-rights/resources/views/admin/batch.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Same screen as S2 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/ext-rights-admin/batch` opens the same screen as S2 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S15. Browse Rights

Route: `GET ext-rights-admin/browse` (`RightsAdminController@browse`)
Checked at: `/ext-rights-admin/browse`

Views: `packages/ahg-extended-rights/resources/views/admin/browse.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Same screen as S3 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/ext-rights-admin/browse` opens the same screen as S3 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S16. Embargo Management

Route: `GET ext-rights-admin/embargoes` (`RightsAdminController@embargoes`)
Checked at: `/ext-rights-admin/embargoes`

Views: `packages/ahg-extended-rights/resources/views/admin/embargoes.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Same screen as S5 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/ext-rights-admin/embargoes` opens the same screen as S5 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S17. New Embargo

Route: `GET ext-rights-admin/embargoes/new` (`RightsAdminController@embargoEdit`)
Checked at: `/ext-rights-admin/embargoes/new`

Views: `packages/ahg-extended-rights/resources/views/admin/embargo-edit.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- form 0: `POST /ext-rights-admin/embargoes/new` -> `RightsAdminController@embargoStore` (create)

### Fields

**Target Object**

- [x] Information Object ID (`object_id`, number, required) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field, ExtendedRightsTickTest::test_admin_embargo_form_refuses_bad_input

**Embargo Details**

- [x] Embargo Type (`embargo_type`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 7 on screen) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Reason (`reason`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 9 on screen) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Start Date (`start_date`, date, required) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] End Date (`end_date`, date) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Automatically lift embargo when end date is reached (`auto_release`, checkbox) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Reason Note (`reason_note`, textarea) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field

**Review Settings**

- [x] Review Date (`review_date`, date) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Review Interval (months) (`review_interval_months`, number) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field

**Notifications**

- [x] Notify Before (days) (`notify_before_days`, number) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Notification Emails (`notify_emails`, text) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field

**Internal Note**

- [x] Internal notes not visible to users (placeholder only, no label) (`internal_note`, textarea) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Cancel (`/ext-rights-admin/embargoes`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Save Embargo (`POST /ext-rights-admin/embargoes/new`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field - live check 2026-12-14 (dev check user, saves intercepted), :8090, sends

## S18. Edit Embargo

Route: `GET ext-rights-admin/embargoes/{id}/edit` (`RightsAdminController@embargoEdit`)
Checked at: `/ext-rights-admin/embargoes/2/edit`

Views: `packages/ahg-extended-rights/resources/views/admin/embargo-edit.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- form 0: `POST /ext-rights-admin/embargoes/2/edit` -> `RightsAdminController@embargoStore` (edit)

### Fields

**Target Object**

- [x] Information Object ID (`object_id`, number, required, read-only) : R shows the stored value (read-only on this form) - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field, ExtendedRightsTickTest::test_admin_embargo_form_refuses_bad_input

**Embargo Details**

- [x] Embargo Type (`embargo_type`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Reason (`reason`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 9 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Start Date (`start_date`, date, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] End Date (`end_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Automatically lift embargo when end date is reached (`auto_release`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Reason Note (`reason_note`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field

**Review Settings**

- [x] Review Date (`review_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Review Interval (months) (`review_interval_months`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field

**Notifications**

- [x] Notify Before (days) (`notify_before_days`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field
- [x] Notification Emails (`notify_emails`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field

**Internal Note**

- [x] Internal notes not visible to users (placeholder only, no label) (`internal_note`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Cancel (`/ext-rights-admin/embargoes`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Save Embargo (`POST /ext-rights-admin/embargoes/{id}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_admin_embargo_form_saves_keeps_changes_and_clears_every_field - live check 2026-12-14 (dev check user, saves intercepted), :8090, sends

## S19. Expiring Embargoes

Route: `GET ext-rights-admin/expiring` (`RightsAdminController@expiringEmbargoes`)
Checked at: `/ext-rights-admin/expiring`

Views: `packages/ahg-extended-rights/resources/views/admin/expiring-embargoes.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Same screen as S6 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/ext-rights-admin/expiring` opens the same screen as S6 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S20. Orphan Works Due Diligence

Route: `GET ext-rights-admin/orphan-works` (`RightsAdminController@orphanWorks`)
Checked at: `/ext-rights-admin/orphan-works`

Views: `packages/ahg-extended-rights/resources/views/admin/orphan-works.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] New Search (`/ext-rights-admin/orphan-works/new`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] All (`/ext-rights-admin/orphan-works?status=all`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] In Progress (`/ext-rights-admin/orphan-works?status=in_progress`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Completed (`/ext-rights-admin/orphan-works?status=completed`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Rights Holder Found (`/ext-rights-admin/orphan-works?status=rights_holder_found`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Row links x2 (`{fallbackPlaceholder}`, e.g. `/digital-tide`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Row links x2 (`ext-rights-admin/orphan-works/{id}/edit`, e.g. `/ext-rights-admin/orphan-works/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Row links (`/ext-rights-admin/orphan-works/1/complete`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends

## S21. New Orphan Work Search

Route: `GET ext-rights-admin/orphan-works/new` (`RightsAdminController@orphanWorkEdit`)
Checked at: `/ext-rights-admin/orphan-works/new`

Views: `packages/ahg-extended-rights/resources/views/admin/orphan-work-edit.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- form 0: `POST /ext-rights-admin/orphan-works/new` -> `RightsAdminController@orphanWorkStore` (create)

### Fields

**Work Details**

- [x] Object ID (`object_id`, number, required) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Work Type (`work_type`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 11 on screen) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Search Jurisdiction (`search_jurisdiction`, text) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Proposed Fee (if any) (`proposed_fee`, number) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Intended Use (`intended_use`, textarea) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `source_type` (select, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `search_date` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `source_name` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `source_url` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `search_terms` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `results_found` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `results_description` (textarea, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Cancel (`/ext-rights-admin/orphan-works`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Save (`POST /ext-rights-admin/orphan-works/new`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion

## S22. Orphan Work Due Diligence

Route: `GET ext-rights-admin/orphan-works/{id}/edit` (`RightsAdminController@orphanWorkEdit`)
Checked at: `/ext-rights-admin/orphan-works/1/edit`

Views: `packages/ahg-extended-rights/resources/views/admin/orphan-work-edit.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Forms:

- form 0: `POST /ext-rights-admin/orphan-works/1/edit` -> `RightsAdminController@orphanWorkStore` (edit)

### Fields

**Work Details**

- [x] Object ID (`object_id`, number, required, read-only) : R shows the stored value (read-only on this form) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Work Type (`work_type`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 11 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Search Jurisdiction (`search_jurisdiction`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Proposed Fee (if any) (`proposed_fee`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Intended Use (`intended_use`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `source_type` (select, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `search_date` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `source_name` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `source_url` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `search_terms` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `results_found` (input, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] `results_description` (textarea, `orphan-work-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Cancel (`/ext-rights-admin/orphan-works`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Save (`POST /ext-rights-admin/orphan-works/{id}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion
- [x] Add Step (`data-bs-toggle=modal data-bs-target=#addStepModal`) : does what it says; result checked (dialog opens with the expected content) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion - live check 2026-12-14 (dev check user, saves intercepted), :8090, dialog opens (fixed: it did nothing)
- [x] Link (`/search`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion (links to the address typed for the step; the seeded one is a made-up example address)
- [x] Complete Search (`/ext-rights-admin/orphan-works/1/complete`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Rights Holder Found (`/ext-rights-admin/orphan-works/1/complete`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends

## S23. Rights Summary Report

Route: `GET ext-rights-admin/report` (`RightsAdminController@report`)
Checked at: `/ext-rights-admin/report`

Views: `packages/ahg-extended-rights/resources/views/admin/report.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/ext-rights-admin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Embargoes (`/ext-rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Statements & Licenses (`/ext-rights-admin/statements`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Retention & Disposal (`/admin/records/schedules`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Summary x2 (`/ext-rights-admin/report?type=summary`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Embargoes (`/ext-rights-admin/report?type=embargoes&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Export TK Labels (`/ext-rights-admin/report?type=tk_labels&export=csv`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, CSV downloads
- [x] Process Expired (`/ext-rights-admin/embargoes/process-expired`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then sends
- [x] Embargoes (`/ext-rights-admin/report?type=embargoes`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Orphan Works (`/ext-rights-admin/report?type=orphan_works`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK Labels (`/ext-rights-admin/report?type=tk_labels`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_reports_show_the_same_columns_as_their_csv - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S24. Rights Statements & Licenses

Route: `GET ext-rights-admin/statements` (`RightsAdminController@statements`)
Checked at: `/ext-rights-admin/statements`

Views: `packages/ahg-extended-rights/resources/views/admin/statements.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Same screen as S4 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/ext-rights-admin/statements` opens the same screen as S4 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S25. Traditional Knowledge Labels

Route: `GET ext-rights-admin/tk-labels` (`RightsAdminController@tkLabels`)
Checked at: `/ext-rights-admin/tk-labels`

Views: `packages/ahg-extended-rights/resources/views/admin/tk-labels.blade.php`, `packages/ahg-extended-rights/resources/views/admin/_sidebar.blade.php`

Same screen as S8 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/ext-rights-admin/tk-labels` opens the same screen as S8 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S26. Extended Rights Management

Route: `GET extended-rights` (`ExtendedRightsController@index`)
Checked at: `/extended-rights`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/index.blade.php`

### Buttons and links

- [x] InC (`/vocab/InC/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] InC-OW-EU (`/vocab/InC-OW-EU/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] InC-EDU (`/vocab/InC-EDU/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] InC-NC (`/vocab/InC-NC/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] InC-RUU (`/vocab/InC-RUU/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] NoC-CR (`/vocab/NoC-CR/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] NoC-NC (`/vocab/NoC-NC/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] NoC-OKLR (`/vocab/NoC-OKLR/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] NoC-US (`/vocab/NoC-US/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] CNE (`/vocab/CNE/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] UND (`/vocab/UND/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] NKC (`/vocab/NKC/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] CC0-1.0 (`/publicdomain/zero/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] CC-BY-4.0 (`/licenses/by/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] CC-BY-SA-4.0 (`/licenses/by-sa/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] CC-BY-NC-4.0 (`/licenses/by-nc/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] CC-BY-NC-SA-4.0 (`/licenses/by-nc-sa/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] CC-BY-ND-4.0 (`/licenses/by-nd/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] CC-BY-NC-ND-4.0 (`/licenses/by-nc-nd/4.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] PDM-1.0 (`/publicdomain/mark/1.0/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-A (`/label/tk-attribution/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-NC (`/label/tk-non-commercial/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-C (`/label/tk-community/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-CV (`/label/tk-culturally-sensitive/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-SS (`/label/tk-secret-sacred/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-MC (`/label/tk-multiple-communities/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-MR (`/label/tk-men-restricted/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-WR (`/label/tk-women-restricted/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-SR (`/label/tk-seasonal/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-F (`/label/tk-family/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-O (`/label/tk-outreach/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-V (`/label/tk-verified/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] TK-NV (`/label/tk-non-verified/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] BC-R (`/label/bc-research/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] BC-CB (`/label/bc-consent-before/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14, :8090: Local Contexts no longer has this page (404), so the stored address was cleared on dev; the label now shows as plain text and the other 18 label links open 200
- [x] BC-P (`/label/bc-provenance/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] BC-MC (`/label/bc-multiple-communities/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] BC-CL (`/label/bc-clan/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] BC-O (`/label/bc-outreach/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the outside page opens 200
- [x] Batch Assign Rights (`/extended-rights/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Manage Embargoes (`/extended-rights/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S27. Batch Rights Assignment

Route: `GET extended-rights/batch` (`ExtendedRightsController@batch`)
Checked at: `/extended-rights/batch`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/batch.blade.php`

Forms:

- form 0 #batch-rights-form: `POST /extended-rights/batch` -> `ExtendedRightsController@batchStore` (action)

### Fields

**1. Select Action**

- [x] Assign Rights Apply rights to selected objects (`batch_action`, radio, choices: Assign Rights Apply rights to , Apply Embargo Restrict access , Clear Rights Remove rights fro) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear - live check 2026-12-14 (dev check user, saves intercepted), :8090, shows the fields of the chosen action

**2. Select Objects**

- [x] Search and select objects (`object_ids[]`, multi-select, options: `$topLevelRecords ?? []`; 500 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear - live check 2026-12-14 (dev check user, saves intercepted), :8090, the searchable list finds and picks records (fixed)
- [x] Overwrite existing rights (`overwrite`, checkbox) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_batch_overwrite_decides_between_adding_and_replacing

**3. Rights Details**

- [x] Rights Statement (`rights_statement_id`, select, options: `$rightsStatements` = Schema::hasTable('rights_statement') ? DB::table('rights_statement as rs') ->leftJoin('rig; 13 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Creative Commons License (`creative_commons_id`, select, options: `$ccLicenses` = Schema::hasTable('rights_cc_license') ? DB::table('rights_cc_license as cc') ->leftJoin('r; 9 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Rights Holder (`rights_holder_id`, select, options: `$donors` = DB::table('donor') ->join('actor_i18n', 'donor.id', '=', 'actor_i18n.id') ->where('actor_i; 9 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Copyright Notice (`copyright_notice`, text) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] TK Attribution (`tk_label_ids[]`, checkbox, choices: TK Attribution, TK Non-Commercial, TK Community Voice, TK Culturally Sensitive, TK Secret/Sacred, TK Multiple Communities, TK Men Restricted, TK Women Restricted, TK Seasonal, TK Family) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear

**Embargo Details**

- [x] Embargo Type (`embargo_type`, select, options: `$formOptions` = app(ExtendedRightsService::class)->getFormOptions(); 7 on screen) [hidden until shown by script] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] Reason (`embargo_reason`, select, options: `$formOptions` = app(ExtendedRightsService::class)->getFormOptions(); 10 on screen) [hidden until shown by script] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear
- [x] End Date (optional) (`embargo_end_date`, date) [hidden until shown by script] : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear

### Buttons and links

- [x] Cancel (`/extended-rights/dashboard`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Execute Batch Operation (`POST /extended-rights/batch`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_both_batch_screens_assign_embargo_and_clear - live check 2026-12-14 (dev check user, saves intercepted), :8090, shows the fields of the chosen action

## S28. Extended Rights Dashboard

Route: `GET extended-rights/dashboard` (`ExtendedRightsController@dashboard`)
Checked at: `/extended-rights/dashboard`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/dashboard.blade.php`

### Buttons and links

- [x] Batch Assign Rights (`/extended-rights/batch`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Manage Embargoes (`/extended-rights/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Export Rights (`/extended-rights/export`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Back to Settings (`/admin/settings`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S29. extended-rights/embargo-blocked

Route: `GET extended-rights/embargo-blocked` (`ExtendedRightsController@embargoBlocked`)
Checked at: `/extended-rights/embargo-blocked`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/embargo-blocked.blade.php`

### Buttons and links

- [x] Return to homepage (`/homepage`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Go back (`href=javascript:history.back()`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns to the page before

## S30. Embargo Status

Route: `GET extended-rights/embargo-status` (`ExtendedRightsController@embargoStatus`)
Checked at: `/extended-rights/embargo-status`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/embargo-status.blade.php`, `packages/ahg-rights-holder-manage/resources/views/extendedRights/_embargo-status.blade.php`

### Buttons and links

- [x] View All Embargoes (`/extended-rights/embargoes`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S31. Embargo Management

Route: `GET extended-rights/embargoes` (`ExtendedRightsController@embargoes`)
Checked at: `/extended-rights/embargoes`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/embargoes.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /extended-rights/lift-embargo/{id}` -> `ExtendedRightsController@liftEmbargo` (action)

### Buttons and links

- [x] Lift x2 (`POST /extended-rights/lift-embargo/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExtendedRightsTickTest::test_browse_filters_by_repository_and_staff_lists_filter_and_lift
- [x] Back to Extended Rights (`/extended-rights`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Row links x2 (`{fallbackPlaceholder}`, e.g. `/openric-demo-leroux-journals`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S32. Expiring Embargoes

Route: `GET extended-rights/expiring-embargoes` (`ExtendedRightsController@expiringEmbargoes`)
Checked at: `/extended-rights/expiring-embargoes`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/expiring-embargoes.blade.php`

Forms:

- form 0: `POST /extended-rights/lift-embargo/9` -> `ExtendedRightsController@liftEmbargo` (action)

### Buttons and links

- [x] 7 days (`/extended-rights/expiring-embargoes?days=7`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_browse_filters_by_repository_and_staff_lists_filter_and_lift
- [x] 90 days (`/extended-rights/expiring-embargoes?days=90`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_browse_filters_by_repository_and_staff_lists_filter_and_lift
- [x] 30 days (`/extended-rights/expiring-embargoes?days=30`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_browse_filters_by_repository_and_staff_lists_filter_and_lift
- [x] Lift Embargo (`POST /extended-rights/lift-embargo/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExtendedRightsTickTest::test_browse_filters_by_repository_and_staff_lists_filter_and_lift
- [x] Row links (`/samplearchive`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S33. Clear Extended Rights

Route: `GET extended-rights/{slug}/clear` (`ExtendedRightsController@clear`)
Checked at: `/extended-rights/mineral-current/clear`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/clear.blade.php`

Forms:

- form 0: `POST /extended-rights/mineral-current/clear` -> `ExtendedRightsController@clearStore` (action)

### Buttons and links

- [x] Yes, clear all rights (`POST /extended-rights/{slug}/clear`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_clear_screen_removes_the_records_rights
- [x] Cancel (`/extended-rights/mineral-current/view`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S34. Mineral Current

Route: `GET extended-rights/{slug}/edit` (`ExtendedRightsController@edit`)
Checked at: `/extended-rights/mineral-current/edit`

Forms:

- form 0 #rightsEditForm: `POST /mineral-current/ext-rights/add` -> `RightsController@store` (edit)

### Fields

**Rights basis**

- [x] Basis (`basis`, select, required, options: not traced: built in a shared partial, component or script; 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights Statement (`rights_statement_id`, select, options: not traced: built in a shared partial, component or script; 13 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Copyright status (`copyright_status`, select, options: not traced: built in a shared partial, component or script; 4 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Status determination date (`copyright_status_date`, date) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Jurisdiction (`copyright_jurisdiction`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Copyright note (`copyright_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Creative Commons License (`cc_license_id`, select, options: not traced: built in a shared partial, component or script; 9 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] License identifier (`license_identifier`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] License terms (`license_terms`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] License note (`license_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Jurisdiction (`statute_jurisdiction`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Determination date (`statute_determination_date`, date) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Statute citation (`statute_citation`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Statute note (`statute_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Donor name (`donor_name`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Donor note (`donor_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Policy identifier (`policy_identifier`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Policy note (`policy_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Start date (`start_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] End date (`end_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Open (`end_date_open`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights holder record (`copyright_holder_actor_id`, select, options: not traced: built in a shared partial, component or script; 13 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights holder name (`copyright_holder`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights holder URI (`rights_holder_uri`, url) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights note (`rights_note`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Usage conditions (`restriction_note`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field

**Traditional Knowledge and Biocultural labels**

- [x] (no label) (`tk_labels_present`, hidden, value=1) : carried through on save with the right value - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] TK Attribution (TK-A) (`tk_label_ids[]`, checkbox, choices: TK Attribution (TK-A), BC Research Use (BC-R), BC Consent Before (BC-CB), BC Provenance (BC-P), BC Multiple Communities (BC-MC, BC Clan (BC-CL), BC Outreach (BC-O), TK Non-Commercial (TK-NC), TK Community Voice (TK-C), TK Culturally Sensitive (TK-CV) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field, ExtendedRightsEditorTest::test_all_tk_labels_are_saved_as_the_label_ticked

**Act / Granted rights**

- [x] (no label) (`acts[]`, select, options: not traced: built in a shared partial, component or script; 12 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] (no label) (`restrictions[]`, select, options: not traced: built in a shared partial, component or script; 32 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Reason (optional) (placeholder only, no label) (`restriction_reasons[]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field

### Buttons and links

- [x] Rights basis (`data-bs-toggle=collapse data-bs-target=#basisSection`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes
- [x] Traditional Knowledge and Biocultural labels (`data-bs-toggle=collapse data-bs-target=#tkSection`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes
- [x] Act / Granted rights (`data-bs-toggle=collapse data-bs-target=#actsSection`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes
- [x] Remove (`script refs .remove-grant`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds and removes one row; a new row starts as "allow" (fixed)
- [x] Add act (`#addGrantedRight listener:click; script refs #addGrantedRight`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds and removes one row; a new row starts as "allow" (fixed)
- [x] Save (`POST /{slug}/ext-rights/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field - live check 2026-12-14 (dev check user, saves intercepted), :8090, sends
- [x] Cancel (`/mineral-current/ext-rights`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S35. Mineral Current

Route: `GET extended-rights/{slug}/view` (`ExtendedRightsController@view`)
Checked at: `/extended-rights/mineral-current/view`

Views: `packages/ahg-rights-holder-manage/resources/views/extendedRights/view.blade.php`

### Buttons and links

- [x] Back to record (`/mineral-current`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Add Rights Information (`/extended-rights/mineral-current/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] All rights records (`/mineral-current/ext-rights`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S36. Embargoes

Route: `GET rights-admin/embargoes` (`RightsAdminController@embargoes`)
Checked at: `/rights-admin/embargoes`

Views: `packages/ahg-rights-holder-manage/resources/views/rightsAdmin/embargoes.blade.php`, `packages/ahg-rights-holder-manage/resources/views/rightsAdmin/_sidebar.blade.php`

### Buttons and links

- [x] Dashboard (`/rights-admin`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Embargoes (`/rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Orphan Works (`/rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Rights Statements (`/rights-admin/statements`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] TK Labels (`/rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Report (`/rights-admin/report`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Row links x7 (`rights-admin/embargoes/{id}/edit`, e.g. `/rights-admin/embargoes/10/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there

## S37. Edit Embargo

Route: `GET rights-admin/embargoes/{id}/edit` (`RightsAdminController@embargoEdit`)
Checked at: `/rights-admin/embargoes/2/edit`

Views: `packages/ahg-rights-holder-manage/resources/views/rightsAdmin/embargo-edit.blade.php`, `packages/ahg-rights-holder-manage/resources/views/rightsAdmin/_sidebar.blade.php`

Forms:

- form 0: `PUT /rights-admin/embargoes/2` -> `RightsAdminController@embargoUpdate` (edit)

### Fields

**Embargo Details**

- [x] Embargo Type (`embargo_type`, select, options: hardcoded list in Blade (@foreach over literal array); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Start Date (`start_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] End Date (`end_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Reason (`reason`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Perpetual (`is_perpetual`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Active (`is_active`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there

### Buttons and links

- [x] Dashboard (`/rights-admin`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Embargoes (`/rights-admin/embargoes`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Orphan Works (`/rights-admin/orphan-works`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Rights Statements (`/rights-admin/statements`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] TK Labels (`/rights-admin/tk-labels`) : does what it says; result checked (print view opens with the right records) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Report (`/rights-admin/report`) : does what it says; result checked (opens the right page/record) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Cancel (`/rights-admin/embargoes`) : does what it says; result checked (returns without saving) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there
- [x] Save (`PUT /rights-admin/embargoes/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first - live check 2026-12-14 (dev check user, saves intercepted), :8090, the old address leads to the one set of admin screens (S5, S18), which is ticked there

## S38. Mineral Current

Route: `GET {slug}/ext-rights` (`RightsController@index`)
Checked at: `/mineral-current/ext-rights`

Views: `packages/ahg-extended-rights/resources/views/rights/index.blade.php`

### Buttons and links

- [x] Back to record (`/mineral-current`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Add rights (`/mineral-current/ext-rights/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Add embargo (`/mineral-current/ext-rights/embargo`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] TK labels (`/mineral-current/ext-rights/tk-labels`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S39. Mineral Current

Route: `GET {slug}/ext-rights/add` (`RightsController@add`)
Checked at: `/mineral-current/ext-rights/add`

Views: `packages/ahg-extended-rights/resources/views/rights/edit.blade.php`

Same screen as S34 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/mineral-current/ext-rights/add` opens the same screen as S34 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user, saves intercepted), :8090, same heading, data and controls

## S40. Mineral Current

Route: `GET {slug}/ext-rights/embargo` (`RightsController@editEmbargo`)
Checked at: `/mineral-current/ext-rights/embargo`

Views: `packages/ahg-extended-rights/resources/views/rights/edit-embargo.blade.php`

Forms:

- form 0: `POST /mineral-current/ext-rights/embargo` -> `RightsController@storeEmbargo` (action)

### Fields

**Embargo Details**

- [x] Embargo Type (`embargo_type`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 7 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_object_embargo_form_round_trip_and_release
- [x] Reason (`reason`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 9 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_object_embargo_form_round_trip_and_release
- [x] Start Date (`start_date`, date, required) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_object_embargo_form_round_trip_and_release
- [x] End Date (`end_date`, date) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_object_embargo_form_round_trip_and_release
- [x] Automatically lift embargo when end date is reached (`auto_release`, checkbox) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_object_embargo_form_round_trip_and_release
- [x] Public note (`reason_note`, textarea) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_object_embargo_form_round_trip_and_release
- [x] Internal Note (`internal_note`, textarea) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_object_embargo_form_round_trip_and_release

### Buttons and links

- [x] Save Embargo (`POST /{slug}/ext-rights/embargo`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_object_embargo_form_round_trip_and_release
- [x] Cancel (`/mineral-current/ext-rights`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S41. Mineral Current

Route: `GET {slug}/ext-rights/orphan-work` (`RightsController@orphanWork`)
Checked at: `/mineral-current/ext-rights/orphan-work`

Views: `packages/ahg-extended-rights/resources/views/rights/orphan-work.blade.php`

### Buttons and links

- [x] Start Search (`/ext-rights-admin/orphan-works/new?object_id=912541`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200
- [x] Back to Rights (`/mineral-current/ext-rights`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S42. Mineral Current

Route: `GET {slug}/ext-rights/tk-labels` (`RightsController@tkLabels`)
Checked at: `/mineral-current/ext-rights/tk-labels`

Views: `packages/ahg-extended-rights/resources/views/rights/tk-labels.blade.php`

Forms:

- form 0: `POST /mineral-current/ext-rights/tk-labels/assign` -> `RightsController@assignTkLabel` (action)

### Fields

**Assign TK Label**

- [x] TK Label (`tk_label_id`, select, required, options: `$availableLabels` = $this->service->getTkLabels(); 20 on screen) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] Community Name (`community_name`, text) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] Community Contact (`community_contact`, textarea) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] Provenance Statement (`provenance_statement`, textarea) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] Cultural Note (`cultural_note`, textarea) : C saved by this form | R shown after save - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens

### Buttons and links

- [x] Assign Label (`POST /{slug}/ext-rights/tk-labels/assign`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsTickTest::test_tk_label_assign_and_remove_from_both_screens
- [x] Back to Rights (`/mineral-current/ext-rights`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## S43. Understream Figure

Route: `GET {slug}/ext-rights/{id}/edit` (`RightsController@edit`)
Checked at: `/understream-figure/ext-rights/3/edit`

Views: `packages/ahg-extended-rights/resources/views/rights/edit.blade.php`

Forms:

- form 0 #rightsEditForm: `POST /understream-figure/ext-rights/3/edit` -> `RightsController@store` (edit)

### Fields

**Rights basis**

- [x] Basis (`basis`, select, required, options: `$formOptions` = $this->service->getFormOptions(); 7 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights Statement (`rights_statement_id`, select, options: `$formOptions` = $this->service->getFormOptions(); 13 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Copyright status (`copyright_status`, select, options: `$formOptions` = $this->service->getFormOptions(); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Status determination date (`copyright_status_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Jurisdiction (`copyright_jurisdiction`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Copyright note (`copyright_note`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Creative Commons License (`cc_license_id`, select, options: `$formOptions` = $this->service->getFormOptions(); 9 on screen) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] License identifier (`license_identifier`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] License terms (`license_terms`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] License note (`license_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Jurisdiction (`statute_jurisdiction`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Determination date (`statute_determination_date`, date) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Statute citation (`statute_citation`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Statute note (`statute_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Donor name (`donor_name`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Donor note (`donor_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Policy identifier (`policy_identifier`, text) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Policy note (`policy_note`, textarea) [hidden until shown by script] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Start date (`start_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] End date (`end_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Open (`end_date_open`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights holder record (`copyright_holder_actor_id`, select, options: `$formOptions` = $this->service->getFormOptions(); 17 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights holder name (`copyright_holder`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights holder URI (`rights_holder_uri`, url) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Rights note (`rights_note`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Usage conditions (`restriction_note`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field

**Traditional Knowledge and Biocultural labels 3**

- [x] (no label) (`tk_labels_present`, hidden, value=1) : carried through on save with the right value - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] TK Attribution (TK-A) (`tk_label_ids[]`, checkbox, choices: TK Attribution (TK-A), BC Research Use (BC-R), BC Consent Before (BC-CB), BC Provenance (BC-P), BC Multiple Communities (BC-MC, BC Clan (BC-CL), BC Outreach (BC-O), TK Non-Commercial (TK-NC), TK Community Voice (TK-C), TK Culturally Sensitive (TK-CV) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field, ExtendedRightsEditorTest::test_all_tk_labels_are_saved_as_the_label_ticked

**Act / Granted rights**

- [x] (no label) (`acts[]`, select, options: `$formOptions` = $this->service->getFormOptions(); 12 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] (no label) (`restrictions[]`, select, options: `$formOptions` = $this->service->getFormOptions(); 32 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field
- [x] Reason (optional) (placeholder only, no label) (`restriction_reasons[]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field

### Buttons and links

- [x] Rights basis (`data-bs-toggle=collapse data-bs-target=#basisSection`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes
- [x] Traditional Knowledge and Biocultural labels 3 (`data-bs-toggle=collapse data-bs-target=#tkSection`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes
- [x] Act / Granted rights (`data-bs-toggle=collapse data-bs-target=#actsSection`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes
- [x] Remove (`script refs .remove-grant`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds and removes one row; a new row starts as "allow" (fixed)
- [x] Add act (`#addGrantedRight listener:click; script refs #addGrantedRight`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds and removes one row; a new row starts as "allow" (fixed)
- [x] Save (`POST /{slug}/ext-rights/{id}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExtendedRightsEditorTest::test_round_trip_of_every_field, ExtendedRightsTickTest::test_rights_form_resaves_unchanged_and_clears_every_field - live check 2026-12-14 (dev check user, saves intercepted), :8090, sends
- [x] Cancel (`/understream-figure/ext-rights`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens 200

## Flags

- [x] GET route changes data: `ext-rights-admin/embargoes/process-expired` - GET runs processExpiredEmbargoes (state change on GET) - test: ExtendedRightsTickTest::test_process_expired_runs_on_a_button_only (fixed: POST only)
- [x] GET route changes data: `ext-rights-admin/orphan-works/{id}/complete` - GET marks orphan search complete (state change on GET) - test: ExtendedRightsTickTest::test_orphan_work_form_steps_and_completion (fixed: POST only)
- [x] S3 `admin/rights/browse`: hardcoded option list for `type` (hardcoded list (rights_statement, cc_license, tk_label, embargo)) - test: ExtendedRightsTickTest::test_browse_filters_and_exports_carry_every_kind (the kinds of rights the page lists, from RightsExportService; not a stored value)
- [x] S3 `admin/rights/browse`: `repository` has 1 option(s) with no visible text (values 6) - test: ExtendedRightsTickTest::test_browse_filters_by_repository_and_staff_lists_filter_and_lift (fixed)
- [x] S6 `admin/rights/expiring`: hardcoded option list for `days` (hardcoded list (7, 30, 60, 90)) - low: UI control values (page size, sort, yes/no) - test: ExtendedRightsTickTest::test_expiring_page_lists_lifts_and_extends (periods of a filter, not a stored value)
- [x] S8 `admin/rights/tk-labels`: control "ID: 902402" (a) has no handler found - live check 2026-12-14 (dev check user, saves intercepted), :8090, no dead links left on the page (fixed)
- [x] S12 `embargo/{objectId}/add`: field `notify_on_expiry` (Send notification before expiry) is not read by `EmbargoController@store` or its services (not saved / ignored?) - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children (fixed: saved)
- [x] S12 `embargo/{objectId}/add`: field `notify_days_before` (Notify days before expiry) is not read by `EmbargoController@store` or its services (not saved / ignored?) - test: ExtendedRightsTickTest::test_embargo_form_stores_every_field_and_reaches_the_children (fixed: saved)
- [x] S37 `rights-admin/embargoes/{id}/edit`: hardcoded option list for `embargo_type` (hardcoded list in Blade (@foreach over literal array)) - test: ExtendedRightsTickTest::test_second_set_of_admin_screens_redirects_to_the_first (screen removed; the one it leads to uses the Dropdown Manager)
- [x] Data note: rights record 1 and embargo 2 point at object 902402, which has no object row or slug on heratio_dev (orphaned rows). - removed from heratio_dev on 2026-12-14 with approval (copy kept outside the repo)

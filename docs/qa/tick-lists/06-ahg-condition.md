# 06 - ahg-condition: CRUD tick list

Scope: Condition reports, condition checks and photos, templates, risk, ConAss condition sync. Includes the /condition/* screens served by ahg-information-object-manage.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: condition report 1 (record 905228), condition check 120, photo 28, NWU demo artwork `mineral-current`, QA seed condition template 8 (Paintings on canvas), QA seed ConAss check 121 (on museum object `duck-duck-go`, with one ConAss photo) and ConAss report 1. QA seed data (script `/home/johanpiet/dev-qa-seed.php`, everything tagged "QA seed") was added to heratio_dev on 8 December 2026 and these screens were opened again.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `admin/condition` | `/admin/condition` | 200 | Condition Reports Administration |
| S2 | `admin/condition-sync` | `/admin/condition-sync` | 200 | Condition sync |
| S3 | `admin/condition-sync/check/{id}` | `/admin/condition-sync/check/121` | 200 | Eend eend gaan |
| S4 | `admin/condition/risk` | `/admin/condition/risk` | 200 | Condition Risk Assessment |
| S5 | `condition/admin` | `/condition/admin` | 200 | Condition Reports Administration |
| S6 | `condition/check/{id}/manage-photos` | `/condition/check/120/manage-photos` | 200 | Condition Photos |
| S7 | `condition/check/{id}/photos` | `/condition/check/120/photos` | 200 | Condition Report |
| S8 | `condition/check/{slug}` | `/condition/check/mineral-current` | 200 | Condition checks |
| S9 | `condition/list` | `/condition/list` | 200 | Condition checks |
| S10 | `condition/photo/{id}/annotate` | `/condition/photo/28/annotate` | 200 | Annotate Condition Photo |
| S11 | `condition/report/{id}` | `/condition/report/1` | 200 | Condition Report |
| S12 | `condition/template/{id}` | `/condition/template/8` | 200 | QA seed - Paintings on canvas |
| S13 | `condition/templates` | `/condition/templates` | 200 | Condition Assessment Templates |
| S14 | `condition/{id}/view` | `/condition/120/view` | 200 | Condition check CC-20260804-913489 |
| S15 | `condition/{slug}` | `/condition/mineral-current` | 200 | Condition Reports - Mineral Current |
| S16 | `condition/{slug}/create` | `/condition/mineral-current/create` | 200 | New Condition Report |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [ ] `GET` admin/condition-sync/photo/{id} - export or download : returns the right data for the calling screen
- [ ] `GET` admin/condition-sync/report/{id} - AJAX/JSON lookup (crawl: HTTP 200, application/pdf) : returns the right data for the calling screen
- [ ] `GET` api/v2/condition-sync/status - AJAX/JSON lookup (crawl: HTTP 401, application/json) : returns the right data for the calling screen
- [ ] `GET` api/v2/condition-sync/templates/{code} - AJAX/JSON lookup (crawl: HTTP 401, application/json) : returns the right data for the calling screen
- [ ] `GET` condition/annotation - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET|POST` condition/api/annotation/{id} - not opened by the crawl (GET|POST annotation endpoint; not opened) : returns the right data for the calling screen
- [ ] `GET` condition/check - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` condition/export/{id} - export or download : returns the right data for the calling screen

## S1. Condition Reports Administration

Route: `GET admin/condition` (`ConditionController@admin`)
Checked at: `/admin/condition`

Views: `packages/ahg-condition/resources/views/admin.blade.php`

### Buttons and links

- [ ] Risk Assessment (`/admin/condition/risk`) : does what it says; result checked (opens the right page/record)
- [ ] Templates (`/condition/templates`) : does what it says; result checked (opens the right page/record)
- [ ] Condition sync (`/admin/condition-sync`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x19 (`condition/check/{id}/manage-photos`, e.g. `/condition/check/101/manage-photos`) : each opens the right record; result checked (opens the right page/record)

## S2. Condition sync

Route: `GET admin/condition-sync` (`ConditionSyncAdminController@index`)
Checked at: `/admin/condition-sync`

Views: `packages/ahg-condition/resources/views/sync/index.blade.php`

Forms:

- form 0: `POST /admin/condition-sync/profile/1` -> `ConditionSyncAdminController@linkProfile` (action)
- form 1: `POST /admin/condition-sync/queue-retry` -> `ConditionSyncAdminController@retry` (action)
- form 2: `POST /admin/condition-sync/queue/2` -> `ConditionSyncAdminController@resolve` (action)

### Fields

**Site profiles**

- [ ] Repository (`repository_id`, select, options: `$repositories` = DB::table('repository as r')->join('actor_i18n as a'; 2 on screen) : C saved by this form | R shown after save

**Match queue**

- [ ] Record (`record`, text, required) : C saved by this form | R shown after save

### Buttons and links

- [ ] Save (`POST /admin/condition-sync/profile/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Try matching all again (`POST /admin/condition-sync/queue-retry`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Link (`POST /admin/condition-sync/queue/{id}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Row links (`/admin/condition-sync/check/121`) : does what it says; result checked (opens the right page/record)
- [ ] Row links (`/admin/condition-sync/report/1`) : does what it says; result checked (opens the right page/record)

## S3. Eend eend gaan

Route: `GET admin/condition-sync/check/{id}` (`ConditionSyncAdminController@check`)
Checked at: `/admin/condition-sync/check/121`

Views: `packages/ahg-condition/resources/views/sync/check.blade.php`

### Buttons and links

- [ ] Condition sync (`/admin/condition-sync`) : does what it says; result checked (opens the right page/record)
- [ ] ← Eend eend gaan (`/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Open the record (`/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] QA seed condition report (`/admin/condition-sync/report/1`) : does what it says; result checked (opens the right page/record)

## S4. Condition Risk Assessment

Route: `GET admin/condition/risk` (`ConditionController@risk`)
Checked at: `/admin/condition/risk`

Views: `packages/ahg-condition/resources/views/risk.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**13**

- [ ] Risk Level (`level`, select, options: hardcoded list (all, poor, critical); 3 on screen) : applies | clears | combined

### Buttons and links

- [ ] Back to Condition Dashboard (`/admin/condition`) : does what it says; result checked (returns without saving)
- [ ] Filter (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Row links x13 (`condition/{id}/view`, e.g. `/condition/104/view`) : each opens the right record; result checked (opens the right page/record)

## S5. Condition Reports Administration

Route: `GET condition/admin` (`ConditionController@admin`)
Checked at: `/condition/admin`

Views: `packages/ahg-condition/resources/views/admin.blade.php`

Same screen as S1 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/condition/admin` opens the same screen as S1 : does what it says; result checked (same heading, data and controls)

## S6. Condition Photos

Route: `GET condition/check/{id}/manage-photos` (`ConditionController@photos`)
Checked at: `/condition/check/120/manage-photos`

Views: `packages/ahg-condition/resources/views/photos.blade.php`

Forms:

- form 0 #ref: <Node>: `POST /condition/photo/upload` -> `ConditionController@upload` (action)

### Fields

**Upload Photos**

- [ ] (no label) (`condition_check_id`, hidden, value=120) : carried through on save with the right value
- [ ] (no label) (`id`, hidden, value=120) : carried through on save with the right value
- [ ] Photo Type (`photo_type`, select, options: `$photoTypes` = $this->service->getPhotoTypes(); 11 on screen) : C saved by this form | R shown after save
- [ ] Caption (`caption`, text) : C saved by this form | R shown after save
- [ ] Select Photo (`photo`, file, required) : C uploaded and shown on the record

### Buttons and links

- [ ] Upload Photo (`POST /condition/photo/upload`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S7. Condition Report

Route: `GET condition/check/{id}/photos` (`ConditionController@spectrumShow`)
Checked at: `/condition/check/120/photos`

Views: `packages/ahg-information-object-manage/resources/views/condition/show.blade.php`

Forms:

- form 0: `POST /condition/check/120/photos` -> `ConditionController@uploadCheckPhoto` (action)

### Fields

**Photos 0**

- [ ] Photo Type (`image_type`, select, options: `$photoTypes` = (new \AhgCondition\Services\ConditionService())->getPhotoTypes(); 11 on screen) : C saved by this form | R shown after save
- [ ] Caption (`caption`, text) : C saved by this form | R shown after save
- [ ] Photo (`photo`, file, required) : C uploaded and shown on the record

### Buttons and links

- [ ] Upload (`POST /condition/check/{id}/photos`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Save Annotations (`data-action=save-annotations script refs [data-action] data-action=save-annotations`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] View Full Report (`href=# #aiScanViewFull script refs #aiScanViewFull`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back (`/condition/demonstration-collections`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S8. Condition checks

Route: `GET condition/check/{slug}` (`ConditionController@conditionCheck`)
Checked at: `/condition/check/mineral-current`

Views: `packages/ahg-condition/resources/views/condition-check.blade.php`

### Buttons and links

- [ ] Condition reports and checks (`/condition/mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S9. Condition checks

Route: `GET condition/list` (`ConditionController@list`)
Checked at: `/condition/list`

Views: `packages/ahg-condition/resources/views/list.blade.php`

Forms:

- form 0: `GET /condition/list` -> `ConditionController@list` (filter)

### Fields

**(no section heading)**

- [ ] Overall condition (`condition`, select, options: Dropdown Manager (`condition_rating`); 7 on screen) : applies | clears | combined

### Buttons and links

- [ ] Condition dashboard (`/admin/condition`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET /condition/list`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Row links x19 (`condition/{id}/view`, e.g. `/condition/101/view`) : each opens the right record; result checked (opens the right page/record)

## S10. Annotate Condition Photo

Route: `GET condition/photo/{id}/annotate` (`ConditionController@annotate`)
Checked at: `/condition/photo/28/annotate`

Views: `packages/ahg-condition/resources/views/annotate.blade.php`

### Buttons and links

- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S11. Condition Report

Route: `GET condition/report/{id}` (`ConditionController@show`)
Checked at: `/condition/report/1`

Views: `packages/ahg-information-object-manage/resources/views/condition/show.blade.php`

Forms:

- form 0: `POST /condition/report/1/photo` -> `ConditionController@uploadPhoto` (action)
- forms x2 (one per row, first is form 1): `DELETE /condition/photo/{id}` -> `ConditionController@deletePhoto` (delete)

### Fields

**Photos 2**

- [ ] Photo Type (`image_type`, select, options: `$photoTypes` = (new \AhgCondition\Services\ConditionService())->getPhotoTypes(); 11 on screen) : C saved by this form | R shown after save
- [ ] Caption (`caption`, text) : C saved by this form | R shown after save
- [ ] Photo (`photo`, file, required) : C uploaded and shown on the record

### Buttons and links

- [ ] Upload (`POST /condition/report/{id}/photo`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] (no text: card-img-top) x2 (`data-action=annotate script refs [data-action] data-action=annotate [data-photo-id] [data-image-src]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Annotate x2 (`data-action=annotate script refs [data-action] data-action=annotate [data-photo-id] [data-image-src]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] AI Scan x2 (`data-action=ai-scan script refs [data-action] data-action=ai-scan [data-photo-id] [data-image-src]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Delete x2 (`DELETE /condition/photo/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Save Annotations (`data-action=save-annotations script refs [data-action] data-action=save-annotations`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] View Full Report (`href=# #aiScanViewFull script refs #aiScanViewFull`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back (`/condition/egyptian-boat`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S12. QA seed - Paintings on canvas

Route: `GET condition/template/{id}` (`ConditionController@templateView`)
Checked at: `/condition/template/8`

Views: `packages/ahg-condition/resources/views/template-view.blade.php`

### Buttons and links

- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S13. Condition Assessment Templates

Route: `GET condition/templates` (`ConditionController@templateList`)
Checked at: `/condition/templates`

Views: `packages/ahg-condition/resources/views/template-list.blade.php`

### Buttons and links

- [ ] Condition dashboard (`/admin/condition`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x3 (`condition/template/{id}`, e.g. `/condition/template/10`) : each opens the right record; result checked (opens the right page/record)

## S14. Condition check CC-20260804-913489

Route: `GET condition/{id}/view` (`ConditionController@view`)
Checked at: `/condition/120/view`

Views: `packages/ahg-condition/resources/views/view.blade.php`, `packages/ahg-condition/resources/views/partials/_check-details.blade.php`

### Buttons and links

- [ ] Printable report (`/condition/export/120`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Manage photos (`/condition/check/120/manage-photos`) : does what it says; result checked (opens the right page/record)
- [ ] All checks for this record (`/condition/check/demonstration-collections`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S15. condition/{slug}

Route: `GET condition/{slug}` (`ConditionController@index`)
Checked at: `/condition/mineral-current`

Views: `packages/ahg-information-object-manage/resources/views/condition/index.blade.php`

### Buttons and links

- [ ] Back (`/mineral-current`) : does what it says; result checked (returns without saving)
- [ ] New Condition Report (`/condition/mineral-current/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Create First Condition Report (`/condition/mineral-current/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S16. New Condition Report

Route: `GET condition/{slug}/create` (`ConditionController@create`)
Checked at: `/condition/mineral-current/create`

Views: `packages/ahg-information-object-manage/resources/views/condition/create.blade.php`

Forms:

- form 0: `POST /condition/mineral-current/store` -> `ConditionController@store` (create)

### Fields

**General Information**

- [ ] Assessment Date (`assessment_date`, date, required) : C saved on create | R shown on record page
- [ ] Context (`context`, select, options: `$contextOptions` = $this->service->getContextOptions(); 13 on screen) : C saved on create | R shown on record page
- [ ] Next Check Date (`next_check_date`, date) : C saved on create | R shown on record page

**Condition Assessment**

- [ ] Overall Rating (`overall_rating`, select, required, options: `$ratingOptions` = $this->service->getRatingOptions(); 6 on screen) : C saved on create | R shown on record page
- [ ] Treatment Priority (`priority`, select, options: `$priorityOptions` = $this->service->getPriorityOptions(); 6 on screen) : C saved on create | R shown on record page

**Damage**

- [ ] (no label) (`damage_type[]`, select, options: `$damageTypes` = $this->service->getDamageTypeOptions(); 22 on screen) : C saved on create | R shown on record page
- [ ] Location (placeholder only, no label) (`damage_location[]`, text) : C saved on create | R shown on record page
- [ ] (no label) (`damage_severity[]`, select, options: `$severityOptions` = $this->service->getSeverityOptions(); 5 on screen) : C saved on create | R shown on record page
- [ ] Description (placeholder only, no label) (`damage_description[]`, text) : C saved on create | R shown on record page

**Notes**

- [ ] Summary / Description (`summary`, textarea) : C saved on create | R shown on record page
- [ ] Treatment Recommendations (`recommendations`, textarea) : C saved on create | R shown on record page
- [ ] Environmental Notes (`environmental_notes`, textarea) : C saved on create | R shown on record page
- [ ] Handling Notes (`handling_notes`, textarea) : C saved on create | R shown on record page
- [ ] Display Notes (`display_notes`, textarea) : C saved on create | R shown on record page
- [ ] Storage Notes (`storage_notes`, textarea) : C saved on create | R shown on record page

### Buttons and links

- [ ] [icon fas fa-times] (`script refs .remove-damage`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add Damage (`#add-damage listener:click; script refs #add-damage`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save Condition Report (`POST /condition/{slug}/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/condition/mineral-current`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## Flags

- [ ] S4 `admin/condition/risk`: hardcoded option list for `level` (hardcoded list (all, poor, critical))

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

- [ ] `GET` accession/caais-export - export or download : returns the right data for the calling screen
- [ ] `GET` accession/donor/search - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` accession/export-csv - export or download : returns the right data for the calling screen
- [ ] `GET` accession/related-donor/{slug} - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` accession/{id}/caais-export - export or download : returns the right data for the calling screen

## S1. Add new accession record

Route: `GET accession/add` (`AccessionController@create`)
Checked at: `/accession/add`

Views: `packages/ahg-accession-manage/resources/views/edit.blade.php`, `packages/ahg-accession-manage/resources/views/partials/_caais-edit.blade.php`, `packages/ahg-custom-fields/resources/views/partials/_edit-fields.blade.php`

Forms:

- form 0 #editForm: `POST /accession/add` -> `AccessionController@store` (create)

### Fields

**Basic info**

- [ ] Accession number (`identifier`, text, read-only) : R shows the stored value (read-only on this form)
- [ ] Type (`alternativeIdentifiers[0][identifierType]`, select, options: `$formChoices` = $this->service->getFormChoices(); 3 on screen) [collapsed section] : C saved on create | R shown on record page
- [ ] Identifier (`alternativeIdentifiers[0][identifier]`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Notes (`alternativeIdentifiers[0][note]`, textarea) [collapsed section] : C saved on create | R shown on record page
- [ ] Acquisition date (`date`, date) : C saved on create | R shown on record page
- [ ] Immediate source of acquisition (`source_of_acquisition`, textarea) : C saved on create | R shown on record page
- [ ] Location information (`location_information`, textarea) : C saved on create | R shown on record page

**Donor/Transferring body area**

- [ ] Name (`donor_name`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Name (`donor_id`, hidden, value="") : carried through on save with the right value
- [ ] Name (`donor_slug`, hidden, value="") : carried through on save with the right value

**Tab: Main**

- [ ] Contact person (`donor_contact_person`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Telephone (`donor_telephone`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Fax (`donor_fax`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Email (`donor_email`, email) [collapsed section] : C saved on create | R shown on record page
- [ ] URL (`donor_url`, url) [collapsed section] : C saved on create | R shown on record page

**Tab: Physical location**

- [ ] Street address (`donor_street_address`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Region/province (`donor_region`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Country (`donor_country`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Postal code (`donor_postal_code`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] City (`donor_city`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Latitude (`donor_latitude`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Longitude (`donor_longitude`, text) [collapsed section] : C saved on create | R shown on record page

**Tab: Other details**

- [ ] Contact type (`donor_contact_type`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Note (`donor_note`, textarea) [collapsed section] : C saved on create | R shown on record page

**Administrative area**

- [ ] Acquisition type (`acquisition_type_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 6 on screen) [collapsed section] : C saved on create | R shown on record page
- [ ] Resource type (`resource_type_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 3 on screen) [collapsed section] : C saved on create | R shown on record page
- [ ] Title (`title`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Creators (`creators`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Type (`editEvents[0][type]`, select, options: `$formChoices` = $this->service->getFormChoices(); 13 on screen) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page
- [ ] Date (`editEvents[0][date]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page
- [ ] Start (`editEvents[0][startDate]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page
- [ ] End (`editEvents[0][endDate]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page
- [ ] Type (`events[0][eventType]`, select, options: not traced: built in a shared partial, component or script; 13 on screen) [collapsed section] : C saved on create | R shown on record page
- [ ] Date (`events[0][date]`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Agent (`events[0][agent]`, text) [collapsed section] : C saved on create | R shown on record page
- [ ] Notes (`events[0][note]`, textarea) [collapsed section] : C saved on create | R shown on record page
- [ ] Archival/Custodial history (`archival_history`, textarea) [collapsed section] : C saved on create | R shown on record page
- [ ] Scope and content (`scope_and_content`, textarea) [collapsed section] : C saved on create | R shown on record page
- [ ] Appraisal, destruction and scheduling (`appraisal`, textarea) [collapsed section] : C saved on create | R shown on record page
- [ ] Physical condition (`physical_characteristics`, textarea) [collapsed section] : C saved on create | R shown on record page
- [ ] Received extent units (`received_extent_units`, textarea) [collapsed section] : C saved on create | R shown on record page
- [ ] Processing status (`processing_status_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 4 on screen) [collapsed section] : C saved on create | R shown on record page
- [ ] Processing priority (`processing_priority_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 4 on screen) [collapsed section] : C saved on create | R shown on record page
- [ ] Processing notes (`processing_notes`, textarea) [collapsed section] : C saved on create | R shown on record page

**Repository**

- [ ] Repository (`caais[repository_id]`, select, options: `$caaisRepositories` = $this->caais->installed() ? $this->caais->repositoryOptions() : []; 2 on screen) [collapsed section] : C saved on create | R shown on record page

**Archival description area**

- [ ] Archival description (`information_objects[]`, multi-select, options: `$linkedInformationObjects`; 0 on screen) (CHECK: empty option list) [collapsed section] (CHECK: not saved? `information_objects` not found in `AccessionController@store` or its services) : C saved on create | R shown on record page
- [ ] Archival description (`(no name)`, select-multiple) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : C saved on create | R shown on record page
- [ ] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `AccessionController@store`) : carried through on save with the right value

**Additional fields**

- [ ] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page
- [ ] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page
- [ ] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page
- [ ] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page
- [ ] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page
- [ ] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 5 on screen) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page
- [ ] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 4 on screen) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page
- [ ] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `AccessionController@store`) : C saved on create | R shown on record page

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `caais[_profile]` (input, `_caais-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `caais[rules_or_conventions]` (input, `_caais-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Basic info (`data-bs-toggle=collapse data-bs-target=#basic-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Additional fields (`data-bs-toggle=collapse data-bs-target=#custom-fields-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] [icon fas fa-question-circle] x17 (`data-bs-toggle=popover`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add alternative identifier(s) (`data-bs-toggle=collapse data-bs-target=#alternative-identifiers-table`) : does what it says; result checked (section expands and collapses)
- [ ] Delete row (`script refs .remove-altid-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add new (`#add-altid-row listener:click; script refs #add-altid-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add new (`#add-isaddate-row listener:click; script refs #add-isaddate-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add new (`#add-event-row listener:click; script refs #add-event-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Donor/Transferring body area (`data-bs-toggle=collapse data-bs-target=#donor-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Administrative area (`data-bs-toggle=collapse data-bs-target=#admin-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Repository (`data-bs-toggle=collapse data-bs-target=#caais-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Archival description area (`data-bs-toggle=collapse data-bs-target=#io-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Add new (`data-bs-toggle=modal data-bs-target=#donor-modal listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content)
- [ ] Main (`data-bs-toggle=pill data-bs-target=#pills-main #pills-main-tab listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Physical location (`data-bs-toggle=pill data-bs-target=#pills-phys #pills-phys-tab`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Other details (`data-bs-toggle=pill data-bs-target=#pills-other #pills-other-tab`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Submit (`listener:click; script refs .modal-submit`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Delete row (`script refs .remove-isaddate-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Delete row (`script refs .remove-event-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Cancel (`/accession/browse`) : does what it says; result checked (returns without saving)
- [ ] Create (`POST /accession/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S2. Appraisal Templates

Route: `GET accession/appraisal-templates` (`AccessionController@appraisalTemplates`)
Checked at: `/accession/appraisal-templates`

Views: `packages/ahg-accession-manage/resources/views/appraisal-templates.blade.php`

### Buttons and links

- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S3. Browse accessions

Route: `GET accession/browse` (`AccessionController@browse`)
Checked at: `/accession/browse`

Views: `packages/ahg-accession-manage/resources/views/browse.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/sort-pickers.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- form 0 #inline-search: `GET /accession/browse` -> `AccessionController@browse` (filter)

### Fields

**(no section heading)**

- [ ] Search accessions (`subquery`, search) : applies | clears | combined

### Buttons and links

- [ ] Search (`GET /accession/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Sort by: Date modified (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works)
- [ ] Title (`/accession/browse?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Accession number (`/accession/browse?sort=identifier`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Acquisition date (`/accession/browse?sort=date`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Date modified (`/accession/browse?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Add new (`/accession/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Export CSV (`/accession/export-csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Row links x10 (`accession/{slug}`, e.g. `/accession/annelie-vermaak-papers`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S4. Accession dashboard

Route: `GET accession/dashboard` (`AccessionController@dashboard`)
Checked at: `/accession/dashboard`

Views: `packages/ahg-accession-manage/resources/views/dashboard.blade.php`

### Buttons and links

- [ ] Browse accessions (`/accession/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Add new (`/accession/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] View intake queue (`/accession/intake-queue`) : does what it says; result checked (opens the right page/record)

## S5. Intake Configuration

Route: `GET accession/intake-config` (`AccessionController@intakeConfig`)
Checked at: `/accession/intake-config`

Views: `packages/ahg-accession-manage/resources/views/intake-config.blade.php`

Forms:

- form 0: `POST /accession/intake-config` -> `AccessionController@intakeConfigStore` (action)

### Fields

**(no section heading)**

- [ ] Default Processing Status (`default_status_id`, select, options: `$statuses??[]`; 0 on screen) (CHECK: empty option list) : C saved by this form | R shown after save
- [ ] Default Priority (`default_priority_id`, select, options: `$priorities??[]`; 0 on screen) (CHECK: empty option list) : C saved by this form | R shown after save

### Buttons and links

- [ ] Save (`POST /accession/intake-config`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S6. Accession intake queue

Route: `GET accession/intake-queue` (`AccessionController@intakeQueue`)
Checked at: `/accession/intake-queue`

Views: `packages/ahg-accession-manage/resources/views/intake-queue.blade.php`

### Buttons and links

- [ ] Back to browse (`/accession/browse`) : does what it says; result checked (returns without saving)
- [ ] Add new (`/accession/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Row links x12 (`accession/{slug}`, e.g. `/accession/annelie-vermaak-papers`) : each opens the right record; result checked (opens the right page/record)

## S7. Accession Numbering

Route: `GET accession/numbering` (`AccessionController@numbering`)
Checked at: `/accession/numbering`

Views: `packages/ahg-accession-manage/resources/views/numbering.blade.php`

Forms:

- form 0: `POST /accession/numbering` -> `AccessionController@numberingStore` (action)

### Fields

**(no section heading)**

- [ ] Format (`format`, select, options: hardcoded list (yyyy-nnn, nnn, prefix-nnn); 3 on screen) : C saved by this form | R shown after save
- [ ] Prefix (`prefix`, text) : C saved by this form | R shown after save
- [ ] Next Number (`next_number`, number) : C saved by this form | R shown after save

### Buttons and links

- [ ] Save (`POST /accession/numbering`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S8. Intake Queue

Route: `GET accession/queue` (`AccessionController@queue`)
Checked at: `/accession/queue`

Views: `packages/ahg-accession-manage/resources/views/queue.blade.php`

### Buttons and links

- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S9. Accession valuation report

Route: `GET accession/valuation-report` (`AccessionController@valuationReport`)
Checked at: `/accession/valuation-report`

Views: `packages/ahg-accession-manage/resources/views/valuation-report.blade.php`

### Buttons and links

- [ ] Back to browse (`/accession/browse`) : does what it says; result checked (returns without saving)
- [ ] Row links x12 (`accession/{slug}`, e.g. `/accession/annelie-vermaak-papers`) : each opens the right record; result checked (opens the right page/record)

## S10. accession/{id}/appraisal

Route: `GET accession/{id}/appraisal` (`AccessionController@appraisal`)
Checked at: `/accession/1275611/appraisal`

Views: `packages/ahg-accession-manage/resources/views/appraisal.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /accession/1275611/appraisal` -> `AccessionController@appraisalStore` (action)

### Fields

**New Appraisal**

- [ ] Type (`appraisal_type`, select, options: Dropdown Manager (`accession_appraisal_type`); 5 on screen) : C saved by this form | R shown after save
- [ ] Significance (`significance`, select, options: Dropdown Manager (`accession_significance`); 4 on screen) (CHECK: not saved? `significance` not found in `AccessionController@appraisalStore` or its services) : C saved by this form | R shown after save
- [ ] Recommendation (`recommendation`, select, options: Dropdown Manager (`accession_appraisal_recommendation`); 5 on screen) : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Save (`POST /accession/{id}/appraisal`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S11. Attachments ACC-2026-0001

Route: `GET accession/{id}/attachments` (`AccessionController@attachments`)
Checked at: `/accession/1275611/attachments`

Views: `packages/ahg-accession-manage/resources/views/attachments.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0: `POST /accession/1275611/attachments` -> `AccessionController@attachmentsStore` (action)

### Fields

**Upload attachment**

- [ ] File (`file`, file, required) (CHECK: not saved? `file` not found in `AccessionController@attachmentsStore` or its services) : C uploaded and shown on the record
- [ ] Category (`category`, select, options: Dropdown Manager (`accession_attachment_category`); 6 on screen) : C saved by this form | R shown after save
- [ ] Description (`description`, text) : C saved by this form | R shown after save

### Buttons and links

- [ ] Upload (`POST /accession/{id}/attachments`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S12. Intake Checklist ACC-2026-0001

Route: `GET accession/{id}/checklist` (`AccessionController@checklist`)
Checked at: `/accession/1275611/checklist`

Views: `packages/ahg-accession-manage/resources/views/checklist.blade.php`

Forms:

- form 0: `POST /accession/1275611/checklist` -> `AccessionController@checklistStore` (action)

### Buttons and links

- [ ] Save (`POST /accession/{id}/checklist`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S13. accession/{id}/containers

Route: `GET accession/{id}/containers` (`AccessionController@containers`)
Checked at: `/accession/1275611/containers`

Views: `packages/ahg-accession-manage/resources/views/containers.blade.php`

### Buttons and links

- [ ] Containers (`/accession/1275611/containers`) : does what it says; result checked (opens the right page/record)
- [ ] Rights (`/accession/1275611/rights`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S14. Record deaccession

Route: `GET accession/{id}/deaccession` (`AccessionController@deaccessionCreate`)
Checked at: `/accession/1275611/deaccession`

Views: `packages/ahg-accession-manage/resources/views/deaccession-add.blade.php`

Forms:

- form 0: `POST /accession/1275611/deaccession` -> `AccessionController@deaccessionStore` (action)

### Fields

**Deaccession**

- [ ] Identifier (`identifier`, text, read-only) : R shows the stored value (read-only on this form)
- [ ] Date (`date`, date) : C saved by this form | R shown after save
- [ ] Scope (`scope_id`, select, options: `$scopes`; 3 on screen) : C saved by this form | R shown after save
- [ ] Reason (`reason`, textarea) : C saved by this form | R shown after save
- [ ] Extent (`extent`, textarea) : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Record deaccession (`POST /accession/{id}/deaccession`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S15. ACC-2026-0001 Queue Detail

Route: `GET accession/{id}/queue-detail` (`AccessionController@queueDetail`)
Checked at: `/accession/1275611/queue-detail`

Views: `packages/ahg-accession-manage/resources/views/queue-detail.blade.php`

### Buttons and links

- [ ] Checklist (`/accession/1275611/checklist`) : does what it says; result checked (opens the right page/record)
- [ ] Attachments (`/accession/1275611/attachments`) : does what it says; result checked (opens the right page/record)
- [ ] Timeline (`/accession/1275611/timeline`) : does what it says; result checked (opens the right page/record)
- [ ] View Record (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S16. accession/{id}/rights

Route: `GET accession/{id}/rights` (`AccessionController@rights`)
Checked at: `/accession/1275611/rights`

Views: `packages/ahg-accession-manage/resources/views/rights.blade.php`

Forms:

- form 0: `POST /accession/1275611/rights` -> `AccessionController@rightsStore` (action)

### Fields

**Add rights record**

- [ ] Basis (`rights_basis`, select, required, options: hardcoded class constant (`self::RIGHTS_BASES`); 6 on screen) : C saved by this form | R shown after save
- [ ] Restriction (`restriction_type`, select, required, options: hardcoded class constant (`self::RIGHTS_RESTRICTIONS`); 4 on screen) : C saved by this form | R shown after save
- [ ] Rights holder (`rights_holder`, text) : C saved by this form | R shown after save
- [ ] Start date (`start_date`, date) : C saved by this form | R shown after save
- [ ] End date (`end_date`, date) : C saved by this form | R shown after save
- [ ] Apply to descriptions created from this accession (`inherit_to_children`, checkbox) : C saved by this form | R shown after save
- [ ] Conditions (`conditions`, textarea) : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] Add rights record (`POST /accession/{id}/rights`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Containers (`/accession/1275611/containers`) : does what it says; result checked (opens the right page/record)
- [ ] Rights (`/accession/1275611/rights`) : does what it says; result checked (opens the right page/record)
- [ ] Back to accession (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S17. Timeline ACC-2026-0001

Route: `GET accession/{id}/timeline` (`AccessionController@timeline`)
Checked at: `/accession/1275611/timeline`

Views: `packages/ahg-accession-manage/resources/views/timeline.blade.php`

### Buttons and links

- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S18. accession/{id}/valuation

Route: `GET accession/{id}/valuation` (`AccessionController@valuation`)
Checked at: `/accession/1275611/valuation`

Views: `packages/ahg-accession-manage/resources/views/valuation.blade.php`

### Buttons and links

- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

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

- [ ] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`entity_type`, hidden, value=accession, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`object_id`, hidden, value=1275611, x2, one per row/form) : carried through on save with the right value

### Buttons and links

- [ ] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Finalise (`POST /accession/{slug}/finalise`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Create archival description (`POST /accession/{slug}/create-io`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] https://records.example.test/transfer/100 (`/transfer/100`) : does what it says; result checked (opens the right page/record)
- [ ] (no text: btn-close btn-close-white) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Extract Entities (`#nerExtractBtn listener:click; script refs #nerExtractBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Review (`/ai/ner/review?object_id=1275611`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Add accrual (`/accession/add?accession=mabaso-family-correspondence-1948-1994`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] More (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Create archival description (`/informationobject/add?accession=1275611`) [in collapsed/hidden section] : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Print (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add to clipboard (`listener:mouseover/mouseout/focusin/focusout; script refs data-clipboard-type=accession [data-tooltip] data-tooltip=true`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edit (`/accession/mabaso-family-correspondence-1948-1994/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Thandeka Mabaso Family Trust (`/donor/thandeka-mabaso-family-trust`) : does what it says; result checked (opens the right page/record)
- [ ] Rietfontein Shelter - 2026 Excavation (`/rietfontein-shelter-2026-excavation`) : does what it says; result checked (opens the right page/record)
- [ ] Delete (`/accession/mabaso-family-correspondence-1948-1994/delete`) : does what it says; result checked (confirmation screen opens for this record)
- [ ] Deaccession (`/accession/1275611/deaccession`) : does what it says; result checked (opens the right page/record)
- [ ] Create new rights (`/accession/1275611/rights`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Link physical storage (`/physicalobject/link-to/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (opens the right page/record)
- [ ] QA seed box 001 - Mabaso correspondence (`/physicalobject/qa-seed-box-001-mabaso-correspondence`) : does what it says; result checked (opens the right page/record)

## S20. accession/{slug}/delete

Route: `GET accession/{slug}/delete` (`AccessionController@confirmDelete`)
Checked at: `/accession/mabaso-family-correspondence-1948-1994/delete`

Views: `packages/ahg-accession-manage/resources/views/delete.blade.php`

Forms:

- form 0: `DELETE /accession/mabaso-family-correspondence-1948-1994/delete` -> `AccessionController@destroy` (delete)

### Buttons and links

- [ ] Delete (`DELETE /accession/{slug}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Cancel (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (returns without saving)

## S21. Edit accession record

Route: `GET accession/{slug}/edit` (`AccessionController@edit`)
Checked at: `/accession/mabaso-family-correspondence-1948-1994/edit`

Views: `packages/ahg-accession-manage/resources/views/edit.blade.php`, `packages/ahg-accession-manage/resources/views/partials/_caais-edit.blade.php`, `packages/ahg-custom-fields/resources/views/partials/_edit-fields.blade.php`

Forms:

- form 0 #editForm: `POST /accession/mabaso-family-correspondence-1948-1994/edit` -> `AccessionController@update` (edit)

### Fields

**Basic info**

- [ ] Accession number (`identifier`, text, read-only) : R shows the stored value (read-only on this form)
- [ ] Type (`alternativeIdentifiers[0][identifierType]`, select, options: `$formChoices` = $this->service->getFormChoices(); 3 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Identifier (`alternativeIdentifiers[0][identifier]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`alternativeIdentifiers[0][note]`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Acquisition date (`date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Immediate source of acquisition (`source_of_acquisition`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Location information (`location_information`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Donor/Transferring body area**

- [ ] (no label) (`donors[0][id]`, hidden, value=1275603) : carried through on save with the right value
- [ ] (no label) (`donors[0][slug]`, hidden, value=thandeka-mabaso-family-trust) : carried through on save with the right value
- [ ] (no label) (`donors[0][name]`, hidden, value=Thandeka Mabaso Family Trust) : carried through on save with the right value
- [ ] (no label) (`donors[0][contact_person]`, hidden, value=Rose Mabaso) : carried through on save with the right value
- [ ] (no label) (`donors[0][telephone]`, hidden, value=+27 11 555 0142) : carried through on save with the right value
- [ ] (no label) (`donors[0][fax]`, hidden, value="") : carried through on save with the right value
- [ ] (no label) (`donors[0][email]`, hidden, value=rose.mabaso@example.test) : carried through on save with the right value
- [ ] (no label) (`donors[0][url]`, hidden, value="") : carried through on save with the right value
- [ ] (no label) (`donors[0][street_address]`, hidden, value=14 Kiepersol Lane) : carried through on save with the right value
- [ ] (no label) (`donors[0][region]`, hidden, value=Gauteng) : carried through on save with the right value
- [ ] (no label) (`donors[0][country]`, hidden, value=ZA) : carried through on save with the right value
- [ ] (no label) (`donors[0][postal_code]`, hidden, value=2190) : carried through on save with the right value
- [ ] (no label) (`donors[0][city]`, hidden, value=Kleinrivier) : carried through on save with the right value
- [ ] (no label) (`donors[0][latitude]`, hidden, value="") : carried through on save with the right value
- [ ] (no label) (`donors[0][longitude]`, hidden, value="") : carried through on save with the right value
- [ ] (no label) (`donors[0][contact_type]`, hidden, value=Donor) : carried through on save with the right value
- [ ] (no label) (`donors[0][note]`, hidden, value=QA seed) : carried through on save with the right value
- [ ] Name (`donor_name`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Name (`donor_id`, hidden, value=1275603) : carried through on save with the right value
- [ ] Name (`donor_slug`, hidden, value=thandeka-mabaso-family-trust) : carried through on save with the right value

**Tab: Main**

- [ ] Contact person (`donor_contact_person`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Telephone (`donor_telephone`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Fax (`donor_fax`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Email (`donor_email`, email) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] URL (`donor_url`, url) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Tab: Physical location**

- [ ] Street address (`donor_street_address`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Region/province (`donor_region`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Country (`donor_country`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Postal code (`donor_postal_code`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] City (`donor_city`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Latitude (`donor_latitude`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Longitude (`donor_longitude`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Tab: Other details**

- [ ] Contact type (`donor_contact_type`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Note (`donor_note`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Administrative area**

- [ ] Acquisition type (`acquisition_type_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 6 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Resource type (`resource_type_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 3 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Title (`title`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Creators (`creators`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Type (`editEvents[0][type]`, select, options: `$formChoices` = $this->service->getFormChoices(); 13 on screen) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Date (`editEvents[0][date]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Start (`editEvents[0][startDate]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] End (`editEvents[0][endDate]`, text) [collapsed section] (CHECK: not saved? `editEvents` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] (no label) (`events[0][id]`, hidden, value=1275612) : carried through on save with the right value
- [ ] Type (`events[0][eventType]`, select, options: not traced: built in a shared partial, component or script; 13 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Date (`events[0][date]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Agent (`events[0][agent]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`events[0][note]`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] (no label) (`events[1][id]`, hidden, value=1275613) : carried through on save with the right value
- [ ] Type (`events[1][eventType]`, select, options: not traced: built in a shared partial, component or script; 13 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Date (`events[1][date]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Agent (`events[1][agent]`, text) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`events[1][note]`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Archival/Custodial history (`archival_history`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Scope and content (`scope_and_content`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Appraisal, destruction and scheduling (`appraisal`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Physical condition (`physical_characteristics`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Received extent units (`received_extent_units`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Processing status (`processing_status_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 4 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Processing priority (`processing_priority_id`, select, options: `$formChoices` = $this->service->getFormChoices(); 4 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Processing notes (`processing_notes`, textarea) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Repository**

- [ ] Repository (`caais[repository_id]`, select, options: `$caaisRepositories` = $this->caais->installed() ? $this->caais->repositoryOptions() : []; 2 on screen) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Archival description area**

- [ ] Archival description (`information_objects[]`, multi-select, options: `$linkedInformationObjects`; 0 on screen) (CHECK: empty option list) [collapsed section] (CHECK: not saved? `information_objects` not found in `AccessionController@update` or its services) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Archival description (`(no name)`, select-multiple) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `AccessionController@update`) : carried through on save with the right value

**Additional fields**

- [ ] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 5 on screen) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 4 on screen) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `AccessionController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `caais[_profile]` (input, `_caais-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `caais[rules_or_conventions]` (input, `_caais-edit.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Basic info (`data-bs-toggle=collapse data-bs-target=#basic-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Additional fields (`data-bs-toggle=collapse data-bs-target=#custom-fields-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] [icon fas fa-question-circle] x17 (`data-bs-toggle=popover`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add alternative identifier(s) (`data-bs-toggle=collapse data-bs-target=#alternative-identifiers-table`) : does what it says; result checked (section expands and collapses)
- [ ] Delete row (`script refs .remove-altid-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add new (`#add-altid-row listener:click; script refs #add-altid-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add new (`#add-isaddate-row listener:click; script refs #add-isaddate-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add new (`#add-event-row listener:click; script refs #add-event-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Donor/Transferring body area (`data-bs-toggle=collapse data-bs-target=#donor-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Administrative area (`data-bs-toggle=collapse data-bs-target=#admin-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Repository (`data-bs-toggle=collapse data-bs-target=#caais-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Archival description area (`data-bs-toggle=collapse data-bs-target=#io-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Edit row (`data-bs-toggle=modal data-bs-target=#donor-modal`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content)
- [ ] Delete row (`script refs .delete-donor-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add new (`data-bs-toggle=modal data-bs-target=#donor-modal listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content)
- [ ] Main (`data-bs-toggle=pill data-bs-target=#pills-main #pills-main-tab listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Physical location (`data-bs-toggle=pill data-bs-target=#pills-phys #pills-phys-tab`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Other details (`data-bs-toggle=pill data-bs-target=#pills-other #pills-other-tab`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Submit (`listener:click; script refs .modal-submit`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Delete row (`script refs .remove-isaddate-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Delete row x2 (`script refs .remove-event-row`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save (`POST /accession/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/accession/mabaso-family-correspondence-1948-1994`) : does what it says; result checked (returns without saving)

## S22. Browse accessions

Route: `GET deaccession/add` (`AccessionController@legacyDeaccessionAdd`)
Checked at: `/deaccession/add`

Forms:

- form 0 #inline-search: `GET /accession/browse` -> `AccessionController@browse` (filter)

### Fields

**(no section heading)**

- [ ] Search accessions (`subquery`, search) : applies | clears | combined

### Buttons and links

- [ ] Search (`GET /accession/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Sort by: Date modified (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works)
- [ ] Title (`/accession/browse?sort=alphabetic`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Accession number (`/accession/browse?sort=identifier`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Acquisition date (`/accession/browse?sort=date`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Date modified (`/accession/browse?sort=lastUpdated`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Add new (`/accession/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Export CSV (`/accession/export-csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)

## S23. Browse accessions

Route: `GET right/add` (`AccessionController@legacyRightAdd`)
Checked at: `/right/add`

Same screen as S22 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/right/add` opens the same screen as S22 : does what it says; result checked (same heading, data and controls)

## Flags

- [ ] S1 `accession/add`: field `editEvents[0][type]` (Type) is not read by `AccessionController@store` or its services (not saved / ignored?)
- [ ] S1 `accession/add`: field `editEvents[0][date]` (Date) is not read by `AccessionController@store` or its services (not saved / ignored?)
- [ ] S1 `accession/add`: field `editEvents[0][startDate]` (Start) is not read by `AccessionController@store` or its services (not saved / ignored?)
- [ ] S1 `accession/add`: field `editEvents[0][endDate]` (End) is not read by `AccessionController@store` or its services (not saved / ignored?)
- [ ] S1 `accession/add`: empty option list for `information_objects[]` (Archival description)
- [ ] S1 `accession/add`: field `information_objects[]` (Archival description) is not read by `AccessionController@store` or its services (not saved / ignored?)
- [ ] S5 `accession/intake-config`: empty option list for `default_status_id` (Default Processing Status)
- [ ] S5 `accession/intake-config`: empty option list for `default_priority_id` (Default Priority)
- [ ] S7 `accession/numbering`: hardcoded option list for `format` (hardcoded list (yyyy-nnn, nnn, prefix-nnn))
- [ ] S10 `accession/{id}/appraisal`: field `significance` (Significance) is not read by `AccessionController@appraisalStore` or its services (not saved / ignored?)
- [ ] S11 `accession/{id}/attachments`: field `file` (File) is not read by `AccessionController@attachmentsStore` or its services (not saved / ignored?)
- [ ] S16 `accession/{id}/rights`: hardcoded option list for `rights_basis` (hardcoded class constant (`self::RIGHTS_BASES`))
- [ ] S16 `accession/{id}/rights`: hardcoded option list for `restriction_type` (hardcoded class constant (`self::RIGHTS_RESTRICTIONS`))
- [ ] S21 `accession/{slug}/edit`: field `editEvents[0][type]` (Type) is not read by `AccessionController@update` or its services (not saved / ignored?)
- [ ] S21 `accession/{slug}/edit`: field `editEvents[0][date]` (Date) is not read by `AccessionController@update` or its services (not saved / ignored?)
- [ ] S21 `accession/{slug}/edit`: field `editEvents[0][startDate]` (Start) is not read by `AccessionController@update` or its services (not saved / ignored?)
- [ ] S21 `accession/{slug}/edit`: field `editEvents[0][endDate]` (End) is not read by `AccessionController@update` or its services (not saved / ignored?)
- [ ] S21 `accession/{slug}/edit`: empty option list for `information_objects[]` (Archival description)
- [ ] S21 `accession/{slug}/edit`: field `information_objects[]` (Archival description) is not read by `AccessionController@update` or its services (not saved / ignored?)
- [ ] Accession add: the ISAD events table (`editEvents[n][type/date/startDate/endDate]`) and the linked archival descriptions (`information_objects[]`) are not read by `AccessionController@store` or its services.
- [ ] Several accession sub-screens are stubs that ignore stored data: `AccessionController@containers`, `@timeline`, `@valuation`, `@checklist` and `@attachments` pass an empty `collect()`, so QA seed accession 1275611 shows "No containers" and no timeline although it has two linked containers and two accession events (both shown on the record page). `@intakeConfig` passes empty `$statuses` and `$priorities`, so Default Processing Status and Default Priority have nothing to choose although taxonomies 64 and 65 hold terms; `@appraisalStore`, `@checklistStore`, `@attachmentsStore`, `@intakeConfigStore` and `@numberingStore` save nothing.

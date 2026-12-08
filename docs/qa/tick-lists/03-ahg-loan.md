# 03 - ahg-loan: CRUD tick list

Scope: Loan module (incoming and outgoing loans, documents, touring schedule).

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: NWU demo loans 8 (outgoing) and 9 (incoming). No loan documents exist, so the document download is listed but not opened.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `loan` | `/loan` | 200 | Loan Management |
| S2 | `loan/create` | `/loan/create` | 200 | Create Loan |
| S3 | `loan/dashboard` | `/loan/dashboard` | 200 | Loan Dashboard |
| S4 | `loan/tour/object/{objectId}` | `/loan/tour/object/912541` | 200 | Touring schedule |
| S5 | `loan/{id}` | `/loan/8` | 200 | MUS-LO-2026-0006 On Loan Outgoing |
| S6 | `loan/{id}/edit` | `/loan/8/edit` | 200 | Edit Loan |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [ ] `GET` loan/search-objects - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` loan/{id}/document/{documentId} - export or download : returns the right data for the calling screen

## S1. Loan Management

Route: `GET loan` (`LoanController@index`)
Checked at: `/loan`

Views: `packages/ahg-loan/resources/views/loan/index.blade.php`

Forms:

- form 0: `GET /loan` -> `LoanController@index` (filter)

### Fields

**All Types Loans Out Loans In All Statuses Pending Approved Active Returned Overd**

- [ ] Search loans... (placeholder only, no label) (`search`, text) : applies | clears | combined
- [ ] (no label) (`type`, select, options: hardcoded list (out, in); 3 on screen) : applies | clears | combined
- [ ] (no label) (`status`, select, options: hardcoded list (pending, approved, on_loan, returned); 5 on screen) : applies | clears | combined
- [ ] Overdue (`overdue`, checkbox) : applies | clears | combined

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `sector` (input, `index.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `object_id` (input, `index.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Filter (`GET /loan`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Clear (`/loan`) : does what it says; result checked (opens the right page/record)
- [ ] New Loan Out x2 (`/loan/create?type=out`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] New Loan In x2 (`/loan/create?type=in`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] View Exhibitions (`/exhibition`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x7 (`loan/{id}`, e.g. `/loan/1`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x7 (`loan/{id}/edit`, e.g. `/loan/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S2. Create Loan

Route: `GET loan/create` (`LoanController@create`)
Checked at: `/loan/create`

Views: `packages/ahg-loan/resources/views/loan/create.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0 #loanForm: `POST /loan/create` -> `LoanController@store` (create)

### Fields

**(no section heading)**

- [ ] (no label) (`object_id`, hidden, value="") : carried through on save with the right value

**General Information**

- [ ] Loan Type (`loan_type`, select, required, options: hardcoded list (out, in); 2 on screen) : C saved on create | R shown on record page
- [ ] Sector (`sector`, select, required, options: Dropdown Manager (`sector`); 5 on screen) : C saved on create | R shown on record page
- [ ] Purpose (`purpose`, select, options: Dropdown Manager (`purpose`); 13 on screen) : C saved on create | R shown on record page
- [ ] Title (`title`, text) : C saved on create | R shown on record page
- [ ] Description (`description`, textarea) : C saved on create | R shown on record page
- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page

**Partner Information**

- [ ] Partner Institution (`partner_institution`, text, required) : C saved on create | R shown on record page
- [ ] Contact Name (`partner_contact_name`, text) : C saved on create | R shown on record page
- [ ] Contact Email (`partner_contact_email`, email) : C saved on create | R shown on record page
- [ ] Contact Phone (`partner_contact_phone`, text) : C saved on create | R shown on record page
- [ ] Address (`partner_address`, textarea) : C saved on create | R shown on record page

**Dates**

- [ ] Request Date (`request_date`, date) : C saved on create | R shown on record page
- [ ] Start Date (`start_date`, date) : C saved on create | R shown on record page
- [ ] End Date (`end_date`, date) : C saved on create | R shown on record page

**Insurance & Fees**

- [ ] Insurance Type (`insurance_type`, select, options: Dropdown Manager (`insurance_type`); 5 on screen) : C saved on create | R shown on record page
- [ ] Insurance Value (`insurance_currency`, select, options: Dropdown Manager (`currency`); 4 on screen) : C saved on create | R shown on record page
- [ ] Insurance Value (`insurance_value`, number) : C saved on create | R shown on record page
- [ ] Insurance Provider (`insurance_provider`, text) : C saved on create | R shown on record page
- [ ] Policy Number (`insurance_policy_number`, text) : C saved on create | R shown on record page
- [ ] Loan Fee (`loan_fee_currency`, select, options: Dropdown Manager (`currency`); 4 on screen) : C saved on create | R shown on record page
- [ ] Loan Fee (`loan_fee`, number) : C saved on create | R shown on record page
- [ ] Repository ID (`repository_id`, number) : C saved on create | R shown on record page

### Buttons and links

- [ ] General Information (`data-bs-toggle=collapse data-bs-target=#general-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Partner Information (`data-bs-toggle=collapse data-bs-target=#partner-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Dates (`data-bs-toggle=collapse data-bs-target=#dates-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Insurance & Fees (`data-bs-toggle=collapse data-bs-target=#insurance-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Cancel (`/loan`) : does what it says; result checked (returns without saving)
- [ ] Create Loan (`POST /loan/create`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S3. Loan Dashboard

Route: `GET loan/dashboard` (`LoanController@dashboard`)
Checked at: `/loan/dashboard`

Views: `packages/ahg-loan/resources/views/loan-dashboard.blade.php`

### Buttons and links

- [ ] 1 Active (out or on loan) (`/loan`) : does what it says; result checked (opens the right page/record)
- [ ] 0 Overdue (`/loan?overdue=1`) : does what it says; result checked (opens the right page/record)
- [ ] 3 Returned or closed (`/loan?status=returned`) : does what it says; result checked (opens the right page/record)
- [ ] All loans (`/loan`) : does what it says; result checked (opens the right page/record)

## S4. Touring schedule

Route: `GET loan/tour/object/{objectId}` (`TourController@objectSchedule`)
Checked at: `/loan/tour/object/912541`

Views: `packages/ahg-loan/resources/views/tour/object-schedule.blade.php`

Forms:

- form 0: `POST /loan/tour/object/912541/book` -> `TourController@checkAndBook` (action)

### Fields

**Book a venue for a date range**

- [ ] Venue / hosting institution (`venue_name`, text, required) : C saved by this form | R shown after save
- [ ] City (`venue_city`, text) : C saved by this form | R shown after save
- [ ] Country (`venue_country`, text) : C saved by this form | R shown after save
- [ ] Start date (`start_date`, date, required) : C saved by this form | R shown after save
- [ ] End date (`end_date`, date, required) : C saved by this form | R shown after save
- [ ] Commitment (`status`, select, options: hardcoded list (committed, tentative); 2 on screen) : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) : C saved by this form | R shown after save

### Buttons and links

- [ ] All loans (`/loan`) : does what it says; result checked (opens the right page/record)
- [ ] Check availability and book (`POST /loan/tour/object/{objectId}/book`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S5. MUS-LO-2026-0006 On Loan Outgoing

Route: `GET loan/{id}` (`LoanController@show`)
Checked at: `/loan/8`

Views: `packages/ahg-loan/resources/views/loan/show.blade.php`, `packages/ahg-ric/resources/views/_view-switch.blade.php`, `packages/ahg-ric/resources/views/_ric-view-loan.blade.php`, `packages/ahg-ric/resources/views/components/type-pill.blade.php`, `packages/ahg-ric/resources/views/_graph-explorer-link.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /ric-api/view-mode` -> `RicController@setViewMode` (action)
- form 2: `POST /loan/8/delete` -> `LoanController@delete` (delete)
- form 3: `POST /loan/8/add-object` -> `LoanController@addObject` (action)
- forms x2 (one per row, first is form 4): `POST /loan/{id}/remove-object/{objectId}` -> `LoanController@removeObject` (delete)
- form 6: `POST /loan/8/upload-document` -> `LoanController@uploadDocument` (action)
- form 7: `POST /loan/8/transition` -> `LoanController@transition` (action) [hidden: modal#transitionModal]
- form 8: `POST /loan/8/extend` -> `LoanController@extend` (action) [hidden: modal#extendModal]
- form 9: `POST /loan/8/return` -> `LoanController@returnLoan` (action) [hidden: modal#returnModal]

### Fields

**(no section heading)**

- [ ] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`entity_type`, hidden, value=loan, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`object_id`, hidden, value=8, x2, one per row/form) : carried through on save with the right value

**Loan Objects (2)**

- [ ] Search objects by title or identifier... (placeholder only, no label) (fills hidden `object_id`, autocomplete) : C saved by this form | R shown after save
- [ ] (no label) (`object_id`, hidden, required, value="") : carried through on save with the right value
- [ ] Insurance value (placeholder only, no label) (`insurance_value`, number) : C saved by this form | R shown after save
- [ ] Special requirements (placeholder only, no label) (`special_requirements`, text) : C saved by this form | R shown after save

**Documents (0)**

- [ ] (no label) (`document`, file, required) : C uploaded and shown on the record
- [ ] (no label) (`document_type`, select, required, options: Dropdown Manager (`loan_document_type`); 13 on screen) : C saved by this form | R shown after save

**Status History**

- [ ] (no label) (`new_status`, hidden, value="") : carried through on save with the right value

**Change Loan Status**

- [ ] Comment (optional) (`comment`, textarea) [in dialog] : C saved by this form | R shown after save

**Extend Loan**

- [ ] New End Date (`new_end_date`, date, required) [in dialog] : C saved by this form | R shown after save
- [ ] Reason (`reason`, textarea, required) [in dialog] : C saved by this form | R shown after save

**Record Loan Return**

- [ ] Return Date (`return_date`, date, required) [in dialog] : C saved by this form | R shown after save
- [ ] Notes (`notes`, textarea) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Change Status (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Return Requested (`onclick=document.getElementById('transition-new-status').value='return_request data-bs-toggle=modal data-bs-target=#transitionModal onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content)
- [ ] Cancelled (`onclick=document.getElementById('transition-new-status').value='cancelled'; data-bs-toggle=modal data-bs-target=#transitionModal onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content)
- [ ] Extend (`data-bs-toggle=modal data-bs-target=#extendModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Record Return (`data-bs-toggle=modal data-bs-target=#returnModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Delete (`POST /loan/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] registrar@example.test (`registrar@example.test`) : does what it says; result checked (opens the right page/record)
- [ ] Add Object (`POST /loan/{id}/add-object`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Remove x2 (`POST /loan/{id}/remove-object/{objectId}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Upload (`POST /loan/{id}/upload-document`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] (no text: btn-close) x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Confirm Transition (`POST /loan/{id}/transition`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Extend Loan (`POST /loan/{id}/extend`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Record Return (`POST /loan/{id}/return`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Edit (`/loan/8/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Row links x2 (`{fallbackPlaceholder}`, e.g. `/913553`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S6. Edit Loan

Route: `GET loan/{id}/edit` (`LoanController@edit`)
Checked at: `/loan/8/edit`

Views: `packages/ahg-loan/resources/views/loan/edit.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0 #loanForm: `POST /loan/8/edit` -> `LoanController@update` (edit)

### Fields

**General Information**

- [ ] Loan Type (`loan_type`, select, required, options: hardcoded list (out, in); 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Sector (`sector`, select, required, options: Dropdown Manager (`sector`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Purpose (`purpose`, select, options: Dropdown Manager (`purpose`); 13 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Title (`title`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Partner Information**

- [ ] Partner Institution (`partner_institution`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Contact Name (`partner_contact_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Contact Email (`partner_contact_email`, email) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Contact Phone (`partner_contact_phone`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Address (`partner_address`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Dates**

- [ ] Request Date (`request_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Start Date (`start_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] End Date (`end_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Insurance & Fees**

- [ ] Insurance Type (`insurance_type`, select, options: Dropdown Manager (`insurance_type`); 5 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Insurance Value (`insurance_currency`, select, options: Dropdown Manager (`currency`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Insurance Value (`insurance_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Insurance Provider (`insurance_provider`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Policy Number (`insurance_policy_number`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Loan Fee (`loan_fee_currency`, select, options: Dropdown Manager (`currency`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Loan Fee (`loan_fee`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Repository ID (`repository_id`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

### Buttons and links

- [ ] General Information (`data-bs-toggle=collapse data-bs-target=#general-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Partner Information (`data-bs-toggle=collapse data-bs-target=#partner-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Dates (`data-bs-toggle=collapse data-bs-target=#dates-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Insurance & Fees (`data-bs-toggle=collapse data-bs-target=#insurance-collapse`) : does what it says; result checked (section expands and collapses)
- [ ] Save Changes (`POST /loan/{id}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/loan/8`) : does what it says; result checked (returns without saving)

## Flags

- [ ] S1 `loan`: hardcoded option list for `type` (hardcoded list (out, in))
- [ ] S1 `loan`: hardcoded option list for `status` (hardcoded list (pending, approved, on_loan, returned))
- [ ] S2 `loan/create`: hardcoded option list for `loan_type` (hardcoded list (out, in))
- [ ] S4 `loan/tour/object/{objectId}`: hardcoded option list for `status` (hardcoded list (committed, tentative))
- [ ] S6 `loan/{id}/edit`: hardcoded option list for `loan_type` (hardcoded list (out, in))

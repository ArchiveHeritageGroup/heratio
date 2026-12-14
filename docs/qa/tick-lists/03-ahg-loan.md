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

- [x] `GET` loan/search-objects - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8 object picker
- [x] `GET` loan/{id}/document/{documentId} - export or download : returns the right data for the calling screen - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_document_upload_and_download

## S1. Loan Management

Route: `GET loan` (`LoanController@index`)
Checked at: `/loan`

Views: `packages/ahg-loan/resources/views/loan/index.blade.php`

Forms:

- form 0: `GET /loan` -> `LoanController@index` (filter)

### Fields

**All Types Loans Out Loans In All Statuses Pending Approved Active Returned Overd**

- [x] Search loans... (placeholder only, no label) (`search`, text) : applies | clears | combined - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine
- [x] (no label) (`type`, select, options: hardcoded list (out, in); 3 on screen) : applies | clears | combined - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_type_and_status_options_come_from_the_dropdown_manager
- [x] (no label) (`status`, select, options: hardcoded list (pending, approved, on_loan, returned); 5 on screen) : applies | clears | combined - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_type_and_status_options_come_from_the_dropdown_manager
- [x] Overdue (`overdue`, checkbox) : applies | clears | combined - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `sector` (input, `index.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_object_and_sector_filters_and_their_hidden_fields
- [x] `object_id` (input, `index.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_object_and_sector_filters_and_their_hidden_fields

### Buttons and links

- [x] Filter (`GET /loan`) : does what it says; result checked (list or results update to match the inputs) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine
- [x] Clear (`/loan`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_filters_apply_clear_and_combine
- [x] New Loan Out x2 (`/loan/create?type=out`) : does what it says; result checked (empty create form opens (with any preset context)) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination
- [x] New Loan In x2 (`/loan/create?type=in`) : does what it says; result checked (empty create form opens (with any preset context)) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination
- [x] View Exhibitions (`/exhibition`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination
- [x] Row links x7 (`loan/{id}`, e.g. `/loan/1`) : each opens the right record; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination
- [x] Row links x7 (`loan/{id}/edit`, e.g. `/loan/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_buttons_rows_and_pagination

## S2. Create Loan

Route: `GET loan/create` (`LoanController@create`)
Checked at: `/loan/create`

Views: `packages/ahg-loan/resources/views/loan/create.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0 #loanForm: `POST /loan/create` -> `LoanController@store` (create)

### Fields

**(no section heading)**

- [x] (no label) (`object_id`, hidden, value="") : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_from_a_record_links_it_and_returns_to_the_record

**General Information**

- [x] Loan Type (`loan_type`, select, required, options: hardcoded list (out, in); 2 on screen) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_type_and_status_options_come_from_the_dropdown_manager
- [x] Sector (`sector`, select, required, options: Dropdown Manager (`sector`); 5 on screen) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel
- [x] Purpose (`purpose`, select, options: Dropdown Manager (`purpose`); 13 on screen) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_with_optional_selects_left_empty_saves_them_empty
- [x] Title (`title`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Description (`description`, textarea) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

**Partner Information**

- [x] Partner Institution (`partner_institution`, text, required) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Contact Name (`partner_contact_name`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Contact Email (`partner_contact_email`, email) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Contact Phone (`partner_contact_phone`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Address (`partner_address`, textarea) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

**Dates**

- [x] Request Date (`request_date`, date) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Start Date (`start_date`, date) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] End Date (`end_date`, date) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

**Insurance & Fees**

- [x] Insurance Type (`insurance_type`, select, options: Dropdown Manager (`insurance_type`); 5 on screen) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel
- [x] Insurance Value (`insurance_currency`, select, options: Dropdown Manager (`currency`); 4 on screen) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel
- [x] Insurance Value (`insurance_value`, number) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Insurance Provider (`insurance_provider`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Policy Number (`insurance_policy_number`, text) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Loan Fee (`loan_fee_currency`, select, options: Dropdown Manager (`currency`); 4 on screen) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel
- [x] Loan Fee (`loan_fee`, number) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it
- [x] Repository ID (`repository_id`, number) : C saved on create | R shown on record page - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change

### Buttons and links

- [x] General Information (`data-bs-toggle=collapse data-bs-target=#general-collapse`) : does what it says; result checked (section expands and collapses) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/create, section closes and reopens
- [x] Partner Information (`data-bs-toggle=collapse data-bs-target=#partner-collapse`) : does what it says; result checked (section expands and collapses) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/create, section closes and reopens
- [x] Dates (`data-bs-toggle=collapse data-bs-target=#dates-collapse`) : does what it says; result checked (section expands and collapses) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/create, section closes and reopens
- [x] Insurance & Fees (`data-bs-toggle=collapse data-bs-target=#insurance-collapse`) : does what it says; result checked (section expands and collapses) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/create, section closes and reopens
- [x] Cancel (`/loan`) : does what it says; result checked (returns without saving) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_form_controls_and_cancel
- [x] Create Loan (`POST /loan/create`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_shows_the_success_message_once; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_create_saves_every_field_and_the_record_shows_it

## S3. Loan Dashboard

Route: `GET loan/dashboard` (`LoanController@dashboard`)
Checked at: `/loan/dashboard`

Views: `packages/ahg-loan/resources/views/loan-dashboard.blade.php`

### Buttons and links

- [x] 1 Active (out or on loan) (`/loan`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_dashboard_figures_open_lists_of_the_same_loans
- [x] 0 Overdue (`/loan?overdue=1`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_dashboard_figures_open_lists_of_the_same_loans
- [x] 3 Returned or closed (`/loan?status=returned`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_dashboard_figures_open_lists_of_the_same_loans
- [x] All loans (`/loan`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_dashboard_figures_open_lists_of_the_same_loans

## S4. Touring schedule

Route: `GET loan/tour/object/{objectId}` (`TourController@objectSchedule`)
Checked at: `/loan/tour/object/912541`

Views: `packages/ahg-loan/resources/views/tour/object-schedule.blade.php`

Forms:

- form 0: `POST /loan/tour/object/912541/book` -> `TourController@checkAndBook` (action)

### Fields

**Book a venue for a date range**

- [x] Venue / hosting institution (`venue_name`, text, required) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it
- [x] City (`venue_city`, text) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it
- [x] Country (`venue_country`, text) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it
- [x] Start date (`start_date`, date, required) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it
- [x] End date (`end_date`, date, required) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it
- [x] Commitment (`status`, select, options: hardcoded list (committed, tentative); 2 on screen) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it; packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_commitment_labels_come_from_the_dropdown_manager
- [x] Notes (`notes`, textarea) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it

### Buttons and links

- [x] All loans (`/loan`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it
- [x] Check availability and book (`POST /loan/tour/object/{objectId}/book`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_booking_saves_every_field_and_the_schedule_shows_it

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

- [x] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] (no label) (`entity_type`, hidden, value=loan, x2, one per row/form) : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] (no label) (`object_id`, hidden, value=8, x2, one per row/form) : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch

**Loan Objects (2)**

- [x] Search objects by title or identifier... (placeholder only, no label) (fills hidden `object_id`, autocomplete) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, picker lists the work and fills object_id
- [x] (no label) (`object_id`, hidden, required, value="") : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8
- [x] Insurance value (placeholder only, no label) (`insurance_value`, number) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove
- [x] Special requirements (placeholder only, no label) (`special_requirements`, text) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove

**Documents (0)**

- [x] (no label) (`document`, file, required) : C uploaded and shown on the record - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_document_upload_and_download
- [x] (no label) (`document_type`, select, required, options: Dropdown Manager (`loan_document_type`); 13 on screen) : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_document_upload_and_download

**Status History**

- [x] (no label) (`new_status`, hidden, value="") : carried through on save with the right value - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu

**Change Loan Status**

- [x] Comment (optional) (`comment`, textarea) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu

**Extend Loan**

- [x] New End Date (`new_end_date`, date, required) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return
- [x] Reason (`reason`, textarea, required) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return

**Record Loan Return**

- [x] Return Date (`return_date`, date, required) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return
- [x] Notes (`notes`, textarea) [in dialog] : C saved by this form | R shown after save - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return

### Buttons and links

- [x] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] Change Status (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, menu lists Return Requested and Cancelled
- [x] Return Requested (`onclick=document.getElementById('transition-new-status').value='return_request data-bs-toggle=modal data-bs-target=#transitionModal onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, dialog opens with return_requested set
- [x] Cancelled (`onclick=document.getElementById('transition-new-status').value='cancelled'; data-bs-toggle=modal data-bs-target=#transitionModal onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu
- [x] Extend (`data-bs-toggle=modal data-bs-target=#extendModal`) : does what it says; result checked (dialog opens with the expected content) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, dialog opens and Cancel closes it
- [x] Record Return (`data-bs-toggle=modal data-bs-target=#returnModal`) : does what it says; result checked (dialog opens with the expected content) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, dialog opens and Cancel closes it
- [x] Delete (`POST /loan/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] registrar@example.test (`registrar@example.test`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] Add Object (`POST /loan/{id}/add-object`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove
- [x] Remove x2 (`POST /loan/{id}/remove-object/{objectId}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove
- [x] Upload (`POST /loan/{id}/upload-document`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_document_upload_and_download
- [x] (no text: btn-close) x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, close button shuts the dialog, nothing saved
- [x] Cancel x3 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8, Cancel closes extend and return dialogs
- [x] Confirm Transition (`POST /loan/{id}/transition`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_status_change_with_comment_and_menu
- [x] Extend Loan (`POST /loan/{id}/extend`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return
- [x] Record Return (`POST /loan/{id}/return`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_extend_and_return
- [x] Edit (`/loan/8/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch
- [x] Row links x2 (`{fallbackPlaceholder}`, e.g. `/913553`) : each opens the right record; result checked (opens the right page/record) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_object_add_search_link_and_remove - live check 2026-12-08 dev (agent C, Playwright), :8090, loan 8 object links go to the record slug (were /913553, a 404)
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_record_delete_edit_mail_and_view_switch

## S6. Edit Loan

Route: `GET loan/{id}/edit` (`LoanController@edit`)
Checked at: `/loan/8/edit`

Views: `packages/ahg-loan/resources/views/loan/edit.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`

Forms:

- form 0 #loanForm: `POST /loan/8/edit` -> `LoanController@update` (edit)

### Fields

**General Information**

- [x] Loan Type (`loan_type`, select, required, options: hardcoded list (out, in); 2 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_type_and_status_options_come_from_the_dropdown_manager
- [x] Sector (`sector`, select, required, options: Dropdown Manager (`sector`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Purpose (`purpose`, select, options: Dropdown Manager (`purpose`); 13 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Title (`title`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty

**Partner Information**

- [x] Partner Institution (`partner_institution`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Contact Name (`partner_contact_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Contact Email (`partner_contact_email`, email) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Contact Phone (`partner_contact_phone`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Address (`partner_address`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty

**Dates**

- [x] Request Date (`request_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Start Date (`start_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] End Date (`end_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty

**Insurance & Fees**

- [x] Insurance Type (`insurance_type`, select, options: Dropdown Manager (`insurance_type`); 5 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Insurance Value (`insurance_currency`, select, options: Dropdown Manager (`currency`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Insurance Value (`insurance_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Insurance Provider (`insurance_provider`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Policy Number (`insurance_policy_number`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Loan Fee (`loan_fee_currency`, select, options: Dropdown Manager (`currency`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Loan Fee (`loan_fee`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty
- [x] Repository ID (`repository_id`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_editing_one_field_keeps_the_others; packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_clearing_optional_fields_saves_them_empty

### Buttons and links

- [x] General Information (`data-bs-toggle=collapse data-bs-target=#general-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/8/edit, section collapses
- [x] Partner Information (`data-bs-toggle=collapse data-bs-target=#partner-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/8/edit, section collapses
- [x] Dates (`data-bs-toggle=collapse data-bs-target=#dates-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/8/edit, section collapses
- [x] Insurance & Fees (`data-bs-toggle=collapse data-bs-target=#insurance-collapse`) : does what it says; result checked (section expands and collapses) - live check 2026-12-08 dev (agent C, Playwright), :8090, /loan/8/edit, section collapses
- [x] Save Changes (`POST /loan/{id}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change
- [x] Cancel (`/loan/8`) : does what it says; result checked (returns without saving) - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_edit_reloads_each_value_and_saves_a_change

## Flags

- [x] S1 `loan`: hardcoded option list for `type` (hardcoded list (out, in)) - fixed: Dropdown Manager loan_type / loan_status - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_type_and_status_options_come_from_the_dropdown_manager
- [x] S1 `loan`: hardcoded option list for `status` (hardcoded list (pending, approved, on_loan, returned)) - fixed: Dropdown Manager loan_type / loan_status - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_type_and_status_options_come_from_the_dropdown_manager
- [x] S2 `loan/create`: hardcoded option list for `loan_type` (hardcoded list (out, in)) - fixed: Dropdown Manager loan_type / loan_status - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_type_and_status_options_come_from_the_dropdown_manager
- [x] S4 `loan/tour/object/{objectId}`: hardcoded option list for `status` (hardcoded list (committed, tentative)) - fixed: Dropdown Manager loan_tour_status - test: packages/ahg-loan/tests/Feature/LoanTourTickListTest.php::test_commitment_labels_come_from_the_dropdown_manager
- [x] S6 `loan/{id}/edit`: hardcoded option list for `loan_type` (hardcoded list (out, in)) - fixed: Dropdown Manager loan_type / loan_status - test: packages/ahg-loan/tests/Feature/LoanTickListTest.php::test_list_type_and_status_options_come_from_the_dropdown_manager

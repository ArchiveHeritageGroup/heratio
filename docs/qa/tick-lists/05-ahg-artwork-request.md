# 05 - ahg-artwork-request: CRUD tick list

Scope: Artwork requests: staff request works for placement, reviewers approve, placements tracked.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: artwork requests 2 (approved), 3 (submitted), 4 and 5 (returned).

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `artwork-request` | `/artwork-request` | 200 | My artwork requests |
| S2 | `artwork-request/approvers` | `/artwork-request/approvers` | 200 | Artwork request approvers |
| S3 | `artwork-request/new` | `/artwork-request/new` | 200 | Request an artwork for placement |
| S4 | `artwork-request/placements` | `/artwork-request/placements` | 200 | Artworks out on campus |
| S5 | `artwork-request/review` | `/artwork-request/review` | 200 | Review queue |
| S6 | `artwork-request/{id}` | `/artwork-request/2` | 200 | AR-2026-0001 |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET` artwork-request/availability - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_work_picker_and_availability_endpoints - live check 2026-12-08 dev (agent C, Playwright), :8090, /artwork-request/new picker and availability
- [x] `GET` artwork-request/works - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_work_picker_and_availability_endpoints - live check 2026-12-08 dev (agent C, Playwright), :8090, /artwork-request/new picker and availability

## S1. My artwork requests

Route: `GET artwork-request` (`ArtworkRequestController@index`)
Checked at: `/artwork-request`

Views: `packages/ahg-artwork-request/resources/views/index.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

### Buttons and links

- [x] New request (`/artwork-request/new`) : does what it says; result checked (empty create form opens (with any preset context)) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_my_requests_list_and_its_links
- [x] Review queue (`/artwork-request/review`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_my_requests_list_and_its_links
- [x] Out on campus (`/artwork-request/placements`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_my_requests_list_and_its_links
- [x] Row links x2 (`artwork-request/{id}`, e.g. `/artwork-request/4`) : each opens the right record; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_my_requests_list_and_its_links

## S2. Artwork request approvers

Route: `GET artwork-request/approvers` (`ArtworkRequestController@approvers`)
Checked at: `/artwork-request/approvers`

Views: `packages/ahg-artwork-request/resources/views/approvers.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

Forms:

- form 0: `POST /artwork-request/approvers` -> `ArtworkRequestController@approvers` (action)

### Fields

**Add an approver**

- [x] (no label) (`form_action`, hidden, value=add) : carried through on save with the right value - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_approvers_add_and_manage
- [x] User (`user_ref`, text, required, datalist 42 options) : C saved by this form | R shown after save - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_approvers_add_and_manage
- [x] Department (optional) (`department`, text, datalist 3 options) : C saved by this form | R shown after save - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_approvers_add_and_manage
- [x] Email them (`email_notifications`, checkbox) : C saved by this form | R shown after save - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_approvers_add_and_manage

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `approver_id` (input, `approvers.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_approvers_add_and_manage
- [x] `on` (input, `approvers.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_approvers_add_and_manage

### Buttons and links

- [x] Add (`POST /artwork-request/approvers`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_approvers_add_and_manage

## S3. Request an artwork for placement

Route: `GET artwork-request/new` (`ArtworkRequestController@requestForm`)
Checked at: `/artwork-request/new`

Views: `packages/ahg-artwork-request/resources/views/request.blade.php`

Forms:

- form 0 #artworkRequestForm: `POST /artwork-request/new` -> `ArtworkRequestController@requestForm` (create)

### Fields

**Works**

- [x] Find a work (`(no name)`, search) (CHECK: input has no name, value is never submitted; JS helper?) : C saved on create | R shown on record page - live check 2026-12-08 dev (agent C, Playwright), :8090, /artwork-request/new: typing lists works, a click adds a hidden object_ids[] row, Remove takes it off; the box itself is not submitted by design
- [x] Find a work (`object_ids_manual`, text) [] : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it

**Placement**

- [x] Building (`placement_building`, text) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it
- [x] Floor (`placement_floor`, text) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it
- [x] Room (`placement_room`, text) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it
- [x] Occupant (`placement_occupant`, text) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it
- [x] Department (`department`, text) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it
- [x] Placement notes (`placement_notes`, textarea) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it

**When and why**

- [x] From (`requested_from`, date) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it
- [x] To (`requested_to`, date) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it
- [x] Purpose (`purpose`, select, options: `$purposes` = Requests::purposeOptions(); 6 on screen) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it; packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_keeps_what_was_typed_on_an_error
- [x] Justification (`justification`, textarea) : C saved on create | R shown on record page - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `object_ids[]` (input, `request.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it - live check 2026-12-08 dev (agent C, Playwright), :8090, picker adds it

### Buttons and links

- [x] Submit request (`POST /artwork-request/new`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it

## S4. Artworks out on campus

Route: `GET artwork-request/placements` (`ArtworkRequestController@placements`)
Checked at: `/artwork-request/placements`

Views: `packages/ahg-artwork-request/resources/views/placements.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

Forms:

- form 0: `POST /artwork-request/2/issue` -> `ArtworkRequestController@issue` (action)
- form 1: `POST /artwork-request/2/return` -> `ArtworkRequestController@returnWorks` (action)

### Fields

**(no section heading)**

- [x] (no label) (`works[]`, hidden, value=2) : carried through on save with the right value - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements
- [x] (no label) (`works[]`, hidden, value=2) : carried through on save with the right value - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements

### Buttons and links

- [x] All (`/artwork-request/placements`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements
- [x] Overdue only (`/artwork-request/placements?overdue=1`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements
- [x] Mark handed over (`POST /artwork-request/{id}/issue`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements
- [x] Mark returned (`POST /artwork-request/{id}/return`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements
- [x] Row links (`/artwork-request/2`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements

## S5. Review queue

Route: `GET artwork-request/review` (`ArtworkRequestController@review`)
Checked at: `/artwork-request/review`

Views: `packages/ahg-artwork-request/resources/views/review.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

Forms:

- form 0: `POST /artwork-request/review` -> `ArtworkRequestController@review` (action)

### Fields

**AR-2026-0002 - Demo Staff Member 2026-12-21 to 2027-12-07**

- [x] (no label) (`request_id`, hidden, value=3) : carried through on save with the right value - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_review_records_each_decision_notes_and_channel
- [x] Approve (`decision[3]`, radio, choices: Approve, Decline) : C saved by this form | R shown after save - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_review_records_each_decision_notes_and_channel
- [x] Approve (`decision[4]`, radio, choices: Approve, Decline) : C saved by this form | R shown after save - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_review_records_each_decision_notes_and_channel
- [x] Notes to the requester (`review_notes`, text) : C saved by this form | R shown after save - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_review_records_each_decision_notes_and_channel
- [x] Decided (`decision_channel`, select, options: not traced: built in a shared partial, component or script; 2 on screen) : C saved by this form | R shown after save - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_review_records_each_decision_notes_and_channel

### Buttons and links

- [x] Out on campus (`/artwork-request/placements`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_review_records_each_decision_notes_and_channel
- [x] Record (`POST /artwork-request/review`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_review_records_each_decision_notes_and_channel
- [x] AR-2026-0002 (`/artwork-request/3`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_review_records_each_decision_notes_and_channel

## S6. AR-2026-0001

Route: `GET artwork-request/{id}` (`ArtworkRequestController@view`)
Checked at: `/artwork-request/2`

Views: `packages/ahg-artwork-request/resources/views/view.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

Forms:

- form 0: `POST /artwork-request/2/create-loan` -> `ArtworkRequestController@createLoan` (action)
- form 1: `POST /artwork-request/2/issue` -> `ArtworkRequestController@issue` (action)
- form 2: `POST /artwork-request/2/return` -> `ArtworkRequestController@returnWorks` (action)

### Fields

**Works**

- [x] (no label) (`works[]`, hidden, value=2) : carried through on save with the right value - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements
- [x] (no label) (`works[]`, hidden, value=2) : carried through on save with the right value - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements

### Buttons and links

- [x] My requests (`/artwork-request`) : does what it says; result checked (opens the right page/record) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_request_form_saves_every_field_and_the_request_shows_it
- [x] Create loan record (`POST /artwork-request/{id}/create-loan`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements
- [x] Mark handed over (`POST /artwork-request/{id}/issue`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements
- [x] Mark returned (`POST /artwork-request/{id}/return`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: packages/ahg-artwork-request/tests/Feature/ArtworkRequestTickListTest.php::test_create_loan_issue_and_return_from_the_request_and_placements

## Flags

None found by the crawl.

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

- [ ] `GET` artwork-request/availability - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` artwork-request/works - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen

## S1. My artwork requests

Route: `GET artwork-request` (`ArtworkRequestController@index`)
Checked at: `/artwork-request`

Views: `packages/ahg-artwork-request/resources/views/index.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

### Buttons and links

- [ ] New request (`/artwork-request/new`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Review queue (`/artwork-request/review`) : does what it says; result checked (opens the right page/record)
- [ ] Out on campus (`/artwork-request/placements`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x2 (`artwork-request/{id}`, e.g. `/artwork-request/4`) : each opens the right record; result checked (opens the right page/record)

## S2. Artwork request approvers

Route: `GET artwork-request/approvers` (`ArtworkRequestController@approvers`)
Checked at: `/artwork-request/approvers`

Views: `packages/ahg-artwork-request/resources/views/approvers.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

Forms:

- form 0: `POST /artwork-request/approvers` -> `ArtworkRequestController@approvers` (action)

### Fields

**Add an approver**

- [ ] (no label) (`form_action`, hidden, value=add) : carried through on save with the right value
- [ ] User (`user_ref`, text, required, datalist 42 options) : C saved by this form | R shown after save
- [ ] Department (optional) (`department`, text, datalist 3 options) : C saved by this form | R shown after save
- [ ] Email them (`email_notifications`, checkbox) : C saved by this form | R shown after save

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `approver_id` (input, `approvers.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `on` (input, `approvers.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Add (`POST /artwork-request/approvers`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S3. Request an artwork for placement

Route: `GET artwork-request/new` (`ArtworkRequestController@requestForm`)
Checked at: `/artwork-request/new`

Views: `packages/ahg-artwork-request/resources/views/request.blade.php`

Forms:

- form 0 #artworkRequestForm: `POST /artwork-request/new` -> `ArtworkRequestController@requestForm` (create)

### Fields

**Works**

- [ ] Find a work (`(no name)`, search) (CHECK: input has no name, value is never submitted; JS helper?) : C saved on create | R shown on record page
- [ ] Find a work (`object_ids_manual`, text) [] : C saved on create | R shown on record page

**Placement**

- [ ] Building (`placement_building`, text) : C saved on create | R shown on record page
- [ ] Floor (`placement_floor`, text) : C saved on create | R shown on record page
- [ ] Room (`placement_room`, text) : C saved on create | R shown on record page
- [ ] Occupant (`placement_occupant`, text) : C saved on create | R shown on record page
- [ ] Department (`department`, text) : C saved on create | R shown on record page
- [ ] Placement notes (`placement_notes`, textarea) : C saved on create | R shown on record page

**When and why**

- [ ] From (`requested_from`, date) : C saved on create | R shown on record page
- [ ] To (`requested_to`, date) : C saved on create | R shown on record page
- [ ] Purpose (`purpose`, select, options: `$purposes` = Requests::purposeOptions(); 6 on screen) : C saved on create | R shown on record page
- [ ] Justification (`justification`, textarea) : C saved on create | R shown on record page

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `object_ids[]` (input, `request.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Submit request (`POST /artwork-request/new`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S4. Artworks out on campus

Route: `GET artwork-request/placements` (`ArtworkRequestController@placements`)
Checked at: `/artwork-request/placements`

Views: `packages/ahg-artwork-request/resources/views/placements.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

Forms:

- form 0: `POST /artwork-request/2/issue` -> `ArtworkRequestController@issue` (action)
- form 1: `POST /artwork-request/2/return` -> `ArtworkRequestController@returnWorks` (action)

### Fields

**(no section heading)**

- [ ] (no label) (`works[]`, hidden, value=2) : carried through on save with the right value
- [ ] (no label) (`works[]`, hidden, value=2) : carried through on save with the right value

### Buttons and links

- [ ] All (`/artwork-request/placements`) : does what it says; result checked (opens the right page/record)
- [ ] Overdue only (`/artwork-request/placements?overdue=1`) : does what it says; result checked (opens the right page/record)
- [ ] Mark handed over (`POST /artwork-request/{id}/issue`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Mark returned (`POST /artwork-request/{id}/return`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Row links (`/artwork-request/2`) : does what it says; result checked (opens the right page/record)

## S5. Review queue

Route: `GET artwork-request/review` (`ArtworkRequestController@review`)
Checked at: `/artwork-request/review`

Views: `packages/ahg-artwork-request/resources/views/review.blade.php`, `packages/ahg-artwork-request/resources/views/_flash.blade.php`

Forms:

- form 0: `POST /artwork-request/review` -> `ArtworkRequestController@review` (action)

### Fields

**AR-2026-0002 - Demo Staff Member 2026-12-21 to 2027-12-07**

- [ ] (no label) (`request_id`, hidden, value=3) : carried through on save with the right value
- [ ] Approve (`decision[3]`, radio, choices: Approve, Decline) : C saved by this form | R shown after save
- [ ] Approve (`decision[4]`, radio, choices: Approve, Decline) : C saved by this form | R shown after save
- [ ] Notes to the requester (`review_notes`, text) : C saved by this form | R shown after save
- [ ] Decided (`decision_channel`, select, options: not traced: built in a shared partial, component or script; 2 on screen) : C saved by this form | R shown after save

### Buttons and links

- [ ] Out on campus (`/artwork-request/placements`) : does what it says; result checked (opens the right page/record)
- [ ] Record (`POST /artwork-request/review`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] AR-2026-0002 (`/artwork-request/3`) : does what it says; result checked (opens the right page/record)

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

- [ ] (no label) (`works[]`, hidden, value=2) : carried through on save with the right value
- [ ] (no label) (`works[]`, hidden, value=2) : carried through on save with the right value

### Buttons and links

- [ ] My requests (`/artwork-request`) : does what it says; result checked (opens the right page/record)
- [ ] Create loan record (`POST /artwork-request/{id}/create-loan`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Mark handed over (`POST /artwork-request/{id}/issue`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Mark returned (`POST /artwork-request/{id}/return`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## Flags

None found by the crawl.

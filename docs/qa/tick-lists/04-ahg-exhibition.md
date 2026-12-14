# 04 - ahg-exhibition: CRUD tick list

Scope: Exhibitions (planning, objects, sections, storylines, checklists, events) and the 3D exhibition spaces, openings and reconstructions.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: exhibition 8 "Campus Collection Highlights" (open), storyline 2 of exhibition 3, exhibition space `ahg-collection-twin`. 3D walkthrough pages were opened headless and closed straight after. The 3D walkthrough (S20) keeps the headless browser busy, so it was read without the listener checks; its "no handler found" marks mean "not checked" there. While open it posts `presence/beat` every few seconds (blocked by the crawl). The public opening page uses the QA seed opening "QA seed opening - Cabinets of Wonder" on `ahg-collection-twin`.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `exhibition` | `/exhibition` | 200 | Exhibition Dashboard |
| S2 | `exhibition-space/add` | `/exhibition-space/add` | 200 | Add exhibition space |
| S3 | `exhibition-space/browse` | `/exhibition-space/browse` | 200 | Exhibition spaces |
| S4 | `exhibition-space/generate` | `/exhibition-space/generate` | 200 | AI Exhibition Designer |
| S5 | `exhibition-space/generate/theme` | `/exhibition-space/generate/theme` | 200 | AI Exhibition Designer |
| S6 | `exhibition-space/opening/{token}` | `/exhibition-space/opening/gtrv5zbqcke9tlbafqhb` | 200 | QA seed opening - Cabinets of Wonder |
| S7 | `exhibition-space/reconstructions/manage` | `/exhibition-space/reconstructions/manage` | 200 | Reconstructions walk through what no longer exists |
| S8 | `exhibition-space/{slug}` | `/exhibition-space/ahg-collection-twin` | 200 | Cabinets of Wonder: Museum Treasures Gallery |
| S9 | `exhibition-space/{slug}/accessible-tour` | `/exhibition-space/ahg-collection-twin/accessible-tour` | 200 | Cabinets of Wonder: Museum Treasures - Accessible tour |
| S10 | `exhibition-space/{slug}/analytics` | `/exhibition-space/ahg-collection-twin/analytics` | 200 | Analytics Cabinets of Wonder: Museum Treasures |
| S11 | `exhibition-space/{slug}/book/{placement}` | - | not rendered: no record in heratio_dev |  |
| S12 | `exhibition-space/{slug}/builder` | `/exhibition-space/ahg-collection-twin/builder` | 200 | Digital Twin Builder Cabinets of Wonder: Museum Treasures |
| S13 | `exhibition-space/{slug}/catalogue` | `/exhibition-space/ahg-collection-twin/catalogue` | 200 | Catalogue Cabinets of Wonder: Museum Treasures |
| S14 | `exhibition-space/{slug}/companion` | `/exhibition-space/ahg-collection-twin/companion` | 200 | Cabinets of Wonder: Museum Treasures |
| S15 | `exhibition-space/{slug}/delete` | `/exhibition-space/ahg-collection-twin/delete` | 200 | Delete exhibition space |
| S16 | `exhibition-space/{slug}/edit` | `/exhibition-space/ahg-collection-twin/edit` | 200 | Edit Cabinets of Wonder: Museum Treasures |
| S17 | `exhibition-space/{slug}/forecast` | `/exhibition-space/ahg-collection-twin/forecast` | 200 | Conservation forecast Cabinets of Wonder: Museum Treasures |
| S18 | `exhibition-space/{slug}/openings` | `/exhibition-space/ahg-collection-twin/openings` | 200 | Live openings Cabinets of Wonder: Museum Treasures |
| S19 | `exhibition-space/{slug}/plan` | `/exhibition-space/ahg-collection-twin/plan` | 200 | Building Plan Cabinets of Wonder: Museum Treasures |
| S20 | `exhibition-space/{slug}/walkthrough` | `/exhibition-space/ahg-collection-twin/walkthrough` | 200 | 3D Walkthrough Cabinets of Wonder: Museum Treasures |
| S21 | `exhibition-space/{slug}/walkthrough-webgpu` | `/exhibition-space/ahg-collection-twin/walkthrough-webgpu` | 200 | 3D Walkthrough (WebGPU spike) - Cabinets of Wonder: Museum Treasures |
| S22 | `exhibition-space/{slug}/wayfinding` | `/exhibition-space/ahg-collection-twin/wayfinding` | 200 | Wayfinding Cabinets of Wonder: Museum Treasures |
| S23 | `exhibition/add` | `/exhibition/add` | 200 | New Exhibition |
| S24 | `exhibition/dashboard` | `/exhibition/dashboard` | 200 | Exhibition Dashboard |
| S25 | `exhibition/{exhibitionId}/storyline/{storylineId}` | `/exhibition/3/storyline/2` | 200 | The Complete Journey |
| S26 | `exhibition/{id}` | `/exhibition/8` | 200 | Campus Collection Highlights |
| S27 | `exhibition/{id}/checklists` | `/exhibition/8/checklists` | 200 | Exhibition Checklists |
| S28 | `exhibition/{id}/edit` | `/exhibition/8/edit` | 200 | Edit Exhibition |
| S29 | `exhibition/{id}/events` | `/exhibition/8/events` | 200 | Exhibition Events |
| S30 | `exhibition/{id}/object-list` | `/exhibition/8/object-list` | 200 | Exhibition Object List |
| S31 | `exhibition/{id}/objects` | `/exhibition/8/objects` | 200 | Exhibition Objects |
| S32 | `exhibition/{id}/sections` | `/exhibition/8/sections` | 200 | Exhibition Sections |
| S33 | `exhibition/{id}/storylines` | `/exhibition/8/storylines` | 200 | Storylines & Narratives |
| S34 | `exhibitions` | `/exhibitions` | 200 | Explore our exhibitions |
| S35 | `museum/exhibitions` | `/museum/exhibitions` | 200 | Exhibition Dashboard |
| S36 | `reconstructions` | `/reconstructions` | 200 | Reconstructions |
| S37 | `reconstructions/demo` | `/reconstructions/demo` | 200 | Demonstration: a lost building rebuilds itself |
| S38 | `reconstructions/{id}` | `/reconstructions/1` | 200 | The Crystal Palace (demo - Lost Places #1323) |
| S39 | `whats-on` | `/whats-on` | 200 | What's on |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET` exhibition-space/object/{ioId}/ask - AJAX/JSON lookup : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/object/{ioId}/describe - AJAX/JSON lookup : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/opening/{token}/join - not opened by the crawl (GET joins an opening (writes RSVP)) : returns the right data for the calling screen - test: ExhibitionCrudTickTest::test_opening_join_is_a_post_and_the_old_get_link_only_reopens_the_page
- [x] `GET` exhibition-space/{slug}/ask-room - AJAX/JSON lookup : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/{slug}/builder/placements - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/{slug}/exhibition.jsonld - export or download : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/{slug}/manifest.json - export or download : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/{slug}/recommend - AJAX/JSON lookup : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/{slug}/room-questions - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/{slug}/scene.json - export or download : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition-space/{slug}/walkthrough-next - AJAX/JSON lookup : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition/{id}/media/{mediaId}/file - export or download : returns the right data for the calling screen - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes
- [x] `GET` exhibition/{id}/object-list/csv - export or download : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` exhibition/{id}/objects/search - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` reconstructions/demo-asset/{file} - export or download : returns the right data for the calling screen - live check 2026-12-14 (dev check user), :8090, answers 200 with data
- [x] `GET` reconstructions/stage/{id}/image - export or download : returns the right data for the calling screen - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

## S1. Exhibition Dashboard

Route: `GET exhibition` (`ExhibitionController@index`)
Checked at: `/exhibition`

Views: `packages/ahg-exhibition/resources/views/index.blade.php`

Forms:

- form 0: `GET /exhibition` -> `ExhibitionController@index` (filter)

### Fields

**All Exhibitions 7 total All Statuses Concept Planning Preparation Installation O**

- [x] Search... (placeholder only, no label) (`search`, text) : applies | clears | combined - live check 2026-12-14 (dev check user), :8090, /exhibition (each filter alone, all three combined, and cleared)
- [x] (no label) (`status`, select, options: `$statuses` = $this->service->getStatuses(); 10 on screen) : applies | clears | combined - live check 2026-12-14 (dev check user), :8090, /exhibition (each filter alone, all three combined, and cleared)
- [x] (no label) (`type`, select, options: `$types` = $this->service->getTypes(); 11 on screen) : applies | clears | combined - live check 2026-12-14 (dev check user), :8090, /exhibition (each filter alone, all three combined, and cleared)

### Buttons and links

- [x] New Exhibition (`/exhibition/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] All Exhibitions (`/exhibition`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] AI Designer (`/exhibition-space/generate`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] View All (`/exhibition?status=open`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] View All (`/exhibition?status=preparation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] Filter (`GET /exhibition`) : does what it says; result checked (list or results update to match the inputs) - live check 2026-12-14 (dev check user), :8090, /exhibition (each filter alone, all three combined, and cleared)
- [x] Clear (`/exhibition`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] Create New Exhibition (`/exhibition/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] View All Exhibitions (`/exhibition`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] Object Registry (`/museum/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] Manage Loans (`/loan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] New Loan Out (`/loan/create`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] Campus Collection Highlights 5 objects University Gallery, Main Hall Closes: 2027-02-07 (`/exhibition/8`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] Row links x7 (`exhibition/{id}`, e.g. `/exhibition/1`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition
- [x] Row links x7 (`exhibition/{id}/edit`, e.g. `/exhibition/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, /exhibition

## S2. Add exhibition space

Route: `GET exhibition-space/add` (`ExhibitionSpaceController@create`)
Checked at: `/exhibition-space/add`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/edit.blade.php`

Forms:

- form 0: `POST /exhibition-space/add` -> `ExhibitionSpaceController@store` (create)

### Fields

**(no section heading)**

- [x] Name (`name`, text, required) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Type (`space_type`, select, options: hardcoded class constant (`ExhibitionSpaceService::SPACE_TYPES`); 5 on screen) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Building (`building`, text) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Floor (`floor`, text) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Capacity (`capacity_value`, number) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Unit (`capacity_unit`, select, options: hardcoded class constant (`ExhibitionSpaceService::CAPACITY_UNITS`); 4 on screen) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Lighting target (lux) (`lighting_lux_target`, number) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Room width (m) (`room_w`, number) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Room depth (m) (`room_d`, number) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Room height (m) (`room_h`, number) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Building ID (`building_id`, text) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Room order (`building_seq`, number) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Notes (`notes`, textarea) : C saved on create | R shown on record page - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it

### Buttons and links

- [x] Create exhibition space (`POST /exhibition-space/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_space_add_saves_every_field_and_the_record_shows_it
- [x] Cancel (`/exhibition-space/browse`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/add

## S3. Exhibition spaces

Route: `GET exhibition-space/browse` (`ExhibitionSpaceController@browse`)
Checked at: `/exhibition-space/browse`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/browse.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

Forms:

- form 0: `GET /exhibition-space/browse` -> `ExhibitionSpaceController@browse` (filter)

### Fields

**(no section heading)**

- [x] Search by name or building... (placeholder only, no label) (`subquery`, search) : applies | clears | combined - test: ExhibitionSpacesTickTest::test_browse_search_applies_and_clears

### Buttons and links

- [x] Add exhibition space (`/exhibition-space/add`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] AI Tools (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse (menu opens and closes)
- [x] AI Exhibition Designer (`/exhibition-space/generate`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Story Generator (`/admin/stories`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Compliance Autopilot (`/admin/privacy/autopilot`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] [icon fas fa-search] (`GET /exhibition-space/browse`) : does what it says; result checked (list or results update to match the inputs) - test: ExhibitionSpacesTickTest::test_browse_search_applies_and_clears
- [x] All spaces x14 (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}`, e.g. `/exhibition-space/ahg-collection-twin`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/builder`, e.g. `/exhibition-space/ahg-collection-twin/builder`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/plan`, e.g. `/exhibition-space/ahg-collection-twin/plan`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/wayfinding`, e.g. `/exhibition-space/ahg-collection-twin/wayfinding`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/catalogue`, e.g. `/exhibition-space/ahg-collection-twin/catalogue`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/walkthrough`, e.g. `/exhibition-space/ahg-collection-twin/walkthrough`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/accessible-tour`, e.g. `/exhibition-space/ahg-collection-twin/accessible-tour`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/openings`, e.g. `/exhibition-space/ahg-collection-twin/openings`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/analytics`, e.g. `/exhibition-space/ahg-collection-twin/analytics`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse
- [x] Row links x14 (`exhibition-space/{slug}/forecast`, e.g. `/exhibition-space/ahg-collection-twin/forecast`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/browse

## S4. AI Exhibition Designer

Route: `GET exhibition-space/generate` (`GenerativeController@index`)
Checked at: `/exhibition-space/generate`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/generate.blade.php`

### Fields

**(no section heading)**

- [x] e.g. women in the liberation struggle, Victorian furniture, WWI letters (placeholder only, no label) (`(no name)`, text) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate (the search starts and the draft rooms appear)
- [x] Published records only (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate (the search starts and the draft rooms appear)

### Buttons and links

- [x] Exhibition spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate
- [x] Design it (`#geGo listener:click; script refs #geGo`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate (the search starts and the draft rooms appear)
- [x] women in the liberation struggle (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate (the search starts and the draft rooms appear)
- [x] Victorian furniture (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate (the search starts and the draft rooms appear)
- [x] maritime history (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate (the search starts and the draft rooms appear)
- [x] colonial-era photography (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate (the search starts and the draft rooms appear)

## S5. AI Exhibition Designer

Route: `GET exhibition-space/generate/theme` (`GenerativeController@index`)
Checked at: `/exhibition-space/generate/theme`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/generate.blade.php`

Same screen as S4 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/exhibition-space/generate/theme` opens the same screen as S4 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/generate/theme

## S6. QA seed opening - Cabinets of Wonder

Route: `GET exhibition-space/opening/{token}` (`ExhibitionEventController@publicShow`)
Checked at: `/exhibition-space/opening/gtrv5zbqcke9tlbafqhb`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/opening-public.blade.php`

Forms:

- form 0: `POST /exhibition-space/opening/gtrv5zbqcke9tlbafqhb/rsvp` -> `ExhibitionEventController@rsvp` (action)

### Fields

**Reserve your free ticket**

- [x] Your name (`name`, text, required) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Email (`email`, email, required) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Party (`party_size`, number, required) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete

### Buttons and links

- [x] Reserve ticket (`POST /exhibition-space/opening/{token}/rsvp`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Join the walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, the seeded opening

## S7. Reconstructions walk through what no longer exists

Route: `GET exhibition-space/reconstructions/manage` (`ReconstructionController@manage`)
Checked at: `/exhibition-space/reconstructions/manage`

Views: `packages/ahg-exhibition/resources/views/reconstruction/manage.blade.php`, `packages/ahg-exhibition/resources/views/reconstruction/_stage-metadata-form.blade.php`

Forms:

- form 0: `POST /exhibition-space/reconstructions/manage` -> `ReconstructionController@store` (action)
- form 1: `POST /exhibition-space/reconstructions/1/delete` -> `ReconstructionController@destroy` (delete)
- form 2: `POST /admin/reconstructions/1/style` -> `ReconstructionController@setStyle` (action)
- form 3: `POST /admin/reconstructions/1/stages/reorder` -> `ReconstructionController@reorderStages` (action)
- forms x14 (one per row, first is form 4): `POST /admin/reconstructions/{id}/stages/{stageId}/metadata` -> `ReconstructionController@saveStageMetadata` (action)
- forms x14 (one per row, first is form 18): `PUT /admin/reconstructions/{id}/stages/{stageId}` -> `ReconstructionController@updateStage` (edit)
- forms x14 (one per row, first is form 19): `DELETE /admin/reconstructions/{id}/stages/{stageId}` -> `ReconstructionController@deleteStage` (delete)
- form 46: `POST /admin/reconstructions/1/stages` -> `ReconstructionController@addStage` (action)

### Fields

**Link a record to a reconstruction**

- [x] Record ID (the lost place) (`information_object_id`, number, required) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Reconstruction space (`exhibition_space_id`, select, required, options: `$spaces` = DB::table('ahg_exhibition_space') ->orderBy('name') ->select('id', 'slug', 'name') ->get(); 15 on screen) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Note (optional) (`note`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**The Crystal Palace (demo - Lost Places #1323) #914148 · The Crystal Palace (reco**

- [x] Default montage style (`montage_style`, select, options: `$styleOptions` = $this->styleOptions(); 2 on screen) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] (no label) (`order[]`, number, x14, one per row/form) [hidden until shown by script] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] (no label) (`sort_order`, number, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] (no label) (`caption`, text, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Body / sources (optional) (placeholder only, no label) (`body`, text, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] e.g. 1931 (placeholder only, no label) (`date_display`, text, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] (no label) (`opacity`, number, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] (no label) (`image_url`, hidden, value=/uploads/lost-place-demo/crystal-palace/crystal-palace-brocks-benefit-fireworkks, x14, one per row/form) : carried through on save with the right value - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Caption (`caption`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Body (optional) (`body`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Date label (`date_display`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Opacity (`opacity`, number) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Order (`sort_order`, number) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence image (upload) (`image`, file) : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] or Image URL (`image_url`, url) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 1 #1**

- [x] Date estimate (`date_estimate`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 2 #2**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 3 #3**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 4 #4**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 5 #5**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 6 #6**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 7 #7**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 8 #8**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 9 #9**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 10 #10**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 11 #11**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 12 #12**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 13 #13**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

**Evidence layer: Crystal Palace - evidence 14 #14**

- [x] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal

### Buttons and links

- [x] View public gallery (`/reconstructions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/reconstructions/manage
- [x] Link reconstruction (`POST /exhibition-space/reconstructions/manage`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Remove (`POST /exhibition-space/reconstructions/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Save style (`POST /admin/reconstructions/{id}/style`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Save x14 (`PUT /admin/reconstructions/{id}/stages/{stageId}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Delete x14 (`DELETE /admin/reconstructions/{id}/stages/{stageId}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Save order (`POST /admin/reconstructions/{id}/stages/reorder`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Evidence layer: Crystal Palace - evidence 1 #1 (`data-bs-toggle=collapse data-bs-target=#reconMetaBody-1`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/reconstructions/manage (14 of 14 sections open and close)
- [x] Suggest with AI x14 (`listener:click; script refs .recon-meta-suggest`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/reconstructions/manage (request sent)
- [x] Save evidence metadata x14 (`POST /admin/reconstructions/{id}/stages/{stageId}/metadata`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Item controls x13 (e.g. "Evidence layer: Crystal Palace - evidenc", "Evidence layer: Crystal Palace - evidenc") (`data-bs-toggle=collapse data-bs-target=#reconMetaBody-2`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/reconstructions/manage (14 of 14 sections open and close)
- [x] Add rebuild stage (`POST /admin/reconstructions/{id}/stages`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_reconstruction_link_stages_order_evidence_and_removal
- [x] Play montage (`/reconstructions/1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/reconstructions/manage
- [x] Walk (`/exhibition-space/the-crystal-palace-reconstruction/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibition-space/reconstructions/manage

## S8. Cabinets of Wonder: Museum Treasures Gallery

Route: `GET exhibition-space/{slug}` (`ExhibitionSpaceController@show`)
Checked at: `/exhibition-space/ahg-collection-twin`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/show.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

Forms:

- form 0: `POST /exhibition-space/ahg-collection-twin/sync-ric` -> `ExhibitionSpaceController@syncRic` (action)
- forms x13 (one per row, first is form 1): `POST /exhibition-space/placement/{placementId}/remove` -> `ExhibitionSpacePlacementController@removePlacement` (delete)
- form 14: `POST /exhibition-space/ahg-collection-twin/place` -> `ExhibitionSpacePlacementController@placePlacement` (action)

### Fields

**Add a placement**

- [x] Information object (`information_object_id`, select (searchable), required, options: single/blank literal option only; 1 on screen) (CHECK: empty option list) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_placement_form_saves_shows_and_removes_and_delete_is_blocked_until_then
- [x] Information object (`(no name)`, select-one) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (type to search, a record is offered)
- [x] Units used (`size_units_used`, number) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_placement_form_saves_shows_and_removes_and_delete_is_blocked_until_then
- [x] Starts (`starts_at`, date) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_placement_form_saves_shows_and_removes_and_delete_is_blocked_until_then
- [x] Ends (`ends_at`, date) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_placement_form_saves_shows_and_removes_and_delete_is_blocked_until_then
- [x] Optional notes (placeholder only, no label) (`notes`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_placement_form_saves_shows_and_removes_and_delete_is_blocked_until_then

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Publish to RiC graph (`POST /exhibition-space/{slug}/sync-ric`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_publish_to_ric_links_each_object_once
- [x] [icon fas fa-times] x13 (`POST /exhibition-space/placement/{placementId}/remove`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExhibitionSpacesTickTest::test_placement_form_saves_shows_and_removes_and_delete_is_blocked_until_then
- [x] Place (`POST /exhibition-space/{slug}/place`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_placement_form_saves_shows_and_removes_and_delete_is_blocked_until_then
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Edit (`/exhibition-space/ahg-collection-twin/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Delete (`/exhibition-space/ahg-collection-twin/delete`) : does what it says; result checked (confirmation screen opens for this record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S9. Cabinets of Wonder: Museum Treasures - Accessible tour

Route: `GET exhibition-space/{slug}/accessible-tour` (`ExhibitionSpaceVisitorController@accessibleTour`)
Checked at: `/exhibition-space/ahg-collection-twin/accessible-tour`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/accessible-tour.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Previous (`#ax-prev listener:click; script refs #ax-prev`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Next (`#ax-next listener:click; script refs #ax-next`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Play narration (`#ax-play listener:click; script refs #ax-play`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Stop (`#ax-stop listener:click; script refs #ax-stop`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] High contrast (`#ax-contrast listener:click; script refs #ax-contrast`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Larger text (`#ax-large listener:click; script refs #ax-large`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Play x86 (`listener:click; script refs [data-index] .ax-play-one`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] View full record x86 (`{fallbackPlaceholder}`, e.g. `/3d-more-glb`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S10. Analytics Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/analytics` (`ExhibitionSpaceAnalyticsController@analytics`)
Checked at: `/exhibition-space/ahg-collection-twin/analytics`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/analytics.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Regenerate token (`#sxRegen listener:click; script refs #sxRegen`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (asks first, then sends the request)
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 24 hours (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 7 days (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 30 days (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 90 days (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] All (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S11. exhibition-space/{slug}/book/{placement}

Route: `GET exhibition-space/{slug}/book/{placement}` (`ExhibitionSpaceVisitorController@bookPages`)

Not rendered (no record in heratio_dev to open it with). Fields below come from the Blade source only.

## S12. Digital Twin Builder Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/builder` (`ExhibitionSpaceController@builder`)
Checked at: `/exhibition-space/ahg-collection-twin/builder`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/builder.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

Forms:

- form 0: `POST /exhibition-space/ahg-collection-twin/builder/floorplan` -> `ExhibitionSpaceSurfaceController@uploadFloorplan` (action) [hidden: collapsed#roomSettings]
- form 1: `POST /exhibition-space/ahg-collection-twin/builder/ceiling` -> `ExhibitionSpaceSurfaceController@uploadCeiling` (action) [hidden: collapsed#roomSettings]
- form 2: `POST /exhibition-space/ahg-collection-twin/builder/ceiling-clear` -> `ExhibitionSpaceSurfaceController@clearCeiling` (action) [hidden: collapsed#roomSettings]

### Fields

**Add object**

- [x] Initial size (units) (`(no name)`, select (searchable), options: not traced: built in a shared partial, component or script; 1 on screen) (CHECK: empty option list) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Initial size (units) (`(no name)`, select-one) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Initial size (units) (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Selected object**

- [x] Prop up the far edge (degrees, 0 to 60) (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Display scale (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] or real height (m) (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Size (units) (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 3D orientation (degrees) (`(no name)`, number, x2, one per row/form) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Hang on wall (`(no name)`, select, options: not traced: built in a shared partial, component or script; 5 on screen) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Furniture & fittings 0**

- [x] Your furniture library (`(no name)`, file) (CHECK: input has no name, value is never submitted; JS helper?) : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Your furniture library (`(no name)`, text) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Your furniture library (`(no name)`, textarea) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] - Size: 1.0x (`(no name)`, range, x2, one per row/form) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] - Size: 1.0x (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Floor view Wall view All changes saved**

- [x] 1 unlabelled, unnamed select input(s) (no name, select) [hidden until shown by script] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 3 unlabelled, unnamed number input(s) (no name, number) [hidden until shown by script] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Floorplan**

- [x] (no label) (`floorplan`, file, required) [collapsed section] : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Width m (placeholder only, no label) (`floorplan_width_m`, number) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Height m (placeholder only, no label) (`floorplan_height_m`, number) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Ceiling**

- [x] (no label) (`ceiling`, file, required) [collapsed section] : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Wall painting**

- [x] Apply to (`(no name)`, select, options: not traced: built in a shared partial, component or script; 5 on screen) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Apply to (`(no name)`, file) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Apply to (`(no name)`, color) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Floor image**

- [x] 1 unlabelled, unnamed file input(s) (no name, file) [collapsed section] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Grout grid on floor image (`(no name)`, checkbox) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 2 unlabelled, unnamed number input(s) (no name, number) [collapsed section] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Photoreal capture**

- [x] 360 / Matterport embed URL (optional) (`(no name)`, file) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 360 / Matterport embed URL (optional) (`(no name)`, number) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 360 / Matterport embed URL (optional) (`(no name)`, url) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Room size (m)**

- [x] W (placeholder only, no label) (`(no name)`, number) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] D (placeholder only, no label) (`(no name)`, number) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] H (placeholder only, no label) (`(no name)`, number) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Share & interoperability**

- [x] Embed this walkthrough (`(no name)`, textarea, read-only) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : R shows the stored value (read-only on this form) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Borrow from a partner**

- [x] Partner (`(no name)`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Partner (`(no name)`, text, x2, one per row/form) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Guided tour (audio)**

- [x] Tour name - edit to rename the selected tour (`(no name)`, select, options: not traced: built in a shared partial, component or script; 4 on screen, x2, one per row/form) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Tour name - edit to rename the selected tour (`(no name)`, text) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Show objects from (`(no name)`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Route mode: click objects on the plan to add stops in order (`(no name)`, checkbox) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Tour name - edit to rename the selected tour (`(no name)`, textarea, x10, one per row/form) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 10 unlabelled, unnamed number input(s) (no name, number) [collapsed section] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] 10 unlabelled, unnamed file input(s) (no name, file) [collapsed section] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Simulate live data (`#simLiveBtn listener:click; script refs #simLiveBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] AI recommendations (`#genRecBtn listener:click; script refs #genRecBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Refresh (`#recRefresh listener:click; script refs #recRefresh`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Add to this room x28 (`listener:click; script refs .addrec`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Item links x13 (e.g. "Plush Toy (Gaussian-splat capture)", "Sneaker (Gaussian-splat capture)") (`href=# listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Remove from twin x13 (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Item controls x6 (e.g. "Rotate left", "Rotate right") (`listener:click; script refs [data-act] data-act=rotL`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Spot off (`#spotBtn listener:click; script refs #spotBtn [data-act] data-act=spot`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Case (`#caseBtn listener:click; script refs #caseBtn [data-act] data-act=case`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] On floor (`#floorBtn listener:click; script refs #floorBtn [data-act] data-act=floor`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] New tour (`#gtNewTourBtn listener:click; script refs #gtNewTourBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Lay flat (`#flatBtn listener:click; script refs #flatBtn [data-act] data-act=flat`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Auto (reset) (`#tiltAuto listener:click; script refs #tiltAuto`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Set spot (`#viewSpotBtn listener:click; script refs #viewSpotBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Preview (`#gtPreviewBtn listener:click; script refs #gtPreviewBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Clear viewing spot (back to automatic) (`#viewSpotClear listener:click; script refs #viewSpotClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Remove from twin (`#btnRemove listener:click; script refs #btnRemove`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_object_settings_save_and_reload; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Clear colour (`#wcClear listener:click; script refs #wcClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Item controls x7 (e.g. "Bench", "Pedestal") (`listener:click; script refs [data-furn]`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Item controls x5 (e.g. "Display case", "Table") (`listener:click; script refs [data-furn] data-furn=case`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Upload to library (`#faUpload listener:click; script refs #faUpload`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Add wall (`#wallAdd listener:click; script refs #wallAdd`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Fetch objects (`#peerFetchBtn listener:click; script refs #peerFetchBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Royal Chair (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Royal Couch (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] × x2 (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Add pole (`#furnAddPole listener:click; script refs #furnAddPole`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_furniture_and_library; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Floor view (`#modeFloor listener:click; script refs #modeFloor`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wall view (`#modeWall listener:click; script refs #modeWall`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Apply colour (`#wcApply listener:click; script refs #wcApply`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Add to tour (`#gtAddBtn listener:click; script refs #gtAddBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Add window (`#wvAddWin listener:click; script refs #wvAddWin`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Remove window (`#winEditDel listener:click; script refs #winEditDel`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Done (`#winEditClose listener:click; script refs #winEditClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Save scale & embed (`#scMeta listener:click; script refs #scMeta`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Room & scene settings (`data-bs-toggle=collapse data-bs-target=#roomSettings`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Upload floorplan (`POST /exhibition-space/{slug}/builder/floorplan`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Upload painted ceiling (`POST /exhibition-space/{slug}/builder/ceiling`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Clear ceiling (`POST /exhibition-space/{slug}/builder/ceiling-clear`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Upload painting (`#wpUpload listener:click; script refs #wpUpload`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Upload floor image (`#flUpload listener:click; script refs #flUpload`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Upload scan shell (`#scUpload listener:click; script refs #scUpload`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Clear painting (`#wpClear listener:click; script refs #wpClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Clear floor image (`#flClear listener:click; script refs #flClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Clear scan shell (`#scClear listener:click; script refs #scClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Item controls x12 (e.g. "Gallery white", "Warm stone") (`listener:click; script refs [data-color] .wc-swatch`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Save room size (`#rdSave listener:click; script refs #rdSave`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_builder_room_surfaces_save_and_clear; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] <iframe src="http://192.168.0.112:8090/exhibition-space/ahg-collection-twin/walkthrough" width="100% (`onclick=this.select() #embedSnippet onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Copy embed code (`onclick=if(navigator.clipboard){navigator.clipboard.writeText(document.getElem onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Delete this tour (`#gtDelTourBtn listener:click; script refs #gtDelTourBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] ↑ x10 (`script refs [data-up]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] ↓ x10 (`script refs [data-down]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] × x10 (`script refs [data-del]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] AI draft narration x10 (`script refs [data-ai]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] ↑ x4 (`script refs [data-rup]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] ↓ x4 (`script refs [data-rdown]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Save tours (`#gtSaveBtn listener:click; script refs #gtSaveBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - test: ExhibitionSpacesTickTest::test_guided_tours_save_reload_and_audio; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] IIIF manifest (`/exhibition-space/ahg-collection-twin/manifest.json`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: ExhibitionSpacesTickTest::test_exports_lookups_and_visitor_pages_return_the_placed_objects
- [x] 3D scene (JSON) (`/exhibition-space/ahg-collection-twin/scene.json`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: ExhibitionSpacesTickTest::test_exports_lookups_and_visitor_pages_return_the_placed_objects
- [x] Linked data (JSON-LD) (`/exhibition-space/ahg-collection-twin/exhibition.jsonld`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: ExhibitionSpacesTickTest::test_exports_lookups_and_visitor_pages_return_the_placed_objects

## S13. Catalogue Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/catalogue` (`ExhibitionSpaceController@catalogue`)
Checked at: `/exhibition-space/ahg-collection-twin/catalogue`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/catalogue.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_catalogue-entry.blade.php`

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Print / Save as PDF (`#cat-print listener:click; script refs #cat-print`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Edge:0 (`href=#cat-section-edge:0`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section)
- [x] Edge:3 (`href=#cat-section-edge:3`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section)
- [x] Edge:1 (`href=#cat-section-edge:1`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section)
- [x] Edge:2 (`href=#cat-section-edge:2`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section)
- [x] Catalogue (`href=#cat-section-_general in-page anchor #cat-section-_general`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section)
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Back to exhibition (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] View full record x13 (`{fallbackPlaceholder}`, e.g. `/adrianna-geo-1rbg5ysi00c-unsplash`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S14. Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/companion` (`ExhibitionSpaceVisitorController@companion`)
Checked at: `/exhibition-space/ahg-collection-twin/companion`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/companion.blade.php`

### Fields

**(no section heading)**

- [x] Ask the docent a question (`(no name)`, text) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

### Buttons and links

- [x] What is this exhibition about? (`script refs [data-q] .chip`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Tell me about "Understream Figure" (`script refs [data-q] .chip`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Where can I find "Shadow Stalker"? (`script refs [data-q] .chip`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Which pieces should I not miss? (`script refs [data-q] .chip`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] [icon bi bi-send] (`#askBtn listener:click; script refs #askBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Ask about this x86 (`listener:click; script refs [data-title] .ask-about`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Full record x86 (`{fallbackPlaceholder}`, e.g. `/3d-more-glb`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open the 3D walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S15. Delete exhibition space

Route: `GET exhibition-space/{slug}/delete` (`ExhibitionSpaceController@confirmDelete`)
Checked at: `/exhibition-space/ahg-collection-twin/delete`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/delete.blade.php`

### Buttons and links

- [x] Back to space (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S16. Edit Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/edit` (`ExhibitionSpaceController@edit`)
Checked at: `/exhibition-space/ahg-collection-twin/edit`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/edit.blade.php`

Forms:

- form 0: `POST /exhibition-space/ahg-collection-twin/edit` -> `ExhibitionSpaceController@update` (edit)

### Fields

**(no section heading)**

- [x] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Type (`space_type`, select, options: hardcoded class constant (`ExhibitionSpaceService::SPACE_TYPES`); 5 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Building (`building`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Floor (`floor`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Capacity (`capacity_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Unit (`capacity_unit`, select, options: hardcoded class constant (`ExhibitionSpaceService::CAPACITY_UNITS`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Lighting target (lux) (`lighting_lux_target`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Room width (m) (`room_w`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Room depth (m) (`room_d`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Room height (m) (`room_h`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Building ID (`building_id`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Room order (`building_seq`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears

### Buttons and links

- [x] Save changes (`POST /exhibition-space/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_space_edit_reloads_keeps_changes_and_clears
- [x] Cancel (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S17. Conservation forecast Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/forecast` (`ExhibitionSpaceAnalyticsController@forecast`)
Checked at: `/exhibition-space/ahg-collection-twin/forecast`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/forecast.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Fields

**Conservation time machine drag time; rooms shade by conservation status**

- [x] 1 unlabelled, unnamed range input(s) (no name, range) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the result changes)

**What-if simulator**

- [x] Light level (lux) (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the result changes)
- [x] Display hours/day (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the result changes)
- [x] Lux target (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the result changes)

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S18. Live openings Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/openings` (`ExhibitionEventController@index`)
Checked at: `/exhibition-space/ahg-collection-twin/openings`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/openings.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

Forms:

- form 0: `POST /exhibition-space/ahg-collection-twin/openings` -> `ExhibitionEventController@store` (action)
- form 1: `POST /exhibition-space/ahg-collection-twin/openings/2/status` -> `ExhibitionEventController@updateStatus` (action)
- form 2: `POST /exhibition-space/ahg-collection-twin/openings/2/delete` -> `ExhibitionEventController@destroy` (delete)

### Fields

**Schedule an opening**

- [x] Title (`title`, text, required) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Host / docent name (`host_name`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Starts at (`starts_at`, datetime-local, required) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Duration (min) (`duration_minutes`, number, required) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Capacity (seats) (`capacity`, number, required) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Ticket price (`price`, number) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Currency (`currency`, text) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Description (`description`, textarea) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete

**Scheduled openings**

- [x] (no label) (`status`, select, options: hardcoded class constant (`ExhibitionEventService::STATUSES`); 4 on screen) : C saved by this form | R shown after save - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Schedule opening (`POST /exhibition-space/{slug}/openings`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Set (`POST /exhibition-space/{slug}/openings/{eventId}/status`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] [icon fas fa-trash] (`POST /exhibition-space/{slug}/openings/{eventId}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExhibitionSpacesTickTest::test_openings_schedule_status_tickets_and_delete
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Row links (`/exhibition-space/opening/gtrv5zbqcke9tlbafqhb`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S19. Building Plan Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/plan` (`ExhibitionSpaceController@plan`)
Checked at: `/exhibition-space/ahg-collection-twin/plan`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/plan.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

Forms:

- form 0: `POST /exhibition-space/ahg-collection-twin/plan/image` -> `ExhibitionSpacePlanController@uploadBuildingPlan` (action)
- form 1: `POST /exhibition-space/ahg-collection-twin/plan/image-clear` -> `ExhibitionSpacePlanController@clearBuildingPlan` (action)

### Fields

**(no section heading)**

- [x] title: Show only rooms on one floor (`(no name)`, select, options: not traced: built in a shared partial, component or script; 6 on screen) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] fill gaps (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (walls move to meet the next room; nothing moves without the tick)

**Blueprint**

- [x] (no label) (`plan_image`, file, required) : C uploaded and shown on the record - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control

**Selected room**

- [x] Rotation (degrees) (`(no name)`, select, options: not traced: built in a shared partial, component or script; 0 on screen) (CHECK: empty option list) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Rotation (degrees) (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Windows**

- [x] 1 unlabelled, unnamed select input(s) (no name, select) [hidden until shown by script] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Pos (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Width (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Sill (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Ht (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Corridor objects**

- [x] 1 unlabelled, unnamed select (searchable) input(s) (no name, select (searchable)) (CHECK: empty option list) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Search an object to add… (placeholder only, no label) (`(no name)`, select-one) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

**Stairs**

- [x] from The Benson Family (ground) Helmets over Time (ground) Artificial Intelligence: Machines That Dream (ground) Open Ro (`(no name)`, select, options: not traced: built in a shared partial, component or script; 12 on screen, x3, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] to The Benson Family (ground) Helmets over Time (ground) Artificial Intelligence: Machines That Dream (ground) Open Road (`(no name)`, select, options: not traced: built in a shared partial, component or script; 12 on screen) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] width (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] len (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] len2 (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] rot (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

### Buttons and links

- [x] Add room (`#addRoomBtn listener:click; script refs #addRoomBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Join corners (`#joinBtn listener:click; script refs #joinBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Undo move (`#undoBtn listener:click; script refs #undoBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Unlock floor (`#lockFloorBtn listener:click; script refs #lockFloorBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Upload blueprint (`POST /exhibition-space/{slug}/plan/image`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control
- [x] Adjust blueprint (`#planAdjustBtn listener:click; script refs #planAdjustBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (drag saves the new position; test picture, the stored one is missing on dev)
- [x] Clear blueprint (`POST /exhibition-space/{slug}/plan/image-clear`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control
- [x] Edit room details (`href=# #roomEditLink script refs #roomEditLink`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Item controls x5 (e.g. "Front", "Back") (`#roomFront listener:click; script refs #roomFront`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Edit room shape (`#shapeEdit listener:click; script refs #shapeEdit`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Reset to rectangle (`#shapeReset listener:click; script refs #shapeReset`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Ungroup from suite (`#ungroupBtn listener:click; script refs #ungroupBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Delete room (`#deleteRoomBtn listener:click; script refs #deleteRoomBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Top (`listener:click; script refs [data-door] data-door=north`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Bottom (`listener:click; script refs [data-door] data-door=south`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Left (`listener:click; script refs [data-door] data-door=west`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Right (`listener:click; script refs [data-door] data-door=east`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Add (`#winAdd listener:click; script refs #winAdd`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Add staircase (`#stairAdd listener:click; script refs #stairAdd`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] × (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSpacesTickTest::test_building_plan_saves_every_control; live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S20. 3D Walkthrough Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/walkthrough` (`ExhibitionSpaceVisitorController@walkthrough`)
Checked at: `/exhibition-space/ahg-collection-twin/walkthrough`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/walkthrough.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Fields

**Virtual gallery Click to enter. Move: W A S D. Look: mouse. Select: click an obj**

- [x] Ask about this exhibition… (placeholder only, no label) (`(no name)`, text) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the guide answers)
- [x] Guided tour (`(no name)`, select, options: not traced: built in a shared partial, component or script; 4 on screen, x2, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (4 tours offered, the chosen one starts)
- [x] Your name (placeholder only, no label) (`(no name)`, text) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the new name is sent to other visitors)
- [x] Say something to the tour (placeholder only, no label) (`(no name)`, text) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (shown in the tour banner)
- [x] Narration voice (`(no name)`, select, options: not traced: built in a shared partial, component or script; 1 on screen) (CHECK: empty option list) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the browser's voices are listed)
- [x] Ask about this, or “take me to…” (placeholder only, no label) (`(no name)`, text) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the guide answers)

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walk forward (`script refs [data-z] .u`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (touch screen: moves forward)
- [x] Step left (`script refs [data-x] .l`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (touch screen: steps left)
- [x] Step right (`script refs [data-x] .r`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (touch screen: steps right)
- [x] Walk back (`script refs [data-z] .d`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (touch screen: moves back)
- [x] Silence alarm (`#wtAlarmOff script refs #wtAlarmOff`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14, localhost:8090: steal mode and a click on an object start the alarm; Silence alarm stops it at once
- [x] Item controls x11 (e.g. "Controls", "Building map") (`#roomHelpBtn script refs #roomHelpBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (each opens its panel or switches its mode)
- [x] Play guided tour (`#wtTourPlayBtn script refs #wtTourPlayBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (tour starts)
- [x] 360 (`#wt360Btn script refs #wt360Btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (view opens; test address, no room on dev has one)
- [x] Ask the docent (`#wtRoomDocentBtn script refs #wtRoomDocentBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (panel opens)
- [x] Close 360 view (`#wt360Close script refs #wt360Close`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (view closes)
- [x] Feedback (`/feedback/general`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (opens in a new tab)
- [x] Close (`#wtRoomDocentClose script refs #wtRoomDocentClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (panel closes)
- [x] Close (`#wtPeopleClose script refs #wtPeopleClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (panel closes)
- [x] Close (`#wtMiniClose script refs #wtMiniClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (map closes)
- [x] Ask (`#wtRoomAskBtn script refs #wtRoomAskBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the guide answers)
- [x] Ask (`#wtAskBtn script refs #wtAskBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the guide answers)
- [x] Show/hide narration text (`#wtTourTextBtn script refs #wtTourTextBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (text hides)
- [x] Previous stop (`#wtTourPrevBtn script refs #wtTourPrevBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (goes back a stop)
- [x] Walk (`#wtTourWalkBtn script refs #wtTourWalkBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (tour lets go so you can walk)
- [x] [icon fas fa-stop] (`#wtTourStopBtn script refs #wtTourStopBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (tour stops)
- [x] Next (`#wtTourNextBtn script refs #wtTourNextBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (goes to the next stop)
- [x] Start guided tour (`#wtTourQuickBtn script refs #wtTourQuickBtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the chosen tour starts)
- [x] Follow the docent (`#wtFollowBtn script refs #wtFollowBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (you move to the docent; a second click stops)
- [x] Start guided tour (`#wtTourBtn script refs #wtTourBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (you lead a tour; it becomes Stop tour)
- [x] Close (`#inlayClose script refs #inlayClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (panel closes)
- [x] Open the book (`#inlayBook script refs #inlayBook`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (book opens; test pages)
- [x] View full record V (`href=# #inlayRec script refs #inlayRec`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (record opens over the gallery)
- [x] Open in new tab (`href=# #recOpenTab script refs #recOpenTab`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (links to the record in a new tab)
- [x] View in 3D (`href=# #inlaySplat script refs #inlaySplat`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (links to the 3D capture in a new tab)
- [x] Close the book (`#bkClose script refs #bkClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (book closes; test pages)
- [x] Previous page (`#bkPrev script refs #bkPrev .bk-nav`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (page 1 of 5; test pages)
- [x] Next page (`#bkNext script refs #bkNext .bk-nav`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (page 2 of 5; test pages)
- [x] This page's record (`href=# #bkPageRec script refs #bkPageRec`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (links to the page's record; test pages)
- [x] The whole book (`href=# #bkBookRec script refs #bkBookRec`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (links to the book's record; test pages)
- [x] Back to gallery (`#recClose script refs #recClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (back to the gallery)
- [x] Item controls x109 (e.g. "1Dr Aurelius Benson -bust", "2The Benson Children") (`button`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (walks to the object and opens it)
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Edit in Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S21. exhibition-space/{slug}/walkthrough-webgpu

Route: `GET exhibition-space/{slug}/walkthrough-webgpu` (`ExhibitionSpaceVisitorController@walkthroughWebgpu`)
Checked at: `/exhibition-space/ahg-collection-twin/walkthrough-webgpu`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/walkthrough-webgpu.blade.php`

### Buttons and links

- [x] Back to the live walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S22. Wayfinding Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/wayfinding` (`ExhibitionSpaceController@wayfinding`)
Checked at: `/exhibition-space/ahg-collection-twin/wayfinding`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/wayfinding.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Fields

**Directory**

- [x] Filter objects (`(no name)`, search) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (109 objects, 25 for "take me to benson", all again when cleared)

### Buttons and links

- [x] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Walk through this space (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Back to the space (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] View in the walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin
- [x] Record x86 (`{fallbackPlaceholder}`, e.g. `/3d-more-glb`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin

## S23. New Exhibition

Route: `GET exhibition/add` (`ExhibitionController@add`)
Checked at: `/exhibition/add`

Views: `packages/ahg-exhibition/resources/views/add.blade.php`, `packages/ahg-exhibition/resources/views/_form-fields.blade.php`

Forms:

- form 0: `POST /exhibition/add` -> `ExhibitionController@add` (create)

### Fields

**Basic Information**

- [x] Title (`title`, text, required) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Subtitle (`subtitle`, text) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Exhibition Type (`exhibition_type`, select, options: `$types` = $this->service->getTypes(); 10 on screen) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Project Code (`project_code`, text) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Theme (`theme`, text) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Description (`description`, textarea) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it

**Dates**

- [x] Opening Date (`opening_date`, date) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Closing Date (`closing_date`, date) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it

**Venue & Team**

- [x] Venue Name (`venue_name`, text) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Curator (`curator_name`, text) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Designer (`designer_name`, text) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Organized By (`organized_by`, text) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it

**Status & Budget**

- [x] Status (`status`, select, options: `$statuses` = $this->service->getStatuses(); 9 on screen) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Budget Amount (`budget_amount`, number) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Currency (`budget_currency`, select, options: `$currencies` = $this->service->getCurrencies(); 18 on screen) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Expected Visitors (`expected_visitors`, number) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Admission Fee (`admission_fee`, number) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it
- [x] Free Admission (`is_free_admission`, checkbox) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it

**Notes**

- [x] Internal Notes (`notes`, textarea) : C saved on create | R shown on record page - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `venue_id` (select, `_form-fields.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExhibitionCrudTickTest::test_venues_screen_adds_and_edits_and_the_exhibition_picker_offers_them

### Buttons and links

- [x] Cancel (`/exhibition`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, /exhibition/add
- [x] Create Exhibition (`POST /exhibition/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it

## S24. Exhibition Dashboard

Route: `GET exhibition/dashboard` (`ExhibitionController@dashboard`)
Checked at: `/exhibition/dashboard`

Same screen as S1 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/exhibition/dashboard` opens the same screen as S1 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user), :8090, /exhibition/dashboard

## S25. The Complete Journey

Route: `GET exhibition/{exhibitionId}/storyline/{storylineId}` (`ExhibitionController@storyline`)
Checked at: `/exhibition/3/storyline/2`

Views: `packages/ahg-exhibition/resources/views/storyline.blade.php`

Forms:

- forms x4 (one per row, first is form 0): `POST /exhibition/{exhibitionId}/storyline/{storylineId}/stops/{stopId}/delete` -> `ExhibitionController@deleteStorylineStop` (delete)
- form 4: `POST /exhibition/3/storyline/2/stops` -> `ExhibitionController@storeStorylineStop` (action) [hidden: modal#addStopModal]
- form 5 #editStopForm: `POST (none: posts to self)` (action) [hidden: modal#editStopModal]

### Fields

**Add Stop**

- [x] Object (`exhibition_object_id`, select, required, options: `$objects` = $this->service->get($exhibitionId, true)->objects ?? collect(); 11 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Stop Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Narrative Content (`narrative_text`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Duration (seconds) (`audio_duration_seconds`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Stop Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete

**Edit Stop**

- [x] Object (`exhibition_object_id`, select, required, options: `$objects` = $this->service->get($exhibitionId, true)->objects ?? collect(); 10 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Stop Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Narrative Content (`narrative_text`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Duration (seconds) (`audio_duration_seconds`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Stop Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete

### Buttons and links

- [x] Add Stop (`data-bs-toggle=modal data-bs-target=#addStopModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3 (dialog opens and closes)
- [x] Edit (`data-bs-toggle=modal data-bs-target=#editStopModal data-action=http://192.168.0.112:8090/exhibition/3/storyline/2/stops/4`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3 (dialog opens and closes)
- [x] Edit (`data-bs-toggle=modal data-bs-target=#editStopModal data-action=http://192.168.0.112:8090/exhibition/3/storyline/2/stops/5`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3 (dialog opens and closes)
- [x] Edit (`data-bs-toggle=modal data-bs-target=#editStopModal data-action=http://192.168.0.112:8090/exhibition/3/storyline/2/stops/6`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3 (dialog opens and closes)
- [x] Edit (`data-bs-toggle=modal data-bs-target=#editStopModal data-action=http://192.168.0.112:8090/exhibition/3/storyline/2/stops/7`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3 (dialog opens and closes)
- [x] Delete x4 (`POST /exhibition/{exhibitionId}/storyline/{storylineId}/stops/{stopId}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3 (dialog or form closes)
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3 (dialog or form closes)
- [x] Add Stop (`POST /exhibition/{exhibitionId}/storyline/{storylineId}/stops`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Title of object (`/title-of-object`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3
- [x] Mobrey Family Archive (`/mobrey-family-archive`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3
- [x] Engelbrecht Family Bible (`/engelbrecht-family-bible`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3
- [x] Bernardth Papenvoes - Rosa se man (`/bernardth-papenvoes-rosa-se-man`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3
- [x] Back to Storylines (`/exhibition/3/storylines`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3
- [x] Pagination / breadcrumb links x3 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, storyline 2 of exhibition 3

## S26. Campus Collection Highlights

Route: `GET exhibition/{id}` (`ExhibitionController@show`)
Checked at: `/exhibition/8`

Views: `packages/ahg-exhibition/resources/views/show.blade.php`

Forms:

- form 0: `POST /exhibition/8/media` -> `ExhibitionController@storeMedia` (action) [hidden: collapsed#addImageForm]

### Fields

**Installation images (0) Add image**

- [x] Image (`image`, file, required) [collapsed section] : C uploaded and shown on the record - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes
- [x] Use (`usage_type`, select, options: `$mediaUsages` = $this->media()->getMediaUsages(); 6 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes
- [x] Title (`title`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes
- [x] Photo credit (`credits`, text) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes
- [x] Caption (`caption`, textarea) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes
- [x] Section (`section_id`, select, options: `$sections` = $this->service->getSections($id); 3 on screen) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes
- [x] Main image for this exhibition (`is_primary`, checkbox) [collapsed section] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes

**Change Status**

- [x] Reason (optional) (`(no name)`, textarea) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: ExhibitionSubPagesTickTest::test_change_status_moves_along_the_workflow_and_refuses_a_jump; live check 2026-12-14 (dev check user), :8090, exhibition 8

### Buttons and links

- [x] More (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (opens and closes)
- [x] Change Status (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (opens and closes)
- [x] Closing (`href=# listener:click; script refs [data-status] [data-label] .exhibition-transition`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSubPagesTickTest::test_change_status_moves_along_the_workflow_and_refuses_a_jump; live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Add image (`data-bs-toggle=collapse data-bs-target=#addImageForm`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (opens and closes)
- [x] Upload (`POST /exhibition/{id}/media`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_installation_image_upload_shows_streams_and_deletes
- [x] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Confirm (`#exhibitionConfirmStatus listener:click; script refs #exhibitionConfirmStatus`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: ExhibitionSubPagesTickTest::test_change_status_moves_along_the_workflow_and_refuses_a_jump; live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Edit (`/exhibition/8/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Manage Objects (`/exhibition/8/objects`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Manage Sections (`/exhibition/8/sections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Storylines (`/exhibition/8/storylines`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Events (`/exhibition/8/events`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Checklists (`/exhibition/8/checklists`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Object List Report (`/exhibition/8/object-list`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Mineral Current (`/mineral-current`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Silent Dialogue (`/silent-dialogue`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Beyond the Horizon (`/beyond-the-horizon`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Open Road: A Gallery of Motorcars (`/collection-cars`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] In Search of Peace (`/collection-peace`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Manage (`/exhibition/8/sections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] All (0) (`/exhibition/8/events`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Open (`/exhibition/8/checklists`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Object List (`/exhibition/8/object-list`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Export Objects (CSV) (`/exhibition/8/object-list/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: ExhibitionSubPagesTickTest::test_object_list_report_csv_and_picker
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, exhibition 8

## S27. Exhibition Checklists

Route: `GET exhibition/{id}/checklists` (`ExhibitionController@checklists`)
Checked at: `/exhibition/8/checklists`

Views: `packages/ahg-exhibition/resources/views/checklists.blade.php`

Forms:

- forms x4 (one per row, first is form 0): `POST /exhibition/{id}/checklists` -> `ExhibitionController@storeChecklist` (action)
- forms x8 (one per row, first is form 4): `POST /exhibition/{id}/checklists/items/{itemId}/complete` -> `ExhibitionController@completeChecklistItem` (action)
- form 12 #addItemForm: `POST (none: posts to self)` (action) [hidden: modal#addItemModal]

### Fields

**(no section heading)**

- [x] (no label) (`template_id`, hidden, value=3, x4, one per row/form) : carried through on save with the right value - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed

**Standard Planning Checklist Planning 0% 0/8 complete**

- [x] Mark complete (`(no name)`, checkbox, x8, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed

**Add Checklist Item**

- [x] Checklist (`(no name)`, text, read-only) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : R shows the stored value (read-only on this form) - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Task Name (`name`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Category (`category`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Notes (`description`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Required (`is_required`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed

### Buttons and links

- [x] Create Checklist (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (menu opens and closes)
- [x] Standard Closing Checklist 11 items (`POST /exhibition/{id}/checklists`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Standard Installation Checklist 11 items (`POST /exhibition/{id}/checklists`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Standard Opening Checklist 6 items (`POST /exhibition/{id}/checklists`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Standard Planning Checklist 8 items (`POST /exhibition/{id}/checklists`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Add Item (`data-bs-toggle=modal data-bs-target=#addItemModal data-action=http://192.168.0.112:8090/exhibition/8/checklists/13/items`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Add Item (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_checklists_from_templates_items_added_and_completed
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, exhibition 8

## S28. Edit Exhibition

Route: `GET exhibition/{id}/edit` (`ExhibitionController@edit`)
Checked at: `/exhibition/8/edit`

Views: `packages/ahg-exhibition/resources/views/edit.blade.php`, `packages/ahg-exhibition/resources/views/_form-fields.blade.php`

Forms:

- form 0: `POST /exhibition/8/edit` -> `ExhibitionController@edit` (edit)

### Fields

**Basic Information**

- [x] Title (`title`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Subtitle (`subtitle`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Exhibition Type (`exhibition_type`, select, options: `$types` = $this->service->getTypes(); 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Project Code (`project_code`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Theme (`theme`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears

**Dates**

- [x] Opening Date (`opening_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Closing Date (`closing_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears

**Venue & Team**

- [x] Venue Name (`venue_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Curator (`curator_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Designer (`designer_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Organized By (`organized_by`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears

**Status & Budget**

- [x] Status (`status`, select, options: `$statuses` = $this->service->getStatuses(); 9 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Budget Amount (`budget_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Currency (`budget_currency`, select, options: `$currencies` = $this->service->getCurrencies(); 18 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Expected Visitors (`expected_visitors`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Admission Fee (`admission_fee`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Free Admission (`is_free_admission`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears

**Notes**

- [x] Internal Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `venue_id` (select, `_form-fields.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ExhibitionCrudTickTest::test_venues_screen_adds_and_edits_and_the_exhibition_picker_offers_them

### Buttons and links

- [x] Save Changes (`POST /exhibition/{id}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionCrudTickTest::test_add_saves_every_field_and_the_record_page_shows_it; ExhibitionCrudTickTest::test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears
- [x] Cancel (`/exhibition/8`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, exhibition 8

## S29. Exhibition Events

Route: `GET exhibition/{id}/events` (`ExhibitionController@events`)
Checked at: `/exhibition/8/events`

Views: `packages/ahg-exhibition/resources/views/events.blade.php`

Forms:

- form 0: `POST /exhibition/8/events` -> `ExhibitionController@storeEvent` (action) [hidden: modal#addEventModal]
- form 1 #editEventForm: `POST (none: posts to self)` (action) [hidden: modal#editEventModal]

### Fields

**Add Event**

- [x] Event Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Event Type (`event_type`, select, required, options: `($eventTypes ?? [])`; 11 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Date (`event_date`, date, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Start Time (`start_time`, time) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] End Time (`end_time`, time) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Location (`location_notes`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Presenter (`presenter_name`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Capacity (`max_attendees`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Registration (`requires_registration`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Free Event (`is_free`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Ticket Price (`ticket_price`, number) [in dialoghidden until shown by script] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete

**Edit Event**

- [x] Event Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Event Type (`event_type`, select, required, options: `($eventTypes ?? [])`; 11 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Date (`event_date`, date, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Start Time (`start_time`, time) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] End Time (`end_time`, time) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Location (`location_notes`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Presenter (`presenter_name`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Capacity (`max_attendees`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Registration (`requires_registration`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Free Event (`is_free`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Ticket Price (`ticket_price`, number) [in dialoghidden until shown by script] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete

### Buttons and links

- [x] Add Event (`data-bs-toggle=modal data-bs-target=#addEventModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] All (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Upcoming (`/?filter=upcoming`) : does what it says; result checked (opens the right page/record) - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Past (`/?filter=past`) : does what it says; result checked (opens the right page/record) - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Schedule First Event (`data-bs-toggle=modal data-bs-target=#addEventModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Add Event (`POST /exhibition/{id}/events`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_events_add_show_filter_edit_clear_and_delete
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, exhibition 8

## S30. Exhibition Object List

Route: `GET exhibition/{id}/object-list` (`ExhibitionController@objectList`)
Checked at: `/exhibition/8/object-list`

Views: `packages/ahg-exhibition/resources/views/object-list.blade.php`

### Buttons and links

- [x] Print (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (print dialog called)
- [x] Export CSV (`/exhibition/8/object-list/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: ExhibitionSubPagesTickTest::test_object_list_report_csv_and_picker
- [x] Row links x5 (`{fallbackPlaceholder}`, e.g. `/beyond-the-horizon`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, exhibition 8

## S31. Exhibition Objects

Route: `GET exhibition/{id}/objects` (`ExhibitionController@objects`)
Checked at: `/exhibition/8/objects`

Views: `packages/ahg-exhibition/resources/views/objects.blade.php`

Forms:

- forms x5 (one per row, first is form 0): `POST /exhibition/{id}/objects/{objectId}/remove` -> `ExhibitionController@removeObject` (delete)
- form 5: `POST /label/batch-print` -> `LabelController@batchPrint` (action)
- form 6: `POST /exhibition/8/objects` -> `ExhibitionController@storeObject` (action) [hidden: modal#addObjectModal]
- form 7 #editObjectForm: `POST (none: posts to self)` (action) [hidden: modal#editObjectModal]

### Fields

**Actions**

- [x] (no label) (`slugs[]`, hidden, value=mineral-current, x5, one per row/form) : carried through on save with the right value - test: ExhibitionSpacesTickTest::test_exhibition_objects_page_prints_a_qr_label_per_object
- [x] (no label) (`show_qr`, hidden, value=1) : carried through on save with the right value - test: ExhibitionSpacesTickTest::test_exhibition_objects_page_prints_a_qr_label_per_object

**Add Object to Exhibition**

- [x] (no label) (`_form`, hidden, value=add_object) : carried through on save with the right value - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Search Objects (fills hidden `_form`, autocomplete) [in dialog] : C saved by this form | R shown after save - live check 2026-12-14 (dev check user), :8090, exhibition 8 (typing Benson offers 5 records)
- [x] Search Objects (`information_object_id`, hidden, value="") : carried through on save with the right value - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Section (`section_id`, select, options: `$sectionOptions`; 3 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Display Location (`display_position`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Display Notes (`installation_notes`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Insurance Value (`insurance_value`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Requires loan from another institution (`requires_loan`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Lender Institution (`lender_institution`, text) [in dialoghidden until shown by script] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear

**Edit Object Placement**

- [x] Section (`section_id`, select, options: `$sectionOptions`; 3 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Status (`status`, select, options: `($objectStatuses ?? [])`; 6 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Status change note (`status_notes`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Display Location (`display_position`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Display Notes (`installation_notes`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Display Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Insurance Value (`insurance_value`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Requires loan from another institution (`requires_loan`, hidden, value=0) : carried through on save with the right value - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Requires loan from another institution (`requires_loan`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Lender Institution (`lender_institution`, text) [in dialoghidden until shown by script] : C saved by this form | R shown after save - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear

### Buttons and links

- [x] Add Object (`data-bs-toggle=modal data-bs-target=#addObjectModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] All (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Room 1: Portraits (`/?section=8`) : does what it says; result checked (opens the right page/record) - test: ExhibitionCrudTickTest::test_section_buttons_filter_the_objects_table
- [x] Room 2: Landscapes (`/?section=9`) : does what it says; result checked (opens the right page/record) - test: ExhibitionCrudTickTest::test_section_buttons_filter_the_objects_table
- [x] Item controls x5 (e.g. "Edit", "Edit") (`data-bs-toggle=modal data-bs-target=#editObjectModal data-action=http://192.168.0.112:8090/exhibition/8/objects/16`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] Remove x5 (`POST /exhibition/{id}/objects/{objectId}/remove`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Print object labels with QR (5) (`POST /label/batch-print`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSpacesTickTest::test_exhibition_objects_page_prints_a_qr_label_per_object
- [x] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Add Object (`POST /exhibition/{id}/objects`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Row links x5 (`{fallbackPlaceholder}`, e.g. `/beyond-the-horizon`) : each opens the right record; result checked (opens the right page/record) - test: ExhibitionCrudTickTest::test_object_placement_details_save_show_reload_keep_and_clear
- [x] Generate Object List (`/exhibition/8/object-list`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Manage Sections (`/exhibition/8/sections`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, exhibition 8

## S32. Exhibition Sections

Route: `GET exhibition/{id}/sections` (`ExhibitionController@sections`)
Checked at: `/exhibition/8/sections`

Views: `packages/ahg-exhibition/resources/views/sections.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `POST /exhibition/{id}/sections/{sectionId}/delete` -> `ExhibitionController@deleteSection` (delete)
- form 2: `POST /exhibition/8/sections` -> `ExhibitionController@storeSection` (action) [hidden: modal#addSectionModal]
- form 3 #editSectionForm: `POST (none: posts to self)` (action) [hidden: modal#editSectionModal]

### Fields

**Add Section**

- [x] Section Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Subtitle (`subtitle`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Section Type (`section_type`, select, options: `($sectionTypes ?? [])`; 6 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Floor Level (`floor_level`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Gallery Name (`gallery_name`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Theme (`theme`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Display Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete

**Edit Section**

- [x] Section Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Subtitle (`subtitle`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Section Type (`section_type`, select, options: `($sectionTypes ?? [])`; 6 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Floor Level (`floor_level`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Gallery Name (`gallery_name`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Theme (`theme`, text) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Display Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete

### Buttons and links

- [x] Add Section (`data-bs-toggle=modal data-bs-target=#addSectionModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] Edit (`data-bs-toggle=modal data-bs-target=#editSectionModal data-action=http://192.168.0.112:8090/exhibition/8/sections/8`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] Edit (`data-bs-toggle=modal data-bs-target=#editSectionModal data-action=http://192.168.0.112:8090/exhibition/8/sections/9`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] Delete x2 (`POST /exhibition/{id}/sections/{sectionId}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Add Section (`POST /exhibition/{id}/sections`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_sections_add_show_edit_keep_clear_and_delete
- [x] Objects (`/exhibition/8/objects`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, exhibition 8
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, exhibition 8

## S33. Storylines & Narratives

Route: `GET exhibition/{id}/storylines` (`ExhibitionController@storylines`)
Checked at: `/exhibition/8/storylines`

Views: `packages/ahg-exhibition/resources/views/storylines.blade.php`

Forms:

- form 0: `POST /exhibition/8/storylines` -> `ExhibitionController@storeStoryline` (action) [hidden: modal#addStorylineModal]
- form 1 #editStorylineForm: `POST (none: posts to self)` (action) [hidden: modal#editStorylineModal]

### Fields

**Create Storyline**

- [x] Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Type (`narrative_type`, select, options: `($narrativeTypes ?? [])`; 12 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Introduction (`introduction`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Target Audience (`target_audience`, select, options: `($audiences ?? [])`; 5 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Estimated Duration (minutes) (`estimated_duration_minutes`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Primary storyline (`is_primary`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete

**Edit Storyline**

- [x] Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Type (`narrative_type`, select, options: `($narrativeTypes ?? [])`; 12 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Introduction (`introduction`, textarea) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Target Audience (`target_audience`, select, options: `($audiences ?? [])`; 5 on screen) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Estimated Duration (minutes) (`estimated_duration_minutes`, number) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Primary storyline (`is_primary`, checkbox) [in dialog] : C saved by this form | R shown after save - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete

### Buttons and links

- [x] Create Storyline (`data-bs-toggle=modal data-bs-target=#addStorylineModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] Create First Storyline (`data-bs-toggle=modal data-bs-target=#addStorylineModal`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog opens and closes)
- [x] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, exhibition 8 (dialog or form closes)
- [x] Create Storyline (`POST /exhibition/{id}/storylines`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: ExhibitionSubPagesTickTest::test_storylines_and_stops_add_show_edit_clear_and_delete
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, exhibition 8

## S34. Explore our exhibitions

Route: `GET exhibitions` (`ExhibitionSpaceController@index`)
Checked at: `/exhibitions`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/index.blade.php`

### Buttons and links

- [x] What's on - upcoming openings (`/whats-on`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibitions
- [x] Walk through x14 (`exhibition-space/{slug}/walkthrough`, e.g. `/exhibition-space/ahg-collection-twin/walkthrough`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibitions
- [x] Wayfinding x14 (`exhibition-space/{slug}/wayfinding`, e.g. `/exhibition-space/ahg-collection-twin/wayfinding`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibitions
- [x] Catalogue x14 (`exhibition-space/{slug}/catalogue`, e.g. `/exhibition-space/ahg-collection-twin/catalogue`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /exhibitions

## S35. Exhibition Dashboard

Route: `GET museum/exhibitions` (`ExhibitionController@index`)
Checked at: `/museum/exhibitions`

Views: `packages/ahg-exhibition/resources/views/index.blade.php`

Same screen as S1 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/museum/exhibitions` opens the same screen as S1 : does what it says; result checked (same heading, data and controls) - live check 2026-12-14 (dev check user), :8090, /museum/exhibitions

## S36. Reconstructions

Route: `GET reconstructions` (`ReconstructionController@gallery`)
Checked at: `/reconstructions`

Views: `packages/ahg-exhibition/resources/views/reconstruction/gallery.blade.php`

### Buttons and links

- [x] See how it works (demonstration) (`/reconstructions/demo`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /reconstructions
- [x] Watch it rebuild (`/reconstructions/1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /reconstructions
- [x] Walk the reconstruction (`/exhibition-space/the-crystal-palace-reconstruction/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /reconstructions

## S37. Demonstration: a lost building rebuilds itself

Route: `GET reconstructions/demo` (`ReconstructionController@demo`)
Checked at: `/reconstructions/demo`

Views: `packages/ahg-exhibition/resources/views/reconstruction/show.blade.php`, `packages/ahg-exhibition/resources/views/reconstruction/_player-js.blade.php`

### Fields

**(no section heading)**

- [x] Timeline: c. 1905 (`(no name)`, range) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, /reconstructions/demo

### Buttons and links

- [x] All reconstructions (`/reconstructions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /reconstructions/demo
- [x] Assembly (fragments accrete into the whole) (`listener:click; script refs [data-mode] data-mode=assembly .recon-mode-btn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /reconstructions/demo
- [x] Time-lapse (dated states cross-fade) (`listener:click; script refs [data-mode] data-mode=timelapse .recon-mode-btn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /reconstructions/demo
- [x] Pause (`#reconPlayPause listener:click; script refs #reconPlayPause`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /reconstructions/demo
- [x] Replay (`#reconReplay listener:click; script refs #reconReplay`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /reconstructions/demo
- [x] Walk through it → (`/exhibition-space/benson-collection/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /reconstructions/demo

## S38. The Crystal Palace (demo - Lost Places #1323)

Route: `GET reconstructions/{id}` (`ReconstructionController@show`)
Checked at: `/reconstructions/1`

Views: `packages/ahg-exhibition/resources/views/reconstruction/show.blade.php`, `packages/ahg-exhibition/resources/views/reconstruction/_player-js.blade.php`

### Fields

**(no section heading)**

- [x] Timeline: pre-1936 (`(no name)`, range) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user), :8090, /reconstructions/1

### Buttons and links

- [x] All reconstructions (`/reconstructions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /reconstructions/1
- [x] Assembly (fragments accrete into the whole) (`listener:click; script refs [data-mode] data-mode=assembly .recon-mode-btn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /reconstructions/1
- [x] Time-lapse (dated states cross-fade) (`listener:click; script refs [data-mode] data-mode=timelapse .recon-mode-btn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /reconstructions/1
- [x] Pause (`#reconPlayPause listener:click; script refs #reconPlayPause`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /reconstructions/1
- [x] Replay (`#reconReplay listener:click; script refs #reconReplay`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, /reconstructions/1
- [x] Walk through it → (`/exhibition-space/the-crystal-palace-reconstruction/walkthrough`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /reconstructions/1

## S39. What's on

Route: `GET whats-on` (`ExhibitionEventController@whatsOn`)
Checked at: `/whats-on`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/whats-on.blade.php`

### Buttons and links

- [x] Browse all exhibitions (`/exhibitions`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /whats-on

## Flags

- [x] GET route changes data: `exhibition-space/opening/{token}/join` - GET joins an opening (writes RSVP) - test: ExhibitionCrudTickTest::test_opening_join_is_a_post_and_the_old_get_link_only_reopens_the_page
- [x] S2 `exhibition-space/add`: hardcoded option list for `space_type` (hardcoded class constant (`ExhibitionSpaceService::SPACE_TYPES`)) - test: ExhibitionCrudTickTest::test_space_types_units_and_opening_statuses_come_from_the_dropdown_manager
- [x] S2 `exhibition-space/add`: hardcoded option list for `capacity_unit` (hardcoded class constant (`ExhibitionSpaceService::CAPACITY_UNITS`)) - test: ExhibitionCrudTickTest::test_space_types_units_and_opening_statuses_come_from_the_dropdown_manager
- [x] S8 `exhibition-space/{slug}`: empty option list for `information_object_id` (Information object) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (filled when used: type to search, or pick a room)
- [x] S11 `exhibition-space/{slug}/book/{placement}`: not rendered, no record in heratio_dev; verify with seeded data - test: BookReaderTest::test_desk_object_linked_to_a_scrapbook_opens_its_published_pages_in_order
- [x] S12 `exhibition-space/{slug}/builder`: empty option list for an unnamed select (Initial size (units)) - probably filled by script when used - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (filled when used: type to search, or pick a room)
- [x] S13 `exhibition-space/{slug}/catalogue`: control "Edge:0" (a) has no handler found - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section; now reads Wall 1, Wall 2)
- [x] S13 `exhibition-space/{slug}/catalogue`: control "Edge:3" (a) has no handler found - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section; now reads Wall 1, Wall 2)
- [x] S13 `exhibition-space/{slug}/catalogue`: control "Edge:1" (a) has no handler found - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section; now reads Wall 1, Wall 2)
- [x] S13 `exhibition-space/{slug}/catalogue`: control "Edge:2" (a) has no handler found - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (jumps to its section; now reads Wall 1, Wall 2)
- [x] S14 `exhibition-space/{slug}/companion`: page text contains "coming soon" (context: "camera AR (objects anchored where they physically stand) is coming soon - for now, scroll the objects in this room and a") - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (the "coming soon" sentence is gone)
- [x] S16 `exhibition-space/{slug}/edit`: hardcoded option list for `space_type` (hardcoded class constant (`ExhibitionSpaceService::SPACE_TYPES`)) - test: ExhibitionCrudTickTest::test_space_types_units_and_opening_statuses_come_from_the_dropdown_manager
- [x] S16 `exhibition-space/{slug}/edit`: hardcoded option list for `capacity_unit` (hardcoded class constant (`ExhibitionSpaceService::CAPACITY_UNITS`)) - test: ExhibitionCrudTickTest::test_space_types_units_and_opening_statuses_come_from_the_dropdown_manager
- [x] S18 `exhibition-space/{slug}/openings`: hardcoded option list for `status` (hardcoded class constant (`ExhibitionEventService::STATUSES`)) - test: ExhibitionCrudTickTest::test_space_types_units_and_opening_statuses_come_from_the_dropdown_manager
- [x] S19 `exhibition-space/{slug}/plan`: empty option list for an unnamed select (Rotation (degrees)) - probably filled by script when used - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (filled when used: type to search, or pick a room)
- [x] S19 `exhibition-space/{slug}/plan`: empty option list for an unnamed select ((no label)) - probably filled by script when used - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (filled when used: type to search, or pick a room)
- [x] S20 `exhibition-space/{slug}/walkthrough`: page sends POST /exhibition-space/ahg-collection-twin/presence/beat on load (blocked by the crawl) - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (expected: it shows other visitors where you are; old beats are cleared, PresenceGarbageCollectionTest)
- [x] S20 `exhibition-space/{slug}/walkthrough`: empty option list for an unnamed select (Narration voice) - probably filled by script when used - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (lists the voices of the browser)
- [x] S20 `exhibition-space/{slug}/walkthrough`: control "Item controls x109 (e.g. "1Dr Aurelius Benson -bust", "2The Benson Children")" (button) has no handler found - live check 2026-12-14 (dev check user), :8090, space ahg-collection-twin (walks to the object and opens it)

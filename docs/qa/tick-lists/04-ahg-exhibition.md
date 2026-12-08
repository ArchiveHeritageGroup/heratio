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

- [ ] `GET` exhibition-space/object/{ioId}/ask - AJAX/JSON lookup : returns the right data for the calling screen
- [ ] `GET` exhibition-space/object/{ioId}/describe - AJAX/JSON lookup : returns the right data for the calling screen
- [ ] `GET` exhibition-space/opening/{token}/join - not opened by the crawl (GET joins an opening (writes RSVP)) : returns the right data for the calling screen
- [ ] `GET` exhibition-space/{slug}/ask-room - AJAX/JSON lookup : returns the right data for the calling screen
- [ ] `GET` exhibition-space/{slug}/builder/placements - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` exhibition-space/{slug}/exhibition.jsonld - export or download : returns the right data for the calling screen
- [ ] `GET` exhibition-space/{slug}/manifest.json - export or download : returns the right data for the calling screen
- [ ] `GET` exhibition-space/{slug}/recommend - AJAX/JSON lookup : returns the right data for the calling screen
- [ ] `GET` exhibition-space/{slug}/room-questions - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` exhibition-space/{slug}/scene.json - export or download : returns the right data for the calling screen
- [ ] `GET` exhibition-space/{slug}/walkthrough-next - AJAX/JSON lookup : returns the right data for the calling screen
- [ ] `GET` exhibition/{id}/media/{mediaId}/file - export or download : returns the right data for the calling screen
- [ ] `GET` exhibition/{id}/object-list/csv - export or download : returns the right data for the calling screen
- [ ] `GET` exhibition/{id}/objects/search - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` reconstructions/demo-asset/{file} - export or download : returns the right data for the calling screen
- [ ] `GET` reconstructions/stage/{id}/image - export or download : returns the right data for the calling screen

## S1. Exhibition Dashboard

Route: `GET exhibition` (`ExhibitionController@index`)
Checked at: `/exhibition`

Views: `packages/ahg-exhibition/resources/views/index.blade.php`

Forms:

- form 0: `GET /exhibition` -> `ExhibitionController@index` (filter)

### Fields

**All Exhibitions 7 total All Statuses Concept Planning Preparation Installation O**

- [ ] Search... (placeholder only, no label) (`search`, text) : applies | clears | combined
- [ ] (no label) (`status`, select, options: `$statuses` = $this->service->getStatuses(); 10 on screen) : applies | clears | combined
- [ ] (no label) (`type`, select, options: `$types` = $this->service->getTypes(); 11 on screen) : applies | clears | combined

### Buttons and links

- [ ] New Exhibition (`/exhibition/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] All Exhibitions (`/exhibition`) : does what it says; result checked (opens the right page/record)
- [ ] AI Designer (`/exhibition-space/generate`) : does what it says; result checked (opens the right page/record)
- [ ] View All (`/exhibition?status=open`) : does what it says; result checked (opens the right page/record)
- [ ] View All (`/exhibition?status=preparation`) : does what it says; result checked (opens the right page/record)
- [ ] Filter (`GET /exhibition`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Clear (`/exhibition`) : does what it says; result checked (opens the right page/record)
- [ ] Create New Exhibition (`/exhibition/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] View All Exhibitions (`/exhibition`) : does what it says; result checked (opens the right page/record)
- [ ] Object Registry (`/museum/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Loans (`/loan`) : does what it says; result checked (opens the right page/record)
- [ ] New Loan Out (`/loan/create`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Campus Collection Highlights 5 objects University Gallery, Main Hall Closes: 2027-02-07 (`/exhibition/8`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x7 (`exhibition/{id}`, e.g. `/exhibition/1`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x7 (`exhibition/{id}/edit`, e.g. `/exhibition/1/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)

## S2. Add exhibition space

Route: `GET exhibition-space/add` (`ExhibitionSpaceController@create`)
Checked at: `/exhibition-space/add`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/edit.blade.php`

Forms:

- form 0: `POST /exhibition-space/add` -> `ExhibitionSpaceController@store` (create)

### Fields

**(no section heading)**

- [ ] Name (`name`, text, required) : C saved on create | R shown on record page
- [ ] Type (`space_type`, select, options: hardcoded class constant (`ExhibitionSpaceService::SPACE_TYPES`); 5 on screen) : C saved on create | R shown on record page
- [ ] Building (`building`, text) : C saved on create | R shown on record page
- [ ] Floor (`floor`, text) : C saved on create | R shown on record page
- [ ] Capacity (`capacity_value`, number) : C saved on create | R shown on record page
- [ ] Unit (`capacity_unit`, select, options: hardcoded class constant (`ExhibitionSpaceService::CAPACITY_UNITS`); 4 on screen) : C saved on create | R shown on record page
- [ ] Lighting target (lux) (`lighting_lux_target`, number) : C saved on create | R shown on record page
- [ ] Room width (m) (`room_w`, number) : C saved on create | R shown on record page
- [ ] Room depth (m) (`room_d`, number) : C saved on create | R shown on record page
- [ ] Room height (m) (`room_h`, number) : C saved on create | R shown on record page
- [ ] Building ID (`building_id`, text) : C saved on create | R shown on record page
- [ ] Room order (`building_seq`, number) : C saved on create | R shown on record page
- [ ] Notes (`notes`, textarea) : C saved on create | R shown on record page

### Buttons and links

- [ ] Create exhibition space (`POST /exhibition-space/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/exhibition-space/browse`) : does what it says; result checked (returns without saving)

## S3. Exhibition spaces

Route: `GET exhibition-space/browse` (`ExhibitionSpaceController@browse`)
Checked at: `/exhibition-space/browse`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/browse.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

Forms:

- form 0: `GET /exhibition-space/browse` -> `ExhibitionSpaceController@browse` (filter)

### Fields

**(no section heading)**

- [ ] Search by name or building... (placeholder only, no label) (`subquery`, search) : applies | clears | combined

### Buttons and links

- [ ] Add exhibition space (`/exhibition-space/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] AI Tools (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] AI Exhibition Designer (`/exhibition-space/generate`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Story Generator (`/admin/stories`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Compliance Autopilot (`/admin/privacy/autopilot`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] [icon fas fa-search] (`GET /exhibition-space/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] All spaces x14 (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}`, e.g. `/exhibition-space/ahg-collection-twin`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/builder`, e.g. `/exhibition-space/ahg-collection-twin/builder`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/plan`, e.g. `/exhibition-space/ahg-collection-twin/plan`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/wayfinding`, e.g. `/exhibition-space/ahg-collection-twin/wayfinding`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/catalogue`, e.g. `/exhibition-space/ahg-collection-twin/catalogue`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/walkthrough`, e.g. `/exhibition-space/ahg-collection-twin/walkthrough`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/accessible-tour`, e.g. `/exhibition-space/ahg-collection-twin/accessible-tour`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/openings`, e.g. `/exhibition-space/ahg-collection-twin/openings`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/analytics`, e.g. `/exhibition-space/ahg-collection-twin/analytics`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x14 (`exhibition-space/{slug}/forecast`, e.g. `/exhibition-space/ahg-collection-twin/forecast`) : each opens the right record; result checked (opens the right page/record)

## S4. AI Exhibition Designer

Route: `GET exhibition-space/generate` (`GenerativeController@index`)
Checked at: `/exhibition-space/generate`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/generate.blade.php`

### Fields

**(no section heading)**

- [ ] e.g. women in the liberation struggle, Victorian furniture, WWI letters (placeholder only, no label) (`(no name)`, text) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Published records only (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Exhibition spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Design it (`#geGo listener:click; script refs #geGo`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] women in the liberation struggle (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Victorian furniture (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] maritime history (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] colonial-era photography (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)

## S5. AI Exhibition Designer

Route: `GET exhibition-space/generate/theme` (`GenerativeController@index`)
Checked at: `/exhibition-space/generate/theme`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/generate.blade.php`

Same screen as S4 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/exhibition-space/generate/theme` opens the same screen as S4 : does what it says; result checked (same heading, data and controls)

## S6. QA seed opening - Cabinets of Wonder

Route: `GET exhibition-space/opening/{token}` (`ExhibitionEventController@publicShow`)
Checked at: `/exhibition-space/opening/gtrv5zbqcke9tlbafqhb`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/opening-public.blade.php`

Forms:

- form 0: `POST /exhibition-space/opening/gtrv5zbqcke9tlbafqhb/rsvp` -> `ExhibitionEventController@rsvp` (action)

### Fields

**Reserve your free ticket**

- [ ] Your name (`name`, text, required) : C saved by this form | R shown after save
- [ ] Email (`email`, email, required) : C saved by this form | R shown after save
- [ ] Party (`party_size`, number, required) : C saved by this form | R shown after save

### Buttons and links

- [ ] Reserve ticket (`POST /exhibition-space/opening/{token}/rsvp`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Join the walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)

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

- [ ] Record ID (the lost place) (`information_object_id`, number, required) : C saved by this form | R shown after save
- [ ] Reconstruction space (`exhibition_space_id`, select, required, options: `$spaces` = DB::table('ahg_exhibition_space') ->orderBy('name') ->select('id', 'slug', 'name') ->get(); 15 on screen) : C saved by this form | R shown after save
- [ ] Note (optional) (`note`, text) : C saved by this form | R shown after save

**The Crystal Palace (demo - Lost Places #1323) #914148 · The Crystal Palace (reco**

- [ ] Default montage style (`montage_style`, select, options: `$styleOptions` = $this->styleOptions(); 2 on screen) : C saved by this form | R shown after save
- [ ] (no label) (`order[]`, number, x14, one per row/form) [hidden until shown by script] : C saved by this form | R shown after save
- [ ] (no label) (`sort_order`, number, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] (no label) (`caption`, text, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Body / sources (optional) (placeholder only, no label) (`body`, text, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] e.g. 1931 (placeholder only, no label) (`date_display`, text, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] (no label) (`opacity`, number, x14, one per row/form) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] (no label) (`image_url`, hidden, value=/uploads/lost-place-demo/crystal-palace/crystal-palace-brocks-benefit-fireworkks, x14, one per row/form) : carried through on save with the right value
- [ ] Caption (`caption`, text) : C saved by this form | R shown after save
- [ ] Body (optional) (`body`, text) : C saved by this form | R shown after save
- [ ] Date label (`date_display`, text) : C saved by this form | R shown after save
- [ ] Opacity (`opacity`, number) : C saved by this form | R shown after save
- [ ] Order (`sort_order`, number) : C saved by this form | R shown after save
- [ ] Evidence image (upload) (`image`, file) : C uploaded and shown on the record
- [ ] or Image URL (`image_url`, url) : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 1 #1**

- [ ] Date estimate (`date_estimate`, text) : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 2 #2**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 3 #3**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 4 #4**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 5 #5**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 6 #6**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 7 #7**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 8 #8**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 9 #9**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 10 #10**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 11 #11**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 12 #12**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 13 #13**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

**Evidence layer: Crystal Palace - evidence 14 #14**

- [ ] Date estimate (`date_estimate`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Evidence type (`evidence_type`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 10 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Confidence (`confidence`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 4 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Source credibility (`source_credibility`, select, options: `$metadataOptions` = app(\AhgExhibition\Services\ReconstructionMetadataService::class)->options(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Rationale (`rationale`, text) [collapsed section] : C saved by this form | R shown after save

### Buttons and links

- [ ] View public gallery (`/reconstructions`) : does what it says; result checked (opens the right page/record)
- [ ] Link reconstruction (`POST /exhibition-space/reconstructions/manage`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Remove (`POST /exhibition-space/reconstructions/{id}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Save style (`POST /admin/reconstructions/{id}/style`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Save x14 (`PUT /admin/reconstructions/{id}/stages/{stageId}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Delete x14 (`DELETE /admin/reconstructions/{id}/stages/{stageId}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Save order (`POST /admin/reconstructions/{id}/stages/reorder`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Evidence layer: Crystal Palace - evidence 1 #1 (`data-bs-toggle=collapse data-bs-target=#reconMetaBody-1`) : does what it says; result checked (section expands and collapses)
- [ ] Suggest with AI x14 (`listener:click; script refs .recon-meta-suggest`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save evidence metadata x14 (`POST /admin/reconstructions/{id}/stages/{stageId}/metadata`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Item controls x13 (e.g. "Evidence layer: Crystal Palace - evidenc", "Evidence layer: Crystal Palace - evidenc") (`data-bs-toggle=collapse data-bs-target=#reconMetaBody-2`) : does what it says; result checked (section expands and collapses)
- [ ] Add rebuild stage (`POST /admin/reconstructions/{id}/stages`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Play montage (`/reconstructions/1`) : does what it says; result checked (opens the right page/record)
- [ ] Walk (`/exhibition-space/the-crystal-palace-reconstruction/walkthrough`) : does what it says; result checked (opens the right page/record)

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

- [ ] Information object (`information_object_id`, select (searchable), required, options: single/blank literal option only; 1 on screen) (CHECK: empty option list) : C saved by this form | R shown after save
- [ ] Information object (`(no name)`, select-one) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save
- [ ] Units used (`size_units_used`, number) : C saved by this form | R shown after save
- [ ] Starts (`starts_at`, date) : C saved by this form | R shown after save
- [ ] Ends (`ends_at`, date) : C saved by this form | R shown after save
- [ ] Optional notes (placeholder only, no label) (`notes`, text) : C saved by this form | R shown after save

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Publish to RiC graph (`POST /exhibition-space/{slug}/sync-ric`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] [icon fas fa-times] x13 (`POST /exhibition-space/placement/{placementId}/remove`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Place (`POST /exhibition-space/{slug}/place`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Edit (`/exhibition-space/ahg-collection-twin/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Delete (`/exhibition-space/ahg-collection-twin/delete`) : does what it says; result checked (confirmation screen opens for this record)

## S9. Cabinets of Wonder: Museum Treasures - Accessible tour

Route: `GET exhibition-space/{slug}/accessible-tour` (`ExhibitionSpaceVisitorController@accessibleTour`)
Checked at: `/exhibition-space/ahg-collection-twin/accessible-tour`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/accessible-tour.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Previous (`#ax-prev listener:click; script refs #ax-prev`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Next (`#ax-next listener:click; script refs #ax-next`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Play narration (`#ax-play listener:click; script refs #ax-play`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Stop (`#ax-stop listener:click; script refs #ax-stop`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] High contrast (`#ax-contrast listener:click; script refs #ax-contrast`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Larger text (`#ax-large listener:click; script refs #ax-large`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Play x86 (`listener:click; script refs [data-index] .ax-play-one`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)
- [ ] View full record x86 (`{fallbackPlaceholder}`, e.g. `/3d-more-glb`) : each opens the right record; result checked (opens the right page/record)

## S10. Analytics Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/analytics` (`ExhibitionSpaceAnalyticsController@analytics`)
Checked at: `/exhibition-space/ahg-collection-twin/analytics`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/analytics.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Regenerate token (`#sxRegen listener:click; script refs #sxRegen`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)
- [ ] 24 hours (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] 7 days (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] 30 days (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] 90 days (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] All (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)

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

- [ ] Initial size (units) (`(no name)`, select (searchable), options: not traced: built in a shared partial, component or script; 1 on screen) (CHECK: empty option list) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Initial size (units) (`(no name)`, select-one) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Initial size (units) (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Selected object**

- [ ] Prop up the far edge (degrees, 0 to 60) (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Display scale (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] or real height (m) (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Size (units) (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] 3D orientation (degrees) (`(no name)`, number, x2, one per row/form) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Hang on wall (`(no name)`, select, options: not traced: built in a shared partial, component or script; 5 on screen) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Furniture & fittings 0**

- [ ] Your furniture library (`(no name)`, file) (CHECK: input has no name, value is never submitted; JS helper?) : C uploaded and shown on the record
- [ ] Your furniture library (`(no name)`, text) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Your furniture library (`(no name)`, textarea) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] - Size: 1.0x (`(no name)`, range, x2, one per row/form) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] - Size: 1.0x (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Floor view Wall view All changes saved**

- [ ] 1 unlabelled, unnamed select input(s) (no name, select) [hidden until shown by script] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 3 unlabelled, unnamed number input(s) (no name, number) [hidden until shown by script] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Floorplan**

- [ ] (no label) (`floorplan`, file, required) [collapsed section] : C uploaded and shown on the record
- [ ] Width m (placeholder only, no label) (`floorplan_width_m`, number) [collapsed section] : C saved by this form | R shown after save
- [ ] Height m (placeholder only, no label) (`floorplan_height_m`, number) [collapsed section] : C saved by this form | R shown after save

**Ceiling**

- [ ] (no label) (`ceiling`, file, required) [collapsed section] : C uploaded and shown on the record

**Wall painting**

- [ ] Apply to (`(no name)`, select, options: not traced: built in a shared partial, component or script; 5 on screen) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Apply to (`(no name)`, file) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : C uploaded and shown on the record
- [ ] Apply to (`(no name)`, color) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Floor image**

- [ ] 1 unlabelled, unnamed file input(s) (no name, file) [collapsed section] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : C uploaded and shown on the record
- [ ] Grout grid on floor image (`(no name)`, checkbox) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] 2 unlabelled, unnamed number input(s) (no name, number) [collapsed section] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Photoreal capture**

- [ ] 360 / Matterport embed URL (optional) (`(no name)`, file) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : C uploaded and shown on the record
- [ ] 360 / Matterport embed URL (optional) (`(no name)`, number) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] 360 / Matterport embed URL (optional) (`(no name)`, url) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Room size (m)**

- [ ] W (placeholder only, no label) (`(no name)`, number) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] D (placeholder only, no label) (`(no name)`, number) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] H (placeholder only, no label) (`(no name)`, number) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Share & interoperability**

- [ ] Embed this walkthrough (`(no name)`, textarea, read-only) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : R shows the stored value (read-only on this form)

**Borrow from a partner**

- [ ] Partner (`(no name)`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Partner (`(no name)`, text, x2, one per row/form) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Guided tour (audio)**

- [ ] Tour name - edit to rename the selected tour (`(no name)`, select, options: not traced: built in a shared partial, component or script; 4 on screen, x2, one per row/form) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Tour name - edit to rename the selected tour (`(no name)`, text) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Show objects from (`(no name)`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Route mode: click objects on the plan to add stops in order (`(no name)`, checkbox) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Tour name - edit to rename the selected tour (`(no name)`, textarea, x10, one per row/form) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] 10 unlabelled, unnamed number input(s) (no name, number) [collapsed section] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] 10 unlabelled, unnamed file input(s) (no name, file) [collapsed section] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : C uploaded and shown on the record

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Simulate live data (`#simLiveBtn listener:click; script refs #simLiveBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] AI recommendations (`#genRecBtn listener:click; script refs #genRecBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Refresh (`#recRefresh listener:click; script refs #recRefresh`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add to this room x28 (`listener:click; script refs .addrec`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item links x13 (e.g. "Plush Toy (Gaussian-splat capture)", "Sneaker (Gaussian-splat capture)") (`href=# listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Remove from twin x13 (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x6 (e.g. "Rotate left", "Rotate right") (`listener:click; script refs [data-act] data-act=rotL`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Spot off (`#spotBtn listener:click; script refs #spotBtn [data-act] data-act=spot`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Case (`#caseBtn listener:click; script refs #caseBtn [data-act] data-act=case`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] On floor (`#floorBtn listener:click; script refs #floorBtn [data-act] data-act=floor`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] New tour (`#gtNewTourBtn listener:click; script refs #gtNewTourBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Lay flat (`#flatBtn listener:click; script refs #flatBtn [data-act] data-act=flat`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Auto (reset) (`#tiltAuto listener:click; script refs #tiltAuto`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Set spot (`#viewSpotBtn listener:click; script refs #viewSpotBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Preview (`#gtPreviewBtn listener:click; script refs #gtPreviewBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Clear viewing spot (back to automatic) (`#viewSpotClear listener:click; script refs #viewSpotClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Remove from twin (`#btnRemove listener:click; script refs #btnRemove`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Clear colour (`#wcClear listener:click; script refs #wcClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x7 (e.g. "Bench", "Pedestal") (`listener:click; script refs [data-furn]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x5 (e.g. "Display case", "Table") (`listener:click; script refs [data-furn] data-furn=case`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Upload to library (`#faUpload listener:click; script refs #faUpload`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add wall (`#wallAdd listener:click; script refs #wallAdd`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Fetch objects (`#peerFetchBtn listener:click; script refs #peerFetchBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Royal Chair (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Royal Couch (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] × x2 (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add pole (`#furnAddPole listener:click; script refs #furnAddPole`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Floor view (`#modeFloor listener:click; script refs #modeFloor`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Wall view (`#modeWall listener:click; script refs #modeWall`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Apply colour (`#wcApply listener:click; script refs #wcApply`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add to tour (`#gtAddBtn listener:click; script refs #gtAddBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add window (`#wvAddWin listener:click; script refs #wvAddWin`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Remove window (`#winEditDel listener:click; script refs #winEditDel`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Done (`#winEditClose listener:click; script refs #winEditClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save scale & embed (`#scMeta listener:click; script refs #scMeta`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Room & scene settings (`data-bs-toggle=collapse data-bs-target=#roomSettings`) : does what it says; result checked (section expands and collapses)
- [ ] Upload floorplan (`POST /exhibition-space/{slug}/builder/floorplan`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Upload painted ceiling (`POST /exhibition-space/{slug}/builder/ceiling`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Clear ceiling (`POST /exhibition-space/{slug}/builder/ceiling-clear`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Upload painting (`#wpUpload listener:click; script refs #wpUpload`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Upload floor image (`#flUpload listener:click; script refs #flUpload`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Upload scan shell (`#scUpload listener:click; script refs #scUpload`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Clear painting (`#wpClear listener:click; script refs #wpClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Clear floor image (`#flClear listener:click; script refs #flClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Clear scan shell (`#scClear listener:click; script refs #scClear`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x12 (e.g. "Gallery white", "Warm stone") (`listener:click; script refs [data-color] .wc-swatch`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save room size (`#rdSave listener:click; script refs #rdSave`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] <iframe src="http://192.168.0.112:8090/exhibition-space/ahg-collection-twin/walkthrough" width="100% (`onclick=this.select() #embedSnippet onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Copy embed code (`onclick=if(navigator.clipboard){navigator.clipboard.writeText(document.getElem onclick; listener:click`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Delete this tour (`#gtDelTourBtn listener:click; script refs #gtDelTourBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] ↑ x10 (`script refs [data-up]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] ↓ x10 (`script refs [data-down]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] × x10 (`script refs [data-del]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] AI draft narration x10 (`script refs [data-ai]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] ↑ x4 (`script refs [data-rup]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] ↓ x4 (`script refs [data-rdown]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save tours (`#gtSaveBtn listener:click; script refs #gtSaveBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)
- [ ] IIIF manifest (`/exhibition-space/ahg-collection-twin/manifest.json`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] 3D scene (JSON) (`/exhibition-space/ahg-collection-twin/scene.json`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Linked data (JSON-LD) (`/exhibition-space/ahg-collection-twin/exhibition.jsonld`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)

## S13. Catalogue Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/catalogue` (`ExhibitionSpaceController@catalogue`)
Checked at: `/exhibition-space/ahg-collection-twin/catalogue`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/catalogue.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_catalogue-entry.blade.php`

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Print / Save as PDF (`#cat-print listener:click; script refs #cat-print`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edge:0 (`href=#cat-section-edge:0`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edge:3 (`href=#cat-section-edge:3`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edge:1 (`href=#cat-section-edge:1`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edge:2 (`href=#cat-section-edge:2`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Catalogue (`href=#cat-section-_general in-page anchor #cat-section-_general`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)
- [ ] Back to exhibition (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (returns without saving)
- [ ] View full record x13 (`{fallbackPlaceholder}`, e.g. `/adrianna-geo-1rbg5ysi00c-unsplash`) : each opens the right record; result checked (opens the right page/record)

## S14. Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/companion` (`ExhibitionSpaceVisitorController@companion`)
Checked at: `/exhibition-space/ahg-collection-twin/companion`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/companion.blade.php`

### Fields

**(no section heading)**

- [ ] Ask the docent a question (`(no name)`, text) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] What is this exhibition about? (`script refs [data-q] .chip`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Tell me about "Understream Figure" (`script refs [data-q] .chip`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Where can I find "Shadow Stalker"? (`script refs [data-q] .chip`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Which pieces should I not miss? (`script refs [data-q] .chip`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] [icon bi bi-send] (`#askBtn listener:click; script refs #askBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Ask about this x86 (`listener:click; script refs [data-title] .ask-about`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Full record x86 (`{fallbackPlaceholder}`, e.g. `/3d-more-glb`) : each opens the right record; result checked (opens the right page/record)
- [ ] Open the 3D walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)

## S15. Delete exhibition space

Route: `GET exhibition-space/{slug}/delete` (`ExhibitionSpaceController@confirmDelete`)
Checked at: `/exhibition-space/ahg-collection-twin/delete`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/delete.blade.php`

### Buttons and links

- [ ] Back to space (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (returns without saving)

## S16. Edit Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/edit` (`ExhibitionSpaceController@edit`)
Checked at: `/exhibition-space/ahg-collection-twin/edit`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/edit.blade.php`

Forms:

- form 0: `POST /exhibition-space/ahg-collection-twin/edit` -> `ExhibitionSpaceController@update` (edit)

### Fields

**(no section heading)**

- [ ] Name (`name`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Type (`space_type`, select, options: hardcoded class constant (`ExhibitionSpaceService::SPACE_TYPES`); 5 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Building (`building`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Floor (`floor`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Capacity (`capacity_value`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Unit (`capacity_unit`, select, options: hardcoded class constant (`ExhibitionSpaceService::CAPACITY_UNITS`); 4 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Lighting target (lux) (`lighting_lux_target`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Room width (m) (`room_w`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Room depth (m) (`room_d`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Room height (m) (`room_h`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Building ID (`building_id`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Room order (`building_seq`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

### Buttons and links

- [ ] Save changes (`POST /exhibition-space/{slug}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (returns without saving)

## S17. Conservation forecast Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/forecast` (`ExhibitionSpaceAnalyticsController@forecast`)
Checked at: `/exhibition-space/ahg-collection-twin/forecast`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/forecast.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Fields

**Conservation time machine drag time; rooms shade by conservation status**

- [ ] 1 unlabelled, unnamed range input(s) (no name, range) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**What-if simulator**

- [ ] Light level (lux) (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Display hours/day (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Lux target (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)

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

- [ ] Title (`title`, text, required) : C saved by this form | R shown after save
- [ ] Host / docent name (`host_name`, text) : C saved by this form | R shown after save
- [ ] Starts at (`starts_at`, datetime-local, required) : C saved by this form | R shown after save
- [ ] Duration (min) (`duration_minutes`, number, required) : C saved by this form | R shown after save
- [ ] Capacity (seats) (`capacity`, number, required) : C saved by this form | R shown after save
- [ ] Ticket price (`price`, number) : C saved by this form | R shown after save
- [ ] Currency (`currency`, text) : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) : C saved by this form | R shown after save

**Scheduled openings**

- [ ] (no label) (`status`, select, options: hardcoded class constant (`ExhibitionEventService::STATUSES`); 4 on screen) : C saved by this form | R shown after save

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Schedule opening (`POST /exhibition-space/{slug}/openings`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Set (`POST /exhibition-space/{slug}/openings/{eventId}/status`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] [icon fas fa-trash] (`POST /exhibition-space/{slug}/openings/{eventId}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)
- [ ] Row links (`/exhibition-space/opening/gtrv5zbqcke9tlbafqhb`) : does what it says; result checked (opens the right page/record)

## S19. Building Plan Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/plan` (`ExhibitionSpaceController@plan`)
Checked at: `/exhibition-space/ahg-collection-twin/plan`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/plan.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

Forms:

- form 0: `POST /exhibition-space/ahg-collection-twin/plan/image` -> `ExhibitionSpacePlanController@uploadBuildingPlan` (action)
- form 1: `POST /exhibition-space/ahg-collection-twin/plan/image-clear` -> `ExhibitionSpacePlanController@clearBuildingPlan` (action)

### Fields

**(no section heading)**

- [ ] title: Show only rooms on one floor (`(no name)`, select, options: not traced: built in a shared partial, component or script; 6 on screen) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] fill gaps (`(no name)`, checkbox) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Blueprint**

- [ ] (no label) (`plan_image`, file, required) : C uploaded and shown on the record

**Selected room**

- [ ] Rotation (degrees) (`(no name)`, select, options: not traced: built in a shared partial, component or script; 0 on screen) (CHECK: empty option list) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Rotation (degrees) (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Windows**

- [ ] 1 unlabelled, unnamed select input(s) (no name, select) [hidden until shown by script] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] Pos (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Width (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Sill (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Ht (`(no name)`, number) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

**Corridor objects**

- [ ] 1 unlabelled, unnamed select (searchable) input(s) (no name, select (searchable)) (CHECK: empty option list) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] Search an object to add… (placeholder only, no label) (`(no name)`, select-one) : used by the page script (not in a form); effect visible

**Stairs**

- [ ] from The Benson Family (ground) Helmets over Time (ground) Artificial Intelligence: Machines That Dream (ground) Open Ro (`(no name)`, select, options: not traced: built in a shared partial, component or script; 12 on screen, x3, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] to The Benson Family (ground) Helmets over Time (ground) Artificial Intelligence: Machines That Dream (ground) Open Road (`(no name)`, select, options: not traced: built in a shared partial, component or script; 12 on screen) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] width (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] len (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] len2 (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] rot (`(no name)`, number) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] Add room (`#addRoomBtn listener:click; script refs #addRoomBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Join corners (`#joinBtn listener:click; script refs #joinBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Undo move (`#undoBtn listener:click; script refs #undoBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Unlock floor (`#lockFloorBtn listener:click; script refs #lockFloorBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Upload blueprint (`POST /exhibition-space/{slug}/plan/image`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Adjust blueprint (`#planAdjustBtn listener:click; script refs #planAdjustBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Clear blueprint (`POST /exhibition-space/{slug}/plan/image-clear`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Edit room details (`href=# #roomEditLink script refs #roomEditLink`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x5 (e.g. "Front", "Back") (`#roomFront listener:click; script refs #roomFront`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edit room shape (`#shapeEdit listener:click; script refs #shapeEdit`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Reset to rectangle (`#shapeReset listener:click; script refs #shapeReset`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Ungroup from suite (`#ungroupBtn listener:click; script refs #ungroupBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Delete room (`#deleteRoomBtn listener:click; script refs #deleteRoomBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Top (`listener:click; script refs [data-door] data-door=north`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Bottom (`listener:click; script refs [data-door] data-door=south`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Left (`listener:click; script refs [data-door] data-door=west`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Right (`listener:click; script refs [data-door] data-door=east`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add (`#winAdd listener:click; script refs #winAdd`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add staircase (`#stairAdd listener:click; script refs #stairAdd`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] × (`listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)

## S20. 3D Walkthrough Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/walkthrough` (`ExhibitionSpaceVisitorController@walkthrough`)
Checked at: `/exhibition-space/ahg-collection-twin/walkthrough`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/walkthrough.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Fields

**Virtual gallery Click to enter. Move: W A S D. Look: mouse. Select: click an obj**

- [ ] Ask about this exhibition… (placeholder only, no label) (`(no name)`, text) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Guided tour (`(no name)`, select, options: not traced: built in a shared partial, component or script; 4 on screen, x2, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Your name (placeholder only, no label) (`(no name)`, text) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Say something to the tour (placeholder only, no label) (`(no name)`, text) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Narration voice (`(no name)`, select, options: not traced: built in a shared partial, component or script; 1 on screen) (CHECK: empty option list) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Ask about this, or “take me to…” (placeholder only, no label) (`(no name)`, text) [hidden until shown by script] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Walk forward (`script refs [data-z] .u`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Step left (`script refs [data-x] .l`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Step right (`script refs [data-x] .r`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Walk back (`script refs [data-z] .d`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Silence alarm (`#wtAlarmOff script refs #wtAlarmOff`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x11 (e.g. "Controls", "Building map") (`#roomHelpBtn script refs #roomHelpBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Play guided tour (`#wtTourPlayBtn script refs #wtTourPlayBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] 360 (`#wt360Btn script refs #wt360Btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Ask the docent (`#wtRoomDocentBtn script refs #wtRoomDocentBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Close 360 view (`#wt360Close script refs #wt360Close`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Feedback (`/feedback/general`) : does what it says; result checked (returns without saving)
- [ ] Close (`#wtRoomDocentClose script refs #wtRoomDocentClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Close (`#wtPeopleClose script refs #wtPeopleClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Close (`#wtMiniClose script refs #wtMiniClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Ask (`#wtRoomAskBtn script refs #wtRoomAskBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Ask (`#wtAskBtn script refs #wtAskBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Show/hide narration text (`#wtTourTextBtn script refs #wtTourTextBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Previous stop (`#wtTourPrevBtn script refs #wtTourPrevBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Walk (`#wtTourWalkBtn script refs #wtTourWalkBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] [icon fas fa-stop] (`#wtTourStopBtn script refs #wtTourStopBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Next (`#wtTourNextBtn script refs #wtTourNextBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Start guided tour (`#wtTourQuickBtn script refs #wtTourQuickBtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Follow the docent (`#wtFollowBtn script refs #wtFollowBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Start guided tour (`#wtTourBtn script refs #wtTourBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Close (`#inlayClose script refs #inlayClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Open the book (`#inlayBook script refs #inlayBook`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] View full record V (`href=# #inlayRec script refs #inlayRec`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Open in new tab (`href=# #recOpenTab script refs #recOpenTab`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] View in 3D (`href=# #inlaySplat script refs #inlaySplat`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Close the book (`#bkClose script refs #bkClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Previous page (`#bkPrev script refs #bkPrev .bk-nav`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Next page (`#bkNext script refs #bkNext .bk-nav`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] This page's record (`href=# #bkPageRec script refs #bkPageRec`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] The whole book (`href=# #bkBookRec script refs #bkBookRec`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Back to gallery (`#recClose script refs #recClose`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x109 (e.g. "1Dr Aurelius Benson -bust", "2The Benson Children") (`button`) (CHECK: no handler found) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Wayfinding (`/exhibition-space/ahg-collection-twin/wayfinding`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)
- [ ] Edit in Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (edit form opens for this record with stored values)

## S21. exhibition-space/{slug}/walkthrough-webgpu

Route: `GET exhibition-space/{slug}/walkthrough-webgpu` (`ExhibitionSpaceVisitorController@walkthroughWebgpu`)
Checked at: `/exhibition-space/ahg-collection-twin/walkthrough-webgpu`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/walkthrough-webgpu.blade.php`

### Buttons and links

- [ ] Back to the live walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (returns without saving)

## S22. Wayfinding Cabinets of Wonder: Museum Treasures

Route: `GET exhibition-space/{slug}/wayfinding` (`ExhibitionSpaceController@wayfinding`)
Checked at: `/exhibition-space/ahg-collection-twin/wayfinding`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/wayfinding.blade.php`, `packages/ahg-exhibition/resources/views/exhibition-space/_nav-actions.blade.php`

### Fields

**Directory**

- [ ] Filter objects (`(no name)`, search) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] All spaces (`/exhibition-space/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Builder (`/exhibition-space/ahg-collection-twin/builder`) : does what it says; result checked (opens the right page/record)
- [ ] Building Plan (`/exhibition-space/ahg-collection-twin/plan`) : does what it says; result checked (opens the right page/record)
- [ ] Catalogue (`/exhibition-space/ahg-collection-twin/catalogue`) : does what it says; result checked (opens the right page/record)
- [ ] Walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Accessible tour (`/exhibition-space/ahg-collection-twin/accessible-tour`) : does what it says; result checked (opens the right page/record)
- [ ] Live openings (`/exhibition-space/ahg-collection-twin/openings`) : does what it says; result checked (opens the right page/record)
- [ ] Analytics (`/exhibition-space/ahg-collection-twin/analytics`) : does what it says; result checked (opens the right page/record)
- [ ] Forecast (`/exhibition-space/ahg-collection-twin/forecast`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (opens the right page/record)
- [ ] Walk through this space (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Back to the space (`/exhibition-space/ahg-collection-twin`) : does what it says; result checked (returns without saving)
- [ ] View in the walkthrough (`/exhibition-space/ahg-collection-twin/walkthrough`) : does what it says; result checked (opens the right page/record)
- [ ] Record x86 (`{fallbackPlaceholder}`, e.g. `/3d-more-glb`) : each opens the right record; result checked (opens the right page/record)

## S23. New Exhibition

Route: `GET exhibition/add` (`ExhibitionController@add`)
Checked at: `/exhibition/add`

Views: `packages/ahg-exhibition/resources/views/add.blade.php`, `packages/ahg-exhibition/resources/views/_form-fields.blade.php`

Forms:

- form 0: `POST /exhibition/add` -> `ExhibitionController@add` (create)

### Fields

**Basic Information**

- [ ] Title (`title`, text, required) : C saved on create | R shown on record page
- [ ] Subtitle (`subtitle`, text) : C saved on create | R shown on record page
- [ ] Exhibition Type (`exhibition_type`, select, options: `$types` = $this->service->getTypes(); 10 on screen) : C saved on create | R shown on record page
- [ ] Project Code (`project_code`, text) : C saved on create | R shown on record page
- [ ] Theme (`theme`, text) : C saved on create | R shown on record page
- [ ] Description (`description`, textarea) : C saved on create | R shown on record page

**Dates**

- [ ] Opening Date (`opening_date`, date) : C saved on create | R shown on record page
- [ ] Closing Date (`closing_date`, date) : C saved on create | R shown on record page

**Venue & Team**

- [ ] Venue Name (`venue_name`, text) : C saved on create | R shown on record page
- [ ] Curator (`curator_name`, text) : C saved on create | R shown on record page
- [ ] Designer (`designer_name`, text) : C saved on create | R shown on record page
- [ ] Organized By (`organized_by`, text) : C saved on create | R shown on record page

**Status & Budget**

- [ ] Status (`status`, select, options: `$statuses` = $this->service->getStatuses(); 9 on screen) : C saved on create | R shown on record page
- [ ] Budget Amount (`budget_amount`, number) : C saved on create | R shown on record page
- [ ] Currency (`budget_currency`, select, options: `$currencies` = $this->service->getCurrencies(); 18 on screen) : C saved on create | R shown on record page
- [ ] Expected Visitors (`expected_visitors`, number) : C saved on create | R shown on record page
- [ ] Admission Fee (`admission_fee`, number) : C saved on create | R shown on record page
- [ ] Free Admission (`is_free_admission`, checkbox) : C saved on create | R shown on record page

**Notes**

- [ ] Internal Notes (`notes`, textarea) : C saved on create | R shown on record page

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `venue_id` (select, `_form-fields.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Cancel (`/exhibition`) : does what it says; result checked (returns without saving)
- [ ] Create Exhibition (`POST /exhibition/add`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S24. Exhibition Dashboard

Route: `GET exhibition/dashboard` (`ExhibitionController@dashboard`)
Checked at: `/exhibition/dashboard`

Same screen as S1 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/exhibition/dashboard` opens the same screen as S1 : does what it says; result checked (same heading, data and controls)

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

- [ ] Object (`exhibition_object_id`, select, required, options: `$objects` = $this->service->get($exhibitionId, true)->objects ?? collect(); 11 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Stop Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Narrative Content (`narrative_text`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Duration (seconds) (`audio_duration_seconds`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Stop Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save

**Edit Stop**

- [ ] Object (`exhibition_object_id`, select, required, options: `$objects` = $this->service->get($exhibitionId, true)->objects ?? collect(); 10 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Stop Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Narrative Content (`narrative_text`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Duration (seconds) (`audio_duration_seconds`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Stop Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Add Stop (`data-bs-toggle=modal data-bs-target=#addStopModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Edit (`data-bs-toggle=modal data-bs-target=#editStopModal data-action=http://192.168.0.112:8090/exhibition/3/storyline/2/stops/4`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Edit (`data-bs-toggle=modal data-bs-target=#editStopModal data-action=http://192.168.0.112:8090/exhibition/3/storyline/2/stops/5`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Edit (`data-bs-toggle=modal data-bs-target=#editStopModal data-action=http://192.168.0.112:8090/exhibition/3/storyline/2/stops/6`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Edit (`data-bs-toggle=modal data-bs-target=#editStopModal data-action=http://192.168.0.112:8090/exhibition/3/storyline/2/stops/7`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Delete x4 (`POST /exhibition/{exhibitionId}/storyline/{storylineId}/stops/{stopId}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Add Stop (`POST /exhibition/{exhibitionId}/storyline/{storylineId}/stops`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Title of object (`/title-of-object`) : does what it says; result checked (opens the right page/record)
- [ ] Mobrey Family Archive (`/mobrey-family-archive`) : does what it says; result checked (opens the right page/record)
- [ ] Engelbrecht Family Bible (`/engelbrecht-family-bible`) : does what it says; result checked (opens the right page/record)
- [ ] Bernardth Papenvoes - Rosa se man (`/bernardth-papenvoes-rosa-se-man`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Storylines (`/exhibition/3/storylines`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x3 : move between pages and keep filters

## S26. Campus Collection Highlights

Route: `GET exhibition/{id}` (`ExhibitionController@show`)
Checked at: `/exhibition/8`

Views: `packages/ahg-exhibition/resources/views/show.blade.php`

Forms:

- form 0: `POST /exhibition/8/media` -> `ExhibitionController@storeMedia` (action) [hidden: collapsed#addImageForm]

### Fields

**Installation images (0) Add image**

- [ ] Image (`image`, file, required) [collapsed section] : C uploaded and shown on the record
- [ ] Use (`usage_type`, select, options: `$mediaUsages` = $this->media()->getMediaUsages(); 6 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Title (`title`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Photo credit (`credits`, text) [collapsed section] : C saved by this form | R shown after save
- [ ] Caption (`caption`, textarea) [collapsed section] : C saved by this form | R shown after save
- [ ] Section (`section_id`, select, options: `$sections` = $this->service->getSections($id); 3 on screen) [collapsed section] : C saved by this form | R shown after save
- [ ] Main image for this exhibition (`is_primary`, checkbox) [collapsed section] : C saved by this form | R shown after save

**Change Status**

- [ ] Reason (optional) (`(no name)`, textarea) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] More (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Change Status (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Closing (`href=# listener:click; script refs [data-status] [data-label] .exhibition-transition`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add image (`data-bs-toggle=collapse data-bs-target=#addImageForm`) : does what it says; result checked (section expands and collapses)
- [ ] Upload (`POST /exhibition/{id}/media`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Confirm (`#exhibitionConfirmStatus listener:click; script refs #exhibitionConfirmStatus`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Edit (`/exhibition/8/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Manage Objects (`/exhibition/8/objects`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Sections (`/exhibition/8/sections`) : does what it says; result checked (opens the right page/record)
- [ ] Storylines (`/exhibition/8/storylines`) : does what it says; result checked (opens the right page/record)
- [ ] Events (`/exhibition/8/events`) : does what it says; result checked (opens the right page/record)
- [ ] Checklists (`/exhibition/8/checklists`) : does what it says; result checked (opens the right page/record)
- [ ] Object List Report (`/exhibition/8/object-list`) : does what it says; result checked (opens the right page/record)
- [ ] Mineral Current (`/mineral-current`) : does what it says; result checked (opens the right page/record)
- [ ] Silent Dialogue (`/silent-dialogue`) : does what it says; result checked (opens the right page/record)
- [ ] Beyond the Horizon (`/beyond-the-horizon`) : does what it says; result checked (opens the right page/record)
- [ ] Open Road: A Gallery of Motorcars (`/collection-cars`) : does what it says; result checked (opens the right page/record)
- [ ] In Search of Peace (`/collection-peace`) : does what it says; result checked (opens the right page/record)
- [ ] Manage (`/exhibition/8/sections`) : does what it says; result checked (opens the right page/record)
- [ ] All (0) (`/exhibition/8/events`) : does what it says; result checked (opens the right page/record)
- [ ] Open (`/exhibition/8/checklists`) : does what it says; result checked (opens the right page/record)
- [ ] Object List (`/exhibition/8/object-list`) : does what it says; result checked (opens the right page/record)
- [ ] Export Objects (CSV) (`/exhibition/8/object-list/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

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

- [ ] (no label) (`template_id`, hidden, value=3, x4, one per row/form) : carried through on save with the right value

**Standard Planning Checklist Planning 0% 0/8 complete**

- [ ] Mark complete (`(no name)`, checkbox, x8, one per row/form) (CHECK: input has no name, value is never submitted; JS helper?) : C saved by this form | R shown after save

**Add Checklist Item**

- [ ] Checklist (`(no name)`, text, read-only) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : R shows the stored value (read-only on this form)
- [ ] Task Name (`name`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Category (`category`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Notes (`description`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Required (`is_required`, checkbox) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Create Checklist (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Standard Closing Checklist 11 items (`POST /exhibition/{id}/checklists`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Standard Installation Checklist 11 items (`POST /exhibition/{id}/checklists`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Standard Opening Checklist 6 items (`POST /exhibition/{id}/checklists`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Standard Planning Checklist 8 items (`POST /exhibition/{id}/checklists`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Add Item (`data-bs-toggle=modal data-bs-target=#addItemModal data-action=http://192.168.0.112:8090/exhibition/8/checklists/13/items`) : does what it says; result checked (dialog opens with the expected content)
- [ ] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Add Item (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S28. Edit Exhibition

Route: `GET exhibition/{id}/edit` (`ExhibitionController@edit`)
Checked at: `/exhibition/8/edit`

Views: `packages/ahg-exhibition/resources/views/edit.blade.php`, `packages/ahg-exhibition/resources/views/_form-fields.blade.php`

Forms:

- form 0: `POST /exhibition/8/edit` -> `ExhibitionController@edit` (edit)

### Fields

**Basic Information**

- [ ] Title (`title`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Subtitle (`subtitle`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Exhibition Type (`exhibition_type`, select, options: `$types` = $this->service->getTypes(); 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Project Code (`project_code`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Theme (`theme`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Description (`description`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Dates**

- [ ] Opening Date (`opening_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Closing Date (`closing_date`, date) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Venue & Team**

- [ ] Venue Name (`venue_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Curator (`curator_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Designer (`designer_name`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Organized By (`organized_by`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Status & Budget**

- [ ] Status (`status`, select, options: `$statuses` = $this->service->getStatuses(); 9 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Budget Amount (`budget_amount`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Currency (`budget_currency`, select, options: `$currencies` = $this->service->getCurrencies(); 18 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Expected Visitors (`expected_visitors`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Admission Fee (`admission_fee`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Free Admission (`is_free_admission`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off

**Notes**

- [ ] Internal Notes (`notes`, textarea) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `venue_id` (select, `_form-fields.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Save Changes (`POST /exhibition/{id}/edit`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/exhibition/8`) : does what it says; result checked (returns without saving)

## S29. Exhibition Events

Route: `GET exhibition/{id}/events` (`ExhibitionController@events`)
Checked at: `/exhibition/8/events`

Views: `packages/ahg-exhibition/resources/views/events.blade.php`

Forms:

- form 0: `POST /exhibition/8/events` -> `ExhibitionController@storeEvent` (action) [hidden: modal#addEventModal]
- form 1 #editEventForm: `POST (none: posts to self)` (action) [hidden: modal#editEventModal]

### Fields

**Add Event**

- [ ] Event Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Event Type (`event_type`, select, required, options: `($eventTypes ?? [])`; 11 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Date (`event_date`, date, required) [in dialog] : C saved by this form | R shown after save
- [ ] Start Time (`start_time`, time) [in dialog] : C saved by this form | R shown after save
- [ ] End Time (`end_time`, time) [in dialog] : C saved by this form | R shown after save
- [ ] Location (`location_notes`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Presenter (`presenter_name`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Capacity (`max_attendees`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Registration (`requires_registration`, checkbox) [in dialog] : C saved by this form | R shown after save
- [ ] Free Event (`is_free`, checkbox) [in dialog] : C saved by this form | R shown after save
- [ ] Ticket Price (`ticket_price`, number) [in dialoghidden until shown by script] : C saved by this form | R shown after save

**Edit Event**

- [ ] Event Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Event Type (`event_type`, select, required, options: `($eventTypes ?? [])`; 11 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Date (`event_date`, date, required) [in dialog] : C saved by this form | R shown after save
- [ ] Start Time (`start_time`, time) [in dialog] : C saved by this form | R shown after save
- [ ] End Time (`end_time`, time) [in dialog] : C saved by this form | R shown after save
- [ ] Location (`location_notes`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Presenter (`presenter_name`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Capacity (`max_attendees`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Registration (`requires_registration`, checkbox) [in dialog] : C saved by this form | R shown after save
- [ ] Free Event (`is_free`, checkbox) [in dialog] : C saved by this form | R shown after save
- [ ] Ticket Price (`ticket_price`, number) [in dialoghidden until shown by script] : C saved by this form | R shown after save

### Buttons and links

- [ ] Add Event (`data-bs-toggle=modal data-bs-target=#addEventModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] All (`/`) : does what it says; result checked (opens the right page/record)
- [ ] Upcoming (`/?filter=upcoming`) : does what it says; result checked (opens the right page/record)
- [ ] Past (`/?filter=past`) : does what it says; result checked (opens the right page/record)
- [ ] Schedule First Event (`data-bs-toggle=modal data-bs-target=#addEventModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Add Event (`POST /exhibition/{id}/events`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S30. Exhibition Object List

Route: `GET exhibition/{id}/object-list` (`ExhibitionController@objectList`)
Checked at: `/exhibition/8/object-list`

Views: `packages/ahg-exhibition/resources/views/object-list.blade.php`

### Buttons and links

- [ ] Print (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Export CSV (`/exhibition/8/object-list/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Row links x5 (`{fallbackPlaceholder}`, e.g. `/beyond-the-horizon`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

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

- [ ] (no label) (`slugs[]`, hidden, value=mineral-current, x5, one per row/form) : carried through on save with the right value
- [ ] (no label) (`show_qr`, hidden, value=1) : carried through on save with the right value

**Add Object to Exhibition**

- [ ] (no label) (`_form`, hidden, value=add_object) : carried through on save with the right value
- [ ] Search Objects (fills hidden `_form`, autocomplete) [in dialog] : C saved by this form | R shown after save
- [ ] Search Objects (`information_object_id`, hidden, value="") : carried through on save with the right value
- [ ] Section (`section_id`, select, options: `$sectionOptions`; 3 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Display Location (`display_position`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Display Notes (`installation_notes`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Insurance Value (`insurance_value`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Requires loan from another institution (`requires_loan`, checkbox) [in dialog] : C saved by this form | R shown after save
- [ ] Lender Institution (`lender_institution`, text) [in dialoghidden until shown by script] : C saved by this form | R shown after save

**Edit Object Placement**

- [ ] Section (`section_id`, select, options: `$sectionOptions`; 3 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Status (`status`, select, options: `($objectStatuses ?? [])`; 6 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Status change note (`status_notes`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Display Location (`display_position`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Display Notes (`installation_notes`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Display Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Insurance Value (`insurance_value`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Requires loan from another institution (`requires_loan`, hidden, value=0) : carried through on save with the right value
- [ ] Requires loan from another institution (`requires_loan`, checkbox) [in dialog] : C saved by this form | R shown after save
- [ ] Lender Institution (`lender_institution`, text) [in dialoghidden until shown by script] : C saved by this form | R shown after save

### Buttons and links

- [ ] Add Object (`data-bs-toggle=modal data-bs-target=#addObjectModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] All (`/`) : does what it says; result checked (opens the right page/record)
- [ ] Room 1: Portraits (`/?section=8`) : does what it says; result checked (opens the right page/record)
- [ ] Room 2: Landscapes (`/?section=9`) : does what it says; result checked (opens the right page/record)
- [ ] Item controls x5 (e.g. "Edit", "Edit") (`data-bs-toggle=modal data-bs-target=#editObjectModal data-action=http://192.168.0.112:8090/exhibition/8/objects/16`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Remove x5 (`POST /exhibition/{id}/objects/{objectId}/remove`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Print object labels with QR (5) (`POST /label/batch-print`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Add Object (`POST /exhibition/{id}/objects`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Row links x5 (`{fallbackPlaceholder}`, e.g. `/beyond-the-horizon`) : each opens the right record; result checked (opens the right page/record)
- [ ] Generate Object List (`/exhibition/8/object-list`) : does what it says; result checked (opens the right page/record)
- [ ] Manage Sections (`/exhibition/8/sections`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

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

- [ ] Section Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Subtitle (`subtitle`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Section Type (`section_type`, select, options: `($sectionTypes ?? [])`; 6 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Floor Level (`floor_level`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Gallery Name (`gallery_name`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Theme (`theme`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Display Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save

**Edit Section**

- [ ] Section Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Subtitle (`subtitle`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Section Type (`section_type`, select, options: `($sectionTypes ?? [])`; 6 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Floor Level (`floor_level`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Gallery Name (`gallery_name`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Theme (`theme`, text) [in dialog] : C saved by this form | R shown after save
- [ ] Display Order (`sequence_order`, number) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Add Section (`data-bs-toggle=modal data-bs-target=#addSectionModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Edit (`data-bs-toggle=modal data-bs-target=#editSectionModal data-action=http://192.168.0.112:8090/exhibition/8/sections/8`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Edit (`data-bs-toggle=modal data-bs-target=#editSectionModal data-action=http://192.168.0.112:8090/exhibition/8/sections/9`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Delete x2 (`POST /exhibition/{id}/sections/{sectionId}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Add Section (`POST /exhibition/{id}/sections`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Objects (`/exhibition/8/objects`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S33. Storylines & Narratives

Route: `GET exhibition/{id}/storylines` (`ExhibitionController@storylines`)
Checked at: `/exhibition/8/storylines`

Views: `packages/ahg-exhibition/resources/views/storylines.blade.php`

Forms:

- form 0: `POST /exhibition/8/storylines` -> `ExhibitionController@storeStoryline` (action) [hidden: modal#addStorylineModal]
- form 1 #editStorylineForm: `POST (none: posts to self)` (action) [hidden: modal#editStorylineModal]

### Fields

**Create Storyline**

- [ ] Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Type (`narrative_type`, select, options: `($narrativeTypes ?? [])`; 12 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Introduction (`introduction`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Target Audience (`target_audience`, select, options: `($audiences ?? [])`; 5 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Estimated Duration (minutes) (`estimated_duration_minutes`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Primary storyline (`is_primary`, checkbox) [in dialog] : C saved by this form | R shown after save

**Edit Storyline**

- [ ] Title (`title`, text, required) [in dialog] : C saved by this form | R shown after save
- [ ] Type (`narrative_type`, select, options: `($narrativeTypes ?? [])`; 12 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Description (`description`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Introduction (`introduction`, textarea) [in dialog] : C saved by this form | R shown after save
- [ ] Target Audience (`target_audience`, select, options: `($audiences ?? [])`; 5 on screen) [in dialog] : C saved by this form | R shown after save
- [ ] Estimated Duration (minutes) (`estimated_duration_minutes`, number) [in dialog] : C saved by this form | R shown after save
- [ ] Primary storyline (`is_primary`, checkbox) [in dialog] : C saved by this form | R shown after save

### Buttons and links

- [ ] Create Storyline (`data-bs-toggle=modal data-bs-target=#addStorylineModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Create First Storyline (`data-bs-toggle=modal data-bs-target=#addStorylineModal`) : does what it says; result checked (dialog opens with the expected content)
- [ ] (no text: btn-close) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Create Storyline (`POST /exhibition/{id}/storylines`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Save Changes (`POST (none: posts to self)`) [in collapsed/hidden section] : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S34. Explore our exhibitions

Route: `GET exhibitions` (`ExhibitionSpaceController@index`)
Checked at: `/exhibitions`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/index.blade.php`

### Buttons and links

- [ ] What's on - upcoming openings (`/whats-on`) : does what it says; result checked (opens the right page/record)
- [ ] Walk through x14 (`exhibition-space/{slug}/walkthrough`, e.g. `/exhibition-space/ahg-collection-twin/walkthrough`) : each opens the right record; result checked (opens the right page/record)
- [ ] Wayfinding x14 (`exhibition-space/{slug}/wayfinding`, e.g. `/exhibition-space/ahg-collection-twin/wayfinding`) : each opens the right record; result checked (opens the right page/record)
- [ ] Catalogue x14 (`exhibition-space/{slug}/catalogue`, e.g. `/exhibition-space/ahg-collection-twin/catalogue`) : each opens the right record; result checked (opens the right page/record)

## S35. Exhibition Dashboard

Route: `GET museum/exhibitions` (`ExhibitionController@index`)
Checked at: `/museum/exhibitions`

Views: `packages/ahg-exhibition/resources/views/index.blade.php`

Same screen as S1 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/museum/exhibitions` opens the same screen as S1 : does what it says; result checked (same heading, data and controls)

## S36. Reconstructions

Route: `GET reconstructions` (`ReconstructionController@gallery`)
Checked at: `/reconstructions`

Views: `packages/ahg-exhibition/resources/views/reconstruction/gallery.blade.php`

### Buttons and links

- [ ] See how it works (demonstration) (`/reconstructions/demo`) : does what it says; result checked (opens the right page/record)
- [ ] Watch it rebuild (`/reconstructions/1`) : does what it says; result checked (opens the right page/record)
- [ ] Walk the reconstruction (`/exhibition-space/the-crystal-palace-reconstruction/walkthrough`) : does what it says; result checked (opens the right page/record)

## S37. Demonstration: a lost building rebuilds itself

Route: `GET reconstructions/demo` (`ReconstructionController@demo`)
Checked at: `/reconstructions/demo`

Views: `packages/ahg-exhibition/resources/views/reconstruction/show.blade.php`, `packages/ahg-exhibition/resources/views/reconstruction/_player-js.blade.php`

### Fields

**(no section heading)**

- [ ] Timeline: c. 1905 (`(no name)`, range) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] All reconstructions (`/reconstructions`) : does what it says; result checked (opens the right page/record)
- [ ] Assembly (fragments accrete into the whole) (`listener:click; script refs [data-mode] data-mode=assembly .recon-mode-btn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Time-lapse (dated states cross-fade) (`listener:click; script refs [data-mode] data-mode=timelapse .recon-mode-btn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Pause (`#reconPlayPause listener:click; script refs #reconPlayPause`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Replay (`#reconReplay listener:click; script refs #reconReplay`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Walk through it → (`/exhibition-space/benson-collection/walkthrough`) : does what it says; result checked (opens the right page/record)

## S38. The Crystal Palace (demo - Lost Places #1323)

Route: `GET reconstructions/{id}` (`ReconstructionController@show`)
Checked at: `/reconstructions/1`

Views: `packages/ahg-exhibition/resources/views/reconstruction/show.blade.php`, `packages/ahg-exhibition/resources/views/reconstruction/_player-js.blade.php`

### Fields

**(no section heading)**

- [ ] Timeline: pre-1936 (`(no name)`, range) (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] All reconstructions (`/reconstructions`) : does what it says; result checked (opens the right page/record)
- [ ] Assembly (fragments accrete into the whole) (`listener:click; script refs [data-mode] data-mode=assembly .recon-mode-btn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Time-lapse (dated states cross-fade) (`listener:click; script refs [data-mode] data-mode=timelapse .recon-mode-btn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Pause (`#reconPlayPause listener:click; script refs #reconPlayPause`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Replay (`#reconReplay listener:click; script refs #reconReplay`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Walk through it → (`/exhibition-space/the-crystal-palace-reconstruction/walkthrough`) : does what it says; result checked (opens the right page/record)

## S39. What's on

Route: `GET whats-on` (`ExhibitionEventController@whatsOn`)
Checked at: `/whats-on`

Views: `packages/ahg-exhibition/resources/views/exhibition-space/whats-on.blade.php`

### Buttons and links

- [ ] Browse all exhibitions (`/exhibitions`) : does what it says; result checked (opens the right page/record)

## Flags

- [ ] GET route changes data: `exhibition-space/opening/{token}/join` - GET joins an opening (writes RSVP)
- [ ] S2 `exhibition-space/add`: hardcoded option list for `space_type` (hardcoded class constant (`ExhibitionSpaceService::SPACE_TYPES`))
- [ ] S2 `exhibition-space/add`: hardcoded option list for `capacity_unit` (hardcoded class constant (`ExhibitionSpaceService::CAPACITY_UNITS`))
- [ ] S8 `exhibition-space/{slug}`: empty option list for `information_object_id` (Information object)
- [ ] S11 `exhibition-space/{slug}/book/{placement}`: not rendered, no record in heratio_dev; verify with seeded data
- [ ] S12 `exhibition-space/{slug}/builder`: empty option list for an unnamed select (Initial size (units)) - probably filled by script when used
- [ ] S13 `exhibition-space/{slug}/catalogue`: control "Edge:0" (a) has no handler found
- [ ] S13 `exhibition-space/{slug}/catalogue`: control "Edge:3" (a) has no handler found
- [ ] S13 `exhibition-space/{slug}/catalogue`: control "Edge:1" (a) has no handler found
- [ ] S13 `exhibition-space/{slug}/catalogue`: control "Edge:2" (a) has no handler found
- [ ] S14 `exhibition-space/{slug}/companion`: page text contains "coming soon" (context: "camera AR (objects anchored where they physically stand) is coming soon - for now, scroll the objects in this room and a")
- [ ] S16 `exhibition-space/{slug}/edit`: hardcoded option list for `space_type` (hardcoded class constant (`ExhibitionSpaceService::SPACE_TYPES`))
- [ ] S16 `exhibition-space/{slug}/edit`: hardcoded option list for `capacity_unit` (hardcoded class constant (`ExhibitionSpaceService::CAPACITY_UNITS`))
- [ ] S18 `exhibition-space/{slug}/openings`: hardcoded option list for `status` (hardcoded class constant (`ExhibitionEventService::STATUSES`))
- [ ] S19 `exhibition-space/{slug}/plan`: empty option list for an unnamed select (Rotation (degrees)) - probably filled by script when used
- [ ] S19 `exhibition-space/{slug}/plan`: empty option list for an unnamed select ((no label)) - probably filled by script when used
- [ ] S20 `exhibition-space/{slug}/walkthrough`: page sends POST /exhibition-space/ahg-collection-twin/presence/beat on load (blocked by the crawl)
- [ ] S20 `exhibition-space/{slug}/walkthrough`: empty option list for an unnamed select (Narration voice) - probably filled by script when used
- [ ] S20 `exhibition-space/{slug}/walkthrough`: control "Item controls x109 (e.g. "1Dr Aurelius Benson -bust", "2The Benson Children")" (button) has no handler found

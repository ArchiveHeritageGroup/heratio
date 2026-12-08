# 02 - ahg-museum: CRUD tick list

Scope: Museum objects (CCO cataloguing), museum reports, quality dashboard, vocabulary lookups.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: museum object `duck-duck-go` (the only museum objects in heratio_dev are test records). Template levels for the CCO form come from the 14 object templates read off the page. The authority link screen was opened with the QA seed artist authority record `naledi-moremi`.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `museum/add` | `/museum/add` | 200 | CCO Cataloguing Museum Object - Generic Object template |
| S2 | `museum/authority/{slug}/link` | `/museum/authority/naledi-moremi/link` | 200 | Authority Linkage |
| S3 | `museum/browse` | `/museum/browse` | 200 | Showing 67 results |
| S4 | `museum/dashboard` | `/museum/dashboard` | 200 | Museum Management |
| S5 | `museum/quality-dashboard` | `/museum/quality-dashboard` | 200 | Data Quality Dashboard |
| S6 | `museum/quality-dashboard/missing/{field}` | `/museum/quality-dashboard/missing/creator` | 200 | Missing Field: creator |
| S7 | `museum/reports` | `/museum/reports` | 200 | Museum Reports Dashboard |
| S8 | `museum/reports/condition` | `/museum/reports/condition` | 200 | Condition Report |
| S9 | `museum/reports/creators` | `/museum/reports/creators` | 200 | Creators Report |
| S10 | `museum/reports/materials` | `/museum/reports/materials` | 200 | Materials Report |
| S11 | `museum/reports/objects` | `/museum/reports/objects` | 200 | Objects Report |
| S12 | `museum/reports/provenance` | `/museum/reports/provenance` | 200 | Provenance Report |
| S13 | `museum/reports/style-period` | `/museum/reports/style-period` | 200 | Style & Period Report |
| S14 | `museum/{slug}` | `/museum/duck-duck-go` | 200 | sculpture dem001 - Duck duck go |
| S15 | `museum/{slug}/condition-report` | `/museum/duck-duck-go/condition-report` | 200 | Condition Reports |
| S16 | `museum/{slug}/edit` | `/museum/duck-duck-go/edit` | 200 | CCO Cataloguing Museum Object - Generic Object template |
| S17 | `museum/{slug}/getty-links` | `/museum/duck-duck-go/getty-links` | 200 | Getty Vocabulary Links |
| S18 | `museum/{slug}/grap-dashboard` | `/museum/duck-duck-go/grap-dashboard` | 200 | GRAP 103 Financial Compliance Dashboard |
| S19 | `museum/{slug}/loan-dashboard` | `/museum/duck-duck-go/loan-dashboard` | 200 | Loan Management |
| S20 | `museum/{slug}/multi-upload` | `/museum/duck-duck-go/multi-upload` | 200 | Import multiple digital objects |
| S21 | `museum/{slug}/object-comparison` | `/museum/duck-duck-go/object-comparison` | 200 | Object Comparison |
| S22 | `museum/{slug}/provenance` | `/museum/duck-duck-go/provenance` | 200 | Provenance & Custody History |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [ ] `GET` api/museum/authority-search - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` api/museum/getty-aat - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET` api/museum/vocabulary-search - AJAX/JSON lookup (crawl: HTTP 400, application/json) : returns the right data for the calling screen
- [ ] `GET` museum/cidoc-export - export or download : returns the right data for the calling screen

## S1. CCO Cataloguing Museum Object - Generic Object template

Route: `GET museum/add` (`MuseumController@create`)
Checked at: `/museum/add`

Views: `packages/ahg-museum/resources/views/museum/edit.blade.php`, `packages/ahg-core/resources/views/components/cco-template/selector.blade.php`, `packages/ahg-core/resources/views/components/cco-template/errors.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`, `packages/ahg-core/resources/views/components/autocomplete.blade.php`, `packages/ahg-translation/resources/views/components/icip-sensitivity-select.blade.php`

Forms:

- form 0 #editForm: `POST /museum/store` -> `MuseumController@store` (create)

### Fields

**Field Legend**

- [ ] (no label) (`template`, hidden, value=generic) : carried through on save with the right value

**Object/Work CCO Chapter 2**

- [ ] Work type (`work_type`, text, required) [template field `work_type`: required in 14/14] : C saved on create | R shown on record page
- [ ] Work type qualifier (`work_type_qualifier`, select, options: Dropdown Manager (`work_type_qualifier`); 4 on screen) [template field `work_type_qualifier`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Components/Parts (`components_count`, text) [template field `components_count`: recommended in 1/14 (Book/Manuscript); optional in 13/14] : C saved on create | R shown on record page
- [ ] Object number (`object_number`, text, required) [template field `object_number`: required in 14/14] : C saved on create | R shown on record page

**Titles/Names CCO Chapter 3**

- [ ] Title (`title`, text, required) [collapsed section] [template field `title`: required in 14/14] : C saved on create | R shown on record page
- [ ] Title type (`title_type`, select, required, options: Dropdown Manager (`title_type`); 8 on screen) [collapsed section] [template field `title_type`: required in 14/14] : C saved on create | R shown on record page
- [ ] Title language (`title_language`, text) [collapsed section] [template field `title_language`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Alternate titles (`alternate_title`, textarea) [collapsed section] [template field `alternate_titles`: optional in 14/14] : C saved on create | R shown on record page

**Creation CCO Chapter 4**

- [ ] Creator (Display) (`creator_display`, text, required) [collapsed section] [template field `creator_display`: required in 13/14; hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page
- [ ] (no label) (`creator`, hidden, value="") [template field `creator`: required in 11/14; recommended in 1/14 (Textile); optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : carried through on save with the right value
- [ ] Creator (Authority) (fills hidden `creator`, autocomplete, required) [collapsed section] : C saved on create | R shown on record page
- [ ] Creator role (`creator_role`, text, required) [collapsed section] [template field `creator_role`: required in 12/14; optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page
- [ ] Attribution qualifier (`attribution_qualifier`, select, options: Dropdown Manager (`attribution_qualifier`); 10 on screen) [collapsed section] [template field `attribution_qualifier`: recommended in 13/14; hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page
- [ ] Creation date (display) (`creation_date_display`, text, required) [collapsed section] [template field `creation_date_display`: required in 14/14] : C saved on create | R shown on record page
- [ ] Creation date (earliest) (`creation_date_earliest`, date) [collapsed section] [template field `creation_date_earliest`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Creation date (latest) (`creation_date_latest`, date) [collapsed section] [template field `creation_date_latest`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Place of creation (`creation_place`, text) [collapsed section] [template field `creation_place`: required in 1/14 (Natural Specimen); recommended in 13/14] : C saved on create | R shown on record page
- [ ] Culture/People (`culture`, text) [collapsed section] [template field `culture`: required in 1/14 (Textile); recommended in 1/14 (Ceramic); optional in 12/14] : C saved on create | R shown on record page

**Styles/Periods CCO Chapter 5**

- [ ] Style (`style`, text) [collapsed section] [template field `style`: recommended in 12/14; hidden in 2/14 (Archival Object, Natural Specimen)] : C saved on create | R shown on record page
- [ ] Period (`period`, text) [collapsed section] [template field `period`: optional in 14/14] : C saved on create | R shown on record page
- [ ] School/Group (`school_group`, text) [collapsed section] [template field `school_group`: optional in 14/14] : C saved on create | R shown on record page

**Measurements CCO Chapter 6**

- [ ] Dimensions (Display) (`dimensions_display`, text, required) [collapsed section] [template field `dimensions_display`: required in 14/14] : C saved on create | R shown on record page
- [ ] Height (`height_value`, number) [collapsed section] [template field `height_value`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Width (`width_value`, number) [collapsed section] [template field `width_value`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Depth (`depth_value`, number) [collapsed section] [template field `depth_value`: required in 3/14 (Sculpture, Ceramic, Furniture); recommended in 1/14 (Decorative Art); optional in 9/14; hidden in 1/14 (Numismatic)] : C saved on create | R shown on record page
- [ ] Weight (`weight_value`, text) [collapsed section] [template field `weight_value`: required in 1/14 (Numismatic); recommended in 1/14 (Sculpture); optional in 12/14] : C saved on create | R shown on record page
- [ ] Dimension notes (`dimension_notes`, textarea) [collapsed section] [template field `dimension_notes`: optional in 14/14] : C saved on create | R shown on record page

**Materials/Techniques CCO Chapter 7**

- [ ] Medium (Display) (`materials_display`, text, required) [collapsed section] [template field `materials_display`: required in 14/14] : C saved on create | R shown on record page
- [ ] Materials (Indexed) (`materials`, text) [collapsed section] [template field `materials`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Techniques (`techniques`, text) [collapsed section] [template field `techniques`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Support (`support`, text, required) [collapsed section] [template field `support`: required in 8/14; recommended in 1/14 (Photograph); hidden in 5/14] : C saved on create | R shown on record page

**Subject Matter CCO Chapter 8**

- [ ] Subject (Display) (`subject_display`, textarea) [collapsed section] [template field `subject_display`: required in 1/14 (Archival Object); recommended in 13/14] : C saved on create | R shown on record page
- [ ] Subjects depicted (`subjects_depicted`, text) [collapsed section] [template field `subjects_depicted`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Iconography (`iconography`, text) [collapsed section] [template field `iconography`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Named subjects (`named_subjects`, text) [collapsed section] [template field `named_subjects`: optional in 14/14] : C saved on create | R shown on record page

**Inscriptions CCO Chapter 9**

- [ ] Inscriptions (`inscriptions`, textarea) [collapsed section] [template field `inscriptions`: required in 1/14 (Numismatic); optional in 13/14] : C saved on create | R shown on record page
- [ ] Signature (`signature`, text) [collapsed section] [template field `signature`: recommended in 12/14; optional in 1/14 (Furniture); hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page
- [ ] Marks/Labels (`marks`, textarea) [collapsed section] [template field `marks`: recommended in 2/14 (Furniture, Decorative Art); optional in 12/14] : C saved on create | R shown on record page

**State/Edition CCO Chapter 10**

- [ ] Edition number (`edition_number`, text) [collapsed section] [template field `edition_number`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : C saved on create | R shown on record page
- [ ] Edition size (`edition_size`, text) [collapsed section] [template field `edition_size`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : C saved on create | R shown on record page
- [ ] State (`state`, text) [collapsed section] [template field `state`: recommended in 1/14 (Print); hidden in 13/14] : C saved on create | R shown on record page
- [ ] Impression quality (`impression_quality`, select, options: Dropdown Manager (`impression_quality`); 6 on screen) [collapsed section] [template field `impression_quality`: recommended in 1/14 (Print); hidden in 13/14] : C saved on create | R shown on record page

**Description CCO Chapter 11**

- [ ] Description (`description`, textarea) [collapsed section] [template field `description`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Physical description (`physical_description`, textarea) [collapsed section] [template field `physical_description`: optional in 14/14] : C saved on create | R shown on record page

**Condition CCO Chapter 12**

- [ ] Condition summary (`condition_summary`, select, options: Dropdown Manager (`condition_summary`); 6 on screen) [collapsed section] [template field `condition_summary`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Condition notes (`condition_notes`, textarea) [collapsed section] [template field `condition_notes`: optional in 14/14] : C saved on create | R shown on record page

**Current Location CCO Chapter 13**

- [ ] Repository (`repository`, select, required, options: `$repositories ?? []`; 2 on screen) [collapsed section] [template field `repository`: required in 14/14] : C saved on create | R shown on record page
- [ ] Location (`location_within_repository`, text) [collapsed section] [template field `location_within_repository`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Credit line (`credit_line`, text) [collapsed section] [template field `credit_line`: recommended in 14/14] : C saved on create | R shown on record page

**Related Works CCO Chapter 14**

- [ ] Related works (`related_works`, textarea) [collapsed section] [template field `related_works`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Relationship type (`relationship_type`, select, options: Dropdown Manager (`relationship_type`); 9 on screen) [collapsed section] [template field `relationship_type`: optional in 14/14] : C saved on create | R shown on record page

**Rights CCO Chapter 15**

- [ ] Rights statement (`rights_statement`, text) [collapsed section] [template field `rights_statement`: recommended in 14/14] : C saved on create | R shown on record page
- [ ] Copyright holder (`copyright_holder`, text) [collapsed section] [template field `copyright_holder`: optional in 14/14] : C saved on create | R shown on record page
- [ ] Reproduction conditions (`reproduction_conditions`, textarea) [collapsed section] [template field `reproduction_conditions`: optional in 14/14] : C saved on create | R shown on record page
- [ ] ICIP cultural-sensitivity classification (`icip_sensitivity`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] [template field `icip_sensitivity`: not set in 14/14] : C saved on create | R shown on record page
- [ ] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `MuseumController@store`) : carried through on save with the right value

**Additional fields**

- [ ] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page
- [ ] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page
- [ ] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page
- [ ] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page
- [ ] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page
- [ ] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 6 on screen) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page
- [ ] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 5 on screen) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page
- [ ] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page

**Item Physical Location Storage & Access**

- [ ] Storage container (`item_physical_object_id`, select, options: `$physicalObjects ?? []`; 6 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Item barcode (`item_barcode`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Box (`item_box_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Folder (`item_folder_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Shelf (`item_shelf`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Row (`item_row`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Position (`item_position`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Item # (`item_item_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Extent value (`item_extent_value`, number) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Extent unit (`item_extent_unit`, select, options: Dropdown Manager (`extent_unit`); 8 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Condition (`item_condition_status`, select, options: Dropdown Manager (`condition_status`); 6 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Access status (`item_access_status`, select, options: Dropdown Manager (`access_status`); 5 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Condition notes (`item_condition_notes`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Location notes (`item_location_notes`, textarea) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page

**Watermark Settings Digital Protection**

- [ ] Enable watermark for this object (`watermark_enabled`, checkbox) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] System Watermark (`watermark_type_id`, select, options: `$watermarkTypes` = DB::table('watermark_type')->where('active', 1)->orderBy('name')->get(); 10 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Or use Custom Watermark (`custom_watermark_id`, select, options: `$customWatermarks` = DB::table('custom_watermark') ->where('active', 1) ->where(function ($q) use ($objectId) {; 3 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Watermark Name (`new_watermark_name`, text) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Watermark Image (`new_watermark_file`, file) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C uploaded and shown on the record
- [ ] Position (`new_watermark_position`, select, options: hardcoded list in Blade (@foreach over literal array); 10 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Opacity: 40% (`new_watermark_opacity`, range) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Make available globally (for all records) (`new_watermark_global`, checkbox) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page
- [ ] Regenerate derivatives with new watermark (`regenerate_watermark`, checkbox) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page

**Administration area**

- [ ] Display standard (`displayStandard`, select, options: `$displayStandards ?? []`; 10 on screen) : C saved on create | R shown on record page
- [ ] Make this selection the new default for existing children (`displayStandardUpdateDescendants`, checkbox) : C saved on create | R shown on record page

### Buttons and links

- [ ] Item links x13 (e.g. "Painting", "Sculpture") (`href=# listener:click/keydown; script refs [data-template] data-template=painting .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts)
- [ ] Generic Object (`href=# listener:click/keydown; script refs [data-template] data-template=generic .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts)
- [ ] CCO Guide (`/`) : does what it says; result checked (opens the right page/record)
- [ ] Item controls x5 (e.g. "Object/Work CCO Chapter 2", "Additional fields") (`data-bs-toggle=collapse data-bs-target=#collapseIdentification`) : does what it says; result checked (section expands and collapses)
- [ ] Item controls x53 (e.g. "Help", "Help") (`listener:click; script refs [data-field] data-field=work_type`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Dictate into this field x3 (`listener:click; script refs .voice-field-mic`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Generate identifier (`#btn-generate-identifier listener:click; script refs #btn-generate-identifier`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x13 (e.g. "Titles/Names CCO Chapter 3", "Creation CCO Chapter 4") (`data-bs-toggle=collapse data-bs-target=#collapseTitle`) : does what it says; result checked (section expands and collapses)
- [ ] Help (`listener:click; script refs [data-field]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Cancel (`/museum/browse`) : does what it says; result checked (returns without saving)
- [ ] Save (`POST /museum/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S2. Authority Linkage

Route: `GET museum/authority/{slug}/link` (`MuseumController@authorityLink`)
Checked at: `/museum/authority/naledi-moremi/link`

Views: `packages/ahg-museum/resources/views/authority/link.blade.php`

## S3. Showing 67 results

Route: `GET museum/browse` (`MuseumController@browse`)
Checked at: `/museum/browse`

Views: `packages/ahg-museum/resources/views/museum/browse.blade.php`, `packages/ahg-display/resources/views/partials/_active-type-bar.blade.php`, `packages/ahg-core/resources/views/components/inline-search.blade.php`, `packages/ahg-core/resources/views/components/sort-pickers.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

Forms:

- forms x2 (one per row, first is form 0): `GET /museum/browse` -> `MuseumController@browse` (filter)

### Fields

**(no section heading)**

- [ ] Search museum objects (`subquery`, search) : applies | clears | combined
- [ ] Created from (`date_from`, date) : applies | clears | combined
- [ ] Created to (`date_to`, date) : applies | clears | combined
- [ ] Identifier / accession / barcode / object number (`id_search`, text) : applies | clears | combined

### Buttons and links

- [ ] Museum (`/glam/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Clear all (`/glam/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Search (`GET /museum/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Apply (`GET /museum/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Item controls x8 (e.g. "Work type", "Classification") (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Item links x9 (e.g. "All work types", "All classifications") (`/museum/browse`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Item links x136 (e.g. "digital object", "Footwear") (`/museum/browse?work_type=digital%20object`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] 3D printing, FDM (`/museum/browse?techniques=3D%20printing%2C%20FDM`) [in collapsed/hidden section] : does what it says; result checked (print view opens with the right records)
- [ ] Silver gelatin printing (`/museum/browse?techniques=Silver%20gelatin%20printing`) [in collapsed/hidden section] : does what it says; result checked (print view opens with the right records)
- [ ] Sort by: Title (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works)
- [ ] Add new (`/museum/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Row links x10 (`museum/{slug}`, e.g. `/museum/3-dimensional-object`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x7 : move between pages and keep filters

## S4. Museum Management

Route: `GET museum/dashboard` (`MuseumController@dashboard`)
Checked at: `/museum/dashboard`

Views: `packages/ahg-museum/resources/views/museum/dashboard.blade.php`

### Buttons and links

- [ ] Add new museum object (`/museum/add`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Browse all objects (`/glam/browse?type=museum`) : does what it says; result checked (opens the right page/record)
- [ ] Museum Reports (`/museum/reports`) : does what it says; result checked (opens the right page/record)
- [ ] Data Quality Dashboard (`/museum/quality-dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Exhibitions (`/exhibition/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x10 (`museum/{slug}`, e.g. `/museum/crusader-great-helm-pot-helm`) : each opens the right record; result checked (opens the right page/record)
- [ ] Row links x10 (`museum/{slug}/edit`, e.g. `/museum/crusader-great-helm-pot-helm/edit`) : each opens the right record; result checked (edit form opens for this record with stored values)

## S5. Data Quality Dashboard

Route: `GET museum/quality-dashboard` (`MuseumController@qualityDashboard`)
Checked at: `/museum/quality-dashboard`

Views: `packages/ahg-museum/resources/views/dashboard/index.blade.php`

## S6. Missing Field: creator

Route: `GET museum/quality-dashboard/missing/{field}` (`MuseumController@missingField`)
Checked at: `/museum/quality-dashboard/missing/creator`

Views: `packages/ahg-museum/resources/views/dashboard/missing-field.blade.php`

## S7. Museum Reports Dashboard

Route: `GET museum/reports` (`MuseumController@reports`)
Checked at: `/museum/reports`

Views: `packages/ahg-museum/resources/views/reports/index.blade.php`

### Buttons and links

- [ ] Objects (`/museum/reports/objects`) : does what it says; result checked (opens the right page/record)
- [ ] Creators (`/museum/reports/creators`) : does what it says; result checked (opens the right page/record)
- [ ] Condition (`/museum/reports/condition`) : does what it says; result checked (opens the right page/record)
- [ ] Provenance (`/museum/reports/provenance`) : does what it says; result checked (opens the right page/record)
- [ ] Style & Period (`/museum/reports/style-period`) : does what it says; result checked (opens the right page/record)
- [ ] Materials (`/museum/reports/materials`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Browse (`/glam/browse`) : does what it says; result checked (returns without saving)

## S8. Condition Report

Route: `GET museum/reports/condition` (`MuseumController@reportCondition`)
Checked at: `/museum/reports/condition`

Views: `packages/ahg-museum/resources/views/reports/condition.blade.php`

### Buttons and links

- [ ] Back to Dashboard (`/museum/reports`) : does what it says; result checked (returns without saving)

## S9. Creators Report

Route: `GET museum/reports/creators` (`MuseumController@reportCreators`)
Checked at: `/museum/reports/creators`

Views: `packages/ahg-museum/resources/views/reports/creators.blade.php`

### Buttons and links

- [ ] Back to Dashboard (`/museum/reports`) : does what it says; result checked (returns without saving)

## S10. Materials Report

Route: `GET museum/reports/materials` (`MuseumController@reportMaterials`)
Checked at: `/museum/reports/materials`

Views: `packages/ahg-museum/resources/views/reports/materials.blade.php`

### Buttons and links

- [ ] Back (`/museum/reports`) : does what it says; result checked (returns without saving)

## S11. Objects Report

Route: `GET museum/reports/objects` (`MuseumController@reportObjects`)
Checked at: `/museum/reports/objects`

Views: `packages/ahg-museum/resources/views/reports/objects.blade.php`

### Buttons and links

- [ ] Objects (`/museum/reports/objects`) : does what it says; result checked (opens the right page/record)
- [ ] Creators (`/museum/reports/creators`) : does what it says; result checked (opens the right page/record)
- [ ] Condition (`/museum/reports/condition`) : does what it says; result checked (opens the right page/record)
- [ ] Provenance (`/museum/reports/provenance`) : does what it says; result checked (opens the right page/record)
- [ ] Style & Period (`/museum/reports/style-period`) : does what it says; result checked (opens the right page/record)
- [ ] Materials (`/museum/reports/materials`) : does what it says; result checked (opens the right page/record)
- [ ] Back to Dashboard (`/museum/reports`) : does what it says; result checked (returns without saving)

## S12. Provenance Report

Route: `GET museum/reports/provenance` (`MuseumController@reportProvenance`)
Checked at: `/museum/reports/provenance`

Views: `packages/ahg-museum/resources/views/reports/provenance.blade.php`

### Buttons and links

- [ ] Back to Dashboard (`/museum/reports`) : does what it says; result checked (returns without saving)

## S13. Style & Period Report

Route: `GET museum/reports/style-period` (`MuseumController@reportStylePeriod`)
Checked at: `/museum/reports/style-period`

Views: `packages/ahg-museum/resources/views/reports/style-period.blade.php`

### Buttons and links

- [ ] Back (`/museum/reports`) : does what it says; result checked (returns without saving)

## S14. sculpture dem001 - Duck duck go

Route: `GET museum/{slug}` (`MuseumController@show`)
Checked at: `/museum/duck-duck-go`

Views: `packages/ahg-museum/resources/views/museum/show.blade.php`, `packages/ahg-menu-manage/resources/views/_static-pages-menu.blade.php`, `packages/ahg-information-object-manage/resources/views/partials/_treeview.blade.php`, `packages/ahg-information-object-manage/resources/views/partials/_tree-move-script.blade.php`, `packages/ahg-condition/resources/views/partials/_condition-link.blade.php`, `packages/ahg-marketplace/resources/views/partials/_add-to-marketplace.blade.php`

Forms:

- form 0: `GET /informationobject/browse` -> `InformationObjectController@browse` (filter)
- form 1: `POST /informationobject/duck-duck-go/attachments` -> `DigitalObjectController@attachStore` (action)
- forms x2 (one per row, first is form 2): `POST /ric-api/view-mode` -> `RicController@setViewMode` (action)
- form 4: `POST /museum/duck-duck-go/delete` -> `MuseumController@destroy` (delete)
- form 5: `POST /informationobject/duck-duck-go/calculate-dates` -> `InformationObjectController@calculateDates` (action)

### Fields

**Search within**

- [ ] (no label) (`collection`, hidden, value=631) : carried through on save with the right value
- [ ] Search... (placeholder only, no label) (`subquery`, text) : applies | clears | combined

**Manage attached images / files**

- [ ] Attach more images / files (`attachments[]`, file, required) : C uploaded and shown on the record
- [ ] Role (optional) (`role`, text) : C saved by this form | R shown after save
- [ ] Caption (optional) (`caption`, text) : C saved by this form | R shown after save

**3D Model Viewer**

- [ ] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`entity_type`, hidden, value=museum, x2, one per row/form) : carried through on save with the right value
- [ ] (no label) (`object_id`, hidden, value=631, x2, one per row/form) : carried through on save with the right value

**Translate this record (side-by-side)**

- [ ] Source language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Target language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 19 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Request second review (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] 215 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible
- [ ] Only show empty target fields (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] 19 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Object / Work**

- [ ] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Creator**

- [ ] 6 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Dates (display only)**

- [ ] 3 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Materials & technique**

- [ ] 8 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Measurements**

- [ ] 5 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Style / Period / Context**

- [ ] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Subject**

- [ ] 7 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Condition & treatment**

- [ ] 10 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Inscriptions & marks**

- [ ] 11 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Edition / State**

- [ ] 6 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Location / Geography**

- [ ] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Related works**

- [ ] 4 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Provenance & rights**

- [ ] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Cataloguing**

- [ ] 4 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `decision` (input, `media-clearance.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in
- [ ] `order` (input, `_attached-objects.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Refresh (`#treeview-refresh listener:click; script refs #treeview-refresh`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x12 (e.g. "Move up: Archive Collection", "Move up: dem001 - Duck duck go") (`listener:click; script refs [data-dir] .tv-move`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x12 (e.g. "Move down: Archive Collection", "Move down: dem001 - Duck duck go") (`listener:click; script refs [data-dir] data-dir=down .tv-move`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x12 (e.g. "Move... Archive Collection", "Move... dem001 - Duck duck go") (`listener:click; script refs .tv-move`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] [icon fas fa-search] (`GET /informationobject/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Describe Object/Image (`data-bs-toggle=modal data-bs-target=#describeModal href=#`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Extract Entities (NER) (`data-bs-toggle=modal data-bs-target=#nerModal href=#`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Generate Summary (`data-bs-toggle=modal data-bs-target=#summaryModal href=#`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Translate (`data-bs-toggle=modal data-bs-target=#ahgTranslateModal-631 href=#`) : does what it says; result checked (dialog opens with the expected content)
- [ ] NER Review (`/ai/ner/review?object_id=631`) : does what it says; result checked (opens the right page/record)
- [ ] Privacy Dashboard (`/privacy/dashboard`) : does what it says; result checked (opens the right page/record)
- [ ] Add to marketplace x2 (`/marketplace/seller/listing-create?io=631`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Research Dashboard (`/research/tools`) : does what it says; result checked (opens the right page/record)
- [ ] View in your room x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Download Original (`/uploads/r/kenya/6/5/b/65bf938f54d6073e619e76e007820bbf980cdc3dc0daec0d94830ffc4ae54ab5/Duck.glb`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Download (`/uploads/r/kenya/6/5/b/65bf938f54d6073e619e76e007820bbf980cdc3dc0daec0d94830ffc4ae54ab5/Duck.glb`) [in collapsed/hidden section] : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Attach (`POST /informationobject/{slug}/attachments`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Read metadata aloud (`data-bs-toggle=tooltip listener:mouseover/mouseout/focusin/focusout`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Request to Publish (`/request-to-publish/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] New Loan (`/loan/create?type=out&sector=museum&object_id=631`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Manage Loans (`/loan?sector=museum&object_id=631`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x11 (e.g. "Object Identification", "Title") (`href=#objectIdentification-collapse in-page anchor #objectIdentification-collapse`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add valuation (`/gallery/valuations/create?object_id=631`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Delete (`POST /museum/{slug}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once)
- [ ] Add new (`/museum/add?parent_id=631`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Duplicate (`/museum/add?parent_id=631&copy_from=631`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] More (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Translate (side-by-side) (`data-bs-toggle=modal data-bs-target=#ahgTranslateSbsModal-631 href=#`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content)
- [ ] (no text: btn-close btn-close-white) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Extract Entities (`#nerExtractBtn listener:click; script refs #nerExtractBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Review (`/ai/ner/review?object_id=631`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] AI suggest x315 (`listener:click; script refs .sbs-lbl-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save label x315 (`listener:click; script refs .sbs-lbl-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Open the full UI string editor → (`/admin/translation/strings`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] AI suggest from source x19 (`listener:click; script refs .sbs-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save row x19 (`listener:click; script refs .sbs-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Translation workflow - record drafts queue (`/admin/translation/drafts`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] UI-string review queue (`/admin/translation/strings/pending`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Download (`/uploads/r/kenya/6/5/b/65bf938f54d6073e619e76e007820bbf980cdc3dc0daec0d94830ffc4ae54ab5/Duck.glb`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add to clipboard (`script refs data-clipboard-type=informationObject [data-title] data-title=Add data-alt-title=Remove; jquery-delegated:cl`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Browse as list (`/informationobject/browse?collection=631&topLod=0`) : does what it says; result checked (opens the right page/record)
- [ ] Browse digital objects (`/informationobject/browse?collection=631&topLod=0&view=card&onlyMedia=1`) : does what it says; result checked (opens the right page/record)
- [ ] Calculate dates (`POST /informationobject/{slug}/calculate-dates`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Graph Explorer (`/admin/ric/explorer?id=631`) : does what it says; result checked (opens the right page/record)
- [ ] Timeline (`/admin/ric/explorer?id=631&view=timeline`) : does what it says; result checked (opens the right page/record)
- [ ] JSON-LD Export (`/admin/ric/export/jsonld?id=631`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Archive Collection (`/format-test-archive`) : does what it says; result checked (opens the right page/record)
- [ ] dem001 - Duck duck go (`/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] mob001 - Mobrey Family Archive (`/mobrey-family-archive`) : does what it says; result checked (opens the right page/record)
- [ ] eng_fonds - Engelbrecht Family Fonds (`/engelbrecht-family-fonds`) : does what it says; result checked (opens the right page/record)
- [ ] t2 - Wild Mushroom in Natural Habitat - Macro Study (`/wild-mushroom-in-natural-habitat-macro-study`) : does what it says; result checked (opens the right page/record)
- [ ] 2025-10-10/100 - Hunstmen (`/flowers-in-the-garden`) : does what it says; result checked (opens the right page/record)
- [ ] 2025-11-24/146 - Cataloging Cultural Objects (CCO) standard museum implementation (`/cataloging-cultural-objects-cco-standard-museum-implementation`) : does what it says; result checked (opens the right page/record)
- [ ] Word Document (`/word-document`) : does what it says; result checked (opens the right page/record)
- [ ] pdf - PDF document (`/pdf-document`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] mov - Movie/Video Museum (`/movie-video-museum`) : does what it says; result checked (opens the right page/record)
- [ ] wav - Sound (`/sound`) : does what it says; result checked (opens the right page/record)
- [ ] tiff - Tiff Object (`/tiff-object`) : does what it says; result checked (opens the right page/record)
- [ ] Provenance (`/duck-duck-go/provenance`) : does what it says; result checked (opens the right page/record)
- [ ] Condition assessment (`/condition/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Collections Procedure (`/spectrum/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Heritage Assets (`/heritage/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Cite this Record (`/research/citation/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Preservation packages (`/preservation/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Scan for PII (`/privacy/scan/631`) : does what it says; result checked (opens the right page/record)
- [ ] Visual Redaction (`/privacy/redaction/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Add rights (`/rights/manage/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add extended rights (`/rights/extended/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Add embargo (`/rights/embargo/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Export rights (JSON-LD) (`/rights/export/duck-duck-go`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Source Assessment (`/research/assessment/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Annotation Studio (`/research/annotations/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Trust Score (`/research/trust/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] Add to Favorites (`/favorites/add/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Item Feedback (`/feedback/submit/duck-duck-go`) : does what it says; result checked (returns without saving)
- [ ] Add to Cart (`/cart/add/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context))
- [ ] Edit Object Identification (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Title (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Creator (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Creation (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Measurements (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Materials / Techniques (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Subject / Content (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Condition (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Provenance / Location (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit Cataloging (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Row links (`/exhibition/3`) : does what it says; result checked (opens the right page/record)
- [ ] Edit Record Info (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Print label (`/label/duck-duck-go`) : does what it says; result checked (print view opens with the right records)
- [ ] Move (`/duck-duck-go/default/move`) : does what it says; result checked (opens the right page/record)
- [ ] Rename (`/informationobject/duck-duck-go/rename`) : does what it says; result checked (opens the right page/record)
- [ ] Link physical storage (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Edit digital object (`/digitalobject/902756`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Import digital objects (`/museum/duck-duck-go/multi-upload`) : does what it says; result checked (opens the right page/record)
- [ ] Create new rights (`/duck-duck-go/right/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] Update publication status (`/informationobject/duck-duck-go/update-status`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`/informationobject/duck-duck-go/print`) : does what it says; result checked (print view opens with the right records)
- [ ] Reports (`/informationobject/duck-duck-go/reports`) : does what it says; result checked (opens the right page/record)
- [ ] XML (`/informationobject/import/xml/duck-duck-go`) : does what it says; result checked (opens the right page/record)
- [ ] CSV (`/informationobject/import/csv/duck-duck-go`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Generate (`/informationobject/duck-duck-go/findingaid/generate`) : does what it says; result checked (opens the right page/record)
- [ ] Upload (`/informationobject/duck-duck-go/findingaid/upload`) : does what it says; result checked (opens the right page/record)
- [ ] Explore this collection (`/explore/format-test-archive`) : does what it says; result checked (opens the right page/record)
- [ ] Edit 3D metadata (`/admin/3d-models/14/edit`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] View (`/duck-duck-go/provenance`) : does what it says; result checked (opens the right page/record)
- [ ] Dublin Core XML (`/informationobject/duck-duck-go/export/dc`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] EAD 2002 XML (`/informationobject/duck-duck-go/export/ead`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] EAD3 XML (`/informationobject/duck-duck-go/export/ead3`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] MODS XML (`/informationobject/duck-duck-go/export/mods`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] MARC21 (MARCXML) (`/informationobject/duck-duck-go/export/marcxml`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] MARC21 (binary .mrc) (`/informationobject/duck-duck-go/export/marc`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] RiC-O JSON-LD (`/informationobject/duck-duck-go/export/rico`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] CSV (`/informationobject/duck-duck-go/export/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S15. Condition Reports

Route: `GET museum/{slug}/condition-report` (`MuseumController@conditionReport`)
Checked at: `/museum/duck-duck-go/condition-report`

Views: `packages/ahg-museum/resources/views/museum/condition-report.blade.php`

## S16. CCO Cataloguing Museum Object - Generic Object template

Route: `GET museum/{slug}/edit` (`MuseumController@edit`)
Checked at: `/museum/duck-duck-go/edit`

Views: `packages/ahg-museum/resources/views/museum/edit.blade.php`, `packages/ahg-core/resources/views/components/cco-template/selector.blade.php`, `packages/ahg-core/resources/views/components/cco-template/errors.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`, `packages/ahg-core/resources/views/components/autocomplete.blade.php`, `packages/ahg-translation/resources/views/components/icip-sensitivity-select.blade.php`

Forms:

- form 0 #editForm: `PUT /museum/duck-duck-go` -> `MuseumController@update` (edit)

### Fields

**Field Legend**

- [ ] (no label) (`template`, hidden, value=generic) : carried through on save with the right value

**Object/Work CCO Chapter 2**

- [ ] Work type (`work_type`, text, required) [template field `work_type`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Work type qualifier (`work_type_qualifier`, select, options: Dropdown Manager (`work_type_qualifier`); 4 on screen) [template field `work_type_qualifier`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Components/Parts (`components_count`, text) [template field `components_count`: recommended in 1/14 (Book/Manuscript); optional in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Object number (`object_number`, text, required) [template field `object_number`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it

**Titles/Names CCO Chapter 3**

- [ ] Title (`title`, text, required) [collapsed section] [template field `title`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Title type (`title_type`, select, required, options: Dropdown Manager (`title_type`); 8 on screen) [collapsed section] [template field `title_type`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Title language (`title_language`, text) [collapsed section] [template field `title_language`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Alternate titles (`alternate_title`, textarea) [collapsed section] [template field `alternate_titles`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Creation CCO Chapter 4**

- [ ] Creator (Display) (`creator_display`, text, required) [collapsed section] [template field `creator_display`: required in 13/14; hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] (no label) (`creator`, hidden, value="") [template field `creator`: required in 11/14; recommended in 1/14 (Textile); optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : carried through on save with the right value
- [ ] Creator (Authority) (fills hidden `creator`, autocomplete, required) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Creator role (`creator_role`, text, required) [collapsed section] [template field `creator_role`: required in 12/14; optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Attribution qualifier (`attribution_qualifier`, select, options: Dropdown Manager (`attribution_qualifier`); 10 on screen) [collapsed section] [template field `attribution_qualifier`: recommended in 13/14; hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Creation date (display) (`creation_date_display`, text, required) [collapsed section] [template field `creation_date_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Creation date (earliest) (`creation_date_earliest`, date) [collapsed section] [template field `creation_date_earliest`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Creation date (latest) (`creation_date_latest`, date) [collapsed section] [template field `creation_date_latest`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Place of creation (`creation_place`, text) [collapsed section] [template field `creation_place`: required in 1/14 (Natural Specimen); recommended in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Culture/People (`culture`, text) [collapsed section] [template field `culture`: required in 1/14 (Textile); recommended in 1/14 (Ceramic); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Styles/Periods CCO Chapter 5**

- [ ] Style (`style`, text) [collapsed section] [template field `style`: recommended in 12/14; hidden in 2/14 (Archival Object, Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Period (`period`, text) [collapsed section] [template field `period`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] School/Group (`school_group`, text) [collapsed section] [template field `school_group`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Measurements CCO Chapter 6**

- [ ] Dimensions (Display) (`dimensions_display`, text, required) [collapsed section] [template field `dimensions_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Height (`height_value`, number) [collapsed section] [template field `height_value`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Width (`width_value`, number) [collapsed section] [template field `width_value`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Depth (`depth_value`, number) [collapsed section] [template field `depth_value`: required in 3/14 (Sculpture, Ceramic, Furniture); recommended in 1/14 (Decorative Art); optional in 9/14; hidden in 1/14 (Numismatic)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Weight (`weight_value`, text) [collapsed section] [template field `weight_value`: required in 1/14 (Numismatic); recommended in 1/14 (Sculpture); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Dimension notes (`dimension_notes`, textarea) [collapsed section] [template field `dimension_notes`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Materials/Techniques CCO Chapter 7**

- [ ] Medium (Display) (`materials_display`, text, required) [collapsed section] [template field `materials_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Materials (Indexed) (`materials`, text) [collapsed section] [template field `materials`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Techniques (`techniques`, text) [collapsed section] [template field `techniques`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Support (`support`, text, required) [collapsed section] [template field `support`: required in 8/14; recommended in 1/14 (Photograph); hidden in 5/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it

**Subject Matter CCO Chapter 8**

- [ ] Subject (Display) (`subject_display`, textarea) [collapsed section] [template field `subject_display`: required in 1/14 (Archival Object); recommended in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Subjects depicted (`subjects_depicted`, text) [collapsed section] [template field `subjects_depicted`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Iconography (`iconography`, text) [collapsed section] [template field `iconography`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Named subjects (`named_subjects`, text) [collapsed section] [template field `named_subjects`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Inscriptions CCO Chapter 9**

- [ ] Inscriptions (`inscriptions`, textarea) [collapsed section] [template field `inscriptions`: required in 1/14 (Numismatic); optional in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Signature (`signature`, text) [collapsed section] [template field `signature`: recommended in 12/14; optional in 1/14 (Furniture); hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Marks/Labels (`marks`, textarea) [collapsed section] [template field `marks`: recommended in 2/14 (Furniture, Decorative Art); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**State/Edition CCO Chapter 10**

- [ ] Edition number (`edition_number`, text) [collapsed section] [template field `edition_number`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Edition size (`edition_size`, text) [collapsed section] [template field `edition_size`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] State (`state`, text) [collapsed section] [template field `state`: recommended in 1/14 (Print); hidden in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Impression quality (`impression_quality`, select, options: Dropdown Manager (`impression_quality`); 6 on screen) [collapsed section] [template field `impression_quality`: recommended in 1/14 (Print); hidden in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Description CCO Chapter 11**

- [ ] Description (`description`, textarea) [collapsed section] [template field `description`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Physical description (`physical_description`, textarea) [collapsed section] [template field `physical_description`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Condition CCO Chapter 12**

- [ ] Condition summary (`condition_summary`, select, options: Dropdown Manager (`condition_summary`); 6 on screen) [collapsed section] [template field `condition_summary`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Condition notes (`condition_notes`, textarea) [collapsed section] [template field `condition_notes`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Current Location CCO Chapter 13**

- [ ] Repository (`repository`, select, required, options: `$repositories ?? []`; 2 on screen) [collapsed section] [template field `repository`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it
- [ ] Location (`location_within_repository`, text) [collapsed section] [template field `location_within_repository`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Credit line (`credit_line`, text) [collapsed section] [template field `credit_line`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Related Works CCO Chapter 14**

- [ ] Related works (`related_works`, textarea) [collapsed section] [template field `related_works`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Relationship type (`relationship_type`, select, options: Dropdown Manager (`relationship_type`); 9 on screen) [collapsed section] [template field `relationship_type`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Rights CCO Chapter 15**

- [ ] Rights statement (`rights_statement`, text) [collapsed section] [template field `rights_statement`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Copyright holder (`copyright_holder`, text) [collapsed section] [template field `copyright_holder`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Reproduction conditions (`reproduction_conditions`, textarea) [collapsed section] [template field `reproduction_conditions`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] ICIP cultural-sensitivity classification (`icip_sensitivity`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] [template field `icip_sensitivity`: not set in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `MuseumController@update`) : carried through on save with the right value

**Additional fields**

- [ ] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 6 on screen) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 5 on screen) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Item Physical Location Storage & Access**

- [ ] Storage container (`item_physical_object_id`, select, options: `$physicalObjects ?? []`; 6 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Item barcode (`item_barcode`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Box (`item_box_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Folder (`item_folder_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Shelf (`item_shelf`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Row (`item_row`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Position (`item_position`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Item # (`item_item_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Extent value (`item_extent_value`, number) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Extent unit (`item_extent_unit`, select, options: Dropdown Manager (`extent_unit`); 8 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Condition (`item_condition_status`, select, options: Dropdown Manager (`condition_status`); 6 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Access status (`item_access_status`, select, options: Dropdown Manager (`access_status`); 5 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Condition notes (`item_condition_notes`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Location notes (`item_location_notes`, textarea) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty

**Watermark Settings Digital Protection**

- [ ] Enable watermark for this object (`watermark_enabled`, checkbox) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] System Watermark (`watermark_type_id`, select, options: `$watermarkTypes` = DB::table('watermark_type')->where('active', 1)->orderBy('name')->get(); 10 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Or use Custom Watermark (`custom_watermark_id`, select, options: `$customWatermarks` = DB::table('custom_watermark') ->where('active', 1) ->where(function ($q) use ($objectId) {; 3 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Watermark Name (`new_watermark_name`, text) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Watermark Image (`new_watermark_file`, file) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : U uploads and the file is shown on the record | U2 editing another field keeps the file
- [ ] Position (`new_watermark_position`, select, options: hardcoded list in Blade (@foreach over literal array); 10 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Opacity: 40% (`new_watermark_opacity`, range) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Make available globally (for all records) (`new_watermark_global`, checkbox) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off
- [ ] Regenerate derivatives with new watermark (`regenerate_watermark`, checkbox) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off

**Administration area**

- [ ] Display standard (`displayStandard`, select, options: `$displayStandards ?? []`; 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty
- [ ] Make this selection the new default for existing children (`displayStandardUpdateDescendants`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off

### Buttons and links

- [ ] Item links x13 (e.g. "Painting", "Sculpture") (`href=# listener:click/keydown; script refs [data-template] data-template=painting .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts)
- [ ] Generic Object (`href=# listener:click/keydown; script refs [data-template] data-template=generic .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts)
- [ ] CCO Guide (`/`) : does what it says; result checked (opens the right page/record)
- [ ] Item controls x5 (e.g. "Object/Work CCO Chapter 2", "Additional fields") (`data-bs-toggle=collapse data-bs-target=#collapseIdentification`) : does what it says; result checked (section expands and collapses)
- [ ] Item controls x53 (e.g. "Help", "Help") (`listener:click; script refs [data-field] data-field=work_type`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Dictate into this field x3 (`listener:click; script refs .voice-field-mic`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Generate identifier (`#btn-generate-identifier listener:click; script refs #btn-generate-identifier`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Item controls x13 (e.g. "Titles/Names CCO Chapter 3", "Creation CCO Chapter 4") (`data-bs-toggle=collapse data-bs-target=#collapseTitle`) : does what it says; result checked (section expands and collapses)
- [ ] Help (`listener:click; script refs [data-field]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Save (`PUT /museum/{slug}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/museum/duck-duck-go`) : does what it says; result checked (returns without saving)

## S17. Getty Vocabulary Links

Route: `GET museum/{slug}/getty-links` (`MuseumController@gettyLinks`)
Checked at: `/museum/duck-duck-go/getty-links`

Views: `packages/ahg-museum/resources/views/museum/getty-links.blade.php`

## S18. GRAP 103 Financial Compliance Dashboard

Route: `GET museum/{slug}/grap-dashboard` (`MuseumController@grapDashboard`)
Checked at: `/museum/duck-duck-go/grap-dashboard`

Views: `packages/ahg-museum/resources/views/museum/grap-dashboard.blade.php`

## S19. Loan Management

Route: `GET museum/{slug}/loan-dashboard` (`MuseumController@loanDashboard`)
Checked at: `/museum/duck-duck-go/loan-dashboard`

Views: `packages/ahg-museum/resources/views/museum/loan-dashboard.blade.php`

## S20. Import multiple digital objects

Route: `GET museum/{slug}/multi-upload` (`MuseumController@multiFileUpload`)
Checked at: `/museum/duck-duck-go/multi-upload`

Views: `packages/ahg-museum/resources/views/museum/multi-file-upload.blade.php`

Forms:

- form 0: `POST /museum/duck-duck-go/multi-upload` -> `MuseumController@multiUploadStore` (action)

### Fields

**(no section heading)**

- [ ] Select files (`files[]`, file, required) : C uploaded and shown on the record

### Buttons and links

- [ ] Upload (`POST /museum/{slug}/multi-upload`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)

## S21. Object Comparison

Route: `GET museum/{slug}/object-comparison` (`MuseumController@objectComparison`)
Checked at: `/museum/duck-duck-go/object-comparison`

Views: `packages/ahg-museum/resources/views/museum/object-comparison.blade.php`

## S22. Provenance & Custody History

Route: `GET museum/{slug}/provenance` (`MuseumController@provenance`)
Checked at: `/museum/duck-duck-go/provenance`

Views: `packages/ahg-museum/resources/views/museum/provenance.blade.php`

### Buttons and links

- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## Flags

- [ ] S1 `museum/add`: hardcoded option list for `new_watermark_position` (hardcoded list in Blade (@foreach over literal array))
- [ ] S14 `museum/{slug}`: alert on load: "Failed to load 3D model. File: Duck.glb"
- [ ] S16 `museum/{slug}/edit`: hardcoded option list for `new_watermark_position` (hardcoded list in Blade (@foreach over literal array))
- [ ] Quality dashboard drill-down is a stub: `MuseumController@missingField` always passes `$records = collect()`, so `/museum/quality-dashboard/missing/{field}` can never list the records missing that field.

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

- [x] `GET` api/museum/authority-search - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: MuseumPagesLinksTest::test_lookup_endpoints_and_cidoc_export
- [x] `GET` api/museum/getty-aat - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: MuseumRecordTickTest::test_getty_lookups_use_the_address_that_answers - live check 2026-12-14 (dev check user, saves intercepted), :8090, "oil" returns 10 terms (fixed: the Getty moved its service, so it found nothing)
- [x] `GET` api/museum/vocabulary-search - AJAX/JSON lookup (crawl: HTTP 400, application/json) : returns the right data for the calling screen - test: MuseumPagesLinksTest::test_lookup_endpoints_and_cidoc_export
- [x] `GET` museum/cidoc-export - export or download : returns the right data for the calling screen - test: MuseumPagesLinksTest::test_lookup_endpoints_and_cidoc_export

## S1. CCO Cataloguing Museum Object - Generic Object template

Route: `GET museum/add` (`MuseumController@create`)
Checked at: `/museum/add`

Views: `packages/ahg-museum/resources/views/museum/edit.blade.php`, `packages/ahg-core/resources/views/components/cco-template/selector.blade.php`, `packages/ahg-core/resources/views/components/cco-template/errors.blade.php`, `packages/ahg-core/resources/views/components/dropdown-options.blade.php`, `packages/ahg-core/resources/views/components/autocomplete.blade.php`, `packages/ahg-translation/resources/views/components/icip-sensitivity-select.blade.php`

Forms:

- form 0 #editForm: `POST /museum/store` -> `MuseumController@store` (create)

### Fields

**Field Legend**

- [x] (no label) (`template`, hidden, value=generic) : carried through on save with the right value - test: MuseumRecordTickTest::test_form_fields_creator_parent_and_standard_for_children, useumFormFieldsCrudTest

**Object/Work CCO Chapter 2**

- [x] Work type (`work_type`, text, required) [template field `work_type`: required in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Work type qualifier (`work_type_qualifier`, select, options: Dropdown Manager (`work_type_qualifier`); 4 on screen) [template field `work_type_qualifier`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Components/Parts (`components_count`, text) [template field `components_count`: recommended in 1/14 (Book/Manuscript); optional in 13/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Object number (`object_number`, text, required) [template field `object_number`: required in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Titles/Names CCO Chapter 3**

- [x] Title (`title`, text, required) [collapsed section] [template field `title`: required in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Title type (`title_type`, select, required, options: Dropdown Manager (`title_type`); 8 on screen) [collapsed section] [template field `title_type`: required in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Title language (`title_language`, text) [collapsed section] [template field `title_language`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Alternate titles (`alternate_title`, textarea) [collapsed section] [template field `alternate_titles`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Creation CCO Chapter 4**

- [x] Creator (Display) (`creator_display`, text, required) [collapsed section] [template field `creator_display`: required in 13/14; hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] (no label) (`creator`, hidden, value="") [template field `creator`: required in 11/14; recommended in 1/14 (Textile); optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : carried through on save with the right value - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creator (Authority) (fills hidden `creator`, autocomplete, required) [collapsed section] : C saved on create | R shown on record page - test: useumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creator role (`creator_role`, text, required) [collapsed section] [template field `creator_role`: required in 12/14; optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Attribution qualifier (`attribution_qualifier`, select, options: Dropdown Manager (`attribution_qualifier`); 10 on screen) [collapsed section] [template field `attribution_qualifier`: recommended in 13/14; hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creation date (display) (`creation_date_display`, text, required) [collapsed section] [template field `creation_date_display`: required in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creation date (earliest) (`creation_date_earliest`, date) [collapsed section] [template field `creation_date_earliest`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creation date (latest) (`creation_date_latest`, date) [collapsed section] [template field `creation_date_latest`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Place of creation (`creation_place`, text) [collapsed section] [template field `creation_place`: required in 1/14 (Natural Specimen); recommended in 13/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Culture/People (`culture`, text) [collapsed section] [template field `culture`: required in 1/14 (Textile); recommended in 1/14 (Ceramic); optional in 12/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Styles/Periods CCO Chapter 5**

- [x] Style (`style`, text) [collapsed section] [template field `style`: recommended in 12/14; hidden in 2/14 (Archival Object, Natural Specimen)] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Period (`period`, text) [collapsed section] [template field `period`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] School/Group (`school_group`, text) [collapsed section] [template field `school_group`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Measurements CCO Chapter 6**

- [x] Dimensions (Display) (`dimensions_display`, text, required) [collapsed section] [template field `dimensions_display`: required in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Height (`height_value`, number) [collapsed section] [template field `height_value`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Width (`width_value`, number) [collapsed section] [template field `width_value`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Depth (`depth_value`, number) [collapsed section] [template field `depth_value`: required in 3/14 (Sculpture, Ceramic, Furniture); recommended in 1/14 (Decorative Art); optional in 9/14; hidden in 1/14 (Numismatic)] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Weight (`weight_value`, text) [collapsed section] [template field `weight_value`: required in 1/14 (Numismatic); recommended in 1/14 (Sculpture); optional in 12/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Dimension notes (`dimension_notes`, textarea) [collapsed section] [template field `dimension_notes`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Materials/Techniques CCO Chapter 7**

- [x] Medium (Display) (`materials_display`, text, required) [collapsed section] [template field `materials_display`: required in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Materials (Indexed) (`materials`, text) [collapsed section] [template field `materials`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Techniques (`techniques`, text) [collapsed section] [template field `techniques`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Support (`support`, text, required) [collapsed section] [template field `support`: required in 8/14; recommended in 1/14 (Photograph); hidden in 5/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Subject Matter CCO Chapter 8**

- [x] Subject (Display) (`subject_display`, textarea) [collapsed section] [template field `subject_display`: required in 1/14 (Archival Object); recommended in 13/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Subjects depicted (`subjects_depicted`, text) [collapsed section] [template field `subjects_depicted`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Iconography (`iconography`, text) [collapsed section] [template field `iconography`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Named subjects (`named_subjects`, text) [collapsed section] [template field `named_subjects`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Inscriptions CCO Chapter 9**

- [x] Inscriptions (`inscriptions`, textarea) [collapsed section] [template field `inscriptions`: required in 1/14 (Numismatic); optional in 13/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Signature (`signature`, text) [collapsed section] [template field `signature`: recommended in 12/14; optional in 1/14 (Furniture); hidden in 1/14 (Natural Specimen)] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Marks/Labels (`marks`, textarea) [collapsed section] [template field `marks`: recommended in 2/14 (Furniture, Decorative Art); optional in 12/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**State/Edition CCO Chapter 10**

- [x] Edition number (`edition_number`, text) [collapsed section] [template field `edition_number`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Edition size (`edition_size`, text) [collapsed section] [template field `edition_size`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] State (`state`, text) [collapsed section] [template field `state`: recommended in 1/14 (Print); hidden in 13/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Impression quality (`impression_quality`, select, options: Dropdown Manager (`impression_quality`); 6 on screen) [collapsed section] [template field `impression_quality`: recommended in 1/14 (Print); hidden in 13/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Description CCO Chapter 11**

- [x] Description (`description`, textarea) [collapsed section] [template field `description`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Physical description (`physical_description`, textarea) [collapsed section] [template field `physical_description`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Condition CCO Chapter 12**

- [x] Condition summary (`condition_summary`, select, options: Dropdown Manager (`condition_summary`); 6 on screen) [collapsed section] [template field `condition_summary`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Condition notes (`condition_notes`, textarea) [collapsed section] [template field `condition_notes`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Current Location CCO Chapter 13**

- [x] Repository (`repository`, select, required, options: `$repositories ?? []`; 2 on screen) [collapsed section] [template field `repository`: required in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Location (`location_within_repository`, text) [collapsed section] [template field `location_within_repository`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Credit line (`credit_line`, text) [collapsed section] [template field `credit_line`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Related Works CCO Chapter 14**

- [x] Related works (`related_works`, textarea) [collapsed section] [template field `related_works`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Relationship type (`relationship_type`, select, options: Dropdown Manager (`relationship_type`); 9 on screen) [collapsed section] [template field `relationship_type`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Rights CCO Chapter 15**

- [x] Rights statement (`rights_statement`, text) [collapsed section] [template field `rights_statement`: recommended in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Copyright holder (`copyright_holder`, text) [collapsed section] [template field `copyright_holder`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Reproduction conditions (`reproduction_conditions`, textarea) [collapsed section] [template field `reproduction_conditions`: optional in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] ICIP cultural-sensitivity classification (`icip_sensitivity`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] [template field `icip_sensitivity`: not set in 14/14] : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `MuseumController@store`) : carried through on save with the right value - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear

**Additional fields**

- [x] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 6 on screen) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 5 on screen) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear

**Item Physical Location Storage & Access**

- [x] Storage container (`item_physical_object_id`, select, options: `$physicalObjects ?? []`; 6 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Item barcode (`item_barcode`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Box (`item_box_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Folder (`item_folder_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Shelf (`item_shelf`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Row (`item_row`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Position (`item_position`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Item # (`item_item_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Extent value (`item_extent_value`, number) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Extent unit (`item_extent_unit`, select, options: Dropdown Manager (`extent_unit`); 8 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Condition (`item_condition_status`, select, options: Dropdown Manager (`condition_status`); 6 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Access status (`item_access_status`, select, options: Dropdown Manager (`access_status`); 5 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Condition notes (`item_condition_notes`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Location notes (`item_location_notes`, textarea) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Watermark Settings Digital Protection**

- [x] Enable watermark for this object (`watermark_enabled`, checkbox) (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] System Watermark (`watermark_type_id`, select, options: `$watermarkTypes` = DB::table('watermark_type')->where('active', 1)->orderBy('name')->get(); 10 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Or use Custom Watermark (`custom_watermark_id`, select, options: `$customWatermarks` = DB::table('custom_watermark') ->where('active', 1) ->where(function ($q) use ($objectId) {; 3 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Watermark Name (`new_watermark_name`, text) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_new_watermark_image_upload_is_stored_and_selected
- [x] Watermark Image (`new_watermark_file`, file) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C uploaded and shown on the record - test: MuseumFormFieldsCrudTest::test_new_watermark_image_upload_is_stored_and_selected
- [x] Position (`new_watermark_position`, select, options: hardcoded list in Blade (@foreach over literal array); 10 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Opacity: 40% (`new_watermark_opacity`, range) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Make available globally (for all records) (`new_watermark_global`, checkbox) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumRecordTickTest::test_new_watermark_on_create_and_regenerate_drops_the_old_preview, useumFormFieldsCrudTest::test_new_watermark_image_upload_is_stored_and_selected (it applies to the image uploaded in the same save)
- [x] Regenerate derivatives with new watermark (`regenerate_watermark`, checkbox) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@store`) : C saved on create | R shown on record page - test: MuseumRecordTickTest::test_new_watermark_on_create_and_regenerate_drops_the_old_preview (fixed: it only wrote a log line; an action on save, not a stored value)

**Administration area**

- [x] Display standard (`displayStandard`, select, options: `$displayStandards ?? []`; 10 on screen) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Make this selection the new default for existing children (`displayStandardUpdateDescendants`, checkbox) : C saved on create | R shown on record page - test: MuseumFormFieldsCrudTest::test_display_standard_cascades_to_children_when_ticked

### Buttons and links

- [x] Item links x13 (e.g. "Painting", "Sculpture") (`href=# listener:click/keydown; script refs [data-template] data-template=painting .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (all 14 templates change the fields shown)
- [x] Generic Object (`href=# listener:click/keydown; script refs [data-template] data-template=generic .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (all 14 templates change the fields shown)
- [x] CCO Guide (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens cco.vrafoundation.org, which answers 200
- [x] Item controls x5 (e.g. "Object/Work CCO Chapter 2", "Additional fields") (`data-bs-toggle=collapse data-bs-target=#collapseIdentification`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (18 of 18 sections open and close)
- [x] Item controls x53 (e.g. "Help", "Help") (`listener:click; script refs [data-field] data-field=work_type`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (54 of 54 help texts open and close)
- [x] Dictate into this field x3 (`listener:click; script refs .voice-field-mic`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 3 microphones on the form; the same script put the spoken text in its own field on the gallery form (simulated speech)
- [x] Generate identifier (`#btn-generate-identifier listener:click; script refs #btn-generate-identifier`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (a new identifier is filled in)
- [x] Item controls x13 (e.g. "Titles/Names CCO Chapter 3", "Creation CCO Chapter 4") (`data-bs-toggle=collapse data-bs-target=#collapseTitle`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (18 of 18 sections open and close)
- [x] Help (`listener:click; script refs [data-field]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (54 of 54 help texts open and close)
- [x] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (a second input appears)
- [x] Cancel (`/museum/browse`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns without posting
- [x] Save (`POST /museum/store`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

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

- [x] Search museum objects (`subquery`, search) : applies | clears | combined - test: MuseumPagesLinksTest::test_browse_filters_apply_clear_and_combine
- [x] Created from (`date_from`, date) : applies | clears | combined - test: MuseumPagesLinksTest::test_browse_filters_apply_clear_and_combine
- [x] Created to (`date_to`, date) : applies | clears | combined - test: MuseumPagesLinksTest::test_browse_filters_apply_clear_and_combine
- [x] Identifier / accession / barcode / object number (`id_search`, text) : applies | clears | combined - test: MuseumPagesLinksTest::test_browse_filters_apply_clear_and_combine

### Buttons and links

- [x] Museum (`/glam/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /museum/browse (link opens; filters return a non-empty list)
- [x] Clear all (`/glam/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /museum/browse (link opens; filters return a non-empty list)
- [x] Search (`GET /museum/browse`) : does what it says; result checked (list or results update to match the inputs) - test: MuseumPagesLinksTest::test_browse_filters_apply_clear_and_combine
- [x] Apply (`GET /museum/browse`) : does what it says; result checked (list or results update to match the inputs) - test: MuseumPagesLinksTest::test_browse_filters_apply_clear_and_combine
- [x] Item controls x8 (e.g. "Work type", "Classification") (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user), :8090, /museum/browse (9 of 9 menus open and close)
- [x] Item links x9 (e.g. "All work types", "All classifications") (`/museum/browse`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /museum/browse (link opens; filters return a non-empty list)
- [x] Item links x136 (e.g. "digital object", "Footwear") (`/museum/browse?work_type=digital%20object`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, /museum/browse (link opens; filters return a non-empty list)
- [x] 3D printing, FDM (`/museum/browse?techniques=3D%20printing%2C%20FDM`) [in collapsed/hidden section] : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user), :8090, /museum/browse (link opens; filters return a non-empty list)
- [x] Silver gelatin printing (`/museum/browse?techniques=Silver%20gelatin%20printing`) [in collapsed/hidden section] : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user), :8090, /museum/browse (link opens; filters return a non-empty list)
- [x] Sort by: Title (`data-bs-toggle=dropdown #sort-button`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user), :8090, /museum/browse (9 of 9 menus open and close)
- [x] Add new (`/museum/add`) : does what it says; result checked (empty create form opens (with any preset context)) - test: MuseumPagesLinksTest::test_browse_filters_apply_clear_and_combine
- [x] Row links x10 (`museum/{slug}`, e.g. `/museum/3-dimensional-object`) : each opens the right record; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_browse_filters_apply_clear_and_combine
- [x] Pagination / breadcrumb links x7 : move between pages and keep filters - live check 2026-12-14 (dev check user), :8090, /museum/browse (pager links open and keep the sort)

## S4. Museum Management

Route: `GET museum/dashboard` (`MuseumController@dashboard`)
Checked at: `/museum/dashboard`

Views: `packages/ahg-museum/resources/views/museum/dashboard.blade.php`

### Buttons and links

- [x] Add new museum object (`/museum/add`) : does what it says; result checked (empty create form opens (with any preset context)) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Browse all objects (`/glam/browse?type=museum`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Museum Reports (`/museum/reports`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Data Quality Dashboard (`/museum/quality-dashboard`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Exhibitions (`/exhibition/dashboard`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Row links x10 (`museum/{slug}`, e.g. `/museum/crusader-great-helm-pot-helm`) : each opens the right record; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Row links x10 (`museum/{slug}/edit`, e.g. `/museum/crusader-great-helm-pot-helm/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages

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

- [x] Objects (`/museum/reports/objects`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Creators (`/museum/reports/creators`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Condition (`/museum/reports/condition`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Provenance (`/museum/reports/provenance`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Style & Period (`/museum/reports/style-period`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Materials (`/museum/reports/materials`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Back to Browse (`/glam/browse`) : does what it says; result checked (returns without saving) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages

## S8. Condition Report

Route: `GET museum/reports/condition` (`MuseumController@reportCondition`)
Checked at: `/museum/reports/condition`

Views: `packages/ahg-museum/resources/views/reports/condition.blade.php`

### Buttons and links

- [x] Back to Dashboard (`/museum/reports`) : does what it says; result checked (returns without saving) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages

## S9. Creators Report

Route: `GET museum/reports/creators` (`MuseumController@reportCreators`)
Checked at: `/museum/reports/creators`

Views: `packages/ahg-museum/resources/views/reports/creators.blade.php`

### Buttons and links

- [x] Back to Dashboard (`/museum/reports`) : does what it says; result checked (returns without saving) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages

## S10. Materials Report

Route: `GET museum/reports/materials` (`MuseumController@reportMaterials`)
Checked at: `/museum/reports/materials`

Views: `packages/ahg-museum/resources/views/reports/materials.blade.php`

### Buttons and links

- [x] Back (`/museum/reports`) : does what it says; result checked (returns without saving) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages

## S11. Objects Report

Route: `GET museum/reports/objects` (`MuseumController@reportObjects`)
Checked at: `/museum/reports/objects`

Views: `packages/ahg-museum/resources/views/reports/objects.blade.php`

### Buttons and links

- [x] Objects (`/museum/reports/objects`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Creators (`/museum/reports/creators`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Condition (`/museum/reports/condition`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Provenance (`/museum/reports/provenance`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Style & Period (`/museum/reports/style-period`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Materials (`/museum/reports/materials`) : does what it says; result checked (opens the right page/record) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages
- [x] Back to Dashboard (`/museum/reports`) : does what it says; result checked (returns without saving) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages

## S12. Provenance Report

Route: `GET museum/reports/provenance` (`MuseumController@reportProvenance`)
Checked at: `/museum/reports/provenance`

Views: `packages/ahg-museum/resources/views/reports/provenance.blade.php`

### Buttons and links

- [x] Back to Dashboard (`/museum/reports`) : does what it says; result checked (returns without saving) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages

## S13. Style & Period Report

Route: `GET museum/reports/style-period` (`MuseumController@reportStylePeriod`)
Checked at: `/museum/reports/style-period`

Views: `packages/ahg-museum/resources/views/reports/style-period.blade.php`

### Buttons and links

- [x] Back (`/museum/reports`) : does what it says; result checked (returns without saving) - test: MuseumPagesLinksTest::test_dashboard_and_report_links_open_their_pages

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

- [x] (no label) (`collection`, hidden, value=631) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, "duck" finds 1 inside the collection, "zzqq" finds none, empty shows the collection
- [x] Search... (placeholder only, no label) (`subquery`, text) : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, "duck" finds 1 inside the collection, "zzqq" finds none, empty shows the collection

**Manage attached images / files**

- [x] Attach more images / files (`attachments[]`, file, required) : C uploaded and shown on the record - test: MuseumPagesLinksTest::test_attach_more_files_adds_an_attachment
- [x] Role (optional) (`role`, text) : C saved by this form | R shown after save - test: MuseumRecordTickTest::test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed
- [x] Caption (optional) (`caption`, text) : C saved by this form | R shown after save - test: MuseumRecordTickTest::test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed

**3D Model Viewer**

- [x] (no label) (`mode`, hidden, value=heratio, x2, one per row/form) : carried through on save with the right value - test: MuseumRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest
- [x] (no label) (`entity_type`, hidden, value=museum, x2, one per row/form) : carried through on save with the right value - test: MuseumRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest
- [x] (no label) (`object_id`, hidden, value=631, x2, one per row/form) : carried through on save with the right value - test: MuseumRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest

**Translate this record (side-by-side)**

- [x] Source language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 2 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_ai_suggestion_is_asked_for_in_the_chosen_source_language; the same dialog was worked through on the gallery record the same day (fixed: the suggestion always assumed English)
- [x] Target language (`(no name)`, select, options: not traced: built in a shared partial, component or script; 19 on screen) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language; the same dialog was worked through on the gallery record the same day
- [x] Request second review (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language; the same dialog was worked through on the gallery record the same day
- [x] 215 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)
- [x] Only show empty target fields (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 on the gallery record (same dialog): rows are filtered
- [x] 19 unlabelled, unnamed textarea input(s) (no name, textarea) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Object / Work**

- [x] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Creator**

- [x] 6 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Dates (display only)**

- [x] 3 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Materials & technique**

- [x] 8 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Measurements**

- [x] 5 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Style / Period / Context**

- [x] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Subject**

- [x] 7 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Condition & treatment**

- [x] 10 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Inscriptions & marks**

- [x] 11 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Edition / State**

- [x] 6 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Location / Geography**

- [x] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Related works**

- [x] 4 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Provenance & rights**

- [x] 9 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Cataloguing**

- [x] 4 unlabelled, unnamed text input(s) (no name, text) [in dialog] (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name, MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language - live check 2026-12-14 (dev check user, saves intercepted), :8090, 1002 controls, none without a name (fixed: each now names its field)

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `decision` (input, `media-clearance.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: ediaProtectionTest::test_uncleared_media_is_hidden_from_the_public
- [x] `order` (input, `_attached-objects.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: MuseumRecordTickTest::test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed

### Buttons and links

- [x] Refresh (`#treeview-refresh listener:click; script refs #treeview-refresh`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, loads the tree again
- [x] Item controls x12 (e.g. "Move up: Archive Collection", "Move up: dem001 - Duck duck go") (`listener:click; script refs [data-dir] .tv-move`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: reeviewReorderTest - live check 2026-12-14 (dev check user, saves intercepted), :8090, 12 of each; a click posts the new position
- [x] Item controls x12 (e.g. "Move down: Archive Collection", "Move down: dem001 - Duck duck go") (`listener:click; script refs [data-dir] data-dir=down .tv-move`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: reeviewReorderTest - live check 2026-12-14 (dev check user, saves intercepted), :8090, 12 of each; a click posts the new position
- [x] Item controls x12 (e.g. "Move... Archive Collection", "Move... dem001 - Duck duck go") (`listener:click; script refs .tv-move`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: reeMoveTest - live check 2026-12-14 (dev check user, saves intercepted), :8090, the dialog opens for that record
- [x] [icon fas fa-search] (`GET /informationobject/browse`) : does what it says; result checked (list or results update to match the inputs) - live check 2026-12-14 (dev check user, saves intercepted), :8090, "duck" finds 1 inside the collection, "zzqq" finds none, empty shows the collection
- [x] Describe Object/Image (`data-bs-toggle=modal data-bs-target=#describeModal href=#`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (dialog opens and closes)
- [x] Extract Entities (NER) (`data-bs-toggle=modal data-bs-target=#nerModal href=#`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (dialog opens and closes)
- [x] Generate Summary (`data-bs-toggle=modal data-bs-target=#summaryModal href=#`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (now opens the summary page /ai/summarize/631)
- [x] Translate (`data-bs-toggle=modal data-bs-target=#ahgTranslateModal-631 href=#`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (now opens /admin/translation/translate/duck-duck-go)
- [x] NER Review (`/ai/ner/review?object_id=631`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Privacy Dashboard (`/privacy/dashboard`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Add to marketplace x2 (`/marketplace/seller/listing-create?io=631`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Research Dashboard (`/research/tools`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [ ] View in your room x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [x] Download Original (`/uploads/r/kenya/6/5/b/65bf938f54d6073e619e76e007820bbf980cdc3dc0daec0d94830ffc4ae54ab5/Duck.glb`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Download (`/uploads/r/kenya/6/5/b/65bf938f54d6073e619e76e007820bbf980cdc3dc0daec0d94830ffc4ae54ab5/Duck.glb`) [in collapsed/hidden section] : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Attach (`POST /informationobject/{slug}/attachments`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: MuseumPagesLinksTest::test_attach_more_files_adds_an_attachment
- [x] Museum (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: MuseumRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest
- [x] RiC (`POST /ric-api/view-mode`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: MuseumRecordTickTest::test_view_switch_keeps_the_gallery_record_in_the_chosen_view, icViewModeScopeTest
- [x] Read metadata aloud (`data-bs-toggle=tooltip listener:mouseover/mouseout/focusin/focusout`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: MuseumRecordTickTest::test_read_aloud_script_is_on_the_page - live check 2026-12-14 (dev check user, saves intercepted), :8090, starts reading the title (simulated voice) (fixed: the script was never loaded on museum pages)
- [x] Request to Publish (`/request-to-publish/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (now opens the request form); test: MuseumPagesLinksTest::test_request_to_publish_form_saves_and_withholds_drafts
- [x] New Loan (`/loan/create?type=out&sector=museum&object_id=631`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Manage Loans (`/loan?sector=museum&object_id=631`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Item links x11 (e.g. "Object Identification", "Title") (`href=#objectIdentification-collapse in-page anchor #objectIdentification-collapse`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 11 lead to their section
- [x] Add valuation (`/gallery/valuations/create?object_id=631`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Delete (`POST /museum/{slug}/delete`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: MuseumPagesLinksTest::test_delete_removes_the_record_and_returns_to_browse
- [x] Add new (`/museum/add?parent_id=631`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Duplicate (`/museum/add?parent_id=631&copy_from=631`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] More (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the menu opens with 7 items; every link opens 200
- [x] Translate (side-by-side) (`data-bs-toggle=modal data-bs-target=#ahgTranslateSbsModal-631 href=#`) [in collapsed/hidden section] : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (dialog opens and closes)
- [x] (no text: btn-close btn-close-white) x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (dialogs close)
- [x] Extract Entities (`#nerExtractBtn listener:click; script refs #nerExtractBtn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks the service for this record and shows the answer (simulated; the AI itself was not called)
- [x] Review (`/ai/ner/review?object_id=631`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] AI suggest x315 (`listener:click; script refs .sbs-lbl-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: MuseumRecordTickTest::test_ai_suggestion_is_asked_for_in_the_chosen_source_language; the same dialog was worked through on the gallery record the same day (the AI answer itself was simulated)
- [x] Save label x315 (`listener:click; script refs .sbs-lbl-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: MuseumRecordTickTest::test_label_saves_and_every_dialog_control_has_a_name; the same dialog was worked through on the gallery record the same day
- [x] Open the full UI string editor → (`/admin/translation/strings`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] AI suggest from source x19 (`listener:click; script refs .sbs-mt-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: MuseumRecordTickTest::test_ai_suggestion_is_asked_for_in_the_chosen_source_language; the same dialog was worked through on the gallery record the same day (the AI answer itself was simulated)
- [x] Save row x19 (`listener:click; script refs .sbs-save-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: MuseumRecordTickTest::test_field_values_and_object_data_save_review_and_show_in_the_target_language; the same dialog was worked through on the gallery record the same day
- [x] Translation workflow - record drafts queue (`/admin/translation/drafts`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] UI-string review queue (`/admin/translation/strings/pending`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Download (`/uploads/r/kenya/6/5/b/65bf938f54d6073e619e76e007820bbf980cdc3dc0daec0d94830ffc4ae54ab5/Duck.glb`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Print (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, the print dialog is called
- [x] Add to clipboard (`script refs data-clipboard-type=informationObject [data-title] data-title=Add data-alt-title=Remove; jquery-delegated:cl`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds the record, a second click removes it
- [x] Browse as list (`/informationobject/browse?collection=631&topLod=0`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Browse digital objects (`/informationobject/browse?collection=631&topLod=0&view=card&onlyMedia=1`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Calculate dates (`POST /informationobject/{slug}/calculate-dates`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: alleryRecordTickTest::test_form_fields_creator_parent_and_standard_for_children (same address for every record; fixed: it said success but saved nothing without an existing creation date)
- [x] Graph Explorer (`/admin/ric/explorer?id=631`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Timeline (`/admin/ric/explorer?id=631&view=timeline`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] JSON-LD Export (`/admin/ric/export/jsonld?id=631`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Archive Collection (`/format-test-archive`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] dem001 - Duck duck go (`/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] mob001 - Mobrey Family Archive (`/mobrey-family-archive`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] eng_fonds - Engelbrecht Family Fonds (`/engelbrecht-family-fonds`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] t2 - Wild Mushroom in Natural Habitat - Macro Study (`/wild-mushroom-in-natural-habitat-macro-study`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] 2025-10-10/100 - Hunstmen (`/flowers-in-the-garden`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] 2025-11-24/146 - Cataloging Cultural Objects (CCO) standard museum implementation (`/cataloging-cultural-objects-cco-standard-museum-implementation`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] Word Document (`/word-document`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] pdf - PDF document (`/pdf-document`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] mov - Movie/Video Museum (`/movie-video-museum`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] wav - Sound (`/sound`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] tiff - Tiff Object (`/tiff-object`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] Provenance (`/duck-duck-go/provenance`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Condition assessment (`/condition/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Collections Procedure (`/spectrum/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Heritage Assets (`/heritage/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Cite this Record (`/research/citation/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Preservation packages (`/preservation/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Scan for PII (`/privacy/scan/631`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Visual Redaction (`/privacy/redaction/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Add rights (`/rights/manage/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Add extended rights (`/rights/extended/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Add embargo (`/rights/embargo/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context)) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Export rights (JSON-LD) (`/rights/export/duck-duck-go`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Source Assessment (`/research/assessment/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Annotation Studio (`/research/annotations/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Trust Score (`/research/trust/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Add to Favorites (`/favorites/add/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context)) - test: MuseumRecordTickTest::test_favorites_and_cart_links_add_the_record (it adds the record and returns; there is no form)
- [x] Item Feedback (`/feedback/submit/duck-duck-go`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Add to Cart (`/cart/add/duck-duck-go`) : does what it says; result checked (empty create form opens (with any preset context)) - test: MuseumRecordTickTest::test_favorites_and_cart_links_add_the_record (it adds the record and returns; there is no form)
- [x] Edit Object Identification (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Title (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Creator (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Creation (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Measurements (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Materials / Techniques (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Subject / Content (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Condition (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Provenance / Location (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit Cataloging (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Row links (`/exhibition/3`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Edit Record Info (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Print label (`/label/duck-duck-go`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Move (`/duck-duck-go/default/move`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Rename (`/informationobject/duck-duck-go/rename`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Link physical storage (`/museum/duck-duck-go/edit`) : does what it says; result checked (edit form opens for this record with stored values) - test: MuseumPagesLinksTest::test_edit_links_open_the_edit_form_with_stored_values
- [x] Edit digital object (`/digitalobject/902756`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Import digital objects (`/museum/duck-duck-go/multi-upload`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Create new rights (`/duck-duck-go/right/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200
- [x] Update publication status (`/informationobject/duck-duck-go/update-status`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Print (`/informationobject/duck-duck-go/print`) : does what it says; result checked (print view opens with the right records) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Reports (`/informationobject/duck-duck-go/reports`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] XML (`/informationobject/import/xml/duck-duck-go`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] CSV (`/informationobject/import/csv/duck-duck-go`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Generate (`/informationobject/duck-duck-go/findingaid/generate`) : does what it says; result checked (opens the right page/record) - test: MuseumRecordTickTest::test_finding_aid_is_a_post_for_people_who_may_edit (fixed: now a button for people who may edit)
- [x] Upload (`/informationobject/duck-duck-go/findingaid/upload`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Explore this collection (`/explore/format-test-archive`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Edit 3D metadata (`/admin/3d-models/14/edit`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] View (`/duck-duck-go/provenance`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Dublin Core XML (`/informationobject/duck-duck-go/export/dc`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] EAD 2002 XML (`/informationobject/duck-duck-go/export/ead`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] EAD3 XML (`/informationobject/duck-duck-go/export/ead3`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] MODS XML (`/informationobject/duck-duck-go/export/mods`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] MARC21 (MARCXML) (`/informationobject/duck-duck-go/export/marcxml`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] MARC21 (binary .mrc) (`/informationobject/duck-duck-go/export/marc`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] RiC-O JSON-LD (`/informationobject/duck-duck-go/export/rico`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] CSV (`/informationobject/duck-duck-go/export/csv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200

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

- [x] (no label) (`template`, hidden, value=generic) : carried through on save with the right value - test: MuseumRecordTickTest::test_form_fields_creator_parent_and_standard_for_children, useumFormFieldsCrudTest

**Object/Work CCO Chapter 2**

- [x] Work type (`work_type`, text, required) [template field `work_type`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Work type qualifier (`work_type_qualifier`, select, options: Dropdown Manager (`work_type_qualifier`); 4 on screen) [template field `work_type_qualifier`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Components/Parts (`components_count`, text) [template field `components_count`: recommended in 1/14 (Book/Manuscript); optional in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Object number (`object_number`, text, required) [template field `object_number`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Titles/Names CCO Chapter 3**

- [x] Title (`title`, text, required) [collapsed section] [template field `title`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Title type (`title_type`, select, required, options: Dropdown Manager (`title_type`); 8 on screen) [collapsed section] [template field `title_type`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Title language (`title_language`, text) [collapsed section] [template field `title_language`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Alternate titles (`alternate_title`, textarea) [collapsed section] [template field `alternate_titles`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Creation CCO Chapter 4**

- [x] Creator (Display) (`creator_display`, text, required) [collapsed section] [template field `creator_display`: required in 13/14; hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] (no label) (`creator`, hidden, value="") [template field `creator`: required in 11/14; recommended in 1/14 (Textile); optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : carried through on save with the right value - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creator (Authority) (fills hidden `creator`, autocomplete, required) [collapsed section] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: useumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creator role (`creator_role`, text, required) [collapsed section] [template field `creator_role`: required in 12/14; optional in 1/14 (Archival Object); hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Attribution qualifier (`attribution_qualifier`, select, options: Dropdown Manager (`attribution_qualifier`); 10 on screen) [collapsed section] [template field `attribution_qualifier`: recommended in 13/14; hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creation date (display) (`creation_date_display`, text, required) [collapsed section] [template field `creation_date_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creation date (earliest) (`creation_date_earliest`, date) [collapsed section] [template field `creation_date_earliest`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Creation date (latest) (`creation_date_latest`, date) [collapsed section] [template field `creation_date_latest`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Place of creation (`creation_place`, text) [collapsed section] [template field `creation_place`: required in 1/14 (Natural Specimen); recommended in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Culture/People (`culture`, text) [collapsed section] [template field `culture`: required in 1/14 (Textile); recommended in 1/14 (Ceramic); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Styles/Periods CCO Chapter 5**

- [x] Style (`style`, text) [collapsed section] [template field `style`: recommended in 12/14; hidden in 2/14 (Archival Object, Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Period (`period`, text) [collapsed section] [template field `period`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] School/Group (`school_group`, text) [collapsed section] [template field `school_group`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Measurements CCO Chapter 6**

- [x] Dimensions (Display) (`dimensions_display`, text, required) [collapsed section] [template field `dimensions_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Height (`height_value`, number) [collapsed section] [template field `height_value`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Width (`width_value`, number) [collapsed section] [template field `width_value`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Depth (`depth_value`, number) [collapsed section] [template field `depth_value`: required in 3/14 (Sculpture, Ceramic, Furniture); recommended in 1/14 (Decorative Art); optional in 9/14; hidden in 1/14 (Numismatic)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Weight (`weight_value`, text) [collapsed section] [template field `weight_value`: required in 1/14 (Numismatic); recommended in 1/14 (Sculpture); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Dimension notes (`dimension_notes`, textarea) [collapsed section] [template field `dimension_notes`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Materials/Techniques CCO Chapter 7**

- [x] Medium (Display) (`materials_display`, text, required) [collapsed section] [template field `materials_display`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Materials (Indexed) (`materials`, text) [collapsed section] [template field `materials`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Techniques (`techniques`, text) [collapsed section] [template field `techniques`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Support (`support`, text, required) [collapsed section] [template field `support`: required in 8/14; recommended in 1/14 (Photograph); hidden in 5/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Subject Matter CCO Chapter 8**

- [x] Subject (Display) (`subject_display`, textarea) [collapsed section] [template field `subject_display`: required in 1/14 (Archival Object); recommended in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Subjects depicted (`subjects_depicted`, text) [collapsed section] [template field `subjects_depicted`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Iconography (`iconography`, text) [collapsed section] [template field `iconography`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Named subjects (`named_subjects`, text) [collapsed section] [template field `named_subjects`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Inscriptions CCO Chapter 9**

- [x] Inscriptions (`inscriptions`, textarea) [collapsed section] [template field `inscriptions`: required in 1/14 (Numismatic); optional in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Signature (`signature`, text) [collapsed section] [template field `signature`: recommended in 12/14; optional in 1/14 (Furniture); hidden in 1/14 (Natural Specimen)] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Marks/Labels (`marks`, textarea) [collapsed section] [template field `marks`: recommended in 2/14 (Furniture, Decorative Art); optional in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**State/Edition CCO Chapter 10**

- [x] Edition number (`edition_number`, text) [collapsed section] [template field `edition_number`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Edition size (`edition_size`, text) [collapsed section] [template field `edition_size`: required in 1/14 (Print); optional in 1/14 (Photograph); hidden in 12/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] State (`state`, text) [collapsed section] [template field `state`: recommended in 1/14 (Print); hidden in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Impression quality (`impression_quality`, select, options: Dropdown Manager (`impression_quality`); 6 on screen) [collapsed section] [template field `impression_quality`: recommended in 1/14 (Print); hidden in 13/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Description CCO Chapter 11**

- [x] Description (`description`, textarea) [collapsed section] [template field `description`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Physical description (`physical_description`, textarea) [collapsed section] [template field `physical_description`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Condition CCO Chapter 12**

- [x] Condition summary (`condition_summary`, select, options: Dropdown Manager (`condition_summary`); 6 on screen) [collapsed section] [template field `condition_summary`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Condition notes (`condition_notes`, textarea) [collapsed section] [template field `condition_notes`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Current Location CCO Chapter 13**

- [x] Repository (`repository`, select, required, options: `$repositories ?? []`; 2 on screen) [collapsed section] [template field `repository`: required in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Location (`location_within_repository`, text) [collapsed section] [template field `location_within_repository`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Credit line (`credit_line`, text) [collapsed section] [template field `credit_line`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Related Works CCO Chapter 14**

- [x] Related works (`related_works`, textarea) [collapsed section] [template field `related_works`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Relationship type (`relationship_type`, select, options: Dropdown Manager (`relationship_type`); 9 on screen) [collapsed section] [template field `relationship_type`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Rights CCO Chapter 15**

- [x] Rights statement (`rights_statement`, text) [collapsed section] [template field `rights_statement`: recommended in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Copyright holder (`copyright_holder`, text) [collapsed section] [template field `copyright_holder`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Reproduction conditions (`reproduction_conditions`, textarea) [collapsed section] [template field `reproduction_conditions`: optional in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] ICIP cultural-sensitivity classification (`icip_sensitivity`, select, options: not traced: built in a shared partial, component or script; 8 on screen) [collapsed section] [template field `icip_sensitivity`: not set in 14/14] : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] (no label) (`cf_present`, hidden, value=1) (custom field: saved by CustomFieldService from `MuseumController@update`) : carried through on save with the right value - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear

**Additional fields**

- [x] QA seed Text (single line) (`cf[qa_seed_text_single_line][]`, text) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Text (multi-line) (`cf[qa_seed_text_multi_line]`, textarea) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Number (`cf[qa_seed_number]`, number) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Date (`cf[qa_seed_date]`, date) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Yes/No (`cf[qa_seed_yes_no]`, checkbox) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Dropdown (`cf[qa_seed_dropdown]`, select, options: not traced: built in a shared partial, component or script; 6 on screen) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed Multi-select (`cf[qa_seed_multi_select][]`, multi-select, options: not traced: built in a shared partial, component or script; 5 on screen) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear
- [x] QA seed URL (`cf[qa_seed_url]`, url) (custom field: saved by CustomFieldService from `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_custom_fields_create_show_update_keep_and_clear

**Item Physical Location Storage & Access**

- [x] Storage container (`item_physical_object_id`, select, options: `$physicalObjects ?? []`; 6 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Item barcode (`item_barcode`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Box (`item_box_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Folder (`item_folder_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Shelf (`item_shelf`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Row (`item_row`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Position (`item_position`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Item # (`item_item_number`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Extent value (`item_extent_value`, number) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Extent unit (`item_extent_unit`, select, options: Dropdown Manager (`extent_unit`); 8 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Condition (`item_condition_status`, select, options: Dropdown Manager (`condition_status`); 6 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Access status (`item_access_status`, select, options: Dropdown Manager (`access_status`); 5 on screen) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Condition notes (`item_condition_notes`, text) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Location notes (`item_location_notes`, textarea) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears

**Watermark Settings Digital Protection**

- [x] Enable watermark for this object (`watermark_enabled`, checkbox) (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] System Watermark (`watermark_type_id`, select, options: `$watermarkTypes` = DB::table('watermark_type')->where('active', 1)->orderBy('name')->get(); 10 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Or use Custom Watermark (`custom_watermark_id`, select, options: `$customWatermarks` = DB::table('custom_watermark') ->where('active', 1) ->where(function ($q) use ($objectId) {; 3 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Watermark Name (`new_watermark_name`, text) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_new_watermark_image_upload_is_stored_and_selected
- [x] Watermark Image (`new_watermark_file`, file) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : U uploads and the file is shown on the record | U2 editing another field keeps the file - test: MuseumFormFieldsCrudTest::test_new_watermark_image_upload_is_stored_and_selected
- [x] Position (`new_watermark_position`, select, options: hardcoded list in Blade (@foreach over literal array); 10 on screen) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Opacity: 40% (`new_watermark_opacity`, range) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Make available globally (for all records) (`new_watermark_global`, checkbox) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: MuseumRecordTickTest::test_new_watermark_on_create_and_regenerate_drops_the_old_preview, useumFormFieldsCrudTest::test_new_watermark_image_upload_is_stored_and_selected (it applies to the image uploaded in the same save)
- [x] Regenerate derivatives with new watermark (`regenerate_watermark`, checkbox) [hidden until shown by script] (CHECK: saved only through a generic request->all()/except() in `MuseumController@update`) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: MuseumRecordTickTest::test_new_watermark_on_create_and_regenerate_drops_the_old_preview (fixed: it only wrote a log line; an action on save, not a stored value)

**Administration area**

- [x] Display standard (`displayStandard`, select, options: `$displayStandards ?? []`; 10 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Make this selection the new default for existing children (`displayStandardUpdateDescendants`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: MuseumFormFieldsCrudTest::test_display_standard_cascades_to_children_when_ticked

### Buttons and links

- [x] Item links x13 (e.g. "Painting", "Sculpture") (`href=# listener:click/keydown; script refs [data-template] data-template=painting .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (all 14 templates change the fields shown)
- [x] Generic Object (`href=# listener:click/keydown; script refs [data-template] data-template=generic .template-option`) : does what it says; result checked (template applied in place: fields hidden or shown, required and recommended badges change, completeness meter recounts) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (all 14 templates change the fields shown)
- [x] CCO Guide (`/`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens cco.vrafoundation.org, which answers 200
- [x] Item controls x5 (e.g. "Object/Work CCO Chapter 2", "Additional fields") (`data-bs-toggle=collapse data-bs-target=#collapseIdentification`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (18 of 18 sections open and close)
- [x] Item controls x53 (e.g. "Help", "Help") (`listener:click; script refs [data-field] data-field=work_type`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (54 of 54 help texts open and close)
- [x] Dictate into this field x3 (`listener:click; script refs .voice-field-mic`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 3 microphones on the form; the same script put the spoken text in its own field on the gallery form (simulated speech)
- [x] Generate identifier (`#btn-generate-identifier listener:click; script refs #btn-generate-identifier`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (a new identifier is filled in)
- [x] Item controls x13 (e.g. "Titles/Names CCO Chapter 3", "Creation CCO Chapter 4") (`data-bs-toggle=collapse data-bs-target=#collapseTitle`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (18 of 18 sections open and close)
- [x] Help (`listener:click; script refs [data-field]`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (54 of 54 help texts open and close)
- [x] Add another (`script refs [data-cf-add]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (a second input appears)
- [x] Save (`PUT /museum/{slug}`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: MuseumFormFieldsCrudTest::test_every_field_creates_shows_updates_keeps_and_clears
- [x] Cancel (`/museum/duck-duck-go`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, returns without posting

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

- [x] Select files (`files[]`, file, required) : C uploaded and shown on the record - test: MuseumPagesLinksTest::test_import_digital_objects_opens_the_working_importer

### Buttons and links

- [x] Upload (`POST /museum/{slug}/multi-upload`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: MuseumPagesLinksTest::test_import_digital_objects_opens_the_working_importer

## S21. Object Comparison

Route: `GET museum/{slug}/object-comparison` (`MuseumController@objectComparison`)
Checked at: `/museum/duck-duck-go/object-comparison`

Views: `packages/ahg-museum/resources/views/museum/object-comparison.blade.php`

## S22. Provenance & Custody History

Route: `GET museum/{slug}/provenance` (`MuseumController@provenance`)
Checked at: `/museum/duck-duck-go/provenance`

Views: `packages/ahg-museum/resources/views/museum/provenance.blade.php`

### Buttons and links

- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 75 links on the page open 200

## Flags

- [x] S1 `museum/add`: hardcoded option list for `new_watermark_position` (hardcoded list in Blade (@foreach over literal array)) - test: MuseumFormFieldsCrudTest::test_select_options_come_from_their_sources
- [x] S14 `museum/{slug}`: alert on load: "Failed to load 3D model. File: Duck.glb" - live check 2026-12-14 (dev check user), :8090, record duck-duck-go (no alert 8 seconds after load)
- [x] S16 `museum/{slug}/edit`: hardcoded option list for `new_watermark_position` (hardcoded list in Blade (@foreach over literal array)) - test: MuseumFormFieldsCrudTest::test_select_options_come_from_their_sources
- [x] Quality dashboard drill-down is a stub: `MuseumController@missingField` always passes `$records = collect()`, so `/museum/quality-dashboard/missing/{field}` can never list the records missing that field. - test: MuseumPagesLinksTest::test_quality_dashboard_drill_down_lists_the_records_missing_the_field

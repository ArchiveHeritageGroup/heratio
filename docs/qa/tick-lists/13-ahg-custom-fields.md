# 13 - ahg-custom-fields: CRUD tick list

Scope: Custom field definitions (admin) that add fields to entity forms.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

Data used: QA seed custom field definition 2 (24 QA seed definitions exist: each field type for gallery artwork, museum object and accession). QA seed data (script `/home/johanpiet/dev-qa-seed.php`, everything tagged "QA seed") was added to heratio_dev on 8 December 2026 and these screens were opened again.

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `admin/custom-fields` | `/admin/custom-fields` | 200 | Custom Fields |
| S2 | `admin/custom-fields/add` | `/admin/custom-fields/add` | 200 | Add Custom Field |
| S3 | `admin/custom-fields/{id}/edit` | `/admin/custom-fields/2/edit` | 200 | Edit Field: QA seed Text (single line) |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET` admin/custom-fields/export - export or download : returns the right data for the calling screen - test: CustomFieldAdminScreensTest::test_export_downloads_the_listed_definitions

## S1. admin/custom-fields

Route: `GET admin/custom-fields` (`CustomFieldAdminController@index`)
Checked at: `/admin/custom-fields`

Views: `packages/ahg-custom-fields/resources/views/admin/index.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`

Forms:

- forms x24 (one per row, first is form 0): `DELETE /admin/custom-fields/{id}` -> `CustomFieldAdminController@delete` (delete)

### Buttons and links

- [x] Export (`/admin/custom-fields/export`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: CustomFieldAdminScreensTest::test_export_downloads_the_listed_definitions
- [x] Add Field (`/admin/custom-fields/add`) : does what it says; result checked (empty create form opens (with any preset context)) - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] [icon bi bi-trash] x24 (`DELETE /admin/custom-fields/{id}`) : does what it says; result checked (confirm prompt shown; record removed/changed; list updated; success message once) - test: CustomFieldAdminScreensTest::test_delete_asks_first_and_removes_the_definition_and_its_values
- [x] Row links x24 (`admin/custom-fields/{id}/edit`, e.g. `/admin/custom-fields/10/edit`) : each opens the right record; result checked (edit form opens for this record with stored values) - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it

## S2. admin/custom-fields/add

Route: `GET admin/custom-fields/add` (`CustomFieldAdminController@edit`)
Checked at: `/admin/custom-fields/add`

Views: `packages/ahg-custom-fields/resources/views/admin/edit.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`, `packages/ahg-custom-fields/resources/views/admin/_field-form.blade.php`

Forms:

- form 0 #cf-definition-form: `POST /admin/custom-fields/save` -> `CustomFieldAdminController@save` (create)

### Fields

**Add Custom Field**

- [x] Field Label (`field_label`, text, required) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Field key (`field_key`, text) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Entity Type (`entity_type`, select, required, options: `$entityTypes` = $this->service->getEntityTypes(); 9 on screen) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Field Type (`field_type`, select, required, options: `$fieldTypes` = $this->service->getFieldTypes(); 9 on screen) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Dropdown list (`dropdown_taxonomy`, select, options: Dropdown Manager (`$dropdownTaxonomies`); 895 on screen) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Help Text (`help_text`, text) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Default Value (`default_value`, text) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Validation rule (`validation_rule`, text) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it

**Settings**

- [x] Required (`is_required`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Required (`is_required`, checkbox) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Active (`is_active`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Active (`is_active`, checkbox) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Repeatable (`is_repeatable`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Repeatable (`is_repeatable`, checkbox) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Shown on the edit form (`is_visible_edit`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Shown on the edit form (`is_visible_edit`, checkbox) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Visible to the public (`is_visible_public`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Visible to the public (`is_visible_public`, checkbox) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Included in finding aids and exports (`include_in_export`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Included in finding aids and exports (`include_in_export`, checkbox) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Searchable (`is_searchable`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Searchable (`is_searchable`, checkbox) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Sort Order (`sort_order`, number) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Field Group (`field_group`, text) : C saved on create | R shown on record page - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `id` (input, `_field-form.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it

### Buttons and links

- [x] Back to List (`/admin/custom-fields`) : does what it says; result checked (returns without saving) - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Cancel (`/admin/custom-fields`) : does what it says; result checked (returns without saving) - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it
- [x] Create Field (`POST /admin/custom-fields/save`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: CustomFieldAdminScreensTest::test_create_saves_every_field_and_the_list_shows_it

## S3. admin/custom-fields/{id}/edit

Route: `GET admin/custom-fields/{id}/edit` (`CustomFieldAdminController@edit`)
Checked at: `/admin/custom-fields/2/edit`

Views: `packages/ahg-custom-fields/resources/views/admin/edit.blade.php`, `packages/ahg-theme-b5/resources/views/layout.blade.php`, `packages/ahg-custom-fields/resources/views/admin/_field-form.blade.php`

Forms:

- form 0 #ref: <Node>: `POST /admin/custom-fields/save` -> `CustomFieldAdminController@save` (edit)

### Fields

**Edit Field: QA seed Text (single line)**

- [x] (no label) (`id`, hidden, value=2) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone
- [x] Field Label (`field_label`, text, required) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Field key (`field_key`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Entity Type (`entity_type`, select, required, options: `$entityTypes` = $this->service->getEntityTypes(); 9 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Field Type (`field_type`, select, required, options: `$fieldTypes` = $this->service->getFieldTypes(); 9 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Dropdown list (`dropdown_taxonomy`, select, options: Dropdown Manager (`$dropdownTaxonomies`); 895 on screen) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Help Text (`help_text`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Default Value (`default_value`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Validation rule (`validation_rule`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty

**Settings**

- [x] Required (`is_required`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Required (`is_required`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Active (`is_active`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Active (`is_active`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Repeatable (`is_repeatable`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Repeatable (`is_repeatable`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Shown on the edit form (`is_visible_edit`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Shown on the edit form (`is_visible_edit`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Visible to the public (`is_visible_public`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Visible to the public (`is_visible_public`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Included in finding aids and exports (`include_in_export`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Included in finding aids and exports (`include_in_export`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Searchable (`is_searchable`, hidden, value=0) : carried through on save with the right value - test: CustomFieldAdminScreensTest::test_unticked_boxes_save_off_through_the_hidden_zero
- [x] Searchable (`is_searchable`, checkbox) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D unticking saves off - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Sort Order (`sort_order`, number) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty
- [x] Field Group (`field_group`, text) : R shown on record page | U reloads on edit and saves change | U2 editing another field keeps it | D clearing it saves empty - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone; CustomFieldAdminScreensTest::test_clearing_optional_fields_saves_empty

### Buttons and links

- [x] Back to List (`/admin/custom-fields`) : does what it says; result checked (returns without saving) - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone
- [x] Cancel (`/admin/custom-fields`) : does what it says; result checked (returns without saving) - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone
- [x] Update Field (`POST /admin/custom-fields/save`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: CustomFieldAdminScreensTest::test_edit_form_reloads_every_value_and_saves_each_change_alone

## Flags

None found by the crawl.

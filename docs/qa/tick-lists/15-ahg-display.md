# 15 - ahg-display: CRUD tick list

Scope: GLAM browse (the one browse page), print, CSV export, display profiles, levels, fields, browse settings, tree view.

Source: route list and Blade views at `/usr/share/nginx/heratio-dev`, screens rendered logged in on the dev site (http://192.168.0.112:8090, database `heratio_dev`) on 8 December 2026. Read-only crawl: GET requests only, no form was submitted. See README.md for the legend and the rules for ticking.

The GLAM browse is the one browse page; filters are listed once on S3. CSV export and print were recorded, not opened (export is a download).

## Screens

| # | URL pattern | Rendered as | Status | Purpose / heading |
| --- | --- | --- | --- | --- |
| S1 | `explore/{slug}` | `/explore/mineral-current` | 200 -> /glam/browse?ancestor=912541&view=graph&topLevel=0&type=all | Mineral Current |
| S2 | `glam` | `/glam` | 200 | Display Configuration |
| S3 | `glam/browse` | `/glam/browse` | 200 | Showing 9,311 results |
| S4 | `glam/browse-embedded` | `/glam/browse-embedded` | 200 |  |
| S5 | `glam/browseAjax` | `/glam/browseAjax` | 200 | Showing 9,311 results |
| S6 | `glam/bulkSetType` | `/glam/bulkSetType` | 200 | Bulk Set Object Types |
| S7 | `glam/fields` | `/glam/fields` | 200 | Field Mappings |
| S8 | `glam/levels` | `/glam/levels` | 200 | Levels of Description |
| S9 | `glam/print` | `/glam/print` | 200 | GLAM Browse Results |
| S10 | `glam/profiles` | `/glam/profiles` | 200 | Display Profiles |
| S11 | `glam/reindex` | `/glam/reindex` | 500 | Symfony\Component\Routing\Exception\RouteNotFoundException |
| S12 | `glam/search` | `/glam/search` | 200 | Search Results |
| S13 | `glam/settings` | `/glam/settings` | 200 | Browse Settings |
| S14 | `glam/treeview` | `/glam/treeview` | 200 | Treeview |

### Endpoints that are not screens

JSON/AJAX lookups, exports and downloads, and GET routes with side effects. They have no fields of their own; tick them through the screen control that calls them.

- [x] `GET|POST` glam/assignProfile - not opened by the crawl (action endpoint (writes when params given)) : returns the right data for the calling screen - test: DisplayTickTest::test_a_profile_is_assigned_and_results_are_cited
- [x] `GET|POST` glam/changeType - not opened by the crawl (action endpoint (writes when params given)) : returns the right data for the calling screen - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below
- [x] `GET` glam/exportCsv - export or download : returns the right data for the calling screen - test: DisplayTickTest::test_print_and_csv_hold_the_same_records_as_the_list
- [x] `GET` glam/getBrowseSettings - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen - test: DisplayTickTest::test_a_profile_is_assigned_and_results_are_cited
- [x] `GET|POST` glam/setType - not opened by the crawl (action endpoint (writes when params given)) : returns the right data for the calling screen - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below

## S1. Mineral Current

Route: `GET explore/{slug}` (`DisplayController@exploreCollection`)
Checked at: `/explore/mineral-current`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [x] Search within these results (placeholder only, no label) (`(no name)`, text) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, the matching record lights up
- [x] Search the whole catalogue (placeholder only, no label) (`c`, text) : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, boat -> graph of 3 of 3 results

### Buttons and links

- [x] Back to the list (`/glam/browse?ancestor=912541&topLevel=0&type=all`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200
- [x] ⌂ Home (`#homebtn listener:click; script refs #homebtn .homebtn`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200
- [x] English (`listener:click; script refs [data-lang] .on`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200
- [x] Afrikaans (`listener:click; script refs [data-lang]`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200
- [x] Connections (`script refs [data-v] data-v=graph .on`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200
- [x] Collection map (`script refs [data-v] data-v=map`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200
- [x] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - live check 2026-12-14 (dev check user, saves intercepted), :8090, boat -> graph of 3 of 3 results
- [x] Explore the map (`#openmap listener:click; script refs #openmap .go`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200
- [x] Collection map (`script refs [data-mapview] .go`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200
- [x] Open the collection's record (`/mineral-current`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, control works: screen or language switches, links open 200

## S2. Display Configuration

Route: `GET glam` (`DisplayAdminController@index`)
Checked at: `/glam`

Views: `packages/ahg-display/resources/views/display/index.blade.php`

### Buttons and links

- [x] View all (`/glam/profiles`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Display Profiles (`/glam/profiles`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Levels of Description (`/glam/levels`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Field Mappings (`/glam/fields`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Bulk Set Object Types (`/glam/bulkSetType`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Browse Settings (`/glam/settings`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Pagination / breadcrumb links x1 : move between pages and keep filters - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200

## S3. Showing 9,311 results

Route: `GET glam/browse` (`DisplayController@browse`)
Checked at: `/glam/browse`

Views: `packages/ahg-display/resources/views/display/browse.blade.php`, `packages/ahg-display/resources/views/display/_broken-items.blade.php`, `packages/ahg-display/resources/views/display/_advanced-search.blade.php`, `packages/ahg-display/resources/views/display/_browse_content.blade.php`, `packages/ahg-search/resources/views/cite/_button.blade.php`, `packages/ahg-display/resources/views/display/_discovery_meta.blade.php`

Forms:

- forms x3 (one per row, first is form 0): `GET /glam/browse` -> `DisplayController@browse` (filter)
- form 2: `POST /glam/cite` -> `CiteController@browse` (action)

### Fields

**Tab: Basic**

- [x] Any field (`query`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, typed search submits and keeps the filters
- [x] Title (`title`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Identifier (`identifier`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Reference code (`referenceCode`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list

**Tab: Content**

- [x] Scope and content (`scopeAndContent`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Extent and medium (`extentAndMedium`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Archival history (`archivalHistory`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Acquisition (`acquisition`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list

**Tab: Access Points**

- [x] Creator (`creatorSearch`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Subject (`subjectSearch`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Place (`placeSearch`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Genre (`genreSearch`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list

**Tab: Dates**

- [x] Date from (`startDate`, date) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Date to (`endDate`, date) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Date matching (`rangeType`, select, options: hardcoded list (inclusive, exact); 2 on screen) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list

**Tab: Filters**

- [x] Operator (`so[]`, select, options: hardcoded list (and, or, not); 3 on screen) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Search specific field (`sq[]`, text) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Field (`sf[]`, select, options: `$activeFields`; 12 on screen) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] Sector (`type`, select, options: hardcoded list (archive, library, museum, gallery, dam); 6 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter narrows the list to the count shown beside it; picker lists its options
- [x] Level of description (`level`, select, options: `$activeLevels`; 28 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter narrows the list to the count shown beside it; picker lists its options
- [x] Repository (`repo`, select (searchable), options: `$repositories` = $singleRepoMode ? collect() : $this->getLiveFacet('repository'); 2 on screen) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter narrows the list to the count shown beside it; picker lists its options
- [x] Repository (`(no name)`, select-one) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, filter narrows the list to the count shown beside it; picker lists its options
- [x] Digital objects (`hasDigital`, select, options: hardcoded list (1, 0); 3 on screen) [collapsed section] : applies | clears | combined - test: DisplayTickTest::test_each_filter_narrows_the_list
- [x] All descriptions (`topLevel`, radio, choices: All descriptions, Top-level only) [collapsed section] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, both choices narrow and widen the list

**Advanced search options**

- [x] (no label) (`showAdvanced`, hidden, value=1) : carried through on save with the right value - live check 2026-12-14 (dev check user, saves intercepted), :8090, panel stays open after the search

**Save This Search**

- [x] Name (fills hidden `showAdvanced`, autocomplete, required) [in dialog] : used by the page script (not in a form); effect visible - test: DisplayTickTest::test_a_saved_search_is_listed_and_runs_again - live check 2026-12-14 (dev check user, saves intercepted), :8090, empty name is refused with a message
- [x] Make public (shareable link) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - test: DisplayTickTest::test_a_public_saved_search_opens_for_anyone_until_made_private (kept on request, 14 Dec, and fixed)
- [x] Global (visible to all users) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, removed: nothing stored or used it
- [x] Notify me of new results (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible - live check 2026-12-14 (dev check user, saves intercepted), :8090, removed: nothing stored or used it
- [x] (no label) (`type`, hidden, value=archive) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`view`, hidden, value=table) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`limit`, hidden, value=10) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`sort`, hidden, value=lastUpdated) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] Search (`query`, text) : applies | clears | combined - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, typed search submits and keeps the filters

**Semantic Search**

- [x] (no label) (`type`, hidden, value=archive) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`view`, hidden, value=table) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`limit`, hidden, value=10) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`sort`, hidden, value=lastUpdated) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value - test: DisplayTickTest::test_every_link_and_form_keeps_the_search
- [x] Search query (`query`, text) [in dialog] : applies | clears | combined - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, typed search submits and keeps the filters
- [x] Expand search with synonyms (`semantic`, checkbox) [in dialog] : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, on when the popup opens (fixed); on and off both submit

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `object_id` (input, `_broken-items.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: DisplayTickTest::test_a_record_without_an_address_is_shown_to_administrators_and_fixed

### Buttons and links

- [x] Item links x10 (e.g. "GLAM Type", "Creator") (`data-bs-toggle=collapse data-bs-target=#facetType`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all 10 sections open and close
- [x] Item links x25 (e.g. "All", "Photo/DAM 59") (`/glam/browse?topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Archive 9,311 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] All x9 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Item links x31 (e.g. "Engelbrecht Family 1", "AHG Donor 1") (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&creator=830`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Advanced search options (`data-bs-toggle=collapse data-bs-target=#glamAdvancedSearchPanel`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and shows its fields
- [x] Item links x5 (e.g. "All", "Library") (`/glam/browse?showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, panel stays open after the search
- [x] Archive (`/glam/browse?type=archive&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, panel stays open after the search
- [x] Gallery (`/glam/browse?type=gallery&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, panel stays open after the search
- [x] Basic (`data-bs-toggle=tab data-bs-target=#adv-basic listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and shows its fields
- [x] Content (`data-bs-toggle=tab data-bs-target=#adv-content`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and shows its fields
- [x] Access Points (`data-bs-toggle=tab data-bs-target=#adv-access`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and shows its fields
- [x] Dates (`data-bs-toggle=tab data-bs-target=#adv-dates`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and shows its fields
- [x] Filters (`data-bs-toggle=tab data-bs-target=#adv-filters`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and shows its fields
- [x] Add criterion (`#add-field-search-btn listener:click; script refs #add-field-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, adds a row; its x removes it
- [x] Search x3 (`GET /glam/browse`) : does what it says; result checked (list or results update to match the inputs) - live check 2026-12-14 (dev check user, saves intercepted), :8090, all three search forms submit
- [x] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, both popups close, nothing sent
- [x] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects) - live check 2026-12-14 (dev check user, saves intercepted), :8090, both popups close, nothing sent
- [x] Save (`#glam-save-search-btn listener:click; script refs #glam-save-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label) - test: DisplayTickTest::test_a_saved_search_is_listed_and_runs_again - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup sends the name and the search
- [x] Semantic Search (`data-bs-toggle=modal data-bs-target=#semanticSearchModal #openSemanticSearchBtn`) : does what it says; result checked (dialog opens with the expected content) - live check 2026-12-14 (dev check user, saves intercepted), :8090, popup opens, submits, closes
- [x] Archive (`/glam/browse?type=all&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Clear all (`/glam/browse?type=all`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Print (`/glam/print`) : does what it says; result checked (print view opens with the right records) - test: DisplayTickTest::test_print_and_csv_hold_the_same_records_as_the_list
- [x] CSV (`/glam/exportCsv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen) - test: DisplayTickTest::test_print_and_csv_hold_the_same_records_as_the_list
- [x] Cite (`POST /glam/cite`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: DisplayTickTest::test_a_profile_is_assigned_and_results_are_cited
- [x] Card view (`/glam/browse?type=archive&topLevel=0&view=card&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Grid view (`/glam/browse?type=archive&topLevel=0&view=grid&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Full width (`/glam/browse?type=archive&topLevel=0&view=full&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Marketplace-style tiles (`/glam/browse?type=archive&topLevel=0&view=tile&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Table view (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Visual graph (`/glam/browse?view=graph`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens with the same search
- [x] With digital objects (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&hasDigital=1`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Top-level descriptions only (`/glam/browse?type=archive&topLevel=1&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Edit as grid (`/informationobject/grid?ids=768%2C829%2C837%2C845%2C857%2C861%2C873%2C878%2C886%2C941`) : does what it says; result checked (edit form opens for this record with stored values) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens Grid editing for the records on the page
- [x] 10/page (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, menu opens; each choice loads
- [x] Sort: Date created (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, menu opens; each choice loads
- [x] Ascending (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, menu opens; each choice loads
- [x] 10 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Date created (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Ascending (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&sortDir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Item links x9 (e.g. "30", "50") (`/glam/browse?type=archive&topLevel=0&view=table&limit=30&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match
- [x] Add to clipboard x10 (`script refs data-clipboard-type=informationObject [data-title] .clipboard; jquery-delegated:click button.clipboard`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 10 clicks, 10 records
- [x] Search tips (`/help/article/search-syntax-and-close-matches`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens the help page
- [x] Row links x10 (`{fallbackPlaceholder}`, e.g. `/atom-training-manual-v3-0`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 10 of 10 open, in all five views
- [x] Pagination / breadcrumb links x6 : move between pages and keep filters - test: DisplayTickTest::test_every_link_and_form_keeps_the_search - live check 2026-12-14 (dev check user, saves intercepted), :8090, 96 links followed: all open, keep the search, and the counts match

## S4. glam/browse-embedded

Route: `GET glam/browse-embedded` (`DisplayController@browseEmbedded`)
Checked at: `/glam/browse-embedded`

Views: `packages/ahg-display/resources/views/browse-embedded.blade.php`

### Buttons and links

- [x] Item links x6 (e.g. "GLAM Type", "Subject") (`data-bs-toggle=collapse data-bs-target=#embFacetType`) : does what it says; result checked (section expands and collapses) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes inside a page
- [x] Item links x23 (e.g. "All", "Photo/DAM") (`/glam/browse?view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] Archive x2 (`/glam/browse?view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] All x5 (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] Item links x22 (e.g. "Digital Photography", "Egyptian") (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc&subject=898`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] Full Browse Page (`/glam/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] Advanced Search (`/glam/browse`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] [icon fas fa-th-large] (`/glam/browse?type=archive&view=card&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] [icon fas fa-th] (`/glam/browse?type=archive&view=grid&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] [icon fas fa-list] (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] 10/page (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes inside a page
- [x] Sort: Title (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes inside a page
- [x] Ascending (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works) - live check 2026-12-14 (dev check user, saves intercepted), :8090, opens and closes inside a page
- [x] 10 (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] Ascending (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] Item links x10 (e.g. "25", "50") (`/glam/browse?type=archive&view=table&limit=25&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] Row links x10 (`{fallbackPlaceholder}`, e.g. `/atom-training-manual-v3-0`) : each opens the right record; result checked (opens the right page/record) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed
- [x] Pagination / breadcrumb links x5 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, 73 links followed: all open 200 and keep the search; page links fixed

## S5. Showing 9,311 results

Route: `GET glam/browseAjax` (`DisplayController@browseAjax`)
Checked at: `/glam/browseAjax`

Views: `packages/ahg-display/resources/views/display/browse.blade.php`, `packages/ahg-display/resources/views/display/_broken-items.blade.php`, `packages/ahg-display/resources/views/display/_advanced-search.blade.php`, `packages/ahg-display/resources/views/display/_browse_content.blade.php`, `packages/ahg-search/resources/views/cite/_button.blade.php`, `packages/ahg-display/resources/views/display/_discovery_meta.blade.php`

Same screen as S3 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [x] `/glam/browseAjax` opens the same screen as S3 : does what it says; result checked (same heading, data and controls) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere

## S6. Bulk Set Object Types

Route: `GET glam/bulkSetType` (`DisplayAdminController@bulkSetType`)
Checked at: `/glam/bulkSetType`

Views: `packages/ahg-display/resources/views/display/bulk-set-type.blade.php`

Forms:

- form 0: `POST /glam/bulkSetType` -> `DisplayAdminController@bulkSetType` (action)

### Fields

**Select Collection and Type**

- [x] Top-Level Collection (`collection_id`, select, required, options: `$collections` = DB::table('information_object as io') ->leftJoin('information_object_i18n as i18n', functi; 9128 on screen) (CHECK: not saved? `collection_id` not found in `DisplayAdminController@bulkSetType` or its services) : C saved by this form | R shown after save - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [x] `type` (input, `bulk-set-type.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below

### Buttons and links

- [x] Back (`/glam`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Cancel (`/glam`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Apply to Collection (`POST /glam/bulkSetType`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200

## S7. Field Mappings

Route: `GET glam/fields` (`DisplayAdminController@fields`)
Checked at: `/glam/fields`

Views: `packages/ahg-display/resources/views/display/fields.blade.php`

### Buttons and links

- [x] Back (`/glam`) : does what it says; result checked (returns without saving) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200

## S8. Levels of Description

Route: `GET glam/levels` (`DisplayAdminController@levels`)
Checked at: `/glam/levels`

Views: `packages/ahg-display/resources/views/display/levels.blade.php`

Forms:

- form 0: `GET /glam/levels` -> `DisplayAdminController@levels` (filter)

### Fields

**(no section heading)**

- [x] Filter by domain: (`domain`, select, options: hardcoded PHP array (`$domains`); 7 on screen) : applies | clears | combined - live check 2026-12-14 (dev check user, saves intercepted), :8090, 40 levels, 5 for museum, 40 after Clear

### Buttons and links

- [x] Back (`/glam`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Filter (`GET /glam/levels`) : does what it says; result checked (list or results update to match the inputs) - live check 2026-12-14 (dev check user, saves intercepted), :8090, 40 levels, 5 for museum, 40 after Clear
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200

## S9. GLAM Browse Results

Route: `GET glam/print` (`DisplayController@printView`)
Checked at: `/glam/print`

Views: `packages/ahg-display/resources/views/display/print.blade.php`

### Buttons and links

- [x] Print this page (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label) - live check 2026-12-14 (dev check user, saves intercepted), :8090, button opens the print window

## S10. Display Profiles

Route: `GET glam/profiles` (`DisplayAdminController@profiles`)
Checked at: `/glam/profiles`

Views: `packages/ahg-display/resources/views/display/profiles.blade.php`

### Buttons and links

- [x] Back (`/glam`) : does what it says; result checked (returns without saving) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200

## S11. Symfony\Component\Routing\Exception\RouteNotFoundException

Route: `GET glam/reindex` (`DisplayController@reindex`)
Checked at: `/glam/reindex`

Views: `packages/ahg-display/resources/views/reindex.blade.php`

Server error on load (see Flags); nothing else to list until it renders.

## S12. glam/search

Route: `GET glam/search` (`DisplayController@glamSearch`)
Checked at: `/glam/search`

Views: `packages/ahg-display/resources/views/search.blade.php`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**Filter Results**

- [x] Search... (placeholder only, no label) (`query`, text) : applies | clears | combined - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere (page replaced: leads to the browse page with the same search)

**Browse All**

- [x] 1 unlabelled, unnamed select input(s) (no name, select) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere (page replaced: leads to the browse page with the same search)

### Buttons and links

- [x] [icon fas fa-search] (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere (page replaced: leads to the browse page with the same search)
- [x] Cards (`/?layout=card`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere (page replaced: leads to the browse page with the same search)
- [x] Grid (`/?layout=grid`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere (page replaced: leads to the browse page with the same search)
- [x] List (`/?layout=list`) : does what it says; result checked (opens the right page/record) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere (page replaced: leads to the browse page with the same search)

## S13. Browse Settings

Route: `GET glam/settings` (`DisplayBrowseSettingsController@browseSettings`)
Checked at: `/glam/settings`

Views: `packages/ahg-display/resources/views/display/browse-settings.blade.php`

Forms:

- form 0: `POST /glam/settings` -> `DisplayBrowseSettingsController@browseSettings` (action)

### Fields

**Browse Preferences**

- [x] Use GLAM Browse as default (`use_glam_browse`, checkbox) : C saved by this form | R shown after save - live check 2026-12-14 (dev check user, saves intercepted), :8090, removed: every browse link already opens this page, so it did nothing
- [x] Default View (`default_view`, select, options: hardcoded list (list, card, table); 3 on screen) : C saved by this form | R shown after save - test: DisplayTickTest::test_browse_settings_are_saved_and_obeyed
- [x] Items Per Page (`items_per_page`, select, options: hardcoded list in Blade (@foreach over literal array); 5 on screen) : C saved by this form | R shown after save - test: DisplayTickTest::test_browse_settings_are_saved_and_obeyed
- [x] Sort By (`default_sort_field`, select, options: hardcoded list (updated_at, title, identifier, date, startdate); 5 on screen) : C saved by this form | R shown after save - test: DisplayTickTest::test_browse_settings_are_saved_and_obeyed
- [x] Direction (`default_sort_direction`, select, options: hardcoded list (desc, asc); 2 on screen) : C saved by this form | R shown after save - test: DisplayTickTest::test_browse_settings_are_saved_and_obeyed
- [x] Show filter sidebar (facets) (`show_facets`, checkbox) : C saved by this form | R shown after save - test: DisplayTickTest::test_browse_settings_are_saved_and_obeyed
- [x] Remember my last used filters (`remember_filters`, checkbox) : C saved by this form | R shown after save - test: DisplayTickTest::test_browse_settings_are_saved_and_obeyed

### Buttons and links

- [x] Save Settings (`POST /glam/settings`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted) - test: DisplayTickTest::test_browse_settings_are_saved_and_obeyed
- [x] Cancel (`/glam/browse`) : does what it says; result checked (returns without saving) - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200
- [x] Reset to Defaults (`#reset-settings listener:click; script refs #reset-settings`) : does what it says; result checked (handler runs and the visible effect matches the label) - test: DisplayTickTest::test_browse_settings_are_saved_and_obeyed - live check 2026-12-14 (dev check user, saves intercepted), :8090, asks first, then resets
- [x] Pagination / breadcrumb links x2 : move between pages and keep filters - live check 2026-12-14 (dev check user, saves intercepted), :8090, link opens 200

## S14. Treeview

Route: `GET glam/treeview` (`DisplayController@treeviewPage`)
Checked at: `/glam/treeview`

Views: `packages/ahg-display/resources/views/treeview-page.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

## Flags

- [x] GET route changes data: `glam/assignProfile` - action endpoint (writes when params given) - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below (now POST only)
- [x] GET route changes data: `glam/changeType` - action endpoint (writes when params given) - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below (now POST only)
- [x] GET route changes data: `glam/setType` - action endpoint (writes when params given) - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below (now POST only)
- [x] S3 `glam/browse`: hardcoded option list for `rangeType` (hardcoded list (inclusive, exact)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: fixed choices of the page itself, not catalogue values; each one works
- [x] S3 `glam/browse`: hardcoded option list for `so[]` (hardcoded list (and, or, not)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: fixed choices of the page itself, not catalogue values; each one works
- [x] S3 `glam/browse`: hardcoded option list for `type` (hardcoded list (archive, library, museum, gallery, dam)) - live check 2026-12-14 (dev check user, saves intercepted), :8090, now read from the Dropdown Manager list glam_sector
- [x] S3 `glam/browse`: hardcoded option list for `hasDigital` (hardcoded list (1, 0)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: fixed choices of the page itself, not catalogue values; each one works
- [x] S6 `glam/bulkSetType`: field `collection_id` (Top-Level Collection) is not read by `DisplayAdminController@bulkSetType` or its services (not saved / ignored?) - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below (fixed)
- [x] S8 `glam/levels`: hardcoded option list for `domain` (hardcoded PHP array (`$domains`)) - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere (now the domains the levels carry)
- [x] S11 `glam/reindex`: HTTP 500 on `/glam/reindex`: Internal Server Error Symfony\Component\Routing\Exception\RouteNotFoundException vendor/laravel/framework/src/Illuminate/Routing/UrlGenerator.php:552 Route [display.index] not defined. - test: DisplayTickTest::test_admin_pages_open_and_old_addresses_lead_somewhere (fixed: leads to Display Configuration)
- [x] S13 `glam/settings`: hardcoded option list for `default_view` (hardcoded list (list, card, table)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: fixed choices of the page itself, not catalogue values; each one works
- [x] S13 `glam/settings`: hardcoded option list for `items_per_page` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: fixed choices of the page itself, not catalogue values; each one works
- [x] S13 `glam/settings`: hardcoded option list for `default_sort_field` (hardcoded list (updated_at, title, identifier, date, startdate)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: fixed choices of the page itself, not catalogue values; each one works
- [x] S13 `glam/settings`: hardcoded option list for `default_sort_direction` (hardcoded list (desc, asc)) - low: UI control values (page size, sort, yes/no) - live check 2026-12-14 (dev check user, saves intercepted), :8090, reviewed: fixed choices of the page itself, not catalogue values; each one works
- [x] Bulk set type cannot work as built: the form posts `collection_id` but `DisplayAdminController@bulkSetType` reads `parent_id`, so the type is set on object 0 and no descendants. - test: DisplayTickTest::test_object_types_are_set_on_the_collection_and_everything_below (fixed)
- [x] Repository filter: the only repository on heratio_dev is id 6, the root repository in the AtoM data model (excluded from repository browse). It was given the name "Heratio Demonstration Repository" by the QA seed so the repository filters have an entry; 13 descriptions point at it. - live check 2026-12-14 (dev check user, saves intercepted), :8090, data on dev only, no code change: the repository filter opens and lists it

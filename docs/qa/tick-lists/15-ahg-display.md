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

- [ ] `GET|POST` glam/assignProfile - not opened by the crawl (action endpoint (writes when params given)) : returns the right data for the calling screen
- [ ] `GET|POST` glam/changeType - not opened by the crawl (action endpoint (writes when params given)) : returns the right data for the calling screen
- [ ] `GET` glam/exportCsv - export or download : returns the right data for the calling screen
- [ ] `GET` glam/getBrowseSettings - AJAX/JSON lookup (crawl: HTTP 200, application/json) : returns the right data for the calling screen
- [ ] `GET|POST` glam/setType - not opened by the crawl (action endpoint (writes when params given)) : returns the right data for the calling screen

## S1. Mineral Current

Route: `GET explore/{slug}` (`DisplayController@exploreCollection`)
Checked at: `/explore/mineral-current`

Forms:

- form 0: `GET (none: posts to self)` (filter)

### Fields

**(no section heading)**

- [ ] Search within these results (placeholder only, no label) (`(no name)`, text) : used by the page script (not in a form); effect visible
- [ ] Search the whole catalogue (placeholder only, no label) (`c`, text) : applies | clears | combined

### Buttons and links

- [ ] Back to the list (`/glam/browse?ancestor=912541&topLevel=0&type=all`) : does what it says; result checked (returns without saving)
- [ ] ⌂ Home (`#homebtn listener:click; script refs #homebtn .homebtn`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] English (`listener:click; script refs [data-lang] .on`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Afrikaans (`listener:click; script refs [data-lang]`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Connections (`script refs [data-v] data-v=graph .on`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Collection map (`script refs [data-v] data-v=map`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Search (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Explore the map (`#openmap listener:click; script refs #openmap .go`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Collection map (`script refs [data-mapview] .go`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Open the collection's record (`/mineral-current`) : does what it says; result checked (opens the right page/record)

## S2. Display Configuration

Route: `GET glam` (`DisplayAdminController@index`)
Checked at: `/glam`

Views: `packages/ahg-display/resources/views/display/index.blade.php`

### Buttons and links

- [ ] View all (`/glam/profiles`) : does what it says; result checked (opens the right page/record)
- [ ] Display Profiles (`/glam/profiles`) : does what it says; result checked (opens the right page/record)
- [ ] Levels of Description (`/glam/levels`) : does what it says; result checked (opens the right page/record)
- [ ] Field Mappings (`/glam/fields`) : does what it says; result checked (opens the right page/record)
- [ ] Bulk Set Object Types (`/glam/bulkSetType`) : does what it says; result checked (opens the right page/record)
- [ ] Browse Settings (`/glam/settings`) : does what it says; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x1 : move between pages and keep filters

## S3. Showing 9,311 results

Route: `GET glam/browse` (`DisplayController@browse`)
Checked at: `/glam/browse`

Views: `packages/ahg-display/resources/views/display/browse.blade.php`, `packages/ahg-display/resources/views/display/_broken-items.blade.php`, `packages/ahg-display/resources/views/display/_advanced-search.blade.php`, `packages/ahg-display/resources/views/display/_browse_content.blade.php`, `packages/ahg-search/resources/views/cite/_button.blade.php`, `packages/ahg-display/resources/views/display/_discovery_meta.blade.php`

Forms:

- forms x3 (one per row, first is form 0): `GET /glam/browse` -> `DisplayController@browse` (filter)
- form 2: `POST /glam/cite` -> `CiteController@browse` (action)

### Fields

**Tab: Basic**

- [ ] Any field (`query`, text) [collapsed section] : applies | clears | combined
- [ ] Title (`title`, text) [collapsed section] : applies | clears | combined
- [ ] Identifier (`identifier`, text) [collapsed section] : applies | clears | combined
- [ ] Reference code (`referenceCode`, text) [collapsed section] : applies | clears | combined

**Tab: Content**

- [ ] Scope and content (`scopeAndContent`, text) [collapsed section] : applies | clears | combined
- [ ] Extent and medium (`extentAndMedium`, text) [collapsed section] : applies | clears | combined
- [ ] Archival history (`archivalHistory`, text) [collapsed section] : applies | clears | combined
- [ ] Acquisition (`acquisition`, text) [collapsed section] : applies | clears | combined

**Tab: Access Points**

- [ ] Creator (`creatorSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Subject (`subjectSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Place (`placeSearch`, text) [collapsed section] : applies | clears | combined
- [ ] Genre (`genreSearch`, text) [collapsed section] : applies | clears | combined

**Tab: Dates**

- [ ] Date from (`startDate`, date) [collapsed section] : applies | clears | combined
- [ ] Date to (`endDate`, date) [collapsed section] : applies | clears | combined
- [ ] Date matching (`rangeType`, select, options: hardcoded list (inclusive, exact); 2 on screen) [collapsed section] : applies | clears | combined

**Tab: Filters**

- [ ] Operator (`so[]`, select, options: hardcoded list (and, or, not); 3 on screen) [collapsed section] : applies | clears | combined
- [ ] Search specific field (`sq[]`, text) [collapsed section] : applies | clears | combined
- [ ] Field (`sf[]`, select, options: `$activeFields`; 12 on screen) [collapsed section] : applies | clears | combined
- [ ] Sector (`type`, select, options: hardcoded list (archive, library, museum, gallery, dam); 6 on screen) [collapsed section] : applies | clears | combined
- [ ] Level of description (`level`, select, options: `$activeLevels`; 28 on screen) [collapsed section] : applies | clears | combined
- [ ] Repository (`repo`, select (searchable), options: `$repositories` = $singleRepoMode ? collect() : $this->getLiveFacet('repository'); 2 on screen) [collapsed section] : applies | clears | combined
- [ ] Repository (`(no name)`, select-one) [collapsed section] (CHECK: input has no name, value is never submitted; JS helper?) : applies | clears | combined
- [ ] Digital objects (`hasDigital`, select, options: hardcoded list (1, 0); 3 on screen) [collapsed section] : applies | clears | combined
- [ ] All descriptions (`topLevel`, radio, choices: All descriptions, Top-level only) [collapsed section] : applies | clears | combined

**Advanced search options**

- [ ] (no label) (`showAdvanced`, hidden, value=1) : carried through on save with the right value

**Save This Search**

- [ ] Name (fills hidden `showAdvanced`, autocomplete, required) [in dialog] : used by the page script (not in a form); effect visible
- [ ] Make public (shareable link) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Global (visible to all users) (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] Notify me of new results (`(no name)`, checkbox) [in dialog] (CHECK: input has no name, value is never submitted; JS helper?) : used by the page script (not in a form); effect visible
- [ ] (no label) (`type`, hidden, value=archive) : carried through on save with the right value
- [ ] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value
- [ ] (no label) (`view`, hidden, value=table) : carried through on save with the right value
- [ ] (no label) (`limit`, hidden, value=10) : carried through on save with the right value
- [ ] (no label) (`sort`, hidden, value=lastUpdated) : carried through on save with the right value
- [ ] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value
- [ ] Search (`query`, text) : applies | clears | combined

**Semantic Search**

- [ ] (no label) (`type`, hidden, value=archive) : carried through on save with the right value
- [ ] (no label) (`topLevel`, hidden, value=0) : carried through on save with the right value
- [ ] (no label) (`view`, hidden, value=table) : carried through on save with the right value
- [ ] (no label) (`limit`, hidden, value=10) : carried through on save with the right value
- [ ] (no label) (`sort`, hidden, value=lastUpdated) : carried through on save with the right value
- [ ] (no label) (`dir`, hidden, value=asc) : carried through on save with the right value
- [ ] Search query (`query`, text) [in dialog] : applies | clears | combined
- [ ] Expand search with synonyms (`semantic`, checkbox) [in dialog] : applies | clears | combined

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `object_id` (input, `_broken-items.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Item links x10 (e.g. "GLAM Type", "Creator") (`data-bs-toggle=collapse data-bs-target=#facetType`) : does what it says; result checked (section expands and collapses)
- [ ] Item links x25 (e.g. "All", "Photo/DAM 59") (`/glam/browse?topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Archive 9,311 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] All x9 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Item links x31 (e.g. "Engelbrecht Family 1", "AHG Donor 1") (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&creator=830`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Advanced search options (`data-bs-toggle=collapse data-bs-target=#glamAdvancedSearchPanel`) : does what it says; result checked (section expands and collapses)
- [ ] Item links x5 (e.g. "All", "Library") (`/glam/browse?showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Archive (`/glam/browse?type=archive&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Gallery (`/glam/browse?type=gallery&showAdvanced=1`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Basic (`data-bs-toggle=tab data-bs-target=#adv-basic listener:keydown`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Content (`data-bs-toggle=tab data-bs-target=#adv-content`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Access Points (`data-bs-toggle=tab data-bs-target=#adv-access`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Dates (`data-bs-toggle=tab data-bs-target=#adv-dates`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Filters (`data-bs-toggle=tab data-bs-target=#adv-filters`) [in collapsed/hidden section] : does what it says; result checked (tab switches and shows its content)
- [ ] Add criterion (`#add-field-search-btn listener:click; script refs #add-field-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Search x3 (`GET /glam/browse`) : does what it says; result checked (list or results update to match the inputs)
- [ ] (no text: btn-close) (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Cancel x2 (`button`) [in collapsed/hidden section] : does what it says; result checked (closes the dialog/alert without side effects)
- [ ] Save (`#glam-save-search-btn listener:click; script refs #glam-save-search-btn`) [in collapsed/hidden section] : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Semantic Search (`data-bs-toggle=modal data-bs-target=#semanticSearchModal #openSemanticSearchBtn`) : does what it says; result checked (dialog opens with the expected content)
- [ ] Archive (`/glam/browse?type=all&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Clear all (`/glam/browse?type=all`) : does what it says; result checked (opens the right page/record)
- [ ] Print (`/glam/print`) : does what it says; result checked (print view opens with the right records)
- [ ] CSV (`/glam/exportCsv`) : does what it says; result checked (file downloads; opens; columns and rows match the screen)
- [ ] Cite (`POST /glam/cite`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Card view (`/glam/browse?type=archive&topLevel=0&view=card&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Grid view (`/glam/browse?type=archive&topLevel=0&view=grid&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Full width (`/glam/browse?type=archive&topLevel=0&view=full&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Marketplace-style tiles (`/glam/browse?type=archive&topLevel=0&view=tile&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Table view (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Visual graph (`/glam/browse?view=graph`) : does what it says; result checked (opens the right page/record)
- [ ] With digital objects (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&hasDigital=1`) : does what it says; result checked (opens the right page/record)
- [ ] Top-level descriptions only (`/glam/browse?type=archive&topLevel=1&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Edit as grid (`/informationobject/grid?ids=768%2C829%2C837%2C845%2C857%2C861%2C873%2C878%2C886%2C941`) : does what it says; result checked (edit form opens for this record with stored values)
- [ ] 10/page (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Sort: Date created (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Ascending (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] 10 (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Date created (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Ascending (`/glam/browse?type=archive&topLevel=0&view=table&limit=10&sort=lastUpdated&dir=asc&sortDir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Item links x9 (e.g. "30", "50") (`/glam/browse?type=archive&topLevel=0&view=table&limit=30&sort=lastUpdated&dir=asc`) [in collapsed/hidden section] : does what it says; result checked (opens the right page/record)
- [ ] Add to clipboard x10 (`script refs data-clipboard-type=informationObject [data-title] .clipboard; jquery-delegated:click button.clipboard`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Search tips (`/help/article/search-syntax-and-close-matches`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x10 (`{fallbackPlaceholder}`, e.g. `/atom-training-manual-v3-0`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x6 : move between pages and keep filters

## S4. glam/browse-embedded

Route: `GET glam/browse-embedded` (`DisplayController@browseEmbedded`)
Checked at: `/glam/browse-embedded`

Views: `packages/ahg-display/resources/views/browse-embedded.blade.php`

### Buttons and links

- [ ] Item links x6 (e.g. "GLAM Type", "Subject") (`data-bs-toggle=collapse data-bs-target=#embFacetType`) : does what it says; result checked (section expands and collapses)
- [ ] Item links x23 (e.g. "All", "Photo/DAM") (`/glam/browse?view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Archive x2 (`/glam/browse?view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] All x5 (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x22 (e.g. "Digital Photography", "Egyptian") (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc&subject=898`) : does what it says; result checked (opens the right page/record)
- [ ] Full Browse Page (`/glam/browse`) : does what it says; result checked (opens the right page/record)
- [ ] Advanced Search (`/glam/browse`) : does what it says; result checked (opens the right page/record)
- [ ] [icon fas fa-th-large] (`/glam/browse?type=archive&view=card&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] [icon fas fa-th] (`/glam/browse?type=archive&view=grid&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] [icon fas fa-list] (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] 10/page (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Sort: Title (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] Ascending (`data-bs-toggle=dropdown`) : does what it says; result checked (menu opens; each item works)
- [ ] 10 (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Ascending (`/glam/browse?type=archive&view=table&limit=10&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Item links x10 (e.g. "25", "50") (`/glam/browse?type=archive&view=table&limit=25&sort=lastUpdated&dir=asc`) : does what it says; result checked (opens the right page/record)
- [ ] Row links x10 (`{fallbackPlaceholder}`, e.g. `/atom-training-manual-v3-0`) : each opens the right record; result checked (opens the right page/record)
- [ ] Pagination / breadcrumb links x5 : move between pages and keep filters

## S5. Showing 9,311 results

Route: `GET glam/browseAjax` (`DisplayController@browseAjax`)
Checked at: `/glam/browseAjax`

Views: `packages/ahg-display/resources/views/display/browse.blade.php`, `packages/ahg-display/resources/views/display/_broken-items.blade.php`, `packages/ahg-display/resources/views/display/_advanced-search.blade.php`, `packages/ahg-display/resources/views/display/_browse_content.blade.php`, `packages/ahg-search/resources/views/cite/_button.blade.php`, `packages/ahg-display/resources/views/display/_discovery_meta.blade.php`

Same screen as S3 (same view, fields and controls; reached through another route or redirect). Tick it there; here only check that this URL opens it.

- [ ] `/glam/browseAjax` opens the same screen as S3 : does what it says; result checked (same heading, data and controls)

## S6. Bulk Set Object Types

Route: `GET glam/bulkSetType` (`DisplayAdminController@bulkSetType`)
Checked at: `/glam/bulkSetType`

Views: `packages/ahg-display/resources/views/display/bulk-set-type.blade.php`

Forms:

- form 0: `POST /glam/bulkSetType` -> `DisplayAdminController@bulkSetType` (action)

### Fields

**Select Collection and Type**

- [ ] Top-Level Collection (`collection_id`, select, required, options: `$collections` = DB::table('information_object as io') ->leftJoin('information_object_i18n as i18n', functi; 9128 on screen) (CHECK: not saved? `collection_id` not found in `DisplayAdminController@bulkSetType` or its services) : C saved by this form | R shown after save

**Fields in the Blade source that did not render here (conditional on data, role or settings)**

- [ ] `type` (input, `bulk-set-type.blade.php`) : appears when its condition holds; then C/R/U/D as for the form it sits in

### Buttons and links

- [ ] Back (`/glam`) : does what it says; result checked (returns without saving)
- [ ] Cancel (`/glam`) : does what it says; result checked (returns without saving)
- [ ] Apply to Collection (`POST /glam/bulkSetType`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S7. Field Mappings

Route: `GET glam/fields` (`DisplayAdminController@fields`)
Checked at: `/glam/fields`

Views: `packages/ahg-display/resources/views/display/fields.blade.php`

### Buttons and links

- [ ] Back (`/glam`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S8. Levels of Description

Route: `GET glam/levels` (`DisplayAdminController@levels`)
Checked at: `/glam/levels`

Views: `packages/ahg-display/resources/views/display/levels.blade.php`

Forms:

- form 0: `GET /glam/levels` -> `DisplayAdminController@levels` (filter)

### Fields

**(no section heading)**

- [ ] Filter by domain: (`domain`, select, options: hardcoded PHP array (`$domains`); 7 on screen) : applies | clears | combined

### Buttons and links

- [ ] Back (`/glam`) : does what it says; result checked (returns without saving)
- [ ] Filter (`GET /glam/levels`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S9. GLAM Browse Results

Route: `GET glam/print` (`DisplayController@printView`)
Checked at: `/glam/print`

Views: `packages/ahg-display/resources/views/display/print.blade.php`

### Buttons and links

- [ ] Print this page (`onclick=window.print() onclick; listener:click`) : does what it says; result checked (handler runs and the visible effect matches the label)

## S10. Display Profiles

Route: `GET glam/profiles` (`DisplayAdminController@profiles`)
Checked at: `/glam/profiles`

Views: `packages/ahg-display/resources/views/display/profiles.blade.php`

### Buttons and links

- [ ] Back (`/glam`) : does what it says; result checked (returns without saving)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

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

- [ ] Search... (placeholder only, no label) (`query`, text) : applies | clears | combined

**Browse All**

- [ ] 1 unlabelled, unnamed select input(s) (no name, select) (CHECK: no label and no name; script-driven, confirm each is reachable and labelled) : used by the page script (not in a form); effect visible

### Buttons and links

- [ ] [icon fas fa-search] (`GET (none: posts to self)`) : does what it says; result checked (list or results update to match the inputs)
- [ ] Cards (`/?layout=card`) : does what it says; result checked (opens the right page/record)
- [ ] Grid (`/?layout=grid`) : does what it says; result checked (opens the right page/record)
- [ ] List (`/?layout=list`) : does what it says; result checked (opens the right page/record)

## S13. Browse Settings

Route: `GET glam/settings` (`DisplayBrowseSettingsController@browseSettings`)
Checked at: `/glam/settings`

Views: `packages/ahg-display/resources/views/display/browse-settings.blade.php`

Forms:

- form 0: `POST /glam/settings` -> `DisplayBrowseSettingsController@browseSettings` (action)

### Fields

**Browse Preferences**

- [ ] Use GLAM Browse as default (`use_glam_browse`, checkbox) : C saved by this form | R shown after save
- [ ] Default View (`default_view`, select, options: hardcoded list (list, card, table); 3 on screen) : C saved by this form | R shown after save
- [ ] Items Per Page (`items_per_page`, select, options: hardcoded list in Blade (@foreach over literal array); 5 on screen) : C saved by this form | R shown after save
- [ ] Sort By (`default_sort_field`, select, options: hardcoded list (updated_at, title, identifier, date, startdate); 5 on screen) : C saved by this form | R shown after save
- [ ] Direction (`default_sort_direction`, select, options: hardcoded list (desc, asc); 2 on screen) : C saved by this form | R shown after save
- [ ] Show filter sidebar (facets) (`show_facets`, checkbox) : C saved by this form | R shown after save
- [ ] Remember my last used filters (`remember_filters`, checkbox) : C saved by this form | R shown after save

### Buttons and links

- [ ] Save Settings (`POST /glam/settings`) : does what it says; result checked (saves; redirects to the record or list; success message shown once; values persisted)
- [ ] Cancel (`/glam/browse`) : does what it says; result checked (returns without saving)
- [ ] Reset to Defaults (`#reset-settings listener:click; script refs #reset-settings`) : does what it says; result checked (handler runs and the visible effect matches the label)
- [ ] Pagination / breadcrumb links x2 : move between pages and keep filters

## S14. Treeview

Route: `GET glam/treeview` (`DisplayController@treeviewPage`)
Checked at: `/glam/treeview`

Views: `packages/ahg-display/resources/views/treeview-page.blade.php`, `packages/ahg-core/resources/views/components/pager.blade.php`

## Flags

- [ ] GET route changes data: `glam/assignProfile` - action endpoint (writes when params given)
- [ ] GET route changes data: `glam/changeType` - action endpoint (writes when params given)
- [ ] GET route changes data: `glam/setType` - action endpoint (writes when params given)
- [ ] S3 `glam/browse`: hardcoded option list for `rangeType` (hardcoded list (inclusive, exact)) - low: UI control values (page size, sort, yes/no)
- [ ] S3 `glam/browse`: hardcoded option list for `so[]` (hardcoded list (and, or, not)) - low: UI control values (page size, sort, yes/no)
- [ ] S3 `glam/browse`: hardcoded option list for `type` (hardcoded list (archive, library, museum, gallery, dam))
- [ ] S3 `glam/browse`: hardcoded option list for `hasDigital` (hardcoded list (1, 0)) - low: UI control values (page size, sort, yes/no)
- [ ] S6 `glam/bulkSetType`: field `collection_id` (Top-Level Collection) is not read by `DisplayAdminController@bulkSetType` or its services (not saved / ignored?)
- [ ] S8 `glam/levels`: hardcoded option list for `domain` (hardcoded PHP array (`$domains`))
- [ ] S11 `glam/reindex`: HTTP 500 on `/glam/reindex`: Internal Server Error Symfony\Component\Routing\Exception\RouteNotFoundException vendor/laravel/framework/src/Illuminate/Routing/UrlGenerator.php:552 Route [display.index] not defined.
- [ ] S13 `glam/settings`: hardcoded option list for `default_view` (hardcoded list (list, card, table)) - low: UI control values (page size, sort, yes/no)
- [ ] S13 `glam/settings`: hardcoded option list for `items_per_page` (hardcoded list in Blade (@foreach over literal array)) - low: UI control values (page size, sort, yes/no)
- [ ] S13 `glam/settings`: hardcoded option list for `default_sort_field` (hardcoded list (updated_at, title, identifier, date, startdate)) - low: UI control values (page size, sort, yes/no)
- [ ] S13 `glam/settings`: hardcoded option list for `default_sort_direction` (hardcoded list (desc, asc)) - low: UI control values (page size, sort, yes/no)
- [ ] Bulk set type cannot work as built: the form posts `collection_id` but `DisplayAdminController@bulkSetType` reads `parent_id`, so the type is set on object 0 and no descendants.
- [ ] Repository filter: the only repository on heratio_dev is id 6, the root repository in the AtoM data model (excluded from repository browse). It was given the name "Heratio Demonstration Repository" by the QA seed so the repository filters have an entry; 13 descriptions point at it.

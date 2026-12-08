# CRUD tick lists - 15 Heratio packages

These lists hold every field and every button or link on the screens of 15 Heratio packages, taken from the real code and from the screens as they render on the dev site. They exist so that create, read, update and delete can be proven one control at a time, by hand or by automated tests, instead of being assumed.

An item is only ticked when there is evidence for it. Write the evidence on the same line after the tick, in one of these forms:

- `- [x] ... - test: tests/Feature/GalleryEditTest.php::test_title_type_saves`
- `- [x] ... - video: docs/qa/videos/gallery-edit-2026-12-09.webm 01:42`
- `- [x] ... - live check 2026-12-09 (initials), :8090, record mineral-current`

A tick without evidence does not count. When a check fails, leave the box empty, add `FAIL:` and the issue or CallHub reference, and keep the line.

## How the lists were built (8 December 2026)

1. `php artisan route:list --json` on `/usr/share/nginx/heratio-dev`, filtered by each package's controller namespace (plus the extra screens named in each file's scope note).
2. Every GET route was opened logged in as the dev check user on http://192.168.0.112:8090 (database `heratio_dev`, which holds the NWU demo data, for example the artwork `mineral-current`, id 912541). Route parameters were filled from links found on the list screens and, where no link existed, from read-only SELECTs on `heratio_dev`.
3. The crawl was read-only: only GET requests were sent. Any POST, PUT or DELETE a page tried to send on load was blocked and is listed as a flag. Forms were never submitted. GET routes that change data (listed under each file's endpoints) were not opened.
4. From each rendered page the DOM was read: every form (action and method), every input, select and textarea including those in collapsed sections, tabs and dialogs, and every button, link, tab and toggle. Each control's handler was looked for (href, form submit, Bootstrap data attribute, inline onclick, a listener found through the browser's DevTools protocol, jQuery handlers, or a reference to the control's id, class or data attribute in the page's scripts).
5. Each screen was cross-checked with its Blade views: field names in the Blade that did not render on the record used are listed under "Fields in the Blade source that did not render here".
6. For the gallery and museum CCO forms the 14 object templates were read from the page and each field shows the level it has in each template (required, recommended, optional, hidden).
7. QA seed (same day): screens that could not be opened for lack of data were seeded on heratio_dev with `php /home/johanpiet/dev-qa-seed.php` (idempotent, refuses any database but heratio_dev, uses the application's own services, fictional people and `example.test` addresses, every row tagged "QA seed"): 12 accessions with events, donors, linked descriptions and containers; 4 donors; 2 strongrooms with 4 containers; 5 gallery artists with authority records, each the creator of two existing artworks; 3 venues; 2 facility reports; 2 heritage valuers; 3 saved report-builder reports (gallery artwork, accession and loan sources); 2 orphan works with search steps; 24 custom field definitions (every field type for gallery artwork, museum object and accession); 2 condition templates with sections and fields; a ConAss template, site profile, linked assessment with photo, queued assessment, survey and report; one exhibition opening; and the blank name of repository 6. The affected screens, their list screens and the forms that gained custom fields were then crawled again the same way.

## Legend

Field lines read: `Label (`name`, type[, required][, options: source]) [notes] : checks`.

| Check | Meaning |
| --- | --- |
| C | saved on create: enter a value, save, value is stored |
| R | shown on the record page (and on any list or export that should show it) |
| U | the edit form reloads the stored value, a changed value saves |
| U2 | editing a different field leaves this one unchanged |
| D | clearing the value (or unticking) saves it as empty, not as the old value |
| applies / clears / combined | for search and filter fields: the filter narrows the list, removing it restores the list, and it works together with the other filters |

Buttons and links read: `Text (`target or handler`) : does what it says; result checked (what to check)`. `xN` means N controls of the same kind on that screen (for example one Help button per field, or one link per record row); test at least one, and test them all where the target differs per row.

Notes in square brackets: `[collapsed section]` the control sits in a section that starts closed; `[hidden until shown by script]` it is in the DOM but hidden until another choice shows it; `[template field ...]` the CCO template levels.

Markers that need follow-up (all also listed under Flags in each file):

- `(CHECK: no handler found)`: no href, submit, Bootstrap toggle, listener or script reference was found. It may still work through a handler the crawl cannot see (for example a delegated listener on `document`), so confirm by clicking.
- `(CHECK: not saved? ...)`: the field name does not appear in the controller method the form posts to, nor in that controller's imported services. It may be saved by a helper outside that path; prove it by saving and reloading.
- `(CHECK: saved only through a generic request->all()/except() ...)`: the handler passes the whole request on, so the name was not found literally; prove by saving and reloading.
- `(CHECK: empty option list)` and `(CHECK: option with blank text)`: the select rendered with nothing to choose, or with an option that shows no text.
- Option sources: `Dropdown Manager (`group`)` means values come from `ahg_dropdown`; `term taxonomy N` from the term tables; `hardcoded ...` breaks the house rule that enumerated values come from the Dropdown Manager and is flagged. The source is read from the Blade and the controller by pattern and is a pointer, not proof.

Screens marked "not rendered: no record in heratio_dev" had no data to open them with; their fields are listed from the Blade source and need seeded data before they can be ticked. After the QA seed only one is left: `exhibition-space/{slug}/book/{placement}` (04), a JSON lookup that needs a multi-page book record with page images placed in an exhibition space, which heratio_dev does not have.

Theme chrome present on most pages (top bar, search box, clipboard, user menu, footer, voice and feedback widgets, AI assistant panel) is left out of every list. Controls dropped for that reason include: "Cart 0", "Close", "Favorites", "Open AI Library Assistant", "Open in new tab", "Privacy policy", "Reset chat", "Send", "Stay signed in", "Talk to a librarian".

## Totals

Screens = rendered or Blade-listed GET screens; endpoints = JSON lookups, exports, downloads and data-changing GET routes; fields and buttons = tick lines (grouped lines count once); flags = items in the Flags section.

| # | Package | Screens | Endpoints | Fields | Buttons/links | Flags |
| --- | --- | --- | --- | --- | --- | --- |
| 01 | [ahg-gallery](01-ahg-gallery.md) | 26 | 1 | 325 | 214 | 2 |
| 02 | [ahg-museum](02-ahg-museum.md) | 22 | 4 | 215 | 183 | 4 |
| 03 | [ahg-loan](03-ahg-loan.md) | 6 | 2 | 73 | 46 | 5 |
| 04 | [ahg-exhibition](04-ahg-exhibition.md) | 39 | 16 | 352 | 444 | 19 |
| 05 | [ahg-artwork-request](05-ahg-artwork-request.md) | 6 | 2 | 28 | 18 | 0 |
| 06 | [ahg-condition](06-ahg-condition.md) | 16 | 8 | 30 | 56 | 1 |
| 07 | [ahg-storage-manage](07-ahg-storage-manage.md) | 18 | 5 | 122 | 83 | 2 |
| 08 | [ahg-label](08-ahg-label.md) | 9 | 2 | 39 | 21 | 3 |
| 09 | [ahg-accession-manage](09-ahg-accession-manage.md) | 23 | 5 | 171 | 128 | 21 |
| 10 | [ahg-extended-rights](10-ahg-extended-rights.md) | 43 | 11 | 177 | 312 | 10 |
| 11 | [ahg-reports](11-ahg-reports.md) | 59 | 3 | 616 | 759 | 41 |
| 12 | [ahg-ingest](12-ahg-ingest.md) | 8 | 3 | 106 | 46 | 9 |
| 13 | [ahg-custom-fields](13-ahg-custom-fields.md) | 3 | 1 | 50 | 10 | 0 |
| 14 | [ahg-heritage-manage](14-ahg-heritage-manage.md) | 85 | 20 | 470 | 1345 | 33 |
| 15 | [ahg-display](15-ahg-display.md) | 14 | 5 | 59 | 101 | 16 |
| | **Total** | **377** | **88** | **2833** | **3766** | **166** |

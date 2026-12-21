> Heratio Help Center article. Category: User Guide / Gallery.

# Gallery Management

The Gallery module catalogues artworks and art objects using the CCO (Cataloguing Cultural Objects) standard, and manages the people and processes that surround a collection of art: artists, loans in and out, valuations, insurance, exhibition spaces and venues, and facility reports. Artworks are stored as standard Heratio archival descriptions (information objects) tagged with the `gallery` display type, so they reuse the platform's hierarchy, digital objects, access points, publication status, and search, while gaining a set of art-specific fields drawn from CCO. This guide explains how to browse, create, edit and manage gallery records, and how to run the supporting loan, valuation and reporting workflows.

## Overview

A gallery artwork in Heratio is an information object with three companion records:

- An entry in `display_object_config` with `object_type = 'gallery'`, which marks the record as belonging to the Gallery module.
- A row in `museum_metadata` holding the shared CCO fields (work type, classification, creator identity and role, creation dates and place, style, period, movement, school, measurements, dimensions, materials, techniques, inscription, mark description, condition, provenance, current location, rights and cataloguer details).
- A `slug` used in the public URL.

Because artworks are real information objects, they inherit the standard description fields (title, scope and content, extent and medium, archival history, access conditions, and so on), the nested-set hierarchy (`lft`/`rgt`), digital objects and thumbnails, taxonomy access points (subjects, places, genres), and publication status. New artworks start as **Draft** and must be published before they appear to the public. To publish one, open the artwork and click **More** in the buttons at the bottom of the page, then **Publication status**, choose **Published** and save. If the artwork has no level of description yet, the same page asks for one, with **Item** already chosen. The button row holds **Edit**, **Delete**, **Rename** (change the title or page address) and **Add new**. **More** holds **Publication status**, **Link physical storage** (put the artwork in a box or location), **Print label**, **Import digital objects** (upload several images at once) and **Condition reports**. Visitors who are not signed in get "page not found" for a draft artwork.

Signed-in staff see a **Rights** section under Provenance on each artwork. It shows the artwork's rights information, Traditional Knowledge labels and any embargo, with buttons to edit the rights, add or edit an embargo, and export the rights as JSON-LD.

Alongside artwork cataloguing, the module keeps its own tables for artists (`gallery_artist`), valuations (`gallery_valuation`), insurance policies (`gallery_insurance_policy`), spaces (`gallery_space`), and facility reports (`gallery_facility_report`). Gallery loans are kept in the main Loans module (`ahg_loan`, with the sector set to Gallery), and exhibitions in the Exhibitions module (`exhibition`). The older `gallery_loan` table is no longer used by any screen.

## Key features

- **CCO artwork cataloguing** - capture art-specific descriptive metadata on top of standard archival fields, with automatic slug generation and draft publication status.
- **Browse and search** - paginated browse with free-text search across title, identifier, creator, materials, techniques, classification and work type; filter by repository; sort by title, date modified, identifier or artist. Master images and thumbnails are shown where digital objects exist.
- **Artist register** - maintain an artist directory with biography, dates, nationality, representation terms, contact details and social links. Each artist page lists the artworks linked to them (matched on creator identity) and any associated authority (actor) record.
- **Loans** - gallery loans use the main Loans module: incoming and outgoing loans, the artworks on each loan, documents, insurance, status and returns. The gallery's Loans button opens that module with only gallery loans shown.
- **Valuations** - record what each artwork is worth (insurance, market, replacement and the other types in the Valuation type list) with the amount, currency, date, appraiser, validity date and notes. Each artwork has one current valuation, which is the one counted in the gallery total.
- **Venues and spaces** - record exhibition venues and the display spaces within them (area, wall length, height, lighting, climate control, weight limits).
- **Facility reports** - capture the security, fire, climate, handling and insurance conditions of a borrowing or lending institution.
- **Gallery reports** - a reporting dashboard summarising exhibitions, artists, loans, valuations, spaces and facility reports.
- **CSV import** - bulk-import artworks from CSV with CCO column mapping and a validate-only mode.
- **Audit logging** - artwork, valuation and venue create, edit and delete actions are written to the security audit log; loans are logged by the Loans module.

## How to use

### Open the Gallery dashboard

Sign in, then go to **/gallery/dashboard**. The dashboard shows:

- **Total items** - every gallery artwork, drafts included (the same records the gallery browse finds), and how many have an image or other media.
- **Artists** - the number of artists in the artist register.
- **Active loans** - gallery loans in the Loans module that are out of the building or with the borrower (dispatched, in transit, received, on loan or return requested).
- **Total current valuation** - the sum of each artwork's current valuation, shown per currency (amounts in different currencies are never added together), and the date of the most recent valuation.
- **Valuation check** - how many artworks have never been valued, and how many were last valued more than five years ago.

There is also a Quick Actions panel and a list of the ten most recently added artworks.

### Browse artworks

- Public browse: **/gallery/browse**
- Use the search box (`subquery`), the repository filter, and the sort selector (Title, Date modified, Identifier, Artist). Searching and sorting by artist use the creator name shown on the artwork.
- Click an item to open its detail page at **/gallery/{slug}**.

### View an artwork

Open **/gallery/{slug}**. The detail page assembles the full record: descriptive fields, repository, digital objects, creation events and creators, notes, subject / place / genre access points, publication status, physical storage locations, parent breadcrumbs, any linked artist record, and a linked marketplace listing if the Marketplace module is installed.

### Exhibitions, loans and valuations on the artwork page

- **Exhibited in**: exhibitions run in Heratio list themselves on the artwork page (title, dates, venue, status). Removing the artwork from an exhibition keeps the line, marked as removed. The free-text Exhibition history field is still there for shows recorded by hand.
- **Loans** (staff only): each loan in or out that includes the artwork, with the loan number, partner, dates and status.
- **Valuations** (staff only): the current value with its date and appraiser, earlier valuations, and an **Add valuation** button that opens the valuation form for this artwork.
- Public visitors see only exhibitions that have opened, and no loans or valuations.

### Add or edit an artwork

These actions require you to be signed in.

- Add: **/gallery/add** (form), submitted to **/gallery/store**.
- Edit: **/gallery/{slug}/edit** (form), submitted as an update to **/gallery/{slug}**.
- Delete: posted to **/gallery/{slug}/delete**.

The create and edit form takes its choice lists from the Dropdown Manager, and offers repositories, display standards and physical storage containers pulled from the database. **Title** is always required. The **Artwork Template** list in the sidebar works exactly like the Object Template list on the museum form, with the same fourteen templates (Painting, Sculpture, Photograph, Print, Drawing, Textile, Ceramic, Furniture, Decorative Art, Archival Object, Book/Manuscript, Numismatic, Natural Specimen and Generic Object): choosing one shows and hides fields at once, labels fields **Required** or **Recommended**, and drives the completeness bar. On save, the template's required fields are checked; if any are empty the form comes back with a list of them, and **Save anyway** saves the artwork as it is. The template is saved with the artwork and selected again when you edit it. The gallery templates have one extra optional field, **Exhibition history**: the exhibitions the work has been shown in, one per line, with venue, city, dates and catalogue number, for example 'Retrospective, Johannesburg Art Gallery, 1994, cat. 12'. For **Creator (authority)**, type part of the artist's name and pick their authority record; the artwork is linked to the artist as a creator, and the link shows under Creator on the artwork's page. Title type, credit line, marks and exhibition history are saved with the artwork and shown on its page. See the Museum Cataloguing article, under Object templates, for what each template requires. Saving a new artwork creates the information object, its i18n record, the `museum_metadata` row, the `display_object_config` (gallery) row, a unique slug, and a Draft publication status. Deleting an artwork removes it and all of its descendants and repairs the hierarchy. In the Item Physical Location section, leave Access status empty when it is not known: nothing is recorded until you fill in the section.

The **Display standard** list offers the description standards (Gallery, Museum (CCO), ISAD(G) and so on). A new artwork starts on Gallery, and so does an older one that has none set yet. Your choice is saved with the artwork; tick "Make this selection the new default for existing children" to give every record below it the same standard.

### What the artwork page shows

Everything the add and edit form saves is shown on the artwork page in the matching section: Creator (display) under Creator, Dimensions (display), height, width, depth, weight and dimension notes under Measurements, Medium (display) and Support under Materials / Techniques, culture and school under Creation, subject display, subjects depicted, iconography and named subjects under Subject, edition number, size, state and impression quality under State / Edition, related works in their own section, and the rights statement and location within the repository under Provenance. Signed-in staff also get **Print label** (opens the label page in a new tab) and **Condition reports** in the Actions bar, and **Condition assessment** in the Actions card.

If an artwork is deleted, its condition reports are kept. Opening one shows a note that the record has been deleted. Its valuations are deleted with it, and it is taken out of any exhibition it was in: the exhibition keeps a record that the artwork was there, but no longer lists or counts it. Deleting a museum object takes it out of exhibitions in the same way.

### Your own fields on the artwork form

An administrator can add fields of the gallery's own, such as "Purchase fund", "Insurance category" or "Catalogue raisonne number", at **Admin > Custom Fields** with the entity type **Gallery artwork**. They appear in an **Additional fields** section at the bottom of the add and edit form and in an **Additional fields** panel on the artwork page. Text, multi-line text, number, date, yes/no, URL, dropdown and multi-select fields are available; dropdown values come from the Dropdown Manager. Values are saved with the artwork, kept when other fields are edited, and the Artwork Template never hides them. A field marked required must be filled in before the artwork saves. See the Custom Fields user guide for the details.

When a save is refused because the template's required fields are empty, the form opens every section that holds one of the missing fields, so you can see and fill them without hunting through closed sections.

### Manage artists

- List: **/gallery/artists** (public), with search and sort (Name, Date modified, Nationality). Visitors see active artists only.
- View: **/gallery/artists/{id}** - shows the artist, their linked artworks and any associated authority record.
- Add: **/gallery/artists/create**, submitted to **/gallery/artists/store** (requires sign-in). **Display name** is required. Enter birth and death dates as YYYY-MM-DD; the artist type comes from the Dropdown Manager list `artist_type`.
- Edit: open the artist's page and choose **Edit** at the bottom (needs the update right). Untick **Active** to hide an artist from visitors; staff still see the artist in the list, marked **Inactive**, and can make them active again.

### Gallery loans

Gallery loans are recorded in the Loans module, so a loan entered there shows up everywhere loans are used (artwork pages, the touring scheduler, artwork requests). The old gallery-only loan form has been removed.

- **/gallery/loans** opens the loan list with only gallery loans shown (`/loan?sector=gallery`).
- **/gallery/loans/create** opens the new-loan form with the sector already set to Gallery. Add `?type=incoming` or `?type=outgoing` to preset the direction.
- **/gallery/loans/{id}** opens that loan in the Loans module.

For adding artworks to a loan, uploading the loan agreement, changing the status and recording the return, see the Loan Management User Guide. You need a staff account to open loans.

### Record a valuation

Valuations are for staff only (administrators, editors and contributors), the same as loans. Other signed-in users cannot open the valuation pages, and the dashboard and reports leave out every valuation figure for them.

1. Go to **/gallery/valuations** and click **Create Valuation**. To value one artwork straight away, open **/gallery/valuations/create?object_id={id}**, where `{id}` is the artwork's record number; the artwork is then already chosen.
2. Under **Artwork**, type part of the title or identifier and click the artwork in the list. Only gallery artworks are offered. Click **Change** to pick another.
3. Fill in the **Valuation Type**, **Value**, **Currency** and **Valuation Date** (all required), and if you have them the **Valid Until** date, the **Appraiser** and their organisation, and **Notes**. The valuation types and currencies come from the Dropdown Manager lists *Gallery valuation type* and *Gallery valuation currency*, so an administrator can add or rename them at **/admin/dropdowns**.
4. Leave **This is the current valuation of the artwork** ticked if this is the artwork's up-to-date value. Saving it un-ticks the artwork's older valuations. Untick it when you are entering an older valuation for the record. If an artwork has valuations but none is ticked, the newest one is treated as current.
5. Click **Save**. You return to that artwork's valuations.

To see one artwork's valuations, open **/gallery/valuations?object_id={id}**. Each row has **Edit** and **Delete** buttons. If you delete the current valuation, the newest remaining one becomes current. Editing needs edit rights and deleting needs delete rights.

### Venues and facility reports

All of the following require sign-in.

- Venues list: **/gallery/venues**; view at **/gallery/venues/{id}**; create at **/gallery/venues/create**, submitted to **/gallery/venues/store**.
- On the venue form only **Name** is required. You can also give the type, a description, the address, the total floor area in square metres, how many visitors it can hold at one time, its security level, a contact person with email and phone, and tick whether it is climate controlled and in use. Type and security level come from the Dropdown Manager lists *Gallery venue type* and *Gallery venue security level*. After saving you see the venue's page with everything you entered. Venues cannot be edited on screen yet.
- Facility report: **/gallery/facility-report/{id}**.

### Gallery reports

Go to **/gallery-reports** for the reporting dashboard. It counts:

- **Exhibitions** from the Exhibitions module: the total, those open now, those in planning (concept, planning, preparation or installation) and those opening later.
- **Artists**: total, represented by the gallery, and active.
- **Loans**: gallery loans in the Loans module, with the number active, incoming, outgoing and still being arranged.
- **Valuations**: the number of valuations, the number that are current, the **Total Value** of the current valuations per currency, and how many current valuations run out (Valid Until) in the next 90 days.

Individual reports:

- **/gallery-reports/exhibitions** - every exhibition in the Exhibitions module with type, status, venue, dates, number of objects and visitors. Filter by status (the list comes from the Dropdown Manager list *exhibition_status*).
- **/gallery-reports/facility-reports** - every facility report. Click the institution to open the full report.
- **/gallery-reports/loans** - gallery loans from the Loans module, each linked to its loan page.
- **/gallery-reports/spaces**
- **/gallery-reports/valuations** - every valuation with its artwork, amount and currency, dates, appraiser and whether it is current, plus the totals shown on the dashboard.

The legacy path **/gallery/reports** redirects to **/gallery-reports**.

### Import artworks from CSV

Run the import command from the application root:

```
php artisan sector:gallery-csv-import <filename>
```

Useful options:

- `--validate-only` - check the file without writing any records.
- `--mapping=<id>` - apply a saved mapping profile.
- `--repository=<slug>` - assign imported records to a target repository.
- `--update=<field>` - match field for updates (`identifier` or `legacyId`).
- `--update-mode=<mode>` - `skip`, `update` or `merge`.
- `--culture=<code>` - default language for translatable fields (default `en`).
- `--limit=<n>` and `--skip=<n>` - process a subset of rows.

The importer maps common CSV headers (for example `artist`, `maker` and `author` all map to creator; `medium`, `object_type` and `work_type` all map to work type) to CCO fields.

### Seed demonstration content

A demo seeder is available for evaluation environments:

```
php artisan gallery:seed-demo
```

It loads a set of sample images shipped under `docs/` as published gallery items. Options include `--source=<dir>`, `--force` (re-seed existing) and `--dry-run`.

## Importing artworks from a spreadsheet

A collection kept in Excel can be loaded in one go with the Data Ingest wizard (**Admin -> Ingestion Manager**, URL `/ingest`):

1. On the Ingestion Manager open **Gallery / museum** and download the gallery template (Excel or CSV). It has the columns Object number, Title, Artist / creator, Creator role, Date, Earliest date, Latest date, Medium, Support, Dimensions, Work type, Credit line, Location, Description, Value and Value currency; the Excel file also has a Notes sheet with the rules and a fictional example row. More columns can be added, for example Place made, Techniques, Inscriptions, Signature, Style, Provenance, Condition, Exhibition history or Valuation date. Your own spreadsheet works too: common headings such as Accession number, Artist, Medium, Size or Insurance value are recognised.
2. Start a **New Ingest** with **Sector** Gallery and standard CCO, choose the repository and whether the artworks are saved as draft or published.
3. Upload the .xlsx or .csv file, check the column mapping, then **Validate**. Every row needs a title and an object number not used elsewhere; dates are YYYY, YYYY-MM or YYYY-MM-DD; a value must be a number. Problems are listed per row and those rows are not imported.
4. **Preview** and **Commit**.

Each row becomes a gallery artwork exactly as if it had been typed into **Add artwork**: the artist is linked to the authority record with that name (a new one is created when there is none), the date and date range become the creation date, a value becomes the artwork's current valuation, and a work type that names an object template (painting, sculpture, photograph, print, ...) selects that template. Imported artworks are edited and deleted like any other. The full column list is in the Data Ingest help under "Gallery and museum spreadsheets".

## Configuration

The Gallery module has no configuration file of its own and one setting key (valuation age, below). Otherwise it relies on platform-wide settings and services:

- **Results per page** comes from the global Heratio search/display setting (`SettingHelper::hitsPerPage()`).
- **Identifiers** are taken from the value you enter; if left blank, an identifier is generated only when the gallery-sector identifier mask is enabled in the central sector-identifier configuration.
- **Storage and digital objects** use the standard Heratio storage paths and digital-object pipeline.
- **Access and reproduction conditions** are encrypted at rest only when the access-restrictions encryption category is enabled; otherwise they round-trip as plain text.
- **Choice lists** for work type, creator role and artist type are provided by the module; valuation type and valuation currency come from the Dropdown Manager; level of description, display standards and repositories come from the existing taxonomies and authority records.
- **Valuation age** - the dashboard counts a current valuation as out of date after five years. An administrator can change the number of years with the system setting `gallery_revaluation_years` (there is no screen for it yet; it is a row in the settings table).

Database tables are created idempotently from `database/install.sql`, and the module registers its routes, views and console commands on boot. No environment variables are specific to this module.

## References

- Source package: `packages/ahg-gallery/`
- GitHub issue: https://github.com/ArchiveHeritageGroup/heratio/issues/576
- Related modules: `ahg-museum` (shared CCO `museum_metadata`), `ahg-display` (GLAM browse and advanced search), `ahg-exhibition` (exhibitions and venues), `ahg-marketplace` (optional listing links).

## Artists list

Gallery > Artists lists everyone who made a gallery artwork, sorted by name:

- **Artist profiles** you have added under Gallery > Artists > Add (opens the profile);
- **creators linked to an artwork** as an authority record (opens the authority record, with the number of artworks);
- **creators named only on the artwork** (opens the gallery browse filtered to that name).

Visitors who are not signed in see only creators of published artworks. Signed-in users see the master image on the gallery browse cards; visitors see the thumbnail.

## Lending or borrowing an artwork from its page

Staff see a **Loans** panel on every artwork. **Loan out** opens a new outgoing loan with the artwork already on it; **Loan in** does the same for an incoming loan. The panel lists every loan the artwork has been on. The artworks on a loan follow the loan's status: pending, in transit, on loan, then returned when you record the return.

## Adding an artwork under another one

**Add new** at the bottom of an artwork's page opens an empty form. The new artwork is saved under the one you came from. To add an artwork at the top level, use **Gallery > Add** instead.

## Tools on the artwork page

- **Calculate dates** takes the earliest and latest dates from the records below and saves them as this artwork's creation date. If it has none yet, one is added.
- **Generate** (finding aid) is offered to people who may edit the record. Generating again replaces the earlier file.
- **Translate**: choose the source language first. **AI suggest** translates from that language. A suggestion is marked [AI] and is only stored when you save it.

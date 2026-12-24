> Heratio Help Center article. Category: User Guide / Museum.

# Museum Cataloguing (CCO)

The Museum module lets you catalogue, browse, search, and report on museum objects (paintings, sculptures, ceramics, textiles, metalwork, and other human-made artefacts) using a rich CCO-style descriptive record. Each museum object is stored as an information object with an extended `museum_metadata` record that captures work type, creator, materials and techniques, physical description, condition and treatment, inscriptions and marks, provenance and ownership history, rights, cataloguing metadata, and stylistic and cultural classification. The module ships with faceted browse, six reporting views, CIDOC-CRM export, Getty AAT and internal authority autocomplete, and a museum procedures CSV importer.

## Overview

A museum object record is composed of three layers:

- The shared `information_object` core (identifier, level of description, repository, parent, title, scope and content, extent and medium, access and reproduction conditions, physical characteristics).
- The `museum_metadata` extension (over eighty CCO fields covering object identity, creation, physical description, condition, inscriptions, provenance, rights, and classification).
- An optional `museum_metadata_i18n` translation layer that holds culture-specific values for the translatable text fields. Reads use a COALESCE fallback of current culture, then English, then the parent value, so a record always renders even if a translation is missing.

Records integrate with the rest of Heratio: digital objects, repositories, subject and place access points, publication status, the parent breadcrumb chain, ICIP cultural-sensitivity flags, field-level encryption for access and reproduction conditions, and the security audit log (create, edit, and delete are all captured with before/after snapshots).

## Key features

- Faceted browse with pagination, keyword search, and sorting.
- Full CCO catalogue record with create, edit, and delete.
- Identifier search across the record identifier plus accession number, barcode, and object number.
- Six reporting views: objects, creators, condition, provenance, style/period, and materials.
- A collection dashboard with totals, media coverage, condition coverage, provenance coverage, work-type breakdown, and recent items.
- A data-quality dashboard and per-field "missing data" drill-down.
- CIDOC-CRM export of a single object or the whole collection to RDF/XML, Turtle, or JSON-LD. Museum objects are typed as `crm:E22_Human-Made_Object`.
- Vocabulary autocomplete API: Getty AAT (live lookup, cached 24 hours), internal `ahg_dropdown` taxonomy lookups, and internal actor/term authority search.
- Authority linking and unlinking against internal actor and term records.
- Per-object views for condition, provenance chain, loans, heritage accounting, multi-file upload, and object comparison.
- museum procedures CSV import via an artisan command, with validate-only and update modes.
- Automatic sector identifier generation when no identifier is supplied and the museum mask is enabled.

## How to use

All routes are under the `/museum` prefix. Browse is public; create, edit, delete, and the dashboards and reports require authentication, and write actions are additionally gated by ACL middleware (`acl:create`, `acl:update`, `acl:delete`).

### Browse and search

- Go to `/museum/browse`.
- Filter using the facet dropdowns: work type, classification, materials, techniques, period, style, school, dynasty, cultural context, and creator identity. The dropdown values are the distinct values present in your own collection.
- Narrow by a creation-date range (`date_from` / `date_to`), which matches objects whose creation period overlaps your range.
- Use the identifier search box to find by record identifier, accession number, barcode, or object number.
- Use the keyword box for a broad search across title, scope and content, creator, materials, techniques, inscriptions, condition notes, provenance, historical/architectural/archaeological context, physical appearance, and current location.
- Sort by title, date modified, identifier, work type, or creator.

### View an object

- Open `/museum/{slug}`. The show page renders the full CCO record together with digital objects, repository, level of description, subject and place access points, publication status, and the parent breadcrumb chain.

### Exhibitions, loans and valuations

- **Exhibited in**: every exhibition the object was placed in, with the title, dates, venue and status. Taking the object out of an exhibition keeps the line, marked as removed with the date, so the history stays complete.
- **Loans** (staff only): each loan in or out that includes the object, with the loan number, partner, dates and status.
- **Valuations** (staff only): the current value, date and appraiser, earlier valuations, and an **Add valuation** button for this object.
- Public visitors see only exhibitions that have opened, and no loans or valuations.

### Create, edit, and delete

- Create: `/museum/add`. Title is required; work type, identifier, and the date fields are validated when present. The chosen object template adds its own required fields (see Object templates below). If you leave the identifier blank and a museum sector identifier mask is enabled, one is generated automatically.
- Edit: `/museum/{slug}/edit`.
- Display standard (Administration area): the list offers the description standards (Museum (CCO), ISAD(G), Dublin Core and so on). A new object starts on Museum (CCO), and so does an older object that has none set yet. Your choice is saved with the object. Tick "Make this selection the new default for existing children" to give every object below it the same standard.
- Delete: posts to `/museum/{slug}/delete`. Deletion removes the object and its descendants and repairs the nested-set tree.

### Object templates

The **Object Template** list in the sidebar of the add and edit form tells Heratio what kind of object you are cataloguing, so the form asks for the right things. There are fourteen templates. Each one marks every field as required, recommended, optional or not shown.

Painting is the starting point. Its required fields are work type, object number, title, title type, creator (display, authority and role), date (display), dimensions (display), medium (display), support and repository. The other templates change a few of those:

- **Painting**: the base set. The state and edition fields are not shown.
- **Sculpture**: depth becomes required and weight recommended; support is not shown.
- **Photograph**: support is only recommended, and edition number and size are shown.
- **Print**: edition number and edition size become required; state and impression quality are recommended.
- **Drawing**: the same as Painting.
- **Textile**: culture becomes required; the creator authority link is only recommended, since many textiles have no named maker.
- **Ceramic**: depth is required, culture recommended; support is not shown.
- **Furniture**: depth is required and marks recommended; signature is optional and support not shown.
- **Decorative Art**: depth and marks are recommended; support is not shown.
- **Archival Object**: subject (display) becomes required; the creator link and role are optional and style is not shown.
- **Book/Manuscript**: components/parts becomes recommended.
- **Numismatic**: weight and inscriptions become required; depth and support are not shown.
- **Natural Specimen**: all creator fields, attribution, style and signature are hidden; place of creation (where it was collected) and date become required.
- **Generic Object**: the same as Painting, for anything that fits nowhere else. New records start on this one.

When you choose a template, the form changes straight away, without reloading. Fields the template does not use disappear, and a section with nothing left to show disappears with them. Anything you had already typed into a hidden field is kept and still saved. Each field carries a written label: **Required** or **Recommended** (optional fields say **Optional**), and required fields also have an asterisk next to the name, so the level never depends on colour alone. Screen readers announce required fields as required.

The **Record Completeness** bar shows how many of the template's visible fields are filled in, as a percentage. It updates as you type.

When you save, Heratio checks the template's required fields. If any are empty it does not save, but returns you to the form with a list of the missing fields, those fields marked, and a list of empty recommended fields. You can fill them in, pick a template that suits the object better, or press **Save anyway** to save the record as it is. The template you chose is saved with the record and selected again the next time you edit it.

The sections that hold the missing fields are opened for you when the form comes back, so the fields are in view rather than inside closed sections.

### Cataloguing details on the object page

CCO fields the form saves that the other sections of the object page do not cover (Creator (display), Dimensions (display), Medium (display), dimension notes, school/group, subjects depicted, iconography, named subjects, physical description, components, location within the repository and the coded qualifiers) are listed in a **Cataloguing details (CCO)** section. Signed-in staff get a **Print label** button in the Actions bar. If an object is deleted, its condition reports are kept, and opening one shows a note that the record has been deleted.

### Your own fields on the object form

An administrator can add fields of the museum's own at **Admin > Custom Fields** with the entity type **Museum object**, for example "Accession source" or "Insurance category". They appear in an **Additional fields** section at the bottom of the add and edit form and in an **Additional fields** panel on the object page. Text, multi-line text, number, date, yes/no, URL, dropdown and multi-select fields are available; dropdown values come from the Dropdown Manager. Values are saved with the object, kept when other fields are edited, and the Object Template never hides them. A field marked required must be filled in before the object saves. Gallery artwork fields are a separate set and do not appear here. See the Custom Fields user guide for the details.

Every field a template marks as required is checked, including these four, which are worth knowing about:

- **Creator (authority)**: type part of the maker's name and pick their authority record from the list. Heratio links the object to that person or organisation in the same way an archival description links its creators, so the object appears with their other works. Clear the box to remove the link. If the record already has a creation date entered in the archival description editor, the date is kept.
- **Title type**: what kind of title you gave, for example 'Repository (assigned by institution)' or 'Creator (given by artist)'. The choices come from the Dropdown Manager list "CCO title type".
- **Credit line**: the wording you print on labels and in publications to acknowledge how the object came to you. Example: 'Gift of the Sekoto family, 2004'.
- **Marks and labels**: stamps, labels and marks that are not the maker's signature, such as a dealer's stamp on the back of a canvas or hallmarks under a silver bowl, with what each says and where it is.

All four appear on the object's page: title type under Title, the creator as a link under Creator, marks under Inscriptions and the credit line under Provenance / Location.

The work type qualifier, impression quality and related-work relationship lists on the museum form are the museum's own lists in the Dropdown Manager ("Museum work type qualifier", "Museum print impression quality", "Museum related work relationship"). They start with the same values as the gallery lists, and changing one does not change the other.

### Reports and dashboards

- Reports index: `/museum/reports`, with detail views at `/museum/reports/objects`, `/creators`, `/condition`, `/provenance`, `/style-period`, and `/materials`.
- Collection dashboard: `/museum/dashboard`.
- Data-quality dashboard: `/museum/quality-dashboard`, with per-field drill-down at `/museum/quality-dashboard/missing/{field}`.

Browse, the reports and the data-quality dashboard read what you enter on the form (creator, condition summary, dimensions, location, school/group). Where a record has only the older imported value, that is used instead. The provenance report includes objects with recorded provenance entries as well as those with a provenance text.

### AI tools and requests on the object page

- **Describe Object/Image** writes a draft description in a dialog. Nothing is saved: check the text and copy what is right into the record.
- **Generate Summary** and **Translate** open their own pages for the object.
- **Request to Publish** opens a short form (name, email, message). After sending it you get a receipt page that shows the status of the request.
- **Request to Exhibit** (landmark icon, published records only, when the site has it switched on) lets anyone ask to show the item at their own place, without an account. See the artwork requests guide.

### Per-object tools

- Condition report: `/museum/{slug}/condition-report` opens the object's condition page
- Provenance chain: `/museum/{slug}/provenance`
- Loan dashboard: `/museum/{slug}/loan-dashboard` opens the loans that include this object
- Heritage accounting: `/museum/{slug}/grap-dashboard` opens the heritage accounting dashboard, where that module is installed
- Multi-file upload: `/museum/{slug}/multi-upload`
- Object comparison: put two or more museum objects on the clipboard, open the clipboard and choose **Compare**. It shows the first four side by side. You must be signed in.

### Linking an authority record to museum objects

To record that a person, family or organisation made, owned, collected or is otherwise linked to museum objects:

1. Open the authority record and click **Link museum objects** in the button bar at the bottom.
2. Enter the objects' identifiers, separated by commas or one per line, and choose a **Role**. The roles are the event types, which an administrator edits in the taxonomies.
3. Click **Link**. Identifiers that are not museum objects, or that you may not edit, are refused and nothing is linked.

The page lists the linked objects; **Remove** takes a link away. Each linked authority record shows on the object's page under **Creator**, as **Linked authority records** with its role, and the objects show on the authority record. External identifiers such as ULAN, Wikidata and VIAF are kept on the authority record's identifiers page, linked from the same screen.

### LIDO export

Signed-in staff can download a museum object as a LIDO 1.1 record: open the object and choose **Export LIDO** under Collections Management, or go to `/museum/{slug}/lido`. The file carries the title, object type, classification, number, repository, description, measurements, the makers with the production date, place and materials, subjects, places, name access points, rights and image links. It is the same set of elements the LIDO import reads, so the record can be migrated into another system or another Heratio.

To bring objects in from Dublin Core or LIDO, see the Source Migration guide.

### CIDOC-CRM export

- Go to `/museum/cidoc-export`, choose a format (RDF/XML, Turtle, or JSON-LD), and download.
- With no specific object selected, the whole collection is merged into one graph. Supplying a `slug` or `object_id` exports a single record. The download is named `cidoc-crm-<id>.<ext>` for a single object or `cidoc-crm-museum-<timestamp>.<ext>` for the full collection, and carries an `X-CRM-Version: 7.1.3` header.

### Vocabulary autocomplete (for edit forms)

These authenticated JSON endpoints back the edit-form autocomplete widgets:

- `GET /api/museum/getty-aat?q=...` returns Getty AAT concepts (label and address), best match first. Requires at least 2 characters; results are cached for 24 hours.
- `GET /api/museum/vocabulary-search?group=...&q=...` searches one `ahg_dropdown` taxonomy group (active rows, by label or code).
- `GET /api/museum/authority-search?type=actor|term&q=...` searches internal authorities. Requires at least 2 characters.

### CSV import (museum procedures)

Import museum objects from a museum procedures CSV using the artisan command:

```
php artisan sector:museum-csv-import <filename>
```

Options:

- `--validate-only` validate without importing
- `--mapping=<id>` use a saved mapping profile
- `--repository=<slug>` target repository
- `--update=<field>` match field for updates (`identifier` or `legacyId`, default `legacyId`)
- `--update-mode=<mode>` `skip`, `update`, or `merge` (default `skip`)
- `--culture=<code>` default culture for translatable fields (default `en`)
- `--limit=<n>` maximum rows to process
- `--skip=<n>` rows to skip

The minimum required CSV columns are the object number and the object name. The command prints a summary of rows processed, created, updated, skipped, and errored.

## Importing objects from a spreadsheet

Museum objects can be loaded from an Excel (.xlsx) or CSV file with the Data Ingest wizard (**Admin -> Ingestion Manager**, URL `/ingest`): download the museum template under **Gallery / museum**, start a **New Ingest** with **Sector** Museum, upload the file, check the mapping, validate and commit. The museum template has the columns Object number, Object name, Title, Artist / creator, Creator role, Date, Earliest date, Latest date, Medium, Support, Dimensions, Work type, Credit line, Location and Description; Number of objects and the other columns listed in the Data Ingest help can be added. Every row needs a title and an object number not used elsewhere. Each row becomes a museum object as if it had been entered with **Add**, with the maker linked to (or created as) an authority record and the dates as the creation date. The column list is in the Data Ingest help under "Gallery and museum spreadsheets".

## Configuration

The module has no dedicated config file or environment variables. Behaviour is driven by data and platform settings:

- Facet dropdown values are derived from the distinct values in your own `museum_metadata` rows.
- Browse page size follows the platform "hits per page" setting.
- The work-type list on the create/edit form offers Painting, Sculpture, Drawing, Print, Photograph, Textile, Ceramic, Furniture, Metalwork, Glass, Mixed Media, Installation, and Other.
- Autocomplete dropdown taxonomies are managed in the Dropdown Manager (`ahg_dropdown`); do not hardcode values.
- Automatic identifier generation depends on a museum sector identifier mask being enabled.
- Field-level encryption of access and reproduction conditions activates only when the encryption category is enabled; it is transparent to plaintext otherwise.
- Database tables are installed by `packages/ahg-museum/database/install.sql` (`museum_metadata`, `museum_metadata_i18n`). On first boot after an upgrade, the service provider mirrors existing `museum_metadata` rows into the English translation layer once if it is empty.

## References

- Source package: `packages/ahg-museum/`
- GH Issue: https://github.com/ArchiveHeritageGroup/heratio/issues/602

## Read aloud

The loudspeaker button on an object's page reads the description aloud, using the voices on your own computer. Press it again to pause. If nothing is heard, your browser has no voice installed.

## Changing a watermark

Viewers who may not see the original get a preview with the watermark. When you change an object's watermark, tick **Regenerate derivatives with new watermark** before you save. The stored preview is then made again with the new mark the next time someone opens the object. Without the tick, the old mark stays until the image itself changes.

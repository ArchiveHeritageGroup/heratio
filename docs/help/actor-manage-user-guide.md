> Heratio Help Center article. Category: User Guide.

# ahgActorManagePlugin - Authority Records

The **ahgActorManagePlugin** is Heratio's surface for *authority records* - the people, families, and corporate bodies that created, donated, or are otherwise associated with archival material. They are described according to **ISAAR(CPF)** (International Standard Archival Authority Record - Corporate bodies, Persons, Families).

Authority records are kept separately from archival descriptions so the same person/body can be referenced by many records without duplication, and so authority data (biographies, dates, mandates) can be edited in one place.

---

## What it does

| Capability | Detail |
| --- | --- |
| Browse | `/actor/browse` - paged, faceted, filterable by entity type (person / family / corporate body) and by repository |
| Show | `/actor/<slug>` - full ISAAR(CPF) detail page with the record's history, dates, mandates, related records, and i18n variants |
| Add | `/actor/add` - create a new authority record (any logged-in editor) |
| Edit | `/actor/<slug>/edit` - update fields, including authorized form of name, parallel forms, dates, places, mandates, history |
| Merge | `/admin/actor/merge` - collapse two duplicate authority records into one, preserving every link |
| Autocomplete | `/actor/autocomplete` - JSON endpoint used by the IO edit page when adding a creator. It never returns login accounts, and returns donors and rights holders to staff only |
| RiC API | `/api/ric/v1/agents` - published people, families, organisations and repositories. Login accounts, donors, rights holders and draft authority records are left out |
| External linking | VIAF, Wikidata, GeoNames lookups via `/admin/ric/lookup-external` (requires `ahgRicExplorerPlugin`) |

---

## ISAAR(CPF) field set

The edit form mirrors ISAAR(CPF) exactly - every field maps to a column in `actor` or `actor_i18n`:

- **1.1 Identity area** - entity type, authorized form of name, parallel forms, standardised forms, other forms, identifiers
- **1.2 Description area** - dates of existence, history, places, legal status, functions/occupations/activities, mandates, internal structures, general context
- **1.3 Relationships area** - links to other actors (employer, member-of, parent-of, etc.) - uses the generic `relation` table
- **1.4 Control area** - authority-record identifier, institution responsible, rules/conventions, status (draft/published), revision history, sources

Multilingual: every i18n field has per-culture rows in `actor_i18n`. Switching the site locale switches what's displayed.

---

## Common workflows

### Adding a creator while cataloguing

The most common path: you're editing an information object and need to attribute it to a person who isn't in the system yet.

1. Open the IO edit page (`/<slug>/edit`).
2. In the **Creators** section, type the creator's name. The autocomplete polls `/actor/autocomplete`.
3. If no match, click **Create new** - a modal opens with the minimal "authorized form of name + entity type" fields.
4. Save - the actor row is created and immediately linked back to the IO via the `event` table (creator event).
5. Open `/actor/<new-slug>` later to flesh out the biography, dates, mandates, etc.

### Finding authority records

On `/actor/browse`, open **Advanced search options**:

- Type a word and choose the field to look in, or leave it at **Any field**. **Add new criteria** adds another line joined with And, Or or Not. Lines are read from top to bottom.
- **Empty field** lists records where that field is not filled in, which helps with clean-up.
- **Relationship** and **Related Authority record** find records linked to another one, for example everyone related to a family. A category such as Family includes all the types under it, and it does not matter on which of the two records the link was made.

The choices on the left (language, occupation, place, subject, media type, maintained by) narrow the list in the same way. Each active choice is shown above the list and can be removed there.

Signed-in users can open the contact details of an authority record on a page of their own with **Contact**, in the contact information area of the record.

### Linking mandates

ISAAR(CPF) 5.2.6 **Mandates/sources of authority** is a free-text field, which means the same Act gets typed differently on every authority record and cannot be followed from one record to the next. Heratio also keeps mandates as linked records. On the authority record page, under **Linked mandates**, choose **Manage mandates** (`/actor/{slug}/mandates`). From there you can:

- link an **existing mandate**, or create a **new mandate** with its title, type (law, regulation, policy, delegation and the other rule types in the Dropdown Manager), citation, jurisdiction, dates in force and a link to its text;
- give each link its own dates. One Act can authorise one body from 1997 and another from 2001 to 2010;
- remove a link. The mandate itself is kept.

The text field is never changed. It stays on the page as it is, and the mandates page shows it above the links so you can copy a mention into a new mandate. Each mandate's own page (under RiC rules) lists every authority record and function it is linked to, with dates. The RiC-O export gives the agent `rico:authorizedBy` the linked mandates, and the mandate `rico:authorizes` the agent.

### Merging duplicates

Authority data accumulates duplicates over time - typo variants, naming conventions ("Smith, J." vs "Smith, John"), or legacy import artefacts.

1. Open `/admin/actor/merge`.
2. Pick the **survivor** (the canonical record) and one or more **doomed** duplicates.
3. Review the merge preview - every information object link, every relation, every i18n string is shown.
4. Confirm. The doomed records' object_ids are repointed to the survivor's id and the doomed actor rows are deleted.

> **Audit trail**: every merge writes a row in `ahg_audit_log` with the from/to ids and the editor's user id (when `ahgAuditTrailPlugin` is enabled).

### Splitting one record into two

The opposite of a merge: use it when one authority record describes two people, families or bodies, for example a family and the company that shared its name.

1. Open the authority record and click **Split** in the button bar at the bottom (you need edit rights).
2. Enter the new record's authorized form of name and entity type, and its dates of existence if known. Add the reason if you want it kept.
3. Tick what moves to the new record: other names, relations to other authority records, and links to descriptions and objects (creator and other event links, name access points and similar links).
4. Click **Split** and confirm. The new record opens. Everything you did not tick stays on the original record.

The split is kept in the record's merge and split history and in the audit log, with what was moved.

### Bulk import from CSV

For migrations, load authority records with **Import > CSV** (`/informationobject/import/csv`), type **Authority record**, then their links with type **Authority record relationship**; or load an EAC-CPF file with **Import > XML**. The archival description guide lists what each type reads.

---

## Settings (`/admin/settings/ahg/authority`)

- **Completeness scoring** - calculates a 0-100 score from how many ISAAR(CPF) fields are filled. Drives the per-record completeness badge on browse.
- **NER pipeline** - when enabled and `ahgAIPlugin` is on, every IO save runs a name-entity recognition pass and offers to link extracted person/org names to existing authority records (or create new ones).
- **Auto-merge threshold** - string-similarity score (default 0.95) above which the merge tool auto-pre-selects "this looks like the same record".
- **External lookup default** - VIAF / Wikidata / GeoNames - primary source for the `/admin/ric/lookup-external` widget.

---

## Permissions

| Action | Required role |
| --- | --- |
| Browse, view | Anonymous (public records only) / authenticated (all) |
| Add, edit | Editor (`acl:create`, `acl:update`) |
| Merge | Administrator |
| Delete | Administrator |
| Bulk import | Administrator |

ACL groups are configured at `/aclGroup`; per-record clearance overrides are at `/admin/security-clearance`.

---

## Common gotchas

- **Source culture vs current locale** - `actor.source_culture` is the language the authority record was *originally* written in. The site shows the user's current locale, falling back to `source_culture` if no translation exists. Edits under the locale `en` create an `actor_i18n` row with `culture='en'` - they don't overwrite the source if it's a different language.
- **Class-table inheritance** - `actor` is the parent of `repository`, `donor`, `rights_holder`, and `user`. Deleting an actor row through the UI cascades to the subclass row; merging only collapses peer-class duplicates (you can't merge a person into a repository).
- **Slugs aren't auto-regenerated** - renaming the authorized form of name does **not** rename the URL. To rename the slug too, use `/actor/<slug>/rename` (admins only).

---

## Related

- **ahgActorCompletenessPlugin** - adds the per-actor completeness widget on browse and show
- **ahgAuthorityPlugin** - extends with NER linking, external authority resolution, and occupation/function browse
- **ahgRicExplorerPlugin** - RiC graph view of an actor's relationships
- **ahgAuditTrailPlugin** - change-history log
- **Help articles**: *AHG Authority Records - User Guide* (deeper dive into ISAAR(CPF) field semantics)

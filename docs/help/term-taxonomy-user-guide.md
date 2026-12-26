> Heratio Help Center article. Category: User Guide.

# ahgTermTaxonomyPlugin - Terms, Taxonomies & SKOS

The **ahgTermTaxonomyPlugin** is Heratio's controlled-vocabulary surface. Subjects, places, genres, levels of description, media types, accession statuses, condition grades - anything an archivist would otherwise type as free text - lives here as a **term** within a **taxonomy**.

Controlled vocabularies make the catalogue searchable, faceted, and machine-readable. They are exported as **SKOS** (Simple Knowledge Organization System) for cross-institutional interoperability.

---

## Concepts

| Concept | Detail |
| --- | --- |
| **Taxonomy** | A named container for a set of terms. Each taxonomy has an `id` (often referenced from code by an `ahgTaxonomy::FOO_ID` constant) and lives in the `taxonomy` table. |
| **Term** | One vocabulary entry. Every term belongs to exactly one taxonomy and may have a parent term (forming a hierarchy). Terms live in the `term` table; localised labels in `term_i18n`. |
| **Hierarchy** | Terms within a taxonomy use MPTT (`lft`/`rgt`) so a single range scan returns a parent and all its descendants. |
| **Use-for / variants** | Alternative labels (synonyms / lexical variants) live in `other_name` linked to the term. They surface in autocomplete but resolve to the canonical term. |
| **Relations** | Cross-references between terms (broader, narrower, related) live in `term_relation`. |

---

## Where it lives

| Surface | URL |
| --- | --- |
| Taxonomy index | `/taxonomy/list` |
| Browse taxonomy terms | `/taxonomy/{id}` |
| Term browse | `/term/browse?taxonomy=<id>` |
| Term show | `/term/<slug>` |
| Add term | `/term/add?taxonomy=<id>` |
| Edit term (incl. re-parent / move) | `/term/<slug>/edit` |
| Autocomplete | `/term/autocomplete?taxonomy=<id>` |
| SKOS export | `/term/export/skos/rdf-xml` (also `/turtle`, `/ntriples`, `/jsonld`) |
| SKOS import | `/term/import/skos` (admin only) |
| Dropdown manager (enumerated values) | `/admin/dropdowns` |

---

## Built-in taxonomies

These ship with Heratio and are referenced by code. **Don't delete them.**

| ID | Name | Used by |
| --- | --- | --- |
| 34 | Level of description | `information_object.level_of_description_id` |
| 35 | Subject | IO subject access points |
| 42 | Place | IO place access points |
| 78 | Genre | IO genre access points |
| 32 | Actor entity type | `actor.entity_type_id` |
| 65 | Repository type | `repository.repository_type_id` |
| 99 | Media type | `digital_object.media_type_id` |
| 158 | Publication status | publication state of every object |

The plugin's own seed file (`packages/ahg-term-taxonomy/database/install.sql`) creates these on first boot.

---

## Common workflows

### Add a new subject term

1. `/taxonomy/list` → click **Subject**.
2. Click **Add new term**.
3. Fill **Preferred label** (and any **Use-for** variants).
4. Optional: pick a parent (broader term) for hierarchy.
5. Save. The term gets a slug (`world-war-ii`) and is immediately available in IO subject autocomplete.

### Bulk import a taxonomy from SKOS

There are two ways in, and both use the same importer:

- `/term/import/skos` (admin only) loads the file straight away and opens the taxonomy when it is done.
- **Import > SKOS** (`/sfSkosPlugin/import`) takes a file or a URL and runs the load in the background; follow it under **Admin > Jobs**.

1. Choose the taxonomy and upload an RDF/XML (`.rdf` or `.xml`) file, or give its URL. Turtle is not read.
2. Each `skos:Concept` becomes a term:
   - the `skos:prefLabel` in your interface language is the preferred label (else one with no language, else the first);
   - every `skos:altLabel` becomes a use-for label;
   - `skos:notation` becomes the term's code;
   - `skos:scopeNote` becomes its scope note;
   - `skos:broader`, or `skos:narrower` on the parent, places it in the term tree, whatever order the concepts appear in the file.
3. A concept whose label already exists in the taxonomy is skipped, so importing the same file twice adds nothing.

### Bulk import terms from CSV

**Import > CSV** (`/informationobject/import/csv`), type **Terms**, loads terms from a CSV file with these columns:

| Column | Meaning |
| --- | --- |
| `taxonomy` | The taxonomy's name (for example `Subjects`) or its id. Required. |
| `name` | The term's preferred label. Required. |
| `parent` | The broader term's name: one in the same file or one already in the taxonomy. Leave blank for a top-level term. |
| `code` | Optional code. |
| `scopeNote` | Optional scope note. |

: Columns of a Terms CSV

Rows may come in any order; a child listed before its parent still lands under it. A name already in the taxonomy is skipped. A row with an unknown taxonomy is reported in the job's log and the rest still load.

### De-duplicate terms

Two terms drift in (e.g. "World War II" and "Second World War"). Term-taxonomy has no one-click merge route; reconcile manually:

1. Decide which term survives.
2. Re-tag any records still pointing at the doomed term to the survivor.
3. Delete the now-unused term (`/term/<slug>/delete`). The delete refuses while any object link or relation still references it - see *Common gotchas*.

> Authority-record (actor) de-duplication **does** have a dedicated merge tool (`/admin/dedupe/merge/<id>`); that is a separate surface from taxonomy terms.

### Move a term to a new parent

1. Open the term edit form (`/term/<slug>/edit`).
2. Change the **parent term** field.
3. Save. The MPTT range of the term and all descendants is recalculated.

---

## Dropdown Manager vs Term Taxonomy

There are two enumerated-value systems in Heratio. Use the right one:

| | **Term Taxonomy** | **Dropdown Manager** |
| --- | --- | --- |
| Where | `term`/`taxonomy` table | `ahg_dropdown` table |
| Use for | **Descriptive vocabulary** with hierarchy, multilingual, SKOS-export - places, subjects, genres, actor types | **Configuration enums** - internal codes, statuses, simple flat lists with no need for SKOS |
| UI | `/taxonomy/list`, `/term/<slug>` | `/admin/dropdowns` |
| Hierarchy? | Yes (MPTT) | Flat |
| Multilingual? | Yes (`term_i18n`) | Single-locale labels |
| SKOS export? | Yes | No |

Rule of thumb: **if a researcher might want to search/browse by it, it's a taxonomy term**. If it's an internal status or a never-translated config option, it's a dropdown.

---

## Settings

The plugin has no top-level settings page; behaviour is configured per taxonomy:

- **Taxonomy configuration** (via the Dropdown Manager at `/admin/dropdowns/{taxonomy}/edit`):
  - **Use as facet on browse** - adds the taxonomy to the GLAM browse facet sidebar.
  - **Allow multiple values per record** - single vs many on the IO edit form.
  - **Source authority** - VIAF / Getty TGN / Library of Congress - drives external lookup buttons on term add.
- **Site-wide settings:** none.

---

## Permissions

| Action | Required role |
| --- | --- |
| Browse, view | Anonymous |
| Add term | Editor (`acl:create`) |
| Edit term | Editor (`acl:update`) |
| Move term (re-parent via edit) | Editor (`acl:update`) |
| Delete term | Admin (and refused if the term is in use) |
| Import SKOS | Admin |
| Edit a built-in taxonomy's name/id | Admin (and discouraged - code references the id) |

---

## SKOS export

Each taxonomy can be retrieved as RDF/XML or Turtle:

```
GET /term/export/skos/rdf-xml
GET /term/export/skos/turtle
GET /term/export/skos/ntriples
GET /term/export/skos/jsonld
```

The export emits `skos:ConceptScheme` for the taxonomy, `skos:Concept` per term, `skos:prefLabel` per culture, `skos:broader`/`skos:narrower` per hierarchy edge.

Useful for handing the institution's controlled vocabulary to a partner or to a discovery layer that aggregates multiple archives.

---

## Community protocols (African taxonomies)

Some vocabulary terms carry an **Indigenous / community access protocol** - a Traditional Knowledge (TK) or Biocultural (BC) label plus an access condition that governs who may see the term and the records tagged with it. This lets a community assert governance over its own knowledge (the "term-plus-protocol-plus-owner" model from the African-taxonomies governance work, issue #1388), grounded in the CARE principles and Local Contexts labelling.

### Setting a protocol

On the **term add / edit form** (`/term/<slug>/edit`) a **Community protocol** fieldset carries:

| Field | Meaning |
| --- | --- |
| **Access condition** | How the term is disclosed - see the table below. |
| **Label family** | `TK` (Traditional Knowledge) or `BC` (Biocultural). Auto-derived from the label code when you pick a canonical one. |
| **Label code** | The specific label. When the **ICIP** plugin is installed, this is a dropdown of the canonical [Local Contexts](https://localcontexts.org/labels/) TK & BC labels (TK Attribution, TK Secret/Sacred, BC Provenance, …); otherwise a free-text field. |
| **Region module** | The community-governance region, e.g. `southern_africa`. |
| **Owner** | The authority record (community) that owns the protocol - shown by name on the term-page badge. |

A blank family + code with an **Open** condition clears the protocol. When a canonical label is chosen, the term-page badge shows the official label **name**, its **description** as a tooltip, a link to the **Local Contexts** definition, and the **owning community**.

### Access conditions

| Condition | Effect on the public |
| --- | --- |
| **Open** | Fully visible - no restriction. |
| **Attribution** / **Non-commercial** | Visible - these are *usage obligations*, not access restrictions. The obligation rides the export; the content stays viewable, and a provenance **badge** shows on the term page. |
| **Community voice**, **Seasonal**, **Gendered**, **Restricted**, **Sacred / secret** | **Restricted** - the term and any record tagged with it are hidden from guests and non-editors. |

Editors and administrators always bypass the gate (they see everything, restricted or not).

### Where the gate applies

A **restricted** protocol fails closed across every public surface at once:

- **Term page** (`/term/<slug>`) - 404 for guests.
- **Term browse** - the term is omitted from the list.
- **Public record display, print, and export** - records tagged with the term drop out.
- **OAI-PMH harvest** and the **RiC linked-data API** - excluded from `ListRecords` / `GetRecord` and the record list / single-record / export endpoints.
- **Portable offline export** - tagged records are withheld from the bundle (counted as `protocol` in the bundle's `disclosure-summary.json`).

A **usage-obligation** label (open / attribution / non-commercial) stays visible and simply renders a coloured badge on the term page.

> Term-level protocols here are the lightweight vocabulary-governance layer. For object-level ICIP infrastructure - communities, consent, notices, OCAP dashboards - see the **ICIP** user guide.

---

## Common gotchas

- **A restricted protocol hides the term everywhere at once.** If a term "disappears" for the public (404 on its page, gone from browse, dropped from OAI/RiC/exports) check its Community-protocol access condition - a restricted condition is doing exactly that by design. Editors still see it.
- **Don't delete a term that is in use.** The delete refuses if any object_term link or term_relation references it. Reassign first.
- **Slug stability.** Renaming a term's preferred label does *not* rename its slug. Use **Rename slug** explicitly if you need the URL to change - and remember the old URL will 404 unless an admin adds a redirect.
- **Built-in taxonomy IDs are referenced from code.** `taxonomy.id = 35` is `Subject`. Don't reassign or delete the row - code paths break.
- **Source culture.** A term's `source_culture` is the language it was originally created in. If no translation exists, the show page falls back to the source-culture label.
- **MPTT integrity.** Manual SQL `DELETE`/`UPDATE` on the `term` table will corrupt the lft/rgt range - go through the controller, or run `php artisan ahg:nested-set-rebuild --table=term` after.
- **Facet counts cache.** Adding a term or moving one in a faceted taxonomy doesn't immediately update the GLAM browse facet counts - they're cached. Run `php artisan ahg:display-reindex --facets-only` (or wait for the nightly rebuild).

---

## Related

- **`ahgInformationObjectManagePlugin`** - the records that get tagged with these terms.
- **`ahgActorManagePlugin`** - uses entity-type and occupation taxonomies.
- **`ahgRicExplorerPlugin`** - RiC graph view of concept relationships.
- **`ahgAIPlugin`** - NER pipeline that suggests new subject terms from IO content.
- **`ahgIcipPlugin`** - object-level Indigenous cultural protocols (communities, consent, notices), complementary to term-level community protocols.
- **Help articles**: *Multilingual Cataloguing*, *AHG Authority Records - User Guide*, *ICIP - User Guide*

## Places: names over time, hierarchy, coordinates and authority

A place term and its RiC place are one place. Creating, renaming or deleting the term does the same to the RiC place, so the name is only ever edited once. On a place term's page, the **Place** row opens **Place details** (`/term/{slug}/place`), where you can record:

| Section | What you record |
| --- | --- |
| Names | Every other name the place has had, with its type (official, former, local, colonial, Indigenous or variant spelling, from the Dropdown Manager's **Place Name Type** list), language and dates. The term name stays the preferred name. |
| Part of | The places it belonged to, with dates. A town can sit in one district until 1960 and another after it. |
| Location and authority | Coordinates, entered by hand or taken from an accepted match. They are optional, because some historic places no longer exist. |

**Finding a match.** Under **Find in GeoNames and Wikidata**, search for the place and press **Accept** on the right candidate. Only then are the authority link and coordinates written to the place, and Heratio records who accepted the match and when. Searching on its own changes nothing.

**Searching by any name.** The term browse and the place autocomplete find a place under any of its recorded names, so a search for a former name finds the place.

**On the record page.** Where a description has a dated event, each place access point shows its current name and, if the place was called something else at that date, the earlier name in brackets ("then: ...").

**RiC-O.** A place exports every name as a `rico:PlaceName` with its type, language and dates, its dated parents through `rico:isOrWasPartOf`, and its authority link through `owl:sameAs`.

Coordinates entered when creating a new place from the authority review screen are now saved too. They used to be dropped.

## Community vocabularies

Communities and Indigenous knowledge holders often name things in their own way. A community vocabulary keeps those names next to the standard subject headings, linked to them, and under the community's own rules. Nothing is replaced: the standard heading stays, and the community term sits beside it.

Open **Community vocabularies** at `/taxonomy/community`. Anyone may browse the list; a user allowed to create terms can add one.

### Setting up a vocabulary

Give the vocabulary a name, the community it belongs to, and (optional) the ICIP community record, a custodian (an existing user name), the languages it uses (codes such as `zu`, `nso` or `naq`, which need not be interface languages), a contact name and email, and a description of its rules of use. Behind the scenes it is an ordinary taxonomy, so its terms index records, appear in term browse and export as SKOS like any other.

On the vocabulary page a reviewer adds **members**. A member is either a *community member*, who may propose, or a *community custodian*, who may also decide.

### Terms, labels, notes and mappings

Four things can be added to a vocabulary:

| What | Detail |
| --- | --- |
| **Term** | A concept, with an optional broader term, language and scope note. |
| **Label** | Another name for a term in any language: preferred, alternative, or hidden (found by search, never shown). |
| **Note** | A scope note, definition or history note, in any language. |
| **Mapping** | A SKOS link from a community term to a standard heading or a term in another vocabulary: exact match, close match, broader match, narrower match or related match. Type a few letters to find the heading. |

### Proposals and review

A community member's addition is a **proposal**. It waits under **Waiting for review** and is not visible anywhere else - not on term pages, not in search, not in exports - until it is approved. The member sees their own pending proposals.

Administrators, editors and the vocabulary's custodians decide. Each proposal is approved (and takes effect at once) or rejected, with an optional note. The decision is kept with who made it and when, under **Decisions**, and proposals are never deleted. What a reviewer adds directly is recorded the same way, as a proposal approved by that reviewer.

### Searching with either term

A mapping makes the two terms find the same records:

- **Exact match** and **close match** work both ways: the community term's page and the GLAM browse subject filter list records indexed with either term.
- **Broader match** (community term is narrower than the heading) means a search for the heading also finds records indexed with the community term, but not the reverse. **Narrower match** is the mirror image.
- **Related match** links the terms for reference only.

The GLAM browse subject text search (`subjectSearch`) also matches community labels and mapped headings.

### Indexing descriptions

On the description edit form, the **Community and standard subject terms** box finds standard headings and community terms side by side as you type, with each community term's labels and mappings. Click a community term to add it to the description; click the x on its badge to remove it. Standard headings are added in the usual subject access points field.

### ICIP conditions

A reviewer can put an ICIP condition on a term, a label or a note: restricted to the community, sacred or secret, gendered knowledge, seasonal knowledge, or community voice only, optionally with the ICIP community and a date window (a seasonal condition lifts by itself when its window closes).

While the condition applies, the item is shown only to administrators and editors, members and custodians of the vocabulary, and stewards of the named ICIP community. Everyone else, and every visitor who is not signed in, does not see it:

- **Pages** - a restricted term's page returns "not found"; it drops out of term browse and autocomplete; a restricted label or note is left off the term page and the vocabulary page.
- **API** - the term endpoints (`/api/id/term/<slug>`, `/api/v2/taxonomies/<id>/terms`, `/api/vocabulary/...`) and the vocabulary JSON at `/api/taxonomy/community/<id>` leave it out.
- **SKOS export** - restricted concepts, labels and notes are not exported.

Unlike a community protocol on a term (above), a condition here hides only the term, label or note. Records indexed with the term stay visible.

### SKOS export

The SKOS export of a community vocabulary carries its labels (as `skos:altLabel` and `skos:hiddenLabel` with their language tags), its notes (`skos:scopeNote`, `skos:historyNote`) and its mappings (`skos:exactMatch` and the rest, pointing at the other term's URI). Exporting a standard taxonomy includes the mappings to community terms, with broader and narrower turned around. The export respects the ICIP conditions for whoever downloads it.

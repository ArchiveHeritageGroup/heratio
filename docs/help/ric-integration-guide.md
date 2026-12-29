> Heratio Help Center article. Category: Technical.

# Records in Contexts (RiC) Integration Guide

## What is RiC?

Records in Contexts (RiC) is the new international standard from the International Council on Archives (ICA) that replaces the traditional archival standards ISAD(G), ISAAR(CPF), ISDF, and ISDIAH. Unlike the hierarchical approach of ISAD(G), RiC uses a **graph-based model** that allows records to have multiple relationships and contexts.

---

## How RiC Works in Heratio AHG

### The Basic Concept

Traditional Heratio shows records in a **tree structure** (Fonds → Series → File → Item). RiC adds a **network view** that shows all the connections between records, people, organizations, places, and events.
<div style="overflow-x:auto;margin:1rem 0"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 524 164" style="max-width:100%;height:auto;font-family:ui-monospace,Menlo,Consolas,monospace"><rect x="0.5" y="0.5" width="523" height="163" rx="8" fill="#f7faf9" stroke="#d8e6e3"/><line x1="348.4" y1="50.0" x2="352.0" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="352.0" y1="50.0" x2="355.6" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="355.6" y1="50.0" x2="359.2" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="359.2" y1="50.0" x2="362.8" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="362.8" y1="50.0" x2="366.4" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="366.4" y1="50.0" x2="370.0" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="370.0" y1="50.0" x2="373.6" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="373.6" y1="50.0" x2="377.2" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="434.8" y1="50.0" x2="438.4" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="438.4" y1="50.0" x2="442.0" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="442.0" y1="50.0" x2="445.6" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="445.6" y1="50.0" x2="449.2" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="449.2" y1="50.0" x2="452.8" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="452.8" y1="50.0" x2="456.4" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="456.4" y1="50.0" x2="460.0" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="460.0" y1="50.0" x2="463.6" y2="50.0" stroke="#10373E" stroke-width="1.3"/><line x1="56.8" y1="58.0" x2="56.8" y2="66.0" stroke="#10373E" stroke-width="1.3"/><line x1="56.8" y1="66.0" x2="56.8" y2="74.0" stroke="#10373E" stroke-width="1.3"/><line x1="316.0" y1="58.0" x2="316.0" y2="66.0" stroke="#10373E" stroke-width="1.3"/><line x1="316.0" y1="66.0" x2="316.0" y2="74.0" stroke="#10373E" stroke-width="1.3"/><line x1="409.6" y1="58.0" x2="409.6" y2="66.0" stroke="#10373E" stroke-width="1.3"/><line x1="409.6" y1="66.0" x2="409.6" y2="74.0" stroke="#10373E" stroke-width="1.3"/><line x1="56.8" y1="90.0" x2="56.8" y2="98.0" stroke="#10373E" stroke-width="1.3"/><line x1="56.8" y1="98.0" x2="56.8" y2="106.0" stroke="#10373E" stroke-width="1.3"/><line x1="355.6" y1="98.0" x2="359.2" y2="98.0" stroke="#10373E" stroke-width="1.3"/><line x1="359.2" y1="98.0" x2="362.8" y2="98.0" stroke="#10373E" stroke-width="1.3"/><line x1="362.8" y1="98.0" x2="366.4" y2="98.0" stroke="#10373E" stroke-width="1.3"/><line x1="366.4" y1="98.0" x2="370.0" y2="98.0" stroke="#10373E" stroke-width="1.3"/><line x1="56.8" y1="122.0" x2="56.8" y2="130.0" stroke="#10373E" stroke-width="1.3"/><line x1="56.8" y1="130.0" x2="56.8" y2="138.0" stroke="#10373E" stroke-width="1.3"/><path d="M349.8 46.0 L342.8 50.0 L349.8 54.0 Z" fill="#10373E"/><path d="M462.2 46.0 L469.2 50.0 L462.2 54.0 Z" fill="#10373E"/><path d="M312.0 77.0 L316.0 84.0 L320.0 77.0 Z" fill="#10373E"/><path d="M405.6 77.0 L409.6 84.0 L413.6 77.0 Z" fill="#10373E"/><path d="M357.0 94.0 L350.0 98.0 L357.0 102.0 Z" fill="#10373E"/><text x="10.0" y="22.0" font-size="9.5" fill="#10373E">Traditional</text><text x="96.4" y="22.0" font-size="9.5" fill="#10373E">View</text><text x="132.4" y="22.0" font-size="9.5" fill="#10373E">(ISAD):</text><text x="254.8" y="22.0" font-size="9.5" fill="#10373E">RiC</text><text x="283.6" y="22.0" font-size="9.5" fill="#10373E">View</text><text x="319.6" y="22.0" font-size="9.5" fill="#10373E">(Graph):</text><text x="38.8" y="54.0" font-size="9.5" fill="#10373E">Fonds</text><text x="290.8" y="54.0" font-size="9.5" fill="#10373E">Person</text><text x="384.4" y="54.0" font-size="9.5" fill="#10373E">Record</text><text x="478.0" y="54.0" font-size="9.5" fill="#10373E">Place</text><text x="38.8" y="86.0" font-size="9.5" fill="#10373E">Series</text><text x="254.8" y="102.0" font-size="9.5" fill="#10373E">Organization</text><text x="377.2" y="102.0" font-size="9.5" fill="#10373E">Event</text><text x="38.8" y="118.0" font-size="9.5" fill="#10373E">File</text><text x="38.8" y="150.0" font-size="9.5" fill="#10373E">Item</text></svg></div>

### What You See

When viewing any archival description, a **RiC Explorer panel** appears in the sidebar showing:

1. **Interactive Graph** - Visual network of related entities
2. **Creators** - People and organizations who created the records
3. **Related Records** - Other descriptions connected to this one
4. **Events** - Activities like creation, accumulation, transfer

---

## User Features

### 1. RiC Panel (Sidebar)

On every record view page, the RiC panel shows:

| Feature | Description |
|---------|-------------|
| **2D Graph** | Interactive network diagram (drag, zoom, click) |
| **3D Graph** | Immersive 3D visualization (toggle button) |
| **Fullscreen** | Expand graph to full screen |
| **Accordions** | Expandable lists of Creators, Related Records, Events |

### 2. Full RiC Explorer

Access via: **Browse → RiC Explorer** or `/ric-dashboard/`

| Page | What It Does |
|------|--------------|
| **Dashboard** | Overview statistics and recent activity |
| **Graph Explorer** | Full-page interactive visualization |
| **Semantic Search** | Search by relationships, not just keywords |
| **Entity Categories** | Browse by RiC entity types |
| **Provenance Timeline** | Visual history of record custody |

### 3. Admin Dashboard

Access via: **Admin → RiC Management** or `/admin/ric`

| Section | Purpose |
|---------|---------|
| **Status** | Monitor synchronization health |
| **Orphans** | Manage disconnected data |
| **Queue** | View pending sync operations |
| **Configuration** | Adjust sync settings |

---

## How Records Map to RiC

### Heratio Records → RiC Entities

| What You Create in Heratio | Becomes in RiC |
|-------------------------|----------------|
| Archival Description (Fonds/Series/File) | **Record Set** |
| Archival Description (Item) | **Record** |
| Digital Object | **Instantiation** |
| Authority Record (Person) | **Person** |
| Authority Record (Family) | **Family** |
| Authority Record (Organization) | **Corporate Body** |
| Repository | **Agent (Holder)** |
| Function | **Activity** |
| Subject/Place Access Points | **Concepts/Places** |

### Relationships Captured

| Heratio Action | RiC Relationship Created |
|-------------|--------------------------|
| Add Creator to record | `hasCreator` / `wasCreatedBy` |
| Add record to Repository | `hasOrHadHolder` |
| Link digital object | `hasInstantiation` |
| Parent/child hierarchy | `isOrWasIncludedIn` |
| Add subject access point | `hasOrHadSubject` |
| Add place access point | `hasOrHadPlaceRelation` |

---

## Automatic Synchronization

### What Happens Automatically

| When You... | RiC System... |
|-------------|---------------|
| **Create** a record | Adds it to the graph with all relationships |
| **Edit** a record | Updates the graph connections |
| **Delete** a record | Removes it and cleans up orphaned links |
| **Move** a record | Updates parent/child relationships |
| **Add** a creator/subject | Creates new relationship links |

### Background Processing

- Sync runs automatically when you save
- Large operations queue for background processing
- Weekly integrity checks ensure data consistency
- Monthly cleanup removes orphaned data

---

## Benefits of RiC Integration

### For Researchers

- **Discover connections** between records that hierarchy doesn't show
- **Visual exploration** of archival collections
- **Multiple entry points** - find records via people, places, or events
- **Understand provenance** through relationship chains

### For Archivists

- **Richer description** with multi-dimensional relationships
- **Flexible arrangement** without breaking hierarchies
- **Standards compliance** with ICA's latest model
- **Future-proof** metadata that exports to linked data formats

### For Institutions

- **Linked data ready** - connects to Wikidata, VIAF, etc.
- **Semantic search** capabilities
- **Interoperability** with other RiC-compliant systems
- **Modern standards** alignment

---

## The RiC linked-data API: what each caller receives

The read endpoints under `/api/ric/v1` are public, so they follow the same disclosure rule as the public record pages and the RiC explorer. That covers `records`, `records/{slug}` and `records/{slug}/export`, and also `graph`, `relations`, `relations-for/{id}`, `hierarchy/{id}`, `records/{id}/entities`, `entities/{id}/info`, `{type}/{id}/revisions`, `thumbnail/{id}`, `autocomplete` (record titles and file names) and the OAI-PMH sets list.

| Caller | What they receive |
|---|---|
| Visitor (not signed in) | Published records only. A record that is a draft, under an active embargo, security-classified above public, ICIP-restricted, ODRL-prohibited for use, tagged with a restricted community-protocol term or in another tenant's scope answers 404, is left out of the list and its total, and is left out of a record-set export together with its own descendants. |
| Signed-in user without staff rights (researcher, plain account) | The same as a visitor. |
| API key without a signed-in session | The same as a visitor. |
| Contributor, editor, administrator | Everything, including restricted records; a restricted record's community-protocol labels are included in its JSON-LD. |

Integrations that harvested this API before v1.167.38 (records, list, export) or v1.167.44 (the other endpoints) may hold records that are now refused; they receive 404 for those records, and the records drop out of graphs, relations and search, from those versions on.

**SPARQL.** Use Heratio's own endpoint, `/api/sparql`, which applies the same access rules. Since 29 November 2026 the older `/sparql` address on heratio.org and atom.theahg.co.za answers 403: it passed queries unfiltered to a separate triple store.

### Entity addresses

Every RiC entity gets a permanent web address (its `@id`), built as `<base>/<type>/<id>`, for example `https://archive.example.org/ric/informationobject/minutes-1923`. The base comes from one setting, `RIC_BASE_URI`. When it is not set, the base is the installation's own address plus `/ric` (from `APP_URL`), and the installation answers those addresses itself: a browser is redirected to the public page, a Linked Data client (asking for JSON-LD, Turtle or RDF/XML) to the API.

The record graph and the RiC explorer use the same addresses as the API, so every node in a graph opens through the same redirects. Terms (subjects, places and other access points) open their term page in a browser and their graph for a Linked Data client. Dates open the record they belong to in a browser and their graph for a Linked Data client; finding aids open the record they describe. The command-line sync to the triple store (`ric_sync.sh`) mints the same addresses from v1.172.60; triples it loaded earlier carry an extra instance segment until the next full sync with `--clear`. Before v1.172.59 the record graph built its addresses from two older settings (`ric_base_uri` and `ric_instance_id`), which on some sites pointed at another system's host and did not open; those settings are no longer read.

The API's list pages (`/api/ric/v1/records`, `/agents`, `/functions`, `/repositories`, `/places`, `/rules`, `/activities`, `/instantiations`) give each item that same address. Up to v1.182.40 they gave addresses such as `https://heratio.org/informationobject/<slug>`, which do not exist (404); a harvester that stored those should store the item's new `@id` instead. A record's graph shows only RiC entities: feedback, publication requests and rights records linked to a record no longer appear as nodes.

Set `RIC_BASE_URI` only to publish under a different host, and set it before you publish: changing it later changes every address that others may already have stored. Installations on v1.172.7 or earlier used `https://ric.theahg.co.za/ric` as the default; to keep those addresses, set `RIC_BASE_URI=https://ric.theahg.co.za/ric` in `.env`. heratio.org itself used that pin until 29 December 2026 and now publishes its own `https://heratio.org/ric/...` addresses; the old `ric.theahg.co.za/ric/...` addresses still open, because that host redirects to heratio.org/ric.

### Checking an export against the shapes

A record export holds the same statements in each of its formats (JSON-LD, Turtle and RDF/XML), including the extent and instantiation nodes and the number and true/false datatypes. Up to v1.182.40 the RDF/XML left out every nested node, so it carried only the record's own titles and identifiers.


Add `validate=1` to a record export (`/api/ric/v1/records/{slug}/export?validate=1`) to have the exact output checked against Heratio's strict SHACL shapes. The answer comes back in the `X-SHACL-Validated` and `X-SHACL-Conformant` response headers (`unknown` when the server has no SHACL validator). The check needs Python with `pyshacl` and `rdflib`; set `RIC_SHACL_PYTHON` to that Python if it is not the system `python3`. `php artisan ahg:ric-conformance` runs the same check over a sample of your own records.

Extents are published as `rico:Extent` nodes carrying the text (`rico:textualValue`) and, where known, the number and unit (`rico:quantity`, `rico:unitOfMeasurement`), as RiC-O 1.0.2 requires. Up to v1.172.7 a record's extent text was published under `rico:extentType` and a manual instantiation's extent as plain text; a harvester that read those should read `rico:textualValue` instead.

## Quick Reference

### Access Points

| Feature | URL |
|---------|-----|
| RiC Panel | Sidebar on any record view |
| Full Explorer | `/admin/ric/explorer` |
| Admin Dashboard | `/admin/ric` |

### Graph Colors

The explorer search finds records, people, organisations, repositories, subjects and places, and can add each one to the graph on screen (the **Add to the graph** switch), so several starting points share one canvas; **Clear graph** starts again. Visitors are offered only what they may see, the same rule as the graph data. In 3D each link carries its relation name, as in 2D.

Each entity type is drawn in its own shape and colour (see the RiC user guide for the table). The legend on the graph lists the types in the graph being shown, in the shapes and colours used, so every node has a key. Dashed grey lines join records that share the record's creator, place, holder or year; they appear only in the explorer, not in the RiC export.

### Keyboard Shortcuts (Graph)

| Key | Action |
|-----|--------|
| Scroll | Zoom in/out |
| Drag | Pan view |
| Click node | Open the node menu: Details, Open page, Expand (add the node's own links to the graph) |
| Escape | Exit fullscreen |

---

## Summary

RiC integration transforms Heratio from a hierarchical catalog into a **connected knowledge graph**. Records, people, organizations, places, and events are all linked together, enabling new ways to discover and understand archival materials.

| Component | Status |
|-----------|--------|
| RiC Panel (sidebar) | ✅ Complete |
| Full Explorer | ✅ Complete |
| Admin Dashboard | ✅ Complete |
| Auto-sync | ✅ Complete |
| 2D/3D Visualization | ✅ Complete |

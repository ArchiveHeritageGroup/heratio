> Heratio Help Center article. Category: Reference.

# Standards Conformance Matrix

## How to read this matrix

This page lists the archival, library, museum, preservation and web standards Heratio works with, and says plainly how far each one goes. It is written for someone at an archive or museum who wants to know what will actually happen when they export a finding aid, harvest records or hand a file to a preservation system.

Every row ends in one of four statuses, and they mean exactly this:

| Status | Meaning |
| --- | --- |
| Tested | A test in the Heratio repository exercises this behaviour. The test file is named in the Evidence column. |
| Implemented, not independently tested | The code exists and is reachable, but no test in the repository checks it. |
| Partial | Only part of the standard is implemented, or the implementation follows the standard's ideas without producing its official format. |
| Not supported | Heratio does not do this. |

"Tested" means tested by Heratio's own suite. It does not mean certified. Unless a row says otherwise, no output is checked by the standard owner's validator, and no row has been through an external certification. Where a test does validate against a published schema, the row says so. Many export tests also skip themselves when the test database holds no suitable records; those are marked "skips without records", because on an empty test database they prove less than their names suggest.

Country-specific regimes (heritage asset accounting, privacy law, national archives rules) are separate modules that an installation switches on for its own jurisdiction. They are listed near the end, not mixed into the core.

## Archival description

| Standard and version | What Heratio does | Supported subset and known gaps | Evidence | Status |
| --- | --- | --- | --- | --- |
| ISAD(G), 2nd edition | Data entry, display, CSV import and export. ISAD(G) is the default template for archival descriptions. | The edit form is laid out in the seven ISAD(G) areas (identity, context, content and structure, conditions of access and use, allied materials, notes, description control). Multilevel description uses a nested hierarchy. | tests/Feature/InformationObjectCrudTest.php, tests/Feature/IsadCsvExportTest.php (full column round trip through the importer) | Tested |
| ISAAR(CPF), 2nd edition | Authority records for persons, families and corporate bodies: entry, display, export. | Edit form follows the ISAAR identity, description, relationships and control areas. Export is EAC-CPF (see below). | tests/Feature/ActorCrudTest.php | Tested |
| ISDIAH, 1st edition | Repository records: entry and display; EAG 3.0 export from the admin export page. | Edit form follows the ISDIAH identity, contact, description, access, services and control areas. No test checks the repository form or the EAG output, and EAG is not validated against its schema. | none | Implemented, not independently tested |
| ISDF, 1st edition | Function records: entry and display; EAC-F export from the admin export page. | Edit form follows the ISDF identity, context, relationships and control areas. EAC-F output is not tested or schema-checked. | none | Implemented, not independently tested |
| DACS (version not declared in code) | Optional DACS view of a description, stored in a separate table, with XML export and import. | DACS has no official XML schema. The XML is Heratio's own sidecar format, so it round-trips inside Heratio but is not an exchange format another system will recognise. | packages/ahg-metadata-export/tests/DacsRoundTripTest.php (database round trip skips without the sidecar table) | Tested |
| RAD (version not declared in code) | Optional RAD view of a description, with XML export and import. | Same arrangement as DACS: Heratio's own XML, no official schema behind it. | packages/ahg-metadata-export/tests/RadRoundTripTest.php (database round trip skips without the sidecar table) | Tested |
| CAAIS (accession standard) | Optional structured accession profile with controlled vocabularies, mandatory-field check and export. | Vocabularies come from the Dropdown Manager. | packages/ahg-accession-manage/tests/Feature/CaaisProfileTest.php | Tested |

## Exchange formats

| Standard and version | What Heratio does | Supported subset and known gaps | Evidence | Status |
| --- | --- | --- | --- | --- |
| EAD 2002 | Export per record (`/informationobject/{slug}/export/ead`) and through OAI-PMH (`oai_ead`); import via `/admin/ead/import` with preview and commit. | Export nests descendants and leaves out restricted branches and drafts. Two separate code paths produce EAD 2002: the record page builds its own XML, while OAI-PMH uses a different serializer, so the two can drift. A copy of the EAD 2002 schema ships in the package, but no test validates exported EAD against it. | tests/Feature/RecordExportDisclosureTest.php, packages/ahg-metadata-export/tests/EadXmlImporterTest.php (import parsing and variant detection) | Tested |
| EAD3 (1.1) | Export per record and through OAI-PMH (`oai_ead3`); import through the same EAD importer. | Round trip recovers core fields; `legalstatus` is emitted from publication status. No test validates EAD3 output against the shipped EAD3 schema. An earlier "EAD 4" export was withdrawn because no EAD 4 standard exists. | packages/ahg-metadata-export/tests/EadXmlImporterTest.php (round trip skips without records) | Tested |
| EAC-CPF 2.0 (and EAC-CPF 2010) | Authority record export from the serializer, the authority export page and the API. | The 2.0 output is validated against the published EAC-CPF 2.0 schema inside the test. No EAC-CPF importer was found; authority records come in through CSV. | packages/ahg-metadata-export/tests/EacCpf2SerializerTest.php (XSD validation) | Tested |
| Dublin Core (DCMES 1.1, simple) | Export per record, OAI-PMH `oai_dc`, Dublin Core display template. | Simple DC is the baseline harvesting format. | packages/ahg-api/tests/Feature/WorkedExamplesTest.php, tests/Feature/RecordExportDisclosureTest.php | Tested |
| Dublin Core qualified (DCMI Terms) | `dcterms` XML download from the admin export page. | Emits both plain and qualified predicates. | packages/ahg-metadata-export/tests/DublinCoreQualifiedSerializerTest.php (skips without records) | Tested |
| MODS (declares 3.5) | Export per record and through OAI-PMH; MODS edit and display view. | Output declares the MODS 3.5 schema while adding some later-version elements; not validated against a MODS schema in tests. | tests/Feature/ModsEditTest.php, packages/ahg-metadata-export/tests/ModsExtensionTest.php (skips without records) | Tested |
| MARC 21 / MARCXML | MARCXML and ISO 2709 export per record and via OAI-PMH; MARCXML import at `/admin/marc/import`; library cataloguing with MARC source records, validation and merge. | Import fixtures are validated against the shipped MARC21slim schema; exported MARCXML is not. Subject authority links (`$0`) round-trip. RDA content, media and carrier codes (336/337/338) are mapped from file type. | packages/ahg-metadata-export/tests/MarcXmlImporterTest.php (XSD validation of the fixture), packages/ahg-metadata-export/tests/MarcRoundTripAuthorityTest.php, packages/ahg-metadata-export/tests/RdaMappingTest.php, packages/ahg-library/tests/Unit/Marc21DecoderServiceTest.php, packages/ahg-library/tests/Feature/MarcValidationApiTest.php, packages/ahg-library/tests/Feature/MarcMergeApiTest.php | Tested |
| BIBFRAME 2.0 | Export, import and validate pages at `/bibframe` for library works, instances and items, as RDF/XML. | Entities get `urn:uuid` identifiers rather than resolvable web addresses. Some actions are passed to an external RiC service when one is configured. No tests. | none | Implemented, not independently tested |
| LIDO | A `lido` option in the `ahg:metadata-export` command. | Writes only a record id and title. It is a placeholder, not a usable LIDO export. Museum exchange in practice goes through CIDOC-CRM or EDM. | none | Partial |
| Europeana Data Model (EDM) | Bulk export of published records as EDM RDF/XML in a zip with a sitemap, for upload to the Europeana harvester. | No direct push to Europeana, and the output is not checked against Europeana's own validation. | packages/ahg-federation/tests/EdmSerializerTest.php (skips without records) | Tested |

## Linked data

| Standard and version | What Heratio does | Supported subset and known gaps | Evidence | Status |
| --- | --- | --- | --- | --- |
| RiC-CM 1.0 / RiC-O 1.0.2 | RiC-O output as JSON-LD (default), Turtle and RDF/XML through `/api/ric/v1/...` (records, agents, functions, repositories, places, instantiations, activities, rules, relations), with content negotiation; RiC-O import; a RiC view of records; RiC-O over OAI-PMH (`rico`) when the RiC engine is installed; a triple store sync. | Ontology namespace is `https://www.ica.org/standards/RiC/ontology#`. Entity web addresses are minted from the `RIC_BASE_URI` setting, which defaults to `https://ric.theahg.co.za/ric`. An installation that does not set its own value publishes addresses under that default host, so set it before publishing. JSON-LD and Turtle round-trip through export and import. The export can be run through SHACL validation, but the test only checks that the validation header is present, not that the output conforms. A separate CI job checks three static sample files against Heratio's own SHACL shapes (not an ICA-published shape set); those samples are not regenerated from live output. | packages/ahg-ric/tests/Feature/RicRoundTripTest.php, packages/ahg-ric/tests/Feature/RicDatasetTest.php, packages/ahg-ric/tests/Unit/RicSerializationServiceTest.php, tests/Feature/RicRecordSetExportTest.php, tests/Feature/RicLinkedDataDisclosureTest.php, packages/ahg-api/tests/Feature/DescriptionRicReadTest.php | Tested |
| CIDOC-CRM 7.1.3 | Turtle or RDF/XML export of records, actors and terms; whole-graph download at `/data/cidoc-crm.ttl`; a RiC to CIDOC-CRM crosswalk. | Every crosswalk line has a named test. Output is not checked by an external CRM validator. | packages/ahg-ric/tests/Unit/RicToCrmMapperTest.php, packages/ahg-ric/tests/Unit/CrmSerializerTest.php (skips without records) | Tested |
| SKOS (with optional SKOS-XL) | Taxonomy export as RDF/XML, Turtle, N-Triples and JSON-LD; SKOS import at `/term/import/skos`; integrity checks (missing or duplicate preferred labels, cycles in broader terms). | Export and the checks are tested. Import has no test. | tests/Feature/SkosCrossMatchExportTest.php, tests/Unit/SkosShaclValidatorTest.php | Tested |
| DCAT / VoID dataset description | A dataset descriptor and change log for the RiC linked data at `/api/ric/v1/dataset` and `/changelog`, with pinned standard versions; withdrawn entities flagged `owl:deprecated`. | - | packages/ahg-ric/tests/Feature/RicDatasetTest.php | Tested |
| PROV-O | Per-record PROV-O export; PROV-O provenance on inferred RiC entities; a SPARQL endpoint over the PROV-O graph. | The per-record PROV-O export itself has no test; the inferred-entity case does. | packages/ahg-ric/tests/Feature/RicDatasetTest.php | Tested |
| Schema.org JSON-LD | Embedded markup on public record pages. | Tested only for presence on published records and absence on draft 404 pages. | packages/ahg-information-object-manage/tests/Feature/SchemaJsonLdDisclosureTest.php | Tested |
| SPARQL 1.1 (query) | `/api/ric/v1/sparql` over the triple store and `/admin/sparql` over PROV-O. | Staff only. Read queries only on the RiC endpoint; a guard rejects updates. | packages/ahg-api/tests/Feature/SparqlStaffOnlyTest.php, packages/ahg-ric/tests/Unit/SparqlQueryServiceTest.php, packages/ahg-ric/tests/Unit/SparqlGuardTest.php | Tested |

## Harvesting, search and APIs

| Standard and version | What Heratio does | Supported subset and known gaps | Evidence | Status |
| --- | --- | --- | --- | --- |
| OAI-PMH 2.0 | Data provider at `/oai` (also `/api/oai` for Dublin Core only). All six verbs, resumption tokens, `from`/`until` at seconds granularity, sets (top-level collections), transient deleted-record support. Formats: `oai_dc`, `oai_ead`, `oai_ead3`, `mods`, `marcxml`, and `rico` when the RiC engine is present. | Tests cover Identify, ListMetadataFormats, ListRecords in `oai_dc`, and that ListSets on the RiC endpoint hides restricted titles. Resumption tokens, GetRecord, date filtering and the non-DC formats are not tested. No run against an OAI-PMH validator. | packages/ahg-api/tests/Feature/WorkedExamplesTest.php, tests/Feature/RicApiRoutesDisclosureTest.php | Tested |
| ResourceSync 1.1 (ANSI/NISO Z39.99-2017) | Source description, capability list, resource list and change list (with deletions). | Source role only. | packages/ahg-resourcesync/tests/Feature/ResourceSyncTest.php | Tested |
| SRU 2.0 | `/sru` with `explain` and `searchRetrieve` over the library catalogue. | Simple CQL with a small index set. Searches library items, not archival descriptions. No tests. | none | Implemented, not independently tested |
| Z39.50 | Client (search remote targets and import records) and a server over the library catalogue. | The server is known to be incomplete: its tests are excluded from the test suites in `phpunit.xml` until the protocol header handling is redesigned. The client needs the `yaz` PHP extension. | packages/ahg-z3950/tests/Unit/BerEncoderTest.php and packages/ahg-z3950/tests/Unit/Z3950ServerServiceTest.php exist but are excluded from the test run | Partial |
| REST API v1 and v2, OpenAPI 3.1 | Read and write API with API keys and scopes, rate limits, ETags, idempotency keys; a generated OpenAPI 3.1 description. | v2 is the recommended surface. | tests/Feature/Api/InformationObjectApiTest.php, tests/Feature/Api/ActorApiTest.php, tests/Feature/Api/TermApiTest.php, tests/Feature/Api/ETagMiddlewareTest.php, tests/Feature/Api/IdempotencyKeyMiddlewareTest.php, tests/Feature/Api/OpenApiGeneratorTest.php, tests/Feature/ApiScopeGatesTest.php, packages/ahg-api/tests/Feature/WorkedExamplesTest.php | Tested |
| GraphQL | A query box at `/admin/graphql` that accepts GraphQL-style text. | Not full GraphQL: a fixed list of query names, fixed fields, no selection sets, no mutations, no standard introspection, staff session only. See [GraphQL Query Interface User Guide](/help/article/graphql-user-guide). No tests. | none | Partial |
| DataCite Metadata Schema 4.5 | DOI minting metadata, including ORCID name identifiers, related identifiers and geolocations; DataCite event payloads. | - | packages/ahg-doi-manage/tests/Unit/DoiServicePhase2Test.php, packages/ahg-doi-manage/tests/Unit/DataciteEventsServiceTest.php | Tested |
| SIP2 (library self-service) | Self-service circulation protocol for library terminals. | Checksums, login lockout, status messages and PIN protection are tested. | tests/Feature/LibrarySip2Test.php | Tested |

## IIIF and annotation

| Standard and version | What Heratio does | Supported subset and known gaps | Evidence | Status |
| --- | --- | --- | --- | --- |
| IIIF Image API 3.0 | Served by a Cantaloupe image server that Heratio runs alongside itself (not Heratio code). Heratio routes TIFF and JPEG 2000 files to it for deep zoom. | Conformance is Cantaloupe's. The only Heratio check is a browser test that fetches `info.json` and tiles from a running site; it is run by hand, not in CI. | tests/e2e/07-iiif-demo.spec.js (manual, against a live site) | Tested |
| IIIF Presentation API 3.0 (2.1 fallback) | Manifests at `/iiif-manifest/{slug}`, collections, audio and video canvases, rights and attribution from the record, Mirador viewer. | Restricted and embargoed records are refused. No run against the IIIF Presentation validator; the 2.1 fallback is not tested. | packages/ahg-iiif-collection/tests/Feature/IiifRestrictedRecordTest.php, packages/ahg-iiif-collection/tests/Unit/IiifAvCanvasEmissionTest.php, packages/ahg-iiif-collection/tests/Unit/IiifMetadataEnricherTest.php | Tested |
| IIIF Authorization Flow 2.0 | Probe and access services (active, external and kiosk profiles) for restricted images. | Tested at service level, not end to end in a viewer. | packages/ahg-iiif-collection/tests/Unit/IiifAuthFlow2ServiceTest.php | Tested |
| IIIF Change Discovery 1.0 and Content State 1.0 | Activity stream of changes; shareable content-state links. | - | packages/ahg-iiif-collection/tests/Feature/IiifChangeDiscoveryTest.php, packages/ahg-iiif-collection/tests/Unit/IiifContentStateServiceTest.php | Tested |
| IIIF Content Search 2.0 | Search inside a manifest's text. | Only the refusal on restricted records is tested. | none for search results | Implemented, not independently tested |
| W3C Web Annotation Data Model and Protocol | Annotation store and search with W3C selectors. | Specific resources and text-quote, time, geo and media-fragment selectors round-trip. | tests/Feature/Annotations/AnnotationsW3cTest.php | Tested |

## Preservation and authenticity

| Standard and version | What Heratio does | Supported subset and known gaps | Evidence | Status |
| --- | --- | --- | --- | --- |
| PREMIS 3.0 | PREMIS XML export per record and from the preservation module; PREMIS inside METS. | The only test reads PREMIS out of an Archivematica METS file (import). Heratio's own PREMIS output has no test and is not schema-checked. | packages/ahg-archivematica/tests/DipIngestTest.php (import parsing only) | Implemented, not independently tested |
| METS | Per-record METS with descriptive, administrative, file and structure sections, in selectable profiles. | Structure is tested; no METS schema validation. | packages/ahg-metadata-export/tests/MetsSerializerTest.php (skips without records) | Tested |
| BagIt 1.0 (RFC 8493) | Builds and validates bags for preservation packages; ingests bags dropped into watched folders. | No tests. | none | Implemented, not independently tested |
| OCFL 1.1 | Optional storage layer: storage root, deterministic `inventory.json`, SHA-512 addressing, versions. | Unit tested; not run against the OCFL validator. | packages/ahg-ocfl/tests/Unit/InventoryTest.php, packages/ahg-ocfl/tests/Unit/StorageRootTest.php, packages/ahg-ocfl/tests/Unit/InventoryEmbeddedMetadataTest.php | Tested |
| C2PA (content credentials) | Signs a provenance claim for files and AI outputs. By default the claim is a JSON file next to the original (`.c2pa.json`), signed with Ed25519 under Heratio's own key. When the `c2patool` program is installed, the claim is also embedded in JPEG, PNG, TIFF, MP4 or PDF files. Public verify pages. | The JSON file is Heratio's own format modelled on C2PA, not a standard C2PA manifest, and only Heratio's verify pages read it. Third-party Content Credentials tools read only the embedded copy, and will not treat Heratio's key as trusted unless it is on their trust list. Tests cover signing and hashing; no test runs `c2patool` or a C2PA validator. | packages/ahg-c2pa/tests/Unit/ManifestBuilderTest.php, packages/ahg-c2pa/tests/Unit/StandardMetadataLoaderTest.php | Partial |
| Archivematica integration | Sends transfers, polls their progress and ingests the returned access copies with their METS and fixity. | - | packages/ahg-archivematica/tests/TransferServiceTest.php, packages/ahg-archivematica/tests/DipIngestTest.php | Tested |

## Rights, ethics and governance

| Standard and version | What Heratio does | Supported subset and known gaps | Evidence | Status |
| --- | --- | --- | --- | --- |
| ODRL 2.2 | Rights policies (permissions, prohibitions, obligations; actions such as use and reproduce) enforced on viewing and printing. | Uses the ODRL model internally but does not import or export ODRL policies as JSON-LD, so policies cannot be exchanged with other ODRL systems. Enforcement is tested through a stubbed service and the release rules. | tests/Feature/Api/EmbeddedMetadataApiTest.php, tests/Feature/PortableReleaseVersionRulesTest.php, packages/ahg-research/tests/Feature/ResearchOdrlPoliciesSmokeTest.php | Partial |
| Local Contexts (TK and BC Labels and Notices), ICIP protocols | Syncs labels and notices from the Local Contexts Hub (API v2 with a key, v1 for public projects), falls back to a local catalogue when the Hub is unreachable, and blocks records under a cultural protocol. | - | packages/ahg-icip/tests/Feature/LocalContextsHubServiceTest.php, tests/Feature/IcipRecordGateTest.php, tests/Feature/IcipSettingsTest.php, packages/ahg-extended-rights/tests/Feature/TkLabelsAdminPageTest.php | Tested |
| Records management (ISO 15489 and MoReq-style functions) | Record declaration (read-only once declared, undeclare by an administrator with a reason and a signed audit entry), retention schedules and disposal classes, file plan import and export, legal holds that cascade through a series, disposal lists with approval stages, audited and certified destruction, trash with retention. | These are the functions as implemented, not a claim of ISO 15489 or MoReq certification. | tests/Feature/RecordsLifecycleTest.php, tests/Feature/RecordsDisposalComplianceTest.php, tests/Feature/RecordsHoldFollowUpTest.php, tests/Feature/DisposalManifestTest.php, tests/Feature/UndeclareRecordTest.php, tests/Feature/RetentionScheduleTypeTest.php, tests/Feature/RetentionMergeTest.php | Tested |
| EU AI Act Article 12 (record keeping) | Each AI inference call is meant to write a receipt to a hash-chained log, signed with Ed25519 over RFC 8785 canonical JSON. Inputs and outputs are stored as hashes, not text. The chain can be verified on demand. | The chain, signing and canonicalisation are unit tested. No test checks that every AI service actually writes a receipt. The conformance test against external test vectors skips, because the vectors are not in the repository and CI does not fetch them. | packages/ahg-inference-receipts/tests/Unit/ReceiptChainTest.php, packages/ahg-inference-receipts/tests/Unit/SignerTest.php, packages/ahg-inference-receipts/tests/Unit/JcsEncoderTest.php, packages/ahg-inference-receipts/tests/Unit/KeyPairTest.php, packages/ahg-provenance-ai/tests/Unit/InferenceSignerTest.php | Tested |
| WCAG 2.2 Level AA | Theme-wide landmarks, skip link, focus outlines, accessible names, automatic contrast shading of theme colours, `lang` attributes. | Self-assessment only. A nightly browser job (not on every change) runs axe-core with the WCAG 2.0, 2.1 and 2.2 A and AA rules on 19 public and staff pages and fails only on new critical or serious problems; the recorded baseline currently lists none. Automated tools find only part of WCAG failures, and there has been no manual or external accessibility evaluation. See [Accessibility and WCAG 2.2](/help/article/accessibility-wcag). | tests/e2e/05-ui-components/accessibility.spec.ts, tests/Feature/AccessibleNamesTest.php, packages/ahg-core/tests/Unit/ColourContrastTest.php, tests/Feature/HtmlLangTagTest.php | Tested |

## Pluggable jurisdiction and sector modules

| Standard and version | What Heratio does | Supported subset and known gaps | Evidence | Status |
| --- | --- | --- | --- | --- |
| Privacy law modules (GDPR, POPIA and others) | Selects the active privacy regime from seeded jurisdictions; personal-data scanning, redaction suggestions, DPIA risk scoring. | Which regimes apply is the installation's choice. | packages/ahg-privacy/tests/Feature/ActiveJurisdictionTest.php, packages/ahg-privacy/tests/Unit/JurisdictionSeedTest.php, packages/ahg-privacy/tests/Unit/PiiScanServiceTest.php, packages/ahg-privacy/tests/Unit/DpiaRiskServiceTest.php | Tested |
| Heritage asset accounting (GRAP 103 module, IPSAS module) | Carrying amounts, impairment, revaluation and roll-forward for heritage assets. | The roll-forward arithmetic is tested; the jurisdiction packages themselves have no tests of their own. | tests/Feature/HeritageRollForwardTest.php | Tested |
| Collections procedures (UK museum collections management standard) | The 21 procedures with task workflow and per-procedure compliance status. | - | packages/ahg-workflow/tests/Feature/SpectrumProcedureTest.php, packages/ahg-workflow/tests/Feature/SpectrumComplianceTest.php | Tested |

## How to check it yourself

Each test named above runs on its own. From the Heratio folder, as the web server user so that cache files keep the right owner:

```bash
sudo -u www-data php artisan test packages/ahg-metadata-export/tests/EacCpf2SerializerTest.php
sudo -u www-data php artisan test tests/Feature/RecordsDisposalComplianceTest.php
```

Add `--testdox` to see each check by name, and watch for "skipped": a skipped export test has not proved anything on your data. The browser tests need a running site and Playwright:

```bash
npx playwright test tests/e2e/05-ui-components/accessibility.spec.ts --project=chromium
```

The RiC-O shape check that CI runs can be repeated by hand with `python3 packages/ahg-ric/tools/ric_shacl_validator.py --validate --file <file.ttl> --shapes packages/ahg-ric/tools/ric_conformance_shapes.ttl` (it needs `pyshacl` and `rdflib`). For anything you intend to rely on, also run the standard owner's validator on your own exports. The suite does not do that for you.

This matrix describes Heratio version 1.172.6 as of 7 December 2026.

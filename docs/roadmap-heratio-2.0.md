# Heratio stable line and the road to 2.0.0 (major branch heratio-2.0)

Proposal written 23 December 2026 by the heratio-dev session. **Status: approved by Dr Johan Pieterse on 23 December 2026, with the stable line at v1.182.7.** The `heratio-2.0` branch was created the same day from `main` at d2f87ca0e (v1.182.8). Features listed under "In scope" below may be built on `heratio-2.0` without a separate yes for each; anything not listed still needs his yes.

His decisions of 23 December 2026, relayed by the production Heratio session, are the basis: the stable line stays on `main`; all new work goes on `heratio-2.0` and ships at the end of March 2027 as Heratio 2.0.0; shipped features are hidden, never removed, from the stable line; every fix on `main` is merged forward into `heratio-2.0`.

## Progress - updated 29 December 2026

Heratio 2.0.0 is due on 31 March 2027. Feature cut-off is 15 March 2027. Latest pre-release: v2.0.0-beta.11 (28 December 2026).

### Done (57 issues, plus one roadmap item)

| Area | Issue | What it gives | Released |
| --- | --- | --- | --- |
| Collections procedures | [#1822](https://github.com/ArchiveHeritageGroup/heratio/issues/1822) | Insurance and indemnity form | alpha.1 |
| Collections procedures | [#1823](https://github.com/ArchiveHeritageGroup/heratio/issues/1823) | Conservation treatment form, proposed from a condition check | alpha.2 |
| Collections procedures | [#1824](https://github.com/ArchiveHeritageGroup/heratio/issues/1824) | Emergency plan, salvage priorities and printable salvage list | alpha.3 |
| Collections procedures | [#1825](https://github.com/ArchiveHeritageGroup/heratio/issues/1825) | Loss and damage reports | alpha.3 |
| Collections procedures | [#1826](https://github.com/ArchiveHeritageGroup/heratio/issues/1826) | Documentation planning backlog with progress per collection | alpha.3 |
| Collections procedures | [#1827](https://github.com/ArchiveHeritageGroup/heratio/issues/1827) | Collections review, with a start on deaccession | alpha.3 |
| Administration | [#1818](https://github.com/ArchiveHeritageGroup/heratio/issues/1818) | Workflow steps can be edited | alpha.4 and alpha.5 |
| Storage | [#1819](https://github.com/ArchiveHeritageGroup/heratio/issues/1819) | Storage location CSV import and export (shipped in 1.178.0, confirmed) | alpha.4 |
| Clean-up | roadmap | 13 old switch rows removed from the plugins page | alpha.4 |
| Administration | [#1810](https://github.com/ArchiveHeritageGroup/heratio/issues/1810) | IIIF validation dashboard and `ahg:iiif-validate` | alpha.6 |
| Administration | [#1811](https://github.com/ArchiveHeritageGroup/heratio/issues/1811) | Media processing queue | alpha.6 |
| Administration | [#1812](https://github.com/ArchiveHeritageGroup/heratio/issues/1812) | Job queue batches | alpha.6 |
| Administration | [#1813](https://github.com/ArchiveHeritageGroup/heratio/issues/1813) | Job queue, with retry and remove for failed jobs | alpha.6 |
| Administration | [#1814](https://github.com/ArchiveHeritageGroup/heratio/issues/1814) | Jobs report | alpha.6 |
| Authority records | [#1815](https://github.com/ArchiveHeritageGroup/heratio/issues/1815) | Link an authority record to museum objects | alpha.6 |
| Authority records | [#1816](https://github.com/ArchiveHeritageGroup/heratio/issues/1816) | Split one authority record into two | alpha.6 |
| Authority records | [#1802](https://github.com/ArchiveHeritageGroup/heratio/issues/1802) | New access point terms typed on the repository form | alpha.10 |
| Museum migration | [#1829](https://github.com/ArchiveHeritageGroup/heratio/issues/1829) | Museum objects from Dublin Core and LIDO through `ahg:source-migrate`; LIDO 1.1 export | alpha.10 |
| Showcase | [#1800](https://github.com/ArchiveHeritageGroup/heratio/issues/1800) | Request to Exhibit form for visitors, and a signed handover document for loans and placements | alpha.12 |
| Research | [#1791](https://github.com/ArchiveHeritageGroup/heratio/issues/1791) | Relation graph for a research collection, with GraphML export | alpha.12 |
| Provenance | [#1790](https://github.com/ArchiveHeritageGroup/heratio/issues/1790) | Depositor-supplied PROV-O history imported from an upload or a BagIt bag | alpha.12 |
| Library | [#1783](https://github.com/ArchiveHeritageGroup/heratio/issues/1783) | Shelf scan: catalogue drafts from photos of a bookshelf, with a review queue | alpha.12, and main |
| Accessibility | [#1788](https://github.com/ArchiveHeritageGroup/heratio/issues/1788) | WCAG 2.1 AA failures fixed, one accessibility statement, nightly scan covers walkthrough and video | main (1.182.x) |
| Earlier goals | [#1835](https://github.com/ArchiveHeritageGroup/heratio/issues/1835) | Decision record ADR-0004: no PostgreSQL in 2.0.0; audit only, later, if a trigger is met | alpha.13 |
| Document management | [#1834](https://github.com/ArchiveHeritageGroup/heratio/issues/1834) | Document page: versions, check-out, compare, restore, lock breaking, document states, derivative lineage, issued redacted and watermarked copies | alpha.13 |
| Ingest | [#1833](https://github.com/ArchiveHeritageGroup/heratio/issues/1833) | Shared drive crawl, report, review and resumable ingest, with rule and model classification proposals | alpha.13 |
| AI | [#1803](https://github.com/ArchiveHeritageGroup/heratio/issues/1803) | AI opt-out: refusals name where the flag was set, audited, staff panel, more entry points guarded (extends 1.173.0) | alpha.13 |
| AI | [#1804](https://github.com/ArchiveHeritageGroup/heratio/issues/1804) | AI energy estimate in kWh, per-model watts, no hidden default, ready for gateway GPU time (extends 1.173.0) | alpha.13 |
| AI | [#1805](https://github.com/ArchiveHeritageGroup/heratio/issues/1805) | AI-assisted marker on public record pages and in EAD exports | alpha.13 |
| AI | [#1808](https://github.com/ArchiveHeritageGroup/heratio/issues/1808) | AI condition assessment API clients screen | alpha.13 |
| AI | [#1809](https://github.com/ArchiveHeritageGroup/heratio/issues/1809) | AI condition assessment history screen with CSV | alpha.13 |
| Interface languages | [#1799](https://github.com/ArchiveHeritageGroup/heratio/issues/1799) | Indonesian: already shipped; the Languages screen lists it since 1.172.35 (closed 24 December 2026) | 1.172.35 |
| Preservation | [#1789](https://github.com/ArchiveHeritageGroup/heratio/issues/1789) | Import external OCFL 1.1 objects with their version history, metadata and provenance (added 24 December 2026) | alpha.15 |
| AI | [#1584](https://github.com/ArchiveHeritageGroup/heratio/issues/1584) | Settings screen for per-page classification and privacy screening (added 24 December 2026) | alpha.15 |
| RiC | [#1798](https://github.com/ArchiveHeritageGroup/heratio/issues/1798) | CDKR Contextual Lens: saved, bounded relation walks under the reader's own rights (added 24 December 2026) | alpha.15 |
| AI | [#1792](https://github.com/ArchiveHeritageGroup/heratio/issues/1792) | Questions answered from the collection's text, with record and page citations (added 24 December 2026) | alpha.15 |
| AI | [#1867](https://github.com/ArchiveHeritageGroup/heratio/issues/1867) | Published AI agent policy for each site: /llms.txt and /agent-policy.json, worded in settings, interfaces and limits read from the site's routes (added 31 December 2026) | beta.25 |
| Exhibitions | [#1793](https://github.com/ArchiveHeritageGroup/heratio/issues/1793) | Library display case in the exhibition builder: objects sit on furniture and on other objects (freeze exception of 22 December 2026) | 1.181.0 on main, merged forward |
| RiC | [#1806](https://github.com/ArchiveHeritageGroup/heratio/issues/1806) | RiC Explorer: a graph built from several entities, with node preview and expand | 1.173.3 on main, merged forward |
| DAM | [#1843](https://github.com/ArchiveHeritageGroup/heratio/issues/1843) | DAM tools settings form for the TIFF/PDF merge defaults (added 24 December 2026) | alpha.19 |
| Records | [#1845](https://github.com/ArchiveHeritageGroup/heratio/issues/1845) | Functions as one entity: file plan class, ISDF function and RiC Activity type (added 26 December 2026) | beta.2 |
| Accessions | [#1846](https://github.com/ArchiveHeritageGroup/heratio/issues/1846) | Accession provenance proposed into the description, ISAD(G) 3.2.3 and 3.2.4 (added 26 December 2026) | beta.2 |
| Places | [#1847](https://github.com/ArchiveHeritageGroup/heratio/issues/1847) | Places as one model with dated name history, GeoNames link and coordinates (added 26 December 2026) | beta.2 |
| RiC | [#1848](https://github.com/ArchiveHeritageGroup/heratio/issues/1848) | Mandates as linked entities (RiC Mandate) instead of free text (added 26 December 2026) | beta.2 |
| Accessions | [#1849](https://github.com/ArchiveHeritageGroup/heratio/issues/1849) | Declined offers and appraisal-out decisions kept as non-acquisition records (added 26 December 2026) | beta.2 |
| AI | [#1850](https://github.com/ArchiveHeritageGroup/heratio/issues/1850) | Provable archive: record AI history panel, portable evidence bundle and stand-alone verifier (added 26 December 2026) | beta.4 |
| Records | [#1851](https://github.com/ArchiveHeritageGroup/heratio/issues/1851) | Decision records module: capture, classify and keep automated decisions made by other systems (added 26 December 2026) | beta.4 |
| Africa first | [#1852](https://github.com/ArchiveHeritageGroup/heratio/issues/1852) | Cross-language search and reviewed translations of descriptions (added 26 December 2026) | beta.4 |
| Africa first | [#1853](https://github.com/ArchiveHeritageGroup/heratio/issues/1853) | Listen to descriptions and transcriptions, text-to-speech through the gateway (added 26 December 2026) | beta.4 |
| Africa first | [#1854](https://github.com/ArchiveHeritageGroup/heratio/issues/1854) | Community and Indigenous vocabularies alongside standard subject headings, ICIP-aware (added 26 December 2026) | beta.4 |
| Records | [#1855](https://github.com/ArchiveHeritageGroup/heratio/issues/1855) | Transfer offer and selection: department manifest, items ticked, transfer and ingest; set-up screen in beta.7 (added 26 December 2026) | beta.4 |
| Description | [#1862](https://github.com/ArchiveHeritageGroup/heratio/issues/1862) | Reparative description review: guideline packs, scan, review queue keeping the original, content notes (added 27 December 2026) | beta.9 |
| 3D | [#1856](https://github.com/ArchiveHeritageGroup/heratio/issues/1856) | Floating presentation, scroll-in and View in your room (AR) by QR code | beta.8 |
| 3D | [#1859](https://github.com/ArchiveHeritageGroup/heratio/issues/1859) | Hologram export (Pepper's ghost, pyramid, LED fan, light-field), built now on Dr Johan Pieterse's decision of 27 December 2026 | beta.8 |
| 3D | [#1860](https://github.com/ArchiveHeritageGroup/heratio/issues/1860) | WebXR headset mode for 3D models and Gaussian splats, built now on the same decision | beta.8 |
| 3D | [#1857](https://github.com/ArchiveHeritageGroup/heratio/issues/1857) | Depth pop-out for photographs, 2.5D parallax; AI depth maps through the gateway | beta.11 |
| 3D | [#1858](https://github.com/ArchiveHeritageGroup/heratio/issues/1858) | Head-tracked kiosk window, webcam only | beta.11 |

### Still to do

| Area | Issue or item | Notes |
| --- | --- | --- |
| Multi-language NER | [#1832](https://github.com/ArchiveHeritageGroup/heratio/issues/1832) | Finish multi-language NER on the alpha.13 groundwork (annotated sentences, annotator, gateway routing); added to 2.0.0 by Dr Johan Pieterse on 29 December 2026 |
| Local Contexts | [#1448](https://github.com/ArchiveHeritageGroup/heratio/issues/1448) | Wire the live Local Contexts Hub API in place of the stub service; added to 2.0.0 by Dr Johan Pieterse on 29 December 2026 |
| Public library | [#1474](https://github.com/ArchiveHeritageGroup/heratio/issues/1474) | HIGH band: fine payment and point of sale, notice channels, federated auth, offline circulation, stocktake into heritage accounting; added to 2.0.0 by Dr Johan Pieterse on 29 December 2026 |
| Single sign-on | [#1531](https://github.com/ArchiveHeritageGroup/heratio/issues/1531) | LDAP sign-in in beta.14; OpenID Connect sign-in in beta.16; SAML 2.0 sign-in in beta.19 (SP-initiated, signed assertions, no single logout); group mapping for all three in beta.20 (off by default, administrator never mapped); added to 2.0.0 by Dr Johan Pieterse on 29 December 2026 |
| Public library | [#1475](https://github.com/ArchiveHeritageGroup/heratio/issues/1475) | MEDIUM band: loan-rules editor, SIP2, authority depth, ILL routing and inbound EDI, invoicing sub-ledger, classification schedules (all shipped in 1.167.0); the separate IPSAS asset register retired in beta.21, heritage_asset the one register; added to 2.0.0 by Dr Johan Pieterse on 29 December 2026 |
| Heritage permits | [#1864](https://github.com/ArchiveHeritageGroup/heratio/issues/1864) | Permit workflow (apply, endorse, submit, record the outcome) in the core, with South Africa (NHRA sections 32 to 36, SAHRA) as the first market module; submission is a generated document, not a SAHRIS link. Moved to 2.1.0 by Dr Johan Pieterse on 30 December 2026: built alongside 2.0, released after 2.0.0 |
| AI | [#1865](https://github.com/ArchiveHeritageGroup/heratio/issues/1865) | AI condition assessment built in beta.18: one image or a bulk scan through the AI gateway only, stored as pending proposals for review, settings read and an address off the gateway refused; damage overlay and grade alerts in beta.20; tested against the live gateway model on 31 December 2026, which led to beta.27: damage boxes in the model's own pixel form, small images enlarged so the boxes line up, masters encrypted by external tooling skipped, and a refused key reported as such; added to 2.0.0 by Dr Johan Pieterse on 29 December 2026 |
| Museum migration | [#1830](https://github.com/ArchiveHeritageGroup/heratio/issues/1830) | Mimsy XG mapping on the same writers (waits on [#1829](https://github.com/ArchiveHeritageGroup/heratio/issues/1829), a Mimsy schema and Dr Johan Pieterse's Mimsy decisions) Moved to after 2.0.0 on 24 December 2026. |
| Release | roadmap | full test register passes on a separate clean database (4,216 tests, 24 December 2026); first beta (beta.1) released 26 December 2026 on Dr Pieterse's go, with further betas and release candidates up to 31 March; upgrade rehearsal (development and production copies passed 24 and 26 December 2026; SASA copy skipped on his decision of 26 December 2026, so SASA is rehearsed when it is updated); `docs/upgrade.md` complete |

## 1. Stable line

### Version

The decision names v1.182.5 as Heratio's freeze point. Two defect releases followed later the same day under the existing freeze gate: v1.182.6 (a moved record can be deleted again) and v1.182.7 (the facet-cache and discovery-prune cron files match the live ones, CH-001203). Dr Pieterse confirmed on 23 December 2026 that **the stable line is v1.182.7** (1.182.x on `main`).

`main` keeps the existing rules: patch releases only, defect, security, hardening and conformance work, through `bin/release` and `release-freeze-check`. Production, SASA, ANC and the Smuts House VM run `main` only. Translation files (`lang/*.json`) keep their standing exception on `main`.

### How features are marked

Heratio already has a per-site switch for every module: the `atom_plugin` table (`is_enabled`), enforced by `PluginAccessMiddleware` and the menu reader. No new mechanism is needed on the stable line.

- **Stable**: on, as today.
- **Preview**: new work on `heratio-2.0` that is not finished by 2.0.0, off by default and switched on per site. No shipped module is Preview.
- **Deprecated**: kept and working on 1.182.x, named in `docs/upgrade.md` as removed in 2.0.0, and removed on `heratio-2.0`.

On `main` the only change is the upgrade notice for the deprecated rows.

### The marks

**Stable: every module except the 13 deprecated rows below**, 144 of the 157 switches.

**No Preview marks (decided by Dr Pieterse, 23 December 2026).** Heratio is open source and installed internationally by people we do not know, so no check can show that a module is unused everywhere. Four modules were proposed as Preview on dev evidence (multi-tenant, federation, ICIP and metadata extraction); they stay Stable and on. The Preview category exists for new 2.0 work that is not yet finished, never for shipped modules. The read-only script `docs/roadmap-next-usage-check.sql` stays in the repository for anyone who wants to see what their own site uses.

**Deprecated (13).** These are switch rows carried over from the old Symfony platform. Each has no package in `packages/` and no reference anywhere in the PHP or Blade code (checked by search on 23 December 2026), so no site can be using them, even where the row says "on":

`sfDrupalPlugin`, `sfWebBrowserPlugin`, `sfThumbnailPlugin`, `sfPropelPlugin`, `sfHistoryPlugin`, `sfTranslatePlugin`, `qtSwordPlugin`, `arDominionPlugin`, `arDominionB5Plugin`, `arArchivesCanadaPlugin`, `arCasPlugin`, `arOidcPlugin`, `arOaiPlugin`.

Removing them in 2.0.0 means a migration that deletes the rows. OAI-PMH is served by `ahgOaiPlugin`, which stays. Single sign-on is not lost: there is none behind `arCasPlugin` and `arOidcPlugin` today; a real one is [#1531](https://github.com/ArchiveHeritageGroup/heratio/issues/1531).

## 2. Roadmap for `heratio-2.0`, January to March 2027

Release target: **Heratio 2.0.0 on Wednesday 31 March 2027.** Nothing from `heratio-2.0` reaches production or a client before then.

### January: foundations and collections records

- Branch tooling in place and tested (section 4); a separate dev instance for `heratio-2.0` running.
- Collections procedures records: insurance and indemnity form ([#1822](https://github.com/ArchiveHeritageGroup/heratio/issues/1822)), conservation treatment form ([#1823](https://github.com/ArchiveHeritageGroup/heratio/issues/1823)), emergency plan with salvage priorities ([#1824](https://github.com/ArchiveHeritageGroup/heratio/issues/1824)), loss and damage report ([#1825](https://github.com/ArchiveHeritageGroup/heratio/issues/1825)), documentation planning backlog ([#1826](https://github.com/ArchiveHeritageGroup/heratio/issues/1826)), collections review record ([#1827](https://github.com/ArchiveHeritageGroup/heratio/issues/1827)).
- Workflow steps can be edited ([#1818](https://github.com/ArchiveHeritageGroup/heratio/issues/1818)); storage location CSV import and export closed out ([#1819](https://github.com/ArchiveHeritageGroup/heratio/issues/1819)).
- The deprecated switch rows removed.

Done when: all six procedure records save, reload and appear on the record, each with a round-trip test; the 520-test register still passes.

### February: museum migration and administration screens

- Museum import ([#1829](https://github.com/ArchiveHeritageGroup/heratio/issues/1829)): museum objects from Dublin Core and LIDO exports through `ahg:source-migrate`, with the data-loss register, and a LIDO 1.1 export.
- Mimsy XG import ([#1830](https://github.com/ArchiveHeritageGroup/heratio/issues/1830)): a Mimsy XG mapping, with the structured writers Mimsy needs and Dublin Core and LIDO do not carry (accessions, storage locations and movements, loans, exhibitions, condition, valuation, disposal), proven on a synthetic sample until a real schema or export is available. Moved to after 2.0.0 on 24 December 2026: no Mimsy sample or schema decision before the release window.
- The audit screens: AI condition assessment clients and history ([#1808](https://github.com/ArchiveHeritageGroup/heratio/issues/1808), [#1809](https://github.com/ArchiveHeritageGroup/heratio/issues/1809)), IIIF validation dashboard and media queue ([#1810](https://github.com/ArchiveHeritageGroup/heratio/issues/1810), [#1811](https://github.com/ArchiveHeritageGroup/heratio/issues/1811)), job queue batches, browse and report ([#1812](https://github.com/ArchiveHeritageGroup/heratio/issues/1812) to [#1814](https://github.com/ArchiveHeritageGroup/heratio/issues/1814)).
- Authority records: link to museum objects ([#1815](https://github.com/ArchiveHeritageGroup/heratio/issues/1815)), split one record into two ([#1816](https://github.com/ArchiveHeritageGroup/heratio/issues/1816)); repository form creates access point terms inline ([#1802](https://github.com/ArchiveHeritageGroup/heratio/issues/1802)).
- AI transparency: AI opt-out per record and collection ([#1803](https://github.com/ArchiveHeritageGroup/heratio/issues/1803)), energy estimate per inference ([#1804](https://github.com/ArchiveHeritageGroup/heratio/issues/1804)), AI-derived fields marked on public pages ([#1805](https://github.com/ArchiveHeritageGroup/heratio/issues/1805)).

Done when: a sample museum export migrates with a signed data-loss register and reconciled counts; each screen has a test.

### March: showcase features, then release

- 1 to 14 March: RiC Explorer multi-entity graph ([#1806](https://github.com/ArchiveHeritageGroup/heratio/issues/1806)); exhibition builder library display case ([#1793](https://github.com/ArchiveHeritageGroup/heratio/issues/1793)).
- **15 March: feature cut-off.** After it only fixes go into `heratio-2.0`.
- 15 to 31 March: beta and release candidates; the upgrade from 1.182.x to 2.0.0 rehearsed on copies of the dev, production and SASA databases; `docs/upgrade.md` written; help updated for every changed screen.
- 31 March: 2.0.0 released; `heratio-2.0` merged into `main`; production and clients upgraded only on Dr Pieterse's word, one site at a time.

### Phasing of the features added on 27 December 2026

Decided by Dr Johan Pieterse on 27 December 2026. Later the same day he decided not to wait for the phases: all of #1856 to #1860 are built now, and the table shows the order in which they are presented. The original January to March scope was already built by beta.7, so the new features are phased around the 15 March cut-off:

| Phase | When | Issues | Done when |
| --- | --- | --- | --- |
| 1 | January | [#1862](https://github.com/ArchiveHeritageGroup/heratio/issues/1862) reparative description review | a scan fills the review queue; every decision saves and reloads with the original untouched; the public advisory shows on the record |
| 2 | February | [#1856](https://github.com/ArchiveHeritageGroup/heratio/issues/1856) floating presentation and AR by QR code; [#1857](https://github.com/ArchiveHeritageGroup/heratio/issues/1857) depth pop-out for photographs (depth maps through the gateway, GPU hours only) | each works on the 3D and image viewers with a test and help |
| 3 | 1 to 14 March, only if phases 1 and 2 are done | [#1858](https://github.com/ArchiveHeritageGroup/heratio/issues/1858) head-tracked kiosk window (webcam only) | otherwise it moves to 2.1 |
| Release | 15 to 31 March | no features | release candidates, upgrade rehearsal, `docs/upgrade.md`, help |

On 29 December 2026 Dr Johan Pieterse moved the live Local Contexts Hub ([#1448](https://github.com/ArchiveHeritageGroup/heratio/issues/1448)) and multi-language NER ([#1832](https://github.com/ArchiveHeritageGroup/heratio/issues/1832)) into 2.0.0, before the 15 March cut-off; hologram export ([#1859](https://github.com/ArchiveHeritageGroup/heratio/issues/1859)) and headset mode ([#1860](https://github.com/ArchiveHeritageGroup/heratio/issues/1860)) shipped in beta.8. Single sign-on ([#1531](https://github.com/ArchiveHeritageGroup/heratio/issues/1531)) moved into 2.0.0 on 29 December 2026 with #1474. After 2.0.0: 2.2 the Mimsy XG import ([#1830](https://github.com/ArchiveHeritageGroup/heratio/issues/1830)) once a real export exists. The public-library bands ([#1474](https://github.com/ArchiveHeritageGroup/heratio/issues/1474), [#1475](https://github.com/ArchiveHeritageGroup/heratio/issues/1475)) were added to 2.0.0 on 29 December 2026; any part not done by the 15 March cut-off moves to 2.1. The journal module and SaaS each need their own decision.

### Scope

**In scope (may be built on `heratio-2.0` once this document is approved):** #1793, #1802, #1803, #1804, #1805, #1806, #1808 to #1816, #1818, #1819, #1822 to #1827, #1829 (museum writers with Dublin Core and LIDO import, and a LIDO export), #1835 (decision record for #1831, which moved to a later major), #1832 to #1834 (the README's earlier goals, added 23 December 2026), #1584, #1789, #1792 and #1798 (added by Dr Johan Pieterse on 24 December 2026), #1843 (DAM tools settings form for the TIFF/PDF merge defaults, added by Dr Johan Pieterse on 24 December 2026), #1845 to #1849 (functions as one entity, accession provenance proposals, places with name history, mandates as entities, non-acquisition records; added by Dr Johan Pieterse on 26 December 2026, after beta.1), #1850 to #1855 (provable AI history and evidence bundle, decision records as a Heratio module, cross-language search and reviewed translations, listen to descriptions, community vocabularies, transfer offer and selection; added by Dr Johan Pieterse on 26 December 2026, after beta.3; #1851 to be built as a Heratio module, his decision of 26 December 2026), #1856 to #1860 and #1862 (#1859 and #1860 shown for 2.1 but built now on his decision of 27 December 2026; 3D floating and AR presentation, depth pop-out for photographs, head-tracked kiosk window, reparative description review; added by Dr Johan Pieterse on 27 December 2026, phased below), #1448 and #1832 (live Local Contexts Hub, and multi-language NER finished on the alpha.13 groundwork; added by Dr Johan Pieterse on 29 December 2026), #1474 and #1475 (public-library HIGH and MEDIUM bands; added by Dr Johan Pieterse on 29 December 2026), #1531 (single sign-on: LDAP, OIDC and SAML 2.0, the federated sign-in of #1474 item 3; existing accounts only, group mapping off by default, local administrator login kept; Dr Johan Pieterse's decisions of 29 December 2026), #1864 and #1865 (heritage permit workflow with a SAHRA market module first, and the AI condition assessment itself; added by Dr Johan Pieterse on 29 December 2026), #1867 (a published AI agent policy for each site, /llms.txt plus a JSON copy; added by Dr Johan Pieterse on 31 December 2026), and removal of the deprecated rows.

On GitHub the in-scope and stretch issues are in the milestone **Heratio 2.0.0** (due 31 March 2027), stretch issues also carry the `stretch` label, and every issue in the milestone carries the `heratio-2.0.0` label (from 29 December 2026). Bugs and security issues get no milestone: they are fixed on `main` and merged forward.

**Stretch:** none left. The three stretch items are done: #1800 (Request to Exhibit form and handover document) and #1791 (research set relation graph) shipped in alpha.12, and #1799 (Indonesian locale) was already shipped in 1.172.35 (see Done above).

**Out, after 2.0.0 or needing a separate decision:** [#1830](https://github.com/ArchiveHeritageGroup/heratio/issues/1830) Mimsy XG mapping (moved 24 December 2026; needs a Mimsy sample and the schema decision), [#1529](https://github.com/ArchiveHeritageGroup/heratio/issues/1529) journal module (waits on SASA's requirements), [#1407](https://github.com/ArchiveHeritageGroup/heratio/issues/1407) SaaS, [#1518](https://github.com/ArchiveHeritageGroup/heratio/issues/1518) QLever, [#1831](https://github.com/ArchiveHeritageGroup/heratio/issues/1831) PostgreSQL (ADR-0004). #1584, #1783, #1789, #1790, #1792, #1798, #1859 and #1860 were listed here earlier and have since been added to the scope and built.

**Stays on `main`, not `heratio-2.0`:** [#1788](https://github.com/ArchiveHeritageGroup/heratio/issues/1788) accessibility failures (a defect), translations ([#1416](https://github.com/ArchiveHeritageGroup/heratio/issues/1416), [#1444](https://github.com/ArchiveHeritageGroup/heratio/issues/1444), [#1510](https://github.com/ArchiveHeritageGroup/heratio/issues/1510)), secret rotation ([#1405](https://github.com/ArchiveHeritageGroup/heratio/issues/1405)), [#1490](https://github.com/ArchiveHeritageGroup/heratio/issues/1490).

### Risks

1. **One pipeline, two lines.** Every `main` fix has to be merged forward; a day without merging grows into conflicts. The rule in section 3 makes it same-day.
2. **No Mimsy schema.** The migration can only be proven on a synthetic sample until a real export is found; the Horniman's implementation is reportedly not before 2027, so the timing fits, but the proof does not exist yet.
3. **The release tooling assumes `main`.** `bin/release` pushes `HEAD:main` unconditionally and the image workflow tags every `v*` tag as `latest`. Until section 4 is done, a release from `heratio-2.0` would land on `main` and on every Docker quickstart. No `heratio-2.0` release before those changes.
4. **One dev instance.** `heratio-dev` must stay on `main`, because fixes are verified there before production. `heratio-2.0` needs its own checkout, database and port.
5. **Unknown client versions.** ANC is offline; SASA and Smuts House were last checked on 15 and 22 December. The upgrade rehearsal needs their real versions.
6. **Unknown installs.** Anyone may run Heratio, so no shipped module is hidden or removed unless it has no code at all.
7. **Scope pull.** A request outside the scope list comes to Dr Pieterse for a yes; it does not slide into `heratio-2.0`. New requests go on the wish list (`docs/wishlist.md`, issues labelled `wishlist`), from which he chooses.

## 3. Merging `main` into `heratio-2.0`

1. Fixes are made on `main` first, released from `heratio-dev` as today, then merged into `heratio-2.0` **the same day by the session that made the fix**: `git merge --no-ff main` on `heratio-2.0`, conflicts resolved on `heratio-2.0`, tests run on the `heratio-2.0` instance, then pushed.
2. Never the other way before release: nothing is cherry-picked from `heratio-2.0` to `main`. A bug found on `heratio-2.0` that also exists on `main` is fixed on `main` and merged forward.
3. A fix that does not apply to `heratio-2.0` (code already replaced there) is still merged, with the `heratio-2.0` side kept, so `git log main..heratio-2.0` shows nothing missing.
4. At 2.0.0, `heratio-2.0` is merged into `main` and `main` continues as the 2.x stable line; 1.182.x gets security fixes only, on a `1.x` branch cut from the last 1.182 tag, until Dr Pieterse ends it.
5. Release messages on `heratio-2.0` name the roadmap issue, e.g. `(heratio#1822)`; `--issue` closes an issue only when the work is finished.

## 4. Tooling changes needed

The shared workbench tool needs Dr Pieterse's separate yes. Items 1 and 2 were made in `bin/release` on 23 December 2026 on his yes: on `heratio-2.0` it releases `v2.0.0-<alpha|beta|rc>.N` (choose with `--pre`), pushes to `origin heratio-2.0` and marks the GitHub release pre-release and not latest; on any other branch it pushes to `main` as before and refuses a major release, `--pre`, or a 2.x version in `version.json`. When `main` is merged into `heratio-2.0`, keep `heratio-2.0`'s `version.json`. Items 4 and 5 were made on 23 December 2026: a pre-release tag gets only the `:<tag>` and `:2.0-preview` images, and the install-artifact workflow marks its GitHub release pre-release and not Latest. Item 7 was made the same day: GitHub ruleset "next: changes by pull request" matches `main`'s (pull request with one approval, no force push or deletion; the deploy key and admins may bypass). Dr Pieterse approved items 3 and 8 on 23 December 2026. Item 3 is done: the shared `release-freeze-check` takes the branch (workbench commit 36a182c4), and `bin/release` passes it. On `heratio-2.0` a release must name a roadmap item (an issue number or the word "roadmap"), and `bin/release` also refuses an issue number that is not on the In scope or Stretch lines above. To add an item, update those lines with his yes first. Releasing 2.0.0 itself: on `heratio-2.0`, `bin/release patch "roadmap: Heratio 2.0.0" --pre final` (refused until a `-rc.N` exists) makes a normal release v2.0.0, marked Latest; then `heratio-2.0` is merged into `main`, and `main` releases 2.0.x from then on. The line each branch may release is judged from the tags: `main` must be on the highest released major (before v2.0.0 that is 1.x, so a 2.x `version.json` is refused there), `heratio-2.0` works towards the major after it (3.0.0 once 2.0.0 is out), and a branch named `1.x` keeps 1.x security fixes going after 2.0.0, pushed to `origin 1.x`.

| # | Change | Where | Owner |
| --- | --- | --- | --- |
| 1 | Push the current branch, not `HEAD:main`; refuse a 2.x version on `main` and a 1.x version on `heratio-2.0` | `bin/release` (approval-gated file) | heratio-dev, on his yes |
| 2 | Pre-release tags on `heratio-2.0`: `v2.0.0-alpha.N` January and February, `-beta.N` and `-rc.N` after 15 March; GitHub releases marked pre-release and never "latest" | `bin/release` | heratio-dev, on his yes |
| 3 | Branch-aware freeze check: pass the branch; on `main` the current rules; on `heratio-2.0` allow a minor or feature release only when the message names an issue in this document's scope list | `/usr/share/nginx/workbench/bin/release-freeze-check` (shared) | workbench session, on his yes |
| 4 | Image workflow: a pre-release tag publishes `:2.0-preview` and the exact tag only, never `latest` or `X.Y` | `.github/workflows/docker-publish.yml` | heratio-dev |
| 5 | Install artifact built for pre-release tags marked as pre-release | `.github/workflows/build-install-artifact.yml` | heratio-dev |
| 6 | Test suite and RiC conformance run on pushes to `heratio-2.0` (today: `main` and an unused `develop`) | `.github/workflows/test.yml`, `ric-conformance.yml` | heratio-dev |
| 7 | A ruleset for `heratio-2.0` matching `main` (pull request and one approval; deploy key may bypass) | GitHub organisation settings | Dr Pieterse |
| 8 | A dev instance for `heratio-2.0`: worktree, database `heratio_next` copied from `heratio_dev`, its own port and its own Elasticsearch prefix | this host | heratio-dev, on his yes (creates a database) |
| 9 | Client update scripts (SASA, ANC, Smuts House, the demo reset) confirmed to pin `main` or 1.x tags, so a 2.0 pre-release can never be picked up | the scripts | heratio-dev, read-only check first |
| 10 | Freeze ledger extended to v1.182.7 and continued on `main`; `heratio-2.0` keeps its own ledger of what shipped against the scope list | `docs/freeze-ledger.md` | heratio-dev |

**Branch name (23 December 2026).** The branch first created as `next` was renamed `heratio-2.0` the same day on Dr Pieterse's decision: each major version gets its own branch, `heratio-N.0`, created only when that major is approved. GitHub keeps only `main` and the current major branch: a ruleset refuses the creation of any other branch, and merged pull-request branches are deleted automatically. The dev instance for this branch runs on port 8094 (folder `/usr/share/nginx/heratio-next`, database `heratio_next`).

## 5. Major versions: fewer of them

Decided by Dr Pieterse on 23 December 2026, from 2.0.0 onwards:

1. **Features ship as minor releases** (2.1, 2.2, ...) on `main`, once he lifts the freeze and allows it.
2. **A major only for a breaking change:** removing something announced as deprecated; a database change that needs a manual upgrade step; a new minimum PHP or database version; or an API change that breaks existing clients.
3. **At most one major a year, announced six months ahead.** Breaking changes are collected on the major branch until then.
4. **The next major branch (`heratio-3.0`) is created only when the first breaking change for it is ready**, not straight after 2.0.0.

## Sources

Read on 23 December 2026: `atom_plugin` and the module tables in `heratio_dev`; code search over `packages/`, `app/`, `routes/` and `config/`; `bin/release`; `/usr/share/nginx/workbench/bin/release-freeze-check`; `.github/workflows/`; the 45 open issues on ArchiveHeritageGroup/heratio; the 06:15 plan of 23 December. No production or client database was read.

# Heratio stable line and the road to 2.0.0

Proposal written 23 December 2026 by the heratio-dev session. **Status: approved by Dr Johan Pieterse on 23 December 2026, with the stable line at v1.182.7.** The `next` branch was created the same day from `main` at d2f87ca0e (v1.182.8). Features listed under "In scope" below may be built on `next` without a separate yes for each; anything not listed still needs his yes.

His decisions of 23 December 2026, relayed by the production Heratio session, are the basis: the stable line stays on `main`; all new work goes on `next` and ships at the end of March 2027 as Heratio 2.0.0; shipped features are hidden, never removed, from the stable line; every fix on `main` is merged forward into `next`.

## 1. Stable line

### Version

The decision names v1.182.5 as Heratio's freeze point. Two defect releases followed later the same day under the existing freeze gate: v1.182.6 (a moved record can be deleted again) and v1.182.7 (the facet-cache and discovery-prune cron files match the live ones, CH-001203). Dr Pieterse confirmed on 23 December 2026 that **the stable line is v1.182.7** (1.182.x on `main`).

`main` keeps the existing rules: patch releases only, defect, security, hardening and conformance work, through `bin/release` and `release-freeze-check`. Production, SASA, ANC and the Smuts House VM run `main` only. Translation files (`lang/*.json`) keep their standing exception on `main`.

### How features are marked

Heratio already has a per-site switch for every module: the `atom_plugin` table (`is_enabled`), enforced by `PluginAccessMiddleware` and the menu reader. No new mechanism is needed on the stable line.

- **Stable**: on, as today.
- **Preview**: off by default on a **new** install (the install seed sets `is_enabled = 0`); an administrator switches it on per site. A site where it is already switched on, or holds any of its records, keeps it on.
- **Deprecated**: kept and working on 1.182.x, named in `docs/upgrade.md` as removed in 2.0.0, and removed on `next`.

On `main` the only change is the install seed default and the upgrade notice. A visible "Preview" badge on the plugins page is a 2.0 item.

### The marks

**Stable: every module not listed below**, 140 of the 157 switches, including everything in the browse, manage, descriptive-standard, metadata, search, research, preservation, export and ingest categories, and all of the museum, gallery, library, DAM, exhibition, collections procedures, heritage accounting, RiC, IIIF, 3D, AI, privacy, rights, marketplace and SharePoint modules. Modules that heratio.org shows as features (marketplace listings, reliability coding projects, the 3D models) stay Stable because records exist.

**Preview candidates (5).** Usage checked read-only on the dev database `heratio_dev` on 23 December 2026 with `docs/roadmap-next-usage-check.sql`:

| Module | Switch on dev | Records on dev | Why Preview |
| --- | --- | --- | --- |
| Multi-tenant (`ahgMultiTenantPlugin`) | off | 1 tenant, the seeded "Default"; 0 tenant users | SaaS offering held (#1407) |
| Federation (`ahgFederationPlugin`) | off | 1 peer, the seeded "Local archive"; 0 members, harvests or union records | No federation partner yet |
| ICIP (`ahgICIPPlugin`) | on | 0 communities, consents, notices, label assignments, hub projects (seed config and route logs only) | Local Contexts Hub connection is a stub (#1448) |
| Metadata extraction (`ahgMetadataExtractionPlugin`) | off | 0 runs | Not in use |
| Reliability coding (`ahgReliabilityCodingPlugin`) | off | **3 projects, 54 codings** | **Withdrawn: records exist, stays Stable** |

That leaves **four Preview marks**, each conditional. The dev database is a copy of demo data, not a client site. Each mark stands only after the same script returns zero records on production (heratio.org), SASA, ANC (offline since 2 December, so checked when it is next started) and the Smuts House VM. Those databases are reached through Dr Pieterse, so the check is his to run, one line per site:

```
mysql --force <database> < docs/roadmap-next-usage-check.sql
```

ICIP is switched on at dev. If any site has it switched on, it stays on there whatever the counts say.

**Deprecated (13).** These are switch rows carried over from the old Symfony platform. Each has no package in `packages/` and no reference anywhere in the PHP or Blade code (checked by search on 23 December 2026), so no site can be using them, even where the row says "on":

`sfDrupalPlugin`, `sfWebBrowserPlugin`, `sfThumbnailPlugin`, `sfPropelPlugin`, `sfHistoryPlugin`, `sfTranslatePlugin`, `qtSwordPlugin`, `arDominionPlugin`, `arDominionB5Plugin`, `arArchivesCanadaPlugin`, `arCasPlugin`, `arOidcPlugin`, `arOaiPlugin`.

Removing them in 2.0.0 means a migration that deletes the rows. OAI-PMH is served by `ahgOaiPlugin`, which stays. Single sign-on is not lost: there is none behind `arCasPlugin` and `arOidcPlugin` today; a real one is #1531.

## 2. Roadmap for `next`, January to March 2027

Release target: **Heratio 2.0.0 on Wednesday 31 March 2027.** Nothing from `next` reaches production or a client before then.

### January: foundations and collections records

- Branch tooling in place and tested (section 4); a separate `next` dev instance running.
- Collections procedures records: insurance and indemnity form (#1822), conservation treatment form (#1823), emergency plan with salvage priorities (#1824), loss and damage report (#1825), documentation planning backlog (#1826), collections review record (#1827).
- Workflow steps can be edited (#1818); storage location CSV import and export closed out (#1819).
- Preview badge on the plugins page; the deprecated switch rows removed.

Done when: all six procedure records save, reload and appear on the record, each with a round-trip test; the 520-test register still passes.

### February: museum migration and administration screens

- Museum import writers for `ahg:source-migrate`: objects, accessions, locations and movements, loans, exhibitions, condition, valuation, disposal and media (document 04 of the Mimsy XG programme).
- A Mimsy XG mapping file, proven on a synthetic sample until a real schema or export is available, and a LIDO export.
- The audit screens: AI condition assessment clients and history (#1808, #1809), IIIF validation dashboard and media queue (#1810, #1811), job queue batches, browse and report (#1812 to #1814).
- Authority records: link to museum objects (#1815), split one record into two (#1816); repository form creates access point terms inline (#1802).
- AI transparency: AI opt-out per record and collection (#1803), energy estimate per inference (#1804), AI-derived fields marked on public pages (#1805).

Done when: a sample museum export migrates with a signed data-loss register and reconciled counts; each screen has a test.

### March: showcase features, then release

- 1 to 14 March: RiC Explorer multi-entity graph (#1806); exhibition builder library display case (#1793).
- **15 March: feature cut-off.** After it only fixes go into `next`.
- 15 to 31 March: beta and release candidates; the upgrade from 1.182.x to 2.0.0 rehearsed on copies of the dev, production and SASA databases; `docs/upgrade.md` written; help updated for every changed screen.
- 31 March: 2.0.0 released; `next` merged into `main`; production and clients upgraded only on Dr Pieterse's word, one site at a time.

### Scope

**In scope (may be built on `next` once this document is approved):** #1793, #1802, #1803, #1804, #1805, #1806, #1808 to #1816, #1818, #1819, #1822 to #1827, the museum import writers, the Mimsy XG mapping and LIDO export, the Preview badge and removal of the deprecated rows.

**Stretch, only if January and February finish early:** #1800 (Request to Exhibit form and handover document), #1791 (research set relation graph), #1799 (Indonesian locale).

**Out, after 2.0.0 or needing a separate decision:** #1531 single sign-on (needs protocol decisions), #1529 journal module (waits on SASA's requirements), #1407 SaaS, #1474 and #1475 library epics, #1518 QLever, #1584, #1783, #1789, #1790, #1792, #1798, #1448 Local Contexts Hub.

**Stays on `main`, not `next`:** #1788 accessibility failures (a defect), translations (#1416, #1444, #1510), secret rotation (#1405), #1490.

### Risks

1. **One pipeline, two lines.** Every `main` fix has to be merged forward; a day without merging grows into conflicts. The rule in section 3 makes it same-day.
2. **No Mimsy schema.** The migration can only be proven on a synthetic sample until a real export is found; the Horniman's implementation is reportedly not before 2027, so the timing fits, but the proof does not exist yet.
3. **The release tooling assumes `main`.** `bin/release` pushes `HEAD:main` unconditionally and the image workflow tags every `v*` tag as `latest`. Until section 4 is done, a release from `next` would land on `main` and on every Docker quickstart. No `next` release before those changes.
4. **One dev instance.** `heratio-dev` must stay on `main`, because fixes are verified there before production. `next` needs its own checkout, database and port.
5. **Unknown client versions.** ANC is offline; SASA and Smuts House were last checked on 15 and 22 December. The upgrade rehearsal needs their real versions.
6. **Usage check incomplete.** The Preview marks rest on dev data until the script runs on each site.
7. **Scope pull.** A request outside the scope list comes to Dr Pieterse for a yes; it does not slide into `next`.

## 3. Merging `main` into `next`

1. Fixes are made on `main` first, released from `heratio-dev` as today, then merged into `next` **the same day by the session that made the fix**: `git merge --no-ff main` on `next`, conflicts resolved on `next`, tests run on the `next` instance, then pushed.
2. Never the other way before release: nothing is cherry-picked from `next` to `main`. A bug found on `next` that also exists on `main` is fixed on `main` and merged forward.
3. A fix that does not apply to `next` (code already replaced there) is still merged, with the `next` side kept, so `git log main..next` shows nothing missing.
4. At 2.0.0, `next` is merged into `main` and `main` continues as the 2.x stable line; 1.182.x gets security fixes only, on a `1.x` branch cut from the last 1.182 tag, until Dr Pieterse ends it.
5. Release messages on `next` name the roadmap issue, e.g. `(heratio#1822)`; `--issue` closes an issue only when the work is finished.

## 4. Tooling changes needed

The shared workbench tool needs Dr Pieterse's separate yes. Items 1 and 2 were made in `bin/release` on 23 December 2026 on his yes: on `next` it releases `v2.0.0-<alpha|beta|rc>.N` (choose with `--pre`), pushes to `origin next` and marks the GitHub release pre-release and not latest; on any other branch it pushes to `main` as before and refuses a major release, `--pre`, or a 2.x version in `version.json`. When `main` is merged into `next`, keep `next`'s `version.json`. Items 4 and 5 were made on 23 December 2026: a pre-release tag gets only the `:<tag>` and `:next` images, and the install-artifact workflow marks its GitHub release pre-release and not Latest.

| # | Change | Where | Owner |
| --- | --- | --- | --- |
| 1 | Push the current branch, not `HEAD:main`; refuse a 2.x version on `main` and a 1.x version on `next` | `bin/release` (approval-gated file) | heratio-dev, on his yes |
| 2 | Pre-release tags on `next`: `v2.0.0-alpha.N` January and February, `-beta.N` and `-rc.N` after 15 March; GitHub releases marked pre-release and never "latest" | `bin/release` | heratio-dev, on his yes |
| 3 | Branch-aware freeze check: pass the branch; on `main` the current rules; on `next` allow a minor or feature release only when the message names an issue in this document's scope list | `/usr/share/nginx/workbench/bin/release-freeze-check` (shared) | workbench session, on his yes |
| 4 | Image workflow: a pre-release tag publishes `:next` and the exact tag only, never `latest` or `X.Y` | `.github/workflows/docker-publish.yml` | heratio-dev |
| 5 | Install artifact built for pre-release tags marked as pre-release | `.github/workflows/build-install-artifact.yml` | heratio-dev |
| 6 | Test suite and RiC conformance run on pushes to `next` (today: `main` and an unused `develop`) | `.github/workflows/test.yml`, `ric-conformance.yml` | heratio-dev |
| 7 | A ruleset for `next` matching `main` (pull request and one approval; deploy key may bypass) | GitHub organisation settings | Dr Pieterse |
| 8 | A `next` dev instance: worktree, database `heratio_next` copied from `heratio_dev`, its own port and its own Elasticsearch prefix | this host | heratio-dev, on his yes (creates a database) |
| 9 | Client update scripts (SASA, ANC, Smuts House, the demo reset) confirmed to pin `main` or 1.x tags, so a 2.0 pre-release can never be picked up | the scripts | heratio-dev, read-only check first |
| 10 | Freeze ledger extended to v1.182.7 and continued on `main`; `next` keeps its own ledger of what shipped against the scope list | `docs/freeze-ledger.md` | heratio-dev |

## Sources

Read on 23 December 2026: `atom_plugin` and the module tables in `heratio_dev`; code search over `packages/`, `app/`, `routes/` and `config/`; `bin/release`; `/usr/share/nginx/workbench/bin/release-freeze-check`; `.github/workflows/`; the 45 open issues on ArchiveHeritageGroup/heratio; the 06:15 plan of 23 December. No production or client database was read.

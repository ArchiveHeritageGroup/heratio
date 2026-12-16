> Heratio Help Center article. Category: System Administration.

# RiC Sync Setup and Configuration

Administrator guide for configuring the RiC → Fuseki triplestore sync runner.

---

## Overview

Heratio's RiC (Records in Contexts) module can mirror archival descriptions into an **Apache Jena Fuseki** triplestore as RiC-O RDF. This page documents how to configure that sync, how the safety gates work, and how to troubleshoot.

The sync is **optional**. A Heratio install with no Fuseki configured is fully functional - the RiC *dashboard* and *entity management* features work without Fuseki. Only the **Sync to Fuseki** button on `/admin/ric` requires it.

RiC writes go only to a triple store address set for this site: the Fuseki endpoint in the RiC settings, `FUSEKI_ENDPOINT` in `.env`, or `RIC_FUSEKI_URL` with its dataset. With none of these set, nothing is written and sync stays off, even if a Fuseki answers on `localhost:3030`. On a shared server that Fuseki can belong to another site, so Heratio no longer guesses it. To see where this site's writes go, and whether sync is on, without changing anything, run `php artisan ahg:ric:fuseki-sync-default --report`.

Reads use the same single address. RiC search, the relationship and linked-data graph views, SHACL validation, RDF export, vocabulary look-ups and the graph-listing commands all query the dataset named in the RiC settings (or `FUSEKI_ENDPOINT`, or `RIC_FUSEKI_URL` with its dataset), so what a site reads is always what it writes. The old per-feature settings `FUSEKI_URL` and the separate defaults for `/heratio`, `/ric` and `/openric-model` are no longer read. With no address set, these features show no triple store results and send no requests.

The integrity check (`php artisan ahg:fuseki-integrity-check`) counts an authority record as missing only if it has an authorised name. The root record and user accounts are never published as RiC agents, so they no longer show as missing.

RiC identifiers such as `https://ric.theahg.co.za/ric/place/912324` resolve: a browser is sent to the entity's page and a linked-data client (Accept: application/ld+json) to its JSON-LD. Place, activity, rule, function and instantiation identifiers now open the entity page by its slug; before 1.172.53 they led to a page that did not exist.

The **Fuseki Admin** button (on the RiC dashboard and the triple store settings page) appears only when the store's address can be opened from a browser. A store on the server itself (`localhost`, `127.0.0.1`) has no button, because in your browser that address would point at your own computer; open the store's admin page on the server instead.

The Fuseki settings page no longer fills in `http://localhost:3030/ric` when the field is empty, so saving the page without typing an address keeps the site without a triple store. The BIBFRAME, FRBR and Z39.50 hand-offs to an OpenRiC service send nothing unless `services.openric.url` is configured.

---

## Readiness gate (how the UI decides if sync is safe)

When you open `/admin/ric`, the dashboard calls `/admin/ric/ajax-sync-readiness` before enabling the **Sync to Fuseki** button. That endpoint checks, in order:

1. **RiC tables installed** - `ric_sync_status`, `ric_sync_queue`, `ric_orphan_tracking`, `ric_sync_log` all exist.
2. **Sync script present** - `packages/ahg-ric/bin/ric_sync.sh` is a file and executable.
3. **Config keys set** - `RIC_FUSEKI_URL` and `RIC_FUSEKI_DATASET` are set in `.env`.
4. **Fuseki reachable** - `GET {RIC_FUSEKI_URL}/$/ping` returns `200` or `401` within one second.

If any check fails, the button stays **disabled** and the specific blocking reason is shown inline. No shell process is spawned.

The `ajaxSync` endpoint itself re-runs the same readiness check and returns **HTTP 503** with the blocking reason if anything is not in place, so the gate also protects against stale client UI.

---

## Configuration

All configuration is **env-driven**. Add to `.env`:

```dotenv
# --- Fuseki triplestore ---
RIC_FUSEKI_URL=http://your-fuseki-host:3030
RIC_FUSEKI_DATASET=ric
RIC_FUSEKI_USER=admin
RIC_FUSEKI_PASS=<your-password>

# --- RiC identity ---
# Optional: empty = APP_URL + /ric (this install's own address)
# RIC_BASE_URI=https://your-heratio-host/ric
RIC_INSTANCE_ID=heratio-prod

# --- Source DB (optional; defaults to the Heratio DB) ---
# Set these only if you want to extract RiC triples from a DB
# other than the main Heratio database - e.g. a legacy AtoM install.
# RIC_SOURCE_DB_HOST=localhost
# RIC_SOURCE_DB_USER=root
# RIC_SOURCE_DB_PASSWORD=
# RIC_SOURCE_DB_NAME=heratio

# --- Optional: override the sync script path ---
# RIC_SYNC_SCRIPT=/custom/path/to/ric_sync.sh
```

Run `php artisan config:clear` after editing `.env`.

### What each key does

| Key | Purpose |
|---|---|
| `RIC_FUSEKI_URL` | Base URL of the Fuseki server (no trailing slash, no dataset). |
| `RIC_FUSEKI_DATASET` | Name of the Fuseki dataset that will hold RiC triples. |
| `RIC_FUSEKI_USER` / `_PASS` | Basic-auth credentials for the Fuseki admin API. |
| `RIC_BASE_URI` | Base of every RiC entity address, minted as `<base>/<type>/<id>` (the triple store sync adds the instance id: `<base>/<instance>/<type>/<id>`). The one setting for entity addresses. Empty = `APP_URL` + `/ric`, which this install answers itself. Set it only to publish under another host, and never change it once addresses are published. `HERATIO_RICO_BASE_URL` (discovery page index) is separate: point it at `<base>/<instance>/` of the loaded triple store. |
| `RIC_INSTANCE_ID` | Short identifier for this Heratio instance, embedded in minted URIs. |
| `RIC_SOURCE_DB_*` | Source database for RiC extraction. Defaults to the main Heratio DB. Set explicitly for hybrid installs (e.g. legacy AtoM alongside Heratio). |
| `RIC_SYNC_SCRIPT` | Absolute path override for the shell runner. Leave unset to use the bundled script. |

### Legacy `ATOM_DB_*` fallback

The Python RiC extractor historically read `ATOM_DB_HOST`, `ATOM_DB_USER`, `ATOM_DB_PASSWORD`, and `ATOM_DB_NAME` env vars. The shell runner now exports both name sets pointing at the same values, so:

- New installs: set `RIC_SOURCE_DB_*` (preferred).
- Hybrid installs already running on `ATOM_DB_*`: nothing to change - the old names are still honoured as a fallback.

---

### Testing the connection

**Test Connection** on the same page checks the endpoint, username and password in the form - or the saved ones when the password field is left blank - by asking Fuseki for its list of datasets. It reports one of: connected (login accepted, dataset found), login refused, no such dataset, or Fuseki not reachable. The password is never shown.

After changing the Fuseki password on a site that is reset from a snapshot (such as the public demo, reset every Sunday), retake the snapshot, or the reset brings the old password back.

### Showing or hiding the RiC Tools menu

The RiC Tools menu in the main navigation can be hidden without switching RiC off. Go to **Settings > Fuseki / RIC Triplestore** (`/admin/ahgSettings/fuseki`) and clear **Show RiC Tools in the main menu** in the Main navigation card, then save. Sync, the RiC views on records and `/admin/ric` keep working; only the menu entry goes. The switch is on by default.

## Running the sync

### From the dashboard (recommended)

Visit `/admin/ric` and click **Sync to Fuseki**. The button is disabled until all readiness checks pass. Progress is streamed back to the UI by polling the log file.

### From the CLI

```bash
cd /usr/share/nginx/heratio
./packages/ahg-ric/bin/ric_sync.sh --cron          # full sync, silent
./packages/ahg-ric/bin/ric_sync.sh --fonds 776,829 # sync specific fonds
./packages/ahg-ric/bin/ric_sync.sh --validate      # run SHACL validation after sync
./packages/ahg-ric/bin/ric_sync.sh --clear         # clear the default graph and resync
./packages/ahg-ric/bin/ric_sync.sh --status        # show Fuseki dataset status
```

The script reads the same `RIC_*` env vars. When launched from the dashboard, the controller passes them explicitly via the subprocess environment.

`--clear` empties the **default graph** only. The dataset's named graphs hold things the sync never recreates, such as AI provenance and the per-entity live sync, so they are left alone.

### Re-running the sync replaces, it does not stack

Names, date ranges and extents are written as blank nodes, which get a new identity every time a file is loaded. Before loading a fonds, the sync now deletes the blank nodes of every entity in that fonds, so a re-run replaces them. Earlier versions did not, and each run added another copy: on the 30 September 2026 data one agent carried 31,660 identical name nodes and the graph was mostly copies (heratio#1519).

To clean a dataset that already has the copies:

```bash
cd /usr/share/nginx/heratio
sudo -u www-data php artisan ahg:fuseki-dedupe-blank-nodes            # dry run: counts only
sudo -u www-data php artisan ahg:fuseki-dedupe-blank-nodes --apply    # write
```

It keeps one copy of each identical name, date or extent per entity and never merges values that differ; those are reported as `distinct_variants`. Only the default graph is touched, and each batch of entities is replaced in one transaction. `--entity=<IRI>` limits it to one entity, `--limit` and `--batch` control the run, and `--endpoint` picks another dataset.

Two follow-ups once it has run, both needing Fuseki admin access:

1. **Compact the store.** TDB2 does not reclaim deleted space by itself: `POST {RIC_FUSEKI_URL}/$/compact/{dataset}?deleteOld=true`, or `ric_sync.sh --compact`.
2. **Rebuild the text index.** The Lucene index behind RiC keyword search keeps entries for the deleted copies. Search filters them out, but they crowd the hit list until the index is rebuilt with `jena.textindexer` while Fuseki is stopped.

---

## Scheduler integration

RiC sync is **not** enabled as a default cron schedule. The two historical seeds (`ric-queue`, `ric-integrity`) referenced artisan commands that never shipped and have been removed. If you want scheduled syncs, add a system cron entry:

```cron
# /etc/cron.d/heratio-ric-sync
0 2 * * * www-data cd /usr/share/nginx/heratio && ./packages/ahg-ric/bin/ric_sync.sh --cron >> /var/log/ric_sync.log 2>&1
```

Or add it to the in-app scheduler (Admin → Cron) with a **shell command**, not an artisan command. (The in-app scheduler now validates that artisan commands exist before dispatching, so it will fail cleanly rather than crash if you point it at a missing command.)

---

## Troubleshooting

### "Sync not configured: …" on the dashboard

The message lists the exact missing piece. Common cases:

- `RIC_FUSEKI_URL is not set in .env` → add the key and run `php artisan config:clear`.
- `Fuseki not reachable at <url>` → confirm the Fuseki service is running (`curl http://host:3030/$/ping`) and that the firewall allows the connection from the Heratio host.
- `RiC tables not installed` → run `mysql -u root heratio < packages/ahg-ric/database/install.sql`.
- `Sync script missing or not executable` → `chmod +x packages/ahg-ric/bin/ric_sync.sh`.

### The "ric namespace not found" Symfony error

This was the symptom of an older bug where the dashboard shelled out to `php artisan ric:sync` (a command that never existed). Fixed. If you see it now, it means something external (an old cron entry, a custom script) is still invoking that non-existent command. Search `cron_schedule` and `/etc/cron.*` for `ric:sync` or `ahg:ric-queue` / `ahg:ric-integrity` and remove the offending entry.

### A cron schedule is failing with "Command not registered"

The in-app cron scheduler now refuses to dispatch artisan commands that are not registered. If you see `last_run_output` containing `Command not registered: 'ahg:xxx'`, either implement the command or delete the schedule row:

```sql
DELETE FROM cron_schedule WHERE slug = 'offending-slug';
```

---

## Reference: what changed vs. older installs

- **`bin/ric_sync.sh`** no longer hardcodes `FUSEKI_URL` or the AtoM DB credentials. `RIC_*` env vars take precedence; legacy `ATOM_DB_*` and `FUSEKI_*` names still work as a fallback.
- **`RicController::ajaxSync()`** preflights readiness and returns `503` with a reason instead of spawning a doomed process.
- **`RicController::ajaxSyncReadiness()`** is a new endpoint the dashboard uses to decide whether to enable the Sync button.
- **`config/ahg-ric.php`** now exposes `fuseki.*`, `source_db.*`, and `sync_script` keys, all env-driven.
- **`CronSchedulerService::runSingle()`** pre-checks `Artisan::all()` and fails fast with a clear message if the command is not registered.
- **Seed entries** `ric-queue` and `ric-integrity` have been removed from `getDefaultSchedules()`. Any existing rows in `cron_schedule` should be deleted manually (see Troubleshooting above).

---

## Security notes

- `RIC_FUSEKI_PASS` is held in `.env` and passed to the shell runner via the subprocess environment. It is **not** exposed to the browser. Ensure `.env` is not web-readable (standard Laravel convention).
- The readiness endpoint only reports *whether* sync is configured, not the config values themselves - no secrets leak to the dashboard client.
- `shell_exec` invocation uses `escapeshellcmd` on the script path and `escapeshellarg` on all env values to prevent injection.

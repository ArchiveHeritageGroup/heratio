---
title: OCFL Storage
slug: ocfl-storage
category: Preservation
order: 50
---

# OCFL Storage

Heratio can mirror your digital objects into an [Oxford Common File Layout
(OCFL) v1.1](https://ocfl.io/1.1/spec/) storage root. OCFL is a
preservation-grade format: every file is hash-addressed, every change is
versioned, and any OCFL-aware tool (anywhere in the world) can read what
Heratio writes.

## When to use it

- A funder, national archive, or audit body asks for OCFL deposits.
- You want a tamper-evident, versioned copy of your digital masters
  separate from the live `uploads/` tree.
- You're migrating to a new instance and want a portable, self-describing
  bundle per archival item.

## How it works

1. **Initialise the storage root** once per deployment:

   ```
   php artisan ocfl:init
   ```

   This writes the OCFL v1.1 namaste declaration + layout descriptor into
   the configured disk (default: `storage/ocfl`).

2. **Ingest an archival item** any time you want a snapshot:

   ```
   php artisan ocfl:ingest 12345
   ```

   The first call writes version `v1`. Subsequent calls (after the item's
   digital content changes) write `v2`, `v3`, ... and reuse unchanged
   files across versions.

3. **Verify fixity** on demand or on schedule:

   ```
   php artisan ocfl:verify 12345     # one item
   php artisan ocfl:verify           # the entire root
   ```

   Exits 0 if every digest matches, 1 if anything has drifted.

4. **Export a portable bundle** for handover or audit:

   ```
   php artisan ocfl:export 12345
   ```

   Produces `storage/ocfl-exports/urn_heratio_io_12345.tar`. The tar
   contains the full OCFL object - inventory, all versions, all content
   files.

## What gets stored

- Every file referenced by `digital_object` rows for the information
  object.
- A deterministic `inventory.json` with sha512 fixity for every file plus
  a sidecar hash of the inventory itself.
- One namaste declaration per object (`0=ocfl_object_1.1`).

## Restoring from OCFL

If a live file is lost or damaged, use `ocfl:verify` to identify the bad
digest, `ocfl:export` to pull the OCFL object out, then unpack the tar
and copy the affected `vN/content/<path>` file back into the live
`uploads/` tree.

## Importing OCFL objects from other systems

Heratio can also take OCFL in. Pre-ingest tools such as FileSquid store
every file as an OCFL 1.1 object, with a `metadata.md` record (Dublin
Core) and a PROV-O history inside it. A donor or creating office can hand
those objects over as they are.

**On the screen:** copy the objects (or a whole storage root) into the
OCFL drop folder, then open **Import OCFL objects** at `/ingest/ocfl`. Pick an
object, optionally give a parent description, a repository and an
accession number, and choose **Check and import**. You need the import
permission.

**On the command line:**

```
php artisan ocfl:import /path/to/storage-root-or-object --dry-run
php artisan ocfl:import /path/to/storage-root-or-object --parent=123 --accession=ACC-2026-0042
```

`--dry-run` checks the objects and stores nothing.

What happens to each object:

- **Checked first.** The inventory, its digest file, every file's digest
  and any fixity values are compared. If anything does not match, or a
  file is missing or points outside the object, the object is refused
  with the reason and nothing of it is stored. A broken `metadata.md` or
  PROV-O file also refuses the object.
- **One description per object.** The files of the latest (head) version
  become master digital objects. When the head version holds several
  files, each file gets its own description under the object's
  description.
- **History kept.** Every version's date, message and user, and every
  file's digest in every version, are recorded with the import, so
  nothing of the OCFL version history is lost. Only the head version's
  files are loaded as digital objects; the deposited object itself is left
  untouched, so keep it if you need the older bytes.
- **Metadata mapped.** Dublin Core terms in `metadata.md` fill the
  description: title, description or abstract (scope and content),
  identifier, extent, rights (access conditions), license (reproduction
  conditions), provenance (archival history), source, relation and the
  creation date. Terms with no matching field (creator, subject,
  language, Schema.org statements and so on) are kept with the import,
  not discarded.
- **PROV-O history.** Each PROV-O file (`provenance/v1.jsonld` and so on)
  is stored unchanged and shown on the record's provenance page as history
  supplied by the depositor, exactly as when you upload one by hand.
- **Once only.** Importing the same OCFL object id again is skipped and
  names the record it already became.
- **Accession.** With an accession number, the records are linked to that
  accession; it is created when it does not exist yet.

C2PA manifests inside imported media are not yet read at import.

## Configuration

| Env var                 | Default      | Notes                                    |
| ----------------------- | ------------ | ---------------------------------------- |
| `OCFL_DISK`             | `ocfl`       | Laravel filesystem disk to use           |
| `OCFL_DIGEST_ALGORITHM` | `sha512`     | Or `sha256`                              |
| `OCFL_STORAGE_LAYOUT`   | `flat-id`    | `flat-id`, `pairtree`, `hashed-n-tuple`  |
| `OCFL_AUTO_INIT`        | `false`      | Auto-run `ocfl:init` on first boot       |
| `OCFL_EXPORT_PATH`      | `storage/ocfl-exports` | Where `ocfl:export` writes tarballs |
| `OCFL_IMPORT_INBOX`     | `{storage path}/ocfl-inbox` | Drop folder the Import OCFL screen reads |
| `OCFL_CLI_USER_NAME`    | `cli`        | Recorded in inventory.user.name for CLI/queue runs |

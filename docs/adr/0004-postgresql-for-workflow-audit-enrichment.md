# ADR-0004: PostgreSQL for workflow, audit and enrichment

- **Status:** Accepted (24 December 2026, Dr Johan Pieterse)
- **Owner:** Dr Johan Pieterse (The AHG)
- **Relates to:** heratio#1835 (this record), heratio#1831 (the build, moved to a later major on 23 December 2026)

## Context

Since early 2026 the README has listed "PostgreSQL Heratio-native domains (workflow, audit, enrichment)" as a goal. The idea: the tables Heratio added itself, with no counterpart in the inherited archival schema, are write-heavy, append-mostly and queried by time range and JSON content, which PostgreSQL does well. The catalogue (object, information_object, actor, term and the rest) would stay on MySQL.

Heratio today runs on MySQL 8 only. `config/database.php` carries Laravel's stock `pgsql` connection and nothing uses it.

What the candidate tables actually hold, read on 24 December 2026 (heratio_next, a copy of dev data; heratio_dev in brackets):

| Domain | Table | Rows | Size (MB) |
| --- | --- | --- | --- |
| Audit | `security_audit_log` | 46,441 (42,834) | 20.1 (18.1) |
| Audit | `ahg_audit_log` | 2,865 (2,455) | 3.0 (2.9) |
| Audit | `ahg_audit_authentication` | 350 | 0.2 |
| Enrichment | `ai_inference_log` | 841 (792) | 2.0 (1.9) |
| Enrichment | `ahg_ai_inference` | 1,048 (879) | 1.3 (1.1) |
| Enrichment | `ahg_ner_entity` | 2,124 | 0.7 |
| Workflow | `ahg_workflow`, `ahg_workflow_step`, `ahg_workflow_task`, `ahg_workflow_history` | 26, 107, 8, 15 | under 0.5 together |

: Candidate tables and their size on 24 December 2026

Production and the client sites were not read for this record (production reads go through Dr Johan Pieterse). They will be larger, but the shape is the same: one audit table dominates, everything else is small.

Besides these there are about twenty smaller per-module audit tables (`heritage_audit_log`, `naz_audit_log`, `openric_audit_log`, `object_3d_audit_log` and others), most of them empty.

## How the code uses them today

**Audit is already written after the change commits.** `app/Http/Middleware/AuditLog.php` writes the `security_audit_log` row after `$next($request)` returns, so after the controller and its transaction have finished; a failed write is logged as a warning and the request still succeeds. `AuditLog::captureEdit` and `captureMutation` only stash a diff on the request for the middleware to pick up (or write directly in CLI and queue context). Sign-ins, administrative and security events are also appended to `ahg_audit_log`, the hash-chained and signed log (heratio#676), from the same middleware step. Some services write `ahg_audit_log` themselves inside their own flow (share links: `IssueService`, `AccessService`, `RevokeService`).

So the worry raised in heratio#1831, that two databases cannot share a transaction and audit would weaken, does not apply to web-request audit: it is not in the catalogue transaction now. It does apply to the handful of services that write `ahg_audit_log` inline.

**Workflow and audit screens do not join catalogue tables in SQL** as far as a search for joins on these tables shows; they look names up separately.

**Enrichment does.** `ahg_ner_entity` is used in 38 files across six packages, and `ahg-authority-resolution` joins it in SQL in at least four commands (`GenerateCandidatesCommand`, `WriteProvenanceCommand`, `PromoteSampleCommand`), alongside catalogue and actor tables. Moving it means rewriting those queries into two steps.

## Options

1. **Move nothing.** Keep one MySQL database. Partition or archive `security_audit_log` if it grows.
2. **Move audit only.** `security_audit_log`, `ahg_audit_log` and the authentication log go to PostgreSQL on an optional second connection. The middleware already writes after commit; the inline writers switch to the second connection or an outbox.
3. **Move all three domains** as heratio#1831 proposed.

## Decision

**Option 1 for Heratio 2.0.0, with option 2 as the route if a trigger below is met.** Option 3 is not recommended.

Reasons:

- The data is small. The largest table is about 20 MB on dev. Nothing in these domains is slow or broken today, so a second database would add installation, backup, restore, demo-reset, Docker and upgrade work at every site for no present gain.
- Workflow tables hold tens of rows. There is no case for moving them.
- Enrichment is the most entangled (SQL joins in authority resolution) and the least write-heavy. Moving it costs the most and gains the least.
- Audit is the only domain where PostgreSQL could pay off later (long retention, time-range queries, JSON detail search), and it is also the easiest to move, because its main writer is already outside the catalogue transaction.

## If audit moves later (option 2): what is settled now

- **Optional connection.** A `heratio_audit` connection set in `.env`; unset, everything stays on MySQL. Small installs and the Docker quickstart keep working unchanged.
- **Write path.** The middleware keeps writing after the response is built, on the audit connection. Inline writers (share links and any others found) write a row to a MySQL outbox table in their own transaction; a scheduled command copies outbox rows to the audit database and deletes them once confirmed. Nothing is lost if the audit database is down; it catches up.
- **Reads.** Audit screens read ids and details from the audit store, then names and slugs from MySQL in a second query. No cross-database joins.
- **Tamper-evidence.** `ahg_audit_log` is hash-chained and Ed25519-signed (heratio#676), and each append takes a row lock; `security_audit_log` has no chain. The chain moves with its rows, is verified link by link after copying, and appends keep their lock on the audit database.
- **Copy and way back.** A copy command moves existing rows, checks counts and the chain, then switches the connection. Switching back is a setting change plus a reverse copy of rows written since.
- **Minimum version.** PostgreSQL 15 (supported until November 2027 by the PostgreSQL project; 16 or 17 preferred for new installs). Ubuntu 24.04, the platform Heratio documents, ships 16.
- **Tests.** The suite runs in both modes in CI.

## Triggers to revisit

Revisit this record when any one is true:

- `security_audit_log` on the largest site passes about 10 million rows or 5 GB, or audit screens there take longer than 2 seconds.
- A client contract requires audit storage separate from the catalogue (for example on a different host or with different retention).
- A real PostgreSQL deployment exists for another reason (for example a client standard), so the second database costs little extra.

## Consequences

- No install, backup or upgrade change for 2.0.0.
- heratio#1831 stays open for a later major, scoped down to audit (option 2) unless a trigger shows enrichment needs it too.
- If `security_audit_log` grows before a trigger is met, partitioning by month in MySQL is the cheaper step to try first.

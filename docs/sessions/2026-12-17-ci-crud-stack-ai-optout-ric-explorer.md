# 17 December 2026 - CI CRUD stack, AI opt-out fix, RiC Explorer panel and legend

Heratio v1.172.60 to v1.173.3, plus a pending patch for the CRUD login. Work by the heratio-dev session for Dr Johan Pieterse.

## What shipped

| Version | Change |
| --- | --- |
| v1.172.60 | RiC identifiers now resolve for dates, finding aids and record parts (`/ric/{type}/{id}`). The sync extractor and RelationshipService mint `{RIC_BASE_URI}/{type}/{id}`. New E2E job `e2e-crud` runs the CRUD spec on the repo's own Docker stack in CI. |
| v1.172.61 | CI images come from mirror.gcr.io. Docker Hub refused anonymous pulls, and public.ecr.aws then answered "Data limit exceeded". |
| v1.172.62 | The CRUD job's failure logs include MySQL and OpenSearch. Gap row for principle 3 of the responsible-AI page links heratio#1805. |
| v1.172.63 | Compose commands run with `env -u DB_DATABASE -u DB_USERNAME -u DB_PASSWORD`. The workflow-level `DB_USERNAME=root` overrode the stack's `.env.docker`, and MySQL refused `MYSQL_USER=root`. |
| v1.172.64 to v1.173.1 | The CRUD spec signs in through the login form as the stack's own admin and fills the real record form: open the Identity section, focus the read-only identifier, submit the "Create" input. It checks the saved record by its page heading, because a hidden copy of the title comes first in the page. |
| v1.173.0 | heratio#1803 "No AI processing" flag on records, collections and repositories. heratio#1804 estimated energy per AI call on the cost dashboard and AI usage report. The freeze was lifted for these two only. |
| v1.173.2 | Fix: `AiOptOutService::reason()` threw "Illegal operator and value combination" for a record with no `lft`/`rgt` values. It now skips the ancestor walk for such a record and still checks the record's own repository. This was the cause of 7 Laravel test errors (FaceRecognitionTest, ImageEmbeddingSearchTest) on v1.173.0 and v1.173.1, and production had the same fault until v1.173.2 was deployed. |
| v1.173.3 | RiC Explorer (`/admin/ric/explorer`): the Node Details panel was never filled. Clicking a node in 2D or 3D now shows its name, entity type, RiC identifier and an Open page link. The legend is built from the graph on screen, so every node type has a key (it listed 7 fixed types before). Overview nodes carry only a slug, so clicking them used to do nothing; the panel link covers them. RiC help corrected (colour tables, double-click, explorer address). |

## Checked live

- Production on v1.173.0: `/admin/ai-optout`, `/admin/ai/services/cost` and `/admin/ai-usage` return 200 with the new sections. Flagging a record was not tried on production.
- E2E run 50024414279 on v1.173.2: Laravel tests, workflow, discovery and CRUD jobs all passed. The CRUD job passed 8 tests and skipped 5.
- heratio.org on v1.173.3, boat record 905228 (19 nodes): the legend lists 6 types, matching 6 node colours. Clicking "Model boat" filled the panel and its link reached `/term/model-boat` (200). A click in the 3D view was not tested.

## Pending: CRUD login skips

Tests 6 to 10 of `crud-records.spec.ts` skipped because each test signed in again, and from the sixth sign-in the stack refused. The cause is the login rate limit: `app/Providers/AppServiceProvider.php` allows 5 sign-ins a minute per IP address and per account. The job did not fail, because Playwright's list reporter prints no skip reasons, so the workflow's grep for "Admin login unavailable" never matched.

The fix is written on dev but not yet released:
- The spec signs in once per worker in `beforeAll` and reuses the saved session (`test-results/crud-admin-state.json`).
- With `E2E_REQUIRE_LOGIN=1`, which the CI job sets, a failed sign-in fails every test with the reason, instead of skipping them.
- The grep in the workflow is removed.

Both failure paths were checked locally against an unreachable address. The reuse of a successful sign-in can only be proven on the CI stack.

## Other outcomes

- heratio#1806: RiC Explorer ideas from a Heratio user in Indonesia, citing the NYPL archives term graph and the JIKN ANRI "Jejaring Arsip" view. Six features are held for after the freeze (multi-entity canvas, node preview and expand, shapes per type, readable edge labels, zoom and fit buttons, related-records sidebar). The two defects found during the review were fixed in v1.173.3.
- WhatsApp: the workbench `wa-read` tool, with a `whatsapp:read` service token in `~/.config/ahg/whatsapp-read.token`, reads a thread and downloads its images. Sessions must not relay WhatsApp content through each other.

## Open

- heratio#1803: edit-page switches (locked packages), a check in bulk AI commands, the flagged count in the AI usage report, an admin menu link.
- heratio#1804: power per GPU node needs the gateway to report the serving node.
- heratio#1805: the public AI marker.
- SASA and ANC are on v1.172.59. Updating them is Dr Pieterse's decision.
- Several CRUD tests still pass without checking anything, behind "if visible" guards.

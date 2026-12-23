# Disclosure tests: do they fail without the fix?

Checked on 23 December 2026 against v1.182.4. A test that guards against showing hidden records to visitors is only useful if it goes red when the guard is removed. Each fix below was undone in a throwaway worktree (never on `main`, never released), and the tests were run there and on dev.

All four files sit in `tests/Feature`, which the Heratio Test Suite runs in CI on every push.

## What each test covers

| Test file | Who is asking | What must stay hidden |
| --- | --- | --- |
| `tests/Feature/OaiPmhProviderTest.php` | an OAI-PMH harvester (no login) | draft and restricted records in GetRecord, ListIdentifiers, ListRecords, ListMetadataFormats; draft collections in ListSets |
| `tests/Feature/SruEndpointTest.php` | an SRU client (no login) | draft records and records outside the library catalogue |
| `tests/Feature/PrivateAgentsDisclosureTest.php` | a visitor, and staff | private and draft agents (accounts, donors, rights holders) on every RiC route, in name searches, in the site search and in relation lists; the root repository as an institution |
| `tests/Feature/HiddenRecordNamesTest.php` | a signed-in user without edit rights | names of draft records and authority records on the clipboard, its CSV export, and authority side pages |

## Revert results

| Fix undone | Tests that went red | With the fix |
| --- | --- | --- |
| v1.179.1 (private agents), PHP changes in `ahg-core`, `ahg-ric` and `ahg-search` | 8 of 9 in `PrivateAgentsDisclosureTest` (7 failures, 1 error in the site search test) | 9 of 9 pass |
| OAI-PMH publication filter (`status_id` 160) in `ahg-oai` `OaiPmhController` | 2 in `OaiPmhProviderTest`: drafts and restricted records, set-scoped harvest | all pass |
| SRU publication filter in `ahg-z3950` `SruService` | 1 in `SruEndpointTest`: drafts and non-library records | all pass |

The ninth private-agents test, `test_the_3d_graph_escapes_its_labels`, stayed green because that part of v1.179.1 is in the explorer JavaScript, which was not undone.

`HiddenRecordNamesTest` was read but not revert-checked this time.

## Running the check again

A worktree needs more than `git worktree add`, because dev carries local files outside git:

- copy `vendor/` (do not symlink it: composer then loads dev's packages, not the worktree's);
- copy dev's `.env`, `composer.json` and `composer.lock` (composer files are skip-worktree on dev);
- link `packages/ahg-mva-claims`, and point `vendor/ahg/mva-claims` at its absolute path;
- run `composer dump-autoload --no-scripts`, then `php vendor/bin/phpunit <test file>`.

Remove the worktree afterwards with `git worktree remove --force`.

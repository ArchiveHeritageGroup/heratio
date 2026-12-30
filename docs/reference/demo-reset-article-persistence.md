# Demo Reset: Article + Read-Count Persistence

**Summary:** The demo reset on heratio.org keeps every article, comment, link, attachment and read count. Since 10 July 2026 the reset script itself dumps the articles (`blog_*`) tables before it restores the baseline and loads them back afterwards. No separate cron job or artisan command is involved.

## How it works now

- `/etc/cron.d/heratio-demo-reset` runs `/usr/local/sbin/heratio-demo-reset.sh` weekly, on Sunday at 02:20 (source in git: `deploy/sbin/heratio-demo-reset.sh`).
- Before the restore, the script dumps the `blog_*` tables to `articles-live.sql` and checks the dump.
- After the restore, it loads that dump back. The log line is "articles preserved (active/growing)".
- If the dump fails its check, the script keeps the baseline articles for that run rather than loading a partial dump ("articles snapshot FAILED - keeping baseline articles this run").

All articles survive the reset, whether or not they are flagged. The "Keep on reset" toggle on Manage Articles (`blog_post.protect_from_reset`) still stores its flag, but the reset no longer reads it.

## Retired (July 2026)

The first design ran two cron jobs around the old nightly reset: `ahg:articles-persist capture` at 01:50 and `apply` at 02:15, with a state file in `storage/app/demo-extras/blog-state.json`. It was replaced on 10 July 2026 by the dump-and-reload inside the reset script.

- v1.154.291 removed the `ahg:articles-persist` command.
- v1.154.292 removed `ArticlePersistenceService`.
- The unused cron file `deploy/cron/heratio-articles-persist` and its config-drift entry were removed in November 2026. It was never installed after July, and would have failed because its command no longer exists.

## Checking it after a reset

Look for "articles snapshot OK" and "articles preserved (active/growing)" in the reset log for that Sunday.

## Post-reset check (from 1.182.40)

The reset log now ends with one line that says whether the reset left a working demo (heratio#1842):

- "post-reset check OK (4 columns, 3 exercise locations, walkthrough <slug> answers 200)", or
- "post-reset check FAILED:" followed by what is missing.

It checks four columns that the 27 December 2026 reset left out (`ahg_exhibition_placement.on_surface` and `on_placement_id`, `actor.embargo_until`, `provenance_document.provenance_entry_id`), the three storage locations the learn.theahg.co.za exercises use (Vault 1, Main vault (Floor 1), Painting rack B, bay 2 (video demo)), and that one exhibition walkthrough answers 200. When the check fails, the reset does not re-take the baseline, so a broken state is never frozen into it.

The script in git is `deploy/sbin/heratio-demo-reset.sh`. The copy that runs is `/usr/local/sbin/heratio-demo-reset.sh`, so a change only takes effect once that copy is replaced.

## What a healthy Sunday log shows

A reset that worked shows these lines, in this order:

1. "swap complete" (from the restore of the baseline);
2. "post-reset check OK (4 columns, 3 exercise locations, walkthrough <slug> answers 200)";
3. "baseline re-taken for <version>", but only when the reset had migrations to run. A reset that found nothing to migrate re-takes nothing, and that is correct.

Any "post-reset check FAILED", "NOT re-snapshotting" or "re-snapshot failed" line means the reset needs looking at. heratio#1842 closes on the first Sunday log, from 3 January 2027, that shows lines 1 and 2 (and line 3 when it migrated).

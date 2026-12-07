# deploy/sbin - host-level operational scripts

These run as **root from `/usr/local/sbin`**, outside the application. They are
tracked here because they carry logic that took real incidents to arrive at, and
a rebuilt host that lost them would rediscover those failures from scratch.

They are a **mirror, not the running copy**. Editing a file here changes nothing
until it is installed (below), and editing the live copy without updating this
one is what let the pair drift apart in the first place (#1465).

| Script | Purpose |
|---|---|
| `heratio-deploy.sh` | The sanctioned deploy for any instance. Resolves its target (see below, `--check` to confirm) → pre-deploy DB dump → fast-forward-only pull from GitHub → composer + npm build → ownership restore → migrate → cache clear → **queue-worker restart** → clear compiled manifests → php-fpm **restart** → health check on that instance's `APP_URL` (retried) → demo-baseline rebase, gated on that check and on the target being the demo. That is the **in-place** mode, still used for every instance on this host. An opt-in **release-directory** mode (below) builds each release in its own directory and switches to it atomically. |
| `heratio-demo-snapshot.sh` | Captures the live DB as the demo *baseline* and stamps it with the deployed version. |
| `heratio-demo-reset.sh` | 02:00 cron. Restores the demo from that baseline, wiping visitor changes. Scheduled by `deploy/cron/heratio-demo-reset`. |

## Install

```bash
sudo install -o root -g root -m 0750 deploy/sbin/heratio-deploy.sh        /usr/local/sbin/
sudo install -o root -g root -m 0750 deploy/sbin/heratio-demo-snapshot.sh /usr/local/sbin/
sudo install -o root -g root -m 0750 deploy/sbin/heratio-demo-reset.sh    /usr/local/sbin/
sudo install -o root -g root -m 0644 deploy/cron/heratio-demo-reset       /etc/cron.d/
```

Demo-only: `heratio-demo-*` and their cron entry belong on the public demo host.
`heratio-deploy.sh` is useful on any instance deployed from GitHub.

### Which instance does `heratio-deploy.sh` deploy?

It **resolves** the target rather than assuming one, in this order:

1. `$HERATIO_APP`
2. `--app=/path/to/app`
3. the app the running copy lives inside (`<app>/deploy/sbin/heratio-deploy.sh`)
4. `/usr/share/nginx/heratio` - the fallback, which is what the installed
   `/usr/local/sbin` copy uses since it sits outside any app tree

Everything per-instance follows from that: the database and health URL come from
`$APP/.env` (`DB_DATABASE`, `APP_URL`), the lock file is
`/var/run/heratio-deploy-<instance>.lock`, and the demo-baseline rebase happens
only when the target is `/usr/share/nginx/heratio`.

Confirm before running - `--check` (or `--dry-run`) resolves everything, prints
it and exits without touching anything:

```bash
sudo /usr/share/nginx/sasa/deploy/sbin/heratio-deploy.sh --check
sudo /usr/local/sbin/heratio-deploy.sh --app=/usr/share/nginx/sasa --check
```

**Why this matters.** The script is tracked in the repo, so every instance that
pulls `main` gets its own copy. Until v1.154.626 it hardcoded
`APP=/usr/share/nginx/heratio`, so running sasa's own copy from sasa's own
directory deployed **heratio.org** instead: wrong tree pulled, wrong database
dumped, prod's demo baseline re-stamped, sasa untouched - and it printed
"deploy done". Found 2026-08-17 while deploying v1.154.625, before it was run.

## Release-directory mode (opt-in)

In the in-place mode `www-data` owns the application code and `.git`, and the build
and migration run inside the live tree. A compromised PHP worker could therefore plant
changes that persist, and a failed build or migration can leave code and database out
of step. Release mode fixes both, and is chosen by what is on disk: a base directory
with `releases/` and a `current` link. A git checkout is never converted; asking for
`--releases` on one is refused.

```bash
sudo heratio-deploy.sh --app=/srv/heratio --releases --repo=<git url>   # first run
sudo heratio-deploy.sh --app=/srv/heratio                               # later runs
sudo heratio-deploy.sh --app=/srv/heratio --list
sudo heratio-deploy.sh --app=/srv/heratio --rollback[=<release>]
```

Each run exports the branch from a bare mirror (`repo.git`) into
`releases/<version>-<date>-<time>`, links `shared/.env`, `shared/storage` and
`HERATIO_SHARED_PATHS` (default `.disabled-modules uploads`) into it, and builds there
as `HERATIO_DEPLOY_USER` (default root, never www-data) with `composer install --no-dev
--optimize-autoloader --no-scripts`, `npm ci` and `npm run build`. Code stays owned by the
deploy user; only `bootstrap/cache` and the shared storage are writable by www-data.
Then: verified DB snapshot (recorded in the release as `.deploy-snapshot`), maintenance
mode, package discovery and `migrate` as www-data from the new release, an atomic
`ln -sfn` + `mv -T` switch of `current`, queue and php-fpm restarts, maintenance off,
pruning to the last `HERATIO_KEEP_RELEASES` (default 5) and the health check. A failed
build deletes its directory; a failed migration leaves `current` alone, keeps the site
in maintenance mode, marks the release `.deploy-failed` and prints the restore command.
`--rollback` switches `current` back and prints, but never runs, the restore command for
the snapshot taken before the next release migrated. Full operator steps, including
the nginx `$realpath_root` change, are in `docs/ops/install-upgrade-runbook.md` (B2a).

Both modes stop before changing anything if Node is outside what Vite 7 supports
(20.19+ on 20.x, or 22.12+).

## Two contracts worth understanding before editing

**1. The baseline carries a version stamp.** `heratio-demo-snapshot.sh` writes
`heratio-demo.version` beside the dump; `heratio-demo-reset.sh` refuses to
restore when that does not match the deployed `version.json`.

This exists because the baseline is a *full* dump, so restoring an old one rolls
the **schema** back, not just the data. Between 2026-07-10 and 2026-08-12 the
baseline went unrefreshed while releases kept shipping, so every night the reset
reverted prod's schema by a month; it only ever recovered because a deploy
happened to re-run migrations. Refusing is the safe failure - the demo keeps a
day of visitor changes, which is cosmetic, rather than serving current code
against a schema that predates it.

**2. `heratio-deploy.sh` restores ownership after running root tools.** composer,
npm and git used to run as root there (since v1.169.18 they run as www-data in the
in-place mode, and the chown below is a safety net). On 2026-07-10 a root-run git left 399 files in
`.git` root-owned; `www-data` could then no longer update `refs/heads/main`, HEAD
detached, and this script's own `git checkout main` would have rolled the app
back 315 releases. Deploys therefore moved to manual pulls, which skip the
baseline rebase - which caused contract 1's failure. One ownership slip, five
symptoms.

The chown is scoped to `.git` plus tracked files and their directories.
`vendor/` and `node_modules/` stay root-owned deliberately: git does not manage
them and chowning ~3M files would add minutes to every deploy for nothing.

**3. It restarts php-fpm, it does not reload it.** These pools run
`opcache.validate_timestamps=0`, so a worker never re-stats a PHP file once it is
compiled. A graceful reload therefore keeps the *previous release* in the shared
opcache and the site carries on serving it. The failure is deceptive: `php
artisan` from the CLI reads the new files and reports everything healthy while
the browser runs old code, which is what produced the spurious 405 on the demo on
2026-07-31 and meant every deploy afterwards needed a manual restart to land.

The trade is a brief drop of in-flight requests rather than a graceful drain -
correct here, because a deploy that silently does not take effect is worse than a
half-second of refused connections. Because a restart is not instantaneous, the
health check retries for ~15s instead of checking once; a single immediate check
could catch the restart gap and fail a good deploy, which under the cascade below
would skip the baseline rebase.

The compiled manifests (`bootstrap/cache/packages.php`, `services.php`, …) are
removed just before the restart. A newly registered package or service provider
lands in those files, and a stale one is the classic post-deploy 500.

**4. It restarts the queue workers, and php-fpm alone is not enough.** A queue
worker is a long-lived PHP process that loads the application once and keeps
serving jobs from that copy, so a deploy leaves it running the previous release
indefinitely - restarting php-fpm does nothing to it.

This cost real time on 2026-08-14: an Archivematica fix was deployed, confirmed
present in the file, and kept failing, because the job that used it runs on the
queue and dev's worker had been up for **nearly nine days** on pre-fix code.
Anything dispatched to a queue carries the same exposure - DIP ingest,
normalization, webhook delivery, exports.

`queue:restart` is graceful: it sets a restart signal, each worker finishes the
job in hand and exits, and systemd starts a fresh one
(`heratio-queue-worker@N`, `heratio-dev-queue-worker@N`, `sasa-queue-worker@N`).

## Deploy ordering that matters

`heratio-deploy.sh` health-checks the target instance's own `APP_URL` **before**
rebasing the demo baseline, and only rebases when it gets a 200. It follows
redirects, because a healthy instance may legitimately redirect its root - sasa
lands on `/heritage`. The URL was hardcoded to `https://heratio.org/`, which meant
deploying any other instance health-checked the demo and passed whether or not
the instance just deployed was up.

The order used to be the other way round, which meant a broken deploy was
snapshotted as the "golden" state the 02:00 reset restores to - baking the
breakage in and re-applying it nightly. Checking first makes the failure safe:
unhealthy deploy → baseline not rebased → the reset's version guard sees a stale
baseline and refuses → the demo keeps serving current code instead of being
reset into a known-bad state. Fix the app, then run
`heratio-demo-snapshot.sh` once it is healthy.

The URL was `https://heratio.theahg.co.za/` until v1.154.590. That domain is a
301 redirect and never served this docroot (`/usr/share/nginx/heratio/public` is
served by `heratio.org.conf`), so the check had been reporting a redirect rather
than confirming the app was up.

## Keeping this directory honest

`bin/check-config-drift` compares every tracked host file against its installed
counterpart, and `deploy/cron/heratio-config-drift` runs it **weekly as root**
(Monday 07:00), raising a Workbench notification if anything has diverged. It
runs as root deliberately: these scripts are mode 0750, so an unprivileged run
reports them "unreadable" and skips them.

After changing either copy, check immediately rather than waiting for Monday:

```bash
sudo ./bin/check-config-drift --diff
```

Manual equivalent, if you prefer:

```bash
for f in heratio-deploy.sh heratio-demo-reset.sh heratio-demo-snapshot.sh; do
  diff -q "deploy/sbin/$f" "/usr/local/sbin/$f" || echo "DRIFT: $f"
done
```

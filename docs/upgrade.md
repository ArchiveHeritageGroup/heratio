# Upgrading Heratio

Every Heratio release is a git tag (`vX.Y.Z`) and, for Docker, an image with the same tag. Upgrading means moving to a newer tag and letting the schema catch up. Schema changes are additive and guarded, so an upgrade adds tables and columns but never drops your data. Releases are listed at <https://github.com/ArchiveHeritageGroup/heratio/releases>; read the notes for every release between yours and the target before you start.

## 1. Back up first

Take a database dump and a copy of the uploads before any upgrade. Nothing in the upgrade deletes data, but a backup is the only way back if a step fails half-way.

```bash
mysqldump --single-transaction --routines --triggers heratio > heratio-before-upgrade.sql
tar -czf uploads-before-upgrade.tar.gz -C "$(dirname "$HERATIO_UPLOADS_PATH")" "$(basename "$HERATIO_UPLOADS_PATH")"
```

`HERATIO_UPLOADS_PATH` is in your `.env`. In Docker, dump through the MySQL container (`docker compose exec mysql mysqldump ...`) and copy the `heratio-storage` volume.

## 2. Standalone or overlay install (git)

```bash
cd /usr/share/nginx/heratio
sudo -u www-data git fetch --tags
sudo -u www-data git checkout vX.Y.Z        # the release you are moving to
sudo bin/install                            # idempotent: composer, assets, schema, seeds
sudo -u www-data php artisan migrate --force
sudo -u www-data ./bin/deploy-check         # vendor matches composer.lock, no high advisories, app boots, queue workers restart
```

`bin/install` on an existing install leaves `.env`, the admin user and the nginx vhost alone, re-runs the package schema pass and re-applies seeds without duplicating rows. Section 12 of [standalone-install-howto.md](standalone-install-howto.md#12-updating) lists exactly what it skips.

If you track `main` rather than tags, `git pull --ff-only` does the same job. The `hooks/post-merge` hook runs the migrations for you after a pull. A `git checkout` of a tag does not fire that hook, so run `migrate` yourself as shown.

An overlay install over an AtoM database upgrades the same way. Heratio only adds its own tables and columns, so AtoM data is untouched.

For a server you set up fresh, consider the release-folder mode of `deploy/sbin/heratio-deploy.sh` instead of updating the checkout in place. Each update is built in its own folder, the web server cannot change the code, a failed build or migration never reaches the live site, and `--rollback` goes back in one step. Setup is in `docs/ops/install-upgrade-runbook.md`, section B2a.

## 3. Docker

Set the version you want in `.env.docker` and restart the stack:

```bash
cd heratio
sed -i 's/^HERATIO_VERSION=.*/HERATIO_VERSION=vX.Y.Z/' .env.docker   # add the line if it is not there
docker compose --env-file .env.docker pull
docker compose --env-file .env.docker up -d
docker compose logs -f heratio
```

On every start the container runs the package schema pass and `migrate`, then rebuilds the hierarchy tables, so a new image brings the database up to date by itself. Data lives in the named volumes (`heratio-mysql`, `heratio-storage`, `heratio-es`) and survives the image swap. Pin a version rather than running `latest`, so that a restart never upgrades you by surprise.

## 4. After the upgrade

- Sign in as an administrator and open a few records, the browse page and the admin dashboard.
- If search results look stale, rebuild the index: `php artisan ahg:es-reindex`.
- The version in the page footer and in `version.json` should show the new release.

## Moving to 1.172.46 (Laravel 13)

Release 1.172.46 moves Heratio from Laravel 12 to Laravel 13. Laravel 12 gets security fixes only until 24 February 2027.

- PHP 8.3 or later is required, as before.
- `bin/install` runs `composer install`, so the new framework arrives with the update. On a checkout where you pull by hand, run `sudo -u www-data composer install --no-dev` after the pull and before `migrate`.
- If you keep local changes to `composer.json`, merge them with the new file before running Composer.
- Signed-in users stay signed in. The session and cache settings are unchanged.
- Docker images from 1.172.46 on carry Laravel 13. Nothing changes in `.env.docker`.
- If you added your own routes that switch off the CSRF check with `withoutMiddleware([VerifyCsrfToken::class])`, change them to `PreventRequestForgery::class`. Otherwise the exemption stops working.

## Moving to 2.0.0: removed switch rows

Heratio 2.0.0 removes 13 rows from the plugins page that were carried over from the old Symfony platform: `sfDrupalPlugin`, `sfWebBrowserPlugin`, `sfThumbnailPlugin`, `sfPropelPlugin`, `sfHistoryPlugin`, `sfTranslatePlugin`, `qtSwordPlugin`, `arDominionPlugin`, `arDominionB5Plugin`, `arArchivesCanadaPlugin`, `arCasPlugin`, `arOidcPlugin` and `arOaiPlugin`.

- None of them had any code behind it, so switching them on or off never changed anything. Nothing you use goes away.
- OAI-PMH is served by `ahgOaiPlugin`, which stays.
- The migration deletes the rows; their entries in the plugin audit history are kept.

## Moving to 2.0.0: what the upgrade does

Last rehearsed on 26 December 2026, from 1.182.29 to 2.0.0-alpha.22, on a fresh copy of the development database (1,360 tables, about 9,600 descriptions). `php artisan migrate --force` ran 21 migrations in about 5 seconds: 17 from 2.0 and 4 from 1.182.x that this copy had not yet run. It added 26 tables, 11 settings and 127 dropdown values, and removed the 13 switch rows above. Descriptions, people, files, terms and the audit trail were unchanged, with the same counts and table checksums before and after. Running it a second time did nothing. The public pages and 17 admin pages, including the new 2.0 screens, loaded for a signed-in administrator.

The same day it was rehearsed on a fresh copy of the production database (1.182.29, 1,335 tables, about 900 descriptions and 260,000 audit entries): 17 migrations in under 9 seconds, adding 24 tables, 11 settings and 100 dropdown values, and removing the 13 switch rows. Records, people, files, terms and the audit trail were unchanged, a second run did nothing, and the public pages, records and the same 17 admin pages loaded.

After the upgrade, three new features need a step before they do anything:

- Cited answers in the chatbot: run `php artisan ahg:chatbot-passages` to build the text passages. Run it again after adding OCR or transcripts; there is no scheduled job for it yet. It needs the AI gateway.
- OCFL import: objects to import go in the `ocfl-inbox` folder under the storage path (or the folder set in `OCFL_IMPORT_INBOX`), or use `php artisan ocfl:import <path>`.
- Per-page classification: check the three settings under Admin > AI > Configuration.

## Going back

Restore the database dump and uploads you took in step 1, then check out the previous tag (or set the previous image tag) and run step 2 or 3 again. Running an older release over a newer schema without restoring is not supported.

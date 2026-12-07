> Heratio Help Center article. Category: Installation.

# Deploying updates and rolling back

How an installed Heratio moves to a new release, what protects you when something goes wrong, and how to go back. Written for the person who runs the server.

---

## Two ways to deploy

Heratio ships one deploy script, `deploy/sbin/heratio-deploy.sh` (usually installed as `/usr/local/sbin/heratio-deploy.sh`). It works in one of two modes, and it decides which by looking at the install:

| Mode | When it is used | How it updates |
|---|---|---|
| **In-place** | The install is a normal git checkout (the long-standing setup) | Pulls the new code into the live folder, builds, migrates |
| **Release folders** | The install has a `releases/` folder and a `current` link | Builds each release in a new folder and switches to it only when everything worked |

Existing installs keep working exactly as before. The release-folder mode is opt-in, and it is the better choice for a new server:

- The web server can only write to `storage/` and `bootstrap/cache`. It cannot change the application code or its git history, so an attacker who gets into a PHP worker cannot plant changes that survive the next update.
- A failed build or failed database migration stops the deploy **before** the site switches, so live code and database are never left half-updated.
- Going back is one command.

Before any deploy, check what the script will touch. This changes nothing:

```bash
sudo heratio-deploy.sh --app=/path/to/install --check
```

---

## A deploy in release-folder mode

```bash
sudo heratio-deploy.sh --app=/srv/heratio
```

In order, it:

1. Refuses to start if Node is too old for the asset build (Node 20.19 or newer on 20.x, or 22.12 or newer).
2. Fetches the code and builds it in a new folder under `releases/`, installing only production PHP packages (`composer install --no-dev`) and building the assets with `npm ci`. If anything fails here, the new folder is removed and the site is not touched.
3. Takes a database snapshot and checks it is complete.
4. Puts the site into maintenance mode and runs the database migrations.
5. Switches the site to the new release in one step, restarts php-fpm and the queue workers, and ends maintenance mode.
6. Keeps the last five releases and removes older ones.

If the migration fails, the site stays on the old release **and stays in maintenance mode**, because the database may be part-way through the change. The script prints the exact commands to restore the snapshot and bring the site back. Fix the cause and run the deploy again, or restore.

Setting up release-folder mode on a new server is covered step by step in `docs/ops/install-upgrade-runbook.md`, section B2a.

---

## Rolling back

```bash
sudo heratio-deploy.sh --app=/srv/heratio --list        # every release, the live one marked
sudo heratio-deploy.sh --app=/srv/heratio --rollback    # back to the previous good release
```

A rollback changes the code only. The database is left as it is, because schema changes are additive and older code normally runs on the newer schema. If it does not, the rollback output shows the snapshot taken just before the newer release was deployed and the commands to restore it. Restoring discards everything saved since that deploy, so the script never does it for you.

A release whose migration failed is marked `FAILED` in the list and is never picked by `--rollback`.

In-place installs roll back by checking out the previous tag and rebuilding; see Part D of the runbook.

---

## Passwords during installation

The installer never takes a password on the command line, where other users on the server could read it. Give the admin password on standard input:

```bash
read -rsp 'Admin password: ' PW; echo
printf '%s\n' "$PW" | sudo bin/install --domain=archive.example.org --admin-email=admin@archive.example.org --admin-password-stdin
unset PW
```

Database and search-server passwords go in the `HERATIO_DB_PASS` and `HERATIO_ES_PASS` environment variables. If you do not give an admin password, the installer makes one and saves it in a file only root can read, and tells you where. It does not print it.

---

## Related articles

- [Install Heratio & onboard an existing AtoM database](/help/article/install-and-atom-db-onboarding)
- [Backup & restore](/help/article/backup-restore-user-guide)

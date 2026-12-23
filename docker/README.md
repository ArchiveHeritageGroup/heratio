# Heratio - Docker test stack

A self-contained way to bring up Heratio for testing, on any host with
Docker installed. Three services come up via Compose:

| service | image | role |
|---|---|---|
| `heratio` | built from `docker/Dockerfile` | PHP 8.3 + nginx + Heratio app, supervised |
| `mysql`   | `mysql:8.0` | persistent MySQL 8, utf8mb4, native auth |
| `opensearch` | `opensearchproject/opensearch:3.4.0` | single-node, private network only, security plugin off |

Cantaloupe (IIIF) and Ollama (AI) are intentionally **not** included - those
are remote-only on production, and not needed to test the app itself.

## Quick start

```bash
cd /usr/share/nginx/heratio
cp docker/.env.docker.example docker/.env.docker
# edit docker/.env.docker - replace the three CHANGEME_ passwords (admin, DB, DB root)

docker compose -f docker/docker-compose.yml --env-file docker/.env.docker up -d --build
docker compose -f docker/docker-compose.yml logs -f heratio
```

First boot runs `docker/init.sh` which:
1. Generates `.env` from the compose env-vars and runs `artisan key:generate`
2. Loads `database/core/*.sql` (~995 tables)
3. Runs `heratio:install-bootstrap --pass=1` then `--pass=2`
4. Loads `database/seeds/*.sql`
5. Creates an admin user
6. Drops + recreates the `heratio_*` Elasticsearch indices

Before any of that it checks the settings it puts into SQL and `.env`: `DB_HOST`,
`DB_PORT`, `DB_USERNAME`, `DB_DATABASE` and `ADMIN_EMAIL` may only hold the characters
those values normally use, and no password may contain a line break. A bad value stops
the container with a message naming the setting (never its value). The DB password
reaches `mysql` through a private option file, not the command line, and passwords with
spaces, `#` or quotes are written to `.env` correctly quoted. A DB password may not
contain both a single and a double quote.

A marker at `/var/lib/heratio-state/.heratio-installed` makes subsequent boots skip the
schema/seed work - they only re-run pass-2 (idempotent) and check the search index.

A restart never deletes or rebuilds an existing index. The index is created only
when a running search server reports it missing (HTTP 404). If search is down or
still recovering, startup waits (about two minutes at most), logs
`search server answered ... - index left untouched`, and the site starts without
search. Startup does not walk the mounted uploads or the file cache, so a large
NAS or cache does not delay it. Artisan runs as `www-data` during startup.

`.env` (with `APP_KEY`) and that marker live on the `heratio-state` volume, so a
rebuild or recreate keeps them. If the marker is ever missing, init checks the
database first and refuses to load the core schema over an existing install.

**Upgrading a stack created before the `heratio-state` volume existed:** its
`.env` lives only inside the old container. Copy it into the volume before
recreating, or the new container generates a new `APP_KEY` (sessions and any
encrypted values are lost; the database itself is protected by the guard):

```bash
docker cp heratio-app:/var/www/heratio/.env ./heratio.env
docker compose -f docker/docker-compose.yml --env-file docker/.env.docker build heratio
# seed the state volume with the existing .env before the new container first boots
docker compose -f docker/docker-compose.yml --env-file docker/.env.docker run --rm --no-deps \
  --entrypoint sh -v "$PWD/heratio.env:/tmp/heratio.env:ro" heratio \
  -c 'cp /tmp/heratio.env /var/lib/heratio-state/.env && chmod 600 /var/lib/heratio-state/.env'
docker compose -f docker/docker-compose.yml --env-file docker/.env.docker up -d --no-deps heratio
rm ./heratio.env
```

**Staff-only files** (photos and reports from the ConAss condition sync,
generated finding aids, and the install's signing key in `storage/private/keys`)
live on their own `heratio-private` volume at `storage/private`, so a rebuild
keeps them. Before 1.172.7 the signing key sat inside the container, so each
rebuild made a new one. Since 1.172.9 signing keys are no longer copied into
the image, and the first start makes a key on the private volume if none is
there; from then on it stays. Old public keys stay in the database, so older
receipts still check. To keep your current key id when rebuilding from an older
version, copy the key pair out of the running container onto the private volume
first: `docker compose exec heratio sh -c 'mkdir -p storage/private/keys && cp -p
storage/keys/inference-signing.* storage/private/keys/ && chown -R www-data
storage/private/keys'`, then rebuild. It is not the uploads volume, which
the web server serves. A stack made before this volume existed kept those files
inside the container, and recreating it loses them. Copy them out first, then
back in once the new container is up:

```bash
docker cp heratio-app:/var/www/heratio/storage/app/finding-aids ./finding-aids 2>/dev/null
docker cp heratio-app:/var/www/heratio/storage/app/condition-sync ./condition-sync 2>/dev/null
docker compose -f docker/docker-compose.yml --env-file docker/.env.docker up -d --build heratio
for d in finding-aids condition-sync; do [ -d "./$d" ] && docker cp "./$d/." "heratio-app:/var/www/heratio/storage/private/$d/"; done
docker exec heratio-app chown -R www-data:www-data /var/www/heratio/storage/private
```

ConAss condition sync records point at their files by full path. If any were
synced before the move, send them again from ConAss (resending only updates).

Once healthy, point your browser at `http://<host>:8088/` and log in with the
admin credentials from `.env.docker`.

The container's nginx serves uploaded files (images and their thumbnails) from
the storage volume at `/uploads/`. Each request is first checked by Heratio:
files of draft or restricted records, and working folders that share the
volume, are refused. Installs from v1.167.15 to v1.167.49 did not have this
check: rebuild the image to get it. If your pages use files from a folder of
your own below `/uploads/` (a logo or landing image folder, for example), name
it in `HERATIO_PUBLIC_UPLOAD_FOLDERS` in `docker/.env.docker`, not in the app's
`.env`: the compose file passes this setting to the container and overrides
`.env`. Then recreate the app container:

    docker compose -f docker/docker-compose.yml --env-file docker/.env.docker up -d heratio

Until you do, visitors get 403 for files in that folder.

The container's nginx also serves the theme's CSS and JS from
`public/vendor/`. On every boot `init.sh` gives the web server write access to
`public/css` and `public/vendor/ahg-theme-b5/css`, so saving Admin > Settings >
Themes can regenerate the theme CSS. Before v1.167.15, images and the theme
did not load in the Docker stack. Before v1.167.16, saving Themes reported that
the generated CSS could not be written.

Behind an HTTPS reverse proxy, have the proxy send `X-Forwarded-Proto https`
(and set `APP_URL` to the https address). The container passes that header on
to PHP, so search boxes and other forms submit to https. Before v1.167.17 they
submitted to http and browsers blocked or warned about the search.

The image includes `docs/help/`, and the first boot loads it into the in-app
Help Center (`ahg:help-ingest-all`). Before v1.167.27 the image left all of
`docs/` out, so `/help` on a Docker install was empty. On an existing install,
rebuild the image and run
`docker exec -u www-data heratio-app php artisan ahg:help-ingest-all`.

## Reset

```bash
docker compose -f docker/docker-compose.yml down -v
```

`-v` drops the volumes - MySQL, ES, uploads, backups all wiped. Next `up`
starts from scratch.

## Inspect a running container

```bash
# shell in the app container
docker exec -it heratio-app bash

# tail the install log
docker exec -it heratio-app tail -f /var/www/heratio/storage/logs/laravel.log

# run a one-off artisan command
docker exec -it heratio-app php artisan tinker
```

## Running on a libvirt VM

```bash
# from the libvirt host (e.g. .112)
sudo bin/heratio-vm.sh   # provisions an Ubuntu 24.04 VM, installs Docker,
                         # clones this repo, runs the stack
```

See `bin/heratio-vm.sh` for the cloud-init / virt-install plumbing.

## 3D model pictures (Blender)

The image includes Blender 4.2 LTS (official build, checksum-verified), so 3D
models (`.glb`, `.gltf`, `.obj`, `.stl`, `.ply`) get a rendered picture: on
upload, and with `php artisan ahg:3d-derivatives` for models uploaded earlier.
The container has no screen, so `/usr/local/bin/blender` runs Blender inside a
virtual one (Xvfb) with software OpenGL; one picture takes about half a minute
of CPU. Images built before v1.182.3 had no Blender, and every 3D render failed.
Blender adds about 1.3 GB. To leave it out, build with
`--build-arg INSTALL_BLENDER=0`; 3D items then show a grey picture icon.

Blender publishes this build for x86-64 only, so the arm64 image (for example on
Apple Silicon) has no Blender and shows the grey picture icon for 3D items.
The arm64 images of v1.182.3 included an x86-64 Blender that could not run there.

## What's NOT inside the container

These stay external on purpose:

- **Cantaloupe** (IIIF deep-zoom for TIFF/JP2). Heratio's `ahg-iiif-viewer.js`
  auto-detects TIFF/JP2 and routes to a Cantaloupe instance - point it via
  the `iiif_base_url` setting in the Dropdown Manager.
- **Ollama / vLLM** (AI services - HTR, NER, condition scan). Per project
  policy, AI is remote-only. Set `voice_local_llm_url` to your GPU host.
- **Queue worker.** Heratio does not need one today; the supervisor config
  has a stub if you add queued jobs.

Scheduled jobs run inside the container: supervisor starts the Laravel
scheduler (`artisan schedule:work`) as `www-data`, which runs `ahg:cron-run`
and every other scheduled task each minute. Images built before v1.167.36 had
no scheduler, so no scheduled job (search index updates, fixity checks,
watched folders, notices) ever ran; rebuild the image to pick it up. Check it
with `docker compose exec heratio supervisorctl status scheduler`.
- **TLS termination.** The container speaks plain HTTP on port 80. Front
  it with the host's nginx (or Traefik) for HTTPS.

## Caveats

- Build is large (~1.5 GB image) because Heratio pulls ~94 packages via
  composer. Trade-off: a fully self-contained image with no dependency on
  the host's PHP / node setup.
- ES 8 requires `vm.max_map_count >= 262144` on the host kernel. If ES
  refuses to start, run: `sudo sysctl -w vm.max_map_count=262144` (and add
  to `/etc/sysctl.conf` for persistence).
- First boot takes a while - ~3 min for the schema + seed pass.

## Install ping

`install-heratio.sh` can tell AHG that an install happened, so we can count real
installs (the GHCR download total mostly counts our own build pipeline). It is
**opt-in**: on a first install the installer asks, and the default is No.

If you answer yes, after the stack has started it sends one POST to
`https://heratio.org/api/v1/install-ping` with exactly these fields:

| Field | Example | Notes |
|---|---|---|
| `install_id` | `feaf92c6-...` | A random UUID, kept in `.env.docker` as `HERATIO_INSTALL_ID` so a reinstall in the same folder is not counted twice |
| `version` | `1.164.41` | Read from the running image |
| `arch` | `x86_64` | `uname -m` |
| `source` | `installer` | |

Nothing else is sent: no hostname, domain, admin email, organisation or data.
The server stores those four fields and the first and last time seen, and does
not store your IP address. The question is skipped (no ping) when there is no
terminal, when `CI` is set, or with `HERATIO_NO_PING=1`. The request gives up
after 5 seconds and never affects the install. `HERATIO_PING_URL` points it
elsewhere.

## AI / model policy (load-bearing - read before changing the build)

Heratio is an **AI client, never a host**. The published image at
`ghcr.io/archiveheritagegroup/heratio` is fully public and contains
**zero model weights, zero AI runtimes, zero GPU dependencies**. AI
features (HTR, NER, condition scan, semantic search, voice transcription)
work by HTTP-calling a separate Ollama / vLLM / TGI host you run
yourself. Configure the endpoints in Heratio's Settings dashboard
(`voice_local_llm_url`, etc.) after first login.

This contract is enforced in three places:

1. `.dockerignore` rejects `*.safetensors`, `*.gguf`, `*.ggml`,
   `*.bin`, `*.pt`, `*.pth`, `*.onnx`, `*.h5`, `*.ckpt`, `*.tflite`,
   plus `**/models/`, `**/checkpoints/`,
   `**/.cache/{huggingface,torch,whisper,ollama}/`, and known runtime
   trees (`**/{ollama,llama.cpp,whisper.cpp,transformers_cache}/`).
2. The `Dockerfile` runs a `find` over the build context inside the
   image and **fails the build** if any of those globs match. There is
   no flag to override - if the assertion trips, fix `.dockerignore`.
3. Every published image carries OCI labels
   `io.heratio.ai-bundled=false` and
   `io.heratio.ai-model-policy=remote-only` so the policy is visible
   from a registry scan without pulling.

Do not relax any of these. If a future feature ever needs a local model,
publish that as a *separate* image / sidecar service - never bake it
into Heratio's main image.

## Publishing the image to ghcr.io (operator notes)

A `v*` git tag (i.e. anything `bin/release` produces) triggers
`.github/workflows/docker-publish.yml`, which builds a multi-arch
(amd64 + arm64) image and pushes three tags to GitHub Container
Registry: `vX.Y.Z`, `X.Y`, and `latest`. No extra secret is needed -
the workflow uses `GITHUB_TOKEN` to authenticate against ghcr.io.

### When a tag has no image

The arm64 half builds under emulation and takes most of the time: 30 to 44
minutes per build in December 2026. Until v1.182.4 the job stopped at 45
minutes, and the runs for v1.180.1, v1.180.2, v1.182.0 and v1.182.1 show as
cancelled for that reason only, with nothing failing. Those tags have no image
of their own; `latest` and `X.Y` moved on with the next tag that built. The
limit is now 90 minutes. To build a missing tag, run the workflow by hand from
the Actions tab with that tag as `ref` (it is then published under a
`branch-` name, not as `vX.Y.Z`).

v1.182.4 also has no image, for a different reason: the redis PHP extension
was not pinned, and redis 6.4.0 fails to build in this image. From v1.182.5
the Dockerfile pins redis 6.3.0; raise the pin only after a test build.

The Heratio Test Suite is different: it cancels a run on `main` when a newer
push arrives (`cancel-in-progress`), so a quick run of releases shows
cancelled runs that were replaced by the run for the newer commit. Check
that the newest run passed.

### One-time setup: flip the package to public

GHCR creates the package on the first push and **inherits the org's
default visibility, which is Private**. Until you flip it, anonymous
clients will hit `denied: requires authentication` when running
`install-heratio.sh`. You only do this **once per package, ever**:

1. After the first tag push completes successfully, open
   <https://github.com/orgs/ArchiveHeritageGroup/packages>.
2. Click the `heratio` package (only appears after the first push).
3. Right side -> **Package settings**.
4. Scroll to **Danger Zone** -> **Change visibility** -> **Public**.
5. Confirm by typing the package name.

From that moment on the image is anonymously pullable forever, and
every subsequent tag push updates the same package without changing
its visibility.

### Verifying the image is public

```bash
# from any machine NOT logged in to ghcr.io
docker logout ghcr.io
docker pull ghcr.io/archiveheritagegroup/heratio:latest
# should succeed with no auth prompts

# or via the registry HTTP API (no Authorization header)
curl -fI https://ghcr.io/v2/archiveheritagegroup/heratio/manifests/latest
# 200 OK = public; 401 = still private
```

### Verifying the image is AI-free

The OCI labels can be inspected without pulling:

```bash
docker buildx imagetools inspect ghcr.io/archiveheritagegroup/heratio:latest \
    --format '{{json .Manifest}}' | jq '.annotations,.config.Labels'
# should include:
#   "io.heratio.ai-bundled": "false"
#   "io.heratio.ai-model-policy": "remote-only"
```

If those labels are missing or different, the build pipeline has been
altered and the image should not be considered safe to ship as the
canonical Heratio image.

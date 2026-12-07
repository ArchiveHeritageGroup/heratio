#!/bin/bash
# Heratio first-boot bootstrap inside the container. Idempotent - safe to
# run on every restart. Mirrors bin/install stages 4-13 but skipped where
# the compose stack already provides the prerequisite (we don't manage MySQL
# or nginx here, those run in their own services / via supervisord).
#
# Stages run:
#   4.  .env + APP_KEY        (only on first boot, when .env is absent)
#  6-7. core schema + plugin install.sql passes
#   8.  seeds (taxonomies, settings, menus, ACL, static pages, eras)
#   9.  admin user
#  11.  Elasticsearch index create / clone
#
# A marker file signals "schema already loaded"; subsequent boots only run
# plugin-install pass-2 (idempotent) + ES check.
#
# The marker and .env (APP_KEY) live in $STATE_DIR, a volume, because the
# container filesystem is replaced on every rebuild/recreate. When both lived
# only in the container, a recreate reloaded database/core/*.sql (1,100+ DROP
# TABLE statements) over live data and generated a new APP_KEY.

set -uo pipefail
cd /var/www/heratio || exit 1

STATE_DIR=${HERATIO_STATE_DIR:-/var/lib/heratio-state}
MARKER=$STATE_DIR/.heratio-installed
mkdir -p "$STATE_DIR"

# Restore the persisted .env (and its APP_KEY) into a fresh container.
if [ ! -f .env ] && [ -f "$STATE_DIR/.env" ]; then
    cp "$STATE_DIR/.env" .env
    echo "[init] restored .env from $STATE_DIR"
fi

# A published default is not a password. The example ships CHANGEME_ placeholders
# so a copy-paste deploy cannot silently run on credentials that are in the public
# repo; refuse to boot rather than come up reachable with known values.
# DB_ROOT_PASSWORD is not checked here: only the MySQL container receives it,
# and both compose files refuse to start without it (H07: checking it here
# stopped every Docker install at first boot).
for _v in DB_PASSWORD ADMIN_PASSWORD; do
    case "${!_v:-}" in
        CHANGEME_*|"")
            echo "[init] FATAL: $_v is unset or still the placeholder from .env.docker.example." >&2
            echo "[init] Edit docker/.env.docker and set a real value before starting the stack." >&2
            exit 1
            ;;
    esac
done


# Values that end up in SQL, an option file or .env are checked here, so a
# stray quote or line break in the compose environment cannot change what
# those statements do. The messages name the variable, never its value.
check() {
    [[ "${!1:-$2}" =~ $3 ]] && return 0
    echo "[init] FATAL: $1 has characters that are not allowed here." >&2
    exit 1
}
check DB_HOST     mysql             '^[A-Za-z0-9_.:-]+$'
check DB_PORT     3306              '^[0-9]{1,5}$'
check DB_USERNAME heratio           '^[A-Za-z0-9_.-]{1,32}$'
check DB_DATABASE heratio           '^[A-Za-z0-9_]{1,64}$'
check ADMIN_EMAIL admin@heratio.test '^[A-Za-z0-9._%+-]+@[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?$'
for _v in DB_PASSWORD ADMIN_PASSWORD AHG_CENTRAL_API_KEY; do
    case "${!_v:-}" in
        *$'\n'*|*$'\r'*) echo "[init] FATAL: $_v must not contain a line break." >&2; exit 1 ;;
    esac
done

# mysql reads its login from a private 0600 option file, never -p<password>:
# a password on the command line is readable from the process list by anything
# else in the container (and by `docker top` on the host). Option-file values
# may be quoted, and backslash escapes apply inside the quotes.
MYSQL_CNF=$(mktemp)
trap 'rm -f "$MYSQL_CNF"' EXIT
_pw=${DB_PASSWORD:-heratio-test}; _pw=${_pw//\\/\\\\}; _q='"'
if [[ "$_pw" == *'"'* ]]; then
    if [[ "$_pw" == *"'"* ]]; then
        echo "[init] FATAL: DB_PASSWORD cannot contain both ' and \" (MySQL option-file limit)." >&2
        exit 1
    fi
    _q="'"
fi
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword=%s%s%s\n' \
    "${DB_HOST:-mysql}" "${DB_PORT:-3306}" "${DB_USERNAME:-heratio}" "$_q" "$_pw" "$_q" > "$MYSQL_CNF"
unset _pw _q

mysql_run() {
    mysql --defaults-extra-file="$MYSQL_CNF" --protocol=TCP \
          "${DB_DATABASE:-heratio}" "$@"
}

# .env values are written quoted when needed, so a password with spaces, '#',
# quotes or '$' is stored exactly (Laravel's dotenv reads single quotes
# literally; inside double quotes it unescapes \\ \" and \$).
env_quote() {
    local v="$1"
    if [[ "$v" =~ ^[A-Za-z0-9_./:@+,=-]*$ ]]; then printf '%s' "$v"
    elif [[ "$v" != *"'"* ]]; then printf "'%s'" "$v"
    else v="${v//\\/\\\\}"; v="${v//\"/\\\"}"; v="${v//\$/\\\$}"; printf '"%s"' "$v"; fi
}

# Hand writable paths to www-data, touching only entries that are not already
# theirs. -xdev keeps out of the mounted uploads/backups (a NAS can hold millions
# of files) and storage/framework/cache/data is left to the background pass at the
# end: chown -R over both kept one site on 502 for half an hour (30 Nov 2026).
own_writable() {
    find storage bootstrap/cache public/css public/vendor/ahg-theme-b5/css -xdev \
         -path storage/framework/cache/data -prune -o \
         ! -user www-data -exec chown -h www-data:www-data {} + 2>/dev/null || true
}

# Artisan runs as the php-fpm user, so it cannot leave root-owned cache, view or
# log files behind that php-fpm then fails to write (H07).
artisan() { gosu www-data php artisan "$@"; }

mkdir -p "${HERATIO_STORAGE_PATH:-storage/uploads}" \
         "${HERATIO_BACKUPS_PATH:-storage/backups}" \
         storage/framework/{sessions,views,cache,testing} \
         storage/logs storage/app/public \
         bootstrap/cache
own_writable
# Staff-only folders (ConAss photos and reports, finding aids, loan documents, signing key). On Docker they
# sit on their own volume, which own_writable does not enter (-xdev), so hand
# them to www-data here.
for d in "${HERATIO_CONDITION_SYNC_PATH:-storage/app/condition-sync}" "${HERATIO_FINDING_AIDS_PATH:-storage/app/finding-aids}" "${HERATIO_LOAN_DOCUMENTS_PATH:-storage/app/loan-documents}" "${HERATIO_KEYS_PATH:-storage/keys}"; do
    mkdir -p "$d" && chown www-data:www-data "$d" "$(dirname "$d")"
done
# A key pair left in storage/keys by a build from before 1.172.7 moves to the
# private folder on first start, so the install keeps its key id. A known
# compromised key is still refused and replaced by the app.
KEYS_DIR="${HERATIO_KEYS_PATH:-storage/keys}"
if [ "$KEYS_DIR" != "storage/keys" ] && [ -f storage/keys/inference-signing.sk ] && [ ! -e "$KEYS_DIR/inference-signing.sk" ]; then
    echo "[init] moving the signing key into $KEYS_DIR"
    mv storage/keys/inference-signing.sk "$KEYS_DIR/" && chmod 0640 "$KEYS_DIR/inference-signing.sk"
    [ -f storage/keys/inference-signing.pk ] && mv storage/keys/inference-signing.pk "$KEYS_DIR/"
    chown www-data:www-data "$KEYS_DIR"/inference-signing.*
fi

# ─── Stage 4: .env ────────────────────────────────────────────────────────────
if [ ! -f .env ]; then
    echo "[init] generating .env from compose env-vars"
    # Private from the first byte: it holds the DB password.
    ( umask 077; : > .env )
    cat > .env <<EOF
APP_NAME="Heratio"
APP_ENV=${APP_ENV:-local}
APP_KEY=
APP_DEBUG=${APP_DEBUG:-true}
APP_URL=${APP_URL:-http://localhost:8088}
FORCE_ROOT_URL=${FORCE_ROOT_URL:-true}
APP_LOCALE=en
APP_FALLBACK_LOCALE=en

DB_CONNECTION=${DB_CONNECTION:-mysql}
DB_HOST=${DB_HOST:-mysql}
DB_PORT=${DB_PORT:-3306}
DB_DATABASE=${DB_DATABASE:-heratio}
DB_USERNAME=${DB_USERNAME:-heratio}
DB_PASSWORD=$(env_quote "${DB_PASSWORD:-heratio-test}")

SESSION_DRIVER=${SESSION_DRIVER:-file}
CACHE_STORE=${CACHE_STORE:-file}
QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync}

ELASTICSEARCH_HOST=${ELASTICSEARCH_HOST:-http://opensearch:9200}
ELASTICSEARCH_PREFIX=${ELASTICSEARCH_PREFIX:-heratio_}

HERATIO_STORAGE_PATH=${HERATIO_STORAGE_PATH:-/var/www/heratio/storage/uploads}
HERATIO_UPLOADS_PATH=${HERATIO_UPLOADS_PATH:-/var/www/heratio/storage/uploads}
HERATIO_BACKUPS_PATH=${HERATIO_BACKUPS_PATH:-/var/www/heratio/storage/backups}

AHG_CENTRAL_API_URL=${AHG_CENTRAL_API_URL:-https://central.theahg.co.za/api/v1}
AHG_CENTRAL_API_KEY=$(env_quote "${AHG_CENTRAL_API_KEY:-}")
EOF
    chown www-data .env
    artisan key:generate --force --no-interaction
fi
chown root:www-data .env && chmod 640 .env   # the restored copy is 0600 root
# Persist .env on first boot, and for containers that predate $STATE_DIR.
if [ ! -f "$STATE_DIR/.env" ]; then
    cp .env "$STATE_DIR/.env" && chmod 600 "$STATE_DIR/.env"
fi


# ─── Stage 6-7: schema (only first boot) ─────────────────────────────────────
# Fail closed: never load the core schema over a database that already holds a
# Heratio install, even with the marker missing. A lost marker must not cost data.
if [ ! -f "$MARKER" ]; then
    if ! EXISTING=$(mysql_run -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'information_object'" 2>/tmp/db-check.err); then
        echo "[init] FATAL: cannot check the database for an existing install; refusing to load the schema." >&2
        cat /tmp/db-check.err >&2
        exit 1
    fi
    if [ "$EXISTING" != "0" ]; then
        echo "[init] WARNING: marker missing but ${DB_DATABASE:-heratio} already has Heratio tables - NOT loading the core schema."
        echo "[init] Writing the marker. If this really is a new install, drop the database first."
        touch "$MARKER"
    fi
fi

if [ ! -f "$MARKER" ]; then
    echo "[init] loading core schema"
    for sql in database/core/*.sql; do
        [ -f "$sql" ] || continue
        echo "[init]   $sql"
        # --force so one bad statement (e.g. a type-drifted FK in the dump)
        # never aborts the whole schema load; errors go to a file (not a pipe
        # to head, which can SIGPIPE-kill mysql mid-load) and are summarised.
        mysql_run --force < "$sql" 2> /tmp/sql-load.err || true
        grep -iE "^ERROR" /tmp/sql-load.err | head -5 || true
    done

    echo "[init] running heratio:install-bootstrap pass 1"
    artisan heratio:install-bootstrap --pass=1 --no-interaction 2>&1 | tail -5 || true

    echo "[init] running heratio:install-bootstrap pass 2"
    artisan heratio:install-bootstrap --pass=2 --no-interaction 2>&1 | tail -5 || true

    # ── Stage 8: seeds ───────────────────────────────────────────────────────
    echo "[init] loading seeds"
    for sql in database/seeds/*.sql; do
        [ -f "$sql" ] || continue
        echo "[init]   $sql"
        mysql_run --force < "$sql" 2> /tmp/sql-load.err || true
        grep -iE "^ERROR" /tmp/sql-load.err | head -3 || true
    done

    # ── Stage 9: admin user ──────────────────────────────────────────────────
    echo "[init] creating admin user (${ADMIN_EMAIL:-admin@heratio.test})"
    # Same scheme as bin/install: auth verifies password_verify(sha1(salt .
    # password), password_hash), so a bcrypt of the bare password with an empty
    # salt could never sign in (H07).
    # The password reaches PHP only through the environment, never pasted into
    # the code. ADMIN_EMAIL was checked above (no quotes possible), and SALT and
    # HASH are checked here, so nothing in the SQL below comes from free text.
    SALT=$(php -r 'echo bin2hex(random_bytes(16));')
    HASH=$(SALT="$SALT" php -r 'echo password_hash(sha1(getenv("SALT").getenv("ADMIN_PASSWORD")), PASSWORD_BCRYPT);')
    if ! [[ "$SALT" =~ ^[0-9a-f]{32}$ && "$HASH" =~ ^\$2y\$[0-9]{2}\$[./A-Za-z0-9]{53}$ ]]; then
        echo "[init] FATAL: could not hash the admin password." >&2
        exit 1
    fi
    mysql_run <<SQL 2>/dev/null
INSERT INTO object (class_name, created_at, updated_at, serial_number)
VALUES ('QubitUser', NOW(), NOW(), 0);
SET @uid = LAST_INSERT_ID();
INSERT INTO actor (id, source_culture, description_status_id, description_detail_id, description_identifier)
VALUES (@uid, 'en', NULL, NULL, NULL);
INSERT INTO actor_i18n (id, culture, authorized_form_of_name)
VALUES (@uid, 'en', 'Administrator');
INSERT INTO \`user\` (id, username, email, password_hash, salt, active)
VALUES (@uid, 'admin', '${ADMIN_EMAIL:-admin@heratio.test}', '${HASH}', '${SALT}', 1);
-- /user/list and /user/{slug} inner-join the slug table; without a slug row
-- the admin is invisible in the UI even though it can log in.
INSERT INTO slug (object_id, slug) VALUES (@uid, 'admin');
-- Administrator group (100), as bin/install grants; without it every admin page is refused.
INSERT INTO acl_user_group (user_id, group_id, serial_number) VALUES (@uid, 100, 0);
SQL

    touch "$MARKER"
    echo "[init] schema loaded - marker written to $MARKER"
else
    echo "[init] schema already loaded (marker present) - running pass-2 only"
    artisan heratio:install-bootstrap --pass=2 --no-interaction 2>&1 | tail -3 || true
fi

# heratio#1547: migrations (migration-only schema, idempotent) and the
# hierarchy closure tables, as bin/install Stage 9b does. Without them the
# container ran a schema no other install has.
echo "[init] running migrations"
artisan migrate --force --no-interaction 2>&1 | tail -3 || true
# Help Center: articles are read from docs/help/ into the database. Every
# release ships new help, so re-ingest whenever the version changes (and on
# first install), not only at install - otherwise an updated container keeps
# the first install's help (Jan Smuts VM, 4 Dec 2026). Upsert by slug.
HELP_MARK=$STATE_DIR/.help-version
APP_VERSION=$(grep -m1 '"version"' version.json 2>/dev/null | tr -dc '0-9.')
if [ "$(cat "$HELP_MARK" 2>/dev/null)" != "$APP_VERSION" ]; then
    echo "[init] ingesting help articles from docs/help/ (version ${APP_VERSION:-unknown})"
    if artisan ahg:help-ingest-all --no-interaction 2>&1 | tail -2; then
        echo "$APP_VERSION" > "$HELP_MARK"
    fi
fi
echo "[init] building closure tables"
artisan ahg:build-closure --all 2>&1 | tail -3 || true
# heratio#1598: write fuseki_sync_enabled only when missing - on if Fuseki
# answers, off if not - so a stack without Fuseki does not fail nightly RiC jobs.
artisan ahg:ric:fuseki-sync-default --no-interaction 2>&1 | tail -1 || true

# ─── Stage 11: Elasticsearch indices ─────────────────────────────────────────
# Only a 404 from a running server means "index missing". Anything else (no answer,
# 503 while it recovers, 401) is left alone: treating it as missing would rebuild a
# live index. No --drop here, ever: es-reindex creates a missing index without it.
if [ -n "${ELASTICSEARCH_HOST:-}" ]; then
    ES_INDEX="$ELASTICSEARCH_HOST/${ELASTICSEARCH_PREFIX:-heratio_}qubitinformationobject"
    for _i in $(seq 1 "${ES_CHECK_TRIES:-12}"); do
        ES_CODE=$(curl -s -m 10 -o /dev/null -w '%{http_code}' "$ES_INDEX" 2>/dev/null) || ES_CODE=000
        case "$ES_CODE" in 200|404) break ;; esac
        sleep "${ES_CHECK_DELAY:-5}"
    done
    case "$ES_CODE" in
        200) echo "[init] ES indices present" ;;
        404)
            echo "[init] creating ES indices"
            artisan ahg:es-reindex --no-interaction 2>&1 | tail -3 || \
                echo "[init] ES create failed - try manually: php artisan ahg:es-reindex"
            ;;
        *)  echo "[init] WARNING: search server answered $ES_CODE - index left untouched." ;;
    esac
fi

# Make the signing key now rather than at the first signed AI call, so the
# published public key matches the key on disk from the first start.
artisan ai-compliance:install-key --no-interaction 2>&1 | tail -1 || true
# A root "docker exec ... php artisan" can leave the key folder or files owned
# by root, which the web server then cannot read. Hand them back every start.
chown -R www-data:www-data "$KEYS_DIR" 2>/dev/null || true
chmod 0750 "$KEYS_DIR" 2>/dev/null || true
[ -f "$KEYS_DIR/inference-signing.sk" ] && chmod 0640 "$KEYS_DIR/inference-signing.sk"

# ─── Laravel cache warming ───────────────────────────────────────────────────
artisan config:cache  --no-interaction 2>/dev/null || true
artisan route:cache   --no-interaction 2>/dev/null || true
artisan view:cache    --no-interaction 2>/dev/null || true

own_writable
# Cache entries left by older versions that ran artisan as root. In the background:
# this tree can be very large and the site must not wait for it.
( find storage/framework/cache/data ! -user www-data -exec chown -h www-data:www-data {} + >/dev/null 2>&1 || true ) &

echo "[init] === Heratio bootstrap complete ==="

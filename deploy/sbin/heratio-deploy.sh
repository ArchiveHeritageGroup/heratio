#!/bin/bash
# Deploy a live Heratio instance from GitHub (pull-only).
# Model: develop+release from heratio-dev -> this pulls `main` into a live app.
#
# TWO MODES.
#
#   in-place (default for an existing git checkout, unchanged behaviour):
#     snapshot DB -> ff-pull -> composer -> build -> migrate -> clear caches
#     -> restart queue workers -> restart php-fpm -> health check
#     -> on the demo only, REBASE the baseline (so the 02:00 reset keeps this deploy).
#
#   releases (opt-in, recommended for new installs):
#     <base>/repo.git            bare mirror, owned by the deploy user
#     <base>/shared/.env         the instance's .env (root:www-data 0640)
#     <base>/shared/storage      Laravel storage, the only tree www-data writes
#     <base>/releases/<version>-<timestamp>/   one built release each
#     <base>/current -> releases/<...>         what nginx serves (<base>/current/public)
#     Steps: fetch mirror -> export the commit into a NEW release dir -> link shared
#     .env/storage -> composer --no-dev + npm ci + build THERE, as the deploy user
#     -> code owned by the deploy user, only storage/ and bootstrap/cache writable
#     by www-data -> DB snapshot -> maintenance mode -> migrate -> atomic switch of
#     `current` -> restart queue workers + php-fpm -> maintenance off -> health
#     check -> keep the last N releases. A failed build or migration aborts BEFORE
#     the switch, so the live code is never half-updated.
#     --rollback switches `current` back and prints the DB restore command.
#
# Run:  sudo /usr/local/sbin/heratio-deploy.sh [branch]         # the demo (heratio.org)
#       sudo /usr/share/nginx/sasa/deploy/sbin/heratio-deploy.sh  # sasa, resolved from location
#       sudo HERATIO_APP=/usr/share/nginx/sasa /usr/local/sbin/heratio-deploy.sh
#       sudo /usr/local/sbin/heratio-deploy.sh --app=/usr/share/nginx/sasa main
#
#   release mode:
#       sudo heratio-deploy.sh --app=/srv/heratio --releases --repo=git@github.com:ArchiveHeritageGroup/heratio.git
#       sudo heratio-deploy.sh --app=/srv/heratio                 # later runs: layout auto-detected
#       sudo heratio-deploy.sh --app=/srv/heratio --list
#       sudo heratio-deploy.sh --app=/srv/heratio --rollback      # to the previous release
#       sudo heratio-deploy.sh --app=/srv/heratio --rollback=1.172.7-20261201-101500
#
#   Settings (environment):
#       HERATIO_DEPLOY_USER    owner of code + git in release mode (default root).
#                              Must not be the web user.
#       HERATIO_WEB_USER       php-fpm user (default www-data)
#       HERATIO_KEEP_RELEASES  releases kept on disk (default 5, minimum 2)
#       HERATIO_REPO_URL       git URL for the first release-mode run (or --repo=)
#       HERATIO_SHARED_PATHS   extra paths shared between releases
#                              (default ".disabled-modules uploads")
#       HERATIO_FPM_SERVICE    php-fpm unit restarted in release mode (default php8.3-fpm)
#
# WHY THE TARGET IS RESOLVED RATHER THAN HARDCODED. This file is tracked in the
# repo, so every instance that pulls `main` gets a copy at
# <app>/deploy/sbin/heratio-deploy.sh. It used to hardcode
# APP=/usr/share/nginx/heratio, which meant running sasa's own copy from sasa's
# own directory silently deployed heratio.org instead - pulling into the wrong
# tree, dumping the wrong database, restarting on the wrong health URL and
# re-stamping the prod demo baseline, while leaving sasa untouched. It printed
# "deploy done" and looked like it had worked. Found 2026-08-17.
#
# Precedence: $HERATIO_APP -> --app=DIR -> the app this script lives inside
# (<app>/deploy/sbin/.., or the release base when it lives in a release) ->
# /usr/share/nginx/heratio, which keeps the installed /usr/local/sbin copy
# behaving exactly as before since it lives outside any app.
set -uo pipefail

BR=main
APP="${HERATIO_APP:-}"
CHECK=0
SKIP_BACKUP=0
MODE="${HERATIO_DEPLOY_MODE:-auto}"   # auto | in-place | releases
ROLLBACK=0
ROLLBACK_TO=""
LIST=0
REPO_URL="${HERATIO_REPO_URL:-}"
KEEP="${HERATIO_KEEP_RELEASES:-5}"
for arg in "$@"; do
  case "$arg" in
    --app=*)          APP="${arg#--app=}" ;;
    --check|--dry-run) CHECK=1 ;;   # resolve + report, change nothing
    --no-backup)      SKIP_BACKUP=1 ;;   # proceed even if the pre-deploy dump fails
    --releases)       MODE=releases ;;   # release-directory mode (first run needs it)
    --in-place)       MODE=in-place ;;
    --repo=*)         REPO_URL="${arg#--repo=}" ;;
    --keep=*)         KEEP="${arg#--keep=}" ;;
    --rollback)       ROLLBACK=1 ;;
    --rollback=*)     ROLLBACK=1; ROLLBACK_TO="${arg#--rollback=}" ;;
    --list)           LIST=1 ;;
    -h|--help)        sed -n '2,47p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
    -*)               echo "unknown option: $arg"; exit 1 ;;
    *)                BR="$arg" ;;
  esac
done

# The branch name reaches git as an argument; refuse anything that could be read
# as an option or a revision expression.
[[ "$BR" =~ ^[A-Za-z0-9._/-]+$ && "$BR" != -* ]] || { echo "ABORT: bad branch name: $BR"; exit 1; }
[[ "$KEEP" =~ ^[0-9]+$ && "$KEEP" -ge 2 ]] || { echo "ABORT: --keep must be a number of at least 2"; exit 1; }

if [ -z "$APP" ]; then
  _self="$(readlink -f "$0")"
  _cand="$(cd "$(dirname "$_self")/../.." 2>/dev/null && pwd || true)"
  _base="$(dirname "$(dirname "${_cand:-/}")")"
  if [ -n "$_cand" ] && [ "$(basename "$(dirname "$_cand")")" = "releases" ] && [ -L "$_base/current" ]; then
    APP="$_base"          # a copy inside <base>/releases/<name>/ deploys <base>
  elif [ -n "$_cand" ] && [ -f "$_cand/artisan" ] && [ -f "$_cand/.env" ]; then
    APP="$_cand"
  else
    APP=/usr/share/nginx/heratio
  fi
fi
APP="${APP%/}"
# Given <base>/current, deploy <base>.
if [ -L "$APP" ] && [ "$(basename "$APP")" = "current" ]; then APP="$(dirname "$APP")"; fi

[ -d "$APP" ] || { echo "ABORT: no such app dir: $APP"; exit 1; }

if [ "$MODE" = "auto" ]; then
  if [ -d "$APP/releases" ] && [ -L "$APP/current" ]; then MODE=releases; else MODE=in-place; fi
fi
case "$MODE" in in-place|releases) ;; *) echo "ABORT: unknown mode: $MODE"; exit 1 ;; esac

if [ "$MODE" = "in-place" ] && { [ "$ROLLBACK" = "1" ] || [ "$LIST" = "1" ]; }; then
  echo "ABORT: --rollback and --list need the release layout ($APP is an in-place checkout)."
  echo "       For an in-place install see 'Rollback' in docs/ops/install-upgrade-runbook.md."
  exit 1
fi

if [ "$MODE" = "releases" ]; then
  # Never convert a live git checkout by accident: release mode builds beside
  # the app, so pointing it at an in-place tree would create releases/ inside it.
  if [ -e "$APP/.git" ] || [ -f "$APP/artisan" ]; then
    echo "ABORT: $APP is an in-place checkout. Release mode needs its own base directory"
    echo "       (see 'Release-directory deploys' in docs/ops/install-upgrade-runbook.md)."
    exit 1
  fi
  ENV_FILE="$APP/shared/.env"
  [ -f "$ENV_FILE" ] || { echo "ABORT: $ENV_FILE missing - put the instance's .env there first (root:www-data, 0640)"; exit 1; }
else
  # Refuse rather than guess: a wrong target here pulls into the wrong tree and
  # dumps the wrong database.
  ENV_FILE="$APP/.env"
  if [ ! -f "$APP/artisan" ] && [ -f "$APP/shared/.env" ]; then
    echo "ABORT: $APP has no artisan but has shared/.env - first release-mode deploy? add --releases --repo=<git url>"; exit 1
  fi
  [ -f "$APP/artisan" ]|| { echo "ABORT: $APP has no artisan - not a Laravel app"; exit 1; }
  [ -f "$APP/.env" ]   || { echo "ABORT: $APP has no .env"; exit 1; }
fi

_env(){ grep -m1 "^$1=" "$ENV_FILE" | cut -d= -f2- | tr -d '\r' \
        | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'\$/\1/"; }

DB="$(_env DB_DATABASE)"
APP_URL="$(_env APP_URL)"
[ -n "$DB" ] || { echo "ABORT: DB_DATABASE not set in $ENV_FILE"; exit 1; }

PHP="${HERATIO_PHP:-/usr/bin/php8.3}"
INSTANCE="$(basename "$APP")"
LOCK_DIR="${HERATIO_LOCK_DIR:-/var/run}"

# Release-mode settings.
WEB_USER="${HERATIO_WEB_USER:-www-data}"
DEPLOY_USER="${HERATIO_DEPLOY_USER:-root}"
SHARED_PATHS="${HERATIO_SHARED_PATHS:-.disabled-modules uploads}"
FPM_SERVICE="${HERATIO_FPM_SERVICE:-php8.3-fpm}"
MIRROR="$APP/repo.git"

# Node preflight. Vite 7 needs Node ^20.19 or >=22.12 (package.json "engines").
# Checked before anything changes, so an unsupported Node stops the deploy
# cleanly instead of failing half-way, after the pull.
check_node(){
  local v maj min
  v="$(node -v 2>/dev/null)"; v="${v#v}"
  maj="${v%%.*}"; min="${v#*.}"; min="${min%%.*}"
  if [[ "$maj" =~ ^[0-9]+$ && "$min" =~ ^[0-9]+$ ]] \
     && { [ "$maj" -gt 22 ] || { [ "$maj" -eq 22 ] && [ "$min" -ge 12 ]; } || { [ "$maj" -eq 20 ] && [ "$min" -ge 19 ]; }; }; then
    return 0
  fi
  echo "ABORT: Node ${v:-not found} cannot build the assets - Vite 7 needs Node 20.19+ (20.x) or 22.12+."
  return 1
}

# Releases, oldest first. Names end in -YYYYmmdd-HHMMSS, which sorts in time
# order where the version part alone would not (1.172.10 < 1.172.9 as text).
list_releases(){
  local d n
  for d in "$APP"/releases/*/; do
    [ -d "$d" ] || continue
    n="$(basename "$d")"
    [[ "$n" =~ -[0-9]{8}-[0-9]{6}$ ]] || continue
    printf '%s %s\n' "${n: -15}" "$n"
  done | sort | cut -d' ' -f2-
}
current_release(){ [ -L "$APP/current" ] && basename "$(readlink -f "$APP/current")"; }

# --check exists so the resolved target can be confirmed WITHOUT deploying.
# Without it the only way to find out what this script would touch is to let it
# touch it, which is how the wrong-instance bug stayed invisible.
if [ "$CHECK" = "1" ]; then
  echo "=== heratio deploy --check ==="
  echo "    mode:        $MODE"
  echo "    branch:      $BR"
  echo "    target app:  $APP"
  echo "    instance:    $INSTANCE"
  echo "    database:    $DB"
  echo "    health url:  ${APP_URL:-<unset>}/"
  echo "    lock file:   $LOCK_DIR/heratio-deploy-$INSTANCE.lock"
  if [ "$MODE" = "releases" ]; then
    echo "    deploy user: $DEPLOY_USER (owns code + git; $WEB_USER writes only storage/ and bootstrap/cache)"
    echo "    mirror:      $MIRROR $([ -d "$MIRROR" ] && echo '(present)' || echo "(will be cloned from ${REPO_URL:-<no --repo given>})")"
    echo "    current:     $(current_release || echo '<none yet>')"
    echo "    releases:    $(list_releases | wc -l) on disk, keeping $KEEP"
    echo "    shared:      .env storage $SHARED_PATHS"
  fi
  if [ "$APP" = "/usr/share/nginx/heratio" ]; then
    echo "    baseline:    WILL be rebased (this is the demo)"
  else
    echo "    baseline:    not rebased (only the demo has one)"
  fi
  if check_node >/dev/null; then echo "    node:        $(node -v) (ok)"; else echo "    node:        $(node -v 2>/dev/null || echo none) - TOO OLD, deploy would abort"; fi
  echo "nothing changed."
  exit 0
fi

if [ "$LIST" = "1" ]; then
  cur="$(current_release || true)"
  echo "=== releases in $APP/releases (oldest first) ==="
  while read -r n; do
    [ -n "$n" ] || continue
    snap="$(cat "$APP/releases/$n/.deploy-snapshot" 2>/dev/null || echo '-')"
    state="$([ "$n" = "$cur" ] && echo 'current' || { [ -e "$APP/releases/$n/.deploy-failed" ] && echo 'FAILED' || echo ''; })"
    printf '  %-8s %-36s snapshot taken before it: %s\n' "$state" "$n" "$snap"
  done < <(list_releases)
  exit 0
fi

# Per-instance lock: deploying sasa must not be blocked by, or block, a demo deploy.
exec {lock}>"$LOCK_DIR/heratio-deploy-$INSTANCE.lock" || { echo "cannot open lock file in $LOCK_DIR"; exit 1; }
flock -n "$lock" || { echo "another deploy of $INSTANCE is running - abort"; exit 1; }

# ----------------------------------------------------------------------------
# Shared pieces: pre-deploy DB backup and the health check + baseline rebase.
# ----------------------------------------------------------------------------

# Safety: snapshot the live DB BEFORE new code touches it. Taken before the new
# boot-install (idempotent ALTERs) can run, so it cannot race the dump -
# --single-transaction is NOT isolated from concurrent DDL. One retry for safety.
# Dump with the instance's OWN credentials. This used to export MYSQL_PWD from the
# app's .env but connect as `-u root`, which only worked because heratio.org's app
# happens to run as the root DB user - on sasa (DB user `sasa`) the password and
# the user disagreed, root auth failed with "Access denied ... (using password:
# YES)", both attempts failed, and the deploy carried on with NO pre-deploy backup
# after printing a warning that scrolls past in normal output. Found 2026-08-17.
#
# --no-tablespaces because dumping tablespace info needs the PROCESS privilege,
# which an ordinary app user does not have; without it mysqldump still exits 0 but
# prints an access-denied line that reads like a failure.
#
# The password travels in the environment (MYSQL_PWD), never on the command line,
# where any local user could read it from the process list.
#
# Sets $dst to the dump path, or to "" when --no-backup let it go without one.
take_backup(){
  export MYSQL_PWD; MYSQL_PWD="$(_env DB_PASSWORD)"
  DB_USER="$(_env DB_USERNAME)"; DB_USER="${DB_USER:-root}"
  ts="$(date +%Y%m%d-%H%M%S)"

  # The demo keeps its backups beside its baseline on the NAS; other instances get
  # their own directory. Falls back to local disk when the NAS path is absent, so a
  # non-demo instance still gets a pre-deploy dump instead of silently skipping one.
  BASELINE_DIR="/mnt/nas/$DB/demo-baseline"
  if [ -d "$(dirname "$BASELINE_DIR")" ]; then BACKUP_DIR="$BASELINE_DIR"
  else BACKUP_DIR="${HERATIO_BACKUP_DIR:-/var/backups/heratio-deploy/$DB}"; fi
  mkdir -p "$BACKUP_DIR"
  dst="$BACKUP_DIR/pre-deploy-$ts.sql.gz"
  # umask 077 for the dump window: a database dump contains everything the
  # database contains - user rows, session data, and email_setting.smtp_password
  # in plaintext. These were being created 0644 on a host carrying ~10 non-root
  # service accounts, so every one of them could read every backup (found
  # 2026-08-24; 251 existing dumps were world- or group-readable). chmod after
  # the fact would still leave a window where the file exists and is readable.
  # The rc is captured and re-returned: the caller is `if _backup && _backup_ok`,
  # and ending the function on `chmod ... || true` would make it ALWAYS report
  # success. _backup_ok would still catch a bad dump via the completion marker,
  # but a wrapper must not quietly change the status its caller tests on.
  _backup(){ ( umask 077; mysqldump --defaults-file=/dev/null -u "$DB_USER" --no-tablespaces --single-transaction --quick --routines --triggers "$DB" | gzip > "$dst" ); local rc=$?; chmod 600 "$dst" 2>/dev/null || true; return $rc; }
  # A dump is only real if it ends with mysqldump's completion marker: a truncated or
  # permission-refused dump can still leave a valid-looking .gz behind.
  _backup_ok(){ [ -s "$dst" ] && zcat "$dst" 2>/dev/null | tail -5 | grep -q 'Dump completed'; }
  if _backup && _backup_ok; then echo "pre-deploy DB backup saved ($DB as $DB_USER -> $dst)"
  else echo "pre-deploy backup incomplete - retrying in 3s..."; sleep 3
    if _backup && _backup_ok; then echo "pre-deploy DB backup saved (2nd attempt)"
    else
      rm -f "$dst"; dst=""
      # Loud, and it stops the deploy: proceeding without a restore point is how a
      # bad migration becomes unrecoverable. Pass --no-backup to override knowingly.
      echo "!!! ABORT: could not take a pre-deploy backup of '$DB' as '$DB_USER'."
      echo "!!! Check that user can dump it, or re-run with --no-backup to skip."
      [ "$SKIP_BACKUP" = "1" ] || exit 1
      echo "!!! --no-backup given: continuing WITHOUT a restore point."
    fi
  fi
  unset MYSQL_PWD
  find "$BACKUP_DIR" -name 'pre-deploy-*.sql.gz' -mtime +14 -delete 2>/dev/null || true
}

# Health check BEFORE the baseline rebase, and the rebase is gated on it.
# It used to run after, which meant a broken deploy was snapshotted as the
# "golden" state the 02:00 reset restores to every night - baking the breakage
# in and re-applying it daily. Checking first turns that into a safe cascade:
# unhealthy deploy -> baseline not rebased -> the reset's version guard sees a
# stale baseline and refuses -> the demo keeps serving current code rather than
# being reset into a known-bad state.
#
# The URL comes from the instance's own APP_URL. It was hardcoded to
# https://heratio.org/, which meant a deploy of any other instance health-checked
# the demo and passed regardless of whether the instance it just deployed was up.
# Before that it was https://heratio.theahg.co.za/, a 301 to heratio.org that
# never served this docroot, so the check reported a redirect instead of
# confirming the app was up.
#
# -L because a healthy instance may legitimately redirect its root: sasa lands on
# /heritage. Following it and expecting 200 checks the app, not the redirect.
#
# Retry rather than check once. A restart (unlike a reload) drops the workers and
# takes a moment to accept connections again, so a single immediate check can
# catch the gap and report a false failure - which under the cascade above would
# skip the baseline rebase on a perfectly good deploy. Up to ~15s, and it exits
# the loop the moment it gets a 200, so a healthy deploy costs nothing.
health_check(){
  HEALTH_URL="${APP_URL:-https://heratio.org}/"
  code=""
  for attempt in 1 2 3 4 5 6 7 8 9 10; do
      code="$(curl -sL -o /dev/null -w '%{http_code}' "$HEALTH_URL")"
      [ "$code" = "200" ] && break
      [ "$attempt" = "10" ] && break
      sleep 1.5
  done
  [ "$code" = "200" ]
}

rebase_baseline(){
  # The baseline rebase belongs to the demo alone: only heratio.org is reset from
  # a golden snapshot at 02:00. heratio-demo-snapshot.sh reads
  # /usr/share/nginx/heratio/.env directly and aborts unless the DB is `heratio`,
  # so calling it from another instance was never destructive - just misleading,
  # since it would re-stamp the DEMO baseline during someone else's deploy.
  if [ "$APP" = "/usr/share/nginx/heratio" ] && [ -x /usr/local/sbin/heratio-demo-snapshot.sh ]; then
      echo "--- health OK ($code) - rebase demo baseline so 02:00 reset keeps this deploy ---"
      /usr/local/sbin/heratio-demo-snapshot.sh
  else
      echo "--- health OK ($code) - $INSTANCE has no demo baseline to rebase (skipped) ---"
  fi
}

check_node || exit 1

# ============================================================================
# RELEASE-DIRECTORY MODE
# ============================================================================
if [ "$MODE" = "releases" ]; then
  id "$DEPLOY_USER" >/dev/null 2>&1 || { echo "ABORT: deploy user '$DEPLOY_USER' does not exist"; exit 1; }
  id "$WEB_USER"    >/dev/null 2>&1 || { echo "ABORT: web user '$WEB_USER' does not exist"; exit 1; }
  [ "$DEPLOY_USER" != "$WEB_USER" ] || { echo "ABORT: HERATIO_DEPLOY_USER must not be the web user ($WEB_USER) - that is the whole point"; exit 1; }
  DEPLOY_GROUP="$(id -gn "$DEPLOY_USER")"
  WEB_GROUP="$(id -gn "$WEB_USER")"
  DEPLOY_HOME="$APP/.deploy-home"
  umask 022

  # Build tools run as the deploy user, never as www-data and never with a home
  # www-data can write: composer plugins and npm scripts execute code, and the
  # tree they run in must be one the web server cannot have tampered with.
  as_deploy(){
    if [ "$DEPLOY_USER" = "root" ]; then
      env HOME="$DEPLOY_HOME" COMPOSER_HOME="$DEPLOY_HOME/composer" npm_config_cache="$DEPLOY_HOME/npm" COMPOSER_ALLOW_SUPERUSER=1 "$@"
    else
      sudo -u "$DEPLOY_USER" env HOME="$DEPLOY_HOME" COMPOSER_HOME="$DEPLOY_HOME/composer" npm_config_cache="$DEPLOY_HOME/npm" "$@"
    fi
  }
  # Anything that boots the application runs as the web user: the app reads
  # shared storage (cache, sessions) that www-data writes, so booting it as root
  # would let a compromised worker run code as root.
  as_artisan(){ local dir="$1"; shift; ( cd "$dir" && sudo -u "$WEB_USER" "$PHP" artisan "$@" ); }

  # Switch `current` atomically: build the new link beside it, then rename over.
  switch_to(){
    local name="$1" tmp="$APP/.current.tmp.$$"
    ln -sfn "releases/$name" "$tmp" && mv -Tf "$tmp" "$APP/current"
  }

  restart_runtime(){
    # Queue workers hold the OLD code until told otherwise; php-fpm is RESTARTED,
    # not reloaded, because opcache.validate_timestamps=0 keeps serving old code
    # after a reload (see the in-place section below for the history).
    as_artisan "$APP/current" queue:restart >/dev/null 2>&1 || true
    systemctl restart "$FPM_SERVICE"
  }

  # Restore hint for a snapshot. Printed, never run: restoring discards
  # everything written since the snapshot, which is a decision for a person.
  print_restore(){
    local snap="$1"
    if [ -n "$snap" ] && [ -f "$snap" ]; then
      echo "    sudo -u $WEB_USER $PHP $APP/current/artisan down"
      echo "    zcat '$snap' | sudo mysql '$DB'"
      echo "    sudo -u $WEB_USER $PHP $APP/current/artisan up"
    else
      echo "    (no snapshot recorded for that deploy - restore from your own backups)"
    fi
  }

  # ------------------------------------------------------------------ rollback
  if [ "$ROLLBACK" = "1" ]; then
    cur="$(current_release || true)"
    [ -n "$cur" ] || { echo "ABORT: $APP/current does not point at a release"; exit 1; }
    mapfile -t RELS < <(list_releases)
    target=""; after=""
    if [ -n "$ROLLBACK_TO" ]; then
      [[ "$ROLLBACK_TO" =~ ^[A-Za-z0-9._-]+$ ]] || { echo "ABORT: bad release name: $ROLLBACK_TO"; exit 1; }
      target="$ROLLBACK_TO"
    else
      # The newest release older than the current one whose deploy completed.
      for i in "${!RELS[@]}"; do
        [ "${RELS[$i]}" = "$cur" ] && break
        [ -e "$APP/releases/${RELS[$i]}/.deploy-failed" ] || target="${RELS[$i]}"
      done
    fi
    [ -z "$target" ] || [ ! -e "$APP/releases/$target/.deploy-failed" ] \
      || { echo "ABORT: $target is a release whose migration failed - pick another (see --list)"; exit 1; }
    [ -n "$target" ] || { echo "ABORT: no release before $cur to roll back to (see --list)"; exit 1; }
    [ "$target" != "$cur" ] || { echo "ABORT: $target is already current"; exit 1; }
    [ -f "$APP/releases/$target/artisan" ] && [ -f "$APP/releases/$target/vendor/autoload.php" ] \
      || { echo "ABORT: $APP/releases/$target is not a complete release"; exit 1; }
    # The snapshot that matches $target is the one taken just before the NEXT
    # release migrated the database.
    for i in "${!RELS[@]}"; do
      if [ "${RELS[$i]}" = "$target" ] && [ "$((i+1))" -lt "${#RELS[@]}" ]; then after="${RELS[$((i+1))]}"; fi
    done
    snap=""; [ -n "$after" ] && snap="$(cat "$APP/releases/$after/.deploy-snapshot" 2>/dev/null || true)"

    echo "=== heratio rollback $(date) ==="
    echo "    from: $cur"
    echo "    to:   $target"
    switch_to "$target" || { echo "ABORT: could not switch $APP/current"; exit 3; }
    restart_runtime
    if health_check; then echo "--- health OK ($code) ---"; else echo "!!! HEALTH CHECK FAILED: $HEALTH_URL returned $code"; fi
    echo
    if [ -z "$after" ]; then
      echo "$target is the newest release on disk, so this was a roll forward: nothing to restore."
    else
      echo "The CODE is rolled back. The DATABASE was not touched."
      echo "Migrations are additive, so the older code usually runs on the newer schema."
      echo "If it does not, restore the snapshot taken before $after was deployed"
      echo "(this discards everything written since that deploy):"
      print_restore "$snap"
    fi
    echo "=== rollback done; live HTTP $code @ $(date) ==="
    exit 0
  fi

  # ------------------------------------------------------------------ deploy
  echo "=== heratio deploy ($BR, release mode) $(date) ==="
  echo "    target app: $APP"
  echo "    database:   $DB"
  echo "    health url: ${APP_URL:-<unset>}"
  echo "    deploy user: $DEPLOY_USER"

  # The base, releases/ and the mirror belong to the deploy user and nobody else
  # may write them: whoever can write $APP can repoint `current`.
  mkdir -p "$APP/releases" "$APP/shared" "$DEPLOY_HOME"
  chown "$DEPLOY_USER:$DEPLOY_GROUP" "$APP/releases" "$APP/shared" "$DEPLOY_HOME"
  chmod go-w "$APP" "$APP/releases" "$APP/shared"
  chmod 700 "$DEPLOY_HOME"
  if [ "$(stat -c %U "$APP")" = "$WEB_USER" ]; then
    echo "ABORT: $APP is owned by $WEB_USER - give it to $DEPLOY_USER (chown $DEPLOY_USER $APP) first"; exit 1
  fi
  if [ "$(stat -c %U "$ENV_FILE")" = "$WEB_USER" ] || [ -n "$(find "$ENV_FILE" -perm /o+rw 2>/dev/null)" ]; then
    echo "WARNING: $ENV_FILE should be owned by root, group $WEB_GROUP, mode 0640"
  fi

  echo "--- fetch ---"
  if [ ! -d "$MIRROR/objects" ]; then
    [ -n "$REPO_URL" ] || { echo "ABORT: no $MIRROR yet - pass --repo=<git url> (or HERATIO_REPO_URL) once"; exit 1; }
    mkdir -p "$MIRROR" && chown "$DEPLOY_USER:$DEPLOY_GROUP" "$MIRROR"
    as_deploy git clone --quiet --bare "$REPO_URL" "$MIRROR" || { echo "ABORT: clone of $REPO_URL failed"; exit 1; }
    as_deploy git --git-dir="$MIRROR" config remote.origin.fetch '+refs/heads/*:refs/heads/*'
  fi
  as_deploy git --git-dir="$MIRROR" fetch --quiet --prune --tags origin || { echo "ABORT: fetch failed"; exit 1; }
  SHA="$(as_deploy git --git-dir="$MIRROR" rev-parse --verify --quiet "refs/heads/$BR^{commit}")" \
    || { echo "ABORT: branch $BR not found in $MIRROR"; exit 1; }
  VER="$(as_deploy git --git-dir="$MIRROR" show "$SHA:version.json" 2>/dev/null \
          | grep -o '"version"[[:space:]]*:[[:space:]]*"[^"]*"' | head -1 \
          | sed 's/.*"\([^"]*\)"$/\1/' | tr -cd 'A-Za-z0-9._')"
  NAME="${VER:-unknown}-$(date +%Y%m%d-%H%M%S)"
  REL="$APP/releases/$NAME"
  [ ! -e "$REL" ] || { echo "ABORT: $REL already exists"; exit 1; }
  echo "    building $NAME from $SHA"

  # Anything that stops the deploy before the switch removes the half-built
  # release (unless a failed migration asks to keep it for inspection) and
  # leaves `current` alone.
  SWITCHED=0; KEEP_FAILED=0
  trap '[ "$SWITCHED" = 1 ] || [ "$KEEP_FAILED" = 1 ] || rm -rf "${REL:?}"' EXIT
  build_failed(){ echo "!!! BUILD FAILED: $1 - live site untouched, $NAME removed"; exit 1; }

  echo "--- export into $REL ---"
  as_deploy mkdir "$REL" || build_failed "cannot create $REL"
  as_deploy git --git-dir="$MIRROR" archive --format=tar "$SHA" | as_deploy tar -x -C "$REL" \
    || build_failed "git archive"
  printf '%s\n' "$SHA" > "$REL/REVISION"

  echo "--- link shared .env + storage ---"
  if [ ! -d "$APP/shared/storage" ]; then
    # First release: seed shared storage from the tracked skeleton.
    cp -a "$REL/storage" "$APP/shared/storage" || build_failed "seed shared storage"
    chown -R "$WEB_USER:$WEB_GROUP" "$APP/shared/storage"
  fi
  for d in app/public app/private framework/cache/data framework/sessions framework/views logs; do
    if [ ! -d "$APP/shared/storage/$d" ]; then
      mkdir -p "$APP/shared/storage/$d" && chown "$WEB_USER:$WEB_GROUP" "$APP/shared/storage/$d"
    fi
  done
  rm -rf "$REL/storage"
  ln -s "$APP/shared/storage" "$REL/storage"
  ln -sfn "$APP/shared/.env" "$REL/.env"
  for p in $SHARED_PATHS; do
    case "$p" in /*|*..*|"") echo "    skipping unsafe shared path: $p"; continue ;; esac
    if [ ! -e "$APP/shared/$p" ] && [ -e "$REL/$p" ]; then
      cp -a "$REL/$p" "$APP/shared/$p"   # first release seeds it from the tracked copy
    fi
    if [ -e "$APP/shared/$p" ]; then
      rm -rf "${REL:?}/$p"; mkdir -p "$(dirname "$REL/$p")"
      ln -s "$APP/shared/$p" "$REL/$p"
    else
      echo "    shared/$p not present - not linked"
    fi
  done
  # public/storage, as `artisan storage:link` would make it, but relative and
  # made now: public/ is not writable by the web user, so artisan cannot.
  [ -e "$REL/public/storage" ] || ln -s ../storage/app/public "$REL/public/storage"

  echo "--- composer + assets (as $DEPLOY_USER) ---"
  # --no-scripts: composer's scripts boot artisan, and the app must not boot
  # before the DB snapshot or as anyone but the web user. package:discover runs
  # later, as $WEB_USER, once the snapshot is taken.
  ( cd "$REL" && as_deploy composer install --no-dev --optimize-autoloader \
      --no-interaction --no-progress --no-scripts ) || build_failed "composer install"
  ( cd "$REL" && as_deploy npm ci --no-audit --no-fund --no-progress ) || build_failed "npm ci"
  ( cd "$REL" && as_deploy npm run build ) || build_failed "npm run build"
  rm -rf "$REL/node_modules"   # build-time only; keeps each release small

  echo "--- ownership: code -> $DEPLOY_USER, writable -> $WEB_USER (storage/ + bootstrap/cache only) ---"
  chown -R -h "$DEPLOY_USER:$DEPLOY_GROUP" "$REL"
  find -P "$REL" \( -type f -o -type d \) -perm /022 -exec chmod go-w {} +
  mkdir -p "$REL/bootstrap/cache"
  chown -R "$WEB_USER:$WEB_GROUP" "$REL/bootstrap/cache"

  echo "--- pre-deploy DB snapshot ---"
  take_backup
  printf '%s\n' "$dst" > "$REL/.deploy-snapshot"

  PREV="$(current_release || true)"
  MAINT=0
  if [ -n "$PREV" ]; then
    echo "--- maintenance mode on ($PREV) ---"
    if as_artisan "$APP/current" down --retry=15 >/dev/null 2>&1; then MAINT=1
    else echo "    WARNING: could not enter maintenance mode - continuing"; fi
  fi

  migrate_failed(){
    echo "!!! $1 FAILED - $APP/current NOT switched; it still points at ${PREV:-nothing}."
    [ "$MAINT" = "1" ] && echo "!!! The site is LEFT IN MAINTENANCE MODE: the database may be part-migrated."
    echo "!!! Fix the cause and re-run the deploy, or restore the snapshot and bring the site back up:"
    print_restore "$dst"
    [ "$MAINT" = "1" ] || echo "    (the site was not in maintenance mode, so skip the down/up lines)"
    echo "!!! The failed build is kept for inspection: $REL"
    # Marked, so --rollback never picks a release whose migration failed.
    touch "$REL/.deploy-failed"
    KEEP_FAILED=1
    exit 2
  }

  echo "--- package discovery + migrate (as $WEB_USER, new release) ---"
  as_artisan "$REL" package:discover --ansi >/dev/null || migrate_failed "package:discover"
  as_artisan "$REL" migrate --force || migrate_failed "MIGRATE"
  as_artisan "$REL" optimize:clear >/dev/null 2>&1 || true

  echo "--- switch current -> releases/$NAME ---"
  switch_to "$NAME" || migrate_failed "symlink switch"
  SWITCHED=1
  restart_runtime
  if [ "$MAINT" = "1" ]; then
    as_artisan "$APP/current" up >/dev/null 2>&1 || echo "    WARNING: 'artisan up' failed - run it by hand"
  fi

  echo "--- prune: keep the last $KEEP releases ---"
  mapfile -t RELS < <(list_releases)
  cur="$(current_release || true)"
  n_del=$(( ${#RELS[@]} - KEEP ))
  for ((i = 0; i < n_del; i++)); do
    old="${RELS[$i]}"
    [ "$old" = "$cur" ] && continue
    rm -rf "${APP:?}/releases/${old:?}" && echo "    removed $old"
  done

  if health_check; then
    rebase_baseline
  else
    echo "!!! HEALTH CHECK FAILED: $HEALTH_URL returned $code (expected 200)"
    echo "!!! To go back to the previous release:"
    echo "!!!   sudo $0 --app=$APP --rollback"
  fi
  echo "=== deploy done ($NAME); live HTTP $code @ $(date) ==="
  exit 0
fi

# ============================================================================
# IN-PLACE MODE (existing git checkouts, unchanged)
# ============================================================================
cd "$APP" || { echo "no $APP"; exit 1; }
echo "=== heratio deploy ($BR) $(date) ==="
echo "    target app: $APP"
echo "    database:   $DB"
echo "    health url: ${APP_URL:-<unset>}"
echo "    mode:       in-place (the web user owns the code; release mode avoids that - see --releases)"
# SECURITY: the app tree belongs to www-data, and the web server can write to
# it. Anything that runs code from it - git (hooks, and .git/config settings such
# as core.fsmonitor run even on `git status`), composer scripts (they boot
# artisan), npm (package scripts, vite.config.js) - therefore runs as www-data,
# never as root. Root only takes the backup, fixes ownership and locks.
DEPLOY_HOME="$APP/storage/deploy-home"
mkdir -p "$DEPLOY_HOME" && chown www-data:www-data "$DEPLOY_HOME"
as_app() { sudo -u www-data env HOME=/var/www COMPOSER_HOME="$DEPLOY_HOME/composer" npm_config_cache="$DEPLOY_HOME/npm" "$@"; }

# Guard: refuse if TRACKED files are modified/staged (untracked files are fine).
if [ -n "$(as_app git status --porcelain --untracked-files=no)" ]; then
  echo "ABORT: live has uncommitted tracked changes:"; as_app git status --short --untracked-files=no; exit 1
fi

# Snapshot the live DB BEFORE pulling new code (see take_backup above).
take_backup

echo "--- fetch + fast-forward to origin/$BR ---"
# Older deploys ran these steps as root: hand anything they left back first.
chown -R www-data:www-data "$APP/.git"
for d in vendor node_modules public/build; do
  [ -d "$APP/$d" ] && find "$APP/$d" ! -user www-data -exec chown -h www-data:www-data {} +
done
as_app git fetch origin --prune || { echo "fetch failed"; exit 1; }
as_app git checkout "$BR" 2>/dev/null || { echo "checkout $BR failed"; exit 1; }
if ! as_app git merge-base --is-ancestor HEAD "origin/$BR"; then
  echo "ABORT: HEAD diverges from origin/$BR (not fast-forwardable)"; exit 1
fi
as_app git pull --ff-only origin "$BR" || { echo "pull failed"; exit 1; }
echo "now at: $(as_app git log --oneline -1)"

echo "--- composer + assets (as www-data) ---"
as_app composer install --no-interaction --no-progress || { echo "composer failed"; exit 1; }
as_app npm ci --no-progress && as_app npm run build || { echo "npm build failed"; exit 1; }

# runtime-writable dirs back to www-data (in case anything else wrote there as root)
chown -R www-data:www-data "$APP/storage" "$APP/bootstrap/cache"

# ...and the git metadata + tracked files, for the same reason. composer can
# rewrite composer.json/composer.lock and git itself writes .git as root here,
# which leaves them unwritable by www-data. That is not cosmetic: on 2026-07-10
# a root-run git left 399 files in .git root-owned, www-data could no longer
# update refs/heads/main, HEAD detached, and this script's `git checkout main`
# would then have rolled the app back 315 releases - so deploys moved to manual
# pulls, which skip the baseline rebase below, which let the 02:00 demo reset
# roll the schema back nightly for a month before anyone noticed. One ownership
# slip, five symptoms. Git, composer and npm now run as www-data, so this is
# a safety net for anything else that wrote here as root.
chown -R www-data:www-data "$APP/.git"
( cd "$APP" && sudo -u www-data git ls-files -z 2>/dev/null | xargs -0 -r chown www-data:www-data ) || true
( cd "$APP" && sudo -u www-data git ls-files -z 2>/dev/null | xargs -0 -r -n1 dirname \
    | sort -u | tr '\n' '\0' | xargs -0 -r chown www-data:www-data ) || true
echo "    ownership: .git + tracked files restored to www-data"

echo "--- migrate + caches (as www-data) ---"
sudo -u www-data $PHP artisan migrate --force || { echo "MIGRATE FAILED - check; baseline NOT rebased"; exit 2; }
sudo -u www-data $PHP artisan optimize:clear >/dev/null 2>&1
sudo -u www-data $PHP artisan storage:link >/dev/null 2>&1 || true

# Queue workers are long-lived PHP processes: they load the application ONCE and
# keep serving jobs from that copy, so a deploy leaves them running the previous
# release indefinitely. Restarting php-fpm does not touch them.
#
# This is not theoretical. On 2026-08-14 an Archivematica fix was deployed,
# verified in the file, and kept failing - because the job that used it runs on
# the queue and dev's worker had been up for nearly NINE DAYS on pre-fix code.
# Anything dispatched to a queue (DIP ingest, normalization, webhooks, exports)
# has the same exposure.
#
# queue:restart does not kill anything mid-job: it sets a restart signal, each
# worker finishes the job in hand and exits cleanly, and systemd starts a fresh
# one. The units are heratio-queue-worker@N / heratio-dev-queue-worker@N /
# sasa-queue-worker@N. A `|| true` because an instance with no queue worker
# running is a normal state, not a deploy failure.
echo "--- restart queue workers (they hold the OLD code until told otherwise) ---"
sudo -u www-data $PHP artisan queue:restart >/dev/null 2>&1 || true

# RESTART, not reload. The pools here run opcache.validate_timestamps=0, so the
# workers never re-stat a PHP file once it is compiled: a graceful reload keeps
# the OLD code in the shared opcache and the site carries on serving the previous
# release. It fails deceptively - `php artisan` from the CLI reads the new files
# and reports everything fine while the browser runs last month's code. That is
# what produced the spurious 405 on the demo on 2026-07-31, and it meant every
# deploy since needed a manual `systemctl restart` afterwards to actually land.
#
# The cost is a brief drop of in-flight requests instead of a graceful drain.
# That is the right trade here: this is a demo host, and a deploy that silently
# does not take effect is worse than a half-second of refused connections.
#
# Cleared first because the manifests are what a new package/provider lands in;
# a stale packages.php or services.php is the classic post-deploy 500.
echo "--- clear compiled manifests + restart php-fpm ---"
rm -f "$APP"/bootstrap/cache/packages.php \
      "$APP"/bootstrap/cache/services.php \
      "$APP"/bootstrap/cache/config.php \
      "$APP"/bootstrap/cache/events.php \
      "$APP"/bootstrap/cache/routes-*.php
systemctl restart php8.3-fpm

if health_check; then
    rebase_baseline
else
    echo "!!! HEALTH CHECK FAILED: $HEALTH_URL returned $code (expected 200)"
    echo "!!! demo baseline NOT rebased - it still describes the previous release."
    echo "!!! the 02:00 reset will refuse to run while the baseline version does not"
    echo "!!! match the deployed one, which is intended: fix the app, then run"
    echo "!!! /usr/local/sbin/heratio-demo-snapshot.sh once it is healthy."
fi

echo "=== deploy done; live HTTP $code @ $(date) ==="

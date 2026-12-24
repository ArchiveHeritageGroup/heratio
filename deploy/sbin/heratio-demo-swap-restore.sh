#!/bin/bash
# heratio-demo-swap-restore.sh - restore the demo baseline WITHOUT ever leaving the
# live database half-applied.
#
#   heratio-demo-swap-restore.sh <baseline.sql.gz> <live_db>        prepare + swap
#   heratio-demo-swap-restore.sh --prepare <baseline.sql.gz> <live_db>
#   heratio-demo-swap-restore.sh --swap <live_db>
#   heratio-demo-swap-restore.sh --discard <live_db>
#   heratio-demo-swap-restore.sh --self-test
#
# --prepare loads and checks the scratch copy and touches nothing live, so the
# site can stay up while it runs (it is most of the reset's time). --swap does
# the rest and is the only part that needs maintenance mode (heratio#1569: the
# whole reset used to run in maintenance, about 7 minutes of 503s nightly).
# --discard drops the scratch databases, for a reset that stops in between.
#
# Called by heratio-demo-reset.sh in place of `zcat "$BASE" | mysql "$DB"`.
# Expects MYSQL_PWD (or socket auth) for root, as the reset script already sets.
#
# Why: on 8 Oct 2026 the old restore streamed the dump straight into the live
# database. A deadlock at dump line 2532 (an hourly scheduler job writing at the
# same moment) aborted it 30 seconds in: the tables before that point were the
# baseline's, the rest stayed live, and one of the two audit-log triggers was
# never recreated. A streamed restore that fails at any point leaves that kind
# of mixed state.
#
# How: the dump is loaded into a scratch database while live is untouched. Only
# when the scratch copy is complete and checked are the tables swapped in, by a
# single RENAME TABLE statement, which MySQL 8 applies atomically: every table
# moves or none does. If anything fails before or during the swap, live is
# exactly as it was.
#
# Details that matter:
# - MySQL will not move a table that has triggers into another database
#   ("Trigger in wrong schema"). Both trigger sets are saved, dropped for the swap,
#   and the baseline's recreated after it. If the swap fails, live's are put back.
# - Live tables the baseline does not contain are left in place, as the streamed
#   restore left them. If one of them has a foreign key to a swapped table, MySQL
#   moves that key to follow the OLD table, so that case is logged as a WARNING.
# - USE and CREATE DATABASE lines are stripped so the dump can only load into the
#   scratch database. grep runs with -a: without it GNU grep meets the dump's binary
#   column data, prints "binary file matches" and silently stops passing lines.
# - Views cannot be RENAMEd into another database, so their definitions are saved
#   from the scratch copy and recreated on live after the swap.
# - The replaced live tables sit in <live>_reset_old until the swap has succeeded,
#   then are dropped. The disk needs room for one extra copy during the run.
#
# Exit status: 0 = swapped (any WARNING lines in the log still need a look);
# 1 = failed, live unchanged. The reset carries on after 0 and aborts after 1.
set -uo pipefail

MYSQL=(mysql --defaults-file=/etc/heratio-demo-reset.cnf)
# Run on its own (e.g. --self-test), take the root password from Heratio's .env,
# parsed the same way heratio-demo-reset.sh does.
if [ -z "${MYSQL_PWD:-}" ] && [ -r /usr/share/nginx/heratio/.env ]; then
    _raw="$(grep -m1 '^DB_PASSWORD=' /usr/share/nginx/heratio/.env)"
    export MYSQL_PWD="$(printf '%s' "${_raw#DB_PASSWORD=}" | tr -d '\r' | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'\$/\1/")"
fi
MIN_TABLES="${MIN_TABLES:-100}"
REQUIRED_TABLES="${REQUIRED_TABLES:-object information_object information_object_i18n actor slug user ahg_audit_log}"
WORK="$(mktemp -d /tmp/heratio-swap.XXXXXX)"
trap 'rm -rf "$WORK"' EXIT

log() { echo "swap-restore: $*"; }
q() { "${MYSQL[@]}" -N -B -e "$1"; }

# Every trigger in a schema as runnable SQL, in firing order. Built from
# information_schema rather than SHOW CREATE TRIGGER, whose output puts a
# multi-line body inside one tab-separated field.
save_triggers() {
    { echo "DELIMITER ;;"
      "${MYSQL[@]}" -N -B --raw -e "
        SELECT CONCAT('DROP TRIGGER IF EXISTS \`', trigger_name, '\` ;;\n',
                      'CREATE TRIGGER \`', trigger_name, '\` ', action_timing, ' ', event_manipulation,
                      ' ON \`', event_object_table, '\` FOR EACH ROW ', action_statement, ' ;;')
          FROM information_schema.triggers WHERE trigger_schema = '$1'
         ORDER BY event_object_table, action_timing, event_manipulation, action_order"
      echo "DELIMITER ;"
    } > "$2"
}

# Every view in the scratch schema as SQL that recreates it on live. MySQL stores a
# view's table references qualified with its own schema, so those are re-pointed.
save_views() {
    local name
    : > "$3"
    for name in $(q "SELECT table_name FROM information_schema.views WHERE table_schema='$1'"); do
        echo "DROP VIEW IF EXISTS \`$name\`;" >> "$3"
        "${MYSQL[@]}" -N -B --raw -e "SHOW CREATE VIEW \`$1\`.\`$name\`" | cut -f2 | sed "s/\`$1\`\./\`$2\`./g; s/\$/;/" >> "$3"
    done
}

# Every trigger named in a save_triggers file exists in schema $1.
check_triggers() {
    local name miss=""
    for name in $(grep -oE '^CREATE TRIGGER `[^`]+`' "$2" | cut -d'`' -f2); do
        [ "$(q "SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema='$1' AND trigger_name='$name'")" = "1" ] || miss+="$name "
    done
    [ -z "$miss" ] || { log "missing triggers in $1: ${miss% }"; return 1; }
}

drop_triggers() {
    local name
    for name in $(q "SELECT trigger_name FROM information_schema.triggers WHERE trigger_schema='$1'"); do
        q "DROP TRIGGER IF EXISTS \`$1\`.\`$name\`" || return 1
    done
}

drop_scratch() {
    "${MYSQL[@]}" -e "SET SESSION foreign_key_checks=0; DROP DATABASE IF EXISTS \`$1\`; DROP DATABASE IF EXISTS \`$2\`"
}

# Steps 1-3: build and check the scratch copy. Live is untouched.
prepare_scratch() {
    local base="$1" live="$2" scr="${2}_reset_new" old="${2}_reset_old"

    [ -f "$base" ] || { log "no baseline at $base"; return 1; }
    [ "$(q "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='$live'")" = "1" ] \
        || { log "live database $live does not exist"; return 1; }

    # 1. Fresh scratch and old databases, same character set as live.
    local cs coll
    read -r cs coll < <(q "SELECT default_character_set_name, default_collation_name FROM information_schema.schemata WHERE schema_name='$live'")
    drop_scratch "$scr" "$old" || return 1
    q "CREATE DATABASE \`$scr\` CHARACTER SET $cs COLLATE $coll; CREATE DATABASE \`$old\` CHARACTER SET $cs COLLATE $coll" || return 1

    # 2. Load the baseline into scratch. Live is untouched while this runs.
    log "loading baseline into $scr"
    if ! zcat "$base" | LC_ALL=C grep -a -v -E '^(USE |CREATE DATABASE )' | "${MYSQL[@]}" "$scr"; then
        log "baseline load FAILED - live unchanged"; drop_scratch "$scr" "$old"; return 1
    fi

    # 3. Check the scratch copy before it goes near live.
    local n views missing="" t
    n="$(q "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$scr' AND table_type='BASE TABLE'")"
    views="$(q "SELECT COUNT(*) FROM information_schema.views WHERE table_schema='$scr'")"
    for t in $REQUIRED_TABLES; do
        [ "$(q "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$scr' AND table_name='$t'")" = "1" ] || missing+="$t "
    done
    if [ "${n:-0}" -lt "$MIN_TABLES" ] || [ -n "$missing" ]; then
        log "scratch copy failed its checks (tables=$n views=$views missing=[${missing% }]) - live unchanged"
        drop_scratch "$scr" "$old"; return 1
    fi
    log "scratch copy OK: $n tables, $views views"
    return 0
}

# Steps 4-6: swap a prepared scratch copy in. The only part that changes live.
swap_in() {
    local live="$1" scr="${1}_reset_new" old="${1}_reset_old" n t stray
    n="$(q "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$scr' AND table_type='BASE TABLE'")"
    if [ "${n:-0}" -lt "$MIN_TABLES" ] || [ "$(q "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='$old'")" != "1" ]; then
        log "no prepared scratch copy for $live (tables=$n) - run --prepare first; live unchanged"
        return 1
    fi

    # 4. Save both trigger sets; clear the scratch ones so its tables can move.
    save_triggers "$scr" "$WORK/base-triggers.sql"
    save_triggers "$live" "$WORK/live-triggers.sql"
    drop_triggers "$scr" || { log "could not clear scratch triggers - live unchanged"; drop_scratch "$scr" "$old"; return 1; }
    save_views "$scr" "$live" "$WORK/base-views.sql"

    # 5. One atomic RENAME: each baseline table replaces its live namesake, which
    #    moves to $old. A live table the baseline lacks is left where it is.
    local stmt=""
    while read -r t; do
        [ "$(q "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$live' AND table_name='$t'")" = "1" ] \
            && stmt+="\`$live\`.\`$t\` TO \`$old\`.\`$t\`, "
        stmt+="\`$scr\`.\`$t\` TO \`$live\`.\`$t\`, "
    done < <(q "SELECT table_name FROM information_schema.tables WHERE table_schema='$scr' AND table_type='BASE TABLE'")

    # Live's triggers are dropped in the SAME call as the RENAME. Something recreates
    # the audit triggers on live mid-restore (the reset failed at the same dump line on
    # 22 and 23 Sep 2026 with no artisan process running); a separate drop would leave
    # it a gap to put one back, and RENAME refuses to move a table that has a trigger.
    # Even so, the swap still lost that race on 22 Oct and 11 Nov 2026 ("1435 Trigger
    # in wrong schema": the audit triggers were re-created between the DROPs and the
    # RENAME) and hit a deadlock with live traffic on 23 and 31 Oct ("1213"). RENAME
    # is atomic - a failed attempt moves no table - so it is safe simply to try
    # again, re-reading live's triggers each time so a re-created one is dropped too.
    local attempt livedrops name ok=0
    for attempt in 1 2 3 4 5 6; do
        livedrops=""
        for name in $(q "SELECT trigger_name FROM information_schema.triggers WHERE trigger_schema='$live'"); do
            livedrops+="DROP TRIGGER IF EXISTS \`$live\`.\`$name\`; "
        done
        log "swapping $n tables in one statement (attempt $attempt)"
        # Sent on stdin, not with -e: with ~1250 tables the statement passed 128 KB,
        # the kernel's limit for one argument, and the 15 Oct 2026 reset died with
        # "Argument list too long". printf is a builtin, so no limit applies here.
        if printf '%s\n' "SET SESSION lock_wait_timeout=120; SET SESSION foreign_key_checks=0; ${livedrops}RENAME TABLE ${stmt%, };" | "${MYSQL[@]}"; then
            ok=1; break
        fi
        # Still in scratch = nothing moved. Anything else is not a retryable state.
        [ "$(q "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$scr' AND table_type='BASE TABLE'")" = "$n" ] || break
        sleep 3
    done
    if [ "$ok" != "1" ]; then
        log "swap FAILED after $attempt attempt(s) - no table moved; putting live's own triggers back"
        "${MYSQL[@]}" --force "$live" < "$WORK/live-triggers.sql" 2>/dev/null
        check_triggers "$live" "$WORK/live-triggers.sql" || log "WARNING: live triggers could not be restored"
        drop_scratch "$scr" "$old"; return 1
    fi

    # 6. Baseline triggers onto the swapped-in tables; report what needs a look.
    # --force + a by-name check: if the app re-created a trigger first ("1359
    # Trigger already exists", 4 Nov 2026), it is there, and that is the outcome
    # that matters - the old plain load reported that as a failure.
    "${MYSQL[@]}" --force "$live" < "$WORK/base-triggers.sql" 2>/dev/null
    check_triggers "$live" "$WORK/base-triggers.sql" || log "WARNING: swapped, but the baseline triggers did not all recreate"

    # Two forced passes: a view built on another view fails until that one exists.
    "${MYSQL[@]}" --force "$live" < "$WORK/base-views.sql" 2>/dev/null
    "${MYSQL[@]}" --force "$live" < "$WORK/base-views.sql" 2>/dev/null
    local vmiss=""
    for t in $(grep -oE '^DROP VIEW IF EXISTS `[^`]+`' "$WORK/base-views.sql" | cut -d'`' -f2); do
        [ "$(q "SELECT COUNT(*) FROM information_schema.views WHERE table_schema='$live' AND table_name='$t'")" = "1" ] || vmiss+="$t "
    done
    [ -z "$vmiss" ] || log "WARNING: swapped, but these baseline views did not recreate: ${vmiss% }"
    log "triggers now: $(q "SELECT IFNULL(GROUP_CONCAT(trigger_name),'none') FROM information_schema.triggers WHERE trigger_schema='$live'")"
    stray="$(q "SELECT GROUP_CONCAT(CONCAT(table_name,'.',constraint_name)) FROM information_schema.referential_constraints
                 WHERE constraint_schema='$live' AND unique_constraint_schema='$old'")"
    if [ -n "$stray" ] && [ "$stray" != "NULL" ]; then
        log "WARNING: live-only tables with foreign keys that now point at the replaced tables: $stray"
    fi
    drop_scratch "$scr" "$old" || log "WARNING: could not drop $scr / $old"
    log "swap complete"
    return 0
}

swap_restore() {
    prepare_scratch "$1" "$2" && swap_in "$2"
}

# --self-test: proves the mechanism on throwaway databases - data swapped, foreign
# keys pointing at the live schema and still enforced, the append-only trigger
# recreated, a live-only table kept, no scratch databases left. Touches nothing else.
self_test() {
    local live=swaptest_live base ok=1
    base="$WORK/base.sql.gz"
    drop_scratch "${live}_reset_new" "${live}_reset_old"
    q "DROP DATABASE IF EXISTS $live; CREATE DATABASE $live CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    "${MYSQL[@]}" "$live" -e "
        CREATE TABLE parent (id INT PRIMARY KEY, v VARCHAR(20)) ENGINE=InnoDB;
        CREATE TABLE child (id INT PRIMARY KEY, parent_id INT, CONSTRAINT fk_child FOREIGN KEY (parent_id) REFERENCES parent(id)) ENGINE=InnoDB;
        CREATE TABLE ahg_audit_log (id INT PRIMARY KEY, v VARCHAR(20)) ENGINE=InnoDB;
        CREATE TABLE live_only (id INT PRIMARY KEY) ENGINE=InnoDB;
        INSERT INTO parent VALUES (1,'live'); INSERT INTO child VALUES (1,1);
        INSERT INTO ahg_audit_log VALUES (1,'live'); INSERT INTO live_only VALUES (7);
        CREATE TRIGGER live_trg BEFORE DELETE ON ahg_audit_log FOR EACH ROW SET @x = 1;"
    { echo "CREATE TABLE parent (id INT PRIMARY KEY, v VARCHAR(20)) ENGINE=InnoDB;"
      echo "CREATE TABLE child (id INT PRIMARY KEY, parent_id INT, CONSTRAINT fk_child FOREIGN KEY (parent_id) REFERENCES parent(id)) ENGINE=InnoDB;"
      echo "CREATE TABLE ahg_audit_log (id INT PRIMARY KEY, v VARCHAR(20)) ENGINE=InnoDB;"
      echo "INSERT INTO parent VALUES (2,'base'); INSERT INTO child VALUES (2,2); INSERT INTO ahg_audit_log VALUES (2,'base');"
      echo "CREATE VIEW parent_v AS SELECT id, v FROM parent;"
      echo "DELIMITER ;;"
      echo "CREATE TRIGGER no_update BEFORE UPDATE ON ahg_audit_log FOR EACH ROW BEGIN"
      echo "  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'append only';"
      echo "END ;;"
      echo "DELIMITER ;"
    } | gzip > "$base"

    MIN_TABLES=1 REQUIRED_TABLES="ahg_audit_log" swap_restore "$base" "$live"
    local rc=$?
    [ "$rc" = "0" ] || { echo "FAIL: swap returned $rc"; ok=0; }
    [ "$(q "SELECT v FROM $live.parent")" = "base" ] || { echo "FAIL: parent was not swapped"; ok=0; }
    [ "$(q "SELECT id FROM $live.live_only")" = "7" ] || { echo "FAIL: live-only table lost"; ok=0; }
    [ "$(q "SELECT v FROM $live.parent_v")" = "base" ] || { echo "FAIL: view not recreated on live"; ok=0; }
    [ "$(q "SELECT unique_constraint_schema FROM information_schema.referential_constraints WHERE constraint_schema='$live' AND constraint_name='fk_child'")" = "$live" ] \
        || { echo "FAIL: foreign key does not point at the live schema"; ok=0; }
    "${MYSQL[@]}" -e "INSERT INTO $live.child VALUES (3,99)" 2>/dev/null && { echo "FAIL: foreign key not enforced"; ok=0; }
    "${MYSQL[@]}" -e "UPDATE $live.ahg_audit_log SET v='x'" 2>/dev/null && { echo "FAIL: baseline trigger not recreated"; ok=0; }
    [ "$(q "SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema='$live' AND trigger_name='live_trg'")" = "0" ] \
        || { echo "FAIL: live-only trigger survived the swap"; ok=0; }
    [ "$(q "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name LIKE '${live}_reset_%'")" = "0" ] \
        || { echo "FAIL: scratch databases left behind"; ok=0; }
    q "DROP DATABASE IF EXISTS $live"
    if [ "$ok" = "1" ]; then echo "SELF-TEST PASSED"; return 0; fi
    echo "SELF-TEST FAILED"; return 1
}

case "${1:-}" in
    --self-test) self_test; exit $? ;;
    --prepare)   [ $# -eq 3 ] || { echo "usage: $0 --prepare <baseline.sql.gz> <live_db>" >&2; exit 64; }
                 prepare_scratch "$2" "$3"; exit $? ;;
    --swap)      [ $# -eq 2 ] || { echo "usage: $0 --swap <live_db>" >&2; exit 64; }
                 swap_in "$2"; exit $? ;;
    --discard)   [ $# -eq 2 ] || { echo "usage: $0 --discard <live_db>" >&2; exit 64; }
                 drop_scratch "${2}_reset_new" "${2}_reset_old"; exit $? ;;
esac
[ $# -eq 2 ] || { echo "usage: $0 <baseline.sql.gz> <live_db> | --prepare ... | --swap <live_db> | --discard <live_db> | --self-test" >&2; exit 64; }
swap_restore "$1" "$2"
exit $?

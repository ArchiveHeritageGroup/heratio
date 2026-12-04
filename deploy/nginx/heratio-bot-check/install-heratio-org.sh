#!/bin/bash
# Install or refresh the edge bot check on heratio.org (CH-001110, 4 Dec 2026).
# Run as root after prod has pulled the release that carries this file:
#   sudo install -m 700 /usr/share/nginx/heratio/deploy/nginx/heratio-bot-check/install-heratio-org.sh /root/
#   sudo /root/install-heratio-org.sh
# (Copied to /root first so root runs its own copy, not a file in the web tree.)
#
# Safe to run again: the secret is made only once, the live vhost is backed up,
# and a failing `nginx -t` puts the backup straight back. --undo restores the
# vhost from before the first install.
set -euo pipefail

APP=/usr/share/nginx/heratio
SRC=$APP/deploy/nginx
HB=/etc/nginx/heratio-bot-check
VHOST=/etc/nginx/sites-enabled/heratio.org.conf
FIRST=/root/heratio.org.conf.bak-botcheck

[ "$(id -u)" = 0 ] || { echo "Run as root."; exit 1; }

if [ "${1:-}" = "--undo" ]; then
    [ -f "$FIRST" ] || { echo "No backup at $FIRST."; exit 1; }
    cp "$FIRST" "$VHOST" && nginx -t && systemctl reload nginx
    echo "heratio.org is back on the vhost from before the bot check."
    exit 0
fi

for f in "$SRC/heratio.org.conf" "$SRC/heratio-bot-check/check.html" "$SRC/heratio-bot-check/heratio-bot-check-local.conf" "$SRC/heratio-bot-check/heratio-bot-check-guard.conf"; do
    [ -f "$f" ] || { echo "Missing $f - has prod pulled the release?"; exit 1; }
done

# 1. Secret: one random value, in nginx and in Heratio's .env. Never printed.
mkdir -p "$HB"
cp "$SRC/heratio-bot-check/check.html" "$HB/check.html"
if [ ! -s "$HB/secret.conf" ] || ! grep -q '^HERATIO_BOT_CHECK_SECRET=' "$APP/.env"; then
    S=$(openssl rand -hex 32)
    ( umask 077; printf 'set $hb_secret "%s";\n' "$S" > "$HB/secret.conf" )
    # Rewritten in place (not sed -i), so .env keeps its owner and mode.
    T=$(mktemp); grep -v '^HERATIO_BOT_CHECK_SECRET=' "$APP/.env" > "$T" || true
    printf 'HERATIO_BOT_CHECK_SECRET=%s\n' "$S" >> "$T"
    cat "$T" > "$APP/.env"; rm -f "$T"
    unset S
    echo "secret: new"
else
    echo "secret: kept"
fi

# 2. Heratio reads the secret (the verify step answers 404 until it does).
( cd "$APP" && sudo -u www-data php artisan config:cache >/dev/null )
echo "heratio: config cached"

# 3. nginx: snippets and the vhost, with a backup and automatic rollback.
cp "$SRC/heratio-bot-check/heratio-bot-check-local.conf" "$SRC/heratio-bot-check/heratio-bot-check-guard.conf" /etc/nginx/snippets/
[ -f "$FIRST" ] || cp "$VHOST" "$FIRST"
PREV=$(mktemp); cp "$VHOST" "$PREV"
cp "$SRC/heratio.org.conf" "$VHOST"
if nginx -t 2>/dev/null; then
    systemctl reload nginx
    echo "nginx: reloaded with the bot check"
else
    cp "$PREV" "$VHOST"
    nginx -t >/dev/null 2>&1 && systemctl reload nginx
    echo "nginx -t FAILED: previous vhost restored, nothing changed. Output:"
    nginx -t || true
    rm -f "$PREV"; exit 1
fi
rm -f "$PREV"

# 4. Quick check from this host.
code() { curl -s -o /dev/null -w '%{http_code}' --resolve heratio.org:443:127.0.0.1 "https://heratio.org$1"; }
echo "check: /actor/browse?page=2 -> $(code '/actor/browse?page=2') (expect 403 = check page)"
echo "check: /_hb/verify -> $(code '/_hb/verify') (expect 403, not 404)"
echo "check: / -> $(code '/') (expect 200)"
echo "Undo: sudo /root/install-heratio-org.sh --undo"

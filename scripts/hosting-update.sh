#!/usr/bin/env bash
# Installed once in the hosting account; cron polls the generated hosting branch.
set -Eeuo pipefail
umask 077
APP_DIR="${KAMPUSKIT_APP_DIR:-/home/aleezaam/domains/aleezaa.my.id/kampuskit-app}"
STATE_DIR="${KAMPUSKIT_STATE_DIR:-/home/aleezaam/.kampuskit-deploy}"
REPO='https://github.com/rafialbani23-arc/project-kampuskit-rafi-albani-260558302020.git'
PHP_BIN="${KAMPUSKIT_PHP:-php}"
for tool in git flock rsync tar composer "$PHP_BIN"; do
    command -v "$tool" >/dev/null || { echo "Missing required command: $tool" >&2; exit 1; }
done
mkdir -p "$STATE_DIR"
exec 9>"$STATE_DIR/lock"
flock -n 9 || exit 0
export GIT_TERMINAL_PROMPT=0
if [[ ! -d "$STATE_DIR/repository" ]]; then
    git init --bare "$STATE_DIR/repository" >/dev/null
fi
git --git-dir="$STATE_DIR/repository" fetch --quiet --depth=1 "$REPO" +refs/heads/hosting:refs/heads/hosting
revision=$(git --git-dir="$STATE_DIR/repository" rev-parse refs/heads/hosting)
[[ "$(cat "$STATE_DIR/current" 2>/dev/null || true)" != "$revision" ]] || exit 0
[[ -f "$APP_DIR/.env" && -f "$APP_DIR/artisan" && -f "$APP_DIR/database/database.sqlite" ]] || { echo 'Existing KampusKit installation not found.' >&2; exit 1; }
work=$(mktemp -d "$STATE_DIR/update.XXXXXX")
trap 'rm -rf "$work"' EXIT
git --git-dir="$STATE_DIR/repository" archive "$revision" | tar -x -C "$work"
[[ -f "$work/public/build/manifest.json" && -f "$work/composer.lock" ]] || exit 1
cd "$APP_DIR"
backup="$STATE_DIR/backup-$(date +%Y%m%d-%H%M%S)"
mkdir "$backup"
# Include the current code and compiled assets, never credentials or uploaded data.
tar --exclude='public/storage' -czf "$backup/code.tar.gz" app bootstrap config routes resources public composer.json composer.lock artisan
export KAMPUSKIT_BACKUP_PATH="$backup/database.sqlite"
"$PHP_BIN" artisan down --retry=30
# Failed deployments stay in maintenance so partially applied code is not served.
trap 'echo "Update failed. Maintenance remains enabled. Backup: $backup" >&2; exit 1' ERR
"$PHP_BIN" <<'PHP'
<?php
$source = new SQLite3('database/database.sqlite', SQLITE3_OPEN_READONLY);
$source->enableExceptions(true);
$destination = new SQLite3(getenv('KAMPUSKIT_BACKUP_PATH'));
$destination->enableExceptions(true);
if (!$source->backup($destination)) throw new RuntimeException('Database backup failed.');
$destination->close();
$source->close();
PHP
for directory in app config routes resources; do
    rsync -a --delete "$work/$directory/" "$APP_DIR/$directory/"
done
rsync -a --exclude=cache "$work/bootstrap/" "$APP_DIR/bootstrap/"
rsync -a --exclude=storage --exclude=hot "$work/public/" "$APP_DIR/public/"
rsync -a "$work/database/migrations/" "$APP_DIR/database/migrations/"
cp "$work/composer.json" "$work/composer.lock" "$work/artisan" "$APP_DIR/"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan view:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan up
printf '%s\n' "$revision" > "$STATE_DIR/current"
echo "Updated KampusKit to $revision at $(date -Iseconds). Backup: $backup"

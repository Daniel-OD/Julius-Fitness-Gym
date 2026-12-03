#!/usr/bin/env bash
# Beta deploy (LXC, PostgreSQL, nginx, queue worker).
#
# Install on the server, outside the checkout:
#   sudo install -m 755 scripts/deploy-beta.sh /opt/deploy-beta.sh
#   sudo install -d -m 700 -o <deploy-user> /var/backups/julius-beta
#
# Requires: git, php, composer, npm, curl, pg_dump and pg_restore.
#
# Optional environment variables:
#   APP_DIR          checkout to deploy            (/var/www/julius-beta)
#   BRANCH           branch to deploy              (develop)
#   BACKUP_DIR       where database dumps are kept (/var/backups/julius-beta)
#   BACKUP_KEEP      number of dumps to keep       (10)
#   HEALTH_URL       base URL for the health check (http://127.0.0.1)
#   HEALTH_HOST      Host header for it            (host of APP_URL)
#   PHP_FPM_SERVICE  service to reload, needs passwordless sudo (empty: skip)
#
# If a step fails before the code changes, the site is brought back up.
# If it fails afterwards, the site stays in maintenance mode and the script
# prints the previous commit and the dump to restore.

set -Eeuo pipefail

log() { printf '[deploy %s] %s\n' "$(date +%H:%M:%S)" "$*"; }

die() {
    log "ERROR: $*"
    exit 1
}

env_value() {
    php -r 'require "vendor/autoload.php"; echo Dotenv\Dotenv::parse(file_get_contents(".env"))[$argv[1]] ?? "";' "$1"
}

on_exit() {
    local status=$?

    if [ "$status" -eq 0 ]; then
        return
    fi

    case "$STAGE" in
        preflight)
            log "Failed before anything changed."
            ;;
        backup)
            log "Failed before the code changed, bringing the site back up."
            php artisan up || true
            ;;
        *)
            php artisan down --retry=60 >/dev/null 2>&1 || true
            log "DEPLOY FAILED. The site is in maintenance mode."
            log "Previous commit: $PREVIOUS_COMMIT"
            log "Database dump:   $DUMP_FILE"
            log "Roll back: git reset --hard $PREVIOUS_COMMIT"
            log "           pg_restore --clean --if-exists --no-owner --single-transaction -d <database> $DUMP_FILE"
            log "           composer install --no-dev --optimize-autoloader && npm ci && npm run build"
            log "           php artisan config:cache && php artisan up"
            ;;
    esac
}

backup_database() {
    local url
    url="$(env_value DB_URL)"

    mkdir -p "$BACKUP_DIR"

    # Subshell: the restrictive umask must not leak into the build output.
    (
        umask 077

        if [ -n "$url" ]; then
            pg_dump --format=custom --file="$DUMP_FILE" --dbname="$url"
        else
            PGPASSWORD="$(env_value DB_PASSWORD)" pg_dump --format=custom --file="$DUMP_FILE" \
                --host="$(env_value DB_HOST)" \
                --port="$(env_value DB_PORT | grep . || echo 5432)" \
                --username="$(env_value DB_USERNAME)" \
                --dbname="$(env_value DB_DATABASE)"
        fi

        if [ -f storage/data/settingsData.json ]; then
            cp storage/data/settingsData.json "${DUMP_FILE%.dump}.settings.json"
        fi
    )

    pg_restore --list "$DUMP_FILE" >/dev/null || die "the database dump is not readable"

    # Newest first; remove everything past BACKUP_KEEP.
    find "$BACKUP_DIR" -maxdepth 1 -name 'db-*.dump' | sort -r | tail -n "+$((BACKUP_KEEP + 1))" |
        while read -r old; do
            rm -f "$old" "${old%.dump}.settings.json"
        done
}

check_url() {
    local path=$1 code=000 attempt

    for attempt in 1 2 3 4 5; do
        code="$(curl --silent --output /dev/null --max-time 20 --header "Host: $HEALTH_HOST" \
            --write-out '%{http_code}' "$HEALTH_URL$path" || true)"

        if [ "$code" = "200" ]; then
            log "Health check $path: 200"

            return 0
        fi

        log "Health check $path: $code (attempt $attempt)"
        sleep 3
    done

    return 1
}

main() {
    APP_DIR="${APP_DIR:-/var/www/julius-beta}"
    BRANCH="${BRANCH:-develop}"
    BACKUP_DIR="${BACKUP_DIR:-/var/backups/julius-beta}"
    BACKUP_KEEP="${BACKUP_KEEP:-10}"
    HEALTH_URL="${HEALTH_URL:-http://127.0.0.1}"
    PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-}"
    STAGE=preflight
    PREVIOUS_COMMIT=unknown
    DUMP_FILE=none
    trap on_exit EXIT

    cd "$APP_DIR"

    exec 9>"$APP_DIR/.git/deploy.lock"
    flock -n 9 || die "another deploy is running"

    local tool
    for tool in git php composer npm curl pg_dump pg_restore; do
        command -v "$tool" >/dev/null || die "$tool is not installed"
    done
    [ -f .env ] || die ".env is missing"
    [ "$(env_value DB_CONNECTION)" = "pgsql" ] || die "DB_CONNECTION in .env is not pgsql"

    HEALTH_HOST="${HEALTH_HOST:-$(env_value APP_URL | sed -E 's#^[a-z]+://##; s#/.*$##')}"
    PREVIOUS_COMMIT="$(git rev-parse HEAD)"
    DUMP_FILE="$BACKUP_DIR/db-$(date +%Y%m%d-%H%M%S)-${PREVIOUS_COMMIT:0:7}.dump"

    log "Fetching origin/$BRANCH"
    git fetch --prune origin "$BRANCH"

    STAGE=backup
    log "Entering maintenance mode"
    php artisan down --retry=60

    log "Backing up the database to $DUMP_FILE"
    backup_database

    STAGE=release
    # Drop caches written by the old code before the new code boots.
    php artisan config:clear
    php artisan route:clear
    php artisan view:clear

    log "Updating the code"
    git reset --hard HEAD
    git checkout --force -B "$BRANCH" "origin/$BRANCH"
    # storage/ holds runtime data and is never cleaned.
    git clean -fd -e .env -e storage

    log "Installing PHP dependencies"
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress

    log "Migrating the database"
    php artisan migrate --force

    log "Building assets"
    npm ci --no-audit --no-fund
    NODE_OPTIONS="${NODE_OPTIONS:---max-old-space-size=512}" npm run build

    [ -e public/storage ] || php artisan storage:link

    log "Caching configuration, routes and views"
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

    if [ -n "$PHP_FPM_SERVICE" ]; then
        log "Reloading $PHP_FPM_SERVICE"
        sudo -n systemctl reload "$PHP_FPM_SERVICE"
    fi

    # The process manager (systemd/supervisor) starts the worker again.
    php artisan queue:restart

    STAGE=health
    php artisan up
    check_url /up || die "health check failed"
    # Renders a page that reads the session from the database.
    check_url /staff/login || die "health check failed"

    log "Deployed $(git rev-parse --short HEAD) (was ${PREVIOUS_COMMIT:0:7})"
}

# One line, so bash has read it all even if this file is replaced mid-run.
main "$@"; exit

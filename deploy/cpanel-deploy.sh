#!/usr/bin/env bash

set -Eeuo pipefail

APP_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_ROOT"
umask 027
PUBLIC_ROOT="${CPANEL_PUBLIC_ROOT:-${HOME}/public_html}"

SEED_INITIAL_CATALOG=0
if [[ "${1:-}" == "--seed-initial-catalog" && $# == 1 ]]; then
    SEED_INITIAL_CATALOG=1
elif [[ $# != 0 ]]; then
    printf "Usage: %s [--seed-initial-catalog]\n" "$0" >&2
    exit 1
fi

log() {
    printf '[Coast Rider deploy] %s\n' "$1"
}

fail() {
    printf '[Coast Rider deploy] ERROR: %s\n' "$1" >&2
    exit 1
}

ensure_storage_symlink() {
    local link_path="$1"
    local target_path="$2"
    local resolved_link resolved_target backup_path
    resolved_target="$(cd "$target_path" && pwd -P)"

    if [[ -L "$link_path" ]]; then
        resolved_link="$(readlink -f "$link_path" 2>/dev/null || true)"
        if [[ "$resolved_link" == "$resolved_target" ]]; then
            return
        fi
        if [[ -d "$link_path" ]]; then
            cp -an "$link_path/." "$target_path/"
        fi
    elif [[ -d "$link_path" ]]; then
        cp -an "$link_path/." "$target_path/"
    elif [[ -e "$link_path" ]]; then
        fail "Cannot create the public storage link because this path is a file: $link_path"
    fi

    if [[ -e "$link_path" || -L "$link_path" ]]; then
        backup_path="${link_path}.previous-$(date -u +%Y%m%d%H%M%S)-$$"
        mv "$link_path" "$backup_path"
        log "Preserved the previous storage path at $backup_path"
    fi

    ln -s "$resolved_target" "$link_path"
}

ensure_public_media_directory() {
    local media_path="$1"
    local app_media_path="$2"
    local backup_path
    local resolved_media resolved_app_media

    if [[ -L "$media_path" ]]; then
        # Keep any files exposed through an older storage symlink, then move
        # the link aside so cPanel can serve media from a real document-root
        # directory without depending on Apache symlink settings.
        if [[ -d "$media_path" ]]; then
            resolved_media="$(readlink -f "$media_path")"
            resolved_app_media="$(cd "$app_media_path" && pwd -P)"
            if [[ "$resolved_media" != "$resolved_app_media" ]]; then
                cp -an "$media_path/." "$app_media_path/"
            fi
        fi
        backup_path="${HOME}/.coast-rider-public-storage-previous-$(date -u +%Y%m%d%H%M%S)-$$"
        mv "$media_path" "$backup_path"
        log "Preserved the previous public storage link at $backup_path"
    elif [[ -e "$media_path" && ! -d "$media_path" ]]; then
        fail "Cannot publish media because this path is not a directory: $media_path"
    elif [[ -d "$media_path" ]]; then
        # Retain uploads that may already live in the document root and merge
        # them into the application's media store before making it authoritative.
        cp -an "$media_path/." "$app_media_path/"
    fi

    mkdir -p "$media_path"
    cp -an "$app_media_path/." "$media_path/"
    chmod -R a+rX "$media_path"
}

set_env_value() {
    local key="$1"
    local value="$2"
    local env_tmp="${APP_ROOT}/.env.deploy.tmp.$$"

    awk -v key="$key" -v value="$value" '
        BEGIN { prefix = key "="; updated = 0 }
        index($0, prefix) == 1 {
            if (!updated) print prefix "\"" value "\""
            updated = 1
            next
        }
        { print }
        END { if (!updated) print prefix "\"" value "\"" }
    ' .env > "$env_tmp"
    chmod 600 "$env_tmp"
    mv "$env_tmp" .env
}

if [[ -n "${CPANEL_PHP_BIN:-}" ]]; then
    PHP_BIN="$CPANEL_PHP_BIN"
elif [[ -x /opt/cpanel/ea-php84/root/usr/bin/php ]]; then
    PHP_BIN=/opt/cpanel/ea-php84/root/usr/bin/php
else
    PHP_BIN="$(command -v php || true)"
fi

if [[ -n "${CPANEL_COMPOSER_BIN:-}" ]]; then
    COMPOSER_BIN="$CPANEL_COMPOSER_BIN"
elif [[ -x /opt/cpanel/composer/bin/composer ]]; then
    COMPOSER_BIN=/opt/cpanel/composer/bin/composer
else
    COMPOSER_BIN="$(command -v composer || true)"
fi

[[ -n "$PHP_BIN" && -x "$PHP_BIN" ]] || fail "PHP CLI was not found. Set CPANEL_PHP_BIN to the PHP 8.4.1+ binary."
[[ -n "$COMPOSER_BIN" && -x "$COMPOSER_BIN" ]] || fail "Composer was not found. Set CPANEL_COMPOSER_BIN to the Composer binary."

ENV_SOURCE="${CPANEL_ENV_FILE:-${HOME}/.coast-rider.env}"
if [[ ! -f .env && -f "$ENV_SOURCE" ]]; then
    log "Installing the production environment file from $ENV_SOURCE"
    cp "$ENV_SOURCE" .env
    chmod 600 .env
fi

[[ -f .env ]] || fail "Create $ENV_SOURCE with the production environment values before the first deployment."
[[ -d public/images ]] || fail "The tracked public/images directory is missing."
[[ -d "$PUBLIC_ROOT" ]] || fail "The cPanel document root does not exist: $PUBLIC_ROOT"

APP_ENV_VALUE="$(sed -n 's/^APP_ENV=//p' .env | tail -1 | tr -d '\r\"')"
APP_DEBUG_VALUE="$(sed -n 's/^APP_DEBUG=//p' .env | tail -1 | tr -d '\r\"')"
APP_URL_VALUE="$(sed -n 's/^APP_URL=//p' .env | tail -1 | tr -d '\r\"')"
SESSION_SECURE_VALUE="$(sed -n 's/^SESSION_SECURE_COOKIE=//p' .env | tail -1 | tr -d '\r\"')"

[[ "$APP_ENV_VALUE" == "production" ]] || fail "APP_ENV must be production."
[[ "$APP_DEBUG_VALUE" == "false" ]] || fail "APP_DEBUG must be false."
[[ "$APP_URL_VALUE" == https://* ]] || fail "APP_URL must use HTTPS."
[[ "$SESSION_SECURE_VALUE" == "true" ]] || fail "SESSION_SECURE_COOKIE must be true."

if grep -Eq '^[A-Z_]+="?([^"]*\.example|CHANGE_ME[^"]*|CPANEL_DATABASE_NAME|CPANEL_DATABASE_USER|set-your-mailbox-password)"?[[:space:]]*$' .env; then
    fail "Replace the sample domain and credential placeholders in .env."
fi

if [[ "$SEED_INITIAL_CATALOG" == "1" ]]; then
    grep -Eq '^ADMIN_EMAIL=.+$' .env || fail "Set ADMIN_EMAIL before seeding a new installation."
    grep -Eq '^ADMIN_PASSWORD=.+$' .env || fail "Set ADMIN_PASSWORD before seeding a new installation."
fi

PHP_VERSION="$($PHP_BIN -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
if ! "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") ? 0 : 1);'; then
    fail "PHP 8.4.1+ is required; the selected CLI is PHP $PHP_VERSION."
fi

for extension in pdo_mysql mbstring openssl fileinfo dom curl iconv gd; do
    "$PHP_BIN" -r "exit(extension_loaded('$extension') ? 0 : 1);" || fail "Required PHP extension is missing: $extension"
done

log "Installing production PHP dependencies with PHP $PHP_VERSION"
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts
"$PHP_BIN" "$COMPOSER_BIN" check-platform-reqs --no-dev

[[ -f public/build/manifest.json ]] || fail "Compiled frontend assets are missing. Run npm ci && npm run build before packaging the release."

APP_KEY_VALUE="$(sed -n 's/^APP_KEY=//p' .env | tail -1 | tr -d '\r\"')"
if [[ -z "$APP_KEY_VALUE" ]]; then
    log "Generating the application key for this first deployment"
    "$PHP_BIN" artisan key:generate --force
fi

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

MAINTENANCE_STARTED=0
finish() {
    if [[ "$MAINTENANCE_STARTED" == "1" ]]; then
        printf '[Coast Rider deploy] The site remains in maintenance mode. Resolve the failure before running artisan up.\n' >&2
    fi
}
trap finish EXIT

log "Enabling maintenance mode"
"$PHP_BIN" artisan down --retry=60
MAINTENANCE_STARTED=1

log "Clearing stale caches"
"$PHP_BIN" artisan config:clear
"$PHP_BIN" artisan route:clear
"$PHP_BIN" artisan event:clear
"$PHP_BIN" artisan view:clear

log "Running database migrations"
"$PHP_BIN" artisan migrate --force

if [[ "$SEED_INITIAL_CATALOG" == "1" ]]; then
    log "Seeding the initial catalog and owner account"
    "$PHP_BIN" artisan db:seed --force
fi

log "Connecting the application's public storage"
ensure_storage_symlink "$APP_ROOT/public/storage" "$APP_ROOT/storage/app/public"
if [[ ! "$PUBLIC_ROOT" -ef "$APP_ROOT/public" ]]; then
    ensure_public_media_directory "$PUBLIC_ROOT/storage" "$APP_ROOT/storage/app/public"
    set_env_value PUBLIC_MEDIA_ROOT "$PUBLIC_ROOT/storage"
else
    set_env_value PUBLIC_MEDIA_ROOT "$APP_ROOT/storage/app/public"
fi

log "Publishing compiled assets and media to the cPanel document root"
for asset_dir in build images brand videos; do
    [[ -d "public/$asset_dir" ]] || fail "The public/$asset_dir asset directory is missing."
    mkdir -p "$PUBLIC_ROOT/$asset_dir"
    cp -a "public/$asset_dir/." "$PUBLIC_ROOT/$asset_dir/"
done
for public_file in favicon.ico robots.txt; do
    [[ -f "public/$public_file" ]] && cp -p "public/$public_file" "$PUBLIC_ROOT/$public_file"
done

log "Caching production configuration and routes"
"$PHP_BIN" artisan optimize

log "Restarting queue workers"
"$PHP_BIN" artisan queue:restart

"$PHP_BIN" artisan up
MAINTENANCE_STARTED=0
trap - EXIT

log "Deployment completed successfully"

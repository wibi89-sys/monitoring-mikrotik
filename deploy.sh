#!/usr/bin/env bash
set -euo pipefail

# Deteksi binary PHP >= 8.3 (umumnya ea-php83 / ea-php84 di cPanel)
detect_php_bin() {
    if [ -n "${PHP_BIN:-}" ] && command -v "$PHP_BIN" >/dev/null 2>&1; then
        echo "$PHP_BIN"
        return 0
    fi

    for candidate in \
        /usr/local/bin/ea-php84 \
        /usr/local/bin/ea-php83 \
        ea-php84 \
        ea-php83 \
        php84 \
        php83 \
        php; do
        if command -v "$candidate" >/dev/null 2>&1; then
            if "$candidate" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' >/dev/null 2>&1; then
                echo "$candidate"
                return 0
            fi
        fi
    done

    echo "ERROR: PHP >= 8.3 tidak ditemukan. Set PHP_BIN=/usr/local/bin/ea-php83 (atau ea-php84)." >&2
    exit 1
}

PHP_EXEC="$(detect_php_bin)"
echo "==> Using PHP: $("$PHP_EXEC" -v | head -n 1)"

echo "==> Pulling latest changes from main..."
git pull origin main

echo "==> Checking Composer..."
COMPOSER_EXEC=""
for c in composer /opt/cpanel/composer/bin/composer "$HOME/bin/composer" "$HOME/composer.phar"; do
    if RESOLVED="$(command -v "$c" 2>/dev/null)" && [ -n "$RESOLVED" ]; then
        COMPOSER_EXEC="$RESOLVED"
        break
    elif [ -f "$c" ]; then
        COMPOSER_EXEC="$c"
        break
    fi
done

if [ "${SKIP_COMPOSER:-0}" = "1" ] && [ -f "vendor/autoload.php" ]; then
    echo "==> SKIP_COMPOSER=1, menggunakan folder vendor/ yang sudah ada."
elif [ -n "$COMPOSER_EXEC" ]; then
    echo "==> Installing Composer dependencies (production) using $COMPOSER_EXEC..."
    if "$PHP_EXEC" "$COMPOSER_EXEC" --version >/dev/null 2>&1; then
        "$PHP_EXEC" "$COMPOSER_EXEC" install --no-dev --optimize-autoloader --no-interaction
    elif [ -x "$COMPOSER_EXEC" ]; then
        "$COMPOSER_EXEC" install --no-dev --optimize-autoloader --no-interaction
    elif [ -f "vendor/autoload.php" ]; then
        echo "==> Composer tidak bisa dijalankan langsung, menggunakan folder vendor/ yang sudah ada."
    else
        echo "ERROR: Composer tidak bisa dijalankan dan folder vendor/ tidak ada." >&2
        exit 1
    fi
elif [ -f "vendor/autoload.php" ]; then
    echo "==> Composer tidak ditemukan, menggunakan folder vendor/ yang sudah ada."
else
    echo "ERROR: Composer tidak ditemukan dan folder vendor/ tidak ada." >&2
    exit 1
fi

echo "==> Running database migrations..."
"$PHP_EXEC" artisan migrate --force

echo "==> Clearing and rebuilding Laravel caches..."
"$PHP_EXEC" artisan optimize:clear
"$PHP_EXEC" artisan config:cache
"$PHP_EXEC" artisan route:cache
"$PHP_EXEC" artisan view:cache

chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "==> Deployment completed successfully."

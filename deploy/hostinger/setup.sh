#!/bin/bash
# Hostinger shared hosting: one-time setup (and later updates) of the app.
# Layout: public_html/.htaccess -> app/public ; code in public_html/app (Git deploy).
# First run:  bash deploy/hostinger/setup.sh <db_password> <admin_password>
# Updates:    bash deploy/hostinger/setup.sh
# Log: storage/logs/setup.log
APP="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$APP" || exit 1
PHP=${PHP:-/opt/alt/php83/usr/bin/php}
USER_DIR="$(basename "$(dirname "$(dirname "$(dirname "$(dirname "$APP")")")")")"
DOMAIN="$(basename "$(dirname "$(dirname "$APP")")")"
LOG=storage/logs/setup.log
mkdir -p storage/logs
{
  echo "=== $(date)"
  $PHP -v | head -1
  if [ ! -f .env ]; then
    cp .env.example .env
    sed -i \
      -e "s#^APP_ENV=.*#APP_ENV=production#" \
      -e "s#^APP_DEBUG=.*#APP_DEBUG=false#" \
      -e "s#^APP_URL=.*#APP_URL=https://${DOMAIN}#" \
      -e "s#^LOG_LEVEL=.*#LOG_LEVEL=error#" \
      -e "s#^DB_CONNECTION=.*#DB_CONNECTION=mysql#" \
      -e "s#^\# *DB_HOST=.*#DB_HOST=127.0.0.1#" \
      -e "s#^\# *DB_PORT=.*#DB_PORT=3306#" \
      -e "s#^\# *DB_DATABASE=.*#DB_DATABASE=${USER_DIR}_itinerary#" \
      -e "s#^\# *DB_USERNAME=.*#DB_USERNAME=${USER_DIR}_itinerary#" \
      -e "s#^\# *DB_PASSWORD=.*#DB_PASSWORD=$1#" \
      -e "s#^ADMIN_EMAIL=.*#ADMIN_EMAIL=admin@digantatravels.com#" \
      -e "s#^ADMIN_NAME=.*#ADMIN_NAME=\"Diganta Admin\"#" \
      .env
    $PHP artisan key:generate --force
  fi
  cp deploy/hostinger/root.htaccess ../.htaccess
  $PHP artisan package:discover
  $PHP artisan filament:assets
  if [ -f storage/seeded ]; then
    $PHP artisan migrate --force
  else
    ADMIN_PASSWORD="$2" $PHP artisan migrate --force --seed && touch storage/seeded
  fi
  $PHP artisan optimize
  echo "SETUP-FINISHED"
} >> "$LOG" 2>&1

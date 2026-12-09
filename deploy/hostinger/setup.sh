#!/bin/bash
# Hostinger shared hosting: one-time setup (or update) of the app.
# Layout: public_html/.htaccess -> app/public ; code in public_html/app (Git deploy).
# Usage: bash deploy/hostinger/setup.sh   (from a cron job or SSH). Log: storage/logs/setup.log
APP="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$APP" || exit 1
PHP=${PHP:-/opt/alt/php83/usr/bin/php}
LOG=storage/logs/setup.log
mkdir -p storage/logs
{
  echo "=== $(date)"
  $PHP -v | head -1
  cp deploy/hostinger/root.htaccess ../.htaccess
  $PHP artisan package:discover
  $PHP artisan filament:assets
  if [ -f storage/seeded ]; then
    $PHP artisan migrate --force
  else
    $PHP artisan migrate --force --seed && touch storage/seeded
    sed -i '/^ADMIN_PASSWORD=/d' .env
  fi
  $PHP artisan optimize
  echo "SETUP-FINISHED"
} >> "$LOG" 2>&1

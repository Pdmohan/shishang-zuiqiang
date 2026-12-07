#!/usr/bin/env bash
set -euo pipefail

# Redeploy the latest branch on an existing VM.
# Usage: sudo bash deploy/azure/update.sh

APP_DIR="${APP_DIR:-/var/www/shishang}"
BRANCH="${BRANCH:-main}"
APP_USER="${APP_USER:-azureuser}"
PHP_VERSION="${PHP_VERSION:-8.3}"

if [ "$(id -u)" -ne 0 ]; then
  echo "Please run with sudo." >&2
  exit 1
fi

echo "==> Updating source"
# storage/ is owned by www-data; git needs write access to tracked files inside it.
chown -R "$APP_USER":www-data "$APP_DIR/backend/storage"
sudo -u "$APP_USER" git -C "$APP_DIR" fetch --depth 1 origin "$BRANCH"
sudo -u "$APP_USER" git -C "$APP_DIR" reset --hard "origin/$BRANCH"

echo "==> Building Nuxt frontend"
cd "$APP_DIR/frontend"
sudo -u "$APP_USER" npm install --no-audit --no-fund
sudo -u "$APP_USER" npm run build

echo "==> Running MySQL migration"
set -a
# shellcheck disable=SC1091
. /etc/shishang/backend.env
set +a
cd "$APP_DIR/backend"
"php${PHP_VERSION}" bin/db-migrate.php
chown -R www-data:www-data "$APP_DIR/backend/storage"
chown "$APP_USER":www-data "$APP_DIR/backend/storage/.gitignore" 2>/dev/null || true

echo "==> Restarting services"
systemctl restart shishang-frontend
systemctl restart "php${PHP_VERSION}-fpm"
nginx -t
systemctl reload nginx

echo "==> Health check"
CERT_DOMAIN="$(find /etc/letsencrypt/live -mindepth 1 -maxdepth 1 -type d -printf '%f\n' 2>/dev/null | head -n 1)"
if [ -n "$CERT_DOMAIN" ]; then
  curl -kfsS -H "Host: ${CERT_DOMAIN}" https://127.0.0.1/api/health.php
  echo
  curl -ksS -o /dev/null -w "frontend_https=%{http_code}\n" -H "Host: ${CERT_DOMAIN}" https://127.0.0.1/
else
  curl -fsS http://127.0.0.1/api/health.php
  echo
  curl -sS -o /dev/null -w "frontend_http=%{http_code}\n" http://127.0.0.1/
fi

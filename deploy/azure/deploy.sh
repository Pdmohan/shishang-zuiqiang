#!/usr/bin/env bash
set -euo pipefail

# One-shot deploy for a fresh Ubuntu 24.04 VM:
#   Nuxt (SSR) + PHP-FPM (Slim API) + MySQL + Nginx + Let's Encrypt
#
# Usage:
#   sudo DOMAIN=example.com PUBLIC_IP=1.2.3.4 bash deploy/azure/deploy.sh
#
# Optional overrides:
#   REPO_URL, BRANCH, APP_DIR, APP_USER, DB_NAME, DB_USER,
#   PHP_VERSION, SKIP_CERTBOT=1

REPO_URL="${REPO_URL:-https://github.com/Pdmohan/shishang-zuiqiang.git}"
BRANCH="${BRANCH:-main}"
APP_DIR="${APP_DIR:-/var/www/shishang}"
APP_USER="${APP_USER:-$(id -un)}"
DOMAIN="${DOMAIN:-}"
PUBLIC_IP="${PUBLIC_IP:-}"
DB_NAME="${DB_NAME:-shishang_zuiqiang}"
DB_USER="${DB_USER:-shishang}"
PHP_VERSION="${PHP_VERSION:-8.3}"

export DEBIAN_FRONTEND=noninteractive

if [ "$(id -u)" -ne 0 ]; then
  echo "Please run with sudo." >&2
  exit 1
fi

echo "==> Installing system packages"
apt-get update -y
apt-get install -y \
  ca-certificates curl gnupg git nginx mysql-server unzip ufw certbot python3-certbot-nginx \
  "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-mbstring" \
  "php${PHP_VERSION}-curl" "php${PHP_VERSION}-gd" "php${PHP_VERSION}-mysql" \
  "php${PHP_VERSION}-xml" "php${PHP_VERSION}-zip"

echo "==> Installing Node.js 22"
curl -fsSL https://deb.nodesource.com/setup_22.x -o /tmp/nodesource_setup.sh
bash /tmp/nodesource_setup.sh
apt-get install -y nodejs

echo "==> Timezone and swap"
timedatectl set-timezone Asia/Shanghai
if ! swapon --show | grep -q '/swapfile'; then
  if [ ! -f /swapfile ]; then
    fallocate -l 2G /swapfile || dd if=/dev/zero of=/swapfile bs=1M count=2048
  fi
  chmod 600 /swapfile
  mkswap /swapfile >/dev/null || true
  swapon /swapfile
  grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' >>/etc/fstab
fi

echo "==> Fetching application"
mkdir -p "$(dirname "$APP_DIR")"
if [ ! -d "$APP_DIR/.git" ]; then
  git clone --depth 1 --branch "$BRANCH" "$REPO_URL" "$APP_DIR"
else
  # storage/ is owned by www-data after the first run; give git write access back.
  chown -R "$APP_USER":www-data "$APP_DIR/backend/storage" 2>/dev/null || true
  git -C "$APP_DIR" fetch --depth 1 origin "$BRANCH"
  git -C "$APP_DIR" reset --hard "origin/$BRANCH"
fi
chown -R "$APP_USER":www-data "$APP_DIR"

echo "==> Preparing writable storage"
mkdir -p \
  "$APP_DIR/backend/storage/sessions" \
  "$APP_DIR/backend/storage/cache/nutrition" \
  "$APP_DIR/backend/storage/logs" \
  "$APP_DIR/backend/storage/security" \
  "$APP_DIR/backend/storage/audit" \
  "$APP_DIR/backend/storage/uploads"
chown -R www-data:www-data "$APP_DIR/backend/storage"
chown "$APP_USER":www-data "$APP_DIR/backend/storage/.gitignore" 2>/dev/null || true
find "$APP_DIR/backend/storage" -type d -exec chmod 775 {} +

echo "==> Configuring MySQL"
systemctl enable --now mysql
for _ in $(seq 1 30); do
  if mysqladmin ping --silent; then break; fi
  sleep 1
done

DB_PASSWORD="$(openssl rand -hex 18)"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

install -d -m 750 -o root -g www-data /etc/shishang
cat >/etc/shishang/backend.env <<ENV
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=${DB_NAME}
DB_USER=${DB_USER}
DB_PASSWORD=${DB_PASSWORD}
TRUST_PROXY=1
ENV
chown root:www-data /etc/shishang/backend.env
chmod 640 /etc/shishang/backend.env

echo "==> Configuring PHP-FPM"
cat >"/etc/php/${PHP_VERSION}/fpm/pool.d/shishang.conf" <<PHP
[shishang]
user = www-data
group = www-data
listen = /run/php/php${PHP_VERSION}-fpm-shishang.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
chdir = ${APP_DIR}/backend
pm = dynamic
pm.max_children = 8
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
env[DB_HOST] = 127.0.0.1
env[DB_PORT] = 3306
env[DB_NAME] = ${DB_NAME}
env[DB_USER] = ${DB_USER}
env[DB_PASSWORD] = ${DB_PASSWORD}
env[TRUST_PROXY] = 1
env[APP_ENV] = production
php_admin_value[upload_max_filesize] = 8M
php_admin_value[post_max_size] = 12M
php_admin_value[memory_limit] = 256M
php_admin_value[max_execution_time] = 60
PHP

echo "==> Building Nuxt frontend"
cd "$APP_DIR/frontend"
npm install --no-audit --no-fund
npm run build

echo "==> Running MySQL migration"
cd "$APP_DIR/backend"
DB_HOST=127.0.0.1 \
DB_PORT=3306 \
DB_NAME="$DB_NAME" \
DB_USER="$DB_USER" \
DB_PASSWORD="$DB_PASSWORD" \
"php${PHP_VERSION}" bin/db-migrate.php
chown -R www-data:www-data "$APP_DIR/backend/storage"
chown "$APP_USER":www-data "$APP_DIR/backend/storage/.gitignore" 2>/dev/null || true

echo "==> Configuring frontend service"
cat >/etc/systemd/system/shishang-frontend.service <<SERVICE
[Unit]
Description=Shishang Zuiqiang Nuxt frontend
After=network.target

[Service]
Type=simple
User=${APP_USER}
Group=www-data
WorkingDirectory=${APP_DIR}/frontend
Environment=NODE_ENV=production
Environment=PORT=3000
Environment=HOST=127.0.0.1
Environment=NUXT_PUBLIC_API_BASE=
ExecStart=/usr/bin/node ${APP_DIR}/frontend/.output/server/index.mjs
Restart=always
RestartSec=3

[Install]
WantedBy=multi-user.target
SERVICE

systemctl daemon-reload
systemctl enable --now shishang-frontend

echo "==> Configuring Nginx"
if [ -n "$DOMAIN" ]; then
  SERVER_NAMES="$DOMAIN"
else
  SERVER_NAMES="${PUBLIC_IP:-_}"
fi

cat >/etc/nginx/sites-available/shishang.conf <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name ${SERVER_NAMES};

    root ${APP_DIR}/frontend/.output/public;
    client_max_body_size 12m;

    # @nuxt/icon fetches extra icon data from Nitro at /api/_nuxt_icon.
    location ^~ /api/_nuxt_icon/ {
        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
    }

    location ^~ /api {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm-shishang.sock;
        fastcgi_param SCRIPT_FILENAME ${APP_DIR}/backend/public/index.php;
        fastcgi_param SCRIPT_NAME /index.php;
        fastcgi_param DOCUMENT_ROOT ${APP_DIR}/backend/public;
        fastcgi_param REQUEST_URI \$request_uri;
        fastcgi_param HTTP_X_FORWARDED_FOR \$remote_addr;
        fastcgi_param HTTPS \$https if_not_empty;
        fastcgi_read_timeout 60s;
    }

    location ^~ /uploads {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm-shishang.sock;
        fastcgi_param SCRIPT_FILENAME ${APP_DIR}/backend/public/index.php;
        fastcgi_param SCRIPT_NAME /index.php;
        fastcgi_param DOCUMENT_ROOT ${APP_DIR}/backend/public;
        fastcgi_param REQUEST_URI \$request_uri;
        fastcgi_param HTTP_X_FORWARDED_FOR \$remote_addr;
        fastcgi_param HTTPS \$https if_not_empty;
        fastcgi_read_timeout 60s;
    }

    location / {
        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_set_header Upgrade \$http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_read_timeout 60s;
    }
}
NGINX

ln -sf /etc/nginx/sites-available/shishang.conf /etc/nginx/sites-enabled/shishang.conf
rm -f /etc/nginx/sites-enabled/default

if [ -n "$DOMAIN" ] && [ -n "$PUBLIC_IP" ]; then
  cat >>/etc/nginx/sites-available/shishang.conf <<NGINX

server {
    listen 80;
    listen [::]:80;
    server_name ${PUBLIC_IP};
    return 301 https://${DOMAIN}\$request_uri;
}
NGINX
fi

nginx -t
systemctl restart "php${PHP_VERSION}-fpm"
systemctl restart shishang-frontend
systemctl restart nginx

echo "==> Enabling firewall"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

if [ -n "$DOMAIN" ] && [ "${SKIP_CERTBOT:-0}" != "1" ]; then
  if [ -f "/etc/letsencrypt/live/${DOMAIN}/fullchain.pem" ]; then
    echo "==> Reinstalling existing HTTPS certificate"
    certbot install --nginx --cert-name "$DOMAIN" --redirect --non-interactive || true
  else
    echo "==> Requesting HTTPS certificate"
    certbot --nginx \
      -d "$DOMAIN" \
      --non-interactive \
      --agree-tos \
      --register-unsafely-without-email \
      --redirect || true
  fi
fi

echo "==> Verifying local services"
if [ -n "$DOMAIN" ] && [ -f "/etc/letsencrypt/live/${DOMAIN}/fullchain.pem" ]; then
  curl -kfsS -H "Host: ${DOMAIN}" https://127.0.0.1/api/health.php
  echo
  curl -ksS -o /dev/null -w "frontend_https=%{http_code}\n" -H "Host: ${DOMAIN}" https://127.0.0.1/
else
  curl -fsS http://127.0.0.1/api/health.php
  echo
  curl -sS -o /dev/null -w "frontend_http=%{http_code}\n" http://127.0.0.1/
fi
systemctl --no-pager --full status shishang-frontend | sed -n '1,12p'

echo "==> Deployment complete"
if [ -n "$DOMAIN" ]; then
  echo "URL: https://${DOMAIN}/"
else
  echo "URL: http://${PUBLIC_IP}/"
fi
echo "Database credentials: /etc/shishang/backend.env"

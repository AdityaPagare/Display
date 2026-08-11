#!/bin/bash
# Laravel + Reverb startup script for Azure App Service Linux (Nginx + PHP-FPM, PHP 8.3)
# Runs on every container start. Idempotent.
#
# Azure App Service only exposes ONE public port (8080, via Nginx). Reverb's
# WebSocket server therefore binds to an internal-only port (6001) and Nginx
# reverse-proxies the two paths Reverb owns to it:
#   /app/*   -> WebSocket upgrade (pusher-js / Echo client connections)
#   /apps/*  -> HTTP publish API (used server-side by broadcast())
# Everything else is the normal Laravel app served via PHP-FPM.
#
# Required App Service Configuration (see deployment notes):
#   - General settings > Web sockets: On
#   - General settings > Always on: On
#   - Application settings: REVERB_HOST=<your-app>.azurewebsites.net, REVERB_PORT=443,
#     REVERB_SCHEME=https, REVERB_SERVER_HOST=0.0.0.0, REVERB_SERVER_PORT=6001

set -e

APP_DIR=/home/site/wwwroot
REVERB_INTERNAL_PORT=6001

echo "[startup] Writing Nginx config to serve Laravel public/ directory + proxy Reverb..."
cat > /etc/nginx/sites-available/default <<EOF
server {
    listen 8080;
    listen [::]:8080;
    root ${APP_DIR}/public;
    index index.php;

    # Reverb WebSocket handshake (Echo/pusher-js connects to /app/{key})
    location ^~ /app/ {
        proxy_pass http://127.0.0.1:${REVERB_INTERNAL_PORT};
        proxy_http_version 1.1;
        proxy_set_header Upgrade \$http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_read_timeout 3600s;
        proxy_send_timeout 3600s;
    }

    # Reverb HTTP publish API (used server-side when the app calls broadcast())
    location ^~ /apps/ {
        proxy_pass http://127.0.0.1:${REVERB_INTERNAL_PORT};
        proxy_http_version 1.1;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include fastcgi_params;
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        fastcgi_read_timeout 300;
    }

    location ~ /\. {
        deny all;
    }

    client_max_body_size 100M;
}
EOF

cd "$APP_DIR"

echo "[startup] Ensuring storage + bootstrap/cache are writable..."
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache
mkdir -p storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache || true

echo "[startup] Running database migrations..."
php artisan migrate --force || echo "[startup] WARNING: migrate failed; continuing so site can boot"

echo "[startup] Caching config, routes, views..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

echo "[startup] Ensuring storage symlink exists..."
php artisan storage:link || true

echo "[startup] Starting Reverb WebSocket server (internal port ${REVERB_INTERNAL_PORT})..."
php artisan reverb:start --host=0.0.0.0 --port=${REVERB_INTERNAL_PORT} --no-interaction \
    >> /home/LogFiles/reverb.log 2>&1 &

echo "[startup] Starting queue worker (device pairing / content-push broadcast jobs)..."
# Database queue driver so any ShouldQueue work runs off the HTTP request.
# --max-time recycles the worker hourly so any leaked memory is reclaimed on restart.
php artisan queue:work --queue=default --sleep=3 --tries=1 --timeout=3600 --max-time=3600 \
    >> /home/LogFiles/queue-worker.log 2>&1 &

echo "[startup] Configuring PHP upload limits (50M)..."
PHP_INI_SCAN_DIR=$(php -i 2>/dev/null | grep "Scan this dir for additional .ini files" | awk -F"=> " '{print $2}' | xargs)
if [ -n "$PHP_INI_SCAN_DIR" ] && [ -d "$PHP_INI_SCAN_DIR" ]; then
    cat > "${PHP_INI_SCAN_DIR}/99-uploads.ini" <<'EOF'
upload_max_filesize = 50M
post_max_size = 50M
EOF
else
    echo "[startup] WARNING: could not determine PHP ini scan dir; upload limits not changed"
fi

echo "[startup] Reloading Nginx and starting PHP-FPM..."
nginx -s reload 2>/dev/null || nginx
exec php-fpm

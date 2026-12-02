#!/bin/sh
set -eu
: "${APP_KEY:?APP_KEY must be configured in Vercel environment variables}"
mkdir -p /tmp/sparta-storage/app/private /tmp/sparta-storage/app/public     /tmp/sparta-storage/framework/cache/data /tmp/sparta-storage/framework/sessions     /tmp/sparta-storage/framework/views /tmp/sparta-storage/logs
exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile

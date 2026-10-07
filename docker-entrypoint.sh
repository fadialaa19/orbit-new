#!/bin/sh
set -e

php artisan package:discover --ansi
php artisan storage:link || true
php artisan migrate --force
php artisan orbit:privatize-student-documents
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

# php artisan serve is a local-development-only server (single-purpose, not
# meant for production traffic per Laravel's own docs) - render the real
# nginx + php-fpm config here (nginx needs the actual $PORT baked in, since
# its config format can't read env vars directly) and hand off to supervisor,
# which keeps nginx, php-fpm, and the queue worker running together.
export PORT="${PORT:-10000}"
envsubst '${PORT}' < docker/nginx.conf.template > /etc/nginx/sites-enabled/orbit.conf

exec supervisord -c /etc/supervisor/conf.d/orbit.conf

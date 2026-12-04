#!/bin/sh
set -e
cat > /usr/local/etc/php/conf.d/zz-env.ini <<INI
memory_limit=${PHP_MEMORY_LIMIT:-2G}
max_execution_time=${PHP_MAX_EXECUTION_TIME:-600}
xdebug.mode=${XDEBUG_MODE:-off}
INI

# PHP-FPM pool tuning (workstation-friendly defaults)
cat > /usr/local/etc/php-fpm.d/zz-pool.conf <<INI
[www]
pm = ${PHP_FPM_PM:-dynamic}
pm.max_children = ${PHP_FPM_MAX_CHILDREN:-10}
pm.start_servers = ${PHP_FPM_START_SERVERS:-2}
pm.min_spare_servers = ${PHP_FPM_MIN_SPARE_SERVERS:-1}
pm.max_spare_servers = ${PHP_FPM_MAX_SPARE_SERVERS:-3}
pm.max_requests = ${PHP_FPM_MAX_REQUESTS:-500}
INI

# Snapshot the runtime for the dashboard. The shared volume is root-owned, so
# site applications cannot forge or overwrite this file.
php /usr/local/bin/mastery-runtime-info.php || true

exec docker-php-entrypoint "$@"

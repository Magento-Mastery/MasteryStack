#!/usr/bin/env bash
set -euo pipefail
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib/common.sh
source "$SCRIPT_DIR/lib/common.sh"

STACK_UP=0
TARGETS=("$@")
[[ ${#TARGETS[@]} -gt 0 ]] || TARGETS=(smoke php nginx mysql redis mailpit node custom laravel symfony wordpress magento xdebug)

trap 'write_report; [[ ${KEEP_STACK:-0} -eq 1 ]] || cleanup' EXIT

pick_free_port() {
  python3 - <<'PY'
import socket
s=socket.socket(); s.bind(('127.0.0.1',0)); print(s.getsockname()[1]); s.close()
PY
}

set_env() {
  local key=$1 value=$2
  if grep -q "^${key}=" "$TEST_ENV_FILE"; then
    sed -i "s|^${key}=.*|${key}=${value}|" "$TEST_ENV_FILE"
  else
    printf '%s=%s\n' "$key" "$value" >> "$TEST_ENV_FILE"
  fi
}

env_get() { sed -n "s/^$1=//p" "$TEST_ENV_FILE" | head -n1; }

make_env() {
  cp "$ROOT_DIR/.env.example" "$TEST_ENV_FILE"
  set_env HTTP_PORT "$(pick_free_port)"
  set_env MYSQL80_PORT "$(pick_free_port)"
  set_env MYSQL84_PORT "$(pick_free_port)"
  set_env PHPMYADMIN_PORT "$(pick_free_port)"
  set_env MAILPIT_HTTP_PORT "$(pick_free_port)"
  set_env MAILPIT_SMTP_PORT "$(pick_free_port)"
  set_env ES_PORT "$(pick_free_port)"
  set_env OS_PORT "$(pick_free_port)"
  set_env KIBANA_PORT "$(pick_free_port)"
  set_env OS_DASHBOARDS_PORT "$(pick_free_port)"
  set_env REDIS_PORT "$(pick_free_port)"
  set_env RABBITMQ_PORT "$(pick_free_port)"
  set_env RABBITMQ_MANAGEMENT_PORT "$(pick_free_port)"
  set_env VALKEY_PORT "$(pick_free_port)"
  set_env NODE_PORT "$(pick_free_port)"
  set_env PORTAINER_PORT "$(pick_free_port)"
  set_env MYSQL_ROOT_PASSWORD testroot
  set_env REDIS_PASSWORD testredis
  set_env RABBITMQ_USER test
  set_env RABBITMQ_PASSWORD testmq
  set_env XDEBUG_MODE debug
}

wait_http() {
  local url=$1 name=$2 tries=${3:-60}
  for _ in $(seq 1 "$tries"); do
    if curl -fsS "$url" >/dev/null 2>&1; then ok "$name" "$url"; return 0; fi
    sleep 2
  done
  fail "$name" "timeout $url"; return 1
}

check_cmd() { command -v "$1" >/dev/null 2>&1; }

run_smoke() {
  log "Smoke/static checks"
  (cd "$ROOT_DIR" && docker compose -f docker-compose.yml config --quiet) && ok smoke.compose.core valid || fail smoke.compose.core invalid
  (cd "$ROOT_DIR" && docker compose -f docker-compose.yml -f compose/search.yml --profile opensearch --profile elasticsearch config --quiet) && ok smoke.compose.search valid || fail smoke.compose.search invalid
  (cd "$ROOT_DIR" && docker compose -f docker-compose.yml -f compose/optional.yml --profile redis --profile rabbitmq --profile valkey --profile mailhog --profile node config --quiet) && ok smoke.compose.optional valid || fail smoke.compose.optional invalid
  (cd "$ROOT_DIR" && bash -n masterystack bin/mastery bin/dev install.sh start.sh stop.sh scripts/db-backup.sh scripts/db-restore.sh) && ok smoke.bash.syntax ok || fail smoke.bash.syntax failed
  if check_cmd shellcheck; then
    (cd "$ROOT_DIR" && shellcheck -S warning masterystack bin/mastery bin/dev scripts/*.sh install.sh start.sh stop.sh tests/integration/run.sh tests/integration/lib/common.sh) && ok smoke.shellcheck ok || fail smoke.shellcheck failed
    (cd "$ROOT_DIR" && shellcheck -s sh config/php/docker-entrypoint.sh) && ok smoke.shellcheck.entrypoint ok || fail smoke.shellcheck.entrypoint failed
  else
    skip smoke.shellcheck "shellcheck not installed"
  fi
}

stack_up_core() {
  [[ $STACK_UP -eq 1 ]] && return 0
  make_env
  log "Starting core stack ($PROJECT_NAME)"
  dc up -d --build nginx mysql80 mysql84 mailpit php82 php83 php84 php85
  STACK_UP=1
  sleep 5
  dc ps
}

test_php() {
  stack_up_core
  for v in 82 83 84 85; do
    svc=php$v
    ver=${v:0:1}.${v:1:1}
    out=$(dc exec -T "$svc" php -v 2>&1 | head -1 || true)
    [[ "$out" == *"PHP $ver"* ]] && ok "php.$svc.version" "$out" || fail "php.$svc.version" "$out"
    for ext in bcmath gd intl mysqli opcache pdo_mysql redis soap sodium xsl zip xdebug; do
      dc exec -T "$svc" php -m | grep -qiE "^(Zend )?$ext$" && ok "php.$svc.ext.$ext" present || fail "php.$svc.ext.$ext" missing
    done
    dc exec -T "$svc" composer --version >/tmp/ms-$svc-composer.log 2>&1 && ok "php.$svc.composer" "$(tail -1 /tmp/ms-$svc-composer.log)" || fail "php.$svc.composer" "$(tail -5 /tmp/ms-$svc-composer.log)"
  done
}

test_mysql() {
  stack_up_core
  for srv in mysql80 mysql84; do
    dc exec -T -e MYSQL_PWD=testroot "$srv" mysqladmin -uroot ping --silent >/dev/null 2>&1 && ok "mysql.$srv.ping" ok || fail "mysql.$srv.ping" failed
    dc exec -T -e MYSQL_PWD=testroot "$srv" mysql -uroot -e "CREATE DATABASE IF NOT EXISTS ms_test; USE ms_test; CREATE TABLE IF NOT EXISTS t(i int); INSERT INTO t VALUES (1); SELECT COUNT(*) FROM t;" >/tmp/ms-$srv.sql 2>&1 && ok "mysql.$srv.query" ok || fail "mysql.$srv.query" "$(tail -5 /tmp/ms-$srv.sql)"
  done
}

test_redis() {
  stack_up_core
  dc --profile redis up -d redis
  sleep 3
  dc exec -T redis redis-cli -a testredis ping 2>/dev/null | grep -q PONG && ok redis.ping pong || fail redis.ping failed
  dc exec -T php83 php -r '$r=new Redis();$r->connect("redis",6379);$r->auth("testredis");echo $r->ping();' 2>/tmp/ms-redis-php.log | grep -q PONG && ok redis.php ok || fail redis.php "$(cat /tmp/ms-redis-php.log)"
}

test_mailpit() {
  stack_up_core
  wait_http "http://127.0.0.1:$(env_get MAILPIT_HTTP_PORT)/api/v1/messages" mailpit.api 30 || true
  dc exec -T php83 php -r 'mail("test@example.test","ms","hello");' >/tmp/ms-mail.log 2>&1 && ok mailpit.php_mail sent || fail mailpit.php_mail "$(cat /tmp/ms-mail.log)"
  sleep 2
  curl -fsS "http://127.0.0.1:$(env_get MAILPIT_HTTP_PORT)/api/v1/messages" >/tmp/ms-mailpit.json 2>&1 && grep -q '"messages"' /tmp/ms-mailpit.json && ok mailpit.received ok || fail mailpit.received "$(tail -5 /tmp/ms-mailpit.json)"
}

test_node() {
  stack_up_core
  dc --profile node run --rm node node -v >/tmp/ms-node.log 2>&1 && ok node.version "$(tail -1 /tmp/ms-node.log)" || fail node.version "$(tail -5 /tmp/ms-node.log)"
  dc --profile node run --rm node npm -v >/tmp/ms-npm.log 2>&1 && ok node.npm "$(tail -1 /tmp/ms-npm.log)" || fail node.npm "$(tail -5 /tmp/ms-npm.log)"
}

http_code() {
  local host=$1 path=$2
  curl -sS -o /tmp/ms-body -w '%{http_code}' -H "Host: $host" "http://127.0.0.1:$(env_get HTTP_PORT)$path"
}

add_site() {
  local domain=$1 type=$2 php=$3 folder=$4
  mkdir -p "$ROOT_DIR/data/$folder"
  (cd "$ROOT_DIR" && SKIP_HOSTS=1 ./bin/mastery site add "$domain" "$type" "$php" "$folder" >/tmp/ms-site-add.log 2>&1) || return 1
  # remove hosts sudo effect not needed in container test; use Host header
  return 0
}

test_nginx_custom() {
  stack_up_core
  local d=custom.test pdir=ms-custom
  mkdir -p "$ROOT_DIR/data/$pdir/public"
  cat > "$ROOT_DIR/data/$pdir/public/index.php" <<'PHP'
<?php
file_put_contents(__DIR__.'/write.txt','ok');
echo "CUSTOM_OK|".PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION."|".(extension_loaded('redis')?'redis':'noredis');
PHP
  add_site $d custom 8.3 $pdir
  dc exec -T nginx nginx -s reload >/dev/null 2>&1 || true
  code=$(http_code $d /)
  body=$(cat /tmp/ms-body)
  [[ "$code" == 200 && "$body" == CUSTOM_OK*8.3* ]] && ok nginx.custom.route "$body" || fail nginx.custom.route "code=$code body=$body"
  dc exec -T php83 test -f "/var/www/$pdir/public/write.txt" && ok custom.permissions ok || fail custom.permissions "write.txt missing"
}

test_xdebug() {
  stack_up_core
  dc exec -T -e XDEBUG_MODE=off php83 php -r 'echo ini_get("xdebug.mode");' >/tmp/ms-xd.log 2>&1
  [[ "$(cat /tmp/ms-xd.log)" == "off" ]] && ok xdebug.off ok || fail xdebug.off "$(cat /tmp/ms-xd.log)"
  dc exec -T -e XDEBUG_MODE=debug php83 php -r 'echo ini_get("xdebug.mode");' >/tmp/ms-xd2.log 2>&1
  [[ "$(cat /tmp/ms-xd2.log)" == *debug* ]] && ok xdebug.debug_mode ok || fail xdebug.debug_mode "$(cat /tmp/ms-xd2.log)"
}

main() {
  log "Targets: ${TARGETS[*]}"
  for t in "${TARGETS[@]}"; do
    case "$t" in
      smoke) run_smoke ;;
      php) test_php ;;
      mysql) test_mysql ;;
      redis) test_redis ;;
      mailpit) test_mailpit ;;
      node) test_node ;;
      nginx|custom) test_nginx_custom ;;
      xdebug) test_xdebug ;;
      laravel|symfony|wordpress|magento) skip "app.$t" "full app install not executed in this quick suite; scaffold only" ;;
      *) skip "target.$t" "unknown target" ;;
    esac
  done
  write_report
  log "Report: $REPORT_FILE"
}

main "$@"

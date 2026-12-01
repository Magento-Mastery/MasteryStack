#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$(readlink -f "$0")")/.."
set -a; source .env; set +a
DC="docker compose --profile search -f docker-compose.yml -f compose/search.yml"
usage() { echo "usage: $0 <mysql80|mysql84> <db> <file.sql|file.sql.gz>"; exit 1; }
[[ $# -eq 3 ]] || usage
srv=$1 db=$2 f=$3
[[ -f $f ]] || f="dump/$3"
[[ -f $f ]] || { echo "file not found: $3"; exit 1; }
echo "creating db $srv/$db if missing"
$DC exec -T -e MYSQL_PWD="$MYSQL_ROOT_PASSWORD" "$srv" mysql -uroot -e "CREATE DATABASE IF NOT EXISTS \`$db\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
echo "importing $f into $srv/$db (large-file friendly)"
if [[ $f == *.gz ]]; then
  gunzip -c "$f" | $DC exec -T -e MYSQL_PWD="$MYSQL_ROOT_PASSWORD" "$srv" mysql -uroot --max_allowed_packet=256M "$db"
else
  $DC exec -T -e MYSQL_PWD="$MYSQL_ROOT_PASSWORD" "$srv" mysql -uroot --max_allowed_packet=256M "$db" < "$f"
fi
echo "done"

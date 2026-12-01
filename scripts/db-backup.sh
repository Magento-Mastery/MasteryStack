#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$(readlink -f "$0")")/.."
set -a; source .env; set +a
DC="docker compose --profile search -f docker-compose.yml -f compose/search.yml"
usage() { echo "usage: $0 <mysql80|mysql84> <db> [out.sql.gz]"; exit 1; }
[[ $# -ge 2 ]] || usage
srv=$1 db=$2 out=${3:-dump/$2-$(date +%F-%H%M%S).sql.gz}
mkdir -p "$(dirname "$out")"
echo "exporting $srv/$db -> $out"
$DC exec -T -e MYSQL_PWD="$MYSQL_ROOT_PASSWORD" "$srv" \
  mysqldump -uroot --single-transaction --quick --routines --triggers --max_allowed_packet=256M "$db" \
  | gzip > "$out"
echo "done: $out"

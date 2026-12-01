#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
REPORT_DIR="${REPORT_DIR:-$ROOT_DIR/tests/integration/reports}"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
REPORT_FILE="${REPORT_FILE:-$REPORT_DIR/report-$TIMESTAMP.md}"
JSON_FILE="${JSON_FILE:-$REPORT_DIR/report-$TIMESTAMP.json}"
PROJECT_NAME="${PROJECT_NAME:-masterystack-test-$TIMESTAMP}"
TEST_ENV_FILE="${TEST_ENV_FILE:-$REPORT_DIR/.env.test.$TIMESTAMP}"
COMPOSE_BASE="docker compose -p $PROJECT_NAME --env-file $TEST_ENV_FILE -f docker-compose.yml -f compose/search.yml -f compose/optional.yml"

mkdir -p "$REPORT_DIR"
RESULTS=()

log() { printf '[%s] %s\n' "$(date +%H:%M:%S)" "$*"; }
ok() { RESULTS+=("PASS|$1|$2"); log "PASS: $1 - $2"; }
fail() { RESULTS+=("FAIL|$1|$2"); log "FAIL: $1 - $2"; }
skip() { RESULTS+=("SKIP|$1|$2"); log "SKIP: $1 - $2"; }

require_cmd() {
  command -v "$1" >/dev/null 2>&1 || { fail "prereq:$1" "command not found"; return 1; }
}

write_report() {
  {
    echo "# MasteryStack Integration Test Report"
    echo
    echo "- Date: $(date -Iseconds)"
    echo "- Project: $PROJECT_NAME"
    echo "- Report: $REPORT_FILE"
    echo
    echo "| Result | Test | Details |"
    echo "|---|---|---|"
    for r in "${RESULTS[@]}"; do
      IFS='|' read -r status test detail <<<"$r"
      echo "| $status | $test | ${detail//|/\\|} |"
    done
  } > "$REPORT_FILE"

  python3 - "$JSON_FILE" "${RESULTS[@]}" <<'PY'
import json, sys
out=sys.argv[1]
rows=[]
for r in sys.argv[2:]:
    status,test,detail=r.split('|',2)
    rows.append({'status':status,'test':test,'detail':detail})
json.dump({'results':rows}, open(out,'w'), indent=2)
print(out)
PY
}

dc() { (cd "$ROOT_DIR" && eval "$COMPOSE_BASE $*"); }

cleanup() {
  log "Cleanup..."
  (cd "$ROOT_DIR" && eval "$COMPOSE_BASE down -v --remove-orphans" >/dev/null 2>&1) || true
  rm -f "$TEST_ENV_FILE"
}

# Troubleshooting

## Docker not running

Symptom: `Docker daemon not reachable`.
Fix: start Docker service/Desktop and rerun `./masterystack validate`.

## Port conflict

Symptom: `bind: address already in use`.
Fix: change conflicting port in `.env` (e.g. `HTTP_PORT`, `MYSQL80_PORT`), then restart.

## Permission issues in data/

Symptom: PHP cannot write files.
Fix: ensure `HOST_UID/HOST_GID` match your user (`id -u`, `id -g`), rebuild PHP image: `./bin/mastery build php83`.

## MySQL connection refused

Check service: `./masterystack status`. From host use `127.0.0.1:$MYSQL80_PORT`; from containers use `mysql80:3306`.

## Magento search errors

Run only one search engine. For Magento 2.4.7+ ES8/OpenSearch per version matrix. Reindex: `bin/magento indexer:reindex`.

## Xdebug slow

Keep `XDEBUG_MODE=off` by default. Enable only per request with `XDEBUG_TRIGGER`.

## Reset a service volume (destructive)

```bash
docker compose down
docker volume rm mastery-stack_mysql80_data
```

Use with care; backup first.

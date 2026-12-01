# Workstation performance tuning (32 GB RAM / Intel i7 target)

## Principles

- **Optional services stay stopped unless requested**: search/redis/rabbitmq/valkey/mailhog/node are profile-gated; `masterystack start` starts core only.
- **Avoid multiple search engines**: run `opensearch` OR `elasticsearch`, not both, unless explicitly testing migration.
- **Measure, don't assume**: use `docker stats --no-stream` and `./masterystack status`.

## Resource limits

All services have `deploy.resources.limits` (CPU/memory) configurable via `.env`. For non-Swarm `docker compose`, use `docker compose --compatibility ...` or Docker Desktop resource constraints as needed; limits are still documented in compose.

## Recommended profiles

Apply with `./masterystack profile <name>` then restart affected services.

| Profile | Use case | PHP-FPM | MySQL buffer pool | ES/OS heap | Approx. core idle RAM |
|---|---|---:|---:|---:|---:|
| `lightweight` | small Laravel/WordPress, battery/low load | ondemand, max 5, 1G | 256M | 512m | lowest |
| `balanced` | daily 32GB i7 dev, Magento/Laravel | dynamic, max 10, 2G | 512M | 1g | moderate |
| `high-performance` | heavy Magento indexing/builds | dynamic, max 20, 4G | 2G | 2g | higher |

Files: `.env.profiles/*.env`.

## PHP-FPM tuning

Configured via env -> `docker-entrypoint.sh` generates `zz-pool.conf`: `PHP_FPM_PM`, `PHP_FPM_MAX_CHILDREN`, start/min/max spare, `PHP_FPM_MAX_REQUESTS`. Xdebug defaults to `off`; enable per-request only.

## MySQL/JVM

- MySQL: `MYSQL_BUFFER_POOL_SIZE` passed as `--innodb-buffer-pool-size`; keep below container memory limit.
- ES/OS: `ES_JAVA_HEAP`/`OS_JAVA_HEAP`; set Xms=Xmx; keep heap < container memory limit.

## Build/cache efficiency

- Shared PHP Dockerfile with version arg; layer order keeps apt/extensions stable.
- Named volumes: `mysql*_data`, `es_data`, `os_data`, `redis_data`, `rabbitmq_data`, `valkey_data`, `npm_cache`, `composer_cache`, `portainer_data`.
- Use `./masterystack build --pull` intentionally; avoid rebuilding all PHP images when only one changed.

## Avoid unnecessary background processes

- Xdebug off by default.
- Optional dashboards/search/messaging/node are not auto-started.
- Prefer one active search engine. Stop unused PHP versions if not needed: `docker compose stop php82 php85`.

## Measured baseline (this workstation, observed)

`docker stats --no-stream` snapshot with core+search+mailhog running (before optimization):
- opensearch ~890MiB, mysql80 ~686MiB, elasticsearch ~464MiB, php84 ~623MiB, php83 ~179MiB, php82 ~85MiB, others small. Total depends on active services and workload.
- After applying limits/profile, re-measure: `docker stats --no-stream --format 'table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}\t{{.MemPerc}}'`.

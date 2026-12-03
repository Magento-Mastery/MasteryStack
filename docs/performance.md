# Workstation performance tuning

MasteryStack is designed for a developer workstation. The defaults are conservative, and every major limit is configurable through `.env`.

## Principles

- **Keep optional services stopped** unless the project needs them. Search, Redis, RabbitMQ, Valkey, MailHog, and Node are profile-gated.
- **Run one search engine** (OpenSearch *or* Elasticsearch) unless you are explicitly testing a migration.
- **Measure before changing limits:** `docker stats --no-stream` and `./masterystack status`.

## Resource limits

All services define `deploy.resources.limits` for CPU and memory. Docker Compose v2 applies these limits directly; no `--compatibility` flag is required.

Keep PHP's `memory_limit` at or below the container memory limit:

```dotenv
PHP_MEMORY_LIMIT=2G
PHP_MEM_LIMIT=2g
```

The same rule applies to phpMyAdmin:

```dotenv
PHPMYADMIN_MEMORY_LIMIT=512M
PHPMYADMIN_MEM_LIMIT=512m
```

## Recommended profiles

Apply a profile, then restart the affected services:

```bash
./masterystack profile lightweight
./masterystack restart
```

| Profile | Use case | PHP-FPM | MySQL buffer pool | Search heap |
|---|---|---|---|---|
| `lightweight` | Small Laravel/WordPress projects, battery or low-load work | ondemand, max 5, 768M | 256M | 512m |
| `balanced` | Daily development on a 32 GB workstation | dynamic, max 10, 2G | 512M | 1g |
| `high-performance` | Heavy Magento builds and indexing | dynamic, max 20, 4G | 2G | 2g |

Profiles live in `.env.profiles/*.env`. The `restart` command covers core services; after changing search limits, restart search explicitly:

```bash
./masterystack search off
./masterystack search opensearch
```

## PHP-FPM tuning

`docker-entrypoint.sh` generates `zz-pool.conf` from these variables:

| Variable | Purpose |
|---|---|
| `PHP_FPM_PM` | Process manager (`dynamic`, `ondemand`, `static`) |
| `PHP_FPM_MAX_CHILDREN` | Maximum workers |
| `PHP_FPM_START_SERVERS` | Workers at startup |
| `PHP_FPM_MIN_SPARE_SERVERS` | Minimum idle workers |
| `PHP_FPM_MAX_SPARE_SERVERS` | Maximum idle workers |
| `PHP_FPM_MAX_REQUESTS` | Requests before worker recycling |

Xdebug defaults to `off`; enable it per request with `XDEBUG_TRIGGER=1`.

## MySQL and JVM

- **MySQL:** `MYSQL_BUFFER_POOL_SIZE` is passed to `--innodb-buffer-pool-size`. Keep it below the MySQL container limit.
- **Search:** `ES_JAVA_HEAP` and `OS_JAVA_HEAP` set `-Xms`/`-Xmx`. Keep the heap below the container limit and leave headroom for the JVM and filesystem cache.

## Build and cache efficiency

- One shared PHP Dockerfile keeps the build cache stable across versions.
- Named volumes cache Composer and npm downloads: `composer_cache`, `npm_cache`.
- Use `./bin/mastery build --pull` deliberately; rebuilding all PHP images is expensive.
- Stop PHP versions you are not using:

  ```bash
  docker compose stop php82 php85
  ```

## Measuring

```bash
docker stats --no-stream --format 'table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}\t{{.MemPerc}}'
```

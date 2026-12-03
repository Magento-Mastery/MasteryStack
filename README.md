# MasteryStack

**One stack. All your projects.**

A modular Docker-based local development environment for modern PHP and web developers, by **Magento Mastery**.

MasteryStack provides a configurable local stack for Magento 2, Laravel, Symfony, WordPress, and custom PHP apps: multiple PHP-FPM versions, Nginx vhosts, MySQL, search engines, caching/messaging, Mailpit, Node tooling, and Portainer.

## Documentation

- [Installation (Ubuntu)](docs/guide/installation-ubuntu.md)
- [Architecture overview](docs/architecture/overview.md)
- [Service reference](docs/reference/services.md)
- [Configuration examples](docs/examples/configuration.md)
- [Troubleshooting](docs/guide/troubleshooting.md)
- [Performance tuning](docs/performance.md)
- [Optional services](docs/optional-services.md)
- [Frontend/email](docs/frontend-email.md)
- [Portainer](docs/portainer.md)

## Screenshots

| Portainer | OpenSearch Dashboards | Kibana |
|---|---|---|
| ![Portainer placeholder](docs/images/portainer-dashboard.png.placeholder) | ![OpenSearch Dashboards placeholder](docs/images/opensearch-dashboards.png.placeholder) | ![Kibana placeholder](docs/images/kibana.png.placeholder) |

> Replace `.placeholder` files with real screenshots before public announcement.

## Requirements

- Docker Engine + Docker Compose v2
- Ubuntu/Linux (for `dev site` `/etc/hosts` automation)
- `sudo` for `/etc/hosts` edits
- Git

## Quick install

```bash
git clone https://github.com/magento-mastery/masterystack.git
cd masterystack
./masterystack install
./masterystack start
```

## Common commands

```bash
./masterystack status
./masterystack logs nginx
./masterystack validate
./masterystack php 8.4
./masterystack site add shop.test magento 8.3 shop
./masterystack search opensearch
./masterystack optional redis up
./masterystack db backup mysql80 shop
```

## Security & secrets

- `.env` is gitignored; never commit it.
- Use `.env.example` for documented non-secret defaults.
- Portainer mounts Docker socket (admin-equivalent). Keep localhost-only. See [SECURITY.md](SECURITY.md).

## Contributing / License

- [CONTRIBUTING.md](CONTRIBUTING.md)
- [SECURITY.md](SECURITY.md)
- [CHANGELOG.md](CHANGELOG.md)
- [MIT License](LICENSE)

---

## Requirements

| Requirement | Notes |
|-------------|-------|
| **Docker Engine** with **Compose v2** | `docker compose` (not the legacy `docker-compose`). |
| **Ubuntu / Linux** | The `bin/mastery` script edits `/etc/hosts` with `sudo`. |
| **`sudo`** | Used only to add/remove `/etc/hosts` entries for site domains. |
| **`git`** | To clone the repository. |
| **HTTP port free** | Default `80` (`HTTP_PORT`); stop any host nginx/Apache that binds it, or change `HTTP_PORT`. |

At least ~4 GB of free RAM is recommended if you run a search engine alongside
MySQL and several PHP containers. Start fewer services to reduce memory use.

---

## Install on Ubuntu

### From a Git checkout (recommended)

```bash
git clone <repository-url> mastery-stack
cd mastery-stack
./bin/mastery up
```

`./bin/mastery up` builds the custom images on first run (a few minutes) and then
starts the stack. On first run it also creates `.env` from `.env.example`.

### From a release archive

```bash
unzip mastery-stack.zip -d ~
cd ~/mastery-stack
./bin/mastery up
```

### Make `dev` available everywhere (optional)

```bash
sudo ln -s "$PWD/bin/mastery" /usr/local/bin/mastery
```

The script always resolves back to its own repository folder, so relative paths
keep working no matter where you call it from.

---

## Project structure

```
mastery-stack/
├── bin/mastery                 # full helper (up, search, node, site, db, ...)
├── bin/dev                     # legacy simple helper (up, site, db, exec)
├── docker-compose.yml          # core services
├── compose/
│   └── search.yml              # optional search engines (search profile)
├── config/
│   ├── php/                    # PHP-FPM Dockerfile + php.ini
│   ├── nginx/                  # common conf + magento/laravel vhost templates
│   ├── mysql/                  # per-version my.cnf overrides
│   ├── elasticsearch/          # Elasticsearch image (adds Magento plugins)
│   └── opensearch/             # OpenSearch image (adds Magento plugins)
├── data/                       # your projects (mounted at /var/www) — gitignored
├── dump/                       # SQL dumps for import/export — gitignored
├── .env.example                # documented defaults; copy to .env
├── CONTRIBUTING.md
└── LICENSE
```

`data/` and `dump/` are ignored by Git. `bin/mastery` creates `.env` from
`.env.example` on first run.

---

## Core vs. optional services

Mastery Stack keeps core and optional services in separate Compose files:

| File | Services | Purpose |
|------|----------|---------|
| `docker-compose.yml` | `nginx`, `php82`–`php85`, `mysql80`, `mysql84`, `mailpit`, `phpmyadmin` (+ profiled `mailhog`, `node`) | Core stack; Mailpit default email catcher. |
| `compose/search.yml` | `opensearch`, `opensearch-dashboards`, `elasticsearch`, `kibana` | Optional search; independent `opensearch`/`elasticsearch` profiles. |
| `compose/optional.yml` | `redis`, `rabbitmq`, `valkey` | Optional caching/messaging; **not started automatically**. |

`bin/mastery up` starts core only. Search engines are optional and independent:

```bash
./bin/mastery search up opensearch      # OpenSearch + Dashboards
./bin/mastery search up elasticsearch   # Elasticsearch + Kibana
./bin/mastery search up all             # both
./bin/mastery search down opensearch|elasticsearch|all
```

Optional caching/messaging in `compose/optional.yml` are also **never started by `dev up`**:

```bash
docker compose -f docker-compose.yml -f compose/optional.yml --profile redis up -d
docker compose -f docker-compose.yml -f compose/optional.yml --profile rabbitmq up -d
docker compose -f docker-compose.yml -f compose/optional.yml --profile valkey up -d
```

See `docs/optional-services.md` for ports, credentials, healthchecks, PHP/Magento/Laravel examples. Frontend/email: `docs/frontend-email.md`. Portainer: `docs/portainer.md`. Performance tuning: `docs/performance.md`.

---

## Services & URLs

### Exposed on the host

| Service | URL / Port | Credentials |
|---------|------------|-------------|
| nginx (web) | `http://<site-domain>` (port `$HTTP_PORT`, default `80`) | — |
| MySQL 8.0 (default) | `127.0.0.1:$MYSQL80_PORT` (default `3380`) | `root` / `$MYSQL_ROOT_PASSWORD` |
| MySQL 8.4 | `127.0.0.1:$MYSQL84_PORT` (default `3384`) | `root` / `$MYSQL_ROOT_PASSWORD` |
| phpMyAdmin | `http://localhost:$PHPMYADMIN_PORT` (default `8080`) | `root` / `$MYSQL_ROOT_PASSWORD` |
| Portainer CE | `https://localhost:$PORTAINER_PORT` (default `9443`) | admin set on first boot |
| Elasticsearch | `http://127.0.0.1:$ES_PORT` (default `9200`) | none (local dev security disabled) |
| Kibana | `http://localhost:$KIBANA_PORT` (default `5602`) | none |
| OpenSearch | `http://127.0.0.1:$OS_PORT` (default `9201`) | none (local dev security disabled) |
| OpenSearch Dashboards | `http://localhost:$OS_DASHBOARDS_PORT` (default `5601`) | none |
| Mailpit SMTP | `127.0.0.1:$MAILPIT_SMTP_PORT` (default `1025`) | — |
| Mailpit web UI | `http://localhost:$MAILPIT_HTTP_PORT` (default `8025`) | — |
| MailHog (optional, profile) | `127.0.0.1:$MAILHOG_SMTP_PORT` / `:$MAILHOG_HTTP_PORT` (defaults `1026/8026`) | — |

### Inside the Docker network (`local`)

Containers address each other by **service name**:

| Hostname | Port | Use |
|----------|------|-----|
| `nginx` | 80 | web entry point |
| `php82` `php83` `php84` `php85` | 9000 | PHP-FPM |
| `mysql80` `mysql84` | 3306 | databases |
| `elasticsearch` | 9200 | search |
| `opensearch` | 9200 | search |
| `mailhog` | 1025 / 8025 | SMTP / UI |

Unknown hostnames answered by nginx return `404`.

---

## Quick start

```bash
cd ~/mastery-stack

# 1. Install/validate and start
./masterystack install
./masterystack start

# 2. Register a project
./masterystack site add shop.test magento 8.3 shop
./masterystack site add api.test laravel 8.4 api

# 3. Useful commands
./masterystack status
./masterystack logs nginx
./masterystack php 8.4
./masterystack search opensearch
./masterystack optional redis up
./masterystack db backup mysql80 shop

# 4. Open the site
#    http://shop.test
#    http://api.test
```

`./bin/mastery` remains available for advanced/low-level commands; `./bin/dev`
keeps the legacy simple workflow.

The PHP-FPM workers run as **your host user** (UID/GID auto-detected), so files
created under `data/` stay owned by you — no `sudo` needed after setup.

---

## The `masterystack` CLI

Simple commands:
- `./masterystack install` — dependency checks, `.env` bootstrap, build core images
- `./masterystack start|stop|restart|status`
- `./masterystack logs [service]`
- `./masterystack validate` — env/docker/compose checks
- `./masterystack php <8.2|8.3|8.4|8.5>` — set `DEFAULT_PHP`
- `./masterystack search <opensearch|elasticsearch|all|off>`
- `./masterystack optional <redis|rabbitmq|valkey|mailhog|node> <up|down>`
- `./masterystack db backup|restore ...`

## The `dev` command

```text
Stack
  dev up [service...]            start everything (builds on first run)
  dev down                       stop everything
  dev build [service...]         rebuild images
  dev ps | logs [svc] | restart [svc]

Sites (nginx vhost + /etc/hosts entry)
  dev site add <domain> <magento|laravel> <php 8.2|8.3|8.4|8.5> [folder-in-data]
  dev site rm  <domain>

Run commands inside a project (as your user)
  dev exec <php 8.3> <folder> <cmd...>
  dev sh   <php 8.3> [folder]

Databases (mysql80 | mysql84)
  dev db create <server> <db>
  dev db import <server> <db> <file>
  dev db export <server> <db>
  dev db cli    <server> [db]
```

Use `dev up <service>` / `dev build <service>` to act on a single container,
e.g. `dev up opensearch`.

---

## Working with sites

A site is defined by a generated nginx vhost in `config/nginx/conf.d/<domain>.conf`,
based on a template in `config/nginx/templates/`:

- `magento.conf.tpl` — Magento 2 only: `<project>/pub`, static/media rewrites, protected media dirs, limited PHP entrypoints. **Not generic PHP.**
- `laravel.conf.tpl` — `<project>/public`, front-controller routing.
- `symfony.conf.tpl` — `<project>/public`, Symfony front controller (`index.php`) rules.
- `wordpress.conf.tpl` — `<project>` (WP root), upload PHP execution denied.
- `custom.conf.tpl` — `<project>/public`, generic front-controller PHP app.

`dev site add` substitutes domain/project/PHP/timeouts, adds `127.0.0.1 <domain>` to `/etc/hosts`, and reloads nginx. Bare domains get `.test` automatically.

```bash
./bin/mastery site add shop.test magento 8.3 shop
./bin/mastery site add api.test  laravel 8.4 api
./bin/mastery site add app.test  symfony 8.4 app
./bin/mastery site add blog.test wordpress 8.3 blog
./bin/mastery site add legacy    custom 8.2 legacy
./bin/mastery site rm  shop.test
```

Use any hostname you like (`.test`, `.localhost`, etc.). Project source lives in
`data/<folder>`.

---

## Working with databases

**Default DB:** `mysql80` (MySQL 8.0). `mysql84` (8.4) is also available. Both use
`utf8mb4`, `root`/`$MYSQL_ROOT_PASSWORD`, persistent Docker volumes, and mount
`dump/` at `/dump`. Host ports are configurable to avoid conflicts with existing Ubuntu MySQL.

### Connection details

| From | Host | Port | User | Password | Notes |
|------|------|------|------|----------|-------|
| Host app / GUI | `127.0.0.1` | `$MYSQL80_PORT` (3380) | `root` | `$MYSQL_ROOT_PASSWORD` | mysql84: `$MYSQL84_PORT` (3384) |
| Docker container (same network) | `mysql80` | `3306` | `root` | `$MYSQL_ROOT_PASSWORD` | mysql84: host `mysql84`, port `3306` |
| phpMyAdmin | `mysql80` or `mysql84` | `3306` | `root` | `$MYSQL_ROOT_PASSWORD` | http://localhost:$PHPMYADMIN_PORT (default 8080), `PMA_ARBITRARY=1` |

### Commands

```bash
./bin/mastery db create mysql80 shop
./bin/mastery db import mysql80 shop shop.sql.gz    # streams .sql/.sql.gz, --max_allowed_packet=256M
./bin/mastery db export mysql84 api                 # dump/api-<date>.sql.gz
./bin/mastery db cli    mysql80 shop
```

Standalone scripts (same behavior, useful in CI/cron):
```bash
./scripts/db-backup.sh mysql80 shop [out.sql.gz]
./scripts/db-restore.sh mysql80 shop dump/shop.sql.gz
```

### Large Magento imports

`dev db import` / `scripts/db-restore.sh` stream files (no shell buffering), support `.sql.gz`, and pass `--max_allowed_packet=256M`. Server-side `max_allowed_packet=256M` is set in `config/mysql/80.cnf` and `84.cnf`. For very large dumps, prefer CLI import over phpMyAdmin; phpMyAdmin limits are configurable via `PHPMYADMIN_UPLOAD_LIMIT/MEMORY_LIMIT/MAX_EXECUTION_TIME`.

### Initialization scripts

Place `.sh`/`.sql`/`.sql.gz` in `config/mysql/init/80` or `init/84`. They run only on first init (empty volume). See `config/mysql/init/README.md`.

---

## Search engines

Independent optional profiles in `compose/search.yml`. Both are single-node, local-only (`127.0.0.1`), persistent volumes, configurable JVM heap, healthchecks, dev-security disabled. Engine/dashboard versions follow the same `ES_VERSION`/`OS_VERSION`.

| Stack | Containers | Version var | Host ports | Notes |
|-------|------------|-------------|------------|-------|
| Elasticsearch | `elasticsearch`, `kibana` | `ES_VERSION` | `$ES_PORT`→9200, `$KIBANA_PORT`→5601 | Kibana uses same ES version |
| OpenSearch | `opensearch`, `opensearch-dashboards` | `OS_VERSION` | `$OS_PORT`→9200, `$OS_DASHBOARDS_PORT`→5601 | Dashboards uses same OS version |

Start either or both:
```bash
./bin/mastery search up opensearch
./bin/mastery search up elasticsearch
./bin/mastery search up all
```

### Magento 2 search configuration

From inside Docker network (app container): host `elasticsearch` or `opensearch`, port `9200`.
From host: `127.0.0.1:$ES_PORT` / `127.0.0.1:$OS_PORT`.

```bash
# Elasticsearch 8.x (Magento 2.4.7+)
bin/magento setup:install ... --search-engine=elasticsearch8 \
  --elasticsearch-host=elasticsearch --elasticsearch-port=9200 --elasticsearch-index-prefix=magento2

# Elasticsearch 7.17.x (Magento 2.4.4-2.4.6) - set ES_VERSION=7.17.25, rebuild
--search-engine=elasticsearch7 --elasticsearch-host=elasticsearch --elasticsearch-port=9200

# OpenSearch (Magento 2.4.6+)
bin/magento setup:install ... --search-engine=opensearch \
  --opensearch-host=opensearch --opensearch-port=9200 --opensearch-index-prefix=magento2
```

Existing install: `bin/magento config:set catalog/search/engine opensearch` and set host/port/prefix keys, then `bin/magento indexer:reindex catalogsearch_fulltext`.

---

## PHP & Magento compatibility

| PHP | Best for |
|-----|----------|
| **8.2** | Magento 2.4.7 |
| **8.3** | Magento 2.4.7 / 2.4.8 |
| **8.4** | Magento 2.4.8 |
| **8.5** | Laravel only |

Every PHP image ships Composer 2, Xdebug (disabled by default), OPcache, Node.js/npm,
msmtp (relayed to MailHog), and common extensions for Magento 2, Laravel, Symfony, WordPress:
`bcmath calendar exif gd intl mysqli opcache pcntl pdo_mysql redis soap sockets sodium xsl zip`.

PHP config is layered: `config/php/php.ini` (shared) + `config/php/<version>/php.ini` (per-version).
`PHP_MEMORY_LIMIT`, `PHP_MAX_EXECUTION_TIME`, `XDEBUG_MODE` are configurable via `.env`.
Enable Xdebug per request with `XDEBUG_TRIGGER=1` (client: `host.docker.internal:9003`).

Nginx vhosts select PHP-FPM by service name (`php82`..`php85`) via `dev site add ... <php>`.
See `config/php/README.md` for adding future PHP versions.

Search-engine guidance: Magento 2.4.7+ uses Elasticsearch 8.x; 2.4.4–2.4.6 need
Elasticsearch 7.17.x (`ES_VERSION=7.17.25`). OpenSearch 2.x is supported on
recent 2.4.x releases. Always confirm the exact matrix against Adobe's system
requirements for your version.

---

## Configuration

All per-service configuration lives under `config/` and is mounted read-only by
Compose:

- **PHP** — shared defaults in `config/php/php.ini`; per-version overrides in `config/php/<version>/php.ini`. Memory/execution/Xdebug tunable via `.env`. See `config/php/README.md`.
- **MySQL** — `config/mysql/80.cnf`, `config/mysql/84.cnf` (charset, buffer pool, packet size).
- **nginx** — common config rendered from `config/nginx/templates/00-common.conf.tpl`; per-site vhosts generated from `config/nginx/templates/*.conf.tpl`. See `config/nginx/README.md`.
- **Search images** — `config/elasticsearch/Dockerfile`, `config/opensearch/Dockerfile`.

Versions and secrets live in `.env`:

| Variable | Default | Purpose |
|----------|---------|---------|
| `HOST_UID` / `HOST_GID` | auto-set by `dev` | PHP worker ownership (matches your user) |
| `HTTP_PORT` | `80` | nginx host port |
| `MYSQL80_PORT` | `3380` | MySQL 8.0 host port |
| `MYSQL84_PORT` | `3384` | MySQL 8.4 host port |
| `PHPMYADMIN_PORT` | `8080` | phpMyAdmin host port |
| `MAILPIT_HTTP_PORT` | `8025` | Mailpit web UI host port |
| `MAILPIT_SMTP_PORT` | `1025` | Mailpit SMTP host port |
| `MAILHOG_HTTP_PORT` | `8026` | MailHog web UI host port (optional profile) |
| `MAILHOG_SMTP_PORT` | `1026` | MailHog SMTP host port (optional profile) |
| `NODE_VERSION` | `22` | Node.js container version (optional profile) |
| `NODE_PORT` | `5173` | Node dev server host port |
| `PORTAINER_PORT` | `9443` | Portainer HTTPS host port (localhost-only) |
| `ES_PORT` | `9200` | Elasticsearch host port |
| `OS_PORT` | `9201` | OpenSearch host port |
| `OS_DASHBOARDS_PORT` | `5601` | OpenSearch Dashboards host port |
| `OS_JAVA_HEAP` | `512m` | OpenSearch JVM heap (Xms/Xmx) |
| `ES_JAVA_HEAP` | `512m` | Elasticsearch JVM heap (Xms/Xmx) |
| `KIBANA_PORT` | `5602` | Kibana host port |
| `PHP_MEMORY_LIMIT` | `2G` | PHP `memory_limit` for all PHP services |
| `PHP_MAX_EXECUTION_TIME` | `600` | PHP `max_execution_time` for all PHP services |
| `XDEBUG_MODE` | `off` | Xdebug mode (`off`, `debug`, `develop`, `coverage`, ...) |
| `NGINX_CLIENT_MAX_BODY_SIZE` | `256M` | nginx `client_max_body_size` |
| `NGINX_FASTCGI_READ_TIMEOUT` | `600s` | nginx/fastcgi read timeout |
| `NGINX_FASTCGI_CONNECT_TIMEOUT` | `60s` | fastcgi connect timeout |
| `MYSQL_ROOT_PASSWORD` | `change-me` | MySQL `root` password |
| `PHPMYADMIN_UPLOAD_LIMIT` | `512M` | phpMyAdmin upload limit |
| `PHPMYADMIN_MEMORY_LIMIT` | `1024M` | phpMyAdmin memory limit |
| `PHPMYADMIN_MAX_EXECUTION_TIME` | `600` | phpMyAdmin max execution time |
| `REDIS_PORT` | `6379` | Redis host port (optional profile) |
| `REDIS_PASSWORD` | `redis` | Redis password |
| `REDIS_MAXMEMORY` | `256mb` | Redis max memory |
| `REDIS_MAXMEMORY_POLICY` | `allkeys-lru` | Redis eviction policy |
| `RABBITMQ_PORT` | `5672` | RabbitMQ AMQP host port |
| `RABBITMQ_MANAGEMENT_PORT` | `15672` | RabbitMQ Management UI host port |
| `RABBITMQ_USER` / `RABBITMQ_PASSWORD` | `mastery` | RabbitMQ credentials |
| `RABBITMQ_VHOST` | `/` | RabbitMQ vhost |
| `VALKEY_PORT` | `6380` | Valkey host port (optional profile) |
| `VALKEY_PASSWORD` | `valkey` | Valkey password |
| `VALKEY_MAXMEMORY` | `256mb` | Valkey max memory |
| `VALKEY_MAXMEMORY_POLICY` | `allkeys-lru` | Valkey eviction policy |
| `ES_VERSION` | `8.17.0` | Elasticsearch image version |
| `OS_VERSION` | `2.19.0` | OpenSearch image version |

Change `MYSQL_ROOT_PASSWORD` **before the first start** if you want something
other than the default.

---

## Environment variables & secrets

- Runtime configuration is read from `.env`, which `bin/mastery` creates from the
  committed `.env.example`.
- **`.env` is git-ignored and must never be committed.** It may hold passwords.
- `data/` and `dump/` are also git-ignored; never commit project files, database
  dumps, or credentials.
- To change a default, edit `.env.example` (documented, secret-free) and your
  local `.env`.

---

## Updating

`bin/mastery` and the Compose files are updated by pulling the repository. To update
images and versions:

```bash
# Rebuild all custom images against the latest base layers
./bin/mastery build --pull
./bin/mastery up

# Update one service
./bin/mastery build --pull php83
```

### Bump a version

1. Edit `.env` (for example `ES_VERSION` or `OS_VERSION`).
2. Rebuild that image: `./bin/mastery build elasticsearch` / `./bin/mastery build opensearch`.
3. Start it: `./bin/mastery up elasticsearch` / `./bin/mastery up opensearch`.

Elasticsearch/OpenSearch cannot reuse a data volume across incompatible major
versions. When switching majors, remove the old volume first (this deletes the
index):

```bash
docker compose rm -sf elasticsearch
docker volume rm mastery-stack_es_data      # or mastery-stack_os_data
```

> MySQL and search data live in named Docker volumes (`mysql80_data`,
> `mysql84_data`, `es_data`, `os_data`). Project files live in `data/`.

---

## Troubleshooting

| Symptom | Fix |
|---------|-----|
| `port is already allocated` on `HTTP_PORT` (default `80`) | Stop host nginx/Apache, or change `HTTP_PORT` in `.env`. |
| Site returns `404` | The domain has no vhost yet — run `dev site add ...` (or check the spelling matches `/etc/hosts`). |
| `dev site add` fails on `/etc/hosts` | It needs `sudo`; it also assumes Linux. |
| PHP 8.5 image fails to build | An extension isn't available yet — remove it from `config/php/Dockerfile` and `dev build php85`. |
| Permission denied writing in `data/` | Run `./bin/mastery up` once so UID/GID in `.env` match your user, then rebuild PHP images. |
| Low memory | Start only one search engine, or fewer PHP versions/services. |
| Need a clean slate | `./bin/mastery down` stops containers; `docker compose down -v` also **deletes database/search data**. |

---

## Contributing

Contributions are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

[MIT](LICENSE) © Magento Mastery

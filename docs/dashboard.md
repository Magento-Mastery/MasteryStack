# Default dashboard

This document describes the read-only status page at `http://localhost` for the
local MasteryStack: its data sources, nginx integration, security boundary, and
verification steps.

<img src="images/dashboard.png" alt="MasteryStack dashboard showing service health, services, PHP runtime, databases, and sites" width="960">

## Goals

- Serve a default page at `http://localhost` (or `http://localhost:${HTTP_PORT}`).
- Show stack data without reading `.env` or displaying credentials.
- Keep every published port on `127.0.0.1`.
- Keep every generated site vhost working while the dashboard serves only
  `localhost` and `127.0.0.1`; other unmatched hosts are rejected.
- Use plain PHP, HTML, CSS, and vanilla JavaScript. No package manager, build
  step, CDN, or external asset.
- Do not mount the Docker socket into nginx or any PHP container.

## Nginx behavior

`config/nginx/templates/00-common.conf.tpl` renders
`config/nginx/conf.d/00-common.conf` with two server blocks:

```nginx
# Dashboard for localhost only
server {
    listen 80;
    server_name localhost 127.0.0.1;
    # ...
}

# Reject every other unmatched host
server {
    listen 80 default_server;
    server_name _;
    return 404;
}
```

Generated site vhosts use `listen 80;` with an explicit `server_name`. Nginx
therefore sends a request to a matching site vhost when the `Host` header
matches. Per-site vhosts keep priority for their own domains.

The dashboard answers only requests whose `Host` header is `localhost` or
`127.0.0.1`. The `default_server` block rejects every other host that does not
match a site vhost with a `404`.

Add both blocks to `config/nginx/templates/00-common.conf.tpl`; the existing
render step writes `config/nginx/conf.d/00-common.conf`.

## Serving the page

File and mount layout:

| Path | Purpose |
|---|---|
| `dashboard/index.php` | Server-rendered dashboard shell |
| `dashboard/dashboard.php` | JSON status endpoint (`Cache-Control: no-store`) |
| `dashboard/collectors.php` | Allowlisted probes and read-only parsers |
| `dashboard/assets/dashboard.css` | Local light/dark console styles |
| `dashboard/assets/dashboard.js` | Local refresh, navigation, and rendering logic |

Mount `./dashboard` read-only at `/var/www-dashboard` in nginx and in the
dedicated `dashboard` service. Mount `./config/nginx/conf.d` read-only at
`/var/www-dashboard-nginx` in the `dashboard` service for virtual-host
discovery. Mount `./data` read-only at `/var/www` in the `dashboard` service so
site health can check that a generated document root exists. The dashboard only
calls `is_dir()` on roots under `/var/www`; it never reads project files.

Each `php82`-`php85` service writes a runtime snapshot to the shared
`php_runtime` volume at `/run/masterystack/php-<major>.<minor>.json` during
entrypoint startup. The `dashboard` service mounts the same volume read-only.
The snapshot contains the PHP version, loaded extensions, and the same limits
already exposed for the dashboard runtime. It contains no environment values,
credentials, or user data. The volume directory is root-owned and the PHP
application user cannot write to it, so a site cannot forge dashboard data.
The dashboard reads a snapshot only while that service's TCP probe is `up`, so
stopped services are reported from live probes instead of stale files.

The dashboard service uses the same PHP 8.3 image as `php83` but is
isolated so site PHP never receives dashboard environment variables. The
dashboard vhost uses:

```nginx
root /var/www-dashboard;
set $php dashboard:9000;
```

If `HTTP_PORT` is not `80`, the canonical URL becomes
`http://localhost:${HTTP_PORT}`. Published ports remain bound to
`127.0.0.1`; do not change the `nginx` port mapping. Document
`http://127.0.0.1:${HTTP_PORT}` as the fallback where `localhost` resolves to
IPv6 first.

Only the `dashboard` service receives the extra dashboard variables:
`MYSQL_ROOT_PASSWORD` for the database inventory and the `DASHBOARD_*_PORT`
values used to report host ports and tool URLs. Site PHP services receive
neither. No `.env` file is mounted and no Docker socket is exposed.

## Data collection boundary

`dashboard.php` runs PHP collectors on each request. They make fixed,
allowlisted TCP/HTTP probes, read generated nginx configs and PHP runtime
snapshots read-only, and check document-root existence under the read-only
`./data` mount. They do not read Docker, mount the Docker socket, or read
`.env`, and they never return credentials.

The collector must never:

- copy `.env` or any environment value into the output
- include service `environment`, `command`, `healthcheck.test`, labels, or
  resolved passwords
- include database passwords, DSNs, tokens, or private paths
- surface raw exception text or stack traces

Database names and sizes use a short PDO connection to `mysql80` and `mysql84`
only when the TCP probe says the server is up. Authentication or query failures
return `unknown`, never exception text or credentials. The collector builds a
whitelist object; it does not serialize arbitrary Compose or Docker data.

## Data items and sources

| Dashboard item | Source | Display rule |
|---|---|---|
| Default PHP | `DEFAULT_PHP` passed to the `dashboard` service | Site default version, or `unknown` |
| Service health | Parallel TCP/HTTP probes with 0.5-0.8 second timeouts | `up`, `down`, `not enabled`, or `unknown` |
| PHP runtimes | `php_runtime` snapshots written by each `php*` entrypoint, plus live TCP state | Dashboard runtime first, then `php82`-`php85`; stopped runtimes report no snapshot |
| PHP version | `PHP_VERSION` in the running container or snapshot | Short version |
| PHP extensions | `get_loaded_extensions()` or snapshot | Sorted, de-duplicated list; missing extensions are marked against the union of all runtimes |
| PHP limits | `ini_get()` or snapshot for memory, execution, input, and upload limits | Key limits only |
| Nginx version | FastCGI `SERVER_SOFTWARE` | Version only |
| MySQL versions | `SELECT VERSION()` over PDO when reachable | `unknown` when down or authentication fails |
| MySQL databases | `information_schema.schemata` and table sizes | Name, size in bytes, system-schema flag |
| Virtual hosts | Generated `config/nginx/conf.d/*.conf` | Skip `00-common.conf`; domain, resolved root, PHP version |
| Site health | Parallel HEAD requests to `http://nginx/` with the vhost `Host` header, plus PHP state and document-root check | `up` for HTTP 200-399, `down` otherwise; a connected timeout is `unknown` |
| Published ports | `DASHBOARD_*_PORT` variables passed to `dashboard` | Host `127.0.0.1` and container port |
| Tool links | The same port variables | Local URLs only; no credentials |

Core probes cover `nginx` on 80, `dashboard` on 9000, `php82`-`php85` on 9000,
MySQL on 3306, Mailpit on 8025, phpMyAdmin on 80, and Portainer on 9443.
Optional probes cover MailHog, Node, Redis, RabbitMQ management on 15672,
Valkey, OpenSearch, Elasticsearch, and their dashboards.

DNS failure marks a core service `down` and an optional service `not enabled`.
Connection failures are `down`; a connection that succeeds but produces no
health response is `unknown`.

## JSON shape

The endpoint returns this contract. `mysql[].databases` and `vhosts` are `null`
when the collector cannot determine them.

```json
{
  "generated_at": "2026-12-04T12:00:00+00:00",
  "default_php": "8.3",
  "php": [
    {
      "service": "dashboard",
      "state": "up",
      "version": "8.3.37",
      "extensions": ["bcmath", "curl", "pdo_mysql"],
      "limits": {
        "memory_limit": "2G",
        "max_execution_time": "600",
        "max_input_time": "60",
        "upload_max_filesize": "2M",
        "post_max_size": "8M",
        "max_input_vars": "1000"
      }
    },
    {
      "service": "php82",
      "state": "up",
      "version": "8.2.36",
      "extensions": ["bcmath", "curl", "pdo_mysql"],
      "limits": {"memory_limit": "2G"}
    },
    {
      "service": "php85",
      "state": "down",
      "version": "unknown",
      "extensions": [],
      "limits": {}
    }
  ],
  "nginx": {"version": "1.30.8"},
  "services": [
    {"name": "nginx", "kind": "core", "state": "up"},
    {"name": "dashboard", "kind": "core", "state": "up"},
    {"name": "redis", "kind": "optional", "profile": "redis", "state": "not enabled"}
  ],
  "mysql": [
    {
      "service": "mysql80",
      "port": 3380,
      "state": "up",
      "version": "8.0.46",
      "databases": [
        {"name": "app", "size_bytes": 16384, "system": false},
        {"name": "information_schema", "size_bytes": 0, "system": true}
      ]
    }
  ],
  "vhosts": [
    {
      "domain": "shop.test",
      "domains": ["shop.test"],
      "root": "/var/www/shop/pub",
      "php": "8.3",
      "file": "shop.test.conf",
      "health": {
        "php_service": "php83",
        "php": "up",
        "root_exists": true,
        "responds": {"state": "up", "code": 200}
      }
    }
  ],
  "ports": [
    {"service": "nginx", "host": "127.0.0.1", "port": 80, "container_port": 80}
  ],
  "links": {
    "dashboard": "http://127.0.0.1:80",
    "mailpit": "http://127.0.0.1:8025",
    "phpmyadmin": "http://127.0.0.1:8080"
  }
}
```

The PHP layer only renders fields it knows. It does not execute shell commands,
inspect Docker, or open `.env`.

## Status freshness

Every request performs live probes for service and site health. There is no
cached service state to go stale. Probes run in parallel and are capped at
800 milliseconds. PHP runtime snapshots are written at container start and are
read only when that service is up, so a stopped runtime is reported as `down`
without waiting on its files. MySQL queries run only after
a successful TCP probe and use a one-second PDO timeout. A stack with stopped
services returns in milliseconds and never reveals raw errors.

The page auto-refreshes every 15 seconds while visible and includes a manual
refresh button. Site and database lists have local search filters. Copy buttons
copy connection host:port values and CLI commands; disabled services show the
exact Docker Compose start command for display only. The page never executes
commands.

## Optional live probes

Fixed allowlist, no user input:

| Target | Probe |
|---|---|
| `nginx` | TCP 80 |
| `dashboard`, `php82`, `php83`, `php84`, `php85` | TCP 9000 |
| `mysql80`, `mysql84` | TCP 3306 |
| `mailpit` | HTTP 8025 `/livez` |
| `mailhog` | HTTP 8025 |
| `phpmyadmin` | HTTP 80 |
| `portainer` | TCP 9443 |
| `node` | TCP 5173 |
| `redis`, `valkey` | TCP 6379 |
| `rabbitmq` | HTTP 15672 |
| `opensearch`, `elasticsearch` | HTTP 9200 `/_cluster/health` |
| `opensearch-dashboards`, `kibana` | HTTP 5601 `/api/status` |

Probes fail closed and never surface raw exception text, stack traces, or
credentials.

## Security constraints

- No Docker socket mount in nginx or any PHP service.
- No `.env` file mounted into nginx or the dashboard PHP tree.
- Only the `dashboard` service receives the dashboard variables, including
  `MYSQL_ROOT_PASSWORD`; site PHP services and optional service passwords are
  never passed.
- Passwords, tokens, DSNs, and exception text never enter the JSON.
- Disabled service start and log commands are static strings derived from the
  service inventory. Core services use `./masterystack start <service>`;
  optional services use `./masterystack optional <service> up` or
  `./masterystack search <engine>`. The browser can display or copy them, but
  never executes them.
- The dashboard tree, generated nginx configs, `./data`, and the PHP runtime
  snapshot volume are mounted read-only. Runtime snapshots are written by each
  PHP entrypoint into a root-owned volume directory that the application user
  cannot modify.
- The page has no write actions, no file browser, no arbitrary command runner,
  and no CORS or external requests.
- Send `Cache-Control: no-store` on HTML and JSON responses.
- Keep both `nginx` and the dashboard response on `127.0.0.1`; do not widen the
  published address.

## Implementation plan

1. Serve the dashboard for `localhost` and `127.0.0.1`, rejecting other
   unmatched hosts. Done.
2. Add `dashboard/index.php` as the page shell. Done.
3. Add allowlisted PHP collectors and `dashboard/dashboard.php`. Done.
4. Mount the dashboard and generated nginx configs read-only in the dedicated
   `dashboard` service. Done.
5. Render the JSON data in the page UI. Done.
6. Add a README link to `http://localhost`. Done.
7. Add the dashboard check to the release checklist. Done.
8. Add 15-second auto-refresh, manual refresh, local site/database search,
   copy actions, and display-only start commands. Done.
9. Add a real dashboard screenshot using demo data. Done.
10. Show every PHP runtime, per-site health, and copyable troubleshooting
    hints. Done.

Edit nginx templates, then regenerate `config/nginx/conf.d/00-common.conf`.
Do not commit generated per-site vhosts. Keep generated site vhosts matching
their own domains ahead of the reject server.

## Verification

- `docker compose --env-file .env.example -f docker-compose.yml config --quiet`
- Add `compose/search.yml` and `compose/optional.yml` profiles for the full
  Compose validation.
- `docker compose exec nginx nginx -t`
- `curl -fsS http://localhost/` returns the dashboard HTML.
- `curl -fsS http://127.0.0.1/` returns the dashboard HTML.
- `curl -fsS http://localhost/dashboard.php` returns valid JSON.
- `curl -fsS -H 'Host: unknown.test' http://127.0.0.1/` returns `404`.
- An existing generated vhost, for example `http://custom.test/`, still works.
- A stopped core service shows `down`; a stopped optional service shows
  `not enabled`.
- Every running `php82`-`php85` entry has a version, extensions, and limits.
  Stopping one runtime shows it as `down` and the dashboard response still
  returns quickly.
- A generated site reports its PHP state, document-root existence, and an HTTP
  response code; a missing root or non-2xx/3xx response is visible in the UI.
- The served `dashboard.js` contains display-only `./masterystack logs` and
  `./masterystack start` hints.
- A stack with MySQL stopped still returns the JSON quickly, with MySQL
  `version` and `databases` set to `unknown` and `null`.
- The JSON contains no password, token, DSN, `.env` key, or exception text.
- `php -l` passes for every dashboard PHP file.
- `php dashboard/collectors.php` prints `collectors ok` from the CLI.
- `docker compose config` shows no `docker.sock` mount on `nginx`, `dashboard`,
  or any `php*` service.

## Out of scope

- Editing files, databases, containers, or services from the browser.
- Authentication. The page is local-only and read-only.
- Changing the refresh interval from the UI. Auto-refresh is fixed at 15
  seconds and pauses while the page is hidden.
- Production hosting. The dashboard follows the local-development security
  model in `SECURITY.md`.

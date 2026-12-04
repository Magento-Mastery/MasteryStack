# Default dashboard plan

This document plans a read-only status page at `http://localhost` for the local
MasteryStack. It describes the data sources, the nginx integration, the security
boundary, and the verification steps. It does not add feature code.

## Goals

- Serve a default page at `http://localhost` (or `http://localhost:${HTTP_PORT}`).
- Show stack data without reading `.env` or displaying credentials.
- Keep every published port on `127.0.0.1`.
- Keep the existing nginx default server and every generated vhost working.
- Use plain PHP, HTML, CSS, and vanilla JavaScript. No package manager, build
  step, CDN, or external asset.
- Do not mount the Docker socket into nginx or any PHP container.

## Nginx behavior today

`config/nginx/templates/00-common.conf.tpl` renders
`config/nginx/conf.d/00-common.conf` with:

```nginx
server {
    listen 80 default_server;
    server_name _;
    return 404;
}
```

Generated site vhosts use `listen 80;` with an explicit `server_name`. Nginx
therefore sends a request to a matching site vhost when the `Host` header
matches, and falls back to the default `404` server for every unknown host.

The dashboard must not replace that fallback. It will be a **named** server:

```nginx
server {
    listen 80;
    server_name localhost 127.0.0.1;
    # ...
}
```

Because it is not marked `default_server`, the existing `00-common.conf`
catch-all keeps returning `404` for unknown hosts, and generated vhosts keep
matching their own domains. No generated vhost file changes.

Add the dashboard vhost as `config/nginx/templates/dashboard.conf.tpl`, rendered
to `config/nginx/conf.d/00-dashboard.conf` by the same nginx render step that
writes `00-common.conf`. Keep the existing `00-common.conf` render untouched.

## Serving the page

Proposed file and mount layout:

| Path | Purpose |
|---|---|
| `config/dashboard/public/index.php` | Server-rendered dashboard shell |
| `config/dashboard/public/dashboard.php` | Returns the sanitized JSON payload for refresh |
| `config/dashboard/public/assets/dashboard.css` | Local styles |
| `config/dashboard/public/assets/dashboard.js` | Local refresh and rendering logic |
| `data/.masterystack/dashboard.json` | Generated, sanitized snapshot (gitignored) |
| `scripts/dashboard-data.sh` | Host-side collector; writes the snapshot |

Mount `./config/dashboard` read-only at `/var/www-dashboard` in nginx and in the
PHP service selected for the dashboard. Reuse the core `php83` service so no new
container is introduced, and keep the PHP-FPM upstream fixed at `php83:9000`.
The dashboard vhost uses:

```nginx
root /var/www-dashboard/public;
set $php php83:9000;
```

If `HTTP_PORT` is not `80`, the canonical URL becomes
`http://localhost:${HTTP_PORT}`. Published ports remain bound to
`127.0.0.1`; do not change the `nginx` port mapping. Document
`http://127.0.0.1:${HTTP_PORT}` as the fallback where `localhost` resolves to
IPv6 first.

## Data collection boundary

The browser must never talk to Docker. A host-side collector runs with the
user's existing Docker access, reads the stack, writes one sanitized JSON file,
and the dashboard page reads only that file. This keeps the Docker socket out of
nginx and PHP.

The collector must never:

- copy `.env` or any environment value into the output
- write `docker compose config` output verbatim
- include service `environment`, `command`, `healthcheck.test`, labels, or
  resolved passwords
- include database passwords, DSNs, tokens, or private paths

The collector should build a whitelist object. It must not serialize arbitrary
Compose fields. Write atomically with `umask 077`, a temporary file, and `mv`,
then set mode `600`. `data/` is already gitignored.

Suggested command surface:

```bash
./masterystack dashboard refresh   # collect now and rewrite the snapshot
./masterystack status              # also refreshes best-effort
```

`start`, `stop`, `restart`, `site add`, `site rm`, `search`, and `optional`
should refresh best-effort after the action, never blocking or failing the
primary command. A dashboard opened without a snapshot shows a clear
"run ./masterystack dashboard refresh" message instead of an error.

## Data items and sources

| Dashboard item | Source | Display rule |
|---|---|---|
| Stack version | `git describe --tags --always` on the host; fallback to the newest released heading in `CHANGELOG.md` | Version string only; label dirty checkouts |
| Configured services | `docker compose ... config --format json`, `services` keys and `profiles` | Service name and profile only |
| Service status and health | `docker compose ... ps --format json` (`State`, `Health`) | `running`, `exited`, `not started`, `healthy`, `unhealthy`, or `n/a` |
| Service image / version | Compose `services.<name>.image`; where available, a read-only `exec` version probe | Fall back to the image tag when the service is stopped |
| Host ports | Compose resolved `ports` and `docker compose ps` `Publishers` | Show host address and port; verify the address is `127.0.0.1` |
| PHP versions | Compose service keys `php82`–`php85` and build arguments; `php -v` via `docker compose exec` | One row per version; service name and short version |
| PHP extensions | `docker compose exec -T <php-service> php -m` | Sorted, de-duplicated extension list |
| MySQL versions | Compose image tags; `mysql --version` via `docker compose exec` | One row per server; image tag when stopped |
| MySQL databases | `SHOW DATABASES` via `docker compose exec`, authenticated from the host environment | Database names only; mark system schemas; never include credentials |
| Virtual hosts | Generated `config/nginx/conf.d/*.conf`: `server_name`, `root`, and `set $php` | Skip `00-common.conf` and the dashboard vhost; show domain, project root, PHP upstream |
| Mailpit link | Resolved `MAILPIT_HTTP_PORT` from Compose | Link to `http://127.0.0.1:<port>` |
| phpMyAdmin link | Resolved `PHPMYADMIN_PORT` from Compose | Link to `http://127.0.0.1:<port>` |
| Portainer link | Resolved `PORTAINER_PORT` from Compose | Link to `https://127.0.0.1:<port>` |
| OpenSearch and Dashboards | Compose `opensearch` profile, `OS_PORT`, `OS_DASHBOARDS_PORT`, and container state | Show state and links even when stopped |
| Elasticsearch and Kibana | Compose `elasticsearch` profile, `ES_PORT`, `KIBANA_PORT`, and container state | Show state and links even when stopped |
| Redis | Compose `redis` profile, `REDIS_PORT`, container state | No password, no connection string with credentials |
| Valkey | Compose `valkey` profile, `VALKEY_PORT`, container state | No password |
| RabbitMQ | Compose `rabbitmq` profile, `RABBITMQ_PORT`, `RABBITMQ_MANAGEMENT_PORT`, container state | No user or password; management link only |
| MailHog | Compose `mailhog` profile, `MAILHOG_HTTP_PORT`, container state | UI link only |
| Node tooling | Compose `node` profile, `NODE_PORT`, container state | Mark the dev-server URL as available only while a `./bin/mastery node ... dev` run is active |

Configured services and profiles come from Compose, so optional services appear
even when they have never been started. Running state comes from
`docker compose ps`. This lets the page distinguish "not started" from "started
and stopped".

## Snapshot shape

The JSON contract is intentionally small and public:

```json
{
  "generated_at": "2026-12-04T12:00:00Z",
  "stack_version": "1.0.0",
  "services": [
    {
      "name": "nginx",
      "image": "nginx:1.30.8-alpine",
      "version": "1.30.8",
      "state": "running",
      "health": "n/a",
      "profiles": [],
      "ports": [{"host": "127.0.0.1", "port": 80}]
    }
  ],
  "php": [
    {
      "service": "php83",
      "version": "8.3.37",
      "extensions": ["bcmath", "gd", "intl"]
    }
  ],
  "mysql": [
    {
      "service": "mysql84",
      "version": "8.4.13",
      "port": 3384,
      "databases": ["app", "information_schema", "mysql"]
    }
  ],
  "vhosts": [
    {
      "domain": "shop.test",
      "root": "/var/www/shop/pub",
      "php": "8.3",
      "type": "magento"
    }
  ],
  "links": {
    "mailpit": "http://127.0.0.1:8025",
    "phpmyadmin": "http://127.0.0.1:8080",
    "portainer": "https://127.0.0.1:9443"
  },
  "optional": [
    {"name": "redis", "profile": "redis", "state": "stopped", "port": 6379}
  ]
}
```

The PHP layer validates the file exists, decodes it, and only renders fields it
knows. It does not execute shell commands, inspect Docker, or open `.env`.

## Status freshness

The snapshot is a point-in-time view. To avoid showing stale Docker state, the
page also performs short, allowlisted TCP probes from PHP to internal service
names and ports with a 0.5–1 second timeout. Probes are informational:
`reachable` or `no response`. The page shows both `generated_at` and the probe
result so a stopped container is not confused with an old snapshot.

Do not add a web-triggered collector endpoint. That would put Docker access
behind a browser request. Use the CLI for collection.

## Optional live probes

Fixed allowlist, no user input:

| Target | Probe |
|---|---|
| `mysql80`, `mysql84` | TCP 3306 |
| `mailpit` | TCP 1025 and HTTP 8025 |
| `redis` | TCP 6379 |
| `valkey` | TCP 6379 |
| `rabbitmq` | TCP 5672 and HTTP 15672 |
| `opensearch` | HTTP 9200 |
| `elasticsearch` | HTTP 9200 |
| `phpmyadmin` | HTTP 80 |
| `portainer` | TCP 9443 |
| `node` | TCP 5173 |

Probes must fail closed and never surface raw exception text, stack traces, or
credentials.

## Security constraints

- No Docker socket mount in nginx or any PHP service.
- No `.env` file mounted into nginx or the dashboard PHP tree.
- The collector strips values it does not need; passwords never enter the JSON.
- The snapshot is mode `600`, written atomically, and stays under `data/`
  (already gitignored).
- The dashboard tree is mounted read-only.
- The page has no write actions, no file browser, no arbitrary command runner,
  and no CORS or external requests.
- Send `Cache-Control: no-store` on HTML and JSON responses.
- Keep both `nginx` and the dashboard response on `127.0.0.1`; do not widen the
  published address.
- If a database probe needs authentication, use the host environment for the
  duration of the collector and never print it. Prefer showing database names
  from a collector query over storing credentials anywhere.

## Implementation plan

1. Add `config/dashboard/public/` with the PHP shell, CSS, JS, and the JSON
   endpoint.
2. Add `config/nginx/templates/dashboard.conf.tpl` and render it to
   `config/nginx/conf.d/00-dashboard.conf`.
3. Add the read-only `config/dashboard` mount to nginx and `php83`.
4. Add `scripts/dashboard-data.sh` with the whitelist collector.
5. Add `./masterystack dashboard refresh` and best-effort refresh hooks to the
   lifecycle commands.
6. Add a README and installation-guide link to `http://localhost`.
7. Add the dashboard check to the release checklist.

Do not change the `00-common.conf` default server block or the generated vhost
templates.

## Verification

- `docker compose --env-file .env.example -f docker-compose.yml config --quiet`
- `docker compose exec nginx nginx -t`
- `curl -fsS http://localhost/` returns the dashboard HTML.
- `curl -fsS http://localhost/dashboard.php` returns valid JSON.
- `curl -fsS -H 'Host: unknown.test' http://127.0.0.1/` still returns `404`.
- An existing generated vhost, for example `http://custom.test/`, still works.
- A changed `HTTP_PORT` works at `http://localhost:<port>/`.
- Starting and stopping Redis, Valkey, RabbitMQ, MailHog, Node, and search
  updates the displayed state.
- The snapshot contains no password, token, DSN, or `.env` key.
- `stat -c '%a' data/.masterystack/dashboard.json` reports `600`.
- `docker compose config` shows no `docker.sock` mount on `nginx` or `php83`.
- `bash -n` and `shellcheck -S warning scripts/dashboard-data.sh` pass.
- `php -l` passes for every dashboard PHP file.

## Out of scope

- Editing files, databases, containers, or services from the browser.
- Authentication. The page is local-only and read-only.
- Auto-refresh without a CLI run. The page shows the snapshot age instead.
- Production hosting. The dashboard follows the local-development security
  model in `SECURITY.md`.

# Architecture Overview

MasteryStack is a modular Docker Compose environment for local PHP and web development. It keeps one shared service layer (web, PHP, database, mail) and adds optional search, cache, queue, and tooling services through Compose profiles.

## Component map

```mermaid
flowchart TB
  subgraph Host["Host machine"]
    Browser[Browser / IDE / curl]
    Ports[127.0.0.1 published ports]
  end

  subgraph Core["Core Compose stack"]
    Nginx[Nginx<br/>vhosts + PHP upstreams]
    PHP[PHP-FPM<br/>php82 / php83 / php84 / php85]
    Dashboard[Dashboard<br/>status page]
    MySQL[MySQL<br/>mysql80 / mysql84]
    Mailpit[Mailpit<br/>SMTP + UI]
    PMA[phpMyAdmin]
    Portainer[Portainer]
  end

  subgraph Files["Project storage"]
    Data[data/<br/>projects mounted at /var/www]
    Dump[dump/<br/>SQL imports and exports]
  end

  subgraph Optional["Optional profiles"]
    Search[OpenSearch or Elasticsearch<br/>+ dashboards]
    Cache[Redis / Valkey]
    Queue[RabbitMQ]
    Node[Node.js tooling]
    MailHog[MailHog]
  end

  Browser --> Ports --> Nginx
  Browser --> Ports --> Mailpit
  Browser --> Ports --> PMA
  Browser --> Ports --> Portainer
  Nginx --> PHP
  Nginx --> Dashboard
  Nginx --> Data
  Dashboard --> MySQL
  PHP --> Data
  PHP --> MySQL
  PHP --> Mailpit
  PHP --> Search
  PHP --> Cache
  PHP --> Queue
  Node --> Data
  Portainer --> Docker[Docker socket]
  MySQL --> Dump
  Search --> Data
```

## Core services

| Service | Responsibility | State |
|---|---|---|
| `nginx` | One vhost per site, PHP-FPM upstream selection, upload limits, default dashboard | `config/nginx/` |
| `php82`–`php85` | PHP-FPM workers with Composer, Xdebug, OPcache, and shared extensions | `data/`, images |
| `dashboard` | Read-only status page, JSON collectors, and default-server UI | `dashboard/`, `config/nginx/conf.d/` |
| `mysql80`, `mysql84` | MySQL 8.0 and 8.4, root access, `utf8mb4` | named volumes |
| `mailpit` | SMTP catcher and web UI for local email | in-memory |
| `phpmyadmin` | Database UI | stateless |
| `portainer` | Docker management UI | `portainer_data` |

## Optional services

| Compose file | Profiles | Services |
|---|---|---|
| `compose/search.yml` | `opensearch`, `elasticsearch` | Search engine + dashboards |
| `compose/optional.yml` | `redis`, `rabbitmq`, `valkey` | Cache and message broker |
| `docker-compose.yml` | `mailhog`, `node` | Mail compatibility and Node tooling |

Search and optional services are never started by `./masterystack start`. Start them explicitly with `./masterystack search ...` or `./masterystack optional ...`.

## Request flow

1. The browser resolves `project.test` to `127.0.0.1` (added by `site add`).
2. Nginx selects the generated vhost in `config/nginx/conf.d/project.test.conf`.
3. The vhost chooses a PHP-FPM upstream (`php82`–`php85`) and document root:
   - Magento: `/var/www/project/pub`
   - Laravel/Symfony/custom: `/var/www/project/public`
   - WordPress: `/var/www/project`
4. PHP runs as the host UID/GID and reads/writes the project through `/var/www`.
5. Application code reaches MySQL, Mailpit, search, Redis, RabbitMQ, or Valkey by Docker service name on the `local` network.
6. `localhost` and `127.0.0.1` are served by the dashboard, which reads generated vhosts and probes services over the `local` network; other unmatched hosts get a `404`.

## Networking

- One user-defined network: `local`.
- Host-published ports bind to `127.0.0.1` by default.
- Containers resolve each other by service name, for example `mysql80:3306`, `redis:6379`, `mailpit:1025`, `opensearch:9200`.
- Unknown hostnames return the dashboard from the default Nginx server block.

## Persistence

| Volume | Used by |
|---|---|
| `mysql80_data`, `mysql84_data` | Databases |
| `es_data`, `os_data` | Search indexes |
| `redis_data`, `rabbitmq_data`, `valkey_data` | Optional service state |
| `composer_cache`, `npm_cache` | Package caches |
| `portainer_data` | Portainer configuration |

Project files are not in named volumes. They live on the host in `data/` and `dump/`. `docker compose down -v` with only `docker-compose.yml` removes core volumes; search and optional volumes require loading their Compose files. See [Reset services or volumes](../guide/troubleshooting.md#reset-services-or-volumes-destructive).

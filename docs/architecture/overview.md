# Architecture Overview

MasteryStack is a modular Docker Compose environment for local PHP/web development.

## Design

- **Core compose**: `docker-compose.yml` — nginx, PHP-FPM 8.2-8.5, MySQL 8.0/8.4, Mailpit, phpMyAdmin, Portainer.
- **Optional search**: `compose/search.yml` — OpenSearch+Dashboards and Elasticsearch+Kibana, independent profiles.
- **Optional services**: `compose/optional.yml` — Redis, RabbitMQ, Valkey, profiled.
- **Config as code**: `config/<service>/` mounted read-only where possible.
- **Project data**: `data/` mounted into nginx/PHP/node.
- **State**: named Docker volumes for databases, search indices, caches, Portainer.

## Network

Single Docker network `local`. Containers communicate by service name (`mysql80`, `redis`, `mailpit`, `opensearch`). Host-published ports bind to `127.0.0.1` by default.

## Request flow

Browser → nginx vhost (`conf.d/<domain>.conf`) → PHP-FPM upstream (`php82`..`php85`) → app in `/var/www/<project>`.

## Profiles

- Core: starts with `masterystack start`.
- `opensearch` / `elasticsearch`: independent search profiles.
- `redis` / `rabbitmq` / `valkey` / `mailhog` / `node`: optional profiles, never auto-started.

## Persistence

Volumes: `mysql80_data`, `mysql84_data`, `es_data`, `os_data`, `redis_data`, `rabbitmq_data`, `valkey_data`, `npm_cache`, `composer_cache`, `portainer_data`.

# Tested dependency versions

MasteryStack 1.0.0 pins external images to the versions below. The pins live in
`docker-compose.yml`, `compose/search.yml`, `compose/optional.yml`, and
`config/php/Dockerfile`.

| Component | Pinned version | Notes |
|---|---|---|
| Docker Engine | 29.10.0 | Tested host version |
| Docker Compose | v5.8.0 | `docker compose` plugin |
| Nginx | 1.30.8 | `nginx:1.30.8-alpine` |
| PHP | 8.2.36, 8.3.37, 8.4.28, 8.5.13 | `php:<version>-fpm` base images |
| Composer | 2.11.3 | Copied into PHP images |
| install-php-extensions | 2.13.4 | Copied into PHP images |
| Xdebug | 3.5.3 | Installed in PHP images |
| Redis extension | 6.3.0 | Installed in PHP images |
| Node.js (PHP images) | 20.19.2 | Ubuntu package inside the PHP images |
| npm (PHP images) | 9.2.0 | Ubuntu package inside the PHP images |
| MySQL | 8.0.46 / 8.4.13 | `mysql:8.0.46`, `mysql:8.4.13` |
| Mailpit | v1.34.1 | `axllent/mailpit:v1.34.1` |
| MailHog | v1.0.1 | `mailhog/mailhog:v1.0.1` |
| phpMyAdmin | 5.2.3 | `phpmyadmin:5.2.3` |
| Portainer CE | 2.45.4 | `portainer/portainer-ce:2.45.4` |
| Node.js tooling image | 22.23.5 | `node:22.23.5-alpine` |
| Redis | 7.4.12 | `redis:7.4.12-alpine` |
| RabbitMQ | 3.13.7 | `rabbitmq:3.13.7-management-alpine` |
| Valkey | 8.1.12 | `valkey/valkey:8.1.12-alpine` |
| OpenSearch | 2.19.0 | Built from `opensearchproject/opensearch:2.19.0` |
| OpenSearch Dashboards | 2.19.0 | `opensearchproject/opensearch-dashboards:2.19.0` |
| Elasticsearch | 8.17.0 | Built from `docker.elastic.co/elasticsearch/elasticsearch:8.17.0` |
| Kibana | 8.17.0 | `docker.elastic.co/kibana/kibana:8.17.0` |

## Updating pins

1. Change the image tag or build argument in the relevant Compose file or Dockerfile.
2. Run `./tests/integration/run.sh smoke php mysql nginx mailpit` and the affected service checks.
3. Rebuild custom images with `./bin/mastery build --pull`.
4. Update this file and `CHANGELOG.md` in the same change.

Tags are pinned in 1.0.0; image digests are not. Digest pinning is a future hardening step because it must be repeated per architecture.

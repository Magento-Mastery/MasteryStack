# Install MasteryStack on Ubuntu

This guide installs MasteryStack on Ubuntu 22.04+ (or a compatible Linux distribution) with Docker Engine and Docker Compose v2. MasteryStack 1.0.0 was tested on Ubuntu 26.04.1 LTS with Docker 29.10.0 and Compose v5.8.0.

## Requirements

| Requirement | Details |
|---|---|
| Ubuntu 22.04+ | Other modern Linux distributions generally work. |
| Docker Engine | With the Compose v2 plugin (`docker compose`). |
| Git | To clone the repository. |
| `sudo` | Used only for `/etc/hosts` entries created by `site add`. |
| Free ports | HTTP 80 by default; all ports are configurable in `.env`. |
| RAM | 8 GB recommended for Magento plus a search engine. |

## 1. Install Docker

Follow the official Docker Engine instructions for Ubuntu:

<https://docs.docker.com/engine/install/ubuntu/>

Verify the installation:

```bash
docker --version
docker compose version
docker info
```

`docker info` should complete without a permission or daemon error.

## 2. Clone MasteryStack

```bash
git clone https://github.com/Magento-Mastery/MasteryStack.git
cd MasteryStack
```

## 3. Validate and build

```bash
./masterystack validate
./masterystack install
```

`validate` checks Docker, the Compose plugin, `.env`, ports, and the Compose configuration. `install` creates `.env` from `.env.example` if needed and builds the core PHP images. The first build takes a few minutes. Set a strong `MYSQL_ROOT_PASSWORD` in `.env` before the first start.

## 4. Start the stack

```bash
./masterystack start
./masterystack status
```

Core services include Nginx, PHP-FPM 8.2–8.5, MySQL 8.0/8.4, Mailpit, phpMyAdmin, and Portainer. Search engines and optional caching/messaging services are not started by default.

## 5. Open the tools

| Service | URL |
|---|---|
| phpMyAdmin | <http://127.0.0.1:8080> |
| Mailpit | <http://127.0.0.1:8025> |
| Portainer | <https://127.0.0.1:9443> |

The MySQL root password is `MYSQL_ROOT_PASSWORD` in `.env`. Portainer asks you to create an administrator account on first boot.

## 6. Create a site

```bash
mkdir -p data/hello/public
cat > data/hello/public/index.php <<'PHP'
<?php
echo "Hello from PHP " . PHP_VERSION;
PHP

./masterystack site add hello.test custom 8.3 hello
curl -s http://hello.test/
```

`site add` writes an Nginx vhost, adds the domain to `/etc/hosts`, and reloads Nginx. Use a different PHP version by changing the third argument:

```bash
./masterystack site add api.test laravel 8.4 api
```

## 7. Optional services

```bash
# Search
./masterystack search opensearch
./masterystack search elasticsearch

# Cache / queue / mail compatibility / Node
./masterystack optional redis up
./masterystack optional rabbitmq up
./masterystack optional valkey up
./masterystack optional mailhog up
```

Stop optional services with the matching `down` command. `./masterystack stop` stops core services only.

## 8. Update MasteryStack

For a 1.0.x checkout:

```bash
git pull
./masterystack install
./masterystack start
```

For release-to-release upgrades, search-engine major changes, and rollback, see
[Upgrade instructions](../UPGRADING.md). To refresh the pinned external images
and rebuild custom images:

```bash
docker compose -f docker-compose.yml -f compose/search.yml \
  --profile opensearch --profile elasticsearch pull --ignore-buildable
docker compose -f docker-compose.yml -f compose/search.yml \
  --profile opensearch --profile elasticsearch build --pull
```

## Make the CLI global (optional)

```bash
sudo ln -s "$PWD/masterystack" /usr/local/bin/masterystack
```

The script resolves its own repository path, so it works from any directory.

## Troubleshooting

- **Port 80 is busy:** set `HTTP_PORT=8088` in `.env`, then `./masterystack restart`.
- **Docker permission denied:** add your user to the `docker` group, log out, and log back in, or use `sudo` for Docker commands.
- **`site add` cannot edit `/etc/hosts`:** it requires `sudo` and a Linux host.
- **Wrong file ownership:** run `./masterystack stop`, rebuild `php83` with `./bin/mastery build php83`, then start again.

More: [Troubleshooting](troubleshooting.md), [Known limitations](../KNOWN-LIMITATIONS.md), and [Configuration examples](../examples/configuration.md).

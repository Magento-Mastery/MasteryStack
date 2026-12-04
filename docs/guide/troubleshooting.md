# Troubleshooting

Start with:

```bash
./masterystack validate
./masterystack status
./masterystack logs nginx
```

## Docker daemon not reachable

Symptom: `Docker daemon not reachable. Start Docker and retry.`

Fix: start Docker Engine/Desktop and confirm:

```bash
docker info
./masterystack validate
```

## Port already in use

Symptom: `bind: address already in use` or `port is already allocated`.

Fix: stop the host process using the port, or change the matching variable in `.env`:

```dotenv
HTTP_PORT=8088
MYSQL80_PORT=3390
```

Then restart the affected services:

```bash
./masterystack restart
```

## Site returns 404

1. Confirm the vhost exists:

   ```bash
   ls config/nginx/conf.d/
   ```

2. Confirm the domain is in `/etc/hosts`:

   ```bash
   grep 'project.test' /etc/hosts
   ```

3. Recreate the site and reload Nginx:

   ```bash
   ./masterystack site add project.test laravel 8.4 project
   ```

4. Check logs:

   ```bash
   ./masterystack logs nginx
   ```

## `site add` fails on `/etc/hosts`

`site add` and `site rm` require `sudo` and a Linux host. On macOS/Windows, add the hosts entry manually or use a hostname that does not require editing `/etc/hosts`.

## Permission denied writing in `data/`

PHP-FPM runs as the host UID/GID baked into the image. If files are created by another user:

```bash
./masterystack stop
./bin/mastery build php83
./masterystack start
```

Confirm `HOST_UID` and `HOST_GID` in `.env` match `id -u` and `id -g`. `./masterystack start` and `./bin/mastery up` refresh these values.

## MySQL connection refused

- From the host: use `127.0.0.1:${MYSQL80_PORT}` (`3380` by default).
- From a container: use `mysql80:3306`.
- Check status with `./masterystack status`.
- Confirm the password in `.env` matches the one used to connect.

Changing `MYSQL_ROOT_PASSWORD` after the database volume exists does not change the password inside MySQL. Update it with `ALTER USER` or reset the volume intentionally.

## phpMyAdmin unreachable

1. Check that the service is running:

   ```bash
   ./masterystack status
   ```

2. Open <http://127.0.0.1:8080>.
3. If port 8080 is busy, set `PHPMYADMIN_PORT` in `.env` and restart.
4. Check logs:

   ```bash
   ./masterystack logs phpmyadmin
   ```

## Portainer not loading

- Wait for first-boot initialization.
- Use `https://127.0.0.1:9443` and accept the self-signed certificate.
- Create the admin account promptly after the first start; restart Portainer if the setup window expires:

  ```bash
  docker compose restart portainer
  ```

## Magento search errors

- Run one search engine, not both.
- Match the engine to the Magento release:

  | Magento | Search |
  |---|---|
  | 2.4.7 | Elasticsearch 8.x or OpenSearch 2.x |
  | 2.4.8 | OpenSearch 2.19 (or a supported 3.x patch line) |
  | 2.4.9 | OpenSearch 3.x |

- Reindex:

  ```bash
  bin/magento indexer:reindex
  ```

- For a 2.4.9 store, set `OS_VERSION` to a supported 3.x release, run `./bin/mastery build opensearch`, and restart search.

## Xdebug is slow or not connecting

Keep `XDEBUG_MODE=off` by default. Enable debug sessions only when needed:

```dotenv
XDEBUG_MODE=debug
```

Restart PHP after changing it. Configure your IDE to listen on port `9003` and trigger requests with `XDEBUG_TRIGGER=1`. The client host is `host.docker.internal`.

## Low memory

- Start only one search engine.
- Stop unused PHP versions:

  ```bash
  docker compose stop php82 php85
  ```

- Apply the lightweight profile:

  ```bash
  ./masterystack profile lightweight
  ./masterystack restart
  ```

## Reset services or volumes (destructive)

Stop the stack without deleting data:

```bash
./masterystack stop
./masterystack search off
./masterystack optional redis down
./masterystack optional rabbitmq down
./masterystack optional valkey down
```

Delete all named volumes (databases, search indexes, caches):

```bash
docker compose -f docker-compose.yml -f compose/search.yml -f compose/optional.yml \
  --profile opensearch --profile elasticsearch \
  --profile redis --profile rabbitmq --profile valkey \
  --profile mailhog --profile node down -v
```

> This deletes database and search data. Back up first with `./masterystack db backup mysql84 <db> dump/<db>-pre-reset.sql.gz`.

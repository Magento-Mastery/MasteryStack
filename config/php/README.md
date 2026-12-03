# PHP-FPM images

Supported versions: **8.2, 8.3, 8.4, 8.5** (built from `php:<version>-fpm`).

## Files

- `Dockerfile` — shared build (Composer 2, Node/npm, msmtp→Mailpit, extensions, Xdebug, user mapping).
- `php.ini` — shared defaults (mounted to all PHP services as `zz-custom.ini`).
- `<version>/php.ini` — per-version overrides (mounted as `zz-version.ini`, loaded after shared).
- `docker-entrypoint.sh` — writes `zz-env.ini` from env vars, then runs `php-fpm`.

## Runtime env (via `.env`, all PHP services)

- `PHP_MEMORY_LIMIT` (default `2G`)
- `PHP_MAX_EXECUTION_TIME` (default `600`)
- `XDEBUG_MODE` (default `off`). Enable per request with `XDEBUG_TRIGGER=1` (IDE listens on `host.docker.internal:9003`).

## Common extensions installed

`bcmath calendar exif gd intl mysqli opcache pcntl pdo_mysql redis soap sockets sodium xsl zip` + `xdebug`.

## Add a future PHP version (example: 8.6)

1. **Create per-version config dir + file**
   ```bash
   mkdir -p config/php/8.6
   cat > config/php/8.6/php.ini <<'INI'
   ; PHP 8.6 overrides
   INI
   ```

2. **Add a service in `docker-compose.yml`** (inside `services:`), copying the `php85` block:
   ```yaml
   php86:
     <<: *php
     image: mastery-stack/php:8.6
     build:
       context: ./config/php
       args: { PHP_VERSION: "8.6", UID: "${HOST_UID}", GID: "${HOST_GID}" }
     volumes:
       - ./data:/var/www
       - ./config/php/php.ini:/usr/local/etc/php/conf.d/zz-custom.ini:ro
       - ./config/php/8.6/php.ini:/usr/local/etc/php/conf.d/zz-version.ini:ro
   ```

3. **(Optional) Update `bin/mastery` help text** if you want it listed explicitly (not required; `phpsvc()` already maps `8.6` → `php86`).

4. **Build & run**
   ```bash
   ./bin/mastery build php86
   ./bin/mastery up php86
   ```

5. **Create a site with it**
   ```bash
   ./bin/mastery site add app.test laravel 8.6 app
   ```

Notes:
- If an extension is unavailable for the new PHP line, edit `config/php/Dockerfile` and remove/adjust that extension, then rebuild.
- Keep `zz-custom.ini`, `zz-env.ini` (generated), and `zz-version.ini` load order in mind (alphabetical).

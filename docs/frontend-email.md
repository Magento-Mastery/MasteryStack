# Frontend and email development services

## Mailpit (default)

Mailpit runs in the core stack:

- SMTP: `mailpit:1025` inside Docker, `127.0.0.1:${MAILPIT_SMTP_PORT:-1025}` from the host
- Web UI: <http://127.0.0.1:${MAILPIT_HTTP_PORT:-8025}>

PHP `mail()` works through the preconfigured msmtp relay in the PHP images.

### Framework configuration

**Laravel `.env`**

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
```

**Symfony `.env`**

```dotenv
MAILER_DSN=smtp://mailpit:1025
```

**WordPress**

Use an SMTP plugin or configure it to use host `mailpit`, port `1025`, with no authentication or TLS. `wp-config.php` alone does not configure SMTP; use a plugin such as WP Mail SMTP.

**Magento 2**

Use an SMTP module (for example Mageplaza or MagePal SMTP) with host `mailpit` and port `1025`, or rely on PHP `sendmail_path` because the PHP images already relay sendmail to Mailpit.

## MailHog compatibility (optional)

MailHog is available under the `mailhog` profile:

```bash
./masterystack optional mailhog up
./masterystack optional mailhog down
```

It runs alongside Mailpit by default on host ports `8026` (UI) and `1026` (SMTP). Point applications at host `mailhog` and port `1025` inside Docker when using it.

If you want MailHog on the standard Mailpit ports, stop Mailpit and change `MAILHOG_HTTP_PORT` / `MAILHOG_SMTP_PORT` to `8025` / `1025` before starting it.

## Node.js tooling

The Node profile is optional and configurable with `NODE_VERSION` (default `22`).

```bash
./bin/mastery node shop npm ci
./bin/mastery node shop npm run build
./bin/mastery node shop npm run dev -- --host 0.0.0.0
./bin/mastery node sh shop
```

The container:

- mounts the same `./data:/var/www`
- runs as your host UID/GID
- caches npm and Composer downloads in named volumes
- publishes `NODE_PORT` (default `5173`) for Vite and other dev servers

### Examples

**Vite / Laravel Vite**

```bash
./bin/mastery node shop npm run dev -- --host 0.0.0.0 --port 5173
```

Configure `server.host=true` and `server.hmr.host=<domain>` in `vite.config.js` if hot reload needs the site hostname.

**Hyvä (Magento 2)**

```bash
./bin/mastery node shop/app/design/frontend/Vendor/theme/web/tailwind npm ci
./bin/mastery node shop/app/design/frontend/Vendor/theme/web/tailwind npm run build
```

**Laravel Mix**

```bash
./bin/mastery node app npm ci
./bin/mastery node app npm run dev
```

**Any npm command**

```bash
./bin/mastery node <folder> <command...>
```

## Cache volumes

- `npm_cache` is mounted at `/cache/npm` in the Node container.
- `composer_cache` is mounted at `/cache/composer` in PHP and Node containers.

## PHP and Node communication

Both PHP and Node mount `data/` at `/var/www`, so generated assets are visible to Nginx and PHP immediately. The Node dev server should bind `0.0.0.0` so the published host port works. PHP applications reach MySQL, Redis, Mailpit, and search by Docker service name; host-run Node code should use the published `127.0.0.1` ports instead.

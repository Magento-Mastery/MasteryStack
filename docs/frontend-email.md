# Frontend & email development services

## Mailpit (default)

Mailpit runs in core compose: SMTP `mailpit:1025` (inside Docker), UI `http://localhost:${MAILPIT_HTTP_PORT:-8025}`. SMTP catcher is local-only by default.

### PHP SMTP examples

- **Laravel `.env`**:
  ```dotenv
  MAIL_MAILER=smtp
  MAIL_HOST=mailpit
  MAIL_PORT=1025
  MAIL_USERNAME=null
  MAIL_PASSWORD=null
  MAIL_ENCRYPTION=null
  ```
- **Symfony `.env`**: `MAILER_DSN=smtp://mailpit:1025`
- **WordPress (wp-config.php or SMTP plugin)**: host `mailpit`, port `1025`, no auth/TLS.
- **Magento 2**: use SMTP module (e.g. Mageplaza/MagePal SMTP) with host `mailpit`, port `1025`; or rely on PHP `sendmail_path` (msmtp in PHP images already relays to `mailpit:1025`).

Generic PHP `mail()`/sendmail works in PHP containers because msmtp is configured to `mailpit:1025`.

## MailHog compatibility (optional)

MailHog is available under profile `mailhog` to avoid port conflicts with Mailpit defaults.

```bash
# Stop Mailpit, start MailHog on same default ports if desired
docker compose stop mailpit
docker compose --profile mailhog up -d mailhog
```

By default MailHog maps to `MAILHOG_HTTP_PORT=8026`, `MAILHOG_SMTP_PORT=1026` so it can run alongside Mailpit. Set them to 8025/1025 only when Mailpit is stopped. If using MailHog, point SMTP host to `mailhog`.

## Node.js container

Optional profile `node`, configurable `NODE_VERSION` (default 22).

```bash
./bin/mastery node shop npm ci
./bin/mastery node shop npm run build
./bin/mastery node shop npm run dev -- --host 0.0.0.0
./bin/mastery node sh shop
```

Mounts same `./data:/var/www`, runs as host UID/GID, has `npm_cache` and `composer_cache` volumes. Exposes `NODE_PORT` (default 5173) for Vite/dev servers.

### Frontend build examples

- **Vite / Laravel Vite**: in project, `npm run dev -- --host 0.0.0.0 --port 5173`; configure `server.host=true`, `server.hmr.host=<domain>`.
- **Hyvä (Magento 2)**: run in theme dir, e.g. `./bin/mastery node shop/app/design/frontend/Vendor/theme/web/tailwind npm ci && npm run build`.
- **Laravel Mix**: `./bin/mastery node app npm ci && npm run dev` / `npm run production`.
- **Custom**: any npm/yarn/pnpm command via `dev node <folder> <cmd...>`.

## Cache volumes

- `npm_cache` mounted at `/cache/npm` in node container (`npm_config_cache`).
- `composer_cache` mounted at `/cache/composer` in PHP and node containers (`COMPOSER_HOME` for PHP).

## PHP <-> Node communication

- Both mount `./data:/var/www`; built assets written by Node are immediately visible to PHP/nginx.
- Node dev server (Vite) should bind `0.0.0.0`; browser reaches it via host-mapped `NODE_PORT`.
- PHP apps call internal services by Docker service names (`mysql80`, `redis`, `mailpit`); Node scripts running in container can do the same on `local` network.
- For host-run Node, use published localhost ports instead.

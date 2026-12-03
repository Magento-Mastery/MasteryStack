# Nginx configuration

## Layout

- `templates/00-common.conf.tpl` — shared defaults rendered to `conf.d/00-common.conf` by `bin/mastery`.
- `templates/*.conf.tpl` — per-site vhost templates (Magento/Laravel/Symfony/WordPress/Custom).
- `conf.d/` — generated output (gitignored except `.gitkeep`); `bin/mastery` writes files here.

## Features

- **Multiple local websites**: one generated vhost per domain in `conf.d/<domain>.conf`.
- **Per-site PHP-FPM upstream**: template sets `set $php php__PHPV__:9000;` (php82..php85); selected by `dev site add ... <php>`.
- **Automatic local domain convention**: bare names become `<name>.test` (e.g. `dev site add shop magento 8.3` → `shop.test`).
- **Correct document roots**:
  - Magento 2: `/var/www/<project>/pub`
  - Laravel: `/var/www/<project>/public`
  - Symfony: `/var/www/<project>/public` (front controller `/index.php`)
  - WordPress: `/var/www/<project>` (WP root)
  - Custom PHP: `/var/www/<project>/public`
- **Upload/timeouts**: `NGINX_CLIENT_MAX_BODY_SIZE`, `NGINX_FASTCGI_READ_TIMEOUT`, `NGINX_FASTCGI_CONNECT_TIMEOUT` in `.env`, rendered into common config and per-vhost fastcgi settings.
- **Secure defaults**: `server_tokens off`, default 404 catch-all, dotfile deny (except `.well-known`), PHP execution blocked in upload/static-sensitive locations where applicable, `try_files $uri =404` before PHP pass in generic templates.

## Magento-specific rules

`magento.conf.tpl` is **not** a generic PHP/Laravel vhost. It includes Magento 2 rules:
`/pub` alias + protected media dirs, `/static/` versioned rewrite to `static.php`, `/media/` handling via `get.php`, denied sensitive media paths, and PHP entrypoints limited to Magento front controllers (`index|get|static|report|404|503|health_check.php`).

## Add a site

```bash
./bin/mastery site add shop.test magento 8.3 shop
./bin/mastery site add api.test laravel 8.4 api
./bin/mastery site add app.test symfony 8.4 app
./bin/mastery site add blog.test wordpress 8.3 blog
./bin/mastery site add legacy custom 8.2 legacy
./bin/mastery site rm shop.test
```

## Add a new framework template

1. Create `config/nginx/templates/<type>.conf.tpl`.
2. Use placeholders: `__DOMAIN__`, `__PROJECT__`, `__PHPV__`, `__FASTCGI_READ_TIMEOUT__`, `__FASTCGI_CONNECT_TIMEOUT__`.
3. Add the type to `bin/mastery` site-add validation/help if you want it exposed.

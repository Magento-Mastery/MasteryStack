# Known limitations

MasteryStack 1.0.0 is a local development stack. These limitations are known and
intentional for the first public release.

## Scope

- **Local development only.** Services disable security features (search TLS,
  Xdebug defaults, `PMA_ARBITRARY`, Docker socket access) for convenience. Do not
  deploy this stack to a shared or public host.
- **Linux host required for `site add`.** Adding a site writes `/etc/hosts` with
  `sudo`. macOS, Windows, and non-Linux hosts are not supported for this command.
  Set `SKIP_HOSTS=1` when you only want the generated vhost.
- **Docker Compose v2 required.** Legacy `docker-compose` and Podman are not tested.

## Resources

- Core services include four site PHP-FPM containers, a dashboard PHP service,
  two MySQL containers, Nginx, Mailpit, phpMyAdmin, and Portainer. 8 GB RAM is
  recommended; use the `lightweight` profile or stop unused services on smaller
  machines.
- Memory limits are caps, not reservations. Keep `PHP_MEMORY_LIMIT` at or below
  `PHP_MEM_LIMIT` and the same for phpMyAdmin.

## Services

- **Default credentials.** `MYSQL_ROOT_PASSWORD=change-me` and the optional
  service passwords are development defaults. Change them in `.env` before the
  first start.
- **Password changes after first start.** Changing `MYSQL_ROOT_PASSWORD` in
  `.env` does not change the password inside an existing MySQL volume. Run
  `ALTER USER` or recreate the volume.
- **`.env` parsing.** The CLI sources `.env`. Passwords containing spaces, `#`,
  `$`, or quotes can break parsing.
- **Stop/restart scope.** `./masterystack stop` and `restart` cover core services
  only. Stop search and optional services with their own commands.
- **MailHog.** PHP images relay `mail()` to Mailpit (`mailpit:1025`). MailHog
  users must override `/etc/msmtprc`; running the MailHog profile alone is not
  enough for PHP `mail()`.
- **Node versions.** PHP images ship Node 20.19.2 from the Ubuntu base. The
  optional `node` service uses the pinned Node 22.23.5 image. Use
  `./bin/mastery node` for Node 22 tooling.
- **Portainer.** Mounting `/var/run/docker.sock` is equivalent to root-level
  control of the host Docker daemon.
- **phpMyAdmin.** `PMA_ARBITRARY=1` allows connections to arbitrary database
  hosts. Keep the port bound to localhost.
- **Search security.** OpenSearch, Elasticsearch, Kibana, and OpenSearch
  Dashboards run with development security disabled.

## Validation

- The integration suite covers stack smoke checks, PHP versions and extensions,
  MySQL, Nginx, Redis, Mailpit, Node, and Xdebug. It does **not** install full
  Magento, Laravel, Symfony, or WordPress applications; those targets are
  scaffold-only.
- CI validates Compose files, ShellCheck, and custom image builds. It does not
  run the integration suite; that is a manual release gate.
- Tested on Ubuntu 26.04.1 LTS, x86_64, Docker 29.10.0, Compose v5.8.0. Other
  modern Linux distributions and arm64 are expected to work but are not verified
  for 1.0.0.
- PHP 8.5 is built and available, but a full Magento 2.4.9 / OpenSearch 3.x
  installation is not validated in this release.

## Packaging

- External images are pinned to tested tags, not digests. Re-tagging by a
  registry can change an image without changing this repository.
- `data/`, `dump/`, and `.env` are local-only and gitignored. Back them up
  yourself; the project does not include a backup service.

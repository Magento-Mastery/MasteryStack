# Changelog

All notable changes to MasteryStack are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.0] - 2026-12-04

### Added

- Dashboard PHP section now lists every runtime (`php82`-`php85` plus the dashboard runtime), with per-runtime status, version, limits, and extensions. Extensions missing from the selected runtime are marked against the union of all runtimes.
- Dashboard sites now show live health: PHP upstream state, document-root existence, and the vhost HTTP response code.
- Dashboard attention items now include copyable start and log commands for the correct core, optional, or search Compose group. Commands are displayed only and never executed.
- PHP entrypoints write version, extension, and limit snapshots to a shared `php_runtime` volume; the dashboard reads it read-only and only while the runtime is up.

### Security

- The dashboard mounts `./data` read-only for document-root checks and mounts the root-owned PHP runtime snapshot volume read-only. Site applications cannot write snapshots.

## [1.1.0] - 2026-12-04

### Added

- Read-only status dashboard at `http://localhost` with live service health, PHP runtime details, database inventory, generated vhosts, local search, and a raw JSON endpoint. Only `localhost` and `127.0.0.1` are served; other unmatched hosts return `404`.

## [1.0.0] - 2026-12-04

### Added

- Docker Compose development stack for Magento 2, Laravel, Symfony, WordPress, custom PHP, and Node.js tooling.
- PHP-FPM 8.2, 8.3, 8.4, and 8.5 with Composer 2, Xdebug, OPcache, the Redis extension, and common Magento/framework extensions.
- Per-site Nginx vhost templates for Magento 2, Laravel, Symfony, WordPress, and custom PHP, with per-site PHP-FPM upstream selection.
- MySQL 8.0 and 8.4 with persistent volumes, configurable ports, initialization scripts, backup/restore scripts, and phpMyAdmin.
- Optional OpenSearch and Elasticsearch stacks with dashboards and Magento ICU/phonetic plugins.
- Optional Redis, RabbitMQ, and Valkey profiles with healthchecks and persistent volumes.
- Mailpit as the default mail catcher, optional MailHog, and a Node.js tooling container.
- Portainer CE with a persistent data volume and localhost-only binding.
- `masterystack` CLI plus `bin/mastery` advanced helpers for sites, databases, search, optional services, and project commands.
- Resource profiles for lightweight, balanced, and high-performance workstations.
- Documentation for installation, architecture, services, configuration, email, performance, Portainer, and troubleshooting.
- GitHub issue templates, pull request template, security policy, and Code of Conduct.
- CI for Compose validation, ShellCheck, and custom PHP image builds.
- Release notes, tested dependency versions, upgrade instructions, and a known-limitations document.

### Changed

- Branded the project as **MasteryStack** with the tagline **One stack. All your projects.**
- Reorganized the README around a quick start, supported technologies, architecture, service URLs, PHP version management, Magento compatibility, and troubleshooting.
- Updated the installation guide and service reference for the current CLI and Compose file layout.
- Pinned external images and build dependencies to the versions verified for 1.0.0; see `docs/dependencies.md`.
- Made the legacy `bin/dev` helper delegate to `bin/mastery` so the two cannot drift.

### Fixed

- Published phpMyAdmin on `127.0.0.1:${PHPMYADMIN_PORT}` so the documented URL works.
- Bound the Nginx host port to `127.0.0.1` by default to match the documented localhost-only security model.
- Removed the Portainer healthcheck that could never run inside the image.
- Aligned PHP and phpMyAdmin memory limits with their container memory limits in `.env.example` and resource profiles.
- Removed the nonexistent `search` profile from database scripts.
- Fixed the legacy `bin/dev` ShellCheck failure and clarified its legacy status.
- Corrected optional-service, search-volume, Mailpit/MailHog, Node, and teardown commands in the documentation.
- Removed invalid `--dry-run` and `--profile search` examples from contributor documentation.
- Fixed the integration test environment helper so it replaces values instead of appending duplicate keys, and anchored port lookups.
- Added `SKIP_HOSTS=1` support for unprivileged `site add` and `site rm` runs.
- Corrected the search-volume teardown note in the architecture documentation and the optional-service Compose examples.
- Made `./masterystack site add` honor the default PHP version set by `./masterystack php`.
- Made `./masterystack validate` read port values from `.env` before checking them.
- Published the Node service port for `./bin/mastery node` dev servers.
- Ignored `.env.*` backup files so local secrets are not committed.

### Security

- Removed legacy `mysql_native_password` enablement from the MySQL 8.4 default config.
- Documented the local-development security model, including Portainer's Docker socket access, phpMyAdmin, search dashboards, default passwords, and localhost-only bindings.
- Set `.env` to mode `600` and defaulted PHP to UTC.
- Added private vulnerability reporting guidance and a hardening checklist.

[Unreleased]: https://github.com/Magento-Mastery/MasteryStack/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/Magento-Mastery/MasteryStack/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Magento-Mastery/MasteryStack/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Magento-Mastery/MasteryStack/releases/tag/v1.0.0

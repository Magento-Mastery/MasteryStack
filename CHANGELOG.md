# Changelog

All notable changes to MasteryStack are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

Nothing yet.

## [1.0.0] - 2026-12-03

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

### Changed

- Branded the project as **MasteryStack** with the tagline **One stack. All your projects.**
- Reorganized the README around a quick start, supported technologies, architecture, service URLs, PHP version management, Magento compatibility, and troubleshooting.
- Updated the installation guide and service reference for the current CLI and Compose file layout.

### Fixed

- Published phpMyAdmin on `127.0.0.1:${PHPMYADMIN_PORT}` so the documented URL works.
- Bound the Nginx host port to `127.0.0.1` by default to match the documented localhost-only security model.
- Removed the Portainer healthcheck that could never run inside the image.
- Aligned PHP and phpMyAdmin memory limits with their container memory limits in `.env.example` and resource profiles.
- Removed the nonexistent `search` profile from database scripts.
- Fixed the legacy `bin/dev` ShellCheck failure and clarified its legacy status.
- Corrected optional-service, search-volume, Mailpit/MailHog, Node, and teardown commands in the documentation.
- Removed invalid `--dry-run` and `--profile search` examples from contributor documentation.

### Security

- Documented the local-development security model, including Portainer's Docker socket access, phpMyAdmin, search dashboards, default passwords, and localhost-only bindings.
- Set `.env` to mode `600` and defaulted PHP to UTC.
- Added private vulnerability reporting guidance and a hardening checklist.

[Unreleased]: https://github.com/Magento-Mastery/MasteryStack/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/Magento-Mastery/MasteryStack/releases/tag/v1.0.0

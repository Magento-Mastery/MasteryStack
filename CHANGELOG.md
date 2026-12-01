# Changelog

All notable changes to MasteryStack will be documented in this file.

## [Unreleased]

### Added
- Modular Docker Compose stack for PHP/web local development.
- PHP-FPM 8.2-8.5 with Composer, Xdebug, OPcache, Redis ext, common extensions, per-version config, env-tunable limits.
- Nginx multi-vhost templates for Magento 2, Laravel, Symfony, WordPress, custom PHP; per-site PHP upstream selection.
- MySQL 8.0 default + 8.4, persistent volumes, configurable host ports/credentials, init scripts, backup/restore, phpMyAdmin.
- Optional profiles for Redis, RabbitMQ, Valkey; independent OpenSearch+Dashboards and Elasticsearch+Kibana profiles.
- Mailpit default email testing, optional MailHog compatibility, Node.js tooling container, npm/composer cache volumes.
- Portainer CE with localhost binding and persistent data.
- `masterystack` CLI, install/start/stop scripts, validation, profiles, docs, GitHub workflows/templates.

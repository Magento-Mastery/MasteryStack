# Security Policy

## Supported versions

The latest `main` branch and latest release are supported for security fixes.

## Reporting a vulnerability

Please do **not** open public issues for security vulnerabilities.

Report privately to the Magento Mastery maintainers via GitHub Security Advisories for this repository. Include:
- affected component/file
- reproduction steps
- impact assessment
- suggested mitigation (if any)

We will acknowledge reports as soon as possible and coordinate a fix/release.

## Security notes

- Never commit `.env`, secrets, private keys, or dumps.
- Portainer mounts Docker socket and grants root-equivalent Docker control; keep it localhost-only and protected.
- Default services bind to `127.0.0.1`; review before exposing externally.
- Search dashboards are configured for local development convenience; do not expose without proper security hardening.

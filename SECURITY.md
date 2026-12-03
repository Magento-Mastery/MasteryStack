# Security Policy

## Supported versions

| Version | Supported |
|---|---|
| Latest release | Yes |
| `main` branch | Yes, for fixes landing in the next release |
| Older releases | No, unless stated in the release notes |

MasteryStack is a local development stack. It is not designed, hardened, or supported for production deployment.

## Reporting a vulnerability

Do **not** open a public issue for a security vulnerability.

Report privately through GitHub Security Advisories:

<https://github.com/Magento-Mastery/MasteryStack/security/advisories/new>

Include:

- the affected file, service, or command
- reproduction steps
- the impact and affected versions
- a suggested mitigation, if you have one

We will acknowledge the report as soon as possible, investigate it, and coordinate a fix and disclosure timeline. Please avoid public disclosure until a fix is available.

## Security model

MasteryStack assumes a trusted local workstation.

- Published service ports bind to `127.0.0.1` by default. Do not expose them to a LAN or the public internet without adding authentication, TLS, and network controls.
- `.env` contains credentials, is gitignored, and is set to mode `600` by the CLI. Never commit it or paste it into an issue.
- `data/` and `dump/` may contain proprietary application code or customer data. They are gitignored by default.
- Search engines and dashboards run with development security disabled so local tools work without certificates.
- phpMyAdmin has `PMA_ARBITRARY=1`, allowing connections to arbitrary database hosts. Keep it localhost-only.
- MySQL root is configured with `MYSQL_ROOT_HOST=%` and a password from `.env`. Change the default password before the first start.
- Portainer mounts `/var/run/docker.sock`, which is equivalent to root-level control of the host Docker daemon. Treat access to Portainer as access to the host. Keep it localhost-only and use a strong admin password.
- PHP-FPM runs as your host UID/GID. Only run projects you trust.
- Xdebug is disabled by default. When enabled, it opens a debug connection to your IDE; do not expose the debug port to untrusted networks.

## Hardening checklist for shared or remote hosts

- Change all default passwords in `.env` before starting.
- Keep service ports bound to `127.0.0.1`.
- Remove or firewall Portainer, phpMyAdmin, search dashboards, and Mailpit.
- Use an SSH tunnel or VPN for remote access.
- Keep Docker, images, and MasteryStack updated.
- Do not reuse production databases or credentials with the stack.

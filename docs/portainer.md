# Portainer Community Edition

Portainer CE is included in core `docker-compose.yml`.

- **URL**: `https://localhost:${PORTAINER_PORT:-9443}` (localhost-only binding by default)
- **Data**: persistent `portainer_data` volume (`/data`)
- **Visibility**: manages local Docker endpoint; you can see MasteryStack containers, stacks/compose projects, logs, stats, console, and start/stop/restart actions.

## Initial administrator setup

1. Start stack: `./bin/mastery up` (or `docker compose up -d portainer`).
2. Open `https://localhost:9443` within a few minutes of first start.
3. Create the initial admin user/password when prompted. Portainer enforces admin creation on first boot; if you wait too long, restart Portainer: `docker compose restart portainer`.
4. Select the **local** Docker environment (unix socket). It should auto-detect `/var/run/docker.sock`.
5. Use **Containers** for logs/status/actions and **Stacks** for compose stack visibility.

## Docker socket security & permissions

Portainer is mounted with `/var/run/docker.sock:/var/run/docker.sock`. This is **equivalent to root-level administrative control** over the host Docker daemon:

- Can start/stop/delete any container, including non-MasteryStack ones.
- Can inspect env vars/secrets, read logs, exec into containers.
- Can mount arbitrary host paths into new containers and read/modify host files.
- Can create privileged containers, gaining host root escalation.

**Mitigations in MasteryStack:**
- Bound to `127.0.0.1:${PORTAINER_PORT:-9443}` only (not exposed on LAN/WAN).
- Use a strong admin password; keep Portainer updated.
- Do not expose 9443 publicly; if remote access is needed, use SSH tunnel/VPN.
- For lower-trust environments, consider a Docker socket proxy with read-only/limited API endpoints instead of direct socket mount (not default here because it reduces Portainer functionality).

Only trusted local administrators should have access to the Portainer UI or the Docker group on the host.

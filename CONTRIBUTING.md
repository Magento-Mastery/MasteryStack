# Contributing to MasteryStack

Thanks for helping improve MasteryStack. Contributions of all sizes are welcome: bug reports, documentation fixes, service templates, and code.

By participating, you agree to follow the [Code of Conduct](CODE_OF_CONDUCT.md).

## Before you start

- Search existing issues and pull requests.
- For a larger change, open an issue first so the approach can be discussed.
- Report security vulnerabilities privately as described in [SECURITY.md](SECURITY.md).

## Development setup

1. Fork and clone the repository.
2. Create a topic branch.
3. Start the stack:

   ```bash
   ./masterystack validate
   ./masterystack install
   ./masterystack start
   ```

4. Make your change, then run the checks below.

## Repository layout

| Path | Purpose |
|---|---|
| `docker-compose.yml` | Core services |
| `compose/search.yml` | Optional OpenSearch/Elasticsearch profiles |
| `compose/optional.yml` | Optional Redis/RabbitMQ/Valkey profiles |
| `config/<service>/` | Service configuration mounted by Compose |
| `bin/mastery`, `masterystack` | CLI entrypoints |
| `docs/` | User and architecture documentation |
| `brand/` | Logo, icon, and social preview sources |
| `data/`, `dump/` | Local project and dump directories (gitignored) |

Keep the stack modular. Core services belong in `docker-compose.yml`; optional services belong in the matching Compose file behind a profile.

## Conventions

- Use `bash` with `set -euo pipefail` for scripts.
- Quote variables and paths.
- Do not add secrets. `.env` is gitignored; document safe defaults in `.env.example`.
- Do not edit generated Nginx output directly. Edit `config/nginx/templates/` instead.
- Keep `PHP_MEMORY_LIMIT` at or below `PHP_MEM_LIMIT` and the same for phpMyAdmin.
- Use `./masterystack` for user-facing commands and `./bin/mastery` for advanced helpers. `./bin/dev` is legacy; do not extend it without a specific reason.
- Update the README, relevant docs, and `CHANGELOG.md` when behavior changes.

## Verification

Run the checks that match your change. These are the same core checks used in CI.

```bash
# Compose configuration
docker compose --env-file .env.example -f docker-compose.yml config --quiet
docker compose --env-file .env.example -f docker-compose.yml -f compose/search.yml \
  --profile opensearch --profile elasticsearch config --quiet
docker compose --env-file .env.example -f docker-compose.yml -f compose/optional.yml \
  --profile redis --profile rabbitmq --profile valkey --profile mailhog --profile node config --quiet

# Shell syntax
bash -n masterystack bin/mastery bin/dev install.sh start.sh stop.sh scripts/*.sh \
  tests/integration/run.sh tests/integration/lib/common.sh

# ShellCheck (install it if needed)
shellcheck -S warning masterystack bin/mastery bin/dev scripts/*.sh install.sh start.sh stop.sh \
  tests/integration/run.sh tests/integration/lib/common.sh
shellcheck -s sh config/php/docker-entrypoint.sh
```

For service changes, also start the affected service and check it manually:

```bash
./masterystack status
./masterystack logs <service>
```

The integration suite is isolated from user projects and databases, but it is still under active stabilization. See [tests/integration/README.md](tests/integration/README.md) before relying on it as a release gate.

## Pull requests

- Keep one concern per pull request.
- Describe the problem, the change, and how you verified it.
- Include screenshots for visual documentation changes.
- Note any behavior changes, new environment variables, or migration steps.
- Make sure the verification commands above pass.
- Use a clear title, for example `Add Valkey healthcheck` or `docs: clarify Magento 2.4.8 requirements`.

## Documentation changes

- Use the product name **MasteryStack** and the tagline **One stack. All your projects.**
- Prefer tested commands over prose.
- Keep `README.md` focused on the first five minutes; put detail in `docs/`.
- Follow the visual identity and documentation conventions in [`docs/brand.md`](docs/brand.md). Brand assets live in `brand/`.
- Check relative links and images before opening the pull request.

# Release checklist

Run every item before tagging a release. Do not push the tag or publish the
GitHub release until the maintainer explicitly approves.

## Code and audit

- [ ] Critical and high-priority audit findings are closed or documented as accepted risk
- [ ] `CHANGELOG.md` has the release version and date
- [ ] Version is correct in release notes and documentation
- [ ] No secrets in the working tree or git history (`.env`, passwords, tokens, private keys)
- [ ] `.env.example` contains only safe defaults
- [ ] `.env` is gitignored and created with mode `600`
- [ ] No untracked build artifacts, test reports, or editor files in the release

## Configuration

- [ ] Core Compose validates: `docker compose --env-file .env.example -f docker-compose.yml config --quiet`
- [ ] Search profiles validate with `compose/search.yml` (`opensearch`, `elasticsearch`)
- [ ] Optional profiles validate with `compose/optional.yml` (`redis`, `rabbitmq`, `valkey`, `mailhog`, `node`)
- [ ] Published ports bind to `127.0.0.1`
- [ ] PHP and phpMyAdmin memory limits are at or below container limits
- [ ] Tested dependency versions are pinned and documented in `docs/dependencies.md`

## Checks

- [ ] `bash -n` passes on all shell scripts
- [ ] `shellcheck -S warning` passes on the CI script list
- [ ] `shellcheck -s sh config/php/docker-entrypoint.sh` passes
- [ ] PHP 8.2–8.5 images build
- [ ] Elasticsearch and OpenSearch images build
- [ ] Integration suite passes: `./tests/integration/run.sh smoke php mysql nginx mailpit redis node xdebug`
- [ ] Clean Ubuntu checkout runs `./masterystack validate`, `install`, `start`, and `status`
- [ ] CI is green on GitHub Actions

## Documentation

- [ ] README quick start and service URLs match the Compose files
- [ ] `http://localhost` dashboard loads and reports service state
- [ ] Installation guide matches the CLI
- [ ] Upgrade instructions and known limitations are current
- [ ] Release notes are written in `docs/releases/`
- [ ] Relative links and images resolve
- [ ] Screenshots and brand assets are current
- [ ] License, organization, and branding are correct

## Release

- [ ] Commit the release changes locally
- [ ] Create the annotated tag: `git tag -a vX.Y.Z -m "MasteryStack vX.Y.Z"`
- [ ] Push the tag and publish the GitHub release only after explicit approval

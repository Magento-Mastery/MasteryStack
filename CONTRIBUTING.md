# Contributing to Mastery Stack

Thanks for your interest in improving Mastery Stack.

## Getting started

1. Fork and clone the repository.
2. Run `./bin/mastery up` — the first run builds the images and creates `.env` from
   `.env.example`.
3. Make your changes on a topic branch.

## Guidelines

- Keep the stack modular: core services belong in `docker-compose.yml`, optional
  services in a separate file under `compose/`.
- Never commit secrets. `.env` is ignored by Git; use `.env.example` for
  documented defaults.
- Keep configuration in `config/<service>/` and reference it from Compose.
- Preserve existing services and their working configurations unless your change
  explicitly targets them.
- Validate Compose changes before opening a pull request:

  ```bash
  ./bin/mastery build --dry-run 2>/dev/null || true
  docker compose -f docker-compose.yml -f compose/search.yml --profile search config --quiet
  ```

## Pull requests

- Describe the problem and the change.
- Keep diffs focused; one concern per pull request.
- Update the README when you change behaviour or commands.

## Reporting issues

Open an issue with your OS, Docker version, the command you ran, and the output.
Redact secrets and private paths.

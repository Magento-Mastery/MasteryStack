## Summary

<!-- What problem does this solve? Keep it short. -->

## Type of change

- [ ] Bug fix
- [ ] New service or feature
- [ ] Documentation
- [ ] Refactor or maintenance
- [ ] CI or tooling

## Verification

<!-- List the commands you ran and the result. -->

```bash
docker compose --env-file .env.example -f docker-compose.yml config --quiet
docker compose --env-file .env.example -f docker-compose.yml -f compose/search.yml \
  --profile opensearch --profile elasticsearch config --quiet
docker compose --env-file .env.example -f docker-compose.yml -f compose/optional.yml \
  --profile redis --profile rabbitmq --profile valkey --profile mailhog --profile node config --quiet
bash -n masterystack bin/mastery bin/dev install.sh start.sh stop.sh scripts/*.sh \
  tests/integration/run.sh tests/integration/lib/common.sh
shellcheck -S warning masterystack bin/mastery bin/dev scripts/*.sh install.sh start.sh stop.sh \
  tests/integration/run.sh tests/integration/lib/common.sh
shellcheck -s sh config/php/docker-entrypoint.sh
```

## Checklist

- [ ] I read `CONTRIBUTING.md` and `CODE_OF_CONDUCT.md`.
- [ ] I updated the README and relevant docs for behavior changes.
- [ ] I added or updated a `CHANGELOG.md` entry when appropriate.
- [ ] I did not commit `.env`, secrets, dumps, or project data.
- [ ] The change is limited to one concern.

## Screenshots or notes

<!-- For documentation or UI changes. Remove this section if not applicable. -->

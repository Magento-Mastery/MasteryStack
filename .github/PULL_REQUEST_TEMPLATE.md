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
bash -n masterystack bin/mastery bin/dev install.sh start.sh stop.sh scripts/*.sh
```

## Checklist

- [ ] I read `CONTRIBUTING.md` and `CODE_OF_CONDUCT.md`.
- [ ] I updated the README and relevant docs for behavior changes.
- [ ] I added or updated a `CHANGELOG.md` entry when appropriate.
- [ ] I did not commit `.env`, secrets, dumps, or project data.
- [ ] The change is limited to one concern.

## Screenshots or notes

<!-- For documentation or UI changes. Remove this section if not applicable. -->

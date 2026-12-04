# Upgrade instructions

MasteryStack 1.0.0 is the first public release. There is no supported in-place
upgrade from pre-1.0 checkouts; treat those as a fresh install.

## Before upgrading a 1.0.x checkout

1. Read [CHANGELOG.md](../CHANGELOG.md) and the target release notes in
   `docs/releases/`.
2. Back up databases and anything you cannot recreate:

   ```bash
   ./masterystack db backup mysql80 <db> dump/<db>-pre-upgrade.sql.gz
   ./masterystack db backup mysql84 <db> dump/<db>-pre-upgrade.sql.gz
   cp -a .env .env.backup
   ```

   Copy `data/` separately if it is not in version control.
3. Note the current tag: `git describe --tags --always`.

## Upgrade a 1.0.x checkout

```bash
git fetch --tags
git checkout v1.0.x
```

Compare `.env.example` with your `.env` and add or update any new variables.
Then rebuild and restart:

```bash
./masterystack validate
./masterystack install
./masterystack start
./masterystack status
```

Rebuild search images only if you use search:

```bash
./bin/mastery build opensearch
./bin/mastery build elasticsearch
```

## Search engine major upgrades

Search volumes are not compatible across major versions. This deletes the index;
reindex after starting the new engine.

```bash
./bin/mastery search down all
docker volume rm mastery-stack_os_data mastery-stack_es_data
# Set OS_VERSION or ES_VERSION in .env, then:
./bin/mastery build opensearch   # or: ./bin/mastery build elasticsearch
./masterystack search opensearch # or: ./masterystack search elasticsearch
```

## MySQL major upgrades

Do not point a MySQL 8.4 container at an existing 8.0 volume. Dump from the old
container, create the new volume, and restore:

```bash
./masterystack db backup mysql80 <db> dump/<db>-pre-upgrade.sql.gz
./masterystack db restore mysql84 <db> dump/<db>-pre-upgrade.sql.gz
```

The same rule applies when changing `MYSQL_ROOT_PASSWORD` after the first start:
run `ALTER USER` inside MySQL or recreate the volume.

## Rollback

Check out the previous tag and restore the matching `.env` backup. Database and
search volumes may not downgrade; restore the dumps taken before the upgrade.

```bash
git checkout <previous-tag>
cp -a .env.backup .env
./masterystack install
./masterystack start
```

## Fresh install

For a new machine, follow [Install MasteryStack on
Ubuntu](guide/installation-ubuntu.md) or the quick start in
[README.md](../README.md).

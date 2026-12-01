# MySQL initialization scripts

Files in `80/` are mounted into MySQL 8.0's `/docker-entrypoint-initdb.d/`;
files in `84/` into MySQL 8.4's. They run **only on first initialization** (when
the data volume is empty), in alphabetical order. Supported: `.sh`, `.sql`,
`.sql.gz`.

Example: add `80/01-create-app.sql`:
```sql
CREATE DATABASE IF NOT EXISTS app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

To re-run init scripts, remove the corresponding volume (destructive):
`docker volume rm mastery-stack_mysql80_data`

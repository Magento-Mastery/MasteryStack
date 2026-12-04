# Service Reference

| Service | Type | Profile | Host address | Container port | Notes |
|---|---|---|---|---|---|
| nginx | web | core | `127.0.0.1:80` | 80 | Generated vhosts in `config/nginx/conf.d` |
| php82–php85 | PHP-FPM | core | — | 9000 | Per-version config and limits |
| dashboard | PHP-FPM | core | via nginx | 9000 | Read-only status page and JSON endpoint for `localhost` and `127.0.0.1` |
| mysql80 | database | core | `127.0.0.1:3380` | 3306 | Default database, persistent volume |
| mysql84 | database | core | `127.0.0.1:3384` | 3306 | MySQL 8.4 for newer apps |
| mailpit | email | core | `127.0.0.1:8025` / `127.0.0.1:1025` | 8025 / 1025 | Default SMTP catcher |
| phpmyadmin | database UI | core | `127.0.0.1:8080` | 80 | `PMA_ARBITRARY=1` |
| portainer | admin UI | core | `127.0.0.1:9443` | 9443 | Docker socket mounted |
| opensearch | search | opensearch | `127.0.0.1:9201` | 9200 | Single-node development mode |
| opensearch-dashboards | search UI | opensearch | `127.0.0.1:5601` | 5601 | Matches OpenSearch version |
| elasticsearch | search | elasticsearch | `127.0.0.1:9200` | 9200 | Single-node development mode |
| kibana | search UI | elasticsearch | `127.0.0.1:5602` | 5601 | Matches Elasticsearch version |
| redis | cache | redis | `127.0.0.1:6379` | 6379 | Password, AOF, memory limit |
| rabbitmq | queue | rabbitmq | `127.0.0.1:5672` / `127.0.0.1:15672` | 5672 / 15672 | AMQP + management UI |
| valkey | cache | valkey | `127.0.0.1:6380` | 6379 | Redis-compatible |
| mailhog | email | mailhog | `127.0.0.1:8026` / `127.0.0.1:1026` | 8025 / 1025 | Compatibility option |
| node | tooling | node | `127.0.0.1:5173` | 5173 | Configurable Node version |

Host ports, credentials, memory limits, and versions are configurable in `.env`; see [`.env.example`](../../.env.example).

Use `./masterystack status` to inspect running services and health. Search and optional services are started explicitly; see [Optional services](../optional-services.md).

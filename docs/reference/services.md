# Service Reference

| Service | Type | Profile | Host default | Container | Notes |
|---|---|---|---|---|---|
| nginx | web | core | 80 | 80 | vhosts in `config/nginx/conf.d` |
| php82-php85 | PHP-FPM | core | — | 9000 | per-version config/limits |
| mysql80 | DB | core | 127.0.0.1:3380 | 3306 | default DB, persistent volume |
| mysql84 | DB | core | 127.0.0.1:3384 | 3306 | optional MySQL 8.4 |
| mailpit | email | core | 127.0.0.1:8025/1025 | 8025/1025 | default SMTP catcher |
| phpmyadmin | DB UI | core | 127.0.0.1:8080 | 80 | PMA_ARBITRARY enabled |
| portainer | admin | core | 127.0.0.1:9443 | 9443 | Docker socket mounted |
| opensearch | search | opensearch | 127.0.0.1:9201 | 9200 | single-node dev |
| opensearch-dashboards | UI | opensearch | 127.0.0.1:5601 | 5601 | matches OS version |
| elasticsearch | search | elasticsearch | 127.0.0.1:9200 | 9200 | single-node dev |
| kibana | UI | elasticsearch | 127.0.0.1:5602 | 5601 | matches ES version |
| redis | cache | redis | 127.0.0.1:6379 | 6379 | password, AOF, memory limit |
| rabbitmq | queue | rabbitmq | 127.0.0.1:5672/15672 | 5672/15672 | management UI |
| valkey | cache | valkey | 127.0.0.1:6380 | 6379 | Redis-compatible |
| mailhog | email | mailhog | 127.0.0.1:8026/1026 | 8025/1025 | compatibility option |
| node | tooling | node | 127.0.0.1:5173 | 5173 | configurable Node version |

See `.env.example` for all configurable ports/credentials/limits.

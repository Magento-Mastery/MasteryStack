# Optional caching & messaging services

Optional services live in `compose/optional.yml` and use Docker Compose profiles. **They do not start with `dev up`**.

## Start / stop

```bash
# Redis
docker compose -f docker-compose.yml -f compose/optional.yml --profile redis up -d
# RabbitMQ
docker compose -f docker-compose.yml -f compose/optional.yml --profile rabbitmq up -d
# Valkey (Redis-compatible alternative)
docker compose -f docker-compose.yml -f compose/optional.yml --profile valkey up -d

# Stop one
docker compose -f docker-compose.yml -f compose/optional.yml --profile redis down
```

## Connection details

| Service | From Docker containers | From host | Credentials / notes |
|---------|------------------------|-----------|---------------------|
| Redis | `redis:6379` | `127.0.0.1:${REDIS_PORT:-6379}` | password `$REDIS_PASSWORD` |
| RabbitMQ AMQP | `rabbitmq:5672` | `127.0.0.1:${RABBITMQ_PORT:-5672}` | `$RABBITMQ_USER` / `$RABBITMQ_PASSWORD`, vhost `$RABBITMQ_VHOST` |
| RabbitMQ UI | — | `http://localhost:${RABBITMQ_MANAGEMENT_PORT:-15672}` | same user/password |
| Valkey | `valkey:6379` | `127.0.0.1:${VALKEY_PORT:-6380}` | password `$VALKEY_PASSWORD` |

All have healthchecks and persistent volumes (`redis_data`, `rabbitmq_data`, `valkey_data`).

## PHP connectivity examples

### Redis / Valkey (phpredis extension, already installed)

```php
$redis = new Redis();
$redis->connect(getenv('REDIS_HOST') ?: 'redis', (int)(getenv('REDIS_PORT') ?: 6379));
$redis->auth(getenv('REDIS_PASSWORD') ?: 'redis');
$redis->set('ping', 'pong');
echo $redis->get('ping');
```

For Valkey, point host to `valkey` (port 6379 inside Docker) and use `VALKEY_PASSWORD`. Valkey is Redis-protocol compatible.

### RabbitMQ (php-amqplib via Composer)

```bash
composer require php-amqplib/php-amqplib
```

```php
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

$c = new AMQPStreamConnection('rabbitmq', 5672, 'mastery', 'mastery', '/');
$ch = $c->channel();
$ch->queue_declare('hello', false, false, false, false);
$ch->basic_publish(new AMQPMessage('hi'), '', 'hello');
$ch->close(); $c->close();
```

## Magento 2 configuration

### Redis (session/cache/page cache)

```bash
bin/magento setup:config:set --cache-backend=redis --cache-backend-redis-server=redis --cache-backend-redis-port=6379 --cache-backend-redis-password=redis --cache-backend-redis-db=0
bin/magento setup:config:set --page-cache=redis --page-cache-redis-server=redis --page-cache-redis-port=6379 --page-cache-redis-password=redis --page-cache-redis-db=1
bin/magento setup:config:set --session-save=redis --session-save-redis-host=redis --session-save-redis-port=6379 --session-save-redis-password=redis --session-save-redis-db=2
```

### RabbitMQ

```bash
bin/magento setup:config:set --amqp-host=rabbitmq --amqp-port=5672 --amqp-user=mastery --amqp-password=mastery --amqp-virtualhost=/
```

### Valkey

Use the same Redis configuration, but set host to `valkey` and port `6379` (container network). Valkey is wire-compatible for standard Redis usage.

## Laravel configuration

`.env`:

```dotenv
# Redis
REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=redis
REDIS_PORT=6379

# Queue (RabbitMQ)
QUEUE_CONNECTION=rabbitmq
RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=mastery
RABBITMQ_PASSWORD=mastery
RABBITMQ_VHOST=/
```

For RabbitMQ queues, install a Laravel queue driver package (e.g. `vyuldashev/laravel-queue-rabbitmq`) and configure `config/queue.php` per package docs. For Valkey, use the Redis driver with `REDIS_HOST=valkey`.

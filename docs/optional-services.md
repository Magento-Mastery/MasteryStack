# Optional caching and messaging services

Optional services live in `compose/optional.yml` and use Docker Compose profiles. They are **not started** by `./masterystack start`.

## Start and stop

```bash
# Redis
./masterystack optional redis up
./masterystack optional redis down

# RabbitMQ
./masterystack optional rabbitmq up
./masterystack optional rabbitmq down

# Valkey (Redis-compatible alternative)
./masterystack optional valkey up
./masterystack optional valkey down
```

`./masterystack optional <service> down` stops only that service. `./masterystack stop` stops core services only.

For direct Compose control, target the service explicitly so the whole core stack is not started accidentally:

```bash
docker compose -f docker-compose.yml -f compose/optional.yml --profile redis up -d redis
docker compose -f docker-compose.yml -f compose/optional.yml --profile redis stop redis
```

## Connection details

| Service | From Docker containers | From host | Credentials / notes |
|---|---|---|---|
| Redis | `redis:6379` | `127.0.0.1:${REDIS_PORT:-6379}` | Password `$REDIS_PASSWORD` |
| RabbitMQ AMQP | `rabbitmq:5672` | `127.0.0.1:${RABBITMQ_PORT:-5672}` | `$RABBITMQ_USER` / `$RABBITMQ_PASSWORD`, vhost `$RABBITMQ_VHOST` |
| RabbitMQ UI | — | `http://127.0.0.1:${RABBITMQ_MANAGEMENT_PORT:-15672}` | Same user/password |
| Valkey | `valkey:6379` | `127.0.0.1:${VALKEY_PORT:-6380}` | Password `$VALKEY_PASSWORD` |

All three have healthchecks and persistent volumes: `redis_data`, `rabbitmq_data`, and `valkey_data`.

## PHP connectivity examples

### Redis / Valkey

The `redis` PHP extension is already installed.

```php
$redis = new Redis();
$redis->connect(getenv('REDIS_HOST') ?: 'redis', (int) (getenv('REDIS_PORT') ?: 6379));
$redis->auth(getenv('REDIS_PASSWORD') ?: 'redis');
$redis->set('ping', 'pong');
echo $redis->get('ping');
```

For Valkey, use host `valkey`, port `6379` inside Docker, and `$VALKEY_PASSWORD`. Valkey is Redis-protocol compatible.

### RabbitMQ

Install the PHP client in your project:

```bash
./bin/mastery exec 8.3 shop composer require php-amqplib/php-amqplib
```

```php
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

$c = new AMQPStreamConnection('rabbitmq', 5672, 'mastery', 'mastery', '/');
$ch = $c->channel();
$ch->queue_declare('hello', false, false, false, false);
$ch->basic_publish(new AMQPMessage('hi'), '', 'hello');
$ch->close();
$c->close();
```

## Magento 2 configuration

### Redis / Valkey for cache and sessions

```bash
bin/magento setup:config:set \
  --cache-backend=redis \
  --cache-backend-redis-server=redis \
  --cache-backend-redis-port=6379 \
  --cache-backend-redis-password=redis \
  --cache-backend-redis-db=0
```

```bash
bin/magento setup:config:set \
  --page-cache=redis \
  --page-cache-redis-server=redis \
  --page-cache-redis-port=6379 \
  --page-cache-redis-password=redis \
  --page-cache-redis-db=1
```

```bash
bin/magento setup:config:set \
  --session-save=redis \
  --session-save-redis-host=redis \
  --session-save-redis-port=6379 \
  --session-save-redis-password=redis \
  --session-save-redis-db=2
```

For Valkey, use `valkey` as the host and the same Redis configuration. Use `$VALKEY_PASSWORD` if you changed the default.

### RabbitMQ

```bash
bin/magento setup:config:set \
  --amqp-host=rabbitmq \
  --amqp-port=5672 \
  --amqp-user=mastery \
  --amqp-password=mastery \
  --amqp-virtualhost=/
```

## Laravel configuration

Add the following to the application `.env`:

```dotenv
# Redis
REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=redis
REDIS_PORT=6379

# Queue (requires a RabbitMQ queue driver package)
QUEUE_CONNECTION=rabbitmq
RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=mastery
RABBITMQ_PASSWORD=mastery
RABBITMQ_VHOST=/
```

For RabbitMQ queues, install a Laravel queue driver such as `vyuldashev/laravel-queue-rabbitmq` and configure `config/queue.php` according to that package. For Valkey, use the Redis driver with `REDIS_HOST=valkey` and `VALKEY_PASSWORD`.

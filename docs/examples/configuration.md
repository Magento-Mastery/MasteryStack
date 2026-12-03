# Configuration Examples

## Set PHP default and create site

```bash
./masterystack php 8.3
./masterystack site add shop.test magento 8.3 shop
```

## Enable OpenSearch for Magento

```bash
./masterystack search opensearch
# Magento install flags:
# --search-engine=opensearch --opensearch-host=opensearch --opensearch-port=9200
```

## Enable Redis for Laravel

```bash
./masterystack optional redis up
```

`.env` in Laravel app:
```dotenv
REDIS_HOST=redis
REDIS_PASSWORD=redis
REDIS_PORT=6379
```

## Node frontend build

```bash
./masterystack optional node up
./bin/mastery node myapp npm ci
./bin/mastery node myapp npm run build
```

## Apply performance profile

```bash
./masterystack profile balanced
./masterystack restart
```

## Custom local port

Edit `.env`:
```dotenv
HTTP_PORT=8088
MYSQL80_PORT=3390
```
Then `./masterystack start`.

# Five-minute demo

This walkthrough starts MasteryStack, creates a site on a specific PHP version, and opens the developer tools.

## 1. Start the stack

```bash
./masterystack validate
./masterystack install
./masterystack start
./masterystack status
```

Core services should be running: `nginx`, `dashboard`, `php82`–`php85`, `mysql80`, `mysql84`, `mailpit`, `phpmyadmin`, and `portainer`.

## 2. Create a demo site

```bash
mkdir -p data/demo/public
cat > data/demo/public/index.php <<'PHP'
<?php
echo "MasteryStack demo\n";
echo "PHP " . PHP_VERSION . "\n";
echo "MySQL extension: " . (extension_loaded('pdo_mysql') ? 'yes' : 'no') . "\n";
echo "Redis extension: " . (extension_loaded('redis') ? 'yes' : 'no') . "\n";
PHP

./masterystack site add demo.test custom 8.3 demo
curl -s http://demo.test/
```

Expected output:

```text
MasteryStack demo
PHP 8.3.x
MySQL extension: yes
Redis extension: yes
```

## 3. Try a second PHP version

```bash
mkdir -p data/legacy/public
printf '<?php echo PHP_VERSION;' > data/legacy/public/index.php
./masterystack site add legacy.test custom 8.2 legacy
curl -s http://legacy.test/
```

Expected output starts with `8.2.`. The two sites share the same stack but use different PHP-FPM services.

## 4. Open the tools

| Tool | URL |
|---|---|
| Dashboard | <http://localhost> |
| phpMyAdmin | <http://127.0.0.1:8080> |
| Mailpit | <http://127.0.0.1:8025> |
| Portainer | <https://127.0.0.1:9443> |

![Portainer dashboard](images/portainer-dashboard.png)

## 5. Start optional services

```bash
./masterystack search opensearch
./masterystack optional redis up
```

![OpenSearch Dashboards](images/opensearch-dashboards.png)

Then connect from PHP inside a container:

```bash
./bin/mastery exec 8.3 demo php -r \
  '$r = new Redis(); $r->connect("redis", 6379); $r->auth("redis"); echo $r->ping();'
```

Expected output: `PONG`.

## 6. Clean up the demo sites

```bash
./masterystack site rm demo.test
./masterystack site rm legacy.test
rm -rf data/demo data/legacy
```

`site rm` removes the Nginx vhost and the `/etc/hosts` entry. Optional services and the core stack keep running until you stop them.

```bash
./masterystack optional redis down
./masterystack search off
./masterystack stop
```

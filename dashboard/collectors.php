<?php
declare(strict_types=1);

const DASHBOARD_NGINX_CONF_DIR = '/var/www-dashboard-nginx';
const DASHBOARD_PHP_RUNTIME_DIR = '/run/masterystack';
const DASHBOARD_DATA_DIR = '/var/www';
const DASHBOARD_PHP_LIMITS = [
    'memory_limit',
    'max_execution_time',
    'max_input_time',
    'upload_max_filesize',
    'post_max_size',
    'max_input_vars',
];

function dashboard_env_port(string $key, int $default): int
{
    $value = getenv($key);
    if ($value === false || $value === '' || !ctype_digit($value)) {
        return $default;
    }

    $port = (int) $value;

    return ($port >= 1 && $port <= 65535) ? $port : $default;
}

function dashboard_url(string $scheme, int $port, string $path = ''): string
{
    return sprintf('%s://127.0.0.1:%d%s', $scheme, $port, $path);
}

function dashboard_catalog(): array
{
    return [
        ['name' => 'nginx', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'nginx', 'port' => 80], 'ports' => [['port' => dashboard_env_port('DASHBOARD_HTTP_PORT', 80), 'container' => 80]]],
        ['name' => 'dashboard', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'dashboard', 'port' => 9000]],
        ['name' => 'php82', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'php82', 'port' => 9000]],
        ['name' => 'php83', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'php83', 'port' => 9000]],
        ['name' => 'php84', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'php84', 'port' => 9000]],
        ['name' => 'php85', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'php85', 'port' => 9000]],
        ['name' => 'mysql80', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'mysql80', 'port' => 3306], 'ports' => [['port' => dashboard_env_port('DASHBOARD_MYSQL80_PORT', 3380), 'container' => 3306]]],
        ['name' => 'mysql84', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'mysql84', 'port' => 3306], 'ports' => [['port' => dashboard_env_port('DASHBOARD_MYSQL84_PORT', 3384), 'container' => 3306]]],
        ['name' => 'mailpit', 'kind' => 'core', 'probe' => ['type' => 'http', 'url' => 'http://mailpit:8025/livez'], 'ports' => [
            ['port' => dashboard_env_port('DASHBOARD_MAILPIT_HTTP_PORT', 8025), 'container' => 8025],
            ['port' => dashboard_env_port('DASHBOARD_MAILPIT_SMTP_PORT', 1025), 'container' => 1025],
        ]],
        ['name' => 'phpmyadmin', 'kind' => 'core', 'probe' => ['type' => 'http', 'url' => 'http://phpmyadmin/'], 'ports' => [['port' => dashboard_env_port('DASHBOARD_PHPMYADMIN_PORT', 8080), 'container' => 80]]],
        ['name' => 'portainer', 'kind' => 'core', 'probe' => ['type' => 'tcp', 'host' => 'portainer', 'port' => 9443], 'ports' => [['port' => dashboard_env_port('DASHBOARD_PORTAINER_PORT', 9443), 'container' => 9443]]],
        ['name' => 'mailhog', 'kind' => 'optional', 'profile' => 'mailhog', 'probe' => ['type' => 'http', 'url' => 'http://mailhog:8025/'], 'ports' => [
            ['port' => dashboard_env_port('DASHBOARD_MAILHOG_HTTP_PORT', 8026), 'container' => 8025],
            ['port' => dashboard_env_port('DASHBOARD_MAILHOG_SMTP_PORT', 1026), 'container' => 1025],
        ]],
        ['name' => 'node', 'kind' => 'optional', 'profile' => 'node', 'probe' => ['type' => 'tcp', 'host' => 'node', 'port' => 5173], 'ports' => [['port' => dashboard_env_port('DASHBOARD_NODE_PORT', 5173), 'container' => 5173]]],
        ['name' => 'redis', 'kind' => 'optional', 'profile' => 'redis', 'probe' => ['type' => 'tcp', 'host' => 'redis', 'port' => 6379], 'ports' => [['port' => dashboard_env_port('DASHBOARD_REDIS_PORT', 6379), 'container' => 6379]]],
        ['name' => 'rabbitmq', 'kind' => 'optional', 'profile' => 'rabbitmq', 'probe' => ['type' => 'http', 'url' => 'http://rabbitmq:15672/'], 'ports' => [
            ['port' => dashboard_env_port('DASHBOARD_RABBITMQ_PORT', 5672), 'container' => 5672],
            ['port' => dashboard_env_port('DASHBOARD_RABBITMQ_MANAGEMENT_PORT', 15672), 'container' => 15672],
        ]],
        ['name' => 'valkey', 'kind' => 'optional', 'profile' => 'valkey', 'probe' => ['type' => 'tcp', 'host' => 'valkey', 'port' => 6379], 'ports' => [['port' => dashboard_env_port('DASHBOARD_VALKEY_PORT', 6380), 'container' => 6379]]],
        ['name' => 'opensearch', 'kind' => 'optional', 'profile' => 'opensearch', 'probe' => ['type' => 'http', 'url' => 'http://opensearch:9200/_cluster/health'], 'ports' => [['port' => dashboard_env_port('DASHBOARD_OS_PORT', 9201), 'container' => 9200]]],
        ['name' => 'opensearch-dashboards', 'kind' => 'optional', 'profile' => 'opensearch', 'probe' => ['type' => 'http', 'url' => 'http://opensearch-dashboards:5601/api/status'], 'ports' => [['port' => dashboard_env_port('DASHBOARD_OS_DASHBOARDS_PORT', 5601), 'container' => 5601]]],
        ['name' => 'elasticsearch', 'kind' => 'optional', 'profile' => 'elasticsearch', 'probe' => ['type' => 'http', 'url' => 'http://elasticsearch:9200/_cluster/health'], 'ports' => [['port' => dashboard_env_port('DASHBOARD_ES_PORT', 9200), 'container' => 9200]]],
        ['name' => 'kibana', 'kind' => 'optional', 'profile' => 'elasticsearch', 'probe' => ['type' => 'http', 'url' => 'http://kibana:5601/api/status'], 'ports' => [['port' => dashboard_env_port('DASHBOARD_KIBANA_PORT', 5602), 'container' => 5601]]],
    ];
}

function dashboard_probe(array $targets): array
{
    if (!function_exists('curl_multi_init')) {
        return array_fill_keys(array_keys($targets), ['errno' => null, 'code' => 0, 'connected' => false]);
    }

    $multi = curl_multi_init();
    $handles = [];

    foreach ($targets as $key => $target) {
        $ch = curl_init();
        $options = [
            CURLOPT_URL => $target['type'] === 'http' ? $target['url'] : 'http://' . $target['host'] . ':' . $target['port'] . '/',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 500,
            CURLOPT_TIMEOUT_MS => 800,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT => 'MasteryStack dashboard',
            CURLOPT_HTTPHEADER => ['Connection: close'],
            CURLOPT_NOBODY => $target['type'] === 'http',
        ];
        if ($target['type'] === 'tcp') {
            $options[CURLOPT_CONNECT_ONLY] = true;
        }
        curl_setopt_array($ch, $options);
        curl_multi_add_handle($multi, $ch);
        $handles[$key] = $ch;
    }

    do {
        $status = curl_multi_exec($multi, $active);
        if ($active) {
            curl_multi_select($multi, 0.1);
        }
    } while ($active && $status === CURLM_OK);

    while (curl_multi_info_read($multi) !== false) {
    }

    $results = [];
    foreach ($handles as $key => $ch) {
        $results[$key] = [
            'errno' => curl_errno($ch),
            'code' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
            'connected' => (float) curl_getinfo($ch, CURLINFO_CONNECT_TIME) > 0,
        ];
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);

    return $results;
}

function dashboard_default_php(): string
{
    $value = getenv('DEFAULT_PHP');

    return is_string($value) && preg_match('/^8\.[2-5]$/', $value) === 1 ? $value : 'unknown';
}

function dashboard_probe_state(array $service, array $result): string
{
    $errno = $result['errno'] ?? null;
    $code = (int) ($result['code'] ?? 0);

    if ($errno === 0) {
        if (($service['probe']['type'] ?? '') === 'http' && $code >= 500) {
            return 'down';
        }

        return 'up';
    }

    if ($errno === 6) {
        return $service['kind'] === 'optional' ? 'not enabled' : 'down';
    }

    if ($errno === 28 && ($result['connected'] ?? false)) {
        return 'unknown';
    }

    if (in_array($errno, [7, 28, 35, 52], true)) {
        return 'down';
    }

    return 'unknown';
}

function dashboard_php(): array
{
    $extensions = array_values(array_unique(array_map('strval', get_loaded_extensions())));
    sort($extensions, SORT_STRING | SORT_FLAG_CASE);

    return [
        'service' => 'dashboard',
        'state' => 'up',
        'version' => PHP_VERSION,
        'extensions' => $extensions,
        'limits' => [
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'max_input_time' => ini_get('max_input_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_input_vars' => ini_get('max_input_vars'),
        ],
    ];
}

function dashboard_php_runtime_parse(string $raw): ?array
{
    try {
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (Throwable) {
        return null;
    }
    if (!is_array($data)) {
        return null;
    }

    $extensions = array_values(array_filter($data['extensions'] ?? [], 'is_string'));
    sort($extensions, SORT_STRING | SORT_FLAG_CASE);

    $limits = [];
    foreach (DASHBOARD_PHP_LIMITS as $key) {
        if (isset($data['limits'][$key]) && is_string($data['limits'][$key])) {
            $limits[$key] = $data['limits'][$key];
        }
    }

    return [
        'version' => is_string($data['version'] ?? null) ? $data['version'] : 'unknown',
        'extensions' => $extensions,
        'limits' => $limits,
    ];
}

function dashboard_php_runtime_snapshot(string $version): ?array
{
    $file = DASHBOARD_PHP_RUNTIME_DIR . '/php-' . $version . '.json';
    if (!is_file($file)) {
        return null;
    }

    $raw = @file_get_contents($file);

    return $raw === false ? null : dashboard_php_runtime_parse($raw);
}

function dashboard_php_runtimes(array $states): array
{
    $runtimes = [dashboard_php()];
    foreach (['8.2' => 'php82', '8.3' => 'php83', '8.4' => 'php84', '8.5' => 'php85'] as $version => $service) {
        $state = $states[$service] ?? 'unknown';
        $snapshot = $state === 'up' ? dashboard_php_runtime_snapshot($version) : null;
        $runtimes[] = [
            'service' => $service,
            'state' => $state,
            'version' => $snapshot['version'] ?? 'unknown',
            'extensions' => $snapshot['extensions'] ?? [],
            'limits' => $snapshot['limits'] ?? [],
        ];
    }

    return $runtimes;
}

function dashboard_nginx_version(): string
{
    $software = $_SERVER['SERVER_SOFTWARE'] ?? '';
    if (preg_match('#nginx/([0-9][0-9.]+)#', (string) $software, $match)) {
        return $match[1];
    }

    return 'unknown';
}

function dashboard_mysql_query(string $host): ?array
{
    $password = getenv('MYSQL_ROOT_PASSWORD');
    if ($password === false || $password === '') {
        return null;
    }

    try {
        $pdo = new PDO(
            'mysql:host=' . $host . ';port=3306;dbname=information_schema;charset=utf8mb4',
            'root',
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 1, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $version = $pdo->query('SELECT VERSION()')->fetchColumn();
        $rows = $pdo->query(
            'SELECT s.schema_name AS name, COALESCE(SUM(t.data_length + t.index_length), 0) AS size_bytes
             FROM information_schema.schemata s
             LEFT JOIN information_schema.tables t ON t.table_schema = s.schema_name
             GROUP BY s.schema_name
             ORDER BY s.schema_name'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return null;
    }

    $system = ['information_schema', 'mysql', 'performance_schema', 'sys'];
    $databases = [];
    foreach ($rows as $row) {
        $name = (string) $row['name'];
        $databases[] = [
            'name' => $name,
            'size_bytes' => (int) $row['size_bytes'],
            'system' => in_array($name, $system, true),
        ];
    }

    return ['version' => (string) $version, 'databases' => $databases];
}

function dashboard_mysql(array $states): array
{
    $servers = [
        ['service' => 'mysql80', 'host' => 'mysql80', 'port' => dashboard_env_port('DASHBOARD_MYSQL80_PORT', 3380)],
        ['service' => 'mysql84', 'host' => 'mysql84', 'port' => dashboard_env_port('DASHBOARD_MYSQL84_PORT', 3384)],
    ];

    $result = [];
    foreach ($servers as $server) {
        $entry = [
            'service' => $server['service'],
            'port' => $server['port'],
            'state' => $states[$server['service']] ?? 'unknown',
            'version' => 'unknown',
            'databases' => null,
        ];
        if ($entry['state'] === 'up') {
            $data = dashboard_mysql_query($server['host']);
            if ($data !== null) {
                $entry['version'] = $data['version'];
                $entry['databases'] = $data['databases'];
            }
        }
        $result[] = $entry;
    }

    return $result;
}

function dashboard_resolve_vars(?string $value, array $sets, int $depth = 0): ?string
{
    if ($value === null || $depth > 5) {
        return $value;
    }

    $resolved = preg_replace_callback('/\$(\w+)/', static function (array $match) use ($sets): string {
        return $sets['$' . $match[1]] ?? $match[0];
    }, $value);

    if ($resolved === null || $resolved === $value) {
        return $resolved;
    }

    return dashboard_resolve_vars($resolved, $sets, $depth + 1);
}

function dashboard_parse_vhost(string $config): ?array
{
    $config = preg_replace('/^\s*#.*$/m', '', $config) ?? $config;
    preg_match_all('/^\s*server_name\s+([^;]+);/m', $config, $matches);

    $domains = [];
    foreach ($matches[1] as $line) {
        foreach (preg_split('/\s+/', trim($line)) ?: [] as $domain) {
            if ($domain !== '' && $domain !== '_' && $domain !== 'localhost') {
                $domains[] = $domain;
            }
        }
    }
    $domains = array_values(array_unique($domains));
    if ($domains === []) {
        return null;
    }

    preg_match_all('/^\s*set\s+(\$\w+)\s+([^;]+);/m', $config, $setMatches, PREG_SET_ORDER);
    $sets = [];
    foreach ($setMatches as $set) {
        $sets[$set[1]] = trim($set[2]);
    }

    preg_match('/^\s*root\s+([^;]+);/m', $config, $root);
    $rootPath = isset($root[1]) ? trim($root[1]) : null;
    $rootPath = dashboard_resolve_vars($rootPath, $sets);

    $phpVersion = 'unknown';
    $phpTarget = $sets['$php'] ?? null;
    if (is_string($phpTarget) && preg_match('/php(\d)(\d)/', $phpTarget, $phpMatch)) {
        $phpVersion = $phpMatch[1] . '.' . $phpMatch[2];
    }

    return [
        'domain' => $domains[0],
        'domains' => $domains,
        'root' => $rootPath,
        'php' => $phpVersion,
    ];
}

function dashboard_vhost_php_service(array $vhost): string
{
    $php = $vhost['php'] ?? '';
    if (!is_string($php) || preg_match('/^8\.[2-5]$/', $php) !== 1) {
        return 'unknown';
    }

    return 'php' . str_replace('.', '', $php);
}

function dashboard_probe_sites(array $vhosts): array
{
    if (!function_exists('curl_multi_init') || $vhosts === []) {
        return [];
    }

    $multi = curl_multi_init();
    $handles = [];

    foreach ($vhosts as $index => $vhost) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => 'http://nginx/',
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 500,
            CURLOPT_TIMEOUT_MS => 1000,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT => 'MasteryStack dashboard',
            CURLOPT_HTTPHEADER => ['Host: ' . $vhost['domain'], 'Connection: close'],
        ]);
        curl_multi_add_handle($multi, $ch);
        $handles[$index] = $ch;
    }

    do {
        $status = curl_multi_exec($multi, $active);
        if ($active) {
            curl_multi_select($multi, 0.1);
        }
    } while ($active && $status === CURLM_OK);

    while (curl_multi_info_read($multi) !== false) {
    }

    $results = [];
    foreach ($handles as $index => $ch) {
        $results[$index] = [
            'errno' => curl_errno($ch),
            'code' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
        ];
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);

    return $results;
}

function dashboard_site_health(array $vhost, array $states, array $probe): array
{
    $phpService = dashboard_vhost_php_service($vhost);
    $root = $vhost['root'] ?? null;
    $rootExists = null;
    if (is_string($root) && ($root === DASHBOARD_DATA_DIR || str_starts_with($root, DASHBOARD_DATA_DIR . '/'))) {
        $rootExists = is_dir($root);
    }

    $errno = $probe['errno'] ?? null;
    $code = (int) ($probe['code'] ?? 0);
    if ($errno === 0) {
        $responds = ($code >= 200 && $code < 400) ? 'up' : 'down';
    } elseif ($errno === 28) {
        $responds = 'unknown';
    } else {
        $responds = 'down';
    }

    return [
        'php_service' => $phpService,
        'php' => $states[$phpService] ?? 'unknown',
        'root_exists' => $rootExists,
        'responds' => ['state' => $responds, 'code' => $code],
    ];
}

function dashboard_vhosts(array $states): ?array
{
    if (!is_dir(DASHBOARD_NGINX_CONF_DIR)) {
        return null;
    }

    $vhosts = [];
    foreach (glob(DASHBOARD_NGINX_CONF_DIR . '/*.conf') ?: [] as $file) {
        if (basename($file) === '00-common.conf') {
            continue;
        }
        $config = @file_get_contents($file);
        if ($config === false) {
            continue;
        }
        $vhost = dashboard_parse_vhost($config);
        if ($vhost !== null) {
            $vhost['file'] = basename($file);
            $vhosts[] = $vhost;
        }
    }
    usort($vhosts, static fn (array $a, array $b): int => strcmp($a['domain'], $b['domain']));

    $probes = dashboard_probe_sites($vhosts);
    foreach (array_keys($vhosts) as $index) {
        $vhosts[$index]['health'] = dashboard_site_health($vhosts[$index], $states, $probes[$index] ?? []);
    }

    return $vhosts;
}

function dashboard_published_ports(array $catalog): array
{
    $ports = [];
    foreach ($catalog as $service) {
        foreach ($service['ports'] ?? [] as $port) {
            $ports[] = [
                'service' => $service['name'],
                'host' => '127.0.0.1',
                'port' => $port['port'],
                'container_port' => $port['container'],
            ];
        }
    }
    usort($ports, static fn (array $a, array $b): int => $a['port'] <=> $b['port'] ?: strcmp($a['service'], $b['service']));

    return $ports;
}

function dashboard_links(): array
{
    $links = [
        'dashboard' => dashboard_url('http', dashboard_env_port('DASHBOARD_HTTP_PORT', 80)),
        'mailpit' => dashboard_url('http', dashboard_env_port('DASHBOARD_MAILPIT_HTTP_PORT', 8025)),
        'mailhog' => dashboard_url('http', dashboard_env_port('DASHBOARD_MAILHOG_HTTP_PORT', 8026)),
        'phpmyadmin' => dashboard_url('http', dashboard_env_port('DASHBOARD_PHPMYADMIN_PORT', 8080)),
        'portainer' => dashboard_url('https', dashboard_env_port('DASHBOARD_PORTAINER_PORT', 9443)),
        'opensearch' => dashboard_url('http', dashboard_env_port('DASHBOARD_OS_PORT', 9201)),
        'opensearch-dashboards' => dashboard_url('http', dashboard_env_port('DASHBOARD_OS_DASHBOARDS_PORT', 5601)),
        'elasticsearch' => dashboard_url('http', dashboard_env_port('DASHBOARD_ES_PORT', 9200)),
        'kibana' => dashboard_url('http', dashboard_env_port('DASHBOARD_KIBANA_PORT', 5602)),
        'rabbitmq' => dashboard_url('http', dashboard_env_port('DASHBOARD_RABBITMQ_MANAGEMENT_PORT', 15672)),
        'node' => dashboard_url('http', dashboard_env_port('DASHBOARD_NODE_PORT', 5173)),
    ];

    return $links;
}

function dashboard_collect(): array
{
    $catalog = dashboard_catalog();
    $targets = [];
    foreach ($catalog as $service) {
        $targets[$service['name']] = $service['probe'];
    }

    $probes = dashboard_probe($targets);
    $states = [];
    $services = [];
    foreach ($catalog as $service) {
        $state = dashboard_probe_state($service, $probes[$service['name']] ?? []);
        $states[$service['name']] = $state;
        $entry = [
            'name' => $service['name'],
            'kind' => $service['kind'],
            'state' => $state,
        ];
        if (isset($service['profile'])) {
            $entry['profile'] = $service['profile'];
        }
        $services[] = $entry;
    }

    return [
        'generated_at' => gmdate('c'),
        'default_php' => dashboard_default_php(),
        'php' => dashboard_php_runtimes($states),
        'nginx' => ['version' => dashboard_nginx_version()],
        'services' => $services,
        'mysql' => dashboard_mysql($states),
        'vhosts' => dashboard_vhosts($states),
        'ports' => dashboard_published_ports($catalog),
        'links' => dashboard_links(),
    ];
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $check = static function (bool $ok, string $message): void {
        if (!$ok) {
            fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
            exit(1);
        }
    };

    $vhost = dashboard_parse_vhost("server {\n    server_name shop.test www.shop.test;\n    root /var/www/shop/pub;\n    set \$php php83:9000;\n}");
    $check($vhost !== null && $vhost['domain'] === 'shop.test' && $vhost['php'] === '8.3' && $vhost['root'] === '/var/www/shop/pub', 'vhost parse');

    $vhost = dashboard_parse_vhost("server {\n    server_name mag.test;\n    set \$MAGE_ROOT /var/www/mag;\n    root \$MAGE_ROOT/pub;\n    set \$php php84:9000;\n}");
    $check($vhost !== null && $vhost['root'] === '/var/www/mag/pub' && $vhost['php'] === '8.4', 'vhost variable resolution');
    $check(dashboard_vhost_php_service(['php' => '8.5']) === 'php85', 'vhost PHP service');

    $runtime = dashboard_php_runtime_parse('{"version":"8.2.36","extensions":["zip","bcmath"],"limits":{"memory_limit":"2G","unexpected":"x"}}');
    $check($runtime !== null && $runtime['version'] === '8.2.36' && $runtime['extensions'] === ['bcmath', 'zip'] && $runtime['limits'] === ['memory_limit' => '2G'], 'runtime snapshot parse');

    $health = dashboard_site_health(['php' => '8.3', 'root' => '/outside'], ['php83' => 'down'], ['errno' => 7, 'code' => 0]);
    $check($health['php'] === 'down' && $health['root_exists'] === null && $health['responds']['state'] === 'down', 'site health');

    $core = ['kind' => 'core', 'probe' => ['type' => 'tcp']];
    $optional = ['kind' => 'optional', 'probe' => ['type' => 'tcp']];
    $check(dashboard_probe_state($core, ['errno' => 6]) === 'down', 'core DNS failure is down');
    $check(dashboard_probe_state($optional, ['errno' => 6]) === 'not enabled', 'optional DNS failure is not enabled');
    $check(dashboard_probe_state($core, ['errno' => 7]) === 'down', 'refused core is down');
    $check(dashboard_probe_state($core, ['errno' => 28, 'connected' => true]) === 'unknown', 'connected timeout is unknown');
    $check(dashboard_probe_state($core, ['errno' => 0, 'code' => 200]) === 'up', 'successful probe is up');
    $check(dashboard_probe_state(['kind' => 'core', 'probe' => ['type' => 'http']], ['errno' => 0, 'code' => 503]) === 'down', 'HTTP 5xx is down');

    putenv('DEFAULT_PHP=8.4');
    $check(dashboard_default_php() === '8.4', 'default PHP');
    putenv('DEFAULT_PHP');

    echo 'collectors ok' . PHP_EOL;
}

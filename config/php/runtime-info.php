<?php
declare(strict_types=1);

$limit = static fn (string $key): string => (string) ini_get($key);
$runtime = [
    'version' => PHP_VERSION,
    'extensions' => array_values(array_unique(array_map('strval', get_loaded_extensions()))),
    'limits' => [
        'memory_limit' => $limit('memory_limit'),
        'max_execution_time' => $limit('max_execution_time'),
        'max_input_time' => $limit('max_input_time'),
        'upload_max_filesize' => $limit('upload_max_filesize'),
        'post_max_size' => $limit('post_max_size'),
        'max_input_vars' => $limit('max_input_vars'),
    ],
];
sort($runtime['extensions'], SORT_STRING | SORT_FLAG_CASE);

$dir = getenv('PHP_RUNTIME_DIR') ?: '/run/masterystack';
if (is_dir($dir) && is_writable($dir)) {
    $file = sprintf('%s/php-%d.%d.json', $dir, PHP_MAJOR_VERSION, PHP_MINOR_VERSION);
    $tmp = $file . '.tmp';
    file_put_contents($tmp, json_encode($runtime, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    chmod($tmp, 0644);
    rename($tmp, $file);
}

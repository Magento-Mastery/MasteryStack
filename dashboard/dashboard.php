<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__ . '/collectors.php';

try {
    echo json_encode(
        dashboard_collect(),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
    );
} catch (Throwable) {
    http_response_code(500);
    echo json_encode(['generated_at' => gmdate('c'), 'state' => 'unknown'], JSON_UNESCAPED_SLASHES);
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';

function qo_send_json(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function qo_send_error(string $message, int $statusCode = 400, array $context = []): void
{
    qo_log('ERROR', $message, $context);
    qo_send_json([
        'success' => false,
        'error' => $message,
    ], $statusCode);
}

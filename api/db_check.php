<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/config.php';
require_once __DIR__ . '/../lib/db.php';

try {
    $config = qo_load_config();
    $pdo = qo_connect_db($config);
    $pdo->query('SELECT 1');

    qo_send_json([
        'success' => true,
        'message' => 'Connexion BDD OK.',
    ]);
} catch (RuntimeException $exception) {
    qo_send_error($exception->getMessage(), 500);
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/state.php';
require_once __DIR__ . '/../lib/logger.php';

$rawInput = file_get_contents('php://input');
if ($rawInput === false) {
    qo_send_error('Impossible de lire la requête.', 400);
    return;
}

$decoded = json_decode($rawInput, true);
if (!is_array($decoded)) {
    qo_log('ERROR', 'Invalid JSON received for state write.', ['json_error' => json_last_error_msg()]);
    qo_send_json([
        'success' => false,
        'error' => 'JSON invalide reçu.',
    ], 400);
    return;
}

try {
    $revision = qo_write_state($decoded);
    qo_send_json([
        'success' => true,
        'message' => 'État sauvegardé.',
        'revision' => $revision,
    ]);
} catch (QoStateConflict $exception) {
    qo_send_json([
        'success' => false,
        'conflict' => true,
        'error' => $exception->getMessage(),
    ], 409);
} catch (RuntimeException $exception) {
    qo_send_error($exception->getMessage(), 500);
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/state.php';

try {
    $state = qo_read_state();
    qo_send_json([
        'success' => true,
        'state' => $state,
    ]);
} catch (RuntimeException $exception) {
    qo_send_error($exception->getMessage(), 500);
}

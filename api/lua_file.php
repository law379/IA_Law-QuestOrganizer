<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';

qo_api_run(function () {
    $path = isset($_GET['path']) && is_string($_GET['path']) ? $_GET['path'] : '';
    foreach (qo_lua_files() as $file) {
        if ($file['path'] === $path) {
            return ['file' => $file];
        }
    }
    throw new InvalidArgumentException('Script Lua introuvable : ' . $path);
});

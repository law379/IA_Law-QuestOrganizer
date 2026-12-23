<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';

qo_api_run(function () {
    $query = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : '';
    $mode = isset($_GET['mode']) && is_string($_GET['mode']) ? $_GET['mode'] : 'auto';
    if (trim($query) === '') {
        throw new InvalidArgumentException('Recherche vide.');
    }
    try {
        return ['search' => qo_search($query, $mode)];
    } catch (RuntimeException $exception) {
        throw new InvalidArgumentException($exception->getMessage());
    }
});

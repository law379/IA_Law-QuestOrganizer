<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';

qo_api_run(function () {
    return ['sources' => array_merge(qo_base_status(), qo_sources_status())];
});

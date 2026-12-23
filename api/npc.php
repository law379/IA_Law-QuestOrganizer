<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';

qo_api_run(function () {
    return ['npc' => qo_npc_sheet(qo_api_int('id'))];
});

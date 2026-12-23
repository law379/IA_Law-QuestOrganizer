<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';

qo_api_run(function () {
    return ['tree' => qo_question_tree(qo_api_int('id'))];
});

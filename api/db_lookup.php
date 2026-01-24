<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/config.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/quest.php';
require_once __DIR__ . '/../lib/logger.php';

$questIdParam = $_GET['questId'] ?? null;

if (!is_string($questIdParam)) {
    qo_send_error('QuestID manquant.', 400);
    return;
}

$questIdParam = trim($questIdParam);
if ($questIdParam === '' || !ctype_digit($questIdParam)) {
    qo_send_error('QuestID invalide. Utilisez un identifiant numérique.', 400);
    return;
}

$questId = (int) $questIdParam;

try {
    $config = qo_load_config();
    $pdo = qo_connect_db($config);

    $series = qo_build_series($pdo, $questId, 'root');

    if ($series['nodes'] === []) {
        qo_send_json([
            'success' => false,
            'error' => sprintf('Aucune question trouvée pour QuestID %d.', $questId),
            'series' => $series,
        ], 404);
        return;
    }

    qo_log('INFO', 'Quest lookup succeeded.', [
        'questId' => $questId,
        'nodeCount' => count($series['nodes']),
        'missingQuestionId' => $series['missingQuestionId'],
    ]);

    qo_send_json([
        'success' => true,
        'series' => $series,
    ]);
} catch (RuntimeException $exception) {
    qo_send_error($exception->getMessage(), 500);
} catch (PDOException $exception) {
    qo_send_error('Erreur BDD : ' . $exception->getMessage(), 500);
}

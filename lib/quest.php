<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';

function qo_extract_response_id(array $row): ?int
{
    $keys = [
        'response_id',
        'id_response',
        'reponse_id',
        'idreponse',
        'idReponse',
        'ID_REPONSE',
        'responseId',
        'responseID',
        'id_response_action',
        'id',
    ];

    foreach ($keys as $key) {
        if (!array_key_exists($key, $row)) {
            continue;
        }
        $value = $row[$key];
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }
    }

    return null;
}

function qo_extract_response_name(array $row, int $fallbackId): string
{
    $keys = [
        'name',
        'nom',
        'response_name',
        'reponse_name',
        'label',
        'text',
        'title',
    ];

    foreach ($keys as $key) {
        if (!array_key_exists($key, $row)) {
            continue;
        }
        $value = $row[$key];
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }
    }

    return sprintf('Réponse %d', $fallbackId);
}

function qo_normalize_action(array $row): array
{
    $typeValue = $row['type'] ?? null;
    $argsValue = $row['args'] ?? null;

    $type = null;
    if (is_int($typeValue)) {
        $type = $typeValue;
    } elseif (is_string($typeValue) && $typeValue !== '' && is_numeric($typeValue)) {
        $type = (int) $typeValue;
    }

    $args = null;
    if (is_string($argsValue)) {
        $args = trim($argsValue);
    } elseif (is_int($argsValue)) {
        $args = (string) $argsValue;
    }

    return [
        'type' => $type,
        'args' => $args,
    ];
}

function qo_is_numeric_args(?string $args): bool
{
    return $args !== null && $args !== '' && ctype_digit($args);
}

function qo_deduce_response_outcome(array $actions): array
{
    $hasDv = false;
    $numericTargets = [];

    foreach ($actions as $action) {
        $type = $action['type'];
        $args = $action['args'];

        if ($type === 1 && $args === 'DV') {
            $hasDv = true;
        }

        if (in_array($type, [0, 1, 2], true) && qo_is_numeric_args($args)) {
            $numericTargets[] = (int) $args;
        }
    }

    $nextQuestionId = null;
    $finalQuestionId = null;
    $endsDialogue = false;

    if ($hasDv && $numericTargets === []) {
        $endsDialogue = true;
    } elseif ($hasDv && $numericTargets !== []) {
        $finalQuestionId = $numericTargets[0];
    } elseif ($numericTargets !== []) {
        $nextQuestionId = $numericTargets[0];
    }

    return [
        'hasDv' => $hasDv,
        'nextQuestionId' => $nextQuestionId,
        'finalQuestionId' => $finalQuestionId,
        'endsDialogue' => $endsDialogue,
    ];
}

function qo_load_question(PDO $pdo, int $ID): ?array
{
    $statement = $pdo->prepare(
        'SELECT ID, description, responses, params, cond, ifFalse
         FROM npc_questions
         WHERE ID = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $ID]);
    $row = $statement->fetch();

    if (!is_array($row)) {
        return null;
    }

    return [
        'id' => (int) $row['ID'],
        'description' => (string) ($row['description'] ?? ''),
        'raw' => [
            'responses' => (string) ($row['responses'] ?? ''),
            'params' => (string) ($row['params'] ?? ''),
            'cond' => (string) ($row['cond'] ?? ''),
            'ifFalse' => (string) ($row['ifFalse'] ?? ''),
        ],
    ];
}

function qo_load_responses(PDO $pdo, int $ID): array
{
    $statement = $pdo->prepare(
        'SELECT *
         FROM npc_reponses_actions
         WHERE ID = :id
         ORDER BY type'
    );
    $statement->execute(['id' => $ID]);
    $rows = $statement->fetchAll();

    if (!is_array($rows) || $rows === []) {
        return [];
    }

    $responses = [];

    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }

        $responseId = qo_extract_response_id($row);
        if ($responseId === null) {
            qo_log('WARN', 'Response row without identifiable response id.', ['questionId' => $ID]);
            continue;
        }

        if (!array_key_exists($responseId, $responses)) {
            $responses[$responseId] = [
                'id' => $responseId,
                'name' => qo_extract_response_name($row, $responseId),
                'actions' => [],
            ];
        }

        $responses[$responseId]['actions'][] = qo_normalize_action($row);
    }

    ksort($responses);

    foreach ($responses as &$response) {
        $response['deduction'] = qo_deduce_response_outcome($response['actions']);
    }
    unset($response);

    return array_values($responses);
}

function qo_deduce_next_question_id(array $responses): ?int
{
    foreach ($responses as $response) {
        $deduction = $response['deduction'];
        if ($deduction['nextQuestionId'] !== null) {
            return $deduction['nextQuestionId'];
        }
        if ($deduction['finalQuestionId'] !== null) {
            return $deduction['finalQuestionId'];
        }
    }

    return null;
}

function qo_build_series(PDO $pdo, int $entryQuestionId, string $sourceKey): array
{
    $nodes = [];
    $visited = [];
    $currentId = $entryQuestionId;
    $missingQuestionId = null;
    while (!array_key_exists($currentId, $visited)) {
        $visited[$currentId] = true;
        $question = qo_load_question($pdo, $currentId);

        if ($question === null) {
            $missingQuestionId = $currentId;
            break;
        }

        $responseIds = preg_split('/[^0-9]+/', (string)($question['raw']['responses'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);

        $responses = [];
        $seenResponseIds = [];
        foreach ($responseIds as $rid) {
            $responseId = (int) $rid;
            if ($responseId <= 0 || array_key_exists($responseId, $seenResponseIds)) {
                continue;
            }
            $seenResponseIds[$responseId] = true;
            $groupRows = qo_load_responses($pdo, $responseId);
            if ($groupRows === []) {
                $responses[] = [
                    'id' => $responseId,
                    'name' => sprintf('Réponse %d', $responseId),
                    'actions' => [],
                    'deduction' => qo_deduce_response_outcome([]),
                ];
                continue;
            }
            $responses = array_merge($responses, $groupRows);
        }
        $nodes[] = [
            'question' => $question,
            'responses' => $responses,
        ];

        $nextId = qo_deduce_next_question_id($responses);
        if ($nextId === null) {
            break;
        }

        $currentId = $nextId;
    }

    return [
        'sourceKey' => $sourceKey,
        'entryQuestionId' => $entryQuestionId,
        'nodes' => $nodes,
        'missingQuestionId' => $missingQuestionId,
    ];
}

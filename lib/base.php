<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/*
 * Lecture de la base du game (SELECT seulement). Les tables sont lues en entier une fois par requête :
 * elles sont petites (quelques milliers de lignes) et ça permet la recherche sans tenir compte des accents.
 * Une table absente est signalée (« indisponible »), sans arrêter le reste.
 */

function qo_base_pdo(): array
{
    static $state = null;
    if ($state !== null) {
        return $state;
    }
    try {
        $config = qo_load_config();
        $state = ['ok' => true, 'pdo' => qo_connect_db($config), 'message' => 'Connexion BDD établie (' . $config['DB_NAME'] . ').'];
    } catch (RuntimeException $exception) {
        $state = ['ok' => false, 'pdo' => null, 'message' => $exception->getMessage()];
    }
    return $state;
}

/**
 * Une table entière, ou ['ok' => false, 'message' => ...] si elle ne peut pas être lue.
 * @return array{ok: bool, message: string, rows: array}
 */
function qo_base_table(string $table): array
{
    static $cache = [];
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }
    $allowed = [
        'npc_questions' => 'SELECT ID, responses, params, cond, ifFalse, description FROM npc_questions',
        'npc_reponses_actions' => 'SELECT * FROM npc_reponses_actions',
        'npc_template' => 'SELECT id, initQuestion, quests FROM npc_template',
        'quest_data' => 'SELECT * FROM quest_data',
        'quest_etapes' => 'SELECT * FROM quest_etapes',
        'quest_objectifs' => 'SELECT * FROM quest_objectifs',
    ];
    if (!isset($allowed[$table])) {
        throw new RuntimeException('Table non prévue : ' . $table);
    }
    $db = qo_base_pdo();
    if (!$db['ok']) {
        $cache[$table] = ['ok' => false, 'message' => 'Base indisponible : ' . $db['message'], 'rows' => []];
        return $cache[$table];
    }
    try {
        $rows = $db['pdo']->query($allowed[$table])->fetchAll();
        $cache[$table] = ['ok' => true, 'message' => sprintf('%d lignes', count($rows)), 'rows' => $rows];
    } catch (PDOException $exception) {
        qo_log('ERROR', 'Base table unreadable.', ['table' => $table, 'error' => $exception->getMessage()]);
        $cache[$table] = ['ok' => false, 'message' => sprintf('Table %s illisible : %s', $table, $exception->getMessage()), 'rows' => []];
    }
    return $cache[$table];
}

/** Lignes d'une table rangées par une colonne (plusieurs lignes possibles par clé). */
function qo_base_index(string $table, string $column): array
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $index = [];
    foreach (qo_base_table($table)['rows'] as $row) {
        if (!array_key_exists($column, $row)) {
            continue;
        }
        $index[(string) $row[$column]][] = $row;
    }
    $cache[$key] = $index;
    return $index;
}

function qo_base_status(): array
{
    $db = qo_base_pdo();
    $out = [['key' => 'BDD', 'label' => 'Base du game', 'ok' => $db['ok'], 'path' => '', 'message' => $db['message']]];
    if ($db['ok']) {
        foreach (['npc_questions', 'npc_reponses_actions', 'npc_template', 'quest_data', 'quest_etapes', 'quest_objectifs'] as $table) {
            $result = qo_base_table($table);
            $out[] = ['key' => $table, 'label' => 'Table ' . $table, 'ok' => $result['ok'], 'path' => '', 'message' => $result['message']];
        }
    }
    return $out;
}

/** Liste de numéros écrite « 1;2;3 » ou « 1,2 » en base. */
function qo_split_ids(?string $value): array
{
    if ($value === null) {
        return [];
    }
    $parts = preg_split('/[^0-9]+/', $value, -1, PREG_SPLIT_NO_EMPTY);
    return array_map('intval', $parts === false ? [] : $parts);
}

function qo_base_question(int $id): ?array
{
    $rows = qo_base_index('npc_questions', 'ID')[(string) $id] ?? [];
    return $rows === [] ? null : $rows[0];
}

/** Actions d'une réponse (une ligne par type d'action), dans l'ordre de la clé primaire (ID, type). */
function qo_base_response_actions(int $id): array
{
    $rows = qo_base_index('npc_reponses_actions', 'ID')[(string) $id] ?? [];
    usort($rows, function ($a, $b) {
        return (int) $a['type'] <=> (int) $b['type'];
    });
    return $rows;
}

/** initQuestion d'un PNJ : « 386 » ou « carte,question|carte,question » (carte -1 = partout ailleurs). */
function qo_parse_init_question(string $value): array
{
    $out = [];
    foreach (explode('|', $value) as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        if (strpos($part, ',') !== false) {
            [$map, $question] = array_map('trim', explode(',', $part, 2));
            $out[] = ['map' => (int) $map, 'question' => (int) $question];
        } else {
            $out[] = ['map' => null, 'question' => (int) $part];
        }
    }
    return $out;
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/sources.php';
require_once __DIR__ . '/base.php';

/*
 * Assemblage des sources pour l'écran : chaque information garde son origine
 * (« swf », « lua », « base »). Rien n'est déduit ni complété : une information absente reste absente.
 *
 * Vocabulaire (inversé entre le client et la base) :
 *   client « étape » (Q.s)    = base quest_objectifs ;   client « objectif » (Q.o) = base quest_etapes.
 */

const QO_MAX_TREE_QUESTIONS = 400;
const QO_MAX_SEARCH_RESULTS = 600;

function qo_dialog(): ?array
{
    return qo_source_data('SWF_DIALOG');
}

function qo_quests_swf(): ?array
{
    return qo_source_data('SWF_QUESTS');
}

function qo_npc_swf(): ?array
{
    return qo_source_data('SWF_NPC');
}

function qo_action_name(int $type): ?string
{
    $names = qo_source_data('ACTION_JAVA');
    if (!is_array($names)) {
        return null;
    }
    return array_key_exists($type, $names) ? $names[$type] : null;
}

function qo_npc_name(int $id): ?string
{
    $npc = qo_npc_swf();
    if ($npc === null || !isset($npc['d'][$id]['n'])) {
        return null;
    }
    return (string) $npc['d'][$id]['n'];
}

/* ---------- Questions et réponses ---------- */

function qo_question_info(int $id): array
{
    $dialog = qo_dialog();
    $swf = ($dialog !== null && isset($dialog['q'][$id])) ? (string) $dialog['q'][$id] : null;
    $row = qo_base_question($id);
    $base = null;
    if ($row !== null) {
        $base = [
            'text' => qo_clean_base_text((string) $row['description']),
            'responses' => (string) $row['responses'],
            'responseIds' => qo_split_ids((string) $row['responses']),
            'params' => (string) $row['params'],
            'cond' => (string) $row['cond'],
            'ifFalse' => (string) $row['ifFalse'],
        ];
    }
    return [
        'id' => $id,
        'swf' => $swf,
        'swfAvailable' => $dialog !== null,
        'base' => $base,
        'baseAvailable' => qo_base_table('npc_questions')['ok'],
        'compare' => qo_compare_texts($swf, $base === null ? null : $base['text']),
        'lua' => qo_lua_for_question($id),
    ];
}

function qo_response_info(int $id): array
{
    $dialog = qo_dialog();
    $swf = ($dialog !== null && isset($dialog['a'][$id])) ? (string) $dialog['a'][$id] : null;
    $rows = qo_base_response_actions($id);
    $base = null;
    if ($rows !== []) {
        $names = [];
        $actions = [];
        foreach ($rows as $row) {
            $name = qo_clean_base_text((string) ($row['nom'] ?? ''));
            if ($name !== '' && !in_array($name, $names, true)) {
                $names[] = $name;
            }
            $type = (int) $row['type'];
            $args = trim((string) $row['args']);
            $actions[] = [
                'type' => $type,
                'args' => $args,
                'name' => qo_action_name($type),
            ];
        }
        $base = ['texts' => $names, 'text' => $names[0] ?? null, 'actions' => $actions];
    }

    $next = [];
    $endsDialogue = false;
    if ($base !== null) {
        foreach ($base['actions'] as $action) {
            // Seul le type 1 (« Discours NPC » dans Action.java) mène à une autre question ou ferme le dialogue.
            if ($action['type'] !== 1) {
                continue;
            }
            if (strtoupper($action['args']) === 'DV') {
                $endsDialogue = true;
            } elseif (ctype_digit($action['args'])) {
                $next[] = (int) $action['args'];
            }
        }
    }

    return [
        'id' => $id,
        'swf' => $swf,
        'swfAvailable' => $dialog !== null,
        'base' => $base,
        'baseAvailable' => qo_base_table('npc_reponses_actions')['ok'],
        'compare' => qo_compare_texts($swf, $base === null ? null : $base['text']),
        'baseNext' => $next,
        'baseEndsDialogue' => $endsDialogue,
        'lua' => qo_lua_for_response($id),
    ];
}

/**
 * Arbre complet d'un dialogue à partir d'une question : toutes les réponses, la suite de chacune selon la base
 * et selon les scripts Lua, et la question « si condition fausse ». Une question déjà dépliée plus haut
 * est rappelée par son numéro (« ref ») au lieu d'être répétée.
 */
function qo_question_tree(int $rootId): array
{
    $expanded = [];
    $count = 0;
    $truncated = false;
    $tree = qo_tree_node($rootId, $expanded, $count, $truncated);

    // PNJ qui commencent par cette question (base : npc_template.initQuestion ; scripts : p:ask dans le fichier du PNJ).
    $npcs = [];
    foreach (qo_base_table('npc_template')['rows'] as $row) {
        foreach (qo_parse_init_question((string) $row['initQuestion']) as $init) {
            if ($init['question'] === $rootId) {
                $npcs[] = ['id' => (int) $row['id'], 'name' => qo_npc_name((int) $row['id']), 'source' => 'base', 'map' => $init['map']];
            }
        }
    }
    foreach (qo_lua_files() as $file) {
        if ($file['kind'] !== 'npc' || $file['id'] === null) {
            continue;
        }
        foreach ($file['asks'] as $ask) {
            if ($ask['question'] === $rootId) {
                $npcs[] = ['id' => $file['id'], 'name' => qo_npc_name($file['id']), 'source' => 'lua', 'path' => $file['path']];
                break;
            }
        }
    }

    return [
        'rootId' => $rootId,
        'npcs' => $npcs,
        'tree' => $tree,
        'questionCount' => $count,
        'truncated' => $truncated,
        'maxQuestions' => QO_MAX_TREE_QUESTIONS,
    ];
}

function qo_tree_node(int $id, array &$expanded, int &$count, bool &$truncated): array
{
    if (isset($expanded[$id])) {
        return ['ref' => $id];
    }
    if ($count >= QO_MAX_TREE_QUESTIONS) {
        $truncated = true;
        return ['cut' => $id];
    }
    $expanded[$id] = true;
    $count++;

    $question = qo_question_info($id);

    // Réponses : celles de la base, puis celles que seuls les scripts proposent.
    $responseOrigins = [];
    if ($question['base'] !== null) {
        foreach ($question['base']['responseIds'] as $rid) {
            $responseOrigins[$rid]['base'] = true;
        }
    }
    foreach ($question['lua'] as $ask) {
        foreach ($ask['responses'] as $rid) {
            $responseOrigins[$rid]['lua'][] = $ask['path'];
        }
    }

    // Un numéro de réponse sert à plusieurs PNJ : on ne garde que les branches des scripts qui posent CETTE question.
    $scriptPaths = [];
    foreach ($question['lua'] as $ask) {
        $scriptPaths[$ask['path']] = true;
    }

    $responses = [];
    foreach ($responseOrigins as $rid => $origins) {
        $info = qo_response_info((int) $rid);
        $info['lua'] = array_values(array_filter($info['lua'], function ($branch) use ($scriptPaths) {
            return isset($scriptPaths[$branch['path']]);
        }));
        $info['offeredByBase'] = isset($origins['base']);
        $info['offeredByLua'] = isset($origins['lua']) ? array_values(array_unique($origins['lua'])) : [];

        $children = [];
        foreach ($info['baseNext'] as $nextId) {
            $children[$nextId]['base'] = true;
        }
        foreach ($info['lua'] as $branch) {
            if ($branch['nextQuestion'] !== null) {
                $children[$branch['nextQuestion']]['lua'][] = $branch['path'];
            }
        }
        $info['children'] = [];
        foreach ($children as $childId => $childOrigins) {
            $info['children'][] = [
                'byBase' => isset($childOrigins['base']),
                'byLua' => isset($childOrigins['lua']) ? array_values(array_unique($childOrigins['lua'])) : [],
                'node' => qo_tree_node((int) $childId, $expanded, $count, $truncated),
            ];
        }
        $responses[] = $info;
    }

    $ifFalse = null;
    if ($question['base'] !== null && $question['base']['cond'] !== '') {
        $targets = qo_split_ids(explode('|', $question['base']['ifFalse'])[0]);
        $target = $targets[0] ?? 0;
        $ifFalse = [
            'cond' => $question['base']['cond'],
            'raw' => $question['base']['ifFalse'],
            'node' => $target > 0 ? qo_tree_node($target, $expanded, $count, $truncated) : null,
        ];
    }

    return [
        'question' => $question,
        'responses' => $responses,
        'ifFalse' => $ifFalse,
    ];
}

/* ---------- Objectifs du client (Q.o) en texte lisible ---------- */

/** Rôle de chaque paramètre p[i] d'un objectif selon son type (gabarits Q.t du client). */
function qo_objective_param_kind(int $type, int $index): string
{
    if ($index === 0 && in_array($type, [1, 2, 3, 9, 10, 12], true)) {
        return 'pnj';
    }
    if (($index === 1 && in_array($type, [2, 3], true)) || ($index === 0 && $type === 8)) {
        return 'objet';
    }
    if (($index === 0 && in_array($type, [6, 7, 13], true)) || ($index === 1 && $type === 12)) {
        return 'monstre';
    }
    return 'valeur';
}

function qo_objective_text(int $id): ?array
{
    $quests = qo_quests_swf();
    if ($quests === null || !isset($quests['o'][$id])) {
        return null;
    }
    $objective = $quests['o'][$id];
    $type = (int) ($objective['t'] ?? -1);
    $params = isset($objective['p']) && is_array($objective['p']) ? array_values($objective['p']) : [];
    $template = isset($quests['t'][$type]) ? (string) $quests['t'][$type] : null;
    $parts = [];
    foreach ($params as $index => $value) {
        $kind = qo_objective_param_kind($type, $index);
        $label = is_scalar($value) ? (string) $value : json_encode($value);
        if ($kind === 'pnj' && is_int($value)) {
            $name = qo_npc_name($value);
            $label = $name === null ? sprintf('[PNJ %d, nom absent du SWF]', $value) : sprintf('%s (PNJ %d)', $name, $value);
        } elseif ($kind === 'objet' && is_int($value)) {
            $label = sprintf('[objet %d]', $value);
        } elseif ($kind === 'monstre' && is_int($value)) {
            $label = sprintf('[monstre %d]', $value);
        }
        $parts['#' . ($index + 1)] = $label;
    }
    $text = $template === null ? null : strtr($template, $parts);
    return [
        'id' => $id,
        'type' => $type,
        'template' => $template,
        'params' => $params,
        'text' => $text,
        'npcIds' => array_values(array_filter($params, function ($value, $index) use ($type) {
            return is_int($value) && qo_objective_param_kind($type, $index) === 'pnj';
        }, ARRAY_FILTER_USE_BOTH)),
    ];
}

function qo_step_swf(int $id): ?array
{
    $quests = qo_quests_swf();
    if ($quests === null || !isset($quests['s'][$id])) {
        return null;
    }
    $step = $quests['s'][$id];
    $rewards = isset($step['r']) && is_array($step['r']) ? array_values($step['r']) : [];
    return [
        'id' => $id,
        'name' => isset($step['n']) ? (string) $step['n'] : null,
        'description' => isset($step['d']) ? (string) $step['d'] : null,
        'rewards' => [
            'xp' => $rewards[0] ?? null,
            'kamas' => $rewards[1] ?? null,
            'items' => $rewards[2] ?? null,
            'emotes' => $rewards[3] ?? null,
            'jobs' => $rewards[4] ?? null,
            'spells' => $rewards[5] ?? null,
        ],
    ];
}

/* ---------- Fiches PNJ et quête ---------- */

function qo_npc_sheet(int $id): array
{
    $npc = qo_npc_swf();
    $swf = null;
    if ($npc !== null && isset($npc['d'][$id])) {
        $actions = [];
        foreach ((array) ($npc['d'][$id]['a'] ?? []) as $actionId) {
            $actions[] = ['id' => $actionId, 'name' => isset($npc['a'][$actionId]) ? (string) $npc['a'][$actionId] : null];
        }
        $swf = ['name' => (string) ($npc['d'][$id]['n'] ?? ''), 'actions' => $actions];
    }

    $template = qo_base_index('npc_template', 'id')[(string) $id][0] ?? null;
    $base = null;
    if ($template !== null) {
        $base = [
            'initQuestionRaw' => (string) $template['initQuestion'],
            'initQuestions' => qo_parse_init_question((string) $template['initQuestion']),
            'questsRaw' => (string) $template['quests'],
            'quests' => qo_split_ids((string) $template['quests']),
        ];
    }

    $questsBase = [];
    foreach (qo_base_table('quest_data')['rows'] as $row) {
        if ((int) $row['npc'] === $id) {
            $questsBase[] = ['id' => (int) $row['id'], 'name' => qo_clean_base_text((string) $row['nom'])];
        }
    }
    $objectivesBase = [];
    foreach (qo_base_table('quest_etapes')['rows'] as $row) {
        if ((int) $row['npc'] === $id) {
            $objectivesBase[] = (int) $row['id'];
        }
    }
    $objectivesSwf = [];
    $quests = qo_quests_swf();
    if ($quests !== null) {
        foreach (array_keys($quests['o']) as $objectiveId) {
            $objective = qo_objective_text((int) $objectiveId);
            if ($objective !== null && in_array($id, $objective['npcIds'], true)) {
                $objectivesSwf[] = $objective;
            }
        }
        usort($objectivesSwf, function ($a, $b) {
            return $a['id'] <=> $b['id'];
        });
    }

    return [
        'id' => $id,
        'swf' => $swf,
        'swfAvailable' => $npc !== null,
        'base' => $base,
        'baseAvailable' => qo_base_table('npc_template')['ok'],
        'questsBase' => $questsBase,
        'objectivesBase' => $objectivesBase,
        'objectivesSwf' => $objectivesSwf,
        'lua' => qo_lua_for_npc($id),
    ];
}

function qo_quest_sheet(int $id): array
{
    $quests = qo_quests_swf();
    $swfName = ($quests !== null && isset($quests['q'][$id])) ? (string) $quests['q'][$id] : null;

    $row = qo_base_index('quest_data', 'id')[(string) $id][0] ?? null;
    $base = null;
    $stepIds = [];
    $objectiveIds = [];
    if ($row !== null) {
        $stepIds = qo_split_ids((string) $row['objectif']);
        $objectiveIds = qo_split_ids((string) $row['etapes']);
        $base = [
            'name' => qo_clean_base_text((string) $row['nom']),
            'stepsRaw' => (string) $row['objectif'],
            'objectivesRaw' => (string) $row['etapes'],
            'npc' => (int) $row['npc'],
            'npcName' => qo_npc_name((int) $row['npc']),
            'action' => (string) $row['action'],
            'args' => (string) $row['args'],
            'deleteFinish' => (int) $row['deleteFinish'],
            'condition' => (string) $row['condition'],
        ];
    }

    $lua = qo_lua_for_quest($id);
    $luaStepIds = [];
    foreach ($lua as $file) {
        foreach ($file['stepIds'] as $stepId) {
            $luaStepIds[] = $stepId;
        }
    }

    $allStepIds = array_values(array_unique(array_merge($stepIds, $luaStepIds)));
    sort($allStepIds);
    $steps = [];
    $stepRows = qo_base_index('quest_objectifs', 'id');
    foreach ($allStepIds as $stepId) {
        $stepRow = $stepRows[(string) $stepId][0] ?? null;
        $steps[] = [
            'id' => $stepId,
            'inBaseQuest' => in_array($stepId, $stepIds, true),
            'inLua' => in_array($stepId, $luaStepIds, true),
            'swf' => qo_step_swf($stepId),
            'base' => $stepRow === null ? null : [
                'name' => qo_clean_base_text((string) $stepRow['name']),
                'description' => qo_clean_base_text((string) $stepRow['description']),
                'xp' => (int) $stepRow['xp'],
                'kamas' => (int) $stepRow['kamas'],
                'item' => (string) $stepRow['item'],
                'action' => (string) ($stepRow['action'] ?? ''),
            ],
        ];
    }

    $objectives = [];
    $objectiveRows = qo_base_index('quest_etapes', 'id');
    foreach ($objectiveIds as $objectiveId) {
        $objectiveRow = $objectiveRows[(string) $objectiveId][0] ?? null;
        $objectives[] = [
            'id' => $objectiveId,
            'swf' => qo_objective_text($objectiveId),
            'base' => $objectiveRow,
        ];
    }

    // Où la base parle de cette quête : PNJ qui la portent, réponses « Donner une quête » (type 40), conditions de questions.
    $npcs = [];
    foreach (qo_base_table('npc_template')['rows'] as $npcRow) {
        if (in_array($id, qo_split_ids((string) $npcRow['quests']), true)) {
            $npcs[] = ['id' => (int) $npcRow['id'], 'name' => qo_npc_name((int) $npcRow['id'])];
        }
    }
    $responses = [];
    foreach (qo_base_table('npc_reponses_actions')['rows'] as $responseRow) {
        $type = (int) $responseRow['type'];
        $args = (string) $responseRow['args'];
        if ($type === 40 && (qo_split_ids($args)[0] ?? null) === $id) {
            $responses[] = ['id' => (int) $responseRow['ID'], 'type' => $type, 'args' => $args, 'name' => qo_action_name($type)];
        }
    }
    $conditions = [];
    foreach (qo_base_table('npc_questions')['rows'] as $questionRow) {
        $cond = (string) $questionRow['cond'];
        if ($cond !== '' && preg_match('/Q[A-Z]?[!=<>~]+' . $id . '(?![0-9])/', $cond)) {
            $conditions[] = ['question' => (int) $questionRow['ID'], 'cond' => $cond, 'ifFalse' => (string) $questionRow['ifFalse']];
        }
    }

    return [
        'id' => $id,
        'swfName' => $swfName,
        'swfAvailable' => $quests !== null,
        'base' => $base,
        'baseAvailable' => qo_base_table('quest_data')['ok'],
        'steps' => $steps,
        'objectives' => $objectives,
        'npcs' => $npcs,
        'responses' => $responses,
        'conditions' => $conditions,
        'lua' => $lua,
    ];
}

/* ---------- Recherche ---------- */

const QO_KIND_ORDER = ['quete' => 1, 'etape' => 2, 'objectif' => 3, 'pnj' => 4, 'question' => 5, 'reponse' => 6, 'lua' => 7];

function qo_search(string $query, string $mode): array
{
    $query = trim($query);
    if ($query === '') {
        throw new RuntimeException('Recherche vide.');
    }
    if ($mode === 'auto') {
        $mode = ctype_digit($query) ? 'numero' : 'mot';
    }
    if ($mode === 'numero' && !ctype_digit($query)) {
        throw new RuntimeException('Un numéro est attendu (chiffres seulement).');
    }

    $results = [];
    if ($mode === 'numero') {
        qo_search_number((int) $query, $results);
    } elseif ($mode === 'mot') {
        qo_search_word(qo_fold($query), $results);
    } else {
        throw new RuntimeException('Type de recherche inconnu : ' . $mode);
    }

    $list = array_values($results);
    usort($list, function ($a, $b) {
        $kind = (QO_KIND_ORDER[$a['kind']] ?? 9) <=> (QO_KIND_ORDER[$b['kind']] ?? 9);
        if ($kind !== 0) {
            return $kind;
        }
        if ($a['id'] !== $b['id']) {
            return $a['id'] <=> $b['id'];
        }
        return strcmp((string) ($a['path'] ?? ''), (string) ($b['path'] ?? ''));
    });
    $total = count($list);
    $shown = array_slice($list, 0, QO_MAX_SEARCH_RESULTS);
    qo_enrich_results($shown);
    return [
        'mode' => $mode,
        'query' => $query,
        'total' => $total,
        'truncated' => $total > QO_MAX_SEARCH_RESULTS,
        'max' => QO_MAX_SEARCH_RESULTS,
        'results' => $shown,
    ];
}

/**
 * Ajoute (ou complète) un résultat : un par sorte et numéro. $origin dit dans quelle source la recherche l'a trouvé.
 * Les textes de toutes les sources sont ajoutés ensuite (qo_enrich_results), pour voir les écarts.
 */
function qo_add_result(array &$results, string $kind, int $id, string $origin, ?string $text, ?string $relation = null, ?string $path = null): void
{
    $key = $kind . ':' . $id . ($path === null ? '' : ':' . $path);
    if (!isset($results[$key])) {
        $results[$key] = ['kind' => $kind, 'id' => $id, 'path' => $path, 'foundIn' => [], 'origins' => [], 'relations' => []];
    }
    if (!in_array($origin, $results[$key]['foundIn'], true)) {
        $results[$key]['foundIn'][] = $origin;
    }
    if ($kind === 'lua') {
        $results[$key]['origins'] = [['source' => 'lua', 'text' => $text]];
    }
    if ($relation !== null && !in_array($relation, $results[$key]['relations'], true)) {
        $results[$key]['relations'][] = $relation;
    }
}

/** Textes d'un élément dans chaque source (swf / base), null quand la source ne l'a pas. */
function qo_texts_of(string $kind, int $id): array
{
    $swf = null;
    $base = null;
    switch ($kind) {
        case 'question':
            $info = qo_question_info($id);
            $swf = $info['swf'];
            $base = $info['base'] === null ? null : $info['base']['text'];
            break;
        case 'reponse':
            $dialog = qo_dialog();
            $swf = ($dialog !== null && isset($dialog['a'][$id])) ? (string) $dialog['a'][$id] : null;
            $rows = qo_base_response_actions($id);
            if ($rows !== []) {
                $base = qo_clean_base_text((string) ($rows[0]['nom'] ?? ''));
            }
            break;
        case 'quete':
            $quests = qo_quests_swf();
            $swf = ($quests !== null && isset($quests['q'][$id])) ? (string) $quests['q'][$id] : null;
            $row = qo_base_index('quest_data', 'id')[(string) $id][0] ?? null;
            $base = $row === null ? null : qo_clean_base_text((string) $row['nom']);
            break;
        case 'etape':
            $step = qo_step_swf($id);
            $swf = $step === null ? null : trim(($step['name'] ?? '') . ' — ' . ($step['description'] ?? ''));
            $row = qo_base_index('quest_objectifs', 'id')[(string) $id][0] ?? null;
            $base = $row === null ? null : trim(qo_clean_base_text((string) $row['name'] . ' — ' . (string) $row['description']));
            break;
        case 'objectif':
            $objective = qo_objective_text($id);
            $swf = $objective === null ? null : $objective['text'];
            $row = qo_base_index('quest_etapes', 'id')[(string) $id][0] ?? null;
            $base = $row === null ? null : sprintf('quest_etapes : type %s, étape %s, objet « %s », PNJ %s, monstre « %s », validation %s', $row['type'], $row['objectif'], $row['item'], $row['npc'], $row['monster'], $row['validationType']);
            break;
        case 'pnj':
            $swf = qo_npc_name($id);
            $row = qo_base_index('npc_template', 'id')[(string) $id][0] ?? null;
            $base = $row === null ? null : sprintf('npc_template : première question « %s », quêtes « %s »', $row['initQuestion'], $row['quests']);
            break;
    }
    return ['swf' => $swf, 'base' => $base];
}

function qo_enrich_results(array &$list): void
{
    foreach ($list as &$result) {
        if ($result['kind'] === 'lua') {
            continue;
        }
        $texts = qo_texts_of($result['kind'], $result['id']);
        // Les deux sources sont toujours listées : un texte null s'affiche « absent ».
        $result['origins'] = [
            ['source' => 'swf', 'text' => $texts['swf']],
            ['source' => 'base', 'text' => $texts['base']],
        ];
        $result['compare'] = in_array($result['kind'], ['question', 'reponse', 'quete', 'etape'], true)
            ? qo_compare_texts($texts['swf'], $texts['base'])
            : null;
    }
    unset($result);
}

function qo_search_word(string $needle, array &$results): void
{
    $dialog = qo_dialog();
    if ($dialog !== null) {
        foreach ($dialog['q'] as $id => $text) {
            if (qo_text_matches((string) $text, $needle)) {
                qo_add_result($results, 'question', (int) $id, 'swf', (string) $text);
            }
        }
        foreach ($dialog['a'] as $id => $text) {
            if (qo_text_matches((string) $text, $needle)) {
                qo_add_result($results, 'reponse', (int) $id, 'swf', (string) $text);
            }
        }
    }
    $quests = qo_quests_swf();
    if ($quests !== null) {
        foreach ($quests['q'] as $id => $text) {
            if (qo_text_matches((string) $text, $needle)) {
                qo_add_result($results, 'quete', (int) $id, 'swf', (string) $text);
            }
        }
        foreach ($quests['s'] as $id => $step) {
            $text = trim(($step['n'] ?? '') . ' — ' . ($step['d'] ?? ''));
            if (qo_text_matches($text, $needle)) {
                qo_add_result($results, 'etape', (int) $id, 'swf', $text);
            }
        }
        foreach (array_keys($quests['o']) as $id) {
            $objective = qo_objective_text((int) $id);
            if ($objective !== null && $objective['text'] !== null && qo_text_matches($objective['text'], $needle)) {
                qo_add_result($results, 'objectif', (int) $id, 'swf', $objective['text']);
            }
        }
    }
    $npc = qo_npc_swf();
    if ($npc !== null) {
        foreach ($npc['d'] as $id => $data) {
            $name = (string) ($data['n'] ?? '');
            if (qo_text_matches($name, $needle)) {
                qo_add_result($results, 'pnj', (int) $id, 'swf', $name);
            }
        }
    }

    foreach (qo_base_table('npc_questions')['rows'] as $row) {
        $text = qo_clean_base_text((string) $row['description']);
        if (qo_text_matches($text, $needle)) {
            qo_add_result($results, 'question', (int) $row['ID'], 'base', $text);
        }
    }
    $seen = [];
    foreach (qo_base_table('npc_reponses_actions')['rows'] as $row) {
        $text = qo_clean_base_text((string) ($row['nom'] ?? ''));
        $id = (int) $row['ID'];
        if (!isset($seen[$id]) && qo_text_matches($text, $needle)) {
            $seen[$id] = true;
            qo_add_result($results, 'reponse', $id, 'base', $text);
        }
    }
    foreach (qo_base_table('quest_data')['rows'] as $row) {
        $text = qo_clean_base_text((string) $row['nom']);
        if (qo_text_matches($text, $needle)) {
            qo_add_result($results, 'quete', (int) $row['id'], 'base', $text);
        }
    }
    foreach (qo_base_table('quest_objectifs')['rows'] as $row) {
        $text = qo_clean_base_text((string) $row['name'] . ' — ' . (string) $row['description']);
        if (qo_text_matches($text, $needle)) {
            qo_add_result($results, 'etape', (int) $row['id'], 'base', $text);
        }
    }

    foreach (qo_lua_files() as $file) {
        if (qo_text_matches($file['text'], $needle) || qo_text_matches($file['path'], $needle)) {
            qo_add_result($results, 'lua', (int) ($file['id'] ?? 0), 'lua', $file['path'] . ' (' . $file['status'] . ')', null, $file['path']);
        }
    }
}

function qo_search_number(int $n, array &$results): void
{
    // Ce qui porte ce numéro.
    $question = qo_question_info($n);
    if ($question['swf'] !== null) {
        qo_add_result($results, 'question', $n, 'swf', $question['swf']);
    }
    if ($question['base'] !== null) {
        qo_add_result($results, 'question', $n, 'base', $question['base']['text']);
    }
    $response = qo_response_info($n);
    if ($response['swf'] !== null) {
        qo_add_result($results, 'reponse', $n, 'swf', $response['swf']);
    }
    if ($response['base'] !== null) {
        qo_add_result($results, 'reponse', $n, 'base', $response['base']['text'] ?? '(réponse sans texte en base)');
    }
    $npcName = qo_npc_name($n);
    if ($npcName !== null) {
        qo_add_result($results, 'pnj', $n, 'swf', $npcName);
    }
    if (isset(qo_base_index('npc_template', 'id')[(string) $n])) {
        qo_add_result($results, 'pnj', $n, 'base', 'npc_template (initQuestion « ' . qo_base_index('npc_template', 'id')[(string) $n][0]['initQuestion'] . ' »)');
    }
    $quests = qo_quests_swf();
    if ($quests !== null && isset($quests['q'][$n])) {
        qo_add_result($results, 'quete', $n, 'swf', (string) $quests['q'][$n]);
    }
    if (isset(qo_base_index('quest_data', 'id')[(string) $n])) {
        qo_add_result($results, 'quete', $n, 'base', qo_clean_base_text((string) qo_base_index('quest_data', 'id')[(string) $n][0]['nom']));
    }
    $step = qo_step_swf($n);
    if ($step !== null) {
        qo_add_result($results, 'etape', $n, 'swf', trim(($step['name'] ?? '') . ' — ' . ($step['description'] ?? '')));
    }
    if (isset(qo_base_index('quest_objectifs', 'id')[(string) $n])) {
        $row = qo_base_index('quest_objectifs', 'id')[(string) $n][0];
        qo_add_result($results, 'etape', $n, 'base', qo_clean_base_text((string) $row['name'] . ' — ' . (string) $row['description']));
    }
    $objective = qo_objective_text($n);
    if ($objective !== null) {
        qo_add_result($results, 'objectif', $n, 'swf', $objective['text']);
    }
    if (isset(qo_base_index('quest_etapes', 'id')[(string) $n])) {
        $row = qo_base_index('quest_etapes', 'id')[(string) $n][0];
        qo_add_result($results, 'objectif', $n, 'base', sprintf('quest_etapes : type %s, étape %s, objet %s, PNJ %s, monstre %s', $row['type'], $row['objectif'], $row['item'], $row['npc'], $row['monster']));
    }

    // Ce qui cite ce numéro.
    foreach (qo_base_table('npc_questions')['rows'] as $row) {
        $qid = (int) $row['ID'];
        if (in_array($n, qo_split_ids((string) $row['responses']), true)) {
            qo_add_result($results, 'question', $qid, 'base', qo_clean_base_text((string) $row['description']), sprintf('propose la réponse %d (base)', $n));
        }
        if ((string) $row['cond'] !== '' && in_array($n, qo_split_ids(explode('|', (string) $row['ifFalse'])[0]), true)) {
            qo_add_result($results, 'question', $qid, 'base', qo_clean_base_text((string) $row['description']), sprintf('montre la question %d si sa condition « %s » est fausse (base)', $n, $row['cond']));
        }
    }
    foreach (qo_base_table('npc_reponses_actions')['rows'] as $row) {
        $args = trim((string) $row['args']);
        if ((int) $row['type'] === 1 && $args === (string) $n) {
            qo_add_result($results, 'reponse', (int) $row['ID'], 'base', qo_clean_base_text((string) ($row['nom'] ?? '')), sprintf('mène à la question %d (base)', $n));
        } elseif ((int) $row['type'] !== 1 && in_array($n, qo_split_ids($args), true)) {
            qo_add_result($results, 'reponse', (int) $row['ID'], 'base', qo_clean_base_text((string) ($row['nom'] ?? '')), sprintf('action %d « %s » avec %d dans ses arguments « %s » (base)', $row['type'], (string) qo_action_name((int) $row['type']), $n, $args));
        }
    }
    foreach (qo_base_table('npc_template')['rows'] as $row) {
        foreach (qo_parse_init_question((string) $row['initQuestion']) as $init) {
            if ($init['question'] === $n) {
                qo_add_result($results, 'pnj', (int) $row['id'], 'base', qo_npc_name((int) $row['id']), sprintf('commence son dialogue par la question %d%s (base)', $n, $init['map'] === null ? '' : ' sur la carte ' . $init['map']));
            }
        }
        if (in_array($n, qo_split_ids((string) $row['quests']), true)) {
            qo_add_result($results, 'pnj', (int) $row['id'], 'base', qo_npc_name((int) $row['id']), sprintf('porte la quête %d (base)', $n));
        }
    }
    if ($quests !== null) {
        foreach (array_keys($quests['o']) as $objectiveId) {
            $params = $quests['o'][$objectiveId]['p'] ?? [];
            if (is_array($params) && in_array($n, $params, true)) {
                $text = qo_objective_text((int) $objectiveId);
                qo_add_result($results, 'objectif', (int) $objectiveId, 'swf', $text === null ? null : $text['text'], sprintf('%d est un paramètre de cet objectif (SWF)', $n));
            }
        }
    }
    foreach (qo_lua_files() as $file) {
        $relations = [];
        foreach ($file['asks'] as $ask) {
            if ($ask['question'] === $n) {
                $relations[] = sprintf('pose la question %d ligne %d', $n, $ask['line']);
            }
            if (in_array($n, $ask['responses'], true)) {
                $relations[] = sprintf('propose la réponse %d ligne %d', $n, $ask['line']);
            }
        }
        foreach ($file['branches'] as $branch) {
            if (in_array($n, $branch['answers'], true)) {
                $relations[] = sprintf('traite la réponse %d ligne %d', $n, $branch['line']);
            }
        }
        if ($file['id'] === $n) {
            $relations[] = sprintf('fichier %s %d', $file['kind'] === 'quete' ? 'de la quête' : 'du PNJ', $n);
        }
        if (in_array($n, $file['stepIds'], true)) {
            $relations[] = sprintf('déclare l\'étape %d', $n);
        }
        foreach (array_unique($relations) as $relation) {
            qo_add_result($results, 'lua', (int) ($file['id'] ?? 0), 'lua', $file['path'] . ' (' . $file['status'] . ')', $relation, $file['path']);
        }
    }
}

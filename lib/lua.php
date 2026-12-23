<?php

declare(strict_types=1);

/*
 * Scripts Lua StarLoco (scripts_lua.zip de Law379), lus en texte. Rien n'est exécuté.
 *
 * Tri « traité / partiel / inventorié » (même règle que l'audit du 23/12, scripts-lua-comparaison.md §1) :
 * - inventorié : pas de onTalk, ou aucun p:ask(...) (PNJ seulement déclaré) ; pour une quête : pas de Quest(...) ;
 * - partiel : dossier untested ou unsorted ; un TODO ; une liste de réponses construite par le code (p:ask(x, variable)) ;
 *   une réponse proposée sans aucune branche « answer == N » et sans « else » général ;
 * - traité : tout le reste. « Traité » veut dire « le fichier ne montre aucun signe d'inachevé », pas « vérifié en jeu ».
 *
 * La lecture des branches (« réponse N → question Q ») est faite ligne à ligne : elle est approximative,
 * le texte brut du script est toujours affiché à côté et fait foi.
 */

function qo_lua_scan(string $dir): array
{
    if (!is_dir($dir)) {
        throw new RuntimeException('Ce chemin n\'est pas un dossier.');
    }
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'lua') {
            continue;
        }
        $full = $file->getPathname();
        $relative = str_replace('\\', '/', substr($full, strlen(rtrim($dir, '/\\')) + 1));
        $text = @file_get_contents($full);
        if ($text === false) {
            qo_log('ERROR', 'Lua file unreadable.', ['path' => $full]);
            $files[] = ['path' => $relative, 'kind' => 'illisible', 'id' => null, 'status' => 'illisible', 'reasons' => ['fichier illisible'], 'text' => '', 'asks' => [], 'branches' => [], 'questIds' => [], 'stepIds' => []];
            continue;
        }
        $files[] = qo_lua_parse($relative, $text);
    }
    usort($files, function ($a, $b) {
        return strcmp($a['path'], $b['path']);
    });
    return $files;
}

function qo_lua_summary(array $files): string
{
    $count = ['npc' => ['traité' => 0, 'partiel' => 0, 'inventorié' => 0], 'quete' => ['traité' => 0, 'partiel' => 0, 'inventorié' => 0]];
    $other = 0;
    foreach ($files as $file) {
        if (isset($count[$file['kind']][$file['status']])) {
            $count[$file['kind']][$file['status']]++;
        } else {
            $other++;
        }
    }
    return sprintf(
        'PNJ : %d traités, %d partiels, %d inventoriés · Quêtes : %d traitées, %d partielles, %d inventoriées · %d autres fichiers',
        $count['npc']['traité'], $count['npc']['partiel'], $count['npc']['inventorié'],
        $count['quete']['traité'], $count['quete']['partiel'], $count['quete']['inventorié'],
        $other
    );
}

function qo_lua_parse(string $relative, string $text): array
{
    $text = str_replace("\r\n", "\n", $text);
    $lower = strtolower('/' . $relative);
    $kind = 'autre';
    if (strpos($lower, '/npcs/') !== false) {
        $kind = 'npc';
    } elseif (strpos($lower, '/quests/') !== false) {
        $kind = 'quete';
    }

    $id = null;
    if ($kind === 'npc' && preg_match('/\bNpc\(\s*(\d+)/', $text, $m)) {
        $id = (int) $m[1];
    } elseif ($kind === 'quete' && preg_match('/\bQuest\(\s*(\d+)/', $text, $m)) {
        $id = (int) $m[1];
    }
    if ($id === null && preg_match('/^(\d+)_/', basename($relative), $m)) {
        $id = (int) $m[1];
    }

    $asks = [];
    $dynamic = false;
    if (preg_match_all('/p:ask\(\s*(\d+)\s*(?:,\s*(\{[^}]*\}|[A-Za-z_][A-Za-z0-9_.]*))?/', $text, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        foreach ($all as $match) {
            $line = substr_count(substr($text, 0, $match[0][1]), "\n") + 1;
            $responses = [];
            $isDynamic = false;
            if (isset($match[2]) && $match[2][0] !== '') {
                if ($match[2][0][0] === '{') {
                    preg_match_all('/\d+/', $match[2][0], $nums);
                    $responses = array_map('intval', $nums[0]);
                } else {
                    $isDynamic = true;
                    $dynamic = true;
                }
            }
            $asks[] = ['question' => (int) $match[1][0], 'responses' => $responses, 'dynamic' => $isDynamic, 'line' => $line];
        }
    }

    $branches = qo_lua_branches($text);
    $hasElse = preg_match('/^\s*else\s*$/m', $text) === 1;

    $reasons = [];
    $status = 'traité';
    if ($kind === 'npc') {
        if (strpos($text, 'onTalk') === false || $asks === []) {
            $status = 'inventorié';
            $reasons[] = 'pas de dialogue (pas de onTalk ou aucun p:ask)';
        }
    } elseif ($kind === 'quete') {
        if (!preg_match('/\bQuest\(/', $text)) {
            $status = 'inventorié';
            $reasons[] = 'pas de Quest(...)';
        }
    }
    if ($status !== 'inventorié') {
        if (strpos($lower, '/untested/') !== false) {
            $reasons[] = 'dossier untested';
        }
        if (strpos($lower, '/unsorted/') !== false) {
            $reasons[] = 'dossier unsorted';
        }
        if (stripos($text, 'TODO') !== false) {
            $reasons[] = 'TODO dans le fichier';
        }
        if ($dynamic) {
            $reasons[] = 'liste de réponses construite par le code';
        }
        if ($kind === 'npc' && !$hasElse) {
            $handled = [];
            foreach ($branches as $branch) {
                foreach ($branch['answers'] as $answer) {
                    $handled[$answer] = true;
                }
            }
            $orphans = [];
            foreach ($asks as $ask) {
                foreach ($ask['responses'] as $response) {
                    if (!isset($handled[$response])) {
                        $orphans[$response] = true;
                    }
                }
            }
            if ($orphans !== []) {
                $reasons[] = 'réponse(s) sans suite : ' . implode(', ', array_keys($orphans));
            }
        }
        if ($reasons !== []) {
            $status = 'partiel';
        }
    }

    $questIds = [];
    if (preg_match_all('/\bQuest\(\s*(\d+)/', $text, $m)) {
        $questIds = array_map('intval', $m[1]);
    }
    if (preg_match_all('/questID\s*=\s*(\d+)/i', $text, $m)) {
        $questIds = array_values(array_unique(array_merge($questIds, array_map('intval', $m[1]))));
    }
    $stepIds = [];
    if (preg_match_all('/QuestStep\(\s*(\d+)/', $text, $m)) {
        $stepIds = array_map('intval', $m[1]);
    }

    return [
        'path' => $relative,
        'kind' => $kind,
        'id' => $id,
        'status' => $status,
        'reasons' => $reasons,
        'text' => $text,
        'asks' => $asks,
        'branches' => $branches,
        'questIds' => $questIds,
        'stepIds' => $stepIds,
    ];
}

/**
 * Branches « answer == N » : pour chaque branche, la première question posée (p:ask) ou la fin (p:endDialog),
 * et les autres appels du corps (startFor, addItem, teleport…). Lecture ligne à ligne, approximative.
 */
function qo_lua_branches(string $text): array
{
    $lines = explode("\n", $text);
    $branches = [];
    $count = count($lines);
    for ($i = 0; $i < $count; $i++) {
        $line = $lines[$i];
        if (!preg_match('/^(\s*)(?:if|elseif)\b(.*)\bthen\b(.*)$/', $line, $m) || strpos($m[2], 'answer') === false) {
            continue;
        }
        if (!preg_match_all('/answer\s*==\s*(\d+)/', $m[2], $answers)) {
            continue;
        }
        $indent = strlen(str_replace("\t", '    ', $m[1]));
        $body = [$m[3]];
        for ($j = $i + 1; $j < $count; $j++) {
            $next = $lines[$j];
            if (preg_match('/^(\s*)(elseif|else|end)\b/', $next, $n) && strlen(str_replace("\t", '    ', $n[1])) <= $indent) {
                break;
            }
            $body[] = $next;
        }
        $bodyText = implode("\n", $body);
        $next = null;
        $end = false;
        if (preg_match('/p:ask\(\s*(\d+)/', $bodyText, $ask)) {
            $next = (int) $ask[1];
        } elseif (strpos($bodyText, 'p:endDialog') !== false) {
            $end = true;
        }
        preg_match_all('/(?:p|quest|self|npc)[:.]([A-Za-z_]+)\(/', $bodyText, $calls);
        $other = array_values(array_unique(array_diff($calls[1], ['ask', 'endDialog'])));
        $branches[] = [
            'answers' => array_map('intval', $answers[1]),
            'line' => $i + 1,
            'nextQuestion' => $next,
            'endsDialog' => $end,
            'calls' => $other,
            'condition' => trim($m[2]),
        ];
    }
    return $branches;
}

/* ---------- Recherches dans les scripts ---------- */

function qo_lua_files(): array
{
    $files = qo_source_data('LUA_DIR');
    return is_array($files) ? $files : [];
}

/** Résumé d'un fichier pour l'écran (sans le texte, sauf demande). */
function qo_lua_brief(array $file, bool $withText = false): array
{
    $brief = $file;
    if (!$withText) {
        unset($brief['text']);
    }
    return $brief;
}

function qo_lua_for_npc(int $npcId, bool $withText = true): array
{
    $out = [];
    foreach (qo_lua_files() as $file) {
        if ($file['kind'] === 'npc' && $file['id'] === $npcId) {
            $out[] = qo_lua_brief($file, $withText);
        }
    }
    return $out;
}

function qo_lua_for_quest(int $questId, bool $withText = true): array
{
    $out = [];
    foreach (qo_lua_files() as $file) {
        if (($file['kind'] === 'quete' && $file['id'] === $questId) || in_array($questId, $file['questIds'], true)) {
            $out[] = qo_lua_brief($file, $withText);
        }
    }
    return $out;
}

/** Ce que les scripts disent d'une question : qui la pose, avec quelles réponses. */
function qo_lua_for_question(int $questionId): array
{
    $out = [];
    foreach (qo_lua_files() as $file) {
        foreach ($file['asks'] as $ask) {
            if ($ask['question'] === $questionId) {
                $out[] = [
                    'path' => $file['path'],
                    'status' => $file['status'],
                    'reasons' => $file['reasons'],
                    'line' => $ask['line'],
                    'responses' => $ask['responses'],
                    'dynamic' => $ask['dynamic'],
                ];
            }
        }
    }
    return $out;
}

/** Ce que les scripts font d'une réponse : branche « answer == N » et sa suite. */
function qo_lua_for_response(int $responseId): array
{
    $out = [];
    foreach (qo_lua_files() as $file) {
        foreach ($file['branches'] as $branch) {
            if (in_array($responseId, $branch['answers'], true)) {
                $out[] = [
                    'path' => $file['path'],
                    'status' => $file['status'],
                    'line' => $branch['line'],
                    'nextQuestion' => $branch['nextQuestion'],
                    'endsDialog' => $branch['endsDialog'],
                    'calls' => $branch['calls'],
                    'condition' => $branch['condition'],
                ];
            }
        }
    }
    return $out;
}

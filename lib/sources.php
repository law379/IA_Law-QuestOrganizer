<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/swf.php';
require_once __DIR__ . '/lua.php';

/*
 * Les sources autres que la base : fichiers de langue du client (SWF), scripts Lua, Action.java du game.
 * Leurs chemins sont dans config/sources.txt. Une source absente ou illisible n'arrête pas l'outil :
 * elle est marquée « indisponible » avec la raison, à l'écran et dans le log, et rien n'est inventé à sa place.
 */

const QO_SOURCE_KEYS = [
    'SWF_DIALOG' => 'SWF dialogues (dialog_fr)',
    'SWF_QUESTS' => 'SWF quêtes (quests_fr)',
    'SWF_NPC' => 'SWF PNJ (npc_fr)',
    'LUA_DIR' => 'Scripts Lua',
    'ACTION_JAVA' => 'Noms des actions (Action.java du game)',
];

function qo_sources_config_path(): string
{
    return dirname(__DIR__) . '/config/sources.txt';
}

function qo_sources_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $path = qo_sources_config_path();
    if (!file_exists($path)) {
        qo_log('ERROR', 'Sources configuration file missing.', ['path' => $path]);
        $config = [];
        return $config;
    }
    try {
        $config = qo_parse_key_value_file($path);
    } catch (RuntimeException $exception) {
        $config = [];
    }
    return $config;
}

/**
 * État d'une source : ['ok' => bool, 'label' => ..., 'path' => ..., 'message' => ..., 'data' => ...].
 * Le résultat est gardé en mémoire pour la durée de la requête.
 */
function qo_source(string $key): array
{
    static $loaded = [];
    if (array_key_exists($key, $loaded)) {
        return $loaded[$key];
    }

    $label = QO_SOURCE_KEYS[$key] ?? $key;
    $config = qo_sources_config();
    $path = isset($config[$key]) ? trim($config[$key]) : '';

    if (!file_exists(qo_sources_config_path())) {
        $loaded[$key] = ['ok' => false, 'label' => $label, 'path' => '', 'message' => 'Fichier config/sources.txt introuvable.', 'data' => null];
        return $loaded[$key];
    }
    if ($path === '') {
        $loaded[$key] = ['ok' => false, 'label' => $label, 'path' => '', 'message' => sprintf('Clé %s absente ou vide dans config/sources.txt.', $key), 'data' => null];
        qo_log('WARN', 'Source not configured.', ['key' => $key]);
        return $loaded[$key];
    }
    if (!file_exists($path)) {
        $loaded[$key] = ['ok' => false, 'label' => $label, 'path' => $path, 'message' => 'Chemin introuvable.', 'data' => null];
        qo_log('ERROR', 'Source path not found.', ['key' => $key, 'path' => $path]);
        return $loaded[$key];
    }

    try {
        switch ($key) {
            case 'SWF_DIALOG':
                $data = qo_load_swf_variable($path, 'D', ['q', 'a']);
                $message = sprintf('%d questions, %d réponses', count($data['q']), count($data['a']));
                break;
            case 'SWF_QUESTS':
                $data = qo_load_swf_variable($path, 'Q', ['q', 's', 'o', 't']);
                $message = sprintf('%d quêtes, %d étapes, %d objectifs (numéros du client)', count($data['q']), count($data['s']), count($data['o']));
                break;
            case 'SWF_NPC':
                $data = qo_load_swf_variable($path, 'N', ['d', 'a']);
                $message = sprintf('%d PNJ', count($data['d']));
                break;
            case 'LUA_DIR':
                $data = qo_lua_scan($path);
                $message = qo_lua_summary($data);
                break;
            case 'ACTION_JAVA':
                $data = qo_load_action_names($path);
                $message = sprintf('%d types d\'action nommés', count($data));
                break;
            default:
                throw new RuntimeException('Source inconnue : ' . $key);
        }
        $loaded[$key] = ['ok' => true, 'label' => $label, 'path' => $path, 'message' => $message, 'data' => $data];
    } catch (RuntimeException $exception) {
        qo_log('ERROR', 'Source unreadable.', ['key' => $key, 'path' => $path, 'error' => $exception->getMessage()]);
        $loaded[$key] = ['ok' => false, 'label' => $label, 'path' => $path, 'message' => $exception->getMessage(), 'data' => null];
    }

    return $loaded[$key];
}

/** Données d'une source, ou null si elle est indisponible. */
function qo_source_data(string $key)
{
    $source = qo_source($key);
    return $source['ok'] ? $source['data'] : null;
}

function qo_sources_status(): array
{
    $out = [];
    foreach (array_keys(QO_SOURCE_KEYS) as $key) {
        $source = qo_source($key);
        $out[] = [
            'key' => $key,
            'label' => $source['label'],
            'ok' => $source['ok'],
            'path' => $source['path'],
            'message' => $source['message'],
        ];
    }
    return $out;
}

function qo_load_swf_variable(string $path, string $variable, array $members): array
{
    $result = qo_swf_read_globals($path);
    if ($result['unknownOps'] !== []) {
        // Une instruction non comprise peut fausser la lecture : on refuse plutôt que d'afficher des textes douteux.
        throw new RuntimeException('Instructions SWF non comprises : ' . json_encode($result['unknownOps']));
    }
    $root = $result['globals'][$variable] ?? null;
    if (!is_array($root)) {
        throw new RuntimeException(sprintf('Variable %s absente du fichier : ce n\'est pas le bon SWF ?', $variable));
    }
    $data = [];
    foreach ($members as $member) {
        if (!isset($root[$member]) || !is_array($root[$member])) {
            throw new RuntimeException(sprintf('Partie %s.%s absente du fichier : ce n\'est pas le bon SWF ?', $variable, $member));
        }
        $data[$member] = $root[$member];
    }
    return $data;
}

/**
 * Noms des types d'action, lus dans les commentaires « case N: // nom » du grand switch de Action.java.
 * Un type sans commentaire est gardé avec un nom vide (l'écran le dit).
 */
function qo_load_action_names(string $path): array
{
    $lines = @file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException('Action.java illisible.');
    }
    $found = [];
    $indentCount = [];
    foreach ($lines as $line) {
        if (preg_match('/^(\s*)case\s+(-?\d+)\s*:\s*(?:\/\/\s*(.*))?$/u', $line, $m)) {
            $found[] = [$m[1], (int) $m[2], isset($m[3]) ? trim($m[3]) : ''];
            $indentCount[$m[1]] = ($indentCount[$m[1]] ?? 0) + 1;
        }
    }
    if ($found === []) {
        throw new RuntimeException('Aucun « case N: » trouvé dans Action.java.');
    }
    // Le grand switch des actions est celui qui a le plus de « case » : on garde son indentation.
    arsort($indentCount);
    $mainIndent = (string) array_key_first_compat($indentCount);
    $names = [];
    foreach ($found as $entry) {
        if ($entry[0] === $mainIndent && !array_key_exists($entry[1], $names)) {
            $names[$entry[1]] = $entry[2];
        }
    }
    ksort($names);
    return $names;
}

function array_key_first_compat(array $array)
{
    foreach ($array as $key => $unused) {
        return $key;
    }
    return null;
}

/* ---------- Textes : normalisation et comparaison ---------- */

/** Texte tel qu'il est stocké en base, débarrassé des échappements (\' et \n écrits en toutes lettres). */
function qo_clean_base_text(string $text): string
{
    $text = str_replace(['\\n', '\\r'], ["\n", ''], $text);
    $text = preg_replace('/\\\\+([\'"])/', '$1', $text);
    return (string) $text;
}

/** Forme simplifiée pour chercher et comparer : minuscules, sans accents, espaces réduits. */
function qo_fold(string $text): string
{
    $text = qo_clean_base_text($text);
    $map = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a',
        'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'ÿ' => 'y', 'ñ' => 'n',
        'œ' => 'oe', 'æ' => 'ae', '’' => "'", '«' => '"', '»' => '"', "\u{00A0}" => ' ',
    ];
    $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    $text = strtr($text, $map);
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim((string) $text);
}

/**
 * Compare le texte du client et celui de la base.
 * Un « ? » de la base peut remplacer une lettre accentuée (export de la base en latin1) : il compte comme n'importe quelle lettre.
 * Retourne 'identique', 'different' ou 'absent' (si l'un des deux manque).
 */
function qo_compare_texts(?string $swf, ?string $base): string
{
    if ($swf === null || $base === null) {
        return 'absent';
    }
    $a = qo_fold($swf);
    $b = qo_fold($base);
    if ($a === $b) {
        return 'identique';
    }
    if (strpos($b, '?') === false) {
        return 'different';
    }
    // « œ » devient deux lettres côté client, mais un seul « ? » côté base : on compare lettre à lettre avec « ? » joker.
    $pattern = '/^' . str_replace('\\?', '.{1,2}', preg_quote($b, '/')) . '$/u';
    return preg_match($pattern, $a) === 1 ? 'identique' : 'different';
}

function qo_text_matches(string $haystack, string $foldedNeedle): bool
{
    return $foldedNeedle !== '' && strpos(qo_fold($haystack), $foldedNeedle) !== false;
}

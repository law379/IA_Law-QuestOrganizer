<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/config.php';

/*
 * Réglages du bouton « Chercher sur le web » : config/web.txt.
 * Une ligne MOTEUR=adresse, puis les sites (un par ligne). L'outil ne lit aucune page : il ouvre la recherche.
 */

function qo_web_config_path(): string
{
    return dirname(__DIR__) . '/config/web.txt';
}

/** @return array{ok: bool, error: ?string, engine: string, sites: string[]} */
function qo_web_config(): array
{
    $path = qo_web_config_path();
    $result = ['ok' => false, 'error' => null, 'engine' => '', 'sites' => []];

    if (!file_exists($path)) {
        qo_log('ERROR', 'Web search configuration missing.', ['path' => $path]);
        $result['error'] = 'Le fichier config/web.txt est introuvable : la recherche sur le web est indisponible.';
        return $result;
    }
    $lines = is_readable($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
    if ($lines === false) {
        qo_log('ERROR', 'Web search configuration unreadable.', ['path' => $path]);
        $result['error'] = 'Le fichier config/web.txt est illisible : la recherche sur le web est indisponible.';
        return $result;
    }

    foreach ($lines as $lineNumber => $line) {
        $trimmed = trim($line);
        if ($lineNumber === 0) {
            $trimmed = preg_replace('/^\xEF\xBB\xBF/', '', $trimmed); // BOM laissé par le Bloc-notes
        }
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        if (str_starts_with($trimmed, 'MOTEUR=')) {
            $result['engine'] = trim(substr($trimmed, strlen('MOTEUR=')));
            continue;
        }
        if (strpos($trimmed, '=') !== false || preg_match('/\s/', $trimmed)) {
            qo_log('WARN', 'Invalid web search site ignored.', ['line' => $lineNumber + 1, 'content' => $trimmed]);
            continue;
        }
        $result['sites'][] = $trimmed;
    }

    if ($result['engine'] === '') {
        qo_log('ERROR', 'Web search engine missing.', ['path' => $path]);
        $result['error'] = 'Ligne MOTEUR= absente ou vide dans config/web.txt : la recherche sur le web est indisponible.';
        return $result;
    }
    $result['ok'] = true;
    return $result;
}

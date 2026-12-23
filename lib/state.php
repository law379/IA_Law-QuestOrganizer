<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';

/*
 * État de travail (data/state.json).
 * - Un fichier illisible n'est JAMAIS remplacé : la lecture échoue avec un message clair, et rien n'est écrit.
 * - Chaque sauvegarde porte un numéro de révision (meta.revision) : si un autre onglet a enregistré entre-temps,
 *   la sauvegarde est refusée au lieu d'écraser son travail.
 * - L'écriture passe par un fichier temporaire puis un renommage (pas de fichier à moitié écrit),
 *   et la version précédente est gardée dans data/state.json.bak.
 */

/** Sauvegarde refusée parce qu'une autre page a enregistré entre-temps. */
final class QoStateConflict extends RuntimeException
{
}

function qo_state_path(): string
{
    return dirname(__DIR__) . '/data/state.json';
}

function qo_state_lock_path(): string
{
    return dirname(__DIR__) . '/data/state.lock';
}

function qo_default_state(): array
{
    return [
        'meta' => [
            'lastUpdatedAt' => null,
            'revision' => 0,
        ],
        'discussions' => [],
        'manualSeries' => [],
    ];
}

function qo_ensure_state_dir(): void
{
    $stateDir = dirname(qo_state_path());

    if (!is_dir($stateDir)) {
        qo_log('WARN', 'State directory missing, attempting to create it.', ['dir' => $stateDir]);
        @mkdir($stateDir, 0775, true);
    }
    if (!is_dir($stateDir)) {
        qo_log('ERROR', 'Unable to create state directory.', ['dir' => $stateDir]);
        throw new RuntimeException('Le dossier data/ est introuvable et ne peut pas être créé.');
    }
    if (!is_writable($stateDir)) {
        qo_log('ERROR', 'State directory not writable.', ['dir' => $stateDir]);
        throw new RuntimeException('Le dossier data/ n\'est pas accessible en écriture. Vérifiez les droits.');
    }
}

/** Lit et décode state.json. Ne crée rien et n'écrase rien. */
function qo_decode_state_file(): array
{
    $statePath = qo_state_path();
    if (!is_readable($statePath)) {
        qo_log('ERROR', 'State file not readable.', ['path' => $statePath]);
        throw new RuntimeException('Le fichier data/state.json est illisible. Vérifiez les droits.');
    }
    $content = file_get_contents($statePath);
    if ($content === false) {
        qo_log('ERROR', 'Failed to read state file.', ['path' => $statePath]);
        throw new RuntimeException('Impossible de lire data/state.json.');
    }
    $decoded = json_decode($content, true);
    if (!is_array($decoded)) {
        $error = json_last_error_msg();
        qo_log('ERROR', 'State file contains invalid JSON. Nothing was overwritten.', ['path' => $statePath, 'json_error' => $error]);
        throw new RuntimeException(sprintf(
            'data/state.json est abîmé (%s). Rien n\'a été écrasé : réparez-le ou remettez la copie data/state.json.bak, puis rechargez la page.',
            $error
        ));
    }
    return $decoded;
}

function qo_state_revision(array $state): int
{
    return isset($state['meta']['revision']) && is_int($state['meta']['revision']) ? $state['meta']['revision'] : 0;
}

function qo_read_state(): array
{
    qo_ensure_state_dir();
    $statePath = qo_state_path();

    if (!file_exists($statePath)) {
        // Premier lancement : pas encore de travail enregistré.
        qo_log('WARN', 'State file missing, creating an empty state (first launch).', ['path' => $statePath]);
        qo_write_state_file(qo_default_state());
    }

    return qo_decode_state_file();
}

/**
 * Enregistre l'état envoyé par la page, seulement si la page partait de la dernière version enregistrée.
 * Retourne la nouvelle révision.
 */
function qo_write_state(array $state): int
{
    qo_ensure_state_dir();

    $lock = @fopen(qo_state_lock_path(), 'c');
    if ($lock === false) {
        qo_log('ERROR', 'Unable to open state lock file.', ['path' => qo_state_lock_path()]);
        throw new RuntimeException('Impossible d\'ouvrir data/state.lock.');
    }
    try {
        flock($lock, LOCK_EX);

        $current = file_exists(qo_state_path()) ? qo_decode_state_file() : qo_default_state();
        $currentRevision = qo_state_revision($current);
        $baseRevision = qo_state_revision($state);
        if ($baseRevision !== $currentRevision) {
            qo_log('WARN', 'State write refused: revision conflict.', ['page' => $baseRevision, 'file' => $currentRevision]);
            throw new QoStateConflict(sprintf(
                'Le travail a été enregistré ailleurs entre-temps (autre onglet ?) : révision %d sur le disque, %d dans cette page. Rien n\'a été écrasé. Rechargez la page.',
                $currentRevision,
                $baseRevision
            ));
        }

        $state['meta']['revision'] = $currentRevision + 1;
        qo_write_state_file($state);
        return $state['meta']['revision'];
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function qo_write_state_file(array $state): void
{
    $statePath = qo_state_path();
    if (!isset($state['meta']) || !is_array($state['meta'])) {
        $state['meta'] = [];
    }
    $state['meta']['lastUpdatedAt'] = (new DateTimeImmutable())->format(DATE_ATOM);

    $encoded = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        qo_log('ERROR', 'Failed to encode state to JSON.', ['json_error' => json_last_error_msg()]);
        throw new RuntimeException('Impossible d\'encoder l\'état en JSON.');
    }

    $temporary = $statePath . '.tmp';
    if (@file_put_contents($temporary, $encoded . PHP_EOL) === false) {
        qo_log('ERROR', 'Failed to write temporary state file.', ['path' => $temporary]);
        throw new RuntimeException('Impossible d\'écrire data/state.json.tmp.');
    }
    if (file_exists($statePath) && !@copy($statePath, $statePath . '.bak')) {
        qo_log('ERROR', 'Failed to back up state file.', ['path' => $statePath . '.bak']);
        throw new RuntimeException('Impossible de garder la copie data/state.json.bak : sauvegarde annulée.');
    }
    if (!@rename($temporary, $statePath)) {
        qo_log('ERROR', 'Failed to replace state file.', ['path' => $statePath]);
        throw new RuntimeException('Impossible de remplacer data/state.json (le fichier temporaire est gardé : data/state.json.tmp).');
    }
    qo_log('INFO', 'State written successfully.', ['path' => $statePath, 'revision' => $state['meta']['revision'] ?? null]);
}

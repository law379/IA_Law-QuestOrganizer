<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';

function qo_state_path(): string
{
    return dirname(__DIR__) . '/data/state.json';
}

function qo_default_state(): array
{
    return [
        'meta' => [
            'lastUpdatedAt' => null,
        ],
        'discussions' => [],
        'manualSeries' => [],
    ];
}

function qo_ensure_state_storage(): void
{
    $statePath = qo_state_path();
    $stateDir = dirname($statePath);

    if (!is_dir($stateDir)) {
        qo_log('WARN', 'State directory missing, attempting to create it.', ['dir' => $stateDir]);
        @mkdir($stateDir, 0775, true);
    }

    if (!is_dir($stateDir)) {
        qo_log('ERROR', 'Unable to create state directory.', ['dir' => $stateDir]);
        throw new RuntimeException('Le dossier data/ est introuvable et ne peut pas être créé.');
    }

    if (!is_readable($stateDir)) {
        qo_log('ERROR', 'State directory not readable.', ['dir' => $stateDir]);
        throw new RuntimeException('Le dossier data/ n\'est pas lisible. Vérifiez les droits.');
    }

    if (!is_writable($stateDir)) {
        qo_log('ERROR', 'State directory not writable.', ['dir' => $stateDir]);
        throw new RuntimeException('Le dossier data/ n\'est pas accessible en écriture. Vérifiez les droits Linux.');
    }

    if (!file_exists($statePath)) {
        qo_log('WARN', 'State file missing, creating default state.', ['path' => $statePath]);
        qo_write_state(qo_default_state());
    }

    if (!is_readable($statePath)) {
        qo_log('ERROR', 'State file not readable.', ['path' => $statePath]);
        throw new RuntimeException('Le fichier data/state.json est illisible. Vérifiez les droits.');
    }

    if (!is_writable($statePath)) {
        qo_log('ERROR', 'State file not writable.', ['path' => $statePath]);
        throw new RuntimeException('Le fichier data/state.json n\'est pas accessible en écriture. Vérifiez les droits.');
    }
}

function qo_read_state(): array
{
    qo_ensure_state_storage();

    $statePath = qo_state_path();
    $content = file_get_contents($statePath);
    if ($content === false) {
        qo_log('ERROR', 'Failed to read state file.', ['path' => $statePath]);
        throw new RuntimeException('Impossible de lire data/state.json.');
    }

    $decoded = json_decode($content, true);
    if (!is_array($decoded)) {
        qo_log('ERROR', 'State file contains invalid JSON, resetting to default.', ['path' => $statePath]);
        $default = qo_default_state();
        qo_write_state($default);
        return $default;
    }

    qo_log('INFO', 'State loaded successfully.', ['path' => $statePath]);

    return $decoded;
}

function qo_write_state(array $state): void
{
    $statePath = qo_state_path();
    $stateDir = dirname($statePath);

    if (!is_dir($stateDir)) {
        qo_log('WARN', 'State directory missing during write, attempting to create it.', ['dir' => $stateDir]);
        @mkdir($stateDir, 0775, true);
    }

    if (!is_dir($stateDir)) {
        qo_log('ERROR', 'Unable to create state directory during write.', ['dir' => $stateDir]);
        throw new RuntimeException('Impossible de créer le dossier data/.');
    }

    if (!is_writable($stateDir)) {
        qo_log('ERROR', 'State directory not writable during write.', ['dir' => $stateDir]);
        throw new RuntimeException('Le dossier data/ n\'est pas accessible en écriture.');
    }

    $state['meta']['lastUpdatedAt'] = (new DateTimeImmutable())->format(DATE_ATOM);

    $encoded = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        qo_log('ERROR', 'Failed to encode state to JSON.', ['json_error' => json_last_error_msg()]);
        throw new RuntimeException('Impossible d\'encoder l\'état en JSON.');
    }

    $result = @file_put_contents($statePath, $encoded . PHP_EOL, LOCK_EX);
    if ($result === false) {
        qo_log('ERROR', 'Failed to write state file.', ['path' => $statePath]);
        throw new RuntimeException('Impossible d\'écrire data/state.json.');
    }

    qo_log('INFO', 'State written successfully.', ['path' => $statePath, 'bytes' => $result]);
}

<?php
declare(strict_types=1);

if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

require_once __DIR__ . '/logger.php';

function qo_config_path(): string
{
    return dirname(__DIR__) . '/config/config.txt';
}

function qo_load_config(): array
{
    $path = qo_config_path();

    if (!file_exists($path)) {
        qo_log('ERROR', 'Configuration file missing.', ['path' => $path]);
        throw new RuntimeException('Le fichier config/config.txt est introuvable.');
    }

    if (!is_readable($path)) {
        qo_log('ERROR', 'Configuration file not readable.', ['path' => $path]);
        throw new RuntimeException('Le fichier config/config.txt est illisible. Vérifiez les droits.');
    }

    $config = qo_parse_key_value_file($path);

    $requiredKeys = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
    foreach ($requiredKeys as $key) {
        if (!array_key_exists($key, $config)) {
            qo_log('ERROR', 'Configuration parameter missing.', ['key' => $key]);
            throw new RuntimeException(sprintf('Paramètre de configuration manquant : %s.', $key));
        }
        // DB_PASSWORD peut être vide : une base locale sans mot de passe (WampServer, MariaDB par défaut).
        if ($config[$key] === '' && $key !== 'DB_PASSWORD') {
            qo_log('ERROR', 'Configuration parameter empty.', ['key' => $key]);
            throw new RuntimeException(sprintf('Paramètre de configuration vide : %s.', $key));
        }
    }

    return $config;
}

/** Lit un fichier « CLE=valeur » (une clé par ligne, # pour un commentaire). */
function qo_parse_key_value_file(string $path): array
{
    if (!is_readable($path)) {
        qo_log('ERROR', 'Configuration file not readable.', ['path' => $path]);
        throw new RuntimeException(sprintf('Le fichier %s est illisible. Vérifiez les droits.', basename($path)));
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        qo_log('ERROR', 'Failed to read configuration file.', ['path' => $path]);
        throw new RuntimeException(sprintf('Impossible de lire %s.', basename($path)));
    }

    $config = [];
    foreach ($lines as $lineNumber => $line) {
        $trimmed = trim($line);
        if ($lineNumber === 0) {
            $trimmed = preg_replace('/^\xEF\xBB\xBF/', '', $trimmed); // BOM laissé par le Bloc-notes
        }
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            qo_log('WARN', 'Invalid configuration line ignored.', ['file' => basename($path), 'line' => $lineNumber + 1, 'content' => $trimmed]);
            continue;
        }

        [$key, $value] = $parts;
        $config[trim($key)] = trim($value);
    }

    return $config;
}

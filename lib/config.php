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

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        qo_log('ERROR', 'Failed to read configuration file.', ['path' => $path]);
        throw new RuntimeException('Impossible de lire config/config.txt.');
    }

    $config = [];
    foreach ($lines as $lineNumber => $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            qo_log('WARN', 'Invalid configuration line ignored.', ['line' => $lineNumber + 1, 'content' => $trimmed]);
            continue;
        }

        [$key, $value] = $parts;
        $config[trim($key)] = trim($value);
    }

    $requiredKeys = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
    foreach ($requiredKeys as $key) {
        if (!array_key_exists($key, $config)) {
            qo_log('ERROR', 'Configuration parameter missing.', ['key' => $key]);
            throw new RuntimeException(sprintf('Paramètre de configuration manquant : %s.', $key));
        }
        if ($config[$key] === '') {
            qo_log('ERROR', 'Configuration parameter empty.', ['key' => $key]);
            throw new RuntimeException(sprintf('Paramètre de configuration vide : %s.', $key));
        }
    }

    qo_log('INFO', 'Configuration loaded successfully.', ['path' => $path]);

    return $config;
}

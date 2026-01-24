<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';

function qo_connect_db(array $config): PDO
{
    $host = $config['DB_HOST'] ?? '';
    $port = $config['DB_PORT'] ?? '';
    $name = $config['DB_NAME'] ?? '';
    $user = $config['DB_USER'] ?? '';
    $password = $config['DB_PASSWORD'] ?? '';

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    try {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        qo_log('INFO', 'Database connection succeeded.', ['host' => $host, 'port' => $port, 'dbname' => $name]);
        return $pdo;
    } catch (PDOException $exception) {
        qo_log('ERROR', 'Database connection failed.', [
            'host' => $host,
            'port' => $port,
            'dbname' => $name,
            'error' => $exception->getMessage(),
        ]);
        throw new RuntimeException('Connexion BDD impossible : ' . $exception->getMessage(), 0, $exception);
    }
}

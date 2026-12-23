<?php

declare(strict_types=1);

require_once __DIR__ . '/response.php';
require_once __DIR__ . '/explore.php';

/** Exécute une page d'API : toute erreur est renvoyée en clair à l'écran et écrite dans le log (règle n°4). */
function qo_api_run(callable $handler): void
{
    try {
        qo_send_json(['success' => true] + $handler());
    } catch (InvalidArgumentException $exception) {
        qo_send_error($exception->getMessage(), 400);
    } catch (Throwable $exception) {
        qo_send_error(sprintf('%s (%s:%d)', $exception->getMessage(), basename($exception->getFile()), $exception->getLine()), 500);
    }
}

function qo_api_int(string $name): int
{
    $value = isset($_GET[$name]) && is_string($_GET[$name]) ? trim($_GET[$name]) : '';
    if ($value === '' || !ctype_digit($value)) {
        throw new InvalidArgumentException(sprintf('Paramètre %s manquant ou non numérique.', $name));
    }
    return (int) $value;
}

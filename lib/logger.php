<?php

declare(strict_types=1);

function qo_log(string $level, string $message, array $context = []): void
{
    $baseDir = dirname(__DIR__);
    $logDir = $baseDir . '/logs';
    $logFile = $logDir . '/questorganizer.log';

    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }

    if (!is_dir($logDir)) {
        error_log('[QuestOrganizer][ERROR] Unable to create log directory: ' . $logDir);
        return;
    }

    if (!is_writable($logDir)) {
        error_log('[QuestOrganizer][ERROR] Log directory not writable: ' . $logDir);
        return;
    }

    $timestamp = (new DateTimeImmutable())->format('Y-m-d H:i:s');
    $contextJson = $context === [] ? '' : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $line = sprintf("[%s] [%s] %s%s\n", $timestamp, strtoupper($level), $message, $contextJson);

    $result = @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    if ($result === false) {
        error_log('[QuestOrganizer][ERROR] Failed to write to log file: ' . $logFile);
    }
}

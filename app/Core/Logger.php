<?php

declare(strict_types=1);

namespace App\Core;

final class Logger
{
    private const LEVELS = ['DEBUG', 'INFO', 'WARNING', 'ERROR'];

    public static function debug(string $message, array $context = []): void
    {
        self::write('DEBUG', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    private static function write(string $level, string $message, array $context = []): void
    {
        if (!in_array($level, self::LEVELS, true)) {
            $level = 'INFO';
        }

        // Resuelve la ruta hacia storage/logs/ desde app/Core/
        $baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $logDir  = $baseDir . '/storage/logs';

        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $date     = date('Y-m-d');
        $time     = date('Y-m-d H:i:s');
        $filePath = $logDir . "/app-{$date}.log";

        $contextStr = '';
        if (!empty($context)) {
            $json = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $contextStr = $json !== false ? ' ' . $json : '';
        }

        $line = sprintf("[%s] [%s] %s%s%s", $time, $level, $message, $contextStr, PHP_EOL);

        @file_put_contents($filePath, $line, FILE_APPEND | LOCK_EX);
    }
}

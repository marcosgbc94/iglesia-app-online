<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    private function __clone() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $configPath = dirname(__DIR__, 2) . '/config/database.php';

            if (!file_exists($configPath)) {
                throw new RuntimeException('Archivo de configuración config/database.php no encontrado.');
            }

            $config = require $configPath;

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['DB_HOST'] ?? '127.0.0.1',
                $config['DB_PORT'] ?? '3306',
                $config['DB_NAME'] ?? '',
                $config['DB_CHARSET'] ?? 'utf8mb4'
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO(
                    $dsn,
                    $config['DB_USER'] ?? '',
                    $config['DB_PASS'] ?? '',
                    $options
                );
                TenantMigration::ensure(self::$instance);
                \App\Repositories\LanguageRepository::ensureSchema(self::$instance);
            } catch (PDOException $e) {
                Logger::error('Error de conexión a BD', [
                    'pdo_error' => $e->getMessage(),
                    'host'      => $config['DB_HOST'] ?? '127.0.0.1',
                    'port'      => $config['DB_PORT'] ?? '3306',
                    'database'  => $config['DB_NAME'] ?? '',
                    'user'      => $config['DB_USER'] ?? '',
                ]);

                if (($config['APP_ENV'] ?? 'production') === 'local') {
                    throw new RuntimeException('Error de conexión a BD: ' . $e->getMessage(), (int) $e->getCode(), $e);
                }

                error_log('DB Connection Error: ' . $e->getMessage());
                throw new RuntimeException('Error interno al conectar con la base de datos.');
            }
        }

        return self::$instance;
    }
}

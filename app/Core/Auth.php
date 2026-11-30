<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    public static function hasRole(array $allowedRoles): bool
    {
        $role = $_SESSION['user']['rol_nombre'] ?? '';
        return in_array($role, $allowedRoles, true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['flash_error'] = 'Debes iniciar sesión para acceder.';

            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $baseUrl = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';

            header('Location: ' . $baseUrl . '/login');
            exit;
        }
    }

    public static function requireRole(array $allowedRoles): void
    {
        self::requireLogin();

        if (!self::hasRole($allowedRoles)) {
            Logger::warning('Acceso denegado por rol insuficiente', [
                'id_usuario' => self::id(),
                'rol_actual' => $_SESSION['user']['rol_nombre'] ?? 'none',
                'uri'        => $_SERVER['REQUEST_URI'] ?? '',
            ]);

            http_response_code(403);
            $message = 'Tu rol actual no tiene permisos para acceder a esta sección.';
            require dirname(__DIR__) . '/Views/errors/403.php';
            exit;
        }
    }

}

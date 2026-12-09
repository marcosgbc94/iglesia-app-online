<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function hasActiveProfile(): bool
    {
        return self::check() && (int) ($_SESSION['user']['profile_id'] ?? 0) > 0;
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    public static function activeProfileId(): ?int
    {
        $id = (int) ($_SESSION['user']['profile_id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    public static function roleName(): string
    {
        return (string) ($_SESSION['user']['rol_nombre'] ?? '');
    }

    public static function roleScope(): string
    {
        return (string) ($_SESSION['user']['rol_ambito'] ?? 'IGLESIA');
    }

    public static function isSuperAdmin(): bool
    {
        return self::hasActiveProfile()
            && (self::roleScope() === 'GLOBAL' || strcasecmp(self::roleName(), 'Super Administrador') === 0);
    }

    public static function isChurchAdmin(): bool
    {
        return self::hasActiveProfile()
            && !self::isSuperAdmin()
            && strcasecmp(self::roleName(), 'Administrador') === 0;
    }

    public static function isAdmin(): bool
    {
        return self::isSuperAdmin() || self::isChurchAdmin();
    }

    /**
     * Retorna el ID de la iglesia activa en contexto:
     * - Perfil de iglesia: siempre el id_iglesia fijo del perfil.
     * - Super Administrador: null si está en modo "Todas las iglesias", o el id_iglesia filtrado.
     */
    public static function activeChurchId(): ?int
    {
        if (!self::hasActiveProfile()) {
            return null;
        }

        if (self::isSuperAdmin()) {
            $filter = (int) ($_SESSION['user']['super_church_filter'] ?? 0);
            return $filter > 0 ? $filter : null;
        }

        $churchId = (int) ($_SESSION['user']['id_iglesia'] ?? 0);
        return $churchId > 0 ? $churchId : null;
    }

    public static function activeChurchName(): ?string
    {
        if (!self::hasActiveProfile()) {
            return null;
        }

        if (self::isSuperAdmin()) {
            $name = trim((string) ($_SESSION['user']['super_church_filter_name'] ?? ''));
            return $name !== '' ? $name : null;
        }

        $name = trim((string) ($_SESSION['user']['iglesia_nombre'] ?? ''));
        return $name !== '' ? $name : null;
    }

    /**
     * Resuelve el id_iglesia obligatorio para operaciones de escritura.
     * Un usuario de iglesia jamás puede sobreescribir su id_iglesia desde $_POST.
     */
    public static function resolveChurchIdForWrite(?int $requestedChurchId = null): int
    {
        if (!self::isSuperAdmin()) {
            $fixed = self::activeChurchId();
            if ($fixed === null || $fixed <= 0) {
                throw new RuntimeException('No tienes una iglesia activa asignada en tu sesión.');
            }
            return $fixed;
        }

        if ($requestedChurchId !== null && $requestedChurchId > 0) {
            return $requestedChurchId;
        }

        $filtered = self::activeChurchId();
        if ($filtered !== null && $filtered > 0) {
            return $filtered;
        }

        throw new RuntimeException('Debes seleccionar una iglesia para guardar este registro.');
    }

    public static function setActiveProfile(array $profile): void
    {
        if (!isset($_SESSION['user'])) {
            return;
        }

        $scope = strtoupper(trim((string) ($profile['rol_ambito'] ?? 'IGLESIA')));
        $isGlobal = $scope === 'GLOBAL' || strcasecmp((string) ($profile['rol_nombre'] ?? ''), 'Super Administrador') === 0;

        $_SESSION['user']['profile_id']               = (int) $profile['id'];
        $_SESSION['user']['id_rol']                   = (int) $profile['id_rol'];
        $_SESSION['user']['rol_nombre']               = (string) $profile['rol_nombre'];
        $_SESSION['user']['rol_ambito']               = $isGlobal ? 'GLOBAL' : 'IGLESIA';
        $_SESSION['user']['id_iglesia']               = $isGlobal ? null : (int) ($profile['id_iglesia'] ?? 0);
        $_SESSION['user']['iglesia_nombre']           = $isGlobal ? null : (string) ($profile['iglesia_nombre'] ?? '');
        $_SESSION['user']['super_church_filter']      = null;
        $_SESSION['user']['super_church_filter_name'] = null;
    }

    public static function setSuperChurchFilter(?int $churchId, ?string $churchName = null): void
    {
        if (!self::isSuperAdmin()) {
            return;
        }

        if ($churchId !== null && $churchId > 0) {
            $_SESSION['user']['super_church_filter']      = $churchId;
            $_SESSION['user']['super_church_filter_name'] = $churchName ?? '';
        } else {
            $_SESSION['user']['super_church_filter']      = null;
            $_SESSION['user']['super_church_filter_name'] = null;
        }
    }

    public static function hasRole(array $allowedRoles): bool
    {
        if (!self::hasActiveProfile()) {
            return false;
        }

        if (self::isSuperAdmin()) {
            return !empty($allowedRoles);
        }

        $role = self::roleName();
        return in_array($role, $allowedRoles, true);
    }

    private static function baseUrl(): string
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        return ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
    }

    public static function requireAuthOnly(): void
    {
        if (!self::check()) {
            $_SESSION['flash_error'] = 'Debes iniciar sesión para acceder.';
            header('Location: ' . self::baseUrl() . '/login');
            exit;
        }
    }

    public static function requireLogin(): void
    {
        self::requireAuthOnly();

        if (!self::hasActiveProfile()) {
            header('Location: ' . self::baseUrl() . '/select-profile');
            exit;
        }
    }

    public static function requireRole(array $allowedRoles): void
    {
        self::requireLogin();

        if (!self::hasRole($allowedRoles)) {
            Logger::warning('Acceso denegado por rol insuficiente', [
                'id_usuario' => self::id(),
                'rol_actual' => self::roleName() ?: 'none',
                'uri'        => $_SERVER['REQUEST_URI'] ?? '',
            ]);

            http_response_code(403);
            $message = 'Tu perfil actual no tiene permisos para acceder a esta sección.';
            require dirname(__DIR__) . '/Views/errors/403.php';
            exit;
        }
    }

    public static function requireSuperAdmin(): void
    {
        self::requireLogin();

        if (!self::isSuperAdmin()) {
            Logger::warning('Acceso denegado: requiere Super Administrador', [
                'id_usuario' => self::id(),
                'rol_actual' => self::roleName() ?: 'none',
                'uri'        => $_SERVER['REQUEST_URI'] ?? '',
            ]);

            http_response_code(403);
            $message = 'Esta acción está reservada para el perfil de Super Administrador.';
            require dirname(__DIR__) . '/Views/errors/403.php';
            exit;
        }
    }
}

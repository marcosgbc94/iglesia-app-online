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

    public static function isPersonal(): bool
    {
        return self::hasActiveProfile()
            && (self::roleScope() === 'PERSONAL' || strcasecmp(self::roleName(), 'Personal') === 0);
    }

    public static function personalOwnerId(): ?int
    {
        return self::isPersonal() ? self::id() : null;
    }

    public static function isChurchAdmin(): bool
    {
        return self::hasActiveProfile()
            && !self::isSuperAdmin()
            && !self::isPersonal()
            && strcasecmp(self::roleName(), 'Administrador') === 0;
    }

    public static function isAdmin(): bool
    {
        return self::isSuperAdmin() || self::isChurchAdmin();
    }

    public static function homePath(): string
    {
        return self::isSuperAdmin() ? '/estadisticas' : '/songs';
    }

    public static function superScopeMode(): string
    {
        if (!self::isSuperAdmin()) {
            return 'church';
        }

        $mode = (string) ($_SESSION['user']['super_scope_mode'] ?? 'all');
        if ($mode === 'personal') {
            return 'personal';
        }
        if ($mode === 'church' && (int) ($_SESSION['user']['super_church_filter'] ?? 0) > 0) {
            return 'church';
        }
        return 'all';
    }

    public static function isSuperPersonalScope(): bool
    {
        return self::isSuperAdmin() && self::superScopeMode() === 'personal';
    }

    /**
     * Retorna el ID de la iglesia activa en contexto:
     * - Perfil de iglesia: siempre el id_iglesia fijo del perfil.
     * - Perfil Personal: siempre null (espacio privado aislado por usuario_cre).
     * - Super Administrador: null si está en modo Global o Personal, o el id_iglesia filtrado.
     */
    public static function activeChurchId(): ?int
    {
        if (!self::hasActiveProfile() || self::isPersonal()) {
            return null;
        }

        if (self::isSuperAdmin()) {
            if (self::superScopeMode() !== 'church') {
                return null;
            }
            $filter = (int) ($_SESSION['user']['super_church_filter'] ?? 0);
            return $filter > 0 ? $filter : null;
        }

        $churchId = (int) ($_SESSION['user']['id_iglesia'] ?? 0);
        return $churchId > 0 ? $churchId : null;
    }

    public static function activeChurchName(): ?string
    {
        if (!self::hasActiveProfile() || self::isPersonal()) {
            return null;
        }

        if (self::isSuperAdmin()) {
            if (self::superScopeMode() !== 'church') {
                return null;
            }
            $name = trim((string) ($_SESSION['user']['super_church_filter_name'] ?? ''));
            return $name !== '' ? $name : null;
        }

        $name = trim((string) ($_SESSION['user']['iglesia_nombre'] ?? ''));
        return $name !== '' ? $name : null;
    }

    /**
     * Resuelve el id_iglesia para operaciones de escritura.
     * - Perfil Personal: retorna null (registro privado del usuario).
     * - Usuario de iglesia: siempre retorna su id_iglesia fijo (jamás sobreescribible desde $_POST).
     * - Super Administrador: requiere una iglesia seleccionada o en foco.
     */
    public static function resolveChurchIdForWrite(?int $requestedChurchId = null): ?int
    {
        if (self::isPersonal()) {
            return null;
        }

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

        $scope      = strtoupper(trim((string) ($profile['rol_ambito'] ?? 'IGLESIA')));
        $roleName   = (string) ($profile['rol_nombre'] ?? '');
        $isGlobal   = $scope === 'GLOBAL' || strcasecmp($roleName, 'Super Administrador') === 0;
        $isPersonal = !$isGlobal && ($scope === 'PERSONAL' || strcasecmp($roleName, 'Personal') === 0);
        $noChurch   = $isGlobal || $isPersonal;

        $_SESSION['user']['profile_id']               = (int) $profile['id'];
        $_SESSION['user']['id_rol']                   = (int) $profile['id_rol'];
        $_SESSION['user']['rol_nombre']               = $roleName;
        $_SESSION['user']['rol_ambito']               = $isGlobal ? 'GLOBAL' : ($isPersonal ? 'PERSONAL' : 'IGLESIA');
        $_SESSION['user']['id_iglesia']               = $noChurch ? null : (int) ($profile['id_iglesia'] ?? 0);
        $_SESSION['user']['iglesia_nombre']           = $noChurch ? null : (string) ($profile['iglesia_nombre'] ?? '');
        $_SESSION['user']['super_scope_mode']         = 'all';
        $_SESSION['user']['super_church_filter']      = null;
        $_SESSION['user']['super_church_filter_name'] = null;
    }

    public static function setSuperScope(string $mode, ?int $churchId = null, ?string $churchName = null): void
    {
        if (!self::isSuperAdmin()) {
            return;
        }

        $normalized = strtolower(trim($mode));
        if ($normalized === 'personal') {
            $_SESSION['user']['super_scope_mode']         = 'personal';
            $_SESSION['user']['super_church_filter']      = null;
            $_SESSION['user']['super_church_filter_name'] = null;
            return;
        }

        if ($normalized === 'church' && $churchId !== null && $churchId > 0) {
            $_SESSION['user']['super_scope_mode']         = 'church';
            $_SESSION['user']['super_church_filter']      = $churchId;
            $_SESSION['user']['super_church_filter_name'] = $churchName ?? '';
            return;
        }

        $_SESSION['user']['super_scope_mode']         = 'all';
        $_SESSION['user']['super_church_filter']      = null;
        $_SESSION['user']['super_church_filter_name'] = null;
    }

    public static function setSuperChurchFilter(?int $churchId, ?string $churchName = null): void
    {
        if ($churchId !== null && $churchId > 0) {
            self::setSuperScope('church', $churchId, $churchName);
        } else {
            self::setSuperScope('all');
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

        if (self::isPersonal()) {
            return in_array('Editor', $allowedRoles, true) || in_array('Personal', $allowedRoles, true);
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

    public static function forbidSuperAdmin(bool $asJson = false): void
    {
        self::requireLogin();

        if (!self::isSuperAdmin()) {
            return;
        }

        if ($asJson) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'      => false,
                'message' => 'Esta sección no está disponible para el perfil de Super Administrador.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        header('Location: ' . self::baseUrl() . self::homePath());
        exit;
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

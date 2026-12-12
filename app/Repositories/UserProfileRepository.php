<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserProfileRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Perfiles activos y seleccionables de un usuario (iglesia activa o rol GLOBAL/PERSONAL).
     */
    public function findActiveByUser(int $userId): array
    {
        $sql = 'SELECT
                    up.id,
                    up.id_usuario,
                    up.id_rol,
                    up.id_iglesia,
                    up.activo,
                    r.nombre AS rol_nombre,
                    r.ambito AS rol_ambito,
                    i.nombre AS iglesia_nombre
                FROM usuario_perfil up
                INNER JOIN rol r ON r.id = up.id_rol AND r.activo = 1 AND r.vigencia = 1
                LEFT JOIN iglesia i ON i.id = up.id_iglesia
                WHERE up.id_usuario = :user_id
                  AND up.activo = 1
                  AND up.vigencia = 1
                  AND (r.ambito IN (\'GLOBAL\', \'PERSONAL\') OR (i.id IS NOT NULL AND i.activo = 1 AND i.vigencia = 1))
                ORDER BY (r.ambito = \'GLOBAL\') DESC, (r.ambito = \'PERSONAL\') DESC, i.nombre ASC, r.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Todos los perfiles vigentes de un usuario (incluyendo inactivos, para administración).
     */
    public function findAllByUser(int $userId, ?int $churchId = null): array
    {
        $sql = 'SELECT
                    up.id,
                    up.id_usuario,
                    up.id_rol,
                    up.id_iglesia,
                    up.activo,
                    r.nombre AS rol_nombre,
                    r.ambito AS rol_ambito,
                    i.nombre AS iglesia_nombre
                FROM usuario_perfil up
                INNER JOIN rol r ON r.id = up.id_rol AND r.vigencia = 1
                LEFT JOIN iglesia i ON i.id = up.id_iglesia AND i.vigencia = 1
                WHERE up.id_usuario = :user_id
                  AND up.vigencia = 1';

        $params = ['user_id' => $userId];
        if ($churchId !== null) {
            $sql .= ' AND up.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        }

        $sql .= ' ORDER BY (r.ambito = \'GLOBAL\') DESC, (r.ambito = \'PERSONAL\') DESC, i.nombre ASC, r.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findActiveProfileForUser(int $profileId, int $userId): ?array
    {
        $sql = 'SELECT
                    up.id,
                    up.id_usuario,
                    up.id_rol,
                    up.id_iglesia,
                    up.activo,
                    r.nombre AS rol_nombre,
                    r.ambito AS rol_ambito,
                    i.nombre AS iglesia_nombre
                FROM usuario_perfil up
                INNER JOIN rol r ON r.id = up.id_rol AND r.activo = 1 AND r.vigencia = 1
                LEFT JOIN iglesia i ON i.id = up.id_iglesia
                WHERE up.id = :profile_id
                  AND up.id_usuario = :user_id
                  AND up.activo = 1
                  AND up.vigencia = 1
                  AND (r.ambito IN (\'GLOBAL\', \'PERSONAL\') OR (i.id IS NOT NULL AND i.activo = 1 AND i.vigencia = 1))
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'profile_id' => $profileId,
            'user_id'    => $userId,
        ]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function hasProfilesOutsideChurch(int $userId, int $churchId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM usuario_perfil
             WHERE id_usuario = :user_id
               AND vigencia = 1
               AND (id_iglesia IS NULL OR id_iglesia != :church_id)'
        );
        $stmt->execute([
            'user_id'   => $userId,
            'church_id' => $churchId,
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function userBelongsToChurch(int $userId, int $churchId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM usuario_perfil
             WHERE id_usuario = :user_id
               AND id_iglesia = :church_id
               AND vigencia = 1'
        );
        $stmt->execute([
            'user_id'   => $userId,
            'church_id' => $churchId,
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Cuenta usuarios activos con un rol activo específico dentro de una iglesia.
     */
    public function countActiveUsersByChurchAndRole(int $churchId, int $roleId, ?int $excludeUserId = null): int
    {
        $sql = 'SELECT COUNT(DISTINCT up.id_usuario)
                FROM usuario_perfil up
                INNER JOIN usuario u ON u.id = up.id_usuario AND u.activo = 1 AND u.vigencia = 1
                WHERE up.id_iglesia = :church_id
                  AND up.id_rol = :role_id
                  AND up.activo = 1
                  AND up.vigencia = 1';
        $params = [
            'church_id' => $churchId,
            'role_id'   => $roleId,
        ];
        if ($excludeUserId !== null && $excludeUserId > 0) {
            $sql .= ' AND up.id_usuario != :exclude_user_id';
            $params['exclude_user_id'] = $excludeUserId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Reemplaza todos los perfiles vigentes de un usuario (usado por Super Administrador).
     * @param array<int, array{id_rol:int, id_iglesia:?int, activo:int}> $profiles
     */
    public function syncAllProfiles(int $userId, array $profiles, int $actorId): void
    {
        // Dar de baja lógica los perfiles previos
        $clear = $this->db->prepare(
            'UPDATE usuario_perfil
             SET activo = 0, vigencia = 0, fecha_mod = NOW(), usuario_mod = :actor
             WHERE id_usuario = :user_id AND vigencia = 1'
        );
        $clear->execute(['actor' => $actorId, 'user_id' => $userId]);

        $ins = $this->db->prepare(
            'INSERT INTO usuario_perfil (id_usuario, id_rol, id_iglesia, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:id_usuario, :id_rol, :id_iglesia, NOW(), :actor, :activo, 1)'
        );

        $seen = [];
        foreach ($profiles as $p) {
            $roleId   = (int) ($p['id_rol'] ?? 0);
            $churchId = isset($p['id_iglesia']) && (int) $p['id_iglesia'] > 0 ? (int) $p['id_iglesia'] : null;
            $active   = isset($p['activo']) ? (int) ((bool) $p['activo']) : 1;

            if ($roleId <= 0) {
                continue;
            }

            $key = $roleId . ':' . ($churchId ?? 'GLOBAL');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $ins->execute([
                'id_usuario' => $userId,
                'id_rol'     => $roleId,
                'id_iglesia' => $churchId,
                'actor'      => $actorId,
                'activo'     => $active,
            ]);
        }
    }

    /**
     * Reemplaza el/los perfiles de un usuario únicamente dentro de una iglesia específica
     * (usado por el Administrador de esa iglesia).
     * @param array<int, array{id_rol:int, activo:int}> $churchProfiles
     */
    public function syncChurchProfiles(int $userId, int $churchId, array $churchProfiles, int $actorId): void
    {
        $clear = $this->db->prepare(
            'UPDATE usuario_perfil
             SET activo = 0, vigencia = 0, fecha_mod = NOW(), usuario_mod = :actor
             WHERE id_usuario = :user_id AND id_iglesia = :church_id AND vigencia = 1'
        );
        $clear->execute([
            'actor'     => $actorId,
            'user_id'   => $userId,
            'church_id' => $churchId,
        ]);

        $ins = $this->db->prepare(
            'INSERT INTO usuario_perfil (id_usuario, id_rol, id_iglesia, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:id_usuario, :id_rol, :id_iglesia, NOW(), :actor, :activo, 1)'
        );

        $seen = [];
        foreach ($churchProfiles as $p) {
            $roleId = (int) ($p['id_rol'] ?? 0);
            $active = isset($p['activo']) ? (int) ((bool) $p['activo']) : 1;
            if ($roleId <= 0 || isset($seen[$roleId])) {
                continue;
            }
            $seen[$roleId] = true;

            $ins->execute([
                'id_usuario' => $userId,
                'id_rol'     => $roleId,
                'id_iglesia' => $churchId,
                'actor'      => $actorId,
                'activo'     => $active,
            ]);
        }
    }
}

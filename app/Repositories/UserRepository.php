<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByUsername(string $username): ?array
    {
        $sql = 'SELECT 
                    u.id,
                    u.id_rol,
                    r.nombre AS rol_nombre,
                    u.usuario,
                    u.clave,
                    u.nombres,
                    u.paterno,
                    u.materno,
                    u.activo,
                    u.vigencia
                FROM usuario u
                INNER JOIN rol r ON r.id = u.id_rol
                WHERE u.usuario = :usuario
                  AND u.vigencia = 1
                  AND r.vigencia = 1
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario' => $username]);

        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT u.id, u.id_rol, r.nombre AS rol_nombre, u.usuario, u.clave,
                    u.nombres, u.paterno, u.materno, u.obs, u.activo, u.vigencia
                FROM usuario u
                INNER JOIN rol r ON r.id = u.id_rol
                WHERE u.id = :id AND u.vigencia = 1
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    public function findAll(): array
    {
        $sql = 'SELECT u.id, u.usuario, u.nombres, u.paterno, u.materno,
                    u.activo, r.nombre AS rol_nombre
                FROM usuario u
                INNER JOIN rol r ON r.id = u.id_rol
                WHERE u.vigencia = 1
                ORDER BY u.usuario ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function getActiveRoles(): array
    {
        $sql = 'SELECT id, nombre FROM rol WHERE activo = 1 AND vigencia = 1 ORDER BY id ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function updateProfile(int $id, string $nombres, string $paterno, string $materno, int $modifiedBy): bool
    {
        $sql = 'UPDATE usuario
                SET nombres = :nombres,
                    paterno = :paterno,
                    materno = :materno,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'nombres'     => $nombres,
            'paterno'     => $paterno,
            'materno'     => $materno,
            'usuario_mod' => $modifiedBy,
            'id'          => $id,
        ]);
    }

    public function updatePassword(int $id, string $newHash, int $modifiedBy): bool
    {
        $sql = 'UPDATE usuario
                SET clave = :clave,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'clave'       => $newHash,
            'usuario_mod' => $modifiedBy,
            'id'          => $id,
        ]);
    }

    public function updateByAdmin(int $id, array $data, int $modifiedBy): bool
    {
        $sql = 'UPDATE usuario
                SET id_rol = :id_rol,
                    nombres = :nombres,
                    paterno = :paterno,
                    materno = :materno,
                    obs = :obs,
                    activo = :activo,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id_rol'      => $data['id_rol'],
            'nombres'     => $data['nombres'],
            'paterno'     => $data['paterno'],
            'materno'     => $data['materno'],
            'obs'         => $data['obs'],
            'activo'      => $data['activo'],
            'usuario_mod' => $modifiedBy,
            'id'          => $id,
        ]);
    }

    public function usernameExists(string $username, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM usuario WHERE usuario = :usuario AND vigencia = 1';
        $params = ['usuario' => $username];

        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data, int $createdBy): int
    {
        $sql = 'INSERT INTO usuario (
                    id_rol, usuario, clave, nombres, paterno, materno,
                    obs, fecha_cre, usuario_cre, activo, vigencia
                ) VALUES (
                    :id_rol, :usuario, :clave, :nombres, :paterno, :materno,
                    :obs, CURDATE(), :usuario_cre, :activo, 1
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_rol'      => $data['id_rol'],
            'usuario'     => $data['usuario'],
            'clave'       => $data['clave'],
            'nombres'     => $data['nombres'],
            'paterno'     => $data['paterno'],
            'materno'     => $data['materno'],
            'obs'         => $data['obs'],
            'usuario_cre' => $createdBy,
            'activo'      => $data['activo'],
        ]);

        return (int) $this->db->lastInsertId();
    }

}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class SongTypeRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAll(): array
    {
        $sql = 'SELECT tc.id, tc.nombre, tc.activo,
                    COUNT(c.id) AS total_canciones
                FROM tipo_cancion tc
                LEFT JOIN cancion c ON c.id_tipo_cancion = tc.id AND c.vigencia = 1 AND c.activo = 1
                WHERE tc.vigencia = 1
                GROUP BY tc.id, tc.nombre, tc.activo
                ORDER BY tc.nombre ASC';

        return $this->db->query($sql)->fetchAll();
    }


    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, activo FROM tipo_cancion WHERE id = :id AND vigencia = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM tipo_cancion WHERE LOWER(nombre) = LOWER(:nombre) AND vigencia = 1';
        $params = ['nombre' => $name];

        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(string $name, int $active, int $userId): int
    {
        $sql = 'INSERT INTO tipo_cancion (uuid, nombre, fecha_cre, usuario_cre, activo, vigencia)
                VALUES (:uuid, :nombre, CURDATE(), :usuario_cre, :activo, 1)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid'        => \App\Core\Uuid::v4(),
            'nombre'      => $name,
            'usuario_cre' => $userId,
            'activo'      => $active,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, int $active, int $userId): void
    {
        $sql = 'UPDATE tipo_cancion
                SET nombre = :nombre,
                    activo = :activo,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nombre'      => $name,
            'activo'      => $active,
            'usuario_mod' => $userId,
            'id'          => $id,
        ]);
    }

    public function softDelete(int $id, int $userId): void
    {
        $sql = 'UPDATE tipo_cancion
                SET activo = 0,
                    vigencia = 0,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_mod' => $userId,
            'id'          => $id,
        ]);
    }
}

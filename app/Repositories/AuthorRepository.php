<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AuthorRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAll(?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $sql = 'SELECT a.id, a.id_iglesia, i.nombre AS iglesia_nombre, a.nombre, a.activo,
                    COUNT(DISTINCT c.id) AS total_canciones
                FROM autor a
                LEFT JOIN iglesia i ON i.id = a.id_iglesia
                LEFT JOIN autor_cancion ac ON ac.id_autor = a.id AND ac.vigencia = 1 AND ac.activo = 1
                LEFT JOIN cancion c ON c.id = ac.id_cancion AND c.vigencia = 1 AND c.activo = 1
                WHERE a.vigencia = 1';

        $params = [];
        if ($personalOwnerId !== null) {
            $sql .= ' AND a.id_iglesia IS NULL AND a.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND a.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $sql .= ' AND a.id_iglesia IS NOT NULL';
        }

        $sql .= ' GROUP BY a.id, a.id_iglesia, i.nombre, a.nombre, a.activo
                  ORDER BY a.nombre ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id, ?int $churchId = null, ?int $personalOwnerId = null): ?array
    {
        $sql = 'SELECT id, id_iglesia, nombre, activo
                FROM autor
                WHERE id = :id AND vigencia = 1';
        $params = ['id' => $id];

        if ($personalOwnerId !== null) {
            $sql .= ' AND id_iglesia IS NULL AND usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $sql .= ' AND id_iglesia IS NOT NULL';
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function nameExists(string $name, ?int $churchId, ?int $excludeId = null, ?int $personalOwnerId = null): bool
    {
        $sql    = 'SELECT COUNT(*) FROM autor WHERE LOWER(nombre) = LOWER(:nombre) AND vigencia = 1';
        $params = ['nombre' => $name];

        if ($personalOwnerId !== null || $churchId === null) {
            $sql .= ' AND id_iglesia IS NULL AND usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = (int) ($personalOwnerId ?? 0);
        } else {
            $sql .= ' AND id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        }

        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(string $name, int $active, int $userId, ?int $churchId): int
    {
        $sql = 'INSERT INTO autor (uuid, id_iglesia, nombre, fecha_cre, usuario_cre, activo, vigencia)
                VALUES (:uuid, :id_iglesia, :nombre, CURDATE(), :usuario_cre, :activo, 1)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid'        => \App\Core\Uuid::v4(),
            'id_iglesia'  => $churchId,
            'nombre'      => $name,
            'usuario_cre' => $userId,
            'activo'      => $active,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, int $active, int $userId, ?int $churchId = null, ?int $personalOwnerId = null): void
    {
        $sql = 'UPDATE autor
                SET nombre = :nombre,
                    activo = :activo,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';
        $params = [
            'nombre'      => $name,
            'activo'      => $active,
            'usuario_mod' => $userId,
            'id'          => $id,
        ];

        if ($personalOwnerId !== null) {
            $sql .= ' AND id_iglesia IS NULL AND usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function softDelete(int $id, int $userId, ?int $churchId = null, ?int $personalOwnerId = null): void
    {
        $sql = 'UPDATE autor
                SET activo = 0,
                    vigencia = 0,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';
        $params = [
            'usuario_mod' => $userId,
            'id'          => $id,
        ];

        if ($personalOwnerId !== null) {
            $sql .= ' AND id_iglesia IS NULL AND usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }
}

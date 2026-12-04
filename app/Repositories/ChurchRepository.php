<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class ChurchRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->ensureTable();
    }

    public function ensureTable(): void
    {
        try {
            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS `iglesia` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `nombre` VARCHAR(160) NOT NULL,
                    `direccion` VARCHAR(200) DEFAULT NULL,
                    `pastor` VARCHAR(160) DEFAULT NULL,
                    `obs` VARCHAR(200) DEFAULT NULL,
                    `fecha_cre` DATETIME DEFAULT NULL,
                    `usuario_cre` INT DEFAULT NULL,
                    `fecha_mod` DATETIME DEFAULT NULL,
                    `usuario_mod` INT DEFAULT NULL,
                    `activo` BOOLEAN NOT NULL DEFAULT TRUE,
                    `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
                    PRIMARY KEY (`id`),
                    KEY `fk_iglesia_usuario_cre` (`usuario_cre`),
                    KEY `fk_iglesia_usuario_mod` (`usuario_mod`),
                    CONSTRAINT `fk_iglesia_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                    CONSTRAINT `fk_iglesia_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } catch (Throwable) {
            // Si el usuario de BD no tiene permisos DDL en hosting compartido, omitir silenciosamente
        }
    }

    public function findCurrent(): ?array
    {
        $sql = 'SELECT id, nombre, direccion, pastor, obs, activo, fecha_cre, fecha_mod
                FROM iglesia
                WHERE vigencia = 1
                ORDER BY id ASC
                LIMIT 1';

        $row = $this->db->query($sql)->fetch();
        return $row !== false ? $row : null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, direccion, pastor, obs, activo
             FROM iglesia
             WHERE id = :id AND vigencia = 1
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function create(array $data, int $userId): int
    {
        $sql = 'INSERT INTO iglesia (nombre, direccion, pastor, obs, fecha_cre, usuario_cre, activo, vigencia)
                VALUES (:nombre, :direccion, :pastor, :obs, NOW(), :usuario_cre, :activo, 1)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nombre'      => $data['nombre'],
            'direccion'   => $data['direccion'],
            'pastor'      => $data['pastor'],
            'obs'         => $data['obs'],
            'usuario_cre' => $userId,
            'activo'      => $data['activo'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data, int $userId): void
    {
        $sql = 'UPDATE iglesia
                SET nombre      = :nombre,
                    direccion   = :direccion,
                    pastor      = :pastor,
                    obs         = :obs,
                    activo      = :activo,
                    fecha_mod   = NOW(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nombre'      => $data['nombre'],
            'direccion'   => $data['direccion'],
            'pastor'      => $data['pastor'],
            'obs'         => $data['obs'],
            'activo'      => $data['activo'],
            'usuario_mod' => $userId,
            'id'          => $id,
        ]);
    }

    public function softDelete(int $id, int $userId): void
    {
        $sql = 'UPDATE iglesia
                SET activo      = 0,
                    vigencia    = 0,
                    fecha_mod   = NOW(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_mod' => $userId,
            'id'          => $id,
        ]);
    }
}

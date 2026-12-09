<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class ChurchRepository
{
    private static bool $schemaEnsured = false;
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        if (!self::$schemaEnsured) {
            self::$schemaEnsured = true;
            $this->ensureTable();
            $this->ensureSystemChurch();
        }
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
                    `es_sistema` BOOLEAN NOT NULL DEFAULT FALSE,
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

            $hasSystemCol = $this->db->query("SHOW COLUMNS FROM `iglesia` LIKE 'es_sistema'")->fetch();
            if ($hasSystemCol === false) {
                $this->db->exec(
                    'ALTER TABLE `iglesia` ADD COLUMN `es_sistema` BOOLEAN NOT NULL DEFAULT FALSE AFTER `obs`'
                );
            }
        } catch (Throwable) {
        }
    }

    /**
     * Garantiza que exista siempre la iglesia especial "Sin iglesia" (es_sistema = 1)
     * para usuarios independientes bajo administración del Super Administrador.
     */
    public function ensureSystemChurch(): void
    {
        try {
            $row = $this->db->query(
                'SELECT id, activo, vigencia FROM iglesia WHERE es_sistema = 1 ORDER BY id ASC LIMIT 1'
            )->fetch();

            if ($row !== false) {
                if ((int) $row['activo'] !== 1 || (int) $row['vigencia'] !== 1) {
                    $stmt = $this->db->prepare(
                        'UPDATE iglesia SET activo = 1, vigencia = 1, fecha_mod = NOW() WHERE id = :id'
                    );
                    $stmt->execute(['id' => (int) $row['id']]);
                }
                return;
            }

            // Si ya existía una iglesia llamada "Sin iglesia", promoverla a iglesia de sistema
            $byName = $this->db->query(
                "SELECT id FROM iglesia WHERE LOWER(TRIM(nombre)) = 'sin iglesia' ORDER BY id ASC LIMIT 1"
            )->fetch();

            if ($byName !== false) {
                $systemId = (int) $byName['id'];
                $stmt = $this->db->prepare(
                    'UPDATE iglesia SET es_sistema = 1, activo = 1, vigencia = 1, fecha_mod = NOW() WHERE id = :id'
                );
                $stmt->execute(['id' => $systemId]);
                (new ParameterRepository())->ensureDefaultsForChurch($systemId);
                return;
            }

            $stmt = $this->db->prepare(
                'INSERT INTO iglesia (nombre, direccion, pastor, obs, es_sistema, fecha_cre, activo, vigencia)
                 VALUES (:nombre, NULL, :pastor, :obs, 1, NOW(), 1, 1)'
            );
            $stmt->execute([
                'nombre' => 'Sin iglesia',
                'pastor' => 'Super Administrador',
                'obs'    => 'Espacio general para usuarios sin iglesia asignada, administrado por el Super Administrador.',
            ]);
            $systemId = (int) $this->db->lastInsertId();
            if ($systemId > 0) {
                (new ParameterRepository())->ensureDefaultsForChurch($systemId);
            }
        } catch (Throwable) {
        }
    }

    public function findAll(): array
    {
        $sql = 'SELECT
                    i.id,
                    i.nombre,
                    i.direccion,
                    i.pastor,
                    i.obs,
                    i.es_sistema,
                    i.activo,
                    i.fecha_cre,
                    i.fecha_mod,
                    (SELECT COUNT(*) FROM cancion c WHERE c.id_iglesia = i.id AND c.vigencia = 1 AND c.activo = 1 AND c.borrador = 0) AS total_canciones,
                    (SELECT COUNT(DISTINCT up.id_usuario) FROM usuario_perfil up WHERE up.id_iglesia = i.id AND up.vigencia = 1 AND up.activo = 1) AS total_usuarios
                FROM iglesia i
                WHERE i.vigencia = 1
                ORDER BY i.activo DESC, i.es_sistema ASC, i.nombre ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function findAllActive(): array
    {
        $sql = 'SELECT id, nombre, direccion, pastor, obs, es_sistema, activo
                FROM iglesia
                WHERE vigencia = 1 AND activo = 1
                ORDER BY es_sistema ASC, nombre ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function findCurrent(?int $churchId = null): ?array
    {
        if ($churchId !== null && $churchId > 0) {
            return $this->findById($churchId);
        }

        $sql = 'SELECT id, nombre, direccion, pastor, obs, es_sistema, activo, fecha_cre, fecha_mod
                FROM iglesia
                WHERE vigencia = 1
                ORDER BY es_sistema ASC, id ASC
                LIMIT 1';

        $row = $this->db->query($sql)->fetch();
        return $row !== false ? $row : null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, direccion, pastor, obs, es_sistema, activo, fecha_cre, fecha_mod
             FROM iglesia
             WHERE id = :id AND vigencia = 1
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function countActive(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM iglesia WHERE vigencia = 1 AND activo = 1'
        )->fetchColumn();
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

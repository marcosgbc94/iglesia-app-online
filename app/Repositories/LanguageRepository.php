<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Uuid;
use PDO;

final class LanguageRepository
{
    public const DEFAULT_NAME = 'Español';

    private static bool $schemaEnsured = false;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public static function ensureSchema(PDO $db): void
    {
        if (self::$schemaEnsured) {
            return;
        }
        self::$schemaEnsured = true;

        $hasTable = (bool) $db->query("SHOW TABLES LIKE 'idioma'")->fetchColumn();
        if (!$hasTable) {
            $db->exec(
                "CREATE TABLE `idioma` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `uuid` CHAR(36) NOT NULL,
                    `nombre` VARCHAR(64) NOT NULL,
                    `fecha_cre` DATE DEFAULT NULL,
                    `usuario_cre` INT DEFAULT NULL,
                    `fecha_mod` DATE DEFAULT NULL,
                    `usuario_mod` INT DEFAULT NULL,
                    `activo` TINYINT(1) NOT NULL DEFAULT 1,
                    `vigencia` TINYINT(1) NOT NULL DEFAULT 1,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_idioma_uuid` (`uuid`),
                    KEY `idx_idioma_nombre` (`nombre`),
                    KEY `idx_idioma_usuario_cre` (`usuario_cre`),
                    KEY `idx_idioma_usuario_mod` (`usuario_mod`),
                    CONSTRAINT `fk_idioma_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                    CONSTRAINT `fk_idioma_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        // Asegurar registro por defecto: Español
        $stmt = $db->prepare('SELECT id FROM idioma WHERE LOWER(nombre) = LOWER(:nombre) AND vigencia = 1 LIMIT 1');
        $stmt->execute(['nombre' => self::DEFAULT_NAME]);
        $defaultId = (int) ($stmt->fetchColumn() ?: 0);

        if ($defaultId <= 0) {
            $ins = $db->prepare(
                'INSERT INTO idioma (uuid, nombre, fecha_cre, activo, vigencia)
                 VALUES (:uuid, :nombre, CURDATE(), 1, 1)'
            );
            $ins->execute([
                'uuid'   => Uuid::v4(),
                'nombre' => self::DEFAULT_NAME,
            ]);
            $defaultId = (int) $db->lastInsertId();
        }

        // Agregar id_idioma a biblia si no existe
        $hasBibliaTable = (bool) $db->query("SHOW TABLES LIKE 'biblia'")->fetchColumn();
        if ($hasBibliaTable) {
            $hasBibliaCol = (bool) $db->query("SHOW COLUMNS FROM `biblia` LIKE 'id_idioma'")->fetchColumn();
            if (!$hasBibliaCol) {
                $db->exec(
                    "ALTER TABLE `biblia`
                        ADD COLUMN `id_idioma` INT DEFAULT NULL AFTER `nombre`,
                        ADD KEY `idx_biblia_idioma` (`id_idioma`),
                        ADD CONSTRAINT `fk_biblia_idioma` FOREIGN KEY (`id_idioma`) REFERENCES `idioma` (`id`) ON DELETE SET NULL ON UPDATE CASCADE"
                );
            }
            if ($defaultId > 0) {
                $upd = $db->prepare('UPDATE biblia SET id_idioma = :id_idioma WHERE id_idioma IS NULL');
                $upd->execute(['id_idioma' => $defaultId]);
            }
        }

        // Agregar id_idioma a cancion si no existe
        $hasCancionTable = (bool) $db->query("SHOW TABLES LIKE 'cancion'")->fetchColumn();
        if ($hasCancionTable) {
            $hasCancionCol = (bool) $db->query("SHOW COLUMNS FROM `cancion` LIKE 'id_idioma'")->fetchColumn();
            if (!$hasCancionCol) {
                $db->exec(
                    "ALTER TABLE `cancion`
                        ADD COLUMN `id_idioma` INT DEFAULT NULL AFTER `id_tono`,
                        ADD KEY `idx_cancion_idioma` (`id_idioma`),
                        ADD CONSTRAINT `fk_cancion_idioma` FOREIGN KEY (`id_idioma`) REFERENCES `idioma` (`id`) ON DELETE SET NULL ON UPDATE CASCADE"
                );
            }
            if ($defaultId > 0) {
                $upd = $db->prepare('UPDATE cancion SET id_idioma = :id_idioma WHERE id_idioma IS NULL');
                $upd->execute(['id_idioma' => $defaultId]);
            }
        }
    }

    public function getDefaultId(): int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM idioma WHERE LOWER(nombre) = LOWER(:nombre) AND vigencia = 1 ORDER BY id ASC LIMIT 1'
        );
        $stmt->execute(['nombre' => self::DEFAULT_NAME]);
        $id = (int) ($stmt->fetchColumn() ?: 0);

        if ($id > 0) {
            return $id;
        }

        $fallback = (int) ($this->db->query('SELECT id FROM idioma WHERE vigencia = 1 AND activo = 1 ORDER BY id ASC LIMIT 1')->fetchColumn() ?: 0);
        return $fallback;
    }

    public function findAll(): array
    {
        $sql = 'SELECT i.id, i.nombre, i.activo,
                    (SELECT COUNT(*) FROM cancion c WHERE c.id_idioma = i.id AND c.vigencia = 1 AND c.activo = 1) AS total_canciones,
                    (SELECT COUNT(*) FROM biblia b WHERE b.id_idioma = i.id AND b.vigencia = 1) AS total_biblias
                FROM idioma i
                WHERE i.vigencia = 1
                ORDER BY (LOWER(i.nombre) = LOWER(\'Español\')) DESC, i.nombre ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function findAllActive(): array
    {
        $sql = 'SELECT id, nombre
                FROM idioma
                WHERE vigencia = 1 AND activo = 1
                ORDER BY (LOWER(nombre) = LOWER(\'Español\')) DESC, nombre ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, activo FROM idioma WHERE id = :id AND vigencia = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function isDefaultLanguage(array $row): bool
    {
        return mb_strtolower(trim((string) ($row['nombre'] ?? '')), 'UTF-8') === mb_strtolower(self::DEFAULT_NAME, 'UTF-8');
    }

    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM idioma WHERE LOWER(nombre) = LOWER(:nombre) AND vigencia = 1';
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
        $sql = 'INSERT INTO idioma (uuid, nombre, fecha_cre, usuario_cre, activo, vigencia)
                VALUES (:uuid, :nombre, CURDATE(), :usuario_cre, :activo, 1)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid'        => Uuid::v4(),
            'nombre'      => $name,
            'usuario_cre' => $userId,
            'activo'      => $active,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, int $active, int $userId): void
    {
        $sql = 'UPDATE idioma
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
        $sql = 'UPDATE idioma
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

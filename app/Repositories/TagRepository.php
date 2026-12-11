<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class TagRepository
{
    public const COLORS = [
        'primary'   => 'Azul',
        'secondary' => 'Gris',
        'success'   => 'Verde',
        'danger'    => 'Rojo',
        'warning'   => 'Amarillo',
        'info'      => 'Celeste',
        'dark'      => 'Neutro',
    ];

    private static bool $tablesEnsured = false;
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        self::ensureTables($this->db);
    }

    public static function normalizeColor(?string $color): string
    {
        $clean = strtolower(trim((string) $color));
        return array_key_exists($clean, self::COLORS) ? $clean : 'primary';
    }

    public static function badgeClasses(?string $color): string
    {
        $c = self::normalizeColor($color);
        return "bg-{$c}-subtle text-{$c}-emphasis border border-{$c}-subtle";
    }

    public static function ensureTables(?PDO $db = null): void
    {
        if (self::$tablesEnsured) {
            return;
        }

        $pdo = $db ?? Database::getConnection();

        try {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `tag` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `id_iglesia` INT DEFAULT NULL,
                    `nombre` VARCHAR(64) NOT NULL,
                    `color` VARCHAR(20) NOT NULL DEFAULT \'primary\',
                    `fecha_cre` DATETIME DEFAULT NULL,
                    `usuario_cre` INT DEFAULT NULL,
                    `fecha_mod` DATETIME DEFAULT NULL,
                    `usuario_mod` INT DEFAULT NULL,
                    `activo` BOOLEAN NOT NULL DEFAULT TRUE,
                    `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
                    PRIMARY KEY (`id`),
                    KEY `fk_tag_iglesia` (`id_iglesia`),
                    KEY `fk_tag_usuario_cre` (`usuario_cre`),
                    KEY `fk_tag_usuario_mod` (`usuario_mod`),
                    CONSTRAINT `fk_tag_iglesia` FOREIGN KEY (`id_iglesia`) REFERENCES `iglesia` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                    CONSTRAINT `fk_tag_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                    CONSTRAINT `fk_tag_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );

            $hasColor = $pdo->query("SHOW COLUMNS FROM `tag` LIKE 'color'")->fetch();
            if ($hasColor === false) {
                $pdo->exec("ALTER TABLE `tag` ADD COLUMN `color` VARCHAR(20) NOT NULL DEFAULT 'primary' AFTER `nombre`");
            }

            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `cancion_tag` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `id_cancion` INT NOT NULL,
                    `id_tag` INT NOT NULL,
                    `fecha_cre` DATETIME DEFAULT NULL,
                    `usuario_cre` INT DEFAULT NULL,
                    `fecha_mod` DATETIME DEFAULT NULL,
                    `usuario_mod` INT DEFAULT NULL,
                    `activo` BOOLEAN NOT NULL DEFAULT TRUE,
                    `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
                    PRIMARY KEY (`id`),
                    KEY `fk_cancion_tag_cancion` (`id_cancion`),
                    KEY `fk_cancion_tag_tag` (`id_tag`),
                    KEY `fk_cancion_tag_u_cre` (`usuario_cre`),
                    KEY `fk_cancion_tag_u_mod` (`usuario_mod`),
                    CONSTRAINT `fk_cancion_tag_cancion` FOREIGN KEY (`id_cancion`) REFERENCES `cancion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk_cancion_tag_tag` FOREIGN KEY (`id_tag`) REFERENCES `tag` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk_cancion_tag_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                    CONSTRAINT `fk_cancion_tag_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } catch (Throwable) {
        }

        self::$tablesEnsured = true;
    }

    public function findAll(?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $sql = 'SELECT t.id, t.id_iglesia, i.nombre AS iglesia_nombre, t.nombre, t.color, t.activo,
                    COUNT(DISTINCT c.id) AS total_canciones
                FROM tag t
                LEFT JOIN iglesia i ON i.id = t.id_iglesia
                LEFT JOIN cancion_tag ct ON ct.id_tag = t.id AND ct.vigencia = 1 AND ct.activo = 1
                LEFT JOIN cancion c ON c.id = ct.id_cancion AND c.vigencia = 1 AND c.activo = 1
                WHERE t.vigencia = 1';

        $params = [];
        if ($personalOwnerId !== null) {
            $sql .= ' AND t.id_iglesia IS NULL AND t.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND t.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $sql .= ' AND t.id_iglesia IS NOT NULL';
        }

        $sql .= ' GROUP BY t.id, t.id_iglesia, i.nombre, t.nombre, t.color, t.activo
                  ORDER BY t.nombre ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findActive(?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $sql    = 'SELECT id, id_iglesia, nombre, color FROM tag WHERE activo = 1 AND vigencia = 1';
        $params = [];
        if ($personalOwnerId !== null) {
            $sql .= ' AND id_iglesia IS NULL AND usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $sql .= ' AND id_iglesia IS NOT NULL';
        }
        $sql .= ' ORDER BY nombre ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id, ?int $churchId = null, ?int $personalOwnerId = null): ?array
    {
        $sql = 'SELECT id, id_iglesia, nombre, color, activo
                FROM tag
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
        $sql    = 'SELECT COUNT(*) FROM tag WHERE LOWER(nombre) = LOWER(:nombre) AND vigencia = 1';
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

    public function create(string $name, int $active, int $userId, ?int $churchId, string $color = 'primary'): int
    {
        $sql = 'INSERT INTO tag (uuid, id_iglesia, nombre, color, fecha_cre, usuario_cre, activo, vigencia)
                VALUES (:uuid, :id_iglesia, :nombre, :color, CURDATE(), :usuario_cre, :activo, 1)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid'        => \App\Core\Uuid::v4(),
            'id_iglesia'  => $churchId,
            'nombre'      => $name,
            'color'       => self::normalizeColor($color),
            'usuario_cre' => $userId,
            'activo'      => $active,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, int $active, int $userId, string $color = 'primary', ?int $churchId = null, ?int $personalOwnerId = null): void
    {
        $sql = 'UPDATE tag
                SET nombre = :nombre,
                    color = :color,
                    activo = :activo,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';
        $params = [
            'nombre'      => $name,
            'color'       => self::normalizeColor($color),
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
        $sql = 'UPDATE tag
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

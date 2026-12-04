<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class FavoriteRepository
{
    private static bool $tableEnsured = false;
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->ensureTable();
    }

    public function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        $sql = 'CREATE TABLE IF NOT EXISTS `cancion_favorito` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `id_usuario` INT NOT NULL,
            `id_cancion` INT NOT NULL,
            `fecha_cre` DATETIME DEFAULT NULL,
            `usuario_cre` INT DEFAULT NULL,
            `fecha_mod` DATETIME DEFAULT NULL,
            `usuario_mod` INT DEFAULT NULL,
            `activo` BOOLEAN NOT NULL DEFAULT TRUE,
            `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_favorito_usuario_cancion` (`id_usuario`, `id_cancion`),
            KEY `fk_favorito_usuario` (`id_usuario`),
            KEY `fk_favorito_cancion` (`id_cancion`),
            KEY `fk_favorito_u_cre` (`usuario_cre`),
            KEY `fk_favorito_u_mod` (`usuario_mod`),
            CONSTRAINT `fk_favorito_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT `fk_favorito_cancion` FOREIGN KEY (`id_cancion`) REFERENCES `cancion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT `fk_favorito_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
            CONSTRAINT `fk_favorito_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->exec($sql);
        self::$tableEnsured = true;
    }

    /**
     * @return int[]
     */
    public function findFavoriteSongIdsByUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT id_cancion
             FROM cancion_favorito
             WHERE id_usuario = :id_usuario
               AND activo = 1
               AND vigencia = 1'
        );
        $stmt->execute(['id_usuario' => $userId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function isFavorite(int $userId, int $songId): bool
    {
        if ($userId <= 0 || $songId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT 1
             FROM cancion_favorito
             WHERE id_usuario = :id_usuario
               AND id_cancion = :id_cancion
               AND activo = 1
               AND vigencia = 1
             LIMIT 1'
        );
        $stmt->execute([
            'id_usuario' => $userId,
            'id_cancion' => $songId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function toggle(int $userId, int $songId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id, activo, vigencia
             FROM cancion_favorito
             WHERE id_usuario = :id_usuario
               AND id_cancion = :id_cancion
             LIMIT 1'
        );
        $stmt->execute([
            'id_usuario' => $userId,
            'id_cancion' => $songId,
        ]);
        $existing = $stmt->fetch();

        if ($existing !== false) {
            $currentlyActive = (int) $existing['activo'] === 1 && (int) $existing['vigencia'] === 1;
            $nextState       = $currentlyActive ? 0 : 1;

            $upd = $this->db->prepare(
                'UPDATE cancion_favorito
                 SET activo      = :activo,
                     vigencia    = :vigencia,
                     fecha_mod   = NOW(),
                     usuario_mod = :usuario_mod
                 WHERE id = :id'
            );
            $upd->execute([
                'activo'      => $nextState,
                'vigencia'    => $nextState,
                'usuario_mod' => $userId,
                'id'          => (int) $existing['id'],
            ]);

            return $nextState === 1;
        }

        $ins = $this->db->prepare(
            'INSERT INTO cancion_favorito (
                id_usuario, id_cancion, fecha_cre, usuario_cre, activo, vigencia
             ) VALUES (
                :id_usuario, :id_cancion, NOW(), :usuario_cre, 1, 1
             )'
        );
        $ins->execute([
            'id_usuario'  => $userId,
            'id_cancion'  => $songId,
            'usuario_cre' => $userId,
        ]);

        return true;
    }
}

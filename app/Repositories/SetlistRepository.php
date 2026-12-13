<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Uuid;
use PDO;
use Throwable;

final class SetlistRepository
{
    private static bool $tablesEnsured = false;
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        self::ensureTables($this->db);
    }

    public static function ensureTables(?PDO $db = null): void
    {
        if (self::$tablesEnsured) {
            return;
        }

        $pdo = $db ?? Database::getConnection();

        try {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `lista_culto` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `uuid` CHAR(36) DEFAULT NULL,
                    `id_iglesia` INT DEFAULT NULL,
                    `nombre` VARCHAR(120) NOT NULL,
                    `fecha_culto` DATE DEFAULT NULL,
                    `notas` VARCHAR(255) DEFAULT NULL,
                    `fecha_cre` DATETIME DEFAULT NULL,
                    `usuario_cre` INT DEFAULT NULL,
                    `fecha_mod` DATETIME DEFAULT NULL,
                    `usuario_mod` INT DEFAULT NULL,
                    `activo` TINYINT(1) NOT NULL DEFAULT 1,
                    `vigencia` TINYINT(1) NOT NULL DEFAULT 1,
                    PRIMARY KEY (`id`),
                    KEY `idx_lista_culto_scope` (`id_iglesia`, `vigencia`, `activo`),
                    KEY `idx_lista_culto_fecha` (`fecha_culto`),
                    KEY `fk_lista_culto_u_cre` (`usuario_cre`),
                    KEY `fk_lista_culto_u_mod` (`usuario_mod`),
                    CONSTRAINT `fk_lista_culto_iglesia` FOREIGN KEY (`id_iglesia`) REFERENCES `iglesia` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                    CONSTRAINT `fk_lista_culto_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                    CONSTRAINT `fk_lista_culto_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );

            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `lista_culto_cancion` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `id_lista_culto` INT NOT NULL,
                    `id_cancion` INT NOT NULL,
                    `orden` INT NOT NULL DEFAULT 1,
                    `fecha_cre` DATETIME DEFAULT NULL,
                    `usuario_cre` INT DEFAULT NULL,
                    `activo` TINYINT(1) NOT NULL DEFAULT 1,
                    `vigencia` TINYINT(1) NOT NULL DEFAULT 1,
                    PRIMARY KEY (`id`),
                    KEY `idx_lcc_lista_orden` (`id_lista_culto`, `orden`),
                    KEY `fk_lcc_cancion` (`id_cancion`),
                    KEY `fk_lcc_u_cre` (`usuario_cre`),
                    CONSTRAINT `fk_lcc_lista` FOREIGN KEY (`id_lista_culto`) REFERENCES `lista_culto` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk_lcc_cancion` FOREIGN KEY (`id_cancion`) REFERENCES `cancion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT `fk_lcc_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );

            $colCheck = $pdo->query("SHOW COLUMNS FROM `lista_culto` LIKE 'share_token'");
            if ($colCheck && $colCheck->fetch() === false) {
                $pdo->exec('ALTER TABLE `lista_culto` ADD COLUMN `share_token` VARCHAR(48) DEFAULT NULL AFTER `notas`, ADD UNIQUE KEY `uq_lista_culto_share_token` (`share_token`)');
            }
        } catch (Throwable) {
        }

        self::$tablesEnsured = true;
    }

    /**
     * Lista todas las listas de culto vigentes del ámbito actual (iglesia o espacio personal).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAll(?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $sql = 'SELECT
                    lc.id,
                    lc.id_iglesia,
                    lc.nombre,
                    lc.fecha_culto,
                    lc.notas,
                    lc.share_token,
                    lc.fecha_cre,
                    lc.fecha_mod,
                    lc.usuario_cre,
                    u_cre.usuario AS creado_por_usuario,
                    TRIM(CONCAT_WS(" ", u_cre.nombres, u_cre.paterno)) AS creado_por_nombre,
                    COUNT(c.id) AS total_canciones
                FROM lista_culto lc
                LEFT JOIN usuario u_cre ON u_cre.id = lc.usuario_cre
                LEFT JOIN lista_culto_cancion lcc
                    ON lcc.id_lista_culto = lc.id
                   AND lcc.vigencia = 1
                   AND lcc.activo = 1
                LEFT JOIN cancion c
                    ON c.id = lcc.id_cancion
                   AND c.vigencia = 1
                   AND c.activo = 1
                   AND c.borrador = 0
                WHERE lc.vigencia = 1
                  AND lc.activo = 1';

        $params = [];
        if ($personalOwnerId !== null) {
            $sql .= ' AND lc.id_iglesia IS NULL AND lc.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND lc.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            return [];
        }

        $sql .= ' GROUP BY lc.id, lc.id_iglesia, lc.nombre, lc.fecha_culto, lc.notas, lc.share_token, lc.fecha_cre, lc.fecha_mod, lc.usuario_cre, u_cre.usuario, u_cre.nombres, u_cre.paterno
                  ORDER BY COALESCE(lc.fecha_culto, DATE(lc.fecha_cre)) DESC, lc.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id, ?int $churchId = null, ?int $personalOwnerId = null): ?array
    {
        $sql = 'SELECT
                    lc.id,
                    lc.id_iglesia,
                    lc.nombre,
                    lc.fecha_culto,
                    lc.notas,
                    lc.share_token,
                    lc.fecha_cre,
                    lc.fecha_mod,
                    lc.usuario_cre,
                    u_cre.usuario AS creado_por_usuario,
                    TRIM(CONCAT_WS(" ", u_cre.nombres, u_cre.paterno)) AS creado_por_nombre
                FROM lista_culto lc
                LEFT JOIN usuario u_cre ON u_cre.id = lc.usuario_cre
                WHERE lc.id = :id
                  AND lc.vigencia = 1
                  AND lc.activo = 1';

        $params = ['id' => $id];
        if ($personalOwnerId !== null) {
            $sql .= ' AND lc.id_iglesia IS NULL AND lc.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND lc.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            return null;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Retorna las canciones activas de una lista de culto en su orden exacto.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findSongsBySetlistId(
        int $setlistId,
        ?int $viewerUserId = null,
        bool $isAdmin = false,
        ?int $churchId = null,
        ?int $personalOwnerId = null
    ): array {
        $params = ['setlist_id' => $setlistId];
        $where  = [
            'lcc.id_lista_culto = :setlist_id',
            'lcc.vigencia = 1',
            'lcc.activo = 1',
            'c.vigencia = 1',
            'c.activo = 1',
            'c.borrador = 0',
        ];

        if ($personalOwnerId !== null) {
            $where[]                     = 'c.id_iglesia IS NULL AND c.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $where[]             = 'c.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            return [];
        }

        if (!$isAdmin && $personalOwnerId === null) {
            if ($viewerUserId !== null && $viewerUserId > 0) {
                $where[]             = '(c.visible = 1 OR c.usuario_cre = :viewer_id)';
                $params['viewer_id'] = $viewerUserId;
            } else {
                $where[] = 'c.visible = 1';
            }
        }

        $whereSql = implode(' AND ', $where);
        $sql      = "SELECT
                         c.id,
                         c.codigo,
                         c.titulo,
                         t.nombre AS tono,
                         tc.nombre AS tipo_nombre,
                         c.pagina,
                         c.numero,
                         lcc.orden
                     FROM lista_culto_cancion lcc
                     INNER JOIN cancion c ON c.id = lcc.id_cancion
                     INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                     LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                     WHERE {$whereSql}
                     ORDER BY lcc.orden ASC, lcc.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param int[] $songIds
     */
    public function create(
        string $nombre,
        ?string $fechaCulto,
        ?string $notas,
        array $songIds,
        int $userId,
        ?int $churchId
    ): int {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO lista_culto (uuid, id_iglesia, nombre, fecha_culto, notas, fecha_cre, usuario_cre, activo, vigencia)
                 VALUES (:uuid, :id_iglesia, :nombre, :fecha_culto, :notas, NOW(), :usuario_cre, 1, 1)'
            );
            $stmt->execute([
                'uuid'        => Uuid::v4(),
                'id_iglesia'  => ($churchId !== null && $churchId > 0) ? $churchId : null,
                'nombre'      => $nombre,
                'fecha_culto' => $fechaCulto,
                'notas'       => $notas,
                'usuario_cre' => $userId,
            ]);

            $setlistId = (int) $this->db->lastInsertId();
            $this->replaceSongs($setlistId, $songIds, $userId);

            $this->db->commit();
            return $setlistId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @param int[] $songIds
     */
    public function update(
        int $id,
        string $nombre,
        ?string $fechaCulto,
        ?string $notas,
        array $songIds,
        int $userId,
        ?int $churchId,
        ?int $personalOwnerId
    ): void {
        $this->db->beginTransaction();

        try {
            $sql = 'UPDATE lista_culto
                    SET nombre = :nombre,
                        fecha_culto = :fecha_culto,
                        notas = :notas,
                        fecha_mod = NOW(),
                        usuario_mod = :usuario_mod
                    WHERE id = :id
                      AND vigencia = 1
                      AND activo = 1';

            $params = [
                'nombre'      => $nombre,
                'fecha_culto' => $fechaCulto,
                'notas'       => $notas,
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

            $this->replaceSongs($id, $songIds, $userId);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function softDelete(int $id, int $userId, ?int $churchId, ?int $personalOwnerId): void
    {
        $sql = 'UPDATE lista_culto
                SET activo = 0,
                    vigencia = 0,
                    fecha_mod = NOW(),
                    usuario_mod = :usuario_mod
                WHERE id = :id
                  AND vigencia = 1';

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

    public function updateShareToken(int $id, ?string $token, int $userId, ?int $churchId, ?int $personalOwnerId): void
    {
        $sql = 'UPDATE lista_culto
                SET share_token = :share_token,
                    fecha_mod = NOW(),
                    usuario_mod = :usuario_mod
                WHERE id = :id
                  AND vigencia = 1
                  AND activo = 1';

        $params = [
            'share_token' => $token,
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

    public function findByShareToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT
                lc.id,
                lc.id_iglesia,
                lc.nombre,
                lc.fecha_culto,
                lc.notas,
                lc.share_token,
                lc.fecha_cre,
                ig.nombre AS iglesia_nombre
             FROM lista_culto lc
             LEFT JOIN iglesia ig ON ig.id = lc.id_iglesia
             WHERE lc.share_token = :token
               AND lc.vigencia = 1
               AND lc.activo = 1
             LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Retorna canciones completas (con letra, audio y video) para vista pública de ensayo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findPublicSongsBySetlistId(int $setlistId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                c.id,
                c.codigo,
                c.titulo,
                c.letra,
                c.audio_path,
                c.video_url,
                c.pagina,
                c.numero,
                t.nombre AS tono,
                tc.nombre AS tipo_nombre,
                lcc.orden
             FROM lista_culto_cancion lcc
             INNER JOIN cancion c ON c.id = lcc.id_cancion
             INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
             LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
             WHERE lcc.id_lista_culto = :setlist_id
               AND lcc.vigencia = 1
               AND lcc.activo = 1
               AND c.vigencia = 1
               AND c.activo = 1
               AND c.borrador = 0
             ORDER BY lcc.orden ASC, lcc.id ASC'
        );
        $stmt->execute(['setlist_id' => $setlistId]);
        return $stmt->fetchAll();
    }

    /**
     * @param int[] $songIds
     */
    private function replaceSongs(int $setlistId, array $songIds, int $userId): void
    {
        $del = $this->db->prepare('DELETE FROM lista_culto_cancion WHERE id_lista_culto = :id');
        $del->execute(['id' => $setlistId]);

        if (empty($songIds)) {
            return;
        }

        $ins = $this->db->prepare(
            'INSERT INTO lista_culto_cancion (id_lista_culto, id_cancion, orden, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:id_lista_culto, :id_cancion, :orden, NOW(), :usuario_cre, 1, 1)'
        );

        $order = 1;
        foreach ($songIds as $songId) {
            $sid = (int) $songId;
            if ($sid <= 0) {
                continue;
            }
            $ins->execute([
                'id_lista_culto' => $setlistId,
                'id_cancion'     => $sid,
                'orden'          => $order++,
                'usuario_cre'    => $userId,
            ]);
        }
    }
}

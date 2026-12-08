<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class SongRepository
{
    private static bool $mixColumnsEnsured    = false;
    private static bool $statusColumnsEnsured = false;
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->ensureMixColumns();
        self::ensureStatusColumns($this->db);
        TagRepository::ensureTables($this->db);
    }

    public static function ensureStatusColumns(PDO $db): void
    {
        if (self::$statusColumnsEnsured) {
            return;
        }

        try {
            $hasBorrador = $db->query("SHOW COLUMNS FROM cancion LIKE 'borrador'")->fetch();
            if ($hasBorrador === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `borrador` TINYINT(1) NOT NULL DEFAULT 0 AFTER `eliminable`');
            }
            $hasVisible = $db->query("SHOW COLUMNS FROM cancion LIKE 'visible'")->fetch();
            if ($hasVisible === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `visible` TINYINT(1) NOT NULL DEFAULT 1 AFTER `borrador`');
            }
        } catch (Throwable) {
            // Continuar sin interrumpir si ya existen o la tabla aún no fue migrada
        }

        self::$statusColumnsEnsured = true;
    }

    private function ensureMixColumns(): void
    {
        if (self::$mixColumnsEnsured) {
            return;
        }

        try {
            $col = $this->db->query("SHOW COLUMNS FROM cancion_mix LIKE 'contenido_custom'")->fetch();
            if ($col === false) {
                $this->db->exec(
                    'ALTER TABLE `cancion_mix`
                     MODIFY COLUMN `id_cancion` INT DEFAULT NULL,
                     ADD COLUMN `titulo_custom` VARCHAR(200) DEFAULT NULL AFTER `id_cancion`,
                     ADD COLUMN `contenido_custom` TEXT DEFAULT NULL AFTER `titulo_custom`'
                );
            }
        } catch (Throwable) {
            // Si la tabla aún no existe o ya tiene la estructura, continuar sin interrumpir
        }

        self::$mixColumnsEnsured = true;
    }

    public function findAllActive(?int $viewerUserId = null, bool $isAdmin = false): array
    {
        $visibilitySql = '';
        $params        = [];
        if (!$isAdmin) {
            if ($viewerUserId !== null && $viewerUserId > 0) {
                $visibilitySql       = ' AND (c.visible = 1 OR c.usuario_cre = :viewer_id)';
                $params['viewer_id'] = $viewerUserId;
            } else {
                $visibilitySql = ' AND c.visible = 1';
            }
        }

        $sql = 'SELECT 
                    c.id,
                    c.codigo,
                    c.titulo,
                    c.id_tono,
                    t.nombre AS tono,
                    c.pagina,
                    c.numero,
                    c.version,
                    c.usuario_cre,
                    c.editable,
                    c.eliminable,
                    c.borrador,
                    c.visible,
                    tc.nombre AS tipo_nombre,
                    GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores,
                    GROUP_CONCAT(DISTINCT tg.nombre ORDER BY tg.nombre SEPARATOR ", ") AS tags,
                    GROUP_CONCAT(DISTINCT CONCAT(tg.nombre, "::", COALESCE(NULLIF(tg.color, ""), "primary")) ORDER BY tg.nombre SEPARATOR "||") AS tags_meta
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                LEFT JOIN cancion_tag ct ON ct.id_cancion = c.id AND ct.vigencia = 1 AND ct.activo = 1
                LEFT JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
                WHERE c.vigencia = 1
                  AND c.activo = 1
                  AND c.borrador = 0' . $visibilitySql . '
                GROUP BY c.id
                ORDER BY c.titulo ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findAllDrafts(?int $viewerUserId = null, bool $isAdmin = false): array
    {
        $ownerSql = '';
        $params   = [];
        if (!$isAdmin) {
            if ($viewerUserId === null || $viewerUserId <= 0) {
                return [];
            }
            $ownerSql            = ' AND c.usuario_cre = :viewer_id';
            $params['viewer_id'] = $viewerUserId;
        }

        $sql = 'SELECT 
                    c.id,
                    c.codigo,
                    c.titulo,
                    c.id_tono,
                    t.nombre AS tono,
                    c.pagina,
                    c.numero,
                    c.version,
                    c.usuario_cre,
                    u_cre.usuario AS creado_por_usuario,
                    TRIM(CONCAT_WS(" ", u_cre.nombres, u_cre.paterno)) AS creado_por_nombre,
                    c.fecha_cre,
                    c.fecha_mod,
                    c.editable,
                    c.eliminable,
                    c.borrador,
                    c.visible,
                    tc.nombre AS tipo_nombre,
                    GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores,
                    GROUP_CONCAT(DISTINCT tg.nombre ORDER BY tg.nombre SEPARATOR ", ") AS tags,
                    GROUP_CONCAT(DISTINCT CONCAT(tg.nombre, "::", COALESCE(NULLIF(tg.color, ""), "primary")) ORDER BY tg.nombre SEPARATOR "||") AS tags_meta
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN usuario u_cre ON u_cre.id = c.usuario_cre
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                LEFT JOIN cancion_tag ct ON ct.id_cancion = c.id AND ct.vigencia = 1 AND ct.activo = 1
                LEFT JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
                WHERE c.vigencia = 1
                  AND c.activo = 1
                  AND c.borrador = 1' . $ownerSql . '
                GROUP BY c.id
                ORDER BY COALESCE(c.fecha_mod, c.fecha_cre) DESC, c.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countDrafts(?int $viewerUserId = null, bool $isAdmin = false): int
    {
        if ($isAdmin) {
            return (int) $this->db->query(
                'SELECT COUNT(*) FROM cancion WHERE vigencia = 1 AND activo = 1 AND borrador = 1'
            )->fetchColumn();
        }
        if ($viewerUserId === null || $viewerUserId <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM cancion WHERE vigencia = 1 AND activo = 1 AND borrador = 1 AND usuario_cre = :viewer_id'
        );
        $stmt->execute(['viewer_id' => $viewerUserId]);
        return (int) $stmt->fetchColumn();
    }

    public function findAllDeleted(): array
    {
        $sql = 'SELECT 
                    c.id,
                    c.codigo,
                    c.titulo,
                    c.id_tono,
                    t.nombre AS tono,
                    c.pagina,
                    c.numero,
                    c.version,
                    c.usuario_cre,
                    c.fecha_mod,
                    c.editable,
                    c.eliminable,
                    c.borrador,
                    c.visible,
                    tc.nombre AS tipo_nombre,
                    GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores,
                    GROUP_CONCAT(DISTINCT tg.nombre ORDER BY tg.nombre SEPARATOR ", ") AS tags,
                    GROUP_CONCAT(DISTINCT CONCAT(tg.nombre, "::", COALESCE(NULLIF(tg.color, ""), "primary")) ORDER BY tg.nombre SEPARATOR "||") AS tags_meta
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                LEFT JOIN cancion_tag ct ON ct.id_cancion = c.id AND ct.vigencia = 1 AND ct.activo = 1
                LEFT JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
                WHERE c.vigencia = 0
                   OR c.activo = 0
                GROUP BY c.id
                ORDER BY c.fecha_mod DESC, c.titulo ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function countDeleted(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM cancion WHERE vigencia = 0 OR activo = 0'
        )->fetchColumn();
    }

    public function findById(int $id, bool $includeDeleted = false): ?array
    {
        $whereClause = $includeDeleted ? 'WHERE c.id = :id' : 'WHERE c.id = :id AND c.vigencia = 1';
        $sql = "SELECT c.*,
                       tc.nombre AS tipo_nombre,
                       t.nombre AS tono,
                       u_cre.usuario AS creado_por_usuario,
                       TRIM(CONCAT_WS(' ', u_cre.nombres, u_cre.paterno)) AS creado_por_nombre,
                       u_mod.usuario AS modificado_por_usuario,
                       TRIM(CONCAT_WS(' ', u_mod.nombres, u_mod.paterno)) AS modificado_por_nombre
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN usuario u_cre ON u_cre.id = c.usuario_cre
                LEFT JOIN usuario u_mod ON u_mod.id = c.usuario_mod
                {$whereClause}
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' =>$id]);
        $song =$stmt->fetch();

        if ($song === false) {
            return null;
        }

        // Obtener IDs de autores asociados vigentes
        $stmtAuthors = $this->db->prepare(
            'SELECT id_autor FROM autor_cancion WHERE id_cancion = :id AND vigencia = 1'
        );
        $stmtAuthors->execute(['id' => $id]);
        $song['author_ids'] = array_map('intval', $stmtAuthors->fetchAll(PDO::FETCH_COLUMN));

        // Obtener tags/tópicos asociados vigentes (IDs y detalle con nombre y color)
        $stmtTags = $this->db->prepare(
            'SELECT tg.id, tg.nombre, tg.color
             FROM cancion_tag ct
             INNER JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
             WHERE ct.id_cancion = :id AND ct.vigencia = 1 AND ct.activo = 1
             ORDER BY tg.nombre ASC'
        );
        $stmtTags->execute(['id' => $id]);
        $songTags          = $stmtTags->fetchAll();
        $song['tags']      = $songTags;
        $song['tag_ids']   = array_map(static fn(array $t): int => (int) $t['id'], $songTags);

        $song['mix_children'] = $this->findMixChildren($id);

        return $song;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM cancion WHERE codigo = :codigo AND vigencia = 1';
        $params = ['codigo' =>$code];

        if ($excludeId !== null) {$sql .= ' AND id != :id';
            $params['id'] =$excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function getActiveTypes(): array
    {
        $sql = 'SELECT id, nombre FROM tipo_cancion WHERE activo = 1 AND vigencia = 1 ORDER BY nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getTypeNameById(int $typeId): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT nombre FROM tipo_cancion WHERE id = :id AND activo = 1 AND vigencia = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $typeId]);
        $name = $stmt->fetchColumn();

        return $name !== false ? (string) $name : null;
    }

    public function generateNextCode(string $prefixLetter): string
    {
        $letter = strtoupper(substr($prefixLetter, 0, 1));
        if (!preg_match('/^[A-Z]$/', $letter)) {
            $letter = 'X';
        }

        $sql = "SELECT MAX(CAST(SUBSTRING(codigo, 2) AS UNSIGNED))
                FROM cancion
                WHERE UPPER(LEFT(codigo, 1)) = :letter
                  AND SUBSTRING(codigo, 2) REGEXP '^[0-9]+$'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['letter' => $letter]);
        $nextNumber = (int) $stmt->fetchColumn() + 1;

        return $letter . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function getNextNumbersByLetter(): array
    {
        $sql = "SELECT UPPER(LEFT(codigo, 1)) AS letra,
                       MAX(CAST(SUBSTRING(codigo, 2) AS UNSIGNED)) AS max_num
                FROM cancion
                WHERE SUBSTRING(codigo, 2) REGEXP '^[0-9]+$'
                GROUP BY UPPER(LEFT(codigo, 1))";

        $rows = $this->db->query($sql)->fetchAll();
        $map  = [];
        foreach ($rows as $row) {
            $map[(string) $row['letra']] = (int) $row['max_num'] + 1;
        }

        return $map;
    }

    public function getActiveAuthors(): array
    {
        $sql = 'SELECT id, nombre FROM autor WHERE activo = 1 AND vigencia = 1 ORDER BY nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getActiveTags(): array
    {
        $sql = 'SELECT id, nombre, color FROM tag WHERE activo = 1 AND vigencia = 1 ORDER BY nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getActiveTones(): array
    {
        $sql = 'SELECT id, nombre FROM tono WHERE activo = 1 AND vigencia = 1 ORDER BY orden ASC, nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function create(array $data, array $authorIds, array $mixSongIds, int $userId, array $tagIds = []): int
    {
        $this->db->beginTransaction();

        try {
            $sql = 'INSERT INTO cancion (
                        id_tipo_cancion, id_tono, codigo, titulo, pagina, numero,
                        obs, contenido, version, fecha_cre, usuario_cre,
                        activo, vigencia, editable, eliminable, borrador, visible
                    ) VALUES (
                        :id_tipo_cancion, :id_tono, :codigo, :titulo, :pagina, :numero,
                        :obs, :contenido, 1, CURDATE(), :usuario_cre,
                        1, 1, :editable, :eliminable, :borrador, :visible
                    )';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'id_tipo_cancion' => $data['id_tipo_cancion'],
                'id_tono'         => $data['id_tono'],
                'codigo'          => $data['codigo'],
                'titulo'          => $data['titulo'],
                'pagina'          => $data['pagina'],
                'numero'          => $data['numero'],
                'obs'             => $data['obs'],
                'contenido'       => $data['contenido'],
                'usuario_cre'     => $userId,
                'editable'        => $data['editable'],
                'eliminable'      => $data['eliminable'],
                'borrador'        => (int) ($data['borrador'] ?? 0),
                'visible'         => (int) ($data['visible'] ?? 1),
            ]);

            $songId = (int) $this->db->lastInsertId();
            $this->syncAuthors($songId, $authorIds, $userId);
            $this->syncTags($songId, $tagIds, $userId);
            $this->syncMixChildren($songId, $mixSongIds, $userId);

            $this->db->commit();
            return $songId;

        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $songId, array $data, array $authorIds, array $mixSongIds, int $userId, array $tagIds = []): void
    {
        $this->db->beginTransaction();

        try {
            $sql = 'UPDATE cancion
                    SET id_tipo_cancion = :id_tipo_cancion,
                        id_tono         = :id_tono,
                        codigo          = :codigo,
                        titulo          = :titulo,
                        pagina          = :pagina,
                        numero          = :numero,
                        obs             = :obs,
                        contenido       = :contenido,
                        version         = version + 1,
                        fecha_mod       = CURDATE(),
                        usuario_mod     = :usuario_mod,
                        editable        = :editable,
                        eliminable      = :eliminable,
                        borrador        = :borrador,
                        visible         = :visible
                    WHERE id = :id AND vigencia = 1';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'id_tipo_cancion' => $data['id_tipo_cancion'],
                'id_tono'         => $data['id_tono'],
                'codigo'          => $data['codigo'],
                'titulo'          => $data['titulo'],
                'pagina'          => $data['pagina'],
                'numero'          => $data['numero'],
                'obs'             => $data['obs'],
                'contenido'       => $data['contenido'],
                'usuario_mod'     => $userId,
                'editable'        => $data['editable'],
                'eliminable'      => $data['eliminable'],
                'borrador'        => (int) ($data['borrador'] ?? 0),
                'visible'         => (int) ($data['visible'] ?? 1),
                'id'              => $songId,
            ]);

            $this->syncAuthors($songId, $authorIds, $userId);
            $this->syncTags($songId, $tagIds, $userId);
            $this->syncMixChildren($songId, $mixSongIds, $userId);

            $this->db->commit();

        } catch (Throwable $e) {$this->db->rollBack();
            throw $e;
        }
    }

    public function softDelete(int $songId, int$userId): void
    {
        $sql = 'UPDATE cancion
                SET activo = 0,
                    vigencia = 0,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt =$this->db->prepare($sql);$stmt->execute([
            'usuario_mod' => $userId,
            'id'          => $songId,
        ]);
    }

    public function restore(int $songId, int $userId): void
    {
        $sql = 'UPDATE cancion
                SET activo = 1,
                    vigencia = 1,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_mod' => $userId,
            'id'          => $songId,
        ]);
    }

    public function incrementViews(int $songId): void
    {
        try {
            $stmt = $this->db->prepare(
                'UPDATE cancion SET vistas = vistas + 1 WHERE id = :id AND vigencia = 1'
            );
            $stmt->execute(['id' => $songId]);
        } catch (Throwable) {
            // Si la columna vistas aún no existe en una BD previa, no interrumpir la proyección
        }
    }

    public function searchBySlideContent(string $query, ?int $viewerUserId = null, bool $isAdmin = false): array
    {
        $like   = '%' . $query . '%';
        $params = ['term' => $like];

        $visDirect = '';
        $visMix    = '';
        if (!$isAdmin) {
            if ($viewerUserId !== null && $viewerUserId > 0) {
                $visDirect           = ' AND (c.visible = 1 OR c.usuario_cre = :viewer_id)';
                $visMix              = ' AND (mix_song.visible = 1 OR mix_song.usuario_cre = :viewer_id)';
                $params['viewer_id'] = $viewerUserId;
            } else {
                $visDirect = ' AND c.visible = 1';
                $visMix    = ' AND mix_song.visible = 1';
            }
        }

        // Canciones individuales cuyo contenido coincide (insensible a tildes; excluye borradores)
        $sqlDirect = 'SELECT c.id, c.contenido
                      FROM cancion c
                      WHERE c.vigencia = 1
                        AND c.activo = 1
                        AND c.borrador = 0' . $visDirect . '
                        AND c.contenido COLLATE utf8mb4_unicode_ci LIKE :term';

        $stmt = $this->db->prepare($sqlDirect);
        $stmt->execute($params);
        $results = [];

        foreach ($stmt->fetchAll() as $row) {
            $results[(int) $row['id']] = (string) ($row['contenido'] ?? '');
        }

        // Mixes que contengan alguna canción hija (existente o personalizada) cuya letra coincida
        $sqlMix = 'SELECT DISTINCT cm.id_cancion_mix AS mix_id,
                          COALESCE(NULLIF(cm.contenido_custom, ""), child.contenido, "") AS contenido
                   FROM cancion_mix cm
                   INNER JOIN cancion mix_song ON mix_song.id = cm.id_cancion_mix AND mix_song.vigencia = 1 AND mix_song.activo = 1 AND mix_song.borrador = 0' . $visMix . '
                   LEFT JOIN cancion child ON child.id = cm.id_cancion AND child.vigencia = 1 AND child.activo = 1
                   WHERE cm.vigencia = 1
                     AND cm.activo = 1
                     AND (cm.id_cancion IS NULL OR child.id IS NOT NULL)
                     AND COALESCE(NULLIF(cm.contenido_custom, ""), child.contenido, "") COLLATE utf8mb4_unicode_ci LIKE :term';

        $stmtMix = $this->db->prepare($sqlMix);
        $stmtMix->execute($params);
        foreach ($stmtMix->fetchAll() as $row) {
            $mixId = (int) $row['mix_id'];
            if (!isset($results[$mixId])) {
                $results[$mixId] = (string) ($row['contenido'] ?? '');
            }
        }

        return $results;
    }

    private function syncAuthors(int $songId, array $authorIds, int $userId): void
    {
        // Dar de baja lógica las asociaciones previas
        $stmtClear = $this->db->prepare('UPDATE autor_cancion SET activo = 0, vigencia = 0, fecha_mod = CURDATE(), usuario_mod = :u WHERE id_cancion = :id AND vigencia = 1');
        $stmtClear->execute(['u' => $userId, 'id' => $songId]);

        if (empty($authorIds)) {
            return;
        }

        $stmtInsert = $this->db->prepare(
            'INSERT INTO autor_cancion (id_cancion, id_autor, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:id_cancion, :id_autor, CURDATE(), :usuario_cre, 1, 1)'
        );

        foreach (array_unique($authorIds) as $authorId) {
            $authorId = (int) $authorId;
            if ($authorId > 0) {
                $stmtInsert->execute([
                    'id_cancion'  => $songId,
                    'id_autor'    => $authorId,
                    'usuario_cre' => $userId,
                ]);
            }
        }
    }

    private function syncTags(int $songId, array $tagIds, int $userId): void
    {
        $stmtClear = $this->db->prepare('UPDATE cancion_tag SET activo = 0, vigencia = 0, fecha_mod = CURDATE(), usuario_mod = :u WHERE id_cancion = :id AND vigencia = 1');
        $stmtClear->execute(['u' => $userId, 'id' => $songId]);

        if (empty($tagIds)) {
            return;
        }

        $stmtInsert = $this->db->prepare(
            'INSERT INTO cancion_tag (id_cancion, id_tag, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:id_cancion, :id_tag, CURDATE(), :usuario_cre, 1, 1)'
        );

        foreach (array_unique($tagIds) as $tagId) {
            $tagId = (int) $tagId;
            if ($tagId > 0) {
                $stmtInsert->execute([
                    'id_cancion'  => $songId,
                    'id_tag'      => $tagId,
                    'usuario_cre' => $userId,
                ]);
            }
        }
    }

    public function findMixChildren(int $mixSongId): array
    {
        $sql = 'SELECT 
                    cm.id AS mix_item_id,
                    cm.id_cancion,
                    COALESCE(c.id, 0) AS id,
                    COALESCE(c.codigo, "") AS codigo,
                    COALESCE(NULLIF(TRIM(cm.titulo_custom), ""), c.titulo, "") AS titulo,
                    t.nombre AS tono,
                    COALESCE(NULLIF(cm.contenido_custom, ""), c.contenido, "") AS contenido,
                    cm.orden,
                    GROUP_CONCAT(a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores
                FROM cancion_mix cm
                LEFT JOIN cancion c ON c.id = cm.id_cancion AND c.vigencia = 1 AND c.activo = 1
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                WHERE cm.id_cancion_mix = :mix_id
                  AND cm.vigencia = 1
                  AND cm.activo = 1
                  AND (cm.id_cancion IS NULL OR c.id IS NOT NULL)
                GROUP BY cm.id, cm.id_cancion, cm.titulo_custom, cm.contenido_custom, cm.orden, c.id, c.codigo, c.titulo, c.contenido, t.nombre
                ORDER BY cm.orden ASC, cm.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['mix_id' => $mixSongId]);

        return $stmt->fetchAll();
    }

    public function getAvailableSongsForMix(?int $excludeSongId = null, ?int $viewerUserId = null, bool $isAdmin = false): array
    {
        $sql = "SELECT c.id,
                       c.codigo,
                       c.titulo,
                       t.nombre AS tono,
                       tc.nombre AS tipo_nombre,
                       GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ', ') AS autores,
                       GROUP_CONCAT(DISTINCT tg.nombre ORDER BY tg.nombre SEPARATOR '||') AS tags_list
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                LEFT JOIN cancion_tag ct ON ct.id_cancion = c.id AND ct.vigencia = 1 AND ct.activo = 1
                LEFT JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
                WHERE c.vigencia = 1
                  AND c.activo = 1
                  AND c.borrador = 0
                  AND LOWER(tc.nombre) != 'mix'";

        $params = [];
        if (!$isAdmin) {
            if ($viewerUserId !== null && $viewerUserId > 0) {
                $sql .= ' AND (c.visible = 1 OR c.usuario_cre = :viewer_id)';
                $params['viewer_id'] = $viewerUserId;
            } else {
                $sql .= ' AND c.visible = 1';
            }
        }
        if ($excludeSongId !== null) {
            $sql .= ' AND c.id != :exclude_id';
            $params['exclude_id'] = $excludeSongId;
        }

        $sql .= ' GROUP BY c.id ORDER BY c.titulo ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function syncMixChildren(int $mixSongId, array $mixItems, int $userId): void
    {
        // Baja lógica de las asociaciones anteriores
        $stmtClear = $this->db->prepare(
            'UPDATE cancion_mix
            SET activo = 0, vigencia = 0, fecha_mod = CURDATE(), usuario_mod = :u
            WHERE id_cancion_mix = :mix_id AND vigencia = 1'
        );
        $stmtClear->execute(['u' => $userId, 'mix_id' => $mixSongId]);

        if (empty($mixItems)) {
            return;
        }

        $stmtInsert = $this->db->prepare(
            'INSERT INTO cancion_mix (
                id_cancion_mix, id_cancion, titulo_custom, contenido_custom, orden, fecha_cre, usuario_cre, activo, vigencia
            ) VALUES (
                :id_cancion_mix, :id_cancion, :titulo_custom, :contenido_custom, :orden, CURDATE(), :usuario_cre, 1, 1
            )'
        );

        $order = 1;
        foreach ($mixItems as $item) {
            // Compatibilidad si viene un entero simple o un arreglo estructurado
            if (is_array($item)) {
                $childId       = isset($item['id_cancion']) && (int) $item['id_cancion'] > 0 ? (int) $item['id_cancion'] : null;
                $tituloCustom  = isset($item['titulo_custom']) && trim((string) $item['titulo_custom']) !== '' ? trim((string) $item['titulo_custom']) : null;
                $contentCustom = isset($item['contenido_custom']) && trim((string) $item['contenido_custom']) !== '' ? (string) $item['contenido_custom'] : null;
            } else {
                $childId       = (int) $item > 0 ? (int) $item : null;
                $tituloCustom  = null;
                $contentCustom = null;
            }

            // Evitar que un mix se contenga a sí mismo o guardar entradas completamente vacías
            if ($childId !== null && $childId === $mixSongId) {
                continue;
            }
            if ($childId === null && ($tituloCustom === null || $contentCustom === null)) {
                continue;
            }

            $stmtInsert->execute([
                'id_cancion_mix'   => $mixSongId,
                'id_cancion'       => $childId,
                'titulo_custom'    => $tituloCustom,
                'contenido_custom' => $contentCustom,
                'orden'            => $order++,
                'usuario_cre'      => $userId,
            ]);
        }
    }

}

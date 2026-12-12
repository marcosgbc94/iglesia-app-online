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
            $hasVideoUrl = $db->query("SHOW COLUMNS FROM cancion LIKE 'video_url'")->fetch();
            if ($hasVideoUrl === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `video_url` VARCHAR(500) DEFAULT NULL AFTER `obs`');
            }
            $hasAudioPath = $db->query("SHOW COLUMNS FROM cancion LIKE 'audio_path'")->fetch();
            if ($hasAudioPath === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `audio_path` VARCHAR(255) DEFAULT NULL AFTER `video_url`');
            }
            $hasAudioSize = $db->query("SHOW COLUMNS FROM cancion LIKE 'audio_size'")->fetch();
            if ($hasAudioSize === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `audio_size` INT UNSIGNED DEFAULT NULL AFTER `audio_path`');
            }
            $hasAudioSha = $db->query("SHOW COLUMNS FROM cancion LIKE 'audio_sha256'")->fetch();
            if ($hasAudioSha === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `audio_sha256` CHAR(64) DEFAULT NULL AFTER `audio_size`');
            }
            $hasPublicDomain = $db->query("SHOW COLUMNS FROM cancion LIKE 'dominio_publico'")->fetch();
            if ($hasPublicDomain === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `dominio_publico` TINYINT(1) NOT NULL DEFAULT 0 AFTER `visible`');
            }
            $hasCopyright = $db->query("SHOW COLUMNS FROM cancion LIKE 'copyright'")->fetch();
            if ($hasCopyright === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `copyright` VARCHAR(255) DEFAULT NULL AFTER `dominio_publico`');
            }
            $hasCcliSong = $db->query("SHOW COLUMNS FROM cancion LIKE 'ccli_cancion'")->fetch();
            if ($hasCcliSong === false) {
                $db->exec('ALTER TABLE `cancion` ADD COLUMN `ccli_cancion` VARCHAR(32) DEFAULT NULL AFTER `copyright`');
            }
        } catch (Throwable) {
        }

        self::$statusColumnsEnsured = true;
    }

    public function updateAudioMetadata(
        int $songId,
        ?string $audioPath,
        ?int $audioSize,
        ?string $audioSha256,
        int $userId
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE cancion
             SET audio_path   = :audio_path,
                 audio_size   = :audio_size,
                 audio_sha256 = :audio_sha256,
                 version      = version + 1,
                 fecha_mod    = NOW(),
                 usuario_mod  = :usuario_mod
             WHERE id = :id AND vigencia = 1'
        );
        $stmt->execute([
            'audio_path'   => ($audioPath !== null && $audioPath !== '') ? $audioPath : null,
            'audio_size'   => ($audioSize !== null && $audioSize > 0) ? $audioSize : null,
            'audio_sha256' => ($audioSha256 !== null && $audioSha256 !== '') ? $audioSha256 : null,
            'usuario_mod'  => $userId,
            'id'           => $songId,
        ]);
    }

    public function findByIdAnyScope(int $songId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*,
                    ig.nombre AS iglesia_nombre,
                    u_cre.usuario AS creado_por_usuario
             FROM cancion c
             LEFT JOIN iglesia ig ON ig.id = c.id_iglesia
             LEFT JOIN usuario u_cre ON u_cre.id = c.usuario_cre
             WHERE c.id = :id AND c.vigencia = 1
             LIMIT 1'
        );
        $stmt->execute(['id' => $songId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Lista canciones vigentes que tienen audio asociado según ámbito.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listSongsWithAudio(
        ?int $churchId = null,
        ?int $personalOwnerId = null,
        bool $allPersonal = false,
        bool $allScopes = false
    ): array {
        $where  = "c.vigencia = 1 AND c.audio_path IS NOT NULL AND c.audio_path != ''";
        $params = [];

        if ($allScopes) {
            // Sin filtro de ámbito (Super Admin vista Global)
        } elseif ($allPersonal) {
            $where .= ' AND c.id_iglesia IS NULL';
        } elseif ($personalOwnerId !== null && $personalOwnerId > 0) {
            $where .= ' AND c.id_iglesia IS NULL AND c.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null && $churchId > 0) {
            $where .= ' AND c.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            return [];
        }

        $sql = "SELECT c.id,
                       c.id_iglesia,
                       ig.nombre AS iglesia_nombre,
                       c.codigo,
                       c.titulo,
                       c.borrador,
                       c.usuario_cre,
                       u_cre.usuario AS creado_por_usuario,
                       c.audio_path,
                       c.audio_size,
                       c.audio_sha256,
                       c.fecha_cre,
                       c.fecha_mod
                FROM cancion c
                LEFT JOIN iglesia ig ON ig.id = c.id_iglesia
                LEFT JOIN usuario u_cre ON u_cre.id = c.usuario_cre
                WHERE {$where}
                ORDER BY COALESCE(c.audio_size, 0) DESC, c.titulo ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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
        }

        self::$mixColumnsEnsured = true;
    }

    public function findAllActive(?int $viewerUserId = null, bool $isAdmin = false, ?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $visibilitySql = '';
        $params        = [];
        if (!$isAdmin && $personalOwnerId === null) {
            if ($viewerUserId !== null && $viewerUserId > 0) {
                $visibilitySql       = ' AND (c.visible = 1 OR c.usuario_cre = :viewer_id)';
                $params['viewer_id'] = $viewerUserId;
            } else {
                $visibilitySql = ' AND c.visible = 1';
            }
        }

        $churchSql = '';
        if ($personalOwnerId !== null) {
            $churchSql                   = ' AND c.id_iglesia IS NULL AND c.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $churchSql           = ' AND c.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $churchSql = ' AND c.id_iglesia IS NOT NULL';
        }

        $sql = 'SELECT 
                    c.id,
                    c.id_iglesia,
                    ig.nombre AS iglesia_nombre,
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
                    c.dominio_publico,
                    c.copyright,
                    c.ccli_cancion,
                    c.id_idioma,
                    COALESCE(idm.nombre, "Español") AS idioma_nombre,
                    tc.nombre AS tipo_nombre,
                    GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores,
                    GROUP_CONCAT(DISTINCT tg.nombre ORDER BY tg.nombre SEPARATOR ", ") AS tags,
                    GROUP_CONCAT(DISTINCT CONCAT(tg.nombre, "::", COALESCE(NULLIF(tg.color, ""), "primary")) ORDER BY tg.nombre SEPARATOR "||") AS tags_meta
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN idioma idm ON idm.id = c.id_idioma AND idm.vigencia = 1
                LEFT JOIN iglesia ig ON ig.id = c.id_iglesia
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                LEFT JOIN cancion_tag ct ON ct.id_cancion = c.id AND ct.vigencia = 1 AND ct.activo = 1
                LEFT JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
                WHERE c.vigencia = 1
                  AND c.activo = 1
                  AND c.borrador = 0' . $churchSql . $visibilitySql . '
                GROUP BY c.id
                ORDER BY c.titulo ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findAllDrafts(?int $viewerUserId = null, bool $isAdmin = false, ?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $ownerSql = '';
        $params   = [];
        if (!$isAdmin && $personalOwnerId === null) {
            if ($viewerUserId === null || $viewerUserId <= 0) {
                return [];
            }
            $ownerSql            = ' AND c.usuario_cre = :viewer_id';
            $params['viewer_id'] = $viewerUserId;
        }

        $churchSql = '';
        if ($personalOwnerId !== null) {
            $churchSql                   = ' AND c.id_iglesia IS NULL AND c.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $churchSql           = ' AND c.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $churchSql = ' AND c.id_iglesia IS NOT NULL';
        }

        $sql = 'SELECT 
                    c.id,
                    c.id_iglesia,
                    ig.nombre AS iglesia_nombre,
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
                    c.dominio_publico,
                    c.copyright,
                    c.ccli_cancion,
                    c.id_idioma,
                    COALESCE(idm.nombre, "Español") AS idioma_nombre,
                    tc.nombre AS tipo_nombre,
                    GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores,
                    GROUP_CONCAT(DISTINCT tg.nombre ORDER BY tg.nombre SEPARATOR ", ") AS tags,
                    GROUP_CONCAT(DISTINCT CONCAT(tg.nombre, "::", COALESCE(NULLIF(tg.color, ""), "primary")) ORDER BY tg.nombre SEPARATOR "||") AS tags_meta
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN idioma idm ON idm.id = c.id_idioma AND idm.vigencia = 1
                LEFT JOIN iglesia ig ON ig.id = c.id_iglesia
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN usuario u_cre ON u_cre.id = c.usuario_cre
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                LEFT JOIN cancion_tag ct ON ct.id_cancion = c.id AND ct.vigencia = 1 AND ct.activo = 1
                LEFT JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
                WHERE c.vigencia = 1
                  AND c.activo = 1
                  AND c.borrador = 1' . $churchSql . $ownerSql . '
                GROUP BY c.id
                ORDER BY COALESCE(c.fecha_mod, c.fecha_cre) DESC, c.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countDrafts(?int $viewerUserId = null, bool $isAdmin = false, ?int $churchId = null, ?int $personalOwnerId = null): int
    {
        $sql    = 'SELECT COUNT(*) FROM cancion WHERE vigencia = 1 AND activo = 1 AND borrador = 1';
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

        if (!$isAdmin && $personalOwnerId === null) {
            if ($viewerUserId === null || $viewerUserId <= 0) {
                return 0;
            }
            $sql .= ' AND usuario_cre = :viewer_id';
            $params['viewer_id'] = $viewerUserId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function findAllDeleted(?int $churchId = null): array
    {
        $churchSql = '';
        $params    = [];
        if ($churchId !== null) {
            $churchSql           = ' AND c.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $churchSql = ' AND c.id_iglesia IS NOT NULL';
        }

        $sql = 'SELECT 
                    c.id,
                    c.id_iglesia,
                    ig.nombre AS iglesia_nombre,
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
                    c.dominio_publico,
                    c.copyright,
                    c.ccli_cancion,
                    c.id_idioma,
                    COALESCE(idm.nombre, "Español") AS idioma_nombre,
                    tc.nombre AS tipo_nombre,
                    GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores,
                    GROUP_CONCAT(DISTINCT tg.nombre ORDER BY tg.nombre SEPARATOR ", ") AS tags,
                    GROUP_CONCAT(DISTINCT CONCAT(tg.nombre, "::", COALESCE(NULLIF(tg.color, ""), "primary")) ORDER BY tg.nombre SEPARATOR "||") AS tags_meta
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN idioma idm ON idm.id = c.id_idioma AND idm.vigencia = 1
                LEFT JOIN iglesia ig ON ig.id = c.id_iglesia
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                LEFT JOIN cancion_tag ct ON ct.id_cancion = c.id AND ct.vigencia = 1 AND ct.activo = 1
                LEFT JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
                WHERE (c.vigencia = 0 OR c.activo = 0)' . $churchSql . '
                GROUP BY c.id
                ORDER BY c.fecha_mod DESC, c.titulo ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countDeleted(?int $churchId = null): int
    {
        $sql    = 'SELECT COUNT(*) FROM cancion WHERE (vigencia = 0 OR activo = 0)';
        $params = [];
        if ($churchId !== null) {
            $sql .= ' AND id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $sql .= ' AND id_iglesia IS NOT NULL';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function findById(int $id, bool $includeDeleted = false, ?int $churchId = null, ?int $personalOwnerId = null): ?array
    {
        $whereClause = $includeDeleted ? 'WHERE c.id = :id' : 'WHERE c.id = :id AND c.vigencia = 1';
        $params      = ['id' => $id];

        if ($personalOwnerId !== null) {
            $whereClause .= ' AND c.id_iglesia IS NULL AND c.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $whereClause .= ' AND c.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $whereClause .= ' AND c.id_iglesia IS NOT NULL';
        }

        $sql = "SELECT c.*,
                       ig.nombre AS iglesia_nombre,
                       tc.nombre AS tipo_nombre,
                       COALESCE(idm.nombre, 'Español') AS idioma_nombre,
                       t.nombre AS tono,
                       u_cre.usuario AS creado_por_usuario,
                       TRIM(CONCAT_WS(' ', u_cre.nombres, u_cre.paterno)) AS creado_por_nombre,
                       u_mod.usuario AS modificado_por_usuario,
                       TRIM(CONCAT_WS(' ', u_mod.nombres, u_mod.paterno)) AS modificado_por_nombre
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN idioma idm ON idm.id = c.id_idioma AND idm.vigencia = 1
                LEFT JOIN iglesia ig ON ig.id = c.id_iglesia
                LEFT JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                LEFT JOIN usuario u_cre ON u_cre.id = c.usuario_cre
                LEFT JOIN usuario u_mod ON u_mod.id = c.usuario_mod
                {$whereClause}
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $song = $stmt->fetch();

        if ($song === false) {
            return null;
        }

        $stmtAuthors = $this->db->prepare(
            'SELECT id_autor FROM autor_cancion WHERE id_cancion = :id AND vigencia = 1'
        );
        $stmtAuthors->execute(['id' => $id]);
        $song['author_ids'] = array_map('intval', $stmtAuthors->fetchAll(PDO::FETCH_COLUMN));

        $stmtTags = $this->db->prepare(
            'SELECT tg.id, tg.nombre, tg.color
             FROM cancion_tag ct
             INNER JOIN tag tg ON tg.id = ct.id_tag AND tg.vigencia = 1 AND tg.activo = 1
             WHERE ct.id_cancion = :id AND ct.vigencia = 1 AND ct.activo = 1
             ORDER BY tg.nombre ASC'
        );
        $stmtTags->execute(['id' => $id]);
        $songTags        = $stmtTags->fetchAll();
        $song['tags']    = $songTags;
        $song['tag_ids'] = array_map(static fn(array $t): int => (int) $t['id'], $songTags);

        $song['mix_children'] = $this->findMixChildren($id);

        return $song;
    }

    public function codeExists(string $code, ?int $churchId, ?int $excludeId = null, ?int $personalOwnerId = null): bool
    {
        $sql    = 'SELECT COUNT(*) FROM cancion WHERE codigo = :codigo AND vigencia = 1';
        $params = ['codigo' => $code];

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

    public function generateNextCode(string $prefixLetter, ?int $churchId, ?int $personalOwnerId = null): string
    {
        $letter = strtoupper(substr($prefixLetter, 0, 1));
        if (!preg_match('/^[A-Z]$/', $letter)) {
            $letter = 'X';
        }

        $params = ['letter' => $letter];
        if ($personalOwnerId !== null || $churchId === null) {
            $scopeSql                    = 'id_iglesia IS NULL AND usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = (int) ($personalOwnerId ?? 0);
        } else {
            $scopeSql            = 'id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        }

        $sql = "SELECT MAX(CAST(SUBSTRING(codigo, 2) AS UNSIGNED))
                FROM cancion
                WHERE {$scopeSql}
                  AND UPPER(LEFT(codigo, 1)) = :letter
                  AND SUBSTRING(codigo, 2) REGEXP '^[0-9]+$'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $nextNumber = (int) $stmt->fetchColumn() + 1;

        return $letter . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function getNextNumbersByLetter(?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $sql = "SELECT UPPER(LEFT(codigo, 1)) AS letra,
                       MAX(CAST(SUBSTRING(codigo, 2) AS UNSIGNED)) AS max_num
                FROM cancion
                WHERE SUBSTRING(codigo, 2) REGEXP '^[0-9]+$'";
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
        $sql .= ' GROUP BY UPPER(LEFT(codigo, 1))';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $map  = [];
        foreach ($rows as $row) {
            $map[(string) $row['letra']] = (int) $row['max_num'] + 1;
        }

        return $map;
    }

    public function getActiveAuthors(?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $sql    = 'SELECT id, id_iglesia, nombre FROM autor WHERE activo = 1 AND vigencia = 1';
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

    public function getActiveTags(?int $churchId = null, ?int $personalOwnerId = null): array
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
                        uuid, id_iglesia, id_tipo_cancion, id_idioma, id_tono, codigo, titulo, pagina, numero,
                        obs, video_url, contenido, version, fecha_cre, usuario_cre,
                        activo, vigencia, editable, eliminable, borrador, visible,
                        dominio_publico, copyright, ccli_cancion
                    ) VALUES (
                        :uuid, :id_iglesia, :id_tipo_cancion, :id_idioma, :id_tono, :codigo, :titulo, :pagina, :numero,
                        :obs, :video_url, :contenido, 1, CURDATE(), :usuario_cre,
                        1, 1, :editable, :eliminable, :borrador, :visible,
                        :dominio_publico, :copyright, :ccli_cancion
                    )';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'uuid'            => !empty($data['uuid']) && \App\Core\Uuid::isValid((string) $data['uuid']) ? strtolower((string) $data['uuid']) : \App\Core\Uuid::v4(),
                'id_iglesia'      => ($data['id_iglesia'] !== null && (int) $data['id_iglesia'] > 0) ? (int) $data['id_iglesia'] : null,
                'id_tipo_cancion' => $data['id_tipo_cancion'],
                'id_idioma'       => !empty($data['id_idioma']) ? (int) $data['id_idioma'] : null,
                'id_tono'         => $data['id_tono'],
                'codigo'          => $data['codigo'],
                'titulo'          => $data['titulo'],
                'pagina'          => $data['pagina'],
                'numero'          => $data['numero'],
                'obs'             => $data['obs'],
                'video_url'       => $data['video_url'] ?? null,
                'contenido'       => $data['contenido'],
                'usuario_cre'     => $userId,
                'editable'        => $data['editable'],
                'eliminable'      => $data['eliminable'],
                'borrador'        => (int) ($data['borrador'] ?? 0),
                'visible'         => (int) ($data['visible'] ?? 1),
                'dominio_publico' => (int) ($data['dominio_publico'] ?? 0),
                'copyright'       => $data['copyright'] ?? null,
                'ccli_cancion'    => $data['ccli_cancion'] ?? null,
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
                        id_idioma       = :id_idioma,
                        id_tono         = :id_tono,
                        codigo          = :codigo,
                        titulo          = :titulo,
                        pagina          = :pagina,
                        numero          = :numero,
                        obs             = :obs,
                        video_url       = :video_url,
                        contenido       = :contenido,
                        version         = version + 1,
                        fecha_mod       = CURDATE(),
                        usuario_mod     = :usuario_mod,
                        editable        = :editable,
                        eliminable      = :eliminable,
                        borrador        = :borrador,
                        visible         = :visible,
                        dominio_publico = :dominio_publico,
                        copyright       = :copyright,
                        ccli_cancion    = :ccli_cancion
                    WHERE id = :id AND vigencia = 1';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'id_tipo_cancion' => $data['id_tipo_cancion'],
                'id_idioma'       => !empty($data['id_idioma']) ? (int) $data['id_idioma'] : null,
                'id_tono'         => $data['id_tono'],
                'codigo'          => $data['codigo'],
                'titulo'          => $data['titulo'],
                'pagina'          => $data['pagina'],
                'numero'          => $data['numero'],
                'obs'             => $data['obs'],
                'video_url'       => $data['video_url'] ?? null,
                'contenido'       => $data['contenido'],
                'usuario_mod'     => $userId,
                'editable'        => $data['editable'],
                'eliminable'      => $data['eliminable'],
                'borrador'        => (int) ($data['borrador'] ?? 0),
                'visible'         => (int) ($data['visible'] ?? 1),
                'dominio_publico' => (int) ($data['dominio_publico'] ?? 0),
                'copyright'       => $data['copyright'] ?? null,
                'ccli_cancion'    => $data['ccli_cancion'] ?? null,
                'id'              => $songId,
            ]);

            $this->syncAuthors($songId, $authorIds, $userId);
            $this->syncTags($songId, $tagIds, $userId);
            $this->syncMixChildren($songId, $mixSongIds, $userId);

            $this->db->commit();

        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateSongContent(int $songId, string $content, int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE cancion
             SET contenido   = :contenido,
                 version     = version + 1,
                 fecha_mod   = CURDATE(),
                 usuario_mod = :usuario_mod
             WHERE id = :id AND vigencia = 1'
        );
        $stmt->execute([
            'contenido'   => $content,
            'usuario_mod' => $userId,
            'id'          => $songId,
        ]);
    }

    /**
     * Actualiza el contenido custom de uno o más elementos de un Mix y sube la versión del Mix.
     *
     * @param array<int, string> $contentsByMixItemId Mapa [mix_item_id => contenido]
     */
    public function updateMixChildrenContents(int $mixSongId, array $contentsByMixItemId, int $userId): void
    {
        $this->db->beginTransaction();

        try {
            $stmtItem = $this->db->prepare(
                'UPDATE cancion_mix
                 SET contenido_custom = :contenido_custom,
                     fecha_mod        = CURDATE(),
                     usuario_mod      = :usuario_mod
                 WHERE id = :mix_item_id AND id_cancion_mix = :mix_song_id AND vigencia = 1'
            );

            foreach ($contentsByMixItemId as $mixItemId => $content) {
                $stmtItem->execute([
                    'contenido_custom' => $content,
                    'usuario_mod'      => $userId,
                    'mix_item_id'      => (int) $mixItemId,
                    'mix_song_id'      => $mixSongId,
                ]);
            }

            $stmtSong = $this->db->prepare(
                'UPDATE cancion
                 SET version     = version + 1,
                     fecha_mod   = CURDATE(),
                     usuario_mod = :usuario_mod
                 WHERE id = :id AND vigencia = 1'
            );
            $stmtSong->execute([
                'usuario_mod' => $userId,
                'id'          => $mixSongId,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function softDelete(int $songId, int $userId): void
    {
        $sql = 'UPDATE cancion
                SET activo = 0,
                    vigencia = 0,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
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
        }
    }

    public function searchBySlideContent(string $query, ?int $viewerUserId = null, bool $isAdmin = false, ?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $like   = '%' . $query . '%';
        $params = ['term' => $like];

        $visDirect = '';
        $visMix    = '';
        if (!$isAdmin && $personalOwnerId === null) {
            if ($viewerUserId !== null && $viewerUserId > 0) {
                $visDirect           = ' AND (c.visible = 1 OR c.usuario_cre = :viewer_id)';
                $visMix              = ' AND (mix_song.visible = 1 OR mix_song.usuario_cre = :viewer_id)';
                $params['viewer_id'] = $viewerUserId;
            } else {
                $visDirect = ' AND c.visible = 1';
                $visMix    = ' AND mix_song.visible = 1';
            }
        }

        $churchDirect = '';
        $churchMix    = '';
        if ($personalOwnerId !== null) {
            $churchDirect                = ' AND c.id_iglesia IS NULL AND c.usuario_cre = :personal_owner_id';
            $churchMix                   = ' AND mix_song.id_iglesia IS NULL AND mix_song.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $churchDirect        = ' AND c.id_iglesia = :church_id';
            $churchMix           = ' AND mix_song.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $churchDirect = ' AND c.id_iglesia IS NOT NULL';
            $churchMix    = ' AND mix_song.id_iglesia IS NOT NULL';
        }

        $sqlDirect = 'SELECT c.id, c.contenido
                      FROM cancion c
                      WHERE c.vigencia = 1
                        AND c.activo = 1
                        AND c.borrador = 0' . $churchDirect . $visDirect . '
                        AND c.contenido COLLATE utf8mb4_unicode_ci LIKE :term';

        $stmt = $this->db->prepare($sqlDirect);
        $stmt->execute($params);
        $results = [];

        foreach ($stmt->fetchAll() as $row) {
            $results[(int) $row['id']] = (string) ($row['contenido'] ?? '');
        }

        $sqlMix = 'SELECT DISTINCT cm.id_cancion_mix AS mix_id,
                          COALESCE(NULLIF(cm.contenido_custom, ""), child.contenido, "") AS contenido
                   FROM cancion_mix cm
                   INNER JOIN cancion mix_song ON mix_song.id = cm.id_cancion_mix AND mix_song.vigencia = 1 AND mix_song.activo = 1 AND mix_song.borrador = 0' . $churchMix . $visMix . '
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

    public function getAvailableSongsForMix(?int $excludeSongId = null, ?int $viewerUserId = null, bool $isAdmin = false, ?int $churchId = null, ?int $personalOwnerId = null): array
    {
        $sql = "SELECT c.id,
                       c.id_iglesia,
                       c.codigo,
                       c.titulo,
                       t.nombre AS tono,
                       tc.nombre AS tipo_nombre,
                       c.id_idioma,
                       COALESCE(idm.nombre, 'Español') AS idioma_nombre,
                       GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ', ') AS autores,
                       GROUP_CONCAT(DISTINCT tg.nombre ORDER BY tg.nombre SEPARATOR '||') AS tags_list
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN idioma idm ON idm.id = c.id_idioma AND idm.vigencia = 1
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
        if ($personalOwnerId !== null) {
            $sql .= ' AND c.id_iglesia IS NULL AND c.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $sql .= ' AND c.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } else {
            $sql .= ' AND c.id_iglesia IS NOT NULL';
        }
        if (!$isAdmin && $personalOwnerId === null) {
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
                uuid, id_cancion_mix, id_cancion, titulo_custom, contenido_custom, orden, fecha_cre, usuario_cre, activo, vigencia
            ) VALUES (
                :uuid, :id_cancion_mix, :id_cancion, :titulo_custom, :contenido_custom, :orden, CURDATE(), :usuario_cre, 1, 1
            )'
        );

        $order = 1;
        foreach ($mixItems as $item) {
            if (is_array($item)) {
                $childId       = isset($item['id_cancion']) && (int) $item['id_cancion'] > 0 ? (int) $item['id_cancion'] : null;
                $tituloCustom  = isset($item['titulo_custom']) && trim((string) $item['titulo_custom']) !== '' ? trim((string) $item['titulo_custom']) : null;
                $contentCustom = isset($item['contenido_custom']) && trim((string) $item['contenido_custom']) !== '' ? (string) $item['contenido_custom'] : null;
            } else {
                $childId       = (int) $item > 0 ? (int) $item : null;
                $tituloCustom  = null;
                $contentCustom = null;
            }

            if ($childId !== null && $childId === $mixSongId) {
                continue;
            }
            if ($childId === null && ($tituloCustom === null || $contentCustom === null)) {
                continue;
            }

            $stmtInsert->execute([
                'uuid'             => \App\Core\Uuid::v4(),
                'id_cancion_mix'   => $mixSongId,
                'id_cancion'       => $childId,
                'titulo_custom'    => $tituloCustom,
                'contenido_custom' => $contentCustom,
                'orden'            => $order++,
                'usuario_cre'      => $userId,
            ]);
        }
    }

    /**
     * Verifica si un código ya existe en la iglesia o espacio personal destino (incluyendo eliminadas),
     * para evitar colisiones con el índice UNIQUE (id_iglesia, codigo).
     */
    public function codeExistsAny(string $code, ?int $churchId, ?int $personalOwnerId = null): bool
    {
        if ($personalOwnerId !== null || $churchId === null) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM cancion WHERE id_iglesia IS NULL AND usuario_cre = :personal_owner_id AND codigo = :codigo'
            );
            $stmt->execute([
                'personal_owner_id' => (int) ($personalOwnerId ?? 0),
                'codigo'            => $code,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM cancion WHERE id_iglesia = :church_id AND codigo = :codigo'
            );
            $stmt->execute([
                'church_id' => $churchId,
                'codigo'    => $code,
            ]);
        }

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Retorna nombre y observaciones de los autores vigentes asociados a una canción.
     */
    public function findAuthorDetailsBySong(int $songId): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.id, a.nombre, a.obs
             FROM autor_cancion ac
             INNER JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1 AND a.activo = 1
             WHERE ac.id_cancion = :id AND ac.vigencia = 1 AND ac.activo = 1
             ORDER BY a.nombre ASC'
        );
        $stmt->execute(['id' => $songId]);
        return $stmt->fetchAll();
    }

    /**
     * Crea una copia completa e independiente de una canción (incluyendo autores, tópicos y mix,
     * pero sin favoritos) en otra iglesia o en el espacio personal del usuario.
     */
    public function duplicateToChurch(
        array $song,
        array $authorDetails,
        array $tags,
        array $mixChildren,
        ?int $targetChurchId,
        string $targetCode,
        int $userId
    ): int {
        $resolvedChurchId = ($targetChurchId !== null && $targetChurchId > 0) ? $targetChurchId : null;
        $this->db->beginTransaction();

        try {
            $sql = 'INSERT INTO cancion (
                        uuid, id_iglesia, id_tipo_cancion, id_idioma, id_tono, codigo, titulo, pagina, numero,
                        obs, video_url, contenido, version, vistas, fecha_cre, usuario_cre,
                        activo, vigencia, editable, eliminable, borrador, visible,
                        dominio_publico, copyright, ccli_cancion
                    ) VALUES (
                        :uuid, :id_iglesia, :id_tipo_cancion, :id_idioma, :id_tono, :codigo, :titulo, :pagina, :numero,
                        :obs, :video_url, :contenido, 1, 0, CURDATE(), :usuario_cre,
                        1, 1, :editable, :eliminable, :borrador, :visible,
                        :dominio_publico, :copyright, :ccli_cancion
                    )';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'uuid'            => \App\Core\Uuid::v4(),
                'id_iglesia'      => $resolvedChurchId,
                'id_tipo_cancion' => (int) $song['id_tipo_cancion'],
                'id_idioma'       => !empty($song['id_idioma']) ? (int) $song['id_idioma'] : null,
                'id_tono'         => !empty($song['id_tono']) ? (int) $song['id_tono'] : null,
                'codigo'          => $targetCode,
                'titulo'          => (string) $song['titulo'],
                'pagina'          => isset($song['pagina']) && $song['pagina'] !== '' ? (int) $song['pagina'] : null,
                'numero'          => isset($song['numero']) && $song['numero'] !== '' ? (int) $song['numero'] : null,
                'obs'             => isset($song['obs']) && trim((string) $song['obs']) !== '' ? (string) $song['obs'] : null,
                'video_url'       => isset($song['video_url']) && trim((string) $song['video_url']) !== '' ? trim((string) $song['video_url']) : null,
                'contenido'       => (string) ($song['contenido'] ?? ''),
                'usuario_cre'     => $userId,
                'editable'        => (int) ($song['editable'] ?? 1),
                'eliminable'      => (int) ($song['eliminable'] ?? 0),
                'borrador'        => (int) ($song['borrador'] ?? 0),
                'visible'         => (int) ($song['visible'] ?? 1),
                'dominio_publico' => (int) ($song['dominio_publico'] ?? 0),
                'copyright'       => isset($song['copyright']) && trim((string) $song['copyright']) !== '' ? trim((string) $song['copyright']) : null,
                'ccli_cancion'    => isset($song['ccli_cancion']) && trim((string) $song['ccli_cancion']) !== '' ? trim((string) $song['ccli_cancion']) : null,
            ]);

            $newSongId = (int) $this->db->lastInsertId();

            // 1. Clonar/reutilizar autores en el destino (sin referencias cruzadas)
            $targetAuthorIds = [];
            foreach ($authorDetails as $author) {
                $authorName = trim((string) ($author['nombre'] ?? ''));
                if ($authorName === '') {
                    continue;
                }
                $authorObs = isset($author['obs']) && trim((string) $author['obs']) !== '' ? (string) $author['obs'] : null;
                $targetAuthorIds[] = $this->findOrCreateAuthorForChurch($authorName, $authorObs, $resolvedChurchId, $userId);
            }
            $this->syncAuthors($newSongId, $targetAuthorIds, $userId);

            // 2. Clonar/reutilizar tópicos (tags) en el destino
            $targetTagIds = [];
            foreach ($tags as $tag) {
                $tagName = trim((string) ($tag['nombre'] ?? ''));
                if ($tagName === '') {
                    continue;
                }
                $tagColor = TagRepository::normalizeColor((string) ($tag['color'] ?? 'primary'));
                $targetTagIds[] = $this->findOrCreateTagForChurch($tagName, $tagColor, $resolvedChurchId, $userId);
            }
            $this->syncTags($newSongId, $targetTagIds, $userId);

            // 3. Clonar elementos de Mix como contenido propio independiente (id_cancion = NULL)
            $mixItems = [];
            foreach ($mixChildren as $child) {
                $childTitle   = trim((string) ($child['titulo'] ?? ''));
                $childContent = (string) ($child['contenido'] ?? '');
                if ($childTitle === '' && trim($childContent) === '') {
                    continue;
                }
                $mixItems[] = [
                    'id_cancion'       => null,
                    'titulo_custom'    => $childTitle !== '' ? mb_substr($childTitle, 0, 200, 'UTF-8') : 'Alabanza',
                    'contenido_custom' => $childContent,
                ];
            }
            if (!empty($mixItems)) {
                $this->syncMixChildren($newSongId, $mixItems, $userId);
            }

            $this->db->commit();
            return $newSongId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function findOrCreateAuthorForChurch(string $name, ?string $obs, ?int $churchId, int $userId): int
    {
        if ($churchId === null || $churchId <= 0) {
            $stmt = $this->db->prepare(
                'SELECT id FROM autor WHERE id_iglesia IS NULL AND usuario_cre = :usuario_cre AND LOWER(nombre) = LOWER(:nombre) AND vigencia = 1 LIMIT 1'
            );
            $stmt->execute([
                'usuario_cre' => $userId,
                'nombre'      => $name,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT id FROM autor WHERE id_iglesia = :church_id AND LOWER(nombre) = LOWER(:nombre) AND vigencia = 1 LIMIT 1'
            );
            $stmt->execute([
                'church_id' => $churchId,
                'nombre'    => $name,
            ]);
        }

        $existingId = $stmt->fetchColumn();
        if ($existingId !== false && (int) $existingId > 0) {
            return (int) $existingId;
        }

        $ins = $this->db->prepare(
            'INSERT INTO autor (uuid, id_iglesia, nombre, obs, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:uuid, :id_iglesia, :nombre, :obs, CURDATE(), :usuario_cre, 1, 1)'
        );
        $ins->execute([
            'uuid'        => \App\Core\Uuid::v4(),
            'id_iglesia'  => ($churchId !== null && $churchId > 0) ? $churchId : null,
            'nombre'      => mb_substr($name, 0, 200, 'UTF-8'),
            'obs'         => $obs !== null ? mb_substr($obs, 0, 200, 'UTF-8') : null,
            'usuario_cre' => $userId,
        ]);

        return (int) $this->db->lastInsertId();
    }

    private function findOrCreateTagForChurch(string $name, string $color, ?int $churchId, int $userId): int
    {
        if ($churchId === null || $churchId <= 0) {
            $stmt = $this->db->prepare(
                'SELECT id FROM tag WHERE id_iglesia IS NULL AND usuario_cre = :usuario_cre AND LOWER(nombre) = LOWER(:nombre) AND vigencia = 1 LIMIT 1'
            );
            $stmt->execute([
                'usuario_cre' => $userId,
                'nombre'      => $name,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT id FROM tag WHERE id_iglesia = :church_id AND LOWER(nombre) = LOWER(:nombre) AND vigencia = 1 LIMIT 1'
            );
            $stmt->execute([
                'church_id' => $churchId,
                'nombre'    => $name,
            ]);
        }

        $existingId = $stmt->fetchColumn();
        if ($existingId !== false && (int) $existingId > 0) {
            return (int) $existingId;
        }

        $ins = $this->db->prepare(
            'INSERT INTO tag (uuid, id_iglesia, nombre, color, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:uuid, :id_iglesia, :nombre, :color, CURDATE(), :usuario_cre, 1, 1)'
        );
        $ins->execute([
            'uuid'        => \App\Core\Uuid::v4(),
            'id_iglesia'  => ($churchId !== null && $churchId > 0) ? $churchId : null,
            'nombre'      => mb_substr($name, 0, 64, 'UTF-8'),
            'color'       => TagRepository::normalizeColor($color),
            'usuario_cre' => $userId,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findAllForCcliReport(?int $churchId = null, ?int $personalOwnerId = null, bool $allPersonal = false): array
    {
        $where  = 'c.vigencia = 1 AND c.activo = 1 AND c.borrador = 0';
        $params = [];

        if ($allPersonal) {
            $where .= ' AND c.id_iglesia IS NULL';
        } elseif ($churchId !== null && $churchId > 0) {
            $where .= ' AND c.id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        } elseif ($personalOwnerId !== null && $personalOwnerId > 0) {
            $where .= ' AND c.id_iglesia IS NULL AND c.usuario_cre = :personal_owner_id';
            $params['personal_owner_id'] = $personalOwnerId;
        }

        $sql = "SELECT
                    c.codigo,
                    c.titulo,
                    tc.nombre AS tipo_nombre,
                    GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ', ') AS autores,
                    c.dominio_publico,
                    c.copyright,
                    c.ccli_cancion,
                    c.vistas,
                    c.fecha_cre
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1 AND ac.activo = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1 AND a.activo = 1
                WHERE {$where}
                GROUP BY c.id
                ORDER BY c.vistas DESC, c.titulo ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}

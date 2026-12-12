<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use Throwable;

final class BackupService
{
    private PDO $db;

    /**
     * Orden respetando dependencias de claves foráneas (padres antes que hijos)
     */
    private const TABLES = [
        'rol',
        'usuario',
        'iglesia',
        'usuario_perfil',
        'parametro',
        'idioma',
        'biblia',
        'biblia_favorito',
        'tipo_cancion',
        'autor',
        'tag',
        'tono',
        'cancion',
        'autor_cancion',
        'cancion_tag',
        'cancion_mix',
        'cancion_favorito',
    ];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getTablesSummary(?int $churchId = null, bool $onlyPersonal = false): array
    {
        $summary = [];

        foreach (self::TABLES as $table) {
            try {
                if ($onlyPersonal) {
                    $count = $this->countTableForPersonal($table);
                } elseif ($churchId === null) {
                    $count = (int) $this->db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
                } else {
                    $count = $this->countTableForChurch($table, $churchId);
                }

                $summary[] = [
                    'table' => $table,
                    'rows'  => $count,
                ];
            } catch (Throwable) {
                // Omitir tablas opcionales si aún no fueron migradas en una BD local
            }
        }

        return $summary;
    }

    private function countTableForPersonal(string $table): int
    {
        if ($table === 'iglesia') {
            return 0;
        }

        $sqlMap = [
            'usuario_perfil'   => "SELECT COUNT(*) FROM usuario_perfil up INNER JOIN rol r ON r.id = up.id_rol WHERE r.ambito = 'PERSONAL' AND up.vigencia = 1",
            'usuario'          => "SELECT COUNT(DISTINCT up.id_usuario) FROM usuario_perfil up INNER JOIN rol r ON r.id = up.id_rol WHERE r.ambito = 'PERSONAL' AND up.vigencia = 1",
            'parametro'        => 'SELECT COUNT(*) FROM parametro WHERE id_iglesia IS NULL',
            'autor'            => 'SELECT COUNT(*) FROM autor WHERE id_iglesia IS NULL',
            'tag'              => 'SELECT COUNT(*) FROM tag WHERE id_iglesia IS NULL',
            'cancion'          => 'SELECT COUNT(*) FROM cancion WHERE id_iglesia IS NULL',
            'autor_cancion'    => 'SELECT COUNT(*) FROM autor_cancion ac INNER JOIN cancion c ON c.id = ac.id_cancion WHERE c.id_iglesia IS NULL',
            'cancion_tag'      => 'SELECT COUNT(*) FROM cancion_tag ct INNER JOIN cancion c ON c.id = ct.id_cancion WHERE c.id_iglesia IS NULL',
            'cancion_mix'      => 'SELECT COUNT(*) FROM cancion_mix cm INNER JOIN cancion c ON c.id = cm.id_cancion_mix WHERE c.id_iglesia IS NULL',
            'cancion_favorito' => 'SELECT COUNT(*) FROM cancion_favorito cf INNER JOIN cancion c ON c.id = cf.id_cancion WHERE c.id_iglesia IS NULL',
        ];

        if (isset($sqlMap[$table])) {
            return (int) $this->db->query($sqlMap[$table])->fetchColumn();
        }

        return (int) $this->db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    }

    private function countTableForChurch(string $table, int $churchId): int
    {
        $sqlMap = [
            'iglesia'          => 'SELECT COUNT(*) FROM iglesia WHERE id = :ig',
            'usuario_perfil'   => 'SELECT COUNT(*) FROM usuario_perfil WHERE id_iglesia = :ig',
            'usuario'          => 'SELECT COUNT(DISTINCT id_usuario) FROM usuario_perfil WHERE id_iglesia = :ig AND vigencia = 1',
            'parametro'        => 'SELECT COUNT(*) FROM parametro WHERE id_iglesia = :ig',
            'autor'            => 'SELECT COUNT(*) FROM autor WHERE id_iglesia = :ig',
            'tag'              => 'SELECT COUNT(*) FROM tag WHERE id_iglesia = :ig',
            'cancion'          => 'SELECT COUNT(*) FROM cancion WHERE id_iglesia = :ig',
            'autor_cancion'    => 'SELECT COUNT(*) FROM autor_cancion ac INNER JOIN cancion c ON c.id = ac.id_cancion WHERE c.id_iglesia = :ig',
            'cancion_tag'      => 'SELECT COUNT(*) FROM cancion_tag ct INNER JOIN cancion c ON c.id = ct.id_cancion WHERE c.id_iglesia = :ig',
            'cancion_mix'      => 'SELECT COUNT(*) FROM cancion_mix cm INNER JOIN cancion c ON c.id = cm.id_cancion_mix WHERE c.id_iglesia = :ig',
            'cancion_favorito' => 'SELECT COUNT(*) FROM cancion_favorito cf INNER JOIN cancion c ON c.id = cf.id_cancion WHERE c.id_iglesia = :ig',
        ];

        if (isset($sqlMap[$table])) {
            $stmt = $this->db->prepare($sqlMap[$table]);
            $stmt->execute(['ig' => $churchId]);
            return (int) $stmt->fetchColumn();
        }

        return (int) $this->db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    }

    public function getDashboardStats(?int $onlyUserId = null, ?int $churchId = null, ?int $personalOwnerId = null, bool $onlyAllPersonal = false): array
    {
        \App\Repositories\SongRepository::ensureStatusColumns($this->db);

        $churchParams = [];
        if ($personalOwnerId !== null) {
            $churchParams['owner'] = $personalOwnerId;
            $churchAnd             = ' AND id_iglesia IS NULL AND usuario_cre = :owner';
            $churchAndC            = ' AND c.id_iglesia IS NULL AND c.usuario_cre = :owner';
        } elseif ($onlyAllPersonal) {
            $churchAnd  = ' AND id_iglesia IS NULL';
            $churchAndC = ' AND c.id_iglesia IS NULL';
        } elseif ($churchId !== null) {
            $churchParams['ig'] = $churchId;
            $churchAnd          = ' AND id_iglesia = :ig';
            $churchAndC         = ' AND c.id_iglesia = :ig';
        } else {
            // Vista Global (Super Admin): incluye TODAS las iglesias y TODOS los espacios personales
            $churchAnd  = '';
            $churchAndC = '';
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM cancion WHERE activo = 1 AND vigencia = 1 AND borrador = 0{$churchAnd}"
        );
        $stmt->execute($churchParams);
        $totalSongs = (int) $stmt->fetchColumn();

        $songsWithAudio = 0;
        $songsWithVideo = 0;
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM cancion
                 WHERE activo = 1 AND vigencia = 1 AND borrador = 0
                   AND audio_path IS NOT NULL AND TRIM(audio_path) != ''{$churchAnd}"
            );
            $stmt->execute($churchParams);
            $songsWithAudio = (int) $stmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM cancion
                 WHERE activo = 1 AND vigencia = 1 AND borrador = 0
                   AND video_url IS NOT NULL AND TRIM(video_url) != ''{$churchAnd}"
            );
            $stmt->execute($churchParams);
            $songsWithVideo = (int) $stmt->fetchColumn();
        } catch (Throwable) {
            $songsWithAudio = 0;
            $songsWithVideo = 0;
        }

        $diskUsage = HostingStatusService::measureStorageForContext($churchId, $personalOwnerId, $onlyAllPersonal);

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM autor WHERE activo = 1 AND vigencia = 1{$churchAnd}"
        );
        $stmt->execute($churchParams);
        $totalAuthors = (int) $stmt->fetchColumn();

        if ($personalOwnerId !== null) {
            $totalUsers = 1;
        } elseif ($onlyAllPersonal) {
            $totalUsers = (int) $this->db->query(
                "SELECT COUNT(DISTINCT u.id)
                 FROM usuario u
                 INNER JOIN usuario_perfil up ON up.id_usuario = u.id AND up.activo = 1 AND up.vigencia = 1
                 INNER JOIN rol r ON r.id = up.id_rol AND r.vigencia = 1 AND r.ambito = 'PERSONAL'
                 WHERE u.activo = 1 AND u.vigencia = 1"
            )->fetchColumn();
        } elseif ($churchId !== null) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(DISTINCT u.id)
                 FROM usuario u
                 INNER JOIN usuario_perfil up ON up.id_usuario = u.id
                 WHERE u.activo = 1 AND u.vigencia = 1
                   AND up.activo = 1 AND up.vigencia = 1
                   AND up.id_iglesia = :ig'
            );
            $stmt->execute(['ig' => $churchId]);
            $totalUsers = (int) $stmt->fetchColumn();
        } else {
            $totalUsers = (int) $this->db->query(
                'SELECT COUNT(*) FROM usuario WHERE activo = 1 AND vigencia = 1'
            )->fetchColumn();
        }

        $totalTags = 0;
        try {
            \App\Repositories\TagRepository::ensureTables($this->db);
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM tag WHERE activo = 1 AND vigencia = 1{$churchAnd}"
            );
            $stmt->execute($churchParams);
            $totalTags = (int) $stmt->fetchColumn();
        } catch (Throwable) {
            $totalTags = 0;
        }

        // Conteo por tipo de canción (Alabanza, Coro, Himno, Mix, etc.; excluye borradores)
        $stmt = $this->db->prepare(
            "SELECT tc.id, tc.nombre, COUNT(c.id) AS total
             FROM tipo_cancion tc
             LEFT JOIN cancion c ON c.id_tipo_cancion = tc.id
                AND c.activo = 1 AND c.vigencia = 1 AND c.borrador = 0{$churchAndC}
             WHERE tc.vigencia = 1 AND tc.activo = 1
             GROUP BY tc.id, tc.nombre
             ORDER BY total DESC, tc.nombre ASC"
        );
        $stmt->execute($churchParams);
        $byType = $stmt->fetchAll();

        $alabanzasCount = 0;
        $corosCount     = 0;
        $himnosCount    = 0;
        foreach ($byType as $row) {
            $name = mb_strtolower(trim((string) $row['nombre']), 'UTF-8');
            if ($name === 'alabanza' || $name === 'alabanzas') {
                $alabanzasCount = (int) $row['total'];
            } elseif ($name === 'coro' || $name === 'coros') {
                $corosCount = (int) $row['total'];
            } elseif ($name === 'himno' || $name === 'himnos') {
                $himnosCount = (int) $row['total'];
            }
        }

        // Distribución por tono (top 8 tonos más usados; excluye borradores)
        $byTone = [];
        try {
            $stmt = $this->db->prepare(
                "SELECT t.nombre AS tono, COUNT(c.id) AS total
                 FROM cancion c
                 INNER JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                 WHERE c.activo = 1 AND c.vigencia = 1 AND c.borrador = 0{$churchAndC}
                 GROUP BY t.id, t.nombre
                 ORDER BY total DESC, t.orden ASC
                 LIMIT 8"
            );
            $stmt->execute($churchParams);
            $byTone = $stmt->fetchAll();
        } catch (Throwable) {
            $byTone = [];
        }

        // Vistas totales y Top canciones más vistas (excluye borradores; sí incluye ocultas)
        $totalViews     = 0;
        $topViewed      = [];
        $viewsAvailable = true;
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(vistas), 0) FROM cancion WHERE activo = 1 AND vigencia = 1 AND borrador = 0{$churchAnd}"
            );
            $stmt->execute($churchParams);
            $totalViews = (int) $stmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT c.id, c.codigo, c.titulo, c.vistas, tc.nombre AS tipo_nombre, ig.nombre AS iglesia_nombre
                 FROM cancion c
                 INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                 LEFT JOIN iglesia ig ON ig.id = c.id_iglesia
                 WHERE c.activo = 1 AND c.vigencia = 1 AND c.borrador = 0{$churchAndC}
                 ORDER BY c.vistas DESC, c.titulo ASC
                 LIMIT 10"
            );
            $stmt->execute($churchParams);
            $topViewed = $stmt->fetchAll();
        } catch (Throwable) {
            $viewsAvailable = false;
        }

        // Últimas canciones ingresadas (excluye borradores)
        $stmt = $this->db->prepare(
            "SELECT c.id, c.codigo, c.titulo, c.fecha_cre, tc.nombre AS tipo_nombre, ig.nombre AS iglesia_nombre
             FROM cancion c
             INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
             LEFT JOIN iglesia ig ON ig.id = c.id_iglesia
             WHERE c.activo = 1 AND c.vigencia = 1 AND c.borrador = 0{$churchAndC}
             ORDER BY c.fecha_cre DESC, c.id DESC
             LIMIT 6"
        );
        $stmt->execute($churchParams);
        $recentSongs = $stmt->fetchAll();

        // Desglose por iglesia y espacios personales (solo en modo Global)
        $totalChurches          = 0;
        $churchesWithLicense    = 0;
        $churchesWithoutLicense = 0;
        $byChurch               = [];
        $personalSummary        = null;
        if ($churchId === null && $personalOwnerId === null && !$onlyAllPersonal) {
            try {
                $byChurch = $this->db->query(
                    "SELECT ig.id,
                            ig.nombre,
                            ig.activo,
                            (SELECT TRIM(p.valor) FROM parametro p WHERE p.id_iglesia = ig.id AND p.clave = 'CCLI_NUMERO' AND p.activo = 1 AND p.vigencia = 1 LIMIT 1) AS ccli_numero,
                            (SELECT COUNT(*) FROM cancion c WHERE c.id_iglesia = ig.id AND c.activo = 1 AND c.vigencia = 1 AND c.borrador = 0) AS total_songs,
                            (SELECT COALESCE(SUM(c.vistas), 0) FROM cancion c WHERE c.id_iglesia = ig.id AND c.activo = 1 AND c.vigencia = 1 AND c.borrador = 0) AS total_views,
                            (SELECT COUNT(*) FROM autor a WHERE a.id_iglesia = ig.id AND a.activo = 1 AND a.vigencia = 1) AS total_authors,
                            (SELECT COUNT(DISTINCT up.id_usuario)
                               FROM usuario_perfil up
                               INNER JOIN usuario u ON u.id = up.id_usuario AND u.activo = 1 AND u.vigencia = 1
                              WHERE up.id_iglesia = ig.id AND up.activo = 1 AND up.vigencia = 1) AS total_users
                     FROM iglesia ig
                     WHERE ig.vigencia = 1
                     ORDER BY total_songs DESC, ig.nombre ASC"
                )->fetchAll();
                foreach ($byChurch as &$chRow) {
                    $chRow['ccli_numero'] = trim((string) ($chRow['ccli_numero'] ?? ''));
                    if ($chRow['ccli_numero'] !== '') {
                        $churchesWithLicense++;
                    } else {
                        $churchesWithoutLicense++;
                    }
                    $chStorage = HostingStatusService::measureScopeStorage('iglesia_' . (int) $chRow['id']);
                    $chRow['disk_bytes']        = $chStorage['bytes'];
                    $chRow['disk_files']        = $chStorage['files'];
                    $chRow['disk_audios_bytes'] = $chStorage['audios_bytes'];
                    $chRow['disk_audios_files'] = $chStorage['audios_files'];
                    $chRow['disk_media_bytes']  = $chStorage['backgrounds_bytes'] + $chStorage['screensavers_bytes'];
                    $chRow['disk_media_files']  = $chStorage['backgrounds_files'] + $chStorage['screensavers_files'];
                }
                unset($chRow);

                $totalChurches = count(array_filter($byChurch, static fn(array $r): bool => (int) ($r['activo'] ?? 0) === 1));

                $personalCcliRaw = $this->db->query(
                    "SELECT TRIM(valor) FROM parametro WHERE id_iglesia IS NULL AND clave = 'CCLI_NUMERO' AND activo = 1 AND vigencia = 1 LIMIT 1"
                )->fetchColumn();
                $personalCcli = is_string($personalCcliRaw) ? trim($personalCcliRaw) : '';

                $personalStorage = HostingStatusService::measureAllPersonalStorage();
                $personalSummary = [
                    'ccli_numero'       => $personalCcli,
                    'total_songs'       => (int) $this->db->query('SELECT COUNT(*) FROM cancion WHERE id_iglesia IS NULL AND activo = 1 AND vigencia = 1 AND borrador = 0')->fetchColumn(),
                    'total_views'       => (int) $this->db->query('SELECT COALESCE(SUM(vistas), 0) FROM cancion WHERE id_iglesia IS NULL AND activo = 1 AND vigencia = 1 AND borrador = 0')->fetchColumn(),
                    'total_authors'     => (int) $this->db->query('SELECT COUNT(*) FROM autor WHERE id_iglesia IS NULL AND activo = 1 AND vigencia = 1')->fetchColumn(),
                    'total_users'       => (int) $this->db->query(
                        "SELECT COUNT(DISTINCT up.id_usuario)
                         FROM usuario_perfil up
                         INNER JOIN usuario u ON u.id = up.id_usuario AND u.activo = 1 AND u.vigencia = 1
                         INNER JOIN rol r ON r.id = up.id_rol AND r.vigencia = 1 AND r.ambito = 'PERSONAL'
                         WHERE up.activo = 1 AND up.vigencia = 1"
                    )->fetchColumn(),
                    'disk_bytes'        => $personalStorage['bytes'],
                    'disk_files'        => $personalStorage['files'],
                    'disk_audios_bytes' => $personalStorage['audios_bytes'],
                    'disk_audios_files' => $personalStorage['audios_files'],
                    'disk_media_bytes'  => $personalStorage['backgrounds_bytes'] + $personalStorage['screensavers_bytes'],
                    'disk_media_files'  => $personalStorage['backgrounds_files'] + $personalStorage['screensavers_files'],
                ];
            } catch (Throwable) {
                $byChurch = [];
            }
        }

        return [
            'total_songs'              => $totalSongs,
            'songs_with_audio'         => $songsWithAudio,
            'songs_with_video'         => $songsWithVideo,
            'disk_usage'               => $diskUsage,
            'total_authors'            => $totalAuthors,
            'total_users'              => $totalUsers,
            'total_tags'               => $totalTags,
            'total_churches'           => $totalChurches,
            'churches_with_license'    => $churchesWithLicense,
            'churches_without_license' => $churchesWithoutLicense,
            'alabanzas_count'  => $alabanzasCount,
            'coros_count'      => $corosCount,
            'himnos_count'     => $himnosCount,
            'total_views'      => $totalViews,
            'views_available'  => $viewsAvailable,
            'by_type'          => $byType,
            'by_tone'          => $byTone,
            'top_viewed'       => $topViewed,
            'recent_songs'     => $recentSongs,
            'by_church'        => $byChurch,
            'personal_summary' => $personalSummary,
        ];
    }

    public function generateSqlDump(
        bool $includeUsers = false,
        ?int $churchId = null,
        bool $dataOnly = false,
        bool $onlyPersonal = false
    ): string {
        if ($onlyPersonal) {
            return $this->generatePersonalSqlDump($includeUsers);
        }

        if ($churchId !== null) {
            return $this->generateChurchSqlDump($churchId, $includeUsers);
        }

        $tablesToExport = $includeUsers
            ? self::TABLES
            : ['iglesia', 'parametro', 'idioma', 'biblia', 'tipo_cancion', 'autor', 'tag', 'tono', 'cancion', 'autor_cancion', 'cancion_tag', 'cancion_mix'];

        $lines = [];
        $lines[] = '-- ==========================================================';
        $lines[] = '-- Respaldo SQL Global - Sistema Himnario Multi-Iglesia';
        $lines[] = $dataOnly
            ? '-- Modo: Solo datos (INSERT IGNORE, sin DROP/CREATE TABLE)'
            : '-- Modo: Estructura y datos completos';
        $lines[] = '-- Contenido: ' . ($includeUsers ? 'Completo (incluye usuarios y roles)' : 'Himnario, catálogos y parámetros');
        $lines[] = '-- Generado el: ' . date('Y-m-d H:i:s');
        $lines[] = '-- ==========================================================';
        $lines[] = '';
        $lines[] = 'SET NAMES utf8mb4;';
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $lines[] = '';

        foreach ($tablesToExport as $table) {
            if (!$dataOnly) {
                try {
                    $createStmt = $this->db->query("SHOW CREATE TABLE `{$table}`")->fetch();
                } catch (Throwable) {
                    continue;
                }

                $lines[] = '-- ----------------------------------------------------------';
                $lines[] = "-- Estructura y datos de la tabla `{$table}`";
                $lines[] = '-- ----------------------------------------------------------';
                $lines[] = "DROP TABLE IF EXISTS `{$table}`;";
                $lines[] = ($createStmt['Create Table'] ?? '') . ';';
                $lines[] = '';

                $rows = $this->db->query("SELECT * FROM `{$table}`")->fetchAll();
                $this->appendInsertLines($lines, $table, $rows, false);
                continue;
            }

            try {
                $rows = $this->db->query("SELECT * FROM `{$table}`")->fetchAll();
            } catch (Throwable) {
                continue;
            }

            if (empty($rows)) {
                continue;
            }

            $lines[] = '-- ----------------------------------------------------------';
            $lines[] = "-- Datos de la tabla `{$table}`";
            $lines[] = '-- ----------------------------------------------------------';
            $this->appendInsertLines($lines, $table, $rows, true);
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = '';

        return implode("\n", $lines);
    }

    private function generatePersonalSqlDump(bool $includeUsers): string
    {
        $lines = [];
        $lines[] = '-- ==========================================================';
        $lines[] = '-- Respaldo SQL Espacios Personales - Sistema Himnario';
        $lines[] = '-- Modo: Solo datos (INSERT IGNORE, sin DROP/CREATE TABLE)';
        $lines[] = '-- Contenido: ' . ($includeUsers ? 'Completo (incluye usuarios personales y favoritos)' : 'Himnario y parámetros personales');
        $lines[] = '-- Generado el: ' . date('Y-m-d H:i:s');
        $lines[] = '-- ==========================================================';
        $lines[] = '';
        $lines[] = 'SET NAMES utf8mb4;';
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $lines[] = '';

        $queries = [
            'parametro'     => 'SELECT * FROM parametro WHERE id_iglesia IS NULL',
            'autor'         => 'SELECT * FROM autor WHERE id_iglesia IS NULL',
            'tag'           => 'SELECT * FROM tag WHERE id_iglesia IS NULL',
            'cancion'       => 'SELECT * FROM cancion WHERE id_iglesia IS NULL',
            'autor_cancion' => 'SELECT ac.* FROM autor_cancion ac INNER JOIN cancion c ON c.id = ac.id_cancion WHERE c.id_iglesia IS NULL',
            'cancion_tag'   => 'SELECT ct.* FROM cancion_tag ct INNER JOIN cancion c ON c.id = ct.id_cancion WHERE c.id_iglesia IS NULL',
            'cancion_mix'   => 'SELECT cm.* FROM cancion_mix cm INNER JOIN cancion c ON c.id = cm.id_cancion_mix WHERE c.id_iglesia IS NULL',
        ];

        if ($includeUsers) {
            $queries = array_merge([
                'usuario'        => "SELECT DISTINCT u.* FROM usuario u INNER JOIN usuario_perfil up ON up.id_usuario = u.id INNER JOIN rol r ON r.id = up.id_rol WHERE r.ambito = 'PERSONAL'",
                'usuario_perfil' => "SELECT up.* FROM usuario_perfil up INNER JOIN rol r ON r.id = up.id_rol WHERE r.ambito = 'PERSONAL'",
            ], $queries, [
                'cancion_favorito' => 'SELECT cf.* FROM cancion_favorito cf INNER JOIN cancion c ON c.id = cf.id_cancion WHERE c.id_iglesia IS NULL',
            ]);
        }

        foreach ($queries as $table => $sql) {
            try {
                $rows = $this->db->query($sql)->fetchAll();
            } catch (Throwable) {
                continue;
            }

            if (empty($rows)) {
                continue;
            }

            $lines[] = '-- ----------------------------------------------------------';
            $lines[] = "-- Datos de la tabla `{$table}` (espacios personales)";
            $lines[] = '-- ----------------------------------------------------------';
            $this->appendInsertLines($lines, $table, $rows, true);
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = '';

        return implode("\n", $lines);
    }

    private function generateChurchSqlDump(int $churchId, bool $includeUsers): string
    {
        $stmt = $this->db->prepare('SELECT nombre FROM iglesia WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $churchId]);
        $churchName = (string) ($stmt->fetchColumn() ?: "Iglesia #{$churchId}");

        $lines = [];
        $lines[] = '-- ==========================================================';
        $lines[] = '-- Respaldo SQL por Iglesia - Sistema Himnario';
        $lines[] = "-- Iglesia: {$churchName} (ID: {$churchId})";
        $lines[] = '-- Modo: Solo datos (INSERT IGNORE, sin DROP/CREATE TABLE)';
        $lines[] = '-- Contenido: ' . ($includeUsers ? 'Completo (incluye usuarios y favoritos)' : 'Himnario y parámetros de la iglesia');
        $lines[] = '-- Generado el: ' . date('Y-m-d H:i:s');
        $lines[] = '-- ==========================================================';
        $lines[] = '';
        $lines[] = 'SET NAMES utf8mb4;';
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $lines[] = '';

        $queries = [
            'iglesia'       => 'SELECT * FROM iglesia WHERE id = :ig',
            'parametro'     => 'SELECT * FROM parametro WHERE id_iglesia = :ig',
            'autor'         => 'SELECT * FROM autor WHERE id_iglesia = :ig',
            'tag'           => 'SELECT * FROM tag WHERE id_iglesia = :ig',
            'cancion'       => 'SELECT * FROM cancion WHERE id_iglesia = :ig',
            'autor_cancion' => 'SELECT ac.* FROM autor_cancion ac INNER JOIN cancion c ON c.id = ac.id_cancion WHERE c.id_iglesia = :ig',
            'cancion_tag'   => 'SELECT ct.* FROM cancion_tag ct INNER JOIN cancion c ON c.id = ct.id_cancion WHERE c.id_iglesia = :ig',
            'cancion_mix'   => 'SELECT cm.* FROM cancion_mix cm INNER JOIN cancion c ON c.id = cm.id_cancion_mix WHERE c.id_iglesia = :ig',
        ];

        if ($includeUsers) {
            $queries = array_merge([
                'usuario'        => 'SELECT DISTINCT u.* FROM usuario u INNER JOIN usuario_perfil up ON up.id_usuario = u.id WHERE up.id_iglesia = :ig',
                'usuario_perfil' => 'SELECT * FROM usuario_perfil WHERE id_iglesia = :ig',
            ], $queries, [
                'cancion_favorito' => 'SELECT cf.* FROM cancion_favorito cf INNER JOIN cancion c ON c.id = cf.id_cancion WHERE c.id_iglesia = :ig',
            ]);
        }

        foreach ($queries as $table => $sql) {
            try {
                $qStmt = $this->db->prepare($sql);
                $qStmt->execute(['ig' => $churchId]);
                $rows = $qStmt->fetchAll();
            } catch (Throwable) {
                continue;
            }

            if (empty($rows)) {
                continue;
            }

            $lines[] = '-- ----------------------------------------------------------';
            $lines[] = "-- Datos de la tabla `{$table}` (iglesia #{$churchId})";
            $lines[] = '-- ----------------------------------------------------------';
            $this->appendInsertLines($lines, $table, $rows, true);
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * @param array<int, string> $lines
     * @param array<int, array<string, mixed>> $rows
     */
    private function appendInsertLines(array &$lines, string $table, array $rows, bool $ignore): void
    {
        if (empty($rows)) {
            return;
        }

        $columns = array_keys($rows[0]);
        $colList = '`' . implode('`, `', $columns) . '`';
        $prefix  = $ignore ? 'INSERT IGNORE INTO' : 'INSERT INTO';

        foreach ($rows as $row) {
            $values = [];
            foreach ($row as $val) {
                if ($val === null) {
                    $values[] = 'NULL';
                } elseif (is_int($val) || is_float($val)) {
                    $values[] = (string) $val;
                } else {
                    $values[] = $this->db->quote((string) $val);
                }
            }

            $lines[] = "{$prefix} `{$table}` ({$colList}) VALUES (" . implode(', ', $values) . ');';
        }

        $lines[] = '';
    }
}

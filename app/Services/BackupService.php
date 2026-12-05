<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\UserRepository;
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
        'parametro',
        'biblia',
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

    public function getTablesSummary(): array
    {
        $summary = [];

        foreach (self::TABLES as $table) {
            try {
                $count = (int) $this->db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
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

    public function getDashboardStats(?int $onlyUserId = null): array
    {
        $totalSongs = (int) $this->db->query(
            'SELECT COUNT(*) FROM cancion WHERE activo = 1 AND vigencia = 1'
        )->fetchColumn();

        $totalAuthors = (int) $this->db->query(
            'SELECT COUNT(*) FROM autor WHERE activo = 1 AND vigencia = 1'
        )->fetchColumn();

        $totalUsers = (int) $this->db->query(
            'SELECT COUNT(*) FROM usuario WHERE activo = 1 AND vigencia = 1'
        )->fetchColumn();

        $totalTags = 0;
        try {
            \App\Repositories\TagRepository::ensureTables($this->db);
            $totalTags = (int) $this->db->query(
                'SELECT COUNT(*) FROM tag WHERE activo = 1 AND vigencia = 1'
            )->fetchColumn();
        } catch (Throwable) {
            $totalTags = 0;
        }

        // Conteo por tipo de canción (Alabanza, Coro, Himno, Mix, etc.)
        $byType = $this->db->query(
            'SELECT tc.id, tc.nombre, COUNT(c.id) AS total
             FROM tipo_cancion tc
             LEFT JOIN cancion c ON c.id_tipo_cancion = tc.id AND c.activo = 1 AND c.vigencia = 1
             WHERE tc.vigencia = 1 AND tc.activo = 1
             GROUP BY tc.id, tc.nombre
             ORDER BY total DESC, tc.nombre ASC'
        )->fetchAll();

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

        // Distribución por tono (top 8 tonos más usados)
        $byTone = [];
        try {
            $byTone = $this->db->query(
                'SELECT t.nombre AS tono, COUNT(c.id) AS total
                 FROM cancion c
                 INNER JOIN tono t ON t.id = c.id_tono AND t.vigencia = 1
                 WHERE c.activo = 1 AND c.vigencia = 1
                 GROUP BY t.id, t.nombre
                 ORDER BY total DESC, t.orden ASC
                 LIMIT 8'
            )->fetchAll();
        } catch (Throwable) {
            $byTone = [];
        }

        // Vistas totales y Top canciones más vistas
        $totalViews      = 0;
        $topViewed       = [];
        $viewsAvailable  = true;
        try {
            $totalViews = (int) $this->db->query(
                'SELECT COALESCE(SUM(vistas), 0) FROM cancion WHERE activo = 1 AND vigencia = 1'
            )->fetchColumn();

            $topViewed = $this->db->query(
                'SELECT c.id, c.codigo, c.titulo, c.vistas, tc.nombre AS tipo_nombre
                 FROM cancion c
                 INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                 WHERE c.activo = 1 AND c.vigencia = 1
                 ORDER BY c.vistas DESC, c.titulo ASC
                 LIMIT 10'
            )->fetchAll();
        } catch (Throwable) {
            $viewsAvailable = false;
        }

        // Últimas canciones ingresadas
        $recentSongs = $this->db->query(
            'SELECT c.id, c.codigo, c.titulo, c.fecha_cre, tc.nombre AS tipo_nombre
             FROM cancion c
             INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
             WHERE c.activo = 1 AND c.vigencia = 1
             ORDER BY c.fecha_cre DESC, c.id DESC
             LIMIT 6'
        )->fetchAll();

        $userActivity = $this->getUserActivityStats($onlyUserId);

        return [
            'total_songs'     => $totalSongs,
            'total_authors'   => $totalAuthors,
            'total_users'     => $totalUsers,
            'total_tags'      => $totalTags,
            'alabanzas_count' => $alabanzasCount,
            'coros_count'     => $corosCount,
            'himnos_count'    => $himnosCount,
            'total_views'     => $totalViews,
            'views_available' => $viewsAvailable,
            'by_type'         => $byType,
            'by_tone'         => $byTone,
            'top_viewed'      => $topViewed,
            'recent_songs'    => $recentSongs,
            'user_activity'   => $userActivity,
        ];
    }

    private function getUserActivityStats(?int $onlyUserId = null): array
    {
        $users = (new UserRepository())->findAll();
        if ($onlyUserId !== null) {
            $users = array_values(array_filter(
                $users,
                static fn(array $u): bool => (int) ($u['id'] ?? 0) === $onlyUserId
            ));
        }
        if (empty($users)) {
            return [];
        }

        $songsByUser = [];
        try {
            if ($onlyUserId !== null) {
                $stmt = $this->db->prepare(
                    'SELECT c.id, c.codigo, c.titulo, c.usuario_cre, c.usuario_mod, tc.nombre AS tipo_nombre
                     FROM cancion c
                     INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                     WHERE c.activo = 1
                       AND c.vigencia = 1
                       AND (c.usuario_cre = :uid_cre OR c.usuario_mod = :uid_mod)
                     ORDER BY COALESCE(c.fecha_mod, c.fecha_cre) DESC, c.id DESC'
                );
                $stmt->execute([
                    'uid_cre' => $onlyUserId,
                    'uid_mod' => $onlyUserId,
                ]);
                $songRows = $stmt->fetchAll();
            } else {
                $songRows = $this->db->query(
                    'SELECT c.id, c.codigo, c.titulo, c.usuario_cre, c.usuario_mod, tc.nombre AS tipo_nombre
                     FROM cancion c
                     INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                     WHERE c.activo = 1
                       AND c.vigencia = 1
                       AND (c.usuario_cre IS NOT NULL OR c.usuario_mod IS NOT NULL)
                     ORDER BY COALESCE(c.fecha_mod, c.fecha_cre) DESC, c.id DESC'
                )->fetchAll();
            }

            foreach ($songRows as $row) {
                $songId   = (int) $row['id'];
                $creId    = isset($row['usuario_cre']) && $row['usuario_cre'] !== null ? (int) $row['usuario_cre'] : 0;
                $modId    = isset($row['usuario_mod']) && $row['usuario_mod'] !== null ? (int) $row['usuario_mod'] : 0;
                $baseInfo = [
                    'id'          => $songId,
                    'codigo'      => (string) ($row['codigo'] ?? ''),
                    'titulo'      => (string) ($row['titulo'] ?? ''),
                    'tipo_nombre' => (string) ($row['tipo_nombre'] ?? ''),
                    'created'     => false,
                    'edited'      => false,
                ];

                if ($creId > 0) {
                    if (!isset($songsByUser[$creId][$songId])) {
                        $songsByUser[$creId][$songId] = $baseInfo;
                    }
                    $songsByUser[$creId][$songId]['created'] = true;
                }

                if ($modId > 0) {
                    if (!isset($songsByUser[$modId][$songId])) {
                        $songsByUser[$modId][$songId] = $baseInfo;
                    }
                    $songsByUser[$modId][$songId]['edited'] = true;
                }
            }
        } catch (Throwable) {
            $songsByUser = [];
        }

        $result = [];
        foreach ($users as $u) {
            $uid      = (int) $u['id'];
            $fullName = trim(($u['nombres'] ?? '') . ' ' . ($u['paterno'] ?? '') . ' ' . ($u['materno'] ?? ''));
            $songs    = isset($songsByUser[$uid]) ? array_values($songsByUser[$uid]) : [];

            $result[] = [
                'id'             => $uid,
                'usuario'        => (string) ($u['usuario'] ?? ''),
                'nombre'         => $fullName !== '' ? $fullName : (string) ($u['usuario'] ?? ''),
                'rol_nombre'     => (string) ($u['rol_nombre'] ?? ''),
                'activo'         => (int) ($u['activo'] ?? 0),
                'ingresos'       => (int) ($u['ingresos'] ?? 0),
                'cambios'        => (int) ($u['cambios'] ?? 0),
                'ultimo_ingreso' => $u['ultimo_ingreso'] ?? null,
                'songs'          => $songs,
            ];
        }

        return $result;
    }

    public function generateSqlDump(bool $includeUsers = false): string
    {
        $tablesToExport = $includeUsers
            ? self::TABLES
            : ['iglesia', 'parametro', 'biblia', 'tipo_cancion', 'autor', 'tag', 'tono', 'cancion', 'autor_cancion', 'cancion_tag', 'cancion_mix'];

        $lines = [];
        $lines[] = '-- ==========================================================';
        $lines[] = '-- Respaldo SQL - Sistema Himnario';
        $lines[] = '-- Generado el: ' . date('Y-m-d H:i:s');
        $lines[] = '-- ==========================================================';
        $lines[] = '';
        $lines[] = 'SET NAMES utf8mb4;';
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $lines[] = '';

        foreach ($tablesToExport as $table) {
            try {
                $createStmt = $this->db->query("SHOW CREATE TABLE `{$table}`")->fetch();
            } catch (Throwable) {
                continue;
            }

            $lines[] = "-- ----------------------------------------------------------";
            $lines[] = "-- Estructura y datos de la tabla `{$table}`";
            $lines[] = "-- ----------------------------------------------------------";
            $lines[] = "DROP TABLE IF EXISTS `{$table}`;";
            $lines[] = ($createStmt['Create Table'] ?? '') . ';';
            $lines[] = '';

            $rows = $this->db->query("SELECT * FROM `{$table}`")->fetchAll();

            if (!empty($rows)) {
                $columns = array_keys($rows[0]);
                $colList = '`' . implode('`, `', $columns) . '`';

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

                    $lines[] = "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $values) . ");";
                }

                $lines[] = '';
            }
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = '';

        return implode("\n", $lines);
    }
}

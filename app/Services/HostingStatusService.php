<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\ParameterRepository;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

final class HostingStatusService
{
    public static function projectRoot(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * Recopila el estado completo de almacenamiento, base de datos, cuota de hosting y límites PHP.
     *
     * @return array<string, mixed>
     */
    public static function collect(): array
    {
        $root = self::projectRoot();

        $audiosDir       = $root . '/public/assets/uploads/audios';
        $backgroundsDir  = $root . '/public/assets/uploads/fondos';
        $screensaversDir = $root . '/public/assets/uploads/salvapantallas';
        $globalImgDir    = $root . '/public/assets/img';
        $biblesDir       = BibleService::resolveBiblesDir();
        $logsDir         = $root . '/storage/logs';

        $audiosStat = self::measureDirectory($audiosDir);

        $bgStat    = self::measureDirectory($backgroundsDir);
        $ssStat    = self::measureDirectory($screensaversDir);
        $imgStat   = self::measureDirectory($globalImgDir);
        $mediaStat = [
            'bytes' => $bgStat['bytes'] + $ssStat['bytes'] + $imgStat['bytes'],
            'files' => $bgStat['files'] + $ssStat['files'] + $imgStat['files'],
        ];

        $biblesStat = self::measureDirectory($biblesDir);
        $logsStat   = self::measureDirectory($logsDir);

        $excludedForApp = [
            '.git',
            '.vscode',
            'node_modules',
            'public/assets/uploads/audios',
            'public/assets/uploads/fondos',
            'public/assets/uploads/salvapantallas',
            'public/assets/img',
            'storage/bibles',
            'storage/logs',
        ];
        $appCodeStat = self::measureDirectory($root, $excludedForApp);

        $appTotalBytes = $audiosStat['bytes']
            + $mediaStat['bytes']
            + $biblesStat['bytes']
            + $logsStat['bytes']
            + $appCodeStat['bytes'];

        $appTotalFiles = $audiosStat['files']
            + $mediaStat['files']
            + $biblesStat['files']
            + $logsStat['files']
            + $appCodeStat['files'];

        $dbInfo         = self::collectDatabaseInfo();
        $footprintBytes = $appTotalBytes + (int) $dbInfo['total_bytes'];

        $configuredMb = 0;
        try {
            $configuredMb = (new ParameterRepository())->getInt('HOSTING_CUOTA_MB', 0);
        } catch (Throwable) {
            $configuredMb = 0;
        }

        $serverDisk = self::detectServerDisk($root);
        $quota      = self::resolveQuota($configuredMb, $footprintBytes, $serverDisk);

        $breakdown = [
            [
                'key'   => 'audios',
                'label' => 'Audios de canciones',
                'icon'  => 'bi-volume-up',
                'color' => 'primary',
                'bytes' => $audiosStat['bytes'],
                'count' => $audiosStat['files'],
                'unit'  => $audiosStat['files'] === 1 ? 'archivo' : 'archivos',
            ],
            [
                'key'   => 'media',
                'label' => 'Fondos y salvapantallas',
                'icon'  => 'bi-film',
                'color' => 'info',
                'bytes' => $mediaStat['bytes'],
                'count' => $mediaStat['files'],
                'unit'  => $mediaStat['files'] === 1 ? 'archivo' : 'archivos',
            ],
            [
                'key'   => 'bibles',
                'label' => 'Biblias JSON',
                'icon'  => 'bi-book',
                'color' => 'success',
                'bytes' => $biblesStat['bytes'],
                'count' => $biblesStat['files'],
                'unit'  => $biblesStat['files'] === 1 ? 'archivo' : 'archivos',
            ],
            [
                'key'   => 'logs',
                'label' => 'Logs del sistema',
                'icon'  => 'bi-journal-text',
                'color' => 'warning',
                'bytes' => $logsStat['bytes'],
                'count' => $logsStat['files'],
                'unit'  => $logsStat['files'] === 1 ? 'archivo' : 'archivos',
            ],
            [
                'key'   => 'app',
                'label' => 'Código y assets de la app',
                'icon'  => 'bi-code-square',
                'color' => 'secondary',
                'bytes' => $appCodeStat['bytes'],
                'count' => $appCodeStat['files'],
                'unit'  => $appCodeStat['files'] === 1 ? 'archivo' : 'archivos',
            ],
            [
                'key'   => 'database',
                'label' => 'Base de datos MySQL',
                'icon'  => 'bi-database',
                'color' => 'danger',
                'bytes' => (int) $dbInfo['total_bytes'],
                'count' => (int) $dbInfo['tables_count'],
                'unit'  => (int) $dbInfo['tables_count'] === 1 ? 'tabla' : 'tablas',
            ],
        ];

        foreach ($breakdown as &$item) {
            $item['share_percent'] = $footprintBytes > 0
                ? round(($item['bytes'] / $footprintBytes) * 100, 1)
                : 0.0;
        }
        unset($item);

        return [
            'footprint_bytes' => $footprintBytes,
            'app_total_bytes' => $appTotalBytes,
            'app_total_files' => $appTotalFiles,
            'breakdown'       => $breakdown,
            'database'        => $dbInfo,
            'quota'           => $quota,
            'server_disk'     => $serverDisk,
            'php'             => self::collectPhpLimits(),
        ];
    }

    /**
     * Mide el uso de disco en uploads (audios, fondos y salvapantallas) para un scopeKey puntual
     * (por ejemplo: iglesia_1, personal_5, personal_global).
     *
     * @return array{bytes:int, files:int, audios_bytes:int, audios_files:int, backgrounds_bytes:int, backgrounds_files:int, screensavers_bytes:int, screensavers_files:int}
     */
    public static function measureScopeStorage(string $scopeKey): array
    {
        $cleanKey = preg_replace('/[^a-zA-Z0-9_-]/', '', $scopeKey) ?? '';
        if ($cleanKey === '') {
            return self::emptyStorageBreakdown();
        }

        $uploadsRoot = self::projectRoot() . '/public/assets/uploads';
        $audios      = self::measureDirectory($uploadsRoot . '/audios/' . $cleanKey);
        $backgrounds = self::measureDirectory($uploadsRoot . '/fondos/' . $cleanKey);
        $screensaver = self::measureDirectory($uploadsRoot . '/salvapantallas/' . $cleanKey);

        return [
            'bytes'              => $audios['bytes'] + $backgrounds['bytes'] + $screensaver['bytes'],
            'files'              => $audios['files'] + $backgrounds['files'] + $screensaver['files'],
            'audios_bytes'       => $audios['bytes'],
            'audios_files'       => $audios['files'],
            'backgrounds_bytes'  => $backgrounds['bytes'],
            'backgrounds_files'  => $backgrounds['files'],
            'screensavers_bytes' => $screensaver['bytes'],
            'screensavers_files' => $screensaver['files'],
        ];
    }

    /**
     * Mide el uso de disco acumulado de todos los espacios personales (directorios personal_*).
     *
     * @return array{bytes:int, files:int, audios_bytes:int, audios_files:int, backgrounds_bytes:int, backgrounds_files:int, screensavers_bytes:int, screensavers_files:int}
     */
    public static function measureAllPersonalStorage(): array
    {
        $uploadsRoot = self::projectRoot() . '/public/assets/uploads';
        $audios      = self::measurePrefixedSubdirectories($uploadsRoot . '/audios', 'personal_');
        $backgrounds = self::measurePrefixedSubdirectories($uploadsRoot . '/fondos', 'personal_');
        $screensaver = self::measurePrefixedSubdirectories($uploadsRoot . '/salvapantallas', 'personal_');

        return [
            'bytes'              => $audios['bytes'] + $backgrounds['bytes'] + $screensaver['bytes'],
            'files'              => $audios['files'] + $backgrounds['files'] + $screensaver['files'],
            'audios_bytes'       => $audios['bytes'],
            'audios_files'       => $audios['files'],
            'backgrounds_bytes'  => $backgrounds['bytes'],
            'backgrounds_files'  => $backgrounds['files'],
            'screensavers_bytes' => $screensaver['bytes'],
            'screensavers_files' => $screensaver['files'],
        ];
    }

    /**
     * Mide el uso de disco acumulado de todos los uploads (todas las iglesias y espacios personales).
     *
     * @return array{bytes:int, files:int, audios_bytes:int, audios_files:int, backgrounds_bytes:int, backgrounds_files:int, screensavers_bytes:int, screensavers_files:int}
     */
    public static function measureAllUploadsStorage(): array
    {
        $uploadsRoot = self::projectRoot() . '/public/assets/uploads';
        $audios      = self::measureDirectory($uploadsRoot . '/audios');
        $backgrounds = self::measureDirectory($uploadsRoot . '/fondos');
        $screensaver = self::measureDirectory($uploadsRoot . '/salvapantallas');

        return [
            'bytes'              => $audios['bytes'] + $backgrounds['bytes'] + $screensaver['bytes'],
            'files'              => $audios['files'] + $backgrounds['files'] + $screensaver['files'],
            'audios_bytes'       => $audios['bytes'],
            'audios_files'       => $audios['files'],
            'backgrounds_bytes'  => $backgrounds['bytes'],
            'backgrounds_files'  => $backgrounds['files'],
            'screensavers_bytes' => $screensaver['bytes'],
            'screensavers_files' => $screensaver['files'],
        ];
    }

    /**
     * Resuelve y mide el uso de disco en uploads según el ámbito activo del usuario.
     *
     * @return array{bytes:int, files:int, audios_bytes:int, audios_files:int, backgrounds_bytes:int, backgrounds_files:int, screensavers_bytes:int, screensavers_files:int}
     */
    public static function measureStorageForContext(?int $churchId, ?int $personalOwnerId, bool $onlyAllPersonal): array
    {
        if ($personalOwnerId !== null && $personalOwnerId > 0) {
            return self::measureScopeStorage('personal_' . $personalOwnerId);
        }

        if ($onlyAllPersonal) {
            return self::measureAllPersonalStorage();
        }

        if ($churchId !== null && $churchId > 0) {
            return self::measureScopeStorage('iglesia_' . $churchId);
        }

        return self::measureAllUploadsStorage();
    }

    /**
     * @return array{bytes:int, files:int, audios_bytes:int, audios_files:int, backgrounds_bytes:int, backgrounds_files:int, screensavers_bytes:int, screensavers_files:int}
     */
    private static function emptyStorageBreakdown(): array
    {
        return [
            'bytes'              => 0,
            'files'              => 0,
            'audios_bytes'       => 0,
            'audios_files'       => 0,
            'backgrounds_bytes'  => 0,
            'backgrounds_files'  => 0,
            'screensavers_bytes' => 0,
            'screensavers_files' => 0,
        ];
    }

    /**
     * Mide todos los subdirectorios directos dentro de $parentDir cuyo nombre comienza con $prefix.
     *
     * @return array{bytes:int, files:int}
     */
    private static function measurePrefixedSubdirectories(string $parentDir, string $prefix): array
    {
        if (!is_dir($parentDir) || !is_readable($parentDir)) {
            return ['bytes' => 0, 'files' => 0];
        }

        $entries = @scandir($parentDir);
        if (!is_array($entries)) {
            return ['bytes' => 0, 'files' => 0];
        }

        $bytes = 0;
        $files = 0;
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || !str_starts_with($entry, $prefix)) {
                continue;
            }
            $subPath = $parentDir . '/' . $entry;
            if (!is_dir($subPath)) {
                continue;
            }
            $stat   = self::measureDirectory($subPath);
            $bytes += $stat['bytes'];
            $files += $stat['files'];
        }

        return ['bytes' => $bytes, 'files' => $files];
    }

    /**
     * @param string[] $excludedRelPaths Rutas relativas desde $dir a omitir
     * @return array{bytes:int, files:int}
     */
    private static function measureDirectory(string $dir, array $excludedRelPaths = []): array
    {
        if (!is_dir($dir) || !is_readable($dir)) {
            return ['bytes' => 0, 'files' => 0];
        }

        $normalizedBase = rtrim(str_replace('\\', '/', $dir), '/');
        $excludedMap    = [];
        foreach ($excludedRelPaths as $rel) {
            $clean = trim(str_replace('\\', '/', $rel), '/');
            if ($clean !== '') {
                $excludedMap[$clean] = true;
            }
        }

        $bytes = 0;
        $files = 0;

        try {
            $dirIter = new RecursiveDirectoryIterator(
                $dir,
                FilesystemIterator::SKIP_DOTS
            );

            $filterIter = new \RecursiveCallbackFilterIterator(
                $dirIter,
                static function (\SplFileInfo $current) use ($normalizedBase, $excludedMap): bool {
                    $name = $current->getFilename();
                    if ($name === '.DS_Store' || $name === 'Thumbs.db') {
                        return false;
                    }
                    if (empty($excludedMap)) {
                        return true;
                    }
                    $full = str_replace('\\', '/', $current->getPathname());
                    $rel  = ltrim(substr($full, strlen($normalizedBase)), '/');
                    return !isset($excludedMap[$rel]);
                }
            );

            $iterator = new RecursiveIteratorIterator(
                $filterIter,
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($iterator as $fileInfo) {
                if (!$fileInfo instanceof \SplFileInfo || !$fileInfo->isFile() || $fileInfo->isLink()) {
                    continue;
                }
                $size = @filesize($fileInfo->getPathname());
                if ($size !== false && $size >= 0) {
                    $bytes += (int) $size;
                }
                $files++;
            }
        } catch (Throwable) {
            return ['bytes' => $bytes, 'files' => $files];
        }

        return ['bytes' => $bytes, 'files' => $files];
    }

    /**
     * @return array{available:bool, name:string, tables_count:int, rows_estimate:int, data_bytes:int, index_bytes:int, total_bytes:int, top_tables:array<int, array{name:string, rows:int, total_bytes:int}>}
     */
    private static function collectDatabaseInfo(): array
    {
        $empty = [
            'available'     => false,
            'name'          => '',
            'tables_count'  => 0,
            'rows_estimate' => 0,
            'data_bytes'    => 0,
            'index_bytes'   => 0,
            'total_bytes'   => 0,
            'top_tables'    => [],
        ];

        try {
            $db     = Database::getConnection();
            $dbName = (string) ($db->query('SELECT DATABASE()')->fetchColumn() ?: '');

            $summary = $db->query(
                'SELECT
                    COUNT(*) AS tables_count,
                    COALESCE(SUM(TABLE_ROWS), 0) AS rows_estimate,
                    COALESCE(SUM(DATA_LENGTH), 0) AS data_bytes,
                    COALESCE(SUM(INDEX_LENGTH), 0) AS index_bytes,
                    COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) AS total_bytes
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()'
            )->fetch();

            if ($summary === false) {
                return $empty + ['name' => $dbName];
            }

            $topRows = $db->query(
                'SELECT
                    TABLE_NAME AS table_name,
                    COALESCE(TABLE_ROWS, 0) AS table_rows,
                    COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) AS total_bytes
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()
                 ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC
                 LIMIT 5'
            )->fetchAll();

            $topTables = [];
            foreach ($topRows as $row) {
                $topTables[] = [
                    'name'        => (string) ($row['table_name'] ?? ''),
                    'rows'        => (int) ($row['table_rows'] ?? 0),
                    'total_bytes' => (int) ($row['total_bytes'] ?? 0),
                ];
            }

            return [
                'available'     => true,
                'name'          => $dbName,
                'tables_count'  => (int) ($summary['tables_count'] ?? 0),
                'rows_estimate' => (int) ($summary['rows_estimate'] ?? 0),
                'data_bytes'    => (int) ($summary['data_bytes'] ?? 0),
                'index_bytes'   => (int) ($summary['index_bytes'] ?? 0),
                'total_bytes'   => (int) ($summary['total_bytes'] ?? 0),
                'top_tables'    => $topTables,
            ];
        } catch (Throwable) {
            return $empty;
        }
    }

    /**
     * @return array{available:bool, total_bytes:float, free_bytes:float, used_bytes:float}
     */
    private static function detectServerDisk(string $path): array
    {
        $total = false;
        $free  = false;

        if (function_exists('disk_total_space')) {
            try {
                $total = @disk_total_space($path);
            } catch (Throwable) {
                $total = false;
            }
        }
        if (function_exists('disk_free_space')) {
            try {
                $free = @disk_free_space($path);
            } catch (Throwable) {
                $free = false;
            }
        }

        if ($total !== false && $free !== false && $total > 0 && $free >= 0) {
            $used = max(0.0, (float) $total - (float) $free);
            return [
                'available'   => true,
                'total_bytes' => (float) $total,
                'free_bytes'  => (float) $free,
                'used_bytes'  => $used,
            ];
        }

        return [
            'available'   => false,
            'total_bytes' => 0.0,
            'free_bytes'  => 0.0,
            'used_bytes'  => 0.0,
        ];
    }

    /**
     * @param array{available:bool, total_bytes:float, free_bytes:float, used_bytes:float} $serverDisk
     * @return array{source:string, configured_mb:int, total_bytes:float, used_bytes:float, free_bytes:?float, percent:?int, over_quota:bool}
     */
    private static function resolveQuota(int $configuredMb, int $footprintBytes, array $serverDisk): array
    {
        if ($configuredMb > 0) {
            $totalBytes = (float) $configuredMb * 1024.0 * 1024.0;
            $usedBytes  = (float) $footprintBytes;
            $freeBytes  = max(0.0, $totalBytes - $usedBytes);
            $percent    = $totalBytes > 0 ? min(100, (int) round(($usedBytes / $totalBytes) * 100)) : 0;

            return [
                'source'        => 'parameter',
                'configured_mb' => $configuredMb,
                'total_bytes'   => $totalBytes,
                'used_bytes'    => $usedBytes,
                'free_bytes'    => $freeBytes,
                'percent'       => $percent,
                'over_quota'    => $usedBytes > $totalBytes,
            ];
        }

        if (!empty($serverDisk['available']) && $serverDisk['total_bytes'] > 0) {
            $totalBytes = (float) $serverDisk['total_bytes'];
            $usedBytes  = (float) $serverDisk['used_bytes'];
            $freeBytes  = (float) $serverDisk['free_bytes'];
            $percent    = min(100, (int) round(($usedBytes / $totalBytes) * 100));

            return [
                'source'        => 'server',
                'configured_mb' => 0,
                'total_bytes'   => $totalBytes,
                'used_bytes'    => $usedBytes,
                'free_bytes'    => $freeBytes,
                'percent'       => $percent,
                'over_quota'    => false,
            ];
        }

        return [
            'source'        => 'unavailable',
            'configured_mb' => 0,
            'total_bytes'   => 0.0,
            'used_bytes'    => (float) $footprintBytes,
            'free_bytes'    => null,
            'percent'       => null,
            'over_quota'    => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function collectPhpLimits(): array
    {
        $uploadRaw = (string) (ini_get('upload_max_filesize') ?: '—');
        $postRaw   = (string) (ini_get('post_max_size') ?: '—');
        $memRaw    = (string) (ini_get('memory_limit') ?: '—');
        $execRaw   = (int) (ini_get('max_execution_time') ?: 0);
        $filesRaw  = (int) (ini_get('max_file_uploads') ?: 0);

        $uploadBytes = self::parseIniBytes($uploadRaw);
        $postBytes   = self::parseIniBytes($postRaw);

        $effectiveBytes = null;
        if ($uploadBytes > 0 && $postBytes > 0) {
            $effectiveBytes = min($uploadBytes, $postBytes);
        } elseif ($uploadBytes > 0) {
            $effectiveBytes = $uploadBytes;
        } elseif ($postBytes > 0) {
            $effectiveBytes = $postBytes;
        }

        return [
            'version'                => PHP_VERSION,
            'upload_max_filesize'    => $uploadRaw,
            'upload_max_bytes'       => $uploadBytes,
            'post_max_size'          => $postRaw,
            'post_max_bytes'         => $postBytes,
            'effective_upload_bytes' => $effectiveBytes,
            'memory_limit'           => $memRaw,
            'max_execution_time'     => $execRaw,
            'max_file_uploads'       => $filesRaw,
        ];
    }

    public static function parseIniBytes(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-1') {
            return 0;
        }
        if (!preg_match('/^(\d+(?:\.\d+)?)\s*([kmgt])?b?$/i', $trimmed, $m)) {
            return 0;
        }
        $num  = (float) $m[1];
        $unit = strtolower((string) ($m[2] ?? ''));
        return match ($unit) {
            't'     => (int) round($num * 1024 * 1024 * 1024 * 1024),
            'g'     => (int) round($num * 1024 * 1024 * 1024),
            'm'     => (int) round($num * 1024 * 1024),
            'k'     => (int) round($num * 1024),
            default => (int) round($num),
        };
    }

    public static function formatBytes(int|float $bytes): string
    {
        $b = max(0.0, (float) $bytes);
        if ($b >= 1024 * 1024 * 1024 * 1024) {
            return number_format($b / (1024 * 1024 * 1024 * 1024), 2, '.', '') . ' TB';
        }
        if ($b >= 1024 * 1024 * 1024) {
            return number_format($b / (1024 * 1024 * 1024), 2, '.', '') . ' GB';
        }
        if ($b >= 1024 * 1024) {
            return number_format($b / (1024 * 1024), 1, '.', '') . ' MB';
        }
        if ($b >= 1024) {
            return number_format($b / 1024, 0, '.', '') . ' KB';
        }
        return (int) round($b) . ' B';
    }
}

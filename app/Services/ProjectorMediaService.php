<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ParameterRepository;
use RuntimeException;
use Throwable;

final class ProjectorMediaService
{
    public const CATEGORY_BACKGROUNDS = 'fondos';
    public const CATEGORY_SCREENSAVERS = 'salvapantallas';

    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024;   // 5 MB
    public const MAX_VIDEO_BYTES = 15 * 1024 * 1024;  // 15 MB

    public const MAX_FILES_BACKGROUNDS  = 1;
    public const MAX_BYTES_BACKGROUNDS  = 15 * 1024 * 1024; // 15 MB
    public const MAX_FILES_SCREENSAVERS = 1;
    public const MAX_BYTES_SCREENSAVERS = 15 * 1024 * 1024; // 15 MB

    private const ALLOWED_UPLOAD_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    private const ALLOWED_UPLOAD_VIDEO_EXT = ['mp4', 'webm'];
    private const ALLOWED_GLOBAL_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    private const ALLOWED_GLOBAL_VIDEO_EXT = ['mp4', 'webm'];

    private const MIME_MAP = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'mp4'  => ['video/mp4', 'video/quicktime', 'application/octet-stream'],
        'webm' => ['video/webm', 'video/x-matroska', 'application/octet-stream'],
    ];

    public static function publicDir(): string
    {
        return dirname(__DIR__, 2) . '/public';
    }

    public static function getMaxImageBytes(?int $churchId = null, bool $isPersonalScope = false): int
    {
        $defaultMb = (int) round(self::MAX_IMAGE_BYTES / (1024 * 1024));
        try {
            $mb = (new ParameterRepository())->getIntForScope('MEDIA_IMAGEN_MAX_MB', $defaultMb, $churchId, $isPersonalScope);
            return max(1, min(50, $mb)) * 1024 * 1024;
        } catch (Throwable) {
            return self::MAX_IMAGE_BYTES;
        }
    }

    public static function getMaxVideoBytes(?int $churchId = null, bool $isPersonalScope = false): int
    {
        $defaultMb = (int) round(self::MAX_VIDEO_BYTES / (1024 * 1024));
        try {
            $mb = (new ParameterRepository())->getIntForScope('MEDIA_VIDEO_MAX_MB', $defaultMb, $churchId, $isPersonalScope);
            return max(1, min(200, $mb)) * 1024 * 1024;
        } catch (Throwable) {
            return self::MAX_VIDEO_BYTES;
        }
    }

    public static function resolveScopeKey(?int $churchId, ?int $personalUserId): string
    {
        if ($churchId !== null && $churchId > 0) {
            return 'iglesia_' . $churchId;
        }
        if ($personalUserId !== null && $personalUserId > 0) {
            return 'personal_' . $personalUserId;
        }
        return 'personal_global';
    }

    public static function ensureUploadsSecurity(): void
    {
        $uploadsRoot = self::publicDir() . '/assets/uploads';
        if (!is_dir($uploadsRoot)) {
            @mkdir($uploadsRoot, 0755, true);
        }

        $htaccess = $uploadsRoot . '/.htaccess';
        if (!is_file($htaccess)) {
            $rules = <<<'HTACCESS'
Options -Indexes -ExecCGI
<FilesMatch "\.(php|phtml|php3|php4|php5|php7|php8|phar|pl|py|cgi|sh|svg)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>
HTACCESS;
            @file_put_contents($htaccess, $rules . "\n");
        }

        $indexFile = $uploadsRoot . '/index.html';
        if (!is_file($indexFile)) {
            @file_put_contents($indexFile, '');
        }
    }

    /**
     * @return array<int, array{file: string, label: string, ext: string, type: string, url: string, value: string, scope: string, deletable: bool}>
     */
    public static function listBackgrounds(string $baseUrl, ?int $churchId, ?int $personalUserId): array
    {
        $items    = [];
        $scopeKey = self::resolveScopeKey($churchId, $personalUserId);
        $scopeDir = self::publicDir() . '/assets/uploads/' . self::CATEGORY_BACKGROUNDS . '/' . $scopeKey;

        if (is_dir($scopeDir)) {
            $customItems = self::scanDirectory(
                $scopeDir,
                $baseUrl . '/assets/uploads/' . self::CATEGORY_BACKGROUNDS . '/' . $scopeKey,
                'uploads/' . self::CATEGORY_BACKGROUNDS . '/' . $scopeKey . '/',
                'custom',
                true,
                false
            );
            $items = array_merge($items, $customItems);
        }

        $globalDir = self::publicDir() . '/assets/img';
        if (is_dir($globalDir)) {
            $globalItems = self::scanDirectory(
                $globalDir,
                $baseUrl . '/assets/img',
                '',
                'global',
                false,
                false
            );
            $items = array_merge($items, $globalItems);
        }

        return $items;
    }

    /**
     * @return array<int, array{file: string, label: string, ext: string, type: string, url: string, value: string, scope: string, deletable: bool}>
     */
    public static function listScreensavers(string $baseUrl, ?int $churchId, ?int $personalUserId): array
    {
        $items    = [];
        $scopeKey = self::resolveScopeKey($churchId, $personalUserId);
        $scopeDir = self::publicDir() . '/assets/uploads/' . self::CATEGORY_SCREENSAVERS . '/' . $scopeKey;

        if (is_dir($scopeDir)) {
            $customItems = self::scanDirectory(
                $scopeDir,
                $baseUrl . '/assets/uploads/' . self::CATEGORY_SCREENSAVERS . '/' . $scopeKey,
                'uploads/' . self::CATEGORY_SCREENSAVERS . '/' . $scopeKey . '/',
                'custom',
                true,
                false
            );
            $items = array_merge($items, $customItems);
        }

        $globalDir = self::publicDir() . '/assets/img';
        if (is_dir($globalDir)) {
            $globalItems = self::scanDirectory(
                $globalDir,
                $baseUrl . '/assets/img',
                '',
                'global',
                false,
                true
            );
            $items = array_merge($items, $globalItems);
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $fileEntry
     * @return array{file: string, label: string, ext: string, type: string, url: string, value: string, scope: string, deletable: bool}
     */
    public static function upload(
        string $category,
        array $fileEntry,
        ?int $churchId,
        ?int $personalUserId,
        string $baseUrl,
        bool $unlimited = false
    ): array {
        if (!in_array($category, [self::CATEGORY_BACKGROUNDS, self::CATEGORY_SCREENSAVERS], true)) {
            throw new RuntimeException('Categoría de archivo no válida.');
        }

        if (empty($fileEntry) || !isset($fileEntry['error'])) {
            throw new RuntimeException('No se recibió ningún archivo. Verifica que no supere el tamaño máximo del servidor.');
        }

        $err = (int) $fileEntry['error'];
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::uploadErrorMessage($err));
        }

        $tmpPath = (string) ($fileEntry['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Archivo temporal inválido.');
        }

        $originalName = (string) ($fileEntry['name'] ?? '');
        $ext          = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $isImage      = in_array($ext, self::ALLOWED_UPLOAD_IMAGE_EXT, true);
        $isVideo      = in_array($ext, self::ALLOWED_UPLOAD_VIDEO_EXT, true);

        if (!$isImage && !$isVideo) {
            throw new RuntimeException('Formato no permitido. Usa JPG, PNG, WEBP, GIF, MP4 o WEBM.');
        }

        $size = (int) ($fileEntry['size'] ?? @filesize($tmpPath));
        if ($size <= 0) {
            throw new RuntimeException('El archivo está vacío.');
        }

        $isPersonalScope = ($churchId === null || $churchId <= 0);
        $maxImageBytes   = self::getMaxImageBytes($churchId, $isPersonalScope);
        $maxVideoBytes   = self::getMaxVideoBytes($churchId, $isPersonalScope);
        $maxSize         = $isVideo ? $maxVideoBytes : $maxImageBytes;
        if ($size > $maxSize) {
            $maxMb = (int) round($maxSize / (1024 * 1024));
            $label = $isVideo ? 'videos' : 'imágenes';
            throw new RuntimeException("El archivo supera el límite de {$maxMb} MB para {$label}.");
        }

        // Validación real de tipo MIME
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detectedMime = (string) @finfo_file($finfo, $tmpPath);
                @finfo_close($finfo);
                $allowedMimes = self::MIME_MAP[$ext] ?? [];
                if ($detectedMime !== '' && !in_array($detectedMime, $allowedMimes, true)) {
                    throw new RuntimeException('El contenido del archivo no coincide con su extensión.');
                }
            }
        }

        if ($isImage && function_exists('getimagesize')) {
            $imgInfo = @getimagesize($tmpPath);
            if ($imgInfo === false) {
                throw new RuntimeException('La imagen no es válida o está dañada.');
            }
        }

        self::ensureUploadsSecurity();

        $scopeKey = self::resolveScopeKey($churchId, $personalUserId);
        $targetDir = self::publicDir() . '/assets/uploads/' . $category . '/' . $scopeKey;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('No se pudo crear la carpeta de destino en el servidor.');
        }

        // Control de cuota por iglesia / usuario (1 archivo propio por sección; sin tope para Super Admin)
        if (!$unlimited) {
            $maxFiles  = $category === self::CATEGORY_SCREENSAVERS ? self::MAX_FILES_SCREENSAVERS : self::MAX_FILES_BACKGROUNDS;
            $baseTotal = $category === self::CATEGORY_SCREENSAVERS ? self::MAX_BYTES_SCREENSAVERS : self::MAX_BYTES_BACKGROUNDS;
            $maxTotal  = max($baseTotal, $maxVideoBytes, $maxImageBytes);
            [$existingCount, $existingBytes] = self::measureDirectoryUsage($targetDir);

            if ($existingCount >= $maxFiles) {
                throw new RuntimeException('Solo puedes tener 1 archivo propio a la vez. Elimina el archivo actual para subir uno nuevo.');
            }
            if (($existingBytes + $size) > $maxTotal) {
                $maxTotalMb = (int) round($maxTotal / (1024 * 1024));
                throw new RuntimeException("Superarías el límite total de {$maxTotalMb} MB para archivos propios. Elimina el actual primero.");
            }
        }

        // Nombre limpio y único
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $slug     = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $baseName) ?? '';
        $slug     = trim($slug, '-_');
        if ($slug === '') {
            $slug = $isVideo ? 'video' : 'imagen';
        }
        $slug      = substr($slug, 0, 40);
        $suffix    = substr(bin2hex(random_bytes(4)), 0, 6);
        $finalName = strtolower($slug) . '-' . $suffix . '.' . $ext;
        $destPath  = $targetDir . '/' . $finalName;

        if (!@move_uploaded_file($tmpPath, $destPath)) {
            throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
        }
        @chmod($destPath, 0644);

        $ver      = @filemtime($destPath) ?: time();
        $relValue = 'uploads/' . $category . '/' . $scopeKey . '/' . $finalName;
        $url      = $baseUrl . '/assets/' . $relValue . '?v=' . $ver;

        return [
            'file'      => $finalName,
            'label'     => $finalName,
            'ext'       => strtoupper($ext),
            'type'      => $isVideo ? 'video' : 'image',
            'url'       => $url,
            'value'     => $relValue,
            'scope'     => 'custom',
            'deletable' => true,
        ];
    }

    public static function delete(string $category, string $filename, ?int $churchId, ?int $personalUserId): string
    {
        if (!in_array($category, [self::CATEGORY_BACKGROUNDS, self::CATEGORY_SCREENSAVERS], true)) {
            throw new RuntimeException('Categoría no válida.');
        }

        $safeName = basename(trim($filename));
        if ($safeName === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $safeName)) {
            throw new RuntimeException('Nombre de archivo inválido.');
        }

        $scopeKey  = self::resolveScopeKey($churchId, $personalUserId);
        $targetDir = self::publicDir() . '/assets/uploads/' . $category . '/' . $scopeKey;
        $fullPath  = $targetDir . '/' . $safeName;

        if (!is_file($fullPath)) {
            throw new RuntimeException('El archivo no existe o no pertenece a tu espacio.');
        }

        if (!@unlink($fullPath)) {
            throw new RuntimeException('No se pudo eliminar el archivo del servidor.');
        }

        return 'uploads/' . $category . '/' . $scopeKey . '/' . $safeName;
    }

    /**
     * Sube un fondo/salvapantallas por defecto (global en public/assets/img/) — solo Super Administrador.
     * @param array<string, mixed> $fileEntry
     */
    public static function uploadGlobal(array $fileEntry, string $baseUrl): array
    {
        if (empty($fileEntry) || !isset($fileEntry['error'])) {
            throw new RuntimeException('No se recibió ningún archivo. Verifica que no supere el tamaño máximo del servidor.');
        }
        $err = (int) $fileEntry['error'];
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::uploadErrorMessage($err));
        }
        $tmpPath = (string) ($fileEntry['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Archivo temporal inválido.');
        }

        $originalName = (string) ($fileEntry['name'] ?? '');
        $ext          = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $isImage      = in_array($ext, self::ALLOWED_UPLOAD_IMAGE_EXT, true);
        $isVideo      = in_array($ext, self::ALLOWED_UPLOAD_VIDEO_EXT, true);
        if (!$isImage && !$isVideo) {
            throw new RuntimeException('Formato no permitido. Usa JPG, PNG, WEBP, GIF, MP4 o WEBM.');
        }

        $size = (int) ($fileEntry['size'] ?? @filesize($tmpPath));
        if ($size <= 0) {
            throw new RuntimeException('El archivo está vacío.');
        }
        $maxSize = $isVideo ? self::getMaxVideoBytes(null, false) : self::getMaxImageBytes(null, false);
        if ($size > $maxSize) {
            $maxMb = (int) round($maxSize / (1024 * 1024));
            $label = $isVideo ? 'videos' : 'imágenes';
            throw new RuntimeException("El archivo supera el límite de {$maxMb} MB para {$label}.");
        }

        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detectedMime = (string) @finfo_file($finfo, $tmpPath);
                @finfo_close($finfo);
                $allowedMimes = self::MIME_MAP[$ext] ?? [];
                if ($detectedMime !== '' && !in_array($detectedMime, $allowedMimes, true)) {
                    throw new RuntimeException('El contenido del archivo no coincide con su extensión.');
                }
            }
        }

        if ($isImage && function_exists('getimagesize') && @getimagesize($tmpPath) === false) {
            throw new RuntimeException('La imagen no es válida o está dañada.');
        }

        $targetDir = self::publicDir() . '/assets/img';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('No se pudo acceder a public/assets/img/.');
        }

        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $slug     = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $baseName) ?? '';
        $slug     = trim($slug, '-_');
        if ($slug === '') {
            $slug = $isVideo ? 'video' : 'imagen';
        }
        $slug      = substr($slug, 0, 40);
        $finalName = strtolower($slug) . '.' . $ext;
        if (is_file($targetDir . '/' . $finalName)) {
            $suffix    = substr(bin2hex(random_bytes(3)), 0, 5);
            $finalName = strtolower($slug) . '-' . $suffix . '.' . $ext;
        }
        $destPath = $targetDir . '/' . $finalName;

        if (!@move_uploaded_file($tmpPath, $destPath)) {
            throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
        }
        @chmod($destPath, 0644);

        $ver = @filemtime($destPath) ?: time();
        return [
            'file'  => $finalName,
            'ext'   => strtoupper($ext),
            'type'  => $isVideo ? 'video' : 'image',
            'url'   => $baseUrl . '/assets/img/' . rawurlencode($finalName) . '?v=' . $ver,
            'value' => $finalName,
        ];
    }

    /**
     * Lista fondos y salvapantallas para Super Admin.
     * - $scopeFilter === null: vista global (globales + todas las iglesias y cuentas personales).
     * - $scopeFilter === 'personal': solo subidos en espacios personales (personal_*).
     * - $scopeFilter === 'iglesia_{id}': solo subidos en esa iglesia específica.
     *
     * @return array{global: array<int, array<string, mixed>>, fondos: array<int, array<string, mixed>>, salvapantallas: array<int, array<string, mixed>>}
     */
    public static function listAllMediaForSuperAdmin(string $baseUrl, ?string $scopeFilter = null): array
    {
        $result = [
            'global'         => [],
            'fondos'         => [],
            'salvapantallas' => [],
        ];

        if ($scopeFilter === null) {
            $globalDir = self::publicDir() . '/assets/img';
            if (is_dir($globalDir)) {
                foreach (self::scanDirectory($globalDir, $baseUrl . '/assets/img', 'img/', 'global', true, true) as $item) {
                    $full = $globalDir . '/' . $item['file'];
                    $item['rel_path']  = 'img/' . $item['file'];
                    $item['scope_key'] = 'global';
                    $item['size_kb']   = (int) max(1, round((@filesize($full) ?: 0) / 1024));
                    $result['global'][] = $item;
                }
            }
        }

        foreach ([self::CATEGORY_BACKGROUNDS, self::CATEGORY_SCREENSAVERS] as $category) {
            $catDir = self::publicDir() . '/assets/uploads/' . $category;
            if (!is_dir($catDir)) {
                continue;
            }
            foreach (scandir($catDir) ?: [] as $scopeDirName) {
                if ($scopeDirName === '.' || $scopeDirName === '..' || !preg_match('/^[a-z0-9_-]+$/', $scopeDirName)) {
                    continue;
                }
                if ($scopeFilter === 'personal' && !str_starts_with($scopeDirName, 'personal_')) {
                    continue;
                }
                if ($scopeFilter !== null && $scopeFilter !== 'personal' && $scopeDirName !== $scopeFilter) {
                    continue;
                }
                $scopePath = $catDir . '/' . $scopeDirName;
                if (!is_dir($scopePath)) {
                    continue;
                }
                $urlPrefix = $baseUrl . '/assets/uploads/' . $category . '/' . $scopeDirName;
                $valPrefix = 'uploads/' . $category . '/' . $scopeDirName . '/';
                foreach (self::scanDirectory($scopePath, $urlPrefix, $valPrefix, 'custom', true, false) as $item) {
                    $full = $scopePath . '/' . $item['file'];
                    $item['rel_path']  = $valPrefix . $item['file'];
                    $item['scope_key'] = $scopeDirName;
                    $item['size_kb']   = (int) max(1, round((@filesize($full) ?: 0) / 1024));
                    $result[$category][] = $item;
                }
            }
        }

        return $result;
    }

    /**
     * Elimina cualquier archivo de imagen/video en public/assets/img/ o public/assets/uploads/{fondos|salvapantallas}/{scope}/ — solo Super Admin.
     */
    public static function deleteAnyByRelPath(string $relPath): string
    {
        $clean = trim(str_replace('\\', '/', $relPath));
        if ($clean === '' || str_contains($clean, '..')) {
            throw new RuntimeException('Ruta de archivo inválida.');
        }

        $isGlobal = preg_match('/^img\/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp|gif|svg|mp4|webm)$/i', $clean) === 1;
        $isUpload = preg_match('/^uploads\/(fondos|salvapantallas)\/[a-z0-9_-]+\/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp|gif|mp4|webm)$/i', $clean) === 1;

        if (!$isGlobal && !$isUpload) {
            throw new RuntimeException('Ruta de archivo no permitida.');
        }

        $fullPath = self::publicDir() . '/assets/' . $clean;
        if (!is_file($fullPath)) {
            throw new RuntimeException('El archivo no existe.');
        }
        if (!@unlink($fullPath)) {
            throw new RuntimeException('No se pudo eliminar el archivo del servidor.');
        }

        return $clean;
    }

    public static function isValidScreensaverValue(string $value): bool
    {
        $clean = trim(str_replace('\\', '/', $value));
        if ($clean === '' || str_contains($clean, '..')) {
            return false;
        }
        // Global en public/assets/img/
        if (preg_match('/^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp|svg|gif|mp4|webm)$/i', $clean)) {
            return true;
        }
        // Subido en public/assets/uploads/salvapantallas/{scope}/{file}
        if (preg_match('/^uploads\/salvapantallas\/[a-z0-9_-]+\/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp|gif|mp4|webm)$/i', $clean)) {
            return true;
        }
        return false;
    }

    /**
     * @return array{url: string, type: string, value: string}
     */
    public static function resolveScreensaverAsset(string $configuredValue, string $baseUrl): array
    {
        $publicDir = self::publicDir();
        $clean     = trim(str_replace('\\', '/', $configuredValue));

        if ($clean !== '' && self::isValidScreensaverValue($clean)) {
            if (str_starts_with($clean, 'uploads/salvapantallas/')) {
                $full = $publicDir . '/assets/' . $clean;
                if (is_file($full)) {
                    $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
                    $ver = @filemtime($full) ?: '1';
                    $segments = array_map('rawurlencode', explode('/', $clean));
                    return [
                        'url'   => $baseUrl . '/assets/' . implode('/', $segments) . '?v=' . $ver,
                        'type'  => in_array($ext, self::ALLOWED_GLOBAL_VIDEO_EXT, true) ? 'video' : 'image',
                        'value' => $clean,
                    ];
                }
            } else {
                $file = basename($clean);
                $full = $publicDir . '/assets/img/' . $file;
                if (is_file($full)) {
                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    $ver = @filemtime($full) ?: '1';
                    return [
                        'url'   => $baseUrl . '/assets/img/' . rawurlencode($file) . '?v=' . $ver,
                        'type'  => in_array($ext, self::ALLOWED_GLOBAL_VIDEO_EXT, true) ? 'video' : 'image',
                        'value' => $file,
                    ];
                }
            }
        }

        $fallbacks = [
            'salvapantallas.jpg',
            'salvapantallas.jpeg',
            'salvapantallas.png',
            'salvapantallas.webp',
            'salvapantallas.svg',
        ];
        foreach ($fallbacks as $candidate) {
            $full = $publicDir . '/assets/img/' . $candidate;
            if (is_file($full)) {
                $ver = @filemtime($full) ?: '1';
                return [
                    'url'   => $baseUrl . '/assets/img/' . rawurlencode($candidate) . '?v=' . $ver,
                    'type'  => 'image',
                    'value' => $candidate,
                ];
            }
        }

        return ['url' => '', 'type' => '', 'value' => ''];
    }

    /**
     * @return array<int, array{file: string, label: string, ext: string, type: string, url: string, value: string, scope: string, deletable: bool}>
     */
    private static function scanDirectory(
        string $dir,
        string $urlPrefix,
        string $valuePrefix,
        string $scope,
        bool $deletable,
        bool $allowSvg
    ): array {
        $allowedImg   = $allowSvg ? self::ALLOWED_GLOBAL_IMAGE_EXT : self::ALLOWED_UPLOAD_IMAGE_EXT;
        $allowedVideo = self::ALLOWED_GLOBAL_VIDEO_EXT;
        $items        = [];

        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
                continue;
            }
            $full = $dir . '/' . $entry;
            if (!is_file($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            $isVideo = in_array($ext, $allowedVideo, true);
            $isImg   = in_array($ext, $allowedImg, true);
            if (!$isVideo && !$isImg) {
                continue;
            }
            $ver = @filemtime($full) ?: '1';
            $items[] = [
                'file'      => $entry,
                'label'     => $entry,
                'ext'       => strtoupper($ext),
                'type'      => $isVideo ? 'video' : 'image',
                'url'       => $urlPrefix . '/' . rawurlencode($entry) . '?v=' . $ver,
                'value'     => $valuePrefix . $entry,
                'scope'     => $scope,
                'deletable' => $deletable,
            ];
        }

        usort($items, static fn(array $a, array $b): int => strcasecmp($a['file'], $b['file']));
        return $items;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function measureDirectoryUsage(string $dir): array
    {
        $count = 0;
        $bytes = 0;
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
                continue;
            }
            $full = $dir . '/' . $entry;
            if (is_file($full)) {
                $count++;
                $bytes += (int) (@filesize($full) ?: 0);
            }
        }
        return [$count, $bytes];
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo supera el tamaño máximo permitido por el servidor.',
            UPLOAD_ERR_PARTIAL                        => 'El archivo se subió de forma incompleta. Intenta nuevamente.',
            UPLOAD_ERR_NO_FILE                        => 'Selecciona una imagen o video para subir.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'Error temporal del servidor al guardar el archivo.',
            default                                   => 'No se pudo procesar el archivo subido.',
        };
    }
}

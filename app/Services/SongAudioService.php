<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ParameterRepository;
use RuntimeException;
use Throwable;

final class SongAudioService
{
    public const MAX_FILE_BYTES     = 10 * 1024 * 1024;  // 10 MB por canción
    public const CHURCH_MAX_BYTES   = 150 * 1024 * 1024; // 150 MB por iglesia
    public const CHURCH_MAX_FILES   = 40;                // 40 audios por iglesia
    public const PERSONAL_MAX_BYTES = 50 * 1024 * 1024;  // 50 MB por espacio personal
    public const PERSONAL_MAX_FILES = 15;                // 15 audios por espacio personal

    /** @var array<string, array{mimes: string[], default_mime: string}> */
    private const ALLOWED_FORMATS = [
        'mp3'  => [
            'mimes'        => ['audio/mpeg', 'audio/mp3', 'audio/x-mpeg', 'application/octet-stream'],
            'default_mime' => 'audio/mpeg',
        ],
        'm4a'  => [
            'mimes'        => ['audio/mp4', 'audio/x-m4a', 'audio/m4a', 'video/mp4', 'application/octet-stream'],
            'default_mime' => 'audio/mp4',
        ],
        'ogg'  => [
            'mimes'        => ['audio/ogg', 'application/ogg', 'audio/vorbis', 'audio/opus'],
            'default_mime' => 'audio/ogg',
        ],
        'wav'  => [
            'mimes'        => ['audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave'],
            'default_mime' => 'audio/wav',
        ],
        'webm' => [
            'mimes'        => ['audio/webm', 'video/webm'],
            'default_mime' => 'audio/webm',
        ],
    ];

    public static function isEnabled(): bool
    {
        try {
            return (new ParameterRepository())->getInt('AUDIO_SISTEMA_ACTIVO', 1) === 1;
        } catch (Throwable) {
            return true;
        }
    }

    public static function publicDir(): string
    {
        return dirname(__DIR__, 2) . '/public';
    }

    public static function isValidRelativePath(?string $relPath): bool
    {
        $val = trim(str_replace('\\', '/', (string) ($relPath ?? '')));
        if ($val === '' || str_contains($val, '..')) {
            return false;
        }
        return preg_match(
            '/^uploads\/audios\/(iglesia_\d+|personal_\d+|personal_global)\/[a-zA-Z0-9._-]+\.(mp3|m4a|ogg|wav|webm)$/i',
            $val
        ) === 1;
    }

    public static function resolveDiskPath(?string $relPath): ?string
    {
        $val = trim(str_replace('\\', '/', (string) ($relPath ?? '')));
        if (!self::isValidRelativePath($val)) {
            return null;
        }
        return self::publicDir() . '/assets/' . $val;
    }

    public static function resolvePublicUrl(?string $relPath, string $baseUrl = ''): string
    {
        $val = trim(str_replace('\\', '/', (string) ($relPath ?? '')));
        if (!self::isValidRelativePath($val)) {
            return '';
        }
        $diskPath = self::publicDir() . '/assets/' . $val;
        if (!is_file($diskPath)) {
            return '';
        }
        return rtrim($baseUrl, '/') . '/assets/' . $val;
    }

    public static function mimeTypeForPath(string $relPath): string
    {
        $ext = strtolower(pathinfo($relPath, PATHINFO_EXTENSION));
        return self::ALLOWED_FORMATS[$ext]['default_mime'] ?? 'application/octet-stream';
    }

    /**
     * @return array{max_file_bytes:int, max_bytes:int, max_files:int, scope_type:string}
     */
    public static function getQuotaLimits(?int $churchId, ?int $personalUserId): array
    {
        $isChurch        = $churchId !== null && $churchId > 0;
        $isPersonalScope = !$isChurch;

        $defaultMaxFileMb = (int) round(self::MAX_FILE_BYTES / (1024 * 1024));
        $defaultQuotaMb   = (int) round(($isChurch ? self::CHURCH_MAX_BYTES : self::PERSONAL_MAX_BYTES) / (1024 * 1024));
        $defaultMaxFiles  = $isChurch ? self::CHURCH_MAX_FILES : self::PERSONAL_MAX_FILES;

        $maxFileMb = $defaultMaxFileMb;
        $quotaMb   = $defaultQuotaMb;
        $maxFiles  = $defaultMaxFiles;

        try {
            $paramRepo = new ParameterRepository();
            $maxFileMb = max(1, min(100, $paramRepo->getIntForScope('AUDIO_MAX_MB', $defaultMaxFileMb, $churchId, $isPersonalScope)));
            $quotaMb   = max(5, min(5000, $paramRepo->getIntForScope('AUDIO_CUOTA_MB', $defaultQuotaMb, $churchId, $isPersonalScope)));
            $maxFiles  = max(1, min(1000, $paramRepo->getIntForScope('AUDIO_CUOTA_ARCHIVOS', $defaultMaxFiles, $churchId, $isPersonalScope)));
        } catch (Throwable) {
        }

        return [
            'max_file_bytes' => $maxFileMb * 1024 * 1024,
            'max_bytes'      => $quotaMb * 1024 * 1024,
            'max_files'      => $maxFiles,
            'scope_type'     => $isChurch ? 'church' : 'personal',
        ];
    }

    public static function getMaxFileBytes(?int $churchId, ?int $personalUserId): int
    {
        return self::getQuotaLimits($churchId, $personalUserId)['max_file_bytes'];
    }

    /**
     * Calcula uso actual de audios en disco para una iglesia o espacio personal.
     *
     * @return array{
     *   scope_key:string,
     *   scope_type:string,
     *   files:int,
     *   bytes:int,
     *   max_files:int,
     *   max_bytes:int,
     *   max_file_bytes:int,
     *   percent_bytes:int,
     *   percent_files:int
     * }
     */
    public static function getScopeUsage(?int $churchId, ?int $personalUserId): array
    {
        $scopeKey = ProjectorMediaService::resolveScopeKey($churchId, $personalUserId);
        $limits   = self::getQuotaLimits($churchId, $personalUserId);
        $dir      = self::publicDir() . '/assets/uploads/audios/' . $scopeKey;

        $files = 0;
        $bytes = 0;

        if (is_dir($dir)) {
            $entries = @scandir($dir) ?: [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..' || $entry[0] === '.') {
                    continue;
                }
                $full = $dir . '/' . $entry;
                if (!is_file($full)) {
                    continue;
                }
                $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                if (!isset(self::ALLOWED_FORMATS[$ext])) {
                    continue;
                }
                $files++;
                $bytes += (int) (@filesize($full) ?: 0);
            }
        }

        $percentBytes = $limits['max_bytes'] > 0
            ? min(100, (int) round(($bytes / $limits['max_bytes']) * 100))
            : 0;
        $percentFiles = $limits['max_files'] > 0
            ? min(100, (int) round(($files / $limits['max_files']) * 100))
            : 0;

        return [
            'scope_key'      => $scopeKey,
            'scope_type'     => $limits['scope_type'],
            'files'          => $files,
            'bytes'          => $bytes,
            'max_files'      => $limits['max_files'],
            'max_bytes'      => $limits['max_bytes'],
            'max_file_bytes' => $limits['max_file_bytes'],
            'percent_bytes'  => $percentBytes,
            'percent_files'  => $percentFiles,
        ];
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1, '.', '') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, '.', '') . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * Valida archivo subido y cuotas antes de persistir cambios en BD.
     *
     * @param array<string, mixed> $file
     * @return array{ext:string, size:int, tmp_name:string}
     */
    public static function validateUpload(
        array $file,
        ?int $churchId,
        ?int $personalUserId,
        ?string $previousRelPath = null,
        bool $unlimited = false
    ): array {
        $limits       = self::getQuotaLimits($churchId, $personalUserId);
        $maxFileBytes = $limits['max_file_bytes'];

        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('No se seleccionó ningún archivo de audio.');
        }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('El archivo de audio supera el tamaño máximo permitido por el servidor (límite configurado: ' . self::formatBytes($maxFileBytes) . ').');
        }
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al recibir el archivo de audio (código ' . $err . ').');
        }

        $tmpName  = (string) ($file['tmp_name'] ?? '');
        $origName = (string) ($file['name'] ?? '');
        $size     = (int) ($file['size'] ?? 0);

        if ($tmpName === '' || !is_uploaded_file($tmpName) || !is_file($tmpName)) {
            throw new RuntimeException('Archivo de audio subido no válido.');
        }

        if ($size <= 0) {
            throw new RuntimeException('El archivo de audio está vacío.');
        }

        if (!$unlimited && $size > $maxFileBytes) {
            throw new RuntimeException(
                'El audio supera el límite máximo por canción (' . self::formatBytes($maxFileBytes) . '). Comprímelo a MP3 (96–128 kbps) e inténtalo nuevamente.'
            );
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED_FORMATS[$ext])) {
            throw new RuntimeException('Formato de audio no permitido. Usa MP3, M4A, OGG, WAV o WEBM.');
        }

        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detectedMime = strtolower((string) (@finfo_file($finfo, $tmpName) ?: ''));
                @finfo_close($finfo);
                if ($detectedMime !== '' && !in_array($detectedMime, self::ALLOWED_FORMATS[$ext]['mimes'], true)) {
                    // Permitir variantes audio/* genéricas para MP3/M4A/OGG/WAV/WEBM
                    if (!str_starts_with($detectedMime, 'audio/')) {
                        throw new RuntimeException('El contenido del archivo no corresponde a un audio válido (' . $detectedMime . ').');
                    }
                }
            }
        }

        if (!$unlimited) {
            $usage = self::getScopeUsage($churchId, $personalUserId);
            $prevBytes = 0;
            $replacingSameScope = false;

            if ($previousRelPath !== null && self::isValidRelativePath($previousRelPath)) {
                $expectedPrefix = 'uploads/audios/' . $usage['scope_key'] . '/';
                if (str_starts_with($previousRelPath, $expectedPrefix)) {
                    $prevDisk = self::resolveDiskPath($previousRelPath);
                    if ($prevDisk !== null && is_file($prevDisk)) {
                        $prevBytes = (int) (@filesize($prevDisk) ?: 0);
                        $replacingSameScope = true;
                    }
                }
            }

            $projectedFiles = $usage['files'] + ($replacingSameScope ? 0 : 1);
            $projectedBytes = max(0, $usage['bytes'] - $prevBytes) + $size;

            if ($projectedFiles > $usage['max_files']) {
                throw new RuntimeException(
                    "Se alcanzó el límite máximo de {$usage['max_files']} audios para este espacio. Elimina alguno en Configuración para subir uno nuevo."
                );
            }

            if ($projectedBytes > $usage['max_bytes']) {
                throw new RuntimeException(
                    'Este audio excede la cuota disponible (' . self::formatBytes($usage['bytes']) . ' / ' . self::formatBytes($usage['max_bytes']) . '). Elimina audios en Configuración para liberar espacio.'
                );
            }
        }

        return [
            'ext'      => $ext,
            'size'     => $size,
            'tmp_name' => $tmpName,
        ];
    }

    /**
     * Sube y guarda el audio en disco, calcula SHA-256 y elimina el audio previo si existía.
     *
     * @param array<string, mixed> $file
     * @return array{audio_path:string, audio_size:int, audio_sha256:string}
     */
    public static function uploadForSong(
        array $file,
        int $songId,
        ?int $churchId,
        ?int $personalUserId,
        ?string $previousRelPath = null,
        bool $unlimited = false
    ): array {
        $validated = self::validateUpload($file, $churchId, $personalUserId, $previousRelPath, $unlimited);

        ProjectorMediaService::ensureUploadsSecurity();

        $scopeKey = ProjectorMediaService::resolveScopeKey($churchId, $personalUserId);
        $destDir  = self::publicDir() . '/assets/uploads/audios/' . $scopeKey;
        if (!is_dir($destDir) && !@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            throw new RuntimeException('No se pudo crear el directorio de audios en el servidor.');
        }

        $rand     = bin2hex(random_bytes(4));
        $filename = 'song_' . $songId . '_' . time() . '_' . $rand . '.' . $validated['ext'];
        $destPath = $destDir . '/' . $filename;

        if (!@move_uploaded_file($validated['tmp_name'], $destPath)) {
            throw new RuntimeException('No se pudo guardar el archivo de audio en el servidor.');
        }
        @chmod($destPath, 0644);

        $sha256 = (string) (@hash_file('sha256', $destPath) ?: '');
        $size   = (int) (@filesize($destPath) ?: $validated['size']);
        $relPath = 'uploads/audios/' . $scopeKey . '/' . $filename;

        if ($previousRelPath !== null && $previousRelPath !== '' && $previousRelPath !== $relPath) {
            self::deleteFile($previousRelPath);
        }

        return [
            'audio_path'   => $relPath,
            'audio_size'   => $size,
            'audio_sha256' => $sha256,
        ];
    }

    public static function deleteFile(?string $relPath): bool
    {
        $diskPath = self::resolveDiskPath($relPath);
        if ($diskPath === null || !is_file($diskPath)) {
            return false;
        }
        return @unlink($diskPath);
    }
}

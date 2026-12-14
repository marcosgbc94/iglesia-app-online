<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\TextFormat;
use App\Repositories\BibleRepository;
use App\Repositories\LanguageRepository;
use App\Services\Bible\BibleAdapterRegistry;
use RuntimeException;

final class BibleService
{
    private BibleRepository $repo;
    private BibleAdapterRegistry $adapters;
    private string $biblesDir;

    /** @var array<string, array> */
    private static array $normalizedCache = [];
    private static ?string $resolvedBiblesDir = null;

    public function __construct(?BibleAdapterRegistry $adapters = null)
    {
        $this->repo      = new BibleRepository();
        $this->adapters  = $adapters ?? new BibleAdapterRegistry();
        $this->biblesDir = self::resolveBiblesDir();
    }

    /**
     * Resuelve la ruta física donde se almacenan los archivos JSON de Biblias.
     * Permite definir 'BIBLES_PATH' en config/database.php (por ejemplo, fuera de public_html en cPanel).
     */
    public static function resolveBiblesDir(): string
    {
        if (self::$resolvedBiblesDir !== null) {
            return self::$resolvedBiblesDir;
        }

        $baseDir    = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $configPath = $baseDir . '/config/database.php';

        if (is_file($configPath)) {
            $config = require $configPath;
            if (is_array($config)) {
                $custom = trim((string) ($config['BIBLES_PATH'] ?? ''));
                if ($custom !== '') {
                    $normalized = rtrim(str_replace('\\', '/', $custom), '/');
                    $isAbsolute = str_starts_with($normalized, '/') || (bool) preg_match('/^[A-Za-z]:\//', $normalized);
                    self::$resolvedBiblesDir = $isAbsolute
                        ? $normalized
                        : rtrim(str_replace('\\', '/', $baseDir), '/') . '/' . ltrim($normalized, '/');
                    return self::$resolvedBiblesDir;
                }
            }
        }

        self::$resolvedBiblesDir = rtrim(str_replace('\\', '/', $baseDir), '/') . '/storage/bibles';
        return self::$resolvedBiblesDir;
    }

    public function listBibles(): array
    {
        $bibles = $this->repo->findAllActive();
        foreach ($bibles as &$bible) {
            $safeFile = basename((string) ($bible['archivo'] ?? ''));
            $fullPath = $this->biblesDir . '/' . $safeFile;
            $exists   = $safeFile !== '' && is_file($fullPath);

            $bible['available'] = $exists;
            $bible['file_size'] = null;
            if ($exists) {
                $bytes = @filesize($fullPath);
                if (is_int($bytes)) {
                    $bible['file_size'] = $bytes >= 1048576
                        ? number_format($bytes / 1048576, 2) . ' MB'
                        : number_format(max(1, (int) round($bytes / 1024))) . ' KB';
                }
            }
        }
        unset($bible);

        return $bibles;
    }

    public function getBooksCatalog(string $code): array
    {
        $meta = $this->loadBibleJson($code);
        $books = [];

        foreach ($meta['data']['books'] ?? [] as $idx => $book) {
            $rawName  = trim((string) ($book['name'] ?? ''));
            $location = strtolower(trim((string) ($book['location'] ?? 'old')));
            $chapters = is_array($book['chapters'] ?? null) ? count($book['chapters']) : 0;

            $books[] = [
                'index'    => $idx,
                'name'     => $this->formatBookName($rawName),
                'location' => $location === 'new' ? 'new' : 'old',
                'chapters' => $chapters,
            ];
        }

        $bibleMeta = is_array($meta['data']['meta'] ?? null) ? $meta['data']['meta'] : [];

        return [
            'bible' => [
                'codigo'      => $meta['record']['codigo'],
                'nombre'      => $meta['record']['nombre'],
                'format'      => (string) ($bibleMeta['format'] ?? ''),
                'has_titles'  => (bool) ($bibleMeta['has_titles'] ?? false),
                'attribution' => (string) ($bibleMeta['attribution'] ?? ''),
                'copyright'   => (string) ($bibleMeta['copyright'] ?? ''),
            ],
            'books' => $books,
        ];
    }

    public function getChapterVerses(string $code, int $bookIndex, int $chapterIndex): array
    {
        $meta  = $this->loadBibleJson($code);
        $books = $meta['data']['books'] ?? [];

        if (!isset($books[$bookIndex])) {
            throw new RuntimeException('Libro no encontrado en la Biblia seleccionada.');
        }

        $book     = $books[$bookIndex];
        $chapters = $book['chapters'] ?? [];

        if (!isset($chapters[$chapterIndex])) {
            throw new RuntimeException('Capítulo no encontrado.');
        }

        $chapter    = $chapters[$chapterIndex];
        $chapterNum = isset($chapter['number']) && is_numeric($chapter['number']) ? (int) $chapter['number'] : ($chapterIndex + 1);
        $bookName   = $this->formatBookName((string) ($book['name'] ?? ''));
        $rawVerses  = $chapter['verses'] ?? [];
        $verses     = [];

        foreach ($rawVerses as $vIdx => $v) {
            $verseNum = isset($v['number']) && is_numeric($v['number']) ? (int) $v['number'] : ($vIdx + 1);
            $verses[] = [
                'number'  => $verseNum,
                'title'   => $this->cleanVerseTitle((string) ($v['title'] ?? '')),
                'content' => trim((string) ($v['content'] ?? '')),
            ];
        }

        return [
            'bible_code' => $meta['record']['codigo'],
            'bible_name' => $meta['record']['nombre'],
            'book_index' => $bookIndex,
            'book_name'  => $bookName,
            'chapter'    => $chapterNum,
            'verses'     => $verses,
        ];
    }

    public function searchVerses(string $code, string $query, int $limit = 250): array
    {
        $cleanQuery = trim($query);
        if (mb_strlen($cleanQuery, 'UTF-8') < 2) {
            return [
                'bible_code' => $code,
                'bible_name' => '',
                'query'      => $cleanQuery,
                'total'      => 0,
                'truncated'  => false,
                'results'    => [],
            ];
        }

        $meta      = $this->loadBibleJson($code);
        $normQuery = TextFormat::normalizeForSearch($cleanQuery);
        $books     = $meta['data']['books'] ?? [];
        $results   = [];
        $total     = 0;

        foreach ($books as $bIdx => $book) {
            $bookName = $this->formatBookName((string) ($book['name'] ?? ''));
            $chapters = $book['chapters'] ?? [];
            if (!is_array($chapters)) {
                continue;
            }

            foreach ($chapters as $cIdx => $chapter) {
                $rawVerses = $chapter['verses'] ?? [];
                if (!is_array($rawVerses)) {
                    continue;
                }
                $chapterNum = isset($chapter['number']) && is_numeric($chapter['number']) ? (int) $chapter['number'] : ((int) $cIdx + 1);

                foreach ($rawVerses as $vIdx => $v) {
                    $rawTitle = $this->cleanVerseTitle((string) ($v['title'] ?? ''));
                    $plain    = trim(html_entity_decode(strip_tags((string) ($v['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                    $inTitle = $rawTitle !== '' && str_contains(TextFormat::normalizeForSearch($rawTitle), $normQuery);
                    $inVerse = $plain !== '' && str_contains(TextFormat::normalizeForSearch($plain), $normQuery);

                    if (!$inTitle && !$inVerse) {
                        continue;
                    }

                    $total++;
                    if (count($results) < $limit) {
                        $verseNum = isset($v['number']) && is_numeric($v['number']) ? (int) $v['number'] : ((int) $vIdx + 1);
                        $snippet  = mb_strlen($plain, 'UTF-8') > 220
                            ? mb_substr($plain, 0, 220, 'UTF-8') . '…'
                            : $plain;
                        $results[] = [
                            'book_index'    => (int) $bIdx,
                            'book_name'     => $bookName,
                            'chapter_index' => (int) $cIdx,
                            'chapter'       => $chapterNum,
                            'verse_index'   => (int) $vIdx,
                            'verse_number'  => $verseNum,
                            'title'         => $rawTitle,
                            'snippet'       => $snippet,
                            'matched_in'    => ($inTitle && $inVerse) ? 'both' : ($inTitle ? 'title' : 'verse'),
                        ];
                    }
                }
            }
        }

        return [
            'bible_code' => $meta['record']['codigo'],
            'bible_name' => $meta['record']['nombre'],
            'query'      => $cleanQuery,
            'total'      => $total,
            'truncated'  => $total > $limit,
            'results'    => $results,
        ];
    }

    private function loadBibleJson(string $code): array
    {
        $record = $this->repo->findByCode($code);
        if ($record === null) {
            throw new RuntimeException('La Biblia solicitada no está registrada.');
        }

        $safeFile = basename((string) ($record['archivo'] ?? ''));
        $fullPath = $this->biblesDir . '/' . $safeFile;

        if ($safeFile === '' || !is_file($fullPath)) {
            throw new RuntimeException("No se encontró el archivo JSON '{$safeFile}' en la carpeta configurada de Biblias.");
        }

        $cacheKey = $fullPath . ':' . (string) (@filemtime($fullPath) ?: 0);
        if (isset(self::$normalizedCache[$cacheKey])) {
            return [
                'record' => $record,
                'data'   => self::$normalizedCache[$cacheKey],
            ];
        }

        $raw = file_get_contents($fullPath);
        if ($raw === false) {
            throw new RuntimeException('No se pudo leer el archivo de la Biblia.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('El archivo JSON de la Biblia no es un JSON válido.');
        }

        $normalized = $this->adapters->normalize($decoded);
        self::$normalizedCache[$cacheKey] = $normalized;

        return [
            'record' => $record,
            'data'   => $normalized,
        ];
    }

    private function cleanVerseTitle(string $rawTitle): string
    {
        $withSep = (string) preg_replace('/<br\s*\/?>|<\/?(?:span|p|div)\b[^>]*>/i', "\n", $rawTitle);
        $plain   = html_entity_decode(strip_tags($withSep), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts   = array_values(array_filter(
            array_map(static fn(string $p): string => trim((string) preg_replace('/\s+/u', ' ', $p)), explode("\n", $plain)),
            static fn(string $p): bool => $p !== ''
        ));
        return implode(' · ', $parts);
    }

    public function listBiblesForAdmin(): array
    {
        $bibles = $this->repo->findAllForAdmin();
        foreach ($bibles as &$bible) {
            $safeFile = basename((string) ($bible['archivo'] ?? ''));
            $fullPath = $this->biblesDir . '/' . $safeFile;
            $exists   = $safeFile !== '' && is_file($fullPath);

            $bible['available'] = $exists;
            $bible['file_size'] = null;
            if ($exists) {
                $bytes = @filesize($fullPath);
                if (is_int($bytes)) {
                    $bible['file_size'] = $bytes >= 1048576
                        ? number_format($bytes / 1048576, 2) . ' MB'
                        : number_format(max(1, (int) round($bytes / 1024))) . ' KB';
                }
            }
        }
        unset($bible);

        return $bibles;
    }

    public function createBible(string $rawCode, string $rawName, array $uploadedFile, int $idiomaId = 0): array
    {
        $code = $this->normalizeCode($rawCode);
        $name = trim($rawName);

        if ($code === '') {
            throw new RuntimeException('Ingresa un código válido (ej: rv1960, nvi, lbla). Solo letras, números, guion o guion bajo.');
        }
        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            throw new RuntimeException('Ingresa un nombre válido para la Biblia (máximo 120 caracteres).');
        }
        if ($this->repo->existsByCode($code)) {
            throw new RuntimeException('Ya existe una Biblia registrada con el código "' . $code . '".');
        }

        $resolvedLanguageId = $this->resolveLanguageId($idiomaId);
        $stored = $this->validateAndStoreBibleJson($uploadedFile, $code);
        $id     = $this->repo->create($code, $name, $stored['filename'], 1, $resolvedLanguageId);

        return [
            'id'          => $id,
            'codigo'      => $code,
            'nombre'      => $name,
            'archivo'     => $stored['filename'],
            'id_idioma'   => $resolvedLanguageId,
            'books_count' => $stored['books_count'],
        ];
    }

    public function updateBible(int $id, string $rawCode, string $rawName, ?array $uploadedFile = null, int $idiomaId = 0): array
    {
        $existing = $this->repo->findById($id);
        if ($existing === null) {
            throw new RuntimeException('La Biblia seleccionada no existe.');
        }

        $code = $this->normalizeCode($rawCode);
        $name = trim($rawName);

        if ($code === '') {
            throw new RuntimeException('Ingresa un código válido (ej: rv1960, nvi, lbla).');
        }
        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            throw new RuntimeException('Ingresa un nombre válido para la Biblia (máximo 120 caracteres).');
        }
        if ($this->repo->existsByCode($code, $id)) {
            throw new RuntimeException('Ya existe otra Biblia registrada con el código "' . $code . '".');
        }

        $newFilename = null;
        $booksCount  = null;
        $hasUpload   = is_array($uploadedFile) && (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasUpload) {
            $stored      = $this->validateAndStoreBibleJson($uploadedFile, $code);
            $newFilename = $stored['filename'];
            $booksCount  = $stored['books_count'];
        }

        $resolvedLanguageId = $this->resolveLanguageId($idiomaId);
        $this->repo->update($id, $code, $name, $newFilename, $resolvedLanguageId);

        $oldFile = basename((string) ($existing['archivo'] ?? ''));
        if ($newFilename !== null && $oldFile !== '' && $oldFile !== $newFilename && $this->repo->countByFilename($oldFile, $id) === 0) {
            $oldPath = $this->biblesDir . '/' . $oldFile;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return [
            'id'          => $id,
            'codigo'      => $code,
            'nombre'      => $name,
            'archivo'     => $newFilename ?? $oldFile,
            'id_idioma'   => $resolvedLanguageId,
            'books_count' => $booksCount,
        ];
    }

    public function toggleBibleActive(int $id): array
    {
        $existing = $this->repo->findById($id);
        if ($existing === null) {
            throw new RuntimeException('La Biblia seleccionada no existe.');
        }

        $currentlyActive = (int) ($existing['activo'] ?? 0) === 1;
        $nextActive      = !$currentlyActive;

        if (!$nextActive && $this->repo->countActive() <= 1) {
            throw new RuntimeException('Debe permanecer al menos una Biblia activa en el sistema.');
        }

        $this->repo->setActive($id, $nextActive);

        return [
            'id'     => $id,
            'nombre' => (string) $existing['nombre'],
            'activo' => $nextActive,
        ];
    }

    public function deleteBible(int $id): array
    {
        $existing = $this->repo->findById($id);
        if ($existing === null) {
            throw new RuntimeException('La Biblia seleccionada no existe.');
        }

        $currentlyActive = (int) ($existing['activo'] ?? 0) === 1;
        if ($currentlyActive && $this->repo->countActive() <= 1) {
            throw new RuntimeException('No puedes eliminar la única Biblia activa del sistema.');
        }

        $this->repo->softDelete($id);

        $file = basename((string) ($existing['archivo'] ?? ''));
        if ($file !== '' && $this->repo->countByFilename($file, $id) === 0) {
            $fullPath = $this->biblesDir . '/' . $file;
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        return [
            'id'     => $id,
            'codigo' => (string) $existing['codigo'],
            'nombre' => (string) $existing['nombre'],
        ];
    }

    private function resolveLanguageId(int $idiomaId): ?int
    {
        $langRepo = new LanguageRepository();
        if ($idiomaId > 0) {
            if ($langRepo->findById($idiomaId) === null) {
                throw new RuntimeException('El idioma seleccionado no es válido.');
            }
            return $idiomaId;
        }

        return $langRepo->getDefaultId();
    }

    private function normalizeCode(string $rawCode): string
    {
        $clean = strtolower(trim($rawCode));
        $clean = (string) preg_replace('/[^a-z0-9_-]/', '', $clean);
        if ($clean === '' || strlen($clean) > 30) {
            return '';
        }
        return $clean;
    }

    private function validateAndStoreBibleJson(array $file, string $code): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $uploadMax = (string) (ini_get('upload_max_filesize') ?: 'el límite PHP');
            $msg = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "El archivo JSON supera el límite de subida del servidor (upload_max_filesize = {$uploadMax}).",
                UPLOAD_ERR_PARTIAL                        => 'El archivo JSON se subió de forma incompleta. Intenta nuevamente.',
                UPLOAD_ERR_NO_FILE                        => 'Debes seleccionar un archivo JSON válido para la Biblia.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'El servidor no pudo guardar temporalmente el archivo JSON subido.',
                default                                   => 'Error al subir el archivo JSON de la Biblia (código ' . $error . ').',
            };
            throw new RuntimeException($msg);
        }

        $origName = (string) ($file['name'] ?? '');
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext !== 'json') {
            throw new RuntimeException('El archivo de la Biblia debe tener extensión .json.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 25 * 1024 * 1024) {
            throw new RuntimeException('El archivo JSON debe pesar entre 1 byte y 25 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new RuntimeException('No se pudo leer el archivo subido.');
        }

        $raw = @file_get_contents($tmpPath);
        if ($raw === false || trim($raw) === '') {
            throw new RuntimeException('El archivo JSON está vacío.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('El archivo subido no contiene un JSON válido.');
        }

        $inspection = $this->adapters->validateAndInspect($decoded);

        if (!is_dir($this->biblesDir) && !@mkdir($this->biblesDir, 0775, true) && !is_dir($this->biblesDir)) {
            throw new RuntimeException('No se pudo preparar la carpeta de almacenamiento de Biblias.');
        }

        $filename = $code . '.json';
        $destPath = $this->biblesDir . '/' . $filename;
        $tmpDest  = $destPath . '.tmp';

        if (@file_put_contents($tmpDest, $raw, LOCK_EX) === false || !@rename($tmpDest, $destPath)) {
            @unlink($tmpDest);
            throw new RuntimeException('No se pudo guardar el archivo de la Biblia en el servidor.');
        }

        return [
            'filename'    => $filename,
            'books_count' => $inspection['books_count'],
            'format'      => $inspection['format'],
        ];
    }

    private function formatBookName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return 'Libro';
        }
        return mb_convert_case($trimmed, MB_CASE_TITLE, 'UTF-8');
    }
}

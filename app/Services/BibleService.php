<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BibleRepository;
use RuntimeException;

final class BibleService
{
    private BibleRepository $repo;
    private string $biblesDir;

    public function __construct()
    {
        $this->repo      = new BibleRepository();
        $baseDir         = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $this->biblesDir = $baseDir . '/storage/bibles';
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

        return [
            'bible' => [
                'codigo' => $meta['record']['codigo'],
                'nombre' => $meta['record']['nombre'],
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

        $bookName  = $this->formatBookName((string) ($book['name'] ?? ''));
        $rawVerses = $chapters[$chapterIndex]['verses'] ?? [];
        $verses    = [];

        foreach ($rawVerses as $vIdx => $v) {
            $verses[] = [
                'number'  => $vIdx + 1,
                'title'   => trim((string) ($v['title'] ?? '')),
                'content' => trim((string) ($v['content'] ?? '')),
            ];
        }

        return [
            'bible_code' => $meta['record']['codigo'],
            'bible_name' => $meta['record']['nombre'],
            'book_index' => $bookIndex,
            'book_name'  => $bookName,
            'chapter'    => $chapterIndex + 1,
            'verses'     => $verses,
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
            throw new RuntimeException("No se encontró el archivo JSON '{$safeFile}' en storage/bibles/.");
        }

        $raw = file_get_contents($fullPath);
        if ($raw === false) {
            throw new RuntimeException('No se pudo leer el archivo de la Biblia.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['books']) || !is_array($decoded['books'])) {
            throw new RuntimeException('El archivo JSON de la Biblia no tiene el formato esperado.');
        }

        return [
            'record' => $record,
            'data'   => $decoded,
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

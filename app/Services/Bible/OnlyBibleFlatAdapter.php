<?php

declare(strict_types=1);

namespace App\Services\Bible;

use RuntimeException;

/**
 * Adaptador para formato plano tipo only.bible (ej. Reina Valera 1909):
 * {
 *   "meta": { "id": "rv1909", "title": "...", "rights": { "copyright": "...", "attribution": "..." } },
 *   "verses": [
 *     { "code": "GEN", "book": "Génesis", "chapter": 1, "verse": 1, "text": "..." }
 *   ]
 * }
 */
final class OnlyBibleFlatAdapter implements BibleAdapterInterface
{
    /** Códigos USFM estándar de los 27 libros del Nuevo Testamento. */
    private const NT_USFM_CODES = [
        'MAT' => true, 'MRK' => true, 'LUK' => true, 'JHN' => true, 'ACT' => true,
        'ROM' => true, '1CO' => true, '2CO' => true, 'GAL' => true, 'EPH' => true,
        'PHP' => true, 'COL' => true, '1TH' => true, '2TH' => true, '1TI' => true,
        '2TI' => true, 'TIT' => true, 'PHM' => true, 'HEB' => true, 'JAS' => true,
        '1PE' => true, '2PE' => true, '1JN' => true, '2JN' => true, '3JN' => true,
        'JUD' => true, 'REV' => true,
    ];

    /** Respaldo por nombre normalizado si algún JSON plano omite el código USFM. */
    private const NT_BOOK_NAMES = [
        'mateo' => true, 'marcos' => true, 'lucas' => true, 'juan' => true, 'hechos' => true,
        'romanos' => true, '1 corintios' => true, '2 corintios' => true, 'galatas' => true,
        'efesios' => true, 'filipenses' => true, 'colosenses' => true,
        '1 tesalonicenses' => true, '2 tesalonicenses' => true,
        '1 timoteo' => true, '2 timoteo' => true, 'tito' => true, 'filemon' => true,
        'hebreos' => true, 'santiago' => true, '1 pedro' => true, '2 pedro' => true,
        '1 juan' => true, '2 juan' => true, '3 juan' => true, 'judas' => true, 'apocalipsis' => true,
        'matthew' => true, 'mark' => true, 'luke' => true, 'john' => true, 'acts' => true,
        'romans' => true, '1 corinthians' => true, '2 corinthians' => true, 'galatians' => true,
        'ephesians' => true, 'philippians' => true, 'colossians' => true,
        '1 thessalonians' => true, '2 thessalonians' => true,
        '1 timothy' => true, '2 timothy' => true, 'titus' => true, 'philemon' => true,
        'hebrews' => true, 'james' => true, '1 peter' => true, '2 peter' => true,
        '1 john' => true, '2 john' => true, '3 john' => true, 'jude' => true, 'revelation' => true,
    ];

    public function getFormatId(): string
    {
        return 'onlybible-flat';
    }

    public function getFormatLabel(): string
    {
        return 'Plano por versículo (meta + verses[], ej. only.bible / RV 1909)';
    }

    public function supports(array $decoded): bool
    {
        return isset($decoded['verses']) && is_array($decoded['verses']);
    }

    public function validate(array $decoded): void
    {
        if (!isset($decoded['verses']) || !is_array($decoded['verses']) || count($decoded['verses']) === 0) {
            throw new RuntimeException('Formato JSON inválido: la clave "verses" debe contener al menos un versículo.');
        }

        $first = $decoded['verses'][0] ?? null;
        if (!is_array($first) || !isset($first['book'], $first['chapter'], $first['verse']) || (!isset($first['text']) && !isset($first['content']))) {
            throw new RuntimeException('Formato JSON inválido: cada elemento de "verses" debe incluir "book", "chapter", "verse" y "text".');
        }
    }

    public function normalize(array $decoded): array
    {
        $this->validate($decoded);

        $booksMap  = [];
        $bookOrder = [];
        $hasTitles = false;

        foreach ($decoded['verses'] as $row) {
            if (!is_array($row)) {
                continue;
            }

            $code     = strtoupper(trim((string) ($row['code'] ?? '')));
            $rawBook  = trim((string) ($row['book'] ?? ''));
            $bookKey  = $code !== '' ? $code : mb_strtolower($rawBook, 'UTF-8');
            if ($bookKey === '') {
                continue;
            }

            $chapterNum = (int) ($row['chapter'] ?? 1);
            if ($chapterNum <= 0) {
                $chapterNum = 1;
            }

            $verseNum = (int) ($row['verse'] ?? 0);
            $text     = trim((string) ($row['text'] ?? $row['content'] ?? ''));
            $title    = trim((string) ($row['title'] ?? $row['heading'] ?? ''));
            if ($title !== '') {
                $hasTitles = true;
            }

            if (!isset($booksMap[$bookKey])) {
                $bookOrder[] = $bookKey;
                $booksMap[$bookKey] = [
                    'code'         => $code,
                    'name'         => $this->formatBookName($rawBook !== '' ? $rawBook : $code),
                    'location'     => null,
                    'chapters_map' => [],
                    'chapter_order'=> [],
                ];
            }

            if (!isset($booksMap[$bookKey]['chapters_map'][$chapterNum])) {
                $booksMap[$bookKey]['chapter_order'][] = $chapterNum;
                $booksMap[$bookKey]['chapters_map'][$chapterNum] = [
                    'number' => $chapterNum,
                    'verses' => [],
                ];
            }

            $nextVerseNum = $verseNum > 0
                ? $verseNum
                : (count($booksMap[$bookKey]['chapters_map'][$chapterNum]['verses']) + 1);

            $booksMap[$bookKey]['chapters_map'][$chapterNum]['verses'][] = [
                'number'  => $nextVerseNum,
                'title'   => $title,
                'content' => $text,
            ];
        }

        $totalBooks = count($bookOrder);
        $books      = [];

        foreach ($bookOrder as $idx => $bookKey) {
            $entry    = $booksMap[$bookKey];
            $chapters = [];
            foreach ($entry['chapter_order'] as $chNum) {
                $chapters[] = $entry['chapters_map'][$chNum];
            }

            $books[] = [
                'code'     => $entry['code'],
                'name'     => $entry['name'],
                'location' => $this->resolveLocation($entry['code'], $entry['name'], $idx, $totalBooks),
                'chapters' => $chapters,
            ];
        }

        $metaRaw     = is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [];
        $rightsRaw   = is_array($metaRaw['rights'] ?? null) ? $metaRaw['rights'] : [];
        $attribution = trim((string) ($rightsRaw['attribution'] ?? ''));
        $copyright   = trim((string) ($rightsRaw['copyright'] ?? ''));

        return [
            'meta' => [
                'format'      => $this->getFormatId(),
                'has_titles'  => $hasTitles,
                'attribution' => $attribution,
                'copyright'   => $copyright,
                'title'       => trim((string) ($metaRaw['title'] ?? '')),
                'language'    => trim((string) ($metaRaw['language'] ?? '')),
            ],
            'books' => $books,
        ];
    }

    private function resolveLocation(string $code, string $name, int $index, int $totalBooks): string
    {
        if ($code !== '') {
            return isset(self::NT_USFM_CODES[$code]) ? 'new' : 'old';
        }

        $norm = $this->stripAccents(mb_strtolower(trim($name), 'UTF-8'));
        $norm = (string) preg_replace('/\s+/u', ' ', $norm);
        if (isset(self::NT_BOOK_NAMES[$norm])) {
            return 'new';
        }

        if ($totalBooks === 66) {
            return $index >= 39 ? 'new' : 'old';
        }

        return 'old';
    }

    private function formatBookName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return 'Libro';
        }
        return mb_convert_case($trimmed, MB_CASE_TITLE, 'UTF-8');
    }

    private function stripAccents(string $text): string
    {
        return strtr($text, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Bible;

use RuntimeException;

/**
 * Adaptador para el formato estructurado clásico:
 * { "books": [ { "name": "...", "location": "old|new", "chapters": [ { "verses": [ { "title": "...", "content": "..." } ] } ] } ] }
 */
final class LegacyBooksAdapter implements BibleAdapterInterface
{
    public function getFormatId(): string
    {
        return 'legacy-books';
    }

    public function getFormatLabel(): string
    {
        return 'Estructurado (books[].chapters[].verses[])';
    }

    public function supports(array $decoded): bool
    {
        return isset($decoded['books']) && is_array($decoded['books']);
    }

    public function validate(array $decoded): void
    {
        if (!isset($decoded['books']) || !is_array($decoded['books']) || count($decoded['books']) === 0) {
            throw new RuntimeException('Formato JSON inválido: debe contener una clave "books" con al menos un libro.');
        }

        $firstBook = $decoded['books'][0] ?? null;
        if (!is_array($firstBook) || !isset($firstBook['name'], $firstBook['chapters']) || !is_array($firstBook['chapters'])) {
            throw new RuntimeException('Formato JSON inválido: cada libro debe incluir "name" y "chapters".');
        }
    }

    public function normalize(array $decoded): array
    {
        $this->validate($decoded);

        $books     = [];
        $hasTitles = false;

        foreach ($decoded['books'] as $book) {
            if (!is_array($book)) {
                continue;
            }

            $rawName  = trim((string) ($book['name'] ?? ''));
            $location = strtolower(trim((string) ($book['location'] ?? 'old'))) === 'new' ? 'new' : 'old';
            $chapters = [];

            foreach (($book['chapters'] ?? []) as $cIdx => $chapter) {
                if (!is_array($chapter)) {
                    continue;
                }

                $verses = [];
                foreach (($chapter['verses'] ?? []) as $vIdx => $v) {
                    if (!is_array($v)) {
                        continue;
                    }

                    $title = trim((string) ($v['title'] ?? ''));
                    if ($title !== '') {
                        $hasTitles = true;
                    }

                    $verses[] = [
                        'number'  => isset($v['number']) && is_numeric($v['number']) ? (int) $v['number'] : ($vIdx + 1),
                        'title'   => $title,
                        'content' => trim((string) ($v['content'] ?? '')),
                    ];
                }

                $chapters[] = [
                    'number' => isset($chapter['number']) && is_numeric($chapter['number']) ? (int) $chapter['number'] : ($cIdx + 1),
                    'verses' => $verses,
                ];
            }

            $books[] = [
                'code'     => strtoupper(trim((string) ($book['code'] ?? ''))),
                'name'     => $this->formatBookName($rawName),
                'location' => $location,
                'chapters' => $chapters,
            ];
        }

        $metaRaw     = is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [];
        $rightsRaw   = is_array($metaRaw['rights'] ?? null) ? $metaRaw['rights'] : [];
        $attribution = trim((string) ($rightsRaw['attribution'] ?? $metaRaw['attribution'] ?? ''));
        $copyright   = trim((string) ($rightsRaw['copyright'] ?? $metaRaw['copyright'] ?? ''));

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

    private function formatBookName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return 'Libro';
        }
        return mb_convert_case($trimmed, MB_CASE_TITLE, 'UTF-8');
    }
}

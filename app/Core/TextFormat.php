<?php

declare(strict_types=1);

namespace App\Core;

final class TextFormat
{
    private const MINOR_WORDS = [
        'y', 'e', 'o', 'u', 'ni', 'a', 'al', 'de', 'del', 'el', 'la', 'las', 'los', 'lo',
        'en', 'con', 'sin', 'por', 'para', 'un', 'una', 'unos', 'unas', 'que', 'se',
    ];

    /**
     * Formatea el título de una canción con mayúscula inicial en cada palabra,
     * manteniendo en minúscula los conectores/artículos cortos en español (salvo al inicio).
     */
    public static function songTitle(string $rawTitle): string
    {
        $trimmed = trim($rawTitle);
        if ($trimmed === '') {
            return '';
        }

        $tokens  = preg_split('/(\s+)/u', $trimmed, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$trimmed];
        $wordIdx = 0;
        $out     = '';

        foreach ($tokens as $tok) {
            if ($tok === '' || preg_match('/^\s+$/u', $tok)) {
                $out .= $tok;
                continue;
            }

            if (preg_match('/^([¡¿(\[\{"“‘\x27]*)(.+)$/u', $tok, $m)) {
                $lead = $m[1];
                $core = $m[2];
            } else {
                $lead = '';
                $core = $tok;
            }

            $lower     = mb_strtolower($core, 'UTF-8');
            $cleanWord = trim($lower, ",.;:!?)]}\"”’'");

            if ($wordIdx > 0 && in_array($cleanWord, self::MINOR_WORDS, true)) {
                $out .= $lead . $lower;
            } else {
                $out .= $lead
                    . mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8')
                    . mb_substr($lower, 1, null, 'UTF-8');
            }

            $wordIdx++;
        }

        return $out;
    }

    /**
     * Normaliza un texto para búsquedas insensibles a mayúsculas y tildes/diacríticos.
     */
    public static function normalizeForSearch(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');

        return strtr($lower, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n', 'ç' => 'c',
        ]);
    }

    /**
     * Normaliza letras/contenido para búsqueda ignorando acordes/etiquetas entre corchetes [...],
     * marcas de repetición (//), signos de puntuación, saltos de línea y tildes.
     */
    public static function normalizeLyricsForSearch(string $text): string
    {
        // Quitar acordes o etiquetas entre corchetes, ej. [G], [Am7], [x2], [CORO]
        $clean = preg_replace('/\[[^\]]*\]/u', '', $text) ?? $text;
        // Reemplazar marcas de repetición (//, /) y puntuación común por espacio
        $clean = str_replace(['//', '/'], ' ', $clean);
        $clean = preg_replace('/[¡!¿?.,;:"\'“”‘’()«»—–\-_|*]+/u', ' ', $clean) ?? $clean;
        // Colapsar espacios y saltos de línea
        $clean = preg_replace('/\s+/u', ' ', trim($clean)) ?? trim($clean);

        return self::normalizeForSearch($clean);
    }

    /**
     * Devuelve texto relativo en español ("hace 11 días") y fecha/hora exacta ("05/12/2026 15:00:45").
     *
     * @return array{relative: string, exact: string}
     */
    public static function relativeTime(?string $rawDateTime): array
    {
        $raw = trim((string) $rawDateTime);
        if ($raw === '' || $raw === '0000-00-00' || $raw === '0000-00-00 00:00:00') {
            return ['relative' => '', 'exact' => ''];
        }

        $ts = strtotime($raw);
        if ($ts === false) {
            return ['relative' => $raw, 'exact' => $raw];
        }

        $exact = strlen($raw) > 10 ? date('d/m/Y H:i:s', $ts) : date('d/m/Y', $ts);
        $diff  = max(0, time() - $ts);

        if ($diff < 60) {
            $relative = 'hace unos segundos';
        } elseif ($diff < 3600) {
            $mins     = (int) floor($diff / 60);
            $relative = $mins === 1 ? 'hace 1 minuto' : "hace {$mins} minutos";
        } elseif ($diff < 86400) {
            $hours    = (int) floor($diff / 3600);
            $relative = $hours === 1 ? 'hace 1 hora' : "hace {$hours} horas";
        } elseif ($diff < 2592000) {
            $days     = (int) floor($diff / 86400);
            $relative = $days === 1 ? 'hace 1 día' : "hace {$days} días";
        } elseif ($diff < 31536000) {
            $months   = (int) floor($diff / 2592000);
            $relative = $months === 1 ? 'hace 1 mes' : "hace {$months} meses";
        } else {
            $years    = (int) floor($diff / 31536000);
            $relative = $years === 1 ? 'hace 1 año' : "hace {$years} años";
        }

        return ['relative' => $relative, 'exact' => $exact];
    }
}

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
}

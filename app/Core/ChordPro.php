<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Utilidad liviana para interpretar, limpiar y transponer acordes en formato ChordPro
 * (ej. "[G]Sublime [C]gracia", "[Am7/G]...", "[Sol]..." o "[Do#m7]...").
 */
final class ChordPro
{
    /**
     * Patrón estricto para distinguir acordes musicales dentro de [corchetes]
     * y evitar confundirlos con etiquetas de sección como [CORO] o [ESTROFA 1].
     */
    private const CHORD_INNER_REGEX = '/^(?:(?:Do|Re|Mi|Fa|Sol|La|Si|[A-G])(?:#|b)?(?:(?:maj|min|dim|aug|sus|add|m|M)?(?:\d{1,2})?(?:sus[24]|add\d{1,2}|dim|aug|maj\d?|m\d?|\+|-|°)?){0,3})(?:\/(?:Do|Re|Mi|Fa|Sol|La|Si|[A-G])(?:#|b)?)?$/';

    private const ENGLISH_SHARP = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
    private const SPANISH_SHARP = ['Do', 'Do#', 'Re', 'Re#', 'Mi', 'Fa', 'Fa#', 'Sol', 'Sol#', 'La', 'La#', 'Si'];

    /** @var array<string, array{idx:int, spanish:bool}> */
    private const ROOT_MAP = [
        'C' => ['idx' => 0, 'spanish' => false],
        'C#' => ['idx' => 1, 'spanish' => false],
        'Db' => ['idx' => 1, 'spanish' => false],
        'D' => ['idx' => 2, 'spanish' => false],
        'D#' => ['idx' => 3, 'spanish' => false],
        'Eb' => ['idx' => 3, 'spanish' => false],
        'E' => ['idx' => 4, 'spanish' => false],
        'Fb' => ['idx' => 4, 'spanish' => false],
        'E#' => ['idx' => 5, 'spanish' => false],
        'F' => ['idx' => 5, 'spanish' => false],
        'F#' => ['idx' => 6, 'spanish' => false],
        'Gb' => ['idx' => 6, 'spanish' => false],
        'G' => ['idx' => 7, 'spanish' => false],
        'G#' => ['idx' => 8, 'spanish' => false],
        'Ab' => ['idx' => 8, 'spanish' => false],
        'A' => ['idx' => 9, 'spanish' => false],
        'A#' => ['idx' => 10, 'spanish' => false],
        'Bb' => ['idx' => 10, 'spanish' => false],
        'B' => ['idx' => 11, 'spanish' => false],
        'Cb' => ['idx' => 11, 'spanish' => false],
        'B#' => ['idx' => 0, 'spanish' => false],
        'Do' => ['idx' => 0, 'spanish' => true],
        'Do#' => ['idx' => 1, 'spanish' => true],
        'Reb' => ['idx' => 1, 'spanish' => true],
        'Re' => ['idx' => 2, 'spanish' => true],
        'Re#' => ['idx' => 3, 'spanish' => true],
        'Mib' => ['idx' => 3, 'spanish' => true],
        'Mi' => ['idx' => 4, 'spanish' => true],
        'Fa' => ['idx' => 5, 'spanish' => true],
        'Fa#' => ['idx' => 6, 'spanish' => true],
        'Solb' => ['idx' => 6, 'spanish' => true],
        'Sol' => ['idx' => 7, 'spanish' => true],
        'Sol#' => ['idx' => 8, 'spanish' => true],
        'Lab' => ['idx' => 8, 'spanish' => true],
        'La' => ['idx' => 9, 'spanish' => true],
        'La#' => ['idx' => 10, 'spanish' => true],
        'Sib' => ['idx' => 10, 'spanish' => true],
        'Si' => ['idx' => 11, 'spanish' => true],
    ];

    public static function isChordToken(string $inner): bool
    {
        $trimmed = trim($inner);
        if ($trimmed === '' || strlen($trimmed) > 16) {
            return false;
        }
        return preg_match(self::CHORD_INNER_REGEX, $trimmed) === 1;
    }

    public static function hasChords(string $text): bool
    {
        if (!str_contains($text, '[')) {
            return false;
        }
        if (preg_match_all('/\[([^\[\]\r\n]{1,16})\]/', $text, $matches) < 1) {
            return false;
        }
        foreach ($matches[1] as $token) {
            if (self::isChordToken($token)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Elimina únicamente los acordes ChordPro válidos, dejando intacta la letra limpia.
     */
    public static function stripChords(string $text): string
    {
        if (!str_contains($text, '[')) {
            return $text;
        }

        $cleaned = preg_replace_callback(
            '/\[([^\[\]\r\n]{1,16})\]/',
            static fn(array $m): string => self::isChordToken($m[1]) ? '' : $m[0],
            $text
        );

        return is_string($cleaned) ? $cleaned : $text;
    }

    public static function transposeChord(string $chord, int $semitones): string
    {
        $clean = trim($chord);
        if ($semitones === 0 || !self::isChordToken($clean)) {
            return $clean;
        }

        $parts = explode('/', $clean, 2);
        $main  = self::transposeRootPart($parts[0], $semitones);
        if (isset($parts[1]) && $parts[1] !== '') {
            $bass = self::transposeRootPart($parts[1], $semitones);
            return $main . '/' . $bass;
        }
        return $main;
    }

    private static function transposeRootPart(string $part, int $semitones): string
    {
        if (!preg_match('/^(Do|Re|Mi|Fa|Sol|La|Si|[A-G])(#|b)?(.*)$/', $part, $m)) {
            return $part;
        }
        $rootKey = $m[1] . ($m[2] ?? '');
        $suffix  = $m[3] ?? '';
        if (!isset(self::ROOT_MAP[$rootKey])) {
            return $part;
        }

        $info   = self::ROOT_MAP[$rootKey];
        $newIdx = (($info['idx'] + $semitones) % 12 + 12) % 12;
        $table  = $info['spanish'] ? self::SPANISH_SHARP : self::ENGLISH_SHARP;

        return $table[$newIdx] . $suffix;
    }

    public static function transposeText(string $text, int $semitones): string
    {
        if ($semitones === 0 || !str_contains($text, '[')) {
            return $text;
        }

        $result = preg_replace_callback(
            '/\[([^\[\]\r\n]{1,16})\]/',
            static function (array $m) use ($semitones): string {
                if (!self::isChordToken($m[1])) {
                    return $m[0];
                }
                return '[' . self::transposeChord($m[1], $semitones) . ']';
            },
            $text
        );

        return is_string($result) ? $result : $text;
    }

    /**
     * Renderiza texto con acordes en HTML seguro posicionando cada acorde sobre su sílaba.
     */
    public static function renderHtml(string $text, int $semitones = 0): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines      = explode("\n", $normalized);
        $htmlLines  = [];

        foreach ($lines as $line) {
            $hasLineChords = self::hasChords($line);
            if (!$hasLineChords) {
                $htmlLines[] = '<div class="hm-chord-line">' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</div>';
                continue;
            }

            $tokens = preg_split('/(\[[^\[\]\r\n]{1,16}\])/', $line, -1, PREG_SPLIT_DELIM_CAPTURE);
            if (!is_array($tokens)) {
                $htmlLines[] = '<div class="hm-chord-line">' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</div>';
                continue;
            }

            $lineOut      = '';
            $pendingChord = null;

            foreach ($tokens as $tok) {
                if ($tok === '') {
                    continue;
                }
                if (preg_match('/^\[([^\[\]\r\n]{1,16})\]$/', $tok, $m) && self::isChordToken($m[1])) {
                    if ($pendingChord !== null) {
                        $lineOut .= '<span class="hm-chord-pair"><span class="hm-chord">'
                            . htmlspecialchars($pendingChord, ENT_QUOTES, 'UTF-8')
                            . '</span><span class="hm-chord-lyric">&nbsp;</span></span>';
                    }
                    $pendingChord = self::transposeChord($m[1], $semitones);
                    continue;
                }

                $safeText = htmlspecialchars($tok, ENT_QUOTES, 'UTF-8');
                if ($pendingChord !== null) {
                    $lineOut .= '<span class="hm-chord-pair"><span class="hm-chord">'
                        . htmlspecialchars($pendingChord, ENT_QUOTES, 'UTF-8')
                        . '</span><span class="hm-chord-lyric">' . $safeText . '</span></span>';
                    $pendingChord = null;
                } else {
                    $lineOut .= '<span class="hm-chord-pair"><span class="hm-chord hm-chord-empty">&nbsp;</span><span class="hm-chord-lyric">'
                        . $safeText . '</span></span>';
                }
            }

            if ($pendingChord !== null) {
                $lineOut .= '<span class="hm-chord-pair"><span class="hm-chord">'
                    . htmlspecialchars($pendingChord, ENT_QUOTES, 'UTF-8')
                    . '</span><span class="hm-chord-lyric">&nbsp;</span></span>';
            }

            $htmlLines[] = '<div class="hm-chord-line hm-chord-line-annotated">' . $lineOut . '</div>';
        }

        return implode('', $htmlLines);
    }
}

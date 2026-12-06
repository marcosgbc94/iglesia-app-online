<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Generador PDF 1.4 ligero y sin dependencias externas (puro PHP).
 * Usa fuentes estándar Type1 (Helvetica / Bold / Oblique) con WinAnsiEncoding
 * para soporte completo de caracteres en español (tildes, ñ, ¿, ¡, etc.).
 */
final class SimplePdf
{
    private const PAGE_WIDTH    = 612.0; // Carta (Letter) 8.5 x 11 in
    private const PAGE_HEIGHT   = 792.0;
    private const MARGIN_LEFT   = 54.0;
    private const MARGIN_RIGHT  = 54.0;
    private const MARGIN_TOP    = 54.0;
    private const MARGIN_BOTTOM = 56.0;

    /** @var array<int, string> */
    private array $pages = [];
    private int $currentPage = -1;
    private float $y = 0.0;
    private string $footerLeft = 'Himnario';

    /** @var array<int, int> Mapa Unicode -> Windows-1252 (0x80-0x9F) */
    private const CP1252_EXTRA = [
        0x20AC => 0x80, // €
        0x201A => 0x82, // ‚
        0x0192 => 0x83, // ƒ
        0x201E => 0x84, // „
        0x2026 => 0x85, // …
        0x2020 => 0x86, // †
        0x2021 => 0x87, // ‡
        0x02C6 => 0x88, // ˆ
        0x2030 => 0x89, // ‰
        0x0160 => 0x8A, // Š
        0x2039 => 0x8B, // ‹
        0x0152 => 0x8C, // Œ
        0x017D => 0x8E, // Ž
        0x2018 => 0x91, // ‘
        0x2019 => 0x92, // ’
        0x201C => 0x93, // “
        0x201D => 0x94, // ”
        0x2022 => 0x95, // •
        0x2013 => 0x96, // –
        0x2014 => 0x97, // —
        0x02DC => 0x98, // ˜
        0x2122 => 0x99, // ™
        0x0161 => 0x9A, // š
        0x203A => 0x9B, // ›
        0x0153 => 0x9C, // œ
        0x017E => 0x9E, // ž
        0x0178 => 0x9F, // Ÿ
    ];

    public function __construct(string $footerLeft = 'Himnario')
    {
        $this->footerLeft = $footerLeft;
        $this->addPage();
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->y = self::PAGE_HEIGHT - self::MARGIN_TOP;
    }

    public function contentWidth(): float
    {
        return self::PAGE_WIDTH - self::MARGIN_LEFT - self::MARGIN_RIGHT;
    }

    public function ensureSpace(float $neededHeight): void
    {
        if (($this->y - $neededHeight) < self::MARGIN_BOTTOM) {
            $this->addPage();
        }
    }

    public function addSpacer(float $points): void
    {
        $this->y -= $points;
        if ($this->y < self::MARGIN_BOTTOM) {
            $this->addPage();
        }
    }

    /**
     * Encabezado principal del documento: insignia de código + título + metadatos + tópicos.
     */
    public function addSongHeader(
        string $code,
        string $title,
        string $metaLine = '',
        string $tagsLine = ''
    ): void {
        $x = self::MARGIN_LEFT;
        $maxW = $this->contentWidth();

        // Insignia de código (pill azul suave)
        $codeTrim = trim($code);
        if ($codeTrim !== '') {
            $badgeTextW = $this->estimateTextWidth($codeTrim, 9.5, true);
            $badgeW = $badgeTextW + 14.0;
            $badgeH = 18.0;
            $badgeY = $this->y - $badgeH;

            $this->appendStream(sprintf(
                "0.878 0.949 0.996 rg\n%.2f %.2f %.2f %.2f re f\n",
                $x,
                $badgeY,
                $badgeW,
                $badgeH
            ));
            $this->appendStream(sprintf(
                "0.490 0.827 0.988 RG\n0.7 w\n%.2f %.2f %.2f %.2f re S\n",
                $x,
                $badgeY,
                $badgeW,
                $badgeH
            ));
            $this->drawTextLine($codeTrim, $x + 7.0, $badgeY + 5.5, 9.5, 'F2', [0.024, 0.349, 0.522]);
            $this->y -= ($badgeH + 10.0);
        }

        // Título principal
        $titleLines = $this->wrapText($title, 19.0, true, $maxW);
        foreach ($titleLines as $line) {
            $this->ensureSpace(24.0);
            $this->y -= 20.0;
            $this->drawTextLine($line, $x, $this->y, 19.0, 'F2', [0.059, 0.090, 0.165]);
            $this->y -= 4.0;
        }

        // Línea de metadatos (tipo, tono, número, página, autores)
        $metaTrim = trim($metaLine);
        if ($metaTrim !== '') {
            $this->y -= 2.0;
            $metaLines = $this->wrapText($metaTrim, 10.0, false, $maxW);
            foreach ($metaLines as $line) {
                $this->ensureSpace(15.0);
                $this->y -= 13.0;
                $this->drawTextLine($line, $x, $this->y, 10.0, 'F1', [0.392, 0.455, 0.545]);
                $this->y -= 2.0;
            }
        }

        // Línea de tópicos / tags
        $tagsTrim = trim($tagsLine);
        if ($tagsTrim !== '') {
            $tagsLines = $this->wrapText($tagsTrim, 9.0, false, $maxW);
            foreach ($tagsLines as $line) {
                $this->ensureSpace(14.0);
                $this->y -= 12.0;
                $this->drawTextLine($line, $x, $this->y, 9.0, 'F3', [0.231, 0.510, 0.965]);
                $this->y -= 2.0;
            }
        }

        // Separador horizontal
        $this->y -= 8.0;
        $this->appendStream(sprintf(
            "0.820 0.855 0.902 RG\n0.8 w\n%.2f %.2f m %.2f %.2f l S\n",
            $x,
            $this->y,
            $x + $maxW,
            $this->y
        ));
        $this->y -= 14.0;
    }

    /**
     * Sub-encabezado para cada canción dentro de un Mix.
     */
    public function addSubSongHeader(string $title, string $tone = ''): void
    {
        $label = trim($tone) !== '' ? "{$title} (Tono: {$tone})" : $title;
        $lines = $this->wrapText($label, 12.5, true, $this->contentWidth() - 12.0);
        $blockH = count($lines) * 16.0 + 12.0;

        $this->ensureSpace($blockH + 28.0);
        $this->y -= 6.0;

        $topY = $this->y;
        $barH = count($lines) * 16.0 + 4.0;
        $this->appendStream(sprintf(
            "0.145 0.388 0.922 rg\n%.2f %.2f 3.0 %.2f re f\n",
            self::MARGIN_LEFT,
            $topY - $barH,
            $barH
        ));

        foreach ($lines as $line) {
            $this->y -= 14.5;
            $this->drawTextLine($line, self::MARGIN_LEFT + 10.0, $this->y, 12.5, 'F2', [0.118, 0.251, 0.686]);
            $this->y -= 1.5;
        }

        $this->y -= 10.0;
    }

    /**
     * Bloque de diapositiva / estrofa con título de sección opcional.
     * Evita partir estrofas cortas entre dos páginas cuando es posible.
     *
     * @param array<int, string> $rawLines
     */
    public function addSlideBlock(string $section, array $rawLines): void
    {
        $maxW = $this->contentWidth();
        $wrappedLines = [];
        foreach ($rawLines as $rawLine) {
            $trimmed = trim($rawLine);
            if ($trimmed === '') {
                $wrappedLines[] = '';
                continue;
            }
            foreach ($this->wrapText($trimmed, 12.0, false, $maxW) as $wl) {
                $wrappedLines[] = $wl;
            }
        }

        if (empty($wrappedLines)) {
            return;
        }

        $sectionTrim = trim($section);
        $lineHeight  = 17.5;
        $sectionH    = $sectionTrim !== '' ? 16.0 : 0.0;
        $blockH      = $sectionH + (count($wrappedLines) * $lineHeight) + 10.0;

        // Si cabe en una página completa, mantener el bloque junto
        $usableHeight = self::PAGE_HEIGHT - self::MARGIN_TOP - self::MARGIN_BOTTOM;
        if ($blockH <= $usableHeight) {
            $this->ensureSpace($blockH);
        } elseif ($sectionTrim !== '') {
            $this->ensureSpace($sectionH + ($lineHeight * 2));
        }

        if ($sectionTrim !== '') {
            $this->y -= 12.0;
            $secUpper = function_exists('mb_strtoupper')
                ? mb_strtoupper($sectionTrim, 'UTF-8')
                : strtoupper($sectionTrim);
            $this->drawTextLine($secUpper, self::MARGIN_LEFT, $this->y, 9.0, 'F2', [0.392, 0.455, 0.545]);
            $this->y -= 5.0;
        }

        foreach ($wrappedLines as $line) {
            $this->ensureSpace($lineHeight);
            if ($line === '') {
                $this->y -= ($lineHeight * 0.5);
                continue;
            }
            $this->y -= 14.0;
            $this->drawTextLine($line, self::MARGIN_LEFT, $this->y, 12.0, 'F1', [0.118, 0.161, 0.231]);
            $this->y -= 3.5;
        }

        $this->y -= 10.0;
    }

    /**
     * Genera y devuelve el contenido binario completo del PDF.
     */
    public function output(): string
    {
        $totalPages = count($this->pages);
        $this->applyFooters($totalPages);

        $objects = [];
        // 1: Catalog
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        // 2: Pages (se rellena después de conocer los IDs de página)
        $objects[2] = '';
        // 3, 4, 5: Fuentes estándar con WinAnsiEncoding
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';

        $pageObjIds = [];
        $nextId = 6;

        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId    = $nextId++;

            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.0f %.0f] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
            $pageObjIds[] = $pageId;
        }

        $kidsRef = implode(' ', array_map(static fn(int $id): string => "{$id} 0 R", $pageObjIds));
        $objects[2] = sprintf('<< /Type /Pages /Kids [ %s ] /Count %d >>', $kidsRef, count($pageObjIds));

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $objCount   = count($objects) + 1;
        $pdf .= "xref\n0 {$objCount}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $objCount; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$objCount} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function applyFooters(int $totalPages): void
    {
        $yLine = 38.0;
        $yText = 26.0;
        $xLeft = self::MARGIN_LEFT;
        $xRightEdge = self::PAGE_WIDTH - self::MARGIN_RIGHT;

        for ($i = 0; $i < $totalPages; $i++) {
            $pageNum = $i + 1;
            $rightText = "Página {$pageNum} de {$totalPages}";
            $rightW = $this->estimateTextWidth($rightText, 8.5, false);

            $footer = sprintf(
                "0.886 0.910 0.941 RG\n0.5 w\n%.2f %.2f m %.2f %.2f l S\n",
                $xLeft,
                $yLine,
                $xRightEdge,
                $yLine
            );
            $footer .= $this->buildTextCommand($this->footerLeft, $xLeft, $yText, 8.5, 'F1', [0.580, 0.639, 0.722]);
            $footer .= $this->buildTextCommand($rightText, $xRightEdge - $rightW, $yText, 8.5, 'F1', [0.580, 0.639, 0.722]);

            $this->pages[$i] .= $footer;
        }
    }

    /**
     * @param array{0: float, 1: float, 2: float} $rgb
     */
    private function drawTextLine(string $text, float $x, float $y, float $size, string $font, array $rgb): void
    {
        $this->appendStream($this->buildTextCommand($text, $x, $y, $size, $font, $rgb));
    }

    /**
     * @param array{0: float, 1: float, 2: float} $rgb
     */
    private function buildTextCommand(string $text, float $x, float $y, float $size, string $font, array $rgb): string
    {
        $encoded = $this->escapePdfString($this->utf8ToWinAnsi($text));
        return sprintf(
            "BT\n%.3f %.3f %.3f rg\n/%s %.2f Tf\n1 0 0 1 %.2f %.2f Tm\n(%s) Tj\nET\n",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $font,
            $size,
            $x,
            $y,
            $encoded
        );
    }

    private function appendStream(string $chunk): void
    {
        $this->pages[$this->currentPage] .= $chunk;
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, float $fontSize, bool $bold, float $maxWidth): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if ($text === '') {
            return [];
        }

        if ($this->estimateTextWidth($text, $fontSize, $bold) <= $maxWidth) {
            return [$text];
        }

        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : ($current . ' ' . $word);
            if ($this->estimateTextWidth($candidate, $fontSize, $bold) <= $maxWidth) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                // Palabra más larga que el ancho completo: dividir por caracteres
                $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [$word];
                $chunk = '';
                foreach ($chars as $ch) {
                    if ($this->estimateTextWidth($chunk . $ch, $fontSize, $bold) > $maxWidth && $chunk !== '') {
                        $lines[] = $chunk;
                        $chunk = $ch;
                    } else {
                        $chunk .= $ch;
                    }
                }
                $current = $chunk;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private function estimateTextWidth(string $text, float $fontSize, bool $bold): float
    {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false) {
            return strlen($text) * $fontSize * 0.55;
        }

        $narrow = ['i', 'l', 'I', '!', '.', ',', ':', ';', '|', '\'', '`', 'j', 't', 'f', 'r', ' ', '(', ')', '[', ']', '/', 'í', 'ì', 'î', 'ï'];
        $wide   = ['W', 'M', 'm', 'w', 'G', 'O', 'Q', 'D', 'H', 'N', 'U', 'A', 'B', 'C', 'K', 'R', 'S', 'V', 'X', 'Y', '@', '%', '&', 'Ó', 'Ú', 'Á', 'Ñ'];

        $units = 0.0;
        foreach ($chars as $ch) {
            if ($ch === ' ') {
                $units += 0.28;
            } elseif (in_array($ch, $narrow, true)) {
                $units += 0.30;
            } elseif (in_array($ch, $wide, true)) {
                $units += 0.76;
            } elseif (ctype_upper($ch)) {
                $units += 0.67;
            } else {
                $units += 0.54;
            }
        }

        if ($bold) {
            $units *= 1.06;
        }

        return $units * $fontSize;
    }

    private function utf8ToWinAnsi(string $text): string
    {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false) {
            return $text;
        }

        $out = '';
        foreach ($chars as $ch) {
            $cp = $this->utf8Ord($ch);
            if ($cp < 0x20) {
                continue;
            }
            if ($cp <= 0x7F || ($cp >= 0xA0 && $cp <= 0xFF)) {
                $out .= chr($cp);
            } elseif (isset(self::CP1252_EXTRA[$cp])) {
                $out .= chr(self::CP1252_EXTRA[$cp]);
            } else {
                $out .= ' ';
            }
        }

        return $out;
    }

    private function utf8Ord(string $ch): int
    {
        if (function_exists('mb_ord')) {
            return (int) mb_ord($ch, 'UTF-8');
        }
        $b0 = ord($ch[0]);
        if ($b0 < 0x80) {
            return $b0;
        }
        if (($b0 & 0xE0) === 0xC0 && isset($ch[1])) {
            return (($b0 & 0x1F) << 6) | (ord($ch[1]) & 0x3F);
        }
        if (($b0 & 0xF0) === 0xE0 && isset($ch[2])) {
            return (($b0 & 0x0F) << 12) | ((ord($ch[1]) & 0x3F) << 6) | (ord($ch[2]) & 0x3F);
        }
        if (($b0 & 0xF8) === 0xF0 && isset($ch[3])) {
            return (($b0 & 0x07) << 18) | ((ord($ch[1]) & 0x3F) << 12) | ((ord($ch[2]) & 0x3F) << 6) | (ord($ch[3]) & 0x3F);
        }
        return 0x20;
    }

    private function escapePdfString(string $raw): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $raw);
    }
}

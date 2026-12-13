<?php
/**
 * Vista de impresión limpia para 1 o varias canciones (y Mix).
 * @var array<int, array<string, mixed>> $payloads
 * @var string $docTitle
 */
$formatSongTitle = static fn(string $rawTitle): string => \App\Core\TextFormat::songTitle($rawTitle);
$totalSongs = count($payloads ?? []);
$anySongHasChords = false;
foreach (($payloads ?? []) as $p) {
    if (!empty($p['has_chords'])) {
        $anySongHasChords = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($docTitle ?? 'Imprimir - Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        @page {
            size: letter;
            margin: 16mm 18mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
            background: #f1f5f9;
            line-height: 1.5;
        }

        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            background: #0f172a;
            color: #f8fafc;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.2);
        }

        .print-toolbar-title {
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .print-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .print-btn {
            border: 0;
            border-radius: 6px;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .print-btn-primary {
            background: #2563eb;
            color: #ffffff;
        }

        .print-btn-primary:hover {
            background: #1d4ed8;
        }

        .print-btn-secondary {
            background: #334155;
            color: #f8fafc;
        }

        .print-btn-secondary:hover {
            background: #475569;
        }

        .print-sheet {
            max-width: 820px;
            margin: 24px auto;
            background: #ffffff;
            padding: 36px 44px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
        }

        .song-doc + .song-doc {
            margin-top: 40px;
            padding-top: 32px;
            border-top: 2px dashed #cbd5e1;
            page-break-before: always;
            break-before: page;
        }

        .song-header {
            padding-bottom: 14px;
            margin-bottom: 18px;
            border-bottom: 1px solid #cbd5e1;
        }

        .song-code {
            display: inline-block;
            background: #e0f2fe;
            color: #075985;
            border: 1px solid #7dd3fc;
            border-radius: 4px;
            padding: 2px 8px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.03em;
            margin-bottom: 8px;
        }

        .song-title {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }

        .song-meta {
            margin-top: 6px;
            font-size: 13px;
            color: #64748b;
        }

        .song-tags {
            margin-top: 5px;
            font-size: 12px;
            font-style: italic;
            color: #2563eb;
        }

        .mix-sub-header {
            margin: 22px 0 12px;
            padding: 3px 0 3px 10px;
            border-left: 3px solid #2563eb;
            font-size: 16px;
            font-weight: 700;
            color: #1e40af;
            page-break-after: avoid;
            break-after: avoid;
        }

        .slide-block {
            margin-bottom: 16px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .slide-section {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 4px;
        }

        .slide-lyrics {
            margin: 0;
            font-size: 15px;
            line-height: 1.55;
            color: #1e293b;
            white-space: pre-wrap;
        }

        .slide-lyrics-chords {
            display: none;
            font-size: 15px;
            color: #1e293b;
        }

        body.show-chords .slide-lyrics-clean { display: none; }
        body.show-chords .slide-lyrics-chords { display: block; }

        .hm-chord-line { display: block; line-height: 1.45; }
        .hm-chord-line-annotated {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            line-height: 1.15;
            margin-bottom: 4px;
        }
        .hm-chord-pair {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            white-space: pre;
        }
        .hm-chord {
            font-size: 11px;
            font-weight: 700;
            color: #1d4ed8;
            line-height: 1.1;
            padding-right: 4px;
        }
        .hm-chord-empty { visibility: hidden; }
        .print-chords-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #e2e8f0;
            cursor: pointer;
            margin-right: 6px;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .no-print {
                display: none !important;
            }

            .print-sheet {
                max-width: none;
                margin: 0;
                padding: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .song-doc + .song-doc {
                margin-top: 0;
                padding-top: 0;
                border-top: 0;
            }

            .song-code {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .mix-sub-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar no-print">
        <div class="print-toolbar-title">
            <?= htmlspecialchars($docTitle ?? 'Imprimir - Himnario', ENT_QUOTES, 'UTF-8') ?>
            <?php if ($totalSongs > 1): ?>
                (<?= $totalSongs ?> canciones)
            <?php endif; ?>
        </div>
        <div class="print-toolbar-actions">
            <?php if ($anySongHasChords): ?>
                <label class="print-chords-toggle">
                    <input type="checkbox" id="togglePrintChords" checked onchange="document.body.classList.toggle('show-chords', this.checked)">
                    <span>Mostrar acordes</span>
                </label>
            <?php endif; ?>
            <button type="button" class="print-btn print-btn-primary" onclick="window.print()">Imprimir</button>
            <button type="button" class="print-btn print-btn-secondary" onclick="window.close()">Cerrar</button>
        </div>
    </div>

    <main class="print-sheet">
        <?php foreach ($payloads as $payload): ?>
            <?php
            $song   = $payload['song'];
            $slides = $payload['slides'] ?? [];
            $isMix  = (bool) ($payload['is_mix'] ?? false);
            $code   = trim((string) ($song['codigo'] ?? ''));
            $title  = $formatSongTitle((string) ($song['titulo'] ?? 'Canción'));

            $metaParts = [];
            if (!empty($song['tipo_nombre'])) {
                $metaParts[] = (string) $song['tipo_nombre'];
            }
            if (!empty($song['tono'])) {
                $metaParts[] = 'Tono: ' . (string) $song['tono'];
            }
            if (!empty($song['numero'])) {
                $metaParts[] = 'N° ' . (int) $song['numero'];
            }
            if (!empty($song['pagina'])) {
                $metaParts[] = 'Pág. ' . (int) $song['pagina'];
            }
            $authors = trim((string) ($slides[0]['autores'] ?? ''));
            if ($authors !== '') {
                $metaParts[] = $authors;
            }

            $tagNames = [];
            if (!empty($song['tags']) && is_array($song['tags'])) {
                foreach ($song['tags'] as $tg) {
                    $name = trim((string) ($tg['nombre'] ?? ''));
                    if ($name !== '') {
                        $tagNames[] = '#' . $name;
                    }
                }
            }
            $lastSubTitle = '';
            ?>
            <article class="song-doc">
                <header class="song-header">
                    <?php if ($code !== ''): ?>
                        <div class="song-code"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <h1 class="song-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if (!empty($metaParts)): ?>
                        <div class="song-meta"><?= htmlspecialchars(implode(' · ', $metaParts), ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <?php if (!empty($tagNames)): ?>
                        <div class="song-tags"><?= htmlspecialchars(implode('  ', $tagNames), ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </header>

                <?php foreach ($slides as $slide): ?>
                    <?php
                    $subTitle = $formatSongTitle((string) ($slide['titulo'] ?? ''));
                    if ($isMix && $subTitle !== '' && $subTitle !== $lastSubTitle):
                        $lastSubTitle = $subTitle;
                        $subTone = trim((string) ($slide['tono'] ?? ''));
                    ?>
                        <div class="mix-sub-header">
                            <?= htmlspecialchars($subTitle, ENT_QUOTES, 'UTF-8') ?><?= $subTone !== '' ? ' (Tono: ' . htmlspecialchars($subTone, ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                        </div>
                    <?php endif; ?>

                    <?php
                    $section    = trim((string) ($slide['seccion'] ?? ''));
                    $body       = trim(str_replace(["\r\n", "\r"], "\n", (string) ($slide['texto'] ?? '')));
                    $chordBody  = trim(str_replace(["\r\n", "\r"], "\n", (string) ($slide['texto_acordes'] ?? '')));
                    $hasChords  = !empty($slide['tiene_acordes']) && $chordBody !== '';
                    if ($body === '') continue;
                    ?>
                    <section class="slide-block">
                        <?php if ($section !== ''): ?>
                            <div class="slide-section"><?= htmlspecialchars($section, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <?php if ($hasChords): ?>
                            <div class="slide-lyrics slide-lyrics-clean"><?= htmlspecialchars($body, ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="slide-lyrics-chords"><?= \App\Core\ChordPro::renderHtml($chordBody) ?></div>
                        <?php else: ?>
                            <div class="slide-lyrics"><?= htmlspecialchars($body, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </article>
        <?php endforeach; ?>
    </main>

    <script>
        <?php if ($anySongHasChords): ?>
        document.body.classList.add('show-chords');
        <?php endif; ?>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 250);
        });
    </script>
</body>
</html>

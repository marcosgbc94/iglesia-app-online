<?php

declare(strict_types=1);

use App\Core\ChordPro;

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isNotFound = !empty($notFound) || empty($setlist);

$formattedDate = '';
if (!$isNotFound && !empty($setlist['fecha_culto']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $setlist['fecha_culto'], $dm)) {
    $formattedDate = $dm[3] . '/' . $dm[2] . '/' . $dm[1];
}

$pageTitle = $isNotFound
    ? 'Lista no disponible'
    : ((string) ($setlist['nombre'] ?? 'Lista de culto') . ($formattedDate !== '' ? ' · ' . $formattedDate : ''));
$churchName = !$isNotFound ? trim((string) ($setlist['iglesia_nombre'] ?? '')) : '';
$songs      = !$isNotFound && is_array($setlist['songs'] ?? null) ? $setlist['songs'] : [];
$anyChords  = !$isNotFound && !empty($setlist['has_chords']);

$waLines = [];
if (!$isNotFound) {
    $header = '🎶 *' . (string) ($setlist['nombre'] ?? 'Lista de culto') . '*';
    if ($formattedDate !== '') {
        $header .= ' (' . $formattedDate . ')';
    }
    $waLines[] = $header;
    if ($churchName !== '') {
        $waLines[] = $churchName;
    }
    if (!empty($setlist['notas'])) {
        $waLines[] = '📝 ' . (string) $setlist['notas'];
    }
    $waLines[] = '';
    foreach ($songs as $s) {
        $line = (int) $s['order'] . '. ' . (string) $s['title'];
        if (!empty($s['tone'])) {
            $line .= ' [' . (string) $s['tone'] . ']';
        }
        $waLines[] = $line;
    }
}
$waSummaryText = implode("\n", $waLines);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        :root {
            --bg: #f4f6fb;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #2563eb;
            --primary-soft: #eff6ff;
            --accent: #0f766e;
            --radius: 14px;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0b1120;
                --surface: #111827;
                --border: #1f2937;
                --text: #f8fafc;
                --muted: #94a3b8;
                --primary: #60a5fa;
                --primary-soft: rgba(59, 130, 246, 0.14);
                --accent: #38bdf8;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .wrap {
            max-width: 820px;
            margin: 0 auto;
            padding: 18px 14px 48px;
        }
        .hero {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        .eyebrow {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--primary);
            margin-bottom: 4px;
        }
        h1 {
            margin: 0 0 6px;
            font-size: 1.45rem;
            line-height: 1.25;
        }
        .meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 14px;
            font-size: 0.88rem;
            color: var(--muted);
        }
        .notes {
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--primary-soft);
            font-size: 0.9rem;
        }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }
        .btn-sm {
            padding: 4px 10px;
            font-size: 0.78rem;
        }
        .btn.is-active {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }
        .index-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 16px;
        }
        .index-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            background: var(--surface);
            border: 1px solid var(--border);
            color: var(--text);
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 500;
        }
        .index-pill span.num {
            font-weight: 700;
            color: var(--primary);
        }
        .song-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            margin-bottom: 14px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        }
        .song-head {
            padding: 14px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 1px solid var(--border);
        }
        .song-title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            flex: 1 1 220px;
        }
        .song-num {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            background: var(--primary-soft);
            color: var(--primary);
            font-weight: 800;
            font-size: 0.86rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .song-title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
        }
        .song-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 3px;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 600;
            border: 1px solid var(--border);
            color: var(--muted);
        }
        .badge-tone {
            background: var(--primary-soft);
            border-color: transparent;
            color: var(--primary);
        }
        .song-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }
        .transpose-group {
            display: inline-flex;
            align-items: center;
            border: 1px solid var(--border);
            border-radius: 999px;
            overflow: hidden;
        }
        .transpose-group button {
            border: 0;
            background: transparent;
            color: var(--text);
            padding: 4px 9px;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
        }
        .transpose-group span {
            font-size: 0.76rem;
            font-weight: 700;
            min-width: 26px;
            text-align: center;
            color: var(--primary);
        }
        .song-media {
            padding: 10px 16px;
            border-bottom: 1px solid var(--border);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            background: rgba(148, 163, 184, 0.06);
        }
        .song-media audio {
            height: 34px;
            max-width: 100%;
            flex: 1 1 240px;
        }
        .song-body {
            padding: 16px;
        }
        .song-body.is-collapsed {
            display: none;
        }
        .lyric-block {
            margin-bottom: 16px;
        }
        .lyric-block:last-child {
            margin-bottom: 0;
        }
        .lyric-sec {
            font-size: 0.76rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--primary);
            margin-bottom: 4px;
        }
        .lyric-text {
            font-size: 1.02rem;
            line-height: 1.55;
            white-space: pre-wrap;
        }
        .lyric-text.has-chords {
            white-space: normal;
            line-height: 1.35;
        }
        .hm-chord-line {
            display: block;
            margin-bottom: 0.25rem;
        }
        .hm-chord-line-annotated {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            row-gap: 0.25rem;
            margin-bottom: 0.45rem;
        }
        .hm-chord-pair {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            white-space: pre;
        }
        .hm-chord {
            font-size: 0.76em;
            font-weight: 800;
            color: var(--primary);
            background: var(--primary-soft);
            border: 1px solid rgba(37, 99, 235, 0.28);
            border-radius: 5px;
            padding: 0.05em 0.36em;
            line-height: 1.15;
            margin-bottom: 0.18em;
            margin-right: 0.22em;
        }
        .hm-chord-empty {
            visibility: hidden;
            background: transparent;
            border-color: transparent;
            padding-left: 0;
            padding-right: 0;
            margin-right: 0;
        }
        .hm-chord-lyric {
            display: inline-block;
        }
        .empty-state {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 40px 20px;
            text-align: center;
            color: var(--muted);
        }
        .footer {
            text-align: center;
            font-size: 0.78rem;
            color: var(--muted);
            margin-top: 24px;
        }
        .d-none { display: none !important; }
    </style>
</head>
<body>
<div class="wrap">
    <?php if ($isNotFound): ?>
        <div class="empty-state">
            <h1 style="font-size: 1.25rem; color: var(--text);">Enlace no disponible</h1>
            <p style="margin: 8px 0 0;">Esta lista de culto no existe o el enlace compartido fue revocado por el equipo.</p>
        </div>
    <?php else: ?>
        <header class="hero">
            <div class="eyebrow"><?= htmlspecialchars($churchName !== '' ? $churchName : 'Lista de culto · Ensayo', ENT_QUOTES, 'UTF-8') ?></div>
            <h1><?= htmlspecialchars((string) ($setlist['nombre'] ?? 'Lista de culto'), ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="meta">
                <?php if ($formattedDate !== ''): ?>
                    <span>📅 <?= htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <span>🎵 <?= count($songs) ?> <?= count($songs) === 1 ? 'canción' : 'canciones' ?></span>
            </div>
            <?php if (!empty($setlist['notas'])): ?>
                <div class="notes"><?= htmlspecialchars((string) $setlist['notas'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <div class="toolbar">
                <button type="button" id="btnCopyWa" class="btn btn-primary">
                    📋 Copiar resumen para WhatsApp
                </button>
                <?php if ($anyChords): ?>
                    <button type="button" id="btnGlobalChords" class="btn is-active">
                        ♪ Acordes: visibles
                    </button>
                <?php endif; ?>
                <button type="button" id="btnToggleAllLyrics" class="btn">
                    Plegar letras
                </button>
            </div>
        </header>

        <?php if (!empty($songs)): ?>
            <nav class="index-pills" aria-label="Índice de canciones">
                <?php foreach ($songs as $s): ?>
                    <a href="#song-<?= (int) $s['order'] ?>" class="index-pill">
                        <span class="num">#<?= (int) $s['order'] ?></span>
                        <span><?= htmlspecialchars((string) $s['title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if (!empty($s['tone'])): ?>
                            <span style="color: var(--muted); font-size: 0.75rem;">(<?= htmlspecialchars((string) $s['tone'], ENT_QUOTES, 'UTF-8') ?>)</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php foreach ($songs as $s): ?>
                <?php
                $sHasChords = !empty($s['has_chords']);
                $sTone      = (string) ($s['tone'] ?? '');
                $sAudioUrl  = !empty($s['audio_url']) ? ($baseUrl . (string) $s['audio_url']) : '';
                $sVideoUrl  = (string) ($s['video_url'] ?? '');
                ?>
                <article id="song-<?= (int) $s['order'] ?>" class="song-card" data-song-card data-base-tone="<?= htmlspecialchars($sTone, ENT_QUOTES, 'UTF-8') ?>" data-semitones="0">
                    <div class="song-head">
                        <div class="song-title-wrap">
                            <span class="song-num"><?= (int) $s['order'] ?></span>
                            <div>
                                <h2 class="song-title"><?= htmlspecialchars((string) $s['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="song-badges">
                                    <?php if ($sTone !== ''): ?>
                                        <span class="badge badge-tone" data-tone-badge>Tono: <?= htmlspecialchars($sTone, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($s['type'])): ?>
                                        <span class="badge"><?= htmlspecialchars((string) $s['type'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($s['numero'])): ?>
                                        <span class="badge">N° <?= (int) $s['numero'] ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($s['pagina'])): ?>
                                        <span class="badge">Pág. <?= (int) $s['pagina'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="song-actions">
                            <?php if ($sHasChords): ?>
                                <div class="transpose-group" data-transpose-group>
                                    <button type="button" data-tr-down title="Bajar medio tono">-½</button>
                                    <span data-tr-label>0</span>
                                    <button type="button" data-tr-up title="Subir medio tono">+½</button>
                                </div>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm" data-toggle-body>Ocultar letra</button>
                        </div>
                    </div>

                    <?php if ($sAudioUrl !== '' || $sVideoUrl !== ''): ?>
                        <div class="song-media">
                            <?php if ($sAudioUrl !== ''): ?>
                                <audio controls preload="none" src="<?= htmlspecialchars($sAudioUrl, ENT_QUOTES, 'UTF-8') ?>"></audio>
                            <?php endif; ?>
                            <?php if ($sVideoUrl !== ''): ?>
                                <a href="<?= htmlspecialchars($sVideoUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm">
                                    ▶ Ver video de referencia
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="song-body" data-song-body>
                        <?php if (empty($s['blocks'])): ?>
                            <div style="color: var(--muted); font-size: 0.9rem;">Sin letra registrada.</div>
                        <?php else: ?>
                            <?php foreach ($s['blocks'] as $blk): ?>
                                <div class="lyric-block">
                                    <?php if (!empty($blk['section'])): ?>
                                        <div class="lyric-sec"><?= htmlspecialchars((string) $blk['section'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <div class="lyric-text<?= !empty($blk['has_chords']) ? ' has-chords' : '' ?>"
                                         data-lyric-block
                                         data-has-chords="<?= !empty($blk['has_chords']) ? '1' : '0' ?>"
                                         data-raw-chords="<?= htmlspecialchars((string) ($blk['raw_text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                         data-clean-text="<?= htmlspecialchars((string) ($blk['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= !empty($blk['has_chords'])
                                            ? ChordPro::renderHtml((string) ($blk['raw_text'] ?? ''), 0)
                                            : htmlspecialchars((string) ($blk['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">Esta lista de culto todavía no tiene canciones asignadas.</div>
        <?php endif; ?>

        <div class="footer">Vista de ensayo · Solo lectura</div>
    <?php endif; ?>
</div>

<?php if (!$isNotFound): ?>
<script src="<?= htmlspecialchars($baseUrl . '/assets/js/chords.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
(() => {
    const WA_SUMMARY = <?= json_encode($waSummaryText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    let showChords = true;
    let allCollapsed = false;

    const btnCopyWa = document.getElementById('btnCopyWa');
    btnCopyWa?.addEventListener('click', async () => {
        const text = `${WA_SUMMARY}\n\n🔗 ${window.location.href}`;
        try {
            await navigator.clipboard.writeText(text);
            const prev = btnCopyWa.textContent;
            btnCopyWa.textContent = '✓ ¡Copiado para WhatsApp!';
            setTimeout(() => { btnCopyWa.textContent = prev; }, 2000);
        } catch {
            window.prompt('Copia el resumen:', text);
        }
    });

    function renderSongCard(card) {
        const semitones = Number(card.dataset.semitones || 0);
        const baseTone = (card.dataset.baseTone || '').trim();
        const toneBadge = card.querySelector('[data-tone-badge]');
        if (toneBadge && baseTone) {
            const displayTone = (semitones !== 0 && window.HMChords)
                ? window.HMChords.transposeChord(baseTone, semitones)
                : baseTone;
            toneBadge.textContent = `Tono: ${displayTone}`;
        }
        const trLabel = card.querySelector('[data-tr-label]');
        if (trLabel) {
            trLabel.textContent = semitones > 0 ? `+${semitones}` : String(semitones);
        }
        const trGroup = card.querySelector('[data-transpose-group]');
        if (trGroup) {
            trGroup.classList.toggle('d-none', !showChords);
        }

        card.querySelectorAll('[data-lyric-block]').forEach((el) => {
            const hasChords = el.dataset.hasChords === '1';
            if (hasChords && showChords && window.HMChords) {
                el.classList.add('has-chords');
                el.innerHTML = window.HMChords.renderHtml(el.dataset.rawChords || '', semitones);
            } else {
                el.classList.remove('has-chords');
                el.textContent = el.dataset.cleanText || '';
            }
        });
    }

    document.querySelectorAll('[data-song-card]').forEach((card) => {
        card.querySelector('[data-tr-down]')?.addEventListener('click', () => {
            const cur = Number(card.dataset.semitones || 0);
            card.dataset.semitones = String(cur <= -11 ? 0 : cur - 1);
            renderSongCard(card);
        });
        card.querySelector('[data-tr-up]')?.addEventListener('click', () => {
            const cur = Number(card.dataset.semitones || 0);
            card.dataset.semitones = String(cur >= 11 ? 0 : cur + 1);
            renderSongCard(card);
        });
        const toggleBtn = card.querySelector('[data-toggle-body]');
        const bodyEl = card.querySelector('[data-song-body]');
        toggleBtn?.addEventListener('click', () => {
            if (!bodyEl) return;
            const collapsed = bodyEl.classList.toggle('is-collapsed');
            toggleBtn.textContent = collapsed ? 'Mostrar letra' : 'Ocultar letra';
        });
    });

    const btnGlobalChords = document.getElementById('btnGlobalChords');
    btnGlobalChords?.addEventListener('click', () => {
        showChords = !showChords;
        btnGlobalChords.classList.toggle('is-active', showChords);
        btnGlobalChords.textContent = showChords ? '♪ Acordes: visibles' : '♪ Acordes: ocultos';
        document.querySelectorAll('[data-song-card]').forEach(renderSongCard);
    });

    const btnToggleAll = document.getElementById('btnToggleAllLyrics');
    btnToggleAll?.addEventListener('click', () => {
        allCollapsed = !allCollapsed;
        btnToggleAll.textContent = allCollapsed ? 'Expandir letras' : 'Plegar letras';
        document.querySelectorAll('[data-song-card]').forEach((card) => {
            const bodyEl = card.querySelector('[data-song-body]');
            const btn = card.querySelector('[data-toggle-body]');
            if (bodyEl) bodyEl.classList.toggle('is-collapsed', allCollapsed);
            if (btn) btn.textContent = allCollapsed ? 'Mostrar letra' : 'Ocultar letra';
        });
    });
})();
</script>
<?php endif; ?>
</body>
</html>

<?php
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl    = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$publicDir  = dirname(__DIR__, 3) . '/public';
$cssVersion = @filemtime($publicDir . '/assets/css/app.css') ?: '1';
$config     = $projectorConfig ?? [
    'bg_color'   => '#0f172a',
    'text_color' => '#f8fafc',
    'font_size'  => 68,
];

// Prioriza el archivo configurado en el parámetro PROYECTOR_SALVAPANTALLAS y luego busca respaldo en public/assets/img/
$configuredScreensaver = basename(trim((string) ($config['screensaver_image'] ?? '')));
$screensaverCandidates = array_values(array_unique(array_filter([
    $configuredScreensaver,
    'salvapantallas.jpg',
    'salvapantallas.jpeg',
    'salvapantallas.png',
    'salvapantallas.webp',
    'salvapantallas.svg',
])));
$screensaverUrl = '';
foreach ($screensaverCandidates as $candidate) {
    $fullPath = $publicDir . '/assets/img/' . $candidate;
    if (is_file($fullPath)) {
        $ver = @filemtime($fullPath) ?: '1';
        $screensaverUrl = $baseUrl . '/assets/img/' . rawurlencode($candidate) . '?v=' . $ver;
        break;
    }
}

$jsonFlags  = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$configJson = json_encode($config, $jsonFlags);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Pantalla de Proyección', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/app.css?v=' . $cssVersion, ENT_QUOTES, 'UTF-8') ?>">
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
        }
        .hm-external-stage {
            width: 100vw;
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3.5vh 5vw;
            user-select: none;
            position: relative;
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        .hm-external-viewport {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .hm-external-viewport.is-scrollable {
            overflow-y: auto;
            align-items: flex-start;
            padding: 1rem 0.75rem;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.35) transparent;
        }
        .hm-external-viewport.is-scrollable .stage-lyrics {
            margin: auto 0;
        }
        .hm-external-screensaver {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            background-color: #020617;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
        }
        .hm-external-screensaver img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .hm-external-fs-btn {
            position: fixed;
            bottom: 1.25rem;
            right: 1.25rem;
            opacity: 0.72;
            transition: opacity 0.2s ease;
            z-index: 20;
        }
        .hm-external-fs-btn:hover {
            opacity: 1;
        }
        .hm-external-stage.hide-cursor {
            cursor: none;
        }
        .hm-external-stage.hide-cursor .hm-external-fs-btn {
            opacity: 0;
            pointer-events: none;
        }
    </style>
</head>
<body>

<div id="externalStage"
     class="hm-external-stage"
     style="background-color: <?= htmlspecialchars($config['bg_color'], ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($config['text_color'], ENT_QUOTES, 'UTF-8') ?>;">

    <!-- Salvapantallas cuando no hay diapositiva activa -->
    <div id="externalScreensaver" class="hm-external-screensaver">
        <?php if ($screensaverUrl !== ''): ?>
            <img src="<?= htmlspecialchars($screensaverUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Salvapantallas">
        <?php else: ?>
            <div class="stage-outro text-light">
                <div class="stage-outro-title" style="font-size: 0.75em; letter-spacing: 0.08em;">HIMNARIO</div>
                <div class="stage-outro-sub">Sin proyección activa</div>
            </div>
        <?php endif; ?>
    </div>

    <div id="externalViewport" class="hm-external-viewport d-none">
        <div id="externalLyrics" class="stage-lyrics"></div>
    </div>

    <button type="button" id="btnExternalFullscreen" class="hm-circle-btn hm-circle-btn-primary hm-external-fs-btn"
            title="Pantalla Completa (doble clic o F)" aria-label="Pantalla completa">
        <i class="bi bi-arrows-fullscreen" id="iconExternalFs"></i>
    </button>
</div>

<script>
(() => {
    const CHANNEL_NAME       = 'himnario_proyector_sync';
    const LIVE_STATE_KEY     = 'himnario_projector_live_state';
    const PROJECTOR_OPEN_KEY = 'himnario_projector_open';
    const DEFAULT_TITLE      = <?= json_encode($title ?? 'Pantalla de Proyección', $jsonFlags) ?>;
    const defaultConfig      = <?= $configJson ?>;

    const stage       = document.getElementById('externalStage');
    const screensaver = document.getElementById('externalScreensaver');
    const viewport    = document.getElementById('externalViewport');
    const lyricsEl    = document.getElementById('externalLyrics');
    const fsBtn       = document.getElementById('btnExternalFullscreen');
    const fsIcon      = document.getElementById('iconExternalFs');

    let currentBgColor   = defaultConfig.bg_color || '#0f172a';
    let currentTextColor = defaultConfig.text_color || '#f8fafc';
    let baseFontSize     = Number(defaultConfig.font_size) || 68;
    let currentAccent    = '#fbbf24';
    let currentKind      = 'lyric';

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function sanitizeVerseHtml(rawHtml) {
        const allowedTags = new Set(['B', 'STRONG', 'I', 'EM', 'U', 'BR', 'SUP', 'SUB', 'SPAN', 'P', 'SMALL', 'MARK']);
        const tpl = document.createElement('template');
        tpl.innerHTML = String(rawHtml ?? '');

        function cleanNode(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                return document.createTextNode(node.textContent || '');
            }
            if (node.nodeType !== Node.ELEMENT_NODE) {
                return document.createDocumentFragment();
            }
            if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED'].includes(node.tagName)) {
                return document.createDocumentFragment();
            }
            const frag = document.createDocumentFragment();
            if (allowedTags.has(node.tagName)) {
                const el = document.createElement(node.tagName.toLowerCase());
                if (node.hasAttribute('class')) {
                    el.setAttribute('class', node.getAttribute('class'));
                }
                node.childNodes.forEach(child => el.appendChild(cleanNode(child)));
                frag.appendChild(el);
            } else {
                node.childNodes.forEach(child => frag.appendChild(cleanNode(child)));
            }
            return frag;
        }

        const out = document.createElement('div');
        tpl.content.childNodes.forEach(child => out.appendChild(cleanNode(child)));
        return out.innerHTML;
    }

    function formatLyricsHtml(text) {
        const safe = escapeHtml(text);
        return safe.replace(/(\/+)/g, '<span class="stage-slash">$1</span>');
    }

    function applyColors() {
        stage.style.backgroundColor = currentBgColor;
        stage.style.color = currentTextColor;
        stage.style.setProperty('--stage-accent', currentAccent);
    }

    let fitRafId = null;
    function scheduleFitLyrics() {
        if (fitRafId !== null) cancelAnimationFrame(fitRafId);
        fitRafId = requestAnimationFrame(() => {
            fitRafId = null;
            fitLyrics();
        });
    }

    let fitRetryTimer = null;
    function fitLyrics() {
        if (!viewport || !lyricsEl) return;
        if (viewport.clientHeight <= 20 || viewport.clientWidth <= 20) {
            if (!fitRetryTimer) {
                fitRetryTimer = setTimeout(() => {
                    fitRetryTimer = null;
                    fitLyrics();
                }, 60);
            }
            return;
        }

        const boxWidth = stage.clientWidth || 1280;

        // Para versículos bíblicos permitimos scroll suave en lugar de achicar excesivamente la letra
        if (currentKind === 'verse') {
            const scale = Math.max(0.85, Math.min(1.6, boxWidth / 1000));
            const size  = Math.max(24, Math.round(baseFontSize * scale));
            lyricsEl.style.fontSize = `${size}px`;
            return;
        }

        const scale     = Math.max(0.85, Math.min(2.0, boxWidth / 920));
        const maxSize   = Math.round(baseFontSize * scale);
        const minSize   = 18;
        const maxHeight = viewport.clientHeight - 6;
        const maxWidth  = viewport.clientWidth - 6;

        // Búsqueda binaria rápida (evita bloqueos por decenas de reflows consecutivos)
        lyricsEl.style.fontSize = `${maxSize}px`;
        if (lyricsEl.scrollHeight > maxHeight || lyricsEl.scrollWidth > maxWidth) {
            let low = minSize;
            let high = maxSize;
            let best = minSize;
            while (low <= high) {
                const mid = (low + high) >> 1;
                lyricsEl.style.fontSize = `${mid}px`;
                if (lyricsEl.scrollHeight <= maxHeight && lyricsEl.scrollWidth <= maxWidth) {
                    best = mid;
                    low = mid + 1;
                } else {
                    high = mid - 1;
                }
            }
            lyricsEl.style.fontSize = `${best}px`;
        }
    }

    let lastRenderedStamp = '';

    function renderScreensaver() {
        if (lastRenderedStamp === 'SCREENSAVER') return;
        lastRenderedStamp = 'SCREENSAVER';
        if (screensaver) {
            screensaver.classList.remove('d-none');
            screensaver.style.display = 'flex';
        }
        if (viewport) {
            viewport.classList.add('d-none');
            viewport.style.display = 'none';
        }
        document.title = DEFAULT_TITLE;
    }

    function renderState(payload) {
        if (!payload || !payload.slide) {
            renderScreensaver();
            return;
        }

        const item       = payload.slide;
        const slideUid   = String(payload.slide_uid || '');
        const contentKey = String(item.texto_html || item.texto || item.titulo || '');
        const stamp      = `${slideUid}|${item.kind || ''}|${contentKey}|${payload.style?.bg_color || ''}|${payload.style?.text_color || ''}|${payload.style?.font_size || ''}|${payload.style?.accent_color || ''}`;
        if (stamp === lastRenderedStamp) return;
        lastRenderedStamp = stamp;

        if (screensaver) {
            screensaver.classList.add('d-none');
            screensaver.style.display = 'none';
        }
        if (viewport) {
            viewport.classList.remove('d-none');
            viewport.style.display = 'flex';
        }

        if (payload.style) {
            currentBgColor   = payload.style.bg_color || currentBgColor;
            currentTextColor = payload.style.text_color || currentTextColor;
            baseFontSize     = Number(payload.style.font_size) || baseFontSize;
            currentAccent    = payload.style.accent_color || currentAccent;
            applyColors();
        }

        currentKind = item.kind || 'lyric';
        viewport.classList.toggle('is-scrollable', currentKind === 'verse');
        viewport.scrollTop = 0;

        if (item.kind === 'intro') {
            const metaPills = [];
            if (item.tipo) metaPills.push(escapeHtml(item.tipo));
            if (item.tono) metaPills.push(`Tono: ${escapeHtml(item.tono)}`);
            if (item.numero) metaPills.push(`N° ${escapeHtml(item.numero)}`);
            if (item.pagina) metaPills.push(`Pág. ${escapeHtml(item.pagina)}`);

            lyricsEl.innerHTML = `
                <div class="stage-intro">
                    ${item.es_mix ? '<div class="stage-section-heading">MIX</div>' : ''}
                    <div class="stage-intro-title">${escapeHtml(item.titulo)}</div>
                    ${item.autores ? `<div class="stage-intro-authors">${escapeHtml(item.autores)}</div>` : ''}
                    ${metaPills.length ? `<div class="stage-intro-meta">${metaPills.map(p => `<span class="stage-meta-pill">${p}</span>`).join('')}</div>` : ''}
                </div>
            `;
        } else if (item.kind === 'outro') {
            lyricsEl.innerHTML = `
                <div class="stage-outro">
                    <div class="stage-outro-title">FIN</div>
                    <div class="stage-outro-sub">${escapeHtml(item.titulo)}</div>
                </div>
            `;
        } else if (item.kind === 'verse') {
            const refLabel = (item.referencia || '').trim();
            const subLabel = (item.subtitulo || '').trim();
            const verLabel = (item.version || '').trim();
            const bodyHtml = item.texto_html
                ? sanitizeVerseHtml(item.texto_html)
                : escapeHtml(item.texto || '');

            lyricsEl.innerHTML = `<div class="stage-verse">${refLabel ? `<div class="stage-section-heading">${escapeHtml(refLabel)}${verLabel ? ' · ' + escapeHtml(verLabel) : ''}</div>` : ''}${subLabel ? `<div class="stage-verse-title">${escapeHtml(subLabel)}</div>` : ''}<div class="stage-verse-body">${bodyHtml}</div></div>`;
        } else {
            const sectionLabel = (item.seccion || '').trim();
            const headingHtml  = sectionLabel
                ? `<div class="stage-section-heading">${escapeHtml(sectionLabel)}</div>`
                : '';

            lyricsEl.innerHTML = `${headingHtml}<div>${formatLyricsHtml(item.texto)}</div>`;
        }

        const titleText = payload.meta?.title || item.referencia || item.titulo || 'Pantalla de Proyección';
        document.title = `📽️ Proyectando · ${titleText}`;

        fitLyrics();
        scheduleFitLyrics();

        // Empujón mínimo al compositor GPU para forzar repintado inmediato en ventanas sin foco (macOS/Chrome/Safari)
        if (lyricsEl) {
            lyricsEl.style.transform = lyricsEl.style.transform === 'translateZ(0px)' ? 'translate3d(0, 0, 0)' : 'translateZ(0px)';
        }
    }

    // Presencia real de la pantalla externa (heartbeat + aviso al abrir/cerrar)
    function markProjectorOpen() {
        try { localStorage.setItem(PROJECTOR_OPEN_KEY, String(Date.now())); } catch {}
        try { channel?.postMessage({ type: 'PROJECTOR_STATUS', open: true, timestamp: Date.now() }); } catch {}
    }

    function markProjectorClosed() {
        // No borramos LIVE_STATE_KEY aquí para que recargar/reabrir el proyector recupere la diapositiva activa
        try { localStorage.removeItem(PROJECTOR_OPEN_KEY); } catch {}
        try { channel?.postMessage({ type: 'PROJECTOR_STATUS', open: false, timestamp: Date.now() }); } catch {}
    }

    function handleMessage(msg) {
        if (!msg || typeof msg !== 'object') return;
        if (msg.type === 'SLIDE_STATE') {
            renderState(msg);
            try { lastRawStorage = localStorage.getItem(LIVE_STATE_KEY); } catch {}
        } else if (msg.type === 'CLEAR_SCREEN') {
            renderScreensaver();
            lastRawStorage = null;
        } else if (msg.type === 'PING_PROJECTOR') {
            markProjectorOpen();
        } else if (msg.type === 'SCROLL_SYNC' && viewport.classList.contains('is-scrollable')) {
            const maxScroll = viewport.scrollHeight - viewport.clientHeight;
            if (maxScroll > 0) {
                viewport.scrollTop = Math.round(maxScroll * Number(msg.ratio || 0));
            }
        }
    }

    let lastRawStorage = '__INIT__';
    function syncFromStorage(allowScreensaverFallback = false, force = false) {
        try {
            const raw = localStorage.getItem(LIVE_STATE_KEY);
            if (!force && raw === lastRawStorage) return;
            lastRawStorage = raw;
            if (!raw) {
                if (allowScreensaverFallback && lastRenderedStamp !== 'SCREENSAVER') {
                    renderScreensaver();
                }
                return;
            }
            const data = JSON.parse(raw);
            if (data && data.type === 'SLIDE_STATE' && data.slide) {
                renderState(data);
            } else if (allowScreensaverFallback && lastRenderedStamp !== 'SCREENSAVER') {
                renderScreensaver();
            }
        } catch {}
    }

    // 1. Comunicación instantánea vía BroadcastChannel
    let channel = null;
    if (typeof BroadcastChannel !== 'undefined') {
        channel = new BroadcastChannel(CHANNEL_NAME);
        channel.onmessage = (event) => handleMessage(event.data);
        markProjectorOpen();
        channel.postMessage({ type: 'REQUEST_STATE' });
    } else {
        markProjectorOpen();
    }

    // 2. Comunicación directa ventana-a-ventana (postMessage)
    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        handleMessage(event.data);
    });

    window.hmReceiveProjectorMessage = handleMessage;

    // Mantener pantalla despierta durante el servicio cuando el usuario activa pantalla completa
    let wakeLockSentinel = null;
    function requestScreenWakeLock() {
        if (navigator.wakeLock && typeof navigator.wakeLock.request === 'function' && !wakeLockSentinel) {
            navigator.wakeLock.request('screen').then((sentinel) => {
                wakeLockSentinel = sentinel;
                sentinel.addEventListener('release', () => { wakeLockSentinel = null; });
            }).catch(() => {});
        }
    }

    const heartbeatId = setInterval(() => {
        try { localStorage.setItem(PROJECTOR_OPEN_KEY, String(Date.now())); } catch {}
    }, 10000);

    const pollId = setInterval(() => syncFromStorage(true, false), 300);

    function resyncOnWake() {
        markProjectorOpen();
        syncFromStorage(true, true);
        try { channel?.postMessage({ type: 'REQUEST_STATE' }); } catch {}
    }
    window.addEventListener('focus', resyncOnWake);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') resyncOnWake();
    });

    window.addEventListener('beforeunload', () => {
        clearInterval(heartbeatId);
        clearInterval(pollId);
        try { wakeLockSentinel?.release(); } catch {}
        markProjectorClosed();
    });

    // Respaldo inmediato vía evento storage usando event.newValue directamente
    window.addEventListener('storage', (event) => {
        if (event.key !== LIVE_STATE_KEY) return;
        const raw = event.newValue;
        lastRawStorage = raw;
        if (!raw) {
            renderScreensaver();
            return;
        }
        try {
            const data = JSON.parse(raw);
            if (data && data.type === 'SLIDE_STATE' && data.slide) {
                renderState(data);
            } else {
                renderScreensaver();
            }
        } catch {}
    });

    syncFromStorage(true);

    function toggleFullscreen() {
        requestScreenWakeLock();
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(() => {});
        } else {
            document.exitFullscreen();
        }
    }

    fsBtn?.addEventListener('click', toggleFullscreen);
    stage?.addEventListener('dblclick', toggleFullscreen);

    document.addEventListener('keydown', (e) => {
        if (e.key.toLowerCase() === 'f') {
            e.preventDefault();
            toggleFullscreen();
        }
    });

    document.addEventListener('fullscreenchange', () => {
        const isFs = Boolean(document.fullscreenElement);
        if (fsIcon) {
            fsIcon.className = isFs ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        }
        requestAnimationFrame(fitLyrics);
    });

    let idleTimer = null;
    function resetIdle() {
        stage.classList.remove('hide-cursor');
        clearTimeout(idleTimer);
        idleTimer = setTimeout(() => {
            stage.classList.add('hide-cursor');
        }, 2500);
    }
    document.addEventListener('mousemove', resetIdle);
    resetIdle();

    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => scheduleFitLyrics());
        ro.observe(stage);
    } else {
        window.addEventListener('resize', scheduleFitLyrics);
    }

    applyColors();
    fitLyrics();
})();
</script>
</body>
</html>

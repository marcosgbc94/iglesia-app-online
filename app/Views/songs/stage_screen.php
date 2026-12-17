<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$userId    = (int) (\App\Core\Auth::id() ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= htmlspecialchars($title ?? 'Pantalla de Retorno - Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <style>
        :root {
            --st-bg: #050811;
            --st-surface: #0c1222;
            --st-surface-2: #111a2e;
            --st-border: rgba(148, 163, 184, 0.18);
            --st-text: #f8fafc;
            --st-muted: #94a3b8;
            --st-accent: #fbbf24;
            --st-live: #22c55e;
            --st-alert-bg: #7c2d12;
            --st-alert-border: #f59e0b;
            --st-alert-text: #fef3c7;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: var(--st-bg);
            color: var(--st-text);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            user-select: none;
            -webkit-font-smoothing: antialiased;
        }

        .stage-app {
            display: flex;
            flex-direction: column;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
        }

        /* Barra superior */
        .stage-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.7rem 1.25rem;
            background: var(--st-surface);
            border-bottom: 1px solid var(--st-border);
            flex-shrink: 0;
            min-height: 60px;
        }

        .stage-header-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
            flex: 1 1 auto;
        }

        .stage-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            background: rgba(148, 163, 184, 0.14);
            color: #cbd5e1;
            flex-shrink: 0;
        }

        .stage-status-pill.is-live {
            background: rgba(34, 197, 94, 0.16);
            color: #86efac;
            border: 1px solid rgba(34, 197, 94, 0.35);
        }

        .stage-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #64748b;
        }

        .stage-status-pill.is-live .stage-status-dot {
            background: var(--st-live);
            box-shadow: 0 0 8px var(--st-live);
        }

        .stage-title {
            font-size: clamp(0.95rem, 1.8vw, 1.3rem);
            font-weight: 700;
            color: var(--st-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            min-width: 0;
        }

        .stage-tone-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.22rem 0.65rem;
            border-radius: 0.45rem;
            background: rgba(251, 191, 36, 0.16);
            border: 1px solid rgba(251, 191, 36, 0.45);
            color: var(--st-accent);
            font-size: clamp(0.82rem, 1.4vw, 1.05rem);
            font-weight: 800;
            letter-spacing: 0.03em;
            flex-shrink: 0;
        }

        .stage-counter {
            position: absolute;
            top: 0.75rem;
            right: 1.25rem;
            z-index: 10;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            max-width: calc(100% - 2.5rem);
            padding: 0.25rem 0.72rem;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.86);
            border: 1px solid rgba(148, 163, 184, 0.24);
            color: #e2e8f0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-variant-numeric: tabular-nums;
            font-size: clamp(0.8rem, 1.3vw, 1.02rem);
            font-weight: 700;
            letter-spacing: 0.03em;
            line-height: 1.25;
            pointer-events: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.32);
        }

        .stage-counter-title {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            font-size: 0.9em;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--st-accent);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            min-width: 0;
            max-width: 48vw;
        }

        .stage-counter-sep {
            opacity: 0.4;
            flex-shrink: 0;
        }

        .stage-counter-num {
            white-space: nowrap;
            flex-shrink: 0;
        }

        .stage-header-right {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            flex-shrink: 0;
        }

        .stage-clock {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-variant-numeric: tabular-nums;
            font-size: clamp(1.1rem, 2.2vw, 1.65rem);
            font-weight: 800;
            color: #e2e8f0;
            letter-spacing: 0.04em;
            padding: 0.15rem 0.65rem;
            border-radius: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--st-border);
        }

        .stage-ctrl-btn {
            appearance: none;
            border: 1px solid var(--st-border);
            background: rgba(255, 255, 255, 0.06);
            color: #e2e8f0;
            border-radius: 0.5rem;
            height: 36px;
            min-width: 36px;
            padding: 0 0.65rem;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s ease, border-color 0.15s ease;
        }

        .stage-ctrl-btn:hover {
            background: rgba(255, 255, 255, 0.14);
            border-color: rgba(255, 255, 255, 0.35);
        }

        .stage-ctrl-btn:active {
            transform: scale(0.96);
        }

        /* Banner de aviso privado para escenario */
        .stage-alert-banner {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.75rem 1.35rem;
            background: linear-gradient(90deg, #9a3412 0%, #b45309 100%);
            border-bottom: 2px solid var(--st-alert-border);
            color: var(--st-alert-text);
            flex-shrink: 0;
            animation: stageAlertPulse 2.2s ease-in-out infinite;
        }

        .stage-alert-banner.is-visible {
            display: flex;
        }

        @keyframes stageAlertPulse {
            0%, 100% { filter: brightness(1); }
            50% { filter: brightness(1.12); }
        }

        .stage-alert-content {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            min-width: 0;
            flex: 1 1 auto;
        }

        .stage-alert-tag {
            display: inline-flex;
            align-items: center;
            padding: 0.22rem 0.6rem;
            border-radius: 0.35rem;
            background: rgba(0, 0, 0, 0.32);
            color: #fde68a;
            font-size: 0.76rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .stage-alert-text {
            font-size: clamp(1.05rem, 2.2vw, 1.65rem);
            font-weight: 800;
            line-height: 1.25;
            word-break: break-word;
        }

        .stage-alert-dismiss {
            appearance: none;
            border: 1px solid rgba(254, 243, 199, 0.45);
            background: rgba(0, 0, 0, 0.24);
            color: #fef3c7;
            border-radius: 0.45rem;
            padding: 0.3rem 0.65rem;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            flex-shrink: 0;
        }

        .stage-alert-dismiss:hover {
            background: rgba(0, 0, 0, 0.42);
        }

        /* Panel principal: diapositiva actual */
        .stage-current {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 4vw;
            overflow: hidden;
            position: relative;
            text-align: center;
        }

        .stage-current.is-scrollable {
            justify-content: flex-start;
            overflow-y: auto;
            padding-top: 2.75rem;
            padding-bottom: 1.75rem;
        }

        .stage-current-inner {
            width: 100%;
            max-width: 1400px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
        }

        .stage-section-label {
            font-size: clamp(0.95rem, 1.8vw, 1.35rem);
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--st-accent);
        }

        .stage-lyric-text {
            font-size: 56px;
            font-weight: 700;
            line-height: 1.28;
            white-space: pre-line;
            word-break: break-word;
            color: var(--st-text);
            max-width: 100%;
        }

        .stage-lyric-text sup.v-num {
            font-size: 0.56em;
            font-weight: 800;
            color: var(--st-accent);
            margin-right: 0.25em;
            vertical-align: super;
        }

        .stage-ctrl-btn.is-active {
            background: rgba(56, 189, 248, 0.22);
            border-color: rgba(56, 189, 248, 0.6);
            color: #7dd3fc;
        }

        .stage-lyric-text.has-chords {
            white-space: normal;
            line-height: 1.24;
        }

        .hm-chord-line {
            display: block;
            margin-bottom: 0.22em;
        }

        .hm-chord-line-annotated {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: flex-end;
            row-gap: 0.18em;
            margin-bottom: 0.3em;
        }

        .hm-chord-pair {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            white-space: pre;
        }

        .hm-chord {
            font-size: 0.54em;
            font-weight: 800;
            color: #fde047;
            background: rgba(250, 204, 21, 0.16);
            border: 1px solid rgba(250, 204, 21, 0.45);
            border-radius: 0.24em;
            padding: 0.05em 0.28em;
            line-height: 1.1;
            margin-bottom: 0.14em;
            margin-right: 0.16em;
            letter-spacing: 0.01em;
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

        .stage-mobile-blocked {
            display: none;
        }

        @media (max-width: 767.98px) {
            .stage-app {
                display: none !important;
            }
            .stage-mobile-blocked {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                min-height: 100dvh;
                padding: 28px 20px;
                gap: 12px;
                background: var(--st-bg);
                color: var(--st-text);
            }
            .stage-mobile-blocked h1 {
                margin: 0;
                font-size: 1.2rem;
                font-weight: 800;
            }
            .stage-mobile-blocked p {
                margin: 0;
                max-width: 360px;
                font-size: 0.92rem;
                color: var(--st-muted);
                line-height: 1.5;
            }
            .stage-mobile-blocked-actions {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
                margin-top: 8px;
            }
            .stage-mobile-blocked a {
                display: inline-flex;
                align-items: center;
                padding: 9px 16px;
                border-radius: 999px;
                text-decoration: none;
                font-size: 0.86rem;
                font-weight: 700;
                border: 1px solid rgba(148, 163, 184, 0.3);
                color: var(--st-text);
                background: rgba(255, 255, 255, 0.06);
            }
            .stage-mobile-blocked a.is-primary {
                background: #2563eb;
                border-color: #3b82f6;
                color: #fff;
            }
        }

        .stage-meta-sub {
            font-size: clamp(0.95rem, 1.6vw, 1.25rem);
            color: var(--st-muted);
            font-weight: 500;
            margin-top: 0.35rem;
        }

        /* Estado en espera */
        .stage-standby {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            text-align: center;
            color: var(--st-muted);
        }

        .stage-standby-clock {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-variant-numeric: tabular-nums;
            font-size: clamp(3rem, 10vw, 6.5rem);
            font-weight: 800;
            color: #e2e8f0;
            letter-spacing: 0.04em;
            line-height: 1;
        }

        .stage-standby-title {
            font-size: clamp(1.1rem, 2.2vw, 1.55rem);
            font-weight: 700;
            color: #cbd5e1;
        }

        .stage-standby-hint {
            font-size: 0.9rem;
            color: #64748b;
        }

        /* Panel inferior: siguiente diapositiva */
        .stage-next {
            flex-shrink: 0;
            background: var(--st-surface-2);
            border-top: 2px solid var(--st-border);
            padding: 0.9rem 4vw 1.1rem;
            min-height: 122px;
            max-height: 28vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0.35rem;
            overflow: hidden;
        }

        .stage-next.is-hidden {
            display: none;
        }

        .stage-next-head {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .stage-next-badge {
            padding: 0.16rem 0.5rem;
            border-radius: 0.3rem;
            background: rgba(148, 163, 184, 0.16);
            color: #e2e8f0;
        }

        .stage-next-section {
            color: var(--st-accent);
        }

        .stage-next-text {
            font-size: clamp(1rem, 2vw, 1.55rem);
            font-weight: 600;
            line-height: 1.32;
            color: #cbd5e1;
            white-space: pre-line;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .stage-next-end {
            font-size: clamp(0.95rem, 1.7vw, 1.25rem);
            font-style: italic;
            color: #64748b;
        }

        .d-none { display: none !important; }

        @media (max-width: 720px) {
            .stage-header {
                padding: 0.55rem 0.75rem;
                gap: 0.5rem;
            }
            .stage-clock {
                font-size: 1rem;
                padding: 0.15rem 0.45rem;
            }
            .stage-ctrl-btn {
                height: 32px;
                min-width: 32px;
                padding: 0 0.45rem;
                font-size: 0.78rem;
            }
            .stage-next {
                padding: 0.7rem 1rem 0.85rem;
                min-height: 96px;
            }
        }
    </style>
</head>
<body>
<div class="stage-mobile-blocked" role="status">
    <div style="font-size: 2.2rem;">🖥️</div>
    <h1>Pantalla de Retorno no disponible en celular</h1>
    <p>El visor de escenario está pensado para monitores o tablets en pantalla amplia. Desde tu celular puedes usar el Control Remoto o el enlace compartido de la Lista de Culto.</p>
    <div class="stage-mobile-blocked-actions">
        <a href="<?= htmlspecialchars($baseUrl . '/control', ENT_QUOTES, 'UTF-8') ?>" class="is-primary">Abrir Control Remoto</a>
        <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>">Volver al Himnario</a>
    </div>
</div>
<div class="stage-app" id="stageApp">
    <header class="stage-header">
        <div class="stage-header-left">
            <span id="stageStatusPill" class="stage-status-pill">
                <span class="stage-status-dot"></span>
                <span id="stageStatusText">En espera</span>
            </span>
            <span id="stageTitle" class="stage-title">Pantalla de Retorno</span>
            <span id="stageToneBadge" class="stage-tone-badge d-none"></span>
        </div>
        <div class="stage-header-right">
            <span id="stageClock" class="stage-clock">--:--:--</span>
            <button type="button" id="btnToggleChords" class="stage-ctrl-btn d-none" title="Mostrar u ocultar acordes (C)">♪</button>
            <button type="button" id="btnFontDown" class="stage-ctrl-btn" title="Reducir tamaño de letra (-)">A-</button>
            <button type="button" id="btnFontUp" class="stage-ctrl-btn" title="Aumentar tamaño de letra (+)">A+</button>
            <button type="button" id="btnFullscreen" class="stage-ctrl-btn" title="Pantalla completa (F)">⛶</button>
        </div>
    </header>

    <div id="stageAlertBanner" class="stage-alert-banner" role="alert" aria-live="assertive">
        <div class="stage-alert-content">
            <span class="stage-alert-tag">Aviso escenario</span>
            <span id="stageAlertText" class="stage-alert-text"></span>
        </div>
        <button type="button" id="btnDismissAlert" class="stage-alert-dismiss" title="Ocultar aviso en esta pantalla">Ocultar</button>
    </div>

    <main id="stageCurrent" class="stage-current">
        <div id="stageCounter" class="stage-counter d-none" aria-live="polite"></div>

        <div id="stageStandby" class="stage-standby">
            <div id="stageStandbyClock" class="stage-standby-clock">--:--:--</div>
            <div class="stage-standby-title">Pantalla de retorno lista · Esperando proyección</div>
            <div class="stage-standby-hint">Teclas rápidas: <strong>F</strong> pantalla completa · <strong>+</strong> / <strong>-</strong> tamaño de letra · Doble clic para pantalla completa</div>
        </div>

        <div id="stageCurrentInner" class="stage-current-inner d-none">
            <div id="stageSectionLabel" class="stage-section-label d-none"></div>
            <div id="stageLyricText" class="stage-lyric-text"></div>
            <div id="stageMetaSub" class="stage-meta-sub d-none"></div>
        </div>
    </main>

    <section id="stageNext" class="stage-next is-hidden" aria-label="Siguiente diapositiva">
        <div class="stage-next-head">
            <span class="stage-next-badge">Siguiente</span>
            <span id="stageNextSection" class="stage-next-section"></span>
        </div>
        <div id="stageNextText" class="stage-next-text"></div>
    </section>
</div>

<script src="<?= htmlspecialchars($baseUrl . '/assets/js/chords.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
(() => {
    const CURRENT_USER_ID = <?= $userId ?>;
    const CHANNEL_NAME    = 'himnario_proyector_sync';
    const LIVE_STATE_KEY  = 'himnario_projector_live_state';
    const SLIDES_LIST_KEY = 'himnario_projector_slides_list';
    const STAGE_ALERT_KEY = 'himnario_stage_alert';
    const FONT_SIZE_KEY   = `himnario_stage_font_size_u${CURRENT_USER_ID}`;
    const CHORDS_PREF_KEY = `himnario_stage_chords_u${CURRENT_USER_ID}`;

    const statusPill      = document.getElementById('stageStatusPill');
    const statusText      = document.getElementById('stageStatusText');
    const titleEl         = document.getElementById('stageTitle');
    const toneBadgeEl     = document.getElementById('stageToneBadge');
    const counterEl       = document.getElementById('stageCounter');
    const clockEl         = document.getElementById('stageClock');
    const standbyClock    = document.getElementById('stageStandbyClock');
    const alertBanner     = document.getElementById('stageAlertBanner');
    const alertTextEl     = document.getElementById('stageAlertText');
    const btnDismiss      = document.getElementById('btnDismissAlert');
    const btnToggleChords = document.getElementById('btnToggleChords');
    const btnFontDown     = document.getElementById('btnFontDown');
    const btnFontUp       = document.getElementById('btnFontUp');
    const btnFullscreen   = document.getElementById('btnFullscreen');

    const currentBox    = document.getElementById('stageCurrent');
    const standbyEl     = document.getElementById('stageStandby');
    const currentInner  = document.getElementById('stageCurrentInner');
    const sectionEl     = document.getElementById('stageSectionLabel');
    const lyricEl       = document.getElementById('stageLyricText');
    const metaSubEl     = document.getElementById('stageMetaSub');

    const nextPanel     = document.getElementById('stageNext');
    const nextSectionEl = document.getElementById('stageNextSection');
    const nextTextEl    = document.getElementById('stageNextText');

    let currentPayload     = null;
    let dismissedAlertTs   = 0;
    let maxFontSize        = loadFontSize();
    let showChords         = loadChordsPref();
    let wakeLockSentinel   = null;

    const channel = (typeof BroadcastChannel !== 'undefined')
        ? new BroadcastChannel(CHANNEL_NAME)
        : null;

    function loadFontSize() {
        try {
            const val = Number(localStorage.getItem(FONT_SIZE_KEY) || 0);
            if (val >= 24 && val <= 110) return val;
        } catch {}
        return 60;
    }

    function saveFontSize(val) {
        maxFontSize = Math.max(24, Math.min(110, val));
        try { localStorage.setItem(FONT_SIZE_KEY, String(maxFontSize)); } catch {}
        fitCurrentText();
    }

    function loadChordsPref() {
        try {
            const saved = localStorage.getItem(CHORDS_PREF_KEY);
            if (saved === '0') return false;
        } catch {}
        return true;
    }

    function toggleChordsPref() {
        showChords = !showChords;
        try { localStorage.setItem(CHORDS_PREF_KEY, showChords ? '1' : '0'); } catch {}
        if (currentPayload) {
            renderPayload(currentPayload);
        }
    }

    function updateClock() {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        const ss = String(now.getSeconds()).padStart(2, '0');
        const str = `${hh}:${mm}:${ss}`;
        if (clockEl) clockEl.textContent = str;
        if (standbyClock) standbyClock.textContent = str;
    }
    updateClock();
    setInterval(updateClock, 1000);

    function stripHtml(html) {
        const div = document.createElement('div');
        div.innerHTML = String(html || '');
        return (div.textContent || div.innerText || '').trim();
    }

    function getSlidesListForPayload(payload) {
        if (!payload) return null;
        if (Array.isArray(payload.slides_list) && payload.slides_list.length > 0) {
            return payload.slides_list;
        }
        try {
            const raw = localStorage.getItem(SLIDES_LIST_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (parsed && Array.isArray(parsed.slides_list)) {
                if (!payload.uid_prefix || parsed.uid_prefix === payload.uid_prefix) {
                    return parsed.slides_list;
                }
            }
        } catch {}
        return null;
    }

    function fitCurrentText() {
        if (!currentPayload || !currentPayload.slide || standbyEl && !standbyEl.classList.contains('d-none')) {
            return;
        }
        const isVerse = currentPayload.source === 'bible' || currentPayload.slide.kind === 'verse';
        if (isVerse) {
            currentBox.classList.add('is-scrollable');
            lyricEl.style.fontSize = `${Math.max(24, Math.min(maxFontSize, 52))}px`;
            return;
        }

        currentBox.classList.remove('is-scrollable');
        const availH = currentBox.clientHeight - 40;
        const availW = currentBox.clientWidth - 48;
        if (availH <= 60 || availW <= 120) {
            lyricEl.style.fontSize = `${maxFontSize}px`;
            return;
        }

        let lo = 20;
        let hi = maxFontSize;
        let best = lo;

        while (lo <= hi) {
            const mid = Math.floor((lo + hi) / 2);
            lyricEl.style.fontSize = `${mid}px`;
            const fitsH = currentInner.scrollHeight <= availH;
            const fitsW = currentInner.scrollWidth <= availW + 4;
            if (fitsH && fitsW) {
                best = mid;
                lo = mid + 1;
            } else {
                hi = mid - 1;
            }
        }
        lyricEl.style.fontSize = `${best}px`;
    }

    function renderNextSlide(payload) {
        if (!payload || !payload.slide) {
            nextPanel.classList.add('is-hidden');
            return;
        }

        const source = payload.source || (payload.slide.kind === 'verse' ? 'bible' : 'song');
        if (source === 'custom') {
            nextPanel.classList.add('is-hidden');
            return;
        }

        const slidesList = getSlidesListForPayload(payload);
        const curIdx     = typeof payload.current_index === 'number' ? payload.current_index : -1;

        if (!slidesList || curIdx < 0) {
            nextPanel.classList.add('is-hidden');
            return;
        }

        const nextIdx = curIdx + 1;
        nextPanel.classList.remove('is-hidden');

        if (nextIdx >= slidesList.length) {
            nextSectionEl.textContent = '';
            nextTextEl.className = 'stage-next-end';
            nextTextEl.textContent = source === 'bible'
                ? 'Último versículo del capítulo'
                : 'Fin de la canción';
            return;
        }

        const nextSlide = slidesList[nextIdx];
        nextTextEl.className = 'stage-next-text';

        if (source === 'bible' || nextSlide.kind === 'verse') {
            nextSectionEl.textContent = nextSlide.referencia || '';
            const plain = nextSlide.texto || stripHtml(nextSlide.texto_html || '');
            nextTextEl.textContent = plain || '—';
            return;
        }

        if (nextSlide.kind === 'intro') {
            nextSectionEl.textContent = 'Portada inicial';
            nextTextEl.textContent = nextSlide.titulo || '';
            return;
        }

        if (nextSlide.kind === 'outro') {
            nextSectionEl.textContent = 'Cierre';
            nextTextEl.textContent = nextSlide.titulo ? `Fin · ${nextSlide.titulo}` : 'Fin de la canción';
            return;
        }

        const secLabel = (nextSlide.seccion || '').trim();
        const subTitle = nextSlide.es_mix && nextSlide.titulo && nextSlide.titulo !== payload.slide.titulo
            ? `${nextSlide.titulo}${secLabel ? ' · ' + secLabel : ''}`
            : secLabel;
        nextSectionEl.textContent = subTitle || `Diapositiva ${nextIdx + 1}`;
        nextTextEl.textContent = (nextSlide.texto || '').trim() || '—';
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function stripSubPageSuffix(label, subLabel) {
        const clean = String(label || '').trim();
        if (!clean || !subLabel) return clean;
        const escaped = subLabel.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return clean.replace(new RegExp(`\\s*\\(${escaped}\\)$`), '').trim();
    }

    function renderStandby() {
        currentPayload = null;
        statusPill.classList.remove('is-live');
        statusText.textContent = 'En espera';
        titleEl.textContent = 'Pantalla de Retorno';
        toneBadgeEl.classList.add('d-none');
        counterEl.innerHTML = '';
        counterEl.classList.add('d-none');
        standbyEl.classList.remove('d-none');
        currentInner.classList.add('d-none');
        currentBox.classList.remove('is-scrollable');
        nextPanel.classList.add('is-hidden');
    }

    function renderPayload(payload) {
        if (!payload || payload.type !== 'SLIDE_STATE' || !payload.slide) {
            renderStandby();
            return;
        }

        currentPayload = payload;
        const slide  = payload.slide;
        const meta   = payload.meta || {};
        const source = payload.source || (slide.kind === 'verse' ? 'bible' : 'song');
        const subPageLabel = String(slide.sub_page_label || '').trim();
        const isSplitSlide = subPageLabel !== '';

        statusPill.classList.add('is-live');
        statusText.textContent = source === 'bible' ? 'Biblia' : (source === 'custom' ? 'Aviso' : 'En vivo');

        const headerTitle = meta.title || slide.referencia || slide.titulo || 'Proyectando';
        titleEl.textContent = headerTitle;

        const semitones = Number(payload.acordes_semitonos || 0);
        const tone = (slide.tono || '').trim();
        if (tone && source === 'song') {
            const displayTone = (semitones !== 0 && window.HMChords)
                ? window.HMChords.transposeChord(tone, semitones)
                : tone;
            toneBadgeEl.textContent = `Tono: ${displayTone}`;
            toneBadgeEl.classList.remove('d-none');
        } else {
            toneBadgeEl.classList.add('d-none');
        }

        const slideHasChords = Boolean(slide.tiene_acordes && slide.texto_acordes && window.HMChords);
        if (btnToggleChords) {
            btnToggleChords.classList.toggle('d-none', !slideHasChords);
            btnToggleChords.classList.toggle('is-active', slideHasChords && showChords);
        }

        let compactSlideTitle = '';
        if (isSplitSlide) {
            if (source === 'bible' || slide.kind === 'verse') {
                const refTmp = (slide.referencia || meta.title || '').trim();
                const verTmp = (slide.version || '').trim();
                compactSlideTitle = refTmp ? `${refTmp}${verTmp ? ' (' + verTmp + ')' : ''}` : '';
            } else if (slide.kind !== 'intro' && slide.kind !== 'outro') {
                compactSlideTitle = stripSubPageSuffix(slide.seccion || '', subPageLabel);
            }
        }

        if (meta.current && meta.total && source !== 'custom') {
            const counterText = subPageLabel
                ? `${meta.current} / ${meta.total} · ${subPageLabel}`
                : `${meta.current} / ${meta.total}`;
            const parts = [];
            if (compactSlideTitle) {
                parts.push(`<span class="stage-counter-title">${escapeHtml(compactSlideTitle)}</span>`);
                parts.push('<span class="stage-counter-sep" aria-hidden="true">|</span>');
            }
            parts.push(`<span class="stage-counter-num">${escapeHtml(counterText)}</span>`);
            counterEl.innerHTML = parts.join('');
            counterEl.classList.remove('d-none');
        } else {
            counterEl.innerHTML = '';
            counterEl.classList.add('d-none');
        }

        standbyEl.classList.add('d-none');
        currentInner.classList.remove('d-none');
        lyricEl.classList.remove('has-chords');

        if (source === 'bible' || slide.kind === 'verse') {
            if (isSplitSlide) {
                sectionEl.textContent = '';
                sectionEl.classList.add('d-none');
            } else {
                sectionEl.textContent = slide.referencia || meta.title || '';
                sectionEl.classList.toggle('d-none', !sectionEl.textContent);
            }
            if (slide.texto_html) {
                lyricEl.innerHTML = slide.texto_html;
            } else {
                lyricEl.textContent = slide.texto || '';
            }
            const subParts = [slide.version, slide.subtitulo].filter(Boolean);
            metaSubEl.textContent = subParts.join(' · ');
            metaSubEl.classList.toggle('d-none', !metaSubEl.textContent);
            currentBox.scrollTop = 0;
        } else if (slide.kind === 'intro') {
            sectionEl.textContent = 'Portada inicial';
            sectionEl.classList.remove('d-none');
            lyricEl.textContent = slide.titulo || headerTitle;
            const subParts = [
                slide.tipo,
                slide.numero ? `N° ${slide.numero}` : '',
                slide.pagina ? `Pág. ${slide.pagina}` : '',
                slide.autores,
            ].filter(Boolean);
            metaSubEl.textContent = subParts.join(' · ');
            metaSubEl.classList.toggle('d-none', !metaSubEl.textContent);
        } else if (slide.kind === 'outro') {
            sectionEl.textContent = 'Cierre';
            sectionEl.classList.remove('d-none');
            lyricEl.textContent = 'Fin de la canción';
            metaSubEl.textContent = slide.titulo || '';
            metaSubEl.classList.toggle('d-none', !metaSubEl.textContent);
        } else {
            const sec = (slide.seccion || '').trim();
            if (isSplitSlide) {
                sectionEl.textContent = '';
                sectionEl.classList.add('d-none');
            } else {
                sectionEl.textContent = sec;
                sectionEl.classList.toggle('d-none', !sec);
            }
            if (slideHasChords && showChords) {
                lyricEl.classList.add('has-chords');
                lyricEl.innerHTML = window.HMChords.renderHtml(slide.texto_acordes, semitones);
            } else {
                lyricEl.textContent = slide.texto || '';
            }
            metaSubEl.textContent = '';
            metaSubEl.classList.add('d-none');
        }

        renderNextSlide(payload);
        requestAnimationFrame(fitCurrentText);
    }

    function renderStageAlert(alertData) {
        const text = (alertData && typeof alertData.text === 'string') ? alertData.text.trim() : '';
        const ts   = Number(alertData?.timestamp || 0);
        if (!text || (ts > 0 && ts === dismissedAlertTs)) {
            alertBanner.classList.remove('is-visible');
            alertTextEl.textContent = '';
            requestAnimationFrame(fitCurrentText);
            return;
        }
        alertTextEl.textContent = text;
        alertBanner.classList.add('is-visible');
        requestAnimationFrame(fitCurrentText);
    }

    function loadSavedStageAlert() {
        try {
            const raw = localStorage.getItem(STAGE_ALERT_KEY);
            if (!raw) {
                renderStageAlert(null);
                return;
            }
            renderStageAlert(JSON.parse(raw));
        } catch {
            renderStageAlert(null);
        }
    }

    btnDismiss?.addEventListener('click', () => {
        try {
            const raw = localStorage.getItem(STAGE_ALERT_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            dismissedAlertTs = Number(parsed?.timestamp || Date.now());
        } catch {
            dismissedAlertTs = Date.now();
        }
        alertBanner.classList.remove('is-visible');
        requestAnimationFrame(fitCurrentText);
    });

    btnToggleChords?.addEventListener('click', toggleChordsPref);
    btnFontDown?.addEventListener('click', () => saveFontSize(maxFontSize - 6));
    btnFontUp?.addEventListener('click', () => saveFontSize(maxFontSize + 6));

    async function requestWakeLock() {
        if (!('wakeLock' in navigator)) return;
        try {
            if (!wakeLockSentinel) {
                wakeLockSentinel = await navigator.wakeLock.request('screen');
                wakeLockSentinel.addEventListener('release', () => { wakeLockSentinel = null; });
            }
        } catch {}
    }

    function toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen?.().then(() => requestWakeLock()).catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    }

    btnFullscreen?.addEventListener('click', toggleFullscreen);
    currentBox?.addEventListener('dblclick', toggleFullscreen);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && document.fullscreenElement) {
            requestWakeLock();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'f' || e.key === 'F') {
            e.preventDefault();
            toggleFullscreen();
        } else if (e.key === 'c' || e.key === 'C') {
            e.preventDefault();
            toggleChordsPref();
        } else if (e.key === '+' || e.key === '=') {
            e.preventDefault();
            saveFontSize(maxFontSize + 6);
        } else if (e.key === '-' || e.key === '_') {
            e.preventDefault();
            saveFontSize(maxFontSize - 6);
        } else if (e.key === 'Escape' && !document.fullscreenElement && alertBanner.classList.contains('is-visible')) {
            btnDismiss?.click();
        }
    });

    window.addEventListener('resize', () => requestAnimationFrame(fitCurrentText));

    if (channel) {
        channel.onmessage = (event) => {
            const data = event.data;
            if (!data) return;
            if (data.type === 'SLIDE_STATE') {
                renderPayload(data);
            } else if (data.type === 'CLEAR_SCREEN') {
                renderStandby();
            } else if (data.type === 'STAGE_ALERT') {
                if (data.text) dismissedAlertTs = 0;
                renderStageAlert(data);
            }
        };
    }

    window.addEventListener('storage', (event) => {
        if (event.key === LIVE_STATE_KEY) {
            if (!event.newValue) {
                renderStandby();
                return;
            }
            try {
                renderPayload(JSON.parse(event.newValue));
            } catch {
                renderStandby();
            }
        } else if (event.key === SLIDES_LIST_KEY) {
            if (currentPayload) {
                renderNextSlide(currentPayload);
                requestAnimationFrame(fitCurrentText);
            }
        } else if (event.key === STAGE_ALERT_KEY) {
            dismissedAlertTs = 0;
            loadSavedStageAlert();
        }
    });

    // Estado inicial desde localStorage y solicitud al visor activo
    try {
        const raw = localStorage.getItem(LIVE_STATE_KEY);
        if (raw) {
            renderPayload(JSON.parse(raw));
        } else {
            renderStandby();
        }
    } catch {
        renderStandby();
    }
    loadSavedStageAlert();
    try { channel?.postMessage({ type: 'REQUEST_STATE' }); } catch {}
})();
</script>
</body>
</html>

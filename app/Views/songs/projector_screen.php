<?php
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl    = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$publicDir        = dirname(__DIR__, 3) . '/public';
$cssVersion       = @filemtime($publicDir . '/assets/css/app.css') ?: '1';
$shortcutsVersion = @filemtime($publicDir . '/assets/js/shortcuts.js') ?: '1';
$config     = $projectorConfig ?? [
    'bg_color'     => '#0f172a',
    'text_color'   => '#f8fafc',
    'accent_color' => '#fbbf24',
    'font_size'    => 68,
];

// Prioriza el archivo configurado en PROYECTOR_SALVAPANTALLAS (imagen o video, subido o global) y luego busca respaldo en public/assets/img/
$screensaverAsset = \App\Services\ProjectorMediaService::resolveScreensaverAsset(
    (string) ($config['screensaver_image'] ?? ''),
    $baseUrl
);
$screensaverUrl  = $screensaverAsset['url'];
$screensaverType = $screensaverAsset['type'];

$jsonFlags            = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$configJson           = json_encode($config, $jsonFlags);
$screensaverAssetJson = json_encode($screensaverAsset, $jsonFlags);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= htmlspecialchars($title ?? 'Pantalla de Proyección', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/bootstrap.min.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/bootstrap-icons.min.css', ENT_QUOTES, 'UTF-8') ?>">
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
        .hm-external-bg-layer {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            z-index: 0;
            pointer-events: none;
            overflow: hidden;
            contain: strict;
            isolation: isolate;
            transform: translate3d(0, 0, 0);
            will-change: transform;
        }
        .hm-external-bg-layer video,
        .hm-external-bg-layer img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transform: translate3d(0, 0, 0);
            backface-visibility: hidden;
            will-change: transform;
        }
        .hm-external-bg-overlay {
            position: absolute;
            inset: 0;
            background-color: rgba(2, 6, 23, 0.35);
            transform: translate3d(0, 0, 0);
        }
        .hm-external-viewport {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            contain: layout style;
            isolation: isolate;
            transform: translate3d(0, 0, 0);
        }
        .hm-external-viewport .stage-lyrics {
            will-change: opacity, transform;
            backface-visibility: hidden;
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
        .hm-external-screensaver img,
        .hm-external-screensaver video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .hm-external-video-layer {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            background-color: #000000;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 12;
        }
        .hm-external-video-layer iframe,
        .hm-external-video-layer video {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
            background-color: #000000;
        }
        .hm-external-video-layer video {
            object-fit: contain;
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
        .hm-external-slide-counter {
            position: fixed;
            top: 1.15rem;
            right: 1.35rem;
            z-index: 15;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            max-width: calc(100vw - 2.7rem);
            padding: 0.28rem 0.78rem;
            border-radius: 999px;
            background: rgba(2, 6, 23, 0.78);
            color: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(255, 255, 255, 0.16);
            font-size: clamp(0.85rem, 1.35vw, 1.18rem);
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            letter-spacing: 0.03em;
            line-height: 1.25;
            pointer-events: none;
            user-select: none;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.28);
            contain: layout style paint;
            transform: translate3d(0, 0, 0);
        }
        .hm-external-slide-title {
            font-size: 0.88em;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--stage-accent, #fbbf24);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            min-width: 0;
            max-width: 52vw;
        }
        .hm-external-slide-sep {
            opacity: 0.4;
            flex-shrink: 0;
        }
        .hm-external-slide-num {
            white-space: nowrap;
            flex-shrink: 0;
        }
        .hm-external-copyright-footer {
            position: fixed;
            bottom: 1.1vh;
            left: 5vw;
            right: 5vw;
            z-index: 14;
            text-align: center;
            font-size: clamp(0.68rem, 1.05vw, 0.95rem);
            color: rgba(255, 255, 255, 0.72);
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
            pointer-events: none;
            user-select: none;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .hm-external-stage.hide-cursor {
            cursor: none;
        }
        .hm-external-stage.hide-cursor .hm-external-fs-btn {
            opacity: 0;
            pointer-events: none;
        }
        @keyframes hmExternalFadeIn {
            from {
                opacity: 0;
                transform: translateY(6px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .hm-external-fade {
            animation: hmExternalFadeIn 0.28s ease-out both;
        }
        .hm-external-splash {
            position: fixed;
            inset: 0;
            z-index: 40;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            background: radial-gradient(circle at center, #1e293b 0%, #0f172a 75%);
            color: #e2e8f0;
            transition: opacity 0.28s ease, visibility 0.28s ease;
        }
        .hm-external-splash.is-hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        @media (prefers-reduced-motion: reduce) {
            .hm-external-fade,
            .hm-external-splash {
                animation: none;
                transition: none;
            }
        }
    </style>
</head>
<body>

<div id="externalSplash" class="hm-external-splash" aria-live="polite">
    <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="42" height="42" style="object-fit: contain;">
    <div class="d-flex align-items-center gap-2 small opacity-75">
        <span class="spinner-border spinner-border-sm text-light" role="status" aria-hidden="true"></span>
        <span>Conectando pantalla de proyección...</span>
    </div>
</div>

<div id="externalStage"
     class="hm-external-stage"
     style="background-color: <?= htmlspecialchars($config['bg_color'], ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($config['text_color'], ENT_QUOTES, 'UTF-8') ?>;">

    <!-- Salvapantallas cuando no hay diapositiva activa -->
    <div id="externalScreensaver" class="hm-external-screensaver">
        <video id="externalScreensaverVideo" class="<?= ($screensaverUrl !== '' && $screensaverType === 'video') ? '' : 'd-none' ?>" autoplay loop muted playsinline preload="auto" disablepictureinpicture disableremoteplayback <?php if ($screensaverUrl !== '' && $screensaverType === 'video'): ?>src="<?= htmlspecialchars($screensaverUrl, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>></video>
        <img id="externalScreensaverImage" class="<?= ($screensaverUrl !== '' && $screensaverType === 'image') ? '' : 'd-none' ?>" src="<?= ($screensaverUrl !== '' && $screensaverType === 'image') ? htmlspecialchars($screensaverUrl, ENT_QUOTES, 'UTF-8') : '' ?>" alt="Salvapantallas">
        <div id="externalScreensaverFallback" class="stage-outro text-light <?= $screensaverUrl !== '' ? 'd-none' : '' ?>">
            <div class="stage-outro-title" style="font-size: 0.75em; letter-spacing: 0.08em;">HIMNARIO</div>
            <div class="stage-outro-sub">Sin proyección activa</div>
        </div>
    </div>

    <!-- Fondo animado o imagen de fondo (detrás de la letra) -->
    <div id="externalBgLayer" class="hm-external-bg-layer d-none">
        <video id="externalBgVideo" class="d-none" autoplay loop muted playsinline preload="auto" disablepictureinpicture disableremoteplayback></video>
        <img id="externalBgImage" class="d-none" alt="">
        <div id="externalBgOverlay" class="hm-external-bg-overlay"></div>
    </div>

    <div id="externalSlideCounter" class="hm-external-slide-counter d-none" aria-live="polite"></div>

    <div id="externalViewport" class="hm-external-viewport d-none">
        <div id="externalLyrics" class="stage-lyrics"></div>
    </div>

    <div id="externalCopyrightFooter" class="hm-external-copyright-footer d-none" aria-live="off"></div>

    <div id="externalVideoLayer" class="hm-external-video-layer d-none">
        <iframe id="externalVideoIframe" class="d-none" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        <video id="externalVideoEl" class="d-none" controls playsinline autoplay></video>
    </div>

    <button type="button" id="btnExternalFullscreen" class="hm-circle-btn hm-circle-btn-primary hm-external-fs-btn"
            title="Pantalla completa (o doble clic)" data-shortcut-action="projector.fullscreen" data-shortcut-label="Pantalla completa (o doble clic)" aria-label="Pantalla completa">
        <i class="bi bi-arrows-fullscreen" id="iconExternalFs"></i>
    </button>
</div>

<script src="<?= htmlspecialchars($baseUrl . '/assets/js/bootstrap.bundle.min.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<script>window.HM_SHORTCUTS = <?= json_encode(\App\Services\KeyboardShortcutService::getClientPayload(), $jsonFlags) ?>;</script>
<script src="<?= htmlspecialchars($baseUrl . '/assets/js/shortcuts.js?v=' . $shortcutsVersion, ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
(() => {
    const CURRENT_USER_ID    = <?= (int) (\App\Core\Auth::id() ?? 0) ?>;
    const CHANNEL_NAME       = 'himnario_proyector_sync';
    const LIVE_STATE_KEY     = 'himnario_projector_live_state';
    const PROJECTOR_OPEN_KEY = 'himnario_projector_open';
    const PREFS_STORAGE_KEY  = `himnario_projector_prefs_u${CURRENT_USER_ID}`;
    const EXT_SONG_FONT_KEY  = `himnario_external_song_font_size_u${CURRENT_USER_ID}`;
    const EXT_BIBLE_FONT_KEY = `himnario_external_bible_font_size_u${CURRENT_USER_ID}`;
    const EXT_BG_MEDIA_KEY    = `himnario_external_bg_media_u${CURRENT_USER_ID}`;
    const EXT_SCREENSAVER_KEY = `himnario_external_screensaver_u${CURRENT_USER_ID}`;
    const EXT_VIDEO_STATE_KEY = 'himnario_projector_video_state';
    const SCROLL_CMD_KEY      = 'himnario_projector_scroll_cmd';
    const CLOSE_CMD_KEY       = 'himnario_projector_close_cmd';
    const DEFAULT_TITLE       = <?= json_encode($title ?? 'Pantalla de Proyección', $jsonFlags) ?>;
    const defaultConfig       = <?= $configJson ?>;
    const INITIAL_SCREENSAVER = <?= $screensaverAssetJson ?>;

    const FONT_FAMILIES = {
        system:     '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        montserrat: '"Montserrat", "Segoe UI", Arial, sans-serif',
        jakarta:    '"Plus Jakarta Sans", "Segoe UI", Arial, sans-serif',
        lato:       '"Lato", "Segoe UI", Arial, sans-serif',
        lora:       '"Lora", Georgia, serif',
        outfit:     '"Outfit", "Segoe UI", Arial, sans-serif',
        dancing:    '"Dancing Script", Georgia, cursive',
        changa:     '"Changa One", "Segoe UI", Arial, sans-serif',
    };

    const stage               = document.getElementById('externalStage');
    const screensaver         = document.getElementById('externalScreensaver');
    const screensaverVideo    = document.getElementById('externalScreensaverVideo');
    const screensaverImage    = document.getElementById('externalScreensaverImage');
    const screensaverFallback = document.getElementById('externalScreensaverFallback');

    function loadSavedScreensaver() {
        try {
            const raw = localStorage.getItem(EXT_SCREENSAVER_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            if (parsed && parsed.url && parsed.type) return parsed;
        } catch {}
        return null;
    }

    function applyScreensaverAsset(asset) {
        const resolved = (asset && asset.url && asset.type) ? asset : INITIAL_SCREENSAVER;
        if (!resolved || !resolved.url) {
            if (screensaverVideo) { try { screensaverVideo.pause(); } catch {} screensaverVideo.removeAttribute('src'); screensaverVideo.classList.add('d-none'); }
            if (screensaverImage) { screensaverImage.removeAttribute('src'); screensaverImage.classList.add('d-none'); }
            screensaverFallback?.classList.remove('d-none');
            return;
        }
        screensaverFallback?.classList.add('d-none');
        if (resolved.type === 'video') {
            if (screensaverImage) { screensaverImage.removeAttribute('src'); screensaverImage.classList.add('d-none'); }
            if (screensaverVideo) {
                if (screensaverVideo.getAttribute('src') !== resolved.url) {
                    screensaverVideo.src = resolved.url;
                    screensaverVideo.load();
                }
                screensaverVideo.classList.remove('d-none');
                screensaverVideo.play().catch(() => {});
            }
        } else {
            if (screensaverVideo) { try { screensaverVideo.pause(); } catch {} screensaverVideo.removeAttribute('src'); screensaverVideo.classList.add('d-none'); }
            if (screensaverImage) {
                screensaverImage.src = resolved.url;
                screensaverImage.classList.remove('d-none');
            }
        }
    }

    applyScreensaverAsset(loadSavedScreensaver() || INITIAL_SCREENSAVER);
    const bgLayer     = document.getElementById('externalBgLayer');
    const bgVideo     = document.getElementById('externalBgVideo');
    const bgImage     = document.getElementById('externalBgImage');
    const bgOverlay   = document.getElementById('externalBgOverlay');
    const slideCounterEl    = document.getElementById('externalSlideCounter');
    const viewport          = document.getElementById('externalViewport');
    const lyricsEl          = document.getElementById('externalLyrics');
    const copyrightFooterEl = document.getElementById('externalCopyrightFooter');
    const videoLayer     = document.getElementById('externalVideoLayer');
    const videoIframe    = document.getElementById('externalVideoIframe');
    const videoEl        = document.getElementById('externalVideoEl');
    const fsBtn       = document.getElementById('btnExternalFullscreen');
    const fsIcon      = document.getElementById('iconExternalFs');

    function getSavedFontFamily() {
        try {
            const raw = localStorage.getItem(PREFS_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            if (parsed?.font_family && FONT_FAMILIES[parsed.font_family]) {
                return parsed.font_family;
            }
        } catch {}
        return 'system';
    }

    function getExternalFontSize(source, fallbackOverride = 0) {
        const isBible  = source === 'bible';
        const key      = isBible ? EXT_BIBLE_FONT_KEY : EXT_SONG_FONT_KEY;
        const fallback = Number(defaultConfig.projector_font_size) || Number(defaultConfig.font_size) || 68;
        const min      = isBible ? 20 : 24;
        try {
            const parsed = Number(localStorage.getItem(key) || 0);
            if (parsed >= min && parsed <= 140) return parsed;
        } catch {}
        const overrideVal = Number(fallbackOverride || 0);
        if (overrideVal >= min && overrideVal <= 140) return overrideVal;
        return fallback;
    }

    function isValidHexColor(val) {
        return /^#[0-9a-f]{6}$/i.test(String(val || '').trim());
    }

    function hexToRgbTriplet(hex, fallback = '0, 0, 0') {
        const clean = String(hex || '').replace('#', '').trim();
        if (!/^[0-9a-f]{6}$/i.test(clean)) return fallback;
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        return `${r}, ${g}, ${b}`;
    }

    function normalizeStrokeWidth(val) {
        const n = Number(val);
        return (Number.isFinite(n) && n >= 1 && n <= 8) ? Math.round(n) : 2;
    }

    function getSavedTextStylePrefs() {
        try {
            const raw = localStorage.getItem(PREFS_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            return {
                textShadow: Boolean(parsed?.text_shadow),
                textShadowColor: isValidHexColor(parsed?.text_shadow_color) ? parsed.text_shadow_color : '#000000',
                textStroke: Boolean(parsed?.text_stroke),
                textStrokeColor: isValidHexColor(parsed?.text_stroke_color) ? parsed.text_stroke_color : '#000000',
                textStrokeWidth: normalizeStrokeWidth(parsed?.text_stroke_width),
                textBold: parsed?.text_bold !== false,
            };
        } catch {
            return { textShadow: false, textShadowColor: '#000000', textStroke: false, textStrokeColor: '#000000', textStrokeWidth: 2, textBold: true };
        }
    }

    const savedTextStyle       = getSavedTextStylePrefs();
    let currentBgColor         = defaultConfig.bg_color || '#0f172a';
    let currentTextColor       = defaultConfig.text_color || '#f8fafc';
    let currentFontFamily      = getSavedFontFamily();
    let currentTextShadow      = savedTextStyle.textShadow;
    let currentTextShadowColor = savedTextStyle.textShadowColor;
    let currentTextStroke      = savedTextStyle.textStroke;
    let currentTextStrokeColor = savedTextStyle.textStrokeColor;
    let currentTextStrokeWidth = savedTextStyle.textStrokeWidth;
    let currentTextBold        = savedTextStyle.textBold;
    let currentSource          = 'song';
    let baseFontSize           = getExternalFontSize('song');
    let currentAccent          = defaultConfig.accent_color || '#fbbf24';
    let currentKind            = 'lyric';
    let currentOverflowMode    = defaultConfig.hymnal_overflow_mode || 'ajustar';
    let currentLineWrap        = defaultConfig.hymnal_line_wrap !== false;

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

    function loadSavedBgMedia() {
        try {
            const raw = localStorage.getItem(EXT_BG_MEDIA_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    let activeBgMediaUrl = '';
    function applyBgMedia(media) {
        if (!bgLayer || !bgVideo || !bgImage) return;
        if (!media || !media.url) {
            activeBgMediaUrl = '';
            bgLayer.classList.add('d-none');
            stage?.classList.remove('has-bg-media');
            try { bgVideo.pause(); } catch {}
            bgVideo.removeAttribute('src');
            bgVideo.style.filter = '';
            bgVideo.style.transform = '';
            bgVideo.classList.add('d-none');
            bgImage.removeAttribute('src');
            bgImage.style.filter = '';
            bgImage.style.transform = '';
            bgImage.classList.add('d-none');
            return;
        }

        const opacity    = Math.max(0, Math.min(85, Number(media.overlay ?? 35))) / 100;
        const overlayRgb = hexToRgbTriplet(media.overlay_color, '2, 6, 23');
        if (bgOverlay) {
            bgOverlay.style.backgroundColor = `rgba(${overlayRgb}, ${opacity.toFixed(2)})`;
        }

        const blurPx        = Math.max(0, Math.min(24, Number(media.blur ?? 0)));
        const blurFilter    = blurPx > 0 ? `blur(${blurPx}px)` : '';
        const blurTransform = blurPx > 0 ? 'translate3d(0, 0, 0) scale(1.06)' : 'translate3d(0, 0, 0)';
        bgVideo.style.filter    = blurFilter;
        bgVideo.style.transform = blurTransform;
        bgImage.style.filter    = blurFilter;
        bgImage.style.transform = blurTransform;

        const isVideo = media.type === 'video';
        if (isVideo) {
            bgImage.classList.add('d-none');
            bgImage.removeAttribute('src');
            if (activeBgMediaUrl !== media.url) {
                activeBgMediaUrl = media.url;
                bgVideo.src = media.url;
                bgVideo.load();
            }
            bgVideo.classList.remove('d-none');
            bgVideo.play().catch(() => {});
        } else {
            try { bgVideo.pause(); } catch {}
            bgVideo.removeAttribute('src');
            bgVideo.classList.add('d-none');
            if (activeBgMediaUrl !== media.url) {
                activeBgMediaUrl = media.url;
                bgImage.src = media.url;
            }
            bgImage.classList.remove('d-none');
        }

        bgLayer.classList.remove('d-none');
        stage?.classList.add('has-bg-media');
    }

    let lastAppliedStyleStamp = '';
    function applyColors() {
        const noWrapActive = currentSource === 'song' && !currentLineWrap;
        const styleStamp = `${currentBgColor}|${currentTextColor}|${currentAccent}|${currentFontFamily}|${currentTextShadow ? 1 : 0}|${currentTextShadowColor}|${currentTextStroke ? 1 : 0}|${currentTextStrokeColor}|${currentTextStrokeWidth}|${currentTextBold ? 1 : 0}|${noWrapActive ? 1 : 0}`;
        if (styleStamp === lastAppliedStyleStamp) return;
        lastAppliedStyleStamp = styleStamp;

        stage.style.backgroundColor = currentBgColor;
        stage.style.color = currentTextColor;
        stage.style.setProperty('--stage-accent', currentAccent);
        stage.style.setProperty('--stage-text-shadow-rgb', hexToRgbTriplet(currentTextShadowColor, '0, 0, 0'));
        stage.style.setProperty('--stage-text-stroke-color', currentTextStrokeColor);
        stage.style.setProperty('--stage-text-stroke-width', `${currentTextStrokeWidth}px`);
        stage.classList.toggle('has-text-shadow', currentTextShadow);
        stage.classList.toggle('has-text-stroke', currentTextStroke);
        stage.classList.toggle('is-text-normal', !currentTextBold);
        stage.classList.toggle('is-no-wrap', noWrapActive);
        if (lyricsEl) {
            lyricsEl.style.fontFamily = FONT_FAMILIES[currentFontFamily] || FONT_FAMILIES.system;
        }
    }

    let fitRafId = null;
    function scheduleFitLyrics() {
        if (fitRafId !== null) cancelAnimationFrame(fitRafId);
        fitRafId = requestAnimationFrame(() => {
            fitRafId = null;
            fitLyrics();
        });
    }

    const fitSizeCache = new Map();
    let fitRetryTimer = null;
    function fitLyrics() {
        if (!viewport || !lyricsEl) return;
        const vpH = viewport.clientHeight;
        const vpW = viewport.clientWidth;
        if (vpH <= 20 || vpW <= 20) {
            if (!fitRetryTimer) {
                fitRetryTimer = setTimeout(() => {
                    fitRetryTimer = null;
                    fitLyrics();
                }, 60);
            }
            return;
        }

        const boxWidth = stage.clientWidth || 1280;

        // En modo scroll mantenemos el tamaño configurado sin achicar la letra
        if (viewport.classList.contains('is-scrollable')) {
            const scale = currentKind === 'verse'
                ? Math.max(0.85, Math.min(1.6, boxWidth / 1000))
                : Math.max(0.85, Math.min(2.0, boxWidth / 920));
            const size  = Math.max(24, Math.round(baseFontSize * scale));
            lyricsEl.style.fontSize = `${size}px`;
            return;
        }

        const cacheKey = `${lastContentStamp}|${vpW}x${vpH}|${baseFontSize}|${currentFontFamily}|${currentTextBold ? 1 : 0}|${currentTextStroke ? currentTextStrokeWidth : 0}|${currentLineWrap ? 1 : 0}|${currentOverflowMode}`;
        if (fitSizeCache.has(cacheKey)) {
            lyricsEl.style.fontSize = `${fitSizeCache.get(cacheKey)}px`;
            return;
        }

        const scale     = currentKind === 'verse'
            ? Math.max(0.85, Math.min(1.6, boxWidth / 1000))
            : Math.max(0.85, Math.min(2.0, boxWidth / 920));
        const maxSize   = Math.round(baseFontSize * scale);
        const minSize   = 18;
        const maxHeight = vpH - 4;
        const maxWidth  = vpW + 2;
        let finalSize   = maxSize;

        // Búsqueda binaria rápida con caché por diapositiva/resolución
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
            finalSize = best;
            lyricsEl.style.fontSize = `${finalSize}px`;
        }

        if (fitSizeCache.size > 200) {
            fitSizeCache.clear();
        }
        fitSizeCache.set(cacheKey, finalSize);
    }

    let lastRenderedStamp = '';
    let lastContentStamp  = '';
    const reducedMotionMq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

    function triggerFade(el) {
        if (!el) return;
        if (reducedMotionMq && reducedMotionMq.matches) return;
        if (typeof el.animate === 'function') {
            if (el._hmFadeAnim) {
                try { el._hmFadeAnim.cancel(); } catch {}
            }
            el._hmFadeAnim = el.animate(
                [
                    { opacity: 0, transform: 'translate3d(0, 6px, 0)' },
                    { opacity: 1, transform: 'translate3d(0, 0, 0)' }
                ],
                { duration: 240, easing: 'ease-out', fill: 'both' }
            );
            return;
        }
        el.classList.remove('hm-external-fade');
        void el.offsetWidth;
        el.classList.add('hm-external-fade');
    }

    function renderScreensaver() {
        if (lastRenderedStamp === 'SCREENSAVER') return;
        lastRenderedStamp = 'SCREENSAVER';
        lastContentStamp  = 'SCREENSAVER';
        if (screensaver) {
            screensaver.classList.remove('d-none');
            screensaver.style.display = 'flex';
            triggerFade(screensaver);
        }
        if (viewport) {
            viewport.classList.add('d-none');
            viewport.style.display = 'none';
        }
        if (slideCounterEl) {
            slideCounterEl.classList.add('d-none');
            slideCounterEl.textContent = '';
        }
        if (copyrightFooterEl) {
            copyrightFooterEl.classList.add('d-none');
            copyrightFooterEl.textContent = '';
        }
        document.title = DEFAULT_TITLE;
    }

    function stripSubPageSuffix(label, subLabel) {
        const clean = String(label || '').trim();
        if (!clean || !subLabel) return clean;
        const escaped = subLabel.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return clean.replace(new RegExp(`\\s*\\(${escaped}\\)$`), '').trim();
    }

    function renderState(payload) {
        if (!payload || !payload.slide) {
            renderScreensaver();
            return;
        }

        const item         = payload.slide;
        const nextSource   = (payload.source === 'bible' || item.kind === 'verse') ? 'bible' : 'song';
        const extFont      = getExternalFontSize(nextSource, Number(payload.style?.font_size || 0));
        const nextFamily   = (payload.style?.font_family && FONT_FAMILIES[payload.style.font_family]) ? payload.style.font_family : getSavedFontFamily();
        const fallbackTxt     = getSavedTextStylePrefs();
        const nextShadow      = typeof payload.style?.text_shadow === 'boolean' ? payload.style.text_shadow : fallbackTxt.textShadow;
        const nextShadowColor = isValidHexColor(payload.style?.text_shadow_color) ? payload.style.text_shadow_color : fallbackTxt.textShadowColor;
        const nextStroke      = typeof payload.style?.text_stroke === 'boolean' ? payload.style.text_stroke : fallbackTxt.textStroke;
        const nextStrokeColor = isValidHexColor(payload.style?.text_stroke_color) ? payload.style.text_stroke_color : fallbackTxt.textStrokeColor;
        const nextStrokeWidth = payload.style?.text_stroke_width !== undefined ? normalizeStrokeWidth(payload.style.text_stroke_width) : fallbackTxt.textStrokeWidth;
        const nextBold        = typeof payload.style?.text_bold === 'boolean' ? payload.style.text_bold : fallbackTxt.textBold;
        const rawOverflow     = String(payload.style?.overflow_mode || '').trim();
        const nextOverflowMode = nextSource === 'bible'
            ? (['paginar', 'scroll'].includes(rawOverflow) ? rawOverflow : (defaultConfig.bible_overflow_mode || 'paginar'))
            : (['ajustar', 'paginar', 'scroll'].includes(rawOverflow) ? rawOverflow : (defaultConfig.hymnal_overflow_mode || 'ajustar'));
        const nextLineWrap    = typeof payload.style?.line_wrap === 'boolean'
            ? payload.style.line_wrap
            : (defaultConfig.hymnal_line_wrap !== false);
        const subPageLabel    = String(item.sub_page_label || '').trim();
        const isSplitSlide    = subPageLabel !== '';
        const slideUid        = String(payload.slide_uid || '');
        const slideCur        = Number(payload.meta?.current || 0);
        const slideTot        = Number(payload.meta?.total || 0);
        const creditsText     = String(payload.credits || '').trim();
        let compactSlideTitle = '';
        if (isSplitSlide) {
            if (item.kind === 'verse') {
                const refTmp = (item.referencia || '').trim();
                const verTmp = (item.version || '').trim();
                compactSlideTitle = refTmp ? `${refTmp}${verTmp ? ' (' + verTmp + ')' : ''}` : '';
            } else if (item.kind !== 'intro' && item.kind !== 'outro') {
                compactSlideTitle = stripSubPageSuffix(item.seccion || '', subPageLabel);
            }
        }
        const contentKey      = String(item.texto_html || item.texto || item.titulo || '');
        const contentStamp    = `${slideUid}|${item.kind || ''}|${subPageLabel}|${compactSlideTitle}|${item.seccion || ''}|${contentKey}`;
        const stamp           = `${contentStamp}|${slideCur}/${slideTot}|${creditsText}|${payload.style?.bg_color || ''}|${payload.style?.text_color || ''}|${extFont}|${nextFamily}|${payload.style?.accent_color || ''}|${nextShadow ? 1 : 0}|${nextShadowColor}|${nextStroke ? 1 : 0}|${nextStrokeColor}|${nextStrokeWidth}|${nextBold ? 1 : 0}|${nextOverflowMode}|${nextLineWrap ? 1 : 0}`;
        if (stamp === lastRenderedStamp) return;
        const slideChanged    = contentStamp !== lastContentStamp;
        lastRenderedStamp     = stamp;
        lastContentStamp      = contentStamp;

        if (screensaver) {
            screensaver.classList.add('d-none');
            screensaver.style.display = 'none';
        }
        if (viewport) {
            viewport.classList.remove('d-none');
            viewport.style.display = 'flex';
        }
        if (slideCounterEl) {
            const counterText = (slideCur > 0 && slideTot > 0)
                ? (subPageLabel ? `${slideCur} / ${slideTot} · ${subPageLabel}` : `${slideCur} / ${slideTot}`)
                : '';
            if (counterText || compactSlideTitle) {
                const parts = [];
                if (compactSlideTitle) {
                    parts.push(`<span class="hm-external-slide-title">${escapeHtml(compactSlideTitle)}</span>`);
                }
                if (compactSlideTitle && counterText) {
                    parts.push('<span class="hm-external-slide-sep" aria-hidden="true">|</span>');
                }
                if (counterText) {
                    parts.push(`<span class="hm-external-slide-num">${escapeHtml(counterText)}</span>`);
                }
                slideCounterEl.innerHTML = parts.join('');
                slideCounterEl.classList.remove('d-none');
            } else {
                slideCounterEl.innerHTML = '';
                slideCounterEl.classList.add('d-none');
            }
        }
        if (copyrightFooterEl) {
            if (creditsText !== '' && item.kind !== 'verse') {
                copyrightFooterEl.textContent = creditsText;
                copyrightFooterEl.classList.remove('d-none');
            } else {
                copyrightFooterEl.textContent = '';
                copyrightFooterEl.classList.add('d-none');
            }
        }

        currentSource          = nextSource;
        baseFontSize           = extFont;
        currentFontFamily      = nextFamily;
        currentTextShadow      = nextShadow;
        currentTextShadowColor = nextShadowColor;
        currentTextStroke      = nextStroke;
        currentTextStrokeColor = nextStrokeColor;
        currentTextStrokeWidth = nextStrokeWidth;
        currentTextBold        = nextBold;
        currentOverflowMode    = nextOverflowMode;
        currentLineWrap        = nextLineWrap;

        if (payload.style) {
            currentBgColor   = payload.style.bg_color || currentBgColor;
            currentTextColor = payload.style.text_color || currentTextColor;
            currentAccent    = payload.style.accent_color || currentAccent;
        }
        applyColors();

        currentKind = item.kind || 'lyric';
        const isScrollMode = (currentKind === 'verse' || currentKind === 'lyric') && currentOverflowMode === 'scroll';
        viewport.classList.toggle('is-scrollable', isScrollMode);
        viewport.scrollTop = 0;
        scrollTargetTop = null;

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

            const subHtml = subLabel ? escapeHtml(subLabel.replace(/\n+/g, ' · ')) : '';
            const verseHeadingHtml = (!isSplitSlide && refLabel)
                ? `<div class="stage-section-heading">${escapeHtml(refLabel)}${verLabel ? ' (' + escapeHtml(verLabel) + ')' : ''}</div>`
                : '';
            lyricsEl.innerHTML = `<div class="stage-verse">${verseHeadingHtml}${subHtml ? `<div class="stage-verse-title">${subHtml}</div>` : ''}<div class="stage-verse-body">${bodyHtml}</div></div>`;
        } else {
            const sectionLabel = (item.seccion || '').trim();
            const headingHtml  = (!isSplitSlide && sectionLabel)
                ? `<div class="stage-section-heading">${escapeHtml(sectionLabel)}</div>`
                : '';

            lyricsEl.innerHTML = `${headingHtml}<div>${formatLyricsHtml(item.texto)}</div>`;
        }

        const titleText = payload.meta?.title || item.referencia || item.titulo || 'Pantalla de Proyección';
        const nextTitle = `📽️ Proyectando · ${titleText}`;
        if (document.title !== nextTitle) {
            document.title = nextTitle;
        }

        if (fitRafId !== null) {
            cancelAnimationFrame(fitRafId);
            fitRafId = null;
        }
        fitLyrics();

        if (slideChanged) {
            triggerFade(lyricsEl);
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
        try { localStorage.removeItem(EXT_VIDEO_STATE_KEY); } catch {}
        try { channel?.postMessage({ type: 'PROJECTOR_STATUS', open: false, timestamp: Date.now() }); } catch {}
    }

    let lastScrollCmdId = '';
    let scrollTargetTop = null;
    let scrollResetTimer = null;
    function scrollViewportBy(direction, cmdId = '') {
        if (cmdId && cmdId === lastScrollCmdId) return;
        if (cmdId) lastScrollCmdId = cmdId;
        if (!viewport || !viewport.classList.contains('is-scrollable')) return;
        const maxScroll = viewport.scrollHeight - viewport.clientHeight;
        if (maxScroll <= 0) return;
        const step = Math.max(60, Math.round(viewport.clientHeight * 0.28));
        const base = (typeof scrollTargetTop === 'number') ? scrollTargetTop : viewport.scrollTop;
        const target = Math.max(0, Math.min(maxScroll, base + Number(direction || 0) * step));
        scrollTargetTop = target;
        clearTimeout(scrollResetTimer);
        scrollResetTimer = setTimeout(() => { scrollTargetTop = null; }, 500);
        viewport.scrollTo({ top: target, behavior: 'smooth' });
    }

    function checkPendingScrollCmd() {
        try {
            const raw = localStorage.getItem(SCROLL_CMD_KEY);
            if (!raw) return;
            const cmd = JSON.parse(raw);
            if (!cmd || cmd.type !== 'SCROLL_STEP' || !cmd.cmd_id) return;
            if (cmd.timestamp && (Date.now() - Number(cmd.timestamp)) > 4000) return;
            scrollViewportBy(cmd.direction, cmd.cmd_id);
        } catch {}
    }

    let isVideoActive = false;
    let activeVideoMode = '';
    let activeVideoProvider = '';
    let activeVideoBlobUrl = '';
    let lastVideoStamp = '';
    let lastBroadcastPaused = null;
    let iframeHandshakeTimer = null;

    function broadcastExternalVideoState(paused) {
        const next = Boolean(paused);
        if (lastBroadcastPaused === next) return;
        lastBroadcastPaused = next;
        try {
            channel?.postMessage({
                type: 'EXTERNAL_VIDEO_STATE',
                paused: next,
                timestamp: Date.now(),
            });
        } catch {}
    }

    function subscribeIframePlayerEvents() {
        if (!isVideoActive || activeVideoMode !== 'iframe' || !videoIframe?.contentWindow) return;
        try {
            if (activeVideoProvider === 'youtube') {
                videoIframe.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: 1, channel: 'widget' }), '*');
                videoIframe.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'addEventListener', args: ['onStateChange'] }), '*');
            } else if (activeVideoProvider === 'vimeo') {
                videoIframe.contentWindow.postMessage(JSON.stringify({ method: 'addEventListener', value: 'play' }), '*');
                videoIframe.contentWindow.postMessage(JSON.stringify({ method: 'addEventListener', value: 'pause' }), '*');
                videoIframe.contentWindow.postMessage(JSON.stringify({ method: 'addEventListener', value: 'finish' }), '*');
            }
        } catch {}
    }

    function handleIframePlayerMessage(event) {
        if (!isVideoActive || activeVideoMode !== 'iframe' || !videoIframe || event.source !== videoIframe.contentWindow) return;
        let data = event.data;
        if (typeof data === 'string') {
            try { data = JSON.parse(data); } catch { return; }
        }
        if (!data || typeof data !== 'object') return;

        const origin = String(event.origin || '').toLowerCase();
        if (activeVideoProvider === 'youtube' && (origin.includes('youtube.com') || origin.includes('youtube-nocookie.com'))) {
            let state = null;
            if (data.event === 'infoDelivery' && data.info && typeof data.info.playerState === 'number') {
                state = data.info.playerState;
            } else if (data.event === 'onStateChange' && typeof data.info === 'number') {
                state = data.info;
            }
            if (state === 1) broadcastExternalVideoState(false);
            else if (state === 2 || state === 0) broadcastExternalVideoState(true);
        } else if (activeVideoProvider === 'vimeo' && origin.includes('vimeo.com')) {
            if (data.event === 'play') broadcastExternalVideoState(false);
            else if (data.event === 'pause' || data.event === 'finish') broadcastExternalVideoState(true);
        }
    }

    videoIframe?.addEventListener('load', () => {
        if (!isVideoActive || activeVideoMode !== 'iframe') return;
        subscribeIframePlayerEvents();
        clearTimeout(iframeHandshakeTimer);
        iframeHandshakeTimer = setTimeout(subscribeIframePlayerEvents, 600);
    });

    function controlExternalVideo(action) {
        if (!isVideoActive) return;
        if (activeVideoMode === 'video' && videoEl) {
            if (action === 'pause') {
                try { videoEl.pause(); } catch {}
            } else if (action === 'play') {
                videoEl.play().catch(() => {});
            } else if (action === 'toggle_play') {
                if (videoEl.paused) { videoEl.play().catch(() => {}); } else { try { videoEl.pause(); } catch {} }
            }
            return;
        }
        if (activeVideoMode === 'iframe' && videoIframe && videoIframe.contentWindow) {
            try {
                if (activeVideoProvider === 'youtube') {
                    const fn = action === 'pause' ? 'pauseVideo' : 'playVideo';
                    videoIframe.contentWindow.postMessage(JSON.stringify({ event: 'command', func: fn, args: '' }), '*');
                } else if (activeVideoProvider === 'vimeo') {
                    const method = action === 'pause' ? 'pause' : 'play';
                    videoIframe.contentWindow.postMessage(JSON.stringify({ method }), '*');
                }
            } catch {}
        }
    }

    videoEl?.addEventListener('play', () => {
        if (isVideoActive && activeVideoMode === 'video') broadcastExternalVideoState(false);
    });
    videoEl?.addEventListener('pause', () => {
        if (isVideoActive && activeVideoMode === 'video') broadcastExternalVideoState(true);
    });

    function stopExternalVideo(restoreState = false) {
        isVideoActive = false;
        activeVideoMode = '';
        activeVideoProvider = '';
        lastVideoStamp = '';
        lastBroadcastPaused = null;
        clearTimeout(iframeHandshakeTimer);
        lastRenderedStamp = '';
        if (videoLayer) {
            videoLayer.classList.add('d-none');
            videoLayer.style.display = 'none';
        }
        if (videoEl) {
            try { videoEl.pause(); } catch {}
            videoEl.removeAttribute('src');
            try { videoEl.load(); } catch {}
            videoEl.classList.add('d-none');
        }
        if (activeVideoBlobUrl) {
            try { URL.revokeObjectURL(activeVideoBlobUrl); } catch {}
            activeVideoBlobUrl = '';
        }
        if (videoIframe) {
            videoIframe.src = 'about:blank';
            videoIframe.classList.add('d-none');
        }
        if (restoreState) {
            lastRawStorage = '__INIT__';
            syncFromStorage(true, true);
        }
    }

    function playExternalVideo(payload) {
        if (!payload || !videoLayer) return;
        const mode = payload.mode === 'iframe' ? 'iframe' : (payload.mode === 'video' ? 'video' : '');
        if (!mode) return;

        const stamp = `${mode}|${payload.embedUrl || payload.src || ''}|${payload.file ? payload.file.name + ':' + payload.file.size : ''}|${payload.timestamp || ''}`;
        if (isVideoActive && stamp === lastVideoStamp) return;

        stopExternalVideo(false);
        isVideoActive = true;
        activeVideoMode = mode;
        activeVideoProvider = payload.provider || (mode === 'video' ? 'video' : ((payload.embedUrl || '').includes('vimeo.com') ? 'vimeo' : 'youtube'));
        lastVideoStamp = stamp;

        if (screensaver) {
            screensaver.classList.add('d-none');
            screensaver.style.display = 'none';
        }
        if (viewport) {
            viewport.classList.add('d-none');
            viewport.style.display = 'none';
        }
        if (slideCounterEl) {
            slideCounterEl.classList.add('d-none');
            slideCounterEl.textContent = '';
        }
        if (copyrightFooterEl) {
            copyrightFooterEl.classList.add('d-none');
            copyrightFooterEl.textContent = '';
        }

        videoLayer.classList.remove('d-none');
        videoLayer.style.display = 'flex';

        if (mode === 'iframe' && videoIframe && (payload.embedUrl || payload.src)) {
            videoIframe.src = payload.embedUrl || payload.src;
            videoIframe.classList.remove('d-none');
        } else if (mode === 'video' && videoEl) {
            let videoSrc = '';
            if (payload.file instanceof Blob) {
                activeVideoBlobUrl = URL.createObjectURL(payload.file);
                videoSrc = activeVideoBlobUrl;
            } else if (payload.src) {
                videoSrc = payload.src;
            }
            if (videoSrc) {
                videoEl.src = videoSrc;
                videoEl.classList.remove('d-none');
                videoEl.play().catch(() => {});
            } else {
                stopExternalVideo(true);
                return;
            }
        } else {
            stopExternalVideo(true);
            return;
        }

        const videoTitle = (payload.title || '').trim();
        document.title = `🎬 Proyectando video · ${videoTitle || DEFAULT_TITLE}`;
    }

    function syncVideoFromStorage() {
        try {
            const raw = localStorage.getItem(EXT_VIDEO_STATE_KEY);
            if (!raw) {
                if (isVideoActive && !activeVideoBlobUrl) {
                    stopExternalVideo(true);
                }
                return;
            }
            const data = JSON.parse(raw);
            if (data && data.active && (data.mode === 'iframe' || data.mode === 'video') && (data.embedUrl || data.src)) {
                playExternalVideo(data);
            } else if (isVideoActive && !activeVideoBlobUrl) {
                stopExternalVideo(true);
            }
        } catch {}
    }

    function handleMessage(msg) {
        if (!msg || typeof msg !== 'object') return;
        if (msg.type === 'SLIDE_STATE') {
            if (isVideoActive) stopExternalVideo(false);
            renderState(msg);
            try { lastRawStorage = localStorage.getItem(LIVE_STATE_KEY); } catch {}
        } else if (msg.type === 'CLEAR_SCREEN') {
            if (isVideoActive) stopExternalVideo(false);
            renderScreensaver();
            lastRawStorage = null;
        } else if (msg.type === 'EXTERNAL_VIDEO_PLAY') {
            playExternalVideo(msg);
        } else if (msg.type === 'EXTERNAL_VIDEO_STOP') {
            stopExternalVideo(true);
        } else if (msg.type === 'EXTERNAL_VIDEO_CONTROL') {
            controlExternalVideo(msg.action);
        } else if (msg.type === 'EXTERNAL_FONT_SIZE') {
            if (!msg.source || msg.source === currentSource) {
                baseFontSize = getExternalFontSize(currentSource);
                lastRenderedStamp = '';
                fitLyrics();
                scheduleFitLyrics();
            }
        } else if (msg.type === 'EXTERNAL_BG_MEDIA') {
            applyBgMedia(msg.media || null);
        } else if (msg.type === 'PING_PROJECTOR') {
            markProjectorOpen();
        } else if (msg.type === 'SCROLL_STEP') {
            scrollViewportBy(msg.direction, msg.cmd_id || '');
        } else if (msg.type === 'SCROLL_SYNC' && viewport.classList.contains('is-scrollable')) {
            const maxScroll = viewport.scrollHeight - viewport.clientHeight;
            if (maxScroll > 0) {
                viewport.scrollTop = Math.round(maxScroll * Number(msg.ratio || 0));
            }
        } else if (msg.type === 'EXTERNAL_SCREENSAVER') {
            applyScreensaverAsset(msg.asset || INITIAL_SCREENSAVER);
        } else if (msg.type === 'CLOSE_PROJECTOR') {
            handleProjectorClose();
            try { window.close(); } catch {}
        }
    }

    let lastRawStorage = '__INIT__';
    function syncFromStorage(allowScreensaverFallback = false, force = false) {
        if (isVideoActive) return;
        checkPendingScrollCmd();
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

    // 2. Comunicación directa ventana-a-ventana (postMessage) + eventos de YouTube/Vimeo
    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) {
            handleIframePlayerMessage(event);
            return;
        }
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
    }, 5000);

    const pollId = setInterval(() => syncFromStorage(true, false), 300);

    let closedHandled = false;
    function resyncOnWake() {
        closedHandled = false;
        markProjectorOpen();
        if (isVideoActive) return;
        syncFromStorage(true, true);
        try { channel?.postMessage({ type: 'REQUEST_STATE' }); } catch {}
    }
    window.addEventListener('focus', resyncOnWake);
    window.addEventListener('pageshow', resyncOnWake);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') resyncOnWake();
    });

    function handleProjectorClose() {
        if (closedHandled) return;
        closedHandled = true;
        clearInterval(heartbeatId);
        clearInterval(pollId);
        if (activeVideoBlobUrl) {
            try { URL.revokeObjectURL(activeVideoBlobUrl); } catch {}
            activeVideoBlobUrl = '';
        }
        try { wakeLockSentinel?.release(); } catch {}
        markProjectorClosed();
    }
    window.addEventListener('pagehide', handleProjectorClose);
    window.addEventListener('beforeunload', handleProjectorClose);

    // Respaldo inmediato vía evento storage usando event.newValue directamente
    window.addEventListener('storage', (event) => {
        if (event.key === CLOSE_CMD_KEY && event.newValue) {
            handleProjectorClose();
            try { window.close(); } catch {}
            return;
        }
        if (event.key === EXT_VIDEO_STATE_KEY) {
            syncVideoFromStorage();
            return;
        }
        if (event.key === EXT_BG_MEDIA_KEY) {
            applyBgMedia(loadSavedBgMedia());
            return;
        }
        if (event.key === EXT_SCREENSAVER_KEY) {
            applyScreensaverAsset(loadSavedScreensaver() || INITIAL_SCREENSAVER);
            return;
        }
        if (event.key === PREFS_STORAGE_KEY) {
            const txtPrefs         = getSavedTextStylePrefs();
            currentFontFamily      = getSavedFontFamily();
            currentTextShadow      = txtPrefs.textShadow;
            currentTextShadowColor = txtPrefs.textShadowColor;
            currentTextStroke      = txtPrefs.textStroke;
            currentTextStrokeColor = txtPrefs.textStrokeColor;
            currentTextStrokeWidth = txtPrefs.textStrokeWidth;
            currentTextBold        = txtPrefs.textBold;
            lastRenderedStamp      = '';
            applyColors();
            fitLyrics();
            scheduleFitLyrics();
            return;
        }
        if (event.key === EXT_SONG_FONT_KEY || event.key === EXT_BIBLE_FONT_KEY) {
            baseFontSize = getExternalFontSize(currentSource);
            lastRenderedStamp = '';
            fitLyrics();
            scheduleFitLyrics();
            return;
        }
        if (event.key === SCROLL_CMD_KEY && event.newValue) {
            try {
                const cmd = JSON.parse(event.newValue);
                if (cmd && cmd.type === 'SCROLL_STEP') {
                    scrollViewportBy(cmd.direction, cmd.cmd_id || '');
                }
            } catch {}
            return;
        }
        if (event.key !== LIVE_STATE_KEY) return;
        if (isVideoActive) stopExternalVideo(false);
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
    syncVideoFromStorage();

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
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (viewport?.classList.contains('is-scrollable') && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            scrollViewportBy(e.key === 'ArrowDown' ? 1 : -1);
            return;
        }
        const matched = window.hmShortcuts
            ? window.hmShortcuts.matches(e, 'projector.fullscreen')
            : (e.key.toLowerCase() === 'f');
        if (matched) {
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
    if (document.fonts) {
        document.fonts.ready.then(() => { fitSizeCache.clear(); scheduleFitLyrics(); });
        document.fonts.addEventListener?.('loadingdone', () => { fitSizeCache.clear(); scheduleFitLyrics(); });
    }

    applyColors();
    applyBgMedia(loadSavedBgMedia());
    fitLyrics();
    const externalSplash = document.getElementById('externalSplash');
    if (externalSplash) {
        requestAnimationFrame(() => externalSplash.classList.add('is-hidden'));
    }
})();
</script>
</body>
</html>

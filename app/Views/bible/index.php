<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$config    = $projectorConfig ?? [
    'bg_color'        => '#0f172a',
    'text_color'      => '#f8fafc',
    'font_size'       => 68,
    'bible_font_size' => 52,
];
$bibleDefaultFont = (int) ($config['bible_font_size'] ?? 52);

$jsonFlags  = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$configJson = json_encode($config, $jsonFlags);
ob_start();
?>

<div class="mb-3">
    <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>"
       target="himnario_canciones_tab"
       class="btn btn-outline-secondary btn-sm"
       title="Volver a Canciones" aria-label="Volver a Canciones">
        <i class="bi bi-arrow-left"></i>
    </a>
</div>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title"><img src="<?= htmlspecialchars($baseUrl . '/bible-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Biblia" width="26" height="26" class="me-2 align-text-bottom" style="object-fit: contain;">Biblia</h1>
        <p class="text-muted small mb-0">Agrega capítulos desde el versículo deseado, cambia entre instancias abiertas y proyecta en la misma pantalla externa.</p>
    </div>
</div>

<?php if (empty($bibles)): ?>
    <div class="alert alert-warning small">
        <i class="bi bi-exclamation-triangle me-1"></i>
        No hay biblias disponibles. Agrega un archivo JSON en <code>storage/bibles/</code> y regístralo en la tabla <code>biblia</code>.
    </div>
<?php else: ?>
    <!-- Barra de selección: Biblia, Libro, Capítulo, Versículo y botón Agregar -->
    <div class="card mb-3">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="bibleSelect" class="form-label small fw-semibold mb-1">Biblia</label>
                    <select id="bibleSelect" class="form-select form-select-sm">
                        <?php foreach ($bibles as $b): ?>
                            <option value="<?= htmlspecialchars($b['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                    <?= empty($b['available']) ? 'disabled' : '' ?>>
                                <?= htmlspecialchars($b['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                <?= empty($b['available']) ? ' (sin archivo JSON)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="bookSelect" class="form-label small fw-semibold mb-1">Libro</label>
                    <select id="bookSelect" class="form-select form-select-sm">
                        <option value="">Cargando libros...</option>
                    </select>
                </div>

                <div class="col-6 col-sm-4 col-lg-2">
                    <label for="chapterSelect" class="form-label small fw-semibold mb-1">Capítulo</label>
                    <select id="chapterSelect" class="form-select form-select-sm">
                        <option value="">—</option>
                    </select>
                </div>

                <div class="col-6 col-sm-4 col-lg-2">
                    <label for="verseSelect" class="form-label small fw-semibold mb-1">Versículo</label>
                    <select id="verseSelect" class="form-select form-select-sm">
                        <option value="">—</option>
                    </select>
                </div>

                <div class="col-12 col-sm-4 col-lg-2 d-grid">
                    <button type="button" id="btnAddInstance" class="btn btn-primary btn-sm" disabled>
                        <i class="bi bi-plus-lg me-1"></i>Agregar
                    </button>
                </div>
            </div>

            <!-- Vista previa rápida del versículo seleccionado -->
            <div id="verseQuickPreview" class="mt-2 pt-2 border-top small text-muted d-none"></div>
        </div>
    </div>

    <!-- Barra de instancias abiertas (ej. Juan 1:4, Génesis 1:1) -->
    <div id="instancesCard" class="card mb-3 d-none">
        <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2" id="bibleInstancesBar"></div>
            <button type="button" id="btnClearInstances" class="btn btn-outline-danger btn-sm py-0 px-2" title="Cerrar todas las instancias">
                <i class="bi bi-trash me-1"></i>Limpiar
            </button>
        </div>
    </div>

    <!-- Selector de modo: Vista Simple / Presentación -->
    <div class="d-flex justify-content-center mb-3">
        <div class="btn-group btn-group-sm hm-view-mode-switch" role="group" aria-label="Modo de visualización">
            <button type="button" id="btnBibleModeSimple" class="btn btn-outline-primary flex-fill flex-sm-grow-0" aria-pressed="false" title="Vista simple (lectura continua del capítulo)">
                <i class="bi bi-file-text me-1"></i>Vista Simple
            </button>
            <button type="button" id="btnBibleModePresentation" class="btn btn-primary flex-fill flex-sm-grow-0" aria-pressed="true" title="Modo presentación (visor de diapositivas)">
                <i class="bi bi-easel me-1"></i>Presentación
            </button>
        </div>
    </div>

    <!-- Modo Vista Simple (lectura continua del capítulo, por defecto en móvil) -->
    <div id="bibleSimpleViewSection" class="d-none">
        <div class="card">
            <div class="card-header py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div id="bibleSimpleTitle" class="small fw-semibold text-truncate">
                    <i class="bi bi-file-text me-1 text-primary"></i>Biblia
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <button type="button" id="btnBibleSimpleFontDown" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round" title="Reducir tamaño de texto" aria-label="Reducir texto">
                        <i class="bi bi-dash"></i>
                    </button>
                    <button type="button" id="btnBibleSimpleFontUp" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round" title="Aumentar tamaño de texto" aria-label="Aumentar texto">
                        <i class="bi bi-plus"></i>
                    </button>
                </div>
            </div>
            <div id="bibleSimpleBody" class="card-body p-3 p-md-4 hm-simple-view-body">
                <div class="text-center text-muted small py-4">
                    Elige un libro, capítulo y versículo arriba y presiona <strong>Agregar</strong> para leer el capítulo aquí.
                </div>
            </div>
        </div>
    </div>

    <!-- Layout de 2 columnas: todos los versículos del capítulo activo a la izquierda, visor grande con scroll a la derecha -->
    <div id="bibleProjectorViewSection" class="row g-3 g-lg-4 hm-projector-layout">
        <!-- Columna izquierda: slides de todo el capítulo de la instancia activa -->
        <div class="col-12 col-lg-4 col-xl-3 order-2 order-lg-1">
            <div class="card h-100 d-flex flex-column">
                <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center gap-2 flex-shrink-0">
                    <span class="small fw-semibold text-truncate" id="chapterSidebarTitle">
                        <i class="bi bi-collection me-1 text-primary"></i>Capítulo
                    </span>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <button type="button" id="btnLocateCurrentVerse" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round" title="Ir al versículo actual" aria-label="Ir al versículo actual" disabled>
                            <i class="bi bi-geo-alt"></i>
                        </button>
                        <span class="badge rounded-pill text-bg-light border text-secondary" id="chapterSlideCount">0</span>
                    </div>
                </div>
                <div class="hm-slides-sidebar-wrap">
                    <div class="hm-slides-sidebar p-2" id="chapterSlidesList" role="listbox" aria-label="Versículos del capítulo"></div>
                </div>
            </div>
        </div>

        <!-- Columna derecha: visor grande con scroll + barra de controles -->
        <div class="col-12 col-lg-8 col-xl-9 order-1 order-lg-2">
            <div id="stageContainer"
                 class="stage-box mb-3"
                 style="background-color: <?= htmlspecialchars($config['bg_color'], ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($config['text_color'], ENT_QUOTES, 'UTF-8') ?>;">

                <div class="stage-topbar d-flex justify-content-between align-items-center gap-2 small">
                    <span id="stageVerseMeta" class="text-truncate opacity-75">Biblia</span>
                    <span id="stageCounter" class="badge bg-dark bg-opacity-50 border border-light border-opacity-25">0 / 0</span>
                </div>

                <div id="stageViewport" class="stage-lyrics-viewport is-scrollable">
                    <div id="stageLyrics" class="stage-lyrics">
                        <div class="stage-outro">
                            <div class="stage-outro-title" style="font-size: 0.7em; letter-spacing: 0.08em;">BIBLIA</div>
                            <div class="stage-outro-sub">Elige un libro, capítulo y versículo arriba y presiona Agregar</div>
                        </div>
                    </div>
                </div>

                <div class="stage-controls d-flex justify-content-between align-items-center gap-2 pt-2">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="btnPrev" class="hm-circle-btn" title="Versículo anterior (Flecha Izquierda)" aria-label="Anterior" disabled>
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <button type="button" id="btnRestart" class="hm-circle-btn hm-circle-btn-sm" title="Reiniciar al primer versículo" aria-label="Reiniciar al primer versículo" disabled>
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </button>
                        <button type="button" id="btnNext" class="hm-circle-btn" title="Siguiente versículo (Flecha Derecha)" aria-label="Siguiente" disabled>
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="btnCopyBibleSlide" class="hm-circle-btn hm-circle-btn-sm" title="Copiar versículo actual" aria-label="Copiar versículo actual" disabled>
                            <i class="bi bi-clipboard"></i>
                        </button>
                        <button type="button" id="btnOpenProjectorStage" class="hm-circle-btn d-none d-md-inline-flex" title="Abrir pantalla externa sincronizada" aria-label="Pantalla externa">
                            <i class="bi bi-display"></i>
                        </button>
                        <button type="button" id="btnFullscreen" class="hm-circle-btn hm-circle-btn-primary" title="Pantalla Completa (F)" aria-label="Pantalla completa">
                            <i class="bi bi-arrows-fullscreen" id="iconFullscreen"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Set de controles: colores compartidos, tamaño de Biblia independiente -->
            <div class="card">
                <div class="card-body py-2 px-3">
                    <div class="hm-projector-toolbar d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <label for="bgColorPicker" class="small fw-semibold text-muted mb-0">Fondo</label>
                            <input type="color" id="bgColorPicker" class="form-control form-control-color form-control-sm"
                                   value="<?= htmlspecialchars($config['bg_color'], ENT_QUOTES, 'UTF-8') ?>"
                                   title="Elegir color de fondo">
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="hm-color-dot" data-bg="#0f172a" data-text="#f8fafc" data-accent="#fbbf24" style="background:#0f172a;" title="Azul noche"></button>
                                <button type="button" class="hm-color-dot" data-bg="#000000" data-text="#ffffff" data-accent="#fbbf24" style="background:#000000;" title="Negro puro"></button>
                                <button type="button" class="hm-color-dot" data-bg="#1e3a8a" data-text="#f8fafc" data-accent="#fbbf24" style="background:#1e3a8a;" title="Azul profundo"></button>
                                <button type="button" class="hm-color-dot border" data-bg="#ffffff" data-text="#0f172a" data-accent="#4f46e5" style="background:#ffffff;" title="Fondo claro"></button>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <label for="textColorPicker" class="small fw-semibold text-muted mb-0">Texto</label>
                            <input type="color" id="textColorPicker" class="form-control form-control-color form-control-sm"
                                   value="<?= htmlspecialchars($config['text_color'], ENT_QUOTES, 'UTF-8') ?>"
                                   title="Elegir color de texto">
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <label for="accentColorPicker" class="small fw-semibold text-muted mb-0">Títulos</label>
                            <input type="color" id="accentColorPicker" class="form-control form-control-color form-control-sm"
                                   value="#fbbf24"
                                   title="Elegir color de títulos y referencias">
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <label for="fontFamilySelect" class="small fw-semibold text-muted mb-0">Fuente</label>
                            <select id="fontFamilySelect" class="form-select form-select-sm" style="width: auto; max-width: 165px;" title="Elegir fuente de letra del visor">
                                <option value="system">Sistema</option>
                                <option value="arial">Arial</option>
                                <option value="verdana">Verdana</option>
                                <option value="trebuchet">Trebuchet MS</option>
                                <option value="elegante">Elegante moderna</option>
                                <option value="palatino">Palatino</option>
                                <option value="georgia">Georgia (Serif)</option>
                                <option value="times">Times New Roman</option>
                                <option value="manuscrita">Manuscrita</option>
                                <option value="monospace">Monoespaciada</option>
                            </select>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <span class="small fw-semibold text-muted">Tamaño Biblia</span>
                            <button type="button" id="btnFontDown" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round" title="Disminuir tamaño de Biblia" aria-label="Disminuir tamaño">
                                <i class="bi bi-dash"></i>
                            </button>
                            <span id="fontSizeLabel" class="small fw-bold font-monospace" style="min-width: 44px; text-align: center;"><?= $bibleDefaultFont ?>px</span>
                            <button type="button" id="btnFontUp" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round" title="Aumentar tamaño de Biblia" aria-label="Aumentar tamaño">
                                <i class="bi bi-plus"></i>
                            </button>
                        </div>

                        <button type="button" id="btnResetStyle" class="btn btn-outline-secondary btn-sm" title="Volver a los valores de la base de datos">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
(() => {
    const BASE_URL          = <?= json_encode($baseUrl, $jsonFlags) ?>;
    const PROJECTOR_URL     = <?= json_encode($baseUrl . '/proyector', $jsonFlags) ?>;
    const COLOR_STORAGE_KEY  = 'himnario_projector_prefs';
    const BIBLE_FONT_KEY     = 'himnario_bible_font_size';
    const INSTANCES_KEY      = 'himnario_bible_instances';
    const CHANNEL_NAME       = 'himnario_proyector_sync';
    const LIVE_STATE_KEY     = 'himnario_projector_live_state';
    const SLIDES_LIST_KEY    = 'himnario_projector_slides_list';
    const PROJECTOR_OPEN_KEY = 'himnario_projector_open';
    const SCROLL_CMD_KEY     = 'himnario_projector_scroll_cmd';
    let lastSavedListUid     = '';
    const BIBLE_URL         = <?= json_encode($baseUrl . '/biblia', $jsonFlags) ?>;
    const ORIGINAL_TITLE    = document.title;
    const defaultConfig     = <?= $configJson ?>;

    const syncChannel = (typeof BroadcastChannel !== 'undefined')
        ? new BroadcastChannel(CHANNEL_NAME)
        : null;
    let externalWindow = null;

    const bibleSelect         = document.getElementById('bibleSelect');
    const bookSelect          = document.getElementById('bookSelect');
    const chapterSelect       = document.getElementById('chapterSelect');
    const verseSelect         = document.getElementById('verseSelect');
    const btnAddInstance      = document.getElementById('btnAddInstance');
    const verseQuickPreview   = document.getElementById('verseQuickPreview');
    const instancesCard       = document.getElementById('instancesCard');
    const bibleInstancesBar   = document.getElementById('bibleInstancesBar');
    const btnClearInstances   = document.getElementById('btnClearInstances');
    const chapterSidebarTitle = document.getElementById('chapterSidebarTitle');
    const chapterSlideCount   = document.getElementById('chapterSlideCount');
    const chapterSlidesList   = document.getElementById('chapterSlidesList');

    const stageContainer      = document.getElementById('stageContainer');
    const stageViewport       = document.getElementById('stageViewport');
    const stageVerseMeta      = document.getElementById('stageVerseMeta');
    const stageCounter        = document.getElementById('stageCounter');
    const stageLyrics         = document.getElementById('stageLyrics');
    const iconFullscreen      = document.getElementById('iconFullscreen');

    const bgColorPicker       = document.getElementById('bgColorPicker');
    const textColorPicker     = document.getElementById('textColorPicker');
    const accentColorPicker   = document.getElementById('accentColorPicker');
    const fontFamilySelect    = document.getElementById('fontFamilySelect');
    const fontSizeLabel       = document.getElementById('fontSizeLabel');

    const booksCache          = {};
    let currentBooks          = [];
    let currentChapterData    = null;
    let bibleInstances        = [];
    let activeInstanceIndex   = -1;

    function saveInstancesState() {
        try {
            localStorage.setItem(INSTANCES_KEY, JSON.stringify({
                instances: bibleInstances,
                activeIndex: activeInstanceIndex,
            }));
        } catch {}
    }

    function loadInstancesState() {
        try {
            const raw = localStorage.getItem(INSTANCES_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed?.instances)) {
                bibleInstances = parsed.instances;
                activeInstanceIndex = typeof parsed.activeIndex === 'number'
                    ? Math.min(parsed.activeIndex, bibleInstances.length - 1)
                    : (bibleInstances.length > 0 ? 0 : -1);
            }
        } catch {}
    }

    function loadColorPrefs() {
        try {
            const raw = localStorage.getItem(COLOR_STORAGE_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    const FONT_FAMILIES = {
        system:     '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        arial:      'Arial, "Helvetica Neue", Helvetica, sans-serif',
        verdana:    'Verdana, Geneva, Tahoma, sans-serif',
        trebuchet:  '"Trebuchet MS", "Segoe UI", sans-serif',
        elegante:   'Optima, Candara, "Segoe UI", sans-serif',
        palatino:   '"Palatino Linotype", Palatino, "Book Antiqua", Georgia, serif',
        georgia:    'Georgia, Cambria, "Times New Roman", Times, serif',
        times:      '"Times New Roman", Times, Georgia, serif',
        manuscrita: '"Segoe Script", "Apple Chancery", "Brush Script MT", cursive',
        monospace:  'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Courier New", monospace',
    };

    function isValidHexColor(val) {
        return /^#[0-9a-f]{6}$/i.test(String(val || ''));
    }

    function defaultAccentForBg(bgHex) {
        const clean = String(bgHex || '').replace('#', '');
        if (clean.length !== 6) return '#fbbf24';
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        return lum < 0.5 ? '#fbbf24' : '#4f46e5';
    }

    function saveColorPrefs() {
        try {
            const existing = loadColorPrefs() || {};
            localStorage.setItem(COLOR_STORAGE_KEY, JSON.stringify({
                ...existing,
                bg_color: currentBgColor,
                text_color: currentTextColor,
                accent_color: currentAccentColor,
                font_family: currentFontFamily,
            }));
        } catch {}
    }

    function loadBibleFontSize() {
        try {
            const raw = localStorage.getItem(BIBLE_FONT_KEY);
            const parsed = raw ? Number(raw) : 0;
            if (parsed >= 20 && parsed <= 140) return parsed;
        } catch {}
        return Number(defaultConfig.bible_font_size) || 52;
    }

    function saveBibleFontSize() {
        try {
            localStorage.setItem(BIBLE_FONT_KEY, String(bibleFontSize));
        } catch {}
    }

    const savedColors      = loadColorPrefs();
    let bibleFontSize      = loadBibleFontSize();
    let currentBgColor     = savedColors?.bg_color || defaultConfig.bg_color || '#0f172a';
    let currentTextColor   = savedColors?.text_color || defaultConfig.text_color || '#f8fafc';
    let currentAccentColor = isValidHexColor(savedColors?.accent_color) ? savedColors.accent_color : defaultAccentForBg(currentBgColor);
    let currentFontFamily  = (savedColors?.font_family && FONT_FAMILIES[savedColors.font_family]) ? savedColors.font_family : 'system';

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function stripHtml(html) {
        const tmp = document.createElement('div');
        tmp.innerHTML = String(html ?? '');
        return (tmp.textContent || tmp.innerText || '').trim();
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

    function hexToRgb(hex) {
        const clean = String(hex || '').replace('#', '');
        if (clean.length !== 6) return { r: 15, g: 23, b: 42 };
        return {
            r: parseInt(clean.slice(0, 2), 16),
            g: parseInt(clean.slice(2, 4), 16),
            b: parseInt(clean.slice(4, 6), 16),
        };
    }

    function rgbToHsl(r, g, b) {
        r /= 255; g /= 255; b /= 255;
        const max = Math.max(r, g, b), min = Math.min(r, g, b);
        let h = 0, s = 0;
        const l = (max + min) / 2;
        if (max !== min) {
            const d = max - min;
            s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
            switch (max) {
                case r: h = ((g - b) / d + (g < b ? 6 : 0)) * 60; break;
                case g: h = ((b - r) / d + 2) * 60; break;
                case b: h = ((r - g) / d + 4) * 60; break;
            }
        }
        return { h, s: s * 100, l: l * 100 };
    }

    function computeAccentColor(_bgHex, textHex) {
        const text    = hexToRgb(textHex);
        const textLum = (0.299 * text.r + 0.587 * text.g + 0.114 * text.b) / 255;
        const textHsl = rgbToHsl(text.r, text.g, text.b);
        const isDark  = textLum < 0.5;

        if (textHsl.s > 20) {
            const nextL = isDark
                ? Math.max(8, textHsl.l - 12)
                : Math.min(95, textHsl.l + 12);
            const nextS = Math.min(100, textHsl.s + 6);
            return `hsl(${Math.round(textHsl.h)}, ${Math.round(nextS)}%, ${Math.round(nextL)}%)`;
        }

        if (isDark) {
            if (textHsl.l <= 15) return '#1e293b';
            return `hsl(222, 20%, ${Math.round(Math.max(8, textHsl.l - 12))}%)`;
        }

        if (textHsl.l >= 94) return '#e2e8f0';
        return `hsl(210, 20%, ${Math.round(Math.min(96, textHsl.l + 12))}%)`;
    }

    function getActiveInstance() {
        return activeInstanceIndex >= 0 ? bibleInstances[activeInstanceIndex] : null;
    }

    function isExternalProjectorOpen() {
        try {
            const ts = Number(localStorage.getItem(PROJECTOR_OPEN_KEY) || 0);
            return ts > 0 && (Date.now() - ts) < 65000;
        } catch {
            return false;
        }
    }

    function getVersePrefix(inst) {
        return `bible:${inst.bible_code}:${inst.book_index}:${inst.chapter_index}`;
    }

    function getVerseUid(inst, verseIdx) {
        return `${getVersePrefix(inst)}:${verseIdx}`;
    }

    function syncLiveHighlight(livePayload) {
        const projectorOpen = isExternalProjectorOpen();
        const liveUid = projectorOpen ? (livePayload?.slide_uid || '') : '';
        const inst    = getActiveInstance();
        const isBibleLive = projectorOpen && String(liveUid).startsWith('bible:');

        document.querySelectorAll('#chapterSlidesList .hm-slide-item').forEach((el, idx) => {
            const isLive = (liveUid !== '' && inst) ? (liveUid === getVerseUid(inst, idx)) : false;
            el.classList.toggle('is-live', isLive);
        });

        document.querySelectorAll('#bibleSimpleBody .hm-bible-simple-verse').forEach((el) => {
            const idx = Number(el.dataset.verseIdx);
            const isLive = (liveUid !== '' && inst) ? (liveUid === getVerseUid(inst, idx)) : false;
            el.classList.toggle('is-live', isLive);
        });

        document.title = isBibleLive
            ? `📽️ Proyectando · ${ORIGINAL_TITLE}`
            : ORIGINAL_TITLE;
    }

    function buildVerseSlidePayload(inst, v) {
        return {
            kind: 'verse',
            referencia: `${inst.book_name.toUpperCase()} ${inst.chapter}:${v.number}`,
            subtitulo: v.title || '',
            version: inst.bible_code.toUpperCase(),
            texto_html: sanitizeVerseHtml(v.content),
            texto: stripHtml(v.content),
        };
    }

    function broadcastLiveState() {
        const inst = getActiveInstance();
        if (!inst) return;
        const v = inst.verses[inst.currentVerseIndex];
        if (!v) return;

        const uidPrefix = getVersePrefix(inst);
        if (lastSavedListUid !== uidPrefix) {
            lastSavedListUid = uidPrefix;
            try {
                const slidesList = inst.verses.map(item => buildVerseSlidePayload(inst, item));
                localStorage.setItem(SLIDES_LIST_KEY, JSON.stringify({
                    uid_prefix: uidPrefix,
                    slides_list: slidesList,
                }));
            } catch {}
        }

        const refLabel     = `${inst.book_name.toUpperCase()} ${inst.chapter}:${v.number}`;
        const currentSlide = buildVerseSlidePayload(inst, v);
        const payload      = {
            type: 'SLIDE_STATE',
            timestamp: Date.now(),
            source: 'bible',
            uid_prefix: uidPrefix,
            current_index: inst.currentVerseIndex,
            slide_uid: getVerseUid(inst, inst.currentVerseIndex),
            meta: {
                title: refLabel,
                subtitle: `${inst.bible_code.toUpperCase()}${v.title ? ' · ' + v.title : ''}`,
                current: inst.currentVerseIndex + 1,
                total: inst.verses.length,
                can_prev: inst.currentVerseIndex > 0,
                can_next: inst.currentVerseIndex < inst.verses.length - 1,
                url: BIBLE_URL,
            },
            slide: currentSlide,
            style: {
                bg_color: currentBgColor,
                text_color: currentTextColor,
                font_size: bibleFontSize,
                font_family: currentFontFamily,
                accent_color: currentAccentColor,
            },
        };

        try {
            localStorage.setItem(LIVE_STATE_KEY, JSON.stringify(payload));
        } catch {}
        try { syncChannel?.postMessage(payload); } catch {}
        try {
            if (externalWindow && !externalWindow.closed) {
                if (typeof externalWindow.hmReceiveProjectorMessage === 'function') {
                    externalWindow.hmReceiveProjectorMessage(payload);
                } else {
                    externalWindow.postMessage(payload, window.location.origin);
                }
            }
        } catch {}
        syncLiveHighlight(payload);
        window.dispatchEvent(new CustomEvent('himnario:live-state', { detail: payload }));
    }

    function clearExternalScreenIfBibleLive() {
        let isBibleLive = false;
        try {
            const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || 'null');
            isBibleLive = !saved || saved.source === 'bible';
        } catch {
            isBibleLive = true;
        }
        if (!isBibleLive) return;
        try { localStorage.removeItem(LIVE_STATE_KEY); } catch {}
        try { syncChannel?.postMessage({ type: 'CLEAR_SCREEN', timestamp: Date.now() }); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:clear-screen'));
        syncLiveHighlight(null);
    }

    function applyColors(shouldBroadcast = true) {
        stageContainer.style.backgroundColor = currentBgColor;
        stageContainer.style.color = currentTextColor;
        stageContainer.style.setProperty('--stage-accent', currentAccentColor);
        if (stageLyrics) stageLyrics.style.fontFamily = FONT_FAMILIES[currentFontFamily] || FONT_FAMILIES.system;
        if (bgColorPicker) bgColorPicker.value = currentBgColor;
        if (textColorPicker) textColorPicker.value = currentTextColor;
        if (accentColorPicker) accentColorPicker.value = currentAccentColor;
        if (fontFamilySelect) fontFamilySelect.value = currentFontFamily;
        if (shouldBroadcast) {
            broadcastLiveState();
        }
    }

    function applyVerseFontSize() {
        if (!stageLyrics) return;
        const boxWidth = stageContainer.clientWidth || 800;
        const scale = document.fullscreenElement
            ? Math.max(0.85, Math.min(1.5, boxWidth / 1000))
            : Math.max(0.5, Math.min(1.0, boxWidth / 860));

        const size = Math.max(18, Math.round(bibleFontSize * scale));
        stageLyrics.style.fontSize = `${size}px`;

        if (fontSizeLabel) {
            fontSizeLabel.textContent = `${bibleFontSize}px`;
        }
    }



    // --- Carga dinámica de Biblia / Libros / Capítulos ---
    function renderBookOptions(books) {
        const oldBooks = books.filter(b => b.location === 'old');
        const newBooks = books.filter(b => b.location === 'new');

        bookSelect.innerHTML = '';
        if (oldBooks.length) {
            const g = document.createElement('optgroup');
            g.label = 'Antiguo Testamento';
            oldBooks.forEach(b => {
                const o = document.createElement('option');
                o.value = String(b.index);
                o.textContent = b.name;
                g.appendChild(o);
            });
            bookSelect.appendChild(g);
        }
        if (newBooks.length) {
            const g = document.createElement('optgroup');
            g.label = 'Nuevo Testamento';
            newBooks.forEach(b => {
                const o = document.createElement('option');
                o.value = String(b.index);
                o.textContent = b.name;
                g.appendChild(o);
            });
            bookSelect.appendChild(g);
        }
    }

    async function loadBooks(bibleCode, autoLoadFirst = true) {
        if (booksCache[bibleCode]) {
            currentBooks = booksCache[bibleCode];
            renderBookOptions(currentBooks);
            if (autoLoadFirst && currentBooks.length) {
                populateChapters(currentBooks[0].index, true);
            }
            return;
        }

        bookSelect.innerHTML    = '<option value="">Cargando...</option>';
        chapterSelect.innerHTML = '<option value="">—</option>';
        verseSelect.innerHTML   = '<option value="">—</option>';
        btnAddInstance.disabled = true;
        verseQuickPreview.classList.add('d-none');

        const res  = await fetch(`${BASE_URL}/biblia/api/${encodeURIComponent(bibleCode)}/books`);
        const data = await res.json();
        if (!res.ok || !data.books) {
            bookSelect.innerHTML = `<option value="">${escapeHtml(data.error || 'Error al cargar')}</option>`;
            return;
        }

        booksCache[bibleCode] = data.books;
        currentBooks = data.books;
        renderBookOptions(currentBooks);

        if (autoLoadFirst && currentBooks.length) {
            populateChapters(currentBooks[0].index, true);
        }
    }

    function populateChapters(bookIndex, autoLoadFirst = true) {
        const book = currentBooks.find(b => b.index === Number(bookIndex));
        chapterSelect.innerHTML = '';
        if (!book || book.chapters <= 0) {
            chapterSelect.innerHTML = '<option value="">—</option>';
            return;
        }
        for (let i = 0; i < book.chapters; i++) {
            const opt = document.createElement('option');
            opt.value = String(i);
            opt.textContent = `Capítulo ${i + 1}`;
            chapterSelect.appendChild(opt);
        }
        if (autoLoadFirst) {
            loadChapter(bibleSelect.value, Number(bookIndex), 0);
        }
    }

    function populateVersesSelect(verses, selectedIndex = 0) {
        verseSelect.innerHTML = '';
        verses.forEach((v, idx) => {
            const opt = document.createElement('option');
            opt.value = String(idx);
            const plain   = stripHtml(v.content);
            const snippet = plain.length > 48 ? plain.slice(0, 48) + '…' : plain;
            opt.textContent = `${v.number}. ${snippet}`;
            verseSelect.appendChild(opt);
        });
        verseSelect.value = String(Math.min(selectedIndex, Math.max(0, verses.length - 1)));
        btnAddInstance.disabled = verses.length === 0;
        updateQuickPreview();
    }

    async function loadChapter(bibleCode, bookIndex, chapterIndex) {
        verseSelect.innerHTML   = '<option value="">Cargando...</option>';
        btnAddInstance.disabled = true;

        const res  = await fetch(`${BASE_URL}/biblia/api/${encodeURIComponent(bibleCode)}/chapter/${bookIndex}/${chapterIndex}`);
        const data = await res.json();
        if (!res.ok || !data.verses) {
            verseSelect.innerHTML = '<option value="">Error</option>';
            return;
        }

        currentChapterData = data;
        populateVersesSelect(data.verses, 0);
    }

    function updateQuickPreview() {
        if (!currentChapterData || !currentChapterData.verses.length) {
            verseQuickPreview.classList.add('d-none');
            return;
        }
        const v = currentChapterData.verses[Number(verseSelect.value || 0)];
        if (!v) return;

        verseQuickPreview.classList.remove('d-none');
        verseQuickPreview.innerHTML = `
            <strong class="text-primary">${escapeHtml(currentChapterData.book_name)} ${currentChapterData.chapter}:${v.number}</strong>
            ${v.title ? `<span class="badge rounded-pill text-bg-light border ms-1">${escapeHtml(v.title)}</span>` : ''}
            <span class="ms-1 text-dark">${sanitizeVerseHtml(v.content)}</span>
        `;
    }

    async function syncSelectorsToInstance(inst) {
        if (!inst) return;
        if (bibleSelect.value !== inst.bible_code) {
            bibleSelect.value = inst.bible_code;
        }
        await loadBooks(inst.bible_code, false);
        bookSelect.value = String(inst.book_index);
        populateChapters(inst.book_index, false);
        chapterSelect.value = String(inst.chapter_index);

        currentChapterData = {
            bible_code: inst.bible_code,
            bible_name: inst.bible_name,
            book_index: inst.book_index,
            book_name: inst.book_name,
            chapter: inst.chapter,
            verses: inst.verses,
        };
        populateVersesSelect(inst.verses, inst.currentVerseIndex);
    }

    // --- Instancias abiertas de Biblia ---
    function renderInstancesBar() {
        bibleInstancesBar.innerHTML = '';
        instancesCard.classList.toggle('d-none', bibleInstances.length === 0);

        if (bibleInstances.length === 0) return;

        const label = document.createElement('span');
        label.className = 'small fw-semibold text-muted me-1';
        label.innerHTML = '<i class="bi bi-layers me-1"></i>Abiertos:';
        bibleInstancesBar.appendChild(label);

        bibleInstances.forEach((inst, idx) => {
            const currentV = inst.verses[inst.currentVerseIndex];
            const verseNum = currentV ? currentV.number : 1;
            const isActive = idx === activeInstanceIndex;

            const pill = document.createElement('div');
            pill.className = `hm-instance-pill ${isActive ? 'active' : ''}`;
            pill.innerHTML = `
                <button type="button" class="hm-instance-select">
                    <span>${escapeHtml(inst.book_name)} ${inst.chapter}:${verseNum}</span>
                    <span class="badge rounded-pill ms-1 ${isActive ? 'bg-light text-primary' : 'text-bg-light border text-secondary'}" style="font-size: 0.68rem;">${escapeHtml(inst.bible_code.toUpperCase())}</span>
                </button>
                <button type="button" class="hm-instance-close" title="Cerrar instancia" aria-label="Cerrar">&times;</button>
            `;

            pill.querySelector('.hm-instance-select').addEventListener('click', async () => {
                activeInstanceIndex = idx;
                saveInstancesState();
                renderInstancesBar();
                renderChapterSlides();
                updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
                await syncSelectorsToInstance(inst);
            });

            pill.querySelector('.hm-instance-close').addEventListener('click', async () => {
                bibleInstances.splice(idx, 1);
                if (bibleInstances.length === 0) {
                    activeInstanceIndex = -1;
                } else if (activeInstanceIndex >= bibleInstances.length) {
                    activeInstanceIndex = bibleInstances.length - 1;
                }
                saveInstancesState();
                renderInstancesBar();
                renderChapterSlides();
                updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
                const nextActive = getActiveInstance();
                if (nextActive) {
                    await syncSelectorsToInstance(nextActive);
                } else if (currentViewMode === 'presentation') {
                    clearExternalScreenIfBibleLive();
                }
            });

            bibleInstancesBar.appendChild(pill);
        });
    }

    function renderChapterSlides() {
        chapterSlidesList.innerHTML = '';
        const inst = getActiveInstance();

        if (!inst) {
            chapterSidebarTitle.innerHTML = '<i class="bi bi-collection me-1 text-primary"></i>Capítulo';
            chapterSlideCount.textContent = '0';
            chapterSlidesList.innerHTML = `
                <div class="text-center text-muted small py-4 px-2">
                    Selecciona un libro, capítulo y versículo arriba y presiona <strong>Agregar</strong> para cargar el capítulo completo.
                </div>`;
            return;
        }

        chapterSidebarTitle.innerHTML = `<i class="bi bi-collection me-1 text-primary"></i>${escapeHtml(inst.book_name)} ${inst.chapter}`;
        chapterSlideCount.textContent = String(inst.verses.length);

        inst.verses.forEach((v, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `hm-slide-item text-start w-100 ${idx === inst.currentVerseIndex ? 'active' : ''}`;
            btn.dataset.idx = String(idx);
            btn.innerHTML = `
                <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                    <span class="fw-bold small text-primary">${escapeHtml(inst.book_name)} ${inst.chapter}:${v.number}</span>
                    ${v.title ? `<span class="small text-muted text-truncate" style="max-width: 110px;">${escapeHtml(v.title)}</span>` : ''}
                </div>
                <div class="hm-slide-preview">${escapeHtml(stripHtml(v.content))}</div>
            `;

            btn.addEventListener('click', () => {
                inst.currentVerseIndex = idx;
                saveInstancesState();
                renderInstancesBar();
                updateStage();
                syncSelectorsToInstance(inst);
            });

            chapterSlidesList.appendChild(btn);
        });
    }

    function updateStage(shouldBroadcast = true) {
        const inst    = getActiveInstance();
        const btnPrev    = document.getElementById('btnPrev');
        const btnRestart = document.getElementById('btnRestart');
        const btnNext    = document.getElementById('btnNext');
        const btnCopy    = document.getElementById('btnCopyBibleSlide');
        const btnLocate  = document.getElementById('btnLocateCurrentVerse');
        renderSimpleView();

        if (!inst || !inst.verses[inst.currentVerseIndex]) {
            stageVerseMeta.textContent = 'Biblia';
            stageCounter.textContent   = '0 / 0';
            stageLyrics.innerHTML      = `<div class="stage-outro"><div class="stage-outro-title" style="font-size: 0.7em; letter-spacing: 0.08em;">BIBLIA</div><div class="stage-outro-sub">Elige un libro, capítulo y versículo arriba y presiona Agregar</div></div>`;
            if (btnPrev) btnPrev.disabled = true;
            if (btnRestart) btnRestart.disabled = true;
            if (btnNext) btnNext.disabled = true;
            if (btnCopy) btnCopy.disabled = true;
            if (btnLocate) btnLocate.disabled = true;
            applyVerseFontSize();
            return;
        }

        const v   = inst.verses[inst.currentVerseIndex];
        const ref = `${inst.book_name.toUpperCase()} ${inst.chapter}:${v.number}`;

        stageVerseMeta.textContent = `${inst.book_name} ${inst.chapter}:${v.number} (${inst.bible_code.toUpperCase()})`;
        stageCounter.textContent   = `${inst.currentVerseIndex + 1} / ${inst.verses.length}`;
        stageLyrics.innerHTML      = `<div class="stage-verse"><div class="stage-section-heading">${escapeHtml(ref)} · ${escapeHtml(inst.bible_code.toUpperCase())}</div>${v.title ? `<div class="stage-verse-title">${escapeHtml(v.title)}</div>` : ''}<div class="stage-verse-body">${sanitizeVerseHtml(v.content)}</div></div>`;

        stageLyrics.classList.remove('hm-slide-fade');
        void stageLyrics.offsetWidth;
        stageLyrics.classList.add('hm-slide-fade');

        if (stageViewport) stageViewport.scrollTop = 0;

        if (btnPrev) btnPrev.disabled = inst.currentVerseIndex === 0;
        if (btnRestart) btnRestart.disabled = inst.currentVerseIndex === 0;
        if (btnNext) btnNext.disabled = inst.currentVerseIndex === inst.verses.length - 1;
        if (btnCopy) btnCopy.disabled = false;
        if (btnLocate) btnLocate.disabled = false;

        const isDesktop = window.matchMedia && window.matchMedia('(min-width: 992px)').matches;
        document.querySelectorAll('#chapterSlidesList .hm-slide-item').forEach((el, idx) => {
            const isActive = idx === inst.currentVerseIndex;
            el.classList.toggle('is-active-tmp', false);
            el.classList.toggle('active', isActive);
            if (isActive && isDesktop && chapterSlidesList) {
                const top    = el.offsetTop;
                const bottom = top + el.offsetHeight;
                if (top < chapterSlidesList.scrollTop) {
                    chapterSlidesList.scrollTo({ top: Math.max(0, top - 8), behavior: 'smooth' });
                } else if (bottom > chapterSlidesList.scrollTop + chapterSlidesList.clientHeight) {
                    chapterSlidesList.scrollTo({ top: bottom - chapterSlidesList.clientHeight + 8, behavior: 'smooth' });
                }
            }
        });

        applyVerseFontSize();
        if (shouldBroadcast) {
            broadcastLiveState();
        } else {
            try {
                const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
                syncLiveHighlight(saved);
            } catch { syncLiveHighlight(null); }
        }
    }

    function addChapterInstance() {
        if (!currentChapterData || !currentChapterData.verses.length) return;
        const startVerseIdx = Number(verseSelect.value || 0);

        const newInstance = {
            id: Date.now() + Math.random(),
            bible_code: currentChapterData.bible_code,
            bible_name: currentChapterData.bible_name,
            book_index: Number(currentChapterData.book_index),
            book_name: currentChapterData.book_name,
            chapter_index: Number(currentChapterData.chapter) - 1,
            chapter: currentChapterData.chapter,
            verses: currentChapterData.verses,
            currentVerseIndex: startVerseIdx,
        };

        bibleInstances.push(newInstance);
        activeInstanceIndex = bibleInstances.length - 1;

        saveInstancesState();
        renderInstancesBar();
        renderChapterSlides();
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
        if (currentViewMode === 'simple') {
            scrollActiveSimpleVerseIntoView();
        }
    }

    function nextSlide() {
        const inst = getActiveInstance();
        if (!inst) return;
        if (inst.currentVerseIndex < inst.verses.length - 1) {
            inst.currentVerseIndex++;
            saveInstancesState();
            renderInstancesBar();
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
            syncSelectorsToInstance(inst);
            if (currentViewMode === 'simple') scrollActiveSimpleVerseIntoView();
        }
    }

    function prevSlide() {
        const inst = getActiveInstance();
        if (!inst) return;
        if (inst.currentVerseIndex > 0) {
            inst.currentVerseIndex--;
            saveInstancesState();
            renderInstancesBar();
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
            syncSelectorsToInstance(inst);
            if (currentViewMode === 'simple') scrollActiveSimpleVerseIntoView();
        }
    }

    function restartSlide() {
        const inst = getActiveInstance();
        if (!inst || inst.currentVerseIndex === 0) return;
        inst.currentVerseIndex = 0;
        saveInstancesState();
        renderInstancesBar();
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
        syncSelectorsToInstance(inst);
        if (currentViewMode === 'simple') scrollActiveSimpleVerseIntoView();
    }

    function changeBibleFontSize(delta) {
        bibleFontSize = Math.max(20, Math.min(140, bibleFontSize + delta));
        saveBibleFontSize();
        applyVerseFontSize();
    }

    function isBibleLiveOnExternal() {
        if (!isExternalProjectorOpen()) return false;
        try {
            const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || 'null');
            return Boolean(saved && saved.type === 'SLIDE_STATE' && saved.slide && (saved.source === 'bible' || saved.slide.kind === 'verse'));
        } catch {
            return false;
        }
    }

    function sendExternalScrollStep(direction) {
        const cmd = {
            type: 'SCROLL_STEP',
            direction: direction > 0 ? 1 : -1,
            cmd_id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
            timestamp: Date.now(),
        };
        try { localStorage.setItem(SCROLL_CMD_KEY, JSON.stringify(cmd)); } catch {}
        try { syncChannel?.postMessage(cmd); } catch {}
        try {
            if (externalWindow && !externalWindow.closed) {
                if (typeof externalWindow.hmReceiveProjectorMessage === 'function') {
                    externalWindow.hmReceiveProjectorMessage(cmd);
                } else {
                    externalWindow.postMessage(cmd, window.location.origin);
                }
            }
        } catch {}
    }

    function broadcastScrollPosition() {
        if (!stageViewport) return;
        const maxScroll = stageViewport.scrollHeight - stageViewport.clientHeight;
        if (maxScroll <= 0) return;
        const ratio = stageViewport.scrollTop / maxScroll;
        try {
            syncChannel?.postMessage({ type: 'SCROLL_SYNC', ratio });
        } catch {}
    }

    function scrollStageBy(direction) {
        if (isBibleLiveOnExternal()) {
            sendExternalScrollStep(direction);
            return;
        }
        if (!stageViewport) return;
        const maxScroll = stageViewport.scrollHeight - stageViewport.clientHeight;
        if (maxScroll <= 0) return;
        const step = Math.max(48, Math.round(stageViewport.clientHeight * 0.28));
        stageViewport.scrollTop = Math.max(0, Math.min(maxScroll, stageViewport.scrollTop + direction * step));
    }

    stageViewport?.addEventListener('scroll', broadcastScrollPosition);

    function openExternalProjector() {
        if (externalWindow && !externalWindow.closed) {
            externalWindow.focus();
            broadcastLiveState();
            return;
        }
        externalWindow = window.open(
            PROJECTOR_URL,
            'himnario_proyector_externo',
            'width=1280,height=720,menubar=no,toolbar=no,location=no,status=no'
        );
        if (!externalWindow) {
            alert('El navegador bloqueó la ventana del proyector externo. Permite las ventanas emergentes para este sitio e inténtalo de nuevo.');
            return;
        }
        setTimeout(broadcastLiveState, 350);
        setTimeout(broadcastLiveState, 900);
    }

    function handleIncomingLiveState(payload) {
        if (!payload || payload.type !== 'SLIDE_STATE') return;
        const inst = getActiveInstance();
        if (payload.from_dock && inst && payload.uid_prefix === getVersePrefix(inst) && typeof payload.current_index === 'number') {
            if (payload.current_index >= 0 && payload.current_index < inst.verses.length && payload.current_index !== inst.currentVerseIndex) {
                inst.currentVerseIndex = payload.current_index;
                saveInstancesState();
                renderInstancesBar();
                updateStage(false);
                syncSelectorsToInstance(inst);
            }
        }
        syncLiveHighlight(payload);
    }

    if (syncChannel) {
        syncChannel.onmessage = (event) => {
            if (!event.data) return;
            if (event.data.type === 'REQUEST_STATE') {
                let shouldAnswer = document.visibilityState === 'visible';
                if (!shouldAnswer) {
                    try {
                        const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || 'null');
                        shouldAnswer = Boolean(saved && saved.source === 'bible');
                    } catch {}
                }
                if (shouldAnswer) broadcastLiveState();
            } else if (event.data.type === 'SLIDE_STATE') {
                handleIncomingLiveState(event.data);
            } else if (event.data.type === 'CLEAR_SCREEN') {
                syncLiveHighlight(null);
            } else if (event.data.type === 'PROJECTOR_STATUS') {
                try {
                    const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
                    syncLiveHighlight(saved);
                } catch { syncLiveHighlight(null); }
            }
        };
    }

    window.addEventListener('himnario:live-state', (e) => handleIncomingLiveState(e.detail));
    window.addEventListener('himnario:clear-screen', () => syncLiveHighlight(null));
    window.addEventListener('himnario:projector-status', () => {
        try {
            const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
            syncLiveHighlight(saved);
        } catch { syncLiveHighlight(null); }
    });
    window.addEventListener('storage', (event) => {
        if (event.key === LIVE_STATE_KEY) {
            if (!event.newValue) {
                syncLiveHighlight(null);
                return;
            }
            try { handleIncomingLiveState(JSON.parse(event.newValue)); } catch {}
        } else if (event.key === PROJECTOR_OPEN_KEY) {
            try {
                const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
                syncLiveHighlight(saved);
            } catch { syncLiveHighlight(null); }
        } else if (event.key === COLOR_STORAGE_KEY) {
            const updated = loadColorPrefs();
            if (updated) {
                if (isValidHexColor(updated.bg_color)) currentBgColor = updated.bg_color;
                if (isValidHexColor(updated.text_color)) currentTextColor = updated.text_color;
                if (isValidHexColor(updated.accent_color)) currentAccentColor = updated.accent_color;
                if (updated.font_family && FONT_FAMILIES[updated.font_family]) currentFontFamily = updated.font_family;
                applyColors(false);
            }
        }
    });

    bibleSelect?.addEventListener('change', () => loadBooks(bibleSelect.value, true));
    bookSelect?.addEventListener('change', () => populateChapters(bookSelect.value, true));
    chapterSelect?.addEventListener('change', () => loadChapter(bibleSelect.value, Number(bookSelect.value), Number(chapterSelect.value)));
    verseSelect?.addEventListener('change', updateQuickPreview);
    btnAddInstance?.addEventListener('click', addChapterInstance);
    btnClearInstances?.addEventListener('click', () => {
        bibleInstances      = [];
        activeInstanceIndex = -1;
        saveInstancesState();
        renderInstancesBar();
        renderChapterSlides();
        updateStage();
        clearExternalScreenIfBibleLive();
    });

    document.getElementById('btnOpenProjector')?.addEventListener('click', openExternalProjector);
    document.getElementById('btnOpenProjectorStage')?.addEventListener('click', openExternalProjector);
    document.getElementById('btnNext')?.addEventListener('click', nextSlide);
    document.getElementById('btnPrev')?.addEventListener('click', prevSlide);
    document.getElementById('btnRestart')?.addEventListener('click', restartSlide);
    document.getElementById('btnLocateCurrentVerse')?.addEventListener('click', () => {
        const activeEl = chapterSlidesList?.querySelector('.hm-slide-item.active');
        if (!activeEl || !chapterSlidesList) return;
        const targetTop = Math.max(0, activeEl.offsetTop - Math.round((chapterSlidesList.clientHeight - activeEl.offsetHeight) / 2));
        chapterSlidesList.scrollTo({ top: targetTop, behavior: 'smooth' });
    });
    document.getElementById('btnFontUp')?.addEventListener('click', () => changeBibleFontSize(4));
    document.getElementById('btnFontDown')?.addEventListener('click', () => changeBibleFontSize(-4));

    async function copyToClipboard(text) {
        const content = String(text ?? '');
        if (!content) return false;
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(content);
                return true;
            } catch {
                // Fallback si falla la API moderna
            }
        }
        const ta = document.createElement('textarea');
        ta.value = content;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.top = '-9999px';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch {
            ok = false;
        }
        document.body.removeChild(ta);
        return ok;
    }

    const btnCopyBibleSlide = document.getElementById('btnCopyBibleSlide');
    let copyBibleTimer = null;
    btnCopyBibleSlide?.addEventListener('click', async () => {
        const inst = getActiveInstance();
        const v = inst?.verses?.[inst.currentVerseIndex];
        if (!inst || !v) return;
        const header = `${inst.book_name} ${inst.chapter}:${v.number} (${inst.bible_code.toUpperCase()})`;
        const body = stripHtml(v.content);
        const text = v.title ? `${header}\n${v.title}\n${body}` : `${header}\n${body}`;
        const copied = await copyToClipboard(text);
        if (!copied) return;
        if (copyBibleTimer) clearTimeout(copyBibleTimer);
        btnCopyBibleSlide.innerHTML = '<i class="bi bi-check2"></i>';
        btnCopyBibleSlide.title = '¡Versículo copiado!';
        copyBibleTimer = setTimeout(() => {
            btnCopyBibleSlide.innerHTML = '<i class="bi bi-clipboard"></i>';
            btnCopyBibleSlide.title = 'Copiar versículo actual';
        }, 1600);
    });

    bgColorPicker?.addEventListener('input', (e) => {
        currentBgColor = e.target.value;
        applyColors();
        saveColorPrefs();
    });

    textColorPicker?.addEventListener('input', (e) => {
        currentTextColor = e.target.value;
        applyColors();
        saveColorPrefs();
    });

    accentColorPicker?.addEventListener('input', (e) => {
        currentAccentColor = e.target.value;
        applyColors();
        saveColorPrefs();
    });

    fontFamilySelect?.addEventListener('change', (e) => {
        const nextFont = e.target.value;
        currentFontFamily = FONT_FAMILIES[nextFont] ? nextFont : 'system';
        saveColorPrefs();
        applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
    });

    document.querySelectorAll('.hm-color-dot').forEach(dot => {
        dot.addEventListener('click', () => {
            currentBgColor     = dot.dataset.bg || currentBgColor;
            currentTextColor   = dot.dataset.text || currentTextColor;
            currentAccentColor = dot.dataset.accent || defaultAccentForBg(currentBgColor);
            applyColors();
            saveColorPrefs();
        });
    });

    document.getElementById('btnResetStyle')?.addEventListener('click', () => {
        try {
            localStorage.removeItem(COLOR_STORAGE_KEY);
            localStorage.removeItem(BIBLE_FONT_KEY);
        } catch {}
        currentBgColor     = defaultConfig.bg_color || '#0f172a';
        currentTextColor   = defaultConfig.text_color || '#f8fafc';
        currentAccentColor = defaultAccentForBg(currentBgColor);
        currentFontFamily  = 'system';
        bibleFontSize      = Number(defaultConfig.bible_font_size) || 52;
        applyColors();
        applyVerseFontSize();
    });

    document.getElementById('btnFullscreen')?.addEventListener('click', () => {
        if (!document.fullscreenElement) {
            stageContainer.requestFullscreen().catch(() => {});
        } else {
            document.exitFullscreen();
        }
    });

    document.addEventListener('fullscreenchange', () => {
        const isFs = Boolean(document.fullscreenElement);
        if (iconFullscreen) {
            iconFullscreen.className = isFs ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        }
        requestAnimationFrame(applyVerseFontSize);
    });

    // Teclado: Izquierda/Derecha cambian versículo siempre (Vista Simple y Presentación); Arriba/Abajo mueven scroll en Presentación o en visor externo abierto; F pantalla completa local
    document.addEventListener('keydown', (e) => {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
        const isPresentation = currentViewMode === 'presentation';
        const externalOpen   = isExternalProjectorOpen();

        if (e.key === 'ArrowRight' || ((isPresentation || externalOpen) && (e.key === 'PageDown' || e.key === ' '))) {
            e.preventDefault();
            nextSlide();
        } else if (e.key === 'ArrowLeft' || ((isPresentation || externalOpen) && e.key === 'PageUp')) {
            e.preventDefault();
            prevSlide();
        } else if (e.key === 'ArrowDown' && (isPresentation || isBibleLiveOnExternal())) {
            e.preventDefault();
            scrollStageBy(1);
        } else if (e.key === 'ArrowUp' && (isPresentation || isBibleLiveOnExternal())) {
            e.preventDefault();
            scrollStageBy(-1);
        } else if (e.key.toLowerCase() === 'f' && isPresentation) {
            e.preventDefault();
            document.getElementById('btnFullscreen')?.click();
        }
    });

    // Navegación por gestos táctiles (deslizar izquierda/derecha entre versículos en móvil)
    let touchStartX = 0;
    let touchStartY = 0;
    stageContainer?.addEventListener('touchstart', (e) => {
        if (e.touches.length !== 1) return;
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
    }, { passive: true });
    stageContainer?.addEventListener('touchend', (e) => {
        if (e.changedTouches.length !== 1) return;
        const dx = e.changedTouches[0].clientX - touchStartX;
        const dy = e.changedTouches[0].clientY - touchStartY;
        if (Math.abs(dx) >= 45 && Math.abs(dx) > Math.abs(dy) * 1.3) {
            if (dx < 0) nextSlide();
            else prevSlide();
        }
    }, { passive: true });

    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => applyVerseFontSize());
        ro.observe(stageContainer);
    } else {
        window.addEventListener('resize', () => applyVerseFontSize());
    }

    // Alternar entre Vista Simple (por defecto en móvil) y Modo Presentación (por defecto en desktop)
    // Cambiar de modo nunca altera ni detiene lo que se está proyectando en la pantalla externa
    const BIBLE_SIMPLE_FONT_KEY  = 'himnario_bible_simple_font_size';
    const bibleSimpleSection     = document.getElementById('bibleSimpleViewSection');
    const bibleProjectorSection  = document.getElementById('bibleProjectorViewSection');
    const bibleSimpleTitle       = document.getElementById('bibleSimpleTitle');
    const bibleSimpleBody        = document.getElementById('bibleSimpleBody');
    const btnBibleModeSimple     = document.getElementById('btnBibleModeSimple');
    const btnBibleModePres       = document.getElementById('btnBibleModePresentation');
    const isMobileDefault        = Boolean(window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches);
    let currentViewMode          = isMobileDefault ? 'simple' : 'presentation';

    let bibleSimpleFontRem = 1.06;
    try {
        const savedSimple = Number(localStorage.getItem(BIBLE_SIMPLE_FONT_KEY) || 0);
        if (savedSimple >= 0.85 && savedSimple <= 1.8) bibleSimpleFontRem = savedSimple;
    } catch {}

    function applyBibleSimpleFontSize() {
        if (bibleSimpleBody) {
            bibleSimpleBody.style.setProperty('--hm-simple-font-size', `${bibleSimpleFontRem.toFixed(2)}rem`);
        }
    }

    function scrollActiveSimpleVerseIntoView() {
        const activeEl = bibleSimpleBody?.querySelector('.hm-bible-simple-verse.is-active');
        if (activeEl) {
            requestAnimationFrame(() => activeEl.scrollIntoView({ behavior: 'smooth', block: 'center' }));
        }
    }

    function renderSimpleView() {
        if (!bibleSimpleBody || !bibleSimpleTitle) return;
        const inst = getActiveInstance();
        if (!inst || !inst.verses.length) {
            bibleSimpleTitle.innerHTML = '<i class="bi bi-file-text me-1 text-primary"></i>Biblia';
            bibleSimpleBody.innerHTML = `
                <div class="text-center text-muted small py-4">
                    Elige un libro, capítulo y versículo arriba y presiona <strong>Agregar</strong> para leer el capítulo aquí.
                </div>`;
            return;
        }

        bibleSimpleTitle.innerHTML = `<i class="bi bi-file-text me-1 text-primary"></i>${escapeHtml(inst.book_name)} ${inst.chapter} · ${escapeHtml(inst.bible_code.toUpperCase())}`;
        bibleSimpleBody.innerHTML = '';

        inst.verses.forEach((v, idx) => {
            if (v.title) {
                const sec = document.createElement('div');
                sec.className = 'hm-simple-section mt-3';
                sec.textContent = v.title;
                bibleSimpleBody.appendChild(sec);
            }

            const row = document.createElement('div');
            row.className = `hm-bible-simple-verse${idx === inst.currentVerseIndex ? ' is-active' : ''}`;
            row.dataset.verseIdx = String(idx);
            row.innerHTML = `
                <div class="hm-bible-simple-verse-text">
                    <span class="hm-simple-slash me-2">${escapeHtml(v.number)}</span>${sanitizeVerseHtml(v.content)}
                </div>
                <button type="button" class="hm-bible-simple-copy-btn" title="Copiar versículo" aria-label="Copiar versículo ${escapeHtml(v.number)}">
                    <i class="bi bi-clipboard"></i>
                </button>
            `;

            row.addEventListener('click', (e) => {
                if (e.target.closest('.hm-bible-simple-copy-btn')) return;
                inst.currentVerseIndex = idx;
                saveInstancesState();
                renderInstancesBar();
                updateStage(isExternalProjectorOpen());
                syncSelectorsToInstance(inst);
            });

            const copyBtn = row.querySelector('.hm-bible-simple-copy-btn');
            copyBtn?.addEventListener('click', async (e) => {
                e.stopPropagation();
                const header = `${inst.book_name} ${inst.chapter}:${v.number} (${inst.bible_code.toUpperCase()})`;
                const body = stripHtml(v.content);
                const text = v.title ? `${header}\n${v.title}\n${body}` : `${header}\n${body}`;
                const copied = await copyToClipboard(text);
                if (!copied) return;
                copyBtn.innerHTML = '<i class="bi bi-check2 text-success"></i>';
                copyBtn.title = '¡Copiado!';
                setTimeout(() => {
                    copyBtn.innerHTML = '<i class="bi bi-clipboard"></i>';
                    copyBtn.title = 'Copiar versículo';
                }, 1500);
            });

            bibleSimpleBody.appendChild(row);
        });
    }

    function setBibleViewMode(mode) {
        currentViewMode = mode === 'simple' ? 'simple' : 'presentation';
        const isSimple  = currentViewMode === 'simple';

        bibleSimpleSection?.classList.toggle('d-none', !isSimple);
        bibleProjectorSection?.classList.toggle('d-none', isSimple);

        if (btnBibleModeSimple) {
            btnBibleModeSimple.classList.toggle('btn-primary', isSimple);
            btnBibleModeSimple.classList.toggle('btn-outline-primary', !isSimple);
            btnBibleModeSimple.setAttribute('aria-pressed', isSimple ? 'true' : 'false');
        }
        if (btnBibleModePres) {
            btnBibleModePres.classList.toggle('btn-primary', !isSimple);
            btnBibleModePres.classList.toggle('btn-outline-primary', isSimple);
            btnBibleModePres.setAttribute('aria-pressed', !isSimple ? 'true' : 'false');
        }

        if (!isSimple) {
            requestAnimationFrame(applyVerseFontSize);
        }
    }

    btnBibleModeSimple?.addEventListener('click', () => setBibleViewMode('simple'));
    btnBibleModePres?.addEventListener('click', () => setBibleViewMode('presentation'));

    document.getElementById('btnBibleSimpleFontDown')?.addEventListener('click', () => {
        bibleSimpleFontRem = Math.max(0.85, Number((bibleSimpleFontRem - 0.1).toFixed(2)));
        try { localStorage.setItem(BIBLE_SIMPLE_FONT_KEY, String(bibleSimpleFontRem)); } catch {}
        applyBibleSimpleFontSize();
    });
    document.getElementById('btnBibleSimpleFontUp')?.addEventListener('click', () => {
        bibleSimpleFontRem = Math.min(1.8, Number((bibleSimpleFontRem + 0.1).toFixed(2)));
        try { localStorage.setItem(BIBLE_SIMPLE_FONT_KEY, String(bibleSimpleFontRem)); } catch {}
        applyBibleSimpleFontSize();
    });

    window.addEventListener('beforeunload', clearExternalScreenIfBibleLive);
    window.addEventListener('pagehide', clearExternalScreenIfBibleLive);

    loadInstancesState();
    applyBibleSimpleFontSize();
    applyColors(false);
    renderInstancesBar();
    renderChapterSlides();
    setBibleViewMode(currentViewMode);

    const restored = getActiveInstance();
    if (restored) {
        updateStage(false);
        syncSelectorsToInstance(restored);
    } else {
        renderSimpleView();
        if (bibleSelect?.value) {
            loadBooks(bibleSelect.value, true);
        }
    }
})();
</script>
<?php endif; ?>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

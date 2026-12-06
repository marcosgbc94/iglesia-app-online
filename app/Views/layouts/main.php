<?php
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl    = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$fullName   = trim(($user['nombres'] ?? '') . ' ' . ($user['paterno'] ?? '')) ?: ($user['usuario'] ?? 'Usuario');
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($baseUrl !== '' && str_starts_with($currentUri, $baseUrl)) {
    $currentUri = substr($currentUri, strlen($baseUrl)) ?: '/';
}
$isNavActive = static fn(string $prefix): bool => $currentUri === $prefix || str_starts_with($currentUri, $prefix . '/');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <script>
        (() => {
            const key = 'himnario_theme';
            let pref = 'system';
            try { pref = localStorage.getItem(key) || 'system'; } catch {}
            if (!['light', 'dark', 'system'].includes(pref)) pref = 'system';
            const resolved = pref === 'system'
                ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                : pref;
            document.documentElement.setAttribute('data-bs-theme', resolved);
            document.documentElement.dataset.themeMode = pref;
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php $cssVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/css/app.css') ?: '1'; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/app.css?v=' . $cssVersion, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="min-vh-100 d-flex flex-column">

<nav class="navbar navbar-expand-xl hm-navbar sticky-top mb-4">
    <div class="container">
        <a class="navbar-brand flex-shrink-0" href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>">
            <span class="hm-brand-icon">
                <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="22" height="22" style="object-fit: contain;">
            </span>
            <span>Himnario</span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Abrir menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto gap-1 my-2 my-xl-0">
                <li class="nav-item">
                    <a class="nav-link <?= $isNavActive('/songs') ? 'active' : '' ?>"
                       href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>"
                       <?= $isNavActive('/biblia') ? 'target="himnario_canciones_tab"' : '' ?>>
                        <i class="bi bi-music-note-list me-1"></i>Canciones
                    </a>
                </li>

                <?php if (\App\Core\Auth::hasRole(['Administrador', 'Editor'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/authors') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/authors', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-mic me-1"></i>Autores / Intérpretes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/tags') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/tags', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-hash me-1"></i>Tags
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (\App\Core\Auth::hasRole(['Administrador'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/song-types') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/song-types', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-tags me-1"></i>Tipos
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (\App\Core\Auth::hasRole(['Administrador', 'Editor'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= ($isNavActive('/estadisticas') || $isNavActive('/backup')) ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/estadisticas', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-bar-chart-line me-1"></i>Estadísticas
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-column flex-xl-row align-items-stretch align-items-xl-center gap-2 pt-2 pt-xl-0 mt-2 mt-xl-0 flex-shrink-0">
                <div class="d-flex align-items-center gap-2">
                    <div class="dropdown flex-grow-1 flex-xl-grow-0">
                        <button type="button" id="hmThemeDropdownBtn"
                                class="btn btn-outline-secondary btn-sm w-100 d-inline-flex align-items-center justify-content-center gap-1 hm-theme-btn"
                                data-bs-toggle="dropdown" aria-expanded="false"
                                title="Cambiar tema (Claro / Oscuro / Sistema)" aria-label="Cambiar tema">
                            <i id="hmThemeIcon" class="bi bi-circle-half"></i>
                            <span class="d-xl-none small" id="hmThemeLabel">Tema: Sistema</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="hmThemeDropdownBtn">
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-3 hm-theme-option" data-theme-value="light">
                                    <span><i class="bi bi-sun-fill me-2 text-warning"></i>Claro</span>
                                    <i class="bi bi-check2 hm-theme-check d-none"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-3 hm-theme-option" data-theme-value="dark">
                                    <span><i class="bi bi-moon-stars-fill me-2 text-primary"></i>Oscuro</span>
                                    <i class="bi bi-check2 hm-theme-check d-none"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-3 hm-theme-option" data-theme-value="system">
                                    <span><i class="bi bi-circle-half me-2 text-secondary"></i>Sistema</span>
                                    <i class="bi bi-check2 hm-theme-check d-none"></i>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <a href="<?= htmlspecialchars($baseUrl . '/biblia', ENT_QUOTES, 'UTF-8') ?>"
                       <?= !$isNavActive('/biblia') ? 'target="himnario_biblia_tab"' : '' ?>
                       class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center flex-shrink-0 hm-theme-btn <?= $isNavActive('/biblia') ? 'active' : '' ?>"
                       title="Biblia" aria-label="Biblia">
                        <img src="<?= htmlspecialchars($baseUrl . '/bible-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Biblia" width="18" height="18" style="object-fit: contain;">
                    </a>

                    <?php if (\App\Core\Auth::hasRole(['Administrador'])): ?>
                        <a href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>"
                           class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center flex-shrink-0 hm-theme-btn <?= ($isNavActive('/configuraciones') || $isNavActive('/users')) ? 'active' : '' ?>"
                           title="Configuraciones" aria-label="Configuraciones">
                            <i class="bi bi-gear"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <a href="<?= htmlspecialchars($baseUrl . '/profile', ENT_QUOTES, 'UTF-8') ?>"
                   class="hm-user-pill text-decoration-none justify-content-center justify-content-xl-start"
                   title="Ir a Mi Cuenta">
                    <i class="bi bi-person-circle text-primary fs-5 flex-shrink-0"></i>
                    <span class="hm-user-meta">
                        <span class="hm-user-name"><?= htmlspecialchars($fullName ?? ($user['usuario'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="hm-user-role-badge"><?= htmlspecialchars($user['rol_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                </a>

                <form action="<?= htmlspecialchars($baseUrl . '/logout', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100 text-nowrap" title="Cerrar sesión">
                        <i class="bi bi-box-arrow-right me-1"></i>Salir
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>

<main class="container pb-5 flex-grow-1">
    <?= $content ?? '' ?>
</main>

<footer class="hm-footer mt-auto">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
            <div>
                <div class="small fw-semibold">
                    <i class="bi bi-music-note-beamed me-1 text-primary"></i>Himnario &middot; Desarrollado por <strong>Marcos Bustos Castillo</strong>
                </div>
                <div class="small text-muted mt-1">
                    &copy; <?= date('Y') ?> Todos los derechos reservados.
                </div>
            </div>
            <button type="button" id="hmFooterScrollTop" class="btn btn-outline-secondary btn-sm text-nowrap" title="Subir al inicio">
                <i class="bi bi-arrow-up me-1"></i>Subir
            </button>
        </div>
        <p class="hm-footer-disclaimer small text-muted mb-0 mt-3 pt-3">
            <i class="bi bi-info-circle me-1"></i>Las letras de canciones y textos bíblicos disponibles en esta plataforma son únicamente para uso ministerial, educativo y de adoración congregacional, <strong>no para uso comercial</strong>. Los derechos de autor pertenecen a sus respectivos autores, compositores y editoriales.
        </p>
    </div>
</footer>

<!-- Reproductor inferior Dark (estilo Tidal): estado en vivo de la Pantalla Externa -->
<div id="hmLiveDock" class="hm-live-dock d-none" role="region" aria-label="Control de pantalla externa en vivo">
    <div class="container py-2">
        <div class="d-flex align-items-center justify-content-between gap-2 gap-md-3">
            <!-- Info de lo que se está proyectando -->
            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                <span class="hm-live-dot" title="En pantalla externa"></span>
                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2">
                        <span id="hmDockSourceBadge" class="badge rounded-pill text-bg-success" style="font-size: 0.65rem;">EN VIVO</span>
                        <span id="hmDockTitle" class="fw-semibold small text-truncate"></span>
                    </div>
                    <div id="hmDockSubtitle" class="text-secondary text-truncate" style="font-size: 0.74rem;"></div>
                </div>
            </div>

            <!-- Controles centrales tipo reproductor -->
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <button type="button" id="hmDockPrev" class="hm-dock-btn" title="Diapositiva anterior en pantalla externa" aria-label="Anterior">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <span id="hmDockCounter" class="small font-monospace text-light opacity-75 d-none d-sm-inline" style="min-width: 46px; text-align: center;"></span>
                <button type="button" id="hmDockNext" class="hm-dock-btn" title="Siguiente diapositiva en pantalla externa" aria-label="Siguiente">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>

            <!-- Acciones derechas -->
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <button type="button" id="hmDockClear" class="hm-dock-btn" title="Mostrar salvapantallas en pantalla externa" aria-label="Salvapantallas">
                    <i class="bi bi-image"></i>
                </button>
                <a id="hmDockGoSource" href="#" class="hm-dock-btn text-decoration-none d-none d-md-inline-flex" title="Ir al visor origen">
                    <i class="bi bi-box-arrow-up-right"></i>
                </a>
                <button type="button" id="hmDockOpenExternal" class="hm-dock-btn hm-dock-btn-live" title="Abrir o enfocar Pantalla Externa" aria-label="Pantalla Externa">
                    <i class="bi bi-display"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const IS_BIBLE_PAGE      = <?= json_encode($isNavActive('/biblia')) ?>;
    if (!window.name || window.name === 'himnario_canciones_tab' || window.name === 'himnario_biblia_tab') {
        window.name = IS_BIBLE_PAGE ? 'himnario_biblia_tab' : 'himnario_canciones_tab';
    }

    const CHANNEL_NAME       = 'himnario_proyector_sync';
    const LIVE_STATE_KEY     = 'himnario_projector_live_state';
    const SLIDES_LIST_KEY    = 'himnario_projector_slides_list';
    const PROJECTOR_OPEN_KEY = 'himnario_projector_open';
    const PROJECTOR_URL      = <?= json_encode($baseUrl . '/proyector', JSON_UNESCAPED_SLASHES) ?>;

    const dock        = document.getElementById('hmLiveDock');
    const badgeEl     = document.getElementById('hmDockSourceBadge');
    const titleEl     = document.getElementById('hmDockTitle');
    const subtitleEl  = document.getElementById('hmDockSubtitle');
    const counterEl   = document.getElementById('hmDockCounter');
    const btnPrev     = document.getElementById('hmDockPrev');
    const btnNext     = document.getElementById('hmDockNext');
    const btnClear    = document.getElementById('hmDockClear');
    const linkSource  = document.getElementById('hmDockGoSource');
    const btnExternal = document.getElementById('hmDockOpenExternal');

    if (!dock) return;

    const dockChannel = (typeof BroadcastChannel !== 'undefined')
        ? new BroadcastChannel(CHANNEL_NAME)
        : null;

    let currentLivePayload = null;
    let projectorIsOpen    = false;

    function checkProjectorStorage() {
        try {
            const ts = Number(localStorage.getItem(PROJECTOR_OPEN_KEY) || 0);
            return ts > 0 && (Date.now() - ts) < 65000;
        } catch {
            return false;
        }
    }

    function hideDock() {
        dock.classList.add('d-none');
        document.body.classList.remove('has-live-dock');
    }

    function renderDock(payload) {
        if (payload !== undefined) {
            currentLivePayload = payload;
        }
        if (!projectorIsOpen) {
            hideDock();
            return;
        }

        // Pantalla externa abierta pero sin diapositiva activa: mostrar estado Salvapantallas
        if (!currentLivePayload || currentLivePayload.type !== 'SLIDE_STATE' || !currentLivePayload.slide) {
            badgeEl.textContent    = 'SALVAPANTALLAS';
            badgeEl.className      = 'badge rounded-pill text-bg-secondary';
            titleEl.textContent    = 'Pantalla en espera';
            subtitleEl.textContent = 'Mostrando imagen de salvapantallas';
            counterEl.textContent  = '';
            btnPrev.disabled = true;
            btnNext.disabled = true;
            if (btnClear) btnClear.classList.add('d-none');
            if (linkSource) {
                linkSource.classList.add('d-none');
                linkSource.classList.remove('d-md-inline-flex');
            }
            dock.classList.remove('d-none');
            document.body.classList.add('has-live-dock');
            return;
        }

        const source  = currentLivePayload.source || (currentLivePayload.slide.kind === 'verse' ? 'bible' : 'song');
        const meta    = currentLivePayload.meta || {};
        const slide   = currentLivePayload.slide;
        const isBible = source === 'bible';

        badgeEl.textContent = isBible ? 'BIBLIA EN VIVO' : 'CANCIÓN EN VIVO';
        badgeEl.className   = 'badge rounded-pill text-bg-success';

        const displayTitle = meta.title
            || slide.referencia
            || slide.titulo
            || 'Proyectando';
        const displaySub = meta.subtitle
            || (slide.seccion ? slide.seccion : (slide.subtitulo || ''));

        titleEl.textContent    = displayTitle;
        subtitleEl.textContent = displaySub;

        if (meta.current && meta.total) {
            counterEl.textContent = `${meta.current} / ${meta.total}`;
            btnPrev.disabled = !meta.can_prev;
            btnNext.disabled = !meta.can_next;
        } else {
            counterEl.textContent = '';
            btnPrev.disabled = true;
            btnNext.disabled = true;
        }

        if (btnClear) btnClear.classList.remove('d-none');
        if (linkSource) {
            let isAlreadyOnSource = false;
            if (meta.url) {
                try {
                    const targetPath  = new URL(meta.url, window.location.origin).pathname.replace(/\/+$/, '');
                    const currentPath = window.location.pathname.replace(/\/+$/, '');
                    isAlreadyOnSource = targetPath === currentPath;
                } catch {}
            }
            if (meta.url && !isAlreadyOnSource) {
                linkSource.href = meta.url;
                const targetTab = isBible ? 'himnario_biblia_tab' : 'himnario_canciones_tab';
                if (window.name === targetTab) {
                    linkSource.removeAttribute('target');
                } else {
                    linkSource.target = targetTab;
                }
                linkSource.classList.remove('d-none');
                linkSource.classList.add('d-md-inline-flex');
            } else {
                linkSource.classList.add('d-none');
                linkSource.classList.remove('d-md-inline-flex');
            }
        }

        dock.classList.remove('d-none');
        document.body.classList.add('has-live-dock');
    }

    function clearToScreensaver() {
        currentLivePayload = null;
        try { localStorage.removeItem(LIVE_STATE_KEY); } catch {}
        try { dockChannel?.postMessage({ type: 'CLEAR_SCREEN', timestamp: Date.now() }); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:clear-screen'));
        renderDock(null);
    }

    // Avanza o retrocede directamente desde el estado vivo compartido (funciona desde cualquier página)
    function stepLiveSlide(delta) {
        let payload = currentLivePayload;
        try {
            const raw = localStorage.getItem(LIVE_STATE_KEY);
            if (raw) payload = JSON.parse(raw);
        } catch {}

        if (!payload || typeof payload.current_index !== 'number') {
            return;
        }

        let slidesList = Array.isArray(payload.slides_list) ? payload.slides_list : null;
        if (!slidesList) {
            try {
                const storedList = JSON.parse(localStorage.getItem(SLIDES_LIST_KEY) || 'null');
                if (storedList && storedList.uid_prefix === payload.uid_prefix && Array.isArray(storedList.slides_list)) {
                    slidesList = storedList.slides_list;
                }
            } catch {}
        }
        if (!slidesList) return;

        const total   = slidesList.length;
        const nextIdx = payload.current_index + delta;
        if (nextIdx < 0 || nextIdx >= total) return;

        const nextSlide = slidesList[nextIdx];
        const isBible   = payload.source === 'bible';
        const nextUid   = isBible
            ? `${payload.uid_prefix || 'bible'}:${nextIdx}`
            : `${payload.uid_prefix || 'song'}:${nextIdx}`;

        let nextTitle = payload.meta?.title || '';
        let nextSub   = '';

        if (isBible) {
            nextTitle = nextSlide.referencia || nextTitle;
            nextSub   = `${nextSlide.version || ''}${nextSlide.subtitulo ? ' · ' + nextSlide.subtitulo : ''}`;
        } else {
            nextTitle = nextSlide.titulo || nextTitle;
            nextSub   = nextSlide.kind === 'intro'
                ? 'Portada inicial'
                : (nextSlide.kind === 'outro' ? 'Fin' : ((nextSlide.seccion || '').trim() || `Diapositiva ${nextIdx + 1}`));
        }

        const updated = {
            ...payload,
            timestamp: Date.now(),
            from_dock: true,
            current_index: nextIdx,
            slide_uid: nextUid,
            slide: nextSlide,
            meta: {
                ...(payload.meta || {}),
                title: nextTitle,
                subtitle: nextSub,
                current: nextIdx + 1,
                total: total,
                can_prev: nextIdx > 0,
                can_next: nextIdx < total - 1,
            },
        };

        currentLivePayload = updated;
        try { localStorage.setItem(LIVE_STATE_KEY, JSON.stringify(updated)); } catch {}
        try { dockChannel?.postMessage(updated); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:live-state', { detail: updated }));
        renderDock(updated);
    }

    btnPrev?.addEventListener('click', () => stepLiveSlide(-1));
    btnNext?.addEventListener('click', () => stepLiveSlide(1));
    btnClear?.addEventListener('click', clearToScreensaver);
    btnExternal?.addEventListener('click', () => {
        window.open(PROJECTOR_URL, 'himnario_proyector_externo', 'width=1280,height=720,menubar=no,toolbar=no,location=no,status=no');
    });

    if (dockChannel) {
        dockChannel.onmessage = (event) => {
            if (!event.data) return;
            if (event.data.type === 'PROJECTOR_STATUS') {
                projectorIsOpen = Boolean(event.data.open);
                window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: projectorIsOpen } }));
                renderDock(currentLivePayload);
            } else if (event.data.type === 'SLIDE_STATE') {
                projectorIsOpen = projectorIsOpen || checkProjectorStorage();
                renderDock(event.data);
            } else if (event.data.type === 'CLEAR_SCREEN') {
                renderDock(null);
            }
        };
    }

    window.addEventListener('storage', (event) => {
        if (event.key === PROJECTOR_OPEN_KEY) {
            projectorIsOpen = checkProjectorStorage();
            window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: projectorIsOpen } }));
            renderDock(currentLivePayload);
        } else if (event.key === LIVE_STATE_KEY) {
            projectorIsOpen = checkProjectorStorage();
            if (!event.newValue) {
                renderDock(null);
                return;
            }
            try {
                renderDock(JSON.parse(event.newValue));
            } catch {
                renderDock(null);
            }
        }
    });

    window.addEventListener('himnario:live-state', (event) => {
        if (event.detail) {
            projectorIsOpen = projectorIsOpen || checkProjectorStorage();
            renderDock(event.detail);
        }
    });

    window.addEventListener('himnario:clear-screen', () => {
        renderDock(null);
    });

    // Estado inicial: solo mostrar el dock si la pantalla externa realmente está abierta
    projectorIsOpen = checkProjectorStorage();
    try {
        const saved = localStorage.getItem(LIVE_STATE_KEY);
        if (saved) currentLivePayload = JSON.parse(saved);
    } catch {}
    renderDock(currentLivePayload);

    try { dockChannel?.postMessage({ type: 'PING_PROJECTOR' }); } catch {}
})();
</script>

<script>
(() => {
    const THEME_KEY  = 'himnario_theme';
    const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    const iconEl     = document.getElementById('hmThemeIcon');
    const labelEl    = document.getElementById('hmThemeLabel');
    const options    = document.querySelectorAll('.hm-theme-option');

    const META = {
        light:  { icon: 'bi-sun-fill',        label: 'Tema: Claro' },
        dark:   { icon: 'bi-moon-stars-fill', label: 'Tema: Oscuro' },
        system: { icon: 'bi-circle-half',     label: 'Tema: Sistema' },
    };

    function getSavedMode() {
        try {
            const val = localStorage.getItem(THEME_KEY);
            if (val === 'light' || val === 'dark' || val === 'system') return val;
        } catch {}
        return 'system';
    }

    function applyTheme(mode, persist = false) {
        const safeMode = (mode === 'light' || mode === 'dark' || mode === 'system') ? mode : 'system';
        if (persist) {
            try { localStorage.setItem(THEME_KEY, safeMode); } catch {}
        }

        const resolved = safeMode === 'system'
            ? (mediaQuery && mediaQuery.matches ? 'dark' : 'light')
            : safeMode;

        document.documentElement.setAttribute('data-bs-theme', resolved);
        document.documentElement.dataset.themeMode = safeMode;

        const info = META[safeMode] || META.system;
        if (iconEl) iconEl.className = `bi ${info.icon}`;
        if (labelEl) labelEl.textContent = info.label;

        options.forEach(btn => {
            const isActive = btn.dataset.themeValue === safeMode;
            btn.classList.toggle('active', isActive);
            btn.querySelector('.hm-theme-check')?.classList.toggle('d-none', !isActive);
        });
    }

    options.forEach(btn => {
        btn.addEventListener('click', () => {
            applyTheme(btn.dataset.themeValue || 'system', true);
        });
    });

    if (mediaQuery && mediaQuery.addEventListener) {
        mediaQuery.addEventListener('change', () => {
            if (getSavedMode() === 'system') {
                applyTheme('system', false);
            }
        });
    }

    window.addEventListener('storage', (event) => {
        if (event.key === THEME_KEY) {
            applyTheme(getSavedMode(), false);
        }
    });

    applyTheme(getSavedMode(), false);

    document.getElementById('hmFooterScrollTop')?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
})();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php $cssVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/css/app.css') ?: '1'; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/app.css?v=' . $cssVersion, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light hm-navbar sticky-top mb-4">
    <div class="container">
        <a class="navbar-brand" href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>">
            <span class="hm-brand-icon"><i class="bi bi-music-note-beamed"></i></span>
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
            <ul class="navbar-nav me-auto gap-1 my-2 my-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $isNavActive('/songs') ? 'active' : '' ?>"
                       href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>"
                       <?= $isNavActive('/biblia') ? 'target="himnario_canciones_tab"' : '' ?>>
                        <i class="bi bi-music-note-list me-1"></i>Canciones
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $isNavActive('/biblia') ? 'active' : '' ?>"
                       href="<?= htmlspecialchars($baseUrl . '/biblia', ENT_QUOTES, 'UTF-8') ?>"
                       <?= !$isNavActive('/biblia') ? 'target="himnario_biblia_tab"' : '' ?>>
                        <i class="bi bi-book me-1"></i>Biblia
                    </a>
                </li>

                <?php if (\App\Core\Auth::hasRole(['Administrador', 'Editor'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/authors') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/authors', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-mic me-1"></i>Autores
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/song-types') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/song-types', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-tags me-1"></i>Tipos
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (\App\Core\Auth::hasRole(['Administrador'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= ($isNavActive('/estadisticas') || $isNavActive('/backup')) ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/estadisticas', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-bar-chart-line me-1"></i>Estadísticas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($isNavActive('/configuraciones') || $isNavActive('/users')) ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-gear me-1"></i>Configuraciones
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 pt-2 pt-lg-0 border-top border-lg-0 mt-2 mt-lg-0">
                <span class="hm-user-pill justify-content-center justify-content-lg-start">
                    <i class="bi bi-person-circle text-primary"></i>
                    <span class="text-truncate" style="max-width: 170px;"><?= htmlspecialchars($fullName ?? ($user['usuario'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="badge rounded-pill text-bg-light border text-secondary">
                        <?= htmlspecialchars($user['rol_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </span>

                <div class="d-flex gap-2">
                    <a href="<?= htmlspecialchars($baseUrl . '/profile', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm flex-fill flex-lg-grow-0">
                        <i class="bi bi-person-gear me-1"></i>Mi Cuenta
                    </a>

                    <form action="<?= htmlspecialchars($baseUrl . '/logout', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0 flex-fill flex-lg-grow-0">
                        <?= \App\Core\Csrf::field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-box-arrow-right me-1"></i>Salir
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</nav>

<main class="container pb-5">
    <?= $content ?? '' ?>
</main>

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
    const CHANNEL_NAME       = 'himnario_proyector_sync';
    const LIVE_STATE_KEY     = 'himnario_projector_live_state';
    const PROJECTOR_OPEN_KEY = 'himnario_projector_open';
    const PROJECTOR_URL      = <?= json_encode($baseUrl . '/proyector', JSON_UNESCAPED_SLASHES) ?>;

    const dock        = document.getElementById('hmLiveDock');
    const badgeEl     = document.getElementById('hmDockSourceBadge');
    const titleEl     = document.getElementById('hmDockTitle');
    const subtitleEl  = document.getElementById('hmDockSubtitle');
    const counterEl   = document.getElementById('hmDockCounter');
    const btnPrev     = document.getElementById('hmDockPrev');
    const btnNext     = document.getElementById('hmDockNext');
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
            return ts > 0 && (Date.now() - ts) < 8000;
        } catch {
            return false;
        }
    }

    function hideDock() {
        dock.classList.add('d-none');
        document.body.classList.remove('has-live-dock');
    }

    function renderDock(payload) {
        currentLivePayload = payload || currentLivePayload;
        if (!projectorIsOpen || !currentLivePayload || currentLivePayload.type !== 'SLIDE_STATE' || !currentLivePayload.slide) {
            hideDock();
            return;
        }

        const source  = currentLivePayload.source || (currentLivePayload.slide.kind === 'verse' ? 'bible' : 'song');
        const meta    = currentLivePayload.meta || {};
        const slide   = currentLivePayload.slide;
        const isBible = source === 'bible';

        badgeEl.textContent = isBible ? 'BIBLIA EN VIVO' : 'CANCIÓN EN VIVO';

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

        if (meta.url) {
            linkSource.href   = meta.url;
            linkSource.target = isBible ? 'himnario_biblia_tab' : 'himnario_canciones_tab';
            linkSource.classList.remove('d-none');
        }

        dock.classList.remove('d-none');
        document.body.classList.add('has-live-dock');
    }

    // Avanza o retrocede directamente desde el estado vivo compartido (funciona desde cualquier página)
    function stepLiveSlide(delta) {
        let payload = currentLivePayload;
        try {
            const raw = localStorage.getItem(LIVE_STATE_KEY);
            if (raw) payload = JSON.parse(raw);
        } catch {}

        if (!payload || !Array.isArray(payload.slides_list) || typeof payload.current_index !== 'number') {
            return;
        }

        const total   = payload.slides_list.length;
        const nextIdx = payload.current_index + delta;
        if (nextIdx < 0 || nextIdx >= total) return;

        const nextSlide = payload.slides_list[nextIdx];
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
                : (nextSlide.kind === 'outro' ? 'Fin' : ((nextSlide.seccion || '').trim() || `Diapositiva ${nextSlide.slide}`));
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
            }
        };
    }

    window.addEventListener('storage', (event) => {
        if (event.key === PROJECTOR_OPEN_KEY) {
            projectorIsOpen = checkProjectorStorage();
            window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: projectorIsOpen } }));
            renderDock(currentLivePayload);
        } else if (event.key === LIVE_STATE_KEY && event.newValue) {
            try {
                projectorIsOpen = checkProjectorStorage();
                renderDock(JSON.parse(event.newValue));
            } catch {}
        }
    });

    window.addEventListener('himnario:live-state', (event) => {
        if (event.detail) {
            projectorIsOpen = projectorIsOpen || checkProjectorStorage();
            renderDock(event.detail);
        }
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$config    = $projectorConfig ?? [
    'bg_color'        => '#0f172a',
    'text_color'      => '#f8fafc',
    'accent_color'    => '#fbbf24',
    'font_size'       => 68,
    'bible_font_size' => 52,
];
$bibleDefaultFont = (int) ($config['bible_font_size'] ?? 52);
$availableBibles  = array_values(array_filter($bibles ?? [], static fn(array $b): bool => !empty($b['available'])));
$hasSingleBible   = count($availableBibles) === 1;
$singleBibleCode  = $hasSingleBible ? (string) ($availableBibles[0]['codigo'] ?? '') : '';
$biblesByLanguage = [];
foreach (($bibles ?? []) as $bItem) {
    $langLabel = trim((string) ($bItem['idioma_nombre'] ?? '')) ?: 'Español';
    $biblesByLanguage[$langLabel][] = $bItem;
}

$jsonFlags          = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$configJson         = json_encode($config, $jsonFlags);
$bibleFavoritesJson = json_encode($bibleFavorites ?? [], $jsonFlags);
ob_start();
?>

<div class="hm-page-header flex-nowrap align-items-center">
    <div class="min-w-0">
        <h1 class="hm-page-title"><img src="<?= htmlspecialchars($baseUrl . '/bible-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Biblia" width="26" height="26" class="me-2 align-text-bottom" style="object-fit: contain;">Biblia</h1>
    </div>
    <?php if (!empty($bibles)): ?>
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <button type="button" id="btnOpenBibleFavorites" class="hm-back-btn position-relative" data-bs-toggle="modal" data-bs-target="#bibleFavoritesModal" title="Versículos favoritos" aria-label="Versículos favoritos">
                <i class="bi bi-heart"></i>
                <span id="bibleFavoritesBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger d-none" style="font-size: 0.6rem;">0</span>
            </button>
            <button type="button" id="btnOpenBibleSearch" class="hm-back-btn" data-bs-toggle="modal" data-bs-target="#bibleSearchModal" title="Buscar por versículo o título en la Biblia" data-shortcut-action="bible.search" data-shortcut-label="Buscar por versículo o título en la Biblia" aria-label="Buscar en la Biblia">
                <i class="bi bi-search"></i>
            </button>
        </div>
    <?php endif; ?>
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
                        <?php if (!$hasSingleBible): ?>
                            <option value="">Seleccione Biblia...</option>
                        <?php endif; ?>
                        <?php foreach ($biblesByLanguage as $langLabel => $langBibles): ?>
                            <optgroup label="<?= htmlspecialchars($langLabel, ENT_QUOTES, 'UTF-8') ?>">
                                <?php foreach ($langBibles as $b): ?>
                                    <option value="<?= htmlspecialchars($b['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                            <?= empty($b['available']) ? 'disabled' : '' ?>
                                            <?= ($hasSingleBible && ($b['codigo'] ?? '') === $singleBibleCode) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($b['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        <?= empty($b['available']) ? ' (sin archivo JSON)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="bookSelect" class="form-label small fw-semibold mb-1">Libro</label>
                    <select id="bookSelect" class="form-select form-select-sm">
                        <option value="">Seleccione libro...</option>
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
                    <button type="button" id="btnAddInstance" class="btn btn-primary btn-sm text-nowrap" title="Guardar la lectura actual y preparar una nueva" disabled>
                        <i class="bi bi-plus-lg me-1"></i>Nueva lectura
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- Barra: Abiertos a la izquierda + selector de modo a la derecha (solo íconos en móvil) -->
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <div class="dropdown" id="instancesCard">
            <button type="button" id="btnBibleInstancesDropdown"
                    class="btn btn-primary btn-sm dropdown-toggle d-inline-flex align-items-center gap-1"
                    data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
                    title="Lecturas bíblicas abiertas">
                <i class="bi bi-layers"></i>
                <span>Abiertos</span>
                <span id="bibleInstancesCount" class="badge rounded-pill bg-light text-primary">0</span>
            </button>
            <div class="dropdown-menu dropdown-menu-start shadow-sm p-0 overflow-hidden" style="min-width: 270px; max-width: 340px;">
                <div class="px-3 py-2 border-bottom bg-light bg-opacity-50 d-flex justify-content-between align-items-center gap-2">
                    <span class="small fw-semibold text-muted">
                        Lecturas abiertas <span id="bibleInstancesLimitLabel" class="font-monospace">(0/<?= (int) ($config['bible_max_readings'] ?? 10) ?>)</span>
                    </span>
                    <button type="button" id="btnClearInstances" class="btn btn-link btn-sm text-danger text-decoration-none p-0 d-none" title="Cerrar todas las lecturas">
                        <i class="bi bi-trash me-1"></i>Limpiar
                    </button>
                </div>
                <div id="bibleInstancesBar" class="list-group list-group-flush small" style="max-height: 290px; overflow-y: auto;"></div>
            </div>
        </div>

        <div class="hm-mode-switch" role="group" aria-label="Modo de visualización">
            <button type="button" id="btnBibleModeSimple" class="hm-mode-btn d-inline-flex align-items-center" aria-pressed="false" title="Vista simple (lectura continua del capítulo)" data-shortcut-action="bible.toggle_mode" data-shortcut-label="Vista simple (lectura continua del capítulo)" aria-label="Vista simple">
                <i class="bi bi-file-text"></i><span class="d-none d-sm-inline ms-1">Simple</span><kbd class="hm-kbd-inline d-none d-lg-inline-flex ms-2" data-shortcut-badge></kbd>
            </button>
            <button type="button" id="btnBibleModePresentation" class="hm-mode-btn active d-inline-flex align-items-center" aria-pressed="true" title="Modo presentación (visor de diapositivas)" data-shortcut-action="bible.toggle_mode" data-shortcut-label="Modo presentación (visor de diapositivas)" aria-label="Modo presentación">
                <i class="bi bi-easel"></i><span class="d-none d-sm-inline ms-1">Presentación</span><kbd class="hm-kbd-inline d-none d-lg-inline-flex ms-2" data-shortcut-badge></kbd>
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
                    Elige una Biblia, libro, capítulo y versículo arriba para comenzar la lectura.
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
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="small fw-semibold text-truncate" id="chapterSidebarTitle">
                            <i class="bi bi-collection me-1 text-primary"></i>Capítulo
                        </span>
                        <span class="badge hm-badge-count flex-shrink-0" id="chapterSlideCount">0</span>
                    </div>
                    <button type="button" id="btnLocateCurrentVerse" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round flex-shrink-0" title="Ir al versículo actual" aria-label="Ir al versículo actual" disabled>
                        <i class="bi bi-crosshair"></i>
                    </button>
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
                            <div class="stage-outro-sub">Elige una Biblia, libro, capítulo y versículo arriba para comenzar</div>
                        </div>
                    </div>
                </div>

                <div class="stage-controls hm-stage-controls pt-2">
                    <div class="hm-stage-pill-group hm-stage-nav">
                        <button type="button" id="btnPrev" class="hm-circle-btn" title="Versículo anterior" data-shortcut-action="bible.prev" data-shortcut-label="Versículo anterior" aria-label="Anterior" disabled>
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <button type="button" id="btnRestart" class="hm-circle-btn hm-circle-btn-sm" title="Reiniciar al primer versículo" data-shortcut-action="bible.restart" data-shortcut-label="Reiniciar al primer versículo" aria-label="Reiniciar al primer versículo" disabled>
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </button>
                        <button type="button" id="btnNext" class="hm-circle-btn" title="Siguiente versículo" data-shortcut-action="bible.next" data-shortcut-label="Siguiente versículo" aria-label="Siguiente" disabled>
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>

                    <div class="hm-stage-pill-group hm-stage-actions">
                        <button type="button" id="btnToggleBibleFavorite" class="hm-circle-btn hm-circle-btn-sm" title="Agregar versículo a favoritos" data-shortcut-action="bible.favorite" data-shortcut-label="Agregar versículo a favoritos" aria-label="Agregar versículo a favoritos" disabled>
                            <i class="bi bi-heart"></i>
                        </button>
                        <button type="button" id="btnCopyBibleSlide" class="hm-circle-btn hm-circle-btn-sm" title="Copiar versículo actual" data-shortcut-action="bible.copy" data-shortcut-label="Copiar versículo actual" aria-label="Copiar versículo actual" disabled>
                            <i class="bi bi-clipboard"></i>
                        </button>
                        <button type="button" id="btnOpenProjectorStage" class="hm-circle-btn d-none d-md-inline-flex" title="Abrir pantalla externa sincronizada" data-shortcut-action="bible.external" data-shortcut-label="Abrir pantalla externa sincronizada" aria-label="Pantalla externa">
                            <i class="bi bi-display"></i>
                        </button>
                        <button type="button" id="btnFullscreen" class="hm-circle-btn hm-circle-btn-primary" title="Pantalla completa" data-shortcut-action="bible.fullscreen" data-shortcut-label="Pantalla completa" aria-label="Pantalla completa">
                            <i class="bi bi-arrows-fullscreen" id="iconFullscreen"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Set de controles de apariencia del visor de Biblia (compacto y desplegable) -->
            <div class="card hm-viewer-controls-card">
                <div class="hm-viewer-controls-bar">
                    <button type="button"
                            class="hm-viewer-collapse-toggle"
                            data-bs-toggle="collapse"
                            data-bs-target="#bibleViewerAppearanceCollapse"
                            aria-expanded="false"
                            aria-controls="bibleViewerAppearanceCollapse">
                        <i class="bi bi-sliders2 text-primary"></i>
                        <span>Apariencia y ajustes</span>
                        <i class="bi bi-chevron-down hm-viewer-chevron"></i>
                    </button>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <label for="fontSizeSelect" class="small fw-semibold text-muted mb-0 d-none d-sm-inline">Tamaño</label>
                        <select id="fontSizeSelect" class="form-select form-select-sm hm-viewer-quick-select" title="Elegir tamaño de letra" aria-label="Tamaño de letra">
                            <?php
                            $fontSizeOptions = [20, 24, 28, 32, 36, 40, 44, 48, 52, 56, 60, 64, 68, 72, 76, 80, 88, 96, 108, 120, 132, 140];
                            if (!in_array($bibleDefaultFont, $fontSizeOptions, true)) {
                                $fontSizeOptions[] = $bibleDefaultFont;
                                sort($fontSizeOptions);
                            }
                            foreach ($fontSizeOptions as $fsOpt):
                            ?>
                                <option value="<?= $fsOpt ?>" <?= $fsOpt === $bibleDefaultFont ? 'selected' : '' ?>><?= $fsOpt ?>px</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="collapse" id="bibleViewerAppearanceCollapse">
                    <div class="hm-viewer-controls-body">
                        <div class="hm-viewer-ctrl-grid">
                            <!-- Grupo 1: Colores -->
                            <div class="hm-viewer-ctrl-group">
                                <div class="hm-viewer-ctrl-label">Colores</div>
                                <div class="hm-viewer-swatches">
                                    <label class="hm-viewer-swatch" for="bgColorPicker">
                                        <input type="color" id="bgColorPicker" class="form-control form-control-color form-control-sm"
                                               value="<?= htmlspecialchars($config['bg_color'], ENT_QUOTES, 'UTF-8') ?>"
                                               title="Elegir color de fondo">
                                        <span>Fondo</span>
                                    </label>
                                    <label class="hm-viewer-swatch" for="textColorPicker">
                                        <input type="color" id="textColorPicker" class="form-control form-control-color form-control-sm"
                                               value="<?= htmlspecialchars($config['text_color'], ENT_QUOTES, 'UTF-8') ?>"
                                               title="Elegir color de texto">
                                        <span>Texto</span>
                                    </label>
                                    <label class="hm-viewer-swatch" for="accentColorPicker">
                                        <input type="color" id="accentColorPicker" class="form-control form-control-color form-control-sm"
                                               value="<?= htmlspecialchars($config['accent_color'] ?? '#fbbf24', ENT_QUOTES, 'UTF-8') ?>"
                                               title="Elegir color de títulos y referencias">
                                        <span>Títulos</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Grupo 2: Tipografía -->
                            <div class="hm-viewer-ctrl-group">
                                <div class="hm-viewer-ctrl-label">Tipografía</div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <select id="fontFamilySelect" class="form-select form-select-sm flex-grow-1" style="min-width: 135px;" title="Elegir fuente de letra del visor" aria-label="Fuente de letra">
                                        <option value="system">Sistema</option>
                                        <option value="montserrat">Montserrat</option>
                                        <option value="jakarta">Plus Jakarta Sans</option>
                                        <option value="lato">Lato</option>
                                        <option value="lora">Lora (Serif)</option>
                                        <option value="outfit">Outfit</option>
                                        <option value="dancing">Dancing Script</option>
                                        <option value="changa">Changa One</option>
                                    </select>
                                    <div class="form-check form-switch mb-0 flex-shrink-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="textBoldSwitch" checked>
                                        <label class="form-check-label small fw-semibold text-muted" for="textBoldSwitch">Negrita</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Grupo 3: Efectos -->
                            <div class="hm-viewer-ctrl-group">
                                <div class="hm-viewer-ctrl-label">Efectos</div>
                                <div class="d-flex flex-column gap-2">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="textShadowSwitch">
                                            <label class="form-check-label small fw-semibold text-muted" for="textShadowSwitch">Sombra</label>
                                        </div>
                                        <input type="color" id="textShadowColorPicker" class="form-control form-control-color form-control-sm"
                                               value="#000000"
                                               title="Elegir color de sombra del texto" aria-label="Color de sombra">
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="textStrokeSwitch">
                                            <label class="form-check-label small fw-semibold text-muted" for="textStrokeSwitch">Borde</label>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <input type="color" id="textStrokeColorPicker" class="form-control form-control-color form-control-sm"
                                                   value="#000000"
                                                   title="Elegir color del borde de la letra" aria-label="Color de borde">
                                            <select id="textStrokeWidthSelect" class="form-select form-select-sm" style="width: auto;" title="Grosor del borde de la letra" aria-label="Grosor de borde">
                                                <option value="1">1px</option>
                                                <option value="2" selected>2px</option>
                                                <option value="3">3px</option>
                                                <option value="4">4px</option>
                                                <option value="5">5px</option>
                                                <option value="6">6px</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="hm-viewer-ctrl-footer justify-content-between">
                            <div class="d-flex align-items-center gap-2" title="Cómo mostrar versículos largos que exceden la pantalla">
                                <label for="bibleOverflowModeSelect" class="small fw-semibold text-muted mb-0 text-nowrap">Versículos largos</label>
                                <select id="bibleOverflowModeSelect" class="form-select form-select-sm" style="width: auto;" aria-label="Modo para versículos largos">
                                    <option value="paginar">Dividir en diapositivas</option>
                                    <option value="scroll">Scroll sincronizado</option>
                                </select>
                            </div>
                            <button type="button" id="btnResetStyle" class="btn btn-outline-secondary btn-sm" title="Volver a los valores de la base de datos">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="bibleCopyrightNotice" class="small text-muted mt-3 px-1 d-none"></div>

    <!-- Modal de búsqueda por versículo y título en la Biblia -->
    <div class="modal fade" id="bibleSearchModal" tabindex="-1" aria-labelledby="bibleSearchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title h6 fw-bold" id="bibleSearchModalLabel">
                        <i class="bi bi-search me-2 text-primary"></i>Buscar en la Biblia
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="bibleSearchForm" class="row g-2 mb-3">
                        <div class="col-12 col-sm-4">
                            <select id="bibleSearchSelect" class="form-select form-select-sm" aria-label="Biblia donde buscar">
                                <?php foreach ($biblesByLanguage as $langLabel => $langBibles): ?>
                                    <optgroup label="<?= htmlspecialchars($langLabel, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php foreach ($langBibles as $b): ?>
                                            <option value="<?= htmlspecialchars($b['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                                    <?= empty($b['available']) ? 'disabled' : '' ?>>
                                                <?= htmlspecialchars($b['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <input type="search" id="bibleSearchInput" class="form-control form-control-sm"
                                   placeholder="Escribe palabras del versículo o título..." minlength="2" required autocomplete="off">
                        </div>
                        <div class="col-12 col-sm-2 d-grid">
                            <button type="submit" id="btnRunBibleSearch" class="btn btn-primary btn-sm text-nowrap">
                                <i class="bi bi-search me-1"></i>Buscar
                            </button>
                        </div>
                    </form>
                    <div id="bibleSearchStatus" class="small text-muted mb-2 d-none"></div>
                    <div id="bibleSearchResults" class="list-group list-group-flush small border rounded-3 d-none"></div>
                    <div id="bibleSearchPaginationWrap" class="d-none d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3">
                        <span id="bibleSearchPaginationInfo" class="small text-muted"></span>
                        <nav aria-label="Paginación de resultados bíblicos">
                            <ul id="bibleSearchPagination" class="pagination pagination-sm flex-wrap justify-content-center mb-0"></ul>
                        </nav>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de versículos favoritos -->
    <div class="modal fade" id="bibleFavoritesModal" tabindex="-1" aria-labelledby="bibleFavoritesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title h6 fw-bold" id="bibleFavoritesModalLabel">
                        <i class="bi bi-heart-fill me-2 text-danger"></i>Versículos Favoritos
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="input-group input-group-sm mb-3">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="bibleFavoritesFilter" class="form-control" placeholder="Filtrar favoritos por libro, cita o texto..." autocomplete="off">
                    </div>
                    <div id="bibleFavoritesList" class="list-group list-group-flush small border rounded-3"></div>
                    <div id="bibleFavoritesPaginationWrap" class="d-none d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3">
                        <span id="bibleFavoritesPaginationInfo" class="small text-muted"></span>
                        <nav aria-label="Paginación de versículos favoritos">
                            <ul id="bibleFavoritesPagination" class="pagination pagination-sm flex-wrap justify-content-center mb-0"></ul>
                        </nav>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

<script>
(() => {
    const BASE_URL          = <?= json_encode($baseUrl, $jsonFlags) ?>;
    const PROJECTOR_URL     = <?= json_encode($baseUrl . '/proyector', $jsonFlags) ?>;
    const CURRENT_USER_ID    = <?= (int) (\App\Core\Auth::id() ?? 0) ?>;
    const COLOR_STORAGE_KEY  = `himnario_projector_prefs_u${CURRENT_USER_ID}`;
    const BIBLE_FONT_KEY     = `himnario_bible_font_size_u${CURRENT_USER_ID}`;
    const EXT_BIBLE_FONT_KEY = `himnario_external_bible_font_size_u${CURRENT_USER_ID}`;
    const INSTANCES_KEY      = `himnario_bible_instances_u${CURRENT_USER_ID}`;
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
    const HAS_SINGLE_BIBLE         = <?= json_encode($hasSingleBible) ?>;
    const SINGLE_BIBLE_CODE        = <?= json_encode($singleBibleCode, $jsonFlags) ?>;
    const MAX_BIBLE_INSTANCES      = Math.max(1, Math.min(50, Number(defaultConfig.bible_max_readings) || 10));
    const btnBibleInstancesDrop    = document.getElementById('btnBibleInstancesDropdown');
    const bibleInstancesCount      = document.getElementById('bibleInstancesCount');
    const bibleInstancesLimitLabel = document.getElementById('bibleInstancesLimitLabel');
    const bibleInstancesBar        = document.getElementById('bibleInstancesBar');
    const btnClearInstances        = document.getElementById('btnClearInstances');
    const chapterSidebarTitle = document.getElementById('chapterSidebarTitle');
    const chapterSlideCount   = document.getElementById('chapterSlideCount');
    const chapterSlidesList   = document.getElementById('chapterSlidesList');

    const stageContainer      = document.getElementById('stageContainer');
    const stageViewport       = document.getElementById('stageViewport');
    const stageVerseMeta      = document.getElementById('stageVerseMeta');
    const stageCounter        = document.getElementById('stageCounter');
    const stageLyrics          = document.getElementById('stageLyrics');
    const iconFullscreen       = document.getElementById('iconFullscreen');
    const bibleCopyrightNotice = document.getElementById('bibleCopyrightNotice');

    const bibleMetaCache = {};

    function formatBibleVersionTag(code) {
        const raw = String(code || '').trim();
        if (!raw) return '';
        const normalized = raw.toLowerCase().replace(/[^a-z0-9]/g, '');
        if (normalized === 'rv1909' || normalized === 'rvr1909' || normalized === 'rv09' || normalized === 'rvr09') return 'RVR 1909';
        if (normalized === 'rv1960' || normalized === 'rvr1960' || normalized === 'rvr60') return 'RVR 1960';
        if (normalized === 'rvr95' || normalized === 'rv95' || normalized === 'rv1995' || normalized === 'rvr1995') return 'RVR 95';
        if (normalized === 'dhh') return 'DHH';
        if (normalized === 'tla') return 'TLA';
        return raw.toUpperCase();
    }

    function getBibleCopyrightNotice(code) {
        const metaAttr = String(bibleMetaCache[code]?.attribution || '').trim();
        if (metaAttr) return metaAttr;
        const tag = formatBibleVersionTag(code);
        switch (tag) {
            case 'RVR 1909':
                return 'Reina-Valera 1909 — dominio público. Fue realizada por Sociedades Bíblicas Unidas y publicada por primera vez en 1909.';
            case 'RVR 1960':
                return 'Texto bíblico: Reina-Valera 1960 ™ © Sociedades Bíblicas en América Latina, 1960. Derechos renovados 1988, Sociedades Bíblicas Unidas.';
            case 'RVR 95':
                return 'Texto bíblico: Reina-Valera 95® © Sociedades Bíblicas Unidas, 1995.';
            case 'DHH':
                return 'Texto bíblico: Dios habla hoy® – Tercera edición © Sociedades Bíblicas Unidas 1966, 1970, 1979, 1983, 1996.';
            case 'TLA':
                return 'Texto bíblico: Traducción en lenguaje actual™ © Sociedades Bíblicas Unidas, 2002, 2004.';
            default:
                return '';
        }
    }

    function updateBibleCopyrightNotice(code) {
        if (!bibleCopyrightNotice) return;
        const notice = getBibleCopyrightNotice(code);
        bibleCopyrightNotice.textContent = notice;
        bibleCopyrightNotice.classList.toggle('d-none', !notice);
    }

    const bgColorPicker           = document.getElementById('bgColorPicker');
    const textColorPicker         = document.getElementById('textColorPicker');
    const accentColorPicker       = document.getElementById('accentColorPicker');
    const fontFamilySelect        = document.getElementById('fontFamilySelect');
    const fontSizeSelect          = document.getElementById('fontSizeSelect');
    const textShadowSwitch        = document.getElementById('textShadowSwitch');
    const textShadowColorPicker   = document.getElementById('textShadowColorPicker');
    const textStrokeSwitch        = document.getElementById('textStrokeSwitch');
    const textStrokeColorPicker   = document.getElementById('textStrokeColorPicker');
    const textStrokeWidthSelect   = document.getElementById('textStrokeWidthSelect');
    const textBoldSwitch          = document.getElementById('textBoldSwitch');
    const bibleOverflowModeSelect = document.getElementById('bibleOverflowModeSelect');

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
                bibleInstances = parsed.instances.slice(0, MAX_BIBLE_INSTANCES).map(inst => ({
                    ...inst,
                    verses: Array.isArray(inst?.verses)
                        ? inst.verses.map(v => ({ ...v, title: v?.title ? cleanTitleText(v.title) : '' }))
                        : [],
                }));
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
        montserrat: '"Montserrat", "Segoe UI", Arial, sans-serif',
        jakarta:    '"Plus Jakarta Sans", "Segoe UI", Arial, sans-serif',
        lato:       '"Lato", "Segoe UI", Arial, sans-serif',
        lora:       '"Lora", Georgia, serif',
        outfit:     '"Outfit", "Segoe UI", Arial, sans-serif',
        dancing:    '"Dancing Script", Georgia, cursive',
        changa:     '"Changa One", "Segoe UI", Arial, sans-serif',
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
                text_shadow: currentTextShadow,
                text_shadow_color: currentTextShadowColor,
                text_stroke: currentTextStroke,
                text_stroke_color: currentTextStrokeColor,
                text_stroke_width: currentTextStrokeWidth,
                text_bold: currentTextBold,
                bible_overflow_mode: currentBibleOverflowMode,
            }));
        } catch {}
    }

    function normalizeStrokeWidth(val) {
        const n = Number(val);
        return (Number.isFinite(n) && n >= 1 && n <= 8) ? Math.round(n) : 2;
    }

    function hexToRgbTriplet(hex, fallback = '0, 0, 0') {
        const clean = String(hex || '').replace('#', '').trim();
        if (!/^[0-9a-f]{6}$/i.test(clean)) return fallback;
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        return `${r}, ${g}, ${b}`;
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

    function syncExternalBibleFontSize(size = bibleFontSize) {
        const parsed = Math.max(20, Math.min(140, Number(size) || bibleFontSize));
        try { localStorage.setItem(EXT_BIBLE_FONT_KEY, String(parsed)); } catch {}
        try { syncChannel?.postMessage({ type: 'EXTERNAL_FONT_SIZE', source: 'bible', font_size: parsed, timestamp: Date.now() }); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:external-font-size', { detail: { source: 'bible', font_size: parsed } }));
    }

    function applyExternalBibleFontSize(nextSize) {
        const parsed = Number(nextSize || 0);
        if (parsed < 20 || parsed > 140 || parsed === bibleFontSize) return;
        bibleFontSize = parsed;
        saveBibleFontSize();
        if (fontSizeSelect) fontSizeSelect.value = String(bibleFontSize);
        if (currentBibleOverflowMode === 'paginar') {
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep');
        } else {
            applyVerseFontSize();
        }
    }

    const savedColors      = loadColorPrefs();
    let bibleFontSize      = loadBibleFontSize();
    let currentBgColor     = savedColors?.bg_color || defaultConfig.bg_color || '#0f172a';
    let currentTextColor   = savedColors?.text_color || defaultConfig.text_color || '#f8fafc';
    let currentAccentColor = isValidHexColor(savedColors?.accent_color) ? savedColors.accent_color : (isValidHexColor(defaultConfig.accent_color) ? defaultConfig.accent_color : defaultAccentForBg(currentBgColor));
    let currentFontFamily  = (savedColors?.font_family && FONT_FAMILIES[savedColors.font_family]) ? savedColors.font_family : 'system';
    let currentTextShadow      = Boolean(savedColors?.text_shadow);
    let currentTextShadowColor = isValidHexColor(savedColors?.text_shadow_color) ? savedColors.text_shadow_color : '#000000';
    let currentTextStroke      = Boolean(savedColors?.text_stroke);
    let currentTextStrokeColor = isValidHexColor(savedColors?.text_stroke_color) ? savedColors.text_stroke_color : '#000000';
    let currentTextStrokeWidth = normalizeStrokeWidth(savedColors?.text_stroke_width);
    let currentTextBold        = savedColors?.text_bold !== false;
    let currentBibleOverflowMode = ['paginar', 'scroll'].includes(savedColors?.bible_overflow_mode)
        ? savedColors.bible_overflow_mode
        : (['paginar', 'scroll'].includes(defaultConfig.bible_overflow_mode) ? defaultConfig.bible_overflow_mode : 'paginar');
    let currentVersePages      = [];
    let currentVersePageIndex  = 0;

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

    function cleanTitleText(raw) {
        const withSep = String(raw ?? '')
            .replace(/<br\s*\/?>|<\/?(?:span|p|div)\b[^>]*>/gi, '\n');
        const tmp = document.createElement('div');
        tmp.innerHTML = withSep;
        const plain = (tmp.textContent || tmp.innerText || '')
            .replace(/([a-záéíóúñ])([A-ZÁÉÍÓÚÑ])/g, '$1\n$2');
        return plain.split('\n').map(l => l.replace(/\s+/g, ' ').trim()).filter(Boolean).join(' · ');
    }

    function formatTitleHtml(title) {
        return escapeHtml(cleanTitleText(title));
    }

    function formatTitleInline(title) {
        return escapeHtml(cleanTitleText(title));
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

    function buildVerseSlidePayload(inst, v, pageOverride = null) {
        const activeHtml   = pageOverride ? pageOverride.html : sanitizeVerseHtml(v.content);
        const activeText   = pageOverride ? pageOverride.text : stripHtml(v.content);
        const subPageLabel = pageOverride && pageOverride.sub_page_label ? pageOverride.sub_page_label : '';
        const showSubtitle = !pageOverride || pageOverride.is_first !== false;
        return {
            kind: 'verse',
            referencia: `${inst.book_name.toUpperCase()} ${inst.chapter}:${v.number}`,
            subtitulo: showSubtitle ? (v.title || '') : '',
            version: formatBibleVersionTag(inst.bible_code),
            texto_html: activeHtml,
            texto: activeText,
            sub_page_label: subPageLabel,
        };
    }

    function broadcastLiveState() {
        const inst = getActiveInstance();
        if (!inst) return;
        const v = inst.verses[inst.currentVerseIndex];
        if (!v) return;

        const uidPrefix = getVersePrefix(inst);
        lastSavedListUid = uidPrefix;
        try {
            const slidesList = inst.verses.map(item => buildVerseSlidePayload(inst, item));
            localStorage.setItem(SLIDES_LIST_KEY, JSON.stringify({
                uid_prefix: uidPrefix,
                slides_list: slidesList,
            }));
        } catch {}

        const activePage = currentVersePages[currentVersePageIndex] || {
            html: sanitizeVerseHtml(v.content),
            text: stripHtml(v.content),
        };
        const totalPages   = Math.max(1, currentVersePages.length);
        const subPageLabel = totalPages > 1 ? `${currentVersePageIndex + 1}/${totalPages}` : '';
        const refLabel     = `${inst.book_name.toUpperCase()} ${inst.chapter}:${v.number}`;
        const currentSlide = buildVerseSlidePayload(inst, v, {
            html: activePage.html,
            text: activePage.text,
            sub_page_label: subPageLabel,
            is_first: currentVersePageIndex === 0,
        });
        const payload      = {
            type: 'SLIDE_STATE',
            timestamp: Date.now(),
            source: 'bible',
            uid_prefix: uidPrefix,
            current_index: inst.currentVerseIndex,
            slide_uid: getVerseUid(inst, inst.currentVerseIndex),
            meta: {
                title: refLabel,
                subtitle: `${formatBibleVersionTag(inst.bible_code)}${subPageLabel ? ' · ' + subPageLabel : ''}${v.title ? ' · ' + v.title : ''}`,
                current: inst.currentVerseIndex + 1,
                total: inst.verses.length,
                can_prev: inst.currentVerseIndex > 0 || currentVersePageIndex > 0,
                can_next: inst.currentVerseIndex < inst.verses.length - 1 || currentVersePageIndex < totalPages - 1,
                url: BIBLE_URL,
            },
            slide: currentSlide,
            style: {
                bg_color: currentBgColor,
                text_color: currentTextColor,
                font_size: bibleFontSize,
                font_family: currentFontFamily,
                accent_color: currentAccentColor,
                text_shadow: currentTextShadow,
                text_shadow_color: currentTextShadowColor,
                text_stroke: currentTextStroke,
                text_stroke_color: currentTextStrokeColor,
                text_stroke_width: currentTextStrokeWidth,
                text_bold: currentTextBold,
                overflow_mode: currentBibleOverflowMode,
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
        stageContainer.style.setProperty('--stage-text-shadow-rgb', hexToRgbTriplet(currentTextShadowColor, '0, 0, 0'));
        stageContainer.style.setProperty('--stage-text-stroke-color', currentTextStrokeColor);
        stageContainer.style.setProperty('--stage-text-stroke-width', `${currentTextStrokeWidth}px`);
        stageContainer.classList.toggle('has-text-shadow', currentTextShadow);
        stageContainer.classList.toggle('has-text-stroke', currentTextStroke);
        stageContainer.classList.toggle('is-text-normal', !currentTextBold);
        if (stageLyrics) stageLyrics.style.fontFamily = FONT_FAMILIES[currentFontFamily] || FONT_FAMILIES.system;
        if (bgColorPicker) bgColorPicker.value = currentBgColor;
        if (textColorPicker) textColorPicker.value = currentTextColor;
        if (accentColorPicker) accentColorPicker.value = currentAccentColor;
        if (fontFamilySelect) fontFamilySelect.value = currentFontFamily;
        if (textShadowSwitch) textShadowSwitch.checked = currentTextShadow;
        if (textShadowColorPicker) textShadowColorPicker.value = currentTextShadowColor;
        if (textStrokeSwitch) textStrokeSwitch.checked = currentTextStroke;
        if (textStrokeColorPicker) textStrokeColorPicker.value = currentTextStrokeColor;
        if (textStrokeWidthSelect) textStrokeWidthSelect.value = String(currentTextStrokeWidth);
        if (textBoldSwitch) textBoldSwitch.checked = currentTextBold;
        if (bibleOverflowModeSelect) bibleOverflowModeSelect.value = currentBibleOverflowMode;
        if (shouldBroadcast) {
            broadcastLiveState();
        }
    }

    function syncFontSizeSelect() {
        if (!fontSizeSelect) return;
        const valStr = String(bibleFontSize);
        if (!Array.from(fontSizeSelect.options).some(o => o.value === valStr)) {
            const opt = document.createElement('option');
            opt.value = valStr;
            opt.textContent = `${bibleFontSize}px`;
            fontSizeSelect.appendChild(opt);
        }
        fontSizeSelect.value = valStr;
    }

    function getComputedVerseFontSize() {
        const boxWidth = stageContainer?.clientWidth || 800;
        const scale = document.fullscreenElement
            ? Math.max(0.85, Math.min(1.5, boxWidth / 1000))
            : Math.max(0.5, Math.min(1.0, boxWidth / 860));
        return Math.max(18, Math.round(bibleFontSize * scale));
    }

    function applyVerseFontSize() {
        if (!stageLyrics) return;
        stageLyrics.style.fontSize = `${getComputedVerseFontSize()}px`;
        syncFontSizeSelect();
    }

    let verseMeasureEl = null;
    function getVerseMeasureEl() {
        if (!verseMeasureEl) {
            verseMeasureEl = document.createElement('div');
            verseMeasureEl.className = 'stage-lyrics';
            verseMeasureEl.setAttribute('aria-hidden', 'true');
            verseMeasureEl.style.position = 'fixed';
            verseMeasureEl.style.left = '-99999px';
            verseMeasureEl.style.top = '0';
            verseMeasureEl.style.visibility = 'hidden';
            verseMeasureEl.style.pointerEvents = 'none';
            verseMeasureEl.style.zIndex = '-1';
            verseMeasureEl.style.margin = '0';
            document.body.appendChild(verseMeasureEl);
        }
        return verseMeasureEl;
    }

    function tokenizeVerseHtml(cleanHtml) {
        const tpl = document.createElement('template');
        tpl.innerHTML = cleanHtml;
        const tokens = [];
        function walk(node, openTags, closeTags) {
            if (node.nodeType === Node.TEXT_NODE) {
                const parts = (node.textContent || '').split(/(\s+)/).filter(Boolean);
                for (const part of parts) {
                    if (/^\s+$/.test(part)) {
                        if (tokens.length > 0 && !tokens[tokens.length - 1].isSpace) {
                            tokens.push({ html: ' ', text: ' ', isSpace: true });
                        }
                    } else {
                        tokens.push({
                            html: `${openTags}${escapeHtml(part)}${closeTags}`,
                            text: part,
                            isSpace: false,
                        });
                    }
                }
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return;
            const tag = node.tagName.toLowerCase();
            if (tag === 'br') {
                tokens.push({ html: '<br>', text: '\n', isSpace: true });
                return;
            }
            const cls = node.hasAttribute('class') ? ` class="${escapeHtml(node.getAttribute('class'))}"` : '';
            const nextOpen = `${openTags}<${tag}${cls}>`;
            const nextClose = `</${tag}>${closeTags}`;
            node.childNodes.forEach(child => walk(child, nextOpen, nextClose));
        }
        tpl.content.childNodes.forEach(child => walk(child, '', ''));
        return tokens;
    }

    function sliceVerseTokens(tokens, start, end) {
        let s = start;
        let e = end;
        while (s < e && tokens[s].isSpace) s++;
        while (e > s && tokens[e - 1].isSpace) e--;
        let html = '';
        let text = '';
        for (let i = s; i < e; i++) {
            html += tokens[i].html;
            text += tokens[i].text;
        }
        return { html, text: text.trim() };
    }

    function computeVersePages(inst, v) {
        const fullHtml = sanitizeVerseHtml(v.content);
        const fullText = stripHtml(v.content);
        if (currentBibleOverflowMode !== 'paginar') {
            return [{ html: fullHtml, text: fullText }];
        }

        let maxW = 760;
        let maxH = 380;
        if (stageViewport && stageViewport.clientHeight > 40 && stageViewport.clientWidth > 40) {
            const cs   = getComputedStyle(stageViewport);
            const padX = (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0);
            const padY = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
            maxW = Math.max(120, stageViewport.clientWidth - padX - 4);
            maxH = Math.max(80, Math.floor((stageViewport.clientHeight - padY - 8) * 0.94));
        }
        const fontSize = getComputedVerseFontSize();
        const meas = getVerseMeasureEl();
        meas.style.width = `${maxW}px`;
        meas.style.maxWidth = `${maxW}px`;
        meas.style.fontSize = `${fontSize}px`;
        meas.style.lineHeight = '1.32';
        meas.style.fontFamily = FONT_FAMILIES[currentFontFamily] || FONT_FAMILIES.system;
        meas.style.fontWeight = currentTextBold ? '700' : '400';
        meas.style.webkitTextStroke = currentTextStroke ? `${currentTextStrokeWidth}px ${currentTextStrokeColor}` : '';

        const ref = `${inst.book_name.toUpperCase()} ${inst.chapter}:${v.number}`;
        const verTag = formatBibleVersionTag(inst.bible_code);
        const titleHtml = v.title ? `<div class="stage-verse-title">${formatTitleHtml(v.title)}</div>` : '';

        const fitsHtml = (bodyHtml, isFirstPage, showSubLabel) => {
            const heading = `<div class="stage-section-heading">${escapeHtml(ref)} (${escapeHtml(verTag)})${showSubLabel ? ' · 1/2' : ''}</div>`;
            meas.innerHTML = `<div class="stage-verse">${heading}${isFirstPage ? titleHtml : ''}<div class="stage-verse-body">${bodyHtml}</div></div>`;
            return meas.scrollHeight <= maxH;
        };

        if (fitsHtml(fullHtml, true, false)) {
            return [{ html: fullHtml, text: fullText }];
        }

        const tokens = tokenizeVerseHtml(fullHtml);
        if (tokens.length === 0) {
            return [{ html: fullHtml, text: fullText }];
        }

        const pages = [];
        let pos = 0;
        let safety = 0;
        while (pos < tokens.length && safety < 50) {
            safety++;
            while (pos < tokens.length && tokens[pos].isSpace) pos++;
            if (pos >= tokens.length) break;
            const isFirst = pages.length === 0;

            let low = pos + 1;
            let high = tokens.length;
            let best = pos + 1;
            while (low <= high) {
                const mid = (low + high) >> 1;
                const candidate = sliceVerseTokens(tokens, pos, mid);
                if (fitsHtml(candidate.html, isFirst, true)) {
                    best = mid;
                    low = mid + 1;
                } else {
                    high = mid - 1;
                }
            }
            const chunk = sliceVerseTokens(tokens, pos, best);
            if (chunk.html) pages.push(chunk);
            pos = best;
        }

        return pages.length ? pages : [{ html: fullHtml, text: fullText }];
    }



    // --- Carga dinámica de Biblia / Libros / Capítulos ---
    function renderBookOptions(books) {
        const oldBooks = books.filter(b => b.location === 'old');
        const newBooks = books.filter(b => b.location === 'new');

        bookSelect.innerHTML = '<option value="">Seleccione libro...</option>';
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
        bookSelect.value = '';
    }

    async function loadBooks(bibleCode, autoLoadFirst = false) {
        if (!bibleCode) {
            currentBooks            = [];
            currentChapterData      = null;
            bookSelect.innerHTML    = '<option value="">Seleccione libro...</option>';
            chapterSelect.innerHTML = '<option value="">—</option>';
            verseSelect.innerHTML   = '<option value="">—</option>';
            return;
        }

        if (booksCache[bibleCode]) {
            currentBooks = booksCache[bibleCode];
            renderBookOptions(currentBooks);
            if (autoLoadFirst && currentBooks.length) {
                bookSelect.value = String(currentBooks[0].index);
                populateChapters(currentBooks[0].index, true, false);
            } else {
                chapterSelect.innerHTML = '<option value="">—</option>';
                verseSelect.innerHTML   = '<option value="">—</option>';
            }
            return;
        }

        bookSelect.innerHTML    = '<option value="">Cargando...</option>';
        chapterSelect.innerHTML = '<option value="">—</option>';
        verseSelect.innerHTML   = '<option value="">—</option>';

        const res  = await fetch(`${BASE_URL}/biblia/api/${encodeURIComponent(bibleCode)}/books`);
        const data = await res.json();
        if (data?.bible) {
            bibleMetaCache[bibleCode] = data.bible;
            updateBibleCopyrightNotice(bibleCode);
        }
        if (!res.ok || !data.books) {
            bookSelect.innerHTML = `<option value="">${escapeHtml(data.error || 'Error al cargar')}</option>`;
            return;
        }

        booksCache[bibleCode] = data.books;
        currentBooks = data.books;
        renderBookOptions(currentBooks);

        if (autoLoadFirst && currentBooks.length) {
            bookSelect.value = String(currentBooks[0].index);
            populateChapters(currentBooks[0].index, true, false);
        }
    }

    function populateChapters(bookIndex, autoLoadFirst = false, applyToReading = false) {
        const book = currentBooks.find(b => b.index === Number(bookIndex));
        chapterSelect.innerHTML = '<option value="">Seleccione capítulo...</option>';
        if (!book || book.chapters <= 0) {
            chapterSelect.innerHTML = '<option value="">—</option>';
            verseSelect.innerHTML   = '<option value="">—</option>';
            return;
        }
        for (let i = 0; i < book.chapters; i++) {
            const opt = document.createElement('option');
            opt.value = String(i);
            opt.textContent = `Capítulo ${i + 1}`;
            chapterSelect.appendChild(opt);
        }
        chapterSelect.value = '';
        verseSelect.innerHTML = '<option value="">—</option>';
        if (autoLoadFirst) {
            chapterSelect.value = '0';
            loadChapter(bibleSelect.value, Number(bookIndex), 0, applyToReading, 0);
        }
    }

    function populateVersesSelect(verses, selectedIndex = 0) {
        verseSelect.innerHTML = '';
        let currentGroupTitle = null;
        let currentOptgroup   = null;

        verses.forEach((v, idx) => {
            const cleanTitle = v.title ? cleanTitleText(v.title) : '';
            if (cleanTitle !== '' && cleanTitle !== currentGroupTitle) {
                currentGroupTitle = cleanTitle;
                currentOptgroup   = document.createElement('optgroup');
                currentOptgroup.label = cleanTitle;
                verseSelect.appendChild(currentOptgroup);
            } else if (cleanTitle === '' && currentOptgroup && currentGroupTitle === null) {
                currentOptgroup = null;
            }

            const opt = document.createElement('option');
            opt.value = String(idx);
            const plain   = stripHtml(v.content);
            const snippet = plain.length > 48 ? plain.slice(0, 48) + '…' : plain;
            opt.textContent = `${v.number}. ${snippet}`;

            if (currentOptgroup) {
                currentOptgroup.appendChild(opt);
            } else {
                verseSelect.appendChild(opt);
            }
        });
        verseSelect.value = String(Math.min(selectedIndex, Math.max(0, verses.length - 1)));
    }

    async function loadChapter(bibleCode, bookIndex, chapterIndex, applyToReading = false, targetVerseIdx = 0) {
        if (!bibleCode) return;
        verseSelect.innerHTML = '<option value="">Cargando...</option>';
        window.hmLoader?.start(false);

        let res, data;
        try {
            res  = await fetch(`${BASE_URL}/biblia/api/${encodeURIComponent(bibleCode)}/chapter/${bookIndex}/${chapterIndex}`);
            data = await res.json();
        } finally {
            window.hmLoader?.done();
        }
        if (!res.ok || !data.verses) {
            verseSelect.innerHTML = '<option value="">Error</option>';
            return;
        }

        currentChapterData = data;
        const safeVerseIdx = Math.max(0, Math.min(targetVerseIdx, Math.max(0, data.verses.length - 1)));
        populateVersesSelect(data.verses, safeVerseIdx);
        if (applyToReading) {
            applyCurrentChapterToActiveReading(safeVerseIdx);
        }
    }

    async function syncSelectorsToInstance(inst) {
        if (!inst) return;
        if (bibleSelect.value !== inst.bible_code) {
            bibleSelect.value = inst.bible_code;
        }
        await loadBooks(inst.bible_code, false);
        bookSelect.value = String(inst.book_index);
        populateChapters(inst.book_index, false, false);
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

    // --- Instancias abiertas de Biblia (Dropdown list-group-flush) ---
    function renderInstancesBar() {
        bibleInstancesBar.innerHTML = '';
        const total = bibleInstances.length;

        if (btnAddInstance) {
            btnAddInstance.disabled = activeInstanceIndex < 0;
        }
        if (bibleInstancesCount) {
            bibleInstancesCount.textContent = String(total);
        }
        if (bibleInstancesLimitLabel) {
            bibleInstancesLimitLabel.textContent = `(${total}/${MAX_BIBLE_INSTANCES})`;
        }
        if (btnClearInstances) {
            btnClearInstances.classList.toggle('d-none', total === 0);
        }

        if (total === 0) {
            bibleInstancesBar.innerHTML = '<div class="list-group-item text-center text-muted py-3">Sin lecturas abiertas</div>';
            return;
        }

        bibleInstances.forEach((inst, idx) => {
            const currentV = inst.verses[inst.currentVerseIndex];
            const verseNum = currentV ? currentV.number : 1;
            const isActive = idx === activeInstanceIndex;

            const row = document.createElement('div');
            row.className = `list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 py-2 px-3 ${isActive ? 'active' : ''}`;
            row.style.cursor = 'pointer';
            row.innerHTML = `
                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                    <span class="fw-semibold text-truncate">${escapeHtml(inst.book_name)} ${inst.chapter}:${verseNum}</span>
                    <span class="badge rounded-pill flex-shrink-0 ${isActive ? 'bg-light text-primary' : 'text-bg-light border text-secondary'}" style="font-size: 0.68rem;">${escapeHtml(formatBibleVersionTag(inst.bible_code))}</span>
                </div>
                <button type="button" class="btn btn-sm p-0 border-0 bg-transparent flex-shrink-0 hm-instance-close ${isActive ? 'text-white' : 'text-muted'}" title="Cerrar lectura" aria-label="Cerrar" style="width: 24px; height: 24px; line-height: 1;">
                    <i class="bi bi-x-lg" style="font-size: 0.78rem;"></i>
                </button>
            `;

            row.addEventListener('click', async (e) => {
                if (e.target.closest('.hm-instance-close')) return;
                activeInstanceIndex = idx;
                saveInstancesState();
                renderInstancesBar();
                renderChapterSlides();
                updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'first');
                await syncSelectorsToInstance(inst);
                if (typeof bootstrap !== 'undefined' && btnBibleInstancesDrop) {
                    bootstrap.Dropdown.getOrCreateInstance(btnBibleInstancesDrop).hide();
                }
            });

            row.querySelector('.hm-instance-close').addEventListener('click', async (e) => {
                e.stopPropagation();
                const wasActive = idx === activeInstanceIndex;
                bibleInstances.splice(idx, 1);
                if (bibleInstances.length === 0) {
                    activeInstanceIndex = -1;
                } else if (activeInstanceIndex > idx) {
                    activeInstanceIndex--;
                } else if (activeInstanceIndex >= bibleInstances.length) {
                    activeInstanceIndex = bibleInstances.length - 1;
                }
                saveInstancesState();

                const nextActive = getActiveInstance();
                if (nextActive) {
                    renderInstancesBar();
                    if (wasActive) {
                        renderChapterSlides();
                        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'first');
                        await syncSelectorsToInstance(nextActive);
                    }
                } else {
                    await startNewReading(true);
                    if (currentViewMode === 'presentation') {
                        clearExternalScreenIfBibleLive();
                    }
                }
            });

            bibleInstancesBar.appendChild(row);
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
                    Selecciona una Biblia, libro y capítulo arriba para cargar los versículos.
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
            const isFavVerse = isVerseFavorite(inst.bible_code, inst.book_index, inst.chapter_index, idx);
            btn.innerHTML = `
                <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                    <span class="fw-bold small text-primary">
                        ${escapeHtml(inst.book_name)} ${inst.chapter}:${v.number}
                        <i class="bi bi-heart-fill text-danger ms-1 hm-slide-fav-icon ${isFavVerse ? '' : 'd-none'}" style="font-size: 0.72rem;"></i>
                    </span>
                    ${v.title ? `<span class="small text-muted text-truncate" style="max-width: 110px;">${formatTitleInline(v.title)}</span>` : ''}
                </div>
                <div class="hm-slide-preview">${escapeHtml(stripHtml(v.content))}</div>
            `;

            btn.addEventListener('click', () => {
                inst.currentVerseIndex = idx;
                saveInstancesState();
                renderInstancesBar();
                updateStage(true, 'first');
                syncSelectorsToInstance(inst);
            });

            chapterSlidesList.appendChild(btn);
        });
    }

    function updateStage(shouldBroadcast = true, targetPage = 'keep') {
        const inst    = getActiveInstance();
        const btnPrev    = document.getElementById('btnPrev');
        const btnRestart = document.getElementById('btnRestart');
        const btnNext    = document.getElementById('btnNext');
        const btnFav     = document.getElementById('btnToggleBibleFavorite');
        const btnCopy    = document.getElementById('btnCopyBibleSlide');
        const btnLocate  = document.getElementById('btnLocateCurrentVerse');
        renderSimpleView();

        stageViewport?.classList.toggle('is-scrollable', currentBibleOverflowMode === 'scroll');

        if (!inst || !inst.verses[inst.currentVerseIndex]) {
            currentVersePages     = [];
            currentVersePageIndex = 0;
            stageVerseMeta.textContent = 'Biblia';
            stageCounter.textContent   = '0 / 0';
            stageLyrics.innerHTML      = `<div class="stage-outro"><div class="stage-outro-title" style="font-size: 0.7em; letter-spacing: 0.08em;">BIBLIA</div><div class="stage-outro-sub">Elige una Biblia, libro, capítulo y versículo arriba para comenzar</div></div>`;
            if (btnPrev) btnPrev.disabled = true;
            if (btnRestart) btnRestart.disabled = true;
            if (btnNext) btnNext.disabled = true;
            if (btnFav) {
                btnFav.disabled = true;
                btnFav.innerHTML = '<i class="bi bi-heart"></i>';
            }
            if (btnCopy) btnCopy.disabled = true;
            if (btnLocate) btnLocate.disabled = true;
            updateBibleCopyrightNotice(bibleSelect?.value || '');
            applyVerseFontSize();
            return;
        }

        const v      = inst.verses[inst.currentVerseIndex];
        const ref    = `${inst.book_name.toUpperCase()} ${inst.chapter}:${v.number}`;
        const verTag = formatBibleVersionTag(inst.bible_code);

        currentVersePages = computeVersePages(inst, v);
        if (targetPage === 'first') {
            currentVersePageIndex = 0;
        } else if (targetPage === 'last') {
            currentVersePageIndex = Math.max(0, currentVersePages.length - 1);
        } else {
            currentVersePageIndex = Math.max(0, Math.min(currentVersePageIndex, currentVersePages.length - 1));
        }

        const activePage   = currentVersePages[currentVersePageIndex] || { html: sanitizeVerseHtml(v.content), text: stripHtml(v.content) };
        const subPageLabel = currentVersePages.length > 1 ? `${currentVersePageIndex + 1}/${currentVersePages.length}` : '';
        const showTitle    = Boolean(v.title) && currentVersePageIndex === 0;

        stageVerseMeta.textContent = `${inst.book_name} ${inst.chapter}:${v.number} (${verTag})${subPageLabel ? ' · ' + subPageLabel : ''}`;
        stageCounter.textContent   = `${inst.currentVerseIndex + 1} / ${inst.verses.length}${subPageLabel ? ' · ' + subPageLabel : ''}`;
        stageLyrics.innerHTML      = `<div class="stage-verse"><div class="stage-section-heading">${escapeHtml(ref)} (${escapeHtml(verTag)})${subPageLabel ? ' · ' + escapeHtml(subPageLabel) : ''}</div>${showTitle ? `<div class="stage-verse-title">${formatTitleHtml(v.title)}</div>` : ''}<div class="stage-verse-body">${activePage.html}</div></div>`;
        updateBibleCopyrightNotice(inst.bible_code);

        stageLyrics.classList.remove('hm-slide-fade');
        void stageLyrics.offsetWidth;
        stageLyrics.classList.add('hm-slide-fade');

        if (stageViewport) stageViewport.scrollTop = 0;

        const atVeryStart = inst.currentVerseIndex === 0 && currentVersePageIndex === 0;
        const atVeryEnd   = inst.currentVerseIndex === inst.verses.length - 1 && currentVersePageIndex >= currentVersePages.length - 1;
        if (btnPrev) btnPrev.disabled = atVeryStart;
        if (btnRestart) btnRestart.disabled = atVeryStart;
        if (btnNext) btnNext.disabled = atVeryEnd;
        if (btnFav) btnFav.disabled = false;
        if (btnCopy) btnCopy.disabled = false;
        if (btnLocate) btnLocate.disabled = false;
        syncStageFavoriteButton();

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

    function applyCurrentChapterToActiveReading(startVerseIdx = 0) {
        if (!currentChapterData || !currentChapterData.verses.length) return;
        const safeIdx = Math.max(0, Math.min(startVerseIdx, currentChapterData.verses.length - 1));
        const updatedData = {
            id: (activeInstanceIndex >= 0 && bibleInstances[activeInstanceIndex]) ? bibleInstances[activeInstanceIndex].id : (Date.now() + Math.random()),
            bible_code: currentChapterData.bible_code,
            bible_name: currentChapterData.bible_name,
            book_index: Number(currentChapterData.book_index),
            book_name: currentChapterData.book_name,
            chapter_index: Number(currentChapterData.chapter) - 1,
            chapter: currentChapterData.chapter,
            verses: currentChapterData.verses,
            currentVerseIndex: safeIdx,
        };

        if (activeInstanceIndex >= 0 && bibleInstances[activeInstanceIndex]) {
            bibleInstances[activeInstanceIndex] = updatedData;
        } else {
            if (bibleInstances.length >= MAX_BIBLE_INSTANCES) {
                alert(`Has alcanzado el máximo de ${MAX_BIBLE_INSTANCES} lecturas abiertas consecutivas. Cierra alguna desde Abiertos antes de abrir otra.`);
                return;
            }
            bibleInstances.push(updatedData);
            activeInstanceIndex = bibleInstances.length - 1;
        }

        saveInstancesState();
        renderInstancesBar();
        renderChapterSlides();
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'first');
        if (currentViewMode === 'simple') {
            scrollActiveSimpleVerseIntoView();
        }
    }

    async function startNewReading(isInitial = false) {
        if (!isInitial && bibleInstances.length >= MAX_BIBLE_INSTANCES) {
            alert(`Has alcanzado el máximo de ${MAX_BIBLE_INSTANCES} lecturas abiertas consecutivas. Cierra alguna desde Abiertos antes de agregar otra.`);
            return;
        }
        activeInstanceIndex = -1;
        currentChapterData  = null;
        chapterSelect.innerHTML = '<option value="">—</option>';
        verseSelect.innerHTML   = '<option value="">—</option>';

        if (HAS_SINGLE_BIBLE && SINGLE_BIBLE_CODE) {
            bibleSelect.value = SINGLE_BIBLE_CODE;
            await loadBooks(SINGLE_BIBLE_CODE, false);
        } else {
            bibleSelect.value    = '';
            currentBooks         = [];
            bookSelect.innerHTML = '<option value="">Seleccione libro...</option>';
        }

        if (!isInitial) {
            saveInstancesState();
        }
        renderInstancesBar();
        renderChapterSlides();
        updateStage(false);
    }

    function nextSlide() {
        const inst = getActiveInstance();
        if (!inst) return;
        const shouldBroadcast = currentViewMode === 'presentation' || isExternalProjectorOpen();
        if (currentBibleOverflowMode === 'paginar' && currentVersePageIndex < currentVersePages.length - 1) {
            currentVersePageIndex++;
            updateStage(shouldBroadcast, 'keep');
            return;
        }
        if (inst.currentVerseIndex < inst.verses.length - 1) {
            inst.currentVerseIndex++;
            saveInstancesState();
            renderInstancesBar();
            updateStage(shouldBroadcast, 'first');
            syncSelectorsToInstance(inst);
            if (currentViewMode === 'simple') scrollActiveSimpleVerseIntoView();
        }
    }

    function prevSlide() {
        const inst = getActiveInstance();
        if (!inst) return;
        const shouldBroadcast = currentViewMode === 'presentation' || isExternalProjectorOpen();
        if (currentBibleOverflowMode === 'paginar' && currentVersePageIndex > 0) {
            currentVersePageIndex--;
            updateStage(shouldBroadcast, 'keep');
            return;
        }
        if (inst.currentVerseIndex > 0) {
            inst.currentVerseIndex--;
            saveInstancesState();
            renderInstancesBar();
            updateStage(shouldBroadcast, 'last');
            syncSelectorsToInstance(inst);
            if (currentViewMode === 'simple') scrollActiveSimpleVerseIntoView();
        }
    }

    function restartSlide() {
        const inst = getActiveInstance();
        if (!inst || (inst.currentVerseIndex === 0 && currentVersePageIndex === 0)) return;
        inst.currentVerseIndex = 0;
        currentVersePageIndex = 0;
        saveInstancesState();
        renderInstancesBar();
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'first');
        syncSelectorsToInstance(inst);
        if (currentViewMode === 'simple') scrollActiveSimpleVerseIntoView();
    }

    function changeBibleFontSize(delta) {
        bibleFontSize = Math.max(20, Math.min(140, bibleFontSize + delta));
        saveBibleFontSize();
        syncExternalBibleFontSize(bibleFontSize);
        if (currentBibleOverflowMode === 'paginar') {
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep');
        } else {
            applyVerseFontSize();
        }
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

    let suppressScrollSyncUntil = 0;
    let lastLocalScrollCmdId = '';
    let localScrollTargetTop = null;
    let localScrollResetTimer = null;

    function applyLocalScrollStep(direction, cmdId = '') {
        if (cmdId && cmdId === lastLocalScrollCmdId) return;
        if (cmdId) lastLocalScrollCmdId = cmdId;
        if (!stageViewport) return;
        const maxScroll = stageViewport.scrollHeight - stageViewport.clientHeight;
        if (maxScroll <= 0) return;
        const step = Math.max(48, Math.round(stageViewport.clientHeight * 0.28));
        const base = (typeof localScrollTargetTop === 'number') ? localScrollTargetTop : stageViewport.scrollTop;
        const target = Math.max(0, Math.min(maxScroll, base + Number(direction || 0) * step));
        localScrollTargetTop = target;
        suppressScrollSyncUntil = Date.now() + 650;
        clearTimeout(localScrollResetTimer);
        localScrollResetTimer = setTimeout(() => { localScrollTargetTop = null; }, 550);
        stageViewport.scrollTo({ top: target, behavior: 'smooth' });
    }

    function broadcastScrollPosition() {
        if (Date.now() < suppressScrollSyncUntil) return;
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
            applyLocalScrollStep(direction);
            return;
        }
        applyLocalScrollStep(direction);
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
            } else if (event.data.type === 'SCROLL_STEP') {
                applyLocalScrollStep(event.data.direction, event.data.cmd_id || '');
            } else if (event.data.type === 'REMOTE_ACTIVATE_VIEW' && event.data.target === 'bible') {
                broadcastLiveState();
            } else if (event.data.type === 'CLEAR_SCREEN') {
                syncLiveHighlight(null);
            } else if (event.data.type === 'EXTERNAL_FONT_SIZE' && (!event.data.source || event.data.source === 'bible')) {
                const parsed = Number(event.data.font_size || localStorage.getItem(EXT_BIBLE_FONT_KEY) || 0);
                applyExternalBibleFontSize(parsed);
            } else if (event.data.type === 'PROJECTOR_STATUS') {
                try {
                    const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
                    syncLiveHighlight(saved);
                } catch { syncLiveHighlight(null); }
            }
        };
    }

    window.addEventListener('himnario:live-state', (e) => handleIncomingLiveState(e.detail));
    window.addEventListener('himnario:activate-bible', () => broadcastLiveState());
    window.addEventListener('himnario:external-font-size', (e) => {
        if (!e.detail?.source || e.detail.source === 'bible') {
            applyExternalBibleFontSize(Number(e.detail?.font_size || 0));
        }
    });
    window.addEventListener('himnario:dock-step', (e) => {
        const d = Number(e.detail?.delta || 0);
        if (d < 0) prevSlide();
        else if (d > 0) nextSlide();
    });
    window.addEventListener('himnario:scroll-step', (e) => {
        if (e.detail && e.detail.type === 'SCROLL_STEP') {
            applyLocalScrollStep(e.detail.direction, e.detail.cmd_id || '');
        }
    });
    window.addEventListener('himnario:clear-screen', () => syncLiveHighlight(null));
    window.addEventListener('himnario:projector-status', () => {
        try {
            const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
            syncLiveHighlight(saved);
        } catch { syncLiveHighlight(null); }
    });
    window.addEventListener('storage', (event) => {
        if (event.key === SCROLL_CMD_KEY && event.newValue) {
            try {
                const cmd = JSON.parse(event.newValue);
                if (cmd && cmd.type === 'SCROLL_STEP') {
                    applyLocalScrollStep(cmd.direction, cmd.cmd_id || '');
                }
            } catch {}
            return;
        }
        if (event.key === EXT_BIBLE_FONT_KEY && event.newValue) {
            applyExternalBibleFontSize(Number(event.newValue || 0));
            return;
        }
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
                currentTextShadow      = Boolean(updated.text_shadow);
                currentTextShadowColor = isValidHexColor(updated.text_shadow_color) ? updated.text_shadow_color : '#000000';
                currentTextStroke      = Boolean(updated.text_stroke);
                currentTextStrokeColor = isValidHexColor(updated.text_stroke_color) ? updated.text_stroke_color : '#000000';
                currentTextStrokeWidth = normalizeStrokeWidth(updated.text_stroke_width);
                currentTextBold        = updated.text_bold !== false;
                if (['paginar', 'scroll'].includes(updated.bible_overflow_mode)) {
                    currentBibleOverflowMode = updated.bible_overflow_mode;
                }
                applyColors(false);
                updateStage(false, 'keep');
            }
        }
    });

    bibleSelect?.addEventListener('change', async () => {
        const code = bibleSelect.value;
        updateBibleCopyrightNotice(code);
        if (!code) {
            await loadBooks('', false);
            return;
        }
        const activeInst = getActiveInstance();
        await loadBooks(code, false);
        if (activeInst && currentBooks.some(b => b.index === Number(activeInst.book_index))) {
            const bookObj = currentBooks.find(b => b.index === Number(activeInst.book_index));
            bookSelect.value = String(activeInst.book_index);
            populateChapters(activeInst.book_index, false, false);
            const safeChapter = Math.min(Number(activeInst.chapter_index || 0), Math.max(0, (bookObj?.chapters || 1) - 1));
            chapterSelect.value = String(safeChapter);
            await loadChapter(code, Number(activeInst.book_index), safeChapter, true, Number(activeInst.currentVerseIndex || 0));
        }
    });
    bookSelect?.addEventListener('change', () => {
        currentChapterData = null;
        if (bookSelect.value === '') {
            chapterSelect.innerHTML = '<option value="">—</option>';
            verseSelect.innerHTML   = '<option value="">—</option>';
            return;
        }
        populateChapters(Number(bookSelect.value), false, false);
    });
    chapterSelect?.addEventListener('change', () => {
        if (chapterSelect.value === '' || bookSelect.value === '' || !bibleSelect.value) return;
        loadChapter(bibleSelect.value, Number(bookSelect.value), Number(chapterSelect.value), true, 0);
    });
    verseSelect?.addEventListener('change', () => {
        if (!currentChapterData || !currentChapterData.verses.length) return;
        const vIdx = Number(verseSelect.value || 0);
        const inst = getActiveInstance();
        if (inst) {
            inst.currentVerseIndex = Math.max(0, Math.min(vIdx, inst.verses.length - 1));
            saveInstancesState();
            renderInstancesBar();
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'first');
            if (currentViewMode === 'simple') scrollActiveSimpleVerseIntoView();
        } else {
            applyCurrentChapterToActiveReading(vIdx);
        }
    });
    btnAddInstance?.addEventListener('click', () => startNewReading(false));
    btnClearInstances?.addEventListener('click', async () => {
        bibleInstances      = [];
        activeInstanceIndex = -1;
        saveInstancesState();
        await startNewReading(true);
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
    fontSizeSelect?.addEventListener('change', (e) => {
        const parsed = Number(e.target.value || 0);
        if (parsed >= 20 && parsed <= 140) {
            bibleFontSize = parsed;
            saveBibleFontSize();
            syncExternalBibleFontSize(bibleFontSize);
            if (currentBibleOverflowMode === 'paginar') {
                updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep');
            } else {
                applyVerseFontSize();
            }
        }
    });

    bibleOverflowModeSelect?.addEventListener('change', (e) => {
        const next = String(e.target.value || '').trim();
        currentBibleOverflowMode = ['paginar', 'scroll'].includes(next) ? next : 'paginar';
        saveColorPrefs();
        applyColors(false);
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'first');
    });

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
        const header = `${inst.book_name} ${inst.chapter}:${v.number} (${formatBibleVersionTag(inst.bible_code)})`;
        const body = stripHtml(v.content);
        const text = v.title ? `${header}\n${v.title}\n${body}` : `${header}\n${body}`;
        const copied = await copyToClipboard(text);
        if (!copied) return;
        if (copyBibleTimer) clearTimeout(copyBibleTimer);
        btnCopyBibleSlide.innerHTML = '<i class="bi bi-check2"></i>';
        if (window.hmShortcuts) {
            window.hmShortcuts.setElementLabel(btnCopyBibleSlide, '¡Versículo copiado!');
        } else {
            btnCopyBibleSlide.title = '¡Versículo copiado!';
        }
        copyBibleTimer = setTimeout(() => {
            btnCopyBibleSlide.innerHTML = '<i class="bi bi-clipboard"></i>';
            if (window.hmShortcuts) {
                window.hmShortcuts.setElementLabel(btnCopyBibleSlide, 'Copiar versículo actual');
            } else {
                btnCopyBibleSlide.title = 'Copiar versículo actual';
            }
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
        if (currentBibleOverflowMode === 'paginar') {
            applyColors(false);
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep');
        } else {
            applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
        }
    });

    textShadowSwitch?.addEventListener('change', () => {
        currentTextShadow = Boolean(textShadowSwitch.checked);
        saveColorPrefs();
        applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
    });

    textShadowColorPicker?.addEventListener('input', (e) => {
        currentTextShadowColor = e.target.value;
        if (!currentTextShadow) currentTextShadow = true;
        saveColorPrefs();
        applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
    });

    textStrokeSwitch?.addEventListener('change', () => {
        currentTextStroke = Boolean(textStrokeSwitch.checked);
        saveColorPrefs();
        if (currentBibleOverflowMode === 'paginar') {
            applyColors(false);
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep');
        } else {
            applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
        }
    });

    textStrokeColorPicker?.addEventListener('input', (e) => {
        currentTextStrokeColor = e.target.value;
        if (!currentTextStroke) currentTextStroke = true;
        saveColorPrefs();
        applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
    });

    textStrokeWidthSelect?.addEventListener('change', (e) => {
        currentTextStrokeWidth = normalizeStrokeWidth(e.target.value);
        if (!currentTextStroke) currentTextStroke = true;
        saveColorPrefs();
        if (currentBibleOverflowMode === 'paginar') {
            applyColors(false);
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep');
        } else {
            applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
        }
    });

    textBoldSwitch?.addEventListener('change', () => {
        currentTextBold = Boolean(textBoldSwitch.checked);
        saveColorPrefs();
        if (currentBibleOverflowMode === 'paginar') {
            applyColors(false);
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep');
        } else {
            applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
        }
    });

    document.getElementById('btnResetStyle')?.addEventListener('click', () => {
        try {
            localStorage.removeItem(COLOR_STORAGE_KEY);
            localStorage.removeItem(BIBLE_FONT_KEY);
            localStorage.removeItem(EXT_BIBLE_FONT_KEY);
        } catch {}
        currentBgColor         = defaultConfig.bg_color || '#0f172a';
        currentTextColor       = defaultConfig.text_color || '#f8fafc';
        currentAccentColor     = isValidHexColor(defaultConfig.accent_color) ? defaultConfig.accent_color : defaultAccentForBg(currentBgColor);
        currentFontFamily      = 'system';
        currentTextShadow      = false;
        currentTextShadowColor = '#000000';
        currentTextStroke      = false;
        currentTextStrokeColor = '#000000';
        currentTextStrokeWidth = 2;
        currentTextBold        = true;
        currentBibleOverflowMode = ['paginar', 'scroll'].includes(defaultConfig.bible_overflow_mode) ? defaultConfig.bible_overflow_mode : 'paginar';
        bibleFontSize      = Number(defaultConfig.bible_font_size) || 52;
        try { syncChannel?.postMessage({ type: 'EXTERNAL_FONT_SIZE', source: 'bible', font_size: bibleFontSize, timestamp: Date.now() }); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:external-font-size', { detail: { source: 'bible', font_size: bibleFontSize } }));
        applyColors(false);
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'first');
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
        requestAnimationFrame(() => {
            if (currentBibleOverflowMode === 'paginar') {
                updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep');
            } else {
                applyVerseFontSize();
            }
        });
    });

    // Teclado configurable desde Controles por Teclado (sin interferir con atajos nativos de Windows/macOS)
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        const shortcuts = window.hmShortcuts;
        if (shortcuts ? shortcuts.isEditableTarget(e.target) : ['input', 'textarea', 'select'].includes(((e.target && e.target.tagName) || '').toLowerCase())) return;
        if (document.querySelector('.modal.show')) return;

        const isPresentation = currentViewMode === 'presentation';
        const externalOpen   = isExternalProjectorOpen();
        const match          = (action) => shortcuts && shortcuts.matches(e, action);

        if (match('bible.next') || ((isPresentation || externalOpen) && e.key === 'PageDown')) {
            e.preventDefault();
            nextSlide();
        } else if (match('bible.prev') || ((isPresentation || externalOpen) && e.key === 'PageUp')) {
            e.preventDefault();
            prevSlide();
        } else if (match('bible.restart')) {
            e.preventDefault();
            document.getElementById('btnRestart')?.click();
        } else if (match('bible.scroll_down') && (isPresentation || isBibleLiveOnExternal())) {
            e.preventDefault();
            scrollStageBy(1);
        } else if (match('bible.scroll_up') && (isPresentation || isBibleLiveOnExternal())) {
            e.preventDefault();
            scrollStageBy(-1);
        } else if (match('bible.favorite')) {
            e.preventDefault();
            document.getElementById('btnToggleBibleFavorite')?.click();
        } else if (match('bible.copy')) {
            e.preventDefault();
            document.getElementById('btnCopyBibleSlide')?.click();
        } else if (match('bible.external')) {
            e.preventDefault();
            document.getElementById('btnOpenProjectorStage')?.click();
        } else if (match('bible.fullscreen') && isPresentation) {
            e.preventDefault();
            document.getElementById('btnFullscreen')?.click();
        } else if (match('bible.search')) {
            e.preventDefault();
            const searchBtn = document.getElementById('btnOpenBibleSearch');
            if (searchBtn) {
                searchBtn.click();
            } else {
                const modalEl = document.getElementById('bibleSearchModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            }
        } else if (match('bible.toggle_mode')) {
            e.preventDefault();
            (isPresentation ? document.getElementById('btnBibleModeSimple') : document.getElementById('btnBibleModePresentation'))?.click();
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

    let lastBibleStageDim = '';
    let bibleResizeTimer = null;
    function handleBibleStageResize() {
        if (currentBibleOverflowMode === 'paginar' && stageViewport) {
            const dim = `${stageViewport.clientWidth}x${stageViewport.clientHeight}`;
            if (dim !== lastBibleStageDim && stageViewport.clientWidth > 40 && stageViewport.clientHeight > 40) {
                lastBibleStageDim = dim;
                clearTimeout(bibleResizeTimer);
                bibleResizeTimer = setTimeout(() => updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'keep'), 80);
                return;
            }
        }
        applyVerseFontSize();
    }
    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(handleBibleStageResize);
        ro.observe(stageContainer);
    } else {
        window.addEventListener('resize', handleBibleStageResize);
    }
    if (document.fonts) {
        document.fonts.ready.then(() => requestAnimationFrame(() => {
            if (currentBibleOverflowMode === 'paginar') updateStage(false, 'keep');
            else applyVerseFontSize();
        }));
        document.fonts.addEventListener?.('loadingdone', () => requestAnimationFrame(() => {
            if (currentBibleOverflowMode === 'paginar') updateStage(false, 'keep');
            else applyVerseFontSize();
        }));
    }

    // Alternar entre Vista Simple (por defecto en móvil) y Modo Presentación (por defecto en desktop)
    // Cambiar de modo nunca altera ni detiene lo que se está proyectando en la pantalla externa
    const BIBLE_SIMPLE_FONT_KEY  = `himnario_bible_simple_font_size_u${CURRENT_USER_ID}`;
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
                    Elige una Biblia, libro, capítulo y versículo arriba para comenzar la lectura.
                </div>`;
            return;
        }

        bibleSimpleTitle.innerHTML = `<i class="bi bi-file-text me-1 text-primary"></i>${escapeHtml(inst.book_name)} ${inst.chapter} (${escapeHtml(formatBibleVersionTag(inst.bible_code))})`;
        bibleSimpleBody.innerHTML = '';

        let lastSimpleTitle = '';
        inst.verses.forEach((v, idx) => {
            const cleanT = v.title ? cleanTitleText(v.title) : '';
            if (cleanT !== '' && cleanT !== lastSimpleTitle) {
                lastSimpleTitle = cleanT;
                const sec = document.createElement('div');
                sec.className = idx > 0 ? 'hm-simple-section mt-3' : 'hm-simple-section';
                sec.textContent = cleanT;
                bibleSimpleBody.appendChild(sec);
            }

            const row = document.createElement('div');
            row.className = `hm-bible-simple-verse${idx === inst.currentVerseIndex ? ' is-active' : ''}`;
            row.dataset.verseIdx = String(idx);
            const isFavSimple = isVerseFavorite(inst.bible_code, inst.book_index, inst.chapter_index, idx);
            row.innerHTML = `
                <div class="hm-bible-simple-verse-text">
                    <span class="hm-simple-slash me-2">${escapeHtml(v.number)}</span>${sanitizeVerseHtml(v.content)}
                </div>
                <div class="d-inline-flex align-items-center gap-1 flex-shrink-0">
                    <button type="button" class="hm-bible-simple-copy-btn hm-bible-simple-fav-btn ${isFavSimple ? 'text-danger opacity-100' : ''}" title="${isFavSimple ? 'Quitar de favoritos' : 'Agregar a favoritos'}" aria-label="Favorito versículo ${escapeHtml(v.number)}">
                        <i class="bi ${isFavSimple ? 'bi-heart-fill' : 'bi-heart'}"></i>
                    </button>
                    <button type="button" class="hm-bible-simple-copy-btn" title="Copiar versículo" aria-label="Copiar versículo ${escapeHtml(v.number)}">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
            `;

            row.addEventListener('click', (e) => {
                if (e.target.closest('.hm-bible-simple-copy-btn')) return;
                inst.currentVerseIndex = idx;
                saveInstancesState();
                renderInstancesBar();
                updateStage(isExternalProjectorOpen(), 'first');
                syncSelectorsToInstance(inst);
            });

            const favSimpleBtn = row.querySelector('.hm-bible-simple-fav-btn');
            favSimpleBtn?.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleBibleFavoriteForInstance(inst, idx);
            });

            const copyBtn = row.querySelector('.hm-bible-simple-copy-btn:not(.hm-bible-simple-fav-btn)');
            copyBtn?.addEventListener('click', async (e) => {
                e.stopPropagation();
                const header = `${inst.book_name} ${inst.chapter}:${v.number} (${formatBibleVersionTag(inst.bible_code)})`;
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
            btnBibleModeSimple.classList.toggle('active', isSimple);
            btnBibleModeSimple.setAttribute('aria-pressed', isSimple ? 'true' : 'false');
        }
        if (btnBibleModePres) {
            btnBibleModePres.classList.toggle('active', !isSimple);
            btnBibleModePres.setAttribute('aria-pressed', !isSimple ? 'true' : 'false');
        }

        if (!isSimple) {
            requestAnimationFrame(() => {
                if (currentBibleOverflowMode === 'paginar') {
                    updateStage(false, 'keep');
                } else {
                    applyVerseFontSize();
                }
            });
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

    window.addEventListener('beforeunload', () => {
        if (!window.__hmSkipClearOnUnload) clearExternalScreenIfBibleLive();
    });
    window.addEventListener('pagehide', () => {
        if (!window.__hmSkipClearOnUnload) clearExternalScreenIfBibleLive();
    });

    // --- Búsqueda de versículos y títulos en modal (agrega como nueva lectura) ---
    const bibleSearchModalEl = document.getElementById('bibleSearchModal');
    const bibleSearchForm    = document.getElementById('bibleSearchForm');
    const bibleSearchSelect  = document.getElementById('bibleSearchSelect');
    const bibleSearchInput   = document.getElementById('bibleSearchInput');
    const btnRunBibleSearch  = document.getElementById('btnRunBibleSearch');
    const bibleSearchStatus  = document.getElementById('bibleSearchStatus');
    const bibleSearchResults = document.getElementById('bibleSearchResults');

    bibleSearchModalEl?.addEventListener('show.bs.modal', () => {
        if (bibleSearchSelect && bibleSelect?.value) {
            bibleSearchSelect.value = bibleSelect.value;
        }
    });
    bibleSearchModalEl?.addEventListener('shown.bs.modal', () => {
        bibleSearchInput?.focus();
    });

    async function openSearchResultAsReading(bibleCode, item) {
        if (bibleInstances.length >= MAX_BIBLE_INSTANCES) {
            alert(`Has alcanzado el máximo de ${MAX_BIBLE_INSTANCES} lecturas abiertas consecutivas. Cierra alguna desde Abiertos antes de agregar otra.`);
            return;
        }
        const res  = await fetch(`${BASE_URL}/biblia/api/${encodeURIComponent(bibleCode)}/chapter/${item.book_index}/${item.chapter_index}`);
        const data = await res.json();
        if (!res.ok || !data.verses) {
            alert(data.error || 'No se pudo abrir el capítulo seleccionado.');
            return;
        }

        const newInstance = {
            id: Date.now() + Math.random(),
            bible_code: data.bible_code,
            bible_name: data.bible_name,
            book_index: Number(data.book_index),
            book_name: data.book_name,
            chapter_index: Number(data.chapter) - 1,
            chapter: data.chapter,
            verses: data.verses,
            currentVerseIndex: Math.max(0, Math.min(Number(item.verse_index || 0), data.verses.length - 1)),
        };

        bibleInstances.push(newInstance);
        activeInstanceIndex = bibleInstances.length - 1;
        saveInstancesState();
        renderInstancesBar();
        renderChapterSlides();
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen(), 'first');
        if (currentViewMode === 'simple') {
            scrollActiveSimpleVerseIntoView();
        }
        await syncSelectorsToInstance(newInstance);
        if (typeof bootstrap !== 'undefined' && bibleSearchModalEl) {
            bootstrap.Modal.getInstance(bibleSearchModalEl)?.hide();
        }
    }

    const MODAL_PAGE_SIZE       = 10;
    const bibleSearchPagWrap    = document.getElementById('bibleSearchPaginationWrap');
    const bibleSearchPagInfo    = document.getElementById('bibleSearchPaginationInfo');
    const bibleSearchPagList    = document.getElementById('bibleSearchPagination');
    let bibleSearchAllResults   = [];
    let bibleSearchActiveCode   = '';
    let bibleSearchCurrentPage  = 1;

    function renderModalPagination(wrapEl, infoEl, listEl, totalItems, currentPage, pageSize, onPageChange) {
        if (!wrapEl || !listEl) return;
        const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
        wrapEl.classList.toggle('d-none', totalItems <= pageSize);
        if (totalItems <= pageSize) return;

        const startIdx = (currentPage - 1) * pageSize + 1;
        const endIdx   = Math.min(currentPage * pageSize, totalItems);
        if (infoEl) infoEl.textContent = `Mostrando ${startIdx}–${endIdx} de ${totalItems}`;

        listEl.innerHTML = '';
        function addBtn(label, targetPage, disabled = false, active = false, ariaLabel = '') {
            const li = document.createElement('li');
            li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'page-link';
            btn.innerHTML = label;
            if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
            if (!disabled && !active && targetPage !== null) {
                btn.addEventListener('click', () => onPageChange(targetPage));
            }
            li.appendChild(btn);
            listEl.appendChild(li);
        }

        addBtn('<i class="bi bi-chevron-left"></i>', currentPage - 1, currentPage === 1, false, 'Página anterior');
        const pages = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                pages.push(p);
            } else if (pages[pages.length - 1] !== '...') {
                pages.push('...');
            }
        }
        pages.forEach(p => {
            if (p === '...') addBtn('&hellip;', null, true, false);
            else addBtn(String(p), p, false, p === currentPage);
        });
        addBtn('<i class="bi bi-chevron-right"></i>', currentPage + 1, currentPage === totalPages, false, 'Página siguiente');
    }

    function renderBibleSearchPage(page = 1) {
        if (!bibleSearchResults) return;
        const total = bibleSearchAllResults.length;
        const totalPages = Math.max(1, Math.ceil(total / MODAL_PAGE_SIZE));
        bibleSearchCurrentPage = Math.max(1, Math.min(page, totalPages));

        bibleSearchResults.innerHTML = '';
        if (total === 0) {
            bibleSearchResults.classList.add('d-none');
            bibleSearchPagWrap?.classList.add('d-none');
            return;
        }

        const start = (bibleSearchCurrentPage - 1) * MODAL_PAGE_SIZE;
        const slice = bibleSearchAllResults.slice(start, start + MODAL_PAGE_SIZE);
        slice.forEach(item => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action py-2 px-3 text-start';
            const titleBadge = item.title
                ? `<span class="badge rounded-pill ${item.matched_in === 'title' || item.matched_in === 'both' ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'text-bg-light border text-secondary'} ms-2">${formatTitleInline(item.title)}</span>`
                : '';
            btn.innerHTML = `
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                    <span>
                        <strong class="text-primary">${escapeHtml(item.book_name)} ${item.chapter}:${item.verse_number}</strong>
                        ${titleBadge}
                    </span>
                    <span class="text-muted" style="font-size: 0.74rem;"><i class="bi bi-plus-circle me-1"></i>Abrir lectura</span>
                </div>
                <div class="text-body-secondary">${escapeHtml(item.snippet)}</div>
            `;
            btn.addEventListener('click', () => openSearchResultAsReading(bibleSearchActiveCode, item));
            bibleSearchResults.appendChild(btn);
        });
        bibleSearchResults.classList.remove('d-none');

        renderModalPagination(bibleSearchPagWrap, bibleSearchPagInfo, bibleSearchPagList, total, bibleSearchCurrentPage, MODAL_PAGE_SIZE, (nextPage) => {
            renderBibleSearchPage(nextPage);
            bibleSearchModalEl?.querySelector('.modal-body')?.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    bibleSearchForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const code = bibleSearchSelect?.value || bibleSelect?.value || '';
        const q    = (bibleSearchInput?.value || '').trim();
        if (!code || q.length < 2) return;

        if (btnRunBibleSearch) {
            btnRunBibleSearch.disabled = true;
            btnRunBibleSearch.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        }
        if (bibleSearchStatus) {
            bibleSearchStatus.textContent = 'Buscando versículos...';
            bibleSearchStatus.classList.remove('d-none');
        }
        bibleSearchAllResults = [];
        bibleSearchPagWrap?.classList.add('d-none');
        if (bibleSearchResults) {
            bibleSearchResults.innerHTML = Array.from({ length: 4 }, () => `
                <div class="list-group-item placeholder-glow py-2">
                    <span class="placeholder col-3 rounded-1 mb-1"></span>
                    <span class="placeholder col-11 rounded-1 d-block mb-1" style="height: 0.78rem;"></span>
                    <span class="placeholder col-8 rounded-1 d-block" style="height: 0.78rem;"></span>
                </div>`).join('');
            bibleSearchResults.classList.remove('d-none');
        }
        window.hmLoader?.start(false);

        try {
            const res  = await fetch(`${BASE_URL}/biblia/api/${encodeURIComponent(code)}/search?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (!res.ok) {
                bibleSearchResults?.classList.add('d-none');
                if (bibleSearchStatus) bibleSearchStatus.textContent = data.error || 'No se pudo realizar la búsqueda.';
                return;
            }

            const results = Array.isArray(data.results) ? data.results : [];
            if (bibleSearchStatus) {
                if (results.length === 0) {
                    bibleSearchStatus.textContent = `Sin coincidencias para '${q}' en ${data.bible_name || code.toUpperCase()}.`;
                } else if (data.truncated) {
                    bibleSearchStatus.textContent = `Mostrando los primeros ${results.length} de ${data.total} resultados en ${data.bible_name || code.toUpperCase()}. Haz clic en uno para abrirlo como lectura.`;
                } else {
                    bibleSearchStatus.textContent = `${data.total} ${data.total === 1 ? 'resultado' : 'resultados'} en ${data.bible_name || code.toUpperCase()}. Haz clic en uno para abrirlo como lectura.`;
                }
            }

            bibleSearchActiveCode = code;
            bibleSearchAllResults = results;
            renderBibleSearchPage(1);
        } catch {
            if (bibleSearchStatus) bibleSearchStatus.textContent = 'Error de conexión al buscar en la Biblia.';
        } finally {
            window.hmLoader?.done();
            if (btnRunBibleSearch) {
                btnRunBibleSearch.disabled = false;
                btnRunBibleSearch.innerHTML = '<i class="bi bi-search me-1"></i>Buscar';
            }
        }
    });

    // --- Favoritos de versículos de Biblia (persistidos por usuario en BD) ---
    const BIBLE_FAV_URL        = <?= json_encode($baseUrl . '/biblia/api/favorite', $jsonFlags) ?>;
    const BIBLE_CSRF_TOKEN     = <?= json_encode(\App\Core\Csrf::token(), $jsonFlags) ?>;
    let bibleFavorites         = <?= $bibleFavoritesJson ?>;
    const btnOpenBibleFavs     = document.getElementById('btnOpenBibleFavorites');
    const bibleFavsBadge       = document.getElementById('bibleFavoritesBadge');
    const bibleFavsModalEl     = document.getElementById('bibleFavoritesModal');
    const bibleFavsFilter      = document.getElementById('bibleFavoritesFilter');
    const bibleFavsList        = document.getElementById('bibleFavoritesList');
    const btnToggleBibleFav    = document.getElementById('btnToggleBibleFavorite');
    let favRequestBusy         = false;

    function getFavKey(code, bookIdx, chapterIdx, verseIdx) {
        return `${String(code || '').toLowerCase()}:${Number(bookIdx)}:${Number(chapterIdx)}:${Number(verseIdx)}`;
    }

    function isVerseFavorite(code, bookIdx, chapterIdx, verseIdx) {
        const key = getFavKey(code, bookIdx, chapterIdx, verseIdx);
        return bibleFavorites.some(f => getFavKey(f.biblia_codigo, f.libro_index, f.capitulo_index, f.versiculo_index) === key);
    }

    function syncStageFavoriteButton() {
        if (!btnToggleBibleFav) return;
        const inst = getActiveInstance();
        const v    = inst?.verses?.[inst.currentVerseIndex];
        if (!inst || !v) {
            btnToggleBibleFav.disabled = true;
            btnToggleBibleFav.innerHTML = '<i class="bi bi-heart"></i>';
            return;
        }
        const isFav = isVerseFavorite(inst.bible_code, inst.book_index, inst.chapter_index, inst.currentVerseIndex);
        btnToggleBibleFav.disabled = false;
        btnToggleBibleFav.innerHTML = `<i class="bi ${isFav ? 'bi-heart-fill text-danger' : 'bi-heart'}"></i>`;
        const favLabel = isFav ? 'Quitar versículo de favoritos' : 'Agregar versículo a favoritos';
        if (window.hmShortcuts) {
            window.hmShortcuts.setElementLabel(btnToggleBibleFav, favLabel);
        } else {
            btnToggleBibleFav.title = favLabel;
        }
        btnToggleBibleFav.setAttribute('aria-label', favLabel);
    }

    const bibleFavsPagWrap   = document.getElementById('bibleFavoritesPaginationWrap');
    const bibleFavsPagInfo   = document.getElementById('bibleFavoritesPaginationInfo');
    const bibleFavsPagList   = document.getElementById('bibleFavoritesPagination');
    let bibleFavsCurrentPage = 1;

    function renderBibleFavoritesModal(resetPage = false) {
        if (!bibleFavsList) return;
        const norm = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const term = norm((bibleFavsFilter?.value || '').trim());
        const filtered = bibleFavorites.filter(f => {
            if (!term) return true;
            const hay = norm(`${f.libro_nombre} ${f.capitulo}:${f.versiculo} ${f.biblia_codigo} ${formatBibleVersionTag(f.biblia_codigo)} ${f.extracto || ''}`);
            return hay.includes(term);
        });

        const totalPages = Math.max(1, Math.ceil(filtered.length / MODAL_PAGE_SIZE));
        bibleFavsCurrentPage = resetPage ? 1 : Math.max(1, Math.min(bibleFavsCurrentPage, totalPages));

        bibleFavsList.innerHTML = '';
        if (filtered.length === 0) {
            bibleFavsList.innerHTML = `<div class="list-group-item text-center text-muted py-4">${bibleFavorites.length === 0 ? 'Aún no tienes versículos guardados en favoritos.' : 'Sin coincidencias en tus favoritos.'}</div>`;
            bibleFavsPagWrap?.classList.add('d-none');
            return;
        }

        const start = (bibleFavsCurrentPage - 1) * MODAL_PAGE_SIZE;
        const slice = filtered.slice(start, start + MODAL_PAGE_SIZE);
        slice.forEach(fav => {
            const row = document.createElement('div');
            row.className = 'list-group-item list-group-item-action py-2 px-3 d-flex align-items-start justify-content-between gap-2';
            row.style.cursor = 'pointer';
            row.innerHTML = `
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <strong class="text-primary">${escapeHtml(fav.libro_nombre)} ${fav.capitulo}:${fav.versiculo}</strong>
                        <span class="badge rounded-pill text-bg-light border text-secondary" style="font-size: 0.68rem;">${escapeHtml(formatBibleVersionTag(fav.biblia_codigo))}</span>
                    </div>
                    ${fav.extracto ? `<div class="text-body-secondary">${escapeHtml(fav.extracto)}</div>` : ''}
                </div>
                <button type="button" class="hm-back-btn is-favorite flex-shrink-0 hm-fav-remove-btn" title="Quitar de favoritos" aria-label="Quitar de favoritos">
                    <i class="bi bi-heart-fill"></i>
                </button>
            `;

            row.addEventListener('click', async (e) => {
                if (e.target.closest('.hm-fav-remove-btn')) return;
                await openSearchResultAsReading(fav.biblia_codigo, {
                    book_index: fav.libro_index,
                    chapter_index: fav.capitulo_index,
                    verse_index: fav.versiculo_index,
                });
                if (typeof bootstrap !== 'undefined' && bibleFavsModalEl) {
                    bootstrap.Modal.getInstance(bibleFavsModalEl)?.hide();
                }
            });

            row.querySelector('.hm-fav-remove-btn')?.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleBibleFavoritePayload(fav);
            });

            bibleFavsList.appendChild(row);
        });

        renderModalPagination(bibleFavsPagWrap, bibleFavsPagInfo, bibleFavsPagList, filtered.length, bibleFavsCurrentPage, MODAL_PAGE_SIZE, (nextPage) => {
            bibleFavsCurrentPage = nextPage;
            renderBibleFavoritesModal(false);
            bibleFavsModalEl?.querySelector('.modal-body')?.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    function syncBibleFavoritesUI() {
        const count = bibleFavorites.length;
        if (bibleFavsBadge) {
            bibleFavsBadge.textContent = String(count);
            bibleFavsBadge.classList.toggle('d-none', count === 0);
        }
        if (btnOpenBibleFavs) {
            btnOpenBibleFavs.classList.toggle('is-favorite', count > 0);
            const icon = btnOpenBibleFavs.querySelector('i');
            if (icon) icon.className = count > 0 ? 'bi bi-heart-fill' : 'bi bi-heart';
        }
        syncStageFavoriteButton();
        const inst = getActiveInstance();
        if (inst) {
            document.querySelectorAll('#chapterSlidesList .hm-slide-item').forEach((el, idx) => {
                const favIcon = el.querySelector('.hm-slide-fav-icon');
                if (favIcon) {
                    favIcon.classList.toggle('d-none', !isVerseFavorite(inst.bible_code, inst.book_index, inst.chapter_index, idx));
                }
            });
            document.querySelectorAll('#bibleSimpleBody .hm-bible-simple-verse').forEach((el) => {
                const idx    = Number(el.dataset.verseIdx);
                const favBtn = el.querySelector('.hm-bible-simple-fav-btn');
                if (!favBtn) return;
                const isFav = isVerseFavorite(inst.bible_code, inst.book_index, inst.chapter_index, idx);
                favBtn.classList.toggle('text-danger', isFav);
                favBtn.classList.toggle('opacity-100', isFav);
                favBtn.title = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
                favBtn.innerHTML = `<i class="bi ${isFav ? 'bi-heart-fill' : 'bi-heart'}"></i>`;
            });
        }
        renderBibleFavoritesModal();
    }

    async function toggleBibleFavoritePayload(favData) {
        if (favRequestBusy) return;
        favRequestBusy = true;
        try {
            const formData = new FormData();
            formData.append('_token', BIBLE_CSRF_TOKEN);
            formData.append('biblia_codigo', String(favData.biblia_codigo || ''));
            formData.append('libro_index', String(favData.libro_index));
            formData.append('libro_nombre', String(favData.libro_nombre || ''));
            formData.append('capitulo_index', String(favData.capitulo_index));
            formData.append('capitulo', String(favData.capitulo));
            formData.append('versiculo_index', String(favData.versiculo_index));
            formData.append('versiculo', String(favData.versiculo));
            formData.append('extracto', String(favData.extracto || ''));

            const res  = await fetch(BIBLE_FAV_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': BIBLE_CSRF_TOKEN, 'Accept': 'application/json' },
                body: formData,
            });
            const data = await res.json();
            if (res.ok && data.ok && Array.isArray(data.favorites)) {
                bibleFavorites = data.favorites;
                syncBibleFavoritesUI();
            }
        } catch {
            // Ignorar error transitorio de red
        } finally {
            favRequestBusy = false;
        }
    }

    function toggleBibleFavoriteForInstance(inst, verseIdx) {
        if (!inst || !inst.verses?.[verseIdx]) return;
        const v = inst.verses[verseIdx];
        const plain = stripHtml(v.content);
        toggleBibleFavoritePayload({
            biblia_codigo: inst.bible_code,
            libro_index: inst.book_index,
            libro_nombre: inst.book_name,
            capitulo_index: inst.chapter_index,
            capitulo: inst.chapter,
            versiculo_index: verseIdx,
            versiculo: v.number,
            extracto: plain.length > 220 ? plain.slice(0, 220) + '…' : plain,
        });
    }

    btnToggleBibleFav?.addEventListener('click', () => {
        const inst = getActiveInstance();
        if (inst) toggleBibleFavoriteForInstance(inst, inst.currentVerseIndex);
    });
    bibleFavsFilter?.addEventListener('input', () => renderBibleFavoritesModal(true));
    bibleFavsModalEl?.addEventListener('show.bs.modal', () => renderBibleFavoritesModal(true));

    loadInstancesState();
    applyBibleSimpleFontSize();
    applyColors(false);
    renderInstancesBar();
    renderChapterSlides();
    setBibleViewMode(currentViewMode);
    syncBibleFavoritesUI();

    const remoteAutoProject = new URLSearchParams(window.location.search).get('remote_project') === '1';
    const restored = getActiveInstance();
    if (restored) {
        updateStage(remoteAutoProject);
        syncSelectorsToInstance(restored);
    } else {
        startNewReading(true);
    }
})();
</script>
<?php endif; ?>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

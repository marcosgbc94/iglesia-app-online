<?php
$scriptDir     = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl       = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$canEdit       = \App\Core\Auth::hasRole(['Administrador', 'Editor']);
$isAdmin       = \App\Core\Auth::hasRole(['Administrador']);
$currentUserId = \App\Core\Auth::id();
$showDeleted   = !empty($showDeleted) && $isAdmin;
$showDrafts    = !$showDeleted && !empty($showDrafts) && $canEdit;
$mode          = (string) ($mode ?? ($showDeleted ? 'deleted' : ($showDrafts ? 'drafts' : 'active')));
$deletedCount  = (int) ($deletedCount ?? 0);
$draftCount    = (int) ($draftCount ?? 0);
$showBulkCol   = !$showDeleted && !$showDrafts;
$favoriteMap   = array_flip(array_map('intval', $favoriteIds ?? []));

$pagination = is_array($pagination ?? null) ? $pagination : [
    'page'        => 1,
    'per_page'    => 20,
    'total'       => count($songs),
    'total_pages' => 1,
];
$totalSongs = (int) ($pagination['total'] ?? count($songs));

$facets         = is_array($facets ?? null) ? $facets : [];
$letterCounts   = is_array($facets['letter_counts'] ?? null) ? $facets['letter_counts'] : [];
$favoritesCount = (int) ($facets['favorites_count'] ?? 0);
$notesCount     = (int) ($facets['notes_count'] ?? 0);
$facetOptions   = is_array($facets['options'] ?? null) ? $facets['options'] : [];

$alphabet = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'Ñ', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
$formatSongTitle = static fn(string $rawTitle): string => \App\Core\TextFormat::songTitle($rawTitle);

$songsIndexJsPath = dirname(__DIR__, 2) . '/public/assets/js/songs-index.js';
$songsIndexJsVer  = is_file($songsIndexJsPath) ? (string) filemtime($songsIndexJsPath) : '1';

ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title">
            <?php if ($showDeleted): ?>
                <i class="bi bi-trash3 me-2 text-danger"></i>Canciones Eliminadas
            <?php elseif ($showDrafts): ?>
                <i class="bi bi-file-earmark-text me-2 text-warning-emphasis"></i>Borradores
            <?php else: ?>
                <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="26" height="26" class="me-2 align-text-bottom" style="object-fit: contain;">Himnario
            <?php endif; ?>
        </h1>
        <p class="text-muted small mb-0" id="visibleSongsCount"><?= $totalSongs ?> <?= $totalSongs === 1 ? 'canción disponible' : 'canciones disponibles' ?></p>
    </div>

    <?php
    $globalChurchQuery = (!empty($isSuperAdmin) && empty($activeChurchId) && !empty($selectedChurchId))
        ? 'church_id=' . (int) $selectedChurchId
        : '';
    $songsBaseLink    = $baseUrl . '/songs' . ($globalChurchQuery !== '' ? '?' . $globalChurchQuery : '');
    $songsDraftsLink  = $baseUrl . '/songs?borradores=1' . ($globalChurchQuery !== '' ? '&' . $globalChurchQuery : '');
    $songsDeletedLink = $baseUrl . '/songs?eliminadas=1' . ($globalChurchQuery !== '' ? '&' . $globalChurchQuery : '');
    ?>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($showDeleted || $showDrafts): ?>
            <a href="<?= htmlspecialchars($songsBaseLink, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm" title="Volver a canciones activas">
                <i class="bi bi-arrow-left me-1"></i>Ver activas
            </a>
        <?php else: ?>
            <?php if ($canEdit && $draftCount > 0): ?>
                <a href="<?= htmlspecialchars($songsDraftsLink, ENT_QUOTES, 'UTF-8') ?>"
                   class="btn hm-btn-deleted-ghost btn-sm d-inline-flex align-items-center"
                   title="Ver borradores guardados"
                   aria-label="Borradores">
                    <i class="bi bi-file-earmark-text"></i>
                    <span class="d-none d-md-inline ms-1">Borradores</span>
                    <span class="badge hm-badge-count ms-1"><?= $draftCount ?></span>
                </a>
            <?php endif; ?>
            <?php if ($isAdmin && $deletedCount > 0): ?>
                <a href="<?= htmlspecialchars($songsDeletedLink, ENT_QUOTES, 'UTF-8') ?>"
                   class="btn hm-btn-deleted-ghost btn-sm d-inline-flex align-items-center"
                   title="Ver canciones eliminadas"
                   aria-label="Eliminadas">
                    <i class="bi bi-trash3"></i>
                    <span class="d-none d-md-inline ms-1">Eliminadas</span>
                    <span class="badge hm-badge-count ms-1"><?= $deletedCount ?></span>
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($canEdit && !$showDeleted): ?>
            <a href="<?= htmlspecialchars($baseUrl . '/songs/create', ENT_QUOTES, 'UTF-8') ?>"
               id="btnNewSong"
               class="btn btn-primary btn-sm d-inline-flex align-items-center"
               title="Nueva Canción"
               data-shortcut-action="songs.new_song"
               data-shortcut-label="Nueva Canción"
               aria-label="Nueva Canción">
                <i class="bi bi-plus-lg"></i>
                <span class="d-none d-md-inline ms-1">Nueva Canción</span>
                <kbd class="hm-kbd-inline hm-kbd-inline-primary d-none d-lg-inline-flex ms-2" data-shortcut-badge></kbd>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($showDeleted): ?>
    <div class="alert alert-warning py-2 small d-flex align-items-center gap-2">
        <i class="bi bi-info-circle"></i>
        <span>Estás viendo las canciones eliminadas. Puedes abrir su visor normalmente o presionar <strong>Restablecer</strong> para devolverlas al himnario activo.</span>
    </div>
<?php elseif ($showDrafts): ?>
    <div class="alert alert-warning py-2 small d-flex align-items-center gap-2">
        <i class="bi bi-file-earmark-text"></i>
        <span>Estos borradores no aparecen en el himnario, buscadores ni estadísticas. Ábrelos para editarlos y presiona <strong>Publicar Canción</strong> cuando estén listos.</span>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-column gap-3">
        <div class="hm-songs-toolbar">
            <?php if (!empty($isSuperAdmin) && empty($activeChurchId) && !empty($churches)): ?>
                <div class="hm-songs-church-filter">
                    <form method="GET" action="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="m-0 hm-filter-church">
                        <?php if ($showDrafts): ?><input type="hidden" name="borradores" value="1"><?php endif; ?>
                        <?php if ($showDeleted): ?><input type="hidden" name="eliminadas" value="1"><?php endif; ?>
                        <div class="hm-church-select">
                            <i class="bi bi-buildings hm-church-select-icon" aria-hidden="true"></i>
                            <select name="church_id" class="form-select form-select-sm" aria-label="Seleccionar iglesia del himnario" onchange="this.form.submit()">
                                <?php foreach ($churches as $chOpt): ?>
                                    <option value="<?= (int) $chOpt['id'] ?>" <?= (int) ($selectedChurchId ?? 0) === (int) $chOpt['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) $chOpt['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
            <div class="hm-songs-search-row">
                <div class="hm-songs-search-wrap">
                    <div class="hm-pill-search-combo">
                        <select id="songSearchField" class="form-select form-select-sm hm-pill-combo-field" aria-label="Campo de búsqueda" title="Filtrar búsqueda por campo">
                            <option value="" selected>Todos</option>
                            <option value="code">Código</option>
                            <option value="title">Título</option>
                            <option value="tone">Tono</option>
                            <option value="author">Autor</option>
                            <option value="topic">Tópico</option>
                            <option value="type">Tipo</option>
                            <option value="language">Idioma</option>
                            <option value="content">Contenido</option>
                        </select>
                        <div class="hm-pill-combo-input-wrap has-kbd-hint">
                            <i class="bi bi-search hm-pill-combo-icon" aria-hidden="true"></i>
                            <input type="search" id="songSearch" class="form-control form-control-sm" placeholder="Buscar por código, título, tono, autor, tópico, tipo o idioma..." data-shortcut-action="songs.focus_search" data-shortcut-label="Enfocar buscador de canciones" autocomplete="off">
                            <select id="songSearchValueSelect" class="form-select form-select-sm d-none" aria-label="Filtrar por opción"></select>
                            <button type="button" id="songSearchKbdHint" class="hm-search-kbd-hint d-none d-lg-inline-flex" tabindex="-1" aria-label="Atajo del buscador" title="Enfocar buscador">
                                <kbd id="songSearchKbdKey" data-shortcut-badge="songs.focus_search"></kbd>
                            </button>
                        </div>
                    </div>
                </div>
                <?php if ($showBulkCol): ?>
                    <button type="button"
                            id="btnOpenSetlist"
                            class="btn hm-btn-deleted-ghost btn-sm text-nowrap d-inline-flex align-items-center flex-shrink-0 ms-auto"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#setlistOffcanvas"
                            aria-controls="setlistOffcanvas"
                            title="Abrir lista de culto y exportación"
                            data-shortcut-action="songs.open_export"
                            data-shortcut-label="Abrir lista de culto y exportación"
                            aria-label="Lista de culto">
                        <i class="bi bi-music-note-list"></i>
                        <span class="d-none d-md-inline ms-1">Lista de culto</span>
                        <kbd class="hm-kbd-inline d-none d-lg-inline-flex ms-2" data-shortcut-badge></kbd>
                        <span class="badge hm-badge-count hm-setlist-count ms-1">0</span>
                    </button>
                    <?php if (!empty($canExportJs)): ?>
                        <form id="exportAllForm" action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="d-none">
                            <?= \App\Core\Csrf::field() ?>
                            <input type="hidden" name="export_all" value="1">
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <p id="searchContentStatus" class="small text-muted mb-0 d-none"></p>

        <!-- Filtro rápido por letra inicial del código, favoritos y notas -->
        <div class="hm-letter-bar" role="group" aria-label="Filtrar canciones por letra inicial del código, favoritos o notas">
            <button type="button" class="hm-letter-btn hm-letter-all active" data-letter="">Todas</button>
            <?php if (!$showDeleted && !$showDrafts): ?>
                <button type="button"
                        id="btnFilterFavorites"
                        class="hm-letter-btn hm-letter-fav"
                        title="Mostrar solo mis canciones favoritas"
                        aria-label="Favoritos"
                        aria-pressed="false">
                    <i class="bi bi-heart-fill"></i><span id="favoritesFilterCount" class="ms-1<?= $favoritesCount > 0 ? '' : ' d-none' ?>"><?= $favoritesCount > 0 ? $favoritesCount : '' ?></span>
                </button>
                <button type="button"
                        id="btnFilterNotes"
                        class="hm-letter-btn hm-letter-notes"
                        title="Mostrar solo notas"
                        aria-label="Notas"
                        aria-pressed="false">
                    <i class="bi bi-sticky-fill"></i><span id="notesFilterCount" class="ms-1<?= $notesCount > 0 ? '' : ' d-none' ?>"><?= $notesCount > 0 ? $notesCount : '' ?></span>
                </button>
            <?php endif; ?>
            <?php foreach ($alphabet as $letter): ?>
                <?php
                $count = (int) ($letterCounts[$letter] ?? 0);
                if ($count === 0) {
                    continue;
                }
                $btnTitle = "Ver códigos que empiezan con {$letter} ({$count})";
                ?>
                <button type="button"
                        class="hm-letter-btn"
                        data-letter="<?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?>"
                        title="<?= htmlspecialchars($btnTitle, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($showBulkCol): ?>
        <form id="repertoireForm" action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST">
            <?= \App\Core\Csrf::field() ?>
            <div id="repertoireHiddenInputs"></div>
    <?php endif; ?>

        <div class="table-responsive hm-table-scroll">
            <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-wide hm-songs-table" id="songsTable">
                <thead>
                    <tr>
                        <?php if ($showBulkCol): ?>
                            <th style="width: 38px;" class="text-center hm-col-check">
                                <input class="form-check-input" type="checkbox" id="selectAllVisible" title="Seleccionar visibles">
                            </th>
                        <?php endif; ?>
                        <th class="hm-col-title">Canción</th>
                        <th style="width: 68px;" class="text-center d-none d-md-table-cell">Pág.</th>
                        <th style="width: 68px;" class="text-center d-none d-md-table-cell">N°</th>
                        <th style="width: 84px;" class="d-none d-md-table-cell">Tono</th>
                        <th style="width: 110px;" class="d-none d-md-table-cell">Tipo</th>
                        <th style="min-width: 150px;" class="d-none d-md-table-cell">Autor / Intérprete</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($songs)): ?>
                        <tr>
                            <td colspan="<?= $showBulkCol ? 8 : 7 ?>" class="text-center text-muted py-4">
                                <?= $showDeleted ? 'No hay canciones eliminadas.' : ($showDrafts ? 'No hay borradores guardados.' : 'No hay canciones registradas aún.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($songs as $s): ?>
                            <?php
                            $isFav          = !$showDeleted && !$showDrafts && isset($favoriteMap[(int) $s['id']]);
                            $formattedTitle = $formatSongTitle((string) $s['titulo']);
                            ?>
                            <tr class="song-row"
                                data-song-id="<?= (int) $s['id'] ?>"
                                data-song-pagina="<?= !empty($s['pagina']) ? (int) $s['pagina'] : '' ?>"
                                data-song-numero="<?= !empty($s['numero']) ? (int) $s['numero'] : '' ?>"
                                data-is-favorite="<?= $isFav ? '1' : '0' ?>"
                                data-search-code="<?= htmlspecialchars((string) ($s['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-tone="<?= htmlspecialchars((string) ($s['tono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-type="<?= htmlspecialchars((string) ($s['tipo_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <?php if ($showBulkCol): ?>
                                    <td class="text-center hm-col-check">
                                        <input class="form-check-input song-checkbox" type="checkbox" value="<?= (int) $s['id'] ?>">
                                    </td>
                                <?php endif; ?>
                                <td class="hm-col-title">
                                    <div class="fw-semibold d-flex flex-wrap align-items-center gap-1">
                                        <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                           class="hm-song-title-link text-decoration-none"
                                           title="Abrir presentación">
                                            <span><?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?></span>
                                        </a>
                                        <?php if ((int) ($s['borrador'] ?? 0) === 1): ?>
                                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-normal" style="font-size: 0.68rem;">
                                                <i class="bi bi-file-earmark-text me-1"></i>Borrador
                                            </span>
                                            <?php if ($isAdmin): ?>
                                                <?php
                                                $draftOwnerName  = trim((string) ($s['creado_por_nombre'] ?? ''));
                                                $draftOwnerUser  = trim((string) ($s['creado_por_usuario'] ?? ''));
                                                $draftOwnerLabel = $draftOwnerName !== ''
                                                    ? ($draftOwnerUser !== '' ? "{$draftOwnerName} (@{$draftOwnerUser})" : $draftOwnerName)
                                                    : ($draftOwnerUser !== '' ? "@{$draftOwnerUser}" : 'Sin usuario');
                                                ?>
                                                <span class="badge rounded-pill bg-body-tertiary text-body-secondary border fw-normal" style="font-size: 0.68rem;" title="Propietario del borrador">
                                                    <i class="bi bi-person me-1"></i><?= htmlspecialchars($draftOwnerLabel, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ((int) ($s['visible'] ?? 1) === 0): ?>
                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border fw-normal" style="font-size: 0.68rem;" title="Solo visible para el creador y el Administrador">
                                                <i class="bi bi-eye-slash me-1"></i>Oculta
                                            </span>
                                        <?php endif; ?>
                                        <?php if ((int) ($s['dominio_publico'] ?? 0) === 1): ?>
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal" style="font-size: 0.68rem;" title="Obra marcada como Dominio público">
                                                <i class="bi bi-globe2 me-1"></i>Dominio público
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-md-none hm-song-mobile-meta mt-1">
                                        <?php if (!empty($s['tono'])): ?>
                                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                                                <?= htmlspecialchars($s['tono'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="badge rounded-pill text-bg-light border text-secondary">
                                            <?= htmlspecialchars($s['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if (!empty($s['autores'])): ?>
                                            <span class="text-muted text-truncate hm-song-mobile-author"><?= htmlspecialchars($s['autores'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($s['tags_meta']) || !empty($s['tags'])): ?>
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            <?php
                                            $tagEntries = !empty($s['tags_meta'])
                                                ? explode('||', (string) $s['tags_meta'])
                                                : explode(', ', (string) $s['tags']);
                                            foreach ($tagEntries as $rawEntry):
                                                $parts    = explode('::', $rawEntry, 2);
                                                $tagLabel = trim($parts[0] ?? '');
                                                $tagColor = $parts[1] ?? 'primary';
                                                if ($tagLabel === '') continue;
                                                $tagCls   = \App\Repositories\TagRepository::badgeClasses($tagColor);
                                            ?>
                                                <span class="badge rounded-pill <?= $tagCls ?> fw-normal" style="font-size: 0.7rem;">#<?= htmlspecialchars($tagLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="hm-lyrics-match-snippet small text-primary-emphasis fst-italic mt-1 d-none"></div>
                                </td>
                                <td class="text-center text-nowrap small text-muted d-none d-md-table-cell">
                                    <?= !empty($s['pagina']) ? (int) $s['pagina'] : '—' ?>
                                </td>
                                <td class="text-center text-nowrap small text-muted d-none d-md-table-cell">
                                    <?= !empty($s['numero']) ? (int) $s['numero'] : '—' ?>
                                </td>
                                <td class="text-nowrap d-none d-md-table-cell">
                                    <?php if (!empty($s['tono'])): ?>
                                        <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                                            <?= htmlspecialchars($s['tono'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap d-none d-md-table-cell">
                                    <span class="badge rounded-pill text-bg-light border text-secondary">
                                        <?= htmlspecialchars($s['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="small text-muted d-none d-md-table-cell">
                                    <?= !empty($s['autores']) ? htmlspecialchars((string) $s['autores'], ENT_QUOTES, 'UTF-8') : '—' ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php
                                    $songChurchId         = (int) ($s['id_iglesia'] ?? 0);
                                    $songTargetKey        = $songChurchId > 0 ? (string) $songChurchId : 'personal';
                                    $rowHasTransferTarget = false;
                                    if (!$showDeleted && !empty($transferTargets)) {
                                        foreach ($transferTargets as $tCh) {
                                            if ((string) ($tCh['id'] ?? '') !== $songTargetKey) {
                                                $rowHasTransferTarget = true;
                                                break;
                                            }
                                        }
                                    }
                                    $isOwner      = $currentUserId !== null && (int) ($s['usuario_cre'] ?? 0) === $currentUserId;
                                    $canEditRow   = !$showDeleted && $canEdit && ((int) $s['editable'] === 1 || $isAdmin || $isOwner);
                                    $canDeleteRow = !$showDeleted && $canEdit && ((int) $s['eliminable'] === 1 || $isAdmin || $isOwner);
                                    ?>
                                    <!-- Acciones en escritorio / tablet -->
                                    <div class="d-none d-md-inline-flex align-items-center gap-1">
                                        <button type="button"
                                                class="hm-back-btn btn-preview-song"
                                                data-song-id="<?= (int) $s['id'] ?>"
                                                data-song-title="<?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?>"
                                                data-bs-toggle="offcanvas"
                                                data-bs-target="#songPreviewOffcanvas"
                                                aria-controls="songPreviewOffcanvas"
                                                title="Vista previa"
                                                aria-label="Vista previa">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <?php if (!$showDeleted && !$showDrafts): ?>
                                            <button type="button"
                                                    class="hm-back-btn hm-fav-btn <?= $isFav ? 'is-favorite' : '' ?>"
                                                    data-fav-song-id="<?= (int) $s['id'] ?>"
                                                    aria-pressed="<?= $isFav ? 'true' : 'false' ?>"
                                                    title="<?= $isFav ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>">
                                                <i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($showDeleted && $isAdmin): ?>
                                            <button type="submit"
                                                    form="hmSingleActionForm"
                                                    formaction="<?= htmlspecialchars($baseUrl . '/songs/restore/' . (int) $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                    class="btn btn-success btn-sm"
                                                    title="Restablecer canción al himnario activo"
                                                    data-confirm="¿Restablecer esta canción al himnario activo?"
                                                    data-confirm-title="Restablecer canción"
                                                    data-confirm-ok="Restablecer"
                                                    data-confirm-variant="success">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer
                                            </button>
                                        <?php else: ?>
                                            <?php if ($rowHasTransferTarget): ?>
                                                <button type="button"
                                                        class="hm-back-btn btn-transfer-song"
                                                        data-song-id="<?= (int) $s['id'] ?>"
                                                        data-song-title="<?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-song-target-key="<?= htmlspecialchars($songTargetKey, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#transferSongModal"
                                                        title="Copiar a otro espacio"
                                                        aria-label="Copiar a otro espacio">
                                                    <i class="bi bi-arrow-left-right"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($canEditRow): ?>
                                                <a href="<?= htmlspecialchars($baseUrl . '/songs/edit/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                   class="hm-back-btn hm-back-btn-primary" title="Editar" aria-label="Editar">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($canDeleteRow): ?>
                                                <button type="submit"
                                                        form="hmSingleActionForm"
                                                        formaction="<?= htmlspecialchars($baseUrl . '/songs/delete/' . (int) $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                        class="hm-back-btn hm-back-btn-danger"
                                                        title="Eliminar" aria-label="Eliminar"
                                                        data-confirm="¿Seguro que deseas eliminar esta canción?"
                                                        data-confirm-title="Eliminar canción"
                                                        data-confirm-ok="Eliminar"
                                                        data-confirm-variant="danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Menú de tres puntos en móvil -->
                                    <div class="dropdown d-inline-block d-md-none">
                                        <button type="button"
                                                class="hm-back-btn"
                                                data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                aria-expanded="false"
                                                aria-label="Acciones de canción"
                                                title="Acciones">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item d-flex align-items-center gap-2 btn-preview-song"
                                                        data-song-id="<?= (int) $s['id'] ?>"
                                                        data-song-title="<?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-bs-toggle="offcanvas"
                                                        data-bs-target="#songPreviewOffcanvas"
                                                        aria-controls="songPreviewOffcanvas">
                                                    <i class="bi bi-eye text-muted"></i>
                                                    <span>Vista previa</span>
                                                </button>
                                            </li>
                                            <?php if (!$showDeleted && !$showDrafts): ?>
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item d-flex align-items-center gap-2 hm-fav-btn <?= $isFav ? 'is-favorite' : '' ?>"
                                                            data-fav-song-id="<?= (int) $s['id'] ?>"
                                                            aria-pressed="<?= $isFav ? 'true' : 'false' ?>">
                                                        <i class="bi <?= $isFav ? 'bi-heart-fill text-danger' : 'bi-heart text-muted' ?>"></i>
                                                        <span class="hm-fav-label"><?= $isFav ? 'Quitar de favoritos' : 'Agregar a favoritos' ?></span>
                                                    </button>
                                                </li>
                                            <?php endif; ?>
                                            <?php if ($showDeleted && $isAdmin): ?>
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <button type="submit"
                                                            form="hmSingleActionForm"
                                                            formaction="<?= htmlspecialchars($baseUrl . '/songs/restore/' . (int) $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                            class="dropdown-item d-flex align-items-center gap-2 text-success"
                                                            data-confirm="¿Restablecer esta canción al himnario activo?"
                                                            data-confirm-title="Restablecer canción"
                                                            data-confirm-ok="Restablecer"
                                                            data-confirm-variant="success">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                        <span>Restablecer</span>
                                                    </button>
                                                </li>
                                            <?php else: ?>
                                                <?php if ($rowHasTransferTarget): ?>
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item d-flex align-items-center gap-2 btn-transfer-song"
                                                                data-song-id="<?= (int) $s['id'] ?>"
                                                                data-song-title="<?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?>"
                                                                data-song-target-key="<?= htmlspecialchars($songTargetKey, ENT_QUOTES, 'UTF-8') ?>"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#transferSongModal">
                                                            <i class="bi bi-arrow-left-right text-muted"></i>
                                                            <span>Copiar a otro espacio</span>
                                                        </button>
                                                    </li>
                                                <?php endif; ?>
                                                <?php if ($canEditRow): ?>
                                                    <li>
                                                        <a href="<?= htmlspecialchars($baseUrl . '/songs/edit/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                           class="dropdown-item d-flex align-items-center gap-2 text-primary">
                                                            <i class="bi bi-pencil-square"></i>
                                                            <span>Editar</span>
                                                        </a>
                                                    </li>
                                                <?php endif; ?>
                                                <?php if ($canDeleteRow): ?>
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li>
                                                        <button type="submit"
                                                                form="hmSingleActionForm"
                                                                formaction="<?= htmlspecialchars($baseUrl . '/songs/delete/' . (int) $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                                class="dropdown-item d-flex align-items-center gap-2 text-danger"
                                                                data-confirm="¿Seguro que deseas eliminar esta canción?"
                                                                data-confirm-title="Eliminar canción"
                                                                data-confirm-ok="Eliminar"
                                                                data-confirm-variant="danger">
                                                            <i class="bi bi-trash"></i>
                                                            <span>Eliminar</span>
                                                        </button>
                                                    </li>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php if ($showBulkCol): ?>
        </form>
    <?php endif; ?>

    <div id="songsPaginationFooter" class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-2<?= $totalSongs === 0 ? ' d-none' : '' ?>">
        <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 small text-muted">
            <span id="paginationInfo"></span>
            <div class="d-inline-flex align-items-center gap-1 ms-md-2">
                <label for="pageSizeSelect" class="mb-0">Por página:</label>
                <select id="pageSizeSelect" class="form-select form-select-sm" style="width: auto;">
                    <option value="20" selected>20</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        <nav aria-label="Paginación del listado de canciones">
            <ul id="songsPagination" class="pagination pagination-sm flex-wrap justify-content-center mb-0"></ul>
        </nav>
    </div>
</div>

<!-- Formulario único reutilizable para eliminar o restablecer canciones -->
<?php if (($showDeleted && $isAdmin) || $canEdit): ?>
    <form id="hmSingleActionForm" method="POST" class="d-none">
        <?= \App\Core\Csrf::field() ?>
        <?php if ($showDeleted && $isAdmin): ?>
            <input type="hidden" name="redirect" value="deleted">
        <?php endif; ?>
    </form>
<?php endif; ?>

<?php if (!$showDeleted && !empty($transferTargets)): ?>
<div class="modal fade" id="transferSongModal" tabindex="-1" aria-labelledby="transferSongModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="transferSongForm" action="<?= htmlspecialchars($baseUrl . '/songs/transfer-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="modal-content">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="redirect" value="<?= $showDrafts ? 'drafts' : 'songs' ?>">
            <div id="transferBulkInputs"></div>
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold" id="transferSongModalLabel">
                    <i class="bi bi-arrow-left-right me-2 text-primary"></i>Copiar alabanza a otro espacio
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small mb-3" id="transferSongSummary"></p>
                <div class="mb-3">
                    <label for="transfer_target_church_id" class="form-label small fw-semibold">Destino *</label>
                    <select class="form-select" id="transfer_target_church_id" name="target_church_id" required></select>
                </div>
                <div class="alert alert-light border small text-muted mb-2">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    Se creará una <strong>copia independiente</strong> en el destino seleccionado (letra, tono, autores, tópicos y mix si aplica), asociada a tu usuario. <strong>No</strong> se copian los favoritos ni queda enlazada a la canción original.
                </div>
                <div class="alert alert-warning border-warning-subtle small mb-0 py-2">
                    <i class="bi bi-shield-exclamation me-1"></i>
                    <strong>Cumplimiento de licencias (CCLI):</strong> entre dos iglesias distintas solo se permite copiar canciones marcadas como <strong>Dominio público</strong>, ya que las licencias no son transferibles entre congregaciones. Las copias hacia o desde tu <strong>Espacio Personal</strong> siguen habilitadas sin transferir derechos ni licencias.
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm" id="btnConfirmTransfer">
                    <i class="bi bi-copy me-1"></i>Copiar alabanza
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Offcanvas Vista Previa de Canción -->
<div class="offcanvas offcanvas-end hm-offcanvas-wide hm-offcanvas-fill" tabindex="-1" id="songPreviewOffcanvas" aria-labelledby="songPreviewTitle">
    <div class="offcanvas-header justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button type="button" class="hm-back-btn flex-shrink-0" data-bs-dismiss="offcanvas" title="Volver" aria-label="Volver">
                <i class="bi bi-arrow-left"></i>
            </button>
            <h5 class="offcanvas-title h6 fw-bold mb-0 text-truncate" id="songPreviewTitle">Vista previa</h5>
        </div>
        <a href="#" id="songPreviewOpenBtn" class="btn btn-outline-primary btn-sm text-nowrap flex-shrink-0">
            <i class="bi bi-easel me-1"></i>Abrir
        </a>
    </div>
    <div class="offcanvas-body">
        <div id="songPreviewMeta" class="d-flex flex-wrap align-items-center gap-2 mb-3 flex-shrink-0 d-none"></div>
        <div id="songPreviewBody" class="hm-offcanvas-scroll"></div>
    </div>
</div>

<?php if ($showBulkCol): ?>
<!-- Offcanvas Lista de culto y exportación -->
<div class="offcanvas offcanvas-end hm-offcanvas-wide hm-offcanvas-fill" tabindex="-1" id="setlistOffcanvas" aria-labelledby="setlistOffcanvasLabel">
    <div class="offcanvas-header justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button type="button" class="hm-back-btn flex-shrink-0" data-bs-dismiss="offcanvas" title="Volver" aria-label="Volver">
                <i class="bi bi-arrow-left"></i>
            </button>
            <h5 class="offcanvas-title h6 fw-bold mb-0 text-truncate" id="setlistOffcanvasLabel">
                <i class="bi bi-music-note-list me-1 text-primary"></i>Lista de culto
            </h5>
            <span class="badge hm-badge-count hm-setlist-count flex-shrink-0">0</span>
        </div>
        <button type="button" id="btnClearSetlist" class="hm-back-btn hm-back-btn-danger flex-shrink-0" disabled title="Vaciar listado" aria-label="Vaciar listado">
            <i class="bi bi-trash3"></i>
        </button>
    </div>
    <div class="offcanvas-body">
        <div class="hm-setlist-saved-bar">
            <select id="savedSetlistSelect" class="form-select form-select-sm flex-grow-1" aria-label="Seleccionar lista de culto guardada">
                <option value="">Selección rápida (sin guardar)</option>
                <?php foreach (($savedSetlists ?? []) as $sl): ?>
                    <?php
                    $slDateRaw = trim((string) ($sl['fecha_culto'] ?? ''));
                    $slDateFmt = '';
                    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $slDateRaw, $dm)) {
                        $slDateFmt = $dm[3] . '/' . $dm[2] . '/' . $dm[1];
                    }
                    $slCount = (int) ($sl['total_canciones'] ?? 0);
                    $slMeta  = $slDateFmt !== '' ? "{$slDateFmt} · {$slCount}" : (string) $slCount;
                    ?>
                    <option value="<?= (int) $sl['id'] ?>">
                        <?= htmlspecialchars((string) $sl['nombre'] . " ({$slMeta})", ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($canEdit): ?>
                <button type="button"
                        id="btnToggleSaveSetlistForm"
                        class="hm-back-btn hm-back-btn-primary flex-shrink-0"
                        title="Guardar lista de culto"
                        aria-label="Guardar lista de culto">
                    <i class="bi bi-floppy"></i>
                </button>
                <button type="button"
                        id="btnDeleteSavedSetlist"
                        class="hm-back-btn hm-back-btn-danger flex-shrink-0 d-none"
                        title="Eliminar lista guardada"
                        aria-label="Eliminar lista guardada">
                    <i class="bi bi-trash3"></i>
                </button>
            <?php endif; ?>
        </div>

        <div id="savedSetlistInfoRow" class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-2 d-none">
            <div id="savedSetlistMeta" class="small text-muted min-w-0 text-truncate"></div>
            <span id="setlistDirtyBadge" class="hm-setlist-dirty-pill d-none">
                <i class="bi bi-circle-fill" style="font-size: 0.42rem;"></i>Cambios sin guardar
            </span>
        </div>

        <div id="setlistShareBar" class="d-none align-items-center justify-content-between gap-2 mb-2 px-2 py-1 rounded border bg-body-tertiary small">
            <div class="d-flex align-items-center gap-1 min-w-0">
                <i class="bi bi-share text-primary flex-shrink-0"></i>
                <span id="setlistShareStatus" class="text-muted text-truncate">Enlace de ensayo</span>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <button type="button" id="btnCopySetlistShare" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.75rem;">
                    <i class="bi bi-link-45deg me-1"></i>Compartir
                </button>
                <a id="btnOpenSetlistShare" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm py-0 px-2 d-none" style="font-size: 0.75rem;" title="Abrir vista pública de ensayo">
                    <i class="bi bi-box-arrow-up-right"></i>
                </a>
                <?php if ($canEdit): ?>
                    <button type="button" id="btnRevokeSetlistShare" class="btn btn-outline-danger btn-sm py-0 px-2 d-none" style="font-size: 0.75rem;" title="Revocar enlace público">
                        <i class="bi bi-x-lg"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($canEdit): ?>
            <div id="setlistSaveFormWrap" class="hm-setlist-save-form d-none mb-2">
                <div class="row g-2">
                    <div class="col-12 col-sm-7">
                        <input type="text"
                               id="setlistNameInput"
                               class="form-control form-control-sm"
                               maxlength="120"
                               placeholder="Nombre (ej. Culto Domingo AM)"
                               aria-label="Nombre de la lista de culto">
                    </div>
                    <div class="col-12 col-sm-5">
                        <input type="date"
                               id="setlistDateInput"
                               class="form-control form-control-sm"
                               title="Fecha del culto (opcional)"
                               aria-label="Fecha del culto (opcional)">
                    </div>
                    <div class="col-12">
                        <input type="text"
                               id="setlistNotesInput"
                               class="form-control form-control-sm"
                               maxlength="255"
                               placeholder="Notas opcionales (ej. Santa Cena, ensayo 9:30)"
                               aria-label="Notas de la lista de culto">
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-end gap-1 mt-2">
                    <button type="button" id="btnCancelSaveSetlist" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                    <button type="button" id="btnSaveSetlistAsNew" class="btn btn-outline-primary btn-sm d-none">Guardar como nueva</button>
                    <button type="button" id="btnSaveSetlistSubmit" class="btn btn-primary btn-sm">
                        <i class="bi bi-floppy me-1"></i><span>Guardar</span>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <div id="setlistToolbar" class="hm-setlist-toolbar">
            <button type="button"
                    id="btnPresentSetlist"
                    class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1"
                    disabled
                    title="Presentar lista en orden"
                    aria-label="Presentar lista en orden">
                <i class="bi bi-easel"></i><span>Presentar</span>
            </button>
            <div class="d-inline-flex align-items-center gap-1">
                <button type="button" id="btnCopySetlist" class="hm-back-btn" disabled title="Copiar texto" aria-label="Copiar texto">
                    <i class="bi bi-clipboard"></i>
                </button>
                <button type="submit"
                        form="repertoireForm"
                        formaction="<?= htmlspecialchars($baseUrl . '/songs/export-pdf-repertoire', ENT_QUOTES, 'UTF-8') ?>"
                        id="btnExportSelectedPdf"
                        class="hm-back-btn hm-back-btn-danger"
                        title="Exportar PDF"
                        aria-label="Exportar PDF"
                        disabled>
                    <i class="bi bi-file-earmark-pdf"></i>
                </button>
                <button type="submit"
                        form="repertoireForm"
                        formaction="<?= htmlspecialchars($baseUrl . '/songs/print-repertoire', ENT_QUOTES, 'UTF-8') ?>"
                        formtarget="_blank"
                        id="btnPrintSelected"
                        class="hm-back-btn"
                        title="Imprimir"
                        aria-label="Imprimir"
                        disabled>
                    <i class="bi bi-printer"></i>
                </button>
                <?php if (!empty($transferTargets)): ?>
                    <button type="button"
                            id="btnTransferSelected"
                            class="hm-back-btn hm-back-btn-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#transferSongModal"
                            title="Copiar a otro espacio"
                            aria-label="Copiar a otro espacio"
                            disabled>
                        <i class="bi bi-arrow-left-right"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <div id="setlistItems" class="hm-offcanvas-scroll"></div>
    </div>
    <?php if (!empty($canExportJs)): ?>
        <div class="hm-setlist-advanced-footer">
            <button type="button"
                    class="hm-setlist-advanced-toggle collapsed"
                    data-bs-toggle="collapse"
                    data-bs-target="#setlistAdvancedCollapse"
                    aria-expanded="false"
                    aria-controls="setlistAdvancedCollapse">
                <span><i class="bi bi-shield-lock me-1"></i>Exportación avanzada (.js)</span>
                <i class="bi bi-chevron-up hm-setlist-advanced-chevron" aria-hidden="true"></i>
            </button>
            <div class="collapse" id="setlistAdvancedCollapse">
                <div class="hm-setlist-advanced-actions">
                    <button type="submit"
                            form="exportAllForm"
                            class="btn btn-outline-secondary btn-sm"
                            <?= $totalSongs === 0 ? 'disabled' : '' ?>>
                        <i class="bi bi-cloud-download"></i>Exportar todo (.js)
                    </button>
                    <button type="submit"
                            form="repertoireForm"
                            id="btnExportSelected"
                            class="btn btn-outline-secondary btn-sm"
                            disabled>
                        <i class="bi bi-filetype-js"></i>Exportar selección (.js)
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
window.HM_SONGS_CONFIG = <?= json_encode([
    'baseUrl'               => $baseUrl,
    'apiListUrl'            => $baseUrl . '/songs/api/list',
    'favoriteUrlBase'       => $baseUrl . '/songs/favorite/',
    'previewUrlBase'        => $baseUrl . '/songs/preview/',
    'slidesUrlBase'         => $baseUrl . '/songs/slides/',
    'editUrlBase'           => $baseUrl . '/songs/edit/',
    'deleteUrlBase'         => $baseUrl . '/songs/delete/',
    'restoreUrlBase'        => $baseUrl . '/songs/restore/',
    'transferUrlBase'       => $baseUrl . '/songs/transfer/',
    'transferBulkUrl'       => $baseUrl . '/songs/transfer-repertoire',
    'transferTargets'       => $transferTargets ?? [],
    'csrfToken'             => \App\Core\Csrf::token(),
    'userId'                => (int) ($currentUserId ?? 0),
    'selectedChurchId'      => (!empty($isSuperAdmin) && empty($activeChurchId) && !empty($selectedChurchId)) ? (int) $selectedChurchId : 0,
    'mode'                  => $mode,
    'showBulkCol'           => $showBulkCol,
    'showDeleted'           => $showDeleted,
    'showDrafts'            => $showDrafts,
    'isAdmin'               => $isAdmin,
    'canEdit'               => $canEdit,
    'facetOptions'          => $facetOptions,
    'initialPagination'     => $pagination,
    'initialFavoritesCount' => $favoritesCount,
    'setlistsApiBase'       => $baseUrl . '/songs/api/setlists',
    'initialSetlists'       => $savedSetlists ?? [],
    'canManageSetlists'     => $canEdit,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= htmlspecialchars($baseUrl . '/assets/js/songs-index.js?v=' . $songsIndexJsVer, ENT_QUOTES, 'UTF-8') ?>" defer></script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

<?php
$scriptDir     = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl       = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$canEdit       = \App\Core\Auth::hasRole(['Administrador', 'Editor']);
$isAdmin       = \App\Core\Auth::hasRole(['Administrador']);
$currentUserId = \App\Core\Auth::id();
$showDeleted   = !empty($showDeleted) && $isAdmin;
$showDrafts    = !$showDeleted && !empty($showDrafts) && $canEdit;
$deletedCount   = (int) ($deletedCount ?? 0);
$draftCount     = (int) ($draftCount ?? 0);
$showBulkCol    = !$showDeleted && !$showDrafts;
$favoriteMap    = array_flip(array_map('intval', $favoriteIds ?? []));
$favoritesCount = 0;
$notesCount     = 0;
foreach ($songs as $songCheck) {
    if (isset($favoriteMap[(int) ($songCheck['id'] ?? 0)])) {
        $favoritesCount++;
    }
    $typeCheck = mb_strtolower(trim((string) ($songCheck['tipo_nombre'] ?? '')), 'UTF-8');
    if (in_array($typeCheck, ['nota', 'notas'], true)) {
        $notesCount++;
    }
}

$alphabet = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'Ñ', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
$letterCounts = [];
foreach ($songs as $songItem) {
    $firstChar = mb_strtoupper(mb_substr(trim((string) ($songItem['codigo'] ?? '')), 0, 1, 'UTF-8'), 'UTF-8');
    if ($firstChar !== '') {
        $letterCounts[$firstChar] = ($letterCounts[$firstChar] ?? 0) + 1;
    }
}

$formatSongTitle = static fn(string $rawTitle): string => \App\Core\TextFormat::songTitle($rawTitle);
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
        <p class="text-muted small mb-0" id="visibleSongsCount"><?= count($songs) ?> <?= count($songs) === 1 ? 'canción disponible' : 'canciones disponibles' ?></p>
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
                            title="Abrir centro de exportación"
                            data-shortcut-action="songs.open_export"
                            data-shortcut-label="Abrir centro de exportación"
                            aria-label="Centro de exportación">
                        <i class="bi bi-box-arrow-up"></i>
                        <span class="d-none d-md-inline ms-1">Centro de exportación</span>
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
                $count = $letterCounts[$letter] ?? 0;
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
                            $codeLetter     = mb_strtoupper(mb_substr(trim((string) ($s['codigo'] ?? '')), 0, 1, 'UTF-8'), 'UTF-8');
                            $isFav          = !$showDeleted && isset($favoriteMap[(int) $s['id']]);
                            $isNote         = in_array(mb_strtolower(trim((string) ($s['tipo_nombre'] ?? '')), 'UTF-8'), ['nota', 'notas'], true);
                            $formattedTitle = $formatSongTitle((string) $s['titulo']);
                            $topicLabels    = [];
                            if (!empty($s['tags_meta'])) {
                                foreach (explode('||', (string) $s['tags_meta']) as $rawEntry) {
                                    $tName = trim(explode('::', $rawEntry, 2)[0] ?? '');
                                    if ($tName !== '') $topicLabels[] = $tName;
                                }
                            } elseif (!empty($s['tags'])) {
                                $topicLabels = array_filter(array_map('trim', explode(',', (string) $s['tags'])));
                            }
                            ?>
                            <tr class="song-row"
                                data-song-id="<?= (int) $s['id'] ?>"
                                data-song-pagina="<?= !empty($s['pagina']) ? (int) $s['pagina'] : '' ?>"
                                data-song-numero="<?= !empty($s['numero']) ? (int) $s['numero'] : '' ?>"
                                data-code-letter="<?= htmlspecialchars($codeLetter, ENT_QUOTES, 'UTF-8') ?>"
                                data-is-favorite="<?= $isFav ? '1' : '0' ?>"
                                data-is-note="<?= $isNote ? '1' : '0' ?>"
                                data-public-domain="<?= (int) ($s['dominio_publico'] ?? 0) === 1 ? '1' : '0' ?>"
                                data-search-code="<?= htmlspecialchars((string) ($s['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-title="<?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?>"
                                data-search-tone="<?= htmlspecialchars((string) ($s['tono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-author="<?= htmlspecialchars((string) ($s['autores'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-topic="<?= htmlspecialchars(implode(' ', $topicLabels), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-topic-list="<?= htmlspecialchars(implode('||', $topicLabels), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-type="<?= htmlspecialchars((string) ($s['tipo_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-language="<?= htmlspecialchars((string) ($s['idioma_nombre'] ?? 'Español'), ENT_QUOTES, 'UTF-8') ?>">
                                <?php if ($showBulkCol): ?>
                                    <td class="text-center hm-col-check">
                                        <input class="form-check-input song-checkbox" type="checkbox" name="song_ids[]" value="<?= (int) $s['id'] ?>">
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
                                                    form="restoreForm_<?= (int) $s['id'] ?>"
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
                                                        form="deleteForm_<?= (int) $s['id'] ?>"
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
                                                            form="restoreForm_<?= (int) $s['id'] ?>"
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
                                                                form="deleteForm_<?= (int) $s['id'] ?>"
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
                        <tr id="noResultsRow" class="d-none">
                            <td colspan="<?= $showBulkCol ? 8 : 7 ?>" class="text-center text-muted py-4">
                                No hay canciones que coincidan con el filtro aplicado.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php if ($showBulkCol): ?>
        </form>
    <?php endif; ?>

    <?php if (!empty($songs)): ?>
        <div id="songsPaginationFooter" class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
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
    <?php endif; ?>
</div>

<!-- Formularios individuales de eliminación / restauración (fuera del formulario principal para mantener HTML válido) -->
<?php if ($showDeleted && $isAdmin): ?>
    <?php foreach ($songs as $s): ?>
        <form id="restoreForm_<?= (int) $s['id'] ?>"
              action="<?= htmlspecialchars($baseUrl . '/songs/restore/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
              method="POST" class="d-none">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="redirect" value="deleted">
        </form>
    <?php endforeach; ?>
<?php elseif ($canEdit): ?>
    <?php foreach ($songs as $s): ?>
        <?php $isOwner = $currentUserId !== null && (int) ($s['usuario_cre'] ?? 0) === $currentUserId; ?>
        <?php if ((int) $s['eliminable'] === 1 || $isAdmin || $isOwner): ?>
            <form id="deleteForm_<?= (int) $s['id'] ?>"
                  action="<?= htmlspecialchars($baseUrl . '/songs/delete/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                  method="POST" class="d-none"><?= \App\Core\Csrf::field() ?></form>
        <?php endif; ?>
    <?php endforeach; ?>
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
<!-- Offcanvas Centro de exportación -->
<div class="offcanvas offcanvas-end hm-offcanvas-wide hm-offcanvas-fill" tabindex="-1" id="setlistOffcanvas" aria-labelledby="setlistOffcanvasLabel">
    <div class="offcanvas-header justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button type="button" class="hm-back-btn flex-shrink-0" data-bs-dismiss="offcanvas" title="Volver" aria-label="Volver">
                <i class="bi bi-arrow-left"></i>
            </button>
            <h5 class="offcanvas-title h6 fw-bold mb-0 text-truncate" id="setlistOffcanvasLabel">
                <i class="bi bi-box-arrow-up me-1 text-primary"></i>Centro de exportación
            </h5>
            <span class="badge hm-badge-count hm-setlist-count flex-shrink-0">0</span>
        </div>
        <button type="button" id="btnClearSetlist" class="hm-back-btn hm-back-btn-danger flex-shrink-0" disabled title="Vaciar listado" aria-label="Vaciar listado">
            <i class="bi bi-trash3"></i>
        </button>
    </div>
    <div class="offcanvas-body">
        <div id="setlistToolbar" class="hm-setlist-toolbar">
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
                            <?= empty($songs) ? 'disabled' : '' ?>>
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
(() => {
    const PAGE_SIZE_KEY        = 'himnario_songs_page_size_u<?= (int) (\App\Core\Auth::id() ?? 0) ?>';
    const SEARCH_LYRICS_URL    = <?= json_encode($baseUrl . '/songs/search-lyrics', JSON_UNESCAPED_SLASHES) ?>;
    const SELECTED_CHURCH_ID   = <?= json_encode((!empty($isSuperAdmin) && empty($activeChurchId) && !empty($selectedChurchId)) ? (int) $selectedChurchId : 0) ?>;
    const FAVORITE_URL_BASE    = <?= json_encode($baseUrl . '/songs/favorite/', JSON_UNESCAPED_SLASHES) ?>;
    const TRANSFER_URL_BASE    = <?= json_encode($baseUrl . '/songs/transfer/', JSON_UNESCAPED_SLASHES) ?>;
    const TRANSFER_BULK_URL    = <?= json_encode($baseUrl . '/songs/transfer-repertoire', JSON_UNESCAPED_SLASHES) ?>;
    const TRANSFER_TARGETS     = <?= json_encode($transferTargets ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const CSRF_TOKEN           = <?= json_encode(\App\Core\Csrf::token(), JSON_UNESCAPED_SLASHES) ?>;
    const searchInput          = document.getElementById('songSearch');
    const searchFieldSelect    = document.getElementById('songSearchField');
    const searchValueSelect    = document.getElementById('songSearchValueSelect');
    const searchContentStatus  = document.getElementById('searchContentStatus');
    const selectAllCheckbox    = document.getElementById('selectAllVisible');
    const btnExportSelected    = document.getElementById('btnExportSelected');
    const btnExportSelectedPdf = document.getElementById('btnExportSelectedPdf');
    const btnPrintSelected     = document.getElementById('btnPrintSelected');
    const btnTransferSelected  = document.getElementById('btnTransferSelected');
    const selectedCountSpans   = Array.from(document.querySelectorAll('.hm-selected-count'));
    const visibleSongsCount    = document.getElementById('visibleSongsCount');
    const noResultsRow         = document.getElementById('noResultsRow');
    const paginationFooter     = document.getElementById('songsPaginationFooter');
    const paginationInfo       = document.getElementById('paginationInfo');
    const paginationList       = document.getElementById('songsPagination');
    const pageSizeSelect       = document.getElementById('pageSizeSelect');
    const btnFilterFavorites   = document.getElementById('btnFilterFavorites');
    const favoritesFilterCount = document.getElementById('favoritesFilterCount');
    const btnFilterNotes       = document.getElementById('btnFilterNotes');
    const songRows             = Array.from(document.querySelectorAll('#songsTable tbody tr.song-row'));
    const songCheckboxes       = Array.from(document.querySelectorAll('.song-checkbox'));
    const letterButtons        = Array.from(document.querySelectorAll('.hm-letter-btn[data-letter]'));

    let activeLetter        = '';
    let onlyFavorites       = false;
    let onlyNotes           = false;
    let currentPage         = 1;
    let pageSize            = 20;
    let filteredRows        = [...songRows];
    let contentMatchedIds   = null; // null = búsqueda por contenido inactiva; Set<string> = activa
    let contentSnippets     = {};
    let contentSearchTimer  = null;
    let contentAbortCtrl    = null;

    try {
        const savedSize = Number(localStorage.getItem(PAGE_SIZE_KEY) || 0);
        if ([20, 50, 100].includes(savedSize)) {
            pageSize = savedSize;
            if (pageSizeSelect) pageSizeSelect.value = String(savedSize);
        }
    } catch {}

    function updateSelectionUI() {
        const checkedCount = songCheckboxes.filter(cb => cb.checked).length;
        selectedCountSpans.forEach(span => {
            span.textContent = checkedCount;
        });
        if (btnExportSelected) btnExportSelected.disabled = checkedCount === 0;
        if (btnExportSelectedPdf) btnExportSelectedPdf.disabled = checkedCount === 0;
        if (btnPrintSelected) btnPrintSelected.disabled = checkedCount === 0;
        if (btnTransferSelected) btnTransferSelected.disabled = checkedCount === 0;
    }

    function syncSelectAllCheckbox(pageRows) {
        if (!selectAllCheckbox) return;
        const pageCheckboxes = pageRows
            .map(row => row.querySelector('.song-checkbox'))
            .filter(Boolean);
        selectAllCheckbox.checked = pageCheckboxes.length > 0 && pageCheckboxes.every(cb => cb.checked);
    }

    function renderPaginationControls(totalItems, totalPages) {
        if (!paginationList || !paginationFooter) return;
        paginationFooter.classList.toggle('d-none', totalItems === 0);
        if (totalItems === 0) return;

        const startIdx = (currentPage - 1) * pageSize + 1;
        const endIdx   = Math.min(currentPage * pageSize, totalItems);
        if (paginationInfo) {
            paginationInfo.textContent = `Mostrando ${startIdx}–${endIdx} de ${totalItems}`;
        }

        paginationList.innerHTML = '';
        if (totalPages <= 1) return;

        function addPageItem(label, targetPage, disabled = false, active = false, ariaLabel = '') {
            const li = document.createElement('li');
            li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'page-link';
            btn.innerHTML = label;
            if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
            if (!disabled && !active && targetPage !== null) {
                btn.addEventListener('click', () => {
                    currentPage = targetPage;
                    renderCurrentPage();
                    document.getElementById('songsTable')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            }
            li.appendChild(btn);
            paginationList.appendChild(li);
        }

        addPageItem('<i class="bi bi-chevron-left"></i>', currentPage - 1, currentPage === 1, false, 'Página anterior');

        // Números de página compactos con puntos suspensivos cuando hay muchas páginas
        const pages = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                pages.push(p);
            } else if (pages[pages.length - 1] !== '...') {
                pages.push('...');
            }
        }

        pages.forEach(p => {
            if (p === '...') {
                addPageItem('&hellip;', null, true, false);
            } else {
                addPageItem(String(p), p, false, p === currentPage);
            }
        });

        addPageItem('<i class="bi bi-chevron-right"></i>', currentPage + 1, currentPage === totalPages, false, 'Página siguiente');
    }

    function renderCurrentPage() {
        const totalItems = filteredRows.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const start   = (currentPage - 1) * pageSize;
        const end     = start + pageSize;
        const pageSet = new Set(filteredRows.slice(start, end));

        songRows.forEach(row => {
            const visible = pageSet.has(row);
            row.style.display = visible ? '' : 'none';

            const snippetEl = row.querySelector('.hm-lyrics-match-snippet');
            if (snippetEl) {
                const songId  = row.dataset.songId || '';
                const snippet = contentMatchedIds !== null ? (contentSnippets[songId] || '') : '';
                if (snippet !== '') {
                    snippetEl.textContent = `“…${snippet}…”`;
                    snippetEl.classList.remove('d-none');
                } else {
                    snippetEl.textContent = '';
                    snippetEl.classList.add('d-none');
                }
            }
        });

        if (noResultsRow) {
            noResultsRow.classList.toggle('d-none', totalItems > 0 || songRows.length === 0);
        }

        if (visibleSongsCount) {
            visibleSongsCount.textContent = totalItems === 1
                ? '1 canción disponible'
                : `${totalItems} canciones disponibles`;
        }

        syncSelectAllCheckbox(Array.from(pageSet));
        renderPaginationControls(totalItems, totalPages);
    }

    function syncFilterButtonsUI() {
        letterButtons.forEach(b => {
            const bLetter = b.dataset.letter || '';
            if (bLetter === '') {
                b.classList.toggle('active', activeLetter === '' && !onlyFavorites && !onlyNotes);
            } else {
                b.classList.toggle('active', bLetter === activeLetter);
            }
        });
        if (btnFilterFavorites) {
            btnFilterFavorites.classList.toggle('active', onlyFavorites);
            btnFilterFavorites.setAttribute('aria-pressed', onlyFavorites ? 'true' : 'false');
        }
        if (btnFilterNotes) {
            btnFilterNotes.classList.toggle('active', onlyNotes);
            btnFilterNotes.setAttribute('aria-pressed', onlyNotes ? 'true' : 'false');
        }
    }

    function updateFavoritesCountBadge() {
        if (!favoritesFilterCount) return;
        const totalFavs = songRows.filter(row => row.dataset.isFavorite === '1').length;
        favoritesFilterCount.textContent = totalFavs > 0 ? String(totalFavs) : '';
        favoritesFilterCount.classList.toggle('d-none', totalFavs === 0);
    }

    function normalizeSearchText(str) {
        return String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    const SEARCH_PLACEHOLDERS = {
        '':       'Buscar por código, título, tono, autor, tópico, tipo o idioma...',
        code:     'Buscar por código...',
        title:    'Buscar por título...',
        tone:     'Buscar por tono...',
        author:   'Buscar por autor o intérprete...',
        topic:    'Buscar por tópico...',
        type:     'Buscar por tipo de canción...',
        language: 'Buscar por idioma...',
        content:  'Buscar frase o palabra dentro de las diapositivas...',
    };

    const SELECTABLE_FIELDS = {
        tone:     'Todos los tonos',
        type:     'Todos los tipos',
        language: 'Todos los idiomas',
        author:   'Todos los autores',
        topic:    'Todos los tópicos',
    };
    const fieldOptionMaps = {
        tone:     new Map(),
        type:     new Map(),
        language: new Map(),
        author:   new Map(),
        topic:    new Map(),
    };
    const rowFieldItems = new WeakMap();

    songRows.forEach(row => {
        row.dataset.normCode     = normalizeSearchText(row.dataset.searchCode);
        row.dataset.normTitle    = normalizeSearchText(row.dataset.searchTitle);
        row.dataset.normTone     = normalizeSearchText(row.dataset.searchTone);
        row.dataset.normAuthor   = normalizeSearchText(row.dataset.searchAuthor);
        row.dataset.normTopic    = normalizeSearchText(row.dataset.searchTopic);
        row.dataset.normType     = normalizeSearchText(row.dataset.searchType);
        row.dataset.normLanguage = normalizeSearchText(row.dataset.searchLanguage);
        row.dataset.normAll      = [
            row.dataset.normCode,
            row.dataset.normTitle,
            row.dataset.normTone,
            row.dataset.normAuthor,
            row.dataset.normTopic,
            row.dataset.normType,
            row.dataset.normLanguage,
        ].join(' ');

        const toneVal    = (row.dataset.searchTone || '').trim();
        const typeVal    = (row.dataset.searchType || '').trim();
        const langVal    = (row.dataset.searchLanguage || '').trim();
        const authorVals = (row.dataset.searchAuthor || '').split(',').map(s => s.trim()).filter(Boolean);
        const topicVals  = (row.dataset.searchTopicList || '').split('||').map(s => s.trim()).filter(Boolean);

        const toneSet   = new Set();
        const typeSet   = new Set();
        const langSet   = new Set();
        const authorSet = new Set();
        const topicSet  = new Set();

        if (toneVal) {
            const n = normalizeSearchText(toneVal);
            toneSet.add(n);
            if (!fieldOptionMaps.tone.has(n)) fieldOptionMaps.tone.set(n, toneVal);
        }
        if (typeVal) {
            const n = normalizeSearchText(typeVal);
            typeSet.add(n);
            if (!fieldOptionMaps.type.has(n)) fieldOptionMaps.type.set(n, typeVal);
        }
        if (langVal) {
            const n = normalizeSearchText(langVal);
            langSet.add(n);
            if (!fieldOptionMaps.language.has(n)) fieldOptionMaps.language.set(n, langVal);
        }
        authorVals.forEach(a => {
            const n = normalizeSearchText(a);
            if (!n) return;
            authorSet.add(n);
            if (!fieldOptionMaps.author.has(n)) fieldOptionMaps.author.set(n, a);
        });
        topicVals.forEach(t => {
            const n = normalizeSearchText(t);
            if (!n) return;
            topicSet.add(n);
            if (!fieldOptionMaps.topic.has(n)) fieldOptionMaps.topic.set(n, t);
        });

        rowFieldItems.set(row, {
            tone: toneSet,
            type: typeSet,
            language: langSet,
            author: authorSet,
            topic: topicSet,
        });
    });

    function populateSearchValueSelect(field) {
        if (!searchValueSelect) return;
        if (!Object.prototype.hasOwnProperty.call(SELECTABLE_FIELDS, field)) {
            searchValueSelect.innerHTML = '';
            searchValueSelect.value = '';
            searchValueSelect.classList.add('d-none');
            searchInput?.classList.remove('d-none');
            return;
        }

        const options = Array.from(fieldOptionMaps[field].entries())
            .sort((a, b) => a[1].localeCompare(b[1], 'es', { sensitivity: 'base', numeric: true }));

        searchValueSelect.innerHTML = '';
        const defOpt = document.createElement('option');
        defOpt.value = '';
        defOpt.textContent = SELECTABLE_FIELDS[field];
        searchValueSelect.appendChild(defOpt);

        options.forEach(([normKey, label]) => {
            const opt = document.createElement('option');
            opt.value = normKey;
            opt.textContent = field === 'topic' ? `#${label}` : label;
            searchValueSelect.appendChild(opt);
        });

        if (searchInput) {
            searchInput.value = '';
            searchInput.classList.add('d-none');
        }
        searchValueSelect.value = '';
        searchValueSelect.classList.remove('d-none');
    }

    function getRowFieldText(row, field) {
        switch (field) {
            case 'code':     return row.dataset.normCode || '';
            case 'title':    return row.dataset.normTitle || '';
            case 'tone':     return row.dataset.normTone || '';
            case 'author':   return row.dataset.normAuthor || '';
            case 'topic':    return row.dataset.normTopic || '';
            case 'type':     return row.dataset.normType || '';
            case 'language': return row.dataset.normLanguage || '';
            default:         return row.dataset.normAll || '';
        }
    }

    function setContentStatus(text, toneClass = 'text-muted') {
        if (!searchContentStatus) return;
        if (!text) {
            searchContentStatus.textContent = '';
            searchContentStatus.className   = 'small text-muted mt-1 mb-0 d-none';
            return;
        }
        searchContentStatus.textContent = text;
        searchContentStatus.className   = `small ${toneClass} mt-1 mb-0`;
    }

    function resetContentSearchState() {
        clearTimeout(contentSearchTimer);
        if (contentAbortCtrl) {
            contentAbortCtrl.abort();
            contentAbortCtrl = null;
        }
        contentMatchedIds = null;
        contentSnippets   = {};
        setContentStatus('');
    }

    function applyFilters() {
        const field       = searchFieldSelect?.value || '';
        const term        = normalizeSearchText((searchInput?.value || '').trim());
        const selectedOpt = (searchValueSelect && !searchValueSelect.classList.contains('d-none'))
            ? (searchValueSelect.value || '')
            : '';

        filteredRows = songRows.filter(row => {
            const songId        = row.dataset.songId || '';
            const rowLetter     = (row.dataset.codeLetter || '').toUpperCase();
            const isFavorite    = row.dataset.isFavorite === '1';
            const isNote        = row.dataset.isNote === '1';
            const matchesLetter = activeLetter === '' || rowLetter === activeLetter;
            const matchesFav    = !onlyFavorites || isFavorite;
            const matchesNote   = !onlyNotes || isNote;

            let matchesSearch = true;
            if (field === 'content') {
                matchesSearch = contentMatchedIds === null || contentMatchedIds.has(songId);
            } else {
                if (selectedOpt !== '' && Object.prototype.hasOwnProperty.call(SELECTABLE_FIELDS, field)) {
                    const itemSet = rowFieldItems.get(row)?.[field];
                    if (!itemSet || !itemSet.has(selectedOpt)) {
                        matchesSearch = false;
                    }
                }
                if (matchesSearch && term !== '') {
                    matchesSearch = getRowFieldText(row, field).includes(term);
                }
            }
            return matchesLetter && matchesFav && matchesNote && matchesSearch;
        });

        currentPage = 1;
        renderCurrentPage();
    }

    async function runContentSearch(rawQuery) {
        const q = String(rawQuery || '').trim();
        if (contentAbortCtrl) {
            contentAbortCtrl.abort();
            contentAbortCtrl = null;
        }
        if (q === '') {
            contentMatchedIds = null;
            contentSnippets   = {};
            setContentStatus('');
            applyFilters();
            return;
        }
        if (q.length < 2) {
            contentMatchedIds = null;
            contentSnippets   = {};
            setContentStatus('Escribe al menos 2 caracteres para buscar dentro de las diapositivas.', 'text-warning-emphasis');
            applyFilters();
            return;
        }

        setContentStatus('Buscando dentro de las diapositivas...', 'text-muted');
        contentAbortCtrl = new AbortController();

        try {
            const churchParam = SELECTED_CHURCH_ID > 0 ? `&church_id=${encodeURIComponent(SELECTED_CHURCH_ID)}` : '';
            const res  = await fetch(`${SEARCH_LYRICS_URL}?q=${encodeURIComponent(q)}${churchParam}`, {
                headers: { 'Accept': 'application/json' },
                signal: contentAbortCtrl.signal,
            });
            const data = await res.json();
            if ((searchFieldSelect?.value || '') !== 'content' || (searchInput?.value || '').trim() !== q) return;

            const ids = Array.isArray(data.ids) ? data.ids.map(String) : [];
            contentMatchedIds = new Set(ids);
            contentSnippets   = (data.snippets && typeof data.snippets === 'object') ? data.snippets : {};
            setContentStatus(
                ids.length === 1
                    ? `1 coincidencia en diapositivas para "${q}".`
                    : `${ids.length} coincidencias en diapositivas para "${q}".`,
                'text-primary-emphasis fw-medium'
            );
            applyFilters();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            setContentStatus('No se pudo completar la búsqueda en diapositivas.', 'text-danger');
        }
    }

    function handleSearchChange(immediate = false) {
        const field = searchFieldSelect?.value || '';
        if (field === 'content') {
            clearTimeout(contentSearchTimer);
            const q = (searchInput?.value || '').trim();
            if (immediate || q.length < 2) {
                runContentSearch(q);
            } else {
                contentSearchTimer = setTimeout(() => runContentSearch(q), 260);
            }
        } else {
            resetContentSearchState();
            applyFilters();
        }
    }

    searchFieldSelect?.addEventListener('change', () => {
        const field = searchFieldSelect.value || '';
        if (searchInput) {
            searchInput.placeholder = SEARCH_PLACEHOLDERS[field] || SEARCH_PLACEHOLDERS[''];
        }
        populateSearchValueSelect(field);
        handleSearchChange(true);
        if (Object.prototype.hasOwnProperty.call(SELECTABLE_FIELDS, field)) {
            searchValueSelect?.focus();
        } else {
            searchInput?.focus();
        }
    });

    searchValueSelect?.addEventListener('change', () => applyFilters());

    searchInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && (searchFieldSelect?.value || '') === 'content') {
            e.preventDefault();
            handleSearchChange(true);
        }
    });

    function clearSearchTextOrValue() {
        let cleared = false;
        if (searchInput && searchInput.value !== '') {
            searchInput.value = '';
            cleared = true;
        }
        if (searchValueSelect && !searchValueSelect.classList.contains('d-none') && searchValueSelect.value !== '') {
            searchValueSelect.value = '';
            cleared = true;
        }
        if (cleared) {
            handleSearchChange(true);
            if (typeof syncSearchKbdHint === 'function') syncSearchKbdHint();
        }
        return cleared;
    }

    function resetSearchFilterToAll() {
        if (!searchFieldSelect || searchFieldSelect.value === '') return false;
        searchFieldSelect.value = '';
        if (searchInput) {
            searchInput.placeholder = SEARCH_PLACEHOLDERS[''];
        }
        populateSearchValueSelect('');
        handleSearchChange(true);
        if (typeof syncSearchKbdHint === 'function') syncSearchKbdHint();
        return true;
    }

    const searchKbdHint = document.getElementById('songSearchKbdHint');
    const searchKbdKey  = document.getElementById('songSearchKbdKey');

    function syncSearchKbdHint() {
        if (!searchKbdHint || !searchKbdKey) return;
        const selectVisible = Boolean(searchValueSelect && !searchValueSelect.classList.contains('d-none'));
        if (selectVisible) {
            searchKbdHint.classList.add('is-faded');
            return;
        }
        const hasText   = Boolean(searchInput && searchInput.value.trim() !== '');
        const hasFilter = Boolean(searchFieldSelect && searchFieldSelect.value !== '');
        const isFocused = document.activeElement === searchInput;
        const shortcuts = window.hmShortcuts;

        if (hasText || hasFilter) {
            const clearCfg = shortcuts ? shortcuts.getAction('songs.clear_search') : null;
            if (clearCfg && clearCfg.enabled && clearCfg.key) {
                searchKbdKey.setAttribute('data-shortcut-badge', 'songs.clear_search');
                shortcuts.updateBadgeElement(searchKbdKey, 'songs.clear_search');
                searchKbdHint.dataset.mode = 'clear';
                searchKbdHint.title = 'Limpiar búsqueda o filtro';
                searchKbdHint.classList.remove('is-faded');
                return;
            }
        }

        const focusCfg = shortcuts ? shortcuts.getAction('songs.focus_search') : null;
        if (focusCfg && focusCfg.enabled && focusCfg.key && !isFocused) {
            searchKbdKey.setAttribute('data-shortcut-badge', 'songs.focus_search');
            shortcuts.updateBadgeElement(searchKbdKey, 'songs.focus_search');
            searchKbdHint.dataset.mode = 'focus';
            searchKbdHint.title = 'Enfocar buscador';
            searchKbdHint.classList.remove('is-faded');
        } else {
            searchKbdHint.classList.add('is-faded');
        }
    }

    searchKbdHint?.addEventListener('click', () => {
        if (searchKbdHint.dataset.mode === 'clear') {
            if (!clearSearchTextOrValue()) {
                resetSearchFilterToAll();
            }
            syncSearchKbdHint();
        } else if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
    });

    searchInput?.addEventListener('input', syncSearchKbdHint);
    searchInput?.addEventListener('focus', syncSearchKbdHint);
    searchInput?.addEventListener('blur', syncSearchKbdHint);
    searchFieldSelect?.addEventListener('change', syncSearchKbdHint);
    searchValueSelect?.addEventListener('change', syncSearchKbdHint);
    window.addEventListener('DOMContentLoaded', syncSearchKbdHint);

    // Atajos configurables del listado de canciones (sin interferir con atajos nativos de Windows/macOS)
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (document.querySelector('.modal.show')) return;

        const shortcuts = window.hmShortcuts;
        const activeEl = document.activeElement;
        const isInSearchInput   = activeEl === searchInput;
        const isInSearchSelect  = activeEl === searchValueSelect || activeEl === searchFieldSelect;
        const isInSearchControl = isInSearchInput || isInSearchSelect;
        const isInOtherEditable = activeEl && !isInSearchControl && (
            shortcuts ? shortcuts.isEditableTarget(activeEl) : (
                activeEl.tagName === 'INPUT'
                || activeEl.tagName === 'TEXTAREA'
                || activeEl.tagName === 'SELECT'
                || activeEl.isContentEditable
            )
        );
        if (isInOtherEditable) return;

        const clearCfg = shortcuts ? shortcuts.getAction('songs.clear_search') : { enabled: true, key: 'Delete', shift: false };
        const matchesClear = shortcuts
            ? shortcuts.matches(e, 'songs.clear_search', { allowEditable: isInSearchControl })
            : (e.key === 'Delete' && !e.shiftKey);
        const isMacBackspaceFallback = Boolean(clearCfg && clearCfg.enabled && clearCfg.key === 'Delete' && !clearCfg.shift && e.key === 'Backspace' && !e.shiftKey);

        if (matchesClear) {
            e.preventDefault();
            if (!clearSearchTextOrValue()) {
                resetSearchFilterToAll();
            }
            return;
        }

        if (isMacBackspaceFallback) {
            if (isInSearchInput) {
                if (searchInput.value === '' && searchFieldSelect && searchFieldSelect.value !== '') {
                    e.preventDefault();
                    resetSearchFilterToAll();
                }
                return;
            }
            e.preventDefault();
            if (!clearSearchTextOrValue()) {
                resetSearchFilterToAll();
            }
            return;
        }

        if (isInSearchControl || (shortcuts && shortcuts.isEditableTarget(e.target))) return;
        if (document.querySelector('.offcanvas.show')) return;

        if (shortcuts && shortcuts.matches(e, 'songs.focus_search')) {
            e.preventDefault();
            if (searchValueSelect && !searchValueSelect.classList.contains('d-none')) {
                searchValueSelect.focus();
            } else if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        } else if (shortcuts && shortcuts.matches(e, 'songs.open_export')) {
            const exportBtn = document.getElementById('btnOpenSetlist');
            if (exportBtn) {
                e.preventDefault();
                exportBtn.click();
            }
        } else if (shortcuts && shortcuts.matches(e, 'songs.new_song')) {
            const newSongBtn = document.getElementById('btnNewSong');
            if (newSongBtn) {
                e.preventDefault();
                newSongBtn.click();
            }
        }
    });

    letterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const letter = btn.dataset.letter || '';
            onlyFavorites = false;
            onlyNotes     = false;
            if (letter === '') {
                activeLetter = '';
            } else {
                activeLetter = (activeLetter === letter) ? '' : letter;
            }

            syncFilterButtonsUI();
            applyFilters();
        });
    });

    btnFilterFavorites?.addEventListener('click', () => {
        onlyFavorites = !onlyFavorites;
        if (onlyFavorites) {
            activeLetter = '';
            onlyNotes    = false;
        }
        syncFilterButtonsUI();
        applyFilters();
    });

    btnFilterNotes?.addEventListener('click', () => {
        onlyNotes = !onlyNotes;
        if (onlyNotes) {
            activeLetter  = '';
            onlyFavorites = false;
        }
        syncFilterButtonsUI();
        applyFilters();
    });

    document.querySelectorAll('.hm-fav-btn[data-fav-song-id]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const songId = btn.dataset.favSongId || '';
            if (!songId || btn.disabled) return;

            btn.disabled = true;
            try {
                const formData = new FormData();
                formData.append('_token', CSRF_TOKEN);

                const res = await fetch(`${FAVORITE_URL_BASE}${encodeURIComponent(songId)}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: formData,
                });
                const data = await res.json();
                if (!res.ok || !data.ok) return;

                const isFav = Boolean(data.is_favorite);
                const row   = btn.closest('tr.song-row');
                if (row) {
                    row.dataset.isFavorite = isFav ? '1' : '0';
                }
                const targets = row
                    ? row.querySelectorAll(`.hm-fav-btn[data-fav-song-id="${songId}"]`)
                    : [btn];
                targets.forEach((favBtn) => {
                    favBtn.classList.toggle('is-favorite', isFav);
                    favBtn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                    favBtn.title = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
                    const icon = favBtn.querySelector('i');
                    if (icon) {
                        const isDropdownItem = favBtn.classList.contains('dropdown-item');
                        icon.className = isDropdownItem
                            ? (isFav ? 'bi bi-heart-fill text-danger' : 'bi bi-heart text-muted')
                            : (isFav ? 'bi bi-heart-fill' : 'bi bi-heart');
                    }
                    const label = favBtn.querySelector('.hm-fav-label');
                    if (label) {
                        label.textContent = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
                    }
                });

                updateFavoritesCountBadge();
                if (onlyFavorites) {
                    applyFilters();
                }
            } catch {
                // Ignorar error transitorio de red
            } finally {
                btn.disabled = false;
            }
        });
    });

    searchInput?.addEventListener('input', () => handleSearchChange(false));

    pageSizeSelect?.addEventListener('change', () => {
        const val = Number(pageSizeSelect.value || 20);
        if ([20, 50, 100].includes(val)) {
            pageSize = val;
            try { localStorage.setItem(PAGE_SIZE_KEY, String(pageSize)); } catch {}
            currentPage = 1;
            renderCurrentPage();
        }
    });

    selectAllCheckbox?.addEventListener('change', (e) => {
        const isChecked = e.target.checked;
        const changedIds = [];
        songRows.forEach(row => {
            if (row.style.display !== 'none') {
                const cb = row.querySelector('.song-checkbox');
                if (cb) {
                    cb.checked = isChecked;
                    changedIds.push(String(cb.value));
                }
            }
        });
        updateSelectionUI();
        if (typeof window.__hmSetlistBatchToggle === 'function') {
            window.__hmSetlistBatchToggle(changedIds, isChecked);
        }
    });

    songCheckboxes.forEach(cb => cb.addEventListener('change', () => {
        updateSelectionUI();
        const visiblePageRows = songRows.filter(r => r.style.display !== 'none');
        syncSelectAllCheckbox(visiblePageRows);
        if (typeof window.__hmSetlistToggle === 'function') {
            window.__hmSetlistToggle(String(cb.value), cb.checked);
        }
    }));

    const transferForm       = document.getElementById('transferSongForm');
    const transferSummary    = document.getElementById('transferSongSummary');
    const transferSelect     = document.getElementById('transfer_target_church_id');
    const transferBulkInputs = document.getElementById('transferBulkInputs');
    const btnConfirmTransfer = document.getElementById('btnConfirmTransfer');

    function populateTransferSelect(excludeTargetKey = '') {
        if (!transferSelect) return;
        const excludeKey = String(excludeTargetKey || '');
        const options = Array.isArray(TRANSFER_TARGETS)
            ? TRANSFER_TARGETS.filter(t => excludeKey === '' || String(t.id) !== excludeKey)
            : [];

        transferSelect.innerHTML = '';
        if (options.length > 1) {
            const defOpt = document.createElement('option');
            defOpt.value = '';
            defOpt.textContent = '— Selecciona un destino —';
            transferSelect.appendChild(defOpt);
        }
        options.forEach((t, idx) => {
            const opt = document.createElement('option');
            opt.value = String(t.id);
            opt.textContent = `${t.nombre} (${t.rol_nombre})`;
            if (options.length === 1 && idx === 0) opt.selected = true;
            transferSelect.appendChild(opt);
        });
        if (btnConfirmTransfer) btnConfirmTransfer.disabled = options.length === 0;
    }

    document.querySelectorAll('.btn-transfer-song').forEach(btn => {
        btn.addEventListener('click', () => {
            const songId        = btn.dataset.songId || '';
            const songTitle     = btn.dataset.songTitle || 'Alabanza';
            const songTargetKey = btn.dataset.songTargetKey || '';
            if (!songId || !transferForm) return;

            transferForm.action = `${TRANSFER_URL_BASE}${encodeURIComponent(songId)}`;
            if (transferBulkInputs) transferBulkInputs.innerHTML = '';
            if (transferSummary) {
                transferSummary.textContent = '';
                const label = document.createTextNode('Alabanza: ');
                const strong = document.createElement('strong');
                strong.textContent = songTitle;
                transferSummary.appendChild(label);
                transferSummary.appendChild(strong);
            }
            if (btnConfirmTransfer) {
                btnConfirmTransfer.innerHTML = '<i class="bi bi-copy me-1"></i>Copiar alabanza';
            }
            populateTransferSelect(songTargetKey);
        });
    });

    btnTransferSelected?.addEventListener('click', () => {
        const checked = songCheckboxes.filter(cb => cb.checked);
        if (!checked.length || !transferForm) return;

        transferForm.action = TRANSFER_BULK_URL;
        if (transferBulkInputs) {
            transferBulkInputs.innerHTML = '';
            checked.forEach(cb => {
                const input = document.createElement('input');
                input.type  = 'hidden';
                input.name  = 'song_ids[]';
                input.value = cb.value;
                transferBulkInputs.appendChild(input);
            });
        }
        if (transferSummary) {
            transferSummary.textContent = '';
            const countText = checked.length === 1 ? '1 alabanza seleccionada' : `${checked.length} alabanzas seleccionadas`;
            const strong = document.createElement('strong');
            strong.textContent = countText;
            transferSummary.appendChild(document.createTextNode('Se copiará(n) '));
            transferSummary.appendChild(strong);
            transferSummary.appendChild(document.createTextNode(' al destino seleccionado.'));
        }
        if (btnConfirmTransfer) {
            btnConfirmTransfer.innerHTML = checked.length === 1
                ? '<i class="bi bi-copy me-1"></i>Copiar alabanza'
                : `<i class="bi bi-copy me-1"></i>Copiar ${checked.length} alabanzas`;
        }
        populateTransferSelect('');
    });

    renderCurrentPage();

    // Offcanvas de Vista Previa de canción (bajo demanda con caché local)
    (function initSongPreviewOffcanvas() {
        const offcanvasEl = document.getElementById('songPreviewOffcanvas');
        const titleEl     = document.getElementById('songPreviewTitle');
        const openBtnEl   = document.getElementById('songPreviewOpenBtn');
        const metaEl      = document.getElementById('songPreviewMeta');
        const bodyEl      = document.getElementById('songPreviewBody');
        if (!offcanvasEl || !bodyEl) return;

        const PREVIEW_URL_BASE = <?= json_encode($baseUrl . '/songs/preview/', JSON_UNESCAPED_SLASHES) ?>;
        const SLIDES_URL_BASE  = <?= json_encode($baseUrl . '/songs/slides/', JSON_UNESCAPED_SLASHES) ?>;
        const previewCache = new Map();
        const escapeHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        function renderPreview(data) {
            const song   = data.song || {};
            const slides = Array.isArray(data.slides) ? data.slides : [];
            const isMix  = Boolean(data.is_mix);

            if (titleEl && song.titulo) {
                titleEl.textContent = song.titulo;
            }
            if (openBtnEl && song.id) {
                openBtnEl.href = `${SLIDES_URL_BASE}${song.id}`;
            }

            const metaChips = [];
            if (song.codigo) {
                metaChips.push(`<span class="hm-code-badge">${escapeHtml(song.codigo)}</span>`);
            }
            if (song.tono) {
                metaChips.push(`<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle">Tono: ${escapeHtml(song.tono)}</span>`);
            }
            if (song.tipo_nombre) {
                metaChips.push(`<span class="badge hm-badge-count">${escapeHtml(song.tipo_nombre)}</span>`);
            }
            if (song.idioma_nombre) {
                metaChips.push(`<span class="badge hm-badge-count"><i class="bi bi-translate me-1"></i>${escapeHtml(song.idioma_nombre)}</span>`);
            }
            if (!isMix && song.autores) {
                metaChips.push(`<span class="small text-muted"><i class="bi bi-mic me-1"></i>${escapeHtml(song.autores)}</span>`);
            }
            if (metaEl) {
                metaEl.innerHTML = metaChips.join('');
                metaEl.classList.toggle('d-none', metaChips.length === 0);
            }

            if (slides.length === 0) {
                bodyEl.innerHTML = '<div class="text-center text-muted small py-5">Esta canción no tiene letra registrada.</div>';
                return;
            }

            const parts = [];
            slides.forEach((sl, idx) => {
                if (isMix && sl.es_inicio) {
                    const subTone = sl.tono ? `<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle ms-2">${escapeHtml(sl.tono)}</span>` : '';
                    parts.push(`<div class="hm-preview-mix-header${idx > 0 ? ' mt-3' : ''}"><i class="bi bi-music-note-beamed me-1 text-primary"></i><span>${escapeHtml(sl.titulo || 'Alabanza')}</span>${subTone}</div>`);
                }
                const secHtml = sl.seccion
                    ? `<div class="hm-preview-stanza-label">${escapeHtml(sl.seccion)}</div>`
                    : '';
                const textHtml = escapeHtml(sl.texto || '').replace(/\n/g, '<br>');
                parts.push(`<div class="hm-preview-stanza">${secHtml}<div class="hm-preview-stanza-text">${textHtml}</div></div>`);
            });

            bodyEl.innerHTML = parts.join('');
            bodyEl.scrollTop = 0;
        }

        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.btn-preview-song');
            if (!btn) return;

            const songId    = btn.dataset.songId || '';
            const songTitle = btn.dataset.songTitle || 'Vista previa';
            if (!songId) return;

            if (titleEl) titleEl.textContent = songTitle;
            if (openBtnEl) openBtnEl.href = `${SLIDES_URL_BASE}${songId}`;

            if (previewCache.has(songId)) {
                renderPreview(previewCache.get(songId));
                return;
            }

            if (metaEl) metaEl.classList.add('d-none');
            bodyEl.innerHTML = '<div class="d-flex align-items-center justify-content-center gap-2 text-muted small py-5"><span class="spinner-border spinner-border-sm" role="status"></span>Cargando vista previa...</div>';

            try {
                const res = await fetch(`${PREVIEW_URL_BASE}${encodeURIComponent(songId)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'No se pudo cargar la vista previa.');
                }
                previewCache.set(songId, data);
                renderPreview(data);
            } catch (err) {
                bodyEl.innerHTML = `<div class="alert alert-danger py-2 small mb-0">${escapeHtml(err.message || 'Error al cargar la vista previa.')}</div>`;
            }
        });
    })();

    // Planificador de Culto / Ensayo (sincronizado con checkboxes + persistencia local)
    (function initSetlistPlanner() {
        const offcanvasEl = document.getElementById('setlistOffcanvas');
        const itemsEl     = document.getElementById('setlistItems');
        const toolbarEl   = document.getElementById('setlistToolbar');
        const clearBtn    = document.getElementById('btnClearSetlist');
        const copyBtn     = document.getElementById('btnCopySetlist');
        const countBadges = Array.from(document.querySelectorAll('.hm-setlist-count'));
        if (!offcanvasEl || !itemsEl) return;

        const SLIDES_URL_BASE = <?= json_encode($baseUrl . '/songs/slides/', JSON_UNESCAPED_SLASHES) ?>;
        const SETLIST_KEY     = <?= json_encode('hm_setlist_v1_' . (int) ($selectedChurchId ?? 0) . '_' . (int) ($currentUserId ?? 0), JSON_UNESCAPED_SLASHES) ?>;

        const escapeHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        // Mapa de metadatos de canciones disponibles en la tabla actual
        const songMap = new Map();
        songRows.forEach((row) => {
            const cb = row.querySelector('.song-checkbox');
            if (!cb) return;
            const id     = String(cb.value);
            const title  = (row.querySelector('.hm-song-title-link')?.textContent || '').trim();
            const code   = (row.dataset.searchCode || '').trim();
            const tone   = (row.dataset.searchTone || '').trim();
            const type   = (row.dataset.searchType || '').trim();
            const pagina = (row.dataset.songPagina || '').trim();
            const numero = (row.dataset.songNumero || '').trim();
            songMap.set(id, { id, title, code, tone, type, pagina, numero, cb, row });
        });

        // Drag & drop habilitado únicamente en escritorio (puntero fino + ancho desktop)
        const desktopDndMql = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 992px)');
        let draggedId = null;
        let setlistIds = [];

        function loadSetlist() {
            try {
                const raw = localStorage.getItem(SETLIST_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                if (Array.isArray(parsed)) {
                    setlistIds = parsed.map(String).filter((id) => songMap.has(id));
                }
            } catch {
                setlistIds = [];
            }
            // Aplicar selección inicial a checkboxes
            const idSet = new Set(setlistIds);
            songMap.forEach((meta, id) => {
                meta.cb.checked = idSet.has(id);
            });
            updateSelectionUI();
            const visiblePageRows = songRows.filter((r) => r.style.display !== 'none');
            syncSelectAllCheckbox(visiblePageRows);
        }

        function saveSetlist() {
            try {
                localStorage.setItem(SETLIST_KEY, JSON.stringify(setlistIds));
            } catch {}
        }

        function renderSetlist() {
            const total = setlistIds.length;
            const isDesktopDnd = desktopDndMql.matches;
            countBadges.forEach((b) => { b.textContent = String(total); });
            if (clearBtn) clearBtn.disabled = total === 0;
            if (copyBtn) copyBtn.disabled = total === 0;

            if (total === 0) {
                itemsEl.innerHTML = `
                    <div class="text-center text-muted py-5 px-3">
                        <i class="bi bi-box-arrow-up d-block mb-2" style="font-size: 2rem; opacity: 0.45;"></i>
                        <div class="fw-semibold small mb-1">No hay canciones seleccionadas</div>
                        <div class="small">Marca canciones con la casilla izquierda en la tabla para copiar el listado, exportar a PDF, imprimir o copiar a otro espacio.</div>
                    </div>
                `;
                return;
            }

            const html = setlistIds.map((id, idx) => {
                const meta = songMap.get(id);
                if (!meta) return '';
                const isFirst = idx === 0;
                const isLast  = idx === total - 1;
                const toneChip = meta.tone
                    ? `<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle" style="font-size: 0.68rem;">${escapeHtml(meta.tone)}</span>`
                    : '';
                const codeChip = meta.code
                    ? `<span class="hm-code-badge" style="font-size: 0.68rem;">${escapeHtml(meta.code)}</span>`
                    : '';
                const typeText = meta.type
                    ? `<span class="text-muted" style="font-size: 0.72rem;">${escapeHtml(meta.type)}</span>`
                    : '';
                const dragAttr = isDesktopDnd ? ' draggable="true"' : '';
                const dragHandle = isDesktopDnd
                    ? `<span class="hm-setlist-drag-handle" title="Arrastrar para reordenar" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>`
                    : '';
                const moveButtons = isDesktopDnd
                    ? ''
                    : `
                            <button type="button" class="hm-back-btn btn-setlist-up" data-index="${idx}" ${isFirst ? 'disabled' : ''} title="Subir" aria-label="Subir">
                                <i class="bi bi-chevron-up"></i>
                            </button>
                            <button type="button" class="hm-back-btn btn-setlist-down" data-index="${idx}" ${isLast ? 'disabled' : ''} title="Bajar" aria-label="Bajar">
                                <i class="bi bi-chevron-down"></i>
                            </button>`;

                return `
                    <div class="hm-setlist-item" data-setlist-id="${escapeHtml(id)}"${dragAttr}>
                        ${dragHandle}
                        <span class="hm-setlist-order">${idx + 1}</span>
                        <div class="min-w-0 flex-grow-1">
                            <a href="${SLIDES_URL_BASE}${encodeURIComponent(id)}" class="fw-semibold text-decoration-none d-block text-truncate hm-song-title-link">
                                ${escapeHtml(meta.title || 'Canción')}
                            </a>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                ${codeChip}${toneChip}${typeText}
                            </div>
                        </div>
                        <div class="hm-setlist-actions flex-shrink-0">
                            ${moveButtons}
                            <button type="button" class="hm-back-btn hm-back-btn-danger btn-setlist-remove" data-id="${escapeHtml(id)}" title="Quitar del listado" aria-label="Quitar del listado">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            itemsEl.innerHTML = html;
        }

        if (typeof desktopDndMql.addEventListener === 'function') {
            desktopDndMql.addEventListener('change', renderSetlist);
        }

        function clearDragClasses() {
            itemsEl.querySelectorAll('.hm-setlist-item').forEach((el) => {
                el.classList.remove('is-dragging', 'is-drag-over-top', 'is-drag-over-bottom');
            });
        }

        itemsEl.addEventListener('dragstart', (e) => {
            if (!desktopDndMql.matches) return;
            const item = e.target.closest('.hm-setlist-item');
            if (!item) return;
            draggedId = String(item.dataset.setlistId || '');
            if (!draggedId) return;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', draggedId);
            requestAnimationFrame(() => item.classList.add('is-dragging'));
        });

        itemsEl.addEventListener('dragover', (e) => {
            if (!desktopDndMql.matches || !draggedId) return;
            const item = e.target.closest('.hm-setlist-item');
            if (!item || String(item.dataset.setlistId || '') === draggedId) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            const rect = item.getBoundingClientRect();
            const insertAfter = (e.clientY - rect.top) > rect.height / 2;
            itemsEl.querySelectorAll('.hm-setlist-item').forEach((el) => {
                if (el !== item) el.classList.remove('is-drag-over-top', 'is-drag-over-bottom');
            });
            item.classList.toggle('is-drag-over-bottom', insertAfter);
            item.classList.toggle('is-drag-over-top', !insertAfter);
        });

        itemsEl.addEventListener('dragleave', (e) => {
            const item = e.target.closest('.hm-setlist-item');
            if (!item || item.contains(e.relatedTarget)) return;
            item.classList.remove('is-drag-over-top', 'is-drag-over-bottom');
        });

        itemsEl.addEventListener('drop', (e) => {
            if (!desktopDndMql.matches || !draggedId) return;
            const item = e.target.closest('.hm-setlist-item');
            if (!item) return;
            e.preventDefault();
            const targetId = String(item.dataset.setlistId || '');
            const insertAfter = item.classList.contains('is-drag-over-bottom');
            clearDragClasses();
            if (!targetId || targetId === draggedId) {
                draggedId = null;
                return;
            }
            const fromIdx = setlistIds.indexOf(draggedId);
            if (fromIdx === -1) {
                draggedId = null;
                return;
            }
            const [moved] = setlistIds.splice(fromIdx, 1);
            let toIdx = setlistIds.indexOf(targetId);
            if (toIdx === -1) {
                setlistIds.push(moved);
            } else {
                if (insertAfter) toIdx += 1;
                setlistIds.splice(toIdx, 0, moved);
            }
            draggedId = null;
            saveSetlist();
            renderSetlist();
        });

        itemsEl.addEventListener('dragend', () => {
            draggedId = null;
            clearDragClasses();
        });

        window.__hmSetlistToggle = function (id, checked) {
            const sid = String(id);
            if (!songMap.has(sid)) return;
            if (checked) {
                if (!setlistIds.includes(sid)) setlistIds.push(sid);
            } else {
                setlistIds = setlistIds.filter((item) => item !== sid);
            }
            saveSetlist();
            renderSetlist();
        };

        window.__hmSetlistBatchToggle = function (ids, checked) {
            if (checked) {
                ids.forEach((id) => {
                    const sid = String(id);
                    if (songMap.has(sid) && !setlistIds.includes(sid)) {
                        setlistIds.push(sid);
                    }
                });
            } else {
                const removeSet = new Set(ids.map(String));
                setlistIds = setlistIds.filter((item) => !removeSet.has(item));
            }
            saveSetlist();
            renderSetlist();
        };

        itemsEl.addEventListener('click', (e) => {
            const upBtn = e.target.closest('.btn-setlist-up');
            if (upBtn) {
                const idx = Number(upBtn.dataset.index);
                if (idx > 0 && idx < setlistIds.length) {
                    [setlistIds[idx - 1], setlistIds[idx]] = [setlistIds[idx], setlistIds[idx - 1]];
                    saveSetlist();
                    renderSetlist();
                }
                return;
            }

            const downBtn = e.target.closest('.btn-setlist-down');
            if (downBtn) {
                const idx = Number(downBtn.dataset.index);
                if (idx >= 0 && idx < setlistIds.length - 1) {
                    [setlistIds[idx], setlistIds[idx + 1]] = [setlistIds[idx + 1], setlistIds[idx]];
                    saveSetlist();
                    renderSetlist();
                }
                return;
            }

            const remBtn = e.target.closest('.btn-setlist-remove');
            if (remBtn) {
                const id = String(remBtn.dataset.id || '');
                const meta = songMap.get(id);
                if (meta) meta.cb.checked = false;
                setlistIds = setlistIds.filter((item) => item !== id);
                saveSetlist();
                updateSelectionUI();
                const visiblePageRows = songRows.filter((r) => r.style.display !== 'none');
                syncSelectAllCheckbox(visiblePageRows);
                renderSetlist();
            }
        });

        clearBtn?.addEventListener('click', () => {
            setlistIds.forEach((id) => {
                const meta = songMap.get(id);
                if (meta) meta.cb.checked = false;
            });
            setlistIds = [];
            saveSetlist();
            updateSelectionUI();
            const visiblePageRows = songRows.filter((r) => r.style.display !== 'none');
            syncSelectAllCheckbox(visiblePageRows);
            renderSetlist();
        });

        async function copyTextSafe(text) {
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    return true;
                } catch {}
            }
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.left = '-9999px';
            offcanvasEl.appendChild(ta);
            ta.focus();
            ta.select();
            ta.setSelectionRange(0, text.length);
            let ok = false;
            try {
                ok = document.execCommand('copy');
            } catch {
                ok = false;
            }
            ta.remove();
            return ok;
        }

        copyBtn?.addEventListener('click', async () => {
            if (setlistIds.length === 0) return;
            const lines = setlistIds.map((id, idx) => {
                const meta = songMap.get(id);
                if (!meta) return '';
                const refParts = [];
                if (meta.pagina) refParts.push(`Pág. ${meta.pagina}`);
                if (meta.numero) refParts.push(`N° ${meta.numero}`);
                const refSuffix = refParts.length > 0 ? ` (${refParts.join(' · ')})` : '';
                return `${idx + 1}. ${meta.title}${refSuffix}`;
            }).filter(Boolean);
            const text = `Listado de canciones:\n${lines.join('\n')}`;
            const copied = await copyTextSafe(text);
            const origHtml  = copyBtn.innerHTML;
            const origTitle = copyBtn.title;
            copyBtn.innerHTML = copied
                ? '<i class="bi bi-check-lg text-success"></i>'
                : '<i class="bi bi-exclamation-triangle text-danger"></i>';
            copyBtn.title = copied ? 'Listado copiado' : 'No se pudo copiar';
            setTimeout(() => {
                copyBtn.innerHTML = origHtml;
                copyBtn.title = origTitle;
            }, 1600);
        });

        loadSetlist();
        renderSetlist();
    })();
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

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
                <a href="<?= htmlspecialchars($songsDraftsLink, ENT_QUOTES, 'UTF-8') ?>" class="btn hm-btn-draft btn-sm" title="Ver borradores guardados">
                    <i class="bi bi-file-earmark-text me-1"></i>Borradores
                    <span class="badge rounded-pill hm-btn-draft-badge ms-1"><?= $draftCount ?></span>
                </a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <a href="<?= htmlspecialchars($songsDeletedLink, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-danger btn-sm" title="Ver canciones eliminadas">
                    <i class="bi bi-trash3 me-1"></i>Eliminadas
                    <?php if ($deletedCount > 0): ?>
                        <span class="badge rounded-pill text-bg-danger ms-1"><?= $deletedCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($canEdit && !$showDeleted): ?>
            <a href="<?= htmlspecialchars($baseUrl . '/songs/create', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Nueva Canción
            </a>
        <?php endif; ?>

        <?php if ($showBulkCol): ?>
            <?php if ($isAdmin): ?>
                <form id="exportAllForm" action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="d-none">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="export_all" value="1">
                </form>
            <?php endif; ?>

            <div class="dropdown">
                <button type="button" class="hm-back-btn"
                        data-bs-toggle="dropdown" aria-expanded="false"
                        title="Opciones de exportación" aria-label="Opciones de exportación">
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <button type="submit"
                                form="repertoireForm"
                                formaction="<?= htmlspecialchars($baseUrl . '/songs/export-pdf-repertoire', ENT_QUOTES, 'UTF-8') ?>"
                                id="btnExportSelectedPdf"
                                class="dropdown-item"
                                disabled>
                            <i class="bi bi-file-earmark-pdf me-2 text-danger"></i>Exportar Selección (.pdf) (<span class="hm-selected-count">0</span>)
                        </button>
                    </li>
                    <li>
                        <button type="submit"
                                form="repertoireForm"
                                formaction="<?= htmlspecialchars($baseUrl . '/songs/print-repertoire', ENT_QUOTES, 'UTF-8') ?>"
                                formtarget="_blank"
                                id="btnPrintSelected"
                                class="dropdown-item"
                                disabled>
                            <i class="bi bi-printer me-2 text-secondary"></i>Imprimir Selección (<span class="hm-selected-count">0</span>)
                        </button>
                    </li>
                    <?php if (!empty($transferTargets)): ?>
                        <li>
                            <button type="button"
                                    id="btnTransferSelected"
                                    class="dropdown-item"
                                    data-bs-toggle="modal"
                                    data-bs-target="#transferSongModal"
                                    disabled>
                                <i class="bi bi-arrow-left-right me-2 text-primary"></i>Copiar selección a otro espacio (<span class="hm-selected-count">0</span>)
                            </button>
                        </li>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <button type="submit" form="exportAllForm" class="dropdown-item" <?= empty($songs) ? 'disabled' : '' ?>>
                                <i class="bi bi-cloud-download me-2 text-success"></i>Exportar Todo (.js)
                            </button>
                        </li>
                        <li>
                            <button type="submit" form="repertoireForm" id="btnExportSelected" class="dropdown-item" disabled>
                                <i class="bi bi-filetype-js me-2 text-primary"></i>Exportar Selección (.js) (<span class="hm-selected-count">0</span>)
                            </button>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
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
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div class="flex-grow-1" style="max-width: 540px;">
                <div class="input-group input-group-sm">
                    <select id="songSearchField" class="form-select flex-grow-0" style="width: auto;" aria-label="Campo de búsqueda" title="Filtrar búsqueda por campo">
                        <option value="" selected>Todos</option>
                        <option value="code">Código</option>
                        <option value="title">Título</option>
                        <option value="tone">Tono</option>
                        <option value="author">Autor</option>
                        <option value="topic">Tópico</option>
                        <option value="type">Tipo</option>
                        <option value="content">Contenido</option>
                    </select>
                    <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="songSearch" class="form-control" placeholder="Buscar por código, título, tono, autor, tópico o tipo..." autocomplete="off">
                    <select id="songSearchValueSelect" class="form-select d-none" aria-label="Filtrar por opción"></select>
                </div>
                <p id="searchContentStatus" class="small text-muted mt-1 mb-0 d-none"></p>
            </div>
            <?php if (!empty($isSuperAdmin) && empty($activeChurchId) && !empty($churches)): ?>
                <div class="hm-header-filters">
                    <form method="GET" action="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="m-0 hm-filter-church">
                        <?php if ($showDrafts): ?><input type="hidden" name="borradores" value="1"><?php endif; ?>
                        <?php if ($showDeleted): ?><input type="hidden" name="eliminadas" value="1"><?php endif; ?>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-building"></i></span>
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
        </div>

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
                                data-code-letter="<?= htmlspecialchars($codeLetter, ENT_QUOTES, 'UTF-8') ?>"
                                data-is-favorite="<?= $isFav ? '1' : '0' ?>"
                                data-is-note="<?= $isNote ? '1' : '0' ?>"
                                data-search-code="<?= htmlspecialchars((string) ($s['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-title="<?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?>"
                                data-search-tone="<?= htmlspecialchars((string) ($s['tono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-author="<?= htmlspecialchars((string) ($s['autores'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-topic="<?= htmlspecialchars(implode(' ', $topicLabels), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-topic-list="<?= htmlspecialchars(implode('||', $topicLabels), ENT_QUOTES, 'UTF-8') ?>"
                                data-search-type="<?= htmlspecialchars((string) ($s['tipo_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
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
                                    <?= htmlspecialchars($s['autores'] ?? 'Sin autor / intérprete', ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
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
                                            <?php
                                            $songChurchId         = (int) ($s['id_iglesia'] ?? 0);
                                            $songTargetKey        = $songChurchId > 0 ? (string) $songChurchId : 'personal';
                                            $rowHasTransferTarget = false;
                                            if (!empty($transferTargets)) {
                                                foreach ($transferTargets as $tCh) {
                                                    if ((string) ($tCh['id'] ?? '') !== $songTargetKey) {
                                                        $rowHasTransferTarget = true;
                                                        break;
                                                    }
                                                }
                                            }
                                            ?>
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
                                            <?php $isOwner = $currentUserId !== null && (int) ($s['usuario_cre'] ?? 0) === $currentUserId; ?>
                                            <?php if ($canEdit && ((int) $s['editable'] === 1 || $isAdmin || $isOwner)): ?>
                                                <a href="<?= htmlspecialchars($baseUrl . '/songs/edit/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                   class="hm-back-btn hm-back-btn-primary" title="Editar" aria-label="Editar">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($canEdit && ((int) $s['eliminable'] === 1 || $isAdmin || $isOwner)): ?>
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
                <div class="alert alert-light border small text-muted mb-0">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    Se creará una <strong>copia independiente</strong> en el destino seleccionado (letra, tono, autores, tópicos y mix si aplica), asociada a tu usuario. <strong>No</strong> se copian los favoritos ni queda enlazada a la canción original.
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
        '':       'Buscar por código, título, tono, autor, tópico o tipo...',
        code:     'Buscar por código...',
        title:    'Buscar por título...',
        tone:     'Buscar por tono...',
        author:   'Buscar por autor o intérprete...',
        topic:    'Buscar por tópico...',
        type:     'Buscar por tipo de canción...',
        content:  'Buscar frase o palabra dentro de las diapositivas...',
    };

    const SELECTABLE_FIELDS = {
        tone:   'Todos los tonos',
        type:   'Todos los tipos',
        author: 'Todos los autores',
        topic:  'Todos los tópicos',
    };
    const fieldOptionMaps = {
        tone:   new Map(),
        type:   new Map(),
        author: new Map(),
        topic:  new Map(),
    };
    const rowFieldItems = new WeakMap();

    songRows.forEach(row => {
        row.dataset.normCode   = normalizeSearchText(row.dataset.searchCode);
        row.dataset.normTitle  = normalizeSearchText(row.dataset.searchTitle);
        row.dataset.normTone   = normalizeSearchText(row.dataset.searchTone);
        row.dataset.normAuthor = normalizeSearchText(row.dataset.searchAuthor);
        row.dataset.normTopic  = normalizeSearchText(row.dataset.searchTopic);
        row.dataset.normType   = normalizeSearchText(row.dataset.searchType);
        row.dataset.normAll    = [
            row.dataset.normCode,
            row.dataset.normTitle,
            row.dataset.normTone,
            row.dataset.normAuthor,
            row.dataset.normTopic,
            row.dataset.normType,
        ].join(' ');

        const toneVal    = (row.dataset.searchTone || '').trim();
        const typeVal    = (row.dataset.searchType || '').trim();
        const authorVals = (row.dataset.searchAuthor || '').split(',').map(s => s.trim()).filter(Boolean);
        const topicVals  = (row.dataset.searchTopicList || '').split('||').map(s => s.trim()).filter(Boolean);

        const toneSet   = new Set();
        const typeSet   = new Set();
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
            case 'code':   return row.dataset.normCode || '';
            case 'title':  return row.dataset.normTitle || '';
            case 'tone':   return row.dataset.normTone || '';
            case 'author': return row.dataset.normAuthor || '';
            case 'topic':  return row.dataset.normTopic || '';
            case 'type':   return row.dataset.normType || '';
            default:       return row.dataset.normAll || '';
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
        return true;
    }

    // Atajo Suprimir (Windows/Linux o Fn+Delete en Mac) y Delete/Backspace (Mac):
    // 1ra pulsación borra lo escrito/seleccionado en el buscador; 2da pulsación vuelve el filtro a "Todos"
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.altKey) return;
        if (document.querySelector('.modal.show')) return;

        const isDeleteKey    = e.key === 'Delete';
        const isBackspaceKey = e.key === 'Backspace';
        if (!isDeleteKey && !isBackspaceKey) return;

        const activeEl = document.activeElement;
        const isInSearchInput = activeEl === searchInput;
        const isInOtherEditable = activeEl && !isInSearchInput && (
            activeEl.tagName === 'INPUT'
            || activeEl.tagName === 'TEXTAREA'
            || activeEl.isContentEditable
        );
        if (isInOtherEditable) return;

        if (isDeleteKey) {
            e.preventDefault();
            if (!clearSearchTextOrValue()) {
                resetSearchFilterToAll();
            }
            return;
        }

        // Backspace (tecla Delete ⌫ en Mac)
        if (isInSearchInput) {
            if (e.metaKey) {
                e.preventDefault();
                if (!clearSearchTextOrValue()) {
                    resetSearchFilterToAll();
                }
            } else if (searchInput.value === '' && searchFieldSelect && searchFieldSelect.value !== '') {
                e.preventDefault();
                resetSearchFilterToAll();
            }
            return;
        }

        e.preventDefault();
        if (!clearSearchTextOrValue()) {
            resetSearchFilterToAll();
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
                btn.classList.toggle('is-favorite', isFav);
                btn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                btn.title = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = isFav ? 'bi bi-heart-fill' : 'bi bi-heart';
                }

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
        songRows.forEach(row => {
            if (row.style.display !== 'none') {
                const cb = row.querySelector('.song-checkbox');
                if (cb) cb.checked = isChecked;
            }
        });
        updateSelectionUI();
    });

    songCheckboxes.forEach(cb => cb.addEventListener('change', () => {
        updateSelectionUI();
        const visiblePageRows = songRows.filter(r => r.style.display !== 'none');
        syncSelectAllCheckbox(visiblePageRows);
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
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

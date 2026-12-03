<?php
$scriptDir     = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl       = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$canEdit       = \App\Core\Auth::hasRole(['Administrador', 'Editor']);
$isAdmin       = \App\Core\Auth::hasRole(['Administrador']);
$currentUserId = \App\Core\Auth::id();
$showDeleted   = !empty($showDeleted) && $isAdmin;
$deletedCount  = (int) ($deletedCount ?? 0);
$showBulkCol   = $isAdmin && !$showDeleted;

$alphabet = range('A', 'Z');
$letterCounts = [];
foreach ($songs as $songItem) {
    $firstChar = strtoupper(substr(trim((string) ($songItem['codigo'] ?? '')), 0, 1));
    if ($firstChar !== '') {
        $letterCounts[$firstChar] = ($letterCounts[$firstChar] ?? 0) + 1;
    }
}

$minorWords = [
    'y', 'e', 'o', 'u', 'ni', 'a', 'al', 'de', 'del', 'el', 'la', 'las', 'los', 'lo',
    'en', 'con', 'sin', 'por', 'para', 'un', 'una', 'unos', 'unas', 'que', 'se',
];
$formatSongTitle = static function (string $rawTitle) use ($minorWords): string {
    $trimmed = trim($rawTitle);
    if ($trimmed === '') {
        return '';
    }
    $tokens = preg_split('/(\s+)/u', $trimmed, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$trimmed];
    $wordIdx = 0;
    $out = '';
    foreach ($tokens as $tok) {
        if ($tok === '' || preg_match('/^\s+$/u', $tok)) {
            $out .= $tok;
            continue;
        }
        // Separar signos iniciales (¡, ¿, (, ", “) de la palabra real
        if (preg_match('/^([¡¿(\[\{"“‘\x27]*)(.+)$/u', $tok, $m)) {
            $lead = $m[1];
            $core = $m[2];
        } else {
            $lead = '';
            $core = $tok;
        }
        $lower = mb_strtolower($core, 'UTF-8');
        $cleanWord = trim($lower, ",.;:!?)]}\"”’'");
        if ($wordIdx > 0 && in_array($cleanWord, $minorWords, true)) {
            $out .= $lead . $lower;
        } else {
            $out .= $lead . mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($lower, 1, null, 'UTF-8');
        }
        $wordIdx++;
    }
    return $out;
};
ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title">
            <?php if ($showDeleted): ?>
                <i class="bi bi-trash3 me-2 text-danger"></i>Canciones Eliminadas
            <?php else: ?>
                <i class="bi bi-music-note-list me-2 text-primary"></i>Himnario
            <?php endif; ?>
        </h1>
        <p class="text-muted small mb-0" id="visibleSongsCount"><?= count($songs) ?> <?= count($songs) === 1 ? 'canción disponible' : 'canciones disponibles' ?></p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($isAdmin): ?>
            <?php if ($showDeleted): ?>
                <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm" title="Volver a canciones activas">
                    <i class="bi bi-arrow-left me-1"></i>Ver activas
                </a>
            <?php else: ?>
                <a href="<?= htmlspecialchars($baseUrl . '/songs?eliminadas=1', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-danger btn-sm" title="Ver canciones eliminadas">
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
            <form id="exportAllForm" action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="d-none">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="export_all" value="1">
            </form>

            <div class="dropdown">
                <button type="button" class="btn btn-outline-secondary btn-sm"
                        data-bs-toggle="dropdown" aria-expanded="false"
                        title="Opciones de exportación" aria-label="Opciones de exportación">
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <button type="submit" form="exportAllForm" class="dropdown-item" <?= empty($songs) ? 'disabled' : '' ?>>
                            <i class="bi bi-cloud-download me-2 text-success"></i>Exportar Todo (.js)
                        </button>
                    </li>
                    <li>
                        <button type="submit" form="repertoireForm" id="btnExportSelected" class="dropdown-item" disabled>
                            <i class="bi bi-filetype-js me-2 text-primary"></i>Exportar Selección (<span id="selectedCount">0</span>)
                        </button>
                    </li>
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
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-column gap-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 flex-grow-1">
                <div class="input-group input-group-sm" style="max-width: 420px;">
                    <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="songSearch" class="form-control" placeholder="Filtrar por código, título, tono o autor...">
                </div>
                <button type="button" id="btnToggleAdvancedSearch" class="btn btn-outline-primary btn-sm text-nowrap">
                    <i class="bi bi-file-earmark-text me-1"></i>Búsqueda avanzada
                </button>
            </div>
            <?php if ($isAdmin): ?>
                <span class="small text-muted">
                    Marca las canciones del servicio para descargarlas juntas en un archivo <code>.js</code>.
                </span>
            <?php endif; ?>
        </div>

        <!-- Panel diferenciado de Búsqueda Avanzada (solo dentro del contenido de cada diapositiva) -->
        <div id="advancedSearchPanel" class="hm-advanced-search-box d-none">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <span class="small fw-semibold text-primary">
                    <i class="bi bi-stars me-1"></i>Búsqueda avanzada · Solo contenido dentro de diapositivas
                </span>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">
                    Consulta directa al presionar Buscar
                </span>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <div class="input-group input-group-sm flex-grow-1">
                    <span class="input-group-text bg-white"><i class="bi bi-blockquote-left text-primary"></i></span>
                    <input type="text" id="advancedLyricsInput" class="form-control"
                           placeholder="Ej: una frase o palabra que aparece dentro de la letra...">
                </div>
                <div class="d-flex gap-2">
                    <button type="button" id="btnRunAdvancedSearch" class="btn btn-primary btn-sm text-nowrap">
                        <i class="bi bi-search me-1"></i>Buscar en slides
                    </button>
                    <button type="button" id="btnClearAdvancedSearch" class="btn btn-outline-secondary btn-sm text-nowrap d-none">
                        <i class="bi bi-x-lg me-1"></i>Limpiar
                    </button>
                </div>
            </div>
            <p id="advancedSearchStatus" class="small text-muted mt-2 mb-0 d-none"></p>
        </div>

        <!-- Filtro rápido por letra inicial del código -->
        <div class="hm-letter-bar" role="group" aria-label="Filtrar canciones por letra inicial del código">
            <button type="button" class="hm-letter-btn hm-letter-all active" data-letter="">Todas</button>
            <?php foreach ($alphabet as $letter): ?>
                <?php
                $count = $letterCounts[$letter] ?? 0;
                $btnTitle = $count > 0
                    ? "Ver códigos que empiezan con {$letter} ({$count})"
                    : "Sin canciones con código {$letter}";
                ?>
                <button type="button"
                        class="hm-letter-btn"
                        data-letter="<?= $letter ?>"
                        <?= $count === 0 ? 'disabled' : '' ?>
                        title="<?= htmlspecialchars($btnTitle, ENT_QUOTES, 'UTF-8') ?>">
                    <?= $letter ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($showBulkCol): ?>
        <form id="repertoireForm" action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST">
            <?= \App\Core\Csrf::field() ?>
    <?php endif; ?>

        <div class="table-responsive hm-table-scroll">
            <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-wide" id="songsTable">
                <thead>
                    <tr>
                        <?php if ($showBulkCol): ?>
                            <th style="width: 42px;" class="text-center">
                                <input class="form-check-input" type="checkbox" id="selectAllVisible" title="Seleccionar visibles">
                            </th>
                        <?php endif; ?>
                        <th style="width: 88px;">Código</th>
                        <th style="min-width: 210px;">Título</th>
                        <th style="width: 68px;" class="text-center">Pág.</th>
                        <th style="width: 68px;" class="text-center">N°</th>
                        <th style="width: 84px;">Tono</th>
                        <th style="width: 110px;">Tipo</th>
                        <th style="min-width: 150px;">Autor(es)</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($songs)): ?>
                        <tr>
                            <td colspan="<?= $showBulkCol ? 9 : 8 ?>" class="text-center text-muted py-4">
                                <?= $showDeleted ? 'No hay canciones eliminadas.' : 'No hay canciones registradas aún.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($songs as $s): ?>
                            <?php $codeLetter = strtoupper(substr(trim((string) ($s['codigo'] ?? '')), 0, 1)); ?>
                            <tr class="song-row"
                                data-song-id="<?= (int) $s['id'] ?>"
                                data-code-letter="<?= htmlspecialchars($codeLetter, ENT_QUOTES, 'UTF-8') ?>">
                                <?php if ($showBulkCol): ?>
                                    <td class="text-center">
                                        <input class="form-check-input song-checkbox" type="checkbox" name="song_ids[]" value="<?= (int) $s['id'] ?>">
                                    </td>
                                <?php endif; ?>
                                <td class="text-nowrap">
                                    <span class="hm-code-badge"><?= htmlspecialchars($s['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                           class="hm-song-title-link text-decoration-none">
                                            <?= htmlspecialchars($formatSongTitle((string) $s['titulo']), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </div>
                                    <div class="hm-lyrics-match-snippet small text-primary-emphasis fst-italic mt-1 d-none"></div>
                                </td>
                                <td class="text-center text-nowrap small text-muted">
                                    <?= !empty($s['pagina']) ? (int) $s['pagina'] : '—' ?>
                                </td>
                                <td class="text-center text-nowrap small text-muted">
                                    <?= !empty($s['numero']) ? (int) $s['numero'] : '—' ?>
                                </td>
                                <td class="text-nowrap">
                                    <?php if (!empty($s['tono'])): ?>
                                        <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                                            <?= htmlspecialchars($s['tono'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge rounded-pill text-bg-light border text-secondary">
                                        <?= htmlspecialchars($s['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    <?= htmlspecialchars($s['autores'] ?? 'Anónimo / Sin autor', ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                           class="btn btn-outline-success btn-sm" title="Ver diapositivas">
                                            <i class="bi bi-easel"></i>
                                        </a>

                                        <?php if ($showDeleted && $isAdmin): ?>
                                            <button type="submit"
                                                    form="restoreForm_<?= (int) $s['id'] ?>"
                                                    class="btn btn-success btn-sm"
                                                    title="Restablecer canción al himnario activo"
                                                    onclick="return confirm('¿Restablecer esta canción al himnario activo?');">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer
                                            </button>
                                        <?php else: ?>
                                            <?php $isOwner = $currentUserId !== null && (int) ($s['usuario_cre'] ?? 0) === $currentUserId; ?>
                                            <?php if ($canEdit && ((int) $s['editable'] === 1 || $isAdmin || $isOwner)): ?>
                                                <a href="<?= htmlspecialchars($baseUrl . '/songs/edit/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                   class="btn btn-outline-primary btn-sm" title="Editar">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($canEdit && ((int) $s['eliminable'] === 1 || $isAdmin || $isOwner)): ?>
                                                <button type="submit"
                                                        form="deleteForm_<?= (int) $s['id'] ?>"
                                                        class="btn btn-outline-danger btn-sm"
                                                        title="Eliminar"
                                                        onclick="return confirm('¿Seguro que deseas eliminar esta canción?');">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="noResultsRow" class="d-none">
                            <td colspan="<?= $showBulkCol ? 9 : 8 ?>" class="text-center text-muted py-4">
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

<script>
(() => {
    const PAGE_SIZE_KEY     = 'himnario_songs_page_size';
    const SEARCH_LYRICS_URL = <?= json_encode($baseUrl . '/songs/search-lyrics', JSON_UNESCAPED_SLASHES) ?>;
    const searchInput       = document.getElementById('songSearch');
    const btnToggleAdv      = document.getElementById('btnToggleAdvancedSearch');
    const advPanel          = document.getElementById('advancedSearchPanel');
    const advInput          = document.getElementById('advancedLyricsInput');
    const btnRunAdv         = document.getElementById('btnRunAdvancedSearch');
    const btnClearAdv       = document.getElementById('btnClearAdvancedSearch');
    const advStatus         = document.getElementById('advancedSearchStatus');
    const selectAllCheckbox = document.getElementById('selectAllVisible');
    const btnExportSelected = document.getElementById('btnExportSelected');
    const selectedCountSpan = document.getElementById('selectedCount');
    const visibleSongsCount = document.getElementById('visibleSongsCount');
    const noResultsRow      = document.getElementById('noResultsRow');
    const paginationFooter  = document.getElementById('songsPaginationFooter');
    const paginationInfo    = document.getElementById('paginationInfo');
    const paginationList    = document.getElementById('songsPagination');
    const pageSizeSelect    = document.getElementById('pageSizeSelect');
    const songRows          = Array.from(document.querySelectorAll('#songsTable tbody tr.song-row'));
    const songCheckboxes    = Array.from(document.querySelectorAll('.song-checkbox'));
    const letterButtons     = Array.from(document.querySelectorAll('.hm-letter-btn'));

    let activeLetter       = '';
    let currentPage        = 1;
    let pageSize           = 20;
    let filteredRows       = [...songRows];
    let advancedMatchedIds = null; // null = búsqueda avanzada inactiva; Set<string> = activa
    let advancedSnippets   = {};

    try {
        const savedSize = Number(localStorage.getItem(PAGE_SIZE_KEY) || 0);
        if ([20, 50, 100].includes(savedSize)) {
            pageSize = savedSize;
            if (pageSizeSelect) pageSizeSelect.value = String(savedSize);
        }
    } catch {}

    function updateSelectionUI() {
        if (!btnExportSelected || !selectedCountSpan) return;
        const checkedCount = songCheckboxes.filter(cb => cb.checked).length;
        selectedCountSpan.textContent = checkedCount;
        btnExportSelected.disabled = checkedCount === 0;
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
                const snippet = advancedMatchedIds !== null ? (advancedSnippets[songId] || '') : '';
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

    function applyFilters() {
        const term = (searchInput?.value || '').toLowerCase().trim();

        filteredRows = songRows.filter(row => {
            const songId        = row.dataset.songId || '';
            const rowLetter     = (row.dataset.codeLetter || '').toUpperCase();
            const matchesLetter = activeLetter === '' || rowLetter === activeLetter;
            const matchesText   = term === '' || row.textContent.toLowerCase().includes(term);
            const matchesAdv    = advancedMatchedIds === null || advancedMatchedIds.has(songId);
            return matchesLetter && matchesText && matchesAdv;
        });

        currentPage = 1;
        renderCurrentPage();
    }

    async function runAdvancedSearch() {
        const q = (advInput?.value || '').trim();
        if (q.length < 2) {
            if (advStatus) {
                advStatus.textContent = 'Escribe al menos 2 caracteres para buscar dentro de las diapositivas.';
                advStatus.className   = 'small text-warning-emphasis mt-2 mb-0';
            }
            return;
        }

        if (btnRunAdv) {
            btnRunAdv.disabled = true;
            btnRunAdv.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Buscando...';
        }

        try {
            const res  = await fetch(`${SEARCH_LYRICS_URL}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            const ids  = Array.isArray(data.ids) ? data.ids.map(String) : [];

            advancedMatchedIds = new Set(ids);
            advancedSnippets   = (data.snippets && typeof data.snippets === 'object') ? data.snippets : {};

            btnClearAdv?.classList.remove('d-none');
            btnToggleAdv?.classList.remove('btn-outline-primary');
            btnToggleAdv?.classList.add('btn-primary');

            if (advStatus) {
                advStatus.textContent = ids.length === 1
                    ? `1 coincidencia en diapositivas para "${q}".`
                    : `${ids.length} coincidencias en diapositivas para "${q}".`;
                advStatus.className = 'small text-primary-emphasis fw-medium mt-2 mb-0';
            }

            applyFilters();
        } catch {
            if (advStatus) {
                advStatus.textContent = 'No se pudo completar la búsqueda en diapositivas. Intenta nuevamente.';
                advStatus.className   = 'small text-danger mt-2 mb-0';
            }
        } finally {
            if (btnRunAdv) {
                btnRunAdv.disabled = false;
                btnRunAdv.innerHTML = '<i class="bi bi-search me-1"></i>Buscar en slides';
            }
        }
    }

    function clearAdvancedSearch() {
        advancedMatchedIds = null;
        advancedSnippets   = {};
        if (advInput) advInput.value = '';
        if (advStatus) {
            advStatus.textContent = '';
            advStatus.className   = 'small text-muted mt-2 mb-0 d-none';
        }
        btnClearAdv?.classList.add('d-none');
        btnToggleAdv?.classList.remove('btn-primary');
        btnToggleAdv?.classList.add('btn-outline-primary');
        applyFilters();
    }

    btnToggleAdv?.addEventListener('click', () => {
        if (!advPanel) return;
        const isHidden = advPanel.classList.toggle('d-none');
        if (!isHidden) {
            advInput?.focus();
        }
    });

    btnRunAdv?.addEventListener('click', runAdvancedSearch);
    btnClearAdv?.addEventListener('click', clearAdvancedSearch);
    advInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            runAdvancedSearch();
        }
    });

    letterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const letter = btn.dataset.letter || '';
            activeLetter = (activeLetter === letter && letter !== '') ? '' : letter;

            letterButtons.forEach(b => {
                const bLetter = b.dataset.letter || '';
                b.classList.toggle('active', bLetter === activeLetter);
            });

            applyFilters();
        });
    });

    searchInput?.addEventListener('input', applyFilters);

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

    renderCurrentPage();
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

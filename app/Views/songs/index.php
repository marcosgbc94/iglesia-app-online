<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$canEdit   = \App\Core\Auth::hasRole(['Administrador', 'Editor']);
$isAdmin   = \App\Core\Auth::hasRole(['Administrador']);

$alphabet = range('A', 'Z');
$letterCounts = [];
foreach ($songs as $songItem) {
    $firstChar = strtoupper(substr(trim((string) ($songItem['codigo'] ?? '')), 0, 1));
    if ($firstChar !== '') {
        $letterCounts[$firstChar] = ($letterCounts[$firstChar] ?? 0) + 1;
    }
}
ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title"><i class="bi bi-music-note-list me-2 text-primary"></i>Himnario</h1>
        <p class="text-muted small mb-0" id="visibleSongsCount"><?= count($songs) ?> <?= count($songs) === 1 ? 'canción disponible' : 'canciones disponibles' ?></p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php if ($isAdmin): ?>
            <!-- Exportar todo el himnario (solo Administrador) -->
            <form action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="export_all" value="1">
                <button type="submit" class="btn btn-outline-success btn-sm" <?= empty($songs) ? 'disabled' : '' ?>>
                    <i class="bi bi-cloud-download me-1"></i>Exportar Todo (.js)
                </button>
            </form>

            <!-- Exportar solo las seleccionadas (solo Administrador) -->
            <button type="submit" form="repertoireForm" id="btnExportSelected" class="btn btn-success btn-sm" disabled>
                <i class="bi bi-filetype-js me-1"></i>Exportar Selección (<span id="selectedCount">0</span>)
            </button>
        <?php endif; ?>

        <?php if ($canEdit): ?>
            <a href="<?= htmlspecialchars($baseUrl . '/songs/create', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Nueva Canción
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-column gap-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
            <div class="input-group input-group-sm" style="max-width: 420px;">
                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="songSearch" class="form-control" placeholder="Filtrar por código, título, tono o autor...">
            </div>
            <?php if ($isAdmin): ?>
                <span class="small text-muted">
                    Marca las canciones del servicio para descargarlas juntas en un archivo <code>.js</code>.
                </span>
            <?php endif; ?>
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

    <?php if ($isAdmin): ?>
        <form id="repertoireForm" action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST">
            <?= \App\Core\Csrf::field() ?>
    <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="songsTable">
                <thead>
                    <tr>
                        <?php if ($isAdmin): ?>
                            <th style="width: 42px;" class="text-center">
                                <input class="form-check-input" type="checkbox" id="selectAllVisible" title="Seleccionar visibles">
                            </th>
                        <?php endif; ?>
                        <th style="width: 88px;">Código</th>
                        <th>Título</th>
                        <th style="width: 84px;">Tono</th>
                        <th class="d-none d-sm-table-cell">Tipo</th>
                        <th class="d-none d-md-table-cell">Autor(es)</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($songs)): ?>
                        <tr>
                            <td colspan="<?= $isAdmin ? 7 : 6 ?>" class="text-center text-muted py-4">No hay canciones registradas aún.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($songs as $s): ?>
                            <?php $codeLetter = strtoupper(substr(trim((string) ($s['codigo'] ?? '')), 0, 1)); ?>
                            <tr class="song-row" data-code-letter="<?= htmlspecialchars($codeLetter, ENT_QUOTES, 'UTF-8') ?>">
                                <?php if ($isAdmin): ?>
                                    <td class="text-center">
                                        <input class="form-check-input song-checkbox" type="checkbox" name="song_ids[]" value="<?= (int) $s['id'] ?>">
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <span class="hm-code-badge"><?= htmlspecialchars($s['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        <?= htmlspecialchars($s['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($s['numero'])): ?>
                                            <span class="text-muted fw-normal small ms-1">#<?= (int) $s['numero'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-md-none small text-muted mt-1">
                                        <span class="d-sm-none badge rounded-pill text-bg-light border me-1"><?= htmlspecialchars($s['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?= htmlspecialchars($s['autores'] ?? 'Anónimo / Sin autor', ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($s['tono'])): ?>
                                        <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                                            <?= htmlspecialchars($s['tono'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-sm-table-cell">
                                    <span class="badge rounded-pill text-bg-light border text-secondary">
                                        <?= htmlspecialchars($s['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="d-none d-md-table-cell small text-muted">
                                    <?= htmlspecialchars($s['autores'] ?? 'Anónimo / Sin autor', ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                           class="btn btn-outline-success btn-sm" title="Ver diapositivas">
                                            <i class="bi bi-easel"></i>
                                        </a>

                                        <?php if ($canEdit && ((int) $s['editable'] === 1 || $isAdmin)): ?>
                                            <a href="<?= htmlspecialchars($baseUrl . '/songs/edit/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                                               class="btn btn-outline-primary btn-sm" title="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($canEdit && ((int) $s['eliminable'] === 1 || $isAdmin)): ?>
                                            <button type="submit"
                                                    form="deleteForm_<?= (int) $s['id'] ?>"
                                                    class="btn btn-outline-danger btn-sm"
                                                    title="Eliminar"
                                                    onclick="return confirm('¿Seguro que deseas eliminar esta canción?');">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="noResultsRow" class="d-none">
                            <td colspan="<?= $isAdmin ? 7 : 6 ?>" class="text-center text-muted py-4">
                                No hay canciones que coincidan con el filtro aplicado.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php if ($isAdmin): ?>
        </form>
    <?php endif; ?>
</div>

<!-- Formularios individuales de eliminación (fuera del formulario principal para mantener HTML válido) -->
<?php if ($canEdit): ?>
    <?php foreach ($songs as $s): ?>
        <?php if ((int) $s['eliminable'] === 1 || $isAdmin): ?>
            <form id="deleteForm_<?= (int) $s['id'] ?>"
                  action="<?= htmlspecialchars($baseUrl . '/songs/delete/' . $s['id'], ENT_QUOTES, 'UTF-8') ?>"
                  method="POST" class="d-none"><?= \App\Core\Csrf::field() ?></form>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<script>
(() => {
    const searchInput       = document.getElementById('songSearch');
    const selectAllCheckbox = document.getElementById('selectAllVisible');
    const btnExportSelected = document.getElementById('btnExportSelected');
    const selectedCountSpan = document.getElementById('selectedCount');
    const visibleSongsCount = document.getElementById('visibleSongsCount');
    const noResultsRow      = document.getElementById('noResultsRow');
    const songRows          = Array.from(document.querySelectorAll('#songsTable tbody tr.song-row'));
    const songCheckboxes    = Array.from(document.querySelectorAll('.song-checkbox'));
    const letterButtons     = Array.from(document.querySelectorAll('.hm-letter-btn'));

    let activeLetter = '';

    function updateSelectionUI() {
        if (!btnExportSelected || !selectedCountSpan) return;
        const checkedCount = songCheckboxes.filter(cb => cb.checked).length;
        selectedCountSpan.textContent = checkedCount;
        btnExportSelected.disabled = checkedCount === 0;
    }

    function applyFilters() {
        const term = (searchInput?.value || '').toLowerCase().trim();
        let visibleCount = 0;

        songRows.forEach(row => {
            const rowLetter     = (row.dataset.codeLetter || '').toUpperCase();
            const matchesLetter = activeLetter === '' || rowLetter === activeLetter;
            const matchesText   = term === '' || row.textContent.toLowerCase().includes(term);
            const isVisible     = matchesLetter && matchesText;

            row.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        if (noResultsRow) {
            noResultsRow.classList.toggle('d-none', visibleCount > 0 || songRows.length === 0);
        }

        if (visibleSongsCount) {
            visibleSongsCount.textContent = visibleCount === 1
                ? '1 canción disponible'
                : `${visibleCount} canciones disponibles`;
        }

        if (selectAllCheckbox) selectAllCheckbox.checked = false;
    }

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

    songCheckboxes.forEach(cb => cb.addEventListener('change', updateSelectionUI));
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

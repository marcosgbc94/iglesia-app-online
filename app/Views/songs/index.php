<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$canEdit   = \App\Core\Auth::hasRole(['Administrador', 'Editor']);
$isAdmin   = \App\Core\Auth::hasRole(['Administrador']);
ob_start();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0"><i class="bi bi-music-note-list me-2"></i>Cancionero</h1>

    <div class="d-flex flex-wrap gap-2">
        <!-- Exportar todo el cancionero -->
        <form action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="export_all" value="1">
            <button type="submit" class="btn btn-outline-success btn-sm" <?= empty($songs) ? 'disabled' : '' ?>>
                <i class="bi bi-cloud-download me-1"></i>Exportar Todo (.js)
            </button>
        </form>

        <!-- Exportar solo las seleccionadas -->
        <button type="submit" form="repertoireForm" id="btnExportSelected" class="btn btn-success btn-sm" disabled>
            <i class="bi bi-filetype-js me-1"></i>Exportar Selección (<span id="selectedCount">0</span>)
        </button>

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

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="input-group input-group-sm" style="max-width: 380px;">
            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
            <input type="text" id="songSearch" class="form-control" placeholder="Filtrar por código, título, tono o autor...">
        </div>
        <span class="small text-muted">
            Marca las canciones del servicio para descargarlas juntas en un archivo <code>.js</code>.
        </span>
    </div>

    <form id="repertoireForm" action="<?= htmlspecialchars($baseUrl . '/songs/export-repertoire', ENT_QUOTES, 'UTF-8') ?>" method="POST">
        <?= \App\Core\Csrf::field() ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="songsTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;" class="text-center">
                            <input class="form-check-input" type="checkbox" id="selectAllVisible" title="Seleccionar visibles">
                        </th>
                        <th style="width: 90px;">Código</th>
                        <th>Título</th>
                        <th style="width: 90px;">Tono</th>
                        <th>Tipo</th>
                        <th>Autor(es)</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($songs)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No hay canciones registradas aún.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($songs as $s): ?>
                            <tr>
                                <td class="text-center">
                                    <input class="form-check-input song-checkbox" type="checkbox" name="song_ids[]" value="<?= (int) $s['id'] ?>">
                                </td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($s['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?= htmlspecialchars($s['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($s['numero'])): ?>
                                        <span class="text-muted small ms-1">#<?= (int) $s['numero'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($s['tono'])): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                            <?= htmlspecialchars($s['tono'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($s['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="small text-muted"><?= htmlspecialchars($s['autores'] ?? 'Anónimo / Sin autor', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end text-nowrap">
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
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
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
    const songCheckboxes    = Array.from(document.querySelectorAll('.song-checkbox'));

    function updateSelectionUI() {
        const checkedCount = songCheckboxes.filter(cb => cb.checked).length;
        selectedCountSpan.textContent = checkedCount;
        btnExportSelected.disabled = checkedCount === 0;
    }

    searchInput?.addEventListener('input', (e) => {
        const term = e.target.value.toLowerCase().trim();
        document.querySelectorAll('#songsTable tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
        if (selectAllCheckbox) selectAllCheckbox.checked = false;
    });

    selectAllCheckbox?.addEventListener('change', (e) => {
        const isChecked = e.target.checked;
        document.querySelectorAll('#songsTable tbody tr').forEach(row => {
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

<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title"><i class="bi bi-tags me-2 text-primary"></i>Tipos de Canción</h1>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <form action="<?= htmlspecialchars($baseUrl . '/song-types/store', ENT_QUOTES, 'UTF-8') ?>" method="POST"
              class="card"
              data-confirm="¿Registrar este nuevo tipo de canción?"
              data-confirm-title="Guardar tipo"
              data-confirm-ok="Guardar"
              data-confirm-variant="primary">
            <?= \App\Core\Csrf::field() ?>
            <div class="card-header fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-plus-circle text-primary"></i>
                <span>Nuevo Tipo</span>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="nombre" class="form-label small fw-semibold">Nombre del Tipo *</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" maxlength="64" required placeholder="Ej: Alabanza, Adoración, Himno, Mix">
                </div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="activo" name="activo" checked>
                    <label class="form-check-label small" for="activo">Activo</label>
                </div>
            </div>
            <div class="card-footer d-grid d-sm-flex justify-content-sm-end">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Guardar Tipo
                </button>
            </div>
        </form>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span>Tipos registrados</span>
                    <span class="badge hm-badge-count" id="typeCatalogCount"><?= count($types ?? []) ?></span>
                </div>
                <div class="hm-header-filters">
                    <div class="hm-pill-search hm-filter-search has-kbd-hint">
                        <i class="bi bi-search hm-pill-search-icon" aria-hidden="true"></i>
                        <input type="search" id="typeCatalogSearch" class="form-control form-control-sm" placeholder="Buscar tipo..." data-shortcut-search="true" data-shortcut-action="songs.focus_search" data-shortcut-label="Buscar tipo" aria-label="Buscar tipo">
                        <button type="button" class="hm-search-kbd-hint d-none d-lg-inline-flex" tabindex="-1" aria-hidden="true" title="Enfocar buscador">
                            <kbd data-shortcut-badge="songs.focus_search"></kbd>
                        </button>
                    </div>
                </div>
            </div>
            <div class="table-responsive hm-table-scroll">
                <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-sm">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th class="text-center d-none d-md-table-cell">Canciones</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($types)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No hay tipos registrados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($types as $t): ?>
                                <tr class="type-catalog-row">
                                    <td class="fw-semibold"><?= htmlspecialchars($t['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center text-nowrap d-none d-md-table-cell">
                                        <span class="badge hm-badge-count"><?= (int) $t['total_canciones'] ?></span>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ((int) $t['activo'] === 1): ?>
                                            <span class="badge hm-badge-status hm-badge-active">Activo</span>
                                        <?php else: ?>
                                            <span class="badge hm-badge-status hm-badge-inactive">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button"
                                                    class="hm-back-btn hm-back-btn-primary btn-edit-type"
                                                    data-id="<?= (int) $t['id'] ?>"
                                                    data-nombre="<?= htmlspecialchars($t['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-activo="<?= (int) $t['activo'] ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editTypeModal"
                                                    title="Editar" aria-label="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <form action="<?= htmlspecialchars($baseUrl . '/song-types/delete/' . $t['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                  method="POST" class="d-inline"
                                                  data-confirm="¿Seguro que deseas eliminar este tipo de canción?"
                                                  data-confirm-title="Eliminar tipo"
                                                  data-confirm-ok="Eliminar"
                                                  data-confirm-variant="danger">
                                                <?= \App\Core\Csrf::field() ?>
                                                <button type="submit" class="hm-back-btn hm-back-btn-danger" title="Eliminar" aria-label="Eliminar">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="typeCatalogNoMatch" class="d-none">
                                <td colspan="4" class="text-center text-muted py-4">No se encontraron tipos con ese criterio.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edición -->
<div class="modal fade" id="editTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editTypeForm" method="POST" class="modal-content"
              data-confirm="¿Guardar los cambios de este tipo de canción?"
              data-confirm-title="Guardar cambios"
              data-confirm-ok="Guardar"
              data-confirm-variant="primary">
            <?= \App\Core\Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Editar Tipo de Canción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="edit_type_nombre" class="form-label small fw-semibold">Nombre *</label>
                    <input type="text" class="form-control" id="edit_type_nombre" name="nombre" maxlength="64" required>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="edit_type_activo" name="activo">
                    <label class="form-check-label small" for="edit_type_activo">Activo</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.btn-edit-type').forEach(btn => {
    btn.addEventListener('click', () => {
        const id     = btn.dataset.id;
        const nombre = btn.dataset.nombre;
        const activo = btn.dataset.activo === '1';

        document.getElementById('editTypeForm').action = '<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/song-types/update/' + id;
        document.getElementById('edit_type_nombre').value = nombre;
        document.getElementById('edit_type_activo').checked = activo;
    });
});

(function () {
    const searchInput = document.getElementById('typeCatalogSearch');
    const countBadge  = document.getElementById('typeCatalogCount');
    const noMatchRow  = document.getElementById('typeCatalogNoMatch');
    if (!searchInput) return;

    const normalize = (s) => (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const rows = Array.from(document.querySelectorAll('tr.type-catalog-row'));

    searchInput.addEventListener('input', () => {
        const q = normalize(searchInput.value.trim());
        let visible = 0;
        rows.forEach((tr) => {
            const name = normalize(tr.querySelector('td')?.textContent || '');
            const show = !q || name.includes(q);
            tr.classList.toggle('d-none', !show);
            if (show) visible++;
        });
        if (countBadge) countBadge.textContent = String(visible);
        if (noMatchRow) noMatchRow.classList.toggle('d-none', visible > 0);
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title"><i class="bi bi-mic me-2 text-primary"></i>Autores / Intérpretes</h1>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Formulario rápido de creación -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-plus-circle text-primary"></i>
                <span>Nuevo Autor / Intérprete</span>
            </div>
            <div class="card-body">
                <form action="<?= htmlspecialchars($baseUrl . '/authors/store', ENT_QUOTES, 'UTF-8') ?>" method="POST"
                      data-confirm="¿Registrar este nuevo autor o intérprete?"
                      data-confirm-title="Guardar autor"
                      data-confirm-ok="Guardar"
                      data-confirm-variant="primary">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="mb-3">
                        <label for="nombre" class="form-label small fw-semibold">Nombre del Autor / Intérprete / Ministerio *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" maxlength="128" required placeholder="Ej: Marcos Witt">
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="activo" name="activo" checked>
                        <label class="form-check-label small" for="activo">Activo</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-plus-lg me-1"></i>Guardar Autor / Intérprete
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabla de autores -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span>Autores / Intérpretes registrados</span>
                    <span class="badge rounded-pill text-bg-light border text-secondary" id="authorCatalogCount"><?= count($authors ?? []) ?></span>
                </div>
                <div class="input-group input-group-sm" style="max-width: 240px;">
                    <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="authorCatalogSearch" class="form-control" placeholder="Buscar autor o intérprete...">
                </div>
            </div>
            <div class="table-responsive hm-table-scroll hm-authors-table-scroll">
                <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-sm" id="authorsCatalogTable">
                    <thead class="table-light">
                        <tr>
                            <th>Nombre</th>
                            <th class="text-center d-none d-md-table-cell">Canciones</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($authors)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No hay autores ni intérpretes registrados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($authors as $a): ?>
                                <tr class="author-catalog-row">
                                    <td class="fw-semibold"><?= htmlspecialchars($a['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center text-nowrap d-none d-md-table-cell">
                                        <span class="badge bg-light text-dark border"><?= (int) $a['total_canciones'] ?></span>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ((int) $a['activo'] === 1): ?>
                                            <span class="badge bg-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button"
                                                    class="hm-back-btn hm-back-btn-primary btn-edit-author"
                                                    data-id="<?= (int) $a['id'] ?>"
                                                    data-nombre="<?= htmlspecialchars($a['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-activo="<?= (int) $a['activo'] ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editAuthorModal"
                                                    title="Editar" aria-label="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <form action="<?= htmlspecialchars($baseUrl . '/authors/delete/' . $a['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                  method="POST" class="d-inline"
                                                  data-confirm="¿Seguro que deseas eliminar este autor o intérprete?"
                                                  data-confirm-title="Eliminar autor"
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
                            <tr id="authorCatalogNoMatch" class="d-none">
                                <td colspan="4" class="text-center text-muted py-4">No se encontraron autores o intérpretes con ese criterio.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edición -->
<div class="modal fade" id="editAuthorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editAuthorForm" method="POST" class="modal-content"
              data-confirm="¿Guardar los cambios de este autor o intérprete?"
              data-confirm-title="Guardar cambios"
              data-confirm-ok="Guardar"
              data-confirm-variant="primary">
            <?= \App\Core\Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Editar Autor / Intérprete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="edit_nombre" class="form-label small fw-semibold">Nombre *</label>
                    <input type="text" class="form-control" id="edit_nombre" name="nombre" maxlength="128" required>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="edit_activo" name="activo">
                    <label class="form-check-label small" for="edit_activo">Activo</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.btn-edit-author').forEach(btn => {
    btn.addEventListener('click', () => {
        const id     = btn.dataset.id;
        const nombre = btn.dataset.nombre;
        const activo = btn.dataset.activo === '1';

        document.getElementById('editAuthorForm').action = '<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/authors/update/' + id;
        document.getElementById('edit_nombre').value = nombre;
        document.getElementById('edit_activo').checked = activo;
    });
});

const authorCatalogSearch  = document.getElementById('authorCatalogSearch');
const authorCatalogCount   = document.getElementById('authorCatalogCount');
const authorCatalogNoMatch = document.getElementById('authorCatalogNoMatch');

const normalizeAuthorSearch = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

authorCatalogSearch?.addEventListener('input', (e) => {
    const term = normalizeAuthorSearch(e.target.value.trim());
    const rows = document.querySelectorAll('.author-catalog-row');
    let visible = 0;

    rows.forEach(row => {
        const name = normalizeAuthorSearch(row.cells[0]?.textContent || '');
        const match = term === '' || name.includes(term);
        row.classList.toggle('d-none', !match);
        if (match) visible++;
    });

    if (authorCatalogCount) {
        authorCatalogCount.textContent = String(visible);
    }
    if (authorCatalogNoMatch) {
        authorCatalogNoMatch.classList.toggle('d-none', visible > 0 || rows.length === 0);
    }
});
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

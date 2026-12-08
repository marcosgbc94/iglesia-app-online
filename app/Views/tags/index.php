<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$tags      = $tags ?? [];
$colors    = $colors ?? \App\Repositories\TagRepository::COLORS;
ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title"><i class="bi bi-hash me-2 text-primary"></i>Tags / Tópicos</h1>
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
        <div class="card shadow-sm border-0">
            <div class="card-header fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-plus-circle text-primary"></i>
                <span>Nuevo Tag / Tópico</span>
            </div>
            <div class="card-body">
                <form action="<?= htmlspecialchars($baseUrl . '/tags/store', ENT_QUOTES, 'UTF-8') ?>" method="POST"
                      data-confirm="¿Registrar este nuevo tag o tópico?"
                      data-confirm-title="Guardar tag"
                      data-confirm-ok="Guardar"
                      data-confirm-variant="primary">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="mb-3">
                        <label for="tag_nombre" class="form-label small fw-semibold">Nombre del Tag / Tópico *</label>
                        <input type="text" class="form-control" id="tag_nombre" name="nombre" maxlength="64" required placeholder="Ej: Infantil, Piedad, Limpieza, Navidad">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-block">Color (Bootstrap)</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($colors as $colorKey => $colorLabel): ?>
                                <?php $badgeCls = \App\Repositories\TagRepository::badgeClasses($colorKey); ?>
                                <div>
                                    <input type="radio" class="btn-check" name="color" id="new_tag_color_<?= htmlspecialchars($colorKey, ENT_QUOTES, 'UTF-8') ?>"
                                           value="<?= htmlspecialchars($colorKey, ENT_QUOTES, 'UTF-8') ?>"
                                           <?= $colorKey === 'primary' ? 'checked' : '' ?>>
                                    <label class="badge rounded-pill <?= $badgeCls ?> px-2 py-1"
                                           for="new_tag_color_<?= htmlspecialchars($colorKey, ENT_QUOTES, 'UTF-8') ?>"
                                           style="cursor: pointer; font-size: 0.78rem;">
                                        <?= htmlspecialchars($colorLabel, ENT_QUOTES, 'UTF-8') ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="tag_activo" name="activo" checked>
                        <label class="form-check-label small" for="tag_activo">Activo</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-plus-lg me-1"></i>Guardar Tag / Tópico
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span>Tags / Tópicos registrados</span>
                    <span class="badge rounded-pill text-bg-light border text-secondary" id="tagCatalogCount"><?= count($tags) ?></span>
                </div>
                <div class="input-group input-group-sm" style="max-width: 240px;">
                    <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="tagTableSearch" class="form-control" placeholder="Filtrar tópicos...">
                </div>
            </div>
            <div class="table-responsive hm-table-scroll">
                <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-sm" id="tagsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Nombre</th>
                            <th class="text-center d-none d-md-table-cell">Canciones</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tags)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No hay tags o tópicos registrados aún.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tags as $tg): ?>
                                <?php
                                $tagColor = \App\Repositories\TagRepository::normalizeColor($tg['color'] ?? 'primary');
                                $badgeCls = \App\Repositories\TagRepository::badgeClasses($tagColor);
                                ?>
                                <tr class="tag-row">
                                    <td class="fw-semibold">
                                        <span class="badge rounded-pill <?= $badgeCls ?> fw-semibold">
                                            #<?= htmlspecialchars($tg['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-center text-nowrap d-none d-md-table-cell">
                                        <span class="badge bg-light text-dark border"><?= (int) $tg['total_canciones'] ?></span>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ((int) $tg['activo'] === 1): ?>
                                            <span class="badge bg-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button"
                                                    class="hm-back-btn hm-back-btn-primary btn-edit-tag"
                                                    data-id="<?= (int) $tg['id'] ?>"
                                                    data-nombre="<?= htmlspecialchars($tg['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-color="<?= htmlspecialchars($tagColor, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-activo="<?= (int) $tg['activo'] ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editTagModal"
                                                    title="Editar" aria-label="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <form action="<?= htmlspecialchars($baseUrl . '/tags/delete/' . $tg['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                  method="POST" class="d-inline"
                                                  data-confirm="¿Seguro que deseas eliminar este tag o tópico?"
                                                  data-confirm-title="Eliminar tag"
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
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edición Tag / Tópico -->
<div class="modal fade" id="editTagModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editTagForm" method="POST" class="modal-content"
              data-confirm="¿Guardar los cambios de este tag o tópico?"
              data-confirm-title="Guardar cambios"
              data-confirm-ok="Guardar"
              data-confirm-variant="primary">
            <?= \App\Core\Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Editar Tag / Tópico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="edit_tag_nombre" class="form-label small fw-semibold">Nombre *</label>
                    <input type="text" class="form-control" id="edit_tag_nombre" name="nombre" maxlength="64" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold d-block">Color (Bootstrap)</label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($colors as $colorKey => $colorLabel): ?>
                            <?php $badgeCls = \App\Repositories\TagRepository::badgeClasses($colorKey); ?>
                            <div>
                                <input type="radio" class="btn-check edit-tag-color-radio" name="color"
                                       id="edit_tag_color_<?= htmlspecialchars($colorKey, ENT_QUOTES, 'UTF-8') ?>"
                                       value="<?= htmlspecialchars($colorKey, ENT_QUOTES, 'UTF-8') ?>">
                                <label class="badge rounded-pill <?= $badgeCls ?> px-2 py-1"
                                       for="edit_tag_color_<?= htmlspecialchars($colorKey, ENT_QUOTES, 'UTF-8') ?>"
                                       style="cursor: pointer; font-size: 0.78rem;">
                                    <?= htmlspecialchars($colorLabel, ENT_QUOTES, 'UTF-8') ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="edit_tag_activo" name="activo">
                    <label class="form-check-label small" for="edit_tag_activo">Activo</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<style>
.btn-check:checked + label.badge {
    outline: 2px solid var(--bs-emphasis-color);
    outline-offset: 2px;
}
</style>

<script>
document.querySelectorAll('.btn-edit-tag').forEach(btn => {
    btn.addEventListener('click', () => {
        const id     = btn.dataset.id;
        const nombre = btn.dataset.nombre;
        const color  = btn.dataset.color || 'primary';
        const activo = btn.dataset.activo === '1';

        document.getElementById('editTagForm').action = '<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/tags/update/' + id;
        document.getElementById('edit_tag_nombre').value = nombre;
        document.getElementById('edit_tag_activo').checked = activo;

        const targetRadio = document.getElementById('edit_tag_color_' + color) || document.getElementById('edit_tag_color_primary');
        if (targetRadio) targetRadio.checked = true;
    });
});

const tagTableSearch  = document.getElementById('tagTableSearch');
const tagCatalogCount = document.getElementById('tagCatalogCount');
tagTableSearch?.addEventListener('input', () => {
    const normalize = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const term = normalize(tagTableSearch.value.trim());
    let visible = 0;
    document.querySelectorAll('#tagsTable tbody tr.tag-row').forEach(row => {
        const match = term === '' || normalize(row.textContent).includes(term);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    if (tagCatalogCount) tagCatalogCount.textContent = String(visible);
});
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

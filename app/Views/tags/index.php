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
        <form action="<?= htmlspecialchars($baseUrl . '/tags/store', ENT_QUOTES, 'UTF-8') ?>" method="POST"
              class="card"
              data-confirm="¿Registrar este nuevo tag o tópico?"
              data-confirm-title="Guardar tag"
              data-confirm-ok="Guardar"
              data-confirm-variant="primary">
            <?= \App\Core\Csrf::field() ?>
            <div class="card-header fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-plus-circle text-primary"></i>
                <span>Nuevo Tag / Tópico</span>
            </div>
            <div class="card-body">
                <?php if (!empty($isSuperAdmin) && empty($activeChurchId)): ?>
                    <div class="mb-3">
                        <label for="tag_id_iglesia" class="form-label small fw-semibold">Iglesia *</label>
                        <select class="form-select form-select-sm" id="tag_id_iglesia" name="id_iglesia" required>
                            <option value="">— Seleccionar iglesia —</option>
                            <?php foreach (($churches ?? []) as $ch): ?>
                                <option value="<?= (int) $ch['id'] ?>" <?= (int) ($selectedChurchId ?? 0) === (int) $ch['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $ch['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php elseif (!empty($activeChurchId)): ?>
                    <input type="hidden" name="id_iglesia" value="<?= (int) $activeChurchId ?>">
                <?php endif; ?>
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
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="tag_activo" name="activo" checked>
                    <label class="form-check-label small" for="tag_activo">Activo</label>
                </div>
            </div>
            <div class="card-footer d-grid d-sm-flex justify-content-sm-end">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Guardar Tag / Tópico
                </button>
            </div>
        </form>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span>Tags / Tópicos registrados</span>
                    <span class="badge hm-badge-count" id="tagCatalogCount"><?= count($tags) ?></span>
                </div>
                <div class="hm-header-filters">
                    <?php if (!empty($isSuperAdmin) && empty($activeChurchId) && !empty($churches)): ?>
                        <form method="GET" action="<?= htmlspecialchars($baseUrl . '/tags', ENT_QUOTES, 'UTF-8') ?>" class="m-0 hm-filter-church">
                            <div class="hm-church-select">
                                <i class="bi bi-buildings hm-church-select-icon" aria-hidden="true"></i>
                                <select name="church_id" class="form-select form-select-sm" aria-label="Filtrar tópicos por iglesia" onchange="this.form.submit()">
                                    <?php foreach ($churches as $chOpt): ?>
                                        <option value="<?= (int) $chOpt['id'] ?>" <?= (int) ($selectedChurchId ?? 0) === (int) $chOpt['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $chOpt['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    <?php endif; ?>
                    <div class="hm-pill-search hm-filter-search has-kbd-hint">
                        <i class="bi bi-search hm-pill-search-icon" aria-hidden="true"></i>
                        <input type="search" id="tagTableSearch" class="form-control form-control-sm" placeholder="Filtrar tópicos..." data-shortcut-search="true" data-shortcut-action="songs.focus_search" data-shortcut-label="Filtrar tópicos" aria-label="Filtrar tópicos">
                        <button type="button" class="hm-search-kbd-hint d-none d-lg-inline-flex" tabindex="-1" aria-hidden="true" title="Enfocar buscador">
                            <kbd data-shortcut-badge="songs.focus_search"></kbd>
                        </button>
                    </div>
                </div>
            </div>
            <div class="table-responsive hm-table-scroll">
                <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-sm" id="tagsTable">
                    <thead>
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
                                        <span class="badge hm-badge-count"><?= (int) $tg['total_canciones'] ?></span>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ((int) $tg['activo'] === 1): ?>
                                            <span class="badge hm-badge-status hm-badge-active">Activo</span>
                                        <?php else: ?>
                                            <span class="badge hm-badge-status hm-badge-inactive">Inactivo</span>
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
                            <tr id="tagCatalogNoMatch" class="d-none">
                                <td colspan="4" class="text-center text-muted py-4">No se encontraron tags o tópicos con ese criterio.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($tags)): ?>
                <div id="tagsPaginationFooter" class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 small text-muted">
                        <span id="tagsPaginationInfo"></span>
                        <div class="d-inline-flex align-items-center gap-1 ms-md-2">
                            <label for="tagsPageSize" class="mb-0">Por página:</label>
                            <select id="tagsPageSize" class="form-select form-select-sm" style="width: auto;">
                                <option value="10" selected>10</option>
                                <option value="20">20</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                    </div>
                    <nav aria-label="Paginación de tags y tópicos">
                        <ul id="tagsPagination" class="pagination pagination-sm flex-wrap justify-content-center mb-0"></ul>
                    </nav>
                </div>
            <?php endif; ?>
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
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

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

(() => {
    const PAGE_SIZE_KEY    = 'himnario_tags_page_size_u<?= (int) (\App\Core\Auth::id() ?? 0) ?>';
    const searchInput      = document.getElementById('tagTableSearch');
    const countBadge       = document.getElementById('tagCatalogCount');
    const noMatchRow       = document.getElementById('tagCatalogNoMatch');
    const pagFooter        = document.getElementById('tagsPaginationFooter');
    const pagInfo          = document.getElementById('tagsPaginationInfo');
    const pagList          = document.getElementById('tagsPagination');
    const pageSizeSelect   = document.getElementById('tagsPageSize');
    const allRows          = Array.from(document.querySelectorAll('#tagsTable tbody tr.tag-row'));

    let currentPage  = 1;
    let pageSize     = 10;
    let filteredRows = [...allRows];

    const normalize = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    try {
        const saved = Number(localStorage.getItem(PAGE_SIZE_KEY) || 0);
        if ([10, 20, 50].includes(saved)) {
            pageSize = saved;
            if (pageSizeSelect) pageSizeSelect.value = String(saved);
        }
    } catch {}

    function renderPagination(totalItems, totalPages) {
        if (!pagFooter || !pagList) return;
        pagFooter.classList.toggle('d-none', totalItems === 0);
        if (totalItems === 0) return;

        const startIdx = (currentPage - 1) * pageSize + 1;
        const endIdx   = Math.min(currentPage * pageSize, totalItems);
        if (pagInfo) pagInfo.textContent = `Mostrando ${startIdx}–${endIdx} de ${totalItems}`;

        pagList.innerHTML = '';
        if (totalPages <= 1) return;

        function addItem(label, targetPage, disabled = false, active = false, ariaLabel = '') {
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
                    renderPage();
                    document.getElementById('tagsTable')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            }
            li.appendChild(btn);
            pagList.appendChild(li);
        }

        addItem('<i class="bi bi-chevron-left"></i>', currentPage - 1, currentPage === 1, false, 'Página anterior');
        const pages = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                pages.push(p);
            } else if (pages[pages.length - 1] !== '...') {
                pages.push('...');
            }
        }
        pages.forEach(p => {
            if (p === '...') addItem('&hellip;', null, true, false);
            else addItem(String(p), p, false, p === currentPage);
        });
        addItem('<i class="bi bi-chevron-right"></i>', currentPage + 1, currentPage === totalPages, false, 'Página siguiente');
    }

    function renderPage() {
        const totalItems = filteredRows.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const start   = (currentPage - 1) * pageSize;
        const pageSet = new Set(filteredRows.slice(start, start + pageSize));

        allRows.forEach(row => {
            row.classList.toggle('d-none', !pageSet.has(row));
        });

        if (countBadge) countBadge.textContent = String(totalItems);
        if (noMatchRow) noMatchRow.classList.toggle('d-none', totalItems > 0 || allRows.length === 0);
        renderPagination(totalItems, totalPages);
    }

    searchInput?.addEventListener('input', () => {
        const term = normalize(searchInput.value.trim());
        filteredRows = allRows.filter(row => term === '' || normalize(row.cells[0]?.textContent || '').includes(term));
        currentPage = 1;
        renderPage();
    });

    pageSizeSelect?.addEventListener('change', () => {
        const val = Number(pageSizeSelect.value || 10);
        if ([10, 20, 50].includes(val)) {
            pageSize = val;
            try { localStorage.setItem(PAGE_SIZE_KEY, String(pageSize)); } catch {}
            currentPage = 1;
            renderPage();
        }
    });

    renderPage();
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

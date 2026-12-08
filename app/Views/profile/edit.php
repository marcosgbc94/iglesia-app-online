<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
ob_start();
?>

<div class="hm-page-header">
    <h1 class="hm-page-title"><i class="bi bi-person-gear me-2 text-primary"></i>Mi Cuenta</h1>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Tarjeta 1: Edición de datos del usuario -->
    <div class="col-md-6">
        <form action="<?= htmlspecialchars($baseUrl . '/profile/update', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card h-100"
              data-confirm="¿Guardar los cambios de tus datos personales?"
              data-confirm-title="Guardar datos"
              data-confirm-ok="Guardar"
              data-confirm-variant="primary">
            <?= \App\Core\Csrf::field() ?>
            <div class="card-header fw-semibold">
                <i class="bi bi-person-vcard me-2 text-primary"></i>Datos Personales
            </div>
            <div class="card-body flex-grow-1">
                <?php $isAdmin = \App\Core\Auth::hasRole(['Administrador']); ?>
                <div class="mb-3">
                    <label for="usuario" class="form-label small <?= $isAdmin ? 'fw-semibold' : 'text-muted' ?>">Usuario (Login)<?= $isAdmin ? ' *' : '' ?></label>
                    <?php if ($isAdmin): ?>
                        <input type="text" class="form-control" id="usuario" name="usuario" maxlength="32"
                               value="<?= htmlspecialchars($profile['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php else: ?>
                        <input type="text" class="form-control" id="usuario"
                               value="<?= htmlspecialchars($profile['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" disabled>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label for="nombres" class="form-label small fw-semibold">Nombres</label>
                    <input type="text" class="form-control" id="nombres" name="nombres" maxlength="128"
                           value="<?= htmlspecialchars($profile['nombres'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label for="paterno" class="form-label small fw-semibold">Apellido Paterno</label>
                        <input type="text" class="form-control" id="paterno" name="paterno" maxlength="128"
                               value="<?= htmlspecialchars($profile['paterno'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-6">
                        <label for="materno" class="form-label small fw-semibold">Apellido Materno</label>
                        <input type="text" class="form-control" id="materno" name="materno" maxlength="128"
                               value="<?= htmlspecialchars($profile['materno'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-lg me-1"></i>Guardar Datos
                </button>
            </div>
        </form>
    </div>

    <!-- Tarjeta 2: Cambio de clave -->
    <div class="col-md-6">
        <form action="<?= htmlspecialchars($baseUrl . '/profile/password', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card h-100"
              data-confirm="¿Actualizar tu contraseña actual?"
              data-confirm-title="Actualizar contraseña"
              data-confirm-ok="Actualizar"
              data-confirm-variant="warning">
            <?= \App\Core\Csrf::field() ?>
            <div class="card-header fw-semibold">
                <i class="bi bi-shield-lock me-2 text-warning"></i>Cambiar Contraseña
            </div>
            <div class="card-body flex-grow-1">
                <div class="mb-3">
                    <label for="clave_actual" class="form-label small fw-semibold">Contraseña Actual</label>
                    <input type="password" class="form-control" id="clave_actual" name="clave_actual" required>
                </div>
                <div class="mb-3">
                    <label for="clave_nueva" class="form-label small fw-semibold">Nueva Contraseña</label>
                    <input type="password" class="form-control" id="clave_nueva" name="clave_nueva" minlength="6" required>
                    <div class="form-text">Mínimo 6 caracteres.</div>
                </div>
                <div>
                    <label for="clave_confirmar" class="form-label small fw-semibold">Confirmar Nueva Contraseña</label>
                    <input type="password" class="form-control" id="clave_confirmar" name="clave_confirmar" minlength="6" required>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button type="submit" class="btn btn-warning btn-sm">
                    <i class="bi bi-key me-1"></i>Actualizar Contraseña
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tarjeta 3: Actividad del Usuario -->
<?php
$profileFullName = trim(($profile['nombres'] ?? '') . ' ' . ($profile['paterno'] ?? '') . ' ' . ($profile['materno'] ?? ''));
$profileDisplay  = $profileFullName !== '' ? $profileFullName : (string) ($profile['usuario'] ?? '');
$lastLogin       = \App\Core\TextFormat::relativeTime($profile['ultimo_ingreso'] ?? null);
$userChanges     = $changes ?? [];
$jsonFlags       = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<div class="card mt-4">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-activity me-2 text-primary"></i>Mi Actividad</span>
    </div>
    <div class="table-responsive hm-table-scroll">
        <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-sm">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Último ingreso</th>
                    <th class="text-center">Ingresos</th>
                    <th class="text-center">Cambios</th>
                    <th class="text-end">Historial</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold small"><?= htmlspecialchars($profileDisplay, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-muted font-monospace" style="font-size: 0.74rem;">@<?= htmlspecialchars((string) ($profile['usuario'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                    </td>
                    <td class="text-nowrap">
                        <span class="badge rounded-pill text-bg-light border text-secondary">
                            <?= htmlspecialchars((string) ($profile['rol_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </td>
                    <td class="text-nowrap small">
                        <?php if ($lastLogin['relative'] !== ''): ?>
                            <span class="text-muted"
                                  data-bs-toggle="tooltip"
                                  data-bs-placement="top"
                                  title="<?= htmlspecialchars($lastLogin['exact'], ENT_QUOTES, 'UTF-8') ?>"
                                  style="cursor: help; text-decoration: underline dotted;">
                                <?= htmlspecialchars($lastLogin['relative'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap">
                        <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                            <?= number_format((int) ($profile['ingresos'] ?? 0)) ?>
                        </span>
                    </td>
                    <td class="text-center text-nowrap">
                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                            <?= number_format((int) ($profile['cambios'] ?? 0)) ?>
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <button type="button"
                                class="hm-back-btn"
                                data-bs-toggle="modal"
                                data-bs-target="#myChangesModal"
                                title="Ver mis cambios realizados"
                                aria-label="Ver mis cambios realizados">
                            <i class="bi bi-clock-history"></i>
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Tarjeta 4: Datos de la Iglesia -->
<div class="card mt-4">
    <div class="card-header fw-semibold">
        <i class="bi bi-building me-2 text-primary"></i>Iglesia · Información del Sistema
    </div>
    <div class="table-responsive hm-table-scroll">
        <table class="table align-middle mb-0 hm-list-table">
            <tbody>
                <?php if (empty($church)): ?>
                    <tr>
                        <td class="text-center text-muted py-4">
                            Aún no se han registrado los datos de la iglesia en el sistema.
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <th class="text-muted fw-semibold small text-uppercase text-nowrap" style="width: 240px;">Nombre</th>
                        <td><?= htmlspecialchars((string) $church['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted fw-semibold small text-uppercase text-nowrap">Dirección</th>
                        <td><?= !empty($church['direccion']) ? htmlspecialchars((string) $church['direccion'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">—</span>' ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted fw-semibold small text-uppercase text-nowrap">Pastores / Persona a Cargo</th>
                        <td><?= !empty($church['pastor']) ? htmlspecialchars((string) $church['pastor'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">—</span>' ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted fw-semibold small text-uppercase text-nowrap">Observaciones</th>
                        <td><?= !empty($church['obs']) ? nl2br(htmlspecialchars((string) $church['obs'], ENT_QUOTES, 'UTF-8')) : '<span class="text-muted">—</span>' ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Historial de Cambios del Usuario -->
<div class="modal fade" id="myChangesModal" tabindex="-1" aria-labelledby="myChangesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold" id="myChangesModalLabel">
                    <i class="bi bi-clock-history me-2 text-primary"></i>Mis cambios realizados
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="myChangesStatus" class="small text-muted mb-2<?= empty($userChanges) ? ' d-none' : '' ?>">
                    <?php if (!empty($userChanges)): ?>
                        <?= count($userChanges) ?> <?= count($userChanges) === 1 ? 'cambio registrado' : 'cambios registrados' ?> (ordenados por fecha descendente).
                    <?php endif; ?>
                </div>
                <div id="myChangesList" class="list-group list-group-flush small border rounded-3"></div>
                <div id="myChangesPaginationWrap" class="d-none d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3">
                    <span id="myChangesPaginationInfo" class="small text-muted"></span>
                    <nav aria-label="Paginación de mis cambios">
                        <ul id="myChangesPagination" class="pagination pagination-sm flex-wrap justify-content-center mb-0"></ul>
                    </nav>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const BASE_URL   = <?= json_encode($baseUrl, $jsonFlags) ?>;
    const allChanges = <?= json_encode($userChanges, $jsonFlags) ?>;
    const PAGE_SIZE  = 10;
    const modalEl    = document.getElementById('myChangesModal');
    const listEl     = document.getElementById('myChangesList');
    const pagWrapEl  = document.getElementById('myChangesPaginationWrap');
    const pagInfoEl  = document.getElementById('myChangesPaginationInfo');
    const pagListEl  = document.getElementById('myChangesPagination');
    let currentPage  = 1;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function actionBadgeClass(action) {
        if (action === 'Creó') return 'bg-success-subtle text-success-emphasis border border-success-subtle';
        if (action === 'Eliminó') return 'bg-danger-subtle text-danger-emphasis border border-danger-subtle';
        return 'bg-primary-subtle text-primary-emphasis border border-primary-subtle';
    }

    function renderPagination(totalItems) {
        if (!pagWrapEl || !pagListEl) return;
        const totalPages = Math.max(1, Math.ceil(totalItems / PAGE_SIZE));
        pagWrapEl.classList.toggle('d-none', totalItems <= PAGE_SIZE);
        if (totalItems <= PAGE_SIZE) return;

        const startIdx = (currentPage - 1) * PAGE_SIZE + 1;
        const endIdx   = Math.min(currentPage * PAGE_SIZE, totalItems);
        if (pagInfoEl) pagInfoEl.textContent = `Mostrando ${startIdx}–${endIdx} de ${totalItems}`;

        pagListEl.innerHTML = '';
        function addBtn(label, targetPage, disabled = false, active = false, ariaLabel = '') {
            const li = document.createElement('li');
            li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'page-link';
            btn.innerHTML = label;
            if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
            if (!disabled && !active && targetPage !== null) {
                btn.addEventListener('click', () => {
                    renderChangesPage(targetPage);
                    modalEl?.querySelector('.modal-body')?.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }
            li.appendChild(btn);
            pagListEl.appendChild(li);
        }

        addBtn('<i class="bi bi-chevron-left"></i>', currentPage - 1, currentPage === 1, false, 'Página anterior');
        const pages = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                pages.push(p);
            } else if (pages[pages.length - 1] !== '...') {
                pages.push('...');
            }
        }
        pages.forEach(p => {
            if (p === '...') addBtn('&hellip;', null, true, false);
            else addBtn(String(p), p, false, p === currentPage);
        });
        addBtn('<i class="bi bi-chevron-right"></i>', currentPage + 1, currentPage === totalPages, false, 'Página siguiente');
    }

    function renderChangesPage(page = 1) {
        if (!listEl) return;
        const total      = allChanges.length;
        const totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
        currentPage      = Math.max(1, Math.min(page, totalPages));

        listEl.innerHTML = '';
        if (total === 0) {
            listEl.innerHTML = '<div class="list-group-item text-center text-muted py-4">Aún no registras cambios en el sistema.</div>';
            pagWrapEl?.classList.add('d-none');
            return;
        }

        const start = (currentPage - 1) * PAGE_SIZE;
        const slice = allChanges.slice(start, start + PAGE_SIZE);
        slice.forEach(item => {
            const row = document.createElement('div');
            row.className = 'list-group-item py-2 px-3 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2';
            const titleHtml = item.url
                ? `<a href="${escapeHtml(BASE_URL + item.url)}" class="text-decoration-none fw-semibold">${escapeHtml(item.label)}</a>`
                : `<span class="fw-semibold">${escapeHtml(item.label)}</span>`;
            const dateMain = item.date_exact || item.date_raw || 'Sin fecha';
            const dateSub  = item.date_relative ? ` · ${item.date_relative}` : '';

            row.innerHTML = `
                <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                    <span class="badge rounded-pill ${actionBadgeClass(item.action)}">${escapeHtml(item.action)}</span>
                    <span class="badge rounded-pill text-bg-light border text-secondary">${escapeHtml(item.entity)}</span>
                    ${titleHtml}
                </div>
                <div class="text-muted text-nowrap" style="font-size: 0.76rem;">${escapeHtml(dateMain)}${escapeHtml(dateSub)}</div>
            `;
            listEl.appendChild(row);
        });

        renderPagination(total);
    }

    modalEl?.addEventListener('show.bs.modal', () => renderChangesPage(1));
    renderChangesPage(1);

    document.addEventListener('DOMContentLoaded', () => {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
                new bootstrap.Tooltip(el);
            });
        }
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

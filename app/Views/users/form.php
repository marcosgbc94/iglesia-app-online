<?php
$scriptDir       = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl         = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isEdit          = $editUser !== null;
$isSuperAdmin    = !empty($isSuperAdmin);
$isSharedUser    = !empty($isSharedUser);
$churches        = $churches ?? [];
$activeChurchId  = $activeChurchId ?? null;
$activeChurchName = $activeChurchName ?? '';
$userProfiles    = $userProfiles ?? [];

if (empty($userProfiles)) {
    $defaultRoleId = 0;
    foreach ($roles as $r) {
        if (strtoupper((string) ($r['ambito'] ?? 'IGLESIA')) === 'IGLESIA') {
            $defaultRoleId = (int) $r['id'];
            break;
        }
    }
    if ($defaultRoleId === 0 && !empty($roles)) {
        $defaultRoleId = (int) $roles[0]['id'];
    }
    $defaultChurchId = $activeChurchId ?? (!empty($churches) ? (int) $churches[0]['id'] : 0);
    $userProfiles = [[
        'id_rol'     => $defaultRoleId,
        'id_iglesia' => $defaultChurchId > 0 ? $defaultChurchId : null,
        'activo'     => 1,
    ]];
}

$actionUrl   = $isEdit ? $baseUrl . '/users/update/' . $editUser['id'] : $baseUrl . '/users/store';
$breadcrumbs = [
    ['label' => 'Configuraciones', 'url' => $baseUrl . '/configuraciones'],
    ['label' => $isEdit ? ('Editar Usuario: ' . ($editUser['usuario'] ?? '')) : 'Nuevo Usuario', 'url' => null],
];
$backUrl   = $baseUrl . '/configuraciones';
$backTitle = 'Volver a Configuraciones';
ob_start();
?>

<div class="hm-page-header">
    <h1 class="hm-page-title">
        <i class="bi <?= $isEdit ? 'bi-person-gear' : 'bi-person-plus' ?> me-2 text-primary"></i>
        <?= $isEdit ? 'Editar Usuario: ' . htmlspecialchars($editUser['usuario'], ENT_QUOTES, 'UTF-8') : 'Crear Nuevo Usuario' ?>
    </h1>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($isSharedUser): ?>
    <div class="alert alert-info py-2 small">
        <i class="bi bi-info-circle me-1"></i>
        Este usuario también pertenece a otra iglesia o al sistema global. Desde aquí solo puedes administrar sus perfiles dentro de <strong><?= htmlspecialchars($activeChurchName ?: 'tu iglesia', ENT_QUOTES, 'UTF-8') ?></strong>.
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Formulario principal de datos y perfiles -->
    <div class="<?= ($isEdit && !$isSharedUser) ? 'col-lg-7' : 'col-12' ?>">
        <form action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card h-100" id="userMainForm"
              data-confirm="<?= $isEdit ? '¿Guardar los cambios y perfiles de este usuario?' : '¿Crear este nuevo usuario en el sistema?' ?>"
              data-confirm-title="<?= $isEdit ? 'Guardar cambios' : 'Crear usuario' ?>"
              data-confirm-ok="<?= $isEdit ? 'Guardar' : 'Crear' ?>"
              data-confirm-variant="primary">
            <?= \App\Core\Csrf::field() ?>
            <div class="card-header fw-semibold">
                <i class="bi bi-person-vcard me-2 text-primary"></i>Información de la Cuenta
            </div>
            <div class="card-body flex-grow-1">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="usuario" class="form-label small fw-semibold">Usuario (Login) *</label>
                        <input type="text" class="form-control"
                               id="usuario" name="usuario" maxlength="32"
                               autocomplete="username"
                               value="<?= htmlspecialchars($editUser['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               <?= $isSharedUser ? 'readonly disabled' : 'required' ?>>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="border rounded-3 px-3 py-2 d-flex align-items-center justify-content-between w-100">
                            <label class="form-check-label small fw-semibold mb-0 me-2" for="activo">Cuenta global activa</label>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" id="activo" name="activo"
                                       <?= (!$isEdit || (int) ($editUser['activo'] ?? 1) === 1) ? 'checked' : '' ?>
                                       <?= $isSharedUser ? 'disabled' : '' ?>>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!$isEdit): ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="clave" class="form-label small fw-semibold">Contraseña Inicial *</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="clave" name="clave"
                                       minlength="6" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary js-toggle-pwd"
                                        data-target="clave" aria-label="Mostrar u ocultar contraseña" tabindex="-1">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Mínimo 6 caracteres.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="clave_confirmar" class="form-label small fw-semibold">Confirmar Contraseña *</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="clave_confirmar" name="clave_confirmar"
                                       minlength="6" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary js-toggle-pwd"
                                        data-target="clave_confirmar" aria-label="Mostrar u ocultar confirmación" tabindex="-1">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div id="claveConfirmFeedback" class="invalid-feedback d-block small d-none">
                                Las contraseñas no coinciden.
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="nombres" class="form-label small fw-semibold">Nombres</label>
                        <input type="text" class="form-control" id="nombres" name="nombres" maxlength="128"
                               value="<?= htmlspecialchars($editUser['nombres'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               <?= $isSharedUser ? 'readonly disabled' : '' ?>>
                    </div>
                    <div class="col-md-4">
                        <label for="paterno" class="form-label small fw-semibold">Apellido Paterno</label>
                        <input type="text" class="form-control" id="paterno" name="paterno" maxlength="128"
                               value="<?= htmlspecialchars($editUser['paterno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               <?= $isSharedUser ? 'readonly disabled' : '' ?>>
                    </div>
                    <div class="col-md-4">
                        <label for="materno" class="form-label small fw-semibold">Apellido Materno</label>
                        <input type="text" class="form-control" id="materno" name="materno" maxlength="128"
                               value="<?= htmlspecialchars($editUser['materno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               <?= $isSharedUser ? 'readonly disabled' : '' ?>>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="obs" class="form-label small fw-semibold">Observaciones</label>
                    <input type="text" class="form-control" id="obs" name="obs" maxlength="200"
                           value="<?= htmlspecialchars($editUser['obs'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           <?= $isSharedUser ? 'readonly disabled' : '' ?>>
                </div>

                <!-- Perfiles de acceso (Rol + Iglesia) -->
                <div class="border rounded-3 p-3 bg-body-tertiary">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 mb-3">
                        <div class="min-w-0">
                            <div class="small fw-bold d-flex align-items-center gap-1">
                                <i class="bi bi-person-badge text-primary"></i>
                                <span>Perfiles de Acceso</span>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.78rem; line-height: 1.35;">
                                <?= $isSuperAdmin
                                    ? 'Puedes asignar múltiples perfiles (ej. Super Admin + Administrador de una iglesia, o Editor en varias iglesias).'
                                    : 'Define el o los roles de este usuario dentro de ' . htmlspecialchars($activeChurchName ?: 'tu iglesia', ENT_QUOTES, 'UTF-8') . '.' ?>
                            </div>
                        </div>
                        <button type="button" id="btnAddProfileRow" class="btn btn-outline-primary btn-sm text-nowrap flex-shrink-0">
                            <i class="bi bi-plus-lg me-1"></i>Agregar Perfil
                        </button>
                    </div>

                    <!-- Encabezados de columnas solo en escritorio -->
                    <div class="d-none d-md-block px-2 mb-1">
                        <div class="row g-2 text-muted fw-semibold text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.04em;">
                            <div class="<?= $isSuperAdmin ? 'col-md-4' : 'col-md-6' ?>">Rol</div>
                            <?php if ($isSuperAdmin): ?>
                                <div class="col-md-5">Iglesia / Ámbito</div>
                            <?php endif; ?>
                            <div class="<?= $isSuperAdmin ? 'col-md-2' : 'col-md-4' ?>">Estado</div>
                            <div class="<?= $isSuperAdmin ? 'col-md-1' : 'col-md-2' ?> text-end"></div>
                        </div>
                    </div>

                    <div id="profilesRowsContainer" class="d-flex flex-column gap-2">
                        <?php foreach ($userProfiles as $up): ?>
                            <div class="hm-profile-row border rounded-3 p-2 bg-body">
                                <div class="row g-2 align-items-center">
                                    <div class="col-12 <?= $isSuperAdmin ? 'col-md-4' : 'col-md-6' ?>">
                                        <label class="form-label d-md-none text-muted fw-semibold mb-1" style="font-size: 0.72rem;">Rol</label>
                                        <select name="profile_rol[]" class="form-select form-select-sm js-profile-role" required>
                                            <option value="">Rol...</option>
                                            <?php foreach ($roles as $rol): ?>
                                                <option value="<?= (int) $rol['id'] ?>"
                                                        data-scope="<?= htmlspecialchars(strtoupper((string) ($rol['ambito'] ?? 'IGLESIA')), ENT_QUOTES, 'UTF-8') ?>"
                                                        <?= ((int) ($up['id_rol'] ?? 0) === (int) $rol['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars((string) $rol['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <?php if ($isSuperAdmin): ?>
                                        <div class="col-12 col-md-5">
                                            <label class="form-label d-md-none text-muted fw-semibold mb-1" style="font-size: 0.72rem;">Iglesia / Ámbito</label>
                                            <select name="profile_iglesia[]" class="form-select form-select-sm js-profile-church">
                                                <option value="">Seleccione iglesia...</option>
                                                <?php foreach ($churches as $ch): ?>
                                                    <option value="<?= (int) $ch['id'] ?>"
                                                            <?= ((int) ($up['id_iglesia'] ?? 0) === (int) $ch['id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars((string) $ch['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-control form-control-sm bg-body-secondary text-muted d-none align-items-center gap-1 text-truncate js-profile-global-badge">
                                                <i class="bi bi-globe2 text-primary flex-shrink-0"></i>
                                                <span class="text-truncate">Todas las iglesias (Global)</span>
                                            </div>
                                            <input type="hidden" class="js-profile-church-global" value="" disabled>
                                        </div>
                                    <?php else: ?>
                                        <input type="hidden" name="profile_iglesia[]" value="<?= (int) ($activeChurchId ?? 0) ?>">
                                    <?php endif; ?>

                                    <div class="col-9 <?= $isSuperAdmin ? 'col-md-2' : 'col-md-4' ?>">
                                        <label class="form-label d-md-none text-muted fw-semibold mb-1" style="font-size: 0.72rem;">Estado</label>
                                        <select name="profile_activo[]" class="form-select form-select-sm">
                                            <option value="1" <?= ((int) ($up['activo'] ?? 1) === 1) ? 'selected' : '' ?>>Activo</option>
                                            <option value="0" <?= ((int) ($up['activo'] ?? 1) !== 1) ? 'selected' : '' ?>>Inactivo</option>
                                        </select>
                                    </div>

                                    <div class="col-3 <?= $isSuperAdmin ? 'col-md-1' : 'col-md-2' ?> d-flex flex-column align-items-end justify-content-end">
                                        <span class="form-label d-md-none mb-1" style="font-size: 0.72rem; visibility: hidden;">&nbsp;</span>
                                        <button type="button" class="hm-back-btn hm-back-btn-danger js-remove-profile-row" title="Quitar perfil" aria-label="Quitar perfil">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Crear Usuario' ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Tarjeta lateral exclusiva en modo edición (si no es usuario compartido de otra iglesia): reseteo de clave -->
    <?php if ($isEdit && !$isSharedUser): ?>
        <div class="col-lg-5">
            <form action="<?= htmlspecialchars($baseUrl . '/users/reset-password/' . $editUser['id'], ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card h-100" id="userResetPwdForm"
                  data-confirm="¿Restablecer la contraseña de este usuario?"
                  data-confirm-title="Restablecer contraseña"
                  data-confirm-ok="Restablecer"
                  data-confirm-variant="warning">
                <?= \App\Core\Csrf::field() ?>
                <div class="card-header fw-semibold">
                    <i class="bi bi-key me-2 text-warning"></i>Restablecer Contraseña
                </div>
                <div class="card-body flex-grow-1">
                    <p class="small text-muted">
                        Asigna una nueva contraseña si el usuario olvidó su clave actual.
                    </p>
                    <div class="mb-3">
                        <label for="nueva_clave" class="form-label small fw-semibold">Nueva Contraseña *</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="nueva_clave" name="nueva_clave"
                                   minlength="6" autocomplete="new-password" required>
                            <button type="button" class="btn btn-outline-secondary js-toggle-pwd"
                                    data-target="nueva_clave" aria-label="Mostrar u ocultar nueva contraseña" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text">Mínimo 6 caracteres.</div>
                    </div>
                    <div>
                        <label for="confirmar_clave" class="form-label small fw-semibold">Confirmar Contraseña *</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirmar_clave" name="confirmar_clave"
                                   minlength="6" autocomplete="new-password" required>
                            <button type="button" class="btn btn-outline-secondary js-toggle-pwd"
                                    data-target="confirmar_clave" aria-label="Mostrar u ocultar confirmación" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div id="resetConfirmFeedback" class="invalid-feedback d-block small d-none">
                            Las contraseñas no coinciden.
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button type="submit" class="btn btn-warning btn-sm">
                        <i class="bi bi-shield-exclamation me-1"></i>Resetear Clave
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
(() => {
    document.querySelectorAll('.js-toggle-pwd').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.target);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    function bindPasswordMatch(pwdId, confirmId, feedbackId) {
        const pwd     = document.getElementById(pwdId);
        const confirm = document.getElementById(confirmId);
        const fb      = document.getElementById(feedbackId);
        if (!pwd || !confirm) return;

        function validate() {
            const hasConfirm = confirm.value.length > 0;
            const mismatch   = hasConfirm && pwd.value !== confirm.value;
            confirm.setCustomValidity(mismatch ? 'Las contraseñas no coinciden.' : '');
            confirm.classList.toggle('is-invalid', mismatch);
            if (fb) fb.classList.toggle('d-none', !mismatch);
        }

        pwd.addEventListener('input', validate);
        confirm.addEventListener('input', validate);
    }

    bindPasswordMatch('clave', 'clave_confirmar', 'claveConfirmFeedback');
    bindPasswordMatch('nueva_clave', 'confirmar_clave', 'resetConfirmFeedback');

    // Gestión dinámica de filas de perfiles
    const container = document.getElementById('profilesRowsContainer');
    const addBtn    = document.getElementById('btnAddProfileRow');

    function syncProfileRow(row) {
        const roleSelect   = row.querySelector('.js-profile-role');
        const churchSelect = row.querySelector('.js-profile-church');
        const globalBadge  = row.querySelector('.js-profile-global-badge');
        if (!roleSelect || !churchSelect) return;

        const selectedOpt = roleSelect.options[roleSelect.selectedIndex];
        const scope       = (selectedOpt?.dataset?.scope || 'IGLESIA').toUpperCase();
        const isNoChurch  = scope === 'GLOBAL' || scope === 'PERSONAL';

        if (isNoChurch) {
            churchSelect.value = '';
            churchSelect.disabled = true;
            churchSelect.required = false;
            churchSelect.classList.add('d-none');
            if (globalBadge) {
                globalBadge.innerHTML = scope === 'PERSONAL'
                    ? '<i class="bi bi-person-fill text-success flex-shrink-0"></i><span class="text-truncate">Espacio personal (Sin iglesia)</span>'
                    : '<i class="bi bi-globe2 text-primary flex-shrink-0"></i><span class="text-truncate">Todas las iglesias (Global)</span>';
                globalBadge.classList.remove('d-none');
                globalBadge.classList.add('d-flex');
            }
            // Mantener índice alineado en POST mediante un hidden con mismo name
            let hidden = row.querySelector('.js-profile-church-global');
            if (hidden) {
                hidden.name = 'profile_iglesia[]';
                hidden.disabled = false;
            }
        } else {
            churchSelect.disabled = false;
            churchSelect.required = true;
            churchSelect.classList.remove('d-none');
            if (globalBadge) {
                globalBadge.classList.add('d-none');
                globalBadge.classList.remove('d-flex');
            }
            let hidden = row.querySelector('.js-profile-church-global');
            if (hidden) {
                hidden.removeAttribute('name');
                hidden.disabled = true;
            }
        }
    }

    function updateRemoveButtons() {
        if (!container) return;
        const rows = container.querySelectorAll('.hm-profile-row');
        rows.forEach(row => {
            const rm = row.querySelector('.js-remove-profile-row');
            if (rm) rm.disabled = rows.length <= 1;
        });
    }

    function bindRow(row) {
        row.querySelector('.js-profile-role')?.addEventListener('change', () => syncProfileRow(row));
        row.querySelector('.js-remove-profile-row')?.addEventListener('click', () => {
            if (container.querySelectorAll('.hm-profile-row').length > 1) {
                row.remove();
                updateRemoveButtons();
            }
        });
        syncProfileRow(row);
    }

    container?.querySelectorAll('.hm-profile-row').forEach(bindRow);
    updateRemoveButtons();

    addBtn?.addEventListener('click', () => {
        const firstRow = container?.querySelector('.hm-profile-row');
        if (!firstRow) return;
        const clone = firstRow.cloneNode(true);
        const roleSel = clone.querySelector('.js-profile-role');
        if (roleSel) roleSel.selectedIndex = 0;
        const churchSel = clone.querySelector('.js-profile-church');
        if (churchSel) churchSel.selectedIndex = 0;
        const actSel = clone.querySelector('select[name="profile_activo[]"]');
        if (actSel) actSel.value = '1';
        container.appendChild(clone);
        bindRow(clone);
        updateRemoveButtons();
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

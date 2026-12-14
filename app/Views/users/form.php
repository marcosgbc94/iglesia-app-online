<?php
$scriptDir        = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl          = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isEdit           = $editUser !== null;
$isSuperAdmin     = !empty($isSuperAdmin);
$isSharedUser     = !empty($isSharedUser);
$churches         = $churches ?? [];
$activeChurchId   = $activeChurchId ?? null;
$activeChurchName = $activeChurchName ?? '';
$userProfiles     = $userProfiles ?? [];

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

// Helper para renderizar la tarjeta de Perfiles de Acceso (reutilizada en crear y editar)
$renderProfilesCard = function (bool $includeFooter) use ($isSuperAdmin, $activeChurchId, $activeChurchName, $userProfiles, $roles, $churches, $baseUrl, $isEdit): void {
?>
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="fw-semibold text-truncate">
                    <i class="bi bi-person-badge me-2 text-primary"></i>Perfiles de Acceso
                </span>
                <span class="badge hm-badge-count flex-shrink-0" id="profilesCountBadge"><?= count($userProfiles) ?></span>
            </div>
            <button type="button" id="btnAddProfileRow" class="btn btn-outline-primary btn-sm text-nowrap flex-shrink-0">
                <i class="bi bi-plus-lg me-1"></i>Agregar
            </button>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3" style="line-height: 1.45;">
                <?= $isSuperAdmin
                    ? 'Asigna uno o más perfiles combinando rol e iglesia (por ejemplo, Super Admin o Editor en distintas iglesias).'
                    : 'Define los roles de este usuario dentro de <strong>' . htmlspecialchars($activeChurchName ?: 'tu iglesia', ENT_QUOTES, 'UTF-8') . '</strong>.' ?>
            </p>

            <div id="profilesRowsContainer" class="d-flex flex-column gap-3">
                <?php foreach ($userProfiles as $idx => $up): ?>
                    <?php $isActiveProfile = (int) ($up['activo'] ?? 1) === 1; ?>
                    <div class="hm-profile-card<?= $isActiveProfile ? '' : ' is-inactive' ?>">
                        <div class="hm-profile-card-head">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="hm-profile-scope-pill js-profile-scope-pill" data-scope="IGLESIA">
                                    <i class="bi bi-buildings"></i>
                                    <span class="js-profile-scope-text">Iglesia</span>
                                </span>
                                <span class="hm-profile-index js-profile-index">Perfil #<?= $idx + 1 ?></span>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <div class="form-check form-switch d-inline-flex align-items-center gap-2 m-0">
                                    <input class="form-check-input m-0 js-profile-active-toggle"
                                           type="checkbox"
                                           role="switch"
                                           id="profileActiveSwitch_<?= $idx ?>"
                                           <?= $isActiveProfile ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-medium js-profile-active-label mb-0"
                                           for="profileActiveSwitch_<?= $idx ?>"
                                           style="cursor: pointer;">
                                        <?= $isActiveProfile ? 'Activo' : 'Inactivo' ?>
                                    </label>
                                    <input type="hidden" name="profile_activo[]" class="js-profile-active-val" value="<?= $isActiveProfile ? '1' : '0' ?>">
                                </div>
                                <button type="button"
                                        class="hm-back-btn hm-back-btn-danger js-remove-profile-row"
                                        style="width: 30px; height: 30px; font-size: 0.88rem;"
                                        title="Quitar perfil"
                                        aria-label="Quitar perfil">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>

                        <div class="hm-profile-card-body">
                            <div>
                                <label class="form-label hm-profile-field-label">Rol *</label>
                                <select name="profile_rol[]" class="form-select form-select-sm js-profile-role" required>
                                    <option value="">Selecciona un rol...</option>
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
                                <div>
                                    <label class="form-label hm-profile-field-label js-profile-church-label">Iglesia *</label>
                                    <select name="profile_iglesia[]" class="form-select form-select-sm js-profile-church">
                                        <option value="">Selecciona una iglesia...</option>
                                        <?php foreach ($churches as $ch): ?>
                                            <option value="<?= (int) $ch['id'] ?>"
                                                    <?= ((int) ($up['id_iglesia'] ?? 0) === (int) $ch['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars((string) $ch['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="hm-profile-scope-banner d-none js-profile-global-badge">
                                        <i class="bi bi-globe2 text-primary flex-shrink-0"></i>
                                        <span>Acceso global a todas las iglesias del sistema.</span>
                                    </div>
                                    <input type="hidden" class="js-profile-church-global" value="" disabled>
                                </div>
                            <?php else: ?>
                                <div class="hm-profile-scope-banner">
                                    <i class="bi bi-buildings text-primary flex-shrink-0"></i>
                                    <span>Iglesia asignada: <strong><?= htmlspecialchars($activeChurchName ?: 'Tu iglesia', ENT_QUOTES, 'UTF-8') ?></strong></span>
                                </div>
                                <input type="hidden" name="profile_iglesia[]" value="<?= (int) ($activeChurchId ?? 0) ?>">
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($includeFooter): ?>
            <div class="card-footer d-flex justify-content-end align-items-center gap-2">
                <a href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="btn hm-btn-deleted-ghost btn-sm">
                    Cancelar
                </a>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Crear Usuario' ?>
                </button>
            </div>
        <?php endif; ?>
    </div>
<?php
};

// Helper para renderizar la tarjeta de Información de la Cuenta
$renderAccountCard = function (bool $includeFooter) use ($isEdit, $isSharedUser, $editUser, $baseUrl): void {
?>
    <div class="card">
        <div class="card-header fw-semibold">
            <i class="bi bi-person-vcard me-2 text-primary"></i>Información de la Cuenta
        </div>
        <div class="card-body">
            <!-- Bloque 1: Acceso y seguridad -->
            <div class="hm-form-section-title">
                <i class="bi bi-shield-lock"></i>
                <span>Acceso y seguridad</span>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-7">
                    <label for="usuario" class="form-label small fw-semibold">Usuario (Login) *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-at"></i></span>
                        <input type="text" class="form-control"
                               id="usuario" name="usuario" maxlength="32"
                               placeholder="ej. jperez"
                               autocomplete="username"
                               value="<?= htmlspecialchars($editUser['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               <?= $isSharedUser ? 'readonly disabled' : 'required' ?>>
                    </div>
                </div>
                <div class="col-md-5 d-flex align-items-end">
                    <label class="hm-permission-box justify-content-between py-2 px-3 mb-0" for="activo" style="min-height: 38px;">
                        <span class="small fw-semibold">Cuenta activa</span>
                        <span class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo"
                                   <?= (!$isEdit || (int) ($editUser['activo'] ?? 1) === 1) ? 'checked' : '' ?>
                                   <?= $isSharedUser ? 'disabled' : '' ?>>
                        </span>
                    </label>
                </div>
            </div>

            <?php if (!$isEdit): ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="clave" class="form-label small fw-semibold">Contraseña Inicial *</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="clave" name="clave"
                                   minlength="6" placeholder="Mínimo 6 caracteres" autocomplete="new-password" required>
                            <button type="button" class="btn btn-outline-secondary js-toggle-pwd"
                                    data-target="clave" aria-label="Mostrar u ocultar contraseña" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="clave_confirmar" class="form-label small fw-semibold">Confirmar Contraseña *</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="clave_confirmar" name="clave_confirmar"
                                   minlength="6" placeholder="Repite la contraseña" autocomplete="new-password" required>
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

            <!-- Bloque 2: Datos personales -->
            <div class="hm-form-section-title mt-2">
                <i class="bi bi-person-lines-fill"></i>
                <span>Datos personales</span>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="nombres" class="form-label small fw-semibold">Nombres</label>
                    <input type="text" class="form-control" id="nombres" name="nombres" maxlength="128"
                           placeholder="Ej. Juan Carlos"
                           value="<?= htmlspecialchars($editUser['nombres'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           <?= $isSharedUser ? 'readonly disabled' : '' ?>>
                </div>
                <div class="col-md-4">
                    <label for="paterno" class="form-label small fw-semibold">Apellido Paterno</label>
                    <input type="text" class="form-control" id="paterno" name="paterno" maxlength="128"
                           placeholder="Ej. Pérez"
                           value="<?= htmlspecialchars($editUser['paterno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           <?= $isSharedUser ? 'readonly disabled' : '' ?>>
                </div>
                <div class="col-md-4">
                    <label for="materno" class="form-label small fw-semibold">Apellido Materno</label>
                    <input type="text" class="form-control" id="materno" name="materno" maxlength="128"
                           placeholder="Ej. González"
                           value="<?= htmlspecialchars($editUser['materno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           <?= $isSharedUser ? 'readonly disabled' : '' ?>>
                </div>
            </div>

            <div>
                <label for="obs" class="form-label small fw-semibold">Observaciones</label>
                <input type="text" class="form-control" id="obs" name="obs" maxlength="200"
                       placeholder="Nota interna opcional sobre este usuario..."
                       value="<?= htmlspecialchars($editUser['obs'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       <?= $isSharedUser ? 'readonly disabled' : '' ?>>
            </div>
        </div>
        <?php if ($includeFooter): ?>
            <div class="card-footer d-flex justify-content-end align-items-center gap-2">
                <a href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="btn hm-btn-deleted-ghost btn-sm">
                    Cancelar
                </a>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-lg me-1"></i>Crear Usuario
                </button>
            </div>
        <?php endif; ?>
    </div>
<?php
};

ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title">
            <i class="bi <?= $isEdit ? 'bi-person-gear' : 'bi-person-plus' ?> me-2 text-primary"></i>
            <?= $isEdit ? 'Editar Usuario: ' . htmlspecialchars($editUser['usuario'], ENT_QUOTES, 'UTF-8') : 'Crear Nuevo Usuario' ?>
        </h1>
        <p class="text-muted small mb-0">
            <?= $isEdit
                ? 'Actualiza los datos de la cuenta, sus perfiles de acceso o restablece la contraseña.'
                : 'Completa los datos de acceso y asigna los perfiles de iglesia o globales.' ?>
        </p>
    </div>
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

<?php if (!$isEdit): ?>
    <!-- Modo Creación: 2 columnas equilibradas (Cuenta a la izquierda + Perfiles a la derecha) -->
    <form action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST" id="userMainForm"
          data-confirm="¿Crear este nuevo usuario en el sistema?"
          data-confirm-title="Crear usuario"
          data-confirm-ok="Crear"
          data-confirm-variant="primary">
        <?= \App\Core\Csrf::field() ?>
        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <?php $renderAccountCard(true); ?>
            </div>
            <div class="col-lg-5">
                <?php $renderProfilesCard(false); ?>
            </div>
        </div>
    </form>
<?php else: ?>
    <!-- Modo Edición: Cuenta + Perfiles a la izquierda, Reseteo de Contraseña a la derecha -->
    <div class="row g-4 align-items-start">
        <div class="<?= !$isSharedUser ? 'col-lg-7' : 'col-12' ?>">
            <form action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST" id="userMainForm"
                  class="d-flex flex-column gap-4"
                  data-confirm="¿Guardar los cambios y perfiles de este usuario?"
                  data-confirm-title="Guardar cambios"
                  data-confirm-ok="Guardar"
                  data-confirm-variant="primary">
                <?= \App\Core\Csrf::field() ?>
                <?php $renderAccountCard(false); ?>
                <?php $renderProfilesCard(true); ?>
            </form>
        </div>

        <?php if (!$isSharedUser): ?>
            <div class="col-lg-5">
                <form action="<?= htmlspecialchars($baseUrl . '/users/reset-password/' . $editUser['id'], ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card" id="userResetPwdForm"
                      data-confirm="¿Restablecer la contraseña de este usuario?"
                      data-confirm-title="Restablecer contraseña"
                      data-confirm-ok="Restablecer"
                      data-confirm-variant="warning">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="card-header fw-semibold">
                        <i class="bi bi-key me-2 text-warning"></i>Restablecer Contraseña
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">
                            Asigna una nueva contraseña si el usuario olvidó su clave actual.
                        </p>
                        <div class="mb-3">
                            <label for="nueva_clave" class="form-label small fw-semibold">Nueva Contraseña *</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="nueva_clave" name="nueva_clave"
                                       minlength="6" placeholder="Mínimo 6 caracteres" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary js-toggle-pwd"
                                        data-target="nueva_clave" aria-label="Mostrar u ocultar nueva contraseña" tabindex="-1">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label for="confirmar_clave" class="form-label small fw-semibold">Confirmar Contraseña *</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirmar_clave" name="confirmar_clave"
                                       minlength="6" placeholder="Repite la nueva contraseña" autocomplete="new-password" required>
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
<?php endif; ?>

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

    // Gestión dinámica de tarjetas de perfiles
    const container  = document.getElementById('profilesRowsContainer');
    const addBtn     = document.getElementById('btnAddProfileRow');
    const countBadge = document.getElementById('profilesCountBadge');
    let switchUid    = 100;

    function syncProfileCard(card) {
        const roleSelect   = card.querySelector('.js-profile-role');
        const churchSelect = card.querySelector('.js-profile-church');
        const churchLabel  = card.querySelector('.js-profile-church-label');
        const globalBadge  = card.querySelector('.js-profile-global-badge');
        const scopePill    = card.querySelector('.js-profile-scope-pill');
        if (!roleSelect) return;

        const selectedOpt = roleSelect.options[roleSelect.selectedIndex];
        const scope       = (selectedOpt?.dataset?.scope || 'IGLESIA').toUpperCase();
        const isNoChurch  = scope === 'GLOBAL' || scope === 'PERSONAL';

        if (scopePill) {
            scopePill.dataset.scope = scope;
            if (scope === 'GLOBAL') {
                scopePill.innerHTML = '<i class="bi bi-globe2"></i><span>Global</span>';
            } else if (scope === 'PERSONAL') {
                scopePill.innerHTML = '<i class="bi bi-person-fill"></i><span>Personal</span>';
            } else {
                scopePill.innerHTML = '<i class="bi bi-buildings"></i><span>Iglesia</span>';
            }
        }

        if (!churchSelect) return;

        if (isNoChurch) {
            churchSelect.value = '';
            churchSelect.disabled = true;
            churchSelect.required = false;
            churchSelect.classList.add('d-none');
            if (churchLabel) churchLabel.textContent = 'Ámbito';
            if (globalBadge) {
                globalBadge.innerHTML = scope === 'PERSONAL'
                    ? '<i class="bi bi-person-fill text-success flex-shrink-0"></i><span>Espacio personal independiente (sin iglesia).</span>'
                    : '<i class="bi bi-globe2 text-primary flex-shrink-0"></i><span>Acceso global a todas las iglesias del sistema.</span>';
                globalBadge.classList.remove('d-none');
            }
            const hidden = card.querySelector('.js-profile-church-global');
            if (hidden) {
                hidden.name = 'profile_iglesia[]';
                hidden.disabled = false;
            }
        } else {
            churchSelect.disabled = false;
            churchSelect.required = true;
            churchSelect.classList.remove('d-none');
            if (churchLabel) churchLabel.textContent = 'Iglesia *';
            if (globalBadge) globalBadge.classList.add('d-none');
            const hidden = card.querySelector('.js-profile-church-global');
            if (hidden) {
                hidden.removeAttribute('name');
                hidden.disabled = true;
            }
        }
    }

    function syncActiveState(card) {
        const toggle = card.querySelector('.js-profile-active-toggle');
        const hidden = card.querySelector('.js-profile-active-val');
        const label  = card.querySelector('.js-profile-active-label');
        if (!toggle || !hidden) return;
        const isOn = toggle.checked;
        hidden.value = isOn ? '1' : '0';
        if (label) label.textContent = isOn ? 'Activo' : 'Inactivo';
        card.classList.toggle('is-inactive', !isOn);
    }

    function refreshProfileMeta() {
        if (!container) return;
        const cards = Array.from(container.querySelectorAll('.hm-profile-card'));
        if (countBadge) countBadge.textContent = String(cards.length);
        cards.forEach((card, idx) => {
            const idxEl = card.querySelector('.js-profile-index');
            if (idxEl) idxEl.textContent = `Perfil #${idx + 1}`;
            const rm = card.querySelector('.js-remove-profile-row');
            if (rm) rm.disabled = cards.length <= 1;
        });
    }

    function bindCard(card) {
        card.querySelector('.js-profile-role')?.addEventListener('change', () => syncProfileCard(card));
        card.querySelector('.js-profile-active-toggle')?.addEventListener('change', () => syncActiveState(card));
        card.querySelector('.js-remove-profile-row')?.addEventListener('click', () => {
            if (container.querySelectorAll('.hm-profile-card').length > 1) {
                card.remove();
                refreshProfileMeta();
            }
        });
        syncProfileCard(card);
        syncActiveState(card);
    }

    container?.querySelectorAll('.hm-profile-card').forEach(bindCard);
    refreshProfileMeta();

    addBtn?.addEventListener('click', () => {
        const firstCard = container?.querySelector('.hm-profile-card');
        if (!firstCard) return;
        const clone = firstCard.cloneNode(true);
        const roleSel = clone.querySelector('.js-profile-role');
        if (roleSel) roleSel.selectedIndex = 0;
        const churchSel = clone.querySelector('.js-profile-church');
        if (churchSel) churchSel.selectedIndex = 0;

        const toggle = clone.querySelector('.js-profile-active-toggle');
        const label  = clone.querySelector('.js-profile-active-label');
        const newId  = `profileActiveSwitch_${++switchUid}`;
        if (toggle) {
            toggle.id = newId;
            toggle.checked = true;
        }
        if (label) label.setAttribute('for', newId);

        container.appendChild(clone);
        bindCard(clone);
        refreshProfileMeta();
        clone.querySelector('.js-profile-role')?.focus();
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

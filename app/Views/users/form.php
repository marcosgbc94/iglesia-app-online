<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isEdit    = $editUser !== null;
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

<div class="row g-4">
    <!-- Formulario principal de datos y rol -->
    <div class="<?= $isEdit ? 'col-lg-7' : 'col-12' ?>">
        <form action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card h-100" id="userMainForm"
              data-confirm="<?= $isEdit ? '¿Guardar los cambios de este usuario?' : '¿Crear este nuevo usuario en el sistema?' ?>"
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
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="id_rol" class="form-label small fw-semibold">Rol *</label>
                        <select class="form-select" id="id_rol" name="id_rol" required>
                            <option value="">Seleccione un rol...</option>
                            <?php foreach ($roles as $rol): ?>
                                <option value="<?= (int) $rol['id'] ?>"
                                    <?= ((int) ($editUser['id_rol'] ?? 0) === (int) $rol['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($rol['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                               value="<?= htmlspecialchars($editUser['nombres'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="paterno" class="form-label small fw-semibold">Apellido Paterno</label>
                        <input type="text" class="form-control" id="paterno" name="paterno" maxlength="128"
                               value="<?= htmlspecialchars($editUser['paterno'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="materno" class="form-label small fw-semibold">Apellido Materno</label>
                        <input type="text" class="form-control" id="materno" name="materno" maxlength="128"
                               value="<?= htmlspecialchars($editUser['materno'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label for="obs" class="form-label small fw-semibold">Observaciones</label>
                        <input type="text" class="form-control" id="obs" name="obs" maxlength="200"
                               value="<?= htmlspecialchars($editUser['obs'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-3 px-3 py-2 d-flex align-items-center justify-content-between">
                            <label class="form-check-label small fw-semibold mb-0 me-2" for="activo">Cuenta activa</label>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" id="activo" name="activo"
                                       <?= (!$isEdit || (int) ($editUser['activo'] ?? 1) === 1) ? 'checked' : '' ?>>
                            </div>
                        </div>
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

    <!-- Tarjeta lateral exclusiva en modo edición: reseteo de clave -->
    <?php if ($isEdit): ?>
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
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

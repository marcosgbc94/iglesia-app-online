<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isEdit    = $editUser !== null;
$actionUrl   = $isEdit ? $baseUrl . '/users/update/' . $editUser['id'] : $baseUrl . '/users/store';
$breadcrumbs = [
    ['label' => 'Canciones', 'url' => $baseUrl . '/songs'],
    ['label' => 'Configuraciones', 'url' => $baseUrl . '/configuraciones'],
    ['label' => $isEdit ? ('Editar Usuario: ' . ($editUser['usuario'] ?? '')) : 'Nuevo Usuario', 'url' => null],
];
ob_start();
?>

<div class="mb-3">
    <a href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm" title="Volver a Configuraciones" aria-label="Volver a Configuraciones">
        <i class="bi bi-arrow-left"></i>
    </a>
</div>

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
    <div class="<?= $isEdit ? 'col-lg-7' : 'col-lg-8' ?>">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-semibold">Información de la Cuenta</div>
            <div class="card-body">
                <form action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="usuario" class="form-label small fw-semibold">Usuario (Login) *</label>
                            <input type="text" class="form-control"
                                   id="usuario" name="usuario" maxlength="32"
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
                        <div class="mb-3">
                            <label for="clave" class="form-label small fw-semibold">Contraseña Inicial *</label>
                            <input type="password" class="form-control" id="clave" name="clave" minlength="6" required>
                            <div class="form-text">Mínimo 6 caracteres.</div>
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

                    <div class="mb-3">
                        <label for="obs" class="form-label small fw-semibold">Observaciones</label>
                        <input type="text" class="form-control" id="obs" name="obs" maxlength="200"
                               value="<?= htmlspecialchars($editUser['obs'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" id="activo" name="activo"
                               <?= (!$isEdit || (int) ($editUser['activo'] ?? 1) === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="activo">Cuenta activa (puede iniciar sesión)</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Crear Usuario' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tarjeta lateral exclusiva en modo edición: reseteo de clave -->
    <?php if ($isEdit): ?>
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold text-warning-emphasis">
                    <i class="bi bi-key me-2 text-warning"></i>Restablecer Contraseña
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Asigna una nueva contraseña si el usuario olvidó su clave actual.
                    </p>
                    <form action="<?= htmlspecialchars($baseUrl . '/users/reset-password/' . $editUser['id'], ENT_QUOTES, 'UTF-8') ?>" method="POST">
                        <?= \App\Core\Csrf::field() ?>
                        <div class="mb-3">
                            <label for="nueva_clave" class="form-label small fw-semibold">Nueva Contraseña</label>
                            <input type="password" class="form-control" id="nueva_clave" name="nueva_clave" minlength="6" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirmar_clave" class="form-label small fw-semibold">Confirmar Contraseña</label>
                            <input type="password" class="form-control" id="confirmar_clave" name="confirmar_clave" minlength="6" required>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm">
                            <i class="bi bi-shield-exclamation me-1"></i>Resetear Clave
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

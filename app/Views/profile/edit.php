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
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-person-vcard me-2 text-primary"></i>Datos Personales
            </div>
            <div class="card-body">
                <form action="<?= htmlspecialchars($baseUrl . '/profile/update', ENT_QUOTES, 'UTF-8') ?>" method="POST">
                    <?= \App\Core\Csrf::field() ?>
                    <?php $isAdmin = \App\Core\Auth::hasRole(['Administrador']); ?>
                    <div class="mb-3">
                        <label for="usuario" class="form-label small <?= $isAdmin ? 'fw-semibold' : 'text-muted' ?>">Usuario (Login)<?= $isAdmin ? ' *' : '' ?></label>
                        <?php if ($isAdmin): ?>
                            <input type="text" class="form-control" id="usuario" name="usuario" maxlength="32"
                                   value="<?= htmlspecialchars($profile['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php else: ?>
                            <input type="text" class="form-control bg-light" id="usuario"
                                   value="<?= htmlspecialchars($profile['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" disabled>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="nombres" class="form-label small fw-semibold">Nombres</label>
                        <input type="text" class="form-control" id="nombres" name="nombres" maxlength="128"
                               value="<?= htmlspecialchars($profile['nombres'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="row g-2 mb-3">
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
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg me-1"></i>Guardar Datos
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tarjeta 2: Cambio de clave -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-shield-lock me-2 text-warning"></i>Cambiar Contraseña
            </div>
            <div class="card-body">
                <form action="<?= htmlspecialchars($baseUrl . '/profile/password', ENT_QUOTES, 'UTF-8') ?>" method="POST">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="mb-3">
                        <label for="clave_actual" class="form-label small fw-semibold">Contraseña Actual</label>
                        <input type="password" class="form-control" id="clave_actual" name="clave_actual" required>
                    </div>
                    <div class="mb-3">
                        <label for="clave_nueva" class="form-label small fw-semibold">Nueva Contraseña</label>
                        <input type="password" class="form-control" id="clave_nueva" name="clave_nueva" minlength="6" required>
                        <div class="form-text">Mínimo 6 caracteres.</div>
                    </div>
                    <div class="mb-3">
                        <label for="clave_confirmar" class="form-label small fw-semibold">Confirmar Nueva Contraseña</label>
                        <input type="password" class="form-control" id="clave_confirmar" name="clave_confirmar" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm">
                        <i class="bi bi-key me-1"></i>Actualizar Contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Tarjeta 3: Datos de la Iglesia (solo lectura) -->
<div class="card mt-4">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-building me-2 text-primary"></i>Iglesia · Información del Sistema</span>
        <span class="badge rounded-pill text-bg-light border text-secondary fw-normal">Solo lectura</span>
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

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

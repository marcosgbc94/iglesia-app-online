<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
ob_start();
?>

<div class="hm-page-header">
    <h1 class="hm-page-title"><i class="bi bi-people me-2 text-primary"></i>Usuarios del Sistema</h1>
    <a href="<?= htmlspecialchars($baseUrl . '/users/create', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i>Nuevo Usuario
    </a>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive hm-table-scroll">
        <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-md">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th style="min-width: 170px;">Nombre Completo</th>
                    <th>Rol</th>
                    <th>Último ingreso</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <?php
                    $fullName  = trim(($u['nombres'] ?? '') . ' ' . ($u['paterno'] ?? '') . ' ' . ($u['materno'] ?? ''));
                    $lastLogin = \App\Core\TextFormat::relativeTime($u['ultimo_ingreso'] ?? null);
                    ?>
                    <tr>
                        <td class="fw-semibold text-nowrap"><?= htmlspecialchars($u['usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($fullName ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><span class="badge hm-badge-count"><?= htmlspecialchars($u['rol_nombre'], ENT_QUOTES, 'UTF-8') ?></span></td>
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
                        <td class="text-nowrap">
                            <?php if ((int) $u['activo'] === 1): ?>
                                <span class="badge hm-badge-status hm-badge-active">Activo</span>
                            <?php else: ?>
                                <span class="badge hm-badge-status hm-badge-inactive">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= htmlspecialchars($baseUrl . '/users/edit/' . $u['id'], ENT_QUOTES, 'UTF-8') ?>"
                               class="hm-back-btn hm-back-btn-primary"
                               title="Editar usuario" aria-label="Editar usuario">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
            new bootstrap.Tooltip(el);
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0"><i class="bi bi-database-down me-2"></i>Respaldo de Base de Datos</h1>
    <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<div class="row g-4">
    <!-- Resumen de registros actuales -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-table me-2 text-primary"></i>Estado Actual de las Tablas
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tabla</th>
                            <th class="text-end">Total Registros</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($summary as $item): ?>
                            <tr>
                                <td class="font-monospace small"><?= htmlspecialchars($item['table'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end">
                                    <span class="badge bg-secondary rounded-pill"><?= (int) $item['rows'] ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Formulario de descarga -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-filetype-sql me-2 text-success"></i>Generar Archivo .SQL
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Descarga una copia limpia en formato SQL compatible con MySQL/MariaDB para guardar en un pendrive o nube de respaldo.
                </p>

                <form action="<?= htmlspecialchars($baseUrl . '/backup/download', ENT_QUOTES, 'UTF-8') ?>" method="POST">
                    <?= \App\Core\Csrf::field() ?>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" id="include_users" name="include_users" value="1">
                        <label class="form-check-label small fw-semibold" for="include_users">
                            Incluir tablas de Usuarios y Roles (<code>usuario</code>, <code>rol</code>)
                        </label>
                        <div class="form-text">
                            Si lo dejas desmarcado, se respaldarán únicamente canciones, tonos, autores, tipos y mixes.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-download me-1"></i>Descargar Respaldo (.sql)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

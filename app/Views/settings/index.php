<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title"><i class="bi bi-gear me-2 text-primary"></i>Configuraciones</h1>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small">
        <i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small">
        <i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Columna izquierda: Parámetros del sistema -->
    <div class="<?= !empty($isSuperAdmin) ? 'col-lg-7' : 'col-12' ?>">
        <div class="card h-100">
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="d-inline-flex align-items-center gap-2">
                    <span><i class="bi bi-sliders me-2 text-primary"></i>Parámetros del Sistema</span>
                    <span class="badge rounded-pill text-bg-light border text-secondary"><?= count($parameters ?? []) ?></span>
                </span>
                <?php if (!empty($isSuperAdmin) && empty($activeChurchId) && !empty($churches)): ?>
                    <div class="hm-header-filters">
                        <form method="GET" action="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="m-0 hm-filter-church">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-building"></i></span>
                                <select name="param_church_id"
                                        class="form-select form-select-sm"
                                        aria-label="Seleccionar iglesia para parámetros"
                                        onchange="this.form.submit()">
                                    <?php foreach ($churches as $chOpt): ?>
                                        <option value="<?= (int) $chOpt['id'] ?>" <?= (int) ($selectedParamChurchId ?? 0) === (int) $chOpt['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $chOpt['nombre'], ENT_QUOTES, 'UTF-8') ?><?= (int) ($chOpt['activo'] ?? 1) === 0 ? ' (Inactiva)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($parameters)): ?>
                    <div class="alert alert-warning py-2 small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        No se encontraron parámetros activos en la tabla <code>parametro</code>. Asegúrate de ejecutar el script SQL inicial.
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($parameters as $param): ?>
                            <?php
                            $clave          = (string) $param['clave'];
                            $valor          = (string) $param['valor'];
                            $isColor        = str_contains($clave, 'COLOR');
                            $isFontSize     = in_array($clave, ['HIMNARIO_FONT_SIZE', 'PROYECTOR_FONT_SIZE', 'BIBLIA_FONT_SIZE'], true);
                            $isMaxReadings  = $clave === 'BIBLIA_MAX_LECTURAS';
                            $isNumeric      = $isFontSize || $isMaxReadings || $clave === 'MAX_CARACTERES_LINEA';
                            ?>
                            <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/update/' . $param['id'], ENT_QUOTES, 'UTF-8') ?>"
                                  method="POST"
                                  class="border rounded-3 p-3 bg-light bg-opacity-50"
                                  data-confirm="¿Guardar el nuevo valor para este parámetro?"
                                  data-confirm-title="Guardar parámetro"
                                  data-confirm-ok="Guardar"
                                  data-confirm-variant="primary">
                                <?= \App\Core\Csrf::field() ?>
                                <?php if (!empty($isSuperAdmin) && empty($activeChurchId) && !empty($selectedParamChurchId)): ?>
                                    <input type="hidden" name="param_church_id" value="<?= (int) $selectedParamChurchId ?>">
                                <?php endif; ?>
                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                                    <div class="flex-grow-1">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-bold small font-monospace text-primary">
                                                <?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($param['descripcion'])): ?>
                                            <div class="small text-muted mt-1">
                                                <?= htmlspecialchars($param['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2 w-100 w-sm-auto justify-content-end" style="max-width: <?= (!empty($isSuperAdmin) && empty($activeChurchId)) ? '330px' : '240px' ?>;">
                                        <?php if ($isColor): ?>
                                            <input type="color"
                                                   class="form-control form-control-color form-control-sm param-color-picker"
                                                   value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>"
                                                   aria-label="Selector de color para <?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="text"
                                                   name="valor"
                                                   class="form-control form-control-sm font-monospace param-color-text"
                                                   maxlength="7"
                                                   pattern="^#[0-9a-fA-F]{6}$"
                                                   required
                                                   value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php elseif ($isNumeric): ?>
                                            <input type="number"
                                                   name="valor"
                                                   class="form-control form-control-sm text-end"
                                                   min="<?= $isFontSize ? '20' : ($isMaxReadings ? '1' : '0') ?>"
                                                   max="<?= $isFontSize ? '140' : ($isMaxReadings ? '50' : '200') ?>"
                                                   step="1"
                                                   required
                                                   style="max-width: 110px;"
                                                   value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php else: ?>
                                            <input type="text"
                                                   name="valor"
                                                   class="form-control form-control-sm"
                                                   maxlength="255"
                                                   required
                                                   value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php endif; ?>

                                        <button type="submit" class="btn btn-primary btn-sm text-nowrap">
                                            <i class="bi bi-check-lg me-1"></i>Guardar
                                        </button>
                                        <?php if (!empty($isSuperAdmin) && empty($activeChurchId)): ?>
                                            <button type="submit"
                                                    name="apply_all"
                                                    value="1"
                                                    class="btn btn-outline-primary btn-sm text-nowrap"
                                                    title="Aplicar este valor a todas las iglesias"
                                                    data-confirm="¿Aplicar este valor de '<?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>' a TODAS las iglesias registradas?"
                                                    data-confirm-title="Guardar para todas las iglesias"
                                                    data-confirm-ok="Aplicar a todas"
                                                    data-confirm-variant="warning">
                                                <i class="bi bi-globe2 me-1"></i>Todas
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($isSuperAdmin)): ?>
    <!-- Columna derecha: Exportación SQL + Importación masiva JS (solo Super Administrador) -->
    <div class="col-lg-5 d-flex flex-column gap-4">
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-filetype-sql me-2 text-success"></i>Exportar Respaldo (.SQL)
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Descarga una copia limpia en formato SQL compatible con MySQL/MariaDB para guardar en un pendrive o nube de respaldo.
                </p>

                <form action="<?= htmlspecialchars($baseUrl . '/backup/download', ENT_QUOTES, 'UTF-8') ?>" method="POST">
                    <?= \App\Core\Csrf::field() ?>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="include_users" name="include_users" value="1">
                        <label class="form-check-label small fw-semibold" for="include_users">
                            Incluir tablas de Usuarios y Roles (<code>usuario</code>, <code>rol</code>)
                        </label>
                        <div class="form-text">
                            Si lo dejas desmarcado, se respaldarán canciones, tonos, autores, tipos, parámetros y mixes.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-download me-1"></i>Descargar Respaldo (.sql)
                    </button>
                </form>
            </div>
        </div>

        <div class="card flex-grow-1">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-filetype-js me-2 text-primary"></i>Importar Canciones (.JS)</span>
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">Validación estricta</span>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Sube un archivo <code>.js</code> con la estructura exacta <code>window.data = { "praise": [ ... ] };</code> para cargar canciones masivamente a la base de datos.
                </p>

                <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/import-js', ENT_QUOTES, 'UTF-8') ?>"
                      method="POST"
                      enctype="multipart/form-data"
                      data-confirm="¿Confirmas importar las canciones desde este archivo .js?"
                      data-confirm-title="Importar canciones"
                      data-confirm-ok="Importar"
                      data-confirm-variant="warning">
                    <?= \App\Core\Csrf::field() ?>

                    <?php if (!empty($isSuperAdmin) && empty($activeChurchId)): ?>
                        <div class="mb-3">
                            <label for="import_id_iglesia" class="form-label small fw-semibold">Iglesia destino *</label>
                            <select class="form-select form-select-sm" id="import_id_iglesia" name="id_iglesia" required>
                                <option value="">— Seleccionar iglesia —</option>
                                <?php foreach (($churches ?? []) as $ch): ?>
                                    <?php if ((int) ($ch['activo'] ?? 0) === 1): ?>
                                        <option value="<?= (int) $ch['id'] ?>"><?= htmlspecialchars((string) $ch['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php elseif (!empty($activeChurchId)): ?>
                        <input type="hidden" name="id_iglesia" value="<?= (int) $activeChurchId ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="js_file" class="form-label small fw-semibold">Archivo JavaScript (.js) *</label>
                        <input type="file" class="form-control form-control-sm" id="js_file" name="js_file" required>
                        <div class="form-text">
                            Máx. 5 MB · UTF-8 · JSON estricto sin código adicional ni ejecución de scripts.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="duplicate_mode" class="form-label small fw-semibold">Si la canción ya existe (unificación por título)</label>
                        <select class="form-select form-select-sm" id="duplicate_mode" name="duplicate_mode">
                            <option value="skip" selected>Omitir canción existente (recomendado)</option>
                            <option value="update">Actualizar canción existente (conservar código actual)</option>
                        </select>
                        <div class="form-text">
                            Unifica por título (ignorando tildes, mayúsculas y signos, separando Mix de canciones individuales). Si una canción nueva trae un código ya ocupado por otra distinta, se le asigna automáticamente el siguiente código libre.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-upload me-1"></i>Validar e Importar Canciones
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Sección de Iglesias / Control del Sistema -->
<?php if (!empty($isSuperAdmin)): ?>
    <div class="card mt-4">
        <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                <i class="bi bi-buildings me-2 text-primary"></i>Iglesias Registradas
                <span class="badge rounded-pill text-bg-light border text-secondary ms-1"><?= count($churches ?? []) ?></span>
            </span>
            <button type="button" class="btn btn-primary btn-sm" id="btnNewChurch" data-bs-toggle="modal" data-bs-target="#churchModal">
                <i class="bi bi-plus-lg me-1"></i>Nueva Iglesia
            </button>
        </div>
        <div class="table-responsive hm-table-scroll">
            <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-md">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Dirección</th>
                        <th>Pastores / A Cargo</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($churches)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No hay iglesias registradas.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($churches as $ch): ?>
                            <?php $isSystemChurch = (int) ($ch['es_sistema'] ?? 0) === 1; ?>
                            <tr>
                                <td class="fw-semibold">
                                    <?= htmlspecialchars((string) $ch['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($isSystemChurch): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1" style="font-size: 0.7rem;">
                                            <i class="bi bi-shield-lock me-1"></i>Sistema
                                        </span>
                                    <?php endif; ?>
                                    <?php if ((int) ($activeChurchId ?? 0) === (int) $ch['id']): ?>
                                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle ms-1" style="font-size: 0.7rem;">En foco</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= !empty($ch['direccion']) ? htmlspecialchars((string) $ch['direccion'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                                <td class="small"><?= !empty($ch['pastor']) ? htmlspecialchars((string) $ch['pastor'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">—</span>' ?></td>
                                <td class="text-nowrap">
                                    <?php if ((int) ($ch['activo'] ?? 1) === 1): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button"
                                                class="hm-back-btn hm-back-btn-primary btn-edit-church"
                                                data-bs-toggle="modal"
                                                data-bs-target="#churchModal"
                                                data-id="<?= (int) $ch['id'] ?>"
                                                data-nombre="<?= htmlspecialchars((string) ($ch['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                data-direccion="<?= htmlspecialchars((string) ($ch['direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                data-pastor="<?= htmlspecialchars((string) ($ch['pastor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                data-obs="<?= htmlspecialchars((string) ($ch['obs'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                data-activo="<?= (int) ($ch['activo'] ?? 1) ?>"
                                                data-sistema="<?= $isSystemChurch ? '1' : '0' ?>"
                                                title="Editar iglesia"
                                                aria-label="Editar iglesia">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <?php if (!$isSystemChurch && count($churches) > 1): ?>
                                            <form action="<?= htmlspecialchars($baseUrl . '/churches/delete/' . $ch['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                  method="POST"
                                                  class="d-inline"
                                                  data-confirm="¿Eliminar esta iglesia? No podrás eliminar la última iglesia activa."
                                                  data-confirm-title="Eliminar iglesia"
                                                  data-confirm-ok="Eliminar"
                                                  data-confirm-variant="danger">
                                                <?= \App\Core\Csrf::field() ?>
                                                <button type="submit" class="hm-back-btn hm-back-btn-danger" title="Eliminar iglesia" aria-label="Eliminar iglesia">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="card mt-4">
        <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-building me-2 text-primary"></i>Iglesia · Control del Sistema</span>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#churchModal">
                <i class="bi bi-pencil-square me-1"></i><?= !empty($church) ? 'Editar Datos' : 'Configurar Iglesia' ?>
            </button>
        </div>
        <div class="table-responsive hm-table-scroll">
            <table class="table align-middle mb-0 hm-list-table">
                <tbody>
                    <?php if (empty($church)): ?>
                        <tr>
                            <td class="text-center text-muted py-4">
                                Aún no has configurado los datos de tu iglesia. Presiona <strong>Configurar Iglesia</strong> para registrarlos.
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
<?php endif; ?>

<!-- Sección de Biblias Disponibles (solo Administrador) -->
<div class="card mt-4">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-book me-2 text-primary"></i>Biblias Registradas</span>
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill text-bg-light border text-secondary"><?= count($bibles ?? []) ?></span>
            <a href="<?= htmlspecialchars($baseUrl . '/biblia', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i>Abrir Visor de Biblia
            </a>
        </div>
    </div>
    <div class="table-responsive hm-table-scroll">
        <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-md">
            <thead>
                <tr>
                    <th style="width: 110px;">Código</th>
                    <th style="min-width: 180px;">Nombre</th>
                    <th style="min-width: 200px;">Archivo JSON</th>
                    <th class="text-end">Tamaño</th>
                    <th class="text-end">Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bibles)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            No hay biblias registradas en la tabla <code>biblia</code>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bibles as $b): ?>
                        <tr>
                            <td class="text-nowrap">
                                <span class="hm-code-badge"><?= htmlspecialchars(strtoupper((string) $b['codigo']), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="fw-semibold"><?= htmlspecialchars($b['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="font-monospace small text-muted text-nowrap">
                                storage/bibles/<?= htmlspecialchars($b['archivo'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-end text-nowrap small text-muted">
                                <?= !empty($b['file_size']) ? htmlspecialchars((string) $b['file_size'], ENT_QUOTES, 'UTF-8') : '—' ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if (!empty($b['available'])): ?>
                                    <span class="badge bg-success">Disponible</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Sin archivo JSON</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-muted">
        <i class="bi bi-folder2-open me-1"></i>
        Para agregar más traducciones, copia el archivo <code>.json</code> en <code>storage/bibles/</code> y regístralo en la tabla <code>biblia</code>.
    </div>
</div>

<!-- Sección de Usuarios del Sistema (solo Administrador) -->
<div class="card mt-4">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="d-inline-flex align-items-center gap-2">
            <span><i class="bi bi-people me-2 text-primary"></i>Usuarios del Sistema</span>
            <span class="badge rounded-pill text-bg-light border text-secondary" id="usersVisibleCount"><?= count($users ?? []) ?></span>
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if (!empty($isSuperAdmin) && empty($activeChurchId)): ?>
                <div class="input-group input-group-sm" style="width: auto;">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-building"></i></span>
                    <select id="usersChurchFilter" class="form-select form-select-sm" style="min-width: 190px;" aria-label="Filtrar usuarios por iglesia">
                        <option value="">Todas las iglesias</option>
                        <option value="global">Super Administrador (Global)</option>
                        <?php foreach (($churches ?? []) as $chOpt): ?>
                            <option value="<?= (int) $chOpt['id'] ?>">
                                <?= htmlspecialchars((string) $chOpt['nombre'], ENT_QUOTES, 'UTF-8') ?><?= (int) ($chOpt['activo'] ?? 1) === 0 ? ' (Inactiva)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="none">Sin perfil asignado</option>
                    </select>
                </div>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($baseUrl . '/users/create', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm text-nowrap">
                <i class="bi bi-person-plus me-1"></i>Nuevo Usuario
            </a>
        </div>
    </div>
    <div class="table-responsive hm-table-scroll">
        <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-md" id="settingsUsersTable">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th style="min-width: 170px;">Nombre Completo</th>
                    <th><?= (!empty($isSuperAdmin) && empty($activeChurchId)) ? 'Perfiles' : 'Rol' ?></th>
                    <th class="text-center">Cambios</th>
                    <th class="text-center">Ingresos</th>
                    <th>Último ingreso</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No hay usuarios registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <?php
                        $fullName     = trim(($u['nombres'] ?? '') . ' ' . ($u['paterno'] ?? '') . ' ' . ($u['materno'] ?? ''));
                        $lastLogin    = \App\Core\TextFormat::relativeTime($u['ultimo_ingreso'] ?? null);
                        $rawProfiles  = $u['profiles_list'] ?? [];
                        $profilesList = is_array($rawProfiles)
                            ? $rawProfiles
                            : (trim((string) $rawProfiles) !== '' ? explode('||', (string) $rawProfiles) : []);
                        $churchIdsCsv = trim((string) ($u['church_ids_csv'] ?? ''));
                        $hasGlobal    = (int) ($u['has_global_profile'] ?? 0) === 1;
                        ?>
                        <tr class="settings-user-row"
                            data-church-ids="<?= htmlspecialchars($churchIdsCsv, ENT_QUOTES, 'UTF-8') ?>"
                            data-has-global="<?= $hasGlobal ? '1' : '0' ?>"
                            data-has-profiles="<?= (!empty($profilesList) || !empty($u['rol_nombre'])) && ($u['rol_nombre'] ?? '') !== 'Sin perfil' ? '1' : '0' ?>">
                            <td class="fw-semibold text-nowrap"><?= htmlspecialchars($u['usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fullName ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if (!empty($profilesList)): ?>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($profilesList as $pLabel): ?>
                                            <span class="badge rounded-pill text-bg-light border text-secondary fw-normal">
                                                <?= htmlspecialchars($pLabel, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="badge rounded-pill text-bg-light border text-secondary">
                                        <?= htmlspecialchars((string) ($u['rol_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                                    <?= number_format((int) ($u['cambios'] ?? 0)) ?>
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                                    <?= number_format((int) ($u['ingresos'] ?? 0)) ?>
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
                            <td class="text-nowrap">
                                <?php if ((int) $u['activo'] === 1): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button type="button"
                                            class="hm-back-btn btn-user-changes"
                                            data-user-id="<?= (int) $u['id'] ?>"
                                            data-user-label="<?= htmlspecialchars(($fullName !== '' ? $fullName . ' (@' . $u['usuario'] . ')' : '@' . $u['usuario']), ENT_QUOTES, 'UTF-8') ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#userChangesModal"
                                            title="Ver cambios realizados"
                                            aria-label="Ver cambios realizados">
                                        <i class="bi bi-clock-history"></i>
                                    </button>
                                    <a href="<?= htmlspecialchars($baseUrl . '/users/edit/' . $u['id'], ENT_QUOTES, 'UTF-8') ?>"
                                       class="hm-back-btn hm-back-btn-primary"
                                       title="Editar usuario"
                                       aria-label="Editar usuario">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="usersNoFilterResultsRow" class="d-none">
                        <td colspan="8" class="text-center text-muted py-4">No hay usuarios que coincidan con la iglesia seleccionada.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Datos de la Iglesia -->
<div class="modal fade" id="churchModal" tabindex="-1" aria-labelledby="churchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= htmlspecialchars($baseUrl . '/churches/save', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="modal-content"
              data-confirm="¿Guardar los datos de la iglesia?"
              data-confirm-title="Guardar iglesia"
              data-confirm-ok="Guardar"
              data-confirm-variant="primary">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="id" id="church_id" value="<?= (int) ($church['id'] ?? 0) ?>">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold" id="churchModalLabel">
                    <i class="bi bi-building me-2 text-primary"></i>Datos de la Iglesia
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="church_nombre" class="form-label small fw-semibold">Nombre de la Iglesia *</label>
                    <input type="text" class="form-control" id="church_nombre" name="nombre" maxlength="160" required
                           placeholder="Ej: Iglesia Evangélica Central"
                           value="<?= htmlspecialchars((string) ($church['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label for="church_direccion" class="form-label small fw-semibold">Dirección</label>
                    <input type="text" class="form-control" id="church_direccion" name="direccion" maxlength="200"
                           placeholder="Ej: Av. Principal #123, La Serena"
                           value="<?= htmlspecialchars((string) ($church['direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label for="church_pastor" class="form-label small fw-semibold">Pastores o Persona a Cargo</label>
                    <input type="text" class="form-control" id="church_pastor" name="pastor" maxlength="160"
                           placeholder="Ej: Pastor Juan Pérez"
                           value="<?= htmlspecialchars((string) ($church['pastor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label for="church_obs" class="form-label small fw-semibold">Observaciones</label>
                    <textarea class="form-control" id="church_obs" name="obs" rows="3" maxlength="200"
                              placeholder="Notas adicionales, horarios o contacto..."><?= htmlspecialchars((string) ($church['obs'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <?php if (!empty($isSuperAdmin)): ?>
                    <div class="form-check form-switch mb-0" id="churchActivoWrap">
                        <input class="form-check-input" type="checkbox" id="church_activo" name="activo" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="church_activo">Iglesia activa</label>
                        <div class="form-text d-none" id="churchSystemHint">
                            Esta iglesia especial del sistema siempre permanece activa y no se puede eliminar.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-save me-1"></i>Guardar Datos
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Historial de Cambios por Usuario -->
<div class="modal fade" id="userChangesModal" tabindex="-1" aria-labelledby="userChangesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold" id="userChangesModalLabel">
                    <i class="bi bi-clock-history me-2 text-primary"></i>Cambios realizados
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="userChangesStatus" class="small text-muted mb-2 d-none"></div>
                <div id="userChangesList" class="list-group list-group-flush small border rounded-3"></div>
                <div id="userChangesPaginationWrap" class="d-none d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3">
                    <span id="userChangesPaginationInfo" class="small text-muted"></span>
                    <nav aria-label="Paginación de cambios del usuario">
                        <ul id="userChangesPagination" class="pagination pagination-sm flex-wrap justify-content-center mb-0"></ul>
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
document.querySelectorAll('.param-color-picker').forEach(picker => {
    const textInput = picker.parentElement?.querySelector('.param-color-text');
    if (!textInput) return;

    picker.addEventListener('input', () => {
        textInput.value = picker.value;
    });

    textInput.addEventListener('input', () => {
        if (/^#[0-9a-fA-F]{6}$/.test(textInput.value.trim())) {
            picker.value = textInput.value.trim();
        }
    });
});

(() => {
    const idEl      = document.getElementById('church_id');
    const nombreEl  = document.getElementById('church_nombre');
    const dirEl     = document.getElementById('church_direccion');
    const pastorEl  = document.getElementById('church_pastor');
    const obsEl     = document.getElementById('church_obs');
    const activoEl     = document.getElementById('church_activo');
    const systemHintEl = document.getElementById('churchSystemHint');
    const titleEl      = document.getElementById('churchModalLabel');
    const btnNew       = document.getElementById('btnNewChurch');

    if (btnNew) {
        btnNew.addEventListener('click', () => {
            if (idEl) idEl.value = '';
            if (nombreEl) nombreEl.value = '';
            if (dirEl) dirEl.value = '';
            if (pastorEl) pastorEl.value = '';
            if (obsEl) obsEl.value = '';
            if (activoEl) {
                activoEl.checked = true;
                activoEl.disabled = false;
            }
            if (systemHintEl) systemHintEl.classList.add('d-none');
            if (titleEl) titleEl.innerHTML = '<i class="bi bi-building-add me-2 text-primary"></i>Nueva Iglesia';
        });
    }

    document.querySelectorAll('.btn-edit-church').forEach(btn => {
        btn.addEventListener('click', () => {
            const isSystem = (btn.dataset.sistema || '0') === '1';
            if (idEl) idEl.value = btn.dataset.id || '';
            if (nombreEl) nombreEl.value = btn.dataset.nombre || '';
            if (dirEl) dirEl.value = btn.dataset.direccion || '';
            if (pastorEl) pastorEl.value = btn.dataset.pastor || '';
            if (obsEl) obsEl.value = btn.dataset.obs || '';
            if (activoEl) {
                activoEl.checked = isSystem ? true : (btn.dataset.activo || '1') === '1';
                activoEl.disabled = isSystem;
            }
            if (systemHintEl) systemHintEl.classList.toggle('d-none', !isSystem);
            if (titleEl) titleEl.innerHTML = '<i class="bi bi-building me-2 text-primary"></i>Editar Iglesia';
        });
    });
})();

(() => {
    const BASE_URL       = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
    const IS_SUPER_ADMIN = <?= json_encode(!empty($isSuperAdmin)) ?>;
    const PAGE_SIZE      = 10;
    const modalEl      = document.getElementById('userChangesModal');
    const titleEl      = document.getElementById('userChangesModalLabel');
    const statusEl     = document.getElementById('userChangesStatus');
    const listEl       = document.getElementById('userChangesList');
    const pagWrapEl    = document.getElementById('userChangesPaginationWrap');
    const pagInfoEl    = document.getElementById('userChangesPaginationInfo');
    const pagListEl    = document.getElementById('userChangesPagination');
    let allChanges     = [];
    let currentPage    = 1;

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
            listEl.innerHTML = '<div class="list-group-item text-center text-muted py-4">Este usuario no registra cambios aún.</div>';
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
            let scopeBadge = '';
            if (IS_SUPER_ADMIN && item.scope_label) {
                scopeBadge = item.is_global
                    ? `<span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-globe2 me-1"></i>${escapeHtml(item.scope_label)}</span>`
                    : `<span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle"><i class="bi bi-building me-1"></i>${escapeHtml(item.scope_label)}</span>`;
            }

            row.innerHTML = `
                <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                    <span class="badge rounded-pill ${actionBadgeClass(item.action)}">${escapeHtml(item.action)}</span>
                    <span class="badge rounded-pill text-bg-light border text-secondary">${escapeHtml(item.entity)}</span>
                    ${scopeBadge}
                    ${titleHtml}
                </div>
                <div class="text-muted text-nowrap" style="font-size: 0.76rem;">${escapeHtml(dateMain)}${escapeHtml(dateSub)}</div>
            `;
            listEl.appendChild(row);
        });

        renderPagination(total);
    }

    document.querySelectorAll('.btn-user-changes').forEach(btn => {
        btn.addEventListener('click', async () => {
            const uid   = btn.dataset.userId || '';
            const label = btn.dataset.userLabel || 'Usuario';
            if (!uid) return;

            if (titleEl) {
                titleEl.innerHTML = `<i class="bi bi-clock-history me-2 text-primary"></i>Cambios de ${escapeHtml(label)}`;
            }
            if (statusEl) {
                statusEl.textContent = '';
                statusEl.classList.add('d-none');
            }
            if (listEl) {
                listEl.innerHTML = '<div class="list-group-item text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Cargando historial...</div>';
            }
            pagWrapEl?.classList.add('d-none');
            allChanges = [];

            try {
                const res  = await fetch(`${BASE_URL}/configuraciones/usuario/${encodeURIComponent(uid)}/cambios`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    if (listEl) listEl.innerHTML = `<div class="list-group-item text-center text-danger py-4">${escapeHtml(data.error || 'No se pudo cargar el historial.')}</div>`;
                    return;
                }
                allChanges = Array.isArray(data.changes) ? data.changes : [];
                if (statusEl && allChanges.length > 0) {
                    statusEl.textContent = `${allChanges.length} ${allChanges.length === 1 ? 'cambio registrado' : 'cambios registrados'} (ordenados por fecha descendente).`;
                    statusEl.classList.remove('d-none');
                }
                renderChangesPage(1);
            } catch {
                if (listEl) listEl.innerHTML = '<div class="list-group-item text-center text-danger py-4">Error de conexión al cargar el historial.</div>';
            }
        });
    });
})();

(() => {
    const churchFilterEl = document.getElementById('usersChurchFilter');
    const visibleCountEl = document.getElementById('usersVisibleCount');
    const noResultsEl    = document.getElementById('usersNoFilterResultsRow');
    const userRows       = Array.from(document.querySelectorAll('#settingsUsersTable tbody tr.settings-user-row'));

    if (!churchFilterEl || !userRows.length) return;

    function applyUsersChurchFilter() {
        const val = (churchFilterEl.value || '').trim();
        let visible = 0;

        userRows.forEach(row => {
            const churchIds  = (row.dataset.churchIds || '').split(',').map(s => s.trim()).filter(Boolean);
            const hasGlobal  = row.dataset.hasGlobal === '1';
            const hasProfile = row.dataset.hasProfiles === '1';

            let show = true;
            if (val === 'global') {
                show = hasGlobal;
            } else if (val === 'none') {
                show = !hasProfile;
            } else if (val !== '') {
                show = churchIds.includes(val);
            }

            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (visibleCountEl) visibleCountEl.textContent = String(visible);
        if (noResultsEl) noResultsEl.classList.toggle('d-none', visible > 0);
    }

    churchFilterEl.addEventListener('change', applyUsersChurchFilter);
})();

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

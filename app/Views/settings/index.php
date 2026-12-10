<?php
$scriptDir            = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl              = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isSuperPersonalScope = !empty($isSuperPersonalScope);
$selectedParamScope   = (string) ($selectedParamScope ?? 'church');
$isGlobalParams       = !empty($isSuperAdmin) && empty($activeChurchId) && !$isSuperPersonalScope;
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
                    <?php if ($isSuperPersonalScope): ?>
                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                            <i class="bi bi-person-fill me-1"></i>Espacios Personales
                        </span>
                    <?php endif; ?>
                </span>
                <?php if ($isGlobalParams): ?>
                    <div class="hm-header-filters">
                        <form method="GET" action="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="m-0 hm-filter-church">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-building"></i></span>
                                <select name="param_church_id"
                                        class="form-select form-select-sm"
                                        aria-label="Seleccionar ámbito para parámetros"
                                        onchange="this.form.submit()">
                                    <option value="personal" <?= $selectedParamScope === 'personal' ? 'selected' : '' ?>>
                                        Espacio Personal (cuentas personales)
                                    </option>
                                    <?php if (!empty($churches)): ?>
                                        <optgroup label="Iglesias">
                                            <?php foreach ($churches as $chOpt): ?>
                                                <option value="<?= (int) $chOpt['id'] ?>" <?= ($selectedParamScope === 'church' && (int) ($selectedParamChurchId ?? 0) === (int) $chOpt['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars((string) $chOpt['nombre'], ENT_QUOTES, 'UTF-8') ?><?= (int) ($chOpt['activo'] ?? 1) === 0 ? ' (Inactiva)' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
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
                    <?php
                    $paramFriendlyNames = [
                        'PROYECTOR_BG_COLOR'         => 'Color de fondo del proyector',
                        'PROYECTOR_TEXT_COLOR'       => 'Color de letra del proyector',
                        'PROYECTOR_TEXT_TITLE_COLOR' => 'Color de título en proyección',
                        'PROYECTOR_FONT_SIZE'        => 'Tamaño de fuente del proyector',
                        'PROYECTOR_SALVAPANTALLAS'   => 'Salvapantallas del proyector',
                        'HIMNARIO_FONT_SIZE'         => 'Tamaño de fuente del himnario',
                        'MAX_CARACTERES_LINEA'       => 'Máximo de caracteres por línea',
                        'BIBLIA_FONT_SIZE'           => 'Tamaño de fuente de la Biblia',
                        'BIBLIA_MAX_LECTURAS'        => 'Máximo de lecturas bíblicas',
                    ];
                    $paramGroups = [
                        'proyector' => ['label' => 'Proyector y apariencia', 'icon' => 'bi-easel2', 'items' => []],
                        'himnario'  => ['label' => 'Himnario y formato', 'icon' => 'bi-music-note-list', 'items' => []],
                        'biblia'    => ['label' => 'Biblia', 'icon' => 'bi-book', 'items' => []],
                        'otros'     => ['label' => 'General', 'icon' => 'bi-gear', 'items' => []],
                    ];
                    foreach ($parameters as $paramItem) {
                        $k = (string) ($paramItem['clave'] ?? '');
                        if (str_starts_with($k, 'PROYECTOR_')) {
                            $paramGroups['proyector']['items'][] = $paramItem;
                        } elseif (str_starts_with($k, 'BIBLIA_')) {
                            $paramGroups['biblia']['items'][] = $paramItem;
                        } elseif (str_starts_with($k, 'HIMNARIO_') || $k === 'MAX_CARACTERES_LINEA') {
                            $paramGroups['himnario']['items'][] = $paramItem;
                        } else {
                            $paramGroups['otros']['items'][] = $paramItem;
                        }
                    }
                    ?>
                    <?php foreach ($paramGroups as $group): ?>
                        <?php if (empty($group['items'])) continue; ?>
                        <div class="hm-param-group">
                            <div class="hm-param-group-header">
                                <i class="bi <?= htmlspecialchars($group['icon'], ENT_QUOTES, 'UTF-8') ?> text-primary"></i>
                                <span><?= htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="hm-param-list">
                                <?php foreach ($group['items'] as $param): ?>
                                    <?php
                                    $clave          = (string) $param['clave'];
                                    $valor          = (string) $param['valor'];
                                    $friendlyTitle  = $paramFriendlyNames[$clave] ?? ucfirst(strtolower(str_replace('_', ' ', $clave)));
                                    $isColor        = str_contains($clave, 'COLOR');
                                    $isFontSize     = in_array($clave, ['HIMNARIO_FONT_SIZE', 'PROYECTOR_FONT_SIZE', 'BIBLIA_FONT_SIZE'], true);
                                    $isMaxReadings  = $clave === 'BIBLIA_MAX_LECTURAS';
                                    $isNumeric      = $isFontSize || $isMaxReadings || $clave === 'MAX_CARACTERES_LINEA';
                                    $isScreensaver  = $clave === 'PROYECTOR_SALVAPANTALLAS';
                                    $unitSuffix     = $isFontSize ? 'px' : ($clave === 'MAX_CARACTERES_LINEA' ? 'car.' : '');
                                    ?>
                                    <div class="hm-param-item">
                                        <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/update/' . $param['id'], ENT_QUOTES, 'UTF-8') ?>"
                                              method="POST"
                                              data-confirm="¿Guardar el nuevo valor para este parámetro?"
                                              data-confirm-title="Guardar parámetro"
                                              data-confirm-ok="Guardar"
                                              data-confirm-variant="primary">
                                            <?= \App\Core\Csrf::field() ?>
                                            <?php if ($isGlobalParams): ?>
                                                <input type="hidden" name="param_church_id" value="<?= $selectedParamScope === 'personal' ? 'personal' : (int) ($selectedParamChurchId ?? 0) ?>">
                                            <?php endif; ?>
                                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                                                <div class="flex-grow-1" style="min-width: 0;">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="hm-param-label"><?= htmlspecialchars($friendlyTitle, ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="hm-param-key"><?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?></span>
                                                    </div>
                                                    <?php if (!empty($param['descripcion'])): ?>
                                                        <div class="hm-param-desc"><?= htmlspecialchars($param['descripcion'], ENT_QUOTES, 'UTF-8') ?></div>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2 flex-shrink-0">
                                                    <?php if ($isColor): ?>
                                                        <div class="hm-param-color-group">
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
                                                        </div>
                                                    <?php elseif ($isNumeric): ?>
                                                        <div class="input-group input-group-sm" style="width: <?= $unitSuffix !== '' ? '115px' : '92px' ?>;">
                                                            <input type="number"
                                                                   name="valor"
                                                                   class="form-control text-end"
                                                                   min="<?= $isFontSize ? '20' : ($isMaxReadings ? '1' : '0') ?>"
                                                                   max="<?= $isFontSize ? '140' : ($isMaxReadings ? '50' : '200') ?>"
                                                                   step="1"
                                                                   required
                                                                   value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
                                                            <?php if ($unitSuffix !== ''): ?>
                                                                <span class="input-group-text text-muted"><?= $unitSuffix ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php elseif ($isScreensaver && !empty($screensaverOptions)): ?>
                                                        <?php $knownValues = array_column($screensaverOptions, 'value'); ?>
                                                        <select name="valor" class="form-select form-select-sm" style="max-width: 210px;" required>
                                                            <?php if (!in_array($valor, $knownValues, true)): ?>
                                                                <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>" selected>
                                                                    <?= htmlspecialchars(basename($valor), ENT_QUOTES, 'UTF-8') ?>
                                                                </option>
                                                            <?php endif; ?>
                                                            <?php foreach ($screensaverOptions as $opt): ?>
                                                                <option value="<?= htmlspecialchars($opt['value'], ENT_QUOTES, 'UTF-8') ?>"
                                                                        <?= $opt['value'] === $valor ? 'selected' : '' ?>>
                                                                    <?= $opt['scope'] === 'custom' ? '[Propio] ' : '' ?><?= htmlspecialchars($opt['file'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($opt['ext'], ENT_QUOTES, 'UTF-8') ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php else: ?>
                                                        <input type="text"
                                                               name="valor"
                                                               class="form-control form-control-sm"
                                                               style="max-width: 210px;"
                                                               maxlength="255"
                                                               required
                                                               value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php endif; ?>

                                                    <button type="submit" class="btn btn-primary btn-sm text-nowrap">
                                                        <i class="bi bi-check-lg me-1"></i>Guardar
                                                    </button>
                                                    <?php if ($isGlobalParams): ?>
                                                        <button type="submit"
                                                                name="apply_all"
                                                                value="1"
                                                                class="btn btn-outline-primary btn-sm text-nowrap"
                                                                title="Aplicar este valor a todas las iglesias y al Espacio Personal"
                                                                data-confirm="¿Aplicar este valor de '<?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>' a TODAS las iglesias registradas y al Espacio Personal?"
                                                                data-confirm-title="Guardar para todos (iglesias y personal)"
                                                                data-confirm-ok="Aplicar a todos"
                                                                data-confirm-variant="warning">
                                                            <i class="bi bi-globe2 me-1"></i>Todas
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </form>
                                        <?php if ($isScreensaver): ?>
                                            <?php $currentAsset = \App\Services\ProjectorMediaService::resolveScreensaverAsset($valor, $baseUrl); ?>
                                            <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/upload-salvapantallas', ENT_QUOTES, 'UTF-8') ?>"
                                                  method="POST"
                                                  enctype="multipart/form-data"
                                                  class="hm-media-upload-box mt-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                                                <?= \App\Core\Csrf::field() ?>
                                                <?php if ($isGlobalParams): ?>
                                                    <input type="hidden" name="param_church_id" value="<?= $selectedParamScope === 'personal' ? 'personal' : (int) ($selectedParamChurchId ?? 0) ?>">
                                                <?php endif; ?>
                                                <div class="d-flex align-items-center gap-2" style="min-width: 0;">
                                                    <?php if ($currentAsset['url'] !== '' && $currentAsset['type'] === 'image'): ?>
                                                        <img src="<?= htmlspecialchars($currentAsset['url'], ENT_QUOTES, 'UTF-8') ?>" alt="Salvapantallas actual" class="rounded border flex-shrink-0" style="width: 52px; height: 32px; object-fit: cover;">
                                                    <?php elseif ($currentAsset['url'] !== '' && $currentAsset['type'] === 'video'): ?>
                                                        <span class="d-inline-flex align-items-center justify-content-center rounded bg-primary-subtle text-primary border flex-shrink-0" style="width: 52px; height: 32px;">
                                                            <i class="bi bi-play-btn-fill"></i>
                                                        </span>
                                                    <?php endif; ?>
                                                    <div class="small text-muted" style="font-size: 0.76rem;">
                                                        Subir foto (máx. 5 MB) o video corto (máx. 15 MB)
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <input type="file" name="screensaver_file" class="form-control form-control-sm" style="max-width: 230px;"
                                                           accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" required>
                                                    <button type="submit" class="btn btn-outline-primary btn-sm text-nowrap">
                                                        <i class="bi bi-upload me-1"></i>Subir
                                                    </button>
                                                </div>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($isSuperAdmin)): ?>
    <!-- Columna derecha: Exportación SQL (solo Super Administrador) -->
    <div class="col-lg-5 d-flex flex-column gap-4">
        <form action="<?= htmlspecialchars($baseUrl . '/backup/download', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card">
            <?= \App\Core\Csrf::field() ?>
            <div class="card-header fw-semibold">
                <i class="bi bi-filetype-sql me-2 text-success"></i>Exportar Respaldo (.SQL)
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Descarga una copia limpia en formato SQL compatible con MySQL/MariaDB para guardar en un pendrive o nube de respaldo.
                </p>

                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="include_users" name="include_users" value="1">
                    <label class="form-check-label small fw-semibold" for="include_users">
                        Incluir tablas de Usuarios y Roles (<code>usuario</code>, <code>rol</code>)
                    </label>
                    <div class="form-text">
                        Si lo dejas desmarcado, se respaldarán canciones, tonos, autores, tipos, parámetros y mixes.
                    </div>
                </div>
            </div>
            <div class="card-footer d-grid d-sm-flex justify-content-sm-end">
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-download me-1"></i>Descargar Respaldo (.sql)
                </button>
            </div>
        </form>

        <!-- Biblioteca global y gestión total de fondos/salvapantallas (solo Super Administrador) -->
        <?php
        $globalMediaList = $allMediaForSuperAdmin['global'] ?? [];
        $customMediaList = array_merge(
            array_map(static fn(array $m): array => $m + ['category_label' => 'Fondo'], $allMediaForSuperAdmin['fondos'] ?? []),
            array_map(static fn(array $m): array => $m + ['category_label' => 'Salvapantallas'], $allMediaForSuperAdmin['salvapantallas'] ?? [])
        );
        $churchNameById = [];
        foreach (($churches ?? []) as $chItem) {
            $churchNameById[(int) ($chItem['id'] ?? 0)] = (string) ($chItem['nombre'] ?? '');
        }
        $userNameById = [];
        foreach (($users ?? []) as $uItem) {
            $userNameById[(int) ($uItem['id'] ?? 0)] = (string) ($uItem['usuario'] ?? '');
        }
        $formatScopeLabel = static function (string $scopeKey) use ($churchNameById, $userNameById): string {
            if (str_starts_with($scopeKey, 'iglesia_')) {
                $cid = (int) substr($scopeKey, 8);
                return 'Iglesia: ' . ($churchNameById[$cid] ?? ('#' . $cid));
            }
            if (str_starts_with($scopeKey, 'personal_')) {
                $uid = (int) substr($scopeKey, 9);
                return $uid > 0 ? ('Personal: @' . ($userNameById[$uid] ?? ('usuario ' . $uid))) : 'Espacio Personal';
            }
            return $scopeKey;
        };
        ?>
        <div class="card">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center gap-2">
                <span><i class="bi bi-film me-2 text-primary"></i>Fondos y Salvapantallas</span>
                <span class="badge rounded-pill text-bg-light border text-secondary">
                    <?= $isGlobalParams ? (count($globalMediaList) + count($customMediaList)) : count($customMediaList) ?>
                </span>
            </div>
            <div class="card-body">
                <?php if ($isGlobalParams): ?>
                    <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/media/upload-global', ENT_QUOTES, 'UTF-8') ?>"
                          method="POST"
                          enctype="multipart/form-data"
                          class="hm-media-upload-box mb-3">
                        <?= \App\Core\Csrf::field() ?>
                        <label for="superMediaFilesInput" class="form-label small fw-semibold mb-1">
                            Subir archivos por defecto (disponibles para todos)
                        </label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="file" id="superMediaFilesInput" name="media_files[]" class="form-control form-control-sm"
                                   accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" multiple required>
                            <button type="submit" class="btn btn-primary btn-sm text-nowrap px-3">
                                <i class="bi bi-upload me-1"></i>Subir
                            </button>
                        </div>
                        <div class="form-text mt-1 mb-0" style="font-size: 0.74rem;">Puedes subir varios a la vez · Fotos máx. 5 MB, videos MP4/WEBM máx. 15 MB.</div>
                    </form>

                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-muted">Por defecto</span>
                        <span class="badge rounded-pill text-bg-light border text-secondary"><?= count($globalMediaList) ?></span>
                    </div>
                    <?php if (empty($globalMediaList)): ?>
                        <div class="border rounded-3 p-3 text-center small text-muted mb-3">Sin archivos por defecto.</div>
                    <?php else: ?>
                        <div class="hm-media-grid hm-media-grid-compact mb-3">
                            <?php foreach ($globalMediaList as $mItem): ?>
                                <div class="hm-media-card hm-media-card-static">
                                    <div class="hm-media-thumb <?= $mItem['type'] === 'video' ? 'hm-media-thumb-video' : '' ?>">
                                        <?php if ($mItem['type'] === 'video'): ?>
                                            <i class="bi bi-play-circle-fill"></i>
                                            <span style="font-size: 0.65rem; opacity: 0.85;">Video</span>
                                        <?php else: ?>
                                            <img src="<?= htmlspecialchars($mItem['url'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($mItem['file'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                        <?php endif; ?>
                                        <span class="hm-media-badges">
                                            <span class="hm-media-badge"><?= htmlspecialchars($mItem['ext'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                    </div>
                                    <div class="hm-media-card-footer">
                                        <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                            <div class="hm-media-card-title" title="<?= htmlspecialchars($mItem['file'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($mItem['file'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="hm-media-card-meta"><?= (int) $mItem['size_kb'] ?> KB</div>
                                        </div>
                                        <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/media/delete-any', ENT_QUOTES, 'UTF-8') ?>"
                                              method="POST"
                                              class="flex-shrink-0"
                                              data-confirm="¿Eliminar el archivo por defecto '<?= htmlspecialchars($mItem['file'], ENT_QUOTES, 'UTF-8') ?>'?"
                                              data-confirm-title="Eliminar archivo"
                                              data-confirm-ok="Eliminar"
                                              data-confirm-variant="danger">
                                            <?= \App\Core\Csrf::field() ?>
                                            <input type="hidden" name="rel_path" value="<?= htmlspecialchars($mItem['rel_path'], ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm hm-media-delete-btn" title="Eliminar archivo">
                                                <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small fw-semibold text-muted">
                        <?php if ($isGlobalParams): ?>
                            Subidos por iglesias y cuentas
                        <?php elseif ($isSuperPersonalScope): ?>
                            Subidos en espacios personales
                        <?php else: ?>
                            Subidos por esta iglesia
                        <?php endif; ?>
                    </span>
                    <span class="badge rounded-pill text-bg-light border text-secondary" id="superCustomMediaCount"><?= count($customMediaList) ?></span>
                </div>
                <?php if (!empty($customMediaList) && ($isGlobalParams || $isSuperPersonalScope)): ?>
                    <?php
                    $customScopeCounts = [];
                    foreach ($customMediaList as $cm) {
                        $sk = (string) ($cm['scope_key'] ?? '');
                        if ($sk === '') continue;
                        $customScopeCounts[$sk] = ($customScopeCounts[$sk] ?? 0) + 1;
                    }
                    ?>
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <select id="superMediaScopeFilter" class="form-select form-select-sm flex-grow-1" style="min-width: 150px;" aria-label="Filtrar por iglesia o cuenta">
                            <option value="">Todas las iglesias y cuentas (<?= count($customMediaList) ?>)</option>
                            <?php foreach ($customScopeCounts as $sk => $cnt): ?>
                                <option value="<?= htmlspecialchars($sk, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($formatScopeLabel($sk), ENT_QUOTES, 'UTF-8') ?> (<?= $cnt ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select id="superMediaCategoryFilter" class="form-select form-select-sm" style="width: 132px;" aria-label="Filtrar por tipo">
                            <option value="">Todos los tipos</option>
                            <option value="Fondo">Fondos</option>
                            <option value="Salvapantallas">Salvapantallas</option>
                        </select>
                    </div>
                <?php endif; ?>
                <?php if (empty($customMediaList)): ?>
                    <div class="border rounded-3 p-3 text-center small text-muted">
                        <?php if ($isGlobalParams): ?>
                            Ninguna iglesia o cuenta ha subido archivos propios todavía.
                        <?php elseif ($isSuperPersonalScope): ?>
                            No hay archivos propios subidos en espacios personales.
                        <?php else: ?>
                            Esta iglesia no tiene archivos propios subidos todavía.
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="hm-media-grid hm-media-grid-compact" id="superCustomMediaGrid">
                        <?php foreach ($customMediaList as $mItem): ?>
                            <?php $scopeLabel = $formatScopeLabel((string) $mItem['scope_key']); ?>
                            <div class="hm-media-card hm-media-card-static super-custom-media-card"
                                 data-scope-key="<?= htmlspecialchars((string) $mItem['scope_key'], ENT_QUOTES, 'UTF-8') ?>"
                                 data-category="<?= htmlspecialchars((string) $mItem['category_label'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="hm-media-thumb <?= $mItem['type'] === 'video' ? 'hm-media-thumb-video' : '' ?>">
                                    <?php if ($mItem['type'] === 'video'): ?>
                                        <i class="bi bi-play-circle-fill"></i>
                                        <span style="font-size: 0.65rem; opacity: 0.85;">Video</span>
                                    <?php else: ?>
                                        <img src="<?= htmlspecialchars($mItem['url'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($mItem['file'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                    <?php endif; ?>
                                    <span class="hm-media-badges">
                                        <span class="hm-media-badge"><?= htmlspecialchars($mItem['ext'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="hm-media-badge hm-media-badge-custom"><?= htmlspecialchars($mItem['category_label'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                </div>
                                <div class="hm-media-card-footer">
                                    <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                        <div class="hm-media-card-title" title="<?= htmlspecialchars($mItem['file'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($mItem['file'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="hm-media-card-meta" title="<?= htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8') ?> · <?= (int) $mItem['size_kb'] ?> KB">
                                            <?= htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8') ?> · <?= (int) $mItem['size_kb'] ?> KB
                                        </div>
                                    </div>
                                    <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/media/delete-any', ENT_QUOTES, 'UTF-8') ?>"
                                          method="POST"
                                          class="flex-shrink-0"
                                          data-confirm="¿Eliminar '<?= htmlspecialchars($mItem['file'], ENT_QUOTES, 'UTF-8') ?>'?"
                                          data-confirm-title="Eliminar archivo subido"
                                          data-confirm-ok="Eliminar"
                                          data-confirm-variant="danger">
                                        <?= \App\Core\Csrf::field() ?>
                                        <input type="hidden" name="rel_path" value="<?= htmlspecialchars($mItem['rel_path'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm hm-media-delete-btn" title="Eliminar archivo">
                                            <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="superCustomMediaEmpty" class="border rounded-3 p-3 text-center small text-muted d-none">
                        No hay archivos que coincidan con el filtro seleccionado.
                    </div>
                <?php endif; ?>
                <?php if (!$isGlobalParams): ?>
                    <div class="form-text mt-2 mb-0">
                        Para subir o eliminar archivos por defecto o ver los de todas las iglesias, cambia a <strong>Vista Global</strong>.
                    </div>
                <?php endif; ?>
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
                            <tr>
                                <td class="fw-semibold">
                                    <?= htmlspecialchars((string) $ch['nombre'], ENT_QUOTES, 'UTF-8') ?>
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
                                                title="Editar iglesia"
                                                aria-label="Editar iglesia">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <?php if (count($churches) > 1): ?>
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
            <?php if (empty($isSuperAdmin)): ?>
                <a href="<?= htmlspecialchars($baseUrl . '/biblia', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Abrir Visor de Biblia
                </a>
            <?php endif; ?>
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
            <?php if ($isSuperPersonalScope): ?>
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                    <i class="bi bi-person-fill me-1"></i>Espacios Personales
                </span>
            <?php endif; ?>
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($isGlobalParams): ?>
                <div class="input-group input-group-sm" style="width: auto;">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-building"></i></span>
                    <select id="usersChurchFilter" class="form-select form-select-sm" style="min-width: 190px;" aria-label="Filtrar usuarios por iglesia">
                        <option value="">Todas las iglesias</option>
                        <option value="global">Super Administrador (Global)</option>
                        <option value="personal">Espacio Personal</option>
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
                    <th><?= $isGlobalParams ? 'Perfiles' : 'Rol' ?></th>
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
                        $hasPersonal  = (int) ($u['has_personal_profile'] ?? 0) === 1;
                        ?>
                        <tr class="settings-user-row"
                            data-church-ids="<?= htmlspecialchars($churchIdsCsv, ENT_QUOTES, 'UTF-8') ?>"
                            data-has-global="<?= $hasGlobal ? '1' : '0' ?>"
                            data-has-personal="<?= $hasPersonal ? '1' : '0' ?>"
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
    const activoEl = document.getElementById('church_activo');
    const titleEl  = document.getElementById('churchModalLabel');
    const btnNew   = document.getElementById('btnNewChurch');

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
            if (titleEl) titleEl.innerHTML = '<i class="bi bi-building-add me-2 text-primary"></i>Nueva Iglesia';
        });
    }

    document.querySelectorAll('.btn-edit-church').forEach(btn => {
        btn.addEventListener('click', () => {
            if (idEl) idEl.value = btn.dataset.id || '';
            if (nombreEl) nombreEl.value = btn.dataset.nombre || '';
            if (dirEl) dirEl.value = btn.dataset.direccion || '';
            if (pastorEl) pastorEl.value = btn.dataset.pastor || '';
            if (obsEl) obsEl.value = btn.dataset.obs || '';
            if (activoEl) {
                activoEl.checked = (btn.dataset.activo || '1') === '1';
                activoEl.disabled = false;
            }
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
            const titleHtml = (item.url && !IS_SUPER_ADMIN)
                ? `<a href="${escapeHtml(BASE_URL + item.url)}" class="text-decoration-none fw-semibold">${escapeHtml(item.label)}</a>`
                : `<span class="fw-semibold">${escapeHtml(item.label)}</span>`;
            const dateMain = item.date_exact || item.date_raw || 'Sin fecha';
            const dateSub  = item.date_relative ? ` · ${item.date_relative}` : '';
            let scopeBadge = '';
            if (IS_SUPER_ADMIN && item.scope_label) {
                if (item.is_global) {
                    scopeBadge = `<span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-globe2 me-1"></i>${escapeHtml(item.scope_label)}</span>`;
                } else if (item.scope_label === 'Personal') {
                    scopeBadge = `<span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-person-fill me-1"></i>${escapeHtml(item.scope_label)}</span>`;
                } else {
                    scopeBadge = `<span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle"><i class="bi bi-building me-1"></i>${escapeHtml(item.scope_label)}</span>`;
                }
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
            const churchIds   = (row.dataset.churchIds || '').split(',').map(s => s.trim()).filter(Boolean);
            const hasGlobal   = row.dataset.hasGlobal === '1';
            const hasPersonal = row.dataset.hasPersonal === '1';
            const hasProfile  = row.dataset.hasProfiles === '1';

            let show = true;
            if (val === 'global') {
                show = hasGlobal;
            } else if (val === 'personal') {
                show = hasPersonal;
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

(() => {
    const scopeFilter = document.getElementById('superMediaScopeFilter');
    const catFilter   = document.getElementById('superMediaCategoryFilter');
    const grid        = document.getElementById('superCustomMediaGrid');
    if (!grid || (!scopeFilter && !catFilter)) return;
    const countEl = document.getElementById('superCustomMediaCount');
    const emptyEl = document.getElementById('superCustomMediaEmpty');
    const cards   = Array.from(grid.querySelectorAll('.super-custom-media-card'));

    function applyMediaFilter() {
        const scopeVal = scopeFilter ? scopeFilter.value : '';
        const catVal   = catFilter ? catFilter.value : '';
        let visible = 0;
        cards.forEach((card) => {
            const matchScope = !scopeVal || (card.dataset.scopeKey || '') === scopeVal;
            const matchCat   = !catVal || (card.dataset.category || '') === catVal;
            const show = matchScope && matchCat;
            card.classList.toggle('d-none', !show);
            if (show) visible++;
        });
        if (countEl) countEl.textContent = String(visible);
        if (emptyEl) emptyEl.classList.toggle('d-none', visible > 0);
        grid.classList.toggle('d-none', visible === 0);
    }

    scopeFilter?.addEventListener('change', applyMediaFilter);
    catFilter?.addEventListener('change', applyMediaFilter);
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

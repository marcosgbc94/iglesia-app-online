<?php
$scriptDir            = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl              = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isSuperPersonalScope = !empty($isSuperPersonalScope);
$selectedParamScope   = (string) ($selectedParamScope ?? 'church');
$isGlobalParams       = !empty($isSuperAdmin) && empty($activeChurchId) && !$isSuperPersonalScope;
$visibleParameters    = array_values(array_filter($parameters ?? [], static function (array $p) use ($isSuperAdmin): bool {
    if (!empty($isSuperAdmin)) {
        return true;
    }
    return !in_array((string) ($p['clave'] ?? ''), \App\Repositories\ParameterRepository::SUPER_ADMIN_ONLY_KEYS, true);
}));
$paramScopePersonal = $isSuperPersonalScope || ($isGlobalParams && $selectedParamScope === 'personal');
$paramScopeChurchId = $paramScopePersonal ? null : ($isGlobalParams ? (int) ($selectedParamChurchId ?? 0) : (int) ($activeChurchId ?? 0));
if ($paramScopeChurchId !== null && $paramScopeChurchId <= 0) {
    $paramScopeChurchId = null;
}
$cfgMaxImgMb    = (int) round(\App\Services\ProjectorMediaService::getMaxImageBytes($paramScopeChurchId, $paramScopePersonal) / (1024 * 1024));
$cfgMaxVidMb    = (int) round(\App\Services\ProjectorMediaService::getMaxVideoBytes($paramScopeChurchId, $paramScopePersonal) / (1024 * 1024));
$globalMaxImgMb = (int) round(\App\Services\ProjectorMediaService::getMaxImageBytes(null, false) / (1024 * 1024));
$globalMaxVidMb = (int) round(\App\Services\ProjectorMediaService::getMaxVideoBytes(null, false) / (1024 * 1024));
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

<?php
$hasAudioTab = (!isset($audioSystemEnabled) || !empty($audioSystemEnabled)) || !empty($isSuperAdmin);
$settingsTabs = [
    [
        'id'    => 'parametros',
        'label' => 'Parámetros',
        'icon'  => 'bi-sliders',
        'count' => count($visibleParameters),
    ],
];
if (!empty($isSuperAdmin)) {
    $settingsTabs[] = [
        'id'    => 'medios',
        'label' => 'Fondos y Respaldo',
        'icon'  => 'bi-film',
        'count' => null,
    ];
}
if (!empty($isSuperAdmin) && is_array($hostingStatus ?? null)) {
    $settingsTabs[] = [
        'id'    => 'hosting',
        'label' => 'Hosting',
        'icon'  => 'bi-hdd-stack',
        'count' => null,
    ];
}
if (!empty($isSuperAdmin) && !empty($keyboardShortcutGroups)) {
    $settingsTabs[] = [
        'id'    => 'teclado',
        'label' => 'Teclado',
        'icon'  => 'bi-keyboard',
        'count' => null,
    ];
}
if (!empty($isSuperAdmin)) {
    $settingsTabs[] = [
        'id'    => 'biblias',
        'label' => 'Biblias',
        'icon'  => 'bi-book',
        'count' => is_array($adminBibles ?? null) ? count($adminBibles) : 0,
    ];
}
$settingsTabs[] = [
    'id'    => 'iglesias',
    'label' => !empty($isSuperAdmin) ? 'Iglesias' : 'Iglesia',
    'icon'  => 'bi-buildings',
    'count' => !empty($isSuperAdmin) ? count($churches ?? []) : null,
];
if ($hasAudioTab) {
    $settingsTabs[] = [
        'id'    => 'audios',
        'label' => 'Audios',
        'icon'  => 'bi-volume-up',
        'count' => is_array($audioSongs ?? null) ? count($audioSongs) : 0,
    ];
}
$settingsTabs[] = [
    'id'    => 'usuarios',
    'label' => 'Usuarios',
    'icon'  => 'bi-people',
    'count' => count($users ?? []),
];
?>

<div class="hm-settings-tabs-wrap mb-3" id="hmSettingsTabsWrap">
    <ul class="nav hm-settings-tabs" id="hmSettingsTabsNav" role="tablist">
        <?php foreach ($settingsTabs as $tIdx => $tabItem): ?>
            <li class="nav-item" role="presentation">
                <button type="button"
                        class="nav-link hm-settings-tab-btn<?= $tIdx === 0 ? ' active' : '' ?>"
                        id="hmSettingsTabBtn_<?= htmlspecialchars($tabItem['id'], ENT_QUOTES, 'UTF-8') ?>"
                        data-settings-tab="<?= htmlspecialchars($tabItem['id'], ENT_QUOTES, 'UTF-8') ?>"
                        role="tab"
                        aria-controls="hmSettingsPane_<?= htmlspecialchars($tabItem['id'], ENT_QUOTES, 'UTF-8') ?>"
                        aria-selected="<?= $tIdx === 0 ? 'true' : 'false' ?>">
                    <i class="bi <?= htmlspecialchars($tabItem['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                    <span><?= htmlspecialchars($tabItem['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if ($tabItem['count'] !== null): ?>
                        <span class="badge hm-badge-count"><?= (int) $tabItem['count'] ?></span>
                    <?php endif; ?>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="dropdown hm-settings-tabs-dropdown" id="hmSettingsTabsDropdown">
        <button type="button"
                class="btn hm-settings-dropdown-toggle dropdown-toggle w-100 d-flex align-items-center justify-content-between"
                id="hmSettingsDropdownBtn"
                data-bs-toggle="dropdown"
                aria-expanded="false">
            <span class="d-inline-flex align-items-center gap-2 text-truncate" id="hmSettingsDropdownLabel">
                <i class="bi <?= htmlspecialchars($settingsTabs[0]['icon'], ENT_QUOTES, 'UTF-8') ?> text-primary"></i>
                <span class="fw-semibold"><?= htmlspecialchars($settingsTabs[0]['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($settingsTabs[0]['count'] !== null): ?>
                    <span class="badge hm-badge-count"><?= (int) $settingsTabs[0]['count'] ?></span>
                <?php endif; ?>
            </span>
        </button>
        <ul class="dropdown-menu w-100 shadow-sm" aria-labelledby="hmSettingsDropdownBtn">
            <?php foreach ($settingsTabs as $tIdx => $tabItem): ?>
                <li>
                    <button type="button"
                            class="dropdown-item d-flex align-items-center justify-content-between gap-2 hm-settings-dropdown-item<?= $tIdx === 0 ? ' active' : '' ?>"
                            data-settings-tab="<?= htmlspecialchars($tabItem['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="d-inline-flex align-items-center gap-2 text-truncate">
                            <i class="bi <?= htmlspecialchars($tabItem['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                            <span><?= htmlspecialchars($tabItem['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </span>
                        <span class="d-inline-flex align-items-center gap-2">
                            <?php if ($tabItem['count'] !== null): ?>
                                <span class="badge hm-badge-count"><?= (int) $tabItem['count'] ?></span>
                            <?php endif; ?>
                            <i class="bi bi-check2 hm-settings-check<?= $tIdx === 0 ? '' : ' invisible' ?>"></i>
                        </span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="tab-content hm-settings-tab-content" id="hmSettingsTabContent">

<!-- Tab: Parámetros del sistema -->
<div class="tab-pane fade show active" id="hmSettingsPane_parametros" role="tabpanel" data-settings-pane="parametros">
        <div class="card">
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="d-inline-flex align-items-center gap-2">
                    <span><i class="bi bi-sliders me-2 text-primary"></i>Parámetros del Sistema</span>
                    <span class="badge hm-badge-count"><?= count($visibleParameters) ?></span>
                    <?php if ($isSuperPersonalScope): ?>
                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                            <i class="bi bi-person-fill me-1"></i>Espacios Personales
                        </span>
                    <?php endif; ?>
                </span>
                <?php if ($isGlobalParams): ?>
                    <div class="hm-header-filters">
                        <form method="GET" action="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="m-0 hm-filter-church">
                            <?php if (!empty($_GET['audio_church_id'])): ?>
                                <input type="hidden" name="audio_church_id" value="<?= htmlspecialchars((string) $_GET['audio_church_id'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                            <div class="hm-church-select">
                                <i class="bi bi-buildings hm-church-select-icon" aria-hidden="true"></i>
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
                <?php if (empty($visibleParameters)): ?>
                    <div class="alert alert-warning py-2 small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        No se encontraron parámetros activos en la tabla <code>parametro</code>. Asegúrate de ejecutar el script SQL inicial.
                    </div>
                <?php else: ?>
                    <?php
                    $paramFriendlyNames = [
                        'PROYECTOR_BG_COLOR'         => 'Fondo del proyector',
                        'PROYECTOR_TEXT_COLOR'       => 'Color de letra',
                        'PROYECTOR_TEXT_TITLE_COLOR' => 'Color de títulos y secciones',
                        'PROYECTOR_FONT_SIZE'        => 'Tamaño de fuente',
                        'PROYECTOR_SALVAPANTALLAS'   => 'Salvapantallas',
                        'PROYECTOR_MOSTRAR_CREDITOS'  => 'Mostrar créditos y copyright en proyector',
                        'CCLI_NUMERO'                 => 'N.º de licencia CCLI de la iglesia',
                        'HIMNARIO_FONT_SIZE'          => 'Tamaño de fuente',
                        'HIMNARIO_MODO_DESBORDE'      => 'Estrofas largas (desborde)',
                        'HIMNARIO_AJUSTE_LINEA'       => 'Ajuste de línea por palabra',
                        'MAX_CARACTERES_LINEA'        => 'Máximo de caracteres por línea',
                        'BIBLIA_FONT_SIZE'            => 'Tamaño de fuente',
                        'BIBLIA_MODO_DESBORDE'        => 'Versículos largos (desborde)',
                        'BIBLIA_MAX_LECTURAS'         => 'Máximo de lecturas simultáneas',
                        'REGISTRO_PUBLICO_ACTIVO'     => 'Mostrar formulario de registro público',
                        'TRASPASO_CANCIONES_ACTIVO'   => 'Traspaso de canciones entre espacios',
                        'IGLESIA_MAX_ADMINISTRADORES' => 'Máximo de Administradores por iglesia',
                        'IGLESIA_MAX_EDITORES'        => 'Máximo de Editores por iglesia',
                        'IGLESIA_MAX_VISITANTES'      => 'Máximo de Visualizadores / Visitantes por iglesia',
                        'AUDIO_SISTEMA_ACTIVO'        => 'Sistema de audios de canciones',
                        'AUDIO_MAX_MB'                => 'Tamaño máximo por audio',
                        'AUDIO_CUOTA_MB'              => 'Cuota total de audios',
                        'AUDIO_CUOTA_ARCHIVOS'        => 'Máximo de archivos de audio',
                        'MEDIA_IMAGEN_MAX_MB'         => 'Tamaño máximo de imágenes',
                        'MEDIA_VIDEO_MAX_MB'          => 'Tamaño máximo de videos',
                        'HOSTING_CUOTA_MB'            => 'Capacidad total del hosting',
                    ];
                    $paramGroups = [
                        'proyector' => ['label' => 'Proyector y apariencia', 'icon' => 'bi-easel2', 'items' => []],
                        'himnario'  => ['label' => 'Himnario y formato', 'icon' => 'bi-music-note-list', 'items' => []],
                        'biblia'    => ['label' => 'Biblia', 'icon' => 'bi-book', 'items' => []],
                        'licencias' => ['label' => 'Licencias y derechos de autor', 'icon' => 'bi-shield-check', 'items' => []],
                        'accesos'   => ['label' => 'Accesos, traspaso y límites (Solo Super Admin)', 'icon' => 'bi-people', 'items' => []],
                        'archivos'  => ['label' => 'Archivos y cuotas (Solo Super Admin)', 'icon' => 'bi-hdd', 'items' => []],
                        'otros'     => ['label' => 'General', 'icon' => 'bi-gear', 'items' => []],
                    ];
                    $paramValuesByKey = [];
                    foreach ($visibleParameters as $paramItem) {
                        $k = (string) ($paramItem['clave'] ?? '');
                        $paramValuesByKey[$k] = (string) ($paramItem['valor'] ?? '');
                        if (in_array($k, ['REGISTRO_PUBLICO_ACTIVO', 'TRASPASO_CANCIONES_ACTIVO', 'IGLESIA_MAX_ADMINISTRADORES', 'IGLESIA_MAX_EDITORES', 'IGLESIA_MAX_VISITANTES'], true)) {
                            $paramGroups['accesos']['items'][] = $paramItem;
                        } elseif (in_array($k, \App\Repositories\ParameterRepository::SUPER_ADMIN_ONLY_KEYS, true)) {
                            $paramGroups['archivos']['items'][] = $paramItem;
                        } elseif (in_array($k, ['CCLI_NUMERO', 'PROYECTOR_MOSTRAR_CREDITOS'], true)) {
                            $paramGroups['licencias']['items'][] = $paramItem;
                        } elseif (str_starts_with($k, 'PROYECTOR_')) {
                            $paramGroups['proyector']['items'][] = $paramItem;
                        } elseif (str_starts_with($k, 'BIBLIA_')) {
                            $paramGroups['biblia']['items'][] = $paramItem;
                        } elseif (str_starts_with($k, 'HIMNARIO_') || $k === 'MAX_CARACTERES_LINEA') {
                            $paramGroups['himnario']['items'][] = $paramItem;
                        } else {
                            $paramGroups['otros']['items'][] = $paramItem;
                        }
                    }
                    $previewBg        = $paramValuesByKey['PROYECTOR_BG_COLOR'] ?? '#0f172a';
                    $previewText      = $paramValuesByKey['PROYECTOR_TEXT_COLOR'] ?? '#f8fafc';
                    $previewTitle     = $paramValuesByKey['PROYECTOR_TEXT_TITLE_COLOR'] ?? '#fbbf24';
                    $previewFontSize  = max(20, min(140, (int) ($paramValuesByKey['PROYECTOR_FONT_SIZE'] ?? 48)));
                    $previewScaledPx  = round(13 + (($previewFontSize - 20) / 120) * 11, 1);
                    ?>
                    <?php foreach ($paramGroups as $groupKey => $group): ?>
                        <?php if (empty($group['items'])) continue; ?>
                        <div class="hm-param-group">
                            <div class="hm-param-group-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span class="hm-param-group-icon">
                                        <i class="bi <?= htmlspecialchars($group['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                                    </span>
                                    <span><?= htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <?php if ($groupKey === 'licencias'): ?>
                                    <?php
                                    $ccliExportUrl = $baseUrl . '/estadisticas/reporte-ccli';
                                    if ($isGlobalParams) {
                                        $ccliExportUrl .= '?param_church_id=' . ($selectedParamScope === 'personal' ? 'personal' : (int) ($selectedParamChurchId ?? 0));
                                    }
                                    ?>
                                    <a href="<?= htmlspecialchars($ccliExportUrl, ENT_QUOTES, 'UTF-8') ?>"
                                       class="btn btn-outline-primary btn-sm text-nowrap py-0 px-2"
                                       style="font-size: 0.78rem;"
                                       data-bs-toggle="tooltip"
                                       data-bs-placement="top"
                                       data-bs-title="Exportar listado de canciones con créditos, dominio público, N.º CCLI y vistas en CSV">
                                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exportar reporte CCLI (CSV)
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="hm-param-panel">
                                <?php if ($groupKey === 'proyector'): ?>
                                    <div class="hm-param-stage-preview"
                                         id="hmParamStagePreview"
                                         style="background-color: <?= htmlspecialchars($previewBg, ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($previewText, ENT_QUOTES, 'UTF-8') ?>;">
                                        <span class="hm-param-stage-badge">Vista previa</span>
                                        <div class="hm-param-stage-title" id="hmParamStageTitle" style="color: <?= htmlspecialchars($previewTitle, ENT_QUOTES, 'UTF-8') ?>;">CORO</div>
                                        <div class="hm-param-stage-lyrics" id="hmParamStageLyrics" style="font-size: <?= $previewScaledPx ?>px;">Alabad al Señor porque Él es bueno</div>
                                    </div>
                                <?php endif; ?>
                                <?php foreach ($group['items'] as $param): ?>
                                    <?php
                                    $clave          = (string) $param['clave'];
                                    $valor          = (string) $param['valor'];
                                    $friendlyTitle  = $paramFriendlyNames[$clave] ?? ucfirst(strtolower(str_replace('_', ' ', $clave)));
                                    $isColor       = str_contains($clave, 'COLOR');
                                    $numericMeta   = match ($clave) {
                                        'HIMNARIO_FONT_SIZE', 'PROYECTOR_FONT_SIZE', 'BIBLIA_FONT_SIZE' => ['min' => 20, 'max' => 140, 'unit' => 'px'],
                                        'BIBLIA_MAX_LECTURAS'  => ['min' => 1, 'max' => 50, 'unit' => ''],
                                        'MAX_CARACTERES_LINEA' => ['min' => 0, 'max' => 200, 'unit' => 'car.'],
                                        'AUDIO_MAX_MB'         => ['min' => 1, 'max' => 100, 'unit' => 'MB'],
                                        'AUDIO_CUOTA_MB'       => ['min' => 5, 'max' => 5000, 'unit' => 'MB'],
                                        'AUDIO_CUOTA_ARCHIVOS' => ['min' => 1, 'max' => 1000, 'unit' => 'arch.'],
                                        'IGLESIA_MAX_ADMINISTRADORES', 'IGLESIA_MAX_EDITORES', 'IGLESIA_MAX_VISITANTES' => ['min' => 0, 'max' => 500, 'unit' => 'usr.'],
                                        'MEDIA_IMAGEN_MAX_MB'  => ['min' => 1, 'max' => 50, 'unit' => 'MB'],
                                        'MEDIA_VIDEO_MAX_MB'   => ['min' => 1, 'max' => 200, 'unit' => 'MB'],
                                        'HOSTING_CUOTA_MB'     => ['min' => 0, 'max' => 10485760, 'unit' => 'MB'],
                                        default                => null,
                                    };
                                    $isNumeric       = $numericMeta !== null;
                                    $isScreensaver   = $clave === 'PROYECTOR_SALVAPANTALLAS';
                                    $isBooleanToggle = in_array($clave, ['AUDIO_SISTEMA_ACTIVO', 'PROYECTOR_MOSTRAR_CREDITOS', 'REGISTRO_PUBLICO_ACTIVO', 'TRASPASO_CANCIONES_ACTIVO', 'HIMNARIO_AJUSTE_LINEA'], true);
                                    $enumOptions     = match ($clave) {
                                        'HIMNARIO_MODO_DESBORDE' => [
                                            'ajustar' => 'Autoajustar letra (1 diapositiva)',
                                            'paginar' => 'Dividir en diapositivas',
                                            'scroll'  => 'Scroll sincronizado',
                                        ],
                                        'BIBLIA_MODO_DESBORDE' => [
                                            'paginar' => 'Dividir en diapositivas',
                                            'scroll'  => 'Scroll sincronizado',
                                        ],
                                        default => null,
                                    };
                                    $isOptionalCcli  = $clave === 'CCLI_NUMERO';
                                    $unitSuffix      = $numericMeta['unit'] ?? '';
                                    ?>
                                    <div class="hm-param-row" id="hmParamRow_<?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>">
                                        <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/update/' . $param['id'], ENT_QUOTES, 'UTF-8') ?>"
                                              method="POST"
                                              class="hm-param-form"
                                              data-param-key="<?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>"
                                              data-initial-value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>"
                                              data-confirm="¿Guardar el nuevo valor para este parámetro?"
                                              data-confirm-title="Guardar parámetro"
                                              data-confirm-ok="Guardar"
                                              data-confirm-variant="primary">
                                            <?= \App\Core\Csrf::field() ?>
                                            <?php if ($isGlobalParams): ?>
                                                <input type="hidden" name="param_church_id" value="<?= $selectedParamScope === 'personal' ? 'personal' : (int) ($selectedParamChurchId ?? 0) ?>">
                                            <?php endif; ?>
                                            <div class="hm-param-row-main">
                                                <div class="hm-param-info">
                                                    <div class="hm-param-label" title="Clave: <?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($friendlyTitle, ENT_QUOTES, 'UTF-8') ?></div>
                                                    <?php if (!empty($param['descripcion'])): ?>
                                                        <div class="hm-param-desc"><?= htmlspecialchars($param['descripcion'], ENT_QUOTES, 'UTF-8') ?></div>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="hm-param-controls">
                                                    <?php if ($isColor): ?>
                                                        <div class="hm-param-color-group">
                                                            <input type="color"
                                                                   class="form-control form-control-color param-color-picker"
                                                                   value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>"
                                                                   aria-label="Selector de color para <?= htmlspecialchars($friendlyTitle, ENT_QUOTES, 'UTF-8') ?>">
                                                            <input type="text"
                                                                   name="valor"
                                                                   class="form-control form-control-sm font-monospace param-color-text hm-param-value-input"
                                                                   maxlength="7"
                                                                   pattern="^#[0-9a-fA-F]{6}$"
                                                                   required
                                                                   value="<?= htmlspecialchars(strtoupper($valor), ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>
                                                    <?php elseif ($isNumeric): ?>
                                                        <div class="hm-param-num-group">
                                                            <input type="number"
                                                                   name="valor"
                                                                   class="form-control form-control-sm text-end hm-param-value-input"
                                                                   min="<?= (int) $numericMeta['min'] ?>"
                                                                   max="<?= (int) $numericMeta['max'] ?>"
                                                                   step="1"
                                                                   required
                                                                   value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
                                                            <?php if ($unitSuffix !== ''): ?>
                                                                <span class="hm-param-num-unit"><?= $unitSuffix ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php elseif ($enumOptions !== null): ?>
                                                        <select name="valor" class="form-select form-select-sm hm-param-select hm-param-value-input" required>
                                                            <?php foreach ($enumOptions as $optVal => $optLabel): ?>
                                                                <option value="<?= htmlspecialchars($optVal, ENT_QUOTES, 'UTF-8') ?>" <?= strtolower($valor) === $optVal ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars($optLabel, ENT_QUOTES, 'UTF-8') ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php elseif ($isBooleanToggle): ?>
                                                        <select name="valor" class="form-select form-select-sm hm-param-select hm-param-value-input" required>
                                                            <option value="1" <?= $valor === '1' ? 'selected' : '' ?>>Activado</option>
                                                            <option value="0" <?= $valor === '0' ? 'selected' : '' ?>>Desactivado</option>
                                                        </select>
                                                    <?php elseif ($isScreensaver && !empty($screensaverOptions)): ?>
                                                        <?php $knownValues = array_column($screensaverOptions, 'value'); ?>
                                                        <select name="valor" class="form-select form-select-sm hm-param-select hm-param-value-input" required>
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
                                                    <?php elseif ($isOptionalCcli): ?>
                                                        <input type="text"
                                                               name="valor"
                                                               class="form-control form-control-sm hm-param-text hm-param-value-input"
                                                               maxlength="32"
                                                               placeholder="Ej: 123456"
                                                               value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php else: ?>
                                                        <input type="text"
                                                               name="valor"
                                                               class="form-control form-control-sm hm-param-text hm-param-value-input"
                                                               maxlength="255"
                                                               required
                                                               value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php endif; ?>

                                                    <div class="hm-param-actions">
                                                        <button type="submit" class="hm-param-save-btn" title="Guardar cambio">
                                                            <i class="bi bi-check-lg"></i>
                                                            <span>Guardar</span>
                                                        </button>
                                                        <?php if ($isGlobalParams): ?>
                                                            <button type="submit"
                                                                    name="apply_all"
                                                                    value="1"
                                                                    class="hm-param-all-btn"
                                                                    title="Aplicar a todas las iglesias y al Espacio Personal"
                                                                    aria-label="Aplicar a todas las iglesias y al Espacio Personal"
                                                                    data-confirm="¿Aplicar este valor de '<?= htmlspecialchars($friendlyTitle, ENT_QUOTES, 'UTF-8') ?>' a TODAS las iglesias registradas y al Espacio Personal?"
                                                                    data-confirm-title="Guardar para todos (iglesias y personal)"
                                                                    data-confirm-ok="Aplicar a todos"
                                                                    data-confirm-variant="warning">
                                                                <i class="bi bi-globe2"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                        <?php if ($isScreensaver): ?>
                                            <?php $currentAsset = \App\Services\ProjectorMediaService::resolveScreensaverAsset($valor, $baseUrl); ?>
                                            <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/upload-salvapantallas', ENT_QUOTES, 'UTF-8') ?>"
                                                  method="POST"
                                                  enctype="multipart/form-data"
                                                  class="hm-param-upload-row">
                                                <?= \App\Core\Csrf::field() ?>
                                                <?php if ($isGlobalParams): ?>
                                                    <input type="hidden" name="param_church_id" value="<?= $selectedParamScope === 'personal' ? 'personal' : (int) ($selectedParamChurchId ?? 0) ?>">
                                                <?php endif; ?>
                                                <div class="d-flex align-items-center gap-2 min-w-0">
                                                    <?php if ($currentAsset['url'] !== '' && $currentAsset['type'] === 'image'): ?>
                                                        <img src="<?= htmlspecialchars($currentAsset['url'], ENT_QUOTES, 'UTF-8') ?>" alt="Salvapantallas actual" class="hm-param-upload-thumb flex-shrink-0">
                                                    <?php elseif ($currentAsset['url'] !== '' && $currentAsset['type'] === 'video'): ?>
                                                        <span class="hm-param-upload-thumb hm-param-upload-thumb-video flex-shrink-0">
                                                            <i class="bi bi-play-btn-fill"></i>
                                                        </span>
                                                    <?php endif; ?>
                                                    <div class="hm-param-upload-hint">
                                                        Subir nuevo archivo · Foto máx. <?= $cfgMaxImgMb ?> MB o video máx. <?= $cfgMaxVidMb ?> MB
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                    <input type="file" name="screensaver_file" class="form-control form-control-sm hm-param-file-input"
                                                           accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" required>
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm text-nowrap">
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
    <!-- Tab: Fondos y Respaldo SQL (solo Super Administrador) -->
    <div class="tab-pane fade" id="hmSettingsPane_medios" role="tabpanel" data-settings-pane="medios">
    <?php
    $defaultSqlExportScope = 'all';
    if ($isSuperPersonalScope) {
        $defaultSqlExportScope = 'personal';
    } elseif (!empty($activeChurchId)) {
        $defaultSqlExportScope = (string) (int) $activeChurchId;
    }
    $isDefaultPartialSqlScope = $defaultSqlExportScope !== 'all';
    ?>
    <div class="row g-4">
    <div class="col-lg-5">
        <form action="<?= htmlspecialchars($baseUrl . '/backup/download', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="card" id="sqlExportForm">
            <?= \App\Core\Csrf::field() ?>
            <div class="card-header fw-semibold">
                <i class="bi bi-filetype-sql me-2 text-success"></i>Exportar Respaldo (.SQL)
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Descarga una copia limpia en formato SQL compatible con MySQL/MariaDB.
                </p>

                <div class="mb-3">
                    <label for="sqlExportScope" class="form-label small fw-semibold mb-1">
                        Alcance del respaldo
                    </label>
                    <div class="hm-church-select w-100">
                        <i class="bi bi-buildings hm-church-select-icon" aria-hidden="true"></i>
                        <select id="sqlExportScope" name="export_scope" class="form-select form-select-sm">
                            <option value="all" <?= $defaultSqlExportScope === 'all' ? 'selected' : '' ?>>
                                Todas las iglesias y espacios (Global)
                            </option>
                            <option value="personal" <?= $defaultSqlExportScope === 'personal' ? 'selected' : '' ?>>
                                Espacios personales (sin iglesia)
                            </option>
                            <?php if (!empty($churches)): ?>
                                <optgroup label="Por iglesia">
                                    <?php foreach ($churches as $chOpt): ?>
                                        <?php
                                        $chOptId       = (int) ($chOpt['id'] ?? 0);
                                        $chOptInactive = (int) ($chOpt['activo'] ?? 1) === 0;
                                        $chOptFocused  = (int) ($activeChurchId ?? 0) === $chOptId && !$isSuperPersonalScope;
                                        ?>
                                        <option value="<?= $chOptId ?>" <?= $defaultSqlExportScope === (string) $chOptId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) ($chOpt['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?><?= $chOptInactive ? ' (Inactiva)' : '' ?><?= $chOptFocused ? ' · En foco' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold d-block mb-1">
                        Modo de exportación
                    </label>
                    <div class="btn-group btn-group-sm w-100" role="group" aria-label="Modo de exportación SQL">
                        <input type="radio"
                               class="btn-check"
                               name="export_mode"
                               id="sqlModeFull"
                               value="full"
                               autocomplete="off"
                               <?= !$isDefaultPartialSqlScope ? 'checked' : 'disabled' ?>>
                        <label class="btn btn-outline-secondary" for="sqlModeFull">
                            <i class="bi bi-layers me-1"></i>Estructura y datos
                        </label>

                        <input type="radio"
                               class="btn-check"
                               name="export_mode"
                               id="sqlModeDataOnly"
                               value="data_only"
                               autocomplete="off"
                               <?= $isDefaultPartialSqlScope ? 'checked' : '' ?>>
                        <label class="btn btn-outline-secondary" for="sqlModeDataOnly">
                            <i class="bi bi-table me-1"></i>Solo datos
                        </label>
                    </div>
                    <div class="form-text mt-1 mb-0" id="sqlExportModeHint">
                        <?php if ($isDefaultPartialSqlScope): ?>
                            Los respaldos filtrados exportan únicamente datos (<code>INSERT IGNORE</code>) sin <code>DROP/CREATE TABLE</code>.
                        <?php else: ?>
                            Incluye <code>DROP TABLE</code>, <code>CREATE TABLE</code> e <code>INSERT INTO</code> de toda la base de datos.
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-check form-switch mb-0 pt-2 border-top">
                    <input class="form-check-input" type="checkbox" id="include_users" name="include_users" value="1">
                    <label class="form-check-label small fw-semibold" for="include_users">
                        Incluir Usuarios, Roles y Favoritos
                    </label>
                    <div class="form-text">
                        Si lo dejas desmarcado, se respaldarán solo canciones, autores, etiquetas, tonos, tipos, parámetros y mixes.
                    </div>
                </div>
            </div>
            <div class="card-footer d-grid d-sm-flex justify-content-sm-end">
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-download me-1"></i>Descargar Respaldo (.sql)
                </button>
            </div>
        </form>
    </div>
    <div class="col-lg-7">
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
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="d-inline-flex align-items-center gap-2">
                    <span><i class="bi bi-film me-2 text-primary"></i>Fondos y Salvapantallas</span>
                    <span class="badge hm-badge-count"><?= $isGlobalParams ? (count($globalMediaList) + count($customMediaList)) : count($customMediaList) ?></span>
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
                        <div class="form-text mt-1 mb-0" style="font-size: 0.74rem;">Puedes subir varios a la vez · Fotos máx. <?= $globalMaxImgMb ?> MB, videos MP4/WEBM máx. <?= $globalMaxVidMb ?> MB.</div>
                    </form>

                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="small fw-semibold text-muted">Por defecto</span>
                        <span class="badge hm-badge-count"><?= count($globalMediaList) ?></span>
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

                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="small fw-semibold text-muted">
                        <?php if ($isGlobalParams): ?>
                            Subidos por iglesias y cuentas
                        <?php elseif ($isSuperPersonalScope): ?>
                            Subidos en espacios personales
                        <?php else: ?>
                            Subidos por esta iglesia
                        <?php endif; ?>
                    </span>
                    <span class="badge hm-badge-count" id="superCustomMediaCount"><?= count($customMediaList) ?></span>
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
    </div>
    </div>
    <?php endif; ?>

<!-- Tab: Estado del Hosting y Almacenamiento (solo Super Administrador) -->
<?php if (!empty($isSuperAdmin) && is_array($hostingStatus ?? null)): ?>
    <div class="tab-pane fade" id="hmSettingsPane_hosting" role="tabpanel" data-settings-pane="hosting">
    <?php
    $hsQuota      = $hostingStatus['quota'] ?? [];
    $hsQuotaSrc   = (string) ($hsQuota['source'] ?? 'unavailable');
    $hsQuotaPct   = $hsQuota['percent'] ?? null;
    $hsOverQuota  = !empty($hsQuota['over_quota']);
    $hsQuotaBar   = $hsOverQuota || ($hsQuotaPct !== null && $hsQuotaPct >= 90)
        ? 'bg-danger'
        : (($hsQuotaPct !== null && $hsQuotaPct >= 70) ? 'bg-warning' : 'bg-primary');
    $hsServerDisk = $hostingStatus['server_disk'] ?? [];
    $hsDb         = $hostingStatus['database'] ?? [];
    $hsPhp        = $hostingStatus['php'] ?? [];
    $hsBreakdown  = is_array($hostingStatus['breakdown'] ?? null) ? $hostingStatus['breakdown'] : [];
    $hsFootprint  = (int) ($hostingStatus['footprint_bytes'] ?? 0);
    $hsAppBytes   = (int) ($hostingStatus['app_total_bytes'] ?? 0);
    $hsAppFiles   = (int) ($hostingStatus['app_total_files'] ?? 0);
    ?>
    <div class="card" id="hmHostingStatusCard">
        <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="d-inline-flex flex-wrap align-items-center gap-2">
                <span><i class="bi bi-hdd-stack me-2 text-primary"></i>Estado del Hosting y Almacenamiento</span>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">
                    <i class="bi bi-globe2 me-1"></i>Global · Solo Super Admin
                </span>
                <?php if ($hsQuotaSrc === 'parameter'): ?>
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle fw-normal">
                        <i class="bi bi-sliders me-1"></i>Cuota manual (parámetro)
                    </span>
                <?php elseif ($hsQuotaSrc === 'server'): ?>
                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                        <i class="bi bi-cpu me-1"></i>Detectado del servidor
                    </span>
                <?php else: ?>
                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-normal">
                        <i class="bi bi-exclamation-circle me-1"></i>Cuota no detectada
                    </span>
                <?php endif; ?>
            </span>
            <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#hmHostingQuotaModal" title="Configurar capacidad total del hosting (HOSTING_CUOTA_MB)">
                <i class="bi bi-sliders me-1"></i>Ajustar cuota
            </button>
        </div>
        <div class="card-body">
            <!-- Resumen de cuota / capacidad -->
            <div class="p-3 rounded-3 border bg-body-tertiary mb-4">
                <?php if ($hsQuotaSrc === 'parameter' || $hsQuotaSrc === 'server'): ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
                        <div>
                            <div class="small fw-semibold">
                                <?php if ($hsQuotaSrc === 'parameter'): ?>
                                    Uso de la aplicación (archivos + BD) sobre tu plan de hosting
                                <?php else: ?>
                                    Uso total del disco reportado por el servidor
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted">
                                <?php if ($hsQuotaSrc === 'parameter'): ?>
                                    Capacidad configurada en <code>HOSTING_CUOTA_MB</code>: <strong><?= number_format((int) ($hsQuota['configured_mb'] ?? 0)) ?> MB</strong>
                                    (<?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((float) ($hsQuota['total_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?>).
                                    <?php if (!empty($hsServerDisk['available'])): ?>
                                        Partición del servidor: <?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((float) $hsServerDisk['used_bytes']), ENT_QUOTES, 'UTF-8') ?>
                                        / <?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((float) $hsServerDisk['total_bytes']), ENT_QUOTES, 'UTF-8') ?>.
                                    <?php endif; ?>
                                <?php else: ?>
                                    Esta aplicación ocupa <strong><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes($hsFootprint), ENT_QUOTES, 'UTF-8') ?></strong> (archivos + BD).
                                    Si tu hosting compartido muestra el disco completo del nodo en vez de tu plan, define tu cuota real en <code>HOSTING_CUOTA_MB</code>.
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-sm-end text-nowrap">
                            <span class="fw-bold fs-6">
                                <?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((float) ($hsQuota['used_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-muted small">
                                / <?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((float) ($hsQuota['total_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="badge rounded-pill <?= $hsOverQuota ? 'bg-danger' : 'text-bg-light border text-secondary' ?> ms-1">
                                <?= (int) $hsQuotaPct ?>%
                            </span>
                        </div>
                    </div>
                    <div class="progress mb-2" style="height: 10px;" role="progressbar" aria-label="Uso de capacidad del hosting" aria-valuenow="<?= (int) $hsQuotaPct ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar <?= $hsQuotaBar ?>" style="width: <?= (int) $hsQuotaPct ?>%"></div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
                        <span>
                            <?php if ($hsOverQuota): ?>
                                <span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>El uso supera la cuota configurada</span>
                            <?php else: ?>
                                Disponible: <strong><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((float) ($hsQuota['free_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php endif; ?>
                        </span>
                        <span>
                            Archivos de la app: <strong><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes($hsAppBytes), ENT_QUOTES, 'UTF-8') ?></strong>
                            (<?= number_format($hsAppFiles) ?>)
                            · BD: <strong><?= !empty($hsDb['available']) ? htmlspecialchars(\App\Services\HostingStatusService::formatBytes((int) ($hsDb['total_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') : 'N/D' ?></strong>
                        </span>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <div class="small fw-semibold mb-1">
                                <i class="bi bi-info-circle text-warning me-1"></i>No se pudo obtener la capacidad real del disco desde el servidor
                            </div>
                            <div class="small text-muted">
                                El hosting tiene restringidas las funciones <code>disk_total_space()</code> / <code>disk_free_space()</code>.
                                Configura el tamaño de tu plan en el parámetro <code>HOSTING_CUOTA_MB</code> (en MB) para calcular el porcentaje de uso y el espacio disponible.
                            </div>
                        </div>
                        <div class="text-sm-end text-nowrap">
                            <div class="small text-muted">Uso medido de la app + BD</div>
                            <div class="fw-bold fs-5"><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes($hsFootprint), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="row g-4">
                <!-- Columna izquierda: Desglose de almacenamiento -->
                <div class="col-12 col-lg-7">
                    <div class="small fw-semibold text-muted text-uppercase mb-2" style="letter-spacing: 0.03em;">
                        Desglose de uso de la aplicación (<?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes($hsFootprint), ENT_QUOTES, 'UTF-8') ?>)
                    </div>
                    <div class="border rounded-3 p-3 d-flex flex-column gap-3">
                        <?php foreach ($hsBreakdown as $bRow): ?>
                            <?php
                            $bShare = (float) ($bRow['share_percent'] ?? 0);
                            $bBarW  = $bShare > 0 ? max(2, min(100, (int) round($bShare))) : 0;
                            $bColor = htmlspecialchars((string) ($bRow['color'] ?? 'primary'), ENT_QUOTES, 'UTF-8');
                            ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-baseline gap-2 small mb-1">
                                    <span class="d-inline-flex align-items-center gap-2 min-w-0">
                                        <i class="bi <?= htmlspecialchars((string) ($bRow['icon'] ?? 'bi-folder'), ENT_QUOTES, 'UTF-8') ?> text-<?= $bColor ?>"></i>
                                        <span class="fw-semibold text-truncate"><?= htmlspecialchars((string) ($bRow['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="text-muted">(<?= number_format((int) ($bRow['count'] ?? 0)) ?> <?= htmlspecialchars((string) ($bRow['unit'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</span>
                                    </span>
                                    <span class="text-nowrap fw-semibold">
                                        <?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((int) ($bRow['bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?>
                                        <span class="text-muted fw-normal ms-1">(<?= number_format($bShare, 1) ?>%)</span>
                                    </span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-<?= $bColor ?>" style="width: <?= $bBarW ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Columna derecha: Base de datos MySQL y Límites PHP -->
                <div class="col-12 col-lg-5 d-flex flex-column gap-3">
                    <div>
                        <div class="small fw-semibold text-muted text-uppercase mb-2" style="letter-spacing: 0.03em;">
                            Base de datos MySQL
                        </div>
                        <div class="border rounded-3 p-3 small">
                            <?php if (!empty($hsDb['available'])): ?>
                                <div class="d-flex justify-content-between py-1 border-bottom">
                                    <span class="text-muted">Esquema</span>
                                    <span class="font-monospace fw-semibold"><?= htmlspecialchars((string) ($hsDb['name'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="d-flex justify-content-between py-1 border-bottom">
                                    <span class="text-muted">Peso total (datos + índices)</span>
                                    <span class="fw-semibold"><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((int) ($hsDb['total_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="d-flex justify-content-between py-1 border-bottom">
                                    <span class="text-muted">Datos / Índices</span>
                                    <span>
                                        <?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((int) ($hsDb['data_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?>
                                        /
                                        <?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((int) ($hsDb['index_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between pt-1">
                                    <span class="text-muted">Tablas / Filas aprox.</span>
                                    <span><?= number_format((int) ($hsDb['tables_count'] ?? 0)) ?> tablas · <?= number_format((int) ($hsDb['rows_estimate'] ?? 0)) ?> filas</span>
                                </div>
                                <?php if (!empty($hsDb['top_tables'])): ?>
                                    <details class="mt-2 pt-2 border-top">
                                        <summary class="text-muted" style="cursor: pointer;">Ver tablas más pesadas</summary>
                                        <div class="mt-2 d-flex flex-column gap-1">
                                            <?php foreach ($hsDb['top_tables'] as $tInfo): ?>
                                                <div class="d-flex justify-content-between align-items-center gap-2">
                                                    <code class="text-truncate"><?= htmlspecialchars((string) ($tInfo['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code>
                                                    <span class="text-nowrap text-muted">
                                                        <?= number_format((int) ($tInfo['rows'] ?? 0)) ?> filas ·
                                                        <strong><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((int) ($tInfo['total_bytes'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></strong>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </details>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">No fue posible consultar <code>information_schema.TABLES</code> en este servidor.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div>
                        <div class="small fw-semibold text-muted text-uppercase mb-2" style="letter-spacing: 0.03em;">
                            Límites PHP y servidor
                        </div>
                        <div class="border rounded-3 p-3 small">
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted">Versión PHP</span>
                                <span class="font-monospace fw-semibold"><?= htmlspecialchars((string) ($hsPhp['version'] ?? PHP_VERSION), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted">Subida máxima efectiva</span>
                                <span class="fw-semibold">
                                    <?= !empty($hsPhp['effective_upload_bytes']) ? htmlspecialchars(\App\Services\HostingStatusService::formatBytes((int) $hsPhp['effective_upload_bytes']), ENT_QUOTES, 'UTF-8') : '—' ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted"><code>upload_max_filesize</code> / <code>post_max_size</code></span>
                                <span class="font-monospace">
                                    <?= htmlspecialchars((string) ($hsPhp['upload_max_filesize'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                    /
                                    <?= htmlspecialchars((string) ($hsPhp['post_max_size'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted"><code>memory_limit</code></span>
                                <span class="font-monospace"><?= htmlspecialchars((string) ($hsPhp['memory_limit'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="d-flex justify-content-between pt-1">
                                <span class="text-muted"><code>max_execution_time</code></span>
                                <span class="font-monospace"><?= (int) ($hsPhp['max_execution_time'] ?? 0) > 0 ? (int) $hsPhp['max_execution_time'] . ' s' : 'Sin límite' ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Ajustar cuota de hosting (HOSTING_CUOTA_MB) -->
    <div class="modal fade" id="hmHostingQuotaModal" tabindex="-1" aria-labelledby="hmHostingQuotaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/hosting-cuota', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="modal-content">
                <?= \App\Core\Csrf::field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold" id="hmHostingQuotaModalLabel">
                        <i class="bi bi-hdd-stack me-2 text-primary"></i>Capacidad total del hosting
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Define la capacidad de disco contratada en tu hosting (en <strong>MB</strong>) para calcular el porcentaje real de uso de la aplicación y su base de datos.
                        Usa <code>0</code> para detectar automáticamente desde el servidor.
                    </p>
                    <div class="mb-3">
                        <label for="hmHostingQuotaInput" class="form-label small fw-semibold">Capacidad del hosting (MB)</label>
                        <div class="input-group input-group-sm">
                            <input type="number"
                                   id="hmHostingQuotaInput"
                                   name="hosting_cuota_mb"
                                   class="form-control text-end"
                                   min="0"
                                   max="10485760"
                                   step="1"
                                   required
                                   value="<?= (int) ($hsQuota['configured_mb'] ?? 0) ?>">
                            <span class="input-group-text">MB</span>
                        </div>
                        <div class="form-text" id="hmHostingQuotaPreview">
                            <?php if ((int) ($hsQuota['configured_mb'] ?? 0) > 0): ?>
                                Equivale a <strong><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes((float) $hsQuota['configured_mb'] * 1024 * 1024), ENT_QUOTES, 'UTF-8') ?></strong>.
                            <?php else: ?>
                                Modo automático (<code>0</code>): usa la capacidad que reporte el servidor.
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="mb-1">
                        <div class="small text-muted mb-1">Valores rápidos:</div>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 hm-quota-preset" data-mb="0">Auto (0)</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 hm-quota-preset" data-mb="1024">1 GB</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 hm-quota-preset" data-mb="2048">2 GB</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 hm-quota-preset" data-mb="5120">5 GB</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 hm-quota-preset" data-mb="10240">10 GB</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 hm-quota-preset" data-mb="20480">20 GB</button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg me-1"></i>Guardar cuota
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
    (() => {
        const input = document.getElementById('hmHostingQuotaInput');
        const preview = document.getElementById('hmHostingQuotaPreview');
        if (!input || !preview) return;
        function syncPreview() {
            const mb = parseInt(input.value, 10) || 0;
            if (mb <= 0) {
                preview.innerHTML = 'Modo automático (<code>0</code>): usa la capacidad que reporte el servidor.';
            } else if (mb >= 1024) {
                preview.innerHTML = `Equivale a <strong>${(mb / 1024).toFixed(2)} GB</strong>.`;
            } else {
                preview.innerHTML = `Equivale a <strong>${mb} MB</strong>.`;
            }
        }
        input.addEventListener('input', syncPreview);
        document.querySelectorAll('.hm-quota-preset').forEach((btn) => {
            btn.addEventListener('click', () => {
                input.value = btn.dataset.mb || '0';
                syncPreview();
                input.focus();
            });
        });
    })();
    </script>
    </div>
<?php endif; ?>

<!-- Tab: Administrador de Controles por Teclado (solo Super Administrador) -->
<?php if (!empty($isSuperAdmin) && !empty($keyboardShortcutGroups)): ?>
    <div class="tab-pane fade" id="hmSettingsPane_teclado" role="tabpanel" data-settings-pane="teclado">
    <?php
    $totalKeyboardShortcuts = 0;
    foreach ($keyboardShortcutGroups as $ksGroup) {
        $totalKeyboardShortcuts += count($ksGroup['items'] ?? []);
    }
    $canEditKeyboardShortcuts = $isGlobalParams;
    ?>
    <div class="card" id="hmKeyboardShortcutsCard">
        <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="d-inline-flex align-items-center gap-2">
                <span><i class="bi bi-keyboard me-2 text-primary"></i>Controles por Teclado</span>
                <span class="badge hm-badge-count"><?= $totalKeyboardShortcuts ?></span>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">
                    <i class="bi bi-globe2 me-1"></i>Global · Solo Super Admin
                </span>
                <?php if (!$canEditKeyboardShortcuts): ?>
                    <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal">
                        <i class="bi bi-lock me-1"></i>Solo lectura en esta vista
                    </span>
                <?php endif; ?>
            </span>
        </div>
        <div class="card-body">
            <?php if (!$canEditKeyboardShortcuts): ?>
                <div class="alert alert-secondary py-2 px-3 small d-flex align-items-center gap-2 mb-3" role="note">
                    <i class="bi bi-globe2 text-primary flex-shrink-0"></i>
                    <span>
                        Los controles por teclado son <strong>globales para todo el sistema</strong>. Cambia a la vista <strong>Todas las iglesias (Global)</strong> en la barra superior para editarlos.
                    </span>
                </div>
            <?php else: ?>
                <div class="hm-kbd-safety-banner mb-3">
                    <i class="bi bi-shield-check text-primary flex-shrink-0 mt-1"></i>
                    <div>
                        Haz clic en cualquier tecla y presiona la nueva combinación (tecla sola o <code>Shift + tecla</code>).
                        Para no interferir con los atajos nativos de <strong>Windows</strong> y <strong>macOS</strong>, se bloquean automáticamente
                        <code>Ctrl</code>, <code>Cmd (⌘)</code>, <code>Alt / Option (⌥)</code>, <code>Esc</code>, <code>Tab</code>, <code>Enter</code> y <code>F1–F12</code>.
                        Los títulos de ayuda de los botones se sincronizan automáticamente.
                    </div>
                </div>
            <?php endif; ?>

            <div id="hmKbdFeedbackAlert" class="alert alert-warning py-2 small d-none mb-3" role="alert"></div>

            <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/atajos/save', ENT_QUOTES, 'UTF-8') ?>"
                  method="POST"
                  id="hmKeyboardShortcutsForm"
                  data-readonly="<?= !$canEditKeyboardShortcuts ? '1' : '0' ?>">
                <?= \App\Core\Csrf::field() ?>
                <fieldset <?= !$canEditKeyboardShortcuts ? 'disabled class="opacity-75"' : '' ?>>
                <div class="row g-4">
                    <?php foreach ($keyboardShortcutGroups as $scopeKey => $group): ?>
                        <div class="col-12 col-xl-6">
                            <div class="hm-kbd-group">
                                <div class="hm-param-group-header">
                                    <span class="hm-param-group-icon">
                                        <i class="bi <?= htmlspecialchars((string) $group['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                                    </span>
                                    <span><?= htmlspecialchars((string) $group['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="hm-param-panel">
                                    <?php foreach ($group['items'] as $item): ?>
                                        <?php
                                        $actionName  = (string) $item['action'];
                                        $keyVal      = (string) $item['key'];
                                        $shiftVal    = !empty($item['shift']);
                                        $enabledVal  = !empty($item['enabled']);
                                        $comboLabel  = \App\Services\KeyboardShortcutService::formatComboLabel($keyVal, $shiftVal);
                                        $inputId     = 'hmKbdEn_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $actionName);
                                        ?>
                                        <div class="hm-kbd-row <?= !$enabledVal ? 'is-disabled' : '' ?>"
                                             data-kbd-row
                                             data-scope="<?= htmlspecialchars((string) $scopeKey, ENT_QUOTES, 'UTF-8') ?>"
                                             data-action="<?= htmlspecialchars($actionName, ENT_QUOTES, 'UTF-8') ?>"
                                             data-label="<?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?>">
                                            <div class="hm-param-info">
                                                <div class="hm-param-label"><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="hm-param-desc"><?= htmlspecialchars((string) $item['description'], ENT_QUOTES, 'UTF-8') ?></div>
                                            </div>
                                            <div class="hm-kbd-controls">
                                                <input type="hidden"
                                                       name="shortcuts[<?= htmlspecialchars($actionName, ENT_QUOTES, 'UTF-8') ?>][key]"
                                                       value="<?= htmlspecialchars($keyVal, ENT_QUOTES, 'UTF-8') ?>"
                                                       data-kbd-key-input>
                                                <input type="hidden"
                                                       name="shortcuts[<?= htmlspecialchars($actionName, ENT_QUOTES, 'UTF-8') ?>][shift]"
                                                       value="<?= $shiftVal ? '1' : '0' ?>"
                                                       data-kbd-shift-input>

                                                <button type="button"
                                                        class="hm-kbd-capture-btn"
                                                        data-kbd-capture-btn
                                                        data-key="<?= htmlspecialchars($keyVal, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-shift="<?= $shiftVal ? '1' : '0' ?>"
                                                        title="Haz clic para cambiar esta tecla">
                                                    <span data-kbd-btn-text><?= htmlspecialchars($comboLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                                </button>

                                                <div class="form-check form-switch m-0">
                                                    <input class="form-check-input"
                                                           type="checkbox"
                                                           role="switch"
                                                           id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>"
                                                           name="shortcuts[<?= htmlspecialchars($actionName, ENT_QUOTES, 'UTF-8') ?>][enabled]"
                                                           value="1"
                                                           data-kbd-enabled-input
                                                           <?= $enabledVal ? 'checked' : '' ?>
                                                           aria-label="Activar atajo <?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?>">
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                </fieldset>
            </form>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-end align-items-center gap-2">
            <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/atajos/reset', ENT_QUOTES, 'UTF-8') ?>"
                  method="POST"
                  class="m-0"
                  data-confirm="¿Restablecer todos los controles por teclado a sus teclas predeterminadas?"
                  data-confirm-title="Restablecer atajos"
                  data-confirm-ok="Restablecer"
                  data-confirm-variant="warning">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-outline-secondary btn-sm border-0 text-nowrap" <?= !$canEditKeyboardShortcuts ? 'disabled' : '' ?>>
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer
                </button>
            </form>
            <button type="submit" form="hmKeyboardShortcutsForm" id="hmKbdSaveBtn" class="btn btn-primary btn-sm text-nowrap" <?= !$canEditKeyboardShortcuts ? 'disabled' : '' ?>>
                <i class="bi bi-check-lg me-1"></i>Guardar atajos
            </button>
        </div>
    </div>

    <script>
    (() => {
        const form       = document.getElementById('hmKeyboardShortcutsForm');
        const feedbackEl = document.getElementById('hmKbdFeedbackAlert');
        const saveBtn    = document.getElementById('hmKbdSaveBtn');
        if (!form || form.dataset.readonly === '1') return;

        const rows = Array.from(form.querySelectorAll('[data-kbd-row]'));
        let activeRow = null;

        function showFeedback(message, type = 'warning') {
            if (!feedbackEl) return;
            if (!message) {
                feedbackEl.classList.add('d-none');
                feedbackEl.textContent = '';
                return;
            }
            feedbackEl.className = `alert alert-${type} py-2 small mb-3`;
            feedbackEl.textContent = message;
            feedbackEl.classList.remove('d-none');
        }

        function formatComboText(key, shift) {
            if (window.hmShortcuts && typeof window.hmShortcuts.formatCombo === 'function') {
                return window.hmShortcuts.formatCombo(key, shift);
            }
            return shift ? `Shift + ${key}` : key;
        }

        function renderRowButton(row) {
            const btn     = row.querySelector('[data-kbd-capture-btn]');
            const txtEl   = row.querySelector('[data-kbd-btn-text]');
            const keyIn   = row.querySelector('[data-kbd-key-input]');
            const shiftIn = row.querySelector('[data-kbd-shift-input]');
            if (!btn || !txtEl || !keyIn || !shiftIn) return;
            const key   = keyIn.value;
            const shift = shiftIn.value === '1';
            btn.dataset.key   = key;
            btn.dataset.shift = shift ? '1' : '0';
            txtEl.textContent = formatComboText(key, shift);
        }

        function stopRecording() {
            if (!activeRow) return;
            const btn = activeRow.querySelector('[data-kbd-capture-btn]');
            btn?.classList.remove('is-recording');
            renderRowButton(activeRow);
            activeRow = null;
        }

        function validateDuplicates() {
            const byScope = {};
            const conflicts = new Set();

            rows.forEach((row) => {
                row.classList.remove('has-conflict');
                row.querySelector('[data-kbd-capture-btn]')?.classList.remove('is-conflict');
                const enabled = Boolean(row.querySelector('[data-kbd-enabled-input]')?.checked);
                row.classList.toggle('is-disabled', !enabled);
                if (!enabled) return;

                const scope = row.dataset.scope || '';
                const key   = row.querySelector('[data-kbd-key-input]')?.value || '';
                const shift = row.querySelector('[data-kbd-shift-input]')?.value === '1';
                const sig   = `${scope}::${shift ? 'Shift+' : ''}${key}`;

                if (byScope[sig]) {
                    conflicts.add(byScope[sig]);
                    conflicts.add(row);
                } else {
                    byScope[sig] = row;
                }
            });

            conflicts.forEach((row) => {
                row.classList.add('has-conflict');
                row.querySelector('[data-kbd-capture-btn]')?.classList.add('is-conflict');
            });

            if (saveBtn) {
                saveBtn.disabled = conflicts.size > 0;
            }

            if (conflicts.size > 0) {
                showFeedback('Hay teclas repetidas dentro de la misma pantalla (marcadas en rojo). Cambia o desactiva una antes de guardar.', 'danger');
                return false;
            }
            showFeedback('');
            return true;
        }

        rows.forEach((row) => {
            renderRowButton(row);
            const btn     = row.querySelector('[data-kbd-capture-btn]');
            const txtEl   = row.querySelector('[data-kbd-btn-text]');
            const enabled = row.querySelector('[data-kbd-enabled-input]');

            btn?.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (activeRow === row) {
                    stopRecording();
                    return;
                }
                stopRecording();
                activeRow = row;
                btn.classList.add('is-recording');
                if (txtEl) txtEl.textContent = 'Presiona tecla…';
                showFeedback('');
            });

            enabled?.addEventListener('change', () => {
                validateDuplicates();
            });
        });

        document.addEventListener('click', (e) => {
            if (activeRow && !activeRow.contains(e.target)) {
                stopRecording();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (!activeRow) return;
            e.preventDefault();
            e.stopPropagation();

            if (e.key === 'Escape') {
                stopRecording();
                showFeedback('');
                return;
            }

            if (!window.hmShortcuts || typeof window.hmShortcuts.validateKeyEvent !== 'function') {
                stopRecording();
                return;
            }

            const check = window.hmShortcuts.validateKeyEvent(e);
            if (check.ignored) {
                return;
            }
            if (!check.ok) {
                showFeedback(check.reason || 'Tecla no permitida.', 'warning');
                return;
            }

            const keyIn   = activeRow.querySelector('[data-kbd-key-input]');
            const shiftIn = activeRow.querySelector('[data-kbd-shift-input]');
            if (keyIn) keyIn.value = check.key;
            if (shiftIn) shiftIn.value = check.shift ? '1' : '0';

            stopRecording();
            validateDuplicates();
        }, true);

        form.addEventListener('submit', (e) => {
            stopRecording();
            if (!validateDuplicates()) {
                e.preventDefault();
            }
        });
    })();
    </script>
    </div>
<?php endif; ?>

<!-- Tab: Administrador de Biblias (solo Super Administrador) -->
<?php if (!empty($isSuperAdmin)): ?>
    <div class="tab-pane fade" id="hmSettingsPane_biblias" role="tabpanel" data-settings-pane="biblias">
    <?php
    $adminBiblesList   = is_array($adminBibles ?? null) ? $adminBibles : [];
    $canManageBibles   = $isGlobalParams;
    ?>
    <div class="card" id="hmBiblesAdminCard">
        <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="d-inline-flex align-items-center gap-2">
                <span><i class="bi bi-book me-2 text-primary"></i>Administrador de Biblias</span>
                <span class="badge hm-badge-count"><?= count($adminBiblesList) ?></span>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">
                    <i class="bi bi-globe2 me-1"></i>Global · Solo Super Admin
                </span>
                <?php if (!$canManageBibles): ?>
                    <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal">
                        <i class="bi bi-lock me-1"></i>Solo lectura en esta vista
                    </span>
                <?php endif; ?>
            </span>
            <button type="button"
                    id="btnOpenCreateBibleModal"
                    class="btn btn-outline-primary btn-sm text-nowrap"
                    <?= !$canManageBibles ? 'disabled' : '' ?>>
                <i class="bi bi-plus-lg me-1"></i>Agregar Biblia
            </button>
        </div>
        <?php if (!$canManageBibles): ?>
            <div class="px-3 py-2 bg-body-tertiary border-bottom small text-muted d-flex align-items-center gap-2" role="note">
                <i class="bi bi-globe2 text-primary flex-shrink-0"></i>
                <span>
                    Las versiones bíblicas son <strong>globales para todo el sistema</strong>. Cambia a la vista <strong>Todas las iglesias (Global)</strong> en la barra superior para administrarlas.
                </span>
            </div>
        <?php endif; ?>
        <div class="table-responsive hm-table-scroll">
            <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-md">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Idioma</th>
                        <th>Archivo JSON</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($adminBiblesList)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No hay Biblias registradas todavía. Haz clic en <strong>Agregar Biblia</strong> para subir la primera versión.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($adminBiblesList as $bItem): ?>
                            <?php
                            $bId        = (int) ($bItem['id'] ?? 0);
                            $bCode      = (string) ($bItem['codigo'] ?? '');
                            $bName      = (string) ($bItem['nombre'] ?? '');
                            $bLangId    = (int) ($bItem['id_idioma'] ?? ($defaultLanguageId ?? 0));
                            $bLangName  = (string) ($bItem['idioma_nombre'] ?? 'Español');
                            $bFile      = (string) ($bItem['archivo'] ?? '');
                            $bActive    = (int) ($bItem['activo'] ?? 1) === 1;
                            $bAvailable = !empty($bItem['available']);
                            $bSize      = (string) ($bItem['file_size'] ?? '');
                            ?>
                            <tr>
                                <td class="text-nowrap">
                                    <span class="badge text-bg-light border font-monospace text-uppercase"><?= htmlspecialchars($bCode, ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td class="fw-semibold"><?= htmlspecialchars($bName, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-nowrap">
                                    <span class="badge rounded-pill text-bg-light border text-secondary fw-normal">
                                        <i class="bi bi-translate me-1"></i><?= htmlspecialchars($bLangName, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <code class="small"><?= htmlspecialchars($bFile, ENT_QUOTES, 'UTF-8') ?></code>
                                        <?php if ($bAvailable): ?>
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                                                <i class="bi bi-check-circle me-1"></i><?= $bSize !== '' ? htmlspecialchars($bSize, ENT_QUOTES, 'UTF-8') : 'Disponible' ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis border border-danger-subtle fw-normal">
                                                <i class="bi bi-exclamation-triangle me-1"></i>Archivo faltante
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($bActive): ?>
                                        <span class="badge hm-badge-status hm-badge-active">Activa</span>
                                    <?php else: ?>
                                        <span class="badge hm-badge-status hm-badge-inactive">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/biblias/toggle/' . $bId, ENT_QUOTES, 'UTF-8') ?>" method="POST" class="d-inline">
                                            <?= \App\Core\Csrf::field() ?>
                                            <button type="submit"
                                                    class="hm-back-btn"
                                                    title="<?= $bActive ? 'Desactivar Biblia' : 'Activar Biblia' ?>"
                                                    aria-label="<?= $bActive ? 'Desactivar Biblia' : 'Activar Biblia' ?>"
                                                    <?= !$canManageBibles ? 'disabled' : '' ?>>
                                                <i class="bi <?= $bActive ? 'bi-toggle-on text-success' : 'bi-toggle-off' ?>"></i>
                                            </button>
                                        </form>
                                        <button type="button"
                                                class="hm-back-btn hm-back-btn-primary btn-edit-bible"
                                                data-bible-id="<?= $bId ?>"
                                                data-bible-code="<?= htmlspecialchars($bCode, ENT_QUOTES, 'UTF-8') ?>"
                                                data-bible-name="<?= htmlspecialchars($bName, ENT_QUOTES, 'UTF-8') ?>"
                                                data-bible-language-id="<?= $bLangId ?>"
                                                data-bible-file="<?= htmlspecialchars($bFile, ENT_QUOTES, 'UTF-8') ?>"
                                                title="Editar Biblia"
                                                aria-label="Editar Biblia"
                                                <?= !$canManageBibles ? 'disabled' : '' ?>>
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/biblias/delete/' . $bId, ENT_QUOTES, 'UTF-8') ?>"
                                              method="POST"
                                              class="d-inline"
                                              data-confirm="¿Eliminar la Biblia «<?= htmlspecialchars($bName, ENT_QUOTES, 'UTF-8') ?>»? También se eliminará su archivo JSON si no lo usa otra versión."
                                              data-confirm-title="Eliminar Biblia"
                                              data-confirm-ok="Eliminar"
                                              data-confirm-variant="danger">
                                            <?= \App\Core\Csrf::field() ?>
                                            <button type="submit"
                                                    class="hm-back-btn hm-back-btn-danger"
                                                    title="Eliminar Biblia"
                                                    aria-label="Eliminar Biblia"
                                                    <?= !$canManageBibles ? 'disabled' : '' ?>>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Agregar / Editar Biblia -->
    <div class="modal fade" id="hmBibleFormModal" tabindex="-1" aria-labelledby="hmBibleFormModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="hmBibleAdminForm"
                  action="<?= htmlspecialchars($baseUrl . '/configuraciones/biblias/create', ENT_QUOTES, 'UTF-8') ?>"
                  method="POST"
                  enctype="multipart/form-data"
                  class="modal-content">
                <?= \App\Core\Csrf::field() ?>
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold" id="hmBibleFormModalLabel">
                        <i class="bi bi-book me-2 text-primary"></i>Agregar Biblia
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Sube y administra archivos <code>.json</code> de versiones bíblicas en <code>storage/bibles/</code> (detección automática de formato: <code>books[].chapters[].verses[]</code> o plano <code>meta + verses[]</code> tipo RV 1909 / only.bible, máx. 25 MB).
                    </p>
                    <div class="mb-3">
                        <label for="hmBibleCodeInput" class="form-label small fw-semibold">Código corto</label>
                        <input type="text"
                               id="hmBibleCodeInput"
                               name="codigo"
                               class="form-control form-control-sm font-monospace"
                               placeholder="Ej: nvi, rv1960, lbla"
                               maxlength="30"
                               required>
                        <div class="form-text">Solo letras minúsculas, números, guion o guion bajo. Se usará como nombre del archivo <code>.json</code>.</div>
                    </div>
                    <div class="mb-3">
                        <label for="hmBibleNameInput" class="form-label small fw-semibold">Nombre visible</label>
                        <input type="text"
                               id="hmBibleNameInput"
                               name="nombre"
                               class="form-control form-control-sm"
                               placeholder="Ej: Nueva Versión Internacional (NVI)"
                               maxlength="120"
                               required>
                    </div>
                    <div class="mb-3">
                        <label for="hmBibleLanguageInput" class="form-label small fw-semibold">Idioma</label>
                        <select id="hmBibleLanguageInput" name="id_idioma" class="form-select form-select-sm" required>
                            <?php foreach (($languages ?? []) as $langOpt): ?>
                                <option value="<?= (int) $langOpt['id'] ?>" <?= (int) $langOpt['id'] === (int) ($defaultLanguageId ?? 0) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $langOpt['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-1">
                        <label for="hmBibleFileInput" class="form-label small fw-semibold" id="hmBibleFileLabel">Archivo JSON de la Biblia</label>
                        <input type="file"
                               id="hmBibleFileInput"
                               name="archivo_json"
                               class="form-control form-control-sm"
                               accept=".json,application/json"
                               required>
                        <div class="form-text" id="hmBibleFileHelp">Formatos compatibles automáticamente: estructurado (<code>books[]</code>) o plano por versículo (<code>meta + verses[]</code>, ej. RV 1909 / only.bible), máx. 25 MB.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="hmBibleSubmitBtn">
                        <i class="bi bi-check-lg me-1"></i>Guardar Biblia
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (() => {
        const modalEl           = document.getElementById('hmBibleFormModal');
        const formEl            = document.getElementById('hmBibleAdminForm');
        const titleEl           = document.getElementById('hmBibleFormModalLabel');
        const codeIn            = document.getElementById('hmBibleCodeInput');
        const nameIn            = document.getElementById('hmBibleNameInput');
        const langIn            = document.getElementById('hmBibleLanguageInput');
        const fileIn            = document.getElementById('hmBibleFileInput');
        const fileLabel         = document.getElementById('hmBibleFileLabel');
        const fileHelp          = document.getElementById('hmBibleFileHelp');
        const submitBtn         = document.getElementById('hmBibleSubmitBtn');
        const createBtn         = document.getElementById('btnOpenCreateBibleModal');
        const baseUrl           = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
        const defaultLanguageId = <?= json_encode((string) ($defaultLanguageId ?? '')) ?>;

        if (!modalEl || !formEl) return;

        function openBibleModal(mode, data = {}) {
            formEl.reset();
            if (mode === 'edit') {
                formEl.action = `${baseUrl}/configuraciones/biblias/update/${encodeURIComponent(data.id || '')}`;
                titleEl.innerHTML = '<i class="bi bi-pencil-square me-2 text-primary"></i>Editar Biblia';
                codeIn.value = data.code || '';
                nameIn.value = data.name || '';
                if (langIn) langIn.value = data.languageId || defaultLanguageId;
                fileIn.required = false;
                fileLabel.textContent = 'Reemplazar archivo JSON (opcional)';
                fileHelp.textContent = data.file
                    ? `Archivo actual: ${data.file}. Déjalo vacío para conservar el archivo existente.`
                    : 'Sube un archivo .json compatible si deseas actualizar el contenido.';
                submitBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Guardar cambios';
            } else {
                formEl.action = `${baseUrl}/configuraciones/biblias/create`;
                titleEl.innerHTML = '<i class="bi bi-book me-2 text-primary"></i>Agregar Biblia';
                if (langIn && defaultLanguageId) langIn.value = defaultLanguageId;
                fileIn.required = true;
                fileLabel.textContent = 'Archivo JSON de la Biblia';
                fileHelp.innerHTML = 'Formatos compatibles automáticamente: estructurado (<code>books[]</code>) o plano por versículo (<code>meta + verses[]</code>, ej. RV 1909 / only.bible), máx. 25 MB.';
                submitBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Guardar Biblia';
            }
            if (typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }

        createBtn?.addEventListener('click', () => openBibleModal('create'));
        document.querySelectorAll('.btn-edit-bible').forEach((btn) => {
            btn.addEventListener('click', () => openBibleModal('edit', {
                id: btn.dataset.bibleId,
                code: btn.dataset.bibleCode,
                name: btn.dataset.bibleName,
                languageId: btn.dataset.bibleLanguageId,
                file: btn.dataset.bibleFile
            }));
        });
    })();
    </script>
    </div>
<?php endif; ?>

<!-- Tab: Iglesias / Control del Sistema -->
<div class="tab-pane fade" id="hmSettingsPane_iglesias" role="tabpanel" data-settings-pane="iglesias">
<?php if (!empty($isSuperAdmin)): ?>
    <div class="card">
        <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="d-inline-flex align-items-center gap-2">
                <span><i class="bi bi-buildings me-2 text-primary"></i>Iglesias Registradas</span>
                <span class="badge hm-badge-count"><?= count($churches ?? []) ?></span>
            </span>
            <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" id="btnNewChurch" data-bs-toggle="modal" data-bs-target="#churchModal">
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
                                        <span class="badge hm-badge-status hm-badge-active">Activa</span>
                                    <?php else: ?>
                                        <span class="badge hm-badge-status hm-badge-inactive">Inactiva</span>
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
    <div class="card">
        <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-buildings me-2 text-primary"></i>Iglesia · Control del Sistema</span>
            <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#churchModal">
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
</div>

<!-- Tab: Audios de Canciones (solo eliminación y control de cuota) -->
<?php
$audioSongsList        = is_array($audioSongs ?? null) ? $audioSongs : [];
$audioUsageData        = is_array($audioUsage ?? null) ? $audioUsage : null;
$audioMode             = (string) ($audioScopeMode ?? 'church');
$selectedAudioScopeVal = (string) ($selectedAudioScope ?? 'church');
$selectedAudioChurch   = (int) ($selectedAudioChurchId ?? 0);
$totalAudioBytes       = 0;
foreach ($audioSongsList as $asItem) {
    $totalAudioBytes += (int) ($asItem['audio_size'] ?? 0);
}
$showAudioScopeCol = in_array($audioMode, ['global', 'all_personal'], true);
$isAudioSystemOn   = !isset($audioSystemEnabled) || !empty($audioSystemEnabled);
?>
<?php if ($isAudioSystemOn || !empty($isSuperAdmin)): ?>
<div class="tab-pane fade" id="hmSettingsPane_audios" role="tabpanel" data-settings-pane="audios">
<div class="card" id="hmSongAudiosCard">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="d-inline-flex align-items-center gap-2">
            <span><i class="bi bi-volume-up me-2 text-primary"></i>Audios de Canciones</span>
            <span class="badge hm-badge-count"><?= count($audioSongsList) ?></span>
            <?php if (!$isAudioSystemOn): ?>
                <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Desactivado</span>
            <?php endif; ?>
            <?php if ($audioMode === 'global'): ?>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">
                    <i class="bi bi-globe2 me-1"></i>Todos los espacios
                </span>
            <?php elseif ($audioMode === 'all_personal'): ?>
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                    <i class="bi bi-person-fill me-1"></i>Espacios Personales
                </span>
            <?php endif; ?>
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small text-muted fw-normal">
                <?php if ($audioUsageData !== null): ?>
                    <strong><?= htmlspecialchars(\App\Services\SongAudioService::formatBytes((int) $audioUsageData['bytes']), ENT_QUOTES, 'UTF-8') ?></strong>
                    / <?= htmlspecialchars(\App\Services\SongAudioService::formatBytes((int) $audioUsageData['max_bytes']), ENT_QUOTES, 'UTF-8') ?>
                    · <?= (int) $audioUsageData['files'] ?> / <?= (int) $audioUsageData['max_files'] ?> archivos
                <?php else: ?>
                    Total en disco: <strong><?= htmlspecialchars(\App\Services\SongAudioService::formatBytes($totalAudioBytes), ENT_QUOTES, 'UTF-8') ?></strong>
                <?php endif; ?>
            </span>
            <?php if ($isGlobalParams): ?>
                <form method="GET" action="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="m-0 hm-filter-church" id="audioChurchFilterForm">
                    <?php if (!empty($_GET['param_church_id'])): ?>
                        <input type="hidden" name="param_church_id" value="<?= htmlspecialchars((string) $_GET['param_church_id'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <div class="hm-church-select">
                        <i class="bi bi-buildings hm-church-select-icon" aria-hidden="true"></i>
                        <select name="audio_church_id"
                                id="audioChurchFilterSelect"
                                class="form-select form-select-sm"
                                aria-label="Seleccionar ámbito para audios">
                            <?php if (!empty($churches)): ?>
                                <optgroup label="Iglesias">
                                    <?php foreach ($churches as $chOpt): ?>
                                        <option value="<?= (int) $chOpt['id'] ?>" <?= ($selectedAudioScopeVal === 'church' && $selectedAudioChurch === (int) $chOpt['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $chOpt['nombre'], ENT_QUOTES, 'UTF-8') ?><?= (int) ($chOpt['activo'] ?? 1) === 0 ? ' (Inactiva)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <option value="personal" <?= $selectedAudioScopeVal === 'personal' ? 'selected' : '' ?>>
                                Espacios Personales (cuentas personales)
                            </option>
                            <option value="all" <?= $selectedAudioScopeVal === 'all' ? 'selected' : '' ?>>
                                Todos los espacios (Global)
                            </option>
                        </select>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body pb-2">
        <?php if ($audioUsageData !== null): ?>
            <?php
            $pctBytes = (int) ($audioUsageData['percent_bytes'] ?? 0);
            $barClass = $pctBytes >= 90 ? 'bg-danger' : ($pctBytes >= 70 ? 'bg-warning' : 'bg-primary');
            ?>
            <div class="progress mb-2" style="height: 8px;" role="progressbar" aria-label="Uso de cuota de audios" aria-valuenow="<?= $pctBytes ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar <?= $barClass ?>" style="width: <?= $pctBytes ?>%"></div>
            </div>
        <?php endif; ?>
        <?php
        $audioCardMaxBytes = is_array($audioUsageData) && isset($audioUsageData['max_file_bytes'])
            ? (int) $audioUsageData['max_file_bytes']
            : \App\Services\SongAudioService::getMaxFileBytes(
                $selectedAudioScopeVal === 'church' && $selectedAudioChurch > 0 ? $selectedAudioChurch : null,
                $selectedAudioScopeVal === 'personal' ? 1 : null
            );
        ?>
        <?php if (!$isAudioSystemOn): ?>
            <p class="small text-danger mb-2">
                <i class="bi bi-slash-circle me-1"></i>El sistema de audios está desactivado para todos los usuarios. Como Super Administrador puedes revisar o eliminar los archivos existentes desde aquí.
            </p>
        <?php else: ?>
            <p class="small text-muted mb-2">
                Los audios se suben o reemplazan desde el formulario de edición de cada canción (máx. <?= htmlspecialchars(\App\Services\SongAudioService::formatBytes($audioCardMaxBytes), ENT_QUOTES, 'UTF-8') ?> c/u). Desde aquí puedes revisar el espacio ocupado y eliminar audios para liberar cuota.
            </p>
        <?php endif; ?>
    </div>
    <div class="table-responsive hm-table-scroll">
        <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-md">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Canción</th>
                    <?php if ($showAudioScopeCol): ?>
                        <th>Espacio</th>
                    <?php endif; ?>
                    <th>Reproducir</th>
                    <th class="text-end">Tamaño</th>
                    <th class="text-end">Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($audioSongsList)): ?>
                    <tr>
                        <td colspan="<?= $showAudioScopeCol ? '6' : '5' ?>" class="text-center text-muted py-4">
                            No hay canciones con audio en este espacio todavía.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($audioSongsList as $aSong): ?>
                        <?php
                        $aSongId    = (int) ($aSong['id'] ?? 0);
                        $aSongTitle = \App\Core\TextFormat::songTitle((string) ($aSong['titulo'] ?? ''));
                        $aAudioUrl  = \App\Services\SongAudioService::resolvePublicUrl((string) ($aSong['audio_path'] ?? ''), $baseUrl);
                        $aAudioSize = (int) ($aSong['audio_size'] ?? 0);
                        $aScopeText = !empty($aSong['id_iglesia'])
                            ? (string) ($aSong['iglesia_nombre'] ?? ('Iglesia #' . (int) $aSong['id_iglesia']))
                            : ('Personal: @' . (string) ($aSong['creado_por_usuario'] ?? ('usuario ' . (int) ($aSong['usuario_cre'] ?? 0))));
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <span class="hm-code-badge"><?= htmlspecialchars((string) ($aSong['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="fw-semibold">
                                <?= htmlspecialchars($aSongTitle, ENT_QUOTES, 'UTF-8') ?>
                                <?php if ((int) ($aSong['borrador'] ?? 0) === 1): ?>
                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-normal ms-1" style="font-size: 0.7rem;">Borrador</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($showAudioScopeCol): ?>
                                <td class="small text-muted text-nowrap">
                                    <?= htmlspecialchars($aScopeText, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            <?php endif; ?>
                            <td>
                                <?php if ($aAudioUrl !== ''): ?>
                                    <div class="hm-audio-player hm-audio-player-compact" data-hm-audio-player style="min-width: 230px; max-width: 340px;">
                                        <audio class="hm-audio-native" preload="none" src="<?= htmlspecialchars($aAudioUrl, ENT_QUOTES, 'UTF-8') ?>"></audio>
                                        <button type="button" class="hm-audio-play-btn" tabindex="-1" aria-label="Reproducir audio" title="Reproducir">
                                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                                        </button>
                                        <span class="hm-audio-time hm-audio-time-current">0:00</span>
                                        <div class="hm-audio-track" role="slider" aria-label="Progreso del audio" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                            <div class="hm-audio-track-rail">
                                                <div class="hm-audio-track-buffer"></div>
                                                <div class="hm-audio-track-fill"></div>
                                            </div>
                                            <div class="hm-audio-track-thumb"></div>
                                            <div class="hm-audio-track-tooltip" aria-hidden="true">0:00</div>
                                        </div>
                                        <span class="hm-audio-time hm-audio-time-duration">--:--</span>
                                        <div class="hm-audio-vol-wrap">
                                            <button type="button" class="hm-audio-vol-btn" tabindex="-1" aria-label="Silenciar" title="Silenciar">
                                                <i class="bi bi-volume-up-fill" aria-hidden="true"></i>
                                            </button>
                                            <div class="hm-audio-vol-popover">
                                                <div class="hm-audio-vol-track" aria-label="Volumen">
                                                    <div class="hm-audio-vol-rail">
                                                        <div class="hm-audio-vol-fill"></div>
                                                    </div>
                                                    <div class="hm-audio-vol-thumb"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis border border-danger-subtle fw-normal">Archivo faltante</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap small text-muted">
                                <?= $aAudioSize > 0 ? htmlspecialchars(\App\Services\SongAudioService::formatBytes($aAudioSize), ENT_QUOTES, 'UTF-8') : '—' ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <form action="<?= htmlspecialchars($baseUrl . '/configuraciones/audio/delete', ENT_QUOTES, 'UTF-8') ?>"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm="¿Eliminar el audio de «<?= htmlspecialchars($aSongTitle, ENT_QUOTES, 'UTF-8') ?>»? La letra de la canción no se verá afectada."
                                      data-confirm-title="Eliminar audio"
                                      data-confirm-ok="Eliminar"
                                      data-confirm-variant="danger">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="song_id" value="<?= $aSongId ?>">
                                    <?php if ($isGlobalParams): ?>
                                        <input type="hidden" name="audio_church_id" value="<?= $selectedAudioScopeVal === 'church' ? $selectedAudioChurch : htmlspecialchars($selectedAudioScopeVal, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php if (!empty($_GET['param_church_id'])): ?>
                                            <input type="hidden" name="param_church_id" value="<?= htmlspecialchars((string) $_GET['param_church_id'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <button type="submit" class="hm-back-btn hm-back-btn-danger" title="Eliminar audio" aria-label="Eliminar audio">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
<?php endif; ?>

<!-- Tab: Usuarios del Sistema (solo Administrador) -->
<div class="tab-pane fade" id="hmSettingsPane_usuarios" role="tabpanel" data-settings-pane="usuarios">
<div class="card">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="d-inline-flex align-items-center gap-2">
            <span><i class="bi bi-people me-2 text-primary"></i>Usuarios del Sistema</span>
            <span class="badge hm-badge-count" id="usersVisibleCount"><?= count($users ?? []) ?></span>
            <?php if ($isSuperPersonalScope): ?>
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                    <i class="bi bi-person-fill me-1"></i>Espacios Personales
                </span>
            <?php endif; ?>
        </span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($isGlobalParams): ?>
                <div class="hm-church-select" style="min-width: 215px; width: auto;">
                    <i class="bi bi-buildings hm-church-select-icon" aria-hidden="true"></i>
                    <select id="usersChurchFilter" class="form-select form-select-sm" aria-label="Filtrar usuarios por iglesia">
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
            <a href="<?= htmlspecialchars($baseUrl . '/users/create', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-sm text-nowrap">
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
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button type="button"
                                            class="hm-back-btn btn-user-changes"
                                            data-user-id="<?= (int) $u['id'] ?>"
                                            data-user-label="<?= htmlspecialchars(($fullName !== '' ? $fullName . ' (@' . $u['usuario'] . ')' : '@' . $u['usuario']), ENT_QUOTES, 'UTF-8') ?>"
                                            data-bs-toggle="offcanvas"
                                            data-bs-target="#userChangesModal"
                                            aria-controls="userChangesModal"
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
                                    <?php if ((int) $u['id'] !== (int) (\App\Core\Auth::id() ?? 0)): ?>
                                        <form action="<?= htmlspecialchars($baseUrl . '/users/delete/' . $u['id'], ENT_QUOTES, 'UTF-8') ?>"
                                              method="POST"
                                              class="m-0 d-inline"
                                              data-confirm="¿Eliminar al usuario @<?= htmlspecialchars((string) ($u['usuario'] ?? ''), ENT_QUOTES, 'UTF-8') ?> y sus perfiles de acceso?"
                                              data-confirm-title="Eliminar usuario"
                                              data-confirm-ok="Eliminar"
                                              data-confirm-variant="danger">
                                            <?= \App\Core\Csrf::field() ?>
                                            <button type="submit"
                                                    class="hm-back-btn hm-back-btn-danger"
                                                    title="Eliminar usuario"
                                                    aria-label="Eliminar usuario">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
</div>

</div><!-- /#hmSettingsTabContent -->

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
                    <i class="bi bi-buildings me-2 text-primary"></i>Datos de la Iglesia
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

<!-- Offcanvas Historial de Cambios por Usuario -->
<div class="offcanvas offcanvas-end hm-offcanvas-wide hm-offcanvas-fill" tabindex="-1" id="userChangesModal" aria-labelledby="userChangesModalLabel">
    <div class="offcanvas-header justify-content-start gap-2">
        <button type="button" class="hm-back-btn flex-shrink-0" data-bs-dismiss="offcanvas" title="Volver" aria-label="Volver">
            <i class="bi bi-arrow-left"></i>
        </button>
        <h5 class="offcanvas-title h6 fw-bold mb-0 text-truncate" id="userChangesModalLabel">
            <i class="bi bi-clock-history me-2 text-primary"></i>Cambios realizados
        </h5>
    </div>
    <div class="offcanvas-body">
        <div id="userChangesStatus" class="small text-muted mb-2 flex-shrink-0 d-none"></div>
        <div id="userChangesList" class="list-group list-group-flush small border rounded-3 hm-offcanvas-scroll"></div>
        <div id="userChangesPaginationWrap" class="d-none d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 pt-3 flex-shrink-0">
            <span id="userChangesPaginationInfo" class="small text-muted"></span>
            <nav aria-label="Paginación de cambios del usuario">
                <ul id="userChangesPagination" class="pagination pagination-sm flex-wrap justify-content-center mb-0"></ul>
            </nav>
        </div>
    </div>
</div>

<script>
(() => {
    const stagePreview = document.getElementById('hmParamStagePreview');
    const stageTitle   = document.getElementById('hmParamStageTitle');
    const stageLyrics  = document.getElementById('hmParamStageLyrics');

    function updateStagePreview(key, val) {
        if (!stagePreview) return;
        const clean = String(val || '').trim();
        if (key === 'PROYECTOR_BG_COLOR' && /^#[0-9a-fA-F]{6}$/.test(clean)) {
            stagePreview.style.backgroundColor = clean;
        } else if (key === 'PROYECTOR_TEXT_COLOR' && /^#[0-9a-fA-F]{6}$/.test(clean)) {
            stagePreview.style.color = clean;
        } else if (key === 'PROYECTOR_TEXT_TITLE_COLOR' && /^#[0-9a-fA-F]{6}$/.test(clean) && stageTitle) {
            stageTitle.style.color = clean;
        } else if (key === 'PROYECTOR_FONT_SIZE' && stageLyrics) {
            const num = Math.max(20, Math.min(140, parseInt(clean, 10) || 48));
            stageLyrics.style.fontSize = `${(13 + ((num - 20) / 120) * 11).toFixed(1)}px`;
        }
    }

    document.querySelectorAll('.hm-param-form').forEach(form => {
        const key       = form.dataset.paramKey || '';
        const initial   = (form.dataset.initialValue || '').trim().toLowerCase();
        const valInput  = form.querySelector('.hm-param-value-input');
        const saveBtn   = form.querySelector('.hm-param-save-btn');
        const picker    = form.querySelector('.param-color-picker');

        function syncDirty() {
            if (!valInput) return;
            const current = (valInput.value || '').trim();
            const isDirty = current.toLowerCase() !== initial;
            saveBtn?.classList.toggle('is-dirty', isDirty);
            updateStagePreview(key, current);
        }

        if (picker && valInput) {
            picker.addEventListener('input', () => {
                valInput.value = picker.value.toUpperCase();
                syncDirty();
            });
            valInput.addEventListener('input', () => {
                const trimmed = valInput.value.trim();
                if (/^#[0-9a-fA-F]{6}$/.test(trimmed)) {
                    picker.value = trimmed;
                }
                syncDirty();
            });
        } else if (valInput) {
            valInput.addEventListener('input', syncDirty);
            valInput.addEventListener('change', syncDirty);
        }
    });
})();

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
            if (titleEl) titleEl.innerHTML = '<i class="bi bi-buildings me-2 text-primary"></i>Nueva Iglesia';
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
            if (titleEl) titleEl.innerHTML = '<i class="bi bi-buildings me-2 text-primary"></i>Editar Iglesia';
        });
    });
})();

(() => {
    const BASE_URL       = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
    const IS_SUPER_ADMIN = <?= json_encode(!empty($isSuperAdmin)) ?>;
    const PAGE_SIZE      = 20;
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
                    scopeBadge = `<span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle"><i class="bi bi-buildings me-1"></i>${escapeHtml(item.scope_label)}</span>`;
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

(() => {
    const scopeEl    = document.getElementById('sqlExportScope');
    const fullEl     = document.getElementById('sqlModeFull');
    const dataOnlyEl = document.getElementById('sqlModeDataOnly');
    const hintEl     = document.getElementById('sqlExportModeHint');
    if (!scopeEl || !fullEl || !dataOnlyEl || !hintEl) return;

    function syncSqlExportMode() {
        const isGlobal = scopeEl.value === 'all';
        fullEl.disabled = !isGlobal;
        if (!isGlobal) {
            dataOnlyEl.checked = true;
            hintEl.innerHTML = 'Los respaldos filtrados exportan únicamente datos (<code>INSERT IGNORE</code>) sin <code>DROP/CREATE TABLE</code>.';
            return;
        }
        if (dataOnlyEl.checked) {
            hintEl.innerHTML = 'Omite la estructura de tablas y genera solo <code>INSERT IGNORE INTO</code> de toda la base de datos.';
        } else {
            hintEl.innerHTML = 'Incluye <code>DROP TABLE</code>, <code>CREATE TABLE</code> e <code>INSERT INTO</code> de toda la base de datos.';
        }
    }

    scopeEl.addEventListener('change', syncSqlExportMode);
    fullEl.addEventListener('change', syncSqlExportMode);
    dataOnlyEl.addEventListener('change', syncSqlExportMode);
    syncSqlExportMode();
})();

(() => {
    const audiosCard = document.getElementById('hmSongAudiosCard');
    if (!audiosCard) return;

    let activeAbortCtrl = null;

    async function loadAudiosForScope(selectedValue, fallbackForm) {
        if (activeAbortCtrl) {
            activeAbortCtrl.abort();
        }
        activeAbortCtrl = new AbortController();

        audiosCard.querySelectorAll('audio').forEach((a) => {
            try { a.pause(); } catch {}
        });

        const url = new URL(window.location.href);
        url.hash = '';
        if (selectedValue) {
            url.searchParams.set('audio_church_id', selectedValue);
        } else {
            url.searchParams.delete('audio_church_id');
        }

        const selectEl = audiosCard.querySelector('#audioChurchFilterSelect');
        if (selectEl) selectEl.disabled = true;
        audiosCard.style.opacity = '0.6';
        audiosCard.style.transition = 'opacity 0.15s ease';

        try {
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeAbortCtrl.signal,
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);

            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextCard = doc.getElementById('hmSongAudiosCard');
            if (!nextCard) throw new Error('Missing card');

            audiosCard.innerHTML = nextCard.innerHTML;
            if (typeof window.hmInitAudioPlayers === 'function') {
                window.hmInitAudioPlayers(audiosCard);
            }
            window.history.replaceState(null, '', url.pathname + url.search);

            document.querySelectorAll('form input[name="audio_church_id"]').forEach((inp) => {
                if (!audiosCard.contains(inp)) inp.value = selectedValue;
            });
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            if (fallbackForm) fallbackForm.submit();
        } finally {
            audiosCard.style.opacity = '';
        }
    }

    audiosCard.addEventListener('change', (e) => {
        const selectEl = e.target && e.target.closest ? e.target.closest('#audioChurchFilterSelect') : null;
        if (!selectEl) return;
        loadAudiosForScope(selectEl.value, selectEl.form);
    });

    audiosCard.addEventListener('submit', (e) => {
        if (e.target && e.target.id === 'audioChurchFilterForm') {
            e.preventDefault();
            const selectEl = e.target.querySelector('#audioChurchFilterSelect');
            if (selectEl) loadAudiosForScope(selectEl.value, e.target);
        }
    });
})();

// Tabs responsivas de Configuraciones (cambian automáticamente a dropdown si no caben en una fila)
(function () {
    const wrap       = document.getElementById('hmSettingsTabsWrap');
    const navList    = document.getElementById('hmSettingsTabsNav');
    const ddLabel    = document.getElementById('hmSettingsDropdownLabel');
    const tabContent = document.getElementById('hmSettingsTabContent');
    if (!wrap || !navList || !tabContent) return;

    const STORAGE_KEY = 'hm_settings_active_tab';
    const tabBtns     = Array.from(navList.querySelectorAll('[data-settings-tab]'));
    const ddItems     = Array.from(wrap.querySelectorAll('.hm-settings-dropdown-item[data-settings-tab]'));
    const panes       = Array.from(tabContent.querySelectorAll('[data-settings-pane]'));
    const validIds    = new Set(panes.map((p) => p.dataset.settingsPane));
    if (!validIds.size) return;

    function activateTab(tabId, persist = true) {
        const targetId = validIds.has(tabId) ? tabId : panes[0].dataset.settingsPane;

        tabBtns.forEach((btn) => {
            const isActive = btn.dataset.settingsTab === targetId;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        let activeBtn = null;
        ddItems.forEach((item) => {
            const isActive = item.dataset.settingsTab === targetId;
            item.classList.toggle('active', isActive);
            const chk = item.querySelector('.hm-settings-check');
            if (chk) chk.classList.toggle('invisible', !isActive);
            if (isActive) activeBtn = item;
        });

        if (ddLabel && activeBtn) {
            const iconEl  = activeBtn.querySelector('i.bi:not(.hm-settings-check)');
            const textEl  = activeBtn.querySelector('span > span');
            const badgeEl = activeBtn.querySelector('.hm-badge-count');
            const iconCls = iconEl ? iconEl.className : 'bi bi-sliders';
            const labelTx = textEl ? textEl.textContent : '';
            const badgeHt = badgeEl ? `<span class="badge hm-badge-count">${badgeEl.textContent}</span>` : '';
            ddLabel.innerHTML = `<i class="${iconCls} text-primary"></i><span class="fw-semibold">${labelTx}</span>${badgeHt}`;
        }

        panes.forEach((pane) => {
            const isActive = pane.dataset.settingsPane === targetId;
            pane.classList.toggle('show', isActive);
            pane.classList.toggle('active', isActive);
        });

        if (persist) {
            try { sessionStorage.setItem(STORAGE_KEY, targetId); } catch {}
            try {
                const newHash = `#tab-${targetId}`;
                if (window.location.hash !== newHash) {
                    window.history.replaceState(null, '', window.location.pathname + window.location.search + newHash);
                }
            } catch {}
        }
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => activateTab(btn.dataset.settingsTab, true));
    });
    ddItems.forEach((item) => {
        item.addEventListener('click', () => activateTab(item.dataset.settingsTab, true));
    });

    function syncResponsiveMode() {
        if (window.innerWidth < 768) {
            wrap.classList.add('is-dropdown-mode');
            return;
        }
        wrap.classList.add('is-measuring');
        wrap.classList.remove('is-dropdown-mode');
        const available = wrap.clientWidth;
        const needed    = navList.scrollWidth;
        wrap.classList.remove('is-measuring');
        if (needed > available + 2) {
            wrap.classList.add('is-dropdown-mode');
        } else {
            wrap.classList.remove('is-dropdown-mode');
        }
    }

    // Restaurar pestaña desde hash (#tab-xxx) o sessionStorage
    let initialTab = '';
    const hashMatch = window.location.hash.match(/^#tab-([a-z0-9_-]+)$/i);
    if (hashMatch && validIds.has(hashMatch[1])) {
        initialTab = hashMatch[1];
    } else {
        try {
            const saved = sessionStorage.getItem(STORAGE_KEY) || '';
            if (validIds.has(saved)) initialTab = saved;
        } catch {}
    }
    if (initialTab) {
        activateTab(initialTab, false);
    }

    syncResponsiveMode();
    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(syncResponsiveMode);
        ro.observe(wrap);
    }
    window.addEventListener('resize', syncResponsiveMode);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncResponsiveMode);
    }
})();

</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

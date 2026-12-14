<?php
$scriptDir            = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl              = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isAdmin              = isset($isAdmin) ? (bool) $isAdmin : \App\Core\Auth::hasRole(['Administrador']);
$isSuperAdmin         = !empty($isSuperAdmin);
$isViewer             = isset($isViewer) ? (bool) $isViewer : !\App\Core\Auth::hasRole(['Administrador', 'Editor']);
$isSuperPersonalScope = !empty($isSuperPersonalScope);
$activeChurchId       = $activeChurchId ?? null;
$isGlobalView         = $isSuperAdmin && !$isSuperPersonalScope && $activeChurchId === null;

$stats           = $stats ?? [];
$totalSongs      = (int) ($stats['total_songs'] ?? 0);
$songsWithAudio  = (int) ($stats['songs_with_audio'] ?? 0);
$songsWithVideo  = (int) ($stats['songs_with_video'] ?? 0);
$diskUsage       = is_array($stats['disk_usage'] ?? null) ? $stats['disk_usage'] : [];
$diskBytes       = (int) ($diskUsage['bytes'] ?? 0);
$diskFiles       = (int) ($diskUsage['files'] ?? 0);
$diskAudiosBytes = (int) ($diskUsage['audios_bytes'] ?? 0);
$diskAudiosFiles = (int) ($diskUsage['audios_files'] ?? 0);
$diskMediaBytes  = (int) ($diskUsage['backgrounds_bytes'] ?? 0) + (int) ($diskUsage['screensavers_bytes'] ?? 0);
$diskMediaFiles  = (int) ($diskUsage['backgrounds_files'] ?? 0) + (int) ($diskUsage['screensavers_files'] ?? 0);
$diskTooltip     = 'Audios: ' . \App\Services\HostingStatusService::formatBytes($diskAudiosBytes)
    . ' (' . number_format($diskAudiosFiles) . ') · Fondos/Salvapantallas: '
    . \App\Services\HostingStatusService::formatBytes($diskMediaBytes)
    . ' (' . number_format($diskMediaFiles) . ')';
$totalAuthors    = (int) ($stats['total_authors'] ?? 0);
$totalUsers      = (int) ($stats['total_users'] ?? 0);
$totalTags              = (int) ($stats['total_tags'] ?? 0);
$totalChurches          = (int) ($stats['total_churches'] ?? 0);
$churchesWithLicense    = (int) ($stats['churches_with_license'] ?? 0);
$churchesWithoutLicense = (int) ($stats['churches_without_license'] ?? 0);
$totalViews             = (int) ($stats['total_views'] ?? 0);
$viewsAvailable  = (bool) ($stats['views_available'] ?? false);
$byType          = $stats['by_type'] ?? [];
$byTone          = $stats['by_tone'] ?? [];
$topViewed       = $stats['top_viewed'] ?? [];
$recentSongs     = $stats['recent_songs'] ?? [];
$byChurch        = $stats['by_church'] ?? [];
$personalSummary = $stats['personal_summary'] ?? null;

$globalTableDiskBytes = 0;
foreach ($byChurch as $chTmp) {
    $globalTableDiskBytes += (int) ($chTmp['disk_bytes'] ?? 0);
}
if (!empty($personalSummary)) {
    $globalTableDiskBytes += (int) ($personalSummary['disk_bytes'] ?? 0);
}

// Colores para el gráfico de dona (por tipo de canción)
$palette = ['#4f46e5', '#10b981', '#f59e0b', '#0ea5e9', '#ec4899', '#8b5cf6', '#14b8a6', '#f97316'];
$donutSegments = [];
$donutTotal = array_sum(array_map(static fn(array $r): int => (int) $r['total'], $byType));
$circumference = 2 * M_PI * 52; // r = 52
$offset = 0.0;

foreach ($byType as $idx => $row) {
    $count = (int) $row['total'];
    $pct   = $donutTotal > 0 ? ($count / $donutTotal) * 100 : 0.0;
    $dash  = $donutTotal > 0 ? ($count / $donutTotal) * $circumference : 0.0;
    $color = $palette[$idx % count($palette)];

    $donutSegments[] = [
        'nombre' => (string) $row['nombre'],
        'total'  => $count,
        'pct'    => $pct,
        'dash'   => $dash,
        'offset' => $offset,
        'color'  => $color,
    ];
    $offset += $dash;
}

$maxViews = !empty($topViewed) ? max(1, (int) $topViewed[0]['vistas']) : 1;
$maxTone  = !empty($byTone) ? max(1, (int) $byTone[0]['total']) : 1;

ob_start();
?>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title d-flex flex-wrap align-items-center gap-2">
            <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>Estadísticas</span>
            <?php if ($isGlobalView): ?>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal" style="font-size: 0.72rem;">
                    <i class="bi bi-globe2 me-1"></i>Global · <?= number_format($totalChurches) ?> <?= $totalChurches === 1 ? 'iglesia activa' : 'iglesias activas' ?> + Personales
                </span>
            <?php elseif ($isSuperPersonalScope): ?>
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal" style="font-size: 0.72rem;">
                    <i class="bi bi-person-fill me-1"></i>Espacios Personales
                </span>
            <?php elseif (!empty($isPersonal)): ?>
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal" style="font-size: 0.72rem;">
                    <i class="bi bi-person-fill me-1"></i>Mi Espacio Personal
                </span>
            <?php elseif (!empty($activeChurchName)): ?>
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal" style="font-size: 0.72rem;">
                    <i class="bi bi-buildings me-1"></i><?= htmlspecialchars((string) $activeChurchName, ENT_QUOTES, 'UTF-8') ?>
                </span>
            <?php endif; ?>
        </h1>
    </div>
</div>

<!-- Fila 1: Tarjetas KPI principales -->
<div class="row <?= $isViewer ? 'row-cols-1 row-cols-sm-3' : 'row-cols-2 row-cols-md-4' ?> g-3 mb-4">
    <div class="col">
        <div class="card hm-kpi-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="hm-kpi-icon bg-primary-subtle text-primary">
                    <i class="bi bi-music-note-list"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-muted small">Total Canciones</div>
                    <div class="h4 fw-bold mb-0"><?= number_format($totalSongs) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col">
        <div class="card hm-kpi-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="hm-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="bi bi-mic-fill"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-muted small">Autores / Intérpretes</div>
                    <div class="h4 fw-bold mb-0"><?= number_format($totalAuthors) ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$isViewer): ?>
        <div class="col">
            <div class="card hm-kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="hm-kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small">Total de Usuarios</div>
                        <div class="h4 fw-bold mb-0"><?= number_format($totalUsers) ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="col">
        <div class="card hm-kpi-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="hm-kpi-icon bg-secondary-subtle text-secondary-emphasis">
                    <i class="bi bi-hash"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-muted small">Total de Tags</div>
                    <div class="h4 fw-bold mb-0"><?= number_format($totalTags) ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$isViewer): ?>
        <div class="col">
            <div class="card hm-kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="hm-kpi-icon bg-info-subtle text-info-emphasis">
                        <i class="bi bi-eye"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small">Vistas Totales</div>
                        <div class="h4 fw-bold mb-0"><?= number_format($totalViews) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card hm-kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="hm-kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-volume-up-fill"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small">Canciones con Audio</div>
                        <div class="h4 fw-bold mb-0"><?= number_format($songsWithAudio) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card hm-kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="hm-kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-play-btn-fill"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small">Canciones con Video</div>
                        <div class="h4 fw-bold mb-0"><?= number_format($songsWithVideo) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card hm-kpi-card h-100" title="<?= htmlspecialchars($diskTooltip, ENT_QUOTES, 'UTF-8') ?>">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="hm-kpi-icon bg-secondary-subtle text-secondary-emphasis">
                        <i class="bi bi-hdd-fill"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small">Espacio en Disco</div>
                        <div class="h4 fw-bold mb-0 text-nowrap"><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes($diskBytes), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-muted" style="font-size: 0.72rem;"><?= number_format($diskFiles) ?> <?= $diskFiles === 1 ? 'archivo' : 'archivos' ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($isGlobalView && (!empty($byChurch) || !empty($personalSummary))): ?>
<?php
$totalRegisteredChurches = count($byChurch);
$personalCcliValue       = trim((string) ($personalSummary['ccli_numero'] ?? ''));
$personalUsersCount      = (int) ($personalSummary['total_users'] ?? 0);
?>
<!-- Resumen de Licencias CCLI (solo Super Administrador en vista global) -->
<div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
    <div class="col">
        <div class="card hm-kpi-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="hm-kpi-icon bg-success-subtle text-success">
                    <i class="bi bi-shield-check"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-muted small">Iglesias con Licencia</div>
                    <div class="h4 fw-bold mb-0"><?= number_format($churchesWithLicense) ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">de <?= number_format($totalRegisteredChurches) ?> <?= $totalRegisteredChurches === 1 ? 'iglesia registrada' : 'iglesias registradas' ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card hm-kpi-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="hm-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="bi bi-shield-exclamation"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-muted small">Iglesias sin Licencia</div>
                    <div class="h4 fw-bold mb-0"><?= number_format($churchesWithoutLicense) ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">de <?= number_format($totalRegisteredChurches) ?> <?= $totalRegisteredChurches === 1 ? 'iglesia registrada' : 'iglesias registradas' ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card hm-kpi-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="hm-kpi-icon <?= $personalCcliValue !== '' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                    <i class="bi bi-person-check"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-muted small">Espacios Personales</div>
                    <div class="h6 fw-bold mb-0 text-truncate">
                        <?php if ($personalCcliValue !== ''): ?>
                            <span class="text-success">Con licencia</span> <span class="font-monospace small text-muted">#<?= htmlspecialchars($personalCcliValue, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php else: ?>
                            <span class="text-muted">Sin licencia</span>
                        <?php endif; ?>
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;"><?= number_format($personalUsersCount) ?> <?= $personalUsersCount === 1 ? 'cuenta personal' : 'cuentas personales' ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Resumen comparativo por Iglesia y Espacios Personales (solo Super Administrador en vista global) -->
<div class="card mb-4">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="d-inline-flex align-items-center gap-2">
            <span><i class="bi bi-buildings me-2 text-primary"></i>Estadísticas por Iglesia y Espacios Personales</span>
            <span class="badge hm-badge-count"><?= count($byChurch) + (!empty($personalSummary) ? 1 : 0) ?></span>
        </span>
        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal" style="font-size: 0.75rem;">
            <i class="bi bi-hdd me-1"></i>Total disco: <?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes($globalTableDiskBytes), ENT_QUOTES, 'UTF-8') ?>
        </span>
    </div>
    <div class="table-responsive hm-table-scroll">
        <table class="table table-hover align-middle mb-0 hm-list-table hm-list-table-md">
            <thead>
                <tr>
                    <th>Espacio / Iglesia</th>
                    <th class="text-center">Licencia CCLI</th>
                    <th class="text-center">Canciones</th>
                    <th class="text-center">Autores</th>
                    <th class="text-center">Usuarios</th>
                    <th class="text-center">Vistas</th>
                    <th class="text-center">Espacio en Disco</th>
                    <th class="text-end">Ver en foco</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($byChurch as $ch): ?>
                    <?php
                    $chCcli      = trim((string) ($ch['ccli_numero'] ?? ''));
                    $chDiskBytes = (int) ($ch['disk_bytes'] ?? 0);
                    $chDiskFiles = (int) ($ch['disk_files'] ?? 0);
                    $chDiskTip   = 'Audios: ' . \App\Services\HostingStatusService::formatBytes((int) ($ch['disk_audios_bytes'] ?? 0))
                        . ' (' . number_format((int) ($ch['disk_audios_files'] ?? 0)) . ') · Fondos/Salvapantallas: '
                        . \App\Services\HostingStatusService::formatBytes((int) ($ch['disk_media_bytes'] ?? 0))
                        . ' (' . number_format((int) ($ch['disk_media_files'] ?? 0)) . ')';
                    ?>
                    <tr>
                        <td class="fw-semibold">
                            <i class="bi bi-buildings me-1 text-primary opacity-75"></i>
                            <?= htmlspecialchars((string) $ch['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            <?php if ((int) ($ch['activo'] ?? 1) === 0): ?>
                                <span class="badge hm-badge-status hm-badge-inactive ms-1">Inactiva</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center text-nowrap">
                            <?php if ($chCcli !== ''): ?>
                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle font-monospace fw-normal">
                                    <i class="bi bi-shield-check me-1"></i>#<?= htmlspecialchars($chCcli, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal">
                                    Sin licencia
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle"><?= number_format((int) $ch['total_songs']) ?></span></td>
                        <td class="text-center small text-muted"><?= number_format((int) $ch['total_authors']) ?></td>
                        <td class="text-center small text-muted"><?= number_format((int) $ch['total_users']) ?></td>
                        <td class="text-center small"><i class="bi bi-eye me-1 text-primary"></i><?= number_format((int) $ch['total_views']) ?></td>
                        <td class="text-center small text-nowrap" title="<?= htmlspecialchars($chDiskTip, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($chDiskBytes > 0): ?>
                                <span class="fw-semibold"><i class="bi bi-hdd me-1 text-secondary"></i><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes($chDiskBytes), ENT_QUOTES, 'UTF-8') ?></span>
                                <div class="text-muted" style="font-size: 0.7rem;"><?= number_format($chDiskFiles) ?> <?= $chDiskFiles === 1 ? 'archivo' : 'archivos' ?></div>
                            <?php else: ?>
                                <span class="text-muted">0 B</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <form action="<?= htmlspecialchars($baseUrl . '/switch-church-scope', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="d-inline">
                                <?= \App\Core\Csrf::field() ?>
                                <input type="hidden" name="church_id" value="<?= (int) $ch['id'] ?>">
                                <input type="hidden" name="return_to" value="/estadisticas">
                                <button type="submit" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.78rem;">
                                    <i class="bi bi-funnel me-1"></i>Filtrar
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!empty($personalSummary)): ?>
                    <?php
                    $psCcli      = trim((string) ($personalSummary['ccli_numero'] ?? ''));
                    $psDiskBytes = (int) ($personalSummary['disk_bytes'] ?? 0);
                    $psDiskFiles = (int) ($personalSummary['disk_files'] ?? 0);
                    $psDiskTip   = 'Audios: ' . \App\Services\HostingStatusService::formatBytes((int) ($personalSummary['disk_audios_bytes'] ?? 0))
                        . ' (' . number_format((int) ($personalSummary['disk_audios_files'] ?? 0)) . ') · Fondos/Salvapantallas: '
                        . \App\Services\HostingStatusService::formatBytes((int) ($personalSummary['disk_media_bytes'] ?? 0))
                        . ' (' . number_format((int) ($personalSummary['disk_media_files'] ?? 0)) . ')';
                    ?>
                    <tr>
                        <td class="fw-semibold">
                            <i class="bi bi-person-fill me-1 text-success"></i>Espacios Personales
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal ms-1" style="font-size: 0.68rem;">Cuentas privadas</span>
                        </td>
                        <td class="text-center text-nowrap">
                            <?php if ($psCcli !== ''): ?>
                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle font-monospace fw-normal"
                                      data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Parámetro CCLI compartido del ámbito Espacios Personales">
                                    <i class="bi bi-shield-check me-1"></i>#<?= htmlspecialchars($psCcli, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal"
                                      data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Parámetro CCLI compartido del ámbito Espacios Personales">
                                    Sin licencia
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><?= number_format((int) ($personalSummary['total_songs'] ?? 0)) ?></span></td>
                        <td class="text-center small text-muted"><?= number_format((int) ($personalSummary['total_authors'] ?? 0)) ?></td>
                        <td class="text-center small text-muted"><?= number_format((int) ($personalSummary['total_users'] ?? 0)) ?></td>
                        <td class="text-center small"><i class="bi bi-eye me-1 text-primary"></i><?= number_format((int) ($personalSummary['total_views'] ?? 0)) ?></td>
                        <td class="text-center small text-nowrap" title="<?= htmlspecialchars($psDiskTip, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($psDiskBytes > 0): ?>
                                <span class="fw-semibold"><i class="bi bi-hdd me-1 text-secondary"></i><?= htmlspecialchars(\App\Services\HostingStatusService::formatBytes($psDiskBytes), ENT_QUOTES, 'UTF-8') ?></span>
                                <div class="text-muted" style="font-size: 0.7rem;"><?= number_format($psDiskFiles) ?> <?= $psDiskFiles === 1 ? 'archivo' : 'archivos' ?></div>
                            <?php else: ?>
                                <span class="text-muted">0 B</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <form action="<?= htmlspecialchars($baseUrl . '/switch-church-scope', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="d-inline">
                                <?= \App\Core\Csrf::field() ?>
                                <input type="hidden" name="church_id" value="personal">
                                <input type="hidden" name="return_to" value="/estadisticas">
                                <button type="submit" class="btn btn-outline-success btn-sm py-0 px-2" style="font-size: 0.78rem;">
                                    <i class="bi bi-funnel me-1"></i>Filtrar
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Fila 2: Gráfico por Tipo de Canción + Top Más Vistas -->
<div class="row g-4 mb-4">
    <!-- Gráfico Donut por Tipo -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="d-inline-flex align-items-center gap-2">
                    <span><i class="bi bi-pie-chart me-2 text-primary"></i>Distribución por Tipo</span>
                    <span class="badge hm-badge-count"><?= count($byType) ?></span>
                </span>
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                <?php if ($donutTotal === 0): ?>
                    <p class="text-center text-muted small my-4">Aún no hay canciones registradas para graficar.</p>
                <?php else: ?>
                    <div class="d-flex flex-column flex-sm-row align-items-center gap-4">
                        <div class="position-relative flex-shrink-0" style="width: 150px; height: 150px;">
                            <svg viewBox="0 0 140 140" class="hm-donut-svg" role="img" aria-label="Gráfico de canciones por tipo">
                                <circle cx="70" cy="70" r="52" fill="none" stroke="#f1f5f9" stroke-width="20"></circle>
                                <?php foreach ($donutSegments as $seg): ?>
                                    <?php if ($seg['total'] > 0): ?>
                                        <circle cx="70" cy="70" r="52"
                                                fill="none"
                                                stroke="<?= $seg['color'] ?>"
                                                stroke-width="20"
                                                stroke-dasharray="<?= number_format($seg['dash'], 2, '.', '') ?> <?= number_format($circumference, 2, '.', '') ?>"
                                                stroke-dashoffset="-<?= number_format($seg['offset'], 2, '.', '') ?>"
                                                transform="rotate(-90 70 70)">
                                            <title><?= htmlspecialchars($seg['nombre'], ENT_QUOTES, 'UTF-8') ?>: <?= $seg['total'] ?></title>
                                        </circle>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </svg>
                            <div class="position-absolute top-50 start-50 translate-middle text-center">
                                <div class="h5 fw-bold mb-0"><?= $donutTotal ?></div>
                                <div class="text-muted" style="font-size: 0.7rem;">Total</div>
                            </div>
                        </div>

                        <div class="flex-grow-1 w-100">
                            <?php foreach ($donutSegments as $seg): ?>
                                <div class="d-flex justify-content-between align-items-center py-1 small">
                                    <span class="d-inline-flex align-items-center gap-2">
                                        <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background-color: <?= $seg['color'] ?>;"></span>
                                        <span class="fw-medium"><?= htmlspecialchars($seg['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                    <span class="text-muted">
                                        <strong class="text-dark"><?= $seg['total'] ?></strong>
                                        <span class="ms-1">(<?= number_format($seg['pct'], 1) ?>%)</span>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Canciones Más Vistas -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-fire me-2 text-danger"></i>Top 10 · Canciones Más Vistas</span>
                <span class="small text-muted">Al abrir proyector</span>
            </div>
            <div class="card-body">
                <?php if (!$viewsAvailable): ?>
                    <div class="alert alert-warning py-2 small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Agrega la columna <code>vistas</code> en la tabla <code>cancion</code> para activar el contador de reproducciones.
                    </div>
                <?php elseif (empty($topViewed)): ?>
                    <p class="text-center text-muted small my-4">No hay canciones registradas aún.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($topViewed as $idx => $item): ?>
                            <?php
                            $views = (int) $item['vistas'];
                            $widthPct = $totalViews > 0 ? round(($views / $maxViews) * 100) : 0;
                            ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1 small">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="text-muted fw-semibold"><?= $idx + 1 ?>.</span>
                                        <span class="hm-code-badge"><?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($isSuperAdmin): ?>
                                            <span class="text-dark fw-semibold text-truncate">
                                                <?= htmlspecialchars(\App\Core\TextFormat::songTitle((string) $item['titulo']), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php else: ?>
                                            <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . $item['id'], ENT_QUOTES, 'UTF-8') ?>"
                                               class="text-decoration-none text-dark fw-semibold text-truncate">
                                                <?= htmlspecialchars(\App\Core\TextFormat::songTitle((string) $item['titulo']), ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($isGlobalView): ?>
                                            <?php if (!empty($item['iglesia_nombre'])): ?>
                                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal flex-shrink-0" style="font-size: 0.68rem;">
                                                    <?= htmlspecialchars((string) $item['iglesia_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal flex-shrink-0" style="font-size: 0.68rem;">
                                                    <i class="bi bi-person-fill me-1"></i>Personal
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge rounded-pill text-bg-light border text-nowrap">
                                        <i class="bi bi-eye me-1 text-primary"></i><?= number_format($views) ?>
                                    </span>
                                </div>
                                <div class="hm-bar-track">
                                    <div class="hm-bar-fill" style="width: <?= $widthPct ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Fila 3: Tonos más usados + Últimas canciones ingresadas -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-music-note me-2 text-info"></i>Tonos Más Usados
            </div>
            <div class="card-body">
                <?php if (empty($byTone)): ?>
                    <p class="text-center text-muted small my-3">Aún no hay canciones con tono asignado.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($byTone as $tRow): ?>
                            <?php $pctTone = round(((int) $tRow['total'] / $maxTone) * 100); ?>
                            <div class="d-flex align-items-center gap-2 small">
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle" style="min-width: 48px;">
                                    <?= htmlspecialchars($tRow['tono'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <div class="hm-bar-track flex-grow-1">
                                    <div class="hm-bar-fill hm-bar-info" style="width: <?= $pctTone ?>%;"></div>
                                </div>
                                <span class="fw-semibold text-dark" style="min-width: 28px; text-align: right;"><?= (int) $tRow['total'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-clock-history me-2 text-success"></i>Últimas Canciones Ingresadas
            </div>
            <div class="table-responsive hm-table-scroll">
                <table class="table table-sm align-middle mb-0 hm-list-table hm-list-table-sm">
                    <tbody>
                        <?php if (empty($recentSongs)): ?>
                            <tr>
                                <td class="text-center text-muted small py-3">Sin registros recientes.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentSongs as $rs): ?>
                                <tr>
                                    <td class="text-nowrap" style="width: 78px;">
                                        <span class="hm-code-badge"><?= htmlspecialchars($rs['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td>
                                        <?php if ($isSuperAdmin): ?>
                                            <span class="text-dark fw-semibold small">
                                                <?= htmlspecialchars(\App\Core\TextFormat::songTitle((string) $rs['titulo']), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php else: ?>
                                            <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . $rs['id'], ENT_QUOTES, 'UTF-8') ?>"
                                               class="text-decoration-none text-dark fw-semibold small">
                                                <?= htmlspecialchars(\App\Core\TextFormat::songTitle((string) $rs['titulo']), ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($isGlobalView): ?>
                                            <?php if (!empty($rs['iglesia_nombre'])): ?>
                                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal ms-1" style="font-size: 0.68rem;">
                                                    <?= htmlspecialchars((string) $rs['iglesia_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal ms-1" style="font-size: 0.68rem;">
                                                    <i class="bi bi-person-fill me-1"></i>Personal
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <span class="badge rounded-pill text-bg-light border text-secondary">
                                            <?= htmlspecialchars($rs['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($isSuperAdmin): ?>
<!-- Fila 4: Estado Actual de las Tablas (solo Super Administrador) -->
<div class="card">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="d-inline-flex align-items-center gap-2">
            <span><i class="bi bi-table me-2 text-primary"></i>Estado Actual de las Tablas</span>
            <span class="badge hm-badge-count"><?= count($summary) ?></span>
        </span>
        <a href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-sm text-nowrap">
            <i class="bi bi-gear me-1"></i>Ir a Configuraciones
        </a>
    </div>
    <div class="table-responsive hm-table-scroll">
        <table class="table table-sm align-middle mb-0 hm-list-table">
            <thead>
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
                            <span class="badge hm-badge-count"><?= number_format((int) $item['rows']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

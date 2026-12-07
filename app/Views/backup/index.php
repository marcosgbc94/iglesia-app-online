<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isAdmin   = isset($isAdmin) ? (bool) $isAdmin : \App\Core\Auth::hasRole(['Administrador']);

$stats          = $stats ?? [];
$totalSongs     = (int) ($stats['total_songs'] ?? 0);
$totalAuthors   = (int) ($stats['total_authors'] ?? 0);
$totalUsers     = (int) ($stats['total_users'] ?? 0);
$totalTags      = (int) ($stats['total_tags'] ?? 0);
$totalViews     = (int) ($stats['total_views'] ?? 0);
$viewsAvailable = (bool) ($stats['views_available'] ?? false);
$byType         = $stats['by_type'] ?? [];
$byTone         = $stats['by_tone'] ?? [];
$topViewed      = $stats['top_viewed'] ?? [];
$recentSongs    = $stats['recent_songs'] ?? [];
$userActivity   = $stats['user_activity'] ?? [];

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

<div class="mb-3">
    <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm" title="Volver al Himnario" aria-label="Volver al Himnario">
        <i class="bi bi-arrow-left"></i>
    </a>
</div>

<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Estadísticas</h1>
        <p class="text-muted small mb-0"><?= $isAdmin ? 'Resumen general del Himnario, actividad de proyección y estado de las tablas.' : 'Resumen general del Himnario y actividad de proyección.' ?></p>
    </div>
</div>

<!-- Fila 1: Tarjetas KPI principales -->
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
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
</div>

<!-- Fila 2: Gráfico por Tipo de Canción + Top Más Vistas -->
<div class="row g-4 mb-4">
    <!-- Gráfico Donut por Tipo -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-pie-chart me-2 text-primary"></i>Distribución por Tipo</span>
                <span class="small text-muted"><?= count($byType) ?> tipos</span>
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
                                        <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . $item['id'], ENT_QUOTES, 'UTF-8') ?>"
                                           class="text-decoration-none text-dark fw-semibold text-truncate">
                                            <?= htmlspecialchars(\App\Core\TextFormat::songTitle((string) $item['titulo']), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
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
                                        <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . $rs['id'], ENT_QUOTES, 'UTF-8') ?>"
                                           class="text-decoration-none text-dark fw-semibold small">
                                            <?= htmlspecialchars(\App\Core\TextFormat::songTitle((string) $rs['titulo']), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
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

<!-- Fila 4: Estadísticas individuales por Usuario -->
<?php if (!empty($userActivity)): ?>
<?php
$currentUserId = \App\Core\Auth::id();
$defaultUserId = (int) $userActivity[0]['id'];
if ($currentUserId !== null) {
    foreach ($userActivity as $uaItem) {
        if ((int) $uaItem['id'] === $currentUserId) {
            $defaultUserId = $currentUserId;
            break;
        }
    }
}
?>
<div class="mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-person-lines-fill me-2 text-primary"></i><?= $isAdmin ? 'Estadísticas por Usuario' : 'Mi Actividad' ?>
        </h2>
        <?php if ($isAdmin): ?>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <label for="userStatsSelect" class="small text-muted text-nowrap mb-0">Ver usuario:</label>
                <select id="userStatsSelect" class="form-select form-select-sm" style="min-width: 240px; max-width: 360px;" aria-label="Seleccionar usuario">
                    <?php foreach ($userActivity as $uaOpt): ?>
                        <option value="<?= (int) $uaOpt['id'] ?>" <?= ((int) $uaOpt['id'] === $defaultUserId) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($uaOpt['nombre'], ENT_QUOTES, 'UTF-8') ?> (@<?= htmlspecialchars($uaOpt['usuario'], ENT_QUOTES, 'UTF-8') ?>) · <?= htmlspecialchars($uaOpt['rol_nombre'], ENT_QUOTES, 'UTF-8') ?><?= ((int) $uaOpt['activo'] !== 1) ? ' [Inactivo]' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="badge rounded-pill text-bg-light border text-secondary text-nowrap"><?= count($userActivity) ?> usuarios</span>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <?php foreach ($userActivity as $ua): ?>
            <?php
            $lastLogin = \App\Core\TextFormat::relativeTime($ua['ultimo_ingreso'] ?? null);
            $uSongs    = $ua['songs'] ?? [];
            $isHidden  = $isAdmin && ((int) $ua['id'] !== $defaultUserId);
            ?>
            <div class="<?= $isAdmin ? 'hm-user-stat-panel' : '' ?>"
                 <?= $isAdmin ? 'data-user-id="' . (int) $ua['id'] . '"' : '' ?>
                 <?= $isHidden ? 'hidden' : '' ?>>
                <div class="card h-100 d-flex flex-column">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">
                                <i class="bi bi-person-circle me-1 text-primary"></i><?= htmlspecialchars($ua['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="small text-muted font-monospace">@<?= htmlspecialchars($ua['usuario'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge rounded-pill text-bg-light border text-secondary"><?= htmlspecialchars($ua['rol_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ((int) $ua['activo'] === 1): ?>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Inactivo</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($isAdmin): ?>
                            <a href="<?= htmlspecialchars($baseUrl . '/users/edit/' . (int) $ua['id'], ENT_QUOTES, 'UTF-8') ?>"
                               class="btn btn-outline-primary btn-sm text-nowrap">
                                <i class="bi bi-pencil-square me-1"></i>Editar usuario
                            </a>
                        <?php elseif (\App\Core\Auth::id() !== null && (int) $ua['id'] === \App\Core\Auth::id()): ?>
                            <a href="<?= htmlspecialchars($baseUrl . '/profile', ENT_QUOTES, 'UTF-8') ?>"
                               class="btn btn-outline-primary btn-sm text-nowrap">
                                <i class="bi bi-pencil-square me-1"></i>Editar perfil
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="card-body d-flex flex-column gap-3">
                        <!-- Métricas resumidas del usuario -->
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div class="border rounded-3 p-2 h-100 bg-light bg-opacity-50">
                                    <div class="text-muted" style="font-size: 0.72rem;">Último ingreso</div>
                                    <div class="fw-semibold small mt-1">
                                        <?php if ($lastLogin['relative'] !== ''): ?>
                                            <span data-bs-toggle="tooltip"
                                                  data-bs-placement="top"
                                                  title="<?= htmlspecialchars($lastLogin['exact'], ENT_QUOTES, 'UTF-8') ?>"
                                                  style="cursor: help; text-decoration: underline dotted;">
                                                <?= htmlspecialchars($lastLogin['relative'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded-3 p-2 h-100 bg-light bg-opacity-50">
                                    <div class="text-muted" style="font-size: 0.72rem;">Cambios</div>
                                    <div class="fw-bold text-primary mt-1"><?= number_format((int) $ua['cambios']) ?></div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded-3 p-2 h-100 bg-light bg-opacity-50">
                                    <div class="text-muted" style="font-size: 0.72rem;">Ingresos</div>
                                    <div class="fw-bold text-info-emphasis mt-1"><?= number_format((int) $ua['ingresos']) ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Listado de canciones creadas y/o editadas -->
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-muted">
                                    <i class="bi bi-music-note-beamed me-1"></i>Canciones creadas / editadas
                                </span>
                                <span class="badge rounded-pill text-bg-light border text-secondary"><?= count($uSongs) ?></span>
                            </div>
                            <?php if (empty($uSongs)): ?>
                                <div class="border rounded-3 text-center text-muted small py-3">
                                    Sin canciones creadas o editadas aún.
                                </div>
                            <?php else: ?>
                                <div class="border rounded-3" style="max-height: 220px; overflow-y: auto;">
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($uSongs as $us): ?>
                                            <div class="list-group-item py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                                                <div class="d-flex align-items-center gap-2 min-w-0">
                                                    <span class="hm-code-badge flex-shrink-0"><?= htmlspecialchars($us['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . (int) $us['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                       class="text-decoration-none text-dark fw-semibold small text-truncate">
                                                        <?= htmlspecialchars(\App\Core\TextFormat::songTitle((string) $us['titulo']), ENT_QUOTES, 'UTF-8') ?>
                                                    </a>
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                    <?php if (!empty($us['created'])): ?>
                                                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">Creó</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($us['edited'])): ?>
                                                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle">Editó</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<!-- Fila 5: Estado Actual de las Tablas (solo Administrador) -->
<div class="card">
    <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-table me-2 text-primary"></i>Estado Actual de las Tablas</span>
        <a href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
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
                            <span class="badge bg-secondary rounded-pill"><?= number_format((int) $item['rows']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
            new bootstrap.Tooltip(el);
        });
    }

    const userStatsSelect = document.getElementById('userStatsSelect');
    if (userStatsSelect) {
        const panels = document.querySelectorAll('.hm-user-stat-panel');
        userStatsSelect.addEventListener('change', () => {
            const selectedId = userStatsSelect.value;
            panels.forEach(panel => {
                panel.hidden = panel.getAttribute('data-user-id') !== selectedId;
            });
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

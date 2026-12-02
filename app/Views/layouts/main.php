<?php
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl    = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$fullName   = trim(($user['nombres'] ?? '') . ' ' . ($user['paterno'] ?? '')) ?: ($user['usuario'] ?? 'Usuario');
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($baseUrl !== '' && str_starts_with($currentUri, $baseUrl)) {
    $currentUri = substr($currentUri, strlen($baseUrl)) ?: '/';
}
$isNavActive = static fn(string $prefix): bool => $currentUri === $prefix || str_starts_with($currentUri, $prefix . '/');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php $cssVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/css/app.css') ?: '1'; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/app.css?v=' . $cssVersion, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light hm-navbar sticky-top mb-4">
    <div class="container">
        <a class="navbar-brand" href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>">
            <span class="hm-brand-icon"><i class="bi bi-music-note-beamed"></i></span>
            <span>Himnario</span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Abrir menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto gap-1 my-2 my-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $isNavActive('/songs') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-music-note-list me-1"></i>Canciones
                    </a>
                </li>

                <?php if (\App\Core\Auth::hasRole(['Administrador', 'Editor'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/authors') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/authors', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-mic me-1"></i>Autores
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/song-types') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/song-types', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-tags me-1"></i>Tipos
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (\App\Core\Auth::hasRole(['Administrador'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/users') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/users', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-people me-1"></i>Usuarios
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($isNavActive('/estadisticas') || $isNavActive('/backup')) ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/estadisticas', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-bar-chart-line me-1"></i>Estadísticas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/configuraciones') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-gear me-1"></i>Configuraciones
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 pt-2 pt-lg-0 border-top border-lg-0 mt-2 mt-lg-0">
                <span class="hm-user-pill justify-content-center justify-content-lg-start">
                    <i class="bi bi-person-circle text-primary"></i>
                    <span class="text-truncate" style="max-width: 170px;"><?= htmlspecialchars($fullName ?? ($user['usuario'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="badge rounded-pill text-bg-light border text-secondary">
                        <?= htmlspecialchars($user['rol_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </span>

                <div class="d-flex gap-2">
                    <a href="<?= htmlspecialchars($baseUrl . '/profile', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm flex-fill flex-lg-grow-0">
                        <i class="bi bi-person-gear me-1"></i>Mi Cuenta
                    </a>

                    <form action="<?= htmlspecialchars($baseUrl . '/logout', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0 flex-fill flex-lg-grow-0">
                        <?= \App\Core\Csrf::field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-box-arrow-right me-1"></i>Salir
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</nav>

<main class="container pb-5">
    <?= $content ?? '' ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

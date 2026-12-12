<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isLogged  = \App\Core\Auth::check();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= htmlspecialchars($titulo ?? 'Términos y Condiciones - Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <script>
        (() => {
            const key = 'himnario_theme';
            let pref = 'system';
            try { pref = localStorage.getItem(key) || 'system'; } catch {}
            if (!['light', 'dark', 'system'].includes(pref)) pref = 'system';
            const resolved = pref === 'system'
                ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                : pref;
            document.documentElement.setAttribute('data-bs-theme', resolved);
            document.documentElement.dataset.themeMode = pref;
        })();
    </script>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/bootstrap.min.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/bootstrap-icons.min.css', ENT_QUOTES, 'UTF-8') ?>">
    <?php $cssVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/css/app.css') ?: '1'; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/app.css?v=' . $cssVersion, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="hm-login-page py-4">

<div class="card hm-terms-card p-3 p-sm-4">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
                <div class="hm-login-logo mb-0 flex-shrink-0" style="width: 46px; height: 46px; border-radius: 13px;">
                    <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="28" height="28" style="object-fit: contain;">
                </div>
                <div>
                    <h1 class="h5 fw-bold text-dark mb-0">Términos, Condiciones y Derechos de Autor</h1>
                    <p class="text-muted small mb-0">Himnario · Condiciones generales de uso para iglesias y usuarios individuales</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($isLogged): ?>
                    <a href="<?= htmlspecialchars($baseUrl . \App\Core\Auth::homePath(), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>Volver al sistema
                    </a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($baseUrl . '/login', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar sesión
                    </a>
                    <a href="<?= htmlspecialchars($baseUrl . '/register', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-person-plus me-1"></i>Crear cuenta
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="small">
            <?php require __DIR__ . '/terms_content.php'; ?>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 pt-3 border-top">
            <span class="text-muted small">&copy; <?= date('Y') ?> Himnario · Desarrollado por Marcos Bustos Castillo</span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Imprimir / Guardar PDF
            </button>
        </div>
    </div>
</div>

<script src="<?= htmlspecialchars($baseUrl . '/assets/js/bootstrap.bundle.min.js', ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>

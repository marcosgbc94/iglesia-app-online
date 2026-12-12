<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/') ? rtrim($scriptDir, '/') : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= htmlspecialchars($titulo ?? 'Iniciar Sesión', ENT_QUOTES, 'UTF-8') ?></title>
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
<body class="hm-login-page">

<div class="card hm-login-card p-3 p-sm-4">
    <div class="card-body">
        <div class="text-center mb-4">
            <div class="hm-login-logo">
                <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="32" height="32" style="object-fit: contain;">
            </div>
            <h1 class="h4 fw-bold text-dark mb-1">Himnario</h1>
            <p class="text-muted small mb-0">Ingresa tus credenciales para continuar</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2 small" role="alert">
                <i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars($baseUrl . '/login', ENT_QUOTES, 'UTF-8') ?>" method="POST" autocomplete="off">
            <?= \App\Core\Csrf::field() ?>
            <div class="mb-3">
                <label for="usuario" class="form-label small fw-semibold">Usuario</label>
                <input
                    type="text"
                    class="form-control"
                    id="usuario"
                    name="usuario"
                    required
                    autofocus
                    maxlength="32"
                >
            </div>

            <div class="mb-4">
                <label for="clave" class="form-label small fw-semibold">Contraseña</label>
                <input
                    type="password"
                    class="form-control"
                    id="clave"
                    name="clave"
                    required
                >
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-primary">Entrar</button>
            </div>
        </form>

        <?php if (!empty($publicRegistrationEnabled)): ?>
        <div class="text-center mt-3 pt-3 border-top">
            <p class="small text-muted mb-2">¿Aún no tienes cuenta?</p>
            <div class="d-grid">
                <a href="<?= htmlspecialchars($baseUrl . '/register', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-person-plus me-1"></i>Registrar iglesia o espacio personal
                </a>
            </div>
        </div>
        <?php endif; ?>

        <div class="text-center mt-3 pt-3 border-top">
            <p class="text-muted mb-1" style="font-size: 0.74rem;">
                Herramienta privada de apoyo ministerial entregada sin repertorio precargado.
            </p>
            <div class="d-flex flex-wrap justify-content-center align-items-center gap-2">
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.76rem;" data-bs-toggle="modal" data-bs-target="#hmUsagePolicyModal">
                    <i class="bi bi-shield-check me-1"></i>Términos de uso y derechos de autor
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="hmUsagePolicyModal" tabindex="-1" aria-labelledby="hmUsagePolicyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom pb-2 pt-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 34px; height: 34px;">
                        <i class="bi bi-shield-check"></i>
                    </span>
                    <div>
                        <h5 class="modal-title h6 fw-bold mb-0" id="hmUsagePolicyModalLabel">Términos de Uso y Política de Derechos de Autor</h5>
                        <div class="text-muted" style="font-size: 0.74rem;">Versión <?= htmlspecialchars($termsVersion ?? \App\Controllers\AuthController::TERMS_VERSION, ENT_QUOTES, 'UTF-8') ?> · Condiciones generales de uso</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body py-3 px-4 small">
                <?php require dirname(__DIR__) . '/legal/terms_content.php'; ?>
            </div>
            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-between align-items-center">
                <a href="<?= htmlspecialchars($baseUrl . '/terminos', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-link btn-sm p-0 text-decoration-none">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Abrir en página completa
                </a>
                <button type="button" class="btn btn-primary btn-sm px-3" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= htmlspecialchars($baseUrl . '/assets/js/bootstrap.bundle.min.js', ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>

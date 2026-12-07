<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isLogged  = \App\Core\Auth::check();
$user      = \App\Core\Auth::user();
$title     = '403 - Acceso Denegado';
$message   = $message ?? 'No tienes permisos suficientes o tu sesión de seguridad ha expirado.';
$backUrl   = $isLogged ? $baseUrl . '/songs' : $baseUrl . '/login';
$backLabel = $isLogged ? 'Volver al Himnario' : 'Volver al Inicio de Sesión';

ob_start();
?>
<div class="row justify-content-center my-5">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 text-center p-4">
            <div class="card-body">
                <div class="display-4 text-danger mb-2">
                    <i class="bi bi-shield-lock"></i> 403
                </div>
                <h1 class="h5 fw-bold mb-2">Acceso Denegado</h1>
                <p class="text-muted small mb-4">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </p>
                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i><?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();

if ($isLogged) {
    require dirname(__DIR__) . '/layouts/main.php';
} else {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
        <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
        <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/bootstrap.min.css', ENT_QUOTES, 'UTF-8') ?>">
        <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/bootstrap-icons.min.css', ENT_QUOTES, 'UTF-8') ?>">
    </head>
    <body class="bg-light d-flex align-items-center min-vh-100">
        <div class="container"><?= $content ?></div>
    </body>
    </html>
    <?php
}

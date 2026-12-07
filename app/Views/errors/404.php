<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isLogged  = \App\Core\Auth::check();
$user      = \App\Core\Auth::user();
$title     = '404 - Página no encontrada';
$backUrl   = $isLogged ? $baseUrl . '/songs' : $baseUrl . '/login';

ob_start();
?>
<div class="row justify-content-center my-5">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 text-center p-4">
            <div class="card-body">
                <div class="display-4 text-warning mb-2">
                    <i class="bi bi-compass"></i> 404
                </div>
                <h1 class="h5 fw-bold mb-2">Página no encontrada</h1>
                <p class="text-muted small mb-4">
                    La ruta solicitada no existe o fue movida dentro del sistema.
                </p>
                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-house-door me-1"></i>Volver al Inicio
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

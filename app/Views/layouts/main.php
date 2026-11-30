<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$fullName  = trim(($user['nombres'] ?? '') . ' ' . ($user['paterno'] ?? '')) ?: ($user['usuario'] ?? 'Usuario');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>">
            Himnario
        </a>

        <div class="d-flex align-items-center gap-3 text-white">
            <span class="small">
                <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
                <span class="badge bg-secondary ms-1">
                    <?= htmlspecialchars($user['rol_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </span>
            </span>

            <a href="<?= htmlspecialchars($baseUrl . '/profile/password', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-light btn-sm">
                Cambiar clave
            </a>

            <form action="<?= htmlspecialchars($baseUrl . '/logout', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0">
                <button type="submit" class="btn btn-danger btn-sm">Salir</button>
            </form>
        </div>
    </div>
</nav>

<main class="container">
    <?= $content ?? '' ?>
</main>

</body>
</html>

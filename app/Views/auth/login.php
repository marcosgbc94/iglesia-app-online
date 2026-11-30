<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/') ? rtrim($scriptDir, '/') : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo ?? 'Iniciar Sesión', ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            border: none;
            border-radius: 12px;
        }
    </style>
</head>
<body>

<div class="card shadow-sm login-card p-4">
    <div class="card-body">
        <div class="text-center mb-4">
            <h1 class="h4 fw-bold text-dark">Himnario</h1>
            <p class="text-muted small mb-0">Ingresa tus credenciales para continuar</p>
        </div>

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
    </div>
</div>

</body>
</html>

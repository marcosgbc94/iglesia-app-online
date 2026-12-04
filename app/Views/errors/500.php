<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error del Servidor - Himnario</title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: #f8fafc;
            color: #0f172a;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .err-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            max-width: 440px;
            width: 100%;
            padding: 2rem;
            text-align: center;
        }
        .err-code {
            font-size: 2.25rem;
            font-weight: 800;
            color: #dc2626;
            margin-bottom: 0.5rem;
        }
        h1 { font-size: 1.2rem; margin: 0 0 0.65rem; }
        p { font-size: 0.92rem; color: #64748b; margin: 0 0 1.4rem; line-height: 1.5; }
        a.err-btn {
            display: inline-block;
            padding: 0.55rem 1.25rem;
            background: #4f46e5;
            color: #ffffff;
            text-decoration: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        a.err-btn:hover { background: #4338ca; }
    </style>
</head>
<body>
    <div class="err-card">
        <div class="err-code">500</div>
        <h1>Ocurrió un error inesperado</h1>
        <p>No pudimos completar tu solicitud en este momento. El incidente fue registrado automáticamente para su revisión.</p>
        <a class="err-btn" href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>">Volver al Inicio</a>
    </div>
</body>
</html>

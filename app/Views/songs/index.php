<?php ob_start(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Listado de Canciones</h1>
    <a href="#" class="btn btn-primary btn-sm">+ Nueva Canción</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <p class="text-muted mb-0">
            Bienvenido al sistema, <strong><?= htmlspecialchars($user['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>.
            Ya estás autenticado correctamente.
        </p>
    </div>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

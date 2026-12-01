<?php
$scriptDir   = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl     = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isEdit      = $song !== null;
$actionUrl   = $isEdit ? $baseUrl . '/songs/update/' . $song['id'] : $baseUrl . '/songs/store';
$selectedIds = $song['author_ids'] ?? [];
$isAdmin     = \App\Core\Auth::hasRole(['Administrador']);

// Preparar canciones hijas iniciales si la canción es un Mix en modo edición
$initialMix = [];
if (!empty($song['mix_children'])) {
    foreach ($song['mix_children'] as $child) {
        $initialMix[] = [
            'id'     => (int) $child['id'],
            'codigo' => $child['codigo'],
            'titulo' => $child['titulo'],
            'tono'   => $child['tono'] ?? '',
        ];
    }
}

ob_start();
?>

<div class="hm-page-header">
    <h1 class="hm-page-title">
        <i class="bi <?= $isEdit ? 'bi-pencil-square' : 'bi-plus-circle' ?> me-2 text-primary"></i>
        <?= $isEdit ? 'Editar Canción (v' . (int) $song['version'] . ')' : 'Nueva Canción' ?>
    </h1>
    <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small">
        <i class="bi bi-exclamation-triangle me-1"></i>
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<form action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST">
    <?= \App\Core\Csrf::field() ?>
    <div class="row g-4">
        <!-- Columna izquierda: Datos principales, Letra y Constructor de Mix -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>Letra y Estructura de Diapositivas</span>
                    <span class="badge bg-light text-dark border fw-normal">Separa cada diapositiva con una línea en blanco</span>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label for="codigo" class="form-label small fw-semibold">Código *</label>
                            <input type="text" class="form-control text-uppercase" id="codigo" name="codigo"
                                   maxlength="5" required placeholder="Ej: A001"
                                   value="<?= htmlspecialchars($song['codigo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="titulo" class="form-label small fw-semibold">Título *</label>
                            <input type="text" class="form-control" id="titulo" name="titulo"
                                   maxlength="200" required
                                   value="<?= htmlspecialchars($song['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="tono" class="form-label small fw-semibold">Tono</label>
                            <input type="text" class="form-control" id="tono" name="tono"
                                   list="tonesList" maxlength="16" placeholder="Ej: G, Dm"
                                   value="<?= htmlspecialchars($song['tono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <datalist id="tonesList">
                                <?php foreach ($tones ?? [] as $t): ?>
                                    <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="contenido" class="form-label small fw-semibold">Contenido (Estrofas / Coros)</label>
                        <textarea class="form-control font-monospace" id="contenido" name="contenido"
                                  rows="14"
                                  placeholder="Escribe la primera estrofa aquí...&#10;&#10;[CORO]&#10;Escribe el coro en el siguiente bloque..."><?= htmlspecialchars($song['contenido'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <div class="form-text">
                            Cada bloque separado por una línea vacía (doble Enter) se convertirá automáticamente en una diapositiva. Si es un <strong>Mix</strong> con canciones agrupadas abajo, este campo es opcional.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tarjeta: Constructor de Mix / Medley -->
            <div class="card mt-4">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-collection-play me-2 text-warning"></i>Canciones del Mix (Opcional)</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                        Orden de proyección
                    </span>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Si esta canción es un <strong>Mix / Medley</strong>, agrega aquí las canciones que lo componen en el orden exacto en que se cantarán.
                    </p>

                    <div class="d-flex flex-column flex-sm-row gap-2 mb-3">
                        <select id="mixSongSelector" class="form-select form-select-sm">
                            <option value="">Buscar o elegir canción para agregar...</option>
                            <?php foreach ($availableSongs ?? [] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"
                                        data-codigo="<?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-titulo="<?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-tono="<?= htmlspecialchars($item['tono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                    [<?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?>]
                                    <?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                    <?= !empty($item['tono']) ? ' (' . htmlspecialchars($item['tono'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" id="btnAddMixSong" class="btn btn-warning btn-sm text-nowrap">
                            <i class="bi bi-plus-lg me-1"></i>Agregar al Mix
                        </button>
                    </div>

                    <ul id="mixList" class="list-group list-group-flush border rounded"></ul>
                </div>
            </div>
        </div>

        <!-- Columna derecha: Metadatos, Autores y Permisos -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-tags me-2 text-secondary"></i>Clasificación y Autores
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="id_tipo_cancion" class="form-label small fw-semibold">Tipo de Canción *</label>
                        <select class="form-select" id="id_tipo_cancion" name="id_tipo_cancion" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($types ?? [] as $type): ?>
                                <option value="<?= (int) $type['id'] ?>"
                                    <?= ((int) ($song['id_tipo_cancion'] ?? 0) === (int) $type['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($type['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="numero" class="form-label small fw-semibold">Número Himnario</label>
                            <input type="number" class="form-control" id="numero" name="numero"
                                   value="<?= htmlspecialchars((string) ($song['numero'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-6">
                            <label for="pagina" class="form-label small fw-semibold">Página</label>
                            <input type="number" class="form-control" id="pagina" name="pagina"
                                   value="<?= htmlspecialchars((string) ($song['pagina'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="autores" class="form-label small fw-semibold">Autor(es)</label>
                        <select class="form-select" id="autores" name="autores[]" multiple size="6">
                            <?php foreach ($authors ?? [] as $author): ?>
                                <option value="<?= (int) $author['id'] ?>"
                                    <?= in_array((int) $author['id'], $selectedIds, true) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($author['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Mantén presionado Cmd/Ctrl para elegir varios.</div>
                    </div>

                    <div class="mb-3">
                        <label for="obs" class="form-label small fw-semibold">Observaciones</label>
                        <input type="text" class="form-control" id="obs" name="obs" maxlength="200"
                               value="<?= htmlspecialchars($song['obs'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <?php if ($isAdmin): ?>
                        <hr>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="editable" name="editable"
                                   <?= (!$isEdit || (int) ($song['editable'] ?? 1) === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="editable">Permitir edición a Editores</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="eliminable" name="eliminable"
                                   <?= ($isEdit && (int) ($song['eliminable'] ?? 0) === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="eliminable">Permitir eliminación a Editores</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Registrar Canción' ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
(() => {
    const selector = document.getElementById('mixSongSelector');
    const btnAdd   = document.getElementById('btnAddMixSong');
    const mixList  = document.getElementById('mixList');
    let mixItems   = <?= json_encode($initialMix, JSON_UNESCAPED_UNICODE) ?>;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function renderMixList() {
        mixList.innerHTML = '';

        if (mixItems.length === 0) {
            mixList.innerHTML = `
                <li class="list-group-item text-center text-muted small py-3">
                    Esta canción no tiene canciones agrupadas (canción individual).
                </li>`;
            return;
        }

        mixItems.forEach((item, index) => {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex justify-content-between align-items-center py-2';

            const tonoBadge = item.tono
                ? `<span class="badge bg-info-subtle text-info-emphasis ms-2">${escapeHtml(item.tono)}</span>`
                : '';

            li.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-dark rounded-pill">${index + 1}</span>
                    <span class="fw-bold text-primary small">${escapeHtml(item.codigo)}</span>
                    <span class="small fw-semibold">${escapeHtml(item.titulo)}</span>
                    ${tonoBadge}
                    <input type="hidden" name="mix_songs[]" value="${item.id}">
                </div>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary btn-up" ${index === 0 ? 'disabled' : ''} title="Subir">
                        <i class="bi bi-arrow-up"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-down" ${index === mixItems.length - 1 ? 'disabled' : ''} title="Bajar">
                        <i class="bi bi-arrow-down"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-remove" title="Quitar del Mix">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            `;

            li.querySelector('.btn-up').addEventListener('click', () => {
                [mixItems[index - 1], mixItems[index]] = [mixItems[index], mixItems[index - 1]];
                renderMixList();
            });

            li.querySelector('.btn-down').addEventListener('click', () => {
                [mixItems[index + 1], mixItems[index]] = [mixItems[index], mixItems[index + 1]];
                renderMixList();
            });

            li.querySelector('.btn-remove').addEventListener('click', () => {
                mixItems.splice(index, 1);
                renderMixList();
            });

            mixList.appendChild(li);
        });
    }

    btnAdd.addEventListener('click', () => {
        const option = selector.options[selector.selectedIndex];
        const id = parseInt(option.value, 10);
        if (!id) return;

        mixItems.push({
            id: id,
            codigo: option.dataset.codigo || '',
            titulo: option.dataset.titulo || '',
            tono: option.dataset.tono || ''
        });

        selector.value = '';
        renderMixList();
    });

    renderMixList();
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

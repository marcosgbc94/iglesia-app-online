<?php
$scriptDir   = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl     = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isEdit      = $song !== null;
$actionUrl   = $isEdit ? $baseUrl . '/songs/update/' . $song['id'] : $baseUrl . '/songs/store';
$selectedIds = array_map('intval', $song['author_ids'] ?? []);
$isAdmin       = \App\Core\Auth::hasRole(['Administrador']);
$currentToneId = (int) ($song['id_tono'] ?? 0);
$maxChars      = (int) ($maxCharsPerLine ?? 45);

// Helper local para agrupar por letra inicial (saltando signos y normalizando tildes)
$extractInitial = static function (string $text): string {
    $upper = mb_strtoupper(trim($text), 'UTF-8');
    $normalized = strtr($upper, [
        'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A',
        'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
        'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
        'Ñ' => 'N',
    ]);
    return preg_match('/[A-Z]/', $normalized, $m) ? $m[0] : '#';
};

// Agrupar canciones disponibles para el Mix por letra inicial (A-Z)
$groupedSongs = [];
foreach ($availableSongs ?? [] as $item) {
    $letter = $extractInitial((string) $item['titulo']);
    $groupedSongs[$letter][] = $item;
}
ksort($groupedSongs, SORT_STRING);
foreach ($groupedSongs as &$songsInGroup) {
    usort($songsInGroup, static fn(array $a, array $b): int => strcasecmp($a['titulo'], $b['titulo']));
}
unset($songsInGroup);

// Agrupar autores por letra inicial (A-Z)
$groupedAuthors = [];
foreach ($authors ?? [] as $author) {
    $letter = $extractInitial((string) $author['nombre']);
    $groupedAuthors[$letter][] = $author;
}
ksort($groupedAuthors, SORT_STRING);
foreach ($groupedAuthors as &$authorsInGroup) {
    usort($authorsInGroup, static fn(array $a, array $b): int => strcasecmp($a['nombre'], $b['nombre']));
}
unset($authorsInGroup);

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

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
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

<form id="songForm" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST">
    <?= \App\Core\Csrf::field() ?>
    <div class="row g-4">
        <!-- Columna izquierda: Título y Letra o Constructor de Mix -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header fw-semibold">
                    <i class="bi bi-music-note-beamed me-2 text-primary"></i>Identificación de la Canción
                </div>
                <div class="card-body">
                    <label for="titulo" class="form-label small fw-semibold">Título *</label>
                    <input type="text" class="form-control" id="titulo" name="titulo"
                           maxlength="200" required placeholder="Ej: ¡Cuán grande es Él!"
                           value="<?= htmlspecialchars($song['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <!-- Tarjeta: Letra (visible solo cuando NO es Mix) -->
            <div id="lyricsCard" class="card mt-4">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>Letra y Estructura de Diapositivas</span>
                    <div class="d-flex flex-wrap gap-1">
                        <span class="badge bg-light text-dark border fw-normal">Separa diapositivas con línea vacía</span>
                        <?php if ($maxChars > 0): ?>
                            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-medium">
                                Máx. <?= $maxChars ?> caracteres/línea
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <label for="contenido" class="form-label small fw-semibold mb-0">Contenido (Estrofas / Coros) *</label>
                        <div class="hm-editor-toolbar d-flex flex-wrap gap-2" role="toolbar" aria-label="Herramientas de formato">
                            <button type="button" id="btnMarkTitle" class="btn btn-outline-primary btn-sm"
                                    title="Envuelve el texto seleccionado entre corchetes como título de sección">
                                <i class="bi bi-type-h2 me-1"></i>Marcar como título <code>[ ]</code>
                            </button>
                            <button type="button" id="btnMarkRepeat" class="btn btn-outline-secondary btn-sm"
                                    title="Agrega un slash por lado cada vez que lo presionas (ej. /texto/, //texto//)">
                                <i class="bi bi-arrow-repeat me-1"></i>Repetir <code>/ /</code>
                            </button>
                        </div>
                    </div>
                    <textarea class="form-control font-monospace" id="contenido" name="contenido"
                              rows="14"
                              placeholder="Escribe la primera estrofa aquí...&#10;&#10;[CORO]&#10;/Santo, Santo, Santo es el Señor/"><?= htmlspecialchars($song['contenido'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                    <?php if ($maxChars > 0): ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 small">
                            <span id="currentLineCounter" class="text-muted">
                                Línea actual: <strong>0</strong> / <?= $maxChars ?> caracteres
                            </span>
                            <span id="lineLimitStatus" class="text-success d-none">
                                <i class="bi bi-check-circle me-1"></i>Todas las líneas cumplen el límite
                            </span>
                        </div>
                        <div id="lineLimitWarning" class="alert alert-warning py-2 px-3 small mt-2 mb-0 d-none" role="alert"></div>
                    <?php endif; ?>

                    <div class="form-text">
                        Usa <strong>Marcar como título</strong> para poner <code>[corchetes]</code> o presiona <strong>Repetir</strong> una o más veces para agregar <code>/slashes/</code> por lado (<code>/texto/</code>, <code>//texto//</code>).
                    </div>
                </div>
            </div>

            <!-- Tarjeta: Constructor de Mix (visible SOLO cuando el tipo seleccionado es Mix) -->
            <div id="mixBuilderCard" class="card mt-4 d-none">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-collection-play me-2 text-warning"></i>Canciones del Mix</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                        <span id="mixCountBadge">0</span> seleccionadas
                    </span>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Selecciona las alabanzas existentes que forman este <strong>Mix</strong> y arrástralas (o usa las flechas) para definir el orden de proyección.
                    </p>

                    <!-- Selector agrupado por letra inicial (A-Z) -->
                    <div class="mb-3">
                        <label for="mixSongSelector" class="form-label small fw-semibold">Agregar alabanza existente</label>
                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <select id="mixSongSelector" class="form-select form-select-sm">
                                <option value="">Selecciona una alabanza...</option>
                                <?php foreach ($groupedSongs as $letter => $songsInGroup): ?>
                                    <optgroup label="<?= htmlspecialchars($letter === '#' ? 'Otros' : 'Letra ' . $letter, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php foreach ($songsInGroup as $item): ?>
                                            <option value="<?= (int) $item['id'] ?>"
                                                    data-codigo="<?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-titulo="<?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-tono="<?= htmlspecialchars($item['tono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                [<?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?>]
                                                <?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                                <?= !empty($item['tono']) ? ' (' . htmlspecialchars($item['tono'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" id="btnAddMixSong" class="btn btn-warning btn-sm text-nowrap">
                                <i class="bi bi-plus-lg me-1"></i>Agregar al Mix
                            </button>
                        </div>
                    </div>

                    <!-- Lista ordenada del Mix -->
                    <label class="form-label small fw-semibold">Orden de proyección del Mix</label>
                    <ul id="mixList" class="list-group list-group-flush border rounded"></ul>
                </div>
            </div>
        </div>

        <!-- Columna derecha: Datos de la Canción (Tipo, Tono, Himnario, Autores y Permisos) -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header fw-semibold">
                    <i class="bi bi-sliders me-2 text-primary"></i>Datos de la Canción
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="id_tipo_cancion" class="form-label small fw-semibold">Tipo de Canción *</label>
                        <select class="form-select" id="id_tipo_cancion" name="id_tipo_cancion" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($types ?? [] as $type): ?>
                                <?php $isMixOption = mb_strtolower(trim($type['nombre']), 'UTF-8') === 'mix'; ?>
                                <option value="<?= (int) $type['id'] ?>"
                                        data-is-mix="<?= $isMixOption ? '1' : '0' ?>"
                                    <?= ((int) ($song['id_tipo_cancion'] ?? 0) === (int) $type['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($type['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="id_tono" class="form-label small fw-semibold">Tono de la Canción</label>
                        <select class="form-select" id="id_tono" name="id_tono">
                            <option value="">Sin especificar</option>
                            <?php foreach ($tones ?? [] as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"
                                    <?= $currentToneId === (int) $t['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="numero" class="form-label small fw-semibold">Número Himnario</label>
                            <input type="number" class="form-control non-negative-int" id="numero" name="numero"
                                   min="0" step="1" inputmode="numeric"
                                   value="<?= htmlspecialchars((string) ($song['numero'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-6">
                            <label for="pagina" class="form-label small fw-semibold">Página</label>
                            <input type="number" class="form-control non-negative-int" id="pagina" name="pagina"
                                   min="0" step="1" inputmode="numeric"
                                   value="<?= htmlspecialchars((string) ($song['pagina'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <!-- Select múltiple de autores con chips y filtro rápido -->
                    <div class="mb-3">
                        <label for="autores" class="form-label small fw-semibold d-flex justify-content-between align-items-center">
                            <span>Autor(es)</span>
                            <span id="authorCountLabel" class="text-muted fw-normal">0 seleccionados</span>
                        </label>

                        <div id="selectedAuthorChips" class="hm-author-chips mb-2"></div>

                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="authorSearch" class="form-control" placeholder="Filtrar autores...">
                        </div>

                        <select class="form-select form-select-sm" id="autores" name="autores[]" multiple size="6">
                            <?php foreach ($groupedAuthors as $letter => $authorsInGroup): ?>
                                <optgroup label="<?= htmlspecialchars($letter === '#' ? 'Otros' : 'Letra ' . $letter, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php foreach ($authorsInGroup as $author): ?>
                                        <option value="<?= (int) $author['id'] ?>"
                                                <?= in_array((int) $author['id'], $selectedIds, true) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($author['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Mantén Cmd/Ctrl para elegir varios o quítalos desde las etiquetas arriba.</div>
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
                <div class="card-footer d-grid">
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
    const maxCharsPerLine = <?= $maxChars ?>;
    let mixItems          = <?= json_encode($initialMix, $jsonFlags) ?>;

    const typeSelect         = document.getElementById('id_tipo_cancion');
    const lyricsCard         = document.getElementById('lyricsCard');
    const lyricsTextarea     = document.getElementById('contenido');
    const btnMarkTitle       = document.getElementById('btnMarkTitle');
    const btnMarkRepeat      = document.getElementById('btnMarkRepeat');
    const currentLineCounter = document.getElementById('currentLineCounter');
    const lineLimitWarning   = document.getElementById('lineLimitWarning');
    const lineLimitStatus    = document.getElementById('lineLimitStatus');
    const mixBuilderCard     = document.getElementById('mixBuilderCard');
    const mixSelector        = document.getElementById('mixSongSelector');
    const btnAddMixSong      = document.getElementById('btnAddMixSong');
    const mixList            = document.getElementById('mixList');
    const mixCountBadge      = document.getElementById('mixCountBadge');

    const authorSelect       = document.getElementById('autores');
    const authorSearch       = document.getElementById('authorSearch');
    const authorChips        = document.getElementById('selectedAuthorChips');
    const authorCountLabel   = document.getElementById('authorCountLabel');

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    // 1. Evitar números negativos en Número Himnario y Página
    document.querySelectorAll('.non-negative-int').forEach(input => {
        input.addEventListener('keydown', (e) => {
            if (['-', '+', 'e', 'E', '.', ','].includes(e.key)) {
                e.preventDefault();
            }
        });
        input.addEventListener('input', () => {
            if (input.value !== '' && parseInt(input.value, 10) < 0) {
                input.value = '0';
            }
        });
    });

    // 2. Validación visual en tiempo real del límite de caracteres por línea
    function updateLineLimitFeedback() {
        if (!lyricsTextarea || maxCharsPerLine <= 0) return;

        const value            = lyricsTextarea.value;
        const cursorPos        = lyricsTextarea.selectionStart || 0;
        const currentLineIndex = value.slice(0, cursorPos).split('\n').length - 1;
        const lines            = value.split('\n');
        const currentLineText  = (lines[currentLineIndex] || '').trim();
        const currentLen       = Array.from(currentLineText).length;

        if (currentLineCounter) {
            const isTitleLine = /^\[.+\]$/.test(currentLineText);
            const isOver      = !isTitleLine && currentLen > maxCharsPerLine;
            currentLineCounter.className = isOver ? 'text-danger fw-semibold' : 'text-muted';
            currentLineCounter.innerHTML = isTitleLine
                ? `Línea ${currentLineIndex + 1}: <strong>Título de sección</strong>`
                : `Línea ${currentLineIndex + 1}: <strong>${currentLen}</strong> / ${maxCharsPerLine} caracteres`;
        }

        const overLines = [];
        lines.forEach((rawLine, idx) => {
            const trimmed = rawLine.trim();
            if (trimmed === '' || /^\[.+\]$/.test(trimmed)) return;
            const len = Array.from(trimmed).length;
            if (len > maxCharsPerLine) {
                overLines.push(`Línea ${idx + 1} (${len}/${maxCharsPerLine})`);
            }
        });

        if (overLines.length > 0) {
            lineLimitStatus?.classList.add('d-none');
            if (lineLimitWarning) {
                lineLimitWarning.classList.remove('d-none');
                lineLimitWarning.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i>Exceden el límite de <strong>${maxCharsPerLine}</strong> caracteres: ${escapeHtml(overLines.join(', '))}.`;
            }
        } else {
            lineLimitWarning?.classList.add('d-none');
            if (value.trim() !== '') {
                lineLimitStatus?.classList.remove('d-none');
            } else {
                lineLimitStatus?.classList.add('d-none');
            }
        }
    }

    // 3. Herramientas de formato: [TÍTULO] (toggle) y /repetición/ (acumulativo)
    function wrapSelection(prefix, suffix, placeholder, uppercase = false, allowToggle = true) {
        if (!lyricsTextarea) return;
        const start = lyricsTextarea.selectionStart;
        const end   = lyricsTextarea.selectionEnd;
        const value = lyricsTextarea.value;

        const selected       = value.slice(start, end);
        const leadingSpaces  = selected.match(/^\s*/)?.[0] ?? '';
        const trailingSpaces = selected.match(/\s*$/)?.[0] ?? '';
        const core           = selected.trim();

        let replacement;
        let selectStart;
        let selectEnd;

        if (core === '') {
            replacement = prefix + placeholder + suffix;
            selectStart = start + prefix.length;
            selectEnd   = selectStart + placeholder.length;
        } else if (allowToggle && core.startsWith(prefix) && core.endsWith(suffix) && core.length > prefix.length + suffix.length) {
            const unwrapped = core.slice(prefix.length, core.length - suffix.length);
            replacement = leadingSpaces + unwrapped + trailingSpaces;
            selectStart = start + leadingSpaces.length;
            selectEnd   = selectStart + unwrapped.length;
        } else {
            const formatted = uppercase ? core.toUpperCase() : core;
            replacement = leadingSpaces + prefix + formatted + suffix + trailingSpaces;
            selectStart = start + leadingSpaces.length;
            selectEnd   = selectStart + prefix.length + formatted.length + suffix.length;
        }

        lyricsTextarea.value = value.slice(0, start) + replacement + value.slice(end);
        lyricsTextarea.focus();
        lyricsTextarea.setSelectionRange(selectStart, selectEnd);
        updateLineLimitFeedback();
    }

    btnMarkTitle?.addEventListener('click', () => wrapSelection('[', ']', 'CORO', true, true));
    btnMarkRepeat?.addEventListener('click', () => wrapSelection('/', '/', 'texto repetido', false, false));

    lyricsTextarea?.addEventListener('input', updateLineLimitFeedback);
    lyricsTextarea?.addEventListener('keyup', updateLineLimitFeedback);
    lyricsTextarea?.addEventListener('click', updateLineLimitFeedback);
    updateLineLimitFeedback();

    // 4. Mostrar/ocultar Letra vs Canciones del Mix según Tipo de Canción
    function isMixSelected() {
        const opt = typeSelect?.options[typeSelect.selectedIndex];
        return opt?.dataset.isMix === '1';
    }

    function syncTypeMode() {
        const mixMode = isMixSelected();

        if (mixMode) {
            lyricsCard.classList.add('d-none');
            lyricsTextarea.required = false;
            mixBuilderCard.classList.remove('d-none');
        } else {
            lyricsCard.classList.remove('d-none');
            lyricsTextarea.required = true;
            mixBuilderCard.classList.add('d-none');
        }

        mixList.querySelectorAll('input[name="mix_songs[]"]').forEach(inp => {
            inp.disabled = !mixMode;
        });
    }

    typeSelect?.addEventListener('change', syncTypeMode);

    // 5. Select múltiple de autores con chips sincronizados y filtro
    function renderAuthorChips() {
        if (!authorSelect) return;
        authorChips.innerHTML = '';
        const selectedOptions = Array.from(authorSelect.selectedOptions);
        authorCountLabel.textContent = selectedOptions.length === 1
            ? '1 seleccionado'
            : `${selectedOptions.length} seleccionados`;

        if (selectedOptions.length === 0) {
            authorChips.innerHTML = '<span class="small text-muted">Ningún autor seleccionado</span>';
            return;
        }

        selectedOptions.forEach(opt => {
            const chip = document.createElement('span');
            chip.className = 'hm-author-chip';
            chip.innerHTML = `
                <span>${escapeHtml(opt.textContent.trim())}</span>
                <button type="button" aria-label="Quitar ${escapeHtml(opt.textContent.trim())}">&times;</button>
            `;
            chip.querySelector('button').addEventListener('click', () => {
                opt.selected = false;
                renderAuthorChips();
            });
            authorChips.appendChild(chip);
        });
    }

    authorSelect?.addEventListener('change', renderAuthorChips);

    authorSearch?.addEventListener('input', (e) => {
        if (!authorSelect) return;
        const term = e.target.value.toLowerCase().trim();
        authorSelect.querySelectorAll('optgroup').forEach(group => {
            let visibleInGroup = 0;
            group.querySelectorAll('option').forEach(opt => {
                const match = term === '' || opt.textContent.toLowerCase().includes(term);
                opt.hidden = !match;
                if (match) visibleInGroup++;
            });
            group.hidden = visibleInGroup === 0;
        });
    });

    renderAuthorChips();

    // 6. Constructor de Mix: agregar desde select agrupado y reordenar (drag & drop + flechas)
    let dragStartIndex = null;

    function renderMixList() {
        mixList.innerHTML = '';
        mixCountBadge.textContent = mixItems.length;
        const mixMode = isMixSelected();

        if (mixItems.length === 0) {
            mixList.innerHTML = `
                <li class="list-group-item text-center text-muted small py-3">
                    Aún no has agregado canciones a este Mix. Elige una arriba y presiona "Agregar al Mix".
                </li>`;
            return;
        }

        mixItems.forEach((item, index) => {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 hm-mix-item';
            li.draggable = true;
            li.dataset.index = String(index);

            const tonoBadge = item.tono
                ? `<span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">${escapeHtml(item.tono)}</span>`
                : '';

            li.innerHTML = `
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-grip-vertical text-muted"></i>
                    <span class="badge bg-dark rounded-pill">${index + 1}</span>
                    <span class="hm-code-badge">${escapeHtml(item.codigo)}</span>
                    <span class="small fw-semibold text-truncate">${escapeHtml(item.titulo)}</span>
                    ${tonoBadge}
                    <input type="hidden" name="mix_songs[]" value="${item.id}" ${mixMode ? '' : 'disabled'}>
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

            li.addEventListener('dragstart', () => {
                dragStartIndex = index;
                li.classList.add('dragging');
            });

            li.addEventListener('dragend', () => {
                li.classList.remove('dragging');
                mixList.querySelectorAll('.hm-mix-item').forEach(el => el.classList.remove('drag-over'));
            });

            li.addEventListener('dragover', (e) => {
                e.preventDefault();
                if (dragStartIndex !== null && dragStartIndex !== index) {
                    li.classList.add('drag-over');
                }
            });

            li.addEventListener('dragleave', () => {
                li.classList.remove('drag-over');
            });

            li.addEventListener('drop', (e) => {
                e.preventDefault();
                li.classList.remove('drag-over');
                if (dragStartIndex === null || dragStartIndex === index) return;
                const [moved] = mixItems.splice(dragStartIndex, 1);
                mixItems.splice(index, 0, moved);
                dragStartIndex = null;
                renderMixList();
            });

            mixList.appendChild(li);
        });
    }

    btnAddMixSong?.addEventListener('click', () => {
        const option = mixSelector?.options[mixSelector.selectedIndex];
        const id = parseInt(option?.value || '0', 10);
        if (!id) return;

        mixItems.push({
            id: id,
            codigo: option.dataset.codigo || '',
            titulo: option.dataset.titulo || '',
            tono: option.dataset.tono || ''
        });

        mixSelector.value = '';
        renderMixList();
    });

    renderMixList();
    syncTypeMode();
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';

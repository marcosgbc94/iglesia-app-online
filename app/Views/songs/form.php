<?php
$scriptDir   = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl     = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isEdit      = $song !== null;
$actionUrl   = $isEdit ? $baseUrl . '/songs/update/' . $song['id'] : $baseUrl . '/songs/store';
$selectedIds    = array_map('intval', $song['author_ids'] ?? []);
$selectedTagIds = array_map('intval', $song['tag_ids'] ?? []);
$isAdmin       = \App\Core\Auth::hasRole(['Administrador']);
$canEditRole   = \App\Core\Auth::hasRole(['Administrador', 'Editor']);
$currentUserId = \App\Core\Auth::id();
$isOwner       = $isEdit && $currentUserId !== null && (int) ($song['usuario_cre'] ?? 0) === $currentUserId;
$canDelete     = $isEdit && $canEditRole && ($isAdmin || $isOwner || (int) ($song['eliminable'] ?? 0) === 1);
$currentToneId   = (int) ($song['id_tono'] ?? 0);
$maxChars        = (int) ($maxCharsPerLine ?? 45);
$projectorConfig = $projectorConfig ?? [
    'bg_color'   => '#0f172a',
    'text_color' => '#f8fafc',
    'font_size'  => 68,
];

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

// Agrupar tags/tópicos por letra inicial (A-Z)
$groupedTags = [];
foreach ($tags ?? [] as $tagItem) {
    $letter = $extractInitial((string) $tagItem['nombre']);
    $groupedTags[$letter][] = $tagItem;
}
ksort($groupedTags, SORT_STRING);
foreach ($groupedTags as &$tagsInGroup) {
    usort($tagsInGroup, static fn(array $a, array $b): int => strcasecmp($a['nombre'], $b['nombre']));
}
unset($tagsInGroup);

$formatSongTitle = static fn(string $rawTitle): string => \App\Core\TextFormat::songTitle($rawTitle);

// Preparar canciones hijas iniciales si la canción es un Mix en modo edición
$initialMix = [];
if (!empty($song['mix_children'])) {
    foreach ($song['mix_children'] as $child) {
        $initialMix[] = [
            'id'        => !empty($child['id_cancion']) ? (int) $child['id_cancion'] : 0,
            'codigo'    => (string) ($child['codigo'] ?? ''),
            'titulo'    => $formatSongTitle((string) ($child['titulo'] ?? '')),
            'tono'      => (string) ($child['tono'] ?? ''),
            'contenido' => (string) ($child['contenido'] ?? ''),
        ];
    }
}

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$breadcrumbs = [
    ['label' => 'Canciones', 'url' => $baseUrl . '/songs'],
];
if ($isEdit) {
    $breadcrumbs[] = [
        'label' => $formatSongTitle((string) ($song['titulo'] ?? 'Canción')),
        'url'   => $baseUrl . '/songs/slides/' . (int) $song['id'],
    ];
    $breadcrumbs[] = ['label' => 'Editar', 'url' => null];
} else {
    $breadcrumbs[] = ['label' => 'Nueva Canción', 'url' => null];
}
ob_start();
?>

<div class="mb-3">
    <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm" title="Volver" aria-label="Volver">
        <i class="bi bi-arrow-left"></i>
    </a>
</div>

<div class="hm-page-header">
    <h1 class="hm-page-title">
        <i class="bi <?= $isEdit ? 'bi-pencil-square' : 'bi-plus-circle' ?> me-2 text-primary"></i>
        <?= $isEdit ? 'Editar Canción (v' . (int) $song['version'] . ')' : 'Nueva Canción' ?>
    </h1>
    <?php if ($isEdit): ?>
        <div class="d-flex align-items-center gap-2">
            <button type="button"
                    id="btnToggleSongFavorite"
                    class="btn btn-sm hm-fav-toggle-btn <?= !empty($isFavorite) ? 'is-favorite' : '' ?>"
                    data-song-id="<?= (int) $song['id'] ?>"
                    aria-pressed="<?= !empty($isFavorite) ? 'true' : 'false' ?>"
                    title="<?= !empty($isFavorite) ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>">
                <i class="bi <?= !empty($isFavorite) ? 'bi-heart-fill' : 'bi-heart' ?> me-1"></i>
                <span class="hm-fav-label"><?= !empty($isFavorite) ? 'Favorita' : 'Favorito' ?></span>
            </button>
        </div>
    <?php endif; ?>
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
        <div id="editorMainCol" class="col-lg-8">
            <div class="card">
                <div class="card-header fw-semibold">
                    <i class="bi bi-music-note-beamed me-2 text-primary"></i>Identificación de la Canción
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="titulo" class="form-label small fw-semibold">Título *</label>
                            <input type="text" class="form-control" id="titulo" name="titulo"
                                   maxlength="200" required placeholder="Ej: ¡Cuán grande es Él!"
                                   value="<?= htmlspecialchars($isEdit ? $formatSongTitle((string) ($song['titulo'] ?? '')) : '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="id_tipo_cancion" class="form-label small fw-semibold">Tipo de Canción *</label>
                            <select class="form-select" id="id_tipo_cancion" name="id_tipo_cancion" required>
                                <option value="">Seleccione...</option>
                                <?php foreach ($types ?? [] as $type): ?>
                                    <?php
                                    $typeNameLower = mb_strtolower(trim($type['nombre']), 'UTF-8');
                                    $isMixOption   = $typeNameLower === 'mix';
                                    $isNoteOption  = in_array($typeNameLower, ['nota', 'notas'], true);
                                    ?>
                                    <option value="<?= (int) $type['id'] ?>"
                                            data-is-mix="<?= $isMixOption ? '1' : '0' ?>"
                                            data-is-note="<?= $isNoteOption ? '1' : '0' ?>"
                                        <?= ((int) ($song['id_tipo_cancion'] ?? 0) === (int) $type['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($type['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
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
                    <!-- Guía visual en acordeón contraíble (cerrada por defecto) para canciones -->
                    <div class="accordion hm-format-guide" id="lyricsGuideAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="lyricsGuideHeading">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#lyricsGuideBody" aria-expanded="false" aria-controls="lyricsGuideBody">
                                    <i class="bi bi-lightbulb-fill me-2"></i>Cómo escribir correctamente las diapositivas
                                </button>
                            </h2>
                            <div id="lyricsGuideBody" class="accordion-collapse collapse" aria-labelledby="lyricsGuideHeading" data-bs-parent="#lyricsGuideAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-md-7">
                                            <ol class="hm-format-guide-list">
                                                <li><strong>No pegues toda la canción junta:</strong> deja <strong>una línea vacía</strong> (presiona <kbd>Enter</kbd> dos veces) para crear una nueva diapositiva. Usa idealmente <strong>2 a 6 líneas</strong> por diapositiva.</li>
                                                <li><strong>Títulos siempre entre corchetes:</strong> escribe <code>[VERSO 1]</code>, <code>[CORO]</code>, <code>[PUENTE]</code> o <code>[PRE-CORO]</code> en la primera línea de la diapositiva (o usa el botón <strong>Marcar como título <code>[ ]</code></strong>).</li>
                                                <li><strong>Repeticiones y revisión:</strong> rodea frases repetidas con <code>/ /</code> y <strong>revisa la Vista Previa</strong> <span class="d-none d-lg-inline">a la derecha</span><span class="d-lg-none">abajo</span> antes de guardar.</li>
                                            </ol>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="hm-format-example">
                                                <div class="small fw-semibold text-muted mb-1" style="font-family: inherit; font-size: 0.72rem;">
                                                    <i class="bi bi-check-circle-fill text-success me-1"></i>Ejemplo correcto:
                                                </div>
                                                <div><span class="hm-format-example-tag">[VERSO 1]</span></div>
                                                <div>Señor mi Dios, al contemplar los cielos</div>
                                                <div>El firmamento y las estrellas mil</div>
                                                <div><span class="hm-format-example-blank">↵ Línea vacía = nueva diapositiva</span></div>
                                                <div><span class="hm-format-example-tag">[CORO]</span></div>
                                                <div><span class="hm-format-example-tag">/</span>Mi corazón entona la canción<span class="hm-format-example-tag">/</span></div>
                                                <div>¡Cuán grande es Él!</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Guía visual en acordeón contraíble (cerrada por defecto) para Notas -->
                    <div class="accordion hm-format-guide d-none" id="noteGuideAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="noteGuideHeading">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#noteGuideBody" aria-expanded="false" aria-controls="noteGuideBody">
                                    <i class="bi bi-sticky-fill me-2"></i>Cómo escribir correctamente una Nota
                                </button>
                            </h2>
                            <div id="noteGuideBody" class="accordion-collapse collapse" aria-labelledby="noteGuideHeading" data-bs-parent="#noteGuideAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-md-7">
                                            <ol class="hm-format-guide-list">
                                                <li><strong>Solo muestra su contenido:</strong> al proyectar una Nota <strong>no se agrega portada inicial ni diapositiva de FIN</strong>; se proyecta directamente el texto que escribas.</li>
                                                <li><strong>Divide mensajes largos:</strong> deja <strong>una línea vacía</strong> (presiona <kbd>Enter</kbd> dos veces) para crear otra diapositiva. Usa idealmente <strong>2 a 6 líneas</strong> por pantalla para que se lea claro.</li>
                                                <li><strong>Encabezado opcional y revisión:</strong> puedes destacar un título arriba entre corchetes (ej. <code>[AVISO]</code>, <code>[RECORDATORIO]</code>) y <strong>revisa la Vista Previa</strong> <span class="d-none d-lg-inline">a la derecha</span><span class="d-lg-none">abajo</span> antes de guardar.</li>
                                            </ol>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="hm-format-example">
                                                <div class="small fw-semibold text-muted mb-1" style="font-family: inherit; font-size: 0.72rem;">
                                                    <i class="bi bi-check-circle-fill text-success me-1"></i>Ejemplo de Nota:
                                                </div>
                                                <div><span class="hm-format-example-tag">[AVISO]</span></div>
                                                <div>Reunión de oración este miércoles</div>
                                                <div>a las 20:00 hrs en el templo.</div>
                                                <div><span class="hm-format-example-blank">↵ Línea vacía = otra pantalla</span></div>
                                                <div><span class="hm-format-example-tag">[RECORDATORIO]</span></div>
                                                <div>Traer Biblia y cuaderno de notas.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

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
                              rows="16"
                              placeholder="[VERSO 1]&#10;Escribe aquí la primera estrofa&#10;en 2 a 6 líneas...&#10;&#10;[CORO]&#10;/Santo, Santo, Santo es el Señor/"><?= htmlspecialchars($song['contenido'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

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

                    <div id="structureWarning" class="alert alert-warning py-2 px-3 small mt-2 mb-0 d-none" role="alert"></div>
                </div>
            </div>

            <!-- Tarjeta: Constructor de Mix (visible SOLO cuando el tipo seleccionado es Mix) -->
            <div id="mixBuilderCard" class="card mt-4 d-none">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-collection-play me-2 text-warning"></i>Alabanzas del Mix</span>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <?php if ($maxChars > 0): ?>
                            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-medium">
                                Máx. <?= $maxChars ?> caracteres/línea
                            </span>
                        <?php endif; ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                            <span id="mixCountBadge">0</span> alabanzas
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Guía visual en acordeón contraíble (cerrada por defecto) para armar un Mix -->
                    <div class="accordion hm-format-guide" id="mixGuideAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="mixGuideHeading">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mixGuideBody" aria-expanded="false" aria-controls="mixGuideBody">
                                    <i class="bi bi-lightbulb-fill me-2"></i>Cómo armar y formatear un Mix correctamente
                                </button>
                            </h2>
                            <div id="mixGuideBody" class="accordion-collapse collapse" aria-labelledby="mixGuideHeading" data-bs-parent="#mixGuideAccordion">
                                <div class="accordion-body">
                                    <ol class="hm-format-guide-list">
                                        <li><strong>Alabanzas existentes:</strong> busca por título, código o letra y presiona <strong>Agregar existente</strong>. Puedes adaptar o acortar su letra dentro del Mix <strong>sin modificar la canción original</strong> del himnario.</li>
                                        <li><strong>Alabanzas no existentes:</strong> presiona <strong>Agregar alabanza no existente</strong> para incluir una canción que solo vivirá dentro de este Mix.</li>
                                        <li><strong>Formato de diapositivas en cada alabanza:</strong> deja <strong>una línea vacía</strong> (<kbd>Enter</kbd> dos veces) para separar diapositivas (ideal <strong>2 a 6 líneas</strong> por diapositiva), pon los títulos entre corchetes (<code>[VERSO 1]</code>, <code>[CORO]</code>, <code>[PUENTE]</code>) y usa <code>/ /</code> para repeticiones.</li>
                                        <li><strong>Orden y revisión:</strong> ordena las alabanzas con las flechas <strong>↑ / ↓</strong> y revisa todas las diapositivas en la <strong>Vista Previa</strong> <span class="d-none d-lg-inline">a la derecha</span><span class="d-lg-none">abajo</span> antes de guardar.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Controles para agregar alabanza existente o nueva -->
                    <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-4">
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-lg-8">
                                <label for="mixSongSelector" class="form-label small fw-semibold mb-1">Agregar alabanza existente</label>
                                <div class="d-flex flex-column flex-sm-row gap-2">
                                    <div class="input-group input-group-sm flex-shrink-0" style="max-width: 210px;">
                                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                        <input type="search" id="mixSongSearch" class="form-control" placeholder="Buscar..." autocomplete="off" aria-label="Buscar alabanza existente">
                                    </div>
                                    <select id="mixSongSelector" class="form-select form-select-sm">
                                        <option value="">Selecciona una alabanza...</option>
                                        <?php foreach ($groupedSongs as $letter => $songsInGroup): ?>
                                            <optgroup label="<?= htmlspecialchars($letter === '#' ? 'Otros' : 'Letra ' . $letter, ENT_QUOTES, 'UTF-8') ?>">
                                                <?php foreach ($songsInGroup as $item): ?>
                                                    <?php $displayTitle = $formatSongTitle((string) $item['titulo']); ?>
                                                    <option value="<?= (int) $item['id'] ?>"
                                                            data-codigo="<?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-titulo="<?= htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8') ?>"
                                                            data-tono="<?= htmlspecialchars($item['tono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        [<?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?>]
                                                        <?= htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8') ?>
                                                        <?= !empty($item['tono']) ? ' (' . htmlspecialchars($item['tono'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" id="btnAddMixSong" class="btn btn-warning btn-sm text-nowrap">
                                        <i class="bi bi-plus-lg me-1"></i>Agregar existente
                                    </button>
                                </div>
                            </div>
                            <div class="col-12 col-lg-4 d-grid">
                                <button type="button" id="btnAddCustomMixSong" class="btn btn-outline-primary btn-sm text-nowrap">
                                    <i class="bi bi-file-earmark-plus me-1"></i>Agregar alabanza no existente
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Lista editable y reordenable de alabanzas del Mix -->
                    <label class="form-label small fw-semibold mb-2">Contenido y orden de proyección del Mix</label>
                    <div id="mixList" class="d-flex flex-column gap-3"></div>
                </div>
                <div class="card-footer py-2 d-flex justify-content-end">
                    <button type="button" class="btn btn-outline-secondary btn-sm btn-scroll-top" title="Volver arriba">
                        <i class="bi bi-arrow-up me-1"></i>Ir arriba
                    </button>
                </div>
            </div>
        </div>

        <!-- Columna derecha: Vista previa automática de diapositivas en vivo (oculta cuando es Mix) -->
        <div id="liveSlidesCol" class="col-lg-4">
            <div id="liveSlidesPreviewCard" class="card h-100 d-flex flex-column">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-1 py-2 px-3 flex-shrink-0">
                    <span class="small fw-semibold"><i class="bi bi-easel me-1 text-primary"></i>Vista Previa</span>
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <span id="previewBaseFontBadge" class="badge bg-light text-dark border fw-normal"></span>
                        <span id="previewSlidesCount" class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">0</span>
                    </div>
                </div>
                <div class="hm-live-slides-wrap">
                    <div id="liveSlidesGrid" class="hm-live-slides-grid"></div>
                </div>
                <div class="card-footer py-2 px-2 d-flex justify-content-between align-items-center gap-2 flex-shrink-0">
                    <button type="button" id="btnPreviewScrollUp" class="btn btn-outline-secondary btn-sm flex-fill" title="Diapositiva anterior" disabled>
                        <i class="bi bi-chevron-up me-1"></i>Subir
                    </button>
                    <button type="button" id="btnPreviewScrollDown" class="btn btn-outline-secondary btn-sm flex-fill" title="Siguiente diapositiva" disabled>
                        <i class="bi bi-chevron-down me-1"></i>Bajar
                    </button>
                </div>
            </div>
        </div>

        <!-- Fila inferior completa: Datos de la Canción (Tipo, Tono, Himnario, Autores y Permisos) -->
        <div class="col-12">
            <div class="card">
                <div class="card-header fw-semibold">
                    <i class="bi bi-sliders me-2 text-primary"></i>Datos de la Canción
                </div>
                <div class="card-body">
                    <!-- Metadatos, Himnario, Observaciones y Permisos -->
                    <div class="row g-3 mb-3">
                        <div class="col-sm-4 col-lg-2">
                            <label for="id_tono" class="form-label small fw-semibold">Tono</label>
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
                        <div class="col-6 col-sm-4 col-lg-2">
                            <label for="pagina" class="form-label small fw-semibold">
                                Página
                                <i class="bi bi-info-circle text-muted ms-1" role="button" tabindex="0"
                                   data-bs-toggle="tooltip" data-bs-placement="top"
                                   title="Extraído desde el himnario físico" aria-label="Extraído desde el himnario físico"></i>
                            </label>
                            <input type="number" class="form-control non-negative-int" id="pagina" name="pagina"
                                   min="0" step="1" inputmode="numeric"
                                   value="<?= htmlspecialchars((string) ($song['pagina'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-6 col-sm-4 col-lg-2">
                            <label for="numero" class="form-label small fw-semibold">
                                N° Himnario
                                <i class="bi bi-info-circle text-muted ms-1" role="button" tabindex="0"
                                   data-bs-toggle="tooltip" data-bs-placement="top"
                                   title="Extraído desde el himnario físico" aria-label="Extraído desde el himnario físico"></i>
                            </label>
                            <input type="number" class="form-control non-negative-int" id="numero" name="numero"
                                   min="0" step="1" inputmode="numeric"
                                   value="<?= htmlspecialchars((string) ($song['numero'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-lg-6">
                            <label for="obs" class="form-label small fw-semibold">Observaciones</label>
                            <input type="text" class="form-control" id="obs" name="obs" maxlength="200"
                                   value="<?= htmlspecialchars($song['obs'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <?php if ($isAdmin): ?>
                        <div class="border-top border-bottom py-2 mb-4 d-flex flex-wrap gap-4">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="editable" name="editable"
                                       <?= (!$isEdit || (int) ($song['editable'] ?? 1) === 1) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="editable">Permitir edición a Editores</label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="eliminable" name="eliminable"
                                       <?= ($isEdit && (int) ($song['eliminable'] ?? 0) === 1) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="eliminable">Permitir eliminación a Editores</label>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Selectores múltiples: Autores / Intérpretes y Tags / Tópicos -->
                    <div class="row g-4">
                        <!-- Izquierda: Selector múltiple de autores -->
                        <div class="col-lg-6">
                            <div class="hm-author-section my-0 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                    <label for="authorSearch" class="form-label small fw-semibold mb-0">Autor(es) / Intérprete(s)</label>
                                    <div class="d-flex align-items-center gap-2">
                                        <span id="authorCountLabel" class="small text-muted">0 seleccionados</span>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.76rem;"
                                                data-bs-toggle="modal" data-bs-target="#quickAuthorModal"
                                                title="Agregar un autor o intérprete nuevo sin salir de esta pantalla">
                                            <i class="bi bi-plus-lg me-1"></i>Nuevo
                                        </button>
                                    </div>
                                </div>

                                <div id="selectedAuthorChips" class="hm-author-chips mb-2"></div>

                                <div class="input-group input-group-sm mb-3">
                                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                    <input type="text" id="authorSearch" class="form-control" placeholder="Buscar autor o intérprete...">
                                </div>

                                <div id="authorChecklist" class="hm-author-list" role="group" aria-label="Lista de autores e intérpretes">
                                    <?php if (empty($groupedAuthors)): ?>
                                        <div class="text-center text-muted small py-3" id="authorEmptyMsg">No hay autores ni intérpretes registrados aún.</div>
                                    <?php else: ?>
                                        <?php foreach ($groupedAuthors as $letter => $authorsInGroup): ?>
                                            <?php $groupLabel = $letter === '#' ? 'Otros' : 'Letra ' . $letter; ?>
                                            <div class="hm-author-group" data-group-label="<?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?>">
                                                <div class="hm-author-group-header"><?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?></div>
                                                <?php foreach ($authorsInGroup as $author): ?>
                                                    <?php $isChecked = in_array((int) $author['id'], $selectedIds, true); ?>
                                                    <label class="hm-author-option <?= $isChecked ? 'is-selected' : '' ?>">
                                                        <input type="checkbox" class="form-check-input m-0 author-checkbox"
                                                               name="autores[]"
                                                               value="<?= (int) $author['id'] ?>"
                                                               data-author-name="<?= htmlspecialchars($author['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                                               <?= $isChecked ? 'checked' : '' ?>>
                                                        <span class="text-truncate"><?= htmlspecialchars($author['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="form-text mt-2">Haz clic o toca cada autor o intérprete para marcarlo o quitarlo fácilmente.</div>
                            </div>
                        </div>

                        <!-- Derecha: Selector múltiple de Tags / Tópicos -->
                        <div class="col-lg-6">
                            <div class="hm-author-section my-0 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                    <label for="tagSearch" class="form-label small fw-semibold mb-0">Tags / Tópicos</label>
                                    <div class="d-flex align-items-center gap-2">
                                        <span id="tagCountLabel" class="small text-muted">0 seleccionados</span>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.76rem;"
                                                data-bs-toggle="modal" data-bs-target="#quickTagModal"
                                                title="Agregar un tag o tópico nuevo sin salir de esta pantalla">
                                            <i class="bi bi-plus-lg me-1"></i>Nuevo
                                        </button>
                                    </div>
                                </div>

                                <div id="selectedTagChips" class="hm-author-chips mb-2"></div>

                                <div class="input-group input-group-sm mb-3">
                                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                    <input type="text" id="tagSearch" class="form-control" placeholder="Buscar tópico (ej: infantil, piedad)...">
                                </div>

                                <div id="tagChecklist" class="hm-author-list" role="group" aria-label="Lista de tags y tópicos">
                                    <?php if (empty($groupedTags)): ?>
                                        <div class="text-center text-muted small py-3" id="tagEmptyMsg">No hay tags ni tópicos registrados aún.</div>
                                    <?php else: ?>
                                        <?php foreach ($groupedTags as $letter => $tagsInGroup): ?>
                                            <?php $groupLabel = $letter === '#' ? 'Otros' : 'Letra ' . $letter; ?>
                                            <div class="hm-author-group" data-group-label="<?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?>">
                                                <div class="hm-author-group-header"><?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?></div>
                                                <?php foreach ($tagsInGroup as $tagItem): ?>
                                                    <?php
                                                    $isTagChecked = in_array((int) $tagItem['id'], $selectedTagIds, true);
                                                    $tagColor     = \App\Repositories\TagRepository::normalizeColor($tagItem['color'] ?? 'primary');
                                                    $tagBadgeCls  = \App\Repositories\TagRepository::badgeClasses($tagColor);
                                                    ?>
                                                    <label class="hm-author-option <?= $isTagChecked ? 'is-selected' : '' ?>">
                                                        <input type="checkbox" class="form-check-input m-0 tag-checkbox"
                                                               name="tags[]"
                                                               value="<?= (int) $tagItem['id'] ?>"
                                                               data-tag-name="<?= htmlspecialchars($tagItem['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                                               data-tag-color="<?= htmlspecialchars($tagColor, ENT_QUOTES, 'UTF-8') ?>"
                                                               <?= $isTagChecked ? 'checked' : '' ?>>
                                                        <span class="badge rounded-pill <?= $tagBadgeCls ?> fw-normal text-truncate">#<?= htmlspecialchars($tagItem['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="form-text mt-2">Clasifica la canción por tema (infantil, piedad, limpieza, navidad, etc.).</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <?php if ($canDelete): ?>
                            <button type="submit" form="deleteSongForm" class="btn btn-outline-danger btn-sm"
                                    onclick="return confirm('¿Seguro que deseas eliminar esta canción?');">
                                <i class="bi bi-trash me-1"></i>Eliminar Canción
                            </button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm btn-scroll-top" title="Volver arriba">
                            <i class="bi bi-arrow-up me-1"></i>Ir arriba
                        </button>
                    </div>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Registrar Canción' ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php if ($canDelete): ?>
    <form id="deleteSongForm"
          action="<?= htmlspecialchars($baseUrl . '/songs/delete/' . (int) $song['id'], ENT_QUOTES, 'UTF-8') ?>"
          method="POST" class="d-none">
        <?= \App\Core\Csrf::field() ?>
    </form>
<?php endif; ?>

<!-- Modal rápido para crear un autor sin salir de la canción -->
<div class="modal fade" id="quickAuthorModal" tabindex="-1" aria-labelledby="quickAuthorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form id="quickAuthorForm" class="modal-content">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title h6 fw-bold" id="quickAuthorModalLabel">
                    <i class="bi bi-mic me-2 text-primary"></i>Nuevo Autor / Intérprete
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="quickAuthorError" class="alert alert-danger py-2 px-3 small d-none" role="alert"></div>
                <label for="quickAuthorName" class="form-label small fw-semibold">Nombre del Autor / Intérprete / Ministerio *</label>
                <input type="text" class="form-control form-control-sm" id="quickAuthorName" name="nombre"
                       maxlength="128" required placeholder="Ej: Marcos Witt">
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" id="btnSaveQuickAuthor" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-lg me-1"></i>Guardar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal rápido para crear un tag o tópico sin salir de la canción -->
<div class="modal fade" id="quickTagModal" tabindex="-1" aria-labelledby="quickTagModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form id="quickTagForm" class="modal-content">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title h6 fw-bold" id="quickTagModalLabel">
                    <i class="bi bi-hash me-1 text-primary"></i>Nuevo Tag / Tópico
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="quickTagError" class="alert alert-danger py-2 px-3 small d-none" role="alert"></div>
                <div class="mb-3">
                    <label for="quickTagName" class="form-label small fw-semibold">Nombre del Tag / Tópico *</label>
                    <input type="text" class="form-control form-control-sm" id="quickTagName" name="nombre"
                           maxlength="64" required placeholder="Ej: Infantil, Piedad, Limpieza">
                </div>
                <div>
                    <label class="form-label small fw-semibold d-block">Color (Bootstrap)</label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach (\App\Repositories\TagRepository::COLORS as $cKey => $cLabel): ?>
                            <?php $cBadgeCls = \App\Repositories\TagRepository::badgeClasses($cKey); ?>
                            <div>
                                <input type="radio" class="btn-check quick-tag-color-radio" name="color"
                                       id="quick_tag_color_<?= htmlspecialchars($cKey, ENT_QUOTES, 'UTF-8') ?>"
                                       value="<?= htmlspecialchars($cKey, ENT_QUOTES, 'UTF-8') ?>"
                                       <?= $cKey === 'primary' ? 'checked' : '' ?>>
                                <label class="badge rounded-pill <?= $cBadgeCls ?> px-2 py-1"
                                       for="quick_tag_color_<?= htmlspecialchars($cKey, ENT_QUOTES, 'UTF-8') ?>"
                                       style="cursor: pointer; font-size: 0.76rem;">
                                    <?= htmlspecialchars($cLabel, ENT_QUOTES, 'UTF-8') ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" id="btnSaveQuickTag" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-lg me-1"></i>Guardar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const maxCharsPerLine = <?= $maxChars ?>;
    const projectorConfig = <?= json_encode($projectorConfig, $jsonFlags) ?>;
    let mixItems          = <?= json_encode($initialMix, $jsonFlags) ?>;

    const typeSelect           = document.getElementById('id_tipo_cancion');
    const editorMainCol        = document.getElementById('editorMainCol');
    const liveSlidesCol        = document.getElementById('liveSlidesCol');
    const lyricsCard           = document.getElementById('lyricsCard');
    const liveSlidesCard       = document.getElementById('liveSlidesPreviewCard');
    const liveSlidesGrid       = document.getElementById('liveSlidesGrid');
    const btnPreviewScrollUp   = document.getElementById('btnPreviewScrollUp');
    const btnPreviewScrollDown = document.getElementById('btnPreviewScrollDown');
    const previewSlidesCount   = document.getElementById('previewSlidesCount');
    const previewBaseFontBadge = document.getElementById('previewBaseFontBadge');
    const lyricsTextarea       = document.getElementById('contenido');
    const btnMarkTitle         = document.getElementById('btnMarkTitle');
    const btnMarkRepeat        = document.getElementById('btnMarkRepeat');
    const currentLineCounter   = document.getElementById('currentLineCounter');
    const lineLimitWarning     = document.getElementById('lineLimitWarning');
    const lineLimitStatus      = document.getElementById('lineLimitStatus');
    const structureWarning     = document.getElementById('structureWarning');
    const SONG_CONTENT_URL_BASE = <?= json_encode($baseUrl . '/songs/content/', $jsonFlags) ?>;
    const mixBuilderCard        = document.getElementById('mixBuilderCard');
    const mixSongSearch         = document.getElementById('mixSongSearch');
    const mixSelector           = document.getElementById('mixSongSelector');
    const btnAddMixSong         = document.getElementById('btnAddMixSong');
    const btnAddCustomMixSong   = document.getElementById('btnAddCustomMixSong');
    const mixList               = document.getElementById('mixList');
    const mixCountBadge         = document.getElementById('mixCountBadge');

    const authorChecklist    = document.getElementById('authorChecklist');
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
    function isTitleLineText(lineText) {
        return /^\[.+\]$/.test(String(lineText || '').trim());
    }

    function updateLineLimitFeedback(hitHardLimit = false) {
        if (!lyricsTextarea || maxCharsPerLine <= 0) return;

        const value            = lyricsTextarea.value;
        const cursorPos        = lyricsTextarea.selectionStart || 0;
        const currentLineIndex = value.slice(0, cursorPos).split('\n').length - 1;
        const lines            = value.split('\n');
        const currentLineText  = (lines[currentLineIndex] || '').trim();
        const currentLen       = Array.from(currentLineText).length;

        if (currentLineCounter) {
            const isTitleLine = isTitleLineText(currentLineText);
            const isAtLimit   = !isTitleLine && currentLen >= maxCharsPerLine;
            const isOver      = !isTitleLine && currentLen > maxCharsPerLine;
            currentLineCounter.className = (isOver || hitHardLimit) ? 'text-danger fw-semibold' : (isAtLimit ? 'text-warning-emphasis fw-semibold' : 'text-muted');
            if (isTitleLine) {
                currentLineCounter.innerHTML = `Línea ${currentLineIndex + 1}: <strong>Título de sección</strong>`;
            } else if (hitHardLimit) {
                currentLineCounter.innerHTML = `Línea ${currentLineIndex + 1}: <strong>${currentLen}</strong> / ${maxCharsPerLine} · Límite alcanzado (presiona Enter)`;
            } else {
                currentLineCounter.innerHTML = `Línea ${currentLineIndex + 1}: <strong>${currentLen}</strong> / ${maxCharsPerLine} caracteres`;
            }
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

    // 2b. Alertas inteligentes de estructura: slides muy largas y títulos sin [corchetes]
    const unbracketedTitleRegex = /^(coro|pre[- ]?coro|estrofa|verso|puente|intro|introducci[oó]n|final|outro|interludio|tag|coda|refr[aá]n|bis|solo)(\s*\d+|\s*[IVX]+)?\s*:?$/i;

    function updateStructureFeedback() {
        if (!lyricsTextarea || !structureWarning) return;
        const raw = lyricsTextarea.value || '';
        if (raw.trim() === '') {
            structureWarning.classList.add('d-none');
            structureWarning.innerHTML = '';
            return;
        }

        const issues = [];
        const blocks = parseLyricsIntoSlideBlocks(raw);
        const longSlides = [];
        blocks.forEach((b, idx) => {
            if (b.lines.length > 6) {
                longSlides.push(`Diapositiva #${idx + 1} (${b.lines.length} líneas)`);
            }
        });
        if (longSlides.length > 0) {
            issues.push(
                `<div><i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Texto muy largo en una sola diapositiva:</strong> ${escapeHtml(longSlides.join(', '))}. Presiona <strong>Enter dos veces</strong> entre cada estrofa para dividirla en varias diapositivas (ideal 2 a 6 líneas).</div>`
            );
        }

        const unbracketed = [];
        raw.replace(/\r\n?/g, '\n').split('\n').forEach((line, idx) => {
            const trimmed = line.trim();
            if (trimmed !== '' && !isTitleLineText(trimmed) && unbracketedTitleRegex.test(trimmed)) {
                unbracketed.push({ lineNum: idx + 1, text: trimmed });
            }
        });
        if (unbracketed.length > 0) {
            const sample = unbracketed.slice(0, 4).map(u => `Línea ${u.lineNum} (<code>${escapeHtml(u.text)}</code>)`).join(', ');
            issues.push(
                `<div class="d-flex flex-wrap align-items-center justify-content-between gap-2"><span><i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Posibles títulos sin corchetes:</strong> ${sample}. Escríbelos como <code>[CORO]</code> o <code>[VERSO 1]</code> para que destaquen en el proyector.</span><button type="button" id="btnAutoFixTitles" class="btn btn-warning btn-sm py-0 px-2 fw-semibold text-nowrap"><i class="bi bi-magic me-1"></i>Corregir títulos [ ]</button></div>`
            );
        }

        if (issues.length > 0) {
            structureWarning.innerHTML = `<div class="d-flex flex-column gap-2">${issues.join('')}</div>`;
            structureWarning.classList.remove('d-none');
            document.getElementById('btnAutoFixTitles')?.addEventListener('click', autoFixUnbracketedTitles);
        } else {
            structureWarning.classList.add('d-none');
            structureWarning.innerHTML = '';
        }
    }

    function autoFixUnbracketedTitles() {
        if (!lyricsTextarea) return;
        const fixed = lyricsTextarea.value.replace(/\r\n?/g, '\n').split('\n').map(line => {
            const trimmed = line.trim();
            if (trimmed !== '' && !isTitleLineText(trimmed) && unbracketedTitleRegex.test(trimmed)) {
                const clean = trimmed.replace(/:+$/, '').trim().toUpperCase();
                return `[${clean}]`;
            }
            return line;
        }).join('\n');
        lyricsTextarea.value = fixed;
        handleLyricsUpdate(false);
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
        handleLyricsUpdate();
    }

    btnMarkTitle?.addEventListener('click', () => wrapSelection('[', ']', 'CORO', true, true));
    btnMarkRepeat?.addEventListener('click', () => wrapSelection('/', '/', 'texto repetido', false, false));

    // 3b. Vista previa automática de diapositivas en vivo (con cálculo real del porte de letra)
    function getPreviewStyleConfig() {
        let saved = null;
        try {
            const raw = localStorage.getItem('himnario_projector_prefs');
            if (raw) saved = JSON.parse(raw);
        } catch {}
        const bg   = saved?.bg_color || projectorConfig.bg_color || '#0f172a';
        const text = saved?.text_color || projectorConfig.text_color || '#f8fafc';
        const font = Number(saved?.font_size) || Number(projectorConfig.font_size) || 68;
        return { bg, text, font };
    }

    function computePreviewAccent(bgHex) {
        const clean = String(bgHex || '').replace('#', '');
        if (clean.length !== 6) return '#fbbf24';
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        return lum < 0.5 ? '#fbbf24' : '#4f46e5';
    }

    function formatPreviewLyricsHtml(text) {
        return escapeHtml(text).replace(/(\/+)/g, '<span class="stage-slash">$1</span>');
    }

    function parseLyricsIntoSlideBlocks(rawText) {
        const normalized = String(rawText || '').replace(/\r\n?/g, '\n');
        const blocks = [];
        const regex = /[^\n]+(?:\n(?!\s*\n)[^\n]+)*/g;
        let match;
        while ((match = regex.exec(normalized)) !== null) {
            const start = match.index;
            const end   = start + match[0].length;
            const rawLines = match[0].split('\n').map(l => l.trim()).filter(Boolean);
            if (rawLines.length === 0) continue;
            let section = '';
            const lines = [...rawLines];
            const secMatch = lines[0].match(/^\[(.+)\]$/);
            if (secMatch) {
                section = secMatch[1].trim().toUpperCase();
                lines.shift();
            }
            if (lines.length === 0) continue;
            blocks.push({ start, end, raw: rawLines.join('\n'), section, lines, text: lines.join('\n') });
        }
        return blocks;
    }

    function movePreviewSlide(index, delta) {
        const targetIdx = index + delta;
        if (targetIdx < 0 || targetIdx >= currentPreviewBlocks.length) return;

        const reordered = [...currentPreviewBlocks];
        [reordered[index], reordered[targetIdx]] = [reordered[targetIdx], reordered[index]];

        const newText = reordered.map(b => b.raw).join('\n\n');
        lyricsTextarea.value = newText;

        // Calcular posición del bloque movido para mantenerlo seleccionado y visible
        let cursorOffset = 0;
        for (let i = 0; i < targetIdx; i++) {
            cursorOffset += reordered[i].raw.length + 2;
        }
        const targetLen = reordered[targetIdx].raw.length;
        lyricsTextarea.focus();
        lyricsTextarea.setSelectionRange(cursorOffset, cursorOffset + targetLen);

        lastRenderedLyrics = null;
        lastActivePreviewIdx = -1;
        handleLyricsUpdate(false);
    }

    let lastRenderedLyrics = null;
    let currentPreviewBlocks = [];

    function fitPreviewSlideCard(card, baseFontSize) {
        const stageEl  = card.querySelector('.hm-preview-stage');
        const lyricsEl = card.querySelector('.hm-preview-lyrics');
        if (!stageEl || !lyricsEl) return;

        const stageW = stageEl.clientWidth || 280;
        const scaleRatio = stageW / 920;
        let px = Math.max(8, baseFontSize * scaleRatio);
        const minPx = Math.max(6, 18 * scaleRatio);

        lyricsEl.style.fontSize = `${px}px`;
        const maxH = stageEl.clientHeight - 4;
        const maxW = stageEl.clientWidth - 4;

        let guard = 0;
        while (px > minPx && guard < 80 && (lyricsEl.scrollHeight > maxH || lyricsEl.scrollWidth > maxW)) {
            px -= Math.max(0.5, 2 * scaleRatio);
            lyricsEl.style.fontSize = `${px}px`;
            guard++;
        }
    }

    let lastActivePreviewIdx = -1;

    function updatePreviewNavButtons(activeIdx) {
        const total = currentPreviewBlocks.length;
        if (btnPreviewScrollUp) {
            btnPreviewScrollUp.disabled = total === 0 || (activeIdx !== -1 && activeIdx <= 0);
        }
        if (btnPreviewScrollDown) {
            btnPreviewScrollDown.disabled = total === 0 || (activeIdx !== -1 && activeIdx >= total - 1);
        }
    }

    function scrollPreviewCardInsideGrid(card) {
        if (!liveSlidesGrid || !card) return;
        const cardTop = card.offsetTop;
        const cardBottom = cardTop + card.offsetHeight;
        const viewTop = liveSlidesGrid.scrollTop;
        const viewBottom = viewTop + liveSlidesGrid.clientHeight;

        if (cardTop < viewTop) {
            liveSlidesGrid.scrollTo({ top: Math.max(0, cardTop - 8), behavior: 'smooth' });
        } else if (cardBottom > viewBottom) {
            liveSlidesGrid.scrollTo({ top: cardBottom - liveSlidesGrid.clientHeight + 8, behavior: 'smooth' });
        }
    }

    function isDesktopPreviewLayout() {
        return window.matchMedia && window.matchMedia('(min-width: 992px)').matches;
    }

    function selectPreviewSlide(targetIdx) {
        const total = currentPreviewBlocks.length;
        if (total === 0) return;
        const safeIdx = Math.max(0, Math.min(total - 1, targetIdx));
        const block = currentPreviewBlocks[safeIdx];
        if (!block) return;

        if (isDesktopPreviewLayout()) {
            if (block.isMixSlide) {
                const mixCard = mixList?.querySelector(`.hm-mix-card[data-index="${block.mixItemIndex}"]`);
                const mixTa   = mixCard?.querySelector('.mix-item-content-input');
                if (mixTa) {
                    mixTa.focus();
                    mixTa.setSelectionRange(block.start, block.end);
                }
            } else {
                lyricsTextarea.focus();
                lyricsTextarea.setSelectionRange(block.start, block.end);
                updateLineLimitFeedback(false);
            }
        }

        liveSlidesGrid?.querySelectorAll('.hm-preview-slide-card').forEach((card, idx) => {
            const isActive = idx === safeIdx;
            card.classList.toggle('is-active', isActive);
            if (isActive) {
                scrollPreviewCardInsideGrid(card);
            }
        });
        lastActivePreviewIdx = safeIdx;
        updatePreviewNavButtons(safeIdx);
    }

    function highlightActivePreviewSlide() {
        if (!liveSlidesGrid) return;
        if (isMixSelected()) {
            updatePreviewNavButtons(lastActivePreviewIdx);
            return;
        }
        if (!lyricsTextarea) return;
        const pos = lyricsTextarea.selectionStart || 0;
        let activeIdx = -1;
        currentPreviewBlocks.forEach((b, idx) => {
            if (pos >= b.start && pos <= b.end) activeIdx = idx;
        });
        const allowAutoScroll = isDesktopPreviewLayout();
        liveSlidesGrid.querySelectorAll('.hm-preview-slide-card').forEach((card, idx) => {
            const isActive = idx === activeIdx;
            card.classList.toggle('is-active', isActive);
            if (allowAutoScroll && isActive && activeIdx !== lastActivePreviewIdx) {
                scrollPreviewCardInsideGrid(card);
            }
        });
        lastActivePreviewIdx = activeIdx;
        updatePreviewNavButtons(activeIdx);
    }

    function buildMixPreviewBlocks() {
        const allBlocks = [];
        mixItems.forEach((item, mixIdx) => {
            const songTitle = String(item.titulo || '').trim() || `Alabanza #${mixIdx + 1}`;
            const parsed    = parseLyricsIntoSlideBlocks(item.contenido || '');
            parsed.forEach(b => {
                allBlocks.push({
                    ...b,
                    isMixSlide: true,
                    mixItemIndex: mixIdx,
                    songTitle,
                });
            });
        });
        return allBlocks;
    }

    function renderLiveSlidesPreview(force = false) {
        if (!liveSlidesGrid) return;
        const mixMode = isMixSelected();
        const signature = mixMode
            ? 'MIX::' + JSON.stringify(mixItems.map(i => [i.titulo || '', i.contenido || '']))
            : 'SONG::' + (lyricsTextarea?.value || '');

        if (!force && signature === lastRenderedLyrics) {
            highlightActivePreviewSlide();
            return;
        }
        lastRenderedLyrics   = signature;
        currentPreviewBlocks = mixMode
            ? buildMixPreviewBlocks()
            : parseLyricsIntoSlideBlocks(lyricsTextarea?.value || '');

        const styleCfg = getPreviewStyleConfig();
        const accent   = computePreviewAccent(styleCfg.bg);

        if (previewBaseFontBadge) {
            previewBaseFontBadge.textContent = `Tamaño base: ${styleCfg.font}px`;
        }
        if (previewSlidesCount) {
            previewSlidesCount.textContent = currentPreviewBlocks.length === 1
                ? '1 diapositiva'
                : `${currentPreviewBlocks.length} diapositivas`;
        }

        liveSlidesGrid.innerHTML = '';

        if (currentPreviewBlocks.length === 0) {
            liveSlidesGrid.innerHTML = `
                <div class="text-center text-muted small py-4 w-100">
                    <i class="bi bi-easel2 d-block fs-4 mb-1 opacity-50"></i>
                    ${mixMode
                        ? 'Agrega alabanzas al Mix y escribe sus letras para previsualizar todas las diapositivas en orden.'
                        : 'Escribe la letra arriba y separa cada diapositiva con una línea vacía para ver cómo quedará en pantalla.'}
                </div>`;
            updatePreviewNavButtons(-1);
            return;
        }

        currentPreviewBlocks.forEach((block, idx) => {
            const card = document.createElement('div');
            card.className = 'hm-preview-slide-card';
            card.title = 'Haz clic para ir a esta diapositiva en el editor';

            const headingHtml = block.section
                ? `<div class="stage-section-heading">${escapeHtml(block.section)}</div>`
                : '';

            const isFirst = idx === 0;
            const isLast  = idx === currentPreviewBlocks.length - 1;

            const metaLabel = block.isMixSlide
                ? `#${idx + 1} · ${escapeHtml(block.songTitle)}${block.section ? ' · ' + escapeHtml(block.section) : ''}`
                : `#${idx + 1}${block.section ? ' · ' + escapeHtml(block.section) : ''} <span class="text-muted fw-normal">(${block.lines.length} ${block.lines.length === 1 ? 'línea' : 'líneas'})</span>`;

            const reorderControls = block.isMixSlide
                ? ''
                : `<div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Reordenar diapositiva">
                            <button type="button" class="btn btn-outline-secondary py-0 px-1 btn-slide-up" ${isFirst ? 'disabled' : ''} title="Subir diapositiva" aria-label="Subir">
                                <i class="bi bi-arrow-up"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary py-0 px-1 btn-slide-down" ${isLast ? 'disabled' : ''} title="Bajar diapositiva" aria-label="Bajar">
                                <i class="bi bi-arrow-down"></i>
                            </button>
                        </div>
                    </div>`;

            card.innerHTML = `
                <div class="hm-preview-stage" style="background-color: ${escapeHtml(styleCfg.bg)}; color: ${escapeHtml(styleCfg.text)}; --stage-accent: ${escapeHtml(accent)};">
                    <div class="hm-preview-lyrics">${headingHtml}<div>${formatPreviewLyricsHtml(block.text)}</div></div>
                </div>
                <div class="hm-preview-meta">
                    <span class="fw-semibold text-truncate">${metaLabel}</span>
                    ${reorderControls}
                </div>
            `;

            if (!block.isMixSlide) {
                card.querySelector('.btn-slide-up')?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    movePreviewSlide(idx, -1);
                });
                card.querySelector('.btn-slide-down')?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    movePreviewSlide(idx, 1);
                });
            }

            card.addEventListener('click', () => {
                if (block.isMixSlide) {
                    selectPreviewSlide(idx);
                } else {
                    lyricsTextarea.focus();
                    lyricsTextarea.setSelectionRange(block.start, block.end);
                    updateLineLimitFeedback();
                    highlightActivePreviewSlide();
                }
            });

            liveSlidesGrid.appendChild(card);
        });

        requestAnimationFrame(() => {
            liveSlidesGrid.querySelectorAll('.hm-preview-slide-card').forEach(card => {
                fitPreviewSlideCard(card, styleCfg.font);
            });
            highlightActivePreviewSlide();
        });
    }

    function enforceLineLengthOnInput() {
        if (!lyricsTextarea || maxCharsPerLine <= 0) return false;
        const value = lyricsTextarea.value;
        const selStart = lyricsTextarea.selectionStart || 0;
        const lines = value.split('\n');

        let changed = false;
        let newCursorPos = selStart;
        let offset = 0;

        const clampedLines = lines.map(line => {
            const lineStart = offset;
            const lineEnd   = offset + line.length;
            offset = lineEnd + 1;

            if (isTitleLineText(line)) return line;

            const chars = Array.from(line);
            if (chars.length <= maxCharsPerLine) return line;

            changed = true;
            const trimmed = chars.slice(0, maxCharsPerLine).join('');
            const removedLen = line.length - trimmed.length;
            if (selStart > lineStart + trimmed.length) {
                if (selStart <= lineEnd) {
                    newCursorPos = lineStart + trimmed.length;
                } else {
                    newCursorPos -= removedLen;
                }
            }
            return trimmed;
        });

        if (changed) {
            lyricsTextarea.value = clampedLines.join('\n');
            const safePos = Math.max(0, Math.min(lyricsTextarea.value.length, newCursorPos));
            lyricsTextarea.setSelectionRange(safePos, safePos);
        }
        return changed;
    }

    lyricsTextarea?.addEventListener('beforeinput', (e) => {
        if (maxCharsPerLine <= 0 || !e.data || e.inputType?.startsWith('delete')) return;
        if (e.data.includes('\n') || e.data.includes('\r')) return;

        const value = lyricsTextarea.value;
        const start = lyricsTextarea.selectionStart || 0;
        const end   = lyricsTextarea.selectionEnd || 0;
        const nextValue = value.slice(0, start) + e.data + value.slice(end);
        const lineStart = nextValue.lastIndexOf('\n', start - 1) + 1;
        const lineEndRaw = nextValue.indexOf('\n', start + e.data.length);
        const lineEnd = lineEndRaw === -1 ? nextValue.length : lineEndRaw;
        const resultingLine = nextValue.slice(lineStart, lineEnd);

        if (isTitleLineText(resultingLine) || resultingLine.trim().startsWith('[')) return;

        if (Array.from(resultingLine).length > maxCharsPerLine) {
            e.preventDefault();
            updateLineLimitFeedback(true);
        }
    });

    function handleLyricsUpdate(enforceLimit = false) {
        const hitLimit = enforceLimit ? enforceLineLengthOnInput() : false;
        updateLineLimitFeedback(hitLimit);
        updateStructureFeedback();
        renderLiveSlidesPreview(false);
    }

    btnPreviewScrollUp?.addEventListener('click', () => {
        const target = lastActivePreviewIdx > 0 ? lastActivePreviewIdx - 1 : 0;
        selectPreviewSlide(target);
    });
    btnPreviewScrollDown?.addEventListener('click', () => {
        const target = lastActivePreviewIdx >= 0 ? lastActivePreviewIdx + 1 : 0;
        selectPreviewSlide(target);
    });

    lyricsTextarea?.addEventListener('input', () => handleLyricsUpdate(true));
    lyricsTextarea?.addEventListener('keyup', () => handleLyricsUpdate(false));
    lyricsTextarea?.addEventListener('click', () => handleLyricsUpdate(false));
    window.addEventListener('resize', () => renderLiveSlidesPreview(true));
    handleLyricsUpdate();

    // 4. Mostrar/ocultar Letra vs Canciones del Mix (y guía de Nota) según Tipo de Canción
    const lyricsGuideAccordion = document.getElementById('lyricsGuideAccordion');
    const noteGuideAccordion   = document.getElementById('noteGuideAccordion');

    function isMixSelected() {
        const opt = typeSelect?.options[typeSelect.selectedIndex];
        return opt?.dataset.isMix === '1';
    }

    function isNoteSelected() {
        const opt = typeSelect?.options[typeSelect.selectedIndex];
        return opt?.dataset.isNote === '1';
    }

    function syncTypeMode() {
        const mixMode  = isMixSelected();
        const noteMode = isNoteSelected();

        if (mixMode) {
            lyricsCard.classList.add('d-none');
            lyricsTextarea.required = false;
            mixBuilderCard.classList.remove('d-none');
        } else {
            lyricsCard.classList.remove('d-none');
            lyricsTextarea.required = true;
            mixBuilderCard.classList.add('d-none');
            lyricsGuideAccordion?.classList.toggle('d-none', noteMode);
            noteGuideAccordion?.classList.toggle('d-none', !noteMode);
        }

        liveSlidesCol?.classList.remove('d-none');
        editorMainCol?.classList.remove('col-12');
        editorMainCol?.classList.add('col-lg-8');

        mixList.querySelectorAll('input[name^="mix_item_"], textarea[name^="mix_item_"]').forEach(el => {
            el.disabled = !mixMode;
        });

        renderLiveSlidesPreview(true);
    }

    typeSelect?.addEventListener('change', syncTypeMode);

    // 5. Selector múltiple de autores con casillas y chips sincronizados (sin Cmd/Ctrl)
    function renderAuthorChips() {
        if (!authorChecklist) return;
        authorChips.innerHTML = '';
        const checkboxes = Array.from(authorChecklist.querySelectorAll('.author-checkbox'));
        const checkedBoxes = checkboxes.filter(cb => cb.checked);

        checkboxes.forEach(cb => {
            cb.closest('.hm-author-option')?.classList.toggle('is-selected', cb.checked);
        });

        authorCountLabel.textContent = checkedBoxes.length === 1
            ? '1 seleccionado'
            : `${checkedBoxes.length} seleccionados`;

        if (checkedBoxes.length === 0) {
            authorChips.innerHTML = '<span class="small text-muted">Ningún autor o intérprete seleccionado</span>';
            return;
        }

        checkedBoxes.forEach(cb => {
            const authorName = cb.dataset.authorName || cb.closest('.hm-author-option')?.textContent.trim() || '';
            const chip = document.createElement('span');
            chip.className = 'hm-author-chip';
            chip.innerHTML = `
                <span>${escapeHtml(authorName)}</span>
                <button type="button" aria-label="Quitar ${escapeHtml(authorName)}">&times;</button>
            `;
            chip.querySelector('button').addEventListener('click', () => {
                cb.checked = false;
                renderAuthorChips();
            });
            authorChips.appendChild(chip);
        });
    }

    authorChecklist?.addEventListener('change', (e) => {
        if (e.target && e.target.classList.contains('author-checkbox')) {
            renderAuthorChips();
        }
    });

    authorSearch?.addEventListener('input', (e) => {
        if (!authorChecklist) return;
        const normalizeText = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const term = normalizeText(e.target.value.trim());
        authorChecklist.querySelectorAll('.hm-author-group').forEach(group => {
            let visibleInGroup = 0;
            group.querySelectorAll('.hm-author-option').forEach(opt => {
                const match = term === '' || normalizeText(opt.textContent).includes(term);
                opt.classList.toggle('d-none', !match);
                if (match) visibleInGroup++;
            });
            group.classList.toggle('d-none', visibleInGroup === 0);
        });
    });

    renderAuthorChips();

    // 6. Constructor de Mix: alabanzas existentes (editables solo para el Mix) y no existentes
    function wrapAnyTextareaSelection(targetTextarea, prefix, suffix, placeholder, uppercase = false, allowToggle = true, onAfter = null) {
        if (!targetTextarea) return;
        const start = targetTextarea.selectionStart;
        const end   = targetTextarea.selectionEnd;
        const value = targetTextarea.value;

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

        targetTextarea.value = value.slice(0, start) + replacement + value.slice(end);
        targetTextarea.focus();
        targetTextarea.setSelectionRange(selectStart, selectEnd);
        if (typeof onAfter === 'function') onAfter();
    }

    function updateMixTextareaLimitInfo(textarea, infoEl) {
        if (!textarea || !infoEl || maxCharsPerLine <= 0) return;
        const lines = textarea.value.split('\n');
        const over = [];
        lines.forEach((rawLine, i) => {
            const trimmed = rawLine.trim();
            if (trimmed === '' || /^\[.+\]$/.test(trimmed)) return;
            const len = Array.from(trimmed).length;
            if (len > maxCharsPerLine) over.push(`Línea ${i + 1} (${len}/${maxCharsPerLine})`);
        });
        if (over.length > 0) {
            infoEl.className = 'small text-warning-emphasis mt-1';
            infoEl.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i>Exceden ${maxCharsPerLine} caracteres: ${escapeHtml(over.join(', '))}`;
        } else {
            infoEl.className = 'small text-muted mt-1';
            infoEl.textContent = 'Separa cada diapositiva con una línea vacía.';
        }
    }

    function renderMixList(focusLastField = null) {
        mixList.innerHTML = '';
        mixCountBadge.textContent = mixItems.length;
        const mixMode = isMixSelected();

        if (mixItems.length === 0) {
            mixList.innerHTML = `
                <div class="border rounded-3 text-center text-muted small py-4 px-3">
                    <i class="bi bi-collection-play d-block fs-4 mb-1 opacity-50"></i>
                    Aún no has agregado alabanzas a este Mix. Elige una existente arriba o presiona <strong>Agregar alabanza no existente</strong>.
                </div>`;
            return;
        }

        mixItems.forEach((item, index) => {
            const isExisting = Number(item.id || 0) > 0;
            const card = document.createElement('div');
            card.className = 'card border hm-mix-card';
            card.dataset.index = String(index);

            const originBadge = isExisting
                ? `<span class="hm-code-badge">${escapeHtml(item.codigo || '')}</span>
                   <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle fw-normal">Editable solo para este Mix</span>`
                : `<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">Alabanza no existente · Solo Mix</span>`;

            const tonoBadge = item.tono
                ? `<span class="badge rounded-pill text-bg-light border text-secondary">${escapeHtml(item.tono)}</span>`
                : '';

            card.innerHTML = `
                <div class="card-header py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                        <span class="badge bg-dark rounded-pill">#${index + 1}</span>
                        ${originBadge}
                        ${tonoBadge}
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary btn-up" ${index === 0 ? 'disabled' : ''} title="Subir alabanza">
                            <i class="bi bi-arrow-up"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-down" ${index === mixItems.length - 1 ? 'disabled' : ''} title="Bajar alabanza">
                            <i class="bi bi-arrow-down"></i>
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-remove" title="Quitar del Mix">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <input type="hidden" name="mix_item_song_id[]" value="${isExisting ? Number(item.id) : ''}" ${mixMode ? '' : 'disabled'}>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Nombre de la alabanza *</label>
                        <input type="text"
                               class="form-control form-control-sm mix-item-title-input"
                               name="mix_item_title[]"
                               maxlength="200"
                               required
                               placeholder="Ej: Alabaré a mi Señor"
                               value="${escapeHtml(item.titulo || '')}"
                               ${mixMode ? '' : 'disabled'}>
                    </div>
                    <div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <label class="form-label small fw-semibold mb-0">Letra y Estructura de Diapositivas *</label>
                            <div class="hm-editor-toolbar d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm btn-mix-title" title="Marcar selección como [TÍTULO]">
                                    <i class="bi bi-type-h2 me-1"></i>Título <code>[ ]</code>
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm btn-mix-repeat" title="Envolver selección con / /">
                                    <i class="bi bi-arrow-repeat me-1"></i>Repetir <code>/ /</code>
                                </button>
                            </div>
                        </div>
                        <textarea class="form-control font-monospace mix-item-content-input"
                                  name="mix_item_content[]"
                                  rows="8"
                                  required
                                  placeholder="Escribe la letra de esta alabanza...&#10;&#10;[CORO]&#10;/Santo, Santo, Santo/"
                                  ${mixMode ? '' : 'disabled'}>${escapeHtml(item.contenido || '')}</textarea>
                        <div class="mix-item-limit-info small text-muted mt-1">Separa cada diapositiva con una línea vacía.</div>
                    </div>
                </div>
            `;

            const titleInput    = card.querySelector('.mix-item-title-input');
            const contentInput  = card.querySelector('.mix-item-content-input');
            const limitInfoEl   = card.querySelector('.mix-item-limit-info');

            titleInput.addEventListener('input', () => {
                mixItems[index].titulo = titleInput.value;
                renderLiveSlidesPreview(false);
            });

            contentInput.addEventListener('input', () => {
                mixItems[index].contenido = contentInput.value;
                updateMixTextareaLimitInfo(contentInput, limitInfoEl);
                renderLiveSlidesPreview(false);
            });

            updateMixTextareaLimitInfo(contentInput, limitInfoEl);

            card.querySelector('.btn-mix-title').addEventListener('click', () => {
                wrapAnyTextareaSelection(contentInput, '[', ']', 'CORO', true, true, () => {
                    mixItems[index].contenido = contentInput.value;
                    updateMixTextareaLimitInfo(contentInput, limitInfoEl);
                    renderLiveSlidesPreview(false);
                });
            });

            card.querySelector('.btn-mix-repeat').addEventListener('click', () => {
                wrapAnyTextareaSelection(contentInput, '/', '/', 'texto repetido', false, false, () => {
                    mixItems[index].contenido = contentInput.value;
                    updateMixTextareaLimitInfo(contentInput, limitInfoEl);
                    renderLiveSlidesPreview(false);
                });
            });

            card.querySelector('.btn-up').addEventListener('click', () => {
                [mixItems[index - 1], mixItems[index]] = [mixItems[index], mixItems[index - 1]];
                renderMixList();
            });

            card.querySelector('.btn-down').addEventListener('click', () => {
                [mixItems[index + 1], mixItems[index]] = [mixItems[index], mixItems[index + 1]];
                renderMixList();
            });

            card.querySelector('.btn-remove').addEventListener('click', () => {
                mixItems.splice(index, 1);
                renderMixList();
            });

            mixList.appendChild(card);

            if (index === mixItems.length - 1 && focusLastField) {
                const targetEl = focusLastField === 'title' ? titleInput : contentInput;
                setTimeout(() => targetEl?.focus(), 30);
            }
        });

        renderLiveSlidesPreview(true);
    }

    btnAddMixSong?.addEventListener('click', async () => {
        const option = mixSelector?.options[mixSelector.selectedIndex];
        const id = parseInt(option?.value || '0', 10);
        if (!id || btnAddMixSong.disabled) return;

        const originalHtml = btnAddMixSong.innerHTML;
        btnAddMixSong.disabled = true;
        btnAddMixSong.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Cargando...';

        try {
            const res  = await fetch(`${SONG_CONTENT_URL_BASE}${id}`, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (!res.ok || !data.ok || !data.song) {
                alert(data.error || 'No se pudo cargar la letra de la alabanza seleccionada.');
                return;
            }

            mixItems.push({
                id: Number(data.song.id),
                codigo: data.song.codigo || option.dataset.codigo || '',
                titulo: data.song.titulo || option.dataset.titulo || '',
                tono: data.song.tono || option.dataset.tono || '',
                contenido: data.song.contenido || '',
            });

            if (mixSongSearch && mixSongSearch.value.trim() !== '') {
                mixSongSearch.value = '';
                filterMixSongSelector('');
            }
            mixSelector.value = '';
            renderMixList('content');
        } catch {
            alert('Error de conexión al cargar la alabanza seleccionada.');
        } finally {
            btnAddMixSong.disabled = false;
            btnAddMixSong.innerHTML = originalHtml;
        }
    });

    // Mini buscador en vivo por título/código/tono y contenido interno de slides
    const SEARCH_LYRICS_URL = <?= json_encode($baseUrl . '/songs/search-lyrics', $jsonFlags) ?>;
    const allMixSelectorGroups = mixSelector
        ? Array.from(mixSelector.querySelectorAll('optgroup')).map(group => ({
            label: group.label,
            options: Array.from(group.querySelectorAll('option')).map(opt => ({
                value: opt.value,
                text: opt.textContent.trim(),
                searchNorm: opt.textContent.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''),
                codigo: opt.dataset.codigo || '',
                titulo: opt.dataset.titulo || '',
                tono: opt.dataset.tono || '',
            })),
        }))
        : [];

    let mixLyricsSearchTimer = null;
    let mixLyricsAbortCtrl   = null;

    function filterMixSongSelector(rawQuery, slideMatchIds = null) {
        if (!mixSelector) return;
        const normQuery = String(rawQuery || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const prevVal   = mixSelector.value;
        mixSelector.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = normQuery === '' ? 'Selecciona una alabanza...' : 'Resultados...';
        mixSelector.appendChild(placeholder);

        let matchCount = 0;
        let firstMatchVal = '';

        allMixSelectorGroups.forEach(group => {
            const matching = normQuery === ''
                ? group.options
                : group.options.filter(o => o.searchNorm.includes(normQuery) || (slideMatchIds && slideMatchIds.has(String(o.value))));

            if (matching.length === 0) return;

            const optgroup = document.createElement('optgroup');
            optgroup.label = group.label;
            matching.forEach(o => {
                const opt = document.createElement('option');
                opt.value = o.value;
                const matchedOnlyBySlide = normQuery !== '' && !o.searchNorm.includes(normQuery) && slideMatchIds && slideMatchIds.has(String(o.value));
                opt.textContent = matchedOnlyBySlide ? `${o.text} · (en slide)` : o.text;
                opt.dataset.codigo = o.codigo;
                opt.dataset.titulo = o.titulo;
                opt.dataset.tono = o.tono;
                optgroup.appendChild(opt);
                if (!firstMatchVal) firstMatchVal = o.value;
                matchCount++;
            });
            mixSelector.appendChild(optgroup);
        });

        if (normQuery !== '' && matchCount === 0) {
            placeholder.textContent = 'Sin coincidencias...';
            mixSelector.value = '';
        } else if (normQuery !== '' && firstMatchVal) {
            mixSelector.value = firstMatchVal;
        } else if (prevVal && Array.from(mixSelector.options).some(o => o.value === prevVal)) {
            mixSelector.value = prevVal;
        } else {
            mixSelector.value = '';
        }
    }

    mixSongSearch?.addEventListener('input', () => {
        const q = (mixSongSearch.value || '').trim();
        filterMixSongSelector(q, null);

        clearTimeout(mixLyricsSearchTimer);
        if (mixLyricsAbortCtrl) {
            mixLyricsAbortCtrl.abort();
            mixLyricsAbortCtrl = null;
        }

        if (q.length < 2) return;

        mixLyricsSearchTimer = setTimeout(async () => {
            mixLyricsAbortCtrl = new AbortController();
            try {
                const res = await fetch(`${SEARCH_LYRICS_URL}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: mixLyricsAbortCtrl.signal,
                });
                const data = await res.json();
                if ((mixSongSearch.value || '').trim() !== q) return;
                const ids = Array.isArray(data.ids) ? new Set(data.ids.map(String)) : null;
                filterMixSongSelector(q, ids);
            } catch {
                // Ignorar cancelaciones o errores transitorios
            }
        }, 240);
    });

    mixSongSearch?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (mixSelector?.value) {
                btnAddMixSong?.click();
            }
        }
    });

    document.querySelectorAll('.btn-scroll-top').forEach(btn => {
        btn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    btnAddCustomMixSong?.addEventListener('click', () => {
        mixItems.push({
            id: 0,
            codigo: '',
            titulo: '',
            tono: '',
            contenido: '',
        });
        renderMixList('title');
    });

    renderMixList();
    syncTypeMode();

    // 7. Creación rápida de autor vía modal sin perder el formulario actual
    const QUICK_AUTHOR_URL = <?= json_encode($baseUrl . '/authors/quick-store', $jsonFlags) ?>;
    const FAVORITE_URL     = <?= json_encode($isEdit ? ($baseUrl . '/songs/favorite/' . (int) $song['id']) : '', $jsonFlags) ?>;
    const CSRF_TOKEN       = <?= json_encode(\App\Core\Csrf::token(), $jsonFlags) ?>;

    // 7a. Botón de favorito en pantalla de edición (guardado inmediato sin perder cambios del formulario)
    const btnToggleSongFavorite = document.getElementById('btnToggleSongFavorite');
    btnToggleSongFavorite?.addEventListener('click', async () => {
        if (!FAVORITE_URL || btnToggleSongFavorite.disabled) return;
        btnToggleSongFavorite.disabled = true;
        try {
            const formData = new FormData();
            formData.append('_token', CSRF_TOKEN);

            const res = await fetch(FAVORITE_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.ok) return;

            const isFav = Boolean(data.is_favorite);
            btnToggleSongFavorite.classList.toggle('is-favorite', isFav);
            btnToggleSongFavorite.setAttribute('aria-pressed', isFav ? 'true' : 'false');
            btnToggleSongFavorite.title = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
            const icon = btnToggleSongFavorite.querySelector('i');
            if (icon) {
                icon.className = isFav ? 'bi bi-heart-fill me-1' : 'bi bi-heart me-1';
            }
            const label = btnToggleSongFavorite.querySelector('.hm-fav-label');
            if (label) {
                label.textContent = isFav ? 'Favorita' : 'Favorito';
            }
        } catch {
            // Ignorar error transitorio de red
        } finally {
            btnToggleSongFavorite.disabled = false;
        }
    });
    const quickAuthorModal = document.getElementById('quickAuthorModal');
    const quickAuthorForm  = document.getElementById('quickAuthorForm');
    const quickAuthorName  = document.getElementById('quickAuthorName');
    const quickAuthorError = document.getElementById('quickAuthorError');
    const btnSaveAuthor    = document.getElementById('btnSaveQuickAuthor');

    function extractAuthorInitial(name) {
        const clean = String(name || '').trim().toUpperCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const m = clean.match(/[A-Z]/);
        return m ? `Letra ${m[0]}` : 'Otros';
    }

    function addAuthorOptionAndSelect(author) {
        if (!authorChecklist) return;
        document.getElementById('authorEmptyMsg')?.remove();

        const groupLabel = extractAuthorInitial(author.nombre);
        let group = Array.from(authorChecklist.querySelectorAll('.hm-author-group'))
            .find(g => g.dataset.groupLabel === groupLabel);

        if (!group) {
            group = document.createElement('div');
            group.className = 'hm-author-group';
            group.dataset.groupLabel = groupLabel;
            const header = document.createElement('div');
            header.className = 'hm-author-group-header';
            header.textContent = groupLabel;
            group.appendChild(header);

            const existingGroups = Array.from(authorChecklist.querySelectorAll('.hm-author-group'));
            const insertBeforeGroup = existingGroups.find(g => (g.dataset.groupLabel || '').localeCompare(groupLabel, 'es') > 0);
            if (insertBeforeGroup) {
                authorChecklist.insertBefore(group, insertBeforeGroup);
            } else {
                authorChecklist.appendChild(group);
            }
        }

        const label = document.createElement('label');
        label.className = 'hm-author-option is-selected';
        label.innerHTML = `
            <input type="checkbox" class="form-check-input m-0 author-checkbox"
                   name="autores[]" value="${Number(author.id)}"
                   data-author-name="${escapeHtml(author.nombre)}" checked>
            <span class="text-truncate">${escapeHtml(author.nombre)}</span>
        `;

        const existingOpts = Array.from(group.querySelectorAll('.hm-author-option'));
        const insertBeforeOpt = existingOpts.find(o => o.textContent.trim().localeCompare(author.nombre, 'es') > 0);
        if (insertBeforeOpt) {
            group.insertBefore(label, insertBeforeOpt);
        } else {
            group.appendChild(label);
        }

        if (authorSearch && authorSearch.value.trim() !== '') {
            authorSearch.value = '';
            authorSearch.dispatchEvent(new Event('input'));
        }
        renderAuthorChips();
        label.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    quickAuthorModal?.addEventListener('shown.bs.modal', () => {
        if (quickAuthorError) quickAuthorError.classList.add('d-none');
        quickAuthorName?.focus();
    });

    quickAuthorForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const nombre = (quickAuthorName?.value || '').trim();
        if (!nombre) return;

        if (quickAuthorError) quickAuthorError.classList.add('d-none');
        if (btnSaveAuthor) {
            btnSaveAuthor.disabled = true;
            btnSaveAuthor.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Guardando...';
        }

        try {
            const formData = new FormData();
            formData.append('_token', CSRF_TOKEN);
            formData.append('nombre', nombre);

            const res  = await fetch(QUICK_AUTHOR_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: formData,
            });
            const data = await res.json();

            if (!res.ok || !data.ok || !data.author) {
                if (quickAuthorError) {
                    quickAuthorError.textContent = data.error || 'No se pudo registrar el autor.';
                    quickAuthorError.classList.remove('d-none');
                }
                return;
            }

            addAuthorOptionAndSelect(data.author);
            if (quickAuthorName) quickAuthorName.value = '';
            if (typeof bootstrap !== 'undefined' && quickAuthorModal) {
                bootstrap.Modal.getInstance(quickAuthorModal)?.hide();
            }
        } catch {
            if (quickAuthorError) {
                quickAuthorError.textContent = 'Error de conexión al guardar el autor.';
                quickAuthorError.classList.remove('d-none');
            }
        } finally {
            if (btnSaveAuthor) {
                btnSaveAuthor.disabled = false;
                btnSaveAuthor.innerHTML = '<i class="bi bi-check-lg me-1"></i>Guardar';
            }
        }
    });

    // 8. Selector múltiple y creación rápida de Tags / Tópicos
    const QUICK_TAG_URL    = <?= json_encode($baseUrl . '/tags/quick-store', $jsonFlags) ?>;
    const tagChecklist     = document.getElementById('tagChecklist');
    const tagSearch        = document.getElementById('tagSearch');
    const tagChips         = document.getElementById('selectedTagChips');
    const tagCountLabel    = document.getElementById('tagCountLabel');
    const quickTagModal    = document.getElementById('quickTagModal');
    const quickTagForm     = document.getElementById('quickTagForm');
    const quickTagName     = document.getElementById('quickTagName');
    const quickTagError    = document.getElementById('quickTagError');
    const btnSaveTag       = document.getElementById('btnSaveQuickTag');

    function renderTagChips() {
        if (!tagChecklist) return;
        tagChips.innerHTML = '';
        const checkboxes   = Array.from(tagChecklist.querySelectorAll('.tag-checkbox'));
        const checkedBoxes = checkboxes.filter(cb => cb.checked);

        checkboxes.forEach(cb => {
            cb.closest('.hm-author-option')?.classList.toggle('is-selected', cb.checked);
        });

        tagCountLabel.textContent = checkedBoxes.length === 1
            ? '1 seleccionado'
            : `${checkedBoxes.length} seleccionados`;

        if (checkedBoxes.length === 0) {
            tagChips.innerHTML = '<span class="small text-muted">Ningún tópico seleccionado</span>';
            return;
        }

        const allowedColors = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];
        checkedBoxes.forEach(cb => {
            const tagName  = cb.dataset.tagName || cb.closest('.hm-author-option')?.textContent.trim().replace(/^#/, '') || '';
            const rawColor = (cb.dataset.tagColor || 'primary').toLowerCase();
            const color    = allowedColors.includes(rawColor) ? rawColor : 'primary';
            const chip = document.createElement('span');
            chip.className = `hm-author-chip bg-${color}-subtle text-${color}-emphasis border-${color}-subtle`;
            chip.innerHTML = `
                <span>#${escapeHtml(tagName)}</span>
                <button type="button" aria-label="Quitar ${escapeHtml(tagName)}">&times;</button>
            `;
            chip.querySelector('button').addEventListener('click', () => {
                cb.checked = false;
                renderTagChips();
            });
            tagChips.appendChild(chip);
        });
    }

    tagChecklist?.addEventListener('change', (e) => {
        if (e.target && e.target.classList.contains('tag-checkbox')) {
            renderTagChips();
        }
    });

    tagSearch?.addEventListener('input', (e) => {
        if (!tagChecklist) return;
        const normalizeText = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const term = normalizeText(e.target.value.trim());
        tagChecklist.querySelectorAll('.hm-author-group').forEach(group => {
            let visibleInGroup = 0;
            group.querySelectorAll('.hm-author-option').forEach(opt => {
                const match = term === '' || normalizeText(opt.textContent).includes(term);
                opt.classList.toggle('d-none', !match);
                if (match) visibleInGroup++;
            });
            group.classList.toggle('d-none', visibleInGroup === 0);
        });
    });

    function addTagOptionAndSelect(tag) {
        if (!tagChecklist) return;
        document.getElementById('tagEmptyMsg')?.remove();

        const groupLabel = extractAuthorInitial(tag.nombre);
        let group = Array.from(tagChecklist.querySelectorAll('.hm-author-group'))
            .find(g => g.dataset.groupLabel === groupLabel);

        if (!group) {
            group = document.createElement('div');
            group.className = 'hm-author-group';
            group.dataset.groupLabel = groupLabel;
            const header = document.createElement('div');
            header.className = 'hm-author-group-header';
            header.textContent = groupLabel;
            group.appendChild(header);

            const existingGroups = Array.from(tagChecklist.querySelectorAll('.hm-author-group'));
            const insertBeforeGroup = existingGroups.find(g => (g.dataset.groupLabel || '').localeCompare(groupLabel, 'es') > 0);
            if (insertBeforeGroup) {
                tagChecklist.insertBefore(group, insertBeforeGroup);
            } else {
                tagChecklist.appendChild(group);
            }
        }

        const allowedColors = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];
        const color = allowedColors.includes(String(tag.color || '').toLowerCase()) ? String(tag.color).toLowerCase() : 'primary';
        const label = document.createElement('label');
        label.className = 'hm-author-option is-selected';
        label.innerHTML = `
            <input type="checkbox" class="form-check-input m-0 tag-checkbox"
                   name="tags[]" value="${Number(tag.id)}"
                   data-tag-name="${escapeHtml(tag.nombre)}"
                   data-tag-color="${color}" checked>
            <span class="badge rounded-pill bg-${color}-subtle text-${color}-emphasis border border-${color}-subtle fw-normal text-truncate">#${escapeHtml(tag.nombre)}</span>
        `;

        const existingOpts = Array.from(group.querySelectorAll('.hm-author-option'));
        const insertBeforeOpt = existingOpts.find(o => o.textContent.trim().replace(/^#/, '').localeCompare(tag.nombre, 'es') > 0);
        if (insertBeforeOpt) {
            group.insertBefore(label, insertBeforeOpt);
        } else {
            group.appendChild(label);
        }

        if (tagSearch && tagSearch.value.trim() !== '') {
            tagSearch.value = '';
            tagSearch.dispatchEvent(new Event('input'));
        }
        renderTagChips();
        label.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    quickTagModal?.addEventListener('shown.bs.modal', () => {
        if (quickTagError) quickTagError.classList.add('d-none');
        quickTagName?.focus();
    });

    quickTagForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const nombre = (quickTagName?.value || '').trim();
        if (!nombre) return;

        if (quickTagError) quickTagError.classList.add('d-none');
        if (btnSaveTag) {
            btnSaveTag.disabled = true;
            btnSaveTag.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Guardando...';
        }

        try {
            const selectedColor = quickTagForm.querySelector('.quick-tag-color-radio:checked')?.value || 'primary';
            const formData = new FormData();
            formData.append('_token', CSRF_TOKEN);
            formData.append('nombre', nombre);
            formData.append('color', selectedColor);

            const res  = await fetch(QUICK_TAG_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: formData,
            });
            const data = await res.json();

            if (!res.ok || !data.ok || !data.tag) {
                if (quickTagError) {
                    quickTagError.textContent = data.error || 'No se pudo registrar el tag o tópico.';
                    quickTagError.classList.remove('d-none');
                }
                return;
            }

            addTagOptionAndSelect(data.tag);
            if (quickTagName) quickTagName.value = '';
            const defaultColorRadio = document.getElementById('quick_tag_color_primary');
            if (defaultColorRadio) defaultColorRadio.checked = true;
            if (typeof bootstrap !== 'undefined' && quickTagModal) {
                bootstrap.Modal.getInstance(quickTagModal)?.hide();
            }
        } catch {
            if (quickTagError) {
                quickTagError.textContent = 'Error de conexión al guardar el tag o tópico.';
                quickTagError.classList.remove('d-none');
            }
        } finally {
            if (btnSaveTag) {
                btnSaveTag.disabled = false;
                btnSaveTag.innerHTML = '<i class="bi bi-check-lg me-1"></i>Guardar';
            }
        }
    });

    renderTagChips();

    document.addEventListener('DOMContentLoaded', () => {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
                new bootstrap.Tooltip(el);
            });
        }
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';
